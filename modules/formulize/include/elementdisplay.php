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

//THIS FILE HANDLES THE DISPLAY OF INDIVIDUAL FORM ELEMENTS.  FUNCTIONS CAN BE CALLED FROM ANYWHERE (INTENDED FOR PAGEWORKS MODULE)

include_once XOOPS_ROOT_PATH . "/class/xoopsformloader.php";
include_once XOOPS_ROOT_PATH . "/modules/formulize/include/formdisplay.php";
include_once XOOPS_ROOT_PATH . "/modules/formulize/class/elementrenderer.php";
include_once XOOPS_ROOT_PATH.'/modules/formulize/include/functions.php';

$GLOBALS['formulize_renderedElementHasConditions'] = array();
$GLOBALS['formulize_elementScreenIds'] = array();
$GLOBALS['formulize_elementIsSimpleDisplayCondition'] = array();

/**
 * Display a single form element, for an entry, outside of a form screen.
 * @param string|int $formframe - Not used.
 * @param object|string|int $ele - An element object, or id, or handle.
 * @param int|string $entry - Optional. The entry id, or "new" for a new entry. Defaults to "new".
 * @param bool|string $noSave - Optional. True to display the element so that what is entered in it is not saved, or a name to give the element instead, so its value can be picked up after the form is submitted.
 * @param object $screen - Optional. The screen the element is being displayed in, if any.
 * @param array $prevEntry - Optional. The entry's values, as determined by the displayForm function, to save looking them up again.
 * @param bool $renderElement - Optional. Whether to render the element, or only work out whether it would be displayed. Defaults to true.
 * @param array|string $groups - Optional. Groups to use instead of the user's groups. This is necessary for the registration form to work with custom displayed elements.
 * @return mixed The rendered element, or "invalid_element" if the element could not be found.
 * @formulizeElement $ele one
 */
