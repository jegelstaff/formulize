<?php
###############################################################################
##     Formulize - configurable data management, reporting, and workflows    ##
##                Copyright (c) 2026 The Formulize Project                   ##
###############################################################################
##  This program is free software; you can redistribute it and/or modify     ##
##  it under the terms of the GNU General Public License as published by     ##
##  the Free Software Foundation; either version 2 of the License, or        ##
##  (at your option) any later version.                                      ##
##  See the GNU General Public License for more details.                     ##
###############################################################################

if (!defined("XOOPS_ROOT_PATH")) {
    die("XOOPS root path not defined");
}

include_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions.php';
include_once XOOPS_ROOT_PATH . '/modules/formulize/include/extract.php';

// The viewer (Lightbox 3, v1.4.0) from jsDelivr, pinned to the version with its integrity hashes. The copy in
// libraries/lightbox3 is byte-identical, and is used when the screen's Viewer setting says so.
define('FORMULIZE_PHOTOGALLERY_VIEWER_CDN', 'https://cdn.jsdelivr.net/npm/lightbox3@1.4.0/dist/');
define('FORMULIZE_PHOTOGALLERY_VIEWER_JS_HASH', 'sha256-mk9LanifA/0s4jGe+A9U7EK9U0MGzaWZF+00y5YsBVU=');
define('FORMULIZE_PHOTOGALLERY_VIEWER_CSS_HASH', 'sha256-2oAD+gVOFjyLs9CQYzXB992ya5tgD5Fi6LoqSjxC9vI=');

/**
 * Plain text from a stored value. Stored text is sometimes entity-encoded, more than once. The result is plain
 * text: escape it before it goes into HTML.
 */
function formulize_photoGalleryPlain($value, $keepLines = false) {
    if (is_array($value)) {
        $value = implode(', ', $value);
    }
    $value = (string) $value;
    for ($i = 0; $i < 3; $i++) {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $value = strip_tags(preg_replace('#<br\s*/?>|</p>#i', "\n", $value));
    return trim(preg_replace($keepLines ? '/[^\S\n]+/u' : '/\s+/u', ' ', $value));
}

/**
 * Width and height of an uploaded file, or array(0, 0) when it is not one of this site's uploads.
 */
function formulize_photoGallerySize($path) {
    $root = realpath(XOOPS_ROOT_PATH . '/uploads');
    $real = realpath($path);
    if (!$root OR !$real OR strpos($real, $root . DIRECTORY_SEPARATOR) !== 0) {
        return array(0, 0);
    }
    $size = @getimagesize($real);
    return $size ? array((int) $size[0], (int) $size[1]) : array(0, 0);
}

/**
 * The entry ids picked by hand, as a list of integers
 */
function formulize_photoGalleryPickedIds($screen) {
    preg_match_all('/\d+/', (string) $screen->getVar('picked_entries', 'n'), $found);
    return array_values(array_unique(array_filter(array_map('intval', $found[0]))));
}

/**
 * A date as the site's language writes it in full, or an empty string when the value is not a date
 */
function formulize_photoGalleryDate($value) {
    if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)/', (string) $value, $m) OR !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return '';
    }
    $time = mktime(12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]);
    if (class_exists('IntlDateFormatter')) {
        $formatter = new IntlDateFormatter(defined('_LANGCODE') ? _LANGCODE : 'en', IntlDateFormatter::LONG, IntlDateFormatter::NONE, date_default_timezone_get());
        if ($formatted = $formatter->format($time)) {
            return $formatted;
        }
    }
    return date('F j, Y', $time);
}

/**
 * One entry of a form, as the data layer lets the current visitor see it: security_check() for the entry and
 * the group filters applied by gatherDataset(). Returns false when they may not see it or it is not there.
 */
function formulize_photoGalleryVisibleEntry($fid, $entryId, $handles) {
    if (!$fid OR !$entryId OR !security_check($fid, $entryId)) {
        return false;
    }
    $data = gatherDataset($fid, array($fid => $handles), array(0 => array('AND', 'entry_id/**/' . intval($entryId) . '/**/=')), frid: 0);
    $entry = $data ? reset($data) : false;
    return is_array($entry) ? $entry : false;
}

/**
 * What is printed above and below the photos, from the entry that describes the gallery. Each part is empty when
 * it is not set, has no value, or the visitor may not see it.
 *
 * @return array 'date' and 'description' as plain text, 'links' as a list of array('text', 'url') in plain text
 */
