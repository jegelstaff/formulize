<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2006 Freeform Solutions                  ##
##                Portions copyright (c) 2003 NS Tai (aka tuff)              ##
##                       <http://www.brandycoke.com/>                        ##
###############################################################################
##                    XOOPS - PHP Content Management System                  ##
##                       Copyright (c) 2000 XOOPS.org                        ##
##                          <http://www.xoops.org/>                          ##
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
##  Author of this file: Freeform Solutions                                  ##
##  Project: Formulize                                                       ##
###############################################################################

use rachid\pluralizer\Pluralizer;

include_once XOOPS_ROOT_PATH.'/kernel/object.php';
include_once XOOPS_ROOT_PATH.'/modules/formulize/include/functions.php';

define('FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED', 2);

class formulizeForm extends FormulizeObject {

    private array $onDeleteExistingValues;

	function __construct($form_id_or_handle="", $includeAllElements=false){

		// validate $id_form
		global $xoopsDB;

		if(!is_numeric($form_id_or_handle)) {
			$formq = q("SELECT * FROM " . $xoopsDB->prefix("formulize_id") . " WHERE form_handle='".formulize_db_escape($form_id_or_handle)."'");
		} else {
			$formq = q("SELECT * FROM " . $xoopsDB->prefix("formulize_id") . " WHERE id_form=".intval($form_id_or_handle));
		}
		if(!isset($formq[0])) {
			unset($formq);
			include XOOPS_ROOT_PATH.'/modules/formulize/class/formSetEmptyDefaults.php';
		} else {
			// gather element ids for this form
			$encryptedElements = array();
			$elementTypesWithData = array();
			$elementTypesAreSystemElements = array();
			$elementTypesAreUserAccountElements = array();
			$userAccountElements = array();
			$userAccountPasswordHandles = array();
			$systemElements = array();
			$element_handler = xoops_getmodulehandler('elements', 'formulize');
			$displayFilter = $includeAllElements ? "" : "AND ele_display != \"0\"";
			$elementsq = q("SELECT ele_id, ele_caption, ele_colhead, ele_handle, ele_type, ele_encrypt FROM " . $xoopsDB->prefix("formulize") . " WHERE id_form=".intval($formq[0]['id_form'])." $displayFilter ORDER BY ele_order ASC");
			foreach($elementsq as $row=>$value) {
				if(!isset($elementTypesWithData[$value['ele_type']])) {
					// instantiate element object for this element, and check if it has data. Only once per type, to avoid duplication, keep it as fast as possible.
					$elementObject = $element_handler->get($value['ele_id']);
					$elementTypesWithData[$value['ele_type']] = $elementObject->hasData ? true : false;
					$elementTypesAreSystemElements[$value['ele_type']] = $elementObject->isSystemElement ? true : false;
					$elementTypesAreUserAccountElements[$value['ele_type']] = !empty($elementObject->isUserAccountElement) ? true : false;
				}
				if($elementTypesWithData[$value['ele_type']] || intval($formq[0]['lockedform']) === FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED) {
					$elementsWithData[$value['ele_id']] = $value['ele_id'];
				}
				if($elementTypesAreSystemElements[$value['ele_type']]) {
					$systemElements[$value['ele_id']] = $value['ele_id'];
				}
				if($elementTypesAreUserAccountElements[$value['ele_type']]) {
					$userAccountElements[$value['ele_id']] = $value['ele_id'];
					if($value['ele_type'] == 'userAccountPassword') {
						$userAccountPasswordHandles[] = $value['ele_handle'];
					}
				}
				$elements[$value['ele_id']] = $value['ele_id'];
				$elementCaptions[$value['ele_id']] = $value['ele_caption'];
				$elementColheads[$value['ele_id']] = $value['ele_colhead'];
				$elementHandles[$value['ele_id']] = $value['ele_handle'];
				$elementTypes[$value['ele_id']] = $value['ele_type'];
				if($value['ele_encrypt']) {
					$encryptedElements[$value['ele_id']] = $value['ele_handle'];
				}
			}

			// format the single value as a per-group array
			$singleRaw = $formq[0]['singleentry'];
			$single = (strpos($singleRaw, 'a:') === 0) ? unserialize($singleRaw) : array(2 => $singleRaw);

			foreach ($single as $gid => $val) {
				if ($val == "on" OR $val == "user") {
					$single[$gid] = "user";
				} elseif ($val == "group") {
					$single[$gid] = "group";
				} else {
					$single[$gid] = "off";
				}
			}

			// setup the headerlist -- note...it's still in screwed up string format and must be processed after this by the user code that gets it
			$headerlist = $formq[0]['headerlist'];
			$defaultform = $formq[0]['defaultform'];
			$defaultlist = $formq[0]['defaultlist'];

			// gather the view information
      list($views, $viewNames, $viewFrids, $viewPublished) = self::getFormViews($formq[0]['id_form']);


			// setup the filter settings
			$filterSettingsq = q("SELECT groupid, filter FROM " . $xoopsDB->prefix("formulize_group_filters") . " WHERE fid=".intval($formq[0]['id_form']));
			if(!isset($filterSettingsq[0])) {
				$filterSettings = array();
			} else {
				foreach($filterSettingsq as $filterSettingData) {
					$filterSettings[$filterSettingData['groupid']] = unserialize($filterSettingData['filter']);
				}
			}
		}

		parent::__construct();
		//initVar params: key, data_type, value, req, max, opt
		$this->initVar("id_form", XOBJ_DTYPE_INT, $formq[0]['id_form'], true);
		$this->initVar("fid", XOBJ_DTYPE_INT, $formq[0]['id_form'], true);
		$this->initVar("lockedform", XOBJ_DTYPE_INT, $formq[0]['lockedform'], true);
		$this->initVar("title", XOBJ_DTYPE_TXTBOX, $formq[0]['form_title'], true, 255);
		$this->initVar("form_title", XOBJ_DTYPE_TXTBOX, $formq[0]['form_title'], true, 255);
		$this->initVar("singular", XOBJ_DTYPE_TXTBOX, $formq[0]['singular'], false, 255);
		$this->initVar("plural", XOBJ_DTYPE_TXTBOX, $formq[0]['plural'], false, 255);
		$this->initVar("tableform", XOBJ_DTYPE_TXTBOX, $formq[0]['tableform'], false, 255);
		$this->initVar("single", XOBJ_DTYPE_ARRAY, serialize($single));
		$this->initVar("elements", XOBJ_DTYPE_ARRAY, serialize($elements));
		$this->initVar("elementsWithData", XOBJ_DTYPE_ARRAY, serialize($elementsWithData));
		$this->initVar("systemElements", XOBJ_DTYPE_ARRAY, serialize($systemElements));
		$this->initVar("userAccountElements", XOBJ_DTYPE_ARRAY, serialize($userAccountElements));
		$this->initVar("userAccountPasswordHandles", XOBJ_DTYPE_ARRAY, serialize($userAccountPasswordHandles));
		$this->initVar("elementCaptions", XOBJ_DTYPE_ARRAY, serialize($elementCaptions));
		$this->initVar("elementColheads", XOBJ_DTYPE_ARRAY, serialize($elementColheads));
		$this->initVar("elementHandles", XOBJ_DTYPE_ARRAY, serialize($elementHandles));
		$this->initVar("elementTypes", XOBJ_DTYPE_ARRAY, serialize($elementTypes));
		$this->initVar("encryptedElements", XOBJ_DTYPE_ARRAY, serialize($encryptedElements));
		$this->initVar("views", XOBJ_DTYPE_ARRAY, serialize($views));
		$this->initVar("viewNames", XOBJ_DTYPE_ARRAY, serialize($viewNames));
		$this->initVar("viewFrids", XOBJ_DTYPE_ARRAY, serialize($viewFrids));
		$this->initVar("viewPublished", XOBJ_DTYPE_ARRAY, serialize($viewPublished));
		$this->initVar("filterSettings", XOBJ_DTYPE_ARRAY, serialize($filterSettings));
		$this->initVar("headerlist", XOBJ_DTYPE_TXTAREA, $headerlist);
		$this->initVar("defaultform", XOBJ_DTYPE_INT, $defaultform);
		$this->initVar("defaultlist", XOBJ_DTYPE_INT, $defaultlist);
		$this->initVar("form_handle", XOBJ_DTYPE_TXTBOX, $formq[0]['form_handle'], false, 255);
		$this->initVar("store_revisions", XOBJ_DTYPE_INT, (formulizeRevisionsForAllFormsIsOn() ? 1 : $formq[0]['store_revisions']), true); // override based on module preference
		$this->initVar("on_before_save", XOBJ_DTYPE_TXTAREA, $this->getVar('on_before_save'));
		$this->initVar("on_after_save", XOBJ_DTYPE_TXTAREA, $this->getVar('on_after_save'));
		$this->initVar("on_delete", XOBJ_DTYPE_TXTAREA, $this->getVar('on_delete'));
		$this->initVar("custom_edit_check", XOBJ_DTYPE_TXTAREA, $this->getVar('custom_edit_check'));
		$this->initVar("note", XOBJ_DTYPE_TXTAREA, $formq[0]['note']);
		// Semantic/workflow descriptions of the form. Unlike 'note' (an internal webmaster scratchpad) these
		// describe what the form means and how it is meant to be used, and are exposed to AI assistants
		// through the MCP get_form_details tool.
		$this->initVar("entry_description", XOBJ_DTYPE_TXTAREA, $formq[0]['entry_description']);
		$this->initVar("usage_notes", XOBJ_DTYPE_TXTAREA, $formq[0]['usage_notes']);
		$this->initVar("data_conventions", XOBJ_DTYPE_TXTAREA, $formq[0]['data_conventions']);
		$this->initVar("send_digests", XOBJ_DTYPE_INT, $formq[0]['send_digests']);
		$this->initVar("pi", XOBJ_DTYPE_INT, $formq[0]['pi']);
		$this->initVar("entries_are_users", XOBJ_DTYPE_INT, $formq[0]['entries_are_users']);
		$this->initVar("entries_are_users_conditions", XOBJ_DTYPE_ARRAY, $formq[0]['entries_are_users_conditions']);
		$this->initVar("entries_are_users_default_groups", XOBJ_DTYPE_ARRAY, $formq[0]['entries_are_users_default_groups']);
		$this->initVar("entries_are_users_default_groups_element_links", XOBJ_DTYPE_ARRAY, $formq[0]['entries_are_users_default_groups_element_links']);
		$this->initVar("entries_are_users_user_is_owner", XOBJ_DTYPE_INT, $formq[0]['entries_are_users_user_is_owner']);
		$this->initVar("entries_are_groups", XOBJ_DTYPE_INT, $formq[0]['entries_are_groups']);
		$this->initVar("group_categories", XOBJ_DTYPE_ARRAY, $formq[0]['group_categories']);
		$this->initVar("parent_perm_fid", XOBJ_DTYPE_INT, $formq[0]['parent_perm_fid']);
    }

	/**
	 * Return the singular language term for the form
	 * Useful for backwards compatibility
	 * @return string The value of singular for the form, or the title if there isn't a singular value
	 */
	function getSingular() {
		if($this->getVar('singular')) {
			return $this->getVar('singular');
	 	} else {
			include_once XOOPS_ROOT_PATH."/libraries/php-pluralizer/Pluralizer.php";
			$words = explode(" ", trans($this->getVar('title')));
			$lastWord = count($words) - 1;
			$words[$lastWord] = Pluralizer::singularize($words[$lastWord]);
			return implode(" ", $words);
		}
	}

	/**
	 * Return the plural language term for the form
	 * Useful for backwards compatibility
	 * @return string The value of plural for the form, or the title if there isn't a plural value
	 */
	function getPlural() {
		if($this->getVar('plural')) {
			return $this->getVar('plural');
	 	} else {
			include_once XOOPS_ROOT_PATH."/libraries/php-pluralizer/Pluralizer.php";
			$words = explode(" ", trans($this->getVar('title')));
			$lastWord = count($words) - 1;
			$words[$lastWord] = Pluralizer::pluralize($words[$lastWord]);
			return implode(" ", $words);
		}
	}

    /* Get the views for the supplied form id
	*  This function also gets invoked by an ajax call from screen_list_entries.html to reload all available views on the dropdown menu.
	*/
	function getFormViews($id_form) {

		global $xoopsDB;

		$viewq = q("SELECT * FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE sv_mainform = '".intval($id_form)."' OR (sv_mainform = '' AND sv_formframe = '".intval($id_form)."')");
		if(!isset($viewq[0])) {
			$views = array();
			$viewNames = array();
			$viewFrids = array();
			$viewPublished = array();
		} else {
			for($i=0;$i<count((array) $viewq);$i++) {

				$views[$i] = $viewq[$i]['sv_id'];
				$viewNames[$i] = stripslashes($viewq[$i]['sv_name']);
				$viewFrids[$i] = $viewq[$i]['sv_mainform'] ? $viewq[$i]['sv_formframe'] : "";
				$viewPublished[$i] = $viewq[$i]['sv_pubgroups'] ? true : false;
			}
		}
		return array($views, $viewNames, $viewFrids, $viewPublished);
	}

		public function getVar($key, $format = 's') {
			if($key == 'on_before_save'
			  OR $key == 'on_after_save'
			  OR $key == 'on_delete'
			  OR $key == 'custom_edit_check') {
				$contents = '';
				if(is_numeric($this->getVar('id_form'))) {
					$form_handle = $this->getVar('form_handle');
				  $filename=XOOPS_ROOT_PATH."/modules/formulize/code/".$key."_".$form_handle.".php";
				  if(file_exists($filename)) {
						$contents = file_get_contents($filename);
				  }
				}
				return $contents;
			}
			$return_value = parent::getVar($key, $format);
			if (XOBJ_DTYPE_ARRAY == $this->vars[$key]['data_type'] && !is_array($return_value)) {
					// now it's an array
					$return_value = array();
			}
			return $return_value;
    }

    public function assignVar($key, $value) {
        if ("form_handle" == $key) {
            $value = self::sanitize_handle_name($value);
        }
        parent::assignVar($key, $value);
    }

    public function setVar($key, $value, $not_gpc = false) {
        if ("form_handle" == $key) {
					if($value == "") {
						$value = $this->getVar('title');
					}
          $value = strtolower(self::sanitize_handle_name($value));
					$startingFormHandle = $value;
					$uniqueCheckCounter = 1;
					$form_handler = xoops_getmodulehandler('forms', 'formulize');
					while (!$uniqueCheck = $form_handler->isFormHandleUnique($value, $this->getVar('fid'))) {
        		$value = $startingFormHandle . "_".$uniqueCheckCounter;
						$uniqueCheckCounter++;
					}
        }
				if("id_form" == $key) {
					parent::setVar("fid", $value, $not_gpc);
				}
				if("fid" == $key) {
					parent::setVar("id_form", $value, $not_gpc);
				}
				if("title" == $key) {
					parent::setVar("form_title", $value, $not_gpc);
				}
				if("form_title" == $key) {
					parent::setVar("title", $value, $not_gpc);
				}
				if("singular" == $key AND $value == "") {
					$value = $this->getSingular();
				}
				if("plural" == $key AND $value == "") {
					$value = $this->getPlural();
				}
        parent::setVar($key, $value, $not_gpc);
        if ("on_before_save" == $key) {
            $this->cache_on_before_save_code();
        }
        if ("on_after_save" == $key) {
            $this->cache_on_after_save_code();
        }
        if ("on_delete" == $key) {
            $this->cache_on_delete_code();
        }
        if ("custom_edit_check" == $key) {
            $this->cache_custom_edit_check_code();
        }
        if ("pi" == $key AND intval($value) > 0 AND $this->getVar('entries_are_groups')) {
            // On entries_are_groups forms the PI element must always be required: the entry-group
            // names are built from the PI value, so every entry needs one. Limited to EAG forms on
            // purpose — enforcing it for all forms would also make the auto-designated PI (the first
            // data element on any form) required, which is too aggressive for regular forms.
            // setVar('pi', ...) is the single chokepoint for designating a form's PI, so this covers
            // every path (admin element names page, the upsert, MCP, relationship connection options).
            // Object hydration from the database goes through assignVar(), not setVar(), so this never
            // fires on load — only on an actual (re)designation, by which point the element exists.
            $element_handler = xoops_getmodulehandler('elements', 'formulize');
            if (($piElement = $element_handler->get(intval($value))) AND $piElement->getVar('ele_required', 'n') != 1) {
                $piElement->setVar('ele_required', 1);
                $element_handler->insert($piElement);
            }
        }
    }

    protected function on_before_save_function_name() {
        // form ID is used so the function name is unique
        return "form_".$this->id_form."_on_before_save";
    }

    protected function on_after_save_function_name() {
        // form ID is used so the function name is unique
        return "form_".$this->id_form."_on_after_save";
    }

		protected function on_delete_function_name() {
			// form ID is used so the function name is unique
			return "form_".$this->id_form."_on_delete";
		}

		protected function custom_edit_check_function_name() {
			// form ID is used so the function name is unique
			return "form_".$this->id_form."_custom_edit_check";
		}

    /**
     * The generated wrapper for a procedure is cached in a file whose name carries a hash of the SOURCE it
     * was built from, eg: form_5_on_before_save_a1b2c3d4.php. That makes a stale cache impossible rather
     * than something to be detected: change the source and the name changes with it, so the old file is
     * simply never asked for again.
     *
     * This matters because the source of truth is a file on disk (modules/formulize/code/), and files
     * arrive by routes that have nothing to do with Formulize - a git deploy, an rsync, a restored
     * snapshot, someone editing in place. The previous scheme used a fixed name and regenerated only when
     * that file was MISSING, so a source change that came in any of those ways was invisible for good, and
     * the symptom was the old code continuing to run, or a fatal for a function the new source no longer
     * defines. An mtime comparison would not have covered it either, since the copy tools that preserve
     * timestamps are exactly the ones people restore snapshots with.
     *
     * The function name is deliberately NOT hashed - it is called by name, so it has to stay stable.
     *
     * @param string $procedure on_before_save, on_after_save, on_delete or custom_edit_check
     * @param string $source The procedure's source code, ie: what the wrapper will be built around
     * @return string Full path to the cache file for this exact source
     */
    protected function procedure_cache_filename($procedure, $source) {
        // save the code in the icms cache folder (because it is known to be writeable)
        $functionName = $this->{$procedure.'_function_name'};
        // Hash a canonical form of the source, not the source as given. cache_*_code() rewrites the
        // procedure's own property through removeOpeningPHPTag() before it builds the wrapper, and that
        // function is NOT idempotent - it trims first, so a second pass eats the newline the first one left
        // behind. Hashing the raw value would therefore produce one name before the write and a different
        // one after it. trim(removeOpeningPHPTag(...)) is stable under repeated application, so the name is
        // the same whichever side of that rewrite it is asked for.
        $canonicalSource = trim(removeOpeningPHPTag((string) $source));
        return ICMS_CACHE_PATH."/".$functionName."_".substr(sha1($canonicalSource), 0, 12).".php";
    }

