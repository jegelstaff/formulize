<?php
if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

// Adds the table for the settings of Photo Gallery screens (class/photoGalleryScreen.php). A new site gets it
// from sql/mysql.sql. Safe to run again: the table is only created when it isn't there.
function formulize_patch_024_screen_photogallery($prev_dbversion, $required_dbversion) {
    global $xoopsDB;

    if ($prev_dbversion >= 41) {
        return true; // already applied
    }

    $sql = "CREATE TABLE IF NOT EXISTS " . $xoopsDB->prefix('formulize_screen_photogallery') . " (
        `sid` int(11) NOT NULL,
        `photo_element` varchar(255) DEFAULT NULL,
        `caption_element` varchar(255) DEFAULT NULL,
        `credit_element` varchar(255) DEFAULT NULL,
        `sort_element` varchar(255) DEFAULT NULL,
        `gallery_title` varchar(255) DEFAULT NULL,
        `thumbnail_size` varchar(20) NOT NULL DEFAULT 'standard',
        `picked_entries` text DEFAULT NULL,
        `fundamental_filters` text DEFAULT NULL,
        `viewer_source` varchar(20) NOT NULL DEFAULT 'cdn',
        `details_form` int(11) NOT NULL DEFAULT 0,
        `details_entry` int(11) NOT NULL DEFAULT 0,
        `date_element` varchar(255) DEFAULT NULL,
        `description_element` varchar(255) DEFAULT NULL,
        `link_element` varchar(255) DEFAULT NULL,
        `link_screen` int(11) NOT NULL DEFAULT 0,
        `link_label` varchar(255) DEFAULT NULL,
        `show_credit_line` tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (`sid`)
    ) ENGINE=InnoDB";
    if (!$xoopsDB->queryF($sql)) {
        echo '<p>024_screen_photogallery: could not create the table: ' . htmlspecialchars($xoopsDB->error()) . '</p>';
        return false;
    }

    echo '<p>Added the table for Photo Gallery screens.</p>';
    return true;
}
