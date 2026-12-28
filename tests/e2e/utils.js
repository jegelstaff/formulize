const { expect, test } = require('@playwright/test')

export const ElementType = {
	'text': 'element-text',
	'textNumber': 'element-text-number',
	'textPhone': 'element-text-phone',
	'textEmail': 'element-text-email',
	'textarea': 'element-textarea',
	'select': 'element-select',
	'selectLinked': 'element-select-linked',
	'selectUsers': 'element-select-users',
	'selectProvince': 'element-select-province',
	'radio': 'element-radio',
	'radioYN': 'element-radio-yn',
	'radioProvince': 'element-radio-province',
	'checkbox': 'element-checkbox',
	'checkboxLinked': 'element-checkbox-linked',
	'autocomplete': 'element-autocomplete',
	'autocompleteLinked': 'element-autocomplete-linked',
	'autocompleteUsers': 'element-autocomplete-users',
	'listbox': 'element-listbox',
	'listboxLinked': 'element-listbox-linked',
	'listboxUsers': 'element-listbox-users',
	'date': 'element-date',
	'time': 'element-time',
	'fileupload': 'element-fileupload',
	'slider': 'element-slider',
	'duration': 'element-duration',
	'colorpick': 'element-colorpick',
	'captionedContent': 'element-captionedcontent',
	'fullWidthContent': 'element-fullwidthcontent',
	'grid': 'element-grid',
	'derived': 'element-derived',
	'googleaddress': 'element-googleaddress',
	'googlefilepicker': 'element-googlefilepicker',
	'subformListings': 'element-subformlistings',
	'subformEditableRow': 'element-subformeditablerow',
	'subformFullForm': 'element-subformfullform',
};

// Category lookup - just define the mapping rules
const elementToContentMapping = {
	'element-text': {
		tab: 'Text Boxes',
		heading: 'Element: New element (Text Box)'
	},
	'element-text-number': {
		tab: 'Text Boxes',
		heading: 'Element: New element (Number Box)'
	},
	'element-text-phone': {
		tab: 'Text Boxes',
		heading: 'Element: New element (Phone Number)'
	},
	'element-text-email': {
		tab: 'Text Boxes',
		heading: 'Element: New element (Email Address)'
	},
	'element-textarea': {
		tab: 'Text Boxes',
		heading: 'Element: New element (Multi-line Textbox)'
	},
	'element-select': {
		tab: 'Lists',
		heading: 'Element: New element (Dropdown List)'
	},
	'element-select-linked': {
		tab: 'Lists',
		heading: 'Element: New element (Linked Dropdown List)'
	},
	'element-select-users': {
		tab: 'Lists',
		heading: 'Element: New element (Dropdown List of Users)'
	},
	'element-select-province': {
		tab: 'Lists',
		heading: 'Element: New element (Province Dropdown List)'
	},
	'element-radio': {
		tab: 'Lists',
		heading: 'Element: New element (Radio Buttons)'
	},
	'element-radio-yn': {
		tab: 'Lists',
		heading: 'Element: New element (Yes/No Radio Buttons)'
	},
	'element-radio-province': {
		tab: 'Lists',
		heading: 'Element: New element (Province Radio Buttons)'
	},
	'element-checkbox': {
		tab: 'Lists',
		heading: 'Element: New element (Checkboxes)'
	},
	'element-checkbox-linked': {
		tab: 'Lists',
		heading: 'Element: New element (Linked Checkboxes)'
	},
	'element-autocomplete': {
		tab: 'Lists',
		heading: 'Element: New element (Autocomplete List)'
	},
	'element-autocomplete-linked': {
		tab: 'Lists',
		heading: 'Element: New element (Linked Autocomplete List)'
	},
	'element-autocomplete-users': {
		tab: 'Lists',
		heading: 'Element: New element (Autocomplete List of Users)'
	},
	'element-listbox': {
		tab: 'Lists',
		heading: 'Element: New element (Listbox)'
	},
	'element-listbox-linked': {
		tab: 'Lists',
		heading: 'Element: New element (Linked Listbox)'
	},
	'element-listbox-users': {
		tab: 'Lists',
		heading: 'Element: New element (Listbox of Users)'
	},
	'element-date': {
		tab: 'Selectors',
		heading: 'Element: New element (Date Selector)'
	},
	'element-time': {
		tab: 'Selectors',
		heading: 'Element: New element (Time Selector)'
	},
	'element-fileupload': {
		tab: 'Selectors',
		heading: 'Element: New element (File Upload Box)'
	},
	'element-slider': {
		tab: 'Selectors',
		heading: 'Element: New element (Range Slider)'
	},
	'element-duration': {
		tab: 'Selectors',
		heading: 'Element: New element (Duration)'
	},
	'element-colorpick': {
		tab: 'Selectors',
		heading: 'Element: New element (Color Picker)'
	},
	'element-captionedcontent': {
		tab: 'Layout',
		heading: 'Element: New element (Captioned Content)'
	},
	'element-fullwidthcontent': {
		tab: 'Layout',
		heading: 'Element: New element (Full Width Content)'
	},
	'element-grid': {
		tab: 'Layout',
		heading: 'Element: New element (Table of elements)'
	},
	'element-derived': {
		tab: 'Misc',
		heading: 'Element: New element (Value derived from other elements)'
	},
	'element-googleaddress': {
		tab: 'Misc',
		heading: 'Element: New element (Google Address)'
	},
	'element-googlefilepicker': {
		tab: 'Misc',
		heading: 'Element: New element (Google File Picker)'
	},
	'element-subformlistings': {
		tab: 'Embed a form',
		heading: 'Element: New element (Embeded Form (list view))'
	},
	'element-subformeditablerow': {
		tab: 'Embed a form',
		heading: 'Element: New element (Embeded Form (editable rows))'
	},
	'element-subformfullform': {
		tab: 'Embed a form',
		heading: 'Element: New element (Embeded Form (full entries))'
	},
};

/**
 * Wait for the Formulize form token to be valid before moving on. For a form in the drawer, use waitForDrawerFormToken().
 * @param {*} page Playwright page object
 */
export async function waitForFormulizeFormToken(page) {
	await page.waitForFunction(() => document.querySelector('#formulize_mainform input[name="XOOPS_TOKEN_REQUEST"]').value.length > 0)
}

/**
 * Wait for the token of the form in the drawer, before something that sends the form. It's filled in a moment after the
 * first thing done in the form, and again after each save, since the drawer draws the form again. A person can't click
 * Save that fast. See the token script in modules/formulize/include/formdisplay-elementsonly.php.
 * @param {import('@playwright/test').Page} page
 */
export async function waitForDrawerFormToken(page) {
	const form = entryDrawer(page).locator('form#formulize_drawer');
	const token = form.locator('input[name="XOOPS_TOKEN_REQUEST"]');
	if (await token.count() === 0 || (await token.inputValue()).length > 0) {
		return;
	}
	// in case nothing in the form has been touched yet, go into it the way a person tabbing to the first box does
	const first = form.locator('input:not([type="hidden"]):visible, textarea:visible, select:visible').first();
	if (await first.count() === 0) {
		// Nothing to change, such as an entry the user may add but not edit, drawn again after its first save. There's
		// nothing to save either, so the save needs no token, as on a form screen that hasn't been touched.
		return;
	}
	await first.focus();
	await page.waitForFunction(() => {
		const input = document.querySelector('#formulize_drawer input[name="XOOPS_TOKEN_REQUEST"]');
		return !input || input.value.length > 0;
	});
}

/**
 * Login function
 *
 * @param {*} page
 * @param {*} username
 * @param {*} password
 */
export async function login(page, username, password = '12345') {
	username = username || 'admin';
	password = username == 'admin' ? 'password' : password;
	// Go to login page
	await page.goto('/user.php');
	await page.locator('input[name="uname"]').click();
	await page.locator('input[name="uname"]').fill(username);
	await page.locator('input[name="uname"]').press('Tab');
	await page.locator('input[name="pass"]').fill(password);
	await Promise.all([
    page.waitForURL(/\/modules\/formulize\/.*/),
    page.locator('input[name="pass"]').press('Enter')
  ]);
}

// Why a test of the site's service worker skips in a run that blocks service workers, as the WebKit run does (see
// playwright.config.js). Skip with test.skip(serviceWorkers === 'block', NO_SERVICE_WORKERS), serviceWorkers being the test's
// own option.
export const NO_SERVICE_WORKERS = 'Service workers are blocked in this browser, so the worker is tested in Chromium and Firefox (see docs/ci.md)';

/**
 * A day passing, as far as the site's service worker goes. sw.php may be kept for a day, so a browser only
 * finds a new worker, such as one with a new theme or one that removes itself, once its copy is a day old.
 * Clearing the browser's cache is that copy running out. The next page opened has the browser check again.
 * Chromium only.
 * @param {import('@playwright/test').Page} page
 */
export async function aDayPassesForTheWorker(page) {
	// Only Chromium lets a test clear the browser's cache, so in another browser the rest of the test can't be done
	test.skip(page.context().browser()?.browserType().name() !== 'chromium',
		"A day passing for the service worker is the browser's cache being cleared, which only Chromium lets a test do");
	const cdp = await page.context().newCDPSession(page);
	await cdp.send('Network.clearBrowserCache');
	await cdp.detach();
}

/**
 * Click one of the drawer's form buttons, by its words, when it should work, and wait for what it does. Save writes the
 * entry and draws it again. Save and Close, Save and Finish and the like write it and close the drawer, and the list
 * behind it reloads when anything was saved. Close leaves without saving. Save needs something in the form to have been
 * changed first. A save that should be refused before it's sent doesn't come back, so click the button for that.
 * @param {import('@playwright/test').Page} page
 * @param {string} buttonText
 * @param {number} timeout - Maximum time to wait for the save to come back (default 120000ms)
 */
export async function saveDrawerForm(page, buttonText = 'Save', timeout = 120000) {
	const drawer = entryDrawer(page);
	await drawerEntryReady(page, timeout);
	await waitForDrawerFormToken(page);
	const button = drawer.locator('.formulize-drawer__foot').getByRole('button', { name: buttonText, exact: true });
	await expect(button).toBeVisible();
	if (await button.getAttribute('name') === 'save') {
		// Save stays on the entry: the drawer sends the form, and draws what comes back. With nothing changed, it says so
		// and sends nothing.
		const sent = page.waitForResponse(response => response.url().includes('/include/formdisplay-elementsonly.php'), { timeout });
		const unchanged = drawer.locator('.formulize-drawer__notice', { hasText: /\S/ }).waitFor({ timeout });
		sent.catch(() => {});
		unchanged.catch(() => {});
		await button.click();
		// A Save that sends nothing hasn't saved what the test filled in, so the test mustn't carry on as if it had
		if (await Promise.race([sent.then(() => 'sent'), unchanged.then(() => 'unchanged')]) === 'unchanged') {
			throw new Error(`The drawer sent nothing when ${buttonText} was clicked, and said: ${await drawer.locator('.formulize-drawer__notice').textContent()}`);
		}
		await expect(drawer).not.toHaveClass(/formulize-drawer--busy/, { timeout });
		await expect(drawer.locator('form#formulize_drawer')).toBeAttached({ timeout });
	} else {
		// The drawer closes when the entry is saved. When the save is refused, it stays open and says why.
		await button.click();
		const notice = drawer.locator('.formulize-drawer__notice', { hasText: /\S/ });
		const closed = drawer.waitFor({ state: 'hidden', timeout }).then(() => 'closed');
		const refused = notice.waitFor({ timeout }).then(() => 'notice', () => 'closed');
		closed.catch(() => {});
		if (await Promise.race([closed, refused]) === 'notice' && await drawer.isVisible()) {
			throw new Error(`The drawer didn't save the entry when ${buttonText} was clicked, and said: ${await notice.textContent()}`);
		}
		await expect(drawer).toBeHidden({ timeout });
		await listReloadedAfterDrawer(page, timeout);
	}
	await expect(page.getByText('Your changes were not saved.')).not.toBeVisible({ timeout: 10000 });
}

/**
 * Formulize Saving validation
 * @param {string} buttonText - The text of the button to click to trigger the save (default 'Save')
 * @param {number} timeout - Maximum time to wait for the saving process to complete (default 120000ms)
 */
export async function saveFormulizeForm(page, buttonText = 'Save', timeout = 120000) {
	// An entry opened from a list that opens its entries in the drawer is saved there
	if (await drawerIsOpen(page)) {
		await saveDrawerForm(page, buttonText, timeout);
		return;
	}
	// Wait for the formulize page token
  await page.locator('div#formulizeform').click();
	await waitForFormulizeFormToken(page);
	// Save sends the whole page, and the entry comes back on a new one, so the new page loading says the save went out.
	// The saving message is shown just before the page goes, and WebKit can leave before a check sees it.
	await Promise.all([
		page.waitForEvent('load', { timeout }),
		page.getByRole('button', { name: buttonText, exact: true }).click(),
	]);
	// Ensure the save was not refused
	await expect(page.getByText('Your changes were not saved.')).not.toBeVisible({ timeout: 10000 });
}

/**
 * Wait for Working message to disappear and page to be loaded
 */
export async function waitForWorkingMessage(page) {
	// Note the working message appearing (display:block). Fire-and-forget — NOT awaited,
	// so it doesn't shift the timing of the wait below — but caught so that when the
	// message never appears (e.g. a plain navigation that doesn't run showLoading(); only
	// in-page list actions like search/sort/page/view do) the promise can't reject
	// unhandled with "Test ended" (the original latent bug). Only call this AFTER a list
	// action; for a plain navigation, wait for the "Showing entries" footer instead.
	page.waitForFunction(() => {
		const element = document.getElementById('workingmessage');
		return element && window.getComputedStyle(element).display === 'block';
	}, { timeout: 10000 }).catch(() => {});
	// Wait for it to disappear. A list action submits a full form (a page navigation), so
	// this wait can be torn down mid-navigation ("Target closed") under load — tolerate
	// that and fall back to networkidle so we still wait for the reloaded list to settle.
	await page.waitForFunction(() => {
		const element = document.getElementById('workingmessage');
		return !element || window.getComputedStyle(element).display === 'none';
	}, { timeout: 120000 }).catch(() => {});
	await page.waitForLoadState('networkidle').catch(() => {});
	// Ensure the save was not refused
	await expect(page.getByText('Your changes were not saved.')).not.toBeVisible({ timeout: 10000 });
}

/**
 * Open every form's section in the "Change columns" popup, as a person would by clicking each one's
 * heading. The popup shows the columns of each form in a box that opens and closes, and only those
 * with a column already chosen start open (see generateTidyElementList in
 * modules/formulize/include/functions.php). The checkboxes in a closed one can't be clicked.
 *
 * A section's checkboxes are then found by the form's name: popup.getByRole('group', { name: 'Exhibits', exact: true }).
 *
 * Callers usually hand over the popup as soon as it opens, before its sections have loaded, so this
 * waits for the last one to appear. Counting the closed sections any sooner finds none.
 *
 * @param {import('@playwright/test').Page} popup The "Change columns" popup page
 */
export async function openAllColumnSections(popup) {
	await popup.waitForLoadState();
	await popup.locator('details > summary').last().waitFor();
	const closed = popup.locator('details:not([open]) > summary');
	while (await closed.count() > 0) {
		await closed.first().click();
	}
}

/**
 * Submit the "Change columns" popup, applying the boxes ticked in it.
 *
 * The popup's own button hands the column list to the opener and then calls window.self.close()
 * (see updateCols() in modules/formulize/include/changecols.php), so the page being clicked
 * destroys itself as a direct result of the click. Playwright's click is a protocol command that
 * needs a response from the page, and the window can die before that response returns — more
 * often when the machine is busy, which under `--workers=4 --fully-parallel` it is. When that
 * race is lost, click() rejects with "Target page, context or browser has been closed" even
 * though the click landed (the close IS the proof it landed). noWaitAfter narrows the window
 * but cannot eliminate it, so: swallow that rejection whenever the popup did close, and only
 * rethrow if the popup stayed open (a genuine click failure).
 *
 * Before it closes, the popup submits the list behind it, which reloads with the new columns. So
 * this then waits for that page to load. Until it has, the page is the old list, and a check of it
 * can pass or act on what's about to go, as showListSearches() once did on Lyris, finding the old
 * list's search row and not opening the new one's.
 *
 * @param {import('@playwright/test').Page} popup The "Change columns" popup page
 */