    /**
     * Write a generated wrapper to its content-addressed file, and clear away the files left behind by
     * earlier versions of the same procedure.
     *
     * Written to a temporary file and renamed into place, because rename is atomic: another request that is
     * including this file at the same moment sees either the old file or the complete new one, never a
     * half-written one. Concurrent writers of the SAME source write identical bytes to the same target, so
     * they cannot conflict with each other either.
     *
     * @param string $procedure on_before_save, on_after_save, on_delete or custom_edit_check
     * @param string $filename Full path to the cache file to write
     * @param string $code The generated wrapper
     * @return bool Whether the wrapper is now on disk
     */
    protected function write_procedure_cache_file($procedure, $filename, $code) {
        $temporaryFile = $filename.'.'.getmypid().'.tmp';
        if(false === file_put_contents($temporaryFile, $code)) {
            return false;
        }
        if(!rename($temporaryFile, $filename)) {
            @unlink($temporaryFile);
            return false;
        }
        $this->clear_procedure_cache_files($procedure, $filename);
        return true;
    }

    /**
     * Remove the cache files of previous versions of a procedure, so the folder does not accumulate one
     * file per edit forever.
     * @param string $procedure on_before_save, on_after_save, on_delete or custom_edit_check
     * @param string $keepFilename Full path to the file to keep, or '' to remove every version
     * @return void
     */
    protected function clear_procedure_cache_files($procedure, $keepFilename = '') {
        $functionName = $this->{$procedure.'_function_name'};
        foreach((array) glob(ICMS_CACHE_PATH."/".$functionName."_*.php") as $existingFile) {
            if($existingFile !== $keepFilename) {
                @unlink($existingFile);
            }
        }
        // the fixed name this used before the cache became content-addressed
        $legacyFile = ICMS_CACHE_PATH."/".$functionName.".php";
        if(file_exists($legacyFile)) {
            @unlink($legacyFile);
        }
    }

    protected function on_before_save_filename() {
        return $this->procedure_cache_filename('on_before_save', $this->on_before_save);
    }

    protected function on_after_save_filename() {
        return $this->procedure_cache_filename('on_after_save', $this->on_after_save);
    }

    protected function on_delete_filename() {
        return $this->procedure_cache_filename('on_delete', $this->on_delete);
    }

    protected function custom_edit_check_filename() {
        return $this->procedure_cache_filename('custom_edit_check', $this->custom_edit_check);
    }

		public function on_before_save() {
				// this function exists only because otherwise xoops automatically converts \n (which is stored in the database) to <br />
				$value = $this->vars['on_before_save']['value'];
				$value = $value ? $value : "<?php\n";
				return $value;
		}

		public function on_after_save() {
				// this function exists only because otherwise xoops automatically converts \n (which is stored in the database) to <br />
				$value = $this->vars['on_after_save']['value'];
				$value = $value ? $value : "<?php\n";
				return $value;
		}

		public function on_delete() {
			// this function exists only because otherwise xoops automatically converts \n (which is stored in the database) to <br />
			$value = $this->vars['on_delete']['value'];
			$value = $value ? $value : "<?php\n";
			return $value;
		}

		public function custom_edit_check() {
				// this function exists only because otherwise xoops automatically converts \n (which is stored in the database) to <br />
				$value = $this->vars['custom_edit_check']['value'];
				$value = $value ? $value : "<?php\n";
				return $value;
		}

    private function cache_on_before_save_code() {
        if (strlen($this->on_before_save) > 0) {

						$this->on_before_save = removeOpeningPHPTag($this->on_before_save);

            $on_before_save_code = <<<EOF
<?php

function form_{$this->id_form}_on_before_save(\$entry_id, \$formulize_element_values, \$form_id, \$currentValues) {

    foreach(\$formulize_element_values as \$formulize_element_key=>\$formulize_element_value) {
        if(is_numeric(\$formulize_element_key)) {
            \$formulize_element_key = 'elementId'.\$formulize_element_key;
        }
        \${\$formulize_element_key} = \$formulize_element_value;
    }

{$this->on_before_save}

    	return get_defined_vars();  // this converts PHP variables back into an array
}

EOF;
            // todo: there is a way to validate php files on disk, so do that and report any syntax errors
            return $this->write_procedure_cache_file('on_before_save', $this->on_before_save_filename, $on_before_save_code);
        } else {
            $this->clear_procedure_cache_files('on_before_save');
            return true;
        }
    }

    private function cache_on_after_save_code() {
        if (strlen($this->on_after_save) > 0) {

						$this->on_after_save = removeOpeningPHPTag($this->on_after_save);

            $on_after_save_code = <<<EOF
<?php

function form_{$this->id_form}_on_after_save(\$entry_id, \$form_id, \$formulize_element_values, \$currentValues, \$newEntry) {

foreach(\$formulize_element_values as \$formulize_element_key=>\$formulize_element_value) {
    if(is_numeric(\$formulize_element_key)) {
        \$formulize_element_key = 'elementId'.\$formulize_element_key;
    }
    \${\$formulize_element_key} = \$formulize_element_value;
}

{$this->on_after_save}
}

EOF;
            // todo: there is a way to validate php files on disk, so do that and report any syntax errors
            return $this->write_procedure_cache_file('on_after_save', $this->on_after_save_filename, $on_after_save_code);
        } else {
            $this->clear_procedure_cache_files('on_after_save');
            return true;
        }
    }

    private function cache_on_delete_code() {
				if (strlen($this->on_delete) > 0) {

						$this->on_delete = removeOpeningPHPTag($this->on_delete);

						$on_delete_code = <<<EOF
<?php

function form_{$this->id_form}_on_delete(\$entry_id, \$formulize_element_values, \$form_id) {
	foreach(\$formulize_element_values as \$formulize_element_key=>\$formulize_element_value) {
			if(is_numeric(\$formulize_element_key)) {
					\$formulize_element_key = 'elementId'.\$formulize_element_key;
			}
			\${\$formulize_element_key} = \$formulize_element_value;
	}

{$this->on_delete}

	return get_defined_vars();  // this converts PHP variables back into an array
}

EOF;
						// todo: there is a way to validate php files on disk, so do that and report any syntax errors
						return $this->write_procedure_cache_file('on_delete', $this->on_delete_filename, $on_delete_code);
				} else {
						$this->clear_procedure_cache_files('on_delete');
						return true;
				}
		}


    private function cache_custom_edit_check_code() {
        if (strlen($this->custom_edit_check) > 0) {

						$this->custom_edit_check = removeOpeningPHPTag($this->custom_edit_check);

            $custom_edit_check_code = <<<EOF
<?php

function form_{$this->id_form}_custom_edit_check(\$form_id,\$entry_id,\$user_id, \$allow_editing) {
{$this->custom_edit_check}
return \$allow_editing; // this will pass the result of the custom operation into the correct variable slot.
}

EOF;
            // todo: there is a way to validate php files on disk, so do that and report any syntax errors
            return $this->write_procedure_cache_file('custom_edit_check', $this->custom_edit_check_filename, $custom_edit_check_code);
        } else {
            $this->clear_procedure_cache_files('custom_edit_check');
            return true;
        }
    }

    /**
     * Run the form's before-save procedure, if it has one
     *
     * @param int|string $entry_id The entry being saved, or 'new'
     * @param array $element_values The values being saved, keyed by element handle
     * @param array|null $otherValues For a form with Other options, the text in each Other box, keyed by element handle, as it will be
     * saved. The procedure gets it as $otherValues, and what it sets there is returned with the values, under 'otherValues'. Null for a
     * form with no Other options, and then the procedure doesn't get it.
     * @param array $currentOtherValues The text in each Other box before this save, which the procedure gets as $currentValues['otherValues']
     * @return array The values to save, or false if the procedure stopped the save, and the entry's values as they are in the database
     */
    public function onBeforeSave($entry_id, $element_values, $otherValues = null, $currentOtherValues = array()) {

        // get all the values of fields from the existing entry
        $existingValues = array();

        if(is_numeric($entry_id)) {
            global $xoopsDB;
            $sql = "SELECT * FROM ".$xoopsDB->prefix('formulize_'.$this->getVar('form_handle'))." WHERE entry_id = ".intval($entry_id);
            if($res = $xoopsDB->query($sql)) {
                foreach($xoopsDB->fetchArray($res) as $handle=>$value) {
										$value = correctStringIntFloatTypes($value);
                    $existingValues[$handle] = $value;
                    if(!array_key_exists($handle, $element_values)) { // if this element is not set for writing, then set the current value so we have it available in the function
                        $element_values[$handle] = $value;
                    }
                }
            }
        }

        // if there is any code to run before saving, include it (write if necessary), and run the function
        if (strlen($this->on_before_save) > 0 and (file_exists($this->on_before_save_filename) or $this->cache_on_before_save_code())) {
            include_once $this->on_before_save_filename;

            // the procedure turns each value into a variable, so the Other text arrives as $otherValues, and get_defined_vars() returns it
            $procedureValues = $element_values;
            $procedureCurrentValues = $existingValues;
            if($otherValues !== null) {
                $procedureValues['otherValues'] = $otherValues;
                $procedureCurrentValues['otherValues'] = $currentOtherValues;
            }
            $element_values = call_user_func($this->on_before_save_function_name, $entry_id, $procedureValues, $this->getVar('id_form'), $procedureCurrentValues);

						if($element_values === false) { return array(false, $existingValues); } // user aborted save

            // if a numeric element handle had a value set, then by convention it needs the prefix elementId before the number so we can handle it here and make it a numeric array key again
            foreach($element_values as $key=>$value) {
                if(substr($key, 0, 9)=='elementId') {
                    unset($element_values[$key]);
                    $element_values[str_replace('elementId','',$key)] = $value;
                }
            }
        } elseif($otherValues !== null) {
            $element_values['otherValues'] = $otherValues; // no procedure, so the Other text goes back as it came
        }
        return array($element_values, $existingValues);
    }

    /**
     * Run the form's after-save procedure, if it has one
     *
     * @param int $entry_id The entry that was saved
     * @param array $element_values The values that were saved, keyed by element handle
     * @param array $existing_values The entry's values before the save
     * @param int|string $originalEntryId The entry id the save was asked for, which is 'new' for a new entry
     * @param array|null $otherValues For a form with Other options, the text in each Other box as it was saved, which the procedure gets
     * as $otherValues. Null for a form with no Other options.
     * @param array $currentOtherValues The text in each Other box before the save, which the procedure gets as $currentValues['otherValues']
     * @return void
     */
    public function onAfterSave($entry_id, $element_values, $existing_values, $originalEntryId, $otherValues = null, $currentOtherValues = array()) {
        // if there is any code to run after saving, include it (write if necessary), and run the function
        if (strlen($this->on_after_save) > 0 and (file_exists($this->on_after_save_filename) or $this->cache_on_after_save_code())) {
            include_once $this->on_after_save_filename;
            if($otherValues !== null) {
                $element_values['otherValues'] = $otherValues;
                $existing_values['otherValues'] = $currentOtherValues;
            }
            call_user_func($this->on_after_save_function_name, $entry_id, $this->getVar('id_form'), $element_values, $existing_values, ($originalEntryId == 'new'));
        }
    }

    public function onDeletePrep($entry_id) {
				$existingValues = array();

				// if there is any code to run before saving, store the contents of the deleted record
				if (is_numeric($entry_id) AND $entry_id AND strlen($this->on_delete) > 0 and (file_exists($this->on_delete_filename) or $this->cache_on_delete_code())) {
						// get all the values of fields from the existing entry
						global $xoopsDB;
						$sql = "SELECT * FROM ".$xoopsDB->prefix('formulize_'.$this->getVar('form_handle'))." WHERE entry_id = ".intval($entry_id);
						if($res = $xoopsDB->query($sql)) {
								foreach($xoopsDB->fetchArray($res) as $handle=>$value) {
										$existingValues[$handle] = $value;
								}
						}
				}

				$this->onDeleteExistingValues[$entry_id] = $existingValues;
		}

		public function onDelete($entry_id) {
				$existingValues = $this->onDeleteExistingValues[$entry_id];
				// if there is any code to run before saving, include it (write if necessary), and run the function
				if (is_numeric($entry_id) AND $entry_id AND strlen($this->on_delete) > 0 and (file_exists($this->on_delete_filename) or $this->cache_on_delete_code())) {
						include_once $this->on_delete_filename;
				$existingValues = call_user_func($this->on_delete_function_name, $entry_id, $existingValues, $this->getVar('id_form'));
				// if a numeric element handle had a value set, then by convention it needs the prefix elementId before the number so we can handle it here and make it a numeric array key again
				foreach($existingValues as $key=>$value) {
						if(substr($key, 0, 9)=='elementId') {
								unset($existingValues[$key]);
								$existingValues[str_replace('elementId','',$key)] = $value;
						}
				}
				}
				return $existingValues;
		}

    public function customEditCheck($form_id, $entry_id, $user_id, $allow_editing) {
        // if there is any code to run to check if editing is allowed, include it (write if necessary), and run the function
        if (strlen($this->custom_edit_check) > 0 and (file_exists($this->custom_edit_check_filename) or $this->cache_custom_edit_check_code())) {
            include_once $this->custom_edit_check_filename;
            // note that the custom code could create new values in the element_values array, so the caller must limit to valid field names
            $allow_editing =call_user_func($this->custom_edit_check_function_name,$form_id, $entry_id, $user_id,$allow_editing, $this->getVar('id_form'));
            return $allow_editing;
        }else{
            return $allow_editing; // return passed value if there is no code to check with.
        }
    }

    // returns only the parent screen, not the full screen object, since default might be a legacy form screen or a multipage screen
    public function default_form_screen() {
        $screen_handler = xoops_getmodulehandler('screen', 'formulize');
        return $screen_handler->get($this->getVar('defaultform'));
    }

    public function default_list_screen() {
        $screen_handler = xoops_getmodulehandler('listOfEntriesScreen', 'formulize');
        return $screen_handler->get($this->getVar('defaultlist'));
    }

    public function entry_count() {
			global $xoopsDB;
			$result = $xoopsDB->query("select count(*) as row_count from ".$xoopsDB->prefix("formulize_".$this->form_handle));
			if (false == $result) {
				error_log($xoopsDB->error());
			}
			list($count) = $xoopsDB->fetchRow($result);
			return $count;
    }

		public function user_count() {
			global $xoopsDB;
			$result = $xoopsDB->query("select count(distinct(creation_uid)) as user_count from ".$xoopsDB->prefix("formulize_".$this->form_handle));
			if (false == $result) {
				error_log($xoopsDB->error());
			}
			list($count) = $xoopsDB->fetchRow($result);
			return $count;
		}

		public function group_count() {
			global $xoopsDB;
			$result = $xoopsDB->query("select count(distinct(gperm_groupid)) as group_count from ".$xoopsDB->prefix("group_permission")." WHERE gperm_name = 'view_form' AND gperm_modid = ".getFormulizeModId()." AND gperm_itemid = ".$this->getVar('fid'));
			if (false == $result) {
					error_log($xoopsDB->error());
			}
			list($count) = $xoopsDB->fetchRow($result);
			return $count;
		}

		public function entry_created_last_week() {
			return $this->get_entry_metadata(7, 'created');
		}

		public function entry_created_last_month() {
			return $this->get_entry_metadata(30, 'created');
		}

		public function entry_created_last_year() {
			return $this->get_entry_metadata(365, 'created');
		}

		public function entry_updated_last_week() {
			return $this->get_entry_metadata(7, 'updated');
		}

		public function entry_updated_last_month() {
			return $this->get_entry_metadata(30, 'updated');
		}

		public function entry_updated_last_year() {
			return $this->get_entry_metadata(365, 'updated');
		}

		private function get_entry_metadata($windowInDays, $createdOrUpdated) {
			global $xoopsDB;
			$dateField = $createdOrUpdated == 'created' ? 'creation_datetime' : 'mod_datetime';
			$updateFilter = $createdOrUpdated == 'updated' ? ' AND creation_datetime != mod_datetime ' : '';
			$result = $xoopsDB->query("select count(distinct(entry_id)) as count from ".$xoopsDB->prefix("formulize_".$this->form_handle)." WHERE $dateField >= '".date('Y-m-d', strtotime("-".$windowInDays." days"))."' $updateFilter");
			if (false == $result) {
					error_log($xoopsDB->error());
			}
			list($count) = $xoopsDB->fetchRow($result);
			return $count;
		}

    function __get($name) {
        if (!isset($this->$name)) {
            if (method_exists($this, $name)) {
                $this->$name = $this->$name();
            } else {
                $this->$name = $this->getVar($name);
            }
        }
        return $this->$name;
    }

		/**
		 * Check if the form includes a subform element that points to the given subform id
		 * @param int subformId - the id number of a form that is acting as the subform in this case
		 * @return boolean Returns the element Id if there is one, or false depending if there is no subform element
		 */
		function hasSubformInterfaceForForm($subformId) {
			$element_handler = xoops_getmodulehandler('elements', 'formulize');
			$subformElementIds1 = array_keys($this->getVar('elementTypes'), 'subformFullForm');
			$subformElementIds2 = array_keys($this->getVar('elementTypes'), 'subformEditableRow');
			$subformElementIds3 = array_keys($this->getVar('elementTypes'), 'subformListings');
			$subformElementIds = array_merge($subformElementIds1, $subformElementIds2, $subformElementIds3);
			foreach($subformElementIds as $subformElementId) {
				if($subformElementObject = $element_handler->get($subformElementId)) {
					$ele_value = $subformElementObject->getVar('ele_value');
					if(is_array($ele_value) AND isset($ele_value[0]) AND $ele_value[0] == $subformId) {
						return $subformElementObject->getVar('ele_id');
					}
				}
			}
			return false;
		}

