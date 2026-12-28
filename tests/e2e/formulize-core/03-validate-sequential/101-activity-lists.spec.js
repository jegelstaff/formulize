const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import {
	login, leavePage, saveAdminForm, waitForAdminPageReady, waitForJQueryAnimations, createMuseumForm, deleteMuseumFormsTitled, openEntry, entryArea,
	saveAndCloseEntry, saveFormulizeForm, clickListAction, dbQuery, dbPrefix, sqlEscape, ON_LYRIS, setCodeMirrorValue, copyPermissions, groupRowCounts,
} from '../../utils';
import { inheritPermissionsFromArtifacts } from '../01-setup/museum-forms';

/**
 * Activity lists: the cards above the applications on the homepage, and in template screens. See ai-context/activity-lists.md
 *
 * Makes a form of its own, with two activity lists set up on its Activity Lists tab: one of everything, for all the departments'
 * users, and one of what's waiting for each curator to approve. Then ahstaff and curator1 work with the form's entries the way
 * people do, and what each of them is shown is checked. The form gets its permissions from Artifacts, so ahstaff and
 * mhstaff only see their own department's entries, and the curators see everything.
 *
 * A template screen puts two of the lists together in one card.
 *
 * It adds cards to the homepage that other specs go to, so it's sequential. Deleting the form takes them away again.
 */
test.describe.configure({ mode: 'serial' });

const FORM = 'Activity Requests';
const RECENT = 'Recent requests';
const TO_APPROVE = 'Requests to approve';
const SECONDS = 'Treat multiple changes to an entry as a single change if they happen within this many seconds of each other:';
const UNSEEN_ONLY = 'Only show entries the user has not yet seen';
const NOT_SEEN = 'Not looked at yet';
const OWN_UPDATES = 'My updated requests';
const OLDER_SEEN = 'Since this list was made';
const SEEN_BEFORE = 'Count all entries before this date as seen:';
const SEEN_BEFORE_TIME = 'Time';
const HOMEPAGE = '/modules/formulize/application.php?id=all';
const TEMPLATE_SCREEN = 'Activity template';
const TOGETHER = 'What is new'; // two of the lists in one card, in the template screen
const COPY_GROUP = 'Activity list copy test'; // a group made to copy permissions to, and deleted again

let fid = 0;
const listIds = {};

const value = sql => { const rows = dbQuery(sql); return rows.length ? rows[0][0] : null; };
// by the start of its name, because markup typed into it is stored escaped
const entryIdOf = name => value(`SELECT entry_id FROM ${dbPrefix()}_formulize_activity_requests WHERE activity_requests_request LIKE '${sqlEscape(name)}%'`);
const activityTab = () => `/modules/formulize/admin/ui.php?page=form&fid=${fid}&tab=activity-lists`;
const groupIdOf = name => value(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name = '${sqlEscape(name)}'`);
/** The names of the groups a list is given, entry groups included */
const groupsWithList = title => dbQuery(`SELECT g.name FROM ${dbPrefix()}_formulize_activity_list_groups AS l INNER JOIN ${dbPrefix()}_groups AS g ON g.groupid = l.groupid WHERE l.list_id = ${listIds[title]}`).map(row => row[0]);

/** The card for an activity list */
const card = (page, title) => page.locator('.formulize-activity-list').filter({ has: page.getByRole('heading', { name: title, exact: true }) });
/** A line in a card, by the entry's name */
const line = (page, title, name) => card(page, title).locator('.formulize-activity-line').filter({ hasText: name });
/** The marker on a line someone hasn't seen */
const marker = (page, title, name) => line(page, title, name).locator('.formulize-activity-unseen');

/** The two boxes an element has in a list's settings */
const valueAlone = (settings, element) => settings.getByLabel(`Show element value alone: ${element}`, { exact: true });
const nameAndValue = (settings, element) => settings.getByLabel(`Show element name and value: ${element}`, { exact: true });

async function as(browser, username) {
	const page = await browser.newPage();
	await login(page, username);
	return page;
}

async function goHome(page) {
	await leavePage(page, HOMEPAGE);
	await expect(page).toHaveURL(/application\.php\?id=all$/);
}

/** Open an activity list's drawer on the Activity Lists tab, and return the drawer */
async function openListSettings(page, title) {
	await page.goto(activityTab());
	await waitForAdminPageReady(page);
	await waitForJQueryAnimations(page);
	const drawer = page.locator('[id^="drawer-"]').filter({ has: page.locator('h3 .accordion-name', { hasText: new RegExp(`^${title}$`) }) });
	await expect(drawer).toHaveCount(1);
	if (!(await drawer.locator('.accordion-content').isVisible())) {
		await drawer.locator('h3 a').click();
		await waitForJQueryAnimations(page);
	}
	await expect(drawer.getByLabel('Title', { exact: true })).toBeVisible();
	return drawer;
}

const handleFor = title => title.toLowerCase().replace(/ /g, '_');

/**
 * Add an activity list. It shows only entries the person hasn't seen, unless everything is asked for. A new list counts everything
 * already in the form as seen, and this clears that date, unless it's asked to keep it, so the entries made before it are in the list.
 */
async function addList(page, title, { everything = true, keepDate = false } = {}) {
	await page.goto(activityTab());
	await waitForAdminPageReady(page);
	await saveAdminForm(page, page.getByRole('link', { name: 'Add an activity list' }));
	await waitForAdminPageReady(page);
	const drawer = await openListSettings(page, 'New activity list');
	// it has no handle until it has a title of its own, and then the handle follows the title
	await expect(drawer.getByLabel('Handle', { exact: true })).toHaveValue('');
	await drawer.getByLabel('Title', { exact: true }).fill(title);
	await drawer.getByLabel('Title', { exact: true }).press('End');
	await expect(drawer.getByLabel('Handle', { exact: true })).toHaveValue(handleFor(title));
	await expect(drawer.locator('code').first()).toHaveText(`$activityList_${handleFor(title)} = formulize_activityList('${handleFor(title)}');`);
	await expect(drawer.getByLabel(UNSEEN_ONLY)).toBeChecked();
	await expect(drawer.getByLabel(SEEN_BEFORE)).toHaveValue(/^\d{4}-\d{2}-\d{2}$/);
	await expect(drawer.getByLabel(SEEN_BEFORE_TIME, { exact: true })).toHaveValue(/^\d{2}:\d{2}$/);
	if (!keepDate) {
		await drawer.locator('.activity-seen-before').getByRole('button', { name: 'Clear', exact: true }).click();
		await expect(drawer.getByLabel(SEEN_BEFORE)).toHaveValue('');
		await expect(drawer.getByLabel(SEEN_BEFORE_TIME, { exact: true })).toHaveValue('');
	}
	if (everything) {
		await drawer.getByLabel(UNSEEN_ONLY).uncheck();
	}
	await saveAdminForm(page);
	listIds[title] = value(`SELECT list_id FROM ${dbPrefix()}_formulize_activity_lists WHERE fid = ${fid} AND title = '${sqlEscape(title)}'`);
	expect(listIds[title]).not.toBeNull();
}

/** Add a condition to a list with "Add another condition", which saves the page */
async function addCondition(page, title, element, term) {
	const drawer = await openListSettings(page, title);
	const filter = `activitylist${listIds[title]}`;
	await drawer.locator(`select[name="new_${filter}_element"]`).selectOption({ label: element });
	await drawer.locator(`select[name="new_${filter}_op"]`).selectOption('=');
	await drawer.locator(`input[name="new_${filter}_term"]`).fill(term);
	await saveAdminForm(page, drawer.getByRole('button', { name: 'Add another condition' }));
	await waitForAdminPageReady(page);
	await expect((await openListSettings(page, title)).locator(`#activity_conditions_${listIds[title]}`)).toContainText(`${element} = ${term}`);
}

