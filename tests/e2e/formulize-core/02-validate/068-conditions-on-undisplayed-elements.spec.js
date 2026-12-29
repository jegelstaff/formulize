const { test, expect } = require('@playwright/test');
import {
	login, saveAdminForm, waitForAdminPageReady, createMuseumForm, deleteMuseumFormsTitled, openEntry, entryArea, saveAndCloseEntry,
	leavePage, elementId, openElementSettings,
} from '../../utils';

/**
 * An element that's displayed to no one can still hold something worth checking, so conditions can be set on it.
 *
 * A Crate has a handling code, which is hidden once the crates have been entered, and a warning that only shows on fragile ones.
 * The conditions UI used to leave out elements displayed to no one, and a condition that was already set on one was listed
 * without the element's name.
 */

test.describe.configure({ mode: 'serial' });

const TITLE = 'Crate 068';
const CODE = 'cr068_code';
const WARNING = 'cr068_warning';
const CONDITION_ELEMENT = '#new_elementfilter_element';
let fid = 0;

const listUrl = () => `/modules/formulize/index.php?fid=${fid}`;
const box = (page, handle) => entryArea(page).locator(`input[type="text"][name$="_${elementId(handle)}"]`);
const label = page => entryArea(page).getByRole('textbox', { name: 'Label *' });

async function addTextElement(page, caption, handle) {
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${fid}&aid=0&type=text`);
	await waitForAdminPageReady(page);
	await page.locator('input[name="elements-ele_caption"]').fill(caption);
	await page.locator('input[name="elements-ele_handle"]').fill(handle);
	await saveAdminForm(page);
}

async function openCrate(page, name) {
	await page.goto(listUrl());
	await openEntry(page, page.getByRole('row', { name }).getByRole('link').first());
	await expect(label(page)).toHaveValue(name);
}

test.beforeAll(async ({ browser }) => {
	// a run that was interrupted could have left the form behind
	const page = await browser.newPage();
	await login(page, 'admin');
	await deleteMuseumFormsTitled(page, [TITLE]);
	await page.close();
});

test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, 'admin');
	await deleteMuseumFormsTitled(page, [TITLE]);
	await page.close();
});

test('Two crates have handling codes, and then the code is displayed to no one', async ({ page }) => {
	test.setTimeout(240000);
	await login(page, 'admin');
	fid = await createMuseumForm(page, TITLE, 'Label');
	await addTextElement(page, 'Handling code', CODE);
	await addTextElement(page, 'Warning', WARNING);
	for (const [name, code] of [['Vases', 'fragile'], ['Anvils', 'sturdy']]) {
		await page.goto(listUrl());
		await openEntry(page, page.getByRole('button', { name: `Add ${TITLE}`, exact: true }));
		await label(page).fill(name);
		await box(page, CODE).fill(code);
		await saveAndCloseEntry(page);
		await expect(page.getByText(/Showing entries:/).first()).toBeVisible();
	}
	const groups = page.locator('select[name="elements_ele_display[]"]');
	await openElementSettings(page, CODE, 'Display Settings');
	await groups.selectOption('none');
	await saveAdminForm(page);
	await openElementSettings(page, CODE, 'Display Settings');
	await expect(groups).toHaveValues(['none']);
});

test('A condition can be set on the element, and is listed with its name', async ({ page }) => {
	await login(page, 'admin');
	await openElementSettings(page, WARNING, 'Display Settings');
	await page.locator(CONDITION_ELEMENT).selectOption('Handling code');
	await page.locator('#new_elementfilter_term').fill('fragile');
	await saveAdminForm(page);
	await openElementSettings(page, WARNING, 'Display Settings');
	await expect(page.locator('#displayfilter')).toContainText('Handling code = fragile');
});

test('The condition is followed, though the element is not on the page', async ({ page }) => {
	await login(page, 'admin');
	await openCrate(page, 'Vases');
	await expect(box(page, WARNING)).toBeVisible();
	await expect(box(page, CODE)).toHaveCount(0);
	await leavePage(page, listUrl());
	await openCrate(page, 'Anvils');
	await expect(box(page, WARNING)).toHaveCount(0);
	await leavePage(page, listUrl());
	await expect(page.getByText(/Showing entries:/).first()).toBeVisible();
});
