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

// require_once XOOPS_ROOT_PATH.'/kernel/object.php'; // xoops object not used
include_once XOOPS_ROOT_PATH.'/modules/formulize/include/functions.php';

#[AllowDynamicProperties]
class formulizeDataHandler {

	// the metadata fields every form's entries have, and their types. Use the static methods below to read them,
	// so you don't need a data handler, or a form, to find out what they are.
	const METADATA_FIELD_TYPES = array(
		"entry_id" => "text",
		"creation_datetime" => "date",
		"creation_uid" => "text",
		"creator_email" => "text",
		"mod_datetime" => "date",
		"mod_uid" => "text",
		"owner_groups" => "text");

	var $fid; // the form this Data Handler object is attached to
	var $metadataFields; // the same as getMetadataFields(), kept for code that reads it from an instance
	var $metadataFieldTypes; // the same as getMetadataFieldTypes(), kept for code that reads it from an instance
	var $dataTypeMap; // an array of field, data type pairs, generated when data is written to the DB
	static $dataChangeCounts = array(); // how many times each form's data has been written to during this request, keyed by form id

	/**
	 * The names of the metadata fields every form's entries have
	 * @return array The field names, such as entry_id and creation_uid
	 */
	static function getMetadataFields() {
		return array_keys(self::METADATA_FIELD_TYPES);
	}

	/**
	 * The metadata fields every form's entries have, and their types
	 * @return array Keys are the field names, values are 'text' or 'date'
	 */
	static function getMetadataFieldTypes() {
		return self::METADATA_FIELD_TYPES;
	}

	/**
	 * Whether a field name is one of the metadata fields
	 * @param mixed $field The field name to check
	 * @return bool True if it is a metadata field
	 */
	static function isMetadataField($field) {
		return is_string($field) AND isset(self::METADATA_FIELD_TYPES[$field]);
	}

	// record that a form's data has changed, so caches built from that form's entries can tell they are stale
	static function recordDataChange($fid) {
		$fid = intval($fid);
		self::$dataChangeCounts[$fid] = (self::$dataChangeCounts[$fid] ?? 0) + 1;
	}

	// returns the number of changes recorded for each of the given forms, keyed by form id
	static function getDataChangeCounts($fids) {
		$counts = array();
		foreach($fids as $fid) {
			$fid = intval($fid);
			$counts[$fid] = self::$dataChangeCounts[$fid] ?? 0;
		}
		return $counts;
	}

	// whether any form's data has changed during this request. A save whose values match what is already
	// stored writes nothing, so it doesn't count.
	static function dataChangedThisRequest() {
		return !empty(self::$dataChangeCounts);
	}

