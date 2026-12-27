const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { login, leavePage, saveFormulizeForm, dbQuery, dbPrefix } from '../../utils';

// Copy Group Permissions, on the Permissions page of the admin UI's Users tab (admin/managepermissions.php), when a group being
// copied to is a template group. Entry groups have the same settings as their template group, so they have to follow it. See
// "Copying permissions from template groups" in ai-context/entries-are-users-and-groups.md.
//
// Auditors, who have no menu links and aren't named by any element, are copied on to Departments - All Users, whose entry groups
// everyone in the museum is in. So it's sequential. Its own permissions are kept in a group made for that, and copied back at the end.

test.describe.configure({ mode: 'serial' });

const TEMPLATE_GROUP = 'Departments - All Users';
const ENTRY_GROUPS = ['Ancient History - All Users', 'Modern History - All Users'];
const OTHER_GROUP = 'Auditors';
const KEEPER = 'Copy test keeper';

let before = null;
let copiedOver = false;

const groupId = name => {
	const rows = dbQuery(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name = '${name}'`);
	return rows.length ? parseInt(rows[0][0], 10) : 0;
};

/** What a group is given: its permissions, menu links and filters, and the elements whose settings name it */
function settingsOf(name) {
	const id = groupId(name);
	const list = sql => dbQuery(sql).map(row => row.join(' ')).sort();
	return {
		permissions: list(`SELECT gperm_modid, gperm_itemid, gperm_name FROM ${dbPrefix()}_group_permission WHERE gperm_groupid = ${id}`),
		menuLinks: list(`SELECT menu_id, default_screen FROM ${dbPrefix()}_formulize_menu_permissions WHERE group_id = ${id}`),
		filters: list(`SELECT fid, filter FROM ${dbPrefix()}_formulize_group_filters WHERE groupid = ${id}`),
		// the scope of a linked element is a list of group ids in its options
		scopeOfElements: list(`SELECT ele_handle FROM ${dbPrefix()}_formulize WHERE ele_value REGEXP '"formlink_scope";s:[0-9]+:"([0-9]+,)*${id}(,[0-9]+)*"'`),
	};
}

const settingsOfAll = () => Object.fromEntries([TEMPLATE_GROUP, ...ENTRY_GROUPS].map(name => [name, settingsOf(name)]));

/** Copy one group's permissions to others, the way a webmaster does */
async function copyPermissions(page, from, to) {
	await page.goto('/modules/formulize/admin/ui.php?page=users&view=permissions');
	await page.getByRole('combobox').selectOption({ label: from });
	for (const name of to) {
		await page.getByRole('checkbox', { name, exact: true }).check();
	}
	page.once('dialog', dialog => dialog.accept());
	await Promise.all([page.waitForEvent('load'), page.getByRole('button', { name: 'Copy' }).click()]);
	await expect(page.getByRole('heading', { name: 'Copy Group Permissions' })).toBeVisible();
	await expect(page.getByText('Error: could not')).toHaveCount(0);
}

/** The words of the links in someone's menu */
async function menuOf(browser, username) {
	const page = await browser.newPage();
	await login(page, username, '12345');
	await page.goto('/modules/formulize/application.php?id=all');
	const links = (await page.locator('#mainmenu a').allTextContents()).map(text => text.trim());
	await page.close();
	return links;
}

async function deleteKeeper(page) {
	await page.goto('/modules/formulize/groups.php');
	const row = page.getByRole('row').filter({ hasText: KEEPER });
	if (await row.count()) {
		await row.getByRole('checkbox').check();
		page.once('dialog', dialog => dialog.accept());
		await page.getByRole('button', { name: 'Delete' }).click();
		await expect(row).toHaveCount(0);
	}
}

test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	if (copiedOver) {
		await copyPermissions(page, KEEPER, [TEMPLATE_GROUP]); // a test failed before it was put back
	}
	if (groupId(KEEPER)) {
		await copyPermissions(page, OTHER_GROUP, [KEEPER]); // so no element names the group once it's gone
		await deleteKeeper(page);
	}
	await page.close();
});

test('a group made to keep the permissions gets a copy of them', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	if (!groupId(KEEPER)) {
		await page.goto('/modules/formulize/groups.php');
		await page.locator('#formulize_addButton').click();
		await page.getByRole('textbox', { name: 'Group Name' }).fill(KEEPER);
		await saveFormulizeForm(page, 'Save');
		await leavePage(page, '/modules/formulize/groups.php');
	}
	before = settingsOfAll();
	expect(before[TEMPLATE_GROUP].menuLinks.length).toBeGreaterThan(0);
	expect(before[TEMPLATE_GROUP].scopeOfElements).toContain('artifacts_collections');
	for (const name of ENTRY_GROUPS) {
		expect(before[name], name).toEqual(before[TEMPLATE_GROUP]);
	}
	await copyPermissions(page, TEMPLATE_GROUP, [KEEPER]);
	expect(settingsOf(KEEPER)).toEqual(before[TEMPLATE_GROUP]);
	expect(settingsOfAll()).toEqual(before);
});

test('copying on to a template group changes its entry groups too', async ({ page, browser }) => {
	expect(await menuOf(browser, 'ahstaff')).toContain('Artifacts');
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	copiedOver = true;
	await copyPermissions(page, OTHER_GROUP, [TEMPLATE_GROUP]);
	const auditors = settingsOf(OTHER_GROUP);
	expect(auditors).not.toEqual(before[TEMPLATE_GROUP]);
	for (const name of [TEMPLATE_GROUP, ...ENTRY_GROUPS]) {
		expect(settingsOf(name), name).toEqual(auditors);
	}
	expect(await menuOf(browser, 'ahstaff')).not.toContain('Artifacts');
});

test('and copying the permissions back restores them all', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await copyPermissions(page, KEEPER, [TEMPLATE_GROUP]);
	expect(settingsOfAll()).toEqual(before);
	copiedOver = false;
	expect(await menuOf(browser, 'ahstaff')).toContain('Artifacts');
});

test('a group copied to itself keeps its permissions', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await copyPermissions(page, KEEPER, [KEEPER]);
	expect(settingsOf(KEEPER)).toEqual(before[TEMPLATE_GROUP]);
});