async function openList(page) {
	await page.goto(`/modules/formulize/index.php?fid=${fid}`);
	await expect(page.getByText(/Showing entries|No entries/).first()).toBeVisible();
}

async function addRequest(page, values) {
	await openList(page);
	await openEntry(page, () => clickListAction(page, 'Add Activity Request', { exact: true }));
	for (const [caption, text] of Object.entries(values)) {
		await entryArea(page).getByRole('textbox', { name: caption }).fill(text);
	}
	await saveAndCloseEntry(page);
	await expect.poll(() => entryIdOf(values.Request.split(' <')[0])).not.toBeNull();
}

/** Open an entry from the form's own list */
async function openRequest(page, name) {
	await openList(page);
	const entryId = entryIdOf(name);
	await openEntry(page, page.locator(`a[onclick*="goDetails('${entryId}'"]`).first());
}

async function changeRequest(page, name, values) {
	await openRequest(page, name);
	for (const [caption, text] of Object.entries(values)) {
		await entryArea(page).getByRole('textbox', { name: caption }).fill(text);
	}
	await saveAndCloseEntry(page);
}

// Two changes in the same second can't be told apart, and a person can't make them that fast
const aMomentLater = page => page.waitForTimeout(1100);

/** Delete the group that permissions were copied to, on the Groups page, if it's there */
async function deleteCopyGroup(page) {
	await page.goto('/modules/formulize/groups.php');
	const row = page.getByRole('row').filter({ hasText: COPY_GROUP });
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
	await deleteCopyGroup(page); // left over from a test that didn't finish
	await deleteMuseumFormsTitled(page, [FORM]);
	await page.close();
});

test('make the form', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await deleteMuseumFormsTitled(page, [FORM]); // left over from an interrupted run
	fid = await createMuseumForm(page, FORM, 'Request');
	for (const caption of ['Status', 'Approver', 'Private note']) {
		await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${fid}&aid=0&type=text`);
		await waitForAdminPageReady(page);
		await page.locator('input[name="elements-ele_caption"]').fill(caption);
		if (caption === 'Private note') {
			await page.getByRole('link', { name: 'Display Settings' }).click();
			await page.locator('select[name="elements_ele_display[]"]').selectOption([{ label: 'All Curators' }]);
		}
		await saveAdminForm(page);
	}
	await inheritPermissionsFromArtifacts(page, FORM);
});

test('the Activity Lists tab offers regular and form-based groups, and no deletions without revision history', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto(activityTab());
	await waitForAdminPageReady(page);
	await expect(page.getByRole('link', { name: 'Activity Lists', exact: true })).toBeVisible();
	await expect(page.getByText('This form has no activity lists.')).toBeVisible();

	await addList(page, RECENT);
	let settings = await openListSettings(page, RECENT);
	const groups = settings.getByRole('group', { name: 'Which groups see this list?' }).last();
	await expect(groups).toHaveClass(/formulize-checkbox-list/);
	await expect(groups.getByText('Form-based groups', { exact: true })).toBeAttached();
	await expect(groups.getByLabel('All Curators', { exact: true })).toHaveCount(1);
	await expect(groups.getByLabel('Ancient History - Staff', { exact: true })).toHaveCount(0);

	await expect(settings.getByLabel(SECONDS)).toHaveValue('2');
	await expect(settings.getByLabel('Deleted entries')).toBeDisabled();
	await expect(settings.getByText('Turn on revision history for this form to show deletions in an activity list.')).toBeVisible();

	await groups.getByLabel('Departments - All Users', { exact: true }).check();
	await nameAndValue(settings, 'Status').check();
	await nameAndValue(settings, 'Private note').check();
	await saveAdminForm(page);

	settings = await openListSettings(page, RECENT);
	await expect(settings.getByLabel('Departments - All Users', { exact: true })).toBeChecked();
	await expect(settings.getByLabel('All Curators', { exact: true })).not.toBeChecked();
	await expect(nameAndValue(settings, 'Status')).toBeChecked();

	// the entry groups of the form-based group are given it too
	expect(groupsWithList(RECENT)).toEqual(expect.arrayContaining(['Departments - All Users', 'Ancient History - All Users', 'Modern History - All Users']));

	// and lose it when the form-based group does, without the other form-based group's entry groups losing it
	settings = await openListSettings(page, RECENT);
	await settings.getByLabel('Departments - Staff', { exact: true }).check();
	await saveAdminForm(page);
	await expect.poll(() => groupsWithList(RECENT)).toEqual(expect.arrayContaining(['Departments - Staff', 'Ancient History - Staff', 'Modern History - Staff']));
	settings = await openListSettings(page, RECENT);
	await settings.getByLabel('Departments - Staff', { exact: true }).uncheck();
	await saveAdminForm(page);
	await expect.poll(() => groupsWithList(RECENT).filter(name => name.endsWith(' - Staff'))).toEqual([]);
	expect(groupsWithList(RECENT)).toEqual(expect.arrayContaining(['Departments - All Users', 'Ancient History - All Users', 'Modern History - All Users']));
});

test('a second list of the same form, with conditions, for another group', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await addList(page, TO_APPROVE);
	const settings = await openListSettings(page, TO_APPROVE);
	await settings.getByLabel('All Curators', { exact: true }).check();
	await saveAdminForm(page);
	await addCondition(page, TO_APPROVE, 'Status', 'Pending');
	await addCondition(page, TO_APPROVE, 'Approver', '{USER}');

	// a condition added by mistake is deleted by itself, and only from its own list
	await addCondition(page, TO_APPROVE, 'Request', 'a mistake');
	const conditions = page.locator(`#activity_conditions_${listIds[TO_APPROVE]}`);
	await saveAdminForm(page, conditions.locator('a.conditionsdelete').last());
	await openListSettings(page, TO_APPROVE);
	await expect(conditions).toContainText('Status = Pending');
	await expect(conditions).toContainText('Approver = {USER}');
	await expect(conditions).not.toContainText('a mistake');

	// webmasters aren't in either list's groups, so they get neither
	await page.goto(HOMEPAGE);
	await expect(page.locator('.formulize-app-links')).toBeVisible();
	await expect(page.locator('.formulize-activity-list')).toHaveCount(0);
});

