const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD, E2E_TEST_BASE_URL } from '../config';
import { login, leavePage, conditionalChecksFinished, waitForAdminPageReady, saveFormulizeForm, saveAdminForm, openElementSettings, openEntry, clickListAction, entryArea, entryButton, entryDrawer, renameElementHandle, elementId, dbQuery, dbPrefix, deleteMuseumFormsTitled } from '../../utils';

// Date elements whose default, earliest or latest date is another date element, such as a loan's return date that
// starts out as the day it's picked up, and can't be before it.
//
//  - The default: a new entry starts with the other element's date. When that date is changed, this one changes to match,
//    even if someone had chosen a date, and even in a saved entry. It can be changed on its own. A third date can follow it.
//  - The limits: they change when the other date does, and the date that's in the field is kept. Saving is refused if the
//    limits have moved past it.
//  - The default and the limits can be a number of days after or before the other date, such as {start+7} or {start-14}.
//  - Typing a year changes the date with every digit, faster than the server answers, and the last one has to count.
//  - Entries made without a form, here through MCP, get the same defaults, each from its own dates.
//  - It works in a table of elements, and in the drawer, as it does on a form screen.
//  - Renaming the handle of the other element updates the settings that refer to it, and keeps the number of days.
//
// The forms are made here with MCP, in the Museum application, and deleted at the end, so nothing the other specs use
// changes. MCP is part of the application, and 040 turns it on and makes an API key, which this reads from the admin UI.
// The tests run in order, and some rely on what an earlier one saved.

test.describe.configure({ mode: 'serial' });

const MCP = '/mcp/index.php/mcp';
// Every form this file makes, so forms left by an interrupted run can be found
const LOANS_FORM = 'Date References Test Loans';
const INSTALLATIONS_FORM = 'Date References Test Installations';

const LOAN = 'Loan of the astrolabe';

let api;
let apiKey;
let requestId = 0;
let loansFid;
let installationsFid;
let loanEntryId;

async function tool(name, args) {
	const response = await api.post(MCP, {
		headers: { 'Authorization': `Bearer ${apiKey}` },
		data: { jsonrpc: '2.0', id: ++requestId, method: 'tools/call', params: { name, arguments: args } },
	});
	const body = await response.json();
	expect(body.error, `${name} ${JSON.stringify(args)} should succeed, and MCP said: ${body.error?.message ?? ''}`).toBeUndefined();
	return JSON.parse(body.result.content[0].text);
}

const createDate = (fid, caption, handle, properties = {}, settings = {}) =>
	tool('create_selector_element', { form_id: fid, type: 'date', caption, handle, properties, ...settings });

// the values of these elements in the entry with this name, as they were stored
function storedValues(fid, nameHandle, name, handles) {
	const [[formHandle]] = dbQuery(`SELECT form_handle FROM ${dbPrefix()}_formulize_id WHERE id_form = ${fid}`);
	return dbQuery(`SELECT ${handles.join(', ')} FROM ${dbPrefix()}_formulize_${formHandle} WHERE ${nameHandle} = '${name}'`)[0];
}

function defaultList(fid) {
	return dbQuery(`SELECT defaultlist FROM ${dbPrefix()}_formulize_id WHERE id_form = ${fid}`)[0][0];
}

// an element's field, in the form screen or the drawer, whichever the entry is open in
const field = (page, fid, entry, handle) => entryArea(page).locator(`[name="de_${fid}_${entry}_${elementId(handle)}"]`);

// Choose a date, and wait for the elements that depend on it
async function chooseDate(page, dateField, date) {
	await dateField.fill(date);
	await conditionalChecksFinished(page);
}

// Open a form's list, which opens its entries on a form screen or in the drawer, and add an entry
async function openNewEntry(page, fid) {
	await page.goto(`/modules/formulize/index.php?sid=${defaultList(fid)}`);
	await expect(page.getByText(/Showing entries:/).first()).toBeVisible({ timeout: 30000 });
	// the button says Add and the form's singular name, or Add one entry if the form has none
	await openEntry(page, () => clickListAction(page, /^Add (one entry|Date References Test (Loan|Installation))$/));
}

