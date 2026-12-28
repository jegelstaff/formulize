<?php
if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

// Adds the tables for activity lists, and two columns to the deletion log. When a form has revision history, deleting an entry
// now saves the entry's final state as a revision. The log says which revision that is, and which groups the entry belonged to,
// so an activity list can show deletions to the people who could see the entry. Entries deleted before this have neither, and
// there's nothing to work them out from. See ai-context/activity-lists.md
//
// A new site gets all of this from sql/mysql.sql.
function formulize_patch_027_activity_lists($prev_dbversion, $required_dbversion) {
    global $xoopsDB;

    if ($prev_dbversion >= 45) {
        return true; // already applied
    }

    $sql = array();
    // a list's icon, and whether people can choose whose entries it shows, came later than the table, so a site that has the table without them gets them added
    $listsTable = $xoopsDB->prefix('formulize_activity_lists');
    $tableExists = $xoopsDB->queryF("SHOW TABLES LIKE '$listsTable'");
    if ($tableExists AND $xoopsDB->getRowsNum($tableExists) > 0) {
        $laterColumns = array(
            'icon' => "ALTER TABLE $listsTable ADD `icon` varchar(64) CHARACTER SET utf8mb4 NOT NULL default '' AFTER list_handle",
            'scope_choice' => "ALTER TABLE $listsTable ADD `scope_choice` tinyint(1) NOT NULL default 0 AFTER scope",
        );
        foreach ($laterColumns as $column => $alter) {
            $columnExists = $xoopsDB->queryF("SHOW COLUMNS FROM $listsTable LIKE '$column'");
            if (!$columnExists OR $xoopsDB->getRowsNum($columnExists) == 0) {
                $sql[] = $alter;
            }
        }
    }
    $sql[] = "CREATE TABLE IF NOT EXISTS " . $xoopsDB->prefix('formulize_activity_lists') . " (
        list_id int(11) unsigned NOT NULL auto_increment,
        fid int(11) NOT NULL default 0,
        position int(11) NOT NULL default 0,
        title varchar(255) NOT NULL default '',
        list_handle varchar(255) NOT NULL default '',
        icon varchar(64) CHARACTER SET utf8mb4 NOT NULL default '',
        show_new tinyint(1) NOT NULL default 1,
        show_updated tinyint(1) NOT NULL default 1,
        show_deleted tinyint(1) NOT NULL default 0,
        seconds_to_create smallint(5) NOT NULL default 2,
        conditions text NULL default NULL,
        unseen_only tinyint(1) NOT NULL default 1,
        scope varchar(10) NOT NULL default 'all',
        scope_choice tinyint(1) NOT NULL default 0,
        columns text NULL default NULL,
        named_columns text NULL default NULL,
        entry_limit smallint(5) NOT NULL default 5,
        day_limit smallint(5) NOT NULL default 0,
        viewentryscreen int(11) NOT NULL default 0,
        viewallscreen int(11) NOT NULL default 0,
        on_homepage tinyint(1) NOT NULL default 1,
        PRIMARY KEY (list_id),
        INDEX i_fid (fid),
        INDEX i_list_handle (list_handle)
    ) ENGINE=InnoDB";
    $sql[] = "CREATE TABLE IF NOT EXISTS " . $xoopsDB->prefix('formulize_activity_list_groups') . " (
        list_group_id int(11) unsigned NOT NULL auto_increment,
        list_id int(11) unsigned NOT NULL,
        groupid int(11) NOT NULL,
        PRIMARY KEY (list_group_id),
        INDEX i_list_id (list_id),
        INDEX i_groupid (groupid)
    ) ENGINE=InnoDB";
    $sql[] = "CREATE TABLE IF NOT EXISTS " . $xoopsDB->prefix('formulize_activity_seen') . " (
        uid int(11) NOT NULL,
        fid int(11) NOT NULL,
        entry_id int(11) NOT NULL,
        seen_datetime datetime NOT NULL,
        PRIMARY KEY (uid, fid, entry_id)
    ) ENGINE=InnoDB";
    $sql[] = "CREATE TABLE IF NOT EXISTS " . $xoopsDB->prefix('formulize_activity_lists_marked_seen') . " (
        uid int(11) NOT NULL,
        list_id int(11) unsigned NOT NULL,
        marked_datetime datetime NOT NULL,
        PRIMARY KEY (uid, list_id)
    ) ENGINE=InnoDB";
    $sql[] = "CREATE TABLE IF NOT EXISTS " . $xoopsDB->prefix('formulize_activity_lists_scope_chosen') . " (
        uid int(11) NOT NULL,
        list_id int(11) unsigned NOT NULL,
        scope varchar(10) NOT NULL default '',
        PRIMARY KEY (uid, list_id)
    ) ENGINE=InnoDB";

    // the new columns and index of the deletion log, each only if it isn't there
    $logTable = $xoopsDB->prefix('formulize_deletion_logs');
    $additions = array(
        array("SHOW COLUMNS FROM $logTable LIKE 'revision_id'", "ALTER TABLE $logTable ADD `revision_id` bigint(20) NOT NULL default 0"),
        array("SHOW COLUMNS FROM $logTable LIKE 'owner_groups'", "ALTER TABLE $logTable ADD `owner_groups` text NULL default NULL"),
        array("SHOW INDEX FROM $logTable WHERE Key_name = 'i_del_form'", "ALTER TABLE $logTable ADD INDEX i_del_form (form_id)"),
    );
    foreach ($additions as $addition) {
        $existing = $xoopsDB->queryF($addition[0]);
        if (!$existing OR $xoopsDB->getRowsNum($existing) == 0) {
            $sql[] = $addition[1];
        }
    }

    foreach ($sql as $thisSql) {
        if (!$xoopsDB->queryF($thisSql)) {
            echo '<p>027_activity_lists: could not prepare the database for activity lists: ' . htmlspecialchars($xoopsDB->error()) . '</p>';
            return false;
        }
    }

    echo '<p>Added activity lists.</p>';
    return true;
}