test('a list\'s handle comes from its title, is unique, and only changes when someone changes it', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	const handle = drawer => drawer.getByLabel('Handle', { exact: true });
	let settings = await openListSettings(page, RECENT);
	await expect(handle(settings)).toHaveValue('recent_requests');
	await expect(settings.locator('code').first()).toHaveText("$activityList_recent_requests = formulize_activityList('recent_requests');");
	await expect(settings.locator('code').last()).toHaveText('<{$activityList_recent_requests}>');

	// the example code changes as a handle is typed, to what it will be once it's saved
	for (const [typed, saved] of [['My List-2!', 'my_list_2'], ['2025', 'list_2025'], ['_recent_requests', 'recent_requests']]) {
		await handle(settings).fill(typed);
		await handle(settings).press('End');
		await expect(settings.locator('code').first()).toHaveText(`$activityList_${saved} = formulize_activityList('${saved}');`);
		await expect(settings.locator('code').last()).toHaveText(`<{$activityList_${saved}}>`);
	}
	await handle(settings).fill('recent_requests');

	// template screens use the handle, so a new title leaves it alone
	await settings.getByLabel('Title', { exact: true }).fill('Renamed requests');
	await settings.getByLabel('Title', { exact: true }).press('End');
	await expect(handle(settings)).toHaveValue('recent_requests');
	await saveAdminForm(page);
	settings = await openListSettings(page, 'Renamed requests');
	await expect(handle(settings)).toHaveValue('recent_requests');
	await settings.getByLabel('Title', { exact: true }).fill(RECENT);
	await saveAdminForm(page);

	// another list can't have the same one, and what's typed is made into a handle
	settings = await openListSettings(page, TO_APPROVE);
	await handle(settings).fill('Recent requests');
	await saveAdminForm(page);
	await expect(handle(await openListSettings(page, TO_APPROVE))).toHaveValue(`recent_requests_${listIds[TO_APPROVE]}`);
	// a number would be taken for a list's id
	await handle(await openListSettings(page, TO_APPROVE)).fill('2026');
	await saveAdminForm(page);
	await expect(handle(await openListSettings(page, TO_APPROVE))).toHaveValue('list_2026');
	// and with nothing in the box, it's made from the title again
	await handle(await openListSettings(page, TO_APPROVE)).fill('');
	await saveAdminForm(page);
	await expect(handle(await openListSettings(page, TO_APPROVE))).toHaveValue(handleFor(TO_APPROVE));
});

test('each person gets the lists for their groups, with the entries they can see', async ({ browser }) => {
	const ahstaff = await as(browser, 'ahstaff');
	const curator = await as(browser, 'curator1');
	const mhstaff = await as(browser, 'mhstaff');

	for (const page of [ahstaff, curator, mhstaff]) {
		await goHome(page);
		await expect(card(page, RECENT)).toContainText('There is nothing here right now.');
	}
	await expect(card(curator, TO_APPROVE)).toBeVisible();
	await expect(card(ahstaff, TO_APPROVE)).toHaveCount(0);
	await aMomentLater(ahstaff);

	await addRequest(ahstaff, { Request: 'Lamp', Status: 'Pending', Approver: 'Curator One' });
	await addRequest(ahstaff, { Request: 'Table', Status: 'Pending', Approver: 'Curator Two' });

	// their own entries aren't marked
	await goHome(ahstaff);
	await expect(card(ahstaff, RECENT).locator('.formulize-activity-line')).toHaveCount(2);
	await expect(line(ahstaff, RECENT, 'Lamp')).toContainText('New');
	await expect(line(ahstaff, RECENT, 'Lamp')).toContainText('Status: Pending');
	await expect(line(ahstaff, RECENT, 'Lamp')).toContainText('Ancient History Staff');
	await expect(card(ahstaff, RECENT).locator('.formulize-activity-total')).toContainText('2');
	await expect(marker(ahstaff, RECENT, 'Lamp')).toHaveCount(0);

	// a curator sees them, marked, and only the one that's for them is waiting for approval
	await goHome(curator);
	await expect(card(curator, RECENT).locator('.formulize-activity-line')).toHaveCount(2);
	await expect(card(curator, RECENT).locator('.formulize-activity-unseen-count')).toHaveText('2 unseen');
	await expect(marker(curator, RECENT, 'Lamp')).toHaveCount(1);
	await expect(card(curator, TO_APPROVE).locator('.formulize-activity-line')).toHaveCount(1);
	await expect(line(curator, TO_APPROVE, 'Lamp')).toBeVisible();

	// another department's staff can't see the entries, so they aren't in the list
	await goHome(mhstaff);
	await expect(card(mhstaff, RECENT).locator('.formulize-activity-line')).toHaveCount(0);

	for (const page of [ahstaff, curator, mhstaff]) await page.close();
});

test('opening an entry marks it as seen, wherever it is opened, until someone else changes it', async ({ browser }) => {
	const curator = await as(browser, 'curator1');
	const ahstaff = await as(browser, 'ahstaff');

	// from the card. It opens where the form's list would open it, and is seen in both lists.
	await goHome(curator);
	await openEntry(curator, line(curator, RECENT, 'Lamp').getByRole('link', { name: 'Lamp' }));
	await expect(entryArea(curator).getByRole('textbox', { name: 'Request' })).toHaveValue('Lamp');
	expect(/application\.php/.test(curator.url()), 'the drawer opens over the homepage on Lyris, and Anari goes to the form').toBe(ON_LYRIS);
	await goHome(curator);
	await expect(marker(curator, RECENT, 'Lamp')).toHaveCount(0);
	await expect(marker(curator, TO_APPROVE, 'Lamp')).toHaveCount(0);
	await expect(marker(curator, RECENT, 'Table')).toHaveCount(1);
	await expect(card(curator, RECENT).locator('.formulize-activity-unseen-count')).toHaveText('1 unseen');

	// changed by someone else, it's marked again, and now it's been updated
	await aMomentLater(ahstaff);
	await changeRequest(ahstaff, 'Lamp', { Request: 'Lamp and shade' });
	await goHome(curator);
	await expect(line(curator, RECENT, 'Lamp and shade')).toContainText('Updated');
	await expect(marker(curator, RECENT, 'Lamp and shade')).toHaveCount(1);
	await expect(card(curator, RECENT).locator('.formulize-activity-line').first()).toContainText('Lamp and shade');

	// from the form's own list
	await openRequest(curator, 'Lamp and shade');
	await expect(entryArea(curator).getByRole('textbox', { name: 'Request' })).toHaveValue('Lamp and shade');
	await goHome(curator);
	await expect(marker(curator, RECENT, 'Lamp and shade')).toHaveCount(0);

	await curator.close();
	await ahstaff.close();
});

test('mark all as seen is for one list', async ({ browser }) => {
	const ahstaff = await as(browser, 'ahstaff');
	await addRequest(ahstaff, { Request: 'Chair', Status: 'Pending', Approver: 'Curator One' });
	await ahstaff.close();

	const curator = await as(browser, 'curator1');
	await goHome(curator);
	await expect(marker(curator, RECENT, 'Chair')).toHaveCount(1);
	await expect(marker(curator, TO_APPROVE, 'Chair')).toHaveCount(1);
	await aMomentLater(curator);
	await card(curator, RECENT).getByRole('button', { name: 'Mark all as seen' }).click();
	await expect(card(curator, RECENT).locator('.formulize-activity-unseen')).toHaveCount(0);
	await expect(card(curator, RECENT).locator('.formulize-activity-unseen-count')).toBeHidden();
	await curator.reload();
	await expect(card(curator, RECENT).locator('.formulize-activity-unseen')).toHaveCount(0);
	await expect(card(curator, RECENT).getByRole('button', { name: 'Mark all as seen' })).toHaveCount(0);
	await expect(marker(curator, TO_APPROVE, 'Chair')).toHaveCount(1);
	await curator.close();
});