export async function applyColumnChanges(popup) {
	const list = await popup.opener();
	const reloaded = list ? list.waitForEvent('load') : Promise.resolve();
	reloaded.catch(() => {}); // awaited below, after the popup has closed
	const closed = popup.waitForEvent('close');
	closed.catch(() => {}); // never let this reject unhandled if we rethrow below
	try {
		await popup.getByRole('button', { name: 'Change columns' }).click({ noWaitAfter: true });
	} catch (error) {
		if (!popup.isClosed()) throw error;
	}
	await closed; // popup closing is the signal that the column change was submitted
	await reloaded;
}

/**
 * Save changes on admin pages - handles both regular and popup saves
 * @param {*} page
 * @param {string|object} type 'regular' or 'popup', or a locator for a button or link that starts the page's save
 * itself, and waits for it the same way
 * @param {*} timeout
 */
export async function saveAdminForm(page, type = 'regular', timeout = 120000) {

	let opacityTarget = 'div.admin-ui';

	// type can be 'regular' or 'popup', or the button or link to click for a regular save, for the ones that start the
	// page's save themselves, such as "Add a custom button" on a list screen's Custom buttons tab
	const startSave = typeof type == 'string' ? page.getByRole('button', { name: 'Save your changes' }) : type;
	if(type != 'popup') {
		// The page fades in over 250ms once it has loaded, and that fade is below full opacity too, so a save clicked during it would
		// look as if it had started, and finished when the fade did. The save's own fade waits behind it, and so does the save itself
		// when the code is checked first.
		await waitForJQueryAnimations(page);
		// First wait for the save to be in progress: the opacity drops, or the first tab's save comes back, which it does with the page
		// still faded. A quick save can be over, and the page reloaded, between two checks of the opacity, so either will do.
		const answered = page.waitForResponse(response => response.request().method() === 'POST' && response.url().includes('/admin/save.php'), { timeout });
		answered.catch(() => {}); // a click that fails leaves it waiting
		await startSave.click();
		await Promise.any([answered, page.waitForFunction(
			(selector) => {
				const element = document.querySelector(selector);
				if (!element) return false;
				const opacity = parseFloat(window.getComputedStyle(element).opacity);
				return opacity < 1.0; // Wait for it to become less than full opacity
			},
			opacityTarget, // Pass the selector as an argument
			{ timeout }
		)]);
	} else {
		// The page settings popup fades to 0.25 while it saves, and back when the save has come back. Custom code on the page is
		// checked before the fade starts, and a quick save can be over between two checks of the opacity, so wait for the save
		// itself, then for the popup to be back.
		opacityTarget = '#dialog-page-settings';
		const saved = page.waitForResponse(response => response.url().includes('save.php?popupsave=1'), { timeout });
		await page.getByLabel('Edit Page Settings').getByRole('button', { name: 'Save your changes' }).click();
		await saved;
	}

	// wait for the admin UI, or the popup, to become fully opaque again
	await page.waitForFunction(
		(selector) => {
			const element = document.querySelector(selector);
			if (!element) return false;
			const opacity = parseFloat(window.getComputedStyle(element).opacity);
			return opacity >= 1.0;
		},
		opacityTarget, // Pass the selector as an argument
  	{ timeout }
	);
	// The opacity is what says the save is finished. The page stays faded until the code check and every
	// tab's POST to save.php have come back (see runSaveEvent() in ui.html), and if the save asked for a
	// reload it stays faded until that reload replaces the page.
	// This wait adds nothing when the save stays on the same page: networkidle fires once per page, and this
	// page has already had it. It counts after a reload, when it lets the new page finish loading. The
	// .catch() is for a page that never goes quiet, which shouldn't stop the test.
	await page.waitForLoadState('networkidle', { timeout: 30000 }).catch(() => {});
}

/**
 * Open an accordion, with different options for different types of accordions
 * @param {object} page - Playwright page object
 * @param {string} accordionType - The type of accordion, element and menu supported at present
 * @param {string} accordionHeaderText - Text in the header of the accordion we're going to open
 * @param {number} timeout - Maximum time to wait for animation completion (default 2000ms)
 */
 async function openAccordion(page, accordionType, accordionHeaderText, timeout = 2000) {
	await expect(page.getByRole('link', { name: accordionHeaderText })).toBeVisible();

	if(accordionType !== 'element' && accordionType !== 'menu') {
		throw new Error('Unsupported accordion type: ' + accordionType);
	}

	// When the page loads, the first drawer slides open. The accordion ignores a click on another heading until it's done, and
	// a drawer that is part way open already has one visible Delete link, so the checks below can't tell it from one that's done.
	await waitForJQueryAnimations(page);

	let linkClass = 'delete'+accordionType+'link';

	// The page may load with the first accordion already open (e.g., after a delete+reload
	// the first remaining element's accordion opens automatically). If the target is already
	// open, there's nothing to click.
	const isTargetAlreadyOpen = () => page.evaluate(({ text, linkClass }) => {
		const norm = str => str.replace(/\s+/g, '');
		const headers = Array.from(document.querySelectorAll('h3'));
		const h = headers.find(h => norm(h.textContent).includes(norm(text)));
		if (!h) return false;
		const panel = h.nextElementSibling;
		const link = panel ? panel.querySelector('a.' + linkClass) : null;
		return !!(link && link.offsetParent !== null);
	}, { text: accordionHeaderText, linkClass });

	if (await isTargetAlreadyOpen()) return;

	// Wait for any open accordion to reach a stable state before clicking.
	// Accept 0 (all closed) or 1 (one accordion fully open, animation done). If another
	// accordion is open, jQuery UI will close it and open the target when we click.
	await page.waitForFunction(() => {
		const deleteLinks = Array.from(document.querySelectorAll('a'))
			.filter(a => a.textContent.includes('Delete') && a.offsetParent !== null);
		return deleteLinks.length === 0 || deleteLinks.length === 1;
	}, null, { timeout });

	// Re-check in case the target opened while we were waiting
	if (await isTargetAlreadyOpen()) return;

	// click what we want to open
	await page.getByRole('link', { name: accordionHeaderText }).click();

	// debugging... show browser console messages
	page.on('console', msg => console.log('Browser log:', msg.text()));

	// Wait for the accordion animation to complete
	await page.waitForFunction(({text, linkClass}) => {

		// Normalize whitespace function
		const normalizeText = (str) => str.replace(/\s+/g, '');
		const normalizedSearchText = normalizeText(text);

		// Find the h3 with this text
		const headers = Array.from(document.querySelectorAll('h3'));
		const targetHeader = headers.find(h => normalizeText(h.textContent).includes(normalizedSearchText));

		if (!targetHeader) return false;

		// Get the content div (next sibling of h3)
		const contentPanel = targetHeader.nextElementSibling;
		if (!contentPanel) return false;

		// Check if the delete link exists and is visible within this content panel
		const deleteLink = contentPanel.querySelector('a.'+linkClass);
		const deleteVisible = deleteLink && deleteLink.offsetParent !== null;

		// Check there's only one Delete link visible on the page
		const deleteLinks = Array.from(document.querySelectorAll('a'))
			.filter(a => a.textContent.includes('Delete') && a.offsetParent !== null);

		return deleteVisible && deleteLinks.length === 1;
	}, { text: accordionHeaderText, linkClass: linkClass }, { timeout });
	await waitForJQueryAnimations(page);
}

/**
 * Clicks an element accordion item and waits for the jQuery UI accordion animation to complete
 * @param {object} page - Playwright page object
 * @param {string} accordionHeaderText - Text in the header of the accordion we're going to open
 * @param {number} timeout - Maximum time to wait for animation completion (default 2000ms)
 */
/**
 * Set the contents of a CodeMirror-backed code box (any .code-textarea), replacing whatever is in it.
 *
 * Every code box in the admin UI is one of these: templates/admin/ui.html runs CodeMirror.fromTextArea()
 * over each .code-textarea on load, which leaves the real textarea display:none behind an editor widget.
 * Filling that textarea directly therefore waits forever on an element that will never become visible.
 * What CodeMirror does expose is its own input box, inside the wrapper it inserts directly after the
 * textarea it took over - which is what the selector below walks to.
 *
 * The select-all is not optional. CodeMirror applies input by replacing the current SELECTION, so filling
 * a box that already holds something lands the new text ALONGSIDE the old rather than replacing it. On an
 * empty box selecting all is a harmless no-op, so this is right in both cases and there is no second
 * variant to pick between. Pressing on the box also focuses it, so no click is needed first.
 *
 * The wait at the end is doing real work. This CodeMirror (2.34) reads its input box on a timer rather
 * than on the event, and only when it notices does its onChange call save() to copy the text into the
 * textarea that actually gets posted. Returning earlier leaves the caller racing that - a save that lands
 * first posts the OLD content, silently and without failing anything.
 *
 * @param {object} page Playwright page
 * @param {string} boxSelector CSS selecting the box's own (hidden) textarea - the name attribute is the
 *   stable way to say which box, and is the only way to be specific on the pages that have several
 *   (the form procedures tab has four). E.g. 'textarea[name="forms-on_before_save"]'.
 * @param {string} value The text to put in the box
 */
export async function setCodeMirrorValue(page, boxSelector, value) {
	const underlying = page.locator(boxSelector);
	const editor = page.locator(`${boxSelector} + .CodeMirror`);
	// No editor is a genuine failure, not something to work around by filling the raw textarea - but say so
	// here, otherwise it surfaces as a timeout on the input box INSIDE an editor that was never created.
	// ui.html makes one for every .code-textarea on load; a few are made later by their own page's script
	// (the multipage page-settings popup builds its one when it opens), so the panel may need opening first.
	await expect(editor, `no CodeMirror editor next to ${boxSelector}`).toBeVisible({ timeout: 15000 });
	const input = editor.getByRole('textbox');
	await input.press('ControlOrMeta+a'); // focuses the box, and selects what is in it so the fill replaces it
	await input.fill(value);
	await expect(underlying).toHaveValue(value, { timeout: 15000 });
}

export async function openElementAccordion(page, accordionHeaderText, timeout = 2000) {
	await openAccordion(page, 'element', accordionHeaderText, timeout);
}

/**
 * Clicks a menu accordion item and waits for the jQuery UI accordion animation to complete
 * @param {object} page - Playwright page object
 * @param {string} accordionHeaderText - Text in the header of the accordion we're going to open
 * @param {number} timeout - Maximum time to wait for animation completion (default 2000ms)
 */
export async function openMenuAccordion(page, accordionHeaderText, timeout = 2000) {
	await openAccordion(page, 'menu', accordionHeaderText, timeout);
}


export async function waitForAdminPageReady(page) {
  // Let the network go idle first. Firefox now and then never reports it, about once in 800 pages, with the page
  // loaded and every request answered. So that doesn't fail the test: the checks below are what say the page is ready.
  await page.waitForLoadState('load');
  await page.waitForLoadState('networkidle', { timeout: 10000 }).catch(() => {});

  // Wait for jQuery and jQuery UI to be fully loaded and ready
  return page.waitForFunction(() => {
    // Check if jQuery is loaded
    if (!window.$ || !window.jQuery) return false;

    // Check if document is ready
    if (document.readyState !== 'complete') return false;

    // Check if jQuery has no pending AJAX requests
    if ($.active && $.active > 0) return false;

    // Check if jQuery UI is loaded (if you use it)
    if (window.$ && !$.ui) return false;

    // Check if all jQuery UI widgets have been initialized
    // Look for common indicators that widgets are ready
    const hasLoadingElements = $('.ui-loading, .loading, [data-loading="true"]').length > 0;
    if (hasLoadingElements) return false;

    // Ensure jQuery's ready event has fired
    return $.isReady === true;
  });
}

/**
 * Wait until no jQuery animation is running on the page. Use it after a click that starts a slide or a
 * show (an accordion section opening, a panel growing), before clicking something that the animation moves.
 * Playwright's own stability check looks at one element over a couple of frames, and can pass part way
 * through a slow animation on a busy CI runner.
 * jQuery adds an element to its animation timers as soon as the animation is called, so a wait made right
 * after the click that starts it can't return before it begins.
 * An animation that starts when the page loads, like the first drawer of an accordion sliding open, only
 * begins in a ready handler, so this also waits for jQuery's ready event. Before that there is nothing
 * animating yet, and the wait would pass at once.
 * @param {Page} page - Playwright page object
 */
export async function waitForJQueryAnimations(page) {
	await page.waitForFunction(() => window.jQuery && jQuery.isReady && jQuery(':animated').length === 0);
}

/**
 * Open an application's section on the admin home page. The section slides open, and the forms in it move down
 * while it does, so a click on one of them mid-slide can land between boxes and open nothing. This waits for
 * the slide to finish. Clicking an application that's already open closes it.
 * @param {Page} page - Playwright page object
 * @param {string} appName - The application's name, as it shows after "Application: "
 */
export async function openApplicationAccordion(page, appName) {
	await page.getByRole('link', { name: 'Application: ' + appName }).click();
	await waitForJQueryAnimations(page);
}

/**
 * Open a form's details on the admin home page, the way a person does, by clicking its name, and return them, ready to
 * click something in them. Settings, Permissions, Procedures, Clone and Delete are only in a form's details. The form's
 * application has to be open already, see openApplicationAccordion().
 *
 * The form is found by the name in its own box, because its name also shows, hidden, in other forms' Connections lists.
 * The box is marked selected-form as its details open, so the class shows whether the click was handled. In CI a click
 * has gone unhandled, and the details never opened, so it clicks again, but only while the box isn't selected, because
 * a click on a selected box closes its details. Then it waits for the details to finish growing open.
 * @param {Page} page - Playwright page object
 * @param {string|number} form - The form's title, or its id
 * @returns {Promise<Locator>} The form's details
 */
export async function openFormDetails(page, form) {
	const formBox = /^\d+$/.test(String(form))
		? page.locator(`div.form-listing-box[formid="${form}"]`)
		: page.locator('div.form-listing-box').filter({
			has: page.locator('.form-name-text').filter({ hasText: new RegExp(`^${String(form).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`) })
		});
	await expect(formBox).toBeVisible();
	await expect(async () => {
		if (!(await formBox.evaluate(box => box.classList.contains('selected-form')))) {
			await formBox.locator('.form-name-text').click();
		}
		await expect(formBox).toHaveClass(/\bselected-form\b/, { timeout: 2000 });
	}).toPass({ timeout: 20000 });
	await waitForJQueryAnimations(page);
	return formBox.locator('.form-listing-details');
}

/**
 * Go from the admin home page to one of a form's tabs, through the link for it in the form's details, such as
 * Permissions or Procedures, and wait for that page to be ready. See openFormDetails().
 * @param {Page} page - Playwright page object
 * @param {string|number} form - The form's title, or its id
 * @param {string} linkName - The link's words, such as 'Permissions'
 */
export async function goToFormTabFromDetails(page, form, linkName) {
	const details = await openFormDetails(page, form);
	await Promise.all([
		page.waitForURL(/[?&]page=form&/),
		details.getByRole('link', { name: linkName, exact: true }).click(),
	]);
	await waitForAdminPageReady(page);
}

/**
 * Open the settings popup of a page of a multi-page screen, from the Pages tab. The page's drawer has to be closed, because
 * clicking an open drawer closes it. A drawer that's closing and one that's opening are both on the page for a moment, so
 * "Edit this page" on its own can match two links. This uses the one in the page's own drawer, so a click that the accordion
 * ignored because it was still moving can't end up editing a different page.
 * @param {import('@playwright/test').Page} page
 * @param {string} title - The title of the page, as it shows on its drawer
 */
