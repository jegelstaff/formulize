const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { login, leavePage, saveFormulizeForm, saveAdminForm, waitForAdminPageReady, showPermissionsFor, setMenuEntryGroups, copyPermissions, groupRowCounts, dbQuery, dbPrefix } from '../../utils';
import { formId } from '../01-setup/museum-forms';

// Copy Group Permissions, on the Permissions page of the admin UI's Users tab (admin/managepermissions.php), when a group being
// copied to is a template group. Entry groups have the same settings as their template group, so they have to follow it. See
// "Copying permissions from template groups" in ai-context/entries-are-users-and-groups.md.
//
// Auditors, who aren't named by any element, are copied on to Departments - All Users, whose entry groups everyone in the museum is
// in. So it's sequential. The template group's own permissions are kept in a group made for that, and copied back at the end. First, Auditors are given
// one of each kind of row a group can have, through the admin UI: a per-group filter, a group scope, and a menu link. Their own
// settings are kept in another group made for that, and copied back at the end, which deletes that group through the system's Groups page.
//
// Deleting a group takes away everything it was given. Deleting the entry that made a group does too, which 105 checks.

test.describe.configure({ mode: 'serial' });

const TEMPLATE_GROUP = 'Departments - All Users';
const ENTRY_GROUPS = ['Ancient History - All Users', 'Modern History - All Users'];
const OTHER_GROUP = 'Auditors';
const KEEPER = 'Copy test keeper';
const AUDITORS_KEEPER = 'Copy test auditors keeper';
const ALL_ROWS = ['permissions', 'menuLinks', 'filters', 'scope'];

let before = null;
let auditorsBefore = null;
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
		// the groups whose entries it sees, where it sees only some
		scope: list(`SELECT fid, view_groupid FROM ${dbPrefix()}_formulize_groupscope_settings WHERE groupid = ${id}`),
		// the scope of a linked element is a list of group ids in its options
		scopeOfElements: list(`SELECT ele_handle FROM ${dbPrefix()}_formulize WHERE ele_value REGEXP '"formlink_scope";s:[0-9]+:"([0-9]+,)*${id}(,[0-9]+)*"'`),
	};
}

const settingsOfAll = () => Object.fromEntries([TEMPLATE_GROUP, ...ENTRY_GROUPS].map(name => [name, settingsOf(name)]));

/** The words of the links in someone's menu */
async function menuOf(browser, username) {
	const page = await browser.newPage();
	await login(page, username, '12345');
	await page.goto('/modules/formulize/application.php?id=all');
	const links = (await page.locator('#mainmenu a').allTextContents()).map(text => text.trim());
	await page.close();
	return links;
}

/** Make a group on the Groups page, unless it's there already */
async function makeGroup(page, name) {
	if (!groupId(name)) {
		await page.goto('/modules/formulize/groups.php');
		await page.locator('#formulize_addButton').click();
		await page.getByRole('textbox', { name: 'Group Name' }).fill(name);
		await saveFormulizeForm(page, 'Save');
		await leavePage(page, '/modules/formulize/groups.php');
	}
}

/** Delete a group on the Groups page */
async function deleteGroup(page, name) {
	await page.goto('/modules/formulize/groups.php');
	const row = page.getByRole('row').filter({ hasText: name });
	if (await row.count()) {
		await row.getByRole('checkbox').check();
		page.once('dialog', dialog => dialog.accept());
		await page.getByRole('button', { name: 'Delete' }).click();
		await expect(row).toHaveCount(0);
	}
}

const deleteKeeper = page => deleteGroup(page, KEEPER);

/** Expect a group to have rows of every kind, so that copying and deleting them is tested */
function expectEveryKindOfRow(name) {
	const settings = settingsOf(name);
	for (const kind of ALL_ROWS) {
		expect(settings[kind].length, `${name} has ${kind}`).toBeGreaterThan(0);
	}
}


test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	if (copiedOver) {
		await copyPermissions(page, KEEPER, [TEMPLATE_GROUP]); // a test failed before it was put back
	}
	if (groupId(AUDITORS_KEEPER)) {
		await copyPermissions(page, AUDITORS_KEEPER, [OTHER_GROUP]); // a test failed before Auditors had their own settings back
		await deleteGroup(page, AUDITORS_KEEPER);
	}
	if (groupId(KEEPER)) {
		await copyPermissions(page, OTHER_GROUP, [KEEPER]); // so no element names the group once it's gone
		await deleteKeeper(page);
	}
	await page.close();
});

