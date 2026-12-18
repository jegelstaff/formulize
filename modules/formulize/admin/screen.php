<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2010 Freeform Solutions                  ##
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
##  URL: http://www.formulize.org                           ##
##  Project: Formulize                                                       ##
###############################################################################

// this file gets all the data about applications, so we can display the Settings/forms/relationships tabs for applications

include_once XOOPS_ROOT_PATH."/modules/formulize/include/functions.php";
include_once XOOPS_ROOT_PATH."/modules/formulize/class/multiPageScreen.php";

$form_handler = xoops_getmodulehandler('forms', 'formulize');
$framework_handler = xoops_getmodulehandler('frameworks', 'formulize');
$screen_id = $_GET['sid'];
// screen settings data
$settings = array();

$aid = isset($_GET['aid']) ? intval($_GET['aid']) : 0;
$form_id = intval($_GET['fid']);

// get all passcodes for other screens
// generate a potential new passcode for this screen
$passcode_handler = xoops_getmodulehandler('passcode', 'formulize');
$settings['existingPasscodes'] = $passcode_handler->getOtherScreenPasscodes($screen_id);
$settings['newPasscode'] = $passcode_handler->generatePasscode();
$settings['passcodes'] = $passcode_handler->getThisScreenPasscodes($screen_id);

$config_handler = xoops_gethandler('config');
$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
$settings['embeddingAllowed'] = formulize_embeddingAllowed(); // a new screen has this question too
$settings['screenTypes'] = formulize_getScreenTypes();
// The box for the websites that can embed the screen also shows the site-wide websites, which are not
// stored with the screen, so it has room for them on top of the 1000 characters the screen can store.
$siteFrameAncestorsText = implode("\n", formulize_siteFrameAncestors());
$settings['embedOriginsMaxLength'] = 1000 + ($siteFrameAncestorsText === '' ? 0 : strlen($siteFrameAncestorsText) + 1);
if ($screen_id == "new") {
    $settings['type'] = 'listOfEntries';
    $settings['frid'] = 0;
    $settings['useToken'] = $formulizeConfig['useToken'];
    $settings['anonNeedsPasscode'] = 1;
    $settings['embedOrigins'] = htmlspecialchars(formulize_screenEmbedOriginsForEditing(''));
    $screenName = "New screen";
		$screen_handle = "";
} else {
    $screen_handler = xoops_getmodulehandler('screen', 'formulize');
    $screen = $screen_handler->get($screen_id);
    if (null == $screen) {
        // not a valid screen ID, so redirect to the Formulize main page
        header("location: ".XOOPS_URL."/modules/formulize/application.php?id=all");
        die;
    }

    $settings['type'] = $screen->getVar('type');
    $settings['frid'] = $screen->getVar('frid');
    $settings['useToken'] = $screen->getVar('useToken');
    $settings['anonNeedsPasscode'] = $screen->getVar('anonNeedsPasscode');
    // escaped for display, because this one holds whatever the administrator typed, valid or not
    // The site-wide websites come first, then the screen's own. They apply to the screen anyway, and
    // are taken back out when the screen is saved - see formulize_screenEmbedOriginsForSaving()
    $settings['embedOrigins'] = htmlspecialchars(formulize_screenEmbedOriginsForEditing($screen->getVar('embedOrigins', 'n')));
    // the note about ignored entries is written in one place and shown wherever such a list is
    // edited, so the preferences page and this page say the same thing in the same words
    $settings['embedOriginsWarning'] = formulize_embedOriginsWarningHtml($screen->getVar('embedOrigins', 'n'));
    // the ready-made iframe and script for the host page, with this screen's own address already in
    // it, so nobody has to assemble one by hand or remember what has to be on the end of the URL.
    // The site's address is a placeholder, since which address is right depends on who will use the
    // screen - see formulize_screenEmbedCode()
    $settings['embedCode'] = formulize_screenEmbedCode($screen);
    $settings['embedCodeAddressDesc'] = sprintf(_AM_SCREEN_SETTINGS_EMBED_CODE_ADDRESS_DESC, FORMULIZE_ADDRESS_PLACEHOLDER, htmlspecialchars(XOOPS_URL));
	$settings['alternateURLsOn'] = $formulizeConfig['formulizeRewriteRulesEnabled'];
    if($settings['alternateURLsOn']) {
        // the address the screen is reached at: the one saved for it, or otherwise its id
        $settings['rewriteruleAddress'] = htmlspecialchars(formulize_alternateURLAddressForScreen($screen));
        $settings['rewriteruleElement'] = $screen->getVar('rewriteruleElement');
        $settings['rewriteruleSimple'] = $screen->getVar('rewriteruleSimple');
        $settings['rewriteruleShortElement'] = $screen->getVar('rewriteruleShortElement');
        $formObject = $form_handler->get($form_id);
        $elementColheads = $formObject->getVar('elementColheads');
        $settings['rewriteruleElements'][0] = 'Entry ID';
        foreach($formObject->getVar('elementCaptions') as $elementId=>$elementLabel) {
            $elementLabel = $elementColheads[$elementId] ? $elementColheads[$elementId] : $elementLabel;
            $settings['rewriteruleElements'][$elementId] = $elementLabel;
        }
        $settings['rewriteruleShortElements'] = array(0 => _AM_SCREEN_SETTINGS_URL_SHORT_ELEMENT_NONE) + array_diff_key($settings['rewriteruleElements'], array(0 => ''));
    }

    if ($settings['type'] == 'listOfEntries') {
        $screen_handler = xoops_getmodulehandler('listOfEntriesScreen', 'formulize');
    } else if ($settings['type'] == 'form') {
        $screen_handler = xoops_getmodulehandler('formScreen', 'formulize');
    } else if ($settings['type'] == 'multiPage') {
        $screen_handler = xoops_getmodulehandler('multiPageScreen', 'formulize');
    } else if ($settings['type'] == 'template') {
        $screen_handler = xoops_getmodulehandler('templateScreen', 'formulize');
    } else if ($settings['type'] == 'calendar') {
        $screen_handler = xoops_getmodulehandler('calendarScreen', 'formulize');
    } else if ($settings['type'] == 'map') {
        $screen_handler = xoops_getmodulehandler('mapScreen', 'formulize');
    } else if ($settings['type'] == 'photoGallery') {
        $screen_handler = xoops_getmodulehandler('photoGalleryScreen', 'formulize');
    }
    $screen = $screen_handler->get($screen_id);

    $screenName = $screen->getVar('title');
		$screen_handle = $screen->getVar('screen_handle');
    $form_id = $screen->form_id();

    $adminPage["template"] = "ABC, mellonfarmers!";
}

if (!$aid) {
    $appName = "Forms with no app";
} else {
  $application_handler = xoops_getmodulehandler('applications','formulize');
    $appObject = $application_handler->get($aid);
    $appName = $appObject->getVar('name');
}

if ($form_id != "new") {
    $formObject = $form_handler->get($form_id);
    $formName = $formObject->getVar('title');
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
    $singleentry = resolveEffectiveSingle($formObject->getVar('single'), $groups);
}

$elements = array();

$includePrimaryRelationship = true;
$relationshipsIncludingThisForm = $framework_handler->getFrameworksByForm($form_id, $includePrimaryRelationship);
if(isset($relationshipsIncludingThisForm[-1])) {
    $frameworks = $relationshipsIncludingThisForm;
} else {
    // must include primary relationship regardless of whether the form is involved or not
    // and merging or unshifting into the array would screw things up ID wise. The + operator might work, since there wouldn't be duplicates in the array?
    $frameworks = array($framework_handler->get(-1)); // start with primary relationship
    foreach($relationshipsIncludingThisForm as $thisFrid=>$relationshipObject) {
        $frameworks[$thisFrid] = $relationshipObject;
    }
}
$relationships = $framework_handler->formatFrameworksAsRelationships($frameworks);
$relationshipsIncludingThisForm = $framework_handler->formatFrameworksAsRelationships($relationshipsIncludingThisForm);