test('an entry leaves a list when it stops meeting the conditions, and people only see the elements they may', async ({ browser }) => {
	const curator = await as(browser, 'curator1');
	await changeRequest(curator, 'Chair', { Status: 'Approved', 'Private note': 'Costs too much' });
	await goHome(curator);
	await expect(line(curator, RECENT, 'Chair')).toContainText('Status: Approved');
	await expect(line(curator, RECENT, 'Chair')).toContainText('Private note: Costs too much');
	await expect(line(curator, TO_APPROVE, 'Chair')).toHaveCount(0);
	await expect(line(curator, TO_APPROVE, 'Lamp and shade')).toHaveCount(1);
	await curator.close();

	const ahstaff = await as(browser, 'ahstaff');
	await goHome(ahstaff);
	await expect(line(ahstaff, RECENT, 'Chair')).toContainText('Status: Approved');
	await expect(line(ahstaff, RECENT, 'Chair')).toContainText('Curator One');
	await expect(marker(ahstaff, RECENT, 'Chair')).toHaveCount(1);
	await expect(line(ahstaff, RECENT, 'Chair')).not.toContainText('Private note');
	await expect(line(ahstaff, RECENT, 'Chair')).not.toContainText('Costs too much');
	await ahstaff.close();
});

test('markup typed into an entry shows as text', async ({ browser }) => {
	const payload = '<img src=x class="activity-probe" onerror="window.__activityXss=1">';
	const ahstaff = await as(browser, 'ahstaff');
	await addRequest(ahstaff, { Request: `Vase ${payload}`, Status: `Lost ${payload}` });
	await goHome(ahstaff);
	await expect(line(ahstaff, RECENT, 'Vase')).toContainText('Status: Lost <img src=x');
	await expect(ahstaff.locator('.activity-probe')).toHaveCount(0);
	expect(await ahstaff.evaluate(() => window.__activityXss)).toBeUndefined();
	await ahstaff.close();
});

test('a webmaster masquerading as someone does not see things for them', async ({ page, browser }) => {
	const ahstaff = await as(browser, 'ahstaff');
	await aMomentLater(ahstaff);
	await changeRequest(ahstaff, 'Table', { Status: 'Pending again' });
	await ahstaff.close();

	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto('/modules/formulize/users.php');
	await page.getByRole('row').filter({ has: page.getByRole('cell', { name: 'curator1', exact: true }) }).getByRole('link', { name: 'Masquerade', exact: true }).click();
	await page.waitForLoadState('load');
	await page.goto(HOMEPAGE);
	await expect(marker(page, RECENT, 'Table')).toHaveCount(1);
	await expect(card(page, RECENT).getByRole('button', { name: 'Mark all as seen' })).toHaveCount(0);
	await openEntry(page, line(page, RECENT, 'Table').getByRole('link', { name: 'Table' }));
	await goHome(page);

	const curator = await as(browser, 'curator1');
	await goHome(curator);
	await expect(marker(curator, RECENT, 'Table')).toHaveCount(1);
	await curator.close();
});

test('with revision history on, deletions show what was deleted, to the people who could see it', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto(`/modules/formulize/admin/ui.php?page=form&fid=${fid}&tab=settings`);
	await waitForAdminPageReady(page);
	await page.locator('#store_revisions-1').check();
	await saveAdminForm(page);
	const settings = await openListSettings(page, RECENT);
	await expect(settings.getByLabel('Deleted entries')).toBeEnabled();
	await settings.getByLabel('Deleted entries').check();
	await saveAdminForm(page);

	// never edited, so the only record of what was in it is the revision that deleting it makes
	const ahstaff = await as(browser, 'ahstaff');
	await addRequest(ahstaff, { Request: 'Stool', Status: 'Pending', Approver: 'Curator Two' });
	const entryId = entryIdOf('Stool');
	await openList(ahstaff);
	await ahstaff.locator(`#delete_${entryId}`).check();
	ahstaff.once('dialog', dialog => dialog.accept());
	await clickListAction(ahstaff, 'Delete selected');
	await expect.poll(() => entryIdOf('Stool')).toBeNull();
	await ahstaff.close();

	const curator = await as(browser, 'curator1');
	await goHome(curator);
	const deleted = line(curator, RECENT, 'Stool');
	await expect(deleted).toContainText('Deleted');
	await expect(deleted).toContainText('Status: Pending');
	await expect(deleted).toContainText('Ancient History Staff');
	await expect(deleted.getByRole('link')).toHaveCount(0);
	await expect(marker(curator, RECENT, 'Stool')).toHaveCount(1);
	await curator.close();

	const mhstaff = await as(browser, 'mhstaff');
	await goHome(mhstaff);
	await expect(card(mhstaff, RECENT)).toBeVisible();
	await expect(line(mhstaff, RECENT, 'Stool')).toHaveCount(0);
	await mhstaff.close();
});

test('a list of only the entries people made themselves that have been changed since', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await addList(page, OWN_UPDATES);
	const settings = await openListSettings(page, OWN_UPDATES);
	await settings.getByLabel('Departments - All Users', { exact: true }).check();
	await settings.getByLabel('New entries').uncheck();
	await settings.getByLabel('Whose entries?').selectOption({ label: 'The person\'s own entries' });
	await settings.getByLabel('The most entries to show').fill('2');
	await settings.getByLabel('Only show entries from this many days').fill('1');
	await saveAdminForm(page);

	// ahstaff made all the entries. Lamp, Table and Chair have been changed, Chair by a curator, and Vase hasn't.
	const ahstaff = await as(browser, 'ahstaff');
	await goHome(ahstaff);
	const own = card(ahstaff, OWN_UPDATES);
	await expect(own.locator('.formulize-activity-line')).toHaveCount(2);
	await expect(own.locator('.formulize-activity-total')).toContainText('3');
	await expect(own.locator('.formulize-activity-line').first()).toContainText('Table');
	await expect(own.locator('.formulize-activity-line').first()).toContainText('Updated');
	await expect(line(ahstaff, OWN_UPDATES, 'Vase')).toHaveCount(0);
	await ahstaff.close();

	const curator = await as(browser, 'curator1');
	await goHome(curator);
	await expect(card(curator, OWN_UPDATES)).toContainText('There is nothing here right now.');
	await expect(card(curator, OWN_UPDATES).locator('.formulize-activity-total')).toContainText('0');
	await curator.close();
});

