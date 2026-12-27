const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { login, saveAdminForm, saveAdminSettings, saveAndCloseEntry, waitForAdminPageReady, setCodeMirrorValue, createMuseumForm, deleteMuseumFormsTitled, openEntry, entryArea } from '../../utils';

/**
 * Processing a queue through the Public API, the way a scheduled job does, runs that queue's items and no others.
 *
 * A queue's items used to be found by looking for its handle anywhere in their file names. So processing "orders" also ran,
 * and removed, what was waiting in "orders_email".
 *
 * Saving a new order here puts an item in each of two queues whose handles start the same, from the form's after save
 * procedure. Each item fills in a column of the order, so the list shows which of them have run.
 *
 * tests/queue_test.php has the detail: item descriptions that look like handles, duplicates, deleting, and files with
 * older names. Processing "all" is not tested, because it would run whatever else is waiting on the site.
 *
 * This changes a site-wide setting, the Public API, so it runs in the sequential stage. It puts the setting back.
 */

const FORM_TITLE = 'Queue Orders 055';
const QUEUE = 'orders055';
const LONGER_QUEUE = 'orders055_email';
const ORDER = 'Order for the queue';
const PACKED = 'Packed by its queue';
const EMAILED = 'Emailed by its queue';

// The email goes into its queue first. If processing the other queue ran both, they'd run in that order, so the email
// would be there by the time the order is packed, and the test doesn't have to wait to see that it isn't.
const PROCEDURE = `<?php

if($newEntry) {
	$queueHandler = xoops_getmodulehandler('queue', 'formulize');
	$queueHandler->append('${LONGER_QUEUE}', "formulize_writeEntry(array('qo055_emailed' => '${EMAILED}'), $entry_id, forceUpdate: true);", "order $entry_id");
	$queueHandler->append('${QUEUE}', "formulize_writeEntry(array('qo055_packed' => '${PACKED}'), $entry_id, forceUpdate: true);", "order $entry_id");
}
`;

const SETTINGS_URL = '/modules/formulize/admin/ui.php?page=settings&view=advanced';

let fid = 0;
let apiWasOn = null;

const publicApi = (page, on) => page.locator(`input[name="formulizePublicAPIEnabled"][value="${on ? 1 : 0}"]`);

async function openApiSettings(page) {
	await page.goto(SETTINGS_URL);
	await page.locator('.formulize-config-settings').waitFor({ state: 'visible' });
}

// Ask for a queue to be processed. Like a scheduled job, this isn't logged in. It calls index.php directly, as
// 02-validate/042 does, which also has a test of the rewritten address.
async function processQueue(request, handle) {
	return await request.get(`/modules/formulize/public_api/index.php?apiPath=formulize-public-api/v1/queue/${handle}/process`);
}

const orderRow = page => page.getByRole('row').filter({ hasText: ORDER });

// A queue is processed in the background, after the API has answered, so look at the list until the item has run
async function expectOrderToShow(page, text) {
	await expect(async () => {
		await page.goto(`/modules/formulize/index.php?fid=${fid}`);
		await expect(orderRow(page)).toContainText(text, { timeout: 2000 });
	}).toPass({ timeout: 60000 });
}

