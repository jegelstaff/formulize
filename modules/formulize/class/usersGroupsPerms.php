<?php
###############################################################################
##               Formulize - ad hoc form creation and reporting              ##
##                    Copyright (c) 2009 Freeform Solutions                  ##
###############################################################################
##  This program is free software; you can redistribute it and/or modify     ##
##  it under the terms of the GNU General Public License as published by     ##
##  the Free Software Foundation; either version 2 of the License, or        ##
##  (at your option) any later version.                                      ##
##                                                                           ##
##  You may not change or alter any portion of this comment or credits       ##
##  of supporting developers from this source code or any supporting         ##
##  source code which is considered copyrighted (c) material of the          ##
##  original comment or credit authors.                                      ##
##                                                                           ##
##  This program is distributed in the hope that it will be useful,          ##
##  but WITHOUT ANY WARRANTY; without even the implied warranty of           ##
##  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the            ##
##  GNU General Public License for more details.                             ##
##                                                                           ##
##  You should have received a copy of the GNU General Public License        ##
##  along with this program; if not, write to the Free Software              ##
##  Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307 USA ##
###############################################################################
##  Author of this file: Freeform Solutions                                  ##
##  Project: Formulize                                                       ##
###############################################################################

include_once XOOPS_ROOT_PATH.'/modules/formulize/include/functions.php';
include_once XOOPS_ROOT_PATH.'/modules/formulize/class/forms.php';

#[AllowDynamicProperties]
class formulizePermHandler {

    var $fid;                               // the form this Perm Handler object is attached to
    static $cached_permissions = array();   // permission checks are called frequently for the same entries, so cache the results
    static $formulize_module_id = null;
    private static $ownAccountCache = array(); // cache for isUserOwnAccountEntry results


    /**
     * Determine whether a user is editing their own account entry, either in the system users
     * ad hoc form (where entry_id equals uid) or in an entries-are-users form (where a uid
     * column links the entry to the user).  Results are cached so the DB queries run at most
     * once per (form_id, user_id, entry_id) combination per page load.
     *
     * @param int       $form_id  The form ID
     * @param int       $user_id  The logged-in user ID
     * @param int|mixed $entry_id The entry ID being rendered/saved
     * @return bool True if this is the user's own account entry
     */
    public static function isUserOwnAccountEntry($form_id, $user_id, $entry_id) {
        $form_id  = intval($form_id);
        $user_id  = intval($user_id);
        $entry_id = intval($entry_id);

        if (!$form_id || !$user_id || !$entry_id) {
            return false;
        }

        $cache_key = "$form_id:$user_id:$entry_id";
        if (array_key_exists($cache_key, self::$ownAccountCache)) {
            return self::$ownAccountCache[$cache_key];
        }

        global $xoopsDB;
        $fi_table = $xoopsDB->prefix('formulize_id');

        // System users form: entry_id IS the uid
        $sysRes = $xoopsDB->query("SELECT id_form FROM $fi_table WHERE form_handle = '__system_users' LIMIT 1");
        if ($sysRes && ($sysRow = $xoopsDB->fetchArray($sysRes))) {
            if ((int)$sysRow['id_form'] === $form_id && $entry_id === $user_id) {
                return self::$ownAccountCache[$cache_key] = true;
            }
        }

        // EAU form: the form must have entries_are_users=1 and the entry's uid column must match
        $eauRes = $xoopsDB->query("SELECT form_handle FROM $fi_table WHERE id_form = $form_id AND entries_are_users = 1 LIMIT 1");
        if ($eauRes && ($eauRow = $xoopsDB->fetchArray($eauRes))) {
            $uid_col   = 'formulize_user_account_uid_' . $form_id;
            $data_table = $xoopsDB->prefix('formulize_' . $eauRow['form_handle']);
            $chkRes = $xoopsDB->query("SELECT entry_id FROM $data_table WHERE entry_id = $entry_id AND `$uid_col` = $user_id LIMIT 1");
            if ($chkRes && $xoopsDB->fetchArray($chkRes)) {
                return self::$ownAccountCache[$cache_key] = true;
            }
        }

        return self::$ownAccountCache[$cache_key] = false;
    }


    function __construct($fid) {
        $this->fid = intval($fid);
    }


    /**
     * Return the canonical list of Formulize form permission names.
     *
     * @return array Array of permission name strings
     */
    static function getPermissionList() {
        // canonical list of form permissions
        return array("view_form", "add_own_entry", "update_own_entry", "delete_own_entry", "update_other_entries", "delete_other_entries",
            "add_proxy_entries", "view_groupscope", "view_globalscope", "view_private_elements", "update_other_reports", "delete_other_reports",
            "publish_reports", "publish_globalscope", "set_notifications_for_others", "import_data", "edit_form", "delete_form",
            "update_entry_ownership", "ignore_editing_lock", "update_group_entries", "delete_group_entries");
    }


