<?php

###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2004 Freeform Solutions                  ##
###############################################################################
##                    XOOPS - PHP Content Management System                  ##
##                       Copyright (c) 2000 XOOPS.org                        ##
##                          <http://www.xoops.org/>                          ##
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
##  Author of this file: Freeform Solutions 					     ##
##  Project: Formulize                                                       ##
###############################################################################

// THIS FILE CONTAINS FUNCTIONS FOR DISPLAYING A SUMMARY OF ENTRIES IN A FORM OR FRAMEWORK, AND DOING SEARCHES AND OTHER OPERATIONS ON THE DATA

// Basic order of operations:
// 1. determine if report is requested
// 2. if report is requested, get report data
// 3. if no report is requested, get scope data and header data for this form
// 4. check to see if search/sort/scope/column/etc changes sent from form
// 5. add/override existing settings with other settings -- add to hidden fields in the form if necessary (queue it up)
// 6. prepare list of available reports and view settings
// 7. draw top UI
// 8. draw notice about changes being made and ready to be applied if applicable?
// 9. draw results.


global $xoopsConfig;
// load the formulize language constants if they haven't been loaded already
	if ( file_exists(XOOPS_ROOT_PATH."/modules/formulize/language/".$xoopsConfig['language']."/main.php") ) {
		include_once XOOPS_ROOT_PATH."/modules/formulize/language/".$xoopsConfig['language']."/main.php";
	} else {
		include_once XOOPS_ROOT_PATH."/modules/formulize/language/english/main.php";
	}

include_once XOOPS_ROOT_PATH . "/modules/formulize/class/usersGroupsPerms.php";
include_once XOOPS_ROOT_PATH.'/modules/formulize/include/functions.php';
include_once XOOPS_ROOT_PATH.'/modules/formulize/class/savedViews.php';

// main function
// $screen will be a screen object if present
function displayEntries($formframe, $mainform="", $loadview="", $loadOnlyView=0, $viewallforms=0, $screen=null) {

	formulize_benchmark("start of drawing list");

	/**
	 * STAGE 1 - SETUP THINGS WE NEED, DO BASIC BOOKKEEPING
	 */

	global $xoopsDB, $xoopsUser;

	// A list that submits to itself, for a search, a sort or another page of entries, posts its page load's token. Release
	// what that page load locked before anything is drawn: elements it opened from their icons, which nothing else on
	// this page would release, and elements it showed in its columns.
	formulize_releaseRequestedEntryLocks();

	// Set some required variables
	$mid = getFormulizeModId();
	list($fid, $frid) = getFormFramework($formframe, $mainform);
	$gperm_handler =& xoops_gethandler('groupperm');
	$member_handler =& xoops_gethandler('member');
	$savedViews_handler = xoops_getmodulehandler('savedViews', 'formulize');
	$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
	$uid = $xoopsUser ? $xoopsUser->getVar('uid') : "0";
	$couldLoadAdvanceView = false; // default to not loading the 'advance view' (screen settings for cols, searches, etc) -- but turn this on when initially loading views, in case they are just partial views and we need to layer in missing features

	// For ad hoc table forms (Users/Groups management), system_admin permission was already
	// verified at the page level, so skip the normal view_form security check
	$isCompositeMode = isset($GLOBALS['formulize_compositeDataMode']);
	if((!isset($GLOBALS['formulize_systemAdminPermissionVerified']) OR !$GLOBALS['formulize_systemAdminPermissionVerified']) && !$scheck = security_check($fid, "", $uid, "", $groups, $mid, $gperm_handler)) {
		print formulize_noPermissionMessage();
		return;
	}

	// must wrap security check in only the conditions in which it is needed, so we don't interfere with saving data in a form (which independently checks the security token)
	$formulize_LOESecurityPassed = (isset($GLOBALS['formulize_securityCheckPassed']) AND $GLOBALS['formulize_securityCheckPassed']) ? true : false;
	if((
		(isset($_POST['delconfirmed']) AND $_POST['delconfirmed'])
		OR (isset($_POST['cloneconfirmed']) AND $_POST['cloneconfirmed'])
		OR (isset($_POST['delviewid_formulize']) AND $_POST['delviewid_formulize'])
		OR (isset($_POST['saveid_formulize']) AND $_POST['saveid_formulize'])
		OR (isset($_POST['caid']) AND is_numeric($_POST['caid']))
		OR (isset($_POST['changeowner_uid']) AND is_numeric($_POST['changeowner_uid'])))
		AND !$formulize_LOESecurityPassed) {
		$module_handler = xoops_gethandler('module');
		$config_handler = xoops_gethandler('config');
		$formulizeModule = $module_handler->getByDirname("formulize");
		$formulizeConfig = $config_handler->getConfigsByCat(0, $formulizeModule->getVar('mid'));
		$modulePrefUseToken = $formulizeConfig['useToken'];
		$useToken = $screen ? $screen->getVar('useToken') : $modulePrefUseToken;
		if(isset($GLOBALS['xoopsSecurity']) AND $useToken) {
			$formulize_LOESecurityPassed = $GLOBALS['xoopsSecurity']->check();
		} else { // if there is no security token system, then assume true -- necessary for old versions of XOOPS.
			$formulize_LOESecurityPassed = true;
		}
	}

	// check for all necessary permissions
	$add_own_entry = $gperm_handler->checkRight("add_own_entry", $fid, $groups, $mid);
	$delete_other_reports = $gperm_handler->checkRight("delete_other_reports", $fid, $groups, $mid);
	$update_other_reports = $gperm_handler->checkRight("update_other_reports", $fid, $groups, $mid);
	$update_own_reports = $gperm_handler->checkRight("update_own_reports", $fid, $groups, $mid);
	$view_globalscope = $gperm_handler->checkRight("view_globalscope", $fid, $groups, $mid);
	$view_groupscope = $gperm_handler->checkRight("view_groupscope", $fid, $groups, $mid);
	$update_entry_ownership = $gperm_handler->checkRight("update_entry_ownership", $fid, $groups, $mid);

	// For ad hoc table forms (Users/Groups management), force global scope since
	// system tables have no ownership model and the user already has system_admin permission
	if ($isCompositeMode AND isset($GLOBALS['formulize_systemAdminPermissionVerified']) AND $GLOBALS['formulize_systemAdminPermissionVerified']) {
		$view_globalscope = true;
	}

	$screen_handler = xoops_getmodulehandler('screen', 'formulize');

	// $settings will be filled up with various variables and passed to some other functions as an "easy" way of including all those values
	$settings = array();
	$currentURL = getCurrentURL();
	$displaytitle = getFormTitle($fid);
	$settings['title'] = $displaytitle;
	$settings['currentURL'] = $currentURL;
	// get export options
	if(isset($_POST['xport']) AND $_POST['xport']) {
		$settings['xport'] = $_POST['xport'];
		if($_POST['xport'] == "custom") {
			$settings['xport_cust'] = $_POST['xport_cust'];
		}
	}
	// clear any default search text that has been passed (because the user didn't actually search for anything)
	foreach($_POST as $k=>$v) {
		if(substr($k, 0, 7) == "search_" AND $v==_formulize_DE_SEARCH_HELP) {
			unset($_POST[$k]);
			break; // assume this is only sent once, since the help text only appears in the first column
		}
	}

	/**
	 * STAGE 2 - DELETE ENTRIES IF REQUESTED
	 */

	// check for deletion request (set by 'delete selected' button)
	if (isset($_POST['delconfirmed']) AND $_POST['delconfirmed'] AND $formulize_LOESecurityPassed) {
		foreach($_POST as $k=>$v) {
			if(substr($k, 0, 7) == "delete_" AND $v != "") {
				$delete_entry_id = intval(substr($k, 7));
				// confirm user has permission to delete this entry
				if (formulizePermHandler::user_can_delete_entry($fid, $uid, $delete_entry_id)) {
					$GLOBALS['formulize_deletionRequested'] = true;
					if($frid) {
						deleteEntry($delete_entry_id, $frid, $fid);
					} else {
						deleteEntry($delete_entry_id, "", $fid);
					}
				}
			}
		}
	}

	/**
	 * STAGE 3 - CLONE ENTRIES OR CHANGE OWNER IF REQUESTED
	 */

	// check for cloning request and if present then clone entries
	if(isset($_POST['cloneconfirmed']) AND $_POST['cloneconfirmed'] AND $formulize_LOESecurityPassed AND $add_own_entry) {
		$clone_forms = array();
		if(isset($_POST['clone_forms']) AND $_POST['clone_forms'] != '') {
			$clone_forms = array_map('intval', explode(',', $_POST['clone_forms']));
			$clone_forms = array_combine($clone_forms, $clone_forms);
		}
		foreach($_POST as $k=>$v) {
			if(substr($k, 0, 7) == "delete_" AND $v != "" AND $thisEntryId = intval(substr($k, 7))) {
				cloneEntry($thisEntryId, $frid, $fid, $_POST['cloneconfirmed'], null, "new", $clone_forms); // cloneconfirmed is the number of copies required
			}
		}
	}

	// if a change of entry owner was requested, then do so for the selected entries
	if(isset($_POST['changeowner_uid'])
		AND $update_entry_ownership
		AND $changeownerUid = intval($_POST['changeowner_uid'])
		AND $changeOwnerUserObject = $member_handler->getUser($changeownerUid)
		AND $gperm_handler->checkRight("add_own_entry", $fid, $changeOwnerUserObject->getGroups(), $mid)
		AND $formulize_LOESecurityPassed
	) {
		$entriesToChangeOwnershipOn = array();
		foreach($_POST as $k=>$v) {
			if(substr($k, 0, 7) == "delete_" AND $v != "" AND $thisEntryId = intval(substr($k, 7))) {
				$entriesToChangeOwnershipOn[] = $thisEntryId;
			}
		}
		if(!empty($entriesToChangeOwnershipOn)) {
			if(isset($_POST['changeowner_forms']) AND $_POST['changeowner_forms']) {
				$entriesChanged = array();
				$fidsToChange = array_filter(explode(",", $_POST['changeowner_forms']), 'intval');
				$dataHandlers = array();
				foreach($fidsToChange as $fidToChange) {
					$entriesChanged[$fidToChange] = array();
					$dataHandlers[$fidToChange] = new formulizeDataHandler($fidToChange);
				}
				foreach($entriesToChangeOwnershipOn as $thisEntryId) {
					$linkResults = checkForLinks($frid, array($fid), $fid, array($fid=>$entriesToChangeOwnershipOn));
					foreach(array_unique($linkResults['fids']) as $fidToChange) {
						if(!in_array($changeownerUid, array_keys(getListOfCandidateOwnersForFormEntries($fidToChange, 'update')))) { // has to be a someone the current user can make a proxy on behalf of
							continue;
						}
						if(in_array($fidToChange, $fidsToChange) AND $fidToChange != $fid AND is_array($linkResults['entries'][$fidToChange]) AND count($linkResults['entries'][$fidToChange]) > 0) {
							$entriesToChange = array_diff($linkResults['entries'][$fidToChange], $entriesChanged[$fidToChange]);
							$dataHandlers[$fidToChange]->setEntryOwnerGroups(array_fill(0, count($entriesToChange), $changeownerUid), $entriesToChange);
							$entriesChanged[$fidToChange] = array_merge($entriesChanged[$fidToChange], $entriesToChange);
						}
					}
					foreach(array_unique($linkResults['sub_fids']) as $fidToChange) {
						if(!in_array($changeownerUid, array_keys(getListOfCandidateOwnersForFormEntries($fidToChange, 'update')))) { // has to be a someone the current user can make a proxy on behalf of
							continue;
						}
						if(in_array($fidToChange, $fidsToChange) AND $fidToChange != $fid AND is_array($linkResults['sub_entries'][$fidToChange]) AND count($linkResults['sub_entries'][$fidToChange]) > 0) {
							$entriesToChange = array_diff($linkResults['sub_entries'][$fidToChange], $entriesChanged[$fidToChange]);
							$dataHandlers[$fidToChange]->setEntryOwnerGroups(array_fill(0, count($entriesToChange), $changeownerUid), $entriesToChange);
							$entriesChanged[$fidToChange] = array_merge($entriesChanged[$fidToChange], $entriesToChange);
						}
					}
				}
			}
			$dataHandler = new formulizeDataHandler($fid);
			$dataHandler->setEntryOwnerGroups(array_fill(0, count($entriesToChangeOwnershipOn), $changeownerUid), $entriesToChangeOwnershipOn);
		}
	}

	/**
	 * STAGE 4 - DELETE VIEWS IF REQUESTED, AND RESET THE VIEW IF NECESSARY/REQUESTED
	 */

	// handle deletion of view...reset currentView
	if(isset($_POST['delview']) AND $_POST['delview'] AND $formulize_LOESecurityPassed) {
		if(substr($_POST['delviewid_formulize'], 1, 4) == "old_") {
			$delviewid_formulize = intval(substr($_POST['delviewid_formulize'], 5));
		} else {
			$delviewid_formulize = intval(substr($_POST['delviewid_formulize'], 1));
		}

		if($delete_other_reports OR ($xoopsUser AND $xoopsUser->getVar('uid') == $savedViews_handler->getOwner($delviewid_formulize))) { // only works with the 2.0 saved view format, not 1.6 or earlier
			if(substr($_POST['delviewid_formulize'], 1, 4) == "old_") {
				$sql = "DELETE FROM " . $xoopsDB->prefix("formulize_reports") . " WHERE report_id='" . $delviewid_formulize . "'";
				$deleted = $xoopsDB->query($sql);
			} else {
				$deleted = $savedViews_handler->delete($delviewid_formulize);
			}
			if(!$deleted) {
				exit("Error deleting report: " . $_POST['delviewid_formulize']);
			}
			unset($_POST['currentview']);
			$_POST['resetview'] = 1;
		}
	}

	// if resetview is set, then unset POST and then set currentview to resetview
	// intended for when a user switches from a locked view back to a basic view.  In that case we want all settings to be cleared and everything to work like the basic view, rather than remembering, for instance, that the previous view had a calculation or a search of something.
	// users who view reports (views) that aren't locked can switch back to a basic view and retain settings.  This is so they can make changes to a view and then save the updates.  It is also a little confusing to switch from a predefined view to a basic one but have the predefined view's settings still hanging around.
	// recommendation to users should be to lock the controls for all published views.
	// (this routine also invoked when a view has been deleted)
	$resetview = false;
	if(isset($_POST['resetview']) AND $_POST['resetview']) {
		$resetview = $_POST['currentview'];
		foreach($_POST as $k=>$v) {
			unset($_POST[$k]);
		}
		$_POST['currentview'] = $resetview;
	}

	/**
	 * STAGE 5 - SAVE THE VIEW IF REQUESTED
	 */

	// handle saving of the view if that has been requested
	// only do this if there's a saveid_formulize and they passed the security check, and any one of these:  they can update other reports, or this is a "new" view, or this is not a new view, and it belongs to them and they have update own reports permission
	if(isset($_POST['saveid_formulize']) AND $_POST['saveid_formulize'] AND $formulize_LOESecurityPassed AND ($update_other_reports OR ((is_numeric($_POST['saveid_formulize']) AND ($update_own_reports AND $xoopsUser->getVar('uid') == $savedViews_handler->getOwner($_POST['saveid_formulize']))) OR $_POST['saveid_formulize'] == "new"))) {
		// gather all values
		//$_POST['currentview'] -- from save (they might have updated/changed the scope)
		//possible situations:
		// user replaced a report, so we need to set that report as the name of the dropdown, value is currentview
		// user made a new report, so we need to set that report as the name and the value is currentview
		// so name of the report gets sent to $loadedView, which also gets assigned to settings array
		// report is either newid or newname if newid is "new"
		// newscope goes to $_POST['currentview']
		//$_POST['oldcols'] -- from page
		//$_POST['calc_cols'] -- from page
		//$_POST['calc_calcs'] -- from page
		//$_POST['calc_blanks'] -- from page
		//$_POST['calc_grouping'] -- from page
		//$_POST['sort'] -- from page
		//$_POST['order'] -- from page
		//$_POST['hlist'] -- passed from page
		//$_POST['hcalc'] -- passed from page
		//$_POST['lockcontrols'] -- passed from save
		//and quicksearches -- passed with the page
		// pubgroups -- passed from save

		$_POST['currentview'] = $_POST['savescope'];
		$saveid_formulize = $_POST['saveid_formulize'];
		$_POST['lockcontrols'] = $_POST['savelock'];
		$savegroups = $_POST['savegroups'];

		// put name into loadview
		if($saveid_formulize != "new") {
			if(!strstr($saveid_formulize, "old_")) { // if it's not a legacy report...
				if($savedViews_handler->getOwner(substr($saveid_formulize, 1)) == $uid) {
					$loadedView = $saveid_formulize;
				} else {
					$loadedView =  "p" . substr($saveid_formulize, 1);
				}
			}
		}
		$savename = $_POST['savename'];

		// flatten quicksearches -- one value in the array for every column in the view
		$allcols = explode(",", $_POST['oldcols']);
		foreach($allcols as $thiscol) {
			$allquicksearches[] = $_POST['search_' . $thiscol];
		}
		// need to grab all hidden quick searches and then add any hidden columns to the column list...need to reverse this process when loading views
		foreach($_POST as $k=>$v) {
			if(substr($k, 0, 7) == "search_" AND $v != "") {
				if(!in_array(substr($k, 7), $allcols)						// if this column is hidden
					AND substr($v, 0, 1) == "!" AND substr($v, -1) == "!")	// if this is a persistent search
				{
					$_POST['oldcols'] .= ",hiddencolumn_".substr($k, 7);
					$allquicksearches[] = $v;
				}
			}
		}

		$qsearches = implode(formulizeSavedViewsHandler::SEARCH_DELIMITER, $allquicksearches);

		if($frid) {
			$saveformframe = $frid;
			$savemainform = $fid;
		} else {
			$saveformframe = $fid;
			$savemainform = "";
		}

		// The settings that make up a view, gathered out of what the page sent. What belongs here is knowing
		// where the page puts things - the chosen columns in oldcols, the searches on them in search_<column>
		// - and nothing about how a view is stored. Writing it is formulizeSavedViewsHandler::save(), which
		// takes the columns rather than a fixed argument list, so a column added to the table later is a
		// change to this list and to nothing else.
		$viewValues = array(
			'sv_name' => $savename,
			'sv_pubgroups' => $savegroups,
			'sv_mod_uid' => $uid,
			'sv_lockcontrols' => $_POST['savelock'],
			'sv_hidelist' => intval($_POST['hlist']),
			'sv_hidecalc' => intval($_POST['hcalc']),
			'sv_sort' => $_POST['sort'],
			'sv_order' => $_POST['order'],
			'sv_oldcols' => $_POST['oldcols'],
			'sv_currentview' => $_POST['savescope'],
			'sv_calc_cols' => $_POST['calc_cols'],
			'sv_calc_calcs' => $_POST['calc_calcs'],
			'sv_calc_blanks' => $_POST['calc_blanks'],
			'sv_calc_grouping' => $_POST['calc_grouping'],
			'sv_quicksearches' => $qsearches,
			'sv_global_search' => $_POST['global_search'],
			'sv_pubfilters' => $_POST['pubfilters'],
			'sv_entriesperpage' => (isset($_POST['formulize_entriesPerPage']) AND $_POST['formulize_entriesPerPage'] !== "") ? intval($_POST['formulize_entriesPerPage']) : "",
			'sv_use_features' => $_POST['sv_use_features'],
			'sv_searches_are_fundamental' => intval($_POST['searches_are_fundamental'])
		);

		$savingANewView = ($saveid_formulize == "new" OR strstr($saveid_formulize, "old_"));
		if($savingANewView) {
			if ($saveid_formulize == "new") {
				$owneruid = $uid;
			} else {
				// get existing uid
				$olduid = q("SELECT report_uid FROM " . $xoopsDB->prefix("formulize_reports") . " WHERE report_id = '" . substr($saveid_formulize, 5) . "'");
				$owneruid = $olduid[0]['report_uid'];
			}
			// only set when the view is created: which form and relationship it belongs to, and whose it is
			$viewValues['sv_owner_uid'] = $owneruid;
			$viewValues['sv_formframe'] = $saveformframe;
			$viewValues['sv_mainform'] = $savemainform;
		}

		// save the report
		if(!$savedViewId = $savedViews_handler->save($viewValues, $savingANewView ? 0 : substr($saveid_formulize, 1))) {
			throw new Exception("Unable to save the current view settings.");
		}
		if($savingANewView) {
			$loadedView = ($owneruid == $uid ? "s" : "p") . $savedViewId;
		}
		$settings['loadedview'] = $loadedView;

		// delete legacy report if necessary
		if(strstr($saveid_formulize, "old_")) {
			$dellegacysql = "DELETE FROM " . $xoopsDB->prefix("formulize_reports") . " WHERE report_id=\"" . intval(substr($saveid_formulize, 5)) . "\"";
			if(!$result = $xoopsDB->query($dellegacysql)) {
				throw new Exception("Unable to delete legacy report: " . substr($saveid_formulize, 5));
			}
		}
	}

	/**
	 * STAGE 6 - FIGURE OUT WHICH VIEW WE NEED TO LOAD, IF ANY. BESIDES WHAT WE DETERMINE HERE, $_POST['currentview'] COULD CONTAIN A VIEW THAT WE NEED TO LOAD LATER.
	 */

	// first, figure out if we're on a subsequent page load after the initial loading of a list
	// currentview is always set in lists, and value is perpetuated through the pageloads afterwards, back and forth to and from forms
	// If the user first landed on a form, there will be no currentview value yet, so we must then treat this as an initial loading
	$subsequentPageloadAfterInitialLoading = (isset($_POST['currentview']) AND $_POST['currentview'] != "") ? true : false;

	$currentView = "";
	if($screen) {
		$loadview = is_numeric($loadview) ? $loadview : $screen->getVar('defaultview'); // flag the screen default for loading if no specific view has been requested
		if (is_array($loadview)) {
			$loadview = getDefaultViewForActiveUser($screen->getVar('defaultview'), $groups);
		}
		if($loadview == "mine" OR $loadview == "group" OR $loadview == "all" OR ($loadview == "blank" AND (!isset($_POST['hlist']) AND !isset($_POST['hcalc'])))) { // only pay attention to the "blank" default list if we are on an initial page load, ie: no hcalc or hlist is set yet, and one of those is set on each page load hereafter
			$currentView = $loadview; // if the default is a standard view, then use that instead and don't load anything
			unset($loadview);
		}
	}

	// set currentView to group if they have groupscope permission (overridden below by value sent from form)
	// override with loadview if that is specified and still set

	if(isset($loadview) AND $loadview AND ((
		(!isset($_POST['currentview']) OR !$_POST['currentview'])
		AND (!isset($_POST['advscope']) OR $_POST['advscope'] == ""))
		OR (isset($_POST['userClickedReset']) AND $_POST['userClickedReset']))) {
		if(is_numeric($loadview)) { // new view id
			$loadview = "p" . $loadview;
		} else { // new view name -- loading view by name, within this form. If two views in this form have the same name, the first one created is returned
			$viewByName = $savedViews_handler->get($loadview, $fid, $frid);
			$loadview = "p" . ($viewByName ? $viewByName['sv_id'] : '');
		}
		$_POST['currentview'] = $loadview;
		$_POST['loadreport'] = 1;
	} elseif($view_globalscope AND !$currentView) {
		$currentView = "all";
	} elseif($view_groupscope AND !$currentView) {
		$currentView = "group";
	} elseif(!$currentView) {
		$currentView = "mine";
	}

	/**
	 * STAGE 7 - LOAD A VIEW IF REQUESTED / NECESSARY
	 */

	// no report/saved view to be loaded, and we're not on a subsequent page load that is sending back a declared currentview, or the user clicked the reset button
	// therefore, an advanceview if any could be loaded after all the other setup has been done

	if($screen AND count((array) $screen->getVar('advanceview')) > 0 AND (empty($_POST) OR !$subsequentPageloadAfterInitialLoading OR (isset($_POST['userClickedReset']) AND $_POST['userClickedReset']))) {
		$couldLoadAdvanceView = true;
	}

	// set flag to indicate whether we let the user's scope setting expand beyond their normal permission level (happens when unlocked published views are in effect)
	$currentViewCanExpand = false;

	$_loaded_sv_use_features = '';
	$features_loaded_from_saved_view = array();
	// handling change in view, and loading reports/saved views if necessary
	if(isset($_POST['loadreport']) AND $_POST['loadreport']) {

		if(is_numeric(substr($_POST['currentview'], 1))) { // saved or published view
			$loadedView = $_POST['currentview'];
			$settings['loadedview'] = $loadedView;

			list(
				$_loaded_currentview,
				$_loaded_oldcols,
				$_loaded_calc_cols,
				$_loaded_calc_calcs,
				$_loaded_calc_blanks,
				$_loaded_calc_grouping,
				$_loaded_sort,
				$_loaded_order,
				$_loaded_savedViewHList,
				$_loaded_savedViewHCalc,
				$_POST['lockcontrols'],
				$_loaded_quicksearches,
				$_loaded_global_search,
				$_POST['pubfilters'],
				$_loaded_formulize_entriesPerPage,
				$_loaded_sv_use_features,
				$_loaded_searches_are_fundamental) = loadReport(substr($_POST['currentview'], 1), $fid, $frid);

			// if no features specified, use all features -- default behaviour
			if(!$_loaded_sv_use_features) {
				$_loaded_sv_use_features = 'scope,cols,searches,sort,calcs,epp';
			}
			$features_loaded_from_saved_view = explode(',',$_loaded_sv_use_features);

			// don't layer in the advance view, unless the view we're loading is short on features. Advance views (start up settings for LOE) don't have scope or epp or calculation options currently. If or when they are added, this condition will need to be adjusted.
			if($couldLoadAdvanceView AND in_array('cols', $features_loaded_from_saved_view) AND in_array('searches', $features_loaded_from_saved_view) AND in_array('sort', $features_loaded_from_saved_view)) {
				$couldLoadAdvanceView = false;
			// else, read the advanceViewInfo, because we may need the cols to parse the searches from the loaded view, if the loaded view doesn't use cols but there is an advance view!
			} elseif($couldLoadAdvanceView) {
				list($_av_oldcols,
					$_av_sort,
					$_av_order,
					$_av_quicksearches) = loadAdvanceView($fid, $screen->getVar('advanceview'));
			}

			$quicksearches = "";
			$columnKeyForQuickSearches = "";
			foreach(explode(',', $_loaded_sv_use_features) as $thisFeature) {
				switch($thisFeature) {
					case 'scope':
						$_POST['currentview'] = $_loaded_currentview;
						break;
					case 'cols':
						$_POST['oldcols'] = $_loaded_oldcols;
						break;
					case 'searches':
						$columnKeyForQuickSearches = $_loaded_oldcols; // cols and searches arrays are parallel in the saved view data
						$quicksearches = $_loaded_quicksearches;
						$_POST['global_search'] = $_loaded_global_search;
						break;
					case 'sort':
						$_POST['sort'] = $_loaded_sort;
						$_POST['order'] = $_loaded_order;
						break;
					case 'calcs':
						$_POST['calc_cols'] = $_loaded_calc_cols;
						$_POST['calc_calcs'] = $_loaded_calc_calcs;
						$_POST['calc_blanks'] = $_loaded_calc_blanks;
						$_POST['calc_grouping'] = $_loaded_calc_grouping;
						if(!isset($_POST['formulize_preserveListCalcPage']) AND !isset($_GET['formulize_preserveListCalcPage'])) {
							$_POST['hlist'] = $_loaded_savedViewHList;
							$_POST['hcalc'] =  $_loaded_savedViewHCalc;
						}
						break;
					case 'epp':
						$_POST['formulize_entriesPerPage'] = $_loaded_formulize_entriesPerPage;
						break;
				}
			}
			// if we didn't load in a scope from the saved view, then we have to set it up now (it is only setup above if no saved view will be loaded... spaghetti! But unfortunately this 'controller' at the top of the displayEntries function is among the oldest and fiddliest parts of the code (circa 2005))
			if(!in_array('scope',$features_loaded_from_saved_view)) {
				if(isset($_POST['prev_currentview']) AND $_POST['prev_currentview']) {
					$_POST['currentview'] = $_POST['prev_currentview'];
				} else {
					if($view_globalscope) {
						$_POST['currentview'] = "all";
					} elseif($view_groupscope) {
						$_POST['currentview'] = "group";
					} else {
						$_POST['currentview'] = "mine";
					}
				}
			}

			if(isset($_POST['oldcols']) AND $_POST['oldcols']) {
				// might have been loaded, or might be passed from prev page, doesn't matter, this is what we're actually going to display
				$actualColsToDisplay = explode(",", $_POST['oldcols']);
			} elseif($couldLoadAdvanceView AND !in_array('cols', $features_loaded_from_saved_view) AND $_av_oldcols) {
				// if there are no columns, but we're going to load some in from the advanceview, then use that as the "actual cols to display" instead! Yuck.
				$actualColsToDisplay = explode(",", $_av_oldcols);
			} else {
				// go with the defaults, which is the fallback below if there are no cols otherwise
				$actualColsToDisplay = getDefaultCols($fid, $frid);
			}
			if($_loaded_searches_are_fundamental AND in_array('searches', $features_loaded_from_saved_view)) {
				$screen = enforceSearchesAsFundamentalFilters($loadedView, $screen);
			} elseif(in_array('searches', $features_loaded_from_saved_view)){
				// explode quicksearches into the search_ values
				$allqsearches = explode(formulizeSavedViewsHandler::SEARCH_DELIMITER, $quicksearches);
				$colsforsearches = explode(",", $columnKeyForQuickSearches); // cols and searches arrays are parallel in the saved view data
				killQuickSearches();
				for($i=0;$i<count((array) $allqsearches);$i++) {
					$fullColsForSearchesVal = $colsforsearches[$i];
					$noHiddenColumnColsForSearchesVal = str_replace("hiddencolumn_", "", $colsforsearches[$i]); // some columns will have had an extra flag prepended to the name if they're not supposed to be shown to the user. Yuck!
					if($allqsearches[$i] != "" AND (in_array($fullColsForSearchesVal, $actualColsToDisplay) OR in_array($noHiddenColumnColsForSearchesVal, $actualColsToDisplay))) { // if the search is on a column we're actually going to display...
						$_POST["search_".$noHiddenColumnColsForSearchesVal] = $allqsearches[$i]; // need to not use the hiddencolumn indicator
					}
				}
			}
			// remove any columns that are meant to be hidden -- do this separately from processing searches, because the columns shown and the columns with searches in the view may in fact be different! This is because the view might not load in the columns, so we would use the columns from prev page load instead.
			foreach($actualColsToDisplay as $i=>$thisActualColumn) {
				if(strstr($thisActualColumn, "hiddencolumn_")) {
					unset($actualColsToDisplay[$i]);
				}
			}
			$_POST['oldcols'] = implode(",",$actualColsToDisplay); // need to reconstruct this in case any columns were removed because of persistent searches on a hidden column
		}

		$currentView = $_POST['currentview'];

		// need to check that the user is allowed to have this scope, unless the view is unlocked
		// only works for the default levels of views, not specific group selections that a view might have...that would be more complicated and could be built in later
		if($_POST['lockcontrols']) {
			if($currentView == "all" AND !$view_globalscope) {
				$currentView = "group";
			}
			if($currentView == "group" AND !$view_groupscope AND !$view_globalscope) {
				$currentView = "mine";
			}
		}
		// must check for this and set it here, inside this section, where we know for sure that $_POST['lockcontrols'] has been set based on the database value for the saved view, and not anything else sent from the user!!!  Otherwise the user might be injecting a greater scope for themselves than they should have!
		$currentViewCanExpand = $_POST['lockcontrols'] ? false : true; // if the controls are not locked, then we can expand the view for the user so they can see things they wouldn't normally see

	} elseif(isset($_POST['advscope']) AND $_POST['advscope'] AND strstr($_POST['advscope'], ",")) { // looking for comma sort of means that we're checking that a valid advanced scope is being sent
		$currentView = $_POST['advscope'];
	} elseif(isset($_POST['currentview']) AND $_POST['currentview']) { // could have been unset by deletion of a view or something else, so we must check to make sure it exists before we override the default that was determined above
		if(is_numeric(substr($_POST['currentview'], 1))) {
			// a saved view was requested as the current view, but we don't want to load the entire thing....this means that we just want to use the view to generate the scope, we don't want to load all settings.  So we have to load the view, but discard everything but the view's currentview value
			// if we were supposed to load the whole thing, loadreport would have been set in post and the above code would have kicked in
			$loadedViewSettings = loadReport(substr($_POST['currentview'], 1), $fid, $frid);
			$currentView = $loadedViewSettings[LR_CURRENTVIEW];
		} else {
			$currentView = $_POST['currentview'];
		}
	} elseif(isset($loadview) AND $loadview) {
		$currentView = $loadview;
	}

	/**
	 * STAGE 8 - LAYER IN ANY 'ADVANCE VIEW' (DEFAULT COLS, SEARCHES, SORT OPTIONS FROM A LOE SCREEN)
	 */

	// if we did not load a full report/saved view, then load an advanceview if any is specified and the current page load is appropriate for it (see above for couldLoadAdvanceView))
	if($couldLoadAdvanceView) {

		$quicksearches = "";
		$columnKeyForQuickSearches = "";
		list($_av_oldcols,
			$_av_sort,
			$_av_order,
			$_av_quicksearches) = loadAdvanceView($fid, $screen->getVar('advanceview'));

		if(!in_array('cols', $features_loaded_from_saved_view) AND $_av_oldcols) {
			$_POST['oldcols'] = $_av_oldcols;
		}
		if(!in_array('searches', $features_loaded_from_saved_view) AND $_av_quicksearches) {
			killQuickSearches();
			$columnKeyForQuickSearches = $_av_oldcols;
			$quicksearches = $_av_quicksearches;
			// explode quicksearches into the search_ values
			$allqsearches = explode(",", $quicksearches);
			$colsforsearches = explode(",", $columnKeyForQuickSearches);
			for($i=0;$i<count((array) $allqsearches);$i++) {
				if($allqsearches[$i] != "") {
					$_POST["search_" . $colsforsearches[$i]] = $allqsearches[$i];
				}
			}
		}
		if(!in_array('sort', $features_loaded_from_saved_view) AND $_av_sort) {
			$_POST['sort'] = $_av_sort;
			$_POST['order'] = $_av_order;
		}
	}

	/**
	 * STAGE 9 - HAVING FIGURED OUT AND LOADED THE VIEW, ETC, DETERMINE THE COLUMNS WE WILL ACTUALLY PRESENT TO THE USER
	 */

  // get columns for this form/framework or use columns sent from interface
	// ele_handles for a form, handles for a framework, includes handles of all unified display forms
	if(isset($_POST['oldcols']) AND $_POST['oldcols']) {
		$showcols = explode(",", $_POST['oldcols']);
	} else { // or use the defaults
		$showcols = getDefaultCols($fid, $frid);
	}

	if(isset($_POST['newcols']) AND $_POST['newcols']) { // if new columns were requested by the user
		$showcols = explode(",", $_POST['newcols']);
	}

	$showcols = removeNotAllowedCols($fid, $frid, $showcols, $xoopsUser); // converts old format metadata fields to new ones too if necessary

	/**
	 * STAGE 10 - DETERMINE THE SCOPE WE SHOULD USE FOR THIS PAGELOAD, AND THE VIEWS AVAILABLE TO THE USER. ENFORCE FUNDAMENTAL SEARCHES FROM THE LAST LOADED VIEW IF IT HAD ANY.
	 */
	list($scope, $currentView) = buildScope($currentView, $uid, $fid, $currentViewCanExpand);
	list($settings['viewoptions'], $settings['pubstart'], $settings['endstandard'], $settings['pickgroups'], $settings['loadviewname'], $settings['curviewid'], $settings['publishedviewnames'], $settings['viewitems']) = generateViews($fid, $uid, $groups, $frid, $currentView, (isset($loadedView) ? $loadedView : null), $view_groupscope, $view_globalscope, $loadOnlyView, $screen, (isset($_POST['lastloaded']) ? $_POST['lastloaded'] : null)); // pubstart used to indicate to the delete button where the list of published views begins in the current view drop down (since you cannot delete published views)
	if(isset($_POST['loadviewname']) AND $_POST['loadviewname']) { $settings['loadviewname'] = $_POST['loadviewname']; }
	// if a view was loaded, then update the lastloaded value, otherwise preserve the previous value
	if(isset($settings['curviewid']) AND $settings['curviewid']) {
		$settings['lastloaded'] = $settings['curviewid'];
	} else {
		$settings['lastloaded'] = (isset($_POST['lastloaded']) AND $_POST['lastloaded']) ? $_POST['lastloaded'] : "";
	}
	$screen = enforceSearchesAsFundamentalFilters($settings['lastloaded'], $screen);

	/**
	 * STAGE 11 - TIDY UP SEARCHES BASED ON THE ACTUAL SEARCHES / COLUMNS WE'RE SHOWING, NOW THAT WE KNOW ALL THE DETAILS OF WHAT WE'RE SHOWING THE USER
	 */

	$pubfilters = (isset($_POST['pubfilters']) && strlen($_POST['pubfilters']) > 0) ? explode(",", $_POST['pubfilters']) : array();

	// clear quick searches for any columns not included now
	// also, convert any { } terms to literal values for users who can't update other reports, if the last loaded report doesn't belong to them (they're presumably just report consumers, so they don't need to preserve the abstract terms)
	$hiddenQuickSearches = array(); // array used to indicate quick searches that should be present even if the column is not displayed to the user
	$ownerOfLastLoadedView = false;
	$activeViewId = (isset($settings['lastloaded']) AND strlen($settings['lastloaded']) > 1) ? substr($settings['lastloaded'], 1) : null; // will have a p in front of the number, to show it's a published view (or an s, but that's unlikely to ever happen in this case)
	if($activeViewId) {
		$ownerOfLastLoadedView = $savedViews_handler->getOwner($activeViewId);
	}
	foreach($_POST as $k=>$v) {

		if(substr($k, 0, 7) == "search_" AND !in_array(substr($k, 7), $showcols) AND !in_array(substr($k, 7), $pubfilters)) {
			if(is_string($v) AND substr($v, 0, 1) == "!" AND substr($v, -1) == "!") {// don't strip searches that have ! at front and back
				$hiddenQuickSearches[] = substr($k, 7);
				continue; // since the { } replacement is meant for the ease of use of non-admin users, and hiddenQuickSearches never show up to users on screen, we can skip the potentially expensive operations below in this loop
			} else {
				unset($_POST[$k]);
			}
		}

		// check for starting and ending ! ! and put them back at the end if necessary
		$needPreserveHiddenMarkers = false;
		if(is_string($v) AND substr($v, 0, 1) == "!" AND substr($v, -1) == "!") {
			$needPreserveHiddenMarkers = true;
			$v = substr($v, 1, -1);
		}

		$operatorToPutBack = extractOperatorFromString($v);

		// if this is not a report/view that was created by the user, and they don't have update permission, then convert any { } terms to literals
		// remove any { } terms that don't have a passed in value (so they appear as "" to users)
		// only deal with terms that start and end with { } and not ones where the { } terms is not the entire term

		$valueToCheck = str_replace($operatorToPutBack, '', $v);

		if(is_string($v) AND substr($valueToCheck, 0, 1) == "{" AND substr($valueToCheck, -1) == "}"
			AND substr($k, 0, 7) == "search_" AND (in_array(substr($k, 7), $showcols) OR in_array(substr($k, 7), $pubfilters)))
		{
			$requestKeyToUse = substr($valueToCheck,1,-1);
			if(!strstr($requestKeyToUse,"}") AND !strstr($requestKeyToUse, "{")) { // double check that there's no other { } in the term!
				if(!$update_other_reports AND ($uid != $ownerOfLastLoadedView OR $ownerOfLastLoadedView === false)) {
					$filterValue = convertVariableSearchToLiteral($v, $requestKeyToUse); // returns updated value, or false to kill value, or true to do nothing
					if(!is_bool($filterValue)) {
						$_POST[$k] = $operatorToPutBack.$filterValue;
						if($needPreserveHiddenMarkers) {
						   $_POST[$k] = '!'.$_POST[$k].'!';
						}
					} elseif($filterValue === false) {
						unset($_POST[$k]); // clear terms where no match was found, because this term is not active on the current page, so don't confuse users by showing it
					}
				}
			}
		}
	}

	/**
	 * STAGE 12 - CATALOGUE SETTINGS, FIGURE OUT IF THE CONTROLS ARE LOCKED (OLD FEATURE)
	 */

	$settings['pubfilters'] = $pubfilters;
	$settings['currentview'] = $currentView;

	// no need for both these values now, since framework handles are deprecated
	$settings['columns'] = $showcols;
	$settings['columnhandles'] = $showcols;

	$settings['hlist'] = isset($_POST['hlist']) ? $_POST['hlist'] : 0;
	$settings['hcalc'] = isset($_POST['hcalc']) ? $_POST['hcalc'] : 1;

	// determine if the controls should really be locked...
	if(isset($_POST['lockcontrols']) AND $_POST['lockcontrols']) { // if a view locks the controls
		// only lock the controls when the user is not a member of the currentview groups AND has no globalscope
		// OR if they are a member of the currentview groups AND has no groupscope or no globalscope
		switch($currentView) {
			case "mine":
				$settings['lockcontrols'] = "";
				break;
			case "all":
				if($view_globalscope) {
					$settings['lockcontrols'] = "";
				} else {
					$settings['lockcontrols'] = "1";
				}
				break;
			case "group":
				if($view_groupscope OR $view_globalscope) {
					$settings['lockcontrols'] = "";
				} else {
					$settings['lockcontrols'] = "1";
				}
				break;
			default:
				$viewgroups = explode(",", trim($currentView, ","));
				// get the groups that the current user has specified scope for, and if none, then look at view form
				$formulize_permHandler = new formulizePermHandler($fid);
				$groupsWithAccess = $formulize_permHandler->getGroupScopeGroupIds($groups);
				if($groupsWithAccess === false) {
					$groupsWithAccess = $gperm_handler->getGroupIds("view_form", $fid, $mid);
					$groupsWithAccess = array_intersect($groups, $groupsWithAccess); // limit to just the user's own groups that have this permission, since what we're checking of below is whether the user's groups with view form meet the condition or not
				}
				$diff = array_diff($viewgroups, $groupsWithAccess);
				if(!isset($diff[0]) AND $view_groupscope) { // if the scopegroups are completely included in the user's groups that have access to the form, and they have groupscope (ie: they would be allowed to see all these entries anyway)
					$settings['lockcontrols'] = "";
				} elseif($view_globalscope) { // if they have global scope
					$settings['lockcontrols'] = "";
				} else { // no globalscope and even if they're a member of the scope for this view, they don't have groupscope
					$settings['lockcontrols'] = "1";
				}
		}
	} else {
		$settings['lockcontrols'] = "";
	}

	$settings['oldcols'] = implode(",", $showcols);

	$settings['sort'] = isset($_POST['sort']) ? $_POST['sort'] : null;
	$settings['order'] = isset($_POST['order']) ? $_POST['order'] : null;

	// save scroll position so it can be restored when returning from an entry view
	$settings['formulize_scrollx'] = isset($_POST['formulize_scrollx']) ? intval($_POST['formulize_scrollx']) : null;
	$settings['formulize_scrolly'] = isset($_POST['formulize_scrolly']) ? intval($_POST['formulize_scrolly']) : null;

	//get all submitted search text
	$searches = array();
	foreach($_POST as $k=>$v) {
		if(substr($k, 0, 7) == "search_" AND $v != "") {
			$thiscol = substr($k, 7);
			$searches[$thiscol] = $v;
			$temp_key = "search_" . $thiscol;
			$settings[$temp_key] = $v;
		}
	}

	// get the submitted global search text
	$settings['global_search'] = (isset($_POST['global_search']) ? $_POST['global_search'] : null);

	// get all requested calculations...assign to settings array.
	$settings['calc_cols'] = (isset($_POST['calc_cols']) ? $_POST['calc_cols'] : null);
	$settings['calc_calcs'] = (isset($_POST['calc_calcs']) ? $_POST['calc_calcs'] : null);
	$settings['calc_blanks'] = (isset($_POST['calc_blanks']) ? $_POST['calc_blanks'] : null);
	$settings['calc_grouping'] = (isset($_POST['calc_grouping']) ? $_POST['calc_grouping'] : null);

	// grab all the locked columns so we can persist them
	$settings['lockedColumns'] = array();
	if(isset($_POST['formulize_lockedColumns'])) {
		if(strstr($_POST['formulize_lockedColumns'], ",")) {
			$settings['lockedColumns'] = array_unique(explode(",",trim($_POST['formulize_lockedColumns'],",")));
		} elseif(strlen($_POST['formulize_lockedColumns'])>0) {
			$settings['lockedColumns'] = array(intval($_POST['formulize_lockedColumns']));
		}
	}

	// set the requested procedure, if any
	$settings['advcalc_acid'] = isset($_POST['advcalc_acid']) ? strip_tags(htmlspecialchars($_POST['advcalc_acid'])) : null;
	formulize_addProcedureChoicesToPost($settings['advcalc_acid']);

	// gather id of the cached data, if any. Used by the procedure system (advanced calculations).
	$settings['formulize_cacheddata'] = isset($_POST['formulize_cacheddata']) ? strip_tags($_POST['formulize_cacheddata']) : null;

	/**
	 * STAGE 13 - PROCESS CUSTOM BUTTON CLICKS
	 */

	// must do this before gathering the data, because it might alter the data!
	$messageText = "";
	if(isset($_POST['caid']) AND $screen AND $formulize_LOESecurityPassed) {
		$customButtonDetails = $screen->getVar('customactions');
		if(is_numeric($_POST['caid']) AND isset($customButtonDetails[$_POST['caid']])) {
			list($caCode, $caElements, $caActions, $caValues, $caMessageText, $caApplyTo, $caPHP, $caInline) = processCustomButton($_POST['caid'], $customButtonDetails[$_POST['caid']], $screen->getVar('sid')); // just processing to get the info so we can process the click.  Actual output of this button happens lower down
			$messageText = processClickedCustomButton($caElements, $caValues, $caActions, $caMessageText, $caApplyTo, $caPHP, $caInline, $screen);
		}
	}

	/**
	 * STAGE 14 - JUMP TO DISPLAYING AN ENTRY IF REQUIRED, EITHER ONE THE USER CLICKED ON IN THE LIST, OR ONE THEY'RE GOING BACK TO IF THEY'RE ALREADY A FEW LEVELS DEEP IN SOME FORM SCREENS. PROBABLY HAVE TO DO THIS LATE IN THE PROCESS BECAUSE WE PASS THE DEDUCED SETTINGS TO THE FORM, SO IT CAN PROPGATE THEM BACK TO THE LIST.
	 */

	// if there's parent info from the go_parent form submission, use that
	// otherwise, if there's a bunch of go_back info, and no entry, then we should not show list, we need to display something else entirely -- comes from the calreturnform only? (used by multipage forms, but could/should they use the parent stuff instead? Nasty legacy controller issue that shall wait till that is all disentangled)
	// otherwise, use the declared originalVentry if any, that will be the initial entry that we're showing
	// otherwise, try the URL ve= parameter if any
	// (the URL le= parameter is different: it keeps the list, and shows only that entry in it. See STAGE 15)
  if(isset($_POST['parent_entry']) AND isset($_POST['parent_form']) AND isset($_POST['parent_page']) AND isset($_POST['parent_subformElementId'])) {
		$parentEntries = strstr($_POST['parent_entry'], ',') ? explode(',',$_POST['parent_entry']) : array($_POST['parent_entry']);
    $lastKey = count($parentEntries)-1;
		$_POST['ventry'] = $parentEntries[$lastKey];
		$settings['ventry'] = $_POST['ventry'];
	} elseif(isset($_POST['go_back_form']) AND $_POST['go_back_form'] AND isset($_POST['go_back_entry']) AND $_POST['go_back_entry'] AND (!isset($_POST['ventry']) OR !$_POST['ventry'])) {
		$_POST['ventry'] = setupParentFormValuesInPostAndReturnEntryId();
		$settings['ventry'] = $_POST['ventry'];
	} elseif(isset($_POST['formulize_originalVentry']) AND is_numeric($_POST['formulize_originalVentry'])) {
		$settings['ventry'] = $_POST['formulize_originalVentry'];
	} else {
		// if the user has requested a ve in the URL, set it now as if they clicked on a link to go into an entry
		if((!isset($_POST['ventry']) OR !$_POST['ventry']) AND isset($_GET['ve'])) {
			if(is_numeric($_GET['ve']) AND $_GET['ve'] > 0) {
				$_POST['ventry'] = $_GET['ve'];
			} elseif(in_array($_GET['ve'], array('addnew', 'single', 'proxy'))) {
				$_POST['ventry'] = $_GET['ve'];
			}
		}
		$settings['ventry'] = isset($_POST['ventry']) ? $_POST['ventry'] : null;
	}

	// figure out which screen to show, and abort drawing a list of entries
	if(isset($_POST['ventry']) AND $_POST['ventry']) {

		include_once XOOPS_ROOT_PATH . '/modules/formulize/include/formdisplay.php';

		if($_POST['ventry'] == "addnew" OR $_POST['ventry'] == "single") {
			$this_ent = "";
		} elseif($_POST['ventry'] == "proxy") {
			$this_ent = "proxy";
		} else {
			$this_ent = $settings['ventry'];
		}

		if($screen OR $_POST['overridescreen']) {
			if($screen AND is_string($screen->getVar("viewentryscreen")) AND strstr($screen->getVar("viewentryscreen"), "p")) { // if there's a p in the specified viewentryscreen, then it's a pageworks page -- added April 16 2009 by jwe
				$page = intval(substr($screen->getVar("viewentryscreen"), 1));
				include XOOPS_ROOT_PATH . "/modules/pageworks/index.php";
				return;
			} elseif($screenToLoad = determineViewEntryScreen($screen, $fid)) {
				$viewEntryScreenObject = $screen_handler->get($screenToLoad);
				if($viewEntryScreenObject->getVar('type')=="listOfEntries") {
					exit("You're sending the user to a list of entries screen instead of some kind of form screen, when they're editing an entry.  Check what screen is defined as the screen to use for editing an entry, or what screen id you're using in the viewEntryLink or viewEntryButton functions in the template.");
				}
				$viewEntryScreen_handler = xoops_getmodulehandler($viewEntryScreenObject->getVar('type').'Screen', 'formulize');
				$displayScreen = $viewEntryScreen_handler->get($viewEntryScreenObject->getVar('sid'));
				// RELOAD BLANK DOESN'T MEAN ANYTHING YET FOR MULTIPAGE SCREENS?
				if($_POST['ventry'] != "single") {
						$displayScreen->setVar('reloadblank', 1); // if the user clicked the add multiple button, then specifically override that screen setting so they can make multiple entries
				} else {
						$displayScreen->setVar('reloadblank', 0); // otherwise, if they did click the single button, make sure the form reloads with their entry
				}
				// NEED TO PROPAGATE ANY ANON PASSCODE FOR THE CURRENT SCREEN, INTO THE SESSION BUT ASSIGNED TO THE NEW SCREEN, SO IT WILL BE SAVED PROPERLY WHEN THE FORM IS SUBMITTED THROUGH THAT SCREEN, IF APPLICABLE
				// THIS IS SAFE TO DO, BECAUSE IF THE PASSCODE IS NOT VALID FOR THE OTHER SCREEN, IT WILL FAIL VALIDATION WHEN THE USER GOES TO THAT SCREEN DIRECTLY. WE'RE NOT GIVING THEM A FREE PASS TO SOMETHING THEY SHOULDN'T OTHERWISE SEE.
				if(isset($_SESSION['formulize_passCode_'.$screen->getVar('sid')])) {
					$_SESSION['formulize_passCode_'.$displayScreen->getVar('sid')] = $_SESSION['formulize_passCode_'.$screen->getVar('sid')];
				}
				if(!$_POST['overridescreen']) {
					// display screen may be for another form in the active relationship, in which case show the entry in the set that's for the form this screen is based on
					$this_ent = determineViewEntryScreenEntryId($frid, $fid, $this_ent, $displayScreen);
				}
				// the screen is showing an entry of this list, so it can be reached at the list's alternate URL (see formulize_alternateURLListScreenFor)
				$GLOBALS['formulize_alternateURLListScreen'] = $screen;
				$viewEntryScreen_handler->render($displayScreen, $this_ent, $settings);
				global $renderedFormulizeScreen; // picked up at the end of initialize.php so we set the right info in the template when the whole page is rendered
				$renderedFormulizeScreen = $displayScreen;
				return;
			}
		}
		// if we're still here, then load up a plain non-screen version of the form
		if($_POST['ventry'] != "single") {
			if($frid) {
				displayForm($frid, $this_ent, $fid, $currentURL, "", $settings, "", "", "", "", $viewallforms); // "" is the done text
				return;
			} else {
				displayForm($fid, $this_ent, "", $currentURL, "", $settings, "", "", "", "", $viewallforms); // "" is the done text
				return;
			}
		} else { // if a single entry was requested for a form that can have multiple entries, then specifically override the multiple entry UI (which causes a blank form to appear on save)
			if($frid) {
				displayForm($frid, $this_ent, $fid, $currentURL, "", $settings, "", "", "1", "", $viewallforms); // "" is the done text
				return;
			} else {
				displayForm($fid, $this_ent, "", $currentURL, "", $settings, "", "", "1", "", $viewallforms); // "" is the done text
				return;
			}
		}
	}

	/**
	 * STAGE 15 - GATHER THE STUFF WE'RE GOING TO SHOW, EITHER A DATASET OR CALCULATIONS, SINCE THE USER HASN'T JUMPED INTO A FORM - NOTE: formulize_gatherDataSet returns some HTML for including lower down
	 */

	// user is still here, so go get the data and start building the page...
	include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";
	//formulize_benchmark("before gathering dataset");

	$sort = isset($_POST['sort']) ? strip_tags($_POST['sort']) : null;
	$order = isset($_POST['order']) ? strip_tags($_POST['order']) : null;

	// ?le=N in the URL shows only entry N of the main form, as if the list had been searched on its entry id
	// only for the list screen the URL is for, so lists drawn inside it, or inside a form opened from it, are left alone
	$listEntryId = 0;
	if($screen AND isset($_GET['le']) AND isset($_GET['sid']) AND intval($_GET['sid']) == $screen->getVar('sid') AND intval($_GET['le']) > 0) {
		$listEntryId = intval($_GET['le']);
	}

 	list($data, $regeneratePageNumbers, $filterToCompare, $flatScope) = formulize_gatherDataSet($settings, $searches, $sort, $order, $frid, $fid, $scope, $screen, $currentURL, (isset($_POST['forcequery']) ? intval($_POST['forcequery']) : 0), $listEntryId);

	// what the list is showing, so its filters can offer only the values its entries have, see formulize_listEntriesSQLForColumn()
	// put back at the end, so a list drawn inside this one doesn't leave its own behind. The users and groups lists are left out,
	// because their data is gathered another way
	$previousListContextForFilters = isset($GLOBALS['formulize_listContextForFilters']) ? $GLOBALS['formulize_listContextForFilters'] : null;
	$GLOBALS['formulize_listContextForFilters'] = isset($GLOBALS['formulize_compositeDataMode']) ? null : array(
		'settings' => $settings,
		'searches' => $searches,
		'frid' => $frid,
		'fid' => $fid,
		'scope' => $scope,
		'screen' => $screen,
		'listEntryId' => $listEntryId,
	);

	// determine which form IDs are in the dataset, for use by clone UI and other features
	// have to look at every entry, since a form only appears in entries that have something connected to them in that form
	$GLOBALS['formulize_LOErendering_fidsInUse'] = array();
	if(isset($data) AND is_array($data)) {
		$fidsInUse = array();
		foreach($data as $thisEntry) {
			$fidsInUse += getEntryIds($thisEntry, fidAsKeys: true);
		}
		$GLOBALS['formulize_LOErendering_fidsInUse'] = array_keys($fidsInUse);
	}

	//formulize_benchmark("after gathering dataset/before generating calcs");

	// perform calculations on the data if any requested...
	$cResults = null;
	if($settings['calc_cols'] AND !$settings['hcalc']) {
		//formulize_benchmark("before performing calcs");
		$ccols = explode("/", $settings['calc_cols']);
		$ccalcs = explode("/", $settings['calc_calcs']);
		$cblanks = explode("/", $settings['calc_blanks']);
		$cgrouping = explode("/", $settings['calc_grouping']);
		$cResults = performCalcs($ccols, $ccalcs, $cblanks, $cgrouping, $frid, $fid);
	}
	//formulize_benchmark("after performing calcs");

	/**
	 * STAGE 16 - DRAW THE PAGE, PREPARE ALL THE INTERACTIVE COMPONENTS, MOSTLY IN THE drawInterface FUNCTION (which renders the top template), AND THEN RENDER THE REST OF THE PAGE INCLUDING EACH ENTRY IN THE DATASET IF WE'RE SHOWING DATA.
	 */

	//formulize_benchmark("after generating calcs/before creating pagenav");
	list($formulize_LOEPageNav, $formulize_LOEEntryCount, $entriesPerPageSelector) = formulize_LOEbuildPageNav($screen, $regeneratePageNumbers);
	//formulize_benchmark("after nav/before interface");

	// buffer everything, and only start outputting content after all operations are done
	ob_start();

	// drawInterface... renders the top template, sets up searches, many template variables including all the action buttons...
	$formulize_buttonCodeArray = drawInterface($settings, $fid, $frid, $groups, $mid, $gperm_handler, (isset($loadview) ? $loadview : null), $loadOnlyView, $screen, $searches, $formulize_LOEPageNav, $formulize_LOEEntryCount, $messageText, $hiddenQuickSearches, $entriesPerPageSelector, $regeneratePageNumbers);

	// drawEntries ... renders the openlist, list and closelist templates
	formulize_benchmark("before entries");
	drawEntries($fid, $showcols, $frid, $currentURL, $uid, $settings, $member_handler, $screen, $data, $regeneratePageNumbers, $cResults, $formulize_buttonCodeArray);
	formulize_benchmark("after entries");

	// render the bottomtemplate
	$visibleSearches = 0;
	foreach($searches as $thisSearch) {
			if(substr($thisSearch,0,1) != "!" OR substr($thisSearch, -1) != "!") {
					$visibleSearches = 1;
					break;
			}
	}
	$formulize_buttonCodeArray['toggleSearchesOnFirst'] = $visibleSearches;
	formulize_screenLOETemplate($screen, "bottom", $formulize_buttonCodeArray, $settings);
	$GLOBALS['formulize_listContextForFilters'] = $previousListContextForFilters;

	// catch buffer contents, now that we've actually prepared the entire page
	$listOfEntriesBufferContents = ob_get_clean();

	// start outputting content to the stream...
	$drawResetForm = true;
	$useWorking = true;
	if($screen) {
		$drawResetForm = $screen->getVar('usereset') == "" ? false : true;
		$useWorking = !$screen->getVar('useworkingmsg') ? false : true;
	}

	if($drawResetForm) {
		$currentviewResetForm = $settings['currentview'];
		print "<form name=resetviewform id=resetviewform action=$currentURL method=post onsubmit=\"javascript:showLoading();\">\n";
		if($screen) { $currentviewResetForm = getDefaultViewForActiveUser($screen->getVar('defaultview')); } // override the default set by $settings...must do this here and not above, since this should only apply to the resetview form
		print "<input type=hidden name=currentview value='$currentviewResetForm'>\n";
		print "<input type=hidden name=userClickedReset value=1>\n";
		print "</form>\n";
	}

	if($useWorking) {
		// working message
		global $xoopsConfig;
		print "<div id=workingmessage style=\"display: none;\">\n";
		if ( file_exists(XOOPS_ROOT_PATH."/modules/formulize/images/working-".$xoopsConfig['language'].".gif") ) {
			print "<img src=\"" . XOOPS_URL . "/modules/formulize/images/working-" . $xoopsConfig['language'] . ".gif\">\n";
		} else {
			print "<img src=\"" . XOOPS_URL . "/modules/formulize/images/working-english.gif\">\n";
		}
		print "</div>\n";
	}

	print "<div id=listofentries>\n";

	print "<form name=controls id=controls autocomplete='off' action=$currentURL method=post onsubmit=\"javascript:showLoading();\">\n";
	if(isset($GLOBALS['xoopsSecurity'])) {
		print $GLOBALS['xoopsSecurity']->getTokenHTML();
	}

	$formulize_cachedDataId = null;
	$formulize_LOEPageStart = (isset($_POST['formulize_LOEPageStart']) AND !$regeneratePageNumbers) ? intval($_POST['formulize_LOEPageStart']) : 0;
  print "\n<input type=hidden name=formulize_LOEPageStart id=formulize_LOEPageStart value=\"$formulize_LOEPageStart\">\n"; // will receive via javascript the page number that was clicked, or will cause the current page to reload if anything else happens
	print "<input type=hidden name=formulize_cacheddata id=formulize_cacheddata value=\"$formulize_cachedDataId\">\n"; // set the cached data id that we might want to read on next page load
	print "<input type=hidden name=formulize_previous_filter id=formulize_previous_filter value=\"" . htmlSpecialChars($filterToCompare) . "\">\n"; // save the filter to check for a change on next page load
	print "<input type=hidden name=formulize_previous_scope id=formulize_previous_scope value=\"" . htmlSpecialChars($flatScope) . "\">\n"; // save the scope to check for a change on next page load
	print "<input type=hidden name=formulize_previous_sort id=formulize_previous_sort value=\"$sort\">\n";
	print "<input type=hidden name=formulize_previous_order id=formulize_previous_order value=\"$order\">\n";

	print $listOfEntriesBufferContents;

	if(isset($formulize_buttonCodeArray['submitButton'])) { // if a custom top template was in effect, this will have been sent back, so now we display it at the very bottom of the form so it doesn't take up a visible amount of space above (the submitButton is invisible, but does take up space)
		print "<p class=\"formulize_customTemplateSubmitButton\">" . $formulize_buttonCodeArray['submitButton'] . "</p>";
	}

	// check for any searches that were not used, and output them in a hidden div, so their values are not lost
	// this was an old way of enforcing fundamental filters which are better done on the admin side as part of screen settings
	// or done as part of scope permissions for the user's group(s).
	// Have to do this by text analysis and not looking for variable name, because variable names might not be present if dynamically generated
	// NOTE: if one is playing games in the template and doing string manipulation of the quick searches, then they will be broken because this code will not pick up their presence
	// RECOMMENDATION: users should put original search code into an html comment
	// we could extract the name attribute and do a regular expression match with the opening input tag and the name, or something like that (or select tag, etc) but way way more complex

	print "<div id='hidden_quick_searches' style='display: none;'>\n";

	$searchTypeKeys = array_column(formulize_quickSearchTypeNames(), 'key'); // 'search' first, so a plain box is what gets preserved when nothing more specific was built
	foreach($formulize_buttonCodeArray['quickSearches'] as $handle=>$qsCode) {
		if(!isset($searches[$handle]) OR (!$searches[$handle] AND !is_numeric($searches[$handle]))) {
			continue; // nothing was searched for in this column, so there is nothing to preserve
		}
		$alreadyOnThePage = false;
		foreach($searchTypeKeys as $searchTypeKey) {
			if(isset($qsCode[$searchTypeKey]) AND strstr($listOfEntriesBufferContents, $qsCode[$searchTypeKey])) {
				$alreadyOnThePage = true;
				break;
			}
		}
		if($alreadyOnThePage) {
			continue;
		}
		foreach($searchTypeKeys as $searchTypeKey) {
			if(isset($qsCode[$searchTypeKey])) {
				print $qsCode[$searchTypeKey]."\n";
				break;
			}
		}
	}
	print "</div>\n";

	print "</form>\n"; // end of the form started in gatherdataset

	print "</div>\n"; // end of the listofentries div, started in gatherdataset

	setTitleOfPageInTemplate(renderedFormulizeScreen: (is_object($screen) ? $screen : null));

}

/**
 * Kill the quicksearches. Sometimes we're resetting things. Unless there's a flag at formulize_preserveQuickSearches in POST.
 */
function killQuickSearches() {
	if(!isset($_POST['formulize_preserveQuickSearches']) AND !isset($_GET['formulize_preserveQuickSearches'])) {
		foreach($_POST as $k=>$v) {
			if(substr($k, 0, 7) == "search_" AND $v != "") {
				unset($_POST[$k]);
			}
		}
	}
}

/**
 * Get the searches in a saved view and apply them to the screen object as fundamental filters
 *
 * @param string $savedViewIndentifier The identifier of the view. Will be a string starting with 's' and then numbers representing the saved view id number
 * @param object $screen The screen the searches are being applied to
 * @return object The screen with the searches added to it as fundamental filters
 */
function enforceSearchesAsFundamentalFilters($savedViewIndentifier, $screen) {
	static $savedViewsEnforcedAlready = array();
	if($screen AND !isset($savedViewsEnforcedAlready[$savedViewIndentifier])) {
		$savedViewsEnforcedAlready[$savedViewIndentifier] = true;
		$savedViewId = $savedViewIndentifier ? substr($savedViewIndentifier, 1) : null;
		if(is_numeric($savedViewId)) {
			$savedViewSettings = loadReport($savedViewId, $screen->getVar('fid'), $screen->getVar('frid'));
			$features_loaded_from_saved_view = explode(',',$savedViewSettings[LR_USE_FEATURES]);
			if(in_array('searches', $features_loaded_from_saved_view) AND $savedViewSettings[LR_SEARCHES_ARE_FUNDAMENTAL]) {
				$mockFundamentalFilters = array();
				$searches = explode(formulizeSavedViewsHandler::SEARCH_DELIMITER, $savedViewSettings[LR_SEARCHES]);
				$cols = explode(",", $savedViewSettings[LR_COLS]);
				foreach($cols as $i=>$col) {
					$col = str_replace("hiddencolumn_", "", $col); // use all columns, whether hidden or not
					// check for starting and ending ! ! and put them back at the end if necessary
					$searchArray = standardizeUserTypedSearchTerms($searches[$i], $col);
					foreach($searchArray as $searchTerm) {
						if(is_string($searchTerm)) {
							if(substr($searchTerm, 0, 1) == "!" AND substr($searchTerm, -1) == "!") {
								$searchTerm = substr($searchTerm, 1, -1);
							}
							// Route through the same prefix parser a live search box uses, rather than the old bare substr(term,0,2)=="OR"
							// check, so a saved search that happens to read as an OR (an all-capitals value like "ORANGE" or "ORDERS")
							// is read the same way here as it now is everywhere else: as a literal search, not an OR for its tail end.
							//
							// CHANGE FROM USER INTENT, DOCUMENTED DELIBERATELY: fundamental_filters (the structure this function feeds)
							// only has one 'oom' bucket - unlike a live search, there is no way for this structure to keep several
							// distinct ORSET groups apart, or to represent EMPTYSET's "must match no connected entry" semantics at all
							// as a plain oom/all row. ORSET1:a and ORSET2:b, meant as two separate OR sets combined with AND ("(a) AND
							// (b)", each an OR of its own group's terms), collapse into a single combined OR: "(a OR b)". That changes
							// what the search means, it is not just a compatibility shim. Representing multiple named OR sets (or
							// EMPTYSET) correctly here would need fundamental_filters itself extended to carry that information - a
							// larger structural change to the conditions filter system, out of scope for this fix.
							// EMPTYSET is unaffected by that limitation here: its own prefix is deliberately left in $searchTerm
							// untouched below (group !== 'or'/'orset'), because formulize_extractEmptySetConditions() downstream
							// re-parses the raw term for exactly this prefix and already resolves it correctly on its own.
							$oomAll = 'all';
							$groupPrefix = formulize_extractSearchGroupPrefix($searchTerm);
							if ($groupPrefix['group'] === 'or' OR $groupPrefix['group'] === 'orset') {
								$oomAll = 'oom';
								$searchTerm = $groupPrefix['term'];
							}
							$operator = extractOperatorFromString($searchTerm);
							$searchTerm = substr($searchTerm, strlen($operator));
							if(!$operator) {
								$operator = "LIKE";
							} elseif($operator == "!") {
								$operator = "NOT LIKE";
							} elseif($operator == "!=") {
								$operator = "NOT";
							}
							$mockFundamentalFilters[0][] = $col;
							$mockFundamentalFilters[1][] = $operator;
							$mockFundamentalFilters[2][] = $searchTerm;
							$mockFundamentalFilters[3][] = $oomAll;
						}
					}
				}
				$fundamentalFilters = $screen->getVar('fundamental_filters');
				if(is_array($fundamentalFilters) AND isset($fundamentalFilters[0]) AND is_array($fundamentalFilters[0]) AND count($fundamentalFilters[0]) > 0) {
					$mockFundamentalFilters[0] = array_merge($fundamentalFilters[0], $mockFundamentalFilters[0]);
					$mockFundamentalFilters[1] = array_merge($fundamentalFilters[1], $mockFundamentalFilters[1]);
					$mockFundamentalFilters[2] = array_merge($fundamentalFilters[2], $mockFundamentalFilters[2]);
					$mockFundamentalFilters[3] = array_merge($fundamentalFilters[3], $mockFundamentalFilters[3]);
				}
				$screen->setVar('fundamental_filters', serialize($mockFundamentalFilters));
			}
		}
	}
	return $screen;
}

// return the available current view settings based on the user's permissions
function generateViews($fid, $uid, $groups, $frid, $currentView, $loadedView, $view_groupscope, $view_globalscope, $loadOnlyView, $screen, $lastLoaded) {
	global $xoopsDB;

	$limitViews = false;
	$screenLimitViews = array();
	$forceLastLoaded = false;
	if($screen) {
		$screenLimitViews = $screen->getVar('limitviews');
		if(!in_array("allviews", $screenLimitViews)) {
			$limitViews = true;

			// IF LIMIT VIEWS IS IN EFFECT, THEN CHECK FOR BASIC VIEWS BEING ENABLED, AND IF THEY ARE NOT, THEN WE NEED TO SET THE CURRENT VIEW LIST TO THE LASTLOADED
			// Excuses....This is a future todo item.  Very complex UI issues, in that user could change options, then switch to other view, then switch back and their options are missing now
			// Right now, without basic views enabled, the first view in the list comes up if an option is changed (since the basic scope cannot be reflected in the available views), so that's just confusing
			// Could have 'custom' option show up at top of list instead, just to indicate to the user that things are not the options originally loaded from that view

			if((!in_array("mine", $screenLimitViews) AND !in_array("group", $screenLimitViews) AND !in_array("all", $screenLimitViews)) AND !$_POST['loadreport'] ) { // if the basic views are not present, and the user hasn't specifically changed the current view list
				$forceLastLoaded = true;
			} else {
				$forceLastLoaded = false;
			}

		}
	}

	$options =  "";
	$viewItems = array();
	$vcounter=0;
	$pickgroups = null;

	if (!$limitViews) {
		$options .= "<option value=\"\">" . _formulize_DE_STANDARD_VIEWS . "</option>\n";
		$viewItems[] = array('type' => 'group', 'label' => _formulize_DE_STANDARD_VIEWS);
	}

	if($loadOnlyView AND $loadedView AND !$limitViews) {
		$vcounter++;
		$options .= "<option value=\"\">&nbsp;&nbsp;" . _formulize_DE_NO_STANDARD_VIEWS . "</option>\n";
		$viewItems[] = array('type' => 'disabled', 'label' => _formulize_DE_NO_STANDARD_VIEWS);
	}


	if($currentView == "mine" AND !$loadOnlyView AND (!$limitViews OR in_array("mine", $screenLimitViews))) {
		$options .= "<option value=mine selected>&nbsp;&nbsp;" . _formulize_DE_MINE . "</option>\n";
		$vcounter++;
		$viewItems[] = array('type' => 'item', 'value' => 'mine', 'label' => _formulize_DE_MINE, 'selected' => true, 'standard' => true);
	} elseif(!$loadOnlyView AND (!$limitViews OR in_array("mine", $screenLimitViews))) {
		$vcounter++;
		$options .= "<option value=mine>&nbsp;&nbsp;" . _formulize_DE_MINE . "</option>\n";
		$viewItems[] = array('type' => 'item', 'value' => 'mine', 'label' => _formulize_DE_MINE, 'selected' => false, 'standard' => true);
	}



	if($currentView == "group" AND $view_groupscope AND !$loadOnlyView AND (!$limitViews OR in_array("group", $screenLimitViews))) {
		$options .= "<option value=group selected>&nbsp;&nbsp;" . _formulize_DE_GROUP . "</option>\n";
		$vcounter++;
		$viewItems[] = array('type' => 'item', 'value' => 'group', 'label' => _formulize_DE_GROUP, 'selected' => true, 'standard' => true);
	} elseif($view_groupscope AND !$loadOnlyView AND (!$limitViews OR in_array("group", $screenLimitViews))) {
		$vcounter++;
		$options .= "<option value=group>&nbsp;&nbsp;" . _formulize_DE_GROUP . "</option>\n";
		$viewItems[] = array('type' => 'item', 'value' => 'group', 'label' => _formulize_DE_GROUP, 'selected' => false, 'standard' => true);
	}

	if($currentView == "all" AND $view_globalscope AND !$loadOnlyView AND (!$limitViews OR in_array("all", $screenLimitViews))) {
		$options .= "<option value=all selected>&nbsp;&nbsp;" . _formulize_DE_ALL . "</option>\n";
		$vcounter++;
		$viewItems[] = array('type' => 'item', 'value' => 'all', 'label' => _formulize_DE_ALL, 'selected' => true, 'standard' => true);
	} elseif($view_globalscope AND !$loadOnlyView AND (!$limitViews OR in_array("all", $screenLimitViews))) {
		$vcounter++;
		$options .= "<option value=all>&nbsp;&nbsp;" . _formulize_DE_ALL . "</option>\n";
		$viewItems[] = array('type' => 'item', 'value' => 'all', 'label' => _formulize_DE_ALL, 'selected' => false, 'standard' => true);
	}

	// check for pressence of advanced scope
	if(strstr($currentView, ",") AND !$loadedView AND !$limitViews) {
		$vcounter++;
		$groupNames = groupNameList(trim($currentView, ","));
		$options .= "<option value=$currentView selected>&nbsp;&nbsp;" . _formulize_DE_AS_ENTRIESBY . printSmart($groupNames) . "</option>\n";
		$viewItems[] = array('type' => 'item', 'value' => $currentView, 'label' => _formulize_DE_AS_ENTRIESBY . printSmart($groupNames), 'selected' => true, 'standard' => true);
	} elseif(($view_globalscope OR $view_groupscope) AND !$loadOnlyView AND !$limitViews) {
		$vcounter++;
		$pickgroups = $vcounter;
		$options .= "<option value=\"\">&nbsp;&nbsp;" . _formulize_DE_AS_PICKGROUPS . "</option>\n";
		$viewItems[] = array('type' => 'popup', 'label' => _formulize_DE_AS_PICKGROUPS);
	}


	// check for available reports/views
	list($s_reports, $p_reports, $ns_reports, $np_reports) = availReports($uid, $groups, $fid, $frid);
	$lastStandardView = $vcounter;

	if(!$limitViews) { // cannot pick saved views in the screen UI so these will never be available if views are being limited
		if((count((array) $s_reports)>0 OR count((array) $ns_reports)>0) AND !$limitViews) { // we have saved reports...
			$options .= "<option value=\"\">" . _formulize_DE_SAVED_VIEWS . "</option>\n";
			$vcounter++;
			$viewItems[] = array('type' => 'group', 'label' => _formulize_DE_SAVED_VIEWS);
		}
		for($i=0;$i<count((array) $s_reports);$i++) {
			if($loadedView == "sold_" . $s_reports[$i]['report_id']) {
				$vcounter++;
				$options .= "<option value=$currentView selected>&nbsp;&nbsp;" . stripslashes($s_reports[$i]['report_name']) . "</option>\n"; // " (id: " . $s_reports[$i]['report_id'] . ")</option>\n";
				$loadviewname = $s_reports[$i]['report_name'];
				$curviewid = "sold_" . $s_reports[$i]['report_id'];
				$viewItems[] = array('type' => 'item', 'value' => $currentView, 'label' => stripslashes($s_reports[$i]['report_name']), 'selected' => true, 'standard' => false);
			} else {
				$vcounter++;
				$options .= "<option value=sold_" . $s_reports[$i]['report_id'] . ">&nbsp;&nbsp;" . stripslashes($s_reports[$i]['report_name']) . "</option>\n"; // " (id: " . $s_reports[$i]['report_id'] . ")</option>\n";
				$viewItems[] = array('type' => 'item', 'value' => 'sold_' . $s_reports[$i]['report_id'], 'label' => stripslashes($s_reports[$i]['report_name']), 'selected' => false, 'standard' => false);
			}
		}
		for($i=0;$i<count((array) $ns_reports);$i++) {
			if($loadedView == "s" . $ns_reports[$i]['sv_id']) {
				$vcounter++;
				$options .= "<option value=$currentView selected>&nbsp;&nbsp;" . stripslashes($ns_reports[$i]['sv_name']) . "</option>\n"; // " (id: " . $ns_reports[$i]['sv_id'] . ")</option>\n";
				$loadviewname = $ns_reports[$i]['sv_name'];
				$curviewid = "s" . $ns_reports[$i]['sv_id'];
				$viewItems[] = array('type' => 'item', 'value' => $currentView, 'label' => stripslashes($ns_reports[$i]['sv_name']), 'selected' => true, 'standard' => false);
			} else {
				$vcounter++;
				$options .= "<option value=s" . $ns_reports[$i]['sv_id'] . ">&nbsp;&nbsp;" . stripslashes($ns_reports[$i]['sv_name']) . "</option>\n"; // " (id: " . $ns_reports[$i]['sv_id'] . ")</option>\n";
				$viewItems[] = array('type' => 'item', 'value' => 's' . $ns_reports[$i]['sv_id'], 'label' => stripslashes($ns_reports[$i]['sv_name']), 'selected' => false, 'standard' => false);
			}
		}
	}


	if((count((array) $p_reports)>0 OR count((array) $np_reports)>0) AND !$limitViews) { // we have saved reports...
		$options .= "<option value=\"\">" . _formulize_DE_PUB_VIEWS . "</option>\n";
		$vcounter++;
		$viewItems[] = array('type' => 'group', 'label' => _formulize_DE_PUB_VIEWS);
	}
	$firstPublishedView = $vcounter + 1;
	if(!$limitViews) { // old reports are not selectable in the screen UI so will never be in the limit list
		for($i=0;$i<count((array) $p_reports);$i++) {
			if($loadedView == "pold_" . $p_reports[$i]['report_id']) {
				$vcounter++;
				$options .= "<option value=$currentView selected>&nbsp;&nbsp;" . stripslashes($p_reports[$i]['report_name']) . "</option>\n"; // " (id: " . $p_reports[$i]['report_id'] . ")</option>\n";
				$loadviewname = $p_reports[$i]['report_name'];
				$curviewid = "pold_" . $p_reports[$i]['report_id'];
				$viewItems[] = array('type' => 'item', 'value' => $currentView, 'label' => stripslashes($p_reports[$i]['report_name']), 'selected' => true, 'standard' => false);
			} else {
				$vcounter++;
				$options .= "<option value=pold_" . $p_reports[$i]['report_id'] . ">&nbsp;&nbsp;" . stripslashes($p_reports[$i]['report_name']) . "</option>\n"; // " (id: " . $p_reports[$i]['report_id'] . ")</option>\n";
				$viewItems[] = array('type' => 'item', 'value' => 'pold_' . $p_reports[$i]['report_id'], 'label' => stripslashes($p_reports[$i]['report_name']), 'selected' => false, 'standard' => false);
			}
		}
	}
	$publishedViewNames = array();
	for($i=0;$i<count((array) $np_reports);$i++) {
		if(!$limitViews OR in_array($np_reports[$i]['sv_id'], $screenLimitViews)) {
			if($loadedView == "p" . $np_reports[$i]['sv_id'] OR ($forceLastLoaded AND $lastLoaded == "p" . $np_reports[$i]['sv_id'])) {
				$vcounter++;
				$options .= "<option value=$currentView selected>&nbsp;&nbsp;" . stripslashes($np_reports[$i]['sv_name']) . "</option>\n"; // " (id: " . $np_reports[$i]['sv_id'] . ")</option>\n";
				$loadviewname = $np_reports[$i]['sv_name'];
				$curviewid = "p" . $np_reports[$i]['sv_id'];
				$viewItems[] = array('type' => 'item', 'value' => $currentView, 'label' => stripslashes($np_reports[$i]['sv_name']), 'selected' => true, 'standard' => false);
			} else {
				$vcounter++;
				$options .= "<option value=p" . $np_reports[$i]['sv_id'] . ">&nbsp;&nbsp;" . stripslashes($np_reports[$i]['sv_name']) . "</option>\n"; // " (id: " . $np_reports[$i]['sv_id'] . ")</option>\n";
				$viewItems[] = array('type' => 'item', 'value' => 'p' . $np_reports[$i]['sv_id'], 'label' => stripslashes($np_reports[$i]['sv_name']), 'selected' => false, 'standard' => false);
			}
			$publishedViewNames["p" . $np_reports[$i]['sv_id']] = stripslashes($np_reports[$i]['sv_name']); // used by the screen system to create a variable for each view name, and only the last loaded view is set to true.
		}
	}
	// The scope of a loaded view has been marked as selected above, as well as the view. The view is the current one.
	if(isset($curviewid)) {
		foreach($viewItems as $i => $viewItem) {
			if($viewItem['type'] == 'item' AND $viewItem['standard']) {
				$viewItems[$i]['selected'] = false;
			}
		}
	}
	$to_return[0] = $options;
	$to_return[1] = $firstPublishedView;
	$to_return[2] = $lastStandardView;
	$to_return[3] = $pickgroups;
	$to_return[4] = (isset($loadviewname) ? $loadviewname : null);
	$to_return[5] = (isset($curviewid) ? $curviewid : null);
	$to_return[6] = $publishedViewNames;
	$to_return[7] = $viewItems;
	return $to_return;

}

// this function draws in the interface parts of a display entries widget

function drawInterface($settings, $fid, $frid, $groups, $mid, $gperm_handler, $loadview, $loadOnlyView, $screen, $searches, $pageNav, $entryTotals, $messageText, $hiddenQuickSearches, $entriesPerPageSelector, $regeneratePageNumbers=false) {

	global $xoopsDB;
	global $xoopsUser;

	// unpack the $settings
	foreach($settings as $k=>$v) {
		${$k} = $v;
	}

	// run any Procedures the user might have requested
    global $procedureResults;
    $procedureResults = "";
	if( !empty($_POST['advcalc_acid']) AND isset($_POST['acid']) AND $_POST['acid'] > 0 ) {
	  $procedureResults = formulize_runAdvancedCalculation( intval($_POST['acid'] )); // result will be an array with two or three keys: 'text' and 'output', and possibly 'groupingMap'.  Text is for display on screen "raw" and Output is a variable that can be used by a dev.  The output variable will be an array if groupings are in effect.  The keys of the array will be the various grouping values in effect.  The groupingMap will be present if there's a set of groupings in effect.  It is an array that contains all the grouping choices, their text equivalents and their data values (which are the keys in the output array) -- groupingMap is still to be developed/added to the mix....will be necessary when we are integrating with Drupal or other API uses.
      $procedureResults = $procedureResults['text'];
	}

	// get single/multi entry status of this form, resolved for current user's groups
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$deFormObject = $form_handler->get($fid);
	$effectiveSingle = resolveEffectiveSingle($deFormObject->getVar('single'), $groups);

	// flatten columns array and convert handles to ids so that we can send them to the change columns popup
	// Since 4.0 columns and columnhandles are identical...this is a cleanup job for later
	$colhandles = implode(",", $columnhandles); // part of $settings
	$flatcols = implode(",", $columns); // part of $settings (will be IDs if no framework in effect)

	$useWorking = ($screen AND !$screen->getVar('useworkingmsg')) ? false : true;
	$title = $screen ? $screen->getVar('title') : $settings['title'];

	$submitButton =  "<input type=submit name=submitx style=\"position: absolute; left: -10000px;\" value='' ></input>\n";

	$uid = $xoopsUser ? $xoopsUser->getVar('uid') : "0";
	$screenOrScreenType = $screen ? $screen : 'listOfEntries';

	// permissions are looked up only when something needs them, and only once
	$cachedPermissions = array();
	$can = function($permission) use ($fid, $groups, $mid, $gperm_handler, $uid, &$cachedPermissions) {
		if(!isset($cachedPermissions[$permission])) {
			switch($permission) {
				case 'delete':
					$cachedPermissions[$permission] = formulizePermHandler::user_can_delete_from_form($fid, $uid);
					break;
				case 'module_admin':
					$cachedPermissions[$permission] = $gperm_handler->checkRight("module_admin", $mid, $groups, 1);
					break;
				default:
					$cachedPermissions[$permission] = $gperm_handler->checkRight($permission, $fid, $groups, $mid);
			}
		}
		return $cachedPermissions[$permission];
	};

	// establish the text for each button, whether a screen is in effect or not
	// a button gets its text only if it will actually be used, and every check is the same with or without a screen:
	// default: the text used when there is no screen
	// screenVar: the screen setting that holds the text when there is a screen
	// menu: for the action buttons, 'beside' the ... button, or behind it under the heading for 'selection', 'actions', 'operations' or 'views'
	// lockable: false if the button is still available when a view locks the controls (default true)
	// requires: 'checkboxes', or other buttons that must appear on the page for this button to mean anything (must be declared earlier)
	// templateNames: the template variables the button can appear through (default is the button name)
	// alwaysBuild: build the button even if no template uses it, because something else outputs it in that case
	// perms: permissions the user needs, checked with $can
	// extra: a costly condition, checked last
	$buttonSpecs = array(
		'changeColsButton' => array('menu' => 'beside', 'default' => _formulize_DE_CHANGECOLS, 'screenVar' => 'usechangecols'),
		'calcButton' => array('menu' => 'operations', 'default' => _formulize_DE_CALCS, 'screenVar' => 'usecalcs'),
		'proceduresButton' => array('menu' => 'operations', 'default' => _formulize_DE_ADVCALCS, 'screenVar' => 'useadvcalcs'),
		'exportButton' => array('menu' => 'operations', 'default' => _formulize_DE_EXPORT, 'screenVar' => 'useexport'),
		// on the calc side, this button is shown through the $exportButton variable, so it takes its place in the menu from there
		'exportCalcsButton' => array('default' => _formulize_DE_EXPORT_CALCS, 'screenVar' => 'useexportcalcs', 'templateNames' => array('exportCalcsButton', 'exportButton')),
		'importButton' => array('menu' => 'operations', 'default' => _formulize_DE_IMPORTDATA, 'screenVar' => 'useimport', 'perms' => array('import_data')),
		'notifButton' => array('menu' => 'operations', 'default' => _formulize_DE_NOTBUTTON, 'screenVar' => 'usenotifications'),
		'cloneButton' => array('menu' => 'actions', 'default' => _formulize_DE_CLONESEL, 'screenVar' => 'useclone', 'requires' => array('checkboxes'), 'perms' => array('add_own_entry')),
		'deleteButton' => array('menu' => 'actions', 'default' => _formulize_DE_DELETESEL, 'screenVar' => 'usedelete', 'requires' => array('checkboxes'), 'perms' => array('delete')),
		'selectAllButton' => array('menu' => 'selection', 'default' => _formulize_DE_SELALL, 'screenVar' => 'useselectall', 'requires' => array('checkboxes')),
		'clearSelectButton' => array('menu' => 'selection', 'default' => _formulize_DE_CLEARALL, 'screenVar' => 'useclearall', 'requires' => array('checkboxes')),
		'changeOwnerButton' => array('menu' => 'actions', 'default' => _formulize_DE_CHANGEOWNER, 'screenVar' => 'usechangeowner', 'requires' => array('checkboxes'), 'perms' => array('update_entry_ownership')),
		// always built, because it must set a currentview value in POST even when the list is not visible
		'currentViewList' => array('default' => _formulize_DE_CURRENT_VIEW, 'screenVar' => 'usecurrentviewlist', 'lockable' => false, 'alwaysBuild' => true),
		'resetViewButton' => array('menu' => 'views', 'default' => _formulize_DE_RESETVIEW, 'screenVar' => 'usereset', 'lockable' => false, 'requires' => array('currentViewList')),
		'saveViewButton' => array('menu' => 'views', 'default' => _formulize_DE_SAVE, 'screenVar' => 'usesave', 'requires' => array('currentViewList')),
		'deleteViewButton' => array('menu' => 'views', 'default' => _formulize_DE_DELETE, 'screenVar' => 'usedeleteview', 'requires' => array('currentViewList')),
		// always built, because formulize_screenLOETemplate puts it below the list if no template uses it
		'saveButton' => array('default' => _formulize_SAVE, 'screenVar' => 'desavetext', 'alwaysBuild' => true),
		'addButton' => array('default' => ($effectiveSingle == "off" ? _formulize_DE_ADDENTRY : _formulize_DE_UPDATEENTRY), 'screenVar' => 'useaddupdate', 'perms' => array('add_own_entry')),
		'addMultiButton' => array('default' => _formulize_DE_ADD_MULTIPLE_ENTRY, 'screenVar' => 'useaddmultiple', 'perms' => array('add_own_entry'), 'extra' => function() use ($screen, $fid) {
			if(!$screen) {
				return true;
			}
			// if there are multiple pages on the view entry screen then no Add Multi button, because UX doesn't work in that case
			$viewEntryScreenNumberOfPages = 0;
			$viewEntryScreen = determineViewEntryScreen($screen, $fid);
			$screen_handler = xoops_getmodulehandler('screen', 'formulize');
			if($viewEntryScreenObject = $screen_handler->get($viewEntryScreen) AND $viewEntryScreenObject->getVar('type') == 'multiPage') {
				$multiPageScreen_handler = xoops_getmodulehandler('multiPageScreen', 'formulize');
				$viewEntryScreenObject = $multiPageScreen_handler->get($viewEntryScreen);
				$viewEntryScreenNumberOfPages = count($viewEntryScreenObject->getVar('pages'));
			}
			return $viewEntryScreenNumberOfPages < 2;
		}),
		'addProxyButton' => array('default' => _formulize_DE_PROXYENTRY, 'screenVar' => 'useaddproxy', 'perms' => array('add_proxy_entries')),
	);

	// resolve each button once, cheapest checks first
	$screenButtonText = array();
	$buttonAppearsOnPage = array();
	foreach($buttonSpecs as $button=>$spec) {
		$screenButtonText[$button] = "";
		$buttonAppearsOnPage[$button] = false;
		$text = $screen ? $screen->getVar($spec['screenVar']) : $spec['default'];
		if(!$text OR ($lockcontrols AND (!isset($spec['lockable']) OR $spec['lockable']))) {
			continue;
		}
		foreach((isset($spec['requires']) ? $spec['requires'] : array()) as $requirement) {
			if(($requirement == 'checkboxes' AND $screen AND $screen->getVar('usecheckboxes') == 2)
				OR ($requirement != 'checkboxes' AND !$buttonAppearsOnPage[$requirement])) {
				continue 2;
			}
		}
		$usedInTemplate = screenTemplatesContain($screenOrScreenType, (isset($spec['templateNames']) ? $spec['templateNames'] : $button));
		if(!$usedInTemplate AND !isset($spec['alwaysBuild'])) {
			continue;
		}
		foreach((isset($spec['perms']) ? $spec['perms'] : array()) as $permission) {
			if(!$can($permission)) {
				continue 2;
			}
		}
		if(isset($spec['extra']) AND !$spec['extra']()) {
			continue;
		}
		$screenButtonText[$button] = $text;
		$buttonAppearsOnPage[$button] = $usedInTemplate;
	}

	$screenButtonText['procedureResults'] = $procedureResults;
	$screenButtonText['modifyScreenLink'] = ($screen AND $can('edit_form') AND $can('module_admin')) ? _formulize_DE_MODIFYSCREEN : "";
	$screenButtonText['globalQuickSearch'] = _formulize_GLOBAL_SEARCH;
	if($delete_other_reports = $gperm_handler->checkRight("delete_other_reports", $fid, $groups, $mid)) { $pubstart = 10000; }
	if($screenButtonText['saveButton']) { $screenButtonText['goButton'] = $screenButtonText['saveButton']; } // want this button accessible by two names, essentially, since it serves two purposes semantically/logically

	foreach($screenButtonText as $scrButton=>$scrText) {
		$buttonCodeArray[$scrButton] = formulize_screenLOEButton($scrButton, $scrText, $settings, $fid, $frid, $colhandles, $flatcols, $pubstart, $loadOnlyView, $calc_cols, $calc_calcs, $calc_blanks, $calc_grouping, $effectiveSingle, $lastloaded, $currentview, $endstandard, $pickgroups, $viewoptions, $loadviewname, $advcalc_acid, $screen);
	}

	if($hlist) { // if we're on the calc side, then the export button should be the export calcs one
		$buttonCodeArray['exportButton'] = $buttonCodeArray['exportCalcsButton'];
	}

	// work out which action buttons are on the page, and which groups of them are behind the ... button
	$atLeastOneActionButton = false;
	$menuGroupsInUse = array();
	foreach($buttonSpecs as $button=>$spec) {
		if(isset($spec['menu']) AND $buttonCodeArray[$button]) {
			$atLeastOneActionButton = true;
			if($spec['menu'] != 'beside') {
				$menuGroupsInUse[$spec['menu']] = true;
			}
		}
	}
	// make a ... button available if there are any actions to go behind it
	if($menuGroupsInUse) {
			$buttonCodeArray['moreActionsButton'] = formulize_screenLOEButton('moreActions', '...', $settings, $fid, $frid, $colhandles, $flatcols, $pubstart, $loadOnlyView, $calc_cols, $calc_calcs, $calc_blanks, $calc_grouping, $effectiveSingle, $lastloaded, $currentview, $endstandard, $pickgroups, $viewoptions, $loadviewname, $advcalc_acid, $screen);
	}
	// headings for the groups behind the ... button, but only when there is more than one group, otherwise a heading adds nothing
	$menuHeadings = array(
		'selection' => array('manageSelectionTitle', _formulize_MANAGE_SELECTION_TITLE),
		'actions' => array('manageActionsTitle', _formulize_MANAGE_ACTIONS_TITLE),
		'operations' => array('manageOperationsTitle', _formulize_MANAGE_OPERATIONS_TITLE),
		'views' => array('manageViewsTitle', _formulize_MANAGE_VIEWS_TITLE),
	);
	foreach($menuHeadings as $menuGroup=>list($headingVariable, $headingText)) {
		$buttonCodeArray[$headingVariable] = (count($menuGroupsInUse) > 1 AND isset($menuGroupsInUse[$menuGroup])) ? $headingText : "";
	}
	$buttonCodeArray['pageNavControls'] = $pageNav; // put this unique UI element into the buttonCodeArray for use elsewhere if necessary
    $buttonCodeArray['numberOfEntries'] = (!$screen || $screen->getVar('usenumberofentries') != 0) ? $entryTotals : '';
	$buttonCodeArray['toggleRepeatData'] = (!$screen || $screen->getVar('usetogglerepeatdata') != 0) ? ((!isset($_POST['hlist']) OR !$_POST['hlist']) ?'<label for="toggleRepeatData">'._AM_FORMULIZE_LOE_HIDE_REPEATS.' <input id="toggleRepeatData" type="checkbox" class="fz-toggle"></label>' : '') : '';
    $buttonCodeArray['entriesPerPageSelector'] = $entriesPerPageSelector;

	$currentViewName = $settings['loadviewname'];

	// variables used in the default template...
	$buttonCodeArray['title'] = formulize_handleRandomAndDateText(trans($title));
	$buttonCodeArray['modifyScreenLink'] = $buttonCodeArray['modifyScreenLink'];
	$buttonCodeArray['autoLoadedView'] = $loadview ? $loadviewname : '';
	$buttonCodeArray['lockControls'] = $lockcontrols;
	$buttonCodeArray['actionButtonHeading'] = $atLeastOneActionButton ? _formulize_DE_ACTIONS : "";
	if($can('add_own_entry') AND $effectiveSingle == "off" AND ($buttonCodeArray['addButton'] OR $buttonCodeArray['addMultiButton'])) {
		$buttonCodeArray['addProxyButton'] = '';
	} elseif($can('add_own_entry') AND $can('add_proxy_entries') AND ($buttonCodeArray['addButton'] OR $buttonCodeArray['addProxyButton'])) { // this is a single entry form, so add in the update and proxy buttons if they have proxy, otherwise, just add in update button
		$buttonCodeArray['addMultiButton'] = '';
	} elseif($can('add_own_entry') AND $buttonCodeArray['addButton']) {
		$buttonCodeArray['addMultiButton'] = '';
		$buttonCodeArray['addProxyButton'] = '';
	} elseif($can('add_proxy_entries') AND $buttonCodeArray['addProxyButton']) {
		$buttonCodeArray['addMultiButton'] = '';
		$buttonCodeArray['addButton'] = '';
	}
	$buttonCodeArray['addButtonHeading'] = ($buttonCodeArray['addButton'] OR $buttonCodeArray['addMultiButton'] OR $buttonCodeArray['addProxyButton']) ? _formulize_DE_FILLINFORM : "";
	$buttonCodeArray['submitButton'] = $submitButton;


	// print current view if the screen is not providing a UI element to the user
	if(!screenTemplatesContain($screenOrScreenType, 'currentViewList')) {
		print "<input type=hidden name=currentview id=currentview value=\"$currentview\"></input>\n";
	}

	// which kinds of search UI to build for which handles, so that nothing is built that the page won't show:
	// what the templates ask for by name, and what each column's search cell shows.
	// Every type except the plain box is looked for in the templates: every column gets one of those anyway, and its
	// 'quickSearch' prefix would swallow the start of every long form name ('quickSearchFilter_x' would be read as the
	// box for a column called 'Filter_x')
	$filterHandles = array();
	foreach(formulize_quickSearchTypeNames() as $storedValue=>$typeNames) {
		if($storedValue == 'Box') {
			continue;
		}
		$prefixes = array();
		foreach($typeNames['prefixes'] as $prefix) {
			$prefixes[] = '\$'.$prefix;
		}
		foreach(array('toptemplate', 'listtemplate', 'bottomtemplate', 'openlisttemplate', 'closelisttemplate') as $templateName) {
			foreach(extractHandles($prefixes, getTemplateToRender($templateName, $screenOrScreenType)) as $templateHandle) {
				$filterHandles[$templateHandle][$storedValue] = true;
			}
		}
	}
	foreach(formulize_columnSearchTypes($settings['columns'], $screen, true) as $columnHandle=>$columnType) {
		if($columnType != 'Box') {
			$filterHandles[$columnHandle][$columnType] = true;
		}
	}
	$filterHandles = array_map('array_keys', $filterHandles);

	$quickSearches = createQuickSearches($searches, $settings, $hiddenQuickSearches, $filterHandles, $fid);

	// set the template variables for whichever kinds of search UI this screen actually asks for, under both names each kind goes by
	foreach($quickSearches as $handle=>$qsCode) {
		$handle = str_replace("-","_",$handle);
		foreach(formulize_quickSearchTypeNames() as $typeNames) {
			if(screenTemplatesContain($screenOrScreenType, $typeNames['prefixes'], $handle)
				OR in_array($handle, $settings['pubfilters'])) {
				foreach($typeNames['prefixes'] as $prefix) {
					$buttonCodeArray[$prefix.$handle] = $qsCode[$typeNames['key']] ?? '';
				}
			}
		}
	}

	formulize_benchmark("before rendering top template");
	$buttonCodeArray['submitButton'] = $submitButton;
	$buttonCodeArray['messageText'] = str_replace("'", "\'", $messageText); // message text will be output inside single quotes;
	if (!isset($useSearch)) {
		$useSearch = $settings['lockcontrols'] ? 0 : 1;
		if ($screen) { $useSearch = $screen->getVar('usesearch') ? $screen->getVar('usesearch') : 0; }
	}
	$buttonCodeArray['searchesShown'] = $useSearch;
	formulize_screenLOETemplate($screen, "top", $buttonCodeArray, $settings);
	formulize_benchmark("after rendering top template");
	if(strstr(getTemplateToRender('toptemplate', $screenOrScreenType), "\$submitButton")) {
		unset($buttonCodeArray['submitButton']); // do not send this back if it has been used. Otherwise, send it back and we can put it at the bottom of the page if necessary
	}

	print "<input type=hidden name=newcols id=newcols value=\"\"></input>\n";
	print "<input type=hidden name=pubfilters id=pubfilters value=\"".implode(",",$settings['pubfilters'])."\"></input>\n";
	print "<input type=hidden name=oldcols id=oldcols value='$flatcols'></input>\n";
	print "<input type=hidden name=ventry id=ventry value=\"\"></input>\n";
	print "<input type=\"hidden\" name=\"overridescreen\" id=\"overridescreen\" value=\"\"></input>\n";
	print "<input type=hidden name=delconfirmed id=delconfirmed value=\"\"></input>\n";
	print "<input type=hidden name=cloneconfirmed id=cloneconfirmed value=\"\"></input>\n";
	print "<input type=hidden name=clone_forms id=clone_forms value=\"\"></input>\n";
	print "<input type=hidden name=xport id=xport value=\"\"></input>\n";
	print "<input type=hidden name=xport_cust id=xport_cust value=\"\"></input>\n";
	print "<input type=hidden name=loadreport id=loadreport value=\"\"></input>\n";
	print "<input type=hidden name=lastloaded id=lastloaded value=\"$lastloaded\"></input>\n";
	print "<input type=hidden name=saveviewname id=saveviewname value=\"\"></input>\n";
	print "<input type=hidden name=saveviewoptions id=saveviewoptions value=\"\"></input>\n";
	print "<input type=hidden name=sv_use_features id=sv_use_features value=\"\"></input>\n";
	print "<input type=hidden name=changeowner_uid id=changeowner_uid value=\"\"></input>\n";
	print "<input type=hidden name=changeowner_forms id=changeowner_forms value=\"\"></input>\n";

	// track the previous currentview in case we load a saved view that doesn't include scope, and we need to revert to scope of prior page load
	print "<input type=hidden name=prev_currentview id=prev_currentview value=\"$currentview\"></input>\n";

	// setup HTML to receive custom button values -- javascript function sets these based on which button is clicked
	print "<input type=hidden name=caid id=caid value=\"\"></input>\n";
	print "<input type=hidden name=caentries id=caentries value=\"\"></input>\n";

	// hidden fields used by UI in the Entries section
	print "<input type=hidden name=sort id=sort value=\"$sort\"></input>\n";
	print "<input type=hidden name=order id=order value=\"$order\"></input>\n";

	print "<input type=hidden name=hlist id=hlist value=\"$hlist\"></input>\n";
	print "<input type=hidden name=hcalc id=hcalc value=\"$hcalc\"></input>\n";
	print "<input type=hidden name=lockcontrols id=lockcontrols value=\"$lockcontrols\"></input>\n";
	print "<input type=hidden name=resetview id=resetview value=\"\"></input>\n";

	// hidden fields used by calculations
	print "<input type=hidden name=calc_cols id=calc_cols value=\"$calc_cols\"></input>\n";
	print "<input type=hidden name=calc_calcs id=calc_calcs value=\"$calc_calcs\"></input>\n";
	print "<input type=hidden name=calc_blanks id=calc_blanks value=\"$calc_blanks\"></input>\n";
	print "<input type=hidden name=calc_grouping id=calc_grouping value=\"$calc_grouping\"></input>\n";

	// advanced calculations
	print "<input type=hidden name=advcalc_acid id=advcalc_acid value=\"$advcalc_acid\"></input>\n";

	// advanced scope
	print "<input type=hidden name=advscope id=advscope value=\"\"></input>\n";

	// delete view
	print "<input type=hidden name=delview id=delview value=\"\"></input>\n";
	print "<input type=hidden name=delviewid_formulize id=delviewid_formulize value=\"".(isset($settings['loadedview']) ? $settings['loadedview'] : "")."\"></input>\n";

	// related to saving a new view
	print "<input type=hidden name=saveid_formulize id=saveid_formulize value=\"\"></input>\n";
	print "<input type=hidden name=savename id=savename value=\"\"></input>\n";
	print "<input type=hidden name=savegroups id=savegroups value=\"\"></input>\n";
	print "<input type=hidden name=savelock id=savelock value=\"\"></input>\n";
	print "<input type=hidden name=savescope id=savescope value=\"\"></input>\n";
	print "<input type=hidden name=searches_are_fundamental id=searches_are_fundamental value=\"\"></input>\n";

	// forcequery value, perpetuates from pageload to pageload
	print "<input type=hidden name=forcequery id=forcequery value=\"" .(isset($_POST['forcequery']) ? intval($_POST['forcequery']) : 0). "\"></input>\n";

	// lockedColumns is the list of columns that the user has locked in place...however it is relative to the currently active columns...changing columns while columns are locked may have unexpected results!
	print "<input type=hidden name=formulize_lockedColumns id=formulize_lockedColumns value=\"".implode(",",$lockedColumns)."\"></input>\n";

	// scroll x and y are used to retain the scroll position after the page reloads
	print "<input type=hidden name=formulize_scrollx id=formulize_scrollx value=\"\"></input>\n";
	print "<input type=hidden name=formulize_scrolly id=formulize_scrolly value=\"\"></input>\n";
	// records which page the saved scroll position belongs to. Page jumps change formulize_LOEPageStart but not this value, so on reload we can tell whether the scroll position still applies to the page we're rendering. Note: the canonical formulize_LOEPageStart is computed in displayEntries() after drawInterface() is called, so we recompute the same value here from the same inputs ($_POST and $regeneratePageNumbers).
	$formulize_LOEPageStart = (isset($_POST['formulize_LOEPageStart']) AND !$regeneratePageNumbers) ? intval($_POST['formulize_LOEPageStart']) : 0;
	print "<input type=hidden name=formulize_scrollPageStart id=formulize_scrollPageStart value=\"$formulize_LOEPageStart\"></input>\n";

	// only restore the saved scroll position if: there is actually a scroll position to restore (otherwise we were at the top and there's nothing to do), we're rendering the same page it was captured on, and the dataset hasn't changed. A page jump, or a search/scope change (which resets us to page 1, ie: $regeneratePageNumbers), should start at the top of the list instead.
	$restoreScrollPosition = ((!empty($_POST['formulize_scrollx']) OR !empty($_POST['formulize_scrolly']))
		AND !$regeneratePageNumbers
		AND isset($_POST['formulize_scrollPageStart'])
		AND intval($_POST['formulize_scrollPageStart']) === $formulize_LOEPageStart);

	// Embedded, the same decision has to be taken one level up: the frame does not scroll, the page
	// hosting it does. So when the entries on screen have actually changed - a page jump, a search, a
	// scope change - ask the host to come back to the top of the frame, since what it is looking at
	// is now the middle of a different set of entries. Anything else asks for nothing, and a reader
	// is left exactly where they were.
	//
	// Note this asks whether the LIST changed, not whether a scroll position was saved, which is what
	// $restoreScrollPosition above turns on. The two cannot be shared: the embed theme flattens the
	// scrollbox (height auto, max-height none) so that the whole list renders at full height and the
	// frame grows to fit it, which means nothing scrolls inside an embedded list and the saved
	// position is always 0. Keyed off a saved position, this would never fire at all.
	//
	// The scrollPageStart field is only present when the list's own controls form was submitted, so
	// requiring it keeps a visitor's first arrival from being scrolled anywhere.
	if(isset($_POST['formulize_scrollPageStart'])
		AND ($regeneratePageNumbers OR intval($_POST['formulize_scrollPageStart']) !== $formulize_LOEPageStart)) {
		print formulize_embedScrollToTopScript();
	}

	interfaceJavascript($fid, $frid, $currentview, $useWorking, ($screen AND $screen->getVar('dedisplay')), $settings['lockedColumns'], $screen, $restoreScrollPosition, $buttonCodeArray); // must be called after form is drawn, so that the javascript which clears ventry can operate correctly (clearing is necessary to avoid displaying the form after clicking the Back button on the form and then clicking a button or doing an operation that causes a posting of the controls form).

	$buttonCodeArray['quickSearches'] = $quickSearches;

	$GLOBALS['formulize_buttonCodeArray'] = $buttonCodeArray; // made a global just because? Maybe it is used in some external code somewhere?

	return $buttonCodeArray;
}

/**
 * Check whether any of a list screen's templates mention a string, which is how we tell whether a screen uses a
 * template variable, so that buttons, search boxes and other UI elements are only prepared when they will be shown.
 *
 * Looks in the top, bottom, openlist and closelist templates. The list template is left out, since it is rendered
 * once per entry and is not where these page-level elements go. Checks the templates that will actually be
 * rendered, so a screen without its own template is checked against the theme's default, or the system default.
 *
 * This is a plain text search, not a parse of the template. Pass names without the leading $, so that ${'name'}
 * and similar forms are found too. Anything containing the string counts, including a longer variable name that
 * starts with it ('addButton' is found in '$addButtonHeading') and text in comments. That errs on the side of
 * preparing something that is then not shown, rather than leaving out something a template needs.
 *
 * Templates are cached after the first read, so repeated checks on the same screen are cheap.
 *
 * @param object|string $screenOrScreenType The screen object, or for lists with no screen, the screen type, ie: 'listOfEntries'
 * @param string|array $strings A string to look for, or an array of strings, any one of which counts
 * @param string $suffix Optional. Appended to each string before looking for it, ie: a form element handle, to
 * 	check for search box variables such as quickSearchBox_ plus the handle
 * @return bool True if any template contains any of the strings (with the suffix), false otherwise
 */
function screenTemplatesContain($screenOrScreenType, $strings, $suffix="") {
	foreach((array) $strings as $string) {
		foreach(array('toptemplate', 'bottomtemplate', 'openlisttemplate', 'closelisttemplate') as $templateName) {
			if(strstr(getTemplateToRender($templateName, $screenOrScreenType), $string . $suffix)) {
				return true;
			}
		}
	}
	return false;
}

// THIS FUNCTION DRAWS IN THE RESULTS OF THE QUERY
function drawEntries($fid, $cols, $frid, $currentURL, $uid, $settings, $member_handler, $screen, $data, $regeneratePageNumbers, $cResults, $buttonCodeArray) {
	// determine if the query reached a limit in the number of entries to return
	$LOE_limit = 0;
	if(!is_array($data)) {
		$LOE_limit = is_numeric($data) ? $data : 0;
		$data = array();
	}

	$useScrollBox = true;
	$useHeadings = true;
	$repeatHeaders = 0;
	$columnWidth = 0;
	$columnWidthMode = 'natural';
	$textWidth = 35;
	$useCheckboxes = $settings['lockcontrols'] ? 2 : 0;
	$useViewEntryLinks = $settings['lockcontrols'] ? 0 : 1;
	$useSearch = $settings['lockcontrols'] ? 0 : 1; // no search boxes when a view locks the controls, so the view's searches stay as they are
	$deColumns = array();
	$useSearchCalcMsgs = 1;
	$inlineButtons = array();
	$hiddenColumns = array();
	$searchTypes = formulize_columnSearchTypes($cols, $screen);
	if($screen) {
		$useScrollBox = $screen->getVar('usescrollbox');
		$useHeadings = $screen->getVar('useheadings');
		$repeatHeaders = $screen->getVar('repeatheaders');
		$columnWidth = $screen->getVar('columnwidth');
		$columnWidthMode = in_array($screen->getVar('columnwidthmode'), array('natural', 'full', 'fit', 'fixed'))
			? $screen->getVar('columnwidthmode')
			: ($columnWidth ? 'fixed' : 'natural'); // fall back the same way the old setting worked, for screens saved before this option existed
		if($columnWidthMode == 'fixed' AND !$columnWidth) {
			$columnWidth = formulizeListOfEntriesScreen::DEFAULT_FIXED_COLUMN_WIDTH;
		}
		$textWidth = $screen->getVar('textwidth');
		if($textWidth == 0) { $textWidth = 10000; }
		$useCheckboxes = $screen->getVar('usecheckboxes');
		$useViewEntryLinks = $screen->getVar('useviewentrylinks');
		$useSearch = ($screen->getVar('usesearch') AND !$settings['lockcontrols']) ? $screen->getVar('usesearch') : 0;
		$hiddenColumns = $screen->getVar('hiddencolumns');
		$deColumns = $screen->getVar('decolumns');
		$displayIconsToActivateElements = $screen->getVar('dedisplay');
		$useSearchCalcMsgs = $screen->getVar('usesearchcalcmsgs');
		foreach($screen->getVar('customactions') as $caid=>$thisCustomAction) {
			if($thisCustomAction['appearinline'] == 1) {
				list($caCode) = processCustomButton($caid, $thisCustomAction, $screen->getVar('sid'));
				if($caCode) {
					$inlineButtons[$caid] = $thisCustomAction;
				}
			}
		}
	}

	// icon choice overrides: magnifier differs from the formulize.css default (pen), so
	// print a scoped inline style to switch the glyph just for this screen. Pen (or
	// unset) matches the CSS default, nothing to do.
	if($useViewEntryLinks == FORMULIZE_EDIT_ICON_STYLE_MAGNIFIER) {
		formulize_printIconStyleOverride('#listofentries', '--formulize-loe-icon', 'f114'); // magnifying glass
	}
	if($displayIconsToActivateElements == FORMULIZE_EDIT_ICON_STYLE_MAGNIFIER) {
		formulize_printIconStyleOverride('#listofentries', '--formulize-de-icon', 'f114'); // magnifying glass
	}

	// Prepare link for downloading calculations
	$downloadCalculationsURL = "";
	$downloadCalculationsText = "";
	if(!$settings['hcalc']) {
		// garbage collection. delete files older than 6 hours
		formulize_scandirAndClean(XOOPS_ROOT_PATH . SPREADSHEET_EXPORT_FOLDER, _formulize_EXPORT_FILENAME_TEXT."_");
		$exportTitle = $screen ? $screen->getVar('title') : $settings['title'];
		$exportTitle = "&#039;".str_replace(array(" ", "-", "/", "'", "`", "\\", ".", "?", ",", ")", "(", "[", "]"), "_", trans($exportTitle))."&#039;";
		$export_filename = _formulize_EXPORT_FILENAME_TEXT."_".$exportTitle."_".date("M_j_Y_Hi").".html";
        $downloadCalculationsURL = XOOPS_URL . SPREADSHEET_EXPORT_FOLDER . $export_filename;
		$downloadCalculationsText = _formulize_DE_CLICKSAVE;
	}

	// determine if we need scrollbox class for the outer most container
	$scrollBoxClassOnOff = '';
	if($useScrollBox AND count((array) $data) > 0) {
		$scrollBoxClassOnOff =  " scrollbox ";
	}

	// determine if the heading help and lock icons are shown
	// they are never shown on the calculation view
	$headingHelpAndLockShown = false;
	$module_handler = xoops_gethandler('module');
	$config_handler = xoops_gethandler('config');
	$formulizeModule = $module_handler->getByDirname("formulize");
	$formulizeConfig = $config_handler->getConfigsByCat(0, $formulizeModule->getVar('mid'));
	$headingHelpAndLockShown = $formulizeConfig['heading_help_link'];

	// work out how many columns are possible
	$colspan = count((array) $cols) + count((array) $inlineButtons) + 1; // columns, plus inline buttons, plus hidden floating column
	if($useViewEntryLinks OR $useCheckboxes != 2) {
		$colspan++; // plus 1 for the checkbox/view entry link column
	}

	// prepare the UI controls for calculations
	$modCalcsButton = "";
	$cancelCalcsButton = "";
	$toggleCalcsButton = "";
	if($settings['calc_cols'] AND !$settings['lockcontrols'] AND ($useSearchCalcMsgs == 1 OR $useSearchCalcMsgs == 3)) {
		$calc_cols = $settings['calc_cols'];
		$calc_calcs = $settings['calc_calcs'];
		$calc_blanks = $settings['calc_blanks'];
		$calc_grouping = $settings['calc_grouping'];

		$modCalcsButton = "<input type='button' name='mod_calculations'
			value='"._formulize_DE_MODCALCS."' onclick=\"javascript:showPop('".XOOPS_URL.
			"/modules/formulize/include/pickcalcs.php?fid=$fid&frid=$frid&calc_cols=$calc_cols&calc_calcs=$calc_calcs&calc_blanks=$calc_blanks&calc_grouping=".
			urlencode($calc_grouping)."&cols=".urlencode(implode(",",$cols))."');\"></input>";

		$cancelCalcsButton = "<input type='button' name='cancelcalcs'
			value='"._formulize_DE_CANCELCALCS."' onclick=\"javascript:cancelCalcs();\"></input>";

		if($settings['hcalc']) {
			$toggleCalcsButton = "<input type='button' name='hidelist'
				value='"._formulize_DE_HIDELIST."' onclick=\"javascript:hideList();\"></input>";
		} else {
			$toggleCalcsButton = "<input type='button' name='showlist'
				value='"._formulize_DE_SHOWLIST."' onclick=\"javascript:showList();\"></input>";
		}
	}

	// the search cheat sheet, which picks the site's language itself
	$searchHelp = "<a href='' class='header-info-link' onclick=\"javascript:showPop('".XOOPS_URL."/modules/formulize/include/search_help.php'); return false;\" title='"._formulize_DE_SEARCH_POP_HELP."'></a>";
    $toggleSearches = "<a href='' class='search-toggle-link' onclick=\"javascript:toggleSearches(); return false;\" title='"._formulize_DE_TOGGLE_SEARCHES."'>
        &#9013;
        </a>";

    global $procedureResults; // set in drawInterface

	// work out how to render the list-view table's column widths, based on the "How should the width
	// of the columns in the list be determined?" setting (columnwidthmode, see listOfEntriesScreen).
	// 'fixed' gives every column the same pixel width (the old behaviour, when columnwidth was nonzero).
	// 'natural' sizes each column to fit its content - only Lyris' table markup/CSS (table-layout:auto,
	// width:1% shrink-to-fit trick on the cells) can render that without every column being stretched
	// proportionally to fill the container, so it only gets the special treatment on that theme; other
	// themes fall back to unstyled cells, which is the same as how the old "0" setting always rendered.
	// 'full' (the old default) leaves cells unstyled, letting the table stretch to fill its container.
	// 'fit' draws the cells the same as 'full', and Lyris lets their text wrap (fitColumnWidths, see the
	// Lyris openlisttemplate and style.css), so the table can shrink to fit its container instead of
	// scrolling sideways. Other themes draw it as 'full'.
	// In the 'fixed' and (Lyris) 'natural' cases, an extra unstyled spacer column is appended so that a
	// table narrower than its container still visually appears to extend to the far edge of that space,
	// instead of leaving a gap - the real columns stay locked at their content/pixel width and the spacer
	// absorbs the remaining space.
	global $xoopsConfig;
	$isLyrisTheme = (isset($xoopsConfig['theme_set']) AND $xoopsConfig['theme_set'] == 'Lyris');
	if($columnWidthMode == 'fixed' AND $columnWidth) {
		$columnWidthStyle = "style='width: $columnWidth"."px'";
		$spacerNeeded = true;
	} elseif($columnWidthMode == 'natural' AND $isLyrisTheme) {
		$columnWidthStyle = "style='width: 1%'";
		$spacerNeeded = true;
	} else {
		$columnWidthStyle = "";
		$spacerNeeded = false;
	}

	$templateVariables = array(
		'procedureResults' => $procedureResults,
		'scrollBoxClassOnOff' => $scrollBoxClassOnOff,
		'headingHelpAndLockShown' => $headingHelpAndLockShown,
		'headersShown' => $useHeadings,
		'headers' => ($useHeadings ? getHeaders($cols, frid: $frid) : array()),
		'checkBoxesShown' => ($useCheckboxes != 2 ? true : false),
		'viewEntryLinksShown' => $useViewEntryLinks,
		'lockedColumns' => $settings['lockedColumns'],
		'numberOfInlineCustomButtons' => count((array) $inlineButtons),
		'spacerNeeded' => $spacerNeeded,
		'columnWidthStyle' => $columnWidthStyle,
		'fixedColumnWidths' => ($columnWidthMode == 'fixed' AND $columnWidth) ? true : false,
		'fitColumnWidths' => ($columnWidthMode == 'fit') ? true : false,
		'colspan' => $colspan,
		'downloadCalculationsURL' => $downloadCalculationsURL,
		'downloadCalculationsText' => $downloadCalculationsText,
		'modCalcsButton' => $modCalcsButton,
		'cancelCalcsButton' => $cancelCalcsButton,
		'toggleCalcsButton' => $toggleCalcsButton,
		'searchesShown' => $useSearch,
        'toggleSearches' => ($useSearch == 2 ? $toggleSearches : ''),
		'searchHelp' => (($useCheckboxes != 2 OR $useViewEntryLinks) ? $searchHelp : ''),
        'searchTypes' => $searchTypes,
		'columns' => $cols
	);

	// add all search boxes to the available set of variables
    // and the specified filter type if there's a declared type in the advanceview
	$typeNames = formulize_quickSearchTypeNames();
	foreach($buttonCodeArray['quickSearches'] as $handle=>$qsCode) {
		if(!isset($buttonCodeArray['quickSearch'.$handle])) {
			$buttonCodeArray['quickSearch'.$handle] = $qsCode['search'];
			$buttonCodeArray['quickSearchBox_'.$handle] = $qsCode['search']; // new naming convention that applies to other types also, see above
		}
        if(isset($searchTypes[$handle]) AND $searchTypes[$handle] != 'Box' AND isset($typeNames[$searchTypes[$handle]])) {
            foreach($typeNames[$searchTypes[$handle]]['prefixes'] as $prefix) {
                $buttonCodeArray[$prefix.$handle] = $qsCode[$typeNames[$searchTypes[$handle]]['key']] ?? '';
            }
        }
	}

	// setup the view name variables, with true only set for the last loaded view
	// this way webmasters can write templates that check for if a view is currently active
	$viewNumber = 1;
	foreach($settings['publishedviewnames'] as $id=>$thisViewName) {
		$pattern = '/[^a-zA-Z0-9]/';
		$thisViewName =preg_replace($pattern, '', (string) $thisViewName);
		if($id == $settings['lastloaded']) {
			$templateVariables[$thisViewName] = true;
			$templateVariables['view'.$viewNumber] = true;
		} else {
			$templateVariables[$thisViewName] = false;
			$templateVariables['view'.$viewNumber] = false;
		}
		$viewNumber++;
	}

	$templateVariables = array_merge($buttonCodeArray, $templateVariables); // buttonCodeArray returned from drawInterface, and then passed to drawEntries

	formulize_screenLOETemplate($screen, 'openlist', $templateVariables, $settings);

	// MASTER HIDELIST CONDITIONAL...
	if(!$settings['hlist']) {

		if (count((array) $data) == 0) {
			// kill an empty dataset so there's no rows drawn
			unset($data);
		} else {
			// get form handles in use
			$mainFormHandle = key($data[key($data)]);
		}

        $element_handler = xoops_getmodulehandler('elements', 'formulize');

		// setup counter for cells, because we need to id each deDiv uniquely
		$deInstanceCounter = 1;
		$headcounter = 0;
		$blankentries = 0;
		$GLOBALS['formulize_displayElement_LOE_Used'] = false;

		if(isset($data)) {

			$templateVariables['class'] = 'even'; // seed the table row class... will flip to odd on first row

			// ---------- Decimal alignment of numeric columns (issue #918) ----------
			// Numbers in list cells are left aligned like every other value, but the decimal
			// points down a column still have to line up. Formatting is fixed per element, not
			// per value: formulize_numberFormat always emits the same number of decimal places
			// and the same prefix/suffix for every value in a column, so only the integer part
			// varies in width. That means the decimals line up as soon as every number in the
			// column sits in a box of the same width with the number pushed to the box's right
			// edge - no per-value splitting of the decimal needed.
			//
			// Measure that box here, once per column, off the page of results already in memory.
			// Because the format is fixed, the longest formatted string in a column is produced
			// by whichever of the smallest or largest value has the greatest magnitude (the sign
			// and the thousands separators are part of the formatted string, which is why both
			// ends are measured rather than just the maximum). The measurement is handed to
			// getHTMLForList through $GLOBALS['formulize_numericColumnWidths'], which emits it as
			// a --fz-num-width custom property on each numeric value; the themes turn that into
			// an inline-block box. A value edited in the list is redrawn at its column's width,
			// which the page sends along (see renderElement). Anywhere no width is known (subform
			// listings) the property is simply absent and the value falls back to ordinary left
			// alignment.
			//
			// Only the element types formulize_numberFormat actually formats are measured.
			// Anything else (a select whose stored value happens to be numeric, say) displays
			// text rather than a formatted number, so giving it a numeric box would be wrong.
			$GLOBALS['formulize_numericColumnWidths'] = array();
			foreach((array) $cols as $numericCol) {
				if(isMetaDataField($numericCol) OR $numericCol == "creation_uid" OR $numericCol == "mod_uid" OR $numericCol == "entry_id") {
					continue;
				}
				$numericColObject = $element_handler->get($numericCol);
				if(!is_object($numericColObject)) {
					continue;
				}
				$numericColType = $numericColObject->getVar('ele_type');
				if($numericColType != "number" AND $numericColType != "text" AND $numericColType != "derived") {
					continue;
				}
				$numericColMin = null;
				$numericColMax = null;
				foreach($data as $numericEntry) {
					if($numericEntry == "") {
						continue;
					}
					$numericValues = getValue($numericEntry, $numericCol);
					if(!is_array($numericValues)) {
						$numericValues = array($numericValues);
					}
					foreach($numericValues as $numericValue) {
						if(is_array($numericValue)) {
							continue;
						}
						$numericValue = trim((string) $numericValue);
						if($numericValue === "" OR !is_numeric($numericValue)) {
							continue; // empty values display as blank, including in number elements, so they take no width
						}
						$numericValue = $numericValue + 0;
						if($numericColMin === null OR $numericValue < $numericColMin) {
							$numericColMin = $numericValue;
						}
						if($numericColMax === null OR $numericValue > $numericColMax) {
							$numericColMax = $numericValue;
						}
					}
				}
				if($numericColMin === null) {
					continue; // nothing numeric in this column on this page of results
				}
				$numericColWidth = max(
					formulize_numericValueWidth($numericColMin, $numericCol),
					formulize_numericValueWidth($numericColMax, $numericCol)
				);
				if($numericColWidth > 0) {
					$GLOBALS['formulize_numericColumnWidths'][$numericCol] = $numericColWidth;
				}
			}

			foreach($data as $id=>$entry) {
				formulize_benchmark("starting to draw one row of results");

				// check to make sure this isn't an unset entry (ie: one that was blanked by the extraction layer just prior to sending back results
				// Since the extraction layer is unsetting entries to blank them, this condition should never be met?
				// If this condition is ever met, it may very well screw up the paging of results!
				// NOTE: this condition is met on the last page of a paged set of results, unless the last page as exactly the same number of entries on it as the limit of entries per page
				if($entry != "") {

					// draw in the heading row if necessary and keep track of how many rows it's been
					if($headcounter == $repeatHeaders AND $repeatHeaders > 0) {
						if($useHeadings AND function_exists('drawHeaderRow')) {
							print drawHeaderRow($templateVariables['headers'], $templateVariables['checkBoxesShown'], $templateVariables['viewEntryLinksShown'], $templateVariables['columnWidthStyle'], $templateVariables['headingHelpAndLockShown'], $templateVariables['lockedColumns'], $templateVariables['numberOfInlineCustomButtons'], $templateVariables['spacerNeeded'], $templateVariables['toggleSearches']);
						}
						$headcounter = 0;
					}
					$headcounter++;

					// get the entry_id of the mainform entry in this record from the dataset
					unset($ids);
					$ids = getEntryIds($entry, $mainFormHandle);
					$entry_id = $ids[0];
					$GLOBALS['formulize_viewEntryId'] = $entry_id;

					// if the user can interact with the data...
					$selectionCheckbox = "";
					$viewEntryLinkCode = "";
					if(!$settings['lockcontrols']) { //  AND !$loadview) { // -- loadview removed from this function sept 24 2005

						// check to see if we should draw in the delete checkbox
						// 2 is none, 1 is all
						if ($useCheckboxes != 2 and ($useCheckboxes == 1 or formulizePermHandler::user_can_delete_entry($fid, $uid, $entry_id))) {
							$selectionCheckbox = "<input type=checkbox title='" . _formulize_DE_DELBOXDESC . "' class='formulize_selection_checkbox' name='delete_" . $entry_id . "' id='delete_" . $entry_id . "' value='delete_" . $entry_id . "'>";
						}

						// the entry's alternate URL, if the list has one, with the entry identified after the list's own address
						$entryAlternateURL = '';
						if($screen AND !formulize_isEmbeddedRequest()) {
							$entryAlternateURLParts = formulize_alternateURLParts($screen, $entry_id);
							if($rewriteruleElement = $element_handler->get($screen->getVar('rewriteruleElement'))) {
								// the value is in the dataset already, so there is no need to look it up again
								$entryIdentifier = getValue($entry, $rewriteruleElement->getVar('ele_handle'));
								$entryIdentifier = is_array($entryIdentifier) ? (isset($entryIdentifier[0]) ? $entryIdentifier[0] : '') : $entryIdentifier;
								$entryAlternateURLParts['entryIdentifier'] = htmlspecialchars_decode((string) $entryIdentifier);
							}
							$entryAlternateURL = formulize_buildAlternateURL($entryAlternateURLParts);
						}
						if($entryAlternateURL) {
							$viewEntryLinkCode = "<a href='" . $entryAlternateURL;
						} else {
							$viewEntryLinkCode = "<a href='" . trim($currentURL, '/');
							if(strstr($currentURL, "?")) { // if params are already part of the URL...
								$viewEntryLinkCode .= "&";
							} else {
								$viewEntryLinkCode .= "?";
							}
							$viewEntryLinkCode .= "ve=" . $entry_id;
						}
						$viewEntryLinkCode .= "' onclick=\"javascript:goDetails('" . $entry_id . "');return false;\"";
						// put into global scope so the function 'viewEntryLink' can pick it up
						$GLOBALS['formulize_viewEntryLinkCode'] = $viewEntryLinkCode;

					}

					$templateVariables['selectionCheckbox'] = $selectionCheckbox;
					$templateVariables['viewEntryLink'] = $useViewEntryLinks ? viewEntryLink() : "";
					$templateVariables['class'] = ($templateVariables['class'] == 'even' ? 'odd' : 'even');
					$templateVariables['rowNumber'] = $id+2;
					$templateVariables['columnContents'] = array();
					$templateVariables['columnHandles'] = array();
					$templateVariables['columnFormIds'] = array();
					$templateVariables['entry'] = $entry;
					$templateVariables['entry_id'] = $entry_id;

					$cellRowAddress = $templateVariables['rowNumber'];
					for($i=0;$i<count((array) $cols);$i++) {

						$col = $cols[$i];
						$colhandle = $settings['columnhandles'][$i];

						$templateVariables['columnHandles'][] = $colhandle;
						$colElementObject = $element_handler->get($colhandle);
						$templateVariables['columnFormIds'][] = $colElementObject ? $colElementObject->getVar('id_form') : $fid;

						if($col == "creation_uid" OR $col == "mod_uid") {
							$userObject = $member_handler->getUser(getValue($entry, $col));
							if($userObject) {
								$nameToDisplay = $userObject->getVar('uname') ? $userObject->getVar('uname') : ($userObject->getVar('name') ? $userObject->getVar('name') : _AM_TH_USER . ' ' . $userObject->getVar('uid'));
							} else {
								$nameToDisplay = _FORM_ANON_USER;
							}
							$value = "<a href=\"" . XOOPS_URL . "/userinfo.php?uid=" . getValue($entry, $col) . "\" target=_blank>" . $nameToDisplay . "</a>";
						} else {
							$value = getValue($entry, $col);
						}

						ob_start();
						// set in the display function, corresponds to the entry id of the record in the form where the current value was retrieved from.  If there is more than one local entry id, because of a one to many framework, then this will be an array that corresponds to the order of the values returned by display.
						$currentColumnLocalId = $GLOBALS['formulize_mostRecentLocalId'];

            $elementDisplayed = false;
						// if we're supposed to display this column as an element... (only show it if they have permission to update this entry)
						if (in_array($colhandle, $deColumns)) {
							include_once XOOPS_ROOT_PATH . "/modules/formulize/include/elementdisplay.php";
							if($frid) { // need to work out which form this column belongs to, and use that form's entry ID.  Need to loop through the entry to find all possible internal IDs, since a subform situation would lead to multiple values appearing in a single cell, so multiple displayElement calls would be made each with their own internal ID.
								foreach($entry as $entryFormHandle=>$entryFormData) {
									$multiValueBRNeeded = false;
									foreach($entryFormData as $internalID=>$entryElements) {
										$deThisIntId = false;
										foreach($entryElements as $entryHandle=>$values) {
											if($entryHandle == $col
											AND $internalID
											AND $displayElementObject = $element_handler->get($entryHandle)
											AND formulizePermHandler::user_can_edit_entry($displayElementObject->getVar('id_form'), $uid, $internalID)) { // we found the element that we're trying to display, and it's valid, and the user can edit the entry
												$values = is_array($values) ? $values[0] : $values;
												$values = prepvalues($values, $entryHandle, $internalID);
												if($deThisIntId) { print "\n<br />\n"; } // could be a subform so we'd display multiple values
												list($allowed, $isDisabled) = elementIsAllowedForUserInEntry($displayElementObject, $internalID);
												if($displayIconsToActivateElements AND !$isDisabled) {
													if($multiValueBRNeeded) { print "\n<br />\n"; } // in the case of multiple values, split them based on this
													print '<div class="formulize-de-container" id="deDiv_'.$colhandle.'_'.$internalID.'_'.$deInstanceCounter.'">';
													print getHTMLForList($values, $colhandle, $internalID, $displayIconsToActivateElements, $textWidth, $internalID, $fid, $cellRowAddress, $i, $deInstanceCounter); // $internalID passed in in place of $currentColumnLocalId because we are manually looping through the data to get to the lowest level, so we can be sure of the local id that is in use, and it won't be an array, etc (unless we're showing a checkbox element??? or something else with multiple values??? - probably doesn't matter because the entry id is the same for all values of a single element that allows multiple selection)
													print "</div>";
													$deInstanceCounter++;
												} else {
													if($deThisIntId) { print "\n<br />\n"; } // extra break to separate multiple form elements in the same cell, for readability/usability
													// NEEDS DEBUG - ELEMENTS NOT DISPLAYING
													$colHandleElementObject = $element_handler->get($colhandle);
													$colHandleElementObject = overrideSeparatorToLineBreak($colHandleElementObject);
													displayElement("", $colHandleElementObject, $internalID);
												}
												$deThisIntId = true;
												$multiValueBRNeeded = true;
												$elementDisplayed = true;
											}
										}
									}
								}
							} elseif(formulizePermHandler::user_can_edit_entry($fid, $uid, $entry_id)) { // display based on the mainform entry id
								if($displayIconsToActivateElements) {
									print '<div class="formulize-de-container" id="deDiv_'.$colhandle.'_'.$entry_id.'_'.$deInstanceCounter.'">';
									print getHTMLForList($value,$colhandle,$entry_id, $displayIconsToActivateElements, $textWidth, $currentColumnLocalId, $fid, $cellRowAddress, $i, $deInstanceCounter);
									print "</div>";
									$deInstanceCounter++;
								} else {
									// NEEDS DEBUG - ELEMENTS NOT DISPLAYING
									displayElement("", $colhandle, $entry_id); // works for mainform only!  To work on elements from a framework, we need to figure out the form the element is from, and the entry ID in that form, which is done above
								}
                $elementDisplayed = true;
							}
							$GLOBALS['formulize_displayElement_LOE_Used'] = true;
						}
            if(!$elementDisplayed AND ($col != "creation_uid" AND $col!= "mod_uid" AND $col != "entry_id")) {
							print getHTMLForList($value, $col, $entry_id, 0, $textWidth, $currentColumnLocalId, $fid, $cellRowAddress, $i);
						} elseif(!$elementDisplayed) { // no special formatting on the uid columns:
							print $value;
						}
						$templateVariables['columnContents'][] = ob_get_clean();
					}

					// handle inline custom buttons
					$templateVariables['customButtons'] = array();
					foreach($inlineButtons as $caid=>$thisCustomAction) {
						list($caCode) = processCustomButton($caid, $thisCustomAction, $screen->getVar('sid'), $entry_id, $entry); // only bother with the code, since we already processed any clicked button above
						// every inline button gets its place in every row, empty when a button's own HTML has nothing to show for this entry,
						// so the row has the same cells as the header and search rows, which have one for each of $inlineButtons.
						// It's set even when empty, because $templateVariables carries over from the previous row, which would otherwise leave that entry's button here
						$caCode = $caCode ? $caCode : '';
						$templateVariables[$thisCustomAction['handle']] = $caCode;
						$templateVariables['customButtons'][$thisCustomAction['handle']] = $caCode;
					}

					// Groups composite mode: template groups get no checkbox or edit icon.
					// Non-deletable groups (e.g. system groups, groups with members or data) get no
					// checkbox but keep the edit icon.
					// Instead the group-name column becomes a link to the admin form-settings page,
					// with the form's category names listed below the link.
					if (!empty($GLOBALS['formulize_compositeDataMode']) && $GLOBALS['formulize_compositeDataMode'] === 'groups') {
						$_isTemplateGroup = intval(getValue($entry, 'is_group_template'));
						if (!$_isTemplateGroup
							&& isset($GLOBALS['formulize_deletableGroupIds'])
							&& !isset($GLOBALS['formulize_deletableGroupIds'][intval($entry_id)])) {
							$templateVariables['selectionCheckbox'] = '';
						}
						if ($_isTemplateGroup) {
							$templateVariables['selectionCheckbox'] = '';
							$templateVariables['viewEntryLink']     = '';
							$_templateGroupFormId = intval(getValue($entry, 'form_id'));
							if ($_templateGroupFormId) {
								foreach ($templateVariables['columnHandles'] as $_ci => $_ch) {
									if (strpos($_ch, 'formulize_group_name_') === 0) {
										$_appId    = intval(formulize_getFirstApplicationForForm($_templateGroupFormId));
										$_adminUrl = htmlspecialchars(XOOPS_URL . '/modules/formulize/admin/ui.php?page=form&aid=' . $_appId . '&fid=' . $_templateGroupFormId . '&tab=settings');
										$_nameCell = "<a class='template-group-form-name' href='" . $_adminUrl . "' target='_blank'>" .
											$templateVariables['columnContents'][$_ci] . "</a>";
										// Append category names as a bulleted list below the link.
										$_rawCats = getValue($entry, 'group_categories');
										$_cats    = is_array($_rawCats) ? $_rawCats
											: (is_string($_rawCats) && $_rawCats !== '' ? array($_rawCats) : array());
										if (!empty($_cats)) {
											$_nameCell .= '<ul class="main-cell-list">';
											foreach ($_cats as $_cat) {
												$_nameCell .= '<li>' . htmlspecialchars((string)$_cat) . '</li>';
											}
											$_nameCell .= '</ul>';
										}
										$templateVariables['columnContents'][$_ci] = $_nameCell;
										break;
									}
								}
							}
						}
					}

					formulize_screenLOETemplate($screen, 'list', $templateVariables, $settings);

					// handle hidden elements for passing back to custom buttons
					foreach($hiddenColumns as $thisHiddenCol) {
						print "\n<input type=\"hidden\" name=\"hiddencolumn_".$entry_id."_$thisHiddenCol\" value=\"" . htmlspecialchars(displayTogether($entry, $thisHiddenCol, '=]-!')) . "\"></input>\n";
					}

				} else { // this is a blank entry
					$blankentries++;
				} // end of not "" check
			} // end of foreach data as entry
		} // end of if there is any data to draw
	}// END OF MASTER HIDELIST CONDITIONAL

	$calculationResults = "";
	if($settings['calc_cols'] AND !$settings['hcalc'] AND !$settings['lockcontrols']) {
		ob_start();
		// 0 is the masterresults, 1 is the blanksettings, 2 is grouping settings
		printResults($cResults[0], $cResults[1], $cResults[2], $cResults[3], $cResults[4], $export_filename, $settings['title']);
		$calculationResults = ob_get_clean();
	}

	$noDataFound = "";
	if((!isset($data) OR count((array) $data) == $blankentries) AND !$LOE_limit) { // if no data was returned, or the dataset was empty...
		$noDataFound = "<b>"._formulize_DE_NODATAFOUND."</b>";
	} elseif($LOE_limit) {
		$noDataFound = _formulize_DE_LOE_LIMIT_REACHED1 . " <b>" . $LOE_limit . "</b> " . _formulize_DE_LOE_LIMIT_REACHED2 . " <a href=\"\" onclick=\"javascript:forceQ();return false;\">" . _formulize_DE_LOE_LIMIT_REACHED3 . "</a>";
	}

	$templateVariables['calculationResults'] = $calculationResults;
	$templateVariables['noDataFound'] = $noDataFound;

    print "<input type='hidden' name='formulize_entry_lock_token' value='".getEntryLockSecurityToken()."' />\n";

	formulize_screenLOETemplate($screen, 'closelist', $templateVariables, $settings);

	// Release what the list locked when it goes away. That's elements it showed in its columns, and elements opened
	// from their icons after the list was drawn, which is why a list with icons always has the release
	global $entriesThatHaveBeenLockedThisPageLoad;
	if((is_array($entriesThatHaveBeenLockedThisPageLoad) AND count((array) $entriesThatHaveBeenLockedThisPageLoad) > 0)
		OR (!empty($displayIconsToActivateElements) AND !empty($deColumns))) {
		?>
		<script type='text/javascript'>
			window.addEventListener('pagehide', function() {
				<?php print formulize_javascriptForRemovingEntryLocks('unload'); ?>
			});
		</script>
		<?php
	}

	formulize_benchmark("We're done rendering list of entries!");
}


/**
 * This function outputs the html to view an entry, based on the value the user wants clickable, and the pre-determined view link code for the entry
 *
 * Note: for the $entry_id_or_dataset_record, pass in 'proxy' to start a new proxy entry,
 * 'single' to start a new entry without the "add multiple entries" behaviour,
 * 'addnew' to start adding multiple new entries
 *
 * @param	string	$clickable_text is the clickable text/item. If empty, then the default link will be created, with the standard loe-edit-entry class
 * @param	int|array	$entry_id_or_dataset_record is an alternative ID that we should construct the link to display instead of the active entry - can be an entry id, or a single entry from the result of a getData call (ie: foreach($data as $entry)... the $entry is a valid thing to pass in here... we take the first entry found, so if there are multiple forms involved in the dataset, good luck.)
 * @param	int	$override_screen_id is the ID of the screen that the entry_id_or_dataset_record should be displayed in.  If not specified, then the current screen would be used.
 * @return	string	The HTML markup for the view entry link that users can click to view/edit the entry
 */
function viewEntryLink($clickable_text="", $entry_id_or_dataset_record="", $override_screen_id="") {
	$anchorMarkup = $GLOBALS['formulize_viewEntryLinkCode'] ? $GLOBALS['formulize_viewEntryLinkCode'] : '<a href="" onclick="goDetails();return false;"'; // use a shim with onclick since that's what we're looking for to do the replacement below
	if(!$anchorMarkup) { return ""; }
	if($entry_id_or_dataset_record) {
		// swap out the goDetails instruction for the new one based on entry_id_or_dataset_record and override_screen_id
    $entry_id_or_dataset_record = processViewEntryLinkOverrideId($entry_id_or_dataset_record);
		$veIntro = strstr($anchorMarkup, '&ve=') ? '&' : '?';
		if($vePos = strpos($anchorMarkup, $veIntro.'ve=')) {
			$veQuotePos = strpos($anchorMarkup, "'", $vePos);
			$anchorMarkup = substr_replace($anchorMarkup, $veIntro.'ve='.$entry_id_or_dataset_record, $vePos, ($veQuotePos-$vePos));
		}
		$screenParam = $override_screen_id ? intval($override_screen_id) : "";
		$onClickPos = strpos($anchorMarkup, 'onclick');
		$semicolonPos = strpos($anchorMarkup, ';', $onClickPos);
		$anchorMarkup = substr_replace($anchorMarkup, "onclick=\"javascript:goDetails('".$entry_id_or_dataset_record ."', '". $screenParam ."')", $onClickPos, ($semicolonPos-$onClickPos));
	}
	if(!$clickable_text) {
		$anchorMarkup .= " class='loe-edit-entry' alt='"._formulize_DE_VIEWDETAILS."' title='"._formulize_DE_VIEWDETAILS."'>&nbsp;</a>";
	} else {
		$anchorMarkup .= ">".$clickable_text."</a>";
	}
	return $anchorMarkup;
}

/**
 * This function outputs a clickable button that will lead to the entry when clicked, just the same as viewEntryLink function does for a link
 *
 * Note: for the $entry_id_or_dataset_record, pass in 'proxy' to start a new proxy entry,
 * 'single' to start a new entry without the "add multiple entries" behaviour,
 * 'addnew' to start adding multiple new entries
 *
 * @param	string	$clickable_text is the clickable text/item. If empty, then the default link will be created, with the standard loe-edit-entry class
 * @param	int|array	$entry_id_or_dataset_record is an alternative ID that we should construct the link to display instead of the active entry - can be an entry id, or a single entry from the result of a getData call (ie: foreach($data as $entry)... the $entry is a valid thing to pass in here... we take the first entry found, so if there are multiple forms involved in the dataset, good luck.)
 * @param	int	$override_screen_id is the ID of the screen that the entry_id_or_dataset_record should be displayed in.  If not specified, then the current screen would be used.
 * @return	string	The HTML markup for a button that users can click to view/edit the entry
 */
function viewEntryButton($clickable_text, $entry_id_or_dataset_record="", $override_screen_id="") {
	if($entry_id_or_dataset_record) {
        $entry_id_or_dataset_record = processViewEntryLinkOverrideId($entry_id_or_dataset_record);
		$screenParam = $override_screen_id ? "', '".intval($override_screen_id) : "";
	} else {
		$screenParam = "";
		$entry_id_or_dataset_record = $GLOBALS['formulize_viewEntryId'];
	}
	return "<input type=\"button\" name=\"formulize_veb\" value=\"$clickable_text\" onclick=\"javascript:goDetails('" . $entry_id_or_dataset_record . $screenParam ."');return false;\"></input>";
}

/**
 * This function returns the entry id that should be used in a viewEntryLink or viewEntryButton, based on the passed in value
 * @param int|array $overrideId is either the entry id number that should be viewed, or an entry record from a getData dataset. The first entry from the first form in the dataset will be used. Intended to happen in conjunction with the mainform in a dataset because there is a foreach traversing a dataset so each entry is being passed in separately, and the mainform record is the one we want to view.
 * @return int The id number of the entry that should be viewed
 */
function processViewEntryLinkOverrideId($overrideId) {
    if(is_numeric($overrideId) OR $overrideId == 'new') {
        return $overrideId;
    } elseif(is_array($overrideId)) {
        // if the overrideId is not numeric, then it must be an array from a getData dataset
        // use the first entry id from the first form in the dataset (probably the only entry in the dataset since people wouldn't use this behaviour with a complex multiform dataset?)
        $ids = getEntryIds($overrideId);
        if(!is_array($ids)) {
            ob_start();
            var_dump($overrideId);
            $overrideIdVarDump = ob_get_clean();
            exit("Error: could not determine the entry id for viewEntryLink or Button. This was passed in: $overrideIdVarDump");
        }
        return $ids[array_key_first($ids)][0];
    } else {
        exit('Error: viewEntry function called with invalid overrideId');
    }
}

// this function creates the search boxes, filters, date ranges, etc
// $searches is the searches the user has typed in (or defaults)
// $settings is the standard settings array that has lots of metadata about the current situation
// $hiddenQuickSearches is an array of all the elements besides the columns that should have searches created
// $filtersRequired is a an array of all the elements that should have more than just search boxes created, which can be an expensive operation. Passing TRUE will cause all columns to have all search/filter types of UI created
function createQuickSearches($searches, $settings, $hiddenQuickSearches=array(), $filtersRequired=array(), $fid=0) {
	$quickSearches = array();

	$pubfilters = is_array($settings['pubfilters']) ? $settings['pubfilters'] : array();
	$cols = $settings['columns'];

	for($i=0;$i<count((array) $cols);$i++) {
		$search_text = isset($searches[$cols[$i]]) ? strip_tags(htmlspecialchars($searches[$cols[$i]])) : "";
		$boxid = "";
		$clear_help_javascript = "";
		if($i==0) {
			$boxid = "id=firstbox";
			if($placeholder = formulize_firstSearchBoxPlaceholder()) {
				$clear_help_javascript = "placeholder='$placeholder'";
			}
		}
		$quickSearches[$cols[$i]] = packageSearches($cols[$i], $search_text, $filtersRequired, $boxid, $clear_help_javascript, $fid);
	}

	$hiddenQuickSearchesToMake = array_merge($hiddenQuickSearches, $pubfilters); // include the published filters/searches that the user may have assigned to this screen
	foreach($hiddenQuickSearchesToMake as $thisHQS) {
		$search_text = isset($searches[$thisHQS]) ? strip_tags(htmlspecialchars($searches[$thisHQS])) : ""; // striping tags after htmlspecialchars is probably unnecessary, but can't hurt(?)
		$quickSearches[$thisHQS] = packageSearches($thisHQS, $search_text, $filtersRequired, fid: $fid);
	}

	return $quickSearches;
}

/**
 * The text the first column's search box shows until something is typed in it, saying where to search.
 * Only Anari shows it ("Search here"). Lyris, and every other theme, leaves the box empty (#1089).
 * @return string The placeholder text, or an empty string if the theme shows none
 */
function formulize_firstSearchBoxPlaceholder() {
	global $xoopsConfig;
	return (isset($xoopsConfig['theme_set']) AND $xoopsConfig['theme_set'] == 'Anari') ? _formulize_DE_SEARCH_HELP : '';
}

// go make all the necessary searches/filters for a given element
// the keys used here are the ones formulize_quickSearchTypeNames() derives from formulizeHandler::listScreenSearchTypes(),
// so a new type needs a case in formulize_buildQuickSearchOfType() and an entry there, and the rest of the file picks it up on its own
// $filtersRequired is true to build every type for every handle, or handle => the stored search types to build for it.
// A plain list of handles builds every type for those handles, as it always has.
function packageSearches($handle, $search_text, $filtersRequired=true, $boxid="", $clear_help_javascript="", $fid=0) {
	$quickSearches = array();
	global $myts;
	$box_search_text = $myts->htmlSpecialChars(undoAllHTMLChars((string) $search_text));
	$quickSearches['search'] = "<input type=text $boxid enterkeyhint='search' name='search_$handle' value=\"$box_search_text\" $clear_help_javascript onchange=\"javascript:window.document.controls.ventry.value = '';\"></input>\n";
	$allTypes = array_values(formulizeHandler::listScreenSearchTypes());
	if($filtersRequired === true) {
		$types = $allTypes;
	} elseif(is_array($filtersRequired) AND array_is_list($filtersRequired)) {
		$types = in_array($handle, $filtersRequired) ? $allTypes : array();
	} else {
		$types = (is_array($filtersRequired) AND isset($filtersRequired[$handle])) ? (array) $filtersRequired[$handle] : array();
	}
	// the first column's box says where to search, and so does its Search box if it has one (in the themes that show it)
	$placeholder = $boxid ? formulize_firstSearchBoxPlaceholder() : '';
	foreach($types as $type) {
		$quickSearches += formulize_buildQuickSearchOfType($type, $handle, $search_text, $fid, placeholder: $placeholder);
	}
	return $quickSearches;
}

/**
 * Build one kind of search UI for a column, keyed the way packageSearches() packages them.
 * @param string $type A stored search type, as in formulizeHandler::listScreenSearchTypes()
 * @param string $handle The column
 * @param string $search_text The search in effect on the column
 * @param int $fid The form a metadata field belongs to
 * @param string $submitScript The JavaScript a Search box runs to submit its search
 * @param string $placeholder Optional. Text a Search box shows until something is typed in it
 * @return array The quickSearches key => markup, or nothing for the plain box, which packageSearches() always builds
 */
function formulize_buildQuickSearchOfType($type, $handle, $search_text, $fid=0, $submitScript='showLoading();', $placeholder='') {
	switch($type) {
		case 'Filter':
			return array('filter' => formulize_buildQSFilter($handle, $search_text, false, false, $fid));
		case 'NegativeFilter':
			return array('negativeFilter' => formulize_buildQSFilter($handle, $search_text, negativeFilter: true, fid: $fid));
		case 'DateRange':
			return array('dateRange' => formulize_buildDateRangeFilter($handle, $search_text));
		case 'TimeRange':
			return array('timeRange' => formulize_buildTimeRangeFilter($handle, $search_text));
		case 'MonthCurrentYear':
			return array('monthCurrentYear' => formulize_buildMonthSelectionFilter($handle, $search_text, false));
		case 'MonthLast12Months':
			return array('monthLast12Months' => formulize_buildMonthSelectionFilter($handle, $search_text, true));
		case 'MultiFilter':
			return array('multiFilter' => formulize_buildQSSearchBox($handle, $search_text, $fid, $submitScript, $placeholder));
	}
	return array();
}

/**
 * The search type each column of a list shows in its search cell: the one the screen chose for it, among the columns
 * it lists, and otherwise the one its element uses (see formulize_defaultSearchTypeForColumn()). A column the screen
 * lists without saying which type, from before there was a choice, keeps the plain box it has always had.
 * @param array $cols The columns being shown
 * @param object|false $screen The list screen, if there is one
 * @param bool $includeScreenColumnsNotShown Optional. Include the columns the screen chose a type for even if they are not being shown, so their search UI can still be used in a template, as it always could
 * @return array handle => stored search type
 */
function formulize_columnSearchTypes($cols, $screen, $includeScreenColumnsNotShown=false) {
	$searchTypes = array();
	foreach((array) $cols as $col) {
		$searchTypes[$col] = formulize_defaultSearchTypeForColumn($col);
	}
	if($screen AND is_array($screen->getVar('advanceview'))) {
		foreach($screen->getVar('advanceview') as $avData) {
			if(isset($searchTypes[$avData[0]]) OR $includeScreenColumnsNotShown) {
				$searchTypes[$avData[0]] = isset($avData[3]) ? $avData[3] : 'Box';
			}
		}
	}
	return $searchTypes;
}

// create a multi filter, which is the Search box: see formulize_buildQSSearchBox()
function formulize_buildQSFilterMulti($handle, $search_text, $fid=0, $submitScript='showLoading();') {
	return formulize_buildQSSearchBox($handle, $search_text, $fid, $submitScript);
}

/**
 * THIS FUNCTION CREATES THE HTML FOR A SEARCH BOX
 *
 * A box to type a search term into, which searches the column the way the type-only search box does, with everything the
 * search parser understands (=Jim, Big AND Small, {TODAY} and so on). As someone types, filterpopovers.js shows the
 * values that match, fetched from formulize_xhr_responder.php, and any number of them can be picked instead. Picked
 * values replace the typed term as the search, written as one set of OR'd conditions, ORSET<n>:, the way the checkbox
 * filters write them.
 *
 * The page holds no list of values, only the ones already picked, with their labels, so the box costs nothing to
 * draw however many values the column has.
 *
 * @param string $handle The handle of the column
 * @param string $search_text The search in effect on the column
 * @param int $fid The form a metadata field belongs to
 * @param string $submitScript The JavaScript that submits the search: showLoading() in a list, the form's own submit elsewhere
 * @param string $placeholder Optional. Text the box shows until something is typed in it
 * @return string HTML markup
 */
function formulize_buildQSSearchBox($handle, $search_text, $fid=0, $submitScript='showLoading();', $placeholder='') {
	global $myts, $xoopsUser;
	$search_text = undoAllHTMLChars((string) $search_text);
	// the older form of a set, ORSET1x, read as ORSET1:x, as buildFilter() does
	$search_text = preg_replace('/ORSET(\d)(?=[^:\d])/', 'ORSET$1:', $search_text);

	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$elementObject = isMetaDataField($handle) ? false : $element_handler->get($handle);
	if(!$elementObject AND !isMetaDataField($handle)) {
		return '';
	}
	// values in an element that can hold several of them are matched within the field, so they have no equals sign
	$operator = ($elementObject AND $elementObject->canHaveMultipleValues) ? '' : '=';
	$orset = 'ORSET'.formulize_nextOrsetNumber().':';

	// the values picked already, if the search in effect is a set of them
	$picked = array();
	$typed = $search_text;
	if(substr($search_text, 0, 5) == 'ORSET' AND substr($search_text, -2) == '//') {
		$typed = '';
		$pickedValues = array();
		$containsValues = array();
		foreach(explode('//', substr($search_text, 0, -2)) as $part) {
			if(preg_match('/^ORSET\d+:(.*)$/s', $part, $matches)) {
				$value = $matches[1];
				// {BLANK} is always written with an equals sign, other values with this element's operator, except the
				// ones matched as contained in the field (see formulize_getQuickSearchOptions()), which have none
				if(substr($value, 0, 1) == '=' AND ($operator == '=' OR $value == '={BLANK}')) {
					$value = substr($value, 1);
				} elseif($operator == '=') {
					$containsValues[$value] = true;
				}
				$pickedValues[] = $value;
			}
		}
		$labels = array();
		if(in_array('{BLANK}', $pickedValues, true)) {
			$labels['{BLANK}'] = _SHOW_BLANKS;
		}
		$otherValues = array_diff($pickedValues, array('{BLANK}'));
		if($otherValues) {
			$found = formulize_getQuickSearchOptions($handle, $fid, onlyValues: $otherValues);
			foreach($found['options'] as $option) {
				$labels[$option['value']] = $option['label'];
			}
		}
		foreach($pickedValues as $value) {
			$pickedValue = array('value' => $value, 'label' => isset($labels[$value]) ? $labels[$value] : $value);
			if(isset($containsValues[$value])) {
				$pickedValue['contains'] = true;
			}
			$picked[] = $pickedValue;
		}
	}

	$uid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;
	$optionsUrl = XOOPS_URL.'/modules/formulize/formulize_xhr_responder.php?uid='.$uid.'&op=get_quicksearch_options&handle='.urlencode($handle).'&fid='.intval($fid);
	// the values in this page's address that the column's conditions use, so the values fetched follow the same conditions
	if($addressValues = formulize_addressValuesForFilterOptions($elementObject)) {
		$optionsUrl .= '&'.http_build_query(array('address' => $addressValues));
	}
	// in a list, only the values in the entries it's showing, see formulize_listEntriesSQLForColumn(). The values fetched as
	// someone types are limited the same way, through a token for the query, which stays on the server
	$entryIdsSQL = formulize_listEntriesSQLForColumn($handle);
	if($entryIdsSQL AND $entriesToken = formulize_listEntriesTokenForColumn($handle, ($elementObject ? $elementObject->getVar('id_form') : $fid), $entryIdsSQL)) {
		$optionsUrl .= '&entries='.$entriesToken;
	}
	$headings = getHeaders(array($handle));
	$columnName = trans(strip_tags((string) ($headings[$handle] ?? $handle)));
	// the first values the column has, so the list is there as soon as the box is opened; only typing asks for others
	$initialOptions = formulize_getQuickSearchOptions($handle, $fid, '', formulize_searchBoxOptionLimit(), entryIdsSQL: $entryIdsSQL);
	$attributes = array(
		'data-options-url' => $optionsUrl,
		'data-orset' => $orset,
		'data-operator' => $operator,
		'data-picked' => json_encode($picked),
		'data-options' => json_encode($initialOptions['options']),
		'data-more' => $initialOptions['more'] ? '1' : '',
		'data-limit' => formulize_searchBoxOptionLimit(),
		'data-all-label' => _formulize_QSF_DefaultText,
		'data-blank-label' => _SHOW_BLANKS,
	);
	$attributeMarkup = '';
	foreach($attributes as $name=>$value) {
		$attributeMarkup .= " $name=\"".htmlspecialchars((string) $value)."\"";
	}
	// The box people type in carries the search under the column's name, search_<handle>, the same as the type-only
	// search box, so it works as one even without filterpopovers.js. It is the same kind of input as that box,
	// with no class of its own to style it, so each theme draws it the way it draws that box. When values are picked, the hidden field carries them
	// under that name instead, and the box has none, so what is typed then only narrows the values to pick from.
	$fieldName = 'search_'.htmlspecialchars($handle);
	$hiddenName = $picked ? " name='$fieldName'" : "";
	$boxName = $picked ? "" : " name='$fieldName'";
	return "<div class='formulize-searchbox' data-name='$fieldName'$attributeMarkup>"
		."<input type='hidden'$hiddenName class='formulize-searchbox-value' value=\"".($picked ? $myts->htmlSpecialChars($search_text) : "")."\">"
		."<input type='text'$boxName class='formulize-searchbox-input' enterkeyhint='search' autocomplete='off'".($placeholder ? " placeholder=\"".htmlspecialchars($placeholder)."\"" : "")." aria-label=\"".htmlspecialchars(sprintf(_formulize_SEARCHBOX_LABEL, $columnName))."\" value=\"".$myts->htmlSpecialChars($typed)."\">"
		."<input type='button' class='formulize-filter-apply' style='display: none' value='"._formulize_SUBMITTEXT."' onclick=\"".htmlspecialchars($submitScript)."\">"
		."</div>\n";
}

// THIS FUNCTION CREATES THE QUICKFILTER BOXES
// multi returns a checkbox set, not dropdown
function formulize_buildQSFilter($handle, $search_text, $multi=false, $negativeFilter = false, $fid=0) {

    if(substr($search_text, 0, 1) == "{" AND substr($search_text, -1) == "}") {
        $requestKeyToUse = substr($search_text,1,-1);
        $filterValue = convertVariableSearchToLiteral($search_text, $requestKeyToUse); // returns updated value, or false to kill value, or true to do nothing
        if(!is_bool($filterValue)) {
            $search_text = $filterValue;
        } elseif($filterValue === false) {
            $search_text = '';
        }
    }
    formulize_benchmark("start of building filter");
    $elementMetaData = formulize_getElementMetaData($handle, true); // true means this is a handle
    // metadata fields (creation_uid, mod_uid, etc.) have no element row, so pass the handle itself
    // as the identifier and let buildFilter source the options from the metadata field
    $id = isMetaDataField($handle) ? $handle : $elementMetaData['ele_id'];
    $qsfparts = explode("_", $search_text);
    $search_term = strstr($search_text, "_") ? $qsfparts[1] : $search_text;
    if(substr($search_term, 0, 1)=="!" AND substr($search_term, -1) == "!") {
      $search_term = substr($search_term, 1, -1); // cut off any hidden filter values that might be present
    }
    // only the values in the entries the list is showing, see formulize_listEntriesSQLForColumn()
    $filterHTML = buildFilter("search_".$handle, $id, _formulize_QSF_DefaultText, "{listofentries}", $search_term, false, 0, 0, false, $multi, $negativeFilter, $fid, formulize_listEntriesSQLForColumn($handle));
    return $filterHTML;

}

// THIS FUNCTION CREATES THE HTML FOR A DATE RANGE FILTER
function formulize_buildDateRangeFilter($handle, $search_text) {
		$search_text = ($search_text === "" AND isset($_POST['search_'.$handle])) ? $_POST['search_'.$handle] : $search_text;
    if(formulize_handleIsDateColumn($handle)) {
						$search_text = htmlspecialchars_decode($search_text);
						$search_text_parts = explode('//', $search_text);
						if(count($search_text_parts) == 2) {
							$startText = $search_text_parts[0] ? strtotime(parseUserAndToday(substr($search_text_parts[0], 2))) : "";
              $endText = $search_text_parts[1] ? strtotime(parseUserAndToday(substr($search_text_parts[1], 2))) : "";
						} elseif(substr($search_text, 0, 2) == '>=') { // we only have start text
							$startText = strtotime(parseUserAndToday(substr($search_text, 2)));
              $endText = "";
						} elseif(substr($search_text, 0, 2) == '<=') { // we only have end text
							$startText = "";
              $endText = strtotime(parseUserAndToday(substr($search_text, 2)));
						} else { // we have some plain initial text
							$startText = $search_text ? strtotime(parseUserAndToday($search_text)) : "";
							$endText = $startText;
						}
            include_once XOOPS_ROOT_PATH . "/class/xoopsformloader.php";
            $startDateElement = new XoopsFormTextDateSelect ('', 'formulize_daterange_sta_'.$handle, 15, $startText);
            $endDateElement = new XoopsFormTextDateSelect ('', 'formulize_daterange_end_'.$handle, 15, $endText);

            static $js;
            if($js) { // only need to include this code once!
                $js = "";
            } else {
                                $js = "<script type='text/javascript'>
                if (typeof jQuery == 'undefined') {
                        var head = document.getElementsByTagName('head')[0];
                        script = document.createElement('script');
                        script.id = 'jQuery';
                        script.type = 'text/javascript';
                        script.src = '".XOOPS_URL."/modules/formulize/libraries/jquery/jquery-1.4.2.min.js';
                        head.appendChild(script);
                }
                $().click(function() {
                    $('.formulize_daterange').change();
                });
                // As the dates change, they go into the search, and the range is put the right way round: a From with
                // no To, or a From after To, carries To along to it, and a To before From brings From back to it.
                // A date picked from the calendar or stepped with the arrow keys is a whole date, so that happens at
                // once. Typing passes through dates nobody meant, though: changing October to November by typing 1
                // then 1 passes through January, and browsers report each one. So after a key that types into the
                // date, the range waits until typing pauses for a second, about when browsers take a part of a date
                // as finished themselves, or until the box is left, whichever comes first. A year under 1000 is left
                // alone, as one still being typed or mistyped.
                // This script is only printed once, after the first date range on the page, so the handlers go on
                // the document, where they hear every date range, including ones further down the page.
                var formulizeDateRangeSearch = function(handle) {
                    var start = $('#formulize_daterange_sta_'+handle).val();
                    var end = $('#formulize_daterange_end_'+handle).val() == '"._DATE_DEFAULT."' ? '' : $('#formulize_daterange_end_'+handle).val();
										start = start ? '>='+start : '';
										end = end ? '<='+end : '';
										var connector = (start && end) ? '//' : '';
                    $('#formulize_hidden_daterange_'+handle).val(start+connector+end);
                    $('#formulize_daterange_button_'+handle).show(200);
                };
                var formulizeDateRangeOrder = function(box) {
                    clearTimeout(box.formulizeOrderTimer);
                    var id = new String(box.id);
                    var handle = id.substr(24);
                    var isStart = id.substr(0, 24) == 'formulize_daterange_sta_';
                    var startBox = $('#formulize_daterange_sta_'+handle);
                    var endBox = $('#formulize_daterange_end_'+handle);
                    var start = startBox.val();
                    var end = endBox.val() == '"._DATE_DEFAULT."' ? '' : endBox.val();
                    var whole = function(date) { return date && parseInt(date.substr(0, 4), 10) >= 1000; };
                    var moved;
                    if(isStart && whole(start) && (!end || (whole(end) && start > end))) {
                        moved = endBox.val(start)[0];
                    } else if(!isStart && whole(end) && whole(start) && end < start) {
                        moved = startBox.val(end)[0];
                    } else {
                        return;
                    }
                    // the moved box reports its change too, so the search, and anything else listening, hears about it
                    moved.dispatchEvent(new Event('change', { bubbles: true }));
                };
                var formulizeDateRangeChange = function() {
                    var box = this;
                    formulizeDateRangeSearch(new String(box.id).substr(24));
                    clearTimeout(box.formulizeOrderTimer);
                    if(box.formulizeTyping) {
                        box.formulizeTyping = false;
                        box.formulizeOrderTimer = setTimeout(function() { formulizeDateRangeOrder(box); }, 1000);
                    } else {
                        formulizeDateRangeOrder(box);
                    }
                };
                // keys that type into a date (digits, letters for month names, deleting) mark the change they make as
                // typing; arrow keys step to whole dates, and the mouse picks them
                var formulizeDateRangeKey = function(event) {
                    var key = (event.originalEvent && event.originalEvent.key) ? event.originalEvent.key : '';
                    this.formulizeTyping = (key.length == 1 || key == 'Backspace' || key == 'Delete');
                };
                var formulizeDateRangePoint = function() {
                    this.formulizeTyping = false;
                };
                var formulizeDateRangeLeave = function() {
                    formulizeDateRangeOrder(this);
                };
                var formulizeDateRangeBoxes = \"[id^='formulize_daterange_sta_'],[id^='formulize_daterange_end_']\";
                if($.fn.on) {
                    $(document).on('change', formulizeDateRangeBoxes, formulizeDateRangeChange);
                    $(document).on('keydown', formulizeDateRangeBoxes, formulizeDateRangeKey);
                    $(document).on('mousedown', formulizeDateRangeBoxes, formulizeDateRangePoint);
                    $(document).on('focusout', formulizeDateRangeBoxes, formulizeDateRangeLeave);
                } else { // jQuery before 1.7
                    $(document).delegate(formulizeDateRangeBoxes, 'change', formulizeDateRangeChange);
                    $(document).delegate(formulizeDateRangeBoxes, 'keydown', formulizeDateRangeKey);
                    $(document).delegate(formulizeDateRangeBoxes, 'mousedown', formulizeDateRangePoint);
                    $(document).delegate(formulizeDateRangeBoxes, 'focusout', formulizeDateRangeLeave);
                }
                </script>";
            }
            // each label wraps its date, so clicking the word focuses the date. formulize.css puts the word beside the date when there's room, and above it when there isn't
            return "<div class='formulize-daterange'>\n<label class='formulize-daterange-field'><span>"._formulize_FROM."</span>".$startDateElement->render()."</label>\n<label class='formulize-daterange-field'><span>"._formulize_TO."</span>".$endDateElement->render()."</label>\n<input type=button style='display: none;' id='formulize_daterange_button_".$handle."' class='formulize-small-button formulize-filter-apply' name=qdrGoButton value='" . _formulize_SUBMITTEXT . "' onclick=\"javascript:showLoading();\"></input>\n<input type='hidden' id='formulize_hidden_daterange_".$handle."' name='search_".$handle."' value='".htmlspecialchars($search_text)."' ></input></div>\n$js";
    }
    return "";
}

/**
 * THIS FUNCTION CREATES THE HTML FOR A MONTH SELECTION FILTER
 *
 * A dropdown of whole months. Picking one puts a YYYY-MM search term in the column's search box, which the search
 * parser already reads as "any date in that month", so nothing downstream needs to know this control exists.
 *
 * The months on offer are worked out in the searching user's own timezone, so someone on the other side of the
 * dateline from the server does not see the wrong month at the top of the list.
 *
 * @param string $handle The handle of the column the filter is for
 * @param string $search_text The current contents of the column's search box
 * @param bool $rollingTwelveMonths True for the current month and the eleven before it, false for the months of the current calendar year
 * @return string HTML markup for the dropdown, or an empty string when the column does not hold dates
 */
function formulize_buildMonthSelectionFilter($handle, $search_text, $rollingTwelveMonths=false) {
    $search_text = ($search_text === "" AND isset($_POST['search_'.$handle])) ? $_POST['search_'.$handle] : $search_text;
    if(!formulize_handleIsDateColumn($handle)) {
        return "";
    }
    $userNow = time() + formulize_getUserUTCOffsetSecs();
    $currentYear = (int) date('Y', $userNow);
    $currentMonth = (int) date('n', $userNow);
    $months = array(); // each entry is array(year, month)
    if($rollingTwelveMonths) { // the current month first, then backwards to the month after it a year ago
        $year = $currentYear;
        $month = $currentMonth;
        for($i=0; $i<12; $i++) {
            $months[] = array($year, $month);
            if(--$month < 1) {
                $month = 12;
                $year--;
            }
        }
    } else { // January to December of the year the user is currently in
        for($month=1; $month<=12; $month++) {
            $months[] = array($currentYear, $month);
        }
    }
    $selected = trim(htmlspecialchars_decode((string) $search_text));
    $options = "<option value=''>"._formulize_QSF_DefaultText."</option>\n";
    foreach($months as list($year, $month)) {
        $value = sprintf('%04d-%02d', $year, $month);
        $monthNameConstant = '_formulize_CAL_MONTH_'.sprintf('%02d', $month);
        $label = defined($monthNameConstant) ? constant($monthNameConstant) : date('F', mktime(0, 0, 0, $month, 1, $year));
        $options .= "<option value=\"$value\"".($selected === $value ? " selected" : "").">".htmlspecialchars($label.' '.$year)."</option>\n";
    }
    return "<select name=\"search_$handle\" id=\"search_$handle\" onchange='javascript:showLoading();'>\n$options</select>\n";
}

// THIS FUNCTION RETURNS THE ELEMENT HANDLE AND FORM ALIAS IN THE CURRENT GETDATA QUERY, WHEN GIVEN THE ELEMENT ID NUMBER
function getCalcHandleAndFidAlias($id, $fid) {
  if($id == "uid") { $id = "creation_uid"; }
  if($id == "proxyid") { $id = "mod_uid"; }
  if($id == "creation_date") { $id = "mod_datetime"; }
  if($id == "mod_date") { $id = "mod_datetime"; }
	if(formulizeDataHandler::isMetadataField($id)) {
		return array(0=>$id, 1=>"main", 2=>$fid);
  }
  if($id == "creator_email") {
		return array(0=>"email", 1=>"usertable", 2=>"xoopsusertable"); // special handlefid so we can pickup e-mail field correctly, this flag is used to construct the allowed/excluded statements correctly.
  }
  $elementMetaData = formulize_getElementMetaData($id, false);
  $handle = $elementMetaData['ele_handle'];
  $handleFid = $elementMetaData['id_form'];
  if($handleFid == $fid) {
	  $handleFidAlias = "main";
  } else {
	  $handleFidAlias = array_keys($GLOBALS['formulize_linkformidsForCalcs'], $handleFid); // position of this form in the linking relationships is important for identifying which form alias to use
	  $handleFidAlias = "f".$handleFidAlias[0];
  }
  return array(0=>$handle, 1=>$handleFidAlias, 2=>$handleFid);
}


//THIS FUNCTION PERFORMS THE REQUESTED CALCULATIONS, AND RETURNS AN html FORMATTED CHUNK FOR DISPLAY ON THE SCREEN
// note: cols is elementids!!
function performCalcs($cols, $calcs, $blanks, $grouping, $frid, $fid)  {

  // determine which fields have which calculations and exculsion options
  // calculations that are simple, with the same exclusion options, can be done in the same query
  // percentage distribution is not simple, nor is percentile calculation (part of averages), nor is mode (part of averages), but all others are simple and can be done in one query

  global $xoopsDB;
  $masterResults = array();
  $masterResultsRaw = array(); // not all avg values, and no per values are stored here, because the formatting of them is very complex and we haven't needed them raw yet
  $blankSettings = array();
  $groupingSettings = array();
  $groupingValues = array();
  $baseQuery = $GLOBALS['formulize_queryForCalcs'];
  $oneSideBaseQuery = $GLOBALS['formulize_queryForOneSideCalcs'];

  if($frid) {
	$framework_handler =& xoops_getmodulehandler('frameworks', 'formulize');
	$frameworkObject = $framework_handler->get($frid);
  }

  $form_handler = xoops_getmodulehandler('forms', 'formulize');
  $element_handler = xoops_getmodulehandler('elements', 'formulize');

  for($i=0;$i<count((array) $cols);$i++) {
	// convert to element handle from element id
	list($handle, $fidAlias, $handleFid) = getCalcHandleAndFidAlias($cols[$i], $fid); // returns ELEMENT handles for use in query
	$handleFormObject = $form_handler->get($handleFid);

	// get the exclude and grouping values for this column
	$excludes = explode(",", $blanks[$i]);
	$groupings = explode(",", $grouping[$i]);

	// need to properly handle "other" values

	// build the select statement
	foreach(explode(",", $calcs[$i]) as $cid=>$calc) {

	  // set the base query to use:
	  // if this calculation is being done on a field that is on the other none main form in a relationship, then we need to use a special version of the baseQuery that includes the join
	  if($frid) {
        list($side, $onMainForm) = $frameworkObject->whatSideIsHandleOn($cols[$i], $fid);
		if($side == "one" AND $onMainForm) {
		  $thisBaseQuery = $oneSideBaseQuery; // isolates the one side form, which we need to do in this case, see comment in extract.php, definite issues if calcs are done on "many" side of a one-to-many relationship?
		} else {
		  $thisBaseQuery = $baseQuery;
		}
	  } else {
		$thisBaseQuery = $baseQuery;
	  }

	// figure out if the field is encrypted, and setup the calcElement accordingly
    $calcElement = "$fidAlias.`$handle`";
	if($calcElementObject = $element_handler->get($handle)) {
        $calcElementMetaData = formulize_getElementMetaData($handle, true);
        if(isset($calcElementMetaData['ele_encrypt']) AND $calcElementMetaData['ele_encrypt']) {
        	$calcElement = "AES_DECRYPT($fidAlias.`$handle`, ".formulize_aesKeySQL().")";
        }
	}

	// figure out the group by clause (grouping is expressed as element ids right now)
	//$groupings[$cid] .= "!@^%*17461!@^%*9402";
	$theseGroupings = explode("!@^%*", $groupings[$cid]);
	$groupByClause = "";
	$outerGroupingSelect = "";
	$innerGroupingSelect = "";
	$outerGroupingSelectAvgCount = "";
	$innerGroupingSelectAvgCount = "";
	$start = true;
	$allGroupings = array();
	foreach($theseGroupings as $thisGrouping) {
	  if($thisGrouping == "none" OR $thisGrouping == "") { continue; }
	  list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);
	  // need to add awareness of encryption in here
	  if($start) {
		$start = false;
	  } else {
		$groupByClause .= ", ";
	  }
	  $allGroupings[] = "`$galias$ghandle`";
	  $groupByClause .= "`$galias$ghandle`";
	  // grouping by who made or last modified the entry is done on the user's name, not their id
	  $innerGroupingSelect .= ", ".calcGroupingSQL($ghandle, $galias)." as `inner$galias$ghandle`";
	  $innerGroupingSelectAvgCount .= ", ".calcGroupingSQL($ghandle, $galias)." as `inner$galias$ghandle`";
	  $outerGroupingSelect .= ", `inner$galias$ghandle` as `$galias$ghandle`";
	  $outerGroupingSelectAvgCount .= ", `inner$galias$ghandle` as `$galias$ghandle`";
	}

	// figure out what to ask for for this calculation
	switch($calc) {
	  case "sum":
		$select = "SELECT sum(tempElement) as `$fidAlias$handle` $outerGroupingSelect FROM (SELECT distinct($fidAlias.`entry_id`), $calcElement as tempElement $innerGroupingSelect";
		break;
	  case "min":
		$select = "SELECT min(tempElement) as `$fidAlias$handle` $outerGroupingSelect FROM (SELECT distinct($fidAlias.`entry_id`), $calcElement as tempElement $innerGroupingSelect";
		break;
	  case "max":
		$select = "SELECT max(tempElement) as `$fidAlias$handle` $outerGroupingSelect FROM (SELECT distinct($fidAlias.`entry_id`), $calcElement as tempElement $innerGroupingSelect";
		break;
	  case "count":
		$select = "SELECT count(tempElement) as `count$fidAlias$handle`, count(distinct(tempElement)) as `distinct$fidAlias$handle` $outerGroupingSelect FROM (SELECT distinct($fidAlias.`entry_id`), $calcElement as tempElement $innerGroupingSelect";
		break;
	  case "avg":
		$select = "SELECT avg(tempElement) as `avg$fidAlias$handle`, std(tempElement) as `std$fidAlias$handle` $outerGroupingSelect FROM (SELECT distinct($fidAlias.`entry_id`), $calcElement as tempElement $innerGroupingSelect";
		$selectAvgCount = "SELECT tempElement as `$fidAlias$handle`, count(tempElement) as `avgcount$fidAlias$handle` $outerGroupingSelectAvgCount FROM (SELECT distinct($fidAlias.`entry_id`), $calcElement as tempElement $innerGroupingSelectAvgCount";
		break;
	  case "per":
		$select = "SELECT tempElement as `$fidAlias$handle`, count(tempElement) as `percount$fidAlias$handle` $outerGroupingSelect, entry_id FROM (SELECT distinct($fidAlias.`entry_id`) as entry_id, $calcElement as tempElement $innerGroupingSelect";
		include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php"; // need a function here later on
		break;
	  default:

		break;
	}

	// figure out the special where clause conditions that need to be added for this calculation
	list($allowedValues, $excludedValues) = calcParseBlanksSetting($excludes[$cid]);

    if($calcElementObject) {
			$numericDataType = $calcElementObject->hasNumericDataType();
    } else {
			if(formulizeDataHandler::isMetadataField($handle)) {
					$numericDataType = false;
			} else {
					print "Error: could not determine datatype for element '$handle'<br>";
			}
    }

	$allowedWhere = "";
	if(count((array) $allowedValues)>0) {
	  $start = true;
	  foreach($allowedValues as $value) {
		if($start) {
		  $allowedWhereConjunction = " AND (";
		  $start = false;
		} else {
		  $allowedWhereConjunction = " OR ";
		}
		if($value === "{BLANK}") {
		  $allowedWhere .= " $allowedWhereConjunction ($calcElement='' OR $calcElement IS NULL)";
		} else {
		  $value = parseUserAndToday($value); // translate {USER} and {TODAY} into literals
		  if(is_numeric($value) AND $numericDataType) {
			$allowedWhere .= " $allowedWhereConjunction $calcElement=".formulize_db_escape($value);
		  } else {
			$allowedWhere .= " $allowedWhereConjunction $calcElement='".formulize_db_escape($value)."'";
		  }
		}
	  }
	  if($allowedWhere) {
		$allowedWhere .= ")";
		// replace any LEFT JOIN on this form in the query with an INNER JOIN, since there are now search criteria for this form
		if($handleFid =="xoopsusertable") {
		  $replacementTable = DBPRE . "users";
		} else {
		  $replacementTable = DBPRE . "formulize_".$handleFormObject->getVar('form_handle');
		}
		$thisBaseQuery = str_replace("LEFT JOIN " . $replacementTable. " AS", "INNER JOIN " . $replacementTable. " AS", $thisBaseQuery);
	  }
	}

	$excludedWhere = "";
	if(count((array) $excludedValues)>0) {
	  $start = true;
	  foreach($excludedValues as $value) {
		if($start) {
		  $excludedWhereConjunction = " AND (";
		  $start = false;
		} else {
		  $excludedWhereConjunction = " AND ";
		}
		if($value === "{BLANK}") {
		  $excludedWhere .= " $excludedWhereConjunction ($calcElement!='' AND $calcElement IS NOT NULL)";
		} else {
		  $value = parseUserAndToday($value); // translate {USER} and {TODAY} into literals
		  if(is_numeric($value) AND $numericDataType) {
			$excludedWhere .= " $excludedWhereConjunction $calcElement!='".formulize_db_escape($value)."'";
		  } else {
			$excludedWhere .= " $excludedWhereConjunction $calcElement!='".formulize_db_escape($value)."'";
		  }
		}
	  }
	  if($excludedWhere) {
		$excludedWhere .= ")";
		if($handleFid =="xoopsusertable") {
		  $replacementTable = DBPRE . "users";
		} else {
		  $replacementTable = DBPRE . "formulize_".$handleFormObject->getVar('form_handle');
		}
		// replace any LEFT JOIN on this form in the query with an INNER JOIN, since there are now search criteria for this form
		$thisBaseQuery = str_replace("LEFT JOIN " . $replacementTable. " AS", "INNER JOIN " . $replacementTable. " AS", $thisBaseQuery);
	  }
	}

	// setup group by clause and order by clause
	$orderByClause = "";
	$groupByClauseMode = "";
	if($groupByClause) {
	  if($calc == "avg") {
		$groupByClauseMode = " GROUP BY `$fidAlias$handle`, ".$groupByClause;
		$groupByClause = " GROUP BY ".$groupByClause;
	  } elseif($calc == "per") {
		$orderByClause = " ORDER BY $groupByClause, `percount$fidAlias$handle` DESC";
		$groupByClause = " GROUP BY `$fidAlias$handle`, ".$groupByClause;
      } elseif($calc == "count") {
        $orderByClause = " ORDER BY `count$fidAlias$handle` DESC";
        $groupByClause = " GROUP BY ".$groupByClause;
      } elseif($calc == "sum") {
        $orderByClause = " ORDER BY `$fidAlias$handle` DESC";
        $groupByClause = " GROUP BY ".$groupByClause;
	  } else {
		$groupByClause = " GROUP BY ".$groupByClause;
	  }
	} elseif($calc == "avg") {
	  $groupByClauseMode = " GROUP BY `$fidAlias$handle`";
	} elseif($calc == "per") {
	  $groupByClause = " GROUP BY `$fidAlias$handle`, entry_id";
	  $orderByClause = " ORDER BY `percount$fidAlias$handle` DESC";
	}

	// do the query
	$calcResult = array();
	$calcResultSQL = "$select $thisBaseQuery $allowedWhere $excludedWhere) as tempQuery $groupByClause $orderByClause ";
	global $xoopsUser;
	$calcResultRes = $xoopsDB->query($calcResultSQL);
	while($calcResultArray = $xoopsDB->fetchArray($calcResultRes)) {
	  $calcResult[] = $calcResultArray;
	}

	// package up the result into the results array that gets passed to the output function that dumps data to screen (suitable for templating at a later date)
	$blankSettings[$cols[$i]][$calc] = $excludes[$cid];
	$groupingSettings[$cols[$i]][$calc] = $groupings[$cid];
	$groupingValues[$cols[$i]][$calc] = array(); // this is an array to store

	if($calc == "per") {
	  $groupCounts = array();
	  $indivCounts = array();
	  $perindexer = -1;
	}

	foreach($calcResult as $calcId=>$thisResult) { // this needs to be moved inside or lower down in order to support two level grouping?

		switch($calc) {
		  case "sum":
		foreach($theseGroupings as $gid=>$thisGrouping) {
		  if($thisGrouping != "none" AND $thisGrouping != "") {
			list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);
			$groupingValues[$cols[$i]][$calc][$calcId][] = convertRawValuesToRealValues($thisResult["$galias$ghandle"], $ghandle, true);
		  }
		}
		$masterResultsRaw[$cols[$i]][$calc][$calcId]['sum'] = $thisResult["$fidAlias$handle"];
		$masterResults[$cols[$i]][$calc][$calcId] = _formulize_DE_CALC_SUM . ": ".formulize_numberFormat($thisResult["$fidAlias$handle"], $handle);
		break;
		  case "min":
		foreach($theseGroupings as $gid=>$thisGrouping) {
		  if($thisGrouping != "none" AND $thisGrouping != "") {
			list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);

			$groupingValues[$cols[$i]][$calc][$calcId][] = convertRawValuesToRealValues($thisResult["$galias$ghandle"], $handle, true);
		  }
		}
		$masterResults[$cols[$i]][$calc][$calcId] = _formulize_DE_CALC_MIN . ": ".calcDisplayValue($thisResult["$fidAlias$handle"], $handle);
        $masterResultsRaw[$cols[$i]][$calc][$calcId]['min'] = $thisResult["$fidAlias$handle"];
		break;
		  case "max":
		foreach($theseGroupings as $gid=>$thisGrouping) {
		  if($thisGrouping != "none" AND $thisGrouping != "") {
			list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);
			$groupingValues[$cols[$i]][$calc][$calcId][] = convertRawValuesToRealValues($thisResult["$galias$ghandle"], $handle, true);
		  }
		}
		$masterResults[$cols[$i]][$calc][$calcId] = _formulize_DE_CALC_MAX . ": ".calcDisplayValue($thisResult["$fidAlias$handle"], $handle);
        $masterResultsRaw[$cols[$i]][$calc][$calcId]['max'] = $thisResult["$fidAlias$handle"];
		break;
		  case "count":
		foreach($theseGroupings as $gid=>$thisGrouping) {
		  if($thisGrouping != "none" AND $thisGrouping != "") {
			list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);
			$groupingValues[$cols[$i]][$calc][$calcId][] = convertRawValuesToRealValues($thisResult["$galias$ghandle"], $ghandle, true);
		  }
		}
        $masterResultsRaw[$cols[$i]][$calc][$calcId]['count'] = $thisResult["count$fidAlias$handle"];
        $masterResultsRaw[$cols[$i]][$calc][$calcId]['countunique'] = $thisResult["distinct$fidAlias$handle"];
		$masterResults[$cols[$i]][$calc][$calcId] = _formulize_DE_CALC_NUMENTRIES . ": ".$thisResult["count$fidAlias$handle"]."<br>"._formulize_DE_CALC_NUMUNIQUE . ": " .$thisResult["distinct$fidAlias$handle"];
		break;
		  case "avg":
		foreach($theseGroupings as $gid=>$thisGrouping) {
		  if($thisGrouping != "none" AND $thisGrouping != "") {
			list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);
			$groupingValues[$cols[$i]][$calc][$calcId][] = convertRawValuesToRealValues($thisResult["$galias$ghandle"], $ghandle, true);
		  }
		}
		$masterResults[$cols[$i]][$calc][$calcId] =  _formulize_DE_CALC_MEAN . ": ".formulize_numberFormat($thisResult["avg$fidAlias$handle"], $handle)."<br>" . _formulize_DE_CALC_STD . ": ".formulize_numberFormat($thisResult["std$fidAlias$handle"], $handle)."<br><br>";
        $masterResultsRaw[$cols[$i]][$calc][$calcId]['avg'] = $thisResult["avg$fidAlias$handle"];
        $masterResultsRaw[$cols[$i]][$calc][$calcId]['avgstd'] = $thisResult["std$fidAlias$handle"];
		break;
		  case "per":
		$groupingWhere = array();
		$groupingValuesFound = array();
		foreach($theseGroupings as $gid=>$thisGrouping) {
		  if($thisGrouping != "none" AND $thisGrouping != "") {
			list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);
			//print $thisResult["$galias$ghandle"] . "<br>";
			// compare what the groups were made on (calcGroupingSQL), which for the user columns is the name
			// and not the id in the column, or no entry would be found to be in the group
			$groupingSQL = calcGroupingSQL($ghandle, $galias);
			if($thisResult["$galias$ghandle"] == "") {
			  $groupingWhere[] = "($groupingSQL = '' OR $groupingSQL IS NULL)";
			  $groupingValuesFound[] = _formulize_BLANK_KEYWORD;
			} else {
			  $groupingWhere[] = "$groupingSQL = '".formulize_db_escape($thisResult["$galias$ghandle"])."'";
			  $groupingValuesFound[] = $thisResult["$galias$ghandle"];
			}
		  }
		}
		if(count((array) $groupingWhere)>0) {
		  $groupingWhere = "AND (".implode(" AND ", $groupingWhere).")";
		} else {
		  $groupingWhere = "";
		}
		if(!isset($groupCounts[$groupingWhere])) { // need to figure out the total count for this grouping setting
		  $perindexer++;
		  $groupingValues[$cols[$i]][$calc][$perindexer] = convertRawValuesToRealValues($groupingValuesFound, $ghandle, true);
		  $countSQL = "SELECT count(tempElement) as `count$fidAlias$handle` FROM (SELECT distinct($fidAlias.`entry_id`), $fidAlias.`$handle` as tempElement $thisBaseQuery $allowedWhere $excludedWhere $groupingWhere) as tempQuery";
		  //print "$countSQL<br>";
		  $countRes = $xoopsDB->query($countSQL);
		  $countArray = $xoopsDB->fetchArray($countRes);
		  $countValue = $countArray["count$fidAlias$handle"];
		  $indexerToUse = $perindexer;
		  $groupCounts[$groupingWhere]['countValue'] = $countValue;
		  $groupCounts[$groupingWhere]['indexerToUse'] = $indexerToUse;
		  $start = true;
		} else {
		  $indexerToUse = $groupCounts[$groupingWhere]['indexerToUse'];
		  $countValue = $groupCounts[$groupingWhere]['countValue'];
		}
		// need to figure out the individual counts of the constituent parts of this result
		if(strstr($thisResult["$fidAlias$handle"], "*=+*:")) {
		  $rawIndivValues = explode("*=+*:", $thisResult["$fidAlias$handle"]);
		  array_shift($rawIndivValues); // current convention is to have the separator at the beginning of the string, so the exploded array will have a blank value at the beginning
		} elseif($linkedMetaData = formulize_isLinkedElement($cols[$i])) {
            $rawIndivValues = prepValues($thisResult["$fidAlias$handle"], $handle, $thisResult['entry_id']);
		} else {
		  $rawIndivValues = array(0=>$thisResult["$fidAlias$handle"]);
		}
		foreach($rawIndivValues as $thisIndivValue) {
			$thisIndivCountKey = trans(calcValuePlusText($thisIndivValue, $handle, $cols[$i], $calc, $indexerToUse));
			if(!isset($indivCounts[$cols[$i]][$calc][$indexerToUse][$thisIndivCountKey])) {
				$indivCounts[$cols[$i]][$calc][$indexerToUse][$thisIndivCountKey] = 0;
			}
			if(!isset($groupCounts[$groupingWhere]['responseCountValue'])) {
				$groupCounts[$groupingWhere]['responseCountValue'] = 0;
			}
		  $indivCounts[$cols[$i]][$calc][$indexerToUse][$thisIndivCountKey] += $thisResult["percount$fidAlias$handle"]; // add this count to the total count for this particular item
		  $groupCounts[$groupingWhere]['responseCountValue'] += $thisResult["percount$fidAlias$handle"]; // add this count to the total count for all items
		}
		break;
		}

	}

	if($calc=="avg") { // then do some extra stuff for the more complicated calculations
	  // work out the mode...
	  $modeCounts = array();
	  $modeQuery = "$selectAvgCount $thisBaseQuery $allowedWhere $excludedWhere ) as tempQuery $groupByClauseMode ORDER BY ";
	  if(count((array) $allGroupings)>0) {
		$modeQuery .= implode(", ",$allGroupings) . ", ";
	  }
	  $modeQuery .= "avgcount$fidAlias$handle DESC";
	  //print "$modeQuery<br>";
	  $modeRes = $xoopsDB->query($modeQuery);
	  $foundModeValue = array();
	  $modeIndexer = 0;
	  while($modeData = $xoopsDB->fetchArray($modeRes)) {
		$foundValues = "";
		$modeCountsTemp = array();
		foreach($theseGroupings as $gid=>$thisGrouping) {
		  if($thisGrouping != "none" AND $thisGrouping != "") {
		list($ghandle, $galias) = getCalcHandleAndFidAlias($thisGrouping, $fid);
		$foundValues .= $modeData["$galias$ghandle"]."xyz";
		$modeCountsTemp[$modeData["$galias$ghandle"]] = calcGroupingSQL($ghandle, $galias); // what the groups were made on, as above
		  }
		}
		if(!isset($foundModeValue[$foundValues])) { // this is a new combination
		  $foundModeValue[$foundValues] = true;
		  if($foundValues) {
		$modeCounts[$modeIndexer] = $modeCountsTemp;
		  } else {
		$modeCounts[$modeIndexer]['none'] = 'none';
		  }
		  $masterResults[$cols[$i]][$calc][$modeIndexer] .= "REPLACE WITH MEDIAN"._formulize_DE_CALC_MODE . ": ".calcDisplayValue($modeData["$fidAlias$handle"], $handle);
		  $modeIndexer++;
		}
	  }
	  // work out the percentiles including median
	  // calculating percentiles logic based on formula described here: http://onlinestatbook.com/chapter1/percentiles.html
	  // modeGrouping is the value that we are grouping by, modeHandle is the field to look for that value in
	  foreach($modeCounts as $thisGid=>$thisModeGrouping) {
		$groupingWhere = "";
		foreach($thisModeGrouping as $modeGrouping=>$modeHandle) {
		  // first we need to get the full count for this group of results
		  // need to convert grouping values into the where clause for the percentile calculations
		  $groupingWhere .= $modeHandle === 'none' ? "" : " AND ($modeHandle = '".formulize_db_escape($modeGrouping)."')";
		}
		$countSQL = "SELECT count(tempElement) as `count$fidAlias$handle` FROM (SELECT distinct($fidAlias.`entry_id`), $fidAlias.`$handle` as tempElement $thisBaseQuery $allowedWhere $excludedWhere $groupingWhere) as tempQuery";
		//print "<br>$countSQL<br>";
		$countRes = $xoopsDB->query($countSQL);
		$countArray = $xoopsDB->fetchArray($countRes);
		$countValue = $countArray["count$fidAlias$handle"];
		$per25Limit = floor(($countValue+1)/4);
		$per25Fraction = (($countValue+1)/4)-$per25Limit;
		$per25Limit = $per25Limit-1; // since Limit statements interpret rank orders as starting from 0, must subtract 1
		$per25Size = ($countValue+1) % 4 == 0 ? 1 : 2;
		$per75Limit = floor((($countValue+1)*3)/4);
		$per75Fraction = ((($countValue+1)*3)/4)-$per75Limit;
		$per75Limit = $per75Limit-1; // since Limit statements interpret rank orders as starting from 0, must subtract 1
		$per75Size = $per25Size;
		$per50Limit = floor(($countValue+1)/2);
		$per50Fraction = (($countValue+1)/2)-$per50Limit;
		$per50Limit = $per50Limit-1; // since Limit statements interpret rank orders as starting from 0, must subtract 1
		$per50Size = ($countValue+1) % 2 == 0 ? 1 : 2;
		$per25SQL = "SELECT distinct($fidAlias.`entry_id`), $fidAlias.`$handle` as `$fidAlias$handle` $thisBaseQuery $allowedWhere $excludedWhere $groupingWhere ORDER BY $fidAlias$handle LIMIT $per25Limit,$per25Size";
		//print "$per25SQL<Br><Br>";
		$per75SQL = "SELECT distinct($fidAlias.`entry_id`), $fidAlias.`$handle` as `$fidAlias$handle` $thisBaseQuery $allowedWhere $excludedWhere $groupingWhere ORDER BY $fidAlias$handle LIMIT $per75Limit,$per75Size";
		//print "$per75SQL<Br><Br>";
		$per50SQL = "SELECT distinct($fidAlias.`entry_id`), $fidAlias.`$handle` as `$fidAlias$handle` $thisBaseQuery $allowedWhere $excludedWhere $groupingWhere ORDER BY $fidAlias$handle LIMIT $per50Limit,$per50Size";
		//print "$per50SQL<Br><Br>";
		$per25Res = $xoopsDB->query($per25SQL);
		$per75Res = $xoopsDB->query($per75SQL);
		$per50Res = $xoopsDB->query($per50SQL);
		$allPerResults = _formulize_DE_CALC_MEDIAN25.": ";
		$per25Results = "";
		$per75Results = "";
		$per50Results = "";
		$start = true;
		$perPair = array();
		while($per25Array = $xoopsDB->fetchArray($per25Res)) {
		$perPair[] = $per25Array["$fidAlias$handle"];
		if(!$start) { $per25Results .= ", "; }
		$start = false;
		$per25Results .= calcDisplayValue($per25Array["$fidAlias$handle"], $handle);
		}
		if(count((array) $perPair) < 2) {
		  $allPerResults .= $per25Results;
		} elseif($perPair[0] != $perPair[1] AND (!is_numeric($perPair[0]) OR !is_numeric($perPair[1]) OR calcHandleHoldsUserIds($handle))) { // two different values that are text or users, not numbers: there is nothing part way between them, so show them both
		  $allPerResults .= $per25Results;
		} elseif($perPair[0] != $perPair[1]) { // we have multiple values at the median/percentile point, so figure out the weighted average
		  $allPerResults .= formulize_numberFormat(($per25Fraction * ($perPair[1]-$perPair[0])) + $perPair[0], $handle, "", 2) . " ($per25Results)";
		} else { // multiple, equal values at median/percentile point
		  $allPerResults .= calcDisplayValue($perPair[0], $handle);
		}
		$allPerResults .= "<br>";
		$allPerResults .= _formulize_DE_CALC_MEDIAN.": ";
		$start = true;
		$perPair = array();
		while($per50Array = $xoopsDB->fetchArray($per50Res)) {
		$perPair[] = $per50Array["$fidAlias$handle"];
		if(!$start) { $per50Results .= ", "; }
		$start = false;
		$per50Results .= calcDisplayValue($per50Array["$fidAlias$handle"], $handle);
		}
		if(count((array) $perPair) < 2) {
		  $allPerResults .= $per50Results;
		} elseif($perPair[0] != $perPair[1] AND (!is_numeric($perPair[0]) OR !is_numeric($perPair[1]) OR calcHandleHoldsUserIds($handle))) { // two different values that are text or users, not numbers: there is nothing part way between them, so show them both
		  $allPerResults .= $per50Results;
		} elseif($perPair[0] != $perPair[1]) { // we have multiple values at the median/percentile point, so figure out the average
		  $allPerResults .= formulize_numberFormat(($per50Fraction * ($perPair[1]-$perPair[0])) + $perPair[0], $handle, "", 2) . " ($per50Results)";
		} else { // multiple, equal values at median/percentile point
		  $allPerResults .= calcDisplayValue($perPair[0], $handle);
		}
		$allPerResults .= "<br>";
		$allPerResults .= _formulize_DE_CALC_MEDIAN75.": ";
		$start = true;
		$perPair = array();
		while($per75Array = $xoopsDB->fetchArray($per75Res)) {
		$perPair[] = $per75Array["$fidAlias$handle"];
		if(!$start) { $per75Results .= ", "; }
		$start = false;
		$per75Results .= calcDisplayValue($per75Array["$fidAlias$handle"], $handle);
		}
		if(count((array) $perPair) < 2) {
		  $allPerResults .= $per75Results;
		} elseif($perPair[0] != $perPair[1] AND (!is_numeric($perPair[0]) OR !is_numeric($perPair[1]) OR calcHandleHoldsUserIds($handle))) { // two different values that are text or users, not numbers: there is nothing part way between them, so show them both
		  $allPerResults .= $per75Results;
		} elseif($perPair[0] != $perPair[1]) { // we have multiple values at the median/percential point, so figure out the average
		  $allPerResults .= formulize_numberFormat(($per75Fraction * ($perPair[1]-$perPair[0])) + $perPair[0], $handle, "", 2) . " ($per75Results)";
		} else { // multiple, equal values at median/percentile point
		  $allPerResults .= calcDisplayValue($perPair[0], $handle);
		}
		$allPerResults .= "<br><br>";
		//print $medianResults."<br><br>";
		$masterResults[$cols[$i]][$calc][$thisGid] = str_replace("REPLACE WITH MEDIAN", $allPerResults, $masterResults[$cols[$i]][$calc][$thisGid]);

	  }
	} elseif($calc=="per") { // output the percentage breakdowns, since we'll be done counting everything we need now
	  foreach($groupCounts as $groupCountData) {
		$start = true;
		if($groupCountData['countValue'] == $groupCountData['responseCountValue'] AND $start) {
		  $typeout = "<table class='fz-table fz-w-auto'>\n<thead><tr><th scope='col'>" . _formulize_DE_PER_ITEM . "</th><th scope='col' class='fz-text-end'>" . _formulize_DE_PER_COUNT . "</th><th scope='col' class='fz-text-end'>" . _formulize_DE_PER_PERCENT . "</th></tr></thead>\n<tbody>\n";
		} else {
		  $typeout = "<table class='fz-table fz-w-auto'>\n<thead><tr><th scope='col'>" . _formulize_DE_PER_ITEM . "</th><th scope='col' class='fz-text-end'>" . _formulize_DE_PER_COUNT . "</th><th scope='col' class='fz-text-end'>" . _formulize_DE_PER_PERCENTRESPONSES . "</th><th scope='col' class='fz-text-end'>" . _formulize_DE_PER_PERCENTENTRIES . "</th></tr></thead>\n<tbody>\n";
		}
		// replace the indivText with a corresponding name, if we have any on file
		$nameReplacementMap = array();
		if(isset($GLOBALS['formulize_fullNameUserNameCalculationReplacementList'][$cols[$i]][$calc][$groupCountData['indexerToUse']]) AND $start) {
		  global $xoopsDB;
		  $nameType = $GLOBALS['formulize_fullNameUserNameCalculationReplacementList'][$cols[$i]][$calc][$groupCountData['indexerToUse']]['nametype'];
		  $userIDs = $GLOBALS['formulize_fullNameUserNameCalculationReplacementList'][$cols[$i]][$calc][$groupCountData['indexerToUse']]['values'];
		  // get a list of all the names and uids that we're dealing with
		  $nameReplacementSQL = "SELECT $nameType, uid FROM ".$xoopsDB->prefix("users") . " WHERE uid IN (". implode(", ", $userIDs). ")";
		  $nameReplacementRes = $xoopsDB->query($nameReplacementSQL);
		  while($nameReplacementArray = $xoopsDB->fetchArray($nameReplacementRes)) {
		// map the uid and name values we found, so we can sub them in lower down when needed
		$nameReplacementMap[$nameReplacementArray['uid']] = $nameReplacementArray[$nameType];
		  }
		}
		$start = false;
		arsort($indivCounts[$cols[$i]][$calc][$groupCountData['indexerToUse']]);
		foreach($indivCounts[$cols[$i]][$calc][$groupCountData['indexerToUse']] as $indivText=>$indivTotal) {
		  if(count((array) $nameReplacementMap)>0) { $indivText = $nameReplacementMap[$indivText]; } // swap in a name for this user, if applicable
		  if($groupCountData['countValue'] == $groupCountData['responseCountValue']) {
		$typeout .= "<tr><td>$indivText</td><td class='fz-text-end fz-tabular-nums'>$indivTotal</td><td class='fz-text-end fz-tabular-nums'>".($groupCountData['countValue'] ? round(($indivTotal/$groupCountData['countValue'])*100,2) : '-')."%</td></tr>\n";
		  } else {
		$typeout .= "<tr><td>$indivText</td><td class='fz-text-end fz-tabular-nums'>$indivTotal</td><td class='fz-text-end fz-tabular-nums'>".round(($indivTotal/$groupCountData['responseCountValue'])*100,2)."%</td><td class='fz-text-end fz-tabular-nums'>".($groupCountData['countValue'] ? round(($indivTotal/$groupCountData['countValue'])*100,2) : '-')."%</td></tr>\n";
		  }
		}
		// the totals, in the table's foot
		if($groupCountData['countValue'] == $groupCountData['responseCountValue']) {
		  $typeout .= "</tbody>\n<tfoot><tr><td class='fz-font-semibold'>" . _formulize_DE_PER_TOTAL . "</td><td class='fz-text-end fz-tabular-nums fz-font-semibold'>".($groupCountData['countValue'] ? $groupCountData['countValue'] : '-')."</td><td class='fz-text-end fz-tabular-nums fz-font-semibold'>100%</td></tr></tfoot>\n</table>\n";
		} else {
		  $typeout .= "</tbody>\n<tfoot><tr><td class='fz-font-semibold'>" . _formulize_DE_PER_TOTAL . "</td><td class='fz-text-end fz-tabular-nums fz-font-semibold'>".$groupCountData['responseCountValue']. " " ._formulize_DE_PER_TOTALRESPONSES."<br>".$groupCountData['countValue']. " " ._formulize_DE_PER_TOTALENTRIES."</td><td class='fz-text-end fz-tabular-nums fz-font-semibold'>100%</td><td class='fz-text-end fz-tabular-nums fz-font-semibold'>" .($groupCountData['countValue'] ? round($groupCountData['responseCountValue']/$groupCountData['countValue'], 2) : '-'). " " . _formulize_DE_PER_RESPONSESPERENTRY . "</td></tr></tfoot>\n</table>";
		}
		$masterResults[$cols[$i]][$calc][$groupCountData['indexerToUse']] = $typeout;
	  }
	}
	}
  }
  /*print "<br><br>";
  print_r($masterResults);
  print "<br><br>";
  print_r($groupingValues);*/
	$to_return[0] = $masterResults;
	$to_return[1] = $blankSettings;
	$to_return[2] = $groupingSettings;
	$to_return[3] = $groupingValues;
	$to_return[4] = $masterResultsRaw;
	return $to_return;
}

// this function converts raw values from the database to their actual values users should see
// currently handles linked selectboxes and multiple values fields (listboxes and checkboxes)
// this could be made into a replacement for the prepvalues function in the extract.php file that does the same kind of thing when preparing a dataset
// returnFlat is a flag to cause multiple values to be returned as comma separated strings
// value can be an array, and if so, an array will be passed
function convertRawValuesToRealValues($value, $handle, $returnFlat=false) {

  if(!is_array($value)) {
		$value = array(0=>$value);
		$arrayWasPassedIn = false;
	} else {
		$arrayWasPassedIn = true;
	}
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$thisElement = $element_handler->get($handle);
	if(!is_object($thisElement)) {
		if($arrayWasPassedIn) {
			return $value;
		} else {
			return $value[0];
		}
	}
	$ele_value = $thisElement->getVar('ele_value');
	$isLinkedSelectBox = false;
	$isNamesList = false;
	if(is_array($ele_value)) {
		if(isset($ele_value[2])) {
			if($thisElement->isLinked) {
				$isLinkedSelectBox = true;
				$linkedMetaData = formulize_isLinkedElement($thisElement->getVar('ele_id'));
			} elseif(isset($ele_value[2]["{FULLNAMES}"]) OR isset($ele_value[2]["{USERNAMES}"]))  {
				$isNamesList = isset($ele_value[2]["{FULLNAMES}"]) ? 'name' : 'uname';
			}
		}
	}
	$allRealValuesNames = array();
	foreach($value as $thisValue) {
		if($isLinkedSelectBox) {
			// convert the pointers for the linked selectbox values, to their source values
			$sourceMeta = formulize_linkedSourceParts($linkedMetaData[2]);
			$data_handler = new formulizeDataHandler($sourceMeta[0]);
			$realValues = $data_handler->findAllValuesForEntries($sourceMeta[1], explode(",",trim($thisValue, ",")), true); // trim opening and closing commas and split by comma into an array, final true causes values to be prepped for display to users
			// findAllValuesForEntries method returns an array, so convert to a single value
			if(is_array($realValues) AND $returnFlat) {
				$realValues = implode(", ", $realValues);
			}
			$allRealValues[] = $realValues;
		} elseif(strstr($thisValue, "*=+*:")) {
			$allRealValues[] = str_replace("*=+*:", ", ", ltrim($thisValue, "*=+*:")); // replace the separator with commas between values
		} elseif($isNamesList) {
			$allRealValuesNames[] = $thisValue;
		} else {
			$allRealValues[] = $thisValue;
		}
	}
	if(count((array) $allRealValuesNames) > 0) {
		// convert all uids found into names with only one query
		$user_handler = xoops_gethandler('user');
		$criteria = new CriteriaCompo();
		foreach($allRealValuesNames as $thisUid) {
			if(is_numeric($thisUid)) {
				$criteria->add(new Criteria('uid', intval($thisUid)), 'OR');
			}
		}
		$users = $user_handler->getObjects($criteria, true); // true causes key of returned array to be uids
		foreach($allRealValuesNames as $thisUid) {
			if(is_numeric($thisUid) AND isset($users[$thisUid])) {
                if(!$nameToUse = $users[$thisUid]->getVar($isNamesList)) {
                    $nameToUse = $users[$thisUid]->getVar('uname');
                }
                $allRealValues[] = $nameToUse;
			} else {
				$allRealValues[] = _formulize_BLANK_KEYWORD;
			}
		}
	}
	if($arrayWasPassedIn) {
		return $allRealValues;
	} else {
		return $allRealValues[0];
	}


}

// THIS FUNCTION READS THE BLANKS SETTING AND RETURNS A LIST OF VALUES THAT ARE ALLOWED AND A LIST OF VALUES THAT ARE NOT ALLOWED
function calcParseBlanksSetting($setting) {
	$allowed = array();
	$excluded = array();
	switch($setting) {
		case "onlyblanks";
			$allowed[] = "{BLANK}";
			$allowed[] = 0;
			break;
		case "noblanks";
			$excluded[] = "{BLANK}";
			$excluded[] = 0;
			break;
		case "justnoblanks";
			$excluded[] = "{BLANK}";
			break;
		case "justnozeros";
			$excluded[] = 0;
			break;
		case "all";
			break;
		default: // only thing left is custom
			$setting = explode(",",substr(str_replace("!@^%*", ",", $setting),6)); // replace back the commas and remove the word custom from the front, and explode it into an array
			foreach($setting as $thisSetting) {
				// does it have ! at the front, which is the "not" indicator
				if(substr($thisSetting,0,1)=="!") {
				$allowed[] = formulize_db_escape(substr($thisSetting,1));
				} else {
					$excluded[] = formulize_db_escape($thisSetting);
				}
			}
			break;
	}
	$to_return = array(0=>$allowed,1=>$excluded);
	return $to_return;
}


// Whether a column that calculations can be done on holds user ids: who made the entry, or who last modified it.
// uid and proxyid are the old names of those columns.
function calcHandleHoldsUserIds($handle) {
	return in_array($handle, array("creation_uid", "mod_uid", "uid", "proxyid"), true);
}

// The name to show for a user in the results of a calculation, in place of their id: their full name, or their
// username when they have no full name. That is the name results are grouped by too (see calcGroupingSQL).
// Nothing for no value at all, which is what a calculation over no entries gives.
function calcUserName($uid) {
	static $names = array();
	if($uid === null OR $uid === "") {
		return "";
	}
	if(!isset($names[$uid])) {
		$member_handler = xoops_gethandler('member');
		$names[$uid] = _FORM_ANON_USER;
		if($userObject = $member_handler->getUser(intval($uid))) {
			$names[$uid] = $userObject->getVar('name') ? $userObject->getVar('name') : $userObject->getVar('uname');
		}
	}
	return $names[$uid];
}

// A value from a column, as the results of a calculation show it: the user's name where the column holds
// user ids, and otherwise the value with the number formatting of its element.
function calcDisplayValue($value, $handle) {
	return calcHandleHoldsUserIds($handle) ? calcUserName($value) : formulize_numberFormat($value, $handle);
}

// The SQL for the value that results are grouped by, from a column: the column itself, or for the columns that
// hold a user id, that user's name. The name is what the groups are made on, so it is also what has to be
// compared when a query picks out the entries of one group.
function calcGroupingSQL($ghandle, $galias) {
	if($ghandle == "creation_uid" OR $ghandle == "mod_uid") {
		return "(SELECT CASE usertable.name WHEN '' THEN usertable.uname ELSE usertable.name END FROM ". DBPRE."users as usertable WHERE usertable.uid = ".$galias.".`".$ghandle."`)";
	}
	// an encrypted field is grouped by its decrypted values, so each group is labelled with the value people typed rather than what's stored
	$groupingMetaData = isMetaDataField($ghandle) ? array() : formulize_getElementMetaData($ghandle, true);
	if(!empty($groupingMetaData['ele_encrypt'])) {
		return "AES_DECRYPT($galias.`$ghandle`, ".formulize_aesKeySQL().")";
	}
	return "$galias.`$ghandle`";
}

// THIS FUNCTION TAKES THE VALUE AND THE HANDLE AND FIGURES OUT WHAT THE VALUE PLUS UITEXT WOULD BE
// This is only used when determining the item values for percentage breakdown calculations
function calcValuePlusText($value, $handle, $col, $calc, $groupingValue) {

  // the user columns are metadata fields too, so they have to be caught before the rest of those are passed over
  if(calcHandleHoldsUserIds($handle)) {
	return calcUserName($value);
  }
	if(formulizeDataHandler::isMetadataField($handle)) {
  	return $value;
  }
  if($handle == "email" AND strstr($value, "@")) { // creator e-mail metadata field will be treated as having handle "email" in the calculation SQL, so we need this special condition
	return $value;
  }
  $id = formulize_getIdFromElementHandle($handle);
  $element_handler =& xoops_getmodulehandler('elements', 'formulize');
  $element = $element_handler->get($id);
  // check for fullnames/usernames and handle those
  $ele_type = $element->getVar('ele_type');
  if(anySelectElementType($ele_type)) {
	$ele_value = $element->getVar('ele_value');
	if(is_array($ele_value[2]) AND (key($ele_value[2]) === "{USERNAMES}" OR key($ele_value[2]) === "{FULLNAMES}")) {
	  if(!isset($GLOBALS['formulize_fullNameUserNameCalculationReplacementList'][$col][$calc][$groupingValue])) {
		$GLOBALS['formulize_fullNameUserNameCalculationReplacementList'][$col][$calc][$groupingValue]['nametype'] = key($ele_value[2]) === "{USERNAMES}" ? "uname" : "name";
	  }
	  $GLOBALS['formulize_fullNameUserNameCalculationReplacementList'][$col][$calc][$groupingValue]['values'][] = $value; // flag the value for replacement later
	  return $value;
	}
  }
  $uitexts = $element->getVar('ele_uitext');
  $value = formulize_handleRandomAndDateText(formulize_swapUIText($value, $uitexts));
  if(substr($value, 0, 6)=="{OTHER") { $value = _formulize_OPT_OTHER; }
  // yn elements (and any custom types based on them) store 1/2 codes, so let the element class
  // convert the stored code into the Yes/No text users should see, via prepareDataForDataset
  if(elementTypeIsOrExtends($element, 'yn')) {
		$ynTypeHandler = xoops_getmodulehandler($element->getVar('ele_type')."Element", "formulize");
		$value = $ynTypeHandler->prepareDataForDataset($value, $handle, 0);
  }
  return $value;
}


//THIS FUNCTION TAKES A MASTER RESULT SET AND DRAWS IT ON THE SCREEN
// old notes:
// calc_cols is the columns requested (separated by / -- ele_id for each, also metadata is indicated with uid, proxyid, creation_date, mod_date)
// calc_calcs is the calcs for each column, columns separated by / and calcs for a column separated by ,. possible calcs are sum, avg, min, max, count, per
// calc_blanks is the blank setting for each calculation, setup the same way as the calcs, possible settings are all,  noblanks, onlyblanks
// calc_grouping is the grouping option.  same format as calcs.  possible values are ele_ids or the uid, proxyid, creation_date and mod_date metadata terms
function printResults($masterResults, $blankSettings, $groupingSettings, $groupingValues, $masterResultsRaw, $filename="", $title="") {

	$output = "";
	foreach($masterResults as $elementId=>$calcs) {
		$output .= "<tr><td class='head formulize-calc-heading' colspan=2>\n";
		$output .= printSmart(trans(getCalcHandleText($elementId)), 100);
		$output .= "\n</td></tr>\n";
		foreach($calcs as $calc=>$groups) {
			$countGroups = count((array) $groups);
			$rowspan = ($countGroups > 1 AND $calc != "count" AND $calc != "sum") ? $countGroups : 1;
		$output .= "<tr><td class=even rowspan=$rowspan>\n"; // start of row with calculation results (possibly first row among many)
			switch($calc) {
				case "sum":
					$calc_name = _formulize_DE_CALC_SUM;
					break;
				case "avg":
					$calc_name = _formulize_DE_CALC_AVG;
					break;
				case "min":
					$calc_name = _formulize_DE_CALC_MIN;
					break;
				case "max":
					$calc_name = _formulize_DE_CALC_MAX;
					break;
				case "count":
					$calc_name = _formulize_DE_CALC_COUNT;
					break;
				case "per":
					$calc_name = _formulize_DE_CALC_PER;
					break;
			}
			$output .= "<div class='fz-stack fz-gap-1'>\n<p><b>$calc_name</b></p>\n";
			switch($blankSettings[$elementId][$calc]) {
				case "all":
					$bsetting = _formulize_DE_INCLBLANKS;
					break;
				case "noblanks":
					$bsetting = _formulize_DE_EXCLBLANKS;
					break;
				case "onlyblanks":
					$bsetting = _formulize_DE_INCLONLYBLANKS;
					break;
				case "justnoblanks":
					$bsetting = _formulize_DE_EXCLONLYBLANKS;
					break;
				case "justnozeros":
					$bsetting =_formulize_DE_EXCLONLYZEROS;
					break;
				default: // must be custom
					$bsetting = _formulize_DE_EXCLCUSTOM;
					$setting = explode(",",substr(str_replace("!@^%*", ",", $blankSettings[$elementId][$calc]),6)); // replace back the commas and remove the word custom from the front, and explode it into an array
					$start = 1;
					foreach($setting as $thissetting) {
						if(!$start) {
							$bsetting .= ", ";
						}
						$start = 0;
						if(substr($thissetting,0,1)=="!") {
							$notText = strtolower(_formulize_NOT) ." ";
							$thissetting = substr($thissetting,1);
						} else {
							$notText = "";
						}
						$bsetting .= $notText.$thissetting;
					}
					break;
			}
			$output .= "<p class='formulize_blank_setting fz-text-muted'>$bsetting</p>\n</div>\n</td>\n";

			// The results are Formulize UI tables and lists, inside the rows that the list templates and
			// the downloaded file both wrap in a table of their own. count-total, count-unique and
			// sum-total are kept on every cell of a figure, so one of them can be hidden with a line of CSS.

			// start of right hand column for calculation results
			if($calc == "count") {
				$output .= "<td class=odd>\n"; // start of cell with calculations results

				if($countGroups > 1) {
						$theseGroupSettings = explode("!@^%*", $groupingSettings[$elementId][$calc]);
						$firstGroupSettingText = printSmart(trans(getCalcHandleText($theseGroupSettings[0], true)),150);

						$output .= "<table class='fz-table fz-w-auto formulize-calc-results'><thead><tr><th scope='col'>$firstGroupSettingText</th><th scope='col' class='count-total fz-text-end'>"._formulize_DE_CALC_NUMENTRIES."</th><th scope='col' class='count-unique fz-text-end'>"._formulize_DE_CALC_NUMUNIQUE."</th></tr></thead>\n<tbody>\n";

						$totalCount = 0;
						$totalUnique = 0;
						foreach($masterResultsRaw[$elementId][$calc] as $group=>$rawResult) {
								foreach($theseGroupSettings as $id=>$thisGroupSetting) {
										if($thisGroupSetting === "none") { continue; }
										$elementMetaData = formulize_getElementMetaData($thisGroupSetting, false);
										$groupText = formulize_handleRandomAndDateText(formulize_swapUIText($groupingValues[$elementId][$calc][$group][$id], unserialize($elementMetaData['ele_uitext'])));
										if(calcHandleHoldsUserIds($thisGroupSetting) AND ($groupText == "" OR $groupText == _formulize_BLANK_KEYWORD)) { $groupText = _FORM_ANON_USER; } // entries made by no user: anonymous ones
										$output .= "<tr><td>".printSmart(trans($groupText),150)."</td><td class='count-total fz-text-end fz-tabular-nums'>".$rawResult['count']."</td><td class='count-unique fz-text-end fz-tabular-nums'>".$rawResult['countunique']."</td></tr>\n";
										$totalCount += $rawResult['count'];
										$totalUnique += $rawResult['countunique'];
								}
						}

						$output .= "</tbody>\n<tfoot><tr><td class='fz-font-semibold'>"._formulize_DE_CALC_GRANDTOTAL."</td><td class='count-total fz-text-end fz-tabular-nums fz-font-semibold'>$totalCount</td><td class='count-unique fz-text-end fz-tabular-nums fz-font-semibold'>$totalUnique</td></tr></tfoot>\n";
						$output .= "</table>";
				} else {
						$rawResult = $masterResultsRaw[$elementId][$calc][0];
						$output .= "<dl class='fz-dl formulize-calc-results'><div class='count-total'><dt>"._formulize_DE_CALC_NUMENTRIES."</dt><dd class='fz-tabular-nums'>".$rawResult['count']."</dd></div><div class='count-unique'><dt>"._formulize_DE_CALC_NUMUNIQUE."</dt><dd class='fz-tabular-nums'>".$rawResult['countunique']."</dd></div></dl>\n";
				}

				$output .= "</td></tr>"; // end of the main row, and the specific cell with the calculations results

			} elseif($calc == "sum") {
				$output .= "<td class=odd>\n"; // start of cell with calculations results
				$handle = convertElementIdsToElementHandles($elementId); // returns an array, since it might be passed multiple values
				$handle = $handle[0];
				if($countGroups > 1) {

					$theseGroupSettings = explode("!@^%*", $groupingSettings[$elementId][$calc]);
					$firstGroupSettingText = printSmart(trans(getCalcHandleText($theseGroupSettings[0], true)),150);

					$output .= "<table class='fz-table fz-w-auto formulize-calc-results'><thead><tr><th scope='col'>$firstGroupSettingText</th><th scope='col' class='sum-total fz-text-end'>"._formulize_DE_CALC_SUM."</th></tr></thead>\n<tbody>\n";
					$totalSum = 0;
					foreach($masterResultsRaw[$elementId][$calc] as $group=>$rawResult) {
							foreach($theseGroupSettings as $id=>$thisGroupSetting) {
									if($thisGroupSetting === "none") { continue; }
									$elementMetaData = formulize_getElementMetaData($thisGroupSetting, false);
									$groupText = formulize_handleRandomAndDateText(formulize_swapUIText($groupingValues[$elementId][$calc][$group][$id], unserialize($elementMetaData['ele_uitext'])));
									if(calcHandleHoldsUserIds($thisGroupSetting) AND ($groupText == "" OR $groupText == _formulize_BLANK_KEYWORD)) { $groupText = _FORM_ANON_USER; } // entries made by no user: anonymous ones
									$output .= "<tr><td>".printSmart(trans($groupText),150)."</td><td class='sum-total fz-text-end fz-tabular-nums'>".formulize_numberFormat($rawResult['sum'],$handle)."</td></tr>\n";
									$totalSum += $rawResult['sum'];
							}
					}

					$output .= "</tbody>\n<tfoot><tr><td class='fz-font-semibold'>"._formulize_DE_CALC_GRANDTOTAL."</td><td class='sum-total fz-text-end fz-tabular-nums fz-font-semibold'>".formulize_numberFormat($totalSum,$handle)."</td></tr></tfoot>\n";
					$output .= "</table>";

				} else {
					$rawResult = $masterResultsRaw[$elementId][$calc][0];
					$output .= "<dl class='fz-dl formulize-calc-results'><div class='sum-total'><dt>"._formulize_DE_CALC_SUM."</dt><dd class='fz-tabular-nums'>".formulize_numberFormat($rawResult['sum'],$handle)."</dd></div></dl>\n";
				}
				$output .= "</td></tr>"; // end of the main row, and the specific cell with the calculations results

			} else {
	  $start = 1;
		foreach($groups as $group=>$result) {
		//foreach($result as $resultID=>$thisResult) {
		  if(!$start) { $output .= "<tr>\n"; }
		  $start=0;
		  $output .= "<td class=odd>\n<div class='fz-stack fz-gap-2'>\n";
		  // the heading for this group of results, when the results are grouped
			$groupHeading = "";
			foreach(explode("!@^%*", $groupingSettings[$elementId][$calc]) as $id=>$thisGroupSetting) {
			  if($thisGroupSetting === "none") { continue; }
			  if($groupHeading) {
				$groupHeading .= "<br>\n";
			  }
			  $elementMetaData = formulize_getElementMetaData($thisGroupSetting, false);
			  $groupText = formulize_handleRandomAndDateText(formulize_swapUIText($groupingValues[$elementId][$calc][$group][$id], unserialize($elementMetaData['ele_uitext'])));
			  if(calcHandleHoldsUserIds($thisGroupSetting) AND ($groupText == "" OR $groupText == _formulize_BLANK_KEYWORD)) { $groupText = _FORM_ANON_USER; } // entries made by no user: anonymous ones
			  $groupHeading .= printSmart(trans(getCalcHandleText($thisGroupSetting, true)),150) . ": " . printSmart(trans($groupText),150) . "\n";
			}
			if($groupHeading) {
				$output .= "<p><b>".$groupHeading."</b></p>\n";
			}
		  // a table for the percentage breakdown (made in performCalcs), and lines of text for the others
		  $output .= "<div class='formulize-calc-results'>$result</div>\n";
		  $output .= "</div>\n</td></tr>\n";
		//}
		}
	}
  }
  }
	print $output;
	// addition of calculation download, August 22 2006
	if($filename) {
		// get the current CSS values for head, even and odd
		global $xoopsConfig;
		$head = "";
		$odd = "";
		$even = "";
	formulize_benchmark("before reading stylesheet");
		if(file_exists(XOOPS_ROOT_PATH . "/themes/" . $xoopsConfig['theme_set'] . "/style.css")) {
			if( !class_exists('csstidy') ) {
				// use supplied csstidy in parent if one exists...
				if(file_exists(XOOPS_ROOT_PATH . "/plugins/csstidy/class.csstidy.php")) {
					include_once XOOPS_ROOT_PATH . "/plugins/csstidy/class.csstidy.php";
				} else {
					include_once XOOPS_ROOT_PATH . "/modules/formulize/class/class.csstidy.php";
				}
			}
			$css = new csstidy();
			$css->set_cfg('merge_selectors',0);
			$css->parse_from_url(XOOPS_ROOT_PATH . "/themes/" . $xoopsConfig['theme_set'] . "/style.css");
			$parsed_css = $css->css;
			// parsed_css seems to have only one key when looking at the default template...key is the number of styles?
			foreach($parsed_css as $thiscss) {
				$head = isset($thiscss['.head']['background-color']) ? $thiscss['.head']['background-color'] : (isset($thiscss['.head']['background']) ? $thiscss['.head']['background'] : "");
				$even = isset($thiscss['.even']['background-color']) ? $thiscss['.even']['background-color'] : (isset($thiscss['.even']['background']) ? $thiscss['.even']['background'] : "");
				$odd = isset($thiscss['.odd']['background-color']) ? $thiscss['.odd']['background-color'] : (isset($thiscss['.odd']['background']) ? $thiscss['.odd']['background'] : "");
			}
		}
	formulize_benchmark("after reading stylesheet");
		unset($css);
		// if we couldn't find any values, use these:
		$head = $head ? $head : "#c2cdd6";
		$even = $even ? $even : "#dee3e7";
		$odd = $odd ? $odd : "#E9E9E9";

		// create the file
	formulize_benchmark("before creating file");
		$outputfile = "<HTML>
<head>
<meta charset='UTF-8'>
<meta name=\"generator\" content=\"Formulize -- form creation and data management\" />
<title>" . _formulize_DE_EXPORTCALC_TITLE . " '".trans($title)."'</title>
<link rel=\"stylesheet\" type=\"text/css\" href=\"" . XOOPS_URL . formulize_uiStylesheetPath() . "\" />
<style type=\"text/css\">
.outer {border: 1px solid silver;}
.head { background-color: $head; padding: 5px; font-weight: bold; }
.even { background-color: $even; padding: 5px; }
.odd { background-color: $odd; padding: 5px; }
body {color: black; background: white; margin-top: 30px; margin-bottom: 30px; margin-left: 30px; margin-right: 30px; padding: 0; font-family: Verdana, Arial, Helvetica, sans-serif; font-size: 10pt;}
td { vertical-align: top; }
</style>
</head>
<body>
<h1>" . _formulize_DE_EXPORTCALC_TITLE . " '".trans($title)."'</h1>
<table class=outer>
$output
</table>
</body>
</html>";
		// output the file
		$wpath = XOOPS_ROOT_PATH . SPREADSHEET_EXPORT_FOLDER . undoAllHTMLChars($filename);
		$exportfile = fopen($wpath, "w");
		fwrite ($exportfile, $outputfile);
		fclose ($exportfile);
	}
	formulize_benchmark("after creating file");
}

/**
 * THIS FUNCTION CREATES THE HTML FOR A TIME RANGE FILTER
 *
 * Two times, From and To, in the browser's own time boxes, and a hidden field named for the column, search_<handle>, that carries
 * the search: >=from//<=to, or just one of the two. Either can be {NOW}, give or take some minutes, ie: {NOW+60}, which the search
 * works out when it runs, so a saved or reloaded list keeps meaning "the next hour". A From later than To goes past midnight, ie:
 * from 10pm to 2am, which the search reads as after the From or before the To (see formulize_timeRangeAcrossMidnight).
 *
 * In a list's search cell, filterpopovers.js puts it in a popover, with shortcuts. Anywhere else, such as in a template, the times
 * go into the search as they're changed, and the filter's own button submits it.
 *
 * @param string $handle The handle of the column
 * @param string $search_text The search in effect on the column
 * @return string HTML markup, or nothing if the column doesn't hold times
 */
function formulize_buildTimeRangeFilter($handle, $search_text) {
	$search_text = ($search_text === "" AND isset($_POST['search_'.$handle])) ? $_POST['search_'.$handle] : $search_text;
	if(!formulize_handleIsTimeColumn($handle)) {
		return "";
	}
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$elementObject = $element_handler->get($handle);
	$timeTypeHandler = xoops_getmodulehandler($elementObject->getVar('ele_type').'Element', 'formulize');
	$timeFormats = $timeTypeHandler->getTimeFormatStrings($elementObject);
	$search_text = htmlspecialchars_decode((string) $search_text);
	$terms = array('from' => '', 'to' => '');
	foreach(explode('//', $search_text) as $part) {
		if(substr($part, 0, 2) == '>=') {
			$terms['from'] = substr($part, 2);
		} elseif(substr($part, 0, 2) == '<=') {
			$terms['to'] = substr($part, 2);
		}
	}
	// the boxes show the times the terms stand for now, as HH:MM, which is what a time box holds
	$boxValues = array();
	foreach($terms as $side => $term) {
		$time = formulize_timeValueAsISO((string) $timeTypeHandler->prepareLiteralTextForDB(formulize_timeForNowTerm($term), $elementObject), $timeFormats);
		$boxValues[$side] = formulize_termIsATime($time) ? substr($time, 0, 5) : '';
	}

	static $scriptPrinted = false;
	$js = "";
	if(!$scriptPrinted) {
		$scriptPrinted = true;
		// the times go into the search as they change. Heard on the document, since this is only printed once, after the first time range on the page.
		$js = "<script type='text/javascript'>
		document.addEventListener('change', function(event) {
			var box = event.target;
			if(!box.classList || !box.classList.contains('formulize-timerange-time')) { return; }
			var range = box.closest('.formulize-timerange');
			var start = range.querySelector('input[id^=\"formulize_timerange_sta_\"]').value;
			var end = range.querySelector('input[id^=\"formulize_timerange_end_\"]').value;
			// by id, since filterpopovers.js moves the hidden field out of this div, into the cell, when it makes the popover
			var hidden = document.getElementById('formulize_hidden_timerange_' + box.id.replace(/^formulize_timerange_(sta|end)_/, ''));
			if(!hidden) { return; }
			hidden.value = (start ? '>='+start : '') + (start && end ? '//' : '') + (end ? '<='+end : '');
			var apply = range.querySelector('.formulize-filter-apply');
			if(apply) { apply.style.display = ''; }
		});
		</script>";
	}
	$id = htmlspecialchars($handle);
	// each label wraps its time, so clicking the word focuses the time, as in a date range. The element's format goes with it, for the popover to show the range in.
	return "<div class='formulize-timerange' data-time-format='".htmlspecialchars($timeFormats[0])."'>\n"
		."<label class='formulize-timerange-field'><span>"._formulize_FROM."</span><input type='time' class='fz-input formulize-timerange-time' id='formulize_timerange_sta_$id' value='".htmlspecialchars($boxValues['from'])."'></label>\n"
		."<label class='formulize-timerange-field'><span>"._formulize_TO."</span><input type='time' class='fz-input formulize-timerange-time' id='formulize_timerange_end_$id' value='".htmlspecialchars($boxValues['to'])."'></label>\n"
		."<input type='button' style='display: none;' id='formulize_timerange_button_$id' class='formulize-small-button formulize-filter-apply' value='"._formulize_SUBMITTEXT."' onclick=\"javascript:showLoading();\">\n"
		."<input type='hidden' id='formulize_hidden_timerange_$id' name='search_$id' value='".htmlspecialchars($search_text)."'>\n"
		."</div>\n$js";
}

/**
 * Print the script that turns the Search box, and the checkbox, date range and time range filters in a list's column search cells,
 * into their popovers (see filterpopovers.js), with the words it shows. Lists and map screens both use it.
 * @param object|null $screen The screen, if there is one
 * @param int $fid The form, for a list with no screen
 */
function formulize_printFilterPopoverScript($screen, $fid) {
	static $printed = false;
	if($printed) {
		return;
	}
	$printed = true;
	// the checkbox, date range and time range filters in the column search cells open as popovers (see filterpopovers.js)
	$filterPopoverLang = array(
		'anyDate' => _formulize_FILTERPOP_ANY_DATE,
		'selected' => _formulize_FILTERPOP_SELECTED,
		'find' => _formulize_FILTERPOP_FIND,
		'noMatches' => _formulize_FILTERPOP_NO_MATCHES,
		'apply' => _formulize_SUBMITTEXT,
		'clear' => _formulize_FILTERPOP_CLEAR,
		'cancel' => _formulize_FILTERPOP_CANCEL,
		'fromDate' => _formulize_FILTERPOP_FROM_DATE,
		'untilDate' => _formulize_FILTERPOP_UNTIL_DATE,
		'from' => _formulize_FROM,
		'to' => _formulize_TO,
		'today' => _formulize_FILTERPOP_TODAY,
		'lastMonday' => _formulize_FILTERPOP_LAST_MONDAY,
		'firstOfMonth' => _formulize_FILTERPOP_FIRST_OF_MONTH,
		'daysAgo' => _formulize_FILTERPOP_DAYS_AGO,
		'jan1' => _formulize_FILTERPOP_JAN_1,
		'nextFriday' => _formulize_FILTERPOP_NEXT_FRIDAY,
		'lastOfMonth' => _formulize_FILTERPOP_LAST_OF_MONTH,
		'daysFromNow' => _formulize_FILTERPOP_DAYS_FROM_NOW,
		'dec31' => _formulize_FILTERPOP_DEC_31,
		'numberOfDays' => _formulize_FILTERPOP_NUMBER_OF_DAYS,
		'anyTime' => _formulize_FILTERPOP_ANY_TIME,
		'fromTime' => _formulize_FILTERPOP_FROM_TIME,
		'untilTime' => _formulize_FILTERPOP_UNTIL_TIME,
		'now' => _formulize_FILTERPOP_NOW,
		'minutesAgo' => _formulize_FILTERPOP_MINUTES_AGO,
		'minutesFromNow' => _formulize_FILTERPOP_MINUTES_FROM_NOW,
		'numberOfMinutes' => _formulize_FILTERPOP_NUMBER_OF_MINUTES,
		'morning' => _formulize_FILTERPOP_MORNING,
		'afternoon' => _formulize_FILTERPOP_AFTERNOON,
		'evening' => _formulize_FILTERPOP_EVENING,
		'lastHour' => _formulize_FILTERPOP_LAST_HOUR,
		'nextHour' => _formulize_FILTERPOP_NEXT_HOUR,
		'wholeRange' => _formulize_FILTERPOP_WHOLE_RANGE,
		'typeSearch' => _formulize_FILTERPOP_TYPE_SEARCH,
		'pickInstead' => _formulize_FILTERPOP_PICK_INSTEAD,
		'searchLoading' => _formulize_SEARCHBOX_LOADING,
		'searchMore' => _formulize_SEARCHBOX_MORE,
		'searchClear' => _formulize_SEARCHBOX_CLEAR,
		'searchError' => _formulize_SEARCHBOX_ERROR,
	);
	// webmasters can swap a popover for a box to type any search term into, like {TODAY-7}; the script remembers
	// that per screen, so screen tells it which screen this is (or which form, for a list with no screen)
	// and how many minutes the person's time zone is from UTC, so the date and time shortcuts work out today and now in the person's time
	// zone, the same as the search does with {TODAY} and {NOW}, and not in the browser's
	global $xoopsUser;
	$filterPopoverSettings = array(
		'typeSearch' => ($xoopsUser AND in_array(XOOPS_GROUP_ADMIN, $xoopsUser->getGroups())),
		'screen' => $screen ? 'sid'.$screen->getVar('sid') : 'fid'.intval($fid),
		'utcOffsetMinutes' => intval(round(formulize_getUserUTCOffsetSecs() / 60)),
	);
	$filterPopoversJsVersion = formulize_get_file_version('/modules/formulize/include/js/filterpopovers.js');
	print "<script type='text/javascript'>window.formulizeFilterPopoverLang = ".json_encode($filterPopoverLang)."; window.formulizeFilterPopoverSettings = ".json_encode($filterPopoverSettings).";</script>\n";
	print "<script type='text/javascript' src='".XOOPS_URL."/modules/formulize/include/js/filterpopovers.js?v=".$filterPopoversJsVersion."'></script>";
}

// this function includes the javascript necessary make the interface operate properly
// note the mandatory clearing of the ventry value upon loading of the page.  Necessary to make the back button work right (otherwise ventry setting is retained from the previous loading of the page and the form is displayed after the next submission of the controls form)
function interfaceJavascript($fid, $frid, $currentview, $useWorking, $useXhr, $lockedColumns, $screen=null, $restoreScrollPosition=false, $buttonCodeArray=array()) {

	// what elements need, here for the elements edited in the list
	print formulize_elementScripts();

	formulize_printFilterPopoverScript($screen, $fid);

	global $formulizeRemoveEntryIdentifier;
	if($formulizeRemoveEntryIdentifier) {
		print "<script>$formulizeRemoveEntryIdentifier</script>";
	}
	?>
<script type='text/javascript'>

if (typeof jQuery == 'undefined') {
	var head = document.getElementsByTagName('head')[0];
	script = document.createElement('script');
	script.id = 'jQuery';
	script.type = 'text/javascript';
	script.src = '<?php print XOOPS_URL; ?>/modules/formulize/libraries/jquery/jquery-1.4.2.min.js';
	head.appendChild(script);
}

var formulize_javascriptFileIncluded = new Array();

function includeResource(filename, type) {
   if(filename in formulize_javascriptFileIncluded == false) {
	 var head = document.getElementsByTagName('head')[0];
	 if(type == 'link') {
	   var resource = document.createElement("link");
	   resource.type = "text/css";
	   resource.rel = "stylesheet";
	   resource.href = filename;
	 } else if(type == 'script') {
	   var resource = document.createElement('script');
	   resource.type = 'text/javascript';
	   resource.src = filename;
	 }
	 head.appendChild(resource);
	 formulize_javascriptFileIncluded[filename] = true;
   }
}

<?php
if($useXhr) {
	print " initialize_formulize_xhr();\n";
	drawXhrJavascript();
	print "</script>";
	print "<script type='text/javascript'>";
	print "var elementStates = new Array();";
	print "var savingNow = \"\";";
	print "var elementActive = \"\";";
	global $xoopsUser;
?>
// The token of the list's page load. An element opened from its icon is locked for it, so the list's release covers the
// lock. See get_element_html in formulize_xhr_responder.php
function formulizeListEntryLockToken() {
	return jQuery("#controls input[name='formulize_entry_lock_token']").val();
}

// Release the lock on the entry whose element was open, once it's saved or closed. Synchronous, so that opening an
// element again straight away can't be overtaken by the release, which would take away its new lock.
function formulizeReleaseElementLock(entryId) {
	jQuery.ajax({
		type: 'POST',
		url: '<?php print XOOPS_URL; ?>/modules/formulize/formulize_deleteEntryLock.php',
		data: {
			formulize_entry_lock_token: formulizeListEntryLockToken(),
			formulize_entry_lock_uid: '<?php print $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0; ?>',
			formulize_entry_lock_entry: entryId
		},
		async: false
	});
}

function renderElement(handle,element_id,entryId,fid,check,deInstanceCounter) {
	if(elementStates[handle] == undefined) {
		elementStates[handle] = new Array();
	}
	if(elementStates[handle][entryId] == undefined) {
		if(elementActive) {
			alert("<?php print _formulize_CLOSE_FORM_ELEMENT; // this is a bit cheap...we should be able to track multiple elements open at once.  But there seem to be race condition issues in the asynchronous requests that we have to track down.  This UI restriction isn't too bad though. ?>");
			return false;
		}
		elementActive = true;
		elementStates[handle][entryId] = jQuery("#deDiv_"+handle+"_"+entryId+"_"+deInstanceCounter).html();
		var formulize_xhr_params = [];
		formulize_xhr_params[0] = handle;
		formulize_xhr_params[1] = element_id;
		formulize_xhr_params[2] = entryId;
		formulize_xhr_params[3] = fid;
		formulize_xhr_params[5] = deInstanceCounter;
		// the element comes back with a token for saving it, which is only given to a page that
		// already holds one of its own, so send the list's token, from the list's own form
		formulize_xhr_send('get_element_html',formulize_xhr_params,jQuery("#controls input[name='<?php print _CORE_TOKEN; ?>_REQUEST']").val(),formulizeListEntryLockToken());
	} else {
		if(check && savingNow == "") {
			savingNow = true;
			jQuery("#deDiv_"+handle+"_"+entryId+"_"+deInstanceCounter).fadeTo("fast",0.33);
			if(jQuery("[name='de_"+fid+"_"+entryId+"_"+element_id+"[]']").length > 0) {
			  nameToUse = "[name='de_"+fid+"_"+entryId+"_"+element_id+"[]']";
			} else {
			  nameToUse = "[name='de_"+fid+"_"+entryId+"_"+element_id+"']";
			}
			cueToUse = "[name='decue_"+fid+"_"+entryId+"_"+element_id+"']";
			tokenToUse = "[name='detoken_"+fid+"_"+entryId+"_"+element_id+"']";
			jQuery.post("<?php print XOOPS_URL; ?>/modules/formulize/include/readelements.php", jQuery(nameToUse+","+cueToUse+","+tokenToUse).serialize(), function(data) {
				if(data) {
				   alert(data);
				} else {
					// saved, so the element is closing. A save doesn't release every lock, such as on the System Users form, which isn't saved through writeEntry()
					formulizeReleaseElementLock(entryId);
					// Record the save for the AI chat's activity log. readelements.php cannot say
					// anything itself, because this very handler treats any non-empty response as
					// an error, so the side that asked for the save reports it instead.
					if(window.formulize && typeof window.formulize.recordActivity === 'function') {
						window.formulize.recordActivity({
							event: 'saving-data',
							fid: fid,
							entry: entryId,
							ele_id: element_id
						});
					}
					// need to get the current value, and then prep it, and then format it
					var formulize_xhr_params = [];
					formulize_xhr_params[0] = handle;
					formulize_xhr_params[1] = element_id;
					formulize_xhr_params[2] = entryId;
					formulize_xhr_params[3] = fid;
					formulize_xhr_params[5] = deInstanceCounter;
					formulize_xhr_params[6] = <?php print $screen ? $screen->getVar('textwidth') : 0; ?>;
					// where the cell is in the list, from its markup before it was edited, and how wide the
					// numbers in its column are, so the value comes back drawn like the rest of the column
					var cellAddress = /cellcontents_(\d+)_(\d+)/.exec(elementStates[handle][entryId]);
					formulize_xhr_params[7] = cellAddress ? cellAddress[1] : 0;
					formulize_xhr_params[8] = cellAddress ? cellAddress[2] : 0;
					formulize_xhr_params[9] = cellAddress ? formulizeNumericColumnWidth(cellAddress[2]) : 0;
					formulize_xhr_send('get_element_value',formulize_xhr_params);
				}
			});
		} else if(check) {
			// do nothing...only allow one saving operation at a time
		} else {
			// closed without saving
			formulizeReleaseElementLock(entryId);
			jQuery("#deDiv_"+handle+"_"+entryId+"_"+deInstanceCounter).removeClass("formulize-de-editing").html(elementStates[handle][entryId]);
			elementStates[handle].splice(entryId, 1);
			elementActive = "";
		}
	}
	return false;
}

function renderElementHtml(elementHtml,params) {
	handle = params[0];
	element_id = params[1];
	entryId = params[2];
	fid = params[3];
	deInstanceCounter = params[5];
	// the field and its save/cancel controls are laid out on a single line by the
	// .formulize-de-editing / .formulize-de-controls rules in formulize.css, so no
	// <br /> or &nbsp; spacing is emitted here. Themes can restyle the controls by
	// targeting .formulize-de-save / .formulize-de-cancel.
	var deControls = "<span class=\"formulize-de-controls\">"
		+ "<a class=\"formulize-de-save\" href=\"\" onclick=\"renderElement('"+handle+"', "+element_id+", "+entryId+", "+fid+",1,"+deInstanceCounter+");return false;\"><img src=\"<?php print XOOPS_URL; ?>/modules/formulize/images/check.gif\" alt=\"\" /></a>"
		+ "<a class=\"formulize-de-cancel\" href=\"\" onclick=\"javascript:renderElement('"+handle+"', "+element_id+", "+entryId+", "+fid+",0,"+deInstanceCounter+");return false;\"><img src=\"<?php print XOOPS_URL; ?>/modules/formulize/images/x-wide.gif\" alt=\"\" /></a>"
		+ "</span>";
	jQuery("#deDiv_"+handle+"_"+entryId+"_"+deInstanceCounter).addClass("formulize-de-editing").html(elementHtml+deControls);
}

// The numbers in a list column sit in boxes of the same width, set by getHTMLForList as --fz-num-width, so their
// decimals line up. column is the column's number, which every cell has in the id of its main-cell-div.
function formulizeNumericColumnSpans(column) {
	return jQuery("#listofentries [id^='cellcontents_'][id$='_"+column+"'] span.formulize-numeric");
}

// The width of the widest box in a column, in characters
function formulizeNumericColumnWidth(column) {
	var width = 0;
	formulizeNumericColumnSpans(column).each(function() {
		width = Math.max(width, parseInt(this.style.getPropertyValue('--fz-num-width'), 10) || 0);
	});
	return width;
}

// Give every number in a column the widest box in it
function formulizeLineUpNumericColumn(column) {
	var width = formulizeNumericColumnWidth(column);
	if(width > 0) {
		formulizeNumericColumnSpans(column).each(function() {
			this.style.setProperty('--fz-num-width', width + 'ch');
		});
	}
}

function renderElementNewValue(elementValue,params) {
	handle = params[0];
	element_id = params[1];
	entryId = params[2];
	fid = params[3];
	deInstanceCounter = params[5];
	jQuery("#deDiv_"+handle+"_"+entryId+"_"+deInstanceCounter).fadeTo("fast",1);
	jQuery("#deDiv_"+handle+"_"+entryId+"_"+deInstanceCounter).removeClass("formulize-de-editing").html(elementValue);
	// the new value may be wider than the column's other numbers, so give them all its width
	if(params[8] !== undefined) {
		formulizeLineUpNumericColumn(params[8]);
	}
	elementStates[handle].splice(entryId, 1);
	savingNow = "";
	elementActive = "";
}

<?php
} // end of if use XHR -- only invoked for handling inline display elements
?>

window.document.controls.ventry.value = '';
window.document.controls.loadreport.value = '';

function clearSearchHelp(formObj, defaultHelp) {
	if(formObj.firstbox.value == defaultHelp) {
		formObj.firstbox.value = "";
	}
}

function showPop(url) {

	window.document.controls.ventry.value = '';
	if (window.formulize_popup == null || window.formulize_popup.closed) {
		// formulizeOpenWindow (formulize-app.js) keeps the site's own pages in the window of the site
		// installed as an app, and returns no window then
		var features = 'toolbar=no,scrollbars=yes,resizable=yes,width=800,height=550,screenX=0,screenY=0,top=0,left=0';
		formulize_popup = window.formulizeOpenWindow ? window.formulizeOpenWindow(url,'formulize_popup',features) : window.open(url,'formulize_popup',features);
	} else {
		window.formulize_popup.location = url;
	}
	if (window.formulize_popup) {
		window.formulize_popup.focus();
	}

}

function confirmDel() {
	var answer = confirm ('<?php print _formulize_DE_CONFIRMDEL; ?>');
	if (answer) {
		window.document.controls.delconfirmed.value = 1;
		window.document.controls.ventry.value = '';
		showLoading();
		return true;
	} else {
		return false;
	}
}

function confirmClone() {

	// if there are no checkboxes selected on the page with the name prefix delete_ then we can bail
	if(jQuery("input[name^='delete_']:checked").length == 0) {
		return false;
	}

<?php
	$cloneFids = $GLOBALS['formulize_LOErendering_fidsInUse'];
	if(empty($buttonCodeArray['cloneButton'])) {
		// no clone button on the page, so nothing to prepare
		print "\treturn false;\n";
	} elseif(!is_array($cloneFids) OR count($cloneFids) <= 1) {
		// Only one form in use, no need to ask which forms to clone
		$clone_forms_value = (is_array($cloneFids) AND array_key_exists(0, $cloneFids)) ? $cloneFids[0] : $fid;
		?>
		var clonenumber = prompt("<?php print _formulize_DE_CLONE_PROMPT; ?>", "1");
		if(parseInt(clonenumber) > 0) {
			window.document.controls.cloneconfirmed.value = clonenumber;
			window.document.controls.clone_forms.value = "<?php print $clone_forms_value; ?>";
			window.document.controls.ventry.value = '';
			window.document.controls.forcequery.value = 1;
			showLoading();
			return true;
		} else {
			return false;
		}
		<?php
	} elseif(is_array($cloneFids) AND count($cloneFids) > 1) {
		// Multiple forms - show a dialog for selecting which forms to clone
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$cloneFormOptions = array();
		foreach($cloneFids as $thisFid) {
			if($thisFormObject = $form_handler->get($thisFid)) {
				$cloneFormOptions[$thisFid] = $thisFormObject->getVar('form_title');
			}
		}
		$markup = "<h3 style=\"margin-top:0;\">"._formulize_DE_CLONE_SELECT_FORMS."</h3>\n";
		$markup .= "<div style=\"max-height:200px;overflow:auto;padding:5px;margin-bottom:5px;\">\n";
		foreach($cloneFormOptions as $optionFid => $optionTitle) {
			$checked = ($optionFid == $fid) ? "checked=\"checked\"" : "";
			$escapedTitle = addslashes(htmlspecialchars($optionTitle, ENT_QUOTES));
			$markup .= "<div style=\"margin:8px 0;\"><label><input type=\"checkbox\" class=\"clone_form_checkbox\" $checked value=\"$optionFid\"> $escapedTitle</label></div>\n";
		}
		$markup .= "</div>\n";
		$markup .= '<div style="margin-top:15px;"><label>'._formulize_DE_CLONE_NUM_COPIES.'<input type="text" id="clone_num_copies" value="1" size="3" style="width:50px;"></label></div>
			<div style="margin-top:15px;text-align:center;">
			<input type="button" class="formulize_button formulize_button_dialog" value="'._formulize_DE_CLONE_CANCEL_BUTTON.'" onclick="document.getElementById(\'formulize_clone_dialog_overlay\').parentNode.removeChild(document.getElementById(\'formulize_clone_dialog_overlay\'));" style="margin-right:10px;">
			<input type="button" class="formulize_button formulize_button_dialog" value="'._formulize_DE_CLONE_CONFIRM_BUTTON.'" onclick="executeClone();">
			</div>';
		print plainJSDialog($markup, 'formulize_clone_dialog_overlay');
	}
?>
}

function executeClone() {
	var checkboxes = document.getElementsByClassName('clone_form_checkbox');
	var selectedForms = [];
	for(var i = 0; i < checkboxes.length; i++) {
		if(checkboxes[i].checked) {
			selectedForms.push(checkboxes[i].value);
		}
	}
	if(selectedForms.length == 0) {
		alert("Please select at least one form to clone.");
		return;
	}
	var clonenumber = document.getElementById('clone_num_copies').value;
	if(!(parseInt(clonenumber) > 0)) {
		alert("<?php print _formulize_DE_CLONE_PROMPT; ?>");
		return;
	}
	// Remove the dialog
	var overlay = document.getElementById('formulize_clone_dialog_overlay');
	if(overlay) {
		overlay.parentNode.removeChild(overlay);
	}
	window.document.controls.cloneconfirmed.value = clonenumber;
	window.document.controls.clone_forms.value = selectedForms.join(',');
	window.document.controls.ventry.value = '';
	window.document.controls.forcequery.value = 1;
	showLoading();
}

function selectOwner() {
		// if there are no checkboxes selected on the page with the name prefix delete_ then we can bail
		if(jQuery("input[name^='delete_']:checked").length == 0) {
			return false;
		}
		<?php
		if(empty($buttonCodeArray['changeOwnerButton'])) {
			// no change owner button on the page, so don't gather the candidate owners, which could be thousands of users
			print "return false;\n";
		} else {
			$markup = "";
			$ownerFids = $GLOBALS['formulize_LOErendering_fidsInUse'];
			if(is_array($ownerFids) AND count($ownerFids) > 1) {
				$markup .= "<h3>"._formulize_DE_CHANGEOWNER_WHICH_FORMS."</h3>
				<div style=\"max-height:200px;overflow:auto;padding:5px;margin-bottom:5px;\">\n";
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				$ownerFormOptions = array();
				foreach($ownerFids as $thisFid) {
					if($thisFormObject = $form_handler->get($thisFid)) {
						$escapedTitle = addslashes(htmlspecialchars($thisFormObject->getVar('form_title'), ENT_QUOTES));
						$checked = ($thisFid == $fid) ? "checked=\"checked\"" : "";
						$markup .= "<div style=\"margin:8px 0;\"><label><input name=\"changeowner_form_checkbox[]\" type=\"checkbox\" class=\"changeowner_form_checkbox\" value=\"{$thisFid}\" $checked>$escapedTitle</label></div>\n";
					}
				}
				$markup .= "</div>\n";
			}
			$markup .= "<select id=\"changeowner_selected_uid\" style=\"width:100%;margin:8px 0;\">
				<option value=\"\">"._formulize_DE_CHANGEOWNER_SELECT_NEW_OWNER."</option>
			";
			foreach(getListOfCandidateOwnersForFormEntries($fid, 'update') as $ownerId => $ownerName) {
				$escapedName = addslashes(htmlspecialchars($ownerName, ENT_QUOTES));
				$markup .= "<option value=\"$ownerId\">$escapedName</option>\n";
			}
			$markup .= "</select>\n";
			$markup .= '<div style="margin-top:15px;text-align:center;">
			<input type="button" class="formulize_button formulize_button_dialog" value="'._formulize_DE_CHANGEOWNER_CANCEL_BUTTON.'" onclick="document.getElementById(\'formulize_changeowner_dialog_overlay\').parentNode.removeChild(document.getElementById(\'formulize_changeowner_dialog_overlay\'));" style="margin-right:10px;">
			<input type="button" class="formulize_button formulize_button_dialog" value="'._formulize_DE_CHANGEOWNER_CONFIRM_BUTTON.'" onclick="executeChangeOwner();">
			</div>';
			print plainJSDialog($markup, 'formulize_changeowner_dialog_overlay');
		}
		?>
}

function executeChangeOwner() {
	var selectedUid = document.getElementById('changeowner_selected_uid').value;
	var selectedForms = Array.from(document.querySelectorAll('input[name="changeowner_form_checkbox[]"]:checked')).map(cb => cb.value);
	// Remove the dialog
	var overlay = document.getElementById('formulize_changeowner_dialog_overlay');
	if(overlay) {
		overlay.parentNode.removeChild(overlay);
	}
	window.document.controls.changeowner_uid.value = selectedUid;
	window.document.controls.changeowner_forms.value = selectedForms.join(',');
	window.document.controls.ventry.value = '';
	window.document.controls.forcequery.value = 1;
	showLoading();
}

function sort_data(col, isShift) {
	var sorts = window.document.controls.sort.value
				  ? window.document.controls.sort.value.split(',') : [];
	var orders = window.document.controls.order.value
				  ? window.document.controls.order.value.split(',') : [];

	var idx = sorts.indexOf(col);

	if (idx !== -1) {
		// Column is already an active sort field — toggle its direction (same for click and shift+click)
		orders[idx] = (orders[idx] === 'SORT_DESC') ? 'SORT_ASC' : 'SORT_DESC';
	} else if (isShift && sorts.length > 0) {
		// Shift+click on a non-sort column when other sorts exist — add as next sort level
		sorts.push(col);
		orders.push('SORT_ASC');
	} else {
		// Regular click on a non-sort column, or shift+click when no sorts exist — set as sole sort
		sorts = [col];
		orders = ['SORT_ASC'];
	}

	window.document.controls.sort.value = sorts.join(',');
	window.document.controls.order.value = orders.join(',');
	window.document.controls.ventry.value = '';
	showLoading();
}


function runExport(type) {
	window.document.controls.xport.value = type;
	window.document.controls.ventry.value = '';
	showLoading();

}

function showExport() {
	window.document.getElementById('exportlink').style.display = 'block';
}

//Select All and Clear All new JQuery Function Instead the Javascript
function selectAll(check) {
   $('.formulize_selection_checkbox').each(function(){
	  $('.formulize_selection_checkbox').attr('checked', true);
   });
}

function unselectAll(uncheck) {
   $('.formulize_selection_checkbox').each(function(){
	  $('.formulize_selection_checkbox').attr('checked', false);
   });
}

function delete_view(pubstart, endstandard) {

	// A theme's list of views may not be a select, as Lyris's isn't. Then the view to delete is the one loaded, which
	// delviewid_formulize names: s or sold_ for the person's own views, p or pold_ for published ones, and nothing for
	// a standard view. Only the person's own can be deleted here, as with the select.
	if (!window.document.controls.currentview.options) {
		var loadedView = window.document.controls.delviewid_formulize.value;
		if (loadedView.charAt(0) == 's') {
			if (confirm('<?php print _formulize_DE_CONF_DELVIEW; ?>')) {
				window.document.controls.delview.value = 1;
				window.document.controls.ventry.value = '';
				showLoading();
				return true;
			}
		} else {
			alert('<?php print _formulize_DE_DELETE_ALERT; ?>');
		}
		return false;
	}

	for (var i=0; i < window.document.controls.currentview.options.length; i++) {
		if (window.document.controls.currentview.options[i].selected) {
			if( i > endstandard && i < pubstart && window.document.controls.currentview.options[i].value != "") {
				var answer = confirm ('<?php print _formulize_DE_CONF_DELVIEW; ?>');
				if (answer) {
					window.document.controls.delview.value = 1;
					window.document.controls.ventry.value = '';
					showLoading();
					return true;
				} else {
					return false;
				}
			} else {
				if(window.document.controls.currentview.options[i].value != "") {
					alert('<?php print _formulize_DE_DELETE_ALERT; ?>');
				}
				return false;
			}
		}
	}
	return false;

}

function change_view(formObj, pickgroups, endstandard) {
	for (var i=0; i < formObj.currentview.options.length; i++) {
		if (formObj.currentview.options[i].selected) {
			if(i == pickgroups && pickgroups != 0) {
				<?php print "showPop('" . XOOPS_URL . "/modules/formulize/include/changescope.php?fid=$fid&frid=$frid&scope=$currentview');"; ?>
				return false;
			} else {
				if ( formObj.currentview.options[i].value == "" ) {
					return false;
				} else {
					window.document.controls.loadreport.value = 1;
					if(i <= endstandard && window.document.controls.lockcontrols.value == 1) {
						window.document.controls.resetview.value = 1;
					}
					window.document.controls.lockcontrols.value = 0;
					window.document.controls.ventry.value = '';
					showLoading();
					return true;
				}
			}
		}
	}
	return false;
}

function addNew(flag) {
	window.document.controls.formulize_scrollx.value = jQuery('#formulize-list-of-entries').scrollTop();
	window.document.controls.formulize_scrolly.value = jQuery('#formulize-list-of-entries').scrollLeft();
	if(flag=='proxy') {
		window.document.controls.ventry.value = 'proxy';
	} else if(flag=='single') {
		window.document.controls.ventry.value = 'single';
	} else {
		window.document.controls.ventry.value = 'addnew';
	}
	window.document.controls.submit();
}

function goDetails(viewentry, screen) {
	window.document.controls.formulize_scrollx.value = jQuery('#formulize-list-of-entries').scrollTop();
	window.document.controls.formulize_scrolly.value = jQuery('#formulize-list-of-entries').scrollLeft();
	window.document.controls.ventry.value = viewentry;
	if(screen>0) {
		window.document.controls.overridescreen.value = screen;
	}
	window.document.controls.submit();
}

function cancelCalcs() {
	window.document.controls.calc_cols.value = '';
	window.document.controls.calc_calcs.value = '';
	window.document.controls.calc_blanks.value = '';
	window.document.controls.calc_grouping.value = '';
	window.document.controls.hlist.value = 0;
	window.document.controls.hcalc.value = 1;
	window.document.controls.ventry.value = '';
	showLoading();
}

function customButtonProcess(caid, entries, popup) {
	if (popup) {
		var answer = confirm(popup);
		if (!answer) {
			return false;
		}
	}
	window.document.controls.caid.value = caid;
	window.document.controls.caentries.value = entries;
	showLoading();
	return true;
}


function hideList() {
	window.document.controls.hlist.value = 1;
	window.document.controls.hcalc.value = 0;
	window.document.controls.ventry.value = '';
	showLoading();
}

function showList() {
	window.document.controls.hlist.value = 0;
	window.document.controls.hcalc.value = 1;
	window.document.controls.ventry.value = '';
	showLoading();
}

function killSearch() {
	window.document.controls.ventry.value = '';
	showLoading();
}

function forceQ() {
	window.document.controls.forcequery.value = 1;
	showLoading();
}

var formulize_entriesPerPageSelection = '';
// make page selectors all work in sync if there are multiple per page
jQuery(window).on('load', function() {
	jQuery('select[name=\"formulize_entriesPerPage\"]').each(function() {
		jQuery(this).on('change', function() {
			formulize_entriesPerPageSelection = jQuery(this).val();
			jQuery('select[name=\"formulize_entriesPerPage\"]').each(function() {
				jQuery(this).val(formulize_entriesPerPageSelection);
			});
			showLoading();
		});
	});
});

function showLoading() {

	window.document.controls.formulize_scrollx.value = jQuery('#formulize-list-of-entries').scrollTop();
	window.document.controls.formulize_scrolly.value = jQuery('#formulize-list-of-entries').scrollLeft();
	<?php
		if($useWorking) {
			print "window.document.getElementById('listofentries').style.opacity = 0.5;\n";
			print "window.document.getElementById('workingmessage').style.display = 'block';\n";
			print "window.scrollTo(0,0);\n";
		}
	?>
	window.document.controls.ventry.value = '';
	window.document.controls.submit();
}

function showLoadingReset() {
	<?php
		if($useWorking) {
			print "window.document.getElementById('listofentries').style.opacity = 0.5;\n";
			print "window.document.getElementById('workingmessage').style.display = 'block';\n";
			print "window.scrollTo(0,0);\n";
		}
	?>
	window.document.resetviewform.submit();
}

function pageJump(page) {
	window.document.controls.formulize_LOEPageStart.value = page;
	showLoading();
}

<?php
// set the scroll position when first loading, but only if it still applies to the page we're rendering (see $restoreScrollPosition where interfaceJavascript is called)
// The listener goes on now, not once the window has loaded: themes fire formulize_pageShown at different times (Lyris on DOMContentLoaded, before load; Anari after load), and an event that has already fired is never heard. The load handler covers a theme that does not fire it at all. The first of them that manages to scroll wins, as with the form's own restore in formdisplay.php.
if($restoreScrollPosition) {
	print "
(function() {
	var restored = false;
	var restore = function() {
		var list = jQuery('#formulize-list-of-entries');
		if(restored || !list.length) {
			return;
		}
		list.scrollTop(".intval($_POST['formulize_scrollx']).");
		list.scrollLeft(".intval($_POST['formulize_scrolly']).");
		// done only once it took, in case the list was not laid out yet, and then the other attempt has another go
		restored = list.scrollTop() > 0 || list.scrollLeft() > 0;
	};
	window.addEventListener('formulize_pageShown', restore);
	jQuery(window).on('load', function() { setTimeout(restore, 200); });
})();
";
}
?>

jQuery(window).on('load', function() {

	var saveButtonOffset = jQuery('#floating-list-of-entries-save-button').offset();
	if (saveButtonOffset) {
		saveButtonOffset.left = 15;
		floatSaveButton(saveButtonOffset);
		jQuery(window).scroll(function () {
			floatSaveButton(saveButtonOffset);
		});
	}

});

jQuery(document).ready(function() {
    jQuery('.formulize_selection_checkbox').click(function() {
        if(this.checked && jQuery('#formulize_moreActions').length && jQuery('#more-action-buttons').is(':hidden'))  {
            jQuery('#more-action-buttons').show(300);
        }
        if(this.checked == false && jQuery('#more-action-buttons').is(':visible') && jQuery('.formulize_selection_checkbox:checked').length == 0) {
            jQuery('#more-action-buttons').hide(300);
        }
    });
});

function floatSaveButton(saveButtonOffset) {
	  var scrollBottom = jQuery(window).height() - jQuery(window).scrollTop();
	  if (saveButtonOffset && (saveButtonOffset.top > scrollBottom || jQuery(window).width() < jQuery(document).width())) {
	jQuery('#floating-list-of-entries-save-button').addClass('save_button_fixed');
	jQuery('#floating-list-of-entries-save-button').addClass('ui-corner-all');
	if(saveButtonOffset.top <= scrollBottom) {
		jQuery('#floating-list-of-entries-save-button').css('bottom', jQuery(window).height() - saveButtonOffset.top - jQuery('#floating-list-of-entries-save-button').height());
	}
	if(jQuery(window).scrollLeft() < saveButtonOffset.left) {
		newSaveButtonOffset = saveButtonOffset.left - jQuery(window).scrollLeft();
	} else if(jQuery(window).scrollLeft() > 0){
		newSaveButtonOffset = 0;
	} else {
		newSaveButtonOffset = saveButtonOffset.left;
	}
	jQuery('#floating-list-of-entries-save-button').css('left', newSaveButtonOffset);
	  } else if(saveButtonOffset) {
	jQuery('#floating-list-of-entries-save-button').removeClass('save_button_fixed');
	jQuery('#floating-list-of-entries-save-button').removeClass('ui-corner-all');
	  };
}

<?php

print checkForChrome();
print "</script>";

// Point this list at the right slide-out drawer, when the screen is set up that
// way. The drawer component (include/js/drawer.js, published site-wide by
// footer.php) takes over goDetails()/addNew() - defined immediately above - so the
// list's existing edit icon and Add button open the entry in the drawer instead of
// navigating to the form screen. Emitted here, in core, so every theme gets the
// behaviour without carrying any drawer code of its own; the 'screen' setting (the
// default) emits nothing and leaves the navigation exactly as it was.
$isListScreen = ($screen AND is_object($screen) AND $screen->getVar('type') === 'listOfEntries');
if($isListScreen AND $screen->getVar('editdestination') === 'drawer') {
    // The drawer opens entries in the same screen full screen does (the list's "screen
    // for viewing entries", or else the form's default form screen). Without the sid the
    // drawer only knows the fid and always falls back to the form's default screen.
    print "<script type='text/javascript'>
if(window.formulize && window.formulize.drawer) {
    window.formulize.drawer.initListView(".json_encode(array(
        'fid' => intval($screen->getVar('fid') ? $screen->getVar('fid') : $fid),
        'frid' => intval($screen->getVar('frid') ? $screen->getVar('frid') : $frid),
        'sid' => intval(determineViewEntryScreen($screen, $fid)),
        'editDestination' => 'drawer',
    )).");
}
</script>";
}

}

/**
 * Setup a plain JS Dialog, used for cloning entries and changing owner
 * @param string $markup - HTML to include in the dialog body. Will be split on line breaks so JS can append them into the JS code one by one (JS strings can't have line breaks)
 * @param string $name - unique name for the dialog (used for the id of the overlay element)
 * @return string - JavaScript code to create and display the dialog
 */
function plainJSDialog($markup, $name) {

	$output = "";
	// Remove any existing dialog and build the overlay
	$output .= "
	var existingDialog = document.getElementById('$name');
	if(existingDialog) {
		existingDialog.parentNode.removeChild(existingDialog);
	}
	var overlay = document.createElement('div');
	overlay.id = '$name';
	overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:10000;display:flex;align-items:center;justify-content:center;';
	var dialog = document.createElement('div');
	dialog.style.cssText = 'background:#fff;border:1px solid #999;padding:20px;border-radius:5px;min-width:300px;max-width:500px;box-shadow:0 2px 10px rgba(0,0,0,0.3);';
	var html = '';
	";
	foreach(explode("\n", $markup) as $js) {
		$output .= "html += '".str_replace("'", "\'", $js)."';\n";
	}
	$output .= ";
	dialog.innerHTML = html;
	overlay.appendChild(dialog);
	document.body.appendChild(overlay);
	var dialogCheckboxes = dialog.querySelectorAll('input[type=\"checkbox\"]');
	var lastCheckedInDialog = null;
	for(var dci = 0; dci < dialogCheckboxes.length; dci++) {
		dialogCheckboxes[dci].addEventListener('click', function(e) {
			if(lastCheckedInDialog && e.shiftKey) {
				var allCbs = Array.prototype.slice.call(dialog.querySelectorAll('input[type=\"checkbox\"]'));
				var start = allCbs.indexOf(this);
				var end = allCbs.indexOf(lastCheckedInDialog);
				var newState = lastCheckedInDialog.checked;
				for(var j = Math.min(start,end); j <= Math.max(start,end); j++) {
					allCbs[j].checked = newState;
				}
			}
			lastCheckedInDialog = this;
		});
	}
	return false;
	";
	return $output;
}


// THIS FUNCTION LOADS A SAVED VIEW
// fid and frid are only used if a report is being asked for by name
// Reading it out of the database is formulizeSavedViewsHandler::get(). What this adds is the shape the
// display code wants it in: a positional array the callers pull apart with list(), addressed by the LR_
// constants below. That mapping is a contract between this function and the code that shows a view, so it
// stays here with them rather than going into the handler.
function loadReport($id, $fid, $frid) {
	$savedViewsHandler = xoops_getmodulehandler('savedViews', 'formulize');
	$thisview = $savedViewsHandler->get($id, $fid, $frid);
  if(!isset($thisview['sv_currentview'])) {
	print "Error: could not load the specified saved view: '".strip_tags(htmlspecialchars($id))."'";
	return false;
  }

	if(!defined('LR_CURRENTVIEW')) {
		define('LR_CURRENTVIEW', 0);
		define('LR_COLS', 1);
		define('LR_SEARCHES', 11);
		define('LR_USE_FEATURES', 15);
		define('LR_SEARCHES_ARE_FUNDAMENTAL', 16);
	}

	$to_return[0] = $thisview['sv_currentview'];
	$to_return[1] = $thisview['sv_oldcols'];
	$to_return[2] = $thisview['sv_calc_cols'];
	$to_return[3] = $thisview['sv_calc_calcs'];
	$to_return[4] = $thisview['sv_calc_blanks'];
	$to_return[5] = $thisview['sv_calc_grouping'];
	$to_return[6] = $thisview['sv_sort'];
	$to_return[7] = $thisview['sv_order'];
	$to_return[8] = $thisview['sv_hidelist'];
	$to_return[9] = $thisview['sv_hidecalc'];
	$to_return[10] = $thisview['sv_lockcontrols'];
	$to_return[11] = $thisview['sv_quicksearches'];
	$to_return[12] = $thisview['sv_global_search'];
	$to_return[13] = $thisview['sv_pubfilters'];
  $to_return[14] = $thisview['sv_entriesperpage'];
	$to_return[15] = $thisview['sv_use_features'];
	$to_return[16] = $thisview['sv_searches_are_fundamental'];
	return $to_return;
}

//This function loads the Advance view that was set up at the "Data to be displayed" tab
function loadAdvanceView($fid, $advance_view) {
	$sortFields = array();
	$sortOrders = array();
	$columns = '';
	$search = '';
	if($advance_view){
		foreach($advance_view as $id=>$arr) {
			$columns .= $arr[0].',';
			$search .= $arr[1].',';
			if($arr[2] == "ASC" OR $arr[2] == 1){
				$sortFields[] = $arr[0];
				$sortOrders[] = "SORT_ASC";
			} elseif($arr[2] == "DESC") {
				$sortFields[] = $arr[0];
				$sortOrders[] = "SORT_DESC";
			}
		}
		//Remove the trailing ','
		$columns = rtrim($columns, ",");
		$search = rtrim($search, ",");
		$to_return[0] = $columns;
		$to_return[1] = $sortFields ? implode(',', $sortFields) : null;
		$to_return[2] = $sortOrders ? implode(',', $sortOrders) : null;
		$to_return[3] = $search;
		return $to_return;
	} else{
		return null;
	}
}

// remove columns that the user does not have permission to view -- added June 29, 2006 -- jwe
// this function takes a column list (handles or ids) and returns it with all columns removed that the user cannot view according to the display options on the elements
// this function also removes columns that are private if the user does not have view_private_elements permission
// $userIdOrObject is who that is being decided for, defaulting to the current user
function removeNotAllowedCols($fid, $frid, $cols, $userIdOrObject = null) {


	// convert old metadata handles to new ones if present
	if($uidKey = array_search("uid", $cols)) {
		$cols[$uidKey] = "creation_uid";
	}
	if($proxyidKey = array_search("proxyid", $cols)) {
		$cols[$proxyidKey] = "mod_uid";
	}
	if($mod_dateKey = array_search("mod_date", $cols)) {
		$cols[$mod_dateKey] = "mod_datetime";
	}
	if($creation_dateKey = array_search("creation_date", $cols)) {
		$cols[$creation_dateKey] = "creation_datetime";
	}

	// the metadata fields, the elements with data, and the user account elements, all vetted
	// against this user's permissions. Shared with the Public API and the column picker, so
	// that a column means the same thing everywhere it is offered or accepted.
	$all_allowed_cols = getAllAllowedColHandles($fid, $frid, $userIdOrObject);

	$allowed_cols_in_view = array_values(array_intersect($cols, array_keys($all_allowed_cols)));

	return $allowed_cols_in_view;
}

// THIS FUNCTION HANDLES INTERPRETTING A LOE SCREEN TEMPLATE
// $type is the top/bottom setting
// $buttonCodeArray is the available buttons that have been pre-compiled by the drawInterface function
function formulize_screenLOETemplate($screen, $type, $buttonCodeArray, $settings) {
	// include necessary files
	$screenOrScreenType = $screen ? $screen : 'listOfEntries';
	if(strstr(getTemplateToRender($type.'template', $screenOrScreenType), 'buildFilter(')) {
		include_once XOOPS_ROOT_PATH . "/modules/formulize/include/calendardisplay.php";
	}

	// make lockedColumns available if set
	if(isset($settings['lockedColumns'])) {
		$lockedColumns = $settings['lockedColumns'];
	}
	// setup the button variables
	foreach($buttonCodeArray as $buttonName=>$buttonCode) {
		${$buttonName} = $buttonCode;
	}
	// setup the view name variables, with true only set for the last loaded view
	$viewNumber = 1;
	foreach($settings['publishedviewnames'] as $id=>$thisViewName) {
		$thisViewName = str_replace(" ", "_", $thisViewName);
		if($id == $settings['lastloaded']) {
			${$thisViewName} = true;
			${'view'.$viewNumber} = true;
		} else {
			${$thisViewName} = false;
			${'view'.$viewNumber} = false;
		}
		$viewNumber++;
	}

	// setup any custom buttons
	$atLeastOneCustomButton = false;

	$caCode = array();
	if($screen) {
		foreach($screen->getVar('customactions') as $caid=>$thisCustomAction) {
			if($thisCustomAction['appearinline']) { continue; } // ignore buttons that are meant to appear inline
			$atLeastOneCustomButton = true;
			list($caCode) = processCustomButton($caid, $thisCustomAction, $screen->getVar('sid'));
			if($caCode) {
				${$thisCustomAction['handle']} = $caCode; // assign the button code that was returned
			}
		}
	}

	// if there is no save button specified in either of the templates, but one is available, then put it in below the list
	if($screen AND $type == "bottom" AND
		count((array) $screen->getVar('decolumns')) > 0 AND
		!$screen->getVar('dedisplay') AND
		$GLOBALS['formulize_displayElement_LOE_Used']) {
		if(!screenTemplatesContain($screenOrScreenType, 'saveButton')) {
			print "<div id=\"floating-list-of-entries-save-button\" class=\"\"><p>$saveButton</p></div>\n";
		}
	}	else {
		$saveButton = "";
	}

	$publishedFilters = is_array($settings['pubfilters']) ? $settings['pubfilters'] : array();

	// the screen's introductory text, from its Appearance tab, which the default top template prints
	$introductoryText = $screen ? $screen->introductoryText() : '';

	$thisTemplate = getTemplateToRender($type.'template', $screenOrScreenType);
	if($thisTemplate != "") {

		// process the template and output results
		include getTemplatePath($screenOrScreenType, $type."template");

		// if there are no page nav controls in any template, then print them out
		if($type == "top" AND !screenTemplatesContain($screenOrScreenType, 'pageNavControls')) {
			print $pageNavControls;
		}
	}

	// output the message text to the screen if it's not used in the custom templates somewhere
	if($type == "top" AND $messageText AND !screenTemplatesContain($screenOrScreenType, 'messageText')) {
		print "<p><center><b>$messageText</b></center></p>\n";
	}

}

// THIS FUNCTION PROCESSES THE REQUESTED BUTTONS AND GENERATES HTML PLUS SENDS BACK INFO ABOUT THAT BUTTON
// $caid is the id of this button,
// $thisCustomAction is all the settings for this button,
// $sid is the screen id
// $entry_id is the entry ID that should be altered when this button is clicked.  Only sent for inline buttons.  Looks like it is only ever a single ID of the main entry of the line where the button was clicked?
// $entry is the getData result package for this entry. Only sent from inline buttons, so that any PHP/HTML to be rendered inline has access to all the values of the current entry
function processCustomButton($caid, $thisCustomAction, $sid, $entry_id="", $entry="") {

	global $xoopsUser;
	$userGroups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
	if(!is_array($thisCustomAction['groups'])) {
		$thisCustomAction['groups'] = unserialize($thisCustomAction['groups']);	// under some circumstances, this might be serialized?  I think it's being unserialized by the getVar method before it gets this far, but anyway....
	}
	if(is_array($thisCustomAction['groups'])) {
		$groupOverlap = array_intersect($thisCustomAction['groups'], $userGroups);
		if(count((array) $groupOverlap) == 0) {
			return array();
		}
	}

	$screen_handler = xoops_getmodulehandler('screen', 'formulize');
	$screenObject = $screen_handler->get($sid);

	static $nameIdAddOn = 0; // used to give inline buttons unique names and ids

	$caElements = array();
	$caActions = array();
	$caValues = array();
	$caCode = array();
	$caHTML = array();
	$isHTML = false;
	foreach($thisCustomAction as $effectid=>$effectProperties) {
		if(!is_numeric($effectid)) { continue; } // effectid, as second key, could be buttontext, messagetext, etc, so ignore those and focus on actual effects which will have numeric keys
		$caElements[] = isset($effectProperties['element']) ? $effectProperties['element'] : null;
		$caActions[] = isset($effectProperties['action']) ? $effectProperties['action'] : null;
		$caValues[] = isset($effectProperties['value']) ? $effectProperties['value'] : null;
		if(isset($effectProperties['code'])) {
			$filename = "custom_code_".$effectid."_".$thisCustomAction['handle']."_".$screenObject->getVar('screen_handle').".php";
			$caPHP[] = strval(file_get_contents(XOOPS_ROOT_PATH.'/modules/formulize/code/'.$filename));
		} else {
			$caPHP[] = "";
		}
		if(isset($effectProperties['html'])) {
			$filename = "custom_html_".$effectid."_".$thisCustomAction['handle']."_".$screenObject->getVar('screen_handle').".php";
			$caHTML[$caid.'...'.$effectid.'...'.$entry_id] = strval(file_get_contents(XOOPS_ROOT_PATH.'/modules/formulize/code/'.$filename));
			$isHTML = true;
		} else {
			$caHTML[$caid.'...'.$effectid.'...'.$entry_id] = "";
		}

        // experimental... need all types of element values and actions, etc, to be worked out
        $useClickedText = false;
        if($entry_id AND $thisCustomAction['appearinline'] == 1 AND $thisCustomAction['applyto'] == 'inline' AND $effectProperties['element'] AND $effectProperties['action'] AND $effectProperties['value']) {
            $element_handler = xoops_getmodulehandler('elements', 'formulize');
            if($elementObject = $element_handler->get($effectProperties['element'])) {
                $dataHandler = new formulizeDataHandler($elementObject->getVar('id_form'));
                $elementValueInEntry = $dataHandler->getElementValueInEntry($entry_id, $elementObject);
                $valueToCheck = processButtonValue($effectProperties['value'], $entry_id);
                switch($effectProperties['action']) {
                    case 'replace':
                        $useClickedText = $elementValueInEntry == $valueToCheck ? true : false;
                        break;
                    case 'append':
                        $strFound = strstr((string)$elementValueInEntry, (string)$valueToCheck);
                        $useClickedText = $strFound===false ? false : true;
                        break;
                    case 'remove':
                        $strFound = strstr((string)$elementValueInEntry, (string)$valueToCheck);
                        $useClickedText = $strFound===false ? true : false;
                        break;

                }
            }
        }

	}

    // run HTML when there's no $entry, only if the code is not looking for $entry (not foolproof! but better than simply not running at all when there's no $entry)
    // need to run through all the code in advance of loop below because in the loop below we're caching the processing of the results and we don't want to cached results that are empty only because there's no $entry on this run through. There might be a valid $entry on a subsequent attempt
    $dollarEntryPresentInCode = false;
    foreach($caHTML as $key=>$thisHTML) {
        if(strstr($thisHTML,"\$entry") !== false) {
            $dollarEntryPresentInCode = true;
            break;
        }
    }
	if($isHTML AND ($entry OR !$dollarEntryPresentInCode)) { // code to be rendered in place
		static $cachedCAHTML = array(); // this function is called a few times...we want to generate the HTML only once
		$allHTML = "";
		foreach($caHTML as $key=>$thisHTML) {
			if(!isset($cachedCAHTML[$key])) {
                ob_start();
                eval(removeOpeningPHPTag($thisHTML));
 				$cachedCAHTML[$key] = ob_get_clean();
			}
			$allHTML .= $cachedCAHTML[$key];
		}
		$caCode = $allHTML;
	} else {
		$nameIdAddOn = $thisCustomAction['appearinline'] ? $entry_id : "";

        // figure out if the action(s) of the button have already been applied, and if so, use the clickedtext, otherwise use the buttontext
        // experimental... roughing this in with 'Shared' as the clickedtext
        $thisCustomAction['clickedtext'] = $thisCustomAction['buttontext'];
        if($caElements[0] == 192 AND strstr($thisCustomAction['buttontext'],'Share with Counsellor')) {
            $thisCustomAction['clickedtext'] = '[en]Shared[/en][fr]Partagé[/fr]';
        }

        if($useClickedText AND $caElements[0] == 192 AND strstr($thisCustomAction['buttontext'],'Share with Counsellor')) {
            $caCode = "<p>".$thisCustomAction['clickedtext']."</p>";
        } else {
            $caCode = "<input type=button style=\"cursor: pointer;\" name=\"" . $thisCustomAction['handle'] . "$nameIdAddOn\" id=\"" . $thisCustomAction['handle'] . "$nameIdAddOn\" value=\"" . trans($thisCustomAction['buttontext']) . "\" onclick=\"javascript:customButtonProcess('$caid', '$entry_id', '".trans(str_replace("'","\'",$thisCustomAction['popuptext']))."');\">\n";
        }

        $buttonTextToUse = $useClickedText ? $thisCustomAction['clickedtext'] : $thisCustomAction['buttontext'];

	}

	return array(0=>$caCode, 1=>$caElements, 2=>$caActions, 3=>$caValues, 4=>$thisCustomAction['messagetext'], 5=>$thisCustomAction['applyto'], 6=>$caPHP, 7=>$thisCustomAction['appearinline']);
}

// THIS FUNCTION PROCESSES THE VALUE FOR A BUTTON, HANDLING PHP CODE IF NECESSARY
// buttonValue is the declared value the button is supposed to apply to the element
// entry_id is the ID number of the entry that is being affected by the button
function processButtonValue($buttonValue, $entry_id) {
    $valueToWrite = $buttonValue;
    $GLOBALS['formulize_thisEntryId'] = $entry_id; // sent up to global scope so it can be accessed by the gatherHiddenValues function without the user having to type ", $id" in the function call
    $formulize_thisEntryId = $entry_id;
    $formulize_lvoverride = false;
    if(strstr($buttonValue, "\$value")) {
			  $value = '';
        eval(removeOpeningPHPTag($buttonValue));
        $valueToWrite = $value;
    }
    $GLOBALS['formulize_lvoverride'] = $formulize_lvoverride; // kludgy way to pass it back when we might need to listen for it in writeElementValue!
    return $valueToWrite;
}

// THIS FUNCTION PROCESSES CLICKED CUSTOM BUTTONS
function processClickedCustomButton($clickedElements, $clickedValues, $clickedActions, $clickedMessageText, $clickedApplyTo, $caPHP, $caInline, $screen) {

	if(!is_numeric($_POST['caid'])) { return; } // 'caid' might be set in post, but we're not processing anything unless there actually is a value there

	static $gatheredSelectedEntries = false;
	if(!$gatheredSelectedEntries) {
		$GLOBALS['formulize_selectedEntries'] = array();
		foreach($_POST as $k=>$v) { // gather entries list from the selected entries
			if(substr($k, 0, 7) == "delete_" AND $v != "") {
				$GLOBALS['formulize_selectedEntries'][substr($k, 7)] = substr($k, 7); // make sure key and value are the same, so the special function below works inside the custom button's own logic
			}
		}
		$gatheredSelectedEntries = true;
	}

	if($clickedApplyTo == "custom_code" OR $clickedApplyTo == "custom_code_once") {
		$formulize_entryIds = array(); // The entries the button will affect
		if(isset($_POST['caentries'])) { // if this button was an inline button
			if($_POST['caentries'] != "") {
				$caEntriesTemp = explode(",", htmlspecialchars(strip_tags($_POST['caentries'])));
				foreach($caEntriesTemp as $id=>$val) {
					$formulize_entryIds[] = intval($val);
				}
			}
		}
		if(count((array) $formulize_entryIds) == 0 AND count((array) $GLOBALS['formulize_selectedEntries']) == 0) {
			$formulize_entryIds[] = "";
		} elseif(count((array) $formulize_entryIds) == 0) { // if this is not an inline button and there are selected entries, use them (inline buttons override selected checkboxes in this case for now)
			$formulize_entryIds = array_map('intval', $GLOBALS['formulize_selectedEntries']);
		}
		foreach($caPHP as $thisCustomCode) {
			if($clickedApplyTo == "custom_code") {
				foreach($formulize_entryIds as $formulize_thisEntryId) {
					$GLOBALS['formulize_thisEntryId'] = $formulize_thisEntryId;
					eval(removeOpeningPHPTag($thisCustomCode));
				}
			} elseif($clickedApplyTo == "custom_code_once") {
				// Assign values to the global scope for legacy reasons
				$GLOBALS['formulize_entryIds'] = $formulize_entryIds;
				eval(removeOpeningPHPTag($thisCustomCode));
			}
		}
	} else {

		$caEntries = array(); // click applied entries, ie: which entry does the button affect
		$csEntries = array(); // click source entries, ie: which entry do we gather hidden values from
		// need to handle "all" case by getting list of all entries in form
		if($clickedApplyTo == "selected") {
			$caEntries = $GLOBALS['formulize_selectedEntries'];
			$csEntries = $caEntries;
		} elseif($clickedApplyTo == "inline") {
			$caEntriesTemp = explode(",", htmlspecialchars(strip_tags($_POST['caentries'])));
			foreach($caEntriesTemp as $id=>$val) {
				$caEntries[$id] = $val; // make sure key and value are the same, so the special function below works inside the custom button's own logic (we need the $entry id to be the key).
			}
			$csEntries = $caEntries;
		} elseif(strstr($clickedApplyTo, "new_per_selected")) {
			foreach($GLOBALS['formulize_selectedEntries'] as $id=>$val) {
				$caEntries[$id] = "new"; // add one new entry for each box that is checked
				$csEntries[$id] = $val;
			}
		} else {
			// Default for 'new' and 'new_x' results in the same 'new' value being used
			$caEntries[0] = 'new';
			if($caInline) {
				$csEntriesTemp = explode(",", htmlspecialchars(strip_tags($_POST['caentries'])));
				$csEntries[0] = $csEntriesTemp[0];
			} else {
				$csEntries[0] = $GLOBALS['formulize_selectedEntries'][array_key_first($GLOBALS['formulize_selectedEntries'])];
			}
		}

		// process changes to each entry
		global $xoopsUser;
		$customButtonUid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$elementObject = $element_handler->get($clickedElements[0]);
		$formId = $elementObject->getVar('id_form');
		$data_handler = new formulizeDataHandler($formId);
		$config_handler = xoops_gethandler('config');
		$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
		$useOldCustomButtonEffectWriting = $formulizeConfig['useOldCustomButtonEffectWriting'];
		$newEntriesToNotifyAbout = array();
		$updatedEntriesToNotifyAbout = array();
		foreach($caEntries as $id=>$thisEntry) { // loop through all the entries this button click applies to
			// Permission gate: the active user must be allowed to modify the entry this button affects
			if(!formulizePermHandler::user_can_edit_entry($formId, $customButtonUid, $thisEntry)) {
				continue;
			}
			$maxIdReq = 0;
			$needToSetOwner = false;
			$valuesToWrite = array();
			for($ixz=0;$ixz<count((array) $clickedElements);$ixz++) { // loop through all actions for this button
				if($thisEntry == "new" AND $maxIdReq > 0) { // for multiple effects on the same button, when the button applies to a new entry, reuse the initial id_req that was created during the first effect
					$thisEntry = $maxIdReq;
					$needToSetOwner = true;
				}
                $valueToWrite = processButtonValue($clickedValues[$ixz], $csEntries[$id]);
				if($useOldCustomButtonEffectWriting) {
					$formulize_lvoverride = $GLOBALS['formulize_lvoverride'];
					$maxIdReq = writeElementValue("", $clickedElements[$ixz], $thisEntry, $valueToWrite, $clickedActions[$ixz], "", $formulize_lvoverride, $csEntries[$id]);
				} else {
					$valuesToWrite[$clickedElements[$ixz]] = $valueToWrite;
				}
			}
			if(count($valuesToWrite)>0) {
				if($maxIdReq = $data_handler->writeEntry($thisEntry, $valuesToWrite)) {
					if($thisEntry == "new") {
						$newEntriesToNotifyAbout[] = $maxIdReq;
					} else {
						$updatedEntriesToNotifyAbout[] = $maxIdReq;
					}
				}
			}
			if($maxIdReq) {
                // NOTE: if there are derived values involving something other than the fid of the updated form, and the frid of the screen, then they won't be updated when this custom button is clicked!!
                $frid = $screen ? $screen->getVar('frid') : 0;
                formulize_updateDerivedValues($maxIdReq, $formId, $frid);
				if($needToSetOwner) {
					$newOwner = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
        			$data_handler->setEntryOwnerGroups($newOwner, $maxIdReq);
				}
            }
		}
		if(!empty($newEntriesToNotifyAbout)) {
			sendNotifications($formId, 'new_entry', $newEntriesToNotifyAbout);
		}
		if(!empty($updatedEntriesToNotifyAbout)) {
			sendNotifications($formId, 'update_entry', $updatedEntriesToNotifyAbout);
		}
	}
	return $clickedMessageText;
}

// THIS FUNCTION IS USED ONLY IN LIST OF ENTRIES SCREENS, IN THE VALUES OF CUSTOM BUTTONS
// Use this to gather a specified hidden value for the current entry being processed
// The key of $caEntries above MUST be set to the entry that was selected, or else this will not work
// This function is meant to be called from inside the eval call above where the custom buttons are evaluated
// This function is only meant to work with situations where someone has actually selected an entry (or clicked inline)
// THIS FUNCTION DOES NOT WORK PROPERLY IF THE VALUE BEING SELECTED IS AN ARRAY... THE INCLUSION OF THE ARRAYS AS HIDDEN VALUES FAILS
function gatherHiddenValue($handle) {
	global $formulize_thisEntryId;
	if(isset($_POST["hiddencolumn_" . $formulize_thisEntryId . "_" . $handle])) {
		$returnValue = explode('=]-!', $_POST["hiddencolumn_" . $formulize_thisEntryId . "_" . $handle]);
		if($returnValue === false) {
			return false;
		} elseif(count((array) $returnValue)==1) {
			return htmlspecialchars(strip_tags($returnValue[0]));
		} else {
			$cleanValues = array();
			foreach($returnValue as $thisValue) {
				$cleanValues[] = htmlspecialchars(strip_tags($thisValue));
			}
			return $cleanValues;
		}
	} else {
		return false;
	}
}

function gatherHiddenValues($handle) {
	global $formulize_entryIds;
	$returnValues = array();
	if (count($formulize_entryIds) == 1 && isset($formulize_entryIds[0]) && $formulize_entryIds[0] == "") {
		return $returnValues;
	}
	foreach ($formulize_entryIds as $entryId) {
		if (isset($_POST["hiddencolumn_" . $entryId . "_" . $handle])) {
			$returnValue = explode('=]-!', $_POST["hiddencolumn_" . $entryId . "_" . $handle]);
			if ($returnValue === false) {
				$returnValues[$entryId] = false;
			} elseif (count((array) $returnValue) == 1) {
				$returnValues[$entryId] = htmlspecialchars(strip_tags($returnValue[0]));
			} else {
				$cleanValues = array();
				foreach ($returnValue as $thisValue) {
					$cleanValues[] = htmlspecialchars(strip_tags($thisValue));
				}
				$returnValues[$entryId] = $cleanValues;
			}
		} else {
			$returnValues[$entryId] = false;
		}
	}
	return $returnValues;
}

// THIS FUNCTION GENERATES HTML FOR ANY BUTTONS THAT ARE REQUESTED
function formulize_screenLOEButton($button, $buttonText, $settings, $fid, $frid, $colhandles, $flatcols, $pubstart, $loadOnlyView, $calc_cols, $calc_calcs, $calc_blanks, $calc_grouping, $effectiveSingle, $lastloaded, $currentview, $endstandard, $pickgroups, $viewoptions, $loadviewname, $advcalc_acid, $screen) {
  static $importExportCleanupDone = false;
	if($buttonText) {
		$buttonText = trans($buttonText);
		switch ($button) {
			case "moreActions":
				$screenOrScreenType = is_object($screen) ? $screen : 'listOfEntries';
				$rendered = renderVariableTemplate('moreActionsButton', $screenOrScreenType, array('buttonText' => $buttonText));
				if ($rendered !== false) { return $rendered; }
				return "<input type='button' class='formulize_button' id='formulize_$button' name='moreActions' value='$buttonText' onclick='showMoreActionButtons();'></input>";
				break;
			case "modifyScreenLink":
				$firstAppId = formulize_getFirstApplicationForForm($screen->getVar('fid'));
        $url = XOOPS_URL . "/modules/formulize/admin/ui.php?page=screen&sid=".$screen->getVar('sid')."&fid=".$screen->getVar('fid')."&aid=".intval($firstAppId);
				$link = "<a href='".$url."'>" . $buttonText . "</a>";
				return $link;
				break;
			case "changeColsButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=changecols value='" . $buttonText . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/changecols.php?fid=$fid&frid=$frid&cols=$colhandles');\"></input>";
				break;
			case "calcButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=calculations value='" . $buttonText . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/pickcalcs.php?fid=$fid&frid=$frid&calc_cols=".($calc_cols ? urlencode($calc_cols) : "")."&calc_calcs=".($calc_calcs ? urlencode($calc_calcs) : "")."&calc_blanks=".($calc_blanks ? urlencode($calc_blanks) : "")."&calc_grouping=".($calc_grouping ? urlencode($calc_grouping) : "") ."&cols=".($colhandles ? urlencode($colhandles) : "")."');\"></input>";
				break;
			case "proceduresButton":
				// only if any procedures (advanced calculations) are defined for this form
				$procedureHandler = xoops_getmodulehandler('advancedCalculation','formulize');
				$procList = $procedureHandler->getList($fid);
				if(is_array($procList) AND count((array) $procList) > 0) {
				  return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=advcalculations value='" . $buttonText . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/pickadvcalcs.php?fid=$fid&frid=$frid&$advcalc_acid');\"></input>";
				} else {
					return false;
				}
				break;
			case "exportCalcsButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=export value='" . $buttonText . "' onclick=\"javascript:showExport();\"></input>";
				break;
			case "exportButton":
			case "importButton":
				// need to write the query to the cache folder so it can be picked up when needed
				$exportTime = formulize_catchAndWriteExportQuery($fid);
				if($button == "exportButton") {
					return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=export value='" . $buttonText . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/export.php?fid=$fid&frid=$frid&cols=$colhandles&eq=$exportTime');\"></input>";
				} else {
					return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=impdata value='" . $buttonText . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/import.php?fid=$fid&eq=$exportTime');\"></input>";
				}
				break;
			case "addButton":
				$addNewParam = ($effectiveSingle == "off") ? "'single'" : ""; // force the addNew behaviour to single entry unless this button is being used on a single entry form, in which case we don't need to force anything
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=addentry value='" . $buttonText . "' onclick=\"javascript:addNew($addNewParam);\"></input>";
				break;
			case "addMultiButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=addentry value='" . $buttonText . "' onclick=\"javascript:addNew();\"></input>";
				break;
			case "addProxyButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=addentry value='" . $buttonText . "' onclick=\"javascript:addNew('proxy');\"></input>";
				break;
			case "notifButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=notbutton value='". $buttonText . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/setnot.php?fid=$fid');\"></input>";
				break;
			case "cloneButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=clonesel value='" . $buttonText . "' onclick=\"javascript:confirmClone();\"></input>";
				break;
			case "deleteButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=deletesel value='" . $buttonText . "' onclick=\"javascript:confirmDel();\"></input>";
				break;
			case "selectAllButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=sellall value='" . $buttonText . "' onclick=selectAll(this.check); ></input>";
				break;
			case "clearSelectButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=clearall value='" . $buttonText . "' onclick=unselectAll(this.uncheck); ></input>";
				break;
			case "resetViewButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=resetviewbutton value='" . $buttonText . "' onclick=\"javascript:showLoadingReset();\"></input>";
				break;
			case "saveViewButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=save value='" . $buttonText . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/save.php?fid=$fid&frid=$frid&lastloaded=$lastloaded&cols=$flatcols&currentview=$currentview&loadonlyview=$loadOnlyView');\"></input>";
				break;
			case "deleteViewButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=delete value='" . $buttonText . "' onclick=\"javascript:delete_view('$pubstart', '$endstandard');\"></input>";
				break;
			case "currentViewList":
				$templateVars = array(
					'buttonText'   => $buttonText,
					'viewoptions'  => $viewoptions,
					'viewitems'    => isset($settings['viewitems']) ? $settings['viewitems'] : array(),
					'currentview'  => $currentview,
					'pickgroups'   => $pickgroups,
					'endstandard'  => $endstandard,
					'loadviewname' => $loadviewname,
					'loadOnlyView' => $loadOnlyView,
					'fid'          => $fid,
					'frid'         => $frid,
				);
				$screenOrScreenType = is_object($screen) ? $screen : 'listOfEntries';
				$rendered = renderVariableTemplate('currentViewList', $screenOrScreenType, $templateVars);
				if($rendered !== false) {
					return $rendered;
				}
				$currentViewList = "<div class='currentViewList'><div class='currentViewList-caption'><b>" . $buttonText . "</b></div><div class='currentViewList-list'><SELECT name=currentview id=currentview size=1 onchange=\"javascript:change_view(this.form, '$pickgroups', '$endstandard');\">\n";
				$currentViewList .= $viewoptions;
				$currentViewList .= "\n</SELECT></div>\n";
				if(!$loadviewname AND strstr($currentview, ",") AND !$loadOnlyView) {
					$currentViewList .= "<div class='currentViewList-button'><input type=button name=pickdiffgroup value='" . _formulize_DE_PICKDIFFGROUP . "' onclick=\"javascript:showPop('" . XOOPS_URL . "/modules/formulize/include/changescope.php?fid=$fid&frid=$frid&scope=$currentview');\"></input></div>";
				}
				$currentViewList .= '</div>';
				return $currentViewList;
				break;
			case "saveButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=deSaveButton value='" . $buttonText . "' onclick=\"javascript:showLoading();\"></input>";
			case "goButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=deSubmitButton value='" . $buttonText . "' onclick=\"javascript:showLoading();\"></input>";
				break;
			case "globalQuickSearch":
				return "<input type=text id=\"formulize_$button\" name=\"global_search\" value='" . $settings['global_search'] . "' onchange=\"javascript:window.document.controls.ventry.value = '';\"></input>";
				break;
			case "changeOwnerButton":
				return "<input type=button class=\"formulize_button\" id=\"formulize_$button\" name=updateowner value='" . $buttonText . "' onclick=\"javascript:selectOwner();\"></input>";
				break;
		}
	} elseif($button == "currentViewList") { // must always set a currentview value in POST even if the list is not visible
		return "<input type=hidden name=currentview value='$currentview'></input>\n";
	} else {
		return false;
	}
}

// THIS FUNCTION HANDLES GATHERING A DATASET FOR DISPLAY IN THE LIST
// $sort and $order are two separate parallel strings, optionally comma separated for multi column sorts
// $listEntryId is an entry id in the main form, from the le= URL parameter, to show only that entry. 0 for no limit
function formulize_gatherDataSet($settings, $searches, $sort, $order, $frid, $fid, $scope, $screen=null, $currentURL="", $forcequery = 0, $listEntryId = 0) {

	// If composite data mode is active (Users/Groups management), delegate to the composite function
	if (isset($GLOBALS['formulize_compositeDataMode'])) {
		include_once XOOPS_ROOT_PATH . '/modules/formulize/include/usersAndGroups.php';
		return formulize_gatherCompositeDataSet($settings, $searches, $sort, $order, $frid, $fid, $scope, $screen, $currentURL, $forcequery);
	}

	global $xoopsUser;

	if (!is_array($searches))
		$searches = array();

	// setup "flatScope" so we can compare arrays of groups that make up the scope, from page load to pageload
	if(is_array($scope)) {
		$flatScope = serialize($scope);
	} else {
		$flatScope = $scope;
	}
	$flatScope = md5($flatScope); // has so it doesn't look like a SQL injection to server security software

	list($filter, $searches) = formulize_listFilterFromSearches($settings, $searches, $listEntryId);

	$filterToCompare = is_array($filter) ? serialize($filter) : $filter;
	$filterToCompare = md5($filterToCompare); // has so it doesn't look like a SQL injection to server security software

	$regeneratePageNumbers = false;

	// if something changed, then we need to redo the page numbers
	if(!isset($_POST['lastentry']) AND ((isset($_POST['formulize_previous_filter']) AND $filterToCompare != $_POST['formulize_previous_filter']) OR (isset($_POST['formulize_previous_scope']) AND $flatScope != $_POST['formulize_previous_scope']))) {
			$regeneratePageNumbers = true;
		}
	$formulize_LOEPageSize = is_object($screen) ? $screen->getVar('entriesperpage') : 10;
  $formulize_LOEPageSize = (isset($_POST['formulize_entriesPerPage']) AND $_POST['formulize_entriesPerPage'] !== "") ? intval($_POST['formulize_entriesPerPage']) : $formulize_LOEPageSize;
	if($formulize_LOEPageSize) {
	  $limitStart = (isset($_POST['formulize_LOEPageStart']) AND !$regeneratePageNumbers) ? intval($_POST['formulize_LOEPageStart']) : 0;
	  $limitSize = $formulize_LOEPageSize;
	} else {
	  $limitStart = 0;
	  $limitSize = 0;
	}

	writeToFormulizeLog(array(
		'formulize_event'=>'gathering-data-for-list-of-entries',
		'user_id'=>($xoopsUser ? $xoopsUser->getVar('uid') : 0),
		'form_id'=>$fid,
		'screen_id'=>(is_object($screen) ? $screen->getVar('sid') : 0),
		'searches'=>json_encode($searches, JSON_NUMERIC_CHECK),
		'sort'=>$sort,
		'order'=>$order,
		'scope'=>$scope,
		'limit_start'=>$limitStart,
		'page_size'=>$formulize_LOEPageSize
	));

		$GLOBALS['formulize_getCountForPageNumbers'] = true; // flag used to trigger setting of the count of entries in the dataset
        $GLOBALS['formulize_setBaseQueryForCalcs'] = true; // flag used to trigger setting of the basequery for calculations
        $GLOBALS['formulize_setQueryForExport'] = true;
        $filter = formulize_addFundamentalFiltersToListFilter($filter, $screen);
		$data = getData($frid, $fid, $filter, "AND", $scope, $limitStart, $limitSize, $sort, $order, $forcequery);

		// if we deleted entries and the current page is now empty, then shunt back 1 page
		if(count((array) $data)==0 AND isset($_POST['delconfirmed']) AND $_POST['delconfirmed'] AND $limitStart > 0) {
			$_POST['formulize_LOEPageStart'] = $_POST['formulize_LOEPageStart']-$formulize_LOEPageSize;
			$data = getData($frid, $fid, $filter, "AND", $scope, ($limitStart-$formulize_LOEPageSize), $limitSize, $sort, $order, $forcequery);
		}

	if($currentURL=="") { return array(0=>"", 1=>"", 2=>""); } //current URL should only be "" if this is called directly by the special formulize_getCalcs function

	// must start drawing interface here, since we need to include those hidden form elements below...
	$drawResetForm = true;
	$useWorking = true;
	if($screen) {
		$drawResetForm = $screen->getVar('usereset') == "" ? false : true;
		$useWorking = !$screen->getVar('useworkingmsg') ? false : true;
	}

	$to_return[0] = $data;
	$to_return[1] = $regeneratePageNumbers;
	$to_return[2] = $filterToCompare;
	$to_return[3] = $flatScope;
	return $to_return;
}

/**
 * The filter a list's searches make, for getData(): the searches on its columns, with the global search added to each
 * column it shows, and the entry asked for with le=, if any. The fundamental filters are added separately, by
 * formulize_addFundamentalFiltersToListFilter(), because the filter without them is what tells one page load from the next.
 * @param array $settings The list's settings. oldcols and global_search are used.
 * @param array $searches handle => the search on that column
 * @param int $listEntryId An entry id in the main form, to show only that entry. 0 for no limit
 * @return array The filter, and the searches with the global search added to them
 */
function formulize_listFilterFromSearches($settings, $searches, $listEntryId = 0) {
	if (!is_array($searches)) {
		$searches = array();
	}
	$showcols = explode(",", $settings['oldcols']);
	if ($settings['global_search']) {
		foreach($showcols as $column) {
			// OR: rather than bare OR, since this constructs the OR group syntax programmatically and an all-capitals global
			// search term (a country code, an acronym) must still be read as an OR search rather than a literal search.
			if (!empty($searches[$column])) {
				$searches[$column] .= "//OR:" . $settings['global_search'];
			} else {
				$searches[$column] = "OR:" . $settings['global_search'];
			}
		}
	}

	$filter = formulize_parseSearchesIntoFilter($searches);

	// AND on the entry asked for with le=, if any. A filter term that is only a number is the main form's entry id, see formulize_parseFilter()
	// done before $filterToCompare is worked out, so a different le= goes back to the first page
	$listEntryId = intval($listEntryId);
	if($listEntryId > 0) {
		if(is_array($filter)) {
			$filter[] = array(0 => "and", 1 => (string) $listEntryId);
		} elseif($filter) {
			$filter .= "][" . $listEntryId;
		} else {
			$filter = (string) $listEntryId;
		}
	}
	return array($filter, $searches);
}

/**
 * A list's filter with the screen's fundamental filters added, which apply whatever the searches are. Saved view searches
 * that are treated as fundamental are among them, see enforceSearchesAsFundamentalFilters().
 * @param array|string $filter The filter from formulize_listFilterFromSearches()
 * @param object|null $screen The list screen, if there is one
 * @return array|string The filter for getData()
 */
function formulize_addFundamentalFiltersToListFilter($filter, $screen) {
	if($screen) {
		$fundamental_filters = $screen->getVar('fundamental_filters');
		if(is_array($fundamental_filters) AND count($fundamental_filters)>0) {
			$filter = array('fundamental_filters'=>$fundamental_filters, 'active_filters'=>$filter);
		}
	}
	return $filter;
}

/**
 * A query selecting the entries a list is showing, in the form a column belongs to, for the column's filters to take their
 * options from, so they only offer values that some entry in the list has. displayEntries() records what the list is
 * showing while it draws, in $GLOBALS['formulize_listContextForFilters'], and outside a list this returns nothing, so
 * filters offer what they always have.
 *
 * Every search applies except the column's own, so values can still be added to the ones picked in it, and the fundamental
 * filters and the scope always apply. A !hidden! search on the column is its own search too: it's the column's
 * search_<handle> value, and whatever the column's filter submits replaces it.
 *
 * @param string $handle The column: an element handle, or a metadata field of the list's main form
 * @return string SQL selecting entry ids in the column's form, or empty if nothing limits the options
 * @formulizeElement $handle one
 */
function formulize_listEntriesSQLForColumn($handle) {
	$context = isset($GLOBALS['formulize_listContextForFilters']) ? $GLOBALS['formulize_listContextForFilters'] : null;
	if(!$context) {
		return '';
	}
	// columns with no search of their own all make the same filter, so they share one query
	static $queries = array();
	$searches = $context['searches'];
	unset($searches[$handle]);
	list($filter) = formulize_listFilterFromSearches($context['settings'], $searches, $context['listEntryId']);
	$filter = formulize_addFundamentalFiltersToListFilter($filter, $context['screen']);
	$queryKey = md5(serialize(array($context['frid'], $context['fid'], $filter, $context['scope'])));
	if(!array_key_exists($queryKey, $queries)) {
		$queries[$queryKey] = formulize_buildListEntriesQuery($context['frid'], $context['fid'], $filter, $context['scope']);
	}
	$query = $queries[$queryKey];
	if(!$query OR $query['isUserTableForm']) {
		return '';
	}
	if(isMetaDataField($handle)) {
		$columnFid = intval($context['fid']);
	} else {
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		if(!$elementObject = $element_handler->get($handle)) {
			return '';
		}
		$columnFid = intval($elementObject->getVar('id_form'));
	}
	if($columnFid == intval($context['fid'])) {
		return "SELECT DISTINCT main.entry_id ".$query['main'];
	}
	// a connected form's alias is f and its position in the relationship's forms, as in dataExtraction()
	$positions = array_keys((array) $query['linkformids'], $columnFid);
	if(!$positions OR !isset($query['connected'][$positions[0]])) {
		return '';
	}
	return "SELECT DISTINCT f".intval($positions[0]).".entry_id ".$query['connected'][$positions[0]];
}

/**
 * Build the FROM ... WHERE for the entries a list's query would gather, without running it. See the
 * formulize_returnAfterSettingListEntriesQuery flag in dataExtraction(). The flags the list's own query uses are put aside
 * while this one is built, so it doesn't count entries, or replace the queries for calculations and export.
 * @param int $frid The relationship
 * @param int $fid The main form
 * @param array|string $filter The filter, as for getData()
 * @param array|string $scope The scope, as for getData()
 * @return array|null 'main' and 'connected' FROM ... WHERE clauses, 'linkformids' and 'isUserTableForm', or null if there's no such query, as for a table form
 */
function formulize_buildListEntriesQuery($frid, $fid, $filter, $scope) {
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$formObject = $form_handler->get($fid);
	if(!$formObject OR $formObject->getVar('tableform')) {
		return null; // a table form's data is read another way, which would run the query
	}
	$flagsToSetAside = array('formulize_getCountForPageNumbers', 'formulize_setBaseQueryForCalcs', 'formulize_setQueryForExport', 'formulize_returnAfterSettingBaseQuery', 'formulize_doNotCacheDataSet');
	$setAside = array();
	foreach($flagsToSetAside as $flag) {
		if(isset($GLOBALS[$flag])) {
			$setAside[$flag] = $GLOBALS[$flag];
			unset($GLOBALS[$flag]);
		}
	}
	unset($GLOBALS['formulize_queryForListEntries']);
	$GLOBALS['formulize_returnAfterSettingListEntriesQuery'] = true;
	$GLOBALS['formulize_doNotCacheDataSet'] = true; // what comes back is only true, which isn't a dataset to keep
	// a cache key of its own, so a cached dataset with the same filter can't be returned in place of building the query
	getData($frid, $fid, $filter, "AND", $scope, "", "", "", "", false, 0, false, "", false, false, null, 'formulize_listEntriesQuery');
	unset($GLOBALS['formulize_returnAfterSettingListEntriesQuery'], $GLOBALS['formulize_doNotCacheDataSet']);
	$query = isset($GLOBALS['formulize_queryForListEntries']) ? $GLOBALS['formulize_queryForListEntries'] : null;
	unset($GLOBALS['formulize_queryForListEntries']);
	foreach($setAside as $flag=>$value) {
		$GLOBALS[$flag] = $value;
	}
	return $query;
}

// THIS FUNCTION CALCULATES THE NUMBER OF PAGES AND DRAWS HTML FOR NAVIGATING THEM
function formulize_LOEbuildPageNav($screen, $regeneratePageNumbers) {

    // setup default navigation
    $pageNav = "";

    if(isset($_POST['hlist']) AND $_POST['hlist']) {
		// return no navigation controls if the list is hidden.
		return array("","","");
	}

	$numberPerPage = is_object($screen) ? $screen->getVar('entriesperpage') : 10;
 	$numberPerPage = (isset($_POST['formulize_entriesPerPage']) AND intval($_POST['formulize_entriesPerPage']) > 0) ? intval($_POST['formulize_entriesPerPage']) : $numberPerPage;

	// regenerate essentially causes the user to jump back to page 0 because something about the dataset has fundamentally changed (like a new search term or something)
	$formulize_LOEPageStart = (isset($_POST['formulize_LOEPageStart']) AND !$regeneratePageNumbers) ? intval($_POST['formulize_LOEPageStart']) : 0;
	if($formulize_LOEPageStart < $numberPerPage) {
		$formulize_LOEPageStart = 0;
	}
 	$userPageNumber = $formulize_LOEPageStart > 0 ? ($formulize_LOEPageStart / $numberPerPage) + 1 : 1;

    $lastEntryNumber = $numberPerPage > 0 ? $numberPerPage*($userPageNumber) : $GLOBALS['formulize_countMasterResultsForPageNumbers'];
    $lastEntryNumber = $lastEntryNumber > $GLOBALS['formulize_countMasterResultsForPageNumbers'] ? $GLOBALS['formulize_countMasterResultsForPageNumbers'] : $lastEntryNumber;
    $firstEntryNumber = $GLOBALS['formulize_countMasterResultsForPageNumbers'] > 0 ? ((($userPageNumber-1)*$numberPerPage)+1) : 0;
	// Split the leading label ("Showing entries: ") into its own span so themes can
	// hide it on small screens and show just the numbers. The label is whatever
	// precedes the first numeric placeholder in the language string.
	$totalFormat = _AM_FORMULIZE_LOE_TOTAL;
	$firstPlaceholder = strpos($totalFormat, '%d');
	$totalLabel = $firstPlaceholder !== false ? substr($totalFormat, 0, $firstPlaceholder) : '';
	$totalNumbersFormat = $firstPlaceholder !== false ? substr($totalFormat, $firstPlaceholder) : $totalFormat;
	$totalNumbers = sprintf($totalNumbersFormat, $firstEntryNumber, $lastEntryNumber, $GLOBALS['formulize_countMasterResultsForPageNumbers']);
	$entryTotals = "<span class=\"page-navigation-total\"><span class=\"page-navigation-total__label\">".$totalLabel."</span>".$totalNumbers."</span>\n";

    $entriesPerPageSelector = "<select name='formulize_entriesPerPage'>";
    $maxPerPage = $GLOBALS['formulize_countMasterResultsForPageNumbers']+9 < 100 ? $GLOBALS['formulize_countMasterResultsForPageNumbers']+9 : 100;
    for($i=10;$i<=$maxPerPage;$i=$i+10) {
        if($numberPerPage < $i AND $numberPerPage > $i-10) {
            $entriesPerPageSelector .= "<option value=$numberPerPage selected>$numberPerPage / "._AM_FORMULIZE_LOE_ONPAGE."</option>";
        }
        $selected = $i == $numberPerPage ? "selected" : "";
        $entriesPerPageSelector .= "<option value=$i $selected>$i / "._AM_FORMULIZE_LOE_ONPAGE."</option>";
    }
    if($numberPerPage > $i-10) {
        $entriesPerPageSelector .= "<option value=$numberPerPage selected>$numberPerPage / "._AM_FORMULIZE_LOE_ONPAGE."</option>";
    }
    $entriesPerPageSelector .= '</select>';

    if($numberPerPage > 0) {
        $allPageStarts = array();
        $pageNumbers = 0;
        for($i = 0; $i < $GLOBALS['formulize_countMasterResultsForPageNumbers']; $i = $i + $numberPerPage) {
            $pageNumbers++;
            $allPageStarts[$pageNumbers] = $i;
        }

        if($pageNumbers > 9) {
            if($userPageNumber < 6) {
                $firstDisplayPage = 1;
                $lastDisplayPage = 9;
            } elseif($userPageNumber + 4 > $pageNumbers) { // too close to the end
                $firstDisplayPage = $userPageNumber - 4 - ($userPageNumber+4-$pageNumbers); // the previous four, plus the difference by which we're over the end when we add 4
                $lastDisplayPage = $pageNumbers;
            } else { // somewhere in the middle
                $firstDisplayPage = $userPageNumber - 4;
                $lastDisplayPage = $userPageNumber + 4;
            }
        } else {
            $firstDisplayPage = 1;
            $lastDisplayPage = $pageNumbers;
        }

				$jsFunctionName = 'pageJump';

				// allow a theme/screen to fully own the pagination markup via a
				// pageNavControls variable template, exposing the page state so it can
				// build whatever controls it likes. Falls back to the default markup.
				$screenOrScreenType = is_object($screen) ? $screen : 'listOfEntries';
				$pageNavTemplateVars = array(
					'currentPage'            => $userPageNumber,
					'totalPages'             => $pageNumbers,
					'numberPerPage'          => $numberPerPage,
					'totalEntries'           => $GLOBALS['formulize_countMasterResultsForPageNumbers'],
					'pageStart'              => $formulize_LOEPageStart,
					'firstEntry'             => $firstEntryNumber,
					'lastEntry'              => $lastEntryNumber,
					'firstDisplayPage'       => $firstDisplayPage,
					'lastDisplayPage'        => $lastDisplayPage,
					'pageStarts'             => $allPageStarts,
					'jsFunction'             => $jsFunctionName,
					'entriesPerPageSelector' => $entriesPerPageSelector,
				);
				$rendered = renderVariableTemplate('pageNavControls', $screenOrScreenType, $pageNavTemplateVars);
				$pageNav = ($rendered !== false)
					? $rendered
					: formulize_buildPageNavMarkup($jsFunctionName, $numberPerPage, $formulize_LOEPageStart, $firstDisplayPage, $lastDisplayPage, $pageNumbers, $entriesPerPageSelector);

    }

	return array($pageNav,$entryTotals,$entriesPerPageSelector);
}


// this function extracts the handles from a string (template)
function extractHandles($filterTypes, $templateString) {
	// generate a string containing search boxes to match for
	$searchString = implode("|", $filterTypes);

	// match all the search box prefix and their handlers
	// example: preg_match_all('/(\$quickDateRange|\$quickFilter)[a-zA-Z0-9_]+/', $screen->getTemplate('toptemplate'), $handlerOutArray);
	preg_match_all('/('.$searchString.')[a-zA-Z0-9_]+/', $templateString, $result);

	// remove all the searchbox prefix
	$handles = $result[0];
	if(is_array($handles)) {
	$handles = preg_replace('/('.$searchString.')/', '', $handles);
		return $handles;
	} else {
		return array();
	}

}

// this function unpacks the defaultview property of the screen object, and determines which one applies to the current user, if any
// first param is the defaultview property from the screen object
function getDefaultViewForActiveUser($loadview) {
	global $xoopsUser;
	$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
	$foundAView = false;
	// Search for group user belongs to in list of default views
	foreach(array_keys((array)$loadview) as $checkGroup) {
		// First group/default view found that user belongs to will be set
		if(in_array($checkGroup, $groups)) {
		  $loadview = $loadview[$checkGroup];
		  $foundAView = true;
		  break;
		}
	  }
	if(!$foundAView) {
	  $loadview = null;
	}
	return $loadview;

}

