<?php
// Generalized "elements only" form renderer for AJAX contexts. The right slide-out
// drawer uses this for everything it shows: an entry opened from a list, and (since the
// subform modal was replaced by the drawer) sub entries opened from a subform element.
// See ai-context/drawer.md.
//
// Renders a form (optionally via a configured screen) as an elements-only <form>,
// suitable for injection into a host page. The host is responsible for submitting
// the collected data to readelements.php in the standard Formulize manner.
//
// GET parameters:
//   fid       - form id (fallback when no sid is supplied; with sid it is derived from the screen)
//   entry_id  - numeric entry id to edit; anything else (or 0/'new') renders a blank new entry
//   frid      - relationship form id (optional; with sid it is derived from the screen)
//   sid       - screen id to render (optional). When present, fid/frid come from the screen.
//   formname  - DOM id for the wrapping <form> and the validation function suffix
//               (sanitized; defaults to 'formulize_drawer')
//   subformElementId - when loading a sub entry from a subform element (fid = the sub's
//               form id), resolves the screen configured on that element
//               (get_display_screen_for_subform) instead of the form's default screen.
//   entry_fid / entry_frid - the form and relationship entry_id belongs to, when that may
//               not be the screen's form (an entry picked in a list whose view entry screen
//               is on another form). The entry is mapped onto the screen's form the way full
//               screen does it (determineViewEntryScreenEntryId).
//
// POST parameters, for a new entry that starts with values, because it's for a new value typed
// in an autocomplete: formulize_newValueElement and the others that
// formulize_startingValuesForNewEntry() in functions.php describes.
//
// Subform actions (POST, mirroring the flags core's full-page flow uses):
//   target_sub / target_sub_fid / target_sub_frid / target_sub_mainformentry /
//   target_sub_subformelement / numsubents
//             - after the optional formulize_save, create new sub entries linked to the
//               parent entry (same core helpers the full-page flow uses), then render the
//               first new sub entry through the subform's display screen, which the host
//               swaps in as the current form (drawer "Add" flow). When the subform element
//               says new entries show up as rows, render the requested parent again instead,
//               with the new rows in its subform (the meta's newSubEntriesAsRows is true).
//   deletesubsflag / clonesubsflag + delbox* checkboxes
//             - handled inside displayForm() during the re-render; no code here.

require_once '../../../mainfile.php';
require_once 'formdisplay.php';
require_once 'functions.php';
icms::$logger->disableLogger();
while(ob_get_level()) {
    ob_end_clean();
}
include XOOPS_ROOT_PATH.'/header.php'; // need to initialize the theme object even though we're not displaying a full page

$fid      = isset($_GET['fid'])  ? intval($_GET['fid'])  : 0;
$frid     = isset($_GET['frid']) ? intval($_GET['frid']) : 0;
$sid      = isset($_GET['sid'])  ? intval($_GET['sid'])  : 0;
$entry_id = (isset($_GET['entry_id']) AND is_numeric($_GET['entry_id']) AND $_GET['entry_id'] > 0) ? intval($_GET['entry_id']) : "";

$formname = isset($_GET['formname']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['formname']) : '';
if(!$formname) {
    $formname = 'formulize_drawer';
}

// Loading a sub entry (drawer edit-sub flow): resolve the screen configured on the
// subform element, the same way the subform modal endpoint does. Whether the user may
// see the entry is checked when it is rendered, as it is for every entry shown here.
$subformElementId = isset($_GET['subformElementId']) ? intval($_GET['subformElementId']) : 0;
if(!$sid AND $fid AND $subformElementId) {
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    if($subformElementObject = $element_handler->get($subformElementId)) {
        if($resolvedSid = get_display_screen_for_subform($subformElementObject)) {
            $sid = intval($resolvedSid);
        }
    }
}

// When no screen is supplied, fall back to the form's default form screen so the
// entry renders through that screen's templates rather than the plain displayForm()
// output. The list drawer passes the screen its list opens entries in, so this is for
// callers that pass only a fid. If the form has no default screen configured, $sid
// stays 0 and we render with displayForm() below.
if(!$sid AND $fid) {
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    if($formObject = $form_handler->get($fid)) {
        $sid = intval($formObject->getVar('defaultform'));
    }
}

