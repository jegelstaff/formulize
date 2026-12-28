<?php

###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2004 Freeform Solutions                  ##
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
##  Author of this file: Freeform Solutions 					     ##
##  Project: Formulize                                                       ##
###############################################################################

include_once XOOPS_ROOT_PATH . "/modules/formulize/include/common.php";
define('DBPRE', XOOPS_DB_PREFIX.'_');

// this file contains the functions for gathering a dataset from the database and interacting with the dataset


// RETURNS THE RESULTS OF AN SQL STATEMENT
// WARNING:  HIGHLY INEFFICIENT IN TERMS OF MEMORY USAGE!
// returns a multidimensioned array where the first index is the row of the result and the second index is the field name in that row
function go($query, $keyfield = "")
{
	global $xoopsDB;
	//print "$query"; // debug code
	$result = array();
	if ($res = $xoopsDB->query($query)) { // appears to work OK inside Drupal.  Is this because there is always a previous query to the XOOPS DB before we get to this stage, and so it is pointing to the right place when this fires?  Maybe this should be rewritten to explicitly check for the pressence of $xoopsDB, and use that if it is found.
		while ($array = $xoopsDB->fetchBoth($res)) {
			if ($keyfield) {
				$result[$array[$keyfield]] = $array;
			} else {
				$result[] = $array;
			}
		}
	}
	return $result;
}

// DISPLAYS ON THE SCREEN THE CURRENT MEMORY USAGE OF THE SCRIPT FOR DEBUGGING PURPOSES
function debug_memory($text)
{
	if (isset($_GET['debugOFF'])) {
		print "<br>Memory Usage: ";
		$mem_usage = memory_get_usage();
		$mb_usage = round(($mem_usage / 1000000), 2);
		print "$mb_usage ($text)";
	}
}

/**
 * Sort out 'Other' values from the database for the given entry, if it has an {OTHER|XX} value in it
 * Apply UI Text if applicable
 * Convert uids to usernames for USERNAMES lists
 * Convert foreign keys to readable values for linked elements
 * @param mixed $value The raw value from the database for a given element in a given entry
 * @param string $handle The handle of the element
 * @param int $entry_id The ID of the entry
 * @return array The values, with all the transformations applied
 */
function applyReadableValueTransformations($value, $handle, $entry_id) {

	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$elementObject = $element_handler->get($handle);

	// not linked element...
	if($elementObject->isLinked == false) {

		// put the values into an array
		$value = substr($value, 0, 5) == '*=+*:' ? substr($value, 5) : $value; // if the value starts with the special separator for multiple values, then remove that before exploding it into an array (to avoid empty initial values in the array)
		$values = is_array($value) ? $value : (is_string($value) ? explode('*=+*:', $value) : array($value));

		// if there's OTHER text in the original passed in element value
		// then replace whichever items in the array have the {OTHER|XX} pattern
		if (is_string($value) AND preg_match('/\{OTHER\|+[0-9]+\}/', $value)) {
			// a value that hasn't been saved yet can carry its text, as {OTHER|30}:text, otherwise the text is the one stored for the entry
			list($valueWithoutText, $value_other) = formulize_splitOtherText($value);
			if($value_other !== null) {
				$values = explode('*=+*:', $valueWithoutText);
			} else {
				global $xoopsDB;
				$newValueq = go("SELECT other_text FROM " . $xoopsDB->prefix("formulize_other")." as o, " . $xoopsDB->prefix("formulize")." as f WHERE o.ele_id = f.ele_id AND f.ele_handle='" . formulize_db_escape($handle) . "' AND o.id_req='".intval($entry_id)."' LIMIT 0,1");
				$value_other = !empty($newValueq) ? $newValueq[0]['other_text'] : null;
			}
			if ($value_other !== null) {
				foreach($values as $i=>$value) {
					$values[$i] = preg_replace('/\{OTHER\|+[0-9]+\}/', $value_other, $value);
				}
			}

		// if it's a usernames box (cannot have OTHER and usernames in same element)
		// which cannot co-occur with OTHER text, hence 'else'
		} elseif(!isset($GLOBALS['formulize_useForeignKeysInDataset'][$handle])
			AND !isset($GLOBALS['formulize_useForeignKeysInDataset']['all'])) {

			if (count($values) > 0 AND formulize_isUserListElement($handle)) {
				// the raw value is what the names are cached under, when it is something that can be
				// a key at all: two entries naming the same person hold the same value, whichever
				// entries they are
				$values = formulize_convertUidsToReadableNames($values, $handle,
					(is_string($value) OR is_int($value)) ? $value : null);
			}
		}

		// handle any uitext, and random: and date: sets which could co-occur with OTHER values and/or just regular values
		if(!isset($GLOBALS['formulize_useForeignKeysInDataset'][$handle])
			AND !isset($GLOBALS['formulize_useForeignKeysInDataset']['all'])) {
				$uitext = $elementObject->getVar('ele_uitextshow') ? $elementObject->getVar('ele_uitext') : '';
				foreach($values as $i=>$value) {
					if($uitext) {
						$values[$i] = formulize_swapUIText($value, $uitext);
					}
					$values[$i] = formulize_handleRandomAndDateText($values[$i]);
				}
		}

	// linked element, convert foreign keys...
	} else {
		$values = convertForeignKeysToReadableValues($value, $handle, $entry_id);
	}

	return $values;
}

/**
 * Is this element a list of users?
 *
 * A user list holds uids and displays the names they stand for, which is the same problem a linked
 * element has with its foreign keys, and it is solved the same way below. What makes an element one
 * is the first key of its options, either {USERNAMES} or {FULLNAMES}.
 *
 * Both show the uname. The users table also has a name column, which is where XOOPS originally kept
 * a person's real name as distinct from their login, but that is not how accounts work here: the
 * login is login_name and uname is the name a person is known by, which is what the user account
 * elements write when a first and last name are entered. Nothing in the module writes the name
 * column any more, so asking for it would mean showing an empty value, or whatever a site happened
 * to have in there before the accounts were reworked.
 *
 * @param string $handle The element handle
 * @return bool
 */
function formulize_isUserListElement($handle) {
	static $cachedUserLists = array();
	if (!isset($cachedUserLists[$handle])) {
		$cachedUserLists[$handle] = false;
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		if ($elementObject = $element_handler->get($handle) AND !$elementObject->isLinked) {
			$ele_value = $elementObject->getVar('ele_value');
			if (is_array($ele_value) AND isset($ele_value[2]) AND is_array($ele_value[2])
				AND $listtype = array_key_first($ele_value[2])) {
				$cachedUserLists[$handle] = ($listtype === "{USERNAMES}" OR $listtype === "{FULLNAMES}");
			}
		}
	}
	return $cachedUserLists[$handle];
}

/**
 * Turn the uids held by a user list element into the names they stand for.
 *
 * Cached against the raw value, and batched the same way linked elements are: the names a value
 * stands for depend on the uids in it and on nothing about the entry holding it, so every entry
 * naming the same people shares one answer, and the first read of an element resolves every value
 * of it the dataset holds. Without that, a column naming a handful of people across five hundred
 * entries is five hundred queries against the users table.
 *
 * @param array $uids The uids from the value, already split apart
 * @param string $handle The element handle
 * @param string|int|null $cacheableValue The raw value to cache under, or null not to cache
 * @return array The names, in the order the database gives them
 */
function formulize_convertUidsToReadableNames($uids, $handle, $cacheableValue = null) {

	$cachedNames = &formulize_userListConversionCacheSlot($handle);
	$canCache = (!is_null($cacheableValue) AND !isset($GLOBALS['formulize_doNotCacheDataSet']));

	if ($canCache AND isset($cachedNames[$cacheableValue])) {
		return $cachedNames[$cacheableValue];
	}

	// first value of this element to be read: resolve everything the dataset holds for it at once
	if ($canCache AND isset($GLOBALS['formulize_pendingUserListResolutions'][$handle])) {
		$pendingValues = array_keys($GLOBALS['formulize_pendingUserListResolutions'][$handle]);
		unset($GLOBALS['formulize_pendingUserListResolutions'][$handle]);
		formulize_preresolveUserListValues($handle, $pendingValues);
		if (isset($cachedNames[$cacheableValue])) {
			return $cachedNames[$cacheableValue];
		}
	}

	$names = formulize_readUserListNames($uids, $handle);

	if ($canCache) {
		$cachedNames[$cacheableValue] = $names;
	}
	return $names;
}

/**
 * The names for one value's worth of uids, read one value at a time.
 * @param array $uids The uids from the value
 * @param string $handle The element handle
 * @return array The unames, in the order the database sorts them
 */
function formulize_readUserListNames($uids, $handle) {
	if (!formulize_isUserListElement($handle)) {
		return array();
	}
	$uidFilter = makeUidFilter($uids);
	if (strlen($uidFilter) <= 4) { // "uid=" with nothing after it, which the query would choke on
		return array();
	}
	return array_column(go("SELECT uid, uname FROM " . DBPRE . "users WHERE $uidFilter ORDER BY uname"), 'uname');
}

/**
 * Resolve the uids of one user list element for a whole set of values at once.
 *
 * Unlike the foreign key version this asks for every uid in one query rather than a few hundred at
 * a time, because the order the names come back in is the order they are shown in. Filtering one
 * ordered result down to the uids of a particular value reproduces exactly what ordering that
 * value's own query would have given, which splitting the query into chunks would not. A set large
 * enough for that to be an unreasonable query is left to be resolved a value at a time.
 *
 * @param string $handle The user list element whose values are being resolved
 * @param array $rawValues The values of that element as they came out of the database
 * @return void
 */
function formulize_preresolveUserListValues($handle, $rawValues) {

	$mostUidsWorthAskingForAtOnce = 5000;

	if (isset($GLOBALS['formulize_doNotCacheDataSet'])) {
		return; // caching is off, so there is nowhere to put the answers
	}
	if (!formulize_isUserListElement($handle)) {
		return;
	}

	$cachedNames = &formulize_userListConversionCacheSlot($handle);

	$uidsWanted = array();
	$uidsPerValue = array();
	foreach ($rawValues as $rawValue) {
		if ((!is_string($rawValue) AND !is_int($rawValue))
			OR isset($cachedNames[$rawValue]) OR isset($uidsPerValue[$rawValue])) {
			continue;
		}
		$strippedValue = (is_string($rawValue) AND substr($rawValue, 0, 5) == '*=+*:') ? substr($rawValue, 5) : $rawValue;
		$theseUids = is_string($strippedValue) ? explode('*=+*:', $strippedValue) : array($strippedValue);
		$uidsInThisValue = array();
		foreach ($theseUids as $uid) {
			if (is_numeric($uid)) {
				$uidsInThisValue[intval($uid)] = true;
				$uidsWanted[intval($uid)] = true;
			}
		}
		$uidsPerValue[$rawValue] = $uidsInThisValue;
	}
	if (empty($uidsWanted) OR count($uidsWanted) > $mostUidsWorthAskingForAtOnce) {
		return;
	}

	// keyed by uid, so that each value can pick out its own users by key rather than by searching
	$orderedUsers = go("SELECT uid, uname FROM " . DBPRE . "users WHERE uid IN ("
		. implode(",", array_map('intval', array_keys($uidsWanted))) . ") ORDER BY uname", 'uid');
	if (empty($orderedUsers)) {
		return; // nothing came back, so let the one at a time path report whatever is wrong
	}

	// array_intersect_key keeps the order of its first argument, so taking each value's uids out of
	// the one ordered result gives exactly the order that value's own query would have produced: a
	// subset of a sorted list is sorted the same way
	foreach ($uidsPerValue as $rawValue => $uidsInThisValue) {
		$cachedNames[$rawValue] = array_column(array_intersect_key($orderedUsers, $uidsInThisValue), 'uname');
	}
}

/**
 * The slice of the user list name cache that applies to one element.
 *
 * Returned by reference so that the one value at a time path and formulize_preresolveUserListValues
 * read and write the same place. There is nothing in the key but the element, because unlike a
 * foreign key conversion, what a uid stands for does not change with the export flag or with
 * whether foreign keys are being preserved.
 *
 * @param string $handle The element handle
 * @return array A reference to the cache for that element
 */
function &formulize_userListConversionCacheSlot($handle) {
	if (!isset($GLOBALS['formulize_cachedUserListNames'][$handle])) {
		$GLOBALS['formulize_cachedUserListNames'][$handle] = array();
	}
	return $GLOBALS['formulize_cachedUserListNames'][$handle];
}

/**
 * Convert foreign keys to readable values, for linked elements
 * If foreign key override is in place for datasets, foreign keys are preserved
 *
 * This is a caching wrapper around convertForeignKeysToReadableValuesUncached, because the
 * conversion costs a query (or several) per value, and the answer depends only on the element
 * and the foreign key being resolved. The entry doing the pointing has no bearing on it -- the
 * $entry_id below is used in error messages and nowhere else -- so every entry pointing at the
 * same source entry can share one lookup. prepvalues caches too, but its key includes the entry
 * id, which is necessary for the element types where the entry does matter (OTHER text, for
 * instance), and which means a linked value is otherwise re-queried for every entry that holds
 * it. A list of 10,000 entries pointing at one of 50 countries is 50 queries here, not 10,000.
 *
 * Cached for the duration of the request. Nothing invalidates it if the source form is written
 * to part way through a page load, which is the same bargain prepvalues' own cache makes; set
 * $GLOBALS['formulize_doNotCacheDataSet'] to opt out where that matters.
 *
 * @param mixed $value The raw value from the database for a given element in a given entry
 * @param string $handle The handle of the element
 * @param int $entry_id The ID of the entry
 * @return array An array of the converted values. If the element is not linked, the array will contain the original value(s) split on the standard separator.
 */
function convertForeignKeysToReadableValues($value, $handle, $entry_id) {

	$cachedConversions = &formulize_foreignKeyConversionCacheSlot($handle);
	$cacheableValue = formulize_foreignKeyConversionCacheKey($value);
	$canCache = (!is_null($cacheableValue) AND !isset($GLOBALS['formulize_doNotCacheDataSet']));

	if ($canCache AND isset($cachedConversions[$cacheableValue])) {
		return $cachedConversions[$cacheableValue];
	}

	// The first value of this element to be read out of a dataset resolves every value of it that
	// the dataset holds, in one go, so that the rest of them are answered from the cache. The
	// record is dropped whether or not the resolution could use it, since a second attempt would
	// reach the same conclusion, and what it could not do the one at a time path below still can.
	if ($canCache AND isset($GLOBALS['formulize_pendingForeignKeyResolutions'][$handle])) {
		$pendingValues = array_keys($GLOBALS['formulize_pendingForeignKeyResolutions'][$handle]);
		unset($GLOBALS['formulize_pendingForeignKeyResolutions'][$handle]);
		formulize_preresolveForeignKeyValues($handle, $pendingValues);
		if (isset($cachedConversions[$cacheableValue])) {
			return $cachedConversions[$cacheableValue];
		}
	}

	$values = convertForeignKeysToReadableValuesUncached($value, $handle, $entry_id);

	if ($canCache) {
		$cachedConversions[$cacheableValue] = $values;
	}
	return $values;
}

/**
 * The slice of the conversion cache that applies to one element under the current conditions.
 *
 * Returned by reference so that both the single value path and formulize_preresolveForeignKeyValues
 * read and write the same place, and so that neither has to know how the key is put together.
 *
 * Both globals in the key change what a conversion returns, so neither may be allowed to share an
 * entry with the other setting: foreign keys can be preserved for one element or for all of them,
 * and an export can be configured to show different source columns than a list does.
 *
 * @param string $handle The element handle whose values are being converted
 * @return array A reference to the cache for that element under the conditions now in force
 */
function &formulize_foreignKeyConversionCacheSlot($handle) {
	$foreignKeysStayAsTheyAre = (isset($GLOBALS['formulize_useForeignKeysInDataset'][$handle])
		OR isset($GLOBALS['formulize_useForeignKeysInDataset']['all'])) ? 1 : 0;
	$doingExport = !empty($GLOBALS['formulize_doingExport']) ? 1 : 0;
	if (!isset($GLOBALS['formulize_cachedForeignKeyConversions'][$handle][$foreignKeysStayAsTheyAre][$doingExport])) {
		$GLOBALS['formulize_cachedForeignKeyConversions'][$handle][$foreignKeysStayAsTheyAre][$doingExport] = array();
	}
	return $GLOBALS['formulize_cachedForeignKeyConversions'][$handle][$foreignKeysStayAsTheyAre][$doingExport];
}

/**
 * The key one raw database value is cached under, or null if it cannot be cached.
 *
 * Only what can be an array key can be cached, which is what a database column holds: a string, an
 * integer, or nothing at all. An empty column is worth caching too, since a connected form with no
 * entry produces one for every row of a query. It gets a key of its own rather than being allowed
 * to land on the empty string's, because a null byte cannot occur in a foreign key. Anything else,
 * an array in particular, has no key and is not cached.
 *
 * @param mixed $value The raw value from the database
 * @return string|int|null
 */
function formulize_foreignKeyConversionCacheKey($value) {
	if (is_null($value)) {
		return "\0null";
	}
	return (is_string($value) OR is_int($value)) ? $value : null;
}

/**
 * The actual conversion. Call convertForeignKeysToReadableValues instead of this.
 * @param mixed $value The raw value from the database for a given element in a given entry
 * @param string $handle The handle of the element
 * @param int $entry_id The ID of the entry, used only to identify the entry in error messages
 * @return array An array of the converted values. If the element is not linked, the array will contain the original value(s) split on the standard separator.
 */
function convertForeignKeysToReadableValuesUncached($value, $handle, $entry_id) {

	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$elementObject = $element_handler->get($handle);
	$elementObjectEleValue = $elementObject->getVar('ele_value');

	// is a linked element... and not a snapshot element...
	if($elementObject->isLinked AND (!isset($elementObjectEleValue['snapshot']) OR $elementObjectEleValue['snapshot'] == false)) {

		// get array of foreign keys
		// if we're not keeping foreign keys in the dataset, then convert them to readable values
		if(is_string($value)) {
			$value = trim($value, ",");
			$values = strstr($value, ",") ? explode(",", $value) : array($value);
		} else {
			$values = array($value);
		}

		if (!isset($GLOBALS['formulize_useForeignKeysInDataset'][$handle])
			AND !isset($GLOBALS['formulize_useForeignKeysInDataset']['all'])
			AND $source_ele_value = formulize_isLinkedElement($handle)
			AND $value != 'new') {
			// value is an entry id in another form
			// need to get the form id by checking the ele_value[2] property of the element definition, to get the form id from the first part of that
			// Also, value could be multiple entries in a comma separate list! So check for that and run in a loop.
			global $xoopsDB;
			$newValues = [];
			// the source form and its columns are a property of the element, not of the value being
			// resolved, so they are settled once for all the foreign keys in this value
			if(!empty($values) AND $sourceColumns = formulize_linkedElementSourceColumns($source_ele_value)) {
				list($sourceFormObject, $sourceColumnHandles) = $sourceColumns;
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				foreach($values as $value) {
					$value = is_string($value) ? intval(trim($value)) : intval($value);
					$query_columns = array();
					foreach ($sourceColumnHandles as $key => $sourceColumnHandle) {
						// check if this is a link to a link
						if ($second_source_ele_value = formulize_isLinkedElement($sourceColumnHandle)) {
							$secondSourceMeta = formulize_linkedSourceParts($second_source_ele_value[2]);
							$secondFormObject = $form_handler->get($secondSourceMeta[0]);
							$sql = "SELECT " . formulize_fieldValueSQL($secondSourceMeta[1], 't1') . ", t1.entry_id FROM " . DBPRE . "formulize_" . $secondFormObject->getVar('form_handle') .
								" as t1, " . DBPRE . "formulize_" . $sourceFormObject->getVar('form_handle') . " as t2 WHERE t2.`entry_id` = $value
								AND t1.`entry_id` IN (TRIM(',' FROM t2.`" . $sourceColumnHandle . "`)) ORDER BY t2.`entry_id`";
							if (!$res = $xoopsDB->query($sql)) {
								print "Error: could not retrieve the source values for a LINKED LINKED selectbox ($sourceColumnHandle) during data extraction for entry number $entry_id.  SQL:<br>$sql<br>";
							} else {
								$row = $xoopsDB->fetchRow($res);
								$linkedvalue = prepvalues($row[0], $secondSourceMeta[1], $row[1]); // prep the source value we found, based on its own handle, and the entry id it belongs to
								$query_columns[] = "'" . formulize_db_escape($linkedvalue[0]) . "'"; // use the literal value of the ultimate source (after prep) as a value we're selecting. This will be added to the SELECT below, in case there is more than one field being gathered (because of alternative values). This way, a mix of links to links, and actual fields can work within the same query when alternative values are in effect.
							}
						} else {
							$query_columns[] = formulize_fieldValueSQL($sourceColumnHandle) . " as `prep_this_$sourceColumnHandle`"; // not a link to a link, so we can include the field normally and select whatever its value is
						}
					}
					$sql = "SELECT " . implode(", ", $query_columns) . " FROM " . DBPRE . "formulize_" . $sourceFormObject->getVar('form_handle') .
						" WHERE entry_id = $value";
					if (!$res = $xoopsDB->query($sql)) {
						print "Error: could not retrieve the source values for a linked selectbox (for $handle) during data extraction for entry number $entry_id.  SQL:<br>$sql<br>";
					} else {
						$array = $xoopsDB->fetchArray($res);
						if(!empty($array)) {
							foreach($array as $k=>$v) {
								if(substr($k, 0, 10) == "prep_this_") {
									// this is a normal field, not a link to a link, so prep it based on the handle of the current element
									$preppedValue = prepValues($v, substr($k, 10), $value);
									$array[$k] = is_array($preppedValue) ? $preppedValue[0] : $preppedValue; // should never be multiple values coming out of the prep, because we're retrieving a single value by query for entry id in the SQL! So array should only ever have one value (or would be a non-array for metadata?)
								} else {
									// this is a field that has already been sorted out, so take as is
									$array[$k] = $v;
								}
							}
							$newValues[] = implode(" | ", $array);
						}
					}
				}
			}
			$values = $newValues;
		}

	// non linked value passed in... probably a "snapshot" element. Split on standard separator and return array.
	} else {
		$value = substr($value, 0, 5) == "*=+*:" ? substr($value, 5) : $value; // if the value starts with the standard separator, remove that before splitting, otherwise we'll end up with an empty first value in the array
		$values = explode("*=+*:", $value);
	}

	// return the array of readable values, or the array of foreign keys, or the array made from splitting on standard separator if not linked value
	return $values;
}

/**
 * Resolve the foreign keys of one linked element for a whole set of values at once.
 *
 * convertForeignKeysToReadableValues answers for one value at a time and caches the answer, which
 * is enough when a handful of source entries are pointed at over and over. It is not enough when
 * the values are spread out: a field pointing at a few thousand different source entries still
 * costs a query each. This gathers every foreign key in the set, asks for them in one query per
 * few hundred, and seeds the same cache, so the rendering that follows finds every answer waiting.
 *
 * It handles the ordinary shape of a linked element and quietly declines anything else, leaving
 * those values to be resolved one at a time as before. In particular a source column that is
 * itself a linked element cannot be batched: the single value path resolves it with a query per
 * value and folds the answer into the SELECT as a literal, so there is no one query that covers
 * the set. Declining is always safe, since it only means the work happens later.
 *
 * @param string $handle The linked element whose values are being resolved
 * @param array $rawValues The values of that element as they came out of the database, which may
 *        be single foreign keys or comma separated lists of them. Duplicates are fine.
 * @return void
 */
function formulize_preresolveForeignKeyValues($handle, $rawValues) {

	global $xoopsDB;

	if (isset($GLOBALS['formulize_doNotCacheDataSet'])) {
		return; // caching is off, so there is nowhere to put the answers
	}
	if (isset($GLOBALS['formulize_useForeignKeysInDataset'][$handle])
		OR isset($GLOBALS['formulize_useForeignKeysInDataset']['all'])) {
		return; // foreign keys are being kept as they are, so nothing is converted
	}
	if (!$source_ele_value = formulize_isLinkedElement($handle)) {
		return; // not a linked element, or a snapshot, so there are no foreign keys here
	}
	if (!$sourceColumns = formulize_linkedElementSourceColumns($source_ele_value)) {
		return;
	}
	list($sourceFormObject, $sourceColumnHandles) = $sourceColumns;
	// duplicated handles collapse into one column in the single value path, because it aliases
	// each one and reads the result as an associative array, so they must collapse here too
	$sourceColumnHandles = array_values(array_unique($sourceColumnHandles));
	foreach ($sourceColumnHandles as $sourceColumnHandle) {
		if (formulize_isLinkedElement($sourceColumnHandle)) {
			return; // a link to a link, which has to be resolved a value at a time
		}
	}

	$cachedConversions = &formulize_foreignKeyConversionCacheSlot($handle);

	// Work out which foreign keys are wanted, and which raw values they have to be assembled back
	// into. A raw value already in the cache is skipped, so calling this twice costs one query.
	$foreignKeysWanted = array();
	$foreignKeysPerValue = array();
	foreach ($rawValues as $rawValue) {
		$cacheableValue = formulize_foreignKeyConversionCacheKey($rawValue);
		if (is_null($cacheableValue) OR isset($cachedConversions[$cacheableValue])
			OR isset($foreignKeysPerValue[$cacheableValue]) OR $rawValue === 'new') {
			continue;
		}
		$trimmedValue = is_string($rawValue) ? trim($rawValue, ",") : $rawValue;
		$theseForeignKeys = (is_string($trimmedValue) AND strstr($trimmedValue, ",")) ? explode(",", $trimmedValue) : array($trimmedValue);
		foreach ($theseForeignKeys as $key => $foreignKey) {
			$foreignKey = is_string($foreignKey) ? intval(trim($foreignKey)) : intval($foreignKey);
			$theseForeignKeys[$key] = $foreignKey;
			$foreignKeysWanted[$foreignKey] = true;
		}
		$foreignKeysPerValue[$cacheableValue] = $theseForeignKeys;
	}
	if (empty($foreignKeysWanted)) {
		return;
	}

	// one readable value per source entry, gathered a few hundred entries at a time
	$selectColumns = array("entry_id AS `formulize_preresolve_entry_id`");
	foreach ($sourceColumnHandles as $sourceColumnHandle) {
		$selectColumns[] = formulize_fieldValueSQL($sourceColumnHandle) . " as `prep_this_$sourceColumnHandle`";
	}
	$sourceTable = DBPRE . "formulize_" . $sourceFormObject->getVar('form_handle');
	$readableValues = array();
	foreach (array_chunk(array_keys($foreignKeysWanted), 500) as $foreignKeyChunk) {
		$sql = "SELECT " . implode(", ", $selectColumns) . " FROM $sourceTable WHERE entry_id IN ("
			. implode(",", array_map('intval', $foreignKeyChunk)) . ")";
		if (!$res = $xoopsDB->query($sql)) {
			return; // leave everything to be resolved one value at a time, which will report its own errors
		}
		while ($row = $xoopsDB->fetchArray($res)) {
			$sourceEntryId = $row['formulize_preresolve_entry_id'];
			$preppedColumns = array();
			foreach ($sourceColumnHandles as $sourceColumnHandle) {
				$preppedValue = prepValues($row["prep_this_$sourceColumnHandle"], $sourceColumnHandle, $sourceEntryId);
				$preppedColumns[] = is_array($preppedValue) ? ($preppedValue[0] ?? '') : $preppedValue;
			}
			$readableValues[$sourceEntryId] = implode(" | ", $preppedColumns);
		}
	}

	// Put each raw value back together from its own foreign keys, in the order they were written
	// in. A foreign key with no source entry contributes nothing at all, which is what the single
	// value path does when its query comes back empty.
	foreach ($foreignKeysPerValue as $cacheableValue => $theseForeignKeys) {
		$assembledValues = array();
		foreach ($theseForeignKeys as $foreignKey) {
			if (isset($readableValues[$foreignKey])) {
				$assembledValues[] = $readableValues[$foreignKey];
			}
		}
		$cachedConversions[$cacheableValue] = $assembledValues;
	}
}

/**
 * Which form, and which columns of it, does a linked element's foreign key point at?
 *
 * Factored out of convertForeignKeysToReadableValuesUncached so that the one entry at a time
 * path and the whole set at once path in formulize_preresolveForeignKeyValues cannot drift
 * apart on the question of what a foreign key resolves to. Nothing here depends on the value
 * being resolved, only on the element's own definition and the request-wide export flag.
 *
 * @param array $source_ele_value The ele_value of the linked element, from formulize_isLinkedElement
 * @return array|false array(source form object, array of column handles in that form), or false
 *         if the element does not name a source element or the source form no longer exists
 */
function formulize_linkedElementSourceColumns($source_ele_value) {

	$sourceMeta = formulize_linkedSourceParts($source_ele_value[2]); // [0] will be the fid of the form we're after, [1] is the handle of that element
	if (!isset($sourceMeta[1]) OR !$sourceMeta[1]) {
		return false;
	}

	// need to check if an alternative value field has been defined, or if we're in an export and an alterative field for exports has been defined
	// These two settings cascade, as formulize_altColumnsAreInEffect() explains: an export with no export columns of its own falls back to
	// the list columns, and if those are not set either, we end up on the linked element's own source column, which is what altFieldSource
	// staying empty gives us below. The admin UI relies on this when it saves the settings, see formulize_linkedColumnsFromChoices().
	// save the value before convertElementIdsToElementHandles()
	$before_conversion = $sourceMeta[1];
	$altFieldSource = "";
	if (!empty($GLOBALS['formulize_doingExport']) AND formulize_altColumnsAreInEffect($source_ele_value[EV_MULTIPLE_SPREADSHEET_COLUMNS] ?? null)) {
		$altFieldSource = $source_ele_value[EV_MULTIPLE_SPREADSHEET_COLUMNS];
	} elseif (formulize_altColumnsAreInEffect($source_ele_value[EV_MULTIPLE_LIST_COLUMNS] ?? null)) {
		$altFieldSource = $source_ele_value[EV_MULTIPLE_LIST_COLUMNS];
	}
	if ($altFieldSource) {
		$altFieldSource = is_array($altFieldSource) ? $altFieldSource : array($altFieldSource);
		$sourceMeta[1] = convertElementIdsToElementHandles($altFieldSource, $sourceMeta[0]);
		// remove empty entries, which can happen if an element referenced here no longer exists
		$sourceMeta[1] = array_filter($sourceMeta[1]);
		// unfortunately, sometimes sourceMeta[1] seems to be saved as element handles rather than element IDs, and in that case,
		// convertElementIdsToElementHandles() returns array(0 => 'none') which causes an error in the query below.
		// check for that case here and revert back to the value of sourceMeta[1] before convertElementIdsToElementHandles()
		if ((1 == count((array) $sourceMeta[1]) and isset($sourceMeta[1][0]) and "none" == $sourceMeta[1][0]) or $sourceMeta[1] == "none") {
			$sourceMeta[1] = $before_conversion;
		}
	}

	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	if (!$sourceFormObject = $form_handler->get($sourceMeta[0])) {
		return false; // the source form has been deleted, so there is nothing to resolve against
	}
	return array($sourceFormObject, is_array($sourceMeta[1]) ? $sourceMeta[1] : array($sourceMeta[1]));
}

// this function takes a value and a handle (field) and an entry id, and returns an array containing the item(s) that represent the value in a human readable way for use in a list of entries, dataset, etc
// unless the handle is a metadata handle, and then it is returned flat, because there's no way it would ever have multiple values
// in some cases, even a textbox field would come back with an array of values here, because an array of values could have been passed in, if for example the textbox field is on the many side of a one to many relationship
//
// Results are cached per value, per element, per entry, for the life of the request. The entry is
// part of the key because some element types genuinely depend on it, OTHER text most of all, which
// means the cache holds an entry for every value of every field of every entry that gets read. That
// pays for itself when the same value is prepped more than once, which is what rendering a screen
// does. A caller that reads every value exactly once, on the other hand, fills the cache with
// entries that will never be read, and at several thousand entries that is a lot of memory spent on
// nothing. Such a caller can set $GLOBALS['formulize_doNotCachePreppedValues'] to opt out of it.
// (Linked elements are unaffected: their conversion is cached inside
// convertForeignKeysToReadableValues, keyed by the foreign key alone, which is small and is reused
// across entries no matter who is asking.)
function prepvalues($value, $handle, $entry_id)
{

	$original_value = $value;
	static $cachedPrepedValues = array();
	$fk = (!isset($GLOBALS['formulize_useForeignKeysInDataset'][$handle]) and !isset($GLOBALS['formulize_useForeignKeysInDataset']['all']));
	$canCache = (!is_array($original_value) AND !isset($GLOBALS['formulize_doNotCachePreppedValues']));
	if ($canCache && isset($cachedPrepedValues[$original_value][$handle][$entry_id][$fk])) {
		return $cachedPrepedValues[$original_value][$handle][$entry_id][$fk];
	}

	// return metadata values without putting them in an array
	if (isMetaDataField($handle)) {
		if (!isset($GLOBALS['formulize_doNotCacheDataSet']) && $canCache) {
			$cachedPrepedValues[$original_value][$handle][$entry_id][$fk] = $value;
		}
		return $value;
	}

	$elementArray = formulize_getElementMetaData($handle, true);
	if(empty($elementArray)){
		throw new Exception("Could not find element metadata for handle '$handle' when preparing value for dataset.");
	}
	$type = $elementArray['ele_type'];

	$valueToReturn = "";
	$elementTypeHandler = xoops_getmodulehandler($type . "Element", "formulize");
	$preppedValue = $elementTypeHandler->prepareDataForDataset($value, $handle, $entry_id);
	if (!is_array($preppedValue)) {
		$valueToReturn = is_string($preppedValue) ? explode("*=+*:", trim($preppedValue, "*=+*:")) : array($preppedValue);
	} else {
		$valueToReturn = $preppedValue;
	}

	if (!isset($GLOBALS['formulize_doNotCacheDataSet']) && $canCache) {
		$cachedPrepedValues[$original_value][$handle][$entry_id][$fk] = $valueToReturn;
	}
	return $valueToReturn;
}

function microtime_float()
{
	return microtime(true);
}

/**
 * Retrieve data from forms, based on their connections as defined in the Formulize admin UI
 * Extensive documentation at https://formulize.org/developers/API/functions/gatherDataset/
 * @param int fid - The id number of the main form. The main form is the form that defines the "context" of the dataset, ie: each item in the dataset will be one record from the main form.
 * @param array elementHandles - Optional. An array of arrays, that defines the form elements to include in the dataset. If not specified, then all form elements are included. The outer array uses form ids as keys, and the value of each is an array of elements to gather from that form.
 * @param int|string|array filter - Optional. A filter that will limit the entries included in the dataset. A single number will be interpretted as an entry id in the main form. String and Array formats are documented in more detail at https://formulize.org/developers/API/functions/gatherDataset/
 * @param string andOr - Optional. Indicates what logical operator should be used between multiple filters. Defaults to AND.
 * @param array|string scope - Optional. An array of group ids, which define the scope of which entries should included in the dataset, based on the group ownership recorded when the entries were created. If not defined, all entries from all groups are included. You can use the buildScope function to create a valid $scope variable to pass into gatherDataset. Alternatively, this can be a snippet of SQL code that will be escaped and appended to the where clause of the query with: AND ( $scope )
 * @param int limitStart - Optional. The ordinal number of the record in the database that the dataset should start with, as used in a MySQL/MariaDB LIMIT clause.
 * @param int limitSize - Optional. The number of records after the limitStart that should be included in the dataset as used in a MySQL/MariaDB LIMIT clause.
 * @param string sortField - Optional. The element that should be used to sort the entries in the dataset. To sort by more than one field, pass a comma-separated list of elements, in priority order, eg: "year,price". Each entry is a form element handle/id (or a special key such as entry_id, creation_datetime, creator_email, owner_groups, etc).
 * @param string sortOrder - Optional. The direction in which the entries should be sorted: ASC/SORT_ASC or DESC/SORT_DESC (anything not recognised as descending is treated as ASC). Defaults to ASC. For a multi-field sortField, pass a comma-separated list of directions that lines up position-by-position with sortField, eg: "SORT_ASC,SORT_DESC" to sort year ascending then price descending. sortField and sortOrder are two separate parallel strings zipped back together by index during extraction - sortOrder never contains element references, only direction tokens.
 * @param int frid - Optional. The form relationship id, that defines the set of connections, as defined in the Formulize admin UI, that should be taken into account when gathering the dataset. Defaults to the Primary Relationship, which includes all connections between all forms. Only forms directly connected to the main form are included in the dataset. Set to zero to only include data from the main form itself, no connections.
 * @param bool bypassCache - Optional. If set to true, any previously cached result will be ignored and the data will always be fetched fresh from the database. This is useful if, for example, derived values or another process are changing data between calls to gatherDataset on the same page load.
 * @return array Returns the dataset as an array. You can use the functions getValue and getEntryIds to work with the resulting dataset
 * @formulizeElement $elementHandles lists
 * @formulizeElement $sortField commas
 */