	/**
	 * Return whether this form is a system-managed ad hoc table form.
	 *
	 * @return bool True when lockedform equals FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED
	 */
	public function isSystemManagedForm() {
		return intval($this->getVar('lockedform')) === FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED;
	}

	/**
	 * Return whether this form is backed by the system users table.
	 *
	 * @return bool True when this is a system-managed form whose tableform points to the users table
	 */
	public function isSystemUsersTableForm() {
		global $xoopsDB;
		return $this->isSystemManagedForm() && $this->getVar('tableform') === $xoopsDB->prefix('users');
	}

	/**
	 * Return whether this form is backed by the system groups table.
	 *
	 * @return bool True when this is a system-managed form whose tableform points to the groups table
	 */
	public function isSystemGroupsTableForm() {
		global $xoopsDB;
		return $this->isSystemManagedForm() && $this->getVar('tableform') === $xoopsDB->prefix('groups');
	}

	/**
	 * Resolve the system user ID associated with a given entry.
	 *
	 * For the system users table form, entry_id IS the uid directly.
	 * For EAU forms, reads the uid from the formulize_user_account_uid_ element.
	 * Returns false if this form is neither — callers can use this to skip
	 * user-related processing entirely rather than treating it as "no user yet".
	 *
	 * @param int|string $entry_id  The entry ID, or 'new' for unsaved entries.
	 * @return int|false  The uid, 0 if the entry has no associated user yet,
	 *                    or false if this form does not represent system users.
	 */
	public function getSystemUserIdFromEntry($entry_id) {
		if ($this->isSystemUsersTableForm()) {
			return is_numeric($entry_id) ? intval($entry_id) : 0;
		}
		if (!$this->getVar('entries_are_users')) {
			return false;
		}
		$fid = intval($this->getVar('fid'));
		$dataHandler = new formulizeDataHandler($fid);
		$uid = $dataHandler->getElementValueInEntry($entry_id, 'formulize_user_account_uid_' . $fid);
		return $uid ? intval($uid) : 0;
	}

}

include_once XOOPS_ROOT_PATH . '/modules/formulize/class/adHocTableFormTrait.php';

#[AllowDynamicProperties]
class formulizeFormsHandler {
	use formulizeAdHocTableFormTrait;

	var $db;
	function __construct(&$db) {
		$this->db =& $db;
	}
	function &getInstance(&$db) {
		static $instance;
		if (!isset($instance)) {
			$instance = new formulizeFormsHandler($db);
		}
		return $instance;
	}
	function &create() {
		return new formulizeForm();
	}

	/**
	 * Take data representing a form's properties, and convert any handle/id refs
	 * Presumption is that this is being done after all the dependencies exist in the database!
	 * @param array $formData An associative array of form data, following the form object structure
	 * @param string $direction 'import' to convert handles to numeric ids, 'export' to convert numeric ids to handles
	 * @return array The modified $formData with numeric dependencies converted to handles
	 */
	private function convertDependencies($formData, $direction) {
		// convert pi, defaultform, and defaultlist to handles
		if($direction != 'import' AND $direction != 'export') {
			throw new Exception("Invalid direction passed to convertDependencies: ".$direction.".	Must be 'import' or 'export'.");
			return $formData; // might have exited with the exception, but we'll send this back anyway just in case
		}
		$elementHandler = xoops_getmodulehandler('elements', 'formulize');
		$screenHandler = xoops_getmodulehandler('screen', 'formulize');
		if(isset($formData['pi']) AND (($direction == 'import' AND !is_numeric($formData['pi'])) OR ($direction == 'export' AND is_numeric($formData['pi'])))) {
			if($piElement = $elementHandler->get($formData['pi'])) {
				$formData['pi'] = $direction == 'import' ? $piElement->getVar('ele_id') : $piElement->getVar('ele_handle');
			}
		}
		if(isset($formData['defaultform']) AND (($direction == 'import' AND !is_numeric($formData['defaultform'])) OR ($direction == 'export' AND is_numeric($formData['defaultform'])))) {
			if($defaultFormScreen = $screenHandler->get($formData['defaultform'])) {
				$formData['defaultform'] = $direction == 'import' ? $defaultFormScreen->getVar('sid') : $defaultFormScreen->getVar('screen_handle');
			}
		}
		if(isset($formData['defaultlist']) AND (($direction == 'import' AND !is_numeric($formData['defaultlist'])) OR ($direction == 'export' AND is_numeric($formData['defaultlist'])))) {
			if($defaultListScreen = $screenHandler->get($formData['defaultlist'])) {
				$formData['defaultlist'] = $direction == 'import' ? $defaultListScreen->getVar('sid') : $defaultListScreen->getVar('screen_handle');
			}
		}
		return $formData;
	}

	/**
	 * Take data representing a form's properties, and convert any handle refs to numeric ids
	 * Presumption is that this is being done after all the dependencies exist in the database!
	 * @param array $formData An associative array of form data, following the form object structure
	 * @return array The modified $formData with numeric dependencies converted to handles
	 */
	public function convertDependenciesForImport($formData) {
		return $this->convertDependencies($formData, 'import');
	}

	/**
	 * Take data representing a form's properties, and convert any numeric dependencies to handles
	 * @param array $formData An associative array of form data, following the form object structure
	 * @return array The modified $formData with numeric dependencies converted to handles
	 */
	public function convertDependenciesForExport($formData) {
		return $this->convertDependencies($formData, 'export');
	}

	function get($form_id_or_handle,$includeAllElements=false,$refreshCache=false) {
		// this is cheap...we're caching form objects potentially twice because of a possible difference in whether we want all objects included or not.  This could be handled much better.  Maybe iterators could go over the object to return all elements, or all visible elements, or all kinds of other much more elegant stuff.
		static $cachedForms = array();
		if(!$refreshCache AND isset($cachedForms[$form_id_or_handle][$includeAllElements])) { return $cachedForms[$form_id_or_handle][$includeAllElements]; }
		if($form_id_or_handle) {
			$candidateFormObject = new formulizeForm($form_id_or_handle,$includeAllElements);
			// invalid form id or handle will return a form object with no id set, so validate that what we got back is the right object
			if((is_numeric($form_id_or_handle) AND $candidateFormObject->getVar('fid') == $form_id_or_handle) OR (!is_numeric($form_id_or_handle) AND $candidateFormObject->getVar('form_handle') == $form_id_or_handle)) {
				$cachedForms[$form_id_or_handle][$includeAllElements] = $candidateFormObject;
				return $cachedForms[$form_id_or_handle][$includeAllElements];
			}
		}
		return false;
	}

	function getByHandle($formHandle) {
		return $this->get($formHandle);
	}

	function getAllFormTitles($formIds=array(), $includeTableForms=false) {
		$formLimitClause = $formIds ? " id_form IN (".implode(",",array_filter($formIds, 'is_numeric')).") " : "";
		$excludeTableFormsClause = $includeTableForms == false ? " tableform = '' " : "";
		$excludeTableFormsClause = ($formLimitClause AND $excludeTableFormsClause) ? " AND $excludeTableFormsClause " : $excludeTableFormsClause;
		$whereClause = ($formLimitClause OR $excludeTableFormsClause) ? " WHERE $formLimitClause $excludeTableFormsClause " : "";
		$allFidsQuery = "SELECT id_form, form_title FROM " . $this->db->prefix("formulize_id") . " AS i $whereClause ORDER BY form_title";
		$allFidsRes = $this->db->query($allFidsQuery);
		$foundForms = array();
		while($allFidsArray = $this->db->fetchArray($allFidsRes)) {
			$foundForms[$allFidsArray['id_form']] = $allFidsArray['form_title'];
		}
		return $foundForms;
	}

	/**
	 * Return all form objects, optionally filtered.
	 *
	 * @param bool  $includeAllElements True to load all element objects for each form
	 * @param int[] $formIds            Restrict to these form IDs (empty = all)
	 * @param bool  $includeTableForms  Include forms backed by an external table (default true)
	 * @param bool  $includeAdHocForms  Include system-managed ad hoc table forms (default false)
	 * @return formulizeForm[] Array of form objects keyed by form ID
	 */
	function getAllForms($includeAllElements=false, $formIds=array(), $includeTableForms=true, $includeAdHocForms=false) {
		$conditions = array();
		if ($formIds) {
			$conditions[] = "id_form IN (" . implode(",", array_filter($formIds, 'is_numeric')) . ")";
		}
		if ($includeTableForms == false) {
			$conditions[] = "tableform = ''";
		}
		if ($includeAdHocForms == false) {
			$conditions[] = "(lockedform IS NULL OR lockedform != " . FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED . ")";
		}
		$whereClause = count($conditions) > 0 ? " WHERE " . implode(" AND ", $conditions) : "";
		$allFidsQuery = "SELECT id_form FROM " . $this->db->prefix("formulize_id") . " AS i $whereClause ORDER BY form_title";
		$allFidsRes = $this->db->query($allFidsQuery);
		$foundFormObjects = array();
		while($allFidsArray = $this->db->fetchArray($allFidsRes)) {
			// leave out a form that someone has deleted since the ids were read
			if($formObject = $this->get($allFidsArray['id_form'],$includeAllElements)) {
				$foundFormObjects[$allFidsArray['id_form']] = $formObject;
			}
		}
		return $foundFormObjects;
	}

	// accepts a framework object or frid
	function getFormsByFramework($framework_Object_or_Frid) {
		if(is_object($framework_Object_or_Frid)) {
			if(get_class($framework_Object_or_Frid) == "formulizeFramework") {
				$frameworkObject = $framework_Object_or_Frid;
			} else {
				return false;
			}
		} elseif(is_numeric($framework_Object_or_Frid)) {
			include_once XOOPS_ROOT_PATH . "/modules/formulize/class/frameworks.php";
			$frameworkObject = new formulizeFramework($frid);
		} else {
			return false;
		}
		$fids = array();
		foreach($frameworkObject->getVar('fids') as $thisFid) {
			$fids[] = $this->get($thisFid);
		}
		return $fids;
	}

	function getFormsByApplication($application_object_or_id, $returnIds=false) {
		if(is_numeric($application_object_or_id) AND $application_object_or_id > 0) {
			$application_handler = xoops_getmodulehandler('applications','formulize');
			$application_object_or_id = $application_handler->get($application_object_or_id);
		}
		$fids = array();
		if(is_object($application_object_or_id)) {
			if(get_class($application_object_or_id) == 'formulizeApplication') {
				$applicationObject = $application_object_or_id;
				foreach($applicationObject->getVar('forms') as $thisFid) {
					// when getting objects, leave out a form that someone has deleted since the ids were read
					if($form = $returnIds ? $thisFid : $this->get($thisFid)) {
						$fids[] = $form;
					}
				}
			} else {
				return false;
			}
		} else {
			// no application specified, so get forms that do not belong to an application
			$sql = "SELECT id_form, form_title FROM ".$this->db->prefix("formulize_id")." as formtable WHERE (formtable.lockedform IS NULL OR formtable.lockedform != " . FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED . ") AND NOT EXISTS(SELECT 1 FROM ".$this->db->prefix("formulize_application_form_link")." as linktable WHERE linktable.fid=formtable.id_form AND linktable.appid > 0) ORDER BY formtable.form_title";
			if($res = $this->db->query($sql)) {
				$sortArray = array();
				while($array = $this->db->fetchArray($res)) {
					if($form = $returnIds ? $array['id_form'] : $this->get($array['id_form'])) {
						$fids[] = $form;
						$sortArray[] = trans($array['form_title']);
					}
				}
				array_multisort($sortArray, SORT_NATURAL, $fids);
			}
		}
		return $fids;
	}

	function insert(&$formObject, $force=false) {
		if( get_class($formObject) != 'formulizeForm'){
            return false;
        }
        if( !$formObject->isDirty() ){
            return true;
        }
        if( !$formObject->cleanVars() ){
            return false;
        }
				foreach( $formObject->cleanVars as $k=>$v ){
					${$k} = $v;
				}

				if($formObject->isNew() || empty($id_form)) {

					// some basic safetynets for new forms
					if($form_handle == "") {
						$formObject->setVar('form_handle', $form_title);
						$form_handle = $formObject->getVar('form_handle');
					}
					if($singular == "") {
						$formObject->setVar('singular', $formObject->getSingular());
						$singular = $formObject->getVar('singular');
					}
					if($plural == "") {
						$formObject->setVar('plural', $formObject->getPlural());
						$plural = $formObject->getVar('plural');
					}

					$sql = "INSERT INTO ".$this->db->prefix("formulize_id") . " (`form_title`, `singular`, `plural`, `singleentry`, `tableform`, ".
							"`form_handle`, `store_revisions`, `note`, `entry_description`, `usage_notes`, `data_conventions`, `send_digests`, `pi`, `entries_are_users`, `entries_are_users_conditions`, `entries_are_users_default_groups`, `entries_are_users_default_groups_element_links`, `entries_are_users_user_is_owner`, `entries_are_groups`, `group_categories`, `parent_perm_fid`) VALUES (".
							$this->db->quoteString($form_title).", ".
							$this->db->quoteString($singular).", ".
							$this->db->quoteString($plural).", ".
							$this->db->quoteString($single).", ".
							$this->db->quoteString($tableform).", ".
							$this->db->quoteString($form_handle).", ".
							intval($store_revisions).", ".
							$this->db->quoteString($note).", ".
							$this->db->quoteString($entry_description).", ".
							$this->db->quoteString($usage_notes).", ".
							$this->db->quoteString($data_conventions).", ".
							intval($send_digests).", ".
							intval($pi).", ".
							intval($entries_are_users).", ".
							$this->db->quoteString($entries_are_users_conditions).", ".
							$this->db->quoteString($entries_are_users_default_groups).", ".
							$this->db->quoteString($entries_are_users_default_groups_element_links).", ".
							intval($entries_are_users_user_is_owner).", ".
							intval($entries_are_groups).", ".
							$this->db->quoteString($group_categories).", ".
						intval($parent_perm_fid).")";
				} else {
					$sql = "UPDATE ".$this->db->prefix("formulize_id") . " SET".
							" `form_title` = ".$this->db->quoteString($form_title).
							", `singular` = ".$this->db->quoteString($singular).
							", `plural` = ".$this->db->quoteString($plural).
							", `singleentry` = ".$this->db->quoteString($single).
							", `headerlist` = ".$this->db->quoteString($headerlist).
							", `defaultform` = ".intval($defaultform).
							", `defaultlist` = ".intval($defaultlist).
							", `form_handle` = ".$this->db->quoteString($form_handle).
							", `store_revisions` = ".intval($store_revisions).
							", `note` = ".$this->db->quoteString($note).
							", `entry_description` = ".$this->db->quoteString($entry_description).
							", `usage_notes` = ".$this->db->quoteString($usage_notes).
							", `data_conventions` = ".$this->db->quoteString($data_conventions).
							", `send_digests` = ".intval($send_digests).
							", `pi` = ".intval($pi).
							", `entries_are_users` = ".intval($entries_are_users).
							", `entries_are_users_conditions` = ".$this->db->quoteString($entries_are_users_conditions).
							", `entries_are_users_default_groups` = ".$this->db->quoteString($entries_are_users_default_groups).
							", `entries_are_users_default_groups_element_links` = ".$this->db->quoteString($entries_are_users_default_groups_element_links).
							", `entries_are_users_user_is_owner` = ".intval($entries_are_users_user_is_owner).
							", `entries_are_groups` = ".intval($entries_are_groups).
							", `group_categories` = ".$this->db->quoteString($group_categories).
							", `parent_perm_fid` = ".intval($parent_perm_fid).
							" WHERE id_form = ".intval($id_form);
				}

				if (false != $force) {
						$result = $this->db->queryF($sql);
				} else{
						$result = $this->db->query($sql);
				}

				if( !$result ){
					throw new Exception("Could not save the form in the database. SQL: $sql. ".$this->db->error());
				}
				if( empty($id_form) ){
					$id_form = $this->db->getInsertId();
					$formObject->assignVar('id_form', $id_form);
					$formObject->assignVar('fid', $id_form);
					if(!$tableCreateRes = $this->createDataTable($id_form)) {
						throw new Exception("Could not create the data table for new form");
					}
					// create the default screens for this form
					$multiPageScreenHandler = xoops_getmodulehandler('multiPageScreen', 'formulize');
					$defaultFormScreen = $multiPageScreenHandler->create();
					$multiPageScreenHandler->setDefaultFormScreenVars($defaultFormScreen, $formObject);
					if(!$defaultFormScreenId = $multiPageScreenHandler->insert($defaultFormScreen, $force)) {
						throw new Exception("Could not create default form screen");
					}
					$listScreenHandler = xoops_getmodulehandler('listOfEntriesScreen', 'formulize');
					$screen = $listScreenHandler->create();
					$listScreenHandler->setDefaultListScreenVars($screen, $defaultFormScreenId, $formObject);
					if(!$defaultListScreenId = $listScreenHandler->insert($screen, $force)) {
						throw new Exception("Could not create default list screen");
					}
					$defaultScreensSQL = "UPDATE ".$this->db->prefix("formulize_id") . " SET".
							" `defaultform` = ".intval($defaultFormScreenId).
							", `defaultlist` = ".intval($defaultListScreenId).
							" WHERE id_form = ".intval($id_form);
					if (false != $force) {
							$result = $this->db->queryF($defaultScreensSQL);
					} else{
							$result = $this->db->query($defaultScreensSQL);
					}
					if( !$result ){
						throw new Exception("Could not set default screens for form. SQL: $defaultScreensSQL<br>".$this->db->error());
					}
					$formObject->setVar('defaultform', $defaultFormScreenId);
					$formObject->setVar('defaultlist', $defaultListScreenId);
				}

				// if the revision history flag was on, then create the revisions history table, if it doesn't exist already
				if($formObject->getVar('store_revisions') AND !$this->revisionsTableExists($formObject)) {
					if(!$this->createDataTable($id_form, revisionsTable: true)) { // 0 is the id of a form we're cloning
						throw new Exception("Could not create the revision history table for the form");
					}
				}

				// if entries_are_users is set, add the system elements to the form for user account fields
				if($formObject->getVar('entries_are_users')) {
					if(!$this->createUserAccountElements($formObject)) {
						throw new Exception("Could not create user account elements for form $id_form");
					}
				} else {
					$this->removeUserAccountElements($formObject);
				}

				// if entries_are_groups is set, add the group members element to the form
				if($formObject->getVar('entries_are_groups')) {
					if(!$this->createGroupMembersElement($formObject)) {
						throw new Exception("Could not create group members element for form $id_form");
					}
				} else {
					$this->removeGroupMembersElement($formObject);
				}

				$procedures = array(
					'on_before_save',
					'on_after_save',
					'on_delete',
					'custom_edit_check'
				);
				foreach($procedures as $procedure) {
					// Only a procedure set on this save is written. The form object reads its procedures from their
					// files when it is loaded, and the object is kept for the rest of the request, so one loaded before
					// something else rewrote a file - renaming one of the form's elements, say - would otherwise put the
					// file back the way it was whenever the form is saved for any other reason.
					if($formObject->isVarClean($procedure)) {
						continue;
					}
					$code = removeOpeningPHPTag(${$procedure}) != "" ? ${$procedure} : "";
					$fileName = $procedure."_".formulizeForm::sanitize_handle_name($form_handle).'.php';
					$filePath = XOOPS_ROOT_PATH . "/modules/formulize/code/" . $fileName;
					if($code) {
						formulize_writeCodeToFile($fileName, $code);
					} elseif(file_exists($filePath)) {
						unlink($filePath);
					}
				}

				return $id_form;
	}

