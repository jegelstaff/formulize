<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2011 Freeform Solutions                  ##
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

// There is a corresponding admin template for this element type in the templates/admin folder

require_once XOOPS_ROOT_PATH . "/modules/formulize/class/elements.php"; // you need to make sure the base element class has been read in first!
require_once XOOPS_ROOT_PATH . "/modules/formulize/include/functions.php";

#[AllowDynamicProperties]
class formulizeBaseClassForListsElementHandler extends formulizeElementsHandler {

	/**
	 * Validate properties for this element type, based on the structure used publically (MCP, Public API, etc).
	 * The description in the mcpElementPropertiesDescriptionAndExamples static method on the element class, follows this convention
	 * properties are the contents of the ele_value property on the object
	 * @param array $properties The properties to validate
	 * @param array $ele_value The ele_value settings for this element, if applicable. Should be set by the caller, to the current ele_value settings of the element, if this is an existing element.
	 * @param int|string|object $elementIdentifier The element id, handle or object of the element for which we're validating the properties.
	 * @param int $formId The id of the form the element is in. Needed when creating, because a new element does not exist yet, so its form cannot be read from it. Ignored when $elementIdentifier resolves to an existing element.
	 * @return array An array of properties ready for the object. Usually just ele_value but could be others too.
	 */
	public function validateEleValuePublicAPIProperties($properties, $ele_value = [], $elementIdentifier = null, $formId = null) {
		$validOptions = array();
		$elementObject = _getElementObject($elementIdentifier);
		$uiText = $elementObject ? $elementObject->getVar('ele_uitext') : [];
		if(isset($properties['options'])) {
			$uiText = array();
			foreach($properties['options'] as $i => $value) {
				if(is_string($value) OR is_numeric($value)) {
					if(isset($properties['databaseValues']) AND is_array($properties['databaseValues']) AND isset($properties['databaseValues'][$i]) AND strlen($properties['databaseValues'][$i])) {
						$uiText[$properties['databaseValues'][$i]] = $value;
						$validOptions[$properties['databaseValues'][$i]] = (isset($properties['selectedByDefault']) AND in_array($value, $properties['selectedByDefault'])) ? 1 : 0;
					} else {
						$validOptions[$value] = (isset($properties['selectedByDefault']) AND in_array($value, $properties['selectedByDefault'])) ? 1 : 0;
					}
				}
			}
			if(!empty($validOptions)) {
				$ele_value[2] = $validOptions;
			}
		}
		if(isset($properties['updateExistingEntriesToMatchTheseOptions']) AND $properties['updateExistingEntriesToMatchTheseOptions'] == 1 AND $elementIdentifier AND $elementObject = _getElementObject($elementIdentifier)) {
			$data_handler = new formulizeDataHandler($elementObject->getVar('id_form'));
			if(!$changeResult = $data_handler->changeUserSubmittedValues($elementObject, $ele_value[2])) {
				throw new Exception("Could not change existing user submitted values to match the new options, for element '".$elementObject->getVar('ele_caption')."' (id: ".$elementObject->getVar('ele_id').")");
			}
		}
		return [
			'ele_value' => $ele_value,
			'ele_uitext' => $uiText,
			'ele_delim' => self::delimiterFromPublicAPIProperties($properties, $elementObject)
		];
	}

	/**
	 * Work out the ele_delim setting from the public delimiter property, if one was provided. Separate from
	 * validateEleValuePublicAPIProperties so that element types which use a delimiter, but not the rest of that
	 * method's handling of options (ie: checkboxLinked, whose ele_value[2] is a source element, not a list of options),
	 * can use it too.
	 * @param array $properties The properties being validated
	 * @param object|false $elementObject The element being updated, or false when one is being created
	 * @return string The ele_delim setting - the current one, or the system default for a new element, when no delimiter was provided
	 */
	public static function delimiterFromPublicAPIProperties($properties, $elementObject) {
		$config_handler = xoops_gethandler('config');
		$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
		$delimiter = $elementObject ? $elementObject->getVar('ele_delim') : $formulizeConfig['delimeter']; // yes, misspelled in the preferences :(
		if(isset($properties['delimiter']) AND is_string($properties['delimiter'])) {
			switch($properties['delimiter']) {
				case 'linebreak':
					$delimiter = "br";
					break;
				case 'linebreak-columns':
					$delimiter = "br-columns";
					break;
				case 'space':
					$delimiter = str_repeat("&nbsp;", 5);
					break;
				default:
					$delimiter = $properties['delimiter'];
			}
		}
		return $delimiter;
	}

