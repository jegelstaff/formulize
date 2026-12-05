<?php

if($downloadCalculationsURL AND $downloadCalculationsText) {
	print "
	<div id='exportlink' style='display: none;'>
		<center><p><a href='$downloadCalculationsURL' target='_blank'>$downloadCalculationsText</a></p></center>
	</div>";
}

// in fixed pixel width mode, the column cells wrap their content so the pixel widths hold instead of growing to fit it (see the Lyris style.css)
$fixedColumnsClass = !empty($fixedColumnWidths) ? ' lyris-list-table--fixed-columns' : '';
// in fit to the screen mode, the column cells wrap their content so the table fits the space it has instead of scrolling sideways (see the Lyris style.css)
$fitColumnsClass = !empty($fitColumnWidths) ? ' lyris-list-table--fit-columns' : '';
// when the screen has filters (the quicksearch setting is not "No") and the widths are natural or full (not fixed or fit), the columns get a minimum width, so a narrow column still leaves room to see and use its filter (see the Lyris style.css)
// fit mode leaves it out, since a minimum width on every column is what would make the table wider than a phone
$filterColumnsClass = ($searchesShown AND empty($fixedColumnWidths) AND empty($fitColumnWidths)) ? ' lyris-list-table--filter-columns' : '';

// Introductory text, from the screen's Appearance tab: the administrator's own markup. It is in the entries'
// scrolling area, above the table, so it is there in full when the list opens and scrolls out of the way as
// the reader moves down to the entries, when the column headings reach the top and stay there
$introductoryTextMarkup = $introductoryText ? "<div class='formulize-screen-intro lyris-list__intro ck-content'>$introductoryText</div>" : "";

print "
<div class='lyris-list__body' id='formulize-list-of-entries'>
	$introductoryTextMarkup
	<table class='fz-table lyris-list-table lyris-list-table--cozy$fixedColumnsClass$fitColumnsClass$filterColumnsClass'>
	<thead>";

		if($headersShown) {
			print drawHeaderRow($headers, $checkBoxesShown, $viewEntryLinksShown, $columnWidthStyle, $headingHelpAndLockShown, $lockedColumns, $numberOfInlineCustomButtons, $spacerNeeded);
		}

		if($searchesShown) {

			// the filter row starts open, unless the screen says to hide it until the user opens it ($searchesShown is 2)
			// any choice the user makes with the filter toggle is remembered and applied on load (see bottomtemplate.php)
			$searchRowHidden = $searchesShown == 2 ? ' hidden' : '';
			print "<tr class='lyris-search-row'$searchRowHidden>";

			// the margin column is there only when the list has checkboxes or view entry links, the same as in drawHeaderRow() and listtemplate.php, so the columns line up
			if($checkBoxesShown OR $viewEntryLinksShown) {
				print "<td class='lyris-cb head' id='celladdress_1_margin'>$toggleSearches $searchHelp</td>";
			}

			foreach($columns as $columnNumber=>$elementHandle) {
				print "
					<td class='head column column$columnNumber' id='celladdress_1_$columnNumber'>
						<div class='main-cell-div' id='cellcontents_1_$columnNumber'>
							{${'quickSearch'.$searchTypes[$elementHandle].'_'.$elementHandle}}
						</div>
					</td>";
			}

			while($numberOfInlineCustomButtons > 0) {
				$numberOfInlineCustomButtons--;
				print "<td id='celladdress_1_$columnNumber' class='head'>&nbsp;</td>";
				$columnNumber++;
			}

			if($spacerNeeded) {
				print "<td class='head formulize-spacer'>&nbsp;</td>";
			}

			print "</tr>";

		}

		if($modCalcsButton AND $cancelCalcsButton AND $toggleCalcsButton) {
			print "
			<tr class='lyris-calc-controls'>
				<td class='head' colspan='$colspan'><div class='fz-cluster'>$modCalcsButton $cancelCalcsButton $toggleCalcsButton</div></td>
			</tr>";
		}

print "</thead><tbody>";


