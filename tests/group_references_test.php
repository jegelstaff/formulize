<?php
/**
 * Integrity test for the groups that settings name, through formulizeGroupReferences: that the ids are read and written
 * the way each setting stores them, that values which aren't lists of groups are left alone, and what's stored when
 * there are no groups left. That last one matters most, since an empty scope means there's no limit, and a custom
 * button with no groups setting is shown to everyone.
 *
 * It boots the application, because the declarations are read from the installed module and the element types' handlers,
 * but it reads no settings and writes nothing. Copying permissions in the admin UI is covered by the Playwright specs
 * 103, 104 and 105 in 03-validate-sequential. Syncing two sites isn't covered by any test.
 *
 * Usage:
 *   docker exec formulize-web-1 php /var/www/html/tests/group_references_test.php
 *
 * @package Formulize
 * @subpackage tests
 */

// Command-line / CI only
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
include_once XOOPS_ROOT_PATH . '/modules/formulize/class/elements.php';

$pass = 0;
$fail = 0;

function check($label, $got, $want) {
    global $pass, $fail;
    if ($got === $want) {
        $pass++;
        return;
    }
    $fail++;
    printf("  FAIL %s\n       got:  %s\n       want: %s\n", $label, var_export($got, true), var_export($want, true));
}

// 5 is copied to 8, and 6 is copied to 9. Each value is what's stored, and what should be stored afterwards.
$groupMap = array(5 => array(8), 6 => array(9));
$copy = function($groups) use ($groupMap) {
    return formulizeGroupReferences::matchTargetsToSources($groups, $groupMap);
};

$switchCases = array('1' => '1', '0' => '0', ',5,' => ',5,8,', ',5,8,' => ',5,8,', ',8,12,' => ',12,', ',8,' => '0', ',5,9,' => ',5,8,', ',' => ',');
$scopeCases = array('all' => 'all', 'none' => 'none', '' => '', '5' => '5,8', '8,12' => '12', '8' => 'none', '8,9' => 'none', '15,58' => '15,58');

foreach (array('ele_display', 'ele_disabled') as $column) {
    foreach ($switchCases as $stored => $want) {
        $row = formulizeGroupReferences::changeGroupsInRow('formulize', array('ele_type' => 'text', $column => (string) $stored), $copy);
        check("$column holding $stored", $row[$column], (string) $want);
    }
}

// a type that extends another inherits its declaration
$scopeKeys = array('selectLinked' => 3, 'autocompleteUsers' => 3, 'listboxLinked' => 3, 'checkboxLinked' => 'formlink_scope');
foreach ($scopeKeys as $type => $key) {
    foreach ($scopeCases as $stored => $want) {
        $row = array('ele_type' => $type, 'ele_value' => serialize(array(2 => '8,5', $key => (string) $stored)));
        $row = formulizeGroupReferences::changeGroupsInRow('formulize', $row, $copy);
        check("$type scope holding $stored", unserialize($row['ele_value']), array(2 => '8,5', $key => (string) $want));
    }
}
$text = array('ele_type' => 'text', 'ele_value' => serialize(array(3 => '8')));
check('a type that declares no groups', formulizeGroupReferences::changeGroupsInRow('formulize', $text, $copy), $text);

foreach (array('' => '', '5' => '5,8', '8,12' => '12', '8' => '') as $stored => $want) {
    $row = formulizeGroupReferences::changeGroupsInRow('formulize_saved_views', array('sv_pubgroups' => (string) $stored), $copy);
    check("a view published to '$stored'", $row['sv_pubgroups'], (string) $want);
}

$buttons = array(
    0 => array('handle' => 'everyone', 'groups' => null, 1 => array('element' => '8')),
    1 => array('handle' => 'nobody', 'groups' => array()),
    2 => array('handle' => 'source', 'groups' => array('5', '12')),
    3 => array('handle' => 'only_the_target', 'groups' => array('8')),
    4 => array('handle' => 'serialized', 'groups' => serialize(array('5'))),
    5 => array('handle' => 'new'),
);
$row = formulizeGroupReferences::changeGroupsInRow('formulize_screen_listofentries', array('customactions' => serialize($buttons)), $copy);
$want = $buttons;
$want[2]['groups'] = array(5, 12, 8);
$want[3]['groups'] = array();
$want[4]['groups'] = array(5, 8);
check('custom buttons', unserialize($row['customactions']), $want);

// the targets of one group can be the sources of another: this is a template group passing on what it gets to its entry groups
check('a target passing on what it gets', formulizeGroupReferences::matchTargetsToSources(array(1), array(1 => array(4), 4 => array(7, 10))), array(1, 4, 7, 10));
check('a target passing on what it loses', formulizeGroupReferences::matchTargetsToSources(array(2, 4, 7, 10), array(1 => array(4), 4 => array(7, 10))), array(2));

printf("%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