export async function editScreenPage(page, title) {
	const drawer = page.locator('[id^="drawer-"]').filter({ has: page.getByRole('link', { name: title, exact: true }) });
	// the first drawer slides open when the page loads, and the accordion ignores a click on another heading until it's done
	await waitForJQueryAnimations(page);
	await drawer.getByRole('link', { name: title, exact: true }).click();
	await waitForJQueryAnimations(page);
	await drawer.getByRole('link', { name: 'Edit this page' }).click();
}

/**
 * Show some groups' permissions on a form's Permissions tab. "Show permissions for these groups" saves the page, which then
 * reloads with those groups' panels, so this waits for the reload, and for each group's panel to be there. The button only
 * works once the script at the end of the page has run, so this waits for the page to be ready first.
 * @param {import('@playwright/test').Page} page
 * @param {string[]} groups - The names of the groups, as the list shows them
 */
export async function showPermissionsFor(page, groups) {
	await waitForAdminPageReady(page);
	await page.locator('#groups').selectOption(groups.map(label => ({ label })));
	await Promise.all([
		page.waitForEvent('load', { timeout: 60000 }),
		page.getByRole('button', { name: 'Show permissions for these' }).click(),
	]);
	await waitForAdminPageReady(page);
	for (const group of groups) {
		await expect(page.getByRole('group', { name: group }).locator('legend')).toBeVisible();
	}
}

/**
 * The tables with a row for each group, and the columns with a group's id, as $modversion['formulize_group_rows'] in
 * xoops_version.php declares them. Keep the two the same.
 */
export const GROUP_ROW_TABLES = {
	groups_users_link: ['groupid'],
	group_permission: ['gperm_groupid'],
	formulize_entry_owner_groups: ['groupid'],
	formulize_groupscope_settings: ['groupid', 'view_groupid'],
	formulize_group_filters: ['groupid'],
	formulize_menu_permissions: ['group_id'],
	formulize_notification_conditions: ['not_cons_groupid'],
	formulize_activity_list_groups: ['groupid'],
};

/**
 * How many rows each table with a row for each group has for a group, such as after it's deleted
 * @param {number} groupId
 * @returns {Object} table => count
 */
export function groupRowCounts(groupId) {
	return Object.fromEntries(Object.entries(GROUP_ROW_TABLES).map(([table, columns]) => [table,
		parseInt(dbQuery(`SELECT COUNT(*) FROM ${dbPrefix()}_${table} WHERE ${columns.map(column => `${column} = ${parseInt(groupId, 10)}`).join(' OR ')}`)[0][0], 10)]));
}

/**
 * Copy one group's permissions to others, on the Permissions page of the admin UI's Users tab, the way a webmaster does.
 * @param {import('@playwright/test').Page} page
 * @param {string} from - The name of the group to copy from
 * @param {string[]} to - The names of the groups to copy to
 */
export async function copyPermissions(page, from, to) {
	await page.goto('/modules/formulize/admin/ui.php?page=users&view=permissions');
	await page.getByRole('combobox').selectOption({ label: from });
	for (const name of to) {
		await page.getByRole('checkbox', { name, exact: true }).check();
	}
	page.once('dialog', dialog => dialog.accept());
	await Promise.all([page.waitForEvent('load'), page.getByRole('button', { name: 'Copy' }).click()]);
	await expect(page.getByRole('heading', { name: 'Copy Group Permissions' })).toBeVisible();
	await expect(page.getByText('Error: could not')).toHaveCount(0);
}

/**
 * Show one user's permissions on a form's Permissions tab. "Show permissions for the user" saves the page first, and
 * the reload only comes once the save is done, so until then the page being left is still there, with the panels of
 * whatever groups it showed. This waits for the reload, and for the user's panel.
 * @param {import('@playwright/test').Page} page
 * @param {string} name - The user's name, as the autocomplete and the panel show it
 * @param {string} searchText - What to type in the autocomplete to find them
 * @returns {Promise<import('@playwright/test').Locator>} The user's panel
 */
export async function showPermissionsForUser(page, name, searchText) {
	await waitForAdminPageReady(page);
	await selectAutocompleteOption(page, page.locator('#submitted_user_user'), name, { searchText });
	// The autocomplete's dropdown and the fixed #admin_toolbar can both be over the button, so wait for the dropdown
	// to close, then force past the toolbar
	await expect(page.locator('ul.ui-autocomplete:visible')).toHaveCount(0);
	await Promise.all([
		page.waitForEvent('load', { timeout: 60000 }),
		page.getByRole('button', { name: 'Show permissions for the user' }).click({ force: true }),
	]);
	await waitForAdminPageReady(page);
	const panel = page.locator('#user_perms_accordion_box');
	await expect(panel.locator('legend')).toHaveText(`User Permissions for ${name}`);
	return panel;
}

/**
 * Waits for a conditional element to appear or be updated after a trigger action
 * Does not work for conditional elements that disappear on a trigger action - will need a different function for that
 * @param {Page} page - Playwright page object
 * @param {string} handle - The element handle of the conditional element, not of the element the action changes
 * @param {Function} triggerAction - An async function that triggers the conditional behavior
 */
export async function conditionalElementReady(page, handle, triggerAction) {

	// The child element has a reliable class
	const childSelector = `.formulize-label-${handle}`;

	// Check if child exists
	const childCount = await page.locator(childSelector).count();

	let initialHTML = '';

	if (childCount > 0) {
		// Get the parent of that child
		const parent = page.locator(childSelector).locator('..');
		initialHTML = await parent.innerHTML();
	}

	await triggerAction();

	// Wait for the parent's content to change
	await page.waitForFunction(
		({ handle, initialHTML }) => {
			// Check if child exists
			if(initialHTML == '') {
				return document.querySelector(`.formulize-label-${handle}`) !== null;
			} else {
				const child = document.querySelector(`.formulize-label-${handle}`);
				const parent = child ? child.parentElement : null;
				return parent && parent.innerHTML !== initialHTML;
			}
		},
		{ handle, initialHTML }
	);

	// Wait for the child to fade in
	await expect(page.locator(childSelector)).toHaveCSS('opacity', '1');

	await conditionalChecksFinished(page);
}

/**
 * Wait for conditionalCheckInProgress to be stable at 0, because we might have cascading deferred conditional checks :(
 * conditionalElementReady() does this. Use it directly, after the check has come back, for an action that might leave the
 * conditional element exactly as it was, which conditionalElementReady() can't wait for.
 * @param {Page} page - Playwright page object
 */
export async function conditionalChecksFinished(page) {
	// a page stays open across checks, so the timer from the last check doesn't count for this one
	await page.evaluate(() => { window._stableCheckStart = null; });
	await page.waitForFunction(() => {
		// Store the stable check start time on window object
		if (!window._stableCheckStart) {
			window._stableCheckStart = null;
		}

		const isReady = typeof window.conditionalCheckInProgress === 'undefined' ||
		                window.conditionalCheckInProgress === 0;

		if (isReady) {
			// Start/continue the stability timer
			if (!window._stableCheckStart) {
				window._stableCheckStart = Date.now();
			}
			// Check if it's been stable for a second
			return Date.now() - window._stableCheckStart > 1000;
		} else {
			// Reset the timer if it goes back to busy
			window._stableCheckStart = null;
			return false;
		}
	}, {}, { timeout: 30000 });

	// Clean up the marker
	await page.evaluate(() => delete window._stableCheckStart);

	// An element the check shows or hides fades for a second, starting when the check comes back, so the wait above can end with
	// one still on its way. One that's hidden is only emptied when its fade ends.
	await waitForJQueryAnimations(page);
}

/**
 *
 * @param {*} page
 * @param {ElementTypeMapping[keyof ElementTypeMapping]} type
 */
export async function addElementForm(page, type) {
	const { tab, heading } = elementToContentMapping[type]
	await page.getByRole('link', { name: 'Add an element' }).first().click();
 	await page.getByRole('link', { name: tab, exact: true }).click(); // exact, because the form has an Activity Lists tab too
	await page.getByTestId(type).click();
	await expect(page.getByRole('heading')).toContainText(heading);
}

/**
 * Delete an element from a form's Elements tab.
 *
 * Delete no longer raises a native confirm(). It opens the element usage dialog (the markup and
 * the click handlers are in templates/admin/form_elements.html), which fetches a report from
 * the get_element_usage op of formulize_xhr_responder.php saying where the element is used and what deleting it would cost —
 * screens it appears on, other elements that depend on it, references in code — and only offers
 * the button that carries the deletion out once that report has arrived. So a delete is now:
 * open the element's accordion, click Delete, wait for the report, then confirm.
 *
 * The dialog is also reachable from the Usage link beside Delete, which shows the same report
 * with no delete button; this helper only drives the delete path.
 *
 * @param {object} page Playwright page, on a form's Elements tab
 * @param {string} accordionHeaderText Text in the header of the element's accordion, as passed to
 *   openElementAccordion (a leading portion of the header is enough)
 * @param {object} [opts]
 * @param {(string|RegExp)[]} [opts.expectInReport] Text the usage report must contain, asserted
 *   before the deletion is confirmed
 * @param {number} [opts.timeout] How long to allow for the report to arrive and for the element to
 *   disappear afterwards (default 30000ms)
 */
export async function deleteElement(page, accordionHeaderText, opts = {}) {
	const { expectInReport = [], timeout = 30000 } = opts;

	await openElementAccordion(page, accordionHeaderText);
	await page.getByRole('link', { name: 'Delete' }).click();

	const dialog = page.getByRole('dialog', { name: 'Delete this element?' });
	await expect(dialog).toBeVisible();

	// While the report is being fetched the dialog says so and offers only a Close button; the
	// confirm button is added when the report comes back, so waiting for it is what waits for the
	// report. If the fetch fails the dialog says that instead and this is where the test stops.
	const confirmButton = dialog.getByRole('button', { name: 'Delete this element' });
	await expect(confirmButton).toBeVisible({ timeout });

	for (const expected of expectInReport) {
		await expect(dialog).toContainText(expected);
	}

	// Confirming hands off to the admin form's save button, which posts the deletion and reloads the
	// element list — so the element's accordion going away is the signal that the delete went through.
	await confirmButton.click();
	await expect(page.getByRole('link', { name: accordionHeaderText })).not.toBeVisible({ timeout });
	await waitForAdminPageReady(page);
}

// =============================================================================
// EAU / EAG helpers (Phase 1 — see plan: the-current-branch-adds-luminous-catmull.md)
// =============================================================================

/**
 * On a form-settings page, switch the form type to "Entries are Users" and
 * wait for the user-account configuration container to slide into view.
 * The userAccount system elements get auto-injected on the next save.
 *
 * @param {object} page Playwright page
 */
export async function enableEntriesAreUsers(page) {
	await page.locator('#form_type-users').check();
	await expect(page.locator('#entries_are_users_container')).toBeVisible();
	// it's visible as soon as it starts to slide
	await waitForJQueryAnimations(page);
}

/**
 * On a form-settings page, switch the form type to "Entries are Groups" and
 * wait for the categories configuration container to slide into view.
 *
 * @param {object} page Playwright page
 */
export async function enableEntriesAreGroups(page) {
	await page.locator('#form_type-groups').check();
	await expect(page.locator('#entries_are_groups_container')).toBeVisible();
	await expect(page.locator('#group_categories_container')).toBeVisible();
	// they're visible as soon as they start to slide
	await waitForJQueryAnimations(page);
}

/**
 * Add a category to an Entries-Are-Groups form's settings. The implicit
 * "All Users" base category is always present and not editable.
 *
 * @param {object} page Playwright page
 * @param {string} categoryName The visible name of the new category
 */
export async function addEAGCategory(page, categoryName) {
	const beforeCount = await page.locator('#group_categories_list .group-category-item').count();
	await page.locator('#add_group_category_btn').click();
	// wait for the new input row to appear and gain focus
	await expect(page.locator('#group_categories_list .group-category-item')).toHaveCount(beforeCount + 1);
	const newInput = page.locator('#group_categories_list input[name^="group_categories[new_"]').last();
	await newInput.fill(categoryName);
}

/**
 * Robustly select an option from a Formulize / jQuery-UI autocomplete. Types the term (real
 * keystrokes — the admin jQuery-UI 1.8.2 autocomplete searches on keydown, so `.fill()` alone
 * may not trigger it), waits for the matching suggestion, and clicks the EXACT-text <li> (works
 * whether or not the item wraps an <a>: the admin widget has one, the front-end linked-element
 * widget does not). Retries the whole cycle if the suggestion never stabilises — the menu
 * re-renders per keystroke, so on fast CI a click can chase a detaching element and time out
 * (the same race that broke 016 and 005). Matching by exact text makes it safe when the search
 * returns several items (e.g. "hist" → both History Staff users).
 *
 * Callers own their post-select step: wait for an added row, OR — when the next action is a
 * button the lingering menu could overlap — wait for `ul.ui-autocomplete:visible` to be gone
 * and/or click that button with { force: true }.
 *
 * @param {object} page
 * @param {import('@playwright/test').Locator} input  the autocomplete <input> locator
 * @param {string} optionText  exact visible text of the option to select
 * @param {{ searchText?: string }} [opts]  text to type, if different from optionText
 */
export async function selectAutocompleteOption(page, input, optionText, opts = {}) {
	const term = opts.searchText ?? optionText;
	const escaped = optionText.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	const suggestion = page.locator('ul.ui-autocomplete:visible li')
		.filter({ hasText: new RegExp(`^${escaped}$`) }).first();
	let lastErr;
	for (let attempt = 1; attempt <= 3; attempt++) {
		try {
			await input.click();
			await input.fill('');
			await input.pressSequentially(term);
			await expect(suggestion).toBeVisible({ timeout: 12000 });
			// Click the item's <a> if it has one — the admin jQuery-UI autocomplete binds its
			// select handler to the <a>, so clicking the bare <li> doesn't select. The front-end
			// linked-element picker has no <a>, so click the <li> there.
			const anchor = suggestion.locator('a');
			const target = (await anchor.count()) > 0 ? anchor.first() : suggestion;
			await target.click({ timeout: 8000 });
			return;
		} catch (e) {
			lastErr = e;
			await input.fill('').catch(() => {});
			await page.keyboard.press('Escape').catch(() => {});
		}
	}
	throw lastErr;
}

/**
 * Tick exactly the checkboxes with these captions in a list of checkboxes, and untick the rest.
 *
 * @param {object} list Locator for the list's container
 * @param {string[]} captions The captions to tick
 */
async function tickExactly(list, captions) {
	const boxes = list.getByRole('checkbox');
	await expect(boxes.first()).toBeVisible({ timeout: 30000 });
	const count = await boxes.count();
	for (let i = 0; i < count; i++) {
		const box = boxes.nth(i);
		const caption = ((await box.locator('xpath=..').textContent()) || '').trim();
		if (captions.includes(caption)) {
			await box.check();
		} else {
			await box.uncheck();
		}
	}
	for (const caption of captions) {
		await expect(list.getByRole('checkbox', { name: caption, exact: true })).toBeChecked();
	}
}

/**
 * On a linked element's Options tab, choose the form its options come from, and tick exactly the elements to show.
 * The Options tab must be showing. The first element shown is the one the link is made to, unless the Advanced tab
 * says otherwise. Choosing a different form loads its elements over AJAX, so this waits for them.
 *
 * @param {object} page Playwright page
 * @param {string} formTitle The form's title, as the form autocomplete lists it
 * @param {string|string[]} elementCaptions The caption of the element to show, or of each of them
 */
export async function chooseLinkedSource(page, formTitle, elementCaptions) {
	const captions = Array.isArray(elementCaptions) ? elementCaptions : [elementCaptions];
	const formInput = page.locator('#linked-source-form');
	await expect(formInput).toBeVisible({ timeout: 30000 });
	if ((await formInput.inputValue()) !== formTitle) {
		await selectAutocompleteOption(page, formInput, formTitle);
	}
	await expect(formInput).toHaveValue(formTitle);
	await tickExactly(page.locator('#linked-source-display'), captions);
}

