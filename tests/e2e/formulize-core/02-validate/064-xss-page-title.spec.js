const { test, expect } = require('@playwright/test');
import { login, saveAdminForm, saveFormulizeForm, waitForAdminPageReady, createMuseumForm, deleteMuseumFormsTitled, setCodeMirrorValue, dbQuery, dbPrefix, openEntry, entryArea, saveAndCloseEntry, leavePage } from '../../utils';

/**
 * The page title, set by setTitleOfPageInTemplate(), when an entry's principal identifier holds markup.
 *
 * The themes print the title inside <title> as it is. A text box stores what was typed escaped, but a derived value
 * is stored as its formula made it, and a formula gets the values it uses decoded. So a derived principal identifier
 * built from a text box carries whatever was typed into the title. A </title> in it would end the element, and the
 * rest would be drawn in the page.
 *
 * The formula here wraps the typed name in <b>, the way an admin might, and the name ends with a </title> and an
 * <img> with an onerror. The title must show the name once, with an ampersand shown as one, no tags, and the rest of
 * the title after it, and nothing in the payload may run.
 */

const FORM_TITLE = 'XSS Page Title Test';
const NAME = 'Tom & Jerry';
const PROBE = 'xss-title-probe-064';
const PAYLOAD = `${NAME}</title><img src=x class="${PROBE}" onerror="window.__xssTitle064=1">`;

let testFid = 0;
let testEntryId = 0;

test.describe.serial('The page title of an entry whose principal identifier holds markup', () => {

	test('build a form whose principal identifier is a derived value built from a text box', async ({ page }) => {
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [FORM_TITLE]);

		testFid = await createMuseumForm(page, FORM_TITLE);
		expect(testFid).toBeGreaterThan(0);

		const newElementUrl = type => `/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${testFid}&aid=0&type=${type}`;

		// the first element of a form starts as its principal identifier, so say no for this one
		await page.goto(newElementUrl('text'));
		await waitForAdminPageReady(page);
		await page.locator('input[name="elements-ele_caption"]').fill('Given Name');
		await page.locator('input[name="elements-ele_handle"]').fill('title064_text');
		await page.locator('#pino').check();
		await saveAdminForm(page);

		await page.goto(newElementUrl('derived'));
		await waitForAdminPageReady(page);
		await page.locator('input[name="elements-ele_caption"]').fill('Title Name');
		await page.locator('input[name="elements-ele_handle"]').fill('title064_name');
		await page.locator('#piyes').check();
		await page.getByRole('link', { name: 'Options' }).click();
		await setCodeMirrorValue(page, 'textarea[name="elements-ele_value[0]"]', '$value = "<b>" . $title064_text . "</b>";');
		await saveAdminForm(page);

		// the derived element is the principal identifier, or the title would come from somewhere else
		const piRows = dbQuery(`SELECT f.pi FROM ${dbPrefix()}_formulize_id f JOIN ${dbPrefix()}_formulize e ON e.ele_id = f.pi WHERE f.id_form = ${testFid} AND e.ele_handle = 'title064_name'`);
		expect(piRows.length).toBe(1);
	});

	test('add an entry with markup in the name', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(`/modules/formulize/index.php?fid=${testFid}`);
		await openEntry(page, page.getByRole('button', { name: `Add ${FORM_TITLE}`, exact: true }));
		await entryArea(page).getByLabel('Given Name').fill(PAYLOAD);
		await saveFormulizeForm(page);
		await saveAndCloseEntry(page);

		const formHandle = dbQuery(`SELECT form_handle FROM ${dbPrefix()}_formulize_id WHERE id_form = ${testFid}`)[0][0];
		const entryRows = dbQuery(`SELECT entry_id FROM ${dbPrefix()}_formulize_${formHandle} ORDER BY entry_id DESC LIMIT 1`);
		testEntryId = parseInt(entryRows[0][0], 10);
		expect(testEntryId).toBeGreaterThan(0);
	});

	test('the entry\'s page title shows the name as text, and nothing in it runs', async ({ page }) => {
		page.on('dialog', async dialog => {
			throw new Error(`XSS executed - unexpected dialog fired: ${dialog.message()}`);
		});
		await login(page, 'admin');

		// an entry opened by its address is shown full screen, in both themes, so the page has the entry's title
		const listUrl = `/modules/formulize/index.php?fid=${testFid}`;
		await page.goto(`${listUrl}&ve=${testEntryId}`);
		await expect(entryArea(page).getByLabel('Given Name')).toBeVisible();

		// the name once, with no tags and the ampersand shown as one, and the rest of the title after it. A </title>
		// that got through would end the title at the name
		await expect(page).toHaveTitle(/^Tom & Jerry : [^<>]+$/);

		// the image would have failed to load, and its onerror run, by the time the page's load event fires
		await page.waitForLoadState('load');
		await expect(page.locator(`img.${PROBE}[onerror]`)).toHaveCount(0);
		expect(await page.evaluate(() => window.__xssTitle064)).toBeUndefined();

		await leavePage(page, listUrl);
		await expect(page.getByText(/Showing entries:/).first()).toBeVisible({ timeout: 30000 });
	});

	// afterAll rather than a last test, because a serial describe skips the rest after a failure
	test.afterAll(async ({ browser }) => {
		const page = await browser.newPage();
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [FORM_TITLE]);
		await page.close();
	});
});
