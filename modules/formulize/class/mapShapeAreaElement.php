<?php
###############################################################################
##     Formulize - configurable data management, reporting, and workflows    ##
##                Copyright (c) 2026 The Formulize Project                   ##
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
##  Author of this file: The Formulize Project                               ##
##  URL: http://www.formulize.org                                            ##
###############################################################################

if (!defined("XOOPS_ROOT_PATH")) {
	exit();
}

require_once XOOPS_ROOT_PATH . "/modules/formulize/class/elements.php";
require_once XOOPS_ROOT_PATH . "/modules/formulize/class/mapShapeElement.php";

/**
 * A Map Shape Area element holds the size of the area in one of the form's Map Shape elements, as a plain number in the
 * unit it's set to, so a list can sort, search and add up the sizes, and a map's popup can show one with {handle}.
 *
 * Nobody types the size. It's worked out the way a derived value is, by the same machinery, whenever the entry is saved
 * by anything, because its handler has a derivedValueFormula() method (see formulize_elementTypeHasFormula()). The formula
 * is built from the element's settings each time, so it follows the Map Shape element through a rename.
 *
 * A new Map Shape element comes with one of these, in hectares (see formulizeMapShapeElementHandler::$companionElements).
 */
class formulizeMapShapeAreaElement extends formulizeElement {

	public static $category = "mapareas";

	function __construct() {
		$this->name = "Map Shape Area";
		$this->hasData = true;
		$this->needsDataType = false;
		$this->overrideDataType = "decimal(20,4)";
		$this->adminCanMakeRequired = false;
		$this->alwaysValidateInputs = false;
		$this->readOnly = true; // nobody types it, it's worked out when the entry is saved
		parent::__construct();
	}

	/**
	 * The properties the MCP element tools take for this type. See formulizeHandler::discoverElementTypes().
	 * @param bool|int $update True when describing the properties for updating an element, rather than creating one.
	 * @return string The description, with examples.
	 */
	public static function mcpElementPropertiesDescriptionAndExamples($update = false) {
		return
"**Element:** Map Shape Area (mapShapeArea)
**Description:** The size of the area in one of the form's Map Shape elements, worked out whenever an entry is saved. Nobody types it. It is a number in the unit you choose, so lists can sort and add up the sizes, and a map screen's description can show it. A new Map Shape element comes with one of these already, in hectares, so you only need this tool for a second size in another unit, or to change the unit.
**Properties:**
- shapeElement (string, the handle or id of the Map Shape element on the same form whose area this measures)".($update ? "" : " Required.")."
- unit (string, one of: ".implode(', ', array_keys(formulizeMapShapeAreaElementHandler::units())).". Default is hectares)
- decimals (integer from 0 to 4, how many decimal places to keep. Default is 2)
**Examples:**
- The size of a parcel in acres: { shapeElement: 'parcels_boundary', unit: 'acres' }
- The size in square metres, as a whole number: { shapeElement: 'parcels_boundary', unit: 'square_metres', decimals: 0 }";
	}

	/**
	 * The properties of the create_map_shape_area_element and update_map_shape_area_element tools.
	 * @param bool|int $update True when describing the properties for updating an element.
	 * @return array The schema.
	 */
	public static function mcpSingleTypeElementProperties($update = false) {
		$schema = array(
			'properties' => array(
				'shapeElement' => array(
					'type' => 'string',
					'description' => 'The handle or id of the Map Shape element, on the same form, whose area this measures.',
				),
				'unit' => array(
					'type' => 'string',
					'enum' => array_keys(formulizeMapShapeAreaElementHandler::units()),
					'description' => 'The unit the size is kept in. Default is hectares.',
				),
				'decimals' => array(
					'type' => 'integer',
					'description' => 'How many decimal places to keep, from 0 to 4. Default is 2.',
				),
			),
		);
		if (!$update) {
			$schema['required'] = array('shapeElement');
		}
		return $schema;
	}

}

#[AllowDynamicProperties]
class formulizeMapShapeAreaElementHandler extends formulizeElementsHandler {

