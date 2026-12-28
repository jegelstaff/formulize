<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                Copyright (c) 2026 Formulize Incorporated                  ##
###############################################################################
##  Released under the GNU General Public License. See license elsewhere in  ##
##  this distribution for details.                                           ##
###############################################################################

if (!defined("XOOPS_ROOT_PATH")) {
	die("XOOPS root path not defined");
}

require_once XOOPS_ROOT_PATH.'/modules/formulize/class/formulize.php';

/**
 * An activity list: the entries of one form that match some conditions, most recently changed first, shown to certain
 * groups on the All Applications page and in template screens. The handler below keeps them, works out what's in them
 * for the current user, and draws them, with render(). See ai-context/activity-lists.md
 */
class formulizeActivityList extends FormulizeObject {

	function __construct() {
		parent::__construct();
		$this->initVar('list_id', XOBJ_DTYPE_INT, NULL, false);
		$this->initVar('fid', XOBJ_DTYPE_INT, 0, false);
		$this->initVar('position', XOBJ_DTYPE_INT, 0, false);
		$this->initVar('title', XOBJ_DTYPE_TXTBOX, '', false, 255);
		$this->initVar('list_handle', XOBJ_DTYPE_TXTBOX, '', false, 255); // empty until the list has been given a title of its own
		$this->initVar('icon', XOBJ_DTYPE_TXTBOX, '', false, 64); // see formulizeActivityListsHandler::normalizeIcon()
		$this->initVar('show_new', XOBJ_DTYPE_INT, 1, false);
		$this->initVar('show_updated', XOBJ_DTYPE_INT, 1, false);
		$this->initVar('show_deleted', XOBJ_DTYPE_INT, 0, false);
		$this->initVar('seconds_to_create', XOBJ_DTYPE_INT, formulizeActivityListsHandler::DEFAULT_SECONDS_TO_CREATE, false);
		$this->initVar('conditions', XOBJ_DTYPE_ARRAY, serialize(array()));
		$this->initVar('unseen_only', XOBJ_DTYPE_INT, 1, false); // leave out the entries the person has seen
		$this->initVar('scope', XOBJ_DTYPE_TXTBOX, 'all', false, 10);
		$this->initVar('columns', XOBJ_DTYPE_ARRAY, serialize(array())); // element ids
		$this->initVar('named_columns', XOBJ_DTYPE_ARRAY, serialize(array())); // the columns that are shown with their name
		$this->initVar('entry_limit', XOBJ_DTYPE_INT, 5, false);
		$this->initVar('day_limit', XOBJ_DTYPE_INT, 0, false); // 0 means no limit
		$this->initVar('viewentryscreen', XOBJ_DTYPE_INT, 0, false); // 0 means the form's default form screen
		$this->initVar('viewallscreen', XOBJ_DTYPE_INT, 0, false); // 0 means the form's default list screen
		$this->initVar('on_homepage', XOBJ_DTYPE_INT, 1, false); // the All Applications page
		$this->initVar('groups', XOBJ_DTYPE_ARRAY, serialize(array())); // kept in formulize_activity_list_groups
	}

}

#[AllowDynamicProperties]
class formulizeActivityListsHandler {

	const SCOPES = array('mine', 'group', 'all');
	const MAX_ENTRY_LIMIT = 50;
	const MAX_DAY_LIMIT = 3650;

	// Code that runs after an entry is saved can write to it again, a moment later. So a change this soon after an entry was made
	// is part of making it, and the entry is still new. Each list can have its own number of seconds, for forms with slower code.
	const DEFAULT_SECONDS_TO_CREATE = 2;
	const MAX_SECONDS_TO_CREATE = 3600;

	var $db;
	private $markedSeenTimes = array(); // user id => list id => the time, since every entry in a list is compared with it

	function __construct(&$db) {
		$this->db =& $db;
	}

	function &create() {
		$list = new formulizeActivityList();
		return $list;
	}

	/**
	 * Get one activity list
	 * @param int|string $listIdOrHandle The list's id or handle. A number is always an id, because makeHandleUnique() doesn't make handles that are numbers.
	 * @return object|false The list, or false if there is none with that id or handle
	 */
	function get($listIdOrHandle) {
		if(!is_numeric($listIdOrHandle) AND (string) $listIdOrHandle === '') {
			return false; // lists that have no handle yet are stored with an empty one
		}
		$lists = $this->load(is_numeric($listIdOrHandle) ? "list_id = ".intval($listIdOrHandle) : "list_handle = ".$this->db->quoteString($listIdOrHandle));
		return isset($lists[0]) ? $lists[0] : false;
	}

	/**
	 * Make a handle for a list, that no other list has. Handles are unique across all forms, because a template screen names a list by its handle alone.
	 * @param string $handle The handle that was typed, or the text to make one from
	 * @param int $listId The list it's for
	 * @return string The handle
	 */
	function makeHandleUnique($handle, $listId) {
		$listId = intval($listId);
		$handle = substr(trim(formulizeActivityList::sanitize_handle_name($handle), '_'), 0, 200);
		if($handle === '') {
			$handle = "activity_list_$listId";
		} elseif(is_numeric($handle)) {
			$handle = "list_$handle"; // or it would be taken for an id
		}
		$candidate = $handle;
		$suffix = $listId;
		while(($other = $this->get($candidate)) AND intval($other->getVar('list_id')) != $listId) {
			$candidate = $handle.'_'.$suffix;
			$suffix .= '_copy';
		}
		return $candidate;
	}

