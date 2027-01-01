const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { login, saveAdminForm, leavePage, openElementSettings, elementId, dbQuery, dbPrefix } from '../../utils';

/**
 * Radio buttons and checkboxes with more than 10 options, one to a line, are split into columns.
 *
 * There's one column for every ten options or part of ten, up to four, as even as possible, and the options read down each
 * column in turn. There are fewer side by side when there isn't room, going by the longest option. It's a setting of the
 * element. New elements start with the site's preference, which uses columns unless the site is older than the setting.
 * These tests add options to the museum's Donors "Type of donor" radio buttons and Collections "Suitable for" checkboxes
 * through the admin UI, and check where the options are drawn.
 *
 * They change the museum's elements, so they run in the sequential stage, and put the elements back afterwards.
 */
test.describe.configure({ mode: 'serial' });

const RADIO = 'donors_type_of_donor';
const CHECKBOXES = 'collections_suitable_audience';
const COLUMNS = 'Line breaks, split into columns if there are more than 10 options';
const ONE_COLUMN = 'Line breaks, with all options in one column';
const ADDED = 'Column test'; // starts the name of every option these tests add
const optionBoxes = page => page.locator('input[name^="ele_value["]');

function formId(handle) {
	return parseInt(dbQuery(`SELECT id_form FROM ${dbPrefix()}_formulize WHERE ele_handle = '${handle}'`)[0][0], 10);
}

// add options to an element until it has this many. The text of each one starts with ADDED, then its number, then anything extra
async function fillUpOptions(page, handle, total, extra = '') {
	await openElementSettings(page, handle, 'Options');
	const texts = await optionBoxes(page).evaluateAll(boxes => boxes.map(box => box.value));
	let position = texts.length;
	for (let count = texts.filter(text => text !== '').length; count < total; count++) {
		await page.getByRole('button', { name: 'Add' }).click();
		await page.locator(`input[name="ele_value[${position}]"]`).fill(`${ADDED} ${count + 1}${extra}`);
		position++;
	}
	await saveAdminForm(page);
}

async function removeAddedOptions(page, handle) {
	await openElementSettings(page, handle, 'Options');
	const added = page.locator(`input[name^="ele_value["][value^="${ADDED}"]`);
	for (let i = await added.count() - 1; i >= 0; i--) {
		await added.nth(i).fill(''); // a box with no text is left out when saving
	}
	await saveAdminForm(page);
}

async function setColumns(page, handle, on) {
	const choice = page.getByLabel(on ? COLUMNS : ONE_COLUMN);
	await openElementSettings(page, handle, 'Options');
	await choice.check();
	await saveAdminForm(page);
	await openElementSettings(page, handle, 'Options');
	await expect(choice).toBeChecked();
}

// where each line of an option's text starts, from left to right, when it wraps
function lineStarts(page, handle, position) {
	return optionsInForm(page, handle).nth(position).evaluate(input => {
		const range = document.createRange();
		range.selectNodeContents(input.labels[0]);
		const starts = [];
		for (const rect of range.getClientRects()) {
			// the boxes of the label and what's in it are here too, so only count the ones that are a line of text high
			if (rect.width > 0 && rect.height < 30 && rect.left > input.getBoundingClientRect().right - 1) {
				starts.push(Math.round(rect.left));
			}
		}
		return starts;
	});
}

function optionsInForm(page, handle) {
	return page.locator(`input[name^="de_${formId(handle)}_new_${elementId(handle)}"]`);
}

async function openNewEntry(page, handle) {
	const sid = dbQuery(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE fid = ${formId(handle)} AND type = 'multiPage' ORDER BY sid LIMIT 1`)[0][0];
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await expect(optionsInForm(page, handle).first()).toBeVisible();
}

// how many options are in each column on the page, going by where they are. The options are read in their order in the element,
// so a new column starts wherever one is to the right of the one before it, and every other one has to be below the one before.
async function columnsOnPage(page, handle) {
	const boxes = await optionsInForm(page, handle).evaluateAll(inputs => inputs.map(input => {
		const { x, y } = input.getBoundingClientRect();
		return { x, y };
	}));
	const columns = [];
	boxes.forEach((box, i) => {
		if (i === 0 || box.x > boxes[i - 1].x + 20) {
			columns.push(1);
		} else {
			expect(box.y, `option ${i + 1} is below the one before it`).toBeGreaterThan(boxes[i - 1].y);
			columns[columns.length - 1]++;
		}
	});
	return columns;
}

test.beforeEach(async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
});

test('A new element breaks its options up into columns', async ({ page }) => {
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${formId(RADIO)}&aid=0&type=radio`);
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await expect(page.getByLabel(COLUMNS)).toBeChecked();
	await expect(page.getByLabel(ONE_COLUMN)).not.toBeChecked();
});