	/**
	 * Get the user account element types, based on the classes defined for them
	 * @return array An array of element types for the user account elements
	 */
	/**
	 * Is the given user-account element type webmaster-only?
	 * Reads the $adminOnly property off the element type class. This is the single source of
	 * truth that drives both ele_display (webmaster-only visibility) at element creation and the
	 * server-side write guard in collectPendingUserVars().
	 * @param string $type e.g. 'userAccountStatus'
	 * @return bool
	 */
	function userAccountElementTypeIsAdminOnly($type) {
		static $cache = array();
		if(!isset($cache[$type])) {
			$cache[$type] = false;
			$file = XOOPS_ROOT_PATH.'/modules/formulize/class/'.$type.'Element.php';
			if(file_exists($file)) {
				require_once $file;
				$className = 'formulize'.$type.'Element'; // PHP class names are case-insensitive
				if(class_exists($className)) {
					$instance = new $className();
					$cache[$type] = !empty($instance->adminOnly);
				}
			}
		}
		return $cache[$type];
	}

	/**
	 * Should the given user-account element type be required when auto-created on a form?
	 *
	 * Single source of truth for the "is required" rule shared by entries-are-users forms
	 * (createUserAccountElements) and the system users/groups ad hoc table forms
	 * (createAdHocTableFormElements / syncAdHocTableFormElements). Only user-account element
	 * types are ever auto-required; all other types (group columns, plain columns, virtual
	 * fields) return false. Among user-account types, a fixed not-required set and any
	 * webmaster-only ($adminOnly) type are not required.
	 *
	 * @param string $type e.g. 'userAccountUsername'
	 * @return bool
	 */
	function userAccountElementTypeIsRequired($type) {
		if(strpos($type, 'userAccount') !== 0) {
			return false; // only user-account element types are auto-required
		}
		$notRequiredTypes = array('userAccountGroupMembership', 'userAccountPhone', 'userAccountEmail', 'userAccountRegistrationDate', 'userAccountLastLogin', 'userAccountMasquerade');
		if(in_array($type, $notRequiredTypes)) {
			return false;
		}
		// Webmaster-only fields are never required of the person filling in the form.
		if($this->userAccountElementTypeIsAdminOnly($type)) {
			return false;
		}
		return true;
	}

	/**
	 * Should the given user-account element type be kept off form screen pages (list/reference only)?
	 *
	 * The full name element is a convenience value (first + last) used in lists and for reference
	 * by other forms; it must never appear on an editable form page, where first name and last name
	 * are edited directly. Single source of truth shared by entries-are-users forms
	 * (createUserAccountElements) and the system users ad hoc table form (ensureUsersTableForm).
	 *
	 * @param string $type e.g. 'userAccountFullName'
	 * @return bool
	 */
	function userAccountElementTypeIsListOnly($type) {
		return $type === 'userAccountFullName';
	}

	function getUserAccountElementTypes() {
		static $userAccountElementTypes = array();
		if(empty($userAccountElementTypes)) {
			$userAccountClassFiles = glob(XOOPS_ROOT_PATH . "/modules/formulize/class/userAccount*Element.php");
			foreach($userAccountClassFiles as $classFile) {
				$className = str_replace(array(XOOPS_ROOT_PATH . "/modules/formulize/class/", "Element.php"), "", $classFile);
				$userAccountElementTypes[] = $className;
			}
			$order = array(
				'Uid',
				'FullName',
				'FirstName',
				'LastName',
				'Username',
				'Password',
				'Email',
				'Phone',
				'2FA',
				'NotificationMethod',
				'Timezone',
				'GroupMembership',
				'Status',
				'RegistrationDate',
				'LastLogin',
				'Masquerade',
			);
			// ensure the order is correct
			$orderedTypes = array();
			foreach($order as $type) {
				if(in_array('userAccount'.$type, $userAccountElementTypes)) {
					$orderedTypes[] = 'userAccount'.$type;
				}
			}
			$userAccountElementTypes = $orderedTypes;
		}
		return $userAccountElementTypes;
	}

	/**
	 * Get the group table element types, based on the classes defined for them
	 * @return array An array of element types for the group table elements
	 */
	function getGroupTableElementTypes() {
		static $groupTableElementTypes = array();
		if (empty($groupTableElementTypes)) {
			$groupTableClassFiles = glob(XOOPS_ROOT_PATH . "/modules/formulize/class/group*Element.php");
			foreach ($groupTableClassFiles as $classFile) {
				$className = str_replace(array(XOOPS_ROOT_PATH . "/modules/formulize/class/", "Element.php"), "", $classFile);
				$groupTableElementTypes[] = $className;
			}
			$order = array('Name', 'Description');
			$orderedTypes = array();
			foreach ($order as $type) {
				if (in_array('group' . $type, $groupTableElementTypes)) {
					$orderedTypes[] = 'group' . $type;
				}
			}
			$groupTableElementTypes = $orderedTypes;
		}
		return $groupTableElementTypes;
	}

	/**
	 * Remove user account system elements and related pages from the form
	 * @param object formObject - The object representation of the form we're working with.
	 * @return boolean Returns true if the elements were removed or did not exist, false if there was an error removing them.
	 */
	function removeUserAccountElements($formObject) {
		// get the element ids of the user account elements
		// remove from any screen pages of screens on this form where they exist
		// delete the elements themselves
		$userAccountElementTypes = $this->getUserAccountElementTypes();
		$userAccountElementIds = array();
		$userAccountHandles = array();
		foreach($userAccountElementTypes as $type) {
			$userAccountHandles[] = 'formulize_user_account_'.strtolower(str_replace('userAccount', '', $type)).'_'.$formObject->getVar('fid');
		}
		// do a substr match, in case something went wonky and there are multiple instances of the user account elements
		foreach($formObject->getVar('elementHandles') as $handle) {
			foreach($userAccountHandles as $i => $candidateHandle) {
				if(substr($handle, 0, strlen($candidateHandle)) == $candidateHandle) {
					if($elementObject = _getElementObject($handle)) {
						$userAccountElementIds[] = $elementObject->getVar('ele_id');
						unset($userAccountHandles[$i]); // remove from list so we don't keep checking for it
						break;
					}
				}
			}
		}
		if(!empty($userAccountElementIds)) {
			$screenHandler = xoops_getmodulehandler('multiPageScreen', 'formulize');
			$screenHandler->removeElementsFromScreens($userAccountElementIds, removeEmptyPages: true);
			// Do NOT drop the UID column from the data table — preserve it so that if entries-are-users
			// is re-enabled later the existing entry-to-user linkages are still intact.
			// now delete the elements themselves
			$sql = "DELETE FROM ".$this->db->prefix("formulize")." WHERE ele_id IN (".implode(",", $userAccountElementIds).") AND id_form = ".intval($formObject->getVar('fid'));
			$this->db->queryF($sql);
		}
	}

	/**
	 * Add user account system elements to the form, if they do not already exist
	 * Create the User Account page on the default form screen if necessary first
	 * Add user account elements to that page
	 * @param object formObject - The object representation of the form we're working with.
	 * @return boolean Returns true if the elements exist or were created, subordinate functions and methods will throw an exception if there was an error.
	 */
	function createUserAccountElements($formObject) {
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$userAccountElementTypes = $this->getUserAccountElementTypes();
		$userAccountElementTypes = array_reverse($userAccountElementTypes); // add in reverse order so they appear in the right order on the page

		// Determine if we have a default screen and find/create the User Account page
		$defaultFormSid = $formObject->getVar('defaultform');
		$screenObject = null;
		$userAccountPageNumber = null;
		$userAccountPageOrdinal = null;

		if($defaultFormSid) {
			$screenHandler = xoops_getmodulehandler('multiPageScreen', 'formulize');
			if($screenObject = $screenHandler->get($defaultFormSid)) {
				// get the page metadata, page numbers numbered from 1
				list($pages, $pageTitles, $pageConditions) = $screenHandler->traverseScreenPages($screenObject);
				foreach($pageTitles as $pageNumber => $pageTitle) {
					if(strstr($pageTitle, ']'._formulize_USER_ACCOUNT_EN.'[') !== false) {
						$userAccountPageNumber = $pageNumber;
						$userAccountPageOrdinal = $userAccountPageNumber - 1; // convert to zero-based ordinal
						break;
					}
				}
			}
		}

		$screenIdsAndPagesForAdding = array();
		foreach($userAccountElementTypes as $type) {
			$handle = 'formulize_user_account_'.strtolower(str_replace('userAccount', '', $type)).'_'.$formObject->getVar('fid');
			// if user account elements are not yet in the form, add them, and add to a newly created User Account page
			if(!in_array($handle, $formObject->getVar('elementHandles'))) {
				// Create User Account page if it doesn't exist yet and this is the first element being added
				if($screenObject && !$userAccountPageNumber && empty($screenIdsAndPagesForAdding)) {
					$newPages = $screenObject->getVar('pages');
					$newTitles = $screenObject->getVar('pagetitles');
					$newConditions = $screenObject->getVar('conditions');
					$newConditions = is_array($newConditions) ? $newConditions : array(array());
					$allFormConditions = $formObject->getVar('entries_are_users_conditions');
					$formConditions = (is_array($allFormConditions) && isset($allFormConditions[0])) ? $allFormConditions[0] : null;
					// Ensure conditions have proper structure (4 arrays for element, operator, term, match type)
					$conditionsForNewPage = ($formConditions && is_array($formConditions))
						? $formConditions
						: array(0 => array(), 1 => array(), 2 => array(), 3 => array());
					array_unshift($newPages, array()); // add a new empty page at the beginning
					array_unshift($newTitles, '[en]'._formulize_USER_ACCOUNT_EN.'[/en][fr]'._formulize_USER_ACCOUNT_FR.'[/fr]');
					array_unshift($newConditions, $conditionsForNewPage);
					$screenObject->setVar('pages', serialize($newPages)); // serialize ourselves, because screen handler insert method does not pass things through cleanVars, which would serialize for us
					$screenObject->setVar('pagetitles', serialize($newTitles));
					$screenObject->setVar('conditions', serialize($newConditions));
					$insertResult = $screenHandler->insert($screenObject, force: true);
					if($insertResult == false) {
						throw new Exception("Could not add User Account page to the screen \"".$screenObject->getVar('title')."\" (id: $defaultFormSid). Please contact info@formulize.org for assistance.");
					}
					$userAccountPageNumber = 1;
					$userAccountPageOrdinal = 0; // convert to zero-based ordinal
				}
				$elementObjectProperties = array(
					'ele_caption' => constant("_formulize_".strtoupper($type)),
					'ele_type' => $type,
					'ele_handle' => $handle,
					'ele_private' => 1,
					'ele_required' => $this->userAccountElementTypeIsRequired($type) ? 1 : 0,
					'fid' => $formObject->getVar('fid'),
					'ele_order' => figureOutOrder('top', 1.1, $formObject->getVar('fid')),
					'ele_display' => 1
				);
				// Webmaster-only fields (uid, registration/last login, status, group membership,
				// masquerade) are driven by the element class's $adminOnly property.
				// (userAccountElementTypeIsRequired already forces these to not-required above.)
				if($this->userAccountElementTypeIsAdminOnly($type)) {
					$elementObjectProperties['ele_display'] = ",".XOOPS_GROUP_ADMIN.",";
				}
				// List-only elements are created in the element set but never placed on a form screen page.
				if(!$this->userAccountElementTypeIsListOnly($type) && $userAccountPageNumber && empty($screenIdsAndPagesForAdding)) {
					$screenIdsAndPagesForAdding = array(
						$defaultFormSid => array($userAccountPageOrdinal)
					);
				}
				$screenIdsForThisElement = $this->userAccountElementTypeIsListOnly($type) ? array() : $screenIdsAndPagesForAdding;
				$userAccountElementObject = FormulizeHandler::upsertElementSchemaAndResources($elementObjectProperties, screenIdsAndPagesForAdding: $screenIdsForThisElement);
			}
		}
		if(!empty($screenIdsAndPagesForAdding)) {
			// we added at least one element, so reorder the elements within the new page, since they were created in reverse order to give them the proper order in the form (each going to the top, so last is on very top, but within the page they were added one at a time as they went so need to reverse them within the page now)
			$screenObject = $screenHandler->get($defaultFormSid); // re-get the object so it will have the latest data
			$pages = $screenObject->getVar('pages');
			$elementsOnPage = $pages[$userAccountPageOrdinal];
			$elementsOnPage = array_reverse($elementsOnPage);
			$pages[$userAccountPageOrdinal] = $elementsOnPage;
			$screenObject->setVar('pages', serialize($pages));
			$insertResult = $screenHandler->insert($screenObject, force: true);
			if($insertResult == false) {
				throw new Exception("Could not reorder elements on User Account page of the screen \"".$screenObject->getVar('title')."\" (id: $defaultFormSid). Please contact info	@formulize.org for assistance.");
			}
		} elseif($userAccountPageNumber && $screenObject) {
			$allFormConditions = $formObject->getVar('entries_are_users_conditions');
			$formConditions = (is_array($allFormConditions) && isset($allFormConditions[0])) ? $allFormConditions[0] : null;
			$currentConditions = $screenObject->getVar('conditions');
			$currentConditions = is_array($currentConditions) ? $currentConditions : array();

			// Get existing conditions for this page, or initialize empty structure
			$pageConditions = isset($currentConditions[$userAccountPageOrdinal]) && is_array($currentConditions[$userAccountPageOrdinal])
				? $currentConditions[$userAccountPageOrdinal]
				: array(0 => array(), 1 => array(), 2 => array(), 3 => array());

			// Merge form conditions into page conditions, avoiding duplicates
			if($formConditions && is_array($formConditions)) {
				// Ensure form conditions have all 4 arrays
				$formConditions = array_pad($formConditions, 4, array());

				// Iterate through each condition in form conditions
				if(isset($formConditions[0]) && is_array($formConditions[0])) {
					$conditionCount = count($formConditions[0]);

					for($i = 0; $i < $conditionCount; $i++) {
						$element = $formConditions[0][$i] ?? null;
						$operator = $formConditions[1][$i] ?? null;
						$term = $formConditions[2][$i] ?? null;
						$matchType = $formConditions[3][$i] ?? null;

						// Check if this condition already exists in page conditions
						$conditionExists = false;
						if(isset($pageConditions[0]) && is_array($pageConditions[0])) {
							$pageConditionCount = count($pageConditions[0]);

							for($j = 0; $j < $pageConditionCount; $j++) {
								if(($pageConditions[0][$j] ?? null) == $element &&
								   ($pageConditions[1][$j] ?? null) == $operator &&
								   ($pageConditions[2][$j] ?? null) == $term &&
								   ($pageConditions[3][$j] ?? null) == $matchType) {
									$conditionExists = true;
									break;
								}
							}
						}

						// If condition doesn't exist, add it
						if(!$conditionExists) {
							$pageConditions[0][] = $element;
							$pageConditions[1][] = $operator;
							$pageConditions[2][] = $term;
							$pageConditions[3][] = $matchType;
						}
					}
				}
			}

			$currentConditions[$userAccountPageOrdinal] = $pageConditions;
			$screenObject->setVar('conditions', serialize($currentConditions));
			$insertResult = $screenHandler->insert($screenObject, force: true);
			if($insertResult == false) {
				throw new Exception("Could not update conditions on User Account page of the screen \"".$screenObject->getVar('title')."\" (id: $defaultFormSid). Please contact info@formulize.org for assistance.");
			}
		}

		return true;
	}

