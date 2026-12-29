/**
 * Formulize right slide-out drawer — the shared component.
 *
 * See ai-context/drawer.md.
 *
 * This is the drawer mechanism itself: the markup, the open/close/resize
 * interaction, the fetch-and-inject of server-rendered form fragments, the
 * multi-page paging, the subform drill-down, the save round trip, and the
 * list-view wiring that makes a list's edit icon open an entry here instead of
 * navigating away. It is theme independent — every theme gets the same drawer,
 * and a theme that does nothing at all still gets a working, presentable one
 * from the base skin in templates/css/formulize.css.
 *
 * What a theme owns is the skin: colour, typography, shadows, the metrics of
 * the header/footer, and how its own form styling lands inside
 * `.formulize-drawer__body`. Everything a theme needs to hook is a class on the
 * markup built below, plus the CSS custom properties declared on
 * `.formulize-drawer` in the base stylesheet.
 *
 * The markup is created lazily, the first time something asks the drawer to
 * open, so a page that never uses it carries no extra DOM and no theme has to
 * add anything to its template to "support" the drawer.
 *
 * Public API (window.formulize.drawer):
 *   open({ title, html, footerHtml })  - show arbitrary content
 *   openEntry({ fid, frid, sid, entryId, title }) - load a Formulize entry form
 *   openNewEntry({ fid, sid, startingValues, onClosed })
 *                                      - show the form for a new entry over whatever is showing, on the page or
 *                                        in the drawer, and then go back to that as it was. startingValues say
 *                                        where the values the entry starts with come from, such as
 *                                        { source: 'map', id: <map screen>, lat, lng }, and the server works the
 *                                        values out (see formulize_startingValuesForNewEntry() in functions.php).
 *                                        onClosed is called with the id of the new entry, or nothing if it
 *                                        wasn't saved.
 *   openAI()                           - show the embedded AI assistant
 *   openPopup(url)                     - show a list's popup page, such as Change columns, where there
 *                                        are no popup windows (see formulizeOpenWindow in formulize-app.js)
 *   close()                            - close whichever panel is showing
 *   saveEntry()                        - save the loaded entry form and leave it
 *   subformAction(action, args)        - called by the elements-only endpoint's
 *                                        subform stubs (add/edit/delete/clone)
 *   save()                             - save the form and stay on it, as its Save button does.
 *                                        For an element that submits the form itself, as the 2FA
 *                                        element does.
 *   retryAfterValueCheck()             - called by formulize_xhr_return() when the server
 *                                        answers a check validation was waiting on
 *   initListView({ fid, frid, editDestination })
 *                                      - wire a list of entries to the drawer
 *   isOpen()                           - is a drawer panel currently showing?
 *
 * Host hooks (window.formulize.*):
 *   onEntrySaved()                     - a top-level entry was saved and the drawer closed
 *   onDrawerClosed()                   - the drawer session ended (saved or cancelled);
 *                                        fires once, then is cleared
 */
