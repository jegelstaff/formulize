<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                Copyright (c) 2026 Formulize Incorporated                  ##
###############################################################################
##  Released under the GNU General Public License. See license elsewhere in  ##
##  this distribution for details.                                           ##
###############################################################################

// this file handles saving of submissions from the Activity Lists tab of the form admin page. See ai-context/activity-lists.md

// if we aren't coming from what appears to be save.php, then return nothing
if(!isset($processedValues)) {
	return;
}

// CHECK IF THE FORM IS LOCKED DOWN AND SCOOT IF SO
$fid = intval($_POST['formulize_admin_key']);
$form_handler = xoops_getmodulehandler('forms', 'formulize');
if(!$formObject = $form_handler->get($fid)) {
	return;
}
if($formObject->getVar('lockedform') OR $formObject->getVar('tableform')) {
	return;
}
// check if the user has permission to edit the form
$gperm_handler = xoops_gethandler('groupperm');
if(!$gperm_handler->checkRight("edit_form", $fid, $xoopsUser->getGroups(), getFormulizeModId())) {
	return;
}

$activityLists_handler = xoops_getmodulehandler('activityLists', 'formulize');
$needsReload = false;

// what can be chosen has to belong to this form
$validElementIds = array_map('intval', array_keys((array) $formObject->getVar('elementsWithData')));
$validScreenIds = array();
$screen_handler = xoops_getmodulehandler('screen', 'formulize');
foreach($screen_handler->getObjects(null, $fid) as $screen) {
	$validScreenIds[] = intval($screen->getVar('sid'));
}
$member_handler = xoops_gethandler('member');
$validGroupIds = array_map('intval', array_keys($member_handler->getGroupList()));

$submittedLists = (isset($_POST['activity_lists']) AND is_array($_POST['activity_lists'])) ? array_map('intval', $_POST['activity_lists']) : array();
$submittedOrder = isset($_POST['activity_order']) ? array_map('intval', explode(',', $_POST['activity_order'])) : array();
$deleteListId = isset($_POST['activity_delete']) ? intval($_POST['activity_delete']) : 0;
$conditionToDelete = isset($_POST['activity_conditionsdelete']) ? (string) $_POST['activity_conditionsdelete'] : '';
$lastPosition = 0;

$changedGroupIds = array(); // groups a list was given or taken from, whose entry groups need the same lists

$submittedValue = function($setting, $listId, $default = '') {
	return isset($_POST['activity_'.$setting][$listId]) ? $_POST['activity_'.$setting][$listId] : $default;
};

