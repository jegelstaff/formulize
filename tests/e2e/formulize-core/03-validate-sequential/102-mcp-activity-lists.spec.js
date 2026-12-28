const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { login, saveAdminForm, saveAdminSettings, waitForAdminPageReady, waitForJQueryAnimations, createMuseumForm, deleteMuseumFormsTitled, dbQuery, dbPrefix, sqlEscape } from '../../utils';
import { inheritPermissionsFromArtifacts } from '../01-setup/museum-forms';

/**
 * The MCP tools for activity lists: get_activity_list_details, create_activity_list and update_activity_list, and the
 * lists named in get_form_details. See ai-context/activity-lists.md and ai-context/mcp-and-public-api.md
 *
 * Makes a form of its own, with its permissions from Artifacts, and makes and changes its lists through /mcp, as the admin.
 * It checks that what the tools save is what the Activity Lists tab shows, and what people get on the All Applications page.
 *
 * It adds a card to the homepage while it runs, so it's sequential. Deleting the form takes it away again.
 */
test.describe.configure({ mode: 'serial' });

const FORM = 'MCP Activity Requests';
const MCP = '/mcp/index.php/mcp';
const HOMEPAGE = '/modules/formulize/application.php?id=all';
const PLAIN = 'Requests from MCP';
const FULL = 'Pending requests from MCP';

let fid = 0;
let apiKey = null;
let mcpWasEnabled = null;
let createdApiKey = false;
let requestId = 0;
const lists = {};

const value = sql => { const rows = dbQuery(sql); return rows.length ? rows[0][0] : null; };
const groupId = name => parseInt(value(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name = '${sqlEscape(name)}'`), 10);
/** The names of the groups a list is given, entry groups included */
const groupsWithList = listId => dbQuery(`SELECT g.name FROM ${dbPrefix()}_formulize_activity_list_groups AS l INNER JOIN ${dbPrefix()}_groups AS g ON g.groupid = l.groupid WHERE l.list_id = ${listId}`).map(row => row[0]);

async function callTool(request, name, args) {
	const res = await request.post(MCP, {
		headers: { 'Authorization': `Bearer ${apiKey}` },
		data: { jsonrpc: '2.0', id: ++requestId, method: 'tools/call', params: { name, arguments: args } }
	});
	const body = await res.json();
	if (body.error) {
		return { result: null, error: body.error };
	}
	return { result: JSON.parse(body.result.content[0].text), error: null };
}

async function callToolOk(request, name, args) {
	const { result, error } = await callTool(request, name, args);
	expect(error, `${name} should succeed, but returned: ${JSON.stringify(error)}`).toBeNull();
	return result;
}

/** Expect a tool to refuse, with something in what it says */
async function expectRefused(request, name, args, saying) {
	const { error } = await callTool(request, name, args);
	expect(error, `${name} should have been refused`).not.toBeNull();
	expect(JSON.stringify(error)).toContain(saying);
}

async function addTextElement(page, caption) {
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${fid}&aid=0&type=text`);
	await waitForAdminPageReady(page);
	await page.locator('input[name="elements-ele_caption"]').fill(caption);
	await saveAdminForm(page);
}

test.afterAll(async ({ browser }) => {
	const page = await browser.newPage();
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await deleteMuseumFormsTitled(page, [FORM]);
	if (createdApiKey) {
		await page.goto('/modules/formulize/admin/ui.php?page=users&view=apikeys');
		await page.locator('.admin-ui').waitFor({ state: 'visible' });
		await Promise.all([page.waitForLoadState('load'), page.locator('td[id=key-1]').locator('xpath=preceding-sibling::td[1]').locator('a').click()]);
	}
	if (mcpWasEnabled === false) {
		await page.goto('/modules/formulize/admin/ui.php?page=settings&view=ai');
		await page.locator('.formulize-config-settings').waitFor({ state: 'visible' });
		await page.locator('input[name="formulizeMCPServerEnabled"][value="0"]').check();
		await saveAdminSettings(page);
		await page.locator('.formulize-config-settings').waitFor({ state: 'visible' });
	}
	await page.close();
});