	/**
	 * Report an ele_delim setting as the public delimiter property - the reverse of delimiterFromPublicAPIProperties
	 * @param string $ele_delim The element's ele_delim setting
	 * @return string 'linebreak', 'linebreak-columns', 'space', or the custom delimiter itself
	 */
	public static function delimiterForPublicAPI($ele_delim) {
		if($ele_delim == "br") {
			return 'linebreak';
		} elseif($ele_delim == "br-columns") {
			return 'linebreak-columns';
		} elseif($ele_delim == str_repeat("&nbsp;", 5)) {
			return 'space';
		}
		return (string) $ele_delim;
	}

	/**
	 * Work out how a series of options is split into columns: one column for every ten options or part of ten, up to four.
	 * The columns are as even as possible, and the first ones take any extra options, ie: 22 options are split 8, 7, 7.
	 * @param int $numberOfOptions How many options there are
	 * @return array The number of options in each column
	 */
	public static function optionColumnSizes($numberOfOptions) {
		$numberOfColumns = max(1, min(4, intval(ceil($numberOfOptions / 10))));
		$sizes = array_fill(0, $numberOfColumns, intdiv($numberOfOptions, $numberOfColumns));
		for($i = 0; $i < $numberOfOptions % $numberOfColumns; $i++) {
			$sizes[$i]++;
		}
		return $sizes;
	}

	/**
	 * Check if an element's options are split into columns when there are enough of them. That's a delimiter of br-columns.
	 * Plain br is one long list.
	 * @param object $element The element the options belong to
	 * @return bool
	 */
	protected function optionsUseColumns($element) {
		return $element->getVar('ele_delim') == 'br-columns';
	}

	/**
	 * Render a series of radio buttons or checkboxes, split into columns if the element is set to do that and there are
	 * enough of them. The options read down each column in turn.
	 * There are fewer columns side by side when there isn't room for them all. A column is at least wide enough for the
	 * longest option, within limits: 10rem is the usual minimum of the grid, and past 14rem the text wraps instead.
	 * @param object $optionTray The form element tray that has one item in it for each option
	 * @param object $element The element the options belong to
	 * @return string The HTML for the options
	 */
	protected function renderOptionSeries($optionTray, $element) {
		$options = $optionTray->getElements();
		$columnSizes = self::optionColumnSizes(count($options));
		if(count($columnSizes) == 1 OR !$this->optionsUseColumns($element)) {
			return $optionTray->render();
		}
		$columns = "";
		$longestOption = 0;
		$position = 0;
		foreach($columnSizes as $columnSize) {
			$column = array();
			for($i = 0; $i < $columnSize; $i++) {
				$optionHtml = $options[$position]->render();
				$optionText = trim(html_entity_decode(strip_tags(trans($optionHtml))));
				$longestOption = max($longestOption, mb_strlen($optionText));
				$column[] = $optionHtml;
				$position++;
			}
			$columns .= "<div>".implode($optionTray->getDelimeter()."\n", $column)."</div>";
		}
		$minimumWidth = "clamp(10rem, ".$longestOption."ch + 2rem, 14rem)"; // 2rem for the button or checkbox
		return "<div class='fz-auto-grid fz-auto-grid--max-".count($columnSizes)." fz-gap-y-0' style='--fz-auto-grid-min: $minimumWidth'>$columns</div>";
	}

	/**
	 * Convert linked element source references from ids to handles
	 * @param string $value The value to convert
	 * @return string The converted value
	 */
	protected function convertLinkedElementSourceRefToHandles($value) {
		return $this->convertLinkedElementSourceRefToHandlesOrIds($value, 'export');
	}

	/**
	 * Convert linked element source references from handles to ids
	 * @param string $value The value to convert
	 * @return string The converted value
	 */
	protected function convertLinkedElementSourceRefToIds($value) {
		return $this->convertLinkedElementSourceRefToHandlesOrIds($value, 'import');
	}