	/**
	 * @param int|string $fid The id or handle of the form whose entries this handler works with
	 * @throws Exception If there is no form with that id or handle. To read the metadata fields without a form, use the static methods.
	 */
	function __construct($fid){
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$fid OR !is_scalar($fid) OR !is_object($formObject = $form_handler->get($fid))) {
			throw new Exception("Cannot create a data handler, because there is no form with this id or handle: ".(is_scalar($fid) ? var_export($fid, true) : gettype($fid)));
		}
		$this->fid = intval($formObject->getVar('id_form'));
		$this->dataTypeMap = array();
		$this->metadataFields = self::getMetadataFields();
		$this->metadataFieldTypes = self::getMetadataFieldTypes();
	}

	/**
	 * Copy the data from one form to this one, which is a clone of it.
	 * @param int $sourceFid The id of the form the data is copied from.
	 * @param array $map The element handles in the source form as keys, and the handles of the elements they were cloned to in this form as values.
	 * @return bool True if the data was copied, false if the copying failed.
	 * @formulizeElement $map map
	 */
	function cloneData($sourceFid, $map) {
		global $xoopsDB;
		// 1. get all the data in the source form
		// 2. loop through it, and swap the old field names for the new ones
		// 3. write the data with new field names to the new datatable
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $sourceFormObject = $form_handler->get($sourceFid);
		$sourceDataSQL = "SELECT * FROM " . $xoopsDB->prefix("formulize_".$sourceFormObject->getVar('form_handle'));
		if(!$sourceDataRes = $xoopsDB->query($sourceDataSQL)) {
			return false;
		}
		$oldNewEntryIdMap = array();

		$originalEntryId = '';
		while($sourceDataArray = $xoopsDB->fetchArray($sourceDataRes)) {
			$start = true;
      		$formObject = $form_handler->get($this->fid);
			$insertSQL = "INSERT INTO " . $xoopsDB->prefix("formulize_" . $formObject->getVar('form_handle')) . " SET ";
			$originalEntryId = 0;
			foreach($sourceDataArray as $field=>$value) {
				if($field == "entry_id") {
					$originalEntryId = $value;
					continue; // use new ID numbers in the new table, don't include entry id in the SQL statement.
				}
				if(isset($map[$field])) { $field = $map[$field]; } // if this field is in the map, then use the value from the map as the field name (this will match the field name in the cloned form)
				if(!$start) { $insertSQL .= ", "; }
				$insertSQL .= "`$field` = '" . formulize_db_escape($value) . "'";
				$start = false;
			}
			if(!$insertResult = $xoopsDB->queryF($insertSQL)) {
				return false;
			}
			self::recordDataChange($this->fid);
			$oldNewEntryIdMap[$originalEntryId] = $xoopsDB->getInsertId();
		}
		// copy the entry_owner_group info from the old form to the new form, for the corresponding entries
		foreach($oldNewEntryIdMap as $oldEntryId=>$newEntryId) {
			// make one SQL statement per entry id that grabs all the groupids for that old entry id and inserts them as records for the new form with the new entry id
			$sql = "INSERT INTO ".$xoopsDB->prefix("formulize_entry_owner_groups")." (`fid`, `entry_id`, `groupid`) SELECT ".$this->fid.", ".intval($newEntryId).", groupid FROM ".$xoopsDB->prefix("formulize_entry_owner_groups")." WHERE fid=".intval($sourceFid)." AND entry_id=".intval($oldEntryId);
			if(!$res = $xoopsDB->queryF($sql)) {
				print "<p>Error: could not insert entry-owner-group information with this SQL:<br>$sql<br><a href=\"mailto:info@formulize.org\">Please contact info@formulize.org</a> for assistance resolving this issue.</p>\n";
			}
		}
		// cache the maps of old/new fields and entry ids, so we can refer to them later if other forms are cloned with data and linked selectboxes need to have references updated
		$cacheFile = fopen(XOOPS_ROOT_PATH . "/cache/formulize_clonedFormMaps_".$sourceFid."_to_".$this->fid,"w");
		fwrite($cacheFile, serialize($map)."\r\n".serialize($oldNewEntryIdMap));
		fclose($cacheFile);
		// check of relinking of linked selectboxes was requested, and if so, grab the metadata from the new target form, and then reassign the element defintion to point there, and update all the recorded entry ids to match the corresponding entry ids in the new form
		if(isset($_POST['relink'])) {
			$elementsToRelink = array();
			foreach($_POST as $k=>$v) {
				if(substr($k,0,7)=="element") {
					$elementsToRelink[substr($k,7)] = $v; // keys are the elements to relink, values are the forms to relink them to
				}
			}
			foreach($elementsToRelink as $elementId=>$targetForm) {
				// 1. open up the metadata for the target form
				// 2. get and reinsert the element object after changing the ele_value[2]
				// 3. do SQL with the replace function, to change all the recorded entry_ids to the new ones

				// figure out current source form
				$element_handler = xoops_getmodulehandler('elements', 'formulize');
				$elementObject = $element_handler->get($elementId); // gets the element from the old form, that the user just clicked on to make a copy of
				$ele_value = $elementObject->getVar('ele_value');
				$boxproperties = formulize_linkedSourceParts($ele_value[2]); // split the linked selectbox properties into target fid and target element handle
				$lines = file_get_contents(XOOPS_ROOT_PATH."/cache/formulize_clonedFormMaps_".$boxproperties[0]."_to_".$targetForm); // read the cached info about the cloning of the target form that happened in the past
        list($targetHandleMap, $targetEntryMap) = explode("\r\n", $lines); // get the mapping info about that cloning
				$targetHandleMap = unserialize($targetHandleMap);
				$targetEntryMap = unserialize($targetEntryMap);
				// get the corresponding element to this linked selectbox, from the form we just created in the cloning process
				$newElement = $element_handler->get($map[$elementObject->getVar('ele_handle')]);
				$newEleValue = $newElement->getVar('ele_value');
				$newEleValue[2] = formulize_linkedSourceString($targetForm, $targetHandleMap[$boxproperties[1]]); // change the element pointer
				$newElement->setVar('ele_value', $newEleValue);
				if(!$element_handler->insert($newElement)) { // update the element properties in the database
					print "Error: could not relink linked selectbox element ".$map[$elementObject->getVar('ele_handle')]." to the selected new target form.<br>";
					return false;
				}
				// go through the process of relinking all the entry references to the new entry ids in the new form
				// seems rather inefficient to loop through once for each pair of entries, but refactoring this to a more streamlined data approach will have to wait
				foreach($targetEntryMap as $oldId=>$newId) {
					$sql = "UPDATE ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')). " SET `".$map[$elementObject->getVar('ele_handle')]."` = REPLACE(`".$map[$elementObject->getVar('ele_handle')]."`,\",$oldId,\",\",$newId,\")";
					if(!$res = $xoopsDB->query($sql)) {
						print "Error: could not relink entries in newly created form (".$this->fid.") to the selected target form ($targetForm)<br>";
						return false;
					}
				}
			}
		}


		return true;
	}

	// this function makes a copy of an entry in one form
	function cloneEntry($entry_id, $callback = null, $targetEntry = "new", $entryCounter = 0) {
		if(!is_numeric($entry_id)) {
			return false;
		}

		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($this->fid);
		$sql = "SELECT * FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id = $entry_id";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$data = $xoopsDB->fetchArray($res);

		// the copy keeps what was typed into the Other boxes, which writeEntry saves from the values
		if($otherElements = $this->getOtherElements()) {
			foreach($this->getOtherTexts($entry_id, $otherElements) as $handle=>$text) {
				$data[$handle] = formulize_attachOtherText($data[$handle], $text);
			}
		}

		if($formObject->getVar('pi')
		AND $piElementObject = _getElementObject($formObject->getVar('pi'))
		AND $piElementObject->getVar('ele_type') == 'text') {
			$data[$piElementObject->getVar('ele_handle')] = $data[$piElementObject->getVar('ele_handle')] . " (copy " . ($entryCounter+1) . ")";
		}

		if (function_exists($callback)) {
			$data = $callback($data);
		}

		unset($data['entry_id']);
		unset($data['creation_datetime']);
		unset($data['mod_datetime']);
		unset($data['creation_uid']);
		unset($data['mod_uid']);
		return $this->writeEntry($targetEntry, $data, false, true); // no proxy user (use current xoopsuser, the default behaviour), do force the creation of the entry if we're on a GET request
  }

	/**
	 * The elements in this form that have an Other option, which people can type their own text for
	 *
	 * @return array The element ids, keyed by element handle
	 */
	private function getOtherElements() {
		static $otherElements = array();
		if(!isset($otherElements[$this->fid])) {
			global $xoopsDB;
			$otherElements[$this->fid] = array();
			$sql = "SELECT ele_handle, ele_id FROM ".$xoopsDB->prefix("formulize")." WHERE id_form = ".intval($this->fid)." AND ele_value LIKE '%{OTHER|%'";
			if($res = $xoopsDB->query($sql)) {
				while($row = $xoopsDB->fetchArray($res)) {
					if(formulize_otherOptionToken($row['ele_id'])) { // the setting could mention {OTHER| some other way
						$otherElements[$this->fid][$row['ele_handle']] = intval($row['ele_id']);
					}
				}
			}
		}
		return $otherElements[$this->fid];
	}

	/**
	 * The text typed into the Other boxes of an entry, as it is stored
	 *
	 * @param int|string $entry_id The entry, or 'new', which has no text yet
	 * @param array $otherElements The elements with an Other option, as getOtherElements() gives them
	 * @return array The text, keyed by element handle, for the elements that have some
	 */
	private function getOtherTexts($entry_id, $otherElements) {
		$texts = array();
		if(!is_numeric($entry_id) OR !$otherElements) {
			return $texts;
		}
		global $xoopsDB;
		$handlesById = array_flip($otherElements);
		$sql = "SELECT ele_id, other_text FROM ".$xoopsDB->prefix("formulize_other")." WHERE id_req = ".intval($entry_id)." AND ele_id IN (".implode(",", array_map('intval', $otherElements)).") ORDER BY other_id";
		if($res = $xoopsDB->query($sql)) {
			while($row = $xoopsDB->fetchArray($res)) {
				$handle = $handlesById[$row['ele_id']];
				if(!isset($texts[$handle])) { // if an entry has more than one, which older versions could leave, the first is the one that's shown
					$texts[$handle] = strval($row['other_text']);
				}
			}
		}
		return $texts;
	}

	/**
	 * Take the Other text out of the values being written, before the before-save procedure runs, so the procedure gets the Other
	 * option on its own, as it always has. See formulize_splitOtherText() for the format.
	 *
	 * @param array $element_values The values being written, keyed by element handle
	 * @param array $otherElements The elements with an Other option, as getOtherElements() gives them
	 * @return array The values without the Other text, and the text given for each element: the text after its Other option, or
	 * an empty string if the value doesn't include the Other option. There's nothing for an element whose value has the Other option
	 * with no text, since its text stays as it is.
	 */
	private function separateOtherTexts($element_values, $otherElements) {
		$givenTexts = array();
		foreach(array_keys($otherElements) as $handle) {
			if(!array_key_exists($handle, $element_values)) {
				continue;
			}
			list($element_values[$handle], $text, $hasOtherOption) = formulize_splitOtherText($element_values[$handle]);
			if(!$hasOtherOption) {
				$givenTexts[$handle] = '';
			} elseif($text !== null) {
				$givenTexts[$handle] = $text;
			}
		}
		return array($element_values, $givenTexts);
	}

	/**
	 * Work out the Other text to save, once the before-save procedure has run. A value with its Other option and some text, which
	 * the procedure may have set, gets that text. A value with its Other option alone gets what's in $otherValues, which the
	 * procedure may have changed. A value without its Other option has no text, so anything stored for it is removed.
	 *
	 * @param array $element_values The values being written, keyed by element handle
	 * @param array $otherElements The elements with an Other option, as getOtherElements() gives them
	 * @param array $procedureOtherValues $otherValues as the before-save procedure left it
	 * @param array $storedOtherTexts The text stored for the entry, as getOtherTexts() gives it
	 * @return array The values without the Other text; the text for every element with an Other option; and the text for each
	 * element where it's different from what is stored, which is an empty string where the stored text is to be removed
	 */
	private function resolveOtherTexts($element_values, $otherElements, $procedureOtherValues, $storedOtherTexts) {
		$otherValues = array();
		$changes = array();
		foreach(array_keys($otherElements) as $handle) {
			$storedText = isset($storedOtherTexts[$handle]) ? $storedOtherTexts[$handle] : '';
			if(array_key_exists($handle, $element_values)) {
				list($element_values[$handle], $text, $hasOtherOption) = formulize_splitOtherText($element_values[$handle]);
				if(!$hasOtherOption) {
					$text = '';
				} elseif($text === null) {
					$text = (isset($procedureOtherValues[$handle]) AND is_scalar($procedureOtherValues[$handle])) ? strval($procedureOtherValues[$handle]) : $storedText;
				}
			} else {
				$text = $storedText; // not being written, so it stays as it is
			}
			$otherValues[$handle] = $text;
			if($text !== $storedText) {
				$changes[$handle] = $text;
			}
		}
		return array($element_values, $otherValues, $changes);
	}

	/**
	 * Remove text in the formulize_other table that no longer goes with an entry in this form: text for an entry that no
	 * longer exists, text for an entry whose value for the element doesn't have the Other option chosen, and any second
	 * copy of an entry's text for the same element, keeping the first, which is the one that is shown. Saving an entry,
	 * and deleting entries and elements, leave nothing like this behind, but writing the form's table directly can, as
	 * the synchronization import does, and as older versions did.
	 *
	 * An element whose form has no table of its own to compare with, or that has no field in it, keeps its text.
	 *
	 * @return array|bool How many were removed, under 'removed', and how many elements were left alone because there was
	 * nothing to compare with, under 'leftAlone'. Or false if the text could not be removed.
	 */
	function removeOrphanedOtherTexts() {
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$formObject = $form_handler->get($this->fid)) {
			return false;
		}
		$otherTable = $xoopsDB->prefix("formulize_other");
		$elementsTable = $xoopsDB->prefix("formulize");
		$dataTable = str_replace('`', '', $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')));
		$removed = 0;
		$leftAlone = 0;
		// every element in this form with Other text, whether or not it still has an Other option
		if(!$elementsWithText = $xoopsDB->queryF("SELECT DISTINCT e.ele_id, e.ele_handle FROM $otherTable AS o INNER JOIN $elementsTable AS e ON e.ele_id = o.ele_id WHERE e.id_form = ".intval($this->fid))) {
			return false;
		}
		while($row = $xoopsDB->fetchArray($elementsWithText)) {
			$handle = str_replace('`', '', (string) $row['ele_handle']);
			$column = $xoopsDB->queryF("SHOW COLUMNS FROM `$dataTable` LIKE '".formulize_db_escape(addcslashes($handle, '%_\\'))."'");
			if(!$column OR $xoopsDB->getRowsNum($column) == 0) {
				$leftAlone++;
				continue;
			}
			if(!$xoopsDB->queryF("DELETE o FROM $otherTable AS o LEFT JOIN `$dataTable` AS d ON d.entry_id = o.id_req
				WHERE o.ele_id = ".intval($row['ele_id'])." AND (d.entry_id IS NULL OR d.`$handle` IS NULL OR d.`$handle` NOT LIKE '%{OTHER|%')")) {
				return false;
			}
			$removed += $xoopsDB->getAffectedRows();
		}
		if(!$xoopsDB->queryF("DELETE o1 FROM $otherTable AS o1
			INNER JOIN $otherTable AS o2 ON o2.id_req = o1.id_req AND o2.ele_id = o1.ele_id AND o2.other_id < o1.other_id
			INNER JOIN $elementsTable AS e ON e.ele_id = o1.ele_id
			WHERE e.id_form = ".intval($this->fid))) {
			return false;
		}
		$removed += $xoopsDB->getAffectedRows();
		return array('removed' => $removed, 'leftAlone' => $leftAlone);
	}

	/**
	 * Save the text typed into the Other boxes of an entry
	 *
	 * @param int $entry_id The entry
	 * @param array $otherTexts The text to save, keyed by element handle. An empty string removes the text.
	 * @param array $otherElements The elements with an Other option, as getOtherElements() gives them
	 * @param boolean $forceUpdate True to write even on a GET request
	 * @return void
	 */
	private function writeOtherTexts($entry_id, $otherTexts, $otherElements, $forceUpdate) {
		global $xoopsDB;
		$table = $xoopsDB->prefix("formulize_other");
		$entry_id = intval($entry_id);
		foreach($otherTexts as $handle=>$text) {
			$elementId = intval($otherElements[$handle]);
			// removing what's there first also tidies up any extra copies that older versions could leave
			$queries = array("DELETE FROM $table WHERE id_req = $entry_id AND ele_id = $elementId");
			if($text !== '') {
				$text = mb_substr($text, 0, 255); // the most the table holds, and what the box allows
				$queries[] = "INSERT INTO $table (id_req, ele_id, other_text) VALUES ($entry_id, $elementId, '".formulize_db_escape($text)."')";
			}
			foreach($queries as $sql) {
				$res = $forceUpdate ? $xoopsDB->queryF($sql) : $xoopsDB->query($sql);
				if(!$res) {
					throw new Exception("The text typed into an Other box could not be saved in the database. This was the query that failed:<br>$sql<br>".$xoopsDB->error());
				}
			}
		}
	}


	/**
	 * Point a linked selectbox in cloned entries at the clones of the entries it pointed at, where those were cloned
	 * too. Intended to be called once per pair of linked selectboxes involved in an entry cloning process.
	 * @param int $sourceFid The id of the form the linked selectbox gets its options from.
	 * @param object $lsbElement The linked selectbox element object.
	 * @param array $entryMap Form id => original entry id => the ids of its clones.
	 * @return bool False if the reassigning failed.
	 * @formulizeElement $lsbElement one
	 */
	function reassignLSB($sourceFid, $lsbElement, $entryMap) {
		global $xoopsDB;
		foreach($entryMap[$lsbElement->getVar('id_form')] as $originalEntry=>$newEntries) {
			foreach($newEntries as $newEntryNum=>$thisEntry) {
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($this->fid);
				$sql = "SELECT `".$lsbElement->getVar('ele_handle') . "` FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id=$thisEntry";
				if(!$res = $xoopsDB->query($sql)) {
					return false;
				}
				$array = $xoopsDB->fetchArray($res);
				$sourceEntryIds = explode(",", trim($array[$lsbElement->getVar('ele_handle')], ",")); // trim is meant to remove trailing and leading commas
				// now that we know what this entry was pointing at, we need to find those values in the map, and their corresponding new values, and write them back into this entry
				$newIds = array();
				foreach($sourceEntryIds as $thisId) {
					if(isset($entryMap[$sourceFid][$thisId])) { // only make up new assignments for entries that were actually cloned, leave others alone.
						$newIds[] = $entryMap[$sourceFid][$thisId][$newEntryNum];
					} else {
						$newIds[] = $thisId;
					}
				}

				if(count((array) $newIds) > 1) {
					$newEleHandleValue = "\",".implode(",",array_filter($newIds, 'is_numeric')).",\"";
				} else {
					$newEleHandleValue = $newIds[0];
				}

				$sql = "UPDATE " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " SET `".$lsbElement->getVar('ele_handle')."` = $newEleHandleValue WHERE entry_id=$thisEntry";
				if(!$res = $xoopsDB->query($sql)) {
					return false;
				}
				self::recordDataChange($this->fid);
			}
		}
		return true;
	}

	// this function handles deletion of an entry in a form's datatable
	// can take a single ID or an array of IDs
	function deleteEntries($ids) {
		if(!is_array($ids)) {
			$sentID = $ids;
			$ids = array();
			$ids[0] = $sentID;
		}
		global $xoopsDB;

		$ids = array_filter($ids, 'is_numeric');
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($this->fid);
        foreach($ids as $id) {
            $existing_values = $formObject->onDeletePrep($id);
        }
		// A revision is saved before each update, so the state an entry is in now is only in the live table. Copy it to the
		// revisions before it's gone, and note the entry's groups, which are deleted too. The deletion log keeps both, since
		// they say what was deleted, and who could see it. See ai-context/activity-lists.md
		$finalRevisions = array();
		$finalOwnerGroups = array();
		if($formObject->getVar('store_revisions')) {
			foreach($ids as $id) {
				$finalOwnerGroups[$id] = (array) $this->getEntryOwnerGroups($id);
				formulize_updateRevisionData($formObject, intval($id));
				$revisions = formulize_getCurrentRevisions($formObject, $id);
				$finalRevisions[$id] = isset($revisions[$id]) ? intval($revisions[$id]) : 0;
			}
			unset($id);
		}
		$sql = "DELETE FROM " .$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id = " . implode(" OR entry_id = ", $ids);
		if(!$deleteSuccess = $xoopsDB->query($sql)) {
			return false;
		}
		self::recordDataChange($this->fid);
        foreach($ids as $id) {
            $existing_values = $formObject->onDelete($id);
        }
		$sql = "DELETE FROM " . $xoopsDB->prefix("formulize_entry_owner_groups") . " WHERE fid=".formulize_db_escape($this->fid)." AND (entry_id = " . implode(" OR entry_id = ", array_filter($ids, 'is_numeric')) . ")";
		if(!$deleteOwernshipSuccess = $xoopsDB->query($sql)) {
			print "Error: could not delete entry ownership information for form ". formulize_db_escape($this->fid) . ", entries: " . implode(", ", array_filter($ids, 'is_numeric')) . ". Check the DB queries debug info for details.";
		}
		xoops_getmodulehandler('activityLists', 'formulize')->forgetEntries($this->fid, $ids);
		if($formObject->getVar('store_revisions')) {
			global $xoopsUser;
			$uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
			$context = serialize(array("get"=>$_GET, "post"=>$_POST));
			foreach($ids as $id) {
				$sql = "INSERT INTO " . $xoopsDB->prefix("formulize_deletion_logs") . " (form_id, entry_id, user_id, context, revision_id, owner_groups) VALUES (" . formulize_db_escape($this->fid) . ", " . $id . ", " . formulize_db_escape($uid) . ", '" . formulize_db_escape($context) . "', " . $finalRevisions[$id] . ", '" . implode(",", array_map('intval', $finalOwnerGroups[$id])) . "')";
				if(!$deleteLoggingSuccess = $xoopsDB->query($sql)) {
					print "Error: could not insert delete log entry information for form " . formulize_db_escape($this->fid) . ", entry " . $id . ", user " . formulize_db_escape($uid) . ". Check the DB queries debug info for details.";
				}
			}
			unset($id);
		}
		return true;
	}

	// this function checks to see if a given entry exists
	function entryExists($id) {
		static $cachedEntryExists = array();
		if(!isset($cachedEntryExists[$this->fid][$id])) {
			global $xoopsDB;
      $form_handler = xoops_getmodulehandler('forms', 'formulize');
      $formObject = $form_handler->get($this->fid);
			$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id = " . intval($id);
			$res = $xoopsDB->query($sql);
			$row = $xoopsDB->fetchRow($res);
			if($row[0] > 0) {
				$cachedEntryExists[$this->fid][$id] = true;
			} else {
				$cachedEntryExists[$this->fid][$id] = false;
			}
		}
		return $cachedEntryExists[$this->fid][$id];
	}

	// this function gets the metadata on an entry
	// returns an array with keys 0 through 3, corresponding to creation datetime, mod datetime, creation uid, mod uid
	// intended to be called like this:
	// $data_handler = new formulizeDataHandler($fid);
    // list($creation_datetime, $mod_datetime, $creation_uid, $mod_uid) = $data_handler->getEntryMeta($entry_id);
	// if $updateCache is set, then the data should be queried for fresh, and cache reupdated
	// An entry with no metadata gets four nulls, never false, because callers unpack the result with list(). A form over
	// another table, such as System Users, has no metadata columns, so its table isn't queried. An entry that doesn't
	// exist has no row.
	function getEntryMeta($id, $updateCache = false) {
		static $cachedEntryMeta = array();
		if(!isset($cachedEntryMeta[$this->fid][$id]) OR $updateCache) {
			global $xoopsDB;
            $form_handler = xoops_getmodulehandler('forms', 'formulize');
            $formObject = $form_handler->get($this->fid);
			$cachedEntryMeta[$this->fid][$id] = array(null, null, null, null);
			if($formObject AND !$formObject->getVar('tableform')) {
				$sql = "SELECT creation_datetime, mod_datetime, creation_uid, mod_uid FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id = " . intval($id);
				if($res = $xoopsDB->query($sql) AND $row = $xoopsDB->fetchRow($res)) {
					$cachedEntryMeta[$this->fid][$id] = $row;
				}
			}
		}
		return $cachedEntryMeta[$this->fid][$id];
	}

	// this function returns the creation users for a series of entries
    function findAllUsersForEntries($ids, $scope_uids=array()) {
        return $this->getAllUsersForEntries($ids, $scope_uids);
    }
	function getAllUsersForEntries($ids, $scope_uids=array()) {
		$scopeFilter = $this->_buildScopeFilter($scope_uids);
		global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($this->fid);
		$sql = "SELECT creation_uid FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id IN (" . implode(",", array_filter($ids, 'is_numeric')) . ") $scopeFilter";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$users = array();
		while($row = $xoopsDB->fetchRow($res)) {
			$users[] = $row[0];
		}
		return $users;
	}


	/**
	 * Does an element have a value in an entry?
	 * @param int $id The entry id.
	 * @param int|string|object $element_id The element id, handle or object, or a metadata field such as creation_uid.
	 * @return bool
	 * @formulizeElement $element_id one
	 */
	function elementHasValueInEntry($id, $element_id) {
		if(isMetaDataField($element_id)) {
			$fieldName = $element_id;
		} elseif($element = _getElementObject($element_id)) {
			$fieldName = $element->getVar('ele_handle');
		} else {
			writeToFormulizeLog(array(
				'formulize_event'=>'non-fatal-formulize-error',
				'additional_info'=>'invalid field/element passed to elementHasValueInEntry method'
			));
			return false;
		}
		global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($this->fid);
		$sql = "SELECT `". $fieldName . "` FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id = " . intval($id);
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$row = $xoopsDB->fetchRow($res);
		if($row[0] != "") {
			return true;
		} else {
			return false;
		}
	}

	/**
	 * The value of an element in an entry, as it is stored in the database.
	 * @param int $id The entry id.
	 * @param int|string|object $element_id The element id, handle or object, or a metadata field such as creation_uid.
	 * @param array $scope_uids Optional. User ids the entry must have been made by. Only for when entries by the current user are searched for. All other group based scopes should use scope_group_ids.
	 * @param array $scope_group_ids Optional. Group ids the entry must belong to.
	 * @return mixed The value, or false if the element is not found or the query failed. An encrypted field's value is decrypted.
	 * @formulizeElement $element_id one
	 */
	function getElementValueInEntry($id, $element_id, $scope_uids=array(), $scope_group_ids=array()) {
		if(isMetaDataField($element_id)) {
			$fieldName = $element_id;
		} elseif($element = _getElementObject($element_id)) {
			$fieldName = $element->getVar('ele_handle');
		} else {
			writeToFormulizeLog(array(
				'formulize_event'=>'non-fatal-formulize-error',
				'additional_info'=>'invalid field/element passed to getElementValueInEntry method'
			));
			return false;
		}
		global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($this->fid);
		if(is_array($scope_uids) AND count($scope_uids)>0) {
			$scopeFilter = $this->_buildScopeFilter($scope_uids);
			$column = formulize_fieldValueSQL($fieldName, '');
			$sql = "SELECT $column FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id = " . intval($id) . $scopeFilter;
		} elseif(is_array($scope_group_ids) AND count($scope_group_ids)>0) {
			$scopeFilter = $this->_buildScopeFilter("", $scope_group_ids);
			$column = formulize_fieldValueSQL($fieldName, 't1');
			$sql = "SELECT $column FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " AS t1, " . $xoopsDB->prefix("formulize_entry_owner_groups") . " AS t2 WHERE t1.entry_id = " . intval($id) . $scopeFilter;
		} else {
			$column = formulize_fieldValueSQL($fieldName, '');
			$sql = "SELECT $column FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE entry_id = " . intval($id);
		}
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$row = $xoopsDB->fetchRow($res);
		return $row[0];
	}

	/**
	 * Find all entry IDs created by the given user(s) in this form, optionally scoped.
	 *
	 * $scope_uids should only be used when searching for entries by the current user.
	 * All other group-based scopes should be passed via $scope_group_ids.
	 *
	 * @param int|int[] $uids            UID or array of UIDs to search for
	 * @param int[]     $scope_uids      Optional: restrict to entries owned by these UIDs (user scope)
	 * @param int[]     $scope_group_ids Optional: restrict to entries owned by these groups (group scope)
	 * @return int[]|false Array of entry IDs, or false on query failure
	 */
	function findAllEntriesForUsers($uids, $scope_uids=array(), $scope_group_ids=array()) {
		return $this->getAllEntriesForUsers($uids, $scope_uids, $scope_group_ids);
	}
	function getAllEntriesForUsers($uids, $scope_uids=array(), $scope_group_ids=array()) {
		if(!is_array($uids)) {
			$uids = array($uids);
		}
		global $xoopsDB;
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($this->fid);
		if(is_array($scope_uids) AND count($scope_uids) > 0) {
			$scopeFilter = $this->_buildScopeFilter($scope_uids);
			$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE (creation_uid = " . implode(" OR creation_uid = ", array_filter($uids, 'is_numeric')) . ") $scopeFilter ORDER BY entry_id";
		} elseif(is_array($scope_group_ids) AND count($scope_group_ids)>0) {
			$scopeFilter = $this->_buildScopeFilter("", $scope_group_ids);
			$sql = "SELECT t1.entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . "AS t1, " . $xoopsDB->prefix("formulize_entry_owner_groups") . " AS t2 WHERE (t1.creation_uid = " . implode(" OR t1.creation_uid = ", array_filter($uids, 'is_numeric')) . ") $scopeFilter ORDER BY t1.entry_id";
		} else {
			$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE (creation_uid = " . implode(" OR creation_uid = ", array_filter($uids, 'is_numeric')) . ") ORDER BY entry_id";
		}
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$entries = array();
		while($row = $xoopsDB->fetchRow($res)) {
			$entries[] = $row[0];
		}
		return $entries;

	}

	/**
	 * Find the first entry ID owned by any of the given groups in this form.
	 *
	 * @param int|int[] $group_ids Group ID or array of group IDs
	 * @return int|false First matching entry ID, or false on failure
	 */
	function findFirstEntryForGroups($group_ids) {
		return $this->getEntriesForGroups($group_ids, findFirst: true);
	}
	/**
	 * Find all entry IDs owned by any of the given groups in this form.
	 *
	 * @param int|int[] $group_ids Group ID or array of group IDs
	 * @return int[]|false Array of matching entry IDs, or false on failure
	 */
	function findAllEntriesForGroups($group_ids) {
		return $this->getEntriesForGroups($group_ids, findAll: true);
	}
	function getFirstEntryForGroups($group_ids) {
		return $this->findFirstEntryForGroups($group_ids);
	}
	/**
	 * Internal implementation for group-owned entry lookup.
	 *
	 * @param int|int[] $group_ids  Group ID or array of group IDs
	 * @param bool      $findFirst  True to return only the first matching entry ID
	 * @param bool      $findAll    True to return all matching entry IDs
	 * @return int|int[]|false First entry ID (int) when $findFirst, array when $findAll, or false on failure
	 */
	function getEntriesForGroups($group_ids, $findFirst=false, $findAll=false) {
		if(!is_array($group_ids)) {
			$group_ids = array(0=>intval($group_ids));
		}

		$limit = "LIMIT 0,1";
		if($findAll) {
			$limit = "";
		}

		global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($this->fid);
		$sql = "SELECT DISTINCT(t1.entry_id) FROM ". $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " as t1, ". $xoopsDB->prefix("formulize_entry_owner_groups") ." as t2 WHERE t1.entry_id = t2.entry_id AND t2.fid=".$this->fid." AND t2.groupid IN (".implode(",",array_filter($group_ids, 'is_numeric')).") ORDER BY t1.entry_id ASC $limit";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		if($findAll) {
			$entries = array();
			while($row = $xoopsDB->fetchRow($res)) {
				$entries[] = $row[0];
			}
			return $entries;
		}
		if($xoopsDB->getRowsNum($res)==0) {
			return false;
		}
		$row = $xoopsDB->fetchRow($res);
		return $row[0];
	}


	// this function finds the first entry for a given user in the form
    function findFirstEntryForUsers($uids) {
        return $this->getFirstEntryForUsers($uids);
    }
	function getFirstEntryForUsers($uids) {
		if(!is_array($uids)) {
			$uids = array($uids);
		}
        foreach($uids as $i=>$uid) {
            if(is_object($uid)) {
                $uids[$i] = intval($uid->getVar('uid'));
            }
        }
		$scopeFilter = $this->_buildScopeFilter($uids);
		global $xoopsDB;
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($this->fid);
		$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE 1 $scopeFilter ORDER BY entry_id LIMIT 0,1"; // need where 1 so the AND at start of scopeFilter is syntactically sound
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		if($xoopsDB->getRowsNum($res)==0) {
			return false;
		}
		$row = $xoopsDB->fetchRow($res);
		return $row[0];

	}

    /**
     * The entry id of the last entry in the form with the value in the element.
     * @param int|string|object $element_id The element id, handle or object, or a metadata field such as creation_uid.
     * @param mixed $value The value to look for.
     * @param string $operator Optional. The comparison to make. Defaults to =.
     * @param array $scope_uids Optional. User ids the entry must have been made by.
     * @return int|false The entry id, or false if none was found.
     * @formulizeElement $element_id one
     */
    function findLastEntryWithValue($element_id, $value, $operator="=", $scope_uids=array()) {
        return $this->findFirstEntryWithValue($element_id, $value, $operator, $scope_uids, true);
    }

	/**
	 * The entry id of the first entry in the form with the value in the element.
	 * @param int|string|object $element_id The element id, handle or object, or a metadata field such as creation_uid.
	 * @param mixed $value The value to look for.
	 * @param string $operator Optional. The comparison to make. Defaults to =.
	 * @param array $scope_uids Optional. User ids the entry must have been made by.
	 * @param bool $desc Optional. Find the last entry instead.
	 * @return int|false The entry id, or false if none was found.
	 * @formulizeElement $element_id one
	 */
	function findFirstEntryWithValue($element_id, $value, $operator="=", $scope_uids=array(), $desc=false) {
		if(isMetaDataField($element_id)) {
			$fieldName = $element_id;
		} elseif($element = _getElementObject($element_id)) {
			$fieldName = $element->getVar('ele_handle');
		} else {
			writeToFormulizeLog(array(
				'formulize_event'=>'non-fatal-formulize-error',
				'additional_info'=>'invalid field/element passed to findFirstEntryWithValue method'
			));
			return false;
		}
		$comparisonClause = $this->buildSafeWhereClause($fieldName, $operator, $value);
		if($comparisonClause === false) {
			return false;
		}
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($this->fid);
		$scopeFilter = $this->_buildScopeFilter($scope_uids);
		$desc = $desc ? 'DESC' : '';
		$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE $comparisonClause $scopeFilter ORDER BY entry_id $desc LIMIT 0,1";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		if($xoopsDB->getRowsNum($res)==0) {
			return false;
		}
		$row = $xoopsDB->fetchRow($res);
		return $row[0];
	}

/**
	 * This function returns the requested field(s) found for the first entry in the form which matches all the specified values for the specified elements
	 * @param array $values An array of key=>value pairs, where keys are the element ids or element handles, and the values are the things to look for
	 * @param string|array $operator Optional. A string indicating the operator to use for all the specified values, or an array of operators keyed by the same element ids or handles as the values array, which is the recommended way. An array without those keys is matched to the values by position, which can mistake a position for an element id when the values are keyed by id.
	 * @param string $fieldsToReturn Optional. A field name or comma separated set of field names, or * which will be used in the SELECT clause. The field names are element handles, or metadata fields such as entry_id. Defaults to entry_id.
	 * @return mixed Returns the value of the specified field for the first entry found, or an array of all the field values if more than one field is requested, where the keys are the field names and values are the values. Returns false if no entries were found or the query failed.
	 * @formulizeElement $values keys
	 * @formulizeElement $operator keys
	 * @formulizeElement $fieldsToReturn commas
	 */
	function findFirstEntryWithAllValues($values, $operator="=", $fieldsToReturn = "entry_id") {
		return $this->findEntryOrEntriesWithAllValues($values, $operator, true, $fieldsToReturn);
	}

	/**
	 * This function returns the requested field(s) found for all the entries in the form which match all the specified values for the specified elements
	 * @param array $values An array of key=>value pairs, where keys are the element ids or element handles, and the values are the things to look for
	 * @param string|array $operator Optional. A string indicating the operator to use for all the specified values, or an array of operators keyed by the same element ids or handles as the values array, which is the recommended way. An array without those keys is matched to the values by position, which can mistake a position for an element id when the values are keyed by id.
	 * @param string $fieldsToReturn Optional. A field name or comma separated set of field names, or * which will be used in the SELECT clause. The field names are element handles, or metadata fields such as entry_id. Defaults to entry_id.
	 * @return mixed Returns an array of all entries found, keyed by entry_id if that field is one of the requested fields. Each item in the array contains an array of the requested field values, where the keys are the field names and values are the values. Returns false if no entries were found or the query failed.
	 * @formulizeElement $values keys
	 * @formulizeElement $operator keys
	 * @formulizeElement $fieldsToReturn commas
	 */
	function findAllEntriesWithAllValues($values, $operator="=", $fieldsToReturn = "entry_id") {
		return $this->findEntryOrEntriesWithAllValues($values, $operator, false, $fieldsToReturn);
	}

	/**
	 * This function returns the requested field(s) found for the first entry, or all entries, in the form which match all the specified values for the specified elements
	 * @param array $values An array of key=>value pairs, where keys are the element ids or element handles, and the values are the things to look for
	 * @param string|array $operator Optional. A string indicating the operator to use for all the specified values, or an array of operators keyed by the same element ids or handles as the values array, which is the recommended way. An array without those keys is matched to the values by position, which can mistake a position for an element id when the values are keyed by id.
	 * @param boolean $findFirstOnly Optional. A flag to indicate if only the first entry should be returned.
	 * @param string $fieldsToReturn Optional. A field name or comma separated set of field names, or * which will be used in the SELECT clause. The field names are element handles, or metadata fields such as entry_id. Defaults to entry_id.
	 * @return array Returns the value of the specified field for the first entry found, or an array of all the field values if more than one requested, where the keys are the field names and values are the values. Returns an array of records if more than the first one is requested, and in this case the array will use the entry ids as keys, as long as entry_id was a requested field. Returns null if nothing was found.  Returns false if the query failed.
	 * @formulizeElement $values keys
	 * @formulizeElement $operator keys
	 * @formulizeElement $fieldsToReturn commas
	 */
	function findEntryOrEntriesWithAllValues($values, $operator = "=", $findFirstOnly = true, $fieldsToReturn = "entry_id") {
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($this->fid);
		$findFirstEntryLimit = $findFirstOnly ? " LIMIT 0,1" : "";
		// encrypted fields come back decrypted, under their own names. With *, the decrypted copies come after the stored values, and
		// a row read by name keeps the last of two columns with the same name, which is the decrypted one
		$allElementsFormObject = $form_handler->get($this->fid, true); // with the elements shown to no one, which can be encrypted too
		$encryptedHandles = array_flip((array) $allElementsFormObject->getVar('encryptedElements'));
		$selectFields = array();
		foreach(explode(",", (string) $fieldsToReturn) as $fieldToReturn) {
			$fieldToReturn = trim($fieldToReturn);
			if($fieldToReturn === '*') {
				$selectFields[] = '*';
				foreach(array_keys($encryptedHandles) as $encryptedHandle) {
					$selectFields[] = formulize_fieldValueSQL($encryptedHandle, '')." AS `$encryptedHandle`";
				}
			} elseif(self::validateSqlIdentifier($fieldToReturn) AND ($column = formulize_fieldValueSQL($fieldToReturn, '')) !== "`$fieldToReturn`") {
				$selectFields[] = "$column AS `$fieldToReturn`";
			} else {
				$selectFields[] = formulize_db_escape($fieldToReturn);
			}
		}
		$sql = "SELECT ".implode(", ", $selectFields)."  FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE ";
		$valuesSQL = array();

		$operatorKeyCounter = 0;
		foreach($values as $elementIdOrHandle=>$value) {

				$opp = $operator;
				if(is_array($operator)) {
					if(isset($operator[$elementIdOrHandle])) {
						$opp = $operator[$elementIdOrHandle];
					} elseif(isset($operator[$operatorKeyCounter])) {
						$opp = $operator[$operatorKeyCounter];
					}
					$operatorKeyCounter++;
				}

				if(isMetaDataField($elementIdOrHandle)) {
						$fieldName = $elementIdOrHandle;
				} elseif($element = _getElementObject($elementIdOrHandle)) {
						$fieldName = $element->getVar('ele_handle');
				} else {
						writeToFormulizeLog(array(
							'formulize_event'=>'non-fatal-formulize-error',
							'additional_info'=>'invalid field/element passed to findEntryOrEntriesWithAllValues method'
						));
						continue;
				}
				$clause = $this->buildSafeWhereClause($fieldName, $opp, $value);
				if($clause === false) {
					return false; // fail closed: an invalid operator/field must not silently broaden the result set by dropping a condition
				}
				$valuesSQL[] = $clause;
		}
		if(empty($valuesSQL)) {
			return false;
		}
		$sql .= implode(' AND ', $valuesSQL)." ORDER BY entry_id $findFirstEntryLimit";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$rows = array();
		while($row = $xoopsDB->fetchArray($res)) {
			if(isset($row['entry_id'])) {
				$rows[$row['entry_id']] = $row;
			} else {
				$rows[] = $row;
			}
		}
		if($findFirstOnly) {
			if(count($rows)==0 ) { // nothing found
				return null;
			}
			$firstKey = array_key_first($rows);
			if(!is_array($rows[$firstKey]) OR count($rows[$firstKey]) > 1) { // multiple fields found, or something goofy (not an array), return the whole thing
				return $rows[$firstKey];
			} else { // one field requested, return that single value
				return $rows[$firstKey][array_key_first($rows[$firstKey])];
			}
		} else {
			return $rows ? $rows : null;
		}
	}

	/**
	 * Normalize a search operator string and validate it against the whitelist.
	 * Supports legacy NEWESTn syntax when $allowNewest is true.
	 * @param mixed $operator The operator string supplied by caller.
	 * @param bool $allowNewest Whether to allow NEWESTn pseudo-operator.
	 * @return string|false Normalized operator string, or false if invalid.
	 */
	static function normalizeSearchOperator($operator, $allowNewest = false) {
		if(!is_string($operator)) {
			return false;
		}
		$operator = strtoupper(trim(preg_replace('/\s+/', ' ', $operator)));
		if($operator === '') {
			return false;
		}
		if($allowNewest && strpos($operator, 'NEWEST') === 0) {
			$limit = trim(substr($operator, 6));
			if($limit !== '' && ctype_digit($limit)) {
				return 'newest' . $limit;
			}
			return false;
		}
		$validOperators = array(
			'=',
			'!=',
			'<>',
			'<=>',
			'<',
			'>',
			'<=',
			'>=',
			'LIKE',
			'NOT LIKE',
			'IN',
			'NOT IN',
			'IS NULL',
			'IS NOT NULL'
		);
		return in_array($operator, $validOperators, true) ? $operator : false;
	}

	/**
	 * Validate an SQL identifier for safe interpolation.
	 * @param mixed $value Candidate identifier.
	 * @return bool
	 */
	static function validateSqlIdentifier($value) {
		return is_string($value) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value);
	}

	/**
	 * Prepare an IN-list payload as a comma separated, safely escaped SQL literal list.
	 * @param mixed $value A comma-delimited string, array, or scalar input.
	 * @return string|false Comma-separated safe items (no surrounding parentheses), or false if empty/invalid.
	 */
	static function prepareValueForInOperator($value) {
		$hasOuterParentheses = false;
		if(is_string($value)) {
			$value = trim($value);
			if($value === '') {
				return false;
			}
			if(substr($value, 0, 1) === '(' && substr($value, -1) === ')') {
				$hasOuterParentheses = true;
				$value = trim(substr($value, 1, -1));
			}
			$items = explode(",", trim($value, ","));
		} elseif(is_array($value)) {
			$items = $value;
		} else {
			$items = array($value);
		}
		$preparedItems = array();
		foreach($items as $item) {
			$item = trim((string)$item);
			if($item === '') {
				continue;
			}
			if(strcasecmp($item, 'NULL') === 0) {
				$preparedItems[] = 'NULL';
			} elseif(is_numeric($item)) {
				$preparedItems[] = formulize_db_escape($item);
			} else {
				$item = trim($item, "'\"");
				$preparedItems[] = "'" . formulize_db_escape($item) . "'";
			}
		}
		if(empty($preparedItems)) {
			return false;
		}
		$result = implode(",", $preparedItems);
		return $hasOuterParentheses ? "($result)" : $result;
	}

	/**
	 * Build a safe SQL WHERE clause fragment for a single field comparison.
	 *
	 * Validates the field name as a SQL identifier and normalizes the operator. Handles
	 * NULL values, IN/NOT IN lists, LIKE wildcards, and scalar comparisons.
	 *
	 * @param string $fieldName The column name (validated as a SQL identifier) - an element handle, or a metadata field such as entry_id
	 * @param string $operator  SQL operator (=, !=, LIKE, IN, IS NULL, etc.)
	 * @param mixed  $value     The comparison value (null, scalar, or comma-delimited string for IN)
	 * @param string $tableAlias Optional. The alias of the form's table in the query, if it has one
	 * @return string|false SQL fragment like "`field` = 'value'", or false if inputs are invalid. An encrypted field is compared decrypted.
	 * @formulizeElement $fieldName one
	 */
	function buildSafeWhereClause($fieldName, $operator, $value, $tableAlias='') {
		$operator = self::normalizeSearchOperator($operator);
		if($operator === false || self::validateSqlIdentifier($fieldName) === false || ($tableAlias !== '' AND self::validateSqlIdentifier($tableAlias) === false)) {
			return false;
		}
		$column = formulize_fieldValueSQL($fieldName, $tableAlias);

		if($operator === 'IS NULL' || $operator === 'IS NOT NULL') {
			return "$column $operator";
		}

		if($value === null) {
			if($operator === '!=' || $operator === '<>' || $operator === 'NOT LIKE' || $operator === 'NOT IN') {
				return "$column IS NOT NULL";
			}
			return "$column IS NULL";
		}

		if($operator === 'IN' || $operator === 'NOT IN') {
			$inList = self::prepareValueForInOperator($value);
			if($inList === false || $inList === '') {
				return false;
			}
			$trimmedInList = trim($inList);
			if(substr($trimmedInList, 0, 1) !== '(' || substr($trimmedInList, -1) !== ')') {
				$inList = "($trimmedInList)";
			}
			return "$column $operator $inList";
		}

		$escapedValue = formulize_db_escape($value);
		if($operator === 'LIKE' || $operator === 'NOT LIKE') {
			$strValue = (string)$value;
			$prefix = (substr($strValue, 0, 1) === '%' || substr($strValue, -1) === '%') ? '' : '%';
			$escapedValue = "$prefix$escapedValue$prefix";
		}

		$quotedValue = is_numeric($escapedValue) ? $escapedValue : "\"$escapedValue\"";
		return "$column $operator $quotedValue";
	}

	/**
	 * The entry ids of all the entries in the form with the value in the element.
	 * @param int|string|object $element_id The element id, handle or object, or a metadata field such as creation_uid.
	 * @param mixed $value The value to look for.
	 * @param array $scope_uids Optional. User ids the entries must have been made by. Only for when entries by the current user are searched for. All other group based scopes should use scope_group_ids.
	 * @param array $scope_group_ids Optional. Group ids the entries must belong to.
	 * @param string $operator Optional. The comparison to make. Defaults to =.
	 * @return array|false The entry ids, or false if the element is not found or the query failed.
	 * @formulizeElement $element_id one
	 */
	function findAllEntriesWithValue($element_id, $value, $scope_uids=array(), $scope_group_ids=array(), $operator="=") {

		if(isMetaDataField($element_id)) {
			$fieldName = $element_id;
		} elseif($element = _getElementObject($element_id)) {
			$fieldName = $element->getVar('ele_handle');
		} else {
			writeToFormulizeLog(array(
				'formulize_event'=>'non-fatal-formulize-error',
				'additional_info'=>'invalid field/element passed to findAllEntriesWithValue method'
			));
			return false;
		}
		global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($this->fid);
		$useGroupScope = (!(is_array($scope_uids) AND count($scope_uids) > 0) AND is_array($scope_group_ids) AND count($scope_group_ids) > 0);
		$comparisonClause = $this->buildSafeWhereClause($fieldName, $operator, $value, ($useGroupScope ? 't1' : ''));
		if($comparisonClause === false) {
			return false;
		}
		if(is_array($scope_uids) AND count($scope_uids) > 0) {
			$scopeFilter = $this->_buildScopeFilter($scope_uids, array());
			$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE $comparisonClause $scopeFilter GROUP BY entry_id ORDER BY entry_id";
		} elseif($useGroupScope) {
			$scopeFilter = $this->_buildScopeFilter("", $scope_group_ids);
			$sql = "SELECT t1.entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " AS t1, " . $xoopsDB->prefix("formulize_entry_owner_groups") . " AS t2 WHERE $comparisonClause $scopeFilter GROUP BY t1.entry_id ORDER BY t1.entry_id";
		} else {
			$sql = "SELECT entry_id FROM " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " WHERE $comparisonClause GROUP BY entry_id ORDER BY entry_id";
		}
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$entries = array();
		while($row = $xoopsDB->fetchRow($res)) {
			$entries[] = $row[0];
		}
		return $entries;
	}

	/**
	 * All the values of a field, for the entries given.
	 * @param string $handle The element handle, or a metadata field such as creation_uid.
	 * @param int|array $entries The entry id, or an array of them.
	 * @param bool $prepValues Optional. Make the values readable, with the prepValues function.
	 * @return array|false The values, or false if no entries were given.
	 * @formulizeElement $handle one
	 */
	function findAllValuesForEntries($handle, $entries, $prepValues=false) {
		if(!is_array($entries)) {
			if(is_numeric($entries)) {
				$entries = array($entries);
			} else {
				return false;
			}
		}
		static $cachedValues = array();
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($this->fid);
		foreach($entries as $i=>$entry_id) {
            $entries[$i] = intval($entry_id); // ensure we're not getting any funny business passed in to the DB
        }
        if(!isset($cachedValues[$handle][serialize($entries)])) {
            $column = formulize_fieldValueSQL($handle, '');
            $sql = "SELECT $column AS `".str_replace('`', '', $handle)."`, `entry_id` FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')). " WHERE entry_id IN (".implode(',',array_filter($entries, 'is_numeric')).")";
            if($res = $xoopsDB->query($sql)) {
                while($array = $xoopsDB->fetchArray($res)) {
                    if($prepValues) {
                        $value = prepValues($array[$handle], $handle, $array['entry_id']);
                        $cachedValues[$handle][serialize($entries)][] = is_array($value) ? $value[0] : $value;
                    } else {
                        $cachedValues[$handle][serialize($entries)][] = $array[$handle];
                    }

                }
            } else {
                $cachedValues[$handle][serialize($entries)][] = false;
            }
        }
		$resultArray = is_array($cachedValues[$handle][serialize($entries)]) ? $cachedValues[$handle][serialize($entries)] : array();
		return $resultArray;
	}

	/**
	 * All the values of a field.
	 * @param string $handle The element handle, or a metadata field such as creation_uid.
	 * @param string $sort Optional. ASC or DESC. If left out, the values are in the order the entries were made.
	 * @param array $scope_group_ids Optional. Group ids, which limit the values to those owned by users in the groups.
	 * @param array $scope_uids Optional. User ids, which limit the values to those made by the users.
	 * @param bool $usePerGroupFilters Optional. Apply the permission filters set for the user's groups.
	 * @param string $entryIdsSQL Optional. A query selecting entry ids in this form, which limits the values to those entries. See _valuesForFieldWhere().
	 * @return array The values.
	 * @formulizeElement $handle one
	 */
	function findAllValuesForField($handle, $sort="", $scope_group_ids=array(), $scope_uids=array(), $usePerGroupFilters=false, $entryIdsSQL='') {
		// cache is keyed by fid as well as handle, because metadata handles (creation_uid, mod_uid, etc.)
		// are not unique across forms, so two forms on one page would otherwise share each other's values.
		// The entries a read is limited to are part of the key too, so a limited read and an unlimited one never share values.
		static $cachedValues = array();
		global $xoopsDB;
		$cacheFid = intval($this->fid);
		$cacheHandle = $entryIdsSQL ? $handle.'-'.md5($entryIdsSQL) : $handle;
		if(!isset($cachedValues[$cacheFid][$cacheHandle])) {
			$column = formulize_fieldValueSQL($handle, 'f');
			if($sort=="ASC") {
				$sort = " ORDER BY $column ASC";
			} elseif($sort =="DESC") {
				$sort = " ORDER BY $column DESC";
			} else {
                $sort = "";
            }
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$formObject = $form_handler->get($this->fid);
			$where = $this->_valuesForFieldWhere($scope_group_ids, $scope_uids, $usePerGroupFilters, $entryIdsSQL);
			$sql = "SELECT $column AS `$handle`, f.`entry_id` FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." AS f $where $sort";
			if($res = $xoopsDB->query($sql)) {
				while($array = $xoopsDB->fetchArray($res)) {
					$cachedValues[$cacheFid][$cacheHandle][$array['entry_id']] = $array[$handle];
				}
			} else {
				$cachedValues[$cacheFid][$cacheHandle] = false;
			}
		}
		return $cachedValues[$cacheFid][$cacheHandle];
	}

	/**
	 * The distinct values stored in a field that contain a term, in the entries a scope allows, sorted, and at most a
	 * certain number of them. For the Search box, which shows the values that match what someone types, so it asks
	 * the database for those rather than reading every value in the form.
	 * @param string $handle The element handle
	 * @param string $term Optional. Only values containing this. Blank for any value.
	 * @param int $maxValues Optional. At most this many. 0 for no limit.
	 * @param array $scope_group_ids As in findAllValuesForField()
	 * @param array $scope_uids As in findAllValuesForField()
	 * @param bool $usePerGroupFilters As in findAllValuesForField()
	 * @param string $entryIdsSQL As in findAllValuesForField()
	 * @return array|bool The values, or false if they could not be read
	 */
	function findDistinctValuesForField($handle, $term="", $maxValues=0, $scope_group_ids=array(), $scope_uids=array(), $usePerGroupFilters=false, $entryIdsSQL='') {
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$formObject = $form_handler->get($this->fid)) {
			return false;
		}
		if(!isMetaDataField($handle) AND _getElementObject($handle) === false) {
			return false;
		}
		$handle = str_replace('`', '', (string) $handle);
		$column = formulize_fieldValueSQL($handle, 'f');
		$where = $this->_valuesForFieldWhere($scope_group_ids, $scope_uids, $usePerGroupFilters, $entryIdsSQL);
		$where = $where ? $where." AND " : "WHERE ";
		$where .= "$column IS NOT NULL AND $column != ''";
		if((string) $term !== '') {
			// the term is matched as it is, so its own % and _ are not wildcards
			$likeTerm = str_replace(array("\\", "%", "_"), array("\\\\", "\\%", "\\_"), (string) $term);
			$where .= " AND $column LIKE '%".formulize_db_escape($likeTerm)."%'";
		}
		$limit = intval($maxValues) > 0 ? " LIMIT ".intval($maxValues) : "";
		$sql = "SELECT DISTINCT $column FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." AS f $where ORDER BY $column ASC$limit";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$values = array();
		while($row = $xoopsDB->fetchRow($res)) {
			$values[] = $row[0];
		}
		return $values;
	}

	/**
	 * The distinct text people typed into an element's Other box, in the entries a scope allows, and only where the entry
	 * still has the Other option chosen. Filters offer these alongside the element's own options.
	 * @param string $handle The element handle
	 * @param string $term Optional. Only text containing this. Blank for any text.
	 * @param int $maxValues Optional. At most this many. 0 for no limit.
	 * @param array $scope_group_ids As in findAllValuesForField()
	 * @param array $scope_uids As in findAllValuesForField()
	 * @param bool $usePerGroupFilters As in findAllValuesForField()
	 * @param string $entryIdsSQL As in findAllValuesForField()
	 * @return array|bool The text, as it is stored, sorted, or false if it could not be read
	 * @formulizeElement $handle one
	 */
	function findDistinctOtherTextsForElement($handle, $term="", $maxValues=0, $scope_group_ids=array(), $scope_uids=array(), $usePerGroupFilters=false, $entryIdsSQL='') {
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$formObject = $form_handler->get($this->fid)) {
			return false;
		}
		if(!($elementObject = _getElementObject($handle)) OR $elementObject->getVar('id_form') != $this->fid) {
			return false;
		}
		$handle = str_replace('`', '', (string) $elementObject->getVar('ele_handle'));
		$where = $this->_valuesForFieldWhere($scope_group_ids, $scope_uids, $usePerGroupFilters, $entryIdsSQL);
		$where = $where ? $where." AND " : "WHERE ";
		// an entry that no longer has the Other option chosen can still have text left from before, which isn't its value
		$where .= "o.ele_id = ".intval($elementObject->getVar('ele_id'))." AND o.other_text != '' AND f.`$handle` LIKE '%{OTHER|%'";
		if((string) $term !== '') {
			// the term is matched as it is, so its own % and _ are not wildcards
			$likeTerm = str_replace(array("\\", "%", "_"), array("\\\\", "\\%", "\\_"), (string) $term);
			$where .= " AND o.other_text LIKE '%".formulize_db_escape($likeTerm)."%'";
		}
		$limit = intval($maxValues) > 0 ? " LIMIT ".intval($maxValues) : "";
		$sql = "SELECT DISTINCT o.other_text FROM ".$xoopsDB->prefix("formulize_other")." AS o
			INNER JOIN ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." AS f ON f.entry_id = o.id_req
			$where ORDER BY o.other_text ASC$limit";
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$texts = array();
		while($row = $xoopsDB->fetchRow($res)) {
			$texts[] = $row[0];
		}
		return $texts;
	}

	/**
	 * The WHERE clause that limits a read of a field's values to the entries a scope allows, shared by
	 * findAllValuesForField(), findDistinctValuesForField() and findDistinctOtherTextsForElement(). The form's table is aliased f.
	 * @param string $entryIdsSQL Optional. A query selecting entry ids in this form, such as the entries a list is showing,
	 * from formulize_listEntriesSQLForColumn(). Only those entries are read. It's SQL the server built, never anything from
	 * the request, and it's used as it is.
	 * @return string The clause, starting with WHERE, or empty if nothing limits the entries
	 */
	function _valuesForFieldWhere($scope_group_ids=array(), $scope_uids=array(), $usePerGroupFilters=false, $entryIdsSQL='') {
		global $xoopsDB;
		$scope = '';
		if(is_array($scope_group_ids) AND count($scope_group_ids)>0) {
			$scopeWhere = array();
			$scope_group_ids = array_unique($scope_group_ids);
			foreach($scope_group_ids as $gid) {
				if(is_numeric($gid)) {
					$scopeWhere[] = " eog.groupid = $gid ";
				}
			}
			if(count($scopeWhere)>0) {
				$scope = "WHERE EXISTS(SELECT 1 FROM ".$xoopsDB->prefix("formulize_entry_owner_groups")." AS eog WHERE eog.fid = ".$this->fid." AND eog.entry_id = f.entry_id AND (".implode('OR',$scopeWhere)."))";
			}
		}
		$uidFilter = $this->_buildScopeFilter($scope_uids);
		$uidFilter = $scope ? $uidFilter : str_replace(' AND ', ' WHERE ', $uidFilter);
		$uidFilter = str_replace('creation_uid', 'f.creation_uid', $uidFilter);
		$perGroupFilters = "";
		if($usePerGroupFilters) {
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$perGroupFilters = $form_handler->getPerGroupFilterWhereClause($this->fid, 'f');
			if(!$scope AND !$uidFilter) {
				$perGroupFilters = "WHERE 1 ".$perGroupFilters;
			}
		}
		$where = trim("$scope $uidFilter $perGroupFilters");
		if($entryIdsSQL) {
			$where .= ($where ? " AND " : "WHERE ")."f.entry_id IN ($entryIdsSQL)";
		}
		return $where;
	}

	function _buildScopeFilter($scope_uids, $scope_group_ids=array()) {
		if(is_array($scope_uids)) {
			if(count($scope_uids) > 0) {
				$scopeFilter = " AND (creation_uid = " . implode(" OR creation_uid = ", array_filter($scope_uids, 'is_numeric')) . ")";
			} else {
				$scopeFilter = "";
			}
		} elseif(is_array($scope_group_ids)) {
			if(count($scope_group_ids) > 0) {
			  $scopeFilter = " AND (t2.groupid IN (".implode(",", array_filter($scope_group_ids, 'is_numeric')).") AND t2.entry_id=t1.entry_id AND t2.fid=".intval($this->fid).")";
			} else {
				$scopeFilter = "";
			}
		} else {
			$scopeFilter = "";
		}
		return $scopeFilter;
	}

	// derive the owner groups and write them to the owner groups table
	// $uids and $entryids MUST BE PARALLEL, either single ids, or arrays with multiple users and entries. Single uid with array of entries won't work, needs array of repeated uid in that case, kinda dumb, but that's how it works
	// arrays must start with 0 key and increase sequentially (no gaps, no associative keys, etc)
	// all groups the user is a member of are written to the database, regardless of their current permission on the form
	// interpretation of permissions is to be done when reading this information, to allow for more flexibility
    // $update is deprecated
	function setEntryOwnerGroups($uids, $entryids, $update=false) {
        if($entryids === false) {
            return false;
        }
		global $xoopsDB;
		if(!is_array($uids)) {
			$tempuids = $uids;
			$uids = array();
			$uids[] = $tempuids;
		}
		if(!is_array($entryids)) {
			$tempentryids = $entryids;
			$entryids = array();
			$entryids[] = $tempentryids;
		}
		if(count((array) $uids) != count((array) $entryids)) {
			return false;
		}
        $update = false;
        // check if there is any ownership info for any entry we're setting details for
        // if so, then we need to clear existing ownership info, update creation users
        if($this->getEntryOwnerGroups($entryids)) {
            $update = true;
        }
		// ownership decides which linked entries users can see, so this is a change to the form's data
		// nothing below reads linked entries, so recording it before the writes covers every exit
		self::recordDataChange($this->fid);
		if($update) { // clear the ownership records for these entries first...
		  $ownerClearSQL = "DELETE FROM	".$xoopsDB->prefix("formulize_entry_owner_groups") . " WHERE `fid` = ".$this->fid." AND `entry_id` IN (";
		  $start = true;
		  foreach($entryids as $thisEntryId) {
			$ownerClearSQL .= $start ? intval($thisEntryId) : ", ".intval($thisEntryId);
			$start = false;
		  }
		  $ownerClearSQL .= ")";
		  if(!$clearResult = $xoopsDB->queryF($ownerClearSQL)) {
			return false;
		  }
		  // update the entry's creation and modification user ids
		  $form_handler = xoops_getmodulehandler('forms', 'formulize');
		  $formObject = $form_handler->get($this->fid);
		  for($i=0;$i<count((array) $uids);$i++) { // loop through all the users
			$uidUpdateSQL = "UPDATE ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." SET `creation_uid` = ".intval($uids[$i])." WHERE `entry_id` = ".intval($entryids[$i]);
			if(!$uidUpdateResult = $xoopsDB->queryF($uidUpdateSQL)) {
				return false;
			}
		  }
		}
		$start = true;
		$ownerInsertSQLArray = array();
		$ownerInsertSQLBase = "INSERT INTO " . $xoopsDB->prefix("formulize_entry_owner_groups") . " (`fid`, `entry_id`, `groupid`) VALUES ";
		$ownerInsertSQLCurrent = $ownerInsertSQLBase;
		for($i=0;$i<count((array) $uids);$i++) { // loop through all the users
			$ownerGroups = array();
			if($uids[$i]) { // get the user's group
				$member_handler =& xoops_gethandler('member');
				$creationUser = $member_handler->getUser($uids[$i]);
				if(is_object($creationUser)) {
					$ownerGroups = $creationUser->getGroups();
				} else {
					$ownerGroups[] = XOOPS_GROUP_ANONYMOUS;
				}
			} else {
				$ownerGroups[] = XOOPS_GROUP_ANONYMOUS;
			}
			foreach($ownerGroups as $index=>$thisGroup) { // add this user's groups and this entry id to the insert statement
				if(!$start) {
					$ownerInsertSQLCurrent .= ", "; // add a comma between successive inserts
				}
				$start = false;
				$ownerInsertSQLCurrent .= "('".$this->fid."', '".intval($entryids[$i])."', '".intval($thisGroup)."')";
			}
			if(strlen($ownerInsertSQLCurrent) > 250000) {
				$ownerInsertSQLArray[] = $ownerInsertSQLCurrent;
				$ownerInsertSQLCurrent = $ownerInsertSQLBase;
				$start = true;
			}
		}
		if(!$start) {
			$ownerInsertSQLArray[] = $ownerInsertSQLCurrent;
		}
		foreach($ownerInsertSQLArray as $ownerInsertSQL) {
			if(!$ownerInsertRes = $xoopsDB->queryF($ownerInsertSQL)) {
				return false;
			}
		}
		return true;
	}

	// This function returns the entry_owner_groups for the given entry
	// if no entry is specified, then returns all groups that have entries on this form
	// remember that all groups the creator was a member of at the time of creation will be returned...interpretation of which groups are important must still be performed in logic once this info has been retrieved
	function getEntryOwnerGroups($entry_id=0) {
		static $cachedEntryOwnerGroups = array();
        global $xoopsDB;
        if($entry_id == 'new') {
            global $xoopsUser;
            return $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
        }
        // if we're checking a series of entries, just return true/false for whether there's any ownership info for any of them
        // this is an internal feature used by setEntryOwnerGroups
        if(is_array($entry_id)) {
            $entryFilter = " AND entry_id IN (".implode(", ", array_filter($entry_id, 'is_numeric')).") ";
            $sql = "SELECT DISTINCT(groupid) FROM ".$xoopsDB->prefix("formulize_entry_owner_groups") . " WHERE fid='".$this->fid."' $entryFilter ORDER BY groupid";
            if($res = $xoopsDB->query($sql)) {
                return $xoopsDB->getRowsNum($res);
            } else {
                return false;
            }
        } else {
            $entry_id = intval($entry_id);
            if(!isset($cachedEntryOwnerGroups[$this->fid][$entry_id]) OR $cachedEntryOwnerGroups[$this->fid][$entry_id] === false OR $cachedEntryOwnerGroups[$this->fid][$entry_id] === array()) {
                $entryFilter = $entry_id ? " AND entry_id='".intval($entry_id)."' " : ""; // when making strings that get dropped into others, good habit is to leave spaces at ends
                $sql = "SELECT DISTINCT(groupid) FROM ".$xoopsDB->prefix("formulize_entry_owner_groups") . " WHERE fid='".$this->fid."' $entryFilter ORDER BY groupid";
                if($res = $xoopsDB->query($sql)) {
                    $groupArray = array();
                    while($row = $xoopsDB->fetchRow($res)) {
                        $groupArray[] = $row[0];
                    }
                    $cachedEntryOwnerGroups[$this->fid][$entry_id]=$groupArray;
                } else {
                    $cachedEntryOwnerGroups[$this->fid][$entry_id]=false;
                }
            }
            return $cachedEntryOwnerGroups[$this->fid][$entry_id];
        }

	}

	/**
	 * Write a set of values to an entry in a form's data table
	 * @param int|string $entry_id The entry that we are writing to, or 'new' for a new entry
	 * @param array $values An array of key-value pairs, where the keys are the element handles or element ids of the fields we are writing to, and the values are the values we are writing. The array must use all ids or all handles as the keys. Cannot mix and match!
	 * @param boolean|int $proxyUser Optional. The user id of the user who is to be recorded as creating/updating this entry, or false if the currently active user should be used
	 * @param boolean $forceUpdate Optional. True/false to indicate if the query should be written even on a GET request. Defaults to false (so data is only written on POST requests)
	 * @param boolean $update_metadata Optional. True/false to indicate if the metadata of the entry should be updated (is set to false when updating derived values for example).
	 * @formulizeElement $values keys
	 */
	function writeEntry($entry_id, $values, $proxyUser=false, $forceUpdate=false, $update_metadata=true) {

		$is_new_entry = ($entry_id == 'new');
		global $xoopsDB, $xoopsUser, $formulize_existingValues;
		$uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($this->fid);
		$mod_uid = ($entry_id != 'new' AND is_numeric($proxyUser)) ? intval($proxyUser) : intval($uid);
		if(isset($GLOBALS['formulize_overrideProxyUser'])) {
      $creation_uid = intval($GLOBALS['formulize_overrideProxyUser']);
    } else {
			$creation_uid = is_numeric($proxyUser) ? intval($proxyUser) : intval($uid);
		}
		static $cachedMaps = array();
    static $cachedDataTypeMaps = array();
		$mapIDs = true; // assume we're mapping elements based on their IDs, because the values array is based on ids as keys
		foreach(array_keys($values) as $thisKey) { // check the values array keys
			if(!is_numeric($thisKey)) { // if we find a non numeric key, then we must map based on handles instead
				$mapIDs = false;
				break;
			}
		}

		// entries_are_groups forms build their entry-group names as "{PI value} - {Category}", so a
		// hyphen in the PI value would collide with the " - " separator. Recast hyphens in the PI value
		// to underscores (silently) before storing. $values may be keyed by element id or by handle,
		// so cover whichever key addresses the PI element.
		if($formObject AND $formObject->getVar('entries_are_groups') AND ($piEleId = intval($formObject->getVar('pi')))) {
			$piElementObj = xoops_getmodulehandler('elements', 'formulize')->get($piEleId);
			$piHandle = $piElementObj ? $piElementObj->getVar('ele_handle') : null;
			foreach(array($piEleId, $piHandle) as $piKey) {
				if($piKey !== null AND isset($values[$piKey]) AND is_string($values[$piKey])) {
					$values[$piKey] = str_replace('-', '_', $values[$piKey]);
				}
			}
		}

    $encrypt_element_handles = array(); // array of element handles which should be encrypted

		// get handle/id equivalents directly from database in one query, since we'll need them later
		// much more efficient to do it this way than query for all the element objects, for instance.
		if(!isset($cachedMaps[$this->fid][$mapIDs])) {
			$handleElementMapSQL = "SELECT ele_handle, ele_id, ele_encrypt FROM ".$xoopsDB->prefix("formulize") . " WHERE id_form=".intval($this->fid);
			if(!$handleElementMapRes = $xoopsDB->query($handleElementMapSQL)) {
				return false;
			}
			$handleElementMap = array();
			while($handleElementMapArray = $xoopsDB->fetchArray($handleElementMapRes)) {
				switch($mapIDs) {
					case true:
						$handleElementMap[$handleElementMapArray['ele_id']] = $handleElementMapArray['ele_handle'];
						break;
					case false:
						$handleElementMap[$handleElementMapArray['ele_handle']] = $handleElementMapArray['ele_handle'];
						break;
				}
				if ($handleElementMapArray['ele_encrypt']) {
						// if this element should be encrypted in the database, save its handle into the encrypted element handle array
						$encrypt_element_handles[] = $handleElementMapArray['ele_handle'];
				}
			}
			$cachedMaps[$this->fid][$mapIDs] = $handleElementMap;
			// also, gather once all the data types for the fid in question
			$cachedDataTypeMaps[$this->fid] = $this->gatherDataTypes(); // cannot write this directly to the object property, do that below, because statics live in this method and ARE SHARED ACROSS ALL OBJECTS. Properties are unique to the object, so we must instantiate this as a static, same as the element maps, then assign to the property below.
		}
    if(count((array) $this->dataTypeMap)==0) {
      $this->dataTypeMap = $cachedDataTypeMaps[$this->fid]; // now assign the value of the property, based on the cached static array
		}
		if(!isset($handleElementMap)) {
			$handleElementMap = $cachedMaps[$this->fid][$mapIDs];
		}

		// convert the value array keys from IDs to handles if necessary
		if($mapIDs) {
			$element_values = array();
			foreach ($values as $key => $value) {
				$element_values[$handleElementMap[$key]] = $value;
			}
		} else {
			$element_values = $values;
		}

    // if it is a "new" entry, set default values
		if(!is_numeric($entry_id) AND $entry_id == "new") {
			$element_values = addDefaultValuesToDataToWrite($element_values, $this->fid);
		}

		// remove legacy {WRITEASNULL} values that may have been set in the $element_values (by prepDataForWrite and related functions/methods)
		foreach ($element_values as $key => $value) {
			if ($value === "{WRITEASNULL}") {
				$element_values[$key] = null;
			}
		}

		// Other options: what people type into an Other box is kept in the formulize_other table, not the data table. A value can carry
		// it after its Other option, as {OTHER|30}:text, so separate it out here, and save it once the entry is written. The data table
		// and procedures get the Other option on its own, as they always have, and procedures get the text in $otherValues.
		$otherElements = $this->getOtherElements(); // handle => element id, for the elements with an Other option
		$storedOtherTexts = array();
		$otherValues = null;
		if($otherElements) {
			$storedOtherTexts = $this->getOtherTexts($entry_id, $otherElements);
			list($element_values, $givenOtherTexts) = $this->separateOtherTexts($element_values, $otherElements);
			$otherValues = $givenOtherTexts + $storedOtherTexts;
		}

		// call a hook which can modify the values before saving. If it returns false, then return null up the chain.
		list($element_values, $existing_values) = $formObject->onBeforeSave($entry_id, $element_values, $otherValues, $storedOtherTexts);
		if ($element_values === false) { return null; }

		// work out the Other text to save, from the values and from $otherValues as the procedure left it
		$otherTextChanges = array();
		if($otherElements) {
			$procedureOtherValues = (isset($element_values['otherValues']) AND is_array($element_values['otherValues'])) ? $element_values['otherValues'] : array();
			unset($element_values['otherValues']);
			list($element_values, $otherValues, $otherTextChanges) = $this->resolveOtherTexts($element_values, $otherElements, $procedureOtherValues, $storedOtherTexts);
		}

		// ensure the hook has not created any invalid element handles because that would cause the sql query to fail
		// note that array_flip means the map will be using the handles as keys, and so the intersect will exclude any values that are not valid handles for the form.
		$element_values = array_intersect_key($element_values, array_flip($handleElementMap));

		// don't write things that are unchanged from their current state in the database
		// and setup an array to save a clean copy of the original values before the escaping for writing to DB, so we can use these later in "on after save"
    $clean_element_values = array();
		foreach($element_values as $evHandle=>$thisElementValue) {
			$thisElementValue = correctStringIntFloatTypes($thisElementValue);
			$clean_element_values[$evHandle] = $thisElementValue; // set the clean values to reflect any changes we made to the values for comparison purposes
			$thisElementValue = $thisElementValue === "{WRITEASNULL}" ? null : $thisElementValue; // on before save could have introduced legacy term for null
			if(array_key_exists($evHandle, $existing_values) AND $existing_values[$evHandle] === $thisElementValue) {
				unset($element_values[$evHandle]);
			}
		}

		// no values to save, which may be caused by the onBeforeSave() handler deleting all of the values, or nothing has changed from the state in the database, so return null up the chain.
		// A change to the text in an Other box is a change to the entry, even when nothing in the data table changed.
    if (0 == count((array) $element_values) AND !$otherTextChanges) {
      return null;
    }

		// escape field names and values before writing to database
		$aesKeySQL = formulize_aesKeySQL(); // a session variable that holds the key, see icms_db_Connection::aesKeySQL()
		foreach ($element_values as $key => $value) {
			$encrypt_this = in_array($key, $encrypt_element_handles);
			unset($element_values[$key]);   // since field name is not escaped, remove from array
			$key = "`".formulize_db_escape($key)."`";                // escape field name
			$element_values[$key] = $this->formatValueForQuery($key, $value, $entry_id);
			if ($encrypt_this) {
				// this element should be encrypted. note that the actual value is quoted and escapted already
				$element_values[$key] = "AES_ENCRYPT({$element_values[$key]}, $aesKeySQL)";
			}
		}

		// setup various metadata values...
		if ($update_metadata or "new" == $entry_id) {
			// update entry metadata
			$element_values["`mod_datetime`"]   = "NOW()";
			$element_values["`mod_uid`"]        = $mod_uid;
			// setting the mod_datetime in clean_element_values is not possible atm because NOW() gets resolved by the DB, so we would have to lookup the post-write value to get the correct datetime!
			// if/when we move to declaring the mod-datetime as a UTC value, in PHP, and writing that, then we could do this
			$clean_element_values['mod_uid'] = $mod_uid;
		}

		// prepare query to write a new record
		if ($entry_id == "new") {
			// set metadata for new record
			$element_values["`creation_datetime`"]  = "NOW()";
			$element_values["`creation_uid`"]       = $creation_uid;
			// see comment above about mod_datetime, same issue for creation_datetime.
			$clean_element_values['creation_uid'] = $creation_uid;
			if($uid==0) {
				foreach($_SESSION as $sessionVariable=>$value) {
					if(substr($sessionVariable, 0, 19) == 'formulize_passCode_' AND is_numeric(str_replace('formulize_passCode_', '', $sessionVariable))) {
						$sid = str_replace('formulize_passCode_', '', $sessionVariable);
						$screen_handler = xoops_getmodulehandler('screen','formulize');
						$screenObject = $screen_handler->get($sid);
						$passcodeFid = $screenObject->getVar('fid');
						if(in_array('anon_passcode_'.$passcodeFid, $handleElementMap)) { // passcode field exists in this data table, so we need to write the passcode to the entry
							$element_values['anon_passcode_'.$passcodeFid] = $this->formatValueForQuery('anon_passcode_'.$sid, $value, $entry_id);
						}
					}
				}
			}
			$sql = "INSERT INTO ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." (".implode(", ", array_keys($element_values)).") VALUES (".implode(", ", array_values($element_values)).")";
			$entry_to_return = "";

		// prepare query to update existing record
    } else {
			if (!function_exists("make_sql_set_values")) {
				function make_sql_set_values($field, $value) {
						return "$field = $value";
				}
			}
      $sql_set_values = array_map("make_sql_set_values", array_keys($element_values), array_values($element_values));
			$sql = "UPDATE " . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) .  " SET ".implode(", ", $sql_set_values)." WHERE entry_id = ".intval($entry_id);
			$entry_to_return = intval($entry_id);
		}

		// there's nothing for the data table when only the text in an Other box changed and the metadata isn't being updated
		if(count($element_values) > 0) {
			formulize_updateRevisionData($formObject, $entry_to_return, $forceUpdate);

			if($forceUpdate) {
				if(!$res = $xoopsDB->queryF($sql)) {
					throw new Exception("Your data could not be saved in the database.  This was the query that failed:<br>$sql<br>Query was forced and still failed so the SQL is probably bad.<br>".$xoopsDB->error());
				}
			} elseif(!$res = $xoopsDB->query($sql)) {
				throw new Exception("Your data could not be saved in the database.  This was the query that failed:<br>$sql<br>".$xoopsDB->error());
			}
		}
		self::recordDataChange($this->fid);

		if($entry_to_return) {
      $this->updateCaches($entry_to_return);
    } else {
			$entry_to_return = $xoopsDB->getInsertId();
		}

		// now that the entry has its id, save the text typed into its Other boxes
		if($otherTextChanges) {
			$this->writeOtherTexts($entry_to_return, $otherTextChanges, $otherElements, $forceUpdate);
		}

		writeToFormulizeLog(array(
			'formulize_event' => 'saving-data',
			'user_id'=>($xoopsUser ? $xoopsUser->getVar('uid') : 0),
			'form_id' => $this->fid,
			'entry_id' => $entry_to_return,
			'additional_info' => ($is_new_entry ? 'new_entry' : ''),
		));

		// if we wrote any {ID} values to the DB that should become the entry id number of the record, update them now to match the actual entry_id
		if($writePrimaryKeyToElements = array_keys($element_values, "'{ID}'", true)) {
			$pkSQL = "UPDATE ". $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) .  " SET ".implode(" = entry_id, ", $writePrimaryKeyToElements)." = entry_id WHERE entry_id = $entry_to_return";
			if($forceUpdate) {
				if(!$res = $xoopsDB->queryF($pkSQL)) {
					throw new Exception("Could not record entry id value for {ID} requested in element(s) ".implode(", ",$writePrimaryKeyToElements).". This was the query that failed:<br>$pkSQL<br>Query was forced and still failed so the SQL is probably bad.<br>".$xoopsDB->error());
				}
			} elseif(!$res = $xoopsDB->query($pkSQL)) {
				throw new Exception("Could not record entry id value for {ID} requested in element(s) ".implode(", ",$writePrimaryKeyToElements).". This was the query that failed:<br>$pkSQL<br>".$xoopsDB->error());
			}
			// update the officially recorded value that was saved since we've just done a last minute swap (otherwise the officially saved value would be {ID} which isn't correct now)
			foreach($writePrimaryKeyToElements as $wpkElementHandle) {
				$clean_element_values[$wpkElementHandle] = $entry_to_return;
			}
		}

		if($entry_id != "new") {
			// remove any entry-editing lock that may be in place for this record, since it was just saved successfully...a new lock can now be placed on the entry the next time any element from the form, for this entry, is rendered.
      $lock_file_name = formulize_entryLockFileName($entry_id, $formObject->getVar('id_form'));
      if (file_exists($lock_file_name)) {
        unlink($lock_file_name);
			}
			// cache copies of what the state of the data was before and after save, for reference elsewhere (ie: when processing notifications)
			if(!isset($formulize_existingValues[$this->fid][$entry_id]['before_save'])) {
				// cache the existing values only on first run through, because we might end up here again a few times because of derived values and save handlers and so on
				$formulize_existingValues[$this->fid][$entry_id]['before_save'] = $existing_values;
			}
			$formulize_existingValues[$this->fid][$entry_id]['after_save'] = $clean_element_values;
		}

		$formObject->onAfterSave($entry_to_return, $clean_element_values, $existing_values, $entry_id, $otherValues, $storedOtherTexts); // the original entry id will be 'new' if new save

		return $entry_to_return;
	}

    /**
     * Is a field in this form's data table a date?
     * @param string $key The field's name - an element handle, or a metadata field such as creation_datetime - with or without backticks.
     * @return bool
     * @formulizeElement $key one
     */
    function dataTypeIsDate($key) {
        if(count((array) $this->dataTypeMap)==0) {
            $this->dataTypeMap = $this->gatherDataTypes();
        }
        $key = trim($key, "`");
        if(stripos($this->dataTypeMap[$key], "date") !== false) {
            return true;
        }
        return false; // no it's not
    }

    /**
     * Is a field in this form's data table numeric?
     * @param string $key The field's name - an element handle, or a metadata field such as creation_uid - with or without backticks.
     * @return bool
     * @formulizeElement $key one
     */
    function dataTypeIsNumeric($key) {
        if(count((array) $this->dataTypeMap)==0) {
            $this->dataTypeMap = $this->gatherDataTypes();
        }
        $key = trim($key, "`");
        if(stripos($this->dataTypeMap[$key], "int") !== false
           OR stripos($this->dataTypeMap[$key], "decimal") !== false
           OR stripos($this->dataTypeMap[$key], "numeric") !== false
           OR stripos($this->dataTypeMap[$key], "float") !== false
           OR stripos($this->dataTypeMap[$key], "double") !== false) {
            return true; // yes it is
        }
        return false; // no it's not
    }

    function gatherDataTypes() {
        if(count((array) $this->dataTypeMap)!=0) {
            return $this->dataTypeMap;
        }
        global $xoopsDB;
        $dataTypeMap = array();
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($this->fid);
        $dataTypeSQL = "SELECT information_schema.columns.data_type, information_schema.columns.column_name FROM information_schema.columns WHERE information_schema.columns.table_schema = '".SDATA_DB_NAME."' AND information_schema.columns.table_name = '".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))."'";
        if($dataTypeRes = $xoopsDB->query($dataTypeSQL)) {
            while($dataTypeRow = $xoopsDB->fetchRow($dataTypeRes)) {
                $dataTypeMap[$dataTypeRow[1]] = $dataTypeRow[0];
            }
        } else {
            print "Error: could not retrieve datatypes for form ".$this->fid." with this SQL: $dataTypeSQL<br>".$xoopsDB->error();
            exit();
        }
        return $dataTypeMap;
    }


		/**
		 * Format a given value for inclusion in a DB insert or update query, based on the data type of the element, and the numeric or string value of the data
		 *
		 * Also handle special cases of { } terms that we know how to handle
		 *
		 * @param string $field The name of the field in the database (element handle).
		 * @param mixed $value The value we're going to try and insert into the DB for the given field
		 * @param mixed $entry_id Optional. The entry id of the record we're inserting this data to, or 'new' to represent a new entry
		 * @return string A valid string for using in a SQL query to insert/update the value of the field in the database
		 * @formulizeElement $field one
		 */
    function formatValueForQuery($field, $value, $entry_id = null) {
			if ("{WRITEASNULL}" === $value or null === $value) {
				return "NULL";
			} elseif("{SEQUENCE}" === $value) {
				global $xoopsDB;
				$element_handler = xoops_getmodulehandler('elements','formulize');
				$form_handler = xoops_getmodulehandler('forms','formulize');
				$elementObject = $element_handler->get(trim($field, "`"));
				$formObject = $form_handler->get($elementObject->getVar('id_form'));
				return "(SELECT CASE WHEN MAX(seqquerytable.$field) > 0 THEN (MAX(seqquerytable.$field) + 1) ELSE 1 END FROM ".$xoopsDB->prefix('formulize_'.$formObject->getVar('form_handle'))." as seqquerytable)";
			} elseif("{ID}" === $value AND is_numeric($entry_id)) {
				return intval($entry_id);
			} else {
				// if this element has a numeric type in the DB, no quotes
				if($this->dataTypeIsNumeric($field)) {
					if(is_numeric($value)) {
							return formulize_db_escape($value);
					} else { // non numeric values cannot be written to a numeric field, so NULL them
							return "NULL";
					}
				} elseif($this->dataTypeIsDate($field) AND (!$value OR $value == _DATE_DEFAULT OR $value == '0000-00-00')) {
					return "NULL";
				}
			}
			return "'".formulize_db_escape($value)."'";
    }

	// this function updates relevant caches after data has been updated in the database
	function updateCaches($id) {
		//so far, only metadata cache is affected
		$this->getEntryMeta($id, true);
	}

	/**
	 * Change radio button data to checkbox format, for when a radio button element is converted to checkboxes.
	 * @param int|string|object $element The element id, handle or object.
	 * @return bool False if the data could not be changed.
	 * @formulizeElement $element one
	 */
	function convertRadioDataToCheckbox($element) {
		if(!$element = _getElementObject($element)) {
			return false;
		}
		global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($this->fid);
		// Checkboxes require text datatype. If the radio button was set to a numeric type,
		// we need to change the datatype to text BEFORE converting, otherwise the checkbox
		// string values (with *=+*: prefix) will be truncated to 0 when saved.
		if($element->hasNumericDataType()) {
			$elementHandle = $element->getVar('ele_handle');
			if(!$form_handler->updateField($element, $elementHandle, "text")) {
				return false;
			}
		}
		// need to add *=+*: to the front of all the options
		$sql = "UPDATE ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')). " SET `".$element->getVar('ele_handle')."` = CONCAT(\"*=+*:\", `".$element->getVar('ele_handle')."`)";
		if(!$res = $xoopsDB->queryF($sql)) {
			return false;
		}
		self::recordDataChange($this->fid);
		return true;
	}

	/**
	 * Change checkbox data to radio button format, for when a checkbox element is converted to radio buttons.
	 * @param int|string|object $element The element id, handle or object.
	 * @return bool False if the data could not be changed.
	 * @formulizeElement $element one
	 */
	function convertCheckboxDataToRadio($element) {
		if(!$element = _getElementObject($element)) {
			return false;
		}
		global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($this->fid);
		// need to remove *=+*: from the options, and put a comma in there instead, so it's one string and the "out of range" handling will pick it up and show it on screen
		// replace *=+*: in the field with ", " but only on the part of the string after the first five characters (which will omit the *=+*: that preceeds all items)
    $sql = "UPDATE ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')). " SET `".$element->getVar('ele_handle')."` = REPLACE(RIGHT(`".$element->getVar('ele_handle')."`, CHAR_LENGTH(`".$element->getVar('ele_handle')."`)-5), \"*=+*:\", \", \")";
		if(!$res = $xoopsDB->queryF($sql)) {
			return false;
		}
		self::recordDataChange($this->fid);
		return true;
	}

	/**
	 * Convert the values in an element's field to or from being encrypted.
	 * @param string $elementHandle The element's handle as it is in the database now. The element object's properties cannot be gone by, since the element is in the middle of being updated in element_save.php when this is called.
	 * @param bool $currentEncryptionStatus Whether the values are encrypted now.
	 * @return bool False if the values could not be converted.
	 * @formulizeElement $elementHandle one
	 */
	function toggleEncryption($elementHandle, $currentEncryptionStatus) {
		if(!$element = _getElementObject($elementHandle)) {
			return false;
		}
		// 1. rename the current field out of the way, in the data table and the revisions table both - updateField renames it wherever it is
		// 2. create a new field to put this data in
		// 3. run the encrypt/decrypt SQL to populate the new field
		// 4. drop the old field
		// Steps 2 to 4 happen in the revisions table too, when the form has one. Otherwise it is left with only the renamed
		// field, and saving a revision fails, since that copies every field of the data table into it by name.
		$field = formulizeElement::sanitize_handle_name($elementHandle); // as updateField names fields
		$temporaryField = $field."qaz";
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$form_handler->updateField($element, $elementHandle, false, $temporaryField)) { // false is no datatype change, last param is the new name
			return false;
		}
		$formObject = $form_handler->get($element->getVar('id_form'));
		foreach($form_handler->entryTables($formObject) as $table) {
			if(!$form_handler->moveFieldValuesThroughEncryption($table, $temporaryField, $field, !$currentEncryptionStatus)) {
				return false;
			}
		}
		self::recordDataChange($element->getVar('id_form'));
		return true;
	}

	/**
	 * Change the options users have chosen in radio buttons, checkboxes or selectboxes so that they match the new
	 * options for the element - the old first option becomes the new first option, and so on. Must be called before
	 * the new options are saved to the element, since the current options are read from the database to compare.
	 * @param int|string $element_id_or_handle The element id or handle. Cannot be an element object!
	 * @param array $newValues The array that is about to be the new options, ele_value[2].
	 * @return bool False if the options could not be changed.
	 * @formulizeElement $element_id_or_handle one
	 */
	function changeUserSubmittedValues($element_id_or_handle, $newValues) {
		if(!$element = _getElementObject($element_id_or_handle) AND (!is_array($newValues) OR empty($newValues))) {
			return false;
		}

		// multiple selection elements have data saved with the special prefix to separate values in the cell:  *=+*:
		// we need to determine if this element allows multiple values and prepare to handle it
		$ele_type = $element->getVar('ele_type');
		$ele_value = $element->getVar('ele_value');
		// resolve custom/derived element types to whichever of the types below they are based on,
		// so that a subclass of the radio element, the checkbox element, etc, is handled correctly
		$testEleType = formulize_resolveEleType($ele_type, array("radio", "checkbox", "checkboxLinked", "select"));
		switch($testEleType) {
			case "radio":
				$oldValues = array_keys($ele_value);
				break;
			case "checkbox":
			case "checkboxLinked":
			case "select":
				// special check...if this is a linked selectbox or a fullnames/usernames selectbox, then fail
				if(!is_array($ele_value[2]) OR isset($ele_value[2]["{FULLNAMES}"]) OR isset($ele_value[2]["{USERNAMES}"])) {
					return false;
				}
				$oldValues = array_keys($ele_value[2]);
				break;
		}
		$prefix = (anyCheckboxElementType($ele_type) OR (anySelectElementType($ele_type) AND $ele_value[1])) ? "*=+*:" : ""; // multiple selection possible? if so, setup prefix
		$newValues = array_keys($newValues);
		global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObject = $form_handler->get($this->fid);
		$sql = "SELECT `entry_id`, `".$element->getVar('ele_handle')."` FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'));
		if(!$res = $xoopsDB->query($sql)) {
			return false;
		}
		$updateSql = array();
		while($array = $xoopsDB->fetchArray($res)) {
			// do a search/replace inside the returned value, then construct one insert for each (yuck)
			// necessary to do the search/replace inside PHP where we have more control, since the possible matching conditions when multiple options can be selected, are prohibitively difficult (impossible?) to capture.
			if($prefix) {
				$currentValues = explode($prefix, ltrim($array[$element->getVar('ele_handle')], $prefix)); // since prefix is at the beginning of the string, we need to remove it before doing the explode
			} else {
				$currentValues = array(0=>$array[$element->getVar('ele_handle')]);
			}
			for($i=0;$i<count((array) $newValues);$i++) {
				if($newValues[$i] === $oldValues[$i]) { // ignore values that haven't changed
					continue;
				}
				$foundIndex = array();
				$key = array_search($oldValues[$i], $currentValues);
				if($key !== false AND !isset($foundIndex[$key])) { // if we find one of the old values in the current values, then swap in the new value it should have
					// need to check that the match wasn't a 0 or on a string, etc...cannot use strict matching in array_search since that screws up all matches since the values don't really have their correct type owing to having been spun through lots of functions by now
					if(!is_numeric($currentValues[$key]) AND $oldValues[$i] == '0') { continue; }
					$currentValues[$key] = $newValues[$i];
					$foundIndex[$key] = true;
					if(count((array) $foundIndex)==count((array) $currentValues)) {
						break; // all currentValues have been replaced, so let's move on
					}
				}
			}
			if($prefix) {
				$replacementString = $prefix . implode($prefix,$currentValues); // put prefix back at the beginning after the implode
			} else {
				$replacementString = $currentValues[0];
			}
			$updateSql[] = "UPDATE ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." SET `".$element->getVar('ele_handle')."` = '".formulize_db_escape($replacementString)."' WHERE entry_id = ".$array['entry_id'];
		}
		if(count((array) $updateSql) > 0) { // if we have some SQL generated, then run it.
			foreach($updateSql as $thisSql) {
				if(!$res = $xoopsDB->query($thisSql)) {
					return false;
				}
				self::recordDataChange($this->fid);
			}
		}
		return true;
	}

    // this function returns the most recent entry in the revision table for a given entry
    // id is the entry id
    function getRevisionForEntry($id, $revisionId=null) {
        $form_handler = xoops_getmodulehandler('forms','formulize');
        $formObject = $form_handler->get($this->fid);
        if($formObject->getVar('store_revisions') AND $form_handler->revisionsTableExists($this->fid)) {
            $GLOBALS['formulize_getDataFromRevisionsTable'] = true;
            if($revisionId) {
								$data = gatherDataset(
									$this->fid,
									filter: 'revision_id/**/'.$revisionId.'/**/=',
									frid: 0
								);
            } else {
                $data = gatherDataset(
									$this->fid,
									filter: $id,
									limitStart: 0,
									limitSize: 1,
									sortField: "revision_id",
									sortOrder: "DESC",
									frid: 0
								);
            }
            unset($GLOBALS['formulize_getDataFromRevisionsTable']);
            return $data;
        } else {
            return false;
        }
    }


}

