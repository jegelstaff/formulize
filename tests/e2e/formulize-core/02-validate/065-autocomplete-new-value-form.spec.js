const { test, expect } = require('@playwright/test');
import { login, saveAdminForm, waitForAdminPageReady, createMuseumForm, deleteMuseumFormsTitled, chooseLinkedSource, openEntry, entryArea, entryDrawer,
	drawerEntryReady, waitForDrawerFormToken, elementRow, autocompleteBox, autocompleteSuggestion, saveFormulizeForm, leavePage, dbQuery, dbPrefix } from '../../utils';

/**
 * Filling in the whole entry for a new value, in a linked autocomplete that's set to allow that.
 *
 * What's typed is offered as a new value with a link. The link opens the source form in the drawer, over the form the
 * autocomplete is in, with what was typed filled in and any mapped values. When the drawer closes, the new entry is
 * selected, and the form underneath is as it was, with everything that hadn't been saved.
 *
 * There are two forms. An Order has a note, and picks a customer and any number of extra customers. A Customer has a name, a
 * phone number that's required, a source that an Order's note is mapped to, a hidden code that a literal value is mapped to,
 * and a customer who referred them, which is an autocomplete on its own form. So the same thing can be done again from
 * inside the drawer, for a new entry in the same form as the one it covers.
 */

const CUSTOMER_TITLE = 'Customer 065';
const ORDER_TITLE = 'Order 065';

let customerFid = 0;
let orderFid = 0;

const elementUrl = (fid, type) => `/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${fid}&aid=0&type=${type}`;
const orderListUrl = () => `/modules/formulize/index.php?fid=${orderFid}`;

function dataTable(fid) {
	const rows = dbQuery(`SELECT form_handle FROM ${dbPrefix()}_formulize_id WHERE id_form = ${fid}`);
	expect(rows.length).toBe(1);
	return `${dbPrefix()}_formulize_${rows[0][0]}`;
}

function customers(name) {
	return dbQuery(`SELECT entry_id, nf065_phone, nf065_source, nf065_code, nf065_referrer FROM ${dataTable(customerFid)} WHERE nf065_name = '${name}'`);
}

async function startElement(page, fid, type, caption, handle) {
	await page.goto(elementUrl(fid, type));
	await waitForAdminPageReady(page);
	await page.locator('input[name="elements-ele_caption"]').fill(caption);
	await page.locator('input[name="elements-ele_handle"]').fill(handle);
}

// an autocomplete on the customers' names, that has users fill in the whole entry for a new one
async function setUpCustomerAutocomplete(page, multiple) {
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await chooseLinkedSource(page, CUSTOMER_TITLE, 'Name');
	if (multiple) {
		await page.getByRole('radio', { name: 'Allowed', exact: true }).check();
	}
	await expect(page.locator('#new-entry-screen')).toBeHidden();
	await page.getByRole('radio', { name: 'Allow new values, and let users fill in the whole entry for each one' }).check();
	await expect(page.locator('#new-entry-screen')).toBeVisible();
}

// choose the link in the new value's item, and wait for the form that opens. The drawer can already have a form in it.
async function fillInDetailsFor(page, handle, typed) {
	await autocompleteBox(page, handle).last().fill(typed);
	const item = page.locator('ul.ui-autocomplete:visible li').first();
	await expect(item).toHaveText(`New Value: ${typed} - fill in the details`);
	await openEntry(page, () => autocompleteSuggestion(page, 'fill in the details', { exact: true }).click());
}

const field = (page, handle) => elementRow(entryDrawer(page), handle).locator('input[type="text"]').first();
const drawerButton = (page, name) => entryDrawer(page).locator('.formulize-drawer__foot').getByRole('button', { name, exact: true });
const chips = page => page.locator('.auto_multi_label');