function displayElement($formframe="", $ele=0, $entry="new", $noSave = false, $screen=null, $prevEntry=null, $renderElement=true, $groups="") {

	static $cachedPrevEntries = array();
	static $lockedEntries = array(); // keep track of the entries we have determined are locked
	global $entriesThatHaveBeenLockedThisPageLoad;
	if(!is_array($entriesThatHaveBeenLockedThisPageLoad)) { // which entries we have locked as part of this page load, so we don't waste time setting locks again on entries we've already locked, and so we can ignore locks that were set by ourselves!
		$entriesThatHaveBeenLockedThisPageLoad = array();
	}

	$subformCreateEntry = strstr($entry, "subformCreateEntry") ? true : false; // check for this special flag, which is mostly like a "new" situation, except for the deh hidden flag that gets passed back, since we don't want the standard readelements logic to pickup these elements!
	$subformEntryIndex = "";
	$subformElementId = "";
	if($subformCreateEntry) {
		$subformMetaData = explode("_", $entry);
		$subformEntryIndex = $subformMetaData[1];
		$subformElementId = $subformMetaData[2];
	}

    if(($entry == "" AND $entry !== 0) OR $subformCreateEntry) {
        $entry = "new";
    }

	$element = _formulize_returnElement($ele);
	if(!is_object($element)) {
		return "invalid_element";
	}

	// if rendering an inline element in a list of entries, because the user clicked the edit icon on the element...
	if(isset($_GET['op']) AND $_GET['op'] == 'get_element_html' AND strstr(getCurrentURL(), 'formulize_xhr_responder.php')) {
		$element = overrideSeparatorToLineBreak($element);
	}

  $form_id = $element->getVar('id_form');

	$deprefix = $noSave ? "denosave_" : "de_";
	$deprefix = $subformCreateEntry ? "desubform".$subformEntryIndex."x".$subformElementId."_" : $deprefix; // need to pass in an entry index so that all fields in the same element can be collected
	if($noSave AND !is_bool($noSave)) {
		$renderedElementMarkupName = $noSave; // if we've passed a specific string with $noSave, then we want to use that to override the name of the element, because the developer wants to pick up that form value later after submission
		$noSave = true;
	} else {
		$renderedElementMarkupName = $deprefix.$form_id.'_'.$entry.'_'.$element->getVar('ele_id');
	}

	global $xoopsUser;
	$mid = getFormulizeModId();
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
    if(!$groups) {
        // groups might be passed in, which covers the case of the registration form and getting the groups from the registration code
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
  }
	$user_id = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
	$username = $xoopsUser ? $xoopsUser->getVar('uname') : "unknown user";

	$owner = getEntryOwner($entry, $form_id);

	$gperm_handler = xoops_gethandler('groupperm');
	$userHasPermissionToIgnoreEntryLock = $gperm_handler->checkRight("ignore_editing_lock", $form_id, $groups, $mid);
	$update_own_entry = $noSave ? 1 : $gperm_handler->checkRight("update_own_entry", $form_id, $groups, $mid);

	$single_result = getSingle($form_id, $user_id, $groups);
	$groupEntryWithUpdateRights = ($single_result['flag'] == "group" AND $update_own_entry AND $entry == $single_result['entry']) ? true : false;

	list($allowed, $isDisabled) = elementIsAllowedForUserInEntry($element, $entry, $groups, $noSave, $renderedElementMarkupName, $subformCreateEntry, $screen);

	if($allowed) {

		// clear prior entry locks for this user - will be based on the token used to lock the prior page load, which is passed through POST key 'formulize_entry_lock_token'
		formulize_releaseRequestedEntryLocks();

		// Another check to see if this element is disabled, for the case where the user can view the form, but not edit it.
		if (!$isDisabled AND !$noSave) {
			if (formulizePermHandler::isUserOwnAccountEntry($form_id, $user_id, $entry)) {
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				$formObject = $form_handler->get($form_id);
				if ($formObject && $formObject->isSystemUsersTableForm()) {
					// System Users table form: own-account access always grants editability.
					// There are no Formulize permissions on this form and entries are rows in
					// the XOOPS users table, not a real Formulize data table.
				} elseif (!($element->isUserAccountElement && $element->getVar('ele_private'))) {
					// User account elements marked private are always editable on own-account
					// entries. Everything else (non-private elements of any kind, or private
					// non-user-account elements) requires real Formulize edit permission.
					$isDisabled = !formulizePermHandler::user_has_formulize_edit_permission($form_id, $user_id, $entry);
				}
			} else {
				$isDisabled = !formulizePermHandler::user_can_edit_entry($form_id, $user_id, $entry);
			}
		}

		// check whether the entry is locked, and if so, then the element will be disabled.  Set a message to say that elements were disabled due to entries being edited elsewhere (first time only).
		// groups with ignore lock permission bypass this, and therefore can save entries even when locked, and saving an entry removes the lock, so that gets you out of a jam if the lock is in place when it shouldn't be.
		// locks are only valid for the session time, so if a lock is older than that, it is ignored and cleared
		// Do this last, since locking overrides other permissions!

		// if we haven't found a lock for this entry, check if there is one...(as long as it's not an entry that we locked ourselves on this page load)
    // only care about the existence of a lock if there's an editable element in play. A read only element, like the Masquerade button, is never editable, the renderer disables it.
		if(!$isDisabled AND $entry != "new" AND $entry > 0
           AND !isset($lockedEntries[$form_id][$entry])
           AND !isset($entriesThatHaveBeenLockedThisPageLoad[$form_id][$entry])
           AND ($element->hasData OR $element->isUserAccountElement) AND empty($element->readOnly) AND !formulize_elementTypeHasFormula($element)
           AND !strstr(getCurrentURL(),"printview.php")
           AND file_exists(formulize_entryLockFileName($entry, $form_id))
           AND !$userHasPermissionToIgnoreEntryLock) {
			formulize_scandirAndClean(XOOPS_ROOT_PATH."/modules/formulize/temp/", "_is_locked_for_editing", ini_get("session.gc_maxlifetime")); // clean up expired locks
            if($lock = formulize_readEntryLock($entry, $form_id)) {
				if($lock['uid'] != $user_id) {
                    // first time here, make the warning label
                    // not when an element is redrawn on its own after the page has loaded (conditional elements, derived values), since the reply is JSON and the page has had its chance to show the label already
                    if (count((array) $lockedEntries) == 0 AND !isset($GLOBALS['formulize_asynchronousElementRendering'])) {
                        $label = json_encode(sprintf(_formulize_ENTRY_IS_LOCKED, $lock['username']));
                        // Later requests can put their markup into a page that is already showing, each with this label of its own: the drawer, and subform rows redrawn after the drawer saves.
                        // So the label goes at the top of the drawer when it is in the drawer, since the locked entry is the one in the drawer, and otherwise above the form,
                        // and only where there isn't one already.
                        print <<<EOF
<script type='text/javascript'>
(function(lockScript) {
    jQuery(document).ready(function() {
        var drawerBody = lockScript ? jQuery(lockScript).closest('.formulize-drawer__body') : jQuery();
        var container = drawerBody.length ? drawerBody : jQuery('#formulizeform').parent();
        if(container.length == 0 || container.children('.formulize-entry-lock-message').length > 0) {
            return;
        }
        var lockMessage = jQuery('<div class="fz-callout fz-callout--warning fz-mb-4 formulize-entry-lock-message" role="status"><p></p></div>');
        lockMessage.children('p').text($label);
        if(drawerBody.length) {
            drawerBody.prepend(lockMessage);
        } else {
            lockMessage.insertBefore('#formulizeform');
        }
    });
})(document.currentScript);
</script>
EOF;
					}
					$lockedEntries[$form_id][$entry] = true;
				}
			}
		}
		// if we've ever found a lock for this entry as part of this pageload...
		if(isset($lockedEntries[$form_id][$entry])) {
			$isDisabled = true;
		}

		if($prevEntry==null) { // preferable to pass in prevEntry for existing entries, as determined in the displayForm function, since that filters by the elements being displayed. If not determined there, almost certainly we're displaying a new entry, so prevEntry will be initialized with only the dyanmic defaults anyway, so not that big a deal.
			$prevEntry = getEntryValues($entry, $form_id, groupEntryWithUpdateRights: $groupEntryWithUpdateRights);
		}

		$renderer = new formulizeElementRenderer($element);
		$ele_value = $element->getVar('ele_value');
		$ele_type = $element->getVar('ele_type');
		static $typesWithData = array();
		if(($prevEntry OR $element->isUserAccountElement OR $element->isGroupTableElement) AND file_exists(XOOPS_ROOT_PATH."/modules/formulize/class/".$ele_type."Element.php")) {
			if(!isset($typesWithData[$ele_type])) {
				$customTypeHandler = xoops_getmodulehandler($ele_type."Element", 'formulize');
				$customTypeObject = $customTypeHandler->create();
		    $typesWithData[$ele_type] = $customTypeObject->hasData ? true : false;
			}
	    if($typesWithData[$ele_type] OR $element->isUserAccountElement OR $element->isGroupTableElement) {
				$ele_value = loadValue($element, $entry, $prevEntry); // get the value of this element for this entry as stored in the DB -- and unset any defaults if we are looking at an existing entry
			}
		}

		//formulize_benchmark("About to render element ".$element->getVar('ele_caption').".");

		$form_ele = $renderer->constructElement($renderedElementMarkupName, $ele_value, $entry, $isDisabled, $screen);
		if(strstr($_SERVER['PHP_SELF'], "formulize/printview.php") AND is_object($form_ele)) {
			$form_ele->setDescription('');
		}
		//formulize_benchmark("Done rendering element.");

		// put a lock on this entry in this form, so we know that the element is being edited. The page releases it when it goes away.
		// This page load takes the lock over, even from an earlier page of the same person's, whose release can still be on its way.
		// But an element redrawn on its own is part of a page that's showing, and that page's release has to still match the lock.
		// So a redraw leaves a lock the person already has, and a lock it writes has no token, which any of their page loads that drew the entry can release.
		// A read only element locks nothing, since nothing in it can be saved.
		$redrawnOnItsOwn = isset($GLOBALS['formulize_asynchronousElementRendering']);
		if (!$isDisabled AND !$noSave AND $entry != "new" AND $entry > 0
            AND !isset($lockedEntries[$form_id][$entry])
            AND !isset($entriesThatHaveBeenLockedThisPageLoad[$form_id][$entry])
            AND ($element->hasData OR $element->isUserAccountElement) AND empty($element->readOnly) AND !formulize_elementTypeHasFormula($element)
            AND !strstr(getCurrentURL(),"printview.php")
            AND !($redrawnOnItsOwn AND ($lock = formulize_readEntryLock($entry, $form_id)) AND $lock['uid'] == $user_id)) {

            if (is_writable(XOOPS_ROOT_PATH."/modules/formulize/temp/")) {
                if (formulize_writeEntryLock($entry, $form_id, $user_id, $username, $redrawnOnItsOwn ? '' : getEntryLockSecurityToken())) {
                    $entriesThatHaveBeenLockedThisPageLoad[$form_id][$entry] = true;
                }
            } else {
                // cannot write to Formulize temp folder to create lock entries
                if (defined("ICMS_ERROR_LOG_SEVERITY") and ICMS_ERROR_LOG_SEVERITY >= E_WARNING) {
                    static $lock_file_warning_issued = false;
                    if (!$lock_file_warning_issued) {
                        error_log("Notice: Formulize temp folder does not exist or is not writeable, so lock file cannot be created in ".
                            XOOPS_ROOT_PATH."/modules/formulize/temp/");
                        $lock_file_warning_issued = true;
                    }
                }
            }
        }

		if(!$renderElement) {
			return array(0=>$form_ele, 1=>$isDisabled);
		} elseif($element->getVar('ele_type') == "fullWidthContent") {
				print $form_ele[0];
				return "rendered";
			} elseif(is_object($form_ele)) {
					print $form_ele->render();
				// NOTE: ASSIGNING THE VALIDATION JS HERE WILL INTERFERE WITH STANDARD FORM COMPILING THE MAIN FORM IN FORMULIZE
				// Standard Formulize should always NOT be rendering the elements and they would be returned above in an array
				// And then handling the cataloguing of conditional elements, and the JS for rendered elements, etc, would proceed as normal.
				// HOWEVER, when rendering things that are 'disembodied' from the main form, such as subform row elements, this is actually the only way to get their validation code into the system?
				// Subform rows could be refactored along the line of grid elements, to more rigorously handle the generation of elements and their validation js
				          if(!empty($form_ele->customValidationCode) AND !$isDisabled) {
										if($js = $form_ele->renderValidationJS()) {
											$GLOBALS['formulize_renderedElementsValidationJS'][strval($GLOBALS['formulize_thisRendering'] ?? '')][$renderedElementMarkupName] = $js;
										}
				          } elseif($element->getVar('ele_required') AND elementTypeIsOrExtends($element, "text") AND !$isDisabled) { // text elements and everything based on them (textarea, number, and any custom subclass) get the generic non-empty check
				            $eltname    = $form_ele->getName();
				            $eltcaption = $form_ele->getCaption();
				            $eltmsg = empty($eltcaption) ? sprintf( _FORM_ENTER, $eltname ) : sprintf( _FORM_ENTER, $eltcaption );
				            $eltmsg = str_replace('"', '\"', stripslashes( $eltmsg ) );
										$GLOBALS['formulize_renderedElementsValidationJS'][strval($GLOBALS['formulize_thisRendering'] ?? '')][$renderedElementMarkupName] = "if ( myform.".$eltname.".value == \"\" ) { window.alert(\"".$eltmsg."\"); myform.".$eltname.".focus(); return false; }";
				          }
					if($isDisabled) {
						return "rendered-disabled";
					} else {
						return "rendered";
					}
			}
	} else {
		return "not_allowed";
	}
}

