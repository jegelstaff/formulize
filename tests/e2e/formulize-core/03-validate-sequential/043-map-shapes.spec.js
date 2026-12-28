const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { dbQuery, dbPrefix, sqlEscape, login, deleteMuseumForm, entryArea, saveAndCloseEntry, saveAdminForm, waitForAdminPageReady, openElementAccordion, conditionalElementReady, conditionalChecksFinished } from '../../utils';

// Areas on maps: the Map Shape element, which holds an area drawn on a small map in the form, and map screens that
// show a form's entries as areas, by that element. A new area is drawn on the map screen by clicking at its corners,
// and the new entry opens with it, in the drawer or full screen. An area is changed by dragging its corners in the
// entry's form.
//
// It builds a small form of areas, and a map of them, through the MCP tools, and deletes the form through the admin
// interface at the end. A second form, of places with no Map Shape element, checks that choosing areas for its map in
// the admin adds one, that a copy of that element comes with a copy of its size, and that a value worked out by a formula
// shows in a new entry before it's saved. The size of an area shows that way too. It runs after 040, which turns the MCP server on and makes the admin an API key, and reads that
// key the way 041, 042 and 045 do.

test.describe.configure({ mode: 'serial' });

const MCP = '/mcp/index.php/mcp';
const FORM_TITLE = 'MCP Map Shape Test Areas';
const NAME = 'mcp_map_shape_test_areas_area_name';
const AREA = 'mcp_map_shape_test_areas_area';
const SIZE = 'mcp_map_shape_test_areas_size_of_the_area';
const PLACES_FORM_TITLE = 'MCP Map Shape Test Places';
const PLACES_NAME = 'mcp_map_shape_test_places_place_name';
const PLACES_LAT = 'mcp_map_shape_test_places_latitude';
const PLACES_LNG = 'mcp_map_shape_test_places_longitude';

let apiKey = null;
let requestId = 0;
let fid = null;
let sid = null;
let formScreenId = null;
let listScreenId = null;
let placesFormScreenId = null;

async function callTool(request, name, args) {
	const res = await request.post(MCP, {
		headers: { 'Authorization': `Bearer ${apiKey}` },
		data: { jsonrpc: '2.0', id: ++requestId, method: 'tools/call', params: { name, arguments: args } }
	});
	const body = await res.json();
	return body.error ? { result: null, error: body.error } : { result: JSON.parse(body.result.content[0].text), error: null };
}

async function callToolOk(request, name, args) {
	const { result, error } = await callTool(request, name, args);
	expect(error, `${name} should succeed, but returned: ${JSON.stringify(error)}`).toBeNull();
	return result;
}

function formsMadeByThisFile() {
	return dbQuery(`SELECT id_form FROM ${dbPrefix()}_formulize_id WHERE form_title IN ('${sqlEscape(FORM_TITLE)}', '${sqlEscape(PLACES_FORM_TITLE)}')`).map(row => parseInt(row[0], 10));
}

/**
 * The area stored for an entry, by its name, as the GeoJSON it's stored as
 */
function storedArea(name) {
	const rows = dbQuery(`SELECT ${AREA} FROM ${dbPrefix()}_formulize_mcp_map_shape_test_areas WHERE ${NAME} = '${sqlEscape(name)}'`);
	return rows.length ? JSON.parse(rows[0][0]) : null;
}

/**
 * The size stored for an entry, by its name, as a number
 */
function storedSize(name) {
	const rows = dbQuery(`SELECT ${SIZE} FROM ${dbPrefix()}_formulize_mcp_map_shape_test_areas WHERE ${NAME} = '${sqlEscape(name)}'`);
	return rows.length && rows[0][0] !== 'NULL' ? parseFloat(rows[0][0]) : null;
}

/**
 * The row of an element in the entry showing, by its handle, to read what the element shows
 */
function rowOf(page, handle) {
	return entryArea(page).locator(`.form-row:has(.formulize-label-${handle})`);
}

/**
 * The size the entry showing says, with its unit, such as "34.39 ha", or null if it shows none
 */
async function sizeShown(page) {
	const match = (await rowOf(page, SIZE).textContent()).match(/[\d.,]+ ha/);
	return match ? match[0] : null;
}