async function leaveForHome(page) {
	await leavePage(page, '/modules/formulize/application.php?id=all');
	await expect(page.locator('#mainmenu').first()).toBeAttached();
}

async function deleteTheForms(browser) {
	const page = await browser.newPage({ baseURL: E2E_TEST_BASE_URL });
	try {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await deleteMuseumFormsTitled(page, [LOANS_FORM, INSTALLATIONS_FORM]);
	} finally {
		await page.close();
	}
}

test.beforeAll(async ({ browser, playwright }) => {
	api = await playwright.request.newContext({ baseURL: E2E_TEST_BASE_URL });
	const page = await browser.newPage({ baseURL: E2E_TEST_BASE_URL });
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	// masked on screen, and only available in the data-key attribute of its copy icon
	await page.goto('/modules/formulize/admin/ui.php?page=users&view=apikeys');
	await page.locator('.admin-ui').waitFor({ state: 'visible' });
	apiKey = await page.locator('td[id=key-1] .key-copy').getAttribute('data-key');
	expect(apiKey, '040 should have left an API key').toBeTruthy();
	await page.close();
	await deleteTheForms(browser); // anything an interrupted run left
});

test.afterAll(async ({ browser }) => {
	await deleteTheForms(browser);
	expect(dbQuery(`SELECT id_form FROM ${dbPrefix()}_formulize_id WHERE form_title IN ('${LOANS_FORM}', '${INSTALLATIONS_FORM}')`), 'the forms this file made should be gone').toEqual([]);
	await api?.dispose();
});

test('Make a form of loans, with dates that refer to each other', async () => {
	loansFid = parseInt((await tool('create_form', { title: LOANS_FORM, application_id_or_name: 'Museum' })).form_id, 10);
	await tool('create_text_box_element', { form_id: loansFid, type: 'text', caption: 'Name', handle: 'drt_loan_name', properties: {}, principal_identifier: true });
	await createDate(loansFid, 'Picked up', 'drt_loan_pickup', { defaultDate: '{TODAY}' });
	await createDate(loansFid, 'Returned', 'drt_loan_return', { defaultDate: '{drt_loan_pickup}', minDate: '{drt_loan_pickup}' });
	await createDate(loansFid, 'Inspected', 'drt_loan_inspection', { defaultDate: '{drt_loan_return}' });
	await createDate(loansFid, 'Insurance ends', 'drt_loan_insurance');
	// its limits are two other dates, and it has no default
	await createDate(loansFid, 'Condition report', 'drt_loan_report', { minDate: '{drt_loan_pickup}', maxDate: '{drt_loan_insurance}' });
	// a number of days from another date.
	await createDate(loansFid, 'Reminder', 'drt_loan_reminder', { defaultDate: '{drt_loan_pickup-7}', minDate: '{drt_loan_pickup-14}', maxDate: '{drt_loan_pickup+7}' });
	await tool('create_list_element', { form_id: loansFid, type: 'radio', caption: 'Courier', handle: 'drt_loan_courier', properties: { options: ['Yes', 'No'] } });
	await createDate(loansFid, 'Courier booked', 'drt_loan_courier_date', { defaultDate: '{drt_loan_pickup}' }, {
		display_conditions: [{ element: 'drt_loan_courier', operator: '=', value: 'Yes', type: 'match-all' }],
	});
});

test('Entries made without a form get the date each one refers to', async () => {
	// all in one request, so a date from one entry would show up in the next if it were kept
	await tool('create_entries', { form_id: loansFid, data: [
		{ drt_loan_name: 'March loan', drt_loan_pickup: '2026-03-01' },
		{ drt_loan_name: 'April loan', drt_loan_pickup: '2026-04-02' },
		{ drt_loan_name: 'Loan with a return date', drt_loan_pickup: '2026-05-03', drt_loan_return: '2026-05-20' },
	] });
	const dates = name => storedValues(loansFid, 'drt_loan_name', name, ['drt_loan_return', 'drt_loan_inspection', 'drt_loan_reminder']);
	expect(dates('March loan')).toEqual(['2026-03-01', '2026-03-01', '2026-02-22']);
	expect(dates('April loan')).toEqual(['2026-04-02', '2026-04-02', '2026-03-26']);
	expect(dates('Loan with a return date')).toEqual(['2026-05-20', '2026-05-20', '2026-04-26']);
});