function gatherDataset(
	$fid,
	$elementHandles = array(),
	$filter = "",
	$andOr = "AND",
	$scope = "",
	$limitStart = null,
	$limitSize = null,
	$sortField = "",
	$sortOrder = "ASC",
	$frid = -1,
	$bypassCache = false) {
		$cacheKey = $bypassCache ? 'bypass'.microtime(true) : '';
		if ($bypassCache) {
			$GLOBALS['formulize_doNotCacheDataSet'] = true;
		}
		return getData($frid, $fid, $filter, $andOr, $scope, $limitStart, $limitSize, $sortField, $sortOrder, filterElements: $elementHandles, cacheKey: $cacheKey);
}

/**
 * Retrieve data from forms, based on their connections. The older form of gatherDataset, which takes the relationship
 * first, and has some further options that Formulize uses itself. New code should use gatherDataset.
 * @param int framework - The form relationship id, or 0 or "" to include only the main form, or -1 for the Primary Relationship.
 * @param int form - The id number of the main form.
 * @param int|string|array filter - Optional. A filter that will limit the entries included in the dataset - see gatherDataset. A string starting with "SELECT " is taken as the query to run instead.
 * @param string andor - Optional. The logical operator used between multiple filters. Defaults to AND.
 * @param array|string scope - Optional. The scope of entries to include - see gatherDataset.
 * @param int limitStart - Optional. The ordinal number of the record the dataset should start with, as used in a LIMIT clause.
 * @param int limitSize - Optional. The number of records after limitStart to include, as used in a LIMIT clause.
 * @param string sortField - Optional. The element, or comma-separated list of elements, to sort by - see gatherDataset.
 * @param string sortOrder - Optional. The direction, or comma-separated list of directions, to sort in - see gatherDataset.
 * @param bool forceQuery - Optional. Gather the entries even when there are more than the list of entries limit set in the module preferences.
 * @param int mainFormOnly - Optional. Leave out the forms connected to the main form.
 * @param bool includeArchived - Optional. Include archived entries.
 * @param string dbTableUidField - Not in use. Kept for the order of the parameters.
 * @param bool id_reqsOnly - Optional. Return only the entry ids of the main form's entries, as the keys and values of an array.
 * @param bool resultOnly - Optional. Return the database result of the query, rather than the dataset.
 * @param array filterElements - Optional. The elements to include in the dataset, as an array of arrays of elements, keyed by form id - see gatherDataset's elementHandles.
 * @param string cacheKey - Optional. The key the result is cached under for the rest of the page load. Worked out from the other parameters if not given.
 * @return array The dataset - see gatherDataset.
 * @formulizeElement $sortField commas
 * @formulizeElement $filterElements lists
 */
function getData(
	$framework,
	$form,
	$filter = "",
	$andor = "AND",
	$scope = "",
	$limitStart = "",
	$limitSize = "",
	$sortField = "",
	$sortOrder = "",
	$forceQuery = false,
	$mainFormOnly = 0,
	$includeArchived = false,
	$dbTableUidField = "",
	$id_reqsOnly = false,
	$resultOnly = false,
	$filterElements = null,
	$cacheKey = ""
) {
	// $id_reqsOnly, only works with the main form!! returns array where keys and values are the id_reqs
	if ($framework == "") {
		// we want to afirmatively make this a zero and not a null or anything else, for purposes of having
		//  consistent cacheKeys
		$framework = 0;
	}
	if (is_numeric($framework)) {
		// further standardization, to make cachekeys work better
		$framework = intval($framework);
	}
	if (is_numeric($form)) {
		$form = intval($form);
	}
	if (is_numeric($filter)) {
		$filter = intval($filter);
	}
	if (!$cacheKey) {
		return getDataCached(
			$framework,
			$form,
			$filter,
			$andor,
			$scope,
			$limitStart,
			$limitSize,
			$sortField,
			$sortOrder,
			$forceQuery,
			$mainFormOnly,
			$includeArchived,
			$dbTableUidField,
			$id_reqsOnly,
			$resultOnly,
			$filterElements
		);
	}

	global $xoopsDB;

	if (is_string($filter) and substr($filter, 0, 7) == "SELECT ") {
		// use the SQL statement that has been passed in the $filter variable (for the export feature)
		$result = dataExtraction(
			intval($framework),
			intval($form),
			$filter,
			null,
			null,
			$limitStart,
			$limitSize,
			null,
			null,
			null,
			null,
			indexCacheKey: ""
		);
		return $result;
	}

	// check to see if this form is a "tableform", ie: a reference to plain db table
	$isTableForm = false;
	$isUserTableForm = false;
	$tableform = '';
	$formHandle = '';
	if (is_numeric($form)) {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($form);
		$isUserTableForm = $formObject && $formObject->isSystemUsersTableForm();
		$tableform = $formObject ? $formObject->getVar('tableform') : '';
		$formHandle = $formObject ? $formObject->getVar('form_handle') : '';
		// the userTableForm, ie: system managed users table reference, is handled like a regular query, not an old school data table extraction
		$isTableForm = !$isUserTableForm && ($tableform != '');
	}

	// handle old style sort and order values, normalizing each field of a comma-separated
	// multi-sort string (e.g. "SORT_ASC,SORT_DESC"). Whitelisting every component down to
	// "DESC" or "" keeps this safe from SQL injection (the tableform path below uses $sortOrder
	// unescaped) while preserving per-field direction for the multi-sort loop in dataExtraction().
	$sortOrder = implode(',', array_map(function ($order) {
		$order = trim($order);
		return ($order == "SORT_DESC" or $order == "DESC") ? "DESC" : "";
	}, explode(',', (string) $sortOrder)));

	if ($isTableForm) {
		$result = dataExtractionTableForm($tableform, $formHandle, $form, $filter, $andor, $limitStart, $limitSize, $sortField, $sortOrder, $resultOnly);
	} else {
		$indexCacheKey = isset($GLOBALS['formulize_doNotCacheDataSet']) ? "" : $cacheKey;
		$result = dataExtraction($framework, $form, $filter, $andor, $scope, $limitStart, $limitSize, $sortField, $sortOrder, $forceQuery, $mainFormOnly, $includeArchived, $id_reqsOnly, $resultOnly, $filterElements, $indexCacheKey);
	}

	if ($cacheKey and !isset($GLOBALS['formulize_doNotCacheDataSet'])) {
		// doNotCacheDataSet can be set, so that this query will be repeated next time instead of pulled from the cache. This is useful if a derived value makes changes to another field's value, and that value will be crucial later on in the same page load.
		// This is also useful to set when a query will not be done over again and we want to conserve resources esp. memory!
		$GLOBALS['formulize_cachedGetDataResults'][$cacheKey] = $result;
	}

	if (isset($GLOBALS['formulize_doNotCacheDataSet'])) {
		// this needs to be declared before or during each extraction that should not be cached...caching is too important a cost savings when building the page
		unset($GLOBALS['formulize_doNotCacheDataSet']);
	}

	return $result;
}


function getDataCached(
	$framework,
	$form,
	$filter = "",
	$andor = "AND",
	$scope = "",
	$limitStart = "",
	$limitSize = "",
	$sortField = "",
	$sortOrder = "",
	$forceQuery = false,
	$mainFormOnly = 0,
	$includeArchived = false,
	$dbTableUidField = "",
	$id_reqsOnly = false,
	$resultOnly = false,
	$filterElements = null
) {
	$cacheKey = serialize(func_get_args());
	if (isset($GLOBALS['formulize_cachedGetDataResults'][$cacheKey]) and !isset($GLOBALS['formulize_forceDerivedValueUpdate'])) {
		return $GLOBALS['formulize_cachedGetDataResults'][$cacheKey];
	} else {
		return getData($framework, $form, $filter, $andor, $scope, $limitStart, $limitSize, $sortField, $sortOrder, $forceQuery, $mainFormOnly, $includeArchived, $dbTableUidField, $id_reqsOnly, $resultOnly, $filterElements, $cacheKey);
	}
}