$relationshipSettings = array(
  'relationships' => $relationships,
  'relationshipsIncludingThisForm' => $relationshipsIncludingThisForm,
  'type' => $settings['type']
);

if ($screen_id != 'new') {
  $relationshipSettings['frid'] = $screen->getVar('frid');
  $templates = array();
  $templates['selectedTheme'] =  $screen->getVar('theme');
}

// prepare data for sub-page
if ($screen_id != "new" && $settings['type'] == 'listOfEntries') {
  // display data
  $templates['toptemplate'] = htmlspecialchars((string) $screen->getTemplate('toptemplate', $screen->getVar('theme')));
  $templates['bottomtemplate'] = htmlspecialchars((string) $screen->getTemplate('bottomtemplate', $screen->getVar('theme')));
  $templates['listtemplate'] = htmlspecialchars((string) $screen->getTemplate('listtemplate', $screen->getVar('theme')));
  $templates['openlisttemplate'] = htmlspecialchars((string) $screen->getTemplate('openlisttemplate', $screen->getVar('theme')));
  $templates['closelisttemplate'] = htmlspecialchars((string) $screen->getTemplate('closelisttemplate', $screen->getVar('theme')));
  $templates['usingTemplates'] = ($templates['toptemplate'] OR $templates['bottomtemplate'] OR $templates['listtemplate'] OR $templates['openlisttemplate'] OR $templates['closelisttemplate']);

  // view data
  // gather all the available views
  // setup an option list of all views, as well as one just for the currently selected Framework setting
  $formObj = $form_handler->get($form_id, true); // true causes all elements to be included even if they're not visible.
  $selectedFramework = $settings['frid'];
  $views = $formObj->getVar('views');
  $viewNames = $formObj->getVar('viewNames');
  $viewFrids = $formObj->getVar('viewFrids');
  $viewPublished = $formObj->getVar('viewPublished');
  $viewOptions = array();
  $limitViewOptions = array();
  $viewOptions['blank'] = _AM_FORMULIZE_SCREEN_LOE_BLANK_DEFAULTVIEW;
  $viewOptions['mine'] = _AM_FORMULIZE_SCREEN_LOE_DVMINE;
  $viewOptions['group'] = _AM_FORMULIZE_SCREEN_LOE_DVGROUP;
  $viewOptions['all'] = _AM_FORMULIZE_SCREEN_LOE_DVALL;
  $viewOptionsC = array();
  for($i=0;$i<count((array) $views);$i++) {
      if (!$viewPublished[$i]) { continue; }
      $viewOptionsC[$views[$i]] = $viewNames[$i];
  }
  $limitViewOptions['allviews'] = _AM_FORMULIZE_SCREEN_LOE_DEFAULTVIEWLIMIT;
  asort($viewOptionsC);
  $limitViewOptions += $viewOptionsC;
  $viewOptions += $viewOptionsC;
  unset($limitViewOptions['blank']);
  // get the available screens
  $viewentryscreenOptions = generateViewEntryScreenOptions($selectedFramework, $form_id);

    $screen_handler = xoops_getmodulehandler('listOfEntriesScreen', 'formulize');
    $screen = $screen_handler->get($screen_id);
    $adv = $screen->getVar('advanceview');

    $advanceViewSelected = array();
    $index = 0;
    foreach($adv as $id=>$arr) {
        $advanceViewSelected[$index]["column"] = $arr[0];
        $advanceViewSelected[$index]["text"] = $arr[1];
        $advanceViewSelected[$index]["sort"] = $arr[2];
        $advanceViewSelected[$index]["searchtype"] = $arr[3];
        $index++;
    }

  // included file sets up $elementOptions, $elementOptionsFid, $elementAdvanceViewOptions, and maybe some other variables relied upon below
  include XOOPS_ROOT_PATH.'/modules/formulize/admin/generateTemplateElementHandleHelp.php';
  $templates['variabletemplatehelp'] = $listTemplateHelp;

  $entries = array();
  $entries['advanceviewoptions'] = array(0=>_AM_ELE_SELECT_NONE)+array(
        'creation_uid'=>_formulize_DE_CREATED,
        'mod_uid'=>_formulize_DE_LASTMOD,
        'creation_datetime'=>_formulize_DE_CALC_CREATEDATE,
        'mod_datetime'=>_formulize_DE_CALC_MODDATE,
				'creator_email'=>_formulize_DE_CALC_CREATOR_EMAIL,
				'owner_groups'=>_formulize_DE_CALC_OWNERGROUPS)+$elementOptions; // add a 0 value default to the element list
  $entries['advanceviewsearchtypeoptions'] = formulizeHandler::listScreenSearchTypeLabels();
  // what each one is, for the help beside the Search Interface heading
  $entries['advanceviewsearchtypedescriptions'] = array_values(array_unique(formulizeHandler::listScreenSearchTypeDescriptions()));
  // what each column's search interface becomes when it is chosen for a row, see formulizeBindColumnSearchDefaults() in formulize-admin.js
  $entries['columnsearchdefaults'] = json_encode(formulize_columnSearchDefaults(array_keys($entries['advanceviewoptions'])));
  $entries['dateonlysearchtypes'] = json_encode(formulizeHandler::dateOnlySearchTypes());
  $entries['timeonlysearchtypes'] = json_encode(formulizeHandler::timeOnlySearchTypes());
  $entries['advanceview'] = $advanceViewSelected;
  $entries['defaultview'] = $screen->getVar('defaultview');
  // Convert to arrays if a legacy value
  if(!is_array($entries['defaultview'])) {
    $entries['defaultview'] = array(XOOPS_GROUP_USERS => FORMULIZE_QUERY_SCOPE_GLOBAL);
  }
  $entries['viewoptions'] = $viewOptions;
  $entries['usecurrentviewlist'] = $screen->getVar('usecurrentviewlist');
  $entries['limitviewoptions'] = $limitViewOptions;
  $entries['limitviews'] = $screen->getVar('limitviews');
  $entries['useworkingmsg'] = $screen->getVar('useworkingmsg');
  $entries['usescrollbox'] = $screen->getVar('usescrollbox');
  $entries['entriesperpage'] = $screen->getVar('entriesperpage');
  $entries['viewentryscreenoptions'] = $viewentryscreenOptions;
  $entries['viewentryscreen'] = $screen->getVar('viewentryscreen');
  $entries['frid'] = $settings['frid'];

  // add fundamental filter conditions... cannot have _ in the DOM element name (second param)
  $entries['fundamentalfilters'] = formulize_createFilterUI($screen->getVar('fundamental_filters'), "fundamentalfilters", $screen->getVar('fid'), "form-3", $screen->getVar('frid'));

  // headings data
  $headings = array();
  $headings['useheadings'] = $screen->getVar('useheadings');
  $headings['usenumberofentries'] = $screen->getVar('usenumberofentries');
  $headings['usetogglerepeatdata'] = $screen->getVar('usetogglerepeatdata');
  $headings['repeatheaders'] = $screen->getVar('repeatheaders');
  $headings['usesearchcalcmsgs'] = $screen->getVar('usesearchcalcmsgs');
  $headings['usesearch'] = $screen->getVar('usesearch');
  $headings['columnwidth'] = $screen->getVar('columnwidth') ? $screen->getVar('columnwidth') : formulizeListOfEntriesScreen::DEFAULT_FIXED_COLUMN_WIDTH;
  $headings['columnwidthmode'] = $screen->getVar('columnwidthmode') ? $screen->getVar('columnwidthmode') : 'natural';
  $headings['textwidth'] = $screen->getVar('textwidth');
  $headings['usecheckboxes'] = $screen->getVar('usecheckboxes');
  $headings['useviewentrylinks'] = $screen->getVar('useviewentrylinks');
  $headings['editdestination'] = $screen->getVar('editdestination') ? $screen->getVar('editdestination') : 'screen';
  $headings['elementoptions'] = $elementOptions;
  $headings['hiddencolumns'] = $screen->getVar('hiddencolumns');
  $headings['decolumns'] = $screen->getVar('decolumns');
  $headings['dedisplay'] = $screen->getVar('dedisplay');
  $headings['desavetext'] = $screen->getVar('desavetext');

  // buttons data
  $buttons = array();
  $buttons['useaddupdate'] = $screen->getVar('useaddupdate');
  $buttons['useaddmultiple'] = $screen->getVar('useaddmultiple');
  $buttons['useaddproxy'] = $screen->getVar('useaddproxy');
  $buttons['useexport'] = $screen->getVar('useexport');
  $buttons['useimport'] = $screen->getVar('useimport');
  $buttons['usenotifications'] = $screen->getVar('usenotifications');
  $buttons['usechangecols'] = $screen->getVar('usechangecols');
  $buttons['usecalcs'] = $screen->getVar('usecalcs');
  $buttons['useadvcalcs'] = $screen->getVar('useadvcalcs');
  $buttons['useexportcalcs'] = $screen->getVar('useexportcalcs');
  $buttons['useadvsearch'] = $screen->getVar('useadvsearch');
  $buttons['useclone'] = $screen->getVar('useclone');
  $buttons['usedelete'] = $screen->getVar('usedelete');
  $buttons['useselectall'] = $screen->getVar('useselectall');
  $buttons['useclearall'] = $screen->getVar('useclearall');
  $buttons['usereset'] = $screen->getVar('usereset');
  $buttons['usesave'] = $screen->getVar('usesave');
  $buttons['usedeleteview'] = $screen->getVar('usedeleteview');
	$buttons['usechangeowner'] = $screen->getVar('usechangeowner');

  // custom button data
  $custom = array();
  $applyToOptions = array('inline'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_INLINE, 'selected'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_SELECTED, 'all'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_ALL, 'new'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEW, 'new_per_selected'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEWPERSELECTED);
	// $allFids set in generateTemplateElementHandleHelp.php included above. Yuck.
  if (count((array) $allFids) > 1) {
    foreach ($allFids as $i=>$thisFid) {
      if ($thisFid == $form_id) { continue; } // don't treat the current form as if it's an 'other' form
      $applyToOptions['new_'.$thisFid] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEW_OTHER . printSmart($allFidObjs[$thisFid]->getVar('title'), 20) . "'";
      $applyToOptions['new_per_selected_'.$thisFid] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEW_OTHER . printSmart($allFidObjs[$thisFid]->getVar('title'), 20) . _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEWPERSELECTED_OTHER;
    }
  }
  $applyToOptions['custom_code'] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_CODE;
	$applyToOptions['custom_code_once'] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_CODE_ONCE;
  $applyToOptions['custom_html'] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_HTML;
  $custom['applytoOptions'] = $applyToOptions;
  if (is_array($screen->getVar('customactions'))) {
    foreach($screen->getVar('customactions') as $buttonId=>$buttonData) {
      $custom['custombuttons'][$buttonId]['content'] = $buttonData;
      $custom['custombuttons'][$buttonId]['content']['id'] = $buttonId; // add id to the date for the template
      $custom['custombuttons'][$buttonId]['name'] = $buttonData['handle'];
      $custom['custombuttons'][$buttonId]['groups'] = unserialize((string) $buttonData['groups']);
      foreach($buttonData as $key=>$value) {
        if (is_numeric($key)) { // effects have numeric keys
          if ($buttonData['applyto'] == 'custom_code') {
						$filename = "custom_code_".$key."_".$buttonData['handle']."_".$screen_handle.".php";
						$custom['custombuttons'][$buttonId]['content'][$key]['code'] = file_get_contents(XOOPS_ROOT_PATH.'/modules/formulize/code/'.$filename);
            $custom['custombuttons'][$buttonId]['content'][$key]['description'] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_CODE_DESC;
					} elseif($buttonData['applyto'] == 'custom_code_once') {
						$filename = "custom_code_".$key."_".$buttonData['handle']."_".$screen_handle.".php";
						$custom['custombuttons'][$buttonId]['content'][$key]['code'] = file_get_contents(XOOPS_ROOT_PATH.'/modules/formulize/code/'.$filename);
            $custom['custombuttons'][$buttonId]['content'][$key]['description'] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_CODE_ONCE_DESC;
          } elseif ($buttonData['applyto'] == 'custom_html') {
						$filename = "custom_html_".$key."_".$buttonData['handle']."_".$screen_handle.".php";
						$custom['custombuttons'][$buttonId]['content'][$key]['html'] = file_get_contents(XOOPS_ROOT_PATH.'/modules/formulize/code/'.$filename);
            $custom['custombuttons'][$buttonId]['content'][$key]['description'] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_HTML_DESC;
          } else {
            if (strstr($buttonData['applyto'], "new_per_selected_")) {
              $thisEffectFid = substr($buttonData['applyto'], 17);
            } elseif (strstr($buttonData['applyto'], "new_")) {
              $thisEffectFid = substr($buttonData['applyto'], 4);
            } else {
              $thisEffectFid = $form_id;
            }
            $custom['custombuttons'][$buttonId]['content'][$key]['elementOptions'] = $elementOptionsFid[$thisEffectFid]; // add element options from the appropriate form to each effect, for passing to the template
            $custom['custombuttons'][$buttonId]['content'][$key]['actionOptions'] = array('replace'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_REPLACE, 'remove'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_REMOVE, 'append'=>_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_APPEND); // add the apply to options to each effect for sending to the template
            $custom['custombuttons'][$buttonId]['content'][$key]['description'] = _AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_DESC;
          }
        }
      }
    }
  }
}