    /**
     * Check whether a user belongs to any group with delete permission on a form.
     *
     * Used only to decide whether to include a delete button in the UI, not as a security gate.
     *
     * @param int $form_id The form ID
     * @param int $user_id The user ID
     * @return bool True if the user has any delete permission on the form
     */
    static function user_can_delete_from_form($form_id, $user_id) {
        $cache_key = "delete-button $form_id $user_id";
        if (!isset(self::$cached_permissions[$cache_key])) {
            self::$cached_permissions[$cache_key] = false;

            if (null == self::$formulize_module_id)
                self::$formulize_module_id = getFormulizeModId();

            $gperm_handler =& xoops_gethandler('groupperm');
            $member_handler =& xoops_gethandler('member');
            $groups = $member_handler->getGroupsByUser($user_id);

            if ($gperm_handler->checkRight("delete_own_entry", $form_id, $groups, self::$formulize_module_id)
                or $gperm_handler->checkRight("delete_other_entries", $form_id, $groups, self::$formulize_module_id)
                or $gperm_handler->checkRight("delete_group_entries", $form_id, $groups, self::$formulize_module_id))
            {
                // user belongs to a group that can delete entries from the form
                self::$cached_permissions[$cache_key] = true;
            }
        }
        return self::$cached_permissions[$cache_key];
    }


    /**
     * Check whether a user is allowed to update a specific entry.
     *
     * @param int       $form_id  The form ID
     * @param int       $user_id  The user ID
     * @param int|mixed $entry_id The entry ID ("new" or numeric)
     * @return bool True if the user may update the entry
     */
    static function user_can_edit_entry($form_id, $user_id, $entry_id) {
        if (self::isUserOwnAccountEntry($form_id, $user_id, $entry_id)) {
            return true;
        }
        // Self-registration: during the public signup flow (signup.php) an anonymous visitor may fill
        // in and save a brand-new entry on the System Users form to create their own account. Gated by
        // formulize_selfRegistrationActive() (signup flag + no logged-in user + site policy) and
        // limited to a new entry on the system users form, so it can never grant edit rights to an
        // existing user's record or on any other form.
        if (!is_numeric($entry_id)
            && function_exists('formulize_selfRegistrationActive')
            && formulize_selfRegistrationActive()) {
            $form_handler = xoops_getmodulehandler('forms', 'formulize');
            if (($formObject = $form_handler->get($form_id)) && $formObject->isSystemUsersTableForm()) {
                return true;
            }
        }
        return self::user_can_modify_entry("update", $form_id, $user_id, $entry_id);
    }

    /**
     * Check whether a user has real Formulize form permission to edit a specific entry,
     * without the own-account auto-grant from isUserOwnAccountEntry.
     *
     * Use this when own-account access should not override element-level edit decisions — e.g.
     * to decide whether to disable non-private elements for a user viewing their own EAU entry
     * but holding only view (not edit) rights on the form.
     */
    public static function user_has_formulize_edit_permission($form_id, $user_id, $entry_id) {
        return self::user_can_modify_entry("update", $form_id, $user_id, $entry_id);
    }


    /**
     * Check whether a user is allowed to delete a specific entry.
     *
     * Use this both to show the delete checkbox and as a security check before actual deletion.
     *
     * @param int       $form_id  The form ID
     * @param int       $user_id  The user ID
     * @param int|mixed $entry_id The entry ID
     * @return bool True if the user may delete the entry
     */
    static function user_can_delete_entry($form_id, $user_id, $entry_id) {
        return self::user_can_modify_entry("delete", $form_id, $user_id, $entry_id);
    }


