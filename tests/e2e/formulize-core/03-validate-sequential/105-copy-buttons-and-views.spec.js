const { test, expect } = require('@playwright/test');
import {
	login, leavePage, saveFormulizeForm, saveAdminForm, waitForAdminPageReady, waitForJQueryAnimations, createMuseumForm, deleteMuseumFormsTitled,
	copyPermissions, groupRowCounts, saveCurrentViewAs, enableEntriesAreGroups, openEntry, entryArea, saveAndCloseEntry, dbQuery, dbPrefix,
} from '../../utils';
import { museumAppId } from '../01-setup/museum-forms';

// Copy Group Permissions, and the settings that name groups on a list: which groups see each custom button, and which groups a saved
// view is published to. The target group ends up seeing the buttons and views that the source group sees, and no others.
//
// A button whose only group is taken out is seen by nobody. That's not the same as a button that never had groups chosen, which
// everyone sees, though the list of groups on its page has nothing selected either way. So saving the page has to keep them apart.
//
// When an entry makes a new group, the group joins the buttons and views that its template group was chosen for. Deleting the entry
// deletes the group, and everything it was given.
//
// The form, which makes a group for each entry, and the group being copied on to are made for this, and deleted at the end.

test.describe.configure({ mode: 'serial' });

const FORM_TITLE = 'Copied Buttons Test';
const TARGET_GROUP = 'Copied buttons group';
const SOURCE_GROUP = 'Auditors';
const OTHER_GROUP = 'All Curators';
const ENTRY = 'Copied buttons entry';
const ENTRY_GROUP = `${ENTRY} - All Users`;

// each button and view, by the groups chosen for it
const BUTTONS = [
	{ handle: 'for_the_source', groups: [SOURCE_GROUP, OTHER_GROUP] },
	{ handle: 'for_the_target', groups: [TARGET_GROUP] },
	{ handle: 'for_everyone', groups: [] },
];
const VIEWS = [
	{ name: 'View for the source', groups: [SOURCE_GROUP, OTHER_GROUP] },
	{ name: 'View for the target', groups: [TARGET_GROUP] },
	{ name: 'View for the target and others', groups: [TARGET_GROUP, OTHER_GROUP] },
];

let fid = 0;
let sid = 0;

const groupExists = name => dbQuery(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name = '${name}'`).length > 0;
// the groups the form and its entry make are named after them
const groupsOfTheForm = () => dbQuery(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name LIKE '${FORM_TITLE}%' OR name = '${ENTRY_GROUP}'`).map(row => row[0]);
const groupName = id => dbQuery(`SELECT name FROM ${dbPrefix()}_groups WHERE groupid = ${id}`)[0][0];
const groupsList = (page, index) => page.locator(`select[name="groups_${index}[]"]`);

async function openButtons(page) {
	await page.goto(`/modules/formulize/admin/ui.php?page=screen&aid=${museumAppId(fid)}&fid=${fid}&sid=${sid}`);
	await waitForAdminPageReady(page);
	await page.getByRole('link', { name: 'Custom buttons' }).click();
	await waitForJQueryAnimations(page);
}

/** Open a button's settings, unless they're open already */
async function openButton(page, index) {
	await waitForJQueryAnimations(page);
	const handleBox = page.locator(`input[name="handle_${index}"]`);
	if (!(await handleBox.isVisible())) {
		await page.locator('h3', { hasText: await handleBox.inputValue() }).first().click();
		await waitForJQueryAnimations(page);
	}
	await expect(handleBox).toBeVisible();
}

/** Check which groups are selected for each button, in the order of BUTTONS */
async function expectButtonGroups(page, expected) {
	await openButtons(page);
	for (const [index, groups] of expected.entries()) {
		const selected = await groupsList(page, index).locator('option:checked').allTextContents();
		expect(selected.sort(), BUTTONS[index].handle).toEqual([...groups].sort());
	}
}

/** Whether each button has a list of groups: an empty one is for nobody, and none at all is for everyone */
function buttonsWithGroupLists() {
	const [[stored]] = dbQuery(`SELECT customactions FROM ${dbPrefix()}_formulize_screen_listofentries WHERE sid = ${sid}`);
	return [...stored.matchAll(/"groups";([Na])/g)].map(match => match[1] === 'a');
}

function viewGroups(name) {
	const [[, stored]] = dbQuery(`SELECT sv_name, sv_pubgroups FROM ${dbPrefix()}_formulize_saved_views WHERE sv_name = '${name}'`);
	return stored ? stored.split(',').map(groupName).sort() : [];
}

/** Delete the form, and the groups it made, which stay when a form is deleted. The Groups page doesn't delete those, but the system's does. */
async function deleteFormAndItsGroups(page) {
	await deleteMuseumFormsTitled(page, [FORM_TITLE]);
	for (const id of groupsOfTheForm()) {
		await page.goto(`/modules/system/admin.php?fct=groups&op=del&g_id=${id}`);
		await page.locator(`form:has(input[name="g_id"][value="${id}"]) input[type="submit"]`).first().click();
		await expect.poll(() => groupsOfTheForm()).not.toContain(id);
	}
}

test.beforeEach(async ({ page }) => {
	await login(page, 'admin');
});

test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, 'admin');
	await deleteFormAndItsGroups(page);
	if (groupExists(TARGET_GROUP)) {
		await page.goto('/modules/formulize/groups.php');
		const row = page.getByRole('row').filter({ hasText: TARGET_GROUP });
		await row.getByRole('checkbox').check();
		page.once('dialog', dialog => dialog.accept());
		await page.getByRole('button', { name: 'Delete' }).click();
		await expect(row).toHaveCount(0);
	}
	await page.close();
});