if ($screen_id != "new" && $settings['type'] == 'multiPage') {
    // parallel entry options for showing previous entries in another form (or entries of some other defined type, but previous entries are what this was made for)
    // Previous entries are meant to be in another form.  To begin with, that form must have the same captions as this form does, but later on there will be some broader capabilities to specify the parallel elements.
    $fe_paraentryform = new xoopsFormSelect(_AM_FORMULIZE_SCREEN_PARAENTRYFORM, 'paraentryform', $screen->getVar('paraentryform'), 1, false);
    $formHandler =& xoops_getmodulehandler('forms');
    $allFormObjects = $formHandler->getAllForms();
    $allFormOptions = array();
    foreach($allFormObjects as $thisFormObject) {
        $allFormOptions[$thisFormObject->getVar('id_form')] = printSmart($thisFormObject->getVar('title'));
    }

    // setup all the elements in this form for use in the listboxes
    include_once XOOPS_ROOT_PATH . "/modules/formulize/class/forms.php";
		$frid = $screen->getVar("frid");


    // get page titles
    $pageTitles = $screen->getVar("pagetitles");
    $elements = $screen->getVar("pages");
    $conditions = $screen->getVar("conditions");

    // get details of each page
    $pages = array();
    for($i=0;$i<count((array) $pageTitles);$i++) {
        $pages[$i]['name'] = $pageTitles[$i];
        $pages[$i]['content']['index'] = $i;
        $pages[$i]['content']['number'] = $i+1;
        $pages[$i]['content']['title'] = $pageTitles[$i];
        list($pages[$i]['content']['pageItemTypeTitle'], $pages[$i]['content']['elements']) = generateElementInfoForScreenPage($elements[$i], $form_id, $frid);
    }

    // options data
    $multipageOptions = array();
    $multipageOptions['reloadblank'] = $screen->getVar('reloadblank') ? "blank" : "entry";
    $multipageOptions['allformoptions'] = $allFormOptions;
    $multipageOptions['paraentryform'] = $screen->getVar('paraentryform');
    $multipageOptions['paraentryrelationship'] = $screen->getVar('paraentryrelationship');
    $multipageOptions['donedest'] = $screen->getVar('donedest');
    // a screen with no done destination of its own sends people back where they came from
    $multipageOptions['donedestmode'] = trim((string) $screen->getVar('donedest', 'n')) === '' ? 'back' : 'url';
    foreach(array('showtabs', 'showprevbutton', 'showsavebutton', 'showclosebutton', 'shownextbutton', 'showpageselector', 'showpageindicator', 'showpagetitles') as $uiOption) {
        $multipageOptions[$uiOption] = $screen->getUIOption($uiOption) ? 'checked' : '';
    }
    // a screen with text for its Thank You page always has one - see formulizeHandler::upsertMultiPageScreen()
    $multipageOptions['thankstextexists'] = !formulize_authoredTextIsEmpty($screen->getVar('thankstext', 'n'));
    $multipageOptions['showthankspage'] = ($multipageOptions['thankstextexists'] OR !$screen->getVar('finishisdone')) ? 'checked' : '';
    $buttonText = $screen->getVar('buttontext');
    $multipageOptions['thankyoulinktext'] = (is_array($buttonText) AND isset($buttonText['thankyoulinktext'])) ? $buttonText['thankyoulinktext'] : '';
    $multipageOptions['thankyoulinktext'] = htmlspecialchars(trim((string) $multipageOptions['thankyoulinktext']) !== '' ? $multipageOptions['thankyoulinktext'] : trans(_formulize_DMULTI_CONTINUE)); // goes in a value attribute
    $multipageOptions['prevButtonText'] = (is_array($buttonText) AND $buttonText['prevButtonText']) ? $buttonText['prevButtonText'] : '';
    $multipageOptions['leaveButtonText'] = (is_array($buttonText) AND $buttonText['leaveButtonText']) ? $buttonText['leaveButtonText'] : '';
    $multipageOptions['saveButtonText'] = (is_array($buttonText) AND $buttonText['saveButtonText']) ? $buttonText['saveButtonText'] :  '';
    $multipageOptions['finishButtonText'] = (is_array($buttonText) AND $buttonText['finishButtonText']) ? $buttonText['finishButtonText'] : '';
    $multipageOptions['nextButtonText'] = (is_array($buttonText) AND $buttonText['nextButtonText']) ? $buttonText['nextButtonText'] : '';
		$multipageOptions['closeButtonText'] = (is_array($buttonText) AND $buttonText['closeButtonText']) ? $buttonText['closeButtonText'] : '';
    $multipageOptions['printableViewButtonText'] = (is_array($buttonText)) ? $buttonText['printableViewButtonText'] : '';
    $multipageOptions['printall'] = $screen->getVar('printall');
    $multipageOptions['displaycolumns'] = $screen->getVar('displaycolumns') == 1 ? "onecolumn" : "twocolumns";
    $multipageOptions['column1width'] = $screen->getVar('column1width') ? $screen->getVar('column1width') : '20%';
    $multipageOptions['column2width'] = $screen->getVar('column2width') ? $screen->getVar('column2width') : 'auto';


    // text data
    $multipageText = array();
    // stored exactly as typed, so escape once for the textarea, which shows it as it was typed
    $multipageText['introtext'] = htmlspecialchars((string) $screen->getVar('introtext', 'n'));
    $multipageText['thankstext'] = htmlspecialchars((string) $screen->getVar('thankstext', 'n'));
    // the help names <?php, which has to show as typed
    $multipageText['introtextdesc'] = htmlspecialchars(_AM_FORMULIZE_SCREEN_INTRO_DESC);
    $multipageText['thankstextdesc'] = htmlspecialchars(_AM_FORMULIZE_SCREEN_THANKS_DESC);

    // template data
    updateMultipageTemplates($screen);
    $templates['toptemplate'] =  htmlspecialchars((string) $screen->getTemplate('toptemplate', $screen->getVar('theme')));
    $templates['bottomtemplate'] = htmlspecialchars((string) $screen->getTemplate('bottomtemplate', $screen->getVar('theme')));
    $templates['elementtemplate1'] = htmlspecialchars((string) $screen->getTemplate('elementtemplate1', $screen->getVar('theme')));
    $templates['elementtemplate2'] = htmlspecialchars((string) $screen->getTemplate('elementtemplate2', $screen->getVar('theme')));
    $templates['elementcontainero'] = htmlspecialchars((string) $screen->getTemplate('elementcontainero', $screen->getVar('theme')));
    $templates['elementcontainerc'] = htmlspecialchars((string) $screen->getTemplate('elementcontainerc', $screen->getVar('theme')));
    $templates['usingTemplates'] = ($templates['toptemplate'] OR $templates['bottomtemplate'] OR $templates['elementtemplate1'] OR $templates['elementtemplate2'] OR $templates['elementcontainero'] OR $templates['elementcontainerc']);

    // pages data
    $multipagePages = array();
    $multipagePages['pages'] = $pages;
		$frid = $screen->getVar("frid");
    $element_list = multiPageScreen_addToOptionsList($form_id, $frid);
    $multipageOptions['element_list'] = $element_list;
    $multipageOptions['elementdefaults'] = $screen->getVar('elementdefaults');

    // build the list of forms for the manual form-order UI, only relevant when multiple related forms are unified into this screen
    $multipageOptions['formorder_list'] = array();
    if($frid) {
        $framework_handler = xoops_getModuleHandler('frameworks', 'formulize');
        $frameworkObject = $framework_handler->get($frid);
        $unifiedFids = $frameworkObject->getUnifiedDisplayFids($form_id);
        if(count($unifiedFids) > 1) {
            // apply any saved order: saved fids first (those still valid), then any remaining forms in canonical order (so newly connected forms still appear)
            $savedFormOrder = $screen->getVar('formorder');
            $orderedFids = array();
            if(is_array($savedFormOrder)) {
                foreach($savedFormOrder as $savedFid) {
                    if(in_array($savedFid, $unifiedFids) AND !in_array($savedFid, $orderedFids)) {
                        $orderedFids[] = $savedFid;
                    }
                }
            }
            foreach($unifiedFids as $unifiedFid) {
                if(!in_array($unifiedFid, $orderedFids)) {
                    $orderedFids[] = $unifiedFid;
                }
            }
            foreach($orderedFids as $orderedFid) {
                $formObject = new formulizeForm($orderedFid);
                $multipageOptions['formorder_list'][$orderedFid] = printSmart(trans(strip_tags($formObject->title)), 60);
            }
        }
    }


}