/**
 * Determines whether a user is allowed to see an element.
 * Does various book keeping and record keeping related to rendering entries as well, such as cataloguing whether the element has conditions and what it's governing elements are.
 * @param object $elementObject The formuilze element object
 * @param int|string $entry_id The entry id of the entry being considered, or 'new' for a new entry not yet saved.
 * @param array $groups Optional. By default, the groups of the active user are checked. If provided, this array of group ids will be used instead.
 * @param boolean $noSave Optional. A flag to indicate if the element is being generated out of context of a form, in which case the user's permissions are not relevant, only group memberships.
 * @param string $renderedElementMarkupName. Optional. The markup handle for the element, ie: de_FID_ENTRYID_ELEMENTID
 * @param boolean $subformCreateEntry. Optional. A flag to indicate if we're creating elements for fake new subform entries or not. Such elements never have conditions attached to them.
 * @return array Returns an array of booleans, first is whether the element is allowed for the user, second is whether the element is disabled.
 */
function elementIsAllowedForUserInEntry($elementObject, $entry_id, $groups = array(), $noSave = false, $renderedElementMarkupName = null, $subformCreateEntry = false, $screen = null) {

	if($_SERVER['SCRIPT_NAME'] == '/modules/formulize/admin/fakeform.php') {
		return array(true, false);
	}

	// basic security check...
	$form_id = $elementObject->getVar('id_form');
	if(security_check($form_id, $entry_id) == false)	{
		return false;
	}

	// setup variables
	global $xoopsUser;
	$user_id = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
	if(empty($groups)) {
		$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
	}
	$mid = getFormulizeModId();
	$owner = getEntryOwner($entry_id, $form_id);
	if(!$renderedElementMarkupName) {
		$renderedElementMarkupName = 'de_'.$form_id.'_'.$entry_id.'_'.$elementObject->getVar('ele_id');
	}

	// gather permissions...
	static $cachedViewPrivate = array();
	static $cachedUpdateOwnEntry = array();
	$groupsKey = serialize($groups);
	if(!isset($cachedViewPrivate[$form_id][$groupsKey]) AND !$noSave) {
		$gperm_handler = xoops_gethandler('groupperm');
		$cachedViewPrivate[$form_id][$groupsKey] = $gperm_handler->checkRight("view_private_elements", $form_id, $groups, $mid);
		$cachedUpdateOwnEntry[$form_id][$groupsKey] = $gperm_handler->checkRight("update_own_entry", $form_id, $groups, $mid);
	}
	$view_private_elements = $noSave ? 1 : $cachedViewPrivate[$form_id][$groupsKey];
	$update_own_entry = $noSave ? 1 : $cachedUpdateOwnEntry[$form_id][$groupsKey];
	$single_result = getSingle($form_id, $user_id, $groups);
	$groupEntryWithUpdateRights = ($single_result['flag'] == "group" AND $update_own_entry AND $entry_id == $single_result['entry']) ? true : false;

	$display = $elementObject->getVar('ele_display');
	$private = $elementObject->getVar('ele_private');

	$allowed = 0;
	if(strstr($display, ",")) {
		$display_groups = explode(",", $display);
		$allowed = array_intersect($groups, $display_groups) ? 1 : 0;
	} elseif($display == 1) {
		$allowed = 1;
	}

	if($allowed AND $private AND $user_id != $owner AND !$groupEntryWithUpdateRights AND $entry_id != "new"
			AND !($elementObject->isUserAccountElement AND formulizePermHandler::isUserOwnAccountEntry($form_id, $user_id, $entry_id))) {
		$allowed = $view_private_elements ? 1 : 0;
	}

	// record the list of elements that are allowed in principle for a form (regardless of conditional status)
	if($allowed) {
		$GLOBALS['formulize_renderedElementsForForm'][$form_id][$entry_id][$renderedElementMarkupName] = $elementObject->getVar('ele_handle');
	}

	// check for dynamic default conditions and make the element conditional if it depends on a dynamic element reference
	$elementDynamicDefaultSource = $elementObject->getVar('ele_dynamicdefault_source');
	$elementDynamicDefaultConditions = $elementObject->getVar('ele_dynamicdefault_conditions');
	if($allowed AND $elementDynamicDefaultSource AND $elementDynamicDefaultConditions) {
		if(!$subformCreateEntry) {
			$governingElements = array();
			foreach($elementDynamicDefaultConditions[2] as $dynamicDefaultTerm) {
				if(substr($dynamicDefaultTerm, 0, 1) == "{" AND substr($dynamicDefaultTerm, -1) == "}" AND $dynamicDefaultTermElementObject = _getElementObject(substr($dynamicDefaultTerm, 1, -1))) {
					$governingElements[] = $dynamicDefaultTermElementObject->getVar('ele_handle');
				}
			}
			catalogConditionalElement($renderedElementMarkupName, array_unique($governingElements), $screen);
		}
	}

	// a date element can depend on the dates in other elements, for its default, and its earliest and latest dates
	if($allowed AND !$subformCreateEntry) {
		$elementTypeHandler = xoops_getmodulehandler($elementObject->getVar('ele_type').'Element', 'formulize', true); // true, because a custom type's file can be missing
		if(is_object($elementTypeHandler) AND method_exists($elementTypeHandler, 'elementsInDateSettings') AND $elementsInDateSettings = $elementTypeHandler->elementsInDateSettings($elementObject)) {
			catalogConditionalElement($renderedElementMarkupName, $elementsInDateSettings, $screen);
		}
	}

	$elementFilterSettings = $elementObject->getVar('ele_filtersettings');
	if($allowed AND isset($elementFilterSettings[0]) AND is_array($elementFilterSettings[0]) AND count((array) $elementFilterSettings[0]) > 0 AND (!$noSave OR $entry_id != 'new')) {
		// cache the filterElements for this element, so we can build the right stuff with them later in javascript, to make dynamically appearing elements
		if(!$subformCreateEntry) {
			catalogConditionalElement($renderedElementMarkupName, array_unique($elementFilterSettings[0]), $screen, true);
		}
		$allowed = checkConditionsAgainstAnEntry($elementFilterSettings, $form_id, $entry_id, $elementObject);
	}

	// catalog the elements a formula uses, such as a derived value's, for conditional purposes
	if($allowed AND formulize_elementTypeHasFormula($elementObject)) {
		$governingElements = array();
		foreach(formulize_formulaInputs(formulize_elementFormula($elementObject)) as $varName => $inputFid) {
			if($inputFid) { // an element, not a metadata field
				$governingElements[] = $varName;
			}
		}
		catalogConditionalElement($renderedElementMarkupName, $governingElements, $screen);
	}

	$isDisabled = elementIsDisabledForUserInEntry($elementObject, $entry_id, $renderedElementMarkupName, $subformCreateEntry, $screen);

	$allowed = $allowed ? true : false;
	$isDisabled = $isDisabled ? true : false;
	return array($allowed, $isDisabled);
}

