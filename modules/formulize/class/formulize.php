<?php

###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) Formulize Project                        ##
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
##  Author of this file: Formulize Project                                   ##
##  Project: Formulize                                                       ##
###############################################################################

include_once XOOPS_ROOT_PATH.'/modules/formulize/include/common.php';
#[AllowDynamicProperties]
class FormulizeObject extends XoopsObject {

	static function sanitize_handle_name($handle_name) {
		// hyphens are illegal in PHP variable names and break formula evaluation; convert to underscores
		return strtolower(preg_replace("/[^a-zA-Z0-9_]+/", "", str_replace(array(" ", "-"), "_", $handle_name)));
	}

	static function sanitize_rewrite_address($handle_name) {
		return strtolower(preg_replace("/[^a-zA-Z0-9_-]+/", "", str_replace(" ", "-", $handle_name)));
	}

	/**
	 * Keep a list of the field names that are serialized arrays in the DB
	 * Eventually this is redundant because we will convert them to JSON, or a more normalized structure
	 * @return array The list of fields names that are serialized arrays
	 */
	static function serializedDBFields() {
		return [
			'formulize' => [
				'ele_value',
				'ele_uitext',
				'ele_filtersettings',
				'ele_disabledconditions',
				'ele_exportoptions',
				'ele_dynamicdefault_conditions',
			],
			'formulize_id' => [
				'entries_are_users_conditions',
				'entries_are_users_default_groups',
				'entries_are_users_default_groups_element_links',
				'group_categories',
			],
			'formulize_notification_conditions' => [
				'not_cons_con'
			],
			'formulize_screen_form' => [
				'formelements',
				'elementdefaults',
			],
			'formulize_screen_multipage' => [
				'buttontext',
				'pages',
				'pagetitles',
				'conditions',
				'disabledpages',
				'elementdefaults',
				'formorder'
			],
			'formulize_screen_listofentries' => [
				'limitviews',
				'defaultview',
				'advanceview',
				'hiddencolumns',
				'decolumns',
				'customactions',
				'fundamental_filters'
			],
			'formulize_screen_map' => [
				'columns',
				'fundamental_filters'
			],
			'formulize_screen_calendar' => [
				'datasets'
			],
			'formulize_group_filters' => [
				'filter'
			],
			'formulize_activity_lists' => [
				'conditions',
				'columns',
				'named_columns'
			],
			'formulize_advanced_calculations' => [
				'steps',
  			'steptitles',
  			'fltr_grps',
  			'fltr_grptitles'
			],
			'formulize_digest_data' => [
				'extra_tags'
			]
		];
	}

}
#[AllowDynamicProperties]
class formulizeHandler {

	function __construct() {
	}

	public static function getElementTypeReadableNames() {
		return array(
			'textboxes' => array(
				'singular' => 'text box element',
				'plural' => 'text boxes elements'
			),
			'lists' => array(
				'singular' => 'list element',
				'plural' => 'list elements'
			),
			'selectors' => array(
				'singular' => 'selector element',
				'plural' => 'selector elements'
			),
			'userlists' => array(
				'singular' => 'user list element',
				'plural' => 'user list elements'
			),
			'linked' => array(
				'singular' => 'linked list element',
				'plural' => 'linked list elements'
			),
			'subforms' => array(
				'singular' => 'subform interface',
				'plural' => 'subform interfaces'
			),
			'derived' => array(
				'singular' => 'derived value element',
				'plural' => 'derived value elements'
			),
			'table' => array(
				'singular' => 'table of elements',
				'plural' => 'tables of elements'
			),
			'layout' => array(
				'singular' => 'static content element',
				'plural' => 'static content elements'
			),
			'maps' => array(
				'singular' => 'map shape element',
				'plural' => 'map shape elements'
			),
			'mapareas' => array(
				'singular' => 'map shape area element',
				'plural' => 'map shape area elements'
			),

		);
	}

	public static function getStandardElementTypes() {
		return array(
			'text',
			'textarea',
			'phone',
			'email',
			'number',
			'select',
			'selectLinked',
			'selectUsers',
			'provinceList',
			'radio',
			'yn',
			'provinceRadio',
			'checkbox',
			'checkboxLinked',
			'autocomplete',
			'autocompleteLinked',
			'autocompleteUsers',
			'listbox',
			'listboxLinked',
			'listboxUsers',
			'date',
			'colorpick',
			'time',
			'duration',
			'slider',
			'fileUpload',
			'googleAddress',
			'googleFilePicker',
			'derived',
			'subformFullForm',
			'subformEditableRow',
			'subformListings',
			'grid',
			'captionedContent',
			'fullWidthContent'
		);
	}

