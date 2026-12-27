const { test, expect } = require('@playwright/test');
import { login, saveAdminForm, waitForAdminPageReady, createMuseumForm, deleteMuseumFormsTitled, openEntry, entryArea, entryDrawer, elementRow, conditionalChecksFinished, autocompleteSuggestion, saveFormulizeForm,
	leavePage, chooseLinkedSource, elementId, dbQuery, dbPrefix } from '../../utils';

/**
 * Elements in a table of elements can have display conditions of their own. They appear and disappear by themselves while the table is
 * showing, and nothing entered in the table's other cells is lost.
 *
 * A Garment has two materials, and a table with a colour for each. The table shows when either material is chosen, and each
 * colour shows when its own material is. The second colour used to stay hidden when the first material had already made the table
 * appear, until the entry was saved. A second table, with no conditions, has a size, and a fitting note that only shows when the
 * second material is lace, and so do the care checkboxes. A set of checkboxes has a different kind of field name.
 *
 * The second table also has an autocomplete, which is set up by a script that mustn't run again for a value that's been chosen.
 *
 * It has a list of trims too, linked to another form and filtered by the first material. Its options depend on another answer, so it isn't only
 * shown and hidden: it's drawn again when its options change, and what's chosen in it stays when they don't.
 *
 * The table of colours has a list like that as well, of linings, filtered by an answer that nothing else depends on. That table is hidden when the
 * page loads, and what the lists in it depend on has to be known all the same.
 *
 * The captions follow the materials too, because they refer to them. All of them are blank to begin with in the second table, so it starts
 * with no row or column of captions.
 */

const TITLE = 'Garment 067';
const TRIM_TITLE = 'Trim 067';
let fid = 0;

const listUrl = () => `/modules/formulize/index.php?fid=${fid}`;
const materials = (page, handle) => elementRow(page, handle);
const box = (page, handle) => entryArea(page).locator(`input[type="text"][name$="_${elementId(handle)}"]`);

const captions = (page, handle, role) => entryArea(page).locator(`[data-formulize-grid$="_${elementId(handle)}"]`).getByRole(role);
const list = (page, handle) => entryArea(page).locator(`select[name$="_${elementId(handle)}"]`);
const trim = page => list(page, 'gc067_trim');
const lining = page => list(page, 'gc067_lining');
const red = page => entryArea(page).getByRole('radio', { name: 'Red', exact: true });
const maker = page => entryArea(page).locator(`input.formulize_autocomplete[name$="_${elementId('gc067_maker')}_user"]`);
const care = page => entryArea(page).getByRole('checkbox', { name: 'Hand wash', exact: true });

async function startElement(page, type, caption, handle) {
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${fid}&aid=0&type=${type}`);
	await waitForAdminPageReady(page);
	await page.locator('input[name="elements-ele_caption"]').fill(caption);
	await page.locator('input[name="elements-ele_handle"]').fill(handle);
}

// Show the element when another one isn't blank. "oom" is the "match one or more" kind.
async function showWhenAnswered(page, captions, oneOrMore = false) {
	const kind = oneOrMore ? 'oom_' : '';
	for (const caption of captions) {
		await page.getByRole('link', { name: 'Display Settings' }).click();
		await page.locator(`#new_elementfilter_${kind}element`).selectOption(caption);
		await page.locator(`#new_elementfilter_${kind}op`).selectOption('NOT');
		await page.locator(`#new_elementfilter_${kind}term`).fill('{BLANK}');
		await saveAdminForm(page);
	}
}

// A list of the trims that go with a material, which is the answer to another question
async function addTrimList(page, caption, handle, material) {
	await startElement(page, 'selectLinked', caption, handle);
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await chooseLinkedSource(page, TRIM_TITLE, 'Trim name');
	await saveAdminForm(page);
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await page.locator('#new_formlinkfilter_element').selectOption('Goes with');
	await page.locator('#new_formlinkfilter_term').fill(material);
	await saveAdminForm(page);
}

