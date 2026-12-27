<?php
/**
 * Tests that the files and tables requests make for themselves, in places every request shares, get names of their own,
 * and that what reads those names still works.
 *
 * WHAT THIS COVERS
 * formulize_uniqueId(), and three things named with it: the tables createProceduresTable() makes, the file
 * formulize_includeEval() runs, and the files in a queue, which are processed in the order of their names.
 *
 * WHAT THIS DOES NOT COVER
 * The other two things named with it need a browser and a built system: the options files of autocompletes, in
 * tests/e2e/formulize-core/02-validate/062, 064 and 065, and the temporary table of dataExtraction(), in 02-validate/061.
 *
 * It boots the application, because the handlers need it. The tables, and the queue files, are its own, and it removes them.
 *
 * Usage:
 *   docker exec formulize-web-1 php /var/www/html/tests/unique_names_test.php
 *
 * @package Formulize
 * @subpackage tests
 */

// Command-line / CI only. A web request just 404s - this ships in the repo and must never be a live endpoint.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// The bootstrap reads these. Running from the command line there is no request to read them from.
$_SERVER['REQUEST_METHOD'] = 'GET';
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
include_once XOOPS_ROOT_PATH . '/modules/formulize/class/advancedCalculation.php';

$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;

function check($label, $got, $want) {
    if ($got === $want) {
        $GLOBALS['__pass']++;
        return;
    }
    $GLOBALS['__fail']++;
    printf("  FAIL %s\n       got:  %s\n       want: %s\n", $label, var_export($got, true), var_export($want, true));
}

function countRows($table) {
    global $xoopsDB;
    $result = $xoopsDB->query("SELECT COUNT(*) FROM `$table`");
    return $result ? intval($xoopsDB->fetchRow($result)[0]) : 'no such table';
}

// ---- the id ----
$ids = array();
for ($i = 0; $i < 10000; $i++) {
    $ids[] = formulize_uniqueId();
}
check('ids made one after another are all different', count(array_unique($ids)), 10000);
check('every id is 14 characters that a variable name can have', count(preg_grep('/^[0-9a-f]{14}$/', $ids)), 10000);

// ---- tables for procedures ----
$data = array(
    array('person' => 5, 'colour' => 'red'),
    array('person' => 6, 'colour' => array('green', 'blue')),
);
$tables = array();
for ($i = 0; $i < 10; $i++) {
    $tables[] = createProceduresTable($data);
}
check('tables made one after another have different names', count(array_unique($tables)), 10);
check('each table has its own rows', array_map('countRows', $tables), array_fill(0, 10, 3));

// 49 characters, an underscore and the id are 64, the most a table name can have
$keptTables = array(createProceduresTable($data, 'unique_names_test'), createProceduresTable($data, 'unique_names_test'), createProceduresTable($data, str_pad('unique_names_test_', 49, 'x')));
check('tables given the same name are different tables', count(array_unique($keptTables)), 3);
check('a table keeps the name it was given, at the start', strpos($keptTables[0], 'unique_names_test_'), 0);
check('a long name still makes a table', strlen($keptTables[2]) . ' ' . countRows($keptTables[2]), '64 3');

xoops_getmodulehandler('advancedCalculation', 'formulize')->destroyTables();
$found = $xoopsDB->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('" . implode("', '", $tables) . "')");
check('the temporary tables are dropped at the end of the procedure', intval($xoopsDB->fetchRow($found)[0]), 0);
check('the tables that were given a name are kept', countRows($keptTables[0]), 3);
foreach ($keptTables as $table) {
    $xoopsDB->queryF("DROP TABLE `$table`");
}

// ---- formulize_includeEval() ----
$includeEvalResult = '';
formulize_includeEval('$includeEvalResult .= "first ";');
formulize_includeEval('$includeEvalResult .= "second";', true, array('includeEvalResult'));
check('formulize_includeEval() runs all the code it was given', $includeEvalResult, 'first second');

// ---- the queue ----
$queueHandler = xoops_getmodulehandler('queue', 'formulize');
$queueOrder = array();
$queue = $queueHandler->create('unique_names_test');
$queueHandler->append('another_unique_names_queue', '$GLOBALS["queueOrder"][] = "the other queue";', 'item');
for ($i = 0; $i < 15; $i++) {
    // backwards, so that the order isn't the alphabetical order of the items
    $queueHandler->append($queue, '$GLOBALS["queueOrder"][] = ' . $i . ';', 'item ' . (99 - $i));
}
check('an item already in the queue is not added again', $queueHandler->append($queue, '$a = 1;', 'item 99'), null);
check('unless duplicates are allowed', $queueHandler->append($queue, '$GLOBALS["queueOrder"][] = 15;', 'item 99', true) > 0, true);

$storedQueue = $queueHandler->get('unique_names_test');
$items = $storedQueue->getVar('items');
check('the queue has its own items, and not those of another queue', count($items), 16);
check('the queue object they were appended to has the same items, in the same order', $queue->getVar('items'), $items);

// queue.php stops the script when the queue is being processed already, which must not look like a pass
$processed = false;
register_shutdown_function(function() {
    if (!$GLOBALS['processed']) {
        echo "  FAIL the queue was not processed. Is something else processing it?\n";
        exit(1);
    }
});
ob_start();
$processedFiles = $queueHandler->process($storedQueue, true);
ob_end_clean();
$processed = true;
check('every item was processed', $processedFiles, $items);
check('in the order they were appended', $queueOrder, range(0, 15));
check('and none are left', $queueHandler->get('unique_names_test')->getVar('items'), array());

// delete() leaves files that are less than two seconds old
$otherItems = $queueHandler->get('another_unique_names_queue')->getVar('items');
check('the other queue still has its item', count($otherItems), 1);
sleep(3);
clearstatcache();
$queueHandler->delete('another_unique_names_queue');
check('deleting a queue removes its items', $queueHandler->get('another_unique_names_queue')->getVar('items'), array());

printf("RESULT: %d passed, %d failed\n", $GLOBALS['__pass'], $GLOBALS['__fail']);
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
