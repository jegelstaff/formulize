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

//THIS FILE HANDLES THE DISPLAY OF FORMS AS GRIDS.  FUNCTIONS CAN BE CALLED FROM ANYWHERE (INTENDED FOR PAGEWORKS MODULE)
//Form must be setup as follows:
//question 1
//question 2
//question 3
//question 4
//question 5
//question 6
//question 7
//etc
//
//To result in display like this (captions passed to function):
//...................| caption for col 1 | caption for col 2 | caption for col 3
//Caption for row 1  | element for q 1   | element for q 2   | element for q 3
//Caption for row 2  | element for q 4   | element for q 5   | element for q 6
//Caption for row 3  | element for q 7   | etc....
//
//Number of rows and columns determined by the captions that are passed.
//Intent is for use with textboxes, to mimic a spreadsheet like display, but could be used with any elements
//
//params:
//$fid -- the form id of the form to use
//$entry_id -- Optional.  An existing entry to display (will self-populate if the form is a single form)
//$rowcaps -- array of row captions
//$colcaps -- array of the column captions
//$orientation -- "horizontal" or "vertical" which controls whether the grid background colours emphasize rows or columns.  Default is horizontal.
//$title -- Optional.  Text to use as title instead of title of form.
//$startID -- Optional. ele_id of the first element in the form that you want to include in the grid.    This is the element that will be used in the q1 position and all subsequent elements will be drawn in their respective places after that.
//$finalCell -- Optional. Array containing HTML to use as the last cell in each row (for totalling, etc).  Each key is for each row in order.  Expectation is the developer would have calculated some values and prepared this HTML in advance.  Must have numeric keys! Should NOT include <td> and </td>
//$finalRow -- Optional. HTML to use as a last row in the table, to show totals, etc.  Expectation is the developer would have calculated some values and prepared this HTML in advance.  Should NOT include <tr> and </tr>
// $calledInternal -- boolean used to indicate whether we need the xoops security token or not.  When called from inside a form using the grid element collection, there will already be a security token associated with the form.

include_once XOOPS_ROOT_PATH.'/modules/formulize/include/common.php';

