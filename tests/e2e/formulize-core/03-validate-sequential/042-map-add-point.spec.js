const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { dbQuery, dbPrefix, sqlEscape, login, deleteMuseumForm, entryArea, entryButton, saveAndCloseEntry, waitForMapToSettle } from '../../utils';

// Adding entries from a map screen: the Add button puts the map into placing mode, a click on the map marks the spot,
// and the new entry opens with the latitude and longitude of that spot filled in, in the drawer or full screen as the
// screen's "Where should entries open?" setting says. The point is saved even when the form screen leaves out the
// latitude and longitude, and someone who can't add entries gets no button.
//
// It builds a small form of places, and a map of them, through the MCP tools, and deletes the form through the admin
// interface at the end. It runs after 040, which turns the MCP server on and makes the admin an API key, and reads that
// key the way 041 and 045 do. It's in this folder rather than 02-validate because it turns the Auditors group's access
// to its form on and off.

test.describe.configure({ mode: 'serial' });

const MCP = '/mcp/index.php/mcp';
const FORM_TITLE = 'MCP Map Add Test Places';
const NAME = 'mcp_map_add_test_places_place_name';
const LAT = 'mcp_map_add_test_places_latitude';
const LNG = 'mcp_map_add_test_places_longitude';

let apiKey = null;
let requestId = 0;
let fid = null;
let sid = null;
let formScreenId = null;
let auditorsId = null;

async function callToolOk(request, name, args) {
	const res = await request.post(MCP, {
		headers: { 'Authorization': `Bearer ${apiKey}` },
		data: { jsonrpc: '2.0', id: ++requestId, method: 'tools/call', params: { name, arguments: args } }
	});
	const body = await res.json();
	expect(body.error, `${name} should succeed, but returned: ${JSON.stringify(body.error)}`).toBeUndefined();
	return JSON.parse(body.result.content[0].text);
}

function formsMadeByThisFile() {
	return dbQuery(`SELECT id_form FROM ${dbPrefix()}_formulize_id WHERE form_title = '${sqlEscape(FORM_TITLE)}'`).map(row => parseInt(row[0], 10));
}

/**
 * The places this file has saved, by name, with the latitude and longitude stored for each.
 */
function storedPlace(name) {
	const rows = dbQuery(`SELECT ${LAT}, ${LNG} FROM ${dbPrefix()}_formulize_mcp_map_add_test_places WHERE ${NAME} = '${sqlEscape(name)}'`);
	return rows.length ? { lat: parseFloat(rows[0][0]), lng: parseFloat(rows[0][1]) } : null;
}

async function deleteForms(browser) {
	const fids = formsMadeByThisFile();
	if (!fids.length) { return; }
	const page = await browser.newPage();
	try {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		for (const formId of fids) {
			await deleteMuseumForm(page, formId);
		}
	} finally {
		await page.close();
	}
}

async function openMap(page) {
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await waitForMapToSettle(page);
}

/**
 * Click Add, then click the map a little away from its middle, where there's no pin.
 */
async function addAtAPoint(page, offset) {
	await page.locator('.formulize-map-add').click();
	await expect(page.locator('.formulize-map-hint')).toBeVisible();
	const box = await page.locator('.leaflet-container').boundingBox();
	await page.mouse.click(box.x + box.width / 2 + offset.x, box.y + box.height / 2 + offset.y);
}

/**
 * The value an element of the new entry starts out with, whether the element is a box on the form or a hidden field.
 */
function newEntryField(page, elementId) {
	return entryArea(page).locator(`input[name="de_${fid}_new_${elementId}"]`);
}

function elementId(handle) {
	return parseInt(dbQuery(`SELECT ele_id FROM ${dbPrefix()}_formulize WHERE ele_handle = '${handle}'`)[0][0], 10);
}

async function nameAndSave(page, name) {
	const nameBox = newEntryField(page, elementId(NAME));
	await nameBox.click();
	await nameBox.fill(name);
	await saveAndCloseEntry(page);
	// the map comes back with the new place on it
	await expect(page.locator(`img.leaflet-marker-icon[title="${name}"]`)).toHaveCount(1, { timeout: 30000 });
}