// A screen renders, and the host saves, against the screen's own form and relationship, as
// full screen does. So from here on $fid and $frid are what is being rendered, which is not
// necessarily what the request asked for.
$screen_handler = xoops_getmodulehandler('screen', 'formulize');
if($screen = ($sid ? $screen_handler->get($sid) : false)) {
    $fid  = $screen->getVar('fid');
    $frid = $screen->getVar('frid');
}

// An entry picked in a list, opening in a screen on another form in the list's relationship:
// show the entry in that dataset which is on the screen's form, as full screen does. Whether
// the user may see that entry is checked when it is rendered.
$entryFid  = isset($_GET['entry_fid'])  ? intval($_GET['entry_fid'])  : 0;
$entryFrid = isset($_GET['entry_frid']) ? intval($_GET['entry_frid']) : 0;
if($screen AND $entry_id AND $entryFid AND $entryFid != $screen->getVar('fid')) {
    $entry_id = determineViewEntryScreenEntryId($entryFrid, $entryFid, $entry_id, $screen);
    $entry_id = (is_numeric($entry_id) AND $entry_id > 0) ? intval($entry_id) : "";
}

// A new entry from a map screen's Add button starts out with the point that was clicked on the map, for that screen's
// latitude and longitude elements. Only when the map is on the form being drawn and the user can add from it, and
// only the point is taken from the request, checked as a pair of numbers (see formulize_mapScreenNewEntryPrefill).
if($entry_id === "" AND !empty($_GET['prefill_map'])) {
    $prefillMapScreen = xoops_getmodulehandler('mapScreen', 'formulize')->get(intval($_GET['prefill_map']));
    if($prefillMapScreen AND $prefillMapScreen->getVar('type') == 'map' AND $prefillMapScreen->getVar('fid') == $fid
        AND formulize_mapScreenCanAdd($prefillMapScreen, $fid)) {
        formulize_setNewEntryPrefill($fid, formulize_mapScreenNewEntryPrefill($prefillMapScreen, $_GET));
    }
}

// Multi-page navigation: the drawer drives paging through this endpoint. `page` is the
// page to render and `prevpage` is the page being left, which we encode as "page-sid"
// the way displayFormPages expects so it honours the request even in elements-only mode.
// When `formulize_save` is set we first save the submitted page's data via readelements.php
// (exactly as a normal full-page load would), then render the requested page. A new entry
// created on the first save is carried into later pages automatically by displayFormPages'
// newEntryIds resolution, so the client never has to track the new entry id itself.
$targetPage = isset($_REQUEST['page'])     ? intval($_REQUEST['page'])     : 0;
$prevPage   = isset($_REQUEST['prevpage']) ? intval($_REQUEST['prevpage']) : 0;

// Add Multiple Entries, from a list: each save brings the form back blank, for the next entry. Full screen
// the list turns on the screen's reload blank for this (see the ventry handling in entriesdisplay.php), and
// so does this endpoint, below. That only works if the entry just saved isn't put in place first.
$addMultiple = !empty($_REQUEST['addmultiple']);

// Nothing is printed until the end of the file, where the response is put together from the
// pieces worked out on the way. So what the response says can depend on everything that
// happened, and an error part way through (which the catch-all handler in include/common.php
// turns into a message) leaves nothing half-printed ahead of it.
$saveMessages = '';
if(isset($_POST['formulize_save']) AND $_POST['formulize_save']) {
    // readelements.php saves the posted page and sets the saved/new entry id globals. If it
    // refuses the save it says so, and that message leads the response.
    ob_start();
    include XOOPS_ROOT_PATH.'/modules/formulize/include/readelements.php';
    $saveMessages = ob_get_clean();
    // A save that created the entry leaves the client knowing it only as 'new'. Resolve the
    // real id here so the re-render shows the entry that was just written rather than a
    // fresh blank form - the same resolution displayFormPages does for later pages, which
    // single page renders (the drawer's Save button) need too. Not when adding multiple entries, where the
    // form comes back blank instead.
    if(!$entry_id AND !$addMultiple AND $fid AND isset($GLOBALS['formulize_newEntryIds'][$fid][0]) AND $GLOBALS['formulize_newEntryIds'][$fid][0]) {
        $entry_id = intval($GLOBALS['formulize_newEntryIds'][$fid][0]);
    }
}

