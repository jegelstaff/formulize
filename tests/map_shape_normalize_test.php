<?php
/**
 * How a Map Shape element's value is stored: formulizeMapShapeElementHandler::normalizePolygon(), which every write
 * of a shape goes through (the form, imports, the MCP tools, and a map screen's Add button), and polygonCorners(),
 * which reads a stored shape back for Leaflet.
 *
 * A shape is stored as a GeoJSON Polygon, longitude first, rounded to seven decimal places, with the first corner
 * repeated at the end. Whatever comes in is rebuilt from its numbers, so the checks are that good input of every
 * kind comes out in exactly that form, and that anything that isn't a shape is refused rather than stored.
 *
 * It boots the application, to run the real class, and writes nothing.
 *
 * Usage: php tests/map_shape_normalize_test.php
 */

// Command-line / CI only. A web request just 404s - this ships in the repo and must never be a live endpoint.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['REQUEST_METHOD'] = 'GET'; // it writes nothing
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PORT'] = '80';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';

$root = dirname(__DIR__);
if (!is_file($root . '/mainfile.php')) {
    fwrite(STDERR, "Cannot find mainfile.php at: $root/mainfile.php - is Formulize installed?\n");
    exit(2);
}
include $root . '/mainfile.php';
include_once XOOPS_ROOT_PATH . '/modules/formulize/include/common.php';
if (!xoops_getmodulehandler('mapShapeElement', 'formulize') OR !class_exists('formulizeMapShapeElementHandler')) {
    fwrite(STDERR, "Could not load the Map Shape element - the module bootstrap did not complete.\n");
    exit(2);
}

$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;

function check($label, $got, $want) {
    if ($got === $want) {
        $GLOBALS['__pass']++;
        return true;
    }
    $GLOBALS['__fail']++;
    printf("  FAIL %s\n       got:  %s\n       want: %s\n", $label, var_export($got, true), var_export($want, true));
    return false;
}

$square = '{"type":"Polygon","coordinates":[[[-79.38,43.64],[-79.37,43.64],[-79.37,43.65],[-79.38,43.65],[-79.38,43.64]]]}';

// good input, in every form it can come in, comes out the same
check('a closed GeoJSON polygon is kept as it is',
    formulizeMapShapeElementHandler::normalizePolygon($square), $square);
check('a ring that is not closed is closed',
    formulizeMapShapeElementHandler::normalizePolygon('{"type":"Polygon","coordinates":[[[-79.38,43.64],[-79.37,43.64],[-79.37,43.65],[-79.38,43.65]]]}'), $square);
check('a GeoJSON Feature holding the polygon',
    formulizeMapShapeElementHandler::normalizePolygon('{"type":"Feature","properties":{"name":"x"},"geometry":' . $square . '}'), $square);
check('a list of [latitude, longitude] corners, latitude first',
    formulizeMapShapeElementHandler::normalizePolygon('[[43.64,-79.38],[43.64,-79.37],[43.65,-79.37],[43.65,-79.38]]'), $square);
check('an array, as well as a string',
    formulizeMapShapeElementHandler::normalizePolygon(array(array(43.64, -79.38), array(43.64, -79.37), array(43.65, -79.37), array(43.65, -79.38))), $square);
check('numbers given as strings',
    formulizeMapShapeElementHandler::normalizePolygon('[["43.64","-79.38"],["43.64","-79.37"],["43.65","-79.37"],["43.65","-79.38"]]'), $square);
check('coordinates are rounded to seven decimal places',
    formulizeMapShapeElementHandler::normalizePolygon('[[43.123456789,-79.1],[43.2,-79.2],[43.3,-79.123456789]]'),
    '{"type":"Polygon","coordinates":[[[-79.1,43.1234568],[-79.2,43.2],[-79.1234568,43.3],[-79.1,43.1234568]]]}');
check('a corner repeated straight after itself is dropped',
    formulizeMapShapeElementHandler::normalizePolygon('[[43.64,-79.38],[43.64,-79.38],[43.64,-79.37],[43.65,-79.37],[43.65,-79.38]]'), $square);
check('extra keys in the input go nowhere',
    formulizeMapShapeElementHandler::normalizePolygon('{"type":"Polygon","coordinates":[[[-79.38,43.64,12],[-79.37,43.64],[-79.37,43.65],[-79.38,43.65]]],"crs":"<script>"}'), $square);

// anything that isn't a shape is refused
$refused = array(
    'an empty string' => '',
    'text that is not JSON' => 'somewhere downtown',
    'markup' => '<script>alert(1)</script>',
    'two corners' => '[[43.64,-79.38],[43.65,-79.37]]',
    'three corners where two are the same, which is only two' => '[[43.64,-79.38],[43.64,-79.38],[43.65,-79.37]]',
    'a latitude past 90' => '[[91,-79.38],[43.64,-79.37],[43.65,-79.37]]',
    'a longitude past 180' => '[[43.64,-181],[43.64,-79.37],[43.65,-79.37]]',
    'a coordinate that is not a number' => '[["north",-79.38],[43.64,-79.37],[43.65,-79.37]]',
    'a corner with one number' => '[[43.64],[43.64,-79.37],[43.65,-79.37]]',
    'a GeoJSON point' => '{"type":"Point","coordinates":[-79.38,43.64]}',
    'a GeoJSON line' => '{"type":"LineString","coordinates":[[-79.38,43.64],[-79.37,43.64],[-79.37,43.65]]}',
    'a polygon with no rings' => '{"type":"Polygon","coordinates":[]}',
);
foreach ($refused as $label => $input) {
    check("refused: $label", formulizeMapShapeElementHandler::normalizePolygon($input), false);
}
$tooMany = array();
for ($i = 0; $i <= formulizeMapShapeElementHandler::MAX_CORNERS; $i++) {
    $angle = 2 * M_PI * $i / (formulizeMapShapeElementHandler::MAX_CORNERS + 1);
    $tooMany[] = array(43.65 + 0.01 * sin($angle), -79.38 + 0.01 * cos($angle));
}
check('refused: one corner more than a shape can have', formulizeMapShapeElementHandler::normalizePolygon($tooMany), false);
array_pop($tooMany);
check('a shape with as many corners as it can have', is_string(formulizeMapShapeElementHandler::normalizePolygon($tooMany)), true);

// reading a stored shape back, as corners for Leaflet, latitude first, without the closing corner
check('corners of a stored shape',
    formulizeMapShapeElementHandler::polygonCorners($square),
    array(array(43.64, -79.38), array(43.64, -79.37), array(43.65, -79.37), array(43.65, -79.38)));
check('no corners for no shape', formulizeMapShapeElementHandler::polygonCorners(''), array());
check('no corners for a value that is not a shape', formulizeMapShapeElementHandler::polygonCorners('not a shape'), array());

printf("%d passed, %d failed\n", $GLOBALS['__pass'], $GLOBALS['__fail']);
exit($GLOBALS['__fail'] ? 1 : 0);
