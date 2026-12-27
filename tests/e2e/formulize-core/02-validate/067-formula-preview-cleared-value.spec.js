const { test, expect } = require('@playwright/test');
import { E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD } from '../config';
import { login, dbQuery, dbPrefix, entryArea, conditionalElementReady, leavePage } from '../../utils';
import { formId } from '../01-setup/museum-forms';

// A value worked out by a formula is drawn again while an entry is open, whenever an element the formula uses changes,
// with the value the formula would give if the entry were saved as it is on the page. A field emptied on the page counts
// as empty, not as the value that's saved: the page sends it as nothing, and the formula has to take that as its value.
//
// The museum's Artifacts form has Year-Era, a derived value of Year then Era (010), on the Artifact screen with both of
// them. Unknown Shard is 500 BCE, and no other validate spec opens it, so the lock it takes here can't get in the way of
// another test. The entry is left without saving, so nothing changes. The museum's data is listed at the end of
// formulize-core/conditions-and-searches.md.

const YEAR_ERA = 'artifacts_year_era';

function storedShard() {
	return dbQuery(`SELECT artifacts_year, artifacts_year_era FROM ${dbPrefix()}_formulize_artifacts WHERE artifacts_short_name = 'Unknown Shard'`)[0];
}

test('emptying a field that a derived value uses shows the derived value without it, before the entry is saved', async ({ page }) => {
	const shardId = dbQuery(`SELECT entry_id FROM ${dbPrefix()}_formulize_artifacts WHERE artifacts_short_name = 'Unknown Shard'`)[0][0];
	const before = storedShard();
	expect(before[1]).toBe('500BCE');
	// leaving an entry with changes asks whether to leave, and a person says yes
	page.on('dialog', dialog => dialog.type() === 'beforeunload' ? dialog.accept() : dialog.dismiss());
	await login(page, E2E_TEST_ADMIN_USERNAME, E2E_TEST_ADMIN_PASSWORD);
	await page.goto(`/modules/formulize/index.php?fid=${formId('Artifacts')}&ve=${shardId}`);
	const yearEra = entryArea(page).locator(`.form-row:has(.formulize-label-${YEAR_ERA})`);
	await expect(yearEra).toContainText('500BCE');
	const year = entryArea(page).getByRole('spinbutton', { name: 'Year', exact: true });
	// the year counts once the box is left, as it does for a condition
	await conditionalElementReady(page, YEAR_ERA, async () => {
		await year.fill('');
		await year.press('Tab');
	});
	await expect(yearEra).toContainText('BCE');
	await expect(yearEra).not.toContainText('500');
	await leavePage(page);
	// nothing was saved
	expect(storedShard()).toEqual(before);
});