// Subform add-new (drawer "Add" flow): create the requested linked sub entries with the
// same core helpers the full-page flow uses (see the target_sub block in formdisplay.php,
// which is skipped for elements-only renders), then switch the render target to the first
// new sub entry so the host can swap it in as the current form.
$parentEntryResolved = 0;
$newSubEntriesAsRows = false;
$targetSub = (isset($_POST['target_sub']) AND intval($_POST['target_sub'])) ? intval($_POST['target_sub']) : 0;
if($targetSub) {
    global $xoopsUser;
    $actionUid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;
    $parentFid  = isset($_POST['target_sub_fid'])  ? intval($_POST['target_sub_fid'])  : $fid;
    $parentFrid = isset($_POST['target_sub_frid']) ? intval($_POST['target_sub_frid']) : $frid;
    // the parent may have been created by the readelements save just above, in which case
    // the client only knows it as 'new' — resolve the real id from the save's globals
    $parentEntryResolved = (isset($_POST['target_sub_mainformentry']) AND is_numeric($_POST['target_sub_mainformentry'])) ? intval($_POST['target_sub_mainformentry']) : 0;
    if(!$parentEntryResolved AND isset($GLOBALS['formulize_newEntryIds'][$parentFid][0])) {
        $parentEntryResolved = intval($GLOBALS['formulize_newEntryIds'][$parentFid][0]);
    }
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $subformElementObject = $element_handler->get(intval($_POST['target_sub_subformelement']));
    $newSubEntryId = 0;
    // directly-reachable endpoint: require view access to the parent entry and
    // permission to create entries on the target subform (writeNewEntry checks nothing)
    if($parentEntryResolved AND $subformElementObject
        AND security_check($parentFid, $parentEntryResolved, $actionUid)
        AND formulizePermHandler::user_can_edit_entry($targetSub, $actionUid, 'new')) {
        list($elementq, $element_to_write, $value_to_write, $value_source, $value_source_form, $alt_element_to_write) =
            formulize_subformSave_determineElementToWrite($parentFrid, $parentFid, $parentEntryResolved, $targetSub);
        $subformElementEleValue = $subformElementObject->getVar('ele_value');
        $numSubEnts = max(1, min(99, intval($_POST['numsubents'])));
        list($subEntryNew, $subEntriesWritten) = formulize_subformSave_writeNewEntry(
            $element_to_write, $value_to_write, $parentFid, $parentFrid, $targetSub, $parentEntryResolved,
            $subformElementEleValue[7], $subformElementEleValue[5], getEntryOwner($parentEntryResolved, $parentFid), $numSubEnts);
        if(count((array) $subEntriesWritten)) {
            $newSubEntryId = intval($subEntriesWritten[0]);
        }
    }
    // The subform element's setting for new entries decides whether the new sub entry opens
    // or shows up as a row, the same as on a full screen form: 'drawer' opens it, 'full_screen'
    // opens it when its screen is a multipage screen (displayForm only jumps into those), and
    // anything else adds a row to the subform. In the drawer, opening means showing it as the
    // drawer's current form, with Back returning to the parent.
    $subSid = $subformElementObject ? intval(get_display_screen_for_subform($subformElementObject)) : 0;
    $subScreen = $subSid ? $screen_handler->get($subSid) : false;
    $newEntryMode = $subformElementObject ? formulize_subformNewEntryMode($subformElementObject->getVar('ele_value')) : 'drawer';
    $openNewSubEntry = ($newEntryMode == 'drawer' OR ($newEntryMode == 'full_screen' AND $subScreen AND $subScreen->getVar('type') == 'multiPage'));
    // a row needs an entry to show, so in the uid-link case, where writeNewEntry creates nothing
    // and linking happens on save, the blank new entry opens instead, as it always has
    $newSubEntriesAsRows = (!$openNewSubEntry AND $newSubEntryId);
    if($newSubEntriesAsRows) {
        // render the parent again, as requested, so its subform shows the new rows. If the save
        // above created the parent, show the entry it created.
        if(!$entry_id AND $parentEntryResolved) {
            $entry_id = $parentEntryResolved;
        }
    } else {
        // switch the render target to the new sub entry
        $fid = $targetSub;
        $entry_id = $newSubEntryId ? $newSubEntryId : "";
        $sid = $subSid;
        if($screen = $subScreen) {
            $fid  = $screen->getVar('fid');
            $frid = $screen->getVar('frid');
        }
        // page state posted along with the parent's fields belongs to the parent, not the sub
        unset($_POST['formulize_currentPage'], $_POST['formulize_prevPage']);
        $targetPage = 0;
        $prevPage = 0;
        // and so does adding multiple entries
        $addMultiple = false;
    }
}