	/**
	 * A list's icon, as it's stored: an empty string for the clock, which is the default, fa:<style>:<name> for a Font Awesome icon,
	 * such as fa:solid:star, or emoji:<the emoji>. Anything else is the clock. The Font Awesome icons are the free ones in the version
	 * formulize_fontAwesomeScriptURL() loads. The name isn't checked against them, because only the browser has the list.
	 * @param string $icon The icon, as it was chosen
	 * @return string The icon, as it's stored
	 */
	static function normalizeIcon($icon) {
		$icon = trim((string) $icon);
		if(preg_match('/^fa:(solid|regular|brands):[a-z0-9]+(-[a-z0-9]+)*$/', $icon) AND strlen($icon) <= 64) {
			return $icon;
		}
		if(substr($icon, 0, 6) == 'emoji:') {
			// one emoji can be several characters joined together, such as a family or a flag, but it's never words or markup
			$emoji = trim(substr($icon, 6));
			if($emoji !== '' AND mb_strlen($emoji) <= 12 AND strlen($icon) <= 64 AND !preg_match('/[\p{L}\p{N}\s<>&"\'\\\\]/u', $emoji)) {
				return 'emoji:'.$emoji;
			}
		}
		return '';
	}

	/**
	 * Get all the activity lists of a form, in order
	 * @param int $fid The form's id
	 * @return array The lists
	 */
	function getListsForForm($fid) {
		return $this->load("fid = ".intval($fid));
	}

	/**
	 * Get the activity lists that are given to any of these groups. Being given a list isn't permission to see the form.
	 * That has to be checked separately.
	 * @param array $groupIds The group ids
	 * @param bool $onlyHomepage Optional. True to leave out the lists that are not for the All Applications page.
	 * @return array The lists, by form and then in order
	 */
	function getListsForGroups($groupIds, $onlyHomepage = false) {
		$groupIds = array_filter(array_map('intval', (array) $groupIds));
		if(!$groupIds) {
			return array();
		}
		return $this->load("list_id IN (SELECT list_id FROM ".$this->db->prefix('formulize_activity_list_groups')." WHERE groupid IN (".implode(',', $groupIds)."))"
			.($onlyHomepage ? " AND on_homepage = 1" : ""));
	}

	/**
	 * Whether a form has any activity lists. Asked every time a form is drawn, so one query answers it for every form.
	 * @param int $fid The form's id
	 * @return bool
	 */
	function formHasLists($fid) {
		static $formsWithLists = null;
		if($formsWithLists === null) {
			$formsWithLists = array();
			if($result = $this->db->query("SELECT DISTINCT fid FROM ".$this->db->prefix('formulize_activity_lists'))) {
				while($row = $this->db->fetchRow($result)) {
					$formsWithLists[intval($row[0])] = true;
				}
			}
		}
		return isset($formsWithLists[intval($fid)]);
	}

	/**
	 * Load lists, with their groups
	 * @param string $where The SQL that picks them. Everything in it has to be safe already.
	 * @return array The lists
	 */
	private function load($where) {
		$lists = array();
		$sql = "SELECT * FROM ".$this->db->prefix('formulize_activity_lists')." WHERE $where ORDER BY fid, position, list_id";
		if(!$result = $this->db->query($sql)) {
			return $lists;
		}
		while($row = $this->db->fetchArray($result)) {
			$list = $this->create();
			$list->assignVars($row);
			$lists[intval($row['list_id'])] = $list;
		}
		if($lists) {
			$groups = array_fill_keys(array_keys($lists), array());
			if($result = $this->db->query("SELECT list_id, groupid FROM ".$this->db->prefix('formulize_activity_list_groups')." WHERE list_id IN (".implode(',', array_keys($lists)).")")) {
				while($row = $this->db->fetchArray($result)) {
					$groups[intval($row['list_id'])][] = intval($row['groupid']);
				}
			}
			foreach($groups as $listId => $groupIds) {
				$lists[$listId]->assignVar('groups', serialize($groupIds));
			}
		}
		return array_values($lists);
	}

	/**
	 * Save an activity list. Its groups are saved by setGroups().
	 * @param object $list The list
	 * @return int|false The list's id, or false if it could not be saved
	 */
	function insert($list) {
		$scope = in_array($list->getVar('scope'), self::SCOPES, true) ? $list->getVar('scope') : 'all';
		$values = array(
			'fid' => intval($list->getVar('fid')),
			'position' => intval($list->getVar('position')),
			'title' => $this->db->quoteString($list->getVar('title', 'n')),
			'list_handle' => $this->db->quoteString($list->getVar('list_handle', 'n')),
			'icon' => $this->db->quoteString(self::normalizeIcon($list->getVar('icon', 'n'))),
			'show_new' => $list->getVar('show_new') ? 1 : 0,
			'show_updated' => $list->getVar('show_updated') ? 1 : 0,
			'show_deleted' => $list->getVar('show_deleted') ? 1 : 0,
			'seconds_to_create' => min(max(intval($list->getVar('seconds_to_create')), 0), self::MAX_SECONDS_TO_CREATE),
			'conditions' => $this->db->quoteString(serialize($list->getVar('conditions'))),
			'unseen_only' => $list->getVar('unseen_only') ? 1 : 0,
			'scope' => $this->db->quoteString($scope),
			'columns' => $this->db->quoteString(serialize(array_values(array_map('intval', (array) $list->getVar('columns'))))),
			'named_columns' => $this->db->quoteString(serialize(array_values(array_map('intval', (array) $list->getVar('named_columns'))))),
			'entry_limit' => min(max(intval($list->getVar('entry_limit')), 1), self::MAX_ENTRY_LIMIT),
			'day_limit' => min(max(intval($list->getVar('day_limit')), 0), self::MAX_DAY_LIMIT),
			'viewentryscreen' => intval($list->getVar('viewentryscreen')),
			'viewallscreen' => intval($list->getVar('viewallscreen')),
			'on_homepage' => $list->getVar('on_homepage') ? 1 : 0,
		);
		$sets = array();
		foreach($values as $column => $value) {
			$sets[] = "`$column` = $value";
		}
		$table = $this->db->prefix('formulize_activity_lists');
		if($listId = intval($list->getVar('list_id'))) {
			return $this->db->query("UPDATE $table SET ".implode(', ', $sets)." WHERE list_id = $listId") ? $listId : false;
		}
		if(!$this->db->query("INSERT INTO $table SET ".implode(', ', $sets))) {
			return false;
		}
		$listId = intval($this->db->getInsertId());
		$list->assignVar('list_id', $listId);
		return $listId;
	}