test('make the form, and turn on the MCP server', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await deleteMuseumFormsTitled(page, [FORM]); // left over from an interrupted run
	fid = await createMuseumForm(page, FORM, 'Request');
	await addTextElement(page, 'Status');
	await inheritPermissionsFromArtifacts(page, FORM);

	// the MCP server on, and an API key for the admin, as 040 does
	await page.goto('/modules/formulize/admin/ui.php?page=settings&view=ai');
	await page.locator('.formulize-config-settings').waitFor({ state: 'visible' });
	mcpWasEnabled = await page.locator('input[name="formulizeMCPServerEnabled"][value="1"]').isChecked();
	if (!mcpWasEnabled) {
		await page.locator('input[name="formulizeMCPServerEnabled"][value="1"]').check();
		await saveAdminSettings(page);
		await page.locator('.formulize-config-settings').waitFor({ state: 'visible' });
		await expect(page.locator('input[name="formulizeMCPServerEnabled"][value="1"]')).toBeChecked();
	}
	await page.goto('/modules/formulize/admin/ui.php?page=users&view=apikeys');
	await page.locator('.admin-ui').waitFor({ state: 'visible' });
	if (!(await page.locator('td[id=key-1]').count())) {
		await page.getByRole('textbox').fill('admin');
		await page.getByRole('button', { name: 'Search' }).click();
		await page.getByRole('radio', { name: 'admin' }).check();
		await page.getByRole('button', { name: 'Create' }).click();
		await expect(page.locator('td[id=key-1]')).toBeVisible();
		createdApiKey = true;
		await page.goto('/modules/formulize/admin/ui.php?page=users&view=apikeys');
		await page.locator('.admin-ui').waitFor({ state: 'visible' });
	}
	apiKey = await page.locator('td[id=key-1] .key-copy').getAttribute('data-key');
	expect(apiKey).toMatch(/^[0-9a-f]{32}$/);
});

test('a list made with only a title starts as one made on the tab does', async ({ request }) => {
	const details = await callToolOk(request, 'get_form_details', { form_id: fid });
	expect(details.activity_lists).toEqual([]);

	const list = await callToolOk(request, 'create_activity_list', { form_id: fid, title: PLAIN });
	lists[PLAIN] = list.activity_list_id;
	expect(list).toMatchObject({
		form_id: fid, title: PLAIN, handle: 'requests_from_mcp', icon: 'clock', groups: [], operations: ['new', 'updated'], scope: 'all',
		people_choose_scope: false, unseen_only: true, count_as_seen_before: expect.stringMatching(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/), conditions: [], elements: [], entries_to_show: 5, days_to_show: 0,
		seconds_between_changes: 2, view_entry_screen: 'default', view_all_screen: 'default', show_on_all_applications: true, position: 1,
	});
	expect(list.about_the_groups).toContain('no one sees it');

	// named in the form's details, and read back the same
	expect((await callToolOk(request, 'get_form_details', { form_id: fid })).activity_lists).toEqual([{ activity_list_id: lists[PLAIN], handle: 'requests_from_mcp', title: PLAIN }]);
	expect(await callToolOk(request, 'get_activity_list_details', { activity_list: 'requests_from_mcp' })).toEqual(list);
});

