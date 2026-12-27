const { test, expect } = require('@playwright/test');
import { login, saveAdminForm, waitForAdminPageReady, createMuseumForm, deleteMuseumFormsTitled, chooseLinkedSource, openEntry, elementRow, autocompleteBox, autocompleteSuggestion,
	saveFormulizeForm, leavePage, elementId, dbQuery, dbPrefix } from '../../utils';

/**
 * A linked element that saves a snapshot of the source value doesn't connect the two forms.
 *
 * A snapshot is text, with nothing to say which entry it came from. It used to be put in the Primary Relationship as though it
 * was a reference to an entry. Then the form's list, and saving an entry, failed with "Could not determine nature of linkage
 * between linked elements". Changing an element between a snapshot and a reference has to take the connection away and put it back.
 */

const SOURCE_TITLE = 'Snapshot Source 066';
const MAIN_TITLE = 'Snapshot Picker 066';

let sourceFid = 0;
let mainFid = 0;

const elementUrl = (id, fid, type = '') => `/modules/formulize/admin/ui.php?page=element&ele_id=${id}&fid=${fid}&aid=0${type ? `&type=${type}` : ''}`;
const listUrl = fid => `/modules/formulize/index.php?fid=${fid}`;
const addButton = (page, title) => page.getByRole('button', { name: `Add ${title}`, exact: true });

function connections() {
	const id = elementId('sn066_pick');
	return Number(dbQuery(`SELECT COUNT(*) FROM ${dbPrefix()}_formulize_framework_links WHERE fl_frame_id = -1 AND (fl_key1 = ${id} OR fl_key2 = ${id})`)[0][0]);
}

async function chooseWhatIsSaved(page, snapshot) {
	await page.goto(elementUrl(elementId('sn066_pick'), mainFid));
	await waitForAdminPageReady(page);
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	page.once('dialog', dialog => dialog.accept()); // it warns that changing this loses what's been saved
	await page.locator(snapshot ? '#snapshot-1' : '#snapshot-0').check();
	await saveAdminForm(page);
	await page.goto(elementUrl(elementId('sn066_pick'), mainFid));
	await waitForAdminPageReady(page);
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await expect(page.locator(snapshot ? '#snapshot-1' : '#snapshot-0')).toBeChecked();
}

test.describe.serial('Snapshots and connections between forms', () => {

	test('a reference connects the forms, a snapshot doesn\'t, and changing back connects them again', async ({ page }) => {
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [MAIN_TITLE, SOURCE_TITLE]); // forms left behind by an aborted run
		sourceFid = await createMuseumForm(page, SOURCE_TITLE);
		await page.goto(elementUrl('new', sourceFid, 'text'));
		await waitForAdminPageReady(page);
		await page.locator('input[name="elements-ele_caption"]').fill('Name');
		await page.locator('input[name="elements-ele_handle"]').fill('sn066_name');
		await saveAdminForm(page);
		mainFid = await createMuseumForm(page, MAIN_TITLE);
		await page.goto(elementUrl('new', mainFid, 'autocompleteLinked'));
		await waitForAdminPageReady(page);
		await page.locator('input[name="elements-ele_caption"]').fill('Pick');
		await page.locator('input[name="elements-ele_handle"]').fill('sn066_pick');
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await chooseLinkedSource(page, SOURCE_TITLE, 'Name');
		await saveAdminForm(page);
		expect(connections()).toBe(1);

		await chooseWhatIsSaved(page, true);
		expect(connections()).toBe(0);
		await chooseWhatIsSaved(page, false);
		expect(connections()).toBe(1);
		await chooseWhatIsSaved(page, true);
		expect(connections()).toBe(0);
	});

	test('with a snapshot, both lists show and an entry saves the text', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(listUrl(sourceFid));
		await openEntry(page, addButton(page, SOURCE_TITLE));
		await elementRow(page, 'sn066_name').locator('input[type="text"]').first().fill('Original name');
		await saveFormulizeForm(page);
		await leavePage(page, listUrl(mainFid));

		await openEntry(page, addButton(page, MAIN_TITLE));
		await autocompleteBox(page, 'sn066_pick').fill('orig');
		await autocompleteSuggestion(page, 'Original name', { exact: true }).click();
		await saveFormulizeForm(page);
		await expect(autocompleteBox(page, 'sn066_pick')).toHaveValue('Original name');
		await leavePage(page, listUrl(mainFid));
		await expect(page.locator('main, #formulize_mainform, body').first()).toContainText('Original name');
		await expect(addButton(page, MAIN_TITLE)).toBeVisible();
		const [[handle]] = dbQuery(`SELECT form_handle FROM ${dbPrefix()}_formulize_id WHERE id_form = ${mainFid}`);
		expect(dbQuery(`SELECT sn066_pick FROM ${dbPrefix()}_formulize_${handle}`)).toEqual([['Original name']]);
	});

	// afterAll rather than a trailing test(): test.describe.serial skips everything after a failure, so a
	// trailing cleanup test would leave the throwaway forms behind. See 034 for the full rationale.
	test.afterAll(async ({ browser }) => {
		const page = await browser.newPage();
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [MAIN_TITLE, SOURCE_TITLE]);
		await page.close();
	});
});
