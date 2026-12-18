<?php
if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

// Short addresses (class/urlAddresses.php): two settings on screens, and a table of the addresses entries have
// been given. A new site gets them from sql/mysql.sql. Safe to run again: each change is only made when missing.
function formulize_patch_025_short_addresses($prev_dbversion, $required_dbversion) {
    global $xoopsDB;

    if ($prev_dbversion >= 42) {
        return true; // already applied
    }

    $screenTable = $xoopsDB->prefix('formulize_screen');
    $columns = array(
        'rewriteruleSimple' => "tinyint(1) NOT NULL default 0",
        'rewriteruleShortElement' => "smallint(5) unsigned NOT NULL default 0"
    );
    foreach ($columns as $column => $definition) {
        $existing = $xoopsDB->queryF("SHOW COLUMNS FROM $screenTable LIKE '$column'");
        if ($existing AND $xoopsDB->getRowsNum($existing) > 0) {
            continue;
        }
        if (!$xoopsDB->queryF("ALTER TABLE $screenTable ADD `$column` $definition")) {
            echo '<p>025_short_addresses: could not add a screen setting: ' . htmlspecialchars($xoopsDB->error()) . '</p>';
            return false;
        }
    }

    $sql = "CREATE TABLE IF NOT EXISTS " . $xoopsDB->prefix('formulize_url_addresses') . " (
        `address_id` int(11) unsigned NOT NULL auto_increment,
        `element_id` smallint(5) unsigned NOT NULL,
        `short_element_id` smallint(5) unsigned NOT NULL default 0,
        `entry_id` int(11) unsigned NOT NULL,
        `address` varchar(100) NOT NULL,
        `source` varchar(255) NOT NULL default '',
        `is_current` tinyint(1) NOT NULL default 1,
        PRIMARY KEY (`address_id`),
        UNIQUE KEY i_address (`element_id`, `short_element_id`, `address`),
        INDEX i_entry (`element_id`, `short_element_id`, `entry_id`)
    ) ENGINE=InnoDB";
    if (!$xoopsDB->queryF($sql)) {
        echo '<p>025_short_addresses: could not create the table: ' . htmlspecialchars($xoopsDB->error()) . '</p>';
        return false;
    }

    echo '<p>Added short addresses.</p>';
    return true;
}