	var $db;
	var $clickable;
	var $striphtml;
	var $length;

	/**
	 * The Map Shape element whose area it measures. Deleting that element leaves this one with nothing to measure, so
	 * the usage report names it, for the admin to delete or point at another shape.
	 */
	public static $eleValueReferences = array(
		'shape_element' => array('shape' => 'value', 'holds' => 'id', 'on_delete' => 'report',
			'describe' => 'the Map Shape element whose area it measures, which it has nothing to measure without'),
	);

	function __construct($db) {
		$this->db =& $db;
	}

	function create() {
		return new formulizeMapShapeAreaElement();
	}

	/**
	 * The units a size can be kept in, with how many square metres each one is.
	 * @return array unit => square metres
	 */
	public static function units() {
		return array(
			'hectares' => 10000,
			'acres' => 4046.8564224,
			'square_kilometres' => 1000000,
			'square_miles' => 2589988.110336,
			'square_metres' => 1,
		);
	}

	/**
	 * The short form of each unit, shown after a size, from the language files.
	 * @param string $unit A unit, as in units().
	 * @return string The abbreviation.
	 */
	public static function unitAbbreviation($unit) {
		$constant = '_formulize_MAP_SHAPE_AREA_UNIT_' . strtoupper($unit);
		return defined($constant) ? constant($constant) : '';
	}

	public function getDefaultEleValue() {
		return array(
			'shape_element' => 0,
			'unit' => 'hectares',
			'decimals' => 2,
		);
	}

	/**
	 * What a size made for a new Map Shape element has, besides the settings it starts with. See
	 * formulizeHandler::createCompanionElements().
	 * @param object $shapeElementObject The new Map Shape element.
	 * @return array Element properties.
	 */
	public function companionElementProperties($shapeElementObject) {
		return array('ele_caption' => _formulize_MAP_SHAPE_AREA_DEFAULT_CAPTION);
	}

	/**
	 * The size of a shape, in a unit, for the formula derivedValueFormula() writes.
	 * @param mixed $shape A stored shape. A list of values, from a dataset, uses the first one.
	 * @param string $unit A unit, as in units().
	 * @param int $decimals How many decimal places to keep.
	 * @return string|null The size, written the way the database gives back its decimal(20,4) field, so an unchanged
	 *   size isn't written again. Null when there is no shape, so a missing area isn't counted as none.
	 */
	public static function sizeOf($shape, $unit, $decimals) {
		if (is_array($shape)) {
			$shape = reset($shape);
		}
		$squareMetres = formulizeMapShapeElementHandler::areaOf($shape);
		$units = self::units();
		if ($squareMetres === false OR !isset($units[$unit])) {
			return null;
		}
		return sprintf('%.4F', round($squareMetres / $units[$unit], max(0, min(4, intval($decimals)))));
	}