	/**
	 * Static function to provide the common properties and examples used by all list elements for with the mcp server
	 * Follows the convention of properties used publically (MCP, Public API, etc).
	 * @param bool|int $update True if this is being called as part of building the properties for Updating, as opposed to properties for Creating. Default is false (Creating).
	 * @return array an array of with the important notes first, common properties first, and the common examples second
	 */
	public static function mcpElementPropertiesBaseDescriptionAndExamplesForLists($update = false) {

		$description = "
**Overview:** List elements let the user select from a set of options. There are several types of list elements: radio buttons, checkboxes, dropdown lists, etc.";

		$description .= $update ? "
**Important notes:**
- When altering options in a list, consider whether any data that users have entered into the form already, should be altered as well to match the new options. See the updateExistingEntriesToMatchTheseOptions property below. This is only relevant when options are being changed. If options are being re-organized, or new ones added, or old ones deleted, you do not need to update existing entries to match." : "";

		$description .= "
**Properties common to all List elements:**
- options (array, list of options for the element)
- selectedByDefault (optional, an array containing a value or values from the options array that should be selected by default when the element appears on screen to users. If this is not specified, no options will be selected by default. The values in this array should match what's in the options array, even if the databaseValues property is being used.)
- databaseValues (optional, an array of values to store in the database, if different from the values shown to users. This is not normally used, but if the application would require a coded value to be stored in the database, for compatibility with other code or other systems, this is useful. Must be the same length as the options array, and each value in this array corresponds by position to the value in the options array. If not provided, the values in the options array will be used as the values stored in the database.)";
		$description .= $update ?
"
- updateExistingEntriesToMatchTheseOptions (optional, a 1/0 indicating if existing entries should be updated to match the new options. Default is 0. Set this to 1 when an element has existing options that are being changed, and then every record in the database where the old first option was selected, will change to having the new first option selected, and every record where the old second option was selected will change to the new second option, etc. This works when changing storage formats from numbers to text, and when just changing wording of options. Any kind of change is supported. This is useful when correcting typos and changing wording, such as switching an option from 'Backwards' to 'Back', or when making refinements, such as an element with options 'S', 'M', 'L' that is changing to 'Small', 'Medium', 'Large'. Sometimes changes to options are just reordering the existing options, or adding new options, or removing removing options, and in those cases this setting should be left unspecified or set to 0.)"
: "";
		$description .= "
**Basic examples:**
- A list of toppings for pizza: { options: [ 'pepperoni', 'mushrooms', 'onions', 'extra cheese', 'green peppers', 'bacon' ] }
- A list of toppings for pizza, with 'pepperoni' and 'mushrooms' selected by default: { options: [ 'pepperoni', 'mushrooms', 'onions', 'extra cheese', 'green peppers', 'bacon' ], selectedByDefault: [ 'pepperoni', 'mushrooms' ] }
- A list of movies: { options: [ '2001: A Space Odyssey', 'WarGames', 'WALL-E', 'The Matrix', 'Inception', 'Children of Men' ] }
- A list of movies, with 'Children of Men' selected by default: { options: [ '2001: A Space Odyssey', 'WarGames', 'WALL-E', 'The Matrix', 'Inception', 'Children of Men' ], selectedByDefault: [ 'Children of Men' ] }
- A list of states where the value stored in the database is the shortform code, but the user sees the full state name: { options: [ 'California', 'Delaware', 'Hawaii', 'Maine', 'New York', 'Vermont' ], databaseValues: [ 'CA', 'DE', 'HI', 'ME', 'NY', 'VT' ] }
- A list of chocolate flavours, with both milk chocolate and dark chocolate selected by default: { options: [ 'milk chocolate', 'dark chocolate', 'white chocolate', 'orange chocolate' ], selectedByDefault: [ 'milk chocolate', 'dark chocolate' ] }
- A list of chocolate flavours, with both milk chocolate and dark chocolate selected by default, and numeric values stored in the database instead of text: { options: [ 'milk chocolate', 'dark chocolate', 'white chocolate', 'orange chocolate' ], databaseValues: [ 11, 22, 33, 44 ], selectedByDefault: [ 'milk chocolate', 'dark chocolate' ] }";
		$description .= $update ?
"
- A list which previously had the options 'No', 'Maybe', 'Yes', and is now being updated with new options, that should replace the old options in every entry people have made in the form already: { options: [ 'Never', 'Sometimes', 'Always' ], updateExistingEntriesToMatchTheseOptions: 1 }"
: "";

		return $description;
	}

	/**
	 * Static function to provide the overview of selector elements for the mcp server
	 * Selector elements share no properties, so this only says what kinds of elements are in the category, so that an
	 * AI assistant looking for something like a place to attach a file knows to look here.
	 * @param bool|int $update True if this is being called as part of building the properties for Updating, as opposed to properties for Creating. Default is false (Creating).
	 * @return string The overview
	 */
	public static function mcpElementPropertiesBaseDescriptionAndExamplesForSelectors($update = false) {
		return "
**Overview:** Selector elements are specialized inputs for particular kinds of values: dates, times, numbers picked with a range slider, and files uploaded by users. Each type has its own properties, listed below.

";
	}

	/**
	 * Static function to provide the common properties and examples used by all 'linked' elements for with the mcp server
	 * Follows the convention of properties used publically (MCP, Public API, etc).
	 * @param bool|int $update True if this is being called as part of building the properties for Updating, as opposed to properties for Creating. Default is false (Creating).
	 * @return array an array of with the important notes first, common properties first, and the common examples second
	 */
	public static function mcpElementPropertiesBaseDescriptionAndExamplesForLinked($update = false) {

		$description = "
**Overview:** Linked elements let the user select from a set of options, that are based on values entered into another form. Most of the standard types of list elements can be implemented as a Linked element.
**Important notes:**
- Linked elements are very powerful tools. They generally work best when pointing to a source element that is the principal identifying element of the entries in the source form. For example, if there is a form called Provinces, and another form called Cities, the Cities form might naturally have a Linked element that points to a Text Box called 'Name' in the Provinces form. This way, when entering a new City, the user can select the Province it is in from a dropdown list of Province names, and the two entries will be connected together.
- When Linked elements allow a single choice by the user (for example, Radio Buttons, Dropdown Lists, etc), they represent one-to-many relationships between forms. The Linked element is on the 'many' side of the relationship. The source element is on the 'one' side. This is the most common way to use Linked elements.
- Some Linked elements can support multiple selections by the user (for example, Checkboxes, Autocomplete Lists with allowMultipleSelections turned on). These Linked elements will represent many-to-many relationships between forms. For example, if there is a form called Participants, and a form called Activities, the Participants form can have a Linked Checkboxes element that points to a Text Box called 'Name' in the Activities form. This way, when entering a new Participant, the user can check the boxes for all the Activities that the person is participating in. This is a more complex situation, and not all Linked element types support multiple selections.
**Properties common to all Linked elements:**
- sourceElement (int or string, the element ID or element handle of an element in another form. The options displayed in this Linked element will be based on the values entered into this source element. Element ID numbers and handles are globally unique, so the form can be determined based on the element reference alone.)
- sourceEntryFilter (optional, conditions that limit which entries in the source form are offered as options. See the sourceEntryFilter property in the schema.)
**Basic examples:**
- A Linked element with options drawn from the values entered in element 7 (element IDs are globally unique and so imply a certain form): { sourceElement: 7 }
- A Linked element with options drawn from the values entered in the element with handle 'provinces_name' (element handles are globally unique as well): { sourceElement: 'provinces_name' }
- A Linked element in a Stores form, offering only the cities in the province chosen in the store's 'stores_province' element: { sourceElement: 'cities_name', sourceEntryFilter: [ { element: 'cities_province', operator: '=', value: '{stores_province}' } ] }";
		return $description;
	}

	/**
	 * Static function to provide the common properties and examples used by all 'users' elements for with the mcp server
	 * Follows the convention of properties used publically (MCP, Public API, etc).
	 * @param bool|int $update True if this is being called as part of building the properties for Updating, as opposed to properties for Creating. Default is false (Creating).
	 * @return array an array of with the important notes first, common properties first, and the common examples second
	 */
	public static function mcpElementPropertiesBaseDescriptionAndExamplesForUserlists($update = false) {

		$description = "
**Overview:** 'Users' elements provide a way for people to select from a list of users in the system. Most of the standard types of list elements can be implemented as 'Users' elements.
**Important notes:**
- 'Users' elements are useful for providing lists of users, but they are also useful for setting up customized permissions, because there are other features in Formulize which can control the access to individual form entries based on whether that entry has a user selected in a 'Users' element.
**Properties common to all 'Users' elements:**
- sourceGroups (optional, an array of group ids from which the users in the list should be drawn. Use the list_groups tool see a list of all the groups and their ids. Use the list_group_members tool to see a list of users who are members of a specific group. For form-based groups, use the template group, which draws the users from all of its entry groups. An entry group cannot be used on its own. If this is not specified, or the array is empty, then all users in the system will be shown, regardless of their group membership.)
**Basic examples:**
- A list of all users in the system (no properties): { }
- A list of users from groups 3 and 6: { sourceGroups: [3, 6] }";
		return $description;
	}

	/**
	 * Static function to provide the common properties and examples used by all 'subform' elements for with the mcp server
	 * Follows the convention of properties used publically (MCP, Public API, etc).
	 * @param bool|int $update True if this is being called as part of building the properties for Updating, as opposed to properties for Creating. Default is false (Creating).
	 * @return array an array of with the important notes first, common properties first, and the common examples second
	 */
	public static function mcpElementPropertiesBaseDescriptionAndExamplesForSubforms($update = false) {

		// the source form is chosen once, at creation, so it is not offered when updating at all
		$sourceFormDescription = $update ? "" : "
- sourceForm (int, the form ID of the form to be displayed in this Subform Interface. This cannot be changed later. If the source form is not already connected to this form, a new Linked Dropdown List will be created in the source form, and it will be linked to the Principal Identifer in this form. For example, if a Cities form is embedded in a Provinces form, and there is no existing connection between them, then a Linked Dropdown List will be added to the Cities form that links to the Province form's principal identifier. Do not delete the linked element in the source form, or the Subform Interface will stop working.)";

		$description = "
**Overview:**
- Subform Interfaces are used to provide an interface in one form, that shows the entries in another form. They are designed to work with forms that are connected in a one to many relationship, such as Each Province has many Cities, or Each Budget has many Budget Line Items, etc.
**Important notes:**
- Subform Interfaces do not store user data. They are a collection of settings that control how the entries in the 'many' form are to be displayed and managed, when viewed from the 'one' form.
- Subform Interfaces are very powerful tools for supporting complex data management scenarios. They allow users to manage entire sets of data through one screen, instead of having to manage each individual entry separately.
**Properties common to all Subform Interfaces:**$sourceFormDescription
- sortingElement (int, the element ID of an element in the source form to sort the entries by. If not specified, entries will be shown in creation order.)
- sortingDirection (string, either 'ASC' or 'DESC', indicating if the entries should be sorted in ascending or descending order. Default is 'ASC'.)
- showAddButton (int, either 1 or 0, indicating if an Add Entry button should be shown to users, if they have permission to add entries in the source form. Default is 1. Set to 0 if this Subform Interface should never include an Add Entry button.)
- showDeleteButton (int, either 1 or 0, indicating if a Delete Entry button should be shown to users, if they have permission to delete entries in the source form. Default is 1. Set to 0 if this Subform Interface should never include a Delete Entry button.)
- sourceEntryFilter (optional, conditions that limit which of the connected entries are shown. See the sourceEntryFilter property in the schema.)
- keepFilteredValuesInSync (int, either 1 or 0. Defaults to 1. Only set to 0 in unusual circumstances. See the keepFilteredValuesInSync property in the schema.)";
		return $description;
	}

	/**
	 * Builds or updates a form, including creating or renaming the data table, creating default screens, and setting up permissions, renaming resources...
	 * @param array $formObjectProperties An associative array of properties to set on the form object.  If 'fid' is included and is non-zero, it will update that form.  If 'fid' is not included or is zero, it will create a new form.
	 * @param array $groupIdsThatCanEditForm An array of group ids that should be given edit permissions on this form (only used when creating a new form)
	 * @param array|null $applicationIds An array of existing application ids to assign this form to. Set to null to skip application assignment.  Default is array(0) to assign to the default application.
	 * @param array|null $groupCategories An array of category names for template groups (used when entries_are_groups is enabled). Set to null to skip group category management. "All Users" is always included as a base category.
	 * @throws Exception if there are any problems creating or updating the form
	 * @return object returns the form object
	 */
	public static function upsertFormSchemaAndResources($formObjectProperties = array(), $groupIdsThatCanEditForm = array(), $applicationIds = array(0), $groupCategories = null) {

		$form_handler = xoops_getModuleHandler('forms', 'formulize');
		$application_handler = xoops_getmodulehandler('applications','formulize');
		$gperm_handler = xoops_gethandler('groupperm');
		global $xoopsDB, $xoopsUser;
		$fid = 0;
		// if fid is set in the properties array, use that to load the form object
		if(isset($formObjectProperties['fid'])) {
			$fid = intval($formObjectProperties['fid']);
		}
		// get the form object that we care about, or start a new one from scratch if fid is 0, null, etc.
		$originalFormNames = array();
		$formIsNew = true;
		if($fid AND $formObject = $form_handler->get($fid)) {

			$mid = getFormulizeModId();
			$gperm_handler = xoops_gethandler('groupperm');
			if(!$xoopsUser OR $gperm_handler->checkRight("edit_form", $fid, $xoopsUser->getGroups(), $mid) == false) {
				throw new Exception("Permission denied: You don't have permission to edit this form.");
			}
			$formIsNew = false;
			$originalFormNames = array(
				'singular' => $formObject->getSingular(),
				'plural' => $formObject->getPlural(),
				'form_handle' => $formObject->getVar('form_handle')
			);
		} else {
			if(!$xoopsUser OR !in_array(XOOPS_GROUP_ADMIN, $xoopsUser->getGroups())) {
				throw new Exception("Permission denied: You must be an administrator to create a new form.");
			}
			$formObject = false;
			$formObject = $form_handler->create();
			$formObjectProperties['form_title'] = $formObjectProperties['form_title'] ? $formObjectProperties['form_title'] : 'New Form';
		}

		// set all the properties that were passed in
		foreach($formObjectProperties as $property=>$value) {
  		$formObject->setVar($property, $value);
		}
		// rename any related resources for an existing form, if necessary
		$singularPluralChanged = false;
		if($formIsNew == false) {
			$singularPluralChanged = $form_handler->renameFormResources($formObject, $originalFormNames);
		}
		// write the form object to the DB, and related resource management operations all inside the insert method
		// object passed by reference, so it will update the fid var on object if it was a new form
		if(!$fid = $form_handler->insert($formObject)) {
  		throw new Exception("Could not save the form properly: ".$xoopsDB->error());
		}
		if($formIsNew) {
			// add edit permissions for the selected groups, and view_form for Webmasters
			foreach($groupIdsThatCanEditForm as $thisGroupId) {
				$gperm_handler->addRight('edit_form', $fid, intval($thisGroupId), getFormulizeModId());
			}
			$gperm_handler->addRight('view_form', $fid, XOOPS_GROUP_ADMIN, getFormulizeModId());
			// add menu links for the new form in the selected applications, for the groups that have admin rights (usually just webmasters, so basic interface works when you are buiding systems)
			if(!empty($applicationIds) AND !empty($groupIdsThatCanEditForm)) {
				$singleArray = $formObject->getVar('single');
				$hasMultiEntry = is_array($singleArray)
					? (bool)array_filter($singleArray, function($v){ return $v == 'off'; })
					: ($singleArray == 'off');
				$menuLinkText = $hasMultiEntry ? $formObject->getPlural() : $formObject->getSingular();
				$menuitems = "null::" . formulize_db_escape($menuLinkText) . "::fid=$fid::::".implode(',',$groupIdsThatCanEditForm)."::null";
				foreach($applicationIds as $appid) {
					$application_handler->insertMenuLink($appid, $menuitems);
				}
			}
		}
		// assign the form to the selected applications, remove from any others
		if(self::assignFormToApplications($formObject, $applicationIds) == false) {
			throw new Exception("Could not assign the form to applications properly.");
		}

		// Handle group categories for entries_are_groups feature
		if ($groupCategories !== null) {
			self::syncTemplateGroupsForForm($formObject, $groupCategories, $formIsNew ? null : $originalFormNames['plural']);
		}

		// Update the group membership element description if entries_are_users is active
		if ($formObject->getVar('entries_are_users')) {
			include_once XOOPS_ROOT_PATH . '/modules/formulize/class/userAccountGroupMembershipElement.php';
			formulizeUserAccountGroupMembershipElementHandler::updateGroupMembershipDescription($formObject);
		}

		return $formObject;
	}

	/**
	 * Create or update a form screen (internally a multi-page screen).
	 * This is the high-level upsert apparatus for form screens, analogous to upsertFormSchemaAndResources for forms.
	 * It handles create-vs-update, seeding sensible defaults for new screens, permission/lock checks,
	 * the screen_handle a new screen ends up with, the multi-page insert() serialization quirk (array fields
	 * must be set already-serialized), and thankstext/introtext, which are stored exactly as given, in files.
	 *
	 * It also keeps the Thank You page settings consistent, whoever saves them and in whatever order: a screen with
	 * thanks text has a Thank You page (finishisdone 0), a screen with a Thank You page has the Save and Continue
	 * button (shownextbutton 1), since that is the button that leads to it, and the link on the Thank You page
	 * always has some text.
	 *
	 * Callers (MCP tools, admin save handlers) pass INTERNAL object-var values as keys (e.g. showtabs,
	 * showprevbutton, showsavebutton, showclosebutton, shownextbutton and showpagetitles as 0/1 (0=off, 1=on),
	 * buttontext as an array, etc.). The pages/pagetitles/conditions arrays should be
	 * plain (unserialized) PHP arrays in internal format - use buildPageStorageArrays() to construct them from
	 * a friendly page definition list.
	 *
	 * @param array $properties Associative array of screen object properties to set (partial update - only provided keys are changed). Must include 'fid' when creating a new screen (ie: when $sid is 0).
	 * @param int $sid Optional. The screen id to update. If 0 (default) a new screen is created.
	 * @throws Exception on invalid input, permission failure, locked form, or database error.
	 * @return formulizeMultiPageScreen The saved screen object.
	 */
	public static function upsertMultiPageScreen($properties = array(), $sid = 0) {
		global $xoopsDB, $xoopsUser;
		$screen_handler = xoops_getmodulehandler('multiPageScreen', 'formulize');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$gperm_handler = xoops_gethandler('groupperm');
		$mid = getFormulizeModId();

		$sid = intval($sid);
		$screenIsNew = true;
		$screen = false;
		if($sid AND $screen = $screen_handler->get($sid)) {
			if($screen->getVar('type') != 'multiPage') {
				throw new Exception(sprintf(_AM_FORM_SCREEN_ERROR_NOT_FORM, $sid));
			}
			$screenIsNew = false;
			$fid = intval($screen->getVar('fid'));
		} else {
			$sid = 0;
			$fid = isset($properties['fid']) ? intval($properties['fid']) : 0;
			if(!$fid OR !$newFormObject = $form_handler->get($fid)) {
				throw new Exception(_AM_FORM_SCREEN_ERROR_NO_FORM);
			}
			$screen = $screen_handler->create();
			$screen_handler->setDefaultFormScreenVars($screen, $newFormObject);
			$screen->setVar('type', 'multiPage');
		}

		// permission and lock checks against the form the screen belongs to
		if(!$formObject = $form_handler->get($fid)) {
			throw new Exception(sprintf(_AM_SCREEN_ERROR_FORM_NOT_LOADED, $fid));
		}
		if($formObject->getVar('lockedform')) {
			throw new Exception(_AM_SCREEN_ERROR_FORM_LOCKED);
		}
		if(!$xoopsUser OR $gperm_handler->checkRight("edit_form", $fid, $xoopsUser->getGroups(), $mid) == false) {
			throw new Exception(_AM_SCREEN_ERROR_PERMISSION);
		}

		// keys that this method sets explicitly below, so they are skipped by the generic scalar loop
		$arrayFields = array('pages', 'pagetitles', 'conditions', 'disabledpages', 'elementdefaults', 'formorder');
		$handledSpecially = array_merge($arrayFields, array('fid', 'sid', 'screen_handle', 'thankstext', 'introtext', 'buttontext'));

		// apply plain scalar/text properties (partial update - only what was provided)
		foreach($properties as $key => $value) {
			if(in_array($key, $handledSpecially)) {
				continue;
			}
			$screen->setVar($key, $value);
		}
		$screen->setVar('fid', $fid);

		// array fields must be serialized before setVar, because the multi-page insert() does not call cleanVars
		// and instead does serialize($screen->getVar('field')) - getVar unserializes, so the value must round-trip.
		// Accept either a plain PHP array (from MCP / buildPageStorageArrays) or an already-serialized string
		// (as some admin save handlers pass), and normalize to a serialized string.
		foreach($arrayFields as $field) {
			if(array_key_exists($field, $properties)) {
				$value = $properties[$field];
				$screen->setVar($field, is_string($value) ? $value : serialize($value));
			}
		}

		// buttontext merges onto the current value (the defaults seeded for a new screen, or the existing labels on
		// an update) so a partial set of button labels does not wipe the others. Accepts an array or serialized string.
		if(array_key_exists('buttontext', $properties)) {
			$incoming = is_string($properties['buttontext']) ? unserialize($properties['buttontext']) : $properties['buttontext'];
			if(!is_array($incoming)) {
				$incoming = array();
			}
			$current = $screen->getVar('buttontext');
			if(!is_array($current)) {
				$current = array();
			}
			$screen->setVar('buttontext', serialize(array_merge($current, $incoming)));
		}

		// HTML/PHP text fields: insert() writes them to their files exactly as they are on the object. A provided value
		// is set as it is. One that was not provided is left alone, and its file with it.
		foreach(array('thankstext', 'introtext') as $textField) {
			if(array_key_exists($textField, $properties)) {
				$screen->setVar($textField, (string) $properties[$textField]);
			}
		}

		// the Thank You page settings, kept consistent - see the docblock
		if(!formulize_authoredTextIsEmpty($screen->getVar('thankstext', 'n'))) {
			$screen->setVar('finishisdone', 0);
		}
		if($screen->getVar('finishisdone') == 0) {
			$screen->setVar('shownextbutton', 1);
		}
		$currentButtonText = $screen->getVar('buttontext');
		$currentButtonText = is_array($currentButtonText) ? $currentButtonText : array();
		if(!isset($currentButtonText['thankyoulinktext']) OR trim((string) $currentButtonText['thankyoulinktext']) === '') {
			$currentButtonText['thankyoulinktext'] = trans(_formulize_DMULTI_CONTINUE);
			$screen->setVar('buttontext', serialize($currentButtonText));
		}

		// The handle: whatever was asked for, and otherwise settled by the screen handler from the title, or
		// from the screen's new sid once insert() has one. See formulizeScreenHandler::settleHandle().
		$screen_handler->settleHandle($screen, array_key_exists('screen_handle', $properties) ? $properties['screen_handle'] : '');

		if(!$newSid = $screen_handler->insert($screen)) {
			throw new Exception(sprintf(_AM_SCREEN_ERROR_DATABASE, $xoopsDB->error()));
		}
		$screen->assignVar('sid', $newSid);

		return $screen;
	}

	/**
	 * Translate a friendly list of page definitions into the internal parallel storage arrays used by
	 * a multi-page screen: [pages, pagetitles, conditions]. This is the "define from scratch" path used when
	 * creating a screen; each definition becomes a new page, in order. All element references (page elements
	 * and condition elements) may be supplied as an ele_id or an element handle, and are resolved to integer
	 * ele_ids - pages always store element IDs only.
	 *
	 * Each page definition is an associative array:
	 *   - title (string)
	 *   - content: 'elements' (default) | 'php' | 'screen'
	 *   - add_elements: array of ele_id or handle  (when content is 'elements' - the elements on the page)
	 *   - php_code: string                          (when content is 'php')
	 *   - screen_id: int                            (when content is 'screen')
	 *   - display_conditions: array of { element, operator, value, type: 'match-all'|'match-one-or-more' }
	 *
	 * @param array $pageDefinitions Ordered list of page definitions.
	 * @throws Exception if an element or screen reference cannot be resolved.
	 * @return array A 4-element array: array($pages, $pagetitles, $conditions, $disabledpages), each keyed 0..n-1 parallel to the pages.
	 */
	public static function buildPageStorageArrays($pageDefinitions) {
		$pages = array();
		$pagetitles = array();
		$conditions = array();
		$disabledpages = array();
		$i = 0;
		foreach($pageDefinitions as $pageDef) {
			list($pages[$i], $pagetitles[$i], $conditions[$i], $disabledpages[$i]) = self::buildSinglePageStorage($pageDef);
			$i++;
		}
		return array($pages, $pagetitles, $conditions, $disabledpages);
	}

	/**
	 * Build the internal storage for a single new page from a page definition (see buildPageStorageArrays for the
	 * definition shape). Used both when creating a screen and when appending a new page during an update.
	 * @param array $pageDef The page definition.
	 * @throws Exception if an element or screen reference cannot be resolved.
	 * @return array array($pageContent, $pageTitle, $pageConditions, $pageDisabled)
	 */
	private static function buildSinglePageStorage($pageDef) {
		$title = isset($pageDef['title']) ? $pageDef['title'] : '';
		$content = isset($pageDef['content']) ? $pageDef['content'] : 'elements';
		// the disable-all-elements flag only applies to elements pages; force it off for php/screen pages
		$disabled = (!empty($pageDef['disable_elements']) AND $content == 'elements') ? 1 : 0;
		switch($content) {
			case 'php':
				$pageContent = array('PHP', isset($pageDef['php_code']) ? $pageDef['php_code'] : '');
				break;
			case 'screen':
				$screenId = isset($pageDef['screen_id']) ? intval($pageDef['screen_id']) : 0;
				if($screenId <= 0) {
					throw new Exception("A page has content type 'screen' but no valid screen_id.");
				}
				$pageContent = array('sid:'.$screenId);
				break;
			case 'elements':
			default:
				$pageContent = array();
				if(isset($pageDef['add_elements']) AND is_array($pageDef['add_elements'])) {
					foreach($pageDef['add_elements'] as $eleRef) {
						$pageContent[] = self::resolveElementId($eleRef);
					}
				}
				break;
		}
		$conditions = self::buildConditionStorageArray(isset($pageDef['display_conditions']) ? $pageDef['display_conditions'] : array());
		return array($pageContent, $title, $conditions, $disabled);
	}

	/**
	 * Normalize a screen's parallel page arrays to sequential 0-based keys, keeping titles and conditions aligned to
	 * their page by the page's original key (titles/conditions may be stored sparsely, so a plain array_values on each
	 * independently could misalign them from the pages).
	 * @param mixed $pages Stored pages array.
	 * @param mixed $pagetitles Stored page titles array.
	 * @param mixed $conditions Stored conditions array.
	 * @param mixed $disabledpages Stored per-page disabled flags array.
	 * @return array array($pages, $pagetitles, $conditions, $disabledpages), each sequential 0..n-1 and mutually aligned.
	 */
	private static function normalizePageArrays($pages, $pagetitles, $conditions, $disabledpages = array()) {
		// Use is_array() rather than (array) cast to avoid (array) false = array(false),
		// which would inject false into every page's conditions slot and later cause TypeError
		// when code calls count() on it (PHP 8 makes count(false) a fatal TypeError).
		$pages = is_array($pages) ? $pages : array();
		$pagetitles = is_array($pagetitles) ? $pagetitles : array();
		$conditions = is_array($conditions) ? $conditions : array();
		$disabledpages = is_array($disabledpages) ? $disabledpages : array();
		$normPages = array();
		$normTitles = array();
		$normConditions = array();
		$normDisabled = array();
		$i = 0;
		foreach($pages as $key => $pageContent) {
			$normPages[$i] = $pageContent;
			$normTitles[$i] = isset($pagetitles[$key]) ? $pagetitles[$key] : '';
			$normConditions[$i] = (isset($conditions[$key]) AND is_array($conditions[$key])) ? $conditions[$key] : array();
			$normDisabled[$i] = !empty($disabledpages[$key]) ? 1 : 0;
			$i++;
		}
		return array($normPages, $normTitles, $normConditions, $normDisabled);
	}

	/**
	 * Apply a set of targeted page changes to a screen's existing page arrays, for the update path. Each change either
	 * targets an existing page (by 1-based 'page_number') or, when 'page_number' is omitted, appends a new page.
	 * Only the pages referenced by a change are affected; all other pages are left as-is.
	 *
	 * A change targeting an existing page may include:
	 *   - delete: true                 => remove the page entirely (arrays are re-indexed afterwards)
	 *   - title: string                => set the page title
	 *   - add_elements: array          => append these elements (handle or id) if not already present
	 *   - remove_elements: array       => remove these elements
	 *   - display_conditions: array    => REPLACE the page's conditions (an empty array clears them); omit to leave unchanged
	 *   - disable_elements: bool       => set/clear the "disable all elements on this page" flag; omit to leave unchanged
	 * A change with no page_number is a new page and uses the same shape as buildPageStorageArrays definitions.
	 *
	 * @param array $pages Existing pages array.
	 * @param array $pagetitles Existing page titles array.
	 * @param array $conditions Existing conditions array.
	 * @param array $disabledpages Existing per-page disabled flags array.
	 * @param array $pageChanges The list of change/definition entries.
	 * @throws Exception on an invalid page_number, or an element/page-type mismatch.
	 * @return array array($pages, $pagetitles, $conditions, $disabledpages), re-indexed 0..n-1.
	 */
	public static function applyPageChanges($pages, $pagetitles, $conditions, $disabledpages, $pageChanges) {
		list($pages, $pagetitles, $conditions, $disabledpages) = self::normalizePageArrays($pages, $pagetitles, $conditions, $disabledpages);
		$deleteIndices = array();
		foreach($pageChanges as $change) {
			$hasPageNumber = isset($change['page_number']) AND $change['page_number'] !== '' AND $change['page_number'] !== null;
			if(!$hasPageNumber) {
				if(!empty($change['delete'])) {
					throw new Exception("A page change specifies delete but no page_number; deleting requires a page_number.");
				}
				// append a new page
				list($newContent, $newTitle, $newConditions, $newDisabled) = self::buildSinglePageStorage($change);
				$pages[] = $newContent;
				$pagetitles[] = $newTitle;
				$conditions[] = $newConditions;
				$disabledpages[] = $newDisabled;
				continue;
			}
			$idx = intval($change['page_number']) - 1;
			if($idx < 0 OR $idx >= count($pages)) {
				throw new Exception("page_number ".$change['page_number']." does not refer to an existing page (the screen has ".count($pages)." page(s)).");
			}
			if(!empty($change['delete'])) {
				$deleteIndices[$idx] = true;
				continue;
			}
			if(array_key_exists('title', $change)) {
				$pagetitles[$idx] = $change['title'];
			}
			if(isset($change['add_elements']) OR isset($change['remove_elements'])) {
				$pageContent = (array) $pages[$idx];
				$firstItem = isset($pageContent[0]) ? $pageContent[0] : '';
				$isElementsPage = !($firstItem === 'PHP' OR substr((string) $firstItem, 0, 4) === 'sid:');
				if(!$isElementsPage) {
					throw new Exception("Cannot add or remove elements on page ".$change['page_number']." because it is a PHP or screen page, not an elements page.");
				}
				$current = array_values(array_map('intval', $pageContent));
				if(isset($change['remove_elements']) AND is_array($change['remove_elements'])) {
					$removeIds = array();
					foreach($change['remove_elements'] as $eleRef) {
						$removeIds[] = self::resolveElementId($eleRef);
					}
					$current = array_values(array_filter($current, function($e) use ($removeIds) { return !in_array($e, $removeIds); }));
				}
				if(isset($change['add_elements']) AND is_array($change['add_elements'])) {
					foreach($change['add_elements'] as $eleRef) {
						$eid = self::resolveElementId($eleRef);
						if(!in_array($eid, $current)) {
							$current[] = $eid;
						}
					}
				}
				$pages[$idx] = $current;
			}
			if(array_key_exists('display_conditions', $change)) {
				$conditions[$idx] = self::buildConditionStorageArray($change['display_conditions']);
			}
			if(array_key_exists('disable_elements', $change)) {
				// the disable-all-elements flag only applies to elements pages; force it off for php/screen pages
				$disableFirstItem = isset($pages[$idx][0]) ? $pages[$idx][0] : '';
				$disablePageIsElements = !($disableFirstItem === 'PHP' OR substr((string) $disableFirstItem, 0, 4) === 'sid:');
				$disabledpages[$idx] = (!empty($change['disable_elements']) AND $disablePageIsElements) ? 1 : 0;
			}
		}
		if(!empty($deleteIndices)) {
			foreach(array_keys($deleteIndices) as $di) {
				unset($pages[$di], $pagetitles[$di], $conditions[$di], $disabledpages[$di]);
			}
			$pages = array_values($pages);
			$pagetitles = array_values($pagetitles);
			$conditions = array_values($conditions);
			$disabledpages = array_values($disabledpages);
		}
		return array($pages, $pagetitles, $conditions, $disabledpages);
	}

	/**
	 * Reorder a screen's page arrays according to a mapping of current page number => new page number (both 1-based).
	 * The mapping must be a complete permutation of the current pages (every current page 1..N mapped to a distinct
	 * new position 1..N).
	 * @param array $pages Existing pages array.
	 * @param array $pagetitles Existing page titles array.
	 * @param array $conditions Existing conditions array.
	 * @param array $disabledpages Existing per-page disabled flags array.
	 * @param array $orderMap Associative array of currentPageNumber => newPageNumber (1-based).
	 * @throws Exception if the mapping is not a valid complete permutation of the pages.
	 * @return array array($pages, $pagetitles, $conditions, $disabledpages) in the new order.
	 */
	public static function reorderPageArrays($pages, $pagetitles, $conditions, $disabledpages, $orderMap) {
		list($pages, $pagetitles, $conditions, $disabledpages) = self::normalizePageArrays($pages, $pagetitles, $conditions, $disabledpages);
		$count = count($pages);
		if(!is_array($orderMap) OR count($orderMap) != $count) {
			throw new Exception("The page order must map every one of the screen's $count page(s) to a new position.");
		}
		$newPages = array();
		$newTitles = array();
		$newConditions = array();
		$newDisabled = array();
		$usedTargets = array();
		foreach($orderMap as $currentNumber => $newNumber) {
			$from = intval($currentNumber) - 1;
			$to = intval($newNumber) - 1;
			if($from < 0 OR $from >= $count OR $to < 0 OR $to >= $count) {
				throw new Exception("The page order refers to a page number outside the range 1 to $count.");
			}
			if(isset($usedTargets[$to])) {
				throw new Exception("The page order assigns more than one page to position ".$newNumber.".");
			}
			$usedTargets[$to] = true;
			$newPages[$to] = $pages[$from];
			$newTitles[$to] = $pagetitles[$from];
			$newConditions[$to] = $conditions[$from];
			$newDisabled[$to] = $disabledpages[$from];
		}
		ksort($newPages);
		ksort($newTitles);
		ksort($newConditions);
		ksort($newDisabled);
		return array(array_values($newPages), array_values($newTitles), array_values($newConditions), array_values($newDisabled));
	}

	/**
	 * Build the internal condition storage array (0=>elements, 1=>ops, 2=>terms, 3=>types) from a friendly list
	 * of rules. This is the one translation for every condition-shaped setting Formulize has - form screen page
	 * display conditions, list screen fundamental filters, and anything else that adopts the same schema - so
	 * that they cannot come to store the same idea differently. It is the write-side counterpart of
	 * tidyUpOldConditionsArrayFormat() in mcp/resources.php, which reads the format back.
	 *
	 * Element references are resolved to ele_ids (metadata field names are passed through). Condition elements
	 * are not restricted to one form - they may reference elements in connected forms, since conditions are
	 * evaluated within the screen's relationship. The friendly 'type' value 'match-one-or-more' maps to the
	 * internal 'oom' (OR); anything else maps to 'all' (AND).
	 * @param array $rules List of { element, operator, value, type } rules.
	 * @return array The 4 parallel arrays, or an empty array when there are no rules.
	 */
	public static function buildConditionStorageArray($rules) {
		if(!is_array($rules) OR count($rules) == 0) {
			return array();
		}
		$elements = array();
		$ops = array();
		$terms = array();
		$types = array();
		foreach($rules as $rule) {
			$eleRef = isset($rule['element']) ? $rule['element'] : '';
			if(isMetaDataField($eleRef)) {
				$elements[] = $eleRef;
			} else {
				$elements[] = self::resolveElementId($eleRef);
			}
			$ops[] = isset($rule['operator']) ? $rule['operator'] : '=';
			$terms[] = isset($rule['value']) ? $rule['value'] : '';
			$types[] = (isset($rule['type']) AND $rule['type'] === 'match-one-or-more') ? 'oom' : 'all';
		}
		return array(0=>$elements, 1=>$ops, 2=>$terms, 3=>$types);
	}

	/**
	 * Turn the internal condition storage array (0=>elements, 1=>ops, 2=>terms, 3=>types) back into a friendly list
	 * of rules. The read-side counterpart of buildConditionStorageArray(), so that a setting read through the MCP
	 * server comes back in exactly the shape the tools accept for writing it.
	 * @param array $conditions The 4 parallel arrays.
	 * @return array List of { element, operator, value, type } rules, or an empty array when there are none.
	 */
	public static function readableConditionList($conditions) {
		$rules = array();
		if(is_array($conditions) AND !empty($conditions[0]) AND is_array($conditions[0])) {
			foreach(array_values($conditions[0]) as $i => $eleRef) {
				$rules[] = array(
					'element' => self::resolveElementHandle($eleRef),
					'operator' => $conditions[1][$i],
					'value' => $conditions[2][$i],
					'type' => ($conditions[3][$i] == 'all' ? 'match-all' : 'match-one-or-more')
				);
			}
		}
		return $rules;
	}

	/**
	 * Build the stored filter that limits which entries a linked element or a subform interface draws from its
	 * source form. The rules are checked first, because a rule that cannot work is otherwise stored without
	 * complaint and then silently skipped when the filter runs - so the likely mistakes come back as errors that
	 * say how to fix them.
	 * @param array $rules List of { element, operator, value, type } rules. An empty list removes the filter.
	 * @param int $sourceFid The form whose entries are being filtered. Condition elements must be in this form.
	 * @param int $hostFid The form the linked element or subform interface is in. {handle} values refer to elements in this form.
	 * @param array $notes Gets an explanation added for each rule that is valid, but may not do what was intended.
	 * @throws Exception if a rule cannot work
	 * @return array The 4 parallel arrays, or an empty array when there are no rules.
	 */
	public static function buildSourceEntryFilter($rules, $sourceFid, $hostFid, &$notes = array()) {
		if(!is_array($rules)) {
			throw new Exception("sourceEntryFilter must be a list of conditions, or an empty list to remove the filter.");
		}
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$sourceFormObject = $sourceFid ? $form_handler->get($sourceFid) : false;
		$hostFormObject = $hostFid ? $form_handler->get($hostFid) : false;
		if(!$sourceFormObject OR !$hostFormObject) {
			throw new Exception("sourceEntryFilter can only be set once the source of the entries is known. Set sourceElement (for linked elements) or sourceForm (for subform interfaces) in the same request, or first.");
		}
		$sourceTitle = $sourceFormObject->getVar('title');
		$hostTitle = $hostFormObject->getVar('title');
		$sourceHandles = implode(', ', $sourceFormObject->getVar('elementHandles'));
		$hostHandles = implode(', ', $hostFormObject->getVar('elementHandles'));
		foreach(array_values($rules) as $i => $rule) {
			$position = $i + 1;
			$eleRef = $rule['element'] ?? '';
			if(!isMetaDataField($eleRef)) {
				if(!$conditionElementObject = _getElementObject($eleRef)) {
					throw new Exception("sourceEntryFilter condition $position: there is no element '".FormulizeObject::sanitize_handle_name((string) $eleRef)."'. Conditions check the entries in '$sourceTitle' (form $sourceFid), so use one of its elements: $sourceHandles");
				}
				$conditionHandle = $conditionElementObject->getVar('ele_handle');
				if($conditionElementObject->getVar('fid') != $sourceFid) {
					$message = "sourceEntryFilter condition $position: '$conditionHandle' is not in '$sourceTitle' (form $sourceFid). Conditions check the entries in '$sourceTitle', so use one of its elements: $sourceHandles.";
					// the likeliest mistake: naming the element in this form that the source entries should match
					if($conditionElementObject->getVar('fid') == $hostFid) {
						$message .= " To compare against '$conditionHandle' in the entry being edited, put it in braces as the value instead: {".$conditionHandle."}";
					}
					throw new Exception($message);
				}
			}
			if(!in_array($rule['operator'] ?? '', array('=', '>', '<', '>=', '<=', '!=', 'LIKE', 'NOT LIKE', 'IN'))) {
				throw new Exception("sourceEntryFilter condition $position: the operator is not valid. Valid operators are =, >, <, >=, <=, !=, LIKE, NOT LIKE, IN");
			}
			if(!in_array($rule['type'] ?? 'match-all', array('match-all', 'match-one-or-more'))) {
				throw new Exception("sourceEntryFilter condition $position: the type is not valid. Valid types are match-all, match-one-or-more");
			}
			$value = (string) ($rule['value'] ?? '');
			if(strlen($value) < 3 OR substr($value, 0, 1) != '{' OR substr($value, -1) != '}') {
				continue;
			}
			// a { } value is a keyword, an element in the entry being edited, or a URL/POST parameter - anything else
			// is skipped by buildConditionsFilterSQL() when the filter runs
			$term = substr($value, 1, -1);
			if(in_array($term, array('USER', 'USER_ID', 'USERID', 'BLANK', 'ID', 'NOW')) OR substr($term, 0, 5) == 'TODAY') {
				continue;
			}
			if(!is_numeric($term) AND $termElementObject = _getElementObject($term)) {
				if($termElementObject->getVar('fid') != $hostFid) {
					throw new Exception("sourceEntryFilter condition $position: {".$term."} is an element in form ".$termElementObject->getVar('fid').", but a value in braces refers to the entry being edited, which is in '$hostTitle' (form $hostFid). Use one of its elements: $hostHandles");
				}
			} else {
				$notes[] = "sourceEntryFilter condition $position: {".$term."} is not an element in '$hostTitle', or a keyword such as {USER} or {TODAY}, so it will be read from a parameter called '$term' in the page's URL or posted data. When there is no such parameter, this condition is ignored. If you meant an element, use one of these: $hostHandles";
			}
		}
		return self::buildConditionStorageArray($rules);
	}

	/**
	 * Resolve a single element reference (ele_id or handle) to an integer ele_id, without restricting it to a
	 * particular form. Used for condition elements, which may live in connected forms.
	 * @param mixed $eleRef An element id or handle.
	 * @return int The element id.
	 */
	public static function resolveElementId($eleRef) {
		return self::resolveElementHandleOrId($eleRef, returnId: true);
	}

	/**
	 * Resolve an element reference to a handle for a WRITE
	 * @param mixed $eleRef An element id or handle, or a metadata field name.
	 * @return string The element handle, or the metadata field name.
	 */
	public static function resolveElementHandle($eleRef) {
		return self::resolveElementHandleOrId($eleRef, returnId: false);
	}

  /**
	 * Resolve an element reference to either a handle or an id, depending on the $returnId flag.
	 * @param mixed $eleRef An element id or handle, or a metadata field name.
	 * @param bool $returnId If true, return the element id; if false, return the element handle.
	 * @throws Exception if the element cannot be found.
	 * @return mixed The element id or handle, or the metadata field name.
	 */
	private static function resolveElementHandleOrId($eleRef, $returnId = false) {
		if(isMetaDataField($eleRef)) {
			return $eleRef;
		}
		if(!$element = _getElementObject($eleRef)) {
			throw new Exception("Element '".(is_scalar($eleRef) ? $eleRef : gettype($eleRef))."' could not be found.");
		}
		return $returnId ? intval($element->getVar('ele_id')) : $element->getVar('ele_handle');
	}

	/**
	 * The text properties of a list screen that need decoding before a re-save, derived from the object rather
	 * than listed here, so that adding a property to formulizeListOfEntriesScreen is enough and there is no
	 * second place to remember.
	 *
	 * Why they need it: formulizeListOfEntriesScreenHandler::insert() writes these columns as
	 * $screen->getVar($key) with the default 's' format, which HTML encodes on the way to the database. A value
	 * read back off a saved screen is therefore already encoded once, and re-saving it without decoding first
	 * would encode it again, and again on every subsequent save.
	 *
	 * Why the predicate is "TXTBOX declared by the subclass" rather than just "TXTBOX": the base screen's own
	 * text vars (screen_handle, title, type, theme, rewriteruleAddress) are written by formulizeScreenHandler's
	 * insert() from cleanVars, which does not HTML encode, so decoding those would corrupt them instead of
	 * protecting them. The class split is exactly the same split as which insert() writes which column, so
	 * diffing the two constructors is the meaning of the rule and not merely a convenient way to get the list.
	 *
	 * @return array The property names.
	 */
	private static function listOfEntriesScreenTextProperties() {
		static $properties = null;
		if($properties === null) {
			// getting the handler first also guarantees screen.php is loaded, for formulizeScreen below
			$listScreen = xoops_getmodulehandler('listOfEntriesScreen', 'formulize')->create();
			$baseScreen = new formulizeScreen();
			$properties = array();
			foreach($listScreen->vars as $key => $var) {
				if($var['data_type'] == XOBJ_DTYPE_TXTBOX AND !isset($baseScreen->vars[$key])) {
					$properties[] = $key;
				}
			}
		}
		return $properties;
	}

	/**
	 * Create or update a list screen (internally a "listOfEntries" screen). This is the counterpart of
	 * upsertMultiPageScreen, and works the same way: create-vs-update, sensible defaults seeded on new screens,
	 * permission and lock checks against the form, the screen_handle a new screen ends up with, and the
	 * insert() serialization quirk where array fields must be set already-serialized.
	 *
	 * Callers (MCP tools, admin save handlers) pass INTERNAL object-var values as keys (eg: usesearch as 0/1/2,
	 * advanceview as the parallel column array, etc). Array-typed properties may be passed as plain PHP arrays
	 * (they are serialized here) or as already-serialized strings, as some admin save handlers do.
	 *
	 * @param array $properties Associative array of screen object properties to set (partial update - only provided keys are changed). Must include 'fid' when creating a new screen (ie: when $sid is 0).
	 * @param int $sid Optional. The screen id to update. If 0 (default) a new screen is created.
	 * @throws Exception on invalid input, permission failure, locked form, or database error.
	 * @return formulizeListOfEntriesScreen The saved screen object.
	 */
	public static function upsertListScreen($properties = array(), $sid = 0) {
		global $xoopsDB, $xoopsUser;
		$screen_handler = xoops_getmodulehandler('listOfEntriesScreen', 'formulize');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$gperm_handler = xoops_gethandler('groupperm');
		$mid = getFormulizeModId();

		$sid = intval($sid);
		$screenIsNew = true;
		$screen = false;
		if($sid AND $screen = $screen_handler->get($sid)) {
			if($screen->getVar('type') != 'listOfEntries') {
				throw new Exception(sprintf(_AM_LIST_SCREEN_ERROR_NOT_LIST, $sid));
			}
			$screenIsNew = false;
			$fid = intval($screen->getVar('fid'));
		} else {
			$sid = 0;
			$fid = isset($properties['fid']) ? intval($properties['fid']) : 0;
			if(!$fid OR !$newFormObject = $form_handler->get($fid)) {
				throw new Exception(_AM_LIST_SCREEN_ERROR_NO_FORM);
			}
			$screen = $screen_handler->create();
			// 'none' means no specific screen is used to display an individual entry, which is the right
			// starting point for a screen made through this method - the caller can point it at one after.
			// setDefaultListScreenVars also seeds the title, theme and type, so only the type is restated
			// here, as the one thing this method is not willing to have come out any other way.
			$screen_handler->setDefaultListScreenVars($screen, 'none', $newFormObject);
			$screen->setVar('type', 'listOfEntries');
		}

		// permission and lock checks against the form the screen belongs to
		if(!$formObject = $form_handler->get($fid)) {
			throw new Exception(sprintf(_AM_SCREEN_ERROR_FORM_NOT_LOADED, $fid));
		}
		if($formObject->getVar('lockedform')) {
			throw new Exception(_AM_SCREEN_ERROR_FORM_LOCKED);
		}
		if(!$xoopsUser OR $gperm_handler->checkRight("edit_form", $fid, $xoopsUser->getGroups(), $mid) == false) {
			throw new Exception(_AM_SCREEN_ERROR_PERMISSION);
		}

		// keys that this method sets explicitly below, so they are skipped by the generic scalar loop
		$arrayFields = array('limitviews', 'defaultview', 'advanceview', 'hiddencolumns', 'decolumns', 'customactions', 'fundamental_filters');
		$textFields = self::listOfEntriesScreenTextProperties();
		$handledSpecially = array_merge($arrayFields, $textFields, array('fid', 'sid', 'screen_handle'));

		// apply plain scalar properties (partial update - only what was provided)
		foreach($properties as $key => $value) {
			if(in_array($key, $handledSpecially)) {
				continue;
			}
			$screen->setVar($key, $value);
		}
		$screen->setVar('fid', $fid);

		// array fields must be serialized before setVar, because the list screen's insert() does not use the
		// cleaned vars for them and instead does serialize($screen->getVar('field')) - getVar unserializes, so
		// the value has to round-trip. Accept either a plain PHP array or an already-serialized string.
		foreach($arrayFields as $field) {
			if(array_key_exists($field, $properties)) {
				$value = $properties[$field];
				$screen->setVar($field, is_string($value) ? $value : serialize($value));
			}
		}

		// text fields: insert() HTML encodes on the way to the database (see listOfEntriesScreenTextProperties).
		// A provided value is set raw so insert() encodes it exactly once; a value that was not provided is
		// decoded back to raw on an update, so that re-saving an untouched label does not encode it a second time.
		foreach($textFields as $textField) {
			if(array_key_exists($textField, $properties)) {
				$screen->setVar($textField, $properties[$textField]);
			} elseif(!$screenIsNew) {
				$screen->setVar($textField, undoAllHTMLChars($screen->getVar($textField, 'n')));
			}
		}

		// The handle: whatever was asked for, and otherwise settled by the screen handler from the title, or
		// from the screen's new sid once insert() has one. See formulizeScreenHandler::settleHandle().
		$screen_handler->settleHandle($screen, array_key_exists('screen_handle', $properties) ? $properties['screen_handle'] : '');

		if(!$newSid = $screen_handler->insert($screen)) {
			throw new Exception(sprintf(_AM_SCREEN_ERROR_DATABASE, $xoopsDB->error()));
		}
		$screen->assignVar('sid', $newSid);

		return $screen;
	}

	/**
	 * Create or update an activity list. The Activity Lists tab's save and the MCP tools both use this, so they can't come to save a list
	 * differently. Only the properties given are changed. See ai-context/activity-lists.md
	 *
	 * Properties are internal values: title, list_handle, icon, show_new, show_updated, show_deleted, seconds_to_create, conditions (the four
	 * parallel arrays), unseen_only, seen_before (a date, 'now', or an empty string for none, and the time it's made for a new list), scope, scope_choice, columns and named_columns
	 * (element ids), entry_limit, day_limit, viewentryscreen, viewallscreen (screen ids, 0 for the form's default), on_homepage, position,
	 * and groups (group ids, the complete list). A new list needs fid.
	 *
	 * The handle is settled the way the tab does it: until a list has a handle, it's made from the title, unless the list still has the title
	 * it was made with. After that it only changes when it's given, since template screens use it.
	 *
	 * The groups that were added or taken away are returned, not passed on to entry groups, because passing on copies everything a form-based
	 * group has, and should be done once per save: call formulizeHandler::propagateTemplateGroupPermissions() with them once everything is saved.
	 *
	 * @param array $properties The properties to set
	 * @param int $listId The list to update, or 0 to create one
	 * @throws Exception If the form can't be changed, or a value doesn't belong to the form. Nothing is saved then.
	 * @return array The list, and the groups that were added or taken away
	 */
	public static function upsertActivityList($properties = array(), $listId = 0) {
		global $xoopsUser;
		icms_loadLanguageFile('formulize', 'admin');
		$activityLists_handler = xoops_getmodulehandler('activityLists', 'formulize');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$listId = intval($listId);
		if($listId) {
			if(!$list = $activityLists_handler->get($listId)) {
				throw new Exception(sprintf(_AM_ACTIVITY_ERROR_NOT_FOUND, $listId));
			}
		} else {
			$list = $activityLists_handler->create();
			$list->setVar('fid', isset($properties['fid']) ? intval($properties['fid']) : 0);
		}
		$fid = intval($list->getVar('fid'));
		if(!$fid OR !$formObject = $form_handler->get($fid)) {
			throw new Exception(sprintf(_AM_ACTIVITY_ERROR_NO_FORM, $fid));
		}
		if($formObject->getVar('tableform')) {
			throw new Exception(_AM_ACTIVITY_ERROR_TABLE_FORM);
		}
		if($formObject->getVar('lockedform')) {
			throw new Exception(_AM_ACTIVITY_ERROR_FORM_LOCKED);
		}
		$gperm_handler = xoops_gethandler('groupperm');
		if(!$xoopsUser OR !$gperm_handler->checkRight('edit_form', $fid, $xoopsUser->getGroups(), getFormulizeModId())) {
			throw new Exception(_AM_ACTIVITY_ERROR_PERMISSION);
		}

		// everything is checked before anything is saved. The elements are all the form's elements, including any that no group is shown, as the tab offers them.
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$formElementIds = array();
		$validElementIds = array();
		foreach($element_handler->getObjects(null, $fid) as $element) {
			$formElementIds[] = intval($element->getVar('ele_id'));
			if($element->hasData) {
				$validElementIds[] = intval($element->getVar('ele_id'));
			}
		}
		foreach(array('columns', 'named_columns') as $setting) {
			if(isset($properties[$setting])) {
				$properties[$setting] = array_values(array_unique(array_map('intval', (array) $properties[$setting])));
				if($invalid = array_diff($properties[$setting], $validElementIds)) {
					throw new Exception(sprintf(_AM_ACTIVITY_ERROR_ELEMENT, reset($invalid), $formObject->getVar('title')));
				}
			}
		}
		if(isset($properties['conditions']) AND is_array($properties['conditions']) AND !empty($properties['conditions'][0])) {
			foreach((array) $properties['conditions'][0] as $elementId) {
				if(!formulizeDataHandler::isMetadataField($elementId) AND !in_array(intval($elementId), $formElementIds)) {
					throw new Exception(sprintf(_AM_ACTIVITY_ERROR_CONDITION_ELEMENT, $elementId, $formObject->getVar('title')));
				}
			}
		}
		$screen_handler = xoops_getmodulehandler('screen', 'formulize');
		$screenTypes = array('viewentryscreen' => array('multiPage', 'form'), 'viewallscreen' => array('listOfEntries', 'calendar', 'map', 'template'));
		$screenErrors = array('viewentryscreen' => _AM_ACTIVITY_ERROR_ENTRY_SCREEN, 'viewallscreen' => _AM_ACTIVITY_ERROR_VIEW_ALL_SCREEN);
		foreach($screenTypes as $setting => $types) {
			if(!empty($properties[$setting])) {
				$screen = $screen_handler->get(intval($properties[$setting]));
				if(!$screen OR intval($screen->getVar('fid')) != $fid OR !in_array($screen->getVar('type'), $types)) {
					throw new Exception(sprintf($screenErrors[$setting], intval($properties[$setting]), $formObject->getVar('title')));
				}
			}
		}
		// 'now' is the database's time, which the entries' dates are in. See formulizeActivityListsHandler::normalizeSeenBefore()
		if(array_key_exists('seen_before', $properties)) {
			$seenBefore = $properties['seen_before'] === 'now' ? $activityLists_handler->getDatabaseTime() : formulizeActivityListsHandler::normalizeSeenBefore($properties['seen_before']);
			if($seenBefore === false) {
				throw new Exception(sprintf(_AM_ACTIVITY_ERROR_SEEN_BEFORE, (string) $properties['seen_before']));
			}
			$properties['seen_before'] = $seenBefore;
		}
		// a list that already shows deletions keeps doing so while revision history is off, as the tab leaves it, so its settings can be sent back unchanged
		if(!empty($properties['show_deleted']) AND !$list->getVar('show_deleted') AND !$formObject->getVar('store_revisions')) {
			throw new Exception(_AM_ACTIVITY_ERROR_DELETED);
		}

		foreach(array('title', 'icon', 'show_new', 'show_updated', 'show_deleted', 'seconds_to_create', 'unseen_only', 'seen_before', 'scope', 'scope_choice',
			'entry_limit', 'day_limit', 'viewentryscreen', 'viewallscreen', 'on_homepage', 'position') as $setting) {
			if(array_key_exists($setting, $properties)) {
				$list->setVar($setting, $properties[$setting]);
			}
		}
		foreach(array('conditions', 'columns', 'named_columns') as $setting) {
			if(array_key_exists($setting, $properties)) {
				$list->setVar($setting, serialize(is_array($properties[$setting]) ? $properties[$setting] : array()));
			}
		}
		if(!$listId) {
			// what's already in the form counts as seen, unless a date, or none, is given. See formulizeActivityListsHandler::normalizeSeenBefore()
			if(!array_key_exists('seen_before', $properties)) {
				$list->setVar('seen_before', $activityLists_handler->getDatabaseTime());
			}
			if(!array_key_exists('title', $properties) OR trim((string) $properties['title']) === '') {
				$list->setVar('title', _AM_ACTIVITY_NEW_TITLE);
			}
			if(!array_key_exists('position', $properties)) {
				$lastPosition = 0;
				foreach($activityLists_handler->getListsForForm($fid) as $otherList) {
					$lastPosition = max($lastPosition, intval($otherList->getVar('position')));
				}
				$list->setVar('position', $lastPosition + 1);
			}
			if(!$listId = $activityLists_handler->insert($list)) {
				throw new Exception(sprintf(_AM_ACTIVITY_ERROR_SAVE, $list->getVar('title', 'n')));
			}
		}

		$handle = array_key_exists('list_handle', $properties) ? trim((string) $properties['list_handle']) : $list->getVar('list_handle', 'n');
		if($handle === '' AND ($list->getVar('list_handle', 'n') !== '' OR $list->getVar('title', 'n') !== _AM_ACTIVITY_NEW_TITLE)) {
			$handle = $list->getVar('title', 'n');
		}
		$list->setVar('list_handle', $handle === '' ? '' : $activityLists_handler->makeHandleUnique($handle, $listId));
		$changedGroups = array();
		if(!$activityLists_handler->insert($list)
			OR (array_key_exists('groups', $properties) AND ($changedGroups = $activityLists_handler->setGroups($listId, (array) $properties['groups'])) === false)) {
			throw new Exception(sprintf(_AM_ACTIVITY_ERROR_SAVE, $list->getVar('title', 'n')));
		}
		return array($activityLists_handler->get($listId), $changedGroups);
	}

	/**
	 * Create or update a map screen. The counterpart of upsertListScreen, and works the same way: a new screen
	 * starts from the defaults, the form must not be locked and the user must be able to edit it, only the
	 * properties given are changed, and the handle is settled the same way.
	 *
	 * Callers (the MCP tools, the admin save handler) pass INTERNAL object-var names and values: lat_element,
	 * columns as rows of array(element, default search value, search type), and so on. The element settings take
	 * an id or a handle, and the screen object stores ids (see formulizeScreen::elementColumnSettings()). Array
	 * properties may be plain arrays or already-serialized strings.
	 *
	 * @param array $properties Screen object properties to set (partial update). Must include 'fid' when creating a new screen (ie: when $sid is 0).
	 * @param int $sid Optional. The screen id to update. If 0 (default) a new screen is created.
	 * @throws Exception on invalid input, permission failure, locked form, or database error.
	 * @return formulizeMapScreen The saved screen object.
	 */
	public static function upsertMapScreen($properties = array(), $sid = 0) {
		global $xoopsDB, $xoopsUser;
		$screen_handler = xoops_getmodulehandler('mapScreen', 'formulize');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$gperm_handler = xoops_gethandler('groupperm');
		$mid = getFormulizeModId();

		$sid = intval($sid);
		$screenIsNew = true;
		$screen = false;
		if($sid AND $screen = $screen_handler->get($sid)) {
			if($screen->getVar('type') != 'map') {
				throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_NOT_MAP, $sid));
			}
			$screenIsNew = false;
			$fid = intval($screen->getVar('fid'));
		} else {
			$sid = 0;
			$fid = isset($properties['fid']) ? intval($properties['fid']) : 0;
			if(!$fid OR !$newFormObject = $form_handler->get($fid)) {
				throw new Exception(_AM_MAP_SCREEN_ERROR_NO_FORM);
			}
			$screen = $screen_handler->create();
			$screen_handler->setDefaultScreenVars($screen, $newFormObject);
			$screen->setVar('type', 'map');
		}

		// permission and lock checks against the form the screen belongs to
		if(!$formObject = $form_handler->get($fid)) {
			throw new Exception(sprintf(_AM_SCREEN_ERROR_FORM_NOT_LOADED, $fid));
		}
		if($formObject->getVar('lockedform')) {
			throw new Exception(_AM_SCREEN_ERROR_FORM_LOCKED);
		}
		if(!$xoopsUser OR $gperm_handler->checkRight("edit_form", $fid, $xoopsUser->getGroups(), $mid) == false) {
			throw new Exception(_AM_SCREEN_ERROR_PERMISSION);
		}

		// the elements a map is drawn from must be on the screen's own form, and the filter columns too, apart
		// from the metadata fields every entry has
		foreach(formulizeMapScreen::singleElementSettings() as $property) {
			if(!isset($properties[$property])) {
				continue;
			}
			if(in_array($properties[$property], array('', 0, '0'), true)) {
				$properties[$property] = ''; // no element
			} else {
				$properties[$property] = self::mapScreenElementOfForm($properties[$property], $fid, formulizeMapScreen::singleElementSettingLabel($property));
			}
		}
		if(array_key_exists('columns', $properties)) {
			$columns = is_string($properties['columns']) ? unserialize($properties['columns']) : $properties['columns'];
			$columns = is_array($columns) ? $columns : array();
			foreach($columns as $index => $column) {
				if(!is_array($column) OR !isset($column[0]) OR $column[0] === '') {
					throw new Exception(_AM_MAP_SCREEN_ERROR_FILTER_NO_ELEMENT);
				}
				if(!isMetaDataField($column[0])) {
					$columns[$index][0] = self::mapScreenElementOfForm($column[0], $fid);
				}
			}
			$properties['columns'] = $columns;
		}
		if(isset($properties['shape_element']) AND $properties['shape_element'] !== '') {
			$shapeElementObject = _getElementObject($properties['shape_element']);
			if(!elementTypeIsOrExtends($shapeElementObject, 'mapShape')) {
				throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_NOT_SHAPE_ELEMENT, $shapeElementObject->getVar('ele_handle')));
			}
		}
		if(isset($properties['plot_by']) AND !in_array($properties['plot_by'], array('points', 'shapes'), true)) {
			throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_PLOT_BY, (is_scalar($properties['plot_by']) ? $properties['plot_by'] : gettype($properties['plot_by']))));
		}
		if(isset($properties['editdestination']) AND !in_array($properties['editdestination'], array('drawer', 'screen'), true)) {
			throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_EDITDESTINATION, (is_scalar($properties['editdestination']) ? $properties['editdestination'] : gettype($properties['editdestination']))));
		}
		if(isset($properties['tileset']) AND !in_array($properties['tileset'], formulize_mapTilesets(), true)) {
			throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_TILESET, (is_scalar($properties['tileset']) ? $properties['tileset'] : gettype($properties['tileset'])), implode(', ', formulize_mapTilesets())));
		}
		// a custom tile address that Leaflet cannot fill in draws a blank map with no error, so it is refused when
		// it is being set or switched to. Only a custom tile set uses the address, and the admin save sends it
		// every time, so an unused address is left alone.
		if(array_key_exists('tileset', $properties) OR array_key_exists('tileset_url', $properties)) {
			$tileset = array_key_exists('tileset', $properties) ? $properties['tileset'] : (string) $screen->getVar('tileset', 'n');
			$tileUrl = array_key_exists('tileset_url', $properties) ? trim((string) $properties['tileset_url']) : (string) $screen->getVar('tileset_url', 'n');
			if($tileset === 'custom' AND $tileUrl !== '' AND !formulize_isUsableTileUrl($tileUrl)) {
				throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_TILE_URL, $tileUrl));
			}
		}

		// keys that this method sets explicitly below, so they are skipped by the generic loop
		$arrayFields = array('columns', 'fundamental_filters');
		// the text settings insert() writes with getVar()'s default format, which HTML encodes on the way to the
		// database, so a value read back off a saved screen is encoded once already. See the decoding below.
		$textFields = array('filter_button_text', 'add_button_text');
		$handledSpecially = array_merge($arrayFields, $textFields, array('fid', 'sid', 'screen_handle'));

		foreach($properties as $key => $value) {
			if(in_array($key, $handledSpecially)) {
				continue;
			}
			$screen->setVar($key, $value);
		}
		$screen->setVar('fid', $fid);

		// insert() serializes getVar() of these, which unserializes, so they are set serialized to round-trip
		foreach($arrayFields as $field) {
			if(array_key_exists($field, $properties)) {
				$value = $properties[$field];
				$screen->setVar($field, is_string($value) ? $value : serialize($value));
			}
		}

		// a provided text value is set raw so insert() encodes it exactly once; one that was not provided is
		// decoded back to raw on an update, so re-saving it does not encode it a second time
		foreach($textFields as $textField) {
			if(array_key_exists($textField, $properties)) {
				$screen->setVar($textField, (string) $properties[$textField]);
			} elseif(!$screenIsNew) {
				$screen->setVar($textField, undoAllHTMLChars($screen->getVar($textField, 'n')));
			}
		}

		$screen_handler->settleHandle($screen, array_key_exists('screen_handle', $properties) ? $properties['screen_handle'] : '');

		if(!$newSid = $screen_handler->insert($screen)) {
			throw new Exception(sprintf(_AM_SCREEN_ERROR_DATABASE, $xoopsDB->error()));
		}
		$screen->assignVar('sid', $newSid);

		return $screen;
	}

	/**
	 * Resolve an element reference for a map screen setting, and check it is an element of the screen's form.
	 * @param mixed $elementReference An element id or handle.
	 * @param int $fid The screen's form.
	 * @param string $settingLabel The label of the setting the element was given for, for the error message, or
	 *        an empty string for a search filter, which has its own messages.
	 * @throws Exception if the element does not exist or is on another form.
	 * @return int The element id.
	 * @formulizeElement $elementReference one
	 */
	private static function mapScreenElementOfForm($elementReference, $fid, $settingLabel = '') {
		if(!$elementObject = _getElementObject($elementReference)) {
			$given = is_scalar($elementReference) ? $elementReference : gettype($elementReference);
			throw new Exception($settingLabel === ''
				? sprintf(_AM_MAP_SCREEN_ERROR_FILTER_ELEMENT_NOT_FOUND, $given)
				: sprintf(_AM_MAP_SCREEN_ERROR_ELEMENT_NOT_FOUND, $given, $settingLabel));
		}
		if(intval($elementObject->getVar('id_form')) != intval($fid)) {
			$handle = $elementObject->getVar('ele_handle');
			throw new Exception($settingLabel === ''
				? sprintf(_AM_MAP_SCREEN_ERROR_FILTER_ELEMENT_OTHER_FORM, $handle)
				: sprintf(_AM_MAP_SCREEN_ERROR_ELEMENT_OTHER_FORM, $handle, $settingLabel));
		}
		return intval($elementObject->getVar('ele_id'));
	}

	/**
	 * Translate a friendly list of map search filters into the rows a map screen stores in its columns
	 * setting: array(element, default search value, search type). The search types are the ones list screen
	 * columns use, under the same names (see listScreenSearchTypes()).
	 *
	 * Each filter is an associative array:
	 *   - element (required): an element id or handle, or a metadata field name
	 *   - search_type: one of the keys of listScreenSearchTypes(). Left out, the filter gets the search type its
	 *     element is set to use (see formulize_defaultSearchTypeForColumn())
	 *   - default_search_value: a value the filter starts out with
	 *
	 * @param array $filterDefinitions Ordered list of filter definitions.
	 * @throws Exception if an element reference cannot be resolved, or a search type is not recognized.
	 * @return array The columns rows.
	 */
	public static function buildMapScreenSearchFilters($filterDefinitions) {
		$columns = array();
		if(!is_array($filterDefinitions)) {
			return $columns;
		}
		foreach($filterDefinitions as $filterDef) {
			list($handle, $defaultSearchValue, $searchType) = self::buildSearchColumn($filterDef);
			$columns[] = array($handle, $defaultSearchValue, $searchType);
		}
		return $columns;
	}

	/**
	 * Translate a friendly list of column definitions into the internal "advanceview" storage array of a list
	 * screen: an ordered list of array($handle, $searchValue, $sortDirection, $searchInterface). The advanceview
	 * is what decides which columns the list starts out showing, in what order, sorted how, and what kind of
	 * Quicksearch control sits at the top of each one.
	 *
	 * Columns are stored as element HANDLES (not ids), because that is what the list rendering, the saved views
	 * and the handle-rename maintenance code all expect. Metadata field names (creation_uid, mod_datetime, etc)
	 * are valid column references and pass through unchanged.
	 *
	 * Each column definition is an associative array:
	 *   - element (required): an ele_id, an element handle, or a metadata field name
	 *   - search_type: 'search_box_with_checklist' | 'search_box' | 'dropdown' | 'dropdown_exclude' | 'date_range' | 'time_range' | 'month_current_year' | 'month_last_12_months'.
	 *     Left out, the column gets the search type its element is set to use (see formulize_defaultSearchTypeForColumn())
	 *   - sort_direction: 'ASC' | 'DESC' | 'off' (the default - the list does not start out sorted by this column)
	 *   - default_search_value: a value to pre-fill this column's Quicksearch with, so the list starts out filtered
	 *
	 * @param array $columnDefinitions Ordered list of column definitions.
	 * @throws Exception if an element reference cannot be resolved, or a search type / sort value is not recognized.
	 * @return array The advanceview storage array.
	 */
	public static function buildListScreenColumns($columnDefinitions) {
		// 'off' is the third state and the default: this column is one the list is not sorted by. It is a
		// value rather than an omission so that the setting reads the same way whether it is being set or
		// reported, and so that turning a sort off is something a caller can say rather than imply.
		$sorts = array('ASC' => 'ASC', 'DESC' => 'DESC', 'off' => 0, '' => 0);
		$advanceview = array();
		if(!is_array($columnDefinitions)) {
			return $advanceview;
		}
		foreach($columnDefinitions as $columnDef) {
			list($handle, $defaultSearchValue, $searchType) = self::buildSearchColumn($columnDef);
			$sortKey = (is_array($columnDef) AND isset($columnDef['sort_direction'])) ? $columnDef['sort_direction'] : 'off';
			if(!is_string($sortKey) OR !array_key_exists($sortKey, $sorts)) {
				throw new Exception(sprintf(_AM_LIST_SCREEN_ERROR_SORT, (is_scalar($sortKey) ? $sortKey : gettype($sortKey))));
			}
			$advanceview[] = array(
				$handle,
				$defaultSearchValue,
				$sorts[$sortKey],
				$searchType
			);
		}
		return $advanceview;
	}

	/**
	 * Check one column of a list screen, or one search filter of a map screen, and turn it into the values both
	 * kinds of screen store for it. Both carry a Quicksearch control on an element, described the same way, so
	 * this is the one place that checks that description. Each caller arranges the values into its own kind of
	 * row, since a list's rows also hold a sort, in a different position.
	 *
	 * The column definition is an associative array, or a bare element reference:
	 *   - element (required): an ele_id, an element handle, or a metadata field name
	 *   - search_type: one of the keys of listScreenSearchTypes(). Left out, the column gets the search type its
	 *     element is set to use (see formulize_defaultSearchTypeForColumn())
	 *   - default_search_value: text the Quicksearch control starts out with
	 *
	 * @param mixed $columnDef The column definition.
	 * @throws Exception if the element cannot be found, or the search type or default value is not valid.
	 * @return array array(element handle, default search value, stored search type)
	 */
	private static function buildSearchColumn($columnDef) {
		if(!is_array($columnDef)) {
			$columnDef = array('element' => $columnDef); // tolerate a bare element reference
		}
		if(!isset($columnDef['element']) OR $columnDef['element'] === '') {
			throw new Exception(_AM_SCREEN_ERROR_COLUMN_NO_ELEMENT);
		}
		$handle = self::resolveElementHandle($columnDef['element']);
		$searchTypes = self::listScreenSearchTypes();
		if(isset($columnDef['search_type']) AND $columnDef['search_type'] !== '') {
			if(!is_string($columnDef['search_type']) OR !isset($searchTypes[$columnDef['search_type']])) {
				throw new Exception(sprintf(_AM_SCREEN_ERROR_SEARCH_TYPE, (is_scalar($columnDef['search_type']) ? $columnDef['search_type'] : gettype($columnDef['search_type'])), implode(', ', array_keys($searchTypes))));
			}
			$searchType = $searchTypes[$columnDef['search_type']];
		} else {
			$searchType = formulize_defaultSearchTypeForColumn($handle);
		}
		$defaultSearchValue = isset($columnDef['default_search_value']) ? $columnDef['default_search_value'] : '';
		// cast as it is, anything but text or a number would be saved as a word like "Array"
		if(!is_string($defaultSearchValue) AND !is_int($defaultSearchValue) AND !is_float($defaultSearchValue)) {
			throw new Exception(sprintf(_AM_SCREEN_ERROR_SEARCH_VALUE, gettype($defaultSearchValue)));
		}
		return array($handle, (string) $defaultSearchValue, $searchType);
	}

	/**
	 * The Quicksearch widget a list screen column can carry, as a map of the name used at the tool boundary to
	 * the value stored in the advanceview. Shared by the builder above and by the MCP read side, so a column
	 * cannot be reported in one vocabulary and accepted in another.
	 * @return array friendlyName => storedValue
	 */
	public static function listScreenSearchTypes() {
		return array(
			'search_box_with_checklist' => 'MultiFilter',
			'search_box' => 'Box',
			'dropdown' => 'Filter',
			'dropdown_exclude' => 'NegativeFilter',
			'date_range' => 'DateRange',
			'time_range' => 'TimeRange',
			'month_current_year' => 'MonthCurrentYear',
			'month_last_12_months' => 'MonthLast12Months'
		);
	}

	/**
	 * What the admin UI calls each search type, in the order it offers them. The stored values are the same ones
	 * listScreenSearchTypes() maps to, so the screen settings, the map settings and the element setting all offer the
	 * same choices under the same names.
	 * @return array storedValue => label
	 */
	public static function listScreenSearchTypeLabels() {
		return array(
			'MultiFilter' => _AM_FORMULIZE_SEARCH_TYPE_SEARCHBOX,
			'Box' => _AM_FORMULIZE_SEARCH_TYPE_BOX,
			'Filter' => _AM_FORMULIZE_SEARCH_TYPE_FILTER,
			'NegativeFilter' => _AM_FORMULIZE_SEARCH_TYPE_NEGATIVEFILTER,
			'DateRange' => _AM_FORMULIZE_SEARCH_TYPE_DATERANGE,
			'TimeRange' => _AM_FORMULIZE_SEARCH_TYPE_TIMERANGE,
			'MonthCurrentYear' => _AM_FORMULIZE_SEARCH_TYPE_MONTHCURRENTYEAR,
			'MonthLast12Months' => _AM_FORMULIZE_SEARCH_TYPE_MONTHLAST12MONTHS
		);
	}

	/**
	 * What each search type is, for the help beside the choice. The two dropdowns share one description, and so do the
	 * two month selections.
	 * @return array storedValue => description
	 */
	public static function listScreenSearchTypeDescriptions() {
		return array(
			'MultiFilter' => _AM_ELE_SEARCHTYPE_DESC_SEARCHBOX,
			'Box' => _AM_ELE_SEARCHTYPE_DESC_BOX,
			'Filter' => _AM_ELE_SEARCHTYPE_DESC_DROPDOWN,
			'NegativeFilter' => _AM_ELE_SEARCHTYPE_DESC_DROPDOWN,
			'DateRange' => _AM_ELE_SEARCHTYPE_DESC_DATERANGE,
			'TimeRange' => _AM_ELE_SEARCHTYPE_DESC_TIMERANGE,
			'MonthCurrentYear' => _AM_ELE_SEARCHTYPE_DESC_MONTH,
			'MonthLast12Months' => _AM_ELE_SEARCHTYPE_DESC_MONTH
		);
	}

	/**
	 * The search types that only work on a column that holds dates. They draw nothing on any other column.
	 * @return array Stored values
	 */
	public static function dateOnlySearchTypes() {
		return array('DateRange', 'MonthCurrentYear', 'MonthLast12Months');
	}

	/**
	 * The search types that only work on a column that holds times of day. They draw nothing on any other column.
	 * @return array Stored values
	 */
	public static function timeOnlySearchTypes() {
		return array('TimeRange');
	}

	/**
	 * Translate a friendly list of element references into the internal storage used by a list screen's
	 * hiddencolumns and decolumns settings: a flat list of element handles.
	 * @param array $elementReferences Element ids, handles, or metadata field names.
	 * @throws Exception if an element reference cannot be resolved.
	 * @return array The list of handles.
	 */
	public static function buildListScreenColumnHandles($elementReferences) {
		$handles = array();
		if(!is_array($elementReferences)) {
			return $handles;
		}
		foreach($elementReferences as $elementReference) {
			$handles[] = self::resolveElementHandle($elementReference);
		}
		return $handles;
	}

	/**
	 * The 'applyto' values a custom button can hold that this class is willing to write. A custom button can do
	 * several other things - run PHP for each entry, render HTML, create entries in this or another form - and
	 * all of those either write code files to disk under modules/formulize/code/ or need a form chosen alongside
	 * the action. Those are set up in the admin interface; everything here is the in-row case, which changes
	 * values in the entry the button sits on.
	 * @return array The supported applyto values.
	 */
	public static function listScreenCustomButtonSupportedApplyTo() {
		return array('inline');
	}

	/**
	 * Apply a set of targeted custom button changes to a list screen's existing customactions array, for both
	 * the create and update paths. Each change either targets an existing button (by 'button_id') or, when
	 * 'button_id' is omitted, adds a new one. Only the buttons referenced by a change are affected.
	 *
	 * A change targeting an existing button may include:
	 *   - delete: true      => remove the button entirely
	 *   - label             => the text on the button
	 *   - confirm_text      => text shown in a confirmation popup before the button acts ('' for no popup)
	 *   - message_text      => text shown at the top of the screen after the button has acted
	 *   - groups            => the group ids that see the button (REPLACES the current list)
	 *   - effects           => array of { element, value } (REPLACES the current set; the stored action is always 'replace')
	 *
	 * Buttons whose stored applyto is not one this class writes are left strictly alone, and targeting one is
	 * an error rather than a silent conversion - rewriting such a button as an in-row button would quietly
	 * change what it does and orphan any code file it owns.
	 *
	 * @param mixed $customactions The screen's existing customactions value.
	 * @param array $buttonChanges The list of change/definition entries.
	 * @throws Exception on an unknown button_id, a button this class does not write, or an unresolvable element.
	 * @return array The new customactions array.
	 */
	public static function applyListScreenCustomButtonChanges($customactions, $buttonChanges) {
		$buttons = is_array($customactions) ? $customactions : array();
		$supportedApplyTo = self::listScreenCustomButtonSupportedApplyTo();
		foreach($buttonChanges as $change) {
			if(!is_array($change)) {
				throw new Exception("Each entry in custom_buttons must be an object describing one button.");
			}
			$hasButtonId = isset($change['button_id']) AND $change['button_id'] !== '' AND $change['button_id'] !== null;
			if($hasButtonId) {
				$buttonId = $change['button_id'];
				if(!isset($buttons[$buttonId])) {
					throw new Exception("This screen has no custom button with the id '".(is_scalar($buttonId) ? $buttonId : gettype($buttonId))."'.");
				}
				$existingApplyTo = isset($buttons[$buttonId]['applyto']) ? $buttons[$buttonId]['applyto'] : '';
				if(!in_array($existingApplyTo, $supportedApplyTo)) {
					throw new Exception("Custom button '".(isset($buttons[$buttonId]['handle']) ? $buttons[$buttonId]['handle'] : $buttonId)."' does something these tools do not configure (it is set to '".$existingApplyTo."'), so it can only be changed in the admin interface. Leave it out of custom_buttons and it will be left as it is.");
				}
				if(!empty($change['delete'])) {
					unset($buttons[$buttonId]);
					continue;
				}
				$buttons[$buttonId] = self::buildListScreenCustomButton($change, $buttons[$buttonId]);
			} else {
				if(!empty($change['delete'])) {
					throw new Exception("A custom button change asks for a deletion but does not say which button, so button_id is required alongside delete.");
				}
				// new buttons take the next free key rather than a count, so a key freed by a deletion is not
				// handed to a second button while an effect file or a saved reference still names the first
				$numericIds = array_filter(array_keys($buttons), 'is_numeric');
				$buttonId = $numericIds ? (max(array_map('intval', $numericIds)) + 1) : 1;
				$buttons[$buttonId] = self::buildListScreenCustomButton($change, array());
			}
		}
		// handles name a button in custom code and in the file names of any code an admin later attaches to it,
		// so two buttons on one screen sharing a handle would make those references ambiguous
		$usedHandles = array();
		foreach($buttons as $buttonId => $button) {
			$handle = isset($button['handle']) ? $button['handle'] : '';
			if($handle === '') {
				continue;
			}
			if(isset($usedHandles[$handle])) {
				$suffix = 2;
				while(isset($usedHandles[$handle.'_'.$suffix])) {
					$suffix++;
				}
				$handle = $handle.'_'.$suffix;
				$buttons[$buttonId]['handle'] = $handle;
			}
			$usedHandles[$handle] = true;
		}
		return $buttons;
	}

	/**
	 * Build the stored form of one custom button, from a change and whatever the button already held.
	 * @param array $change The change/definition entry.
	 * @param array $existing The button's current stored data, or an empty array for a new button.
	 * @throws Exception if a new button has no label, an effect is malformed, or an element cannot be resolved.
	 * @return array The button's stored data.
	 */
	private static function buildListScreenCustomButton($change, $existing) {
		$button = $existing;
		// the in-row case is the whole of what these tools write, so both of these are set rather than accepted
		$button['appearinline'] = 1;
		$button['applyto'] = 'inline';
		foreach(array('label' => 'buttontext', 'confirm_text' => 'popuptext', 'message_text' => 'messagetext') as $argument => $property) {
			if(array_key_exists($argument, $change)) {
				$button[$property] = (string) $change[$argument];
			} elseif(!isset($button[$property])) {
				$button[$property] = '';
			}
		}
		if($button['buttontext'] === '') {
			throw new Exception("A custom button needs a label - that is the text the user sees on it.");
		}
		// the handle is how effect storage and any custom code name this button; it follows the label unless
		// the button already has one, so that renaming a button does not break references to it
		if(!isset($button['handle']) OR $button['handle'] === '') {
			$button['handle'] = FormulizeObject::sanitize_handle_name($button['buttontext']);
			if($button['handle'] === '') {
				$button['handle'] = 'custom_button'; // a label of nothing but punctuation sanitizes away to nothing
			}
		}
		if(array_key_exists('groups', $change)) {
			$groups = array();
			foreach((array) $change['groups'] as $groupId) {
				$groups[] = intval($groupId);
			}
			$button['groups'] = $groups;
		} elseif(!isset($button['groups'])) {
			$button['groups'] = array();
		}
		if(array_key_exists('effects', $change)) {
			// effects live under numeric keys alongside the button's own properties, so the old ones have to be
			// cleared out by key rather than by assigning a fresh list
			foreach(array_keys($button) as $key) {
				if(is_numeric($key)) {
					unset($button[$key]);
				}
			}
			$effectId = 1;
			foreach((array) $change['effects'] as $effect) {
				if(!is_array($effect) OR !isset($effect['element']) OR !isset($effect['value'])) {
					throw new Exception("Each effect must say which element to change, and what value to put in it.");
				}
				// The stored format also has 'append' and 'remove' actions, which are not written here.
				// Replacing covers both: an empty value clears the element, and appending is a subtlety that
				// only applies to multi-value elements and is better set up in the admin interface.
				$action = 'replace';
				// effects store the element as an ID, not a handle. Both work at render time, because
				// processCustomButton() resolves the stored value through formulizeElementsHandler::get(),
				// which takes either - but the admin interface's effect dropdown is keyed by element id
				// ($elementOptionsFid in generateTemplateElementHandleHelp.php), so a handle stored here
				// leaves that dropdown showing nothing selected and the next admin save would blank it.
				$button[$effectId] = array(
					'element' => self::resolveElementId($effect['element']),
					'action' => $action,
					'value' => $effect['value']
				);
				$effectId++;
			}
		}
		return $button;
	}

	/**
	 * Check if a given entry is in an entries_are_users form and if so does the entry meet base conditions for user creation, if any?
	 * @param int $formId The form ID to check
	 * @param int $entryId The entry ID to check
	 * @param string $cacheId Optional cache namespace passed through to checkConditionsAgainstAnEntry. Use a distinct value (e.g. 'postWrite') when calling after a write operation, to avoid reusing a cached pre-write snapshot of the entry data.
	 * @return bool true if the form is entries_are_users and has no conditions, or the entry meets the base conditions. False otherwise.
	 */
	static public function entriesAreUsersEntryMeetsBaseConditions($formId, $entryId, $cacheId = "") {
		$form_handler = xoops_getModuleHandler('forms', 'formulize');
		$meetsConditions = false;
		if($formObject = $form_handler->get($formId) AND $formObject->getVar('entries_are_users')) {
			$meetsConditions = true; // if there are no conditions, then it meets conditions by default
			$allConditions = $formObject->getVar('entries_are_users_conditions');
			// Check base conditions (key 0) — if they exist and aren't met, skip
			if(is_array($allConditions) AND isset($allConditions[0]) AND !empty($allConditions[0])) {
				$meetsConditions = checkConditionsAgainstAnEntry($allConditions[0], $formId, $entryId, null, -1, $cacheId);
			}
		}
		return $meetsConditions;
	}

	/**
	 * Resolve a default group ID to the actual group(s) the user should be added to.
	 * For regular groups, returns the group ID as-is.
	 * For template groups, uses element_links to find which entry in the entries_are_groups
	 * form is referenced by the current entry, then looks up the actual group for that
	 * entry + category combination.
	 *
	 * @param int $defaultGroupId The default group ID (may be a template group)
	 * @param int $formId The entries_are_users form ID
	 * @param int $entryId The current entry being processed
	 * @param array $elementLinks The entries_are_users_default_groups_element_links from form settings
	 * @return array The resolved group IDs, or an empty array if resolution failed
	 */
	static public function resolveDefaultGroupId($defaultGroupId, $formId, $entryId, $elementLinks) {
		global $xoopsDB;
		// Check if this is a template group
		$sql = "SELECT is_group_template, form_id FROM " . $xoopsDB->prefix('groups') . " WHERE groupid = " . intval($defaultGroupId);
		$result = $xoopsDB->query($sql);
		$groupRow = $xoopsDB->fetchArray($result);
		if(!$groupRow) {
			return array();
		}
		// Regular group — use as-is
		if(!$groupRow['is_group_template']) {
			return array($defaultGroupId);
		}
		// Template group — resolve to the actual entry group
		// Template groups store form_id (the entries_are_groups form) but not entry_id
		$eagFormId = intval($groupRow['form_id']);
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$eagFormObject = $form_handler->get($eagFormId);
		if(!$eagFormObject) {
			return array();
		}
		$groupCategories = $eagFormObject->getVar('group_categories');
		if(!is_array($groupCategories) || !isset($groupCategories[$defaultGroupId])) {
			return array();
		}
		$categoryName = $groupCategories[$defaultGroupId];

		// Get the element links for this template group — these are element IDs in the entries_are_users
		// form (or related forms) that link to the entries_are_groups form
		if(!isset($elementLinks[$defaultGroupId]) || !is_array($elementLinks[$defaultGroupId]) || empty($elementLinks[$defaultGroupId])) {
			return array(); // no element links configured, can't resolve
		}
		$linkedElementIds = $elementLinks[$defaultGroupId];

		// Use gatherDataset with frid=-1 (primary relationship) to get data across related forms,
		// so we can read linked element values even if the element is in a different form
		$resolvedGroupIds = array();
		$entryData = gatherDataset($formId, filter: $entryId, frid: -1, bypassCache: true); // does this really need to bypass cache if we're doing it after the saving? (should be after derived values too)
		if(isset($entryData[0]) AND $entryData[0]) {
			$formObject = $form_handler->get($formId);
			$allConditions = $formObject->getVar('entries_are_users_conditions');
			foreach($linkedElementIds as $linkedEleId) {
				if($linkedElement = _getElementObject($linkedEleId)) {
					$linkedHandle = $linkedElement->getVar('ele_handle');
					// Get the value from the gathered dataset (works across related forms)
					// The linked value is the entry_id in the entries_are_groups form
					if($linkedValue = getValue($entryData[0], $linkedHandle, raw: true)) {
						$linkSourceEntryIds = getEntryIds($entryData[0], $linkedElement->getVar('fid'));

						// multiple values
						if(is_array($linkedValue)){
							$linkedEntryIds = $linkedValue;

						// single value, that might explode into multiple if it has commas
						// source entry id is the same for each potential value
						} else {
							$linkedEntryIds = explode(',', trim($linkedValue, ','));
							$linkSourceEntryIds = array_fill(0, count($linkedEntryIds), $linkSourceEntryIds[0]);
						}
						foreach($linkedEntryIds as $i=>$eagEntryId) {
							if($eagEntryId = intval($eagEntryId)) {
								// if there are conditions, that are on this specific form, which is not the main form, then we need to verify that we meet them (and only them)
								if(is_array($allConditions) AND isset($allConditions[$defaultGroupId]) AND !empty($allConditions[$defaultGroupId])) {
									$conditionsOnThisForm = array();
									foreach($allConditions[$defaultGroupId][0] as $x=>$conditionElement) {
										if($conditionElementObject = _getElementObject($conditionElement)
											AND $conditionElementObject->getVar('fid') != $formId
											AND $conditionElementObject->getVar('fid') == $linkedElement->getVar('fid')) {
											$conditionsOnThisForm[0][] = $conditionElement;
											$conditionsOnThisForm[1][] = $allConditions[$defaultGroupId][1][$x];
											$conditionsOnThisForm[2][] = $allConditions[$defaultGroupId][2][$x];
											$conditionsOnThisForm[3][] = $allConditions[$defaultGroupId][3][$x];
										}
									}
									if(!empty($conditionsOnThisForm)
										AND checkConditionsAgainstAnEntry($conditionsOnThisForm, $linkedElement->getVar('fid'), $linkSourceEntryIds[$i], frid: -1) == false) {
										continue; // this entry doesn't meet the conditions, skip to the next one
									}
								}
								// Look up the actual group for this entry + category
								$sql = "SELECT groupid FROM " . $xoopsDB->prefix('groups') .
									" WHERE form_id = " . intval($eagFormId) .
									" AND entry_id = " . intval($eagEntryId) .
									" AND is_group_template = 0" .
									" AND name LIKE '%" . formulize_db_escape(" - " . $categoryName) . "'";
								$result = $xoopsDB->query($sql);
								if($row = $xoopsDB->fetchArray($result)) {
									$resolvedGroupIds[] = intval($row['groupid']);
								}
							}
						}
					}
				}
			}
		}
		return $resolvedGroupIds;
	}

	/**
	 * Get all entry-specific groups that belong to the same template family as the given template group.
	 * These are groups created for individual entries in an entries_are_groups form, sharing the same
	 * category name suffix. Returns empty array if the group is not a template group.
	 *
	 * @param int $templateGroupId The template group ID
	 * @return array Array of group IDs in the same template family
	 */
	static public function getAllGroupsForTemplateCategory($templateGroupId) {
		global $xoopsDB;
		$sql = "SELECT is_group_template, form_id FROM " . $xoopsDB->prefix('groups') . " WHERE groupid = " . intval($templateGroupId);
		$result = $xoopsDB->query($sql);
		$row = $xoopsDB->fetchArray($result);
		if(!$row || !$row['is_group_template']) {
			return array(); // not a template group, no family to find
		}
		$eagFormId = intval($row['form_id']);

		// Get the category name for this template group
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$eagFormObject = $form_handler->get($eagFormId);
		if(!$eagFormObject) {
			return array();
		}
		$groupCategories = $eagFormObject->getVar('group_categories');
		if(!is_array($groupCategories) || !isset($groupCategories[$templateGroupId])) {
			return array();
		}
		$categoryName = $groupCategories[$templateGroupId];

		// Find all entry-specific groups with the same category suffix
		$sql = "SELECT groupid FROM " . $xoopsDB->prefix('groups') .
			   " WHERE form_id = " . intval($eagFormId) .
			   " AND is_group_template = 0" .
			   " AND name LIKE '%" . formulize_db_escape(" - " . $categoryName) . "'";
		$result = $xoopsDB->query($sql);
		$groups = array();
		while($groupRow = $xoopsDB->fetchArray($result)) {
			$groups[] = intval($groupRow['groupid']);
		}
		return $groups;
	}

	/**
	 * Synchronizes template groups for a form that has entries_are_groups enabled.
	 * Creates, renames, or updates template groups based on the desired categories.
	 *
	 * The $groupCategories parameter is an associative array where:
	 * - Numeric keys are existing group IDs (the category may have been renamed)
	 * - String keys starting with "new_" are new categories that need groups created
	 *
	 * IMPORTANT: Groups are NEVER deleted by this function. When the feature is turned off
	 * or categories are removed, the groups are retained to preserve any configuration.
	 *
	 * @param object $formObject The form object
	 * @param array $groupCategories Associative array: groupid => categoryName for existing, "new_X" => categoryName for new
	 * @param string|null $oldPluralName The old plural name of the form (for renaming groups). Null for new forms.
	 */
	public static function syncTemplateGroupsForForm($formObject, $groupCategories, $oldPluralName = null) {
		$group_handler = xoops_gethandler('group');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$newPluralName = $formObject->getPlural();
		$newGroupPrefix = $newPluralName . " - ";

		// If entries_are_groups is disabled, just return without touching groups
		// This preserves the group configuration in case the feature is re-enabled
		if (!$formObject->getVar('entries_are_groups')) {
			return;
		}

		// Get existing group_categories mapping from the form object (groupid => category name)
		$existingMapping = $formObject->getVar('group_categories');
		if (!is_array($existingMapping)) {
			$existingMapping = array();
		}

		// "All Users" is always included as a base category
		$allUsersLabel = defined('_AM_SETTINGS_FORM_GROUP_CATEGORIES_ALL_USERS') ? _AM_SETTINGS_FORM_GROUP_CATEGORIES_ALL_USERS : 'All Users';

		// Build the complete list of categories to process, including "All Users"
		// For "All Users", check if it already exists in the mapping, otherwise mark as new
		$allUsersGroupId = array_search($allUsersLabel, $existingMapping);
		$categoriesToProcess = array();
		if ($allUsersGroupId !== false) {
			$categoriesToProcess[$allUsersGroupId] = $allUsersLabel;
		} else {
			$categoriesToProcess['new_allUsers'] = $allUsersLabel;
		}

		// Add the submitted categories (filtering out empty names and duplicates of "All Users")
		foreach ($groupCategories as $key => $categoryName) {
			$categoryName = trim($categoryName);
			if ($categoryName !== '' && $categoryName !== $allUsersLabel) {
				$categoriesToProcess[$key] = $categoryName;
			}
		}

		// Build the new mapping: groupid => category name
		$newMapping = array();

		// Process all categories uniformly
		$fid = $formObject->getVar('fid');
		global $xoopsDB;

		foreach ($categoriesToProcess as $key => $categoryName) {
			$expectedGroupName = $newGroupPrefix . $categoryName;
			$expectedDescription = 'Template group for ' . $newPluralName . ' - ' . $categoryName;
			$needsSave = true;

			// Existing group ID - get the group
			if (is_numeric($key)) {
				$groupObject = $group_handler->get(intval($key));
				if (!$groupObject) {
					continue; // Group was deleted externally, skip
				}
				$needsSave = ($groupObject->getVar('name') !== $expectedGroupName);

				// Check if category name changed - if so, update all entry groups too
				$oldCategoryName = isset($existingMapping[$key]) ? $existingMapping[$key] : null;
				if ($oldCategoryName !== null && $oldCategoryName !== $categoryName) {
					// Category was renamed, update all entry groups for this form with the old suffix
					// Entry group names follow format: "{PI value} - {Category name}"
					$oldNameSuffix = " - " . $oldCategoryName;
					$newNameSuffix = " - " . $categoryName;
					$sql = "SELECT groupid, name FROM " . $xoopsDB->prefix('groups') .
						   " WHERE form_id = " . intval($fid) . " AND entry_id IS NOT NULL" .
						   " AND name LIKE '%" . formulize_db_escape($oldNameSuffix) . "'";
					$result = $xoopsDB->query($sql);
					while ($row = $xoopsDB->fetchArray($result)) {
						$entryGroup = $group_handler->get($row['groupid']);
						if ($entryGroup) {
							// Extract PI value by removing the old suffix from the group name
							$piValue = substr($row['name'], 0, -strlen($oldNameSuffix));
							$entryGroup->setVar('name', $piValue . $newNameSuffix);
							$entryGroup->setVar('description', $categoryName . ' group for ' . $piValue);
							$group_handler->insert($entryGroup);
						}
					}
				}

			// New category - create a new group
			} else if (strpos($key, 'new_') === 0) {
				$groupObject = $group_handler->create();
				$groupObject->setVar('group_type', 'User');
				$groupObject->setVar('is_group_template', 1);
				$groupObject->setVar('form_id', $fid);

			// Unknown key format, skip
			} else {
				continue;
			}

			// Ensure form_id is set on the template group (may be missing on older groups)
			if ($groupObject->getVar('form_id') != $fid) {
				$groupObject->setVar('form_id', $fid);
				$needsSave = true;
			}

			// Update and save if needed
			if ($needsSave) {
				$groupObject->setVar('name', $expectedGroupName);
				$groupObject->setVar('description', $expectedDescription);
				$group_handler->insert($groupObject);
			}

			$newMapping[$groupObject->getVar('groupid')] = $categoryName;
		}

		// Save the updated mapping to the form object
		$formObject->setVar('group_categories', $newMapping);
		$form_handler->insert($formObject);

		// Sync entry groups for all existing entries to handle new categories, renames, etc.
		$formHandle = $formObject->getVar('form_handle');
		$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_" . $formHandle);
		$result = $xoopsDB->query($sql);
		while ($row = $xoopsDB->fetchArray($result)) {
			self::syncEntryGroups($fid, intval($row['entry_id']));
		}
	}

	/**
	 * Builds a mapping of templateGroupId => entryGroupId for a specific entry.
	 * Matches entry groups to template groups by category name suffix in the group name.
	 *
	 * @param int $fid The entries_are_groups form ID
	 * @param int $entryId The entry ID
	 * @param array $groupCategories Associative array: templateGroupId => categoryName
	 * @return array Map of templateGroupId => entryGroupId
	 */
	public static function buildTemplateToEntryGroupMap($fid, $entryId, $groupCategories) {
		global $xoopsDB;
		$sql = "SELECT groupid, name FROM " . $xoopsDB->prefix('groups') .
			" WHERE form_id = " . intval($fid) . " AND entry_id = " . intval($entryId) .
			" AND is_group_template = 0";
		$result = $xoopsDB->query($sql);
		$entryMap = array();
		while ($row = $xoopsDB->fetchArray($result)) {
			foreach ($groupCategories as $catTemplateGroupId => $catName) {
				if (preg_match('/ - ' . preg_quote($catName, '/') . '$/', $row['name'])) {
					$entryMap[$catTemplateGroupId] = intval($row['groupid']);
					break;
				}
			}
		}
		return $entryMap;
	}

	/**
	 * Propagate permissions, filters, and groupscope from template groups to all their entry groups.
	 * Identifies which of the given group IDs are template groups, then copies their settings
	 * to every corresponding entry group, with proper groupscope mapping per entry.
	 *
	 * @param array $groupIds Array of group IDs to check for template groups
	 */
	public static function propagateTemplateGroupPermissions($groupIds) {
		if (empty($groupIds)) {
			return;
		}

		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		include_once XOOPS_ROOT_PATH . '/modules/formulize/class/usersGroupsPerms.php';

		// Find which of the given groups are template groups
		$templateGroupIds = array();
		$sql = "SELECT groupid, form_id FROM " . $xoopsDB->prefix('groups') .
			" WHERE is_group_template = 1 AND groupid IN (" . implode(',', array_map('intval', $groupIds)) . ")";
		$result = $xoopsDB->query($sql);
		while ($row = $xoopsDB->fetchArray($result)) {
			$templateGroupIds[intval($row['groupid'])] = intval($row['form_id']);
		}

		if (empty($templateGroupIds)) {
			return;
		}

		// Get the group_categories for each entries_are_groups form involved
		$eagFormCategories = array();
		foreach ($templateGroupIds as $tgid => $eagFormId) {
			if (!isset($eagFormCategories[$eagFormId])) {
				$eagFormObject = $form_handler->get($eagFormId);
				$eagFormCategories[$eagFormId] = $eagFormObject ? $eagFormObject->getVar('group_categories') : array();
			}
		}

		// For each template group, propagate to all its entry groups
		foreach ($templateGroupIds as $tgid => $eagFormId) {
			$entryGroupIds = self::getTemplateToEntryGroupMap($tgid);
			if (empty($entryGroupIds)) {
				continue;
			}

			$categories = isset($eagFormCategories[$eagFormId]) ? $eagFormCategories[$eagFormId] : array();
			$processedEntries = array();
			foreach ($entryGroupIds as $entryGroupId) {
				// Get the entry_id for this entry group
				$egInfoSQL = "SELECT entry_id FROM " . $xoopsDB->prefix('groups') . " WHERE groupid = " . intval($entryGroupId);
				$egInfoResult = $xoopsDB->query($egInfoSQL);
				$egInfoRow = $xoopsDB->fetchArray($egInfoResult);
				if (!$egInfoRow) continue;
				$entryId = intval($egInfoRow['entry_id']);

				// Build the template->entry map for this entry (once per entry)
				if (!isset($processedEntries[$entryId])) {
					$processedEntries[$entryId] = self::buildTemplateToEntryGroupMap(intval($eagFormId), $entryId, $categories);
				}

				// Copy all settings from template group to this entry group, using the entry's mapping
				formulizePermHandler::copyGroupPermissions($tgid, $entryGroupId, null, $processedEntries[$entryId]);
			}
		}
	}

	/**
	 * Finds an existing unassociated group by trying multiple name patterns.
	 * Used by syncEntryGroups to adopt pre-existing groups instead of creating duplicates.
	 *
	 * For the "All Users" category, tries these names in order:
	 *   1. "{PI} - All Users"  2. "{PI} All Users"  3. "{PI} - Users"  4. "{PI} Users"  5. "{PI}" (legacy)
	 * For other categories, tries:
	 *   1. "{PI} - {Category}"  2. "{PI} {Category}"
	 *
	 * Only matches groups where entry_id is NULL or 0 (not already assigned to an entry).
	 *
	 * @param string $piValue The principal identifier value for the entry
	 * @param string $categoryName The category name to search for
	 * @return int|null The group ID if found, null otherwise
	 */
	private static function findUnassociatedGroupByName($piValue, $categoryName) {
		global $xoopsDB;
		$allUsersLabel = defined('_AM_SETTINGS_FORM_GROUP_CATEGORIES_ALL_USERS')
			? _AM_SETTINGS_FORM_GROUP_CATEGORIES_ALL_USERS : 'All Users';
		$isAllUsers = ($categoryName === $allUsersLabel);

		// Build list of candidate names to try, in priority order
		$candidateNames = array();
		$candidateNames[] = $piValue . " - " . $categoryName; // standard format
		$candidateNames[] = $piValue . " " . $categoryName;   // space connector
		if ($isAllUsers) {
			$candidateNames[] = $piValue . " - Users";         // alternate suffix
			$candidateNames[] = $piValue . " Users";           // alternate suffix, space connector
			$candidateNames[] = $piValue;                      // legacy: PI value only
		}

		// Try each candidate name, return the first match
		foreach ($candidateNames as $name) {
			$sql = "SELECT groupid FROM " . $xoopsDB->prefix('groups') .
				   " WHERE name = " . $xoopsDB->quoteString($name) .
				   " AND (entry_id IS NULL OR entry_id = 0)";
			$result = $xoopsDB->query($sql);
			if ($result) {
				$row = $xoopsDB->fetchArray($result);
				if ($row) {
					// Verify there's only one match (avoid ambiguity)
					$secondRow = $xoopsDB->fetchArray($result);
					if (!$secondRow) {
						return intval($row['groupid']);
					}
				}
			}
		}

		return null;
	}

	/**
	 * Creates or updates groups for a specific entry in a form with entries_are_groups enabled.
	 * Groups are named: "{PI value} - {Category Name}" (e.g., "Baskets - All Users", "Baskets - Managers")
	 *
	 * When no group is found by form_id + entry_id, attempts to find an existing unassociated group
	 * by name before creating a new one. This handles the case where the feature is first turned on
	 * and pre-existing groups should be adopted rather than duplicated.
	 *
	 * On updates, an existing entry group is located by its form_id + entry_id association and the
	 * category suffix in its name, then renamed to match the current PI value — so the previous PI
	 * value is not needed to detect or perform a rename.
	 *
	 * @param int $fid The form ID
	 * @param int $entryId The entry ID
	 * @return bool True if groups were created/updated, false if form doesn't use entries_are_groups
	 */
	public static function syncEntryGroups($fid, $entryId) {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$formObject = $form_handler->get($fid)) {
			throw new Exception("Cannot synch groups with entry for entries_are_group form. Form with ID $fid does not exist.");
		}

		// Check if this form uses entries_are_groups
		if (!$formObject || !$formObject->getVar('entries_are_groups')) {
			return false;
		}

		// Get the group categories from the form
		$groupCategories = $formObject->getVar('group_categories');
		if (!is_array($groupCategories) || empty($groupCategories)) {
			return false;
		}

		// Get the PI element for this form
		$piElementId = $formObject->getVar('pi');
		if (!$piElementId OR !$piElementObject = _getElementObject($piElementId)) {
			return false;
		}

		// Get the current PI value from the entry
		$data_handler = new formulizeDataHandler($fid);
		if(!$piValue = $data_handler->getElementValueInEntry($entryId, $piElementId)) {
			return false; // Can't create groups without a PI value
		}

		// Truncate PI to 200 chars so that the longest possible group name
		// (200 PI + " - " + 52 category) never exceeds the 255-char DB column
		if (mb_strlen($piValue) > 200) {
			$piValue = mb_substr($piValue, 0, 200);
		}

		$group_handler = xoops_gethandler('group');

		// Check if groups already exist for this entry
		global $xoopsDB;
		$sql = "SELECT groupid, name FROM " . $xoopsDB->prefix('groups') .
			   " WHERE form_id = " . intval($fid) . " AND entry_id = " . intval($entryId);
		$result = $xoopsDB->query($sql);
		$existingGroups = array();
		while ($row = $xoopsDB->fetchArray($result)) {
			$existingGroups[$row['groupid']] = $row['name'];
		}

		// For each category, create or update the group, and build a map for permission copying
		$templateToEntryGroupMap = array();
		$newGroupIds = array();
		$piBase = mb_substr($piValue, 0, 198); // base for disambiguation suffixes
		foreach ($groupCategories as $templateGroupId => $categoryName) {
			// Resolve the PI portion of the name, disambiguating if another entry already
			// has a group with the same truncated name (extremely unlikely in practice)
			$resolvedPiValue = $piValue;
			$expectedGroupName = $resolvedPiValue . " - " . $categoryName;
			$expectedDescription = $categoryName . ' group for ' . $resolvedPiValue;
			$collisionCounter = 1;
			while ($collisionCounter <= 99) {
				$collisionSql = "SELECT groupid FROM " . $xoopsDB->prefix('groups') .
								" WHERE name = " . $xoopsDB->quoteString($expectedGroupName) .
								" AND form_id = " . intval($fid) .
								" AND entry_id != " . intval($entryId);
				$collisionResult = $xoopsDB->query($collisionSql);
				if (!$xoopsDB->fetchArray($collisionResult)) {
					break; // Name is unique across entries
				}
				$suffix = ($collisionCounter <= 9) ? " " . $collisionCounter : (string)$collisionCounter;
				$resolvedPiValue = $piBase . $suffix;
				$expectedGroupName = $resolvedPiValue . " - " . $categoryName;
				$expectedDescription = $categoryName . ' group for ' . $resolvedPiValue;
				$collisionCounter++;
			}

			// Check if we already have a group for this entry+category
			$existingGroupId = null;
			foreach ($existingGroups as $gid => $gname) {
				// Match by the category suffix (after " - ")
				if (preg_match('/ - ' . preg_quote($categoryName, '/') . '$/', $gname)) {
					$existingGroupId = $gid;
					break;
				}
			}

			// Update existing group if name changed (PI value changed)
			if ($existingGroupId AND $existingGroups[$existingGroupId] !== $expectedGroupName) {
				$groupObject = $group_handler->get($existingGroupId);
				$groupObject->setVar('name', $expectedGroupName);
				$groupObject->setVar('description', $expectedDescription);
				$group_handler->insert($groupObject);
				$templateToEntryGroupMap[$templateGroupId] = $existingGroupId;

			// No group found by form_id+entry_id — try to adopt an existing group by name
			} elseif(!$existingGroupId) {
				$adoptedGroupId = self::findUnassociatedGroupByName($resolvedPiValue, $categoryName);
				if ($adoptedGroupId) {
					// Adopt the existing group: update it to be a proper entry group
					$groupObject = $group_handler->get($adoptedGroupId);
					$groupObject->setVar('name', $expectedGroupName);
					$groupObject->setVar('description', $expectedDescription);
					$groupObject->setVar('group_type', 'User');
					$groupObject->setVar('is_group_template', 0);
					$groupObject->setVar('form_id', $fid);
					$groupObject->setVar('entry_id', $entryId);
					$group_handler->insert($groupObject);
					$templateToEntryGroupMap[$templateGroupId] = $adoptedGroupId;
					$newGroupIds[] = $adoptedGroupId;
				} else {
					// No existing group found at all — create a brand new one
					$newGroup = $group_handler->create();
					$newGroup->setVar('name', $expectedGroupName);
					$newGroup->setVar('description', $expectedDescription);
					$newGroup->setVar('group_type', 'User');
					$newGroup->setVar('is_group_template', 0);
					$newGroup->setVar('form_id', $fid);
					$newGroup->setVar('entry_id', $entryId);
					$group_handler->insert($newGroup);
					$newGroupId = $newGroup->getVar('groupid');
					$templateToEntryGroupMap[$templateGroupId] = $newGroupId;
					$newGroupIds[] = $newGroupId;
				}

			} else {
				// Existing group, no name change needed
				$templateToEntryGroupMap[$templateGroupId] = $existingGroupId;
			}
		}

		// Copy all template group settings to newly created entry groups
		if (count($newGroupIds) > 0) {
			self::copyAllTemplateSettingsToEntryGroups($fid, $templateToEntryGroupMap, $newGroupIds);
		}

		return true;
	}

	/**
	 * Process EAU group memberships for all entries written in a single save operation.
	 *
	 * Covers three scenarios:
	 * 1. The EAU form itself was written to (entries seeded directly from $allWrittenEntryIds).
	 * 2. A connected form was written to and that form contains elements referenced in the EAU
	 *    form's entries_are_users_default_groups_element_links — those connected EAU entries are
	 *    found via framework traversal.
	 * 3. EAU entries where processUserAccountSubmission ran but no formulize data actually changed
	 *    (e.g. no-op updates, or system users table form submissions) — covered by the
	 *    $userIdsForUserAccountElements fallback.
	 *
	 * Called from both readelements.php (web-form path) and mcp/tools.php (MCP path).
	 *
	 * @param array $allWrittenEntryIds         All entries written this save, keyed by form ID: [formId => [entryId, ...]]
	 * @param array $userIdsForUserAccountElements  Cached user IDs from processUserAccountSubmission: [formId => [entryId => userId]]
	 */
	public static function processEauGroupMembershipsForWrittenEntries(array $allWrittenEntryIds, array $userIdsForUserAccountElements = []): void {
		if(empty($allWrittenEntryIds) && empty($userIdsForUserAccountElements)) {
			return;
		}

		$pendingGroupMembershipEntryUpdates = []; // eauFormId => [entryId, ...]

		if(!empty($allWrittenEntryIds)) {
			global $xoopsDB;
			$eauFormsResult = $xoopsDB->query("SELECT id_form FROM " . $xoopsDB->prefix('formulize_id') . " WHERE entries_are_users = 1");
			if($eauFormsResult) {
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				$element_handler = xoops_getmodulehandler('elements', 'formulize');
				include_once XOOPS_ROOT_PATH . '/modules/formulize/class/frameworks.php';
				$frameworks_handler = new formulizeFrameworksHandler($xoopsDB);

				while($eauRow = $xoopsDB->fetchArray($eauFormsResult)) {
					$eauFormId = intval($eauRow['id_form']);

					// Scenario 1: EAU form itself was written — seed pending list directly
					if(isset($allWrittenEntryIds[$eauFormId])) {
						$pendingGroupMembershipEntryUpdates[$eauFormId] = $allWrittenEntryIds[$eauFormId];
					}

					// Scenario 2: Check connected forms for element_links referencing elements in this EAU form
					$eauFormObject = $form_handler->get($eauFormId);
					if(!$eauFormObject) {
						continue;
					}
					$elementLinks = $eauFormObject->getVar('entries_are_users_default_groups_element_links');
					if(!is_array($elementLinks) || empty($elementLinks)) {
						continue;
					}

					// Find which forms contain the linked elements and were written to
					$linkedElementForms = []; // formId => true
					foreach($elementLinks as $gid => $eleIds) {
						if(!is_array($eleIds)) {
							continue;
						}
						foreach($eleIds as $eleId) {
							$linkedElement = $element_handler->get(intval($eleId));
							if($linkedElement) {
								$linkedElementForms[intval($linkedElement->getVar('id_form'))] = true;
							}
						}
					}
					foreach(array_keys($linkedElementForms) as $linkedFid) {
						if(!isset($allWrittenEntryIds[$linkedFid]) || $linkedFid == $eauFormId) {
							continue; // skip if not written to, or element is in the EAU form itself (already seeded above)
						}
						// Find the framework connecting the linked form to the EAU form
						$frameworks = $frameworks_handler->getFrameworksByForm($linkedFid, includePrimaryRelationship: true);
						$targetFrid = null;
						foreach($frameworks as $framework) {
							$frameworkLinks = $framework->getVar('links');
							foreach($frameworkLinks as $link) {
								if(($link->getVar('form1') == $linkedFid && $link->getVar('form2') == $eauFormId) ||
								   ($link->getVar('form2') == $linkedFid && $link->getVar('form1') == $eauFormId)) {
									$targetFrid = $framework->getVar('frid');
									break 2;
								}
							}
						}
						if(!$targetFrid) {
							continue;
						}
						// Traverse the framework to find connected EAU entries for each written entry
						foreach($allWrittenEntryIds[$linkedFid] as $writtenEntryId) {
							$linkedResult = checkForLinks($targetFrid, [$linkedFid], $linkedFid, [$linkedFid => [$writtenEntryId]]);
							if(isset($linkedResult['entries'][$eauFormId])) {
								foreach($linkedResult['entries'][$eauFormId] as $eauEntryId) {
									$pendingGroupMembershipEntryUpdates[$eauFormId][] = $eauEntryId;
								}
							}
							if(isset($linkedResult['sub_entries'][$eauFormId])) {
								foreach($linkedResult['sub_entries'][$eauFormId] as $eauEntryId) {
									$pendingGroupMembershipEntryUpdates[$eauFormId][] = $eauEntryId;
								}
							}
						}
					}
				}

				// Process all collected EAU entries; use cached userId where available, otherwise look it up
				foreach($pendingGroupMembershipEntryUpdates as $eauFormId => $entryIds) {
					$eauDataHandler = null;
					foreach(array_unique($entryIds) as $eauEntryId) {
						if(isset($userIdsForUserAccountElements[$eauFormId][$eauEntryId]) && $userIdsForUserAccountElements[$eauFormId][$eauEntryId]) {
							$userId = $userIdsForUserAccountElements[$eauFormId][$eauEntryId];
						} else {
							if(!$eauDataHandler) {
								$eauDataHandler = new formulizeDataHandler($eauFormId);
							}
							$userId = intval($eauDataHandler->getElementValueInEntry($eauEntryId, 'formulize_user_account_uid_'.$eauFormId));
						}
						if($userId) {
							require_once XOOPS_ROOT_PATH . '/modules/formulize/class/userAccountGroupMembershipElement.php';
							require_once XOOPS_ROOT_PATH . '/modules/formulize/class/GroupMembershipService.php';
							formulizeElementsHandler::processUserGroupMemberships($userId, $eauFormId, $eauEntryId);
						}
					}
				}
			}
		}

		// Scenario 3: Fallback for EAU submissions not covered above — processUserAccountSubmission ran
		// but the entry was never added to $allWrittenEntryIds (system users form with no formulize data
		// table, or EAU entry where only group memberships changed and no data column actually changed).
		if(!empty($userIdsForUserAccountElements)) {
			foreach($userIdsForUserAccountElements as $_gmFormId => $_gmEntryUserIds) {
				foreach($_gmEntryUserIds as $_gmEntryId => $_gmUserId) {
					if(!$_gmUserId) {
						continue;
					}
					if(isset($pendingGroupMembershipEntryUpdates[$_gmFormId]) && in_array($_gmEntryId, $pendingGroupMembershipEntryUpdates[$_gmFormId])) {
						continue; // already processed above
					}
					require_once XOOPS_ROOT_PATH . '/modules/formulize/class/userAccountGroupMembershipElement.php';
					require_once XOOPS_ROOT_PATH . '/modules/formulize/class/GroupMembershipService.php';
					formulizeElementsHandler::processUserGroupMemberships($_gmUserId, $_gmFormId, $_gmEntryId);
				}
			}
		}
	}

	/**
	 * Copy all template group settings to the corresponding entry groups for a specific entry.
	 * This includes: form permissions, per-group filters, groupscope settings (with relative
	 * mapping between template and entry groups), and element display/disabled/filter settings.
	 *
	 * @param int $fid The entries_are_groups form ID
	 * @param array $templateToEntryGroupMap Maps templateGroupId => entryGroupId for this entry
	 * @param array $newGroupIds Array of entry group IDs that were newly created (only these get settings copied)
	 */
	public static function copyAllTemplateSettingsToEntryGroups($fid, $templateToEntryGroupMap, $newGroupIds = array()) {
		if (empty($templateToEntryGroupMap)) {
			return;
		}

		include_once XOOPS_ROOT_PATH . '/modules/formulize/class/usersGroupsPerms.php';
		include_once XOOPS_ROOT_PATH . '/modules/formulize/class/elements.php';

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$element_handler = xoops_getmodulehandler('elements', 'formulize');

		// If no specific new group IDs provided, treat all as new
		if (empty($newGroupIds)) {
			$newGroupIds = array_values($templateToEntryGroupMap);
		}

		// a) Copy permissions, filters, and groupscope for each new entry group
		// The templateToEntryGroupMap serves as the groupscope mapping, translating
		// template group references to corresponding entry group references
		foreach ($templateToEntryGroupMap as $templateGroupId => $entryGroupId) {
			if (!in_array($entryGroupId, $newGroupIds)) {
				continue;
			}
			formulizePermHandler::copyGroupPermissions($templateGroupId, $entryGroupId, null, $templateToEntryGroupMap);
		}

		// The map may have been built earlier in this request, before the new entry groups existed
		self::getTemplateToEntryGroupMap(refreshCache: true);

		// b) Add the new entry groups to the groupscope settings that hold their template groups
		$templateGroupsOfNewGroups = array();
		foreach ($templateToEntryGroupMap as $templateGroupId => $entryGroupId) {
			if (in_array($entryGroupId, $newGroupIds)) {
				$templateGroupsOfNewGroups[] = $templateGroupId;
			}
		}
		formulizePermHandler::refreshEntryGroupsInScopes($templateGroupsOfNewGroups);

		// c) Add the new entry groups to the custom buttons and saved views that have their template groups. Only the new ones,
		// because entry groups can be chosen without their template group in those settings, and should stay chosen
		$newEntryGroupMap = array();
		foreach (array_intersect($templateToEntryGroupMap, $newGroupIds) as $templateGroupId => $entryGroupId) {
			$newEntryGroupMap[$templateGroupId] = array($entryGroupId);
		}
		formulizePermHandler::synchronizeGroupReferencesInScreensAndViews($newEntryGroupMap);

		// d) Synchronize element display/disabled/filter settings across all elements
		// Uses the same logic as individual element saves - ensures entry groups mirror template groups
		$allForms = $form_handler->getAllForms(true);
		foreach ($allForms as $thisForm) {
			$elementIds = $thisForm->getVar('elements');
			if (!is_array($elementIds)) {
				continue;
			}
			foreach ($elementIds as $elementId) {
				$element = $element_handler->get($elementId);
				if (!is_object($element)) {
					continue;
				}
				$templateGroupMap = self::getTemplateToEntryGroupMap();
				if (!empty($templateGroupMap) && formulizePermHandler::synchronizeGroupReferencesInElement($element, $templateGroupMap)) {
					$element_handler->insert($element);
				}
			}
		}
	}

	/**
	 * Get a map of template group IDs to their corresponding entry group IDs.
	 * Results are cached for the duration of the request.
	 *
	 * @param int|null $templateGroupId Optional. If provided, returns just the entry group IDs
	 *        for that specific template group (array of ints). If null, returns the full map
	 *        (templateGroupId => array of entry group IDs).
	 * @param bool $refreshCache True to build the map again, after entry groups have been created
	 * @return array Either the full map or a single template group's entry group IDs
	 */
	public static function getTemplateToEntryGroupMap($templateGroupId = null, $refreshCache = false) {
		static $templateGroupMap = null;

		if ($templateGroupMap === null OR $refreshCache) {
			$templateGroupMap = array();

			global $xoopsDB;
			$form_handler = xoops_getmodulehandler('forms', 'formulize');

			// Find all entries_are_groups forms
			$sql = "SELECT id_form FROM " . $xoopsDB->prefix('formulize_id') . " WHERE entries_are_groups = 1";
			$result = $xoopsDB->query($sql);
			while ($row = $xoopsDB->fetchArray($result)) {
				$eagFormId = intval($row['id_form']);
				$eagForm = $form_handler->get($eagFormId);
				if (!$eagForm) continue;
				$groupCategories = $eagForm->getVar('group_categories');
				if (!is_array($groupCategories)) continue;

				foreach ($groupCategories as $tgId => $categoryName) {
					$egSql = "SELECT groupid FROM " . $xoopsDB->prefix('groups') .
						" WHERE form_id = " . $eagFormId .
						" AND is_group_template = 0 AND entry_id > 0" .
						" AND name LIKE '%" . formulize_db_escape(" - " . $categoryName) . "'";
					$egResult = $xoopsDB->query($egSql);
					$entryGroups = array();
					while ($egRow = $xoopsDB->fetchArray($egResult)) {
						$entryGroups[] = intval($egRow['groupid']);
					}
					$templateGroupMap[intval($tgId)] = $entryGroups;
				}
			}
		}

		if ($templateGroupId !== null) {
			$templateGroupId = intval($templateGroupId);
			return isset($templateGroupMap[$templateGroupId]) ? $templateGroupMap[$templateGroupId] : array();
		}

		return $templateGroupMap;
	}

	/**
	 * The groups to offer in a list of groups in the admin UI, as options for Smarty's html_options.
	 * Entry groups are left out. Wherever a template group is chosen, its entry groups are stored
	 * with it, or given the same settings. See ai-context/entries-are-users-and-groups.md
	 *
	 * When there are template groups, the regular groups and the template groups are in two
	 * optgroups, each sorted on its own.
	 *
	 * @param string $order 'alpha' to sort by name, anything else for the order the groups were made in
	 * @return array group id => name, or optgroup label => array(group id => name) when there are template groups
	 */
	public static function getGroupOptionsForAdminLists($order = 'creation') {
		$member_handler = xoops_gethandler('member');
		$regularGroups = array();
		$templateGroups = array();
		foreach ($member_handler->getGroups() as $thisGroup) {
			if ($thisGroup->getVar('entry_id') > 0) {
				continue;
			}
			// html_options escapes the names
			if ($thisGroup->getVar('is_group_template') == 1) {
				$templateGroups[$thisGroup->getVar('groupid')] = $thisGroup->getVar('name', 'n');
			} else {
				$regularGroups[$thisGroup->getVar('groupid')] = $thisGroup->getVar('name', 'n');
			}
		}
		if ($order == 'alpha') {
			natcasesort($regularGroups);
			natcasesort($templateGroups);
		}
		if (empty($templateGroups)) {
			return $regularGroups;
		}
		return array(
			_AM_GROUPS_REGULAR => $regularGroups,
			_AM_GROUPS_FORM_BASED => $templateGroups
		);
	}

	/**
	 * Get structured metadata about all template groups and how they relate to a given form.
	 * Scans the form and all forms connected via frameworks for linked elements that
	 * point to entries-are-groups forms, then maps those links to the template group categories.
	 *
	 * Authored by Claude Code and Julian Egelstaff - Feb 2026
	 *
	 * @param int $fid The form ID to analyze relationships from
	 * @return array Keyed by group ID, each entry contains:
	 *   'categoryName'   => string - The category name (e.g., "All Users", "Managers")
	 *   'formSingular'   => string - Singular name of the entries-are-groups form
	 *   'formPlural'     => string - Plural name of the entries-are-groups form
	 *   'eagFormId'      => int    - The form ID of the entries-are-groups form
	 *   'linkedElements' => array  - Each entry: ['caption' => string, 'formName' => string]
	 *                                formName is empty string if element is in the current form ($fid)
	 */
	public static function getTemplateGroupMetadataForForm($fid) {
		include_once XOOPS_ROOT_PATH . '/modules/formulize/class/elements.php';
		include_once XOOPS_ROOT_PATH . '/modules/formulize/class/frameworks.php';

		$fid = intval($fid);
		if (!$fid) {
			return array();
		}

		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$element_handler = xoops_getmodulehandler('elements', 'formulize');

		$formObject = $form_handler->get($fid);
		if (!$formObject) {
			return array();
		}

		// 1. Collect all form IDs to scan: current form + related forms
		$formsToScan = array($fid => $formObject->getPlural());
		$frameworks_handler = xoops_getmodulehandler('frameworks', 'formulize');
		$primaryRelationship = new formulizeFramework(-1);
		$allLinks = $frameworks_handler->getLinksGroupedByForm($primaryRelationship, $fid);
		foreach ($allLinks as $linkedFid => $fidLinks) {
			foreach ($fidLinks as $link) {
				$form1 = intval($link['form1']);
				$form2 = intval($link['form2']);
				if (!isset($formsToScan[$form1]) AND $linkFormObject = $form_handler->get($form1)) {
					$formsToScan[$form1] = $linkFormObject->getPlural();
				}
				if (!isset($formsToScan[$form2]) AND $linkFormObject = $form_handler->get($form2)) {
					$formsToScan[$form2] = $linkFormObject->getPlural();
				}
			}
		}

		// 2. For each form, find elements that link to other forms
		// Build map: target_form_id => [{ele_id, caption, formName}]
		$linkedFormElements = array();
		foreach ($formsToScan as $scanFid => $scanFormName) {
			$scanElements = $element_handler->getObjects(null, $scanFid);
			if (is_array($scanElements)) {
				foreach ($scanElements as $el) {
					$sourceInfo = getSourceFormAndElementForLinkedElement($el);
					if ($sourceInfo) {
						$targetFid = $sourceInfo[0];
						$caption = strip_tags($el->getVar('ele_caption'));
						$entry = array(
							'ele_id' => intval($el->getVar('ele_id')),
							'caption' => $caption
						);
						// Include formName only if the element is NOT in the current form
						$entry['formName'] = ($scanFid == $fid) ? '' : $scanFormName;
						$linkedFormElements[$targetFid][] = $entry;
					}
				}
			}
		}

		// 3. Find all forms with entries_are_groups enabled and build metadata from their group_categories
		// Template groups have form_id set but not entry_id; the category name link is via the form's group_categories mapping
		$metadata = array();
		$eagSql = "SELECT id_form FROM " . $xoopsDB->prefix('formulize_id') . " WHERE entries_are_groups = 1";
		$eagResult = $xoopsDB->query($eagSql);
		while ($eagRow = $xoopsDB->fetchArray($eagResult)) {
			$eagFormId = intval($eagRow['id_form']);
			$eagFormObject = $form_handler->get($eagFormId);
			if (!$eagFormObject) { continue; }

			$tgCategories = $eagFormObject->getVar('group_categories');
			if (!is_array($tgCategories) || empty($tgCategories)) { continue; }

			$formSingular = $eagFormObject->getSingular();
			$formPlural = $eagFormObject->getPlural();
			$formTitle = $eagFormObject->getVar('form_title');

			foreach ($tgCategories as $tgGroupId => $categoryName) {
				if (!$categoryName) { continue; }

				$metadata[intval($tgGroupId)] = array(
					'categoryName' => $categoryName,
					'formSingular' => $formSingular,
					'formPlural' => $formPlural,
					'formTitle' => $formTitle,
					'eagFormId' => $eagFormId,
					'linkedElements' => isset($linkedFormElements[$eagFormId]) ? $linkedFormElements[$eagFormId] : array()
				);
			}
		}

		return $metadata;
	}

	/**
	 * Assigns a form to one or more applications, optionally creating a new application, and optionally creating menu links for the form in the applications
	 * @param object $formObject The form object to assign to applications
	 * @param array $applicationIds An array of existing application ids to assign this form to
	 * @param array $newApplicationProperties An associative array of properties for a new application to create and assign this form to.  If empty, no new application will be created.
	 * @param bool $createMenuLinksForApplications If true, menu links will be created for this form in the selected applications (and/or the new application if one is being created)
	 * @param array $groupIdsThatCanEditForm An array of group ids that should be given edit permissions on this form, and will be able to see the menu link for this form in the applications.  Only used if $createMenuLinksForApplications is true.
	 * @throws Exception if there are any problems assigning the form to applications
	 * @return boolean True if successful
	 */
	public static function assignFormToApplications($formObject, $applicationIds = array()) {

		if(!is_a($formObject, 'formulizeForm') OR !$formObject->getVar('fid')) {
			throw new Exception("Cannot assign a non-form to applications.");
		}
		if(!empty($applicationIds)) {
			global $xoopsDB;
			$application_handler = xoops_getmodulehandler('applications','formulize');
			$fid = $formObject->getVar('fid');
			// get all the applcations that we're supposed to assign this form object to
			$selectedAppObjects = $application_handler->get($applicationIds);
			// get the applications this form is currently assigned to
			$assignedAppsForThisForm = $application_handler->getApplicationsByForm($fid);

			$addedToApps = array();
			// assign this form as required to the selected applications
			foreach($selectedAppObjects as $thisAppObject) {
				$thisAppForms = $thisAppObject->getVar('forms');
				if(!in_array($fid, $thisAppForms)) {
					$addedToApps[] = $thisAppObject->getVar('appid');
					$thisAppForms[] = $fid;
					$thisAppObject->setVar('forms', serialize($thisAppForms));
					if(!$application_handler->insert($thisAppObject)) {
						throw new Exception("Could not add the form to one of the applications properly: ".$xoopsDB->error());
					}
				}
			}

			// now remove the form from any applications it used to be assigned to, which were not selected
			$removedFromApps = array();
			foreach($assignedAppsForThisForm as $assignedApp) {
				if(!in_array($assignedApp->getVar('appid'), $applicationIds)){
					// the form is no longer assigned to this app, so remove it from the apps form list
					$assignedAppForms = $assignedApp->getVar('forms');
					$key = array_search($fid, $assignedAppForms);
					unset($assignedAppForms[$key]);
					sort($assignedAppForms); // resets all the keys so there's no gaps
					$assignedApp->setVar('forms',serialize($assignedAppForms));
					if(!$application_handler->insert($assignedApp)) {
						throw new Exception("Could not update one of the applications this form used to be assigned to, so that it's not assigned anymore.");
					}
					$removedFromApps[] = $assignedApp->getVar('appid');
				}
			}

			// Relocate menu links so they follow the form. "No application" (appid 0) is treated as a
			// first-class container - the "Forms with no app" category has its own menu links - so links
			// move into appid 0 when a form leaves all real applications, and out of appid 0 when a form
			// that had no application is added to one.
			$hadRealAppBefore = !empty($assignedAppsForThisForm);
			$hasRealAppAfter = count(array_filter(array_map('intval', $applicationIds))) > 0;
			$removedContainers = $removedFromApps;
			$addedContainers = $addedToApps;
			if(!$hasRealAppAfter AND $hadRealAppBefore) {
				$addedContainers[] = 0; // the form moved into the "no app" container
			}
			if(!$hadRealAppBefore AND $hasRealAppAfter) {
				$removedContainers[] = 0; // the form moved out of the "no app" container
			}
			if(!empty($removedContainers)) {
				$application_handler->relocateMenuLinksForForm($removedContainers, $addedContainers, $fid);
			}

		}
		return true;
	}

	/**
	 * Validate that an element type has a corresponding class file, ie: that it is a genuinely implemented element type in Formulize.
	 * This is a broader check than validateElementTypeForMCP() - it does not require MCP/AI-tool support (the mcpElementPropertiesDescriptionAndExamples
	 * static method), just that the type is implemented. Use this for any general-purpose validation, eg: upsertElementSchemaAndResources()
	 * and other places that must accept legacy/system types (fileUpload, userAccount*, eagGroupMembers, etc.) as well as MCP-discoverable ones.
	 * @param string $elementType The element type to validate - passed by reference so we can correct the case if needed
	 * @param bool $return Default is false. If true, the function will return instead of throwing an exception on invalid type
	 * @throws Exception if the element type is not valid, if return is false.
	 * @return bool Returns true if valid. If $return param is true, returns false if not valid, or throws the exception.
	 */
	public static function validateElementType(&$elementType, $return = false) {
		$allValidElementTypes = formulizeHandler::discoverAllElementTypeFiles();
		if(in_array($elementType, $allValidElementTypes)) {
			return true;
		}
		// try correcting the case of the element type
		foreach($allValidElementTypes as $validElementType) {
			if(strtolower($validElementType) == strtolower($elementType)) {
				$elementType = $validElementType;
				return true;
			}
		}
		if($return) {
			return false;
		} else {
			throw new Exception("Element type '$elementType' is not valid. Valid element types are: ".implode(', ', $allValidElementTypes));
		}
	}

	/**
	 * Discover every element type that has a corresponding class file on disk, regardless of whether it supports MCP/AI tooling.
	 * @return array Flat array of valid element type strings, eg: 'text', 'fileUpload', 'userAccountEmail', 'eagGroupMembers'...
	 */
	public static function discoverAllElementTypeFiles() {
		static $allElementTypes = null;
		if($allElementTypes === null) {
			$allElementTypes = array();
			$elementClassPath = XOOPS_ROOT_PATH . '/modules/formulize/class';
			$elementFiles = glob($elementClassPath . '/*Element.php');
			if($elementFiles === false) {
				throw new FormulizeMCPException('No element class files found in ' . $elementClassPath, 'internal_formulize_error');
			}
			foreach ($elementFiles as $file) {
				$allElementTypes[] = str_replace('Element.php', '', basename($file));
			}
		}
		return $allElementTypes;
	}

	/**
	 * Validate that an element type is supported via the MCP (AI) tools, ie: that it has the mcpElementPropertiesDescriptionAndExamples static method.
	 * This is a narrower check than validateElementType() - not all valid element types are exposed to MCP/AI tooling (eg: colorpick, userAccount*,
	 * and other system elements are valid but not MCP-discoverable). Use this only when validating input that is coming from the MCP tools.
	 * @param string $elementType The element type to validate - passed by reference so we can correct the case if needed
	 * @param string|null $requestedCategory Optional. If provided, a case insensitive double check of elements with this static $category designation will be attempted
	 * @param bool $return Default is false. If true, the function will return instead of throwing an exception on invalid type
	 * @throws Exception if the element type is not valid, if return is false.
	 * @return bool Returns true if valid. If $return param is true, returns false if not valid, or throws the exception.
	 */
	public static function validateElementTypeForMCP(&$elementType, $requestedCategory = null, $return = false) {
		list($elementTypes, $mcpElementDescriptions, $mcpSingleTypeDescriptions) = formulizeHandler::discoverElementTypes();
		$allValidElementTypes = array();
		foreach($elementTypes as $category=>$categoryTypes) {
			if(in_array($elementType, $categoryTypes)) {
				return true;
			} elseif(!$requestedCategory OR $category == $requestedCategory) {
				// try correcting the case of the element type to see if it is in fact in this category
				foreach($categoryTypes as $validElementType) {
					$allValidElementTypes[] = $validElementType;
					if(strtolower($validElementType) == strtolower($elementType)) {
						$elementType = $validElementType;
						return true;
					}
				}
			}
		}
		if($return) {
			return false;
		} else {
			throw new Exception("Element type '$elementType' is not valid. Valid element types are: ".implode(', ', $allValidElementTypes));
		}
	}

	/**
	 * Builds or updates a form element, including creating or renaming the data table field, adding the element to screens, renaming files...
	 * @param array $elementObjectProperties An associative array of properties to set on the element object.  If 'ele_id' is included and is non-zero, it will update that element.  If 'ele_id' is not included or is zero, it will create a new element.
	 * @param array $screenIdsAndPagesForAdding Optional. An array of screen id keys, each with an array of pages (0 is page 1) which this element should be added to. For new elements, if this is empty then they will be added to all multipage screens, on their form, that include all elements.
	 * @param array $screenIdsAndPagesForRemoving Optional. An array of screen id keys, each with an array of pages (0 is page 1) which this element should be removed from. For new elements, this is ignored.
	 * @param string $dataType The data type to use for the database field for this element. If null, default determination of datatypes is used.
	 * @param bool $pi If true, this element will be set as the Principal Identifier for the form it belongs to. Only one element per form can be the Principal Identifier, so if another element is already the PI it will be replaced.
	 * @param bool $makeSubformInterface If true, and this is a linked element, a subform interface will be created on the main form, that the linked entries in this element's form can be easily created/edited
	 * @param bool $createCompanionElements If true, a new element gets the elements its type comes with, as a Map Shape element comes with the size of its area. See createCompanionElements(). Imports and copies pass false, since what they bring in already has them.
	 * @throws Exception if there are any problems creating or updating the element
	 * @return object returns the element object
	 */
	public static function upsertElementSchemaAndResources($elementObjectProperties, $screenIdsAndPagesForAdding = array(), $screenIdsAndPagesForRemoving = array(), $dataType = null, $pi = false, $makeSubformInterface = false, $createCompanionElements = true) {

		$element_id = 0;
		// if ele_id is set in the properties array, use that to load the element object
		if(isset($elementObjectProperties['ele_id'])) {
			$element_id = intval($elementObjectProperties['ele_id']);
		}
		// if ele_type is not set, then try to get it from the element object, if we can load it
		// otherwise, validate the ele_type that was passed in
		if(!isset($elementObjectProperties['ele_type']) AND $element_id AND $elementObject = _getElementObject($element_id)) {
			$elementObjectProperties['ele_type'] = $elementObject->getVar('ele_type');
		} elseif(isset($elementObjectProperties['ele_type'])) {
			formulizeHandler::validateElementType($elementObjectProperties['ele_type']);
		} else {
			throw new Exception('Missing or invalid element type on element creation or update');
		}

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$element_handler = xoops_getmodulehandler($elementObjectProperties['ele_type'].'Element','formulize');

		$originalElementNames = array(
			'ele_handle' => '',
			'source_form_id' => '',
			'source_element_handle' => '',
			'was_snapshot' => false
		);
		$elementIsNew = true;
		// get the element object that we care about, or start a new one from scratch if ele_id is 0, null, etc.
		if($element_id AND $elementObject = $element_handler->get($element_id)) {
			$elementIsNew = false;
			$originalElementNames = array(
				'ele_handle' => $elementObject->getVar('ele_handle'),
				'source_form_id' => getSourceFormIdForLinkedElement($elementObject),
				'source_element_handle' => getSourceElementHandleForLinkedElement($elementObject),
				'was_snapshot' => ($elementObject->isLinked AND !empty($elementObject->getVar('ele_value')['snapshot']))
			);
		} elseif(isset($elementObjectProperties['fid']) AND $elementObjectProperties['fid'] > 0 AND isset($elementObjectProperties['ele_type'])) {
			if(isset($elementObjectProperties['ele_id'])) {
				unset($elementObjectProperties['ele_id']); // make sure ele_id is not set, so we're acting like it's a new element request
			}
			// create the element and set initial required properties that are necessary for writing files, etc
			$elementObject = $element_handler->create();
			$elementObjectProperties['ele_caption'] = $elementObjectProperties['ele_caption'] ? $elementObjectProperties['ele_caption'] : 'New Element';
			$elementObject->setVar('ele_caption', $elementObjectProperties['ele_caption']);
			$elementObject->setVar('fid', $elementObjectProperties['fid']);
			$elementObject->setVar('ele_handle', isset($elementObjectProperties['ele_handle']) ? $elementObjectProperties['ele_handle'] : '');
			$elementObjectProperties['ele_handle'] = $element_handler->validateElementHandle($elementObject);
		} else {
			throw new Exception('Must provide a valid ele_id to update an existing element, or a valid fid and ele_type to create a new element');
		}

		global $xoopsUser, $xoopsDB;
		$mid = getFormulizeModId();
		$gperm_handler = xoops_gethandler('groupperm');
		if(!$xoopsUser OR $gperm_handler->checkRight("edit_form", $elementObject->getVar('fid'), $xoopsUser->getGroups(), $mid) == false) {
			throw new Exception("Permission denied: You don't have permission to edit this form.");
		}

		$elementObjectProperties = $element_handler->setupAndValidateElementProperties($elementObjectProperties, ($elementIsNew ? null : $elementObject));

		// set all the properties that were passed in and validated
		foreach($elementObjectProperties as $property=>$value) {
			$elementObject->setVar($property, $value);
		}
		// Synchronize template group references: ensure entry groups mirror template groups
		$templateGroupMap = self::getTemplateToEntryGroupMap();
		if (!empty($templateGroupMap)) {
			include_once XOOPS_ROOT_PATH . '/modules/formulize/class/usersGroupsPerms.php';
			formulizePermHandler::synchronizeGroupReferencesInElement($elementObject, $templateGroupMap);
		}
		if($element_handler->insert($elementObject) == false) {
			// most likely a DB error?
			throw new Exception('Could not create/update element. '.$xoopsDB->error());
		}

		// set PI if that was requested for this element, or if this is the first element with data on the form
		// refreshCache: true ensures we read the latest DB state — the form may have been updated
		// (e.g. group_categories set by syncTemplateGroupsForForm) after the handler's cache was primed.
		$formObject = $form_handler->get($elementObject->getVar('fid'), refreshCache: true);
		if($pi OR ($formObject->getVar('pi') == 0 AND $elementObject->hasData AND count($formObject->getVar('elementsWithData')) == 1)) {
			$formObject->setVar('pi', $elementObject->getVar('ele_id'));
			$form_handler->insert($formObject);
		}

		if($elementIsNew) {
			// If no screens specified for adding, add the element to screens on its form where all elements are included already
			if(empty($screenIdsAndPagesForAdding)) {
				addElementToMultiPageScreens($elementObject->getVar('fid'), $elementObject);
			}
			// override passed in $dataType from the element class, if appropriate
			if($elementObject->hasData) {
				if(method_exists($elementObject, 'getDefaultDataType')) {
					$dataType = $elementObject->getDefaultDataType($dataType);
				} elseif(property_exists($elementObject, 'overrideDataType') AND $elementObject->overrideDataType != "") {
					$dataType = $elementObject->overrideDataType;
				} elseif($dataType === null) {
					$dataType = 'text'; // default if nothing else is specified
				}
				if($form_handler->insertElementField($elementObject, $dataType) == false) {
					throw new Exception("Could not create or update the database field for this element: ".$elementObject->getVar('ele_handle')." DB error: ".$xoopsDB->error());
				}
			}
		}

		if(!$elementIsNew) {

			// rename element resources if necessary
			if($originalElementNames['ele_handle'] != $elementObject->getVar('ele_handle')) {
				// ele_value being part of this save means the element's code file has already been written or
				// deleted under the new handle, up in the property loop, so the old one must not be moved over it
				$element_handler->renameElementResources($elementObject, $originalElementNames['ele_handle'],
					eleValueWasSavedWithThisChange: isset($elementObjectProperties['ele_value']));
			}

			// rename the field in the data table if necessary
			// also manage the datatype in the database if necessary
	    $currentDataTypeInfo = $elementObject->getDataTypeInformation();
	 	  $currentDataType = $currentDataTypeInfo['dataTypeCompleteString'];
			$ele_value = $elementObject->getVar('ele_value');
			$dataTypeRequested = (is_string($dataType) AND $dataType !== '' AND !formulizeElement::sameDataType($dataType, $currentDataType));
			$snapshotNeedsText = (isset($ele_value['snapshot']) AND $ele_value['snapshot'] AND !formulizeElement::sameDataType($currentDataType, 'text'));

			if($elementObject->hasData AND
				($originalElementNames['ele_handle'] != $elementObject->getVar('ele_handle')
    			OR $dataTypeRequested
			  	OR $snapshotNeedsText)
				) {
					// figure out if the datatype needs changing...
					if($elementObject->getVar('ele_encrypt')) {
						$dataType = false;
					} elseif($snapshotNeedsText) {
						$dataType = 'text';
					} elseif(!$dataTypeRequested) {
						$dataType = false; // does not need changing in the data table
					}
					// need to update the name of the field in the data table, and possibly update the type too
					if(!$updateResult = $form_handler->updateField($elementObject, $originalElementNames['ele_handle'], $dataType)) {
						throw new Exception("Could not update the data table field to match the new settings");
					}
			}

			// lists that save ids keep their field in step with their multiple selection setting
			if($elementObject->hasData AND method_exists($element_handler, 'convertFieldForMultipleSelections')) {
				$element_handler->convertFieldForMultipleSelections($elementObject);
			}

		}

		// handle the add/remove of element from screens/pages
		$screen_handler = xoops_getmodulehandler('multiPageScreen', 'formulize');
		foreach($screenIdsAndPagesForAdding as $screenId=>$pageOrdinals) {
			if($screenObject = $screen_handler->get($screenId)) {
				$pages = $screenObject->getVar('pages');
				foreach($pageOrdinals as $pageOrdinal) {
					$pages[$pageOrdinal][] = $elementObject->getVar('ele_id');
				}
				$screenObject->setVar('pages', serialize($pages)); // serialize ourselves, because screen handler insert method does not pass things through cleanVars, which would serialize for us
				$insertResult = $screen_handler->insert($screenObject, force: true);
				if($insertResult == false) {
					throw new Exception("Could not add element ".$elementObject->getVar('ele_id')." to the screen \"".$screenObject->getVar('title')."\" (id: $screenId).");
				}
			}
		}
		foreach($screenIdsAndPagesForRemoving as $screenId=>$pageOrdinals) {
			if($screenObject = $screen_handler->get($screenId)) {
				$pages = $screenObject->getVar('pages');
				foreach($pageOrdinals as $pageOrdinal) {
					$key = array_search($elementObject->getVar('ele_id'), $pages[$pageOrdinal]);
					if($key !== false) {
						unset($pages[$pageOrdinal][$key]);
					}
				}
				$screenObject->setVar('pages', serialize($pages)); // serialize ourselves, because screen handler insert method does not pass things through cleanVars, which would serialize for us
				$insertResult = $screen_handler->insert($screenObject, force: true);
				if($insertResult == false) {
					throw new Exception("Could not remove element ".$elementObject->getVar('ele_id')." from the screen \"".$screenObject->getVar('title')."\" (id: $screenId).");
				}
			}
		}

		// maintain connections in relationships if this is a linked element (and it's new or the source has changed)
		if($elementObject->isLinked) {
			$isSnapshot = !empty($elementObject->getVar('ele_value')['snapshot']); // a snapshot doesn't connect the forms
			updateLinkedElementConnectionsInRelationships($elementObject->getVar('fid'), $elementObject->getVar('ele_id'), getSourceFormIdForLinkedElement($elementObject), getSourceElementHandleForLinkedElement($elementObject), $originalElementNames['source_form_id'], $originalElementNames['source_element_handle'], $isSnapshot, $originalElementNames['was_snapshot']);
			if($makeSubformInterface AND !$isSnapshot) {
				makeSubformInterface(getSourceFormIdForLinkedElement($elementObject), $elementObject->getVar('fid'), $elementObject->getVar('ele_id'));
			}
		}

		// the elements a new element comes with are made now, once it and its field exist
		if($elementIsNew AND $createCompanionElements) {
			self::createCompanionElements($elementObject);
		}

		return $elementObject;
	}

	/**
	 * The elements an element of a type comes with, as its handler declares them in a static $companionElements
	 * property: the element type of each one, and the setting in which it names the element it came with, by id. A Map
	 * Shape element comes with the size of its area, which names the shape in its shape_element setting. The companions
	 * are ordinary elements once they're made, which can be changed, moved or deleted.
	 * @param string|object $type An element type, or an element object.
	 * @return array Companion element type => the key in its ele_value that holds the id of the element it came with.
	 */
	public static function companionElementTypes($type) {
		if(is_object($type)) {
			$type = $type->getVar('ele_type');
		}
		$type = (string) $type;
		if(!preg_match('/^[a-zA-Z0-9_]+$/', $type) OR !file_exists(XOOPS_ROOT_PATH.'/modules/formulize/class/'.$type.'Element.php')) {
			return array();
		}
		$typeHandler = xoops_getmodulehandler($type.'Element', 'formulize', true);
		if(!is_object($typeHandler) OR !property_exists($typeHandler, 'companionElements') OR !is_array($typeHandler::$companionElements)) {
			return array();
		}
		return $typeHandler::$companionElements;
	}

	/**
	 * Make the elements a new element comes with (see companionElementTypes()). Each one goes straight after it, shown
	 * to the same groups, with the settings its own type starts with, and whatever its handler's
	 * companionElementProperties() method adds, such as its caption. Its setting names the new element.
	 * @param object $elementObject The new element.
	 * @return void
	 */
	public static function createCompanionElements($elementObject) {
		$fid = intval($elementObject->getVar('fid'));
		foreach(self::companionElementTypes($elementObject) as $companionType => $settingKey) {
			$companionHandler = xoops_getmodulehandler($companionType.'Element', 'formulize');
			$properties = array(
				'fid' => $fid,
				'ele_type' => $companionType,
				'ele_order' => figureOutOrder($elementObject->getVar('ele_id'), 0, $fid),
				'ele_display' => $elementObject->getVar('ele_display'),
				'ele_value' => method_exists($companionHandler, 'getDefaultEleValue') ? $companionHandler->getDefaultEleValue() : array(),
			);
			if(method_exists($companionHandler, 'companionElementProperties')) {
				$properties = array_merge($properties, $companionHandler->companionElementProperties($elementObject));
			}
			$properties['ele_value'][$settingKey] = intval($elementObject->getVar('ele_id'));
			self::upsertElementSchemaAndResources($properties, createCompanionElements: false);
		}
	}

	/**
	 * The elements on an element's form that came with it, and still name it (see companionElementTypes()). Ones that
	 * were deleted, or changed to name another element, aren't among them.
	 * @param object $elementObject The element.
	 * @return array Each one as array('element' => the element object, 'setting' => the key in its ele_value that names the element), in the order they're in on the form.
	 */
	public static function getCompanionElements($elementObject) {
		$companions = array();
		if(!$companionTypes = self::companionElementTypes($elementObject)) {
			return $companions;
		}
		$elementId = intval($elementObject->getVar('ele_id'));
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		foreach((array) $element_handler->getObjects(null, $elementObject->getVar('fid')) as $candidate) {
			$settings = $candidate->getVar('ele_value');
			foreach($companionTypes as $companionType => $settingKey) {
				if(elementTypeIsOrExtends($candidate, $companionType) AND is_array($settings) AND isset($settings[$settingKey]) AND intval($settings[$settingKey]) === $elementId) {
					$companions[] = array('element' => $candidate, 'setting' => $settingKey);
					break;
				}
			}
		}
		return $companions;
	}

	/**
	 * Copy an element, to its own form or another one, with the elements it came with, which name the copy (see
	 * getCompanionElements()). In its own form, the copy goes after the original, on the same screens, with " - copied"
	 * after its caption, column heading and handle. In another form, it goes at the end, on the screens that show every
	 * element. The elements it came with go straight after it.
	 * @param object $originalElementObject The element to copy.
	 * @param int $targetFid The form to put the copy in.
	 * @param array $properties Properties to give the copy, in place of the ones copied.
	 * @throws Exception if the copy can't be made
	 * @return object The copy.
	 */
	public static function cloneElement($originalElementObject, $targetFid, $properties = array()) {
		$targetFid = intval($targetFid);
		$sameForm = intval($originalElementObject->getVar('fid')) === $targetFid;
		$elementObjectProperties = array();
		foreach($originalElementObject->vars as $key => $value) {

			// fid will always be the target form
			if($key == 'fid' OR $key == 'id_form') {
				$elementObjectProperties['fid'] = $targetFid;

			// if cloning to the same form, append " - copied" to the caption
			} elseif($key == 'ele_caption' AND $sameForm) {
				$elementObjectProperties['ele_caption'] = sprintf(_AM_COPIED, $originalElementObject->getVar('ele_caption'));

			// if there's a colhead and cloning to the same form, append " - copied" to the colhead
			} elseif($key == 'ele_colhead' AND $originalElementObject->getVar('ele_colhead') AND $sameForm) {
				$elementObjectProperties['ele_colhead'] = sprintf(_AM_COPIED, $originalElementObject->getVar('ele_colhead'));

			// if cloning to the same form, set the ele_order to be after the original element
			} elseif($key == 'ele_order') {
				// position after the element we're cloning, if they're in the same form. Otherwise, element will default to bottom of form.
				if($sameForm) {
					$oldOrder = $originalElementObject->getVar('ele_order')+1.1;
					$elementObjectProperties['ele_order'] = figureOutOrder($originalElementObject->getVar('ele_id'), $oldOrder, $targetFid);
				}

			// append _copied to the ele_handle if cloning to the same form, otherwise leave empty so handle can be generated on creation
			} elseif($key == 'ele_handle' AND $sameForm) {
				$elementObjectProperties['ele_handle'] = $originalElementObject->getVar('ele_handle').'_'.str_replace(['-',' ','%s'], '', _AM_COPIED);

			} elseif($key != 'ele_id' AND $key != 'ele_handle') { // skip ele_id so a new element will be created, assign all other vars as is (except ele_handle which we leave blank unless set specifically above)
				$elementObjectProperties[$key] = $originalElementObject->getVar($key);
			}
		}
		$elementObjectProperties = array_merge($elementObjectProperties, $properties);
		$dataTypeInformation = $originalElementObject->getDataTypeInformation();
		// if moving forms, add to default screens (pages with all elements, triggered by empty array for screenIdsAndPagesForAdding)
		// if staying in same form, add to same screens as original element
		$screenIdsAndPagesForAdding = $sameForm ? $originalElementObject->getScreenIdsAndPages() : array();
		$clonedElementObject = self::upsertElementSchemaAndResources($elementObjectProperties, screenIdsAndPagesForAdding: $screenIdsAndPagesForAdding, dataType: $dataTypeInformation['dataTypeCompleteString'], createCompanionElements: false);
		// each one goes straight after the copy, so going through them from the last keeps them in the order they had
		foreach(array_reverse(self::getCompanionElements($originalElementObject)) as $companion) {
			$settings = $companion['element']->getVar('ele_value');
			$settings[$companion['setting']] = intval($clonedElementObject->getVar('ele_id'));
			self::cloneElement($companion['element'], $targetFid, array(
				'ele_value' => $settings,
				'ele_order' => figureOutOrder($clonedElementObject->getVar('ele_id'), 0, $targetFid),
			));
		}
		return $clonedElementObject;
	}

	/**
	 * Discover available element types and their MCP descriptions
	 * Caches results statically
	 * @param bool|int $update If true, we're gathering details for update tools. Default is false, for gather details for creation tools.
	 * @return array [elementTypes array, elementDescriptions array]
	 */
	public static function discoverElementTypes($update = false) {
		static $elementTypes = [];
		static $elementDescriptions = [];
		static $singleTypeElementProperties = [];
		$update = $update ? 1 : 0;
		if(empty($elementTypes) OR empty($elementDescriptions[$update])) {
			$elementTypes = [];
			$elementDescriptions[$update] = [];
			$singleTypeElementProperties = [];
			// Scan for element class files
			$elementClassPath = XOOPS_ROOT_PATH . '/modules/formulize/class';
			$elementFiles = glob($elementClassPath . '/*Element.php');
			if($elementFiles === false) {
				throw new FormulizeMCPException('No element class files found in ' . $elementClassPath, 'internal_formulize_error');
			}
			foreach ($elementFiles as $file) {
				include_once XOOPS_ROOT_PATH.'/modules/formulize/class/'.basename($file);
				$elementType = str_replace('Element.php', '', basename($file));
				$className = "formulize".ucfirst($elementType)."Element";
				if(methodExistsInClass($className, 'mcpElementPropertiesDescriptionAndExamples')) {
					$category = $className::$category;
					$elementTypes[$category][] = $elementType;
					$elementDescriptions[$update][$category][] = $className::mcpElementPropertiesDescriptionAndExamples($update);
					$singleTypeElementProperties[$category] = null;
					if(methodExistsInClass($className, 'mcpSingleTypeElementProperties')) {
						$singleTypeElementProperties[$category] = $className::mcpSingleTypeElementProperties($update);
					}
				}
			}
		}
		return [$elementTypes, $elementDescriptions[$update], $singleTypeElementProperties];
	}

	/**
	 * Ensures that an element handle is unique within a form, modifying it if necessary
	 * One of elementIdentifer, or formIdentifier must be provided
	 * @param string $element_handle_name The desired element handle name (not the existing handle name, if we're dealing with an existing element)
	 * @param int $elementIdentifer The element id or handle or full object of the element being updated (0 if creating a new element)
	 * @param int $formIdentifier The form id or handle of the form this element belongs to
	 * @return string A unique element handle name
	 */
	static function enforceUniqueElementHandles($element_handle_name, $elementIdentifer=null, $formIdentifier=null) {
		$element_handle_name = formulizeElement::sanitize_handle_name($element_handle_name);
		if (strlen($element_handle_name)) {
			$element_handler = xoops_getmodulehandler('elements','formulize');
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			if($elementIdentifer AND $elementObject = $element_handler->get($elementIdentifer)) {
				$formId = $elementObject->getVar('fid');
				$formIdentifier = $formIdentifier ? $formIdentifier : $formId;
			} elseif($formIdentifier AND $formObject = $form_handler->get($formIdentifier)) {
				$formId = $formObject->getVar('fid');
			} else {
				throw new Exception("Must provide either elementIdentifer or formIdentifier to enforce unique element handles");
			}
			$counter = 1;
			$baseHandleName = $element_handle_name;
			while (!$uniqueCheck = $form_handler->isElementHandleUnique($element_handle_name, $elementIdentifer, $formIdentifier)) {
				if($counter > 999) {
					// only space for up to three digits, if we were at the max length for the base handle name in the first place (59 chars), so bail now, but seriously? 1,000 elements with the same base name??
					throw new Exception("Could not generate a unique element handle name for this form. Already 1,000 elements with the same base name? Please try a different base name.");
				}
				$suffix = ($counter == 1 AND $formId < 1000) ? "_f".$formId : "_x$counter";
				$element_handle_name = $baseHandleName . $suffix;
				$counter++;
			}
		}
		return $element_handle_name;
	}
}