function displayGrid($fid, $entry_id, $rowcaps, $colcaps, $title="", $orientation="horizontal", $startID="first", $finalCell="", $finalRow="", $calledInternal=false, $screen=null, $headingAtSide="", $elementObject=null, $prevEntry = array()) {

	global $xoopsUser;
	// (the old $numcols total went into the title row's colspan; the grid works
	// out its own tracks further down)
	$numrows = count((array) array_filter($rowcaps, 'nonNullGridRowCaps'));	# count non-null row captions
	if($title == "{FORMTITLE}") {
		$title = trans(getFormTitle($fid));
	} else {
		$title = trans($title);
	}
	$currentURL = getCurrentURL();
	$uid = $xoopsUser ? $xoopsUser->getVar('uid') : '0';
	$mid = getFormulizeModId();
	$gperm_handler =& xoops_gethandler('groupperm');
	$owner = $entry_id == 'new' ? ($xoopsUser ? $xoopsUser->getVar('uid') : 0) : getEntryOwner($entry_id, $fid);
	$member_handler =& xoops_gethandler('member');
	//$owner_groups = $owner ? $member_handler->getGroupsByUser($owner, FALSE) : array(0=>XOOPS_GROUP_ANONYMOUS);
	$data_handler = new formulizeDataHandler($fid);
	$owner_groups = $owner ? $data_handler->getEntryOwnerGroups($entry_id) : array(0=>XOOPS_GROUP_ANONYMOUS);
	$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);

	if(!$calledInternal) {
		if(!$scheck = security_check($fid, $entry_id, $uid, $owner, $groups, $mid, $gperm_handler)) {
			print formulize_noPermissionMessage();
			return;
		}
	}

	// determine if the form is a single entry form and so whether an entry already exists for this form...
	$single_result = getSingle($fid, $uid, $groups, $member_handler, $gperm_handler, $mid);
	$single = $single_result['flag'];
	if($single AND !$entry_id) { $entry_id = $single_result['entry']; }
	if(!$entry_id) { $entry_id = "new"; }
	$ele_value = $elementObject->getVar('ele_value');
	$gridCount = count(explode(",", $ele_value[1])) * count(explode(",", $ele_value[2]));
	$element_ids_query = elementsInGrid($startID, $fid, $gridCount); // returns all possible candidate elements, actual elements determined in loop below

	// initialize form
	if(!$calledInternal) {
		print $GLOBALS['xoopsSecurity']->getTokenHTML();
	}

	// start buffering the output
	ob_start();

	// ---------------------------------------------------------------------
	// Work out the shape of the grid before drawing anything. A CSS grid
	// container has to know how many column tracks it needs up front, and
	// whether there is a leading row-caption track or a trailing final-cell
	// track, so all of that is decided here rather than while drawing.
	// (issue #119 - this element used to render as a <table>.)
	// ---------------------------------------------------------------------
	$elementRenderer = new formulizeElementRenderer($elementObject);
	$idForm = is_object($elementObject) ? $elementObject->getVar('id_form') : $fid;

	$columnCaptions = array();
	$haveColumnCaptions = false;
	foreach($colcaps as $thiscap) {
		$thiscap = trim($elementRenderer->formulize_replaceReferencesAndVariables($thiscap, $entry_id, $idForm));
		$columnCaptions[] = $thiscap;
		if(preg_replace('/[\s]+/mu', '', $thiscap) != '') {
			$haveColumnCaptions = true;
		}
	}

	$rowCaptions = array();
	$haveRowCaptions = false;
	foreach($rowcaps as $thiscap) {
		$thiscap = trim($elementRenderer->formulize_replaceReferencesAndVariables($thiscap, $entry_id, $idForm));
		$rowCaptions[] = $thiscap;
		if(preg_replace('/[\s]+/mu', '', $thiscap) != '') {
			$haveRowCaptions = true;
		}
	}

	// Only draw a header band when it has something in it. The old table always
	// drew an empty leading cell when the heading was above the grid; in a CSS
	// grid that is a zero width track plus a gap, which pushes the first real
	// column in from the left edge of the field for no reason.
	$showRowHeaderColumn = ($numrows > 1 OR $haveRowCaptions);
	$showColumnHeaderRow = $haveColumnCaptions;
	$hasFinalColumn = is_array($finalCell);
	$dataColumnCount = count((array) $colcaps);

	// A stable id so the caption can name the grid for assistive technology.
	static $gridInstanceCount = 0;
	$gridInstanceCount++;
	$gridDomId = is_object($elementObject)
		? "de_".$idForm."_".$entry_id."_".$elementObject->getVar('ele_id')
		: "formulize-grid-".$gridInstanceCount;
	$captionId = $gridDomId."-grid-caption";

	// role="table" rather than role="grid": role="grid" is a composite widget
	// and commits the author to a full arrow-key navigation model with a roving
	// tabindex, which this element does not have - its cells are reached with
	// Tab, like any other run of form fields. role="table" keeps the row and
	// header relationships the <table> used to give assistive technology
	// without promising keyboard behaviour that is not implemented.
	$gridClasses = "formulize-grid";
	$gridClasses .= $headingAtSide ? " formulize-grid--heading-at-side" : " formulize-grid--heading-above";
	$gridClasses .= $showRowHeaderColumn ? " formulize-grid--has-row-headers" : "";
	$gridClasses .= $hasFinalColumn ? " formulize-grid--has-final-column" : "";
	$gridClasses .= ($orientation == "vertical") ? " formulize-grid--shade-columns" : " formulize-grid--shade-rows";

	$accessibleName = trim(strip_tags(html_entity_decode($title, ENT_QUOTES, 'UTF-8')));
	$gridAria = " role=\"table\"";
	if($accessibleName != '') {
		$gridAria .= $headingAtSide
			? " aria-label=\"".htmlspecialchars($accessibleName, ENT_QUOTES, 'UTF-8')."\""
			: " aria-labelledby=\"$captionId\"";
	}

	// The caption sits outside the grid container so that it is not a grid item
	// and does not need a column track of its own.
	if(!$headingAtSide AND $accessibleName != '') {
		print "<div class=\"formulize-grid-caption formulize-grid__caption\" id=\"$captionId\">$title</div>\n";
	}
	if($headingAtSide) {
		$gridContents[0] = $title;
	}
	// data-formulize-grid, and data-formulize-grid-element on the cells, are for redrawGridAroundFields() in conditional.js
	print "<div class=\"$gridClasses\" data-formulize-grid=\"$gridDomId\"$gridAria style=\"--formulize-grid-data-columns: $dataColumnCount;\">\n";

	// draw the column caption band
	if($showColumnHeaderRow) {
		print "<div class=\"formulize-grid__row formulize-grid__row--head\" role=\"row\">\n";
		if($showRowHeaderColumn) {
			print "<div class=\"formulize-grid__cell formulize-grid__cell--corner head\" role=\"cell\"></div>\n";
		}
		$class = "head";
		foreach($columnCaptions as $thiscap) {
			if($headingAtSide) {
				$cellClass = "head";
			} else {
				if($orientation == "vertical" AND $class == "even") { // only alternate columns
					$class = "odd";
				} elseif($orientation == "vertical") {
					$class = "even";
				}
				$cellClass = $class;
			}
			print "<div class=\"formulize-grid__cell formulize-grid__cell--columnheader $cellClass\" role=\"columnheader\">$thiscap</div>\n";
		}
		if($hasFinalColumn) { // blank header for the final column if there is such a thing
			print "<div class=\"formulize-grid__cell formulize-grid__cell--corner head\" role=\"cell\"></div>\n";
		}
		print "</div>\n";
	}

	// draw regular rows
	$class = "head";
	$row_index = 0;
	$ele_index = 0;
	foreach($rowCaptions as $thiscap) {
		if($orientation == "horizontal" AND $class == "even") {
			$class = "odd";
		} elseif($orientation == "horizontal") {
			$class = "even";
		} else {
			$class = "head";
		}
		$rowStripeClass = ($orientation == "horizontal") ? " formulize-grid__row--$class" : "";
		print "<div class=\"formulize-grid__row$rowStripeClass\" role=\"row\">\n";
		if($showRowHeaderColumn) {
			$rowHeaderClass = $headingAtSide ? "head" : $class;
			print "<div class=\"formulize-grid__cell formulize-grid__cell--rowheader $rowHeaderClass\" role=\"rowheader\">$thiscap</div>\n";
		}
		foreach($colcaps as $thiscolcap) {
			if($orientation == "vertical" AND $class == "even") {
				$class = "odd";
			} elseif($orientation == "vertical") {
				$class = "even";
			}
			// a grid with no starting element, or with more cells than the form has elements after its start, has cells with nothing in them
			if(!isset($element_ids_query[$ele_index])) {
				print "<div class=\"formulize-grid__cell $class\" role=\"cell\">\n</div>\n";
				$ele_index++;
				continue;
			}
			$elementInGridId = $element_ids_query[$ele_index];
			$deReturnValue = displayElement("", $elementInGridId, $entry_id, false, $screen, $prevEntry, false);
			if(is_array($deReturnValue)) {
				$form_ele = $deReturnValue[0];
				$isDisabled = $deReturnValue[1];
			} else {
				$form_ele = $deReturnValue;
				$isDisabled = false;
			}
			$renderedCell = is_object($form_ele) ? $form_ele->render() : '';
			print "<div class=\"formulize-grid__cell $class\" data-formulize-grid-element=\"".intval($elementInGridId)."\"".formulize_gridCellVersionAttribute("de_{$idForm}_{$entry_id}_{$elementInGridId}", $renderedCell)." role=\"cell\">\n";
			print formulize_gridCellLabel($elementInGridId, $renderedCell).$renderedCell;
			print "</div>\n";
			catalogueGridElement($elementInGridId, $entry_id, $elementObject, $form_ele, $prevEntry, $screen);
			$ele_index++;
		}
		if($hasFinalColumn) { // draw final cell values if they exist
			if($orientation == "vertical") {
				$class = "head";
			}
			$finalCellContents = isset($finalCell[$row_index]) ? $finalCell[$row_index] : "";
			print "<div class=\"formulize-grid__cell formulize-grid__cell--final $class\" role=\"cell\">$finalCellContents</div>\n";
		}
		print "</div>\n";
		$row_index++;
	}

	// draw final row if necessary. NOTE: $finalRow is developer supplied HTML. It
	// used to be the inside of a <tr>, ie: a series of <td> cells. In the grid it
	// needs to be a series of <div class="formulize-grid__cell" role="cell"> elements
	// instead.
	if($finalRow) {
		print "<div class=\"formulize-grid__row formulize-grid__row--final\" role=\"row\">$finalRow</div>\n";
	}
	print "</div>";
	$gridContents[1] = trans(ob_get_clean());
	if($headingAtSide === "") { // if $headingAtSide is "" (not false) then we print out the grid contents here.  Only pass back contents if $headingAtSide is specified as true or false (presumably by the formdisplay.php file), since otherwise for backwards compatibility we need to printout contents here because that's what the behaviour used to be.
		print $gridContents[1];
	} elseif($headingAtSide) {
		return $gridContents;
	} else {
		return $gridContents[1];
	}


}