const NOT_WORKED_OUT_YET = 'This will be determined after the form is saved';

function cornersOf(geojson) {
	return geojson.coordinates[0].length - 1; // the first corner is repeated at the end
}

function elementId(handle) {
	return parseInt(dbQuery(`SELECT ele_id FROM ${dbPrefix()}_formulize WHERE ele_handle = '${handle}'`)[0][0], 10);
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

function areasOnTheMap(page) {
	return page.locator(`#formulize-map-${fid}-${sid} path.leaflet-interactive`);
}

async function openMap(page) {
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await expect(areasOnTheMap(page).first()).toBeVisible();
	// the map fits itself to the areas once the page is shown, so let it settle before clicking on it
	await page.waitForTimeout(1500);
}

/**
 * The middle of the part of a map that's in the window, after scrolling it into view. A map can be taller than the
 * window, and a click outside the window lands nowhere. It's kept as a place on the map, measured from the map's top
 * left corner, and not as a place in the window, because the page can move once drawing has started. See clickCorners().
 */
async function visibleMiddleOf(page, map) {
	await map.scrollIntoViewIfNeeded();
	const box = await map.boundingBox();
	const viewport = page.viewportSize();
	const top = Math.max(box.y, 0);
	const bottom = Math.min(box.y + box.height, viewport.height);
	return { map, x: box.width / 2, y: (top + bottom) / 2 - box.y };
}

/**
 * Click at each of these corners, given as offsets from the middle of the map. The map is found again before each click,
 * the way a person aims at it where it is. Clicking a map can move the page: in WebKit the first click scrolled it about
 * 96px, while the top of the map was under Lyris's bar at the top of the page, and the corners after it missed.
 */
async function clickCorners(page, middle, corners) {
	for (const [dx, dy] of corners) {
		const box = await middle.map.boundingBox();
		await page.mouse.click(box.x + middle.x + dx, box.y + middle.y + dy);
		await page.waitForTimeout(250);
	}
}

/**
 * The value of the Map Shape element in the form showing, from its hidden field
 */
async function shapeInForm(page) {
	return await entryArea(page).locator('.formulize-map-shape').evaluate(map => document.getElementById(map.id.replace(/-map$/, '')).value);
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
});

test.afterAll(async ({ browser }) => {
	await deleteForms(browser);
	expect(formsMadeByThisFile(), 'the form these tests made should be gone').toEqual([]);
});