	/**
	 * Convert linked element source form references between handles and ids
	 * @param string $value The value to convert
	 * @param string $direction 'import' to convert handles to ids, 'export' to convert ids to handles
	 * @return string The converted value
	 */
	private function convertLinkedElementSourceRefToHandlesOrIds($value, $direction) {
		if($direction != 'import' AND $direction != 'export') {
			throw new Exception("Invalid direction passed to convert dependencies: ".$direction.".	Must be 'import' or 'export'.");
			return $value; // might have exited with the exception, but we'll send this back anyway just in case
		}
		if(is_string($value) AND strstr($value, "#*=:*")) {
			// formId#*=:*elementHandle is the format canonical format in DB
			$linkedMetaDataParts = formulize_linkedSourceParts($value);
			if(count($linkedMetaDataParts) == 2) {
				$formHandler = xoops_getmodulehandler('forms', 'formulize');
				if($sourceFormObject = $formHandler->get($linkedMetaDataParts[0])) {
					if($direction == 'import' AND !is_numeric($linkedMetaDataParts[0])) {
						$value = formulize_linkedSourceString($sourceFormObject->getVar('fid'), $linkedMetaDataParts[1]);
					} elseif($direction == 'export' AND is_numeric($linkedMetaDataParts[0])) {
						$value = $sourceFormObject->getVar('form_handle')."#*=:*".$linkedMetaDataParts[1];
					}
				} else {
					throw new Exception("Could not convert form id to handle for linked select element. Invalid form identifier: ".$linkedMetaDataParts[0]);
				}
			}
		}
		return $value;
	}

	/**
	 * Is this value the text of one of the element's own options, or the text an admin set to show in
	 * place of one? Then an admin wrote it, and the form shows it as written, markup and all, so a list
	 * shows it the same way. See ai-context/xss-and-purification.md.
	 *
	 * Anything else is escaped as usual: what a user typed for an "Other" option, a saved value that is no
	 * longer one of the options, and the values of linked elements and lists of users, which come from
	 * other entries and from people's names. The check is against the element's settings, never against
	 * the options the form draws, because the form adds a saved value that is out of range to those.
	 *
	 * @param mixed $value The raw value, before trans()
	 * @param string $handle The element handle
	 * @return bool
	 */
	function valueIsAdminAuthored($value, $handle="") {
		if($handle === "" OR !(is_string($value) OR is_numeric($value)) OR trim((string) $value) === "") {
			return false;
		}
		$element = $this->get($handle);
		if(!$element OR $element->isLinked OR $element->isUserList) {
			return false;
		}
		return $element->optionIsValid((string) $value);
	}

	/**
	 * Find the file upload elements among some elements in a linked element's source form
	 *
	 * @param array $handles The handles of the elements
	 * @return array The file upload element objects, with their handles as the keys
	 * @formulizeElement $handles list
	 */
	protected function fileUploadElementsFromHandles($handles) {
		$fileElements = array();
		foreach((array) $handles as $sourceHandle) {
			$sourceElement = $this->get($sourceHandle);
			if($sourceElement AND elementTypeIsOrExtends($sourceElement->getVar('ele_type'), 'fileUpload')) {
				$fileElements[$sourceHandle] = $sourceElement;
			}
		}
		return $fileElements;
	}

	/**
	 * Find the file upload elements that a linked element shows in lists. Snapshots have none, because what they hold is
	 * the text of the option at the time it was chosen, with nothing to say which entry it came from.
	 *
	 * @param object $element The linked element
	 * @return array The file upload element objects, with their handles as the keys
	 */
	function linkedFileElementsInLists($element) {
		if(!is_object($element) OR !$element->isLinked) {
			return array();
		}
		static $cachedElements = array(); // asked for every cell of a list, and depends only on the element's settings
		$elementId = $element->getVar('ele_id');
		if(!isset($cachedElements[$elementId])) {
			$cachedElements[$elementId] = array();
			$ele_value = $element->getVar('ele_value');
			if(empty($ele_value['snapshot']) AND $sourceColumns = formulize_linkedElementSourceColumns($ele_value)) {
				$cachedElements[$elementId] = $this->fileUploadElementsFromHandles($sourceColumns[1]);
			}
		}
		return $cachedElements[$elementId];
	}

	/**
	 * Make the markup for the thumbnails that go with a linked entry. The markup is finished, so add it to text that is
	 * already escaped or purified. An image that can't be loaded is removed, which is what happens when the user is not
	 * allowed to see the source entry, since download.php refuses them.
	 * The structure must match formulizeBuildLinkedThumbnails() in include/js/autocomplete.js
	 *
	 * @param array $thumbnails The URLs of the thumbnails
	 * @return string The HTML, or an empty string if there are no thumbnails
	 */
	protected function linkedThumbnailsMarkup($thumbnails) {
		if(empty($thumbnails)) {
			return '';
		}
		$markup = '';
		foreach($thumbnails as $thumbnail) {
			// the text beside the image says what the entry is, so the image has no alternative text of its own
			$markup .= "<img class='formulize-linked-thumbnail' src='".htmlspecialchars($thumbnail)."' alt='' loading='lazy' onerror='this.remove()'"
				." onload='if(this.naturalHeight > this.naturalWidth) { this.classList.add(\"formulize-linked-thumbnail-portrait\"); }' />"; // portrait images are drawn bigger, see formulize.css
		}
		return "<span class='formulize-linked-thumbnails'>".$markup."</span>";
	}

