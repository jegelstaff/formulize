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

    // this file handles saving of submissions from the application_settings page of the new admin UI

    // if we aren't coming from what appears to be save.php, then return nothing
    if(!isset($processedValues)) {
        return;
    }

    $application_handler = xoops_getmodulehandler('applications', 'formulize');
    $appid = $_POST['formulize_admin_key'];
    $setOfMenuItems = $_POST['menu_items'];

    // The whole save is one transaction, so other requests see the menu as it was before the save, or as it is
    // after it, and never part way. updateMenuLink() deletes every group's rows for an item, the entry groups' copies
    // among them, and writes back only the groups on the page, which never include entry groups. The copies come back
    // when the template groups' settings are copied down at the end, and until then the members of those groups have
    // no menu and no start page. The transactions inside the handlers' methods count as part of this one. See the
    // Transactions section of ai-context/database-patterns.md.
    global $xoopsDB;
    try {
        $xoopsDB->transaction(function() use ($application_handler, $appid, $setOfMenuItems) {
		    $menuLinkAdded = false;
				$menuLinkHandler = xoops_getmodulehandler('applicationMenuLinks', 'formulize');
				$menuLinkObjects = $menuLinkHandler->get($appid, 'all');

				// collect every group id whose menu permissions are touched by this save (old and new),
				// so that template groups among them can propagate their settings to entry groups afterward
				$touchedMenuGroupIds = array();
				$parseGroupIdString = function($groupIdString) {
					return array_filter(array_map('intval', explode(',', (string) $groupIdString)));
				};

		    foreach($setOfMenuItems as $menuitems) {
					if(strlen($menuitems) > 0){
						$linkValues = explode("::",$menuitems);
						if($linkValues[2] != 'url') {
							$linkValues[3] = '';
							$menuitems = implode("::", $linkValues);
						}
						$touchedMenuGroupIds = array_merge($touchedMenuGroupIds, $parseGroupIdString($linkValues[4]), $parseGroupIdString($linkValues[5]));
						if($linkValues[0] == "null"){
							$application_handler->insertMenuLink($appid, $menuitems);
							$_POST['reload_settings'] = 1;
							$menuLinkAdded = true;
						}	else {
							// the link was deleted, or moved to another application, since the page was loaded (deleting a form
							// takes its links with it), so leave it alone and reload the page to show the links as they are now
							if(!isset($menuLinkObjects[$linkValues[0]])) {
								$_POST['reload_settings'] = 1;
								continue;
							}
							$touchedMenuGroupIds = array_merge($touchedMenuGroupIds, $parseGroupIdString($menuLinkObjects[$linkValues[0]]->getVar('permissions')), $parseGroupIdString($menuLinkObjects[$linkValues[0]]->getVar('default_screen')));
							$application_handler->updateMenuLink($appid, $menuitems);
							if($menuLinkObjects[$linkValues[0]]->getVar('link_text', 'n') != $linkValues[1]) { // unescaped, since we're comparing against the raw value the user submitted
								$_POST['reload_settings'] = 1;
							}
						}
					}
		    }

				// Sort update of menu links
		    // added Oct 2013 W.R.

				if($_POST['menuorder']) {

					// retrieve all the links that belong to this application
					$Links = $application_handler->getMenuLinksForApp($appid, 'all');

					// get the new order of the links...
			$newOrder = explode("drawer-".intval($_POST['tabnumber'])."[]=", str_replace("&", "", substr_replace($_POST['menuorder'], "", 0, 11)));
			if($menuLinkAdded) {
			    $newOrder[] = count((array) $newOrder); // assign the current count, to a new key (so the key and value will be the same, to represent the most recent menu entry)
			}
					// newOrder will have keys corresponding to the new order, and values corresponding to the old order
					// if the number of links doesn't match, links were added or deleted elsewhere since the page was loaded,
					// so the order can't be matched up with the links; leave it alone and reload the page to show the links as they are now
					if(count((array) $Links) != count((array) $newOrder)) {
						$_POST['reload_settings'] = 1;
					} else {
						// modify links
						$oldOrderNumber = 0;
						foreach($Links as $link) {
							$newOrderNumber = array_search(($oldOrderNumber),$newOrder);
							$link->assignVar('rank',$newOrderNumber);
							$oldOrderNumber++;
						}

						// presist changes
						$application_handler->updateSorting($Links);
					}
				}

		    // added Oct 2013 W.R.
		    if($_POST['deletemenuitem']) {
		  		$menuitem = $_POST['deletemenuitem'];
					if(isset($menuLinkObjects[$menuitem])) {
						$touchedMenuGroupIds = array_merge($touchedMenuGroupIds, $parseGroupIdString($menuLinkObjects[$menuitem]->getVar('permissions')), $parseGroupIdString($menuLinkObjects[$menuitem]->getVar('default_screen')));
					}
					$application_handler->deleteMenuLinkById($menuitem);
					$_POST['reload_settings'] = 1;
		  	}

		    // propagate menu permission changes from any template groups touched by this save to their entry groups,
		    // mirroring how form_permissions_save.php propagates form permission changes
		    if(count($touchedMenuGroupIds) > 0) {
		        formulizeHandler::propagateTemplateGroupPermissions(array_unique($touchedMenuGroupIds));
		    }
        });
    } catch (icms_db_TransactionException $e) {
        print "/* eval */ alert(" . json_encode(_AM_MENU_NOT_SAVED) . "); reloadWithScrollPosition();";
        return;
    }

    // if the form name was changed, then force a reload of the page...reload will be the application id
    if(isset($_POST['reload_settings']) AND $_POST['reload_settings'] == 1) {
        print "/* eval */ reloadWithScrollPosition();";
    }