function dataExtraction($frame, $form, $filter, $andor, $scope, $limitStart, $limitSize, $sortField, $sortOrder, $forceQuery, $mainFormOnly, $includeArchived = false, $id_reqsOnly = false, $resultOnly = false, $filterElements = null, $indexCacheKey = "")
{
	global $xoopsDB;

	$andor = trim(strtolower($andor)) == "and" ? "AND" : "OR";

	$limitStart = intval($limitStart);
	$limitSize = intval($limitSize);

	// Alternate sort field substitution and SQL escaping are now applied per-field inside the sort loop below.

	if (isset($_GET['debug'])) {
		$time_start = microtime(true);
	}

	if ($scope == "uid=\"blankscope\"") {
		return array();
	}

	$frid = "";
	if (is_numeric($frame)) {
		$frid = $frame;
	}
	$fid = "";
	if (is_numeric($form)) {
		$fid = $form;
	}

	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$formObject = $form_handler->get($fid);

	$usersTable = $xoopsDB->prefix('users');
	$isUserTableForm = $formObject->isSystemUsersTableForm();
	$mainTable = $isUserTableForm ? $usersTable : DBPRE . "formulize_" . $formObject->getVar('form_handle');
	$mainIdColumn = $isUserTableForm ? "uid" : "entry_id";

	list($linkkeys, $linkisparent, $linkformids, $linktargetids, $linkselfids, $linkcommonvalue) = formulize_gatherLinkMetadata($frid, $fid, $mainFormOnly);
    // if there are no links from the mainform to others in the active relationship, then don't bother with the relationship
    if(empty($linkkeys)) {
        $frid = "";
    }

	//print_r( $linkformids );
	if (isset($GLOBALS['formulize_setBaseQueryForCalcs']) OR isset($GLOBALS['formulize_returnAfterSettingBaseQuery'])) {
		$GLOBALS['formulize_linkformidsForCalcs'] = $linkformids;
	}

	// now that we have the full details from the framework, figure out the full SQL necessary to get the entire dataset
	// This whole approach is predicated on being able to do reliable joins between the key fields of each form

	// Structure of the SQL should be...
	// SELECT main.entry_id, main.creation_uid, main.mod_uid, main.creation_datetime, main.mod_datetime, main.handle1...main.handleN, f2.entry_id, f2.1..f2.n, etc FROM formulize_A AS main [join syntax] WHERE main.handle1 = "whatever" AND/OR f2.handle1 = "whatever"
	// Join syntax:  if there are query terms on the f2 or subsequent forms, then use INNER JOIN formulize_B AS f2 ON main.1 LIKE CONCAT('%,', f2.entry_id, ',%') -- or no %, ,% if only one value is allowed
	// If there are no query terms on the f2 or subsequent forms, then use LEFT JOIN

	// establish the join type and all that

	$joinText = "";
	$exportOverrideQueries = array();

	$limitClause = "";
	if ($limitSize) {
		$limitClause = " LIMIT " . intval($limitStart) . ", " . intval($limitSize) . " ";
	}

	if (is_array($filter) or (substr($filter, 0, 6) != "SELECT" and substr($filter, 0, 6) != "INSERT")) { // if the filter is not itself a fully formed SQL statement...

		$config_handler = xoops_gethandler('config');
		$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
		if (trim($formulizeConfig['customScope']) != '' and strstr($formulizeConfig['customScope'], "return \$scope;")) {
			$customScope = eval(htmlspecialchars_decode($formulizeConfig['customScope'], ENT_QUOTES));
			if ($customScope !== false) {
				$scope = $customScope;
			}
		}

		// FIGURE OUT THE SCOPE (WHICH ENTRIES ARE INCLUDED BASED ON GROUPS ETC)
		$scopeFilter = "";
		if (is_array($scope)) { // assume any arrays are groupid arrays, and so make a valid scope string based on this.  Use the new entry owner table.
			if (count((array) $scope) > 0) {
				$start = true;
				foreach ($scope as $groupid) { // need to loop through the array, and not use implode, so we can sanitize the values
					if (!$start) {
						$scopeFilter .= " OR scope.groupid=" . intval($groupid);
					} else {
						$start = false;
						$scopeFilter = " AND EXISTS(SELECT 1 FROM " . DBPRE . "formulize_entry_owner_groups AS scope WHERE (scope.entry_id=main.entry_id AND scope.fid=" . intval($fid) . ") AND (scope.groupid=" . intval($groupid);
					}
				}
				$scopeFilter .= ")) "; // need two closing brackets for the exists statement and its where clause
			} else { // no valid entries found, so show no entries
				$scopeFilter = " AND main.entry_id<0 ";
			}
		} elseif ($scope) { // need to handle old "uid = X OR..." syntax
			$scopeFilter = formulize_db_escape(" AND (" . str_replace("uid", "main.creation_uid", $scope) . ") ");
		}
		if ($isUserTableForm) {
			// owner_groups scope doesn't apply to users table; remap column refs for string/numeric scopes
			if (strpos($scopeFilter, 'formulize_entry_owner_groups') !== false) {
				$scopeFilter = "";
			} else {
				$scopeFilter = str_replace("main.creation_uid", "main.uid", $scopeFilter);
				$scopeFilter = str_replace("main.entry_id", "main.uid", $scopeFilter);
			}
		}

		// PARSE THE FILTER THAT HAS BEEN PASSED IN, INTO WHERE CLAUSE AND OTHER RELATED CLAUSES WE WILL NEED
		// parsing the filter MUST come early in the process, because other things rely on it!
		formulize_getElementMetaData("", false, $fid); // initialize the element metadata for this form...serious performance gain from this
		list($formFieldFilterMap, $whereClause, $orderByClause, $oneSideFilters, $otherPerGroupFilterJoins, $otherPerGroupFilterWhereClause, $missingEntrySatisfiesSearch, $emptySetFilters) = formulize_parseFilter($filter, $andor, $linkformids, $fid, $frid, $scope, $isUserTableForm);

		// ***********************
		// NOTE:  the oneSideFilters are divided into two sections, the AND filters and OR filters for a given form
		// These will need to be constructed differently if we are ever to support OR filters that are spread across forms.
		// Right now, oneSideFilters get rendered with all other filters for their form, which is fine if the OR filters all belong to the same form
		// But if there are OR filters on two different forms, then we will need to do some kind of much more complex handling of the OR filters, or else the count query, and the queries for calculations, will be screwed up
		// The proper approach to this would be to have the AND oneSideFilters divided by form, like now, but for the ORs, we would need to loop through all ORs on all forms at once, and concatenate them somehow, ie:
		// foreach($oneSideFilters as $thisOneSideFid=>$oneSideFilterData) {
		//   foreach($oneSideFilterData as $oneSideAndOr=>$thisOneSideFilter) {
		//     if($oneSideAndOr == "and") { // note, it's forced to lowercase in the parseFilter function
		//       // then add this filter to the exists/other construction/whatever for this particular form
		//     } else {
		//       // then add this filter to a more complex exists/other construction/whatever that contains all the ORs, grouped by form, with ORs in between them
		//       // ie, the final output would be like:  AND ( exists(select 1 from table1 where field11=x or field12=y) OR exists(select 1 from table2 where field21 LIKE '%t%') OR (exists(select 1 from table3 where field31 > 23) )
		//       // And this entire construction would be then added to queries, to account properly for all the OR operators that had been requested
		//     }
		//   }
		// }

		// NOTE: Oct 17 2011 -- since we are now splitting multiform queries into may different individual collections of entries, it may be possible to do what's suggested above more easily. However, we still need the full where clause at our disposal in the main query that gets the main form entry ids, or else we'll have an incorrect master list of entry ids to return.  :-(

		// ***********************

		$mainFormWhereClause = '';
		if (isset($oneSideFilters[$fid])) {
			foreach ($oneSideFilters[$fid] as $thisOneSideFilter) {
				$mainFormWhereClause .= " AND ( $thisOneSideFilter ) ";
			}
		}

		$firstThreeCharsOfWhere = substr(strtolower(trim($whereClause)), 0, 3);
		if ($firstThreeCharsOfWhere != 'and' and $whereClause) {
			$whereClause = "AND $whereClause";
		}

		// create the per-group filters, if any, that apply to this user
		global $xoopsDB;
		$perGroupFilter = "";
		$perGroupFiltersPerForms = array(); // used with exists clauses and other per-form situations
		if ($xoopsDB) {
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$perGroupFilter = $form_handler->getPerGroupFilterWhereClause($fid, "main");
			$perGroupFiltersPerForms[$fid] = $perGroupFilter;
			if ($frid) {
				foreach ($linkformids as $id => $thisLinkFid) {
					if ($thisLinkFid == $fid) {
						continue; // a form linked to itself would overwrite the main form's clause with one that uses its fN alias, which is not in scope in the count and calculation queries...the self-join gets its own clause when the join is made below
					}
					$perGroupFiltersPerForms[$thisLinkFid] = $form_handler->getPerGroupFilterWhereClause($thisLinkFid, "f" . $id);
				}
			}
		}

		// FIGURE OUT JOIN CLAUSES FOR ANY RELATED FORMS THAT ARE INVOLVED IN THIS QUERY
		$linkSelect = "";
		$existsJoinText = "";
		if ($frid) {
			$joinHandles = formulize_getJoinHandles(array(0 => $linkselfids, 1 => $linktargetids)); // get the element handles for these elements, since we need those to properly construct the join clauses
			$newJoinText = ""; // "new" variables initilized in each loop
			$joinTextIndex = array();
			$linkSelectIndex = array();
			$newexistsJoinText = "";
			$joinText = ""; // not "new" variables persist (with .= operator)
			foreach ($linkformids as $id => $linkedFid) {

				$formAliasId = $id;

				// IGNORE recursive connections if...
				// 1. they are not 'parent' connections
				// OR 2. we are not looking for a single entry in the main form (ie: a list of entries), because the children would be mixed into the same bucket as the main entries, and entries with no children would get an empty record in that bucket
				// OR 3. we are looking for a single entry in the main form, but it is not the same as an entry we just submitted
				// OR 4. we are looking for a single entry in the main form, that is not the parent entry in the recursive relationship
				// OR 5. we are looking for a single entry in the main form, that is the parent entry but it has no children in the recursive relationship
				// THIS MEANS WE CANNOT HAVE RECURSIVE ONE-TO-ONE CONNECTIONS!
				// Probably for the best? would there be some kind of silly looping going on there?
				$singleEntryFilterValue = $linkedFid == $fid ? formulize_filterHasSingleEntry($filter) : false;
				if ($linkedFid == $fid
					AND (
						!$linkisparent[$id]
						OR !$singleEntryFilterValue
						OR !isset($_POST['ventry'])
						OR $_POST['ventry'] != $singleEntryFilterValue
						OR entryIsParentInRecursiveRelationship($singleEntryFilterValue, $linkselfids[$id]) == false
						OR entryHasChildrenInRecursiveRelationship($singleEntryFilterValue, $linkselfids[$id]) == false
					)
				) {
					//print "Ignoring $linkedFid when fid is $fid and linkisparent: ".$linkisparent[$id].' - ventry: '.$_POST['ventry']." - filter: $filter<br>";
					continue;
				}

				// validate that the join conditions are valid...either both must have a value, or neither must have a value (match on user id)...otherwise the join is not possible
				if (($joinHandles[$linkselfids[$id]] and $joinHandles[$linktargetids[$id]]) or ($linkselfids[$id] == '' and $linktargetids[$id] == '')) {
					formulize_getElementMetaData("", false, $linkedFid); // initialize the element metadata for this form...serious performance gain from this
					// fN.* selects every field as stored, so the form's encrypted fields are added after it, decrypted, under their own names. When only
					// some elements are asked for, fN.* is replaced with those below, and each encrypted one is decrypted there instead, so nothing is added here.
					$linkSelectIndex[$formAliasId] = "f$formAliasId.entry_id AS f" . $formAliasId . "_entry_id, f$formAliasId.creation_uid AS f" . $formAliasId . "_creation_uid, f$formAliasId.mod_uid AS f" . $formAliasId . "_mod_uid, f$formAliasId.creation_datetime AS f" . $formAliasId . "_creation_datetime, f$formAliasId.mod_datetime AS f" . $formAliasId . "_mod_datetime, f$formAliasId.*" . ($filterElements ? "" : formulize_decryptedColumnsSQL($linkedFid, "f$formAliasId"));
					$linkSelect .= ", ".$linkSelectIndex[$formAliasId];
					// when a main form entry with no connected entry would satisfy the search on this form, stay with a LEFT JOIN so those entries survive the join, and then get matched by the "IS NULL" terms in the where clause
					// an empty set expression on this form does the same thing for a different reason: an entry with nothing connected to it satisfies "no connected entry matches this" by definition, so it has to survive the join to be tested
					$joinType = (isset($formFieldFilterMap[$linkedFid]) AND !isset($missingEntrySatisfiesSearch[$linkedFid]) AND !isset($emptySetFilters[$linkedFid])) ? "INNER" : "LEFT";
					$linkedFormObject = $form_handler->get($linkedFid);
					if($linkedFormObject->getVar('entries_are_users')) {
						$linkedEauUidColumn = 'formulize_user_account_uid_' . $linkedFid;
						$eauAlias = "f$formAliasId";
						$eauLinkedJoinTextIndex[$linkedFid]  = " LEFT JOIN " . DBPRE . "users AS eau_usertable_{$eauAlias} ON {$eauAlias}.`$linkedEauUidColumn` = eau_usertable_{$eauAlias}.uid";
						$eauLinkedJoinTextIndex[$linkedFid] .= " LEFT JOIN " . DBPRE . "profile_profile AS eau_profile_{$eauAlias} ON eau_usertable_{$eauAlias}.uid = eau_profile_{$eauAlias}.profileid";
						$eauLinkedSelectFieldIndex[$linkedFid] = ", eau_usertable_{$eauAlias}.uid AS {$eauAlias}_eau_uid"
							. ", eau_usertable_{$eauAlias}.login_name AS {$eauAlias}_eau_login_name"
							. ", eau_usertable_{$eauAlias}.email AS {$eauAlias}_eau_email"
							. ", eau_usertable_{$eauAlias}.uname AS {$eauAlias}_eau_uname"
							. ", eau_usertable_{$eauAlias}.notify_method AS {$eauAlias}_eau_notify_method"
							. ", eau_profile_{$eauAlias}.`2faphone` AS {$eauAlias}_eau_2faphone"
							. ", eau_profile_{$eauAlias}.timezone AS {$eauAlias}_eau_timezone"
							. ", eau_profile_{$eauAlias}.`2famethod` AS {$eauAlias}_eau_2famethod";
					}
					$joinText .= " $joinType JOIN " . DBPRE . "formulize_" . $linkedFormObject->getVar('form_handle') . " AS f$formAliasId ON"; // NOTE: we are aliasing the linked form tables to f$id where $id is the key of the position in the linked form metadata arrays where that form's info is stored
					$newexistsJoinText = $existsJoinText ? " $andor " : "";
					$newexistsJoinText .= " EXISTS(SELECT 1 FROM " . DBPRE . "formulize_" . $linkedFormObject->getVar('form_handle') . " AS f$formAliasId WHERE "; // set this up also so we have it available for one to many/many to one calculations that require it
					$newJoinText = formulize_generateJoinSQL($id, $formAliasId, $linkcommonvalue, $linkselfids, $linktargetids);
					if ($linkedFid == $fid) {
						$newJoinText .= $form_handler->getPerGroupFilterWhereClause($linkedFid, "f" . $formAliasId); // self-join is not in the per-form map, since its clause would replace the main form's, see above
					} elseif (isset($perGroupFiltersPerForms[$linkedFid])) {
						$newJoinText .= $perGroupFiltersPerForms[$linkedFid];
					}
					$joinTextIndex["f" . $formAliasId] = $newJoinText;
					$joinText .= $newJoinText;
					$hasOneSideFilters = (isset($oneSideFilters[$linkedFid]) AND is_array($oneSideFilters[$linkedFid]) AND count($oneSideFilters[$linkedFid]) > 0);
					$hasEmptySetFilters = (isset($emptySetFilters[$linkedFid]) AND is_array($emptySetFilters[$linkedFid]) AND count($emptySetFilters[$linkedFid]) > 0);
					if (($hasOneSideFilters OR $hasEmptySetFilters) AND $linkedFid != $fid) { // only setup the existsJoinText when there is a where clause that applies to this form...otherwise, we don't care, this form is not relevant to the query that the calculations will do (except maybe when the mainform is not the one-side form...but that's another story). Also, don't do this with self-referential connections: the filters for this form are the main form's own filters, which are already applied to main directly, and wrapping them in an exists clause on the self-join would also require every matching main entry to have a connected entry in the same form, so entries with no children would drop out of the count and the calculations.
						// If this linked form is entries_are_users and any filter references its EAU table aliases,
						// inject those joins inside the EXISTS subquery (before the WHERE).
						$existsEauJoins = "";
						if (isset($eauLinkedJoinTextIndex[$linkedFid])) {
							$linkedFilterContent = implode(' ', ($hasOneSideFilters ? $oneSideFilters[$linkedFid] : array()))
								. ' ' . implode(' ', ($hasEmptySetFilters ? $emptySetFilters[$linkedFid] : array()));
							$eauAlias = "f$formAliasId";
							if (strpos($linkedFilterContent, "eau_usertable_{$eauAlias}") !== false ||
								strpos($linkedFilterContent, "eau_profile_{$eauAlias}") !== false) {
								$existsEauJoins = $eauLinkedJoinTextIndex[$linkedFid];
							}
						}
						$thisLinkedFidPerGroupFilter = isset($perGroupFiltersPerForms[$linkedFid]) ? $perGroupFiltersPerForms[$linkedFid] : "";
						$existsBoolean = $existsJoinText ? " $andor " : "";
						$existsFromAndAlias = DBPRE . "formulize_" . $linkedFormObject->getVar('form_handle') . " AS f$formAliasId";
						$existsClausesForThisForm = array();
						if ($hasOneSideFilters) {
							$thisExists = " EXISTS(SELECT 1 FROM $existsFromAndAlias $existsEauJoins WHERE " . $newJoinText;
							foreach ($oneSideFilters[$linkedFid] as $thisOneSideFilter) {
								$thisExists .= " AND ( $thisOneSideFilter $thisLinkedFidPerGroupFilter) ";
							}
							$thisExists .= ") "; // close the exists clause itself
							// the exists clause on its own throws away main form entries that have nothing connected to them at all, so when those entries would satisfy the search, allow for them explicitly.
							// Note $newJoinText already has this form's per group filter on the end of it, so a connected entry the user isn't allowed to see counts as no connected entry, which is what we want.
							if (isset($missingEntrySatisfiesSearch[$linkedFid])) {
								$thisExists = " ( $thisExists OR NOT EXISTS(SELECT 1 FROM $existsFromAndAlias $existsEauJoins WHERE $newJoinText) ) ";
							}
							$existsClausesForThisForm[] = $thisExists;
						}
						// Empty set expressions are the mirror image: the main form entry qualifies only when no connected entry matches the conditions.
						// Each expression is its own clause, and they are always AND'd, since each one names a connected entry that must not be there.
						// An entry with nothing connected to it passes these automatically, which is the behaviour we want and why the join is left open.
						if ($hasEmptySetFilters) {
							foreach ($emptySetFilters[$linkedFid] as $thisEmptySetFilter) {
								$existsClausesForThisForm[] = " NOT EXISTS(SELECT 1 FROM $existsFromAndAlias $existsEauJoins WHERE " . $newJoinText . " AND ( $thisEmptySetFilter $thisLinkedFidPerGroupFilter) ) ";
							}
						}
						// bracket the clauses for this form when there is more than one of them, so the global and/or between forms cannot bind into the middle of the set
						if ($existsClausesForThisForm) {
					    $existsJoinText .= $existsBoolean . " ( " . implode(" AND ", $existsClausesForThisForm) . " ) ";
						}
					}
				}
			}
		}

		// specify the join info for user table (depending whether there's a query on creator_email or not)
		if ($isUserTableForm) {
			// main IS the users table — self-join on uid so usertable.email etc. still resolve
			$userJoinText = " LEFT JOIN " . DBPRE . "users AS usertable ON main.uid=usertable.uid";
		} else {
			$userJoinType = (isset($formFieldFilterMap['creator_email']) AND $formFieldFilterMap['creator_email']) ? "INNER" : "LEFT";
			$userJoinText = " $userJoinType JOIN " . DBPRE . "users AS usertable ON main.creation_uid=usertable.uid";
		}

		// Build EAU (entries_are_users) join and select variables for the main form
		$eauMainJoinText = "";
		$eauMainSelectFields = "";
		if(!isset($eauLinkedJoinTextIndex)) { $eauLinkedJoinTextIndex = array(); }
		if(!isset($eauLinkedSelectFieldIndex)) { $eauLinkedSelectFieldIndex = array(); }
		if($formObject->getVar('entries_are_users')) {
			$mainEauUidColumn = 'formulize_user_account_uid_' . $fid;
			$eauMainJoinText  = " LEFT JOIN " . DBPRE . "users AS eau_usertable_main ON main.`$mainEauUidColumn` = eau_usertable_main.uid";
			$eauMainJoinText .= " LEFT JOIN " . DBPRE . "profile_profile AS eau_profile_main ON eau_usertable_main.uid = eau_profile_main.profileid";
			$eauMainSelectFields = ", eau_usertable_main.uid AS main_eau_uid"
				. ", eau_usertable_main.login_name AS main_eau_login_name"
				. ", eau_usertable_main.email AS main_eau_email"
				. ", eau_usertable_main.uname AS main_eau_uname"
				. ", eau_usertable_main.notify_method AS main_eau_notify_method"
				. ", eau_profile_main.`2faphone` AS main_eau_2faphone"
				. ", eau_profile_main.timezone AS main_eau_timezone"
				. ", eau_profile_main.`2famethod` AS main_eau_2famethod";
		}
		$eauLinkedJoinText = implode("", $eauLinkedJoinTextIndex);
		$eauAllJoinText = $eauMainJoinText . $eauLinkedJoinText; // kept for reference; use the parts separately in FROM clauses
		$eauAllSelectFields = $eauMainSelectFields . implode("", $eauLinkedSelectFieldIndex);

		// FIGURE OUT THE SORT CLAUSE
		$sortFid = $fid;
		$sortIsOnMain = true;
		$ownerGroupsSortSelect = "";
		$creatorEmailSortSelect = "";
		$profileSortSelect = "";
		$filterSetsTheOrder = $orderByClause ? true : false; // and its clause ends with a LIMIT, so nothing can be added to it
		if (!$orderByClause and $sortField) {
			// Support comma-separated multi-sort: "year,price" / "SORT_ASC,SORT_DESC"
			$sortFields = array_map('trim', explode(',', $sortField));
			$sortOrders = array_map('trim', explode(',', $sortOrder));
			$orderByParts = [];
			// $frameworkSafeOrderByParts holds only parts safe for $entryIdQuery and the temp table INSERT
			// (i.e. only main-form columns, usertable.email, and owner_groups_subquery — no connected-form aliases)
			$frameworkSafeOrderByParts = [];
			// $connectedFormOrderByParts holds the parts on connected forms, by their alias, ie: f0. They order the entries in each connected
			// form's query, so the values in a cell follow the sort, as they do when everything is one query
			$connectedFormOrderByParts = [];
			// $primarySort* vars capture the first sort field for the framework path after the loop
			$primarySortField = null;
			$primarySortOrder = null;
			$primarySortFid = $fid;
			$primarySortFidAlias = "main";
			$primarySortIsOnMain = true;
			foreach ($sortFields as $sfIndex => $sortField) {
				// Normalize the per-field order value
				$sortOrder = isset($sortOrders[$sfIndex]) ? $sortOrders[$sfIndex] : '';
				$sortOrder = ($sortOrder == "SORT_DESC" or $sortOrder == "DESC") ? "DESC" : "";

				$sortFid = $fid;
				$sortIsOnMain = true;
				$sortFidAlias = "main";

				if ($sortField == "creation_uid" or $sortField == "mod_uid" or $sortField == "creation_datetime" or $sortField == "mod_datetime" or $sortField == "revision_id") {
				} elseif ($sortField == "uid") {
					$sortField = "creation_uid";
				} elseif ($sortField == "proxyid") {
					$sortField = "mod_uid";
				} elseif ($sortField == "creation_date") {
					$sortField = "creation_datetime";
				} elseif ($sortField == "mod_date") {
					$sortField = "mod_datetime";
				} elseif ($sortField == "entry_id") {
					$sortField = "entry_id";
				} elseif ($sortField == "creator_email") {
					$sortField = "usertable.email";
					$creatorEmailSortSelect = ", usertable.email";
				} elseif ($sortField == "owner_groups") {
					global $xoopsDB, $ownerGroupSearchClause; // ownerGroupSearchClause set in parsing of filter, which much come first!
					$groupsTableJoinType = $ownerGroupSearchClause ? "INNER" : "LEFT";
					$ownerGroupsSortSelect = ", (SELECT GROUP_CONCAT(g.name ORDER BY g.name ASC SEPARATOR '*/-+,')
					FROM " . $xoopsDB->prefix('formulize_entry_owner_groups') . " AS eog
					$groupsTableJoinType JOIN " . $xoopsDB->prefix('groups') . " AS g
					ON eog.groupid = g.groupid
					INNER JOIN " . $xoopsDB->prefix('group_permission') . " AS p
					ON eog.groupid = p.gperm_groupid AND eog.fid = p.gperm_itemid
					WHERE eog.fid=$fid
					AND eog.entry_id = main.entry_id
					AND p.gperm_modid = " . getFormulizeModId() . "
					AND p.gperm_name = 'view_form'
					$ownerGroupSearchClause
					GROUP BY eog.entry_id) AS owner_groups_subquery";
					$sortField = "owner_groups_subquery";
				} elseif ($isUserTableForm && strpos($sortField, 'formulize_user_account_') === 0) {
					// Parse canonical handle: formulize_user_account_{type}_{formId}
					$sortEauFidStr = substr($sortField, strrpos($sortField, '_') + 1);
					$sortEauType = substr($sortField, strlen('formulize_user_account_'), strlen($sortField) - strlen('formulize_user_account_') - strlen('_' . $sortEauFidStr));
					global $xoopsDB;
					require_once XOOPS_ROOT_PATH . '/modules/formulize/class/userAccountElement.php';
					$eauSortRegistry = formulizeUserAccountElementHandler::getTypeRegistry();
					if ($sortEauType === 'groupmembership') {
						$profileSortAlias = 'profile_sort_groupmembership';
						$profileSortSelect .= ", (SELECT GROUP_CONCAT(g.name ORDER BY g.name ASC SEPARATOR '*/-+,') FROM " . $xoopsDB->prefix('groups_users_link') . " AS gul JOIN " . $xoopsDB->prefix('groups') . " AS g ON g.groupid = gul.groupid WHERE gul.uid = main.uid AND gul.groupid NOT IN (" . XOOPS_GROUP_USERS . "," . XOOPS_GROUP_ANONYMOUS . ")) AS $profileSortAlias";
						$sortField = $profileSortAlias;
					} elseif (isset($eauSortRegistry[$sortEauType]) && $eauSortRegistry[$sortEauType]['profileColumn'] !== null) {
						$profileSortAlias = 'profile_sort_' . preg_replace('/[^a-z0-9]/i', '_', $sortEauType);
						$ppCol = $eauSortRegistry[$sortEauType]['profileColumn'];
						$profileSortSelect .= ", (SELECT pp.`" . formulize_db_escape($ppCol) . "` FROM " . $xoopsDB->prefix('profile_profile') . " AS pp WHERE pp.profileid = main.uid) AS $profileSortAlias";
						$sortField = $profileSortAlias;
					} elseif (isset($eauSortRegistry[$sortEauType]) && $eauSortRegistry[$sortEauType]['column'] !== null) {
						$col = $eauSortRegistry[$sortEauType]['column'];
						$typeHandler = xoops_getmodulehandler($eauSortRegistry[$sortEauType]['eleType'] . 'Element', 'formulize');
						if ($typeHandler && ($customExpr = $typeHandler->buildSortExpression('main')) !== null) {
							$profileSortAlias = 'profile_sort_' . preg_replace('/[^a-z0-9]/i', '_', $sortEauType);
							$profileSortSelect .= ", $customExpr AS $profileSortAlias";
							$sortField = $profileSortAlias;
						} else {
							// Real column on users table — sort directly via main.*
							$sortField = $col;
							// Falls through to standard sort path; $sortFid stays as $fid → $sortFidAlias = "main"
						}
					} else {
						continue; // unknown or non-sortable type, skip
					}
				} elseif (!$isUserTableForm && $formObject->getVar('entries_are_users') && strpos($sortField, 'formulize_user_account_') === 0) {
					// EAU form (not system users table): resolve userAccount element to its backing column
					// via subquery on the UID stored in the main form table, so this works with or without
					// the eau_usertable_main join being present (e.g. in count/entryId sub-queries).
					$sortEauFidStr = substr($sortField, strrpos($sortField, '_') + 1);
					$sortEauType = substr($sortField, strlen('formulize_user_account_'), strlen($sortField) - strlen('formulize_user_account_') - strlen('_' . $sortEauFidStr));
					require_once XOOPS_ROOT_PATH . '/modules/formulize/class/userAccountElement.php';
					$eauSortRegistry = formulizeUserAccountElementHandler::getTypeRegistry();
					$mainEauUidColumn = formulize_db_escape('formulize_user_account_uid_' . $fid);
					if ($sortEauType === 'groupmembership') {
						$profileSortAlias = 'profile_sort_groupmembership';
						$profileSortSelect .= ", (SELECT GROUP_CONCAT(g.name ORDER BY g.name ASC SEPARATOR '*/-+,') FROM " . $xoopsDB->prefix('groups_users_link') . " AS gul JOIN " . $xoopsDB->prefix('groups') . " AS g ON g.groupid = gul.groupid WHERE gul.uid = main.`$mainEauUidColumn` AND gul.groupid NOT IN (" . XOOPS_GROUP_USERS . "," . XOOPS_GROUP_ANONYMOUS . ")) AS $profileSortAlias";
						$sortField = $profileSortAlias;
					} elseif (isset($eauSortRegistry[$sortEauType]) && $eauSortRegistry[$sortEauType]['profileColumn'] !== null) {
						$ppCol = $eauSortRegistry[$sortEauType]['profileColumn'];
						$profileSortAlias = 'profile_sort_' . preg_replace('/[^a-z0-9]/i', '_', $sortEauType);
						$profileSortSelect .= ", (SELECT pp.`" . formulize_db_escape($ppCol) . "` FROM " . $xoopsDB->prefix('profile_profile') . " AS pp WHERE pp.profileid = main.`$mainEauUidColumn`) AS $profileSortAlias";
						$sortField = $profileSortAlias;
					} elseif (isset($eauSortRegistry[$sortEauType]) && $eauSortRegistry[$sortEauType]['column'] !== null) {
						$col = $eauSortRegistry[$sortEauType]['column'];
						$profileSortAlias = 'profile_sort_' . preg_replace('/[^a-z0-9]/i', '_', $sortEauType);
						$typeHandler = xoops_getmodulehandler($eauSortRegistry[$sortEauType]['eleType'] . 'Element', 'formulize');
						$customExpr = ($typeHandler) ? $typeHandler->buildSortExpression('u') : null;
						$colExpr = ($customExpr !== null) ? $customExpr : "u.`" . formulize_db_escape($col) . "`";
						$profileSortSelect .= ", (SELECT $colExpr FROM " . $xoopsDB->prefix('users') . " AS u WHERE u.uid = main.`$mainEauUidColumn`) AS $profileSortAlias";
						$sortField = $profileSortAlias;
					} else {
						continue; // unknown or non-sortable EAU type, skip
					}
				} else {
					// Check for alternate sort field (e.g., "Full Name" element configured to sort by "Last Name")
					$element_handler = xoops_getmodulehandler('elements', 'formulize');
					if ($sortElementObject = $element_handler->get($sortField)) {
						if ($sortElementObject->getVar('ele_sort')) {
							if ($altSortElementObject = $element_handler->get($sortElementObject->getVar('ele_sort'))) {
								$sortField = $altSortElementObject->getVar('ele_handle');
							}
						}
					} else {
						// Element handle not found — skip this sort field
						continue;
					}
					$elementMetaData = formulize_getElementMetaData($sortField, true); // need to get form that sort field is part of...
					$sortFid = $elementMetaData['id_form'];
				}

				$sortField = formulize_db_escape($sortField);
				$sortOrder = formulize_db_escape($sortOrder);

				if ($sortFid == $fid) {
					$sortFidAlias = "main";
				} else {
					$sortFidAlias = "f" . array_keys($linkformids, $sortFid)[0]; // position of this form in the linking relationships is important for identifying which form alias to use
					$sortIsOnMain = false;
				}

				if ($sortField == "owner_groups_subquery" OR $sortField == "usertable.email" OR strpos($sortField, 'profile_sort_') === 0) {
					$sortFieldFullValue = $sortField; // selected under this name, see above
				} else {
					$sortFieldFullValue = formulize_sortValueSQL($sortField, $sortFidAlias);
				}

				$orderByParts[] = "$sortFieldFullValue $sortOrder";
				if ($sortIsOnMain) {
					$frameworkSafeOrderByParts[] = "$sortFieldFullValue $sortOrder";
				} else {
					$connectedFormOrderByParts[$sortFidAlias][] = "$sortFieldFullValue $sortOrder";
				}

				// Capture first sort field vars for the framework path (non-main sort subquery only applies to primary sort)
				if ($sfIndex === 0) {
					$primarySortField = $sortField;
					$primarySortOrder = $sortOrder;
					$primarySortFid = $sortFid;
					$primarySortFidAlias = $sortFidAlias;
					$primarySortIsOnMain = $sortIsOnMain;
				}
			}
			// Restore primary sort vars for the framework path below (loop vars hold last iteration's values)
			$sortField = $primarySortField;
			$sortOrder = $primarySortOrder;
			$sortFid = $primarySortFid;
			$sortFidAlias = $primarySortFidAlias;
			$sortIsOnMain = $primarySortIsOnMain;
			if ($orderByParts) {
				$orderByClause = " ORDER BY " . implode(", ", $orderByParts) . " ";
			}
		}
		if (!$orderByClause) {
			$orderByClause = $isUserTableForm ? "ORDER BY main.uid" : "ORDER BY main.entry_id";
		}
		// Nothing above orders a connected form's entries within a main entry, unless the sort is on that form, and then MariaDB and MySQL
		// return them in different orders. So they come in the order they were made, after the sort, in the single query, here, and in
		// each connected form's query, below. The main entry's id goes first, so entries that tie in the sort don't have their rows mixed.
		if (!$filterSetsTheOrder AND count((array) $linkformids) == 1 AND isset($joinTextIndex["f" . key($linkformids)])) {
			$orderByClause .= ", main.$mainIdColumn, f" . key($linkformids) . ".entry_id ";
		}

		debug_memory("Before retrieving mainresults");

		// DO A PRELIMINARY QUERY TO COUNT THE NUMBER OF RESULTS IN THE DATASET, INDEPENDENT OF WHAT WE WILL QUERY TO GET THE ACTUAL DATA
		$revisionTableYesNo = (!$frid and !$isUserTableForm and isset($GLOBALS['formulize_getDataFromRevisionsTable'])) ? "_revisions" : "";
		$countMasterResults = "SELECT COUNT(main.$mainIdColumn) FROM " . $mainTable . $revisionTableYesNo . " AS main ";
		// Only include the main-form EAU join when the COUNT WHERE clause actually references those aliases.
		// Linked-form EAU joins (eau_usertable_f0, etc.) are never valid here since linked tables are not in scope.
		// The EXISTS clauses count too, since the main form's terms in an "any of" set with one connected form are in that form's EXISTS (see formulize_parseFilter)
		$countWhereContent = $mainFormWhereClause . $scopeFilter . $otherPerGroupFilterWhereClause . $existsJoinText;
		$eauCountJoinText = (strpos($countWhereContent, 'eau_usertable_main') !== false || strpos($countWhereContent, 'eau_profile_main') !== false) ? $eauMainJoinText : "";
		$countMasterResults .= "$userJoinText $eauCountJoinText $otherPerGroupFilterJoins WHERE main.$mainIdColumn>0 $mainFormWhereClause $scopeFilter $otherPerGroupFilterWhereClause ";
		$countMasterResults .= $existsJoinText ? " AND ($existsJoinText) " : "";
		$countMasterResults .= isset($perGroupFiltersPerForms[$fid]) ? $perGroupFiltersPerForms[$fid] : "";

		// The FROM and WHERE of the queries that gather the entries. They're built here, before anything is run, so that the
		// queries below and the list entries query just after this are made of the same strings. Change them here, not in copies.

		// if this is being done for gathering calculations, and the calculation is requested on the one side of a one to many/many to one relationship, then we will need to use different SQL to avoid duplicate values being returned by the database
		// note: when the main form is on the many side of the relationship, then we need to do something rather different...not sure what it is yet...the SQL as prepared is based on the calculation field and the main form being the one side (and so both are called main), but when field is on one side and main form is many side, then the aliases don't match, and scopefilter issues abound.
		// NOTE: Oct 17 2011 - the $oneSideSQL is also used when there are multiple linked subforms, since the exists structure is efficient compared to multiple joins
		$oneSideSQL = " FROM " . $mainTable . " AS main $userJoinText $eauMainJoinText WHERE main.$mainIdColumn>0 $scopeFilter "; // does the mainFormWhereClause need to be used here too?  Needs to be tested. -- further note: Oct 17 2011 -- appears oneSideFilters[fid] is the same as the mainformwhereclause
		$oneSideSQL .= $existsJoinText ? " AND ($existsJoinText) " : "";
		if (isset($oneSideFilters[$fid]) AND is_array($oneSideFilters[$fid]) AND count($oneSideFilters[$fid]) > 0) {
			$oneSideSQL .= " AND (";
			$start = true;
			foreach ($oneSideFilters[$fid] as $thisOneSideFilter) {
				$oneSideSQL .= $start ? " ( $thisOneSideFilter ) " : " $andor ( $thisOneSideFilter ) ";
				$start = false;
			}
			$oneSideSQL .= ") ";
		}
		$oneSideSQL .= isset($perGroupFiltersPerForms[$fid]) ? $perGroupFiltersPerForms[$fid] : "";

		// the single query, used when there's one connected form or none. $limitByEntryId and $orderByClause go on the end, below
		$restOfTheSQLFromWhere = " FROM " . $mainTable . $revisionTableYesNo . " AS main $userJoinText $eauMainJoinText $joinText $eauLinkedJoinText $otherPerGroupFilterJoins WHERE main.$mainIdColumn>0 $whereClause $scopeFilter $perGroupFilter $otherPerGroupFilterWhereClause ";

		// the query for each connected form, when there's more than one. The join to the temp table of main form entries goes between the two parts, below
		$linkQueryFromAndWhere = array();
		if (count((array) $linkformids) > 1) {
			foreach ($linkformids as $linkId => $thisLinkFid) {
				if(!isset($joinTextIndex["f" . $linkId])) {
					continue;
				}
				$linkedFormObject = $form_handler->get($thisLinkFid);
				$linkedEauJoin = isset($eauLinkedJoinTextIndex[$thisLinkFid]) ? $eauLinkedJoinTextIndex[$thisLinkFid] : "";
				$linkWhere = array();
				if (isset($oneSideFilters[$thisLinkFid]) and is_array($oneSideFilters[$thisLinkFid])) {
					foreach ($oneSideFilters[$thisLinkFid] as $thisOneSideFilter) {
						$linkWhere[] = "( $thisOneSideFilter )";
					}
				}
				$linkQueryFromAndWhere[$linkId] = array(
					'from' => " FROM " . DBPRE . "formulize_" . $formObject->getVar('form_handle') . " AS main
          LEFT JOIN " . DBPRE . "users AS usertable ON main.creation_uid=usertable.uid
					$eauMainJoinText
					LEFT JOIN " . DBPRE . "formulize_" . $linkedFormObject->getVar('form_handle') . " AS f$linkId ON " . $joinTextIndex["f" . $linkId] . "
					$linkedEauJoin ",
					'where' => $linkWhere ? " WHERE " . implode(" AND ", $linkWhere) . " " : "",
				);
			}
		}

		// The entries a list shows, as FROM ... WHERE, for its filters to take their options from, see formulize_listEntriesSQLForColumn().
		// Nothing has been run yet, and with this flag set nothing is, so it costs no queries. Each part is the query that really gathers
		// those entries, with the page's entries ($limitByEntryId, below) widened to every page: the entries the count query finds.
		if (isset($GLOBALS['formulize_returnAfterSettingListEntriesQuery'])) {
			$countFromWhere = " FROM " . substr($countMasterResults, strlen("SELECT COUNT(main.$mainIdColumn) FROM "));
			$onEveryPage = $frid ? " AND main.$mainIdColumn IN (SELECT main.$mainIdColumn $countFromWhere) " : "";
			$connected = array();
			if (count((array) $linkformids) > 1) {
				// the main form entries go into the temp table from $oneSideSQL, and each connected form's entries are joined to them
				$main = $oneSideSQL . $onEveryPage;
				foreach ($linkQueryFromAndWhere as $linkId => $linkFromAndWhere) {
					$connected[$linkId] = $linkFromAndWhere['from'] . " WHERE main.$mainIdColumn IN (SELECT main.$mainIdColumn $main) "
						. ($linkFromAndWhere['where'] ? " AND " . substr($linkFromAndWhere['where'], strlen(" WHERE ")) : "");
				}
			} else {
				// one query gathers the main form entries and the connected ones
				$main = $restOfTheSQLFromWhere . $onEveryPage;
				foreach ($linkformids as $linkId => $thisLinkFid) {
					if (isset($joinTextIndex["f" . $linkId])) { // a connection left out of the joins, such as a recursive one, has no alias in the query
						$connected[$linkId] = $main;
					}
				}
			}
			$GLOBALS['formulize_queryForListEntries'] = array(
				'main' => $main,
				'connected' => $connected, // keyed by the connected form's position in linkformids, which is its alias, f0, f1 and so on
				'linkformids' => $linkformids,
				'isUserTableForm' => $isUserTableForm,
			);
			return true;
		}
		if (isset($GLOBALS['formulize_getCountForPageNumbers'])) {
			// If there's an LOE Limit in place, check that we're not over it first
			$config_handler = xoops_gethandler('config');
			$formulizeModuleConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
			if ($countMasterResultsRes = $xoopsDB->query($countMasterResults)) {
				$countMasterResultsRow = $xoopsDB->fetchRow($countMasterResultsRes);
				if ($countMasterResultsRow[0] > $formulizeModuleConfig['LOE_limit'] and $formulizeModuleConfig['LOE_limit'] > 0 and !$forceQuery and !$limitClause) {
					return $countMasterResultsRow[0];
				} else {
					// if we're in a getData call from displayEntries, put the count in a special place for use in generating page numbers
					$GLOBALS['formulize_countMasterResultsForPageNumbers'] = $countMasterResultsRow[0];
				}
			} else {
				exit("Error: could not count master results.<br>" . $xoopsDB->error() . "<br>SQL:$countMasterResults<br>");
			}
			unset($GLOBALS['formulize_getCountForPageNumbers']);
		}
		// now, if there's framework in effect, get the entry ids of the entries in the main form that match the criteria, so we can use a specific query for them instead of the order clause in the master query
		$limitByEntryId = "";
		$useAsSortSubQuery = "";
		if ($frid) {
			$limitByEntryId = " AND (";
			$entryIdQuery = str_replace("COUNT(main.$mainIdColumn)", "main.$mainIdColumn as main_entry_id $ownerGroupsSortSelect $profileSortSelect", $countMasterResults); // don't count the entries, select their id numbers
			if (!$sortIsOnMain) {
				$sortFormObject = $form_handler->get($sortFid);
				// the same value the sort uses in the query that gathers the entries, so a linked element sorts by what it shows, not by the ids it stores
				$useAsSortSubQuery = "(SELECT max(" . formulize_sortValueSQL($sortField, $sortFidAlias) . ") as subsort FROM " . DBPRE . "formulize_" . $sortFormObject->getVar('form_handle') . " as $sortFidAlias WHERE " . $joinTextIndex[$sortFidAlias] . " ORDER BY subsort $sortOrder) as usethissort";
				$entryIdQuery = str_replace("SELECT main.entry_id as main_entry_id ", "SELECT $useAsSortSubQuery, main.entry_id as main_entry_id ", $entryIdQuery); // sorts as text which will screw up number fields
				$thisOrderByClause = " ORDER BY usethissort $sortOrder ";
			} else {
				// Primary sort is on main form. Only include parts safe for $entryIdQuery (main form,
				// usertable, owner_groups_subquery) — connected-form aliases like f0.col are not
				// in $entryIdQuery's FROM clause and would cause a SQL error.
				$thisOrderByClause = (isset($frameworkSafeOrderByParts) AND $frameworkSafeOrderByParts)
					? " ORDER BY " . implode(", ", $frameworkSafeOrderByParts) . " "
					: " ORDER BY main.entry_id ";
			}
			$entryIdQuery .= " $thisOrderByClause $limitClause";
			$entryIdResult = $xoopsDB->query($entryIdQuery);
			$start = true;
			while ($entryIdValue = $xoopsDB->fetchArray($entryIdResult)) {
				$limitByEntryId .= !$start ? " OR " : "";
				$limitByEntryId .= "main.entry_id = " . $entryIdValue['main_entry_id'];
				$start = false;
			}
			$limitByEntryId .= ") ";
			if (!$start) {
				$limitClause = ""; // nullify the existing limitClause since we don't want to use it in the actual query
			} elseif ($emptySetFilters) {
				// No entry matched, and the query below cannot be left to work that out for itself: empty set conditions only
				// exist in the EXISTS layer of the entry id query, never in $whereClause, so dropping the restriction would
				// return entries those conditions were supposed to rule out.
				$limitByEntryId = " AND (0) ";
			} else {
				$limitByEntryId = "";
			}
		}

		$selectClause = "";
		$sqlFilterElementsIndex = array();
		if ($filterElements) {
			$sqlFilterElementsIndex['main'] = array();
			foreach ($filterElements as $passedForm => $passedElements) {
				if ($passedForm == $fid) {
					$formAlias = "main";
				} else {
					$keys = array_keys($linkformids, $passedForm);
					$formAlias = "f" . $keys[0];
				}
				foreach ($passedElements as $thisPassedElement) {
					$fieldSelect = $formAlias . ".`" . formulize_db_escape($thisPassedElement) . "`";
					// an encrypted field is read decrypted, under its own name
					$decryptedField = formulize_fieldValueSQL(formulize_db_escape($thisPassedElement), $formAlias);
					if ($decryptedField !== $fieldSelect) {
						$fieldSelect = "$decryptedField AS `" . formulize_db_escape($thisPassedElement) . "`";
					}
					if ($passedForm == $fid) {
						$sqlFilterElementsIndex['main'][] = $fieldSelect;
					} else {
						$sqlFilterElementsIndex[$formAlias][] = $fieldSelect;
					}
				}
			}
		}

		// SETUP THE MAIN SELECT STATEMENT
		// update any linked form select statements to use only the fields that have been requested
		// linkSelect is a long string of all fields for all linked forms
		// linkSelectIndex is an array of linked form select statements for individual linked forms, keyed by linked form ordinal in the metadata arrays (ie, 0, 1, etc, based on order)
		if ($linkSelect) {
			// replace the * in the select with the requested fields, if any
			// remove any linked form select statements for which no fields have been requested
			if(!empty($sqlFilterElementsIndex)) {
				$newLinkSelect = "";
				foreach($linkSelectIndex as $ordinal => $linkSelectPart) {
					$target = "f" . $ordinal . ".*";
					if(isset($sqlFilterElementsIndex["f".$ordinal])) {
						$linkSelectIndex[$ordinal] = str_replace($target, implode(",", $sqlFilterElementsIndex["f".$ordinal]), $linkSelectPart);
						$newLinkSelect .= ", " . $linkSelectPart;
					} else {
						$linkSelectIndex[$ordinal] = str_replace($target, "f" . $ordinal . ".entry_id AS f" . $ordinal . "_entry_id", $linkSelectPart); // at least select the entry id
					}
				}
				$linkSelect = $newLinkSelect;
			}
		}
		if ($isUserTableForm) {
			// Build select using only handles that correspond to real users table columns.
			// Extra elements (tfa_method, phone, etc.) may have real ele_types now, so we
			// use INFORMATION_SCHEMA (a proper SELECT) instead of SHOW COLUMNS (blocked by query())
			// to exclude post-query-injected fields.
			$realColRes = $xoopsDB->query(
				"SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . formulize_db_escape($usersTable) . "'"
			);
			$usersRealCols = array();
			$usersRealColsSet = array(); // unquoted, for O(1) lookup
			while ($realColRow = $xoopsDB->fetchArray($realColRes)) {
				$colName = $realColRow['COLUMN_NAME'];
				$usersRealCols[] = "'" . formulize_db_escape($colName) . "'";
				$usersRealColsSet[$colName] = true;
			}
			$usersRealColsIn = empty($usersRealCols) ? "''" : implode(',', $usersRealCols);
			// Fetch ele_value and ele_type so we can extract source_column for canonical-handle elements.
			// Canonical handles (e.g. formulize_user_account_email_5) store the real DB column
			// name (e.g. "email") in ele_value['source_column']. Alias the column in the SELECT
			// so the result is keyed by the canonical handle, not the raw column name.
			$eleColResult = $xoopsDB->query(
				"SELECT ele_handle, ele_value, ele_type FROM " . DBPRE . "formulize" .
				" WHERE id_form = " . intval($fid) . " ORDER BY ele_order"
			);
			$plainCols = array();
			while ($eleColRow = $xoopsDB->fetchArray($eleColResult)) {
				$eleVal = @unserialize($eleColRow['ele_value']);
				// Skip virtual elements — their values are injected post-query (e.g. eau_type).
				if (is_array($eleVal) && !empty($eleVal['virtual'])) {
					continue;
				}
				$sourceCol = (is_array($eleVal) && isset($eleVal['source_column']))
					? $eleVal['source_column']
					: $eleColRow['ele_handle'];
				// Fallback: if source_column isn't persisted in ele_value, look it up via the type
				// registry. This handles elements created before source_column was stored (e.g.
				// fullname, lastname) whose type maps to a known users table column.
				if (!isset($usersRealColsSet[$sourceCol]) && !empty($eleColRow['ele_type'])) {
					include_once XOOPS_ROOT_PATH . '/modules/formulize/class/userAccountElement.php';
					$uaRegistry = formulizeUserAccountElementHandler::getTypeRegistry();
					foreach ($uaRegistry as $regEntry) {
						if ($regEntry['eleType'] === $eleColRow['ele_type'] && !empty($regEntry['column'])) {
							$sourceCol = $regEntry['column'];
							break;
						}
					}
				}
				// Skip injected fields (phone, timezone, etc.) — not real users table columns.
				if (!isset($usersRealColsSet[$sourceCol])) {
					continue;
				}
				$safeSourceCol = formulize_db_escape($sourceCol);
				$safeHandle    = formulize_db_escape($eleColRow['ele_handle']);
				$plainCols[] = ($sourceCol !== $eleColRow['ele_handle'])
					? 'main.`' . $safeSourceCol . '` AS `' . $safeHandle . '`'
					: 'main.`' . $safeHandle . '`';
			}
			$mainSelectFields = empty($plainCols) ? "main.*" : implode(', ', $plainCols);
			// uid serves as both entry_id and creation_uid; creation/mod datetimes are not on the users table
			$mainSelectClause = "main.uid AS main_entry_id, main.uid AS main_creation_uid, NULL AS main_mod_uid, NULL AS main_creation_datetime, NULL AS main_mod_datetime";
			$selectClause = $mainSelectFields ? "$mainSelectClause $profileSortSelect, $mainSelectFields $linkSelect" : "$mainSelectClause $profileSortSelect $linkSelect";
			$firstTimeGetAllMainFields = ($mainSelectFields ? "$mainSelectFields " : "") . ", ";
		} else {
			$mainSelectFields = isset($sqlFilterElementsIndex['main']) ? implode(",", $sqlFilterElementsIndex['main']) : "main.*" . formulize_decryptedColumnsSQL($fid, "main"); // prepare for only the main form fields that have been requested, and decrypt the encrypted ones
			$mainSelectClause = "main.entry_id AS main_entry_id, main.creation_uid AS main_creation_uid, main.mod_uid AS main_mod_uid, main.creation_datetime AS main_creation_datetime, main.mod_datetime AS main_mod_datetime $ownerGroupsSortSelect $profileSortSelect";
			$selectClause = "$mainSelectClause , $mainSelectFields $linkSelect";
			$firstTimeGetAllMainFields = "$mainSelectFields $eauMainSelectFields , ";
		}

		// $oneSideSQL, $restOfTheSQLFromWhere and $linkQueryFromAndWhere are built above, before the count query, see there
		$restOfTheSQL = $restOfTheSQLFromWhere . "$limitByEntryId $orderByClause ";
		$restOfTheSQLForExport = $restOfTheSQLFromWhere . "$orderByClause ";  // don't use limitByEntryId since exports include all entries
		if (count((array) $linkformids) > 1) { // AND $dummy == "never") { // when there is more than 1 joined form, we can get an exponential explosion of records returned, because SQL will give you all combinations of the joins
			if (!$sortIsOnMain) {
				$orderByToUse = " ) as innertable ORDER BY usethissort $sortOrder ";
				$useAsSortSubQuery = " @rownum:=@rownum+1, usethissort, entry_id FROM ( SELECT $useAsSortSubQuery,"; // need to add a counter as the first field, used as the master sorting key
			} else {
				// Primary sort is on main form. Only include parts safe for the temp table INSERT
				// (same constraint as $entryIdQuery: no connected-form aliases).
				$orderByToUse = !empty($frameworkSafeOrderByParts)
					? " ORDER BY " . implode(", ", $frameworkSafeOrderByParts) . " "
					: " ORDER BY main.entry_id ";
				$useAsSortSubQuery = "  @rownum:=@rownum+1 $ownerGroupsSortSelect $creatorEmailSortSelect $profileSortSelect, "; // need to add a counter as the first field, used as the master sorting key
			}
			$oneSideSQLToUse = str_replace(" AS main $userJoinText", " AS main JOIN (SELECT @rownum := 0) as r $userJoinText", $oneSideSQL); // need to add the initialization of the rownum, which is what we use as the master sorting key
			$masterQuerySQL = "SELECT $useAsSortSubQuery main.entry_id $oneSideSQLToUse $limitByEntryId $orderByToUse ";
			$masterQuerySQLForExport = "SELECT $useAsSortSubQuery main.entry_id $oneSideSQLToUse $orderByToUse "; // no limit by entry id, since all entries should be included in exports
			// so let's build a temp table with the unique entry ids in the forms that we care about, and then query each linked form separately for its records, so that we end up processing as few result rows as possible
			$masterQuerySQL = "INSERT INTO " . DBPRE . "formulize_temp_extract_REPLACEWITHTIMESTAMP $masterQuerySQL ";
			$masterQuerySQLForExport = "INSERT INTO " . DBPRE . "formulize_temp_extract_REPLACEWITHTIMESTAMP $masterQuerySQLForExport ";
		} else {
			$masterQuerySQL = "SELECT $selectClause $eauAllSelectFields, usertable.user_viewemail AS main_user_viewemail, usertable.email AS main_email $restOfTheSQL ";
			$masterQuerySQLForExport = "SELECT $selectClause $eauAllSelectFields, usertable.user_viewemail AS main_user_viewemail, usertable.email AS main_email $restOfTheSQLForExport ";
		}

		if (isset($GLOBALS['formulize_setBaseQueryForCalcs']) OR isset($GLOBALS['formulize_returnAfterSettingBaseQuery'])) {
			$GLOBALS['formulize_queryForCalcs'] = " FROM " . $mainTable . $revisionTableYesNo . " AS main $userJoinText $eauMainJoinText $joinText WHERE main.$mainIdColumn>0  $whereClause $scopeFilter ";
			$GLOBALS['formulize_queryForCalcs'] .= isset($perGroupFiltersPerForms[$fid]) ? $perGroupFiltersPerForms[$fid] : "";
			$GLOBALS['formulize_queryForOneSideCalcs'] = $oneSideSQL;
			if(isset($GLOBALS['formulize_setBaseQueryForCalcs'])) {
				unset($GLOBALS['formulize_setBaseQueryForCalcs']);
			}
			if (isset($GLOBALS['formulize_returnAfterSettingBaseQuery']) AND $GLOBALS['formulize_returnAfterSettingBaseQuery']) {
				return true;
			} // if we are only setting up calculations, then return now that the base query is built
		}
		$sortIsOnMainFlag = $sortIsOnMain ? 1 : 0;
		// need to include the query first, so the SELECT or INSERT is the first thing in the string, so we catch it properly when coming back through the export process
		if (isset($GLOBALS['formulize_setQueryForExport'])) {
			$GLOBALS['formulize_queryForExport'] = $masterQuerySQLForExport . " -- SEPARATOR FOR EXPORT QUERIES -- " . $sortIsOnMainFlag; // "$selectClauseToUse FROM " . DBPRE . "formulize_" . $formObject->getVar('form_handle') . " AS main $userJoinText $joinText $otherPerGroupFilterJoins WHERE main.entry_id>0 $whereClause $scopeFilter $perGroupFilter $otherPerGroupFilterWhereClause $limitByEntryId $orderByClause $limitClause";
		}
	} else { // end of if the filter has a SELECT in it
		if (strstr($filter, " -- SEPARATOR FOR EXPORT QUERIES -- ")) {
			$exportOverrideQueries = explode(" -- SEPARATOR FOR EXPORT QUERIES -- ", $filter);
			$masterQuerySQL = $exportOverrideQueries[0];
			$sortIsOnMain = $exportOverrideQueries[1];
		} else {
			$masterQuerySQL = $filter; // need to split this based on some separator, because export ends up passing in a series of statements
		}
		// a query built in another request, such as the one an export reads from its file, names the key's session variable, but
		// nothing has put the key in it on this request's connection, so the encrypted values would decrypt to NULL
		if (strstr($filter, icms_db_Connection::AES_KEY_VARIABLE)) {
			formulize_aesKeySQL();
		}
	}

	// after the export query has been generated, then let's put the limit on:
	$masterQuerySQL .= $limitClause;

	/*global $xoopsUser;
     if($xoopsUser->getVar('uid') == 4613) {
          $queryTime = $afterQueryTime - $beforeQueryTime;
          print "Query time: " . $queryTime . "<br>";
     }*/

	// Debug Code

	//     $validIPs = array('70.29.87.51');

	//if(in_array($_SERVER['REMOTE_ADDR'], $validIPs)) {

	//global $xoopsUser;
	//if($xoopsUser->getVar('uid') == 19 ) {//AND isset($GLOBALS['debuggingg'])) {
	//     print "<br>Count query: $countMasterResults<br><br>";
	//   print "Master query: $masterQuerySQL<br>";
	//exit();
	//   print "Linkformids: ";
	//   print_r($linkformids);
	//   print "<br>";
	//}
	//}

	formulize_benchmark("Before query");

	if (count((array) $linkformids) > 1) { // AND $dummy=="never") { // when there is more than 1 joined form, we can get an exponential explosion of records returned, because SQL will give you all combinations of the joins, so we create a series of queries that will each handle the main form plus one of the linked forms, then we put all the data together into a single result set below
		// The name has to be different for every query, since two requests can get here at the same moment. The queries say REPLACEWITHTIMESTAMP
		// where it goes, including the ones already waiting in export files.
		$tempTableId = formulize_uniqueId();
		if (!$sortIsOnMain OR $ownerGroupsSortSelect OR $creatorEmailSortSelect OR $profileSortSelect) {
			$createTableSQL = "CREATE TABLE " . DBPRE . "formulize_temp_extract_$tempTableId ( `mastersort` BIGINT(11), `throwaway_sort_values` text, `entry_id` BIGINT(11), PRIMARY KEY (`mastersort`), INDEX i_entry_id (`entry_id`) ) ENGINE=InnoDB;"; // when the sort is not on the main form, then we are including a special field in the select statement that we sort it by, so that the order is correct, and so it has to have a place to get inserted here
		} else {
			$createTableSQL = "CREATE TABLE " . DBPRE . "formulize_temp_extract_$tempTableId ( `mastersort` BIGINT(11), `entry_id` BIGINT(11), PRIMARY KEY (`mastersort`), INDEX i_entry_id (`entry_id`) ) ENGINE=InnoDB;";
		}
		//print $createTableSQL.'<br>';
		if ($createTableRes = $xoopsDB->queryF($createTableSQL)) {
			//print str_replace("REPLACEWITHTIMESTAMP", $tempTableId, $masterQuerySQL).'<br>';
			$gatherIdsRes = $xoopsDB->queryF(str_replace("REPLACEWITHTIMESTAMP", $tempTableId, $masterQuerySQL));
		} else {
			print "Failed to create temp table, with this SQL: $createTableSQL<br>Error: " . $xoopsDB->error();
			exit();
		}
		$linkQueryRes = array();
		// PERFORM PRE-PREPREPARED QUERIES FOR AN EXPORT
		if (isset($exportOverrideQueries[2])) {
			for ($i = 2; $i < count((array) $exportOverrideQueries); $i++) {
				$sql = str_replace("REPLACEWITHTIMESTAMP", $tempTableId, $exportOverrideQueries[$i]);
				$linkQueryRes[] = $xoopsDB->query($sql);
			}
			// PERFORM NORMAL QUERIES FOR NORMAL OPERATION
		} else {
			// FURTHER OPTIMIZATIONS ARE POSSIBLE HERE...WE COULD NOT INCLUDE THE MAIN FORM AGAIN IN ALL THE SELECTS, THAT WOULD IMPROVE THE PROCESSING TIME A BIT, BUT WE WOULD HAVE TO CAREFULLY REFACTOR MORE OF THE LOOPING CODE BELOW THAT PARSES THE ENTRIES, BECAUSE RIGHT NOW IT'S ASSUMING THE FULL MAIN ENTRY IS PRESENT.  AT LEAST THE MAIN ENTRY ID WOULD NEED TO STILL BE USED, SINCE WE USE THAT TO SYNCH UP ALL THE ENTRIES FROM THE OTHER FORMS.
			foreach ($linkQueryFromAndWhere as $linkId => $linkFromAndWhere) {
				$thisLinkFid = $linkformids[$linkId];
				$linkedEauSelect = isset($eauLinkedSelectFieldIndex[$thisLinkFid]) ? $eauLinkedSelectFieldIndex[$thisLinkFid] : "";
				$commaIfNecessary = ($linkSelectIndex[$linkId] OR $linkedEauSelect) ? "," : "";
				$linkQuery = "SELECT $mainSelectClause , $firstTimeGetAllMainFields "
					. $linkSelectIndex[$linkId] . $linkedEauSelect . $commaIfNecessary . "
					usertable.user_viewemail AS main_user_viewemail, usertable.email AS main_email"
					. $linkFromAndWhere['from'] . "
					INNER JOIN " . DBPRE . "formulize_temp_extract_REPLACEWITHTIMESTAMP as sort_and_limit_table ON main.entry_id = sort_and_limit_table.entry_id "
					. $linkFromAndWhere['where'];
				// the entries are in the order of the main form's sort, and then each one's entries in this form are in the order of the sort on this form, if any
				$linkQuery .= " ORDER BY sort_and_limit_table.mastersort";
				if (!empty($connectedFormOrderByParts["f$linkId"])) {
					$linkQuery .= ", " . implode(", ", $connectedFormOrderByParts["f$linkId"]);
				}
				$linkQuery .= ", f$linkId.entry_id"; // and then in the order they were made, see above
				if ($resultOnly !== 'bypass') {
					//print str_replace("REPLACEWITHTIMESTAMP",$tempTableId,$linkQuery).'<br>';
					$linkQueryRes[] = $xoopsDB->query(str_replace("REPLACEWITHTIMESTAMP", $tempTableId, $linkQuery));
				}
				if (isset($GLOBALS['formulize_setQueryForExport'])) {
					$GLOBALS['formulize_queryForExport'] .= " -- SEPARATOR FOR EXPORT QUERIES -- " . $linkQuery;
				}
				$firstTimeGetAllMainFields = ""; // only get the main fields in the first query, because we don't need to gather all that data again and again and again
			}
		}
		$dropRes = $xoopsDB->queryF("DROP TABLE " . DBPRE . "formulize_temp_extract_$tempTableId");
		$resultData = array('results' => $linkQueryRes, 'fid' => $fid, 'frid' => $frid, 'linkFids' => $linkformids, 'isUserTableForm' => $isUserTableForm, 'filterElements' => $filterElements);
	} else {
		if ($resultOnly !== 'bypass') {
			$masterQueryRes = $xoopsDB->query($masterQuerySQL);
		}
		$resultData = array('results' => array($masterQueryRes), 'fid' => $fid, 'frid' => $frid, 'linkFids' => $linkformids, 'isUserTableForm' => $isUserTableForm, 'filterElements' => $filterElements);
	}
	unset($GLOBALS['formulize_setQueryForExport']);

	if ($resultOnly) {
		if ($resultOnly === 'bypass') {
			return true; // all we care about here is prepping the query for export (or some other reason)
		} elseif (count((array) $linkformids) > 1) {
			foreach ($linkQueryRes as $thisRes) {
				if ($thisRes and $xoopsDB->getRowsNum($thisRes) > 0) {
					return $resultData;
				}
			}
			return false;
		} elseif ($masterQueryRes and $xoopsDB->getRowsNum($masterQueryRes) > 0) {
			return $resultData;
		} else {
			return false;
		}
	}

	formulize_benchmark("After query");

	$resultData['indexCacheKey'] = $indexCacheKey;
	return processGetDataResults($resultData);
} // end of dataExtraction function

