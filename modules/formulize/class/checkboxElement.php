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

// THIS FILE SHOWS ALL THE METHODS THAT CAN BE PART OF CUSTOM ELEMENT TYPES IN FORMULIZE
// TO SEE THIS ELEMENT IN ACTION, RENAME THE FILE TO dummyElement.php
// There is a corresponding admin template for this element type in the templates/admin folder

require_once XOOPS_ROOT_PATH . "/modules/formulize/class/elements.php"; // you need to make sure the base element class has been read in first!
require_once XOOPS_ROOT_PATH . "/modules/formulize/include/functions.php";
require_once XOOPS_ROOT_PATH . "/modules/formulize/class/baseClassForLists.php";

class formulizeCheckboxElement extends formulizeElement {

	public static $category = "lists";

	function __construct() {
			$this->name = "Checkboxes";
			$this->hasData = true; // set to false if this is a non-data element, like the subform or the grid
			$this->needsDataType = false; // set to false if you're going force a specific datatype for this element using the overrideDataType
			$this->overrideDataType = "text"; // use this to set a datatype for the database if you need the element to always have one (like 'date').  set needsDataType to false if you use this.
			$this->adminCanMakeRequired = true; // set to true if the webmaster should be able to toggle this element as required/not required
			$this->alwaysValidateInputs = false; // set to true if you want your custom validation function to always be run.  This will override any required setting that the webmaster might have set, so the recommendation is to set adminCanMakeRequired to false when this is set to true.
			$this->canHaveMultipleValues = true;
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
**Element:** Checkboxes (checkbox)
**Description:** A series of boxes that the user can check to select one or more options. Checkboxes are best used when there are a small number of options (generally less than 7) and you want the user to see all the options at once, without having to open a dropdown list or type in an autocomplete box. For a single choice, use Radio Buttons instead, and for a large number of options use an Autocomplete List with multiple selections allowed.
**Properties:**
- all the common properties for List elements, plus:
- delimiter (optional, a string indicating how to separate the items in the list. Valid values are 'linebreak-columns', 'linebreak', 'space', or a custom string, which can include any valid HTML. 'linebreak-columns' puts each item on its own line, and when there are more than 10 items it splits them into up to four columns that read top to bottom. 'linebreak' puts each item on its own line in one long list. The default for a new element is set in the Formulize preferences. An existing element keeps the delimiter it has when this isn't specified. It is not normally necessary to specify this property, unless you want to override the default for the system, or use a custom string.)
**Examples:**
- A checkbox element with the options 'A', 'B' and 'C', with a delimiter of a space: { options: ['A', 'B', 'C'], delimiter: 'space' }
- A checkbox element with the options 'A', 'B' and 'C', with a delimiter of a slash: { options: ['A', 'B', 'C'], delimiter: ' / ' }";
		return $descriptionAndExamples;
	}

	// The checkbox element's ele_value structure changed over time. Present the current structure
	// to all callers, regardless of what is stored in the database, by migrating legacy values
	// whenever ele_value is read
	public function getVar($key, $format = 's') {
		$value = parent::getVar($key, $format);
		if($key == 'ele_value' AND is_array($value)) {
			$value = formulizeCheckboxElementHandler::backwardsCompatibility($value);
		}
		return $value;
	}

	// returns true if the option is one of the values the user can choose from in this element
	// does not support linked values!!
	function optionIsValid($option) {
			$ele_value = $this->getVar('ele_value');
			$uitext = $this->getVar('ele_uitext');
			$uitext = is_array($uitext) ? $uitext : array(); // an element with no ui text saved unserializes to false
			$option = is_array($option) ? $option : array($option);
			foreach($option as $thisOption) {
					if(!isset($ele_value[2][$thisOption]) AND !in_array($thisOption, $uitext)) {
							return false;
					}
			}
			return true;
	}

}

#[AllowDynamicProperties]
class formulizeCheckboxElementHandler extends formulizeBaseClassForListsElementHandler {

	/**
	 * Where linked checkboxes' ele_value names groups - see formulizeGroupReferences
	 */
	public static $eleValueGroupReferences = array(
		'formlink_scope' => array('shape' => 'scope'),
	);

    var $db;
    var $clickable; // used in formatDataForList
    var $striphtml; // used in formatDataForList
    var $length; // used in formatDataForList

    function __construct($db) {
        $this->db =& $db;
    }

    function create() {
        return new formulizeCheckboxElement();
    }