	/**
	 * Set which groups are given a list. When a form-based group is one of them, its entry groups are given the list too,
	 * and entry groups lose it when their form-based group does, because only form-based groups are offered in the admin UI.
	 * @param int $listId The list's id
	 * @param array $groupIds The regular and form-based groups chosen. Entry groups in here are ignored.
	 * @return bool
	 */
	function setGroups($listId, $groupIds) {
		$listId = intval($listId);
		$templateToEntryGroups = formulizeHandler::getTemplateToEntryGroupMap();
		$allEntryGroups = $templateToEntryGroups ? array_merge(...array_values(array_map('array_values', $templateToEntryGroups))) : array();
		$groupIds = array_diff(array_filter(array_map('intval', (array) $groupIds)), $allEntryGroups);
		foreach($groupIds as $groupId) {
			if(isset($templateToEntryGroups[$groupId])) {
				$groupIds = array_merge($groupIds, $templateToEntryGroups[$groupId]);
			}
		}
		$table = $this->db->prefix('formulize_activity_list_groups');
		if(!$this->db->query("DELETE FROM $table WHERE list_id = $listId")) {
			return false;
		}
		$rows = array();
		foreach(array_unique(array_map('intval', $groupIds)) as $groupId) {
			$rows[] = "($listId, $groupId)";
		}
		return $rows ? (bool) $this->db->query("INSERT INTO $table (list_id, groupid) VALUES ".implode(', ', $rows)) : true;
	}

	/**
	 * Delete an activity list, and what's kept about who has seen it
	 * @param int $listId The list's id
	 * @return bool
	 */
	function delete($listId) {
		$listId = intval($listId);
		foreach(array('formulize_activity_list_groups', 'formulize_activity_lists_marked_seen', 'formulize_activity_lists') as $table) {
			if(!$this->db->query("DELETE FROM ".$this->db->prefix($table)." WHERE list_id = $listId")) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Delete everything about a form's activity lists, ie: when the form itself is deleted
	 * @param int $fid The form's id
	 * @return bool
	 */
	function deleteAllForForm($fid) {
		foreach($this->getListsForForm($fid) as $list) {
			if(!$this->delete($list->getVar('list_id'))) {
				return false;
			}
		}
		return (bool) $this->db->query("DELETE FROM ".$this->db->prefix('formulize_activity_seen')." WHERE fid = ".intval($fid));
	}

	/**
	 * Delete what's kept about which entries a person has seen, ie: when their account is deleted
	 * @param int $uid The user id
	 * @return bool
	 */
	function deleteAllForUser($uid) {
		$uid = intval($uid);
		return $this->db->query("DELETE FROM ".$this->db->prefix('formulize_activity_seen')." WHERE uid = $uid")
			AND $this->db->query("DELETE FROM ".$this->db->prefix('formulize_activity_lists_marked_seen')." WHERE uid = $uid");
	}

	/**
	 * Record that a person has opened an entry. Opening is usually a GET request, so the queries are forced.
	 * When every list of the form only goes back so many days, records older than that can't matter any more, so they are cleared.
	 * @param int $uid The user id
	 * @param int $fid The form's id
	 * @param int $entryId The entry
	 * @return void
	 */
	function recordEntrySeen($uid, $fid, $entryId) {
		$uid = intval($uid);
		$fid = intval($fid);
		$entryId = intval($entryId);
		if(!$uid OR !$fid OR !$entryId) {
			return;
		}
		$table = $this->db->prefix('formulize_activity_seen');
		$this->db->queryF("INSERT INTO $table (uid, fid, entry_id, seen_datetime) VALUES ($uid, $fid, $entryId, NOW()) ON DUPLICATE KEY UPDATE seen_datetime = NOW()");
		$result = $this->db->query("SELECT MIN(day_limit), MAX(day_limit) FROM ".$this->db->prefix('formulize_activity_lists')." WHERE fid = $fid");
		list($shortest, $longest) = $result ? $this->db->fetchRow($result) : array(0, 0);
		if($shortest > 0) { // 0 is a list with no limit
			$this->db->queryF("DELETE FROM $table WHERE uid = $uid AND fid = $fid AND seen_datetime < DATE_SUB(NOW(), INTERVAL ".intval($longest)." DAY)");
		}
	}

	/**
	 * Delete what's kept about who has seen some entries, ie: when the entries are deleted
	 * @param int $fid The form's id
	 * @param array $entryIds The entries
	 * @return void
	 */
	function forgetEntries($fid, $entryIds) {
		if($entryIds = array_filter(array_map('intval', (array) $entryIds))) {
			$this->db->queryF("DELETE FROM ".$this->db->prefix('formulize_activity_seen')." WHERE fid = ".intval($fid)." AND entry_id IN (".implode(',', $entryIds).")");
		}
	}

	/**
	 * When a person last opened each of these entries, for the ones they have opened
	 * @param int $uid The user id
	 * @param int $fid The form's id
	 * @param array $entryIds The entries
	 * @return array Entry id => date and time
	 */
	function getSeenTimes($uid, $fid, $entryIds) {
		$seen = array();
		$entryIds = array_filter(array_map('intval', (array) $entryIds));
		if($entryIds AND $result = $this->db->query("SELECT entry_id, seen_datetime FROM ".$this->db->prefix('formulize_activity_seen')
			." WHERE uid = ".intval($uid)." AND fid = ".intval($fid)." AND entry_id IN (".implode(',', $entryIds).")")) {
			while($row = $this->db->fetchArray($result)) {
				$seen[intval($row['entry_id'])] = $row['seen_datetime'];
			}
		}
		return $seen;
	}

	/**
	 * The date and time a person last marked everything in a list as seen
	 * @param int $uid The user id
	 * @param int $listId The list's id
	 * @return string The date and time, or an empty string if they never have
	 */
	function getMarkedSeenTime($uid, $listId) {
		$uid = intval($uid);
		$listId = intval($listId);
		if(isset($this->markedSeenTimes[$uid][$listId])) {
			return $this->markedSeenTimes[$uid][$listId];
		}
		$result = $this->db->query("SELECT marked_datetime FROM ".$this->db->prefix('formulize_activity_lists_marked_seen')." WHERE uid = $uid AND list_id = $listId");
		$row = $result ? $this->db->fetchArray($result) : false;
		return $this->markedSeenTimes[$uid][$listId] = $row ? $row['marked_datetime'] : '';
	}

	/**
	 * Mark everything in a list, up to now, as seen by a person
	 * @param int $uid The user id
	 * @param int $listId The list's id
	 * @return bool
	 */
	function markAllSeen($uid, $listId) {
		unset($this->markedSeenTimes[intval($uid)][intval($listId)]);
		return (bool) $this->db->query("INSERT INTO ".$this->db->prefix('formulize_activity_lists_marked_seen')." (uid, list_id, marked_datetime) VALUES ("
			.intval($uid).", ".intval($listId).", NOW()) ON DUPLICATE KEY UPDATE marked_datetime = NOW()");
	}

	/**
	 * The most recent deletions from a form, for the entries whose final state is in the revision history. Deletions from before
	 * that was kept have no revision_id, and there's no way to know what they were or who could see them.
	 * @param int $fid The form's id
	 * @param int $limit The most to return
	 * @param int $dayLimit Optional. Only the deletions of this many days. 0 for no limit.
	 * @return array The rows from the deletion log, newest first
	 */
	function getDeletions($fid, $limit, $dayLimit = 0) {
		$deletions = array();
		$sql = "SELECT del_log_id, entry_id, user_id, deletion_date, revision_id, owner_groups FROM ".$this->db->prefix('formulize_deletion_logs')
			." WHERE form_id = ".intval($fid)." AND revision_id > 0"
			.($dayLimit ? " AND deletion_date >= DATE_SUB(NOW(), INTERVAL ".intval($dayLimit)." DAY)" : "")
			." ORDER BY del_log_id DESC LIMIT ".intval($limit);
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($result)) {
				$deletions[] = $row;
			}
		}
		return $deletions;
	}