	/**
	 * Add the eagGroupMembers system element to an entries-are-groups form, if it does not already exist.
	 * Adds to the first page of the default form screen.
	 * @param object $formObject The form to add the element to.
	 * @return bool True if the element exists or was created successfully.
	 */
	function createGroupMembersElement($formObject) {
		$fid    = intval($formObject->getVar('fid'));
		$handle = 'formulize_eag_group_members_' . $fid;

		// Query the database directly rather than the in-memory form object: insert() can be
		// called multiple times in one request (e.g. from syncTemplateGroupsForForm), and the
		// in-memory elementHandles is not updated after the first creation, so the stale cache
		// would pass this check and create a duplicate element on the second call.
		$checkResult = $this->db->query("SELECT ele_id FROM " . $this->db->prefix("formulize") . " WHERE ele_handle = '" . formulize_db_escape($handle) . "' AND id_form = $fid");
		if($checkResult && $this->db->fetchArray($checkResult)) {
			return true; // already present
		}

		$defaultFormSid = $formObject->getVar('defaultform');
		$screenIdsAndPagesForAdding = array();
		if($defaultFormSid) {
			$screenIdsAndPagesForAdding = array(intval($defaultFormSid) => array(0)); // ordinal 0 = first page
		}

		$elementObjectProperties = array(
			'ele_caption'  => _formulize_EAGGROUPMEMBERS,
			'ele_type'     => 'eagGroupMembers',
			'ele_handle'   => $handle,
			'ele_private'  => 1,
			'ele_required' => 0,
			'fid'          => $fid,
			'ele_order'    => figureOutOrder('bottom', 0, $fid),
			'ele_display'  => 1,
		);

		FormulizeHandler::upsertElementSchemaAndResources($elementObjectProperties, screenIdsAndPagesForAdding: $screenIdsAndPagesForAdding);
		return true;
	}

	/**
	 * Remove the eagGroupMembers system element from an entries-are-groups form if it exists.
	 * @param object $formObject The form to remove the element from.
	 * @return bool True always.
	 */
	function removeGroupMembersElement($formObject) {
		$fid    = intval($formObject->getVar('fid'));
		$handle = 'formulize_eag_group_members_' . $fid;
		$elementIds = array();
		foreach($formObject->getVar('elementHandles') as $h) {
			if(substr($h, 0, strlen($handle)) === $handle) {
				if($elementObject = _getElementObject($h)) {
					$elementIds[] = intval($elementObject->getVar('ele_id'));
				}
			}
		}
		if(!empty($elementIds)) {
			$screenHandler = xoops_getmodulehandler('multiPageScreen', 'formulize');
			$screenHandler->removeElementsFromScreens($elementIds, removeEmptyPages: false);
			$sql = "DELETE FROM " . $this->db->prefix("formulize") . " WHERE ele_id IN (" . implode(",", $elementIds) . ") AND id_form = $fid";
			$this->db->queryF($sql);
		}
		return true;
	}

	/**
	 * Associate entries in a form with user accounts
	 * @param int|string|object formIdentifier - The object representation of the form we're working with, or form handle or form id
	 * @param int|string|object elementIdentifier - The element id, handle or object of the element in the form that contains the values that correspond to user accounts. Metadata fields can be passed in.
	 * @param string userField - The field in the user table that the element corresponds with. Must be one of login_name, email, or uid
	 * @return boolean Returns true if the association was made, false if the parameters were invalid or there were no values found in the form. Throws exception if there was an error during processing.
	 */
	function associateExistingUsersWithFormEntries($formIdentifier, $elementIdentifier, $userField='uid') {

		// validate the form
		if(!is_a($formIdentifier, 'formulizeForm')) {
			$formObject = $this->get($formIdentifier);
			if(!$formObject) {
				return false;
			}
		} else {
			$formObject = $formIdentifier;
		}

		// validate that the form has a userAccountUid element
		if(!in_array('formulize_user_account_uid_'.$formObject->getVar('fid'), $formObject->getVar('elementHandles'))) {
			return false;
		}
		$dataHandler = new formulizeDataHandler($formObject->getVar('fid'));
		$alreadyLinkedEntryIds = $dataHandler->findAllEntriesWithValue('formulize_user_account_uid_'.$formObject->getVar('fid'), 0, operator: '>');
		if($alreadyLinkedEntryIds === false) {
			$alreadyLinkedEntryIds = array();
		}
		// validate the user field
		if(!in_array($userField, ['login_name', 'email', 'uid'])) {
			return false;
		}
		// validate the element, either a metadata field, or get the element handle from the object
		if(formulizeDataHandler::isMetadataField($elementIdentifier)) {
			$elementHandle = $elementIdentifier;
		} elseif($elementObject = _getElementObject($elementIdentifier)) {
			$elementHandle = $elementObject->getVar('ele_handle');
		} else {
			return false;
		}
		// get all the values for the element, and look up users and record their uid in the userAccountUid element in the form
		if($values = $dataHandler->findAllValuesForField($elementHandle)) {
			$member_handler = xoops_gethandler('member');
			foreach($values as $entryId => $value) {
				if(in_array($entryId, $alreadyLinkedEntryIds)) {
					continue;
				}
				$criteria = new Criteria($userField, formulize_db_escape($value));
				if($userObjects = $member_handler->getUsers($criteria)
					AND is_array($userObjects)
					AND count($userObjects) == 1
				) {
					$userObject = array_shift($userObjects);
					$userId = $userObject->getVar('uid');
					if(!$dataHandler->writeEntry($entryId, array(
						'formulize_user_account_uid_'.$formObject->getVar('fid') => $userId
					), forceUpdate: true)) {
						throw new Exception("Could not associate entry $entryId with user account $userId in form ".$formObject->getVar('form_handle'));
					}
					formulizeElementsHandler::processUserGroupMemberships($userId, $formObject->getVar('fid'), $entryId);
				}
			}
			return true;
		}
		return false;
	}