/**
 * Take an array of element handle -> value pairs, and add default values for any elements in the form that don't already have a value
 * @param array values - The values array that we're appending to
 * @param int fid - The ID of the form we're getting default values for
 * @return array Returns the passed array with default values added, if any
 * @formulizeElement $values keys
 */
function addDefaultValuesToDataToWrite($values, $fid) {
	$defaultValueMap = getEntryDefaultsInDBFormat($fid, dataToBeWritten: $values);
	foreach($defaultValueMap as $defaultValueElementHandle=>$defaultValueToWrite) {
		// if the element is not a value that we received, then let's use the default value
		if(!isset($values[$defaultValueElementHandle])) {
			$values[$defaultValueElementHandle] = $defaultValueToWrite;
		}
	}
	return $values;
}

/**
 * For each existing entry in a form that should receive this element's default value, compute and write that value.
 * By default this targets entries that currently have no value for the element (the blanks). If a set of filter
 * conditions is supplied (from the advanced option in the admin UI), it targets the entries matched by those
 * conditions instead - overwriting whatever value they currently hold. Called from the admin UI when saving
 * element options. Uses direct SQL (not writeEntry) to avoid triggering hooks and to preserve entry metadata.
 *
 * @param object $element - The element object to apply defaults for
 * @param array|string $conditions - Optional. A standard Formulize conditions array (as produced by
 *                                    parseSubmittedConditions) identifying which entries to target. When empty,
 *                                    the entries with no value are targeted.
 * @return int Number of entries updated
 * @formulizeElement $element one
 */