test.describe.serial('Filling in the whole entry for a new value in an autocomplete', () => {

	test('build the forms, and choose the setting', async ({ page }) => {
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [ORDER_TITLE, CUSTOMER_TITLE]); // forms left behind by an aborted run

		customerFid = await createMuseumForm(page, CUSTOMER_TITLE);
		await startElement(page, customerFid, 'text', 'Name', 'nf065_name');
		await saveAdminForm(page);
		await startElement(page, customerFid, 'text', 'Phone', 'nf065_phone');
		await page.locator('input[name="elements-ele_required"][value="1"]').check();
		await saveAdminForm(page);
		await startElement(page, customerFid, 'text', 'Source', 'nf065_source');
		await saveAdminForm(page);
		await startElement(page, customerFid, 'text', 'Code', 'nf065_code');
		await page.getByRole('link', { name: 'Display Settings' }).click();
		await page.locator('select[name="elements_ele_display[]"]').selectOption('none');
		await saveAdminForm(page);
		await startElement(page, customerFid, 'autocompleteLinked', 'Referred by', 'nf065_referrer');
		await setUpCustomerAutocomplete(page, false);
		await saveAdminForm(page);

		orderFid = await createMuseumForm(page, ORDER_TITLE);
		await startElement(page, orderFid, 'text', 'Note', 'nf065_note');
		await saveAdminForm(page);
		await startElement(page, orderFid, 'autocompleteLinked', 'Customer', 'nf065_customer');
		await setUpCustomerAutocomplete(page, false);
		await saveAdminForm(page);

		// the screens and the elements to map are the source form's, so they're there once the source is saved
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await expect(page.locator('#elements-ele_value\\[16\\]-2')).toBeChecked();
		await expect(page.locator('#new-entry-screen option').first()).toHaveText('The default screen');
		expect(await page.locator('#new-entry-screen option').count()).toBeGreaterThan(1);
		await expect(page.locator('#new-entry-screen')).toHaveValue('0');
		await expect(page.locator('#linkedsourcemapping')).toBeVisible();
		await page.locator('#mappingthisform-0').selectOption({ label: `${ORDER_TITLE}: Note` });
		await page.locator('#mappingsourceform-0').selectOption({ label: `${CUSTOMER_TITLE}: Source` });
		await page.locator('input[name="new-mapping"]').click();
		await page.locator('#mappingthisform-1').selectOption('mapaliteralvalue');
		await page.locator('input[name="mappingthisform[1]"]').fill('From an order');
		await page.locator('#mappingsourceform-1').selectOption({ label: `${CUSTOMER_TITLE}: Code` });
		await saveAdminForm(page);
		await page.getByRole('link', { name: 'Options', exact: true }).click();
		await expect(page.locator('#mappingsourceform-0 option:checked')).toHaveText(`${CUSTOMER_TITLE}: Source`);

		await startElement(page, orderFid, 'autocompleteLinked', 'Extras', 'nf065_extras');
		await setUpCustomerAutocomplete(page, true);
		await saveAdminForm(page);
		await expect(page.getByRole('heading')).toContainText('Extras');
	});

	test('the new entry starts with what was typed and mapped, and is selected when it is saved', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(orderListUrl());
		await openEntry(page, page.getByRole('button', { name: `Add ${ORDER_TITLE}`, exact: true }));
		await elementRow(page, 'nf065_note').locator('input[type="text"]').first().fill('Met at the fair');

		await fillInDetailsFor(page, 'nf065_customer', 'Ada Lovelace');
		await expect(field(page, 'nf065_name')).toHaveValue('Ada Lovelace');
		await expect(field(page, 'nf065_source')).toHaveValue('Met at the fair');
		expect(customers('Ada Lovelace')).toEqual([]);

		// saving is refused while the phone number is missing, even though nothing has been changed in the drawer
		await waitForDrawerFormToken(page);
		const alerted = page.waitForEvent('dialog');
		const click = drawerButton(page, 'Save and Close').click();
		const dialog = await alerted;
		expect(dialog.message()).toContain('Phone');
		await dialog.accept();
		await click;
		await field(page, 'nf065_phone').fill('555 0100');
		await drawerButton(page, 'Save and Close').click();

		// back to the order, as it was, with the new customer selected
		await expect(autocompleteBox(page, 'nf065_customer')).toHaveValue('Ada Lovelace');
		await expect(elementRow(page, 'nf065_note').locator('input[type="text"]').first()).toHaveValue('Met at the fair');
		const [ada] = customers('Ada Lovelace');
		expect(ada.slice(1, 4)).toEqual(['555 0100', 'Met at the fair', 'From an order']); // the code isn't on the form

		// the same again, in the autocomplete that takes several. Closing without saving selects nothing, and keeps what was typed.
		await fillInDetailsFor(page, 'nf065_extras', 'Grace Hopper');
		await entryDrawer(page).locator('.formulize-drawer__close').click();
		await expect(autocompleteBox(page, 'nf065_extras')).toHaveValue('Grace Hopper');
		await expect(chips(page)).toHaveCount(0);
		expect(customers('Grace Hopper')).toEqual([]);

		// Save keeps the form open, and the entry is selected when it's closed after that
		await fillInDetailsFor(page, 'nf065_extras', 'Grace Hopper');
		await field(page, 'nf065_phone').fill('555 0101');
		await waitForDrawerFormToken(page);
		await drawerButton(page, 'Save').click();
		await expect.poll(() => customers('Grace Hopper').length).toBe(1);
		await drawerEntryReady(page);
		await drawerButton(page, 'Close').click();
		await expect(chips(page)).toHaveText(['Grace Hopper']);

		await saveFormulizeForm(page);
		await expect(autocompleteBox(page, 'nf065_customer')).toHaveValue('Ada Lovelace');
		await expect(chips(page)).toHaveText(['Grace Hopper']);
		const [order] = dbQuery(`SELECT nf065_customer, nf065_extras, nf065_note FROM ${dataTable(orderFid)}`);
		expect(order).toEqual([ada[0], `,${customers('Grace Hopper')[0][0]},`, 'Met at the fair']);
		expect(customers('Ada Lovelace').length).toBe(1);
		await leavePage(page, orderListUrl());
	});

	test('it can be done again inside the drawer, for a new entry in the same form', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(orderListUrl());
		await openEntry(page, page.getByRole('button', { name: `Add ${ORDER_TITLE}`, exact: true }));
		await fillInDetailsFor(page, 'nf065_customer', 'Mary Jackson');
		await field(page, 'nf065_phone').fill('555 0102');

		await fillInDetailsFor(page, 'nf065_referrer', 'Katherine Johnson');
		await expect(field(page, 'nf065_name')).toHaveValue('Katherine Johnson');
		await expect(field(page, 'nf065_phone')).toHaveValue('');
		await field(page, 'nf065_phone').fill('555 0103');
		await waitForDrawerFormToken(page);
		await drawerButton(page, 'Save and Close').click();

		// back to Mary's form, which hasn't been saved
		await expect(field(page, 'nf065_name')).toHaveValue('Mary Jackson');
		await expect(field(page, 'nf065_phone')).toHaveValue('555 0102');
		await expect(autocompleteBox(entryDrawer(page), 'nf065_referrer')).toHaveValue('Katherine Johnson');
		expect(customers('Mary Jackson')).toEqual([]);
		await drawerButton(page, 'Save and Close').click();

		await expect(autocompleteBox(page, 'nf065_customer')).toHaveValue('Mary Jackson');
		expect(customers('Mary Jackson')[0][4]).toBe(customers('Katherine Johnson')[0][0]);

		const agree = dialog => dialog.accept();
		page.on('dialog', agree);
		await leavePage(page, orderListUrl());
		page.off('dialog', agree);
		await expect(entryArea(page).getByRole('button', { name: `Add ${ORDER_TITLE}`, exact: true })).toBeVisible();
	});

	test('when the new entry can\'t be selected, people are told, and can try again', async ({ page }) => {
		await login(page, 'admin');
		await page.goto(orderListUrl());
		await openEntry(page, page.getByRole('button', { name: `Add ${ORDER_TITLE}`, exact: true }));
		await fillInDetailsFor(page, 'nf065_customer', 'Hedy Lamarr');
		await field(page, 'nf065_phone').fill('555 0106');
		await waitForDrawerFormToken(page);

		// the connection drops twice, when the page asks for the new entry and when they try again. It's the whole context's
		// requests that are cut off, because the site's service worker makes them.
		await page.context().route(/op=get_linked_option/, route => route.abort(), { times: 2 });
		const messages = [];
		const tryAgain = async dialog => { messages.push(dialog.message()); await dialog.accept(); };
		page.on('dialog', tryAgain);
		await drawerButton(page, 'Save and Close').click();
		await expect(autocompleteBox(page, 'nf065_customer')).toHaveValue('Hedy Lamarr');
		expect(messages.length).toBe(2);
		expect(messages[0]).toContain('The new entry was saved, but it could not be selected here.');
		expect(customers('Hedy Lamarr').length).toBe(1);

		await leavePage(page, orderListUrl());
		page.off('dialog', tryAgain);
	});

	test('it works over a form on a page of its own, for a new entry in that same form', async ({ page }) => {
		await login(page, 'admin');
		const [[formSid]] = dbQuery(`SELECT defaultform FROM ${dbPrefix()}_formulize_id WHERE id_form = ${customerFid}`);
		await page.goto(`/modules/formulize/index.php?sid=${formSid}`);
		const pageField = handle => elementRow(page.locator('#formulize_mainform'), handle).locator('input[type="text"]').first();
		await pageField('nf065_name').fill('Dorothy Vaughan');
		await pageField('nf065_phone').fill('555 0104');

		// the two forms have fields with the same names, so each has to keep its own values
		await fillInDetailsFor(page, 'nf065_referrer', 'Annie Easley');
		await expect(field(page, 'nf065_name')).toHaveValue('Annie Easley');
		await expect(field(page, 'nf065_phone')).toHaveValue('');
		await field(page, 'nf065_phone').fill('555 0105');
		await waitForDrawerFormToken(page);
		await drawerButton(page, 'Save and Close').click();

		await expect(entryDrawer(page)).toBeHidden();
		await expect(pageField('nf065_referrer')).toHaveValue('Annie Easley');
		await expect(pageField('nf065_name')).toHaveValue('Dorothy Vaughan');
		await expect(pageField('nf065_phone')).toHaveValue('555 0104');
		expect(customers('Dorothy Vaughan')).toEqual([]);
		await saveFormulizeForm(page);
		await expect.poll(() => customers('Dorothy Vaughan').length).toBe(1);
		const [dorothy] = customers('Dorothy Vaughan');
		expect([dorothy[1], dorothy[4]]).toEqual(['555 0104', customers('Annie Easley')[0][0]]);
		await leavePage(page, orderListUrl());
	});

	// afterAll rather than a trailing test(): test.describe.serial skips everything after a failure, so a
	// trailing cleanup test would leave the throwaway forms behind. See 034 for the full rationale.
	test.afterAll(async ({ browser }) => {
		const page = await browser.newPage();
		await login(page, 'admin');
		await deleteMuseumFormsTitled(page, [ORDER_TITLE, CUSTOMER_TITLE]);
		await page.close();
	});
});