test('In a new entry, a date follows the one it refers to, and its limits do too', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	const pageErrors = [];
	page.on('pageerror', error => pageErrors.push(error.message));
	await openNewEntry(page, loansFid);
	const loan = handle => field(page, loansFid, 'new', `drt_loan_${handle}`);

	// they all start as the pick up date, which is today
	await expect(loan('pickup')).toHaveValue(/^\d{4}-\d{2}-\d{2}$/);
	const today = await loan('pickup').inputValue();
	await expect(loan('return')).toHaveValue(today);
	await expect(loan('inspection')).toHaveValue(today);
	await expect(loan('return')).toHaveAttribute('min', today);
	// a limit that refers to a blank date isn't a limit
	await expect(loan('report')).toHaveAttribute('min', today);
	await expect(loan('report')).not.toHaveAttribute('max');

	await chooseDate(page, loan('pickup'), '2026-05-10');
	await expect(loan('return')).toHaveValue('2026-05-10');
	await expect(loan('return')).toHaveAttribute('min', '2026-05-10');
	await expect(loan('inspection')).toHaveValue('2026-05-10');

	// these are 7 days before, 14 days before, and 7 days after
	await expect(loan('reminder')).toHaveValue('2026-05-03');
	await expect(loan('reminder')).toHaveAttribute('min', '2026-04-26');
	await expect(loan('reminder')).toHaveAttribute('max', '2026-05-17');

	// the return date can be changed on its own, and the inspection follows that
	await chooseDate(page, loan('return'), '2026-05-20');
	await expect(loan('pickup')).toHaveValue('2026-05-10');
	await expect(loan('inspection')).toHaveValue('2026-05-20');

	// when only a date's limit changes, the date in it stays
	await chooseDate(page, loan('report'), '2026-05-15');
	await chooseDate(page, loan('insurance'), '2026-06-30');
	await expect(loan('report')).toHaveAttribute('max', '2026-06-30');
	await expect(loan('report')).toHaveValue('2026-05-15');
	await expect(loan('return')).toHaveValue('2026-05-20');

	// a date that appears because of a condition starts with what's on the page, and follows it after that
	await entryArea(page).getByRole('radio', { name: 'Yes', exact: true }).check();
	await expect(loan('courier_date')).toHaveValue('2026-05-10');
	await conditionalChecksFinished(page);
	await chooseDate(page, loan('courier_date'), '2026-05-12');

	// changing the pick up date again replaces the dates that were chosen, but not the one that only has it as a limit
	await chooseDate(page, loan('pickup'), '2026-06-01');
	await expect(loan('return')).toHaveValue('2026-06-01');
	await expect(loan('inspection')).toHaveValue('2026-06-01');
	await expect(loan('courier_date')).toHaveValue('2026-06-01');
	await expect(loan('reminder')).toHaveValue('2026-05-25');
	await expect(loan('reminder')).toHaveAttribute('min', '2026-05-18');
	await expect(loan('reminder')).toHaveAttribute('max', '2026-06-08');
	await expect(loan('report')).toHaveAttribute('min', '2026-06-01');
	await expect(loan('report')).toHaveValue('2026-05-15');

	// the condition report is before the pick up now, so the save is refused, and says which date is wrong
	await loan('name').fill(LOAN);
	await loan('name').press('Tab');
	const [message] = await Promise.all([
		page.waitForEvent('dialog').then(async dialog => { await dialog.accept(); return dialog.message(); }),
		entryButton(page, 'Save').click(),
	]);
	expect(message).toContain('Condition report');
	expect(message).toContain('too far in the past');
	await expect(loan('report')).toHaveValue('2026-05-15');

	await chooseDate(page, loan('report'), '2026-06-15');
	await saveFormulizeForm(page);
	expect(storedValues(loansFid, 'drt_loan_name', LOAN, ['drt_loan_pickup', 'drt_loan_return', 'drt_loan_inspection', 'drt_loan_report', 'drt_loan_courier_date', 'drt_loan_reminder']))
		.toEqual(['2026-06-01', '2026-06-01', '2026-06-01', '2026-06-15', '2026-06-01', '2026-05-25']);
	[loanEntryId] = storedValues(loansFid, 'drt_loan_name', LOAN, ['entry_id']);

	expect(pageErrors, 'nothing in the page should have thrown').toEqual([]);
	await leaveForHome(page);
});