if ($screen_id != "new" && $settings['type'] == 'form') {
		$frid = $screen->getVar("frid");
		$element_list = multiPageScreen_addToOptionsList($form_id, $frid);
    $options = array();
    $options['donedest'] = $screen->getVar('donedest');
    $options['savebuttontext'] = $screen->getVar('savebuttontext');
    $options['saveandleavebuttontext'] = $screen->getVar('saveandleavebuttontext');
    $options['alldonebuttontext'] = $screen->getVar('alldonebuttontext');
    $options['printableviewbuttontext'] = $screen->getVar('printableviewbuttontext');
    $options['displayheading'] = $screen->getVar('displayheading');
    $options['reloadblank'] = $screen->getVar('reloadblank') ? "blank" : "entry";
    $options['leavebehaviour'] = $screen->getVar('donedest') ? "url" : "default";
    $options['displaycolumns'] = $screen->getVar('displaycolumns') == 1 ? "onecolumn" : "twocolumns";
    $options['column1width'] = $screen->getVar('column1width') ? $screen->getVar('column1width') : '20%';
    $options['column2width'] = $screen->getVar('column2width') ? $screen->getVar('column2width') : 'auto';
    $options['formelements'] = $screen->getVar('formelements');
    $options['elementdefaults'] = $screen->getVar('elementdefaults');
    $options['element_list'] = $element_list;

    $containerOptions = array(
        'inline',
        'block',
        'contents',
        'flex',
        'grid',
        'inline-block',
        'inline-flex',
        'inline-grid',
        'inline-table',
        'list-item',
        'run-in',
        'table',
        'table-caption',
        'table-column-group',
        'table-header-group',
        'table-footer-group',
        'table-row-group',
        'table-cell',
        'table-column',
        'table-row',
        'none',
        'initial',
        'inherit'
    );
    $templates['displayOptions'] = array_combine(array_values($containerOptions), $containerOptions);

    $templates['displayType'] = $screen->getVar('displayType');
    $templates['displayType'] = $templates['displayType'] ? $templates['displayType'] : 'block';

    $templates['toptemplate'] =  htmlspecialchars((string) $screen->getTemplate('toptemplate', $screen->getVar('theme')));
    $templates['bottomtemplate'] = htmlspecialchars((string) $screen->getTemplate('bottomtemplate', $screen->getVar('theme')));
    $templates['elementtemplate1'] = htmlspecialchars((string) $screen->getTemplate('elementtemplate1', $screen->getVar('theme')));
    $templates['elementtemplate2'] = htmlspecialchars((string) $screen->getTemplate('elementtemplate2', $screen->getVar('theme')));
    $templates['elementcontainero'] = htmlspecialchars((string) $screen->getTemplate('elementcontainero', $screen->getVar('theme')));
    $templates['elementcontainerc'] = htmlspecialchars((string) $screen->getTemplate('elementcontainerc', $screen->getVar('theme')));
    $templates['usingTemplates'] = ($templates['toptemplate'] OR $templates['bottomtemplate'] OR $templates['elementtemplate1'] OR $templates['elementtemplate2'] OR $templates['elementcontainero'] OR $templates['elementcontainerc']);
}


