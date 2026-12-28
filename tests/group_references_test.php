<?php
/**
 * Integrity test for the groups that settings name, through formulizeGroupReferences: that the ids are read and written
 * the way each setting stores them, that values which aren't lists of groups are left alone, and what's stored when
 * there are no groups left. That last one matters most, since an empty scope means there's no limit, and a custom
 * button with no groups setting is shown to everyone.
 *
 * It covers the two things that change groups: copying them, and syncing two sites with only the groups they have in common,
 * which takes the other groups out of what's brought in. And it checks that every table and column declared, in both
 * $modversion['formulize_group_references'] and $modversion['formulize_group_rows'], is in the database.
 *
 * It boots the application, because the declarations are read from the installed module and the element types' handlers,
 * but it reads no settings and writes nothing. Copying permissions in the admin UI is covered by the Playwright specs
 * 103, 104 and 105 in 03-validate-sequential. A whole sync from one site to another isn't covered by any test.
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

// Syncing two sites, when 5 and 12 are the groups they have in common. This is the step that each record brought in goes
// through. It's a private method, on a class that connects to the database for a sync when it's made, so it's called by itself.
chdir(XOOPS_ROOT_PATH . '/modules/formulize/include'); // what the sync code includes is relative to here
include_once XOOPS_ROOT_PATH . '/modules/formulize/include/synchronization.php';
include_once XOOPS_ROOT_PATH . '/modules/formulize/include/synccompare.php';
$syncClass = new ReflectionClass('SyncCompareCatalog');
$sync = $syncClass->newInstanceWithoutConstructor();
$property = $syncClass->getProperty('groupsToSync');
$property->setAccessible(true);
$method = $syncClass->getMethod('dataFailsGroupsInCommon');
$method->setAccessible(true);
$bringIn = function($table, $record) use ($sync, $property, $method) {
    $property->setValue($sync, array(5 => 'In common', 12 => 'Also in common'));
    return $method->invoke($sync, $record, $table);
};

foreach (array('1' => '1', '0' => '0', ',5,' => ',5,', ',5,8,12,' => ',5,12,', ',8,' => '0') as $stored => $want) {
    $record = $bringIn('formulize', array('ele_type' => 'text', 'ele_value' => serialize(array(3 => '8')), 'ele_display' => (string) $stored, 'ele_disabled' => (string) $stored));
    check("syncing ele_display and ele_disabled holding $stored", $record, array('ele_type' => 'text', 'ele_value' => serialize(array(3 => '8')), 'ele_display' => (string) $want, 'ele_disabled' => (string) $want));
}
foreach ($scopeKeys as $type => $key) {
    foreach (array('all' => 'all', 'none' => 'none', '' => '', '5' => '5', '8,12' => '12', '8' => 'none') as $stored => $want) {
        $record = $bringIn('formulize', array('ele_type' => $type, 'ele_value' => serialize(array($key => (string) $stored)), 'ele_display' => '1', 'ele_disabled' => '0'));
        check("syncing a $type scope holding $stored", unserialize($record['ele_value']), array($key => (string) $want));
    }
}
foreach (array('' => '', '5' => '5', '5,8' => '5', '8,9' => '', '8' => '') as $stored => $want) {
    $record = $bringIn('formulize_saved_views', array('sv_pubgroups' => (string) $stored));
    check("syncing a view published to '$stored'", $record['sv_pubgroups'], (string) $want);
}
// each button's groups are dealt with by themselves, whatever the first button has, and whether there is a first button
$buttonLists = array(
    'a button for everyone after one with groups' => array(array(array('5', '8'), null), array(array(5), null)),
    'a button with groups after one for everyone' => array(array(null, array('5', '8')), array(null, array(5))),
    'a button left when the first was deleted' => array(array(1 => array('5', '8')), array(1 => array(5))),
    'a button with none of its groups in common' => array(array(array('8', '9')), array(array())),
    'a button for nobody' => array(array(array()), array(array())),
);
foreach ($buttonLists as $label => list($stored, $want)) {
    $asButtons = function($groupLists) {
        return array_map(function($groups) { return array('handle' => 'a_button', 'buttontext' => 'A button', 'applyto' => 'inline', 'groups' => $groups); }, $groupLists);
    };
    $record = $bringIn('formulize_screen_listofentries', array('customactions' => serialize($asButtons($stored))));
    check("syncing $label", unserialize($record['customactions']), $asButtons($want));
}
// a record about a group that isn't in common isn't brought in at all
check('syncing a permission of a group in common', $bringIn('formulize_group_filters', array('groupid' => 5)), array('groupid' => 5));
check('syncing a permission of another group', $bringIn('formulize_group_filters', array('groupid' => 8)), true);
// the same for every table with a row for each group, by the columns declared for it
check('syncing a right of a group in common', $bringIn('group_permission', array('gperm_groupid' => 5, 'gperm_name' => 'view_form')), array('gperm_groupid' => 5, 'gperm_name' => 'view_form'));
check('syncing a right of another group', $bringIn('group_permission', array('gperm_groupid' => 8, 'gperm_name' => 'view_form')), true);
check('syncing a menu link of another group', $bringIn('formulize_menu_permissions', array('group_id' => 8)), true);
// a scope is left out if either group isn't in common: the group it's for, or a group whose entries it sees
check('syncing a scope between groups in common', $bringIn('formulize_groupscope_settings', array('groupid' => 5, 'view_groupid' => 12)), array('groupid' => 5, 'view_groupid' => 12));
check('syncing a scope for another group', $bringIn('formulize_groupscope_settings', array('groupid' => 8, 'view_groupid' => 12)), true);
check('syncing a scope that sees another group', $bringIn('formulize_groupscope_settings', array('groupid' => 5, 'view_groupid' => 8)), true);

// Every table and column that's declared is in the database, so that nothing that changes or deletes groups misses a
// setting because of a typing mistake. This reads the database's structure, but no settings.
global $xoopsDB;
$columnsOf = function($table) use ($xoopsDB) {
    $columns = array();
    if ($result = $xoopsDB->queryF("SHOW COLUMNS FROM ".$xoopsDB->prefix($table))) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $columns[] = $row['Field'];
        }
    }
    return $columns;
};
foreach (formulizeGroupReferences::declaration() as $table => $spec) {
    $columns = $columnsOf($table);
    check("the key of $table is a column of it", in_array($spec['key'], $columns), true);
    foreach (array_keys($spec['columns']) as $column) {
        check("$column is a column of $table", in_array($column, $columns), true);
    }
}
$rowTables = formulizeGroupReferences::rowsDeclaration();
check('tables with a row for each group are declared', count($rowTables) > 0, true);
foreach ($rowTables as $table => $spec) {
    $columns = $columnsOf($table);
    foreach ($spec['columns'] as $column) {
        check("$column is a column of $table", in_array($column, $columns), true);
    }
    check("how $table is copied", in_array($spec['copy'], array('rows', 'permissions', 'scope', 'never')), true);
}

printf("%d passed, %d failed\n", $pass, $fail);
exit($fail ? 1 : 0);