/**
 * Determines whether an element renders read-only (disabled) for the current user in a given entry.
 *
 * Factored out of elementIsAllowedForUserInEntry() so that code which needs to know whether an element will
 * be interactive - in particular the disembodied renders that exist only to harvest validation javascript -
 * gets its answer from the same place the live render does, instead of from a copy that can drift.
 *
 * Note this does NOT include the further ways displayElement() can disable an element once it is being
 * rendered (no edit permission on the entry, or the entry being locked for editing elsewhere).
 *
 * @param object $elementObject The formulize element object
 * @param int|string $entry_id The entry being considered, or 'new'
 * @param string $renderedElementMarkupName Optional. The markup handle, ie: de_FID_ENTRYID_ELEMENTID
 * @param boolean $subformCreateEntry Optional. True when building elements for fake new subform entries
 * @param object $screen Optional. The screen the element is being rendered in
 * @return boolean True if the element is disabled for this user in this entry
 */
function elementIsDisabledForUserInEntry($elementObject, $entry_id, $renderedElementMarkupName = null, $subformCreateEntry = false, $screen = null) {
	global $xoopsUser;
	if(isset($GLOBALS['formulize_forceElementsDisabled']) AND $GLOBALS['formulize_forceElementsDisabled'] == true) {
		return true;
	}
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$isDisabled = $element_handler->isElementDisabledForUser($elementObject, $xoopsUser) ? true : false;
	if($isDisabled) {
		$disabledConditions = $elementObject->getVar('ele_disabledconditions');
		if(isset($disabledConditions[0]) AND is_array($disabledConditions[0]) AND count((array) $disabledConditions[0]) > 0) {
			$isDisabled = checkConditionsAgainstAnEntry($disabledConditions, $elementObject->getVar('id_form'), $entry_id, $elementObject);
			// Also, catalogue the governing elements so that dynamic conditional behaviour will work.
			// Only if it's not a new entry, because there's no point in having elements in a new entry, with no values yet, and then be disabling them. Need to enter some information first??? This is especially necessary if elements should disable after they're NOT blank, because dynamic re-rendering would then disable them before you had saved the value you entered! The NOT Blank condition will kick in on next page load when the entry is no longer 'new'.
			if($entry_id != 'new' AND !$subformCreateEntry) {
				catalogConditionalElement($renderedElementMarkupName, array_unique($disabledConditions[0]), $screen);
			}
		}
	}
	return $isDisabled ? true : false;
}

