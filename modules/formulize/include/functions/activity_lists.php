<?php
/**
 * Activity lists: focused lists of a form's entries, most recently changed first, for the All Applications page and template screens.
 * Admins set them up on a form's Activity Lists tab. The work is done by formulizeActivityListsHandler, in class/activityLists.php.
 * These functions are for template screens and the All Applications page. See ai-context/activity-lists.md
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
 * Draw several activity lists as one card, with all their entries together, most recent first. Each line says which list it's from.
 * For use in template screens, and anywhere else that outputs HTML.
 *
 * Each list's own settings decide what it puts in, so its number of entries is the most it can put in, and only the lists the
 * current user gets are used. "Mark all as seen" marks each of the lists as seen.
 *
 * @param array $listHandlesOrIds The handles of the activity lists, or their ids
 * @param string $title The card's title
 * @param int $limit Optional. The most entries to show. 0 for as many as the longest of the lists shows.
 * @param string $icon Optional. The card's icon: emoji: and an emoji, such as emoji:⭐, or fa: and a Font Awesome icon's style and name,
 *   such as fa:solid:star. The clock if there's none.
 * @return string The HTML, or an empty string if none of the lists are for the current user
 */
function formulize_combinedActivityList($listHandlesOrIds, $title, $limit = 0, $icon = '') {
	return xoops_getmodulehandler('activityLists', 'formulize')->renderCombined((array) $listHandlesOrIds, $title, $limit, $icon);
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