if($screen AND $addMultiple) {
    $screen->setVar('reloadblank', 1);
}

if($screen AND $targetPage > 0) {
    $_POST['formulize_currentPage'] = $targetPage.'-'.$screen->getVar('sid');
    if($prevPage > 0) {
        $_POST['formulize_prevPage'] = $prevPage.'-'.$screen->getVar('sid');
    }
}

// Whether the user may see the entry. displayForm() decides this too, when it renders, and that is
// what keeps the entry from being shown. Deciding it here as well is so that a refusal is all the
// response says: rendered, a refusal comes back inside the form, and the drawer shows the form's
// buttons under it as though there were something to save. Only for an entry that exists: for a
// new one, displayForm() first works out which entry a one-entry-per-user form means, so only it
// can say.
if($entry_id AND !security_check($fid, $entry_id)) {
    print $saveMessages.formulize_noPermissionMessage();
    exit();
}

// In elements-only mode Formulize normally assumes the form is embedded in a host
// page that already bootstrapped the form JS (FORMULIZE, the jQuery show/hide
// override, conditional element handling). The drawer is opened from a list page
// that has none of that, so emit the missing bootstrap here. The show/hide override
// is guarded so repeated drawer opens don't stack wrappers.
global $xoopsUser;
$bootstrapUid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;
$bootstrapJs = "<script type='text/javascript'>
if(!window.formulizeShowHideOverrideApplied) {
    (function (\$) {
        \$.each(['show', 'hide'], function (i, ev) {
            var el = \$.fn[ev];
            \$.fn[ev] = function () { this.trigger(ev); return el.apply(this, arguments); };
        });
    })(jQuery);
    window.formulizeShowHideOverrideApplied = true;
}
// Form-page globals the element validation/save code expects. Normally set by
// drawJavascript(), which is skipped in elements-only mode. Guarded so a host page
// that already defines them (a real form page) is not clobbered.
if(typeof formulizechanged === 'undefined') { window.formulizechanged = 0; }
".formulize_formChangedJs()."
if(typeof formulize_javascriptFileIncluded === 'undefined') { window.formulize_javascriptFileIncluded = []; }
if(typeof formulize_xhr_returned_check_for_unique_value === 'undefined') { window.formulize_xhr_returned_check_for_unique_value = []; }
// The screen and relationship in FORMULIZE are the page's, so a form screen's own are left alone. A page with none gets
// those of the form the drawer is showing. Conditional elements in the drawer don't depend on it, because each one has
// its own form's (see drawJavascriptForConditionalElements()).
if(typeof FORMULIZE === 'undefined' || FORMULIZE.SET_BY_DRAWER) {
    window.FORMULIZE = {
        XOOPS_URL : '".XOOPS_URL."',
        XOOPS_UID : ".$bootstrapUid.",
        SCREEN_ID : ".intval($sid).",
        FRID : ".intval($frid).",
        SET_BY_DRAWER : true
    };
}
".formulize_otherBoxFocusJs()."</script>\n";

// A new entry that starts with values shows them in its form (see getEntryValues() in formdisplay.php). They're also put
// where conditions look for values that aren't saved yet, so conditional elements that depend on them are right.
$startingValuesFields = '';
if(!$entry_id AND $startingValues = formulize_startingValuesForNewEntry($fid)) {
    foreach($startingValues as $startingHandle => $startingValue) {
        $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'][$startingHandle] = $startingValue;
        $startingApiValue = prepvalues($startingValue, $startingHandle, 'new');
        $GLOBALS['formulize_asynchronousFormDataInAPIFormat']['new'][$startingHandle] = (is_array($startingApiValue) AND count($startingApiValue) == 1) ? $startingApiValue[0] : $startingApiValue;
    }
    $startingValuesFields = formulize_startingValuesHiddenFields();
}

// This request draws a form for the drawer. See formulize_renderingInDrawer() in formdisplay.php for what that changes.
$GLOBALS['formulize_renderingInDrawer'] = true;

// What was shown, for the activity log below: the screen's title, or the form's title when
// rendering without a screen. The drawer header's title is decided after the render, because
// on a form screen it depends on the page shown.
$drawerTitle = '';
if($screen) {
    $drawerTitle = trans($screen->getVar('title'));
} elseif($fid) {
    $titleFormHandler = xoops_getmodulehandler('forms', 'formulize');
    if($titleFormObject = $titleFormHandler->get($fid)) {
        $drawerTitle = trans($titleFormObject->getVar('title'));
    }
}