// generate the actual blah = blah SQL for joining tables in a relationship
// linkOrdinal is which item in the metadata arrays we are concerned with, ie: which link, numbered from 0, and based on the way they come out of the db in the gatherLinkMetadata operation
// $linkcommonvalue, $linkselfids, $linktargetids are the standard metadata coming out of the gatherLinkMetadata function
// tableAliases is optional and can be used to insert your own table aliases into the SQL, rather than use the extraction layer defaults (which are main and f0, f1, f2 for the different linked forms) - use keys 0 for mainform alias, and 1 for subform alias
function formulize_generateJoinSQL($linkOrdinal, $formAliasId, $linkcommonvalue, $linkselfids, $linktargetids, $tableAliases = false)
{

	if ($tableAliases) {
		$mainAlias = $tableAliases[0];
		$subAlias = $tableAliases[1];
	} else {
		$mainAlias = 'main';
		$subAlias = "f$formAliasId";
	}

	$joinHandles = formulize_getJoinHandles(array(0 => $linkselfids, 1 => $linktargetids));
	$newJoinText = "";

	// set some values to use for figuring out the comparison of things in a sec...
	$mainBoxProperties = array('', '');
	$targetBoxProperties = array('', '');
	if ($main_ele_value = formulize_isLinkedElement($linkselfids[$linkOrdinal])) {
		$mainBoxProperties = formulize_linkedSourceParts($main_ele_value[2]);
	}
	if ($target_ele_value = formulize_isLinkedElement($linktargetids[$linkOrdinal])) {
		$targetBoxProperties = formulize_linkedSourceParts($target_ele_value[2]);
	}

	if ($linkcommonvalue[$linkOrdinal]) { // common value

		// detect common value with a linked element, and determine if...
		// regular link situation where it's pointing to the other element in the connection -- in this case, pass on to normal linked scenario below
		// or coiuld be the "two-step" case, where it's point to an intermediary. ie: A is common with B, but B is linked to C which is linked to A, so we have to do a subquery to get the value from C to compare to A, rather than just comparing A and B directly
		// In two step case, we have to construct an alternate subquery to use to get the value, since the entry_id needs to match the intermediary, not the element in the connection

		// not actually common value, target element is a link
		if($target_ele_value AND !$main_ele_value) {
			// potentially needs a subquery to an intermediate form... might return nothing
			$newJoinText = makeJoinTextIfFormLinksToIntermediary($target_ele_value, $joinHandles[$linktargetids[$linkOrdinal]], $joinHandles[$linkselfids[$linkOrdinal]], $subAlias, $mainAlias);

		// not actually common value, main element is a link
		} elseif($main_ele_value AND !$target_ele_value) {
			// potentially needs a subquery to an intermediate form... might return nothing
			$newJoinText = makeJoinTextIfFormLinksToIntermediary($main_ele_value, $joinHandles[$linkselfids[$linkOrdinal]], $joinHandles[$linktargetids[$linkOrdinal]], $mainAlias, $subAlias);

		// neither are links, regular common value
		// OR both are links, pointing to the same source
		// so it's a regular common value
		} elseif((!$main_ele_value AND !$target_ele_value) OR ($main_ele_value AND $target_ele_value AND $targetBoxProperties[1] == $mainBoxProperties[1])) {
			$newJoinText = " $mainAlias.`" . $joinHandles[$linkselfids[$linkOrdinal]] . "`=$subAlias.`" . $joinHandles[$linktargetids[$linkOrdinal]] . "`";

		// something bad happened
		} else {
			throw new Exception("Common value relationship is between linked elements that don't point to same source. Main element: " . $joinHandles[$linkselfids[$linkOrdinal]] . ". Target element: " . $joinHandles[$linktargetids[$linkOrdinal]]);
		}

	}

	// linked element pair, or common value that is actually a link because one side is a link that is possibly/probably pointing at the other side
	if ((!$linkcommonvalue[$linkOrdinal] AND $linktargetids[$linkOrdinal]) OR ($linkcommonvalue[$linkOrdinal] AND !$newJoinText)) {

		// if the target is the link, or they're both links and the target is pointing to the main
		if (($target_ele_value and !$main_ele_value)
			OR ($target_ele_value and $main_ele_value and $targetBoxProperties[1] == $joinHandles[$linkselfids[$linkOrdinal]])
		) {
			$field = " $subAlias.`" . $joinHandles[$linktargetids[$linkOrdinal]] . "`";
			$op = "=";
			$term = "$mainAlias.`entry_id`";
			if(multipleValuesAllowedForElement($joinHandles[$linktargetids[$linkOrdinal]])) {
				$op = " LIKE ";
				$term = "CONCAT('%,',".$term.",',%')";
			}

		// if the main is the link, or they're both links and the main is pointing to the target
		} elseif (($main_ele_value and !$target_ele_value)
			OR ($main_ele_value and $target_ele_value and $mainBoxProperties[1] == $joinHandles[$linktargetids[$linkOrdinal]])
		) {
			$field = " $mainAlias.`" . $joinHandles[$linkselfids[$linkOrdinal]] . "`";
			$op = "=";
			$term = "$subAlias.`entry_id`";
			if(multipleValuesAllowedForElement($joinHandles[$linkselfids[$linkOrdinal]])) {
				$op = " LIKE ";
				$term = "CONCAT('%,',".$term.",',%')";
			}

		// something bad happened
		} else {
			throw new Exception("Could not determine nature of linkage between linked elements. Main element: " . $joinHandles[$linkselfids[$linkOrdinal]] . ". Target element: " . $joinHandles[$linktargetids[$linkOrdinal]]. ". Are either linked elements and do they have a source element set?");
		}

		// put together the terms we've determined
		$newJoinText = " $field $op $term ";

	// not common value, not a link, must be join by uid?
	} elseif(!$linkcommonvalue[$linkOrdinal]) {
		$newJoinText = " $mainAlias.creation_uid=$subAlias.creation_uid";
	}

	return $newJoinText;
}

/**
 * This function checks if a linked element is pointing to an intermediary that is a single value link ultimately pointing to the other element in the connection.
 * If so, it generates the appropriate left side term for the join SQL
 * @param string $ele_value The ele_value property of the linked element
 * @param string $linkSideElementHandle The handle of the element on the side of the connection that we're checking for a link to an intermediary
 * @param string $otherSideElementHandle The handle of the other element in the connection (with the entry id field that we need to ultimately compare to)
 * @param string $entryIdAlias The alias to use for the entry_id field being compared to the subquery
 * @return string The left side term for the join SQL, or an empty string if there isn't a link to an intermediary
 */
function makeJoinTextIfFormLinksToIntermediary($ele_value, $linkSideElementHandle, $otherSideElementHandle, $subQueryAlias,$entryIdAlias) {
	$subquery = "";
	$linkEleValueParts = formulize_linkedSourceParts($ele_value[2]);
	if($linkEleValueParts[1] != $otherSideElementHandle) { // not pointing directly at other element in connection, so check if it's pointing at an intermediary that is a single value link ultimately pointing to the other element in the connection
		$twoStepEleValue = formulize_isLinkedElement($linkEleValueParts[1]);
		$metaData = formulize_getElementMetaData($linkEleValueParts[1], isHandle: true);
		if($twoStepEleValue AND $metaData['ele_type'] != 'checkboxLinked' AND !$twoStepEleValue[1]) { // it's linked to a linked element, that is not a multiselect (have to check key 1 - select element multiple values allowed - last after checking checkbox type, so we know we're looking at a selectbox type)
			$twoStepEleValueParts = formulize_linkedSourceParts($twoStepEleValue[2]);
			if($otherSideElementObject = _getElementObject($otherSideElementHandle) AND $twoStepEleValueParts[0] == $otherSideElementObject->getVar('fid')) { // it's a two step link, that points back to the other form
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				$intermediaryFormObject = $form_handler->get($linkEleValueParts[0]);
				static $subqueryCounter = 0;
				$subqueryCounter++;
				$subquery = " (SELECT commonTwoStepSourceForm$subqueryCounter.`" . $linkEleValueParts[1] . "` FROM " . DBPRE . "formulize_" . $intermediaryFormObject->getVar('form_handle') . " as commonTwoStepSourceForm$subqueryCounter WHERE commonTwoStepSourceForm$subqueryCounter.`entry_id` = $subQueryAlias.`" . $linkSideElementHandle . "`) = $entryIdAlias.`entry_id` ";
			}
		}
	}
	return $subquery;
}

/**
 * Determine if multiple values are allowed for an element
 * @param string|int $elementHandleOrId The handle or id of the element to check
 * @return bool True if multiple values are allowed, false otherwise
 */
function multipleValuesAllowedForElement($elementHandleOrId) {
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$element = $element_handler->get($elementHandleOrId);
	return $element ? $element->canHaveMultipleValues : false;
}

function entryHasChildrenInRecursiveRelationship($entry_id, $linkedElementId) {
	$linkedElementObject = _getElementObject($linkedElementId);
	$dataHandler = new formulizeDataHandler($linkedElementObject->getVar('fid'));
	$children = $dataHandler->findAllEntriesWithValue($linkedElementId, $entry_id);
	return !empty($children);
}

// check if the entry has a value in the specified linked element id
// if it does, then that means it is not the parent (source) entry in the dataset
// parent entries would have the source values and not the target values
// This is only used in the context of recursive relationships
function entryIsParentInRecursiveRelationship($entry_id, $sourceElementId) {
	$sourceElementObject = _getElementObject($sourceElementId);
	$dataHandler = new formulizeDataHandler($sourceElementObject->getVar('fid'));
	return $dataHandler->elementHasValueInEntry($entry_id, $sourceElementId);
}

// this function checks a filter and returns the single entry id being isolated, if one is involved in the filter
function formulize_filterHasSingleEntry($filter)
{
	// most complex filter is an array with 0 key as boolean for joining terms and 1 key as a filter string
	// filter strings can have multiple comparisons separated by ][
	// a single number as the comparison value, means isolate that entry, and that's what we're looking for in this function
	if (!is_array($filter)) {
		$filter = array(
			0 => array(
				0 => 'AND',
				1 => $filter
			)
		);
	}
	foreach ($filter as $thisFilter) {
		$filterDetails = isset($thisFilter[1]) ? $thisFilter[1] : null;
		if(is_string($filterDetails)) {
			$filterParts = explode('][', $filterDetails);
			foreach ($filterParts as $part) {
				if (is_numeric($part)) {
					return $part;
				}
			}
		}
	}
	return false;
}

// get arrays of metadata about the links in a relationship
function formulize_gatherLinkMetadata($frid, $fid, $mainFormOnly = false)
{

	if (!$frid or $mainFormOnly) {
		$linkkeys = "";
		$linkisparent = "";
		$linkformids = array();
		$linktargetids = "";
		$linkselfids = "";
		$linkcommonvalue = "";
	} else {

		// GET THE LINK INFORMATION FOR THE CURRENT FRAMEWORK BASED ON THE REQUESTED FORM
		$linklist1 = go("SELECT fl_form2_id, fl_key1, fl_key2, fl_relationship, fl_unified_display, fl_common_value FROM " . DBPRE . "formulize_framework_links WHERE fl_frame_id = '$frid' AND fl_form1_id = '$fid'");
		$linklist2 = go("SELECT fl_form1_id, fl_key1, fl_key2, fl_relationship, fl_unified_display, fl_common_value FROM " . DBPRE . "formulize_framework_links WHERE fl_frame_id = '$frid' AND fl_form2_id = '$fid'");

		// link list 1 is the list of form2s that the requested form links to
		// link list 2 is the list of form1s that the requested form links to
		// ie: the link list number denotes the position of the requested form in the pair

		//	print "Frame: $frame ($frid)<br>";
		//	print "Form: $form ($fid)<br>";

		// generate the list of key fields in the current form, so we can use the values in these fields to filter the linked forms. -- sept 27 2005
		$foundLinks = array();
		$linkkeys1 = array();
		$linkisparent1 = array();
		$linkformids1 = array();
		$linktargetids1 = array();
		$linkselfids1 = array();
		$linkcommonvalue1 = array();
		if (count((array) $linklist1) > 0) {
			foreach ($linklist1 as $theselinks) {
				if ($theselinks['fl_key1'] != 0) {
					if (isset($foundLinks[$theselinks['fl_key1']][$theselinks['fl_key2']]) OR isset($foundLinks[$theselinks['fl_key2']][$theselinks['fl_key1']])) {
						continue;
					}
					$handleforlink = $theselinks['fl_key1'] == -1 ? 'entry_id' : formulize_getElementHandleFromID($theselinks['fl_key1']);
					$linkkeys1[] = $handleforlink;
					$linktargetids1[] = $theselinks['fl_key2'];
					$linkselfids1[] = $theselinks['fl_key1'];
					$foundLinks[$theselinks['fl_key1']][$theselinks['fl_key2']] = true;
				} else {
					if (isset($foundLinks[$theselinks['fl_key1']][""])) {
						continue;
					}
					$linkkeys1[] = "";
					$linktargetids1[] = "";
					$linkselfids1[] = $theselinks['fl_key1'];
					$foundLinks[$theselinks['fl_key1']][""] = true;
				}
				$linkformids1[] = $theselinks['fl_form2_id'];
				if ($theselinks['fl_relationship'] == 2) { // 2 is one to many relationship...this does not appear to be referenced anywhere in the extraction layer!
					$linkisparent1[] = 1;
				} else {
					$linkisparent1[] = 0;
				}
				$linkcommonvalue1[] = $theselinks['fl_common_value'];
			}
		}

		$linkkeys2 = array();
		$linkisparent2 = array();
		$linkformids2 = array();
		$linktargetids2 = array();
		$linkselfids2 = array();
		$linkcommonvalue2 = array();
		if (count((array) $linklist2) > 0) {
			foreach ($linklist2 as $theselinks) {
				if ($theselinks['fl_key2'] != 0) {
					if (isset($foundLinks[$theselinks['fl_key1']][$theselinks['fl_key2']]) OR isset($foundLinks[$theselinks['fl_key2']][$theselinks['fl_key1']])) {
						continue;
					}
					$handleforlink = $theselinks['fl_key2'] == -1 ? 'entry_id' : formulize_getElementHandleFromID($theselinks['fl_key2']);
					$linkkeys2[] = $handleforlink;
					$linktargetids2[] = $theselinks['fl_key1'];
					$linkselfids2[] = $theselinks['fl_key2'];
					$foundLinks[$theselinks['fl_key2']][$theselinks['fl_key1']] = true;
				} else {
					if (isset($foundLinks[$theselinks['fl_key2']][""])) {
						continue;
					}
					$linkkeys2[] = "";
					$linktargetids2[] = "";
					$linkselfids2[] = $theselinks['fl_key2'];
					$foundLinks[$theselinks['fl_key2']][""] = true;
				}
				$linkformids2[] = $theselinks['fl_form1_id'];
				if ($theselinks['fl_relationship'] == 3) { // 3 is many to one relationship...this does not appear to be referenced anywhere in the extraction layer!
					$linkisparent2[] = 1;
				} else {
					$linkisparent2[] = 0;
				}
				$linkcommonvalue2[] = $theselinks['fl_common_value'];
			}
		}
		$linkkeys = array_merge($linkkeys1, $linkkeys2);
		$linkisparent = array_merge($linkisparent1, $linkisparent2);
		$linkformids = array_merge($linkformids1, $linkformids2);
		$linktargetids = array_merge($linktargetids1, $linktargetids2);
		$linkselfids = array_merge($linkselfids1, $linkselfids2);
		$linkcommonvalue = array_merge($linkcommonvalue1, $linkcommonvalue2);
	}

	return array($linkkeys, $linkisparent, $linkformids, $linktargetids, $linkselfids, $linkcommonvalue);
}

// we need to loop through all the query results that were generated above, and gradually build up the same full results array out of them
// then we also need to loop through all main entries one more time once we're done building, and set all the derived values
// this is done on a series of result sets potentially, to avoid an exponential explosion of results in the SQL, and instead we only have a linear progression of results to parse

// resultData needs to be an array, with three keys:
// 'results' is an array of all the raw results from the DB queries (generated above)
// 'fid' is the fid that was requested to generate those queries
// 'frid' is the frid that was requested to generate those queries
// 'linkFids' is the linkformids array generated as part of making those queries - all the ids of the linked forms, in the order they were processed
// 'filterElements' is the list of elements the query was restricted to, if any, which governs whether derived values can be calculated
function processGetDataResults($resultData)
{

	$queryRes = $resultData['results'];
	$fid = $resultData['fid'];
	$frid = $resultData['frid'];
	$linkformids = $resultData['linkFids'];
	$isUserTableForm = isset($resultData['isUserTableForm']) ? $resultData['isUserTableForm'] : false;
	$indexCacheKey = $resultData['indexCacheKey'] ?? "";
	$filterElements = $resultData['filterElements'] ?? null;

	global $xoopsDB, $xoopsUser;
	$masterResults = array();
	$masterIndexer = -1;
	$writtenMains = array();
	$masterQueryArrayIndex = array();
	$prevMainId = "";

	// set flags for whether the current user can view emails of users...
	if (is_object($xoopsUser)) {
		$is_webmaster = in_array(XOOPS_GROUP_ADMIN, $xoopsUser->getGroups()) ? true : false;
		$gperm_handler = xoops_gethandler('groupperm');
		$view_private_fields = $gperm_handler->checkRight("view_private_elements", $fid, $xoopsUser->getGroups(), getFormulizeModId());
		$this_userid = $xoopsUser->getVar('uid');
	} else {
		$view_private_fields = false;
		$is_webmaster = false;
		$this_userid = 0;
	}

	$totalMainFormEntryIdIndex = array(); // catalog all the entry ids in the main form, for deducing the groups later
	$entryIdIndex = array(); // set to the entry ids once we're in the loops
	$foreignKeyValuesFound = array(); // the values of any linked elements, gathered as the records are built
	$userListValuesFound = array(); // the same, for elements that show the names of users
	$batchableElementHandles = array(); // which handles hold values worth resolving in bulk, worked out once each
	$formHandlesById = array(); // form id => handle, so the decoding happens once per form
	$mainFormHandle = $formHandlesById[$fid] = getFormHandle($fid); // fixed for the whole of this dataset
	foreach ($queryRes as $queryResIndex => $thisRes) {
		$fieldNames = array(); // the column names of this result set, which are the same for every row of it
		// loop through the found data and create the dataset array in "getData" format
		while ($masterQueryArray = $xoopsDB->fetchRow($thisRes)) {
			//formulize_benchmark("starting record");
			if (!$fieldNames) {
				// Asked for once per result set instead of once per row. The database builds a fresh
				// metadata record for a column every time it is asked for the name, and the answer
				// cannot differ between rows of the same result. The positions are what is kept, since
				// a form joined to itself has the same column name in more than one place and the
				// position is the only thing that tells them apart.
				foreach ($masterQueryArray as $resultColIndex => $ignored) {
					$fieldNames[$resultColIndex] = $xoopsDB->getFieldName($thisRes, $resultColIndex);
				}
			}
			$skipTheseFormAliasesForThisResult = array(); // if we find a null entry_id for a linked form, we need to skip all the data for that form in this result, because it's not a real entry
			$creatorAllowsEmailViewing = null;
			$creatorUid = null;
			foreach ($masterQueryArray as $resultColIndex => $value) {
				$field = $fieldNames[$resultColIndex]; // must use fetchRow above and then get the field name by position, just in case a form joins to itself and the same field names get used in multiple points in the result set. fetchArray will return an associative array, in which the last items with the duplicate name will take precedence and overwrite the earlier items!
				// ignore those plain fields, and metafields on non-main forms, since we can only work with the ones that are properly aliased to their respective tables.  More details....Must refer to metadata fields by aliases only!  since * is included in SQL syntax, fetch_assoc will return plain column names from all forms with the values from those columns.....Also want to ignore the email fields, since the fact they're prefixed with "main" can throwoff the calculation of which entry we're currently writing
				if (
					$field == "entry_id" or
					$field == "creation_uid" or
					$field == "mod_uid" or
					$field == "creation_datetime" or
					$field == "mod_datetime" or
					$field == "main_email" or
					$field == "main_user_viewemail" or
					$field == "revision_id"
				) {
					// last two fields in the query will always be viewemail and email
					// catalogue the user's view email preference for later...
					if ($field == 'main_user_viewemail') {
						$creatorAllowsEmailViewing = $value;
					}
					// handle the setting of the user's e-mail if applicable...
					// will be collected with mainform ($fid) data
					if ($field == 'main_email') {
						if ($is_webmaster or $view_private_fields or $creatorAllowsEmailViewing or $creatorUid == $this_userid) {
							$masterResults[$masterIndexer][$mainFormHandle][$entryIdIndex['main']]['creator_email'] = $value;
						} else {
							$masterResults[$masterIndexer][$mainFormHandle][$entryIdIndex['main']]['creator_email'] = "";
						}
					}
					continue;
				}
				// if it is one of the properly aliased metadata fields...
				if (strstr($field, "creation_uid") or strstr($field, "creation_datetime") or strstr($field, "mod_uid") or strstr($field, "mod_datetime") or strstr($field, "entry_id")) {
					$fieldNameParts = explode("_", $field);
					$curFormAlias = $fieldNameParts[0];
					$curFormId = $curFormAlias == 'main' ? $fid : $linkformids[substr($curFormAlias, 1)]; // the table aliases are based on the keys of the linked forms in the linkformids array, so if we get the number out of the table alias, that key will give us the form id of the linked form as stored in the linkformids array
					$curFormHandle = $formHandlesById[$curFormId] ??= getFormHandle($curFormId);
					if (strstr($field, 'entry_id')) {
						if($value !== null) {
							$entryIdIndex[$curFormAlias] = $value;
							if ($curFormAlias == 'main' and !in_array($value, $totalMainFormEntryIdIndex)) {
								$totalMainFormEntryIdIndex[] = $value;
							}
						} else { // entry id is null, so something exotic is going on like a link to a link, and there is a non-value returned as part of the SQL query because that's what SQL likes to do sometimes when there's no matching entries in a join, so we need to bail on this entry because it's not a real entry
							$skipTheseFormAliasesForThisResult[$curFormAlias] = true;
							continue;
						}
					}
					if ($curFormAlias == 'main') {
						if (strstr($field, "creation_uid")) {
							$creatorUid = $value;
						}
						// dealing with a new metadata field
						// We account for a mainform entry appearing multiple times in the list, because when there are multiple entries in a subform, and SQL returns one row per subform,  we need to not change the main form and internal record until we pass to a new mainform entry
						// if this is a different main form entry than the last one we did...
						if ($prevMainId != $entryIdIndex['main']) {
							$writtenMains[$prevMainId] = true;
							if (isset($writtenMains[$entryIdIndex['main']])) {
								$masterIndexer = $masterQueryArrayIndex[$entryIdIndex['main']]; // use the master index value for this main entry id if we've already logged it
							} else {
								$masterIndexer = count((array) $masterResults); // use the next available number for the master indexer
								$masterQueryArrayIndex[$entryIdIndex['main']] = $masterIndexer; // log it so we can reuse it for this entry when it comes up in another query
							}
							$prevMainId = $entryIdIndex['main']; // if the current form is a main, then store it's ID for use later when we're on a new record
						}
						if ($field == "main_creation_uid" or $field == "main_mod_uid" or $field == "main_creation_datetime" or $field == "main_mod_datetime" or $field == "main_entry_id") {
							$elementHandle = $fieldNameParts[1] . "_" . $fieldNameParts[2];
						}
					} else {
						continue; // skip metadata fields for non main forms, but we've recorded the curformid and alias above
					}
				} elseif (strpos($field, '_eau_') !== false) {
					// dealing with a user account (entries_are_users) field
					$eauParts = explode('_eau_', $field, 2);
					$eauFormAlias = $eauParts[0];
					$eauProperty  = $eauParts[1];
					$eauCurFormId = ($eauFormAlias == 'main') ? $fid : $linkformids[intval(substr($eauFormAlias, 1))];
					$eauCurFormHandle = $formHandlesById[$eauCurFormId] ??= getFormHandle($eauCurFormId); // asked for once rather than at each of the writes below
					if($eauFormAlias == 'main' && isset($writtenMains[$entryIdIndex['main']])) {
						continue; // skip if this main entry has already been fully written
					}
					if(isset($skipTheseFormAliasesForThisResult[$eauFormAlias])) {
						continue; // no linked entry in this result, and $entryIdIndex still holds the previous result's entry id for this alias
					}
					static $eauPropertyToType = array(
						'uid'           => 'uid',
						'login_name'    => 'username',
						'email'         => 'email',
						'notify_method' => 'notificationmethod',
						'2faphone'      => 'phone',
						'timezone'      => 'timezone',
						'2famethod'     => '2fa',
					);
					if($eauProperty === 'uname') {
						$uname = $value ?? '';
						$lastSpace = strrpos($uname, ' ');
						$masterResults[$masterIndexer][$eauCurFormHandle][$entryIdIndex[$eauFormAlias]]['formulize_user_account_fullname_'  . $eauCurFormId] = $uname;
						$masterResults[$masterIndexer][$eauCurFormHandle][$entryIdIndex[$eauFormAlias]]['formulize_user_account_firstname_' . $eauCurFormId] = ($lastSpace !== false) ? substr($uname, 0, $lastSpace) : $uname;
						$masterResults[$masterIndexer][$eauCurFormHandle][$entryIdIndex[$eauFormAlias]]['formulize_user_account_lastname_'  . $eauCurFormId] = ($lastSpace !== false) ? substr($uname, $lastSpace + 1) : '';
					} elseif(isset($eauPropertyToType[$eauProperty])) {
						$eauHandle = 'formulize_user_account_' . $eauPropertyToType[$eauProperty] . '_' . $eauCurFormId;
						$masterResults[$masterIndexer][$eauCurFormHandle][$entryIdIndex[$eauFormAlias]][$eauHandle] = $value;
					}
					continue;
				} elseif (!strstr($field, "main_email") and !strstr($field, "main_user_viewemail")) {
					// dealing with a regular element field
					if(formulize_getElementMetaData($field, isHandle: true)) {
						$elementHandle = $field;
					} else {
						trigger_error("Formulize error: could not find element with handle $field in form " . $curFormHandle . ". This may be due to a deleted element that is still present in the data table.");
						continue;
					}
				} else { // it's some other field...??
					continue;
				}
				// Check to see if this is a main entry that has already been catalogued, and if so, then skip it
				// Or if we're skipping this form alias for this result because the entry_id was null
				if (
					($curFormAlias == "main" AND isset($writtenMains[$entryIdIndex['main']]))
					OR isset($skipTheseFormAliasesForThisResult[$curFormAlias])
				) {
					continue;
				}
				$masterResults[$masterIndexer][$curFormHandle][$entryIdIndex[$curFormAlias]][$elementHandle] = $value;
				// Note the values that will cost a query each to make readable as they go past, so that
				// reading the first of them later can resolve every value of that element in one go.
				// See formulize_recordForeignKeyValues for what this is for. Done here because this is
				// the one place every value of every entry is already in hand, so it costs a lookup in
				// a memo rather than a second walk through the finished dataset. Values are kept as
				// keys, so a thousand entries naming the same few source entries, or the same few
				// people, are remembered as the few.
				if (!isset($batchableElementHandles[$elementHandle])) {
					// an element handle that names no element is a metadata field, which is neither
					$batchableElementHandles[$elementHandle] = false;
					if (formulize_getElementMetaData($elementHandle, true)) {
						if (formulize_isLinkedElement($elementHandle)) {
							$batchableElementHandles[$elementHandle] = 'linked';
						} elseif (formulize_isUserListElement($elementHandle)) {
							$batchableElementHandles[$elementHandle] = 'userlist';
						}
					}
				}
				if ($batchableElementHandles[$elementHandle] AND (is_string($value) OR is_int($value))) {
					if ($batchableElementHandles[$elementHandle] === 'linked') {
						$foreignKeyValuesFound[$elementHandle][$value] = true;
					} else {
						$userListValuesFound[$elementHandle][$value] = true;
					}
				}
				if ($indexCacheKey) {
					$GLOBALS['formulize_entryToCacheKeys'][$curFormHandle][$entryIdIndex[$curFormAlias]][$indexCacheKey][$masterIndexer] = true;
				}
			} // end of foreach field loop within a record
		} // end of main while loop for all records
		unset($queryRes[$queryResIndex]);
	} // end of foreach query result

	// potentially run through the derived value fields as long as we're not doing an export of data,
	// and as long as this query gathered whole entries.
	//
	// A derived value formula reads the other fields of the entry it is deriving from, and what it
	// works out is not only put in the dataset, it is written back to the entry in the database. A
	// query restricted to a list of elements has only some of the fields of each entry in it, and
	// nothing says the fields a formula depends on are among them, so deriving from one risks
	// calculating from absent values and saving the result. Restricting the elements says which
	// fields are wanted, not which fields the entry has, so there is no way to tell a formula whose
	// inputs are all present from one whose inputs are missing: the safe reading of a list of
	// elements is that the entries are incomplete and nothing may be derived from them.
	//
	// In practice nothing asks for both at once. Derived values are only calculated when
	// formulize_forceDerivedValueUpdate is set, which is the business of formulize_updateDerivedValues
	// and the update_derived_value XHR action, and neither restricts the elements. The exception is
	// the debugDerivedValues module preference, which turns the calculation on for every query there
	// is, element list or not, and that is the case this guard is really here for.
	if ((!isset($GLOBALS['formulize_doingExport']) or $GLOBALS['formulize_doingExport'] !== true)
		AND empty($filterElements)) {
		$derivedFieldMetadata = gatherDerivedValueFieldMetadata($fid, $linkformids);
		if (count((array) $derivedFieldMetadata) > 0 and $masterIndexer > -1) { // if there is derived value info for this data set and we have started to create values...need to do this one more time for the last value that we would have gathered data for...
			foreach ($masterResults as $masterIndex => $thisRecord) {
				$masterResults[$masterIndex] = formulize_calcDerivedColumns($thisRecord, $derivedFieldMetadata, $frid, $fid);
			}
		}
	}

	$masterResults = injectSupplementaryData($masterResults, $fid, $totalMainFormEntryIdIndex, $isUserTableForm);

	formulize_recordForeignKeyValues($foreignKeyValuesFound);
	formulize_recordUserListValues($userListValuesFound);

	return $masterResults;
}

/**
 * Note which foreign keys a dataset holds, so that reading the first of them can resolve them all.
 *
 * A linked element holds the entry id of an entry in another form, and turning that into something
 * readable means reading that entry. Done one value at a time, as it is when a screen or a template
 * asks for values as it renders, that is a query per distinct value, and for an element that allows
 * several values at once it is a query per key: a list of entries naming the same twenty source
 * entries in different combinations gets no help at all from caching the conversions, because no
 * two of its values are the same string.
 *
 * This does not resolve anything. The values are gathered in the loop that builds the records, so
 * that noticing them costs nothing more than the loop already spends, and the first read of a given
 * element hands the whole record to formulize_preresolveForeignKeyValues, which resolves it in one
 * query per few hundred keys. Nothing is resolved that is never asked for, and every caller
 * benefits without knowing this happened, which is the point of doing it here rather than in any
 * one of them.
 *
 * Every dataset is recorded, however small. Noticing the values costs nothing that the loop
 * building the records was not spending anyway, and resolving them is never worse than resolving
 * them one at a time would have been: one round trip either way for a single key, and one instead
 * of several for an element holding more than one. A twenty entry list with a linked column is one
 * query rather than twenty, which is the ordinary case and not the exceptional one.
 *
 * What is given up is that reading one value of an element resolves all of the values of it that
 * the dataset holds, so a caller reading a single entry's value out of a larger set fetches source
 * rows it will not look at. That is more rows in one round trip, against many round trips, and a
 * field that is worth reading at all is nearly always read for every entry in the set: rendering a
 * column, or exporting one.
 *
 * @param array $valuesByHandle Linked element handle => the values found, held as keys
 * @return void
 */
function formulize_recordForeignKeyValues($valuesByHandle) {

	foreach ($valuesByHandle as $handle => $values) {
		if (isset($GLOBALS['formulize_pendingForeignKeyResolutions'][$handle])) {
			// a union, since another dataset may have recorded values for this element already
			$GLOBALS['formulize_pendingForeignKeyResolutions'][$handle] += $values;
		} else {
			$GLOBALS['formulize_pendingForeignKeyResolutions'][$handle] = $values;
		}
	}
}

/**
 * Note which uids a dataset holds, so that reading the first of them can resolve them all.
 *
 * The same arrangement formulize_recordForeignKeyValues describes, for elements that show the names
 * of users rather than values from another form. The reason it is needed is the same: the names are
 * read one value at a time as a screen renders, and the cache that would otherwise spare the repeat
 * lookups is keyed by the entry, so two entries naming the same person do not help each other.
 *
 * @param array $valuesByHandle User list element handle => the values found, held as keys
 * @return void
 */
function formulize_recordUserListValues($valuesByHandle) {

	foreach ($valuesByHandle as $handle => $values) {
		if (isset($GLOBALS['formulize_pendingUserListResolutions'][$handle])) {
			$GLOBALS['formulize_pendingUserListResolutions'][$handle] += $values;
		} else {
			$GLOBALS['formulize_pendingUserListResolutions'][$handle] = $values;
		}
	}
}


// Inject supplementary data into the master results after the main query.
// For regular forms: injects owner_groups from the entry_owner_groups table.
// For the System Users form (isUserTableForm=true): injects profile fields, group memberships, and formatted timestamps.
function injectSupplementaryData($masterResults, $fid, $totalMainFormEntryIdIndex, $isUserTableForm)
{
	global $xoopsDB;

	if ($isUserTableForm) {
		// Inject profile data, group memberships and timestamp formatting for the users table form.
		include_once XOOPS_ROOT_PATH . "/modules/formulize/include/usersAndGroups.php";
		$systemFormHandle = '__system_users';
		$masterResults = injectProfileData($masterResults, $systemFormHandle, $fid);
		$masterResults = injectGroupMembershipData($masterResults, $systemFormHandle, $fid);
		$masterResults = injectUserEauTypeData($masterResults, $systemFormHandle, $fid);
		return $masterResults;
	}

	// deduce the owner_groups data
	// efficient single add in to dataset, since we don't cache this info in each entry, and gathering it as part of every getData query would be unnecessarily expensive
	// If the user searches for a group name, then we do an unavoidable expensive subquery at that time, and we include the search term here to limit the groups shown,
	// See origin of $ownerGroupSearchClause in the formulize_parseFilter function
	// Funky ORDER BY using FIELD function. Wow!
	// Both the ownerGroupSearchClause and the FIELD function may be redundant, since we're going off the totalMainFormEntryIdIndex
	if (count($totalMainFormEntryIdIndex) > 0) {
		global $ownerGroupSearchClause;
		$groupsTableJoinType = $ownerGroupSearchClause ? "INNER" : "LEFT";
		$sql = "SELECT eog.entry_id, GROUP_CONCAT(g.name ORDER BY g.name ASC SEPARATOR '*/-+,')
				FROM " . $xoopsDB->prefix('formulize_entry_owner_groups') . " AS eog
				$groupsTableJoinType JOIN " . $xoopsDB->prefix('groups') . " AS g
				ON eog.groupid = g.groupid
				INNER JOIN " . $xoopsDB->prefix('group_permission') . " AS p
				ON eog.groupid = p.gperm_groupid AND eog.fid = p.gperm_itemid
				WHERE eog.fid=$fid
				AND eog.entry_id IN (" . implode(', ', $totalMainFormEntryIdIndex) . ")
				AND p.gperm_modid = " . getFormulizeModId() . "
				AND p.gperm_name = 'view_form'
				$ownerGroupSearchClause
				GROUP BY eog.entry_id
				ORDER BY FIELD(eog.entry_id, " . implode(', ', $totalMainFormEntryIdIndex) . ")";
		if ($res = $xoopsDB->query($sql)) {
			$masterIndexer = 0;
			$ownershipData = array();
			while ($row = $xoopsDB->fetchRow($res)) {
				$ownershipData[$row[0]] = explode('*/-+,', $row[1]);
			}
			foreach ($totalMainFormEntryIdIndex as $entryId) {
				if (isset($ownershipData[$entryId])) {
					$ownershipDataToAdd = $ownershipData[$entryId];
				} else {
					error_log("Formulize error: ownership information missing for entry $entryId in form $fid. Try repairing the Ownership Table via the Settings tab of the Form.");
					$ownershipDataToAdd = array("Could not determine groups");
				}
				$masterResults[$masterIndexer][getFormHandle($fid)][$entryId]['owner_groups'] = $ownershipDataToAdd;
				$masterIndexer++;
			}
		}
	}

	return $masterResults;
}