if ($screen_id != "new" && $settings['type'] == 'template') {
    $screen = $screen_handler->get($screen_id);
    $templates['custom_code'] = htmlspecialchars((string) ensureOpeningPHPTag($screen_handler->getCustomCode($screen, $screen->getVar('theme')))); // admin UI so load based on current theme set in the admin UI for this screen
    $templates['template'] = htmlspecialchars((string) $screen_handler->getTemplateHtml($screen, $screen->getVar('theme'))); // admin UI so load based on current theme set in the admin UI for this screen
    $templates['donedest'] = $screen->getVar('donedest');
    $templates['savebuttontext'] = $screen->getVar('savebuttontext');
    $templates['donebuttontext'] = $screen->getVar('donebuttontext');
    $templates['viewentryscreen'] = $screen->getVar('viewentryscreen');
    $templates['viewentryscreenoptions'] = generateViewEntryScreenOptions($screen->getVar('frid'), $screen->getVar('fid'));

		$framework_handler = xoops_getmodulehandler('frameworks', 'formulize');
		$includePrimaryRelationship = true;
		$frameworks = $framework_handler->getFrameworksByForm($form_id, $includePrimaryRelationship);
		$selectedFramework = $settings['frid'];

		// included file sets up $elementOptions and other variables relied upon below
		include XOOPS_ROOT_PATH.'/modules/formulize/admin/generateTemplateElementHandleHelp.php';
		$templates['variabletemplatehelp'] = $listTemplateHelp;

}

if ($screen_id != "new" && $settings['type'] == 'calendar') {
    $screen = $screen_handler->get($screen_id);
    $form_id = $screen->getVar('fid');
    $templates['toptemplate'] = htmlspecialchars((string) $screen->getTemplate('toptemplate', $screen->getVar('theme')));
    $templates['bottomtemplate'] = htmlspecialchars((string) $screen->getTemplate('bottomtemplate', $screen->getVar('theme')));
    $templates['usingTemplates'] = ($templates['toptemplate'] OR $templates['bottomtemplate']);
    $templates['caltype'] = $screen->getVar('caltype');
    $data = array();
    foreach($screen->getVar('datasets') as $i=>$dataset) {
        $data['data'][$i]['content']['index'] = $i;
        $data['data'][$i]['name'] = 'Dataset '.($i+1);
        $data['data'][$i]['content']['fid'] = $dataset->getVar('fid');
        $data['data'][$i]['content']['frid'] = $dataset->getVar('frid');
        $data['data'][$i]['content']['scope'] = $dataset->getVar('scope');
        $data['data'][$i]['content']['useaddicons'] = $dataset->getVar('useaddicons');
        $data['data'][$i]['content']['usedeleteicons'] = $dataset->getVar('usedeleteicons');
        $data['data'][$i]['content']['textcolor'] = $dataset->getVar('textcolor');
        $data['data'][$i]['content']['viewentryscreen'] = $dataset->getVar('viewentryscreen');
        $data['data'][$i]['content']['clicktemplate'] = $dataset->getVar('clicktemplate');
        $data['data'][$i]['content']['datehandle'] = $dataset->getVar('datehandle');
    }
		$includePrimaryRelationship = true;
    $frameworks = $framework_handler->getFrameworksByForm($form_id, $includePrimaryRelationship);
    if($selectedFramework = $screen->getVar('frid')) {
        $frameworkObject = $frameworks[$selectedFramework];
    } else {
        $frameworkObject = false;
    }
    include XOOPS_ROOT_PATH.'/modules/formulize/admin/generateTemplateElementHandleHelp.php';
    $templates['variabletemplatehelp'] = $listTemplateHelp;
}

