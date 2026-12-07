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

/**
 * A Map Shape element holds an area on a map: a polygon, drawn and edited on a small map in the form.
 *
 * The whole shape is one value, stored as a GeoJSON Polygon geometry, for example
 * {"type":"Polygon","coordinates":[[[-79.38,43.65],[-79.37,43.65],[-79.37,43.64],[-79.38,43.65]]]}.
 * GeoJSON puts the longitude first, and closes the ring by repeating the first corner, so the stored value
 * works as it is in QGIS, geojson.io and other mapping tools. Every value that's written goes through
 * formulizeMapShapeElementHandler::normalizePolygon(), so what's stored is always in that form.
 *
 * A map screen can show a form's entries as areas, by its Map shape element (see displayMap()).
 */
class formulizeMapShapeElement extends formulizeElement {

	public static $category = "maps";

	function __construct() {
		$this->name = "Map Shape";
		$this->hasData = true;
		$this->needsDataType = false;
		$this->overrideDataType = "text";
		$this->adminCanMakeRequired = true;
		$this->alwaysValidateInputs = false;
		parent::__construct();
	}

	/**
	 * Only the plain search box: the other searches offer the values in the entries to pick from, and a shape's value
	 * is its coordinates, which mean nothing to read.
	 * @return array Stored values, as in formulizeHandler::listScreenSearchTypes()
	 */
	function allowedListSearchTypes() {
		return array('Box');
	}

	function listSearchType() {
		return 'Box';
	}

	/**
	 * The properties the MCP element tools take for this type. See formulizeHandler::discoverElementTypes().
	 * @param bool|int $update True when describing the properties for updating an element, rather than creating one.
	 * @return string The description, with examples.
	 */
	public static function mcpElementPropertiesDescriptionAndExamples($update = false) {
		return
"**Element:** Map Shape (mapShape)
**Description:** An area on a map. People draw it on a small map in the form, clicking at each corner, and change it by dragging the corners. Use it for things that cover an area, such as a parcel of land, a neighbourhood, or a delivery zone. A map screen can show a form's entries as areas, by this element (see create_map_screen, with plot_by 'shapes'). For a single point, use a pair of number boxes for latitude and longitude instead. A new Map Shape element comes with a Map Shape Area element, straight after it, that keeps the size of its area in hectares (see update_map_shape_area_element to change the unit).
**Values:** an entry's value is a GeoJSON Polygon geometry, as a string, with longitude before latitude and the first corner repeated at the end, for example: {\"type\":\"Polygon\",\"coordinates\":[[[-79.38,43.65],[-79.37,43.65],[-79.37,43.64],[-79.38,43.65]]]}. When writing entries you can also give a list of [latitude, longitude] corners, as a string, for example: [[43.65,-79.38],[43.65,-79.37],[43.64,-79.37]]. A shape needs at least three corners.
**Properties:**
- tileset (string, the map imagery: 'osm' = OpenStreetMap street map, the default; 'topo' = OpenTopoMap, with terrain; 'esri' = Esri satellite imagery; 'custom' = another tile service, which needs customTileUrl)
- customTileUrl (string, for a custom tileset, the address of each tile, with {z}, {x} and {y}, and {key} where the key goes)
- customTileKey (string, for a custom tileset, the key the tile service gave you. It reaches everyone's browser, so use one the service allows to be public)
- customTileAttribution (string, for a custom tileset, the credit the tile service requires)
- height (integer, the height of the map in the form, in pixels. Default is 400)
- centerLatitude and centerLongitude (numbers, where the map starts when the entry has no shape yet. Leave them out to start with the whole world)
- zoom (integer from 1 to 19, how close the map starts when the entry has no shape yet. Default is 2 with no centre, and 12 with one)
**Examples:**
- A map shape for the area a delivery driver covers, starting over Toronto: { centerLatitude: 43.65, centerLongitude: -79.38, zoom: 11 }
- A map shape on satellite imagery, with a taller map: { tileset: 'esri', height: 600 }";
	}

	/**
	 * The properties of the create_map_shape_element and update_map_shape_element tools, which only make this one type
	 * of element, so their schema can name each property. See formulizeHandler::discoverElementTypes().
	 * @param bool|int $update True when describing the properties for updating an element.
	 * @return array The schema.
	 */
	public static function mcpSingleTypeElementProperties($update = false) {
		return array(
			'properties' => array(
				'tileset' => array(
					'type' => 'string',
					'enum' => formulize_mapTilesets(),
					'description' => "The map imagery: 'osm' = OpenStreetMap street map, the default; 'topo' = OpenTopoMap, with terrain; 'esri' = Esri satellite imagery; 'custom' = another tile service, which needs customTileUrl.",
				),
				'customTileUrl' => array(
					'type' => 'string',
					'description' => 'For a custom tileset, the address of each tile, with {z}, {x} and {y}, and {key} where the key goes.',
				),
				'customTileKey' => array(
					'type' => 'string',
					'description' => 'For a custom tileset, the key the tile service gave you. It reaches everyone\'s browser, so use one the service allows to be public.',
				),
				'customTileAttribution' => array(
					'type' => 'string',
					'description' => 'For a custom tileset, the credit the tile service requires.',
				),
				'height' => array(
					'type' => 'integer',
					'description' => 'The height of the map in the form, in pixels, from 150 to 1500. Default is 400.',
				),
				'centerLatitude' => array(
					'type' => 'number',
					'description' => 'With centerLongitude, where the map starts when an entry has no shape yet, in decimal degrees. Leave both out to start with the whole world.',
				),
				'centerLongitude' => array(
					'type' => 'number',
					'description' => 'With centerLatitude, where the map starts when an entry has no shape yet.',
				),
				'zoom' => array(
					'type' => 'integer',
					'description' => 'How close the map starts when an entry has no shape yet, from 1 for the whole world to 19 for a single building. Default is 2 with no centre, and 12 with one.',
				),
			),
		);
	}

}

#[AllowDynamicProperties]
class formulizeMapShapeElementHandler extends formulizeElementsHandler {