function gatherDerivedValueFieldMetadata($fid, $linkformids)
{
	// need to calculate the derived value metadata
	// 1. figure out which fields in the included forms have derived values
	// 2. setup the metadata for those fields, according to the order they appear
	// -- metadata should be: formhandle (title or framework formhandle), formula, handle (element handle or framework handle)
	// 3. call the derived value function from inside the main loop

	$linkFormIdsFilter = "";
	$fid = intval($fid);
	$key = array_search($fid, $linkformids);
	while ($key !== false) {
		unset($linkformids[$key]); // don't want the presence of a recursive entry in the mainform to throw off the processing order
		$key = array_search($fid, $linkformids);
	}
	$linkFormIdsFilter = (is_array($linkformids) and count($linkformids) > 0) ? formulize_db_escape(" OR t1.id_form IN (" . implode(",", $linkformids) . ") ") : "";
	$orderByClause = (is_array($linkformids) and count($linkformids) > 0) ? "ORDER BY FIND_IN_SET(t1.id_form, '" . implode(",", $linkformids) . ",$fid'), t1.ele_order" : "ORDER BY t1.ele_order";
	// the elements whose values are worked out by a formula, such as derived values: see formulize_elementTypeHasFormula()
	$typesWithFormulas = array();
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	foreach (array_merge(array($fid), (array) $linkformids) as $formId) {
		if ($formObject = $form_handler->get(intval($formId), true)) { // true includes the elements no one is shown
			foreach (array_unique((array) $formObject->getVar('elementTypes')) as $type) {
				if (formulize_elementTypeHasFormula($type)) {
					$typesWithFormulas[$type] = "'" . formulize_db_escape($type) . "'";
				}
			}
		}
	}
	if (empty($typesWithFormulas)) {
		return array();
	}
	$sql = "SELECT t1.ele_id, t2.form_handle, t1.ele_handle, t2.id_form FROM " . DBPRE . "formulize as t1, " . DBPRE . "formulize_id as t2 WHERE t1.ele_type IN (" . implode(",", $typesWithFormulas) . ") AND (t1.id_form='$fid' $linkFormIdsFilter ) AND t1.id_form=t2.id_form $orderByClause";

	$derivedFieldMetadata = array();
	global $xoopsDB;
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	if ($res = $xoopsDB->query($sql)) {
		if ($xoopsDB->getRowsNum($res) > 0) {
			$multipleIndexer = array();
			while ($row = $xoopsDB->fetchRow($res)) {
				$formula = formulize_elementFormula($element_handler->get($row[0]));
				if ($formula === '') {
					continue; // nothing to work out, such as a size whose shape element is gone
				}
				if (!isset($multipleIndexer[$row[1]])) {
					$multipleIndexer[$row[1]] = 0;
				}
				$derivedFieldMetadata[$row[1]][$multipleIndexer[$row[1]]]['formula'] = $formula; // use row[1] (the form handle) as the key, so we can eliminate some looping later on
				$derivedFieldMetadata[$row[1]][$multipleIndexer[$row[1]]]['handle'] = $row[2];
				$derivedFieldMetadata[$row[1]][$multipleIndexer[$row[1]]]['form_id'] = $row[3];
				$multipleIndexer[$row[1]]++;
			}
		}
	} else {
		print "Error: could not check to see if there were derived value elements in one or more forms.  SQL:<br>$sql";
	}

	return $derivedFieldMetadata;
}

// Attempt to delegate WHERE clause construction to an element handler class.
// Returns the WHERE clause string if the handler implements buildSearchWhereClause(), or false otherwise.
// This allows element types that require complex subqueries (e.g., group_memberships) to encapsulate
// their own SQL generation rather than embedding it in the monolithic formulize_parseFilter function.
function formulize_tryDelegatedSearchWhere($eleType, $term, $operator, $quotes, $likebits, $fid, $tableAlias = 'main', $queryElement = '')
{
	$classFile = XOOPS_ROOT_PATH . '/modules/formulize/class/' . $eleType . 'Element.php';
	if (!file_exists($classFile)) {
		return false;
	}
	require_once $classFile;

	$normalizedOperator = formulizeDataHandler::normalizeSearchOperator($operator);
	if ($normalizedOperator === false || $normalizedOperator === 'IS NULL' || $normalizedOperator === 'IS NOT NULL') {
		return false;
	}
	if (!formulizeDataHandler::validateSqlIdentifier($tableAlias)) {
		$tableAlias = 'main';
	}

	$typeHandler = xoops_getmodulehandler($eleType . 'Element', 'formulize');
	if ($typeHandler && method_exists($typeHandler, 'buildSearchWhereClause')) {
		$rawTerm = $term; // kept aside for handlers (currently just dateElement) that need the term as originally typed, before it is converted below
		$isPartial = ($normalizedOperator === 'LIKE' || $normalizedOperator === 'NOT LIKE');
		$term = $typeHandler->prepareLiteralTextForDB($term, null, $isPartial);

		if ($normalizedOperator === 'IN' || $normalizedOperator === 'NOT IN') {
			$term = formulizeDataHandler::prepareValueForInOperator($term);
			if ($term === false) {
				return false;
			}
			$trimmedTerm = trim($term);
			if (substr($trimmedTerm, 0, 1) !== '(' || substr($trimmedTerm, -1) !== ')') {
				$term = '(' . $trimmedTerm . ')';
			}
			$quotes = '';
			$likebits = '';
		} elseif ($normalizedOperator === 'LIKE' || $normalizedOperator === 'NOT LIKE') {
			$likebits = $likebits === '%' ? '%' : '';
			$quotes = "'";
		} else {
			$likebits = '';
			$quotes = $quotes === '' ? '' : "'";
		}
		// $queryElement and $rawTerm are only declared by handlers that need them (currently just dateElement, for the
		// fully qualified column and the pre-collapse term respectively) - every other handler simply ignores the extra args.
		return $typeHandler->buildSearchWhereClause($term, $normalizedOperator, $quotes, $likebits, $fid, $tableAlias, $queryElement, $rawTerm);
	}
	return false;
}

/**
 * Build the where clause for a search on when an entry was made or modified, the way formulize_tryDelegatedSearchWhere does for a date element.
 * The column has a time as well, so a term that names whole days, ie: 2026-03-05, {TODAY} or March, is every moment of those days, as the person
 * searching sees them (see formulize_dateSpanInTerm). Anything else is about the date, so DATE(). Per-group filters use this too.
 *
 * @param string $term The search term, as typed
 * @param string $operator The operator
 * @param string $quotes The quotes the caller would use around the term
 * @param string $likebits The wildcards for a partial match
 * @param int $fid The form id
 * @param string $column The fully qualified column, ie: main.creation_datetime
 * @return string|false The where clause, or false if the term is a date with a time, or something else the column can be compared with as it is
 */
function formulize_metadataDateSearchWhere($term, $operator, $quotes, $likebits, $fid, $column)
{
	$normalizedOperator = formulizeDataHandler::normalizeSearchOperator($operator);
	if ($range = formulize_dateSpanInTerm($term, true, ($normalizedOperator === 'LIKE' || $normalizedOperator === 'NOT LIKE'))) {
		$dateTypeHandler = xoops_getmodulehandler('dateElement', 'formulize');
		if ($clause = $dateTypeHandler->buildSearchWhereClause($term, $normalizedOperator, $quotes, $likebits, $fid, 'main', $column, $term, $range)) {
			return $clause;
		}
	}
	if (formulize_termIsADate($term)) {
		return false; // a date and a time, a day has been dealt with above
	}
	return formulize_tryDelegatedSearchWhere('date', $term, $operator, $quotes, $likebits, $fid, 'main', "DATE($column)");
}


// THIS FUNCTION BREAKS DOWN THE FILTER STRING INTO ITS COMPONENTS.  TAKES EVERYTHING UP TO THE TOP LEVEL ARRAY SYNTAX.
// $linkfids is the linked fids in order that they appear in the SQL query
function formulize_parseFilter($filtertemp, $andor, $linkfids, $fid, $frid, $scope, $isUserTableForm = false)
{
	global $xoopsDB;
	if ($filtertemp == "") {
		return array(array(), "", "", array(), "", "", array(), array());
	}

	// an entry's id is in the uid column of the System Users form, which is over the users table
	$mainIdColumn = $isUserTableForm ? "uid" : "entry_id";

	$formFieldFilterMap = array();
	$whereClause = "";
	$orderByClause = "";
	$otherPerGroupFilterJoins = array();
	$otherPerGroupFilterWhereClause = array();

	$missingEntryTermCounts = array(); // per connected form, per local and/or, per search expression: how many terms there are, and how many of them a main form entry with no connected entry at all would satisfy. Used further down to work out whether such entries need to be included in the results

	$emptySetFiltersTemp = array(); // per connected form, per search expression: conditions that must match NO connected entry. Rendered as NOT EXISTS clauses by the caller, and never part of the row level where clause

	$oneSideFiltersTemp = array(); // we need to capture each filter individually, just in case we need to apply them individually to each part of the query for calculations.  Filters for calculations will not work right if the combination of filter terms is excessively complex, ie: includes OR'd terms across different forms in a framework, certain other complicated types of bracketing

	// the passed in filter can have two parts at the highest level, a fundamental filter that is generated from the admin UI through a standard conditions set and is parsed into SQL directly
	// and the regular filters specified by users and the settings for the screen
	$fundamental_filters = array();
	// There can also be SQL for what neither of those can say, a condition on the main form's own fields, which it calls main. Activity lists use it to compare two fields
	// with each other, and to look in another table. It goes into the query as it is, so it comes in a global, keyed by form id, and never in the filter, because a request
	// can put any key it likes in an array that reaches the filter. It's taken as it's read, so that nothing gathered while this query is worked out gets it too.
	// Never put anything someone typed in it. See formulizeActivityListsHandler::gatherEntries()
	$mainFormSQL = '';
	if (isset($GLOBALS['formulize_mainFormSQL'][$fid])) {
		$mainFormSQL = (string) $GLOBALS['formulize_mainFormSQL'][$fid];
		unset($GLOBALS['formulize_mainFormSQL'][$fid]);
	}
	if (is_array($filtertemp) and isset($filtertemp['fundamental_filters'])) {
		$fundamental_filters = $filtertemp['fundamental_filters'];
		$filtertemp = $filtertemp['active_filters'];
	}
	if (!is_array($filtertemp)) {
		if ($filtertemp) {
			$filter = array(0 => array(0 => $andor, 1 => $filtertemp));
		} else {
			$filter = array();
		}
	} else {
		$filter = $filtertemp;
	}

	// conditions written with an EMPTYSET: prefix are lifted out of the fundamental filters and turned into ordinary search expressions here,
	// so that the loop below handles them the same way it handles one typed into a search box
	list($fundamental_filters, $filter) = formulize_extractEmptySetConditions($fundamental_filters, $filter);

	// When user is anon, add anon passcodes if any to the fundamental filters, if the passed in scope is uid=0 or [3], which would both mean "view all entries by the anon user".
	global $xoopsUser;
	// a scope of groups can have keys other than 0, since buildScope() makes it with array_intersect(), so look for the group rather than at key 0
	if(!$xoopsUser AND (
		(is_string($scope) AND $scope == "uid=0")
		OR (is_array($scope) AND count($scope) == 1 AND in_array(XOOPS_GROUP_ANONYMOUS, $scope))
		)) {
		foreach ($_SESSION as $key => $value) {
			if (strstr($key, 'formulize_passCode_')) {
				$screen_handler = xoops_getmodulehandler('screen', 'formulize');
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				$sid = intval(str_replace('formulize_passCode_', '', $key));
				$screenObject = $screen_handler->get($sid);
				if ($fid == $screenObject->getVar('fid')) {
					$formObject = $form_handler->get($screenObject->getVar('fid'));
					$elementTypes = $formObject->getVar('elementTypes');
					$passcodeElementId = array_search('anonPasscode', $elementTypes);
					if (!isset($fundamental_filters[0]) or !in_array($passcodeElementId, $fundamental_filters[0])) {
						$fundamental_filters[0][] = $passcodeElementId;
						$fundamental_filters[1][] = '=';
						$fundamental_filters[2][] = $value;
						$fundamental_filters[3][] = 'all';
					}
				}
			}
		}
	}

	$form_handler = xoops_getmodulehandler('forms', 'formulize');

	global $myts;
	$numSeachExps = 0;
	foreach ($filter as $filterParts) {
		// evaluate each search expression (collection of terms with a common boolean inbetween
		// Use the global andor setting between expressions

		if ($filterParts[1] == "") {
			continue;
		} // ignore filters that are empty...can happen if only OR filters are specified, and maybe at other times too

		// An expression can carry a quantifier in its third slot. "none" means its conditions describe connected entries that must NOT
		// exist for a main form entry to qualify. Those terms never go into the row level where clause, because the entries we are looking
		// for are precisely the ones with no such row to compare against. They only go into the EXISTS layer, negated, further down.
		$expressionIsEmptySet = (isset($filterParts[2]) AND $filterParts[2] === 'none');

		if (!$expressionIsEmptySet) {
			if ($numSeachExps > 0) {
				$whereClause .= $andor;
			}
			$whereClause .= "(";
		}

		$numIndivFilters = 0;
		foreach (explode("][", $filterParts[1]) as $indivFilter) {

			// evaluate each individual search term
			// Use the local andor setting ($filterParts[0]) between terms

			$ifParts = explode("/**/", $indivFilter);
			// if the indivFilter does not have all possible values, provide empty strings for the missing ones
			if(!isset($ifParts[1])) {
				$ifParts[1] = "";
			}
			if(!isset($ifParts[2])) {
				$ifParts[2] = "LIKE";
			}

			$ifParts[1] = str_replace("\\", "", $ifParts[1]);


			$operator = formulizeDataHandler::normalizeSearchOperator($ifParts[2], true);
			if ($operator === false) {
				continue;
			}

			// set order by clause for newest operator -- assume only one newest operator per query!
			// does this need to be based on entry_id and not use $queryElement (which is based on ifParts[0]) ??
			if (strpos($operator, 'newest') === 0) {
				if ($ifParts[0] == "creation_datetime" or $ifParts[0] == "mod_datetime") {
					$queryElement = $ifParts[0];
				} else {
					list($ifParts[0], $formFieldFilterMap, $mappedForm, $element_id, $elementPrefix, $queryElement) = prepareElementMetaData($frid, $fid, $linkfids, $ifParts[0], $formFieldFilterMap);
				}
				$orderByClause = " ORDER BY $queryElement DESC LIMIT 0," . substr($operator, 6);
				continue;
			}

			$altSearchSubqueries = array(); // must be reset for every filter term, since the subqueries are read for all linked element terms, but only assigned for terms that have alternate search columns
			$newWhereClause = ""; // tracks just the current iteration of this loop, so we can capture this filter and add it to the record of filters for this form lower down

			// a term of {element_handle} compares this column against another column in the query, instead of against a literal value.
			// IN and NOT IN are excluded, since a single column is not a list of values.
			$dynamicRef = (trim($operator) === 'IN' or trim($operator) === 'NOT IN')
				? false
				: formulize_resolveDynamicColumnReference($ifParts[1], $fid, $linkfids);

			// a reference we cannot turn into a column here is dropped, rather than left to become a literal search for the braces
			// text, which would match nothing and look like the search was simply wrong. Two ways that happens: the element named
			// belongs to a form that is not part of this query, or the column being searched is one of the special fields that
			// resolve through subqueries against other tables, where comparing to a column of this form has no meaning.
			if ($dynamicRef and ($dynamicRef['alias'] === false
				or $ifParts[0] == "creator_email"
				or $ifParts[0] == "owner_groups"
				or strpos($ifParts[0], 'formulize_user_account_') === 0)) {
				continue;
			}

			if ($operator == "LIKE" or $operator == "NOT LIKE") {
				if (strlen($ifParts[1]) > 1 and (substr($ifParts[1], 0, 1) == "%" or substr($ifParts[1], -1) == "%")) { // if the query term includes % at the front or back (or both), then we let that work as the "likebits" and don't put in any ourselves
					$likebits = "";
				} else {
					$likebits = "%";
				}
				$operator = " " . $operator . " ";
			} elseif ($operator == "IN" or $operator == "NOT IN") {
				$ifParts[1] = formulizeDataHandler::prepareValueForInOperator($ifParts[1]);
				if ($ifParts[1] === false) {
					continue;
				}
				$trimmedInList = trim($ifParts[1]);
				if (substr($trimmedInList, 0, 1) !== '(' || substr($trimmedInList, -1) !== ')') {
					$ifParts[1] = '(' . $trimmedInList . ')';
				}
				$likebits = "";
				$operator = " " . $operator . " ";
			} else {
				$likebits = "";
			}
			$quotes = ((is_numeric($ifParts[1]) and !strstr(trim(strtoupper($operator)), "LIKE")) or strstr(strtoupper($operator), "NULL") or trim($operator) == 'IN' or trim($operator) == 'NOT IN')  ? "" : "'"; // don't put quotes around numeric queries, unless they're part of a LIKE query.  Don't use quotes on the special IS NULL query either

			// a column reference is an identifier, not a value, so it is never quoted and never wrapped in the LIKE wildcards directly.
			// LIKE keeps its "contains" meaning, which is what a term with no operator typed in front of it gets, by building the pattern out of the referenced column.
			if ($dynamicRef) {
				$quotes = "";
				$likebits = "";
				if (trim($operator) == "LIKE" or trim($operator) == "NOT LIKE") {
					$dynamicRef['sql'] = "CONCAT('%', " . $dynamicRef['sql'] . ", '%')";
				}
			}

			$formFieldFilterMap['creator_email'] = false; // can be set to true lower down, need to initalize it properly here

			// FIRST: NUMERIC FILTERS ARE INTERPRETTED AS ENTRY IDS IN THE MAIN FORM
			if (is_numeric($ifParts[0]) and $ifParts[0] == $indivFilter) {
				// if this is a numeric value, then we must treat it specially
				$newWhereClause = "main.$mainIdColumn=" . intval($ifParts[0]);
				$mappedForm = $fid;

				// A COLUMN REFERENCE COMPARED AGAINST A METADATA COLUMN. Handled ahead of the metadata branches below so the reference never reaches
				// the escaping and the user name subquery in them, which are all about interpretting text the user typed.
			} elseif ($dynamicRef and in_array($ifParts[0], array('entry_id', 'revision_id', 'creation_uid', 'mod_uid', 'creation_datetime', 'mod_datetime'))) {
				if ($dynamicRef['alias'] !== "main") {
					continue; // metadata columns only exist on the main form, so only a column on the main form can be compared to them
				}
				if ($ifParts[0] == "entry_id" or $ifParts[0] == "revision_id") {
					$formFieldFilterMap[$ifParts[0]] = true; // same flag the plain entry_id and revision_id branches below set
				}
				$newWhereClause = " main." . $ifParts[0] . " $operator " . $dynamicRef['sql'] . " ";
				$mappedForm = $fid;

				// SECOND: HANDLE ANY METADATA FILTER TERMS
			} elseif ($ifParts[0] == "creation_uid" or $ifParts[0]  == "mod_uid" or $ifParts[0]  == "creation_datetime" or $ifParts[0]  == "mod_datetime") {
				$metadataDateClause = false;
				// if this is a user id field, then treat it specially
				if (($ifParts[0] == "creation_uid" or $ifParts[0] == "mod_uid") and !is_numeric($ifParts[1]) and $ifParts[1] !== "") { // blank term must NOT come here (it would match users whose uname/name is empty, eg the admin); it falls through to the else so {BLANK} compares on the column itself
					// subquery the user table for the username or full name
					$subQueryAndOr = "OR";
					if(trim($operator) == '!=' OR trim($operator) == 'NOT LIKE') {
						$subQueryAndOr = "AND";
					}
					$ifParts[1] = "(SELECT uid FROM " . DBPRE . "users WHERE uname " . $operator . $quotes . $likebits . formulize_db_escape(htmlspecialchars_decode($ifParts[1], ENT_QUOTES)) . $likebits . $quotes . " $subQueryAndOr name " . $operator . $quotes . $likebits . formulize_db_escape(htmlspecialchars_decode($ifParts[1], ENT_QUOTES)) . $likebits . $quotes . ")";
					$quotes = "";
					$operator = " = ANY ";
					$likebits = "";
				} elseif (($ifParts[0] == "creation_uid" or $ifParts[0] == "mod_uid") and is_numeric($ifParts[1])) {
					// the term is now a concrete user id (a literal uid from the exclude/include dropdown, {USER} resolved to
					// the current uid, or a name already resolved upstream), so we match on the id with = or !=. The incoming
					// operator deterministically tells us which: NOT LIKE / != / <> / NOT are all negations, everything else is positive.
					$negatingOperator = (strstr(strtoupper($operator), "NOT") or trim($operator) == "!=" or trim($operator) == "<>");
					$operator = $negatingOperator ? " != " : " = ";
					$quotes = "";
					$likebits = "";
					$ifParts[1] = formulize_db_escape($ifParts[1]);
				} else { // a date field, or a blank uid term ({BLANK} -> creation_uid = '' / IS NULL): escape and compare on the column directly. (text uid searches were escaped already in the subquery above)
					// metadata dates work the same as date elements, except that they have a time as well
					if (_conditionIsOnADate(false, $ifParts[0])) {
						$metadataDateClause = formulize_metadataDateSearchWhere($ifParts[1], $operator, $quotes, $likebits, $fid, "main." . $ifParts[0]);
					}
					$ifParts[1] = formulize_db_escape($ifParts[1]);
				}
				$newWhereClause = $metadataDateClause ? $metadataDateClause : " main." . $ifParts[0] . " $operator $quotes$likebits" . $ifParts[1] . "$likebits$quotes ";
				if (_conditionIsOnADate(false, $ifParts[0]) and formulize_negativeSearchIncludesBlanks($operator, $ifParts[1])) {
					$newWhereClause = "( $newWhereClause OR main." . $ifParts[0] . " IS NULL )";
				}
				$mappedForm = $fid;
			} elseif ($ifParts[0] == "creator_email") {
				$formFieldFilterMap['creator_email'] = true;
				$newWhereClause = "usertable.email $operator $quotes$likebits" . formulize_db_escape($ifParts[1]) . "$likebits$quotes ";
				$mappedForm = $fid;
			} elseif($ifParts[0] == "creation_datetime" OR $ifParts[0] == "mod_datetime") {
				$likeOperators = array('LIKE', 'NOT LIKE');
				if(in_array($operator, $likeOperators)) {
					$value = date('Y-m-d', strtotime($value)); // in case user typed a readable date, switch it to the canonical DB format
				}
			} elseif ($ifParts[0] == "owner_groups") {
				// insert a subquery only if there's a search on the field. Don't want to add expensive joins, etc, to every query
				// search term is picked up at the end of building the result set if necessary, when there's a single query to generate the group names for this field
				$formFieldFilterMap['owner_groups'] = true;
				global $ownerGroupSearchClause;
				$ownerGroupSearchClause = "AND g.name $operator $quotes$likebits" . formulize_db_escape($ifParts[1]) . "$likebits$quotes";
				$newWhereClause = "EXISTS(SELECT 1 FROM " . $xoopsDB->prefix('groups') . " AS g
					INNER JOIN " . $xoopsDB->prefix('formulize_entry_owner_groups') . " AS eog
					ON eog.groupid = g.groupid
					INNER JOIN " . $xoopsDB->prefix('group_permission') . " AS p
					ON eog.groupid = p.gperm_groupid AND eog.fid = p.gperm_itemid
					WHERE eog.fid=$fid
					AND eog.entry_id = main.entry_id
					AND p.gperm_modid = " . getFormulizeModId() . "
					AND p.gperm_name = 'view_form'
					$ownerGroupSearchClause)";
				$mappedForm = $fid;
			} elseif ($ifParts[0] == "entry_id") {
				$formFieldFilterMap['entry_id'] = true;
				$newWhereClause = " main.$mainIdColumn $operator $quotes$likebits" . formulize_db_escape($ifParts[1]) . "$likebits$quotes ";
				$mappedForm = $fid;
			} elseif ($ifParts[0] == "revision_id" and is_numeric($ifParts[1])) {
				$formFieldFilterMap['revision_id'] = true;
				$newWhereClause = " main.revision_id $operator $quotes$likebits" . formulize_db_escape($ifParts[1]) . "$likebits$quotes ";
				$mappedForm = $fid;

			} elseif (strpos($ifParts[0], 'formulize_user_account_') === 0) {
				// USER ACCOUNT ELEMENT SEARCHES: map handle to the actual joined table column
				// Handle format: formulize_user_account_{type}_{formId}
				$eauFormId = intval(substr($ifParts[0], strrpos($ifParts[0], '_') + 1));
				$eauType = substr($ifParts[0], strlen('formulize_user_account_'), strlen($ifParts[0]) - strlen('formulize_user_account_') - strlen('_' . $eauFormId));
				$mappedForm = $eauFormId;
				if ($eauFormId == $fid) {
					$eauAlias = 'main';
				} else {
					$eauAlias = false;
					if (is_array($linkfids)) {
						$eauIdx = array_search($eauFormId, $linkfids);
						if ($eauIdx !== false) {
							$eauAlias = 'f' . $eauIdx;
						}
					}
				}
				require_once XOOPS_ROOT_PATH . '/modules/formulize/class/userAccountElement.php';
				$eauRegistry = formulizeUserAccountElementHandler::getTypeRegistry();
				if ($eauAlias !== false && isset($eauRegistry[$eauType])) {
					$eauEntry = $eauRegistry[$eauType];
					$eleType = $eauEntry['eleType'];
					$tableAlias = $isUserTableForm ? 'main' : 'eau_usertable_' . $eauAlias;
					$delegated = formulize_tryDelegatedSearchWhere($eleType, $ifParts[1], $operator, $quotes, $likebits, $fid, $tableAlias);
					if ($delegated !== false) {
						$newWhereClause = $delegated;
					} elseif ($eauEntry['column'] !== null) {
						// Direct users-table column with no handler delegation
						$safeCol = formulize_db_escape($eauEntry['column']);
						$newWhereClause = "{$tableAlias}.`$safeCol` $operator $quotes$likebits" . formulize_db_escape($ifParts[1]) . "$likebits$quotes ";
					} else {
						$newWhereClause = "1"; // no column mapping and no delegation, skip filter
					}
				} else {
					$newWhereClause = "1"; // unknown alias or type, skip filter
				}

				//THIRD: NON-METADATA QUERIES
			} else {

				list($ifParts[0], $formFieldFilterMap, $mappedForm, $element_id, $elementPrefix, $queryElement) = prepareElementMetaData($frid, $fid, $linkfids, $ifParts[0], $formFieldFilterMap);

				// a negative search, ie: !Emilie, is everything except that, which includes entries with nothing in the field. Worked out now because the branches below change the operator
				$searchIncludesBlanks = formulize_negativeSearchIncludesBlanks($operator, $ifParts[1]);

				// build the where clause....

				// HANDLE A COLUMN REFERENCE. Comes first, and applies to every element type, because the comparison is between the two columns
				// as they are stored. All the interpretation the branches below do is about mapping text the user typed onto stored values, and
				// there is no typed text here. For a linked element or a user list, the stored value is the id being held, which is the only
				// thing about it that can be meaningfully compared to another column anyway.
				if ($dynamicRef) {
					// the clause built here is also re-rendered into the EXISTS subqueries for connected forms, and into the count and entry id
					// queries, which have no connected forms joined at all. An alias that is out of scope in any of those would either be a SQL
					// error or, worse, a count that disagreed with the rows returned, so those references are dropped rather than built.
					if ($dynamicRef['alias'] !== "main" and $dynamicRef['alias'] !== $elementPrefix) {
						continue;
					}
					$newWhereClause = " $queryElement $operator " . $dynamicRef['sql'] . " ";

					// HANDLE 'OTHER' BOXES
					// instead of doing a subquery, this could probably be redone similarly to creator_email and then we would have the "other" value in the raw query result, and then the process in prepValues would not need to requery the other table
				} elseif ($formFieldFilterMap[$mappedForm][$element_id]['hasother']) {
					$subquery = "(SELECT id_req FROM " . DBPRE . "formulize_other WHERE ele_id=" . intval($element_id) . " AND other_text " . $operator . $quotes . $likebits . formulize_db_escape($ifParts[1]) . $likebits . $quotes . ")";
					$newWhereClause = "(($elementPrefix.entry_id = ANY $subquery)OR($queryElement $operator $quotes$likebits" . formulize_db_escape($ifParts[1]) . "$likebits$quotes))"; // need to look in the other box and the main field, and return values that match in either case

					// HANDLE LINKED ELEMENTS
				} elseif ($sourceMeta = $formFieldFilterMap[$mappedForm][$element_id]['islinked']) {

					// When this element's alternate display columns include linked elements of their own, a numeric equals search can be a foreign
					// key held in one of those alternate columns rather than a reference to this element's own target. Work that out before the
					// shortcut below, because it decides whether the number is compared to this element or looked up inside the source form.
					$altColumnFKTargets = formulize_altColumnFKTargetsForSearch($formFieldFilterMap[$mappedForm][$element_id], $ifParts, $operator);
					// Loaded once here rather than inside the elseif below, so its failure can also be checked by the first branch: if the form
					// this element supposedly links to cannot be loaded, the FK subquery below has nothing to query, and the safe fallback is
					// the direct comparison every other unresolvable case already takes, not the substring text search two branches down.
					$fkSourceFormObject = $altColumnFKTargets ? $form_handler->get($sourceMeta[0]) : false;

					// check if user is searching for blank values, and if so, then query this element directly, rather than looking in the source
					// ALSO do this if the user is searching for a numeric value with an = operator, unless that number belongs to an alternate column (see above)
					// Note that $ifParts[0] gets surrounded by `` when going through prepareElementMetaData (?!)
					if (($ifParts[1] === '' OR trim($operator) == 'IS NULL' OR trim($operator) == 'IS NOT NULL' OR (is_numeric($ifParts[1]) AND trim($operator) == '=' AND (!$altColumnFKTargets OR !$fkSourceFormObject))) AND !isset($GLOBALS['formulize_linkedNumericValueIsLiteral'][trim($ifParts[0], '`')])) {
						$newWhereClause = " $queryElement $operator $quotes$likebits" . formulize_db_escape($ifParts[1]) . "$likebits$quotes ";

					// A numeric equals search that belongs to one or more linked alternate columns. Compare it to those columns' foreign keys directly,
					// instead of resolving them to their readable values and substring matching the concatenated text, which would match far too much.
					// Over matching is especially destructive inside an empty set expression, where it silently removes main form entries from the results.
					//
					// This only applies when the value arrived through a {reference} to another column, which is what $ifParts[3] records. A bare
					// numeric equals on this column keeps its existing meaning of "this element's own target entry id", because that is what the
					// quickfilter dropdowns emit for a linked column and reinterpreting it would change every saved view and screen that uses one.
					// Callers that have declared the number is a literal label rather than a key are left alone too, and fall through to the text search.
					} elseif ($altColumnFKTargets
						AND $fkSourceFormObject
						AND !isset($GLOBALS['formulize_linkedNumericValueIsLiteral'][trim($ifParts[0], '`')])) {
						$fkComparisons = array();
						$fkValue = intval($ifParts[1]);
						foreach ($altColumnFKTargets as $fkTargetHandle) {
							// this is a column identifier going in unquoted backticks, not a string literal, so it is validated against
							// a whitelist rather than escaped - the same rule formulize_tryDelegatedSearchWhere() applies to $tableAlias
							if (!formulizeDataHandler::validateSqlIdentifier($fkTargetHandle)) {
								continue;
							}
							// the alternate column can itself hold multiple values, in which case it stores a comma wrapped list rather than a single entry id
							$fkComparisons[] = "(source.`$fkTargetHandle` = $fkValue OR source.`$fkTargetHandle` LIKE '%,$fkValue,%')";
						}
						// correlate to the source form the same way the text searches below do, so that a linked element holding multiple values still matches
						$newWhereClause = " EXISTS (SELECT 1 FROM " . DBPRE . "formulize_" . $fkSourceFormObject->getVar('form_handle') . " AS source WHERE ($queryElement = source.entry_id OR $queryElement LIKE CONCAT('%,',source.entry_id,',%')) AND (" . implode(" OR ", $fkComparisons) . ")) ";
					} else {
						if (isset($GLOBALS['formulize_linkedNumericValueIsLiteral'][trim($ifParts[0], '`')])) {
							unset($GLOBALS['formulize_linkedNumericValueIsLiteral'][trim($ifParts[0], '`')]);
						}
						$linkedSourceHandle = $sourceMeta[1]; // the linked element's own source column. Kept aside because sourceMeta[1] can be replaced by alternate columns below, and we need to be able to fall back to this if none of those alternate columns turn out to be usable
						// need to check if an alternative value field has been defined for use in lists or data sets and search on that field *in addition* to the underlying data value
						if (formulize_altColumnsAreInEffect($formFieldFilterMap[$mappedForm][$element_id]['ele_value'][10] ?? null)) {
							$altSearchColumn = $formFieldFilterMap[$mappedForm][$element_id]['ele_value'][10]; // ele_value 10 is the alternate field to use for datasets and in lists
							// create an array of the fields that make up the combined total search space...this means we really shouldn't use = to search when there's an alternate field!
							// also setup subqueries for any linked alternate search columns
							// resolveLinkedAltSearchColumnsToSubquery will remove any linked alternate search columns from the list of columns to search, and return a subquery for them to use in the WHERE clause
							$altSearchColumns = array_filter(is_array($altSearchColumn) ? $altSearchColumn : array($altSearchColumn));
							$altSearchSubqueries = resolveLinkedAltSearchColumnsToSubquery($altSearchColumns);
							// the alternate columns are shown in place of the linked element's own source column when this element appears in lists, so they replace it as the search space too, rather than being added to it. Only replace if we have something to replace it with, so that a misconfigured alternate column list falls back to the source column, the same way the display code falls back to it
							if(!empty($altSearchColumns) OR !empty($altSearchSubqueries)) {
								$sourceMeta[1] = $altSearchColumns;
							}
						}
						$sourceFormObject = $form_handler->get($sourceMeta[0]);
						if ($ifParts[1] == "PERGROUPFILTER") {
							// invoke the per group filter that applies to the form that we are pointing to...if XOOPS is in effect (ie: we're not included directly in other code as per Formulize 1)
							global $xoopsDB;
							if ($xoopsDB) {
								$form_handler = xoops_getmodulehandler('forms', 'formulize');
								$otherpgfCount = count((array) $otherPerGroupFilterJoins) + 1;
								$otherPerGroupFilterWhereClause[] = $form_handler->getPerGroupFilterWhereClause($sourceMeta[0], "otherpgf" . $otherpgfCount);
								$tempOtherPGFJoin = " LEFT JOIN " . DBPRE . "formulize_" . $sourceFormObject->getVar('form_handle') . " AS otherpgf" . $otherpgfCount . " ON ";
								$tempOtherPGFJoin .= " otherpgf" . $otherpgfCount . ".entry_id IN (TRIM(',' FROM $queryElement)) ";
								$otherPerGroupFilterJoins[] = $tempOtherPGFJoin;
							}
							$newWhereClause = "1";
						} else {
							// Neal's suggestion:  use EXISTS...other forms of subquery using field IN subquery or subquery LIKE field,
							//  and a CONCAT in the subquery, failed in various conditions.  IN did not work with multiple selection boxes
							//  and LIKE did not work with search terms too general to return only one match in the source form.
							// Exists works in all cases.  :-)
							// when searching a linked box which presents multiple columns, concat the columns to search
							$altSearchSubqueriesImploded = implode(", ", $altSearchSubqueries);
							if (is_array($sourceMeta[1]) AND !empty($sourceMeta[1])) {
								$concatColumns = array();
								foreach (array_filter(convertElementIdsToElementHandles($sourceMeta[1], $sourceMeta[0])) as $concatColumn) { // filter out the empty values that come back for any element that no longer exists
									$concatColumns[] = "source.`$concatColumn`";
								}
								$concatColumns = array_merge($concatColumns, $altSearchSubqueries); // the subqueries come after the other columns in the CONCAT_WS
								if (empty($concatColumns)) {
									// none of the alternate columns still exist, so fall back to the linked element's own source column, the same way the display code falls back to it
									$concatColumns[] = $linkedSourceHandle ? "source.`$linkedSourceHandle`" : formulize_noSearchableColumn($element_id);
								}
								$search_column = "CONCAT_WS('', " . implode(", ", $concatColumns) . ")";
								$operator = formulize_substringSearchOperator($operator); // comparing the search term to all these columns concatenated together only makes sense as a substring match, but the user's negation, if any, has to survive that switch
								$quotes = "'";
								$likebits = "%";
							} elseif(!is_array($sourceMeta[1])) {
								// no alternate columns are in effect, so the linked element's own source column is the label, and it is the whole search space
								$search_column = $sourceMeta[1] ? "source.`" . $sourceMeta[1] . "`" : formulize_noSearchableColumn($element_id);
							} elseif(count($altSearchSubqueries) > 1) {
								// every alternate column was itself a linked element, so the search space is made up entirely of subqueries
								$search_column = "CONCAT_WS('', $altSearchSubqueriesImploded)";
								$operator = formulize_substringSearchOperator($operator); // as above, a substring match is the only thing that makes sense against the concatenated subqueries, and it has to keep the user's negation
								$quotes = "'";
								$likebits = "%";
							} elseif(count($altSearchSubqueries) == 1) {
								$search_column = $altSearchSubqueriesImploded;
							} else { // no valid alt columns and no linked element choice??
								throw new Exception("Linked element, id ". intval($element_id) . ", with no valid source element to display. This should never happen, but it could if the linked element is misconfigured.");
							}
							$queryElementMetaData = formulize_getElementMetaData($ifParts[0], true);
							$ele_value = unserialize($queryElementMetaData['ele_value']);
							$cleanSearchTerm = convertStringToUseSpecialCharsToMatchDB($ifParts[1]);
							// A negative search means no linked value matches, so look for the source entries that do match, and make sure the element isn't pointing at them.
							// ie: NOT EXISTS (... AND source.name LIKE '%Weapons%'). The other way around, EXISTS (... AND source.name NOT LIKE '%Weapons%'), finds an entry that has Weapons and
							// something else, and doesn't find an entry with nothing selected, because then there are no source entries to look at.
							// (NOT IN stays as it is. IN and NOT IN don't work on linked elements yet, and this code path isn't what's needed to make them work.)
							$linkedNegation = (formulize_operatorIsNegation($operator) AND trim($operator) !== 'NOT IN');
							$linkedExists = $linkedNegation ? " NOT EXISTS" : " EXISTS";
							if ($linkedNegation) {
								$operator = trim($operator) == 'NOT LIKE' ? " LIKE " : " = ";
							}
							// if any linked checkbox
							// or if any select type (which will necessarily be only linked ones since we're in a linked if statement from above), that supports multiple selections [1], and (number of rows is greater than 1 [0] or it is an autocomplete element [8])
							$sourceEntryIsSelected = "$queryElement = source.entry_id";
							if (elementTypeIsOrExtends($formFieldFilterMap[$mappedForm][$element_id]['ele_type'], 'checkboxLinked')
								OR (
									elementTypeIsOrExtends($formFieldFilterMap[$mappedForm][$element_id]['ele_type'], 'select')
									AND ($ele_value[0] > 1 OR $ele_value[8])
									AND $ele_value[1]
								)
							) {
								if (is_numeric($ifParts[1])) {
									// a numeric term on a multiple selection box is an entry id in the source form, so compare it against the source entry id instead of the label columns. Same as above, an excluding search has to stay excluding when the operator is forced
									$operator = formulize_operatorIsNegation($operator) ? " != " : " = ";
									$quotes = "";
									$likebits = "";
									$search_column = "source.`entry_id`";
								}
								$sourceEntryIsSelected = "($queryElement = source.entry_id OR $queryElement LIKE CONCAT('%,',source.entry_id,',%'))";
							}
							// Typed text is stored with its special characters encoded, ie: O'Brien is O&#039;Brien, and the term has been encoded the same way to match it. A derived value
							// is stored as it is, ie: Aoife O'Brien, so the source column can hold either, and the term is looked for both ways. (Not with IN and NOT IN, see above.)
							// ie: donor LIKE O'Brien becomes ... AND (source.`donors_name` LIKE '%O&#039;Brien%' OR source.`donors_name` LIKE '%O\'Brien%')
							$sourceValueMatches = $search_column . $operator . $quotes . $likebits . formulize_db_escape($cleanSearchTerm) . $likebits . $quotes;
							$searchTermAsTyped = htmlspecialchars_decode($cleanSearchTerm, ENT_QUOTES);
							if ($searchTermAsTyped !== $cleanSearchTerm AND trim($operator) !== 'IN' AND trim($operator) !== 'NOT IN') {
								$sourceValueMatches = "($sourceValueMatches OR " . $search_column . $operator . $quotes . $likebits . formulize_db_escape($searchTermAsTyped) . $likebits . $quotes . ")";
							}
							$newWhereClause = $linkedExists . " (SELECT 1 FROM " . DBPRE . "formulize_" . $sourceFormObject->getVar('form_handle') . " AS source WHERE $sourceEntryIsSelected AND $sourceValueMatches)";
						}
					}

					// HANDLE USERNAMES/FULLNAMES BOXES
				} elseif ($listtype = $formFieldFilterMap[$mappedForm][$element_id]['isnamelist'] and $ifParts[1] !== "") {
					if (!is_numeric($ifParts[1])) {
						// some values might have special chars in them, because that's how we handle some kinds of search terms, ie: values pulled from the URL by a { } term
						$preSearch = "SELECT uid FROM " . DBPRE . "users WHERE uname $operator $quotes$likebits" . formulize_db_escape(htmlspecialchars_decode($ifParts[1], ENT_QUOTES)) . "$likebits$quotes OR name $operator $quotes$likebits" . formulize_db_escape(htmlspecialchars_decode($ifParts[1], ENT_QUOTES)) . "$likebits$quotes ";  // search name and uname, since often name might be empty these days
					} else {
						$preSearch = "SELECT uid FROM " . DBPRE . "users WHERE uid $operator $quotes$likebits" . $ifParts[1] . "$likebits$quotes ";
					}
					$preSearchResult = $xoopsDB->query($preSearch);
					if ($xoopsDB->getRowsNum($preSearchResult) > 0) {
						$nameSearchStart = true;
						while ($preSearchArray = $xoopsDB->fetchArray($preSearchResult)) {
							if (!$nameSearchStart) {
								$newWhereClause .= "OR";
							} else {
								$newWhereClause = " (";
								$nameSearchStart = false;
							}
							if (formulize_elementAllowsMultipleSelections($element_id)) {
								$newWhereClause .= " (($queryElement LIKE '%*=+*:" . $preSearchArray['uid'] . "*=+*:%' OR $queryElement LIKE '%*=+*:" . $preSearchArray['uid'] . "') OR $queryElement = " . $preSearchArray['uid'] . ") "; // could this be further optimized to remove the = condition, and only use the LIKEs?  We need to check if a multiselection-capable box still uses the delimiter string when only one value is selected...I think it does.
							} else {
								$newWhereClause .= " $queryElement = " . $preSearchArray['uid'] . " ";
							}
						}
						if (!$nameSearchStart) {
							$newWhereClause .= ") ";
						}
					} else {
						$newWhereClause = "main.entry_id<0"; // no matches, so result set should be empty, so set a where clause that will return zero results
					}

					// HANDLE ELEMENT TYPES THAT IMPLEMENT THEIR OWN buildSearchWhereClause
				// $elementPrefix is the alias of the table this element actually lives in - "main", or "f0", "f1" and so on when
				// the element belongs to a connected form. Handlers that build a clause against a fixed column of their own
				// need it to name the right table, and $queryElement is already qualified with it for the ones that do not.
				} elseif ($delegatedWhereClause = formulize_tryDelegatedSearchWhere($formFieldFilterMap[$mappedForm][$element_id]['ele_type'], $ifParts[1], $operator, $quotes, $likebits, $fid, $elementPrefix, $queryElement)) {
					$newWhereClause = $delegatedWhereClause;
					// the other elements that build their own clause are about things stored elsewhere, there's no column of their own in the form to check for blanks
					$searchIncludesBlanks = ($searchIncludesBlanks AND (elementTypeIsOrExtends($formFieldFilterMap[$mappedForm][$element_id]['ele_type'], 'date') OR elementTypeIsOrExtends($formFieldFilterMap[$mappedForm][$element_id]['ele_type'], 'time')));

					// HANDLE IN / NOT IN ON A PLAIN ELEMENT
				} elseif (trim($operator) === 'IN' || trim($operator) === 'NOT IN') {
					// $ifParts[1] is already a safe, parenthesized list from prepareValueForInOperator.
					// Use it directly rather than the scalar search-term pipeline below, which would mangle the
					// list via prepareLiteralTextForDB and/or re-escape it (corrupting quoted string values).
					$newWhereClause = " $queryElement $operator " . $ifParts[1] . " ";

					// HANDLE LIKE AND NOT LIKE ON AN ELEMENT WITH UI TEXT, WHICH LOOK IN THE LABELS
				} elseif ((trim($operator) == "LIKE" or trim($operator) == "NOT LIKE") and $uiTextLikeComparison = formulize_uiTextLikeComparison(_getElementObject($element_id), $ifParts[1], $operator, $queryElement)) {
					$newWhereClause = $uiTextLikeComparison;

					// HANDLE ALL OTHER ELEMENT TYPES (not other box, not linked, not username/fullname list, not delegated)
				} else {
					// check if there's any conversion necessary from what the user typed into a special value that will work in the database
					$searchTerm = $ifParts[1];
					$searchTermToUse = "";
					$searchTerm = prepareLiteralTextForDB($element_id, $searchTerm, partialMatch: (trim($operator) == "LIKE" OR trim($operator) == "NOT LIKE"));
					if (trim($operator) == "LIKE" or trim($operator) == "NOT LIKE") {
						if (is_array($searchTerm) and !empty($searchTerm)) { // method has returned a list of complete values in the database that match the term, so we need to construct a series to match them. They're whole values, so exactly: 1 is not part of 10 just because the digit is in it
							$searchTermToUse = " (";
							$start = true;
							$wholeValueOperator = formulize_operatorIsNegation($operator) ? "!=" : "=";
							foreach ($searchTerm as $thisTerm) {
								if (!$start) {
									// a negative search is not any of these values, so it has to be not this one and not that one. Every value is not one or the other.
									$searchTermToUse .= formulize_operatorIsNegation($operator) ? " AND " : " OR ";
								}
								$searchTermToUse .= " $queryElement $wholeValueOperator '" . formulize_db_escape($thisTerm) . "' ";
								$start = false;
							}
							$searchTermToUse .= ") ";
						}
					}
					// default to the first element if we get multiple matches... multiple matches should only be happening when there's a partial match caused by the LIKE and NOT LIKE operators which would be caught above
					if (is_array($searchTerm)) {
						$searchTerm = $searchTerm[0];
					}

					// if we got a value to search for...
					if ($searchTerm !== false) {
						if ($searchTermToUse) { // set as an override value in certain cases above
							$newWhereClause = $searchTermToUse;
						} else {
							// for checkboxes when equals operator, look for matches within the prefix strings or with a prefix and then end of string
							// could extend to other multi value elements, but they might potentially have different formats
							// which is why the class should be extended to figure out this lookup... could be an evolution of the prepareLiteralTextForDB ??
							if($multiValueSearchMetadata = mustMatchOneOfMultiplePossibleValuesInElement($element_id, $operator)) {
								$useAndOr = $multiValueSearchMetadata['andOr'];
								$useOp = $multiValueSearchMetadata['operator'];
								$newWhereClause = "( $queryElement $useOp \"%*=+*:".formulize_db_escape(trim($searchTerm, "*=+*:"))."*=+*:%\" $useAndOr $queryElement $useOp \"%*=+*:".formulize_db_escape(trim($searchTerm, "*=+*:"))."\" )";
							} else {
								$newWhereClause = " $queryElement $operator $quotes$likebits" . formulize_db_escape($searchTerm) . "$likebits$quotes ";
							}
							// exclude 0 from searches for empty values (because we use lazy mode in MySQL we have to do this manually Argh!!)
							if ($searchTerm === '' AND (trim($operator) == "=" OR trim($operator) == "!=")) {
								$extraBoolean = trim($operator) == "=" ? 'AND' : 'OR';
								$regexYN = trim($operator) == "=" ? "NOT" : "";
								$newWhereClause = "( $newWhereClause $extraBoolean $queryElement $regexYN REGEXP '^[0\.]+$' )"; // must use REGEXP because = 0 matches blank not null cells in not strict mode! Ack!
							}
						}

						// impossible condition, since no values were found that match the user's states search terms (false must have been passed back from the prepareLiteralTextForDB method, or some other processing)
					} else {
						// except a negative search, where every entry is not the value that doesn't exist
						$newWhereClause = $searchIncludesBlanks ? "1=1" : "($queryElement = 1 AND $queryElement = 2)";
					}
				}

				// A blank value is not before or after anything. NULL takes care of itself, but '' comes before everything when it's compared as text. See formulize_operatorComparesOrder
				if (formulize_operatorComparesOrder($operator)) {
					$newWhereClause = "( $newWhereClause AND " . formulize_blankValueComparison(_getElementObject($element_id), $element_id, $queryElement, true) . " )";
				}

				// The comparison in a negative search isn't true when a field is NULL, so those entries are added here. All the ways of building the clause above end up here.
				// In brackets, so this isn't mistaken for a clause that ends in IS NULL, which means something else: a main form entry with no connected entry also matches (see $termMatchesMissingEntry)
				if ($searchIncludesBlanks) {
					$newWhereClause = "( $newWhereClause OR $queryElement IS NULL )";
				}
			}

			// terms in an empty set expression are collected separately, for rendering as a NOT EXISTS against the connected form they belong to.
			// They are only meaningful against a connected form, since a term on the main form has no set of entries to quantify over.
			// (That also excludes recursive relationships, where the connected form is the main form, and the terms cannot be told apart. Out of scope for now.)
			if ($expressionIsEmptySet) {
				if (!isset($mappedForm) OR $mappedForm == $fid OR !is_array($linkfids) OR !in_array($mappedForm, $linkfids)) {
					continue;
				}
				if (!isset($emptySetFiltersTemp[$mappedForm][$numSeachExps])) {
					$emptySetFiltersTemp[$mappedForm][$numSeachExps] = " $newWhereClause "; // don't add the local andor on the first term for a form
				} else {
					$emptySetFiltersTemp[$mappedForm][$numSeachExps] .= " " . $filterParts[0] . " $newWhereClause ";
				}
				$numIndivFilters++;
				continue;
			}

			if ($numIndivFilters > 0) {
				$whereClause .= $filterParts[0]; // apply local andor setting
			}

			$whereClause .= "(" . $newWhereClause;

			if (!isset($oneSideFiltersTemp[$mappedForm][strtolower(trim($filterParts[0]))][$numSeachExps])) {
				$oneSideFiltersTemp[$mappedForm][strtolower(trim($filterParts[0]))][$numSeachExps] = " $newWhereClause ";   // don't add the local andor on the first term for a form
			} else {
				$oneSideFiltersTemp[$mappedForm][strtolower(trim($filterParts[0]))][$numSeachExps] .= " " . $filterParts[0] . " $newWhereClause ";
			}

			// Would a main form entry with no connected entry at all satisfy this term? Only if the term is true when the column is NULL, which in practice means a bare "IS NULL" comparison.
			// Note the "= ''" half of a {BLANK} search does NOT qualify, since NULL = '' is NULL, not true. Only the "IS NULL" half of the pair does.
			// Read the clause we just generated rather than the operator, because several element types rewrite their own SQL above, and because the branches have been free to alter $operator by this point.
			$collapsedClause = strtoupper(preg_replace('/\s+/', ' ', trim($newWhereClause)));
			$termMatchesMissingEntry = (substr($collapsedClause, -7) === 'IS NULL'); // "IS NOT NULL" ends in "OT NULL", so it does not match

			// tally the terms per connected form, keeping the same grouping the oneSideFilters use, so we can reason about the booleans between them further down (only connected forms matter, the main form is never suppressed by a join)
			if (isset($mappedForm) AND $mappedForm != $fid AND is_array($linkfids) AND in_array($mappedForm, $linkfids)) {
				$localAndOr = strtolower(trim($filterParts[0]));
				if (!isset($missingEntryTermCounts[$mappedForm][$localAndOr][$numSeachExps])) {
					$missingEntryTermCounts[$mappedForm][$localAndOr][$numSeachExps] = array('total' => 0, 'matching' => 0);
				}
				$missingEntryTermCounts[$mappedForm][$localAndOr][$numSeachExps]['total']++;
				if ($termMatchesMissingEntry) {
					$missingEntryTermCounts[$mappedForm][$localAndOr][$numSeachExps]['matching']++;
				}
			}

			$whereClause .= ")";
			$numIndivFilters++;
		}

		if (!$expressionIsEmptySet) {
			if ($whereClause == "(") { // if no contents for the whereclause where generated...make a fake contents (should only happen if the only filter term passed in is a newest operator)
				$whereClause .= "main.entry_id>0";
			}
			$whereClause .= ")";
		}
		$numSeachExps++;
	}

	// sort out the one side filters that have been generated and cached per form, put the global and/or between the expressions produced by the distinct filter sets that were passed in
	// this allows two different filter sets that have local "or" booleans, to get concatenated correctly. OR filters in a single set: red or blue or apples or oranges. OR filters in two sets: (red or blue) AND (apples or oranges)
	$oneSideFilters = array();
	foreach ($oneSideFiltersTemp as $mappedForm => $oneSideParts) {
		foreach ($oneSideParts as $type => $expressions) {
			$oneSideFilters[$mappedForm][$type] = " ( ".implode(" ) $andor ( ", $expressions)." ) ";
		}
	}

	// Each empty set expression becomes its own clause, because each one describes a separate connected entry that must not exist.
	// Two of them on the same form are two different NOT EXISTS clauses, not one clause with both sets of conditions in it.
	$emptySetFilters = array();
	foreach ($emptySetFiltersTemp as $mappedForm => $expressions) {
		foreach ($expressions as $thisExpression) {
			$emptySetFilters[$mappedForm][] = " ( $thisExpression ) ";
		}
	}

	$fundamentalFilterForms = array(); // forms that have fundamental filters applied to them. Those filters are not parsed by the loop above, so we can't tell if they are blank searches or not
	if (count((array) $fundamental_filters) > 0) {
		// parse the fundamental filters
		// apply to the whereClause
		// apply relevant terms to the oneSideFilters
		// FUNDAMENTAL PROBLEM HERE IF THERE ARE FUNDAMENTAL FILTERS ON A LINKED FORM THAT IS LINKED MULTIPLE TIMES IN THE RELATIONSHIP TO THE MAIN FORM
		// THAT WILL NOT WORK!! RELATIONSHIP WOULD NEED TO BE CONSTRUCTED WITH ONLY A SINGLE LINK SO THERE IS A SINGLE ALIAS FOR THE LINKED FORM.
		$aliasMap = array($fid => 'main');
		foreach ($linkfids as $id => $linkfid) {
			$aliasMap[$linkfid] = 'f' . array_search($linkfid, $linkfids);
		}
		list($conditionsfilter, $conditionsfilter_oom, $parentFormFrom) = buildConditionsFilterSQL($fundamental_filters, $aliasMap);
		// first item coming back is the 'and' filters, grouped by form id, with the 0 key set as the entire string together
		// second item is the 'or' filters, organized same way
		// third item is the from statement for including a dynamic reference (curly bracket form) - but we don't need that because the extraction layer query will already join to everything
		$whereClause .= " " . $conditionsfilter[0] . " " . $conditionsfilter_oom[0] . " ";
		unset($conditionsfilter[0]);
		unset($conditionsfilter_oom[0]);
		// loop through individual filters and assign them to the oneSideFilters arrays
		foreach ($conditionsfilter as $form_id => $theseFilters) {
			$fundamentalFilterForms[$form_id] = true;
			foreach ($theseFilters as $thisFilter) {
				if(!isset($oneSideFilters[$form_id])) {
					$oneSideFilters[$form_id] = array('and'=>'');
				}
				$oneSideFilters[$form_id]['and'] .= $oneSideFilters[$form_id]['and'] ? " and ( $thisFilter ) " : " ( $thisFilter ) ";
			}
		}
		// The "any of" set is one set, whichever forms its terms are on. When they're on the main form and one connected form, the whole set goes with the
		// connected form, so a main entry qualifies through a connected entry where one of the terms holds, on that entry or on the main entry it belongs to.
		// That's what the WHERE clause does, row by row, when the list has only that connected form. The connected form's EXISTS, and the query for its
		// entries, both have the main form in them, so its terms can be read there. Split by form, the queries that use the parts AND them together.
		// ie: email = {BLANK} or collections NOT LIKE ns, on donors and artifacts, goes on artifacts as ( ( main.`donors_email` ... ) or ( f1.`artifacts_collections` ... ) )
		// (A set with terms on two or more connected forms would need an EXISTS for each of them inside the set. It's split by form, as before.)
		$oomForms = is_array($conditionsfilter_oom) ? array_keys($conditionsfilter_oom) : array(); // nothing comes back if a { } term can't be resolved
		$connectedOomForms = array_values(array_diff($oomForms, array($fid)));
		if (count($oomForms) == 2 AND count($connectedOomForms) == 1) {
			$conditionsfilter_oom = array($connectedOomForms[0] => array_merge(...array_values($conditionsfilter_oom)));
		}
		foreach ($oomForms as $form_id) {
			$fundamentalFilterForms[$form_id] = true;
		}
		foreach ($conditionsfilter_oom as $form_id => $theseFilters) {
			$basicOneSideFilter = ''; // this form's terms, not the ones of the form before it
			foreach ($theseFilters as $thisFilter) {
				$basicOneSideFilter .= $basicOneSideFilter ? " or ( $thisFilter ) " : " ( $thisFilter ) ";
			}
			if (isset($oneSideFilters[$form_id]) AND isset($oneSideFilters[$form_id]['or'])) {
				$oneSideFilters[$form_id]['or'] .= " AND ( $basicOneSideFilter ) ";
			} else {
				if(!isset($oneSideFilters[$form_id])) {
					$oneSideFilters[$form_id] = array('or'=>'');
				}
				$oneSideFilters[$form_id]['or'] = " ( $basicOneSideFilter ) ";
			}
		}
	}

	if ($mainFormSQL) {
		// in the where clause for the entries, and with the main form's filters for the count
		$whereClause .= " AND ( $mainFormSQL ) ";
		if(!isset($oneSideFilters[$fid])) {
			$oneSideFilters[$fid] = array('and'=>'');
		}
		$oneSideFilters[$fid]['and'] = !empty($oneSideFilters[$fid]['and']) ? $oneSideFilters[$fid]['and'] . " and ( $mainFormSQL ) " : " ( $mainFormSQL ) ";
	}

	// Identify the connected forms that are being searched in a way that a main form entry with no connected entry at all would satisfy.
	// Those entries have to be included in the results, but they only survive the query if the join to the connected form is left open, so the caller needs to know about them.
	// Work through the same boolean structure the filters themselves are assembled in: terms inside one search expression are joined by the local and/or, the search expressions are joined by the global and/or, and then the whole lot for a form gets AND'd together by the code that consumes the oneSideFilters.
	// Where the global and/or is "or" this is stricter than the where clause actually is, because the where clause ORs the search expressions together while the oneSideFilters AND the local and/or groups. That divergence is longstanding (see the note above about OR filters spread across forms) and being stricter here just means we leave those queries alone.
	$globalAndOr = strtolower(trim($andor));
	$missingEntrySatisfiesSearch = array();
	foreach ($missingEntryTermCounts as $thisForm => $localAndOrGroups) {
		if (isset($fundamentalFilterForms[$thisForm])) {
			continue; // fundamental filters on this form were never examined term by term, so we can't say what a missing entry would do to them
		}
		$formIsSatisfied = true;
		foreach ($localAndOrGroups as $localAndOr => $searchExpressions) {
			$groupIsSatisfied = ($globalAndOr == 'or') ? false : true;
			foreach ($searchExpressions as $counts) {
				$expressionIsSatisfied = ($localAndOr == 'or')
					? ($counts['matching'] > 0)                     // any one term being satisfied is enough
					: ($counts['matching'] == $counts['total']);    // every term has to be satisfied
				$groupIsSatisfied = ($globalAndOr == 'or')
					? ($groupIsSatisfied OR $expressionIsSatisfied)
					: ($groupIsSatisfied AND $expressionIsSatisfied);
			}
			$formIsSatisfied = ($formIsSatisfied AND $groupIsSatisfied); // brackets matter, AND binds looser than = does
		}
		if ($formIsSatisfied) {
			$missingEntrySatisfiesSearch[$thisForm] = true;
		}
	}

	// Note we deliberately do NOT add the forms carrying empty set expressions to $missingEntrySatisfiesSearch. They do need the join left
	// open, but that flag also widens the positive EXISTS clause with an "OR NOT EXISTS(join)", and applying that here would let a main form
	// entry with nothing connected to it satisfy the positive half of the search as well. The caller keys the join type off the empty set
	// filters themselves instead, which gets the open join without touching what the positive terms mean.

	$otherPerGroupFilterJoins = !empty($otherPerGroupFilterJoins) ? implode(" ", $otherPerGroupFilterJoins) : "";
	$otherPerGroupFilterWhereClause = !empty($otherPerGroupFilterWhereClause) ? implode(" ", $otherPerGroupFilterWhereClause) : "";
	return array(0 => $formFieldFilterMap, 1 => $whereClause, 2 => $orderByClause, 3 => $oneSideFilters, 4 => $otherPerGroupFilterJoins, 5 => $otherPerGroupFilterWhereClause, 6 => $missingEntrySatisfiesSearch, 7 => $emptySetFilters);
}