/**
 * On a linked element's Advanced tab, choose the element the link is made to, when it isn't the first element shown,
 * or pass null to link to the first element shown. Goes back to the Options tab afterwards.
 *
 * @param {object} page Playwright page
 * @param {string|null} elementCaption The caption of the element to link to, or null
 */
export async function chooseLinkedSourceOverride(page, elementCaption) {
	await page.getByRole('link', { name: 'Advanced', exact: true }).click();
	const select = page.locator('#linked-source-override-select');
	await expect(select).toBeVisible({ timeout: 30000 });
	await select.selectOption(elementCaption === null ? '' : { label: elementCaption });
	await page.getByRole('link', { name: 'Options', exact: true }).click();
	await expect(page.locator('#linked-source-form')).toBeVisible({ timeout: 30000 });
}

/**
 * On a linked element's Options tab, show different elements in lists of entries or in exported spreadsheets from the
 * ones shown in the form, or pass null to show the same.
 *
 * @param {object} page Playwright page
 * @param {string} where 'list' or 'export'
 * @param {string[]|null} elementCaptions The captions of the elements to show there, or null for the same as the form
 */
export async function chooseLinkedAlternateElements(page, where, elementCaptions) {
	const alternate = page.locator(where === 'list' ? '#linked_list_alternate' : '#linked_export_alternate');
	if (elementCaptions === null) {
		await alternate.uncheck();
		return;
	}
	await alternate.check();
	await tickExactly(page.locator(where === 'list' ? '#linked-source-list' : '#linked-source-export'), elementCaptions);
}

/**
 * Use the EAU default-groups autocomplete to add a group as a default
 * membership. Returns the data-groupid attribute of the resulting
 * `.default-group-item`, which subsequent helpers reference.
 *
 * @param {object} page Playwright page
 * @param {string} groupName The exact group name to add
 * @returns {Promise<string>} The group's data-groupid
 */
export async function addDefaultGroupToEAUForm(page, groupName) {
	// Robust select (handles the per-keystroke re-render race that flaked on CI), then verify the
	// group was actually added before returning its id.
	await selectAutocompleteOption(page, page.locator('#entries_are_users_default_groups_user'), groupName);
	const addedItem = page.locator('.default-group-item').filter({ hasText: groupName });
	await expect(addedItem).toBeVisible({ timeout: 10000 });
	return await addedItem.first().getAttribute('data-groupid');
}

/**
 * Inside the template-group cluster on the EAU form-settings page, check the
 * element-link checkbox for the named element. The element is identified by
 * its visible caption text inside the cluster's checkboxes table.
 *
 * @param {object} page Playwright page
 * @param {string|number} eagFormId The id of the EAG form this cluster belongs to
 * @param {string} elementCaption The visible caption of the element to link
 */
export async function linkTemplateGroupToElement(page, eagFormId, elementCaption) {
	const cluster = page.locator(`.template-group-cluster[data-eagformid="${eagFormId}"]`);
	const label = cluster.locator('label').filter({ hasText: elementCaption });
	await label.locator('input.template-group-element-checkbox').check();
}

/**
 * Show the per-group conditions panel for the given default-group entry.
 * The panel is hidden by default and slides open on click.
 *
 * @param {object} page Playwright page
 * @param {string|number} groupId The data-groupid of the default-group-item
 */
export async function showConditionsPanel(page, groupId) {
	// The container starts as display:none and is shown by JS after page init.
	// Wait for it to become visible before attempting to click the toggle inside it.
	await page.locator('#entries_are_users_default_groups_container').waitFor({ state: 'visible' });
	await page.locator(`.toggle-group-conditions-btn[data-groupid="${groupId}"]`).click();
	await expect(page.locator(`.per-group-conditions-panel[data-groupid="${groupId}"]`)).toBeVisible();
	// it's visible as soon as it starts to slide
	await waitForJQueryAnimations(page);
}

/**
 * Add a single equality condition to the per-group conditions panel for the
 * given group. Filling the "all of these" row and clicking the panel's
 * `addcon` button triggers a form-save+reload that persists the condition.
 * Caller is responsible for opening the panel first via showConditionsPanel.
 *
 * @param {object} page Playwright page
 * @param {string|number} groupId The data-groupid of the panel
 * @param {string} elementCaption The element caption shown in the select
 * @param {string} op The operator label, e.g. '=' or '!='
 * @param {string} value The value to match
 */
export async function addConditionToPerGroupPanel(page, groupId, elementCaption, op, value) {
	// Ensure admin-ui is fully visible and animated before interacting.
	// The window.load handler sets opacity 0 then animates to 1 over 250 ms,
	// so we must confirm display != none AND opacity == 1 before proceeding.
	await page.waitForFunction(() => {
		const el = document.querySelector('div.admin-ui');
		if (!el) return false;
		const style = window.getComputedStyle(el);
		return style.display !== 'none' && parseFloat(style.opacity) >= 1.0;
	}, null, { timeout: 30000 });

	const panel = page.locator(`.per-group-conditions-panel[data-groupid="${groupId}"]`);
	// The element select renders options labelled "FormName: ElementCaption".
	// Use a regex on the caption, with regex metacharacters escaped so that
	// captions like "Is curator?" don't accidentally match a shorter prefix.
	const escapedCaption = elementCaption.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	// selectOption({ label: RegExp }) is not supported — find the matching option
	// value first, then select by value.
	const elementSelect = panel.locator(`select[name="new_eaugroup_${groupId}_element"]`);
	const optionValue = await elementSelect.evaluate((select, cap) => {
		const re = new RegExp(cap);
		const opt = Array.from(select.options).find(o => re.test(o.text));
		return opt ? opt.value : null;
	}, escapedCaption);
	if (!optionValue) throw new Error(`No option matching /${escapedCaption}/ found in element select for group ${groupId}`);
	await elementSelect.selectOption(optionValue);
	await panel.locator(`select[name="new_eaugroup_${groupId}_op"]`).selectOption(op);
	await panel.locator(`input[name="new_eaugroup_${groupId}_term"]`).fill(value);
	// Clicking addcon triggers: AJAX save to save.php → success handler evaluates
	// reloadWithScrollPosition(url) → scrollposition form submits via POST → full
	// page navigation.  waitForNavigation reliably catches the form-submit navigation
	// regardless of how long the AJAX round-trip takes.
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'load', timeout: 120000 }),
		panel.locator('input[name="addcon"]').click()
	]);
	await waitForAdminPageReady(page);
	// After navigation the window.load handler sets admin-ui opacity 0 → 1 (250 ms).
	// Wait until that animation completes before returning.
	await page.waitForFunction(() => {
		const el = document.querySelector('div.admin-ui');
		if (!el) return false;
		const style = window.getComputedStyle(el);
		return style.display !== 'none' && parseFloat(style.opacity) >= 1.0;
	}, null, { timeout: 30000 });
}

/**
 * On users.php or groups.php, read the form id (fid) from the hidden
 * `oldcols` input that carries the current column list. Column handles
 * follow the pattern `..._{fid}` so we extract the trailing integer from
 * the first column.
 *
 * @param {object} page Playwright page
 * @returns {Promise<number>}
 */
export async function getFidFromListPage(page) {
	const oldcols = await page.locator('input[name="oldcols"]').inputValue();
	const firstCol = oldcols.split(',')[0];
	const match = firstCol.match(/_(\d+)$/);
	if (!match) {
		throw new Error(`Could not parse fid from oldcols value: ${oldcols}`);
	}
	return parseInt(match[1], 10);
}

/**
 * Determine the fid of the form whose settings panel the admin UI has just saved and re-rendered, by
 * reading the form's HANDLE off the panel and looking that handle up in the database.
 * MUST be called AFTER saveAdminForm() has re-rendered the settings panel (every caller creates a form
 * then calls this straight away), while the test still has that page visible, because the handle is
 * only settled once the save has run, it might be altered by the save routine, and this function needs
 * to read it off the re-rendered panel. The handle is unique, so this is a reliable way to resolve the
 * fid of the form that was just saved.
 *
 * @param {object} page Playwright page sitting on a just-saved form settings panel
 * @returns {Promise<number>}
 * @throws if the handle never appears, no form matches it, or (impossibly) more than one does
 */
export async function getFidFromFormAdminPage(page) {
	const handleInput = page.locator('input[name="forms-form_handle"]');
	await expect(handleInput).toBeVisible();

	// Read the final, deduplicated handle off the re-rendered panel. Poll so we never read an empty box
	// before the panel has settled.
	let handle = '';
	await expect.poll(
		async () => { handle = (await handleInput.inputValue()).trim(); return handle; },
		{ message: 'form handle never appeared on the settings panel after saving', timeout: 15000 }
	).not.toBe('');

	const prefix = dbPrefix();
	let rows = [];
	await expect.poll(
		() => {
			rows = dbQuery(`SELECT id_form FROM ${prefix}_formulize_id WHERE form_handle = '${sqlEscape(handle)}'`);
			return rows.length;
		},
		{ message: `no form with handle "${handle}" appeared in the database after saving`, timeout: 15000 }
	).toBeGreaterThan(0);
	if (rows.length > 1) {
		// Handles are unique by construction, so this should be unreachable - assert it anyway so a
		// surprise duplicate fails loudly here rather than as something unrecognisable downstream.
		throw new Error(
			`Handle "${handle}" matched ${rows.length} forms (ids ${rows.map(r => r[0]).join(', ')}); ` +
			`form handles are supposed to be unique.`
		);
	}
	return parseInt(rows[0][0], 10);
}

/**
 * Create a form inside the Museum application (the shared throwaway-form pattern used by the
 * XSS/handle-rename validate specs), returning its fid.
 *
 * @param {object} page Playwright page
 * @param {string} title Form title
 * @param {string} [piCaption] Caption for the primary identifier field; left unset if omitted
 * @returns {Promise<number>}
 */
export async function createMuseumForm(page, title, piCaption = null) {
	await page.goto('/modules/formulize/admin/ui.php?page=home');
	await waitForAdminPageReady(page);
	await openApplicationAccordion(page, 'Museum');
	await page.getByRole('link', { name: 'Create a new form' }).click();
	await waitForAdminPageReady(page);
	await expect(page.locator('input[name="forms-form_title"]')).toBeVisible();
	await page.getByRole('textbox', { name: 'Form title:' }).fill(title);
	if (piCaption) {
		await page.locator('input[name="pi_new_caption"]').fill(piCaption);
		// typing in the caption ticks "yes" through keyup/change handlers, which fill() does not reliably set off before the save
		await page.locator('#pi-new-yes').check();
	}
	await saveAdminForm(page);
	// Resolve by the form's HANDLE, read back off the re-rendered settings panel - see
	// getFidFromFormAdminPage for why the handle (system-unique, only known post-save) is immune to the
	// same-titled-leftover mis-resolution the old title lookup suffered, and the CI failure that motivated it.
	return await getFidFromFormAdminPage(page);
}

/**
 * Delete a form from the Museum application's form list (open its panel, click Delete, accept the
 * confirm() warning). This also exercises form deletion from the application's form list itself.
 *
 * @param {object} page Playwright page
 * @param {number} fid The form to delete
 * @param {{expectDialogMessage?: string, formTitleText?: string}} [opts]
 *   expectDialogMessage: if given, assert the confirm() dialog's text contains this
 *   formTitleText: if given, assert this text is gone from the page after deletion
 */
export async function deleteMuseumForm(page, fid, opts = {}) {
	const { expectDialogMessage = null, formTitleText = null } = opts;

	await page.goto('/modules/formulize/admin/ui.php?page=home');
	await waitForAdminPageReady(page);
	await page.getByRole('link', { name: 'Application: Museum' }).click();
	await waitForAdminPageReady(page);
	// The application's accordion section slides open (jQuery UI animates its height and padding), and the
	// form boxes inside move down while it does. A click on a form's name during the slide can land between
	// boxes and open nothing, so wait for the slide to finish first.
	await waitForJQueryAnimations(page);

	// The Delete link is in the DOM for every form, but it lives inside the form's details panel, which
	// is hidden until the form's box in the listing is clicked (clickFormDetails() in
	// templates/js/formulize-admin-organize-forms.js). Click the form's name to open its panel — the
	// name, not the box itself, because the box's centre may land on the Elements/Screens links inside
	// it, which would navigate away instead of opening the panel.
	const formBox = page.locator(`div.form-listing-box[formid="${fid}"]`);
	const details = await openFormDetails(page, fid);

	// Each form's Delete link carries its fid in the target attribute, so this addresses exactly the
	// form we made and not any other form in the Museum application.
	const deleteLink = details.locator(`a.deleteformlink[target="${fid}"]`);
	await expect(deleteLink).toBeVisible();

	// The click raises a confirm() dialog warning that the data will be lost. Playwright dismisses
	// dialogs by default (which would cancel the delete), so accept it explicitly.
	let dialogMessage = null;
	page.once('dialog', async dialog => {
		dialogMessage = dialog.message();
		await dialog.accept();
	});
	await deleteLink.click();

	if (expectDialogMessage) {
		await expect.poll(() => dialogMessage).toContain(expectDialogMessage);
	}

	// The form is gone from the listing. Assert on the form's box, not just its Delete link: the link is
	// hidden until its panel is opened, so a hidden-but-present link would still satisfy toHaveCount(0)
	// for the wrong reason.
	await waitForAdminPageReady(page);
	await expect(formBox).toHaveCount(0);
	if (formTitleText) {
		await expect(page.getByText(formTitleText)).toHaveCount(0);
	}
}

/**
 * Delete every Museum form with one of these titles, in the order given. A spec that builds throwaway
 * forms calls this from afterAll, so its forms are removed even when a test fails part way through, and
 * at the start of its build step, to clear forms that a run which was killed outright left behind.
 * Going by title rather than fid catches a form that was saved before the test could read its fid back.
 * List a form that links to another form before the form it links to.
 *
 * @param {object} page Playwright page, logged in as admin
 * @param {string[]} titles Form titles
 */
export async function deleteMuseumFormsTitled(page, titles) {
	for (const title of titles) {
		for (const row of dbQuery(`SELECT id_form FROM ${dbPrefix()}_formulize_id WHERE form_title = '${sqlEscape(title)}'`)) {
			await deleteMuseumForm(page, parseInt(row[0], 10));
		}
	}
}

/**
 * Robustly set the "show this link to these groups" selection for an application
 * menu entry, working around the Playwright-vs-browser-UI save race.
 *
 * The admin save is AJAX + an opacity animation. Playwright's save click (and
 * saveAdminForm's opacity wait) can complete before the browser has actually
 * persisted the multi-select change, silently dropping some of the chosen groups
 * — especially mid-suite under load. A green save-type test with no post-save
 * assertion is a latent bug. This helper therefore saves, then re-navigates and
 * VERIFIES the selection actually persisted, retrying up to `retries` times.
 *
 * @param {object} page Playwright page
 * @param {string} appName Application name, e.g. 'Museum' (the "Application: <appName>" link)
 * @param {string} accordionName Menu entry accordion header, e.g. 'Donors'
 * @param {string} groupsSelectId id of the groups multiselect, e.g. 'groups1'
 * @param {string[]} groupLabels Option labels to select (e.g. ['Webmasters', 'Departments - All Users']).
 *   Note the menu group list offers regular and template ("Form-based") groups only - entry groups are
 *   auto-managed and inherit their menu permissions from their template group, so select the template.
 * @param {object} [opts] { defaultScreenSelectId?: string, retries?: number }
 */