test.beforeAll(async ({ browser }) => {
	await deleteForms(browser);
	const page = await browser.newPage();
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	// The key 040 made, masked on screen, and only available in the data-key attribute of its copy icon
	await page.goto('/modules/formulize/admin/ui.php?page=users&view=apikeys');
	await page.locator('.admin-ui').waitFor({ state: 'visible' });
	apiKey = await page.locator('td[id=key-1] .key-copy').getAttribute('data-key');
	expect(apiKey, 'the API key 040 made should be listed').toBeTruthy();
	await page.close();
	auditorsId = parseInt(dbQuery(`SELECT groupid FROM ${dbPrefix()}_groups WHERE name = 'Auditors'`)[0][0], 10);
});

test.afterAll(async ({ browser }) => {
	await deleteForms(browser);
	expect(formsMadeByThisFile(), 'the form these tests made should be gone').toEqual([]);
});

test.describe('Adding entries from a map', () => {

	test('a map of places, made through MCP, has an Add button and opens entries in the drawer', async ({ request }) => {
		const form = await callToolOk(request, 'create_form', { title: FORM_TITLE, application_id_or_name: 'Museum' });
		fid = parseInt(form.form_id, 10);
		formScreenId = parseInt(form.default_form_screen_id, 10);
		await callToolOk(request, 'create_text_box_element', { form_id: fid, type: 'text', caption: 'Place name', properties: {}, principal_identifier: true });
		await callToolOk(request, 'create_text_box_element', { form_id: fid, type: 'number', caption: 'Latitude', properties: { decimals: 6, min: -90, max: 90 } });
		await callToolOk(request, 'create_text_box_element', { form_id: fid, type: 'number', caption: 'Longitude', properties: { decimals: 6, min: -180, max: 180 } });
		await callToolOk(request, 'create_entries', { form_id: fid, data: [
			{ [NAME]: 'St. Lawrence Market', [LAT]: 43.6487, [LNG]: -79.3716 },
			{ [NAME]: 'CN Tower', [LAT]: 43.6426, [LNG]: -79.3871 }
		] });
		// the new settings are left out, so the screen starts with what new map screens get
		const screen = await callToolOk(request, 'create_map_screen', {
			form_id: fid, title: `${FORM_TITLE} map`, latitude_element: LAT, longitude_element: LNG, label_element: NAME
		});
		sid = screen.screen_id;
		expect(screen.open_entries_in).toBe('drawer');
		expect(screen.add_button_text).toBe('Add to the map');
	});

	test('Add, then a click on the map, opens a new entry in the drawer at that point', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		const add = page.locator('.formulize-map-add');
		await expect(add).toHaveText('Add to the map');
		// Escape changes their mind
		await add.click();
		await expect(page.locator('.formulize-map-hint')).toContainText('Click the map where the new entry goes');
		await expect(add).toHaveText('Cancel');
		await page.keyboard.press('Escape');
		await expect(page.locator('.formulize-map-hint')).toBeHidden();
		await expect(add).toHaveText('Add to the map');

		await addAtAPoint(page, { x: -120, y: -80 });
		await expect(page.locator('.formulize-drawer')).toBeVisible();
		const lat = newEntryField(page, elementId(LAT));
		const lng = newEntryField(page, elementId(LNG));
		await expect(lat).not.toHaveValue('');
		const clicked = { lat: parseFloat(await lat.inputValue()), lng: parseFloat(await lng.inputValue()) };
		// a little north and west of the pins, which are in downtown Toronto
		expect(clicked.lat).toBeGreaterThan(43.6426);
		expect(clicked.lng).toBeLessThan(-79.3716);
		await nameAndSave(page, 'Drawer place');
		const stored = storedPlace('Drawer place');
		expect(stored.lat).toBeCloseTo(clicked.lat, 5);
		expect(stored.lng).toBeCloseTo(clicked.lng, 5);
	});

	test('View Entry in a popup opens the entry in the drawer, over the map', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		await page.locator('img.leaflet-marker-icon[title="CN Tower"]').click();
		await page.locator('.leaflet-popup-content').getByRole('link', { name: 'View Entry' }).click();
		await expect(page.locator('.formulize-drawer')).toBeVisible();
		await expect(entryArea(page).locator(`input[name^="de_${fid}_"][name$="_${elementId(NAME)}"]`)).toHaveValue('CN Tower');
		await expect(page.locator('.leaflet-container')).toBeVisible();
		await entryButton(page, 'Close').click();
		await expect(page.locator('.formulize-drawer')).toBeHidden();
	});

	test('full screen, the new entry opens in place of the map, and comes back to it', async ({ page, request }) => {
		await callToolOk(request, 'update_map_screen', { screen_id: sid, open_entries_in: 'full_screen' });
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		await Promise.all([page.waitForEvent('load'), addAtAPoint(page, { x: 120, y: 80 })]);
		await expect(page.locator('.leaflet-container')).toHaveCount(0);
		const lat = newEntryField(page, elementId(LAT));
		await expect(lat).not.toHaveValue('');
		const clickedLat = parseFloat(await lat.inputValue());
		expect(clickedLat).toBeLessThan(43.6487); // south of the pins
		await nameAndSave(page, 'Full screen place');
		expect(storedPlace('Full screen place').lat).toBeCloseTo(clickedLat, 5);
	});

	test('the point is saved when the form screen leaves out the latitude and longitude', async ({ page, request }) => {
		await callToolOk(request, 'update_form_screen', { screen_id: formScreenId, pages: [{ page_number: 1, remove_elements: [LAT, LNG] }] });
		await callToolOk(request, 'update_map_screen', { screen_id: sid, open_entries_in: 'drawer' });
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		await addAtAPoint(page, { x: -60, y: 120 });
		await expect(page.locator('.formulize-drawer')).toBeVisible();
		await expect(entryArea(page).locator('.formulize-label-' + LAT)).toHaveCount(0);
		await nameAndSave(page, 'Hidden fields place');
		const stored = storedPlace('Hidden fields place');
		expect(stored.lat).toBeLessThan(43.6487);
		expect(stored.lng).not.toBe(0);
	});

	test('someone who can only look at the places gets no Add button', async ({ page, request }) => {
		await callToolOk(request, 'set_form_permissions', { form_id: fid, groups: [{ group_id: auditorsId, grants_access: true, abilities: ['view_globalscope'] }] });
		await login(page, 'auditor1', '12345');
		await openMap(page);
		await expect(page.locator('img.leaflet-marker-icon[title="CN Tower"]')).toHaveCount(1);
		await expect(page.locator('.formulize-map-add')).toHaveCount(0);
		// and the drawer doesn't fill in a point for them, whatever is asked for. A form that took the point would carry
		// where it came from to the save, in hidden fields.
		const response = await page.request.post(`/modules/formulize/include/formdisplay-elementsonly.php?fid=${fid}&sid=${formScreenId}&entry_id=&formname=formulize_drawer`, {
			form: { 'formulize_startingValues[source]': 'map', 'formulize_startingValues[id]': String(sid), 'formulize_startingValues[lat]': '43.6', 'formulize_startingValues[lng]': '-79.4' }
		});
		expect(response.ok()).toBe(true);
		expect(await response.text()).not.toContain('formulize_startingValues');
		await callToolOk(request, 'set_form_permissions', { form_id: fid, groups: [{ group_id: auditorsId, preset: 'none' }] });
	});

	test('a map with no Add button text has no Add button', async ({ page, request }) => {
		const screen = await callToolOk(request, 'update_map_screen', { screen_id: sid, add_button_text: '' });
		expect(screen.add_button_text).toBe('');
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		await expect(page.locator('img.leaflet-marker-icon[title="CN Tower"]')).toHaveCount(1);
		await expect(page.locator('.formulize-map-add')).toHaveCount(0);
	});
});
