<?php
// this file handles saving of submissions from the screen_photogallery page of the admin UI

// if we aren't coming from what appears to be save.php, then return nothing
if (!isset($processedValues)) {
    return;
}

$sid = $_POST['formulize_admin_key'];

$screen_handler = xoops_getmodulehandler('photoGalleryScreen', 'formulize');
$screen = $screen_handler->get($sid);

// check if the user has permission to edit the form
if (!$gperm_handler->checkRight("edit_form", $screen->getVar('fid'), $groups, $mid)) {
    return;
}

foreach (array('photo_element', 'caption_element', 'credit_element', 'sort_element', 'gallery_title',
        'date_element', 'description_element', 'link_element', 'link_label') as $setting) {
    $screen->setVar($setting, isset($_POST['screens-' . $setting]) ? $_POST['screens-' . $setting] : '');
}
$screen->setVar('thumbnail_size', (isset($_POST['screens-thumbnail_size']) AND $_POST['screens-thumbnail_size'] == 'large') ? 'large' : 'standard');
$screen->setVar('viewer_source', (isset($_POST['screens-viewer_source']) AND $_POST['screens-viewer_source'] == 'local') ? 'local' : 'cdn');

foreach (array('details_form', 'details_entry', 'link_screen') as $setting) {
    $screen->setVar($setting, isset($_POST['screens-' . $setting]) ? max(0, intval($_POST['screens-' . $setting])) : 0);
}
$screen->setVar('show_credit_line', !empty($_POST['screens-show_credit_line']) ? 1 : 0);

// the picked entries are kept as a clean list of ids
preg_match_all('/\d+/', isset($_POST['screens-picked_entries']) ? (string) $_POST['screens-picked_entries'] : '', $pickedFound);
$screen->setVar('picked_entries', implode(', ', array_unique(array_map('intval', $pickedFound[0]))));

$reloadRequested = !empty($_POST['reload_photogallery_screen_page']);
list($parsedFundamentalFilters, $_POST['reload_photogallery_screen_page']) = parseSubmittedConditions('fundamentalfilters', 'ffdelete');
$_POST['reload_photogallery_screen_page'] = ($reloadRequested OR $_POST['reload_photogallery_screen_page']);
$screen->setVar('fundamental_filters', serialize($parsedFundamentalFilters));

if (!$screen_handler->insert($screen)) {
    print "Error: could not save the photo gallery screen properly: " . $xoopsDB->error();
}

if (isset($_POST['reload_photogallery_screen_page']) AND $_POST['reload_photogallery_screen_page']) {
    print "/* evalnow */ if(redirect=='') { redirect = 'reloadWithScrollPosition();'; }";
}