	/**
	 * The date and time in the database, which is what the dates of entries are in
	 * @return string
	 */
	function getDatabaseTime() {
		$result = $this->db->query("SELECT NOW()");
		$row = $result ? $this->db->fetchRow($result) : false;
		return $row ? $row[0] : date('Y-m-d H:i:s');
	}


	// what's drawn has to be worked out once per request, however many lists are on the page
	private $entriesRecordedSeen = array(); // form id => entry id => true
	private $markSeenToken = null;
	private $personNames = array(); // user id => name, ready to show

	/**
	 * Draw an activity list, as a card, if the current user gets it. See userGetsList().
	 * @param object|int|string $listOrIdOrHandle The list, or its id or handle
	 * @return string The HTML, or an empty string if there's no such list, or it isn't for the current user
	 */
	function render($listOrIdOrHandle) {
		$list = is_object($listOrIdOrHandle) ? $listOrIdOrHandle : $this->get($listOrIdOrHandle);
		if(!$list OR !$this->userGetsList($list)) {
			return '';
		}
		global $xoTheme, $xoopsUser;
		icms_loadLanguageFile('formulize', 'main');

		$fid = intval($list->getVar('fid'));
		$listId = intval($list->getVar('list_id'));
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($fid);
		$contents = $this->getContents($list);
		$elements = $this->getElementsShown($list);
		list($entryScreenId, $viewAllURL, $opensInDrawer) = $this->getDestinations($list);
		$now = strtotime($this->getDatabaseTime());

		$principalIdentifier = _getElementObject($formObject->getVar('pi'));
		$principalIdentifierHandle = $principalIdentifier ? $principalIdentifier->getVar('ele_handle') : '';
		$columnIds = array_map('intval', (array) $list->getVar('columns'));
		$namedColumnIds = array_map('intval', (array) $list->getVar('named_columns'));

		$kinds = array(
			'new' => array('text' => _formulize_ACTIVITY_NEW, 'tone' => 'success'),
			'updated' => array('text' => _formulize_ACTIVITY_UPDATED, 'tone' => 'info'),
			'deleted' => array('text' => _formulize_ACTIVITY_DELETED, 'tone' => 'danger')
		);
		$lines = array();
		foreach($contents['lines'] as $line) {
			$entryId = $line['entry_id'];
			// the name goes in a link, so it can only be text. The value is safe already, so what's left when the tags are gone is too.
			$name = isset($elements[$principalIdentifierHandle]) ? trim(strip_tags($this->getValueToShow($line['entry'], $principalIdentifierHandle, $entryId))) : '';
			$columns = array();
			foreach($elements as $handle => $element) {
				if(!in_array(intval($element->getVar('ele_id')), $columnIds)) {
					continue; // only here to name the entry
				}
				$value = $this->getValueToShow($line['entry'], $handle, $entryId);
				if($value !== '') {
					$heading = $element->getVar('ele_colhead') ? $element->getVar('ele_colhead') : $element->getVar('ele_caption');
					$columns[] = array('heading' => in_array(intval($element->getVar('ele_id')), $namedColumnIds) ? htmlspecialchars(trim(undoAllHTMLChars(strip_tags(trans($heading))))) : '', 'value' => $value);
				}
			}
			$time = strtotime($line['date']);
			$lines[] = array(
				'name' => $name !== '' ? $name : sprintf(_formulize_ACTIVITY_ENTRY, $entryId),
				'url' => $line['kind'] == 'deleted' ? '' : htmlspecialchars(XOOPS_URL.'/modules/formulize/index.php?'.($entryScreenId ? "sid=$entryScreenId" : "fid=$fid")."&ve=$entryId"),
				'drawer' => ($opensInDrawer AND $line['kind'] != 'deleted') ? htmlspecialchars(json_encode(array('fid' => $fid, 'sid' => $entryScreenId, 'entryId' => $entryId))) : '',
				'kind' => $kinds[$line['kind']],
				'columns' => $columns,
				'person' => $this->getPersonName($line['uid']),
				'ago' => formatTimestamp(time() - max(1, $now - $time), 'elapse'),
				'when' => htmlspecialchars(date(_DATESTRING, $time + formulize_getUserServerOffsetSecs(timestamp: $time))),
				'entry_id' => $entryId,
				'unseen' => $line['unseen']
			);
		}

		$canMarkSeen = ($contents['unseen'] AND $this->tracksWhatUserHasSeen());
		$tpl = new icms_view_Tpl();
		$icon = self::normalizeIcon($list->getVar('icon', 'n'));
		$tpl->assign('activityList', array(
			'id' => $listId,
			// the template draws the clock unless there's one of these. Font Awesome's short names for its styles work in versions 5 and 6.
			'icon_class' => substr($icon, 0, 3) == 'fa:' ? preg_replace(array('/^solid:/', '/^regular:/', '/^brands:/'), array('fas fa-', 'far fa-', 'fab fa-'), substr($icon, 3)) : '',
			'icon_emoji' => substr($icon, 0, 6) == 'emoji:' ? htmlspecialchars(substr($icon, 6)) : '',
			'title' => htmlspecialchars(undoAllHTMLChars(trans($list->getVar('title', 'n')))),
			'total' => $contents['total'],
			'unseen' => $contents['unseen'] ? sprintf(_formulize_ACTIVITY_UNSEEN, $contents['unseen']) : '',
			'unseen_only' => ($list->getVar('unseen_only') AND $xoopsUser), // there's no need to say so on every line
			'lines' => $lines,
			'view_all_url' => htmlspecialchars($viewAllURL),
			// where the page's script asks for the list to be drawn again. See the activity_list op in formulize_xhr_responder.php
			'url' => htmlspecialchars(XOOPS_URL.'/modules/formulize/formulize_xhr_responder.php?op=activity_list&uid='.($xoopsUser ? intval($xoopsUser->getVar('uid')) : 0)),
			'token' => $canMarkSeen ? $this->getMarkSeenToken() : ''
		));

		if($xoTheme) {
			formulize_uiAddToTheme();
			$scriptPath = '/modules/formulize/include/js/activity-lists.js';
			$xoTheme->addScript($scriptPath.'?v='.formulize_get_file_version($scriptPath));
		}
		return $tpl->fetch('db:formulize_activity_list.html');
	}