function formulize_photoGalleryDetails($screen) {
    $details = array('date' => '', 'description' => '', 'links' => array());
    $fid = intval($screen->getVar('details_form'));
    $entryId = intval($screen->getVar('details_entry'));
    if (!$fid OR !$entryId) {
        return $details;
    }
    $elements = array();
    foreach (array('date', 'description', 'link') as $part) {
        $elementObject = _getElementObject($screen->getVar($part . '_element'));
        if ($elementObject AND intval($elementObject->getVar('fid')) == $fid) {
            $elements[$part] = $elementObject;
        }
    }
    if (!$elements) {
        return $details;
    }
    $handles = array();
    foreach ($elements as $elementObject) {
        $handles[] = $elementObject->getVar('ele_handle');
    }
    if (!$entry = formulize_photoGalleryVisibleEntry($fid, $entryId, $handles)) {
        return $details;
    }
    if (isset($elements['date'])) {
        $details['date'] = formulize_photoGalleryDate(formulize_photoGalleryPlain(getValue($entry, $elements['date']->getVar('ele_handle'))));
    }
    if (isset($elements['description'])) {
        $details['description'] = formulize_photoGalleryPlain(getValue($entry, $elements['description']->getVar('ele_handle')), true);
    }
    if (isset($elements['link'])) {
        $handle = $elements['link']->getVar('ele_handle');
        $label = trim((string) $screen->getVar('link_label', 'n'));
        $source = formulize_linkedSourceParts($elements['link']);
        if (!empty($source[0])) {
            // a linked element: one link for each entry it points at that the visitor may see
            $linkedFid = intval($source[0]);
            $linkScreen = false;
            if ($screen->getVar('link_screen')) {
                $screen_handler = xoops_getmodulehandler('screen', 'formulize');
                $linkScreen = $screen_handler->get(intval($screen->getVar('link_screen')));
                if ($linkScreen AND intval($linkScreen->getVar('fid')) != $linkedFid) {
                    $linkScreen = false;
                }
            }
            $raw = getValue($entry, $handle, raw: true);
            preg_match_all('/\d+/', is_array($raw) ? implode(',', $raw) : (string) $raw, $found);
            foreach (array_unique(array_filter(array_map('intval', $found[0]))) as $linkedId) {
                if (!$linked = formulize_photoGalleryVisibleEntry($linkedFid, $linkedId, array($source[1]))) {
                    continue;
                }
                $text = formulize_photoGalleryPlain(getValue($linked, $source[1]));
                if ($text === '') {
                    continue;
                }
                $url = '';
                if ($linkScreen) {
                    $url = formulize_buildAlternateURL(formulize_alternateURLParts($linkScreen, $linkedId));
                    if (!$url) {
                        $url = XOOPS_URL . '/modules/formulize/index.php?sid=' . intval($linkScreen->getVar('sid')) . '&ve=' . $linkedId;
                    }
                }
                $details['links'][] = array('text' => $text, 'url' => $url);
            }
        } else {
            // a web address held as text: only web and site addresses become links
            $url = formulize_photoGalleryPlain(getValue($entry, $handle));
            if (preg_match('#^(https?://|/(?!/))#i', $url)) {
                $details['links'][] = array('text' => $url, 'url' => $url);
            }
        }
    }
    return $details;
}

/**
 * "Photos by A, B and C." from the credits of the photos shown, each name once, in name order. Plain text.
 */
function formulize_photoGalleryCreditLine($credits) {
    $names = array();
    foreach ($credits as $name) {
        if ($name !== '') {
            $names += array(mb_strtolower($name, 'UTF-8') => $name);
        }
    }
    if (!$names) {
        return '';
    }
    ksort($names, SORT_NATURAL);
    $last = array_pop($names);
    return sprintf(_formulize_PHOTOGALLERY_CREDIT_LINE, $names ? sprintf(_formulize_PHOTOGALLERY_CREDIT_LAST, implode(', ', $names), $last) : $last);
}

/**
 * Draw a Photo Gallery screen.
 *
 * Only what is drawn is gathered: the one form, with no connected forms (frid 0), and only the photo, caption,
 * credit and sort elements. Rules and hand-picked entries are both gathered with gatherDataset(), so the group
 * filters and the form's other access rules apply to both, and the photo files themselves are served by
 * download.php, which checks them again.
 *
 * @param formulizePhotoGalleryScreen $screen
 */