/**
 * Catalogue an element as belonging to a certain grid, and generate any necessary validation javascript for picking up later
 * @param int $elementId The id number of the element that we're cataloguing, that appears inside a grid
 * @param int $entry_id The id number of the entry the grid is being rendered in, or 'new' for entries that haven't been saved yet.
 * @param string $containerElementMarkupName The identifier as used in the DOM for the grid that contains this element
 * @param object $formObjectPreppedForRender The object ready for adding to the form object that will be rendered (ie: xoopsFormLabel, xoopsFormText, etc)
 * @param array $prevEntry Optional. The canonical values in this entry which should be taken into account when rendering grid elements. Generated in formdisplay.php or elementdisplay.php.
 * @param object $screen Optional. The screen that the grid is being rendered in, if any
 * @return Nothing
 */
function catalogueGridElement($elementId, $entry_id, $containingGridElementIdOrObject, $formObjectPreppedForRender, $prevEntry = array(), $screen = null) {
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$gridElementObject = is_a($containingGridElementIdOrObject, 'formulizeElement') ? $containingGridElementIdOrObject : $element_handler->get($containingGridElementIdOrObject);
	$elementInGridObject = $element_handler->get($elementId);
	$fid = $elementInGridObject->getVar('id_form');
	$elementInGridMarkupName = "de_{$fid}_{$entry_id}_{$elementId}";
	$containerElementMarkupName = "de_{$fid}_{$entry_id}_{$gridElementObject->getVar('ele_id')}";
	$GLOBALS['elementsInGridsAndTheirContainers'][$elementId] = $containerElementMarkupName;
	$gridDisplayConditions = $gridElementObject->getVar('ele_filtersettings');
	$gridHasDisplayConditions = (isset($gridDisplayConditions[0]) AND is_array($gridDisplayConditions[0]) AND count($gridDisplayConditions[0]) > 0);
	if($formObjectPreppedForRender === null) {
		// the grid is hidden, so nothing in it was drawn, and this is what catalogues what the element depends on. Its options are catalogued by the disembodied render below.
		elementIsAllowedForUserInEntry($elementInGridObject, $entry_id, renderedElementMarkupName: $elementInGridMarkupName, screen: $screen);
	}
	// setup validation javascript with conditional structure, if the containing grid has display conditions
	if($gridHasDisplayConditions) {
		catalogConditionalElement($elementInGridMarkupName, array_unique($gridDisplayConditions[0]), $screen);
		makePlaceholderForConditionalElement($elementInGridObject, $entry_id, $prevEntry, $screen); // don't actually put the placeholder into the form being compiled, because the containing grid is all we need. Just need to do book keeping for JS.
	// or setup validation JS from the object we just rendered
	} elseif(is_object($formObjectPreppedForRender)) {
		if($js = $formObjectPreppedForRender->renderValidationJS()) {
			$GLOBALS['formulize_renderedElementsValidationJS'][strval($GLOBALS['formulize_thisRendering'] ?? '')][$elementInGridMarkupName] = wrapValidationJSInPresenceCheck($js, $elementInGridMarkupName, $elementId);
		}
	// or if there isn't an object just rendered, then do a disembodied render
	} else {
		list($js, $markupName) = validationJSFromDisembodiedElementRender($elementInGridObject, $entry_id, $prevEntry, $screen);
		if($js) {
			$GLOBALS['formulize_renderedElementsValidationJS'][strval($GLOBALS['formulize_thisRendering'] ?? '')][$elementInGridMarkupName] = wrapValidationJSInPresenceCheck($js, $markupName, $elementId);
		}
	}
	// everything the element depends on has been catalogued now, by drawing it or by the disembodied render. displayForm() can leave a single handle here.
	$governingElements = (array) ($GLOBALS['formulize_renderedElementHasConditions'][$elementInGridMarkupName] ?? array());
	if($gridHasDisplayConditions) {
		removeFromConditionalCatalogue($elementInGridMarkupName); // only need to be in for generating the JS, otherwise, we don't want them here so that they don't add unnecessary complexity to the conditional event processing JS, since it's their container that matters for events.
	}
	// catalogue the containing grid as conditional, if this element has disabled conditions, so that the grid will re-render if the disabled conditions for this element change
	$elementInGridDisabledConditions = $elementInGridObject->getVar('ele_disabledconditions');
	if(isset($elementInGridDisabledConditions[0]) AND is_array($elementInGridDisabledConditions[0]) AND count($elementInGridDisabledConditions[0]) > 0 ) {
		catalogConditionalElement($containerElementMarkupName, array_unique($elementInGridDisabledConditions[0]), $screen);
	}
	// catalogue the containing grid against everything else that what's in it depends on: whatever this element depends on, and any
	// { } references in the grid's captions. Then it's redrawn when those change, without losing what's been entered in it. See
	// redrawGridAroundFields() in conditional.js. And if the grid is hidden, those values are sent when it appears, so it's right from the start.
	$governingElements = array_unique(array_merge($governingElements, formulize_gridCaptionReferences($gridElementObject)));
	if(count($governingElements) > 0) {
		catalogConditionalElement($containerElementMarkupName, $governingElements, $screen, true);
	}
}