// Subform interaction stubs. The subform element's markup hardcodes onclick calls to
// add_sub/goSub/goSubModal/sub_del/sub_clone, which are defined by drawJavascript() on
// full page loads but skipped in elements-only mode. Install delegates that hand the
// action to the host (window.formulize.drawer.subformAction) so the host can drive its
// own UI: the drawer swaps the sub entry in, with Back returning to the parent.
//
// The host page may already define these globally - that is exactly the case when a form
// screen loaded as a full page opens one of its sub entries in the drawer, because
// drawJavascript() has run for the page's own form. So rather than only defining them
// when absent, each delegate wraps whatever was there: while a drawer panel is showing,
// the click can only have come from inside the drawer, so it routes to the drawer; with
// the drawer closed it falls through to the page's original function, which still drives
// the page's own subform tables exactly as before. Installed once per page - a second
// fragment load (paging, drilling deeper) must not wrap the wrapper and lose the
// original.
$subformStubsJs = "<script type='text/javascript'>
(function() {
    var subformHook = function(action, args) {
        if(window.formulize && window.formulize.drawer && typeof window.formulize.drawer.subformAction === 'function') {
            window.formulize.drawer.subformAction(action, args || {});
        }
    };
    var drawerShowing = function() {
        return !!(window.formulize && window.formulize.drawer
            && typeof window.formulize.drawer.isOpen === 'function' && window.formulize.drawer.isOpen());
    };
    var install = function(name, drawerImplementation) {
        var pageImplementation = window[name];
        if(pageImplementation && pageImplementation.formulizeDrawerDelegate) { return; }
        var delegate = function() {
            if(drawerShowing()) { return drawerImplementation.apply(null, arguments); }
            if(typeof pageImplementation === 'function') { return pageImplementation.apply(null, arguments); }
        };
        delegate.formulizeDrawerDelegate = true;
        window[name] = delegate;
    };
    install('add_sub', function(sfid, numents, instance_id, frid, fid, mainformentry, subformelement, modal, parent_subformelement) {
        subformHook('add', { subFid: sfid, numEntries: numents, frid: frid, parentFid: fid, parentEntryId: mainformentry, subformElementId: subformelement });
    });
    install('goSub', function(ent, fid, subformElementId) {
        subformHook('edit', { entryId: ent, subFid: fid, subformElementId: subformElementId });
    });
    install('goSubModal', function(ent, fid, frid, mainformFid, mainformEntryId, subformElementId, modalScroll) {
        subformHook('edit', { entryId: ent, subFid: fid, subformElementId: subformElementId });
    });
    install('sub_del', function(sfid, type, parentSubformElement, fid, entry) {
        subformHook('delete', { subFid: sfid });
    });
    install('sub_clone', function(sfid, type, parentSubformElement, fid, entry) {
        subformHook('clone', { subFid: sfid });
    });
})();
</script>\n";

// The render prints as it goes, deep in displayForm() and the screen handlers, so it is caught here
// to go into the response with the rest
ob_start();
if($screen) {
	// NB: this used to overwrite the screen's navstyle and showpageselector to suppress the
	// navigation chrome. Both were already inert - every read of them lives inside the
	// !$elements_only branch of displayFormPages, which is skipped below - and they hid the
	// screen's real configuration from the paging metadata. The drawer now mirrors that
	// configuration (tabs, previous/next) rather than suppressing it, so the screen is
	// rendered with its settings intact.
	// render in elements-only mode so the screen emits just the form fields. Without
	// this the screen renders its full multi-page layout, whose pages are hidden divs
	// driven by navigation JS that never initializes in the drawer's AJAX inject, so
	// nothing is visible. elements_only flattens the pages and drops that chrome.
	$renderHandler = xoops_getmodulehandler($screen->getVar('type').'Screen', 'formulize');
	$renderHandler->render($screen, $entry_id, null, true);
} else {
	displayForm($fid, $entry_id, "", "", "", "", "formElementsOnly");
}
$renderedElements = ob_get_clean();

