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
    die("XOOPS root path not defined");
}

include_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions.php';
include_once XOOPS_ROOT_PATH . '/modules/formulize/include/extract.php';
include_once XOOPS_ROOT_PATH . '/modules/formulize/include/entriesdisplay.php';

/**
 * Include a map screen template (top, map, or bottom), making the given
 * variables available in its scope.
 */
function formulize_screenMapTemplate($screen, $type, $vars) {
    foreach ($vars as $k => $v) { $$k = $v; }
    $path = getTemplatePath($screen ? $screen : 'map', $type . 'template');
    if ($path) {
        include $path;
    }
}

/**
 * The tile services Formulize knows, for drawing maps: the address of each tile, the credit the service requires,
 * and how far in the map can zoom.
 * @return array Each tile set's name => array('url' => ..., 'attribution' => ..., 'maxZoom' => ...)
 */
function formulize_mapTilePresets() {
    return array(
        'osm'  => array(
            'url'         => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            'maxZoom'     => 19,
        ),
        'topo' => array(
            'url'         => 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png',
            'attribution' => 'Kartendaten: &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende, SRTM | Kartendarstellung: &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)',
            'maxZoom'     => 17,
        ),
        'esri' => array(
            'url'         => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            'attribution' => 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
            'maxZoom'     => 19,
        ),
    );
}

/**
 * The tile sets a map can be drawn with: the presets, and 'custom', a tile service of the site's own choosing, with
 * its address, key and credit given.
 * @return array The tile set names.
 */
function formulize_mapTilesets() {
    return array_merge(array_keys(formulize_mapTilePresets()), array('custom'));
}

/**
 * Is this an address Leaflet can load map tiles from? It must be a web address, with the placeholders for the zoom
 * level and the tile's position, which Leaflet fills in for each tile. {y} may be {-y}, which Leaflet uses for tile
 * services that count rows from the bottom. An address Leaflet cannot fill in draws a blank map with no error.
 * @param string $tileUrl The address.
 * @return bool
 */
function formulize_isUsableTileUrl($tileUrl) {
    return (bool) preg_match('#^https?://#i', $tileUrl)
        AND strpos($tileUrl, '{z}') !== false
        AND strpos($tileUrl, '{x}') !== false
        AND (strpos($tileUrl, '{y}') !== false OR strpos($tileUrl, '{-y}') !== false);
}

/**
 * The tiles a map is drawn with: the address of each tile, the credit the tile service requires, and how far in the
 * map can zoom.
 *
 * @param string $tileset One of formulize_mapTilesets(). Anything else gets OpenStreetMap.
 * @param string $url For 'custom', the address of each tile, with {key} where the key goes.
 * @param string $key For 'custom', the key, if the service needs one.
 * @param string $attribution For 'custom', the credit, which can be HTML.
 * @return array array('url' => ..., 'attribution' => ..., 'maxZoom' => ...)
 */
function formulize_mapTileLayer($tileset, $url = '', $key = '', $attribution = '') {
    $presets = formulize_mapTilePresets();
    if ($tileset === 'custom') {
        return array(
            'url'         => $key !== '' ? str_replace('{key}', $key, $url) : $url,
            'attribution' => $attribution,
            'maxZoom'     => 19,
        );
    }
    return isset($presets[$tileset]) ? $presets[$tileset] : $presets['osm'];
}

/**
 * The tags that load what the maps need, each only once per request, however many maps the page has: Leaflet, which
 * draws the maps, and for drawing and changing shapes, Leaflet-Geoman (free edition, MIT licence), and the scripts
 * of Formulize's own that draw the shapes and give them their words.
 *
 * Returned rather than printed, so an element can put them in its markup. The drawer runs each script file once per
 * page, so a form it shows after another still has them.
 *
 * @param bool $withShapeEditing Whether shapes will be drawn or changed, which needs Leaflet-Geoman as well.
 * @return string The tags, or an empty string when this request has already given them.
 */