	/**
	 * Return the filter options for a checkbox element (and checkboxLinked, which extends this).
	 * The options live in key 2 of ele_value (the element's getVar migrates any legacy ele_value
	 * structure to the current one, so key 2 is reliable here).
	 * @param object $element The element object
	 * @return array Associative array of filter value => label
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
			$ele_value[2] = array(); // an array of options for the select box
			return $ele_value;
		}


    // this method would gather any data that we need to pass to the template, besides the ele_value and other properties that are already part of the basic element class
    // it receives the element object and returns an array of data that will go to the admin UI template
    // when dealing with new elements, $element might be FALSE
    // can organize template data into two top level keys, advanced-tab-values and options-tab-values, if there are some options for the element type that appear on the Advanced tab in the admin UI. This requires an additional template file with _advanced.html as the end of the name. Text elements have an example.
		function adminPrepare($element) {
        $dataToSendToTemplate = array();
				$dataToSendToTemplate['subformInterfaceAdminUrl'] = "";
        if(is_object($element) AND is_subclass_of($element, 'formulizeElement')) {
					$ele_value = $element->getVar('ele_value'); // getVar migrates any legacy ele_value structure to the current one
          if(is_array($ele_value[2])) { // an array will be a set of hard coded options
            $ele_value[2] = formulize_mergeUIText($ele_value[2], $element->getVar('ele_uitext'));
						$dataToSendToTemplate['islinked'] = 0;
						$dataToSendToTemplate['useroptions'] = $ele_value[2];
					} else { // options are linked from another source
						$dataToSendToTemplate['islinked'] = 1;
        	}
          $dataToSendToTemplate['formlink_scope'] = explode(",",$ele_value['formlink_scope']);
          $dataToSendToTemplate['ele_value'] = $ele_value;
        } else {
					$dataToSendToTemplate['formlink_scope'] = array(0=>'all');
					$dataToSendToTemplate['islinked'] = 'new';
					$dataToSendToTemplate['ele_value'] = array();
        }

        // setup group list. Entry groups are left out, because saving the element adds them for each template group that is selected
        $dataToSendToTemplate['formlink_scope_options'] = array('all'=>_AM_ELE_FORMLINK_SCOPE_ALL)
            + (in_array('none', $dataToSendToTemplate['formlink_scope']) ? array('none'=>_AM_ELE_FORMLINK_SCOPE_NONE) : array()) // offered only when it's the setting, so that saving the element keeps it
            + formulizeHandler::getGroupOptionsForAdminLists();

        // the form and elements the options come from, and which elements lists and spreadsheets show. The override of
        // the source element is on the Advanced tab, because it is rarely needed.
        $selectedLinkElementId = 0;
        $advancedTabValues = array();
        if($this->create()->isLinked) {
            $dataToSendToTemplate['linkedSource'] = formulize_linkedSourceAdminState($ele_value[2] ?? null, $ele_value[EV_MULTIPLE_FORM_COLUMNS] ?? null, $ele_value[EV_MULTIPLE_LIST_COLUMNS] ?? null, $ele_value[EV_MULTIPLE_SPREADSHEET_COLUMNS] ?? null);
            $dataToSendToTemplate['linkedSourceJson'] = formulize_linkedSourceAdminJson($dataToSendToTemplate['linkedSource']);
            $advancedTabValues['linkedSourceOverride'] = $dataToSendToTemplate['linkedSource'];
            $selectedLinkElementId = $dataToSendToTemplate['linkedSource']['sourceId'];
        }
				$element_handler = xoops_getmodulehandler('elements', 'formulize');
        $selectedElementObject = $selectedLinkElementId ? $element_handler->get($selectedLinkElementId) : null;

        if ($selectedLinkElementId AND $selectedElementObject) {
                $dataToSendToTemplate['formlinkfilter'] = formulize_createFilterUI($ele_value[5], "formlinkfilter", $selectedElementObject->getVar('id_form'), "form-2");
				// old profile form option is not in effect, but something like this could make a comeback with the new user/group system forms to manage users and groups
        /*} elseif ($selectedLinkFormId) { // if usernames or fullnames is in effect, we'll have the profile form fid instead
            $dataToSendToTemplate['formlinkfilter'] = formulize_createFilterUI($ele_value[5], "formlinkfilter", $selectedLinkFormId, "form-2");*/
        }
        if (!$dataToSendToTemplate['formlinkfilter']) {
            $dataToSendToTemplate['formlinkfilter'] = "<p>The options are not linked.</p>";
        }

		// sort order
		if($selectedElementObject) {
			list($optionSortOrder, $selectedOptionsSortOrder) = createFieldList($ele_value[12], false, $selectedElementObject->getVar('id_form'), "elements-ele_value[12]", _AM_ELE_LINKFIELD_ITSELF);
			$dataToSendToTemplate['optionSortOrder'] = $optionSortOrder->render();

						// subform interface link
						$form_handler = xoops_getmodulehandler('forms', 'formulize');
						if($mainFormObject = $form_handler->get($selectedElementObject->getVar('id_form'))) {
							if($subformElementId = $mainFormObject->hasSubformInterfaceForForm($element->getVar('fid'))) {
								$bestAppId = formulize_getFirstApplicationForBothForms($mainFormObject, $element->getVar('fid'));
								$bestAppId = $bestAppId ? $bestAppId : 0;
								$dataToSendToTemplate['subformInterfaceAdminUrl'] = XOOPS_URL."/modules/formulize/admin/ui.php?page=element&aid=$bestAppId&ele_id=$subformElementId&tab=options";
							}
						}


		} else {
			$dataToSendToTemplate['optionSortOrder'] = "";
		}