test.describe('Areas on maps', () => {

	test('a form of areas and a map of them, made through MCP', async ({ request }) => {
		const form = await callToolOk(request, 'create_form', { title: FORM_TITLE, application_id_or_name: 'Museum' });
		fid = parseInt(form.form_id, 10);
		formScreenId = parseInt(form.default_form_screen_id, 10);
		listScreenId = parseInt(form.default_list_screen_id, 10);
		await callToolOk(request, 'create_text_box_element', { form_id: fid, type: 'text', caption: 'Area name', properties: {}, principal_identifier: true });
		const element = await callToolOk(request, 'create_map_shape_element', { form_id: fid, caption: 'Area', properties: { centerLatitude: 43.65, centerLongitude: -79.38, zoom: 13 } });
		expect(element.handle).toBe(AREA);
		// it comes with the size of its area, in hectares
		expect(element.came_with.map(made => [made.type, made.handle])).toEqual([['mapShapeArea', SIZE]]);
		// a custom tile set needs its address
		const { error } = await callTool(request, 'create_map_shape_element', { form_id: fid, caption: 'Not made', properties: { tileset: 'custom' } });
		expect(error.message).toContain('customTileUrl');
		// an area can be given as GeoJSON, or as a list of [latitude, longitude] corners
		await callToolOk(request, 'create_entries', { form_id: fid, data: [
			{ [NAME]: 'Downtown block', [AREA]: '{"type":"Polygon","coordinates":[[[-79.3871,43.6426],[-79.38,43.6426],[-79.38,43.648],[-79.3871,43.648],[-79.3871,43.6426]]]}' },
			{ [NAME]: 'Triangle park', [AREA]: '[[43.655,-79.395],[43.66,-79.39],[43.652,-79.388]]' }
		] });
		expect(storedArea('Triangle park')).toEqual({ type: 'Polygon', coordinates: [[[-79.395, 43.655], [-79.39, 43.66], [-79.388, 43.652], [-79.395, 43.655]]] });
		// the sizes are worked out as the entries are saved: the block is about 573 m by 600 m
		const hectares = storedSize('Downtown block');
		expect(hectares).toBeGreaterThan(33);
		expect(hectares).toBeLessThan(36);
		// a new unit works out every entry's size again
		await callToolOk(request, 'update_map_shape_area_element', { element_identifier: SIZE, properties: { unit: 'acres' } });
		expect(Math.abs(storedSize('Downtown block') - hectares * 2.4710538)).toBeLessThan(0.02);
		await callToolOk(request, 'update_map_shape_area_element', { element_identifier: SIZE, properties: { unit: 'hectares' } });
		expect(storedSize('Downtown block')).toBe(hectares);
		// the map needs a Map Shape element, and only takes one
		const missing = await callTool(request, 'create_map_screen', { form_id: fid, title: `${FORM_TITLE} incomplete`, plot_by: 'shapes', label_element: NAME });
		expect(missing.error.message).toContain('shape_element is required');
		const wrong = await callTool(request, 'create_map_screen', { form_id: fid, title: `${FORM_TITLE} incomplete`, plot_by: 'shapes', label_element: NAME, shape_element: NAME });
		expect(wrong.error.message).toContain('is not a Map Shape element');
		const screen = await callToolOk(request, 'create_map_screen', { form_id: fid, title: `${FORM_TITLE} map`, plot_by: 'shapes', shape_element: AREA, label_element: NAME });
		sid = screen.screen_id;
		expect(screen.plot_by).toBe('shapes');
		expect(screen.shape_element).toBe(AREA);
		expect(screen.open_entries_in).toBe('drawer');
		// the list of areas describes each one rather than showing its coordinates
		await callToolOk(request, 'update_list_screen', { screen_id: listScreenId, columns: [{ element: NAME }, { element: AREA }, { element: SIZE }] });
	});

	test('the map shows each entry as an area, with its popup', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		await expect(areasOnTheMap(page)).toHaveCount(2);
		await areasOnTheMap(page).first().click({ force: true });
		await expect(page.locator('.leaflet-popup-content')).toContainText('View Entry');
	});

	test('zoomed out, an area too small to see is a pin, with the same popup, and an area again zoomed in', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		const map = page.locator(`#formulize-map-${fid}-${sid}`);
		const pins = map.locator('img.leaflet-marker-icon');
		await expect(pins).toHaveCount(0);
		// each area is a few hundred metres across, so six steps out it's a pixel or two
		for (let step = 0; step < 6; step++) {
			await map.locator('.leaflet-control-zoom-out').click();
			await page.waitForTimeout(500); // the zoom animates, and a click during it is ignored
		}
		await expect(pins).toHaveCount(2);
		await expect(areasOnTheMap(page)).toHaveCount(0);
		await pins.first().click();
		await expect(page.locator('.leaflet-popup-content')).toContainText('View Entry');
		for (let step = 0; step < 6; step++) {
			await map.locator('.leaflet-control-zoom-in').click();
			await page.waitForTimeout(500);
		}
		await expect(areasOnTheMap(page)).toHaveCount(2);
		await expect(pins).toHaveCount(0);
	});

	test('Add, then clicks at the corners of an area, opens a new entry in the drawer with the area', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		await page.locator('.formulize-map-add').click();
		await expect(page.locator('.formulize-map-hint')).toContainText('Click the map at each corner of the new area');
		const middle = await visibleMiddleOf(page, page.locator(`#formulize-map-${fid}-${sid}`));
		const corners = [[-220, -100], [-100, -100], [-100, 20], [-220, 20]];
		await clickCorners(page, middle, corners);
		// clicking the first corner again finishes the area
		await clickCorners(page, middle, [corners[0]]);
		await expect(page.locator('.formulize-drawer')).toBeVisible();
		await expect(entryArea(page).locator('.formulize-map-shape path.leaflet-interactive')).toHaveCount(1);
		const shape = JSON.parse(await shapeInForm(page));
		expect(cornersOf(shape)).toBe(4);
		const name = entryArea(page).locator(`input[name="de_${fid}_new_${elementId(NAME)}"]`);
		await name.click();
		await name.fill('Drawn in the drawer');
		await saveAndCloseEntry(page);
		await expect(areasOnTheMap(page)).toHaveCount(3, { timeout: 30000 });
		expect(storedArea('Drawn in the drawer')).toEqual(shape);
	});

	test('dragging a corner in the entry\'s form changes the area', async ({ page }) => {
		const before = storedArea('Downtown block');
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/index.php?sid=${formScreenId}&ve=${parseInt(dbQuery(`SELECT entry_id FROM ${dbPrefix()}_formulize_mcp_map_shape_test_areas WHERE ${NAME} = 'Downtown block'`)[0][0], 10)}`);
		const map = page.locator('.formulize-map-shape');
		const corner = map.locator('.marker-icon').first();
		await expect(corner).toBeVisible();
		await map.scrollIntoViewIfNeeded();
		await page.waitForTimeout(500);
		const sizeBefore = `${storedSize('Downtown block').toFixed(2)} ha`;
		expect(await sizeShown(page)).toBe(sizeBefore);
		const box = await corner.boundingBox();
		// the size is worked out again from the new corners, and shown before the entry is saved
		await conditionalElementReady(page, SIZE, async () => {
			await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
			await page.mouse.down();
			for (let step = 1; step <= 10; step++) {
				await page.mouse.move(box.x + box.width / 2 + step * 4, box.y + box.height / 2 + step * 3);
			}
			await page.mouse.up();
		});
		await expect.poll(() => shapeInForm(page)).not.toBe(JSON.stringify(before));
		const changed = JSON.parse(await shapeInForm(page));
		const sizeAfter = await sizeShown(page);
		expect(sizeAfter).not.toBeNull();
		expect(sizeAfter).not.toBe(sizeBefore);
		await saveAndCloseEntry(page);
		expect(storedArea('Downtown block')).toEqual(changed);
		expect(cornersOf(changed)).toBe(4);
		// and it's the size that was saved
		expect(`${storedSize('Downtown block').toFixed(2)} ha`).toBe(sizeAfter);
	});

	test('full screen, an area finished with the Finish button, after taking back a corner', async ({ page, request }) => {
		await callToolOk(request, 'update_map_screen', { screen_id: sid, open_entries_in: 'full_screen' });
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await openMap(page);
		await page.locator('.formulize-map-add').click();
		const middle = await visibleMiddleOf(page, page.locator(`#formulize-map-${fid}-${sid}`));
		await clickCorners(page, middle, [[120, -100], [220, -100], [170, 0], [140, 20]]);
		await page.keyboard.press('Backspace');
		await Promise.all([page.waitForEvent('load'), page.locator('.formulize-map-hint').getByRole('button', { name: 'Finish the area' }).click()]);
		await expect(page.locator('.leaflet-container.formulize-map-shape, .formulize-map-shape')).toBeVisible();
		const shape = JSON.parse(await shapeInForm(page));
		expect(cornersOf(shape)).toBe(3);
		const name = page.locator(`input[name="de_${fid}_new_${elementId(NAME)}"]`);
		await name.click();
		await name.fill('Drawn full screen');
		await saveAndCloseEntry(page);
		await expect(areasOnTheMap(page)).toHaveCount(4, { timeout: 30000 });
		expect(storedArea('Drawn full screen')).toEqual(shape);
	});

	test('the form\'s own Draw button, Clear, and a required area', async ({ page, request }) => {
		await callToolOk(request, 'update_map_shape_element', { element_identifier: AREA, required: true });
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/index.php?sid=${formScreenId}`);
		const map = page.locator('.formulize-map-shape');
		await expect(map).toBeVisible();
		const name = page.locator(`input[name="de_${fid}_new_${elementId(NAME)}"]`);
		await name.click();
		await name.fill('Drawn in the form');
		await page.waitForTimeout(500); // the form's security token is filled in a moment after the first click
		// with no area, the save is refused. The click isn't over until the alert it raises is answered, so it's only
		// waited for after that
		const refusal = page.waitForEvent('dialog');
		const click = page.getByRole('button', { name: 'Save', exact: true }).first().click();
		const dialog = await refusal;
		expect(dialog.message()).toContain('Area');
		await dialog.accept();
		await click;
		// draw one, clear it, and draw it again. The size is worked out from the area each time, before the entry is saved
		await expect(rowOf(page, SIZE)).toContainText(NOT_WORKED_OUT_YET);
		const middle = await visibleMiddleOf(page, map);
		const corners = [[-60, -40], [60, -40], [0, 50]];
		await page.getByRole('button', { name: 'Draw the area' }).click();
		await conditionalElementReady(page, SIZE, () => clickCorners(page, middle, [...corners, corners[0]]));
		await expect.poll(() => shapeInForm(page)).not.toBe('');
		const sizeDrawn = await sizeShown(page);
		expect(sizeDrawn).not.toBeNull();
		// with no area there's no size, and a read-only element with no value isn't shown, so its row fades away
		await page.getByRole('button', { name: 'Clear', exact: true }).click();
		await expect(rowOf(page, SIZE)).toHaveCount(0);
		await conditionalChecksFinished(page);
		expect(await shapeInForm(page)).toBe('');
		await page.getByRole('button', { name: 'Draw the area' }).click();
		await conditionalElementReady(page, SIZE, () => clickCorners(page, middle, [...corners, corners[0]]));
		await expect.poll(() => shapeInForm(page)).not.toBe('');
		expect(await sizeShown(page)).toBe(sizeDrawn);
		const shape = JSON.parse(await shapeInForm(page));
		await saveAndCloseEntry(page);
		expect(storedArea('Drawn in the form')).toEqual(shape);
		await callToolOk(request, 'update_map_shape_element', { element_identifier: AREA, required: false });
	});

	test('a list describes each area by its corners', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/index.php?sid=${listScreenId}`);
		await expect(page.getByText('Area with 3 corners').first()).toBeVisible();
		await expect(page.getByText('Area with 4 corners').first()).toBeVisible();
		await expect(page.locator('#listofentries')).not.toContainText('Polygon');
		// and the size of each area, with its unit
		await expect(page.locator('#listofentries')).toContainText(`${storedSize('Downtown block').toFixed(2)} ha`);
	});

	test('choosing areas on a form with no Map Shape element adds one when the screen is saved', async ({ page, request }) => {
		const form = await callToolOk(request, 'create_form', { title: PLACES_FORM_TITLE, application_id_or_name: 'Museum' });
		const placesFid = parseInt(form.form_id, 10);
		placesFormScreenId = parseInt(form.default_form_screen_id, 10);
		await callToolOk(request, 'create_text_box_element', { form_id: placesFid, type: 'text', caption: 'Place name', properties: {}, principal_identifier: true });
		await callToolOk(request, 'create_text_box_element', { form_id: placesFid, type: 'number', caption: 'Latitude', properties: { decimals: 6, min: -90, max: 90 } });
		await callToolOk(request, 'create_text_box_element', { form_id: placesFid, type: 'number', caption: 'Longitude', properties: { decimals: 6, min: -180, max: 180 } });
		const screen = await callToolOk(request, 'create_map_screen', { form_id: placesFid, title: `${PLACES_FORM_TITLE} map`, latitude_element: PLACES_LAT, longitude_element: PLACES_LNG, label_element: PLACES_NAME });
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		const aid = dbQuery(`SELECT appid FROM ${dbPrefix()}_formulize_application_form_link WHERE fid = ${placesFid}`)[0][0];
		await page.goto(`/modules/formulize/admin/ui.php?page=screen&aid=${aid}&fid=${placesFid}&sid=${screen.screen_id}`);
		await waitForAdminPageReady(page);
		await page.getByRole('link', { name: 'Map Options' }).click();
		await page.locator('#map-plot-by-shapes').click();
		await expect(page.locator('#screens-shape_element option:checked')).toHaveText('Add a new Map Shape element to the form');
		await saveAdminForm(page);
		// the page comes back with the new element chosen
		await expect(page.locator('#screens-shape_element option:checked')).toHaveText(`${PLACES_FORM_TITLE}: Area`, { timeout: 60000 });
		await expect(page.locator('#map-plot-by-shapes')).toBeChecked();
		const details = await callToolOk(request, 'get_screen_details', { screen_id: screen.screen_id });
		expect(details.plot_by).toBe('shapes');
		expect(details.shape_element).toBe('mcp_map_shape_test_places_area');
		expect(dbQuery(`SELECT ele_type, ele_caption FROM ${dbPrefix()}_formulize WHERE id_form = ${placesFid} AND ele_type = 'mapShape'`)).toEqual([['mapShape', 'Area']]);
		// with the size of its area
		expect(dbQuery(`SELECT ele_handle FROM ${dbPrefix()}_formulize WHERE id_form = ${placesFid} AND ele_type = 'mapShapeArea'`)).toEqual([['mcp_map_shape_test_places_size_of_the_area']]);
	});

	test('a copy of a Map Shape element comes with a copy of its size, which measures the copy', async ({ page }) => {
		const placesFid = formsMadeByThisFile().find(formId => formId !== fid);
		const shapeHandle = 'mcp_map_shape_test_places_area';
		const originalId = elementId(shapeHandle);
		// the Map Shape element each size measures, by its id
		const measured = () => dbQuery(`SELECT ele_value FROM ${dbPrefix()}_formulize WHERE id_form = ${placesFid} AND ele_type = 'mapShapeArea'`)
			.map(row => parseInt(row[0].match(/"shape_element";(?:i:(\d+)|s:\d+:"(\d+)")/).slice(1).find(Boolean), 10))
			.sort((a, b) => a - b);
		expect(measured()).toEqual([originalId]);
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/admin/ui.php?page=form&fid=${placesFid}&tab=elements`);
		await waitForAdminPageReady(page);
		await openElementAccordion(page, shapeHandle);
		await page.locator('h3', { hasText: shapeHandle }).locator('xpath=following-sibling::*[1]').getByRole('link', { name: 'Clone' }).click();
		// the copy goes in this form, which is chosen already, and the page goes to the copy's settings
		await Promise.all([
			page.waitForURL(/page=element&ele_id=\d+/, { timeout: 60000 }),
			page.locator('.ui-dialog').getByRole('button', { name: 'Clone', exact: true }).click(),
		]);
		const copyId = parseInt(new URL(page.url()).searchParams.get('ele_id'), 10);
		expect(dbQuery(`SELECT ele_type FROM ${dbPrefix()}_formulize WHERE ele_id = ${copyId}`)).toEqual([['mapShape']]);
		expect(measured()).toEqual([originalId, copyId]);
	});

	test('a value worked out by a formula shows in a new entry as its inputs are typed, before the entry is saved', async ({ page, request }) => {
		const placesFid = formsMadeByThisFile().find(formId => formId !== fid);
		const derived = await callToolOk(request, 'create_derived_value_element', { form_id: placesFid, caption: 'Place label', properties: { code: `$value = $${PLACES_NAME} . ' (place)';` } });
		const label = derived.handle;
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/index.php?sid=${placesFormScreenId}`);
		await expect(rowOf(page, label)).toContainText(NOT_WORKED_OUT_YET);
		const name = entryArea(page).locator(`input[name="de_${placesFid}_new_${elementId(PLACES_NAME)}"]`);
		await name.click();
		await name.fill('Ostia');
		// the name counts once the box is left, as it does for a condition
		await conditionalElementReady(page, label, () => name.press('Tab'));
		await expect(rowOf(page, label)).toContainText('Ostia (place)');
		await expect(rowOf(page, label)).not.toContainText(NOT_WORKED_OUT_YET);
		// nothing was saved
		expect(dbQuery(`SELECT COUNT(*) FROM ${dbPrefix()}_formulize_mcp_map_shape_test_places`)).toEqual([['0']]);
		const preview = await callToolOk(request, 'delete_element', { element_identifier: label });
		await callToolOk(request, 'delete_element', { element_identifier: label, confirmation_token: preview.confirmation_token });
	});
});
