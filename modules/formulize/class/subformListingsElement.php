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

class formulizeSubformListingsElement extends formulizeElement {

	var $defaultValueKey;
	public static $category = "subforms";

	function __construct() {
		$this->name = "Embeded Form (list view)";
		$this->hasData = false; // set to false if this is a non-data element, like the subform or the grid
		$this->needsDataType = false; // set to false if you're going force a specific datatype for this element using the overrideDataType
		$this->overrideDataType = ""; // use this to set a datatype for the database if you need the element to always have one (like 'date').  set needsDataType to false if you use this.
		$this->adminCanMakeRequired = false; // set to true if the webmaster should be able to toggle this element as required/not required
		$this->alwaysValidateInputs = false; // set to true if you want your custom validation function to always be run.  This will override any required setting that the webmaster might have set, so the recommendation is to set adminCanMakeRequired to false when this is set to true.
		$this->canHaveMultipleValues = false;
		$this->hasMultipleOptions = false;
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
		$elementsInRowRequirement = $update ? "Optional. Leave out to keep the current elements" : "Required";
		$examples = $update ? "
**Examples:**
- Change which elements from the source form are shown, to elements 101, 102 and 105, and sort the entries by the value of element 105: { elementsInRow: [101, 102, 105], sortingElement: 105 }
- Open entries in the drawer for viewing/editing, instead of in the full screen: { entryViewingMode: 'drawer' }
- Remove the clickable icons for viewing/editing entries, but still open new entries in the drawer so users can fill them in: { entryViewingMode: 'drawer_for_new_entries_only' }" : "
**Example:**
- A 'Listings' Subform Interface that shows the values of elements 101, 102, 103, and 104, from connected entries in form 97. Sort the entries by the value of element 101. Open entries in the drawer for viewing/editing: { sourceForm: 97, elementsInRow: [101, 102, 103, 104], sortingElement: 101, entryViewingMode: 'drawer' }";
		$descriptionAndExamples = "
**Subform Interface Type:** Listings (subformListings).
**Description:** This Subform Interface provides a list view of connected entries. Each entry shows up as a row in a table, with a clickable icon to open up the full entry for viewing or editing. This is best for situations when users simply need to see a listing of entries, and/or when forms have a too many elements for comfortably showing in editable rows (generally more than 5).
**Properties:**
- all the common properties for Subform Interfaces, plus:
- elementsInRow ($elementsInRowRequirement. An array of element ids, indicating which elements from the source form should be shown in the list view. The values of these elements will be shown in each row. The values will not be editable, they will be shown as plain text.)
- entryViewingMode (Optional. A string, either 'full_screen', 'drawer', 'off', 'full_screen_for_new_entries_only' or 'drawer_for_new_entries_only'. Default is 'full_screen', which means there are clickable icons, and they will cause the page to reload with the correct Form Screen for showing the connected entry. New entries open the same way. If 'drawer' then there are clickable icons, and they will open the entry in a drawer that slides out from the right, over the page. New entries open the same way. If 'off', then there are no clickable icons for opening up each connected entry for viewing/editing, and new entries show up as rows. For small forms, 'drawer' is usually best. For large forms, 'full_screen' is usually best. If a user should not be able to view/edit the connected entries, or does not need to, then set this to 'off'. The 'full_screen_for_new_entries_only' and 'drawer_for_new_entries_only' values are intended for situations where there should be no clickable icons, but new entries should open up in the full screen or the drawer for users to fill in. Since the rows in this Subform Interface are not editable, use one of these instead of 'off' if users need to add new entries.)$examples";
		return $descriptionAndExamples;
	}

}

#[AllowDynamicProperties]
class formulizeSubformListingsElementHandler extends formulizeElementsHandler {