if ($screen_id != "new" && $settings['type'] == 'photoGallery') {
    $screen = $screen_handler->get($screen_id);
    $form_id = $screen->getVar('fid');
    $selectedFramework = $screen->getVar('frid');
    include XOOPS_ROOT_PATH.'/modules/formulize/admin/generateTemplateElementHandleHelp.php';
    $photoGallerySettings = array();
    $photoGallerySettings['elementoptions'] = $elementOptionsById;
    foreach (array('photo_element', 'caption_element', 'credit_element', 'sort_element', 'gallery_title', 'thumbnail_size', 'viewer_source',
            'details_form', 'details_entry', 'date_element', 'description_element', 'link_element', 'link_screen', 'link_label', 'show_credit_line') as $photoGallerySetting) {
        $photoGallerySettings[$photoGallerySetting] = $screen->getVar($photoGallerySetting);
    }
    // the choices for what is printed around the photos: forms, the chosen form's elements, and the screens that
    // can show the entry the link element points at
    $formsHandlerForGallery = xoops_getmodulehandler('forms', 'formulize');
    $photoGallerySettings['formoptions'] = array();
    foreach ($formsHandlerForGallery->getAllForms() as $galleryFormObject) {
        $photoGallerySettings['formoptions'][$galleryFormObject->getVar('id_form')] = $galleryFormObject->getVar('title');
    }
    $photoGallerySettings['detailselementoptions'] = array();
    if ($screen->getVar('details_form') AND $detailsFormObject = $formsHandlerForGallery->get($screen->getVar('details_form'))) {
        $detailsColheads = $detailsFormObject->getVar('elementColheads');
        foreach ($detailsFormObject->getVar('elementCaptions') as $elementId => $caption) {
            $photoGallerySettings['detailselementoptions'][$elementId] = strip_tags($detailsColheads[$elementId] ? $detailsColheads[$elementId] : $caption);
        }
    }
    $photoGallerySettings['linkscreenoptions'] = array();
    if ($screen->getVar('link_element') AND $linkElementObject = _getElementObject($screen->getVar('link_element'))) {
        $linkSource = formulize_linkedSourceParts($linkElementObject);
        if (!empty($linkSource[0])) {
            $sql = "SELECT sid, title FROM " . $xoopsDB->prefix('formulize_screen') . " WHERE fid = " . intval($linkSource[0]) . " ORDER BY title";
            $res = $xoopsDB->query($sql);
            while ($res AND $row = $xoopsDB->fetchArray($res)) {
                $photoGallerySettings['linkscreenoptions'][$row['sid']] = $row['title'];
            }
        }
    }
    $photoGallerySettings['link_label'] = htmlspecialchars((string) $screen->getVar('link_label', 'n'));
    $photoGallerySettings['picked_entries'] = htmlspecialchars((string) $screen->getVar('picked_entries', 'n'));
    $photoGallerySettings['fundamentalfilters'] = formulize_createFilterUI($screen->getVar('fundamental_filters'), "fundamentalfilters", $form_id, "form-3", $screen->getVar('frid'));
    $photoGallerySettings['fid'] = $form_id;
    $photoGallerySettings['frid'] = $screen->getVar('frid');
    $photoGallerySettings['sid'] = $screen_id;
}

if ($screen_id != "new" && $settings['type'] == 'map') {
    $screen = $screen_handler->get($screen_id);
    $form_id = $screen->getVar('fid');

    // element options for lat/lng/label/description dropdowns
    $selectedFramework = $screen->getVar('frid');
    include XOOPS_ROOT_PATH.'/modules/formulize/admin/generateTemplateElementHandleHelp.php';

    // column options for filters (same as advanceview options in list of entries)
    $mapSettings = array();
    $mapSettings['elementoptions'] = $elementOptionsById;
    $mapSettings['columnoptions'] = array(0 => _AM_ELE_SELECT_NONE) + array(
        'creation_uid'      => _formulize_DE_CREATED,
        'mod_uid'           => _formulize_DE_LASTMOD,
        'creation_datetime' => _formulize_DE_CALC_CREATEDATE,
        'mod_datetime'      => _formulize_DE_CALC_MODDATE,
        'creator_email'     => _formulize_DE_CALC_CREATOR_EMAIL,
        'owner_groups'      => _formulize_DE_CALC_OWNERGROUPS,
    ) + $elementOptions;
    // the same search interfaces as a list screen's columns, under the same names, with the same defaults
    $mapSettings['columnsearchtypeoptions'] = formulizeHandler::listScreenSearchTypeLabels();
    $mapSettings['columnsearchtypedescriptions'] = array_values(array_unique(formulizeHandler::listScreenSearchTypeDescriptions()));
    $mapSettings['columnsearchdefaults'] = json_encode(formulize_columnSearchDefaults(array_keys($mapSettings['columnoptions'])));
    $mapSettings['dateonlysearchtypes'] = json_encode(formulizeHandler::dateOnlySearchTypes());
    $mapSettings['timeonlysearchtypes'] = json_encode(formulizeHandler::timeOnlySearchTypes());

    // build columns array for the template
    $cols = $screen->getVar('columns');
    $columnsSelected = array();
    $colIndex = 0;
    foreach ((array) $cols as $arr) {
        $columnsSelected[$colIndex]['column']     = isset($arr[0]) ? $arr[0] : '';
        $columnsSelected[$colIndex]['text']       = isset($arr[1]) ? $arr[1] : '';
        $columnsSelected[$colIndex]['searchtype'] = isset($arr[2]) ? $arr[2] : 'Box';
        $colIndex++;
    }
    $mapSettings['columns'] = $columnsSelected;

    // screen values
    $mapSettings['lat_element']         = $screen->getVar('lat_element');
    $mapSettings['lng_element']         = $screen->getVar('lng_element');
    $mapSettings['label_element']       = $screen->getVar('label_element');
    $mapSettings['description_element'] = $screen->getVar('description_element');
    $mapSettings['viewentryscreen']       = $screen->getVar('viewentryscreen');
    $mapSettings['show_view_entry_link']  = $screen->getVar('show_view_entry_link');
    $mapSettings['filter_button_text']   = $screen->getVar('filter_button_text');
    $mapSettings['tileset']              = $screen->getVar('tileset');
    $mapSettings['tileset_url']          = $screen->getVar('tileset_url');
    $mapSettings['tileset_key']          = $screen->getVar('tileset_key');
    $mapSettings['tileset_attribution']  = $screen->getVar('tileset_attribution');

    // view entry screen options
    $mapSettings['viewentryscreenoptions'] = generateViewEntryScreenOptions($screen->getVar('frid'), $form_id);

    // fundamental filters UI
    $mapSettings['fundamentalfilters'] = formulize_createFilterUI($screen->getVar('fundamental_filters'), "fundamentalfilters", $form_id, "form-3", $screen->getVar('frid'));

    $mapSettings['fid']  = $form_id;
    $mapSettings['frid'] = $screen->getVar('frid');
    $mapSettings['sid']  = $screen_id;

    $templates['selectedTheme'] = $screen->getVar('theme');
    $templates['toptemplate']    = htmlspecialchars((string) $screen->getTemplate('toptemplate', $screen->getVar('theme')));
    $templates['maptemplate']    = htmlspecialchars((string) $screen->getTemplate('maptemplate', $screen->getVar('theme')));
    $templates['bottomtemplate'] = htmlspecialchars((string) $screen->getTemplate('bottomtemplate', $screen->getVar('theme')));
    $templates['usingTemplates'] = ($templates['toptemplate'] OR $templates['maptemplate'] OR $templates['bottomtemplate']);
}

