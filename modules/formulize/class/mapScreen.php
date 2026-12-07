<?php
###############################################################################
##     Formulize - configurable data management, reporting, and workflows    ##
##                Copyright (c) 2026 The Formulize Project                   ##
###############################################################################
##  This program is free software; you can redistribute it and/or modify     ##
##  it under the terms of the GNU General Public License as published by     ##
##  the Free Software Foundation; either version 2 of the License, or        ##
##  (at your option) any later version.                                      ##
##                                                                           ##
##  You may not change or alter any portion of this comment or credits       ##
##  of supporting developers from this source code or any supporting         ##
##  source code which is considered copyrighted (c) material of the          ##
##  original comment or credit authors.                                      ##
##                                                                           ##
##  This program is distributed in the hope that it will be useful,          ##
##  but WITHOUT ANY WARRANTY; without even the implied warranty of           ##
##  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the            ##
##  GNU General Public License for more details.                             ##
##                                                                           ##
##  You should have received a copy of the GNU General Public License        ##
##  along with this program; if not, write to the Free Software              ##
##  Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307 USA ##
###############################################################################
##  Author of this file: The Formulize Project                               ##
##  URL: http://www.formulize.org                                            ##
###############################################################################

if (!defined("XOOPS_ROOT_PATH")) {
    die("XOOPS root path not defined");
}

require_once XOOPS_ROOT_PATH.'/kernel/object.php';
require_once XOOPS_ROOT_PATH.'/modules/formulize/class/screen.php';
include_once XOOPS_ROOT_PATH.'/modules/formulize/include/functions.php';

class formulizeMapScreen extends formulizeScreen {

	// see formulizeScreen::screenTypeName
	public static function screenTypeName() {
		return defined('_AM_SCREEN_SETTINGS_KIND_MAP') ? _AM_SCREEN_SETTINGS_KIND_MAP : 'Map'; // not every language has it
	}

