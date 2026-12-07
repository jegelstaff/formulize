const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { dbQuery, dbPrefix, sqlEscape, login, saveAdminForm, waitForAdminPageReady, waitForMapToSettle } from '../../utils';

// The MCP tools for map screens, create_map_screen and update_map_screen, and how get_screen_details reports a
// map screen. A map screen is read, changed and written back, so what get_screen_details reports has to be in
// the same vocabulary the tools accept, with element handles rather than the ids the screen stores.
//
// The admin interface saves a map screen through the same code as the tools (formulizeHandler::upsertMapScreen),
// so one test saves the screen's Map Options in the admin and checks that nothing the tools set has changed.
// The button label has a double quote in it, which is stored encoded, so a save that encoded what was already
// stored would change it.
//
// It runs after 040, which turns the MCP server on and makes the admin an API key through the admin interface,
// and it reads that key the way 045 does. The screen is made on the Artifacts form, which the Artifact origins
// map (015) is also on, and deleted through the admin interface at the end.

// Later tests change the screen the first one makes, so they must run in order, in the same worker.
test.describe.configure({ mode: 'serial' });

// index.php routes on the end of the path, and /mcp is the JSON-RPC endpoint
const MCP = '/mcp/index.php/mcp';
// The screens this file makes have titles starting with this, so that ones left behind by an interrupted earlier
// run can be found and removed before starting
const TITLE_PREFIX = 'MCP Map Test';
const FILTER_BUTTON_TEXT = 'Find "these"';

let apiKey = null;
let requestId = 0;
let artifactsFid = null;
let sid = null;

/**
 * Call an MCP tool as the admin user.
 * @returns {Promise<{result: object|null, error: object|null}>} The tool's decoded result, or the error it returned
 */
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

/**
 * Call an MCP tool that is expected to succeed, and return its result.
 */
async function callToolOk(request, name, args) {
	const { result, error } = await callTool(request, name, args);
	expect(error, `${name} should succeed, but returned: ${JSON.stringify(error)}`).toBeNull();
	return result;
}

/**
 * Call an MCP tool that is expected to refuse, and return the error message.
 */
async function callToolRefused(request, name, args) {
	const { error } = await callTool(request, name, args);
	expect(error, `${name} should refuse`).not.toBeNull();
	return error.message;
}

/**
 * The one screen get_screen_details reports.
 */
async function screenDetails(request) {
	return await callToolOk(request, 'get_screen_details', { screen_id: sid });
}

/**
 * The ids of the screens whose titles mark them as made by this file.
 */