    private static function user_can_modify_entry($action, $form_id, $user_id, $entry_id) {
        if (!in_array($action, array("update", "delete")))
            throw new Exception("Error: specify either update or delete when calling user_can_modify_entry();");

        $cache_key = "$action $form_id $user_id $entry_id";
        if (!isset(self::$cached_permissions[$cache_key])) {
            self::$cached_permissions[$cache_key] = false;

            if (null == self::$formulize_module_id)
                self::$formulize_module_id = getFormulizeModId();

            $gperm_handler =& xoops_gethandler('groupperm');
            $member_handler =& xoops_gethandler('member');
            $groups = $user_id == 0 ? array(XOOPS_GROUP_ANONYMOUS) : $member_handler->getGroupsByUser($user_id);

            if (formulize_isNewEntryId($entry_id) or "" == $entry_id) {
                if ("update" == $action) {
                    // user has permission to add new entries
                    self::$cached_permissions[$cache_key] = $gperm_handler->checkRight("add_own_entry", $form_id, $groups, self::$formulize_module_id);

                    if (!self::$cached_permissions[$cache_key]) {
                        self::$cached_permissions[$cache_key] = $gperm_handler->checkRight("add_proxy_entries", $form_id, $groups, self::$formulize_module_id);
                    }
                } else {
                    self::$cached_permissions[$cache_key] = false;  // cannot delete an entry which has not been saved
                }
            } else {
                // first check if this an entry by current user and they can edit their own entries
                // for anonymous users (uid 0), ownership is not proof of identity since uid 0 is every
                // anonymous visitor, so additionally require an unforgeable token for the entry
                if (getEntryOwner($entry_id, $form_id) == $user_id
                    AND ($user_id != 0 OR formulize_anonHoldsEntry($form_id, $entry_id))) {
                    // user can update entry because it is their own and they have permission to update their own entries
                    self::$cached_permissions[$cache_key] = $gperm_handler->checkRight("{$action}_own_entry", $form_id, $groups, self::$formulize_module_id);
                }
                // next, check group and other permissions, even for own entries
                if (! self::$cached_permissions[$cache_key]) {
                    // user can update entry because they have permission to update entries by others
                    self::$cached_permissions[$cache_key] = $gperm_handler->checkRight("{$action}_other_entries", $form_id, $groups, self::$formulize_module_id);

                    if (!self::$cached_permissions[$cache_key]) {
                        // check if the user belongs to a group with group-edit permission
                        if ($gperm_handler->checkRight("{$action}_group_entries", $form_id, $groups, self::$formulize_module_id)) {
                            // sometimes users can have a special group scope set, so use that if available
                            $formulize_permHandler = new formulizePermHandler($form_id);
                            $view_form_groups = $formulize_permHandler->getGroupScopeGroupIds($groups);
                            if ($view_form_groups === false) {
                                // no special group scope, so use normal view-form permissions
                                $view_form_groups = $gperm_handler->getGroupIds("view_form", $form_id, self::$formulize_module_id);
                                // need the groups the user is a member of, that have view form permission
                                $view_form_groups = array_intersect($view_form_groups, $groups);
                            }

                            // get the owner groups for the entry
                            $data_handler = new formulizeDataHandler($form_id);
                            $owner_groups = $data_handler->getEntryOwnerGroups($entry_id);

                            // check if the entry belongs to a group that is part of the scope that the user is permitted to interact with
                            self::$cached_permissions[$cache_key] = count(array_intersect($owner_groups, $view_form_groups));
                        }
                    }
                }
            }
            //Second update to include custom edit check code

            if("update"== $action && $entry_id > 0){
                $formHandler = xoops_getmodulehandler('forms','formulize');
                $formObject = $formHandler->get($form_id);
                self::$cached_permissions[$cache_key] = $formObject->customEditCheck($form_id,$entry_id,$user_id, self::$cached_permissions[$cache_key]);
            }

        }
        return self::$cached_permissions[$cache_key];
    }


	/**
	 * Return an array of group names (keyed by group ID) that are in the scope of the given groups.
	 *
	 * @param int|array $gids Group ID or array of group IDs whose scope you want to query
	 * @return array|false Group names keyed by group ID, or false if no scope is defined
	 */
	function getGroupScopeGroups($gids) {
		return $this->_getGroupScopeGroupsOrIds($gids, 'group_names');
	}

	/**
	 * Return an array of group IDs that are in the scope of the given groups.
	 *
	 * @param int|array $gids Group ID or array of group IDs whose scope you want to query
	 * @return array|false Group IDs, or false if no scope is defined
	 */
	function getGroupScopeGroupIds($gids) {
		return $this->_getGroupScopeGroupsOrIds($gids, 'group_ids');
	}

	/**
	 * Return an array of group IDs whose defined scope includes all of the given groups.
	 *
	 * This is the reverse of getGroupScopeGroupIds(): instead of asking "what is in this
	 * group's scope?", this asks "which groups have these groups in their scope?".
	 *
	 * @param int|array $gids Group ID or array of group IDs to search for in scope definitions
	 * @return array Group IDs that have $gids in their scope
	 */
	function getGroupsHavingSpecificScope($gids) {
		return $this->_getGroupsHavingScopeInfo($gids);
	}

	/**
	 * Return an array of group IDs that have a defined scope which does NOT include the given groups.
	 *
	 * The inverse of getGroupsHavingSpecificScope(): returns groups whose scope is defined
	 * but excludes all of $gids.
	 *
	 * @param int|array $gids Group ID or array of group IDs to exclude from scope matching
	 * @return array Group IDs whose scope does not include any of $gids
	 */
	function getGroupsHavingDifferentSpecificScope($gids) {
		return $this->_getGroupsHavingScopeInfo($gids, true); // true causes the difference to be returned, instead of the groups that do have the specified gids as their scope
	}

