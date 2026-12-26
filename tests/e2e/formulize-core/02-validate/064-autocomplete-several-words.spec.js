const { test, expect } = require('@playwright/test');
import { login, leavePage, autocompleteBox, openMainMenu, openEntry, entryArea } from '../../utils';

// Typing several words in an autocomplete finds the options with all of them. When there are none, the menu offers the
// options with some of the words, and shows them when that's clicked.
//
// curator1 is offered all four collections in the Exhibits autocomplete: Ancient History, Coins, Modern History and
// Weapons. See 060. Nothing here is saved. tests/autocomplete_search_test.php covers more cases of what's found.

test('typing several words in a linked autocomplete finds options with all of them, and offers partial matches', async ({ page }) => {
	await login(page, 'curator1');
	await openMainMenu(page);
	await page.locator('#mainmenu').getByRole('link', { name: 'Exhibits', exact: true }).click();
	await openEntry(page, page.getByRole('button', { name: 'Add Exhibit', exact: true }));
	const box = autocompleteBox(page, 'exhibits_collections');
	const suggestions = page.locator('ul.ui-autocomplete:visible li');

	// the words can be in any order
	await box.fill('history modern');
	await expect(suggestions).toHaveText(['Modern History']);

	// no collection has both words
	await box.fill('weapons coins');
	await expect(suggestions).toHaveText(['No match found - show partial matches']);
	await suggestions.getByText('show partial matches', { exact: true }).click();
	await expect(suggestions).toHaveText(['Coins', 'Weapons']);
	await expect(box).toHaveValue('weapons coins');

	// typing again goes back to needing all the words
	await box.fill('modern coins');
	await expect(suggestions).toHaveText(['No match found - show partial matches']);
	await suggestions.getByText('show partial matches', { exact: true }).click();
	await expect(suggestions).toHaveText(['Coins', 'Modern History']);
	await suggestions.getByText('Coins', { exact: true }).click();
	await expect(entryArea(page).locator('.auto_multi_label')).toHaveText(['Coins']);

	// pointing at an option doesn't choose it
	await box.fill('weapons');
	await expect(suggestions).toHaveText(['Weapons']);
	await suggestions.first().hover();
	await box.press('Tab');
	await expect(suggestions).toHaveCount(0);
	await expect(box).toHaveValue('');
	await expect(entryArea(page).locator('.auto_multi_label')).toHaveText(['Coins']);

	const agree = dialog => dialog.accept();
	page.on('dialog', agree);
	await leavePage(page, '/modules/formulize/');
	page.off('dialog', agree);
});