function applyDefaultToEntries($element, $conditions = '') {
	global $xoopsDB;
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$formObject = $form_handler->get($element->getVar('id_form'));
	$fid = $formObject->getVar('id_form');
	$formHandle = $formObject->getVar('form_handle');
	$eleHandle = $element->getVar('ele_handle');
	$table = $xoopsDB->prefix("formulize_$formHandle");

	if (is_array($conditions) AND !empty($conditions[0])) {
		// Advanced mode: target the entries matched by the filter conditions, overwriting any existing value.
		// buildConditionsFilterSQL returns clauses that begin with " AND (...)", ready to follow a WHERE that already has a condition.
		list($conditionsfilter, $conditionsfilter_oom, $parentFormFrom) = buildConditionsFilterSQL($conditions, $fid, 'new', null, $formObject, 't1');
		if (trim((string) $conditionsfilter) === '' AND trim((string) $conditionsfilter_oom) === '') {
			// conditions were supplied but produced no usable SQL - do nothing rather than risk targeting every entry
			return 0;
		}
		$sql = "SELECT t1.`entry_id` FROM `$table` AS t1 $parentFormFrom WHERE 1 $conditionsfilter $conditionsfilter_oom";
	} elseif ($form_handler->elementFieldMissing($element)) {
		// If the column doesn't exist yet (brand-new element), all entries are candidates
		$sql = "SELECT `entry_id` FROM `$table`";
	} else {
		$sql = "SELECT `entry_id` FROM `$table` WHERE ".formulize_blankValueComparison($element, $eleHandle, "`$eleHandle`", false);
	}
	if(!$result = $xoopsDB->query($sql)) {
		return 0;
	}

	$updated = 0;
	while ($row = $xoopsDB->fetchArray($result)) {
		$entry_id = $row['entry_id'];
		$defaultValue = $element_handler->getDefaultValue($element, $entry_id);
		if ($defaultValue !== false AND $defaultValue !== null AND $defaultValue !== '') {
			$escapedValue = is_numeric($defaultValue) ? $defaultValue : $xoopsDB->quoteString($defaultValue);
			$updateSql = "UPDATE `$table` SET `$eleHandle` = $escapedValue WHERE `entry_id` = " . intval($entry_id);
			if ($xoopsDB->query($updateSql)) {
				formulizeDataHandler::recordDataChange($fid);
				$updated++;
			}
		}
	}
	// NOTE: derived values that depend on this element are NOT recalculated here. Because that can be an expensive
	// operation over many entries, it is offered as a separate, user-triggered, batched step after saving (see the
	// "recompute dependent derived values" control in the apply-default UI), the same approach the derived value
	// element uses for recomputing a whole form.
	return $updated;
}
