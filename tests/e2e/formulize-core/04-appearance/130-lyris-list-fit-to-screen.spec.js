const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD, E2E_TEST_BASE_URL } from '../config';
import {
	login, dbQuery, dbPrefix, sqlEscape, getSiteTheme, waitForAdminPageReady, saveAdminForm, chooseSiteThemes,
	E2E_THEME,
} from '../../utils';

test.use({ baseURL: E2E_TEST_BASE_URL });

// ============================================================
// Lyris appearance - a list that fits the screen
// ============================================================
// A list screen's "How should the width of the columns in the list be determined?" setting, on its Interface tab,
// has a choice, Fit to the screen, for lists that people read on their phones. In Lyris, list cells don't wrap, so a
// list with natural sizing is as wide as its columns' text, and on a phone the entries scroll sideways. Fit to the
// screen lets the text in the cells wrap, so the list fits the width it has. On a wide screen, where the text fits,
// the columns share the width, as with Full width, and nothing wraps.
//
// The spec makes its own list of the museum's Artifacts, with two columns: Short name, and Appraiser email, which
// Roman Coin and Japanese Coin have, and which the list shows as a link. That's long enough that the list doesn't
// fit a phone with natural sizing. Each column's narrowest is its longest word, apart from a link, which can break
// anywhere, so with Fit to the screen the list fits a 320 pixel wide phone.
//
// Lists only draw this way in Lyris, so the spec switches the site to Lyris, and puts it back on the run's theme at
// the end. Everything is done through the admin UI and the list itself, and the database is only read.

test.describe.configure({ mode: 'serial' });

const SCREEN_TITLE = 'E2E Fit to the screen list';
const SCREEN_HANDLE = 'e2e_fit_to_screen_list';
const PHONE = { width: 320, height: 640 };
const DESKTOP = { width: 1280, height: 800 };

let fid = 0;
let sid = 0;

async function adminPage(browser) {
	const page = await browser.newPage({ baseURL: E2E_TEST_BASE_URL });
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	return page;
}