/**
 * Determines whether an element's disabled state could change before the page is reloaded.
 *
 * Only the element's own disabled CONDITIONS can flip while the page is open - they are re-evaluated whenever
 * the element is re-rendered in response to a governing element changing. The whole-page override and the
 * disabled-for-these-groups setting are both settled for the life of the page.
 *
 * This is what decides whether validation javascript may be dropped for an element that is not interactive
 * right now: an element that could become editable still needs its javascript in the page, because nothing
 * generates it later - it is emitted once, at render time.
 *
 * @param object $elementObject The formulize element object
 * @return boolean True if the element could become editable before the next page load
 */
function elementDisabledStateCouldChange($elementObject) {
	$disabledConditions = $elementObject->getVar('ele_disabledconditions');
	return (isset($disabledConditions[0]) AND is_array($disabledConditions[0]) AND count((array) $disabledConditions[0]) > 0);
}

/**
 * If this element has a separator setting (checkbox or radio), set to line break.
 * @param object $elementObject The element that we are working with
 * @param object The modified element with the alternate separator setting
 */
function overrideSeparatorToLineBreak($elementObject) {
	$ele_delim = $elementObject->getVar('ele_delim');
	if($ele_delim AND $ele_delim != 'br') {
		$ele_delim = 'br';
		$elementObject->setVar('ele_delim', $ele_delim);
	}
	return $elementObject;
}