export async function setMenuEntryGroups(page, appName, accordionName, groupsSelectId, groupLabels, opts = {}) {
	const { defaultScreenSelectId = null, retries = 3 } = opts;

	const gotoEntry = async () => {
		await page.goto('/modules/formulize/admin/ui.php?page=home');
		await openApplicationAccordion(page, appName);
		await page.getByRole('link', { name: 'Menu Entries' }).click();
		await openMenuAccordion(page, accordionName);
	};

	const readSelected = async () =>
		page.locator('#' + groupsSelectId).evaluate(sel =>
			Array.from(sel.selectedOptions).map(o => o.label));

	let lastSelected = [];
	for (let attempt = 1; attempt <= retries; attempt++) {
		await gotoEntry();
		await page.locator('#' + groupsSelectId).selectOption(groupLabels);
		if (defaultScreenSelectId) {
			await page.locator('#' + defaultScreenSelectId).selectOption(groupLabels);
		}
		await saveAdminForm(page);

		// Verify by re-navigating and reading back the persisted selection.
		await gotoEntry();
		lastSelected = await readSelected();
		if (groupLabels.every(g => lastSelected.includes(g))) {
			return; // persisted correctly
		}
	}
	throw new Error(
		`setMenuEntryGroups: "${accordionName}" did not persist groups ${JSON.stringify(groupLabels)} ` +
		`after ${retries} attempts; last persisted selection was ${JSON.stringify(lastSelected)}`);
}

/**
 * An element's row on a form, found by its handle, so a field can be found inside it rather than by counting fields on the page.
 * To check that the element is showing, check a field or the label inside the row, not the row. In a two-column form, a row in
 * Anari holds only floated columns, so the row itself has no height, and Playwright counts that as not visible.
 * @param {import('@playwright/test').Page} page
 * @param {string} handle - The element's handle
 */
export function elementRow(page, handle) {
	return page.locator(`.form-row:has(.formulize-label-${handle})`);
}

/**
 * The box to type in, of an autocomplete element. Its row also has hidden inputs that hold what was chosen.
 * @param {import('@playwright/test').Page} page
 * @param {string} handle - The element's handle
 */
export function autocompleteBox(page, handle) {
	return elementRow(page, handle).locator('input.formulize_autocomplete');
}

/**
 * Leave the page by going somewhere else, the way a person does, so the entries it locked are released.
 *
 * A form showing an entry for editing locks it, and the page releases the lock as it goes away. So a test that
 * opens an entry must leave it, or the next person to open the entry finds it locked. Closing the browser at the
 * end of a test doesn't count as leaving. The page can only release its locks once it has finished loading, so
 * this waits for that first.
 *
 * The release is a request the page sends as it goes away. Playwright doesn't report it, and it can still be on
 * its way after the next page has loaded, so a test that ends then can close the browser before it's sent. So this
 * waits until the server has handled it, which shows because the file listing what the page locked is gone.
 *
 * In CI a release sometimes never arrives, with the browser still open. Often nothing depends on that lock, so the
 * test carries on, with a note of what's still locked, and entry-lock-reporter.js lists those in the run's summary.
 * A later test that opens one of those entries as someone else finds it read-only.
 *
 * @param {string} url - Where to go. Assert something on that page afterwards, as after any navigation.
 */
export async function leavePage(page, url = '/') {
	await leaveWith(page, () => page.goto(url));
}

/**
 * Reload the page, the way a person does, and wait until the server has handled the release of the entries it
 * locked, as leavePage does. The release arrives after the new page was drawn.
 */
export async function reloadPage(page) {
	await leaveWith(page, () => page.reload());
}

async function leaveWith(page, navigation) {
	await page.waitForLoadState('load');
	const lockLists = await entryLockListFiles(page);
	const leftUrl = page.url();
	await navigation();
	let unreleased = lockLists;
	for (const waited of [0, 100, 250, 500, 1000, 2000, 3000, 3000]) { // ten seconds in all
		await new Promise(resolve => setTimeout(resolve, waited));
		const tempFiles = serverTempFiles();
		unreleased = unreleased.filter(file => tempFiles.includes(file));
		if (unreleased.length === 0) {
			return;
		}
	}
	noteUnreleasedLocks(leftUrl, unreleased);
}

// The annotation entry-lock-reporter.js looks for
const UNRELEASED_LOCKS_NOTE = 'entry locks not released';

// What a list file on the server says a page locked, as [fid, entry] pairs of numbers. Empty if there's no such file,
// which is the case once the page's release has been handled, or if the page locked nothing.
function entriesInLockList(file) {
	let list = '';
	try {
		// cat's complaint about a file that isn't there stays out of the log, since that's an answer here, not a problem
		list = execFileSync('docker', ['exec', webContainer(), 'cat', `/var/www/html/modules/formulize/temp/${file}`], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
	} catch (e) {
		return [];
	}
	const entries = [];
	// a serialized PHP array of form ids, each with an array of entry ids
	for (const [, fid, entryList] of list.matchAll(/i:(\d+);a:\d+:\{([^}]*)\}/g)) {
		for (const [, entry] of entryList.matchAll(/i:(\d+);b:1;/g)) {
			entries.push([parseInt(fid, 10), parseInt(entry, 10)]);
		}
	}
	return entries;
}

/**
 * The entries the page's release will unlock when it goes away, as [fid, entry] pairs of numbers. Read from the
 * files on the server that list what the page locked, which is checking what the application did.
 * @param {import('@playwright/test').Page} page
 */
export async function entriesThePageWillRelease(page) {
	return (await entryLockListFiles(page)).flatMap(entriesInLockList);
}

/**
 * Whether an entry is locked for editing, by anyone. Read from its lock file on the server, which is checking what
 * the application did.
 * @param {number} fid - The form
 * @param {number} entry - The entry
 */
export function entryIsLocked(fid, entry) {
	return serverTempFiles().includes(`entry_${entry}_in_form_${fid}_is_locked_for_editing`);
}

// Note on the test what the page that was left still has locked, which is in its list files
function noteUnreleasedLocks(leftUrl, lockLists) {
	const entries = lockLists.flatMap(entriesInLockList).map(([fid, entry]) => `entry ${entry} in form ${fid}`);
	const left = leftUrl.replace(/^https?:\/\/[^/]+/, '');
	test.info().annotations.push({
		type: UNRELEASED_LOCKS_NOTE,
		description: `Left ${left}, and its release never reached the server, so these stay locked: ${entries.join(', ') || 'none any more'}`,
	});
}

// The files on the server that list what a page locked, which the page's release deletes. There's one for the page and
// one for the form last shown in its drawer, named by the token and uid in the code that sends the release. A page
// that locked nothing has the code but no file.
async function entryLockListFiles(page) {
	const html = await page.content();
	const files = [...html.matchAll(/'formulize_entry_lock_token', '([0-9a-f]+)'\);\s*fd\.append\('formulize_entry_lock_uid', '(\d+)'\)/g)]
		.map(([, token, uid]) => `${token}${uid}.token`);
	return [...new Set(files)];
}

function serverTempFiles() {
	return execFileSync('docker', ['exec', webContainer(), 'ls', '/var/www/html/modules/formulize/temp'], { encoding: 'utf8' }).split('\n');
}

/**
 * Open the mobile flyout sidebar (which contains #mainmenu), but only if it isn't already
 * open. The Anari theme pre-opens the sidebar (site-layout__sidebar--open) whenever the
 * landing page URL is under /modules/formulize/application.php (theme.html:75-76) --
 * webmasters commonly land there by default, unlike regular staff accounts which land on
 * a specific form. Clicking the "open" trigger while the sidebar is already open hangs
 * forever, because the trigger button ends up covered by the now-open sidebar.
 *
 * The open/closed state is checked via the site-layout__sidebar--open class, not
 * page.locator('#mainmenu').isVisible() -- the sidebar is always technically "visible" by
 * Playwright's definition (non-zero size, not display:none/visibility:hidden) even while
 * closed, since closed is implemented via `transform: translateX(-338px)` (style.css:182-191),
 * which moves it off-screen without changing its bounding box or display. isVisible() can't
 * tell the two states apart, so it silently skips the click when the menu is actually closed
 * off-screen, leaving later clicks inside it (e.g. on a menu item) to fail with "element is
 * outside of the viewport".
 */
export async function ensureMainMenuOpen(page) {
	if (ON_LYRIS) {
		await openLyrisSidebar(page);
		return;
	}
	const isOpen = await page.locator('.js-flyout-menu').evaluate(
		el => el.classList.contains('site-layout__sidebar--open')
	);
	if (!isOpen) {
		await page.locator('#burger-and-logo').getByRole('link').first().click();
	}
}

// ============================================================================
// The site's theme, and what's different about using the site in each one
// ----------------------------------------------------------------------------
// The suite runs on Anari, which 01-setup/001 switches a new site to, unless E2E_THEME is Lyris. Then the site stays
// on Lyris, the theme a new site starts with, and every screen the setup specs make starts with Lyris's settings
// (themes/Lyris/screen-defaults.json): lists open entries in the drawer, show 20 entries a page, and keep their row
// of search boxes hidden until it's opened. The helpers here do what a person does in whichever theme the run is
// on, so each spec is written once. The admin pages look the same in both themes.
//
// What decides between the drawer and a form screen is what's on the page, not the theme, because a list's own
// settings decide where its entries open. users.php, groups.php and master.php open entries full screen in both.
// ============================================================================

export const E2E_THEME = process.env.E2E_THEME || 'Anari';
if (!['Anari', 'Lyris'].includes(E2E_THEME)) {
	throw new Error(`E2E_THEME is "${E2E_THEME}". It must be Anari or Lyris`);
}
/** Whether this run is on Lyris */
export const ON_LYRIS = E2E_THEME === 'Lyris';

/** How many entries a page the lists the setup specs make show, which is what new list screens start with in the theme */
export const LIST_PAGE_SIZE = ON_LYRIS ? 20 : 10;

/**
 * Open the menu at the side of the page, so the links in #mainmenu can be clicked: Anari's burger, or the button
 * that opens Lyris's sidebar. Lyris's sidebar starts closed on most pages for someone who's signed in. Closed, it
 * has no width, so Playwright counts its links as visible, but a click can't reach them.
 * @param {import('@playwright/test').Page} page
 */
export async function openMainMenu(page) {
	if (ON_LYRIS) {
		await openLyrisSidebar(page);
	} else {
		await page.locator('#burger-and-logo').getByRole('link').first().click();
	}
}

/**
 * Open the menu, and follow one of its links, by the link's words.
 * @param {import('@playwright/test').Page} page
 * @param {string} name - The words of the link, such as 'Artifacts'
 */
export async function goToMenuLink(page, name) {
	await openMainMenu(page);
	await page.locator('#mainmenu').getByRole('link', { name, exact: true }).click();
}

async function openLyrisSidebar(page) {
	// script.js handles the button once the page's content has loaded
	await page.waitForLoadState('domcontentloaded');
	const app = page.locator('#lyris-app');
	const closed = await app.evaluate(el => window.innerWidth <= 768
		? !el.classList.contains('lyris-app--sidebar-open')
		: el.classList.contains('lyris-app--sidebar-closed'));
	if (closed) {
		await page.locator('.js-sidebar-toggle').click();
	}
	await expect(app).not.toHaveClass(/lyris-app--sidebar-closed/);
	// it grows to its width over a moment, and its links can't be clicked until then
	await page.waitForFunction(() => {
		const sidebar = document.getElementById('lyris-sidebar');
		const width = sidebar ? sidebar.getBoundingClientRect().width : 0;
		const before = window._e2eSidebarWidth;
		window._e2eSidebarWidth = width;
		return width > 0 && width === before;
	}, null, { polling: 100 });
}

/**
 * Wait for the message a page shows after a redirect, such as "Thank you for logging in", to go, the way a person does
 * when it's over something they want. It's at the top right, over the header's links in Lyris, and goes after five
 * seconds. If there isn't one, this doesn't wait.
 * @param {import('@playwright/test').Page} page
 */
export async function waitForMessageToGo(page) {
	await page.waitForLoadState('load');
	// It stays as long as the pointer is on it
	await page.mouse.move(0, 0);
	// It's queued when the page is ready and shown up to a quarter of a second later, so one in the queue counts
	await page.waitForFunction(() => {
		const queue = window.jQuery ? window.jQuery('#jGrowl').data('jGrowl.instance') : null;
		return !(queue && queue.notifications.length > 0) && document.querySelector('#jGrowl .message') === null;
	}, null, { timeout: 30000 });
}

/**
 * Follow the Admin link, in the page's header or menu, once nothing is over it
 * @param {import('@playwright/test').Page} page
 */
export async function goToAdmin(page) {
	await waitForMessageToGo(page);
	await page.getByRole('link', { name: 'Admin' }).click();
}

/**
 * The link that signs the person out, in the page's header or menu
 * @param {import('@playwright/test').Page} page
 */
export function signOutLink(page) {
	return ON_LYRIS
		? page.locator('header').getByRole('link', { name: 'Sign out', exact: true })
		: page.getByRole('link', { name: 'Logout' });
}

/**
 * The link to the person's own account page, which a person who's signed in has in the page's header or menu
 * @param {import('@playwright/test').Page} page
 */
export function accountLink(page) {
	return ON_LYRIS
		? page.locator('header').getByRole('link', { name: 'Account', exact: true })
		: page.getByRole('link', { name: 'Edit Account' });
}

/**
 * Show a list's search boxes, the row at the top of its columns. A list made on Lyris keeps the row hidden until
 * the filter button opens it (Quicksearch is "Yes, but hide the row"), and remembers whether it's open, so this
 * only clicks when it's closed. Does nothing on a list without the row.
 * @param {import('@playwright/test').Page} page
 */
export async function showListSearches(page) {
	await page.waitForLoadState('domcontentloaded');
	const row = page.locator('tr.lyris-search-row');
	if (await row.count() === 0 || await row.first().isVisible()) {
		return;
	}
	await page.locator('#lyris-filter-toggle').click();
	await expect(row.first()).toBeVisible();
}

/**
 * Click one of a list's buttons for the list itself, by its words: Change columns, Export Entries, Save view, Reset
 * view, Delete view, Calculations, Notifications, Add multiple entries, Import entries. Lyris keeps these in the
 * list's More actions menu, so this opens that first.
 * @param {import('@playwright/test').Page} page
 * @param {string} name - The button's words
 * @param {{exact?: boolean}} [options] - As for getByRole
 */
export async function clickListAction(page, name, options = {}) {
	await page.waitForLoadState('load');
	// Anari shows its pages by fading the body in, and nothing reads as visible before it starts
	await expect(page.locator('body')).toBeVisible();
	const button = page.getByRole('button', { name, ...options });
	if (!(await button.isVisible())) {
		if (ON_LYRIS) {
			// More actions, a menu that pops up over the list
			await page.locator('#formulize_moreActionsButton').click();
		} else {
			// "...", which slides the rest of the list's buttons open below its title
			await page.locator('#formulize_moreActions').click();
			await waitForJQueryAnimations(page);
		}
	}
	await expect(button).toBeVisible();
	await button.click();
}

/**
 * The name of the view a list is showing: the option chosen in Anari's list of views, or the words on Lyris's view
 * switcher, beside the list's title. Use with toHaveText().
 * @param {import('@playwright/test').Page} page
 */
export function currentViewName(page) {
	return ON_LYRIS
		? page.locator('#lyris-view-toggle .lyris-view-switcher__label')
		: page.locator('select[name="currentview"] option:checked');
}

/**
 * Where an entry's form is: in the drawer while the drawer is open, and otherwise anywhere on the page. Look for the
 * form's elements in here, rather than on the whole page, where something in the list behind the drawer can match as
 * well, such as a name in one of its columns. It's worked out each time it's used, so it can be made before the entry
 * opens. Suggestions for an autocomplete aren't in here, because their menu is at the end of the page: use
 * autocompleteSuggestion().
 * @param {import('@playwright/test').Page} page
 */
export function entryArea(page) {
	return page.locator('.formulize-drawer:not([hidden]) .formulize-drawer__body:not(.formulize-drawer__body--ai):not(.formulize-drawer__body--popup), body:not(:has(.formulize-drawer:not([hidden])))');
}

/**
 * One of an entry's own buttons, such as Save or Close, by its words exactly: at the bottom of a form screen, or in the
 * drawer's footer while the drawer is open. To save, use saveFormulizeForm() or saveAndCloseEntry(), which wait for
 * the save. This is for a click that shouldn't save, such as one that's refused.
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 */
export function entryButton(page, name) {
	return page.locator('.formulize-drawer:not([hidden]) .formulize-drawer__foot, body:not(:has(.formulize-drawer:not([hidden])))')
		.getByRole('button', { name, exact: true });
}