/**
 * Is a search operator a negation, ie: is the user asking for the entries that do NOT match their term?
 * Operators reach the filter code with and without surrounding whitespace, and in mixed case, depending on where in the pipeline they came from, so normalize before comparing.
 * @param string $operator The operator to examine
 * @return bool True if the operator excludes matches, false if it includes them
 */
function formulize_operatorIsNegation($operator) {
	$operator = strtoupper(trim($operator));
	return in_array($operator, array('!=', '<>', 'NOT', 'NOT LIKE', 'NOT IN', 'IS NOT NULL'), true);
}

/**
 * Check if a search is a negative one that should also find entries with nothing in the field, ie: !Emilie is everything except Emilie, and a blank field isn't Emilie.
 * SQL doesn't do that on its own, because a comparison with NULL isn't true. A search for things that aren't blank, ie: !{BLANK}, has no term, and is not one of these.
 *
 * @param string $operator The operator of the search
 * @param string $term The term of the search
 * @return bool True if entries with NULL in the field should be included
 */
function formulize_negativeSearchIncludesBlanks($operator, $term) {
	return (formulize_operatorIsNegation($operator) AND strtoupper(trim($operator)) !== 'IS NOT NULL' AND $term !== '');
}

/**
 * Return the operator to use when a search has to degrade to a substring match.
 * This happens when the search space is several columns concatenated together: a linked element that displays more than one column from its source form, or that has alternate search columns. The user is searching for the contents of one of those columns, so an exact comparison against the concatenation of all of them would never match, and the comparison has to become a substring match instead.
 * The negation has to be carried across when that happens. If it is not, an excluding search silently turns into an including one, and comes back with precisely the entries the user asked to leave out.
 * IN and NOT IN are deliberately both returned as a positive LIKE. Their search term is a parenthesized list of values rather than a single value, so it cannot match anything sensible once it is dropped into a LIKE pattern, in either direction. Leaving them positive means such a search matches nothing, which is the safe failure - the same reasoning as formulize_noSearchableColumn - whereas a NOT LIKE against the text of the list would match every entry in the form, and list screens might run destructive bulk actions on whatever is in the result set.
 * @param string $operator The operator the user's search arrived with
 * @return string ' LIKE ' or ' NOT LIKE ', spaced so it can be concatenated directly into the query
 */
function formulize_substringSearchOperator($operator) {
	$normalizedOperator = strtoupper(trim($operator));
	if ($normalizedOperator === 'IN' OR $normalizedOperator === 'NOT IN') {
		return ' LIKE ';
	}
	return formulize_operatorIsNegation($normalizedOperator) ? ' NOT LIKE ' : ' LIKE ';
}

/**
 * Return an expression to search in, for a linked element that has turned out to have no searchable column at all.
 * That means the element is misconfigured - every alternate column it names has been deleted, and its own source column is missing from its link metadata - so there is nothing in the database to compare the user's search term against.
 * We return an empty string literal, so the comparison in the enclosing EXISTS clause is false and the search matches nothing.
 * Matching nothing is the safe failure here. Ignoring the search instead would hand back every entry in the form, presented to the user as if it were a filtered result, and list screens have destructive bulk actions on whatever is in the result set.
 * A literal is used rather than a "no rows" condition on the main table, because it stays inside the EXISTS subquery and so cannot interact with the AND/OR grouping of the other search terms, or with the table aliases in a framework query.
 * The search silently returning zero rows is indistinguishable from a legitimate no-match as far as the user is concerned, so the log entry is the only signal an admin gets that the element needs repairing.
 * @param int $element_id The id of the misconfigured element, for the log entry
 * @return string An SQL expression to use in place of the column to search
 */
function formulize_noSearchableColumn($element_id) {
	static $alreadyLogged = array(); // a single pageload can put the same element through here once per search term, and the message is the same every time
	if (!isset($alreadyLogged[$element_id])) {
		$alreadyLogged[$element_id] = true;
		$message = 'Linked element has no searchable column - its alternate columns no longer exist and its own source element is missing from its link settings. Searches on this element will not match anything until it is repaired.';
		$logData = array(
			'formulize_event' => 'element-has-no-searchable-column',
			'element_id' => $element_id,
			'additional_info' => $message
		);
		// the element object is served from _getElementObject's cache here, so this is cheap
		if ($element = _getElementObject($element_id)) {
			$logData['form_id'] = $element->getVar('id_form');
		}
		writeToFormulizeLog($logData);
		// also written to the PHP error log, because the Formulize log is a per site preference that can be switched off, and this is the only signal that the element is broken
		error_log("Formulize error: element $element_id".(isset($logData['form_id']) ? " (form ".$logData['form_id'].")" : "").". $message");
	}
	return "''";
}

/**
 * Resolve an element (id or handle) to its own handle and, if it is a linked element with somewhere valid to point,
 * the form and element it points at - using the bulk element metadata cache (formulize_getElementMetaData(), via
 * formulize_isLinkedElement()) rather than a fresh per-element query.
 *
 * This is the operation resolveLinkedAltSearchColumnsToSubquery() and formulize_altColumnFKTargetsForSearch() both need,
 * for two different roles (an alternate display column, and the column a search value was borrowed from) that turn out
 * to be the same question: is this element linked, and if so where. Sharing it means the bulk cache seeded once per
 * form in dataExtraction() actually gets used here too, instead of each caller re-fetching the same element by hand.
 *
 * @param mixed $elementIdOrHandle An element id or handle
 * @return array|false ['handle' => this element's own ele_handle, 'sourceFormId' => int, 'sourceElementHandle' => string],
 *   or false when the element does not exist, is not linked, or is a snapshot (which holds its label as literal text
 *   in its own column, not a foreign key, so there is nothing to resolve)
 */
function formulize_resolveLinkedElementCached($elementIdOrHandle) {
	$isHandle = !is_numeric($elementIdOrHandle);
	$metadata = formulize_getElementMetaData($elementIdOrHandle, $isHandle);
	if (empty($metadata)) {
		return false;
	}
	// formulize_isLinkedElement() already excludes snapshots (which store their label as literal text, not a foreign
	// key) and returns the unserialized ele_value on success, whose [2] slot is "sourceFormId#*=:*sourceElementHandle".
	if (!$linkedEleValue = formulize_isLinkedElement($elementIdOrHandle)) {
		return false;
	}
	list($sourceFormId, $sourceElementHandle) = formulize_linkedSourceParts($linkedEleValue[2]);
	if (!$sourceFormId OR !$sourceElementHandle) {
		return false;
	}
	return array('handle' => $metadata['ele_handle'], 'sourceFormId' => intval($sourceFormId), 'sourceElementHandle' => $sourceElementHandle);
}

/**
 * Check for alternate search columns that are themselves linked elements, remove them from the list and return subqueries for them to use in the WHERE clause
 * The alternate search columns are elements in the source form of the linked element being searched, ie: the form that is aliased as "source" in the EXISTS clause that the subqueries returned here are embedded in, so that is what the subqueries correlate against
 * @param array $altSearchColumns The list of alternate search columns to check for linked forms, passed by reference so that linked columns can be removed from the list
 * @return array An array of subqueries for the linked alternate search columns
 */
function resolveLinkedAltSearchColumnsToSubquery(&$altSearchColumns) {
	static $sqNum = 0;
	$subqueries = array();
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	foreach ($altSearchColumns as $idx => $altSearchColumn) {
		// does the alt search column exist, is it a linked element pointing elsewhere, and is it not a snapshot (which
		// holds its label as literal text in its own column instead of an entry id)? If any of that is not true, it is
		// searched directly as a column, so leave it in the list.
		if(!$resolved = formulize_resolveLinkedElementCached($altSearchColumn)) {
			continue;
		}
		if(!$formObject = $form_handler->get($resolved['sourceFormId'])) {
			throw new Exception("Could not find source form for linked alternate search column ".htmlspecialchars(strip_tags((string) $altSearchColumn)));
		}
		unset($altSearchColumns[$idx]); // remove the linked column from the list of columns to search, since we are using a subquery for it
		$sqNum++;
		$sourceFormHandle = $formObject->getVar('form_handle');
		// prepare a subquery to look up the value that the linked alternate search column is pointing to, correlating on the "source" alias of the enclosing EXISTS clause, since the alt search column is a column in that form
		$subqueries[] = "(SELECT source$sqNum.`" . $resolved['sourceElementHandle'] . "` FROM " . DBPRE . "formulize_" . $sourceFormHandle . " AS source$sqNum WHERE source$sqNum.entry_id = source.`" . $resolved['handle'] . "`)";
	}
	return $subqueries;
}

/**
 * Pull any EMPTYSET conditions out of a screen's fundamental filters and turn them into ordinary filter expressions.
 *
 * The conditions UI has no way to say "no connected entry matches this", so the intent is written into the condition's term as an
 * EMPTYSET: prefix, which is the same vocabulary the list search boxes use. Translating it here, as the filters are unpacked, means
 * everything downstream sees a normal search expression carrying the "none" quantifier in its third slot, and nothing else has to know
 * these conditions came from the admin UI rather than from a search box.
 *
 * The point of doing it this way rather than teaching buildConditionsFilterSQL about empty sets is that these conditions then go through
 * exactly the same term building as every other search, so linked elements, foreign key references, encrypted fields and everything else
 * behave identically. The trade is that they give up the extra vocabulary buildConditionsFilterSQL supports, notably curly bracket
 * references to another form, and {BLANK}. A term that cannot be resolved is dropped, and a group left with no terms is never created,
 * which is what we want: an empty set of conditions would mean "no connected entry at all", a completely different search.
 *
 * A term is one value, the same as it is for every other condition. Several conditions in one empty set are written as several rows
 * sharing a group key (EMPTYSET1: on each of them), not as a compound term on a single row.
 *
 * @param array $fundamental_filters The screen's conditions: parallel arrays of element ids, operators, terms and types
 * @param array $filter The filter expressions parsed so far, which any extracted conditions are appended to
 * @return array The fundamental filters with the extracted conditions removed, and the filter expressions with them added
 */
