<?php
if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

// Map screens get two settings: where entries open, in the drawer or full screen, like a list screen's setting of the
// same name, and the text of the Add button that adds an entry where someone clicks the map, which is blank for no
// button. Existing map screens get 'screen' and no button, so they work as they always have. A new site gets the
// columns from sql/mysql.sql. Running this again changes nothing, because each column is only added if it's missing.
function formulize_patch_024_map_screen_drawer_and_add_button($prev_dbversion, $required_dbversion) {
    global $xoopsDB;

    if ($prev_dbversion >= 41) {
        return true; // already applied
    }

    $table = $xoopsDB->prefix('formulize_screen_map');
    $columns = array(
        'editdestination' => "ALTER TABLE $table ADD `editdestination` varchar(10) NOT NULL DEFAULT 'screen'",
        'add_button_text' => "ALTER TABLE $table ADD `add_button_text` varchar(255) NOT NULL DEFAULT ''",
    );
    foreach ($columns as $column => $sql) {
        $existing = $xoopsDB->queryF("SHOW COLUMNS FROM $table LIKE '$column'");
        if ($existing AND $xoopsDB->getRowsNum($existing) > 0) {
            echo "<p>Map screens already have the $column setting. result: OK</p>";
            continue;
        }
        if (!$xoopsDB->queryF($sql)) {
            echo "<p>024_map_screen_drawer_and_add_button: could not add the $column column: " . htmlspecialchars($xoopsDB->error()) . '</p>';
            return false;
        }
        echo "<p>Added the $column setting to map screens.</p>";
    }
    return true;
}