test('In a saved entry, a date follows the one it refers to', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto(`/modules/formulize/index.php?fid=${loansFid}&ve=${loanEntryId}`);
	await page.waitForLoadState('load');
	const loan = handle => field(page, loansFid, loanEntryId, `drt_loan_${handle}`);
	await expect(loan('return')).toHaveValue('2026-06-01');

	await chooseDate(page, loan('return'), '2026-06-25');
	await chooseDate(page, loan('pickup'), '2026-06-10');
	await expect(loan('return')).toHaveValue('2026-06-10');
	await expect(loan('inspection')).toHaveValue('2026-06-10');

	// clearing it clears them, and a blank date is no limit
	await chooseDate(page, loan('pickup'), '');
	await expect(loan('return')).toHaveValue('');
	await expect(loan('inspection')).toHaveValue('');
	await expect(loan('return')).not.toHaveAttribute('min');
	await expect(loan('reminder')).toHaveValue('');
	await expect(loan('reminder')).not.toHaveAttribute('max');

	// Going back to the saved date replaces one that was chosen, though what the server sends is what the page started with
	await chooseDate(page, loan('pickup'), '2026-06-01');
	await chooseDate(page, loan('return'), '2026-06-28');
	await chooseDate(page, loan('pickup'), '2026-06-02');
	await chooseDate(page, loan('pickup'), '2026-06-01');
	await expect(loan('return')).toHaveValue('2026-06-01');

	// The date changes with each digit of the year someone types. These come faster than the server can answer the first.
	for (const typedSoFar of ['0002-08-15', '0020-08-15', '0202-08-15', '2026-08-15']) {
		await loan('pickup').fill(typedSoFar);
	}
	await conditionalChecksFinished(page);
	await expect(loan('return')).toHaveValue('2026-08-15');
	await expect(loan('inspection')).toHaveValue('2026-08-15');

	// someone who has gone on to the return date is still in it after it's drawn again
	await loan('pickup').fill('2026-08-16');
	await loan('return').focus();
	await conditionalChecksFinished(page);
	await expect(loan('return')).toHaveValue('2026-08-16');
	await expect(loan('return')).toBeFocused();

	await leaveForHome(page);
});

