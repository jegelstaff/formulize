<?php
/**
 * Everywhere a setting refers to groups inside a list or a serialized value, worked out from a single declaration
 *
 * @package Formulize
 */

if (!defined("XOOPS_ROOT_PATH")) {
	die("XOOPS root path not defined");
}

/**
 * Reads and changes the groups that settings name, whatever way each setting stores them.
 *
 * The declaration is $modversion['formulize_group_references'] in xoops_version.php: for each table, its key and the
 * columns that name groups, with the shape of what is stored in each. What an element type keeps in its own ele_value
 * is declared on that type's handler, as a static $eleValueGroupReferences, the same way elements are declared in
 * $eleValueReferences (see formulizeElementReferences).
 *
 * Whatever changes the groups only works with a list of group ids. The shape is what knows how to read the ids, which
 * values aren't lists of groups and have to be left alone, and what to store when there are no groups left:
 *
 *   shape          stored as                            left alone                    no groups left
 *   switch         ,5,12,                               1 for all, 0 for none         0
 *   scope          5,12                                 all, and empty for no limit   none
 *   list           5,12                                 empty                         empty
 *   button_groups  an array of ids in each button's     null, when everyone sees      an empty array, so
 *                  'groups'                             the button                    nobody sees the button
 *   per_type       ele_value, as the element type declares
 *
 * Deletions aren't part of this: a group's id can stay in a setting after the group is deleted, and gives nobody anything.
 *
 * Tables with a row for each group that's given something, such as permissions and menu links, are declared separately,
 * in $modversion['formulize_group_rows']. copyRows() and deleteRows() work from that.
 */
class formulizeGroupReferences {

	/**
	 * The declaration of every table with columns that name groups, from xoops_version.php
	 * @return array table => its declaration
	 */
	public static function declaration() {
		static $declaration = null;
		if ($declaration === null) {
			$module_handler = xoops_gethandler('module');
			$formulizeModule = $module_handler->getByDirname('formulize');
			$declared = $formulizeModule ? $formulizeModule->getInfo('formulize_group_references') : false;
			$declaration = is_array($declared) ? $declared : array();
		}
		return $declaration;
	}

	/**
	 * The declaration of every table with a row for each group, from xoops_version.php
	 * @return array table => array('columns' => the columns with a group's id, 'copy' => how its rows are copied)
	 */
	public static function rowsDeclaration() {
		static $declaration = null;
		if ($declaration === null) {
			$module_handler = xoops_gethandler('module');
			$formulizeModule = $module_handler->getByDirname('formulize');
			$declared = $formulizeModule ? $formulizeModule->getInfo('formulize_group_rows') : false;
			$declaration = is_array($declared) ? $declared : array();
		}
		return $declaration;
	}

	/**
	 * Give one group the rows another group has, in the tables declared to be copied as they are, such as per-group filters and
	 * menu links. The target's own rows in those tables are deleted first. Permissions and scope are copied by
	 * copyGroupPermissions(), which calls this.
	 * @param int $sourceGroupId The group to copy from
	 * @param int $targetGroupId The group to copy to
	 * @return bool False if anything couldn't be copied
	 */
	public static function copyRows($sourceGroupId, $targetGroupId) {
		global $xoopsDB;
		$sourceGroupId = intval($sourceGroupId);
		$targetGroupId = intval($targetGroupId);
		$success = true;
		foreach (self::rowsDeclaration() as $table => $spec) {
			if ($spec['copy'] != 'rows') {
				continue;
			}
			$groupColumn = $spec['columns'][0];
			// every other column is copied as it is, except the row's own id, which the database gives the new row
			$columns = array();
			if (!$result = $xoopsDB->queryF("SHOW COLUMNS FROM ".$xoopsDB->prefix($table))) {
				$success = false;
				continue;
			}
			while ($column = $xoopsDB->fetchArray($result)) {
				if ($column['Field'] != $groupColumn AND stripos($column['Extra'], 'auto_increment') === false) {
					$columns[] = '`'.$column['Field'].'`';
				}
			}
			$columnList = implode(', ', $columns);
			$success = $xoopsDB->queryF("DELETE FROM ".$xoopsDB->prefix($table)." WHERE `$groupColumn` = $targetGroupId")
				AND $xoopsDB->queryF("INSERT INTO ".$xoopsDB->prefix($table)." (`$groupColumn`, $columnList) SELECT $targetGroupId, $columnList FROM ".$xoopsDB->prefix($table)." WHERE `$groupColumn` = $sourceGroupId")
				AND $success;
		}
		return $success;
	}

	/**
	 * Delete everything a group is given, or that's said about it, in every table declared to have a row for each group. The
	 * group itself isn't deleted. See deleteGroupById().
	 * @param int $groupId The group
	 * @return bool False if anything couldn't be deleted
	 */
	public static function deleteRows($groupId) {
		global $xoopsDB;
		$groupId = intval($groupId);
		if (!$groupId) {
			return false;
		}
		$success = true;
		foreach (self::rowsDeclaration() as $table => $spec) {
			$where = array();
			foreach ($spec['columns'] as $column) {
				$where[] = "`$column` = $groupId";
			}
			$success = $xoopsDB->queryF("DELETE FROM ".$xoopsDB->prefix($table)." WHERE ".implode(' OR ', $where)) AND $success;
		}
		return $success;
	}

	/**
	 * Change a list of groups so that each target group is in it when its source group is, and isn't when it isn't
	 * @param array $groups Group ids
	 * @param array $groupMap Source group id => array of target group ids. Applied in order, so a target can be the source of a later one.
	 * @return array The changed list
	 */
	public static function matchTargetsToSources($groups, $groupMap) {
		foreach ($groupMap as $sourceGroupId => $targetGroupIds) {
			$targetGroupIds = array_map('intval', $targetGroupIds);
			$groups = in_array(intval($sourceGroupId), $groups)
				? array_merge($groups, array_diff($targetGroupIds, $groups))
				: array_diff($groups, $targetGroupIds);
		}
		return array_values($groups);
	}

