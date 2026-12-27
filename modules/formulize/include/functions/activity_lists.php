<?php
/**
 * Activity lists: focused lists of a form's entries, most recently changed first, for the All Applications page and template screens.
 * Admins set them up on a form's Activity Lists tab. The work is done by formulizeActivityListsHandler, in class/activityLists.php.
 * These two functions are for template screens and the All Applications page. See ai-context/activity-lists.md
 *
 * functions.php requires this file, so nothing else should include it directly.
 */

if (!defined('XOOPS_ROOT_PATH')) {
	exit();
}

/**
 * Draw one activity list, as a card. For use in template screens, and anywhere else that outputs HTML.
 *
 * Only shows what the current user is allowed to see. The list has to be given to one of their groups, and they need
 * permission to view the form.
 *
 * @param string|int $listHandleOrId The handle of the activity list, from the form's Activity Lists tab, or its id
 * @return string The HTML, or an empty string if there is no such list or it's not for the current user
 */
function formulize_activityList($listHandleOrId) {
	return xoops_getmodulehandler('activityLists', 'formulize')->render($listHandleOrId);
}

/**
 * Draw all the activity lists the current user gets on the All Applications page, in a grid of cards
 * @return string The HTML, or an empty string if they get none
 */
function formulize_activityLists() {
	$activityLists_handler = xoops_getmodulehandler('activityLists', 'formulize');
	$cards = array();
	foreach($activityLists_handler->getListsForUser() as $list) {
		$cards[] = $activityLists_handler->render($list);
	}
	return $cards ? '<div class="formulize-activity-lists fz-auto-grid fz-auto-grid--wide">'.implode("\n", $cards).'</div>' : '';
}