async function choose(page, handle, option) {
	await Promise.all([
		page.waitForResponse(response => response.url().includes('op=get_element_row_html')),
		materials(page, handle).getByRole('radio', { name: option, exact: true }).check(),
	]);
	await conditionalChecksFinished(page);
}

test.describe.serial('Conditional elements in a table of elements', () => {

	test('build the form', async ({ page }) => {
		test.setTimeout(240000);
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [TITLE, TRIM_TITLE]); // forms left behind by an aborted run
		fid = await createMuseumForm(page, TRIM_TITLE);
		for (const [caption, handle] of [['Trim name', 'gc067_trim_name'], ['Goes with', 'gc067_trim_goes_with']]) {
			await startElement(page, 'text', caption, handle);
			await saveAdminForm(page);
		}
		for (const [name, material] of [['Ribbon', 'Silk'], ['Scallop', 'Lace']]) {
			await page.goto(listUrl());
			await openEntry(page, page.getByRole('button', { name: `Add ${TRIM_TITLE}`, exact: true }));
			await box(page, 'gc067_trim_name').fill(name);
			await box(page, 'gc067_trim_goes_with').fill(material);
			await saveFormulizeForm(page);
			await leavePage(page, listUrl());
		}
		fid = await createMuseumForm(page, TITLE);
		for (const [caption, handle] of [['First material', 'gc067_first'], ['Second material', 'gc067_second'], ['Lined for', 'gc067_lined']]) {
			await startElement(page, 'radio', caption, handle);
			await page.getByRole('link', { name: 'Options', exact: true }).click();
			await page.locator('input[name="ele_value\\[0\\]"]').fill('Silk');
			await page.getByRole('button', { name: 'Add' }).click();
			await page.locator('input[name="ele_value\\[1\\]"]').fill('Lace');
			await saveAdminForm(page);
		}
		// the elements in the tables come before the tables, because a table's settings choose from the elements there are
		await startElement(page, 'radio', 'First colour', 'gc067_colour1');
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await page.locator('input[name="ele_value\\[0\\]"]').fill('Red');
		await page.getByRole('button', { name: 'Add' }).click();
		await page.locator('input[name="ele_value\\[1\\]"]').fill('Blue');
		await saveAdminForm(page);
		await showWhenAnswered(page, ['First material']);
		await startElement(page, 'text', 'Second colour', 'gc067_colour2');
		await saveAdminForm(page);
		await showWhenAnswered(page, ['Second material']);
		await addTrimList(page, 'Lining', 'gc067_lining', '{gc067_lined}');
		await startElement(page, 'text', 'Size', 'gc067_size');
		await saveAdminForm(page);
		await startElement(page, 'text', 'Fitting note', 'gc067_note');
		await saveAdminForm(page);
		await page.getByRole('link', { name: 'Display Settings' }).click();
		await page.locator('#new_elementfilter_element').selectOption('Second material');
		await page.locator('#new_elementfilter_term').fill('Lace');
		await saveAdminForm(page);
		await startElement(page, 'checkbox', 'Care', 'gc067_care');
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await page.locator('input[name="ele_value\\[0\\]"]').fill('Hand wash');
		await saveAdminForm(page);
		await page.getByRole('link', { name: 'Display Settings' }).click();
		await page.locator('#new_elementfilter_element').selectOption('Second material');
		await page.locator('#new_elementfilter_term').fill('Lace');
		await saveAdminForm(page);

		await startElement(page, 'autocomplete', 'Maker', 'gc067_maker');
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await page.locator('input[name="ele_value\\[0\\]"]').fill('Acme');
		await page.getByRole('button', { name: 'Add' }).click();
		await page.locator('input[name="ele_value\\[1\\]"]').fill('Zenith');
		await saveAdminForm(page);
		await addTrimList(page, 'Trim', 'gc067_trim', '{gc067_first}');

		for (const [caption, handle, rows, columns, start] of [
			['Colours', 'gc067_colours', ' ', 'Main {gc067_first},{gc067_second},Lining', 'gc067_colour1'],
			['Fit', 'gc067_fit', '{gc067_first}', '{gc067_first},{gc067_second}, , , ', 'gc067_size'],
		]) {
			await startElement(page, 'grid', caption, handle);
			await page.getByRole('link', { name: 'Options', exact: true }).click();
			await page.locator('[name="elements-ele_value\\[1\\]"]').fill(rows);
			await page.locator('[name="elements-ele_value\\[2\\]"]').fill(columns);
			await page.getByLabel('Choose the first element,').selectOption(elementId(start));
			await saveAdminForm(page);
			if (handle === 'gc067_colours') {
				await showWhenAnswered(page, ['First material', 'Second material'], true);
			}
		}
	});

	test('each cell appears and disappears by itself, and the others keep what was entered', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(listUrl());
		await openEntry(page, page.getByRole('button', { name: `Add ${TITLE}`, exact: true }));
		await expect(box(page, 'gc067_size')).toBeVisible();
		await expect(box(page, 'gc067_note')).toHaveCount(0);
		await expect(red(page)).toHaveCount(0);
		await expect(captions(page, 'gc067_fit', 'columnheader')).toHaveCount(0);
		await expect(captions(page, 'gc067_fit', 'rowheader')).toHaveCount(0);
		await maker(page).fill('zen');
		await autocompleteSuggestion(page, 'Zenith', { exact: true }).click();
		await box(page, 'gc067_size').fill('Medium');

		// the first material brings the table, with only its own colour
		await choose(page, 'gc067_first', 'Silk');
		await expect(red(page)).toBeVisible();
		await expect(box(page, 'gc067_colour2')).toHaveCount(0);
		await expect(captions(page, 'gc067_colours', 'columnheader')).toHaveText(['Main Silk', '', 'Lining']);
		await expect(captions(page, 'gc067_fit', 'columnheader')).toHaveText(['Silk', '', '', '', '']);
		await expect(captions(page, 'gc067_fit', 'rowheader')).toHaveText(['Silk']);
		await expect(box(page, 'gc067_size')).toHaveValue('Medium');
		await red(page).check();
		// the linings depend on something that has nothing to do with the table appearing
		await expect(lining(page).locator('option', { hasText: /Ribbon|Scallop/ })).toHaveCount(0);
		await choose(page, 'gc067_lined', 'Lace');
		await expect(lining(page).locator('option', { hasText: 'Scallop' })).toHaveCount(1);
		await expect(red(page)).toBeChecked();
		await lining(page).selectOption({ label: 'Scallop' });
		await expect(trim(page).locator('option')).toHaveCount(2); // the prompt to choose, and the one that goes with silk
		await trim(page).selectOption({ label: 'Ribbon' });

		// the second material brings its colour to the table that's already showing, and the note to the other table
		await choose(page, 'gc067_second', 'Lace');
		await expect(box(page, 'gc067_colour2')).toBeVisible();
		await expect(box(page, 'gc067_note')).toBeVisible();
		await expect(care(page)).toBeVisible();
		await expect(red(page)).toBeChecked();
		await expect(box(page, 'gc067_size')).toHaveValue('Medium');
		await expect(captions(page, 'gc067_colours', 'columnheader')).toHaveText(['Main Silk', 'Lace', 'Lining']);
		await expect(captions(page, 'gc067_fit', 'columnheader')).toHaveText(['Silk', 'Lace', '', '', '']);
		await box(page, 'gc067_colour2').fill('Black');

		// the second material doesn't change what the trims are, so the one chosen stays
		await expect(trim(page).locator('option:checked')).toHaveText('Ribbon');

		// silk takes the note away, and leaves the colour alone, since any answer shows that
		await choose(page, 'gc067_second', 'Silk');
		await expect(box(page, 'gc067_note')).toHaveCount(0);
		await expect(care(page)).toHaveCount(0);
		await expect(captions(page, 'gc067_colours', 'columnheader')).toHaveText(['Main Silk', 'Silk', 'Lining']);
		await expect(box(page, 'gc067_colour2')).toHaveValue('Black');
		await expect(box(page, 'gc067_size')).toHaveValue('Medium');
		await choose(page, 'gc067_second', 'Lace');
		await expect(box(page, 'gc067_note')).toBeVisible();
		await box(page, 'gc067_note').fill('Loose');
		await care(page).check();
		// what's chosen in an autocomplete stays when someone goes back into it and out again
		await maker(page).focus();
		await box(page, 'gc067_size').focus();
		await expect(maker(page)).toHaveValue('Zenith');

		// the first material does, so the list is drawn again with the trims that go with lace, and the other cells still keep what they had
		await choose(page, 'gc067_first', 'Lace');
		await expect(trim(page).locator('option', { hasText: 'Scallop' })).toHaveCount(1);
		await expect(trim(page).locator('option', { hasText: 'Ribbon' })).toHaveCount(0);
		await expect(red(page)).toBeChecked();
		await expect(maker(page)).toHaveValue('Zenith');
		await expect(box(page, 'gc067_size')).toHaveValue('Medium');
		await trim(page).selectOption({ label: 'Scallop' });

		await expect(lining(page).locator('option:checked')).toHaveText('Scallop');
		await saveFormulizeForm(page);
		await expect(lining(page).locator('option:checked')).toHaveText('Scallop');
		await expect(trim(page).locator('option:checked')).toHaveText('Scallop');
		const [[handle]] = dbQuery(`SELECT form_handle FROM ${dbPrefix()}_formulize_id WHERE id_form = ${fid}`);
		expect(dbQuery(`SELECT gc067_colour1, gc067_colour2, gc067_size, gc067_note FROM ${dbPrefix()}_formulize_${handle}`)).toEqual([['Red', 'Black', 'Medium', 'Loose']]);

		// and a saved entry has them all from the start
		await expect(red(page)).toBeChecked();
		await expect(box(page, 'gc067_colour2')).toHaveValue('Black');
		await expect(care(page)).toBeChecked();
		await expect(maker(page)).toHaveValue('Zenith');
		await leavePage(page, listUrl());

		// Another new entry has fields with the same names as the first one did, and the same answers bring the same tables, which have to be
		// drawn all the same. In the drawer, it's on the same page as an entry that was closed without saving.
		for (let i = 0; i < 2; i++) {
			await openEntry(page, page.getByRole('button', { name: `Add ${TITLE}`, exact: true }));
			await choose(page, 'gc067_first', 'Silk');
			await choose(page, 'gc067_second', 'Lace');
			await expect(captions(page, 'gc067_colours', 'columnheader')).toHaveText(['Main Silk', 'Lace', 'Lining']);
			await expect(captions(page, 'gc067_fit', 'columnheader')).toHaveText(['Silk', 'Lace', '', '', '']);
			await expect(box(page, 'gc067_colour2')).toBeVisible();
			await expect(box(page, 'gc067_note')).toBeVisible();
			const agree = dialog => dialog.accept();
			page.on('dialog', agree);
			if (i === 0 && await entryDrawer(page).isVisible()) {
				await entryDrawer(page).locator('.formulize-drawer__close').click();
				await expect(entryDrawer(page)).toBeHidden();
			} else {
				await leavePage(page, listUrl());
			}
			page.off('dialog', agree);
		}
	});

	// afterAll rather than a trailing test(): test.describe.serial skips everything after a failure, so a
	// trailing cleanup test would leave the throwaway forms behind. See 034 for the full rationale.
	test.afterAll(async ({ browser }) => {
		const page = await browser.newPage();
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [TITLE, TRIM_TITLE]);
		await page.close();
	});
});
