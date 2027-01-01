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

define('ELE_VALUE_DATE_DEFAULT', 0);
define('ELE_VALUE_DATE_MIN', 'date_past_days');
define('ELE_VALUE_DATE_MAX', 'date_future_days');

class formulizeDateElement extends formulizeElement {

	var $defaultValueKey;
	public static $category = "selectors";

	function __construct() {
		$this->name = "Date Selector";
		$this->hasData = true; // set to false if this is a non-data element, like the subform or the grid
		$this->needsDataType = false; // set to false if you're going force a specific datatype for this element using the overrideDataType
		$this->overrideDataType = "date"; // use this to set a datatype for the database if you need the element to always have one (like 'date').  set needsDataType to false if you use this.
		$this->adminCanMakeRequired = true; // set to true if the webmaster should be able to toggle this element as required/not required
		$this->alwaysValidateInputs = true; // so the check of dates that depend on other elements always runs. generateValidationCode() checks for required itself, and returns nothing when there's nothing to check.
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
		return
"**Element:** Date Selector (date).
**Description:** A date selector. The user interface is provided by the browser.
**Properties:**
- defaultDate (date, the default date value for the date selector. Provide a value in one of the following formats:  YYYY-MM-DD for a specific date, {TODAY} for the current date, {TODAY+7} for a date relative to the current date (accepts any positive or negative integer). {element_handle} for the same date as another date element in the form, which also changes this date whenever a user changes that element. {element_handle+7} or {element_handle-14} for a number of days after or before the date in that element. Leave blank for no default date.)
- minDate (date, optional, the minimum date that can be selected. Accepts the same formats as defaultDate. With {element_handle}, the minimum is whatever date is in that element, and with {element_handle+7} it is 7 days after that.)
- maxDate (date, optional, the maximum date that can be selected. Accepts the same formats as defaultDate. With {element_handle}, the maximum is whatever date is in that element, and with {element_handle+7} it is 7 days after that.)
**Examples:**
- A date selector that defaults to the current date: { defaultDate: \"{TODAY}\" }
- A date selector that defaults to one year before the current date: { defaultDate: \"{TODAY-365}\" }
- A date selector that defaults to May 9, 1969: { defaultDate: \"1969-05-09\" }
- A date selector with no default date and a minimum date of Jan 1 2020: { minDate: \"2020-01-01\" }
- A date selector with no default date and a maximum date of Dec 31 2020: { maxDate: \"2020-12-31\" }
- A date selector that defaults to 7 days from today, with a minimum date of today and a maximum date of 30 days from today: { defaultDate: \"{TODAY+7}\", minDate: \"{TODAY}\", maxDate: \"{TODAY+30}\" }
- An end date that starts out the same as the start date, and can't be before it: { defaultDate: \"{events_start_date}\", minDate: \"{events_start_date}\" }
- An end date that has to be from 1 to 14 days after the start date: { minDate: \"{events_start_date+1}\", maxDate: \"{events_start_date+14}\" }";
	}
}

#[AllowDynamicProperties]
class formulizeDateElementHandler extends formulizeElementsHandler {

	/**
	 * Where a date element's ele_value refers to other elements - see formulizeElementReferences. The default, earliest and
	 * latest dates can each be a {handle} token, or a number of days from one, such as {handle+7}.
	 */
	public static $eleValueReferences = array(
		ELE_VALUE_DATE_DEFAULT => array('shape' => 'tokens', 'day_offsets' => true),
		ELE_VALUE_DATE_MIN => array('shape' => 'tokens', 'day_offsets' => true),
		ELE_VALUE_DATE_MAX => array('shape' => 'tokens', 'day_offsets' => true),
	);

	var $db;
	var $clickable; // used in formatDataForList
	var $striphtml; // used in formatDataForList
	var $length; // used in formatDataForList

	function __construct($db) {
		$this->db =& $db;
	}

	function create() {
		return new formulizeDateElement();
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
		foreach($properties as $key => $value) {
			// accept any string that starts and ends with {} as is, otherwise strings must be in YYYY-MM-DD format
			// integers are not valid for date elements
			// empty values are accepted as is (results in no default date)
			if($value AND (
				!is_string($value) OR
					(!preg_match("/^\d{4}-\d{2}-\d{2}$/", $value) AND (substr($value, 0, 1) != "{" OR substr($value, -1) != "}"))
				)){
				unset($properties[$key]);
			}
		}
		if(isset($properties['defaultDate'])) {
			$ele_value[ELE_VALUE_DATE_DEFAULT] = $properties['defaultDate'];
		}
		if(isset($properties['minDate'])) {
			$ele_value[ELE_VALUE_DATE_MIN] = $properties['minDate'];
		}
		if(isset($properties['maxDate'])) {
			$ele_value[ELE_VALUE_DATE_MAX] = $properties['maxDate'];
		}
		return [
			'ele_value' => $ele_value
		];
	}

	public function getDefaultEleValue() {
		return array(
			ELE_VALUE_DATE_DEFAULT => '',
			ELE_VALUE_DATE_MIN => '',
			ELE_VALUE_DATE_MAX => ''
		);
	}

	// this method would gather any data that we need to pass to the template, besides the ele_value and other properties that are already part of the basic element class
	// it receives the element object and returns an array of data that will go to the admin UI template
	// when dealing with new elements, $element might be FALSE
	// can organize template data into two top level keys, advanced-tab-values and options-tab-values, if there are some options for the element type that appear on the Advanced tab in the admin UI. This requires an additional template file with _advanced.html as the end of the name. Text elements have an example.
	function adminPrepare($element) {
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
			if($ele_value[0] != _DATE_DEFAULT AND $ele_value[0] != "") { // still checking for old YYYY-mm-dd string, just in case.  It should never be sent back as a value now, but if we've missed something and it is sent back, leaving this check here ensures it will properly be turned into "", ie: no date.
				if(preg_replace("/[^A-Z{}]/","", $ele_value[0]) === "{TODAY}") {
					$ele_value[0] = $ele_value[0];
				} elseif(substr($ele_value[0], 0, 1) !='{' OR substr($ele_value[0], -1) !='}') {
					$ele_value[0] = date("Y-m-d", strtotime($ele_value[0]));
				}
			} else {
				$ele_value[0] = "";
			}
			$element->setVar('ele_value', $ele_value);
		}
		return $changed;
	}

	/**
	 * The other elements in the form that this element's default, earliest and latest dates refer to, such as {start_date}.
	 * This element is drawn again when their values change.
	 * @param object $element The element object
	 * @param array $settings Optional. Which of the settings to look in. All three by default.
	 * @return array The handles of the elements, with their ids as the keys
	 */
	public function elementsInDateSettings($element, $settings = array(ELE_VALUE_DATE_DEFAULT, ELE_VALUE_DATE_MIN, ELE_VALUE_DATE_MAX)) {
		$ele_value = $element->getVar('ele_value');
		$handles = array();
		foreach($settings as $setting) {
			if($referencedElement = formulize_elementInDateSetting($ele_value[$setting] ?? '')
				AND $referencedElement->getVar('id_form') == $element->getVar('id_form')
				AND $referencedElement->getVar('ele_id') != $element->getVar('ele_id')) {
				$handles[$referencedElement->getVar('ele_id')] = $referencedElement->getVar('ele_handle');
			}
		}
		return $handles;
	}

	/**
	 * The elements whose values this element takes its date from, when they change: the one its default refers to, or if it has a
	 * dynamic default, which is used instead of the default, the ones in the conditions of that.
	 * @param object $element The element object
	 * @return array The ids of the elements
	 */
	private function elementsDateIsTakenFrom($element) {
		$dynamicDefaultConditions = $element->getVar('ele_dynamicdefault_conditions');
		if(!$element->getVar('ele_dynamicdefault_source') OR !$dynamicDefaultConditions) {
			return array_keys($this->elementsInDateSettings($element, array(ELE_VALUE_DATE_DEFAULT)));
		}
		$elementIds = array();
		foreach((array) $dynamicDefaultConditions[2] as $term) {
			if($referencedElement = formulize_elementInDateSetting($term)) {
				$elementIds[] = $referencedElement->getVar('ele_id');
			}
		}
		return $elementIds;
	}

	/**
	 * Returns the default value for this element, for a new entry in the specified form.
	 * Determines database ready values, not necessarily human readable values
	 * @param object $element The element object
	 * @param int|string $entry_id 'new' or the id of an entry we should use when evaluating the default value - only relevant when determining second pass at defaults when subform entries are written? (which would be better done by comprehensive conditional rendering?)
	 * @return mixed The default value
	 */
	function getDefaultValue($element, $entry_id = 'new') {
		$ele_value = $element->getVar('ele_value');
		$default = getDateElementDefault($ele_value[0], $entry_id);
		if (false !== $default) {
			$default = is_numeric($default) ? date("Y-m-d", $default) : $default;
		}
		return $default;
	}

	// this method reads the current state of an element based on the user's input, and the admin options, and sets ele_value to what it needs to be so we can render the element correctly
	// it must return $ele_value, with the correct value set in it, so that it will render as expected in the render method
	// $element is the element object
	// $value is the value that was retrieved from the database for this element in the active entry.  It is a raw value, no processing has been applied, it is exactly what is in the database (as prepared in the prepareDataForSaving method and then written to the DB)
	// $entry_id is the ID of the entry being loaded
	function loadValue($element, $value, $entry_id) {
		// The saved value replaces the default, even when nothing is saved, including a default like {TODAY} or {elementHandle}. loadValue() in
		// formdisplay.php has already kept the default for a blank value, if the element is set to use it then, and render() works it out.
		$ele_value = $element->getVar('ele_value');
		$ele_value[0] = $value;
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

		if($isDisabled) {

			// a default like {TODAY} or {elementHandle} is worked out here, the same as it is when the element can be changed
			if(substr((string) $ele_value[0], 0, 1) == '{') {
				$defaultTimestamp = getDateElementDefault($ele_value[0], $entry_id);
				$ele_value[0] = $defaultTimestamp === "" ? "" : date('Y-m-d', $defaultTimestamp);
			}
			$form_ele = new XoopsFormLabel($caption, $this->makeValueSafeForReadOnlyDisplay(
				(($ele_value[0] AND $ele_value[0] != _DATE_DEFAULT) ? $this->prepareDataForDataset($ele_value[0], $element->getVar('ele_handle'), $entry_id) : ""),
				$element->getVar('ele_handle'), $entry_id));

		} else {

			// When the element that the default refers to has just been changed on the page, this takes its date, whatever is saved here
			$takenFrom = $this->elementsDateIsTakenFrom($element);
			$changedElement = $GLOBALS['formulize_asynchronousChangedElement'] ?? null;
			if($changedElement AND !$element->getVar('ele_dynamicdefault_source') AND $changedElement['entry_id'] == $entry_id AND in_array($changedElement['ele_id'], $takenFrom)) {
				$ele_value[0] = $element->getVar('ele_value')[0];
			}

			// if there's no value (ie: it's blank) ... OR it's the default value because someone submitted a date field without actually specifying a date, that last part added by jwe 10/23/04
			if(!$ele_value[0] OR $ele_value[0] == _DATE_DEFAULT) {
				$form_ele = new XoopsFormTextDateSelect($caption, $markupName, 15, "");
			} else {
				$form_ele = new XoopsFormTextDateSelect($caption, $markupName, 15, getDateElementDefault($ele_value[0], $entry_id));
			} // end of check to see if the default setting is for real
			if (!$isDisabled) {
				$limit_past = (isset($ele_value["date_past_days"]) and $ele_value["date_past_days"] != "");
				$limit_future = (isset($ele_value["date_future_days"]) and $ele_value["date_future_days"] != "");
				if ($limit_past or $limit_future) {
					if($limit_past AND ($pastSeedDate = getDateElementDefault($ele_value["date_past_days"], $entry_id)) !== "") {
						$form_ele->setExtra(" min='".date('Y-m-d', $pastSeedDate)."' ");
					}
					if($limit_future AND ($futureSeedDate = getDateElementDefault($ele_value["date_future_days"], $entry_id)) !== "") {
						$form_ele->setExtra(" max='".date('Y-m-d', $futureSeedDate)."' ");
					}
					$form_ele->setExtra(" onchange=\"javascript:check_date_limits('$markupName');\" onclick=\"javascript:check_date_limits('$markupName');\" onblur=\"javascript:check_date_limits('$markupName');\" jquerytag=\"$markupName\" ");
				} else {
					$form_ele->setExtra(" jquerytag=\"$markupName\" ");
				}
				// Drawing this again loses the date on the page, so conditional.js puts it back, unless one of the elements named here is what changed
				if($this->elementsInDateSettings($element)) {
					$takenFromMarkupNames = array();
					foreach($takenFrom as $takenFromId) {
						$takenFromMarkupNames[] = 'de_'.$element->getVar('id_form').'_'.$entry_id.'_'.$takenFromId;
					}
					$form_ele->setExtra(" data-formulize-date-taken-from=\"".implode(' ', $takenFromMarkupNames)."\" ");
				}
			}
		}
		return $form_ele;
	}

	// this method returns any custom validation code (javascript) that should figure out how to validate this element
	// 'myform' is a name enforced by convention that refers to the form where this element resides
	// use the adminCanMakeRequired property and alwaysValidateInputs property to control when/if this validation code is respected
	function generateValidationCode($caption, $markupName, $element, $entry_id=false) {
		$validationCode = array();
		// added validation code - sept 5 2007 - jwe
		$eltname = $markupName;
		$eltcaption = $caption;
		$eltmsg = empty($eltcaption) ? sprintf( _FORM_ENTER, $eltname ) : sprintf( _FORM_ENTER, strip_tags(htmlspecialchars_decode($eltcaption, ENT_QUOTES)));
		$eltmsg = str_replace('"', '\"', stripslashes( $eltmsg ) );
		// parseInt() is used to determine if the element value contains a number
		// Date.parse() would be better, except that it will fail for dd-mm-YYYY format, ie: 22-11-2013
		if($element->getVar('ele_required')) {
			$validationCode[] = "\nif (isNaN(parseInt(myform.{$eltname}.value))) {\n window.alert(\"{$eltmsg}\");\n myform.{$eltname}.focus();\n return false;\n }\n";
		}
		// The date is checked as it's entered, but when its earliest or latest date comes from another element, that can change afterwards, so it's checked again here
		if($this->elementsInDateSettings($element, array(ELE_VALUE_DATE_MIN, ELE_VALUE_DATE_MAX))) {
			$captionText = json_encode(trim(strip_tags(htmlspecialchars_decode((string) $eltcaption, ENT_QUOTES))), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
			$validationCode[] = "\nif (!formulize_dateIsWithinLimits(myform.{$eltname}, $captionText)) {\n return false;\n }\n";
		}
		return $validationCode;
	}

	// this method will read what the user submitted, and package it up however we want for insertion into the form's datatable
	// You can return null to cause a null value to be saved in the database
	// $value is what the user submitted
	// $element is the element object
	// $subformBlankCounter is the counter for the subform blank entries, if applicable
	function prepareDataForSaving($value, $element, $entry_id=null, $subformBlankCounter=null) {
		$timestamp = strtotime($value);
		if ($value != _DATE_DEFAULT AND $value != "" AND $timestamp !== false) { // $timestamp !== false should catch everything by itself? under some circumstance not yet figured out, the other checks could be useful?
			$value = date("Y-m-d", $timestamp);
		} else {
			$value = null; // forget about this date element and go on to the next element in the form
		}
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
		return $value ? date(_SHORTDATESTRING, strtotime($value)) : "";
	}

	// this method will take a text value that the user has specified at some point, and convert it to a value that will work for comparing with values in the database.  This is used primarily for preparing user submitted text values for saving in the database, or for comparing to values in the database, such as when users search for things.  The typical user submitted values would be coming from a condition form (ie: fieldX = [term the user typed in]) or other situation where the user types in a value that needs to interact with the database.
	// it is only necessary to do special logic here if the values stored in the database do not match what users would be typing, ie: you're using coded numbers in the database, but displaying text on screen to users
	// this would be where a Yes value would be converted to a 1, for example, in the case of a yes/no element, since 1 is how yes is represented in the database for that element type
	// $partialMatch is used to indicate if we should search the values for partial string matches, like On matching Ontario.  This happens in the gatherDataset function when processing filter terms (ie: searches typed by users in a list of entries)
	// if $partialMatch is true, then an array may be returned, since there may be more than one matching value, otherwise a single value should be returned.
	// if literal text that users type can be used as is to interact with the database, simply return the $value
	// LINKED ELEMENTS AND UITEXT ARE RESOLVED PRIOR TO THIS METHOD BEING CALLED
	function prepareLiteralTextForDB($value, $element, $partialMatch=false) {
		// An empty value is the absence of a date, not a date, so it has to come back out empty.
		// strtotime("") is false, and date() reads false as the timestamp 0, so without this a search for blank dates
		// silently becomes a search for 1970-01-01. That breaks {BLANK} on a date column two ways: the "= ''" half of the
		// pair looks for the epoch, and the "IS NULL" half becomes the malformed "IS NULL 1970-01-01". The second of those
		// also stops the clause ending in IS NULL, which is how the extraction layer recognises that a main form entry with
		// no connected entry at all should still be found, so the connected form gets an INNER join and those entries are
		// dropped from the results.
		if(trim((string) $value) === "") {
			return $value;
		}
		$firstChar = substr($value, 0, 1);
		$operators = array("=", "!", ">", "<");
		// A whole year or month is not one day, so keep it as typed, because strtotime reads 2026 as a time of day today,
		// and March as today's date in March. List searches turn the term as typed into a range (see buildSearchWhereClause),
		// and a LIKE condition matches it as typed, since dates are stored as YYYY-MM-DD.
		// Anything strtotime can't read is kept as typed too, ie: %2026-03%, rather than date() reading false as 1970-01-01.
		// A date in the format the site shows dates in is read in that format first, because strtotime reads 05/03/2026 as May 3, even on a site that shows dates as d/m/Y
		// When the term can be part of a date ($partialMatch, ie: LIKE), digits and separators that don't make up a whole date are kept as typed, because strtotime fills
		// in what's missing, so 05/03 would become May 3 this year. They are matched against the date as stored and as the site shows it. Words like yesterday are still read as dates.
		if(!in_array($firstChar, $operators) AND !formulize_dateSpanInTerm($value)) {
			$isoValue = formulize_dateValueAsISO($value);
			$dateParts = date_parse($value);
			$namesADay = ($dateParts['error_count'] == 0 AND $dateParts['year'] !== false AND $dateParts['month'] !== false AND $dateParts['day'] !== false);
			$partOfADate = ($partialMatch AND !$namesADay AND preg_match('/^[\d\s\/.\-]+$/', $value));
			if(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $isoValue)) {
				$value = $isoValue;
			} elseif(!$partOfADate AND ($timestamp = strtotime($value)) !== false) {
				$value = date('Y-m-d', $timestamp);
			}
		}
		return $value;
	}

	/**
	 * Turn a search for a whole month or year into a range, so that "October" finds every day in October rather than the
	 * one day strtotime would collapse it to (which is today's date in October - not a reading anybody intends).
	 *
	 * The other thing handled here is part of a date with LIKE, on a site that shows dates differently than they are stored,
	 * so that it also matches the date as the site shows it. Anything else returns false, which sends the term back to the
	 * ordinary date handling in the extraction layer completely untouched.
	 *
	 * $rawTerm carries what was typed, and $term carries the value prepareLiteralTextForDB made of it: a whole date written
	 * out becomes YYYY-MM-DD, but matching it the way the site shows dates needs the original. This is deliberately a
	 * parameter rather than something prepareLiteralTextForDB records on $this for this method to read back -
	 * prepareLiteralTextForDB is called from many places that have nothing to do with searching, and a value stashed on the
	 * handler instance between two calls would depend on nothing else using that same shared instance in between, which is
	 * not something this method can guarantee.
	 *
	 * @param string $term The search term, already passed through prepareLiteralTextForDB by the caller
	 * @param string $operator The normalized operator
	 * @param string $quotes Unused here, the range is quoted as dates regardless
	 * @param string $likebits The wildcards for a partial match, used when matching the date as the site shows it. A range is never a substring match.
	 * @param int $fid The form id
	 * @param string $tableAlias Unused here, the column reference below is already qualified
	 * @param string $queryElement The fully qualified column being searched
	 * @param string $rawTerm The search term as originally typed, before prepareLiteralTextForDB converted it
	 * @param array|null $period Optional. The start and end to compare with, when the caller has worked them out, ie: the first and last moments of a day, on a
	 * column with a time as well (see formulize_dateSpanInTerm). Otherwise the period is read from $rawTerm.
	 * @return string|false The where clause, or false to leave this term to the ordinary handling
	 */
	function buildSearchWhereClause($term, $operator, $quotes, $likebits, $fid, $tableAlias = 'main', $queryElement = '', $rawTerm = '', $period = null) {

		$searchPeriod = $period ? $period : formulize_dateSpanInTerm($rawTerm);
		if (!$searchPeriod OR !$queryElement) {
			// Not needed if the site shows dates as they are stored, then the search carries on the way it would for any other element
			$searchOperator = trim($operator);
			if ($queryElement AND $dateLikeComparison = formulize_dateLikeComparison($searchOperator, $queryElement, $term, $rawTerm, $likebits)) {
				return $dateLikeComparison;
			}
			return $this->buildClauseForTermThatIsNotADate($term, $searchOperator, $queryElement);
		}
		return formulize_dateSpanComparison($operator, $queryElement, "'" . formulize_db_escape($searchPeriod['start']) . "'", "'" . formulize_db_escape($searchPeriod['end']) . "'");
	}

	/**
	 * Build the clause for a search that compares a date with something that isn't one, instead of putting it in the SQL (see formulize_dateComparedWithTermThatIsNotADate).
	 * A blank term finds blank dates, with = and !=. Otherwise it's a term that isn't a date, like any other. In a list, only the dates stay in the list.
	 *
	 * @param string $term The term, already passed through prepareLiteralTextForDB. An IN list is ('a','b').
	 * @param string $operator The normalized operator
	 * @param string $queryElement The fully qualified column being searched
	 * @return string|false The clause to use, or false if the term can be compared with a date, so the search carries on as normal
	 */
	function buildClauseForTermThatIsNotADate($term, $operator, $queryElement) {
		if(!$queryElement) {
			return false;
		}
		$everyEntryMatches = formulize_dateComparedWithTermThatIsNotADate($operator);
		if($everyEntryMatches === null) {
			return false;
		}
		if($operator == 'IN' OR $operator == 'NOT IN') {
			preg_match_all("/'([^']*)'/", (string) $term, $listItems);
			$dates = array_filter($listItems[1], 'formulize_termIsADate');
			if(count($dates) == count($listItems[1])) {
				return false;
			}
			if(!empty($dates)) {
				return " $queryElement $operator ('".implode("','", $dates)."') ";
			}
		} elseif(formulize_termIsADate($term)) {
			// a real date carries on as normal, except that an empty date from old data is before it, and nothing is before a blank (see formulize_dateSpanComparison)
			$quotedDate = "'".formulize_db_escape($term)."'";
			return ($operator == '<' OR $operator == '<=') ? formulize_dateSpanComparison($operator, $queryElement, $quotedDate, $quotedDate) : false;
		} elseif(trim((string) $term) === '' AND ($everyEntryMatches OR $operator == '=' OR $operator == '<=>')) {
			return formulize_blankDateComparison($queryElement, $everyEntryMatches);
		}
		return $everyEntryMatches ? " 1=1 " : " 1=0 ";
	}

	// this method will format a dataset value for display on screen when a list of entries is prepared
	// for standard elements, this step is where linked selectboxes potentially become clickable or not, among other things
	// Set certain properties in this function, to control whether the output will be sent through a "make clickable" function afterwards, sent through an HTML character filter (a security precaution), and trimmed to a certain length with ... appended.
	function formatDataForList($value, $handle="", $entry_id=0, $textWidth=100) {
		$this->clickable = false;
		$this->dataIsHtml = false; // plain text value - gets HTML-escaped
		$this->length = 100;
		return parent::formatDataForList($value); // always return the result of formatDataForList through the parent class (where the properties you set here are enforced)
	}

}