/**
 * Record an element and its filter conditions so we can reference them later when generating the JS for contitional elements
 *
 * Do not catalogue when there is a closure callback on the current output buffer, because that happens when we are rendering inline subform elements, which can never respond to conditions.
 *
 * @param string $renderedElementMarkupName The markup handle for the element, ie: de_FID_ENTRYID_ELEMENTID
 * @param array $governingElements An array of element handles, of the elements which control the conditions that apply to the rendered element
 * @param object $screen Optional. The screen in which the element is being rendered. Used to track which screen conditional elements belong to.
 * @param bool $isSimpleDisplayCondition Optional. Whether this is a simple display condition (show/hide only) vs dynamic content condition. Simple display conditions will not re-render if already visible. Defaults to false (dynamic content).
 * @return Nothing
 */
function catalogConditionalElement($renderedElementMarkupName, $governingElements, $screen = null, $isSimpleDisplayCondition = false) {
	$bufferingStatus = ob_get_status();
	if($bufferingStatus['name'] != 'Closure::__invoke') {
		if(!isset($GLOBALS['formulize_renderedElementHasConditions'][$renderedElementMarkupName])) {
			$GLOBALS['formulize_renderedElementHasConditions'][$renderedElementMarkupName] = $governingElements;
		} else {
			foreach($governingElements as $governingElement) {
				if(!in_array($governingElement, $GLOBALS['formulize_renderedElementHasConditions'][$renderedElementMarkupName])) {
					$GLOBALS['formulize_renderedElementHasConditions'][$renderedElementMarkupName][] = $governingElement;
				}
			}
		}
		// Store the screen ID for this conditional element
		if(is_a($screen, 'formulizeScreen')) {
			$screenId = $screen->getVar('sid');
			if($screenId !== null && $screenId !== false) {
				$GLOBALS['formulize_elementScreenIds'][$renderedElementMarkupName] = $screenId;
			}
		}
		// Store whether this is a simple display condition (show/hide only) vs dynamic content condition
		// Simple display conditions should not re-render if already visible, even if markup changes
		// If already set to false (dynamic content), keep it false since element has complex conditions
		if(!isset($GLOBALS['formulize_elementIsSimpleDisplayCondition'][$renderedElementMarkupName])) {
			$GLOBALS['formulize_elementIsSimpleDisplayCondition'][$renderedElementMarkupName] = $isSimpleDisplayCondition;
		} elseif($GLOBALS['formulize_elementIsSimpleDisplayCondition'][$renderedElementMarkupName] === true && $isSimpleDisplayCondition === false) {
			// If previously marked as simple but now has dynamic content condition, mark as dynamic
			$GLOBALS['formulize_elementIsSimpleDisplayCondition'][$renderedElementMarkupName] = false;
		}
	}
}