test('a list has custom buttons for different groups', async ({ page }) => {
	await deleteFormAndItsGroups(page);
	if (!groupExists(TARGET_GROUP)) {
		await page.goto('/modules/formulize/groups.php');
		await page.locator('#formulize_addButton').click();
		await page.getByRole('textbox', { name: 'Group Name' }).fill(TARGET_GROUP);
		await saveFormulizeForm(page, 'Save');
		await leavePage(page, '/modules/formulize/groups.php');
	}
	fid = await createMuseumForm(page, FORM_TITLE, 'Name');
	await enableEntriesAreGroups(page);
	await saveAdminForm(page);
	sid = dbQuery(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE fid = ${fid} AND type = 'listOfEntries'`)[0][0];
	await openButtons(page);
	for (const [index, { handle, groups }] of BUTTONS.entries()) {
		// it saves the page, which then reloads with the new button on it
		await saveAdminForm(page, page.getByRole('link', { name: 'Add a custom button' }));
		await openButton(page, index);
		await page.locator(`input[name="handle_${index}"]`).fill(handle);
		await page.locator(`input[name="buttontext_${index}"]`).fill(handle);
		await groupsList(page, index).selectOption(groups.map(label => ({ label })));
		await saveAdminForm(page);
	}
	await expectButtonGroups(page, BUTTONS.map(button => button.groups));
	expect(buttonsWithGroupLists()).toEqual([true, true, false]);
});

test('and saved views published to different groups', async ({ page }) => {
	for (const { name, groups } of VIEWS) {
		await page.goto(`/modules/formulize/index.php?sid=${sid}`); // a view that's loaded would be replaced
		await saveCurrentViewAs(page, name, groups);
	}
	for (const { name, groups } of VIEWS) {
		expect(viewGroups(name), name).toEqual([...groups].sort());
	}
});

test('a group copied on to gets the buttons and views of the source, and loses the others', async ({ page }) => {
	await copyPermissions(page, SOURCE_GROUP, [TARGET_GROUP]);
	await expectButtonGroups(page, [[SOURCE_GROUP, OTHER_GROUP, TARGET_GROUP], [], []]);
	expect(viewGroups('View for the source')).toEqual([SOURCE_GROUP, OTHER_GROUP, TARGET_GROUP].sort());
	expect(viewGroups('View for the target')).toEqual([]);
	expect(viewGroups('View for the target and others')).toEqual([OTHER_GROUP]);
});

test('a button with no groups left stays hidden from everyone when the page is saved', async ({ page }) => {
	expect(buttonsWithGroupLists(), 'the second button is for nobody, and the third is for everyone').toEqual([true, true, false]);
	await openButtons(page);
	await saveAdminForm(page);
	await expectButtonGroups(page, [[SOURCE_GROUP, OTHER_GROUP, TARGET_GROUP], [], []]);
	expect(buttonsWithGroupLists()).toEqual([true, true, false]);
});

test('a group made by a new entry joins the button and view its template group was chosen for', async ({ page }) => {
	const [[templateGroup]] = dbQuery(`SELECT name FROM ${dbPrefix()}_groups WHERE is_group_template = 1 AND form_id = ${fid}`);
	await openButtons(page);
	await openButton(page, 1);
	await groupsList(page, 1).selectOption([{ label: templateGroup }, { label: OTHER_GROUP }]);
	await saveAdminForm(page);
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await saveCurrentViewAs(page, 'View for the template group', [templateGroup]);

	await openEntry(page, page.getByRole('button', { name: `Add ${FORM_TITLE}`, exact: true }));
	await entryArea(page).getByRole('textbox', { name: 'Name' }).fill(ENTRY);
	await saveAndCloseEntry(page);

	await expectButtonGroups(page, [[SOURCE_GROUP, OTHER_GROUP, TARGET_GROUP], [templateGroup, OTHER_GROUP, ENTRY_GROUP], []]);
	expect(viewGroups('View for the template group')).toEqual([templateGroup, ENTRY_GROUP].sort());
	expect(viewGroups('View for the source')).toEqual([SOURCE_GROUP, OTHER_GROUP, TARGET_GROUP].sort());
	expect(buttonsWithGroupLists()).toEqual([true, true, false]);
});

test('deleting the entry deletes the group it made, and everything the group was given', async ({ page }) => {
	const [[entryGroupId]] = dbQuery(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name = '${ENTRY_GROUP}'`);
	// something for it to be given: the permissions of a group that no element names
	await copyPermissions(page, SOURCE_GROUP, [ENTRY_GROUP]);
	expect(groupRowCounts(entryGroupId).group_permission).toBeGreaterThan(0);
	const [[handle]] = dbQuery(`SELECT form_handle FROM ${dbPrefix()}_formulize_id WHERE id_form = ${fid}`);
	const [[entryId]] = dbQuery(`SELECT entry_id FROM ${dbPrefix()}_formulize_${handle} LIMIT 1`);
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await page.locator(`#delete_${entryId}`).check();
	page.once('dialog', dialog => dialog.accept());
	await Promise.all([page.waitForEvent('load'), page.getByRole('button', { name: 'Delete selected' }).click()]);
	await expect.poll(() => groupExists(ENTRY_GROUP)).toBe(false);
	for (const [table, left] of Object.entries(groupRowCounts(entryGroupId))) {
		expect(left, `rows left in ${table}`).toBe(0);
	}
});