	/**
	 * Change the groups named in an element's settings. The element isn't saved.
	 * @param object $element The element, changed with setVar
	 * @param callable $changeGroups Is given an array of group ids, and returns the ones to have instead
	 * @return bool True if anything changed, so the element needs saving
	 */
	public static function changeGroupsInElement($element, $changeGroups) {
		$changed = false;
		foreach (self::declaration()['formulize']['columns'] ?? array() as $column => $spec) {
			$value = $element->getVar($column);
			$newValue = self::changeGroups($spec['shape'], $value, $changeGroups, $element->getVar('ele_type'));
			if ($newValue !== $value) {
				$element->setVar($column, $newValue);
				$changed = true;
			}
		}
		return $changed;
	}

	/**
	 * Change the groups named in one row of a table. Nothing is written to the database.
	 * @param string $table The table's name, without the prefix
	 * @param array $row column => value, as they are in the database. A row of the elements table needs its ele_type.
	 * @param callable $changeGroups Is given an array of group ids, and returns the ones to have instead
	 * @return array The row, with any changes made
	 */
	public static function changeGroupsInRow($table, $row, $changeGroups) {
		foreach (self::declaration()[$table]['columns'] ?? array() as $column => $spec) {
			if (!isset($row[$column])) {
				continue;
			}
			$serialized = in_array($spec['shape'], array('per_type', 'button_groups'));
			$value = $serialized ? @unserialize($row[$column], array('allowed_classes' => false)) : $row[$column];
			$newValue = self::changeGroups($spec['shape'], $value, $changeGroups, $row['ele_type'] ?? '');
			if ($newValue !== $value) {
				$row[$column] = $serialized ? serialize($newValue) : $newValue;
			}
		}
		return $row;
	}

	/**
	 * Change the groups named in every row of a table, and save the rows that changed. For elements, use changeGroupsInElement
	 * and save them with their handler.
	 * @param string $table The table's name, without the prefix
	 * @param callable $changeGroups Is given an array of group ids, and returns the ones to have instead
	 * @return bool False if anything couldn't be read or saved
	 */
	public static function changeGroupsInTable($table, $changeGroups) {
		global $xoopsDB;
		$success = true;
		$key = self::declaration()[$table]['key'];
		$columns = array_keys(self::declaration()[$table]['columns']);
		if (!$result = $xoopsDB->query("SELECT `$key`, `".implode('`, `', $columns)."` FROM ".$xoopsDB->prefix($table))) {
			return false;
		}
		while ($row = $xoopsDB->fetchArray($result)) {
			$changes = array();
			foreach (self::changeGroupsInRow($table, $row, $changeGroups) as $column => $value) {
				if ($value !== $row[$column]) {
					$changes[] = "`$column` = ".$xoopsDB->quoteString($value);
				}
			}
			if ($changes AND !$xoopsDB->queryF("UPDATE ".$xoopsDB->prefix($table)." SET ".implode(', ', $changes)." WHERE `$key` = ".intval($row[$key]))) {
				$success = false;
			}
		}
		return $success;
	}

	/**
	 * Change the groups in one value, according to its shape
	 * @return mixed The changed value, or the same value if its groups didn't change or it doesn't name any
	 */
	private static function changeGroups($shape, $value, $changeGroups, $elementType = '') {
		if ($shape == 'per_type' OR $shape == 'button_groups') {
			if (!is_array($value)) {
				return $value;
			}
			if ($shape == 'per_type') {
				foreach (formulizeElementReferences::eleValueDeclaration($elementType, 'eleValueGroupReferences') as $key => $spec) {
					if (isset($value[$key])) {
						$value[$key] = self::changeGroups($spec['shape'], $value[$key], $changeGroups);
					}
				}
			} else {
				foreach ($value as $buttonId => $button) {
					if (is_array($button) AND isset($button['groups'])) {
						$value[$buttonId]['groups'] = self::changeGroups('array', $button['groups'], $changeGroups);
					}
				}
			}
			return $value;
		}
		$groups = self::readGroups($shape, $value);
		if ($groups === null) {
			return $value;
		}
		$newGroups = array_values($changeGroups($groups));
		return $newGroups === $groups ? $value : self::writeGroups($shape, $newGroups);
	}

	/**
	 * The group ids in a value
	 * @return array|null The ids, or null if the value isn't a list of groups, such as when it means all groups
	 */
	private static function readGroups($shape, $value) {
		if ($shape == 'array') {
			$parts = is_string($value) ? @unserialize($value, array('allowed_classes' => false)) : $value; // custom buttons have been saved with their groups serialized, see processCustomButton()
			if (!is_array($parts)) {
				return null;
			}
		} else {
			$value = (string) $value;
			$parts = explode(',', $value);
			if ($value === '' OR ($shape == 'switch' AND count($parts) == 1) OR in_array('all', $parts)) {
				return null;
			}
		}
		return array_values(array_unique(array_map('intval', array_filter($parts, 'is_numeric'))));
	}

	/**
	 * Group ids, the way a setting stores them
	 */
	private static function writeGroups($shape, $groups) {
		switch ($shape) {
			case 'array':
				return $groups;
			case 'switch':
				return $groups ? ','.implode(',', $groups).',' : '0';
			case 'scope':
				return $groups ? implode(',', $groups) : 'none'; // empty would mean there's no limit
			default:
				return implode(',', $groups);
		}
	}
}
