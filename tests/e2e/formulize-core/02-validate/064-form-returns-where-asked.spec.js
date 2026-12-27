const { test, expect } = require('@playwright/test');
import { login, leavePage, waitForFormulizeFormToken, openEntry, dbQuery, dbPrefix, sqlEscape } from '../../utils';
import { formId } from '../01-setup/museum-forms';

// Where a form screen goes when the person is done with it, by Save and Close or by Close. Both go to the same place.
//
//  - A link can name the page to go back to: dd in its address is a screen, and dd_ve an entry to show in it. So a
//    page about one entry can open another entry, and get the person back to the first entry afterwards.
//  - Leaving out dd_ve goes back to the screen with no entry, such as a list. A dd that isn't a screen is ignored.
//  - With no dd, an entry opened from a list goes back to the list, and an entry opened by its own address goes to
//    the form's default list. Close used to post back to the address it was opened at, so an entry opened by its own
//    address just drew itself again.
//  - The form screen a person is sent back to works out its own way back, rather than taking the one the form they
//    left posted to it.
//
// Uses the museum's Visits and Offers, which no other validate spec uses. An offer is opened, and Save and Close saves
// it with nothing changed, so its values stay as they are. Every test leaves the page it ends on, so no lock is kept.

test.describe.configure({ mode: 'serial' });

const OFFER = 'Sketchbook';
const VISIT = 'Walk-in in April';

let offersFormSid = 0;
let offersListSid = 0;
let visitsFormSid = 0;
let visitsListSid = 0;
let offerId = 0;
let visitId = 0;

test.beforeAll(() => {
	[offersFormSid, offersListSid] = dbQuery(`SELECT defaultform, defaultlist FROM ${dbPrefix()}_formulize_id WHERE id_form = ${formId('Offers')}`)[0];
	[visitsFormSid, visitsListSid] = dbQuery(`SELECT defaultform, defaultlist FROM ${dbPrefix()}_formulize_id WHERE id_form = ${formId('Visits')}`)[0];
	offerId = dbQuery(`SELECT entry_id FROM ${dbPrefix()}_formulize_offers WHERE offers_item = '${sqlEscape(OFFER)}'`)[0][0];
	visitId = dbQuery(`SELECT entry_id FROM ${dbPrefix()}_formulize_visits WHERE visits_name = '${sqlEscape(VISIT)}'`)[0][0];
});

const offerItem = page => page.locator('.form-row:has(.formulize-label-offers_item) input[type="text"]');
const visitName = page => page.locator('.form-row:has(.formulize-label-visits_name) input[type="text"]');
const showingEntries = page => page.getByText(/Showing entries:/).first();

async function openOffer(page, query) {
	await page.goto(`/modules/formulize/index.php?sid=${offersFormSid}&ve=${offerId}${query}`);
	await expect(offerItem(page)).toHaveValue(OFFER);
}

async function close(page) {
	await page.waitForLoadState('load');
	await page.getByRole('button', { name: 'Close', exact: true }).click();
}

async function saveAndClose(page) {
	await page.locator('div#formulizeform').click();
	await waitForFormulizeFormToken(page);
	await page.getByRole('link', { name: 'Save and Close' }).click();
}

async function expectTheVisit(page) {
	await expect(visitName(page)).toHaveValue(VISIT, { timeout: 30000 });
	await expect(page).toHaveURL(new RegExp(`[?&]sid=${visitsFormSid}&ve=${visitId}$`));
	await expect(page.getByText('Your changes were not saved.')).toHaveCount(0);
}

async function expectTheList(page, sid) {
	await expect(showingEntries(page)).toBeVisible({ timeout: 30000 });
	await expect(page).toHaveURL(new RegExp(`[?&]sid=${sid}$`));
}

test.describe('A form screen goes back where it was asked to', () => {

	test.beforeEach(async ({ page }) => {
		await login(page, 'curator1');
	});

	test('Close goes to the entry dd and dd_ve name', async ({ page }) => {
		await openOffer(page, `&dd=${visitsFormSid}&dd_ve=${visitId}`);
		await close(page);
		await expectTheVisit(page);
		await leavePage(page);
	});

	test('Save and Close goes to the entry dd and dd_ve name, and that form goes back to its own list', async ({ page }) => {
		await openOffer(page, `&dd=${visitsFormSid}&dd_ve=${visitId}`);
		await saveAndClose(page);
		await expectTheVisit(page);
		// the offer's done destination was posted here too, and isn't the visit's
		await close(page);
		await expectTheList(page, visitsListSid);
		await leavePage(page);
	});

	test('with no dd_ve, it goes to the screen dd names', async ({ page }) => {
		await openOffer(page, `&dd=${visitsListSid}`);
		await close(page);
		await expectTheList(page, visitsListSid);
		await leavePage(page);
	});

	test('a dd that isn\'t a screen is ignored', async ({ page }) => {
		await openOffer(page, '&dd=999999&dd_ve=1');
		await close(page);
		await expectTheList(page, offersListSid);
		await leavePage(page);
	});

	test('an entry opened by its own address goes to the form\'s list, by Close and by Save and Close', async ({ page }) => {
		await openOffer(page, '');
		await close(page);
		await expectTheList(page, offersListSid);

		await openOffer(page, '');
		await saveAndClose(page);
		await expectTheList(page, offersListSid);
		await leavePage(page);
	});

	test('an entry opened from a list goes back to the list', async ({ page }) => {
		await page.goto(`/modules/formulize/index.php?sid=${offersListSid}`);
		await expect(showingEntries(page)).toBeVisible({ timeout: 30000 });
		await openEntry(page, page.getByRole('row', { name: new RegExp(OFFER) }).getByRole('link').first());
		await expect(offerItem(page)).toHaveValue(OFFER);
		await close(page);
		await expectTheList(page, offersListSid);
		await leavePage(page);
	});
});
