<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                Copyright (c) 2026 Formulize Incorporated                  ##
###############################################################################
##  Released under the GNU General Public License. See license elsewhere in  ##
##  this distribution for details.                                           ##
###############################################################################

// Short addresses: the readable form of the entry part of an alternate URL, such as /person/jane-doe/ instead of
// /person/Jane%20%28JD%29%20Doe/. A screen uses them when its rewriteruleSimple setting is on. See
// include/functions/alternate_urls.php for the addresses as a whole.
//
// Every address an entry has ever had is kept in the formulize_url_addresses table, with one of them marked as
// current. So an entry that is renamed gets a new address, and the old one still leads to it. An address is made
// from the entry's value in the screen's short address element (rewriteruleShortElement) when there is one with a
// value, and otherwise from its value in the identifying element (rewriteruleElement). Addresses are made when
// they are first needed, so nothing has to be run over existing data.
//
// Addresses belong to the pair of elements they are made from, not to a screen, so that screens that identify
// entries the same way (a list and the screen it shows entries in) share them.

if (!defined('XOOPS_ROOT_PATH')) {
    exit();
}

include_once XOOPS_ROOT_PATH.'/modules/formulize/class/data.php';

class formulizeUrlAddressesHandler {

	const MAX_LENGTH = 60;

	var $db;
	private $cache = array();

	function __construct(&$db) {
		$this->db =& $db;
	}