/**
 * A suggestion in the menu an autocomplete element shows while someone types in it, by its words
 * @param {import('@playwright/test').Page} page
 * @param {string|RegExp} text
 * @param {{exact?: boolean}} [options] - As for getByText
 */
export function autocompleteSuggestion(page, text, options = {}) {
	return page.locator('ul.ui-autocomplete:visible').getByText(text, options);
}

/**
 * Show one of a list's pages of entries, by its number, with the list's page controls: links in Anari, and buttons
 * in Lyris, named "Page 2" and so on.
 * @param {import('@playwright/test').Page} page
 * @param {number} number
 */
export async function goToListPage(page, number) {
	const control = ON_LYRIS
		? page.locator('.lyris-pagination__pages').getByRole('button', { name: `Page ${number}`, exact: true })
		: page.getByRole('link', { name: String(number), exact: true });
	await control.click();
	await waitForWorkingMessage(page);
}

/**
 * Show the next of a list's pages of entries, with its Next control: a link in Anari, and a button in Lyris.
 * @param {import('@playwright/test').Page} page
 */
export async function goToNextListPage(page) {
	const next = ON_LYRIS
		? page.locator('.lyris-pagination').getByRole('button', { name: 'Next', exact: true })
		: page.getByRole('link', { name: 'Next', exact: true });
	await next.click();
	await waitForWorkingMessage(page);
}

/**
 * Choose how many entries a page the list shows, with the list's own control for it, which reloads the list.
 * @param {import('@playwright/test').Page} page
 * @param {number} count - One of the numbers the control offers, such as 10
 */
export async function showEntriesPerPage(page, count) {
	// the control is set up once the page has loaded
	await page.waitForLoadState('load');
	await page.locator('select[name="formulize_entriesPerPage"]').first().selectOption(String(count));
	await waitForWorkingMessage(page);
}

/**
 * Click Change columns on a list, and return the popup it opens. Use openAllColumnSections() and
 * applyColumnChanges() with the popup, as usual.
 * @param {import('@playwright/test').Page} page
 * @returns {Promise<import('@playwright/test').Page>}
 */
export async function openChangeColumns(page) {
	const popupOpened = page.context().waitForEvent('page');
	await clickListAction(page, 'Change columns');
	const popup = await popupOpened;
	await popup.bringToFront();
	return popup;
}

/**
 * The drawer that shows an entry over a list, when the list opens its entries there.
 * See modules/formulize/include/js/drawer.js
 * @param {import('@playwright/test').Page} page
 */
export function entryDrawer(page) {
	return page.locator('.formulize-drawer[role="dialog"]');
}

/**
 * Whether the drawer is showing a form, or about to. It's there once something has opened it, and hidden when
 * it's closed.
 * @param {import('@playwright/test').Page} page
 */
async function drawerIsOpen(page) {
	try {
		return await page.evaluate(() => {
			const drawer = document.querySelector('.formulize-drawer');
			return !!(drawer && !drawer.hidden && !drawer.querySelector('.formulize-drawer__body--ai:not([hidden])'));
		});
	} catch (e) {
		return false; // a page on its way somewhere has no drawer open
	}
}

/**
 * Wait for the entry the drawer is loading to be there to work with: its form in the drawer, and the drawer no
 * longer busy. Call it after whatever opens an entry, where the list opens its entries in the drawer.
 * @param {import('@playwright/test').Page} page
 * @param {number} [timeout]
 */
export async function drawerEntryReady(page, timeout = 60000) {
	const drawer = entryDrawer(page);
	await expect(drawer).toBeVisible({ timeout });
	await expect(drawer.locator('form#formulize_drawer')).toBeAttached({ timeout });
	await expect(drawer).not.toHaveClass(/formulize-drawer--busy/, { timeout });
}

/**
 * Open an entry from a list, by clicking something on the list, such as a row's link or the Add button, and wait
 * for it: the form screen it goes to, or the entry in the drawer, as the list's settings say. A subform's Add button
 * works the same way: it draws the form again, on a new page or in the drawer.
 * @param {import('@playwright/test').Page} page
 * @param {import('@playwright/test').Locator|function(): Promise<void>} trigger - What to click, or a function that
 *   clicks it, for a button that has to be found first, as clickListAction() does
 */
export async function openEntry(page, trigger) {
	await page.waitForLoadState('load');
	// Mark this page, and any form the drawer has from before, so what comes next can be told apart from it. What was
	// clicked can't tell them apart, because it can be on the next page too, as a subform's Add button is.
	await page.evaluate(() => {
		window.e2eBeforeOpening = true;
		const form = document.querySelector('.formulize-drawer form#formulize_drawer');
		if (form) {
			form.e2eBeforeOpening = true;
		}
	});
	await (typeof trigger === 'function' ? trigger() : trigger.click());
	// either a new page arrives, or the drawer gets a form it didn't have
	const opened = async () => {
		try {
			return await page.evaluate(() => {
				if (!window.e2eBeforeOpening) {
					return 'page';
				}
				const drawer = document.querySelector('.formulize-drawer');
				const form = drawer && !drawer.hidden && drawer.querySelector('form#formulize_drawer');
				return form && !form.e2eBeforeOpening ? 'drawer' : '';
			});
		} catch (e) {
			return ''; // the page is on its way
		}
	};
	let where = '';
	await expect.poll(async () => (where = await opened()), { timeout: 60000 }).not.toBe('');
	if (where === 'drawer') {
		await drawerEntryReady(page);
	} else {
		await page.waitForLoadState('load');
	}
}

// After the drawer closes, the list behind it reloads if anything was saved while it was open (onEntrySaved in
// drawer.js calls the list's showLoading(), which shows the working message and sends the list's form)
async function listReloadedAfterDrawer(page, timeout) {
	const reloading = await page.evaluate(() => {
		const message = document.getElementById('workingmessage');
		return !!message && window.getComputedStyle(message).display !== 'none';
	}).catch(() => true); // the page is already going
	if (reloading) {
		await page.waitForFunction(() => {
			const message = document.getElementById('workingmessage');
			return document.readyState === 'complete' && (!message || window.getComputedStyle(message).display === 'none');
		}, null, { timeout });
		await page.waitForLoadState('load');
	}
}

/**
 * Save an entry and close it, the way a person leaves an entry they've finished with: Save and Close on a form
 * screen, which goes back to the list, or in the drawer, which closes it over the list. On a form screen, assert
 * something on the page it goes to afterwards.
 * @param {import('@playwright/test').Page} page
 * @param {string} [buttonText] - The button's words, if the screen calls it something else
 */
export async function saveAndCloseEntry(page, buttonText = 'Save and Close', timeout = 120000) {
	if (await drawerIsOpen(page)) {
		await saveDrawerForm(page, buttonText, timeout);
	} else {
		// A form that's been touched fills in its security token a moment later, and a save sent before then is refused.
		// A person can't click that fast. A form that hasn't been touched has nothing to save, so it needs no token.
		await page.waitForFunction(() => {
			const token = document.querySelector('#formulize_mainform input[name="XOOPS_TOKEN_REQUEST"]');
			const form = document.getElementById('formulize_mainform');
			const touched = window.formulizechanged || (form && form.contains(document.activeElement));
			return !token || !touched || token.value.length > 0;
		}, null, { timeout: 5000 }).catch(() => {}); // if it isn't filled, the check below says the save was refused
		// The link saves, releases the entry's lock over AJAX, and then sends the page back to the list, so the page is
		// still the entry's when the click is over. Waiting for the list means the save went out, and that something
		// done next isn't done to the entry, or cut short by the list arriving.
		await Promise.all([
			page.waitForNavigation({ waitUntil: 'load', timeout }),
			page.getByRole('link', { name: buttonText }).click(),
		]);
		// the list says so if the save was refused
		await expect(page.getByText('Your changes were not saved.')).not.toBeVisible({ timeout: 10000 });
	}
}

/**
 * The tab for one of the pages of an entry that has more than one, by its title: a link on a form screen, and a
 * button in the drawer.
 * @param {import('@playwright/test').Page} page
 * @param {string} title
 */
export async function entryPageTab(page, title) {
	return (await drawerIsOpen(page))
		? entryDrawer(page).locator('nav.formulize-drawer__tabs').getByRole('button', { name: title, exact: true })
		: page.getByRole('link', { name: title, exact: true });
}

/**
 * Go to another page of an entry that has more than one, by its tab, and wait for it to be shown. The drawer saves
 * the page being left, if anything on it changed, as a form screen does.
 * @param {import('@playwright/test').Page} page
 * @param {string} title
 */
export async function goToEntryPage(page, title) {
	if (await drawerIsOpen(page)) {
		await drawerEntryReady(page);
		await waitForDrawerFormToken(page);
		const tab = await entryPageTab(page, title);
		await tab.click();
		await expect(tab).toHaveAttribute('aria-current', 'page', { timeout: 60000 });
		await drawerEntryReady(page);
	} else {
		await openFormScreenTab(page, title);
	}
}

/**
 * Click a tab on a form screen, and wait for that page of the entry. The tab releases the entry's locks by AJAX, and
 * submits the form only when that's done. So after the click, the page being left is still there, loaded, with nothing
 * to say it's about to go.
 * @param {import('@playwright/test').Page} page
 * @param {string} title
 */
export async function openFormScreenTab(page, title) {
	await page.waitForLoadState('load');
	await Promise.all([
		page.waitForEvent('load', { timeout: 60000 }),
		page.getByRole('link', { name: title, exact: true }).click(),
	]);
}

// ============================================================================
// Direct database access (local Docker environment only)
// ----------------------------------------------------------------------------
// The e2e stack runs against the docker-compose environment (see docker-compose.yaml):
// a MariaDB container reachable by `docker exec`. A few features cannot be exercised
// end-to-end through the browser alone — most importantly self-registration, where the
// confirmation code is normally delivered by email/SMS (which the docker box cannot
// send). These helpers let a spec read that code straight from the database, and toggle
// system settings that have no convenient UI, exactly as a human tester would.
//
// The container is whichever one Compose is running for this checkout (see docker-containers.js);
// the credentials match docker-compose.yaml. Override either via env if needed.
// ============================================================================

const { execFileSync } = require('child_process');
const { dbContainer, webContainer } = require('./docker-containers');

const DB_ROOT_PASS = process.env.E2E_DB_ROOT_PASS || 'abc123';
const DB_NAME = process.env.E2E_DB_NAME || 'formulize';
// The client in the database container: mariadb, or mysql when it runs MySQL (docker-compose.mysql.yaml)
const DB_CLIENT = process.env.E2E_DB_CLIENT || 'mariadb';

/**
 * Run a SQL statement against the test database and return the rows as an array of
 * column-value arrays (tab-separated, no header). Values are raw strings.
 * @param {string} sql
 * @returns {string[][]}
 */
export function dbQuery(sql) {
	// -N: skip column-name header. The SQL is passed as a single argv entry, never through a shell:
	// a shell would treat backticks (MySQL identifier quotes, e.g. `groups`) as command substitution.
	// The character set is named, because the mysql client in the MySQL image talks latin1 unless told otherwise, and Node
	// reads what comes back as UTF-8.
	// The password goes in MYSQL_PWD, which both clients read, because the mysql client warns about a password on its
	// command line, on stderr, every time it runs, and that fills the job log.
	const out = execFileSync(
		'docker',
		['exec', '-e', `MYSQL_PWD=${DB_ROOT_PASS}`, dbContainer(), DB_CLIENT, '-uroot', '--default-character-set=utf8mb4', '-N', '-e', sql, DB_NAME],
		{ encoding: 'utf8' }
	);
	const trimmed = out.replace(/\n$/, '');
	if (trimmed === '') return [];
	return trimmed.split('\n').map(line => line.split('\t'));
}

/**
 * Escape a value for use inside a single-quoted SQL string literal. Test-grade, not a general-purpose
 * escaper: it covers the backslash and single quote that would break out of the literal, which is all
 * the fixture data here (form titles, handles) can contain. Do not reach for this to build queries out
 * of arbitrary input - use it for the literals this file already constructs.
 * @param {string} value
 * @returns {string}
 */