	var $db;
	var $clickable;
	var $striphtml;
	var $length;

	/** The most corners a shape can have, so one value can't grow without limit. */
	const MAX_CORNERS = 1000;

	function __construct($db) {
		$this->db =& $db;
	}

	function create() {
		return new formulizeMapShapeElement();
	}

	public function getDefaultEleValue() {
		return array(
			'tileset' => 'osm',
			'tileset_url' => '',
			'tileset_key' => '',
			'tileset_attribution' => '',
			'height' => 400,
			'center_lat' => '',
			'center_lng' => '',
			'zoom' => '',
		);
	}

	/**
	 * Turn a shape into the form it's stored in: a GeoJSON Polygon geometry, as compact JSON, with every coordinate
	 * rounded to seven decimal places (about a centimetre) and the ring closed. It accepts a GeoJSON Polygon, a GeoJSON
	 * Feature holding one, or a list of [latitude, longitude] corners, as a string or an array. Everything is rebuilt
	 * from the numbers, so nothing else in the input reaches the database.
	 *
	 * @param mixed $input The shape.
	 * @return string|false The stored form, or false when the input isn't a shape: fewer than three different corners,
	 *   a coordinate that isn't a number or is out of range, or more than MAX_CORNERS corners.
	 */
	public static function normalizePolygon($input) {
		if (is_string($input)) {
			$input = json_decode(trim($input), true);
		}
		if (!is_array($input)) {
			return false;
		}
		// a list of [latitude, longitude] corners
		$latLngOrder = false;
		if (!isset($input['type'])) {
			$ring = $input;
			$latLngOrder = true;
		} elseif ($input['type'] === 'Feature' AND isset($input['geometry'])) {
			return self::normalizePolygon($input['geometry']);
		} elseif ($input['type'] === 'Polygon' AND isset($input['coordinates'][0]) AND is_array($input['coordinates'][0])) {
			$ring = $input['coordinates'][0]; // the outer ring; holes are not kept
		} else {
			return false;
		}
		$corners = array();
		foreach ($ring as $point) {
			if (!is_array($point) OR count($point) < 2) {
				return false;
			}
			$point = array_values($point);
			if (!is_numeric($point[0]) OR !is_numeric($point[1])) {
				return false;
			}
			$lat = floatval($latLngOrder ? $point[0] : $point[1]);
			$lng = floatval($latLngOrder ? $point[1] : $point[0]);
			if (!is_finite($lat) OR !is_finite($lng) OR $lat < -90 OR $lat > 90 OR $lng < -180 OR $lng > 180) {
				return false;
			}
			$corner = array(round($lng, 7), round($lat, 7));
			// a corner the same as the one before it adds nothing
			if (!$corners OR $corners[count($corners) - 1] !== $corner) {
				$corners[] = $corner;
			}
		}
		// the ring is closed below, so a closing corner given here is not counted
		if (count($corners) > 1 AND $corners[0] === $corners[count($corners) - 1]) {
			array_pop($corners);
		}
		if (count($corners) < 3 OR count($corners) > self::MAX_CORNERS) {
			return false;
		}
		$corners[] = $corners[0];
		return json_encode(array('type' => 'Polygon', 'coordinates' => array($corners)));
	}