$templates['themes'] = formulize_selectableThemesList(); // embed themes carry no screen templates of their own
global $xoopsConfig;
$themeFolder = $screen ? $screen->getVar('theme') : $xoopsConfig['theme_set'];
$themeDefaultPath = XOOPS_ROOT_PATH."/modules/formulize/templates/screens/".$themeFolder."/default/".$settings['type']."/";
$templates['seedtemplates'] = $themeDefaultPath;
if(!file_exists($themeDefaultPath)) {
    $templates['seedtemplates'] = str_replace($themeFolder.'/default', 'default', $themeDefaultPath);
}
// the themes the screen has changed templates of its own in, to copy into the theme shown when it has none there,
// and a word when the theme shown isn't the one the site uses. Copies of the defaults that were never edited
// aren't offered, since copying them takes nothing along (see copyTemplateFilesToTheme)
if ($screen_id != 'new' AND $screen) {
    // "Customize the Templates" is offered only while the screen has no folder of templates in the theme shown, so
    // seeding never copies over anything that's there. A folder with only variable templates in it still counts, and
    // the tab says to clear them on the Variables tab first (see formulize_removeScreenTemplateFoldersIfEmpty)
    $templates['canSeed'] = (isset($templates['themes'][$screen->getVar('theme')]) AND !file_exists(XOOPS_ROOT_PATH."/modules/formulize/templates/screens/".$screen->getVar('theme')."/".intval($screen->getVar('sid'))));
    $templates['variablesOnlyNotice'] = (!$templates['canSeed'] AND empty($templates['usingTemplates']) AND $screen_handler->variableTemplateFiles($screen->getVar('sid'), $screen->getVar('theme')))
        ? _AM_FORMULIZE_SCREEN_TEMPLATES_ONLY_VARIABLES : '';
    $templates['copyFromThemes'] = array();
    if (!$screen_handler->templateFilesInTheme($screen->getVar('sid'), $screen->getVar('theme'))) {
        foreach (array_keys($templates['themes']) as $otherTheme) {
            if ($otherTheme !== $screen->getVar('theme') AND $screen_handler->changedTemplateFilesInTheme($screen->getVar('sid'), $otherTheme, $screen->getVar('type'))) {
                $templates['copyFromThemes'][] = array(
                    'theme' => htmlspecialchars($otherTheme),
                    'label' => htmlspecialchars(sprintf(_AM_FORMULIZE_SCREEN_TEMPLATES_COPY_FROM, $otherTheme)),
                );
            }
        }
    }
    $storedSiteTheme = formulize_storedSiteTheme();
    $templates['notSiteThemeNotice'] = ($storedSiteTheme !== '' AND $storedSiteTheme !== $screen->getVar('theme'))
        ? sprintf(_AM_FORMULIZE_SCREEN_TEMPLATES_NOT_SITE_THEME, htmlspecialchars($storedSiteTheme), htmlspecialchars($screen->getVar('theme')))
        : '';
}

// the Appearance tab: the look and the width of the screen's page, and its introductory text. The looks
// are the site theme's, since that is the theme the screen's page is shown in, not the admin's
$appearance = array();
if ($screen_id != "new") {
    include_once XOOPS_ROOT_PATH . '/modules/formulize/include/appearance.php';
    $appearanceTheme = formulize_getDefaultAppearanceTheme();
    $appearance['looks'] = array();
    $appearance['siteLook'] = '';
    $appearance['editorUrl'] = '';
    $appearance['usesWidth'] = false;
    $appearance['usesLooks'] = ($appearanceTheme AND formulize_themeSupportsAppearance($appearanceTheme));
    if ($appearance['usesLooks']) {
        $looks = formulize_getAppearanceLooks($appearanceTheme);
        $siteLook = formulize_getAppearanceSiteLook($appearanceTheme);
        // every look, as the Looks tab has them: each under the look it is based on, indented. The site
        // look is in its place, as '': a screen set to it follows the site, whichever look that is
        foreach (formulize_appearanceLookTree($looks) as $row) {
            $isSiteLook = ($row['key'] === $siteLook);
            $name = htmlspecialchars($looks[$row['key']]['name']);
            $appearance['looks'][$isSiteLook ? '' : $row['key']] = str_repeat('&emsp;', $row['depth']) . ($isSiteLook ? sprintf(_AM_SCREEN_APPEARANCE_LOOK_SITE, $name) : $name);
        }
        $appearance['siteLook'] = $siteLook;
        $appearance['editorUrl'] = formulize_getAppearanceEditorUrl($appearanceTheme);
        $appearance['usesWidth'] = formulize_appearanceThemeUsesContentWidth($appearanceTheme);
    }
    // a look that has since been deleted, or the site look itself, is shown as the site's
    $appearance['look'] = isset($appearance['looks'][$screen->getVar('look')]) ? $screen->getVar('look') : '';
    $appearance['pagewidth'] = $screen->getVar('pagewidth') == 'full' ? 'full' : 'look';
    $screenTypes = formulize_getScreenTypes();
    $appearance['hasIntroText'] = isset($screenTypes[$settings['type']]) ? $screenTypes[$settings['type']]['introtext'] : true;
    $appearance['toptext'] = htmlspecialchars((string) $screen->getVar('toptext', 'n'));
    $appearance['toptextcode'] = $screen->getVar('toptextcode') ? 1 : 0;
    $appearance['type'] = $settings['type'];
    // A screen's templates are part of how it looks, so they are a sub-tab of Appearance, beside its options.
    // Not on a template screen, whose template is the screen itself, and keeps a tab of its own.
    $templatesTabs = array(
        'listOfEntries' => array('db:admin/screen_list_templates.html', _AM_FORM_SCREEN_TEMPLATES),
        'form' => array('db:admin/screen_form_templates.html', _AM_FORM_SCREEN_TEMPLATES),
        'multiPage' => array('db:admin/screen_multipage_templates.html', _AM_FORM_SCREEN_TEMPLATES),
        'calendar' => array('db:admin/screen_calendar_templates.html', _AM_CAL_SCREEN_TEMPLATES),
        'map' => array('db:admin/screen_map_templates.html', _AM_FORM_SCREEN_TEMPLATES),
    );
    $appearance['templatesTemplate'] = '';
    $appearance['templatesName'] = '';
    $appearance['subtab'] = 0;
    // The Variables sub-tab, after Templates, when the screen has variable templates of its own in the theme the
    // Templates tab shows, such as the ones "Customize the Templates" copies for a Lyris list. They draw parts of a
    // list, such as $pageNavControls (see renderVariableTemplate)
    $appearance['variables'] = array();
    if ($variableTemplateFiles = $screen_handler->variableTemplateFiles($screen->getVar('sid'), $screen->getVar('theme'))) {
        $appearance['variables']['sid'] = intval($screen->getVar('sid'));
        $appearance['variables']['themeNotice'] = sprintf(_AM_FORMULIZE_SCREEN_VARIABLES_THEME, htmlspecialchars($screen->getVar('theme')));
        $appearance['variables']['files'] = array();
        foreach ($variableTemplateFiles as $variableName => $variableFile) {
            $appearance['variables']['files'][] = array(
                'name' => $variableName, // only letters, numbers and underscores (see variableTemplateFiles)
                'contents' => htmlspecialchars((string) file_get_contents($variableFile)),
            );
        }
    }
    if (isset($templatesTabs[$settings['type']])) {
        list($appearance['templatesTemplate'], $appearance['templatesName']) = $templatesTabs[$settings['type']];
    }
    // the sub-tabs are Options, then Templates and Variables when the screen has them
    $subtabs = array('options' => 0);
    if ($appearance['templatesTemplate']) {
        $subtabs['templates'] = count($subtabs);
    }
    if ($appearance['variables']) {
        $subtabs['variables'] = count($subtabs);
    }
    // back on the sub-tab that was open, after a reload; or on Templates or Variables when it is asked for by name,
    // as Templates was a top-level tab once (ui.php finds no tab by that name, so leaves this choice alone). A
    // sub-tab that isn't there any more, such as Variables once the last of them is cleared, opens on Options
    if (count($subtabs) > 1) {
        if (isset($_POST['appearance_subtab']) AND $_POST['appearance_subtab'] !== '') {
            $appearance['subtab'] = intval($_POST['appearance_subtab']);
            $appearance['subtab'] = ($appearance['subtab'] > 0 AND $appearance['subtab'] < count($subtabs)) ? $appearance['subtab'] : 0;
        } elseif (isset($_GET['tab']) AND ($_GET['tab'] == 'templates' OR $_GET['tab'] == 'variables')) {
            $appearance['subtab'] = isset($subtabs[$_GET['tab']]) ? $subtabs[$_GET['tab']] : 0;
            $adminPage['tabselected'] = 1; // Appearance, the second tab
        }
    }
}

