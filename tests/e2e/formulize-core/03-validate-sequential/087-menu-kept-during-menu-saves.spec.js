const { test, expect } = require('@playwright/test');
import { login, goToMenuLink, setMenuEntryGroups } from '../../utils';
import { E2E_TEST_BASE_URL, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';

// The people in a template group's entry groups keep their menu and their forms while the template group's
// settings are saved. Saving an application's menu entries writes every item's groups again, which deletes
// the entry groups' rows for the item too, and then copies the template groups' settings to their entry groups
// (copyGroupPermissions() in class/usersGroupsPerms.php), which puts them back. The whole save is one
// transaction, so other requests see the settings before the save or after it, never the gap in between.
// Without that, a curator who loaded a page during the save got an empty menu, and the home page sent them
// to the list of all applications. That's how run 52170852317 failed in 02-validate, and run 52192563697 here,
// when only each step had a transaction of its own.
//
// The curators get the Museum menu and the Artifacts form only through the entry groups of Departments - All
// Users and Departments - Curators (01-setup/005 and 015). The admin saves the Museum menu entries with the
// groups they already have, so there's nothing to put back. This changes the Museum menu while it saves,
// so it can't run at the same time as the validate specs.

// The groups 01-setup/015 gives every Museum menu item
const museumMenuGroups = ['Webmasters', 'Departments - All Users'];
const saves = 3;

test('a curator keeps the Museum menu and the Artifacts list while the Museum menu entries are saved', async ({ browser }) => {
	const curatorContext = await browser.newContext({ baseURL: E2E_TEST_BASE_URL });
	const adminContext = await browser.newContext({ baseURL: E2E_TEST_BASE_URL });
	try {
		const curator = await curatorContext.newPage();
		await login(curator, 'curator1');
		await goToMenuLink(curator, 'Artifacts');
		await expect(curator.getByText(/Showing entries:/).first()).toBeVisible();
		const artifactsUrl = curator.url();

		const admin = await adminContext.newPage();
		await login(admin, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);

		// While the admin saves, the curator loads the home page and the Artifacts list over and over. The home
		// page sends someone with no menu items to the list of all applications.
		let saving = true;
		let loads = 0;
		const problems = [];
		const watch = (async () => {
			while (saving) {
				const home = await curatorContext.request.get('/modules/formulize/');
				if (!home.ok() || home.url().includes('application.php?id=all')) {
					problems.push(`The home page went to ${home.url()}, with status ${home.status()}`);
				}
				const list = await curatorContext.request.get(artifactsUrl);
				if (!list.ok() || !(await list.text()).includes('Showing entries')) {
					problems.push(`The Artifacts list came back without its entries, with status ${list.status()}`);
				}
				loads++;
			}
		})();
		try {
			for (let save = 1; save <= saves; save++) {
				await setMenuEntryGroups(admin, 'Museum', 'Surveys', 'groups4', museumMenuGroups);
			}
		} finally {
			saving = false;
			await watch;
		}

		expect(loads, 'the curator loaded pages while the admin saved').toBeGreaterThan(saves);
		expect(problems).toEqual([]);
	} finally {
		await curatorContext.close();
		await adminContext.close();
	}
});