/**
 * When what's in a grid cell depends on the values of other elements, such as the options in a linked list with a filter, mark the cell with a
 * fingerprint of what's in it. When the grid is redrawn, the page keeps what's been entered in the cell unless this has changed. Cells with only
 * display conditions, or none, don't get one, so what's been entered in them is always kept. That's the same difference catalogConditionalElement()
 * makes for elements that aren't in a grid. Call this after the element has been drawn, since that's what catalogues it.
 * @param string $elementInGridMarkupName The element's markup name, ie: de_FID_ENTRYID_ELEMENTID
 * @param string $renderedCell What's in the cell
 * @return string An HTML attribute with a leading space, or an empty string
 */
function formulize_gridCellVersionAttribute($elementInGridMarkupName, $renderedCell) {
	if(($GLOBALS['formulize_elementIsSimpleDisplayCondition'][$elementInGridMarkupName] ?? true) !== false) {
		return '';
	}
	// an autocomplete's options go in a file with a new name each time, so its fingerprint goes by what's in the file
	$renderedCell = preg_replace_callback('/formulize_(linked)?Options_\d+/', function($match) {
		$options = @file_get_contents(XOOPS_ROOT_PATH.'/cache/'.$match[0]);
		return $options ? md5(str_replace($match[0], '', $options)) : '';
	}, $renderedCell);
	return ' data-formulize-cell-version="'.md5($renderedCell).'"';
}

