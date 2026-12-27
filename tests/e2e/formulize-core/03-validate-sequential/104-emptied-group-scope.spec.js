const { test, expect } = require('@playwright/test');
import {
	login, leavePage, saveFormulizeForm, saveAdminForm, createMuseumForm, deleteMuseumFormsTitled, elementRow, openEntry, openElementSettings, copyPermissions,
	dbQuery, dbPrefix,
} from '../../utils';
import { startElement, finishElement, linkToSource } from '../01-setup/museum-forms';

// An element whose options are limited to one group, when that group is taken out of the limit by Copy Group Permissions. The copy
// makes the target group's settings match the source's, so if the source isn't in the element's scope, the target is taken out too.
// With no groups left, the element has to offer nothing. An empty scope means there's no limit, so it would offer everything.
//
// User lists and linked elements work out their options separately, and keep their scope in different settings, so there's one of each.
// Display Settings can lose their last group the same way. No groups see the element then, or have it disabled, which is right, but
// nothing is selected in the lists on the element's page, and it has to be possible to save them like that.
//
// The form and the group being copied on to are made for this, and deleted at the end.

test.describe.configure({ mode: 'serial' });

const FORM_TITLE = 'Emptied Scope Test';
const PERSON = 'emptiedscope_person';
const COLLECTIONS = 'emptiedscope_collections';
const NOTE = 'emptiedscope_note';
const SCOPE_GROUP = 'Emptied scope group';
const OTHER_GROUP = 'Auditors';
const ALL_COLLECTIONS = ['Ancient History', 'Modern History', 'Coins', 'Weapons'];

let fid = 0;

const groupExists = name => dbQuery(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name = '${name}'`).length > 0;
const displayGroups = page => page.locator('select[name="elements_ele_display[]"]');
const disabledGroups = page => page.locator('select[name="elements_ele_disabled[]"]');
const scopeOptions = page => page.locator('#element-formlink_scope option:checked');

async function deleteScopeGroup(page) {
	await page.goto('/modules/formulize/groups.php');
	const row = page.getByRole('row').filter({ hasText: SCOPE_GROUP });
	await row.getByRole('checkbox').check();
	page.once('dialog', dialog => dialog.accept());
	await page.getByRole('button', { name: 'Delete' }).click();
	await expect(row).toHaveCount(0);
}

/** Open a new entry, and check which people and collections it offers */
async function expectNewEntryToOffer(page, { people, collections }) {
	await page.goto(`/modules/formulize/index.php?fid=${fid}`);
	await openEntry(page, page.getByRole('button', { name: `Add ${FORM_TITLE}`, exact: true }));
	const person = elementRow(page, PERSON).getByRole('combobox');
	await expect(person).toBeVisible();
	const names = await person.locator('option').evaluateAll(options => options.filter(option => /^\d+$/.test(option.value)).map(option => option.text.trim()));
	expect(names).toEqual(people);
	for (const name of ALL_COLLECTIONS) {
		await expect(elementRow(page, COLLECTIONS).getByRole('checkbox', { name, exact: true }), name).toHaveCount(collections.includes(name) ? 1 : 0);
	}
	await leavePage(page, '/modules/formulize/');
}

/** Choose an element's scope on its Options tab, save it, and check that it was kept */
async function setScope(page, handle, label) {
	await openElementSettings(page, handle, 'Options');
	await page.locator('#element-formlink_scope').selectOption({ label });
	await saveAdminForm(page);
	await openElementSettings(page, handle, 'Options');
	await expect(scopeOptions(page)).toHaveText([label]);
}

test.beforeEach(async ({ page }) => {
	await login(page, 'admin');
});

test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, 'admin');
	await deleteMuseumFormsTitled(page, [FORM_TITLE]);
	if (groupExists(SCOPE_GROUP)) {
		await deleteScopeGroup(page);
	}
	await page.close();
});

test('a user list and linked checkboxes are limited to one group', async ({ page }) => {
	await deleteMuseumFormsTitled(page, [FORM_TITLE]);
	if (!groupExists(SCOPE_GROUP)) {
		await page.goto('/modules/formulize/groups.php');
		await page.locator('#formulize_addButton').click();
		await page.getByRole('textbox', { name: 'Group Name' }).fill(SCOPE_GROUP);
		await saveFormulizeForm(page, 'Save');
		await leavePage(page, '/modules/formulize/groups.php');
	}
	fid = await createMuseumForm(page, FORM_TITLE, 'Name');
	await startElement(page, FORM_TITLE, 'selectUsers', 'Person', PERSON);
	await finishElement(page, 'Person');
	await startElement(page, FORM_TITLE, 'checkboxLinked', 'Collections', COLLECTIONS);
	await linkToSource(page, 'Collections: Name');
	await finishElement(page, 'Collections');
	await setScope(page, PERSON, SCOPE_GROUP);
	await setScope(page, COLLECTIONS, SCOPE_GROUP);
	await expectNewEntryToOffer(page, { people: [], collections: [] }); // the group has no members
});

test('a text box is displayed to that group only, and disabled for it', async ({ page }) => {
	await startElement(page, FORM_TITLE, 'text', 'Note', NOTE);
	await finishElement(page, 'Note');
	await openElementSettings(page, NOTE, 'Display Settings');
	await displayGroups(page).selectOption({ label: SCOPE_GROUP });
	await disabledGroups(page).selectOption({ label: SCOPE_GROUP });
	await saveAdminForm(page);
	await openElementSettings(page, NOTE, 'Display Settings');
	await expect(displayGroups(page).locator('option:checked')).toHaveText([SCOPE_GROUP]);
	await expect(disabledGroups(page).locator('option:checked')).toHaveText([SCOPE_GROUP]);
});

test('they offer nothing once a copy has taken that group out', async ({ page }) => {
	await copyPermissions(page, OTHER_GROUP, [SCOPE_GROUP]);
	await expectNewEntryToOffer(page, { people: [], collections: [] });
});

test('their settings say so, and saving them again keeps it that way', async ({ page }) => {
	for (const handle of [PERSON, COLLECTIONS]) {
		await openElementSettings(page, handle, 'Options');
		await expect(scopeOptions(page), handle).toHaveText(['No groups (nothing is included)']);
		await saveAdminForm(page);
		await openElementSettings(page, handle, 'Options');
		await expect(scopeOptions(page), handle).toHaveText(['No groups (nothing is included)']);
	}
	await expectNewEntryToOffer(page, { people: [], collections: [] });
});

test('Display Settings with no groups left in them can be saved, and say so', async ({ page }) => {
	await openElementSettings(page, NOTE, 'Display Settings');
	await expect(displayGroups(page).locator('option:checked')).toHaveCount(0);
	await expect(disabledGroups(page).locator('option:checked')).toHaveCount(0);
	await saveAdminForm(page);
	await openElementSettings(page, NOTE, 'Display Settings');
	await expect(displayGroups(page).locator('option:checked')).toHaveText(['No groups']);
	await expect(disabledGroups(page).locator('option:checked')).toHaveText(['Disable for no groups']);
});

test('and they offer options again when groups are chosen', async ({ page }) => {
	await setScope(page, PERSON, OTHER_GROUP);
	await setScope(page, COLLECTIONS, 'Use all groups');
	await expect(page.locator('#element-formlink_scope option', { hasText: 'No groups' })).toHaveCount(0);
	await expectNewEntryToOffer(page, { people: ['Auditor One'], collections: ALL_COLLECTIONS });
});