	/**
	 * Where a subform's ele_value refers to other elements - see formulizeElementReferences. Inherited by
	 * subformFullForm and subformEditableRow. Keys 1 and 'disabledelements' are a real array or a comma separated
	 * string, depending on whether they came from the admin UI or an import, and come back in whichever shape
	 * they went in.
	 */
	public static $eleValueReferences = array(
		1 => array('shape' => 'list', 'delimiter' => ',', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements it shows'),
		'disabledelements' => array('shape' => 'list', 'delimiter' => ',', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'one of the elements it shows without allowing edits'),
		7 => array('shape' => 'conditions', 'holds' => 'either', 'on_delete' => 'remove',
			'describe' => 'in the conditions that decide which entries it shows'),
		'subform_prepop_element' => array('shape' => 'value', 'holds' => 'either', 'on_delete' => 'set', 'set_to' => 'none',
			'describe' => 'the element it prepopulates new entries from'),
		'SortingElement' => array('shape' => 'value', 'holds' => 'either', 'on_delete' => 'set', 'set_to' => 'none',
			'describe' => 'the element its entries are sorted by'),
		'UserFilterByElement' => array('shape' => 'value', 'holds' => 'either', 'on_delete' => 'set', 'set_to' => 'none',
			'describe' => 'the element its entries are filtered by for the current user'),
	);

	var $db;
	var $clickable; // used in formatDataForList
	var $striphtml; // used in formatDataForList
	var $length; // used in formatDataForList
	var $defaultValueKey;
	var $associatedElementKey;

	function __construct($db) {
		$this->db =& $db;
	}

	function create() {
		return new formulizeSubformListingsElement();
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

		// static::class is the handler class here, ie: formulizeSubformEditableRowElementHandler, so strip 'ElementHandler' as a whole to get the type name, ie: subformeditablerow
		$elementTypeName = strtolower(str_ireplace(['formulize', 'ElementHandler'], "", static::class));

		if(isset($properties['sourceForm']) AND $properties['sourceForm'] > 0) {
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$sourceFid = intval($properties['sourceForm']);
			if($sourceFormObject = $form_handler->get($sourceFid)) {
				$elementObject = $elementIdentifier ? _getElementObject($elementIdentifier) : false;
				// the source form is chosen once, when the subform interface is created, the same as in the admin UI. Other settings depend on it, such as the screen used to display the entries, and the elements shown in each row.
				if($elementObject AND intval($ele_value[0]) AND intval($ele_value[0]) != $sourceFid) {
					throw new Exception("The source form of a Subform Interface cannot be changed after it is created. This one shows entries from form ".intval($ele_value[0]).". To show entries from form $sourceFid instead, create a new Subform Interface.");
				}
				$ele_value[0] = $sourceFid;
				$hostFid = $elementObject ? intval($elementObject->getVar('fid')) : intval($formId);
				$existingConnection = false;
				if($hostFid) {
					$connection_handler = xoops_getmodulehandler('frameworks', 'formulize');
					$connections = $connection_handler->getLinksGroupedByForm($connection_handler->get(-1), $hostFid);
					foreach($connections[$hostFid] ?? [] as $connection) {
						if($connection['form2'] == $sourceFid) {
							$existingConnection = true;
							break;
						}
					}
				}
				if($hostFid AND !$existingConnection) {
					$formObject = $form_handler->get($hostFid);
					if($pi = $formObject->getVar('pi')) {
						if(!$newLinkedElementId = makeNewConnectionElement('new-linked-dropdown', $sourceFid, $pi)) {
							throw new Exception("The Principal Identifier of '".$formObject->getVar('title')."' (form $hostFid) is element $pi, which does not exist, so no linked element could be created in '".$sourceFormObject->getVar('title')."' (form $sourceFid) to connect the two forms.");
						}
						// makeNewConnectionElement only makes the element, the connection between the forms has to be recorded separately
						if(!linkExistsInPrimaryRelationship(0, 2, $pi, $newLinkedElementId) AND insertLinkIntoPrimaryRelationship(0, 2, $hostFid, $sourceFid, $pi, $newLinkedElementId) !== true) {
							throw new Exception("Created a linked element (id $newLinkedElementId) in '".$sourceFormObject->getVar('title')."' (form $sourceFid) pointing to '".$formObject->getVar('title')."' (form $hostFid), but could not record the connection between the two forms in the Primary Relationship.");
						}
						// if it's a row-based subform with no specific screen set, then let's try creating a new subform screen for displaying the sub entries
						if($ele_value[8] == 'row' AND $ele_value['display_screen'] == 0 AND $newSubformScreenId = findOrMakeSubformScreen($newLinkedElementId, $hostFid)) {
							$ele_value['display_screen'] = $newSubformScreenId;
						}
					} else {
						throw new Exception("There is no Principal Identifier set for '".$formObject->getVar('title')."' (form ".$formObject->getVar('fid').") . The default connection between '".$formObject->getVar('title')."' (form ".$formObject->getVar('fid').") and '".$sourceFormObject->getVar('title')."' (form ".$sourceFormObject->getVar('fid').") requires a Principal Identifier in '".$formObject->getVar('title')."' (form ".$formObject->getVar('fid')."), in order to create a new linked element in '".$sourceFormObject->getVar('title')."' (form ".$sourceFormObject->getVar('fid')."), which will connect the two forms. Set an existing element in '".$formObject->getVar('title')."' (form ".$formObject->getVar('fid').") to be its Principal Indentifier, or create a new element as the Principal Identifier, and then try creating the Subform Interface again.");
					}
				}
			} else {
				throw new Exception("You must provide a valid sourceForm property for the subform listings element. The sourceForm you provided does not exist.");
			}
		}
		if(isset($properties['sortingElement']) AND $properties['sortingElement'] > 0) {
			$ele_value['SortingElement'] = intval($properties['sortingElement']);
		}
		if(isset($properties['sortingDirection']) AND in_array($properties['sortingDirection'], ['ASC','DESC'])) {
			$ele_value['SortingDirection'] = $properties['sortingDirection'];
		}
		if(isset($properties['showAddButton'])) {
			$ele_value[6] = $properties['showAddButton'] ? 'subform' : 'hideaddentries';
		}
		if(isset($properties['showDeleteButton'])) {
			$ele_value['show_delete_button'] = ($properties['showDeleteButton']) ? 1 : 0;
		}
		if((isset($properties['elementsInRow']) AND is_array($properties['elementsInRow']) AND count($properties['elementsInRow']) > 0) OR (isset($properties['elementsInHeading']) AND is_array($properties['elementsInHeading']) AND count($properties['elementsInHeading']) > 0)) {
			$elementsArray = isset($properties['elementsInRow']) ? $properties['elementsInRow'] : $properties['elementsInHeading'];
			$ele_value[1] = implode(',', array_map('intval', $elementsArray));
		}
		if(isset($properties['disabledElementsInRow']) AND is_array($properties['disabledElementsInRow']) AND count($properties['disabledElementsInRow']) > 0) {
			$ele_value['disabledelements'] = implode(',', array_map('intval', $properties['disabledElementsInRow']));
		}
		if(isset($properties['entryViewingMode'])) {
			// with icons, 'full_screen' and 'drawer' keep the type's way of showing new entries: Listings open them the same way, Editable Rows add them as rows
			switch((string) $properties['entryViewingMode']) { // as a string, so that a loose comparison cannot match true to 'off'
				case 'full_screen':
					$ele_value[3] = $elementTypeName == 'subformeditablerow' ? 4 : 1;
					break;
				case 'drawer':
					$ele_value[3] = $elementTypeName == 'subformeditablerow' ? 3 : 2;
					break;
				case 'off':
					$ele_value[3] = 0;
					$ele_value['new_entry_mode'] = 'row';
					break;
				case 'drawer_for_new_entries_only':
					$ele_value[3] = 0;
					$ele_value['new_entry_mode'] = 'drawer';
					break;
				case 'full_screen_for_new_entries_only':
					$ele_value[3] = 0;
					$ele_value['new_entry_mode'] = 'full_screen';
					break;
				default:
					throw new Exception("entryViewingMode must be 'full_screen', 'drawer', 'off', 'full_screen_for_new_entries_only' or 'drawer_for_new_entries_only'. '".strip_tags(htmlspecialchars((string) $properties['entryViewingMode']))."' is not one of those.");
			}
		}
		if(isset($properties['fullFormMode'])) {
			// listings and editable rows store 'row' in the same setting, so letting this through would turn them into a broken full form
			if($elementTypeName != 'subformfullform') {
				throw new Exception("fullFormMode only applies to Full Form subform interfaces (subformFullForm).");
			}
			// stored as 'form' (collapsable accordions) or 'flatform' (embedded one after the other), which is what the rendering code looks for
			$fullFormModes = ['collapsable' => 'form', 'not_collapsable' => 'flatform'];
			if(!isset($fullFormModes[(string) $properties['fullFormMode']])) {
				throw new Exception("fullFormMode must be 'collapsable' or 'not_collapsable'. '".strip_tags(htmlspecialchars((string) $properties['fullFormMode']))."' is not one of those.");
			}
			$ele_value[8] = $fullFormModes[(string) $properties['fullFormMode']];
		}
		$notes = [];
		if(array_key_exists('sourceEntryFilter', $properties)) {
			$elementObject = $elementIdentifier ? _getElementObject($elementIdentifier) : false;
			$hostFid = $elementObject ? intval($elementObject->getVar('fid')) : intval($formId);
			$ele_value[7] = formulizeHandler::buildSourceEntryFilter($properties['sourceEntryFilter'] ?? [], intval($ele_value[0] ?? 0), $hostFid, $notes);
		}
		if(isset($properties['keepFilteredValuesInSync'])) {
			$ele_value['enforceFilterChanges'] = $properties['keepFilteredValuesInSync'] ? 1 : 0;
		}
		return [
			'ele_value' => $ele_value,
			'notes' => $notes
		];
	}

	/**
	 * Report this element's settings using the same properties that validateEleValuePublicAPIProperties accepts,
	 * so that an AI assistant can read a setting, change it, and send it back unaltered in shape.
	 * @param array $element The element's fields, keyed by column name, with serialized fields already unserialized
	 * @return array The properties, keyed by their public names
	 */
	public static function readPublicAPIProperties($element) {
		$ele_value = $element['ele_value'] ?? [];
		// static::class is the handler class here, ie: formulizeSubformEditableRowElementHandler, the same as in validateEleValuePublicAPIProperties
		$elementTypeName = strtolower(str_ireplace(['formulize', 'ElementHandler'], "", static::class));
		$viewingModes = $elementTypeName == 'subformeditablerow'
			? [0 => 'off', 4 => 'full_screen', 3 => 'drawer']
			: [0 => 'off', 1 => 'full_screen', 2 => 'drawer'];
		$properties = [
			'sourceForm' => intval($ele_value[0] ?? 0),
			'elementsInRow' => array_values(array_filter(array_map('intval', explode(',', (string) ($ele_value[1] ?? ''))))),
			'sortingElement' => intval($ele_value['SortingElement'] ?? 0),
			'sortingDirection' => ($ele_value['SortingDirection'] ?? 'ASC') == 'DESC' ? 'DESC' : 'ASC',
			'showAddButton' => ($ele_value[6] ?? 'subform') == 'hideaddentries' ? 0 : 1,
			'showDeleteButton' => intval($ele_value['show_delete_button'] ?? 1),
			'disabledElementsInRow' => array_values(array_filter(array_map('intval', explode(',', (string) ($ele_value['disabledelements'] ?? ''))))),
			'entryViewingMode' => $viewingModes[intval($ele_value[3] ?? 0)] ?? null,
			'sourceEntryFilter' => formulizeHandler::readableConditionList($ele_value[7] ?? []),
			'keepFilteredValuesInSync' => intval($ele_value['enforceFilterChanges'] ?? 1),
		];
		if($elementTypeName == 'subformfullform') {
			$properties['fullFormMode'] = ($ele_value[8] ?? 'form') == 'flatform' ? 'not_collapsable' : 'collapsable';
		}
		// a viewing mode set in the admin UI that has no public name is left out, rather than reported wrongly
		return array_filter($properties, function($value) { return $value !== null; });
	}

	/**
	 * Take data representing an element's properties, and convert any handle refs to numeric ids
	 * Premise is that everything exists in the database now or else this won't work
	 * @param array $elementData An associative array of form data, following the form object structure
	 * @param array $dependencyIdToHandleMap An array mapping numeric element ids to element handles
	 * @return array The modified $formData with numeric dependencies converted to handles
	 */
	public function convertEleValueDependenciesForImport($eleValueData, $dependencyIdToHandleMap) {

		// display_screen todo when screens supported

		// 0 is form id
		$formHandler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $formHandler->get($eleValueData[0]);
		$eleValueData[0] = $formObject->getVar('fid');

		// disabledelements and 1 are comma separated element ids
		foreach(array('disabledelements', 1) as $key) {
			$elementIdsArray = array();
			if(isset($eleValueData[$key])) {
				$items = is_array($eleValueData[$key]) ? $eleValueData[$key] : explode(',', $eleValueData[$key]);
				foreach($items as $elementHandle) {
					if($id = array_search($elementHandle, $dependencyIdToHandleMap)) {
						$elementIdsArray[] = $id;
					}
				}
			} else {
				$eleValueData[$key] = '';
			}
			$eleValueData[$key] = count($elementIdsArray) > 0 ? implode(",", $elementIdsArray) : $eleValueData[$key];
		}

		$eleValueData[7] = $this->formulize_convertFilterDependenciesToIds($eleValueData[7], $dependencyIdToHandleMap);

		foreach(array(
			'subform_prepop_element',
			'SortingElement',
			'UserFilterByElement') as $key) {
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

		// display_screen todo when screens supported

		// 0 is form id
		$formHandler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $formHandler->get($eleValueData[0]);
		$eleValueData[0] = $formObject->getVar('form_handle');

		// disabledelements and 1 are comma separated element ids
		foreach(array('disabledelements', 1) as $key) {
			$elementHandlesArray = array();
			if(isset($eleValueData[$key])) {
				$items = is_array($eleValueData[$key]) ? $eleValueData[$key] : explode(',', $eleValueData[$key]);
				foreach($items as $elementId) {
					if(isset($dependencyIdToHandleMap[intval($elementId)])) {
						$elementHandlesArray[] = $dependencyIdToHandleMap[intval($elementId)];
					}
				}
			} else {
				$eleValueData[$key] = '';
			}
			$eleValueData[$key] = count($elementHandlesArray) > 0 ? implode(",", $elementHandlesArray) : $eleValueData[$key];
		}

		$eleValueData[7] = $this->formulize_convertFilterDependenciesToHandles($eleValueData[7], $dependencyIdToHandleMap);

		foreach(array(
			'subform_prepop_element',
			'SortingElement',
			'UserFilterByElement') as $key) {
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

		// disabledelements and 1 are comma separated element ids
		foreach(array('disabledelements', 1) as $key) {
			if(isset($values[$key])) {
				$elementHandlesArray = array();
				$items = is_array($values[$key]) ? $values[$key] : explode(',', $values[$key]);
				foreach($items as $elementIdentifier) {
					if(is_numeric($elementIdentifier)) {
						if($elementObject = _getElementObject($elementIdentifier)) {
							$dependencies[] = $elementObject->getVar('ele_handle');
						}
					} elseif($elementIdentifier) {
						$dependencies[] = $elementIdentifier;
					}
				}
			}
		}

		$filterDependencies = $this->formulize_getFilterDependencies($values[7]);
		$dependencies = array_merge($dependencies, $filterDependencies);

		foreach(array(
			'subform_prepop_element',
			'SortingElement',
			'UserFilterByElement') as $key) {
				if(isset($values[$key])) {
					$dependencies = array_merge($dependencies, $this->formulize_getRegularDependencies($values[$key]));
				}
		}

		return array_filter(array_unique($dependencies), function($value) {
			return $value !== 'none';
		});
	}

	public function getDefaultEleValue() {
			$ele_value = array();
			$ele_value[0] = 0; // form we're linking to
			$ele_value[1] = ''; // elements to show in the subform. A comma separated list of element ids
			$ele_value[2] = 0; // show no entries by default, otherwise it's a number of blanks to show
			$ele_value[3] = 1; // 0 - do not show the View Entry link at all, editing only by inline editing of elements, if it is an editable row subform, 1 - edit entries, and open new entries, in the full form, 2- edit entries, and open new entries, in a modal, 3 - edit entries by modal (new entries show up as rows), 4 - edit entries by full screen (new entries show up as rows)
			$ele_value['new_entry_mode'] = 'row'; // only when ele_value[3] is 0 (no View buttons): where new entries appear. 'drawer', 'row' or 'full_screen'
			$ele_value[4] = 0; // use column headings. 1 means use captions
			$ele_value[5] = 0; // active user will be owner (1 means mainform entry owner will be owner)
			$ele_value[6] = 'subform'; // showing add entries UI requires permission in subform. 'parent' means requires permission in the main form. 'hideaddentries' means don't show Add entry UI.
			$ele_value[7] = []; // no filter conditions by default
			$ele_value[8] = 'row'; // if subformFullForm default to collapsable forms ('form'), otherwise 'flatform' is non collapsable. 'row' or empty string/non value is for subformEditableRow and subformListings.
			$ele_value[9] = _AM_APP_ENTRIES; // default text for add Entries button
			$ele_value['subform_prepop_element'] = 0; // element to prepopulate subform entries, 0 means no prepopulation
			$ele_value['simple_add_one_button'] = 1;
			$ele_value['simple_add_one_button_text'] = _AM_ADD.' '._AM_APP_ONE;
			$ele_value['show_delete_button'] = 1;
			$ele_value['show_clone_button'] = 0;
			$ele_value['enforceFilterChanges'] = 1;
			$ele_value['disabledelements'] = ''; // no disabled elements by default, this is a comma separated list of element ids
			$ele_value['display_screen'] = 0; // use default screen
			$ele_value['SortingElement'] = 0; // element id of element to sort by
			$ele_value['SortingDirection'] = 'ASC'; // ASC or DESC
			$ele_value['addButtonLimit'] = 0; // no limit on how many entries by default
			$ele_value['UserFilterByElement'] = 0; // no element to filter entries on by default
			$ele_value['FilterByElementStartState'] = 1; // Show entries normally. 0 means hide all entries until user applies filter.
			$config_handler = xoops_gethandler('config');
			$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
			$ele_value['edit_icon_style'] = isset($formulizeConfig['formulizeDefaultEditIconStyle']) ? intval($formulizeConfig['formulizeDefaultEditIconStyle']) : FORMULIZE_EDIT_ICON_STYLE_PEN;
			return $ele_value;
	}

	// this method would gather any data that we need to pass to the template, besides the ele_value and other properties that are already part of the basic element class
	// it receives the element object and returns an array of data that will go to the admin UI template
	// when dealing with new elements, $element might be FALSE
	// can organize template data into two top level keys, advanced-tab-values and options-tab-values, if there are some options for the element type that appear on the Advanced tab in the admin UI. This requires an additional template file with _advanced.html as the end of the name. Text elements have an example.
	function adminPrepare($element) {
		$dataToSendToTemplate = array();

		if(!$element) {
			$fid = intval($_GET['fid']);
			$ele_id = 'new';
			$ele_value = $this->getDefaultEleValue();
		} else {
			$ele_value = $element->getVar('ele_value');
			$fid = $element->getVar('fid');
			$ele_id = $element->getVar('ele_id');
		}

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($fid);

		if(!isset($ele_value['show_delete_button'])) {
			$ele_value['show_delete_button'] = 1;
		}
		if(!isset($ele_value['show_clone_button'])) {
			$ele_value['show_clone_button'] = 0;
		}
		if(!isset($ele_value['FilterByElementStartState'])) {
			$ele_value['FilterByElementStartState'] = 1;
		}

		$ele_value['enforceFilterChanges'] = isset($ele_value['enforceFilterChanges']) ? $ele_value['enforceFilterChanges'] : 1;

		$ele_value[1] = explode(",",$ele_value[1]);
		if (is_string($ele_value['disabledelements'])) {
			$ele_value['disabledelements'] = explode(",",$ele_value['disabledelements']);
		}
		global $xoopsDB;
		$allFormsQuery = q("SELECT id_form, form_title FROM ".$xoopsDB->prefix("formulize_id")." ORDER BY form_title");
		$allForms = array(_AM_FORMLINK_PICK);
		$selfRefLabel = '';
		foreach($allFormsQuery as $thisForm) {
			if($thisForm['id_form'] == intval($fid)) { // added at the end instead, so it sorts last with a special label
				$selfRefLabel = sprintf(_AM_FORMULIZE_SELFREF_SUBFORM, $thisForm['form_title']);
				continue;
			}
			$allForms[$thisForm['id_form']] = $thisForm['form_title'];
		}
		$validForms1 = q("SELECT t1.fl_form1_id, t2.form_title FROM " . $xoopsDB->prefix("formulize_framework_links") . " AS t1, " . $xoopsDB->prefix("formulize_id") . " AS t2 WHERE t1.fl_form2_id=" . intval($fid) . " AND t1.fl_unified_display=1 AND t1.fl_relationship != 1 AND t1.fl_form1_id=t2.id_form");
		$validForms2 = q("SELECT t1.fl_form2_id, t2.form_title FROM " . $xoopsDB->prefix("formulize_framework_links") . " AS t1, " . $xoopsDB->prefix("formulize_id") . " AS t2 WHERE t1.fl_form1_id=" . intval($fid) . " AND t1.fl_unified_display=1 AND t1.fl_relationship != 1 AND t1.fl_form2_id=t2.id_form");
		$validForms = array();
		foreach($validForms1 as $vf1) {
				$validForms[$vf1['fl_form1_id']] = $vf1['fl_form1_id'] == intval($fid) ? $selfRefLabel : $vf1['form_title'];
		}
		foreach($validForms2 as $vf2) {
				if (!isset($validForms[$vf2['fl_form2_id']])) {
						$validForms[$vf2['fl_form2_id']] = $vf2['fl_form2_id'] == intval($fid) ? $selfRefLabel : $vf2['form_title'];
				}
		}
		// a form can be its own subform, but only offer that when the form is already connected to itself (ie: it has a linked element pointing to itself), so it's a deliberate choice and not something to stumble into...and keep offering it for a subform that already uses it
		if(isset($validForms[intval($fid)]) OR intval($ele_value[0]) == intval($fid)) {
			$allForms[$fid] = $selfRefLabel; // added at the end, so it sorts last with its special label
		}
		$allForms['new'] = _AM_ELE_SUBFORM_NEW;
		$dataToSendToTemplate['allforms'] = $allForms;
		$dataToSendToTemplate['validForms'] = $validForms;
		$dataToSendToTemplate['subformTitle'] = $ele_id != 'new' ? $validForms[intval($ele_value[0])] : '';
		$formtouse = $ele_value[0] ? $ele_value[0] : 0;
		if($formtouse) {
			$subFormObject = $form_handler->get($formtouse);
			$dataToSendToTemplate['subformUserFilterElements'][0] = _AM_FORMULIZE_SUBFORM_FILTERDEFAULT;
			$subformColheads = $subFormObject->getVar('elementColheads');
			$subformCaptions = $subFormObject->getVar('elementCaptions');
			foreach($subFormObject->getVar('elementsWithData') as $subformElementWithDataId) {
				$dataToSendToTemplate['subformelements'][$subformElementWithDataId] = $subformColheads[$subformElementWithDataId] ? $subformColheads[$subformElementWithDataId] : printSmart($subformCaptions[$subformElementWithDataId]);
				$dataToSendToTemplate['subformUserFilterElements'][$subformElementWithDataId] = $subformColheads[$subformElementWithDataId] ? $subformColheads[$subformElementWithDataId] : printSmart($subformCaptions[$subformElementWithDataId]);
			}
			$dataToSendToTemplate['subformSortingElements'] = $dataToSendToTemplate['subformUserFilterElements'];
			$dataToSendToTemplate['subformSortingElements'][0] = _AM_FORMULIZE_SUBFORM_SORTDEFAULT;
			// compile a list of data-entry screens for this form
			$dataToSendToTemplate['subform_screens'] = array();
			$screen_options = q("SELECT sid, title, type FROM ".$xoopsDB->prefix("formulize_screen")." WHERE fid=".intval($formtouse)." and (type='form' OR type='multiPage')");
			$dataToSendToTemplate['subform_screens'][0] = "(Use Default Screen)";
			foreach($screen_options as $screen_option) {
					$dataToSendToTemplate['subform_screens'][$screen_option["sid"]] = $screen_option["title"];
			}
		}
		$dataToSendToTemplate['selectedSubformScreenAdminURL'] = '';
		$dataToSendToTemplate['fullFormOption1'] = _AM_ELE_SUBFORM_UITYPE_FORM;
		$dataToSendToTemplate['fullFormOption2'] = _AM_ELE_SUBFORM_UITYPE_FLATFORM;
		$dataToSendToTemplate['subformSingular'] = _AM_APP_ONE;
		$dataToSendToTemplate['subformPlural'] = _AM_APP_ENTRIES;
		if($formtouse AND $subformObject = $form_handler->get($formtouse)) {
			$bestAppId = formulize_getFirstApplicationForBothForms($formObject, $subformObject);
			$bestAppId = $bestAppId ? $bestAppId : 0;
			$subformScreenId = $ele_value['display_screen'];
			$subformScreenId = $subformScreenId ? $subformScreenId : $subformObject->getVar('defaultform');
			$dataToSendToTemplate['selectedSubformScreenAdminURL'] = XOOPS_URL."/modules/formulize/admin/ui.php?page=screen&aid=$bestAppId&fid=$formtouse&sid=$subformScreenId";
			$dataToSendToTemplate['fullFormOption1'] = str_replace('subform', $subformObject->getSingular(),_AM_ELE_SUBFORM_UITYPE_FORM);
			$dataToSendToTemplate['fullFormOption2'] = str_replace('subform', $subformObject->getSingular(),_AM_ELE_SUBFORM_UITYPE_FLATFORM);
			$dataToSendToTemplate['subformSingular'] = $subformObject->getSingular();
			$dataToSendToTemplate['subformPlural'] = $subformObject->getPlural();
		}

		// setup the UI for the subform conditions filter
		$dataToSendToTemplate['subformfilter'] = formulize_createFilterUI($ele_value[7], "subformfilter", $ele_value[0], "form-2");

		$dataToSendToTemplate['ele_value'] = $ele_value;

		return $dataToSendToTemplate;
	}

	// this method would read back any data from the user after they click save in the admin UI, and save the data to the database, if it were something beyond what is handled in the basic element class
	// this is called as part of saving the options tab.  It receives a copy of the element object immediately prior to it being saved, so the element object will have all its properties set as they would be based on the user's changes in the names & settings tab, and in the options tab (the tabs are saved in order from left to right).
	// the exception is the special ele_value array, which is passed separately from the object (this will contain the values the user set in the Options tab)
	// You can modify the element object in this function and since it is an object, and passed by reference by default, then your changes will be saved when the element is saved.
	// You should return a flag to indicate if any changes were made, so that the page can be reloaded for the user, and they can see the changes you've made here.
	// advancedTab is a flag to indicate if this is being called from the advanced tab (as opposed to the Options tab, normal behaviour). In this case, you have to go off first principals based on what is in $_POST to setup the advanced values inside ele_value (presumably).
	function adminSave($element, $ele_value = array(), $advancedTab = false) {
		$changed = false;
		if(is_object($element) AND is_subclass_of($element, 'formulizeElement')) {

			// force row unless it's subformFullForm then we'll take whatever the user sent from UI
			$isSubformFullForm = $element->getVar('ele_type') == 'subformFullForm';
			if(!$isSubformFullForm) {
				$ele_value[8] = 'row';
			}

			if(!isset($ele_value['show_delete_button'])) {
					$ele_value['show_delete_button'] = 0;
			}
			if(!isset($ele_value['show_clone_button'])) {
					$ele_value['show_clone_button'] = 0;
			}

			// the "No / Pen icon / Magnifying glass icon" choice now controls whether View
			// buttons are shown at all, folding in what used to be the separate "don't show
			// View buttons" radio in the ele_value[3] set. If it's missing entirely (e.g. an
			// element created/saved through something other than this admin form), fall back
			// to the module-wide default rather than assuming it's off.
			// Full-form subforms never show this control (or the view-button-mode radios) in
			// the admin UI at all -- entries always render inline in the accordion/flatform, so
			// View buttons/icons and "open new entries in the full form" never apply. Force both
			// off unconditionally, rather than falling through to a default meant for elements
			// where these fields are just missing from an unrelated save path.
			if($isSubformFullForm) {
				$editIconStyle = FORMULIZE_EDIT_ICON_STYLE_OFF;
			} elseif(isset($_POST['elements-ele_value']['edit_icon_style'])) {
				$editIconStyle = intval($_POST['elements-ele_value']['edit_icon_style']);
			} else {
				$config_handler = xoops_gethandler('config');
				$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
				$editIconStyle = isset($formulizeConfig['formulizeDefaultEditIconStyle']) ? intval($formulizeConfig['formulizeDefaultEditIconStyle']) : FORMULIZE_EDIT_ICON_STYLE_PEN;
			}
			$ele_value['edit_icon_style'] = $editIconStyle;

			if(!isset($ele_value['enforceFilterChanges'])) {
					$ele_value['enforceFilterChanges'] = 0;
			}

			if($isSubformFullForm OR $editIconStyle == FORMULIZE_EDIT_ICON_STYLE_OFF) {
				// View buttons are off, as if the old "don't show View buttons" radio had been
				// clicked, regardless of whatever the now-hidden view-button-mode radios hold
				$ele_value[3] = FORMULIZE_EDIT_ICON_STYLE_OFF;
			} elseif(isset($_POST['subform_view_entries']) OR isset($_POST['subform_new_entries'])) {
				// the admin UI's two choices, how View opens entries and what happens to new entries, map onto ele_value[3]
				$inDrawer = ($_POST['subform_view_entries'] ?? '') == 'drawer';
				$asRows = ($_POST['subform_new_entries'] ?? '') == 'row';
				$ele_value[3] = $asRows ? ($inDrawer ? 3 : 4) : ($inDrawer ? 2 : 1);
			} elseif(!intval($ele_value[3] ?? 0)) {
				$ele_value[3] = 1; // safety net: icons are on, but no view-button-mode radio was submitted
			}
			// where new entries appear when there are no View buttons (ele_value[3] is 0). Kept even while
			// View buttons are on, so the choice survives turning them off and on again.
			if(!isset($ele_value['new_entry_mode']) OR !in_array($ele_value['new_entry_mode'], array('drawer', 'row', 'full_screen'), true)) {
				$ele_value['new_entry_mode'] = 'row';
			}
			// handle the "start" value, formerlly the blanks value (ele_value[2])
			// $_POST['subform_start'] will be 'empty', 'blanks', or 'prepop'
			// We need to set ele_value[2] to be the appropriate number of blanks
			// We need to set ele_value[subform_prepop_element] to be the element id of the element prepops are based on
			switch($_POST['subform_start']) {
				case "blanks":
						$ele_value[2] = intval($_POST['number_of_subform_blanks']);
						$ele_value['subform_prepop_element'] = 0;
						break;
				case "prepop":
						$ele_value[2] = 0;
						$ele_value['subform_prepop_element'] = intval($_POST['subform_start_prepop_element']);
						break;
				default:
						// implicitly case 'empty'
						$ele_value[2] = 0;
						$ele_value['subform_prepop_element'] = 0;
						break;

			}
			$ele_value[1] = implode(",",(array)$_POST['elements_ele_value_1']);
			$ele_value['disabledelements'] = (isset($_POST['elements_ele_value_disabledelements']) AND count((array) $_POST['elements_ele_value_disabledelements']) > 0) ? implode(",",$_POST['elements_ele_value_disabledelements']) : '';
			list($ele_value[7], $changed) = parseSubmittedConditions('subformfilter', 'optionsconditionsdelete'); // post key, delete key

			// check if display_screen changed
			$curEleValue = $element->getVar('ele_value');
			if(isset($curEleValue['display_screen']) AND $curEleValue['display_screen'] != $ele_value['display_screen']) {
				$changed = true;
			}

			$element->setVar('ele_value', $ele_value);
		}
		return $changed;
	}

	/**
	 * Returns the default value for this element, for a new entry in the specified form.
	 * Determines database ready values, not necessarily human readable values
	 * @param object $element The element object
	 * @param int|string $entry_id 'new' or the id of an entry we should use when evaluating the default value - only relevant when determining second pass at defaults when subform entries are written? (which would be better done by comprehensive conditional rendering?)
	 * @return mixed The default value
	 */
	function getDefaultValue($element, $entry_id = 'new') {
		return false;
	}

	// this method reads the current state of an element based on the user's input, and the admin options, and sets ele_value to what it needs to be so we can render the element correctly
	// it must return $ele_value, with the correct value set in it, so that it will render as expected in the render method
	// $element is the element object
	// $value is the value that was retrieved from the database for this element in the active entry.  It is a raw value, no processing has been applied, it is exactly what is in the database (as prepared in the prepareDataForSaving method and then written to the DB)
	// $entry_id is the ID of the entry being loaded
	function loadValue($element, $value, $entry_id) {
		return $value;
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
	function render($ele_value, $caption, $markupName, $isDisabled, $element, $entry_id, $screen=null, $owner=null) {

		$thissfid = $ele_value[0];
		if(!$thissfid) { return false; } // can't display non-specified subforms!

		global $xoopsUser;
		$sub_entries = array($thissfid => array());
		$fid = $element->getVar('fid');
		$frid = $screen ? $screen->getVar('frid') : (isset($_GET['frid']) ? intval($_GET['frid']) : 0);
		$uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
		$groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
		$mid = getFormulizeModId();

		if(isset($GLOBALS['formulize_inlineSubformFrid'])) {
			$newLinkResults = checkForLinks($GLOBALS['formulize_inlineSubformFrid'], array($fid), $fid, array($fid=>array($entry_id)), true); // final true means only include entries from unified display linkages
			$sub_entries = $newLinkResults['sub_entries'];
		}

		$subUICols = drawSubLinks($thissfid, $sub_entries, $uid, $groups, $frid, $mid, $fid, $entry_id, $caption, ($ele_value[1] ? explode(",", $ele_value[1]) : ""), $ele_value[2], $ele_value[3], ($ele_value[4] ?? 0), $ele_value[5], getEntryOwner($entry_id, $fid), $ele_value[6], $ele_value[7], $element->getVar('ele_id'), $ele_value[8], $ele_value[9], $element); // 2 is the number of default blanks, 3 is whether to show the view button or not, 4 is whether to use captions as headings or not, 5 is override owner of entry, $owner is mainform entry owner, 6 is hide the add button, 7 is the conditions settings for the subform element, 8 is the setting for showing just a row or the full form, 9 is text for the add entries button
		if(!isset($subUICols['single'])) {
			return new XoopsFormLabel($subUICols['c1'], $subUICols['c2'], $markupName);
		} else {
			return array($subUICols['single'], ''); // return the HTML and a class for the row
		}

	}

	// this method returns any custom validation code (javascript) that should figure out how to validate this element
	// 'myform' is a name enforced by convention that refers to the form where this element resides
	// use the adminCanMakeRequired property and alwaysValidateInputs property to control when/if this validation code is respected
	function generateValidationCode($caption, $markupName, $element, $entry_id=false) {
		$validationCode = array();
		return $validationCode;
	}

	// this method will read what the user submitted, and package it up however we want for insertion into the form's datatable
	// You can return null to cause a null value to be saved in the database
	// $value is what the user submitted
	// $element is the element object
	// $entry_id is the ID number of the entry that this data is being saved into. Can be "new", or null in the event of a subformblank entry being saved.
	// $subformBlankCounter is the counter for the subform blank entries, if applicable
	function prepareDataForSaving($value, $element, $entry_id=null, $subformBlankCounter=null) {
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
		return $value;
	}

	// this method will take a text value that the user has specified at some point, and convert it to a value that will work for comparing with values in the database.  This is used primarily for preparing user submitted text values for saving in the database, or for comparing to values in the database, such as when users search for things.  The typical user submitted values would be coming from a condition form (ie: fieldX = [term the user typed in]) or other situation where the user types in a value that needs to interact with the database.
	// it is only necessary to do special logic here if the values stored in the database do not match what users would be typing, ie: you're using coded numbers in the database, but displaying text on screen to users
	// this would be where a Yes value would be converted to a 1, for example, in the case of a yes/no element, since 1 is how yes is represented in the database for that element type
	// $partialMatch is used to indicate if we should search the values for partial string matches, like On matching Ontario.  This happens in the gatherDataset function when processing filter terms (ie: searches typed by users in a list of entries)
	// if $partialMatch is true, then an array may be returned, since there may be more than one matching value, otherwise a single value should be returned.
	// if literal text that users type can be used as is to interact with the database, simply return the $value
	// LINKED ELEMENTS AND UITEXT ARE RESOLVED PRIOR TO THIS METHOD BEING CALLED
	function prepareLiteralTextForDB($value, $element, $partialMatch=false) {
		return $value;
	}

	// this method will format a dataset value for display on screen when a list of entries is prepared
	// for standard elements, this step is where linked selectboxes potentially become clickable or not, among other things
	// Set certain properties in this function, to control whether the output will be sent through a "make clickable" function afterwards, sent through an HTML character filter (a security precaution), and trimmed to a certain length with ... appended.
	function formatDataForList($value, $handle="", $entry_id=0, $textWidth=100) {
		// Subforms never actually appear as list columns, so this is only a stub. It still routes through
		// the canonical path (escaping the value) rather than returning it raw, so there is no bypass here
		// should it ever be reached.
		$this->dataIsHtml = false;
		return parent::formatDataForList($value, $handle, $entry_id, $textWidth);
	}

}

/**
 * Limit the entries in a subform to the ones that meet the conditions on the subform element
 *
 * @param array $subformEntryIds The entries in the subform, that are connected to the main form entry
 * @param array $subformConditions The conditions on the subform element
 * @param int $subform_id The form id of the subform
 * @param int|string $entry The main form entry, which { } terms in the conditions refer to, or 'new'
 * @param int $mainFormOwner The owner of the main form entry. The comparison id for {USER}, so that the included entries are consistent when an admin looks at a set of entries made by someone else.
 * @param int $fid The form id of the main form
 * @return array The entries that meet the conditions
 */
function formulize_subformEntriesMeetingConditions($subformEntryIds, $subformConditions, $subform_id, $entry, $mainFormOwner, $fid) {
	global $xoopsDB;
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	list($conditionsFilter, $conditionsFilterOOM, $curlyBracketFormFrom) = buildConditionsFilterSQL($subformConditions, $subform_id, $entry, $mainFormOwner, $fid, 'subform');
	$subformObject = $form_handler->get($subform_id);
	$sql = "SELECT subform.entry_id FROM ".$xoopsDB->prefix("formulize_".$subformObject->getVar('form_handle'))." as subform $curlyBracketFormFrom WHERE subform.entry_id IN (".implode(", ", array_map('intval', $subformEntryIds)).") $conditionsFilter $conditionsFilterOOM";
	$entriesMeetingConditions = array();
	if($res = $xoopsDB->query($sql)) {
		while($array = $xoopsDB->fetchArray($res)) {
			$entriesMeetingConditions[] = $array['entry_id'];
		}
	}
	return $entriesMeetingConditions;
}

function drawSubLinks($subform_id, $sub_entries, $uid, $groups, $frid, $mid, $fid, $entry,
	$customCaption = "", $customElements = "", $defaultblanks = 0, $showViewButtons = 1, $captionsForHeadings = 0,
	$overrideOwnerOfNewEntries = "", $mainFormOwner = 0, $hideaddentries = "", $subformConditions = null, $subformElementId = 0,
	$rowsOrForms = 'row', $addEntriesText = _formulize_ADD_ENTRIES, $subform_element_object = null, $firstRowToDisplay = 0, $numberOfEntriesToDisplay = null)
{

		$GLOBALS['formulizeCatalogueOfRenderedSubforms']["$frid-$fid-$subform_id"] = true;

    require_once XOOPS_ROOT_PATH.'/modules/formulize/include/subformSaveFunctions.php';

	$nestedSubform = false;
	if(isset($GLOBALS['formulize_inlineSubformFrid'])) {
		$frid = $GLOBALS['formulize_inlineSubformFrid'];
		$nestedSubform = true;
	}

    $member_handler = xoops_gethandler('member');
    $gperm_handler = xoops_gethandler('groupperm');

    $addEntriesText = $addEntriesText ? $addEntriesText : _formulize_ADD_ENTRIES;

	global $xoopsDB, $xoopsUser;
	$form_handler = xoops_getmodulehandler('forms', 'formulize');

	// if no sub entries, then go figure out sub entries again based on the correct main form id
	// This will return different sub entries when the mainform has a one to one form in the relationship, and then the subform is connected to the one to one. Sub is more than one hop away from main, so primary determination of entries does not pick up the sub entries
	if($subform_element_object AND (!is_array($sub_entries) OR (isset($sub_entries[$subform_id]) AND is_array($sub_entries[$subform_id]) AND count((array) $sub_entries[$subform_id]) == 0))) {
		$secondLinkResults = checkForLinks($frid, array($subform_element_object->getVar('id_form')), $subform_element_object->getVar('id_form'), array($subform_element_object->getVar('id_form') => array($entry)), true); // final true means only include entries from unified display linkages
		$sub_entries = $secondLinkResults['sub_entries'] ?? null;
	}

	// limit the sub_entries array to just the entries that match the conditions, if any
	if(is_array($subformConditions) AND isset($sub_entries[$subform_id]) AND is_array($sub_entries[$subform_id]) AND count($sub_entries[$subform_id]) > 0) {
		$sub_entries[$subform_id] = formulize_subformEntriesMeetingConditions($sub_entries[$subform_id], $subformConditions, $subform_id, $entry, $mainFormOwner, $fid);
	}

	include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";
	$target_sub_to_use = (isset($_POST['target_sub']) AND $_POST['target_sub'] AND $_POST['target_sub'] == $subform_id AND isset($_POST['target_sub_instance']) AND $_POST['target_sub_instance'] == $subformElementId.$subformInstance) ? $_POST['target_sub'] : $subform_id;
	list($elementq, $element_to_write, $value_to_write, $value_source, $value_source_form, $alt_element_to_write) = formulize_subformSave_determineElementToWrite($frid, $fid, $entry, $target_sub_to_use);

	if (0 == strlen($element_to_write)) {
			error_log("Relationship $frid does not include subform $subform_id, when displaying the main form $fid.");
			$to_return = array("c1"=>"", "c2"=>"", "sigle"=>"");
			if (is_object($xoopsUser) and in_array(XOOPS_GROUP_ADMIN, $xoopsUser->getGroups())) {
					if (0 == $frid) {
							$to_return['single'] = "This subform cannot be shown because no relationship is active.";
					} else {
							$to_return['single'] = "This subform interface cannot be shown because the the form to be displayed (id: $subform_id) is not part of the active relationship (id: $frid). Check if the active screen is using the relationship, or just \"the form only.\", and check whether the relationship includes all the forms it should.";
					}
			}
			return $to_return;
	}

	// check for adding of a sub entry, and handle accordingly -- added September 4 2006
	global $formulize_subformInstance;
	$subformInstance = $formulize_subformInstance+1;
	// a subform redrawn on its own (by its page links or its filter, see formulizeSubformRedraw below) keeps the instance
	// number it has on the page, since the paging and filter values it posts are keyed by that number. Only the subform
	// being redrawn takes it, not a copy of the same element nested in one of its entries.
	if($subformElementId AND isset($_POST['formulizeSubformRedrawElement']) AND intval($_POST['formulizeSubformRedrawElement']) == $subformElementId AND isset($_POST['formulizeSubformRedrawInstance'])) {
		$subformInstance = intval($_POST['formulizeSubformRedrawInstance']);
		unset($_POST['formulizeSubformRedrawElement']);
	}
	$formulize_subformInstance = $subformInstance;
	$element_handler = xoops_getmodulehandler('elements', 'formulize');

	$sub_entry_new = false;
	$sub_entry_written = false;
	if(isset($_POST['target_sub']) AND $_POST['target_sub'] AND $_POST['target_sub'] == $subform_id AND isset($_POST['target_sub_instance']) AND $_POST['target_sub_instance'] == $subformElementId.$subformInstance) { // important we only do this on the run through for that particular sub form (hence target_sub == sfid), and also only for the specific instance of this subform on the page too, since not all entries may apply to all subform instances any longer with conditions in effect now
		list($sub_entry_new,$sub_entry_written) = formulize_subformSave_writeNewEntry($element_to_write, $value_to_write, $fid, $frid, $_POST['target_sub'], $entry, $subformConditions, $overrideOwnerOfNewEntries, $mainFormOwner, $_POST['numsubents']);
		$sub_entry_written = (is_array($sub_entry_written) AND !empty($sub_entry_written)) ? $sub_entry_written : false;
		if(is_array($sub_entry_written)) {
			global $formulize_subFidsWithNewEntries, $formulize_subformElementsWithNewEntries, $formulize_newSubformEntries;
			$formulize_subFidsWithNewEntries[] = $_POST['target_sub'];
			$formulize_subformElementsWithNewEntries[] = $subform_element_object;
			$formulize_newSubformEntries[$_POST['target_sub']] = $sub_entry_written; // an array of entries that were written, since multiple subs can be created at once
		}
	}

    $data_handler = new formulizeDataHandler($subform_id);


	// need to do a number of checks here, including looking for single status on subform, and not drawing in add another if there is an entry for a single

	$sub_single_result = getSingle($subform_id, $uid, $groups, $member_handler, $gperm_handler, $mid);
	$sub_single = $sub_single_result['flag'];
	if($sub_single) {
		unset($sub_entries);
		$sub_entries[$subform_id][0] = $sub_single_result['entry'];
	}

	if(!isset($sub_entries[$subform_id]) OR !is_array($sub_entries[$subform_id])) {
			$sub_entries[$subform_id] = array();
	}

	if($sub_entry_new AND !$sub_single AND isset($_POST['target_sub']) AND $_POST['target_sub'] == $subform_id) {
		for($i=0;$i<$_POST['numsubents'];$i++) {
			array_unshift($sub_entries[$subform_id], $sub_entry_new);
		}
	}

	if(is_array($sub_entry_written) AND !$sub_single AND $_POST['target_sub'] == $subform_id) {
		foreach($sub_entry_written as $sew) {
			array_unshift($sub_entries[$subform_id], $sew);
		}
	}

	if(!$customCaption) {
		// get the title of this subform
		// help text removed for F4.0 RC2, this is an experiment
		$subtitle = q("SELECT form_title FROM " . $xoopsDB->prefix("formulize_id") . " WHERE id_form = $subform_id");
        $subtitle = $subtitle[0]['form_title'];
	} else {
        $subtitle = $customCaption;
	}
    $helpText = ($subform_element_object AND $subform_element_object->getVar('ele_desc')) ? '<p class="subform-helptext">'.html_entity_decode($subform_element_object->getVar('ele_desc'),ENT_QUOTES).'</p>' : '';
    $col_one_caption = "<label id=\"subform-caption-f$fid-sf$subform_id\" class=\"subform-caption form-label\">" . trans($subtitle) . "</label>";
    $col_one = $col_one_caption.$helpText; // <p style=\"font-weight: normal;\">" . _formulize_ADD_HELP;

	// preopulate entries, if there are no sub_entries yet, and prepop options is selected.
    // prepop will be based on the options in an element in the subform, and should also take into account the non OOM conditional filter choices where = is the operator.
	// does not populate when the mainform entry is new, so the subform interface will be empty until the form is saved, and then the subs will populate, and be linked to the just saved mainform entry
    if($entry AND $entry != 'new' AND count((array) $sub_entries[$subform_id]) == 0 AND $subform_element_object AND $subform_element_object->ele_value['subform_prepop_element']) {

        $optionElementObject = $element_handler->get($subform_element_object->ele_value['subform_prepop_element']);

        // gather filter choices first...
				if(is_array($subformConditions)) {
						$filterValues = getFilterValuesForEntry($subformConditions, $entry);
						$filterValues = $filterValues[key($filterValues)]; // subform element conditions are always on one form only so we just take the first set of values found (filterValues are grouped by form id)
				} else {
						$filterValues = array();
				}

				// gather all the choices for the prepop element, taking into account if the filter choice for this subform instance alters the options for the prepop element
        // render the element, then read the options from the rendered element
        // this will NOT work for autocomplete boxes!
        // call displayElement, this should set the GLOBALS value that we can then check to see what options have been created for this element
        $valuesToWrite = array();
        foreach($filterValues as $elementHandle=>$value) {
            // need to set this special flag, which will cause rendered linked selectboxes to have the subform entry inclusion filters taken into account
            // ie: if this instance of the subform should only render entries where field X = 'Basic Needs', then we want to get the options that would meet that requirement
            $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'][$elementHandle] = $value;
            $valuesToWrite[$elementHandle] = $value;
        }

        // if the prepop element is a linked field that has conditions on it, we need to ensure that when it is rendered, we are taking the filter into account!!
        // SINCE THIS IS A PHANTOM NEW ENTRY THAT DOESN'T REALLY EXIST, WE CAN ABUSE THAT SITUATION TO INJECT WHATEVER VALUES WE WANT FOR WHATEVER FIELDS THAT NEED TO BE MATCHED, EVEN THOUGH THEY WON'T ACTUALLY EXIST IN THE FORM WE'RE MAKING AN ENTRY IN.
        // THIS IS RELEVANT WHEN YOU ARE SETTING THE CURLY BRACKET CONDITIONS FOR FILTERING WHAT OPTIONS WE SHOULD PAY ATTENTION TO.
        if($optionElementObject->isLinked) {
            $optionElementEleValue = $optionElementObject->getVar('ele_value');
            $optionElementFilterConditions = $optionElementEleValue[5]; // fifth key in selectboxes will be conditions for what options to include when linked. Ack!
            if(is_array($optionElementFilterConditions) AND count((array) $optionElementFilterConditions)>1) {
                // if it's not a curly bracket value, then element name is the id, and value is the term
                // if it is a curly bracket value, then element name is the curly bracket value, and value is the value that field has in the parent entry to this one we're about to create!
                $optionElementEleValue2 = formulize_linkedSourceParts($optionElementEleValue[2]);
                $optionSourceFid = $optionElementEleValue2[0];
                $filterElementHandles = convertElementIdsToElementHandles($optionElementFilterConditions[0], $optionSourceFid);
                $filterElementIds = $optionElementFilterConditions[0];
                $filterTerms = $optionElementFilterConditions[2];
                foreach($filterElementIds as $i=>$thisFilterElement) {
                    if(substr($filterTerms[$i],0,1) == "{" AND substr($filterTerms[$i],-1)=="}" AND !isset($filterValues[substr($filterTerms[$i],1,-1)])) {
                        // lookup value of this field in the parent entry
                        $prepop_source_data_handler = new formulizeDataHandler($fid);
                        $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'][substr($filterTerms[$i],1,-1)] = $prepop_source_data_handler->getElementValueInEntry($entry, substr($filterTerms[$i],1,-1));
                    } elseif(!isset($filterValues[$filterElementHandles[$i]])) {
                        $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'][$filterElementHandles[$i]] = $filterTerms[$i];
                    }
                }
            }
        }

				// disembodied render, just to get the options (out of global space, ugh)
        list($prepopElement, $prepopDisabled) = displayElement("", $subform_element_object->ele_value['subform_prepop_element'], "new", false, null, null, false);
        $prepopOptions = $GLOBALS['formulize_lastRenderedElementOptions'];

        // if there are known linking values to the main form, then write those in.
        // Otherwise...we need to add logic to make this work like the blanks do and write links after saving!!
        // Therefore, this feature will not yet work when the mainform entry is new!!
        if($element_to_write) {
					$linkingElementObject = $element_handler->get($element_to_write);
					$valuesToWrite[$linkingElementObject->getVar('ele_handle')] = $value_to_write;
        }
        foreach($prepopOptions as $optionKey=>$optionValue) {
            // get the database ready value for this option
            // write an entry with that value, and all applicable filterValues
            // need to also write the joining value to the main form!!
            // add that entry to the list of sub entries
            $valuesToWrite[$optionElementObject->getVar('ele_handle')] = prepDataForWrite($optionElementObject, $optionKey); // keys are what the form sends back for processing
            if($valuesToWrite[$optionElementObject->getVar('ele_handle')] !== "" AND $valuesToWrite[$optionElementObject->getVar('ele_handle')] !== "{WRITEASNULL}" AND $valuesToWrite[$optionElementObject->getVar('ele_handle')] !== null) {
                $proxyUser = $overrideOwnerOfNewEntries ? $mainFormOwner : false;
                if($writtenEntryId = formulize_writeEntry($valuesToWrite, 'new', 'replace', $proxyUser, true)) { // last true forces writing even when not using POST method on page request. Necessary for prepop in modal drawing.
                    secondPassWritingSubformEntryDefaults($subform_id,$writtenEntryId,array_keys($valuesToWrite));
                    $sub_entries[$subform_id][] = $writtenEntryId;
                }
            }
        }
        // IF no main form entry is actually saved in the end, then we want to delete all these subs that we have made??!!
        // We don't have to, however, they will polute the database, it's not necessary to have them around
    }

	// list the entries, including links to them and delete checkboxes

	// get the headerlist for the subform and convert it into handles
	// note big assumption/restriction that we are only using the first header found (ie: only specify one header for a sub form!)
	// setup the array of elements to draw
	if(is_array($customElements)) {
		$headingDescriptions = array();
		$headerq = q("SELECT ele_caption, ele_colhead, ele_desc, ele_id FROM " . $xoopsDB->prefix("formulize") . " WHERE ele_id IN (" . implode(", ", $customElements). ") ORDER BY ele_order");
		foreach($headerq as $thisHeaderResult) {
      if($element_handler->isElementVisibleForUser($thisHeaderResult['ele_id'])) {
				$elementsToDraw[] = $thisHeaderResult['ele_id'];
				$headingDescriptions[]  = $thisHeaderResult['ele_desc'] ? $thisHeaderResult['ele_desc'] : "";
				if($captionsForHeadings) {
					$headersToDraw[] = $thisHeaderResult['ele_caption'];
				} else {
					$headersToDraw[] = $thisHeaderResult['ele_colhead'] ? $thisHeaderResult['ele_colhead'] : $thisHeaderResult['ele_caption'];
				}
			}
		}
	} else {
		$subHeaderList = getHeaderList($subform_id);
		$subHeaderList1 = getHeaderList($subform_id, true);
		if (isset($subHeaderList[0])) {
			$headersToDraw[] = trans($subHeaderList[0]);
		}
		if (isset($subHeaderList[1])) {
			$headersToDraw[] = trans($subHeaderList[1]);
		}
		if (isset($subHeaderList[2])) {
			$headersToDraw[] = trans($subHeaderList[2]);
		}
		$elementsToDraw = array_slice($subHeaderList1, 0, 3);
	}

	$drawnHeadersOnce = false;
    static $drawnSubformBlankHidden = array();

    // 'Modal' selects the overlay behaviour for viewing/adding sub entries: the view
    // icon calls goSubModal() instead of goSub(), and add_sub() is told to reopen the
    // new entry the same way. That overlay is the right drawer now - see goSubModal()
    // in formdisplay.php - but the token is left as-is because it also travels over the
    // wire as target_sub_open_modal, which existing custom code may post.
    $viewType = ($showViewButtons == 2 OR $showViewButtons == 3) ? 'Modal' : '';
    $addViewType = ($showViewButtons == 2) ? 'Modal' : '';
    // without View buttons, the element's new_entry_mode says whether new entries open in the drawer
    if(!$showViewButtons AND $subform_element_object AND isset($subform_element_object->ele_value['new_entry_mode']) AND $subform_element_object->ele_value['new_entry_mode'] == 'drawer') {
        $addViewType = 'Modal';
    }

    // A subform is drawn in a frame of its own (.formulize-subform), like a small list: a header holding the caption
    // and the add and filter controls, a selection bar that covers the header while entries are checked (so the delete
    // and clone buttons never push the entries down when they appear), then the entries, then the page navigation.
    // The frame is put together at the end of this function, and its structure is styled in formulize.css.
    // The markup is the same in every theme, and in the printable view, where there are simply no controls,
    // checkboxes or selection bar to put in it. Themes skin it in their own stylesheets.
    $subEntriesDrawn = 0;
    $subBlanksDrawn = false;

    $col_two = "
				<div id='subform_button_controls_$subform_id$subformElementId$subformInstance' class='subform_button_controls fz-toolbar__end'>";

    // The Delete and Clone buttons, for the selection bar. Delete permission can depend on the entry (only your own, only
    // your groups'), so having some delete permission on the form only makes Delete possible. Each entry is checked with
    // user_can_delete_entry() when the entries are drawn, and Delete is left out if none of them can be deleted.
    $deleteButton = "";
    $cloneButton = "";
    $deletableSubEntries = array(); // entry ids as keys, for the entries the user can delete
    $drawSelectionBoxes = false;
		if(((count((array) $sub_entries[$subform_id])>0 AND $sub_entries[$subform_id][0] != "") OR $sub_entry_new OR is_array($sub_entry_written)) AND !strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
			if((!isset($subform_element_object->ele_value["show_delete_button"]) OR $subform_element_object->ele_value["show_delete_button"]) AND ($gperm_handler->checkRight("delete_own_entry", $subform_id, $groups, $mid) OR $gperm_handler->checkRight("delete_group_entries", $subform_id, $groups, $mid) OR $gperm_handler->checkRight("delete_other_entries", $subform_id, $groups, $mid))) {
				$deleteButton = "<input class='subform-delete-clone-buttons$subformElementId$subformInstance' type=button name=deletesubs value='" . _formulize_DELETE_CHECKED . "' onclick=\"javascript:sub_del($subform_id, '$viewType', ".intval($_GET['subformElementId']).", '$fid', '$entry');\">";
			}
			if((!isset($subform_element_object->ele_value["show_clone_button"]) OR $subform_element_object->ele_value["show_clone_button"]) AND $gperm_handler->checkRight("add_own_entry", $subform_id, $groups, $mid)) {
				$cloneButton = "<input class='subform-delete-clone-buttons$subformElementId$subformInstance' type=button name=clonesubs value='" . _formulize_CLONE_CHECKED . "' onclick=\"javascript:sub_clone($subform_id, '$viewType', ".intval($_GET['subformElementId']).", '$fid', '$entry');\">";
			}
		}

    // if the 'add x entries button' should be hidden or visible
    $hidingAddEntries = false;
		if($hideaddentries == 'hideaddentries'
			OR (
				intval($subform_element_object->ele_value["addButtonLimit"])
				AND count((array) $sub_entries[$subform_id]) >= intval($subform_element_object->ele_value["addButtonLimit"])
			)) {
      $hidingAddEntries = true;
    }

    $allowed_to_add_entries = false;
    if ("subform" == $hideaddentries OR 1 == $hideaddentries) {
			// for compatability, accept '1' which is the old value which corresponds to the new use-subform-permissions (saved as "subform")
			// user can add entries if they have permission on the sub form
			$allowed_to_add_entries = $gperm_handler->checkRight("add_own_entry", $subform_id, $groups, $mid);
    } else {
			// user can add entries if they have permission on the main form
			// the user should only be able to add subform entries if they can *edit* the main form entry, since adding a subform entry
			// is like editing the main form entry. otherwise they could add subform entries on main form entries owned by other users
			$allowed_to_add_entries = formulizePermHandler::user_can_edit_entry($fid, $uid, $entry);
    }

    if ($allowed_to_add_entries AND !strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
        if ($allowed_to_add_entries AND !$hidingAddEntries AND count((array) $sub_entries[$subform_id]) == 1 AND $sub_entries[$subform_id][0] === "" AND $sub_single) {
            $col_two .= "<input type=button class='formulize-subform__add-button' name=addsub value='". _formulize_ADD_ONE . "' onclick=\"javascript:add_sub('$subform_id', 1, ".$subformElementId.$subformInstance.", '$frid', '$fid', '$entry', '$subformElementId', '$addViewType', ".(isset($_GET['subformElementId']) ? intval($_GET['subformElementId']) : 0).");\">";
        } elseif(!$sub_single) {
            $use_simple_add_one_button = (isset($subform_element_object->ele_value["simple_add_one_button"]) ? 1 == $subform_element_object->ele_value["simple_add_one_button"] : false);
            // in the frame, the button, the count box and the text after it are one joined control that reads as a sentence: Add [3] entries
            $subformAddGroup = ($allowed_to_add_entries AND !$hidingAddEntries AND !$use_simple_add_one_button);
            if($subformAddGroup) {
                $col_two .= "<span class='formulize-subform__add'>";
            }
            if($allowed_to_add_entries AND !$hidingAddEntries) {
                $col_two .= "<input type=button class='formulize-subform__add-button' name=addsub value='".($use_simple_add_one_button ? trans($subform_element_object->ele_value['simple_add_one_button_text']) : _formulize_ADD)."' onclick=\"javascript:add_sub('$subform_id', jQuery('#addsubentries".$subform_id.$subformElementId.$subformInstance."').val(), ".$subformElementId.$subformInstance.", '$frid', '$fid', '$entry', '$subformElementId', '$addViewType', ".(isset($_GET['subformElementId']) ? intval($_GET['subformElementId']) : 0).");\">";
            }
            if ($allowed_to_add_entries AND !$hidingAddEntries AND $use_simple_add_one_button) {
                $col_two .= "<input type=\"hidden\" name=addsubentries$subform_id$subformElementId$subformInstance id=addsubentries$subform_id$subformElementId$subformInstance value=\"1\">";
            } elseif($allowed_to_add_entries AND !$hidingAddEntries) {
                $col_two .= "<input type=text name=addsubentries$subform_id$subformElementId$subformInstance id=addsubentries$subform_id$subformElementId$subformInstance value=1 size=2 maxlength=2>";
                $col_two .= $subformAddGroup ? "<span class='formulize-subform__add-unit'>$addEntriesText</span></span>" : $addEntriesText;
            }
        }
    }

		$col_two .= "</div>";

		// a filter for existing entries. It is a search box at the end of the frame's header, before the Add control and
		// divided from it. Enter applies it, by redrawing just this subform (formulizeSubformRedraw below), so nothing is
		// saved and it works the same in the drawer. The printable view has no controls.
		$frameFilter = "";
    if($subform_element_object AND isset($subform_element_object->ele_value["UserFilterByElement"]) AND $subform_element_object->ele_value["UserFilterByElement"] AND !strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
			$filterElementObject = $element_handler->get($subform_element_object->ele_value["UserFilterByElement"]);
      $filterElementName = ($subform_element_object->ele_value[4] ? $filterElementObject->getVar('ele_caption') : $filterElementObject->getUIName());
      $filterSearchValue = htmlspecialchars(strip_tags(str_replace("'","&#039;",$_POST['subformFilterBox_'.$subformInstance])));
      // in the frame's header there is no room for the sentence beside the box, so the box has a short placeholder,
      // and the sentence is its label for screen readers and its tooltip
      $filterSearchLabel = htmlspecialchars(strip_tags(rtrim(sprintf(_formulize_SUBFORM_FILTER_SEARCH, $filterElementName), ': ')), ENT_QUOTES);
      $filterSearchPlaceholder = htmlspecialchars(strip_tags(sprintf(defined('_formulize_SUBFORM_FILTER_PLACEHOLDER') ? _formulize_SUBFORM_FILTER_PLACEHOLDER : 'Filter by %s', $filterElementName)), ENT_QUOTES);
      $filterSearchIcon = "<svg class='formulize-subform__filter-icon' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'><circle cx='11' cy='11' r='7'/><path d='m20 20-3.5-3.5'/></svg>";
      $frameFilter = "<div class='subform-filter-search formulize-subform__filter'>$filterSearchIcon<input type='text' name='subformFilterBox_$subformInstance' value='$filterSearchValue' placeholder='$filterSearchPlaceholder' title='$filterSearchLabel' aria-label='$filterSearchLabel' autocomplete='off' onkeydown=\"if(event.key == 'Enter') { event.preventDefault(); formulizeSubformRedraw".$subformElementId.$subformInstance."({}); }\"/></div>";
		}

	// everything so far is the controls, which go in the frame's header. From here on, $col_two is the entries.
	$frameControls = $col_two;
	$col_two = "";
	$subEntriesBeforeLimit = count((array) $sub_entries[$subform_id]);

	// construct the limit based on what is passed in via $numberOfEntriesToDisplay and $firstRowToDisplay
	$limitClause = "";
	$pageNav = "";
	$numberOfEntriesToDisplay = $numberOfEntriesToDisplay ? $numberOfEntriesToDisplay : (isset($subform_element_object->ele_value['numberOfEntriesPerPage']) ? $subform_element_object->ele_value['numberOfEntriesPerPage'] : 0);
	if($numberOfEntriesToDisplay AND $numberOfEntriesToDisplay < count($sub_entries[$subform_id])) {
		$firstRowToDisplay = intval($firstRowToDisplay);
		if(isset($_POST['formulizeFirstRowToDisplay']) AND isset($_POST['formulizeSubformPagingInstance']) AND $_POST['formulizeSubformPagingInstance'] == $subformElementId.$subformInstance) {
			$firstRowToDisplay = intval($_POST['formulizeFirstRowToDisplay']);
		}
		$limitClause = "LIMIT $firstRowToDisplay, ".intval($numberOfEntriesToDisplay);

		$lastPageNumber = ceil(count($sub_entries[$subform_id]) / $numberOfEntriesToDisplay);
		$firstDisplayPageNumber = ($firstRowToDisplay / $numberOfEntriesToDisplay) + 1 - 4;
		$lastDisplayPageNumber = ($firstRowToDisplay / $numberOfEntriesToDisplay) + 1 + 4;
		$firstDisplayPageNumber = $firstDisplayPageNumber < 1 ? 1 : $firstDisplayPageNumber;
		$lastDisplayPageNumber = $lastDisplayPageNumber > $lastPageNumber ? $lastPageNumber : $lastDisplayPageNumber;
		// the controls are the ones a list of entries has, from the theme's pageNavControls template, so a paged subform
		// looks like a paged list in every theme. Beside them, as on a list, which entries are showing.
		$currentPageNumber = intval($firstRowToDisplay / $numberOfEntriesToDisplay) + 1;
		$pageStarts = array();
		for($pageNumber = 1; $pageNumber <= $lastPageNumber; $pageNumber++) {
			$pageStarts[$pageNumber] = ($pageNumber - 1) * $numberOfEntriesToDisplay;
		}
		$firstEntryNumber = $firstRowToDisplay + 1;
		$lastEntryNumber = min($firstRowToDisplay + $numberOfEntriesToDisplay, $subEntriesBeforeLimit);
		$pageNavFunction = 'gotoSubPage'.$subformElementId.$subformInstance;
		if(!function_exists('renderVariableTemplate')) { include_once XOOPS_ROOT_PATH.'/modules/formulize/class/screen.php'; }
		$pageNavControls = renderVariableTemplate('pageNavControls', 'listOfEntries', array(
			'currentPage'            => $currentPageNumber,
			'totalPages'             => $lastPageNumber,
			'numberPerPage'          => $numberOfEntriesToDisplay,
			'totalEntries'           => $subEntriesBeforeLimit,
			'pageStart'              => $firstRowToDisplay,
			'firstEntry'             => $firstEntryNumber,
			'lastEntry'              => $lastEntryNumber,
			'firstDisplayPage'       => $firstDisplayPageNumber,
			'lastDisplayPage'        => $lastDisplayPageNumber,
			'pageStarts'             => $pageStarts,
			'jsFunction'             => $pageNavFunction,
			'entriesPerPageSelector' => null,
		));
		if($pageNavControls === false) {
			$pageNavControls = formulize_buildPageNavMarkup($pageNavFunction, $numberOfEntriesToDisplay, $firstRowToDisplay, $firstDisplayPageNumber, $lastDisplayPageNumber, $lastPageNumber, _formulize_DMULTI_PAGE.":");
		}
		$totalFormat = _AM_FORMULIZE_LOE_TOTAL;
		$firstPlaceholder = strpos($totalFormat, '%d');
		$totalLabel = $firstPlaceholder !== false ? substr($totalFormat, 0, $firstPlaceholder) : '';
		$totalNumbersFormat = $firstPlaceholder !== false ? substr($totalFormat, $firstPlaceholder) : $totalFormat;
		$pageNavTotal = "<span class=\"page-navigation-total\"><span class=\"page-navigation-total__label\">".$totalLabel."</span>".sprintf($totalNumbersFormat, $firstEntryNumber, $lastEntryNumber, $subEntriesBeforeLimit)."</span>";
		$pageNav = "<div class='formulize-subform__foot-start'>$pageNavTotal</div><div class='formulize-subform__foot-end'>$pageNavControls</div>";
	}

	// $pageNav goes in the frame's footer, see the end of the function

	// Each row of a subform table ends in an unstyled spacer cell, the same .formulize-spacer mechanism that
	// entriesdisplay.php uses for list views (issue #920, following #919). A theme that sizes the columns to their
	// content (width: 1% on the cells, see the Lyris style.css) has the spacer absorb the leftover width, so a table
	// narrower than its container still visually reaches the far edge. A theme that doesn't can hide it.
	$subformSpacerHeaderCell = "<th class='formulize-spacer'></th>\n";
	$subformSpacerCell = "<td class='formulize-spacer'></td>\n";

	if($rowsOrForms=="row" OR $rowsOrForms =='') {
		$subformTableScopeId = "formulize-subform-table-scrollbox-$subform_id$subformElementId$subformInstance";
		if($subform_element_object AND intval($subform_element_object->ele_value['edit_icon_style']) == FORMULIZE_EDIT_ICON_STYLE_MAGNIFIER) {
			formulize_printIconStyleOverride("#$subformTableScopeId", '--formulize-loe-icon', 'f114'); // magnifying glass
		}
		$col_two .= "<div class='formulize-subform-table-scrollbox' id='$subformTableScopeId'><table id=\"formulize-subform-table-$subform_id\" class=\"formulize-subform-table\">";
	} else {
		$col_two .= "";
		if(!strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
            $styleDisplayNone = $rowsOrForms == 'flatform' ? "" : "style=\"display: none;\"";
            $accordionClassName = $rowsOrForms == 'flatform' ? "subform-flatform-container" : "subform-accordion-container";
			$col_two .= "<div id=\"subform-$subformElementId$subformInstance\" class=\"$accordionClassName\" subelementid=\"$subformElementId$subformInstance\" $styleDisplayNone>";
		}
		$col_two .= "<input type='hidden' name='subform_entry_".$subformElementId.$subformInstance."_active' id='subform_entry_".$subformElementId.$subformInstance."_active' value='' />";
	}

	$deFrid = $frid ? $frid : ""; // need to set this up so we can pass it as part of the displayElement function, necessary to establish the framework in case this is a framework and no subform element is being used, just the default draw-in-the-one-to-many behaviour

	// if there's been no form submission, and there's no sub_entries, and there are default blanks to show, then do everything differently -- sept 8 2007

    // check if there is a ! flag on the $defaultblanks value
    // if so, we always show blanks as long as there are no subform entries already
    $ignoreFormSubmitted = false;
    if(substr($defaultblanks, -1) == '!') {
        $defaultblanks = intval(substr($defaultblanks, 0, -1));
        $ignoreFormSubmitted = true;
    } else {
        $defaultblanks = intval($defaultblanks);
    }
    // no blanks when a form is its own subform...the blank entries and the main entry would be new entries in the same form, and saving those together is not supported yet (the main entry gets treated as one of the blanks)
    if($subform_id == $fid) {
        $defaultblanks = 0;
    }

	if((!isset($_POST['form_submitted']) OR !$_POST['form_submitted'] OR $ignoreFormSubmitted) AND count((array) $sub_entries[$subform_id]) == 0 AND $defaultblanks > 0 AND ($rowsOrForms == "row"  OR $rowsOrForms =='')) {

        if(!isset($GLOBALS['formulize_globalDefaultBlankCounter'])) {
            $GLOBALS['formulize_globalDefaultBlankCounter'] = -1;
        }
		for($i=0;$i<$defaultblanks;$i++) {

            $GLOBALS['formulize_globalDefaultBlankCounter'] = $GLOBALS['formulize_globalDefaultBlankCounter'] + 1;
            $subEntriesDrawn++;
            $subBlanksDrawn = true;

				// nearly same header drawing code as in the 'else' for drawing regular entries
				if(!$drawnHeadersOnce) {
					$col_two .= "<tr><td>\n";
                    if(!isset($drawnSubformBlankHidden[$subform_id])) {
                        $col_two .= "<input type=\"hidden\" name=\"formulize_subformValueSource_$subform_id\" value=\"$value_source\">\n";
                        $col_two .= "<input type=\"hidden\" name=\"formulize_subformValueSourceForm_$subform_id\" value=\"$value_source_form\">\n";
                        $col_two .= "<input type=\"hidden\" name=\"formulize_subformValueSourceEntry_$subform_id"."[]\" value=\"$entry\">\n";
                        $col_two .= "<input type=\"hidden\" name=\"formulize_subformElementToWrite_$subform_id\" value=\"$element_to_write\">\n";
                        $col_two .= "<input type=\"hidden\" name=\"formulize_subformSourceType_$subform_id\" value=\"".$elementq[0]['fl_common_value']."\">\n";
                        $col_two .= "<input type=\"hidden\" name=\"formulize_subformId_$subform_id\" value=\"$subform_id\">\n"; // this is probably redundant now that we're tracking sfid in the names of the other elements
                        $drawnSubformBlankHidden[$subform_id] = true;
                    }
					$col_two .= "</td>\n";
					$col_two .= drawRowSubformHeaders($headersToDraw, $headingDescriptions, $subformElementId."-".$subformInstance);
					$col_two .= $subformSpacerHeaderCell;
					$col_two .= "</tr>\n";
					$drawnHeadersOnce = true;
				}
				$col_two .= "<tr>\n<td>";
				$col_two .= "</td>\n";
				include_once XOOPS_ROOT_PATH . "/modules/formulize/include/elementdisplay.php";
				foreach($elementsToDraw as $thisele) {
					if($thisele) {
						$unsetDisabledFlag = false;
						if($subform_element_object AND ($subform_element_object->getVar('subformListings') OR in_array($thisele, explode(',',(string)$subform_element_object->ele_value['disabledelements'])))) {
								$unsetDisabledFlag = !isset($GLOBALS['formulize_forceElementsDisabled']);
								$GLOBALS['formulize_forceElementsDisabled'] = true;
						}
						ob_start();
						// critical that we *don't* ask for displayElement to return the element object, since this way the validation logic is passed back through the global space also (ugh).  Otherwise, no validation logic possible for subforms.
						$renderResult = displayElement($deFrid, $thisele, "subformCreateEntry_".$GLOBALS['formulize_globalDefaultBlankCounter']."_".$subformElementId);
						$col_two_temp = ob_get_contents();
						ob_end_clean();
                        if($unsetDisabledFlag) { unset($GLOBALS['formulize_forceElementsDisabled']); }
						if($col_two_temp OR $renderResult == "rendered" OR $renderResult == "rendered-disabled") { // only draw in a cell if there actually is an element rendered (some elements might be rendered as nothing (such as derived values)
                            $textAreaClass = '';
                            if($elementObject = _getElementObject($thisele)) {
                                $textAreaClass = $elementObject->getVar('ele_type') == 'textarea' ? ' subform-textarea-element' : '';
                            }
							$col_two .= "<td class='formulize_subform_".$thisele.$textAreaClass."'>$col_two_temp</td>\n";
						} else {
							$col_two .= "<td></td>";
						}
					}
				}
				$col_two .= $subformSpacerCell;
				$col_two .= "</tr>\n";

		}

	} elseif(count((array) $sub_entries[$subform_id]) > 0) {

        $sortClause = " sub.entry_id ";
        $joinClause = "";
        if(isset($subform_element_object->ele_value["SortingElement"]) AND $subform_element_object->ele_value["SortingElement"]) {
            $sortElementObject = $element_handler->get($subform_element_object->ele_value["SortingElement"]);
            $sortDirection = $subform_element_object->ele_value["SortingDirection"] == "DESC" ? "DESC" : "ASC";
            $sortTablePrefix = $sortElementObject->isLinked ? 'source' : 'sub';
            // if linked, go join to the source element
            if($sortTablePrefix == 'source') {
                $sortEleValue = $sortElementObject->getVar('ele_value');
                $sortEleValue2Parts = formulize_linkedSourceParts($sortEleValue[2]);
                $sourceFid = $sortEleValue2Parts[0];
                $sourceHandle = $sortEleValue2Parts[1];
                $sourceFormObject = $form_handler->get($sourceFid);
                $joinClause = " LEFT JOIN ".$xoopsDB->prefix("formulize_".$sourceFormObject->getVar('form_handle'))." as source ON sub.`".$sortElementObject->getVar('ele_handle')."` = source.entry_id ";
                $sortClause = " source.`$sourceHandle` ".$sortDirection;
            } else {
                $sortClause = " $sortTablePrefix.`".$sortElementObject->getVar('ele_handle')."` ".$sortDirection;
            }
        }

        // apply any filter from the user if applicable
        // if no start state given, then show nothing
        $filterClause = "";
        if(isset($subform_element_object->ele_value["UserFilterByElement"]) AND $subform_element_object->ele_value["UserFilterByElement"]) {
            $matchingEntryIds = array();
            if(isset($_POST['subformFilterBox_'.$subformInstance]) AND $_POST['subformFilterBox_'.$subformInstance]) {
                $filterElementObject = $element_handler->get($subform_element_object->ele_value["UserFilterByElement"]);
                $matchingEntries = gatherDataset($subform_id, filter: $filterElementObject->getVar('ele_handle').'/**/'.htmlspecialchars(strip_tags(trim($_POST['subformFilterBox_'.$subformInstance])), ENT_QUOTES), frid: 0);
                foreach($matchingEntries as $matchingEntry) {
                    $matchingEntryIds = array_merge($matchingEntryIds, getEntryIds($matchingEntry, $subform_id));
                }
                if(count($matchingEntryIds)>0) {
                    $filterClause = " AND sub.entry_id IN (".implode(",", $matchingEntryIds).")";
                } else {
                    $filterClause = " AND false ";
                }
            } elseif(!isset($subform_element_object->ele_value["FilterByElementStartState"]) OR $subform_element_object->ele_value["FilterByElementStartState"] == 0) {
                $filterClause = " AND false ";
            }
        }

		$sformObject = $form_handler->get($subform_id);
		$subEntriesOrderSQL = "SELECT sub.entry_id FROM ".$xoopsDB->prefix("formulize_".$sformObject->getVar('form_handle'))." as sub $joinClause WHERE sub.entry_id IN (".implode(",", $sub_entries[$subform_id]).") $filterClause ORDER BY $sortClause $limitClause";
		if($subEntriesOrderRes = $xoopsDB->query($subEntriesOrderSQL)) {
			$sub_entries[$subform_id] = array();
			while($subEntriesOrderArray = $xoopsDB->fetchArray($subEntriesOrderRes)) {
				$sub_entries[$subform_id][] = $subEntriesOrderArray['entry_id'];
			}
		}

		$currentSubformInstance = $subformInstance;

        // which of the entries on this page the user can delete. An entry gets a checkbox if it can be deleted, or if it
        // can be cloned, which needs only permission to add entries. formdisplay.php checks each one again before deleting.
        if($deleteButton) {
            foreach($sub_entries[$subform_id] as $sub_ent) {
                if(formulizePermHandler::user_can_delete_entry($subform_id, $uid, $sub_ent)) {
                    $deletableSubEntries[$sub_ent] = true;
                }
            }
        }
        $drawSelectionBoxes = (($cloneButton OR $deletableSubEntries) AND !strstr($_SERVER['PHP_SELF'], "formulize/printview.php"));

		// if there is a display screen for this subform, the entries' links go to their alternate URLs in it, if it has them
		$displayScreenObject = false;
		if(!formulize_isEmbeddedRequest() AND $display_screen = get_display_screen_for_subform($subform_element_object)) {
			$subScreen_handler = xoops_getmodulehandler('screen', 'formulize');
			$displayScreenObject = $subScreen_handler->get($display_screen);
		}

		foreach($sub_entries[$subform_id] as $sub_ent) {

						// only show sub entries the user has permission to view
						if(security_check($subform_id, $sub_ent) == false) {
							continue;
						}

            // validate that the sub entry has a value for the key field that it needs to (in cases where there is a sub linked to a main and a another sub (ie: it's a sub sub of a sub, and a sub of the main, at the same time, we don't want to draw in entries in the wrong place -- they will be part of the sub_entries array, because they are part of the dataset, but they should not be part of the UI for this subform instance!)
            // $element_to_write is the element in the subform that needs to have a value
            // Also, strange relationship config possible where the same sub is linked to the main via two fields. This should only be done when no new entries are being created! Or else we won't know which key element to use for writing, but anyway we can still validate the entries against both possible linkages
            if($element_to_write AND !$subFormKeyElementValue = $data_handler->getElementValueInEntry($sub_ent, $element_to_write)
               AND (!$alt_element_to_write OR !$altSubFormKeyElementValue = $data_handler->getElementValueInEntry($sub_ent, $alt_element_to_write))) {
                continue;
            }

			if($sub_ent != "") {

				$subEntriesDrawn++;

				// the entry's checkbox, if it can be deleted or cloned. data-deletable lets showHideDeleteClone hide Delete
				// while an entry that can only be cloned is checked.
				$selectionBox = "";
				$subEntryDeletable = isset($deletableSubEntries[$sub_ent]);
				if($sub_ent !== "new" AND $drawSelectionBoxes AND ($cloneButton OR $subEntryDeletable)) {
					$selectionBox = "<input type=checkbox class='delbox' name=delbox$sub_ent value=$sub_ent data-deletable='".($subEntryDeletable ? 1 : 0)."' onclick='showHideDeleteClone($subformElementId$subformInstance);'></input>";
				}

				if($rowsOrForms=='row' OR $rowsOrForms =='') {

					if(!$drawnHeadersOnce) {
						$col_two .= "<tr>";
                        if ($sub_ent !== "new" AND $drawSelectionBoxes) {
                            // a box that checks or unchecks every entry (see formulizeSubformSelectAll below)
                            $selectAllBox = "<input type='checkbox' class='formulize-subform__select-all' aria-label='".htmlspecialchars(_formulize_DE_SELALL, ENT_QUOTES)."' title='".htmlspecialchars(_formulize_DE_SELALL, ENT_QUOTES)."' onclick='formulizeSubformSelectAll($subformElementId$subformInstance, this.checked);'>";
                            $col_two .= "<th class='subentry-delete-cell'>$selectAllBox</th>\n";
                        }
                        if($showViewButtons AND !strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) { $col_two .= "<th class='subentry-view-cell'></th>\n"; }
						$col_two .= drawRowSubformHeaders($headersToDraw, $headingDescriptions, $subformElementId."-".$subformInstance);
						$col_two .= $subformSpacerHeaderCell;
						$col_two .= "</tr>\n";
						$drawnHeadersOnce = true;
					}
                    $subElementId = is_object($subform_element_object) ? $subform_element_object->getVar('ele_id') : 0;
					$col_two .= "<tr class='row-".$sub_ent."-".$subElementId."'>\n";
					// check to see if we draw a delete box or not
					if ($sub_ent !== "new" AND $drawSelectionBoxes) {
						// note: if the delete and clone buttons are hidden, then these checkboxes are hidden as well. An entry
						// that can't be deleted or cloned gets an empty cell, so the columns still line up.
						$col_two .= "<td class='subentry-delete-cell'>$selectionBox</td>";
					}
					$additionalParams = $viewType == 'Modal' ? "'$frid', '$fid', '$entry', $subElementId, 0" : $subElementId;
					if($showViewButtons AND !strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
						$visualURL = ($displayScreenObject AND is_numeric($sub_ent)) ? formulize_buildAlternateURL(formulize_alternateURLParts($displayScreenObject, $sub_ent)) : '';
						$col_two .= "<td class='subentry-view-cell'><a href='$visualURL' class='loe-edit-entry' id='view".$sub_ent."' onclick=\"javascript:goSub".$viewType."('$sub_ent', '$subform_id', $additionalParams);return false;\">&nbsp;</a></td>\n";
					}
					include_once XOOPS_ROOT_PATH . "/modules/formulize/include/elementdisplay.php";
					foreach($elementsToDraw as $thisele) {
						if($thisele) {
							$unsetDisabledFlag = false;
							if($subform_element_object AND ($subform_element_object->getVar('ele_type') == 'subformListings' OR in_array($thisele, explode(',',(string) $subform_element_object->ele_value['disabledelements'])))) {
									$unsetDisabledFlag = !isset($GLOBALS['formulize_forceElementsDisabled']);
									$GLOBALS['formulize_forceElementsDisabled'] = true;
							}
							ob_start(function($string) { return $string; }); // set closure output buffer, so this element will never be catalogued as a conditional element. See catalogConditionalElement function for details.
							// critical that we *don't* ask for displayElement to return the element object, since this way the validation logic is passed back through the global space also (ugh).  Otherwise, no validation logic possible for subforms.
							$renderResult = displayElement($deFrid, $thisele, $sub_ent);
							$col_two_temp = trim(ob_get_contents());
							ob_end_clean();
                            if($unsetDisabledFlag) { unset($GLOBALS['formulize_forceElementsDisabled']); }
							if($col_two_temp OR $renderResult == "rendered" OR $renderResult == "rendered-disabled") { // only draw in a cell if there actually is an element rendered (some elements might be rendered as nothing (such as derived values)
                                $textAlign = "";
                                if(is_numeric($col_two_temp)) {
                                    $col_two_temp = formulize_numberFormat($col_two_temp, $thisele);
                                    $textAlign = " right-align-text";
                                }
                                $textAreaClass = '';
                                if($elementObject = _getElementObject($thisele)) {
                                    $textAreaClass = $elementObject->getVar('ele_type') == 'textarea' ? ' subform-textarea-element' : '';
                                }
								$col_two .= "<td class='formulize_subform_".$thisele."$textAlign$textAreaClass'>$col_two_temp</td>\n";
							} else {
								$col_two .= "<td></td>";
							}
						}
					}
					$col_two .= $subformSpacerCell;
					$col_two .= "</tr>\n";

                } else { // display the full form

					$headerValues = array();
					foreach($elementsToDraw as $thisele) {
						$value = $data_handler->getElementValueInEntry($sub_ent, $thisele);
						$element_object = _getElementObject($thisele);
						$headerHandle = $element_object->getVar("ele_handle");
						$value = prepvalues($value, $headerHandle, $sub_ent); // may be an array if the element allows multiple selections (checkboxes, multiselect list boxes, etc)
						// The header is a read-only display of entry data, so it follows the read-only rule: PURIFY, not escape.
						// See formulizeElementsHandler::makeValueSafeForReadOnlyDisplay(). That is also how these same values are
						// shown when this subform is drawn as rows (the elements are rendered disabled), so both modes agree.
						// undoAllHTMLChars first decodes any entities in the stored/intake-escaped value, so the purifier sees the
						// raw markup rather than encoded text. Multi-value parts are passed as an array and joined by the
						// method, so each part is made safe on its own and our " - " joiner is never filtered as content.
						$value = is_array($value) ? array_map(function($part) { return is_string($part) ? undoAllHTMLChars($part) : $part; }, $value) : undoAllHTMLChars($value);
						$headerElementHandler = xoops_getmodulehandler($element_object->getVar('ele_type').'Element', 'formulize');
						if(is_a($headerElementHandler, 'formulizeBaseClassForListsElementHandler') AND $headerElementHandler->linkedFileElementsInLists($element_object)) {
							// linked entries that include files get thumbnails, with no links because the header is something to click already
							$headerValues[] = implode(" - ", array_map(function($part) use ($headerElementHandler, $element_object, $headerHandle, $sub_ent) {
								return $headerElementHandler->composeLinkedFiles($headerElementHandler->makeValueSafeForReadOnlyDisplay($part, $headerHandle, $sub_ent), $element_object, makeLinks: false);
							}, (array) $value));
						} else {
							$headerValues[] = $element_handler->makeValueSafeForReadOnlyDisplay($value, $headerHandle, $sub_ent, " - ");
						}
					}
					$headerToWrite = implode(" &mdash; ", $headerValues);
					if(str_replace(" &mdash; ", "", $headerToWrite) == "") {
						$headerToWrite = _AM_ELE_SUBFORM_NEWENTRY_LABEL;
					}

					// check to see if we draw a delete box or not
					$deleteBox = $selectionBox ? $selectionBox."&nbsp;&nbsp;" : "";

					if(!strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
                        $flatformClass = ($rowsOrForms == 'flatform') ? 'subform-flatform' : '';
						$col_two .= "<div class=\"subform-deletebox\">$deleteBox</div><div class=\"subform-entry-container $flatformClass\" id=\"subform-".$subform_id."-"."$sub_ent\">";
                        if($rowsOrForms == 'flatform') {
                            // the entry's name, over its form: one element of its own, since a
                            // paragraph can't hold another, and a heading's level isn't known here
                            $col_two .= "<div class=\"subform-header flatform-name\">".$headerToWrite."</div>";
                        } else {
                            // the accordion's header, which jQuery UI finds by p.subform-header
                            $col_two .= "<p class=\"subform-header\"><a class=\"accordion-name-anchor\" href=\"#\"><span class=\"accordion-name\">".$headerToWrite."</span></a></p>";
                        }
                        $col_two .= "<div class=\"accordion-content content\">";
					}
					ob_start();
					$GLOBALS['formulize_inlineSubformFrid'] = $frid;
                    if ($display_screen = get_display_screen_for_subform($subform_element_object)) {
                        $subScreen_handler = xoops_getmodulehandler('screen', 'formulize');
                        $subScreenObject = $subScreen_handler->get($display_screen);
                        $subScreen_handler = xoops_getmodulehandler($subScreenObject->getVar('type').'Screen', 'formulize');
                        $subScreenObject = $subScreen_handler->get($display_screen);
                        $subScreen_handler->render($subScreenObject, $sub_ent, null, true); // null is settings, true is elements only
                    } else {
                        $renderResult = displayForm($subform_id, $sub_ent, "", "",  "", "", "formElementsOnly");
                    }
					if(!$nestedSubform) {
						unset($GLOBALS['formulize_inlineSubformFrid']);
					}
					$col_two_temp = ob_get_contents();
					ob_end_clean();
					$col_two .= $col_two_temp;
					if(!strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
						$col_two .= "</div>\n</div>\n";
					}
				}
			}
		}

		$subformInstance = $currentSubformInstance; // instance counter might have changed because the form could include other subforms
	}

	if($rowsOrForms=='row' OR $rowsOrForms =='') {
		// complete the table if we're drawing rows
		$col_two .= "</table></div>";
	} elseif(!strstr($_SERVER['PHP_SELF'], "formulize/printview.php")) {
        // close of the subform-accordion-container, unless we're on a printable view
		$col_two .= "</div>\n";
	}

	$frameInstance = $subformElementId.$subformInstance;
	$frameMode = ($rowsOrForms == 'row' OR $rowsOrForms == '') ? 'row' : $rowsOrForms;
	// the number of entries, beside the caption: all of them when they are paged, and none when the rows are blanks waiting to be filled in
	$frameCount = "";
	if($subEntriesDrawn AND !$subBlanksDrawn) {
		$frameCount = "<span class='formulize-subform__count'>".($limitClause ? $subEntriesBeforeLimit : $subEntriesDrawn)."</span>";
	}
	$frameEmpty = "";
	if(!$subEntriesDrawn) {
		$frameEmpty = "<p class='formulize-subform__empty'>".(defined('_formulize_SUBFORM_NO_ENTRIES') ? _formulize_SUBFORM_NO_ENTRIES : 'No entries yet')."</p>";
	}
	// the selection bar, placed over this subform's header while entries are checked
	$frameSelectionBar = "";
	if(!$deletableSubEntries) {
		$deleteButton = "";
	}
	$selectionButtons = $deleteButton.$cloneButton;
	if($selectionButtons) {
		$frameSelectionBar = "
		<div class='fz-toolbar formulize-subform__selbar'>
			<div class='fz-toolbar__start'>
				<input type='button' class='formulize-subform__clear' value='".htmlspecialchars(_formulize_FILTERPOP_CLEAR, ENT_QUOTES)."' onclick='formulizeSubformSelectAll($frameInstance, false);'>
				<span class='formulize-subform__selection-count'></span>
			</div>
			<div class='fz-toolbar__end'>$selectionButtons</div>
		</div>";
	}
	$col_two = "
	<div class='formulize-subform formulize-subform--$frameMode".($subEntriesDrawn ? "" : " formulize-subform--empty")."' id='formulize-subform-$frameInstance'>
		<div class='formulize-subform__top'>
			<div class='fz-toolbar formulize-subform__head'>
				<div class='fz-toolbar__start formulize-subform__heading'>
					<div class='formulize-subform__title'>$col_one_caption$frameCount</div>
					$helpText
				</div>
				$frameFilter
				$frameControls
			</div>$frameSelectionBar
		</div>
		<div class='formulize-subform__body'>$col_two$frameEmpty</div>
		".($pageNav ? "<div class='formulize-subform__foot'>$pageNav</div>" : "")."
	</div>";
	$col_one = ""; // the caption is in the frame's header

	  $subformJS = '';
    if($rowsOrForms=='form') { // if we're doing accordions, put in the JS, otherwise it's flat-forms
        $subformJS .= "
            jQuery(document).ready(function() {
                jQuery(\"#subform-$subformElementId$subformInstance\").accordion({
                    heightStyle: 'content',
                    autoHeight: false, // legacy
                    collapsible: true, // sections can be collapsed
                    active: ";
                    if(isset($_POST['target_sub_instance']) AND $_POST['target_sub_instance'] == $subformElementId.$subformInstance AND isset($_POST['target_sub']) AND $_POST['target_sub'] == $subform_id) {
                        $subformJS .= count((array) $sub_entries[$subform_id])-$_POST['numsubents'];
                    } elseif(isset($_POST['subform_entry_'.$subformElementId.$subformInstance.'_active']) AND is_numeric($_POST['subform_entry_'.$subformElementId.$subformInstance.'_active'])) {
                        $subformJS .= $_POST['subform_entry_'.$subformElementId.$subformInstance.'_active'];
                    } else {
                        $subformJS .= 'false';
                    }
                    $subformJS .= ",
                    header: \"> div > p.subform-header\",
                    // some versions of jQuery UI leave the overflow they hide while an entry opens on it once it is open,
                    // which would keep the entry from showing what reaches past its edge (see formulize.css)
                    activate: function(event, ui) { ui.newPanel.css('overflow', ''); }
                });
                jQuery(\"#subform-$subformElementId$subformInstance\").fadeIn();
            });
        ";
    }
    // In the frame, checking an entry shows the selection bar over the subform's header, with the number checked.
    // Only this subform's own boxes count, not those of a subform nested in one of its entries.
    $subformJS .= "
    function formulizeSubformBoxes(frame) {
        return frame.find('.delbox').filter(function() { return jQuery(this).closest('.formulize-subform')[0] === frame[0]; });
    }
    function showHideDeleteClone(elementInstance) {
        var frame = jQuery('#formulize-subform-'+elementInstance);
        var boxes = formulizeSubformBoxes(frame);
        var checked = boxes.filter(':checked').length;
        var bar = frame.children('.formulize-subform__top').children('.formulize-subform__selbar');
        bar.toggleClass('is-active', checked > 0);
        bar.find('.formulize-subform__selection-count').text(".json_encode(_formulize_FILTERPOP_SELECTED).".replace('%s', checked));
        // Delete only while every checked entry can be deleted. The others are there to be cloned.
        bar.find(\"input[name='deletesubs']\").toggle(boxes.filter(':checked').filter(\"[data-deletable='0']\").length == 0);
        frame.find('.formulize-subform__select-all').filter(function() { return jQuery(this).closest('.formulize-subform')[0] === frame[0]; }).prop('checked', checked > 0 && checked == boxes.length);
    }
    function formulizeSubformSelectAll(elementInstance, state) {
        formulizeSubformBoxes(jQuery('#formulize-subform-'+elementInstance)).prop('checked', state);
        showHideDeleteClone(elementInstance);
    }
    if(window.jQuery) { jQuery(function() { showHideDeleteClone('".$subformElementId.$subformInstance."'); }); } // boxes the browser kept checked across a reload (the printable view loads no jQuery, and has no boxes)
    ";
    $subformJS .= "
				// redraw just this subform, for its page links and its filter. Nothing is saved, so it works the same on a
				// full screen and in the drawer. The redrawn subform keeps this instance number, which the filter box's name
				// and the paging values are keyed by, and the filter in the box is applied to every page.
				function formulizeSubformRedraw".$subformElementId.$subformInstance."(params) {
					var filterBox = jQuery('#formulize-subform-".$subformElementId.$subformInstance." input[name=\"subformFilterBox_".$subformInstance."\"]');
					params.formulizeSubformRedrawElement = ".$subformElementId.";
					params.formulizeSubformRedrawInstance = ".$subformInstance.";
					if(filterBox.length) {
						params.subformFilterBox_".$subformInstance." = filterBox.val();
					}
					jQuery.post(FORMULIZE.XOOPS_URL+'/modules/formulize/formulize_xhr_responder.php?uid='+FORMULIZE.XOOPS_UID+'&op=get_element_row_html&elementId=".$subformElementId."&entryId=".$entry."&fid=".$fid."&frid=".$frid."', params, function(data) {
						if(data) {
							jQuery('#formulize-de_".$fid."_".$entry."_".$subformElementId."').empty();
							jQuery('#formulize-de_".$fid."_".$entry."_".$subformElementId."').append(JSON.parse(data).elements[0].data);
						}
					});
				}
				function gotoSubPage".$subformElementId.$subformInstance."(firstRecordOrdinalOfPage) {
					formulizeSubformRedraw".$subformElementId.$subformInstance."({ formulizeFirstRowToDisplay: firstRecordOrdinalOfPage, formulizeSubformPagingInstance: ".$subformElementId.$subformInstance." });
				}
    ";
    $col_two .= "
        <script type='text/javascript'>
            $subformJS
        </script>
    ";

    $to_return['c1'] = $col_one;
    $to_return['c2'] = $col_two;
    $to_return['single'] = $col_one.$col_two;

    return $to_return;
}

/**
 * The header cells of a subform's table of entries. A column whose element has
 * help text gets a help button beside its heading, which opens the help text in
 * a Formulize UI popover (fz-popover): clicking elsewhere or Esc closes it.
 *
 * @param array $headersToDraw The headings of the columns
 * @param array $headingDescriptions The help text of each column's element, by the same keys
 * @param string $idPrefix Unique to this subform on the page, and the same when it is redrawn, for the popovers' ids
 * @return string The <th> cells
 */
function drawRowSubformHeaders($headersToDraw, $headingDescriptions, $idPrefix = '') {
    $col_two = "";
    foreach($headersToDraw as $i=>$thishead) {
        if($thishead) {
            $headerHelpButton = "";
            $headerHelpPopover = "";
            if(!empty($headingDescriptions[$i])) {
                $popoverId = "formulize-subform-help-$idPrefix-$i";
                $helpLabel = htmlspecialchars(sprintf(_formulize_SUBFORM_COLUMN_HELP, strip_tags($thishead)), ENT_QUOTES);
                // the button is inside the heading's <p>, so it sits beside the text; the popover can hold
                // any HTML, so it is after the <p>, and opens over the page, not in the cell
                $headerHelpButton = " <button type='button' class='formulize-subform__col-help' popovertarget='$popoverId' style='anchor-name: --$popoverId' aria-label='$helpLabel'><span class='icon-help' aria-hidden='true'></span></button>";
                $headerHelpPopover = "<div class='fz-popover' id='$popoverId' popover style='position-anchor: --$popoverId'>".html_entity_decode($headingDescriptions[$i], ENT_QUOTES)."</div>";
            }
            $col_two .= "<th><p>$thishead$headerHelpButton</p>$headerHelpPopover</th>\n";
        }
    }
    return $col_two;
}