    function __construct() {
        parent::__construct();
        $this->initVar("dobr", XOBJ_DTYPE_INT, 1, false);
        $this->initVar("dohtml", XOBJ_DTYPE_INT, 1, false);
        $this->assignVar("dobr", false); // don't convert line breaks to <br> when using the getVar method
        $this->initVar("lat_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("lng_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("label_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("description_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("viewentryscreen", XOBJ_DTYPE_TXTBOX, NULL, false, 10);
        $this->initVar("show_view_entry_link", XOBJ_DTYPE_INT, 1, false);
        $this->initVar("columns", XOBJ_DTYPE_ARRAY);
        $this->initVar("fundamental_filters", XOBJ_DTYPE_ARRAY);
        $this->initVar("filter_button_text", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("tileset", XOBJ_DTYPE_TXTBOX, 'osm', false, 50);
        $this->initVar("tileset_url", XOBJ_DTYPE_TXTBOX, NULL, false, 1000);
        $this->initVar("tileset_key", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("tileset_attribution", XOBJ_DTYPE_TXTBOX, NULL, false, 1000);
        $this->initVar("editdestination", XOBJ_DTYPE_TXTBOX, 'screen', false, 10); // 'drawer' or 'screen', where entries open
        $this->initVar("add_button_text", XOBJ_DTYPE_TXTBOX, '', false, 255); // blank for no Add button
        $this->initVar("plot_by", XOBJ_DTYPE_TXTBOX, 'points', false, 10); // 'points', by lat_element and lng_element, or 'shapes', by shape_element
        $this->initVar("shape_element", XOBJ_DTYPE_TXTBOX, '', false, 255); // a Map Shape element, for 'shapes'
    }

    /**
     * The settings that name a single element: the ones the pins are placed and labelled by. They must be
     * elements of the screen's own form, because the map gathers its entries from that form alone (displayMap()
     * uses no relationship).
     * @return array The setting names.
     */
    public static function singleElementSettings() {
        return array('lat_element', 'lng_element', 'label_element', 'description_element', 'shape_element');
    }

    /**
     * What Map Options calls each setting that names a single element, for messages about them.
     * @param string $setting One of singleElementSettings().
     * @return string The setting's label.
     */
    public static function singleElementSettingLabel($setting) {
        $labels = array(
            'lat_element' => _AM_MAP_LAT_ELEMENT_LABEL,
            'lng_element' => _AM_MAP_LNG_ELEMENT_LABEL,
            'label_element' => _AM_MAP_LABEL_ELEMENT_LABEL,
            'description_element' => _AM_MAP_DESC_ELEMENT_LABEL,
            'shape_element' => _AM_MAP_SHAPE_ELEMENT_LABEL
        );
        return $labels[$setting];
    }

    /**
     * The elements the pins are placed and labelled by, and the columns people can search the map by - see
     * formulizeScreen::elementColumnSettings(). The columns are rows like a list screen's advanceview, with
     * the element in position 0.
     */
    protected function elementColumnSettings() {
        return array_fill_keys(self::singleElementSettings(), 'value') + array('columns' => 'rows');
    }
}

#[AllowDynamicProperties]
class formulizeMapScreenHandler extends formulizeScreenHandler {
    var $db;

    function __construct(&$db) {
        $this->db =& $db;
    }

    function &getInstance(&$db) {
        static $instance;
        if (!isset($instance)) {
            $instance = new formulizeMapScreenHandler($db);
        }
        return $instance;
    }

    function &create() {
        return new formulizeMapScreen();
    }

    /**
     * Set the default values on a new map screen. The settings with fixed values, and the words, come from the site's
     * theme's screen-defaults.json (see formulizeScreenHandler::getThemeScreenDefaults). The ones here are what comes
     * from the form, and the map's empty content.
     *
     * @param object $screen the new screen
     * @param object $formObject the form the screen is for
     * @return void
     */
    public function setDefaultScreenVars($screen, $formObject) {
        global $xoopsConfig;
        $this->applyDefaultScreenVars($screen, array(
            'fid' => $formObject->getVar('fid'),
            'frid' => -1,
            'type' => 'map',
            'theme' => formulize_storedSiteTheme(),
            'columns' => serialize(array()),
            'fundamental_filters' => serialize(array()),
        ));
    }

    function insert($screen, $force=false) {
        $update = !$screen->getVar('sid') ? false : true;
        if (!$sid = parent::insert($screen, $force)) {
            return false;
        }
        $screen->assignVar('sid', $sid);
        if (!$update) {
            $sql = sprintf("INSERT INTO %s (sid, lat_element, lng_element, label_element, description_element, viewentryscreen, show_view_entry_link, columns, fundamental_filters, filter_button_text, tileset, tileset_url, tileset_key, tileset_attribution, editdestination, add_button_text, plot_by, shape_element) VALUES (%u, %s, %s, %s, %s, %s, %u, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)",
                $this->db->prefix('formulize_screen_map'),
                $screen->getVar('sid'),
                $this->db->quoteString($screen->getVar('lat_element')),
                $this->db->quoteString($screen->getVar('lng_element')),
                $this->db->quoteString($screen->getVar('label_element')),
                $this->db->quoteString($screen->getVar('description_element')),
                $this->db->quoteString($screen->getVar('viewentryscreen')),
                intval($screen->getVar('show_view_entry_link', 'n')),
                $this->db->quoteString(serialize($screen->getVar('columns', 'n'))), // the element ids stored, not the handles read
                $this->db->quoteString(serialize($screen->getVar('fundamental_filters'))),
                $this->db->quoteString($screen->getVar('filter_button_text')),
                $this->db->quoteString($screen->getVar('tileset', 'n')),
                $this->db->quoteString($screen->getVar('tileset_url', 'n')),
                $this->db->quoteString($screen->getVar('tileset_key', 'n')),
                $this->db->quoteString($screen->getVar('tileset_attribution', 'n')),
                $this->db->quoteString($screen->getVar('editdestination', 'n') == 'drawer' ? 'drawer' : 'screen'),
                $this->db->quoteString($screen->getVar('add_button_text')),
                $this->db->quoteString($screen->getVar('plot_by', 'n') == 'shapes' ? 'shapes' : 'points'),
                $this->db->quoteString($screen->getVar('shape_element'))
            );
        } else {
            $sql = sprintf("UPDATE %s SET lat_element = %s, lng_element = %s, label_element = %s, description_element = %s, viewentryscreen = %s, show_view_entry_link = %u, columns = %s, fundamental_filters = %s, filter_button_text = %s, tileset = %s, tileset_url = %s, tileset_key = %s, tileset_attribution = %s, editdestination = %s, add_button_text = %s, plot_by = %s, shape_element = %s WHERE sid = %u",
                $this->db->prefix('formulize_screen_map'),
                $this->db->quoteString($screen->getVar('lat_element')),
                $this->db->quoteString($screen->getVar('lng_element')),
                $this->db->quoteString($screen->getVar('label_element')),
                $this->db->quoteString($screen->getVar('description_element')),
                $this->db->quoteString($screen->getVar('viewentryscreen')),
                intval($screen->getVar('show_view_entry_link', 'n')),
                $this->db->quoteString(serialize($screen->getVar('columns', 'n'))), // the element ids stored, not the handles read
                $this->db->quoteString(serialize($screen->getVar('fundamental_filters'))),
                $this->db->quoteString($screen->getVar('filter_button_text')),
                $this->db->quoteString($screen->getVar('tileset', 'n')),
                $this->db->quoteString($screen->getVar('tileset_url', 'n')),
                $this->db->quoteString($screen->getVar('tileset_key', 'n')),
                $this->db->quoteString($screen->getVar('tileset_attribution', 'n')),
                $this->db->quoteString($screen->getVar('editdestination', 'n') == 'drawer' ? 'drawer' : 'screen'),
                $this->db->quoteString($screen->getVar('add_button_text')),
                $this->db->quoteString($screen->getVar('plot_by', 'n') == 'shapes' ? 'shapes' : 'points'),
                $this->db->quoteString($screen->getVar('shape_element')),
                $screen->getVar('sid')
            );
        }
        if ($force) {
            $result = $this->db->queryF($sql);
        } else {
            $result = $this->db->query($sql);
        }
        if (!$result) {
            return false;
        }

        $success1 = true;
        if(isset($_POST['screens-toptemplate'])) {
            $success1 = $this->writeTemplateToFile(trim($_POST['screens-toptemplate']), 'toptemplate', $screen);
        }
        $success2 = true;
        if(isset($_POST['screens-maptemplate'])) {
            $success2 = $this->writeTemplateToFile(trim($_POST['screens-maptemplate']), 'maptemplate', $screen);
        }
        $success3 = true;
        if(isset($_POST['screens-bottomtemplate'])) {
            $success3 = $this->writeTemplateToFile(trim($_POST['screens-bottomtemplate']), 'bottomtemplate', $screen);
        }

        if (!$success1 || !$success2 || !$success3) {
            return false;
        }

        return $sid;
    }

    function get($sid) {
        $sid = intval($sid);
        if ($screen = $this->takeTypedScreenHandoff($sid)) {
            return $screen;
        }
        if ($sid > 0) {
            $sql = 'SELECT * FROM '.$this->db->prefix('formulize_screen').' AS t1, '.$this->db->prefix('formulize_screen_map').' AS t2 WHERE t1.sid='.$sid.' AND t1.sid=t2.sid';
            if (!$result = $this->db->query($sql)) {
                return false;
            }
            $numrows = $this->db->getRowsNum($result);
            if ($numrows == 1) {
                $screen = new formulizeMapScreen();
                $screen->assignVars($this->db->fetchArray($result));
                return $screen;
            }
        }
        return false;
    }

    function cloneScreen($sid) {
        $newtitle = parent::titleForClonedScreen($sid);
        $newsid = parent::insertCloneIntoScreenTable($sid, $newtitle);
        if (!$newsid) {
            return false;
        }
        $tablename = "formulize_screen_map";
        $result = parent::insertCloneIntoScreenTypeTable($sid, $newsid, $newtitle, $tablename);
        if (!$result) {
            return false;
        }
    }

    function render($screen) {
        $previouslyRenderingScreen = (isset($GLOBALS['formulize_screenCurrentlyRendering']) AND $GLOBALS['formulize_screenCurrentlyRendering']) ? $GLOBALS['formulize_screenCurrentlyRendering'] : null;
        $GLOBALS['formulize_screenCurrentlyRendering'] = $screen;
        displayMap(screen: $screen);
        $GLOBALS['formulize_screenCurrentlyRendering'] = $previouslyRenderingScreen;
    }

}
