<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2005 Freeform Solutions                  ##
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

include 'header.php';

$xoopsOption['template_main'] = 'formulize_application.html';

require(XOOPS_ROOT_PATH."/header.php");

global $xoopsDB;

include_once XOOPS_ROOT_PATH . "/modules/formulize/include/common.php";
include_once XOOPS_ROOT_PATH . "/modules/formulize/include/readelements.php";

$form_handler = xoops_getmodulehandler('forms', 'formulize');
$application_handler = xoops_getmodulehandler('applications', 'formulize');
$allowedForms = allowedForms();

// the sections of links to show: the whole menu, in its order (see ai-context/menus.md), or one application
$sections = array();
if(isset($_GET['id']) AND $_GET['id'] === "all") {
    foreach($application_handler->getTopLevelMenu() as $menuItem) {
        if($menuItem['type'] == 'link') {
            // links at the top level of the menu that are next to each other share a section
            $lastSection = end($sections);
            if($lastSection AND $lastSection['topLevel']) {
                $sections[key($sections)]['links'][] = $menuItem['link'];
            } else {
                $sections[] = array('app_name' => _AM_MENU_TOP_LEVEL_LINKS, 'links' => array($menuItem['link']), 'topLevel' => true);
            }
        } else {
            $sections[] = array('app_name' => $menuItem['type'] == 'noapp' ? _AM_CATGENERAL : $menuItem['application']->getVar('name'), 'links' => $menuItem['links'], 'topLevel' => false);
        }
    }
} else {
    $aid = (isset($_GET['id'])) ? intval($_GET['id']) : 0 ;
    if($aid AND $application = $application_handler->get($aid)) {
        $sections[] = array('app_name' => $application->getVar('name'), 'links' => $application_handler->getMenuLinksForApp($aid), 'topLevel' => false);
    } else {
        $sections[] = array('app_name' => _AM_CATGENERAL, 'links' => $application_handler->getMenuLinksForApp(0), 'topLevel' => false);
    }
}

$allAppData = array();
$allNavData = array();
foreach($sections as $section) {
    $formsToSend = getNavDataForForms($section['links']);
    if(count($formsToSend) > 0) {
        $allAppData[] = array('app_name'=>$section['app_name'], 'noforms'=>0, 'formData'=>$formsToSend);
        $allNavData = array_merge($allNavData, $formsToSend);
    }
}

// the activity lists this user gets, above the whole menu
$activityLists = (isset($_GET['id']) AND $_GET['id'] === "all") ? formulize_activityLists() : '';

// only one link in the entire menu, so go to that page
if(count($allNavData) == 1 AND !$activityLists) {
    header("location: ".$allNavData[0]['url']);
    exit();
}
// no links in the entire menu, boot the user to the homepage. Anons will be able to login there.
global $xoopsUser;
if(count($allAppData)==0 AND !$xoopsUser AND !$activityLists) {
	header("location: ".XOOPS_URL);
	exit();
}

$cssVersion = formulize_get_file_version('/modules/formulize/templates/css/formulize.css');
formulize_uiAddToTheme();
$xoTheme->addStylesheet("/modules/formulize/templates/css/formulize.css?v=".$cssVersion);

$xoopsTpl->assign("allAppData", $allAppData);
$xoopsTpl->assign("activityLists", $activityLists);

require(XOOPS_ROOT_PATH."/footer.php");

// $forms must be an array of form ids
function getNavDataForForms($links) {
    $formsToSend = array();
    $i = 0;
    foreach($links as $link) {
        $url = resolveMenuLinkURL($link);
        if($url === false) { // link points to a form that no longer exists - omit it from the menu
            continue;
        }
        $formsToSend[$i]['url'] = $url;
        $formsToSend[$i]['title'] = $link->getVar("text");
        $i++;
    }
    return $formsToSend;
}