	/**
	 * Create EAU form entries for existing users that match a set of group inclusion/exclusion criteria.
	 *
	 * Builds the intersection of UIDs across all $includeGroupIds, subtracts any UIDs in
	 * $excludeGroupIds, skips UIDs already linked to an entry in the form, then creates a
	 * new entry for each remaining UID and runs derived-value/group-membership post-processing.
	 *
	 * @param formulizeForm|int|string $formObject      The form object, form ID, or form handle
	 * @param int|false                $proxyUserId     The user to record as entry creator: false = logged-in user,
	 *                                                  0 = the target user themselves, >0 = a specific user ID
	 * @param int[]                    $includeGroupIds UIDs must belong to all these groups (AND logic)
	 * @param int[]                    $excludeGroupIds UIDs in any of these groups are excluded
	 * @return int|false Number of entries created, or false if preconditions failed
	 */
	function createEntriesForExistingUsers($formObject, $proxyUserId, $includeGroupIds, $excludeGroupIds = array()) {

		if(!is_a($formObject, 'formulizeForm')) {
			$formObject = $this->get($formObject);
			if(!$formObject) return false;
		}

		$fid = $formObject->getVar('fid');
		$uidField = 'formulize_user_account_uid_'.$fid;

		if(!in_array($uidField, $formObject->getVar('elementHandles'))) {
			return false;
		}

		$includeGroupIds = array_map('intval', array_filter((array)$includeGroupIds));
		if(empty($includeGroupIds)) {
			return false;
		}

		// Build the intersection of UIDs across all include groups
		$member_handler = xoops_gethandler('member');
		$qualifiedUids = null;
		foreach($includeGroupIds as $gid) {
			$uidsInGroup = $member_handler->getUsersByGroup($gid); // returns array of uid integers
			$qualifiedUids = ($qualifiedUids === null) ? $uidsInGroup : array_intersect($qualifiedUids, $uidsInGroup);
			if(empty($qualifiedUids)) break;
		}

		if(empty($qualifiedUids)) return 0;

		// Subtract UIDs belonging to any exclude group
		$excludeGroupIds = array_map('intval', array_filter((array)$excludeGroupIds));
		foreach($excludeGroupIds as $gid) {
			$qualifiedUids = array_diff($qualifiedUids, $member_handler->getUsersByGroup($gid));
			if(empty($qualifiedUids)) break;
		}

		if(empty($qualifiedUids)) return 0;

		// Find UIDs that already have an entry in this form
		$formHandle = $formObject->getVar('form_handle');
		$sql = "SELECT `$uidField` FROM ".$this->db->prefix("formulize_".$formHandle)." WHERE `$uidField` > 0";
		$alreadyLinkedUids = array();
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchRow($result)) {
				$alreadyLinkedUids[] = intval($row[0]);
			}
		}

		$usersToCreate = array_unique(array_diff($qualifiedUids, $alreadyLinkedUids));
		if(empty($usersToCreate)) return 0;

		$count = 0;
		foreach($usersToCreate as $targetUid) {
			$targetUid = intval($targetUid);
			// false = "me" (no proxy, logged-in user used by default), 0 = "self" (target user), >0 = specific user
			if($proxyUserId === false) {
				$effectiveProxy = false;
			} elseif($proxyUserId > 0) {
				$effectiveProxy = $proxyUserId;
			} else {
				$effectiveProxy = $targetUid;
			}
			$newEntryId = formulize_writeEntry(array($uidField => $targetUid), 'new', 'replace', $effectiveProxy);
			if($newEntryId) {
				formulize_updateDerivedValues($newEntryId, $fid);
				formulizeElementsHandler::processUserGroupMemberships($targetUid, $fid, $newEntryId);
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Check if a form's Singular or Plural values have changed, and rename any screens and menu links involved if their titles match exactly the changed name
	 * @param object formObject - The object representation of the form we're working with. Will include the new names as the singular and plural.
	 * @param array originalFormNames - An array with three keys, singular, plural, form_handle, which contain the old names that potentially need replacing
	 * @return boolean|null Returns true if the singular or plural changed, null otherwise. Throws an exception if a rename fails.
	 */
	function renameFormResources($formObject, $originalFormNames) {
		$result = null;
		$namesNeedingReplacement = array();
		if($formObject->getPlural() != $originalFormNames['plural']) {
			$namesNeedingReplacement[$originalFormNames['plural']] = $formObject->getPlural();
			$result = true;
		}
		if($formObject->getSingular() != $originalFormNames['singular']) {
			$namesNeedingReplacement[$originalFormNames['singular']] = $formObject->getSingular();
			$result = true;
		}
		$screen_handler = xoops_getmodulehandler('screen', 'formulize');
		$screens = $screen_handler->getObjects(null,$formObject->getVar('fid'));
		$menuLinkScreenValues = array('fid='.$formObject->getVar('fid'));
		foreach($screens as $screen) {
			$menuLinkScreenValues[] = 'sid='.$screen->getVar('sid');
		}
		foreach($namesNeedingReplacement as $oldName => $newName) {
			$sql = "UPDATE ".$this->db->prefix('formulize_screen')." SET title = '".formulize_db_escape($newName)."' WHERE title = '".formulize_db_escape($oldName)."' AND fid = ".$formObject->getVar('fid');
			if(!$res = $this->db->query($sql)) {
				throw new Exception("Could not rename screens from '$oldName' to '$newName'. ".$this->db->error());
			}
			$sql = "UPDATE ".$this->db->prefix("formulize_menu_links")." SET link_text = '".formulize_db_escape($newName)."' WHERE link_text = '".formulize_db_escape($oldName)."' AND screen IN ('".implode("','",$menuLinkScreenValues)."')";
			if(!$res = $this->db->query($sql)) {
				throw new Exception("Could not rename menu links from '$oldName' to '$newName'. ".$this->db->error());
			}
		}
		if( $formObject->getVar( "form_handle" ) != $originalFormNames['form_handle'] ) {
			if(!$renameResult = $this->renameDataTable($originalFormNames['form_handle'], $formObject->getVar( "form_handle" ), $formObject)) {
				throw new Exception("Could not rename the data table in the database.");
			}
			// update code files with this form handle
			$events = array('on_before_save', 'on_after_save', 'on_delete', 'custom_edit_check');
			foreach($events as $event) {
				$oldFileName = XOOPS_ROOT_PATH.'/modules/formulize/code/'.$event.'_'.$originalFormNames['form_handle'].'.php';
				$newFileName = XOOPS_ROOT_PATH.'/modules/formulize/code/'.$event.'_'.$formObject->getVar( "form_handle" ).'.php';
				if(file_exists($oldFileName)) {
					rename($oldFileName, $newFileName);
				}
			}
		}
		return $result;
	}

	/**
	 * Gives the full name of a database table that a tableform points to. People can type the name with or without
	 * the site's table prefix, and tableforms store it with the prefix.
	 * @param string $tableName The table name as typed, such as 'groups' or 'mysite_groups'
	 * @return string The table name with the prefix, such as 'mysite_groups', or an empty string if no name was given
	 */
	function tableFormNameWithPrefix($tableName) {
		$tableName = trim($tableName);
		if($tableName === '') {
			return '';
		}
		$prefix = $this->db->prefix().'_';
		return strpos($tableName, $prefix) === 0 ? $tableName : $prefix.$tableName;
	}

	/**
	 * Gets the names of the columns in a database table that a tableform points to.
	 * @param string $tableName The full name of the table, with the prefix
	 * @return array|false The column names in order, or false if the table doesn't exist or has no columns
	 */
	function getTableFormColumns($tableName) {
		if(trim($tableName) === '') {
			return false;
		}
		$quotedTableName = "`".str_replace("`", "``", $tableName)."`";
		if(!$result = $this->db->query("SHOW COLUMNS FROM $quotedTableName")) {
			return false;
		}
		$columns = array();
		while($row = $this->db->fetchRow($result)) {
			$columns[] = $row[0];
		}
		return $columns ? $columns : false;
	}

	function createTableFormElements($targetTableName, $fid) {

		if(!$columns = $this->getTableFormColumns($targetTableName)) {
			return false;
		}
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$element_order = 0;
		foreach($columns as $column) {
			$element =& $element_handler->create();
			$element->setVar('ele_caption', str_replace("_", " ", $column));
			$element->setVar('ele_desc', "");
			$element->setVar('ele_colhead', "");
			$element->setVar('ele_required', 0);
			$element->setVar('ele_order', $element_order);
			$element_order = $element_order + 5;
			$element->setVar('ele_forcehidden', 0);
			$element->setVar('ele_uitext', "");
			$element->setVar('ele_value', array(0=>"", 1=>5, 2=>35, 3=>"")); // 0 is default, 1 is rows, 2 is cols, 3 is association to another element
			$element->setVar('id_form', $fid);
			$element->setVar('ele_private', 0);
			$element->setVar('ele_display', 1);
      $element->setVar('ele_disabled', 0);
			$element->setVar('ele_type', 'textarea');
			if( !$element_handler->insert($element) ){
				return false;
			}
			unset($element);
		}
		$handleUpdateSQL = "UPDATE ".$this->db->prefix("formulize")." SET ele_handle=ele_id WHERE id_form=".intval($fid);
    if(!$res = $this->db->query($handleUpdateSQL)) {
      throw new Exception("Could not synchronize handles with element ids for the '$targetTableName' form. ".$this->db->error());
    }
		return true;
	}

	// lock the form...set the lockedform flag to indicate that no further editing of this form is allowed
	function lockForm($fid) {
		$sql = "UPDATE ".$this->db->prefix("formulize_id") . " SET lockedform = 1 WHERE id_form = ". intval($fid);
		if(!$res = $this->db->queryF($sql)) {
			return false;
		} else {
			return true;
		}
	}

	/**
	 * Check whether an element handle is unique within a form.
	 *
	 * When $formIdentifier is provided and the form is a table form (has a tableform value),
	 * the metadata-field reserved-name check is skipped, since table forms map directly to
	 * existing DB columns that can share metadata field names.
	 *
	 * @param string                   $handle            The handle to validate
	 * @param int|string|object        $elementIdentifier Optional element ID/handle/object to exclude from the uniqueness check (the element being renamed)
	 * @param int|formulizeForm|null   $formIdentifier    Optional form ID or object used to determine table-form context
	 * @return bool True if the handle is available, false if already in use or reserved
	 */
	function isElementHandleUnique($handle, $elementIdentifier="", $formIdentifier=null) {
    $handle = formulizeElement::sanitize_handle_name($handle);
		$skipMetadataCheck = false;
		if ($formIdentifier) {
			$checkForm = is_object($formIdentifier) ? $formIdentifier : $this->get($formIdentifier);
			if ($checkForm && $checkForm->getVar('tableform')) {
				$skipMetadataCheck = true;
			}
		}
		if (!$skipMetadataCheck && isMetaDataField($handle)){
			return false; // don't allow reserved words that will be used in the main data extraction queries
		}
		xoops_getmodulehandler('elements', 'formulize'); // so its class is there to ask
		if (!$skipMetadataCheck && in_array($handle, formulizeElementsHandler::reservedHandleNames(), true)) {
			return false; // nor the names Formulize keeps for its own variables in the code that gets one for each handle
		}
		// validate element id, convert to element id if it was a handle or object
		if($elementIdentifier) {
			$elementObject = _getElementObject($elementIdentifier);
			if(!$elementObject) {
				throw new Exception("Could not load element object to verify uniqueness of handle");
			}
			$element_id = $elementObject->getVar('ele_id');
		}
		$element_id_condition = $element_id ? " AND ele_id != " . intval($element_id) : "";
		$sql = "SELECT count(ele_handle) FROM " . $this->db->prefix("formulize") . " WHERE ele_handle = '" . formulize_db_escape($handle) . "' $element_id_condition";
		if(!$res = $this->db->query($sql)) {
			throw new Exception("Could not verify uniqueness of handle '$handle'. ".$this->db->error());
		} else {
			$row = $this->db->fetchRow($res);
			if($row[0] == 0) { // zero rows found with that handle in this form
				return true;
			} else {
				return false;
			}
		}
	}

    	// check to see if a handle is unique (but exclude the given form if any from the query)
	function isFormHandleUnique($handle, $form_id=null) {
        $handle = formulizeForm::sanitize_handle_name($handle);
        $form_id_condition = $form_id ? " AND id_form != " . intval($form_id) : "";
		$sql = "SELECT count(form_handle) FROM " . $this->db->prefix("formulize_id") . " WHERE form_handle = '" . formulize_db_escape($handle)."' $form_id_condition";
		if(!$res = $this->db->query($sql)) {
			throw new Exception("Could not verify uniqueness of form handle '$handle'. ".$this->db->error());
		} else {
			$row = $this->db->fetchRow($res);
			if($row[0] == 0) { // zero rows found with that handle in this form
				return true;
			} else {
				return false;
			}
		}
	}

	/**
	 * Delete any associated data and resources for all elements in a form
	 * @param object formObject - The object representation of the form we're working with.
	 * @param string entryScope - 'all' to delete associated data and resources from all entries, an entry ID to delete from a single entry only
	 * @return boolean Returns true if all deletions succeeded, or false if the parameters were invalid. Throws an exception if a deletion fails.
	 */
	function deleteAssociatedDataAndResourcesForAllElements($formObject, $entryScope = null) {
		if($entryScope === 'null' || !is_a($formObject, 'formulizeForm')) {
			return false;
		}
		foreach($formObject->getVar('elements') as $elementId) {
			$elementObject = _getElementObject($elementId);
			$elementType = $elementObject->getVar('ele_type');
			if(file_exists(XOOPS_ROOT_PATH . "/modules/formulize/class/".$elementType."Element.php")) {
				$typeElementHandler = xoops_getmodulehandler($elementType.'Element', 'formulize');
			} else {
				$typeElementHandler = xoops_getmodulehandler('elements', 'formulize');
			}
			if($typeElementHandler->deleteAssociatedDataAndResources($elementObject, $entryScope) === false) {
				throw new Exception("Pre-delete processing for element ".$elementObject->getVar('ele_id')." for form ".$formObject->getVar('fid')." failed");
			}
		}
		return true;
	}

	function delete($fid) {
		if(is_object($fid)) {
			if(!get_class($fid) == "formulizeForm") {
				return false;
			}
			$formObject = $fid;
			$fid = $formObject->getVar('id_form');
		} elseif(!is_numeric($fid)) {
			return false;
		} elseif(!$formObject = $this->get($fid)) {
			return false;
		}
		$this->deleteAssociatedDataAndResourcesForAllElements($formObject, entryScope: 'all');
		$sql = "DELETE FROM ".$this->db->prefix("formulize_id")." WHERE id_form = $fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not delete form $fid. ".$this->db->error());
		}
		$sql = "DELETE FROM ".$this->db->prefix("formulize")." WHERE id_form = $fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not delete elements for form $fid. ".$this->db->error());
		}
		$sql = "DELETE FROM ".$this->db->prefix("formulize_framework_links"). " WHERE fl_form1_id = $fid OR fl_form2_id = $fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not delete relationship links for form $fid. ".$this->db->error());
		}
		// permissions: the rights groups have on the form (every Formulize permission is keyed by form id)...
		// deleteByModule would be tempting, but it ignores the item id unless a permission name is given too, and would delete every Formulize permission for every form
		$gperm_handler = xoops_gethandler('groupperm');
		$criteria = new CriteriaCompo();
		$criteria->add(new Criteria('gperm_modid', getFormulizeModId()), 'AND');
		$criteria->add(new Criteria('gperm_itemid', $fid), 'AND');
		if(!$gperm_handler->deleteAll($criteria)) {
			throw new Exception("Could not delete permissions for form $fid. ".$this->db->error());
		}
		// ...the groups each group's members can see entries from...
		$sql = "DELETE FROM ".$this->db->prefix("formulize_groupscope_settings")." WHERE fid = $fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not delete groupscope settings for form $fid. ".$this->db->error());
		}
		// ...the per-group filters on which entries each group can see...
		$sql = "DELETE FROM ".$this->db->prefix("formulize_group_filters")." WHERE fid = $fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not delete group filters for form $fid. ".$this->db->error());
		}
		// ...and inheritance. Inheriting forms hold their own copies of this form's permissions, so they keep those and are simply no longer tied to a form that does not exist (same as clearing the parent in formulizePermHandler::setPermissionParent)
		$sql = "UPDATE ".$this->db->prefix("formulize_id")." SET parent_perm_fid = 0 WHERE parent_perm_fid = $fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not detach the forms that inherit permissions from form $fid. ".$this->db->error());
		}
		// saved views of the form's entries
		$savedViews_handler = xoops_getmodulehandler('savedViews', 'formulize');
		if(!$savedViews_handler->deleteAllForForm($fid)) {
			throw new Exception("Could not delete saved views for form $fid");
		}
		// activity lists of the form's entries
		$activityLists_handler = xoops_getmodulehandler('activityLists', 'formulize');
		if(!$activityLists_handler->deleteAllForForm($fid)) {
			throw new Exception("Could not delete activity lists for form $fid. ".$this->db->error());
		}
		// advanced calculations on the form
		$advanced_calculation_handler = xoops_getmodulehandler('advancedCalculation', 'formulize');
		foreach((array) $advanced_calculation_handler->getList($fid) as $advancedCalculation) {
			if(!$advanced_calculation_handler->delete($advancedCalculation['acid'])) {
				throw new Exception("Could not delete advanced calculation ".intval($advancedCalculation['acid'])." for form $fid");
			}
		}
		// notification settings for the form (no handler for these, see include/setnot.php)
		$sql = "DELETE FROM ".$this->db->prefix("formulize_notification_conditions")." WHERE not_cons_fid = $fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not delete notification settings for form $fid. ".$this->db->error());
		}
		// deliberately kept: formulize_deletion_logs, which may be consulted in audits after the form is gone, and
		// formulize_digest_data, since digests are experimental and how they intersect with other features is unsettled.
		// formulize_entry_owner_groups is removed by dropDataTable() below.
		$sql = "SELECT sid, type, screen_handle FROM ".$this->db->prefix("formulize_screen")." WHERE fid=$fid";
		if($res = $this->db->query($sql)) {
			$application_handler = xoops_getmodulehandler('applications', 'formulize');
			$screen_handler = xoops_getmodulehandler('screen', 'formulize');
			while($array = $this->db->fetchArray($res)) {
				$sql = "DELETE FROM ".$this->db->prefix("formulize_screen_".strtolower($array['type']))." WHERE sid=".intval($array['sid']);
				if(!$this->db->query($sql)) {
					throw new Exception("Could not delete screen ".intval($array['sid'])." for form $fid. ".$this->db->error());
				}
				$application_handler->deleteMenuLinkByScreen("sid=".intval($array['sid']));
				$screen_handler->deleteTemplateFiles($array['sid']);
				if($array['type'] == 'multiPage') {
					xoops_getmodulehandler('multiPageScreen', 'formulize')->deleteTextFiles($array['screen_handle']);
				}
			}
			$sql = "DELETE FROM ".$this->db->prefix("formulize_screen")." WHERE fid=$fid";
			if(!$this->db->query($sql)) {
				throw new Exception("Could not delete screens for form $fid. ".$this->db->error());
			}
			$application_handler->deleteMenuLinkByScreen("fid=".intval($fid));
		}
		$sql = "DELETE FROM ".$this->db->prefix("formulize_application_form_link")." WHERE fid=$fid";
		if(!$this->db->query($sql)) {
			throw new Exception("Could not delete form $fid from its applications. ".$this->db->error());
		}
		return $this->dropDataTable($fid);
	}

	// this method figures out if the revisions history table for a form exists or not
	// variable passed in can be a form object, a form id or the text of the form handle itself, which is used as an override if you don't want to work with the object -- necessary when tables are being renamed!
	// if the module pref to always have revisions is turned on, make revisions table if it doesn't exist
	function revisionsTableExists($fid) {
		if(is_object($fid)) {
			if(!get_class($fid) == "formulizeForm") {
				return false;
			} else {
				$formObject = $fid;
				$form_handle = $formObject->getVar('form_handle');
			}
		} elseif(is_numeric($fid)) {
			$formObject = $this->get($fid);
			$form_handle = $formObject->getVar('form_handle');
		} else {
			$form_handle = $fid; // not fid, it's a form handle in this case
			$formObject = $this->get($form_handle);
		}
		$existingTables = array();
		if(count((array) $existingTables)==0) {
			$testsql = "SHOW TABLES LIKE '%_revisions'";
			$resultst = $this->db->queryF($testsql);
			while($table = $this->db->fetchRow($resultst)) {
				$existingTables[] = $table[0];
			}
		}
		$foundval = in_array($this->db->prefix("formulize_".$form_handle."_revisions"), $existingTables);
		if(!$foundval AND formulizeRevisionsForAllFormsIsOn()) {
			if(!$this->createDataTable($formObject->getVar('id_form'), revisionsTable: true)) {
				throw new Exception("Could not create the revision history table for form ".$formObject->getVar('id_form'));
			}
			$foundval = true;
		}
		return $foundval;
	}


	// create a data table for a form object (or form)
	// $fid can be an id or an object
	// Note that this method will add in fields for the elements in the form, if invoked as part of the 3.0 patch process, or when cloning forms.
	// if a map is provided, then we're cloning a form and the data types of the original elements will be preserved in the new form
	// revisionsTable is a flag used to indicate if we're creating the revisions copy of the form table or not
	function createDataTable($fid, $clonedForm=0, $map=array(), $revisionsTable=false) {
		if(is_numeric($fid)) {
			$formObject = $this->get($fid, true); // true forces all elements to be included, even ones that are not displayed right now
		} elseif(!get_class($fid) == "formulizeForm") {
			return false;
		} else {
			$formObject = $fid;
		}
		if($revisionsTable) {
			$revisionTableName = "_revisions";
			$clonedForm = $formObject->getVar('id_form'); // we need to clone the datatypes of the original table
		} else {
			$revisionTableName = "";
		}
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$clonedFormObject = $form_handler->get($clonedForm);
		$elementTypes = $formObject->getVar('elementTypes');
		// build SQL for new table
		$newTableSQL = "CREATE TABLE " . $this->db->prefix("formulize_" . $formObject->getVar('form_handle') . $revisionTableName) . " (";
		if($revisionsTable) {
			$newTableSQL .= "`revision_id` bigint(7) unsigned NOT NULL auto_increment,";
			$newTableSQL .= "`entry_id` int(7) unsigned NOT NULL,";
		} else {
			$newTableSQL .= "`entry_id` int(7) unsigned NOT NULL auto_increment,";
		}
		$newTableSQL .= "`creation_datetime` Datetime NULL default NULL, ";
		$newTableSQL .= "`mod_datetime` Datetime NULL default NULL, ";
		$newTableSQL .= "`creation_uid` int(7) default '0',";
		$newTableSQL .= "`mod_uid` int(7) default '0',";
		foreach($formObject->getVar('elementHandles') as $elementId=>$thisHandle) {
			$elementObject = _getElementObject($elementId);
			if(!$elementObject OR !$elementObject->hasData) { continue; } // skip elements that don't exist, and do not attempt to create certain types of fields since they don't live in the db!
			if(count((array)$map)>0 OR $revisionsTable) {
				// we're cloning with data, so base the new field's datatype on the original form's datatype for the corresponding field
				if(!isset($dataTypeMap)) {
					$dataTypeMap = array();
					$dataTypeSQL = "SHOW COLUMNS FROM " . $this->db->prefix("formulize_".$clonedFormObject->getVar('form_handle'));
					if($dataTypeRes = $this->db->queryF($dataTypeSQL)) {
						while($dataTypeArray = $this->db->fetchArray($dataTypeRes)) {
							$dataTypeMap[$dataTypeArray['Field']] = $dataTypeArray['Type'];
						}
					} else {
						throw new Exception("Could not get column datatype information for the source form. SQL: $dataTypeSQL. ".$this->db->error());
					}
				}
				if($revisionsTable) {
					// for revision tables, the handles will be exactly the same, so the lookup in the dataTypeMap is really easy
					$type_with_default = ("text" == $dataTypeMap[$thisHandle] ? "text" : $dataTypeMap[$thisHandle]." NULL default NULL");
					$newTableSQL .= "`$thisHandle` $type_with_default,";
					// for cloned forms, we have to look up the handle name in the map that was passed in, since element handles will have changed in the cloning process
				} else {
					$type_with_default = ("text" == $dataTypeMap[array_search($thisHandle, (array)$map)] ? "text" : $dataTypeMap[array_search($thisHandle, (array)$map)]." NULL default NULL");
					$newTableSQL .= "`$thisHandle` $type_with_default,";
				}
			} else {
				// STRONG ASSUMPTION IS WE'RE MAKING A NEW TABLE, WITH NO ELEMENTS
				// BUT WE HAVE A BASIC FALLBACK HERE IF THE FORM DOES HAVE ELEMENTS
				// default to text, except for date fields
				// we could do better here by looking at the element type and making more intelligent decisions
				// Works for PI elements added at the time of form creation, because they are only textboxes!
				if($elementTypes[$elementId] == "date") {
					$newTableSQL .= "`$thisHandle` date NULL default NULL,";
				} else {
					$newTableSQL .= "`$thisHandle` text,";
				}
			}
		}
		if($revisionsTable) {
			$newTableSQL .= "PRIMARY KEY (`revision_id`),";
			$newTableSQL .= "INDEX i_entry_id (entry_id),";
		} else {
			$newTableSQL .= "PRIMARY KEY (`entry_id`),";
		}
		$newTableSQL .= "INDEX i_creation_uid (creation_uid)";
		$newTableSQL .= ") ENGINE=InnoDB;";
		// make the table
		if(!$tableCreationRes = $this->db->queryF($newTableSQL)) {
			throw new Exception("Could not create the data table. SQL: $newTableSQL. ".$this->db->error());
		}
		return true;
	}

	// drop the data table
	// fid can be an id or object
	function dropDataTable($fid) {
		if(is_object($fid)) {
			if(!get_class($fid) == "formulizeForm") {
				return false;
			}
			$form_handle = $fid->getVar('form_handle');
			$fid = $fid->getVar('id_form');
		} elseif(!is_numeric($fid)) {
			return false;
		} else {
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$formObject = $form_handler->get($fid);
			$form_handle = $formObject->getVar('form_handle');
		}
		$dropSQL = "DROP TABLE " . $this->db->prefix("formulize_" . $form_handle);
		if(!$dropRes = $this->db->queryF($dropSQL)) {
			return false;
		}
		// remove the revisions table when the form is deleted, if it is present
		if($this->revisionsTableExists($fid)) {
			$dropSQL = "DROP TABLE " . $this->db->prefix("formulize_" . $form_handle."_revisions");
			if(!$dropRes = $this->db->queryF($dropSQL)) {
				throw new Exception("Could not remove the revisions table for form $fid. ".$this->db->error());
			}
		}
		// remove the entry owner groups info for that form
		$ownershipSQL = "DELETE FROM " . $this->db->prefix("formulize_entry_owner_groups") . " WHERE fid=$fid";
		if(!$ownershipSQLRes = $this->db->queryF($ownershipSQL)) {
			throw new Exception("Could not remove entry ownership data for form $fid. ".$this->db->error());
		}
		return true;
	}

    // this function checks if an element field exists on the form's datatable
    // $element can be numeric or an object
    // $elementHandle is an alternative handle that we're going to look for...necessary for when elements are cloned since the element object retrieved might have a different handle already from the one we're looking for
		// $revisionsTable indicates if we should look in revisions table or regular table
    function elementFieldMissing($element, $elementHandle="", $revisionsTable = false) {
        if(!$element = _getElementObject($element)) {
			return false;
		}
        if($element->hasData == false) {
            return false;
        }
				$revisionsTableSQL = $revisionsTable ? "_revisions" : "";
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($element->getVar('id_form'));
        $elementHandle = $elementHandle ? $elementHandle : $element->getVar('ele_handle'); // use the element's current handle, unless we passed in an alternate to validate
        $fieldStateSQL = "SHOW COLUMNS FROM " . $this->db->prefix("formulize_" . $formObject->getVar('form_handle')) .$revisionsTableSQL." LIKE '".formulize_db_escape($elementHandle)."'"; // note very odd use of LIKE as a clause of its own in SHOW statements, very strange, but that's what MySQL does
        if($fieldStateRes = $this->db->queryF($fieldStateSQL)) {
            if($this->db->getRowsNum($fieldStateRes)==0) {
                return true;
            }
        }
        return false;
    }

		// opposite of elementFieldMissing
		function elementFieldPresent($element, $elementHandle="", $revisionsTable = false) {
			$missing = $this->elementFieldMissing($element, $elementHandle, $revisionsTable);
			return $missing ? false : true;
		}


	// this function adds an element field to the data table
	// $element can be numeric or an object
	function insertElementField($element, $dataType) {
		if(!$element = _getElementObject($element)) {
			return false;
		}
    if($element->hasData) {
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$formObject = $form_handler->get($element->getVar('id_form'),false,true);
			$dataType = $dataType ? $dataType : "text";
			$type_with_default = ("text" == $dataType ? "text" : "$dataType NULL default NULL");
			if(!$this->elementFieldMissing($element)) {
				return true; // column already exists (e.g. preserved from a prior entries-are-users disable)
			}
			$insertFieldSQL = "ALTER TABLE " . $this->db->prefix("formulize_" . $formObject->getVar('form_handle')) . " ADD `" . $element->getVar('ele_handle') . "` $type_with_default";
			if(!$insertFieldRes = $this->db->queryF($insertFieldSQL)) {
				throw new Exception($this->db->error());
			}
			if($this->revisionsTableExists($element->getVar('id_form')) AND $this->elementFieldMissing($element, revisionsTable: true)) {
				$insertFieldSQL = "ALTER TABLE " . $this->db->prefix("formulize_" . $formObject->getVar('form_handle')."_revisions") . " ADD `" . $element->getVar('ele_handle') . "` $dataType NULL default NULL";
				if(!$insertFieldRes = $this->db->queryF($insertFieldSQL)) {
					throw new Exception("Could not add element ".$element->getVar('ele_handle')." to the revisions table for form ". $formObject->getVar('form_handle'));
				}
			}
			return true;
    } else {
      return false;
    }
	}

	// update the field name in the datatable.  $element can be an id or an object.
	// $newName can be used to override the current ele_handle value.  Introduced for handling the toggling of encryption on/off where we need to rename fields to something other than the ele_handle value.
	// $oldName is the field as it is named now. It is looked for among the table's actual fields as a handle would be
	// sanitized (see findDataTableColumn()), so a field still named with the capitals, hyphens or other characters a
	// handle had before handles lost them is found, and renamed to match, whatever spelling the caller has.
	// Nothing is done only when the field is already named exactly $newName, in case too, and no data type is given.
	// Throws an exception if the field cannot be found in the data table or the revisions table, or cannot be renamed.
	function updateField($element, $oldName, $dataType=false, $newName="") {
		if(!$element = _getElementObject($element)) {
			throw new Exception("Could not load element object to update field name");
		}
		if(!$element->hasData) {
			return true; // nothing in the data table belongs to this element
		}

		$newName = formulizeElement::sanitize_handle_name($newName ? $newName : $element->getVar('ele_handle'));

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($element->getVar('id_form'));

		// Every table is checked before any is changed, so a field missing from one of them stops the update with both
		// left as they were. A revisions table without the field is already broken - saving a revision copies every
		// field of the data table by name - and that is for a person to look into, not for an update to cover over.
		$fields = array(); // table => the field as it is there now
		foreach($this->entryTables($formObject) as $table) {
			if(!$fields[$table] = $this->findDataTableColumn($this->dataTableColumns($table), $oldName, $table)) {
				throw new Exception("Could not find the field $oldName in $table");
			}
		}

		foreach($fields as $table => $column) {
			if($column['Field'] === $newName AND !$dataType) {
				continue;
			}
			// with no data type asked for, the field keeps the one it has, along with whether it can be null and what
			// its default is, which giving the type alone would lose
			$definition = $dataType ? $dataType : $this->dataTableColumnDefinition($column);
			if(!$this->db->queryF("ALTER TABLE `$table` CHANGE `" . $column['Field'] . "` `$newName` $definition")) {
				throw new Exception("Could not update field " . $column['Field'] . " to $newName in $table: " . $this->db->error());
			}
		}
		return true;
	}

	/**
	 * The tables that hold a form's entries: its data table, and its revisions table when it has one.
	 * The revisions table is checked for directly rather than through revisionsTableExists(), because that creates the
	 * table when revisions are on for every form. Working on the fields of the tables that are there should not create
	 * one as a side effect: one created now would have nothing to work on, and a failure to create it would stop the work.
	 * @param object $formObject The form
	 * @return array The prefixed table names, the data table first
	 */
	public function entryTables($formObject) {
		$tables = array($this->db->prefix("formulize_" . $formObject->getVar('form_handle')));
		$revisionsTable = $this->db->prefix("formulize_" . $formObject->getVar('form_handle') . "_revisions");
		$revisionsRes = $this->db->queryF("SHOW TABLES LIKE " . $this->db->quoteString($revisionsTable));
		if($revisionsRes AND $this->db->getRowsNum($revisionsRes) > 0) {
			$tables[] = $revisionsTable;
		}
		return $tables;
	}

	/**
	 * Make sure an element's field is there to follow its handle, before the handle is changed.
	 *
	 * The handle is saved, and everything that names it rewritten, before updateField() renames the field: the admin
	 * saves the element's names in one request and its field in another, and the MCP tools rename references first.
	 * So a field updateField() cannot find has to be caught here, or the element ends up named for a field that is still
	 * called by its old handle, and its values disappear everywhere. The field can be under either name, since an update
	 * patch may move the field before it changes the handle.
	 *
	 * @param object $element The element, as it is stored now.
	 * @param string $oldName The handle it has now.
	 * @param string $newName The handle it is to have.
	 * @return void
	 * @throws Exception If the data table or the revisions table has no field for the element, so that the handle is not changed.
	 */
	public function confirmFieldCanFollowHandle($element, $oldName, $newName) {
		if(!$element->hasData) {
			return; // nothing in the data table belongs to this element
		}
		if(!$formObject = $this->get($element->getVar('id_form')) OR $formObject->getVar('tableform')) {
			return; // a table form's elements are fields of a table Formulize does not manage
		}
		foreach($this->entryTables($formObject) as $table) {
			$columns = $this->dataTableColumns($table);
			if(!$this->findDataTableColumn($columns, $oldName, $table) AND !$this->findDataTableColumn($columns, $newName, $table)) {
				throw new Exception("The handle '$oldName' was not changed to '$newName', because $table has no field for that element. Every element that stores data needs a field in its form's data table, and in the form's revisions table too when it has one. The table needs to be repaired before the handle can be changed. Please contact info@formulize.org for assistance.");
			}
		}
	}

	/**
	 * Put a field's values into a new field, encrypting or decrypting them on the way, and drop the old field.
	 * Used by formulizeDataHandler::toggleEncryption() on every table that holds the form's entries, so the revisions
	 * table keeps the same fields as the data table - saving a revision copies every field of the data table into it by
	 * name - and the history of a field is encrypted along with its current values.
	 * @param string $table The prefixed table name
	 * @param string $fromField The field the values are in now
	 * @param string $toField The field to put them in, which must not exist yet
	 * @param bool $encrypt True to encrypt the values, into a blob field. False to decrypt them, into a text field.
	 * @return bool Whether every step worked
	 */
	public function moveFieldValuesThroughEncryption($table, $fromField, $toField, $encrypt) {
		$typeWithDefault = $encrypt ? "blob NULL default NULL" : "text";
		$aesFunction = $encrypt ? "AES_ENCRYPT" : "AES_DECRYPT";
		if(!$this->db->queryF("ALTER TABLE `$table` ADD `$toField` $typeWithDefault")) {
			return false;
		}
		if(!$this->db->queryF("UPDATE `$table` SET `$toField` = $aesFunction(`$fromField`, " . formulize_aesKeySQL() . ")")) {
			return false;
		}
		return $this->db->queryF("ALTER TABLE `$table` DROP `$fromField`") ? true : false;
	}

	/**
	 * The fields of a table, as SHOW COLUMNS describes them, keyed by their exact names.
	 * Read in full rather than with SHOW COLUMNS ... LIKE, because the underscores every handle is full of are
	 * single character wildcards in a LIKE pattern.
	 * @param string $table The prefixed table name
	 * @return array field name => the SHOW COLUMNS row for it
	 */
	protected function dataTableColumns($table) {
		// a table that cannot be read must not look like one without the field, or a rename would be skipped as done
		if(!$res = $this->db->queryF("SHOW COLUMNS FROM `$table`")) {
			throw new Exception("Could not read the fields of $table: " . $this->db->error());
		}
		$columns = array();
		while($row = $this->db->fetchArray($res)) {
			$columns[$row['Field']] = $row;
		}
		return $columns;
	}

	/**
	 * Find the field a name refers to: the field with exactly that name, or else the one field whose name sanitizes
	 * to the same handle. That covers every spelling a handle has had before it was sanitized the way it is now -
	 * capitals, hyphens, and in the oldest handles spaces and other characters.
	 * @param array $columns The table's fields, from dataTableColumns()
	 * @param string $name The name to look for
	 * @param string $table The table, for the message if the name is ambiguous
	 * @return array|false The SHOW COLUMNS row for the field, or false if there is none
	 */
	protected function findDataTableColumn($columns, $name, $table) {
		if(isset($columns[$name])) {
			return $columns[$name];
		}
		$matches = array();
		foreach($columns as $field => $column) {
			if(formulizeElement::sanitize_handle_name($field) === formulizeElement::sanitize_handle_name($name)) {
				$matches[] = $column;
			}
		}
		if(count($matches) > 1) {
			throw new Exception("$table has more than one field that could be $name; they must be reconciled by hand.");
		}
		return $matches ? $matches[0] : false;
	}

	/**
	 * The definition to give a field when renaming it without changing it otherwise: its type, whether it can be
	 * null, and its default.
	 * @param array $column The SHOW COLUMNS row for the field
	 * @return string
	 */
	protected function dataTableColumnDefinition($column) {
		$definition = $column['Type'];
		$definition .= ($column['Null'] == 'YES') ? ' NULL' : ' NOT NULL';
		if($column['Default'] !== null) {
			$definition .= ' DEFAULT ' . $this->db->quoteString($column['Default']);
		}
		return $definition;
	}

	// this function deletes an element field from the data table
	// $id can be numeric or an object
	function deleteElementField($element) {
		if(!$element = _getElementObject($element)) {
			return false;
		}
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($element->getVar('id_form'),false,true);
		$deleteFieldSQL = "ALTER TABLE " . $this->db->prefix("formulize_" . $formObject->getVar('form_handle')) . " DROP `" . $element->getVar('ele_handle') . "`";
		if(!$deleteFieldRes = $this->db->queryF($deleteFieldSQL)) {
			return false;
		}
		if($this->revisionsTableExists($element->getVar('id_form')) AND $this->elementFieldPresent($element, revisionsTable: true)) {
			$deleteFieldSQL = "ALTER TABLE " . $this->db->prefix("formulize_" . $formObject->getVar('form_handle')."_revisions") . " DROP `" . $element->getVar('ele_handle') . "`";
			if(!$deleteFieldRes = $this->db->queryF($deleteFieldSQL)) {
				throw new Exception("Could not remove element ".$element->getVar('ele_handle')." from the revisions table for form ". $formObject->getVar('form_handle').". ".$this->db->error());
			}
		}
		return true;
	}

	// this function updates the per group filter settings for a form
	// $filterSettings should be an array that has keys for groups, and then an array of all the filter settings (which will be an array of three other arrays, one for elements, one for ops and one for terms, all in synch)
	function setPerGroupFilters($filterSettings, $fid) {
		if(!is_numeric($fid) OR !is_array($filterSettings)) {
			return false;
		}
		// loop through the settings and make a query to check for what exists and needs updating, vs. inserting
		$foundGroups = array();
		$checkSQL = "SELECT groupid FROM ".$this->db->prefix("formulize_group_filters"). " WHERE fid=".$fid;
		$checkRes = $this->db->query($checkSQL);
		while($checkArray = $this->db->fetchArray($checkRes)) {
			$foundGroups[$checkArray['groupid']] = true;
		}

		$insertStart = true;
		$insertSQL = "INSERT INTO ".$this->db->prefix("formulize_group_filters")." (`fid`, `groupid`, `filter`) VALUES ";
		$updateSQL = "UPDATE ".$this->db->prefix("formulize_group_filters")." SET filter = CASE groupid ";
		$runUpdate = false;
		$runInsert = false;
		foreach($filterSettings as $groupid=>$theseSettings) {
			if(isset($foundGroups[$groupid])) {
				// add to update query
				$updateSQL .= "WHEN $groupid THEN '".formulize_db_escape(serialize($theseSettings))."' ";
				$runUpdate = true;
			} else {
				// add to the insert query
			  if(!$insertStart) { $insertSQL .= ", "; }
				$insertSQL .= "(".$fid.", ".$groupid.", '".formulize_db_escape(serialize($theseSettings))."')";
				$insertStart = false;
				$runInsert = true;
			}
		}
		$updateSQL .= " ELSE filter END WHERE fid=".$fid;

		if($runInsert) {
			if(!$this->db->query($insertSQL)) {
				return false;
			}
		}
		if($runUpdate) {
			if(!$this->db->query($updateSQL)) {
				return false;
			}
		}
		return true;

	}

	// this function clears the per group filters for a form
	function clearPerGroupFilters($groupids, $fid) {
		if(!is_array($groupids)) {
			$groupids = array(0=>$groupids);
		}
		if(!is_numeric($fid)) {
			return false;
		}
		$deleteSQL = formulize_db_escape("DELETE FROM ".$this->db->prefix("formulize_group_filters")." WHERE fid=$fid AND groupid IN (".implode(", ",$groupids).")");
		if(!$this->db->query($deleteSQL)) {
			return false;
		} else {
			return true;
		}
	}


	// this function returns a per-group filter for the current user on the specified form, formatted as a where clause, for the specified form alias, if any
	// if groupids is specified, then it will base the filter on those groups and not the current groups
	function getPerGroupFilterWhereClause($fid, $formAlias="", $groupids=false) {

		if(!is_numeric($fid) OR $fid < 1) {
			return "";
		}

		$element_handler = xoops_getmodulehandler('elements', 'formulize');

		global $xoopsUser;
		$uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
		if(!is_array($groupids)) {
			$groupids = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
		}

		if($formAlias) {
			$formAlias .= "."; // add a period at the end of the alias so it will work with the field names in the query
		}

		// get all the filters in effect for the specified groups, the process them all into a variable we can tack onto the end of any query
		// all filters are always on the mainform only
		$getFiltersSQL = "SELECT filter FROM ".$this->db->prefix("formulize_group_filters"). " WHERE groupid IN (".implode(",",$groupids).") AND fid=$fid";
		if(!$getFiltersRes = $this->db->query($getFiltersSQL)) {
			return false;
		}
		$perGroupFilter = "";
		while($filters = $this->db->fetchArray($getFiltersRes)) {
			$filterSettings = unserialize($filters['filter']);
			if(empty($filterSettings)) { continue; }
			// filterSettings[0] will be the elements
			// filterSettings[1] will be the ops
			// filterSettings[2] will be the terms
			// filterSettings[3] will be the types /* ALTERED - 20100317 - freeform - jeff/julian - start */

			// find the filter indexes for 'match all' and 'match one or more'
			$filterAll = array();
			$filterOOM = array();
			for($i=0;$i<count((array) $filterSettings[3]);$i++) {
				// ensure filterSettings[0] is an array of element handles! (will be stored as IDs but we need the handles for lower code to work)
				if(!isMetaDataField($filterSettings[0][$i]) AND $elementObject = $element_handler->get($filterSettings[0][$i])) {
					$filterSettings[0][$i] = $elementObject->getVar('ele_handle');
				} elseif(!isMetaDataField($filterSettings[0][$i])) {
					// can't invoke intended per-group permissions, must fail out rather than risk showing data user should not have access to :(
					throw new Exception("A per-group permission filter on form $fid is referencing an element that does not exist. Was it renamed or deleted?");
				}
				if($filterSettings[3][$i] == "all") {
					$filterAll[] = $i;
				} else {
					$filterOOM[] = $i;
				}
			}

			$perGroupFilterAND = $this->buildPerGroupFilterWhereClause("AND",$filterAll,$filterSettings,$uid,$formAlias);
			$perGroupFilterOR = $this->buildPerGroupFilterWhereClause("OR",$filterOOM,$filterSettings,$uid,$formAlias);

			if( $perGroupFilterAND || $perGroupFilterOR ) {
				if( $perGroupFilter ) {
					$perGroupFilter .= ") OR ("; // join multiple filters from different groups with ) OR ( so that any of the groups' filters will allow access
				} else {
					$perGroupFilter = " AND ((";
				}
			}

			$perGroupFilter .= $perGroupFilterAND;
			if( $perGroupFilterOR ) {
				if( $perGroupFilterAND ) {
					$perGroupFilter .= " AND (" . $perGroupFilterOR . ")";
				} else {
					$perGroupFilter .= $perGroupFilterOR;
				}
			}
		}

		if($perGroupFilter) {
			$perGroupFilter .= ")) ";
		}

		return $perGroupFilter;
	}


	function buildPerGroupFilterWhereClause($match,$indexes,$filterSettings,$uid,$formAlias) {
		$perGroupFilter = "";
		global $xoopsUser;

		for($io=0;$io<count((array) $indexes);$io++) {
			$i = $indexes[$io];
			if(!($perGroupFilter == "")) {
				$perGroupFilter .= " $match ";
			}
			$elementObject = _getElementObject($filterSettings[0][$i]);
			$likeBits = (strstr(strtoupper($filterSettings[1][$i]), "LIKE") AND substr($filterSettings[2][$i], 0, 1) != "%" AND substr($filterSettings[2][$i], -1) != "%") ? "%" : "";
			$termToUse = str_replace(array("{USER}", "{USER_ID}"), $uid, $filterSettings[2][$i]);
			// with the user-groups feature, we could expand this to support any handle in the entries-are-users form(s) as well??
			$termToUse = str_replace("{USER_FULL_NAME}", ($xoopsUser ? $xoopsUser->getVar('uname') : ""), $termToUse);
			if (preg_replace("[^A-Z{}]","", $termToUse) === "{TODAY}") {
				$number = preg_replace("[^0-9+-]","", $termToUse);
				$timestamp = mktime(date("G"), date("i"), date("s"), date("m") , date("d")+intval($number), date("Y"));
				$offset = formulize_getUserUTCOffsetSecs(timestamp: $timestamp);
				$termToUse = date("Y-m-d", $timestamp + $offset);
			}
			if($termToUse == "{BLANK}") {
					// a date can't be compared with '', so a blank date is found the way an empty term is, below
					$blankDateClause = in_array($filterSettings[1][$i], array("=", "NOT", "!=")) ? $this->buildPerGroupFilterDateClause($elementObject, $filterSettings[0][$i], $filterSettings[1][$i], "", "", $formAlias) : false;
					if($blankDateClause) {
						$perGroupFilter .= $blankDateClause;
						continue;
					}
					$secondOp = $filterSettings[1][$i] == "=" ? " IS " : " IS NOT ";
					$perGroupFilter .= "($formAlias`".$filterSettings[0][$i]."` ".htmlspecialchars_decode($filterSettings[1][$i]) . " '' OR $formAlias`".$filterSettings[0][$i]."` $secondOp NULL)";
			} else {
					if(substr($termToUse,0,1)=="{" AND substr($termToUse,-1) == "}") { // convert { } references to field references
							$termToUse = "`".formulize_db_escape(substr($termToUse,1,-1))."`";
					} elseif($elementObject AND $elementObject->canHaveMultipleValues AND !$elementObject->isLinked) { // if we're looking up against a multiselect element that stores data with the *=+*: prefix - ugh
							if($filterSettings[1][$i] == "=") {
									$filterSettings[1][$i] = "LIKE";
							}
							if($filterSettings[1][$i] == "NOT") {
									$filterSettings[1][$i] = "NOT LIKE";
							}
							$termToUse = formulize_db_escape($termToUse);
							$opToUse = htmlspecialchars_decode($filterSettings[1][$i]);
							$fieldToUse = "$formAlias`{$filterSettings[0][$i]}`";
							$perGroupFilter .= "($fieldToUse $opToUse '$likeBits*=+*:$termToUse*=+*:$likeBits' OR $fieldToUse $opToUse '$likeBits*=+*:$termToUse')";
							continue; // in this case, skip the rest, we don't want to set the $perGroupFilter in the normal way below
					} elseif($dateClause = $this->buildPerGroupFilterDateClause($elementObject, $filterSettings[0][$i], $filterSettings[1][$i], $termToUse, $likeBits, $formAlias)) {
							$perGroupFilter .= $dateClause;
							continue; // a date that needed handling of its own, the usual comparison below is for a term that's a date already
					} else {
							$termToUse = $elementObject ? prepareLiteralTextForDB($elementObject, $termToUse) : $termToUse; // this function call could/should replace most of what is above?? But this is a very special context for constructing the per-group-filter-query, so don't want to mess with it at the moment.
							if(is_array($termToUse)) {
								$termToUse = "An impossible string that will never ever occur because nothing is so heartwrenchingly gorgeous!!!!?^%&*$%$@#@!!~~";
							}
							$termToUse = (is_numeric($termToUse) AND !strstr(strtoupper($filterSettings[1][$i]), "LIKE")) ? $termToUse : "'$likeBits".formulize_db_escape($termToUse)."$likeBits'";
					}
					$filterSettings[1][$i] = ($filterSettings[1][$i] == "NOT") ? "!=" : $filterSettings[1][$i];
					$perGroupFilter .= "$formAlias`".$filterSettings[0][$i]."` ".htmlspecialchars_decode($filterSettings[1][$i]) . " " . $termToUse; // htmlspecialchars_decode is used because &lt;= might be the operator coming out of the DB instead of <=
			}
		}

		return $perGroupFilter;
	}

	/**
	 * Build the part of a per-group filter for a condition on a date, when the term can't go into the SQL as it is. A date in the database can only be compared
	 * with a date: MySQL gives an error for anything else, where MariaDB compares them as text. So the term is read the way a search of a list reads it, ie: a
	 * whole year or month is a range of days, and a blank or a term that isn't a date is decided in PHP (see formulize_tryDelegatedSearchWhere and
	 * formulize_metadataDateSearchWhere). Not the way a condition reads it, because a negative condition takes in entries with no date, and a negative
	 * comparison in a per-group filter never has.
	 *
	 * @param object|false $elementObject The element the condition is on, or false for a metadata field
	 * @param string $handle The element's handle, or the name of the metadata field
	 * @param string $operator The condition's operator, as it's stored, ie: NOT or &lt;=
	 * @param string $term The term, with {USER} and {TODAY} already resolved
	 * @param string $likeBits The wildcards for LIKE, if any
	 * @param string $formAlias The alias of the form in the query, with its dot, or nothing
	 * @return string|false The SQL, or false if the condition isn't on a date, or the term is a date that the usual comparison works with
	 */
	function buildPerGroupFilterDateClause($elementObject, $handle, $operator, $term, $likeBits, $formAlias) {
		if(!_conditionIsOnADate($elementObject, $handle)) {
			return false;
		}
		$operator = htmlspecialchars_decode($operator);
		$operator = $operator == "NOT" ? "!=" : $operator; // searches don't know NOT
		$field = "$formAlias`$handle`";
		$clause = $elementObject
			? formulize_tryDelegatedSearchWhere('date', $term, $operator, "'", $likeBits, $elementObject->getVar('id_form'), 'main', $field)
			: formulize_metadataDateSearchWhere($term, $operator, "'", $likeBits, 0, $field);
		if($clause === false) {
			return false;
		}
		// every date is not equal to a term that isn't one. A negative comparison in a per-group filter has never taken in entries with no date, so it doesn't here either
		if(trim($clause) == "1=1") {
			$clause = " $field IS NOT NULL ";
		}
		return "($clause)";
	}

	function cloneForm($fid, $clonedata=false) {
		if(is_object($fid)) {
			if(!get_class($fid) == "formulizeForm") {
				return false;
			}
			$fid = $fid->getVar('id_form');
		} elseif(!is_numeric($fid)) {
			return false;
		}
		// procedure:
		// duplicate row for that fid in db but use next incremental fid
		// duplicate rows in form table for that fid, but use new fid and increment ele_ids of course
		// redraw page

		$newtitle = $this->titleForClonedForm($fid);

		$getrow = q("SELECT * FROM " . $this->db->prefix("formulize_id") . " WHERE id_form = $fid");
		$insert_sql = "INSERT INTO " . $this->db->prefix("formulize_id") . " (";
		$start = 1;
		foreach($getrow[0] as $field=>$value) {
			if(is_null($value)) { continue; }
			if($this->fieldShouldBeSkippedInCloning($field)) { continue; }
			if(!$start) { $insert_sql .= ", "; }
			$start = 0;
			$insert_sql .= "`$field`";
		}
		$insert_sql .= ") VALUES (";
		$start = 1;

		$oldTitle = '';
		foreach($getrow[0] as $field=>$value) {
			if(is_null($value)) { continue; }
			if($this->fieldShouldBeSkippedInCloning($field)) { continue; }
			if($field == "form_title") {
				$oldTitle = $value;
				$value = $newtitle;
			}
			if($field == "form_handle") {
				$oldFormHandle = $value;
				$value = "replace_with_handle_and_id";
			}
			if(!$start) { $insert_sql .= ", "; }
			$start = 0;
            $insert_sql .= '"'.formulize_db_escape($value).'"';
		}
		$insert_sql .= ")";
		if(!$result = $this->db->query($insert_sql)) {
			throw new Exception("Could not duplicate form '$oldTitle'. SQL: $insert_sql. ".$this->db->error());
		}

		$newfid = $this->db->getInsertId();

		// replace formhandle of the new form
		$replaceSQL = "UPDATE ". $this->db->prefix("formulize_id") . " SET form_handle='".formulize_db_escape($oldFormHandle."_".$newfid)."' WHERE form_handle=\"replace_with_handle_and_id\"";
		if(!$result = $this->db->queryF($replaceSQL)) {
			throw new Exception("Could not set the form_handle for the new form. ".$this->db->error());
		}

		$getelements = q("SELECT * FROM " . $this->db->prefix("formulize") . " WHERE id_form = $fid");
		$oldNewEleIdMap = array();
		$newEleIds = array(); // old ele_id => new ele_id
		foreach($getelements as $ele) { // for each element in the form....
			$insert_sql = "INSERT INTO " . $this->db->prefix("formulize") . " (";
			$start = 1;
			foreach($ele as $field=>$value) {
				if($field == "ele_id") { continue; }
				if(!$start) { $insert_sql .= ", "; }
				$start = 0;
				$insert_sql .= $field;
			}
			$insert_sql .= ") VALUES (";
			$start = 1;
			foreach($ele as $field=>$value) {
				if($field == "id_form") { $value = "$newfid"; }
				if($field == "ele_id") { continue; }
				if($field == "ele_handle") {
					if($value === $ele['ele_id']) {
						$value = "replace_with_ele_id";
					} else {
						$firstUniqueCheck = true;
						$value .= "_cloned";
						while(!$uniqueCheck = $this->isElementHandleUnique($value)) {
							if($firstUniqueCheck) {
								$value = $value . "_".$newfid;
								$firstUniqueCheck = false;
							} else {
								$value = $value . "_copy";
							}
						}
					}
					$oldNewEleIdMap[$ele['ele_handle']] = $value;
				}
				if(!$start) { $insert_sql .= ", "; }
				$start = 0;
				$value = addslashes($value);
				$insert_sql .= "\"$value\"";
			}
			$insert_sql .= ")";
			if(!$result = $this->db->query($insert_sql)) {
				throw new Exception("Could not duplicate elements in form '$oldTitle'. SQL: $insert_sql. ".$this->db->error());
			}
			$newEleIds[$ele['ele_id']] = $this->db->getInsertId();
			if($oldNewEleIdMap[$ele['ele_handle']] == "replace_with_ele_id") {
				$oldNewEleIdMap[$ele['ele_handle']] = $oldFormHandle.'_'.$newEleIds[$ele['ele_id']];
			}
		}

		// some elements name another element of the form by id in their settings, so the cloned ones have to name the
		// cloned element: a grid its starting element, and the size of an area the Map Shape element it measures
		include_once XOOPS_ROOT_PATH.'/modules/formulize/class/elements.php';
		$elementIdSettings = array('grid' => 4, 'mapShapeArea' => 'shape_element');
		foreach($getelements as $ele) {
			$settingKey = null;
			foreach($elementIdSettings as $type => $key) {
				if(elementTypeIsOrExtends($ele['ele_type'], $type)) {
					$settingKey = $key;
					break;
				}
			}
			if($settingKey === null) {
				continue;
			}
			$ele_value = unserialize((string) $ele['ele_value']);
			if(!is_array($ele_value) OR !isset($ele_value[$settingKey]) OR !is_numeric($ele_value[$settingKey]) OR !isset($newEleIds[intval($ele_value[$settingKey])])) {
				continue;
			}
			$ele_value[$settingKey] = $newEleIds[intval($ele_value[$settingKey])];
			if(!$this->db->queryF("UPDATE ".$this->db->prefix("formulize")." SET ele_value = ".$this->db->quoteString(serialize($ele_value))." WHERE ele_id = ".intval($newEleIds[$ele['ele_id']]))) {
				throw new Exception("Could not set the element a ".$ele['ele_type']." element names, in the new form. ".$this->db->error());
			}
		}

		// replace ele_id flags that need replacing
		$replaceSQL = "UPDATE ". $this->db->prefix("formulize") . " SET ele_handle=CONCAT('".$oldFormHandle."_',ele_id) WHERE ele_handle=\"replace_with_ele_id\"";
		if(!$result = $this->db->queryF($replaceSQL)) {
			throw new Exception("Could not set the ele_handle values for the new form. ".$this->db->error());
		}

		// the cloned elements need copies of the files their content and code are kept in, named for their new handles,
		// since the database copy of what is in a file is blank - see clearEleValueFileKeysForInsert()
		$codeDir = XOOPS_ROOT_PATH.'/modules/formulize/code/';
		foreach($getelements as $ele) {
			if(!isset($oldNewEleIdMap[$ele['ele_handle']])) {
				continue;
			}
			$fromFile = $codeDir.$ele['ele_type'].'_'.$ele['ele_handle'].'.php';
			$toFile = $codeDir.$ele['ele_type'].'_'.$oldNewEleIdMap[$ele['ele_handle']].'.php';
			if(file_exists($fromFile) AND !file_exists($toFile) AND !copy($fromFile, $toFile)) {
				error_log("Formulize Error: could not copy $fromFile to $toFile when cloning form $fid");
			}
		}

	  // Need to create the new data table now -- July 1 2007
    if(!$tableCreationResult = $this->createDataTable($newfid, $fid, $oldNewEleIdMap)) {
      throw new Exception("Could not make the necessary new datatable for form $newfid. Please delete the cloned form and report this error to info@formulize.org.");
    }

    if($clonedata) {
        // July 1 2007 -- changed how cloning happens with new data structure
        include_once XOOPS_ROOT_PATH . "/modules/formulize/class/data.php"; // formulize data handler
        $dataHandler = new formulizeDataHandler($newfid);
        if(!$cloneResult = $dataHandler->cloneData($fid, $oldNewEleIdMap)) {
            throw new Exception("Could not clone the data from the old form to the new form. Please delete the cloned form and report this error to info@formulize.org. ".$this->db->error());
        }
    }

	// if revisions are enabled for the cloned form, then create the revisions table
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$clonedFormObject = $form_handler->get($newfid);
	if ($clonedFormObject->getVar('store_revisions')) {
		if (!$tableCreationResult = $this->createDataTable($newfid, revisionsTable: true)) {
			throw new Exception("Could not create revisions table for form $newfid. Please delete the cloned form and report this error to info@formulize.org.");
		}
	}

		$this->setPermissionsForClonedForm($fid, $newfid);

		// create and insert new defaultlist screen and defaultform screen
		$defaultFormScreenId = $this->formScreenForClonedForm($clonedFormObject);
		$defaultListScreenId = $this->listScreenForClonedForm($defaultFormScreenId, $clonedFormObject);
		$clonedFormObject->setVar('defaultform', $defaultFormScreenId);
		$clonedFormObject->setVar('defaultlist', $defaultListScreenId);
		if(!$form_handler->insert($clonedFormObject)) {
			throw new Exception("Could not update form object with default screen ids. ".$this->db->error());
		}

		$this->setClonedFormApplications($fid, $clonedFormObject);
	}

	/**
	 * @param $field
	 * @return bool
	 */
	function fieldShouldBeSkippedInCloning($field)
	{
		return $field == "id_form" OR $field == "defaultform" OR $field == "defaultlist";
	}

	/**
	 * @param $newtitle
	 * @param $newfid
	 * @return mixed
	 */
	public function formScreenForClonedForm($formObject)
	{
		$formScreenHandler = xoops_getmodulehandler('multiPageScreen', 'formulize');
		$defaultFormScreen = $formScreenHandler->create();
		$formScreenHandler->setDefaultFormScreenVars($defaultFormScreen, $formObject);
		if(!$defaultFormScreenId = $formScreenHandler->insert($defaultFormScreen)) {
			throw new Exception("Could not create default form screen");
		}
		return $defaultFormScreenId;
	}

	/**
	 * @param $defaultFormScreenId
	 * @param $newtitle
	 * @param $newfid
	 * @return mixed
	 */
	public function listScreenForClonedForm($defaultFormScreenId, $formObject)
	{
		$listScreenHandler = xoops_getmodulehandler('listOfEntriesScreen', 'formulize');
		$screen = $listScreenHandler->create();
		$listScreenHandler->setDefaultListScreenVars($screen, $defaultFormScreenId, $formObject);

		if(!$defaultListScreenId = $listScreenHandler->insert($screen)) {
			throw new Exception("Could not create default list screen");
		}
		return $defaultListScreenId;
		}

    public function titleForClonedForm($fid) {
        $foundTitle = 1;
        $titleCounter = 0;
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($fid);
        $title = $formObject->getVar('title');
        while ($foundTitle) {
            $titleCounter++;
            if ($titleCounter > 1) {
                // add a number to the new form name to ensure it is unique
                $newtitle = sprintf(_FORM_MODCLONED, $title)." $titleCounter";
            } else {
                $newtitle = sprintf(_FORM_MODCLONED, $title);
            }
            $titleCheckSQL = "SELECT form_title FROM " . $this->db->prefix("formulize_id") . " WHERE form_title = '".formulize_db_escape($newtitle)."'";
            $titleCheckResult = $this->db->query($titleCheckSQL);
            $foundTitle = $this->db->getRowsNum($titleCheckResult);
        }
        return $newtitle; // use the last searched title (because it was not found)
    }

	/**
	 * Put a cloned form in the same applications as the form it was cloned from.
	 * If the original form is not in any application, the clone isn't either, so it shows under "Forms with no app".
	 * @param int $fid The id of the form that was cloned
	 * @param object $clonedFormObject The newly cloned form
	 */
	public function setClonedFormApplications($fid, $clonedFormObject)
	{
		$application_handler = xoops_getmodulehandler('applications', 'formulize');
		$applicationIds = array();
		foreach($application_handler->getApplicationsByForm($fid) as $applicationObject) {
			$applicationIds[] = $applicationObject->getVar('appid');
		}
		FormulizeHandler::assignFormToApplications($clonedFormObject, $applicationIds);
	}

	function renameDataTable($oldName, $newName, $formObject) {

		$renameSQL = "RENAME TABLE " . $this->db->prefix("formulize_" . $oldName) . " TO " . $this->db->prefix("formulize_" . $newName) . ";";
    //print $renameSQL;
		if(!$renameRes = $this->db->queryF($renameSQL)) {
		  return false;
		}
		if($this->revisionsTableExists($oldName)) { // check with the fid, which will force the method to get a cached version of the object, that will have the old name, so we can check against that name (form_settings_save.php sends the updated object with the new name)
			$renameSQL = "RENAME TABLE " . $this->db->prefix("formulize_" . $oldName."_revisions") . " TO " . $this->db->prefix("formulize_" . $newName."_revisions") . ";";
			if(!$renameRes = $this->db->queryF($renameSQL)) {
				throw new Exception("Could not rename the revisions table for form ".$formObject->getVar('form_handle').". ".$this->db->error());
			}
		}
		return true;
	}

	/**
	 * @param $fid
	 * @param $newfid
	 */
	public function setPermissionsForClonedForm($fid, $newfid)
	{
        // replicate permissions of the original form on the new cloned form
		$criteria = new CriteriaCompo();
		$criteria->add(new Criteria('gperm_itemid', intval($fid)), 'AND');
		$criteria->add(new Criteria('gperm_modid', getFormulizeModId()), 'AND');
		$gperm_handler = xoops_gethandler('groupperm');
		$oldFormPerms = $gperm_handler->getObjects($criteria);
		foreach ($oldFormPerms as $thisOldPerm) {
			// do manual inserts, since addRight uses the xoopsDB query method, which won't do updates/inserts on GET requests
			$sql = "INSERT INTO " . $this->db->prefix("group_permission") . " (gperm_name, gperm_itemid, gperm_groupid, gperm_modid) VALUES ('" . $thisOldPerm->getVar('gperm_name') . "', ".intval($newfid).", " . $thisOldPerm->getVar('gperm_groupid') . ", " . getFormulizeModId() . ")";
			$res = $this->db->queryF($sql);
        }
	}

    public function getMultiScreens($fid) {
        if(!$fid) {
            return array();
        }
        $formObject = $this->get($fid);
		$screens = array();
		$screen_handler = xoops_getmodulehandler('multiPageScreen', 'formulize');
		$criteria_object = new CriteriaCompo(new Criteria('type','multiPage'));
		$formScreens = $screen_handler->getObjects($criteria_object,intval($fid));
		foreach($formScreens as $screen) {
			$sid = $screen->getVar('sid');
			$screenData = $screen_handler->get($sid);
		  	$screens[$sid]['sid'] = $screenData->getVar('sid');
		  	$screens[$sid]['title'] = $screenData->getVar('title');
		  	$screens[$sid]['type'] = $screenData->getVar('type');
		  	$screens[$sid]['pages'] = $screenData->getVar('pages');
		  	$screens[$sid]['pagetitles'] = $screenData->getVar('pagetitles');
            // find the pages that contain all elements in this form, and add 'new' as an element on that page, so the page will be selected when creating new elements
						ksort($screens[$sid]['pages']);
            foreach($screens[$sid]['pages'] as $i=>$page) {
                foreach($formObject->getVar('elements') as $ele_id) { // check for all elements (but ignore 'display to no group' elements which are not included in the object by default)
                    if(!in_array($ele_id, $page)) {
                        continue 2; // go to next page
                    }
                }
                // page did contain all the elements, so flag it as valid for 'new'
                $screens[$sid]['pages'][$i][] = 'new';
            }
		}
		return $screens;
	}
}