/**
 * Find the elements that a grid's row and column captions refer to with { } references
 * @param object $gridElementObject The grid
 * @return array The handles of the elements
 */
function formulize_gridCaptionReferences($gridElementObject) {
	$ele_value = $gridElementObject->getVar('ele_value');
	$handles = array();
	if(preg_match_all('/\{([^{}]+)\}/', $ele_value[1].','.$ele_value[2], $references)) {
		foreach($references[1] as $reference) {
			if($referenceElementObject = _getElementObject($reference)) {
				$handles[] = $referenceElementObject->getVar('ele_handle');
			}
		}
	}
	return $handles;
}

// THIS FUNCTION TAKES THE ELE_VALUE SETTINGS FOR A GRID AND RETURNS ALL THE NECESSARY PARAMS READY FOR PASSING TO THE DISPLAYGRID FUNCTION
// ALSO WORKS OUT THE NUMBER OF ELEMENTS THAT CAN BE ENTERED INTO THIS GRID
function compileGrid($element) {

	$ele_value = $element->getVar('ele_value');

	// 0 is heading
	// 1 is row captions
	// 2 is col captions
	// 3 is shading
	// 4 is first element

	switch($ele_value[0]) {
		case "caption":
			global $myts;
			if(!$myts){
				$myts =& MyTextSanitizer::getInstance();
			}
			// call the text sanitizer, first try to convert HTML chars, and if there were no conversions, then do a textarea conversion to automatically make links clickable
			$ele_caption = trans($element->getVar('ele_caption'));
			$htmlCaption = $myts->undoHtmlSpecialChars($ele_caption);
			if($htmlCaption == $ele_caption) {
				$ele_caption = $myts->displayTarea($ele_caption);
			} else {
				$ele_caption = $htmlCaption;
			}
			$toreturn[] = $ele_caption;
			break;
		case "form":
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$formObject = $form_handler->get($element->getVar('id_form'));
			$toreturn[] = $formObject->getVar('title');
			break;
		case "none":
			$toreturn[] = "";
			break;
	}

	$toreturn[] = explode(",", $ele_value[1]);
	$toreturn[] = explode(",", $ele_value[2]);

	$toreturn[] = $ele_value[3];

	$toreturn[] = $ele_value[4];

	// number of cells in this grid
	$toreturn[] = count((array) $toreturn[1]) * count((array) $toreturn[2]);

	return $toreturn;
}