function formulize_mapAssetsMarkup($withShapeEditing = false) {
    static $leafletGiven = false;
    static $shapesGiven = false;
    static $editingGiven = false;
    $markup = '';
    if (!$leafletGiven) {
        $leafletGiven = true;
        $markup .= '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" integrity="sha512-xodZBNTC5n17Xt2atTPuE1HxjVMSvLVW9ocqUKLsCC5CXdbqCmblAshOMAS6/keqq/sMZMZ19scR4PsZChSR7A==" crossorigin="">' . "\n";
        $markup .= '<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js" integrity="sha512-XQoYMqMTK8LvdxXYG3nZ448hOEQiglfqkJs1NOQV44cWnUrBc8PkAOcXy20w0vlaXaVUearIOBhiXZ5V3ynxwA==" crossorigin=""></script>' . "\n";
        // Leaflet gives a map's panes and controls z-indexes from 400 to 1000, which put them over the drawer and
        // anything else floating over the page. Each map keeps them to itself. The rule comes with Leaflet, rather
        // than from formulize.css, because a map can be on a page that doesn't load formulize.css.
        $markup .= '<style>.leaflet-container { isolation: isolate; }</style>' . "\n";
    }
    if ($withShapeEditing AND !$editingGiven) {
        $editingGiven = true;
        $markup .= '<link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.20.8/dist/leaflet-geoman.css" integrity="sha384-++juJE6hRzkkV4Ri9H2C+3yjCTdEk4PaZxptm3cpgKKjuMcAHErn35Q/0sGitZCR" crossorigin="">' . "\n";
        $markup .= '<script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.20.8/dist/leaflet-geoman.min.js" integrity="sha384-IvgCjLBHGEyNeTA3wklE1rAgQ6w6UosOkx35x9bKYhBT51z2XYdWEI3EuZUOmJG5" crossorigin=""></script>' . "\n";
    }
    if (!$shapesGiven) {
        $shapesGiven = true;
        $markup .= '<script src="' . XOOPS_URL . formulize_textScriptPath() . '"></script>' . "\n";
        $markup .= '<script src="' . XOOPS_URL . '/modules/formulize/include/js/mapshape.js?v=' . formulize_get_file_version('/modules/formulize/include/js/mapshape.js') . '"></script>' . "\n";
    }
    return $markup;
}

/**
 * Print the tags that load what a map screen needs. See formulize_mapAssetsMarkup().
 * @param bool $withShapeEditing Whether shapes will be drawn, which needs Leaflet-Geoman as well.
 * @return void
 */
function formulize_printLeafletAssets($withShapeEditing = false) {
    echo formulize_mapAssetsMarkup($withShapeEditing);
}

/**
 * Can the current user add entries from this map screen? Only when the screen has an Add button, the user can add
 * entries to the form (webmasters always can), and their groups can see and change the elements the new entry's
 * position goes into, since otherwise the form could not show or save it: the latitude and longitude elements on a
 * map of points, and the Map Shape element on a map of areas.
 *
 * @param formulizeMapScreen $screen The map screen.
 * @param int $fid The screen's form.
 * @return bool
 */
function formulize_mapScreenCanAdd($screen, $fid) {
    global $xoopsUser;
    if (!$screen OR trim(undoAllHTMLChars((string) $screen->getVar('add_button_text', 'n'))) === '') {
        return false;
    }
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
    $gperm_handler = xoops_gethandler('groupperm');
    if (!$gperm_handler->checkRight('add_own_entry', $fid, $groups, getFormulizeModId())) {
        return false;
    }
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $positionSettings = $screen->getVar('plot_by', 'n') == 'shapes' ? array('shape_element') : array('lat_element', 'lng_element');
    foreach ($positionSettings as $setting) {
        $elementObject = _getElementObject($screen->getVar($setting));
        if (!$elementObject OR $elementObject->getVar('id_form') != $fid OR !formulize_elementShownToGroups($elementObject, $groups)
            OR $element_handler->isElementDisabledForUser($elementObject, $xoopsUser)) {
            return false;
        }
    }
    return true;
}