	/**
	 * The corners of a stored shape, as [latitude, longitude] pairs, without the closing corner, which is what Leaflet
	 * draws a polygon from.
	 * @param string $value A stored shape.
	 * @return array The corners, or an empty array when there is no shape.
	 */
	public static function polygonCorners($value) {
		if (!$value OR !$normalized = self::normalizePolygon($value)) {
			return array();
		}
		$geometry = json_decode($normalized, true);
		$corners = array();
		foreach ($geometry['coordinates'][0] as $point) {
			$corners[] = array($point[1], $point[0]);
		}
		array_pop($corners);
		return $corners;
	}

	/**
	 * The area of a stored shape, in square metres, on a sphere the size of the earth (radius 6,378,137 m), as Leaflet
	 * and Turf measure it. The sum is each side's share of the area between it and a pole. A shape drawn by hand is
	 * measured to well within 1%.
	 * This is the only place an area is worked out: the size of an area elements measure with it, see
	 * formulizeMapShapeAreaElementHandler::sizeOf().
	 * @param string $value A stored shape.
	 * @return float|false The area, or false when there is no shape.
	 */
	public static function areaOf($value) {
		$corners = self::polygonCorners($value);
		if (!$corners) {
			return false;
		}
		$radius = 6378137;
		$sum = 0;
		$count = count($corners);
		for ($i = 0; $i < $count; $i++) {
			list($lat1, $lng1) = $corners[$i];
			list($lat2, $lng2) = $corners[($i + 1) % $count];
			$sum += deg2rad($lng2 - $lng1) * (2 + sin(deg2rad($lat1)) + sin(deg2rad($lat2)));
		}
		return abs($sum * $radius * $radius / 2);
	}

	/**
	 * A new Map Shape element comes with the size of its area, in hectares, straight after it on the form, so the size
	 * can be a list column and go in a map's popup without anyone setting it up. Called by
	 * formulizeHandler::upsertElementSchemaAndResources() once the new element and its field exist. The size element can
	 * be deleted, or its unit changed, like any other.
	 * @param object $elementObject The new Map Shape element.
	 */
	public function afterElementCreated($elementObject) {
		$fid = $elementObject->getVar('fid');
		formulizeHandler::upsertElementSchemaAndResources(array(
			'fid' => $fid,
			'ele_type' => 'mapShapeArea',
			'ele_caption' => _formulize_MAP_SHAPE_AREA_DEFAULT_CAPTION,
			'ele_order' => figureOutOrder($elementObject->getVar('ele_id'), 0, $fid),
			'ele_display' => $elementObject->getVar('ele_display'),
			'ele_value' => array(
				'shape_element' => intval($elementObject->getVar('ele_id')),
				'unit' => 'hectares',
				'decimals' => 2,
			),
		));
	}