// The form goes out the way a full screen form does (see formulize_themeForm in formdisplay.php):
// with an empty security token, and addressed to a honeypot. A bot that loads a drawer and submits
// what it finds, on a public form for instance, has nothing to submit that will be accepted, and
// nowhere real to submit it to.
//
// The drawer sends every write to the addresses the form carries (see writeAddress and
// saveAddress in drawer.js): action for a write that renders the form again, data-save-action for
// one that only saves. The real ones go in when someone first interacts with the form, before the
// click that does it reaches anything inside the form, so a button in the form, like a subform's
// Add, already writes to them. Until then they are not here to be read whole: each is split at a
// random point in its file name into two variables with made up names, and a function with a made
// up name puts them back together. The token is filled in a moment after the interaction, as full screen does.
// Bound to the form element itself, so the listeners go with the form when the drawer loads the
// next one.
$tokenElement = new icms_form_elements_Hiddentoken();
$tokenValue = $tokenElement->getValue();
$tokenElement->setValue('');
$honeypotAddress = 'https://bit.ly/2R05JVq';
$madeUpName = function() {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, random_int(15,20));
};
$joinFunctionName = $madeUpName();
$addressPieces = '';
$setAddresses = '';
foreach(array(
    'action' => XOOPS_URL.'/modules/formulize/include/formdisplay-elementsonly.php',
    'data-save-action' => XOOPS_URL.'/modules/formulize/include/readelements.php') as $attribute=>$address) {
    // split inside the file name, before its extension, so neither piece names the endpoint
    $split = random_int(strrpos($address, '/')+3, strrpos($address, '.')-2);
    $firstPiece = $madeUpName();
    $secondPiece = $madeUpName();
    $addressPieces .= "    var $firstPiece = \"".str_replace('"', '%22', substr($address, 0, $split))."\";\n";
    $addressPieces .= "    var $secondPiece = \"".str_replace('"', '%22', substr($address, $split))."\";\n";
    $setAddresses .= "        form.setAttribute('$attribute', $joinFunctionName($firstPiece, $secondPiece));\n";
}
$tokenJs = "<script type='text/javascript'>
(function() {
    var form = document.getElementById('".$formname."');
    if(!form) { return; }
".$addressPieces."    function $joinFunctionName(a, b) {
        return a + b;
    }
    var setAddresses = function() {
".$setAddresses."    };
    var fillToken = function() {
        setTimeout(function() {
            var token = form.querySelector('input[name=\"".$tokenElement->getName()."\"]');
            if(token) { token.value = '".$tokenValue."'; }
        }, 269);
    };
    ['focusin', 'click', 'touchstart'].forEach(function(type) {
        form.addEventListener(type, setAddresses, true);
        form.addEventListener(type, fillToken);
    });
    // The drawer's own requests are the only way this form is sent. Pressing enter in a field would
    // otherwise send it to its action as a page of its own.
    form.addEventListener('submit', function(e) { e.preventDefault(); });
})();
</script>\n";

// The scripts that elements' markup calls, such as a date element's check of its earliest and latest dates. Full screen
// forms and lists print the same ones, so the drawer has them over any page. They go ahead of the form, because a
// script in the form that waits for the page to be ready runs as soon as the drawer puts it in the page.
$elementScripts = formulize_elementScripts();

// the rendered elements, with the security token, and token for deleting entry locks
$formHtml = "<form id='".htmlspecialchars($formname)."' data-fid='".intval($fid)."' data-frid='".intval($frid)."'"
    ." action='".$honeypotAddress."' data-save-action='".$honeypotAddress."' method='post' enctype='multipart/form-data'>\n"
    .$renderedElements
    .$startingValuesFields
    .$tokenElement->render()
    ."<input type='hidden' name='formulize_entry_lock_token' value='".getEntryLockSecurityToken()."'>"
    ."</form>\n"
    .formulize_conditionalHTMLCaptureDiv()
    .$tokenJs;

// Which form buttons this screen presents, and what each is called. Decided by the same
// core code that builds the full screen form's button tray (see formulize_resolveFormButtons
// in formdisplay.php), recorded during the render above, and published here for the form
// that was actually asked for - so a subform rendered inside it cannot answer for it. The
// drawer builds its footer from this, which is what keeps the two surfaces consistent.
$buttonMeta = formulize_elementsOnlyButtonMetaJs($screen, $fid);