/**
 * The values a new entry added from a map screen starts with: the latitude and longitude of the point that was clicked,
 * for the elements the screen is drawn from, or on a map of areas the area that was drawn, for its Map Shape element.
 * See formulize_startingValuesForNewEntry(). Only for someone who can add from the map, and only numbers in range are
 * accepted, so nothing else from the request can reach the form. Longitudes beyond the date line, which Leaflet gives
 * for a map that has been panned round the world, are brought back into -180 to 180.
 *
 * @param int $fid The form that the new entry is in.
 * @param array $request What the request says, from $_POST['formulize_startingValues']: id, the map screen, and lat and
 *        lng, the point, or shape, the area, as GeoJSON.
 * @return array The values, keyed by element handle, or an empty array if the map isn't on this form or there is no
 *         valid point or area.
 */
function formulize_mapScreenStartingValues($fid, $request) {
    $screen = xoops_getmodulehandler('mapScreen', 'formulize')->get(intval($request['id']));
    if (!$screen OR $screen->getVar('type') != 'map' OR $screen->getVar('fid') != $fid OR !formulize_mapScreenCanAdd($screen, $fid)) {
        return array();
    }
    // on a map of areas, the area that was drawn, for the screen's Map Shape element. It's only taken as a shape,
    // rebuilt from its numbers (see formulizeMapShapeElementHandler::normalizePolygon()).
    if ($screen->getVar('plot_by', 'n') == 'shapes') {
        $shapeElementObject = _getElementObject($screen->getVar('shape_element'));
        if (!$shapeElementObject OR $shapeElementObject->getVar('id_form') != $fid OR !isset($request['shape']) OR !is_string($request['shape'])) {
            return array();
        }
        xoops_getmodulehandler('mapShapeElement', 'formulize');
        $shape = formulizeMapShapeElementHandler::normalizePolygon($request['shape']);
        return $shape === false ? array() : array($shapeElementObject->getVar('ele_handle') => $shape);
    }
    $lat = isset($request['lat']) ? $request['lat'] : null;
    $lng = isset($request['lng']) ? $request['lng'] : null;
    if (!is_numeric($lat) OR !is_numeric($lng)) {
        return array();
    }
    $lat = floatval($lat);
    $lng = floatval($lng);
    if (!is_finite($lat) OR !is_finite($lng) OR $lat < -90 OR $lat > 90) {
        return array();
    }
    $lng = fmod($lng + 180, 360);
    $lng = ($lng < 0 ? $lng + 360 : $lng) - 180;
    $values = array();
    foreach (array('lat_element' => $lat, 'lng_element' => $lng) as $setting => $value) {
        $elementObject = _getElementObject($screen->getVar($setting));
        if (!$elementObject OR $elementObject->getVar('id_form') != $fid) {
            return array();
        }
        $values[$elementObject->getVar('ele_handle')] = (string) round($value, 7);
    }
    return $values;
}

/**
 * Display form entries as interactive markers on a Leaflet.js map.
 *
 * @param int|string $frid  Form Relationship ID
 * @param int|string $fid   Form ID
 * @param formulizeMapScreen|null $screen  Map screen object with settings
 */