	/**
	 * Set the groupscope (view_groupids) for a group on this form.
	 *
	 * Inserts groups that are newly added and removes groups that are no longer in scope.
	 * Template groups in the scope get their entry groups stored with them, see addEntryGroupsOfTemplateGroups().
	 *
	 * @param int       $gid  The group ID whose scope is being set
	 * @param int|array $gids The group ID(s) to set as the scope (empty array clears the scope)
	 * @return bool True on success, false on database failure
	 */
	function setGroupScopeGroups($gid, $gids) {
		if(!is_array($gids)) {
			if(is_numeric($gids) AND $gids > 0) {
				$gids = array(0=>$gids);
			} else {
				$gids = array();
			}
		}
		$gids = self::addEntryGroupsOfTemplateGroups($gid, $gids);
		$groupsToDelete = array();
		$currentViewGroups = $this->getGroupScopeGroupIds($gid);
		if($currentViewGroups !== false) {
			$groupsToInsert = array_diff($gids, (array)$currentViewGroups);
			$groupsToDelete = array_diff((array)$currentViewGroups, $gids);
		} else {
			$groupsToInsert = $gids; // if none are set, then just insert all the ones specified
		}
		global $xoopsDB;
		$insertSQL = "INSERT INTO ".$xoopsDB->prefix("formulize_groupscope_settings"). " (`groupid`, `fid`, `view_groupid`) VALUES ";
		$start = true;
		foreach($groupsToInsert as $k=>$thisInsertGroup) {
			if(is_numeric($thisInsertGroup) AND $thisInsertGroup > 0) {
                if(!$start) { $insertSQL .= ", "; }
                $insertSQL .= "($gid, ".$this->fid.", $thisInsertGroup)";
                $start = false;
            } else {
                unset($groupsToInsert[$k]);
            }
		}
		if(count((array) $groupsToInsert) > 0) {
			if(!$res = $xoopsDB->query($insertSQL))  {
				return false;
			}
		}
		if(count((array) $groupsToDelete) > 0) {
			$deleteSQL = "DELETE FROM ".$xoopsDB->prefix("formulize_groupscope_settings") . " WHERE `fid` = ".$this->fid." AND `groupid` = ".intval($gid)." AND `view_groupid` IN (".implode(", ", $groupsToDelete).")";
			if(!$res = $xoopsDB->query($deleteSQL)) {
				return false;
			}
		}
		$this->_getGroupScopeGroupInfo($gid, true); // true forces the cached values to be updated
		return true;
	}

	/**
	 * Add the entry groups of any template groups in a group's scope, so the scope means every
	 * group in that template group's category. Template groups own no entries, so on its own
	 * a template group in a scope would show nothing. See ai-context/entries-are-users-and-groups.md
	 *
	 * Not for a group from the template group's own form. There it means the same entry's group,
	 * which copyGroupPermissions() puts in when it copies a template group's settings to an entry group.
	 * If all the entry groups were added to a template group's scope, every entry group would get them.
	 *
	 * @param int $gid The group whose scope this is
	 * @param array $gids The groups in the scope
	 * @return array The groups in the scope, with the entry groups added
	 */
	static function addEntryGroupsOfTemplateGroups($gid, $gids) {
		$templateGroupMap = formulizeHandler::getTemplateToEntryGroupMap();
		$templateGroupsInScope = array();
		foreach((array)$gids as $thisGid) {
			if(isset($templateGroupMap[intval($thisGid)])) {
				$templateGroupsInScope[] = intval($thisGid);
			}
		}
		if(empty($templateGroupsInScope)) {
			return $gids;
		}
		global $xoopsDB;
		$formIds = array();
		$groupIdsToLookUp = $templateGroupsInScope;
		$groupIdsToLookUp[] = intval($gid);
		if($res = $xoopsDB->query("SELECT groupid, form_id FROM ".$xoopsDB->prefix("groups")." WHERE groupid IN (".implode(",", $groupIdsToLookUp).")")) {
			while($row = $xoopsDB->fetchArray($res)) {
				$formIds[intval($row['groupid'])] = intval($row['form_id']);
			}
		}
		$ownFormId = isset($formIds[intval($gid)]) ? $formIds[intval($gid)] : 0;
		foreach($templateGroupsInScope as $templateGroupId) {
			if($ownFormId AND isset($formIds[$templateGroupId]) AND $formIds[$templateGroupId] == $ownFormId) {
				continue;
			}
			foreach($templateGroupMap[$templateGroupId] as $entryGroupId) {
				if(!in_array($entryGroupId, $gids)) {
					$gids[] = $entryGroupId;
				}
			}
		}
		return $gids;
	}