test('the value of an element is shown alone, or with its name', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	let settings = await openListSettings(page, RECENT);
	await expect(nameAndValue(settings, 'Status')).toBeChecked();
	await expect(valueAlone(settings, 'Status')).not.toBeChecked();
	await expect(valueAlone(settings, 'Approver')).not.toBeChecked();
	await expect(nameAndValue(settings, 'Approver')).not.toBeChecked();

	// ticking one box unticks the other
	await valueAlone(settings, 'Status').check();
	await expect(nameAndValue(settings, 'Status')).not.toBeChecked();
	await nameAndValue(settings, 'Approver').check();
	await saveAdminForm(page);
	settings = await openListSettings(page, RECENT);
	await expect(valueAlone(settings, 'Status')).toBeChecked();
	await expect(nameAndValue(settings, 'Status')).not.toBeChecked();
	await expect(nameAndValue(settings, 'Approver')).toBeChecked();

	const curator = await as(browser, 'curator1');
	await goHome(curator);
	await expect(line(curator, RECENT, 'Lamp and shade')).toContainText('Pending');
	await expect(line(curator, RECENT, 'Lamp and shade')).not.toContainText('Status:');
	await expect(line(curator, RECENT, 'Lamp and shade')).toContainText('Approver: Curator One');
	await curator.close();

	// Shift and click ticks a range in one column, and unticks what was in the other. Neither ticked is not shown.
	// The range matches the last box clicked, so that one has to start out unticked.
	await nameAndValue(settings, 'Private note').uncheck();
	await nameAndValue(settings, 'Request').check();
	await nameAndValue(settings, 'Private note').click({ modifiers: ['Shift'] });
	for (const element of ['Request', 'Status', 'Approver', 'Private note']) {
		await expect(nameAndValue(settings, element)).toBeChecked();
		await expect(valueAlone(settings, element)).not.toBeChecked();
	}
	await nameAndValue(settings, 'Request').uncheck();
	await nameAndValue(settings, 'Approver').uncheck();
	await saveAdminForm(page);
	settings = await openListSettings(page, RECENT);
	await expect(valueAlone(settings, 'Approver')).not.toBeChecked();
	await expect(nameAndValue(settings, 'Approver')).not.toBeChecked();
	await expect(nameAndValue(settings, 'Status')).toBeChecked();
});

test('a list can have an emoji or a Font Awesome icon instead of the clock', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	const iconOf = async () => {
		const curator = await as(browser, 'curator1');
		await goHome(curator);
		const badge = card(curator, RECENT).locator('.fz-card__header .fz-badge--icon');
		await expect(badge).toHaveCount(1);
		return { curator, badge };
	};
	let settings = await openListSettings(page, RECENT);
	const icon = settings.getByRole('group', { name: 'Icon', exact: true });
	await expect(icon.getByRole('radio', { name: 'The clock' })).toBeChecked();
	await expect(settings.locator('.activity-icon-picker')).toBeHidden();

	// typing an emoji chooses it
	await icon.getByRole('textbox', { name: 'An emoji' }).fill('⭐');
	await expect(icon.getByRole('radio', { name: 'An emoji' })).toBeChecked();
	await saveAdminForm(page);
	let { curator, badge } = await iconOf();
	await expect(badge).toHaveText('⭐');
	await expect(badge.locator('svg')).toHaveCount(0);
	await curator.close();

	// a Font Awesome icon, found by searching
	settings = await openListSettings(page, RECENT);
	await settings.getByRole('group', { name: 'Icon', exact: true }).getByRole('radio', { name: 'A Font Awesome icon' }).check();
	const picker = settings.locator('.activity-icon-picker');
	await expect(picker).toBeVisible();
	await picker.getByRole('textbox', { name: 'Search the icons' }).fill('star solid');
	await picker.getByRole('button', { name: 'star (solid)', exact: true }).click();
	await expect(picker.getByRole('button', { name: 'star (solid)', exact: true })).toHaveAttribute('aria-pressed', 'true');
	await expect(picker.locator('.activity-icon-chosen')).toContainText('star (solid)');
	await saveAdminForm(page);
	settings = await openListSettings(page, RECENT);
	await expect(settings.getByRole('group', { name: 'Icon', exact: true }).getByRole('radio', { name: 'A Font Awesome icon' })).toBeChecked();
	await expect(settings.locator('.activity-icon-chosen')).toContainText('star (solid)');
	// with one chosen already, the icons to choose from wait for Change
	const search = settings.getByRole('textbox', { name: 'Search the icons' });
	await expect(search).toBeHidden();
	await settings.getByRole('button', { name: 'Change', exact: true }).click();
	await expect(search).toBeVisible();
	await expect(search).toBeFocused();
	await expect(search).toHaveValue('');
	// the chosen one is marked when it's found
	await search.fill('star solid');
	await expect(settings.getByRole('button', { name: 'star (solid)', exact: true })).toHaveAttribute('aria-pressed', 'true');
	({ curator, badge } = await iconOf());
	await expect(badge.locator('svg[data-icon="star"]')).toHaveCount(1);
	await curator.close();

	// words aren't an emoji, so the list goes back to the clock
	await settings.getByRole('group', { name: 'Icon', exact: true }).getByRole('textbox', { name: 'An emoji' }).fill('<b>hello</b>');
	await saveAdminForm(page);
	settings = await openListSettings(page, RECENT);
	await expect(settings.getByRole('group', { name: 'Icon', exact: true }).getByRole('radio', { name: 'The clock' })).toBeChecked();
	({ curator, badge } = await iconOf());
	await expect(badge.locator('svg circle')).toHaveCount(1);
	await expect(badge).not.toContainText('hello');
	await curator.close();
});

test('each list says how soon after an entry is made a change is still part of making it', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	const seconds = drawer => drawer.getByLabel(SECONDS);
	const ahstaff = await as(browser, 'ahstaff');

	// all the changes were within an hour, so with an hour nothing has been updated. The other list still goes by 2 seconds.
	await seconds(await openListSettings(page, OWN_UPDATES)).fill('3600');
	await saveAdminForm(page);
	await expect(seconds(await openListSettings(page, OWN_UPDATES))).toHaveValue('3600');
	await goHome(ahstaff);
	await expect(card(ahstaff, OWN_UPDATES).locator('.formulize-activity-line')).toHaveCount(0);
	await expect(card(ahstaff, OWN_UPDATES).locator('.formulize-activity-total')).toContainText('0');
	await expect(line(ahstaff, RECENT, 'Table')).toContainText('Updated');

	// in a list that has new entries as well, they're there, as new ones
	await seconds(await openListSettings(page, RECENT)).fill('3600');
	await saveAdminForm(page);
	await goHome(ahstaff);
	await expect(line(ahstaff, RECENT, 'Table')).toContainText('New');

	// 0 is a choice, and blank goes back to 2
	await seconds(await openListSettings(page, OWN_UPDATES)).fill('0');
	await saveAdminForm(page);
	await expect(seconds(await openListSettings(page, OWN_UPDATES))).toHaveValue('0');
	await goHome(ahstaff);
	await expect(card(ahstaff, OWN_UPDATES).locator('.formulize-activity-total')).toContainText('3');
	for (const title of [OWN_UPDATES, RECENT]) {
		await seconds(await openListSettings(page, title)).fill('');
		await saveAdminForm(page);
		await expect(seconds(await openListSettings(page, title))).toHaveValue('2');
	}
	await ahstaff.close();
});

