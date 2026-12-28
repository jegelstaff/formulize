<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2010 Freeform Solutions                  ##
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
##  URL: http://www.formulize.org                           ##
##  Project: Formulize                                                       ##
###############################################################################

// this file gets all the data about applications, so we can display the Settings/forms/relationships tabs for applications

include_once XOOPS_ROOT_PATH."/modules/formulize/include/functions.php";
global $xoopsDB;

// need to listen for $_GET['aid'] later so we can limit this to just the application that is requested
$aid = intval($_GET['aid']);
$application_handler = xoops_getmodulehandler('applications','formulize');
// get a list of all applications
$allApps = $application_handler->getAllApplications();

if ($aid == 0) {
    $appName = _AM_APP_FORMWITHNOAPP;
} else {
    $appObject = $application_handler->get($aid);
    $appName = $appObject->getVar('name');
}

$elements = array();
if ($_GET['fid'] != "new") {
    $fid = intval($_GET['fid']);
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($fid);
    $formName = $formObject->getVar('title');
		$singular = $formObject->getVar('singular');
		$plural = $formObject->getVar('plural');
    $singleentry = $formObject->getVar('single');
    if (!is_array($singleentry)) {
        $singleentry = array(2 => ($singleentry ?: 'off'));
    }
    $member_handler_se = xoops_gethandler('member');
    $singleentry_groups = array();
    foreach ($singleentry as $gid => $value) {
        $groupObj = $member_handler_se->getGroup(intval($gid));
        if ($groupObj) {
            $singleentry_groups[] = array(
                'id' => intval($gid),
                'name' => $groupObj->getVar('name'),
                'value' => $value
            );
        }
    }
    $tableform = $formObject->getVar('tableform');
    $headerlist = $formObject->getVar('headerlist');
    $headerlistArray = explode("*=+*:",trim($headerlist,"*=+*:"));
    $defaultform = $formObject->getVar('defaultform');
    $defaultlist = $formObject->getVar('defaultlist');
    $form_handle = $formObject->getVar('form_handle');
    $store_revisions = $formObject->getVar('store_revisions');
    $note = $formObject->getVar('note');
    $entry_description = $formObject->getVar('entry_description');
    $usage_notes = $formObject->getVar('usage_notes');
    $data_conventions = $formObject->getVar('data_conventions');
    $send_digests = $formObject->getVar('send_digests');
		$defaultpi = $formObject->getVar('pi');
		$pioptions = array();
		$entries_are_users = $formObject->getVar('entries_are_users');
		$entries_are_users_user_is_owner = $formObject->getVar('entries_are_users_user_is_owner');
		$entries_are_users_conditions_all = $formObject->getVar('entries_are_users_conditions');
		if (!is_array($entries_are_users_conditions_all)) {
			$entries_are_users_conditions_all = array();
		}
		$entries_are_users_conditions = isset($entries_are_users_conditions_all[0]) ? $entries_are_users_conditions_all[0] : null;
		$entries_are_users_has_conditions = !empty($entries_are_users_conditions) && is_array($entries_are_users_conditions) && !empty($entries_are_users_conditions[0]);
		$entries_are_users_conditions_ui = formulize_createFilterUI($entries_are_users_conditions, "entriesareusersconditions", $fid, "form-1", -1);
		$entries_are_users_default_groups = $formObject->getVar('entries_are_users_default_groups');
		$entries_are_users_default_groups_ui = formulize_renderDefaultGroupsUI($entries_are_users_default_groups);
		$entries_are_users_default_groups_selected = array();
		$per_group_conditions_ui = array();
		if (is_array($entries_are_users_default_groups) && !empty($entries_are_users_default_groups)) {
			$group_handler = xoops_gethandler('group');
			foreach ($entries_are_users_default_groups as $gid) {
				$gid = intval($gid);
				$groupObj = $group_handler->get($gid);
				if ($groupObj) {
					$groupConditions = isset($entries_are_users_conditions_all[$gid]) ? $entries_are_users_conditions_all[$gid] : null;
					$hasGroupConditions = !empty($groupConditions);
					$conditionCount = ($hasGroupConditions && is_array($groupConditions[0])) ? count($groupConditions[0]) : 0;
					$entries_are_users_default_groups_selected[] = array('id' => $gid, 'name' => $groupObj->getVar('name'), 'hasConditions' => $hasGroupConditions, 'conditionCount' => $conditionCount);
					$per_group_conditions_ui[$gid] = formulize_createFilterUI($groupConditions, "eaugroup_".$gid, $fid, "form-1", -1);
				}
			}
		}
		// Build template group metadata for the UI (checkboxes and JS)
		$template_group_metadata = array();
		$tgRawMetadata = formulizeHandler::getTemplateGroupMetadataForForm($fid);
		foreach ($tgRawMetadata as $tgGroupId => $tgInfo) {
			// Group linked elements by formName for display with headings
			// Replace empty formName (current form) with the actual form name
			// Format all as "The [plural] form"
			$elementsByForm = array();
			foreach ($tgInfo['linkedElements'] as $le) {
				$rawName = $le['formName'] ? $le['formName'] : $plural;
				$formLabel = sprintf(_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_FORM_LABEL, $rawName);
				if (!isset($elementsByForm[$formLabel])) {
					$elementsByForm[$formLabel] = array('formName' => $formLabel, 'elements' => array());
				}
				$elementsByForm[$formLabel]['elements'][] = $le;
			}
			$template_group_metadata[$tgGroupId] = array(
				'categoryName' => $tgInfo['categoryName'],
				'formSingular' => strtolower($tgInfo['formSingular']),
				'formPlural' => $tgInfo['formPlural'],
				'formTitle' => $tgInfo['formTitle'],
				'hasLinkedElements' => !empty($tgInfo['linkedElements']),
				'linkedElements' => $tgInfo['linkedElements'],
				'elementsByForm' => array_values($elementsByForm),
				'eagFormId' => $tgInfo['eagFormId']
			);
		}

		// Get saved element link selections
		$savedElementLinks = $formObject->getVar('entries_are_users_default_groups_element_links');
		if (!is_array($savedElementLinks)) {
			$savedElementLinks = array();
		}

		// Mark each selected group as template or regular, and build clusters for template groups
		$template_group_clusters = array();
		foreach ($entries_are_users_default_groups_selected as &$selectedGroup) {
			$gid = $selectedGroup['id'];
			if (isset($template_group_metadata[$gid])) {
				$meta = $template_group_metadata[$gid];
				$eagFormId = $meta['eagFormId'];
				$selectedGroup['eagFormId'] = $eagFormId;
				$selectedGroup['isTemplate'] = true;

				if (!isset($template_group_clusters[$eagFormId])) {
					// First group from this entries-are-groups form — initialize cluster
					$groupSavedLinks = isset($savedElementLinks[$gid]) ? $savedElementLinks[$gid] : array();
					// Group linked elements by formName for display with headings
					$elementsByForm = array();
					foreach ($meta['linkedElements'] as $le) {
						$le['selected'] = in_array($le['ele_id'], $groupSavedLinks);
						$rawName = $le['formName'] ? $le['formName'] : $plural;
						$formLabel = sprintf(_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_FORM_LABEL, $rawName);
						if (!isset($elementsByForm[$formLabel])) {
							$elementsByForm[$formLabel] = array('formName' => $formLabel, 'elements' => array());
						}
						$elementsByForm[$formLabel]['elements'][] = $le;
					}
					$elementsByForm = array_values($elementsByForm);
					$template_group_clusters[$eagFormId] = array(
						'eagFormId' => $eagFormId,
						'categoryNames' => array($meta['categoryName']),
						'formSingular' => $meta['formSingular'],
						'formPlural' => $meta['formPlural'],
						'formTitle' => $meta['formTitle'],
						'hasLinkedElements' => $meta['hasLinkedElements'],
						'elementsByForm' => $elementsByForm,
						'description' => '', // built below after all groups are processed
					);
				} else {
					$template_group_clusters[$eagFormId]['categoryNames'][] = $meta['categoryName'];
				}
			} else {
				$selectedGroup['eagFormId'] = 0;
				$selectedGroup['isTemplate'] = false;
			}
		}
		unset($selectedGroup);

		// Build description strings for each cluster from all collected categoryNames
		foreach ($template_group_clusters as $eagFormId => &$cluster) {
			$catNames = $cluster['categoryNames'];
			$catList = implode(', ', $catNames);
			if ($cluster['hasLinkedElements']) {
				$cluster['description'] = sprintf(_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_DESC, $cluster['formPlural']);
			} else {
				$cluster['description'] = sprintf(_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_DESC_FALLBACK, $cluster['formTitle']);
			}
		}
		unset($cluster);

		$entries_are_groups = $formObject->getVar('entries_are_groups');

		// Load group categories from stored mapping on the form object
		// This is an array of groupid => categoryName for existing categories
		$group_categories = array();
		if ($entries_are_groups) {
			$storedMapping = $formObject->getVar('group_categories');
			if (is_array($storedMapping)) {
				foreach ($storedMapping as $groupid => $categoryName) {
					// Skip "All Users" since it's always displayed as a fixed base category
					if ($categoryName !== _AM_SETTINGS_FORM_GROUP_CATEGORIES_ALL_USERS) {
						$group_categories[$groupid] = $categoryName;
					}
				}
			}
		}

		$framework_handler = xoops_getmodulehandler('frameworks', 'formulize');
		$connections = $framework_handler->formatFrameworksAsRelationships(null, $fid);

    $elementObjects = $element_handler->getObjects(null, $fid);
		$elementIdsWithData = $formObject->getVar('elementsWithData');
    $elements = array();
    $elementHeadings = array();
		$elementHeadingsForMapping = array();
    $formApplications = array();
    // $elements array is going to be used to populate accordion sections, so it must contain the following:
    // a 'name' key and a 'content' key for each form that is found
    // Name will be the heading of the section, content is data used in the template for each section
    $i = 1;
		$elementsInRelationshipLinks = getElementsInRelationshipLinks($elementObjects);
    foreach($elementObjects as $thisElement) {
        $elementCaption = trans(strip_tags($thisElement->getVar('ele_caption')));
        $colhead = trans(strip_tags($thisElement->getVar('ele_colhead')));
        $cleanType = convertTypeToText($thisElement->getVar('ele_type'));
        $ele_id = $thisElement->getVar('ele_id');
				$elements[$i]['content']['hasData'] = 0;
				if(isset($elementIdsWithData[$ele_id])) {
					$pioptions[$ele_id] = $colhead ? $colhead : $elementCaption;
					$elements[$i]['content']['hasData'] = 1;
				}
        $ele_handle = $thisElement->getVar('ele_handle');
        $nameText = $colhead ? printSmart($colhead,55) : printSmart($elementCaption,55);
        $elements[$i]['name'] = "<span style='font-size: 125%;'>$nameText</span><br>$cleanType - $ele_handle";
        $elements[$i]['content']['ele_id'] = $ele_id;
        $elements[$i]['content']['ele_handle'] = $ele_handle;
				$elements[$i]['content']['inLink'] = in_array($ele_id, $elementsInRelationshipLinks);
        $ele_type = $thisElement->getVar('ele_type');
        // NOTE: element conversion is deliberately offered only for the exact built-in types below,
        // not for custom types that extend them. Conversion depends on the precise ele_value
        // structure and stored data format of both the source and target types, and a custom
        // subclass may repurpose either, so offering conversion for subclasses could corrupt them.
        // If element classes ever grow a conversion API of their own, this switch should defer to it.
        switch($ele_type) {
          case("text"):
            $converttext = _AM_ELE_CONVERT_ML;
            $linktype = "textarea";
            break;
          case("textarea"):
            $converttext = _AM_ELE_CONVERT_SL;
            $linktype = "text";
            break;
          case("radio"):
            $converttext = _AM_ELE_CONVERT_CB;
            $linktype = "checkbox";
            break;
          case("checkbox"):
            $converttext = _AM_ELE_CONVERT_RB;
            $linktype = "radio";
            break;
          case("select"):
            $converttext = _AM_ELE_CONVERT_CB;
            $linktype = "checkboxfromsb";
        break;
          default:
            $converttext = "";
            $linktype = "";
        }
				$elements[$i]['content']['isSystemElement'] = $thisElement->isSystemElement;
        $elements[$i]['content']['converttext'] = $converttext;
        $elements[$i]['content']['linktype'] = $linktype;
        $elements[$i]['content']['ele_type'] = $cleanType;
        $elements[$i]['content']['ele_required'] = removeNotApplicableRequireds($thisElement->getVar('ele_type'), $thisElement->getVar('ele_required'));
        $ele_display = $thisElement->getVar('ele_display');
        $multiGroupDisplay = false;
        if (substr($ele_display, 0, 1) == ",") {
            $multiGroupDisplay = true;
            $fs_member_handler =& xoops_gethandler('member');
            $fs_xoops_groups =& $fs_member_handler->getGroups();
            $displayGroupList = explode(",", trim($ele_display, ","));
            $check_display = '';
            foreach($displayGroupList as $groupList) {
                if ($groupList != "") {
                    if ($check_display != '') {
                        $check_display .= ", ";
                    }
                    $group_display = $fs_member_handler->getGroup($groupList);
                    if (is_object($group_display)) {
                        $check_display .= $group_display->getVar('name');
                    } else {
                        $check_display .= "???";
                    }
                }
            }
            $check_display = '<a class=info href="" onclick="return false;" alt="' . $check_display . '" title="' . $check_display . '">' . _AM_FORM_DISPLAY_MULTIPLE . '</a>';
        } else {
            $check_display = $ele_display;
        }
        $elements[$i]['content']['ele_display'] = $check_display;
        $elements[$i]['content']['ele_private'] = $thisElement->getVar('ele_private');
        $elementHeadings[$i]['text'] = $colhead ? printSmart($colhead) : printSmart($elementCaption);
        $elementHeadings[$i]['ele_id'] = $ele_id;
        $elementHeadings[$i]['selected'] = in_array($ele_id, $headerlistArray) ? " selected" : "";
				if(strpos($ele_type, 'userAccount') !== 0) {
					$elementHeadingsForMapping[] = array('text' => $colhead ? printSmart($colhead) : printSmart($elementCaption), 'ele_id' => $ele_id);
				}
        $i++;
    }

    // add in the metadata headers
    $creator_email_selected = (in_array('creator_email', $headerlistArray)) ? " selected" : "";
    array_unshift($elementHeadings,array('text'=>_formulize_DE_CALC_CREATOR_EMAIL, 'ele_id'=>'creator_email', 'selected'=>$creator_email_selected));

    $mod_datetime_selected = (in_array('mod_datetime', $headerlistArray) OR in_array('mod_date', $headerlistArray)) ? " selected" : "";
    array_unshift($elementHeadings,array('text'=>_formulize_DE_CALC_MODDATE, 'ele_id'=>'mod_date', 'selected'=>$mod_datetime_selected));

    $creation_datetime_selected = (in_array('creation_datetime', $headerlistArray) OR in_array('creation_date', $headerlistArray)) ? " selected" : "";
    array_unshift($elementHeadings,array('text'=>_formulize_DE_CALC_CREATEDATE, 'ele_id'=>'creation_datetime', 'selected'=>$creation_datetime_selected));

    $mod_uid_selected = (in_array('mod_uid', $headerlistArray) OR in_array('proxyid', $headerlistArray)) ? " selected" : "";
    array_unshift($elementHeadings,array('text'=>_formulize_DE_CALC_MODIFIER, 'ele_id'=>'mod_uid', 'selected'=>$mod_uid_selected));

    $creation_uid_selected = (in_array('creation_uid', $headerlistArray) OR in_array('uid', $headerlistArray)) ? " selected" : "";
    array_unshift($elementHeadings,array('text'=>_formulize_DE_CALC_CREATOR, 'ele_id'=>'creation_uid', 'selected'=>$creation_uid_selected));

    // get a list of applications this form is involved with
    $thisFormApplications = $application_handler->getApplicationsByForm($fid);
    foreach($thisFormApplications as $thisApp) {
        $formApplications[] = $thisApp->getVar('appid');
    }

    // get permission data for this form
    // get group lists
    $groupListSQL = "SELECT gl_id, gl_name, gl_groups FROM ".$xoopsDB->prefix("group_lists")." ORDER BY gl_name";
    $grouplists = array();
    if (isset($_POST['grouplistname']) AND $_POST['grouplistname']) {
        $selectedGroupList = $_POST['grouplistname'];
    } elseif (isset($_POST['loadthislist']) AND $_POST['loadthislist']) {
        $selectedGroupList = intval($_POST['loadthislist']);
    } elseif (isset($_POST['useselection']) || isset($_POST['search_by_user'])) {
        $selectedGroupList = 0;
    } elseif (isset($_POST['grouplists'])) {
        $selectedGroupList = intval($_POST['grouplists']);
    }
    $grouplists[0]['id'] = 0;
    $grouplists[0]['name'] = "No group list selected";
    $grouplists[0]['selected'] = $selectedGroupList ? "" : " selected";
    if ($result = $xoopsDB->query($groupListSQL)) {
        while($array = $xoopsDB->fetchArray($result)) {
            $grouplists[$array['gl_id']]['id'] = $array['gl_id'];
            $grouplists[$array['gl_id']]['name'] = $array['gl_name'];
            if ((is_numeric($selectedGroupList) AND $array['gl_id'] == $selectedGroupList) OR $array['gl_name'] === $selectedGroupList) {
                $glSelectedText = " selected";
                $selectedGroups = explode(",",$array['gl_groups']);
            } else {
                $glSelectedText = "";
            }
            $grouplists[$array['gl_id']]['selected'] = $glSelectedText;
        }
    }

    // get the list of groups
    $member_handler = xoops_gethandler('member');
    $allGroups = $member_handler->getGroups();
    $groups = array();
		$groupsMinusEntryGroups = array();
    $submitted_user = "";
    if (!isset($selectedGroups)) {
			$selectedGroups = array();
			if ($_POST['search_by_user']) {
            $searchUser = $_POST['submitted_user'];
            $requestedUser = $member_handler->getUsers(new Criteria('uid', formulize_db_escape($searchUser)));
				if (is_object($requestedUser[0])) {
					$selectedGroups = $requestedUser[0]->getGroups();
                $submitted_user = $requestedUser[0]->getVar('uname');
				} else {
                $submitted_user = _formulize_NO_MATCH_FOUND;
				}
			} else {
				$selectedGroups = (isset($_POST['groups']) AND is_array($_POST['groups'])) ? $_POST['groups'] : array();
			}
    }
		$selectedGroups = array_unique(array_filter($selectedGroups, 'is_numeric'));
    $orderGroups = isset($_POST['order']) ? $_POST['order'] : "creation";
    foreach($allGroups as $thisGroup) {
        $groups[$thisGroup->getVar('name')]['id'] = $thisGroup->getVar('groupid');
        $groups[$thisGroup->getVar('name')]['name'] = $thisGroup->getVar('name');
        $groups[$thisGroup->getVar('name')]['selected'] = in_array($thisGroup->getVar('groupid'), $selectedGroups) ? " selected" : "";
				if(intval($thisGroup->getVar('entry_id')) == 0) {
					$groupsMinusEntryGroups[$thisGroup->getVar('name')] = $groups[$thisGroup->getVar('name')];
				}
    }
    if ($orderGroups == "alpha") {
        ksort($groups);
        ksort($groupsMinusEntryGroups);
    }
    $groupOptions = formulizeHandler::getGroupOptionsForAdminLists($orderGroups);

    // setup the user selection list
    // 1. Make Formulize Autocomplete Users Element Object - config settings for element
    $autocompleteUsersHandler = xoops_getmodulehandler('autocompleteUsersElement', 'formulize');
    $autocompleteUsersObject = $autocompleteUsersHandler->create();
    $autocompleteUsersObject->setVar('ele_value', $autocompleteUsersHandler->getDefaultEleValue());
    $autocompleteUsersObject->setVar('ele_handle', 'permissionUserList');
    $autocompleteUsersObject->setVar('ele_type', 'autocompleteUsers');
    $autocompleteUsersObject->setVar('ele_display', 1);
    // 2. Render the element to get a xoopsform element object
    $userSelectionList = $autocompleteUsersHandler->render($autocompleteUsersObject->getVar('ele_value'), '', 'submitted_user', isDisabled: false, element: $autocompleteUsersObject, entry_id: 'new');
    // 3. Render the xoopsform element object to get the markup
    $userSelectionList = $userSelectionList->render();

    // Builds the entry-group selector widget HTML for a template group's permission panel.
    // Uses AJAX search so admins can find entry groups by name without loading all of them.
    if (!function_exists('formulize_buildEntryGroupSelectorWidget')) {
        function formulize_buildEntryGroupSelectorWidget($templateGroupId, $ajaxUrl, $groupName = '', $formSingular = '') {
            $tgid = intval($templateGroupId);
            $ajaxUrlJs = json_encode($ajaxUrl);
            $tgidJs = json_encode($tgid);
            $groupNameEsc = htmlspecialchars((string) $groupName, ENT_QUOTES, 'UTF-8');
            global $xoopsUser;
            $currentUid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;

            $css = '';
            if (empty($GLOBALS['formulize_egsStyleOutput'])) {
                $GLOBALS['formulize_egsStyleOutput'] = true;
                $css = '<style>
.egs-widget{margin-top:12px;padding-top:10px;border-top:1px solid #ddd;}
.egs-ac-input{width:450px;}
.egs-selected-row{padding:2px 0;}
.egs-remove-btn{background:none;border:none;color:#a00;cursor:pointer;font-weight:bold;padding:0 4px 0 0;}
.egs-remove-btn:hover{color:#f00;}
.egs-pending{margin-top:6px;}
.egs-reload-btn{margin-top:8px;}
.entry-group-panel{background:#f9f6ee;border-left:4px solid #c8a000;padding:0 10px 10px 10px;margin-bottom:4px;}
.entry-group-notice{background:#fff8d6;border:1px solid #e8c800;padding:6px 10px;margin-bottom:10px;font-size:.9em;}
.entry-group-subtitle{color:#666;font-size:.85em;margin-bottom:6px;}
</style>';
            }

            $js = '';
            if (empty($GLOBALS['formulize_egsJsOutput'])) {
                $GLOBALS['formulize_egsJsOutput'] = true;
                $js = '<script>
var egsState={};
function egsInit(tgid,ajaxUrl,uid){
    egsState[tgid]={url:ajaxUrl,uid:uid};
    jQuery("#egs-ac-input-"+tgid).autocomplete({
        source:function(request,response){
            jQuery.ajax({url:egsState[tgid].url,data:{op:"entry_group_search",uid:egsState[tgid].uid,template_group_id:tgid,term:request.term},dataType:"json",
                success:function(data){
                    if(!data||data.error||!data.length){response([]);return;}
                    response(jQuery.map(data,function(g){return{label:g.name,value:g.id};}));
                },
                error:function(){response([]);}
            });
        },
        minLength:1,
        delay:200,
        select:function(event,ui){
            event.preventDefault();
            egsAdd(tgid,ui.item.value,ui.item.label);
            jQuery("#egs-ac-input-"+tgid).val("");
            return false;
        },
        focus:function(event,ui){
            event.preventDefault();
            jQuery("#egs-ac-input-"+tgid).val(ui.item.label);
            return false;
        }
    });
}
function egsAdd(tgid,gid,name){
    if(jQuery("#egs-hidden-"+tgid+"-"+gid).length>0)return;
    jQuery("#egs-hiddens-"+tgid).append("<input type=\"hidden\" name=\"groups[]\" id=\"egs-hidden-"+tgid+"-"+gid+"\" value=\""+gid+"\">");
    jQuery("#egs-pending-"+tgid).append("<div class=\"egs-selected-row\" id=\"egs-pending-row-"+tgid+"-"+gid+"\"><button type=\"button\" class=\"egs-remove-btn\" onclick=\"egsCancelAdd("+tgid+","+gid+")\">&#215;</button> "+jQuery("<div>").text(name).html()+"</div>");
}
function egsCancelAdd(tgid,gid){
    jQuery("#egs-hidden-"+tgid+"-"+gid).remove();
    jQuery("#egs-pending-row-"+tgid+"-"+gid).remove();
}
</script>';
            }

            $html  = $css . $js;
            $html .= '<div class="egs-widget">';
            $placeholder = $formSingular ? 'Search for specific ' . htmlspecialchars($formSingular, ENT_QUOTES, 'UTF-8') . ' groups' : htmlspecialchars(_AM_EGS_SEARCH_PLACEHOLDER, ENT_QUOTES, 'UTF-8');
            $html .= '<input type="text" id="egs-ac-input-' . $tgid . '" class="egs-ac-input" placeholder="' . $placeholder . '" autocomplete="off">';
            $html .= '<div class="egs-pending" id="egs-pending-' . $tgid . '"></div>';
            $html .= '<div id="egs-hiddens-' . $tgid . '"></div>';
            $html .= '<div class="egs-reload-btn"><button type="button" onclick="formulize_reload()">' . _AM_EGS_SHOW_SELECTED . '</button></div>';
            $html .= '</div>'; // .egs-widget
            $html .= '<script>jQuery(document).ready(function(){egsInit(' . $tgidJs . ',' . $ajaxUrlJs . ',' . $currentUid . ');});</script>';

            return $html;
        }
    }

    // Build group metadata lookup (entry_id, form_id, is_group_template) for all selected groups
    $groupMetaMap = array();
    if (!empty($selectedGroups)) {
        $safeSelectedIds = implode(',', array_map('intval', $selectedGroups));
        $gmResult = $xoopsDB->query("SELECT groupid, entry_id, form_id, is_group_template FROM " . $xoopsDB->prefix('groups') . " WHERE groupid IN ($safeSelectedIds)");
        while ($gmResult && $gmRow = $xoopsDB->fetchArray($gmResult)) {
            $groupMetaMap[intval($gmRow['groupid'])] = $gmRow;
        }
    }
    $egsAjaxUrl = XOOPS_URL . '/modules/formulize/formulize_xhr_responder.php';

    // get all the permissions for the selected groups for this form
    $gperm_handler =& xoops_gethandler('groupperm');
    $formulize_permHandler = new formulizePermHandler($fid);
    $filterSettings = $formObject->getVar('filterSettings');
    $groupperms = array();
    $groupfilters = array();
    $i = 0;
    foreach($selectedGroups as $thisGroup) {
        // get all the permissions this group has on this form
        $criteria = new CriteriaCompo(new Criteria('gperm_groupid', $thisGroup));
        $criteria->add(new Criteria('gperm_itemid', $fid));
        $criteria->add(new Criteria('gperm_modid', getFormulizeModId()));
        $perms = $gperm_handler->getObjects($criteria, true);
        if($groupObject = $member_handler->getGroup($thisGroup)) {

        $thisMeta = isset($groupMetaMap[intval($thisGroup)]) ? $groupMetaMap[intval($thisGroup)] : null;
        $isEntryGroup = $thisMeta && intval($thisMeta['entry_id']) > 0;
        $isTemplateGroup = $thisMeta && intval($thisMeta['is_group_template']) == 1;

        $groupperms[$i]['name'] = $groupObject->getVar('name');
        $groupperms[$i]['id'] = $groupObject->getVar('groupid');
        foreach($perms as $perm) {
            $groupperms[$i][$perm->getVar('gperm_name')] = " checked";
        }
        // group-specific-scope
        $scopeGroups = $formulize_permHandler->getGroupScopeGroupIds($groupObject->getVar('groupid'));
        if ($scopeGroups === false) {
            $groupperms[$i]['groupscope_choice'][0] = " selected";
            $groupperms[$i]['groupscope_selected'] = array(0);
            $groupperms[$i]['groupscope_text'] = _AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWOTHERGROUPISAMEMEBER;
            $groupperms[$i]['groupscope_is_custom'] = false;
        } else {
            foreach ($scopeGroups as $thisScopeGroupId) {
                $groupperms[$i]['groupscope_choice'][$thisScopeGroupId] = " selected";
            }
            $groupperms[$i]['groupscope_selected'] = array_values($scopeGroups);
            // a template group's entry groups are stored with it, so name the template group and count them, instead of naming them all
            $templateGroupMap = formulizeHandler::getTemplateToEntryGroupMap();
            $entryGroupsCountedInTemplates = array();
            foreach ((array) $scopeGroups as $sgid) {
                if (isset($templateGroupMap[intval($sgid)])) {
                    $entryGroupsCountedInTemplates = array_merge($entryGroupsCountedInTemplates, array_intersect($templateGroupMap[intval($sgid)], $scopeGroups));
                }
            }
            $scopeNames = array();
            foreach ((array) $scopeGroups as $sgid) {
                if (intval($sgid) == 0) {
                    $scopeNames[] = _AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWOTHERGROUPISAMEMEBER;
                } elseif (in_array(intval($sgid), $entryGroupsCountedInTemplates)) {
                    continue;
                } else {
                    $sgObj = $member_handler->getGroup(intval($sgid));
                    $sgName = $sgObj ? $sgObj->getVar('name') : "Group $sgid";
                    $entryGroupCount = isset($templateGroupMap[intval($sgid)]) ? count(array_intersect($templateGroupMap[intval($sgid)], $scopeGroups)) : 0;
                    if ($entryGroupCount == 1) {
                        $sgName = sprintf(_AM_PERMISSIONS_GROUPSCOPE_TEMPLATE_GROUP_ONE, $sgName);
                    } elseif ($entryGroupCount > 1) {
                        $sgName = sprintf(_AM_PERMISSIONS_GROUPSCOPE_TEMPLATE_GROUP, $sgName, $entryGroupCount);
                    }
                    $scopeNames[] = $sgName;
                }
            }
            $groupperms[$i]['groupscope_text'] = $scopeNames ? implode(', ', $scopeNames) : _AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWOTHERGROUPISAMEMEBER;
            $groupperms[$i]['groupscope_is_custom'] = true;
        }

        if ($isEntryGroup) {
            $eagFormId = intval($thisMeta['form_id']);
            $eagFormObject = $form_handler->get($eagFormId);
            $eagFormPlural = $eagFormObject ? $eagFormObject->getVar('plural') : '';
            // Derive template group name from entry group name (format: "{entry} - {CategoryName}")
            $entryGroupRawName = $groupObject->getVar('name');
            $dashPos = strrpos($entryGroupRawName, ' - ');
            $templateGroupName = ($dashPos !== false) ? substr($entryGroupRawName, $dashPos + 3) : '';
            // A permission is inherited (disabled) only if the governing template group has it.
            // Permissions set specifically on this entry group as overrides remain editable.
            $templateGroupPerms = array();
            if ($eagFormId) {
                $egCatSuffix    = ($dashPos !== false) ? substr($entryGroupRawName, $dashPos) : '';
                $egCatSuffixSafe = formulize_db_escape($egCatSuffix);
                $tgLookupRes = $xoopsDB->query(
                    "SELECT groupid FROM `" . $xoopsDB->prefix('groups') . "`"
                    . " WHERE form_id = $eagFormId AND is_group_template = 1 AND name LIKE '%$egCatSuffixSafe' LIMIT 1"
                );
                if ($tgLookupRes && ($tgLookupRow = $xoopsDB->fetchArray($tgLookupRes))) {
                    $tgLookupId = intval($tgLookupRow['groupid']);
                    $tgPermCriteria = new CriteriaCompo(new Criteria('gperm_groupid', $tgLookupId));
                    $tgPermCriteria->add(new Criteria('gperm_itemid', $fid));
                    $tgPermCriteria->add(new Criteria('gperm_modid', getFormulizeModId()));
                    foreach ($gperm_handler->getObjects($tgPermCriteria, true) as $tgPerm) {
                        $templateGroupPerms[$tgPerm->getVar('gperm_name')] = true;
                    }
                }
            }
            foreach (formulizePermHandler::getPermissionList() as $pn) {
                $groupperms[$i][$pn . '_inherited'] = isset($templateGroupPerms[$pn]);
            }
            $groupperms[$i]['view_their_own_entries_inherited'] = true;
            $entryGroupFilterSettings = ($filterSettings && isset($filterSettings[intval($thisGroup)])) ? $filterSettings[intval($thisGroup)] : "";
            $filterConditions = array('all' => array(), 'oom' => array());
            if ($entryGroupFilterSettings) {
                $htmlFormId = $tableform ? "form-2" : "form-3";
                $readout = getExistingFilter($entryGroupFilterSettings, $fid."_".$thisGroup."_filter", $fid, $htmlFormId, 0, "oom");
                if (is_array($readout)) {
                    $filterConditions = $readout;
                }
            }
            $groupperms[$i]['filter_conditions'] = $filterConditions;
            $groupperms[$i]['is_entry_group'] = true;
            $groupperms[$i]['template_group_name'] = htmlspecialchars((string) $templateGroupName, ENT_QUOTES, 'UTF-8');
            $groupperms[$i]['eag_form_plural'] = htmlspecialchars((string) $eagFormPlural, ENT_QUOTES, 'UTF-8');
            $groupperms[$i]['entry_group_notice'] = sprintf(_AM_ENTRY_GROUP_NOTICE, $groupperms[$i]['eag_form_plural']);
        } else {
            // per-group-filters (entry groups inherit from template, not edited directly)
            $filterSettingsToSend = isset($filterSettings[$thisGroup]) ? $filterSettings[$thisGroup] : "";
            $htmlFormId = $tableform ? "form-2" : "form-3"; // the form id will vary depending on the tabs, and tableforms have no elements tab
            $groupperms[$i]['groupfilter'] = formulize_createFilterUI($filterSettingsToSend, $fid."_".$thisGroup."_filter", $fid, $htmlFormId, 0, "oom");
            $groupperms[$i]['existingFilter'] = getExistingFilter($filterSettingsToSend, $fid."_".$thisGroup."_filter", $fid, $htmlFormId, 0, "oom");
            $groupperms[$i]['hasgroupfilter'] = $filterSettingsToSend ? " checked" : "";
        }

        if ($isTemplateGroup) {
            $groupperms[$i]['is_template_group'] = true;
            $tgGroupName = (string) $groupObject->getVar('name');
            $tgFormId = intval($thisMeta['form_id']);
            $tgFormObject = $tgFormId ? $form_handler->get($tgFormId) : null;
            $tgFormSingular = $tgFormObject ? (string) $tgFormObject->getVar('singular') : '';
            $groupperms[$i]['egs_widget'] = formulize_buildEntryGroupSelectorWidget(intval($thisGroup), $egsAjaxUrl, $tgGroupName, $tgFormSingular);
        }

        $i++;
        }
        unset($criteria);
    }

    // Reorder $groupperms so each entry group appears immediately after its parent template group.
    // Matching is done on form_id + category suffix (the part after the last " - " in the name).
    if (!empty($groupperms)) {
        $egsByKey = array();
        $nonEntryPerms = array();
        foreach ($groupperms as $gp) {
            if (!empty($gp['is_entry_group'])) {
                $egId = $gp['id'];
                $egFormId = isset($groupMetaMap[$egId]) ? intval($groupMetaMap[$egId]['form_id']) : 0;
                $egsByKey[$egFormId . ':' . $gp['template_group_name']][] = $gp;
            } else {
                $nonEntryPerms[] = $gp;
            }
        }
        $reordered = array();
        foreach ($nonEntryPerms as $gp) {
            $reordered[] = $gp;
            if (!empty($gp['is_template_group'])) {
                $tgId = $gp['id'];
                $tgFormId = isset($groupMetaMap[$tgId]) ? intval($groupMetaMap[$tgId]['form_id']) : 0;
                $tgName = $gp['name'];
                $tgDash = strrpos($tgName, ' - ');
                $tgCategory = htmlspecialchars(
                    ($tgDash !== false) ? substr($tgName, $tgDash + 3) : $tgName,
                    ENT_QUOTES, 'UTF-8'
                );
                $key = $tgFormId . ':' . $tgCategory;
                if (isset($egsByKey[$key])) {
                    foreach ($egsByKey[$key] as $egp) {
                        $reordered[] = $egp;
                    }
                    unset($egsByKey[$key]);
                }
            }
        }
        foreach ($egsByKey as $orphans) {
            foreach ($orphans as $egp) {
                $reordered[] = $egp;
            }
        }
        $groupperms = $reordered;
    }

    // get all the permissions for the submitted_user
    if ($_POST['search_by_user']) {
        // Initialize $userperms
        // The basics
        $userperms['view_form'] = array();
        $userperms['add_own_entry'] = array();
        $userperms['update_own_entry'] = array();
        $userperms['update_group_entries'] = array();
        $userperms['update_other_entries'] = array();
        $userperms['delete_own_entry'] = array();
        $userperms['delete_group_entries'] = array();
        $userperms['delete_other_entries'] = array();

        // Visibility
        $userperms['view_private_elements'] = array();
        $userperms['view_their_own_entries'] = array(); //always on
        $userperms['view_globalscope'] = array();

        $userperms['view_groupscope'] = array();
        foreach($groups as $group) {
            $userperms['view_groupscope'][$group['id']] = array();
        }

        $userperms['view_groupfilter'] = array();
        $userperms['view_groupfilter']['all'] = array();
        $userperms['view_groupfilter']['oom'] = array();

        // Publishing 'Saved Views' of form entries
        $userperms['manage_own'] = array(); //always on
        $userperms['publish_reports'] = array();
        $userperms['publish_globalscope'] = array();
        $userperms['update_other_reports'] = array();
        $userperms['delete_other_reports'] = array();

        // Advanced options
        $userperms['import_data'] = array();
        $userperms['set_notifications_for_others'] = array();
        $userperms['add_proxy_entries'] = array();
        $userperms['update_entry_ownership'] = array();
        $userperms['ignore_editing_lock'] = array();
        $userperms['edit_form'] = array();
        $userperms['delete_form'] = array();

        foreach($groupperms as $groupperm) {
            // The basics
            if ($groupperm['view_form'] == " checked") {
                array_push($userperms['view_form'], $groupperm['name']);
            }
            if ($groupperm['add_own_entry'] == " checked") {
                array_push($userperms['add_own_entry'], $groupperm['name']);
            }
            if ($groupperm['update_own_entry'] == " checked") {
                array_push($userperms['update_own_entry'], $groupperm['name']);
            }
            if ($groupperm['update_group_entries'] == " checked") {
                array_push($userperms['update_group_entries'], $groupperm['name']);
            }
            if ($groupperm['update_other_entries'] == " checked") {
                array_push($userperms['update_other_entries'], $groupperm['name']);
            }
            if ($groupperm['delete_own_entry'] == " checked") {
                array_push($userperms['delete_own_entry'], $groupperm['name']);
            }
            if ($groupperm['delete_group_entries'] == " checked") {
                array_push($userperms['delete_group_entries'], $groupperm['name']);
            }
            if ($groupperm['delete_other_entries'] == " checked") {
                array_push($userperms['delete_other_entries'], $groupperm['name']);
            }

            // Visibility
            if ($groupperm['view_private_elements'] == " checked") {
                array_push($userperms['view_private_elements'], $groupperm['name']);
            }

            array_push($userperms['view_their_own_entries'], $groupperm['name']); //always on

            if ($groupperm['view_globalscope'] == " checked") {
                array_push($userperms['view_globalscope'], $groupperm['name']);
            }

            foreach($groups as $group) {
								if ($groupperm['groupscope_choice'][0] == " selected" AND $groupperm['name'] == $group['name']) {
   								$userperms['view_groupscope']["checked"] = true;
									array_push($userperms['view_groupscope'][$group['id']], '');
								}
                if ($groupperm['groupscope_choice'][$group['id']] == " selected") {
                  $userperms['view_groupscope']["checked"] = true;
                  array_push($userperms['view_groupscope'][$group['id']], $groupperm['name']);
                }
            }

            if ($groupperm['existingFilter']['all']) {
                foreach($groupperm['existingFilter']['all'] as $filter) {
                    if (!$userperms['view_groupfilter']['all'][$filter]) {
                        $userperms['view_groupfilter']['all'][$filter] = array();
                    }
                    array_push($userperms['view_groupfilter']['all'][$filter], $groupperm['name']);
                }
            }

            if ($groupperm['existingFilter']['oom']) {
                foreach($groupperm['existingFilter']['oom'] as $filter) {
                    if (!$userperms['view_groupfilter']['oom'][$filter]) {
                        $userperms['view_groupfilter']['oom'][$filter] = array();
                    }
                    array_push($userperms['view_groupfilter']['oom'][$filter], $groupperm['name']);
                }
            }

            // Publishing 'Saved Views' of form entries
            array_push($userperms['manage_own'], $groupperm['name']); //always on

            if ($groupperm['publish_reports'] == " checked") {
                array_push($userperms['publish_reports'], $groupperm['name']);
            }
            if ($groupperm['publish_globalscope'] == " checked") {
                array_push($userperms['publish_globalscope'], $groupperm['name']);
            }
            if ($groupperm['update_other_reports'] == " checked") {
                array_push($userperms['update_other_reports'], $groupperm['name']);
            }
            if ($groupperm['delete_other_reports'] == " checked") {
                array_push($userperms['delete_other_reports'], $groupperm['name']);
            }

            // Advanced options

            if ($groupperm['import_data'] == " checked") {
                array_push($userperms['import_data'], $groupperm['name']);
            }
            if ($groupperm['set_notifications_for_others'] == " checked") {
                array_push($userperms['set_notifications_for_others'], $groupperm['name']);
            }
            if ($groupperm['add_proxy_entries'] == " checked") {
                array_push($userperms['add_proxy_entries'], $groupperm['name']);
            }
            if ($groupperm['update_entry_ownership'] == " checked") {
                array_push($userperms['update_entry_ownership'], $groupperm['name']);
            }
            if ($groupperm['ignore_editing_lock'] == " checked") {
                array_push($userperms['ignore_editing_lock'], $groupperm['name']);
            }
            if ($groupperm['edit_form'] == " checked") {
                array_push($userperms['edit_form'], $groupperm['name']);
            }
            if ($groupperm['delete_form'] == " checked") {
                array_push($userperms['delete_form'], $groupperm['name']);
            }
        }
    }
} else {
    $fid = $_GET['fid']; // guaranteed to be 'new' based on if condition
    if ($_GET['tableform']) {
    $newtableform = true;
    }
    $formName = "";
		$singular = "";
		$plural = "";
    $singleentry = array(2 => "off"); // need to send a default for this
    $member_handler_se = xoops_gethandler('member');
    $regGroupObj = $member_handler_se->getGroup(XOOPS_GROUP_USERS);
    $singleentry_groups = array(array('id' => 2, 'name' => $regGroupObj ? $regGroupObj->getVar('name') : 'Registered Users', 'value' => 'off'));
    $defaultform = 0;
    $defaultlist = 0;
    $form_handle = "";
    $store_revisions = 0;
		$send_digests = 0;
		$defaultpi = 0;
		$pioptions = array();
		$entries_are_users = 0;
		$entries_are_users_user_is_owner = 0;
		$entries_are_users_conditions_ui = ""; // Don't show conditions UI for new forms - no elements exist yet
		$entries_are_users_default_groups_ui = formulize_renderDefaultGroupsUI(array());
		$entries_are_users_default_groups_selected = array();
		$template_group_metadata = array();
		$entries_are_groups = 0;
		$group_categories = array();
    if ($_GET['aid']) {
        $formApplications = array(intval($_GET['aid']));
    }
    $groupsCanEditDefaults = $xoopsUser->getGroups();
    $regUserGroupKey = array_search(2, $groupsCanEditDefaults);
    if(count((array) $groupsCanEditDefaults)>1 AND $regUserGroupKey !== false) {
        unset($groupsCanEditDefaults[$regUserGroupKey]); // don't give edit_form perm to registered users group unless it is the only group the user is a member of
    }
    $member_handler = xoops_gethandler('member');
    $allGroups = $member_handler->getGroups();
    foreach($allGroups as $thisGroup) {
        $groupsCanEditOptions[$thisGroup->getVar('groupid')] = $thisGroup->getVar('name');
    }
		$connections = array();
}

// get a list of all the custom element types that are present
// custom element classes must contain "Element.php" as the final part of the filename
$classFiles = scandir(XOOPS_ROOT_PATH."/modules/formulize/class/");
$customElements = array();
$i = 0;
foreach($classFiles as $thisFile) {
	if (substr($thisFile, -11)=="Element.php") {
			$customType = substr($thisFile, 0, strpos($thisFile, "Element.php"));
			$customElementHandler = xoops_getmodulehandler($customType."Element", "formulize");
			$customElementObject = $customElementHandler->create();
			if(!$customElementObject->isSystemElement) {
			$customElements[$i]['type'] = $customType;
			$customElements[$i]['name'] = $customElementObject->name;
			$i++;
		}
	}
}


$i = 1;
$applications = array();
foreach($allApps as $thisApp) {
    $applications[$i]['appid'] = $thisApp->getVar('appid');
    $applications[$i]['text'] = printSmart($thisApp->getVar('name'),50);
    if (isset($formApplications)) {
        $applications[$i]['selected'] = in_array($thisApp->getVar('appid'),$formApplications) ? " selected" : "";
    } else {
        $applications[$i]['selected'] = "";
    }
    $i++;
}

// common values should be assigned to all tabs
$common['name'] = $formName;
$common['singular'] = $singular;
$common['plural'] = $plural;
$common['fid'] = $fid;
$common['aid'] = $aid;
$common['defaultform'] = $defaultform;
$common['defaultlist'] = $defaultlist;
$common['form_object'] = $formObject;
$common['note'] = $note;
// the code editor highlights with CodeMirror's PHP mode, which needs an opening tag before it will treat
// the content as PHP at all, so make sure one is there for editing. The code itself is stored either way.
foreach(array('on_before_save', 'on_after_save', 'on_delete', 'custom_edit_check') as $procedure) {
    $common[$procedure] = ($fid != "new" AND isset($formObject)) ? ensureOpeningPHPTag($formObject->getVar($procedure)) : '';
}
$common['entry_description'] = $entry_description ?? '';
$common['usage_notes'] = $usage_notes ?? '';
$common['data_conventions'] = $data_conventions ?? '';
$common['defaultpi'] = $defaultpi;
$common['pioptions'] = $pioptions;
$common['formTitle'] = "this form"; // used to refer to the form in the primary identifier selection UI
$common['standardTypes'] = formulizeHandler::getStandardElementTypes();
if($fid != "new") {
	$common['allFormTitles'] = $form_handler->getAllFormTitles();
	$common['allFormTitles'][$fid] = _AM_ELE_CLONE_TO_FORM_THISFORM;
}

$permissions = array();
$permissions['hello'] = "Hello Permission World";

// need to get screen data so this can be populated properly
$screens = array();
$screen_handler = xoops_getmodulehandler('screen', 'formulize');
$criteria_object = new Criteria('type','multiPage');
$multiPageFormScreens = $screen_handler->getObjects($criteria_object,$fid);
$i = 1;
foreach($multiPageFormScreens as $screen) {
    $screens['screens'][$i]['sid'] = $screen->getVar('sid');
    $screens['screens'][$i]['title'] = $screen->getVar('title');
    $i++;
}
$listOfEntriesScreens = $screen_handler->getObjects(new Criteria('type','listOfEntries'),$fid);
$i = 1;
foreach($listOfEntriesScreens as $screen) {
    $screens['listOfEntries'][$i]['sid'] = $screen->getVar('sid');
    $screens['listOfEntries'][$i]['title'] = $screen->getVar('title');
    $i++;
}
$templateScreens = $screen_handler->getObjects(new Criteria('type','template'),$fid);
$i = 1;
foreach($templateScreens as $screen) {
    $screens['template'][$i]['sid'] = $screen->getVar('sid');
    $screens['template'][$i]['title'] = $screen->getVar('title');
    $i++;
}
$calendarScreens = $screen_handler->getObjects(new Criteria('type','calendar'),$fid);
$i=1;
foreach($calendarScreens as $screen) {
    $screens['calendar'][$i]['sid'] = $screen->getVar('sid');
    $screens['calendar'][$i]['title'] = $screen->getVar('title');
    $i++;
}
$mapScreens = $screen_handler->getObjects(new Criteria('type','map'),$fid);
$i=1;
foreach($mapScreens as $screen) {
    $screens['map'][$i]['sid'] = $screen->getVar('sid');
    $screens['map'][$i]['title'] = $screen->getVar('title');
    $i++;
}
$criteria_object = new Criteria('type','form');
$legacyFormScreens = $screen_handler->getObjects($criteria_object,$fid);
$i = 1;
foreach($legacyFormScreens as $screen) {
    $screens['legacy'][$i]['sid'] = $screen->getVar('sid');
    $screens['legacy'][$i]['title'] = $screen->getVar('title');
    $i++;
}

$settings = array();
$settings['singleentry'] = $singleentry;
$settings['singleentry_groups'] = $singleentry_groups;
$settings['singleentry_group_autocomplete_ui'] = formulize_renderSingleentryGroupsUI();
$settings['form_handle'] = $form_handle;
$settings['send_digests'] = $send_digests;
$settings['store_revisions'] = $store_revisions;
$settings['revisionsDisabled'] = formulizeRevisionsForAllFormsIsOn() ? 'disabled="disabled"' : '';
$settings['istableform'] = ($tableform OR $newtableform) ? true : false;
$settings['entries_are_users'] = $entries_are_users;
$settings['entries_are_users_user_is_owner'] = $entries_are_users_user_is_owner;
$settings['entries_are_users_conditions_ui'] = $entries_are_users_conditions_ui;
$settings['entries_are_users_has_conditions'] = $entries_are_users_has_conditions ?? false;
$settings['open_group_conditions_panels'] = isset($_POST['open_group_conditions_panels']) ? preg_replace('/[^0-9,]/', '', $_POST['open_group_conditions_panels']) : '';
$settings['entries_are_users_default_groups_ui'] = $entries_are_users_default_groups_ui;
$settings['entries_are_users_default_groups_selected'] = $entries_are_users_default_groups_selected;
$settings['per_group_conditions_ui'] = $per_group_conditions_ui;
$settings['template_group_clusters'] = $template_group_clusters;
$settings['template_group_metadata_json'] = json_encode($template_group_metadata);
$settings['entries_are_groups'] = $entries_are_groups;
$settings['group_categories'] = $group_categories;
$settings['connections'] = $connections[0]['content']; // 0 will be first, ie: primary, relationship. 'content' for that will include all the links, which is what template looks for

// Check if we should show the user mapping UI
// Default to true, and only set to false if conditions indicate we shouldn't show it
$settings['show_user_mapping_ui'] = true;
if($fid != "new" && $entries_are_users == 1) {
	// The user account uid element has the handle formulize_user_account_uid_X where X is the form id
	$userAccountUidHandle = 'formulize_user_account_uid_' . $fid;

	// Single query to check: total entries, and max value in the user account uid field
	$checkSql = "SELECT COUNT(*) as total_entries, MAX(`" . $userAccountUidHandle . "`) as max_uid FROM " . $xoopsDB->prefix("formulize_" . $form_handle);
	$checkResult = $xoopsDB->query($checkSql);
	$checkRow = $xoopsDB->fetchArray($checkResult);
	$totalEntries = intval($checkRow['total_entries']);
	$maxUid = intval($checkRow['max_uid']);

$settings['entries_are_users_has_associations'] = ($maxUid > 0) ? 1 : 0;
} else {
	$settings['entries_are_users_has_associations'] = 0;
}
if (isset($groupsCanEditOptions)) {
    $settings['groupsCanEditOptions'] = $groupsCanEditOptions;
    $settings['groupsCanEditDefaults'] = $groupsCanEditDefaults;
}

$i = 1;
$adminPage['tabs'][$i]['name'] = _AM_APP_SETTINGS;
$adminPage['tabs'][$i]['template'] = "db:admin/form_settings.html";
$adminPage['tabs'][$i]['content'] = $settings + $common;
$adminPage['tabs'][$i]['content']['applications'] = $applications;
if (isset($elementHeadings)) {
    $adminPage['tabs'][$i]['content']['elementheadings'] = $elementHeadings;
}
if (isset($elementHeadingsForMapping) && !empty($elementHeadingsForMapping)) {
    $adminPage['tabs'][$i]['content']['elementheadings_for_mapping'] = $elementHeadingsForMapping;
}
if (isset($formApplications)) {
    $adminPage['tabs'][$i]['content']['formapplications'] = $formApplications;
}
if(isset($entries_are_users) && $entries_are_users == 1 && isset($groupsMinusEntryGroups)) {
    $adminPage['tabs'][$i]['content']['sync_groups'] = array_values($groupsMinusEntryGroups);
    global $icmsUser;
    $adminPage['tabs'][$i]['content']['current_user_uname'] = $icmsUser ? $icmsUser->getVar('uname') : '';
    $syncProxyUserHandler = xoops_getmodulehandler('autocompleteUsersElement', 'formulize');
    $syncProxyUserObject = $syncProxyUserHandler->create();
    $syncProxyUserObject->setVar('ele_value', $syncProxyUserHandler->getDefaultEleValue());
    $syncProxyUserObject->setVar('ele_handle', 'syncProxyUser');
    $syncProxyUserObject->setVar('ele_type', 'autocompleteUsers');
    $syncProxyUserObject->setVar('ele_display', 1);
    $syncProxyUserUI = $syncProxyUserHandler->render($syncProxyUserObject->getVar('ele_value'), '', 'create_entries_proxy_user', isDisabled: false, element: $syncProxyUserObject, entry_id: 'new');
    $adminPage['tabs'][$i]['content']['sync_proxy_user_ui'] = $syncProxyUserUI->render();
}
$i++;

if ($fid != "new") {
    $advanced_calculations = array();
    $advanced_calculation_handler = xoops_getmodulehandler('advancedCalculation', 'formulize');
    $advanced_calculations['advanced_calculations'] = $advanced_calculation_handler->getList($fid);

		$form_id = $fid;
		$selectedFramework = 0;
		include XOOPS_ROOT_PATH.'/modules/formulize/admin/generateTemplateElementHandleHelp.php';
		$advanced_calculations['variabletemplatehelp'] = $listTemplateHelp;

    if (!$tableform AND !$newtableform) {
        $adminPage['tabs'][$i]['name'] = "Elements";
        $adminPage['tabs'][$i]['template'] = "db:admin/form_elements.html";
        $adminPage['tabs'][$i]['content'] = $common;
        if (isset($elements)) {
            $adminPage['tabs'][$i]['content']['elements'] = $elements;
        }
        if (count((array) $customElements)>0) {
            $adminPage['tabs'][$i]['content']['customElements'] = $customElements;
        }
        $i++;
    }

    $adminPage['tabs'][$i]['name'] = "Permissions";
    $adminPage['tabs'][$i]['template'] = "db:admin/form_permissions.html";
    $adminPage['tabs'][$i]['content'] = $common;
    $adminPage['tabs'][$i]['content']['groups'] = $groupsMinusEntryGroups;
    $adminPage['tabs'][$i]['content']['groupOptions'] = $groupOptions;
    $adminPage['tabs'][$i]['content']['selectedGroupIds'] = $selectedGroups;
    $adminPage['tabs'][$i]['content']['grouplists'] = $grouplists;
    $adminPage['tabs'][$i]['content']['order'] = $orderGroups;
    $adminPage['tabs'][$i]['content']['groupperms'] = $groupperms;
    $adminPage['tabs'][$i]['content']['submitted_user'] = $submitted_user;
    $adminPage['tabs'][$i]['content']['userSelectionList'] = $userSelectionList;
    $adminPage['tabs'][$i]['content']['userperms'] = $userperms;
    // version the autocomplete script URL so browsers pick up a changed file instead of a cached copy
    $adminPage['tabs'][$i]['content']['autocomplete_js_version'] = formulize_get_file_version('/modules/formulize/include/js/autocomplete.js');

    // Permission inheritance data
    $adminPage['tabs'][$i]['content']['parent_perm_fid'] = $formObject->getVar('parent_perm_fid', 'n');
    $allFormsForInheritance = isset($common['allFormTitles']) ? $common['allFormTitles'] : array();
    unset($allFormsForInheritance[$fid]);
    $adminPage['tabs'][$i]['content']['allFormsForInheritance'] = $allFormsForInheritance;
    $childFormIds = array();
    $childSql = "SELECT id_form FROM " . $xoopsDB->prefix("formulize_id") . " WHERE parent_perm_fid = " . intval($fid);
    if ($childRes = $xoopsDB->query($childSql)) {
        while ($childRow = $xoopsDB->fetchArray($childRes)) {
            $childFormIds[intval($childRow['id_form'])] = true;
        }
    }
    $adminPage['tabs'][$i]['content']['childFormIds'] = $childFormIds;

    $i++;

    // Activity lists go by when entries were made and changed, which a form over another table doesn't record.
    if (!$tableform AND !$newtableform) {
        $adminPage['tabs'][$i]['name'] = _AM_APP_ACTIVITY;
        $adminPage['tabs'][$i]['slug'] = 'activity-lists';
        $adminPage['tabs'][$i]['template'] = "db:admin/form_activity.html";
        $adminPage['tabs'][$i]['content'] = formulize_activityTabContent($formObject, $screens) + $common;
        $i++;
    }

    $adminPage['tabs'][$i]['name'] = "Screens";
    $adminPage['tabs'][$i]['template'] = "db:admin/form_screens.html";
    $adminPage['tabs'][$i]['content'] = $screens + $common;
    $i++;

    $adminPage['tabs'][$i]['name'] = "Procedures";
    $adminPage['tabs'][$i]['template'] = "db:admin/form_advanced_calculations.html";
    $adminPage['tabs'][$i]['content'] = $advanced_calculations + $common;
    $i++;
}
$adminPage['pagetitle'] = _AM_APP_FORM.$formName;
$adminPage['ai_meta_json'] = json_encode(array('form_handle' => $form_handle));
$adminPage['needsave'] = true;

$breadcrumbtrail[1]['url'] = "page=home";
$breadcrumbtrail[1]['text'] = "Home";
$breadcrumbtrail[2]['url'] = "page=application&aid=$aid&tab=forms";
$breadcrumbtrail[2]['text'] = $appName;
$breadcrumbtrail[3]['text'] = $formName;

/**
 * What the Activity Lists tab of a form's admin page needs
 * @param object $formObject The form
 * @param array $screens The form's screens by type, as admin/form.php gathers them
 * @return array The content for templates/admin/form_activity.html
 */
function formulize_activityTabContent($formObject, $screens) {
	$fid = intval($formObject->getVar('id_form'));

	// the same groups as the Permissions tab. Entry groups are left out, and are given whatever their form-based group is when the tab is saved.
	$groupOptions = formulizeHandler::getGroupOptionsForAdminLists();
	$groupSections = array();
	if(is_array(reset($groupOptions))) {
		foreach($groupOptions as $heading => $groups) {
			$groupSections[] = array('heading' => $heading, 'groups' => $groups);
		}
	} else {
		$groupSections[] = array('heading' => '', 'groups' => $groupOptions);
	}

	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$columnOptions = array();
	foreach($element_handler->getObjects(null, $fid) as $element) {
		if($element->hasData) {
			$heading = $element->getVar('ele_colhead') ? $element->getVar('ele_colhead') : $element->getVar('ele_caption');
			$columnOptions[intval($element->getVar('ele_id'))] = printSmart(trans(undoAllHTMLChars(strip_tags($heading))), 80);
		}
	}

	$screenOptions = function($types, $default) use ($screens) {
		$options = array(0 => $default);
		foreach($types as $type) {
			foreach((isset($screens[$type]) ? $screens[$type] : array()) as $screen) {
				$options[intval($screen['sid'])] = undoAllHTMLChars(trans($screen['title']));
			}
		}
		return $options;
	};

	$activityLists_handler = xoops_getmodulehandler('activityLists', 'formulize');
	$sections = array();
	foreach($activityLists_handler->getListsForForm($fid) as $list) {
		$listId = intval($list->getVar('list_id'));
		// the elements the list shows come first, in the order it shows them, so they're easy to find in a long form. Only when the page
		// is drawn, so a box that's ticked or unticked stays where it is until the next save.
		$listColumnOptions = array();
		foreach(array_map('intval', (array) $list->getVar('columns')) as $elementId) {
			if(isset($columnOptions[$elementId])) {
				$listColumnOptions[$elementId] = $columnOptions[$elementId];
			}
		}
		$listColumnOptions += $columnOptions;
		// and the groups that are given the list come first under their heading, the same way
		$listGroups = array_map('intval', (array) $list->getVar('groups'));
		$listGroupSections = array();
		foreach($groupSections as $groupSection) {
			$chosenGroups = array();
			foreach($groupSection['groups'] as $groupId => $groupName) {
				if(in_array(intval($groupId), $listGroups)) {
					$chosenGroups[$groupId] = $groupName;
				}
			}
			$listGroupSections[] = array('heading' => $groupSection['heading'], 'groups' => $chosenGroups + $groupSection['groups']);
		}
		$sections[$listId] = array(
			'name' => $list->getVar('title'),
			'content' => array(
				'list_id' => $listId,
				'title' => $list->getVar('title', 'e'),
				'handle' => $list->getVar('list_handle', 'e'),
				'icon_kind' => substr($icon = formulizeActivityListsHandler::normalizeIcon($list->getVar('icon', 'n')), 0, 3) == 'fa:' ? 'fa' : ($icon ? 'emoji' : 'clock'),
				'icon_fa' => substr($icon, 0, 3) == 'fa:' ? htmlspecialchars(substr($icon, 3)) : '',
				'icon_emoji' => substr($icon, 0, 6) == 'emoji:' ? htmlspecialchars(substr($icon, 6)) : '',
				'show_new' => $list->getVar('show_new'),
				'show_updated' => $list->getVar('show_updated'),
				'show_deleted' => $list->getVar('show_deleted'),
				'seconds_to_create' => $list->getVar('seconds_to_create'),
				'conditions_ui' => formulize_createFilterUI($activityLists_handler->getConditions($list), "activitylist$listId", $fid, 'form-activity'),
				'unseen_only' => $list->getVar('unseen_only'),
				'seen_before' => htmlspecialchars(formulizeActivityListsHandler::seenBeforeAsTyped($list->getVar('seen_before', 'n'))[0]),
				'seen_before_time' => htmlspecialchars(formulizeActivityListsHandler::seenBeforeAsTyped($list->getVar('seen_before', 'n'))[1]),
				'scope' => $list->getVar('scope'),
				'scope_choice' => $list->getVar('scope_choice'),
				'groups' => (array) $list->getVar('groups'),
				'columns' => array_map('intval', (array) $list->getVar('columns')),
				'named_columns' => array_map('intval', (array) $list->getVar('named_columns')),
				'column_options' => $listColumnOptions,
				'group_sections' => $listGroupSections,
				'entry_limit' => $list->getVar('entry_limit'),
				'day_limit' => $list->getVar('day_limit') ? $list->getVar('day_limit') : '',
				'viewentryscreen' => $list->getVar('viewentryscreen'),
				'viewallscreen' => $list->getVar('viewallscreen'),
				'on_homepage' => $list->getVar('on_homepage'),
			)
		);
	}

	return array(
		'activityLists' => $sections,
		'entryScreenOptions' => $screenOptions(array('screens', 'legacy'), _AM_ACTIVITY_DEFAULT_FORM_SCREEN),
		'listScreenOptions' => $screenOptions(array('listOfEntries', 'calendar', 'map', 'template'), _AM_ACTIVITY_DEFAULT_LIST_SCREEN),
		'scopeOptions' => array('all' => _AM_ACTIVITY_SCOPE_ALL, 'group' => _AM_ACTIVITY_SCOPE_GROUP, 'mine' => _AM_ACTIVITY_SCOPE_MINE),
		'revisionsOn' => $formObject->getVar('store_revisions') ? 1 : 0,
		'fontAwesomeURL' => formulize_fontAwesomeScriptURL()
	);
}
