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

require_once XOOPS_ROOT_PATH.'/kernel/object.php';

global $xoopsDB;

    class formulizeApplicationMenuLink extends XoopsObject {

        function __construct() {
            parent::__construct();
            $this->initVar("menu_id", XOBJ_DTYPE_INT, NULL, false);
            $this->initVar("appid", XOBJ_DTYPE_INT, NULL, false);
            $this->initVar("screen", XOBJ_DTYPE_TXTBOX, NULL, false,11);
            $this->initVar("rank", XOBJ_DTYPE_INT, NULL, false);
            $this->initVar("url", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
            $this->initVar("link_text", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
            $this->initVar("name", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
            $this->initVar("text", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
            $this->initVar("permissions", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
            $this->initVar("default_screen", XOBJ_DTYPE_TXTBOX, NULL, false, 255); //added oct 2013
	    $this->initVar("note",XOBJ_DTYPE_TXTBOX,null,false,255);
        }

        /**
         * Get this link's URL, expanding an abbreviated internal reference into a full URL.
         * Users are allowed to type just "sid=12" or "fid=3" instead of the whole site URL, so anywhere
         * we need a URL that can actually be followed (an href, a redirect) we expand it here.
         * The value is deliberately unescaped, since it is a URL and not HTML text - escape at the
         * point of output if it is going into markup.
         * @return string The URL to link to, or the stored value as-is if there is nothing to expand
         */
        public function getExpandedUrl() {
            $url = $this->getVar('url', 'n');
            if(!strstr($url, '://') AND (strstr($url, 'sid=') OR strstr($url, 'fid='))) {
                $url = XOOPS_URL."/modules/formulize/index.php?".strip_tags($url);
            }
            return $url;
        }

    }

	#[AllowDynamicProperties]
  class formulizeApplicationMenuLinksHandler {

        var $db;
        function __construct(&$db) {
            $this->db =& $db;
        }

        function get($id, $all = false) {
            $form_handler = xoops_getmodulehandler('forms', 'formulize');
            $screen_handler = xoops_getmodulehandler('screen', 'formulize');
            $linksArray = array();

            global $xoopsUser;
            $groupSQL = "";

            $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0 => XOOPS_GROUP_ANONYMOUS);
            if(!$all){
                foreach($groups as $group) {
                    if(strlen($groupSQL) == 0){
                        $groupSQL .= " AND ( perm.group_id=". $group . " ";
                    }else{
                        $groupSQL .= " OR perm.group_id=". $group . " ";
                    }
                }
                $groupSQL .= ")";
            }

            $sql = 'SELECT links.*, group_concat(group_id separator \',\') as permissions FROM '.$this->db->prefix("formulize_menu_links").' as links ';
			$sql .= ' LEFT JOIN '.$this->db->prefix("formulize_menu_permissions").' as perm ON links.menu_id = perm.menu_id ';
			$sql .= ' WHERE appid = ' . $id. ' '. $groupSQL .' GROUP BY menu_id,appid,screen,`rank`,url,link_text ORDER BY `rank`';

            if ($result = $this->db->query($sql)) {

                while($resultArray = $this->db->fetchArray($result)) {
                    $link = new formulizeApplicationMenuLink();
                    $link->assignVars($resultArray);
                    $linksArray[$link->getVar('menu_id')] = $link;
                }
            }

            foreach($linksArray as $menulink) {

                // added Oct 2013
                // groups that use the link as a default screen
                $menuid = $menulink->getVar('menu_id');

                $sql = 'SELECT group_concat(group_id separator \',\') as default_screen FROM '.$this->db->prefix("formulize_menu_permissions");
				$sql .= ' WHERE menu_id = ' . $menuid. ' AND default_screen = 1' ;

				if ($result = $this->db->query($sql)) {
               		$resultArray = $this->db->fetchArray($result);
                	$menulink->assignVar('default_screen',$resultArray['default_screen']);
            	}

                // gather the text unescaped, since it is being assigned back onto the link object, and will be
                // escaped when it is read out of the object again by whoever is displaying it
                $menutext =	$menulink->getVar('link_text', 'n');
                $screenidname= "";
                if($menutext == ""){
                    $id = explode("=",$menulink->getVar('screen'));

                    if($menulink->getVar('screen')=="" OR $menulink->getVar('screen')=="url") {   //handle external url, which has 'url' as its screen when it was made in the admin UI or by MCP
            			$menutext = $menulink->getExpandedUrl();

            		} elseif(strpos($menulink->getVar('screen'),"fid=") !== false ){
                        $menutext = $form_handler->get($id[1])->getVar('title', 'n');
                        $screenidname = " - form ID: ".  $form_handler->get($id[1])->getVar('id_form');
                    }else{
                        $menutext = $screen_handler->get($id[1])->getVar('title', 'n');
                        $screenidname = " - screen ID: ".$screen_handler->get($id[1])->getVar('sid');
                    }
                }

                $menulink->assignVar('text',$menutext);
                $menulink->assignVar('name',$menutext.$screenidname);
            }

            return $linksArray;
        }

		/**
		 * The groups that can see a menu link, or at least one menu link in any application. The menu
		 * counterpart of the core permission handler's getGroupIds().
		 * @param int $menuId The menu link to ask about, or 0 for any menu link
		 * @param int|array|null $onlyGroupIds Limit the answer to these groups, or null for all groups
		 * @return array The group ids
		 * @throws Exception if the menu permissions could not be read
		 */
		function getGroupIds($menuId = 0, $onlyGroupIds = null) {
			$conditions = array();
			if($menuId = intval($menuId)) {
				$conditions[] = "menu_id = $menuId";
			}
			if($onlyGroupIds !== null) {
				$onlyGroupIds = array_filter(array_map('intval', (array) $onlyGroupIds));
				if(!$onlyGroupIds) {
					return array();
				}
				$conditions[] = "group_id IN (".implode(',', $onlyGroupIds).")";
			}
			$sql = "SELECT DISTINCT group_id FROM ".$this->db->prefix("formulize_menu_permissions");
			if($conditions) {
				$sql .= " WHERE ".implode(" AND ", $conditions);
			}
			if(!$result = $this->db->query($sql)) {
				throw new Exception("Could not read menu item permissions. SQL dump:\n" . $sql . "\n".$this->db->error());
			}
			$groupIds = array();
			while($row = $this->db->fetchArray($result)) {
				$groupIds[] = intval($row['group_id']);
			}
			return $groupIds;
		}

		/**
		 * Whether a group can see at least one menu link, in any application.
		 * @param int $groupId The group to check
		 * @return bool True if at least one menu link is visible to the group
		 * @throws Exception if the menu permissions could not be read
		 */
		function groupCanSeeAnyMenuLink($groupId) {
			return count($this->getGroupIds(0, $groupId)) > 0;
		}

		/**
		 * Returns an array of the fid,sid,url representing the default menu link for the current user
		 * Someone who's logged in and has none starts where the Home link goes, if the site has chosen a form or screen for that.
		 * @return array An array containing the form id and screen id and url of any default menu link found
		 */
		static function getDefaultScreenForUser() {

			global $xoopsUser, $xoopsDB;
			static $cachedResults = array();
			$fid = null;
			$sid = null;
			$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
			$cacheKey = serialize($groups);
			if(!isset($cachedResults[$cacheKey])) {
				$groupSQL = "";
				foreach($groups as $group) {
					if(strlen($groupSQL) == 0){
							$groupSQL .= " AND ( perm.group_id=". $group . " ";
					}else{
							$groupSQL .= " OR perm.group_id=". $group . " ";
					}
				}
				$groupSQL .= ")";
				$sql = 'SELECT DISTINCT links.menu_id, links.appid, links.rank, links.screen, links.url FROM '.$xoopsDB->prefix("formulize_menu_links").' AS links ';
				$sql .= ' LEFT JOIN '.$xoopsDB->prefix("formulize_menu_permissions").' AS perm ON links.menu_id = perm.menu_id ';
				$sql .= ' WHERE  default_screen = 1'. $groupSQL;
				if(!$res = $xoopsDB->query($sql)) {
					throw new Exception("Could not determine the default screen for the user. SQL dump:\n" . $sql . "\n".$xoopsDB->error());
				}
				// the first one in the menu: by the place of its application, or its own place for a link at the top
				// level, then by its place in its application. See ai-context/menus.md.
				$candidates = array();
				while($candidate = $xoopsDB->fetchArray($res)) {
					$candidates[] = $candidate;
				}
				if(count($candidates) > 1) {
					$positions = xoops_getmodulehandler('applications', 'formulize')->getTopLevelMenuPositions();
					$placeOf = function($candidate) use ($positions) {
						$key = intval($candidate['appid']) == FORMULIZE_MENU_TOP_LEVEL ? 'link:'.intval($candidate['menu_id']) : 'application:'.intval($candidate['appid']);
						return isset($positions[$key]) ? $positions[$key] : PHP_INT_MAX;
					};
					usort($candidates, function($a, $b) use ($placeOf) {
						return array($placeOf($a), intval($a['rank']), intval($a['menu_id'])) <=> array($placeOf($b), intval($b['rank']), intval($b['menu_id']));
					});
				}
				$url = '';
				$fid = 0;
				$sid = 0;
				if(!$candidates AND $xoopsUser AND $homeScreen = xoops_getmodulehandler('applications', 'formulize')->getHomeScreenForUser()) {
					$candidates[] = array('screen'=>$homeScreen->getVar('screen'), 'url'=>'');
				}
				if($row = reset($candidates)) {
					if($row['url']) {
						if(substr($row['url'],0,1)=='/') {
								$url = XOOPS_URL . $row['url'];
						} elseif(!strstr($row['url'],'://')) {
								$url = 'http://' . $row['url'];
						} else {
								$url = $row['url'];
						}
					}
					$screenID = $row['screen'];
					if ( strpos($screenID,"fid=") !== false){
						$fid = substr($screenID, strpos($screenID,"=")+1 );
					} else {
						$sid = substr($screenID, strpos($screenID,"=")+1 );
					}
				}
				$cachedResults[$cacheKey] = array($fid,$sid,$url);
			}
			return $cachedResults[$cacheKey];
		}
  }

class formulizeApplication extends XoopsObject {

  private $_forms = null;

  // The ids of the forms that were in the application when it was read from the database. See formulizeApplicationsHandler::insert()
  public $formsWhenLoaded = array();

  function __construct() {
    parent::__construct();
    $this->initVar("appid", XOBJ_DTYPE_INT, NULL, false);
    $this->initVar("name", XOBJ_DTYPE_TXTBOX, NULL, false, 255);
    $this->initVar("description", XOBJ_DTYPE_TXTAREA);
    $this->initVar("forms", XOBJ_DTYPE_ARRAY, serialize(array()), false);
    $this->initVar("links", XOBJ_DTYPE_ARRAY);
    $this->initVar("all_links", XOBJ_DTYPE_ARRAY);
    $this->initVar("custom_code", XOBJ_DTYPE_TXTBOX, NULL, false); //added jan 2015
  }

    function forms() {
        if (null == $this->_forms) {
            $form_handler = xoops_getmodulehandler('forms', 'formulize');
            $this->_forms = $form_handler->getFormsByApplication($this->appid);
        }
        return $this->_forms;
    }

		function getVar($key, $format = 's') {
			if($key == 'custom_code' AND $appid = $this->getVar('appid')) {
				$filename=XOOPS_ROOT_PATH."/modules/formulize/code/application_custom_code_".$appid.".php";
				$contents = '';
				if(file_exists($filename)) {
					$contents = file_get_contents($filename);
				}
				return $contents;
			}
			return parent::getVar($key, $format);
		}
}

#[AllowDynamicProperties]
class formulizeApplicationsHandler {
  var $db;

  // Applications retrieved so far in this request, keyed by appid, plus the key 'all' for the complete list.
  // A class property rather than a static local inside get(), so that insert() can clear it when it changes
  // what is stored - otherwise anything reading applications after a write in the same request gets the
  // state from before it.
  private static $cachedApps = array();

	function __construct(&$db) {
		$this->db =& $db;
	}

  function &create() {
		return new formulizeApplication();
	}

  /**
   * Forget everything cached about applications.
   * Called after any write that changes which forms are in an application, or an application's own
   * properties, so that later reads in the same request see the change.
   * @return void
   */
  public static function clearApplicationCache() {
    self::$cachedApps = array();
    self::$cachedTopLevelPositions = null;
  }

  function get($ids, $fid=0) { // takes a single ID or an array of ids, or the keyword 'all', Plus, if $fid is greater than 0, limit applications retrieved to ones where that form is involved
    $cachedApps =& self::$cachedApps;
    $idsArray = array();
    if(is_array($ids)) {
      $idsArray = $ids;
    } else {
      $idsArray[0] = $ids;
    }
		$sql = "";
    $foundApps = array();
    if($ids !== 'all') {
      // retrieve all the ids
      $queryIds = array();
      foreach($idsArray as $key=>$thisId) {
        // validate the id
        if ($thisId == 0 OR !is_numeric($thisId)) {
					continue;
        } else {
          if(isset($cachedApps[$thisId])) { // retrive the id from the cache if possible
            if($fid > 0 AND in_array($fid, $cachedApps[$thisId]->getVar('forms'))) {
              $foundApps[$key] = $cachedApps[$thisId];
              continue;
            }
          }
          // didn't find it in the cache, so mark it for retrieval
          $queryIds[] = $thisId;
        }
      }
      if($fid > 0) {
        $sql = 'SELECT * FROM '.$this->db->prefix("formulize_applications").' as t1, '.$this->db->prefix("formulize_application_form_link").' as t2 WHERE t1.appid IN ('.implode(",",$queryIds).') AND t1.appid = t2.appid AND t2.fid = '.$fid.' ORDER BY t1.name';
      } elseif(!empty($queryIds)) {
        $sql = 'SELECT * FROM '.$this->db->prefix("formulize_applications").' WHERE appid IN ('.implode(",",$queryIds).') ORDER BY name';
      }
    } else {
      if(isset($cachedApps['all'])) {
        if($fid > 0) {
          $matchingCachedApps = array();
          foreach($cachedApps['all'] as $thisCachedApp) {
            if(in_array($fid, $thisCachedApp->getVar('forms'))) {
              $matchingCachedApps[] = $thisCachedApp;
            }
          }
          return $matchingCachedApps;
        } else {
          return $cachedApps['all'];
        }
      }
      if($fid > 0) {
        $sql = 'SELECT * FROM '.$this->db->prefix("formulize_applications").' as t1, '.$this->db->prefix("formulize_application_form_link").' as t2 WHERE t1.appid = t2.appid AND t2.fid = '.$fid.' AND t2.appid > 0 ORDER BY t1.name';
      } else {
        $sql = 'SELECT * FROM '.$this->db->prefix("formulize_applications").' WHERE appid > 0 ORDER BY name';
      }
    }

    $links_handler = xoops_getmodulehandler('ApplicationMenuLinks', 'formulize'); // JAKEADDED

    // query the DB for the ids we're supposed to
    if ($sql AND $result = $this->db->query($sql)) {
      while($resultArray = $this->db->fetchArray($result)) {
        $newApp = new formulizeApplication();
        $newApp->assignVars($resultArray);
        $newAppId = $newApp->getVar('appid');
        $menulinks = $links_handler->get($newAppId); // JAKEADDED
        $newApp->assignVar('links', serialize($menulinks)); // JAKE ADDED
        $menulinks = $links_handler->get($newAppId,true); // JAKEADDED
        $newApp->assignVar('all_links', serialize($menulinks));
        // add in the forms
        $sql = 'SELECT link.fid, forms.form_title FROM '.$this->db->prefix("formulize_application_form_link").' as link, '.$this->db->prefix("formulize_id").' as forms WHERE link.appid = '.$newAppId.' AND forms.id_form = link.fid ORDER BY forms.form_title';
        $foundForms = array();
				$sortArray = array();
        if($formRes = $this->db->query($sql)) {
          while($formArray = $this->db->fetchArray($formRes)) {
            $foundForms[] = $formArray['fid'];
						$sortArray[] = trans($formArray['form_title']);
          }
					array_multisort($sortArray, SORT_NATURAL, $foundForms);
        }
        $newApp->assignVar('forms', serialize($foundForms)); // need to serialize arrays when assigning to array properties in the xoops object class
        $newApp->formsWhenLoaded = $foundForms;
        $cachedApps[$newAppId] = $newApp;
        if($ids === 'all') {
          $foundApps[] = $newApp;
        } else {
          $foundApps[array_search($newAppId,$idsArray)] = $newApp;
        }
      }
    }
    // fill in any holes in the $foundApps array if for some reason any items were missed
    if($ids === 'all') {
      // only cache under 'all' when this really is all the applications. When a form id was supplied the
      // result is the applications containing that one form, and storing that under 'all' would make the
      // next request for every application return only those - and a request for a different form return
      // the wrong ones, since the cached list is filtered again rather than re-read.
      if(!$fid) {
        $cachedApps['all'] = $foundApps;
      }
      return $foundApps;
    }
    if(is_array($ids)) {
      return $foundApps;
    } else {
      return $foundApps[0];
    }
	}

  function getAllApplications() {
    return $this->get('all');
  }

  function getApplicationsByForm($fid) {
    return $this->get('all',$fid);
  }

  /**
   * The ids of the applications with this name, ignoring case and any spaces at either end.
   * Names aren't unique, so there can be more than one.
   * @param string $name The application name
   * @return array The ids, oldest first
   */
  function getIdsByName($name) {
    $ids = array();
    $sql = "SELECT appid FROM ".$this->db->prefix("formulize_applications")." WHERE LOWER(TRIM(`name`)) = LOWER('".formulize_db_escape(trim($name))."') ORDER BY appid";
    if($result = $this->db->query($sql)) {
      while($row = $this->db->fetchArray($result)) {
        $ids[] = intval($row['appid']);
      }
    }
    return $ids;
  }

  function insert(&$appObject, $force=false) {
    if( get_class($appObject) != 'formulizeApplication'){
        return false;
    }
    if( !$appObject->isDirty() ){
        return true;
    }
    if( !$appObject->cleanVars() ){
        return false;
    }
    foreach( $appObject->cleanVars as $k=>$v ){
      ${$k} = $v;
    }
    if($appObject->isNew() || empty($appid)) {
        $sql = "INSERT INTO ".$this->db->prefix("formulize_applications") . " (`name`, `description`) VALUES (".$this->db->quoteString($name).", ".$this->db->quoteString($description).")";
    } else {
        $sql = "UPDATE ".$this->db->prefix("formulize_applications") . " SET `name` = ".$this->db->quoteString($name).", `description` = ".$this->db->quoteString($description)." WHERE appid = ".intval($appid);
    }

    if( false != $force ){
        $result = $this->db->queryF($sql);
    }else{
        $result = $this->db->query($sql);
    }

    if( !$result ){
      throw new Exception("This application could not be saved in the database. SQL dump:\n" . $sql . "\n".$this->db->error());
    }
    if( empty($appid) ){
      $appid = $this->db->getInsertId();
    }
    $appObject->assignVar('appid', intval($appid));

    // now assign the forms. Only the forms that were added to this object, or removed from it, since it was read are written. The
    // object's list can be out of date by now, so forms that someone else has put in the application, or taken out of it, since
    // then are left as they are.
    $forms = array_map('intval', $appObject->getVar('forms'));
    $formsWhenLoaded = array_map('intval', $appObject->formsWhenLoaded);
    $formsForRemoval = array_diff($formsWhenLoaded, $forms);
    $formsForInsert = array_diff($forms, $formsWhenLoaded);
    if($formsForInsert) {
      // someone else might have added the same form already
      $checkSQL = "SELECT fid FROM ".$this->db->prefix("formulize_application_form_link"). " WHERE appid=".intval($appid);
      $checkRes = $this->db->query($checkSQL);
      while($checkArray = $this->db->fetchArray($checkRes)) {
        $formsForInsert = array_diff($formsForInsert, array(intval($checkArray['fid'])));
      }
    }

    $formsSQL = array();
    if($formsForInsert) {
      $formsSQL[] = "INSERT INTO ".$this->db->prefix("formulize_application_form_link")." (`fid`, `appid`) VALUES (".implode(", ".intval($appid)."), (", $formsForInsert).", ".intval($appid).")";
    }
    if($formsForRemoval) {
      $formsSQL[] = "DELETE FROM ".$this->db->prefix("formulize_application_form_link")." WHERE `appid`=".intval($appid)." AND `fid` IN (".implode(", ", $formsForRemoval).")";
    }
    $formsSaved = true;
    foreach($formsSQL as $thisSQL) {
      if(!($force ? $this->db->queryF($thisSQL) : $this->db->query($thisSQL))) {
        $formsSaved = false;
      }
    }
    // this application's own properties and its list of forms have both potentially changed, so anything
    // cached about applications is now out of date
    self::clearApplicationCache();

    if(!$formsSaved) {
      throw new Exception("The forms in this application could not be saved in the database. SQL dump:\n" . implode("\n", $formsSQL) . "\n".$this->db->error());
		}
    $appObject->formsWhenLoaded = $forms;
    return $appid;
	}

  function delete($appid) {
    if(is_object($appid) AND get_class($appid) == "formulizeApplication") {
			$appid = $appid->getVar('appid');
		} elseif(!is_numeric($appid)) {
			return false;
		}

		// delete menu links from the db too
		$menuLinks = $this->getMenuLinksForApp($appid, 'all');
		foreach($menuLinks as $thisMenuLink) {
			$menuid = $thisMenuLink->getVar('menu_id');
			$this->deleteMenuLinkById($menuid);
		}

    $sql[] = "DELETE FROM ".$this->db->prefix("formulize_applications")." WHERE appid=$appid";
    $sql[] = "DELETE FROM ".$this->db->prefix("formulize_application_form_link")." WHERE appid=$appid";
    foreach($sql as $thisSql) {
      if(!$this->db->query($thisSql)) {
        throw new Exception("Could not delete application. SQL dump:\n" . $thisSql . "\n".$this->db->error()."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
      }
    }
    if($appid > 0) {
      $this->deleteFromTopLevelMenuOrder('application', $appid);
    }
    self::clearApplicationCache();
    return true;
  }
    function getMenuLinksForApp($appid,$all=false){
        $links_handler = xoops_getmodulehandler('ApplicationMenuLinks', 'formulize');
        if(!is_array($appid)) {
            $appid = array($appid);
        }
        $foundLinks = array();
        foreach($appid as $aid) {
            if($links = $links_handler->get($aid,$all)) {
                $foundLinks = array_merge($foundLinks, $links);
            }
        }
        return $foundLinks;
    }


    //modified Oct 2013 W.R.
    function insertMenuLink($appid,$menuitem, $force=false){


        $rank = 1;
        $rankquery = "SELECT MAX(`rank`) FROM `".$this->db->prefix("formulize_menu_links")."` WHERE appid=".intval($appid).";";
        if($result = $this->db->query($rankquery)) {
	    //if empty query, then rank = 1, else, rank is the next larger number
            $max = $this->db->fetchArray($result);
            $rank= $max['MAX(`rank`)']+1;
        }

        //0=menuid, 1=menuText, 2=screen, 3=url, 4=groupids, 5=default_screen  6=note
        $linkValues = explode("::",$menuitem);
//	error_log("link values ".print_r($linkValues));
        $insertsql = "INSERT INTO `".$this->db->prefix("formulize_menu_links")."` VALUES (null,". intval($appid).",'". formulize_db_escape($linkValues[2])."',".$rank.",'".formulize_db_escape($linkValues[3])."','".formulize_db_escape($linkValues[1])."','". formulize_db_escape($linkValues[6])."');";
				if($force) {
					$result = $this->db->queryF($insertsql);
				} else {
					$result = $this->db->query($insertsql);
				}
		if(!$result) {
			throw new Exception("Could not insert Menu Item. SQL dump:\n" . $insertsql . "\n".$this->db->error()."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
		}else{

			$menuid = $this->db->getInsertId();
			if($linkValues[4] != "null" and count((array) $linkValues[4]) > 0){
                $groupsThatCanView = explode(",",$linkValues[4]);
				$groupsThatCanView = array_map(array($this->db, 'escape'), $groupsThatCanView);
                $groupsWithDefaultPage = explode(",",$linkValues[5]);
				$groupsWithDefaultPage = array_map(array($this->db, 'escape'), $groupsWithDefaultPage);
				$defaultScreen = 0;
				foreach($groupsThatCanView as $groupid) {
                    //check for default screen
					if (in_array($groupid, $groupsWithDefaultPage)){
						$defaultScreen = 1;
					}
					$permissionsql = "INSERT INTO `".$this->db->prefix("formulize_menu_permissions")."` VALUES (null,".$menuid.",". $groupid.", ".$defaultScreen.")";
					if($force) {
						$result = $this->db->queryF($permissionsql);
					} else {
						$result = $this->db->query($permissionsql);
					}
					if(!$result) {
						throw new Exception("Could not insert Menu Item permissions.".$linkValues[4]." SQL dump:\n" . $permissionsql . "\n".$this->db->error()."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
					}
          $defaultScreen = 0;
				}
			}
			$this->syncAnonymousAccessToFormMenuBlock($force);
		}
	}
    //end of insertMenuLink()

    //$screen should be something like "sid=1" or "fid=1" be careful when you use it
    //Added by Jinfu FEB 2015
    function deleteMenuLinkByScreen($screen){
	$sql="Select menu_id,appid from ".$this->db->prefix("formulize_menu_links")." WHERE screen= '" .$screen."';";
	//error_log($sql);
	$res=$this->db->query($sql);
	while($array=$this->db->fetchArray($res)){
	    $this->deleteMenuLinkById($array['menu_id']);
	}
    }

     // modified Oct 2013 W.R.
    function updateMenuLink($appid,$menuitems){
        //0=menuid, 1=menuText, 2=screen, 3=url, 4=groupids, 5=default_screen 6=note
        $linkValues = explode("::",$menuitems);
	//error_log("link values ".print_r($linkValues));
        $updatesql = "UPDATE `".$this->db->prefix("formulize_menu_links").
	"` SET screen= '".formulize_db_escape($linkValues[2])."', url= '".formulize_db_escape($linkValues[3])."', link_text='".formulize_db_escape($linkValues[1])."',note='".formulize_db_escape($linkValues[6])."' where menu_id=".intval($linkValues[0])." AND appid=".intval($appid).";";
        if(!$result = $this->db->query($updatesql)) {
            throw new Exception("Error updating Menu Item. SQL dump:\n" . $updatesql . "\n".$this->db->error()."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
        }else{
			// the permissions are deleted and written again, so do it in a transaction, or the item's groups don't have it in between
			$this->db->beginTransaction();
        	//delete existing permissions for this menu item
        	$deletepermissions = "DELETE FROM `".$this->db->prefix("formulize_menu_permissions")."` WHERE menu_id=".intval($linkValues[0]).";";
       	 	$result = $this->db->query($deletepermissions);

       	 	if($linkValues[4] != "null" and count((array) $linkValues[4]) > 0){
                $groupsThatCanView = explode(",",$linkValues[4]);
				$groupsThatCanView = array_map(array($this->db, 'escape'), $groupsThatCanView);
                $groupsWithDefaultPage = explode(",",$linkValues[5]);
				$groupsWithDefaultPage = array_map(array($this->db, 'escape'), $groupsWithDefaultPage);
                $defaultScreen = 0;
        		foreach($groupsThatCanView as $groupid) {
                    //check for default screen
                    if (in_array($groupid, $groupsWithDefaultPage)){
                        $defaultScreen = 1;
                    }
                    $permissionsql = "INSERT INTO `".$this->db->prefix("formulize_menu_permissions")."` VALUES (null,".intval($linkValues[0]).",". $groupid.",".$defaultScreen.")";
           	     if(!$result = $this->db->query($permissionsql)) {
						$error = $this->db->error();
						$this->db->rollBack();
           	     	throw new Exception("Error updating Menu Item permissions.".$linkValues[4]." SQL dump:\n" . $permissionsql . "\n".$error."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
           	 		}
                    $defaultScreen = 0;
           		  }
        	 }
			$this->db->commit();
			// the item's groups may have gained or lost Anonymous
			$this->syncAnonymousAccessToFormMenuBlock();
		}
	}

	/**
	 * Relocate a form's menu links to follow the form as it moves between applications.
	 * Only acts when the form was removed from at least one application. The form's links in the
	 * removed-from applications are deduplicated by reference (so multiple identical links collapse
	 * to one), then moved into the first added-to application and copied into any others. If the form
	 * was not added to any new application, the orphaned links are deleted.
	 * @param array $removedFromApps Application ids the form was removed from
	 * @param array $addedToApps Application ids the form was added to
	 * @param int $fid The form id whose links should follow it
	 * @return bool True on success
	 * @throws Exception if any of the underlying SQL queries fail
	 */
	function relocateMenuLinksForForm($removedFromApps, $addedToApps, $fid) {
		$fid = intval($fid);
		if($fid <= 0 OR empty($removedFromApps)) {
			return true;
		}
		// appid 0 ("Forms with no app") is a valid container, so keep it - only drop negatives/non-numeric
		$addedToApps = array_values(array_filter(array_map('intval', (array) $addedToApps), function($appId) { return $appId >= 0; }));

		// 1. Identify all the form's menu links across the applications the form is leaving
		$menuIds = array();
		foreach((array) $removedFromApps as $removedApp) {
			$menuIds = array_merge($menuIds, $this->getMenuLinkIdsForForm($fid, $removedApp));
		}
		if(empty($menuIds)) {
			return true;
		}

		// 2. Deduplicate by reference: keep one survivor per distinct screen/url, mark the rest for deletion
		$survivors = array(); // referenceKey => menu_id
		$duplicates = array(); // menu_ids that duplicate a survivor's reference
		$sql = "SELECT menu_id, screen, url FROM ".$this->db->prefix("formulize_menu_links")." WHERE menu_id IN (".implode(",", $menuIds).")";
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($result)) {
				$referenceKey = $row['screen']."|".$row['url'];
				if(isset($survivors[$referenceKey])) {
					$duplicates[] = intval($row['menu_id']);
				} else {
					$survivors[$referenceKey] = intval($row['menu_id']);
				}
			}
		}
		$survivorIds = array_values($survivors);

		// remove the duplicate links (and their permissions) so each reference survives only once
		foreach($duplicates as $duplicateMenuId) {
			$this->deleteMenuLinkById($duplicateMenuId);
		}

		// 3. If the form was not added to any new application, the survivors are now orphaned, so delete them
		if(empty($addedToApps)) {
			foreach($survivorIds as $survivorMenuId) {
				$this->deleteMenuLinkById($survivorMenuId);
			}
			return true;
		}

		// 4. Move the survivors into the first added application, then copy them into any others
		$firstApp = array_shift($addedToApps);
		$this->moveMenuLink($survivorIds, $firstApp);
		foreach($addedToApps as $additionalApp) {
			foreach($survivorIds as $survivorMenuId) {
				$this->copyMenuLink($survivorMenuId, $additionalApp);
			}
		}
		return true;
	}

	/**
	 * Get the menu_ids of the links in a given application that point to a given form.
	 * A link belongs to the form if either its screen or url column references the form directly
	 * (fid=X) or references one of the form's screens (sid=Y, resolved back to the form). This is the
	 * single place that interprets how a link's target is stored.
	 * @param int $fid The form id to match
	 * @param int $appid The application id to search within
	 * @return array An array of menu_ids belonging to the form in that application
	 */
	function getMenuLinkIdsForForm($fid, $appid) {
		$fid = intval($fid);
		$appid = intval($appid);
		$menuIds = array();
		if($fid <= 0 OR $appid < 0) { // appid 0 is the "Forms with no app" container, so it is valid
			return $menuIds;
		}
		$screen_handler = xoops_getmodulehandler('screen', 'formulize');
		$sql = "SELECT menu_id, screen, url FROM ".$this->db->prefix("formulize_menu_links")." WHERE appid = ".$appid;
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($result)) {
				if($this->menuLinkReferencesForm($row['screen'], $row['url'], $fid, $screen_handler)) {
					$menuIds[] = intval($row['menu_id']);
				}
			}
		}
		return $menuIds;
	}

	/**
	 * Determine whether a menu link's screen/url references a given form.
	 * @param string $screen The link's screen column value (e.g. 'fid=5' or 'sid=12')
	 * @param string $url The link's url column value (may also contain an abbreviated fid=/sid= reference)
	 * @param int $fid The form id to match
	 * @param object $screen_handler The screen handler, for resolving sid= references back to a form
	 * @return bool True if the link references the form
	 */
	function menuLinkReferencesForm($screen, $url, $fid, $screen_handler) {
		$fid = intval($fid);
		foreach(array($screen, $url) as $reference) {
			if(!$reference) {
				continue;
			}
			// direct form reference: fid=X
			if(preg_match('/fid=(\d+)/', $reference, $matches) AND intval($matches[1]) === $fid) {
				return true;
			}
			// screen reference: sid=Y, resolve the screen back to its form
			if(preg_match('/sid=(\d+)/', $reference, $matches)) {
				$screenObject = $screen_handler->get(intval($matches[1]));
				if(is_object($screenObject) AND intval($screenObject->getVar('fid')) === $fid) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Move menu links to a different application by changing their appid. The menu_id is preserved,
	 * so the associated permission rows (keyed on menu_id) travel with the links automatically.
	 * @param array|int $menuIds A menu_id or array of menu_ids to move
	 * @param int $toAppId The application id to move the links into
	 * @return bool True on success
	 * @throws Exception if the SQL query fails
	 */
	function moveMenuLink($menuIds, $toAppId) {
		$toAppId = intval($toAppId);
		$menuIds = array_values(array_filter(array_map('intval', (array) $menuIds)));
		if(empty($menuIds) OR $toAppId < 0) { // appid 0 ("Forms with no app") is a valid target
			return true;
		}
		$sql = "UPDATE ".$this->db->prefix("formulize_menu_links")." SET appid = ".$toAppId." WHERE menu_id IN (".implode(",", $menuIds).")";
		if(!$result = $this->db->query($sql)) {
			throw new Exception("Error moving menu links. SQL dump:\n" . $sql . "\n".$this->db->error());
		}
		return true;
	}

	/**
	 * Copy a menu link into a different application, duplicating the link row with a new appid and
	 * cloning its permission rows (which are keyed on the new menu_id). The default_screen flag lives
	 * inside those permission rows, so it is preserved by the clone.
	 * @param int $menuId The menu_id of the link to copy
	 * @param int $toAppId The application id to copy the link into
	 * @return int|bool The new menu_id on success, or false if the source link could not be read
	 * @throws Exception if any insert fails
	 */
	function copyMenuLink($menuId, $toAppId) {
		$menuId = intval($menuId);
		$toAppId = intval($toAppId);
		if($menuId <= 0 OR $toAppId < 0) { // appid 0 ("Forms with no app") is a valid target
			return false;
		}
		// read the source link row
		$sql = "SELECT screen, url, link_text, note FROM ".$this->db->prefix("formulize_menu_links")." WHERE menu_id = ".$menuId;
		if(!$result = $this->db->query($sql) OR !$row = $this->db->fetchArray($result)) {
			return false;
		}
		// determine the next rank in the target application
		$rank = 1;
		if($rankResult = $this->db->query("SELECT MAX(`rank`) as maxrank FROM ".$this->db->prefix("formulize_menu_links")." WHERE appid = ".$toAppId)) {
			$rankRow = $this->db->fetchArray($rankResult);
			$rank = intval($rankRow['maxrank']) + 1;
		}
		// insert the new link row
		$insertSql = "INSERT INTO ".$this->db->prefix("formulize_menu_links")." (`appid`, `screen`, `rank`, `url`, `link_text`, `note`) VALUES (";
		$insertSql .= $toAppId.", '".formulize_db_escape($row['screen'])."', ".$rank.", '".formulize_db_escape($row['url'])."', '".formulize_db_escape($row['link_text'])."', '".formulize_db_escape($row['note'])."')";
		if(!$this->db->query($insertSql)) {
			throw new Exception("Error copying menu link. SQL dump:\n" . $insertSql . "\n".$this->db->error());
		}
		$newMenuId = $this->db->getInsertId();
		// clone the permission rows so the copy carries the same group access and default_screen flags
		if($permResult = $this->db->query("SELECT group_id, default_screen FROM ".$this->db->prefix("formulize_menu_permissions")." WHERE menu_id = ".$menuId)) {
			while($permRow = $this->db->fetchArray($permResult)) {
				$permInsert = "INSERT INTO ".$this->db->prefix("formulize_menu_permissions")." (`menu_id`, `group_id`, `default_screen`) VALUES (".intval($newMenuId).", ".intval($permRow['group_id']).", ".intval($permRow['default_screen']).")";
				if(!$this->db->query($permInsert)) {
					throw new Exception("Error copying menu link permissions. SQL dump:\n" . $permInsert . "\n".$this->db->error());
				}
			}
		}
		return $newMenuId;
	}

	/**
	 * Delete a menu link and its permission rows by menu_id.
	 * @param int $menuId The menu_id of the link to delete
	 * @return void
	 */
	function deleteMenuLinkById($menuId) {
		$menuId = intval($menuId);
		if($menuId <= 0) {
			return;
		}
		$sql= [
			"DELETE FROM ".$this->db->prefix("formulize_menu_links")." WHERE menu_id = ".$menuId,
			"DELETE FROM ".$this->db->prefix("formulize_menu_permissions")." WHERE menu_id = ".$menuId
		];
		foreach($sql as $query) {
			if($this->db->query($query) == false) {
				throw new Exception("Error deleting menu link. SQL dump:\n" . $query . "\n".$this->db->error());
			}
		}
		$this->deleteFromTopLevelMenuOrder('link', $menuId);

		$this->syncAnonymousAccessToFormMenuBlock();
	}

	/**
	 * Let anonymous users read the Form Menu block if, and only if, at least one menu item is visible to
	 * them. Without the block they could not see the item, and with it but no items they would get an
	 * empty menu. Called after every change to which groups can see menu items.
	 * @param bool $force Whether to write with queryF, for callers that write their menu items that way
	 * @return void
	 * @throws Exception if the block permission could not be written
	 */
	function syncAnonymousAccessToFormMenuBlock($force=false) {
		$formMenuBlockId = 24; // enforced by the override script in the installer
		$gperm_handler = xoops_gethandler('groupperm');
		$menuLinksHandler = xoops_getmodulehandler('applicationMenuLinks', 'formulize');
		$hasMenuItems = $menuLinksHandler->groupCanSeeAnyMenuLink(XOOPS_GROUP_ANONYMOUS);
		$canReadMenuBlock = $gperm_handler->checkRight('block_read', $formMenuBlockId, XOOPS_GROUP_ANONYMOUS, 1, false);
		if($hasMenuItems == $canReadMenuBlock) {
			return;
		}
		if($hasMenuItems) {
			$written = $gperm_handler->addRight('block_read', $formMenuBlockId, XOOPS_GROUP_ANONYMOUS, 1, $force);
		} else {
			$criteria = new icms_db_criteria_Compo(new icms_db_criteria_Item('gperm_name', 'block_read'));
			$criteria->add(new icms_db_criteria_Item('gperm_itemid', $formMenuBlockId));
			$criteria->add(new icms_db_criteria_Item('gperm_modid', 1));
			$criteria->add(new icms_db_criteria_Item('gperm_groupid', XOOPS_GROUP_ANONYMOUS));
			$written = $gperm_handler->deleteAll($criteria, $force);
		}
		if(!$written) {
			throw new Exception("Could not update anonymous access to the menu block. ".$this->db->error()."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
		}
	}

	// added Oct 2013 W.R.
    function updateSorting($Links){
        foreach($Links as $link) {
  			$menu_id = $link->getVar('menu_id');
  			$rank = $link->getVar('rank');
        	$updatesql = "UPDATE `".$this->db->prefix("formulize_menu_links")."` SET `rank`= ".$rank." where menu_id=".$menu_id.";";
        	if(!$result = $this->db->query($updatesql)) {
            	throw new Exception("Error sorting Menu List. SQL dump:\n" . $updatesql . "\n".$this->db->error()."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
        	}
        }
	}

    //added Oct 2013
    function getGroupsWithDefaultScreen(){

        $sql = 'SELECT group_concat( DISTINCT(group_id) separator \',\') as default_screen FROM '.$this->db->prefix("formulize_menu_permissions");
        $sql .= ' WHERE default_screen = 1' ;

        if ($result = $this->db->query($sql)) {
            $resultArray = $this->db->fetchArray($result);
            return $resultArray['default_screen'];
        }
        else {
            throw new Exception("Error checking default screen. SQL dump:\n" . $sql . "\n".$this->db->error()."\nPlease contact <a href=mailto:info@formulize.org>info@formulize.org</a> for assistance.");
        }
    }

	// The places of the items at the top level of the menu, worked out once per request; see getTopLevelMenuPositions()
	private static $cachedTopLevelPositions = null;

	/**
	 * Where each item at the top level of the menu is: the applications, "Forms with no app" and the links that are
	 * beside the applications rather than in one. formulize_menu_order has the order that was saved. Anything it doesn't
	 * list comes after what it does: the applications by name, then the top-level links in the order they were made,
	 * then "Forms with no app". So with nothing saved, the order is the applications by name and then "Forms with no
	 * app", as it always was. See ai-context/menus.md.
	 * "Forms with no app" is always given a place, whether or not it has any links.
	 * @return array Keys 'application:<appid>' (0 for "Forms with no app") and 'link:<menu_id>', in order, each with its place, counting from 1
	 * @throws Exception if the order could not be read
	 */
	function getTopLevelMenuPositions() {
		if (self::$cachedTopLevelPositions !== null) {
			return self::$cachedTopLevelPositions;
		}
		// everything that can be at the top level, in the order it has when it isn't listed
		$unlisted = array();
		foreach ($this->getAllApplications() as $application) {
			$unlisted['application:' . intval($application->getVar('appid'))] = true;
		}
		$sql = "SELECT menu_id FROM " . $this->db->prefix("formulize_menu_links") . " WHERE appid = " . FORMULIZE_MENU_TOP_LEVEL . " ORDER BY menu_id";
		if (!$result = $this->db->query($sql)) {
			throw new Exception("Could not read the links at the top level of the menu. SQL dump:\n" . $sql . "\n" . $this->db->error());
		}
		while ($row = $this->db->fetchArray($result)) {
			$unlisted['link:' . intval($row['menu_id'])] = true;
		}
		$unlisted['application:0'] = true;

		$positions = array();
		$sql = "SELECT item_type, item_id FROM " . $this->db->prefix("formulize_menu_order") . " ORDER BY position, order_id";
		// A site that has this code but hasn't been updated yet has no formulize_menu_order table. It has no saved order
		// either, so it gets the order it has always had, rather than an error on every page with the menu on it,
		// including the admin page that runs the update.
		$result = $this->db->query($sql);
		while ($result AND $row = $this->db->fetchArray($result)) {
			$key = $row['item_type'] . ':' . intval($row['item_id']);
			if (isset($unlisted[$key])) { // a row for something that has gone is left out
				$positions[$key] = count($positions) + 1;
				unset($unlisted[$key]);
			}
		}
		foreach (array_keys($unlisted) as $key) {
			$positions[$key] = count($positions) + 1;
		}
		self::$cachedTopLevelPositions = $positions;
		return $positions;
	}

	/**
	 * The top level of the menu, in order: the applications, the links beside them, and "Forms with no app". This is the
	 * one place that works out the order of the menu, so the menu block, the Menu tab in the admin UI and the MCP tools
	 * all show the same thing. See ai-context/menus.md.
	 * @param bool $all True for every link, false for only the links the current user's groups can see
	 * @return array Each item is an array with 'type' ('application', 'link' or 'noapp'), 'id' (the appid, or the menu_id
	 * of a link) and 'position'. An application also has 'application', its object, and 'links', its menu links. "Forms
	 * with no app" has 'links', and is only included when it has links. A link has 'link', its menu link object, and is
	 * only included when it can be seen (or $all is true). Applications are included whether they have links or not.
	 * @throws Exception if the menu could not be read
	 */
	function getTopLevelMenu($all = false) {
		$linksHandler = xoops_getmodulehandler('applicationMenuLinks', 'formulize');
		$applications = array();
		foreach ($this->getAllApplications() as $application) {
			$applications[intval($application->getVar('appid'))] = $application;
		}
		$topLevelLinks = $linksHandler->get(FORMULIZE_MENU_TOP_LEVEL, $all);
		$noAppLinks = $linksHandler->get(0, $all);
		$items = array();
		foreach ($this->getTopLevelMenuPositions() as $key => $position) {
			list($type, $id) = explode(':', $key);
			$id = intval($id);
			if ($type == 'application' AND $id == 0) {
				if (count($noAppLinks) > 0) {
					$items[] = array('type' => 'noapp', 'id' => 0, 'position' => $position, 'links' => $noAppLinks);
				}
			} elseif ($type == 'application' AND isset($applications[$id])) {
				$links = $applications[$id]->getVar($all ? 'all_links' : 'links');
				$items[] = array('type' => 'application', 'id' => $id, 'position' => $position, 'application' => $applications[$id], 'links' => is_array($links) ? $links : array());
			} elseif ($type == 'link' AND isset($topLevelLinks[$id])) {
				$items[] = array('type' => 'link', 'id' => $id, 'position' => $position, 'link' => $topLevelLinks[$id]);
			}
		}
		return $items;
	}

	/**
	 * The Home link, which is always the first thing in the menu. It goes to the All Applications page, which has the activity
	 * lists and every menu link, unless the site chooses a form or screen. It's a setting, and not a menu link, so it isn't in
	 * getTopLevelMenu(). See ai-context/menus.md.
	 * @return array 'name', not escaped; 'shown', whether the site shows it, see userGetsHomeLink() for who does; 'target', the form or screen the site chose, as fid=N or sid=N, or an empty string for All Applications
	 */
	function getHomeLink() {
		$config = xoops_gethandler('config')->getConfigsByCat(0, getFormulizeModId());
		$name = isset($config['menuHomeLinkName']) ? trim($config['menuHomeLinkName']) : '';
		$target = isset($config['menuHomeLinkTarget']) ? $config['menuHomeLinkTarget'] : '';
		return array(
			'name' => $name !== '' ? $name : _AM_MENU_HOME,
			'shown' => !empty($config['menuHomeLinkShown']), // a site that hasn't been updated yet doesn't have the setting, or the link
			'target' => $this->getFormIdOfTarget($target) ? $target : '',
		);
	}

	/**
	 * Save the Home link's settings.
	 * @param string $name Its name. Blank, or the name it has to start with, follows the language of the site
	 * @param bool $shown Whether it's in the menu
	 * @param string $target Where it goes, one of the keys from getMenuLinkTargetOptions(), or an empty string for All Applications
	 * @return bool True if they were all saved
	 */
	function saveHomeLink($name, $shown, $target) {
		$name = trim($name);
		if ($target !== '' AND !$this->getFormIdOfTarget($target)) {
			return false;
		}
		$settings = array(
			'menuHomeLinkName' => ($name === _AM_MENU_HOME ? '' : $name),
			'menuHomeLinkShown' => ($shown ? 1 : 0),
			'menuHomeLinkTarget' => $target,
		);
		foreach ($settings as $setting => $value) {
			if (!$item = formulize_resolveConfigItem($setting, 'formulize')) {
				return false;
			}
			$item->setVar('conf_value', $value, true); // setConfValueForInput() would take quotes and < and > out of the name. It's escaped where it's shown
			if (!xoops_gethandler('config')->insertConfig($item)) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The form that a menu target is about.
	 * @param string $target A form or screen, as fid=N or sid=N
	 * @return int The form id, or 0 if the target isn't one of those, or the form or screen doesn't exist
	 */
	private function getFormIdOfTarget($target) {
		if (!preg_match('/^(fid|sid)=(\d+)$/', (string) $target, $matches)) {
			return 0;
		}
		$fid = intval($matches[2]);
		if ($matches[1] == 'sid') {
			$screen = xoops_getmodulehandler('screen', 'formulize')->get($fid);
			$fid = is_object($screen) ? intval($screen->getVar('fid')) : 0;
		}
		return ($fid AND xoops_getmodulehandler('forms', 'formulize')->get($fid)) ? $fid : 0;
	}

	/**
	 * The form or screen the Home link goes to for the current user, which is also where people start when their groups have no
	 * start page. Someone who can't see the one the site chose goes to All Applications instead, so the link works for everyone.
	 * While the link is hidden, it goes nowhere, so people start on All Applications. See ai-context/menus.md
	 * @return object|false A menu link object that goes there, or false for All Applications
	 */
	function getHomeScreenForUser() {
		global $xoopsUser;
		$homeLink = $this->getHomeLink();
		if ($homeLink['target'] === '' OR !$homeLink['shown']) {
			return false;
		}
		$groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
		if (!xoops_gethandler('groupperm')->checkRight('view_form', $this->getFormIdOfTarget($homeLink['target']), $groups, getFormulizeModId())) {
			return false;
		}
		$menuLink = new formulizeApplicationMenuLink();
		$menuLink->setVar('screen', $homeLink['target']);
		$menuLink->setVar('url', '');
		return $menuLink;
	}

	/**
	 * Whether the current user gets the Home link, when the site shows it. They do if there's something where it goes. With one
	 * link in their whole menu and no activity lists, application.php sends them on from All Applications to that link, so
	 * there's no page to go to.
	 * @param array $menuItems The user's menu, from getTopLevelMenu()
	 * @return bool
	 */
	function userGetsHomeLink($menuItems) {
		if ($this->getHomeScreenForUser()) {
			return true;
		}
		$linkCount = 0;
		foreach ($menuItems as $menuItem) {
			foreach ($menuItem['type'] == 'link' ? array($menuItem['link']) : $menuItem['links'] as $menuLink) {
				if (resolveMenuLinkURL($menuLink) !== false AND ++$linkCount > 1) {
					return true;
				}
			}
		}
		return count(xoops_getmodulehandler('activityLists', 'formulize')->getListsForUser()) > 0;
	}

	/**
	 * Save the order of the top level of the menu. The list has to name every application and every top-level link,
	 * once each, and "Forms with no app" (application 0) when it has any links. "Forms with no app" may be named when it
	 * has none, so that a list read before its last link was deleted still saves.
	 * @param array $items In order, each an array of a type ('application' or 'link') and an id: array(array('application', 3), array('link', 41), array('application', 0))
	 * @return bool True if the order was saved, false if the list didn't name everything once (nothing is saved then)
	 * @throws Exception if the order could not be written
	 */
	function saveTopLevelMenuOrder($items) {
		if (!is_array($items)) {
			return false;
		}
		$keys = array();
		foreach ($items as $item) {
			if (!is_array($item) OR count($item) != 2 OR !in_array($item[0], array('application', 'link'), true) OR !is_numeric($item[1])) {
				return false;
			}
			$keys[] = $item[0] . ':' . intval($item[1]);
		}
		if (count($keys) != count(array_unique($keys))) {
			return false;
		}
		$required = array_keys($this->getTopLevelMenuPositions());
		$linksHandler = xoops_getmodulehandler('applicationMenuLinks', 'formulize');
		if (count($linksHandler->get(0, true)) == 0) {
			$required = array_values(array_diff($required, array('application:0')));
			$optional = array('application:0');
		} else {
			$optional = array();
		}
		if (array_diff($required, $keys) OR array_diff($keys, $required, $optional)) {
			return false;
		}
		$table = $this->db->prefix("formulize_menu_order");
		$sql = array("DELETE FROM $table");
		foreach ($keys as $index => $key) {
			list($type, $id) = explode(':', $key);
			$sql[] = "INSERT INTO $table (item_type, item_id, position) VALUES ('" . formulize_db_escape($type) . "', " . intval($id) . ", " . ($index + 1) . ")";
		}
		foreach ($sql as $thisSql) {
			if (!$this->db->query($thisSql)) {
				self::$cachedTopLevelPositions = null;
				throw new Exception("Could not save the order of the menu. SQL dump:\n" . $thisSql . "\n" . $this->db->error());
			}
		}
		self::$cachedTopLevelPositions = null;
		return true;
	}

	/**
	 * Remove an item from the saved order of the top level of the menu, when it is deleted.
	 * @param string $type 'application' or 'link'
	 * @param int $id The appid or menu_id
	 * @return void
	 * @throws Exception if the order could not be written
	 */
	function deleteFromTopLevelMenuOrder($type, $id) {
		$sql = "DELETE FROM " . $this->db->prefix("formulize_menu_order") . " WHERE item_type = '" . formulize_db_escape($type) . "' AND item_id = " . intval($id);
		if (!$this->db->query($sql)) {
			throw new Exception("Could not update the order of the menu. SQL dump:\n" . $sql . "\n" . $this->db->error());
		}
		self::$cachedTopLevelPositions = null;
	}

	/**
	 * The forms and screens a menu link can go to, for the dropdown in the admin UI. A link to a URL is chosen
	 * separately, beside the dropdown.
	 * @return array Keys 'fid=N' and 'sid=N', each with its label, escaped for HTML; screens are under their form
	 */
	function getMenuLinkTargetOptions() {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$screen_handler = xoops_getmodulehandler('screen', 'formulize');
		$options = array();
		foreach ($form_handler->getAllForms() as $formObject) {
			$fid = intval($formObject->getVar('id_form'));
			$options['fid=' . $fid] = $formObject->getVar('title');
			foreach ($screen_handler->getObjects(null, $fid) as $screen) {
				$options['sid=' . intval($screen->getVar('sid'))] = "&nbsp;&nbsp;&nbsp;" . $screen->getVar('title');
			}
		}
		return $options;
	}

	/**
	 * The groups that can be given menu links, for the admin UI: every group except the groups made for entries, which
	 * take their menu links from their template group (see formulizeHandler::propagateTemplateGroupPermissions).
	 * @return array Each an array with 'id', 'name' (escaped for HTML) and 'isFormBased' (whether it is a template group), in the order the groups were made
	 */
	function getMenuLinkGroupOptions() {
		$member_handler = xoops_gethandler('member');
		$groups = array();
		foreach ($member_handler->getGroups() as $group) {
			if ($group->getVar('entry_id') > 0) {
				continue;
			}
			$groups[] = array(
				'id' => intval($group->getVar('groupid')),
				'name' => $group->getVar('name'),
				'isFormBased' => ($group->getVar('is_group_template') == 1),
			);
		}
		return $groups;
	}

	/**
	 * Get the admin UI metadata necessary to display the form listings for the application
	 * @param formulizeApplication|int application_object_or_id The application we're working with, or its id. Zero for 'forms with no application'.
	 * @return array formsInApp An array of the metadata necessary for the form listings
	 */
	function getFormMetadataForAdminUI($application_object_or_id) {
		global $xoopsUser;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$gperm_handler = xoops_gethandler('groupperm');
		$screen_handler = xoops_getmodulehandler('screen', 'formulize');
		$framework_handler = xoops_getmodulehandler('frameworks', 'formulize');
		$aid = intval(is_object($application_object_or_id) ? $application_object_or_id->getVar('appid') : $application_object_or_id);
		$formsInApp = array();
		$adminLayoutTopAndLeftForForms = $this->getAdminLayoutTopAndLeftForForms($aid);
		$formObjects = $form_handler->getFormsByApplication(is_object($application_object_or_id) ? $application_object_or_id : $aid);
		if(is_array($formObjects)) {
			foreach($formObjects as $thisFormObject) {
				if (!$gperm_handler->checkRight("edit_form", $thisFormObject->getVar('id_form'), $xoopsUser->getGroups(), getFormulizeModId())) {
						continue;
				}
				$formsInApp[$thisFormObject->getVar('id_form')]['name'] = $thisFormObject->getVar('title');
				$formsInApp[$thisFormObject->getVar('id_form')]['fid'] = $thisFormObject->getVar('id_form'); // forms tab uses fid
				$hasDelete = $gperm_handler->checkRight("delete_form", $thisFormObject->getVar('id_form'), $xoopsUser->getGroups(), getFormulizeModId());
				$formsInApp[$thisFormObject->getVar('id_form')]['hasdelete'] = $hasDelete;
				// get the default screens for each form too
				$defaultFormScreen = $thisFormObject->getVar('defaultform');
				$defaultListScreen = $thisFormObject->getVar('defaultlist');
				$defaultFormObject = $screen_handler->get($defaultFormScreen);
				if (is_object($defaultFormObject)) {
						$defaultFormName = $defaultFormObject->getVar('title');
				}
				$defaultListObject = $screen_handler->get($defaultListScreen);
				if (is_object($defaultListObject)) {
						$defaultListName = $defaultListObject->getVar('title');
				}
				$formLinks = $framework_handler->formatFrameworksAsRelationships(array($framework_handler->get(-1)), $thisFormObject->getVar('id_form'));
				$formsInApp[$thisFormObject->getVar('id_form')]['form'] = $thisFormObject;
				$formsInApp[$thisFormObject->getVar('id_form')]['defaultformscreenid'] = $defaultFormScreen;
				$formsInApp[$thisFormObject->getVar('id_form')]['defaultlistscreenid'] = $defaultListScreen;
				$formsInApp[$thisFormObject->getVar('id_form')]['defaultformscreenname'] = $defaultFormName;
				$formsInApp[$thisFormObject->getVar('id_form')]['defaultlistscreenname'] = $defaultListName;
				$formsInApp[$thisFormObject->getVar('id_form')]['lockedform'] = $thisFormObject->getVar('lockedform');
				$formsInApp[$thisFormObject->getVar('id_form')]['istableform'] = $thisFormObject->getVar('tableform');
				$formsInApp[$thisFormObject->getVar('id_form')]['top'] = (isset($adminLayoutTopAndLeftForForms[$thisFormObject->getVar('id_form')]['top']) AND $adminLayoutTopAndLeftForForms[$thisFormObject->getVar('id_form')]['top']) ? $adminLayoutTopAndLeftForForms[$thisFormObject->getVar('id_form')]['top']: '0px';
				$formsInApp[$thisFormObject->getVar('id_form')]['left'] = (isset($adminLayoutTopAndLeftForForms[$thisFormObject->getVar('id_form')]['left']) AND $adminLayoutTopAndLeftForForms[$thisFormObject->getVar('id_form')]['left']) ? $adminLayoutTopAndLeftForForms[$thisFormObject->getVar('id_form')]['left']: '0px';
				$formsInApp[$thisFormObject->getVar('id_form')]['links'] = $formLinks[0]['content']['links'];
			}
		}
		return $formsInApp;
	}

  /**
   * Fetch the top and left values for the admin layout of the forms in the given application
   * @param int aid The application id of the application we're working with. Zero for 'forms with no application'.
   * @return array Returns a multidimensional array, first level key is the form id, second level has two keys, top and left, for the top and left css values (ie: 345.677px). Or an empty array if the application id is not valid.
   */
  function getAdminLayoutTopAndLeftForForms($aid) {
    $positions = array();
    $aid = intval($aid);
    if($aid) {
      $sql = 'SELECT `fid`, `top`, `left` FROM '.$this->db->prefix('formulize_application_form_link').' WHERE appid = '.$aid;
      if($res = $this->db->query($sql)) {
        while($row = $this->db->fetchRow($res)) {
          $positions[$row[0]]['top'] = $row[1];
          $positions[$row[0]]['left'] = $row[2];
        }
      }
    }
    return $positions;
  }

  /**
   * Set the top and left values for forms based on what was passed back through the admin UI, which will include the aid
   * @return boolean True or false depending on the result of the query
   */
  function setAdminLayoutTopAndLeftForForms() {
		$adminLayoutTopAndLeftForForms = array();
		$positions = array(); // will be a multidimensional array of the positions for the forms. Top level key is the appid, second is form id, third level keys are top and left, for the top and left css values (ie: 345.677px)
		foreach($_POST['formTop'] as $appidDotFid=>$topValue) {
			$leftValue = $_POST['formLeft'][$appidDotFid];
			list($aid, $fid) = explode('.',$appidDotFid);
			$aid = intval($aid);
			$fid = intval($fid);
			$adminLayoutTopAndLeftForForms[$aid] = $this->getAdminLayoutTopAndLeftForForms($aid);
			if($topValue != '0px' AND $leftValue != '0px' AND ($adminLayoutTopAndLeftForForms[$aid][$fid]['top'] != $topValue OR $adminLayoutTopAndLeftForForms[$aid][$fid]['left'] != $leftValue)) {
				$positions[$aid][$fid]['top'] = $topValue;
				$positions[$aid][$fid]['left'] = $leftValue;
			}
		}
		foreach($positions as $aid=>$formPositions) {
			foreach($formPositions as $fid=>$topAndLeft) {
				$sql = 'UPDATE '.$this->db->prefix('formulize_application_form_link')." SET `top` = '".formulize_db_escape($topAndLeft['top'])."', `left` = '".formulize_db_escape($topAndLeft['left'])."' WHERE appid = $aid AND fid = $fid";
				if(!$res = $this->db->query($sql)) {
					return false;
				}
			}
		}
		return true;
	}

}

function buildMenuLinkURL($menulink) {
    $url = $menulink->getExpandedUrl();
    if(strlen($url) > 0){
        if(substr($url, 0, 1)=="/") {
            $url = XOOPS_URL.$url;
        } else {
            $pos = strpos($url,"://");
            if($pos === false){
                $url = "http://".$url;
            }
        }
    }
    return $url;
}

function resolveMenuLinkURL($menulink) {
    if($url = buildMenuLinkURL($menulink)) {
        return $url;
    }
    include_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions.php';
    global $xoopsUser;
    $screen_value = $menulink->getVar("screen");
    $sid = strstr($screen_value, 'sid=') ? intval(str_replace('sid=', '', $screen_value)) : 0;
    $fid = strstr($screen_value, 'fid=') ? intval(str_replace('fid=', '', $screen_value)) : 0;
    $menuLinkScreenId = $sid;
    if(!$menuLinkScreenId && $fid) {
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $gperm_handler = xoops_gethandler('groupperm');
        $mid = getFormulizeModId();
        $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0 => XOOPS_GROUP_ANONYMOUS);
        $menulinkFormObject = $form_handler->get($fid);
        if(!$menulinkFormObject) {
            return false;
        }
        $singleEntryMetadata = getSingle($fid, ($xoopsUser ? $xoopsUser->getVar('uid') : 0)); // returns array with flag and entry as keys
				$singleEntry = $singleEntryMetadata['flag'];
        $view_globalscope = $gperm_handler->checkRight("view_globalscope", $fid, $groups, $mid);
        $view_groupscope = $gperm_handler->checkRight("view_groupscope", $fid, $groups, $mid);
        if((!$singleEntry AND $xoopsUser) OR $view_globalscope OR ($view_groupscope AND $singleEntry != "group")) {
            $menuLinkScreenId = $menulinkFormObject->getVar('defaultlist');
        } else {
            $menuLinkScreenId = $menulinkFormObject->getVar('defaultform');
        }
    }
    if($menuLinkScreenId) {
        $screen_handler = xoops_getmodulehandler('screen', 'formulize');
        $menuLinkScreen = $screen_handler->get($menuLinkScreenId);
        if($menuLinkScreen && ($alternateURL = formulize_buildAlternateURL(formulize_alternateURLParts($menuLinkScreen)))) {
            return $alternateURL;
        }
    }
    return XOOPS_URL . "/modules/formulize/index.php?" . $screen_value;
}