test('a list of only what someone has not seen', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await addList(page, NOT_SEEN, { everything: false });
	let settings = await openListSettings(page, NOT_SEEN);
	await settings.getByLabel('Departments - All Users', { exact: true }).check();
	await saveAdminForm(page);
	settings = await openListSettings(page, NOT_SEEN);
	await expect(settings.getByLabel(UNSEEN_ONLY)).toBeChecked();

	// The entries are older than the list, and are in it all the same. curator2 has never opened any of them.
	const curator = await as(browser, 'curator2');
	await goHome(curator);
	const names = card(curator, NOT_SEEN).locator('.formulize-activity-link');
	await expect(names).toHaveCount(4);
	await expect(card(curator, NOT_SEEN).locator('.formulize-activity-unseen-count')).toHaveText('4 unseen');

	// opening one takes it out of the list. In the drawer, that's as soon as it's closed, without loading the page again.
	await openEntry(curator, names.filter({ hasText: 'Table' }));
	await expect(entryArea(curator).getByRole('textbox', { name: 'Request' })).toHaveValue('Table');
	if (ON_LYRIS) {
		await curator.evaluate(() => { window.notLoadedAgain = true; });
		await curator.locator('.formulize-drawer').getByRole('button', { name: 'Close', exact: true }).click();
		await expect(names).toHaveCount(3);
		expect(await curator.evaluate(() => window.notLoadedAgain)).toBe(true);
		await expect(line(curator, RECENT, 'Table')).toBeVisible();
	}
	await goHome(curator);
	await expect(names).toHaveCount(3);
	await expect(line(curator, NOT_SEEN, 'Table')).toHaveCount(0);
	await expect(card(curator, NOT_SEEN).locator('.formulize-activity-unseen-count')).toHaveText('3 unseen');

	// it's back when someone else changes it. ahstaff did that, so ahstaff has seen it.
	const ahstaff = await as(browser, 'ahstaff');
	await aMomentLater(ahstaff);
	await changeRequest(ahstaff, 'Table', { Status: 'Found' });
	await goHome(ahstaff);
	await expect(line(ahstaff, NOT_SEEN, 'Table')).toHaveCount(0);
	await ahstaff.close();
	await goHome(curator);
	await expect(names).toHaveCount(4);
	await expect(names.first()).toHaveText('Table');

	// or everything can go at once, and stays gone
	await aMomentLater(curator);
	await card(curator, NOT_SEEN).getByRole('button', { name: 'Mark all as seen' }).click();
	await expect(card(curator, NOT_SEEN)).toContainText('There is nothing here right now.');
	await goHome(curator);
	await expect(names).toHaveCount(0);
	await curator.close();

	settings = await openListSettings(page, NOT_SEEN);
	page.once('dialog', dialog => dialog.accept());
	await saveAdminForm(page, settings.getByRole('link', { name: 'Delete this activity list' }));
	await expect.poll(() => value(`SELECT list_id FROM ${dbPrefix()}_formulize_activity_lists WHERE list_id = ${listIds[NOT_SEEN]}`)).toBeNull();
});

test('a new list counts what is already in the form as seen, until the date is changed or cleared', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await addList(page, OLDER_SEEN, { everything: false, keepDate: true });
	const seenBefore = () => value(`SELECT IFNULL(seen_before, 'none') FROM ${dbPrefix()}_formulize_activity_lists WHERE list_id = ${listIds[OLDER_SEEN]}`);
	// the time it was made, which the tab shows without the seconds
	const madeAt = seenBefore();
	expect(madeAt).toMatch(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/);
	let settings = await openListSettings(page, OLDER_SEEN);
	await expect(settings.getByLabel(SEEN_BEFORE)).toHaveValue(madeAt.substring(0, 10));
	await expect(settings.getByLabel(SEEN_BEFORE_TIME, { exact: true })).toHaveValue(madeAt.substring(11, 16));
	await settings.getByLabel('Departments - All Users', { exact: true }).check();
	await saveAdminForm(page);
	// saving again leaves the date as it was, time and all
	expect(seenBefore()).toBe(madeAt);

	// curator2 has never opened most of the entries, and none of them are unseen
	const curator = await as(browser, 'curator2');
	await goHome(curator);
	const names = card(curator, OLDER_SEEN).locator('.formulize-activity-link');
	await expect(card(curator, OLDER_SEEN)).toContainText('There is nothing here right now.');
	await expect(names).toHaveCount(0);

	// what happens after it is unseen, as usual
	const ahstaff = await as(browser, 'ahstaff');
	await aMomentLater(ahstaff);
	await changeRequest(ahstaff, 'Table', { Status: 'Found again' });
	await ahstaff.close();
	await goHome(curator);
	await expect(names).toHaveCount(1);
	await expect(names.first()).toHaveText('Table');

	// an earlier date. Everything after it is unseen again, since curator2 hasn't opened those entries.
	settings = await openListSettings(page, OLDER_SEEN);
	await settings.getByLabel(SEEN_BEFORE).fill('2000-01-01');
	await settings.getByLabel(SEEN_BEFORE_TIME, { exact: true }).fill('09:30');
	await saveAdminForm(page);
	expect(seenBefore()).toBe('2000-01-01 09:30:00');
	settings = await openListSettings(page, OLDER_SEEN);
	await expect(settings.getByLabel(SEEN_BEFORE)).toHaveValue('2000-01-01');
	await expect(settings.getByLabel(SEEN_BEFORE_TIME, { exact: true })).toHaveValue('09:30');
	await goHome(curator);
	await expect(names).toHaveCount(4);

	// Clear is no date
	await settings.locator('.activity-seen-before').getByRole('button', { name: 'Clear', exact: true }).click();
	await expect(settings.getByLabel(SEEN_BEFORE)).toHaveValue('');
	await expect(settings.getByLabel(SEEN_BEFORE_TIME, { exact: true })).toHaveValue('');
	await saveAdminForm(page);
	expect(seenBefore()).toBe('none');
	settings = await openListSettings(page, OLDER_SEEN);
	await expect(settings.getByLabel(SEEN_BEFORE)).toHaveValue('');
	await goHome(curator);
	await expect(names).toHaveCount(4);
	await curator.close();

	page.once('dialog', dialog => dialog.accept());
	await saveAdminForm(page, settings.getByRole('link', { name: 'Delete this activity list' }));
	await expect.poll(() => value(`SELECT list_id FROM ${dbPrefix()}_formulize_activity_lists WHERE list_id = ${listIds[OLDER_SEEN]}`)).toBeNull();
});