test('every setting is saved, read back the same, and can be sent back unchanged', async ({ page, request }) => {
	const form = await callToolOk(request, 'get_form_details', { form_id: fid });
	const status = form.elements.find(element => element.ele_caption === 'Status').ele_handle;
	const settings = {
		title: FULL,
		handle: 'mcp_pending_requests',
		icon: { emoji: '📌' },
		groups: [groupId('All Curators')],
		operations: ['new'],
		scope: 'their_groups_entries',
		people_choose_scope: true,
		unseen_only: false,
		count_as_seen_before: '2026-12-01 09:30:00',
		conditions: [{ element: status, operator: '=', value: 'Pending', type: 'match-all' }],
		elements: [{ element: status, show_name: false }],
		entries_to_show: 7,
		days_to_show: 30,
		seconds_between_changes: 5,
		view_entry_screen: form.form.default_form_screen_id,
		view_all_screen: form.form.default_list_screen_id,
		show_on_all_applications: false,
		position: 1,
	};
	const list = await callToolOk(request, 'create_activity_list', { form_id: fid, ...settings });
	lists[FULL] = list.activity_list_id;
	expect(list).toMatchObject(settings);
	// it went first, and the other one moved down
	expect((await callToolOk(request, 'get_activity_list_details', { activity_list: lists[PLAIN] })).position).toBe(2);

	// the details sent straight back change nothing
	const { activity_list_id, ...readBack } = list;
	expect(await callToolOk(request, 'update_activity_list', { activity_list: activity_list_id, ...readBack })).toEqual(list);

	// one setting changes, and the rest stay as they were. Leaving the conditions out keeps them, and an empty list removes them.
	let changed = await callToolOk(request, 'update_activity_list', { activity_list: lists[FULL], entries_to_show: 9 });
	expect(changed).toEqual({ ...list, entries_to_show: 9 });
	changed = await callToolOk(request, 'update_activity_list', { activity_list: lists[FULL], conditions: [] });
	expect(changed.conditions).toEqual([]);
	expect(changed.elements).toEqual(settings.elements);
	await callToolOk(request, 'update_activity_list', { activity_list: lists[FULL], conditions: settings.conditions, entries_to_show: 7 });

	// the Activity Lists tab shows what was saved
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto(`/modules/formulize/admin/ui.php?page=form&fid=${fid}&tab=activity-lists`);
	await waitForAdminPageReady(page);
	await waitForJQueryAnimations(page);
	// the Elements tab is on the page too, with drawers of its own, so only the lists' names count
	await expect.poll(async () => (await page.locator('h3 .accordion-name').allTextContents()).filter(name => [FULL, PLAIN].includes(name.trim()))).toEqual([FULL, PLAIN]);
	const drawer = page.locator('[id^="drawer-"]').filter({ has: page.locator('h3 .accordion-name', { hasText: FULL }) });
	if (!(await drawer.locator('.accordion-content').isVisible())) {
		await drawer.locator('h3 a').click();
		await waitForJQueryAnimations(page);
	}
	await expect(drawer.getByLabel('Handle', { exact: true })).toHaveValue('mcp_pending_requests');
	await expect(drawer.getByLabel('All Curators', { exact: true })).toBeChecked();
	await expect(drawer.getByLabel('Only show entries the user has not yet seen')).not.toBeChecked();
	await expect(drawer.getByLabel('Let people choose whose entries the list shows')).toBeChecked();
	await expect(drawer.getByLabel('Yes, everything made or changed before:')).toBeChecked();
	await expect(drawer.getByLabel('Count as seen everything made or changed before this date')).toHaveValue('2026-12-01 09:30');
	await expect(drawer.locator(`#activity_conditions_${lists[FULL]}`)).toContainText('Status = Pending');
});

test('older entries count as seen from now, from a date, or not at all', async ({ request }) => {
	const timeNow = value('SELECT NOW()');
	const fromNow = await callToolOk(request, 'update_activity_list', { activity_list: lists[PLAIN], count_as_seen_before: 'now' });
	expect(fromNow.count_as_seen_before).toMatch(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/);
	expect(fromNow.count_as_seen_before >= timeNow).toBe(true); // the database's time, which the entries are dated in
	// a date alone is midnight
	expect((await callToolOk(request, 'update_activity_list', { activity_list: lists[PLAIN], count_as_seen_before: '2026-12-01' })).count_as_seen_before).toBe('2026-12-01 00:00:00');
	expect((await callToolOk(request, 'update_activity_list', { activity_list: lists[PLAIN], count_as_seen_before: null })).count_as_seen_before).toBeNull();
	expect(value(`SELECT seen_before IS NULL FROM ${dbPrefix()}_formulize_activity_lists WHERE list_id = ${lists[PLAIN]}`)).toBe('1');
});

