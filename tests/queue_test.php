<?php
/**
 * Tests that a queue only gets, processes and deletes its own items, when the handles of queues start the same, or an item's
 * description looks like a handle, and that a queue can be processed in the background from any folder.
 *
 * WHAT THIS COVERS
 * formulizeQueueHandler, with items it writes now, and with items that were already waiting when a site was updated, which
 * have older kinds of file names: {time}_{handle}_{item}.php, and {time}-{unique id}_{handle}_{item}.php
 *
 * WHAT THIS DOES NOT COVER
 * Processing all the queues at once, because that would run whatever is waiting in the system's own queues. It finds its files
 * with getFileNames(), which is tested here.
 *
 * It boots the application, because the handler needs it. The queue files are its own, and it removes them.
 *
 * Usage:
 *   docker exec formulize-web-1 php /var/www/html/tests/queue_test.php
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

$queueHandler = xoops_getmodulehandler('queue', 'formulize');
$queueDir = $queueHandler->queueDir;
$tempDir = XOOPS_ROOT_PATH . '/modules/formulize/temp/';
$ran = array(); // what the items did, in order

// Every handle this uses has this in it. Nothing in a real system should.
const QUEUE = 'zz_queue_test';

// Remove this test's files, even if it stops partway. By name, not with the handler, since the handler is what's being tested.
function removeTestFiles() {
    foreach (array_merge(glob($GLOBALS['queueDir'] . '*' . QUEUE . '*.php'), glob($GLOBALS['tempDir'] . '*' . QUEUE . '*')) as $file) {
        unlink($file);
    }
}
removeTestFiles();

// queue.php stops the script when the queue is being processed already, which must not look like a pass
$finished = false;
register_shutdown_function(function() {
    removeTestFiles();
    if (!$GLOBALS['finished']) {
        echo "  FAIL the test stopped partway. Is something else processing the queue?\n";
        exit(1);
    }
});

// Code that records that it ran
function itemCode($name) {
    return '$GLOBALS["ran"][] = "' . $name . '";';
}

// Write a file the way append() did when names were of an older kind. $start is what the name had before the handle.
function writeOlderFile($start, $handle, $item) {
    $fileName = $start . '_' . $handle . '_' . $item . '.php';
    file_put_contents($GLOBALS['queueDir'] . $fileName, "<?php
try {
	writeToFormulizeLog(array(
		'formulize_event'=>'processing-queue-item',
		'queue_id'=>'$handle',
		'queue_item_or_items'=>'$fileName'
	));
	" . itemCode("$handle: $item") . "
} catch (Exception \$e) {
	error_log('Formulize Queue Error: queue item: $fileName, message: '.\$e->getMessage().', line: '.\$e->getLine());
}");
    return $fileName;
}

function itemsOf($handle) {
    return $GLOBALS['queueHandler']->get($handle)->getVar('items');
}

// ---- items with the names that append() gives them now ----
$handles = array(QUEUE, QUEUE . '_two', 'two_' . QUEUE, QUEUE . '_two_three');
$expected = array();
foreach (array('item', 'two_item', 'two-item', '-two- item', '_' . QUEUE . '_', '-' . QUEUE . '-two-', '') as $item) {
    foreach ($handles as $handle) {
        $queue = $queueHandler->create($handle);
        // "two_item" in the first queue and "item" in the second used to be taken for duplicates of each other
        check("'$item' is added to $handle", $queueHandler->append($queue, itemCode("$handle: $item"), $item) > 0, true);
        $expected[$handle][] = $queue->getVar('items')[0];
        check("'$item' is a duplicate in $handle the second time", $queueHandler->append($handle, itemCode('duplicate'), $item), null);
    }
}
foreach ($handles as $handle) {
    check("$handle has its own items, in order", itemsOf($handle), $expected[$handle]);
}
check('a handle that is only the end of another has no items', itemsOf('two'), array());
check('no item is in two queues, or in none', count(array_intersect($queueHandler->getFileNames(), array_merge(...array_values($expected)))), 28);

// ---- deleting, straight after appending ----
$queueHandler->delete(QUEUE . '_two');
check('deleting a queue removes all its items, however new', itemsOf(QUEUE . '_two'), array());
$queueHandler->delete($queueHandler->get('two_' . QUEUE));
check('and so does deleting it with a queue object', itemsOf('two_' . QUEUE), array());
check('the queue that starts the same keeps its items', itemsOf(QUEUE), $expected[QUEUE]);
check('and so does the one the deleted handle is the start of', itemsOf(QUEUE . '_two_three'), $expected[QUEUE . '_two_three']);
$queueHandler->delete(QUEUE);
$queueHandler->delete(QUEUE . '_two_three');

// ---- items that were waiting when the site was updated ----
// The times are in the order the items were appended. As text they'd be in another order, since microtime() drops zeros from the end.
$older = array(
    writeOlderFile('1700000000', QUEUE, 'a'),
    writeOlderFile('1700000000.12', QUEUE, 'two_b'),
    writeOlderFile('1700000000.1234', QUEUE, 'c'),
    writeOlderFile('1700000001.5', QUEUE, 'd'),
    writeOlderFile('1700000001.500100-0123456789abcd', QUEUE, 'two_e-f'),
);
$olderOther = array(
    writeOlderFile('1700000000.05', QUEUE . '_two', 'b'),
    writeOlderFile('1700000001.500050-fedcba98765432', QUEUE . '_two', 'e-f'),
);
check('an item that was waiting is a duplicate', $queueHandler->append(QUEUE, itemCode('duplicate'), 'two_b'), null);
check('but not of an item in another queue that makes the same name', $queueHandler->append(QUEUE . '_two', itemCode(QUEUE . '_two: e'), 'e') > 0, true);
$queue = $queueHandler->get(QUEUE);
check('the items that were waiting are in their queue, by time', $queue->getVar('items'), $older);
$queueHandler->append($queue, itemCode(QUEUE . ': new'), 'new');
$older[] = $queue->getVar('items')[5];
check('and a new item comes after them', itemsOf(QUEUE), $older);
check('the other queue has its own that were waiting', array_slice(itemsOf(QUEUE . '_two'), 0, 2), $olderOther);
$both = array($older[0], $olderOther[0], $older[1], $older[2], $older[3], $olderOther[1], $older[4]);
check('among all the queues, they are by time too', array_values(array_intersect($queueHandler->getFileNames(), $both)), $both);

// ---- processing ----
$other = itemsOf(QUEUE . '_two');
ob_start();
$processedFiles = $queueHandler->process(QUEUE, true);
ob_end_clean();
check('processing a queue processes its own items', $processedFiles, $older);
check('in the order they were appended', $ran, array_map(function($item) { return QUEUE . ': ' . $item; }, array('a', 'two_b', 'c', 'd', 'two_e-f', 'new')));
check('and none are left', itemsOf(QUEUE), array());
check('the queue that starts the same still has its items', itemsOf(QUEUE . '_two'), $other);

$queueHandler->delete(QUEUE . '_two');
check('deleting a queue removes the items that were waiting too', itemsOf(QUEUE . '_two'), array());
// ---- processing in the background ----
// process() starts another PHP, in the folder this one is in, which for a web page is the folder of the script that was requested
foreach (array('', '/modules/formulize', '/modules/formulize/public_api', '/modules/formulize/admin/save') as $i => $folder) {
    $handle = QUEUE . '_background_' . $i;
    $result = $tempDir . $handle . '.txt';
    $queueHandler->append($handle, "file_put_contents('$result', 'ran');", 'item');
    chdir(XOOPS_ROOT_PATH . $folder);
    check("processing from the folder '$folder/' is handed off to the command line", $queueHandler->process($handle), true);
    // it's done when the item is gone, and then the file that says the queue is being processed
    for ($wait = 0; $wait < 100 AND (itemsOf($handle) OR file_exists($tempDir . $handle . '.queueprocessing')); $wait++) {
        usleep(200000);
        clearstatcache();
    }
    check("and the item runs", is_file($result) ? file_get_contents($result) : 'it did not run', 'ran');
    check("and is removed", itemsOf($handle), array());
}
removeTestFiles();

check('the test leaves no files', array_merge(glob($queueDir . '*' . QUEUE . '*'), glob($tempDir . '*' . QUEUE . '*')), array());

$finished = true;
printf("RESULT: %d passed, %d failed\n", $GLOBALS['__pass'], $GLOBALS['__fail']);
exit($GLOBALS['__fail'] === 0 ? 0 : 1);