	/**
	 * The activity lists the current user gets on the All Applications page: in the order their forms are in the menu, and then in the order
	 * they are on the form's Activity Lists tab. The lists of forms that aren't in the menu come last.
	 * @return array The lists
	 */
	function getListsForUser() {
		$listsByForm = array();
		foreach($this->getListsForGroups(formulize_userGroups(formulize_resolveUserObject()), true) as $list) {
			if($this->userGetsList($list)) {
				$listsByForm[intval($list->getVar('fid'))][] = $list;
			}
		}
		if(!$listsByForm) {
			return array();
		}
		$ordered = array();
		$application_handler = xoops_getmodulehandler('applications', 'formulize');
		foreach($application_handler->getTopLevelMenu(true) as $menuItem) {
			if($menuItem['type'] != 'application') {
				continue;
			}
			foreach((array) $menuItem['application']->getVar('forms') as $fid) {
				if(isset($listsByForm[$fid])) {
					$ordered = array_merge($ordered, $listsByForm[$fid]);
					unset($listsByForm[$fid]);
				}
			}
		}
		return array_merge($ordered, ...array_values($listsByForm));
	}

	/**
	 * Whether the current user gets an activity list. It has to be given to one of their groups, which webmasters are not
	 * excused from, or they would get every list there is. And they need to be able to see the form.
	 * @param object $list The activity list
	 * @return bool
	 */
	function userGetsList($list) {
		$groups = formulize_userGroups(formulize_resolveUserObject());
		if(!array_intersect($groups, (array) $list->getVar('groups'))) {
			return false;
		}
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($list->getVar('fid'));
		if(!$formObject OR $formObject->getVar('tableform')) {
			return false;
		}
		$gperm_handler = xoops_gethandler('groupperm');
		return (bool) $gperm_handler->checkRight('view_form', $list->getVar('fid'), $groups, getFormulizeModId());
	}

	/**
	 * Whether what the current user has seen should be kept track of. It isn't for people who aren't logged in, and what a
	 * webmaster looks at while masquerading as someone hasn't been seen by that person.
	 * @return bool
	 */
	function tracksWhatUserHasSeen() {
		global $xoopsUser;
		return ($xoopsUser AND !isset($_SESSION['masquerade_xoopsUserId']));
	}

	/**
	 * Record that the current user has opened these entries. Only for forms with activity lists, since nothing else uses it.
	 * @param array $entries Form id => array of the entries in it. Anything that isn't the id of a saved entry is ignored.
	 * @return void
	 */
	function recordEntriesSeen($entries) {
		if(!$this->tracksWhatUserHasSeen()) {
			return;
		}
		global $xoopsUser;
		foreach($entries as $fid => $entryIds) {
			foreach((array) $entryIds as $entryId) {
				if(is_numeric($entryId) AND $entryId > 0 AND !isset($this->entriesRecordedSeen[$fid][$entryId]) AND $this->formHasLists($fid)) {
					$this->entriesRecordedSeen[$fid][$entryId] = true;
					$this->recordEntrySeen($xoopsUser->getVar('uid'), $fid, $entryId);
				}
			}
		}
	}