// The drawer's header and footer templates: where its title and controls go, and in what order.
// They are the theme's own (templates/screens/<Theme>/default/drawer/headertemplate.php and
// footertemplate.php) or else the system default (templates/screens/default/drawer/), which draw
// the drawer as it has always been drawn. Each control is a placeholder here, which the drawer
// swaps for the real one (see renderEntryFooter and layoutHeader in drawer.js), so the controls
// themselves, and what they do, are the same whatever the template. A template that can't be
// found, or fails, is left out and the drawer uses its built in layout.
$drawerNavMeta = isset($GLOBALS['formulize_elementsOnlyNavMeta'][intval($sid)]) ? $GLOBALS['formulize_elementsOnlyNavMeta'][intval($sid)] : array();
$drawerTemplateVariables = array(
    'form_id' => intval($fid),
    'screen_id' => intval($sid),
    'entry_id' => $entry_id ? intval($entry_id) : 'new',
    'currentPage' => isset($drawerNavMeta['currentPage']) ? $drawerNavMeta['currentPage'] : 1,
    'totalPages' => isset($drawerNavMeta['totalPages']) ? $drawerNavMeta['totalPages'] : 1,
);

// What the drawer header shows: the title full screen shows at the top of the form. A form
// screen shows the page's title when it is set to show page titles, and no title otherwise
// (issue #1095), as decided for the page just rendered by
// formulize_multipageShownPageTitle(). Other screens, and forms with no screen, show
// $drawerTitle. Emitted as JSON so the host can pick it up after injecting.
$drawerHeaderTitle = $drawerTitle;
if($screen AND $screen->getVar('type') == 'multiPage') {
    $drawerHeaderTitle = isset($drawerNavMeta['shownPageTitle']) ? $drawerNavMeta['shownPageTitle'] : '';
}
// entryId/fid let the host track what is actually loaded (the add-new flow renders a
// just-created sub entry the client has never seen); parentEntryId reports the resolved
// parent id so a host that opened a brand-new parent can fix up its navigation state.
// newSubEntriesAsRows says the add-new flow rendered the parent again, with the new sub
// entries as rows in its subform, rather than the first new sub entry. dataChanged says
// whether this request changed any data, by a save, a subform add, delete or clone, or
// anything those set off, so the host knows whether what is behind the drawer is out of date.
$drawerMeta = "<script type=\"application/json\" class=\"formulize-drawer-meta\">".json_encode(array(
    'title' => $drawerHeaderTitle,
    'dataChanged' => formulizeDataHandler::dataChangedThisRequest(),
    'sid' => intval($sid), // the screen rendered, which the drawer remembers its width for
    'fid' => intval($fid),
    'entryId' => $entry_id ? intval($entry_id) : 'new',
    'parentEntryId' => $parentEntryResolved ? $parentEntryResolved : null,
    'newSubEntriesAsRows' => $newSubEntriesAsRows ? true : false,
))."</script>\n";
$drawerPlaceholder = function($slot) {
    return "<span data-formulize-drawer-slot='$slot'></span>";
};
$drawerTemplates = array(
    'header' => formulize_renderDrawerTemplate('headertemplate', $drawerTemplateVariables + array(
        'backButton' => $drawerPlaceholder('back'),
        'formTitle' => $drawerPlaceholder('title'),
        'closeButton' => $drawerPlaceholder('close'),
    )),
    'footer' => formulize_renderDrawerTemplate('footertemplate', $drawerTemplateVariables + array(
        'printableViewButton' => $drawerPlaceholder('printableview'),
        'pageIndicator' => $drawerPlaceholder('pageindicator'),
        'previousPageButton' => $drawerPlaceholder('prev'),
        'closePageButton' => $drawerPlaceholder('close'),
        'nextPageButton' => $drawerPlaceholder('next'),
        'backButton' => $drawerPlaceholder('back'),
        'savePageButton' => $drawerPlaceholder('save'),
    )),
);
$drawerTemplatesJs = "<script type=\"application/json\" class=\"formulize-drawer-templates\">".json_encode($drawerTemplates)."</script>\n";

// Rich text editors, set up by the same code as full screen (formulize_richTextEditorJs() in formdisplay.php), which
// can run again for every form the drawer shows, over a page that has editors of its own. Full screen gets the editor
// library from the theme's head, which this request never draws, so it's loaded here, as a script of its own that the
// drawer's injectFragment() waits for before it runs the next one, and skips if the page has it already, as a form screen
// with a rich text field does. The address has to be the one the theme's head has, or it would be loaded twice, which
// CKEditor refuses.
$editorJs = '';
if(!empty($GLOBALS['formulize_CKEditors'])) {
    $editorJs = "<script type='text/javascript' src='".XOOPS_URL."/editors/CKEditor/ckeditor.js'></script>\n"
        ."<script type='text/javascript'>\n".formulize_richTextEditorJs($GLOBALS['formulize_CKEditors'])."</script>\n";
}