/**
 * Remove an element from the conditional element catalogue. This would typically be because you don't want it included in the conditional event handling JS.
 * @param string $renderedElementMarkupName The markup handle for the element, ie: de_FID_ENTRYID_ELEMENTID
 * @return Nothing
 */
function removeFromConditionalCatalogue($renderedElementMarkupName) {
	if(isset($GLOBALS['formulize_renderedElementHasConditions'][$renderedElementMarkupName])) {
		unset($GLOBALS['formulize_renderedElementHasConditions'][$renderedElementMarkupName]);
	}
}

// this function takes an element object, or an element id number or handle (or framework handle with framework id, but that's deprecated)
function _formulize_returnElement($ele) {
  $element = "";
	if(is_object($ele)) {
		if(get_class($ele) == "formulizeElement" OR is_subclass_of($ele, 'formulizeElement')) {
			$element = $ele;
		} else {
			return false;
		}
	} else {
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$element = $element_handler->get($ele);
	}
  return $element;
}

/**
 * Display a button or text link that appends or overwrites a value in an element. Do not use with linked elements!
 * @param string $text - The text of the button or link.
 * @param object|string|int $ele - An element object, or id, or handle.
 * @param mixed $value - The value to write to the element.
 * @param int|string $entry - Optional. The entry id, or "new" for a new entry. Defaults to "new".
 * @param string $append - Optional. "replace", "append", or "remove" - see writeElementValue. Defaults to "replace".
 * @param string $buttonOrLink - Optional. "button" or "link". Defaults to "button".
 * @param string|int $formframe - Optional. Passed through to the javascript that handles the click.
 * @return void
 * @formulizeElement $ele one
 */