// drawHeaderRow creates the HTML for the sticky column headers.
// The Open List Template MUST have a function with this name and these arguments
// if you intend to use the "repeat headers every X rows" feature.
function drawHeaderRow($headers, $checkBoxesShown, $viewEntryLinksShown, $columnWidthStyle, $headingHelpAndLockShown, $lockedColumns, $numberOfInlineCustomButtons, $spacerNeeded) {

	static $headingRowNumber = 0;
	$headingRowNumber++;

	$cells = array();

	if($checkBoxesShown OR $viewEntryLinksShown) {
		$cells[] = "<th class='lyris-cb' id='celladdress_h$headingRowNumber"."_margin'></th>";
	}

	$columnNumber = 0;
	foreach($headers as $elementHandle=>$headingText) {
		$cell = "<th $columnWidthStyle class='column column$columnNumber' id='celladdress_h$headingRowNumber"."_"."$columnNumber' scope='col' aria-sort='".getAriaSort($elementHandle)."'>"
			. clickableSortLink($elementHandle, trans($headingText))
			. "</th>";
		$cells[] = $cell;
		$columnNumber++;
	}

	while($numberOfInlineCustomButtons > 0) {
		$numberOfInlineCustomButtons--;
		$cells[] = "<th $columnWidthStyle id='celladdress_h$headingRowNumber"."_"."$columnNumber' class='head'></th>";
        $columnNumber++;
	}

	if($spacerNeeded) {
		$cells[] = "<th class='formulize-spacer'></th>";
	}

	return "<tr class='lyris-header-row'>".implode("\n", $cells)."</tr>";
}

/**
 * Generate the markup for a clickable sort link in a column header.
 * @param string $elementHandle
 * @param string $clickableContent
 * @return string
 */
function clickableSortLink($elementHandle, $clickableContent) {

	// only the tooltip title is reused from the shared helper; the icon it returns
	// is FontAwesome markup, which Lyris doesn't load, so we build our own SVG below
	list($title,) = getSortTitleAndIcon($elementHandle);

	return "<a class='lyris-th-sort' href='' title='" . htmlspecialchars($title) . "' onclick='sort_data(\"$elementHandle\", event.shiftKey); return false;'>"
		. $clickableContent
		. lyrisSortIndicator($elementHandle)
		. "</a>";
}

/**
 * Build the inline-SVG sort indicator for a Lyris column header. Unsorted but
 * sortable columns get a faint neutral double-arrow (revealed on hover); the
 * active sort column gets a filled accent triangle pointing up for ascending or
 * down for descending. When more than one column is sorted, a small badge shows
 * this column's position in the sort order.
 *
 * @param string $elementHandle - the handle of the element for this column
 * @return string The HTML markup for the sort indicator
 */
function lyrisSortIndicator($elementHandle) {

	$iconSort = "<svg width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round'><path d='m8 4 4-2 4 2'/><path d='M12 2v20'/><path d='m8 20 4 2 4-2'/></svg>";
	$iconAsc  = "<svg width='11' height='11' viewBox='0 0 24 24' fill='currentColor'><path d='M12 6l-7 9h14z'/></svg>";
	$iconDesc = "<svg width='11' height='11' viewBox='0 0 24 24' fill='currentColor'><path d='M12 18l7-9H5z'/></svg>";

	$sortList  = isset($_POST['sort'])  && $_POST['sort']  !== '' ? explode(',', $_POST['sort'])  : array();
	$orderList = isset($_POST['order']) && $_POST['order'] !== '' ? explode(',', $_POST['order']) : array();

	$sortPos = array_search($elementHandle, $sortList);
	if ($sortPos === false) {
		// not sorted, just the faint sortable hint
		return "<span class='lyris-sort-ico' aria-hidden='true'>$iconSort</span>";
	}

	$direction = (isset($orderList[$sortPos]) && $orderList[$sortPos] == 'SORT_DESC') ? $iconDesc : $iconAsc;
	$badge = count($sortList) > 1 ? "<span class='lyris-sort-badge'>" . ($sortPos + 1) . "</span>" : "";

	return "<span class='lyris-sort-ico lyris-sort-ico--active' aria-hidden='true'>$direction$badge</span>";
}

/**
 * Keep track of prior column contents; return 'same-contents-as-prior-cell' if repeated.
 * @param string $content
 * @param int $columnNumber
 * @return string
 */
function checkIfContentIsTheSameAsPrior($content, $columnNumber) {
	static $contents = array();
	$class = '';
	$cleanContents = trim(strip_tags($content));
	if(isset($contents[$columnNumber]) AND $cleanContents === $contents[$columnNumber]) {
		$class = 'same-contents-as-prior-cell';
	} else {
		$contents[$columnNumber] = $cleanContents;
	}
	return $class;
}