	/**
	 * Make the options chosen in a disabled linked element safe to show, and put their thumbnails with them
	 *
	 * @param array $texts The text of each option, with the source entry ids as the keys
	 * @param array $thumbnails The URLs of the thumbnails of each option, as arrays, with the source entry ids as the keys
	 * @param object $element The linked element
	 * @param int $entry_id The entry the element is in
	 * @param string $joiner The HTML to put between the options
	 * @return string The HTML
	 */
	protected function readOnlyOptionsWithThumbnails($texts, $thumbnails, $element, $entry_id, $joiner) {
		$options = array();
		foreach($texts as $key => $text) {
			$options[] = $this->linkedThumbnailsMarkup($thumbnails[$key] ?? array())
				.$this->makeValueSafeForReadOnlyDisplay($text, $element->getVar('ele_handle'), $entry_id);
		}
		return implode($joiner, $options);
	}

	/**
	 * Show the files in a linked element's value the way people know them: images as thumbnails, and other files by name.
	 * In a dataset a file is its URL, joined with the values of the other source elements.
	 *
	 * Only a URL for one of the linked element's own file upload elements counts, and only when its entry was read as part
	 * of gathering the data. So a URL that someone typed in another source element can't reveal the name of a file.
	 *
	 * @param string $value The value, already escaped or purified
	 * @param object $element The linked element
	 * @param int $textWidth The length to truncate the text to, or 0 to leave it as it is. HTML should never be truncated.
	 * @param bool $makeLinks Whether files, and URLs in the text, should be links. False if the result goes inside a link.
	 * @return string The HTML
	 */
	function composeLinkedFiles($value, $element, $textWidth=0, $makeLinks=true) {
		$handlesById = array();
		foreach($this->linkedFileElementsInLists($element) as $sourceHandle => $sourceElement) {
			$handlesById[$sourceElement->getVar('ele_id')] = $sourceHandle;
		}
		$file_handler = xoops_getmodulehandler('fileUploadElement', 'formulize');
		$site = preg_quote(XOOPS_URL, '#');
		// m has no number when the file is missing from the disk, and then prepvalues() trims the = off the end too
		$fileUrlPattern = "#^(?:$site/modules/formulize/download\.php\?element=\d+&entry_id=\d+&m(?:=\d*)?|$site/uploads/formulize_\d+_\d+_\d+/[^/\s]+)$#";
		$texts = array();
		$fileNames = array();
		$imageNames = array();
		$thumbnails = '';
		foreach(explode(' | ', (string) $value) as $part) {
			$url = htmlspecialchars_decode($part);
			$name = '';
			if(preg_match($fileUrlPattern, $url)) {
				list($sourceEntryId, $sourceElementId) = $file_handler->extractEntryIdAndElementIdFromUrl($url);
				if(isset($handlesById[$sourceElementId])) {
					// set aside by prepareDataForDataset() in the file upload element, when the source entry was read
					$name = $GLOBALS['formulize_fileUploadElementDisplayName'][$sourceEntryId][$handlesById[$sourceElementId]] ?? '';
				}
			}
			if($name === '') {
				if($part !== '') {
					$texts[] = $part;
				}
				continue;
			}
			$safeUrl = htmlspecialchars($url);
			$safeName = htmlspecialchars(strip_tags($name));
			if(fileNameHasImageExtension($name)) {
				$thumbnail = $this->linkedThumbnailsMarkup(array($file_handler->getLazyThumbnailUrl($url)));
				$thumbnails .= $makeLinks ? "<a href='$safeUrl' target='_blank' title='$safeName' aria-label='$safeName'>$thumbnail</a>" : $thumbnail;
				$imageNames[] = $safeName;
			} else {
				$fileNames[] = $makeLinks ? "<a href='$safeUrl' target='_blank'>$safeName</a>" : $safeName;
			}
		}
		$text = implode(' | ', $texts);
		if($text !== '') {
			$text = $textWidth ? printSmart(trans($text), $textWidth) : trans($text);
			// HTML can hold links of its own, so it is never searched for URLs
			$text = ($makeLinks AND !$this->treatDataAsHtml()) ? formulize_text_to_hyperlink($text) : $text;
			array_unshift($fileNames, $text);
		}
		// an image is named only when there is nothing else to say what the entry is
		return $thumbnails.implode(' | ', $fileNames ? $fileNames : $imageNames);
	}

}
