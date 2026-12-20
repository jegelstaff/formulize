const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { login, saveFormulizeForm, saveAdminForm, leavePage, conditionalElementReady, goToNextListPage, dbQuery, dbPrefix, sqlEscape } from '../../utils';

/**
 * A value that is no longer one of an element's options is kept when the entry is saved.
 *
 * When an option is taken away from radio buttons or checkboxes, the entries that have it keep it, and their form shows
 * it as an extra option, "Keep this other value found in the database: ...", which is chosen. These tests give the
 * museum's Donors "Type of donor" radio buttons and Collections "Suitable for" checkboxes an extra option, save an
 * entry with it, and take the option away again. Then they check that:
 *   - saving a change to something else in the entry keeps the value
 *   - choosing something else replaces it
 *
 * They change the museum's elements, so they run in the sequential stage, and put them back afterwards.
 */
test.describe.configure({ mode: 'serial' });

const DONOR_TYPE = 'Trust';
const AUDIENCE = 'Seniors';
const COLLECTION_NAME = 'Out of range 101';
const KEEP = 'Keep this other value found in the database: ';

function value(sql) {
	const rows = dbQuery(sql);
	return rows.length ? rows[0][0] : null;
}

function elementByHandle(handle) {
	const row = dbQuery(`SELECT ele_id, id_form FROM ${dbPrefix()}_formulize WHERE ele_handle = '${sqlEscape(handle)}'`)[0];
	return { id: parseInt(row[0], 10), fid: parseInt(row[1], 10) };
}

function screenOfType(fid, type) {
	return parseInt(value(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE fid = ${fid} AND type = '${type}' ORDER BY sid LIMIT 1`), 10);
}

function hasOption(element, option) {
	return value(`SELECT ele_value FROM ${dbPrefix()}_formulize WHERE ele_id = ${element.id}`).includes(`"${option}"`);
}

function storedDonorType(entryId) {
	return value(`SELECT donors_type_of_donor FROM ${dbPrefix()}_formulize_donors WHERE entry_id = ${entryId}`);
}

function storedAudience(entryId) {
	return value(`SELECT collections_suitable_audience FROM ${dbPrefix()}_formulize_collections WHERE entry_id = ${entryId}`);
}

function collectionIds() {
	return dbQuery(`SELECT entry_id FROM ${dbPrefix()}_formulize_collections WHERE collections_name LIKE '${sqlEscape(COLLECTION_NAME)}%' ORDER BY entry_id`)
		.map(row => parseInt(row[0], 10));
}

let audience; // Collections "Suitable for", checkboxes
let donorType; // Donors "Type of donor", radio buttons
let addedOptions = []; // [element, option] pairs these tests added, which they take away again
let collectionFormSid, collectionListSid, donorFormSid, donorListSid;
let collectionId = null;
let donorId = null;

async function openEntry(page, sid, entryId) {
	await page.goto(`/modules/formulize/index.php?sid=${sid}${entryId === 'new' ? '' : `&ve=${entryId}`}`);
}

// the entry the form is showing, which a new entry gets once it's saved
async function renderedEntryId(page, fid) {
	const field = page.locator(`input[name="form_${fid}_rendered_entry[]"]`).first();
	await expect(field).toHaveValue(/^[1-9][0-9]*$/);
	return parseInt(await field.inputValue(), 10);
}

async function addOption(page, element, option) {
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=${element.id}`);
	await page.getByRole('link', { name: 'Options' }).click();
	const count = await page.locator('input[name^="ele_value["]').count();
	await page.getByRole('button', { name: 'Add' }).click();
	await page.locator(`input[name="ele_value[${count}]"]`).fill(option);
	await saveAdminForm(page);
	addedOptions.push([element, option]);
	expect(hasOption(element, option)).toBe(true);
}

// take an option away, leaving "Resynch existing entries with any option changes?" off, so the entries keep it
async function removeOption(page, element, option) {
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=${element.id}`);
	await page.getByRole('link', { name: 'Options' }).click();
	await page.locator(`input[name^="ele_value["][value="${option}"]`).fill(''); // a box with no text is left out when saving
	await saveAdminForm(page);
	expect(hasOption(element, option)).toBe(false);
}

// open a list at the page that shows the entry, going through the pages the way a person would
async function showInList(page, sid, entryId) {
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await expect(page.getByText(/Showing entries/).first()).toBeVisible();
	for (let pagesSeen = 0; pagesSeen < 20; pagesSeen++) {
		if (await page.locator(`#delete_${entryId}`).count() > 0) {
			return;
		}
		await goToNextListPage(page);
	}
	throw new Error(`Entry ${entryId} is not in the list`);
}

