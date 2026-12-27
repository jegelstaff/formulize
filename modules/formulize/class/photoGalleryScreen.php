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

/**
 * A Photo Gallery screen: a grid of the photos in one upload element of a form, with a full-screen viewer.
 * Which entries are shown is decided by rules (fundamental_filters, the same conditions a list screen uses) and
 * by entries picked by hand (picked_entries, a comma separated list of entry ids). Both go through the data
 * layer, so its group filters apply: a picked entry the visitor may not see is left out.
 * See include/photogallerydisplay.php for the drawing.
 */
class formulizePhotoGalleryScreen extends formulizeScreen {

	// see formulizeScreen::screenTypeName
	public static function screenTypeName() {
		return defined('_AM_SCREEN_SETTINGS_KIND_PHOTOGALLERY') ? _AM_SCREEN_SETTINGS_KIND_PHOTOGALLERY : 'Photo Gallery'; // not every language has it
	}

    function __construct() {
        parent::__construct();
        $this->initVar("dobr", XOBJ_DTYPE_INT, 1, false);
        $this->initVar("dohtml", XOBJ_DTYPE_INT, 1, false);
        $this->assignVar("dobr", false);
        $this->initVar("photo_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("caption_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("credit_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("sort_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("gallery_title", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("thumbnail_size", XOBJ_DTYPE_TXTBOX, 'standard', false, 20);
        $this->initVar("picked_entries", XOBJ_DTYPE_TXTAREA, NULL, false);
        $this->initVar("fundamental_filters", XOBJ_DTYPE_ARRAY);
        $this->initVar("viewer_source", XOBJ_DTYPE_TXTBOX, 'cdn', false, 20);
        // what is printed above and below the photos, from one entry that describes the gallery (usually in another form)
        $this->initVar("details_form", XOBJ_DTYPE_INT, 0, false);
        $this->initVar("details_entry", XOBJ_DTYPE_INT, 0, false);
        $this->initVar("date_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("description_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("link_element", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("link_screen", XOBJ_DTYPE_INT, 0, false);
        $this->initVar("link_label", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
        $this->initVar("show_credit_line", XOBJ_DTYPE_INT, 0, false);
    }

    /**
     * The elements the screen draws from, which are stored as ids - see formulizeScreen::elementColumnSettings()
     */
    protected function elementColumnSettings() {
        return array('photo_element' => 'value', 'caption_element' => 'value', 'credit_element' => 'value', 'sort_element' => 'value',
            'date_element' => 'value', 'description_element' => 'value', 'link_element' => 'value');
    }
}

#[AllowDynamicProperties]
class formulizePhotoGalleryScreenHandler extends formulizeScreenHandler {
    var $db;

    function __construct(&$db) {
        $this->db =& $db;
    }

    function &getInstance(&$db) {
        static $instance;
        if (!isset($instance)) {
            $instance = new formulizePhotoGalleryScreenHandler($db);
        }
        return $instance;
    }

    function &create() {
        return new formulizePhotoGalleryScreen();
    }

    /**
     * Set the default values on a new photo gallery screen. See formulizeMapScreenHandler::setDefaultScreenVars.
     *
     * @param object $screen the new screen
     * @param object $formObject the form the screen is for
     * @return void
     */
    public function setDefaultScreenVars($screen, $formObject) {
        $this->applyDefaultScreenVars($screen, array(
            'fid' => $formObject->getVar('fid'),
            'frid' => 0, // only the one form is gathered, so nothing connected to the photos is loaded
            'type' => 'photoGallery',
            'theme' => formulize_storedSiteTheme(),
            'fundamental_filters' => serialize(array()),
        ));
    }

    function insert($screen, $force=false) {
        $update = !$screen->getVar('sid') ? false : true;
        if (!$sid = parent::insert($screen, $force)) {
            return false;
        }
        $screen->assignVar('sid', $sid);
        $table = $this->db->prefix('formulize_screen_photogallery');
        $values = array(
            'photo_element' => $this->db->quoteString($screen->getVar('photo_element', 'n')),
            'caption_element' => $this->db->quoteString($screen->getVar('caption_element', 'n')),
            'credit_element' => $this->db->quoteString($screen->getVar('credit_element', 'n')),
            'sort_element' => $this->db->quoteString($screen->getVar('sort_element', 'n')),
            'gallery_title' => $this->db->quoteString($screen->getVar('gallery_title', 'n')),
            'thumbnail_size' => $this->db->quoteString($screen->getVar('thumbnail_size', 'n') == 'large' ? 'large' : 'standard'),
            'picked_entries' => $this->db->quoteString($screen->getVar('picked_entries', 'n')),
            'fundamental_filters' => $this->db->quoteString(serialize($screen->getVar('fundamental_filters'))),
            'viewer_source' => $this->db->quoteString($screen->getVar('viewer_source', 'n') == 'local' ? 'local' : 'cdn'),
            'details_form' => intval($screen->getVar('details_form', 'n')),
            'details_entry' => intval($screen->getVar('details_entry', 'n')),
            'date_element' => $this->db->quoteString($screen->getVar('date_element', 'n')),
            'description_element' => $this->db->quoteString($screen->getVar('description_element', 'n')),
            'link_element' => $this->db->quoteString($screen->getVar('link_element', 'n')),
            'link_screen' => intval($screen->getVar('link_screen', 'n')),
            'link_label' => $this->db->quoteString($screen->getVar('link_label', 'n')),
            'show_credit_line' => $screen->getVar('show_credit_line', 'n') ? 1 : 0,
        );
        if (!$update) {
            $sql = sprintf("INSERT INTO %s (sid, %s) VALUES (%u, %s)", $table, implode(', ', array_keys($values)), $screen->getVar('sid'), implode(', ', $values));
        } else {
            $sets = array();
            foreach ($values as $field => $value) {
                $sets[] = "$field = $value";
            }
            $sql = sprintf("UPDATE %s SET %s WHERE sid = %u", $table, implode(', ', $sets), $screen->getVar('sid'));
        }
        $result = $force ? $this->db->queryF($sql) : $this->db->query($sql);
        if (!$result) {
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
            $sql = 'SELECT * FROM '.$this->db->prefix('formulize_screen').' AS t1, '.$this->db->prefix('formulize_screen_photogallery').' AS t2 WHERE t1.sid='.$sid.' AND t1.sid=t2.sid';
            if (!$result = $this->db->query($sql)) {
                return false;
            }
            if ($this->db->getRowsNum($result) == 1) {
                $screen = new formulizePhotoGalleryScreen();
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
        $result = parent::insertCloneIntoScreenTypeTable($sid, $newsid, $newtitle, "formulize_screen_photogallery");
        if (!$result) {
            return false;
        }
    }

    function render($screen) {
        $previouslyRenderingScreen = (isset($GLOBALS['formulize_screenCurrentlyRendering']) AND $GLOBALS['formulize_screenCurrentlyRendering']) ? $GLOBALS['formulize_screenCurrentlyRendering'] : null;
        $GLOBALS['formulize_screenCurrentlyRendering'] = $screen;
        include_once XOOPS_ROOT_PATH.'/modules/formulize/include/photogallerydisplay.php';
        displayPhotoGallery($screen);
        $GLOBALS['formulize_screenCurrentlyRendering'] = $previouslyRenderingScreen;
    }

}