export function sqlEscape(value) {
	return String(value).replace(/\\/g, '\\\\').replace(/'/g, "''");
}

let _dbPrefix = null;
/**
 * Discover the ImpressCMS table prefix for this install (it is randomized per install,
 * so it must not be hardcoded). Derived from the unique `<prefix>_config` table.
 * @returns {string}
 */
export function dbPrefix() {
	if (_dbPrefix !== null) return _dbPrefix;
	const rows = dbQuery('SHOW TABLES');
	const cfg = rows.map(r => r[0]).find(t => t.endsWith('_config'));
	if (!cfg) throw new Error('Could not determine DB table prefix (no *_config table found)');
	_dbPrefix = cfg.replace(/_config$/, '');
	return _dbPrefix;
}

/**
 * Read the current value of a system config setting (icms_config), e.g. 'allow_register'.
 * @param {string} name
 * @returns {string|null}
 */
export function getSystemConfig(name) {
	const rows = dbQuery(`SELECT conf_value FROM ${dbPrefix()}_config WHERE conf_name = '${name}' LIMIT 1`);
	return rows.length ? rows[0][0] : null;
}

/**
 * Set a system config setting (icms_config), e.g. toggle self-registration on/off.
 * @param {string} name
 * @param {string|number} value
 */
export function setSystemConfig(name, value) {
	dbQuery(`UPDATE ${dbPrefix()}_config SET conf_value = '${value}' WHERE conf_name = '${name}'`);
}

/**
 * Look up a user by login name. Returns { uid, level } or null.
 * @param {string} loginName
 * @returns {{uid:number, level:number}|null}
 */
export function getUserByLogin(loginName) {
	const rows = dbQuery(`SELECT uid, level FROM ${dbPrefix()}_users WHERE login_name = '${loginName}' LIMIT 1`);
	if (!rows.length) return null;
	return { uid: parseInt(rows[0][0], 10), level: parseInt(rows[0][1], 10) };
}

/**
 * Return the group ids a user belongs to.
 * @param {number} uid
 * @returns {number[]}
 */
export function getUserGroupIds(uid) {
	const rows = dbQuery(`SELECT groupid FROM ${dbPrefix()}_groups_users_link WHERE uid = ${parseInt(uid, 10)}`);
	return rows.map(r => parseInt(r[0], 10));
}

/**
 * Read the pending (email/SMS) confirmation code most recently generated for a user.
 * This is the code signup.php would have delivered; reading it here simulates the user
 * receiving it. Only non-app codes (method != TFA_APP=3) are numeric one-time codes.
 * @param {number} uid
 * @returns {string|null}
 */
export function getPendingConfirmationCode(uid) {
	const rows = dbQuery(
		`SELECT code FROM ${dbPrefix()}_tfa_codes WHERE uid = ${parseInt(uid, 10)} AND method != 3 ORDER BY created DESC, code_id DESC LIMIT 1`
	);
	return rows.length ? rows[0][0] : null;
}

/**
 * Create a throwaway user group and return its id. Used to give token tests a group to grant that
 * does not depend on any particular pre-existing groups (so the test runs in any environment).
 * @param {string} name
 * @param {boolean} isGroupTemplate Make it a template group (the kind entries-are-groups forms derive
 *                                  per-entry groups from). No user is ever a direct member of one.
 * @returns {number} the new group id
 */
export function createTestGroup(name, isGroupTemplate = false) {
	const p = dbPrefix();
	const safeName = name.replace(/'/g, "''");
	dbQuery(
		`INSERT INTO ${p}_groups (name, description, group_type, is_group_template) VALUES ('${safeName}', '', 'User', ${isGroupTemplate ? 1 : 0})`
	);
	const rows = dbQuery(`SELECT groupid FROM ${p}_groups WHERE name = '${safeName}' ORDER BY groupid DESC LIMIT 1`);
	return parseInt(rows[0][0], 10);
}

/**
 * Delete a group and any of its user memberships.
 * @param {number} groupId
 */
export function deleteTestGroup(groupId) {
	const p = dbPrefix();
	const id = parseInt(groupId, 10);
	dbQuery(`DELETE FROM ${p}_groups_users_link WHERE groupid = ${id}`);
	dbQuery(`DELETE FROM ${p}_groups WHERE groupid = ${id}`);
}

/**
 * Read a token's current use count (or null if the token no longer exists).
 * @param {string} key
 * @returns {number|null}
 */
export function getTokenUses(key) {
	const rows = dbQuery(`SELECT currentuses FROM ${dbPrefix()}_formulize_tokens WHERE tokenkey = '${key.replace(/[^A-Za-z0-9]/g, '')}' LIMIT 1`);
	return rows.length ? parseInt(rows[0][0], 10) : null;
}

/**
 * Delete a token by its key.
 * @param {string} key
 */
export function deleteToken(key) {
	dbQuery(`DELETE FROM ${dbPrefix()}_formulize_tokens WHERE tokenkey = '${key.replace(/[^A-Za-z0-9]/g, '')}'`);
}

// ============================================================================
// Appearance: the site's theme, and the Lyris theme's looks
// ----------------------------------------------------------------------------
// The suite runs on Anari. The specs that test Lyris's looks and the appearance
// editor (formulize-core/04-appearance) run after the setup and validate specs, one
// at a time, and the PHP integrity tests run after them, against the built system.
// So whatever one of those specs changes globally, it puts back in an afterAll,
// which runs whether its tests passed or failed: the site's theme (getSiteTheme /
// restoreSiteTheme), Lyris's site look (getSiteLookKey / setSiteLook), and the looks
// it made, which are all named e2e-something (deleteLooksNamed). The shipped Default
// look is never edited.
// ============================================================================

const SAFE_THEME = /^[A-Za-z0-9_-]+$/;

/**
 * The site's theme as it stands, to put back with restoreSiteTheme(): the theme pages
 * are shown in (theme_set), the theme webmasters are shown instead (theme_admin_set:
 * include/common.php switches a webmaster to it), and each user's own theme, which
 * Admin > Appearance > Settings sets to the site's theme whenever that is changed.
 * @returns {{site: string, admin: string, users: Array<[number, string]>}}
 */
export function getSiteTheme() {
	return {
		site: getSystemConfig('theme_set'),
		admin: getSystemConfig('theme_admin_set'),
		users: dbQuery(`SELECT uid, theme FROM ${dbPrefix()}_users`).map(r => [parseInt(r[0], 10), r[1] === 'NULL' ? '' : r[1]]),
	};
}

/**
 * Show the whole site in a theme, for everyone, webmasters included: what saving
 * Admin > Appearance > Settings with that theme in both of its theme choices does.
 * For the specs' own setup and teardown, where going through the page every time
 * would only add ways to fail; 04-appearance/020-lyris-theme-switch-and-restore goes through it.
 * @param {string} theme a theme's folder name, e.g. 'Lyris'
 */
export function setSiteThemeInDb(theme) {
	if (!SAFE_THEME.test(theme)) throw new Error(`Not a theme name: ${theme}`);
	setSystemConfig('theme_set', theme);
	setSystemConfig('theme_admin_set', theme);
	dbQuery(`UPDATE ${dbPrefix()}_users SET theme = '${theme}'`);
}

/**
 * Put the site's theme back as getSiteTheme() found it.
 * @param {{site: string, admin: string, users: Array<[number, string]>}} state
 */
export function restoreSiteTheme(state) {
	for (const theme of [state.site, state.admin]) {
		if (!SAFE_THEME.test(theme)) throw new Error(`Not a theme name: ${theme}`);
	}
	setSystemConfig('theme_set', state.site);
	setSystemConfig('theme_admin_set', state.admin);
	const byTheme = {};
	for (const [uid, theme] of state.users) {
		(byTheme[theme] = byTheme[theme] || []).push(uid);
	}
	for (const theme of Object.keys(byTheme)) {
		dbQuery(`UPDATE ${dbPrefix()}_users SET theme = '${sqlEscape(theme)}' WHERE uid IN (${byTheme[theme].join(',')})`);
	}
}

/**
 * Save a page of settings in the admin UI, under Settings or Appearance, or the system preferences, and wait for the
 * page to come back. The button submits a form, and the browser can begin to send it after the click is over. Going
 * anywhere else before then cancels the save. What was chosen is already showing, so checking it proves nothing until
 * the page has come back.
 * @param {import('@playwright/test').Page} page On the settings page, and loaded
 */
export async function saveAdminSettings(page) {
	await page.waitForLoadState('load');
	const whichPage = () => {
		const { pathname, searchParams } = new URL(page.url());
		return [pathname, searchParams.get('page'), searchParams.get('view')];
	};
	const saved = whichPage();
	await Promise.all([
		page.waitForEvent('load', { timeout: 60000 }),
		page.getByRole('button', { name: 'Save your changes' }).click(),
	]);
	// A save comes back to its own page with scrollx in the address. One that's refused goes to the system preferences instead.
	expect(whichPage(), 'the settings were saved').toEqual(saved);
	expect(page.url()).toMatch(/[?&]scrollx=/);
}

/**
 * Choose the site's theme, and the theme webmasters see, on Admin > Appearance > Settings, and save, the way an
 * administrator does. Saving a new site theme also moves every user, and every screen, to it, which
 * setSiteThemeInDb() doesn't do. Call it signed in as a webmaster.
 * @param {import('@playwright/test').Page} page
 * @param {string} site the theme pages are shown in (theme_set)
 * @param {string} admin the theme webmasters are shown (theme_admin_set)
 */
export async function chooseSiteThemes(page, site, admin) {
	const settingsUrl = '/modules/formulize/admin/ui.php?page=appearance&view=settings';
	await page.goto(settingsUrl);
	await page.locator('.formulize-config-settings').waitFor({ state: 'visible' });
	await page.locator('#theme_set').selectOption(site);
	await page.locator('#theme_admin_set').selectOption(admin);
	await saveAdminSettings(page);
	await page.goto(settingsUrl);
	await page.locator('.formulize-config-settings').waitFor({ state: 'visible' });
	await expect(page.locator('#theme_set')).toHaveValue(site);
	await expect(page.locator('#theme_admin_set')).toHaveValue(admin);
}

/**
 * Whether Formulize has recorded that a theme has been the site's theme: activated.lock, in the theme's appearance
 * folder. The first switch to Lyris on Appearance > Settings asks about Lyris when it hasn't.
 * @param {string} theme a theme's folder name, e.g. 'Lyris'
 * @returns {boolean}
 */
export function themeHasBeenActivated(theme) {
	if (!SAFE_THEME.test(theme)) throw new Error(`Not a theme name: ${theme}`);
	try {
		execFileSync('docker', ['exec', webContainer(), 'test', '-e', `/var/www/html/themes/${theme}/appearance/activated.lock`], { stdio: 'ignore' });
		return true;
	} catch (e) {
		return false;
	}
}

// ============================================================================
// A screen's own templates, on its Appearance tab: the Templates sub-tab, and the Variables sub-tab beside it when
// the screen has variable templates of its own (Lyris lists do, once their templates are customized)
// ============================================================================

/**
 * Whether a screen has a folder of templates of its own in a theme, templates/screens/<theme>/<sid>/, on the server,
 * or a path inside it such as 'variables'. Only reads, to check what the application did.
 * @param {string} theme a theme's folder name, e.g. 'Lyris'
 * @param {number} sid the screen
 * @param {string} [inside] a path inside the screen's folder
 * @returns {boolean}
 */
export function screenTemplateFolderExists(theme, sid, inside = '') {
	if (!SAFE_THEME.test(theme)) throw new Error(`Not a theme name: ${theme}`);
	if (inside && !/^[A-Za-z0-9_./-]+$/.test(inside)) throw new Error(`Not a path: ${inside}`);
	const path = `/var/www/html/modules/formulize/templates/screens/${theme}/${parseInt(sid, 10)}${inside ? '/' + inside : ''}`;
	try {
		execFileSync('docker', ['exec', webContainer(), 'test', '-e', path], { stdio: 'ignore' });
		return true;
	} catch (e) {
		return false;
	}
}

/**
 * Open a screen's Appearance tab on one of its sub-tabs, by name, as a link would.
 * @param {import('@playwright/test').Page} page
 * @param {{sid: number, fid: number}} screen
 * @param {string} [tab] 'templates' or 'variables'
 */
export async function openScreenTemplatesTab(page, screen, tab = 'templates') {
	await page.goto(`/modules/formulize/admin/ui.php?page=screen&fid=${screen.fid}&sid=${screen.sid}&tab=${tab}`);
	await waitForAdminPageReady(page);
}

/** The form on a screen's Templates sub-tab */
export function screenTemplatesForm(page) {
	return page.locator('form:has(input[name="formulize_admin_handler"][value$="_templates"]:not([value="screen_variable_templates"]))');
}

/** The form on a screen's Variables sub-tab */
export function variableTemplatesForm(page) {
	return page.locator('form:has(input[name="formulize_admin_handler"][value="screen_variable_templates"])');
}

/** The link to a screen's Variables sub-tab, which is only there while it has variable templates of its own */
export function variablesSubtab(page) {
	return page.locator('#formulize-screen-appearance-tabs > ul').getByRole('link', { name: 'Variables', exact: true });
}

/**
 * Show a screen's templates for a theme on its Templates tab, which makes that the theme the tab edits.
 * @param {import('@playwright/test').Page} page
 * @param {{sid: number, fid: number}} screen
 * @param {string} theme
 */
export async function showScreenTemplatesFor(page, screen, theme) {
	await openScreenTemplatesTab(page, screen);
	const picker = page.locator('select[name="screens-theme"]');
	if (await picker.inputValue() !== theme) {
		await Promise.all([page.waitForEvent('load'), picker.selectOption(theme)]);
		await openScreenTemplatesTab(page, screen);
	}
	await expect(picker).toHaveValue(theme);
}

/**
 * Give a screen its own copies of the default templates in the theme its Templates tab shows, with "Customize the
 * Templates".
 * @param {import('@playwright/test').Page} page
 * @param {{sid: number, fid: number}} screen
 */
export async function customizeScreenTemplates(page, screen) {
	await openScreenTemplatesTab(page, screen);
	const customize = page.getByRole('button', { name: 'Customize the Templates' });
	await expect(customize).toBeVisible();
	await Promise.all([page.waitForEvent('load'), customize.click()]);
	await openScreenTemplatesTab(page, screen);
	await expect(screenTemplatesForm(page).locator('.CodeMirror').first()).toBeVisible();
}

/**
 * Empty every box on a screen's Templates tab, and on its Variables tab if it has one, and save them together,
 * which puts the screen back on the default templates in the theme the Templates tab shows. Does nothing when the
 * tab already offers "Customize the Templates".
 * @param {import('@playwright/test').Page} page
 * @param {{sid: number, fid: number}} screen
 */
export async function emptyScreenTemplates(page, screen) {
	await openScreenTemplatesTab(page, screen);
	const customize = page.getByRole('button', { name: 'Customize the Templates' });
	if (await customize.isVisible()) {
		return;
	}
	for (const name of await screenTemplatesForm(page).locator('textarea.code-textarea').evaluateAll(all => all.map(box => box.name))) {
		await setCodeMirrorValue(page, `textarea[name="${name}"]`, '');
	}
	if (await variablesSubtab(page).count()) {
		await variablesSubtab(page).click();
		for (const name of await variableTemplatesForm(page).locator('textarea.code-textarea').evaluateAll(all => all.map(box => box.name))) {
			await setCodeMirrorValue(page, `textarea[name="${name}"]`, '');
		}
	}
	await saveAdminForm(page);
	await openScreenTemplatesTab(page, screen);
	await expect(customize).toBeVisible();
	await expect(variablesSubtab(page)).toHaveCount(0);
}

/**
 * Forget that a theme has been the site's theme, the way a webmaster does, by deleting activated.lock from the
 * server, so the next switch to it on Appearance > Settings asks about it again. The application has no way to do it.
 * @param {string} theme a theme's folder name, e.g. 'Lyris'
 */
export function forgetThemeActivated(theme) {
	if (!SAFE_THEME.test(theme)) throw new Error(`Not a theme name: ${theme}`);
	execFileSync('docker', ['exec', webContainer(), 'rm', '-f', `/var/www/html/themes/${theme}/appearance/activated.lock`]);
}

/**
 * Check which theme the page is shown in: Lyris's pages are a .lyris-app, Anari's a .site-layout, and each links
 * its own stylesheets.
 * @param {import('@playwright/test').Page} page
 * @param {string} theme 'Lyris' or 'Anari'
 */
export async function expectSiteTheme(page, theme) {
	await page.goto('/modules/formulize/application.php');
	const marker = { Lyris: '.lyris-app', Anari: '.site-layout' }[theme];
	if (marker) {
		await expect(page.locator(marker).first()).toBeAttached();
	}
	await expect(page.locator(`link[rel="stylesheet"][href*="/themes/${theme}/"]`).first()).toBeAttached();
	for (const other of ['Lyris', 'Anari'].filter(t => t !== theme)) {
		await expect(page.locator(`link[rel="stylesheet"][href*="/themes/${other}/"]`)).toHaveCount(0);
	}
}

/**
 * Set the stored database version on the Set Database Version page. Use it only to make a patch run again on a
 * site where every other patch has already run (see ai-context/update-patches.md).
 * @param {import('@playwright/test').Page} page
 * @param {number} version
 * @returns {Promise<number>} the version the installed code requires, as that page says it
 */
export async function setDBVersion(page, version) {
	await page.goto('/modules/formulize/admin/ui.php?op=setDBVersion');
	const required = (await page.locator('body').innerText()).match(/Version required by the code currently installed:\s*(\d+)/);
	expect(required, 'the page says what version the code requires').not.toBeNull();
	await page.locator('input[name="newDBVersion"]').fill(String(version));
	await page.getByRole('button', { name: 'Set Database Version' }).click();
	await expect(page.locator('body')).toContainText(`to ${version}.`);
	return parseInt(required[1], 10);
}

export const LYRIS_LOOKS_URL = '/modules/formulize/admin/ui.php?page=appearance&view=looks&theme=Lyris';

/**
 * Open the Looks tab (Admin > Appearance > Looks) on the Lyris theme's looks.
 * @param {object} page Playwright page
 */
export async function openLooksTab(page) {
	await page.goto(LYRIS_LOOKS_URL);
	await expect(page.locator('#looks-create')).toBeAttached();
	await expect(page.locator('table.fz-tree')).toBeVisible();
}

/**
 * A look's row on the Looks tab, found by the look's name.
 * @param {object} page Playwright page
 * @param {string} name the look's name
 */
export function lookRow(page, name) {
	return page.locator('table.fz-tree tbody tr').filter({
		has: page.locator('.formulize-looks__name strong').getByText(name, { exact: true }),
	});
}

/**
 * A look's key (its stylesheet's name, which screens and other looks know it by), read off its row:
 * each row's controls are named after it (looks-<key>-more).
 * @param {object} page Playwright page, on the Looks tab
 * @param {string} name the look's name
 * @returns {Promise<string>}
 */
export async function lookKey(page, name) {
	const target = await lookRow(page, name).locator('button[popovertarget$="-more"]').getAttribute('popovertarget');
	return target.replace(/^looks-/, '').replace(/-more$/, '');
}

/**
 * Make a Lyris look with Create new look on the Looks tab.
 * @param {object} page Playwright page
 * @param {string} name its name
 * @param {{base?: string|null, size?: string}} [opts] base: the key of the look to base it on, or '' for
 *   no base look; left as the dialog has it (Default) when null. size: 'standard', 'compact' or
 *   'comfortable', or '' for the same as its base.
 * @returns {Promise<string>} the new look's key
 */
export async function createLook(page, name, opts = {}) {
	const { base = null, size = '' } = opts;
	await openLooksTab(page);
	await page.getByRole('button', { name: 'Create new look', exact: true }).click();
	const dialog = page.locator('#looks-create');
	await expect(dialog).toBeVisible();
	await dialog.locator('#looks-create-name').fill(name);
	if (base !== null) {
		await dialog.locator('#looks-create-base').selectOption(base);
	}
	if (size) {
		await dialog.locator(`input[name="size"][value="${size}"]`).check();
	}
	await dialog.getByRole('button', { name: 'Create look', exact: true }).click();
	await expect(page.locator('.fz-callout--success')).toHaveText(`Created ${name}.`);
	return lookKey(page, name);
}

/**
 * Open one of a look's dialogs from its row's ⋯ menu (Duplicate, Rename, Change base, Set as site look,
 * Delete, Create look based on this), and return the dialog.
 * @param {object} page Playwright page, on the Looks tab
 * @param {string} name the look's name
 * @param {string} item the menu item's text
 */
export async function openLookMenuItem(page, name, item) {
	const row = lookRow(page, name);
	await row.getByRole('button', { name: `More for ${name}` }).click();
	const menu = row.locator('.fz-menu[id$="-more"]');
	await expect(menu).toBeVisible();
	const button = menu.getByRole('button', { name: item, exact: true });
	const target = await button.getAttribute('commandfor');
	await button.click();
	const dialog = page.locator(`dialog#${target}`);
	await expect(dialog).toBeVisible();
	return dialog;
}

/**
 * The key of the Lyris look the site uses: the row with the Site look badge.
 * @param {object} page Playwright page
 * @returns {Promise<string>}
 */
export async function getSiteLookKey(page) {
	await openLooksTab(page);
	const target = await page.locator('tr.formulize-looks__site button[popovertarget$="-more"]').getAttribute('popovertarget');
	return target.replace(/^looks-/, '').replace(/-more$/, '');
}

/**
 * Make a Lyris look the site look, with Change site look on the Looks tab.
 * @param {object} page Playwright page
 * @param {string} key the look's key
 */
export async function setSiteLook(page, key) {
	if (await getSiteLookKey(page) === key) {
		return;
	}
	await page.locator('#looks-site-button').click();
	const dialog = page.locator('#looks-site');
	await expect(dialog).toBeVisible();
	await dialog.locator(`input[name="look"][value="${key}"]`).check();
	await dialog.getByRole('button', { name: 'Set as site look', exact: true }).click();
	await expect(page.locator('.fz-callout--success')).toContainText('is now the site look');
	expect(await getSiteLookKey(page)).toBe(key);
}

/**
 * Delete every Lyris look whose name starts with a prefix, through the Looks tab, the looks based on
 * another before it, and let go of any screen still set to one (a look deleted while Lyris isn't the
 * site's theme keeps its screens' setting). For cleaning up after a spec: call it in an afterAll, after
 * putting the site look back.
 * @param {object} page Playwright page
 * @param {string} prefix e.g. 'e2e-'
 */
export async function deleteLooksNamed(page, prefix) {
	for (let attempt = 0; attempt < 30; attempt++) {
		await openLooksTab(page);
		// the deepest of them in the tree first: nothing is based on it
		const looks = await page.locator('table.fz-tree tbody tr').evaluateAll((rows, prefix) => rows.map(row => ({
			name: row.querySelector('.formulize-looks__name strong').textContent,
			depth: parseInt(row.querySelector('.fz-tree__cell').style.getPropertyValue('--fz-depth'), 10) || 0,
		})).filter(look => look.name.startsWith(prefix)).sort((a, b) => b.depth - a.depth), prefix);
		if (!looks.length) {
			break;
		}
		const dialog = await openLookMenuItem(page, looks[0].name, 'Delete');
		await dialog.getByRole('button', { name: 'Delete look', exact: true }).click();
		await expect(page.locator('.fz-callout--success')).toHaveText(`Deleted ${looks[0].name}.`);
	}
	dbQuery(`UPDATE ${dbPrefix()}_formulize_screen SET look = '' WHERE look LIKE '${sqlEscape(prefix)}%'`);
}

/**
 * Read a Lyris look's stylesheet, as the site serves it: the record of the look at the top (its name,
 * base and what it changes itself), and the whole file. Null when the look has no stylesheet.
 * @param {object} page Playwright page
 * @param {string} key the look's key
 * @returns {Promise<{record: Object<string, string>, css: string}|null>}
 */
export async function readLookFile(page, key) {
	const response = await page.request.get(`/themes/Lyris/appearance/looks/${key}.css?e2e=${Date.now()}`);
	if (response.status() === 404) {
		return null;
	}
	expect(response.ok()).toBeTruthy();
	const css = await response.text();
	const block = css.split('BEGIN FORMULIZE APPEARANCE LOOK')[1].split('END FORMULIZE APPEARANCE LOOK')[0];
	const record = {};
	for (const line of block.split('\n').slice(1)) {
		const match = line.match(/^\s*\*\s*([a-z_]+):\s?(.*)$/);
		if (match) {
			record[match[1]] = match[2];
		}
	}
	return { record, css };
}

/**
 * Open the appearance editor on a Lyris look, and wait until the preview is showing the look: the editor
 * sets every part's setting on the preview's root element once the preview has loaded.
 * @param {object} page Playwright page
 * @param {string} key the look's key
 * @param {string} [mode] 'simple' or 'advanced'
 */
export async function openAppearanceEditor(page, key, mode = 'simple') {
	await page.goto(`/modules/formulize/appearance_editor.php?theme=Lyris&look=${encodeURIComponent(key)}&mode=${mode}`);
	await expect(page.frameLocator('#formulize-editor-frame').locator('html')).toHaveAttribute('style', /--fz-control-height/);
	await expect(page.locator('#formulize-editor-insp-head h2')).toBeVisible();
}

/**
 * Save the look open in the appearance editor, and wait for the note saying it was saved.
 * @param {object} page Playwright page
 * @param {string} name the look's name
 */
export async function saveAppearanceEditor(page, name) {
	const save = page.locator('#formulize-editor-save');
	await expect(save).toBeEnabled();
	await save.click();
	await expect(page.locator('.formulize-editor__toast[role="status"]')).toContainText(`Saved ${name}.`);
	await expect(save).toHaveText('Save');
	await expect(save).toBeDisabled();
}

/**
 * Rename an element's handle in its settings, the way a webmaster does, and wait until the new handle is stored.
 * When the rename leaves places that still name the old handle, or the handle asked for is one Formulize keeps for
 * itself, the save says so in a dialog, which this reads and closes, the way a person does.
 * The caller must be logged in as a webmaster.
 * @param {import('@playwright/test').Page} page
 * @param {string} oldHandle
 * @param {string} newHandle
 * @param {string} storedHandle - The handle the element ends up with, when it is not the one asked for.
 * @returns {Promise<string|null>} What the dialog said, or null when there was none
 */
export async function renameElementHandle(page, oldHandle, newHandle, storedHandle = newHandle) {
	const [eleId, fid] = dbQuery(`SELECT ele_id, id_form FROM ${dbPrefix()}_formulize WHERE ele_handle = '${sqlEscape(oldHandle)}'`)[0];
	const apps = dbQuery(`SELECT appid FROM ${dbPrefix()}_formulize_application_form_link WHERE fid = ${fid}`);
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=${eleId}&fid=${fid}&aid=${apps.length ? apps[0][0] : 0}`);
	await waitForAdminPageReady(page);
	await page.locator('input[name="elements-ele_handle"]').fill(newHandle);
	await saveAdminForm(page);
	await expect.poll(() => dbQuery(`SELECT ele_handle FROM ${dbPrefix()}_formulize WHERE ele_id = ${eleId}`)[0][0], { timeout: 30000 }).toBe(storedHandle);
	// the dialog is opened by the save's response, so it is there by the time the save has finished
	const notice = page.locator('#elementHandleNotice');
	if (await notice.count() === 0) {
		return null;
	}
	await expect(notice).toBeVisible();
	const said = await notice.innerText();
	await page.locator('.ui-dialog').filter({ has: notice }).getByRole('button', { name: 'OK' }).click();
	await expect(notice).toHaveCount(0);
	return said;
}

/**
 * An element's id, by its handle.
 * @param {string} handle
 * @returns {string}
 */
export function elementId(handle) {
	return dbQuery(`SELECT ele_id FROM ${dbPrefix()}_formulize WHERE ele_handle = '${sqlEscape(handle)}'`)[0][0];
}

/**
 * Open an element's page in the admin UI, by its handle, and go to one of its tabs.
 * @param {import('@playwright/test').Page} page
 * @param {string} handle - The element's handle
 * @param {string} tab - The tab's name, ie: 'Options' or 'Display Settings'
 */
export async function openElementSettings(page, handle, tab) {
	const eleId = elementId(handle);
	const fid = dbQuery(`SELECT id_form FROM ${dbPrefix()}_formulize WHERE ele_id = ${eleId}`)[0][0];
	const aid = dbQuery(`SELECT appid FROM ${dbPrefix()}_formulize_application_form_link WHERE fid = ${fid}`)[0][0];
	await page.goto(`/modules/formulize/admin/ui.php?page=element&ele_id=${eleId}&fid=${fid}&aid=${aid}`);
	await waitForAdminPageReady(page);
	await page.getByRole('link', { name: tab, exact: true }).click();
}

/**
 * Remove every condition in a filter box, the way a webmaster does, with each condition's X, which saves and reloads the page.
 * @param {import('@playwright/test').Page} page
 * @param {function} open - Goes to the page the box is on, ie: page => openElementSettings(page, handle, 'Display Settings')
 * @param {string} deleteLinks - A selector for the conditions' Xs, ie: '#displayfilter > a.conditionsdelete'
 */
export async function removeConditions(page, open, deleteLinks) {
	await open(page);
	while (await page.locator(deleteLinks).count() > 0) {
		// The click has its own timeout, shorter than the navigation's, so a click that can't land fails with the reason
		// Playwright gives, ie: another element intercepts it, rather than with the navigation that never came
		await Promise.all([
			page.waitForNavigation({ waitUntil: 'load', timeout: 120000 }),
			page.locator(deleteLinks).first().click({ timeout: 30000 }),
		]);
		await waitForAdminPageReady(page);
		await open(page);
	}
}

/**
 * Open the Artifact origins map screen (015), found by its handle, and wait for its pins to stop moving.
 * @param {import('@playwright/test').Page} page
 */
export async function openArtifactOriginsMap(page) {
	const sid = dbQuery(`SELECT sid FROM ${dbPrefix()}_formulize_screen WHERE screen_handle = 'artifact_origins'`)[0][0];
	await page.goto(`/modules/formulize/index.php?sid=${sid}`);
	await waitForMapToSettle(page);
}

/**
 * Search the Artifact origins map by short name, the way a person does: type in the box and press Enter, which
 * reloads the screen.
 * @param {import('@playwright/test').Page} page
 * @param {string} term
 */
export async function searchArtifactOriginsMap(page, term) {
	const box = page.locator('input[name^="search_"]').first();
	await box.fill(term);
	await Promise.all([page.waitForEvent('load'), box.press('Enter')]);
	await waitForMapToSettle(page);
}

/**
 * The map fits itself to its pins once the page is shown, which moves every pin, so wait until the first pin stays
 * where it is before anything is clicked.
 * @param {import('@playwright/test').Page} page
 */
export async function waitForMapToSettle(page) {
	await expect(page.locator('.leaflet-container')).toBeVisible();
	const pin = page.locator('img.leaflet-marker-icon').first();
	await expect(pin).toBeVisible();
	let last = null;
	await expect.poll(async () => {
		const box = await pin.boundingBox();
		const where = box ? `${Math.round(box.x)},${Math.round(box.y)}` : '';
		const settled = where !== '' && where === last;
		last = where;
		return settled;
	}, { intervals: [500], timeout: 20000 }).toBe(true);
}

// The artifacts 020 gives a place of origin. Validate specs that copy an artifact add pins of their own, so the
// map is checked for these rather than for a count.
export const ARTIFACTS_WITH_ORIGINS = ['Roman Coin', 'Persian necklace', 'Chinese Sword', 'Egyptian Chariot', 'Babylonian Spoon',
	'Florentine Book', 'French Musket', 'Japanese Coin', 'American Bicycle', 'Polynesian Canoe', 'Viking Silver Armband'];

/**
 * What the Artifact origins map shows: a pin for each of the artifacts 020 gave a place of origin, and the Roman
 * coin's popup with its name and description.
 * @param {import('@playwright/test').Page} page
 */
export async function expectArtifactOriginsMap(page) {
	for (const name of ARTIFACTS_WITH_ORIGINS) {
		await expect(page.locator(`img.leaflet-marker-icon[title="${name}"]`)).toHaveCount(1);
	}
	await page.locator('img.leaflet-marker-icon[title="Roman Coin"]').click();
	await expect(page.locator('.leaflet-popup-content')).toContainText('Roman Coin');
	await expect(page.locator('.leaflet-popup-content')).toContainText('A very lovely Roman Coin.');
}

/**
 * Save the list as it is as a new view, the way a person does: "Save view" opens a window that asks for a name in a
 * dialog, then closes itself and has the list save the view.
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 * @param {string[]} publishTo - The names of the groups to publish it to, if any
 */
export async function saveCurrentViewAs(page, name, publishTo = []) {
	const popupPromise = page.context().waitForEvent('page');
	await clickListAction(page, 'Save view');
	const popup = await popupPromise;
	await popup.waitForLoadState();
	if (publishTo.length) {
		await popup.locator('select[name="pubgrouplist[]"]').selectOption(publishTo.map(label => ({ label })));
	}
	popup.once('dialog', dialog => dialog.accept(name));
	const closed = popup.waitForEvent('close');
	closed.catch(() => {});
	try {
		await popup.getByRole('button', { name: 'Save the current view settings with these options' }).click({ noWaitAfter: true });
	} catch (error) {
		if (!popup.isClosed()) throw error;
	}
	await closed;
	// the view is saved when the list reloads, which it then shows the view in
	await expect(currentViewName(page)).toHaveText(new RegExp(name));
}

/**
 * Load one of the current user's saved views from the list's view menu, which reloads the list with it.
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 */
export async function loadSavedView(page, name) {
	await expect(page.getByText('Showing entries: 1 to')).toBeVisible();
	if (ON_LYRIS) {
		// Lyris lists the views in a menu, which its view switcher, beside the list's title, opens
		await page.locator('#lyris-view-toggle').click();
		const view = page.locator('#lyris-view-panel').getByRole('button', { name }).first();
		await expect(view).toBeVisible();
		await Promise.all([page.waitForEvent('load'), view.click()]);
	} else {
		const views = page.locator('select[name="currentview"]');
		const value = await views.locator('option', { hasText: name }).first().getAttribute('value');
		await Promise.all([page.waitForEvent('load'), views.selectOption(value)]);
	}
	await expect(currentViewName(page)).toHaveText(new RegExp(name));
}

/**
 * What the "Coins by name" saved view (020) shows: the two coins, by name, with its search in the Short name box.
 * @param {import('@playwright/test').Page} page
 */
export async function expectCoinsByName(page) {
	const rows = page.getByRole('row', { name: 'Check this box to select/unselect this entry.' });
	await expect(rows).toHaveCount(2);
	await expect(rows.nth(0)).toContainText('Japanese Coin');
	await expect(rows.nth(1)).toContainText('Roman Coin');
	await expect(page.locator('input[name^="search_"]').filter({ has: page.locator('xpath=self::*[@value="coin"]') })).toHaveCount(1);
}

/**
 * What the "Artifact origins list" saved view (020) shows: Latitude and Longitude columns, with the Roman coin's
 * place of origin.
 * @param {import('@playwright/test').Page} page
 */
export async function expectArtifactOriginsList(page) {
	await expect(page.getByRole('link', { name: 'Latitude' })).toBeVisible();
	await expect(page.getByRole('link', { name: 'Longitude' })).toBeVisible();
	await expect(page.getByRole('row', { name: /Roman Coin/ })).toContainText('41.9028');
}