test('a list in a template screen, and not on the homepage', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	const settings = await openListSettings(page, RECENT);
	await settings.getByLabel('Show this list on the All Applications page').uncheck();
	await saveAdminForm(page);
	// the two lists' own examples, as someone would copy them from the page
	const examples = {};
	for (const title of [RECENT, TO_APPROVE]) {
		examples[title] = await (await openListSettings(page, title)).locator('code').allTextContents();
	}

	await page.goto(`/modules/formulize/admin/ui.php?page=screen&tab=settings&aid=0&fid=${fid}&sid=new`);
	await waitForAdminPageReady(page);
	await page.locator('input[name="screens-title"]').fill(TEMPLATE_SCREEN);
	await page.locator('select[name="screens-type"]').selectOption('template');
	await saveAdminForm(page);
	const sid = value(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE fid = ${fid} AND title = '${TEMPLATE_SCREEN}'`);
	await page.goto(`/modules/formulize/admin/ui.php?page=screen&fid=${fid}&sid=${sid}&tab=templates`);
	await waitForAdminPageReady(page);
	await setCodeMirrorValue(page, 'textarea[name="screens-custom_code"]', `<?php\n${examples[RECENT][0]}\n${examples[TO_APPROVE][0]}\n$byId = formulize_activityList(${listIds[TO_APPROVE]});\n$missing = formulize_activityList('no_such_list').formulize_activityList(999999).formulize_activityList('');\n`);
	await setCodeMirrorValue(page, 'textarea[name="screens-template"]', `<div id="activity-in-template">${examples[RECENT][1]}</div><div id="activity-second">${examples[TO_APPROVE][1]}</div><div id="activity-by-id"><{$byId}></div><div id="missing-list">[<{$missing}>]</div>`);
	await saveAdminForm(page);

	const curator = await as(browser, 'curator1');
	await goHome(curator);
	await expect(card(curator, TO_APPROVE)).toBeVisible();
	await expect(card(curator, RECENT)).toHaveCount(0);
	await curator.goto(`/modules/formulize/index.php?sid=${sid}`);
	await expect(curator.locator('#activity-in-template').getByRole('heading', { name: RECENT })).toBeVisible();
	await expect(curator.locator('#activity-second').getByRole('heading', { name: TO_APPROVE })).toBeVisible();
	await expect(curator.locator('#activity-by-id').getByRole('heading', { name: TO_APPROVE })).toBeVisible();
	await expect(curator.locator('#missing-list')).toHaveText('[]');
	await openEntry(curator, line(curator, RECENT, 'Chair').getByRole('link', { name: 'Chair' }));
	await expect(entryArea(curator).getByRole('textbox', { name: 'Request' })).toHaveValue('Chair');
	await leavePage(curator, HOMEPAGE);
	await curator.close();
});

test('several lists together in one card, most recent first', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	const sid = value(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE fid = ${fid} AND title = '${TEMPLATE_SCREEN}'`);
	await page.goto(`/modules/formulize/admin/ui.php?page=screen&fid=${fid}&sid=${sid}&tab=templates`);
	await waitForAdminPageReady(page);
	// the list waiting for approval is named first, so an entry in both lists says it's from that one
	await setCodeMirrorValue(page, 'textarea[name="screens-custom_code"]', `<?php
$together = formulize_combinedActivityList(array('${handleFor(TO_APPROVE)}', '${handleFor(RECENT)}', 'no_such_list'), '${TOGETHER}', 3, 'emoji:📌');
$recentAlone = formulize_activityList('${handleFor(RECENT)}');
$onlyApprovals = formulize_combinedActivityList(array('${handleFor(TO_APPROVE)}'), 'Only approvals');
`);
	await setCodeMirrorValue(page, 'textarea[name="screens-template"]', '<div id="together"><{$together}></div><div id="recent-alone"><{$recentAlone}></div><div id="only-approvals">[<{$onlyApprovals}>]</div>');
	await saveAdminForm(page);
	const screen = `/modules/formulize/index.php?sid=${sid}`;
	const together = p => card(p, TOGETHER);
	const lines = p => together(p).locator('.formulize-activity-line');

	// everything the curator hasn't seen yet is put aside, so the card starts from one entry they have
	const ahstaff = await as(browser, 'ahstaff');
	const curator = await as(browser, 'curator1');
	await addRequest(ahstaff, { Request: 'Kettle', Status: 'Pending', Approver: 'Curator One' });
	await leavePage(curator, screen);
	await expect(lines(curator).first()).toContainText('Kettle');
	await together(curator).getByRole('button', { name: 'Mark all as seen' }).click();
	await expect(together(curator).getByRole('button', { name: 'Mark all as seen' })).toHaveCount(0);

	await aMomentLater(ahstaff);
	await addRequest(ahstaff, { Request: 'Shelf', Status: 'Pending', Approver: 'Curator Two' });
	await aMomentLater(ahstaff);
	await addRequest(ahstaff, { Request: 'Clock', Status: 'Pending', Approver: 'Curator One' });

	// the newest from both lists, each once, saying which list it's from
	await leavePage(curator, screen);
	await expect(together(curator)).toContainText('📌');
	await expect(lines(curator)).toHaveCount(3);
	await expect(lines(curator).nth(0)).toContainText('Clock');
	await expect(lines(curator).nth(0).locator('.formulize-activity-source')).toHaveText(TO_APPROVE);
	await expect(lines(curator).nth(1)).toContainText('Shelf');
	await expect(lines(curator).nth(1).locator('.formulize-activity-source')).toHaveText(RECENT);
	await expect(lines(curator).nth(2)).toContainText('Kettle');
	await expect(lines(curator).nth(2).locator('.formulize-activity-source')).toHaveText(TO_APPROVE);
	// Clock is in both lists, and counted once. Kettle was seen before the others came in.
	await expect(together(curator).locator('.formulize-activity-unseen-count')).toHaveText('2 unseen');
	await expect(marker(curator, TOGETHER, 'Clock')).toHaveCount(1);
	await expect(marker(curator, TOGETHER, 'Shelf')).toHaveCount(1);
	await expect(marker(curator, TOGETHER, 'Kettle')).toHaveCount(0);
	// there's no one list for all of them to go to
	await expect(together(curator).locator('.formulize-activity-view-all')).toHaveCount(0);
	await expect(together(curator).locator('.formulize-activity-total')).toHaveCount(0);

	// marking the card marks each of its lists, wherever else they are
	await expect(marker(curator, RECENT, 'Shelf')).toHaveCount(1);
	await together(curator).getByRole('button', { name: 'Mark all as seen' }).click();
	await expect(together(curator).locator('.formulize-activity-unseen')).toHaveCount(0);
	await expect(lines(curator)).toHaveCount(3);
	await leavePage(curator, screen);
	await expect(together(curator).locator('.formulize-activity-unseen-count')).toHaveCount(0);
	await expect(card(curator, RECENT).locator('.formulize-activity-unseen')).toHaveCount(0);
	await goHome(curator);
	await expect(marker(curator, TO_APPROVE, 'Clock')).toHaveCount(0);
	await curator.close();

	// someone gets only the lists that are for them, and nothing if none are
	await leavePage(ahstaff, screen);
	await expect(lines(ahstaff)).toHaveCount(3);
	await expect(lines(ahstaff).locator('.formulize-activity-source').filter({ hasText: TO_APPROVE })).toHaveCount(0);
	await expect(ahstaff.locator('#only-approvals')).toHaveText('[]');
	await ahstaff.close();
});