	function adminPrepare($element) {
		$ele_value = (is_object($element) AND $element->getVar('ele_value')) ? $element->getVar('ele_value') : array();
		$ele_value = array_merge($this->getDefaultEleValue(), is_array($ele_value) ? $ele_value : array());
		return array('ele_value' => $ele_value);
	}

	function adminSave($element, $ele_value = array(), $advancedTab = false) {
		$ele_value = self::cleanSettings($ele_value);
		// a custom tile address that Leaflet cannot fill in draws a blank map with no error, so the settings are not
		// saved, and what is printed is shown to the person saving
		if ($ele_value['tileset'] == 'custom' AND $ele_value['tileset_url'] !== '' AND !formulize_isUsableTileUrl($ele_value['tileset_url'])) {
			print sprintf(_AM_MAP_SCREEN_ERROR_TILE_URL, $ele_value['tileset_url']);
			return false;
		}
		$element->setVar('ele_value', $ele_value);
		return false;
	}

	/**
	 * Make the element's settings safe and complete: a known tile set, a sensible height, and a starting centre and
	 * zoom that are numbers in range or blank.
	 * @param array $settings The settings, keyed as in getDefaultEleValue().
	 * @return array The cleaned settings.
	 */
	private static function cleanSettings($settings) {
		$handler = new formulizeMapShapeElementHandler($GLOBALS['xoopsDB']);
		$clean = $handler->getDefaultEleValue();
		$settings = is_array($settings) ? $settings : array();
		if (isset($settings['tileset']) AND in_array($settings['tileset'], formulize_mapTilesets(), true)) {
			$clean['tileset'] = $settings['tileset'];
		}
		foreach (array('tileset_url', 'tileset_key', 'tileset_attribution') as $key) {
			$clean[$key] = isset($settings[$key]) ? trim((string) $settings[$key]) : '';
		}
		if (isset($settings['height']) AND is_numeric($settings['height'])) {
			$clean['height'] = max(150, min(1500, intval($settings['height'])));
		}
		if (isset($settings['center_lat'], $settings['center_lng']) AND is_numeric($settings['center_lat']) AND is_numeric($settings['center_lng'])
			AND abs(floatval($settings['center_lat'])) <= 90 AND abs(floatval($settings['center_lng'])) <= 180) {
			$clean['center_lat'] = floatval($settings['center_lat']);
			$clean['center_lng'] = floatval($settings['center_lng']);
		}
		if (isset($settings['zoom']) AND is_numeric($settings['zoom'])) {
			$clean['zoom'] = max(1, min(19, intval($settings['zoom'])));
		}
		return $clean;
	}