	/**
	 * Work out what's in an activity list for the current user
	 *
	 * @param object $list The activity list
	 * @return array With these keys:
	 *   lines - the entries, most recent first. Each has kind (new, updated or deleted), entry_id, date, uid, entry (from the dataset), unseen
	 *   total - how many entries there are altogether, or null when the list shows only deletions
	 *   unseen - how many of them the user hasn't seen
	 */
	function getContents($list) {
		global $xoopsUser;
		$contents = array('lines' => array(), 'total' => null, 'unseen' => 0);
		$fid = intval($list->getVar('fid'));
		list($scope) = buildScope($list->getVar('scope'), $xoopsUser, $fid);
		if(!$xoopsUser AND is_string($scope) AND $scope !== '') {
			// "Their own entries" means nothing for people who aren't logged in. They're all user 0, so this would be everyone's. See ai-context/anonymous-entry-access.md
			return $contents;
		}

		$limit = max(1, intval($list->getVar('entry_limit')));
		$handles = array_keys($this->getElementsShown($list));
		$showNew = $list->getVar('show_new');
		$showUpdated = $list->getVar('show_updated');
		// a list of new entries goes by when they were made, whatever has happened to them since
		$dateField = $showUpdated ? 'mod_datetime' : 'creation_datetime';
		$unseenOnly = ($list->getVar('unseen_only') AND $xoopsUser); // there's no telling what people who aren't logged in have seen

		$liveTotal = 0;
		$unseenTotal = 0;
		if($showNew OR $showUpdated) {
			$filter = '';
			if($list->getVar('day_limit')) {
				$earliest = date('Y-m-d H:i:s', strtotime($this->getDatabaseTime().' -'.intval($list->getVar('day_limit')).' days'));
				$filter = "$dateField/**/$earliest/**/>=";
			}
			$sql = $showNew ? array() : array($this->hasChangedSQL($list));
			$unseenSQL = $xoopsUser ? array_merge($sql, array($this->unseenSQL($list, $dateField))) : array();
			list($entries, $liveTotal) = $this->gatherEntries($list, $filter, $scope, $handles, $limit, $dateField, $unseenOnly ? $unseenSQL : $sql);
			$contents['total'] = $liveTotal;
			foreach($entries as $entry) {
				$contents['lines'][] = $this->makeLine($entry, $list, $dateField);
			}
			if($unseenOnly) {
				$unseenTotal = $liveTotal;
			} elseif($xoopsUser AND $liveTotal) {
				list(, $unseenTotal) = $this->gatherEntries($list, $filter, $scope, array(), 1, $dateField, $unseenSQL); // only for the count
			}
		}
		$contents['lines'] = $this->markUnseen($contents['lines'], $list);

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if($list->getVar('show_deleted') AND $form_handler->get($fid)->getVar('store_revisions') AND $form_handler->revisionsTableExists($fid)) {
			$deletions = $this->getDeletionLines($list, $scope, $handles, $limit, $unseenOnly);
			$unseenTotal += count(array_filter(array_column($deletions, 'unseen')));
			$contents['lines'] = array_merge($contents['lines'], $deletions);
		}
		usort($contents['lines'], function($a, $b) {
			return strcmp($b['date'], $a['date']) ?: $b['entry_id'] <=> $a['entry_id'];
		});
		$contents['lines'] = array_slice($contents['lines'], 0, $limit);
		$contents['unseen'] = $unseenTotal;
		return $contents;
	}

	/**
	 * The conditions of an activity list, in the format the queries take
	 * @param object $list The activity list
	 * @return array The conditions, or an empty array if there are none
	 */
	function getConditions($list) {
		$conditions = $list->getVar('conditions');
		return (is_array($conditions) AND !empty($conditions[0])) ? $conditions : array();
	}

	/**
	 * Gather entries for an activity list. Everything that limits what the user can see applies: the scope, and the per-group filters,
	 * which gatherDataset adds itself. The flags that other code uses to change what a query does are put aside meanwhile, since a
	 * list can be drawn in the middle of anything.
	 *
	 * @param object $list The activity list
	 * @param string $activeFilter A filter to go with the list's conditions
	 * @param array|string $scope The scope, from buildScope()
	 * @param array $handles The elements to gather
	 * @param int $limit The most entries to gather
	 * @param string $dateField The date to sort by
	 * @param array $mainFormSQL Conditions in SQL, on the fields of the form, which is called main
	 * @param bool $fromRevisions Gather revisions, not the entries as they are now
	 * @return array The entries, and how many there are altogether
	 */
	private function gatherEntries($list, $activeFilter, $scope, $handles, $limit, $dateField, $mainFormSQL = array(), $fromRevisions = false) {
		include_once XOOPS_ROOT_PATH.'/modules/formulize/include/extract.php';
		$flags = array('formulize_getCountForPageNumbers', 'formulize_countMasterResultsForPageNumbers', 'formulize_doNotCacheDataSet', 'formulize_getDataFromRevisionsTable',
			'formulize_setBaseQueryForCalcs', 'formulize_setQueryForExport', 'formulize_returnAfterSettingBaseQuery', 'formulize_mainFormSQL');
		$setAside = array();
		foreach($flags as $flag) {
			if(isset($GLOBALS[$flag])) {
				$setAside[$flag] = $GLOBALS[$flag];
				unset($GLOBALS[$flag]);
			}
		}
		if($fromRevisions) {
			$GLOBALS['formulize_getDataFromRevisionsTable'] = true;
		} else {
			$GLOBALS['formulize_getCountForPageNumbers'] = true;
		}
		$fid = intval($list->getVar('fid'));
		if($mainFormSQL) {
			// formulize_parseFilter() takes it from here. It's never part of the filter, which a request could forge. See extract.php
			$GLOBALS['formulize_mainFormSQL'] = array($fid => implode(' AND ', $mainFormSQL));
		}
		// andor is left at its default, AND. If it's ever OR, formulize_mainFormSQL needs changing: formulize_parseFilter() puts it with the main form's
		// AND filters, and the count query joins those to the OR filters with andor, so the count would stop applying it. See extract.php
		$dataset = gatherDataset(
			$fid,
			array($fid => ($handles ? $handles : array('entry_id'))),
			array(
				'fundamental_filters' => $this->getConditions($list),
				'active_filters' => $activeFilter
			),
			scope: $scope,
			limitStart: 0,
			limitSize: $limit,
			sortField: "$dateField,entry_id",
			sortOrder: 'DESC,DESC',
			frid: 0,
			bypassCache: true
		);
		$total = isset($GLOBALS['formulize_countMasterResultsForPageNumbers']) ? intval($GLOBALS['formulize_countMasterResultsForPageNumbers']) : 0;
		foreach($flags as $flag) {
			unset($GLOBALS[$flag]);
		}
		foreach($setAside as $flag => $value) {
			$GLOBALS[$flag] = $value;
		}
		return array(array_filter((array) $dataset, 'is_array'), $total);
	}