/**
 * Takes a grid element and renders it, returning something ready to go into a xoops form object
 * @param object $elementObject The grid element we are adding to the form
 * @param int|string $entry_id The id number of the entry the grid is being rendered in, or 'new' for entries that haven't been saved yet.
 * @param array $prevEntry Optional. The canonical values in this entry which should be taken into account when rendering grid elements. Generated in formdisplay.php or elementdisplay.php.
 * @param object $screen Optional. The screen that the grid is being rendered in, if any
 * @return mixed Returns the element ready to be added to the form, either an object suitable for the addElement method, or a string suitable for the insertBreakFormulize method.
 */
function renderGrid($elementObject, $entry_id = 'new', $prevEntry = null, $screen = null) {
	$ele_value = $elementObject->getVar('ele_value');
	$fid = $elementObject->getVar('id_form');
	$renderedElementMarkupName = "de_".$fid."_".$entry_id."_".$elementObject->getVar('ele_id');
	list($grid_title, $grid_row_caps, $grid_col_caps, $grid_background, $grid_start, $grid_count) = compileGrid($elementObject);
	$headingAtSide = ($ele_value[5] AND $grid_title) ? true : false; // if there is a value for ele_value[5], then the heading should be at the side, otherwise, grid spans form width as it's own chunk of HTML
	$gridContents = displayGrid($fid, $entry_id, $grid_row_caps, $grid_col_caps, $grid_title, $grid_background, $grid_start, "", "", true, $screen, $headingAtSide, $elementObject, $prevEntry); // also sets the $GLOBALS['elementsInGridsAndTheirContainers'] which references the elements that were rendered into the grid
	if($headingAtSide) { // grid contents is the two bits for the xoopsformlabel when heading is at side, otherwise, it's just the contents for the break
		$gridElement = new XoopsFormLabel($gridContents[0], $gridContents[1], $renderedElementMarkupName);
		// if any of the elements in the grid are required, mark as required so we get the asterisk - but only
		// counting the ones the user can actually fill in. An asterisk beside a read-only cell is a promise the
		// form cannot keep, and on a grid whose elements are all disabled it is pure noise.
		if(gridHasRequiredElements($grid_start, $fid, $grid_count, $entry_id, $screen)) {
			$gridElement->setRequired();
		}
		$gridElement->formulize_element = $elementObject;
		return $gridElement; // object
	} else {
		return $gridContents; // string
	}
}

/**
 * This function gets the elements that are included in a grid
 * A grid's starting element is stored by its id. Before dbversion 40 it could also be a caption, a handle, or the id of
 * an element in another form after cloning, and patch 023 converted those.
 * A start that isn't an element in the form, such as 'none' after the starting element was deleted, gives no elements.
 * @param int|string $startID The starting element id, or 'first' to start at the first element in the form
 * @param int $fid The form id number
 * @param int $gridCount Optional. Recommended! The number of elements that will be included in the grid. If left out, returns a list of all possible elements after the start element.
 * @param boolean $requiredOnly Optional. A boolean to indicate whether we should limit the search to required elements (elements marked as required for users)
 * @return array Returns an array of the element ids of the elements in the grid
 */
