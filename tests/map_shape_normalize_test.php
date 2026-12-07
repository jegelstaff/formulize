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
 * It also checks areaOf(), the one place a shape's area is worked out, against shapes whose area is known exactly, and
 * formulizeMapShapeAreaElementHandler::sizeOf(), which turns it into the size a Map Shape Area element keeps.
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

// the area of a shape, in square metres, on a sphere the size of the earth
$radius = 6378137;
// a shape bounded by two lines of latitude and two of longitude covers exactly R² × the longitude it spans, in
// radians, × the difference of the sines of its two latitudes
$exactSquare = $radius * $radius * deg2rad(0.01) * (sin(deg2rad(43.65)) - sin(deg2rad(43.64)));
check('the area of a shape bounded by latitudes and longitudes is exact',
    abs(formulizeMapShapeElementHandler::areaOf($square) - $exactSquare) < 0.001, true);
check('corners in the other direction give the same area',
    abs(formulizeMapShapeElementHandler::areaOf('[[43.64,-79.38],[43.65,-79.38],[43.65,-79.37],[43.64,-79.37]]') - $exactSquare) < 0.001, true);
// a right triangle at the equator, with one degree sides, is within a fraction of a percent of the flat one
$flatTriangle = 0.5 * pow($radius * M_PI / 180, 2);
check('a triangle at the equator is the size of the flat triangle, to within 0.1%',
    abs(formulizeMapShapeElementHandler::areaOf('[[0,0],[0,1],[1,0]]') / $flatTriangle - 1) < 0.001, true);
check('no area for no shape', formulizeMapShapeElementHandler::areaOf(''), false);

// the size a Map Shape Area element keeps, in its unit, rounded to its decimal places, and written as the database
// gives back its decimal field, so an unchanged size compares equal and isn't written again
if (!xoops_getmodulehandler('mapShapeAreaElement', 'formulize') OR !class_exists('formulizeMapShapeAreaElementHandler')) {
    fwrite(STDERR, "Could not load the Map Shape Area element.\n");
    exit(2);
}
check('a size in hectares', formulizeMapShapeAreaElementHandler::sizeOf($square, 'hectares', 2), sprintf('%.4F', round($exactSquare / 10000, 2)));
check('a size in acres', formulizeMapShapeAreaElementHandler::sizeOf($square, 'acres', 2), sprintf('%.4F', round($exactSquare / 4046.8564224, 2)));
check('a size in square kilometres', formulizeMapShapeAreaElementHandler::sizeOf($square, 'square_kilometres', 4), sprintf('%.4F', round($exactSquare / 1000000, 4)));
check('a size in square metres, as a whole number', formulizeMapShapeAreaElementHandler::sizeOf($square, 'square_metres', 0), sprintf('%.4F', round($exactSquare)));
check('a size from a list of values uses the first', formulizeMapShapeAreaElementHandler::sizeOf(array($square), 'hectares', 2), sprintf('%.4F', round($exactSquare / 10000, 2)));
check('no size for no shape, rather than none', formulizeMapShapeAreaElementHandler::sizeOf('', 'hectares', 2), null);
check('no size in a unit there is no such thing as', formulizeMapShapeAreaElementHandler::sizeOf($square, 'furlongs', 2), null);

printf("%d passed, %d failed\n", $GLOBALS['__pass'], $GLOBALS['__fail']);
exit($GLOBALS['__fail'] ? 1 : 0);