// common values should be assigned to all tabs
$common['name'] = $screenName;
$common['title'] = $screenName; // oops, we've got two copies of this data floating around...standardize sometime
$common['sid'] = $screen_id;
$common['fid'] = $form_id;
$common['aid'] = $aid;
$common['uid'] = $xoopsUser->getVar('uid');
$common['screen_handle'] = $screen_handle;

// generate a group list for use with the custom buttons
$sql = "SELECT name, groupid FROM ".$xoopsDB->prefix("groups")." ORDER BY groupid";
if ($res = $xoopsDB->query($sql)) {
    while($array = $xoopsDB->fetchArray($res)) {
        $common['grouplist'][$array['groupid']] = $array['name'];
    }
}

// define tabs for screen sub-page
$adminPage['tabs'][1] = array(
    'name'      => _AM_APP_SETTINGS,
    'template'  => "db:admin/screen_settings.html",
    'content'   => $settings + $common
);


if ($screen_id != "new") {
    $appearance['templates'] = $templates + $common;
    if ($appearance['variables']) {
        $appearance['variables'] += $common;
    }
    $adminPage['tabs'][] = array(
        'name'      => _AM_SCREEN_APPEARANCE,
        'template'  => "db:admin/screen_appearance.html",
        'content'   => $appearance + $common
    );
    $adminPage['tabs'][] = array(
        'name' => _AM_APP_RELATIONSHIPS,
        'template' => "db:admin/screen_relationships.html",
        'content' => $common + $relationshipSettings
    );
}

if ($screen_id != "new" && $settings['type'] == 'form') {
    $adminPage['tabs'][] = array(
        'name'      => _AM_ELE_OPT,
        'template'  => "db:admin/screen_form_options.html",
        'content'   => $options + $common
    );

}

if ($screen_id != "new" && $settings['type'] == 'multiPage') {
    $adminPage['tabs'][] = array(
        'name'      => _AM_ELE_OPT,
        'template'  => "db:admin/screen_multipage_options.html",
        'content'   => $multipageOptions + $common
    );

    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_TEXT,
        'template'  => "db:admin/screen_multipage_text.html",
        'content'   => $multipageText + $common
    );

    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_PAGES,
        'template'  => "db:admin/screen_multipage_pages.html",
        'content'   => $multipagePages + $common
    );

}

if ($screen_id != "new" && $settings['type'] == 'listOfEntries') {
    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_ENTRIES_DISPLAY,
        'template'  => "db:admin/screen_list_entries.html",
        'content'   => $entries + $common
    );

    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_HEADINGS_INTERFACE,
        'template'  => "db:admin/screen_list_headings.html",
        'content'   => $headings + $common
    );

    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_ACTION_BUTTONS,
        'template'  => "db:admin/screen_list_buttons.html",
        'content'   => $buttons + $common
    );

    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_CUSTOM_BUTTONS,
        'template'  => "db:admin/screen_list_custom.html",
        'content'   => $custom + $common
    );

}


if ($screen_id != "new" && $settings['type'] == 'template') {
    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_TEMPLATES_OPTIONS,
        'template'  => "db:admin/screen_template_options.html",
        'content'   => $templates + $common
    );
    $adminPage['tabs'][] = array(
        'name'      => _AM_FORM_SCREEN_TEMPLATES,
        'template'  => "db:admin/screen_template_templates.html",
        'content'   => $templates + $common
    );
}

if ($screen_id != "new" && $settings['type'] == 'calendar') {
    $adminPage['tabs'][] = array(
        'name'      => _AM_CAL_SCREEN_DATA,
        'template'  => "db:admin/screen_calendar_data.html",
        'content'   => $data + $common
    );

}

if ($screen_id != "new" && $settings['type'] == 'photoGallery') {
    $adminPage['tabs'][] = array(
        'name'      => _AM_SCREEN_SETTINGS_KIND_PHOTOGALLERY,
        'template'  => "db:admin/screen_photogallery.html",
        'content'   => $photoGallerySettings + $common
    );

}

if ($screen_id != "new" && $settings['type'] == 'map') {
    $adminPage['tabs'][] = array(
        'name'      => 'Map Options',
        'template'  => "db:admin/screen_map.html",
        'content'   => $mapSettings + $common
    );

}



$adminPage['pagetitle'] = _AM_FORM_SCREEN.$screenName;
$adminPage['ai_meta_json'] = json_encode(array(
    'form_handle' => (isset($formObject) && $formObject) ? $formObject->getVar('form_handle') : null,
    'screen_name' => $screenName,
));
$adminPage['needsave'] = true;
$adminPage['show_user_view'] = array("View Screen", XOOPS_URL."/modules/formulize/index.php?sid=$screen_id");

$breadcrumbtrail[1]['url'] = "page=home";
$breadcrumbtrail[1]['text'] = "Home";
$breadcrumbtrail[2]['url'] = "page=application&aid=$aid&tab=forms";
$breadcrumbtrail[2]['text'] = $appName;
$breadcrumbtrail[3]['url'] = "page=form&aid=$aid&fid=$form_id&tab=screens";
$breadcrumbtrail[3]['text'] = $formName;
$breadcrumbtrail[4]['text'] = $screenName;

// gather the available screens for the specified form and all the others in the relationship
// for use when selecting the view entry screen for list and template screens
function generateViewEntryScreenOptions($relationship_id, $form_id) {

    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $formObj = $form_handler->get($form_id);

    $screen_handler = xoops_getmodulehandler('screen', 'formulize');
    $criteria_object = new CriteriaCompo(new Criteria('type','multiPage'));
    $criteria_object->add(new Criteria('type','form'), 'OR');
    $criteria_object->add(new Criteria('type','template'), 'OR');
    $viewentryscreenOptionsDB = $screen_handler->getObjects($criteria_object, $form_id);
    $viewentryscreenOptions["none"] = _AM_FORMULIZE_SCREEN_LOE_VIEWENTRYSCREEN_DEFAULT;
    foreach($viewentryscreenOptionsDB as $thisViewEntryScreenOption) {
        $viewentryscreenOptions[$thisViewEntryScreenOption->getVar('sid')] = trans($formObj->getVar('title'))." &mdash; ".printSmart(trans($thisViewEntryScreenOption->getVar('title')), 100);
    }

    $relationshipHandler = xoops_getmodulehandler('frameworks', 'formulize');
		$includePrimaryRelationship = true;
    $relationships = $relationshipHandler->getFrameworksByForm($form_id, $includePrimaryRelationship);

    // if a relationship is in effect, get the screens on the other forms
    if($relationship_id) {
        $parsedFids = array($form_id=>$form_id);
        if($frameworkObject = $relationships[$relationship_id]) {
            if($links = $frameworkObject->getVar('links')) {
                foreach($frameworkObject->getVar('links') as $linkObject) {
                    foreach(array($linkObject->getVar('form1'), $linkObject->getVar('form2')) as $candidateFid) {
                        if(!isset($parsedFids[$candidateFid])) {
                            $candidateFormObj = $form_handler->get($candidateFid);
                            $viewentryscreenOptionsDB = $screen_handler->getObjects($criteria_object, $candidateFid);
                            foreach($viewentryscreenOptionsDB as $thisViewEntryScreenOption) {
                                $viewentryscreenOptions[$thisViewEntryScreenOption->getVar('sid')] = trans($candidateFormObj->getVar('title'))." &mdash; ".printSmart(trans($thisViewEntryScreenOption->getVar('title')), 100);
                            }
                            $parsedFids[$candidateFid] = $candidateFid;
                        }
                    }
                }
            }
        }
    }

    return $viewentryscreenOptions;
}