	/**
	 * The SQL for whether an entry has been changed since it was made. A change soon after is part of making it. See
	 * DEFAULT_SECONDS_TO_CREATE. makeLine() goes by the same rule.
	 * @param object $list The activity list
	 * @return string A condition on the form's fields
	 */
	private function hasChangedSQL($list) {
		return "main.mod_datetime > DATE_ADD(main.creation_datetime, INTERVAL ".intval($list->getVar('seconds_to_create'))." SECOND)";
	}

	/**
	 * The SQL for whether the current user hasn't seen an entry: someone else made or changed it, since the user last marked the list as
	 * seen, and since they last opened the entry. An entry they've never opened hasn't been seen, however old it is.
	 * markUnseen() goes by the same rule.
	 * @param object $list The activity list
	 * @param string $dateField The date the list goes by, creation_datetime or mod_datetime
	 * @return string A condition on the form's fields
	 */
	private function unseenSQL($list, $dateField) {
		global $xoopsUser;
		$uid = intval($xoopsUser->getVar('uid'));
		$markedSeen = $this->getMarkedSeenTime($uid, $list->getVar('list_id'));
		// who did it. See makeLine()
		$doneBy = $dateField == 'mod_datetime' ? 'main.mod_uid' : "IF(".$this->hasChangedSQL($list).", main.creation_uid, main.mod_uid)";
		return "$doneBy != $uid"
			.($markedSeen ? " AND main.$dateField > '".formulize_db_escape($markedSeen)."'" : "")
			." AND NOT EXISTS(SELECT 1 FROM ".$this->db->prefix('formulize_activity_seen')." AS seen WHERE seen.uid = $uid AND seen.fid = ".intval($list->getVar('fid'))
			." AND seen.entry_id = main.entry_id AND seen.seen_datetime >= main.$dateField)";
	}

	/**
	 * Work out which of these lines the current user hasn't seen. A deleted entry can't be opened, so only marking the list as seen does that.
	 * See unseenSQL()
	 * @param array $lines The lines. See getContents()
	 * @param object $list The activity list
	 * @return array The lines, with unseen set
	 */
	private function markUnseen($lines, $list) {
		global $xoopsUser;
		if(!$xoopsUser OR !$lines) {
			return $lines;
		}
		$uid = intval($xoopsUser->getVar('uid'));
		$markedSeen = $this->getMarkedSeenTime($uid, $list->getVar('list_id'));
		$seenTimes = $this->getSeenTimes($uid, $list->getVar('fid'), array_column($lines, 'entry_id'));
		foreach($lines as $i => $line) {
			$seen = ($line['kind'] != 'deleted' AND isset($seenTimes[$line['entry_id']])) ? $seenTimes[$line['entry_id']] : '';
			$lines[$i]['unseen'] = ($line['done_by'] != $uid AND $line['date'] > $markedSeen AND $line['date'] > $seen);
		}
		return $lines;
	}

	/**
	 * What an activity list says about one entry
	 * @param array $entry The entry, from a dataset
	 * @param object $list The activity list
	 * @param string $dateField The date the list goes by, creation_datetime or mod_datetime
	 * @return array The line. See getContents()
	 */
	private function makeLine($entry, $list, $dateField) {
		$entryIds = getEntryIds($entry, $list->getVar('fid'));
		// a change soon after the entry was made is part of making it. See DEFAULT_SECONDS_TO_CREATE
		$hasChanged = strtotime((string) getValue($entry, 'mod_datetime')) > strtotime((string) getValue($entry, 'creation_datetime')) + $list->getVar('seconds_to_create');
		$isNew = ($dateField == 'creation_datetime' OR !$hasChanged);
		return array(
			'kind' => $isNew ? 'new' : 'updated',
			'entry_id' => intval($entryIds[0]),
			'date' => (string) getValue($entry, $dateField),
			'uid' => intval(getValue($entry, $isNew ? 'creation_uid' : 'mod_uid')),
			// who did it. Someone can make an entry on behalf of someone else, and then the creator didn't do it, unless it has been changed since and there's no telling
			'done_by' => intval(getValue($entry, ($isNew AND $hasChanged) ? 'creation_uid' : 'mod_uid')),
			'entry' => $entry,
			'unseen' => false
		);
	}