function displayMap($frid = 0, $fid = 0, $screen = null) {

    // --- 1. Resolve fid and frid from screen if not passed directly ---
    if (!$fid AND $screen) {
        $fid = $screen->getVar('fid');
    }
    if (!$frid AND $screen) {
        $frid = $screen->getVar('frid') ? $screen->getVar('frid') : -1;
    }

    // --- 2. Get screen settings ---
    // a map shows entries as points, placed by a latitude and a longitude element, or as areas, by a Map Shape element
    $plotShapes          = ($screen AND $screen->getVar('plot_by', 'n') == 'shapes');
    $lat_element         = $screen ? $screen->getVar('lat_element') : '';
    $lng_element         = $screen ? $screen->getVar('lng_element') : '';
    $shape_element       = $screen ? $screen->getVar('shape_element') : '';
    $label_element       = $screen ? $screen->getVar('label_element') : '';
    $description_element = $screen ? $screen->getVar('description_element') : '';
    if ($plotShapes) {
        if (!$shape_elementObject = _getElementObject($shape_element)) {
            throw new Exception("Map shape element not found when trying to display map: " . $shape_element);
        }
        $shape_element = $shape_elementObject->getVar('ele_handle');
        xoops_getmodulehandler('mapShapeElement', 'formulize');
    } else {
        if (!$lat_elementObject = _getElementObject($lat_element)) {
            throw new Exception("Latitude element not found when trying to display map: " . $lat_element);
        }
        $lat_element = $lat_elementObject->getVar('ele_handle');
        if (!$lng_elementObject = _getElementObject($lng_element)) {
            throw new Exception("Longitude element not found when trying to display map: " . $lng_element);
        }
        $lng_element = $lng_elementObject->getVar('ele_handle');
    }
    if (!$label_elementObject = _getElementObject($label_element)) {
        throw new Exception("Label element not found when trying to display map: " . $label_element);
    }
    $label_element = $label_elementObject->getVar('ele_handle');
    if ($description_element AND $description_elementObject = _getElementObject($description_element)) {
        $description_element = $description_elementObject->getVar('ele_handle');
    }
    $viewentryscreen      = $screen ? $screen->getVar('viewentryscreen') : '';
    $show_view_entry_link = $screen ? intval($screen->getVar('show_view_entry_link', 'n')) : 1;
    $columns              = ($screen AND is_array($screen->getVar('columns'))) ? $screen->getVar('columns') : array();
    $openInDrawer         = ($screen AND $screen->getVar('editdestination', 'n') == 'drawer');
    $canAdd               = formulize_mapScreenCanAdd($screen, $fid);
    $map_id               = 'formulize-map-' . intval($fid) . '-' . ($screen ? intval($screen->getVar('sid')) : '0');

    // If no viewentryscreen is explicitly configured, fall back to the form's default form screen
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($fid);
    if (!$viewentryscreen OR !is_numeric($viewentryscreen) OR intval($viewentryscreen) <= 0) {
        $viewentryscreen = $formObject ? $formObject->getVar('defaultform') : 0;
    }
    $viewentryscreen = intval($viewentryscreen);
    // A new entry is added through the view entry screen when it's a screen of this form, since what was clicked on the
    // map fills in this form's elements, and otherwise through the form's default form screen
    $addentryscreen = $viewentryscreen;
    $screen_handler_base = xoops_getmodulehandler('screen', 'formulize');
    if ($addentryscreen AND (!$addEntryScreenObject = $screen_handler_base->get($addentryscreen) OR $addEntryScreenObject->getVar('fid') != $fid)) {
        $addentryscreen = $formObject ? intval($formObject->getVar('defaultform')) : 0;
    }

    // --- 3. Read saved map state from POST (filter reload / return from entry) or GET (back-navigation) ---
    $saved_map_lat  = null;
    $saved_map_lng  = null;
    $saved_map_zoom = null;
    if (isset($_POST['map_lat']) AND is_numeric($_POST['map_lat'])) {
        $saved_map_lat  = floatval($_POST['map_lat']);
        $saved_map_lng  = floatval($_POST['map_lng']);
        $saved_map_zoom = intval($_POST['map_zoom']);
    } elseif (isset($_GET['map_lat']) AND is_numeric($_GET['map_lat'])) {
        $saved_map_lat  = floatval($_GET['map_lat']);
        $saved_map_lng  = floatval($_GET['map_lng']);
        $saved_map_zoom = intval($_GET['map_zoom']);
    }

    // --- 4. Parse user-submitted search values from POST ---
    $searches = array();
    foreach ($columns as $col) {
        $handle = isset($col[0]) ? $col[0] : '';
        if (!$handle OR !is_string($handle)) {
            continue;
        }
        if (empty($_POST)) {
            if ($searchTerm = isset($col[1]) ? $col[1] : '') {
                $searches[$handle] = $searchTerm;
            }
        } else {
            $postKey = 'search_' . $handle;
            if (isset($_POST[$postKey]) AND $_POST[$postKey] !== '') {
                $searches[$handle] = $_POST[$postKey];
            }
        }
    }

    // --- 5. Build settings array to carry map state through the view-entry round trip ---
    // writeHiddenSettings() will embed these as hidden fields in the view entry form so they
    // survive back to displayMap when the user returns.
    $settings = array();
    if ($saved_map_lat !== null) {
        $settings['map_lat']  = $saved_map_lat;
        $settings['map_lng']  = $saved_map_lng;
        $settings['map_zoom'] = $saved_map_zoom;
    }
    foreach ($searches as $handle => $value) {
        $settings['search_' . $handle] = $value;
    }

    // --- 6. Show an entry full screen: one picked from a popup, or a new one added where the map was clicked ---
    // A new entry posts 'addnew', and its form posts back 'new' while it stays open (displayFormPages() turns one into
    // the other), so after a Save it shows the entry just saved, as a list does. The point clicked comes with the first
    // request, and the form carries it from there (see formulize_startingValuesForNewEntry()).
    $ventry = isset($_POST['ventry']) ? $_POST['ventry'] : '';
    $addingEntry = (in_array($ventry, array('addnew', 'new'), true) AND $canAdd);
    if ($addingEntry OR (is_numeric($ventry) AND intval($ventry) > 0)) {
        $entryToShow = '';
        $entryScreenId = $addentryscreen;
        if ($addingEntry) {
            $settings['ventry'] = 'addnew';
        } else {
            $entryToShow = intval($ventry);
            $entryScreenId = $viewentryscreen;
        }
        if ($entryScreenId AND $viewEntryScreenObject = $screen_handler_base->get($entryScreenId)) {
            $viewEntryScreen_handler = xoops_getmodulehandler($viewEntryScreenObject->getVar('type') . 'Screen', 'formulize');
            $displayScreen = $viewEntryScreen_handler->get($viewEntryScreenObject->getVar('sid'));
            $viewEntryScreen_handler->render($displayScreen, $entryToShow, $settings);
            global $renderedFormulizeScreen;
            $renderedFormulizeScreen = $displayScreen;
            return;
        }
        // Fallback: no screen configured, display form directly
        include_once XOOPS_ROOT_PATH . '/modules/formulize/include/formdisplay.php';
        displayForm($fid, $entryToShow, '', '', '', $settings);
        return;
    }

    // --- 7. Build filter from searches, then merge with fundamental_filters ---
    $filter = formulize_parseSearchesIntoFilter($searches);
    if ($screen) {
        $fundamental_filters = $screen->getVar('fundamental_filters');
        if (is_array($fundamental_filters) AND count($fundamental_filters) > 0) {
            $filter = array('fundamental_filters' => $fundamental_filters, 'active_filters' => $filter);
        }
    }

    // --- 8. Fetch entries using gatherDataset (frid:0 = main form only, no relationships) ---
    $data = gatherDataset($fid, filter: $filter, frid: 0);

    // --- 9. Build entry data for map (server-side, as JSON) ---
    $map_entries = array();
    foreach ($data as $entry) {
        if (!is_array($entry)) {
            continue;
        }

        // Skip entries without a shape, on a map of areas, or without valid, non-zero coordinates, on a map of points
        if ($plotShapes) {
            $shapeValue = getValue($entry, $shape_element, raw: true);
            if (!$corners = formulizeMapShapeElementHandler::polygonCorners(is_string($shapeValue) ? $shapeValue : '')) {
                continue;
            }
            $position = array('corners' => $corners);
        } else {
            $lat = getValue($entry, $lat_element, raw: true);
            $lng = getValue($entry, $lng_element, raw: true);
            if ($lat === '' OR $lat === null OR $lng === '' OR $lng === null OR !is_numeric($lat) OR !is_numeric($lng) OR (floatval($lat) == 0 AND floatval($lng) == 0)) {
                continue;
            }
            $position = array('lat' => floatval($lat), 'lng' => floatval($lng));
        }

        $entry_ids = getEntryIds($entry, $fid);
        $entry_id  = isset($entry_ids[0]) ? $entry_ids[0] : 0;
        $label     = strip_tags((string) getValue($entry, $label_element));

        // Build popup HTML: label heading, optional description paragraph, optional View Entry link
        $popup_html = '<h3>' . htmlspecialchars($label, ENT_QUOTES) . '</h3>';
        // The description is user-authored entry content that Leaflet injects into the marker popup as
        // innerHTML (bindPopup in mapscreen.js), so it must be made safe.
        if ($description_element) {
            $descValue = getValue($entry, $description_element);
            $descValue = formulize_purifyHtmlValueDeep($descValue, $description_element, $entry_id);
            if ($desc = makePara($descValue)) {
                $popup_html .= $desc;
            }
        }
        if ($show_view_entry_link AND $viewentryscreen) {
            $popup_html .= '<p><a class="formulize-map-view-entry" href="#" onclick="formulizeMapViewEntry(' . intval($entry_id) . ', ' . htmlspecialchars(json_encode($map_id)) . '); return false;">' . htmlspecialchars(_formulize_MAP_VIEW_ENTRY) . '</a></p>';
        }

        $map_entries[] = array(
            'entry_id'   => intval($entry_id),
            'label'      => $label,
            'popup_html' => $popup_html,
        ) + $position;
    }

    // --- 10. Build $filters array: heading (htmlspecialchars'd) => input markup ---
    $filters = array();
    if (!empty($columns)) {
        $handles = array();
        foreach ($columns as $col) {
            $handle = isset($col[0]) ? $col[0] : '';
            if ($handle AND is_string($handle)) {
                $handles[] = $handle;
            }
        }
        $raw_headings = getHeaders($handles); // handle => raw heading text

        foreach ($columns as $col) {
            $handle      = isset($col[0]) ? $col[0] : '';
            $search_type = isset($col[2]) ? $col[2] : 'Box';
            if (!$handle OR !is_string($handle)) {
                continue;
            }
            $heading     = htmlspecialchars(isset($raw_headings[$handle]) ? $raw_headings[$handle] : $handle, ENT_QUOTES);
            $current_val = isset($searches[$handle]) ? $searches[$handle] : '';
            // the same search UI a list column with this search type shows, so a map's filters work the way a list's
            // do; a Search box submits the map's filter form, which holds it
            $built = $search_type == 'Box' ? array() : formulize_buildQuickSearchOfType($search_type, $handle, htmlspecialchars($current_val), $fid, 'this.form.submit();');
            $input = $built ? reset($built) : '<input type="text" name="search_' . htmlspecialchars($handle, ENT_QUOTES) . '" value="' . htmlspecialchars($current_val, ENT_QUOTES) . '">';
            $filters[$heading] = $input;
        }
    }

    // --- 11. The map's markup, its tiles, its title and its buttons ---
    $current_url = htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES);
    $form_id = $map_id . '-form';
    // the hint is shown over the map while someone is choosing where a new entry goes, by mapscreen.js
    $renderedMap = '<div class="fz-callout fz-callout--info formulize-map-hint" id="' . htmlspecialchars($map_id) . '-hint" role="status" style="display:none;"></div>' . "\n";
    $renderedMap .= '<div id="' . htmlspecialchars($map_id, ENT_QUOTES) . '" style="height:600px;width:100%;"></div>' . "\n";

    $tiles = formulize_mapTileLayer(
        $screen ? (string) $screen->getVar('tileset', 'n') : 'osm',
        $screen ? (string) $screen->getVar('tileset_url', 'n') : '',
        $screen ? (string) $screen->getVar('tileset_key', 'n') : '',
        $screen ? (string) $screen->getVar('tileset_attribution', 'n') : ''
    );

    $title = $screen ? $screen->getVar('title') : '';
    // stored HTML encoded (see formulizeHandler::upsertMapScreen), so decoded and then escaped once for the page
    $filter_button_text = $screen ? htmlspecialchars(undoAllHTMLChars((string) $screen->getVar('filter_button_text', 'n'))) : '';
    $addButton = '';
    if ($canAdd) {
        $addButtonText = trans(undoAllHTMLChars((string) $screen->getVar('add_button_text', 'n')));
        $addButton = '<button type="button" class="fz-btn fz-btn--primary formulize-map-add" data-map-id="' . htmlspecialchars($map_id) . '">' . htmlspecialchars($addButtonText) . '</button>';
    }

    // --- 12. Render: Leaflet, then the form around the top template, then the map template ---
    // The form is always output (even with no filters) so that hidden map state fields
    // (lat/lng/zoom) are always available for restoring position after navigating to an entry.
    // drawing a new area needs Leaflet-Geoman as well
    formulize_printLeafletAssets($plotShapes AND $canAdd);
    $lat_val  = $saved_map_lat  !== null ? $saved_map_lat  : '';
    $lng_val  = $saved_map_lng  !== null ? $saved_map_lng  : '';
    $zoom_val = $saved_map_zoom !== null ? $saved_map_zoom : '';
    $form_id_attr = htmlspecialchars($form_id);
    echo <<<HTML