function elementsInGrid($startID, $fid, $gridCount = 0, $requiredOnly = false) {
	static $cachedGridElements = array();
	$requiredOnly = $requiredOnly ? 1 : 0; // make a number, nicer for the array
	$fid = intval($fid);
	if(!isset($cachedGridElements[$fid][$startID][$gridCount][$requiredOnly])) {
		global $xoopsDB;
		// figure out where we are supposed to start in the form
		$order_query = array();
		if($startID === "first") { // the element with the lowest weight
			$order_query = q("SELECT ele_order FROM " . $xoopsDB->prefix("formulize") . " WHERE id_form=$fid ORDER BY ele_order LIMIT 0,1");
		} elseif(is_numeric($startID) AND intval($startID) > 0) {
			$order_query = q("SELECT ele_order FROM " . $xoopsDB->prefix("formulize") . " WHERE id_form=$fid AND ele_id=".intval($startID));
		}
		$starting_order = isset($order_query[0]['ele_order']) ? $order_query[0]['ele_order'] : null;
		if($starting_order === null) {
			$cachedGridElements[$fid][$startID][$gridCount][$requiredOnly] = array();
			return array();
		}
		$starting_order = intval($starting_order);
		$required = $requiredOnly ? "ele_required = 1 AND" : "";
		$limitCondition = $gridCount ? " LIMIT 0, ".intval($gridCount) : "";
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($fid);
		$element_ids_result = q("SELECT ele_id FROM " . $xoopsDB->prefix("formulize") . " WHERE $required ele_order >= '$starting_order' AND id_form='$fid' AND ele_id IN (".implode(",",$formObject->getVar('elements')).") AND ele_type != 'grid' ORDER BY ele_order $limitCondition", 'ele_id', true);
		$cachedGridElements[$fid][$startID][$gridCount][$requiredOnly] = $element_ids_result;
	}
	return $cachedGridElements[$fid][$startID][$gridCount][$requiredOnly];
}

/**
 * This function checks elements from the start through the count, and returns true if any are required
 *
 * An element that renders read-only is not counted: it cannot be filled in, so it must not make the grid
 * display a required marker.
 *
 * @param int $startID The starting element ID (could be some other legacy format too, yuck)
 * @param int $grid_count The number of elements that will be included in the grid
 * @param int $fid The form id number
 * @param int|string $entry_id Optional. The entry the grid is being rendered in, or 'new'. Needed to work out whether each element is disabled.
 * @param object $screen Optional. The screen the grid is being rendered in, if any.
 * @return boolean Returns true if any of the elements to be included are required and interactive. Otherwise, false.
 */
function gridHasRequiredElements($startID, $fid, $grid_count, $entry_id = 'new', $screen = null) {
	$requiredElements = true;
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	foreach(elementsInGrid($startID, $fid, $grid_count, $requiredElements) as $requiredElementId) {
		if(!$elementObject = $element_handler->get($requiredElementId)) {
			continue;
		}
		if(!elementIsDisabledForUserInEntry($elementObject, $entry_id, "de_{$fid}_{$entry_id}_{$requiredElementId}", false, $screen)) {
			return true; // at least one required element in this grid can actually be filled in
		}
	}
	return false;
}

function nonNullGridRowCaps($var) {
    if(trim($var) != "") {
        return true;
    } else {
        return false;
    }
}

/**
 * A label for the box in a grid cell, hidden on screen and read by screen readers. The cell has no label of its own, so without
 * this the boxes in a grid all sound the same, and there's nothing to tell them apart but their position. The label is the
 * element's caption, which is what it's called everywhere else. A grid's column headings can be blank, so they won't do.
 * Only for a single box, a list or a text area: radio buttons and checkboxes already have a label for each option.
 *
 * @param int $elementId The element in the cell
 * @param string $renderedCell What the cell shows, which has the box in it
 * @return string The label, or nothing if there's no single box to label, ie: the element is shown as text because it's disabled
 */
function formulize_gridCellLabel($elementId, $renderedCell) {
	if(!$elementObject = _getElementObject($elementId)) {
		return '';
	}
	if(!preg_match_all('/<(input|select|textarea)\b([^>]*)>/i', $renderedCell, $fields, PREG_SET_ORDER)) {
		return '';
	}
	foreach($fields as $field) {
		$type = preg_match('/\btype\s*=\s*[\'"]?([a-z]+)/i', $field[2], $typeMatch) ? strtolower($typeMatch[1]) : '';
		if(strtolower($field[1]) == 'input' AND in_array($type, array('hidden', 'radio', 'checkbox', 'button', 'submit', 'reset', 'image'))) {
			continue;
		}
		if(!preg_match('/\bid\s*=\s*[\'"]([^\'"]+)[\'"]/i', $field[2], $idMatch)) {
			return '';
		}
		$caption = trim(strip_tags(html_entity_decode((string) $elementObject->getVar('ele_caption'), ENT_QUOTES, 'UTF-8')));
		if($caption === '') {
			return '';
		}
		return "<label class=\"fz-sr-only\" for=\"".htmlspecialchars($idMatch[1])."\">".htmlspecialchars($caption)."</label>";
	}
	return '';
}