        // linked checkboxes have a setting on the Advanced tab too. Other checkboxes keep returning only the Options
        // tab's values, for any custom element type that extends this one and reads them.
        if($advancedTabValues) {
            return array('options-tab-values' => $dataToSendToTemplate, 'advanced-tab-values' => $advancedTabValues);
        }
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

				$ele_value = array(
					EV_MULTIPLE_LIST_COLUMNS=>$ele_value[EV_MULTIPLE_LIST_COLUMNS],
					EV_MULTIPLE_FORM_COLUMNS=>$ele_value[EV_MULTIPLE_FORM_COLUMNS],
					EV_MULTIPLE_SPREADSHEET_COLUMNS=>$ele_value[EV_MULTIPLE_SPREADSHEET_COLUMNS],
					12=>$ele_value[12],
					15=>$ele_value[15],
					'checkbox_scopelimit'=>$ele_value['checkbox_scopelimit'],
					'checkbox_formlink_anyorall'=>$ele_value['checkbox_formlink_anyorall']
				); // initialize with the values that we don't need to parse/adjust

				// the source controls on the Options tab of linked checkboxes say what the link is made to, and which elements
				// are shown in the form, in lists and in spreadsheets. Checkboxes that aren't linked don't have them.
				$currentEleValue = $element->getVar('ele_value');
				$linkedSource = formulize_linkedSourceFromAdminPost();
				$linkTo = $linkedSource ? $linkedSource['source'] : null;
				if($linkedSource AND isset($linkedSource['error'])) {
					// nothing was chosen to link to, so leave the link as it was
					print $linkedSource['error'];
					foreach(array(2, EV_MULTIPLE_FORM_COLUMNS, EV_MULTIPLE_LIST_COLUMNS, EV_MULTIPLE_SPREADSHEET_COLUMNS) as $key) {
						$ele_value[$key] = isset($currentEleValue[$key]) ? $currentEleValue[$key] : null;
					}
				} elseif($linkTo AND $linkTo != "none") {
					$ele_value[2] = formulize_linkedSourceString($linkedSource['fid'], $linkTo);
					$ele_value[EV_MULTIPLE_FORM_COLUMNS] = $linkedSource['form'];
					$ele_value[EV_MULTIPLE_LIST_COLUMNS] = $linkedSource['list'];
					$ele_value[EV_MULTIPLE_SPREADSHEET_COLUMNS] = $linkedSource['export'];
					// ensure there is a primary relationship link representing this connection / update existing connection
					// Get existing linked settings, if any
					$currentLinkedFormId = 0;
					$currentLinkedElementId = 0;
					if($element->isLinked) {
							$currentEleValue2Parts = formulize_linkedSourceParts($currentEleValue[2]);
							$currentLinkedFormId = $currentEleValue2Parts[0];
							$currentLinkedElementId = convertElementHandlesToElementIds(array($currentEleValue2Parts[1]));
							$currentLinkedElementId = $currentLinkedElementId[0];
					}
					if(!updateLinkedElementConnectionsInRelationships($element->getVar('fid'), $element->getVar('ele_id'), $linkedSource['fid'], $linkTo, $currentLinkedFormId, $currentLinkedElementId)) {
						print _AM_FRAME_LINK_NO_SOURCE;
					}
					// the sort and the filters are drawn for the source element, so show them again for a new one
					if($linkTo != $currentLinkedElementId) {
						$_POST['reload_option_page'] = true;
					}
					if(isset($_POST['makeSubformInterface']) AND $_POST['makeSubformInterface']) {
						if(makeSubformInterface($linkedSource['fid'], $element->getVar('fid'), $element->getVar('ele_id'))) {
							$_POST['reload_option_page'] = true;
						}
					}
				} else {
          // a user requests to unlink the element and it is currently linked...
          $form_handler = xoops_getmodulehandler('forms', 'formulize');
          if ($linkTo == "none" AND $element->isLinked){
            $form_handler->updateField($element, $element->getVar("ele_handle"), "text");
            // remove any primary relationship link representing this connection
            deleteLinkedElementConnectionsInRelationships($element->getVar('fid'), $element->getVar('ele_id'));
          }
					list($_POST['ele_value'], $ele_uitext) = formulize_extractUIText($_POST['ele_value']);
					$ele_value[2] = array();
					foreach($_POST['ele_value'] as $id=>$text) {
						if($text !== "") {
							$ele_value[2][$text] = isset($_POST['defaultoption'][$id]) ? 1 : 0;
						}
					}
				}

				// grab formlink scope options
				$ele_value['formlink_scope'] = isset($_POST['element_formlink_scope']) ? implode(",", (array)$_POST['element_formlink_scope']) : '';

				$filter_key = 'formlinkfilter';
				list($ele_value[5], $changed) = parseSubmittedConditions($filter_key, 'optionsconditionsdelete');