test('Auditors are given a per-group filter, a group scope and a menu link', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	if (groupId(AUDITORS_KEEPER)) {
		await copyPermissions(page, AUDITORS_KEEPER, [OTHER_GROUP]); // left by a run that was killed
	}
	await makeGroup(page, AUDITORS_KEEPER);
	await copyPermissions(page, OTHER_GROUP, [AUDITORS_KEEPER]);
	auditorsBefore = settingsOf(OTHER_GROUP);
	expect(settingsOf(AUDITORS_KEEPER)).toEqual(auditorsBefore);

	// on the Artifacts form, which other forms take their permissions from: they see the entries of All Curators, and only the
	// artifacts from before the common era
	const fid = formId('Artifacts');
	const auditorsId = groupId(OTHER_GROUP);
	await page.goto(`/modules/formulize/admin/ui.php?page=form&fid=${fid}&tab=permissions`);
	await showPermissionsFor(page, [OTHER_GROUP]);
	const panel = page.getByRole('group', { name: OTHER_GROUP });
	await panel.locator(`input[name="${fid}_${auditorsId}_view_groupscope"]`).check();
	await panel.getByRole('link', { name: '[Customize]' }).click();
	await panel.locator(`select[name="groupsscope_choice_${fid}_${auditorsId}[]"]`).selectOption({ label: 'All Curators' });
	const filter = `${fid}_${auditorsId}_filter`;
	await panel.locator(`select[name="new_${filter}_element"]`).selectOption({ label: 'Era' });
	await panel.locator(`select[name="new_${filter}_op"]`).selectOption('=');
	await panel.locator(`input[name="new_${filter}_term"]`).fill('BCE');
	await saveAdminForm(page, panel.getByRole('button', { name: 'Add another condition' }));
	await waitForAdminPageReady(page);

	// and links in the menu to two forms they can see, Locations and Loan Requests, as well as the groups that have them already.
	// With only one link in someone's menu, logging in goes straight to it.
	for (const [link, groupsList] of [['Locations', 'groups6'], ['Loan Requests', 'groups7']]) {
		// the menu's list of groups leaves out entry groups, which follow their form-based group
		const groups = dbQuery(`SELECT g.name FROM ${dbPrefix()}_formulize_menu_permissions AS p
			JOIN ${dbPrefix()}_groups AS g ON g.groupid = p.group_id JOIN ${dbPrefix()}_formulize_menu_links AS l ON l.menu_id = p.menu_id
			WHERE l.link_text = '${link}' AND (g.entry_id IS NULL OR g.entry_id = 0)`).map(row => row[0]);
		await setMenuEntryGroups(page, 'Museum', link, groupsList, [...new Set([...groups, OTHER_GROUP])]);
	}

	expectEveryKindOfRow(OTHER_GROUP);
	expect(settingsOf(OTHER_GROUP).scope).toContain(`${fid} ${groupId('All Curators')}`);
	expect(settingsOf(OTHER_GROUP).filters.some(filter => filter.startsWith(`${fid} `) && filter.includes('BCE'))).toBe(true);
});

test('a group made to keep the permissions gets a copy of them', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await makeGroup(page, KEEPER);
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
	expectEveryKindOfRow(TEMPLATE_GROUP); // its filter, scope and menu link came from Auditors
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

test('deleting a group takes away everything it was given', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await copyPermissions(page, OTHER_GROUP, [KEEPER]); // so no element names the group once it's gone, and it has every kind of row
	const id = groupId(KEEPER);
	expectEveryKindOfRow(KEEPER);
	await deleteKeeper(page);
	expect(groupId(KEEPER)).toBe(0);
	for (const [table, left] of Object.entries(groupRowCounts(id))) {
		expect(left, `rows left in ${table}`).toBe(0);
	}
});

test('Auditors get their own settings back, and the system\'s Groups page deletes a group the same way', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await copyPermissions(page, AUDITORS_KEEPER, [OTHER_GROUP]);
	expect(settingsOf(OTHER_GROUP)).toEqual(auditorsBefore);
	const id = groupId(AUDITORS_KEEPER);
	expect(settingsOf(AUDITORS_KEEPER).permissions.length).toBeGreaterThan(0);
	await page.goto(`/modules/system/admin.php?fct=groups&op=del&g_id=${id}`);
	await page.locator(`form:has(input[name="g_id"][value="${id}"]) input[type="submit"]`).first().click();
	await expect.poll(() => groupId(AUDITORS_KEEPER)).toBe(0);
	for (const [table, left] of Object.entries(groupRowCounts(id))) {
		expect(left, `rows left in ${table}`).toBe(0);
	}
});