	/**
	 * Turn the properties the MCP tools and Public API use into the element's settings. See
	 * formulizeMapShapeElement::mcpElementPropertiesDescriptionAndExamples().
	 */
	public function validateEleValuePublicAPIProperties($properties, $ele_value = [], $elementIdentifier = null, $formId = null) {
		$ele_value = array_merge($this->getDefaultEleValue(), is_array($ele_value) ? $ele_value : array());
		$map = array(
			'tileset' => 'tileset',
			'customTileUrl' => 'tileset_url',
			'customTileKey' => 'tileset_key',
			'customTileAttribution' => 'tileset_attribution',
			'height' => 'height',
			'centerLatitude' => 'center_lat',
			'centerLongitude' => 'center_lng',
			'zoom' => 'zoom',
		);
		foreach ($map as $property => $key) {
			if (array_key_exists($property, $properties)) {
				$ele_value[$key] = $properties[$property];
			}
		}
		if (isset($properties['tileset']) AND !in_array($properties['tileset'], formulize_mapTilesets(), true)) {
			throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_TILESET, (is_scalar($properties['tileset']) ? $properties['tileset'] : gettype($properties['tileset'])), implode(', ', formulize_mapTilesets())));
		}
		$ele_value = self::cleanSettings($ele_value);
		if ($ele_value['tileset'] == 'custom' AND $ele_value['tileset_url'] === '') {
			throw new Exception(_AM_ELE_MAPSHAPE_ERROR_NO_TILE_URL);
		}
		// a custom tile address that Leaflet cannot fill in draws a blank map with no error, so it is refused when it
		// is being set or switched to, the same as on a map screen
		if ((array_key_exists('tileset', $properties) OR array_key_exists('customTileUrl', $properties))
			AND $ele_value['tileset'] == 'custom' AND !formulize_isUsableTileUrl($ele_value['tileset_url'])) {
			throw new Exception(sprintf(_AM_MAP_SCREEN_ERROR_TILE_URL, $ele_value['tileset_url']));
		}
		return array('ele_value' => $ele_value);
	}

	/**
	 * Report the element's settings with the properties validateEleValuePublicAPIProperties() takes. The tile key is
	 * reported only as whether there is one.
	 * @param array $element The element's fields, with serialized fields already unserialized.
	 * @return array The properties.
	 */
	public static function readPublicAPIProperties($element) {
		$handler = new formulizeMapShapeElementHandler($GLOBALS['xoopsDB']);
		$ele_value = array_merge($handler->getDefaultEleValue(), is_array($element['ele_value'] ?? null) ? $element['ele_value'] : array());
		$properties = array(
			'tileset' => $ele_value['tileset'],
			'height' => intval($ele_value['height']),
			'centerLatitude' => $ele_value['center_lat'] === '' ? null : floatval($ele_value['center_lat']),
			'centerLongitude' => $ele_value['center_lng'] === '' ? null : floatval($ele_value['center_lng']),
			'zoom' => $ele_value['zoom'] === '' ? null : intval($ele_value['zoom']),
		);
		if ($ele_value['tileset'] == 'custom') {
			$properties['customTileUrl'] = $ele_value['tileset_url'];
			$properties['customTileKeyIsSet'] = $ele_value['tileset_key'] !== '';
			$properties['customTileAttribution'] = $ele_value['tileset_attribution'];
		}
		return $properties;
	}

	function getDefaultValue($element, $entry_id = 'new') {
		return '';
	}

	function loadValue($element, $value, $entry_id) {
		$ele_value = $element->getVar('ele_value');
		$ele_value = is_array($ele_value) ? $ele_value : array();
		$ele_value['shape'] = (string) $value;
		return $ele_value;
	}

	/**
	 * A small map with the shape on it. People who can change it draw a new shape by clicking at each corner, and
	 * change one by dragging its corners; the shape goes in a hidden field as GeoJSON. Read only, it's the map alone.
	 */
	function render($ele_value, $caption, $markupName, $isDisabled, $element, $entry_id, $screen, $owner) {
		$ele_value = array_merge($this->getDefaultEleValue(), is_array($ele_value) ? $ele_value : array());
		$shape = isset($ele_value['shape']) ? $ele_value['shape'] : '';
		$corners = self::polygonCorners($shape);
		if ($isDisabled AND !$corners) {
			$config_handler = xoops_gethandler('config');
			$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
			return new XoopsFormLabel($caption, $formulizeConfig['show_empty_elements_when_read_only'] ? _formulize_MAP_SHAPE_NONE : '');
		}
		$config = array(
			'id' => $markupName,
			'corners' => $corners,
			'editable' => !$isDisabled,
			'tiles' => formulize_mapTileLayer($ele_value['tileset'], $ele_value['tileset_url'], $ele_value['tileset_key'], $ele_value['tileset_attribution']),
			'center' => ($ele_value['center_lat'] !== '' AND $ele_value['center_lng'] !== '') ? array(floatval($ele_value['center_lat']), floatval($ele_value['center_lng'])) : null,
			'zoom' => $ele_value['zoom'] !== '' ? intval($ele_value['zoom']) : null,
			'text' => formulize_scriptText('_formulize_MAP_SHAPE_JS_'),
		);
		$id = htmlspecialchars($markupName);
		$html = formulize_mapAssetsMarkup(!$isDisabled);
		$html .= '<div class="formulize-map-shape" id="' . $id . '-map" style="height:' . intval($ele_value['height']) . 'px;width:100%;" aria-describedby="' . $id . '-help-text"></div>';
		if (!$isDisabled) {
			$html .= '<div class="fz-callout fz-callout--info fz-mt-2 formulize-map-shape-hint" id="' . $id . '-hint" role="status" style="display:none;"></div>';
			$html .= '<div class="fz-cluster fz-mt-2">';
			$html .= '<button type="button" class="fz-btn fz-btn--sm" id="' . $id . '-draw">' . htmlspecialchars(_formulize_MAP_SHAPE_DRAW) . '</button>';
			$html .= '<button type="button" class="fz-btn fz-btn--sm fz-btn--ghost" id="' . $id . '-clear">' . htmlspecialchars(_formulize_MAP_SHAPE_CLEAR) . '</button>';
			$html .= '</div>';
			$html .= '<input type="hidden" name="' . $id . '" id="' . $id . '" value="' . htmlspecialchars($corners ? self::normalizePolygon($shape) : '') . '">';
		}
		$html .= '<script>formulizeMapShape.init(' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ');</script>';
		return new XoopsFormLabel($caption, $html);
	}

	function generateValidationCode($caption, $markupName, $element, $entry_id) {
		$eltmsg = empty($caption) ? sprintf(_FORM_ENTER, $markupName) : sprintf(_FORM_ENTER, strip_tags(htmlspecialchars_decode($caption, ENT_QUOTES)));
		$eltmsg = str_replace('"', '\"', stripslashes($eltmsg));
		return array(
			"if ( myform.{$markupName} && myform.{$markupName}.value === '' ) {\n",
			"window.alert(\"{$eltmsg}\");\n return false;\n",
			"}\n",
		);
	}

	/**
	 * Store what the form sent, in the form shapes are stored in. A blank value clears the shape; anything that isn't a
	 * shape is not saved.
	 */
	function prepareDataForSaving($value, $element, $entry_id = null, $subformBlankCounter = null) {
		$value = is_string($value) ? trim(htmlspecialchars_decode($value, ENT_QUOTES)) : $value;
		if ($value === '' OR $value === null) {
			return '';
		}
		$normalized = self::normalizePolygon($value);
		return $normalized === false ? null : $normalized;
	}

	function afterSavingLogic($value, $element_id, $entry_id) {
	}

	function prepareDataForDataset($value, $handle, $entry_id) {
		return $value;
	}

	/**
	 * A shape someone gives in words, such as through the MCP tools or an import, in the form shapes are stored in. A
	 * search is left as it was typed, since a part of a shape is not a shape.
	 */
	function prepareLiteralTextForDB($value, $element, $partialMatch = false) {
		if ($partialMatch OR !is_string($value) OR trim($value) === '') {
			return $value;
		}
		$normalized = self::normalizePolygon($value);
		return $normalized === false ? $value : $normalized;
	}

	/**
	 * In a list, a shape is described by how many corners it has, since the coordinates themselves mean nothing to read.
	 */
	function formatDataForList($value, $handle = "", $entry_id = 0, $textWidth = 100) {
		$this->clickable = false;
		$this->dataIsHtml = false;
		$this->length = 0;
		$corners = self::polygonCorners($value);
		return parent::formatDataForList($corners ? sprintf(_formulize_MAP_SHAPE_LIST_SUMMARY, count($corners)) : '');
	}

}