				if(isset($_POST['changeuservalues']) AND $_POST['changeuservalues']==1) {
					$data_handler = new formulizeDataHandler($element->getVar('id_form'));
					if(!$changeResult = $data_handler->changeUserSubmittedValues($element, $ele_value[2])) {
						print "Error updating user submitted values for the options in element ".$element->getVar('ele_id');
					}
				}

				$element->setVar('ele_value', $ele_value);
				$element->setVar('ele_uitext', $ele_uitext);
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
			$default = "";
			$ele_value = $element->getVar('ele_value');
			if($element->isLinked AND (!isset($ele_value['snapshot']) OR !$ele_value['snapshot']))  { // checkboxes can't snapshot, but this was copied from selectboxes, so it's futureproofed anyway!
				// default will be a foreign key or keys
				if(is_array($ele_value[13]) AND $ele_value[13][0] != "") {
					$default = $ele_value[1] ? $ele_value[13] : $ele_value[13][0]; // if not multiple selection, then use first (and only?) specified default value
				} else {
					$default = $ele_value[13] ? $ele_value[13] : null;
				}
				$default = (is_array($default) AND count($default) > 0) ? ','.implode(',',$default).',' : $default;
			} elseif($element->isLinked) {
				// SNAPSHOT LOGIC, NOT IN EFFECT FOR CHECKBOXES PRESENTLY
				// default is the literal value from the source, optionally with separator if multi
				$linkMeta = formulize_linkedSourceParts($ele_value[2]);
				$linkFormId = $linkMeta[0];
				$linkElementId = $linkMeta[1];
				$dataHandler = new formulizeDataHandler($linkFormId);
				$ele_value[13] = is_array($ele_value[13]) ? $ele_value[13] : array($ele_value[13]);
				$default = "";
				foreach($ele_value[13] as $thisDefaultValue) {
					$default .= strlen($default) > 0 ? '*=+*:' : '';
					$thisDefaultValue = $dataHandler->getElementValueInEntry($thisDefaultValue,$linkElementId);
					$default .= $thisDefaultValue;
				}
			} else {
				// default is the literal text from the options list, optionally with separator if multi
				foreach($ele_value[2] as $thisOption=>$isDefault) {
					if($isDefault) {
						$default .= strlen($default) > 0 ? '*=+*:' : '';
						$default .= $thisOption;
					}
				}
			}
			return $default;
		}

    // this method reads the current state of an element based on the user's input, and the admin options, and sets ele_value to what it needs to be so we can render the element correctly
    // it must return $ele_value, with the correct value set in it, so that it will render as expected in the render method
		// $element is the element object
		// $value is the value that was retrieved from the database for this element in the active entry.  It is a raw value, no processing has been applied, it is exactly what is in the database (as prepared in the prepareDataForSaving method and then written to the DB)
    // $entry_id is the ID of the entry being loaded
	function loadValue($element, $value, $entry_id) {

		// put the array into another array (clearing all default values)
		// then we modify our place holder array and then reassign

		$ele_value = $element->getVar('ele_value');

		$temparray = $ele_value[2];

		if (is_array($temparray)) {
			$temparraykeys = array_keys($temparray);
			$temparray = array_fill_keys($temparraykeys, 0); // actually remove the defaults!
		} else {
			$temparraykeys = array();
		}

		// need to turn the prevEntry got from the DB into something the same as what is in the form specification so defaults show up right
		// important: this is safe because $value itself is not being sent to the browser!
		// we're comparing the output of these two lines against what is stored in the form specification, which does not have HTML escaped characters, and has extra slashes.  Assumption is that lack of HTML filtering is okay since only admins and trusted users have access to form creation.  Not good, but acceptable for now.

		if($value AND !strstr($value, "*=+*:")) { // not a standard checkbox value, so it should be a set of comma separated element ids, represented linked options
			$boxproperties = formulize_linkedSourceParts($ele_value[2]);
			$sourceFid = $boxproperties[0];
			$sourceHandle = $boxproperties[1];
			$ele_value[2] = $boxproperties[0] . "#*=:*" . $boxproperties[1] . "#*=:*" . implode(",",explode("*=+*:",trim($value, "*=+*:"))); // append the selected ids onto the end of the metadata for the linked options
			return $ele_value;
		}

		global $myts;
		$value = $myts->undoHtmlSpecialChars($value);

		$selvalarray = ($value AND is_string($value)) ? explode("*=+*:", $value) : array($value);
		$numberOfSelectedValues = ($value AND is_string($value) AND strstr($value, "*=+*:")) ? count((array) $selvalarray)-1 : 1; // if this is a multiple selection value, then count the array values, minus 1 since there will be one leading separator on the string.  Otherwise, it's a single value element so the number of selections is 1.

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
    $ele_value[2] = $temparray;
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

		global $myts; // declared up here because the linked-options block below escapes with it too

		// $ele_value normally originates from the element's getVar, which migrates legacy structures,
		// but it arrives here as a parameter that could have been assembled by other pathways, so
		// migrate defensively (the migration is idempotent - already-current structures pass through)
		$ele_value = self::backwardsCompatibility($ele_value);

		// if options are linked...
		$element_ele_value = $element->getVar('ele_value');
		$isLinked = $element->isLinked;
		$linkedOptionThumbnails = array(); // the URLs of the images that go with the options, as arrays, with the source entry ids as the keys
		if($isLinked) {
			$boxproperties = formulize_linkedSourceParts($ele_value[2]);
			$sourceFid = $boxproperties[0];
			$sourceHandle = $boxproperties[1];
			$sourceEntryIds = explode(",", trim($boxproperties[2],","));
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$sourceFormObject = $form_handler->get($sourceFid);

			$linked_columns = array();
			if (formulize_altColumnsAreInEffect($ele_value[EV_MULTIPLE_FORM_COLUMNS] ?? null)) {
				$linked_columns = convertElementIdsToElementHandles($ele_value[EV_MULTIPLE_FORM_COLUMNS], $sourceFormObject->getVar('id_form'));
				// remove empty entries, which can happen if an element referenced here no longer exists
				$linked_columns = array_values(array_filter($linked_columns));
			}
			if (!empty($linked_columns)) {
				$sourceHandle = implode("`, t1.`", $linked_columns);
			} // otherwise sourceHandle stays as the linked element's own source column, which is what we display when no alternate columns are in effect, or when none of the ones that are still exist

			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$formObject = $form_handler->get($element->getVar('id_form'));
			$sourceFormObject = $form_handler->get($sourceFid);

			list($conditionsfilter, $conditionsfilter_oom, $parentFormFrom) = buildConditionsFilterSQL($element_ele_value[5], $sourceFid, $entry_id, $owner, $formObject, "t1");
			catalogDynamicFilterConditionElements($markupName, $element_ele_value[5], $formObject, $screen);

			// setup the sort order based on ele_value[12], which is an element id number
			$sortOrder = $ele_value[15] == 2 ? " DESC" : "ASC";
			if($ele_value[12]=="none" OR !$ele_value[12]) {
				$sortOrderClause = " ORDER BY t1.`$sourceHandle` $sortOrder";
			} else {
				list($sortHandle) = convertElementIdsToElementHandles(array($ele_value[12]), $sourceFormObject->getVar('id_form'));
				$sortOrderClause = " ORDER BY t1.`$sortHandle` $sortOrder";
			}

			$ele_value['formlink_useonlyusersentries'] = isset($ele_value['formlink_useonlyusersentries']) ? $ele_value['formlink_useonlyusersentries'] : 0;
			$groupLimitClause = prepareLinkedElementGroupFilter($sourceFid, $ele_value['formlink_scope'], $ele_value['checkbox_scopelimit'], $ele_value['checkbox_formlink_anyorall'], $ele_value['formlink_useonlyusersentries']);
			list($sourceEntrySafetyNetStart, $sourceEntrySafetyNetEnd) = prepareLinkedElementSafetyNets($sourceEntryIds);
			$extra_clause = prepareLinkedElementExtraClause($groupLimitClause, $parentFormFrom, $sourceEntrySafetyNetStart);

			$selfReferenceExclusion = generateSelfReferenceExclusionSQL($entry_id, $element->getVar('id_form'), $sourceFid, $ele_value, 't1');

			global $xoopsDB;
			// missing $restrictSQL that linked selectboxes use, otherwise same features as linked selectboxes?
			// each source field under its own name, decrypted if it's encrypted, since prepvalues() takes values as people typed them
			$sourceSelectColumns = array();
			foreach((!empty($linked_columns) ? $linked_columns : array($boxproperties[1])) as $sourceSelectHandle) {
				$sourceSelectColumns[] = formulize_fieldValueSQL($sourceSelectHandle, 't1')." AS `".str_replace('`', '', $sourceSelectHandle)."`";
			}
			$sourceValuesQ = "SELECT t1.entry_id, ".implode(", ", $sourceSelectColumns)." FROM ".$xoopsDB->prefix("formulize_".$sourceFormObject->getVar('form_handle'))." AS t1
			$extra_clause $conditionsfilter $conditionsfilter_oom $selfReferenceExclusion $sourceEntrySafetyNetEnd GROUP BY t1.entry_id $sortOrderClause";

			if($sourceValuesRes = $xoopsDB->query($sourceValuesQ)) {
				$ele_value = array();
				$ele_uitext = array();
				// an option is plain text, so a column that stores HTML gives its text without the tags
				$columnsStoreHtml = array();
				foreach((!empty($linked_columns) ? $linked_columns : array($boxproperties[1])) as $sourceSelectHandle) {
					$columnsStoreHtml[$sourceSelectHandle] = formulize_elementStoresHtml($sourceSelectHandle);
				}
				// images are shown as thumbnails beside the text, and other files by name
				$linkedFileElements = $this->fileUploadElementsFromHandles(!empty($linked_columns) ? $linked_columns : array($boxproperties[1]));
				$fileUploadHandler = xoops_getmodulehandler('fileUploadElement', 'formulize');
				// rewrite the values and ui text based on the data coming out of the database
				while($resultArray = $xoopsDB->fetchArray($sourceValuesRes)) {
					$optionText = $resultArray[$sourceHandle] ?? '';
					$imageNames = array();
					foreach($linkedFileElements as $fileHandle => $fileElement) {
						$linkedFile = $fileUploadHandler->getFileForLinkedOption($fileElement, $resultArray['entry_id'], $resultArray[$fileHandle]);
						if($linkedFile['thumbnail']) {
							$linkedOptionThumbnails[$resultArray['entry_id']][] = $linkedFile['thumbnail'];
							$imageNames[] = $linkedFile['name'];
							$linkedFile['name'] = '';
						}
						// the name of a file that isn't an image, or nothing, is what goes in the text
						$resultArray[$fileHandle] = $linkedFile['name'];
						if(!count((array) $linked_columns)) {
							$optionText = $linkedFile['name'];
						}
					}
					if(!count((array) $linked_columns) AND !empty($columnsStoreHtml[$boxproperties[1]]) AND is_string($optionText)) {
						$optionText = strip_tags(undoAllHTMLChars($optionText));
					}
					if(count((array) $linked_columns)) {
						$linked_column_values = array();
						foreach($linked_columns as $thisLinkedColumn) {
							$linked_value = '';
							if(isset($linkedFileElements[$thisLinkedColumn])) {
								$linked_value = $resultArray[$thisLinkedColumn];
							} elseif ($resultArray[$thisLinkedColumn] !== "") {
								$linked_value = prepvalues($resultArray[$thisLinkedColumn], $thisLinkedColumn, $resultArray['entry_id']);
								$linked_value = $linked_value[0];
							}
							if(!empty($columnsStoreHtml[$thisLinkedColumn]) AND is_string($linked_value)) {
								$linked_value = strip_tags(undoAllHTMLChars($linked_value));
							}
							if($linked_value != '' OR is_numeric($linked_value)) {
									$linked_column_values[] = $linked_value;
							}
						}
						if(count((array) $linked_column_values)>0) {
							$optionText = implode(" | ", $linked_column_values);
						} elseif($linkedFileElements) {
							$optionText = '';
						}
					}
					if($optionText === '' AND $imageNames) {
						$optionText = implode(" | ", $imageNames); // there are only images, so their names have to be the text
					}
					$ele_value[2][$resultArray['entry_id']] = in_array($resultArray['entry_id'],$sourceEntryIds) ? 1 : 0;
					// These option-text values come from ANOTHER form's entries (ie. user-supplied data) and
					// XoopsFormCheckBox::render() does NOT escape option display text - it escapes the option
					// VALUE but emits the label as "...$name</label>" - so escape here. Normalize-then-escape
					// (decode any existing encoding, then escape once) so a value that is stored escaped is not
					// double-escaped. Same treatment linked selectboxes get; see selectElement.php.
					// Escaped rather than purified because this label slot legitimately carries markup in other
					// cases (an {OTHER|n} box is a whole rendered <input> put in the label), so only the DATA
					// portion is made safe here, and markup composed around it later is left alone.
					$ele_uitext[$resultArray['entry_id']] = $myts->htmlSpecialChars(undoAllHTMLChars($optionText));
				}
			} else {
				$ele_uitext = $element->getVar('ele_uitext');
			}
		} else {
			$ele_uitext = $element->getVar('ele_uitext');
		}

		$selected = array();
		$options = array();
		$disabledOutputText = array();
		$opt_count = 1;

		foreach($ele_value[2] as $key=>$value) {
			// linked checkboxes will send back the entry id to save
			// non linked boxes send back an ordinal number that shows which options were picked
			$valueToUse = $isLinked ? $key : $opt_count;
			$options[$valueToUse] = $key;
			if( $value > 0 ){
				$selected[] = $valueToUse;
			}
			$opt_count++;
		}
		if($element->getVar('ele_delim') != "") {
			$delimSetting = $element->getVar('ele_delim');
		}
		$delimSetting = $myts->undoHtmlSpecialChars($delimSetting);
		if($delimSetting == "br" OR $delimSetting == "br-columns") { $delimSetting = "<br />"; }
		$hiddenOutOfRangeValuesToWrite = array();
		switch($delimSetting){
			case 'space':
				$form_ele1 = new XoopsFormCheckBox(
					$caption,
					$markupName,
					$selected
				);
				$counter = 0; // counter used for javascript that works with 'Other' box
								foreach($options as $oKey=>$oValue) {
										$o = array('key'=>$oKey, 'value'=>$oValue); // kinda ugly compatibility hack to refactor the really ugly use of 'each' for PHP 8
					$o = formulize_swapUIText($o, $ele_uitext);
					$other = optOther($o['value'], $markupName, $entry_id, $counter, true, $isDisabled);
					if( $other != false ){
						$form_ele1->addOption($o['key'], _formulize_OPT_OTHER.$other);
						if(in_array($o['key'], $selected)) {
							$disabledOutputText[$o['key']] = _formulize_OPT_OTHER.$other;
						}
					}else{
						$o['value'] = formulize_handleRandomAndDateText($o['value']);
						$form_ele1->addOption($o['key'], $this->linkedThumbnailsMarkup($linkedOptionThumbnails[$o['key']] ?? array()).$o['value']);
						if(in_array($o['key'], $selected)) {
							$disabledOutputText[$o['key']] = $o['value'];
						}
						if(strstr($o['value'], _formulize_OUTOFRANGE_DATA)) {
							$hiddenOutOfRangeValuesToWrite[$o['key']] = str_replace(_formulize_OUTOFRANGE_DATA, "", $o['value']); // if this is an out of range value, grab the actual value so we can stick it in a hidden element later
						}
					}
					$counter++;
				}
				$form_ele1->setExtra(" jquerytag=\"$markupName\" ");
				$GLOBALS['formulize_lastRenderedElementOptions'] = $form_ele1->getOptions();
				break;
			default:
				$form_ele1 = new XoopsFormElementTray($caption, $delimSetting);
				$counter = 0; // counter used for javascript that works with 'Other' box
								foreach($options as $oKey=>$oValue) {
					$oValue = formulize_swapUIText($oValue, $ele_uitext);
					$other = optOther($oValue, $markupName, $entry_id, $counter, true, $isDisabled);
					$t = new XoopsFormCheckBox(
						'',
						$markupName.'[]',
						$selected,
						""
					); // "" means absolutely nothing as delimiter, which gets chucked onto the end of this individual box at render time. :(
					if($other != false){
						// the box is in a span of its own, so it can be laid out under the option's text (see formulize.css)
						$t->addOption($oKey, _formulize_OPT_OTHER."<span class='formulize-other-box'>$other</span>");
						if(in_array($oKey, $selected)) {
							$disabledOutputText[$oKey] = _formulize_OPT_OTHER.$other;
						}
												$GLOBALS['formulize_lastRenderedElementOptions'][$oKey] = _formulize_OPT_OTHER;
					}else{
						$oValue = formulize_handleRandomAndDateText($oValue);
						$optionText = $this->linkedThumbnailsMarkup($linkedOptionThumbnails[$oKey] ?? array()).$oValue;
						if($this->optionsUseColumns($element)) {
							$optionText = "<span class='formulize-option-text'>$optionText</span>"; // so that text that wraps lines up with itself, and not with the checkbox (see formulize.css)
						}
						$t->addOption($oKey, $optionText);
						if(in_array($oKey, $selected)) {
							$disabledOutputText[$oKey] = $oValue;
						}
						if(strstr($oValue, _formulize_OUTOFRANGE_DATA)) {
							$hiddenOutOfRangeValuesToWrite[$oKey] = str_replace(_formulize_OUTOFRANGE_DATA, "", $oValue); // if this is an out of range value, grab the actual value so we can stick it in a hidden element later
						}
												$GLOBALS['formulize_lastRenderedElementOptions'][$oKey] = $oValue;
					}
					$t->setExtra(" jquerytag=\"$markupName\" ");
					$form_ele1->addElement($t);
					unset($t);
					$counter++;
				}
				break;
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
			// An {OTHER|n} entry in here is free text the user typed. Passing the array (rather than a
			// pre-joined string) lets each entry be made safe, before our <br> separators and thumbnails
			// are added, so they are not filtered as though they were content.
			$renderedElement = $this->readOnlyOptionsWithThumbnails(
				$disabledOutputText, $linkedOptionThumbnails, $element, $entry_id, "<br>");
		} else {
			$renderedElement = $form_ele1->isContainer() ? $this->renderOptionSeries($form_ele1, $element) : $form_ele1->render(); // a container has each option in it separately
		}

		$form_ele = new XoopsFormLabel(
			$caption,
			trans($renderedElement),
			$markupName
		);

		return $form_ele;
	}

	// this method returns any custom validation code (javascript) that should figure out how to validate this element
	// 'myform' is a name enforced by convention that refers to the form where this element resides
	// use the adminCanMakeRequired property and alwaysValidateInputs property to control when/if this validation code is respected
	function generateValidationCode($caption, $markupName, $element, $entry_id=false) {
	$eltname = $markupName;
	$eltcaption = $caption;
	$eltmsg = empty($eltcaption) ? sprintf( _FORM_ENTER, $eltname ) : sprintf( _FORM_ENTER, $eltcaption );
	$eltmsg = str_replace('"', '\"', stripslashes( $eltmsg ) );
			$validationCode = array();
	$validationCode[] = "selection = true;\n";
	$validationCode[] = "checkboxes = $('[jquerytag={$eltname}]:checked');\n"; // need to use this made up attribute here, because there is no good way to select the checkboxes using the name or anything else that XOOPS/Impress is giving us!!
	$validationCode[] = "if(checkboxes.length == 0) { window.alert(\"{$eltmsg}\");\n $('[jquerytag={$eltname}]').focus();\n return false;\n }\n";
			return $validationCode;
	}

	// this method will read what the user submitted, and package it up however we want for insertion into the form's datatable
	// You can return null to cause a null value to be saved in the database
	// $value is what the user submitted
	// $element is the element object
	// $entry_id is the ID number of the entry that this data is being saved into. Can be "new", or null in the event of a subformblank entry being saved.
	// $subformBlankCounter is the instance of a blank subform entry we are saving. Multiple blank subform values can be saved on a given pageload and the counter differentiates the set of data belonging to each one prior to them being saved and getting an entry id of their own.
	function prepareDataForSaving($value, $element, $entry_id=null, $subformBlankCounter=null) {

			$ele_value = $element->getVar('ele_value');

			if($element->isLinked) {
					$filteredValues = array();
					foreach($value as $whatwasselected) {
			if(!is_numeric($whatwasselected)) { continue; }
							$filteredValues[] = $whatwasselected;
					}
					return formulize_db_escape(','.implode(",",$filteredValues).',');
			}

	global $myts;
	$selected_value = '';
	$otherText = null;
			$opt_count = 1;
			$numberOfSelectionsFound = 0;
	$ele_id = $element->getVar('ele_id');
			foreach($ele_value[2] as $vKey=>$vValue) {
					$v = array('key'=>$vKey, 'value'=>$vValue);
					// it's always an array, right?!
					if (is_array($value)) {
							if (in_array($opt_count, $value) ) {
									$numberOfSelectionsFound++;
									$typedText = checkOther($v['key'], $ele_id, $entry_id, $subformBlankCounter);
									if(is_string($typedText)) {
											$otherText = $myts->htmlSpecialChars($typedText);
									}
									$v['key'] = $myts->htmlSpecialChars($v['key']);
									$selected_value = $selected_value.'*=+*:'.$v['key'];
							}
							$opt_count++;
					}
			}

			// if a value was received that was out of range. in this case we are assuming that if there are more values passed back than selections found in the valid options for the element, then there are out-of-range values we want to preserve
			while ($numberOfSelectionsFound < count((array) $value) AND $opt_count < 1000) {
					// keep looking for more values. get them out of the hiddenOutOfRange info
					if (in_array($opt_count, $value)) {
							$selected_value = $selected_value.'*=+*:'.$myts->htmlSpecialChars($_POST['formulize_hoorv_'.$ele_id.'_'.$opt_count]);
							$numberOfSelectionsFound++;
					}
					$opt_count++;
			}

			// strictly speaking, formulize will already escape all values it writes to the database, but it's always a good habit to never trust what the user is sending you!
			// What was typed into the Other box goes after the Other option, as {OTHER|30}:text, and writeEntry saves it. It's added after the
			// escaping, since writeEntry escapes it when it's written, and escaping it twice would double any backslashes in it.
			return formulize_attachOtherText(formulize_db_escape($selected_value), $otherText);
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
		return $value;
	}

	// this method will format a dataset value for display on screen when a list of entries is prepared
	// for standard elements, this step is where linked selectboxes potentially become clickable or not, among other things
	// Set certain properties in this function, to control whether the output will be sent through a "make clickable" function afterwards, sent through an HTML character filter (a security precaution), and trimmed to a certain length with ... appended.
	function formatDataForList($value, $handle="", $entry_id=0, $textWidth=100) {
			// escaped, unless the values come from a linked source element that stores HTML, and then they are purified,
			// and not made clickable, since markup can hold links of its own. Set on every call, the handler is shared.
			$this->dataIsHtml = $this->alwaysFilterHtml = $this->linkedSourceStoresHtml($this->get($handle));
			$this->clickable = !$this->dataIsHtml; // make urls clickable
			$this->striphtml = true; // remove html tags as a security precaution
			$this->length = 1000; // truncate to a maximum of 100 characters, and append ... on the end
			if($this->linkedFileElementsInLists($this->get($handle))) {
				// composeMarkupForList adds thumbnails, and links to files, so it does the truncating and linking of the text
				$this->clickable = false;
				$this->length = 0;
			}
			return parent::formatDataForList($value, $handle, $entry_id, $textWidth); // always return the result of formatDataForList through the parent class (where the properties you set here are enforced)
	}

	// Show the files from a linked element's source entries as thumbnails and names. $value is already escaped or purified.
	function composeMarkupForList($value, $handle="", $entry_id=0, $rawValue=null, $textWidth=100) {
		$element = $this->get($handle);
		if(!$this->linkedFileElementsInLists($element)) {
			return $value;
		}
		return $this->composeLinkedFiles($value, $element, $this->treatDataAsHtml() ? 0 : 1000);
	}

	static function backwardsCompatibility($ele_value) {
		if(!is_numeric(key($ele_value)) OR (!isset($ele_value[2]) AND (!isset($ele_value[5]) OR (!is_array($ele_value[5]) AND !is_numeric($ele_value[5]))))) {
			$ele_value = array(2=>$ele_value,5=>array());
		}
		return $ele_value;
	}

}