function screenIdTitled(title) {
	const rows = dbQuery(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE fid = ${fid} AND title = '${sqlEscape(title)}'`);
	return rows.length ? parseInt(rows[0][0], 10) : 0;
}

// Delete a screen from its form's Screens tab, the way an administrator does
async function deleteScreen(page, screenId) {
	await page.goto(`/modules/formulize/admin/ui.php?page=form&fid=${fid}&tab=screens`);
	await waitForAdminPageReady(page);
	const remove = page.locator(`a.deletescreen[target="${screenId}"]`);
	await expect(remove).toBeVisible();
	page.once('dialog', dialog => dialog.accept());
	await remove.click();
	// the save reloads the page without the screen
	await expect(remove).toHaveCount(0, { timeout: 60000 });
	await waitForAdminPageReady(page);
}

async function openInterfaceTab(page) {
	await page.goto(`/modules/formulize/admin/ui.php?page=screen&fid=${fid}&sid=${sid}&tab=interface`);
	await waitForAdminPageReady(page);
	await expect(page.locator('input[name="screens-columnwidthmode"][value="fit"]')).toBeVisible();
}

// The list, as it is drawn in a window of the given size
async function openList(page, size) {
	await page.setViewportSize(size);
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await page.waitForLoadState('load');
	await expect(page.locator('.lyris-list-table tr.entry-row').first()).toBeVisible();
	return page.locator('#formulize-list-of-entries');
}

// How much wider the entries are than the part of them that can be seen: more than 0 means they scroll sideways
async function sidewaysOverflow(listBody) {
	return listBody.evaluate(body => body.scrollWidth - body.clientWidth);
}

test.beforeAll(async ({ browser }) => {
	test.setTimeout(300000);
	fid = parseInt(dbQuery(`SELECT id_form FROM ${dbPrefix()}_formulize_id WHERE form_title = 'Artifacts'`)[0][0], 10);
	const page = await adminPage(browser);
	try {
		expect(getSiteTheme().site).toBe(E2E_THEME);
		// left behind by a run that was killed outright
		const leftover = screenIdTitled(SCREEN_TITLE);
		if (leftover) {
			await deleteScreen(page, leftover);
		}
		if (E2E_THEME !== 'Lyris') {
			await chooseSiteThemes(page, 'Lyris', 'Lyris');
		}

		// the spec's own list of artifacts
		await page.goto(`/modules/formulize/admin/ui.php?page=form&fid=${fid}&tab=screens`);
		await waitForAdminPageReady(page);
		await page.getByRole('link', { name: 'Create a new Screen' }).click();
		await waitForAdminPageReady(page);
		await page.getByRole('textbox', { name: 'Name of the screen:' }).fill(SCREEN_TITLE);
		await page.getByLabel('What kind of screen is this:').selectOption('listOfEntries');
		await page.getByRole('textbox', { name: 'Handle for the screen:' }).fill(SCREEN_HANDLE);
		await saveAdminForm(page);
		await waitForAdminPageReady(page);
		sid = screenIdTitled(SCREEN_TITLE);
		expect(sid).toBeGreaterThan(0);

		// with two columns
		const entriesTab = `/modules/formulize/admin/ui.php?page=screen&fid=${fid}&sid=${sid}&tab=entries`;
		await page.goto(entriesTab);
		await waitForAdminPageReady(page);
		await page.locator('#cols-0').selectOption('artifacts_short_name');
		await page.getByRole('button', { name: 'Add Column' }).click();
		await page.locator('#cols-1').selectOption('artifacts_appraiser_email');
		await saveAdminForm(page);
		await page.goto(entriesTab);
		await waitForAdminPageReady(page);
		await expect(page.locator('#cols-0')).toHaveValue('artifacts_short_name');
		await expect(page.locator('#cols-1')).toHaveValue('artifacts_appraiser_email');
	} finally {
		await page.close();
	}
});

test.afterAll(async ({ browser }) => {
	test.setTimeout(300000);
	const page = await adminPage(browser);
	try {
		const screenId = screenIdTitled(SCREEN_TITLE);
		if (screenId) {
			await deleteScreen(page, screenId);
		}
		if (getSiteTheme().site !== E2E_THEME || getSiteTheme().admin !== E2E_THEME) {
			await chooseSiteThemes(page, E2E_THEME, E2E_THEME);
		}
	} finally {
		await page.close();
	}
	expect(screenIdTitled(SCREEN_TITLE)).toBe(0);
	expect(getSiteTheme().site).toBe(E2E_THEME);
});

test.beforeEach(async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
});

test.describe('Fit to the screen', () => {

	test('With natural sizing, the list is wider than a phone, and its entries scroll sideways', async ({ page }) => {
		await openInterfaceTab(page);
		await expect(page.locator('input[name="screens-columnwidthmode"][value="natural"]')).toBeChecked();
		const listBody = await openList(page, PHONE);
		await expect(page.locator('.lyris-list-table')).not.toHaveClass(/lyris-list-table--fit-columns/);
		expect(await sidewaysOverflow(listBody)).toBeGreaterThan(0);
	});

	test('The Interface tab offers Fit to the screen, and keeps it', async ({ page }) => {
		await openInterfaceTab(page);
		const fit = page.locator('input[name="screens-columnwidthmode"][value="fit"]');
		await expect(page.locator('label[for="fit"]')).toContainText('Fit to the screen');
		await fit.check();
		// the pixel width is only asked for with Fixed pixel width
		await expect(page.locator('#columnwidth-container')).toBeHidden();
		await saveAdminForm(page);

		await openInterfaceTab(page);
		await expect(fit).toBeChecked();
		expect(dbQuery(`SELECT columnwidthmode FROM ${dbPrefix()}_formulize_screen_listofentries WHERE sid = ${sid}`)[0][0]).toBe('fit');
	});

	test('On a phone, the list fits the screen, and the whole email shows', async ({ page }) => {
		const listBody = await openList(page, PHONE);
		const table = page.locator('.lyris-list-table');
		await expect(table).toHaveClass(/lyris-list-table--fit-columns/);
		// drawn like Full width: no spacer column, and no minimum width for the filters
		await expect(table).not.toHaveClass(/lyris-list-table--filter-columns/);
		await expect(table.locator('.formulize-spacer')).toHaveCount(0);
		expect(await sidewaysOverflow(listBody)).toBeLessThanOrEqual(0);
		// the whole email is on the screen, inside the entries' visible width
		const email = table.locator('td.column a[href^="mailto:"]').first();
		await expect(email).toHaveText('appraiser@museum.example');
		const bodyBox = await listBody.boundingBox();
		const emailBox = await email.boundingBox();
		expect(emailBox.x).toBeGreaterThanOrEqual(bodyBox.x);
		expect(emailBox.x + emailBox.width).toBeLessThanOrEqual(bodyBox.x + bodyBox.width + 1);
	});

	test('On a wide screen, the columns share the width and nothing wraps', async ({ page }) => {
		const listBody = await openList(page, DESKTOP);
		const table = page.locator('.lyris-list-table');
		await expect(table).toHaveClass(/lyris-list-table--fit-columns/);
		expect(await sidewaysOverflow(listBody)).toBeLessThanOrEqual(0);
		// the table reaches across the entries' whole width
		const tableWidth = await table.evaluate(t => t.getBoundingClientRect().width);
		const bodyWidth = await listBody.evaluate(body => body.clientWidth);
		expect(Math.abs(tableWidth - bodyWidth)).toBeLessThanOrEqual(1);
		// and the email is on one line, since there's room for it
		const email = table.locator('td.column a[href^="mailto:"]').first();
		await expect(email).toHaveText('appraiser@museum.example');
		expect(await email.evaluate(a => a.getClientRects().length)).toBe(1);
	});

});
