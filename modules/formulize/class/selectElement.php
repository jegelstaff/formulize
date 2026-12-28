<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2011 Freeform Solutions                  ##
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

// There is a corresponding admin template for this element type in the templates/admin folder

require_once XOOPS_ROOT_PATH . "/modules/formulize/class/elements.php"; // you need to make sure the base element class has been read in first!
require_once XOOPS_ROOT_PATH . "/modules/formulize/include/functions.php";
require_once XOOPS_ROOT_PATH . "/modules/formulize/class/baseClassForLists.php";

// constants for the keys in ele_value
define('ELE_VALUE_SELECT_NUMROWS', 0); // number of rows in list box, set 1 when multiple is disabled or when autocomplete, or when dropdown list
define('ELE_VALUE_SELECT_MULTIPLE', 1); // set to 1 if multiple selections allowed in listbox or autocomplete
define('ELE_VALUE_SELECT_OPTIONS', 2); // array of options for the select element, or if a user list its an array with first key {USERNAMES}, or if linked then its a string in format "formid#*=:*elementhandle" (a number and a string, separated by #*=:*)
define('ELE_VALUE_SELECT_LINK_LIMITGROUPS', 3); // a comma separated list of group IDs used to limit the users in a user list, or the options in a linked list based on group ownership of linked form entries. Or 'all' for all groups, or 'none' for no groups, so nothing is offered. Empty means no limit
define('ELE_VALUE_SELECT_LINK_USERSGROUPS', 4); // a 1/0 indicating if the groups in key 3 should be only groups the user is a member of
define('ELE_VALUE_SELECT_LINK_FILTERS', 5); // a standard conditions array of the conditions used to filter the linked entries (could/should be applied to a profile form for user lists, if/when we have a profile form attached to users)
define('ELE_VALUE_SELECT_LINK_ALLGROUPS', 6); // a 1/0 indicating if the user needs to be a member of all the groups in scope or any one of them. Groups in scope is first determined based on keys 3 and 4 above. Complex interaction effects when 4 and 6 are both set (only groups the user is a member of will count, but user must be a member of all those groups)
define('ELE_VALUE_SELECT_LINK_USEONLYUSERSENTRIES', 'formlink_useonlyusersentries'); // a 1/0 indicating if only entries belonging to the user should be included in the options list
define('ELE_VALUE_SELECT_LINK_CLICKABLEINLIST', 7); // a 1/0 indicating if the linked entries should be clickable in the list
define('ELE_VALUE_SELECT_AUTOCOMPLETE', 8); // a 1/0 indicating if this is an autocomplete box
define('ELE_VALUE_SELECT_RESTRICTSELECTION', 9); // 0/1/2/3 indicating restrictions on how many times an option can be picked. 0 - no limit, 1 - only once, 2 - once per user, 3 - once per group
define('ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS', 10); // array of element(s) in source form to use as the value shown in lists.
define('ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS', 11); // array of element(s) in source form to use as the value in exported spreadsheets
define('ELE_VALUE_SELECT_LINK_SORT', 12); // element ID of the element in the source form used to sort the options
define('ELE_VALUE_SELECT_LINK_DEFAULTVALUE', 13); // array of the entries in the source form that have the values which should be selected by default
// DEPRECATED AND ON DB UPDATE, LINKED SELECTS NEED TO HAVE THIS SETTING APPLIED TO THE ele_use_default_when_blank SETTING, IFF THE VALUE OF THIS SETTING IS 1
define('ELE_VALUE_SELECT_LINK_SHOWDEFAULTWHENBLANK', 14); // 0/1 indicating if the default values should be used when the value is blank (vs default which is only use defaults on new entries -- DEPRECATED!!)
define('ELE_VALUE_SELECT_LINK_SORTORDER', 15); // 1/2 indicating if the sort order for linked options is ASC or DESC
define('ELE_VALUE_SELECT_AUTOCOMPLETEALLOWSNEW', 16); // 0/1/2 indicating if the autocomplete allows new values to be entered (vs default which is only allowing selection of existing values). 2 is for linked autocompletes, and means that users fill in the whole entry in the source form, in the drawer, instead of only the value they typed
define('ELE_VALUE_SELECT_LINK_NEWENTRYSCREEN', 'newEntryScreen'); // the id of the form screen that users fill in the whole entry with, when the autocomplete allows new values that way. 0 for the source form's default screen
define('ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS', 17); // array of element(s) in source form to use as the value shown in the rendered dropdown/listbox/autocomplete
define('ELE_VALUE_SELECT_LINK_SNAPSHOT', 'snapshot'); // 0/1 indicating if linked values should be saved as literal values, (vs default which is foreign key reference with the entry ids)
define('ELE_VALUE_SELECT_LINK_ALLOWSELFREF', 'selfreference'); // 0/1 indicating if the current entry can be selected, if this element links to its own form (probably makes no sense semantically to select yourself, you want to select from the other entries)
define('ELE_VALUE_SELECT_LINK_LIMITBYELEMENT', 'optionsLimitByElement'); // element ID of an element in another form which should be used to limit the options, by restricting them to options matching the values chosen in that other element (the specific entry is isolated using the optionsLimitByElementFilter conditions)
define('ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER', 'optionsLimitByElementFilter'); // filter conditions to apply to isolate a sepecific entry in the form that has the element specified in optionsLimitByElement. The value of that element in the specific entry, will be used to limit the linked options.
define('ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS', 'linkedSourceMappings'); // mapping info showing which elements in this form should be used to populate which elements in the source form, when an autocomplete creates new values
class formulizeSelectElement extends formulizeElement {

	var $defaultValueKey;
	// how this list is rendered for users: 'select' (a dropdown), 'listbox' or 'autocomplete'. The three styles are
	// stored in the same ele_value keys (NUMROWS and AUTOCOMPLETE), so the class has to say which style it is, rather
	// than the ele_type being parsed to figure it out - a custom type that extends the listbox is still a listbox, and
	// the linked/users variants of a style extend selectLinked/selectUsers rather than the style's own class
	var $listStyle = 'select';
	public static $category = "lists";

	function __construct() {
		$this->name = "Dropdown List";
		$this->hasData = true; // set to false if this is a non-data element, like the subform or the grid
		$this->needsDataType = true; // set to false if you're going force a specific datatype for this element using the overrideDataType
		$this->overrideDataType = ""; // use this to set a datatype for the database if you need the element to always have one (like 'date').  set needsDataType to false if you use this.
		$this->adminCanMakeRequired = true; // set to true if the webmaster should be able to toggle this element as required/not required
		$this->alwaysValidateInputs = false; // set to true if you want your custom validation function to always be run.  This will override any required setting that the webmaster might have set, so the recommendation is to set adminCanMakeRequired to false when this is set to true.
		$this->canHaveMultipleValues = false;
		$this->hasMultipleOptions = true;
		$this->isLinked = false; // set to true if this element can have linked values
		parent::__construct();
	}

	/**
	 * Static function to provide the mcp server with the schema for the properties that can be used with the create_form_element and update_form_element tools
	 * Concerned with the properties for the ele_value property of the element object
	 * Follows the convention of properties used publically (MCP, Public API, etc).
	 * @param bool|int $update True if this is being called as part of building the properties for Updating, as opposed to properties for Creating. Default is false (Creating).
	 * @return string The schema for the properties that can be used with the create_form_element and update_form_element tools
	 */
	public static function mcpElementPropertiesDescriptionAndExamples($update = false) {

		$descriptionAndExamples = "
**Element:** Dropdown List (select)
**Description:** A dropdown list of options where the user can select one choice. Dropdown lists are best used when there are a moderate number of options (generally between 5 and 20) and you want to save space on the form. For a small number of options, use Radio Buttons instead, and for a large number of options use an Autocomplete List.
**Properties:**
- all the common properties for List elements";
		return $descriptionAndExamples;
	}

	/**
	 * An optional method an element class can implement, if there are special considerations for the datatype that should be used for this element type
	 * Called by formulizeHandler::upsertElementSchemaAndResources when an element is created or updated
	 * Also called from element_advanced_save.php when the admin UI is being used to change the datatype for an element
	 * The if function_exists checks for a function defined in the element_adanced_save.php file, which will indicate if we should follow what the user put into the UI
	 * Otherwise, we should go with a passed in default which will be from the upsertElementSchemaAndResources method
	 * @param string $defaultType The default type to use if the element does not have special considerations
	 * @return string The data type to use for this element
	 */
	public function getDefaultDataType($defaultType = 'text') {
		$ele_value = $this->getVar('ele_value');
		if ($ele_value[ELE_VALUE_SELECT_MULTIPLE] == 0 AND $this->isLinked) {
			if($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT]) {
				$dataType = 'text';
			} else {
				$dataType = 'bigint';
			}
		} elseif ($ele_value[ELE_VALUE_SELECT_MULTIPLE] == 1) {
			$dataType = 'text';
		} elseif( $this->overrideDataType != "") {
			$dataType = $this->overrideDataType;
		} else {
			$dataType = function_exists('getRequestedDataType') ? getRequestedDataType() : $defaultType;
		}
		return $dataType;
	}

	// returns true if the option is one of the values the user can choose from in this element
	// returns false if the element does not have options
	// does not support linked values!!
	function optionIsValid($option) {
		$ele_value = $this->getVar('ele_value');
		$uitext = $this->getVar('ele_uitext');
		$uitext = is_array($uitext) ? $uitext : array(); // an element with no ui text saved unserializes to false
		return (isset($ele_value[2][$option]) OR in_array($option, $uitext)) ? true : false;
	}

	/**
	 * Set the canHaveMultipleValues property for the element
	 * Must be done after the element has been instantiated with the values from the database (called as part of the get method in the parent, general, element class)
	 * Relevant for elements where the value of canHaveMultipleValues depends on a configuration choice in the database
	 * @return bool returns the value to set for the canHaveMultipleValues property
	 */
	function setCanHaveMultipleValues() {
		$ele_value = $this->getVar('ele_value');
		return isset($ele_value[ELE_VALUE_SELECT_MULTIPLE]) ? $ele_value[ELE_VALUE_SELECT_MULTIPLE] : false;
	}

}

#[AllowDynamicProperties]
class formulizeSelectElementHandler extends formulizeBaseClassForListsElementHandler {

