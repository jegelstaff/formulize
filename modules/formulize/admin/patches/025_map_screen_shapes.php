<?php
if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

// Map screens can show entries as areas, drawn by a Map Shape element, as well as points placed by a latitude and a
// longitude element. plot_by says which, and shape_element names the Map Shape element. Existing map screens show
// points, as they always have. A new site gets the columns from sql/mysql.sql. Running this again changes nothing,
// because each column is only added if it's missing.
function formulize_patch_025_map_screen_shapes($prev_dbversion, $required_dbversion) {
    global $xoopsDB;

    if ($prev_dbversion >= 42) {
        return true; // already applied
    }

    $table = $xoopsDB->prefix('formulize_screen_map');
    $columns = array(
        'plot_by' => "ALTER TABLE $table ADD `plot_by` varchar(10) NOT NULL DEFAULT 'points'",
        'shape_element' => "ALTER TABLE $table ADD `shape_element` varchar(255) NOT NULL DEFAULT ''",
    );
    foreach ($columns as $column => $sql) {
        $existing = $xoopsDB->queryF("SHOW COLUMNS FROM $table LIKE '$column'");
        if ($existing AND $xoopsDB->getRowsNum($existing) > 0) {
            echo "<p>Map screens already have the $column setting. result: OK</p>";
            continue;
        }
        if (!$xoopsDB->queryF($sql)) {
            echo "<p>025_map_screen_shapes: could not add the $column column: " . htmlspecialchars($xoopsDB->error()) . '</p>';
            return false;
        }
        echo "<p>Added the $column setting to map screens.</p>";
    }
    return true;
}