test('Dates in a table of elements follow the ones they refer to', async ({ page }) => {
	installationsFid = parseInt((await tool('create_form', { title: INSTALLATIONS_FORM, application_id_or_name: 'Museum' })).form_id, 10);
	await tool('create_text_box_element', { form_id: installationsFid, type: 'text', caption: 'Name', handle: 'drt_installation_name', properties: {}, principal_identifier: true });
	await createDate(installationsFid, 'Starts', 'drt_installation_start', { defaultDate: '{TODAY}' });
	await createDate(installationsFid, 'Ends', 'drt_installation_end', { defaultDate: '{drt_installation_start}' });
	await createDate(installationsFid, 'Checked', 'drt_installation_check', { minDate: '{drt_installation_start}' });
	// the table holds Ends and Checked, and the dates on either side of them aren't in it
	await tool('create_table_of_elements', {
		form_id: installationsFid, type: 'grid', caption: 'Dates', handle: 'drt_installation_dates',
		properties: { initialElementId: parseInt(elementId('drt_installation_end'), 10), numberOfRows: 1, numberOfColumns: 2, rowLabels: '', columnLabels: 'Ends, Checked' },
	});
	await createDate(installationsFid, 'Opens to the public', 'drt_installation_opening', { defaultDate: '{drt_installation_end}' });

	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await openNewEntry(page, installationsFid);
	const installation = handle => field(page, installationsFid, 'new', `drt_installation_${handle}`);
	const inTable = handle => entryArea(page).locator('[data-formulize-grid]').locator(`[name="de_${installationsFid}_new_${elementId(`drt_installation_${handle}`)}"]`);
	await expect(inTable('end')).toBeVisible();
	await expect(inTable('end')).toHaveValue(await installation('start').inputValue());

	await chooseDate(page, inTable('check'), '2027-12-12');
	await chooseDate(page, installation('start'), '2026-05-10');
	await expect(inTable('end')).toHaveValue('2026-05-10');
	await expect(inTable('check')).toHaveAttribute('min', '2026-05-10');
	await expect(inTable('check')).toHaveValue('2027-12-12');
	// and a date outside the table follows the one inside it
	await expect(installation('opening')).toHaveValue('2026-05-10');

	await chooseDate(page, inTable('end'), '2026-05-11');
	await expect(installation('opening')).toHaveValue('2026-05-11');
	await chooseDate(page, installation('start'), '2026-05-12');
	await expect(inTable('end')).toHaveValue('2026-05-12');

	await leaveForHome(page);
});

test('Dates in the drawer follow the ones they refer to', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	// a new list opens its entries on a form screen or in the drawer, as the theme says, so this makes sure of the drawer
	await page.goto(`/modules/formulize/admin/ui.php?page=screen&fid=${loansFid}&sid=${defaultList(loansFid)}&tab=interface`);
	await waitForAdminPageReady(page);
	await page.locator('input[name="screens-editdestination"][value="drawer"]').check();
	await saveAdminForm(page);

	await openNewEntry(page, loansFid);
	await expect(entryDrawer(page)).toBeVisible();
	const loan = handle => field(page, loansFid, 'new', `drt_loan_${handle}`);
	// The last new entry's dates aren't left over
	await expect(loan('return')).toHaveValue(await loan('pickup').inputValue());
	await chooseDate(page, loan('return'), '2027-12-01');
	await chooseDate(page, loan('pickup'), '2026-05-10');
	await expect(loan('return')).toHaveValue('2026-05-10');
	await expect(loan('return')).toHaveAttribute('min', '2026-05-10');
	await expect(loan('inspection')).toHaveValue('2026-05-10');

	await leaveForHome(page);
});

test('Renaming an element updates the dates that refer to it', async ({ page }) => {
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await renameElementHandle(page, 'drt_loan_pickup', 'drt_loan_collected');
	await openElementSettings(page, 'drt_loan_return', 'Options');
	await expect(page.locator('input[name="elements-ele_value[0]"]')).toHaveValue('{drt_loan_collected}');
	await expect(page.locator('input[name="elements-ele_value[date_past_days]"]')).toHaveValue('{drt_loan_collected}');
	await openElementSettings(page, 'drt_loan_report', 'Options');
	await expect(page.locator('input[name="elements-ele_value[date_past_days]"]')).toHaveValue('{drt_loan_collected}');
	await expect(page.locator('input[name="elements-ele_value[date_future_days]"]')).toHaveValue('{drt_loan_insurance}');
	await openElementSettings(page, 'drt_loan_reminder', 'Options');
	await expect(page.locator('input[name="elements-ele_value[0]"]')).toHaveValue('{drt_loan_collected-7}');
	await expect(page.locator('input[name="elements-ele_value[date_past_days]"]')).toHaveValue('{drt_loan_collected-14}');
	await expect(page.locator('input[name="elements-ele_value[date_future_days]"]')).toHaveValue('{drt_loan_collected+7}');
});