// "Office Use Only" toggle. On a full page load this function is defined by formdisplay.php's
// drawJavascript(), which is skipped in elements-only mode. The ownership/proxy list (and its
// Show/Hide 'Office Use Only' buttons) is still rendered here though, and those buttons call
// officeUseOnlyToggle() via inline onclick. Without this re-emit the drawer button throws
// "officeUseOnlyToggle is not defined". Defined on window so it survives the fragment injector
// re-creating <script> nodes; harmless if the host page has already defined it.
$officeUseOnlyJs = "<script type='text/javascript'>
window.officeUseOnlyToggle = function() {
	jQuery('.formulize-office-use-only-toggle').toggle();
	jQuery('.formulize-office-use-only-content').toggle(250);
	return false;
};
</script>\n";

// The functions that send a request to formulize_xhr_responder.php and act on its answer, which a unique value check
// needs. Lists and form screens print them too, and these are the same ones, so printing them again for each form
// the drawer shows changes nothing over those pages, and gives the drawer them over any other page.
ob_start();
drawXhrJavascript();
$xhrJs = "<script type='text/javascript'>\n".ob_get_clean()."\nif(typeof formulize_xhr === 'undefined') { initialize_formulize_xhr(); }\n</script>\n";

// The checks the drawer makes before it submits the form, which are full screen's, and the form's validation function,
// which is one of them.
$submitStepJs = "<script type='text/javascript'>\n".formulize_submitStepJs()."</script>\n";

// validation + entry-lock cleanup helpers, keyed to this form's name so multiple
// elements-only forms can coexist on a page.
// The element validation code collected here is written for full screen's validation function, so this one takes the
// same arguments. The drawer calls it with leave set to 'drawer', and a check the server has to answer, like a unique
// value check, sends that with its request: formulize_xhr_return() then hands the answer back to the drawer, which
// tries the action again, rather than to full screen's validateAndSubmit(). See formulize_uniqueValueValidationCode().
$validationJs = "<script type='text/javascript'>
".icms_form_Base::safeFocusJS()."
function xoopsFormValidate_".$formname."(leave, myform) {
"
.trim(implode("\n\r", (array) $GLOBALS['formulize_elementsOnlyForm_validationCode']))
."\n\r return true;
}

function removeDrawerEntryLocks() {
".formulize_javascriptForRemovingEntryLocks()."
}

// Leaving the page releases the locks of the form showing at the time. This script runs in the page
// again for every form shown, so each one replaces the function that does it, and the listener that
// calls it is only added once.
window.removeDrawerEntryLocksOnLeave = function() {
    ".formulize_javascriptForRemovingEntryLocks('unload')."
};
if (!window.removeDrawerEntryLocksOnLeaveIsListening) {
    window.removeDrawerEntryLocksOnLeaveIsListening = true;
    window.addEventListener('pagehide', function() {
        window.removeDrawerEntryLocksOnLeave();
    });
}
</script>";

// This request renders no footer, so nothing else would ever hand the browser the events
// it queued. Without this the AI has no idea which entry the person is looking at in the
// drawer — the thing the assistant most needs to know while it is open.
//
// It has to come after the render above, because that is what queues the rendering-form
// event and records which form/entry was actually shown. The drawer title is passed
// explicitly, since document.title still names the host page, not this fragment.
require_once XOOPS_ROOT_PATH.'/modules/formulize/include/writeToFormulizeLog.php';
$activityLogJs = '';
if($activityLog = formulize_activityLogJs($drawerTitle)) {
    $activityLogJs = "\n<script type=\"text/javascript\">".$activityLog."</script>\n";
}

print $saveMessages
    .$bootstrapJs
    .$drawerMeta
    .$subformStubsJs
    .$elementScripts
    .$formHtml
    .$buttonMeta
    .$drawerTemplatesJs
    .$editorJs
    .$officeUseOnlyJs
    .$xhrJs
    .$submitStepJs
    .$validationJs
    .$activityLogJs;