// delete an entry with Delete selected, in a list that shows it
async function deleteFromList(page, sid, entryId) {
	await showInList(page, sid, entryId);
	await page.locator(`#delete_${entryId}`).check();
	page.once('dialog', dialog => dialog.accept()); // "You are about to delete the selected entries"
	await page.locator('#formulize_deleteButton').click();
	await expect(page.locator(`#delete_${entryId}`)).toHaveCount(0);
}

test.beforeAll(() => {
	audience = elementByHandle('collections_suitable_audience');
	donorType = elementByHandle('donors_type_of_donor');
	collectionFormSid = screenOfType(audience.fid, 'multiPage');
	collectionListSid = screenOfType(audience.fid, 'listOfEntries');
	donorFormSid = screenOfType(donorType.fid, 'multiPage');
	donorListSid = screenOfType(donorType.fid, 'listOfEntries');
});

test.describe('Values that are no longer options', () => {

	test.beforeEach(async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	});

	test('Entries keep a value when its option is taken away', async ({ page }) => {
		await addOption(page, donorType, DONOR_TYPE);
		await addOption(page, audience, AUDIENCE);

		await openEntry(page, donorFormSid, 'new');
		await page.getByRole('radio', { name: DONOR_TYPE, exact: true }).check();
		await page.getByRole('textbox', { name: 'Phone number' }).fill('4165550101');
		await saveFormulizeForm(page);
		donorId = await renderedEntryId(page, donorType.fid);
		await leavePage(page);

		await openEntry(page, collectionFormSid, 'new');
		await page.getByRole('textbox', { name: 'Name *' }).fill(COLLECTION_NAME);
		await page.getByRole('checkbox', { name: 'Adults', exact: true }).check();
		await page.getByRole('checkbox', { name: AUDIENCE, exact: true }).check();
		await saveFormulizeForm(page);
		collectionId = await renderedEntryId(page, audience.fid);
		await leavePage(page);

		await removeOption(page, donorType, DONOR_TYPE);
		await removeOption(page, audience, AUDIENCE);
		expect(storedDonorType(donorId)).toBe(DONOR_TYPE);
		expect(storedAudience(collectionId)).toBe(`*=+*:Adults*=+*:${AUDIENCE}`);
	});

	test('Saving a change to something else keeps the value', async ({ page }) => {
		await openEntry(page, donorFormSid, donorId);
		await expect(page.getByRole('radio', { name: KEEP + DONOR_TYPE })).toBeChecked();
		await page.getByRole('textbox', { name: 'Phone number' }).fill('4165550102');
		await saveFormulizeForm(page);
		await leavePage(page);
		expect(value(`SELECT donors_phone FROM ${dbPrefix()}_formulize_donors WHERE entry_id = ${donorId}`).replace(/\D/g, '')).toBe('4165550102'); // stored in the site's phone format
		expect(storedDonorType(donorId)).toBe(DONOR_TYPE);

		await openEntry(page, collectionFormSid, collectionId);
		await expect(page.getByRole('checkbox', { name: 'Adults', exact: true })).toBeChecked();
		await expect(page.getByRole('checkbox', { name: KEEP + AUDIENCE })).toBeChecked();
		await page.getByRole('textbox', { name: 'Name *' }).fill(`${COLLECTION_NAME} changed`);
		await saveFormulizeForm(page);
		await leavePage(page);
		expect(value(`SELECT collections_name FROM ${dbPrefix()}_formulize_collections WHERE entry_id = ${collectionId}`)).toBe(`${COLLECTION_NAME} changed`);
		expect(storedAudience(collectionId)).toBe(`*=+*:Adults*=+*:${AUDIENCE}`);
	});

	test('Choosing something else replaces the value', async ({ page }) => {
		await openEntry(page, donorFormSid, donorId);
		await conditionalElementReady(page, 'donors_organization_name', () => page.getByRole('radio', { name: 'Organization', exact: true }).check());
		await saveFormulizeForm(page);
		await leavePage(page);
		expect(storedDonorType(donorId)).toBe('Organization');

		await openEntry(page, collectionFormSid, collectionId);
		await page.getByRole('checkbox', { name: KEEP + AUDIENCE }).uncheck();
		await saveFormulizeForm(page);
		await leavePage(page);
		expect(storedAudience(collectionId)).toBe('*=+*:Adults');
	});
});

// Put the museum back: delete the entries these tests made, and take away any option they added that is still there.
// In afterAll, so it runs even when a test fails.
test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);

	for (const entryId of collectionIds()) {
		await deleteFromList(page, collectionListSid, entryId);
	}
	if (donorId) {
		await deleteFromList(page, donorListSid, donorId);
		expect(value(`SELECT entry_id FROM ${dbPrefix()}_formulize_donors WHERE entry_id = ${donorId}`)).toBeNull();
	}
	expect(collectionIds()).toEqual([]);

	for (const [element, option] of addedOptions) {
		if (hasOption(element, option)) {
			await removeOption(page, element, option);
		}
	}
	await page.close();
});