function formulize_extractEmptySetConditions($fundamental_filters, $filter) {

	if (!isset($fundamental_filters[0]) OR !is_array($fundamental_filters[0]) OR empty($fundamental_filters[0])) {
		return array($fundamental_filters, $filter);
	}

	$emptySetTerms = array(); // keyed by the group key from the prefix, so that EMPTYSET1: and EMPTYSET2: stay separate sets
	$emptySetIndexes = array(); // indexes of the rows pulled out below, so they can be dropped from the remaining filters afterward
	$sawEmptySetCondition = false;

	foreach ($fundamental_filters[0] as $i => $conditionElementId) {

		// normalize this row's operator and type now, so a gap in a ragged fundamental_filters array can't produce an undefined
		// index later - whether or not this row turns out to be an empty set.
		$fundamental_filters[1][$i] = isset($fundamental_filters[1][$i]) ? $fundamental_filters[1][$i] : "=";
		$term = isset($fundamental_filters[2][$i]) ? $fundamental_filters[2][$i] : "";
		$fundamental_filters[3][$i] = isset($fundamental_filters[3][$i]) ? $fundamental_filters[3][$i] : "all";

		$groupPrefix = formulize_extractSearchGroupPrefix($term);
		if ($groupPrefix['group'] !== 'emptyset') {
			continue;
		}

		// this row is an empty set whatever happens to its term below. Note it now, so that a term we end up dropping still gets taken
		// out of the fundamental filters - left behind, the prefix would be read as part of a literal search value and match nothing.
		$emptySetIndexes[] = $i;
		$sawEmptySetCondition = true;

		// resolve a reference to another column's search box. This also reports which column the value came from, which the
		// extraction layer uses to tell which of a linked element's alternate columns a numeric term is a foreign key for.
		$provenanceHandle = null;
		$value = convertDynamicFilterTerms($groupPrefix['term'], $provenanceHandle);
		$value = formulize_unwrapSearchBoxValue($value); // a borrowed value arrives however the search box was holding it

		// Anything still carrying { } did not resolve to a value we can search on. That covers a reference to a column with no search on
		// it, and it covers a compound term like "{a} AND {b} AND apples", which is not something a condition can express - several
		// conditions in one empty set are written as several rows sharing a group key. Drop the term rather than search for it literally,
		// which would silently match nothing. A term that never mentioned a reference at all, like a plain "apples", passes through here.
		if ($value === "" OR preg_match('/\{[^}]*\}/', $value)) {
			continue;
		}

		// a search box can carry its own operator on the front of the value. The condition author chose the operator for this row, and the
		// reference is only there to supply which value to look for, so strip the sigil off rather than letting it override the condition.
		if ($valueOperator = extractOperatorFromString($value)) {
			$value = substr($value, strlen($valueOperator));
			if ($value === "") {
				continue;
			}
		}

		$operator = ($fundamental_filters[1][$i] == 'NOT') ? '!=' : $fundamental_filters[1][$i]; // the same conversion buildConditionsFilterSQL makes, to avoid a syntax error

		$thisTerm = $conditionElementId . "/**/" . $value . "/**/" . $operator;
		if ($provenanceHandle) {
			$thisTerm .= "/**/" . $provenanceHandle;
		}
		$emptySetTerms[$groupPrefix['key']][] = $thisTerm;
	}

	if (!$sawEmptySetCondition) {
		return array($fundamental_filters, $filter); // nothing to translate, so hand the conditions back exactly as they arrived
	}

	foreach ($emptySetTerms as $theseTerms) {
		$filter[] = array(0 => 'and', 1 => implode("][", $theseTerms), 2 => 'none'); // every condition in one set has to be true of the same connected entry
	}

	// drop the rows pulled out above, keeping the four parallel arrays in step with each other
	$dropIndexes = array_flip($emptySetIndexes);
	$remaining = array();
	foreach (array(0, 1, 2, 3) as $col) {
		$remaining[$col] = array_values(array_diff_key($fundamental_filters[$col], $dropIndexes));
	}

	// a set of parallel arrays that are all empty still counts as four elements, so hand back a genuinely empty array when nothing is left,
	// otherwise the caller's count() check would send buildConditionsFilterSQL a filter with nothing in it
	$fundamental_filters = empty($remaining[0]) ? array() : $remaining;

	return array($fundamental_filters, $filter);
}

/**
 * Work out whether a search term is a foreign key held in one of a linked element's alternate display columns.
 *
 * A linked element that shows alternate columns is normally searched by concatenating those columns and matching a substring, because the
 * user is searching the readable text they can see. But when the term is a number and the operator is =, and one or more of the alternate
 * columns is itself a linked element, the number is an entry id in whatever form those alternate columns point at, and it should be compared
 * to them directly. Substring matching a number against concatenated text matches far too much, and inside an empty set expression that
 * silently drops main form entries out of the results, which is the worst direction for it to be wrong in.
 *
 * This is deliberately limited to values that arrived through a {reference} to another column, which is what the fourth part of the filter term
 * records. A bare numeric equals typed against this column, or selected from its own quickfilter dropdown, keeps its existing meaning of "this
 * element's own target entry id" - the quickfilter dropdowns emit exactly that for a linked column, so widening the rule would silently change
 * every saved view and screen that has one. The reference tells us the number was chosen somewhere else and is not about this column's own target.
 *
 * Where the referencing column is a linked element pointing at the same form as one of the alternate columns, the ambiguity disappears completely:
 * that is the column the number is for. Otherwise every linked alternate column is a candidate and they are compared as a set, which can collide
 * if two of them point at forms that both happen to have an entry with this id.
 *
 * Elements holding multiple values are fine here. They store a comma wrapped list rather than a single entry id, and the caller correlates and
 * compares in the form that matches either shape.
 *
 * @param array $elementFilterMapEntry This element's entry in the form field filter map, which carries its type and its ele_value
 * @param array $ifParts The parts of the filter term: handle, value, operator, and the column a dynamic reference resolved the value from
 * @param string $operator The normalized operator for this term
 * @return array The handles of the alternate columns to compare the number to. Empty when this rule does not apply.
 */
function formulize_altColumnFKTargetsForSearch($elementFilterMapEntry, $ifParts, $operator) {

	// LIKE counts as well as =, because the quickfilter dropdowns leave the operator off for an element that holds multiple values, so a term
	// borrowed from one of those arrives here as a bare number. A number that came out of a linked column's dropdown is an entry id either way.
	// Negations are excluded, since "not this key" is a different question from the one this rule answers.
	$normalizedOperator = trim($operator);
	if (!isset($ifParts[1]) OR !is_numeric($ifParts[1]) OR ($normalizedOperator != '=' AND $normalizedOperator != 'LIKE')) {
		return array();
	}

	// only values pulled out of another column's search box get reinterpreted, so that existing searches on this column are untouched
	if (empty($ifParts[3])) {
		return array();
	}

	$ele_value = isset($elementFilterMapEntry['ele_value']) ? $elementFilterMapEntry['ele_value'] : null;
	if (!is_array($ele_value) OR !formulize_altColumnsAreInEffect($ele_value[10] ?? null)) {
		return array();
	}

	// which of the alternate columns are linked elements, and what form does each of them point at? (snapshot alt
	// columns, which hold literal label text rather than a foreign key, are excluded inside the helper itself.)
	$candidates = array();
	foreach (array_filter(is_array($ele_value[10]) ? $ele_value[10] : array($ele_value[10])) as $altSearchColumn) {
		if ($resolved = formulize_resolveLinkedElementCached($altSearchColumn)) {
			$candidates[] = $resolved;
		}
	}
	if (!$candidates) {
		return array();
	}

	// if the value came out of another column's search box, and that column points at the same form as exactly one of the candidates, that is the one
	if (!empty($ifParts[3]) AND $provenanceResolved = formulize_resolveLinkedElementCached($ifParts[3])) {
		$provenanceMatches = array_filter($candidates, function($candidate) use ($provenanceResolved) {
			return $candidate['sourceFormId'] == $provenanceResolved['sourceFormId'];
		});
		if (count($provenanceMatches) == 1) {
			return array_column($provenanceMatches, 'handle');
		}
	}

	return array_column($candidates, 'handle');
}

// A SEARCH TERM OF {element_handle} IS A REFERENCE TO ANOTHER COLUMN IN THIS SAME QUERY, RATHER THAN A LITERAL VALUE TO COMPARE AGAINST
// ie: typing >{attendance_buyers} in the search box for the attendance_sellers column means "more sellers than buyers" in each entry.
// Returns the alias, form id and SQL fragment naming that column, or false when the term is not a reference to an element that is part of this query.
// Note that { } terms are matched against $_POST and $_GET first, upstream in convertDynamicFilterTerms, so a request value always wins over a column of the same name.
function formulize_resolveDynamicColumnReference($term, $fid, $linkfids)
{
	$term = trim((string) $term);
	if (substr($term, 0, 1) !== "{" or substr($term, -1) !== "}") {
		return false;
	}
	// element handles are sanitized when they are created, so sanitizing again here cannot alter a handle that names a real element, but it does guarantee nothing else can reach the SQL below
	$handle = FormulizeObject::sanitize_handle_name(substr($term, 1, -1));
	if ($handle === "") {
		return false;
	}
	$metaData = formulize_getElementMetaData($handle, true);
	if (!$metaData or !isset($metaData['id_form'])) {
		return false;
	}
	// the alias is derived the same way prepareElementMetaData derives it for the column being searched.
	// An element whose form is not part of this query has no column here to compare against, and is reported with a false alias
	// rather than as "not a reference at all", so the caller drops the term instead of searching for the literal braces text.
	if ($metaData['id_form'] == $fid) {
		$alias = "main";
	} elseif (is_array($linkfids) and ($linkKey = array_search($metaData['id_form'], $linkfids)) !== false) {
		$alias = "f" . $linkKey;
	} else {
		$alias = false;
	}
	// use the handle as it is stored, rather than what the caller typed, so the authoritative spelling is what lands in the SQL
	$column = "$alias.`" . $metaData['ele_handle'] . "`";
	return array(
		'alias' => $alias,
		'formId' => $metaData['id_form'],
		'handle' => $metaData['ele_handle'],
		'sql' => $alias === false ? "" : ($metaData['ele_encrypt'] ? "AES_DECRYPT($column, " . formulize_aesKeySQL() . ")" : $column)
	);
}

// THIS FUNCTION TAKES INPUTS ABOUT AND ELEMENT, AND RETURNS A SET OF INFORMATION THAT IS NECESSARY WHEN BUILDING VARIOUS PARTS OF THE WHERE CLAUSE
function prepareElementMetaData($frid, $fid, $linkfids, $ifPartsZero, $formFieldFilterMap)
{
	// first convert any handles to element Handles, and/or get the element id if necessary...element id is necessary for creating the formfieldfiltermap, since that function was written the first time we tried to do this, when there were no element handles in the mix
	if ($frid and !is_numeric($ifPartsZero)) {
		$element_id = formulize_getIdFromElementHandle($ifPartsZero);
	} elseif (is_numeric($ifPartsZero)) { // using a numeric element id
		$element_id = $ifPartsZero;
		$ifPartsZero = formulize_getElementHandleFromID($ifPartsZero);
	} else { // no framework, element handle being used...so we have to derive the element id
		$element_id = formulize_getIDFromElementHandle($ifPartsZero);
	}

	// identify the form that the element is associated with and put it in the map
	list($formFieldFilterMap, $mappedForm) = formulize_mapFormFieldFilter($element_id, $formFieldFilterMap);
	/*print "map: <br>";
		 print_r($formFieldFilterMap);
		 print "<br>Mappedform: $mappedForm<br>";
		 print "<br>fid: $fid";*/
	$elementPrefix = $mappedForm == $fid ? "main" : "f" . array_search($mappedForm, $linkfids); // can be multiple instances of a prefix for the same form!! Then what?!

	// check if its encrypted or not, and setup the proper field reference
	$queryElementMetaData = formulize_getElementMetaData($ifPartsZero, true);

	// add ` ` around ifParts[0]...
	$ifPartsZero = "`" . $ifPartsZero . "`";

	if ($queryElementMetaData['ele_encrypt']) {
		$queryElement = "AES_DECRYPT($elementPrefix." . $ifPartsZero . ", " . formulize_aesKeySQL() . ")";
	} else {
		$queryElement = "$elementPrefix." . $ifPartsZero;
	}

	// return in this order:  $ifParts[0], $formFieldFilterMap, $mappedForm, $element_id, $elementPrefix, $queryElement
	$to_return = array();
	$to_return[] = $ifPartsZero;
	$to_return[] = $formFieldFilterMap;
	$to_return[] = $mappedForm;
	$to_return[] = $element_id;
	$to_return[] = $elementPrefix;
	$to_return[] = $queryElement;
	return $to_return;
}

// THIS FUNCTION TAKES AN ELEMENT AND COMPILES THE FORM, ELEMENT MAP, NECESSARY FOR KNOWING ALL WE NEED TO KNOW ABOUT THE ELEMENT
// needs work...?  if we can pass in the element_id, it should be OK
function formulize_mapFormFieldFilter($element_id, $formFieldFilterMap)
{
	global $xoopsDB;
	$foundForm = false;
	foreach ($formFieldFilterMap as $fid => $formData) { // check if the element has already been mapped and if so, what is the form
		if (isset($formData[$element_id])) {
			$foundForm = $fid;
		}
	}
	if (!$foundForm) {
		//$sql = "SELECT id_form, ele_value, ele_type FROM " . DBPRE . "formulize WHERE ele_id = " . intval($element_id);
		//$res = $xoopsDB->query($sql);
		//$array = $xoopsDB->fetchArray($res);
		$array = formulize_getElementMetaData($element_id);
		$ele_value = $array['ele_value']; // raw value
		if (strstr($array['ele_value'], "#*=:*")) {
			$ele_value = unserialize($array['ele_value']); // in this case we know we need to unserialize
			$formFieldFilterMap[$array['id_form']][$element_id]['islinked'] = (!isset($ele_value['snapshot']) or !$ele_value['snapshot']) ? formulize_linkedSourceParts($ele_value[2]) : false; // put an array of the source form id and source handle into the "islinked" flag
		} else {
			$formFieldFilterMap[$array['id_form']][$element_id]['islinked'] = false;
		}
		if ((anyRadioElementType($array['ele_type']) OR anyCheckboxElementType($array['ele_type']) OR anySelectElementType($array['ele_type'])) AND strstr($array['ele_value'], "{OTHER|")) {
			$formFieldFilterMap[$array['id_form']][$element_id]['hasother'] = true;
		} else {
			$formFieldFilterMap[$array['id_form']][$element_id]['hasother'] = false;
		}
		if (anySelectElementType($array['ele_type']) and (strstr($array['ele_value'], "{FULLNAMES}") or strstr($array['ele_value'], "{USERNAMES}"))) {
			$formFieldFilterMap[$array['id_form']][$element_id]['isnamelist'] = strstr($array['ele_value'], "{FULLNAMES}") ? "{FULLNAMES}" : "{USERNAMES}";
		} else {
			$formFieldFilterMap[$array['id_form']][$element_id]['isnamelist'] = false;
		}
		$foundForm = $array['id_form'];
		$formFieldFilterMap[$array['id_form']][$element_id]['ele_value'] = $ele_value; // just to be on the safe side, send the entire ele_value as well in case we need something from it -- but it will only be unserialized in the case of a linked element!
		$formFieldFilterMap[$array['id_form']][$element_id]['ele_type'] = $array['ele_type'];
		$formFieldFilterMap[$array['id_form']][$element_id]['ele_uitext'] = unserialize($array['ele_uitext']);
		$formFieldFilterMap[$array['id_form']][$element_id]['ele_uitextshow'] = $array['ele_uitextshow'];
	}
	return array(0 => $formFieldFilterMap, 1 => $foundForm);
}

// THIS FUNCTION TAKES A HANDLE AND RETURNS THE ELEMENT HANDLE THAT CORRESPONDS
function formulize_getIdFromElementHandle($handle)
{
	static $cachedIds = array();
	if (!isset($cachedIds[$handle])) {
		$array = formulize_getElementMetaData($handle, true);
		$cachedIds[$handle] = $array['ele_id'];
	}
	return isset($cachedIds[$handle]) ? $cachedIds[$handle] : false;
}

// THIS FUNCTION TAKES AN ELEMENT ID AND RETURNS THE ELEMENT HANDLE THAT CORRESPONDS
function formulize_getElementHandleFromID($element_id)
{
	static $cachedHandles = array();
	if (!isset($cachedHandles[$element_id])) {
		$array = formulize_getElementMetaData($element_id);
		$cachedHandles[$element_id] = $array['ele_handle'];
	}
	return isset($cachedHandles[$element_id]) ? $cachedHandles[$element_id] : false;
}

/**
 * Gets the ele_value property of the element passed to it, if and only if that element is a linked element, and not a snapshot element.
 * @param int|string element id or handle
 * @return bool|array Returns the ele_value property (an array) of the element, or false if the element is invalid or not a linked element and not a snapshot element
 */
function formulize_isLinkedElement($elementIdOrHandle) {
	$isHandle = is_numeric($elementIdOrHandle) ? false : true;
	$evqRow = formulize_getElementMetaData($elementIdOrHandle, $isHandle);
	if (strstr($evqRow['ele_value'], "#*=:*")) {
		$ele_value = unserialize($evqRow['ele_value']);
		if (!isset($ele_value['snapshot']) OR !$ele_value['snapshot']) {
			return $ele_value; // linked element that is not a snapshot, yay!
		}
	}
	return false;
}

/**
 * The SQL for the value that entries are sorted by, when they're sorted by an element.
 *
 * A linked element stores entry ids in the source form, so it's sorted by what those entries hold in the source
 * element, which is what people see. When that is a linked element too, the link is followed again, a few times at
 * most, so links that lead round in a circle still end. When several entries are chosen, the first one counts.
 * Encrypted values are decrypted, and sort as text, which puts numbers in the wrong order.
 *
 * Used for every sort on an element in dataExtraction(), including the subquery that orders the main form's
 * entries by a value in a connected form.
 *
 * @param string $handle The element's handle, or another column of the table, such as entry_id. Already escaped.
 * @param string $tableAlias The alias of the table that holds the column, in the query the SQL goes into
 * @param int $linksFollowed How many links have been followed to get here
 * @return string The SQL
 */
function formulize_sortValueSQL($handle, $tableAlias, $linksFollowed = 0) {
	$column = "$tableAlias.`$handle`";
	$metaData = formulize_getElementMetaData($handle, true);
	if (!empty($metaData['ele_encrypt'])) {
		return "AES_DECRYPT($column, " . formulize_aesKeySQL() . ")";
	}
	if ($linksFollowed < 5 AND $ele_value = formulize_isLinkedElement($handle)) {
		list($sourceFid, $sourceHandle) = array_pad(formulize_linkedSourceParts($ele_value[2]), 2, '');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if ($sourceHandle AND $sourceFormObject = $form_handler->get($sourceFid)) {
			$sourceAlias = "sortsource$linksFollowed";
			// one entry is stored as its id, and several as ,12,34, so only the elements that allow several need the first id picked out
			$firstEntryId = formulize_elementAllowsMultipleSelections($handle, true) ? "SUBSTRING_INDEX(TRIM(',' FROM $column), ',', 1)" : $column;
			return "(SELECT " . formulize_sortValueSQL($sourceHandle, $sourceAlias, $linksFollowed + 1)
				. " FROM " . DBPRE . "formulize_" . $sourceFormObject->getVar('form_handle') . " AS $sourceAlias"
				. " WHERE $sourceAlias.`entry_id` = $firstEntryId)";
		}
	}
	return $column;
}

// This function returns true or false depending on whether an element is a multiselect selectbox or checkboxes
// refactor into a property on elements!!
function formulize_elementAllowsMultipleSelections($elementOrHandle, $isHandle = false)
{
	static $cachedElements = array();
	if (!isset($cachedElements[$elementOrHandle])) {
		$evqRow = formulize_getElementMetaData($elementOrHandle, $isHandle);
		if (anyCheckboxElementType($evqRow['ele_type'])) {
			$cachedElements[$elementOrHandle] = true;
		} elseif (anySelectElementType($evqRow['ele_type'])) {
			$ele_value = unserialize($evqRow['ele_value']);
			$cachedElements[$elementOrHandle] = ($ele_value[1] == 1) ? true : false;
		} else {
			$cachedElements[$elementOrHandle] = false;
		}
	}
	return $cachedElements[$elementOrHandle];
}


// This function takes an array of arrays of elementids, and returns an array of all the handles for those ids, with the ids as the keys
// Used to get the handles for doing joins in a framework query
// Will build on the same result set if called more than once.  So you will always get back the complete list of all elements that have been identified so far.
// Written for use constructing the join part of the select clause...not intended for use elsewhere
function formulize_getJoinHandles($elementArrays)
{
	static $cachedJoinHandles = array();
	foreach ($elementArrays as $elementArray) { // must be a multidimensional array, ie: even if we're only asking for one element, it's got to be $elementsArrays[0][0] = idnumber
		foreach ($elementArray as $element) {
			if (!isset($cachedJoinHandles[$element])) {
				if($element === "" OR $element === 0 OR $element === "0") {
					$cachedJoinHandles[$element] = 'creation_uid';
				} elseif ($element == -1) {
					$cachedJoinHandles[$element] = 'entry_id';
				} elseif($metaData = formulize_getElementMetaData($element)) {
					$cachedJoinHandles[$element] = $metaData['ele_handle'];
				} else {
					$cachedJoinHandles[$element] = ''; // no valid join element
				}
			}
		}
	}
	return $cachedJoinHandles;
}


// This function gets element data once that can be used for multiple purposes
// first param is the id or handle being asked for, second param is a flag showing whether the first param should be interpretted as an id or a handle
// fid param is only used when this function is called near the start of the extraction layer, when we initialize the cachedElement map for each form that is in use
function formulize_getElementMetaData($elementOrHandle, $isHandle = false, $fid = 0)
{
	global $xoopsDB;
	static $cachedElements = array();
	static $seededFids = array();
	$cacheType = $isHandle ? 'handles' : 'ids';
	$elementOrHandle = str_replace("`", "", $elementOrHandle);
	if (($fid AND !isset($seededFids[$fid])) OR ($elementOrHandle AND !isset($cachedElements[$cacheType][$elementOrHandle]))) {
		if ($fid) {
			$whereClause = "id_form=" . intval($fid);
		} else {
			$whereClause = $isHandle ? "ele_handle = '" . formulize_db_escape($elementOrHandle) . "'" : "ele_id = " . intval($elementOrHandle);
		}
		$elementValueQ = "SELECT ele_value, ele_type, ele_id, ele_handle, id_form, ele_uitext, ele_uitextshow, ele_caption, ele_colhead, ele_encrypt, ele_exportoptions FROM " . DBPRE . "formulize WHERE $whereClause";
		$evqRes = $xoopsDB->query($elementValueQ);
		if ($xoopsDB->getRowsNum($evqRes) > 0) {
			while ($evqRow = $xoopsDB->fetchArray($evqRes)) {
				$cachedElements['handles'][$evqRow['ele_handle']] = $evqRow; // cached the element according to handle and id, so we don't repeat the same query later just because we're asking for info about the same element in a different way
				$cachedElements['ids'][$evqRow['ele_id']] = $evqRow;
			}
		} elseif (!$fid) { // if nothing returned and we're not getting all data for a form...
			if ($isHandle) {
				$cachedElements['handles'][$elementOrHandle] = array();
			} else {
				$cachedElements['ids'][$elementOrHandle] = array();
			}
		}
		if($fid) {
			$seededFids[$fid] = true;
		}
	}
	if (!$fid) {
		return $cachedElements[$cacheType][$elementOrHandle];
	}
	// if there's a fid, return nothing, we're literally just seeding the cache for later reference, through a single query, more efficient than going element by element
}


// THIS FUNCTION LOOPS THROUGH AN ENTRY AND ADDS IN THE DERIVED VALUES IN ANY DERIVED COLUMNS
// Odd results may occur when a derived column is inside a subform in a framework!
// Derived values should always be in the mainform only?
function formulize_calcDerivedColumns($entry, $metadata, $relationship_id, $form_id)
{

	static $parsedFormulas = array();

	static $debugMode;
	if ($debugMode !== true and $debugMode !== false) {
		$debugMode = false;
		$module_handler = xoops_gethandler('module');
		$config_handler = xoops_gethandler('config');
		$formulizeModule = $module_handler->getByDirname("formulize");
		$formulizeConfig = $config_handler->getConfigsByCat(0, $formulizeModule->getVar('mid'));
		$debugMode = $modulePrefUseToken = $formulizeConfig['debugDerivedValues'];
		$debugMode = $debugMode ? true : false; // will be a 1 or 0, we want to covert to boolean because of IF check up above
	}

	// if there's nothing already in the DB, then derive it, unless we're being asked specifically to update the derived values, which happens during a save operation.  In that case, always do a derivation regardless of what's in the DB.
	if ($debugMode or ((isset($GLOBALS['formulize_forceDerivedValueUpdate'])) and !isset($GLOBALS['formulize_doingExport']))) {
		include_once XOOPS_ROOT_PATH . "/modules/formulize/class/data.php";
		foreach ($entry as $formHandle => $record) {
			$formHandle = htmlspecialchars_decode($formHandle, ENT_QUOTES);
			// only forms with derived values are in the metadata, so the dataset's other forms are skipped
			if (isset($metadata[$formHandle])) {
				$data_handler = new formulizeDataHandler($metadata[$formHandle][0]['form_id']); // all items in the metadata[formHandle] array will have the same form id, because the form handle is the same
				// if there are derived value formulas for this form
				if (!isset($parsedFormulas[$formHandle][$relationship_id][$form_id])) {
					formulize_includeDerivedValueFormulas($metadata[$formHandle], $formHandle, $relationship_id, $form_id);
					$parsedFormulas[$formHandle][$relationship_id][$form_id] = true;
				}
				foreach ($record as $primary_entry_id => $elements) {
					if (!$primary_entry_id) {
						continue;
					} // datasets can contain empty values for subforms, etc, when no entries exist. We must not process phantom non-existent entries.
					// want to turn off the derived value update flag for the actual processing of a value, since the function might have a getData call in it!!
					$resetDerivedValueFlag = false;
					if (isset($GLOBALS['formulize_forceDerivedValueUpdate'])) {
						unset($GLOBALS['formulize_forceDerivedValueUpdate']);
						$resetDerivedValueFlag = true;
					}
					// a new entry has nothing saved, so only the formulas that can be worked out from the values on the page are
					// run, every value is kept, since there's no saved one to compare with, and nothing is written
					$newEntry = ($primary_entry_id === 'new');
					$dataToWrite = array();
					foreach ($metadata[$formHandle] as $formulaNumber => $thisMetaData) {
						if ($newEntry AND !formulize_formulaCanRunInNewEntry($thisMetaData['formula'], $thisMetaData['form_id'])) {
							continue;
						}
						$functionName = formulize_derivedValueFunctionName($formHandle, $relationship_id, $form_id, $formulaNumber);
						$derivedValue = $functionName($entry, $form_id, $primary_entry_id, $relationship_id);
						// if the new value is the same as the previous one, then skip updating and saving
						if ($newEntry OR $derivedValue !== $entry[$formHandle][$primary_entry_id][$thisMetaData['handle']]) {
							$derivedValue = $derivedValue === '{WRITEASNULL}' ? null : $derivedValue; // legacy derived values might use old term
							$dataToWrite[$thisMetaData['handle']] = $derivedValue;
							$entry[$formHandle][$primary_entry_id][$thisMetaData['handle']] = $derivedValue;
						}
					}
					if (count((array) $dataToWrite) > 0) {
						foreach ($GLOBALS['formulize_entryToCacheKeys'][$formHandle][$primary_entry_id] ?? [] as $staleCacheKey => $masterIndexes) {
							if (isset($GLOBALS['formulize_cachedGetDataResults'][$staleCacheKey])) {
								foreach (array_keys($masterIndexes) as $staleMasterIndex) {
									foreach ($dataToWrite as $handle => $value) {
										$GLOBALS['formulize_cachedGetDataResults'][$staleCacheKey][$staleMasterIndex][$formHandle][$primary_entry_id][$handle] = $value;
									}
								}
							}
						}
						if($newEntry OR (isset($GLOBALS['formulize_asynchronousFormDataInAPIFormat']) AND count($GLOBALS['formulize_asynchronousFormDataInAPIFormat']) > 0)) {
							foreach($dataToWrite as $handle => $value) {
								$GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$primary_entry_id][$handle] = $value;
							}
						} else {
							// false for no proxy user, true to force the update even on get requests, false is do not update the metadata (modification user)
							$data_handler->writeEntry($primary_entry_id, $dataToWrite, false, true, false);
						}
					}
					if ($resetDerivedValueFlag) {
						$GLOBALS['formulize_forceDerivedValueUpdate'] = true;
					}
				}
			}
		}
	}
	return $entry;
}