test('a list given to a form-based group reaches its entry groups, and people in them get it', async ({ request, browser }) => {
	const list = await callToolOk(request, 'update_activity_list', { activity_list: lists[PLAIN], groups: [groupId('Departments - All Users')] });
	expect(list.groups).toEqual([groupId('Departments - All Users')]);
	expect(list.about_the_groups).toBeUndefined();
	expect(groupsWithList(lists[PLAIN])).toEqual(expect.arrayContaining(['Departments - All Users', 'Ancient History - All Users', 'Modern History - All Users']));

	const ahstaff = await browser.newPage();
	await login(ahstaff, 'ahstaff');
	await ahstaff.goto(HOMEPAGE);
	await expect(ahstaff.locator('.formulize-activity-list').getByRole('heading', { name: PLAIN, exact: true })).toBeVisible();
	await ahstaff.close();

	// an entry group can't be given a list of its own
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], groups: [groupId('Ancient History - All Users')] }, 'template group');

	// and taking the form-based group away takes it from them
	await callToolOk(request, 'update_activity_list', { activity_list: lists[PLAIN], groups: [] });
	expect(groupsWithList(lists[PLAIN])).toEqual([]);
});

test('what can not be used is refused, with what to do instead', async ({ request }) => {
	const artifactsId = parseInt(value(`SELECT id_form FROM ${dbPrefix()}_formulize_id WHERE form_handle = 'artifacts'`), 10);
	const artifactsDetails = await callToolOk(request, 'get_form_details', { form_id: artifactsId });
	const artifactsElement = artifactsDetails.elements.find(element => element.ele_type === 'text').ele_handle;
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], elements: [{ element: artifactsElement }] }, 'not in the form');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], conditions: [{ element: artifactsElement, operator: '=', value: 'x' }] }, 'not in the form');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], view_all_screen: artifactsDetails.form.default_list_screen_id }, 'View all');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], operations: ['deleted'] }, 'store_revisions');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], operations: [] }, 'at least one');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], icon: { emoji: 'not an emoji' } }, 'icon');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], entries_to_show: 51 }, '1 to 50');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], count_as_seen_before: 'next week' }, 'count_as_seen_before');
	await expectRefused(request, 'update_activity_list', { activity_list: lists[PLAIN], count_as_seen_before: '2026-02-30' }, 'count_as_seen_before');
	await expectRefused(request, 'update_activity_list', { activity_list: 999999 }, 'no activity list');
	await expectRefused(request, 'get_activity_list_details', { activity_list: 'no_such_list' }, 'no activity list');
	await expectRefused(request, 'create_activity_list', { form_id: fid }, 'title');
	// nothing that was refused was saved
	expect((await callToolOk(request, 'get_activity_list_details', { activity_list: lists[PLAIN] })).operations).toEqual(['new', 'updated']);
});

test('position puts the lists in order, and delete removes one', async ({ request }) => {
	await callToolOk(request, 'update_activity_list', { activity_list: lists[PLAIN], position: 1 });
	expect((await callToolOk(request, 'get_form_details', { form_id: fid })).activity_lists.map(list => list.title)).toEqual([PLAIN, FULL]);

	const deleted = await callToolOk(request, 'update_activity_list', { activity_list: lists[FULL], delete: true });
	expect(deleted).toMatchObject({ deleted: true, activity_list_id: lists[FULL] });
	expect((await callToolOk(request, 'get_form_details', { form_id: fid })).activity_lists.map(list => list.title)).toEqual([PLAIN]);
	expect(value(`SELECT COUNT(*) FROM ${dbPrefix()}_formulize_activity_lists WHERE list_id = ${lists[FULL]}`)).toBe('0');
});
