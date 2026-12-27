<?php
if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

// A linked element that saves a snapshot of the source value doesn't connect the forms any more. It holds text, with
// nothing to say which entry it came from. Saving one used to add a connection to the Primary Relationship anyway, and then
// lists of the form's entries, and saving an entry, failed with "Could not determine nature of linkage between linked
// elements". This deletes those connections, from every relationship, since they fail in any of them. Connections based on a common value are left alone.
//
// A new site has no snapshots yet. Running this again finds nothing to delete.
function formulize_patch_024_snapshot_connections($prev_dbversion, $required_dbversion) {
    global $xoopsDB;

    if ($prev_dbversion >= 42) {
        return true; // already applied
    }

    include_once XOOPS_ROOT_PATH . '/modules/formulize/class/frameworks.php';

    $elementsTable = $xoopsDB->prefix('formulize');
    $linksTable = $xoopsDB->prefix('formulize_framework_links');
    if (!$result = $xoopsDB->queryF("SELECT ele_id, ele_value FROM $elementsTable WHERE ele_value LIKE '%#*=:*%' AND ele_value LIKE '%\"snapshot\"%'")) {
        echo '<p>024_snapshot_connections: could not read the linked elements: ' . htmlspecialchars($xoopsDB->error()) . '</p>';
        return false;
    }
    $snapshots = array();
    while ($row = $xoopsDB->fetchArray($result)) {
        $ele_value = @unserialize($row['ele_value']);
        if (is_array($ele_value) AND !empty($ele_value['snapshot']) AND isset($ele_value[2]) AND is_string($ele_value[2])) {
            $snapshots[intval($row['ele_id'])] = formulize_linkedSourceParts($ele_value[2]);
        }
    }

    $before = _formulize_patch_024_countLinks($linksTable);
    foreach ($snapshots as $elementId => $sourceParts) {
        $sourceElement = !empty($sourceParts[1]) ? _getElementObject($sourceParts[1]) : false;
        if (!$sourceElement) {
            continue; // the source is gone, so there's no connection to it
        }
        if (!deleteSnapshotConnectionsInRelationships($elementId, array($sourceElement->getVar('ele_id')))) {
            echo '<p>024_snapshot_connections: could not delete the connections of element ' . intval($elementId) . ': ' . htmlspecialchars($xoopsDB->error()) . '</p>';
            return false;
        }
    }
    $deleted = $before - _formulize_patch_024_countLinks($linksTable);
    if ($deleted > 0) {
        echo '<p>Deleted ' . $deleted . ($deleted == 1 ? ' connection' : ' connections') . ' made by linked elements that save a snapshot of the value. Snapshots no longer connect forms.</p>';
    }
    return true;
}

function _formulize_patch_024_countLinks($linksTable) {
    global $xoopsDB;
    $result = $xoopsDB->queryF("SELECT COUNT(*) FROM $linksTable");
    list($count) = $xoopsDB->fetchRow($result);
    return intval($count);
}