// See ai-context/derived-values-and-custom-code.md.
function formulize_includeDerivedValueFormulas($metadata, $formHandle, $frid, $fid)
{
	formulize_scandirAndClean(XOOPS_ROOT_PATH . '/modules/formulize/cache/', 'Derived_value_formula_for_', 3600);
	$functionsToWrite = "";
	// loop through the formulas, process them, and write them to the file
	foreach ($metadata as $formulaNumber => $thisMetaData) {
		$formula = $thisMetaData['formula'];

		// if this formula lives on a non-main form that is on the "one" side of a one-to-many relationship with the main form,
		// then any variable referring to an element on the main form needs special handling: the main form is on the "many" side,
		// so a given "one" side entry can be connected to multiple main form entries. The dataset built around the main form
		// ($entry) only ever contains the single main form entry that produced this particular row, so getValue($entry, ...)
		// would only see one of the (possibly many) connected main form entries. Instead, we need to gather a fresh dataset from
		// the inverted perspective -- anchored on this formula's own form/entry -- so that all connected main form entries are
		// nested underneath it and can be correctly retrieved/aggregated by getValue().
		$mainFormIsManySideOfThisFormsOneToMany = false;
		if ($frid AND $thisMetaData['form_id'] != $fid) {
			$framework_handler = xoops_getmodulehandler('frameworks', 'formulize');
			$frameworkObject = $framework_handler->get($frid);
			list($formulaFormSide, ) = $frameworkObject->whatSideIsHandleOn($thisMetaData['handle'], $fid);
			$mainFormIsManySideOfThisFormsOneToMany = ($formulaFormSide == "one");
		}
		$invertedVarNames = [];

		// build an assignment statement for each variable the machinery fills in, to be prepended before the formula runs
		$variableAssignments = [];
		foreach (formulize_formulaInputs($formula) as $varName => $termFid) {
			$termFid = $termFid ? $termFid : $fid; // a metadata field is read from the active form

			// if the variable's element is in the same form as this derived value formula, and that form is NOT the main form in the relationship, pass the "localEntryId" so getValue retrieves data for this entry only rather than all entries in this form that are connected to the main form
			if ($frid AND $termFid == $thisMetaData['form_id'] AND $thisMetaData['form_id'] != $fid) {
				$replacement = "getValue(\$entry, '$varName', localEntryId: \$entry_id)";
			} elseif ($mainFormIsManySideOfThisFormsOneToMany AND $termFid == $fid) {
				// the variable is on the main form, which is on the many side relative to this formula's form -- use the inverted dataset instead of $entry
				$invertedVarNames[$varName] = true;
				$replacement = "getValue(\$formulize_invertedDataset[0] ?? [], '$varName')";
			} else {
				$replacement = "getValue(\$entry, '$varName')";
			}

			// if we're in an asynchronous call context and there's an override value for this variable, then use that instead (because it represents the pending state of the variable if/when the entry would be saved... used with conditional element logic to evaluate what a derived value would become if the current form values on screen were saved)
			// array_key_exists rather than isset, because a field cleared on the page arrives as null, and that is its value, not a
			// reason to fall back to the saved one. Conditions read these values the same way.
			$variableAssignments[$varName] = "\$$varName = ((isset(\$GLOBALS['formulize_asynchronousFormDataInAPIFormat'][\$entry_id]) AND is_array(\$GLOBALS['formulize_asynchronousFormDataInAPIFormat'][\$entry_id]) AND array_key_exists('$varName', \$GLOBALS['formulize_asynchronousFormDataInAPIFormat'][\$entry_id])) ? \$GLOBALS['formulize_asynchronousFormDataInAPIFormat'][\$entry_id]['$varName'] : $replacement);";
		}
		// gather the inverted dataset once, only if at least one variable in this formula needs it, and reuse it for all of them
		if (count((array) $invertedVarNames) > 0) {
			$invertedDatasetCode = "\$formulize_invertedDataset = getData($frid, " . $thisMetaData['form_id'] . ", \$entry_id);";
			array_unshift($variableAssignments, $invertedDatasetCode);
		}
		$variableAssignmentsCode = implode("\n        ", $variableAssignments);
		$addSemiColons = strstr($formula, ";") ? false : true; // only add if we found none in the formula.
		if ($addSemiColons) {
			$formulaLines = explode("\n", $formula);    // \n may be a linux specific character and other OSs may require a different split
			foreach ($formulaLines as $formula_id => $thisLine) {
				$formulaLines[$formula_id] .= ";";  // add missing semicolons
			}
			$formula = implode("\n", $formulaLines);
		}
		// set opening value
		if ($frid AND $thisMetaData['form_id'] != $fid) {
			$openingValue = "\$value = getValue(\$entry, '".$thisMetaData['handle']."', localEntryId: \$entry_id);";
		} else {
			$openingValue = "\$value = getValue(\$entry, '".$thisMetaData['handle']."');";
		}
		$fridForName = $frid == -1 ? 'primary' : $frid;
		$fileName = XOOPS_ROOT_PATH . '/modules/formulize/cache/Derived_value_formula_for_' . trans($thisMetaData['handle'], 'en') . '_in_form_' . $thisMetaData['form_id'] . "_(fid_" . $fid . "_frid_" . $fridForName . "_fn_" . $formulaNumber . ").php";
		$formula = removeOpeningPHPTag($formula);
		file_put_contents($fileName, "<?php
    function " . formulize_derivedValueFunctionName($formHandle, $frid, $fid, $formulaNumber) . "(\$entry, \$form_id, \$entry_id, \$relationship_id) {
				$openingValue
        $variableAssignmentsCode
        $formula
        return \$value;
    }\r\n");
		include_once($fileName);
	}
}

/**
 * The name of the function a formula is wrapped in, by formulize_includeDerivedValueFormulas().
 * @param string $formHandle The handle of the formula's form, as in the derived value metadata.
 * @param int $frid The relationship the formulas are worked out through, -1 for the Primary Relationship, or 0 for none.
 * @param int $fid The main form of the dataset the formulas are worked out in.
 * @param int $formulaNumber The formula's position in the metadata for its form.
 * @return string The function name.
 */
function formulize_derivedValueFunctionName($formHandle, $frid, $fid, $formulaNumber)
{
	$fridForName = $frid == -1 ? 'primary' : $frid;
	return "derivedValueFormula_" . str_replace(array(" ", "-", "/", "'", "`", "\\", ".", "�", ",", ")", "(", "[", "]"), "_", trans($formHandle, 'en')) . "_" . $fridForName . "_" . $fid . "_" . $formulaNumber;
}

/**
 * The variables in a formula that the formula machinery fills in before the formula runs: each one named after an
 * element's handle, and each one named after a metadata field. Any other variable is the formula's own. See
 * formulize_includeDerivedValueFormulas().
 * @param string $formula The formula.
 * @return array Variable name => the id of the form the element is in, or 0 for a metadata field.
 */
function formulize_formulaInputs($formula)
{
	$inputs = array();
	preg_match_all('/\$([a-zA-Z_][a-zA-Z0-9_]*)/', (string) $formula, $matches);
	foreach ($matches[1] as $varName) {
		// skip reserved variable names, and variables already found
		if (isset($inputs[$varName]) OR in_array($varName, ['value', 'entry', 'form_id', 'entry_id', 'relationship_id'])) {
			continue;
		}
		$elementMetaData = formulize_getElementMetaData($varName, true);
		if (!empty($elementMetaData)) {
			$inputs[$varName] = intval($elementMetaData['id_form']);
		} elseif (in_array($varName, ['uid', 'proxyid', 'creation_date', 'mod_date', 'creator_email',
		                              'owner_groups', 'creation_uid', 'mod_uid', 'creation_datetime', 'mod_datetime'])) {
			$inputs[$varName] = 0;
		}
	}
	return $inputs;
}

/**
 * Whether a formula can be worked out in a new entry, from the values on the page, while the entry is being filled in.
 * Every variable it uses has to be an element on the formula's own form. A value that wasn't sent, because its element
 * isn't on the page, counts as blank, the same as in conditions, because that's what a new entry will save for it. A
 * formula that uses a metadata field, or an element in another form, waits for the entry to be saved, since a new entry
 * has none of those yet, and so does one with no variables, which reads its data some other way. See
 * formulize_calcDerivedColumns().
 * @param string $formula The formula.
 * @param int $fid The id of the form the formula's element is in.
 * @return bool True if it can be worked out.
 */
function formulize_formulaCanRunInNewEntry($formula, $fid)
{
	$inputs = formulize_formulaInputs($formula);
	if (empty($inputs)) {
		return false;
	}
	foreach ($inputs as $inputFid) {
		if ($inputFid !== intval($fid)) {
			return false;
		}
	}
	return true;
}

// THIS FUNCTION TAKES A STRING OF TEXT (CAPTION OR COLHEAD) AND DERIVES THE NECESSARY HANDLE OR ELEMENT ID FROM IT
// use a static array to cache results
function formulize_convertCapOrColHeadToHandle($frid, $fid, $term)
{

	// first search the $fid, and then if we don't find anything, search the other forms in the $frid
	// check first for a match in the colhead field, then in the caption field
	// once a match is found return the handle

	static $results_array = array();
	static $framework_results = array();
	$handle = "";
	$term = trim($term, "\"");
	if ($term == "") {
		return "{nonefound}";
	}

	if ($term == "uid" or $term == "proxyid" or $term == "creation_date" or $term == "mod_date" or $term == "creator_email" or $term == "owner_groups" or $term == "creation_uid" or $term == "mod_uid" or $term == "creation_datetime" or $term == "mod_datetime") {
		return array($term, $fid);
	}

	if (!$frid) {
		$formList[] = $fid; // mimic what the result of the framework query below would be...
	} elseif (isset($framework_results[$frid])) {
		$formList = $framework_results[$frid];
	} else {
		$framework_handler = xoops_getmodulehandler('frameworks', 'formulize');
		$frameworkObject = $framework_handler->get($frid);
		$formList = $frameworkObject->getVar('fids');
		$framework_results[$frid] = $formList;
	}

	// Short circuit. If we've got an element handle in a valid form, go with that!
	// Dramatically faster.
	$elementMetaData = formulize_getElementMetaData($term, true);
	if(!empty($elementMetaData) AND in_array($elementMetaData['id_form'], $formList)) {
		return array($term, $elementMetaData['id_form']);
	}

	foreach ($formList as $form_id) {
		if (isset($results_array[$form_id][$term][$frid])) {
			return $results_array[$form_id][$term][$frid];
		}
		// first check if this is a handle
		$handle_query = go("SELECT ele_handle FROM " . DBPRE . "formulize WHERE id_form = " . $form_id . " AND ele_handle = '" . formulize_db_escape($term) . "'");
		if (count((array) $handle_query) > 0) { // if this is a valid handle, then use it
			$handle = $term;
		} else {
			$colhead_query = go("SELECT ele_id, ele_handle FROM " . DBPRE . "formulize WHERE id_form = " . $form_id . " AND (ele_colhead = '" . formulize_db_escape($term) . "' OR ele_colhead LIKE '%]" . formulize_db_escape($term) . "[/%')");
			if (count((array) $colhead_query) > 0) {
				$handle = $colhead_query[0]['ele_handle'];
			} else {
				$caption_query = go("SELECT ele_id, ele_handle FROM " . DBPRE . "formulize WHERE id_form = " . $form_id . " AND (ele_caption = '" . formulize_db_escape($term) . "' OR ele_caption LIKE '%]" . formulize_db_escape($term) . "[/%')");
				if (count((array) $caption_query) > 0) {
					$handle = $caption_query[0]['ele_handle'];
				}
			}
		}
		if ($handle) {
			$results_array[$form_id][$term][$frid] = array($handle, $form_id);
			break;
		}
	}
	if (!$handle) {
		$handle = "{nonefound}";
		$form_id = 0;
	}
	return array($handle, $form_id);
}

// this function prepares the fields for include/exclusion if any, from the tableform query
// $fields is an array of element handles
// $include is either 'include' or 'exclude'
function prepareFieldIncludeExclude($fields, $include = 'include')
{
	$where = "";
	if (is_array($fields) and count($fields) > 0) {
		$start = true;
		if ($include == 'include') {
			$operator = '=';
			$localAndOr = 'OR';
		} else {
			$operator = '!=';
			$localAndOr = 'AND';
		}
		foreach ($fields as $field) {
			$where .= $start ? " AND (" : " $localAndOr ";
			$where .= " ele_handle $operator '" . formulize_db_escape($field) . "'";
			$start = false;
		}
		$where .= ") ";
	}
	return $where;
}

// THIS FUNCTION DOES A SIMPLE QUERY AGAINST A TABLE IN THE DATABASE AND RETURNS THE RESULT IN STANDARD "GETDATA" FORMAT
function dataExtractionTableForm($tablename, $formname, $fid, $filter = false, $andor = false, $limitStart = false, $limitSize = false, $sortField = false, $sortOrder = false, $resultOnly = false, $fields = array(), $excludeFields = array())
{

	$fid = intval($fid);

	// user must have permission to access the form!
		$gperm_handler = xoops_gethandler('groupperm');
	global $xoopsUser;
	if (!$xoopsUser or !$gperm_handler->checkRight("view_form", $fid, $xoopsUser->getGroups(), getFormulizeModId())) {
		return array();
	}

	global $xoopsDB;

	// 2. parse the filter
	// 3. construct the where clause based on the filter and andor
	// 4. do the query
	// 5. loop through results to package them up as getdata style data
	// 6. return them

	$includeWhere = prepareFieldIncludeExclude($fields, 'include');
	$excludeWhere = prepareFieldIncludeExclude($excludeFields, 'exclude');

	// setup a translation table for the formulize records of the fields, so we can use that lower down in several places
	$sql = "SELECT ele_id, ele_handle, ele_caption, ele_value, ele_type FROM " . DBPRE . "formulize WHERE id_form=" . $fid . " $includeWhere $excludeWhere";
	$res = $xoopsDB->query($sql);
	$elementsById = array();
	$elementsByField = array();
	$elementsByHandle = array();
	while ($array = $xoopsDB->fetchArray($res)) {
		$id = $array['ele_id'];
		$handle = $array['ele_handle'];
		$eleVal = @unserialize($array['ele_value']);
		// Virtual elements have no backing DB column — they are populated post-query by injection
		// functions (e.g. injectGroupCategoriesData). Exclude them from the field map so the query
		// loop does not try to read a non-existent column, but keep them in the handle lookup so
		// parseTableFormFilter can delegate search terms to their element class handlers.
		if (is_array($eleVal) && !empty($eleVal['virtual'])) {
			$elementsByHandle[$handle] = array('field' => null, 'type' => $array['ele_type']);
			continue;
		}
		if (is_numeric($handle)) {
			// Old-style table form: ele_handle was set to the ele_id integer. The actual DB column
			// name is encoded in the caption (spaces replaced with underscores).
			$field = str_replace(" ", "_", str_replace("`", "'", $array['ele_caption']));
		} elseif (is_array($eleVal) && isset($eleVal['source_column'])) {
			// Ad hoc form with a renamed handle (e.g. userAccount-typed elements where the handle
			// is formulize_user_account_uid_N but the real column is uid).
			$field = $eleVal['source_column'];
		} else {
			// Ad hoc form plain column: ele_handle is the column name directly (e.g. groups form).
			$field = $handle;
		}
		$elementsById[$id]['field'] = $field;
		$elementsByField[$field]['id'] = $id;
		$elementsByField[$field]['handle'] = $handle;
		$elementsByHandle[$handle]['field'] = $field;
	}
	// Unified lookup used for sort and filter key resolution.
	// Old-style forms pass ele_id (integer) as the sort/filter key → hits $elementsById.
	// Ad hoc forms (groups etc.) pass ele_handle (string) → falls through to $elementsByHandle.
	$elementsLookup = $elementsById + $elementsByHandle;

	if (strstr($tablename, 'SELECT ')) { // preped query for export being passed back in, so run with it
		$sql = $tablename;
	} else {

		$andor = $andor == "AND" ? "AND" : "OR";

		// parse the filter
		$whereClause = "";
		if (is_array($filter)) { // array filters may never be used with tableforms, but whatever...
			foreach ($filter as $id => $thisFilter) {
				// filter array syntax is:
				// $filter[0][0] -- the andor setting to use for all the filters in array 0
				// $filter[0][1] -- the filter in array 0
				if ($whereClause != "") { // there's been a filter already
					$whereClause .= " $andor ";
				}
				$localandor = $thisFilter[0];
				$whereClause .= "(" . parseTableFormFilter($thisFilter[1], $localandor, $elementsLookup, $fid, $tablename) . ")";
			}
		} else {
			$whereClause = parseTableFormFilter($filter, $andor, $elementsLookup, $fid, $tablename);
		}

		// Allow callers to inject an extra raw WHERE fragment (e.g. a dedup subquery for composite
		// modes). Must be a complete SQL condition — no leading AND/WHERE needed.
		if (isset($GLOBALS['formulize_tableFormAdditionalWhere'])) {
			$extra = $GLOBALS['formulize_tableFormAdditionalWhere'];
			$whereClause = $whereClause ? $whereClause . ' AND (' . $extra . ')' : $extra;
		}

		// query for the data
		$whereClause = $whereClause ? "WHERE $whereClause" : "";
		$basesql = "SELECT * FROM $tablename $whereClause ";
		$sql = $basesql;
		$orderByParts = array();
		if (isset($GLOBALS['formulize_tableFormAdditionalOrderBy'])) {
			$orderByParts[] = $GLOBALS['formulize_tableFormAdditionalOrderBy'];
		}
		if ($sortField && isset($elementsLookup[$sortField])) {
			$orderByParts[] = "`" . $elementsLookup[$sortField]['field'] . "` $sortOrder";
		}
		if (!empty($orderByParts)) {
			$sql .= " ORDER BY " . implode(', ', $orderByParts) . " ";
		}
		if ($limitSize) {
			$sql .= " LIMIT $limitStart,$limitSize ";
		}
	}


	/*if($_SERVER['REMOTE_ADDR'] == '70.29.87.51') {
        print "<br>$sql<br>";
        exit();
    }*/

	if ($resultOnly and $resultOnly === 'bypass') {
		$GLOBALS['formulize_queryForExport'] = "USETABLEFORM -- $sql -- $formname -- $fid";
		return true; // just prepare the query, nothing else
	}

	formulize_benchmark('done with parsing and all that... ' . $sql);
	$res = $xoopsDB->query($sql);

	// figure out the PK field in the form, if any
	$sql = "SELECT COLUMN_NAME FROM `KEY_COLUMN_USAGE` WHERE `CONSTRAINT_NAME` = 'PRIMARY' AND `TABLE_NAME` = '" . formulize_db_escape($tablename) . "'";
	$pkField = '';
	if ($pkRes = $xoopsDB->query($sql)) {
		if ($xoopsDB->getRowsNum($pkRes) == 1) {
			$pkRow = $xoopsDB->fetchRow($pkRes);
			$pkField = $pkRow[0];
		}
	}


	$result = array();
	$indexer = 0;
	// result syntax is:
	// [id][title of form][primary id][element handle][value id]
	// package up data in the format we need it
	while ($array = $xoopsDB->fetchArray($res)) {
		foreach ($elementsByField as $field => $fieldDetails) {
			$pkValue = $pkField ? $array[$pkField] : $array[key($array)]; // use first field if no PK found above
			$result[$indexer][$formname][$pkValue][$fieldDetails['handle']][] = $array[$field];
		}
		$indexer++;
	}

	// count master results
	$countSQL = str_replace("SELECT * FROM", "SELECT count(*) FROM", $basesql);
	$countRes = $xoopsDB->query($countSQL);
	$countRow = $xoopsDB->fetchRow($countRes);
	$GLOBALS['formulize_countMasterResults'] = $countRow[0];
	if (isset($GLOBALS['formulize_getCountForPageNumbers'])) {
		$GLOBALS['formulize_countMasterResultsForPageNumbers'] = $countRow[0];
		unset($GLOBALS['formulize_getCountForPageNumbers']);
	}

	return $result;
}

// THIS FUNCTION READS A FILTER STRING AND PARSES IT UP FOR USE IN A "TABLEFORM" WHICH IS JUST A REFERENCE TO A PLAIN DATA TABLE
function parseTableFormFilter($filter, $andor, $elementsById, $fid = 0, $tableName = '')
{
	$whereClause = "";
	$andor = $andor == "AND" ? "AND" : "OR";
	foreach (explode("][", $filter) as $thisFilter) {
		if ($thisFilter == "") {
			continue;
		}
		$filterParts = explode("/**/", $thisFilter);
		$handle      = $filterParts[0];
		$operator    = formulizeDataHandler::normalizeSearchOperator(isset($filterParts[2]) ? $filterParts[2] : "LIKE");
		if ($operator === false) {
			continue;
		}
		$elementInfo = $elementsById[$handle] ?? null;
		$field       = $elementInfo['field'] ?? null;

		$clause = null;
		if ($field === null && $elementInfo !== null && !empty($elementInfo['type'])) {
			// Virtual element with a typed class — delegate to buildSearchWhereClause.
			// IS NULL / IS NOT NULL have no meaningful interpretation for virtual columns.
			if ($operator !== 'IS NULL' && $operator !== 'IS NOT NULL') {
				$likeparts   = ($operator == "LIKE" || $operator == "NOT LIKE") ? "%" : "";
				$adjustedOp  = ($operator == "LIKE" || $operator == "NOT LIKE" || $operator == "IN" || $operator == "NOT IN") ? " $operator " : $operator;
				$clause = formulize_tryDelegatedSearchWhere(
					$elementInfo['type'], $filterParts[1] ?? '', $adjustedOp, "'", $likeparts, $fid, $tableName ?: $handle
				);
			}
		} elseif ($field !== null) {
			if ($operator === 'IS NULL' || $operator === 'IS NOT NULL') {
				$clause = "`$field` $operator";
			} elseif ($operator === 'IN' || $operator === 'NOT IN') {
				$inList = formulizeDataHandler::prepareValueForInOperator($filterParts[1] ?? '');
				if ($inList !== false) {
					$trimmedInList = trim($inList);
					if (substr($trimmedInList, 0, 1) !== '(' || substr($trimmedInList, -1) !== ')') {
						$inList = '(' . $trimmedInList . ')';
					}
					$clause = "`$field` $operator $inList";
				}
			} else {
				$likeparts = ($operator == "LIKE" || $operator == "NOT LIKE") ? "%" : "";
				$clause = "`$field` $operator '$likeparts" . formulize_db_escape($filterParts[1]) . "$likeparts'";
			}
		}
		// Unknown handle with no delegation: skip to avoid invalid SQL.

		if ($clause) {
			if ($whereClause != "") {
				$whereClause .= " $andor ";
			}
			$whereClause .= $clause;
		}
	}
	return $whereClause;
}


// *******************************
// FUNCTIONS BELOW ARE FOR PROCESSING RESULTS
// *******************************

/**
 * Returns the form handle for the form that the given element handle belongs to
 *
 * Every record of a form within an entry has the same keys, because the records are written one
 * result row at a time out of a single query per form, and every row of that query carries the
 * same columns. So the first record of a form answers for all of them, and finding the form costs
 * one lookup per form rather than a walk through every record of every form. That walk used to be
 * repeated for every field read out of every entry, which is expensive on the many side of a one
 * to many connection.
 *
 * A record can fall out of step with its siblings in one place: the derived value pass in
 * formulize_calcDerivedColumns creates a key for a derived element that was not among the columns
 * selected, and only for the records whose derived value differs from what is already there. The
 * full search below runs when the first record comes up empty, so such a record is still found.
 *
 * There is no need to know which record the caller is reading. An element handle belongs to
 * exactly one form, metadata fields are only written into the records of the main form, and the
 * handles of user account fields carry their own form id, so no two forms in an entry can hold
 * the same key and the answer cannot depend on the record.
 *
 * @param array $entry An entry from a dataset, as returned by gatherDataset
 * @param string $handle The element handle to locate
 * @return string The form handle, or "" if the entry is not an array or the element handle is not found
 */
function getFormHandleFromEntry($entry, $handle)
{
	if (is_array($entry)) {
		foreach ($entry as $formHandle => $record) {
			if (is_array($record) AND $record
				AND array_key_exists($handle, (array)$record[array_key_first($record)])) {
				return $formHandle;
			}
		}
		// for the rare record that does not carry the same keys as its siblings
		foreach ($entry as $formHandle => $record) {
			foreach ((array)$record as $elements) {
				if (array_key_exists($handle, (array)$elements)) {
					return $formHandle;
				}
			}
		}
	}
	return "";
}

// returns all the form handles for the given entry
function getFormHandlesFromEntry($entry)
{
	if (is_array($entry)) {
		return array_keys($entry);
	}
	return "";
}

/**
 * An alias of the getValue function, kept here for backwards compatibility with historical code.
 * @param array entry - The entry, or the entire dataset - see getValue.
 * @param string handle - The element handle for the field that you want to retrieve.
 * @param int datasetKey - Optional. See getValue.
 * @param int localEntryId - Optional. See getValue.
 * @param boolean returnRawDBValue - Optional. See getValue's raw.
 * @return string|int|float|array See getValue.
 * @formulizeElement $handle one
 */
function display($entry, $handle, $datasetKey = null, $localEntryId = null, $returnRawDBValue = false) {
	return getValue($entry, $handle, $datasetKey, $localEntryId, $returnRawDBValue);
}

/**
 * Return the value from an entry from a dataset, for the specified field
 * By default, values saved in form elements will be prepped for human readability before being returned
 * ie: foreign keys in linked elements will be returned as the actual value in their source form
 * and checkbox values will be an array of all the checked boxes (in the database they are a string with separator)
 * Optionally you can request the raw, unprepped version of form data, using the 'raw' parameter
 * Values have html special characters converted back to normal characters (not all entities, just the ones with htmlspecialchars) - this behaviour could be removed if/when user submitted data entering the database through Formulize forms, stops having htmlspecialchars applied to it. Then there would not be any special chars in the database, so we wouldn't need to decode them coming out.
 * @param array entry - The entry as found in a dataset returned from the gatherDataset function. The entry may include records from multiple forms, based on the connections between forms in the relationship that was used to gether the dataset. Can also be the entire dataset returned from gatherDataset. In this case the datasetKey param must be used to indicate which entry you are working with.
 * @param string handle - The element handle for the field that you want to retrieve
 * @param int datasetKey - Optional. Only necessary if an entire dataset is passed as the entry, in which case this value is the key of the entry in the dataset to use, starting with 0 for the first entry.
 * @param int localEntryId - Optional. The entry id of a specific record in the dataset, for which you want to retreive values. Relevant when there are multiple records from the same form in the dataset, and you only want to work with values from one of them.
 * @param boolean raw - Optional. A flag to indicate if the raw value from the database should be returned for form elements, or if the value should be prepped for user consumption, ie: foreign keys converted to readable values, etc. Default is false (ie: by default, prepped values are returned)
 * @param string formHandle - Optional. The handle of the form that the element belongs to, if the caller already knows it. Saves searching the entry for the form that contains the element. Ignored if the form is not part of the entry, or does not contain the element.
 * @return string|int|float|array Returns the value for the specified element in the passed in entry, optionally limited to the specified localEntryId. If values are prepped and there are multiple values in the result (such as in the case of a checkbox element *with multiple boxes checked*) then the function will return an array of values. If a multiple option element only has one element checked, the function will return the single value selected. An array will also be returned if there are multiple records in the dataset from the form that the handle belongs to.
 * @formulizeElement $handle one
 */
function getValue($entry, $handle, $datasetKey = null, $localEntryId = null, $raw = false, $formHandle = "" ) {

	$entry = is_numeric($datasetKey) ? $entry[$datasetKey] : $entry;

	// A caller who already knows which form the handle belongs to can say so and skip the search.
	// The form has to be checked before it is used, because it is the caller's assertion rather
	// than something read out of the entry: a form that is not there, or is not an array of
	// records, would otherwise be fatal below. Such a form is treated as though it had not been
	// given at all. A form that is there is taken at its word: if the handle is not in it, the
	// answer is that there is no value, rather than a value belonging to some other form.
	if (!$formHandle OR !isset($entry[$formHandle]) OR !is_array($entry[$formHandle])) {
		$formHandle = getFormHandleFromEntry($entry, $handle);
		if (!$formHandle) {
			$GLOBALS['formulize_mostRecentLocalId'] = null; // otherwise callers would read the local id left over from the previous call
			return ""; // the handle is not part of the entry at all
		}
	}

	// establish the records we're looking at, based on the active formHandle
	$records = $entry[$formHandle];

	// A local entry id of nothing, or the legacy "NULL" string, means every record of the form
	// qualifies. Anything else names one record, which is worth knowing up front because it lets us
	// go straight to that record instead of examining all of them. An id naming a record that is
	// not here leaves nothing to read: asking for one record is not the same question as asking
	// for all of them, so the records must be emptied rather than left as they are.
	$specificLocalId = ($localEntryId AND $localEntryId !== "NULL") ? $localEntryId : null;
	if ($specificLocalId !== null) {
		$records = array_key_exists($specificLocalId, $records)
			? array($specificLocalId => $records[$specificLocalId])
			: array();
	}

	$foundValues = array();
	$formulize_mostRecentLocalId = array();
	foreach ($records as $lid => $elements) {
		if (isMetaDataField($handle)) {
			$GLOBALS['formulize_mostRecentLocalId'] = $lid;
			return $elements[$handle];
		} elseif($raw) {
			$foundValues[] = ($elements[$handle] AND is_string($elements[$handle])) ? htmlspecialchars_decode($elements[$handle]) : $elements[$handle];
			$formulize_mostRecentLocalId[] = $lid;
		} else {
			foreach (prepvalues($elements[$handle], $handle, $lid) as $thisValue) {
				$foundValues[] = ($thisValue AND is_string($thisValue)) ? htmlspecialchars_decode($thisValue) : $thisValue;
				$formulize_mostRecentLocalId[] = $lid;
			}
		}
	}

	$count = count($foundValues);
	if ($count == 1) {
		$GLOBALS['formulize_mostRecentLocalId'] = $formulize_mostRecentLocalId[0];
		return $foundValues[0];
	} elseif($count > 1) {
		$GLOBALS['formulize_mostRecentLocalId'] = $formulize_mostRecentLocalId;
		return $foundValues;
	} else {
		$GLOBALS['formulize_mostRecentLocalId'] = null;
		return null;
	}
}

/**
 * Take a value of a field from a dataset entry and decode the HTML characters so it displays as intended. Meant for use with values from rich text editors.
 * @param array $entryOrDataset The record from a dataset, or the entire dataset, as returned from gatherDataset
 * @param string $elementHandle The element handle of the file upload element we're working with
 * @param int $dataSetKey Optional. The key in the dataset array of the entry record we want to work with. Required if $entryOrDataset is the entire dataset.
 * @param int $localId Optional. The ordinal id of the instance of the element handle we want to work with. Only required if there are multiple entries represented in this dataset record which all include data attached to this element handle, ie: if the handle is on the many side of a one to many connection in the dataset.
 * @return string Returns the value of the element handle in the dataset record we're working with, with all the HTML characters decoded.
 * @formulizeElement $elementHandle one
 */
function displayRichText($entryOrDataset, $elementHandle, $dataSetKey = null, $localId = "NULL")
{
	return htmlspecialchars_decode(getValue($entryOrDataset, $elementHandle, $dataSetKey, $localId), ENT_QUOTES);
}

/**
 * Put the values of a field together into a string, with the separator specified. Intended for when there is more
 * than one value that will match. Used for export of data.
 * @param array entry - The entry, or the entire dataset - see getValue.
 * @param string handle - The element handle for the field that you want to retrieve.
 * @param string sep - The separator to put between the values.
 * @param int id - Optional. The key of the entry in the dataset, if the entire dataset is passed - see getValue's datasetKey.
 * @param int localid - Optional. The entry id of a specific record to retrieve values from - see getValue's localEntryId.
 * @return string The values, separated.
 * @formulizeElement $handle one
 */
function displayTogether($entry, $handle, $sep, $id = "NULL", $localid = "NULL")
{
	$result = getValue($entry, $handle, $id, $localid);
	if (is_array($result)) {
		$result = implode($sep, $result);
	}
	return $result;
}

// this function actually formats a string into a list based on the returns (treats more than one return as one)
// will not turn a single value into a list, just returns the value it was sent in that case
function makeList($string, $type = "bulleted")
{
	if ($type == "numbered") {
		$type = "ol>";
	} else {
		$type = "ul>";
	}
	$listItems = is_array($string) ? $string : explode("\r", $string);
	if (count((array) $listItems) > 1) {
		$list = "<" . $type;
		foreach ($listItems as $item) {
			if (trim($item) != "") { // exclude empty items, ie: this accounts for multiple "returns" at the end of a line
				$list .= "<li>" . trim($item) . "</li>";
			}
		}
		$list .= "</" . $type;
		return $list;
	} else {
		return $string;
	}
}

// this function actually formats a string into a series of HTML paragraphs

function makePara($string, $parasToReturn = "NULL")
{
	$string = is_array($string) ? implode("\n\r", $string) : $string;
	if (strstr($string, "\n\r")) {
		$paras = explode("\n\r", $string);
	} elseif (strstr($string, "\n")) {
		return "<p>" . $string . "</p>";
	} else {
		$paras = explode("\r", $string);
	}
	if (count((array) $paras) > 1) {
		$ptr = explode(",", $parasToReturn);
		$counter = 0;
		$para = '';
		foreach ($paras as $item) {
			if (trim($item) != "") { // exclude empty items, ie: this accounts for multiple "returns" at the end of a line
				if (($parasToReturn == "NULL" and !is_numeric($parasToReturn)) or in_array($counter, $ptr)) { // only return paras requested, if specific paras were requested
					$para .= "<p>" . trim($item) . "</p>";
				}
				$counter++;
			}
		}
		return $para;
	} else {
		return "<p>" . $string . "</p>";
	}
}

// this function actually formats a string into a series of BR separated items

function makeBR($string)
{
	$string = is_array($string) ? implode("\r", $string) : $string;
	$brs = explode("\r", $string);
	if (count((array) $brs) > 1) {
		$start = 1;
		$output = '';
		foreach ($brs as $br) {
			if (trim($br) != "") { // exclude empty items, ie: this accounts for multiple "returns" at the end of a line
				if ($start) {
					$output .= trim($br);
					$start = 0;
				} else {
					$output .= "<br>" . trim($br);
				}
			}
		}
		return $output;
	} else {
		return $string;
	}
}

/**
 * Return the contents of a text area as a series of HTML paragraphs.
 * @param array entry - The entry, or the entire dataset - see getValue.
 * @param string handle - The element handle for the field that you want to retrieve.
 * @param int id - Optional. The key of the entry in the dataset, if the entire dataset is passed - see getValue's datasetKey.
 * @param string parasToReturn - Optional. A comma-separated list of which paragraphs to return, counting from 0. Defaults to all of them.
 * @return string The paragraphs.
 * @formulizeElement $handle one
 */
function displayPara($entry, $handle, $id = "NULL", $parasToReturn = "NULL")
{
	$values = getValue($entry, $handle, $id);
	return makePara($values, $parasToReturn);
}

/**
 * Return the contents of a text area with a BR tag between each line.
 * @param array entry - The entry, or the entire dataset - see getValue.
 * @param string handle - The element handle for the field that you want to retrieve.
 * @param int id - Optional. The key of the entry in the dataset, if the entire dataset is passed - see getValue's datasetKey.
 * @param int localid - Optional. The entry id of a specific record to retrieve values from - see getValue's localEntryId.
 * @return string The lines.
 * @formulizeElement $handle one
 */
function displayBR($entry, $handle, $id = "NULL", $localid = "NULL")
{
	$values = getValue($entry, $handle, $id, $localid);
	return makeBR($values);
}

/**
 * Return the paragraphs of a text area as an HTML bulleted or numbered list.
 * @param array entry - The entry, or the entire dataset - see getValue.
 * @param string handle - The element handle for the field that you want to retrieve.
 * @param string type - Optional. "bulleted" or "numbered". Defaults to bulleted.
 * @param int id - Optional. The key of the entry in the dataset, if the entire dataset is passed - see getValue's datasetKey.
 * @param int localid - Optional. The entry id of a specific record to retrieve values from - see getValue's localEntryId.
 * @return string The list, or the value as it is if it is a single paragraph.
 * @formulizeElement $handle one
 */
function displayList($entry, $handle, $type = "bulleted", $id = "NULL", $localid = "NULL")
{
	$values = getValue($entry, $handle, $id, $localid);
	return makeList($values, $type);
}

/*
 * An alias for getEntryIds. Here for backwards compatibility with older
 */
function internalRecordIds($entry, $formIdOrHandle = "", $datasetKey = null, $fidAsKeys = false) {
	return getEntryIds($entry, $formIdOrHandle, $datasetKey, $fidAsKeys);
}

/**
 * Retrieve the entry ids of entries included in a dataset returned from gatherDataset
 * @param array entry - The entry as found in a dataset returned from the gatherDataset function. The entry may include records from multiple forms, based on the connections between forms in the relationship that was used to gether the dataset. Can also be the entire dataset returned from gatherDataset. In this case the datasetKey param must be used to indicate which entry you are working with.
 * @param int|string formIdOrHandle - Optional. The id or handle of the form of the form in the dataset that you want to get the entry ids for. If omitted, entry ids for all entries in all forms are returned in a multidimensional array.
 * @param int datasetKey - Optional. Only necessary if an entire dataset is passed as the entry, in which case this value is the key of the entry in the dataset to use, starting with 0 for the first entry.
 * @param boolean fidAsKeys - Optional. A flag to indicate if the form id should be used as the key of the top level of the returned array. Default is false, in which case the form handle is used.
 * @return array Returns an array of the underlying entry ids of the individual records that are involved in this entry in the dataset. If formIdOrHandle was specified, will simply be an array of the entry ids in that form. If formIdOrHandle was not specified, an array of arrays will be returned, one for each form. The keys representing each form will be the form handles, or form ids if fidAsKeys was set to true.
 */
function getEntryIds($entry, $formIdOrHandle = "", $datasetKey = null, $fidAsKeys = false) {
	$entryIds = array();
	if (is_numeric($datasetKey)) {
		$entry = $entry[$datasetKey];
	}
	if (!$formIdOrHandle) {
		$formIdOrHandle = getFormHandlesFromEntry($entry); // returns array of all form handles in the entry
	}
	if (is_array($formIdOrHandle)) {
		$form_handler = $fidAsKeys ? xoops_getmodulehandler('forms', 'formulize') : null;
		foreach ($formIdOrHandle as $formHandle) {
			$key = $formHandle; // default key to be the formHandle
			if(is_numeric($formHandle)) { // except formHandle might be an ID, so then sort that out
				$formId = $formHandle;
				$formHandle = getFormHandleFromFormId($formHandle);
				$key = $fidAsKeys ? $formId : $formHandle;
			} elseif($fidAsKeys) { // formHandle is a handle, but we need form id for the key
				$formObject = $form_handler->get($formHandle);
				$key = $formObject->getVar('fid');
			}
			$entryIds[$key] = (isset($entry[$formHandle]) AND is_array($entry[$formHandle])) ? array_keys($entry[$formHandle]) : array(); // a form with no entries connected to this entry is not in the entry at all
		}
	} else {
		$formHandle = getFormHandleFromFormId($formIdOrHandle); // may or may not be a form handle, so we'll just cover our bases...
		if (isset($entry[$formHandle]) AND is_array($entry[$formHandle])) {
			$entryIds = array_keys($entry[$formHandle]);
		}
	}
	return $entryIds;
}

/**
 * Takes a form handle or form id, and if it is an id, then fetches the form handle and returns that
 * @param string|int form_handle_or_id Either a form handle string, or an id number of a form
 * @return string Returns any string passed to it as is, or returns the form handle for the form of the id number passed to it. Returns false if an invalid ID number is passed.
 */
function getFormHandleFromFormId($form_handle_or_id)
{
	global $xoopsDB;
	if (!is_numeric($form_handle_or_id)) {
		return $form_handle_or_id;
	}
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	if($formObject = $form_handler->get($form_handle_or_id)) {
		return $formObject->getVar('form_handle');
	}
	return false;
}

// THIS FUNCTION SORTS A RESULT SET, BASED ON THE VALUES OF ONE NON-MULTI FIELD (IE: CANNOT SORT BY CHECKBOX FIELD)
function resultSort($data, $handle, $order = "", $type = "")
{
	foreach ($data as $id => $entry) {
		$values = getValue($entry, $handle);
		if (is_array($values)) {
			if ($order == "SORT_DESC") {
				$sortedValues = rsort($values);
			} else {
				$sortedValues = sort($values);
			}
			$sortAux[] = strtoupper($values[0]); // this way, the best value from the array will be used
		} else {
			$sortAux[] = strtoupper($values);
		}
	}

	// default is sort ascending, regularly
	if ($order == "SORT_DESC") {
		if ($type == "SORT_NUMERIC") {
			array_multisort($sortAux, SORT_DESC, SORT_NUMERIC, $data);
		} elseif ($type == "SORT_STRING") {
			array_multisort($sortAux, SORT_DESC, SORT_STRING, $data);
		} else {
			array_multisort($sortAux, SORT_DESC, SORT_REGULAR, $data);
		}
	} else {
		if ($type == "SORT_NUMERIC") {
			array_multisort($sortAux, SORT_ASC, SORT_NUMERIC, $data);
		} elseif ($type == "SORT_STRING") {
			array_multisort($sortAux, SORT_ASC, SORT_STRING, $data);
		} else {
			array_multisort($sortAux, SORT_ASC, SORT_REGULAR, $data);
		}
	}

	return $data;
}

// THIS FUNCTION SORTS A RESULT SET BASED ON THE PREVELANCE OF THE SPECIFIED WORDS IN THE SPECIFIED HANDLES
// weighting can be given to particular handles through the optional $weight array
function resultSortRelevance($data, $handleArray, $wordArray, $weight = "")
{
	if (!$weight) {
		// if no weights specified then build a weight array with equal weighting for all handles
		unset($weight);
		for ($i = 0; $i < count((array) $handleArray); $i++) {
			$weight[] = 1;
		}
	}

	// 1. loop through entire dataset
	// 2. get a count of occurances of each word in each handle
	// 2a. multiply occurances by weighting
	// 3. record total "hits" for each entry in an array
	// 4. sort the array of hits and sort the dataset according to this array

	$wordScores = array();
	foreach ($data as $id => $entry) {
		foreach ($wordArray as $word) {
			for ($i = 0; $i < count((array) $handleArray); $i++) {
				$hits = countHits($entry, $handleArray[$i], $word);
				$weightedhits = $hits * $weight[$i];
				$wordScores[$id] += $weightedhits;
			}
		}
	}

	array_multisort($wordScores, SORT_DESC, SORT_NUMERIC, $data);

	return $data;
}

// THIS FUNCTION IS USED BY THE RESULTSORTRELEVANCE FUNCTION TO COUNT THE OCCURANCES OF A WORD IN A FIELD
function countHits($entry, $handle, $word)
{
	$value = getValue($entry, $handle);
	if (is_array($value)) {
		$value = implode(" ", $value);
	}
	$hits = substr_count(strtolower($value), strtolower($word));
	return $hits;
}

function formulize_benchmark($text, $dumpLog = false)
{
	global $xoopsUser;
	static $prevPageTime = 0;
	static $elapsedLog = array();
	if (isset($GLOBALS['startPageTime']) and $xoopsUser) {
		if ($xoopsUser->getVar('uid') == 19) {
			$currentPageTime = microtime(true);
			if (!$prevPageTime) {
				$prevPageTime = $currentPageTime;
			}
			print "<br>$text --<br>\nElapsed since last: " . round($currentPageTime - $prevPageTime, 4) . "<br>\n";
			print "Elapsed since start: " . ($currentPageTime - $GLOBALS['startPageTime']) . "<br>";
			print "MEMORY: " . number_format(memory_get_usage(), 0, '.', ',') . "<br>";
			$elapsedLog[] = round($currentPageTime - $prevPageTime, 4);
			$prevPageTime = $currentPageTime;
			if ($dumpLog) {
				sort($elapsedLog);
				print "<br>DUMPING LOG DATA:<br>\nMin elapsed time: " . $elapsedLog[0] . "<br>\n";
				print "Max elapsed time: " . $elapsedLog[count($elapsedLog) - 1] . "<br>\n";
				print "Average elapsed time: " . round(array_sum($elapsedLog) / count($elapsedLog), 4) . "<br>\n";
				$elapsedLog = array();
			}
		}
	}
}


if (!$myts) {
	// setup text sanitizer too
	include_once XOOPS_ROOT_PATH . "/class/module.textsanitizer.php";
	$myts = new MyTextSanitizer();
	$GLOBALS['myts'] = $myts;
}
