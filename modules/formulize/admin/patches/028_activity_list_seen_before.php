<?php
if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

// Adds seen_before to activity lists: a date before which every entry in the list counts as seen, by everyone. Who has opened an entry
// is only kept for forms that have activity lists, so when a form gets its first list, every entry already in it starts out unseen.
// An admin can choose to count those as seen instead. See ai-context/activity-lists.md
//
// A new site gets the column from sql/mysql.sql.
function formulize_patch_028_activity_list_seen_before($prev_dbversion, $required_dbversion) {
    global $xoopsDB;

    if ($prev_dbversion >= 46) {
        return true; // already applied
    }

    $listsTable = $xoopsDB->prefix('formulize_activity_lists');
    $existing = $xoopsDB->queryF("SHOW COLUMNS FROM $listsTable LIKE 'seen_before'");
    if ($existing AND $xoopsDB->getRowsNum($existing) > 0) {
        echo '<p>Activity lists can already count older entries as seen. result: OK</p>';
        return true;
    }

    if (!$xoopsDB->queryF("ALTER TABLE $listsTable ADD `seen_before` datetime NULL default NULL AFTER unseen_only")) {
        echo '<p>028_activity_list_seen_before: could not add the column: ' . htmlspecialchars($xoopsDB->error()) . '</p>';
        return false;
    }

    echo '<p>Activity lists can now count older entries as seen.</p>';
    return true;
}