test('people can choose whose entries a list shows, when the list lets them', async ({ page, browser }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	const screen = `/modules/formulize/index.php?sid=${value(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE fid = ${fid} AND title = '${TEMPLATE_SCREEN}'`)}`;
	const menuButton = (p, title) => card(p, title).locator('.formulize-activity-scope');
	const choose = async (p, title, name) => {
		await menuButton(p, title).click();
		await card(p, title).getByRole('button', { name, exact: true }).click();
		await expect(menuButton(p, title)).toHaveText(name);
	};
	const allowChoice = async title => {
		const settings = await openListSettings(page, title);
		await settings.getByLabel('Let people choose whose entries the list shows').check();
		await saveAdminForm(page);
		await expect((await openListSettings(page, title)).getByLabel('Let people choose whose entries the list shows')).toBeChecked();
	};

	// a curator's entry is one of ahstaff's groups' entries, and not ahstaff's own
	const curator = await as(browser, 'curator1');
	await addRequest(curator, { Request: 'Globe', Status: 'Pending', Approver: 'Curator One' });
	const ahstaff = await as(browser, 'ahstaff');
	await leavePage(ahstaff, screen);
	await expect(line(ahstaff, RECENT, 'Globe')).toBeVisible();
	await expect(menuButton(ahstaff, RECENT)).toHaveCount(0);

	// the list shows all the entries a person can see, and ahstaff can see their groups'
	await allowChoice(RECENT);
	await leavePage(ahstaff, screen);
	await expect(menuButton(ahstaff, RECENT)).toHaveText("My groups'");
	await menuButton(ahstaff, RECENT).click();
	await expect(card(ahstaff, RECENT).locator('.formulize-activity-scope-choice')).toHaveText(['Mine', "My groups'"]);
	await card(ahstaff, RECENT).getByRole('button', { name: 'Mine', exact: true }).click();
	await expect(menuButton(ahstaff, RECENT)).toHaveText('Mine');
	await expect(line(ahstaff, RECENT, 'Globe')).toHaveCount(0);
	await expect(line(ahstaff, RECENT, 'Clock')).toBeVisible();
	// and it's kept, for that person
	await leavePage(ahstaff, screen);
	await expect(menuButton(ahstaff, RECENT)).toHaveText('Mine');
	await expect(line(ahstaff, RECENT, 'Globe')).toHaveCount(0);
	await ahstaff.close();

	// a curator can see everything. A card of several lists only has the menu when they all do.
	await leavePage(curator, screen);
	await expect(menuButton(curator, RECENT)).toHaveText("Everyone's");
	await menuButton(curator, RECENT).click();
	await expect(card(curator, RECENT).locator('.formulize-activity-scope-choice')).toHaveText(['Mine', "My groups'", "Everyone's"]);
	await expect(card(curator, RECENT).locator('.formulize-activity-scope-choice[aria-current="true"]')).toHaveText("Everyone's");
	await expect(menuButton(curator, TOGETHER)).toHaveCount(0);

	// a choice there is made for each of its lists
	await allowChoice(TO_APPROVE);
	await leavePage(curator, screen);
	await expect(menuButton(curator, TOGETHER)).toHaveText("Everyone's");
	await choose(curator, TOGETHER, 'Mine');
	await expect(card(curator, TOGETHER).locator('.formulize-activity-line')).toHaveCount(1);
	await expect(line(curator, TOGETHER, 'Globe')).toBeVisible();
	await leavePage(curator, screen);
	await expect(menuButton(curator, RECENT)).toHaveText('Mine');
	await expect(line(curator, RECENT, 'Clock')).toHaveCount(0);

	// when its lists show different people's entries, none of the choices is the current one
	await choose(curator, RECENT, "Everyone's");
	await leavePage(curator, screen);
	await expect(menuButton(curator, TOGETHER)).toHaveText('Mixed');
	await menuButton(curator, TOGETHER).click();
	await expect(card(curator, TOGETHER).locator('.formulize-activity-scope-choice')).toHaveCount(3);
	await expect(card(curator, TOGETHER).locator('.formulize-activity-scope-choice[aria-current="true"]')).toHaveCount(0);
	await curator.close();
});

test('people who are not logged in get no lists, and can not mark one as seen', async ({ page }) => {
	await page.goto(HOMEPAGE);
	await expect(page.locator('.formulize-activity-list')).toHaveCount(0);
	// the address the page's script draws a list again at. uid 0 is someone who isn't logged in
	const redraw = '/modules/formulize/formulize_xhr_responder.php?op=activity_list&uid=0';
	const response = await page.request.post(redraw, { form: { list_id: listIds[RECENT] } });
	expect(await response.text()).toBe('');
	expect(await (await page.request.get(`${redraw}&list_id=${listIds[RECENT]}`)).text()).toBe('');
});

test('copying a group\'s permissions copies its activity lists, and deleting a group deletes them', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	if (!groupIdOf(COPY_GROUP)) {
		await page.goto('/modules/formulize/groups.php');
		await page.locator('#formulize_addButton').click();
		await page.getByRole('textbox', { name: 'Group Name' }).fill(COPY_GROUP);
		await saveFormulizeForm(page, 'Save');
		await leavePage(page, '/modules/formulize/groups.php');
	}
	expect(groupsWithList(TO_APPROVE)).not.toContain(COPY_GROUP);
	await copyPermissions(page, 'All Curators', [COPY_GROUP]);
	expect(groupsWithList(TO_APPROVE)).toContain(COPY_GROUP);
	expect(groupsWithList(RECENT)).not.toContain(COPY_GROUP); // All Curators isn't given that one

	const groupId = groupIdOf(COPY_GROUP);
	await deleteCopyGroup(page);
	expect(groupRowCounts(groupId).formulize_activity_list_groups).toBe(0);
	expect(groupsWithList(TO_APPROVE)).toContain('All Curators');
});

test('putting the lists in order, and deleting one', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto(activityTab());
	await waitForAdminPageReady(page);
	await waitForJQueryAnimations(page);
	// the Elements tab has drawers too
	const headings = page.locator('form.formulize-admin-form').filter({ has: page.locator('input[name="activity_new"]') }).locator('h3 .accordion-name');
	await expect(headings).toHaveText([RECENT, TO_APPROVE, OWN_UPDATES]);
	// the first list's drawer is open, and pushes the next heading off the bottom of the window, so close it
	await headings.nth(0).click();
	await waitForJQueryAnimations(page);
	const from = await headings.nth(1).boundingBox();
	const to = await headings.nth(0).boundingBox();
	await page.mouse.move(from.x + 20, from.y + from.height / 2);
	await page.mouse.down();
	for (let step = 1; step <= 20; step++) {
		await page.mouse.move(from.x + 20, from.y + (to.y - 20 - from.y) * step / 20);
	}
	await page.mouse.up();
	await saveAdminForm(page);
	await page.goto(activityTab());
	await waitForAdminPageReady(page);
	await expect(headings).toHaveText([TO_APPROVE, RECENT, OWN_UPDATES]);

	const settings = await openListSettings(page, TO_APPROVE);
	page.once('dialog', dialog => dialog.accept());
	await saveAdminForm(page, settings.getByRole('link', { name: 'Delete this activity list' }));
	await page.goto(activityTab());
	await waitForAdminPageReady(page);
	await expect(headings).toHaveText([RECENT, OWN_UPDATES]);
	expect(dbQuery(`SELECT * FROM ${dbPrefix()}_formulize_activity_list_groups WHERE list_id = ${listIds[TO_APPROVE]}`)).toEqual([]);
	expect(dbQuery(`SELECT * FROM ${dbPrefix()}_formulize_activity_lists_marked_seen WHERE list_id = ${listIds[TO_APPROVE]}`)).toEqual([]);
});

test('deleting the form deletes its lists', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await deleteMuseumFormsTitled(page, [FORM]);
	expect(dbQuery(`SELECT * FROM ${dbPrefix()}_formulize_activity_lists WHERE fid = ${fid}`)).toEqual([]);
	expect(dbQuery(`SELECT * FROM ${dbPrefix()}_formulize_activity_seen WHERE fid = ${fid}`)).toEqual([]);
});