function displayPhotoGallery($screen) {
    $fid = intval($screen->getVar('fid'));
    $photoElement = _getElementObject($screen->getVar('photo_element'));
    if (!$photoElement) {
        print '<div class="fz-empty"><p>' . _formulize_PHOTOGALLERY_NO_PHOTO_ELEMENT . '</p></div>';
        return;
    }
    $photoHandle = $photoElement->getVar('ele_handle');
    $photoEleId = intval($photoElement->getVar('ele_id'));
    $handles = array($photoHandle);
    $captionHandle = $creditHandle = $sortHandle = '';
    foreach (array('caption' => &$captionHandle, 'credit' => &$creditHandle, 'sort' => &$sortHandle) as $setting => &$target) {
        if ($elementObject = _getElementObject($screen->getVar($setting . '_element'))) {
            $target = $elementObject->getVar('ele_handle');
            $handles[] = $target;
        }
    }
    unset($target);
    $elementHandles = array($fid => $handles);

    $sortField = $sortHandle ? $sortHandle : 'entry_id';
    $rules = $screen->getVar('fundamental_filters');
    $hasRules = (is_array($rules) AND !empty($rules[0]));
    $picks = formulize_photoGalleryPickedIds($screen);

    // the rules: with none and no picks either, the whole form
    $entries = array();
    if ($hasRules OR !$picks) {
        $filter = $hasRules ? array('fundamental_filters' => $rules, 'active_filters' => array()) : '';
        foreach (gatherDataset($fid, $elementHandles, $filter, frid: 0, sortField: $sortField) as $entry) {
            if (is_array($entry) AND ($ids = getEntryIds($entry, $fid)) AND isset($ids[0])) {
                $entries[intval($ids[0])] = $entry;
            }
        }
    }
    // the hand-picked entries, added after the rules' entries, and shown only when the data layer lets this visitor see them
    if ($picks) {
        $terms = array();
        foreach ($picks as $pick) {
            $terms[] = 'entry_id/**/' . $pick . '/**/=';
        }
        $pickFilter = array(0 => array(0 => 'OR', 1 => implode('][', $terms)));
        foreach (gatherDataset($fid, $elementHandles, $pickFilter, frid: 0, sortField: 'entry_id') as $entry) {
            if (is_array($entry) AND ($ids = getEntryIds($entry, $fid)) AND isset($ids[0]) AND !isset($entries[intval($ids[0])])) {
                $entries[intval($ids[0])] = $entry;
            }
        }
    }

    $photos = array();
    $credits = array();
    $n = 0;
    foreach ($entries as $entryId => $entry) {
        $n++;
        $info = getValue($entry, $photoHandle, raw: true);
        if (is_string($info)) {
            $info = @unserialize($info, array('allowed_classes' => false));
        }
        if (!is_array($info) OR empty($info['name'])) {
            continue; // no file in this entry
        }
        $large = XOOPS_URL . '/modules/formulize/download.php?element=' . $photoEleId . '&entry_id=' . $entryId;
        list($width, $height) = formulize_photoGallerySize(XOOPS_ROOT_PATH . '/uploads/formulize_' . $fid . '_' . $entryId . '_' . $photoEleId . '/' . basename($info['name']));
        $caption = $captionHandle ? formulize_photoGalleryPlain(getValue($entry, $captionHandle), true) : '';
        $credit = $creditHandle ? formulize_photoGalleryPlain(getValue($entry, $creditHandle)) : '';
        // The viewer inserts its caption as HTML, so each value is escaped here, and the finished block again for the attribute
        $lines = array();
        if ($caption !== '') {
            $lines[] = nl2br(htmlspecialchars($caption), false);
        }
        if ($credit !== '') {
            $lines[] = '<small>' . sprintf(_formulize_PHOTOGALLERY_CREDIT, htmlspecialchars($credit)) . '</small>';
        }
        $credits[] = $credit;
        $photos[] = array(
            'large' => $large,
            'thumb' => $large . '&size=thumb',
            'width' => $width,
            'height' => $height,
            'ratio' => ($width AND $height) ? number_format($width / $height, 4, '.', '') : '1.5000',
            'alt' => $caption !== '' ? $caption : sprintf(_formulize_PHOTOGALLERY_PHOTO_N, $n),
            'caption' => implode('<br>', $lines),
        );
    }

    $title = trim((string) $screen->getVar('gallery_title', 'n'));
    if ($title === '') {
        $title = (string) $screen->getVar('title', 'n');
    }
    $sid = intval($screen->getVar('sid'));
    $large = ($screen->getVar('thumbnail_size', 'n') == 'large');
    $viewerLocal = ($screen->getVar('viewer_source', 'n') == 'local');
    $assetBase = XOOPS_URL . '/modules/formulize/templates/';
    $details = formulize_photoGalleryDetails($screen);
    $creditLine = $screen->getVar('show_credit_line') ? formulize_photoGalleryCreditLine($credits) : '';
    // the related links, printed above the photos and again below them
    $linkLabel = trim((string) $screen->getVar('link_label', 'n'));
    $linkLines = '';
    foreach ($details['links'] as $link) {
        $linkText = htmlspecialchars($link['text']);
        $linkLines .= '<p>' . ($linkLabel !== '' ? htmlspecialchars(formulize_photoGalleryPlain($linkLabel)) . ' ' : '')
            . ($link['url'] ? '<a class="fz-font-semibold" href="' . htmlspecialchars($link['url']) . '">' . $linkText . '</a>' : $linkText) . '</p>';
    }
    ?>
<link rel="stylesheet" href="<?php print $assetBase; ?>css/photogallery.css?v=5">
<div class="formulize-photogallery fz-stack fz-pb-5" id="formulize-photogallery-<?php print $sid; ?>">
    <div class="fz-stack fz-gap-1">
        <h1><?php print htmlspecialchars(formulize_photoGalleryPlain($title)); ?></h1>
<?php if ($details['date']) { ?>
        <p class="fz-text-sm fz-text-muted"><?php print htmlspecialchars($details['date']); ?></p>
<?php } if ($creditLine AND !$details['description']) { ?>
        <p class="fz-text-sm fz-text-muted"><?php print htmlspecialchars($creditLine); ?></p>
<?php } ?>
    </div>
<?php if ($details['description']) { ?>
    <div class="fz-prose"><p><?php print nl2br(htmlspecialchars($details['description']), false); ?></p></div>
<?php if ($creditLine) { ?>
    <p class="fz-text-sm fz-text-muted"><?php print htmlspecialchars($creditLine); ?></p>
<?php } } ?>
<?php if ($photos) { ?>
    <div class="fz-toolbar">
        <div class="fz-toolbar__start"><div class="fz-stack fz-gap-1"><?php print $linkLines; ?></div></div>
        <div class="fz-toolbar__end fz-ms-auto" role="group" aria-label="<?php print htmlspecialchars(_formulize_PHOTOGALLERY_SIZE_LABEL); ?>">
            <button type="button" class="fz-btn fz-btn--sm<?php print $large ? '' : ' fz-btn--primary'; ?>" data-size="standard" aria-pressed="<?php print $large ? 'false' : 'true'; ?>"><?php print _formulize_PHOTOGALLERY_SIZE_STANDARD; ?></button>
            <button type="button" class="fz-btn fz-btn--sm<?php print $large ? ' fz-btn--primary' : ''; ?>" data-size="large" aria-pressed="<?php print $large ? 'true' : 'false'; ?>"><?php print _formulize_PHOTOGALLERY_SIZE_LARGE; ?></button>
        </div>
    </div>
    <ul class="formulize-photogallery-grid<?php print $large ? ' formulize-photogallery-large' : ''; ?> fz-list-none fz-m-0 fz-p-0">
<?php foreach ($photos as $photo) { ?>
        <li class="fz-m-0 fz-p-0" style="--r: <?php print $photo['ratio']; ?>">
            <a href="<?php print htmlspecialchars($photo['large']); ?>" data-lightbox="photogallery-<?php print $sid; ?>" data-caption="<?php print htmlspecialchars($photo['caption']); ?>" data-alt="<?php print htmlspecialchars($photo['alt']); ?>"<?php if ($photo['width']) { print ' data-width="' . $photo['width'] . '" data-height="' . $photo['height'] . '"'; } ?>>
                <img src="<?php print htmlspecialchars($photo['thumb']); ?>" alt="<?php print htmlspecialchars($photo['alt']); ?>" loading="lazy" decoding="async">
            </a>
        </li>
<?php } ?>
    </ul>
<?php if ($linkLines) { ?>
    <div class="fz-stack fz-gap-1"><?php print $linkLines; ?></div>
<?php } ?>
<?php } else { ?>
    <div class="fz-empty">
        <p class="fz-empty__title"><?php print _formulize_PHOTOGALLERY_NONE_TITLE; ?></p>
        <p><?php print _formulize_PHOTOGALLERY_NONE; ?></p>
    </div>
<?php if ($linkLines) { ?>
    <div class="fz-stack fz-gap-1"><?php print $linkLines; ?></div>
<?php } } ?>
</div>
<?php if ($photos) {
    if ($viewerLocal) { ?>
<link rel="stylesheet" href="<?php print XOOPS_URL; ?>/libraries/lightbox3/lightbox3.css?v=1.4.0">
<script src="<?php print XOOPS_URL; ?>/libraries/lightbox3/lightbox3.min.js?v=1.4.0"></script>
<?php } else { ?>
<link rel="stylesheet" href="<?php print FORMULIZE_PHOTOGALLERY_VIEWER_CDN; ?>lightbox3.css" integrity="<?php print FORMULIZE_PHOTOGALLERY_VIEWER_CSS_HASH; ?>" crossorigin="anonymous">
<script src="<?php print FORMULIZE_PHOTOGALLERY_VIEWER_CDN; ?>lightbox3.min.js" integrity="<?php print FORMULIZE_PHOTOGALLERY_VIEWER_JS_HASH; ?>" crossorigin="anonymous"></script>
<?php } ?>
<script src="<?php print $assetBase; ?>js/photogallery.js?v=2"></script>
<?php }
}