function screensMadeByThisFile() {
	return dbQuery(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE title LIKE '${sqlEscape(TITLE_PREFIX)}%'`)
		.map(row => parseInt(row[0], 10));
}

/**
 * Delete the screens this file made, from the form's Screens tab, the way an administrator does.
 */
async function deleteScreens(browser) {
	const sids = screensMadeByThisFile();
	if (!sids.length) { return; }
	const page = await browser.newPage();
	try {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		for (const screenId of sids) {
			await page.goto(`/modules/formulize/admin/ui.php?page=form&fid=${artifactsFid}&tab=screens`);
			await waitForAdminPageReady(page);
			const remove = page.locator(`a.deletescreen[target="${screenId}"]`);
			await expect(remove).toBeVisible();
			page.once('dialog', dialog => dialog.accept());
			await remove.click();
			// the save reloads the page without the screen
			await expect(remove).toHaveCount(0, { timeout: 60000 });
			await waitForAdminPageReady(page);
		}
	} finally {
		await page.close();
	}
}

test.beforeAll(async ({ browser }) => {
	const origins = dbQuery(`SELECT fid FROM ${dbPrefix()}_formulize_screen WHERE screen_handle = 'artifact_origins'`);
	expect(origins.length, 'the Artifact origins map from the setup tests should exist').toBe(1);
	artifactsFid = parseInt(origins[0][0], 10);

	// A run that was interrupted before its afterAll could leave screens behind
	await deleteScreens(browser);

	// The key 040 made, masked on screen, and only available in the data-key attribute of its copy icon
	const page = await browser.newPage();
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto('/modules/formulize/admin/ui.php?page=users&view=apikeys');
	await page.locator('.admin-ui').waitFor({ state: 'visible' });
	apiKey = await page.locator('td[id=key-1] .key-copy').getAttribute('data-key');
	expect(apiKey, 'the API key 040 made should be listed').toBeTruthy();
	await page.close();
});

// afterAll rather than a trailing test(), because serial mode skips every remaining test after a failure, and
// that would leave the screen behind. afterAll runs either way.
test.afterAll(async ({ browser }) => {
	await deleteScreens(browser);
	expect(screensMadeByThisFile(), 'the screens these tests made should be gone').toEqual([]);
});

test.describe('MCP map screen tools', () => {

	test('create_map_screen makes a map, and get_screen_details reports it by handle', async ({ request }) => {
		const screen = await callToolOk(request, 'create_map_screen', {
			form_id: artifactsFid,
			title: `${TITLE_PREFIX} origins`,
			latitude_element: 'artifacts_latitude',
			longitude_element: 'artifacts_longitude',
			label_element: 'artifacts_short_name',
			description_element: 'artifacts_full_description',
			search_filters: [{ element: 'artifacts_short_name', search_type: 'search_box' }],
			filter_button_text: FILTER_BUTTON_TEXT
		});
		sid = screen.screen_id;
		expect(screen.screen_type).toBe('map');
		expect(screen.form_id).toBe(artifactsFid);
		expect(screen.latitude_element).toBe('artifacts_latitude');
		expect(screen.longitude_element).toBe('artifacts_longitude');
		expect(screen.label_element).toBe('artifacts_short_name');
		expect(screen.description_element).toBe('artifacts_full_description');
		expect(screen.search_filters).toEqual([{ element: 'artifacts_short_name', search_type: 'search_box' }]);
		expect(screen.fundamental_filters).toEqual([]);
		expect(screen.filter_button_text).toBe(FILTER_BUTTON_TEXT);
		expect(screen.view_entry_screen).toBe('default');
		expect(screen.show_view_entry_link).toBe(true);
		expect(screen.tileset).toBe('osm');
		// new map screens open entries in the drawer, and have an Add button
		expect(screen.open_entries_in).toBe('drawer');
		expect(screen.add_button_text).toBe('Add to the map');
	});

	test('the map it made shows the artifacts', async ({ page }) => {
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/index.php?sid=${sid}`);
		await waitForMapToSettle(page);
		await expect(page.locator('img.leaflet-marker-icon[title="Roman Coin"]')).toHaveCount(1);
		await expect(page.locator('.formulize-map-filter-form input[type="submit"]')).toHaveValue(FILTER_BUTTON_TEXT);
	});

	test('update_map_screen changes only what it is given', async ({ page, request }) => {
		const before = await screenDetails(request);
		await callToolOk(request, 'update_map_screen', {
			screen_id: sid,
			show_view_entry_link: false,
			fundamental_filters: [{ element: 'artifacts_short_name', operator: 'LIKE', value: 'coin', type: 'match-all' }]
		});
		const after = await screenDetails(request);
		expect(after.show_view_entry_link).toBe(false);
		expect(after.fundamental_filters.length).toBe(1);
		// everything else is as it was
		for (const key of ['title', 'handle', 'latitude_element', 'longitude_element', 'label_element', 'description_element', 'search_filters', 'filter_button_text', 'view_entry_screen', 'tileset']) {
			expect(after[key], key).toEqual(before[key]);
		}
		// and the fundamental filter is applied: only the coins are on the map
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		await page.goto(`/modules/formulize/index.php?sid=${sid}`);
		await waitForMapToSettle(page);
		await expect(page.locator('img.leaflet-marker-icon')).toHaveCount(2);
		await expect(page.locator('img.leaflet-marker-icon[title="Roman Coin"]')).toHaveCount(1);
		await callToolOk(request, 'update_map_screen', { screen_id: sid, fundamental_filters: [] });
		expect((await screenDetails(request)).fundamental_filters).toEqual([]);
	});

	test('saving Map Options in the admin keeps what the tools set', async ({ page, request }) => {
		const before = await screenDetails(request);
		await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
		const aid = dbQuery(`SELECT appid FROM ${dbPrefix()}_formulize_application_form_link WHERE fid = ${artifactsFid}`)[0][0];
		await page.goto(`/modules/formulize/admin/ui.php?page=screen&aid=${aid}&fid=${artifactsFid}&sid=${sid}`);
		await waitForAdminPageReady(page);
		await page.getByRole('link', { name: 'Map Options' }).click();
		await expect(page.locator('#screens-lat_element option:checked')).toHaveText('Artifacts: Latitude');
		await expect(page.locator('#screens-filter_button_text')).toHaveValue(FILTER_BUTTON_TEXT);
		// Only the screen's own form is offered, since the map can only use its elements
		await expect(page.locator('#screens-label_element option', { hasText: 'Surveys:' })).toHaveCount(0);
		await saveAdminForm(page);
		const after = await screenDetails(request);
		expect(after).toEqual(before);
	});

	test('where entries open, and the Add button, can be changed', async ({ request }) => {
		let screen = await callToolOk(request, 'update_map_screen', { screen_id: sid, open_entries_in: 'full_screen', add_button_text: 'Pin a place' });
		expect(screen.open_entries_in).toBe('full_screen');
		expect(screen.add_button_text).toBe('Pin a place');
		const message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, open_entries_in: 'sideways' });
		expect(message).toContain('drawer or full_screen');
		screen = await callToolOk(request, 'update_map_screen', { screen_id: sid, open_entries_in: 'drawer', add_button_text: '' });
		expect(screen.open_entries_in).toBe('drawer');
		expect(screen.add_button_text).toBe('');
	});

	test('a custom tile set needs an address, and the key is not reported', async ({ request }) => {
		let message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, tileset: 'custom' });
		expect(message).toContain('custom_tile_url');
		const screen = await callToolOk(request, 'update_map_screen', {
			screen_id: sid,
			tileset: 'custom',
			custom_tile_url: 'https://tiles.example.com/{z}/{x}/{y}.png?key={key}',
			custom_tile_key: 'not-a-real-key',
			custom_tile_attribution: 'Example tiles'
		});
		expect(screen.tileset).toBe('custom');
		expect(screen.custom_tile_url).toBe('https://tiles.example.com/{z}/{x}/{y}.png?key={key}');
		expect(screen.custom_tile_key_is_set).toBe(true);
		expect(JSON.stringify(screen)).not.toContain('not-a-real-key');
		message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, tileset: 'satellite' });
		expect(message).toContain('osm');
		await callToolOk(request, 'update_map_screen', { screen_id: sid, tileset: 'osm' });
	});

	test('elements must be on the screen\'s form, and the pins need their elements', async ({ request }) => {
		let message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, label_element: 'surveys_rating' });
		expect(message).toContain('not in this screen\'s form');
		message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, search_filters: [{ element: 'surveys_rating' }] });
		expect(message).toContain('not in this screen\'s form');
		message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, latitude_element: '' });
		expect(message).toContain('cannot be removed');
		message = await callToolRefused(request, 'create_map_screen', {
			form_id: artifactsFid,
			title: `${TITLE_PREFIX} incomplete`,
			latitude_element: 'artifacts_latitude',
			label_element: 'artifacts_short_name'
		});
		expect(message).toContain('longitude_element');
		expect((await screenDetails(request)).label_element).toBe('artifacts_short_name');
	});

	test('values of the wrong kind, and tile addresses a map cannot use, are refused with a reason', async ({ request }) => {
		let message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, label_element: ['artifacts_short_name'] });
		expect(message).toContain('could not be found');
		message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, search_filters: [{ element: ['artifacts_short_name'] }] });
		expect(message).toContain('could not be found');
		message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, search_filters: [{ element: 'artifacts_short_name', search_type: ['dropdown'] }] });
		expect(message).toContain('not a valid search_type');
		message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, search_filters: [{ element: 'artifacts_short_name', default_search_value: ['Vase'] }] });
		expect(message).toContain('must be text');
		message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, filter_button_text: ['Search'] });
		expect(message).toContain('must be text');
		for (const address of ['tiles.example.com/{z}/{x}/{y}.png', 'https://tiles.example.com/tile.png']) {
			message = await callToolRefused(request, 'update_map_screen', { screen_id: sid, tileset: 'custom', custom_tile_url: address });
			expect(message).toContain('not a tile address a map can use');
		}
		const screen = await callToolOk(request, 'update_map_screen', {
			screen_id: sid,
			tileset: 'custom',
			custom_tile_url: 'https://tiles.example.com/{z}/{x}/{-y}.png'
		});
		expect(screen.custom_tile_url).toBe('https://tiles.example.com/{z}/{x}/{-y}.png');
		await callToolOk(request, 'update_map_screen', { screen_id: sid, tileset: 'osm' });
		const after = await screenDetails(request);
		expect(after.label_element).toBe('artifacts_short_name');
		expect(after.tileset).toBe('osm');
	});

	test('a list screen\'s columns are checked the same way as a map\'s search filters', async ({ request }) => {
		// a refused update saves nothing, so the Catalogue from the setup tests is left as it was
		const catalogue = dbQuery(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE screen_handle = 'artifact_catalogue'`);
		expect(catalogue.length, 'the Catalogue list from the setup tests should exist').toBe(1);
		const catalogueSid = parseInt(catalogue[0][0], 10);
		const before = await callToolOk(request, 'get_screen_details', { screen_id: catalogueSid });
		let message = await callToolRefused(request, 'update_list_screen', { screen_id: catalogueSid, columns: [{ element: ['artifacts_short_name'] }] });
		expect(message).toContain('could not be found');
		message = await callToolRefused(request, 'update_list_screen', { screen_id: catalogueSid, columns: [{ element: 'artifacts_short_name', search_type: ['dropdown'] }] });
		expect(message).toContain('not a valid search_type');
		message = await callToolRefused(request, 'update_list_screen', { screen_id: catalogueSid, columns: [{ element: 'artifacts_short_name', default_search_value: ['Vase'] }] });
		expect(message).toContain('must be text');
		message = await callToolRefused(request, 'update_list_screen', { screen_id: catalogueSid, columns: [{ element: 'artifacts_short_name', sort_direction: ['ASC'] }] });
		expect(message).toContain('not a valid sort_direction');
		expect(await callToolOk(request, 'get_screen_details', { screen_id: catalogueSid })).toEqual(before);
	});
});