	/**
	 * Store the entry groups of these template groups in every groupscope setting that holds the
	 * template groups. Used when entry groups are made, and by the update for scopes saved before
	 * entry groups were stored with them.
	 *
	 * @param array|null $templateGroupIds The template groups, or null for all of them
	 * @return bool True on success, false on database failure
	 */
	static function refreshEntryGroupsInScopes($templateGroupIds = null) {
		if($templateGroupIds === null) {
			$templateGroupIds = array_keys(formulizeHandler::getTemplateToEntryGroupMap());
		}
		$templateGroupIds = array_filter(array_map('intval', (array)$templateGroupIds));
		if(empty($templateGroupIds)) {
			return true;
		}
		global $xoopsDB;
		$sql = "SELECT DISTINCT groupid, fid FROM ".$xoopsDB->prefix("formulize_groupscope_settings")." WHERE view_groupid IN (".implode(",", $templateGroupIds).")";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$scopes = array();
		while($row = $xoopsDB->fetchArray($res)) {
			$scopes[] = $row;
		}
		foreach($scopes as $scope) {
			$permHandler = new formulizePermHandler(intval($scope['fid']));
			$currentScope = $permHandler->getGroupScopeGroupIds(intval($scope['groupid']));
			// setGroupScopeGroups adds the entry groups
			if(!$permHandler->setGroupScopeGroups(intval($scope['groupid']), array_values((array)$currentScope))) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Internal helper: retrieve group-scope info of the requested type for one or more groups.
	 *
	 * @param int|array $gids Group ID or array of group IDs
	 * @param string    $type 'group_names' or 'group_ids'
	 * @return array|false Combined scope data, or false if none found
	 */
	function _getGroupScopeGroupsOrIds($gids, $type) {
		if(!is_array($gids)) {
			$gids = array(0=>intval($gids));
		}
		$groupScopeInfo = array();
		foreach($gids as $gid) {
			if($thisGroupScopeInfo = $this->_getGroupScopeGroupInfo($gid)) {
				$groupScopeInfo = $thisGroupScopeInfo[$type] + $groupScopeInfo;
			}
		}
		ksort($groupScopeInfo);
		if(count((array) $groupScopeInfo) > 0) {
			return $groupScopeInfo;
		} else {
			return false;
		}
	}

	/**
	 * Internal helper: retrieve and cache the groupscope info for a single group on this form.
	 *
	 * @param int  $gid         The group ID
	 * @param bool $updateCache True to force a cache refresh
	 * @return array|false Array with 'group_ids' and 'group_names' keys, or false if no scope defined
	 */
	function _getGroupScopeGroupInfo($gid, $updateCache=false) {
		static $cachedGroupScopeInfo = array();
		if(!isset($cachedGroupScopeInfo[$this->fid][$gid]) OR $updateCache) {
			$cachedGroupScopeInfo[$this->fid][$gid] = array();
			global $xoopsDB;
			$sql = "SELECT t1.view_groupid, t2.name FROM ".$xoopsDB->prefix("formulize_groupscope_settings")." as t1, ".$xoopsDB->prefix("groups")." as t2 WHERE t1.groupid=".intval($gid)." AND t1.fid = ".$this->fid." AND t1.view_groupid=t2.groupid AND t1.view_groupid > 0";
			if($res = $xoopsDB->query($sql)) {
        if($xoopsDB->getRowsNum($res) != 0) {
					while($array = $xoopsDB->fetchArray($res)) {
						$cachedGroupScopeInfo[$this->fid][$gid]['group_ids'][$array['view_groupid']] = $array['view_groupid'];
						$cachedGroupScopeInfo[$this->fid][$gid]['group_names'][$array['view_groupid']] = $array['name'];
					}
				} else { // no forced groups specified for this group
					$cachedGroupScopeInfo[$this->fid][$gid] = false;
				}
			} else { // query failed
				$cachedGroupScopeInfo[$this->fid][$gid] = false;
			}
		}
		return $cachedGroupScopeInfo[$this->fid][$gid];
	}

	/**
	 * Internal helper: return the group IDs that have (or don't have) the given groups in their scope.
	 *
	 * @param int|array $gids      Group ID or array of group IDs to search for
	 * @param bool      $different True to return groups whose scope EXCLUDES $gids (inverse)
	 * @return array Group IDs
	 */
	function _getGroupsHavingScopeInfo($gids, $different=false) {
		if(!is_array($gids)) {
			$gids = array(0=>intval($gids));
		}
		global $xoopsDB;
		if(!$different) {
			$sql = "SELECT groupid FROM ".$xoopsDB->prefix("formulize_groupscope_settings")." WHERE view_groupid IN (".formulize_db_escape(implode(", ", $gids)).") AND fid=".$this->fid;
		} else {
			$sql = "SELECT groupid FROM ".$xoopsDB->prefix("formulize_groupscope_settings")." as t1 WHERE fid = ".$this->fid." AND view_groupid != 0 AND NOT EXISTS(SELECT 1 FROM ".$xoopsDB->prefix("formulize_groupscope_settings")." as t2 WHERE view_groupid IN (".formulize_db_escape(implode(", ", $gids)).") AND fid=".$this->fid." AND t1.groupid = t2.groupid)";
		}
		$res = $xoopsDB->query($sql);
		$foundGids = array();
		while($array = $xoopsDB->fetchArray($res)) {
			$foundGids[] = $array['groupid'];
		}
		return $foundGids;
	}

	/**
	 * Copy group permissions, per-group filters, menu entry permissions, and groupscope from one group to another.
	 * If $modid is specified, only permissions for that module are copied; otherwise all.
	 * Groupscope targets are resolved using an optional mapping, so that relative references
	 * between groups (e.g., template group A scoping template group B) are translated to
	 * corresponding targets (e.g., entry group A scoping entry group B).
	 *
	 * @param int $sourceGroupId The group to copy FROM
	 * @param int $targetGroupId The group to copy TO
	 * @param int|null $modid Module ID to restrict permission copying. Null = all modules.
	 * @param array $groupIdMapping Maps source-side group IDs to target-side group IDs for
	 *   groupscope resolution. When a groupscope target matches a key in this map, the
	 *   corresponding value is used instead. Targets not in the map are copied as-is.
	 * @return bool True on success
	 */
	static function copyGroupPermissions($sourceGroupId, $targetGroupId, $modid = null, $groupIdMapping = array()) {
		$sourceGroupId = intval($sourceGroupId);
		$targetGroupId = intval($targetGroupId);
		if (!$sourceGroupId || !$targetGroupId) {
			return false;
		}

		global $xoopsDB;

		// The target's rights, filters and menu items are deleted and copied again. Without a transaction,
		// its members have none of them in between, so a page drawn for them then has no menu, and they
		// can't open or save their forms. Members of an entry group lose them whenever someone saves
		// its template group's menu entries or permissions.
		$xoopsDB->beginTransaction();
		// Every way out of here commits or rolls back, or the transaction would stay open, and the rest of the
		// request's writes would go into it and be undone when the request ends
		try {
			// Copy group_permission records using the groupperm handler
			$gperm_handler = xoops_gethandler('groupperm');
			$copied = $gperm_handler->copyGroupIdRights($sourceGroupId, $targetGroupId, $modid);

			// Delete existing filters for target group and copy from source
			$copied = $copied && $xoopsDB->queryF("DELETE FROM " . $xoopsDB->prefix("formulize_group_filters") .
				" WHERE groupid = $targetGroupId");

			$sql = "INSERT INTO " . $xoopsDB->prefix("formulize_group_filters") .
				" (fid, groupid, filter) " .
				"SELECT fid, $targetGroupId, filter " .
				"FROM " . $xoopsDB->prefix("formulize_group_filters") .
				" WHERE groupid = $sourceGroupId";
			$copied = $copied && $xoopsDB->queryF($sql); // OK if no rows to copy

			// Delete existing menu entry permissions for target group and copy from source
			// (menu permissions are a Formulize-only concept, so always copied regardless of $modid)
			$copied = $copied && $xoopsDB->queryF("DELETE FROM " . $xoopsDB->prefix("formulize_menu_permissions") .
				" WHERE group_id = $targetGroupId");

			$sql = "INSERT INTO " . $xoopsDB->prefix("formulize_menu_permissions") .
				" (menu_id, group_id, default_screen) " .
				"SELECT menu_id, $targetGroupId, default_screen " .
				"FROM " . $xoopsDB->prefix("formulize_menu_permissions") .
				" WHERE group_id = $sourceGroupId";
			$copied = $copied && $xoopsDB->queryF($sql); // OK if no rows to copy

			// Copy groupscope settings with relative mapping across all forms
			if ($copied) {
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				$forms = $form_handler->getAllForms();
				foreach ($forms as $thisForm) {
					$thisFid = $thisForm->getVar('id_form');
					$permHandler = new formulizePermHandler($thisFid);
					$scopeGroupIds = $permHandler->getGroupScopeGroupIds($sourceGroupId);
					$resolvedScopeGroups = array();
					if (is_array($scopeGroupIds) && count($scopeGroupIds) > 0) {
						foreach ($scopeGroupIds as $scopeGid) {
							$resolvedScopeGroups[] = isset($groupIdMapping[$scopeGid]) ? $groupIdMapping[$scopeGid] : $scopeGid;
						}
					}
					// Always call setGroupScopeGroups so that resetting source to default clears the target too
					$permHandler->setGroupScopeGroups($targetGroupId, $resolvedScopeGroups);
				}
			}
		} catch (Throwable $e) {
			$xoopsDB->rollBack();
			throw $e;
		}

		if ($copied) {
			$copied = $xoopsDB->commit();
		} else {
			$xoopsDB->rollBack();
		}
		return (bool) $copied;
	}

	/**
	 * Copy all permission records, per-group filters, and groupscope settings from one form to another.
	 * Replaces all existing permission data for the target form.
	 *
	 * @param int $sourceFid The form ID to copy permissions FROM
	 * @param int $targetFid The form ID to copy permissions TO
	 * @return bool True on success
	 */
	static function copyFormPermissions($sourceFid, $targetFid) {
		$sourceFid = intval($sourceFid);
		$targetFid = intval($targetFid);
		if (!$sourceFid || !$targetFid || $sourceFid === $targetFid) {
			return false;
		}

		global $xoopsDB;

		// Copy group_permission records using the groupperm handler
		$gperm_handler = xoops_gethandler('groupperm');
		$formulize_module_id = getFormulizeModId();
		if (!$gperm_handler->copyItemRights($sourceFid, $targetFid, $formulize_module_id)) {
			throw new Exception("Failed to copy group permissions from form $sourceFid to form $targetFid");
		}

		// can't copy filters, because they are based on form fields and the fields will be different between the forms.

		// Copy groupscope settings: delete target then insert from source
		$xoopsDB->queryF("DELETE FROM " . $xoopsDB->prefix("formulize_groupscope_settings") . " WHERE fid = $targetFid");
		$xoopsDB->queryF("INSERT INTO " . $xoopsDB->prefix("formulize_groupscope_settings") . " (groupid, fid, view_groupid) "
			. "SELECT groupid, $targetFid, view_groupid FROM " . $xoopsDB->prefix("formulize_groupscope_settings") . " WHERE fid = $sourceFid");

		return true;
	}

	/**
	 * Push a form's permissions out to every form that inherits from it.
	 *
	 * Inheritance is not maintained anywhere in the permission writing itself - the core groupperm handler
	 * knows nothing about forms or parent_perm_fid - so whenever a form's permissions change, this has to
	 * be called or the inheriting forms silently keep the old permissions, with nothing in either form's
	 * settings to reveal the drift. Any caller that writes permissions is responsible for calling it.
	 *
	 * Every current child is refreshed, not only newly added ones, because a parent's permissions can
	 * change without its list of children changing at all. That is safe to repeat: copyFormPermissions()
	 * replaces rather than merges, deleting the target's rows before copying, so running this repeatedly
	 * converges on the same result.
	 *
	 * Only direct children are handled. Chains cannot be created through the admin interface - a form that
	 * inherits cannot itself be declared a parent - so there are no grandchildren to reach.
	 *
	 * @param int $formId The form whose permissions have just changed
	 * @return array The ids of the forms that were updated, in ascending order
	 */
	static function propagatePermissionsToInheritingForms($formId) {
		global $xoopsDB;
		$formId = intval($formId);
		if (!$formId) {
			return array();
		}
		$childIds = array();
		$sql = "SELECT id_form FROM " . $xoopsDB->prefix("formulize_id") . " WHERE parent_perm_fid = $formId ORDER BY id_form";
		if ($result = $xoopsDB->query($sql)) {
			while ($row = $xoopsDB->fetchArray($result)) {
				$childIds[] = intval($row['id_form']);
			}
		}
		foreach ($childIds as $childFid) {
			self::copyFormPermissions($formId, $childFid);
		}
		return $childIds;
	}

	/**
	 * Declare which form a given form inherits its permissions from, and bring it into line.
	 *
	 * The counterpart to setInheritingForms(): that one says "these forms inherit from me", this one says
	 * "I inherit from that one". Both are needed because the relationship is declared from either end in
	 * the admin interface, and both write the same parent_perm_fid column from opposite directions.
	 *
	 * Setting a parent replaces the form's entire permission set with a copy of the parent's, which is why
	 * the copy happens here rather than being left to the caller: a form marked as inheriting but still
	 * holding its own old permissions would be lying about where its permissions come from, and nothing
	 * would reveal the discrepancy until the parent was next saved.
	 *
	 * Clearing the parent (passing 0) does not restore anything. There is nothing to restore to - the old
	 * permissions were overwritten when the parent was set. The form simply keeps whatever it inherited
	 * and becomes free to have them edited directly again.
	 *
	 * @param int $formId The form that will inherit
	 * @param int $parentFid The form to inherit from, or 0 to stop inheriting
	 * @return bool True if the form's permissions were replaced by a copy from the parent
	 */
	static function setPermissionParent($formId, $parentFid) {
		$formId = intval($formId);
		$parentFid = intval($parentFid);
		if (!$formId OR $formId === $parentFid) { // a form inheriting from itself is not a relationship
			return false;
		}
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if (!$formObject = $form_handler->get($formId)) {
			return false;
		}
		if (intval($formObject->getVar('parent_perm_fid')) !== $parentFid) {
			$formObject->setVar('parent_perm_fid', $parentFid);
			$form_handler->insert($formObject, true);
		}
		if ($parentFid > 0) {
			self::copyFormPermissions($parentFid, $formId);
			return true;
		}
		return false;
	}

	/**
	 * Declare which forms inherit their permissions from a given form, and bring them into line.
	 *
	 * Takes the complete list of forms that should inherit, rather than additions and removals, because
	 * that is what the admin interface submits and what a caller can reason about: a form that currently
	 * inherits but is absent from the list stops inheriting. An empty list therefore detaches every child,
	 * which is intended - it is how the admin interface clears the last checkbox.
	 *
	 * Propagation runs at the end rather than being left to the caller, since changing the relationships
	 * without refreshing the permissions leaves the inheriting forms silently stale, and that is precisely
	 * the step that is easy to forget.
	 *
	 * @param int $parentFid The form whose permissions are inherited
	 * @param array $childFids The complete list of form ids that should inherit from it
	 * @return array 'added', 'removed' and 'propagated_to', each a list of form ids
	 */
	static function setInheritingForms($parentFid, $childFids) {
		global $xoopsDB;
		$parentFid = intval($parentFid);
		$result = array('added' => array(), 'removed' => array(), 'propagated_to' => array());
		if (!$parentFid) {
			return $result;
		}

		$requested = array();
		foreach ((array) $childFids as $childFid) {
			$childFid = intval($childFid);
			if ($childFid AND $childFid !== $parentFid) { // a form inheriting from itself is not a relationship
				$requested[$childFid] = $childFid;
			}
		}

		$current = array();
		$sql = "SELECT id_form FROM " . $xoopsDB->prefix("formulize_id") . " WHERE parent_perm_fid = $parentFid";
		if ($currentResult = $xoopsDB->query($sql)) {
			while ($row = $xoopsDB->fetchArray($currentResult)) {
				$current[intval($row['id_form'])] = intval($row['id_form']);
			}
		}

		// a form that does not exist is skipped rather than recorded, so the returned lists describe
		// what actually changed
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		foreach (array_diff_key($requested, $current) as $childFid) {
			if ($childForm = $form_handler->get($childFid)) {
				$childForm->setVar('parent_perm_fid', $parentFid);
				$form_handler->insert($childForm, true);
				$result['added'][] = $childFid;
			}
		}
		foreach (array_diff_key($current, $requested) as $childFid) {
			if ($childForm = $form_handler->get($childFid)) {
				$childForm->setVar('parent_perm_fid', 0);
				$form_handler->insert($childForm, true);
				$result['removed'][] = $childFid;
			}
		}

		$result['propagated_to'] = self::propagatePermissionsToInheritingForms($parentFid);
		return $result;
	}

	/**
	 * Synchronize group references in a single element's settings using a group map.
	 * For each group-based setting (ele_display, ele_disabled, ele_value[3], ele_value['formlink_scope']):
	 *   - If a source group IS present, ensure all its target groups are also present
	 *   - If a source group is NOT present, ensure none of its target groups are present
	 *
	 * This is the general utility for keeping group references in sync. Used by both
	 * template group synchronization and the copy group permissions admin page.
	 *
	 * @param object $element The element object (modified in place via setVar)
	 * @param array $groupMap Maps source group IDs to arrays of target group IDs.
	 *   Example: [templateGroupId => [entryGroupId1, entryGroupId2], ...]
	 *   or: [sourceGroupId => [targetGroupId1, targetGroupId2]]
	 * @return bool True if the element was modified and needs saving
	 */
	static function synchronizeGroupReferencesInElement(&$element, $groupMap) {
		if (empty($groupMap)) {
			return false;
		}

		include_once XOOPS_ROOT_PATH . '/modules/formulize/class/elements.php';

		$ele_display = $element->getVar('ele_display');
		$ele_disabled = $element->getVar('ele_disabled');
		$ele_type = $element->getVar('ele_type');
		$ele_value = $element->getVar('ele_value');
		$modified = false;

		// Synchronize a comma-delimited group string like ",5,12,15,"
		$syncCommaDelimited = function($value) use ($groupMap) {
			if (!is_string($value) || $value === "1" || $value === "0" || $value === "") {
				return array($value, false);
			}
			$changed = false;
			foreach ($groupMap as $sourceGroupId => $targetGroupIds) {
				$sourcePresent = strstr($value, ",$sourceGroupId,") !== false;
				foreach ($targetGroupIds as $targetGroupId) {
					$targetPresent = strstr($value, ",$targetGroupId,") !== false;
					if ($sourcePresent && !$targetPresent) {
						$value .= "$targetGroupId,";
						$changed = true;
					} elseif (!$sourcePresent && $targetPresent) {
						$value = str_replace(",$targetGroupId,", ",", $value);
						$changed = true;
					}
				}
			}
			return array($value, $changed);
		};

		// Synchronize a plain comma-separated list like "5,12,15"
		// An empty list means there's no limit, so when the last group is taken out, "none" is stored instead
		$syncCommaSeparated = function($value) use ($groupMap) {
			if (!is_string($value) || $value === "") {
				return array($value, false);
			}
			$groups = explode(",", $value);
			$changed = false;
			foreach ($groupMap as $sourceGroupId => $targetGroupIds) {
				$sourcePresent = in_array($sourceGroupId, $groups);
				foreach ($targetGroupIds as $targetGroupId) {
					$targetPresent = in_array($targetGroupId, $groups);
					if ($sourcePresent && !$targetPresent) {
						$groups[] = $targetGroupId;
						$changed = true;
					} elseif (!$sourcePresent && $targetPresent) {
						$groups = array_values(array_diff($groups, array($targetGroupId)));
						$changed = true;
					}
				}
			}
			return array(($groups ? implode(",", $groups) : "none"), $changed);
		};

		// Sync ele_display
		list($newDisplay, $displayChanged) = $syncCommaDelimited($ele_display);
		if ($displayChanged) {
			$element->setVar('ele_display', $newDisplay);
			$modified = true;
		}

		// Sync ele_disabled
		list($newDisabled, $disabledChanged) = $syncCommaDelimited($ele_disabled);
		if ($disabledChanged) {
			$element->setVar('ele_disabled', $newDisabled);
			$modified = true;
		}

		// Sync ele_value[3] for select-type elements
		if (anySelectElementType($ele_type) && isset($ele_value[3])) {
			list($newFilterGroups, $filterChanged) = $syncCommaSeparated($ele_value[3]);
			if ($filterChanged) {
				$ele_value[3] = $newFilterGroups;
				$element->setVar('ele_value', $ele_value);
				$modified = true;
			}
		}

		// Sync ele_value['formlink_scope'] for checkbox elements
		if (anyCheckboxElementType($ele_type) && isset($ele_value['formlink_scope'])) {
			list($newScope, $scopeChanged) = $syncCommaSeparated($ele_value['formlink_scope']);
			if ($scopeChanged) {
				$ele_value['formlink_scope'] = $newScope;
				$element->setVar('ele_value', $ele_value);
				$modified = true;
			}
		}

		return $modified;
	}
}