	/**
	 * Where a linked list's ele_value refers to other elements, in the format of
	 * $modversion['formulize_element_references'] - see formulizeElementReferences. Inherited by the types built
	 * on this one: autocomplete, listbox, selectLinked, selectUsers.
	 *
	 * The source of the options and the source mappings are reported rather than cleaned up when the element
	 * they name is deleted. There is no such thing as a linked list with no source - blanking it would leave
	 * "7#*=:*" behind, which says less than the dead handle does - and half a mapping changes what gets copied
	 * into an entry, which is a bigger decision than a deletion can make.
	 */
	public static $eleValueReferences = array(
		ELE_VALUE_SELECT_OPTIONS => array('shape' => 'linked_source', 'holds' => 'either', 'on_delete' => 'report',
			'describe' => 'the element its options come from, which it cannot work without - it needs a new source or it needs deleting'),
		// ids only: what reads them looks the id up, and passes over anything else
		ELE_VALUE_SELECT_LINK_SORT => array('shape' => 'value', 'holds' => 'id', 'on_delete' => 'set', 'set_to' => 'none',
			'describe' => 'the element its options are sorted by'),
		ELE_VALUE_SELECT_LINK_LIMITBYELEMENT => array('shape' => 'value', 'holds' => 'id', 'on_delete' => 'set', 'set_to' => 'none',
			'describe' => 'the element its options are limited by'),
		ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS => array('shape' => 'list', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements shown in place of its options in lists'),
		ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS => array('shape' => 'list', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements shown in place of its options in forms'),
		ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS => array('shape' => 'list', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements shown in place of its options in exports'),
		ELE_VALUE_SELECT_LINK_FILTERS => array('shape' => 'conditions', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'in the conditions that decide which options it offers'),
		ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER => array('shape' => 'conditions', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'in the conditions that pick the entry its options are limited by'),
		// Each mapping pairs an element of this form with one of the source form, by id. Where this form's side is
		// not a number it is a value the person typed, written as it is (a {handle} only appears in config as code
		// files, and is resolved to the id on import). Deleting either element takes the whole pair with it: a
		// mapping left with a missing element stops the entry being created at all.
		ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS => array('shape' => 'path', 'path' => '*.thisForm|sourceForm',
			'holds' => 'id', 'on_delete' => 'remove_parent',
			'describe' => 'a source mapping, which is removed'),
	);

	/**
	 * Where a list's ele_value names groups - see formulizeGroupReferences. Inherited, as $eleValueReferences is.
	 */
	public static $eleValueGroupReferences = array(
		ELE_VALUE_SELECT_LINK_LIMITGROUPS => array('shape' => 'scope'),
	);

	var $db;
	var $clickable; // used in formatDataForList
	var $striphtml; // used in formatDataForList
	var $length; // used in formatDataForList

	function __construct($db) {
		$this->db =& $db;
	}

	function create() {
		return new formulizeSelectElement();
	}

	/**
	 * Return the filter options for a select-type element (select, listbox, autocomplete, and
	 * their Linked/Users variants). By convention these elements keep their options in key 2
	 * of ele_value. For linked elements that is not a list of options but a "fid#*=:*handle"
	 * specification string, which the caller resolves against the source form.
	 * @param object $element The element object
	 * @return array|string Associative array of filter value => label, or a linked element spec
	 */
	function getFilterOptions($element = null) {
		if(!$element) {
			return array();
		}
		$ele_value = $element->getVar('ele_value');
		return isset($ele_value[2]) ? $ele_value[2] : array();
	}

	public function getDefaultEleValue() {
		$ele_value = array();
		$ele_value[ELE_VALUE_SELECT_NUMROWS] = 1; // number of rows in list box, set 1 when multiple is disabled or when autocomplete
		$ele_value[ELE_VALUE_SELECT_MULTIPLE] = 0; // set to 1 if multiple selections allowed in listbox or autocomplete
		$ele_value[ELE_VALUE_SELECT_OPTIONS] = array(); // an array of options for the select box
		$ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] = 0; // a 1/0 indicating if this is an autocomplete box
		$ele_value[ELE_VALUE_SELECT_RESTRICTSELECTION] = 0; // 0/1/2/3 indicating restrictions on how many times an option can be picked. 0 - no limit, 1 - only once, 2 - once per user, 3 - once per group
		return $ele_value;
	}

	/**
	 * Take data representing an element's properties, and convert any handle refs to numeric ids
	 * Premise is that everything exists in the database now or else this won't work
	 * @param array $elementData An associative array of form data, following the form object structure
	 * @param array $dependencyIdToHandleMap An array mapping numeric element ids to element handles
	 * @return array The modified $formData with numeric dependencies converted to handles
	 */
	public function convertEleValueDependenciesForImport($eleValueData, $dependencyIdToHandleMap) {

		$eleValueData[ELE_VALUE_SELECT_OPTIONS] = $this->convertLinkedElementSourceRefToIds($eleValueData[ELE_VALUE_SELECT_OPTIONS]);

		$eleValueData[ELE_VALUE_SELECT_LINK_FILTERS] = $this->formulize_convertFilterDependenciesToIds($eleValueData[ELE_VALUE_SELECT_LINK_FILTERS], $dependencyIdToHandleMap);
		$eleValueData[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER] = $this->formulize_convertFilterDependenciesToIds($eleValueData[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER], $dependencyIdToHandleMap);

		foreach(array(
			ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS,
			ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS,
			ELE_VALUE_SELECT_LINK_SORT,
			ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS,
			ELE_VALUE_SELECT_LINK_LIMITBYELEMENT) as $key) {
				if(isset($eleValueData[$key])) {
					$eleValueData[$key] = $this->convertElementRefsToIds($eleValueData[$key], $dependencyIdToHandleMap);
				}
		}

		// convert numeric ids within ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS to {elementHandle} refs so they can be distinguished from literal text values when importing
		foreach($eleValueData[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS] as $mappingIndex => $thisMapping) {
			foreach(array('thisForm', 'sourceForm') as $mappingKey) {
				if(!is_numeric($thisMapping[$mappingKey]) AND substr($thisMapping[$mappingKey], 0, 1) == '{' AND substr($thisMapping[$mappingKey], -1) == '}' AND $elementObject = $this->get(substr($thisMapping[$mappingKey], 1, -1))) {
					$eleValueData[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS][$mappingIndex][$mappingKey] = array_search($thisMapping[$mappingKey], $dependencyIdToHandleMap);
				}
			}
		}
		return $eleValueData;
	}

	/**
	 * Take data representing an element's properties, and convert any numeric id refs to handles
	 * @param array $elementData An associative array of form data, following the form object structure
	 * @param array $dependencyIdToHandleMap An array mapping numeric element ids to element handles
	 * @return array The modified $formData with numeric dependencies converted to handles
	 */
	public function convertEleValueDependenciesForExport($eleValueData, $dependencyIdToHandleMap) {

		$eleValueData[ELE_VALUE_SELECT_OPTIONS] = $this->convertLinkedElementSourceRefToHandles($eleValueData[ELE_VALUE_SELECT_OPTIONS]);

		$eleValueData[ELE_VALUE_SELECT_LINK_FILTERS] = $this->formulize_convertFilterDependenciesToHandles($eleValueData[ELE_VALUE_SELECT_LINK_FILTERS], $dependencyIdToHandleMap);
		$eleValueData[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER] = $this->formulize_convertFilterDependenciesToHandles($eleValueData[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER], $dependencyIdToHandleMap);

		foreach(array(
			ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS,
			ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS,
			ELE_VALUE_SELECT_LINK_SORT,
			ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS,
			ELE_VALUE_SELECT_LINK_LIMITBYELEMENT) as $key) {
				if(isset($eleValueData[$key])) {
					$eleValueData[$key] = $this->convertElementRefsToHandles($eleValueData[$key], $dependencyIdToHandleMap);
				}
		}

		// convert numeric ids within ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS to {elementHandle} refs so they can be distinguished from literal text values when importing
		foreach($eleValueData[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS] as $mappingIndex => $thisMapping) {
			foreach(array('thisForm', 'sourceForm') as $mappingKey) {
				if(is_numeric($thisMapping[$mappingKey]) AND $elementObject = $this->get($thisMapping[$mappingKey])) {
					$eleValueData[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS][$mappingIndex][$mappingKey] = '{'.$dependencyIdToHandleMap[$thisMapping[$mappingKey]].'}';
				}
			}
		}
		return $eleValueData;
	}

	/**
	 * Check an array, structured as ele_value would be structured, and return an array of elements that the element depends on
	 * @param array $values The ele_value array to check for dependencies - numeric element refs ought to have been replaced with handles, when this data was created
	 * @return array An array of element handles that this element depends on
	 */
	public function getEleValueDependencies($values) {
		$dependencies = array();
		foreach($values as $key => $value) {
			if($key == ELE_VALUE_SELECT_OPTIONS AND is_string($value)) {
				$linkedMetaDataParts = formulize_linkedSourceParts($value);
				if(count($linkedMetaDataParts) == 2) {
					$dependencies[] = trim($linkedMetaDataParts[1]);
				}
			}
			// passed in elementData ought to have had all numeric references converted to element handles already! Or else formulize_getFilterDependencies will not work!
			if($key == ELE_VALUE_SELECT_LINK_FILTERS OR $key == ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER) {
				$filterDependencies = $this->formulize_getFilterDependencies($value);
				$dependencies = array_merge($dependencies, $filterDependencies);
			}
			// passed in elementData ought to have had all numeric references converted to element handles already! Or else these keys may have numeric refs to elements not yet in existence in DB!
			if(in_array($key, array(ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS, ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS, ELE_VALUE_SELECT_LINK_SORT, ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS, ELE_VALUE_SELECT_LINK_LIMITBYELEMENT))) {
				$dependencies = array_merge($dependencies, $this->formulize_getRegularDependencies($value));
			}
			// passed in elementData ought to have had all numeric references converted to element handles, wrapped with { } for this key. Or else these keys may have numeric refs to elements not yet in existence in DB!
			if($key == ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS) {
				foreach($value as $thisMapping) {
					foreach(array('thisForm', 'sourceForm') as $mappingKey) {
						if(is_numeric($thisMapping[$mappingKey]) AND $mappingElement = _getElementObject($thisMapping[$mappingKey])) {
							$dependencies[] = $mappingElement->getVar('ele_handle');
						} elseif(substr($thisMapping[$mappingKey], 0, 1) == '{' AND substr($thisMapping[$mappingKey], -1) == '}') {
							$dependencies[] = substr($thisMapping[$mappingKey], 1, -1);
						}
					}
				}
			}
		}
		return array_filter(array_unique($dependencies), function($value) {
			return $value !== 'none';
		});
	}

	// this method would gather any data that we need to pass to the template, besides the ele_value and other properties that are already part of the basic element class
	// it receives the element object and returns an array of data that will go to the admin UI template
	// when dealing with new elements, $element might be FALSE
	// can organize template data into two top level keys, advanced-tab-values and options-tab-values, if there are some options for the element type that appear on the Advanced tab in the admin UI. This requires an additional template file with _advanced.html as the end of the name. Text elements have an example.
	function adminPrepare($element) {

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$options = array();
		$fid = (is_object($element) AND is_a($element, 'formulizeElement')) ? $element->getVar('fid') : 0;
		$formObject = $fid ? $form_handler->get($fid) : false;

		// setup admin UI template vars for existing element
		if(is_object($element) AND is_subclass_of($element, 'formulizeElement')) {
			$ele_value = $element->getVar('ele_value');
			$ele_uitext = $element->getVar('ele_uitext');
			$options['listordd'] = $ele_value[ELE_VALUE_SELECT_NUMROWS] == 1 ? 0 : 1;
			$options['listordd'] = $ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 1 ? 2 : $options['listordd'];
			$options['multiple'] = $ele_value[ELE_VALUE_SELECT_MULTIPLE];
			$options['islinked'] = $element->isLinked;
			if($element->isLinked == false AND is_array($ele_value[ELE_VALUE_SELECT_OPTIONS])) {
				if (is_array($ele_uitext) AND count((array) $ele_uitext) > 0) {
					$ele_value[ELE_VALUE_SELECT_OPTIONS] = formulize_mergeUIText($ele_value[ELE_VALUE_SELECT_OPTIONS], $ele_uitext);
				}
				$options['useroptions'] = $ele_value[ELE_VALUE_SELECT_OPTIONS];
				$options['usernameslist'] = (key($options['useroptions']) == '{USERNAMES}' OR key($options['useroptions']) == '{FULLNAMES}') ? true : false;
			}
			$options['formlink_scope'] = explode(",",$ele_value[ELE_VALUE_SELECT_LINK_LIMITGROUPS]);

		// or initialize for new element
		} else {
			$options['listordd'] = 0; // 0 is listbox, 1 is dropdown, 2 is autocomplete
			$options['multiple'] = 0;
			$ele_value[ELE_VALUE_SELECT_NUMROWS] = 1;
			$options['islinked'] = 0;
			$options['usernameslist'] = $this->create()->isUserList; // ask the class, since a custom user list type will not have a type name we could test for
			$options['formlink_scope'] = array(0=>'all');
			$ele_value = array();
			$ele_uitext = array();
		}

		// the form and elements the options come from, and which elements lists and spreadsheets show. The override of
		// the source element is on the Advanced tab, because it is rarely needed.
		$selectedLinkElementId = 0;
		$advancedTabValues = array();
		if($this->create()->isLinked) {
			$options['linkedSource'] = formulize_linkedSourceAdminState($ele_value[ELE_VALUE_SELECT_OPTIONS] ?? null, $ele_value[ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS] ?? null, $ele_value[ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS] ?? null, $ele_value[ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS] ?? null);
			$options['linkedSourceJson'] = formulize_linkedSourceAdminJson($options['linkedSource']);
			$advancedTabValues['linkedSourceOverride'] = $options['linkedSource'];
			$selectedLinkElementId = $options['linkedSource']['sourceId'];
		}

		list($optionsLimitByElement, $limitByElementElementId) = createFieldList($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT], false, false, "elements-ele_value[".ELE_VALUE_SELECT_LINK_LIMITBYELEMENT."]", _NONE);
		$options[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT] = $optionsLimitByElement->render();
		if($limitByElementElementId) {
			$limitByElementElementObject = $this->get($limitByElementElementId);
			if($limitByElementElementObject) {
					$options[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER] = formulize_createFilterUI($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER], "optionsLimitByElementFilter", $limitByElementElementObject->getVar('fid'), "form-2");
			}
		}

		// setup the list value and export value option lists, and the default sort order list, and the list of possible default values
		$linkedSourceFid = 0;
		$options['subformInterfaceAdminUrl'] = '';
		if ($options['islinked']) {
			$linkedMetaDataParts = formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS]);
			$linkedSourceFid = $linkedMetaDataParts[0];
			if ($linkedSourceFid) {
				// sort order
				list($optionSortOrder, $selectedOptionsSortOrder) = createFieldList($ele_value[ELE_VALUE_SELECT_LINK_SORT], false, $linkedSourceFid,
					"elements-ele_value[".ELE_VALUE_SELECT_LINK_SORT."]", _AM_ELE_LINKFIELD_ITSELF, dataElementsOnly: true);
				$options['optionSortOrder'] = $optionSortOrder->render();

				include_once XOOPS_ROOT_PATH . "/modules/formulize/class/data.php";
				$linkedDataHandler = new formulizeDataHandler($linkedSourceFid);
				$allLinkedValues = $linkedDataHandler->findAllValuesForField($linkedMetaDataParts[1], "ASC");
				if (!isset($ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE])) {
					$ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] = array();
				} elseif(!is_array($ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE])) {
					$ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] = array($ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE]);
				}
				$options['optionDefaultSelectionDefaults'] = $ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE];
				$options['optionDefaultSelection'] = $allLinkedValues; // array with keys as entry ids and values as text

				// handle additional linked source mapping options...
				list($thisFormFieldList, $thisFormFieldListSelected) = createFieldList('throwawayvalue', false, $fid, 'throwawayname', 'This Form');
				$options['mappingthisformoptions'] = $thisFormFieldList->getOptions();
				list($sourceFormFieldList, $sourceFormFieldListSelected) = createFieldList('throwawayvalue', false, $linkedSourceFid, 'throwawayname', 'Source Form');
				$options['mappingsourceformoptions'] = $sourceFormFieldList->getOptions();
				$options['linkedSourceMappings'] = $ele_value[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS];

				// the screens that users could fill in a new entry with
				$options['newEntryScreens'] = self::getNewEntryScreenOptions($linkedSourceFid);
				$options['newEntryScreen'] = intval($ele_value[ELE_VALUE_SELECT_LINK_NEWENTRYSCREEN] ?? 0);

				// subform interface link
				if($mainFormObject = $form_handler->get($linkedSourceFid)) {
					if($subformElementId = $mainFormObject->hasSubformInterfaceForForm($fid)) {
						$bestAppId = formulize_getFirstApplicationForBothForms($mainFormObject, $formObject);
						$bestAppId = $bestAppId ? $bestAppId : 0;
						$options['subformInterfaceAdminUrl'] = XOOPS_URL."/modules/formulize/admin/ui.php?page=element&aid=$bestAppId&ele_id=$subformElementId&tab=options";
					}
				}

			}
		}
		if (!$options['islinked'] OR !$linkedSourceFid) {
				$options['optionSortOrder'] = "";
				$options['optionDefaultSelectionDefaults'] = array();
				$options['optionDefaultSelection'] = "";
		}

		// setup group list. Entry groups are left out, because saving the element adds them for each template group that is selected
		$options['formlink_scope_options'] = array('all'=>_AM_ELE_FORMLINK_SCOPE_ALL)
			+ (in_array('none', $options['formlink_scope']) ? array('none'=>_AM_ELE_FORMLINK_SCOPE_NONE) : array()) // offered only when it's the setting, so that saving the element keeps it
			+ formulizeHandler::getGroupOptionsForAdminLists();

		// setup conditions:
		// not using old profile form feature presently, but could/should soon when revamped to use a form for user management
		$selectedLinkFormId = "";
		if (is_array($ele_value[ELE_VALUE_SELECT_OPTIONS]) AND (isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{FULLNAMES}']) OR isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{USERNAMES}']))) {
			$config_handler = xoops_gethandler('config');
			$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
			if ($formulizeConfig['profileForm']) {
				$selectedLinkFormId = $formulizeConfig['profileForm'];
			}
		}

		if ($selectedLinkElementId) {
			$selectedElementObject = $this->get($selectedLinkElementId);
			if ($selectedElementObject) {
					$options['formlinkfilter'] = formulize_createFilterUI($ele_value[ELE_VALUE_SELECT_LINK_FILTERS], "formlinkfilter", $selectedElementObject->getVar('fid'), "form-2");
			}
		} elseif ($selectedLinkFormId) { // if usernames or fullnames is in effect, we'll have the profile form fid instead
				$options['formlinkfilter'] = formulize_createFilterUI($ele_value[ELE_VALUE_SELECT_LINK_FILTERS], "formlinkfilter", $selectedLinkFormId, "form-2");
		}
		if (!$options['formlinkfilter']) {
				$options['formlinkfilter'] = "<p>The options are not linked.</p>";
		}

		// linked lists have a setting on the Advanced tab too. Other lists keep returning only the Options tab's values,
		// for any custom element type that extends this one and reads them.
		if ($advancedTabValues) {
			return array('options-tab-values' => $options, 'advanced-tab-values' => $advancedTabValues);
		}
		return $options;
	}

	// this method would read back any data from the user after they click save in the admin UI, and save the data to the database, if it were something beyond what is handled in the basic element class
	// this is called as part of saving the options tab.  It receives a copy of the element object immediately prior to it being saved, so the element object will have all its properties set as they would be based on the user's changes in the names & settings tab, and in the options tab (the tabs are saved in order from left to right).
	// the exception is the special ele_value array, which is passed separately from the object (this will contain the values the user set in the Options tab)
	// You can modify the element object in this function and since it is an object, and passed by reference by default, then your changes will be saved when the element is saved.
	// You should return a flag to indicate if any changes were made, so that the page can be reloaded for the user, and they can see the changes you've made here.
	// advancedTab is a flag to indicate if this is being called from the advanced tab (as opposed to the Options tab, normal behaviour). In this case, you have to go off first principals based on what is in $_POST to setup the advanced values inside ele_value (presumably).
	function adminSave($element, $ele_value = array(), $advancedTab = false) {
		$changed = false;

		$postedMultipleValue = isset($_POST['elements_multiple']) ? intval($_POST['elements_multiple']) : 0;

		// the element class is what says which kind of list this is, and what the webmaster is allowed to configure.
		// Do not go by the class name or the ele_type: a custom element type that extends one of the list types is
		// that kind of list too, and its name will match none of the names we could test for
		$elementProperties = (is_object($element) AND is_a($element, 'formulizeElement')) ? $element : $this->create();

		// for user lists, enforce the ancient convention of using {USERNAMES} as the only option
		if($elementProperties->isUserList) {
			unset($ele_value[ELE_VALUE_SELECT_OPTIONS]);
			$ele_value[ELE_VALUE_SELECT_OPTIONS] = array('{USERNAMES}' => 0);
		}

		// multiple selections are only possible for the list styles where the webmaster is offered the choice,
		// so for the other styles (dropdowns) there is nothing posted, and multiple is always off
		$ele_value[ELE_VALUE_SELECT_MULTIPLE] = $elementProperties->adminCanAllowMultipleValues ? $postedMultipleValue : 0;

		// the chooser for the default option is drawn as radio buttons or as checkboxes depending on whether the element
		// can hold more than one value (see element_optionlist.html), so when the webmaster changes that setting, the
		// options tab has to be redrawn, or it would go on showing the chooser for the multiplicity we just moved away from
		if($elementProperties->canHaveMultipleValues != (bool) $ele_value[ELE_VALUE_SELECT_MULTIPLE]) {
			$_POST['reload_option_page'] = true;
		}

		switch($elementProperties->listStyle) {
			case 'listbox':
				$ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] = 0;
				$ele_value[ELE_VALUE_SELECT_NUMROWS] = ($elementProperties->isUserList OR $elementProperties->isLinked) ? 10 : (count((array)$_POST['ele_value']) < 10 ? count($_POST['ele_value']) : 10);
				$ele_value[ELE_VALUE_SELECT_NUMROWS] = $ele_value[ELE_VALUE_SELECT_NUMROWS] < 1 ? 1 : $ele_value[ELE_VALUE_SELECT_NUMROWS]; // min of 1
				break;
			case 'autocomplete':
				$ele_value[ELE_VALUE_SELECT_NUMROWS] = 1; // rows is 1
				$ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] = 1; // is autocomplete
				break;
			case 'select':
			default:
				$ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] = 0;
				$ele_value[ELE_VALUE_SELECT_NUMROWS] = 1;
				break;
		}

		if(is_object($element) AND is_subclass_of($element, 'formulizeElement')) {

			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$currentEleValue = $element->getVar('ele_value');

			// the source controls on the Options tab of a linked list say what the link is made to, and which elements are
			// shown in the form, in lists and in spreadsheets. Lists that aren't linked don't have them.
			$linkedSource = formulize_linkedSourceFromAdminPost();
			$linkTo = $linkedSource ? $linkedSource['source'] : null;
			if($linkedSource AND isset($linkedSource['error'])) {
				// nothing was chosen to link to, so leave the link as it was
				print $linkedSource['error'];
				foreach(array(ELE_VALUE_SELECT_OPTIONS, ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS, ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS, ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS) as $key) {
					$ele_value[$key] = isset($currentEleValue[$key]) ? $currentEleValue[$key] : null;
				}
			} elseif($linkTo AND $linkTo != "none") {
				// select box is not currently linked and user is requesting to link (as long as it's not the first save of the element)
				if ($_POST['formulize_admin_key'] != 'new' AND !$element->isLinked) {
					$form_handler->updateField($element, $element->getVar("ele_handle"), "bigint(20)");
				}
				$ele_value[ELE_VALUE_SELECT_OPTIONS] = formulize_linkedSourceString($linkedSource['fid'], $linkTo);
				$ele_value[ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS] = $linkedSource['form'];
				$ele_value[ELE_VALUE_SELECT_LINK_ALTLISTELEMENTS] = $linkedSource['list'];
				$ele_value[ELE_VALUE_SELECT_LINK_ALTEXPORTELEMENTS] = $linkedSource['export'];
				// ensure there is a primary relationship link representing this connection / update existing connection
				// Get existing linked settings, if any
				$currentLinkedFormId = 0;
				$currentLinkedElementId = 0;
				if($element->isLinked) {
					$currentEleValue2Parts = formulize_linkedSourceParts($currentEleValue[ELE_VALUE_SELECT_OPTIONS]);
					$currentLinkedFormId = $currentEleValue2Parts[0];
					$currentLinkedElementId = convertElementHandlesToElementIds(array($currentEleValue2Parts[1]));
					$currentLinkedElementId = $currentLinkedElementId[0];
				}
				$isSnapshot = !empty($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT]); // a snapshot doesn't connect the forms, so there can't be a subform interface either
				if(!updateLinkedElementConnectionsInRelationships($element->getVar('fid'), $element->getVar('ele_id'), $linkedSource['fid'], $linkTo, $currentLinkedFormId, $currentLinkedElementId, $isSnapshot, $element->isLinked AND !empty($currentEleValue[ELE_VALUE_SELECT_LINK_SNAPSHOT]))) {
					print _AM_FRAME_LINK_NO_SOURCE;
				}
				// the default options, the sort and the filters are drawn for the source element, so show them again for a new one
				if($linkTo != $currentLinkedElementId) {
					$_POST['reload_option_page'] = true;
				}
				if(isset($_POST['makeSubformInterface']) AND $_POST['makeSubformInterface'] AND !$isSnapshot) {
					if(makeSubformInterface($linkedSource['fid'], $element->getVar('fid'), $element->getVar('ele_id'))) {
						$_POST['reload_option_page'] = true;
					}
				}
			} else {
				// a user requests to unlink the select box and select box is currently linked
				if ($linkTo == "none" AND $element->isLinked){
					$form_handler->updateField($element, $element->getVar("ele_handle"), "text");
					// remove any primary relationship link representing this connection
					deleteLinkedElementConnectionsInRelationships($element->getVar('fid'), $element->getVar('ele_id'));
				}
				list($_POST['ele_value'], $ele_uitext) = formulize_extractUIText($_POST['ele_value']);
				foreach($_POST['ele_value'] as $id=>$text) {
					if($text !== "") {
						// the default option chooser is rendered as radio buttons when the element can only hold one value,
						// and as checkboxes when it can hold several (see element_optionlist.html), so a single value comes
						// back in the first case and an array in the second. Read what was actually posted, so that this
						// cannot fall out of step with the markup that produced it
						if(is_array($_POST['defaultoption'])) {
							$ele_value[ELE_VALUE_SELECT_OPTIONS][$text] = isset($_POST['defaultoption'][$id]) ? 1 : 0;
						} else {
							$ele_value[ELE_VALUE_SELECT_OPTIONS][$text] = (isset($_POST['defaultoption']) AND $_POST['defaultoption'] == $id) ? 1 : 0;
						}
					}
				}
			}

			// gather any additional mappings specified by the user
			$mappingCounter = 0;
			$ele_value[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS] = array();
			foreach($_POST['mappingthisform'] as $key=>$thisFormValue) {
				if($thisFormValue != 'none' AND $_POST['mappingsourceform'][$key] != 'none') {
					$thisFormValue = is_numeric($thisFormValue) ? intval($thisFormValue) : $thisFormValue;
					$ele_value[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS][$mappingCounter] = array('thisForm'=>$thisFormValue, 'sourceForm'=>intval($_POST['mappingsourceform'][$key]));
					$mappingCounter++;
				}
			}
			if($mappingCounter == 0) { // nothing written
				$ele_value[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS] = null;
			}

			// a change to the multiple selection setting is carried to the saved values when the element is saved,
			// by convertFieldForMultipleSelections(), so that it happens however the setting was changed
			$ele_value[ELE_VALUE_SELECT_LINK_LIMITGROUPS] = isset($_POST['element_formlink_scope']) ? implode(",", $_POST['element_formlink_scope']) : '';

			list($ele_value[ELE_VALUE_SELECT_LINK_FILTERS], $formLinkFilterChanged) = parseSubmittedConditions('formlinkfilter', 'optionsconditionsdelete');
			list($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER], $optionsLimitChanged) = parseSubmittedConditions('optionsLimitByElementFilter', 'optionsLimitByElementFilterDelete');
			if($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT] != $currentEleValue[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT]) {
				$optionsLimitChanged = true;
			}
			$_POST['reload_option_page'] = ($formLinkFilterChanged OR $optionsLimitChanged OR $_POST['reload_option_page']) ? true : false;

			// new entries not allowed when autocomplete is a username list? could be made to work if designated profile forms are used to manage users
			if($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 1 && is_array($ele_value[ELE_VALUE_SELECT_OPTIONS]) &&
				(isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{USERNAMES}']) || isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{FULLNAMES}']))) {
				$ele_value[ELE_VALUE_SELECT_AUTOCOMPLETEALLOWSNEW]=0;
			}

			// the screen for filling in new entries has to be one of the source form's, which it won't be if the source was just changed
			if($elementProperties->isLinked AND $elementProperties->adminCanAllowNewValues) {
				$sourceFid = intval(formulize_linkedSourceParts((string) $ele_value[ELE_VALUE_SELECT_OPTIONS])[0]);
				$newEntryScreenId = intval($ele_value[ELE_VALUE_SELECT_LINK_NEWENTRYSCREEN] ?? 0);
				$ele_value[ELE_VALUE_SELECT_LINK_NEWENTRYSCREEN] = ($sourceFid AND array_key_exists($newEntryScreenId, self::getNewEntryScreenOptions($sourceFid))) ? $newEntryScreenId : 0;
			}

			if(isset($_POST['changeuservalues']) AND $_POST['changeuservalues']==1) {
				$data_handler = new formulizeDataHandler($element->getVar('id_form'));
				if(!$changeResult = $data_handler->changeUserSubmittedValues($element, $ele_value[ELE_VALUE_SELECT_OPTIONS])) {
					print "Error updating user submitted values for the options in element ".$element->getVar('ele_id');
				}
			}

			$element->setVar('ele_value', $ele_value);
			$element->setVar('ele_uitext', $ele_uitext);
		}
		return $changed;
	}

	/**
	 * A list that saves entry ids or user ids holds one id in a bigint field, and several in a text field: ,5,7, for a
	 * linked list, and *=+*:5*=+*:7 for a list of users. When the field does not suit the element's multiple selection
	 * setting, the values already saved are converted and the field's type changed, in the data table and the revisions
	 * table. Going from several to one keeps the first value in each entry, and the rest are lost.
	 * Snapshots and the other lists save text either way, and encrypted fields cannot be read, so they are left alone.
	 * Called by formulizeHandler::upsertElementSchemaAndResources() each time an existing element is saved, so the field
	 * follows the setting however it was changed: the admin UI, the MCP server or configuration as code. It goes by the
	 * field rather than the setting's old value, because the element cache hands every caller the same object, so
	 * the old value has often been overwritten before the save.
	 * @param object $element The element, as it has just been saved
	 * @return void
	 * @throws Exception if the values or the field could not be converted
	 * @formulizeElement $element one
	 */
	function convertFieldForMultipleSelections($element) {
		if(!$conversion = $this->fieldConversionForMultipleSelections($element, $element->getVar('ele_value'))) {
			return;
		}
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($element->getVar('id_form'));
		foreach($form_handler->entryTables($formObject) as $table) {
			$converted = $conversion == 'multi'
				? convertSelectBoxToMulti($table, $element->getVar('ele_handle'), $element->isUserList)
				: convertSelectBoxToSingle($table, $element->getVar('ele_handle'), $element->isUserList);
			if(!$converted) {
				throw new Exception("Could not convert the saved values of ".$element->getVar('ele_handle')." in $table to suit the multiple selection setting. ".$xoopsDB->error());
			}
		}
	}

	/**
	 * How many entries would lose values if the element were saved with these settings? Those that hold more than one
	 * value now, when the settings turn multiple selections off for a list that saves ids, since only the first is kept.
	 * See convertFieldForMultipleSelections(). Ask this before saving, to warn whoever is making the change.
	 * @param object $element The element, as it is saved now
	 * @param array $ele_value The settings it would be saved with
	 * @return int The number of entries, in the data table
	 * @formulizeElement $element one
	 */
	function countEntriesThatWouldLoseSelections($element, $ele_value) {
		if($this->fieldConversionForMultipleSelections($element, $ele_value) != 'single') {
			return 0;
		}
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($element->getVar('id_form'));
		$field = $element->getVar('ele_handle');
		// several entry ids are ,5,7, and several user ids are *=+*:5*=+*:7, so these patterns match two or more
		$severalValues = $element->isUserList ? "'*=+*:%*=+*:%'" : "',%,%,'";
		$sql = "SELECT COUNT(*) FROM ".$xoopsDB->prefix('formulize_'.$formObject->getVar('form_handle'))." WHERE `$field` LIKE $severalValues";
		if(!$res = $xoopsDB->query($sql)) {
			throw new Exception("Could not count the entries with more than one value in ".$element->getVar('ele_handle').". ".$xoopsDB->error());
		}
		list($count) = $xoopsDB->fetchRow($res);
		return intval($count);
	}

	/**
	 * Would saving a list with these settings convert its field? Only lists that save entry ids or user ids are converted,
	 * and not snapshots, which save text either way, or encrypted fields, which cannot be read.
	 * @param object $element The element, as it is saved now
	 * @param array $ele_value The settings to check the field against
	 * @return string 'multi' if the field holds one id and the settings need several, 'single' if the field holds
	 * several and the settings need one, or '' if the field suits the settings or is not converted
	 */
	private function fieldConversionForMultipleSelections($element, $ele_value) {
		if((!$element->isLinked AND !$element->isUserList)
			OR !empty($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])
			OR $element->getVar('ele_encrypt')) {
			return '';
		}
		$dataTypeInfo = $element->getDataTypeInformation();
		if(empty($dataTypeInfo['dataTypeCompleteString'])) {
			return ''; // no field to convert
		}
		$multiple = !empty($ele_value[ELE_VALUE_SELECT_MULTIPLE]);
		$fieldHoldsOne = formulizeElement::isNumericDataType($dataTypeInfo['dataTypeCompleteString']);
		if($multiple != $fieldHoldsOne) {
			return ''; // the field already suits the settings
		}
		return $multiple ? 'multi' : 'single';
	}

	/**
	 * Returns the default value for this element, for a new entry in the specified form.
	 * Determines database ready values, not necessarily human readable values
	 * @param object $element The element object
	 * @param int|string $entry_id 'new' or the id of an entry we should use when evaluating the default value - only relevant when determining second pass at defaults when subform entries are written? (which would be better done by comprehensive conditional rendering?)
	 * @return mixed The default value
	 */
	function getDefaultValue($element, $entry_id = 'new') {
		$defaultTextToWrite = "";
		$thisDefaultEleValue = $element->getVar('ele_value');
		if($element->isLinked AND !$thisDefaultEleValue['snapshot'])  {
			// default will be a foreign key or keys
			if(is_array($thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE]) AND $thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE][0] != "") {
				$defaultTextToWrite = $thisDefaultEleValue[ELE_VALUE_SELECT_MULTIPLE] ? $thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] : $thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE][0]; // if not multiple selection, then use first (and only?) specified default value
			} else {
				$defaultTextToWrite = $thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] ? $thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] : null;
			}
			$defaultTextToWrite = (is_array($defaultTextToWrite) AND count($defaultTextToWrite) > 0) ? ','.implode(',',$defaultTextToWrite).',' : $defaultTextToWrite;
		} elseif($element->isLinked) {
			// default is the literal value from the source, optionally with separator if multi
			$linkMeta = formulize_linkedSourceParts($thisDefaultEleValue[ELE_VALUE_SELECT_OPTIONS]);
			$linkFormId = $linkMeta[0];
			$linkElementId = $linkMeta[1];
			$dataHandler = new formulizeDataHandler($linkFormId);
			$thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] = is_array($thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE]) ? $thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] : array($thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE]);
			foreach($thisDefaultEleValue[ELE_VALUE_SELECT_LINK_DEFAULTVALUE] as $thisDefaultValue) {
				$defaultTextToWrite .= strlen($defaultTextToWrite) > 0 ? '*=+*:' : '';
				$thisDefaultValue = $dataHandler->getElementValueInEntry($thisDefaultValue,$linkElementId);
				$defaultTextToWrite .= $thisDefaultValue;
			}
		} else {
			// default is the literal text from the options list, optionally with separator if multi
			foreach($thisDefaultEleValue[ELE_VALUE_SELECT_OPTIONS] as $thisOption=>$isDefault) {
				if($isDefault) {
					$defaultTextToWrite .= strlen($defaultTextToWrite) > 0 ? '*=+*:' : '';
					$defaultTextToWrite .= $thisOption;
				}
			}
		}
		return $defaultTextToWrite;
	}

	// this method reads the current state of an element based on the user's input, and the admin options, and sets ele_value to what it needs to be so we can render the element correctly
	// it must return $ele_value, with the correct value set in it, so that it will render as expected in the render method
	// $element is the element object
	// $value is the value that was retrieved from the database for this element in the active entry.  It is a raw value, no processing has been applied, it is exactly what is in the database (as prepared in the prepareDataForSaving method and then written to the DB)
	// $entry_id is the ID of the entry being loaded
	function loadValue($element, $value, $entry_id) {

		$ele_value = $element->getVar('ele_value');

		if($element->isLinked) {
			$ele_value[ELE_VALUE_SELECT_OPTIONS] .= "#*=:*".$value; // append the selected entry ids to the form and handle info in the element definition

		// not a linked element
		} else {

			// put the array into another array (clearing all default values)
			// then we modify our place holder array and then reassign
			$temparray = $ele_value[ELE_VALUE_SELECT_OPTIONS];
			if (is_array($temparray)) {
				$temparraykeys = array_keys($temparray);
				$temparray = array_fill_keys($temparraykeys, 0); // actually remove the defaults!
			} else {
				$temparraykeys = array();
			}

			if($temparraykeys[0] === "{FULLNAMES}" OR $temparraykeys[0] === "{USERNAMES}") { // ADDED June 18 2005 to handle pulling in usernames for the user's group(s)
				$ele_value[ELE_VALUE_SELECT_OPTIONS]['{SELECTEDNAMES}'] = is_string($value) ? explode("*=+*:", $value) : array($value);
				if(count((array) $ele_value[ELE_VALUE_SELECT_OPTIONS]['{SELECTEDNAMES}']) > 1) { array_shift($ele_value[ELE_VALUE_SELECT_OPTIONS]['{SELECTEDNAMES}']); }
				// get the entry owner groups...
				$dataHandler = new formulizeDataHandler($element->getVar('fid'));
				$ele_value[ELE_VALUE_SELECT_OPTIONS]['{OWNERGROUPS}'] = $dataHandler->getEntryOwnerGroups($entry_id);
				return $ele_value; // return early in this case
			}

			// need to turn the prevEntry got from the DB into something the same as what is in the form specification so defaults show up right
			// we're comparing the output of these two lines against what is stored in the form specification, which does not have HTML escaped characters, and has extra slashes.  Assumption is that lack of HTML filtering is okay since only admins and trusted users have access to form creation.  Not good, but acceptable for now.

			global $myts;
			if(!$myts){
				$myts =& MyTextSanitizer::getInstance();
			}
			$value = $myts->undoHtmlSpecialChars($value);
			$selvalarray = explode("*=+*:", $value);
			$numberOfSelectedValues = strstr($value, "*=+*:") ? count((array) $selvalarray)-1 : 1; // if this is a multiple selection value, then count the array values, minus 1 since there will be one leading separator on the string.  Otherwise, it's a single value element so the number of selections is 1.
			$assignedSelectedValues = array();

			foreach($temparraykeys as $k) {

				// if there's a straight match (not a multiple selection)
				if((string)$k === (string)$value) {
					$temparray[$k] = 1;
					$assignedSelectedValues[$k] = true;

				// or if there's a match within a multiple selection array) -- TRUE is like ===, matches type and value
				} elseif( is_array($selvalarray) AND in_array((string)$k, $selvalarray, TRUE) ) {
					$temparray[$k] = 1;
					$assignedSelectedValues[$k] = true;

				// check for a match within an English translated value and assign that, otherwise set to zero
				// assumption is that development was done first in English and then translated
				// this safety net will not work if a system is developed first and gets saved data prior to translation in language other than English!!
				} else {
					foreach($selvalarray as $selvalue) {
						if(!is_numeric($k) AND strlen((string)$k) > 0 AND strpos((string)$k, '[en]') !== false AND trim(trans((string)$k, "en")) == trim(trans($selvalue,"en"))) {
							$temparray[$k] = 1;
							$assignedSelectedValues[$k] = true;
							continue 2; // move on to next iteration of outer loop
						}
					}
					if($temparray[$k] != 1) {
						$temparray[$k] = 0;
					}
				}
			}
			if((!empty($value) OR $value === 0 OR $value === "0") AND count((array) $assignedSelectedValues) < $numberOfSelectedValues) { // if we have not assigned the selected value from the db to one of the options for this element, then lets add it to the array of options, and flag it as out of range.  This is to preserve out of range values in the db that are there from earlier times when the options were different, and also to preserve values that were imported without validation on purpose
				foreach($selvalarray as $selvalue) {
					if(!isset($assignedSelectedValues[$selvalue]) AND (!empty($selvalue) OR $selvalue === 0 OR $selvalue === "0")) {
						$temparray[_formulize_OUTOFRANGE_DATA.$selvalue] = 1;
					}
				}
			}
			$ele_value[ELE_VALUE_SELECT_OPTIONS] = $temparray;
		} // end of IF we have a linked select box
		return $ele_value;
	}

	// this method renders the element for display in a form
	// the caption has been pre-prepared and passed in separately from the element object
	// if the element is disabled, then the method must take that into account and return a non-interactable label with some version of the element's value in it
	// $ele_value is the options for this element - which will either be the admin values set by the admin user, or will be the value created in the loadValue method
	// $caption is the prepared caption for the element
	// $markupName is what we have to call the rendered element in HTML
	// $isDisabled flags whether the element is disabled or not so we know how to render it
	// $element is the element object
	// $entry_id is the ID number of the entry where this particular element comes from
	// $screen is the screen object that is in effect, if any (may be null)
	function render($ele_value, $caption, $markupName, $isDisabled, $element, $entry_id, $screen=false, $owner=null) {

		global $xoopsDB, $xoopsUser, $myts;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$id_form = $element->getVar('fid');
		$formObject = $form_handler->get($id_form);

		if($element->isLinked) { // if we've got a link on our hands... -- jwe 7/29/04

			// new process for handling links...May 10 2008...new datastructure for formulize 3.0
			$boxproperties = formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS]);
			$sourceFid = $boxproperties[0];
			$sourceHandle = $boxproperties[1];
			$sourceEntryIds = ($ele_value['snapshot'] == 0 AND strlen(trim($boxproperties[2],",")) > 0) ? explode(",", trim($boxproperties[2],",")) : array(); // if we snapshot values, then there are no entry ids
      $snapshotValues = ($ele_value['snapshot'] == 1 AND strlen(trim($boxproperties[2], "*=+*:")) > 0) ? explode("*=+*:", trim($boxproperties[2], "*=+*:")) : array(); // if we snapshot values, then put them into an array
			$sourceFormObject = $form_handler->get($sourceFid);

			// grab the user's groups and the module id
			// PRETTY SURE $regcode is related to ancient reg codes module not in use any longer
			global $regcode;
			if($regcode) { // if we're dealing with a registration code, determine group membership based on the code
				$reggroupsq = q("SELECT reg_codes_groups FROM " . XOOPS_DB_PREFIX . "_reg_codes WHERE reg_codes_code=\"".formulize_db_escape($regcode)."\"");
				$groups = explode("&8(%$", $reggroupsq[0]['reg_codes_groups']);
				if($groups[0] === "") { unset($groups); } // if a code has no groups associated with it, then kill the null value that will be in position 0 in the groups array.
				$groups[] = XOOPS_GROUP_USERS;
				$groups[] = XOOPS_GROUP_ANONYMOUS;
			} else {
				$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
			}

			$ele_value[ELE_VALUE_SELECT_LINK_USEONLYUSERSENTRIES] = isset($ele_value[ELE_VALUE_SELECT_LINK_USEONLYUSERSENTRIES]) ? $ele_value[ELE_VALUE_SELECT_LINK_USEONLYUSERSENTRIES] : 0;
			$pgroupsfilter = prepareLinkedElementGroupFilter($sourceFid, $ele_value[ELE_VALUE_SELECT_LINK_LIMITGROUPS], $ele_value[ELE_VALUE_SELECT_LINK_USERSGROUPS], $ele_value[ELE_VALUE_SELECT_LINK_ALLGROUPS], $ele_value[ELE_VALUE_SELECT_LINK_USEONLYUSERSENTRIES]);

			list($conditionsfilter, $conditionsfilter_oom, $parentFormFrom) = buildConditionsFilterSQL($ele_value[ELE_VALUE_SELECT_LINK_FILTERS], $sourceFid, $entry_id, $owner, $formObject, "t1");
			catalogDynamicFilterConditionElements($markupName, $ele_value[ELE_VALUE_SELECT_LINK_FILTERS], $formObject, $screen);

			// if there is a restriction in effect, then add some SQL to reject options that have already been selected ??
			$restrictSQL = "";
			if($ele_value[ELE_VALUE_SELECT_RESTRICTSELECTION]) {
        if($ele_value[ELE_VALUE_SELECT_MULTIPLE]) {
					$restrictSQL = "
						AND (
							NOT EXISTS (
								SELECT 1 FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." AS t4 WHERE t4.`".$element->getVar('ele_handle')."` LIKE CONCAT( '%,', t1.`entry_id` , ',%' ) AND t4.entry_id != ".intval($entry_id);
				} else {
          $restrictSQL = "
						AND (
            	NOT EXISTS (
              	SELECT 1 FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." AS t4 WHERE t4.`".$element->getVar('ele_handle')."` = t1.`entry_id` AND t4.entry_id != ".intval($entry_id);
          $restrictSQL .= $this->addEntryRestrictionSQL($ele_value[9], $id_form, $groups); // pass in the flag about restriction scope, and the form id, and the groups
					$restrictSQL .= "
							) OR EXISTS (
            		SELECT 1 FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." AS t4 WHERE t4.`".$element->getVar('ele_handle')."` = t1.`entry_id` AND t4.entry_id = ".intval($entry_id);
				}
				$restrictSQL .= $this->addEntryRestrictionSQL($ele_value[9], $id_form, $groups); // pass in the flag about restriction scope, and the form id, and the groups
				$restrictSQL .= "
						) OR EXISTS (
							SELECT 1 FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." AS t4 WHERE t4.`".$element->getVar('ele_handle')."` LIKE CONCAT( '%,', t1.`entry_id` , ',%' ) AND t4.entry_id = ".intval($entry_id);
				$restrictSQL .= $this->addEntryRestrictionSQL($ele_value[9], $id_form, $groups);
				$restrictSQL .= "
						)
					)";
			}

			static $cachedSourceValuesQ = array();
			static $cachedSourceValuesAutocompleteFile = array();
			static $cachedSourceFiles = array(); // the thumbnails, and names, of the images that go with the options
			// horrible hack to handle cases where new subform entries are created and we need to flush values that would have been generated when we were fake making the page before we knew a new subform entry is what we were really aiming for. See comment where global is instantiated.
			// all comes from not having proper controller in charge of what we should be displaying. Ugh.
			if(isset($GLOBALS['formulize_unsetSelectboxCaches'])) {
				//formulize_benchmark('unsetting caches!');
				$cachedSourceValuesQ = array();
				$cachedSourceValuesAutocompleteFile = array();
				$cachedSourceFiles = array();
				unset($GLOBALS['formulize_unsetSelectboxCaches']);
			}

			// setup the sort order based on ele_value[12], which is an element id number
			$sortOrder = $ele_value[ELE_VALUE_SELECT_LINK_SORTORDER] == 2 ? " DESC" : "ASC";
			if($ele_value[ELE_VALUE_SELECT_LINK_SORT]=="none" OR !$ele_value[ELE_VALUE_SELECT_LINK_SORT]) {
				$sortOrderClause = " ORDER BY t1.`$sourceHandle` $sortOrder";
			} else {
				list($sortHandle) = convertElementIdsToElementHandles(array($ele_value[ELE_VALUE_SELECT_LINK_SORT]), $sourceFormObject->getVar('id_form'));
				$sortOrderClause = " ORDER BY t1.`$sortHandle` $sortOrder";
			}

			$linked_columns = $this->getLinkedColumnsForForm($ele_value, $sourceFormObject);
			// decrypted if they're encrypted, since prepvalues() takes values as people typed them. The columns are read back by position.
			$select_column = implode(", ", array_map(function($linkedColumn) { return formulize_fieldValueSQL($linkedColumn, 't1'); }, (array) $linked_columns));

			list($sourceEntrySafetyNetStart, $sourceEntrySafetyNetEnd) = prepareLinkedElementSafetyNets($sourceEntryIds);

			$extra_clause = prepareLinkedElementExtraClause($pgroupsfilter, $parentFormFrom, $sourceEntrySafetyNetStart);

			// if we're supposed to limit based on the values in an arbitrary other element, add those to the clause too
			// list filters work out the same limit, so it is worked out in one place. See formulize_optionsLimitByElementValues()
			$directLimit = '';
			if(isset($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT]) AND is_numeric($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT])
				AND $optionsLimitByElement_ElementObject = $this->get($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT])
				AND !isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entry_id][$optionsLimitByElement_ElementObject->getVar('ele_handle')])) {
				catalogDynamicFilterConditionElements($markupName, $ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER], $formObject, $screen);
			}
			if($limitEntryIds = formulize_optionsLimitByElementValues($ele_value, $entry_id, $owner, $formObject)) {
				$directLimit = ' AND t1.entry_id IN ('.implode(',', $limitEntryIds).') ';
			}

			$selfReferenceExclusion = generateSelfReferenceExclusionSQL($entry_id, $id_form, $sourceFid, $ele_value, 't1');

			// $extra_clause will always include WHERE, must come first
			// all "AND" clauses come after that, through to $sourceEntrySafetyNetEnd
			// $sourceEntrySafetyNetEnd concludes the "AND" clauses, and starts the "OR" clauses, which must always come last
			// all clauses must be self contained, which means in ( ) if they have multiple parts, and must be introduced with AND if in the first section, or OR if in the last section (after $sourceEntrySafetyNetEnd)
			$sourceValuesQ = "SELECT t1.entry_id, $select_column
				FROM ".$xoopsDB->prefix("formulize_".$sourceFormObject->getVar('form_handle'))." AS t1
				$extra_clause
				$conditionsfilter
				$conditionsfilter_oom
				$restrictSQL
				$directLimit
				$selfReferenceExclusion
				$sourceEntrySafetyNetEnd
				GROUP BY t1.entry_id $sortOrderClause, t1.entry_id ASC ";

			// SETUP THE ELEMENT
			if(!$isDisabled) {
				// set the default selections, based on the entry_ids that have been selected as the defaults, if applicable
				$hasNoValues = count((array) $sourceEntryIds) == 0 ? true : false;
				$useDefaultsWhenEntryHasNoValue = $element->getVar('ele_use_default_when_blank');
				if(($entry_id == "new" OR ($useDefaultsWhenEntryHasNoValue AND $hasNoValues)) AND ((is_array($ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE]) AND count((array) $ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE]) > 0) OR $ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE])) {
					$defaultSelected = $ele_value[ELE_VALUE_SELECT_LINK_DEFAULTVALUE];
				} else {
					$defaultSelected = "";
				}
				$form_ele = new XoopsFormSelect($caption, $markupName, $defaultSelected, $ele_value[ELE_VALUE_SELECT_NUMROWS], $ele_value[ELE_VALUE_SELECT_MULTIPLE]);
				$form_ele->setExtra("jquerytag='$markupName'");
				if($ele_value[ELE_VALUE_SELECT_NUMROWS] == 1 AND !$ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE]) { // add the initial default entry, singular or plural based on whether the box is one line or not.
					$form_ele->addOption("none", _AM_FORMLINK_PICK);
				}
			} else {
				$disabledOutputText = array();
			}

			// GATHER THE OPTIONS
			if(!isset($cachedSourceValuesQ[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ])) {

				$linkedElementOptions = array();
				$linkedOptionFiles = array(); // only has the options where there's a file
				$reslinkedvaluesq = $xoopsDB->query($sourceValuesQ);
				if($reslinkedvaluesq) {
					// an option is plain text, so a column that stores HTML gives its text without the tags
					$linkedColumnsStoreHtml = array_map('formulize_elementStoresHtml', (array) $linked_columns);
					// images are shown as thumbnails beside the text, and other files by name. A snapshot is matched by its text, so that has to stay as it is.
					$linkedFileElements = $ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT] ? array() : $this->fileUploadElementsFromHandles($linked_columns);
					while($rowlinkedvaluesq = $xoopsDB->fetchRow($reslinkedvaluesq)) {
						list($linked_column_values, $linkedFiles) = $this->readLinkedOption($rowlinkedvaluesq, $linked_columns, $linkedColumnsStoreHtml, $linkedFileElements);
						if($linkedFiles) {
							$linkedOptionFiles[$rowlinkedvaluesq[0]] = $linkedFiles;
						}
						if(count((array) $linked_column_values)>0) {
							$leoIndex = $ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT] ? implode(" | ", $linked_column_values) : $rowlinkedvaluesq[0];
							// These option-text values come from ANOTHER form's entries (ie. user-supplied
							// data) and XoopsFormSelect::render() does NOT escape option display text, so escape
							// here. Normalize-then-escape (decode any existing encoding, then escape once) so a
							// value that is stored escaped is not double-escaped.
							$linkedElementOptions[$leoIndex] = $myts->htmlSpecialChars(undoAllHTMLChars(implode(" | ", $linked_column_values)));
						}
					}
				}
				// in case there are duplicate options, and there's a selected value that is a duplicate, then preserve the duplicate value rather than the first duplicate in the list
				// do this by removing duplicate values from the list, other than the one that was selected
				// convoluted process preserves ordering of the array
				// options with files are never duplicates, since the files can be what tells them apart
				if(count((array) $sourceEntryIds) > 0) {
					foreach($sourceEntryIds as $sei) {
						if(isset($linkedOptionFiles[$sei])) {
							continue;
						}
						$targetKeys = array_keys($linkedElementOptions, $linkedElementOptions[$sei]);
						foreach($targetKeys as $tk) {
							if($sei != $tk AND !isset($linkedOptionFiles[$tk])) {
								unset($linkedElementOptions[$tk]);
							}
						}
					}
				}
				$linkedElementOptions = array_intersect_key($linkedElementOptions, array_unique(array_diff_key($linkedElementOptions, $linkedOptionFiles)) + $linkedOptionFiles); // remove duplicates
				$cachedSourceValuesQ[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ] = $linkedElementOptions;
				$cachedSourceFiles[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ] = $linkedOptionFiles;

				/* ALTERED - 20100318 - freeform - jeff/julian - start */
				if(!$isDisabled AND $ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 1) {
					// write the possible values to a cached file so we can look them up easily when we need them, don't want to actually send them to the browser, since it could be huge, but don't want to replicate all the logic that has already gathered the values for us, each time there's an ajax request
					$cachedLinkedOptionsFileName = "formulize_linkedOptions_".formulize_uniqueId(); // also a variable name in the file, and formulize_quickselect.php refuses a name with a . in it
					formulize_scandirAndClean(XOOPS_ROOT_PATH."/cache/", "formulize_linkedOptions_");
					$the_values = array();
					asort($linkedElementOptions);
					foreach($linkedElementOptions as $id=>$text) {
						$the_values[$id] = undoAllHTMLChars(trans($text));
					}
					file_put_contents(XOOPS_ROOT_PATH."/cache/$cachedLinkedOptionsFileName",
						"<?php\n\$$cachedLinkedOptionsFileName = ".var_export($the_values, true).";\n"
						."\$".$cachedLinkedOptionsFileName."_thumbnails = ".var_export(array_filter(array_map(function($files) { return $files['thumbnails']; }, $linkedOptionFiles)), true).";\n");
					$cachedSourceValuesAutocompleteFile[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ] = $cachedLinkedOptionsFileName;
				}
			}

			$linkedOptionFiles = $cachedSourceFiles[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ];
			$linkedOptionThumbnails = array_map(function($files) { return $files['thumbnails']; }, $linkedOptionFiles);

			// gather the default values...
			$default_value = array();
			if(count((array) $sourceEntryIds) > 0) {
				$default_value = $sourceEntryIds;
			} elseif(count((array) $snapshotValues) > 0) {
				$default_value = $snapshotValues;
			}
			// if we're rendering an autocomplete box...
			if(!$isDisabled AND $ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 1) {
				$default_value_user = array();
				foreach($default_value as $dv) {
					$default_value_user[$dv] = count((array) $snapshotValues) > 0 ? $dv : $cachedSourceValuesQ[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ][$dv]; // take the literal or the reference, depending if we snapshot or not
				}
				$allowNewValues = isset($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETEALLOWSNEW]) ? intval($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETEALLOWSNEW]) : 0;
				$newEntryForm = $this->getNewEntryFormSettings($element, $entry_id);
				if($allowNewValues == 2 AND !$newEntryForm) {
					$allowNewValues = 1; // this user can't be shown the form, so the value they type is saved on its own
				}
				$renderedComboBox = $this->formulize_renderQuickSelect($markupName, $cachedSourceValuesAutocompleteFile[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ], $default_value, $default_value_user, $ele_value[ELE_VALUE_SELECT_MULTIPLE], $allowNewValues, $linkedOptionThumbnails, $newEntryForm);
				$form_ele = new xoopsFormLabel($caption, $renderedComboBox, $markupName);

			// if we're rendering a disabled autocomplete box
			} elseif($isDisabled AND $ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 1) {
				if($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT] == 1) {
					$disabledOutputText = $snapshotValues;
				} else {
					foreach($default_value as $dv) {
						$disabledOutputText[$dv] = $cachedSourceValuesQ[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ][$dv];
					}
				}
			}

			// rendering a non-autocomplete box
			if($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 0) {
				if(!$isDisabled) {
					$dropdownOptions = $cachedSourceValuesQ[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ];
					// the browser's own lists can only show text, so give the names of the images
					foreach($linkedOptionFiles as $optionKey => $files) {
						if($files['names'] AND isset($dropdownOptions[$optionKey])) {
							$dropdownOptions[$optionKey] .= $myts->htmlSpecialChars(" | ".implode(" | ", $files['names']));
						}
					}
					$form_ele->addOptionArray($dropdownOptions);
				}
				foreach($default_value as $thisDV) {
					if(!$isDisabled) {
						$form_ele->setValue($thisDV);
					} else {
						$disabledOutputText[$thisDV] = $cachedSourceValuesQ[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ][$thisDV]; // the text value of the option(s) that are currently selected
					}
				}
			}

			$GLOBALS['formulize_lastRenderedElementOptions'] = $cachedSourceValuesQ[intval($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT])][$sourceValuesQ];

			if($isDisabled) {
				// For a linked select this text comes from entries in the LINKED form, so it is user data, not
			// admin-authored option labels. Passing the array (rather than a pre-joined string) lets
			// each option be made safe, before our own ", " separators and thumbnails are added.
			$form_ele = new XoopsFormLabel($caption, $this->readOnlyOptionsWithThumbnails(
				$disabledOutputText, $linkedOptionThumbnails, $element, $entry_id, ", "), $markupName);
			} elseif($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 0) {
				// this is a hack because the size attribute is private and only has a getSize and not a setSize, setting the size can only be done through the constructor
				$count = count((array)  $form_ele->getOptions() );
				$size = $ele_value[ELE_VALUE_SELECT_NUMROWS];
				$new_size = ( $count < $size ) ? $count : $size;
				$form_ele->_size = $new_size;
			}
			/* ALTERED - 20100318 - freeform - jeff/julian - stop */

		}
			else // or if we don't have a link...
		{
			$selected = array();
			$options = array();
			$disabledOutputText	= array();
			$hiddenOutOfRangeValuesToWrite = array();

			// add the initial default entry, singular or plural based on whether the box is one line or not.
			if($ele_value[ELE_VALUE_SELECT_NUMROWS] == 1 AND !$ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE]) {
				$options["none"] = _AM_FORMLINK_PICK;
			}

			// set opt_count to 1 if the box is NOT a multiple selection box. -- jwe 7/26/04
			if($ele_value[ELE_VALUE_SELECT_MULTIPLE]) {
				$opt_count = 0;
			} else {
				$opt_count = 1;
			}

			if(is_array($ele_value[ELE_VALUE_SELECT_OPTIONS])) {
				foreach($ele_value[ELE_VALUE_SELECT_OPTIONS] as $iKey=>$iValue) {
					// confusing! keys are the options (usually text), and values is 1 or 0 for selected or not selected
					$i = array('key'=>$iKey, 'value'=>$iValue); // kinda ugly compatibility hack to refactor the really ugly use of 'each' for PHP 8
					// handle requests for full names or usernames -- will only kick in if there is no saved value (otherwise ele_value will have been rewritten by the loadValues function in the form display
					// note: if the user is about to make a proxy entry, then the list of users displayed will be from their own groups, but not from the groups of the user they are about to make a proxy entry for.  ie: until the proxy user is known, the choice of users for this list can only be based on the current user.  This could lead to confusing or buggy situations, such as users being selected who are outside the groups of the proxy user (who will become the owner) and so there will be an invalid value stored for this element in the db.

					// DO WE REALLY NEED TO DO EVERYTHING INSIDE THIS IF EVERY TIME THROUGH THE LOOP?? ANCIENT BAD ARCHITECTURE

					if($i['key'] === "{FULLNAMES}" OR $i['key'] === "{USERNAMES}") { // ADDED June 18 2005 to handle pulling in usernames for the user's group(s)
						if($i['key'] === "{FULLNAMES}") { $nametype = "name"; }
						if($i['key'] === "{USERNAMES}") { $nametype = "uname"; }
						if(isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{OWNERGROUPS}'])) {
							$groups = $ele_value[ELE_VALUE_SELECT_OPTIONS]['{OWNERGROUPS}'];
						} else {
							global $regcode;
							// REALLY DON'T THINK REGCODE IS USED ANYMORE
							if($regcode) { // if we're dealing with a registration code, determine group membership based on the code
								$reggroupsq = q("SELECT reg_codes_groups FROM " . XOOPS_DB_PREFIX . "_reg_codes WHERE reg_codes_code=\"".formulize_db_escape($regcode)."\"");
								$groups = explode("&8(%$", $reggroupsq[0]['reg_codes_groups']);
								if($groups[0] === "") { unset($groups); } // if a code has no groups associated with it, then kill the null value that will be in position 0 in the groups array.
								$groups[] = XOOPS_GROUP_USERS;
								$groups[] = XOOPS_GROUP_ANONYMOUS;
							} else {
								$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
							}
						}
						// list filters offer the same users, so they are worked out in one place. See formulize_userListNames() and formulize_optionsLimitByElementValues()
						$namelist = formulize_userListNames($ele_value, $nametype, $groups);

						if(isset($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT]) AND is_numeric($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT])
							AND $this->get($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT])) {
							catalogDynamicFilterConditionElements($markupName, $ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER], $formObject, $screen);
						}
						$directLimitUserIds = formulize_optionsLimitByElementValues($ele_value, $entry_id, $owner, $formObject, true);

						foreach($namelist as $auid=>$aname) {
							if($directLimitUserIds !== false AND !in_array(intval($auid), $directLimitUserIds)) { continue; }
							$options[$auid] = $aname;
						}
					} elseif($i['key'] === "{SELECTEDNAMES}") { // loadValue in formDisplay will create a second option with this key that contains an array of the selected values
						$selected = $i['value'];
					} elseif($i['key'] === "{OWNERGROUPS}") { // do nothing with this piece of metadata that gets set in loadValue, since it's used above
					} else { // regular selection list....
						$options[$opt_count] = $myts->stripSlashesGPC($i['key']); // extra confusing! use the text as the value of $options array, and keys will be ordinals
						if(strstr($i['key'], _formulize_OUTOFRANGE_DATA)) {
							$hiddenOutOfRangeValuesToWrite[$opt_count] = str_replace(_formulize_OUTOFRANGE_DATA, "", $i['key']); // if this is an out of range value, grab the actual value so we can stick it in a hidden element later
						}
						if( $i['value'] > 0 ){
							$selected[] = $element->useOptionsAsValues ? $i['key'] : $opt_count;
						}
						$opt_count++;
					}
				}
			}

			$count = count((array) $options);
			$size = $ele_value[ELE_VALUE_SELECT_NUMROWS];
			$final_size = ( $count < $size ) ? $count : $size;

			$form_ele1 = new XoopsFormSelect(
				$caption,
				$markupName,
				$selected,
				$final_size,	//	size
				$ele_value[ELE_VALUE_SELECT_MULTIPLE]	  //	multiple
			);

			$form_ele1->setExtra("jquerytag='$markupName'");

			// must check the options for uitext before adding to the element -- aug 25, 2007
			// extra extra confusing -- now in the $options array, keys are the ordinal (as determined above, or something else for special kinds of lists), and values are the text of the options to show users
			// the keys of this array ultimately become the values of the HTML markup
			foreach($options as $okey=>$ovalue) {
				$optionKey = $element->useOptionsAsValues ? $ovalue : $okey;
				$options[$optionKey] = formulize_handleRandomAndDateText(formulize_swapUIText($ovalue, $element->getVar('ele_uitext')));
			}
			$form_ele1->addOptionArray($options);
			$GLOBALS['formulize_lastRenderedElementOptions'] = $options;

			// A read-only element must not post its value back. The disabled render used to emit a hidden input
			// carrying the element's own name, which was never read on save - readelements.php only picks up a
			// de_ value when the matching decue_ cue is present, and the cue is deliberately suppressed for
			// disabled elements (see elementrenderer.php). So it did nothing except put a control into the DOM
			// under the element's name, which made '[name^=...]' presence checks believe the element was there
			// to be interacted with - and validation javascript shaped for a real <select> then ran against an
			// <input>, where .options is undefined.
			if($selected) {
				if(is_array($selected)) {
					foreach($selected as $thisSelected) {
						$disabledOutputText[] = isset($options[$thisSelected]) ? $options[$thisSelected] : "";
					}
				} else {
					$disabledOutputText[] = $options[$selected];
				}
			}

			$renderedHoorvs = "";
			if(count((array) $hiddenOutOfRangeValuesToWrite) > 0) {
				foreach($hiddenOutOfRangeValuesToWrite as $hoorKey=>$hoorValue) {
					$thisHoorv = new xoopsFormHidden('formulize_hoorv_'.$element->getVar('ele_id').'_'.$hoorKey, $hoorValue);
					$renderedHoorvs .= $thisHoorv->render() . "\n";
					unset($thisHoorv);
				}
			}

			if($isDisabled) {
				$renderedElement = implode(", ", $disabledOutputText);
			} elseif($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 1) {
				// autocomplete construction: make sure that $renderedElement is the final output of this chunk of code
				// write the possible values to a cached file so we can look them up easily when we need them,
				//don't want to actually send them to the browser, since it could be huge,
				//but don't want to replicate all the logic that has already gathered the values for us, each time there's an ajax request
				$cachedLinkedOptionsFileName = "formulize_Options_".formulize_uniqueId(); // also a variable name in the file, and formulize_quickselect.php refuses a name with a . in it
				formulize_scandirAndClean(XOOPS_ROOT_PATH."/cache/", "formulize_Options_");
				$the_values = array();
				foreach($options as $id => $text) {
					$the_values[$id] = undoAllHTMLChars(trans($text));
				}
				file_put_contents(XOOPS_ROOT_PATH."/cache/$cachedLinkedOptionsFileName",
					"<?php\n\$$cachedLinkedOptionsFileName = ".var_export($the_values, true).";\n");
				$defaultSelected = is_array($selected) ? $selected[0] : $selected;
				$defaultSelectedUser = $options[$defaultSelected];
				if(is_array($selected) AND $ele_value[ELE_VALUE_SELECT_MULTIPLE]) { // multiselect autocompletes work differently, send all values
					$defaultSelected = $selected;
					$defaultSelectedUser = array();
					foreach($selected as $thisSel) {
						$defaultSelectedUser[$thisSel] = $options[$thisSel];
					}
					natsort($defaultSelectedUser);
				}
				$defaultSelected = !is_array($defaultSelected) ? array($defaultSelected) : $defaultSelected;
				$defaultSelectedUser = !is_array($defaultSelectedUser) ? array($defaultSelectedUser) : $defaultSelectedUser;
				$renderedComboBox = $this->formulize_renderQuickSelect($markupName, $cachedLinkedOptionsFileName, $defaultSelected, $defaultSelectedUser, $ele_value[ELE_VALUE_SELECT_MULTIPLE], (isset($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETEALLOWSNEW]) ? $ele_value[ELE_VALUE_SELECT_AUTOCOMPLETEALLOWSNEW] : 0));
				$form_ele2 = new xoopsFormLabel($caption, $renderedComboBox, $markupName);
				$renderedElement = $form_ele2->render();
			} else { // normal element
				$renderedElement = $form_ele1->render();
			}

			// The out-of-range hidden values exist so that prepareDataForSaving() can map a posted ordinal back
			// to a value that is no longer in the option list. A read-only element posts no ordinal, and carries
			// no decue_ cue, so prepareDataForSaving() is never called for it - nothing would ever read these.
			// Like the value itself, they are left out rather than posted back for no reason.
			$form_ele = new XoopsFormLabel(
				$caption,
				"<nobr>$renderedElement</nobr>\n".($isDisabled ? "" : $renderedHoorvs."\n"),
				$markupName
			);

		} // end of if we have a link on our hands. -- jwe 7/29/04

		return $form_ele;
	}

	/**
	 * Emit the autocomplete component's UI strings for the browser, once per page.
	 *
	 * The component's behaviour (the chip markup and the removal confirmation
	 * prompt) lives in modules/formulize/include/js/autocomplete.js so that it is
	 * the same in every theme. That file has English fallbacks; this puts the
	 * site's own language file in front of them.
	 *
	 * @return string A <script> block, or an empty string if already emitted.
	 */
	static function autocompleteLanguageJavascript() {
		if(!empty($GLOBALS['formulizeAutocompleteLangOutput'])) {
			return '';
		}
		$GLOBALS['formulizeAutocompleteLangOutput'] = true;
		$lang = array(
			'remove'                => _formulize_AUTOCOMPLETE_REMOVE,
			'removeItem'            => _formulize_AUTOCOMPLETE_REMOVE_ITEM,
			'confirmMessage'        => _formulize_AUTOCOMPLETE_CONFIRM_MESSAGE,
			'confirmMessageGeneric' => _formulize_AUTOCOMPLETE_CONFIRM_MESSAGE_GENERIC,
			'newEntryNotSelected'   => _formulize_AUTOCOMPLETE_NEW_ENTRY_NOT_SELECTED,
		);
		return "<script type='text/javascript'>window.formulizeAutocompleteLang = ".json_encode($lang).";</script>\n";
	}

	// $thumbnails has the URLs of the images that go with the options, as arrays, with the option values as the keys
	// $newEntryForm is what getNewEntryFormSettings() returns. It's needed when $allow_new_values is 2.
	function formulize_renderQuickSelect($markupName, $cachedLinkedOptionsFilename, $default_value, $default_value_user, $multiple = 0, $allow_new_values = 0, $thumbnails = array(), $newEntryForm = false) {

		$output = self::autocompleteLanguageJavascript();
		$multiple = $multiple ? 1 : 0; // it's written into the script below, where nothing at all would be a syntax error

		if($multiple) {
			global $easiestml_lang;
			$selectedValues = $default_value_user;
			$default_value_user = '';
			$frenchSpace = $easiestml_lang == 'fr' ? '&nbsp;' : '';
			$multipleClass = 'formulize_autocomplete_multiple';
		} else {
			$selectedValues = '';
			$default_value_user = isset($default_value_user[key($default_value_user)]) ? $default_value_user[key($default_value_user)] : '';
			$multipleClass = '';
		}

		// put markup for autocomplete boxes here
		$output .= "<div class=\"formulize_autocomplete\"><input type='text' class='formulize_autocomplete $multipleClass' name='".$markupName."_user' id = '".$markupName."_user' autocomplete='off' value='".str_replace("'", "&#039;", $default_value_user)."' aria-describedby='".$markupName."-help-text' /><img src='".XOOPS_URL."/modules/formulize/images/magnifying_glass.png' class='autocomplete-icon'></div>\n";
		if(!$multiple) {
			// the images for the chosen option. setAutocompleteValue() in include/js/autocomplete.js keeps this up to date.
			$output .= "<div id='".$markupName."_thumbnails' class='formulize-autocomplete-chosen-thumbnails'>".$this->linkedThumbnailsMarkup($thumbnails[$default_value[0] ?? ''] ?? array())."</div>\n";
		}
		$output .= "<div id='".$markupName."_defaults'>\n";
		if(!$multiple) {
				$output .= "<input type='hidden' name='".$markupName."' id = '".$markupName."' value='".(isset($default_value[0]) ? $default_value[0] : '')."' />\n";
		} else {
				$output .= "<input type='hidden' name='last_selected_".$markupName."' id = 'last_selected_".$markupName."' value='' />\n";
				foreach($default_value as $i=>$this_default_value) {
						if($this_default_value OR $this_default_value === 0) {
								$output .= "<input type='hidden' name='".$markupName."[]' jquerytag='".$markupName."' id='".$markupName."_".$i."' target='".str_replace("'", "&#039;", $i)."' value='".str_replace("'", "&#039;", $this_default_value)."' />\n";
						}
				}
		}
		$output .= '</div>';
		if(is_array($selectedValues) OR $multiple) {
				$output .= '<div id="'.$markupName.'_formulize_autocomplete_selections" class="formulize_autocomplete_selections">';
				foreach($selectedValues as $id=>$value) {
						if($value OR $value === 0) {
								$escapedLabel = str_replace("'", "&#039;", $value);
								// Structure must match formulizeBuildAutocompleteChip() in include/js/autocomplete.js,
								// which builds the identical markup for values added after the page loads.
								$chipThumbnails = $this->linkedThumbnailsMarkup($thumbnails[$id] ?? array());
								$output .= "<p class='auto_multi auto_multi_".$markupName.($chipThumbnails ? " auto_multi_with_thumbnail" : "")."' target='".str_replace("'", "&#039;", $id)."'>".$chipThumbnails;
								$output .= "<span class='auto_multi_label'>".$escapedLabel."</span>";
								// str_replace not sprintf, so that a literal % in a label is harmless
								$output .= "<button type='button' class='auto_multi_remove' aria-label='".str_replace('%s', $escapedLabel, _formulize_AUTOCOMPLETE_REMOVE_ITEM)."' title='"._formulize_AUTOCOMPLETE_REMOVE."'>&times;</button>";
								$output .= "</p>\n";
						}
				}
				$output .= "</div>\n";
		}

		// jQuery code for make it work as autocomplete
		// need to wrap it in window.load because Chrome does unusual things with the DOM and makes it ready before it's populated with content!!  (so document.ready doesn't do the trick)
		// item 16 determines whether the list box allows new values to be entered

		// setup the autocomplete, and make it pass the value of the selected item into the hidden element
		// note reference to master jQuery not jq3 in order to cause the change event to affect the normal scope of javascript in the page. Very funky!
		$output .= "<script type='text/javascript'>

		function formulize_initializeAutocomplete".$markupName."() {
			";
			// if it's a single quickselect with an existing value, don't clear the initial value if the user just focuses and blurs
			if(!$multiple AND $default_value_user) {
					$output .= $markupName."_clearbox = false;\n";
			} else {
					// for all other quickselects, clear whatever the user might have typed, if it isn't a matching value to a valid option
					$output .= $markupName."_clearbox = true;\n";
			}
			$output .= "
			jQuery('#".$markupName."_user').keydown(function(event) {
				// has to be attached before the autocomplete, so it runs before jQuery UI handles the key
				formulizeAutocompleteIgnorePointerOnTab('".$markupName."', event);
			}).autocomplete({
				source: function(request, response) {
				var excludeCurrentSelection = jQuery('input[name=\"".$markupName."[]\"]').map(function () { return $(this).val(); }).get().join(',');
				jQuery.get('".XOOPS_URL."/modules/formulize/include/formulize_quickselect.php?cache=".$cachedLinkedOptionsFilename."&allow_new_values=".$allow_new_values."&term='+encodeURIComponent(request.term)+'&current='+encodeURIComponent(excludeCurrentSelection)+formulizePartialAutocompleteParameter('".$markupName."'), function(data) {
					response(formulizePrepareAutocompleteResults('".$markupName."', JSON.parse(data)));
				})},
				minLength: 1,
				delay: 0,
				select: function(event, ui) {
					event.preventDefault();
					if(ui.item.link) {
						// not an option, so keep what the user typed, and do what the link says
						setAutocompleteValue('".$markupName."', 'none', 0, ".$multiple.");
						if(ui.item.link.action == 'newEntry') {
							formulizeOpenNewAutocompleteEntry('".$markupName."', ".$multiple.", ".json_encode($newEntryForm, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS).");
						} else {
							formulizeShowPartialAutocompleteMatches('".$markupName."');
						}
					} else if(ui.item.value != 'none') {
						jQuery('#".$markupName."_user').val(ui.item.label.replace('"._formulize_NEW_VALUE."', ''));
						setAutocompleteValue('".$markupName."', ui.item.value, 1, ".$multiple.");
						".$markupName."_clearbox = false;
					} else {
						jQuery('#".$markupName."_user').val('');
						setAutocompleteValue('".$markupName."', ui.item.value, 1, ".$multiple.");
					}
				},
				focus: function( event, ui ) {
					event.preventDefault();
					if(formulizeAutocompleteFocusIsFromMouse('".$markupName."', event)) {
						return; // pointing at an option doesn't pick it
					}
					if(ui.item.value != 'none') {
						var itemLabel = ui.item.label;
						var itemLabelPrefix = itemLabel.substr(0, ".strlen(_formulize_NEW_VALUE).");
						if(itemLabelPrefix == '"._formulize_NEW_VALUE."') {
							itemLabel = itemLabel.substr(".strlen(_formulize_NEW_VALUE).");
						}
						jQuery('#".$markupName."_user').val(itemLabel);
						setAutocompleteValue('".$markupName."', ui.item.value, 0, ".$multiple.");
						".$markupName."_clearbox = false;
					} else {
						setAutocompleteValue('".$markupName."', ui.item.value, 0, ".$multiple.");
					}
				},
				search: function(event, ui) {
					".$markupName."_clearbox = true;";
					if($multiple) {
						// forget the value picked up for the previous text, so close can't add it under the new text
						$output .= "
					jQuery('#last_selected_".$markupName."').val('');";
					}
					$output .= "
				}";
				if($allow_new_values) {
					// if we allow new values and no option matches what the user typed, then the first response is a new value item to use by default, so mark that for saving right away without selection by user. Never when users fill in the whole entry, which has no such item. See formulize_quickselect.php
					$output .= ",
					response: function(event, ui) {
						if(ui.content.length > 0 && ui.content[0].useByDefault) {
							setAutocompleteValue('".$markupName."', ui.content[0].value, 0, ".$multiple.");
							".$markupName."_clearbox = false;
						}
					}";
				}
				if($multiple) {
					$output .= ",
					close: function(event, ui) {
						value = jQuery('#last_selected_".$markupName."').val();
						label = jQuery('#".$markupName."_user').val();
						label = label.replace('"._formulize_NEW_VALUE."', '');
						if(jQuery.trim(label) == '') {
							// the user erased what they typed, which closes the menu without a search
							jQuery('#last_selected_".$markupName."').val('');
						} else if(value != 'none' && (value || value === 0)) {
							formulizeAddMultiAutocompleteValue('".$markupName."', value, label);
						}
					}";
				}
			$output .= "
			}).blur(function() {
				if(".$markupName."_clearbox == true || jQuery('#".$markupName."_user').val() == '') {
					jQuery('#".$markupName."_user').val('');
					setAutocompleteValue('".$markupName."', 'none', 0, ".$multiple.");
				}
			});
		}

		formulize_initializeAutocomplete".$markupName."();
		jQuery(document).ready(function() { checkForChrome(); });
		";

		$output .= "\n</script>";

		return $output;
	}

	// a function that builds some SQL snippets that we use to properly scope queries related to ensuring the uniqueness of selections in linked selectboxes
	// uniquenessFlag is the ele_value[9] property of the element, that tells us how strict the uniqueness is (per user or per group or neither)
	// id_form is the id of the form where the data resides
	// groups is the list of groups we're using as the membership scope in this case (probably the user's groups, but might not be)
	function addEntryRestrictionSQL($uniquenessFlag, $id_form, $groups) {
		$sql = "";
		global $xoopsUser, $xoopsDB;
		switch($uniquenessFlag) {
			case 2:
				$sql .= " AND t4.`creation_uid` = ";
				$sql .= $xoopsUser ? $xoopsUser->getVar('uid') : 0;
				break;
			case 3:
				$gperm_handler = xoops_gethandler('groupperm');
				$groupsThatCanView = $gperm_handler->getGroupIds("view_form", $id_form, getFormulizeModId());
				$groupsToLimitBy = array_intersect($groups, $groupsThatCanView);
				$sql .= " AND EXISTS(SELECT 1 FROM ".$xoopsDB->prefix("formulize_entry_owner_groups")." AS t5 WHERE t5.groupid IN (".implode(", ",$groupsToLimitBy).") AND t5.fid=$id_form AND t5.entry_id=t4.entry_id) ";
				break;
		}
		return $sql;
	}

	// this method returns any custom validation code (javascript) that should figure out how to validate this element
	// 'myform' is a name enforced by convention that refers to the form where this element resides
	// use the adminCanMakeRequired property and alwaysValidateInputs property to control when/if this validation code is respected
	function generateValidationCode($caption, $markupName, $element, $entry_id=false) {
		$validationCode = array();
		$ele_value = $element->getVar('ele_value');
		$eltname = $markupName;
		$eltcaption = $caption;
		$eltmsg = empty($eltcaption) ? sprintf( _FORM_ENTER, $eltname ) : sprintf( _FORM_ENTER, strip_tags(htmlspecialchars_decode($eltcaption, ENT_QUOTES)));
		$eltmsg = str_replace('"', '\"', stripslashes( $eltmsg ) );
		if($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == 1) {// Has been edited in order to not allow the user to submit a form when "No match found" or "Choose an Option" is selected from the quickselect box.
			if($ele_value[ELE_VALUE_SELECT_MULTIPLE]) {
				$validationCode[] = "\nif ( window.document.getElementsByName('{$eltname}[]').length == 0 ) {\n window.alert(\"{$eltmsg}\");\n myform.{$eltname}_user.focus();\n return false;\n }\n";
			} else {
				$validationCode[] = "\nif ( myform.{$eltname}.value == '' || myform.{$eltname}.value == 'none'  ) {\n window.alert(\"{$eltmsg}\");\n myform.{$eltname}_user.focus();\n return false;\n }\n";
			}
		} elseif($ele_value[ELE_VALUE_SELECT_NUMROWS] == 1) {
			$validationCode[] = "\nif ( myform.{$eltname}.options[0].selected && myform.{$eltname}.options[0].value == 'none') {\n window.alert(\"{$eltmsg}\");\n myform.{$eltname}.focus();\n return false;\n }\n";
		} elseif($ele_value[ELE_VALUE_SELECT_NUMROWS] > 1) {
			$validationCode[] = "selection = false;\n";
			$validationCode[] = "\nfor(i=0;i<myform.{$eltname}.options.length;i++) {\n";
			$validationCode[] = "if(myform.{$eltname}.options[i].selected) {\n";
			$validationCode[] = "selection = true;\n";
			$validationCode[] = "}\n";
			$validationCode[] = "}\n";
			$validationCode[] = "if(selection == false) { window.alert(\"{$eltmsg}\");\n myform.{$eltname}.focus();\n return false;\n }\n";
		}
		return $validationCode;
	}

	/**
	 * Get the values for a new entry in a linked element's source form that come from the element's mapping settings: values from other elements in the
	 * form it's in, and literal values.
	 * @param object $element The linked element
	 * @param int|string $entry_id The entry the element is in, or 'new'
	 * @param array $submittedValues The values on the page for the entry the element is in, with the names of the form fields as the keys. If a value isn't here, the one saved in the entry is used.
	 * @return array The values, ready for the database, with the handles of the source form's elements as the keys
	 * @formulizeElement $element one
	 */
	private function getMappedSourceValues($element, $entry_id, $submittedValues) {
		$mappedValues = array();
		$ele_value = $element->getVar('ele_value');
		if($otherMappings = $ele_value[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS]) {
			foreach($otherMappings as $thisMapping) {
				$otherElementToWrite = _getElementObject($thisMapping['sourceForm']);
				$valueToPrep = '';
				if(is_numeric($thisMapping['thisForm'])) {
					if(!$mappingThisFormElement = _getElementObject($thisMapping['thisForm'])) {
						print 'Error: could not determine the element for mapping a new value. '.strip_tags(htmlspecialchars($thisMapping['thisForm'],ENT_QUOTES)).' is not a valid element reference. Please update the mapping settings in element '.$element->getVar('ele_id');
					}
					if(isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entry_id][$mappingThisFormElement->getVar('ele_handle')])) {
						$newValue = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entry_id][$mappingThisFormElement->getVar('ele_handle')];
					} else {
						$mappedFieldName = 'de_'.$element->getVar('id_form').'_'.$entry_id.'_'.$thisMapping['thisForm'];
						$valueToPrep = isset($submittedValues[$mappedFieldName]) ? $submittedValues[$mappedFieldName] : '';
						if($valueToPrep OR $valueToPrep === 0) {
							$newValue = prepDataForWrite($otherElementToWrite, $valueToPrep, $entry_id);
						} else {
							$thisElementDataHandler = new formulizeDataHandler($element->getVar('id_form'));
							$newValue = $thisElementDataHandler->getElementValueInEntry($entry_id, $thisMapping['thisForm']); // lookup the value if we couldn't get it out of POST
						}
					}
				} else {
					$newValue = $thisMapping['thisForm']; // literal mapping value instead of an element reference
				}
				$otherElementEleValue = $otherElementToWrite->getVar('ele_value');
				if($otherElementToWrite->isLinked AND !$otherElementEleValue[ELE_VALUE_SELECT_LINK_SNAPSHOT] AND !$valueToPrep AND $valueToPrep !== 0) {
					// if the field we're mapping to is linked, and we didn't find a value to prep in POST or GET, then we need to convert the literal value to the correct foreign key
					// UNLESS the two fields are both linked and pointing to the same source, then we can use the value we've got right now, which will be the foreign key
					// OR if the element is two links from the same source at the other, then we need 'newvalue' to be not the value we have deduced at this point, but the value in the DB in that intermediate form, so we write a foreign key to the correct source to the other element
					$thisFormMappingElementLinkProperties = false;
					$linkProperties = false;
					$linkToLinkProperties = false;
					$thisFormMappingElement = _getElementObject($thisMapping['thisForm']);
					if($thisFormMappingElement->isLinked) {
							$thisFormMappingElementEleValue = $thisFormMappingElement->getVar('ele_value');
							$thisFormMappingElementLinkProperties = formulize_linkedSourceParts($thisFormMappingElementEleValue[ELE_VALUE_SELECT_OPTIONS]); // returns array, first key is form id we're linked to, second key is element we're linked to
							// and now go figure out if there's a second level link and we'll use that foreign key instead if the other element links directly there
							if($linkToLinkElement = _getElementObject($thisFormMappingElementLinkProperties[1])) {
								if($linkToLinkElement->isLinked) {
									$linkToLinkEleValue = $linkToLinkElement->getVar('ele_value');
									$linkToLinkProperties = formulize_linkedSourceParts($linkToLinkEleValue[ELE_VALUE_SELECT_OPTIONS]);
								}
							}
					}
					$linkProperties = formulize_linkedSourceParts($otherElementEleValue[ELE_VALUE_SELECT_OPTIONS]); // returns array, first key is form id we're linked to, second key is element we're linked to
					// check what we're supposed to do...use the value we have, lookup the linktolink value, or lookup the value in the source of the other form, based on the value we have
					if($element->isLinked AND $linkProperties[0] == $thisFormMappingElementLinkProperties[0]) {
						// two fields are pointing to the same source, so use the value we have...redundant but captured here for readability
						$newValue = $newValue;
					} elseif($element->isLinked AND $linkToLinkElement AND $linkToLinkElement->isLinked AND $linkProperties[0] == $linkToLinkProperties[0]) {
						// the starting field is linked to an element, that is linked to the same source as the other element, so lookup the value of newvalue in that second form....and we should somehow make this all recursive, right???
						$linkToLinkDataHandler = new formulizeDataHandler($linkToLinkProperties[0]);
						$newValue = $linkToLinkDataHandler->findFirstEntryWithValue($linkToLinkProperties[1], $newValue);
					} else {
						$linkDataHandler = new formulizeDataHandler($linkProperties[0]);
						$newValue = $linkDataHandler->findFirstEntryWithValue($linkProperties[1], $newValue);
					}
				}
				$mappedValues[$otherElementToWrite->getVar('ele_handle')] = $newValue;
			}
		}
		return $mappedValues;
	}

	/**
	 * When users fill in the whole entry for a new value, work out what the autocomplete box's script needs to open the form
	 * @param object $element The linked element
	 * @param int|string $entry_id The entry the element is in, or 'new'
	 * @return array|bool False if users can't be shown the form, because the element isn't set to do this, or this user can't add an entry to the source form. Otherwise an array:
	 *   elementId and entryId - the element, and the entry it's in
	 *   fid and sid - the source form, and the screen to show it in. sid is 0 for the form's default screen.
	 *   mappedFields - the names of the form fields that have values to send along, because the element's mapping settings use them
	 *   optionUrl - where to ask for the option for the new entry, once it's saved
	 * @formulizeElement $element one
	 */
	function getNewEntryFormSettings($element, $entry_id) {
		global $xoopsUser;
		$ele_value = $element->getVar('ele_value');
		if(!$element->isLinked OR intval($ele_value[ELE_VALUE_SELECT_AUTOCOMPLETEALLOWSNEW] ?? 0) !== 2) {
			return false;
		}
		$sourceFid = intval(formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS])[0]);
		$uid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;
		if(!$sourceFid OR !formulizePermHandler::user_can_edit_entry($sourceFid, $uid, 'new')) {
			return false;
		}
		// when people can only have one entry, the form shows the entry they have, so it can't be used to add another
		$single = getSingle($sourceFid, $uid, $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS));
		if($single['flag'] AND $single['entry']) {
			return false;
		}
		$mappedFields = array();
		foreach((array) ($ele_value[ELE_VALUE_SELECT_LINK_SOURCEMAPPINGS] ?? array()) as $thisMapping) {
			if(is_numeric($thisMapping['thisForm'])) {
				$mappedFields[] = 'de_'.$element->getVar('id_form').'_'.$entry_id.'_'.$thisMapping['thisForm'];
			}
		}
		$sid = intval($ele_value[ELE_VALUE_SELECT_LINK_NEWENTRYSCREEN] ?? 0);
		return array(
			'elementId' => intval($element->getVar('ele_id')),
			'entryId' => $entry_id,
			'fid' => $sourceFid,
			'sid' => array_key_exists($sid, self::getNewEntryScreenOptions($sourceFid)) ? $sid : 0, // the screen could have been deleted
			'mappedFields' => $mappedFields,
			'optionUrl' => XOOPS_URL."/modules/formulize/formulize_xhr_responder.php?op=get_linked_option&uid=".$uid."&elementId=".intval($element->getVar('ele_id'))
		);
	}

	/**
	 * Get the screens that users could fill in a new entry with
	 * @param int $fid The form
	 * @return array The titles of the form screens, with the screen ids as the keys. The first one is 0, for the form's default screen.
	 */
	static function getNewEntryScreenOptions($fid) {
		$screens = array(0 => _AM_ELE_NEWVALUES_DEFAULT_SCREEN);
		$screen_handler = xoops_getmodulehandler('screen', 'formulize');
		foreach($screen_handler->getScreensForForm($fid) as $sid => $screen) {
			if(in_array($screen->getVar('type'), array('multiPage', 'form'))) {
				$screens[$sid] = $screen->getVar('title');
			}
		}
		return $screens;
	}

	/**
	 * Get the values that the form for a new entry starts with, when a user is filling in the whole entry for a new value: what they typed in the
	 * autocomplete box, and any values that the element's mapping settings give the new entry
	 * @param object $element The linked element
	 * @param int|string $entry_id The entry the element is in, or 'new'
	 * @param string $typedText What the user typed
	 * @param array $submittedValues The values on the page for the entry the element is in, with the names of the form fields as the keys
	 * @return array The values, ready for the database, with the handles of the source form's elements as the keys
	 * @formulizeElement $element one
	 */
	function getStartingValuesForNewEntry($element, $entry_id, $typedText, $submittedValues) {
		// Preparing a new value for the database saves it as an entry of its own, and nothing should be saved until the user saves the form.
		// So a new value in another autocomplete can't be mapped until the entry it's in is saved.
		foreach($submittedValues as $key => $value) {
			$submittedValues[$key] = is_array($value)
				? array_values(array_filter($value, function($oneValue) { return !formulize_hasNewValueToken($oneValue); }))
				: (formulize_hasNewValueToken($value) ? '' : $value);
		}
		$ele_value = $element->getVar('ele_value');
		$sourceHandle = formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS])[1];
		return array($sourceHandle => $typedText) + $this->getMappedSourceValues($element, $entry_id, $submittedValues);
	}

	/**
	 * Work out which of the source form's elements make up the text of a linked element's options in the form
	 * @param array $ele_value The linked element's settings
	 * @param object $sourceFormObject The source form
	 * @return array The handles of the elements, numbered from 0
	 */
	private function getLinkedColumnsForForm($ele_value, $sourceFormObject) {
		// if no extra elements are selected for display as a form element, then display the linked element
		$linked_columns = array();
		if (formulize_altColumnsAreInEffect($ele_value[ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS] ?? null)) {
			$linked_columns = convertElementIdsToElementHandles($ele_value[ELE_VALUE_SELECT_LINK_ALTFORMELEMENTS], $sourceFormObject->getVar('id_form'));
			// remove empty entries, which can happen if an element referenced here no longer exists, and reindex, because the columns are read back positionally when the options are gathered
			$linked_columns = array_values(array_filter($linked_columns));
		}
		if (empty($linked_columns)) {
			$linked_columns = array(formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS])[1]); // no alternate columns are in effect, or none of the ones that are still exist, so display the linked element's own source column
		}
		return $linked_columns;
	}

	/**
	 * Work out the text, and the files, of one linked option, from its entry in the source form
	 * @param array $row The entry id, and then the entry's value for each of the columns
	 * @param array $linked_columns The handles of the elements that make up the text, from getLinkedColumnsForForm()
	 * @param array $linkedColumnsStoreHtml Whether each of the columns stores HTML
	 * @param array $linkedFileElements The file upload elements among the columns, from fileUploadElementsFromHandles()
	 * @return array Two items: the values that make up the text, which aren't escaped, and the files, which is null when there are none, or an array with the thumbnails and names of the images
	 */
	private function readLinkedOption($row, $linked_columns, $linkedColumnsStoreHtml, $linkedFileElements) {
		$linked_column_values = array();
		$files = null;
		foreach($linked_columns as $i => $linked_column) {
			$linked_value = '';
			$rowValue = $row[$i + 1];
			if(isset($linkedFileElements[$linked_column])) {
				$fileUploadHandler = xoops_getmodulehandler('fileUploadElement', 'formulize');
				$linkedFile = $fileUploadHandler->getFileForLinkedOption($linkedFileElements[$linked_column], $row[0], $rowValue);
				if($linkedFile['isFile'] AND $files === null) {
					$files = array('thumbnails' => array(), 'names' => array());
				}
				if($linkedFile['thumbnail']) {
					$files['thumbnails'][] = $linkedFile['thumbnail'];
					$files['names'][] = $linkedFile['name'];
				} else {
					$linked_value = $linkedFile['name'];
				}
			} elseif ($rowValue !== "") {
				$linked_value = prepvalues($rowValue, $linked_column, $row[0]);
				$linked_value = (is_array($linked_value) AND isset($linked_value[0])) ? $linked_value[0] : null;
			}
			if(!empty($linkedColumnsStoreHtml[$i]) AND is_string($linked_value)) {
				$linked_value = strip_tags(undoAllHTMLChars($linked_value));
			}
			if($linked_value != '' OR is_numeric($linked_value)) {
				$linked_column_values[] = $linked_value;
			}
		}
		if(count($linked_column_values) == 0 AND !empty($files['names'])) {
			// there are only images, so their names have to be the text
			$linked_column_values = $files['names'];
			$files['names'] = array();
		}
		return array($linked_column_values, $files);
	}

	/**
	 * Get the option for one entry in the source form, as an autocomplete box would have it if the page were loaded again.
	 * For selecting an entry that was made after the page was loaded. Check that the user can see the entry first.
	 * @param object $element The linked element
	 * @param int $sourceEntryId The entry in the source form
	 * @return array|bool The option's value, label, and thumbnails if there are any, or false if there's no such entry, or it has no text
	 * @formulizeElement $element one
	 */
	function getLinkedOption($element, $sourceEntryId) {
		global $xoopsDB;
		$ele_value = $element->getVar('ele_value');
		$isSnapshot = !empty($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT]);
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$sourceFormObject = $form_handler->get(formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS])[0])) {
			return false;
		}
		$linked_columns = $this->getLinkedColumnsForForm($ele_value, $sourceFormObject);
		$select_column = implode(", ", array_map(function($linkedColumn) { return formulize_fieldValueSQL($linkedColumn, 't1'); }, $linked_columns));
		$result = $xoopsDB->query("SELECT t1.entry_id, $select_column FROM ".$xoopsDB->prefix("formulize_".$sourceFormObject->getVar('form_handle'))." AS t1 WHERE t1.entry_id = ".intval($sourceEntryId));
		if(!$result OR !$row = $xoopsDB->fetchRow($result)) {
			return false;
		}
		list($values, $files) = $this->readLinkedOption($row, $linked_columns, array_map('formulize_elementStoresHtml', $linked_columns), $isSnapshot ? array() : $this->fileUploadElementsFromHandles($linked_columns));
		if(count($values) == 0) {
			return false;
		}
		$text = implode(" | ", $values);
		$option = array('value' => $isSnapshot ? $text : (string) $row[0], 'label' => undoAllHTMLChars(trans($text)));
		if(!empty($files['thumbnails'])) {
			$option['thumbnails'] = $files['thumbnails'];
		}
		return $option;
	}

	// this method will read what the user submitted, and package it up however we want for insertion into the form's datatable
	// You can return null to cause a null value to be saved in the database
	// $value is what the user submitted
	// $element is the element object
	// $entry_id is the ID number of the entry that this data is being saved into. Can be "new", or null in the event of a subformblank entry being saved.
	// $subformBlankCounter is the counter for the subform blank entries, if applicable
	function prepareDataForSaving($value, $element, $entry_id=null, $subformBlankCounter=null) {

		global $myts;
		$ele_value = $element->getVar('ele_value');
		$ele_id = $element->getVar('ele_id');
		$originalValue = $value;

		if ($ele_value[ELE_VALUE_SELECT_NUMROWS] == 1 AND $value == "none") { // none is the flag for the "Choose an option" default value
			return null; // this flag is used to terminate processing of this value
		}

		$checkForNewValues = !is_array($value) ? array($value) : $value;
		$newWrittenValues = array();
		foreach($checkForNewValues as $candidateNewValue) {
			if (!$ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT] AND formulize_hasNewValueToken($candidateNewValue)) {
				// need to add a new entry to the underlying source form if this is a link
				// need to add an option to the option list for the element list, if this is not a link.
				// This writes straight away, so it must only happen when the entry is saved. The conditional element requests take new values out before they get here.
				$newValue = substr($candidateNewValue, 9);

				// if the element is linked...
				if ($element->isLinked) {
					$boxproperties = formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS]);
					$sourceHandle = $boxproperties[1];
					$needToWriteEntry = false;
					$dataArrayToWrite[$sourceHandle] = $newValue;
					if($newValue !== '') {
						$needToWriteEntry = true;
					}
					$sourceFormObject = _getElementObject($sourceHandle);

					// add any mapped values to the data we're going to write
					// get other seed values passed from the form if we're making a new entry
					foreach($this->getMappedSourceValues($element, $entry_id, $_POST) as $mappedHandle=>$mappedValue) {
						$dataArrayToWrite[$mappedHandle] = $mappedValue;
						if($mappedValue !== '') {
							$needToWriteEntry = true;
						}
					}

					// write new value to the source form if necessary...
					if($needToWriteEntry) {
						// check if the new value plus all mappings, is actually new, and if so, write it. If we find something that matches, don't write it, use that entry id instead.
						$dataHandler = new formulizeDataHandler($boxproperties[0]); // 0 key is the source fid
						if(!$newEntryId = $dataHandler->findFirstEntryWithAllValues($dataArrayToWrite)) { // check if this value has been written already, if so, use that ID
							if($newEntryId = formulize_writeEntry($dataArrayToWrite)) {
								formulize_updateDerivedValues($newEntryId, $sourceFormObject->getVar('id_form'));
							}
						}
						$newWrittenValues[] = $newEntryId;
					}

				// not a linked element...
				} else {
					// What the user typed becomes one of the element's options, and lists show an option as an
					// admin wrote it (see valueIsAdminAuthored()). So no tags can be left in it at any level of
					// encoding. Escaping alone is not enough: the Options tab decodes one level each time the
					// element is saved there, so encoded tags would turn into markup after a save or two.
					$newValue = htmlspecialchars(strip_tags(undoAllHTMLChars($newValue)));
					if(trim($newValue) !== '') { // nothing is left if all they typed was tags
						if(!is_array($ele_value[ELE_VALUE_SELECT_OPTIONS]) OR !isset($ele_value[ELE_VALUE_SELECT_OPTIONS][$newValue])) {
							$ele_value[ELE_VALUE_SELECT_OPTIONS][$newValue] = 0; // create new key in ele_value[2] for this new option, set to 0 to indicate it's not selected by default in new entries
							$element->setVar('ele_value', $ele_value);
							$this->insert($element);
						}
						$allValues = array_keys($ele_value[ELE_VALUE_SELECT_OPTIONS]);
						$selectedKey = array_search($newValue, $allValues); // value to write is the number representing the position in the array of the key that is the text value the user made
						$selectedKey = $element->canHaveMultipleValues ? $selectedKey : $selectedKey + 1; // because we add one to the key when evaluating against single option elements below and these thigns need to line up!! YUCK
						$newWrittenValues[] = $selectedKey;
					}
				}

				// remove the candidate value from the original $value so we don't have a duplicate when trying to sort it out later
				if(is_array($value)) {
					unset($value[array_search($candidateNewValue,$value)]);
				} else {
					$value = '';
				}
			}
		}

		// need to update $value with any newly written values, so they can be processed properly below
		foreach($newWrittenValues as $thisNewValue) {
			if(is_array($value)) {
				$value[] = $thisNewValue;
			} else {
				if(count((array) $newWrittenValues)>1) {
					print "ERROR: more than one new value created in a selectbox, when the selectbox does not allow multiple values. Check the settings of element '".$element->getVar('ele_caption')."'.";
				}
				$value = $thisNewValue;
				$originalValue = $thisNewValue; // update original for handling out of range stuff later
			}
		}
		if(!empty($newWrittenValues) AND !is_array($value) AND count((array) $newWrittenValues)>1) {
			$originalValue = $value; // update original for handling out of range stuff later
		}

		// section to handle linked select boxes differently from others
		// first, snapshots just take the literal value passed, and that is that
		if($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT]) {
			$valuesToWrite = is_array($value) ? $value : array($value);
			foreach($valuesToWrite as $i=>$thisValueToWrite) {
				if(formulize_hasNewValueToken($thisValueToWrite)) {
					$valuesToWrite[$i] = substr($thisValueToWrite, 9);
				}
			}
			$value = implode("*=+*:",$valuesToWrite);
			$value = strstr($value, "*=+*:") ? "*=+*:".$value : $value; // stick the multiple value indicator on the beginning if there are multiple values. Otherwise, take the value as is.

		// if we've got a formlink, then handle it here
		} elseif (!$ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT] AND $element->isLinked) {
			if (is_array($value)) {
				$startWhatWasSelected = true;
				$newValue = "";
				foreach ($value as $whatwasselected) {
					if (!is_numeric($whatwasselected)) {
						continue;
					}
					if ($startWhatWasSelected) {
						$newValue = ",";
						$startWhatWasSelected = false;
					}
					$newValue .= $whatwasselected.",";
				}
				$value = $newValue;
			} elseif (is_numeric($value)) {
				$value = $value;
			} else {
				$value = "";
			}

		// not a linked element...
		} else {

			// The following code block is a replacement for the previous method for reading a select box which didn't work reliably -- jwe 7/26/04
			if(!is_array($ele_value[ELE_VALUE_SELECT_OPTIONS])) {
				$ele_value[ELE_VALUE_SELECT_OPTIONS] = array();
				error_log('Formulize error: attempted to save data to selectbox that has no options (element id '.$ele_id.'). In prepDataForWrite function (modules/formulize/include/functions.php)');
			}

			// if we've got a names list....
			$temparraykeys = array_keys($ele_value[ELE_VALUE_SELECT_OPTIONS]);
			// ADDED June 18 2005 to handle pulling in usernames for the user's group(s) -- updated for real live use September 6 2006
			if ($temparraykeys[0] === "{FULLNAMES}" OR $temparraykeys[0] === "{USERNAMES}") {
				if (is_array($value)) {
					$newValue = "";
					foreach ($value as $auid) {
						$newValue .= "*=+*:" . $auid;
					}
					$value = $newValue;
				} else {
					$value = $value;
				}

			// regular element...
			} else {

				// THIS REALLY OLD CODE IS HARD TO READ. HERE'S A GLOSS
				// ele_value[2] (ELE_VALUE_SELECT_OPTIONS) is all the options that make up this element.  The values passed back from the form will be numbers indicating which value was selected.  First value is 0 for a multi-selection box, and 1 for a single selection box.
				// Subsequent values are one number higher and so on all the way to the end.  Five values in a multiple selection box, the numbers are 0, 1, 2, 3, 4.
				// masterentlistjwe and entrycounterjwe will be the same!!  There's these array_keys calls here, which result basically in a list of numbers being created, keysPassedBack, and that list is going to start at 0 and go up to whatever the last value is.  It always starts at zero, even if the list is a single selection list.  entrycounterjwe will also always start at zero.
				// After that, we basically just loop through all the possible places, 0 through n, that the user might have selected, and we check if they did.
				// The check lines are if ($whattheuserselected == $masterentlistjwe) and $value == ($masterentlistjwe+1). note the +1 to make this work for single selection boxes where the numbers start at 1 instead of 0.
				// This is all further complicated by the fact that we're grabbing values from $entriesPassedBack, which is just the list of options in the form, so that we can populate the ultimate $value that is going to be written to the database.
				$entriesPassedBack = array_keys($ele_value[ELE_VALUE_SELECT_OPTIONS]);
				$keysPassedBack = array_keys($entriesPassedBack);
				$entrycounterjwe = 0;
				$numberOfSelectionsFound = 0;
				$newValue = "";
				foreach ($keysPassedBack as $masterentlistjwe) {
					if (is_array($value)) {
						if (in_array($masterentlistjwe, $value)) {
							$entriesPassedBack[$entrycounterjwe] = $myts->htmlSpecialChars($entriesPassedBack[$entrycounterjwe]);
							$newValue .= "*=+*:" . $entriesPassedBack[$entrycounterjwe];
							$numberOfSelectionsFound++;
						}
						$entrycounterjwe++;
					} else {
						// plus 1 because single entry select boxes start their option lists at 1.
						if ($value == ($masterentlistjwe+1)) {
							$entriesPassedBack[$entrycounterjwe] = $myts->htmlSpecialChars($entriesPassedBack[$entrycounterjwe]);
							$newValue = $entriesPassedBack[$entrycounterjwe];
						}
						$entrycounterjwe++;
					}
				}
				$value = $newValue;

				// handle out of range values that are in the DB, added March 2 2008 by jwe
				if (is_array($originalValue)) {
					// if a value was received that was out of range. in this case we are assuming that if there are more values passed back than selections found in the valid options for the element, then there are out-of-range values we want to preserve
					while ($numberOfSelectionsFound < count((array) $originalValue) AND $entrycounterjwe < 1000) {
						// keep looking for more values. get them out of the hiddenOutOfRange info
						if (in_array($entrycounterjwe, $originalValue)) {
							$value = $value.'*=+*:'.$myts->htmlSpecialChars($_POST['formulize_hoorv_'.$ele_id.'_'.$entrycounterjwe]);
							$numberOfSelectionsFound++;
						}
						$entrycounterjwe++;
					}
				} else {
					// if a value was received that was out of range. added by jwe March 2 2008 (note that unlike with radio buttons, we need to check only for greater than, due to the +1 (starting at 1) that happens with single option selectboxes
					if ($originalValue > $entrycounterjwe) {
						// get the out of range value from the hidden values that were passed back
						$value = $myts->htmlSpecialChars($_POST['formulize_hoorv_'.$ele_id.'_'.$originalValue]);
					}
				}
			}
		} // end of if that checks for a linked select box.
		return $value;
	}

	// this method will handle any final actions that have to happen after data has been saved
	// this is typically required for modifications to new entries, after the entry ID has been assigned, because before now, the entry ID will have been "new"
	// value is the value that was just saved
	// element_id is the id of the element that just had data saved
	// entry_id is the entry id that was just saved
	// ALSO, $GLOBALS['formulize_afterSavingLogicRequired']['elementId'] = type , must be declared in the prepareDataForSaving step if further action is required now -- see fileUploadElement.php for an example
	function afterSavingLogic($value, $element_id, $entry_id) {
	}

	// this method will prepare a raw data value from the database, to be included in a dataset when formulize generates a list of entries or the getData API call is made
	// in the standard elements, this particular step is where multivalue elements, like checkboxes, get converted from a string that comes out of the database, into an array, for example
	// $value is the raw value that has been found in the database
	// $handle is the element handle for the field that we're retrieving this for
	// $entry_id is the entry id of the entry in the form that we're retrieving this for
	function prepareDataForDataset($value, $handle, $entry_id) {
		return applyReadableValueTransformations($value, $handle, $entry_id);
	}

	// this method will take a text value that the user has specified at some point, and convert it to a value that will work for comparing with values in the database.  This is used primarily for preparing user submitted text values for saving in the database, or for comparing to values in the database, such as when users search for things.  The typical user submitted values would be coming from a condition form (ie: fieldX = [term the user typed in]) or other situation where the user types in a value that needs to interact with the database.
	// it is only necessary to do special logic here if the values stored in the database do not match what users would be typing, ie: you're using coded numbers in the database, but displaying text on screen to users
	// this would be where a Yes value would be converted to a 1, for example, in the case of a yes/no element, since 1 is how yes is represented in the database for that element type
	// $partialMatch is used to indicate if we should search the values for partial string matches, like On matching Ontario.  This happens in the gatherDataset function when processing filter terms (ie: searches typed by users in a list of entries)
	// if $partialMatch is true, then an array may be returned, since there may be more than one matching value, otherwise a single value should be returned.
	// if literal text that users type can be used as is to interact with the database, simply return the $value
	// LINKED ELEMENTS AND UITEXT ARE RESOLVED PRIOR TO THIS METHOD BEING CALLED
	function prepareLiteralTextForDB($value, $element, $partialMatch=false) {

		// if this is a user list, we may need to convert from string to uid
		// the element class is what knows if its options are users - a custom type that extends one of the user
		// list types is a user list too, and its class name will not contain anything we could test for
		$elementProperties = (is_object($element) AND is_a($element, 'formulizeElement')) ? $element : $this->create();
		if($elementProperties->isUserList) {
			// if $value is not numeric, search the users table for a match on uname, taking $partialMatch into account
			if(!is_numeric($value) AND $value !== '') {
				global $xoopsDB;
				$sql = "SELECT uid FROM ".$xoopsDB->prefix("users")." WHERE ";
				if($partialMatch) {
					$sql .= "uname LIKE '%".formulize_db_escape($value)."%' OR login_name LIKE '%".formulize_db_escape($value)."%'";
				} else {
					$sql .= "uname='".formulize_db_escape($value)."' OR login_name='".formulize_db_escape($value)."'";
				}
				$result = $xoopsDB->query($sql);
				$uids = array();
				while($row = $xoopsDB->fetchArray($result)) {
					$uids[] = $row['uid'];
				}
				if($partialMatch) {
					return $uids;
				} else {
					return isset($uids[0]) ? $uids[0] : 0;
				}
			}
		}

		$ele_value = $element->getVar('ele_value');
		return ($element->isLinked == false AND $ele_value[ELE_VALUE_SELECT_AUTOCOMPLETE] == false)  ? convertStringToUseSpecialCharsToMatchDB($value) : $value;
	}

	// this method will format a dataset value for display on screen when a list of entries is prepared
	// for standard elements, this step is where linked selectboxes potentially become clickable or not, among other things
	// Set certain properties in this function, to control whether the output will be sent through a "make clickable" function afterwards, sent through an HTML character filter (a security precaution), and trimmed to a certain length with ... appended.
	// Whether this element renders its value as a clickable link in a list. This is CONFIG (from
	// ele_value) - the same for every entry - so it is safe to read here and again in composeMarkupForList.
	// The two link modes are: a link into the source form of a linked selectbox, or a link to the user
	// info page for a {USERNAMES}/{FULLNAMES} list.
	protected function isClickableInList($ele_value) {
		if(!isset($ele_value[ELE_VALUE_SELECT_LINK_CLICKABLEINLIST]) OR $ele_value[ELE_VALUE_SELECT_LINK_CLICKABLEINLIST] != 1) {
			return false;
		}
		$linkedClickable = (is_string($ele_value[ELE_VALUE_SELECT_OPTIONS]) AND strstr($ele_value[ELE_VALUE_SELECT_OPTIONS], "#*=:*"));
		$userClickable = (isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{USERNAMES}']) OR isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{FULLNAMES}']));
		return ($linkedClickable OR $userClickable);
	}

	function formatDataForList($value, $handle="", $entry_id=0, $textWidth=100) {
		$element = $this->get($handle);
		$ele_value = $element->getVar('ele_value');
		// a select value is plain text and gets HTML-escaped by the canonical path, unless it comes from a
		// source element that stores HTML, and then it is purified. Set both on every call, the handler is shared.
		$this->dataIsHtml = $this->alwaysFilterHtml = $this->linkedSourceStoresHtml($element);

		if($this->isClickableInList($ele_value)) {
			// composeMarkupForList builds the <a> from the (escaped) value plus a per-entry lookup, and
			// truncates its own display text. Turn off the parent's clickable + truncation so it does not
			// linkify or cut the markup we build (which would sever the <a>).
			$this->clickable = false;
			$this->length = 0;
		} else {
			$this->clickable = !$this->dataIsHtml; // markup is never made clickable, it can hold links of its own
			$this->length = $textWidth;
			if($this->linkedFileElementsInLists($element)) {
				// composeMarkupForList adds thumbnails, and links to files, so it does the truncating and linking of the text
				$this->clickable = false;
				$this->length = 0;
			}
			// legacy UI-text swap (non-clickable path only, as before)
			if($element->getVar('ele_uitextshow')) {
				$value = formulize_handleRandomAndDateText(formulize_swapUIText($value, $element->getVar('ele_uitext')));
			}
		}
		// Always through the canonical path: the value is escaped there, then handed to composeMarkupForList.
		return parent::formatDataForList($value, $handle, $entry_id, $textWidth);
	}

	// Wrap a clickable-in-list select value in its link. $value is ALREADY escaped; $rawValue is the raw
	// value, used only for the DB lookups (never output). The per-entry id lookup lives here - with the
	// counter/caches as function-statics keyed by entry - so no entry-specific state is stored on the
	// (singleton) handler between formatDataForList() and here.
	function composeMarkupForList($value, $handle="", $entry_id=0, $rawValue=null, $textWidth=100) {
		global $xoopsDB;
		$element = $this->get($handle);
		$ele_value = $element->getVar('ele_value');
		$showsFiles = count($this->linkedFileElementsInLists($element)) > 0;
		if(!$this->isClickableInList($ele_value)) {
			if($showsFiles) {
				return $this->composeLinkedFiles($value, $element, $this->treatDataAsHtml() ? 0 : $textWidth);
			}
			return $value; // not a clickable-in-list element - leave the escaped value as-is
		}
		$rawValue = (string) $rawValue;
		// $value is already escaped or purified. Truncate the visible text, unless it's markup, which cutting would break
		$displayText = $this->treatDataAsHtml() ? trans($value) : printSmart(trans($value), $textWidth);
		if($showsFiles) {
			$displayText = $this->composeLinkedFiles($value, $element, $this->treatDataAsHtml() ? 0 : $textWidth, makeLinks: false);
		}

		// --- link into the source form of a linked selectbox ---
		if($element->isLinked) {
			$boxproperties = formulize_linkedSourceParts($ele_value[ELE_VALUE_SELECT_OPTIONS]);
			$target_fid = intval($boxproperties[0]);
			if(!security_check($target_fid)) {
				return $displayText; // no access to the target form -> plain text, no link
			}
			$fid = $element->getVar('fid');
			// If multiple sub-entries are being formatted in a list, the value in the DB could be a comma
			// separated list of foreign keys, but for each sub-entry we want one specific key. The counter
			// tracks which one we are on across successive calls for the same entry.
			static $cachedQueryResults = array();
			static $multiValueCounter = array();
			if(!isset($multiValueCounter[$entry_id])) {
				$multiValueCounter[$entry_id] = 0;
			} else {
				$multiValueCounter[$entry_id]++;
			}
			if(isset($cachedQueryResults[$boxproperties[0]][$boxproperties[1]][$entry_id][$handle])) {
				$id_req = $cachedQueryResults[$boxproperties[0]][$boxproperties[1]][$entry_id][$handle];
			} else {
				if($ele_value[ELE_VALUE_SELECT_LINK_SNAPSHOT]) {
					// lookup the first item that matches the saved text, in the source form (raw value, to
					// match the DB) - only the first value in multiselect cases, as with the non-snapshot branch
					$id_req = findMatchingIdReq($boxproperties[1], $boxproperties[0], $rawValue);
					$cachedQueryResults[$boxproperties[0]][$boxproperties[1]][$entry_id][$handle] = $id_req;
				} else {
					$data_handler = new formulizeDataHandler($fid);
					$id_req_list = explode(",", trim($data_handler->getElementValueInEntry($entry_id, $handle), ","));
					$id_req_list = array_values(array_filter($id_req_list, fn($item) => ($item !== 0 AND $item !== "0")));
					$id_req = $id_req_list[$multiValueCounter[$entry_id]];
				}
			}
			// same form -> viewEntryLink keeps the user's place (equivalent to drilling into an entry)
			if($id_req AND $fid == $target_fid) {
				return viewEntryLink($displayText, $id_req);
			} elseif($id_req) {
				return "<a href='" . XOOPS_URL . "/modules/formulize/index.php?fid=$target_fid&ve=".intval($id_req)."' target=\"_blank\">$displayText</a>";
			}
			return $displayText; // no target entry found -> plain text
		}

		// --- link to the user info page for a {USERNAMES}/{FULLNAMES} list ---
		$nametype = isset($ele_value[ELE_VALUE_SELECT_OPTIONS]['{USERNAMES}']) ? "uname" : "name";
		static $cachedUidResults = array();
		if(isset($cachedUidResults[$rawValue])) {
			$uids = $cachedUidResults[$rawValue];
		} else {
			$uids = q("SELECT uid FROM " . $xoopsDB->prefix("users") . " WHERE $nametype = '" . formulize_db_escape($rawValue) . "' ");
			$cachedUidResults[$rawValue] = $uids;
		}
		if(count((array) $uids) == 1) {
			return "<a href='" . XOOPS_URL . "/userinfo.php?uid=" . $uids[0]['uid'] . "' target=\"_blank\">$displayText</a>";
		}
		return $displayText;
	}

}