<form method="post" action="$current_url" class="formulize-map-filter-form" id="$form_id_attr">
<input type="hidden" name="map_lat"  class="formulize-map-lat"  value="$lat_val">
<input type="hidden" name="map_lng"  class="formulize-map-lng"  value="$lng_val">
<input type="hidden" name="map_zoom" class="formulize-map-zoom" value="$zoom_val">
<input type="hidden" name="ventry"   class="formulize-map-ventry" value="">
<input type="hidden" name="formulize_startingValues[source]" class="formulize-map-start-source" value="">
<input type="hidden" name="formulize_startingValues[id]" class="formulize-map-start-id" value="">
<input type="hidden" name="formulize_startingValues[lat]" class="formulize-map-start-lat" value="">
<input type="hidden" name="formulize_startingValues[lng]" class="formulize-map-start-lng" value="">
<input type="hidden" name="formulize_startingValues[shape]" class="formulize-map-start-shape" value="">
HTML;
    formulize_screenMapTemplate($screen, 'top', array(
        'title'              => $title,
        'filters'            => $filters,
        'filter_button_text' => $filter_button_text,
        // the screen's introductory text, from its Appearance tab, which the default top template prints
        'introductoryText'   => $screen ? $screen->introductoryText() : '',
        // the Add button, when the screen has one and the user can add entries; empty otherwise
        'addButton'          => $addButton,
    ));
    echo "</form>\n";
    // the Search box and the date ranges in the filters open as popovers, as they do in a list
    formulize_printFilterPopoverScript($screen, $fid);
    formulize_screenMapTemplate($screen, 'map', array('renderedMap' => $renderedMap));
    formulize_screenMapTemplate($screen, 'bottom', array(
        'title'              => $title,
        'filters'            => $filters,
        'filter_button_text' => $filter_button_text,
        'addButton'          => $addButton,
    ));

    $mapConfig = array(
        'mapId'           => $map_id,
        'formId'          => $form_id,
        'entries'         => array_values($map_entries),
        'tiles'           => $tiles,
        'saved'           => $saved_map_lat !== null ? array('lat' => $saved_map_lat, 'lng' => $saved_map_lng, 'zoom' => $saved_map_zoom) : null,
        'fid'             => intval($fid),
        'frid'            => intval($frid),
        'mapScreen'       => $screen ? intval($screen->getVar('sid')) : 0,
        'viewEntryScreen' => $viewentryscreen,
        'addEntryScreen'  => $addentryscreen,
        'openInDrawer'    => $openInDrawer,
        'plotBy'          => $plotShapes ? 'shapes' : 'points',
        // the most corners an area can have, which drawing one stops at, since a bigger one couldn't be saved
        'maxCorners'      => $plotShapes ? formulizeMapShapeElementHandler::MAX_CORNERS : 0,
        'canAdd'          => $canAdd,
        'text'            => formulize_scriptText('_formulize_MAP_JS_'),
    );
    $mapConfigJson = json_encode($mapConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    // formulize_printLeafletAssets() has given the script that gives the map its words
    $mapScript = XOOPS_URL . '/modules/formulize/include/js/mapscreen.js?v=' . formulize_get_file_version('/modules/formulize/include/js/mapscreen.js');
    echo "<script src=\"$mapScript\"></script>\n";
    echo "<script>formulizeMapScreen.init($mapConfigJson);</script>\n";
}
