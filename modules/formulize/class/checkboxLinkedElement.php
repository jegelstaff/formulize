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

require_once XOOPS_ROOT_PATH . "/modules/formulize/class/elements.php"; // you need to make sure the base element class has been read in first!
require_once XOOPS_ROOT_PATH . "/modules/formulize/include/functions.php";
require_once XOOPS_ROOT_PATH . "/modules/formulize/class/checkboxElement.php";
require_once XOOPS_ROOT_PATH . "/modules/formulize/class/selectLinkedElement.php"; // shares the linked element property handling

// after the requires, not before: when the parent classes are already loaded, PHP declares the classes below as this
// file compiles, so the guard is true on the first include too - it may only skip the declarations, never the requires
if(class_exists("formulizeCheckboxLinkedElement")) {
	return;
}

class formulizeCheckboxLinkedElement extends formulizeCheckboxElement {

	public static $category = "linked";

	function __construct() {
		parent::__construct();
		$this->name = "Linked Checkboxes";
		$this->isLinked = true; // set to true if this element can have linked values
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
**Element:** Linked Checkboxes (checkboxLinked)
**Description:** A series of boxes that the user can check to select multiple options. Linked Checkboxes have options drawn from values entered into another form. If multiple selections are not required, use Linked Radio Buttons or a Linked Dropdown instead. In general, Checkboxes are best with a small number of options (generally less than 7) and you want the user to see all the options at once, without having to open a dropdown list or type in an autocomplete box.
**Properties:**
- all the common properties for Linked elements, plus:
- delimiter (optional, a string indicating how to separate the items in the list. Valid values are 'linebreak-columns', 'linebreak', 'space', or a custom string, which can include any valid HTML. 'linebreak-columns' puts each item on its own line, and when there are more than 10 items it splits them into up to four columns that read top to bottom. 'linebreak' puts each item on its own line in one long list. The default for a new element is set in the Formulize preferences. An existing element keeps the delimiter it has when this isn't specified. It is not normally necessary to specify this property, unless you want to override the default for the system, or use a custom string.)
**Examples:**
- A linked checkbox element with options drawn from the 'Name' element in a 'Games' form, and using a delimiter of a space: { sourceElement: \"games_name\", delimiter: \"space\" }
- A linked checkbox element with options drawn from the 'Name' element in a 'Games' form, and using a delimiter of an emdash: { sourceElement: \"games_name\", delimiter: \" &mdash; \" }";
		return $descriptionAndExamples;
	}
}

#[AllowDynamicProperties]
class formulizeCheckboxLinkedElementHandler extends formulizeCheckboxElementHandler {

	/**
	 * Where linked checkboxes' ele_value refers to other elements - see formulizeElementReferences. They work as a
	 * linked list's do, under keys of their own for the filters and the sort. The source of the options is reported
	 * rather than cleaned up when the element it names is deleted, since there is no such thing as linked checkboxes
	 * with no source; the rest are cleaned up. A rename reaches them all.
	 */
	public static $eleValueReferences = array(
		ELE_VALUE_SELECT_OPTIONS => array('shape' => 'linked_source', 'holds' => 'either', 'on_delete' => 'report',
			'describe' => 'the element its options come from, which it cannot work without - it needs a new source or it needs deleting'),
		// cleaned up as a linked list's are: a sort on an element that is gone breaks the query for the options,
		// and the rest would point at nothing
		5 => array('shape' => 'conditions', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'in the conditions that decide which options it offers'),
		12 => array('shape' => 'value', 'holds' => 'id', 'on_delete' => 'set', 'set_to' => 'none',
			'describe' => 'the element its options are sorted by'),
		EV_MULTIPLE_LIST_COLUMNS => array('shape' => 'list', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements shown in place of its options in lists'),
		EV_MULTIPLE_FORM_COLUMNS => array('shape' => 'list', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements shown in place of its options in forms'),
		EV_MULTIPLE_SPREADSHEET_COLUMNS => array('shape' => 'list', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements shown in place of its options in exports'),
	);

    function create() {
        return new formulizeCheckboxLinkedElement();
    }

	/**
	 * Validate properties for this element type, based on the structure used publically (MCP, Public API, etc).
	 * The description in the mcpElementPropertiesDescriptionAndExamples static method on the element class, follows this convention
	 * properties are the contents of the ele_value property on the object
	 * @param array $properties The properties to validate
	 * @param array $ele_value The ele_value settings for this element, if applicable. Should be set by the caller, to the current ele_value settings of the element, if this is an existing element.
	 * @param int|string|object $elementIdentifier The element id, handle or object of the element for which we're validating the properties.
	 * @param int $formId The id of the form the element is in. Needed when creating, because a new element does not exist yet, so its form cannot be read from it. Ignored when $elementIdentifier resolves to an existing element.
	 * @return array An array of properties ready for the object. Usually just ele_value but could be others too.
	 */
	public function validateEleValuePublicAPIProperties($properties, $ele_value = [], $elementIdentifier = null, $formId = null) {
		$sourceElementObject = null;
		if(isset($properties['sourceElement']) AND !$sourceElementObject = _getElementObject($properties['sourceElement'])) {
			throw new Exception("You must provide a valid sourceElement property for the linked dropdown list element");
		}
		if($sourceElementObject) {
			$ele_value[ELE_VALUE_SELECT_OPTIONS] = formulize_linkedSourceString($sourceElementObject->getVar('fid'), $sourceElementObject); // by convention all linked elements use ELE_VALUE_SELECT_OPTIONS (2) as the key in ele_value to store the source element reference, so they can all extend this class and use this method
		}
		$notes = [];
		$ele_value = formulizeSelectLinkedElementHandler::applySourceEntryFilter($properties, $ele_value, $elementIdentifier, $formId, $notes);
		return [
			'ele_value' => $ele_value,
			'ele_delim' => formulizeBaseClassForListsElementHandler::delimiterFromPublicAPIProperties($properties, _getElementObject($elementIdentifier)),
			'notes' => $notes
		];
	}

	/**
	 * Report this element's settings using the same properties that validateEleValuePublicAPIProperties accepts
	 * @param array $element The element's fields, keyed by column name, with serialized fields already unserialized
	 * @return array The properties, keyed by their public names
	 */
	public static function readPublicAPIProperties($element) {
		return formulizeSelectLinkedElementHandler::readPublicAPIProperties($element) + [
			'delimiter' => formulizeBaseClassForListsElementHandler::delimiterForPublicAPI($element['ele_delim'] ?? ''),
		];
	}

	public function getDefaultEleValue() {
		$ele_value = array();
		$ele_value[ELE_VALUE_SELECT_OPTIONS] = ''; // an element reference for the source of the options for the linked element
		$ele_value['formlink_scope'] = 'all'; // by default, all groups are included
		return $ele_value;
	}

	/**
	 * Take data representing an element's properties, and convert any handles to numeric ids
	 * @param array $elementData An associative array of form data, following the form object structure
	 * @param array $dependencyIdToHandleMap An array mapping numeric element ids to element handles
	 * @return array The modified $formData with numeric dependencies converted to handles
	 */
	public function convertEleValueDependenciesForImport($eleValueData, $dependencyIdToHandleMap) {

		$eleValueData[ELE_VALUE_SELECT_OPTIONS] = $this->convertLinkedElementSourceRefToIds($eleValueData[ELE_VALUE_SELECT_OPTIONS]);

		$eleValueData[5] = $this->formulize_convertFilterDependenciesToIds($eleValueData[5], $dependencyIdToHandleMap);

		foreach(array(
			EV_MULTIPLE_LIST_COLUMNS,
			EV_MULTIPLE_FORM_COLUMNS,
			EV_MULTIPLE_SPREADSHEET_COLUMNS) as $key) {
				if(isset($eleValueData[$key])) {
					$eleValueData[$key] = $this->convertElementRefsToIds($eleValueData[$key], $dependencyIdToHandleMap);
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

		$eleValueData[5] = $this->formulize_convertFilterDependenciesToHandles($eleValueData[5], $dependencyIdToHandleMap);

		foreach(array(
			EV_MULTIPLE_LIST_COLUMNS,
			EV_MULTIPLE_FORM_COLUMNS,
			EV_MULTIPLE_SPREADSHEET_COLUMNS) as $key) {
				if(isset($eleValueData[$key])) {
					$eleValueData[$key] = $this->convertElementRefsToHandles($eleValueData[$key], $dependencyIdToHandleMap);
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
			if($key == 5) {
				$filterDependencies = $this->formulize_getFilterDependencies($value);
				$dependencies = array_merge($dependencies, $filterDependencies);
			}
			// passed in elementData ought to have had all numeric references converted to element handles already! Or else these keys may have numeric refs to elements not yet in existence in DB!
			if(in_array($key, array(12, EV_MULTIPLE_LIST_COLUMNS, EV_MULTIPLE_FORM_COLUMNS, EV_MULTIPLE_SPREADSHEET_COLUMNS))) {
				$dependencies = array_merge($dependencies, $this->formulize_getRegularDependencies($value));
			}
		}
		return array_filter(array_unique($dependencies), function($value) {
			return $value !== 'none';
		});
	}

}