test.describe.serial('Processing a queue through the Public API', () => {

	test('build a form that puts items in two queues when an order is saved, and turn on the Public API', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await deleteMuseumFormsTitled(page, [FORM_TITLE]); // left behind by an aborted run

		fid = await createMuseumForm(page, FORM_TITLE);
		expect(fid).toBeGreaterThan(0);
		for (const [caption, handle] of [['Order', 'qo055_order'], ['Packed', 'qo055_packed'], ['Emailed', 'qo055_emailed']]) {
			await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=new&fid=${fid}&aid=0&type=text`);
			await waitForAdminPageReady(page);
			await page.locator('input[name="elements-ele_caption"]').fill(caption);
			await page.locator('input[name="elements-ele_handle"]').fill(handle);
			await saveAdminForm(page);
			await expect(page.getByRole('heading')).toContainText(caption);
		}

		// A new form's list shows only its principal identifier, the order, until its columns are chosen. The other two
		// are what show that the items have run.
		const settingsUrl = `/modules/formulize/admin/ui.php?page=form&fid=${fid}&aid=0&tab=settings`;
		const listColumns = page.locator('select[name="headerlist[]"]');
		await page.goto(settingsUrl);
		await waitForAdminPageReady(page);
		await listColumns.selectOption(['Order', 'Packed', 'Emailed'].map(label => ({ label })));
		await saveAdminForm(page);
		await page.goto(settingsUrl);
		await waitForAdminPageReady(page);
		await expect(listColumns.locator('option:checked')).toHaveText(['Order', 'Packed', 'Emailed']);

		const proceduresUrl = `/modules/formulize/admin/ui.php?page=form&fid=${fid}&aid=0&tab=procedures`;
		await page.goto(proceduresUrl);
		await waitForAdminPageReady(page);
		await setCodeMirrorValue(page, 'textarea[name="forms-on_after_save"]', PROCEDURE);
		await saveAdminForm(page);
		await page.goto(proceduresUrl);
		await waitForAdminPageReady(page);
		await expect(page.locator('textarea[name="forms-on_after_save"]')).toHaveValue(new RegExp(LONGER_QUEUE));

		await openApiSettings(page);
		apiWasOn = await publicApi(page, true).isChecked();
		if (!apiWasOn) {
			await publicApi(page, true).check();
			await saveAdminSettings(page);
			// Formulize turns it back off if the API doesn't answer
			await openApiSettings(page);
			await expect(publicApi(page, true)).toBeChecked();
		}
	});

	test('saving an order runs nothing yet', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/index.php?fid=${fid}`);
		await openEntry(page, page.getByRole('button', { name: `Add ${FORM_TITLE}`, exact: true }));
		await entryArea(page).getByRole('textbox', { name: 'Order' }).fill(ORDER);
		await saveAndCloseEntry(page);

		await expect(orderRow(page)).toHaveCount(1);
		// the columns have to be in the list, or not finding the words in the row would prove nothing
		for (const caption of ['Packed', 'Emailed']) {
			await expect(page.getByRole('columnheader').filter({ hasText: caption }).first()).toBeVisible();
		}
		await expect(orderRow(page)).not.toContainText(PACKED);
		await expect(orderRow(page)).not.toContainText(EMAILED);
	});

	test('processing a queue runs its own item, and leaves the one in the queue that starts the same', async ({ page, request }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		const response = await processQueue(request, QUEUE);
		expect(response.status()).toBe(200);
		expect(await response.json()).toBe(true); // handed off, to run in the background

		await expectOrderToShow(page, PACKED);
		await expect(orderRow(page)).not.toContainText(EMAILED);
	});

	test('the item that was left is still waiting, and runs when its own queue is processed', async ({ page, request }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		const response = await processQueue(request, LONGER_QUEUE);
		expect(response.status()).toBe(200);

		await expectOrderToShow(page, EMAILED);
		await expect(orderRow(page)).toContainText(PACKED);
	});

	// afterAll rather than a trailing test, because describe.serial skips everything after a failure
	test.afterAll(async ({ browser, request }) => {
		// When a test failed, items can still be waiting. Processing their queues is how a person would clear them.
		await processQueue(request, QUEUE);
		await processQueue(request, LONGER_QUEUE);

		const page = await browser.newPage();
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await deleteMuseumFormsTitled(page, [FORM_TITLE]);
		if (apiWasOn === false) {
			await openApiSettings(page);
			await publicApi(page, false).check();
			await saveAdminSettings(page);
			await openApiSettings(page);
			await expect(publicApi(page, false)).toBeChecked();
		}
		await page.close();
	});
});