foreach($activityLists_handler->getListsForForm($fid) as $list) {
	$listId = intval($list->getVar('list_id'));
	$lastPosition = max($lastPosition, intval($list->getVar('position')));

	if($listId == $deleteListId) {
		if(!$activityLists_handler->delete($listId)) {
			print sprintf(_AM_ACTIVITY_ERROR_DELETE, $list->getVar('title'));
		}
		$needsReload = true;
		continue;
	}
	if(!in_array($listId, $submittedLists)) {
		continue; // it was made since this page was loaded, so there's nothing here about it
	}

	$title = trim((string) $submittedValue('title', $listId));
	if($title !== $list->getVar('title', 'n')) {
		$needsReload = true; // the heading of its drawer
	}
	$list->setVar('title', $title);
	// Until the list has a handle, it's made from the title, as a form's is. The page fills it in as the title is typed. A list that still has
	// the title it was made with waits for one of its own. After that the handle only changes when someone changes it, since template screens use it.
	$submittedHandle = trim((string) $submittedValue('handle', $listId));
	if($submittedHandle === '' AND ($list->getVar('list_handle', 'n') !== '' OR $title !== _AM_ACTIVITY_NEW_TITLE)) {
		$submittedHandle = $title;
	}
	$handle = $submittedHandle === '' ? '' : $activityLists_handler->makeHandleUnique($submittedHandle, $listId);
	if($handle !== $submittedValue('handle', $listId) OR $handle !== $list->getVar('list_handle', 'n')) {
		$needsReload = true; // so the page shows what was saved
	}
	$list->setVar('list_handle', $handle);
	// the clock, an emoji, or a Font Awesome icon. See formulizeActivityListsHandler::normalizeIcon()
	$iconKind = (string) $submittedValue('icon_kind', $listId);
	$icon = $iconKind == 'emoji' ? 'emoji:'.$submittedValue('icon_emoji', $listId) : ($iconKind == 'fa' ? 'fa:'.$submittedValue('icon_fa', $listId) : '');
	$list->setVar('icon', formulizeActivityListsHandler::normalizeIcon($icon));
	$list->setVar('show_new', $submittedValue('show_new', $listId) ? 1 : 0);
	$list->setVar('show_updated', $submittedValue('show_updated', $listId) ? 1 : 0);
	if($formObject->getVar('store_revisions')) {
		// without revision history, the box is disabled and so isn't submitted. Leave the setting for when it's turned on again.
		$list->setVar('show_deleted', $submittedValue('show_deleted', $listId) ? 1 : 0);
	}
	$secondsToCreate = trim((string) $submittedValue('seconds_to_create', $listId));
	$list->setVar('seconds_to_create', is_numeric($secondsToCreate) ? intval($secondsToCreate) : formulizeActivityListsHandler::DEFAULT_SECONDS_TO_CREATE); // 0 is a choice, and blank isn't
	$list->setVar('unseen_only', $submittedValue('unseen_only', $listId) ? 1 : 0);
	$list->setVar('scope', (string) $submittedValue('scope', $listId, 'all'));
	$list->setVar('scope_choice', $submittedValue('scope_choice', $listId) ? 1 : 0);
	// each element is ticked in one column or the other: its value alone, or its name and value
	$namedColumns = array_map('intval', (array) $submittedValue('named_columns', $listId, array()));
	$columns = array_merge($namedColumns, array_map('intval', (array) $submittedValue('columns', $listId, array())));
	$list->setVar('columns', serialize(array_values(array_intersect($validElementIds, $columns))));
	$list->setVar('named_columns', serialize(array_values(array_intersect($validElementIds, $namedColumns))));
	$list->setVar('entry_limit', intval($submittedValue('entry_limit', $listId)) ?: 5);
	$list->setVar('day_limit', intval($submittedValue('day_limit', $listId)));
	foreach(array('viewentryscreen', 'viewallscreen') as $setting) {
		$sid = intval($submittedValue($setting, $listId));
		$list->setVar($setting, in_array($sid, $validScreenIds) ? $sid : 0);
	}
	$list->setVar('on_homepage', $submittedValue('on_homepage', $listId) ? 1 : 0);
	$position = array_search($listId, $submittedOrder);
	if($position !== false) {
		$list->setVar('position', $position + 1);
		$lastPosition = max($lastPosition, $position + 1);
	}

	// every list has its own conditions, and only one condition can be deleted at a time, so only the list that condition is in should look for it
	$filterName = "activitylist$listId";
	$_POST['activity_conditionsdelete'] = strpos($conditionToDelete, $filterName.'_') === 0 ? $conditionToDelete : '';
	$parsedConditions = parseSubmittedConditions($filterName, 'activity_conditionsdelete');
	if(is_array($parsedConditions)) {
		$list->setVar('conditions', serialize($parsedConditions[0]));
		$needsReload = ($needsReload OR $parsedConditions[1]);
	}

	$changedGroups = $activityLists_handler->insert($list) ? $activityLists_handler->setGroups($listId, array_intersect($validGroupIds, array_map('intval', (array) $submittedValue('groups', $listId, array())))) : false;
	if($changedGroups === false) {
		print sprintf(_AM_ACTIVITY_ERROR_SAVE, $list->getVar('title'));
	} else {
		$changedGroupIds = array_merge($changedGroupIds, $changedGroups);
	}
}

// entry groups get their lists from their form-based group, the way they get its permissions and menu links. This copies all
// of a form-based group's settings to its entry groups, so it's only done when a list was given to it or taken from it.
if($changedGroupIds) {
	formulizeHandler::propagateTemplateGroupPermissions(array_unique($changedGroupIds));
}

if(!empty($_POST['activity_new'])) {
	$list = $activityLists_handler->create();
	$list->setVar('fid', $fid);
	$list->setVar('title', _AM_ACTIVITY_NEW_TITLE);
	$list->setVar('position', $lastPosition + 1);
	if(!$activityLists_handler->insert($list)) {
		print sprintf(_AM_ACTIVITY_ERROR_SAVE, _AM_ACTIVITY_NEW_TITLE);
	}
	$needsReload = true;
}

if($needsReload) {
	print "/* evalnow */ if(redirect=='') { redirect = 'reloadWithScrollPosition();'; }";
}