(function () {
    'use strict';

    window.formulize = window.formulize || {};
    if (window.formulize.drawer) { return; } // already initialised on this page

    // ---- Configuration ---------------------------------------------------------

    // Where forms are loaded from. Writes go to the addresses each form carries instead; see
    // writeAddress and saveAddress.
    var ENDPOINT      = '/modules/formulize/include/formdisplay-elementsonly.php';
    var FORM_NAME     = 'formulize_drawer';
    // drawer=1 makes the AI page render as a bare fragment (no theme, no header/footer)
    var AI_ENDPOINT   = '/ai/?drawer=1';

    // Where this site lives. Derived from this script's own src so the drawer works
    // in any theme without the theme having to publish XOOPS_URL for it; the
    // window.formulize.xoopsUrl fallback covers a host that inlines this file.
    var moduleBase = (function () {
        var src = (document.currentScript && document.currentScript.src) || '';
        var marker = '/modules/formulize/include/js/drawer.js';
        var cut = src.indexOf(marker);
        if (cut !== -1) { return src.slice(0, cut); }
        return (window.formulize && window.formulize.xoopsUrl) || '';
    }());

    // UI strings. English by default; a host can localise by publishing
    // window.formulize.drawerStrings (PHP does exactly that from the language files).
    // Merged lazily, on first use, so the host's script tag can come after this file.
    var DEFAULT_STRINGS = {
        save:            'Save',
        cancel:          'Cancel',
        back:            'Back',
        close:           'Close panel',
        loading:         'Loading…',
        loadFailed:      'Could not load form.',
        aiLoadFailed:    'Could not load the AI assistant.',
        aiTitle:         'AI Assistant',
        detailPanel:     'Detail panel',
        noChanges:       'No changes to save.',
        discardChanges:  'Discard unsaved changes to this entry?',
        confirmDelete:   'Are you sure you want to delete the checked entries?',
        confirmDuplicate:'Are you sure you want to duplicate the checked entries?',
        page:            'Page',
        of:              'of',
        formPages:       'Form pages',
        fixPageErrors:   'Please complete the required fields on this page first.'
    };

    var mergedStrings = null;
    function S() {
        if (!mergedStrings) {
            mergedStrings = Object.assign({}, DEFAULT_STRINGS, window.formulize.drawerStrings || {});
        }
        return mergedStrings;
    }

    // Drag-resize limits. MIN_WIDTH and the 92vw cap mirror the min-width/max-width
    // declared on .formulize-drawer in the base stylesheet.
    var MIN_WIDTH        = 390;
    var MOBILE_BREAKPOINT = 768;
    var AI_DEFAULT_WIDTH = '640px'; // chat needs more room than the entry-form default
    var POPUP_DEFAULT_WIDTH = '640px'; // and so do the popups
    var WIDTH_STORAGE_KEY    = 'formulize-drawer-width'; // the width last set for any form screen
    var SCREEN_WIDTH_STORAGE_KEY_PREFIX = 'formulize-drawer-width-screen-'; // and for each one, by sid
    // The panels that aren't entry forms each have a width of their own
    var PANEL_WIDTHS = {
        ai:    { key: 'formulize-drawer-width-ai', initial: AI_DEFAULT_WIDTH },
        popup: { key: 'formulize-drawer-width-popup', initial: POPUP_DEFAULT_WIDTH }
    };

    // ---- DOM -------------------------------------------------------------------

    var drawer = null, scrim = null, titleEl = null, bodyEl = null, aiBodyEl = null, popupBodyEl = null,
        footEl = null, backBtn = null, closeBtn = null, resizeHandle = null, tabsEl = null,
        busyEl = null;

    var ICON_BACK  = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>';
    var ICON_CLOSE = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

    // Build the drawer once, on first use. Themes skin what this produces; nothing
    // here is theme specific, which is the point — no theme template has to carry
    // drawer markup for the drawer to exist.
    function ensureDom() {
        if (drawer) { return true; }
        if (!document.body) { return false; }

        scrim = document.createElement('div');
        scrim.className = 'formulize-drawer-scrim';
        scrim.setAttribute('aria-hidden', 'true');
        scrim.hidden = true;

        drawer = document.createElement('aside');
        drawer.className = 'formulize-drawer';
        drawer.id = 'formulize-drawer';
        drawer.setAttribute('role', 'dialog');
        drawer.setAttribute('aria-modal', 'true');
        drawer.setAttribute('aria-label', S().detailPanel);
        drawer.hidden = true;
        drawer.innerHTML =
            '<div class="formulize-drawer__resize-handle"></div>' +
            '<div class="formulize-drawer__head">' +
                '<button type="button" class="formulize-drawer__btn formulize-drawer__btn--ghost formulize-drawer__btn--icon formulize-drawer__back" aria-label="' + escapeAttr(S().back) + '" hidden>' + ICON_BACK + '</button>' +
                '<span class="formulize-drawer__title"></span>' +
                '<div class="formulize-drawer__spacer"></div>' +
                '<button type="button" class="formulize-drawer__btn formulize-drawer__btn--ghost formulize-drawer__btn--icon formulize-drawer__close" aria-label="' + escapeAttr(S().close) + '">' + ICON_CLOSE + '</button>' +
            '</div>' +
            // The multi-page tab strip, mirroring the full screen form's tabs. It lives
            // here rather than in a theme's screen template because it is chrome around
            // the form, not part of it: the templates render inside __body and inside the
            // posted <form>, so tabs emitted there would scroll away with the fields and
            // be submitted with them. Built by renderPageTabs; hidden when the screen is
            // not configured for tabs, or the form has only one page.
            '<nav class="formulize-drawer__tabs" aria-label="' + escapeAttr(S().formPages) + '" hidden></nav>' +
            '<div class="formulize-drawer__body fz-content"></div>' +
            // The AI assistant gets its own body so viewing an entry doesn't destroy
            // the conversation: both panels persist, and the drawer shows one or the other.
            '<div class="formulize-drawer__body formulize-drawer__body--ai" hidden></div>' +
            // So do the list popups, so one opened over an entry leaves the entry as it was
            '<div class="formulize-drawer__body formulize-drawer__body--popup" hidden></div>' +
            '<div class="formulize-drawer__foot"></div>' +
            // Formulize's saving or working animation, shown over the faded form while the
            // drawer waits on the server (see showDrawerBusy). Full screen these are
            // #savingmessage and #workingmessage; the drawer saves and loads over XHR and so
            // needs its own copy of the same assets in its own chrome.
            '<div class="formulize-drawer__busy" aria-hidden="true"></div>';

        document.body.appendChild(scrim);
        document.body.appendChild(drawer);

        titleEl      = drawer.querySelector('.formulize-drawer__title');
        bodyEl       = drawer.querySelector('.formulize-drawer__body:not(.formulize-drawer__body--ai):not(.formulize-drawer__body--popup)');
        aiBodyEl     = drawer.querySelector('.formulize-drawer__body--ai');
        popupBodyEl  = drawer.querySelector('.formulize-drawer__body--popup');
        footEl       = drawer.querySelector('.formulize-drawer__foot');
        tabsEl       = drawer.querySelector('.formulize-drawer__tabs');
        backBtn      = drawer.querySelector('.formulize-drawer__back');
        closeBtn     = drawer.querySelector('.formulize-drawer__close');
        resizeHandle = drawer.querySelector('.formulize-drawer__resize-handle');
        busyEl       = drawer.querySelector('.formulize-drawer__busy');

        closeBtn.addEventListener('click', closeCurrentDrawer);
        backBtn.addEventListener('click', handleBack);
        scrim.addEventListener('click', closeCurrentDrawer);
        initResize();
        applyStoredDrawerWidth();
        window.addEventListener('resize', applyStoredDrawerWidth);
        return true;
    }

    function escapeAttr(s) {
        return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    // ---- Width -----------------------------------------------------------------

    // What the drawer is currently showing: 'entry' (a Formulize entry form, the
    // common case), 'ai' (the embedded AI assistant) or 'popup' (a list's popup page). Each
    // has its own body element and they never share state.
    var drawerMode = 'entry';

    var isMobileDrawer  = function () { return window.innerWidth <= MOBILE_BREAKPOINT; };
    var maxDrawerWidth  = function () { return window.innerWidth * 0.92; };
    // The form screen the drawer is showing: the one the endpoint last rendered, or until
    // it has, the one asked for. Empty when neither is known, as when a subform opens an
    // entry and the endpoint works out the screen.
    var currentScreenId = '';
    function displayedScreenId() {
        if (currentScreenId) { return String(currentScreenId); }
        return (currentFrame && currentFrame.params && currentFrame.params.sid) ? String(currentFrame.params.sid) : '';
    }

    function readStoredWidth(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    // The remembered width for what the drawer is showing. The chat has its own. A form
    // screen has one of its own once the user has set one for it, and otherwise takes the
    // width last set for any form screen.
    function storedDrawerWidth() {
        if (PANEL_WIDTHS[drawerMode]) { return readStoredWidth(PANEL_WIDTHS[drawerMode].key); }
        var sid = displayedScreenId();
        return (sid && readStoredWidth(SCREEN_WIDTH_STORAGE_KEY_PREFIX + sid)) || readStoredWidth(WIDTH_STORAGE_KEY);
    }

    // Remember a width the user has dragged the drawer to: for the chat, or for the form
    // screen being shown and as the last width set for any form screen.
    function storeDrawerWidth(width) {
        try {
            if (PANEL_WIDTHS[drawerMode]) {
                localStorage.setItem(PANEL_WIDTHS[drawerMode].key, width);
                return;
            }
            localStorage.setItem(WIDTH_STORAGE_KEY, width);
            var sid = displayedScreenId();
            if (sid) { localStorage.setItem(SCREEN_WIDTH_STORAGE_KEY_PREFIX + sid, width); }
        } catch (e) { /* ignore */ }
    }

    // Persist the user's drag-resized width across reloads. Desktop only — below the
    // breakpoint the drawer is full-width and must not carry a stale inline width
    // into that layout. The chat and each form screen remember their own widths, so
    // resizing one never moves another (see storedDrawerWidth).
    function applyStoredDrawerWidth() {
        if (!drawer) { return; }
        if (isMobileDrawer()) {
            drawer.style.width = '';
            return;
        }
        var saved = storedDrawerWidth();
        if (saved) {
            // A remembered width always wins over the default, but never takes the
            // drawer below the minimum — a value stored before the minimum was
            // raised would otherwise fight the stylesheet's min-width (issue #124).
            drawer.style.width = Math.max(parseFloat(saved) || MIN_WIDTH, MIN_WIDTH) + 'px';
        } else if (PANEL_WIDTHS[drawerMode]) {
            drawer.style.width = PANEL_WIDTHS[drawerMode].initial;
        } else {
            drawer.style.width = ''; // fall back to the stylesheet's default
        }
    }

    // Drag-resize via the visible handle on the drawer's left edge. (Native CSS
    // `resize` was tried and dropped — its hit target is a near-invisible corner icon
    // flush against the viewport edge, and can sit underneath other fixed chrome.)
    function initResize() {
        var startX = 0;
        var startWidth = 0;

        function onMove(e) {
            var delta = startX - e.clientX; // dragging toward screen center widens the drawer
            var width = Math.min(Math.max(startWidth + delta, MIN_WIDTH), maxDrawerWidth());
            drawer.style.width = width + 'px';
        }

        function onUp() {
            document.removeEventListener('pointermove', onMove);
            document.removeEventListener('pointerup', onUp);
            resizeHandle.classList.remove('formulize-drawer__resize-handle--active');
            document.body.style.removeProperty('cursor');
            document.body.style.removeProperty('user-select');
            storeDrawerWidth(drawer.style.width);
        }

        resizeHandle.addEventListener('pointerdown', function (e) {
            if (isMobileDrawer()) { return; }
            e.preventDefault();
            resizeHandle.setPointerCapture(e.pointerId); // or a popup's frame takes the moves made over it
            startX = e.clientX;
            startWidth = drawer.getBoundingClientRect().width;
            resizeHandle.classList.add('formulize-drawer__resize-handle--active');
            document.body.style.cursor = 'ew-resize';
            document.body.style.userSelect = 'none';
            document.addEventListener('pointermove', onMove);
            document.addEventListener('pointerup', onUp);
        });
    }

    // ---- Open / close ----------------------------------------------------------

    // Show one of the body panels and set the mode. The hidden panel keeps its
    // DOM, which is the whole point for AI: an in-progress conversation survives a
    // detour through an entry form.
    function setDrawerMode(mode) {
        drawerMode = mode;
        if (bodyEl)      { bodyEl.hidden      = (mode !== 'entry'); }
        if (aiBodyEl)    { aiBodyEl.hidden    = (mode !== 'ai'); }
        if (popupBodyEl) { popupBodyEl.hidden = (mode !== 'popup'); }
        if (tabsEl && mode !== 'entry') { tabsEl.hidden = true; } // only an entry form has pages

        applyStoredDrawerWidth(); // each mode has its own remembered width
    }

    function revealDrawer() {
        drawer.hidden = false;
        scrim.hidden = false;
        document.documentElement.style.overflow = 'hidden';
    }

    function openDrawer(opts) {
        if (!ensureDom()) { return; }
        opts = opts || {};
        currentScreenId = ''; // until an entry's screen is rendered, its width is the one for the screen asked for
        setDrawerMode('entry');
        layoutHeader(null); // static content has no header template; an entry applies its own once open
        titleEl.textContent = opts.title || '';
        bodyEl.innerHTML = opts.html || '';
        footEl.innerHTML = opts.footerHtml || '';
        if (tabsEl) { tabsEl.hidden = true; } // static content has no paging metadata
        revealDrawer();
    }

    // Is a drawer panel currently showing? Hosts use this to tell "the user is acting
    // inside the drawer" from "the user is acting on the page behind it" — see the
    // subform stubs in formdisplay-elementsonly.php.
    function drawerIsOpen() {
        return !!(drawer && !drawer.hidden);
    }

    function closeDrawer() {
        if (!drawer) { return; }
        hideDrawerBusy();
        stopHoldingScroll();
        forgetWaitingAction();
        drawer.hidden = true;
        scrim.hidden = true;
        document.documentElement.style.overflow = '';
    }

    // ---- Entry form state ------------------------------------------------------

    // Paging state for the currently loaded entry form. Populated from the
    // formulize-multipage-nav metadata the endpoint emits; null for single-page forms.
    var currentEntryNav = null;

    // formulize-form-buttons metadata the endpoint emits: which form buttons this screen is
    // configured to present, and what each is called. It is the server's answer, made by
    // the same code that builds the full screen form's button tray, so the drawer never
    // decides for itself which buttons exist or what they say.
    var currentEntryButtons = null;

    // formulize-drawer-templates the endpoint emits: the theme's header and footer templates
    // for the loaded entry form. entryHeaderTemplate keeps the last header template seen, so
    // the header is laid out by it from the moment an entry is opened, not only once it loads.
    var currentDrawerTemplates = null;
    var entryHeaderTemplate = null;

    // Whether any data has changed since this drawer session opened, as the server reports
    // it after each request: the endpoint in its drawer metadata, readelements.php in the
    // X-Formulize-Data-Changed header. Only then is the list behind the drawer refreshed
    // when it closes. A save that changes nothing, because the values are what was already
    // stored, doesn't count, and neither does a request that sent no data.
    var dataChangedDuringSession = false;

    // Subform drill-down state: the drawer shows one entry at a time, but a subform
    // element lets the user descend into a sub entry (and its subs, recursively).
    // currentFrame describes the entry loaded now; drawerStack holds its ancestors,
    // deepest last, so Back can restore each parent (re-fetched, so subform tables
    // reflect edits made below them).
    // frame: { params: {sid, fid, frid, entryId, subformElementId, entryFid, entryFrid}, page, title, startingValues }
    // entryFid/entryFrid name the form and relationship entryId belongs to, when that may
    // not be the screen's form (an entry picked in a list); they only last until the first load.
    // startingValues are for a new entry that opens with values filled in (see openNewEntryOver): the
    // names and values to send with each load of its form, until it's saved.
    var drawerStack = [];
    var currentFrame = null;

    // Read the paging metadata emitted by the endpoint (null when absent, i.e. a
    // plain single-page form screen).
    function readNavMeta() {
        if (!bodyEl) { return null; }
        var el = bodyEl.querySelector('script.formulize-multipage-nav');
        if (!el) { return null; }
        try { return JSON.parse(el.textContent); } catch (e) { return null; }
    }

    // Read the metadata the endpoint emits alongside each form (title, rendered
    // fid/entryId, and — for the subform add flow — the resolved parent entry id).
    function readDrawerMeta() {
        if (!bodyEl) { return null; }
        var el = bodyEl.querySelector('script.formulize-drawer-meta');
        if (!el) { return null; }
        try { return JSON.parse(el.textContent); } catch (e) { return null; }
    }

    // Read the form-button metadata the endpoint emits (null when absent).
    function readButtonMeta() {
        if (!bodyEl) { return null; }
        var el = bodyEl.querySelector('script.formulize-form-buttons');
        if (!el) { return null; }
        try { return JSON.parse(el.textContent); } catch (e) { return null; }
    }

    // Read the theme's header and footer templates the endpoint emits with each form,
    // as {header, footer} markup with placeholders for the controls (null when absent).
    function readDrawerTemplates() {
        if (!bodyEl) { return null; }
        var el = bodyEl.querySelector('script.formulize-drawer-templates');
        if (!el) { return null; }
        try { return JSON.parse(el.textContent) || null; } catch (e) { return null; }
    }

    // Lay out the header: by the header template when one is given, which is only ever
    // while the drawer is showing an entry form, otherwise in the drawer's built in layout
    // (the AI assistant, static content, an entry that could not be shown). The header's
    // controls are built once, in ensureDom, and only moved here, so they keep their
    // handlers. Back and close are always kept, so there is always a way out.
    var currentHeaderTemplate = null;

    function layoutHeader(template) {
        template = template || null;
        if (!drawer || template === currentHeaderTemplate) { return; }
        currentHeaderTemplate = template;
        var headEl = drawer.querySelector('.formulize-drawer__head');
        if (template) {
            var placed = fillTemplate(headEl, template, { back: backBtn, title: titleEl, close: closeBtn });
            if (!placed.back) { headEl.appendChild(backBtn); }
            if (!placed.close) { headEl.appendChild(closeBtn); }
            return;
        }
        var spacer = document.createElement('div');
        spacer.className = 'formulize-drawer__spacer';
        headEl.innerHTML = '';
        [backBtn, titleEl, spacer, closeBtn].forEach(function (el) { headEl.appendChild(el); });
    }

    // Where a form's writes go. The endpoint sends each form out addressed to a honeypot, as a
    // full screen form is, and puts the real addresses on it when someone first interacts with
    // it (see formdisplay-elementsonly.php), so a write sent before anyone has goes nowhere.
    // writeAddress is for a write that renders the form again, saveAddress for one that only saves.
    function writeAddress(form) {
        return form.getAttribute('action');
    }

    function saveAddress(form) {
        return form.getAttribute('data-save-action');
    }

    // Build an endpoint URL from frame params (+ optional page for multi-page forms). A write
    // passes the form's writeAddress as base; a load leaves it out.
    function buildEntryUrl(p, page, base) {
        var params = [];
        if (p.fid)     { params.push('fid=' + encodeURIComponent(p.fid)); }
        if (p.frid)    { params.push('frid=' + encodeURIComponent(p.frid)); }
        if (p.sid)     { params.push('sid=' + encodeURIComponent(p.sid)); }
        if (p.entryId) { params.push('entry_id=' + encodeURIComponent(p.entryId)); }
        if (p.subformElementId) { params.push('subformElementId=' + encodeURIComponent(p.subformElementId)); }
        if (p.entryFid)  { params.push('entry_fid=' + encodeURIComponent(p.entryFid)); }
        if (p.entryFrid) { params.push('entry_frid=' + encodeURIComponent(p.entryFrid)); }
        if (p.addMultiple) { params.push('addmultiple=1'); }
        if (page)      { params.push('page=' + encodeURIComponent(page)); }
        params.push('formname=' + FORM_NAME);
        return (base || moduleBase + ENDPOINT) + '?' + params.join('&');
    }

    // ---- Busy: saving and loading ----------------------------------------------

    // While the drawer waits on the server, whatever it is showing stays where it is, faded
    // back and closed to clicks, under Formulize's animation: the saving one for a save, the
    // working one for a load, as full screen shows #savingmessage when a form is submitted
    // and #workingmessage when a list reloads. A theme that replaces those animations
    // replaces this one too (Lyris draws its spinner instead). The fading, and the short
    // wait before the animation appears so a quick load doesn't flash it, are in the
    // stylesheet (.formulize-drawer--busy).
    //
    // A save followed by a load - a changed entry going into a sub entry, saving and then
    // leaving - stays busy from the one into the other, so it reads as one wait rather than
    // two. The drawer is busy again before anything paints in between.
    //
    // The <img> is created on first use, so a drawer session that never waits never fetches
    // the files. footer.php publishes their URLs (formulize_savingGraphicUrl() and
    // formulize_workingGraphicUrl(), the same files full screen uses), with the english
    // files as the fallback for a host that publishes nothing.
    function showDrawerBusy(saving) {
        if (!drawer || !busyEl) { return; }
        var img = busyEl.querySelector('img');
        if (!img) {
            img = document.createElement('img');
            img.alt = '';
            busyEl.appendChild(img);
        }
        var graphic = saving ? 'saving' : 'working';
        var url = (window.formulize && window.formulize[graphic + 'GraphicUrl']) ||
                  (moduleBase + '/modules/formulize/images/' + graphic + '-english.gif');
        if (img.getAttribute('src') !== url) { img.setAttribute('src', url); }
        drawer.classList.add('formulize-drawer--busy');
        // a save holds the whole drawer, header included, as full screen does; a load can
        // still be left, by Back or by closing the drawer
        drawer.classList.toggle('formulize-drawer--saving', !!saving);
    }

    function hideDrawerBusy() {
        if (drawer) { drawer.classList.remove('formulize-drawer--busy', 'formulize-drawer--saving'); }
    }

    // Run a promise-returning request with the saving animation up for its duration.
    // Every write the drawer makes goes through here, so there is one place that decides
    // what "saving" looks like and none of the callers have to remember to clear it.
    function whileSaving(run) {
        showDrawerBusy(true);
        var done = function (v) { hideDrawerBusy(); return v; };
        var failed = function (e) { hideDrawerBusy(); throw e; };
        try {
            return Promise.resolve(run()).then(done, failed);
        } catch (e) {
            hideDrawerBusy();
            throw e;
        }
    }

    // New content in the drawer body fades in rather than appearing all at once. It is held
    // invisible from the moment it arrives (holdBodyForFadeIn, just before it goes in), while
    // its scripts run and the tabs and footer are rebuilt around it, and then let go
    // (fadeInBody), so it comes in whole. The tabs and footer come back from faded with it.
    function holdBodyForFadeIn() {
        if (bodyEl) { bodyEl.classList.add('formulize-drawer__body--entering'); }
    }

    function fadeInBody() {
        if (!bodyEl) { return; }
        bodyEl.classList.add('formulize-drawer__body--entering');
        hideDrawerBusy();
        void bodyEl.offsetHeight; // settle the held state, so letting go of it is a transition
        bodyEl.classList.remove('formulize-drawer__body--entering');
    }

    // ---- Scroll position -------------------------------------------------------

    // Put a reloaded form back where the one it replaced was scrolled to, and keep it there
    // until the form has finished taking shape. The fragment's scripts have run by the time
    // it first goes back, but some of what they start finishes later and changes the form's
    // height: a rich text editor taking over its textarea, conditional elements arriving from
    // the server, images loading. Any of those can move the form under the reader, or leave
    // it short of the position because the form was not yet tall enough to scroll that far.
    // So the position is put back every time the form's height changes, until the height has
    // held still for SCROLL_SETTLE_MS, or the reader scrolls, clicks, touches or types, at
    // which point the reader is in charge. Full screen does the same with a second attempt
    // once the page has loaded (the yposition restore in formdisplay.php).
    var SCROLL_SETTLE_MS = 1500;
    var releaseScrollHold = null;

    function holdScrollPosition(top) {
        stopHoldingScroll();
        bodyEl.scrollTop = top;
        if (!top || typeof ResizeObserver === 'undefined') { return; }
        var settled = setTimeout(stopHoldingScroll, SCROLL_SETTLE_MS);
        var observer = new ResizeObserver(function () {
            bodyEl.scrollTop = top;
            clearTimeout(settled);
            settled = setTimeout(stopHoldingScroll, SCROLL_SETTLE_MS);
        });
        // not 'scroll': setting scrollTop here fires that too
        var takeOver = ['wheel', 'touchstart', 'pointerdown', 'keydown'];
        releaseScrollHold = function () {
            observer.disconnect();
            clearTimeout(settled);
            takeOver.forEach(function (type) { bodyEl.removeEventListener(type, stopHoldingScroll); });
        };
        // the body is a fixed size; it is what is inside it that grows
        Array.prototype.forEach.call(bodyEl.children, function (child) { observer.observe(child); });
        takeOver.forEach(function (type) { bodyEl.addEventListener(type, stopHoldingScroll, { passive: true }); });
    }

    function stopHoldingScroll() {
        if (releaseScrollHold) {
            releaseScrollHold();
            releaseScrollHold = null;
        }
    }

    // ---- Fragment loading ------------------------------------------------------

    // Fetch a server-rendered fragment into a drawer panel and run its scripts. The
    // panel-agnostic half of loading: both the entry form and the AI assistant use
    // it, and each layers its own bookkeeping on top. Rejects if the load failed,
    // having already put a message in the panel.
    //
    // options, all optional:
    //   keepContent - leave what is already in the panel alone until the new fragment
    //                 arrives, instead of blanking it to the "Loading…" placeholder. Entry
    //                 forms use it: the form being left stays on screen, faded, under the
    //                 busy animation (see showDrawerBusy).
    //   onArrive    - called just before the fragment, or the failure message, goes into
    //                 the panel.
    function loadFragmentInto(targetEl, url, fetchOpts, failureMessage, options) {
        options = options || {};
        if (!options.keepContent) {
            targetEl.innerHTML = '<div class="formulize-drawer__loading">' + S().loading + '</div>';
        }
        var arrive = function () { if (typeof options.onArrive === 'function') { options.onArrive(); } };
        var opts = fetchOpts || {};
        opts.credentials = 'same-origin';
        return fetch(url, opts)
            .then(function (r) { return r.text(); })
            .then(function (html) { arrive(); return injectFragment(targetEl, html); })
            .catch(function (e) {
                arrive();
                targetEl.innerHTML = '<div class="formulize-drawer__loading">' + failureMessage + '</div>';
                throw e;
            });
    }

    // Fetch an entry form into the drawer body and re-sync all per-form state
    // (change flag, paging metadata, title, current-frame bookkeeping, footer, Back
    // control). Every drawer load — open, page turn, subform descend, back — funnels
    // through here. Returns a promise of the formulize-drawer-meta object (null on failure).
    // A POST is always a write: the fragment endpoint runs readelements.php before it
    // renders. So every drawer load that carries one shows the saving animation, which
    // covers save-in-place, a page hop that saves the page it is leaving, and the subform
    // add/delete/clone round trips -- the same set of actions that make full screen
    // submit the page and show its own saving graphic. Every other load shows the working
    // animation. Either way the form being left stays on screen, faded, until the new one
    // fades in over it.
    //
    // keepScroll puts the new form back at the scroll position of the one being left, for
    // a load that re-renders the same page (a save that stays, a subform delete or clone).
    // Full screen does the same through yposition, and only when the save lands on the page
    // it came from; every other load starts at the top. See holdScrollPosition.
    //
    // leaveAtThanks is for page moves. The server decides which page a move lands on,
    // skipping pages whose conditions the entry doesn't meet, and when it runs off the end
    // (or off the front, going back) it lands on the thanks page, as full screen does. A
    // screen with a thanks page shows it. One without has nothing to show there, so the
    // drawer leaves the entry, as full screen goes to the done destination. The save that
    // came with the move has already happened in that request.
    function fetchIntoDrawer(url, fetchOpts, keepScroll, leaveAtThanks) {
        if (!bodyEl) { return Promise.resolve(null); }
        var scrollTop = bodyEl.scrollTop;
        var scrollTo = keepScroll ? scrollTop : 0;
        stopHoldingScroll(); // the form a previous load was holding in place is on its way out
        forgetWaitingAction();
        // A form that starts with values is sent them each time it's loaded, until it's saved. A save doesn't
        // need this, because the form carries them. They go by POST, since they can be long, but it's only a load.
        var loadWithValues = !fetchOpts && startingValuesAreUnsaved();
        if (loadWithValues) {
            fetchOpts = { method: 'POST', body: new FormData() };
            currentFrame.startingValues.forEach(function (pair) { fetchOpts.body.append(pair[0], pair[1]); });
        }
        var saving = !loadWithValues && !!(fetchOpts && String(fetchOpts.method || '').toUpperCase() === 'POST');
        showDrawerBusy(saving);
        var arrive = function () {
            holdBodyForFadeIn();
            pruneDeadEditors(); // only now: the form being left keeps its editors while it waits, faded
            setAsidePagesExtraValidation();
        };
        return loadFragmentInto(bodyEl, url, fetchOpts, S().loadFailed, { keepContent: true, onArrive: arrive })
            .then(function () {
                keepFormsExtraValidation();
                // Each freshly loaded form starts as unchanged. The endpoint only defines
                // formulizechanged when it is undefined, so reset it here to clear any value
                // left over from a previous drawer session.
                window.formulizechanged = 0;
                currentEntryNav = readNavMeta();
                var meta = readDrawerMeta();
                // the server says whether this request changed any data, and only then does
                // what is behind the drawer need refreshing when it closes
                if (meta && meta.dataChanged) { dataChangedDuringSession = true; }
                if (leaveAtThanks && currentEntryNav && currentEntryNav.isThanksPage && !currentEntryNav.hasThanksPage) {
                    bodyEl.classList.remove('formulize-drawer__body--entering');
                    leaveFinishedEntry();
                    return meta;
                }
                // each form screen has its own width, so a different screen, such as a sub
                // entry's, or the one the endpoint chose, takes the width remembered for it
                if (meta && meta.sid && String(meta.sid) !== String(currentScreenId)) {
                    currentScreenId = String(meta.sid);
                    applyStoredDrawerWidth();
                }
                // the thanks page's link to the done destination leaves the entry
                if (currentEntryNav && currentEntryNav.isThanksPage) {
                    bodyEl.querySelectorAll('a[data-formulize-done-link]').forEach(function (a) {
                        a.addEventListener('click', function (e) { e.preventDefault(); leaveFinishedEntry(); });
                    });
                }
                currentEntryButtons = readButtonMeta();
                currentDrawerTemplates = readDrawerTemplates();
                // A subform "Add" whose element shows new entries as rows comes back as the
                // parent's page, with the new rows in its subform, rather than as the new sub
                // entry addSubEntry made a frame for. So the parent is still the current
                // entry, and stays where it was scrolled to, as full screen does.
                if (meta && meta.newSubEntriesAsRows && drawerStack.length) {
                    currentFrame = drawerStack.pop();
                    scrollTo = scrollTop;
                }
                if (meta && typeof meta.title === 'string') { titleEl.textContent = meta.title; }
                if (meta && currentFrame) {
                    // sync what the server actually rendered (it resolves screens/new ids itself)
                    if (meta.fid) { currentFrame.params.fid = meta.fid; }
                    if (meta.entryId && meta.entryId !== 'new') { currentFrame.params.entryId = meta.entryId; }
                    // the entry id is now the rendered form's own, so it must not be mapped again
                    delete currentFrame.params.entryFid;
                    delete currentFrame.params.entryFrid;
                }
                if (currentFrame) { currentFrame.page = currentEntryNav ? currentEntryNav.currentPage : 0; }
                renderPageTabs();
                renderEntryHeader();
                renderEntryFooter();
                updateBackButton();
                holdScrollPosition(scrollTo);
                fadeInBody();
                return meta;
            })
            .catch(function () {
                // loadFragmentInto has already put the failure message in the panel;
                // callers just need the null.
                keepFormsExtraValidation(); // puts the page's back
                fadeInBody();
                return null;
            });
    }

    // Load a Formulize form/entry into the drawer as an editable, elements-only form.
    // opts: { fid, frid, entryId, sid, entryFid, entryFrid }. The form submits in the standard Formulize
    // manner (POST to readelements.php) rather than navigating a full page.
    function openEntryInDrawer(opts) {
        if (typeof jQuery === 'undefined') { return; }
        if (!ensureDom()) { return; }
        opts = opts || {};
        drawerStack = [];
        dataChangedDuringSession = false;
        // addMultiple: the list's Add Multiple Entries button, where each save brings the form
        // back blank for the next entry. It stays with this entry's frame, so every save sends it.
        currentFrame = { params: { fid: opts.fid, frid: opts.frid, sid: opts.sid, entryId: opts.entryId,
                                   subformElementId: opts.subformElementId,
                                   entryFid: opts.entryFid, entryFrid: opts.entryFrid,
                                   addMultiple: !!opts.addMultiple }, page: 0, startingValues: opts.startingValues };
        openDrawer({ title: opts.title || '' });
        layoutHeader(entryHeaderTemplate);
        updateBackButton();
        fetchIntoDrawer(buildEntryUrl(currentFrame.params));
    }

    // ---- A new entry, over whatever is showing ---------------------------------

    // An autocomplete can open the form for a new entry in the form its options come from, and
    // select that entry when the drawer closes, and a map's Add button can open one for the point
    // that was clicked, and show it on the map. Whatever is underneath has to be left exactly as it
    // is meanwhile. A form there can't be saved first, the way a parent is before going into a sub
    // entry, because it may not be finished, and the autocomplete itself may be required.
    //
    // So it's covered: whatever belongs to it and is shared with the drawer's next form is put
    // aside here, and put back when the new entry closes. If the drawer was showing a form, that
    // is its fields, header, footer and everything the drawer knows about it. The form for the
    // new entry can have an autocomplete that does the same, so there can be several.
    var coveredForms = [];

    // What conditional elements depend on (see conditional.js). It's kept by the names of the
    // fields, and two new entries in the same form have the same names.
    var CONDITIONAL_GLOBALS = ['conditionalHTML', 'governedElements', 'relevantElements', 'oneToOneElements',
                               'elementScreenIds', 'elementFrids', 'elementIsSimpleDisplayCondition'];

    // What each form in the drawer defines for itself (see formdisplay-elementsonly.php)
    var DRAWER_FORM_GLOBALS = ['xoopsFormValidate_' + FORM_NAME, 'removeDrawerEntryLocks', 'removeDrawerEntryLocksOnLeave', 'FORMULIZE'];

    function takeChildren(el) {
        var fragment = document.createDocumentFragment();
        while (el.firstChild) { fragment.appendChild(el.firstChild); }
        return fragment;
    }

    function openNewEntryOver(opts) {
        if (typeof jQuery === 'undefined' || !ensureDom()) { return; }
        var covered = {
            onClosed: opts.onClosed,
            changed: window.formulizechanged,
            onEntrySaved: window.formulize.onEntrySaved,
            onDrawerClosed: window.formulize.onDrawerClosed,
            editors: window.CKEditors,
            conditional: {},
            drawer: (drawerIsOpen() && drawerMode === 'entry') ? takeDrawerForm() : null
        };
        CONDITIONAL_GLOBALS.forEach(function (name) {
            if (window[name]) { covered.conditional[name] = Object.assign([], window[name]); }
        });
        // these are for the page or the entry underneath, and saving the new entry has nothing to do with them
        window.formulize.onEntrySaved = null;
        window.formulize.onDrawerClosed = null;
        window.CKEditors = {};
        covered.renamed = renameNewEntryFields(opts.fid);
        coveredForms.push(covered);
        openEntryInDrawer({ fid: opts.fid, sid: opts.sid, startingValues: startingValuePairs(opts.startingValues) });
    }

    // The names and values that say where a new entry's starting values come from, as the form fields that send
    // them: formulize_startingValues[source], formulize_startingValues[id], and so on. A list of values is sent as
    // name[], once for each.
    function startingValuePairs(startingValues) {
        var pairs = [];
        var add = function (name, value) {
            if (value === null || value === undefined) { return; }
            if (Array.isArray(value)) {
                value.forEach(function (item) { pairs.push([name + '[]', String(item)]); });
            } else if (typeof value === 'object') {
                Object.keys(value).forEach(function (key) { add(name + '[' + key + ']', value[key]); });
            } else {
                pairs.push([name, String(value)]);
            }
        };
        add('formulize_startingValues', startingValues || {});
        return pairs;
    }

    // Put everything about the form in the drawer aside. The fields are moved, not copied, so they
    // keep their values and handlers, and out of the page nothing can mistake them for the new entry's.
    function takeDrawerForm() {
        stopHoldingScroll();
        forgetWaitingAction();
        var form = {
            scrollTop: bodyEl.scrollTop, body: takeChildren(bodyEl), foot: takeChildren(footEl), tabs: takeChildren(tabsEl),
            title: titleEl.textContent, header: currentHeaderTemplate, tabsHidden: tabsEl.hidden, backHidden: backBtn.hidden,
            nav: currentEntryNav, buttons: currentEntryButtons, templates: currentDrawerTemplates,
            dataChanged: dataChangedDuringSession, stack: drawerStack, frame: currentFrame, screenId: currentScreenId,
            globals: {}
        };
        DRAWER_FORM_GLOBALS.forEach(function (name) { form.globals[name] = window[name]; });
        window.removeDrawerEntryLocks = null; // its entry is still open, so nothing should release its locks
        window.removeDrawerEntryLocksOnLeave = function () {}; // see the pagehide listener below
        return form;
    }

    function putDrawerFormBack(form) {
        bodyEl.classList.remove('formulize-drawer__body--entering');
        hideDrawerBusy();
        currentEntryNav = form.nav;
        currentEntryButtons = form.buttons;
        currentDrawerTemplates = form.templates;
        dataChangedDuringSession = form.dataChanged;
        drawerStack = form.stack;
        currentFrame = form.frame;
        currentScreenId = form.screenId;
        DRAWER_FORM_GLOBALS.forEach(function (name) { window[name] = form.globals[name]; });
        setDrawerMode('entry');
        layoutHeader(form.header);
        titleEl.textContent = form.title;
        backBtn.hidden = form.backHidden;
        bodyEl.appendChild(form.body);
        footEl.innerHTML = '';
        footEl.appendChild(form.foot);
        tabsEl.innerHTML = '';
        tabsEl.appendChild(form.tabs);
        tabsEl.hidden = form.tabsHidden;
        bodyEl.scrollTop = form.scrollTop;
    }

    // A form on the page stays there, under the drawer. If it's also for a new entry in the same form,
    // its fields have the same names and ids as the drawer's, and scripts that look for a field would
    // find the wrong one. So its fields go by other names until the drawer closes. Returns what to put back.
    function renameNewEntryFields(fid) {
        var marker = '_' + parseInt(fid, 10) + '_new_';
        var attributes = ['id', 'name', 'for', 'jquerytag'];
        var renamed = [];
        var selector = attributes.map(function (attribute) { return '[' + attribute + '*="' + marker + '"]'; }).join(',');
        Array.prototype.forEach.call(document.querySelectorAll(selector), function (el) {
            if (drawer.contains(el)) { return; }
            attributes.forEach(function (attribute) {
                var value = el.getAttribute(attribute);
                if (value && value.indexOf(marker) !== -1) {
                    renamed.push({ el: el, attribute: attribute, value: value });
                    el.setAttribute(attribute, 'covered-' + value);
                }
            });
        });
        return renamed;
    }

    // The new entry is closed, so go back to the form it covered
    function uncoverForm(newEntryId) {
        var covered = coveredForms.pop();
        pruneDeadEditors(); // the new entry's, before its fields go
        bodyEl.innerHTML = '';
        if (covered.drawer) { putDrawerFormBack(covered.drawer); } else { closeDrawer(); }
        covered.renamed.forEach(function (change) { change.el.setAttribute(change.attribute, change.value); });
        Object.keys(covered.conditional).forEach(function (name) { window[name] = covered.conditional[name]; });
        window.CKEditors = covered.editors || {};
        window.formulize.onEntrySaved = covered.onEntrySaved;
        window.formulize.onDrawerClosed = covered.onDrawerClosed;
        window.formulizechanged = covered.changed;
        if (typeof covered.onClosed === 'function') { covered.onClosed(newEntryId); }
    }

    // Leaving the page releases the locks of the form in the drawer (see formdisplay-elementsonly.php), so
    // this does it for any forms it covers
    window.addEventListener('pagehide', function () {
        coveredForms.forEach(function (covered) {
            if (covered.drawer && covered.drawer.globals.removeDrawerEntryLocksOnLeave) { covered.drawer.globals.removeDrawerEntryLocksOnLeave(); }
        });
    });

    // Does the form in the drawer have values it started with, that haven't been saved yet?
    function startingValuesAreUnsaved() {
        return !!(currentFrame && currentFrame.startingValues && !currentFrame.params.entryId);
    }

    // Show the embedded AI assistant in the drawer. Unlike an entry, the chat is
    // loaded once and then kept: reopening just reveals the panel again, so the
    // conversation and any half-typed message are exactly where they were left.
    // (Across a page reload it is localStorage in ai/index.php that restores the
    // conversation, not this.) The assistant brings its own send controls, so the
    // drawer footer stays empty.
    var aiLoaded = false;

    function openAIInDrawer() {
        if (!ensureDom()) { return; }
        setDrawerMode('ai');
        layoutHeader(null); // the AI panel keeps the built in header
        titleEl.textContent = S().aiTitle;
        footEl.innerHTML = '';
        backBtn.hidden = true;
        revealDrawer();
        if (aiLoaded) { return; }
        aiLoaded = true;
        loadFragmentInto(aiBodyEl, moduleBase + AI_ENDPOINT, null, S().aiLoadFailed)
            .catch(function () {
                aiLoaded = false; // let the next open retry rather than showing the error forever
            });
    }

    // Show one of a list's popup pages, such as Change columns, in the drawer. The page is a
    // document of its own that talks to the list through window.opener, so it goes in a frame,
    // and formulize_popupHeader() gives it the window.opener and window.close() it would have
    // in a window. The frame is made for each popup and removed when it closes, which also takes
    // its pages out of the browser's history.
    var underPopup = null; // what the drawer was showing when the popup opened over it, if anything

    function openPopupInDrawer(url) {
        if (!ensureDom()) { return; }
        // a popup can open another in its place, as the export popup does with import
        if (drawerMode !== 'popup' || !drawerIsOpen()) {
            underPopup = null;
            if (drawerIsOpen()) {
                underPopup = {
                    mode: drawerMode, title: titleEl.textContent, header: currentHeaderTemplate,
                    backHidden: backBtn.hidden, tabsHidden: tabsEl.hidden, foot: document.createDocumentFragment()
                };
                while (footEl.firstChild) { underPopup.foot.appendChild(footEl.firstChild); }
            }
        }
        setDrawerMode('popup');
        layoutHeader(null);
        titleEl.textContent = '';
        footEl.innerHTML = '';
        backBtn.hidden = true;
        popupBodyEl.innerHTML = '<div class="formulize-drawer__loading">' + escapeAttr(S().loading) + '</div>';
        var frame = document.createElement('iframe');
        frame.setAttribute('data-formulize-popup', '');
        frame.style.visibility = 'hidden';
        frame.addEventListener('load', function () {
            var loading = popupBodyEl.querySelector('.formulize-drawer__loading');
            if (loading) { loading.parentNode.removeChild(loading); }
            frame.style.visibility = '';
            frame.title = titleEl.textContent = frame.contentDocument ? frame.contentDocument.title : '';
        });
        frame.src = url;
        popupBodyEl.appendChild(frame);
        revealDrawer();
    }

    function closePopupInDrawer() {
        var frame = popupBodyEl.querySelector('iframe');
        // set by a popup that changed the list but had more to show, as import does
        var reloadList = frame && frame.hasAttribute('data-formulize-reload-list');
        popupBodyEl.innerHTML = '';
        if (underPopup) {
            var under = underPopup;
            underPopup = null;
            setDrawerMode(under.mode);
            layoutHeader(under.header);
            titleEl.textContent = under.title;
            backBtn.hidden = under.backHidden;
            tabsEl.hidden = under.tabsHidden;
            footEl.appendChild(under.foot);
        } else {
            closeDrawer();
        }
        if (reloadList && typeof window.showLoading === 'function') { window.showLoading(); }
    }

    // Inject an HTML fragment and execute its <script> tags in document order,
    // awaiting external (src) scripts before continuing. Setting innerHTML does not
    // run scripts, so we re-create each <script> node sequentially. This guarantees
    // dependencies like conditional.js are defined before the inline init code that
    // populates their globals runs — the ordering a real document gives for free,
    // but which jQuery .load() / innerHTML do not.
    // A script file must not run twice — CKEditor hard-errors on duplicate module
    // registration — so one that an earlier fragment ran (e.g. ckeditor.js when descending
    // through several rich-text forms), or that the page itself has, is skipped. Its globals
    // persist, even where the old script node was wiped. So a script file can't be what sets
    // up the form it comes with: the inline scripts do that. And the page's load event has
    // long gone, so an inline script that has to wait uses jQuery's ready, which runs at once.
    var executedFragmentScripts = {};

    // Does the page have this script file, outside the fragment being injected?
    function pageHasScript(src, container) {
        return Array.prototype.some.call(document.scripts, function (script) {
            return script.src === src && !container.contains(script);
        });
    }


    function injectFragment(container, html) {
        container.innerHTML = html;
        var scripts = Array.prototype.slice.call(container.querySelectorAll('script'));
        return scripts.reduce(function (chain, oldScript) {
            return chain.then(function () {
                return new Promise(function (resolve) {
                    if (oldScript.src && (executedFragmentScripts[oldScript.src] || pageHasScript(oldScript.src, container))) {
                        oldScript.parentNode.removeChild(oldScript);
                        resolve();
                        return;
                    }
                    var s = document.createElement('script');
                    for (var a = 0; a < oldScript.attributes.length; a++) {
                        s.setAttribute(oldScript.attributes[a].name, oldScript.attributes[a].value);
                    }
                    if (oldScript.src) {
                        executedFragmentScripts[oldScript.src] = true;
                        s.addEventListener('load', resolve);
                        s.addEventListener('error', resolve);
                        oldScript.parentNode.replaceChild(s, oldScript);
                    } else {
                        s.textContent = oldScript.textContent;
                        oldScript.parentNode.replaceChild(s, oldScript);
                        resolve();
                    }
                });
            });
        }, Promise.resolve());
    }

    // ---- Footer ----------------------------------------------------------------

    // Build the drawer footer controls for the loaded entry form.
    //
    // Which buttons exist, and what each is called, is decided by the server and handed
    // over as metadata: formulize-form-buttons carries the screen's form-level buttons (the same
    // ones addSubmitButton renders full screen -- printable view, save, save and leave,
    // done/close, resolved from the screen's own settings), and formulize-multipage-nav carries
    // the paging controls. Nothing here invents a button or a label; the English strings
    // remain only as a fallback for a host that publishes no metadata at all.
    //
    // Draw the multi-page tab strip, mirroring the full screen form's tabs: one tab per
    // reachable page, in page order, the current one marked. The server decides which
    // pages are reachable (conditions, private elements) with the same function the full
    // screen strip uses, so the two surfaces always show the same tabs.
    //
    // Unlike the full screen strip there is no leading "save and leave" tab: that is not
    // a page. Where the screen's button set already carries a leave action (page one's
    // "prev" slot) the footer has it; where the screen offers tabs but neither paging
    // button the footer picks it up from the form button metadata instead. Either
    // way it is a button, and only ever in one place.
    function renderPageTabs() {
        if (!tabsEl) { return; }
        tabsEl.innerHTML = '';

        var nav = currentEntryNav;
        if (drawerMode !== 'entry' || !drawerTabsVisible(nav)) {
            tabsEl.hidden = true;
            return;
        }
        tabsEl.hidden = false;

        var activeTab = null;
        nav.pages.forEach(function (page) {
            var isActive = (page.page === nav.currentPage);
            var tab = document.createElement('button');
            tab.type = 'button';
            tab.className = 'formulize-drawer__tab' + (isActive ? ' formulize-drawer__tab--active' : '');
            tab.textContent = page.title || ((nav.pageWord || S().page) + ' ' + page.page);
            // the wrapped strip shows every title in full, so this is belt and braces --
            // it still gives the tab a tooltip and a stable accessible name, and keeps
            // long titles readable if the scrolling (clipping) variant is switched back on
            tab.title = tab.textContent;
            tab.setAttribute('aria-label', tab.textContent);
            if (isActive) {
                tab.setAttribute('aria-current', 'page');
                tab.disabled = true;
                activeTab = tab;
            } else {
                tab.addEventListener('click', function () { goToPageFromTab(page.page); });
            }
            tabsEl.appendChild(tab);
        });

        // Keep the page you are on visible. The strip wraps now, so every tab is on
        // screen and this is a no-op against a container that does not scroll -- it is
        // left in place, and deliberately harmless, so re-enabling the scrolling variant
        // (see .formulize-drawer__tabs--scroll in formulize.css) needs no JS change.
        if (activeTab && typeof activeTab.scrollIntoView === 'function') {
            try { activeTab.scrollIntoView({ block: 'nearest', inline: 'center' }); }
            catch (e) { activeTab.scrollIntoView(false); }
        }
    }

    // A tab click is a page move like any other, but it needs to say so when it is
    // refused: a button that does nothing reads as broken, and a tab that does nothing
    // reads worse, because the tab visibly fails to activate.
    function goToPageFromTab(targetPage) {
        if (!goToPage(targetPage)) { showDrawerNotice(S().fixPageErrors); }
    }

    // The Previous/Next controls follow the screen's Save and Go Back and Save and
    // Continue settings, as they do full screen (showNavButtons is either of them), and
    // are absent when it offers tabs alone, because the tab strip above provides the
    // navigation. The one deviation is a screen with no tabs and neither paging button,
    // which offers no navigation at all: full screen gets away with that because page URLs
    // and the jump-to selector remain reachable in a full page, whereas in the drawer it
    // would strand the user on page one, so the paging buttons are shown anyway
    // (nav.buttonsWithPaging).
    function drawerShowsNavButtons(nav) {
        // keyed off whether the strip is actually drawn, not merely configured: if every
        // page but this one is conditioned away the tabs collapse, and the buttons are
        // then the only way left to move
        return !!nav && (nav.showNavButtons || !drawerTabsVisible(nav));
    }

    // A screen configured without tabs gets no tabs here, exactly as it gets none full
    // screen. Neither does a
    // form with only one reachable page, so a single page form is untouched.
    // The thanks page has no tabs, as it has none full screen.
    function drawerTabsVisible(nav) {
        return !!(nav && !nav.isThanksPage && nav.showTabs && nav.totalPages > 1 && nav.pages && nav.pages.length > 1);
    }

    // Lay out the header for what just loaded: by the theme's header template when it is
    // an entry form, otherwise in the built in layout.
    function renderEntryHeader() {
        if (drawerMode !== 'entry') { return; } // the other panels keep the built in header
        var template = (currentDrawerTemplates && bodyEl && bodyEl.querySelector('form')) ? currentDrawerTemplates.header : null;
        if (template) { entryHeaderTemplate = template; }
        layoutHeader(template);
    }

    function renderEntryFooter() {
        if (!footEl || drawerMode !== 'entry') { return; } // the other panels have their own controls
        footEl.innerHTML = '';

        // What came back is not a form - an error, or word that the entry can't be shown - so
        // there is nothing to save or page through, and the header's close and Back are all it
        // needs. Left empty, the footer is hidden altogether (.formulize-drawer__foot:empty).
        if (!bodyEl || !bodyEl.querySelector('form')) { return; }

        var nav = currentEntryNav;
        // The thanks page has nothing to save or page through either. Its own link, and the
        // header's close and Back, are the ways on, as the link is full screen.
        if (nav && nav.isThanksPage) { return; }
        var multiPage = nav && nav.totalPages > 1;
        var inSub = drawerStack.length > 0;
        // Fallback for a host that publishes no button metadata: the plain save/cancel
        // pair the drawer offered before the screen's configuration reached it.
        var buttons = currentEntryButtons || { save: S().save, done: S().cancel };

        // The controls this page has, by the footer template placeholder each one fills.
        // Where they go, and in what order, is up to the template (see placeFooterControls).
        var controls = {};

        // Only on a screen set to show the page indicator, as full screen. With tabs on show
        // the strip already says which page you are on, so the footer does not repeat it.
        // (The non-tab case is where a combined page indicator/selector control belongs -
        // see issue #109.)
        if (multiPage && nav.showPageIndicator && !drawerTabsVisible(nav)) {
            var indicator = document.createElement('span');
            indicator.className = 'formulize-drawer__page-indicator';
            indicator.textContent = (nav.pageWord || S().page) + ' ' + nav.currentPage + ' ' +
                                    (nav.ofWord || S().of) + ' ' + nav.totalPages;
            controls.pageindicator = indicator;
        }

        // The printable view button has no slot in the full screen action bar (full screen
        // puts it in its own #formulize-button-controls tray).
        if (buttons.printableView && buttons.printAction) {
            controls.printableview = makeButton(buttons.printableView, 'printbutton', openPrintableView);
        }

        var navButtons = drawerShowsNavButtons(nav);
        // The screen's button set for the page being shown, computed server side by
        // formulize_multipageButtonSet() — the very same call the full screen action bar
        // is built from — and published in formulize-multipage-nav as {slot, text} pairs.
        // Rendering that set is what makes the drawer's footer the full screen footer: on
        // the kitchen sink screen that is "Save and Close / Close / Save and Continue /
        // Save" on page one, "Save and Go Back / Close / Save and Continue / Save" in the
        // middle, and "... / Save and Finish / Save" on the last page, because that is what
        // the screen's own settings resolve to there.
        //
        // This replaces the drawer's old assembly of a button set out of two separate
        // pieces of metadata, which past page one produced a previous-page control AND a
        // save-and-leave control where full screen shows only the first (the button-set
        // difference flagged in the previous round of this review).
        // When the screen offers neither paging button and the tab strip isn't drawn either,
        // drawerShowsNavButtons() still asks for buttons so the user isn't stranded, and the
        // set to draw then is the one with Save and Go Back and Save and Continue put back.
        // A single page screen has no pages to be stranded on, so its set is exactly the
        // screen's, as full screen: Save and Finish, say, when it has a Thank You page.
        var navSource = null;
        if (nav && multiPage && navButtons) {
            navSource = (!nav.showNavButtons && nav.buttonsWithPaging) ? nav.buttonsWithPaging : nav.buttons;
        } else if (nav && !multiPage) {
            navSource = nav.buttons;
        }
        var navSet = (navSource && navSource.length) ? navSource : null;

        if (navSet) {
            navSet.forEach(function (slotButton) {
                controls[slotButton.slot] = makeButton(slotButton.text, slotButton.slot,
                                                       navSlotAction(slotButton.slot, nav, inSub));
            });
            // Full screen, a screen with tabs has its save and leave as the strip's leading
            // tab. Where the set has no leave control of its own, that becomes the button.
            if (!controls.prev && buttons.saveAndLeave) {
                controls.prev = makeButton(buttons.saveAndLeave, 'prev', saveAndLeaveEntry);
            }
            // A screen with no close button still needs a way out of a sub entry.
            if (inSub && !controls.close) {
                controls.back = makeButton(S().back, 'close', goBack);
            }
            placeFooterControls(controls);
            return;
        }

        // No multipage button set to follow: either a form with no form screen, or a screen
        // that offers tabs and neither paging button, where full screen has no prev/next
        // controls and offers save-and-leave as the leading tab of its tab strip instead.
        // The drawer's strip carries pages only, so that control becomes a footer button
        // here — in the bar's "prev" slot, which is literally where full screen puts the
        // leave action when it renders it as a button.
        if (buttons.saveAndLeave) {
            controls.prev = makeButton(buttons.saveAndLeave, 'prev', saveAndLeaveEntry);
        }

        // The done/close button leaves without saving. Inside a sub entry that means
        // returning to the parent, which is what the same button does full screen. A
        // screen with no close button still gets the Back control, so there is always a
        // way out of a sub entry. Both are the bar's name="close" slot.
        if (buttons.done) {
            controls.close = makeButton(buttons.done, 'close', inSub ? goBack : closeEntryDrawer);
        } else if (inSub) {
            controls.back = makeButton(S().back, 'close', goBack);
        }

        // Save means save, as it does full screen: the entry is written and stays open for
        // more editing. This is the one accent/primary control in the bar, because it is
        // the one full screen paints that way (Lyris keys off name^="save").
        if (buttons.save) {
            controls.save = makeButton(buttons.save, 'save', saveAndStay);
        }
        placeFooterControls(controls);
    }

    // The order the footer takes when there is no footer template to follow. The same
    // order the system default footer template has (templates/screens/default/drawer/
    // footertemplate.php): page meta, printable view, previous, close, next, Back, and
    // Save last (issue #1055).
    var DEFAULT_FOOTER_ORDER = ['pageindicator', 'printableview', 'prev', 'close', 'next', 'back', 'save'];

    // Put the footer's controls where the theme's footer template says, or in the default
    // order when there is none. The notice comes first either way.
    function placeFooterControls(controls) {
        var template = currentDrawerTemplates ? currentDrawerTemplates.footer : null;
        if (template) {
            fillTemplate(footEl, template, controls);
        } else {
            DEFAULT_FOOTER_ORDER.forEach(function (slot) {
                if (controls[slot]) { footEl.appendChild(controls[slot]); }
            });
        }
        var notice = document.createElement('span');
        notice.className = 'formulize-drawer__notice';
        footEl.insertBefore(notice, footEl.firstChild);
    }

    // Put a header or footer template's markup in the drawer and swap each placeholder in it
    // (data-formulize-drawer-slot) for the control of that name. A placeholder with no
    // control, because it does not apply to what is being shown, is removed. Returns the
    // controls that were placed, by name.
    function fillTemplate(container, html, controls) {
        container.innerHTML = html;
        var placed = {};
        Array.prototype.forEach.call(container.querySelectorAll('[data-formulize-drawer-slot]'), function (placeholder) {
            var slot = placeholder.getAttribute('data-formulize-drawer-slot');
            if (controls[slot] && !placed[slot]) {
                placeholder.parentNode.replaceChild(controls[slot], placeholder);
                placed[slot] = true;
            } else {
                placeholder.parentNode.removeChild(placeholder);
            }
        });
        return placed;
    }

    // What each slot of the multipage button set does, mirroring the onclick
    // generatePrevNextButtonMarkup() gives the same-named button full screen:
    //
    //   prev   submitForm(previousPage) — save this page and go back one. On page one
    //          there is no previous page, and full screen instead sends the user to the
    //          thanks page (submitForm(thanksPage, 1)), which is the save-and-leave the
    //          screen's leaveButtonText labels it with. So does the drawer, through
    //          saveAndLeaveEntry.
    //   save   submitForm(currentPage, currentPage) — save in place, stay here.
    //   close  verifyDone() — leave without saving, confirming first if there are edits.
    //          In a sub entry "leaving" is returning to the parent, exactly as full
    //          screen's close does there.
    //   next   submitForm(nextPage) — save this page and go on; when the next page is
    //          the thanks page this is the finish action (finishDrawer).
    function navSlotAction(slot, nav, inSub) {
        switch (slot) {
            case 'prev':
                return nav.previousPage
                    ? function () { goToPage(nav.previousPage); }
                    : saveAndLeaveEntry;
            case 'save':
                return saveAndStay;
            case 'close':
                return inSub ? goBack : closeEntryDrawer;
            case 'next':
                return nav.nextIsThanks ? finishDrawer : function () { goToPage(nav.nextPage); };
        }
        return function () {};
    }

    // Open the printable view of the loaded entry, posting exactly what the full screen
    // printable view button posts. The form is built here rather than server side because
    // the fragment is injected inside the drawer's own form, and a nested form would be
    // dropped by the parser.
    function openPrintableView() {
        var buttons = currentEntryButtons;
        if (!buttons || !buttons.printAction) { return; }
        var fields = buttons.printFields || {};
        var form = document.createElement('form');
        form.method = 'post';
        form.action = buttons.printAction;
        form.target = '_blank';
        form.style.display = 'none';
        Object.keys(fields).forEach(function (name) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = (fields[name] === null || typeof fields[name] === 'undefined') ? '' : String(fields[name]);
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    // A footer control, built as the very same thing the full screen form builds: an
    // `<input type="button" class="formulize-form-submit-button">` carrying the name of
    // the action bar slot it fills (`prev`, `save`, `close`, `next`, plus `printbutton`
    // for the printable view). Everything visual then comes from the rules the themes
    // already apply to the full screen bar -- including the role colours, which are keyed
    // off the name (Lyris paints `[name^="save"]` accent and leaves the rest bordered
    // secondary; Anari gives them all its one button colour). That is the point: the
    // drawer no longer has a button scheme of its own to get out of step. The previous
    // `formulize-drawer__btn--primary/--ghost` variants were a drawer-only invention with
    // no counterpart full screen, and painting them all `--primary` (the earlier response
    // to this review) only made the mismatch uniform.
    //
    // Deliberately no `id`: full screen's #prev/#next ids carry core's arrow-image
    // treatment, and the drawer opens on top of a page that may already own those ids.
    function makeButton(label, name, onClick) {
        var btn = document.createElement('input');
        btn.type = 'button';
        btn.className = 'formulize-form-submit-button';
        btn.name = name;
        btn.value = label;
        // A very long configured label still ellipsises at the drawer's narrowest, so
        // keep the whole text reachable as a tooltip.
        btn.title = label;
        btn.addEventListener('click', onClick);
        return btn;
    }

    // Briefly surface a message in the drawer footer (e.g. "No changes to save"). One that
    // matters more, such as a save that was refused, stays until the next message.
    function showDrawerNotice(message, keep) {
        var el = footEl ? footEl.querySelector('.formulize-drawer__notice') : null;
        if (!el) { return; }
        el.textContent = message;
        clearTimeout(showDrawerNotice._timer);
        if (!keep) {
            showDrawerNotice._timer = setTimeout(function () { el.textContent = ''; }, 3000);
        }
    }

    // ---- Validation / save -----------------------------------------------------

    // Formulize only flags a form as changed once a field is touched; mirror that so
    // we never do a pointless no-op save (which would also bypass required-field
    // validation, since validation only runs when something changed).
    //
    // The values a new entry started with are a change, since they aren't saved yet. The flag is set too,
    // because the form's validation goes by it.
    function formHasChanges() {
        if (startingValuesAreUnsaved()) { window.formulizechanged = 1; }
        return !(typeof window.formulizechanged !== 'undefined' && !window.formulizechanged);
    }

    // Gate for every route that abandons the loaded entry: the footer Cancel button,
    // the header close button, a click on the scrim, and Escape. Returns false when
    // the user chose to stay, in which case the caller must leave the drawer exactly
    // as it is (open, with the edits still in the fields).
    //
    // The `form` test is what keeps this from crying wolf. formHasChanges() reports
    // "changed" when window.formulizechanged is undefined, which is right for a loaded
    // form (the shared global is reset to 0 by fetchIntoDrawer after every load, so
    // undefined can only mean something went wrong) but wrong for a drawer that is not
    // showing an entry form at all -- a failed fetch, or arbitrary content pushed in
    // through open(). Those have nothing to discard and must close silently.
    function confirmDiscardIfChanged() {
        var form = bodyEl ? bodyEl.querySelector('form') : null;
        // the person didn't enter the values a new entry started with here, so they aren't asked about those
        if (startingValuesAreUnsaved() && !window.formulizechanged) { return true; }
        if (!form || !formHasChanges()) { return true; }
        return window.confirm(S().discardChanges);
    }

    // Run the current page's validation function and flush any CKEditors. Returns
    // false when validation fails (so the caller should stay on the page).
    //
    // Formulize gates every generated field check behind `formulizechanged`: each
    // element's validation body is emitted wrapped in `if(formulizechanged) { ... }`
    // (see _drawValidationJS in formdisplay.php), so an untouched page passes
    // validation outright, required fields included. Full screen inherits that gate
    // as-is -- a page hop (multipage_boilerplate.php's submitForm) and a save
    // (validateAndSubmit) both call the very same xoopsFormValidate_formulize_mainform
    // with whatever formulizechanged currently is, and neither overrides it. So full
    // screen lets you leave an untouched page with empty required fields, and stops
    // you only once you have actually edited something.
    //
    // This must not second-guess that. An earlier version forced the flag to 1 around
    // the call so navigation would always enforce required fields, which made the
    // drawer refuse tab hops that full screen allows (issue reported on PR #127).
    // Honouring the real flag is what keeps the two surfaces identical.
    //
    // retry is the action being validated for. A check the server has to answer, such as
    // whether a value is unique, sends its request and fails validation until the answer
    // comes. The validation function is called with leave set to 'drawer', the request
    // carries that, and formulize_xhr_return() hands the answer back to retryAfterValueCheck(),
    // which does the action again, and so validates again, finding the answer this time.
    // Full screen does the same with its save, through validateAndSubmit().
    //
    // The same goes for conditional elements that are still on their way, which have to arrive
    // before the form can be validated or saved: the action is done again when they have. A
    // later action takes over from one that is waiting.
    //
    // The checks are full screen's own (formulize_submitStepJs() in
    // include/functions/element_scripts.php). movingOnly is for a page move that sends
    // nothing, because the page is unchanged: full screen runs the form's validation for that,
    // and the rest only when it submits.
    var actionAwaitingValueCheck = null;
    var waitForConditionalElements = null;

    function validateCurrentForm(form, retry, movingOnly) {
        var thisWait = {};
        actionAwaitingValueCheck = null;
        waitForConditionalElements = thisWait;
        if (formulize_waitForConditionalElements(function () {
            if (waitForConditionalElements !== thisWait) { return; }
            waitForConditionalElements = null;
            if (drawerIsOpen() && drawerMode === 'entry' && bodyEl.contains(form)) { retry(); }
        })) { return false; }
        waitForConditionalElements = null;
        if (!movingOnly && !formulize_lettersInNumberBoxesAreOK(form)) { return false; }
        actionAwaitingValueCheck = retry;
        var ok = movingOnly ? !!window['xoopsFormValidate_' + form.getAttribute('id')]('drawer', form) : !!formulize_validateForm(form, 'drawer');
        if (ok) { actionAwaitingValueCheck = null; }
        return ok;
    }

    // Is the action waiting for something to arrive: the server's answer to a check, or
    // conditional elements? Then a refused move isn't the person's to fix yet.
    function actionIsWaiting() {
        var answers = window.formulize_xhr_returned_check_for_unique_value || {};
        return !!waitForConditionalElements || Object.keys(answers).some(function (key) { return answers[key] === 'notreturned'; });
    }

    // Whatever was waiting is moot, because the form it was for is going.
    function forgetWaitingAction() {
        actionAwaitingValueCheck = null;
        waitForConditionalElements = null;
    }

    // The extra validation function a screen template or form text element can provide
    // (formulizeExtraFormValidation) is on window, where a form in the page behind can have its
    // own. So the page's is set aside while a fragment's scripts run, what they leave is kept
    // with the drawer's form, where formulize_validateForm() looks for it, and then the page's
    // is put back. A form with none has null, so the page's isn't run for it.
    var pagesExtraValidation = null;

    function setAsidePagesExtraValidation() {
        if (pagesExtraValidation) { return; }
        pagesExtraValidation = { fn: window.formulizeExtraFormValidation };
        window.formulizeExtraFormValidation = undefined;
    }

    function keepFormsExtraValidation() {
        if (!pagesExtraValidation) { return; }
        var form = bodyEl ? bodyEl.querySelector('form') : null;
        if (form) { form.formulizeExtraFormValidation = window.formulizeExtraFormValidation || null; }
        window.formulizeExtraFormValidation = pagesExtraValidation.fn;
        pagesExtraValidation = null;
    }

    // The server has answered a check that validation was waiting on: do again what was
    // being done, unless the person has left the entry in the meantime.
    function retryAfterValueCheck() {
        var retry = actionAwaitingValueCheck;
        actionAwaitingValueCheck = null;
        if (retry && drawerIsOpen() && drawerMode === 'entry') { retry(); }
    }

    // The header Back control is only shown while descended into a sub entry.
    function updateBackButton() {
        if (backBtn) { backBtn.hidden = drawerStack.length === 0; }
    }

    // Drop CKEditor instances whose textarea was removed with a previous fragment, or is
    // about to be: this runs as a new fragment arrives, while the form it replaces is still
    // in the drawer body (fetchIntoDrawer keeps it on screen through the load), so every
    // editor in the body is on its way out too. A new fragment's textareas get editors of
    // their own whatever is left in window.CKEditors, so this is so the old editors are
    // destroyed, and so updateCKEditors() goes through the editors that are in the page.
    function pruneDeadEditors() {
        if (!window.CKEditors) { return; }
        Object.keys(window.CKEditors).forEach(function (id) {
            var el = document.getElementById(id);
            if (!el || !document.body.contains(el) || bodyEl.contains(el)) {
                try {
                    var destroyed = window.CKEditors[id].destroy();
                    if (destroyed && typeof destroyed.catch === 'function') { destroyed.catch(function () {}); }
                } catch (e) { /* already gone */ }
                delete window.CKEditors[id];
            }
        });
    }

    // POST the current page's fields to readelements.php to persist them. Returns a
    // promise so callers can chain what they do next, such as leave the entry. It never
    // resolves if the save is refused, so then the person stays on the entry, with their
    // changes and the reason. The entry id is carried in the field names, so this
    // works for both new and existing entries. The saving animation is up for the round
    // trip, as it is full screen (PR #127 review) — this is the drawer's other write
    // path; the fragment endpoint's POSTs are covered in fetchIntoDrawer.
    function saveCurrentPage(form) {
        // hidden inputs (tokens) must be enabled so they are included in the FormData
        form.querySelectorAll('input[type="hidden"]').forEach(function (i) { i.disabled = false; });
        var saveUrl = saveAddress(form) +
            '?fid='  + encodeURIComponent(form.getAttribute('data-fid') || '') +
            '&frid=' + encodeURIComponent(form.getAttribute('data-frid') || 0);
        var xhr = null;
        showDrawerNotice('', true); // a refusal from an earlier try no longer applies
        return whileSaving(function () {
            xhr = jQuery.post({
                url: saveUrl,
                data: new FormData(form),
                cache: false,
                contentType: false,
                processData: false
            });
            return xhr;
        }).then(function (response) {
            // readelements.php has to return an empty body, because the inline-edit caller in
            // entriesdisplay.php alerts any non-empty response to the user as an error. So it says
            // in a header whether anything was actually saved: values the same as what is stored
            // write nothing, and then the list behind the drawer has nothing to refresh.
            var dataChanged = !!(xhr && xhr.getResponseHeader('X-Formulize-Data-Changed') === '1');
            if (dataChanged) { dataChangedDuringSession = true; }
            // and in another, which entry it made, if it made one
            var newEntryId = xhr ? parseInt(xhr.getResponseHeader('X-Formulize-New-Entry'), 10) : 0;
            if (newEntryId && currentFrame && !currentFrame.params.entryId) { currentFrame.params.entryId = newEntryId; }
            // Tell the AI chat's activity log what was just saved. readelements.php cannot report
            // this itself, for the same reason; this side knows what it asked to be saved.
            if (dataChanged && window.formulize && typeof window.formulize.recordActivity === 'function') {
                var frame = currentFrame && currentFrame.params ? currentFrame.params : {};
                window.formulize.recordActivity({
                    event: 'saving-data',
                    fid:   form.getAttribute('data-fid') || frame.fid || null,
                    sid:   frame.sid || null,
                    entry: frame.entryId || null
                });
            }
            // For the same reason, anything it does say means the save was refused, such as for a
            // bad security token.
            var refusal = String(response || '').trim();
            if (refusal) {
                showDrawerNotice(refusal, true);
                return new Promise(function () {});
            }
        });
    }

    // Tell the host page that the drawer session it opened has finished (saved or
    // cancelled), so it can put back whatever state it handed over. The hook belongs to
    // one session, so it is cleared as it fires; a host that wants another one registers
    // it again when it next opens the drawer. (onEntrySaved is deliberately not cleared:
    // initListView registers that once for the life of the page.)
    function notifyHostClosed() {
        var hook = window.formulize.onDrawerClosed;
        window.formulize.onDrawerClosed = null;
        if (typeof hook === 'function') { hook(); }
    }

    // Release locks, close the drawer, and refresh the host (the list, normally), if any
    // data changed while the drawer was open. If the entry was opened over another form, go
    // back to that form instead.
    function closeAndRefresh() {
        var hostNeedsRefresh = dataChangedDuringSession;
        var openedFrame = drawerStack.length ? drawerStack[0] : currentFrame; // not a sub entry's
        var openedEntryId = (openedFrame && openedFrame.params.entryId) ? openedFrame.params.entryId : null;
        dataChangedDuringSession = false;
        releaseEntryLocks();
        if (footEl) { footEl.innerHTML = ''; }
        currentEntryNav = null;
        currentEntryButtons = null;
        drawerStack = [];
        currentFrame = null;
        updateBackButton();
        if (coveredForms.length) {
            uncoverForm(openedEntryId);
            return;
        }
        closeDrawer();
        if (hostNeedsRefresh && typeof window.formulize.onEntrySaved === 'function') {
            window.formulize.onEntrySaved();
        }
        notifyHostClosed();
    }

    // Return to the parent entry (re-fetched, so its subform table reflects whatever
    // happened below it). Assumes any saving/validation has already been handled.
    function popToParent() {
        if (!drawerStack.length) { closeAndRefresh(); return; }
        releaseEntryLocks();
        currentFrame = drawerStack.pop();
        fetchIntoDrawer(buildEntryUrl(currentFrame.params, currentFrame.page > 1 ? currentFrame.page : 0));
    }

    // Back control: leave the sub entry without saving (warn if it has changes).
    function goBack() {
        if (!drawerStack.length) { return; }
        if (!confirmDiscardIfChanged()) { return; }
        popToParent();
    }

    // Save and stay on the entry — what the screen's Save button does full screen
    // (submitForm to the same page / validateAndSubmit without 'leave'). The save goes
    // through the elements-only endpoint, which persists the page and re-renders it, so a
    // brand new entry comes back as the saved entry rather than a fresh blank form.
    function saveAndStay() {
        if (typeof jQuery === 'undefined') { return; }
        var form = bodyEl ? bodyEl.querySelector('form') : null;
        if (!form || !currentFrame) { return; }
        if (currentEntryNav) {
            goToPage(currentEntryNav.currentPage); // which validates
            return;
        }
        if (!formHasChanges()) { showDrawerNotice(S().noChanges); return; }
        if (!validateCurrentForm(form, saveAndStay)) { return; }
        form.querySelectorAll('input[type="hidden"]').forEach(function (i) { i.disabled = false; });
        var fd = new FormData(form);
        fd.append('formulize_save', '1');
        releaseEntryLocks(); // the re-render acquires its own
        fetchIntoDrawer(buildEntryUrl(currentFrame.params, 0, writeAddress(form)), { method: 'POST', body: fd }, true);
    }

    // Save and leave the entry. At the top level this closes the drawer and refreshes
    // the list; in a sub entry it returns to the parent instead.
    function saveEntryFromDrawer() {
        if (typeof jQuery === 'undefined') { return; }
        var form = bodyEl ? bodyEl.querySelector('form') : null;
        if (!form) { return; }
        // nothing to save, so this is just "leave" - which is what the full screen save
        // and leave button does with an untouched form too
        if (!formHasChanges()) {
            if (drawerStack.length) { popToParent(); } else { closeAndRefresh(); }
            return;
        }
        if (!validateCurrentForm(form, saveEntryFromDrawer)) { return; }
        saveCurrentPage(form).then(drawerStack.length ? popToParent : closeAndRefresh);
    }

    // Navigate to another page of a multi-page entry form. Navigation (forwards or
    // backwards) validates the current page first and blocks on invalid required
    // fields, matching how Formulize behaves elsewhere. If the page has changes it is
    // saved as part of the same request — the endpoint runs readelements.php and then
    // renders the target page; otherwise we just fetch the target page. A new entry
    // created on the first save is carried into later pages by the endpoint, so no id
    // tracking is needed.
    // Returns false when the move was refused because the current page does not
    // validate, so a caller can say so rather than looking inert. A move waiting on the
    // server's answer to a check isn't refused: it goes ahead, or not, when the answer comes.
    function goToPage(targetPage) {
        if (typeof jQuery === 'undefined' || !currentEntryNav) { return false; }
        var form = bodyEl ? bodyEl.querySelector('form') : null;
        if (!form) { return false; }
        var changed = formHasChanges();
        if (!validateCurrentForm(form, function () { goToPage(targetPage); }, !changed)) { return actionIsWaiting(); }

        var url = buildEntryUrl({
            sid:     currentEntryNav.screenId,
            fid:     form.getAttribute('data-fid') || '',
            frid:    form.getAttribute('data-frid') || 0,
            entryId: currentEntryNav.entryId || '',
            addMultiple: !!(currentFrame && currentFrame.params.addMultiple)
        }, targetPage, changed ? writeAddress(form) : '') + '&prevpage=' + encodeURIComponent(currentEntryNav.currentPage);

        var opts = null;
        if (changed) {
            form.querySelectorAll('input[type="hidden"]').forEach(function (i) { i.disabled = false; });
            var fd = new FormData(form);
            fd.append('formulize_save', '1');
            opts = { method: 'POST', body: fd };
        }

        releaseEntryLocks(); // release the current page's locks before swapping it out
        // a save in place (saveAndStay) asks for the page it is on, and stays where it was scrolled
        fetchIntoDrawer(url, opts, parseInt(targetPage, 10) === parseInt(currentEntryNav.currentPage, 10), true);
        return true;
    }

    // Finish a multi-page entry. A screen with a thanks page goes there, saving on the
    // way, as full screen does. One without saves the final page (if changed) and leaves.
    function finishDrawer() {
        if (currentEntryNav && currentEntryNav.hasThanksPage) {
            goToPage(currentEntryNav.thanksPage);
            return;
        }
        var form = bodyEl ? bodyEl.querySelector('form') : null;
        if (!form || !formHasChanges()) { leaveFinishedEntry(); return; }
        if (!validateCurrentForm(form, finishDrawer)) { return; }
        saveCurrentPage(form).then(leaveFinishedEntry);
    }

    // The leave control of a multi-page screen: page one's Save and Go Back slot, or the
    // save and leave button of a screen with tabs. Full screen sends it to the thanks
    // page, so a screen with one goes there here too. Otherwise it saves and leaves.
    function saveAndLeaveEntry() {
        if (currentEntryNav && currentEntryNav.hasThanksPage) {
            goToPage(currentEntryNav.thanksPage);
            return;
        }
        saveEntryFromDrawer();
    }

    // The drawer's done destination: close and refresh the list, or in a sub entry go
    // back to the parent.
    function leaveFinishedEntry() {
        if (drawerStack.length) { popToParent(); } else { closeAndRefresh(); }
    }

    // Release any entry locks acquired by the loaded form (defined by the endpoint).
    function releaseEntryLocks() {
        if (typeof window.removeDrawerEntryLocks === 'function') {
            try { window.removeDrawerEntryLocks(); } catch (e) { /* nothing to release */ }
        }
    }

    // ---- Subform actions -------------------------------------------------------
    // The subform element's markup calls core's add_sub/goSub/sub_del/sub_clone. In
    // the drawer those are stubs (emitted by the elements-only endpoint) that delegate
    // here, and the drawer plays the role core's jQuery-UI modal plays on full page
    // loads: the sub entry is swapped in as the drawer's current form, with Back
    // returning to the parent. Server-side linking/deleting/cloning is the same core
    // code either way.
    function subformAction(action, args) {
        if (typeof jQuery === 'undefined' || !bodyEl) { return; }
        var form = bodyEl.querySelector('form');
        if (!form) { return; }

        if (action === 'edit') {
            // core saves the parent when drilling into a sub; mirror that so parent
            // changes aren't lost, but skip the round trip when nothing changed
            if (formHasChanges()) {
                if (!validateCurrentForm(form, function () { subformAction(action, args); })) { return; }
                saveCurrentPage(form).then(function () { descendToSub(args); });
            } else {
                descendToSub(args);
            }
            return;
        }

        if (action === 'add') {
            if (!validateCurrentForm(form, function () { subformAction(action, args); })) { return; }
            addSubEntry(form, args);
            return;
        }

        if (action === 'delete' || action === 'clone') {
            if (!bodyEl.querySelectorAll('.delbox:checked').length) { return; }
            var msg = action === 'delete' ? S().confirmDelete : S().confirmDuplicate;
            if (!window.confirm(msg)) { return; }
            var deleteOrClone = function () {
                // Full screen puts the flag in the form before it validates, so that entries about to
                // be deleted aren't validated (see _drawValidationJS in formdisplay.php). It's only
                // here for that: subDeleteClone sends its own.
                var flag = null;
                if (action === 'delete') {
                    flag = document.createElement('input');
                    flag.type = 'hidden';
                    flag.name = 'deletesubsflag';
                    flag.value = args.subFid;
                    form.appendChild(flag);
                }
                var ok = validateCurrentForm(form, deleteOrClone);
                if (flag) { form.removeChild(flag); }
                if (ok) { subDeleteClone(form, action, args); }
            };
            deleteOrClone();
        }
    }

    // Snapshot the current entry onto the stack before loading a sub entry over it.
    function pushCurrentFrame() {
        if (!currentFrame) { return; }
        currentFrame.title = titleEl ? titleEl.textContent : '';
        drawerStack.push(currentFrame);
    }

    // Open an existing sub entry as the drawer's current form. The endpoint resolves
    // the subform element's configured display screen from subformElementId.
    function descendToSub(args) {
        releaseEntryLocks();
        pushCurrentFrame();
        currentFrame = { params: { fid: args.subFid, entryId: args.entryId, subformElementId: args.subformElementId }, page: 0 };
        fetchIntoDrawer(buildEntryUrl(currentFrame.params));
    }

    // "Add new" on a subform element: one request that saves the parent's page (when
    // changed, and always for a brand-new parent — it must exist to be linked to),
    // creates the linked sub entries server-side, and returns the first new sub
    // entry's form, which becomes the drawer's current form. When the subform element
    // says new entries show up as rows, the server renders the parent's page again
    // instead, with the new rows in its subform (see fetchIntoDrawer), so the request
    // asks for the parent's page as it is, the way a subform delete or clone does.
    //
    // The new sub entries belong to the entry the subform element is drawn in, which
    // add_sub names (args.parentFid, args.parentEntryId), as it does on a full screen
    // form. That is usually the drawer's entry. But a subform can be drawn inside an
    // entry of another subform on the same form (a Full Form subform shows its entries
    // with their own subforms), and then its parent is that nested entry, not the
    // drawer's. An entry add_sub knows only as 'new' is the drawer's own entry, which
    // the save in this request creates.
    function addSubEntry(form, args) {
        form.querySelectorAll('input[type="hidden"]').forEach(function (i) { i.disabled = false; });
        var fd = new FormData(form);
        var formFid  = form.getAttribute('data-fid')  || args.parentFid || '';
        var formFrid = form.getAttribute('data-frid') || args.frid      || 0;
        var drawerEntryId = (currentFrame && currentFrame.params.entryId) ? currentFrame.params.entryId : '';
        var namedEntryId = /^[1-9]\d*$/.test(String(args.parentEntryId || '')) ? String(args.parentEntryId) : '';
        var parentFid = args.parentFid || formFid;
        var nested = String(parentFid) !== String(formFid) || (namedEntryId !== '' && namedEntryId !== String(drawerEntryId));
        var parentFrid = nested ? (args.frid || 0) : formFrid;
        var parentEntryId = namedEntryId || (nested ? '' : drawerEntryId);
        fd.set('target_sub', args.subFid);
        fd.set('target_sub_fid', parentFid);
        fd.set('target_sub_frid', parentFrid);
        fd.set('target_sub_mainformentry', parentEntryId);
        fd.set('target_sub_subformelement', args.subformElementId);
        fd.set('numsubents', args.numEntries || 1);
        if (formHasChanges() || !drawerEntryId) { fd.set('formulize_save', '1'); }

        var parentParams = currentFrame ? currentFrame.params : { fid: formFid, frid: formFrid };
        var parentPage = (currentFrame && currentFrame.page > 1) ? currentFrame.page : 0;
        var url = buildEntryUrl(parentParams, parentPage, writeAddress(form));

        releaseEntryLocks();
        var parentFrame = currentFrame;
        pushCurrentFrame();
        currentFrame = { params: { fid: args.subFid, entryId: '', subformElementId: args.subformElementId }, page: 0 };
        fetchIntoDrawer(url, { method: 'POST', body: fd }).then(function (meta) {
            // a brand-new parent was saved as part of this request; record its real id so
            // Back reloads the saved entry rather than a blank form. A nested parent is
            // not the drawer's entry, so its id is no use here.
            if (meta && meta.parentEntryId && parentFrame && !nested) { parentFrame.params.entryId = meta.parentEntryId; }
        });
    }

    // Delete or clone the checked sub entries: re-fetch the parent with the core flag
    // set; displayForm processes the flag (permission-checked) during the re-render,
    // so the response is the parent with its subform table updated. Stack is unchanged.
    function subDeleteClone(form, action, args) {
        form.querySelectorAll('input[type="hidden"]').forEach(function (i) { i.disabled = false; });
        var fd = new FormData(form); // includes the checked delbox values
        fd.set(action === 'delete' ? 'deletesubsflag' : 'clonesubsflag', args.subFid);
        if (formHasChanges()) { fd.set('formulize_save', '1'); }
        var p = currentFrame ? currentFrame.params : {};
        var page = (currentFrame && currentFrame.page > 1) ? currentFrame.page : 0;
        releaseEntryLocks();
        fetchIntoDrawer(buildEntryUrl(p, page, writeAddress(form)), { method: 'POST', body: fd }, true);
    }

    // ---- Closing ---------------------------------------------------------------

    // Every way of dismissing the entry panel ends up here -- the screen's done/close
    // button, the header close button, the scrim, Escape, and the public close() -- so
    // the unsaved-changes warning lives here rather than being repeated at each call
    // site. Save and leave does not come through here (closeAndRefresh closes directly),
    // so a successful save never prompts. Save and stay does end here eventually, but it
    // resets window.formulizechanged on the re-render, so it does not prompt either
    // unless the user has edited the form again since.
    function closeEntryDrawer() {
        // The discard warning runs first, and nothing is torn down until it passes:
        // choosing to stay must leave the drawer exactly as it was, including the
        // pending-refresh flag below.
        if (!confirmDiscardIfChanged()) { return; }
        // Save can leave the drawer open, so a session may end with saved changes the
        // list behind it has not seen yet.
        closeAndRefresh();
    }

    // Closing the AI panel must leave it intact — no lock release (it holds none) and
    // no teardown of the entry state, which belongs to the other panel and is still
    // valid.
    function closeCurrentDrawer() {
        if (drawerMode === 'popup') {
            closePopupInDrawer();
            return;
        }
        if (drawerMode === 'ai') {
            closeDrawer();
            return;
        }
        closeEntryDrawer();
    }

    // Back only ever means "up one subform level", which is an entry-panel notion.
    function handleBack() {
        if (drawerMode !== 'entry') { return; }
        goBack();
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && !drawer.hidden) { closeCurrentDrawer(); }
    });

    // ---- List of entries wiring ------------------------------------------------

    // Point a list of entries at the drawer. Core emits the call (see
    // interfaceJavascript() in entriesdisplay.php) for every theme, honouring the
    // screen's "edit destination" setting, so no theme template has to know anything
    // about the drawer to get this behaviour.
    //
    // config: { fid, frid, sid, editDestination } - sid is the screen the list opens
    // entries in full screen; a screen passed to goDetails() overrides it, as it does there.
    function initListView(config) {
        config = config || {};
        // 'screen' leaves Formulize's default goDetails/addNew in place, so the edit
        // icon navigates to the full form screen as it always has.
        if (config.editDestination !== 'drawer') { return; }

        function openEntry(entryId, sid, addMultiple) {
            if (sid) {
                // a screen named by the template's own link: the entry id is the template's
                // to get right for that screen's form, so full screen shows it as given
                openEntryInDrawer({ fid: config.fid, frid: config.frid, entryId: entryId, sid: sid });
                return;
            }
            // the list's configured screen may be on another form in the relationship;
            // the endpoint maps the list's entry onto that form, as full screen does
            openEntryInDrawer({ fid: config.fid, frid: config.frid, entryId: entryId, sid: config.sid || '',
                                entryFid: config.fid, entryFrid: config.frid, addMultiple: addMultiple });
        }

        // Formulize's list markup calls goDetails(entry, screen) from the edit icon's
        // onclick and addNew() from the Add button. Both are plain page-navigating
        // functions defined by interfaceJavascript(); overriding them on window is what
        // redirects the same affordances into the drawer without touching the markup.
        window.goDetails = function (entryId, screen) { openEntry(entryId, screen || ''); };
        // addNew() with no flag is Add Multiple Entries (and Add on a one entry form, which
        // shows the user's entry whatever this says); 'single' is Add. 'proxy' is not
        // handled in the drawer yet, see drawer-vs-full-screen-plan.md.
        window.addNew    = function (flag) { openEntry('', '', !flag); };

        // After a drawer save, reload the list by submitting its controls form.
        // showLoading() captures the current scroll position and preserves all active
        // filters, sorting, and paging (they live as hidden fields in the controls
        // form), so the refreshed list reflects the change in place.
        window.formulize.onEntrySaved = function () {
            if (typeof showLoading === 'function') {
                showLoading();
            } else {
                window.location.reload();
            }
        };
    }

    // ---- Public API ------------------------------------------------------------

    window.formulize.drawer = {
        open: openDrawer,
        close: closeCurrentDrawer,
        openEntry: openEntryInDrawer,
        openNewEntry: openNewEntryOver,
        openAI: openAIInDrawer,
        openPopup: openPopupInDrawer,
        saveEntry: saveEntryFromDrawer,
        subformAction: subformAction,
        retryAfterValueCheck: retryAfterValueCheck,
        save: saveAndStay,
        initListView: initListView,
        isOpen: drawerIsOpen
    };

    // A theme's "open the AI assistant" affordance only has to carry the .js-open-ai
    // class and a real href to /ai/ (so it still works as a full page without JS);
    // the drawer takes it over here.
    function bindAILink() {
        Array.prototype.forEach.call(document.querySelectorAll('.js-open-ai'), function (aiLink) {
            aiLink.addEventListener('click', function (e) {
                e.preventDefault();
                // On the assistant's own page (/ai/) it is already open, full size. A second
                // copy in the drawer would share its element ids and break both, so the link
                // just takes the person to the message box there.
                var fullPage = document.getElementById('ai-assistant-container');
                if (fullPage && !fullPage.closest('.formulize-drawer')) {
                    var input = document.getElementById('user-input');
                    if (input && !input.disabled) { input.focus(); }
                    return;
                }
                openAIInDrawer();
            });
        });
    }

    // This file can be loaded from the head (footer.php publishes it site-wide) or
    // from within the page body, so cover both: wait for the document when it is
    // still parsing, bind immediately when it is not.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindAILink);
    } else {
        bindAILink();
    }
}());