	/**
	 * The formula that works out this element's value, in the form a derived value element's formula takes. See
	 * formulize_elementTypeHasFormula() and formulize_includeDerivedValueFormulas().
	 * @param object $elementObject The element.
	 * @return string The formula, or an empty string when the Map Shape element it measures is gone.
	 */
	public function derivedValueFormula($elementObject) {
		$ele_value = $elementObject->getVar('ele_value');
		$ele_value = is_array($ele_value) ? $ele_value : array();
		$shapeElement = isset($ele_value['shape_element']) ? _getElementObject($ele_value['shape_element']) : false;
		if (!$shapeElement OR !elementTypeIsOrExtends($shapeElement, 'mapShape')) {
			return '';
		}
		$handle = $shapeElement->getVar('ele_handle');
		$units = self::units();
		$unit = (isset($ele_value['unit']) AND isset($units[$ele_value['unit']])) ? $ele_value['unit'] : 'hectares';
		$decimals = isset($ele_value['decimals']) ? max(0, min(4, intval($ele_value['decimals']))) : 2;
		// a handle that can be a PHP variable is written as one, which the formula machinery fills in from the entry the
		// right way when the formula runs through a relationship. Any other handle is read from the entry directly.
		$shapeValue = preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $handle) ? '$' . $handle : "getValue(\$entry, '" . $handle . "')";
		return "\$value = formulizeMapShapeAreaElementHandler::sizeOf($shapeValue, '$unit', $decimals);";
	}

	/**
	 * Make the settings safe and complete: a Map Shape element on the same form, a known unit, and 0 to 4 decimal places.
	 * @param array $settings The settings, keyed as in getDefaultEleValue().
	 * @param int $formId The form the element is on.
	 * @return array The cleaned settings.
	 * @throws Exception When the shape element isn't a Map Shape element on the form.
	 */
	public static function cleanSettings($settings, $formId) {
		$handler = new formulizeMapShapeAreaElementHandler($GLOBALS['xoopsDB']);
		$clean = $handler->getDefaultEleValue();
		$settings = is_array($settings) ? $settings : array();
		$shapeElement = (isset($settings['shape_element']) AND $settings['shape_element'] !== '' AND $settings['shape_element'] !== 0) ? _getElementObject($settings['shape_element']) : false;
		if (!$shapeElement OR !elementTypeIsOrExtends($shapeElement, 'mapShape') OR intval($shapeElement->getVar('fid')) !== intval($formId)) {
			throw new Exception("The size of an area needs a Map Shape element on the same form to measure.");
		}
		$clean['shape_element'] = intval($shapeElement->getVar('ele_id'));
		if (isset($settings['unit']) AND array_key_exists($settings['unit'], self::units())) {
			$clean['unit'] = $settings['unit'];
		}
		if (isset($settings['decimals']) AND is_numeric($settings['decimals'])) {
			$clean['decimals'] = max(0, min(4, intval($settings['decimals'])));
		}
		return $clean;
	}

	/**
	 * The form's Map Shape elements, for the admin's choice of what to measure.
	 * @param int $formId The form.
	 * @return array element id => caption
	 */
	private function shapeElementOptions($formId) {
		$options = array();
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		foreach ($element_handler->getObjects(null, $formId) as $elementObject) {
			if (elementTypeIsOrExtends($elementObject, 'mapShape')) {
				$options[$elementObject->getVar('ele_id')] = strip_tags(trans($elementObject->getVar('ele_caption')));
			}
		}
		return $options;
	}

	function adminPrepare($element) {
		$ele_value = (is_object($element) AND $element->getVar('ele_value')) ? $element->getVar('ele_value') : array();
		$ele_value = array_merge($this->getDefaultEleValue(), is_array($ele_value) ? $ele_value : array());
		$formId = is_object($element) ? $element->getVar('fid') : intval($_GET['fid'] ?? 0);
		$units = array();
		foreach (array_keys(self::units()) as $unit) {
			$units[$unit] = constant('_AM_ELE_MAPSHAPEAREA_UNIT_' . strtoupper($unit));
		}
		global $xoopsUser;
		return array(
			'ele_value' => $ele_value,
			'shapeelementoptions' => $this->shapeElementOptions($formId),
			'unitoptions' => $units,
			// for the Update button, which works out the sizes again as a derived value's Update button does
			'uid' => $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0,
			'fid' => intval($formId),
		);
	}

	/**
	 * Saves the settings. The sizes already stored stay as they are until the values are updated, with the button on
	 * the Options tab, as a derived value's are when its formula changes.
	 */
	function adminSave($element, $ele_value = array(), $advancedTab = false) {
		try {
			$element->setVar('ele_value', self::cleanSettings($ele_value, $element->getVar('fid')));
		} catch (Exception $e) {
			print _AM_ELE_MAPSHAPEAREA_NEEDS_SHAPE;
		}
		return false;
	}

	/**
	 * Turn the properties the MCP tools and Public API use into the element's settings. See
	 * formulizeMapShapeAreaElement::mcpElementPropertiesDescriptionAndExamples().
	 */
	public function validateEleValuePublicAPIProperties($properties, $ele_value = [], $elementIdentifier = null, $formId = null) {
		$ele_value = array_merge($this->getDefaultEleValue(), is_array($ele_value) ? $ele_value : array());
		if (array_key_exists('shapeElement', $properties)) {
			$ele_value['shape_element'] = $properties['shapeElement'];
		}
		if (array_key_exists('unit', $properties)) {
			if (!array_key_exists($properties['unit'], self::units())) {
				throw new Exception("'".$properties['unit']."' is not a unit a size can be kept in. Use one of: ".implode(', ', array_keys(self::units())).".");
			}
			$ele_value['unit'] = $properties['unit'];
		}
		if (array_key_exists('decimals', $properties)) {
			$ele_value['decimals'] = $properties['decimals'];
		}
		if (!$formId AND $elementIdentifier AND $elementObject = _getElementObject($elementIdentifier)) {
			$formId = $elementObject->getVar('fid');
		}
		try {
			$ele_value = self::cleanSettings($ele_value, $formId);
		} catch (Exception $e) {
			throw new Exception("shapeElement must be the handle or id of a Map Shape element on the same form. Use get_form_details to find it.");
		}
		return array('ele_value' => $ele_value);
	}

	/**
	 * Report the element's settings with the properties validateEleValuePublicAPIProperties() takes.
	 * @param array $element The element's fields, with serialized fields already unserialized.
	 * @return array The properties.
	 */
	public static function readPublicAPIProperties($element) {
		$handler = new formulizeMapShapeAreaElementHandler($GLOBALS['xoopsDB']);
		$ele_value = array_merge($handler->getDefaultEleValue(), is_array($element['ele_value'] ?? null) ? $element['ele_value'] : array());
		$shapeElement = $ele_value['shape_element'] ? _getElementObject($ele_value['shape_element']) : false;
		return array(
			'shapeElement' => $shapeElement ? $shapeElement->getVar('ele_handle') : null,
			'unit' => $ele_value['unit'],
			'decimals' => intval($ele_value['decimals']),
		);
	}

	/**
	 * Configuration as code: the Map Shape element it measures goes out as a handle, and comes back in as the id of the
	 * element with that handle on the site it's imported into.
	 * @param array $eleValueData The element's settings.
	 * @param array $dependencyIdToHandleMap Element ids to handles.
	 * @return array The settings, with the shape element as an id.
	 */
	public function convertEleValueDependenciesForImport($eleValueData, $dependencyIdToHandleMap) {
		if (isset($eleValueData['shape_element']) AND $shapeElement = _getElementObject($eleValueData['shape_element'])) {
			$eleValueData['shape_element'] = intval($shapeElement->getVar('ele_id'));
		}
		return $eleValueData;
	}

	/**
	 * @param array $eleValueData The element's settings.
	 * @param array $dependencyIdToHandleMap Element ids to handles.
	 * @return array The settings, with the shape element as a handle.
	 */
	public function convertEleValueDependenciesForExport($eleValueData, $dependencyIdToHandleMap) {
		if (isset($eleValueData['shape_element']) AND $shapeElement = _getElementObject($eleValueData['shape_element'])) {
			$eleValueData['shape_element'] = $shapeElement->getVar('ele_handle');
		}
		return $eleValueData;
	}

	/**
	 * The elements it depends on, so an import makes the Map Shape element first.
	 * @param array $values The element's settings.
	 * @return array Element handles.
	 */
	public function getEleValueDependencies($values) {
		$shapeElement = !empty($values['shape_element']) ? _getElementObject($values['shape_element']) : false;
		if ($shapeElement) {
			return array($shapeElement->getVar('ele_handle'));
		}
		return (!empty($values['shape_element']) AND !is_numeric($values['shape_element'])) ? array($values['shape_element']) : array();
	}

	function getDefaultValue($element, $entry_id = 'new') {
		return null;
	}

	function loadValue($element, $value, $entry_id) {
		$ele_value = $element->getVar('ele_value');
		$ele_value = is_array($ele_value) ? $ele_value : array();
		// the size worked out again while the entry is being changed, if it has been, or else the one saved
		list($inProgress, $inProgressSize) = formulize_inProgressValue($element, $entry_id);
		$ele_value['size'] = $inProgress ? $inProgressSize : $value;
		return $ele_value;
	}

	/**
	 * The size, with its unit, as text. A new entry says it will be worked out, until its shape is drawn, when the size is
	 * worked out from the shape on the page (see formulize_formulaCanRunInNewEntry()).
	 */
	function render($ele_value, $caption, $markupName, $isDisabled, $element, $entry_id, $screen, $owner) {
		$ele_value = array_merge($this->getDefaultEleValue(), is_array($ele_value) ? $ele_value : array());
		$size = isset($ele_value['size']) ? $ele_value['size'] : '';
		$sizeWillBeWorkedOut = false;
		if ($entry_id == 'new') {
			// loadValue() doesn't read a new entry's size from the page, so it's read here
			list($sizeWillBeWorkedOut, $size) = formulize_inProgressValue($element, $entry_id);
			$sizeWillBeWorkedOut = !$sizeWillBeWorkedOut;
		}
		if ($sizeWillBeWorkedOut) {
			$text = _formulize_VALUE_WILL_BE_CALCULATED_AFTER_SAVE;
		} elseif ($size === '' OR $size === null) {
			$text = '';
		} else {
			$text = self::formatSize($size, $ele_value);
		}
		return new XoopsFormLabel($caption, htmlspecialchars($text), $markupName);
	}

	/**
	 * A size with its unit, such as "2.37 ha", in the site's number format.
	 * This is how every size is shown, in forms, lists and a list's calculations (see formulize_numberFormat()).
	 * @param mixed $size The stored size.
	 * @param array $ele_value The element's settings.
	 * @param int $decimalOverride Decimal places to use instead of the element's, such as for an average.
	 * @return string The size, or the value as it is when it isn't a number.
	 */
	public static function formatSize($size, $ele_value, $decimalOverride = 0) {
		if (!is_numeric($size)) {
			return (string) $size;
		}
		$ele_value = is_array($ele_value) ? $ele_value : array();
		$decimals = isset($ele_value['decimals']) ? max(0, min(4, intval($ele_value['decimals']))) : 2;
		$unit = isset($ele_value['unit']) ? $ele_value['unit'] : 'hectares';
		return _formulize_numberFormat($size, $decimalOverride, $decimals, false, '', false, '', false, '', true, ' ' . self::unitAbbreviation($unit));
	}

	function generateValidationCode($caption, $markupName, $element, $entry_id) {
		return array();
	}

	/**
	 * Nothing is typed into it, so nothing from a form is saved. The size is written when derived values are worked out.
	 */
	function prepareDataForSaving($value, $element, $entry_id = null, $subformBlankCounter = null) {
	}

	function afterSavingLogic($value, $element_id, $entry_id) {
	}

	function prepareDataForDataset($value, $handle, $entry_id) {
		return $value;
	}

	/**
	 * A size someone searches for, such as "2.5 ha", is compared as the number.
	 */
	function prepareLiteralTextForDB($value, $element, $partialMatch = false) {
		if (is_string($value) AND preg_match('/^\s*(-?[0-9]+(?:[.,][0-9]+)?)\s*[^0-9]*$/', $value, $matches)) {
			return str_replace(',', '.', $matches[1]);
		}
		return $value;
	}

	/**
	 * In a list, the size with its unit.
	 */
	function formatDataForList($value, $handle = "", $entry_id = 0, $textWidth = 100) {
		$this->clickable = false;
		$this->dataIsHtml = false;
		$this->length = 0;
		$ele_value = array();
		if ($handle AND $elementObject = _getElementObject($handle)) {
			$ele_value = $elementObject->getVar('ele_value');
		}
		return parent::formatDataForList(($value === '' OR $value === null) ? '' : self::formatSize($value, $ele_value));
	}

}