test('Yes/No radio buttons are not offered columns', async ({ page }) => {
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${formId(RADIO)}&aid=0&type=yn`);
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await expect(page.getByLabel('Line break')).toBeChecked();
	await expect(page.getByLabel(COLUMNS)).toHaveCount(0);
});

test('Ten options are in one column', async ({ page }) => {
	await setColumns(page, RADIO, true);
	await setColumns(page, CHECKBOXES, true);
	await fillUpOptions(page, RADIO, 10);
	await openNewEntry(page, RADIO);
	expect(await columnsOnPage(page, RADIO)).toEqual([10]);
	await leavePage(page);
});

test('Eleven options are in two columns, for radio buttons and checkboxes', async ({ page }) => {
	for (const handle of [RADIO, CHECKBOXES]) {
		await fillUpOptions(page, handle, 11);
		await openNewEntry(page, handle);
		expect(await columnsOnPage(page, handle)).toEqual([6, 5]);
		await leavePage(page);
	}
});

test('On a phone, long options are in one column, and text that wraps lines up with itself', async ({ page }) => {
	for (const handle of [RADIO, CHECKBOXES]) {
		await removeAddedOptions(page, handle);
		await fillUpOptions(page, handle, 11, ' has a much longer text than the others, so that it needs several lines on a phone');
		await page.setViewportSize({ width: 390, height: 800 });
		await openNewEntry(page, handle);
		expect(await columnsOnPage(page, handle)).toEqual([11]);
		const starts = await lineStarts(page, handle, 10);
		expect(starts.length, 'the text wraps').toBeGreaterThan(1);
		expect(new Set(starts).size, `the lines start at ${starts.join(', ')}`).toBe(1);
		await leavePage(page);
		await page.setViewportSize({ width: 1280, height: 720 });
		await removeAddedOptions(page, handle);
	}
});

test('Twenty-two options are in three columns, and only one column on a phone', async ({ page }) => {
	await fillUpOptions(page, RADIO, 22);
	await openNewEntry(page, RADIO);
	expect(await columnsOnPage(page, RADIO)).toEqual([8, 7, 7]);
	await page.setViewportSize({ width: 320, height: 800 });
	await expect.poll(() => columnsOnPage(page, RADIO)).toEqual([22]);
	await leavePage(page);
});

test('Choosing between radio buttons in different columns works as it does in one', async ({ page }) => {
	await openNewEntry(page, RADIO);
	const inFirstColumn = optionsInForm(page, RADIO).nth(7);
	const inSecondColumn = optionsInForm(page, RADIO).nth(8);
	await inFirstColumn.click();
	await inSecondColumn.click();
	await expect(inFirstColumn).not.toBeChecked();
	await inFirstColumn.click();
	await expect(inFirstColumn).toBeChecked();
	// clicking the button that's already chosen clears it
	await inFirstColumn.click();
	await expect(inFirstColumn).not.toBeChecked();
	await leavePage(page);
});

test('With the setting off, the options are in one column', async ({ page }) => {
	await fillUpOptions(page, CHECKBOXES, 11);
	for (const [handle, count] of [[RADIO, 22], [CHECKBOXES, 11]]) {
		await setColumns(page, handle, false);
		await openNewEntry(page, handle);
		expect(await columnsOnPage(page, handle)).toEqual([count]);
		await leavePage(page);
	}
});

// Put the elements back. In afterAll, so it runs even when a test fails.
test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	for (const handle of [RADIO, CHECKBOXES]) {
		await setColumns(page, handle, true);
		await removeAddedOptions(page, handle);
		expect(dbQuery(`SELECT ele_value FROM ${dbPrefix()}_formulize WHERE ele_handle = '${handle}'`)[0][0]).not.toContain(ADDED);
	}
	await page.close();
});