function displayButton($text, $ele, $value, $entry="new", $append="replace", $buttonOrLink="button", $formframe = "") {
	//echo "text: $text, ele: $ele, value: $value, entry: $entry, append: $append, buttonOrLink: $buttonOrLink, formframe: $formframe<br>";

	// 1. check for button or link
	// 2. write out the element
  $element = _formulize_returnElement($ele);
  if(!is_object($element)) {
    print "invalid_element";
  }

	if($prevValueThisElement = getElementValue($entry, $element->getVar('ele_id'), $element->getVar('id_form'))) {
		$prevValue = 1;
	} else {
		$prevValue = 0;
	}

	if($buttonOrLink == "button") {
		$curtime = time();
		print "<input type=button name=displayButton_$curtime id=displayButton_$curtime value=\"$text\" onclick=\"javascript:displayButtonProcess('$formframe', '$ele', '$entry', '$value', '$append', '$prevValue');return false;\">\n";
	} elseif($buttonOrLink == "link") {
		print "<a href=\"\" onclick=\"javascript:displayButtonProcess('$formframe', '$ele', '$entry', '$value', '$append', '$prevValue');return false;\">$text</a>\n";
	} else {
		exit("Error: invalid button or link option specified in a call to displayButton");
	}
}

/** THIS FUNCTION RETURNS THE CAPTION FOR AN ELEMENT
 *
 * DEPRECATED! Use $elementObject->getVar('ele_caption')
 *
 * @param string|int $formframe - not used
 * @param object|string|int $ele - an element object, or id, or handle
 * @return string The caption for the element
 * @formulizeElement $ele one
 */
// added June 25 2006 -- jwe
function displayCaption($formframe='', $ele=0) {
	$element = _formulize_returnElement($ele);
  if(!is_object($element)) {
    return "invalid_element";
  }
	return $element->getVar('ele_caption');
}

/** THIS FUNCTION RETURNS THE DESCRIPTION FOR AN ELEMENT
 *
 * DEPRECATED! Use $elementObject->getVar('ele_desc')
 *
 * @param string|int $formframe - not used
 * @param object|string|int $ele - an element object, or id, or handle
 * @return string The description (help text) for the element
 * @formulizeElement $ele one
 */
// THIS FUNCTION RETURNS THE description FOR AN ELEMENT
function displayDescription($formframe='', $ele=0) {
	$element = _formulize_returnElement($ele);
  if(!is_object($element)) {
    return "invalid_element";
  }
	return $element->getVar('ele_desc');
}
