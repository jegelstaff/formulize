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

$changedGroupIds = array(); // groups a list was given or taken from, whose entry groups need the same lists

$submittedValue = function($setting, $listId, $default = '') {
	return isset($_POST['activity_'.$setting][$listId]) ? $_POST['activity_'.$setting][$listId] : $default;
};

foreach($activityLists_handler->getListsForForm($fid) as $list) {
	$listId = intval($list->getVar('list_id'));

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
	// the clock, an emoji, or a Font Awesome icon. See formulizeActivityListsHandler::normalizeIcon()
	$iconKind = (string) $submittedValue('icon_kind', $listId);
	$icon = $iconKind == 'emoji' ? 'emoji:'.$submittedValue('icon_emoji', $listId) : ($iconKind == 'fa' ? 'fa:'.$submittedValue('icon_fa', $listId) : '');
	$secondsToCreate = trim((string) $submittedValue('seconds_to_create', $listId));
	// the date and time chosen, in the user's time zone, or none when the date is empty. It's kept as it's stored when it comes back as
	// the tab showed it, so its seconds aren't lost. See formulizeActivityListsHandler::seenBeforeFromTyped()
	$seenBeforeDate = trim((string) $submittedValue('seen_before', $listId));
	$seenBeforeTime = trim((string) $submittedValue('seen_before_time', $listId));
	if(array($seenBeforeDate, $seenBeforeTime) === formulizeActivityListsHandler::seenBeforeAsTyped($list->getVar('seen_before', 'n'))) {
		$seenBefore = (string) $list->getVar('seen_before', 'n');
	} else {
		$seenBefore = formulizeActivityListsHandler::seenBeforeFromTyped($seenBeforeDate, $seenBeforeTime);
	}
	// each element is ticked in one column or the other: its value alone, or its name and value. What the page offered can have
	// changed since it was loaded, so anything that isn't in the form now is left out, rather than refused.
	$namedColumns = array_values(array_intersect($validElementIds, array_map('intval', (array) $submittedValue('named_columns', $listId, array()))));
	$columns = array_values(array_intersect($validElementIds, array_merge($namedColumns, array_map('intval', (array) $submittedValue('columns', $listId, array())))));
	$properties = array(
		'title' => $title,
		'list_handle' => trim((string) $submittedValue('handle', $listId)), // made from the title if it's blank. See formulizeHandler::upsertActivityList()
		'icon' => formulizeActivityListsHandler::normalizeIcon($icon),
		'show_new' => $submittedValue('show_new', $listId) ? 1 : 0,
		'show_updated' => $submittedValue('show_updated', $listId) ? 1 : 0,
		'seconds_to_create' => is_numeric($secondsToCreate) ? intval($secondsToCreate) : formulizeActivityListsHandler::DEFAULT_SECONDS_TO_CREATE, // 0 is a choice, and blank isn't
		'unseen_only' => $submittedValue('unseen_only', $listId) ? 1 : 0,
		'seen_before' => $seenBefore, // made into a date by formulizeHandler::upsertActivityList()
		'scope' => (string) $submittedValue('scope', $listId, 'all'),
		'scope_choice' => $submittedValue('scope_choice', $listId) ? 1 : 0,
		'columns' => $columns,
		'named_columns' => $namedColumns,
		'entry_limit' => intval($submittedValue('entry_limit', $listId)) ?: 5,
		'day_limit' => intval($submittedValue('day_limit', $listId)),
		'on_homepage' => $submittedValue('on_homepage', $listId) ? 1 : 0,
		'groups' => array_intersect($validGroupIds, array_map('intval', (array) $submittedValue('groups', $listId, array())))
	);
	if($formObject->getVar('store_revisions')) {
		// without revision history, the box is disabled and so isn't submitted. Leave the setting for when it's turned on again.
		$properties['show_deleted'] = $submittedValue('show_deleted', $listId) ? 1 : 0;
	}
	foreach(array('viewentryscreen', 'viewallscreen') as $setting) {
		$sid = intval($submittedValue($setting, $listId));
		$properties[$setting] = in_array($sid, $validScreenIds) ? $sid : 0;
	}
	$position = array_search($listId, $submittedOrder);
	if($position !== false) {
		$properties['position'] = $position + 1;
	}

	// every list has its own conditions, and only one condition can be deleted at a time, so only the list that condition is in should look for it
	$filterName = "activitylist$listId";
	$_POST['activity_conditionsdelete'] = strpos($conditionToDelete, $filterName.'_') === 0 ? $conditionToDelete : '';
	$parsedConditions = parseSubmittedConditions($filterName, 'activity_conditionsdelete');
	if(is_array($parsedConditions)) {
		$properties['conditions'] = $parsedConditions[0];
		$needsReload = ($needsReload OR $parsedConditions[1]);
	}

	try {
		list($savedList, $changedGroups) = formulizeHandler::upsertActivityList($properties, $listId);
		$changedGroupIds = array_merge($changedGroupIds, $changedGroups);
		if($savedList->getVar('list_handle', 'n') !== $properties['list_handle'] OR $savedList->getVar('list_handle', 'n') !== $list->getVar('list_handle', 'n')) {
			$needsReload = true; // so the page shows the handle that was saved
		}
	} catch (Exception $e) {
		print $e->getMessage();
	}
}

// entry groups get their lists from their form-based group, the way they get its permissions and menu links. This copies all
// of a form-based group's settings to its entry groups, so it's only done when a list was given to it or taken from it.
if($changedGroupIds) {
	formulizeHandler::propagateTemplateGroupPermissions(array_unique($changedGroupIds));
}

if(!empty($_POST['activity_new'])) {
	try {
		formulizeHandler::upsertActivityList(array('fid' => $fid), 0); // titled "New activity list", at the end
	} catch (Exception $e) {
		print $e->getMessage();
	}
	$needsReload = true;
}

if($needsReload) {
	print "/* evalnow */ if(redirect=='') { redirect = 'reloadWithScrollPosition();'; }";
}