	/**
	 * Turn any text into the readable part of an address: lower case letters, numbers and hyphens only
	 *
	 * @param string $text The text, which may contain HTML entities
	 * @param int $maxLength Optional. The address is cut at the last whole word that fits.
	 * @return string The address, or an empty string if nothing in the text can be written this way
	 */
	static function makeAddress($text, $maxLength = self::MAX_LENGTH) {
		$text = trim(strip_tags(html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
		// asides in brackets, such as a nickname, are left out, unless that would leave nothing
		$withoutAsides = preg_replace('/\([^()]*\)|\[[^\[\]]*\]/u', ' ', $text);
		if($withoutAsides !== null AND preg_match('/[\p{L}\p{N}]/u', $withoutAsides)) {
			$text = $withoutAsides;
		}
		// letters that are not an accented form of a plain letter need their spelling given
		$text = strtr($text, array('ø'=>'o', 'Ø'=>'o', 'æ'=>'ae', 'Æ'=>'ae', 'å'=>'a', 'Å'=>'a', 'œ'=>'oe', 'Œ'=>'oe', 'ß'=>'ss', 'đ'=>'d', 'Đ'=>'d', 'ł'=>'l', 'Ł'=>'l', 'þ'=>'th', 'Þ'=>'th'));
		if(class_exists('Transliterator') AND $transliterator = Transliterator::create('Any-Latin; Latin-ASCII')) {
			$text = (string) $transliterator->transliterate($text);
		} elseif(function_exists('iconv')) {
			$text = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
		}
		$text = str_replace(array("'", '’', '‘', '`', 'ʼ', 'ʹ'), '', $text); // O'Neil is oneil, not o-neil
		$address = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
		if(strlen($address) > $maxLength) {
			$cut = substr($address, 0, $maxLength + 1);
			$lastBreak = strrpos($cut, '-');
			$address = trim($lastBreak ? substr($cut, 0, $lastBreak) : substr($address, 0, $maxLength), '-');
		}
		// a number alone would be read as an entry id
		return ctype_digit($address) ? 'n-'.$address : $address;
	}

	/**
	 * Whether a screen writes short addresses for its entries
	 *
	 * @param object|false $screen The screen whose address the URL uses
	 * @return bool
	 */
	static function screenUsesShortAddresses($screen) {
		return ($screen AND $screen->getVar('rewriteruleSimple') AND $screen->getVar('rewriteruleElement'));
	}

	/**
	 * The current address of an entry, made now if it has none, or if the text it was made from has changed
	 *
	 * @param object $screen The screen whose address the URL uses
	 * @param int $entryId The entry
	 * @return string The address, or an empty string if the screen does not use short addresses or none can be made
	 */
	function getAddress($screen, $entryId) {
		$entryId = intval($entryId);
		if(!$entryId OR !self::screenUsesShortAddresses($screen)) {
			return '';
		}
		$key = $this->load($screen);
		$source = $this->sourceText($key, $entryId);
		if($source === '') {
			return '';
		}
		if(isset($this->cache[$key]['current'][$entryId]) AND $this->cache[$key]['current'][$entryId]['source'] === $source) {
			return $this->cache[$key]['current'][$entryId]['address'];
		}
		return $this->assign($screen, $key, $entryId, $source);
	}

	/**
	 * The entry an address belongs to, whether it is the entry's current address or an earlier one
	 *
	 * @param object $screen The screen whose address the URL uses
	 * @param string $address The address
	 * @return int The entry id, or 0 if the address has never been given out for an entry that still exists
	 */
	function getEntryId($screen, $address) {
		if(!$screen OR !$screen->getVar('rewriteruleElement')) {
			return 0;
		}
		$sql = "SELECT entry_id FROM ".$this->table()." WHERE ".$this->pairClause($screen)." AND address = '".formulize_db_escape(strtolower($address))."'";
		if(!$res = $this->db->query($sql) OR !$row = $this->db->fetchRow($res)) {
			return 0;
		}
		$dataHandler = new formulizeDataHandler($screen->getVar('fid'));
		return $dataHandler->entryExists($row[0]) ? intval($row[0]) : 0;
	}

	/**
	 * Make the addresses of all the entries that lack an up to date one. Used when an address that has not been
	 * given out yet is asked for, such as one typed before any page has linked to the entry.
	 *
	 * @param object $screen The screen whose address the URL uses
	 */
	function makeMissingAddresses($screen) {
		if(!self::screenUsesShortAddresses($screen)) {
			return;
		}
		$key = $this->load($screen);
		foreach(array_keys($this->cache[$key]['identifying']) as $entryId) {
			$this->getAddress($screen, $entryId);
		}
	}

	/**
	 * The entry that has a given value in the screen's identifying element, for code that links to an entry by
	 * that value
	 *
	 * @param object $screen The screen whose address the URL uses
	 * @param string $value The value, as it is displayed
	 * @return int The entry id, or 0 if none
	 */
	function getEntryIdForValue($screen, $value) {
		if(!self::screenUsesShortAddresses($screen)) {
			return 0;
		}
		$key = $this->load($screen);
		if($this->cache[$key]['byValue'] === null) {
			$this->cache[$key]['byValue'] = array();
			foreach($this->cache[$key]['identifying'] as $entryId => $stored) {
				$this->cache[$key]['byValue'] += array($this->comparable($stored) => $entryId);
			}
		}
		$value = $this->comparable($value);
		return isset($this->cache[$key]['byValue'][$value]) ? intval($this->cache[$key]['byValue'][$value]) : 0;
	}

	private function comparable($value) {
		// pasted text can hold line breaks and other spacing that code displaying the value does not keep
		$value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value)));
	}

	private function table() {
		return $this->db->prefix('formulize_url_addresses');
	}

	private function pairClause($screen) {
		return 'element_id = '.intval($screen->getVar('rewriteruleElement')).' AND short_element_id = '.intval($screen->getVar('rewriteruleShortElement'));
	}

	/**
	 * Read the values addresses are made from, and the current addresses, for a screen's pair of elements. Read
	 * again if the form's data has been written to since.
	 *
	 * @return string The key to the cache
	 */
	private function load($screen) {
		$fid = intval($screen->getVar('fid'));
		$changes = formulizeDataHandler::getDataChangeCounts(array($fid));
		$key = intval($screen->getVar('rewriteruleElement')).':'.intval($screen->getVar('rewriteruleShortElement'));
		if(isset($this->cache[$key]) AND $this->cache[$key]['changes'] === $changes[$fid]) {
			return $key;
		}
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$dataHandler = new formulizeDataHandler($fid);
		$values = array('identifying' => array(), 'short' => array());
		$handles = array();
		foreach(array('identifying' => 'rewriteruleElement', 'short' => 'rewriteruleShortElement') as $role => $setting) {
			// encrypted values can't be read this way, and shouldn't appear in an address
			if($screen->getVar($setting) AND $element = $element_handler->get($screen->getVar($setting)) AND !$element->getVar('ele_encrypt')) {
				$handles[$role] = $element->getVar('ele_handle');
				$values[$role] = $dataHandler->findRawValuesByEntry($handles[$role]);
			}
		}
		$current = array();
		$sql = "SELECT entry_id, address, source FROM ".$this->table()." WHERE ".$this->pairClause($screen)." AND is_current = 1";
		if($res = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($res)) {
				$current[$row['entry_id']] = array('address' => $row['address'], 'source' => $row['source']);
			}
		}
		$this->cache[$key] = array('changes' => $changes[$fid], 'identifying' => $values['identifying'], 'short' => $values['short'], 'handles' => $handles, 'current' => $current, 'byValue' => null);
		return $key;
	}

	// The stored value an entry's address is made from, after the handle it came from so that it can be read back
	private function sourceText($key, $entryId) {
		foreach(array('short', 'identifying') as $role) {
			if(isset($this->cache[$key][$role][$entryId]) AND trim((string) $this->cache[$key][$role][$entryId]) !== '') {
				return mb_substr($this->cache[$key]['handles'][$role].':'.$this->cache[$key][$role][$entryId], 0, 255);
			}
		}
		return '';
	}

	// Give an entry the address made from its current text, numbered if another entry has that one already
	private function assign($screen, $key, $entryId, $source) {
		list($handle) = explode(':', $source, 2);
		$role = (isset($this->cache[$key]['handles']['short']) AND $handle === $this->cache[$key]['handles']['short']) ? 'short' : 'identifying';
		include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php"; // prepvalues
		$value = prepvalues($this->cache[$key][$role][$entryId], $handle, $entryId);
		$value = is_array($value) ? (isset($value[0]) ? $value[0] : '') : $value;
		$base = self::makeAddress($value);
		if($base === '') {
			return '';
		}
		$dataHandler = new formulizeDataHandler($screen->getVar('fid'));
		for($number = 1; $number <= 100; $number++) {
			$address = $number == 1 ? $base : $base.'-'.$number;
			$sql = "SELECT address_id, entry_id FROM ".$this->table()." WHERE ".$this->pairClause($screen)." AND address = '".formulize_db_escape($address)."'";
			if(!$res = $this->db->query($sql)) {
				return '';
			}
			$row = $this->db->fetchArray($res);
			if($row AND $row['entry_id'] != $entryId AND $dataHandler->entryExists($row['entry_id'])) {
				continue; // taken
			}
			// these writes happen while pages are being drawn, so they have to work on a GET request
			if($row) {
				$write = "UPDATE ".$this->table()." SET entry_id = $entryId, source = '".formulize_db_escape($source)."', is_current = 1 WHERE address_id = ".intval($row['address_id']);
			} else {
				$write = "INSERT INTO ".$this->table()." (element_id, short_element_id, entry_id, address, source, is_current) VALUES (".intval($screen->getVar('rewriteruleElement')).", ".intval($screen->getVar('rewriteruleShortElement')).", $entryId, '".formulize_db_escape($address)."', '".formulize_db_escape($source)."', 1)";
			}
			if(!$this->db->queryF($write)) {
				continue; // another request took this address first
			}
			$this->db->queryF("UPDATE ".$this->table()." SET is_current = 0 WHERE ".$this->pairClause($screen)." AND entry_id = $entryId AND address <> '".formulize_db_escape($address)."'");
			$this->cache[$key]['current'][$entryId] = array('address' => $address, 'source' => $source);
			return $address;
		}
		return '';
	}
}