	/**
	 * The deletions in an activity list. The deletion log says which entries, and the revision history has what was in them, so
	 * the list's conditions and the user's per-group filters are checked against that.
	 * @param object $list The activity list
	 * @param array|string $scope The scope, from buildScope()
	 * @param array $handles The elements to gather
	 * @param int $limit The most to return
	 * @param bool $unseenOnly Leave out the ones the user has seen
	 * @return array Lines. See getContents()
	 */
	private function getDeletionLines($list, $scope, $handles, $limit, $unseenOnly) {
		$lines = array();
		// each one takes a query, so only go back so far to find some the user can see
		foreach($this->getDeletions($list->getVar('fid'), max(50, $limit * 2), $list->getVar('day_limit')) as $deletion) {
			if(count($lines) >= $limit) {
				break;
			}
			list($line) = $this->markUnseen(array(array(
				'kind' => 'deleted',
				'entry_id' => intval($deletion['entry_id']),
				'date' => $deletion['deletion_date'],
				'uid' => intval($deletion['user_id']),
				'done_by' => intval($deletion['user_id']),
				'unseen' => false
			)), $list);
			if($unseenOnly AND !$line['unseen']) {
				continue;
			}
			$revisionScope = $scope;
			if(is_array($scope)) {
				// the entry's groups were deleted with it, but the log has them
				if(!array_intersect(array_map('intval', $scope), array_map('intval', explode(',', (string) $deletion['owner_groups'])))) {
					continue;
				}
				$revisionScope = '';
			}
			list($entries) = $this->gatherEntries($list, 'revision_id/**/'.intval($deletion['revision_id']).'/**/=', $revisionScope, $handles, 1, 'mod_datetime', fromRevisions: true);
			if($line['entry'] = reset($entries)) {
				$lines[] = $line;
			}
		}
		return $lines;
	}

	/**
	 * The elements whose values an activity list shows to the current user: the form's principal identifier, which names each entry, and
	 * then the list's columns. Leaves out any the user isn't allowed to see.
	 * @param object $list The activity list
	 * @return array Element handle => element object. The principal identifier is first, if there is one.
	 */
	private function getElementsShown($list) {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$fid = intval($list->getVar('fid'));
		$allowed = getAllAllowedColHandles($fid);
		$elements = array();
		$principalIdentifier = intval($form_handler->get($fid)->getVar('pi'));
		foreach(array_merge(array($principalIdentifier), (array) $list->getVar('columns')) as $elementId) {
			if($elementId AND $element = $element_handler->get($elementId) AND isset($allowed[$element->getVar('ele_handle')])) {
				$elements[$element->getVar('ele_handle')] = $element;
			}
		}
		return $elements;
	}

	/**
	 * An element's value in an entry, ready to show. It's made safe, by the element type, the same as in a list of entries.
	 * @param array $entry The entry, from a dataset
	 * @param string $handle The element's handle
	 * @param int $entryId The entry's id
	 * @return string HTML
	 */
	private function getValueToShow($entry, $handle, $entryId) {
		$values = array();
		foreach((array) getValue($entry, $handle) as $value) {
			if((string) $value !== '') {
				$values[] = formatDataForList($value, $handle, 0, $entryId);
			}
		}
		return implode(', ', $values);
	}

	/**
	 * The security token for marking lists as seen. One does for every list on the page.
	 * @return string
	 */
	private function getMarkSeenToken() {
		if($this->markSeenToken === null) {
			$this->markSeenToken = (string) icms::$security->createToken(0, 'formulize_activity_token');
		}
		return $this->markSeenToken;
	}

	/**
	 * Where the links in an activity list go
	 * @param object $list The activity list
	 * @return array The id of the screen that entries open in, or 0 if there is none, the address of the list screen for "View all", and whether
	 *   entries open in the drawer, which they do when they would from that list screen
	 */
	private function getDestinations($list) {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$screen_handler = xoops_getmodulehandler('screen', 'formulize');
		$fid = intval($list->getVar('fid'));
		$formObject = $form_handler->get($fid);
		// a screen that was chosen can have been deleted since
		$entryScreen = $list->getVar('viewentryscreen') ? $screen_handler->get($list->getVar('viewentryscreen')) : false;
		if(!$entryScreen AND $formObject->getVar('defaultform')) {
			$entryScreen = $screen_handler->get($formObject->getVar('defaultform'));
		}
		$listScreen = $list->getVar('viewallscreen') ? $screen_handler->get($list->getVar('viewallscreen')) : false;
		if(!$listScreen AND $formObject->getVar('defaultlist')) {
			$listScreen = $screen_handler->get($formObject->getVar('defaultlist'));
		}
		$url = XOOPS_URL."/modules/formulize/index.php?fid=$fid";
		$opensInDrawer = false;
		if($listScreen) {
			$alternateURL = formulize_buildAlternateURL(formulize_alternateURLParts($listScreen));
			$url = $alternateURL ? $alternateURL : XOOPS_URL.'/modules/formulize/index.php?sid='.intval($listScreen->getVar('sid'));
			if($listScreen->getVar('type') == 'listOfEntries') {
				$listOfEntriesScreen_handler = xoops_getmodulehandler('listOfEntriesScreen', 'formulize');
				$opensInDrawer = $listOfEntriesScreen_handler->get($listScreen->getVar('sid'))->getVar('editdestination') == 'drawer';
			}
		}
		return array($entryScreen ? intval($entryScreen->getVar('sid')) : 0, $url, $opensInDrawer);
	}

	/**
	 * A person's name, ready to show
	 * @param int $uid The user id
	 * @return string HTML
	 */
	private function getPersonName($uid) {
		$uid = intval($uid);
		if(!isset($this->personNames[$uid])) {
			$member_handler = xoops_gethandler('member');
			$user = $uid ? $member_handler->getUser($uid) : false;
			if($user) {
				$this->personNames[$uid] = $user->getVar('name') ? $user->getVar('name') : $user->getVar('uname');
			} else {
				$this->personNames[$uid] = $uid ? '' : _FORM_ANON_USER; // someone whose account is gone has no name
			}
		}
		return $this->personNames[$uid];
	}

}
