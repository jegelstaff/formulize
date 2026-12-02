const { test, expect } = require('@playwright/test');
import { login, saveAdminForm, waitForAdminPageReady, createMuseumForm, deleteMuseumFormsTitled, dbQuery, dbPrefix, chooseLinkedSource, chooseLinkedAlternateElements, chooseLinkedSourceOverride } from '../../utils';

/**
 * The Options tab of a linked element chooses the form its options come from with an autocomplete, which leaves out
 * table forms such as System Users and System Groups. Then it ticks the elements to show in a list of checkboxes, and
 * says whether lists of entries and exported spreadsheets show the same elements. On the Advanced tab, the link can be
 * made to an element other than the first one shown.
 *
 * Underneath, the element stores what it always has: the source element, and the elements shown in the form, in lists
 * and in spreadsheets. This checks the controls come back as they were saved, and that what's stored is what the old
 * multiple selection boxes would have stored. tests/linked_source_admin_mapping_test.php covers every combination.
 */

const SOURCE_TITLE = 'Linked Source 063';
const MAIN_TITLE = 'Linked Picker 063';

let sourceFid = 0;
let mainFid = 0;
let elementUrl = '';

function elementId(handle) {
	const rows = dbQuery(`SELECT ele_id FROM ${dbPrefix()}_formulize WHERE ele_handle = '${handle}'`);
	expect(rows.length).toBe(1);
	return parseInt(rows[0][0], 10);
}

function storedEleValue() {
	const rows = dbQuery(`SELECT ele_value FROM ${dbPrefix()}_formulize WHERE ele_handle = 'lsp063_pick'`);
	expect(rows.length).toBe(1);
	return rows[0][0];
}

// how PHP serializes a list of element ids, or the 'none' that means a fallback
function serializedIds(ids) {
	return `a:${ids.length}:{` + ids.map((id, i) => `i:${i};i:${id};`).join('') + '}';
}
const SERIALIZED_NONE = 'a:1:{i:0;s:4:"none";}';

async function openOptions(page) {
	await page.goto(elementUrl);
	await waitForAdminPageReady(page);
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await expect(page.locator('#linked-source-form')).toBeVisible({ timeout: 30000 });
}

function box(page, list, caption) {
	return page.locator(list).getByRole('checkbox', { name: caption, exact: true });
}

test.describe.serial('Choosing the source of a linked element', () => {

	test('build a form with three elements to link to, and a form to link from', async ({ page }) => {
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [MAIN_TITLE, SOURCE_TITLE]); // forms left behind by an aborted run

		sourceFid = await createMuseumForm(page, SOURCE_TITLE);
		expect(sourceFid).toBeGreaterThan(0);
		for (const [caption, handle] of [['Code', 'lsp063_code'], ['Name', 'lsp063_name'], ['Region', 'lsp063_region']]) {
			await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${sourceFid}&aid=0&type=text`);
			await waitForAdminPageReady(page);
			await page.locator('input[name="elements-ele_caption"]').fill(caption);
			await page.locator('input[name="elements-ele_handle"]').fill(handle);
			await saveAdminForm(page);
			await expect(page.getByRole('heading')).toContainText(caption);
		}

		mainFid = await createMuseumForm(page, MAIN_TITLE);
		expect(mainFid).toBeGreaterThan(0);
	});

	test('the forms to choose from leave out table forms, such as System Users and System Groups', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${mainFid}&aid=0&type=selectLinked`);
		await waitForAdminPageReady(page);
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await expect(page.locator('#linked-source-form')).toBeVisible({ timeout: 30000 });

		// emptying the box lists every form. The admin's autocomplete searches on keystrokes, so fill('') wouldn't
		const formInput = page.locator('#linked-source-form');
		await formInput.click();
		await formInput.press('ControlOrMeta+a');
		await formInput.press('Backspace');
		const menu = page.locator('ul.ui-autocomplete:visible');
		await expect(menu.locator('li').filter({ hasText: new RegExp(`^${SOURCE_TITLE}$`) })).toBeVisible();
		const offered = (await menu.locator('li').allTextContents()).map(title => title.trim());

		// the museum has System Users and System Groups, made the first time Users and Groups were visited (01-setup/005)
		const tableForms = dbQuery(`SELECT form_title FROM ${dbPrefix()}_formulize_id WHERE tableform != ''`).map(row => row[0]);
		expect(tableForms.length).toBeGreaterThan(0);
		for (const title of tableForms) {
			expect(offered, title).not.toContain(title);
		}
		await page.keyboard.press('Escape');
	});

	test('a new linked element shows two elements in the form, and another in lists', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${mainFid}&aid=0&type=selectLinked`);
		await waitForAdminPageReady(page);
		await page.locator('input[name="elements-ele_caption"]').fill('Pick 063');
		await page.locator('input[name="elements-ele_handle"]').fill('lsp063_pick');
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await chooseLinkedSource(page, SOURCE_TITLE, ['Code']);

		// click one, then hold Shift and click another, and everything between them follows the second
		await box(page, '#linked-source-display', 'Code').click(); // unticks it
		await box(page, '#linked-source-display', 'Region').click({ modifiers: ['Shift'] });
		for (const caption of ['Code', 'Name', 'Region']) {
			await expect(box(page, '#linked-source-display', caption)).toBeChecked();
		}
		// the same with the labels, which browsers don't pass a shift-click on to
		const label = caption => page.locator('#linked-source-display label').filter({ hasText: new RegExp(`^\\s*${caption}$`) });
		await label('Region').click(); // unticks it
		await label('Code').click({ modifiers: ['Shift'] });
		for (const caption of ['Code', 'Name', 'Region']) {
			await expect(box(page, '#linked-source-display', caption)).not.toBeChecked();
		}

		await chooseLinkedSource(page, SOURCE_TITLE, ['Code', 'Name']);
		await chooseLinkedAlternateElements(page, 'list', ['Region']);
		await saveAdminForm(page);
		await expect(page.getByRole('heading')).toContainText('Pick 063');

		const rows = dbQuery(`SELECT ele_id FROM ${dbPrefix()}_formulize WHERE ele_handle = 'lsp063_pick'`);
		expect(rows.length).toBe(1);
		elementUrl = `/modules/formulize/admin/ui.php?page=element&ele_id=${rows[0][0]}&aid=0`;

		// the link is made to the first element shown, and the settings are stored as the old boxes stored them
		const code = elementId('lsp063_code');
		const name = elementId('lsp063_name');
		const region = elementId('lsp063_region');
		const stored = storedEleValue();
		expect(stored).toContain(`"${sourceFid}#*=:*${code}"`);
		expect(stored).toContain(`i:17;${serializedIds([code, name])}`);
		expect(stored).toContain(`i:10;${serializedIds([region])}`);
		// spreadsheets show what the form shows, which isn't what lists show, so that's stored in full: 'none' would mean the same as lists
		expect(stored).toContain(`i:11;${serializedIds([code, name])}`);
	});

	test('the Options tab shows what was saved', async ({ page }) => {
		await login(page, 'admin');
		await openOptions(page);
		await expect(page.locator('#linked-source-form')).toHaveValue(SOURCE_TITLE);
		await expect(box(page, '#linked-source-display', 'Code')).toBeChecked();
		await expect(box(page, '#linked-source-display', 'Name')).toBeChecked();
		await expect(box(page, '#linked-source-display', 'Region')).not.toBeChecked();
		await expect(page.locator('#linked_list_alternate')).toBeChecked();
		await expect(box(page, '#linked-source-list', 'Region')).toBeChecked();
		await expect(box(page, '#linked-source-list', 'Code')).not.toBeChecked();
		await expect(page.locator('#linked-source-override-note')).toBeHidden();
	});

	test('the Advanced tab can make the link to an element that is not shown first', async ({ page }) => {
		await login(page, 'admin');
		await openOptions(page);
		await chooseLinkedAlternateElements(page, 'list', null);
		await chooseLinkedSourceOverride(page, 'Region');
		await expect(page.locator('#linked-source-override-note')).toContainText('Region');
		await saveAdminForm(page);

		const code = elementId('lsp063_code');
		const name = elementId('lsp063_name');
		const region = elementId('lsp063_region');
		const stored = storedEleValue();
		expect(stored).toContain(`"${sourceFid}#*=:*${region}"`);
		expect(stored).toContain(`i:17;${serializedIds([code, name])}`);
		expect(stored).toContain(`i:10;${serializedIds([code, name])}`);
		expect(stored).toContain(`i:11;${SERIALIZED_NONE}`);

		await openOptions(page);
		await expect(page.locator('#linked_list_alternate')).not.toBeChecked();
		await expect(page.locator('#linked_export_alternate')).not.toBeChecked();
		await expect(page.locator('#linked-source-override-note')).toContainText('Region');
		await expect(page.locator('#linked-source-override-select option:checked')).toHaveText('Region');
	});

	test('only admins can ask for a form\'s elements', async ({ page }) => {
		await login(page, 'ahstaff');
		const uid = dbQuery(`SELECT uid FROM ${dbPrefix()}_users WHERE login_name = 'ahstaff'`)[0][0];
		const response = await page.request.get(`/modules/formulize/formulize_xhr_responder.php?uid=${uid}&op=get_linked_source_elements&fid=${sourceFid}`);
		expect(await response.text()).not.toContain('Region');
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
