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

// these are indexes in the ele_value array
define("EV_MULTIPLE_LIST_COLUMNS",          10);    // display multiple columns from linked lists for display in lists
define("EV_MULTIPLE_FORM_COLUMNS",          17);    // display multiple columns from linked lists for display in form elements
define("EV_MULTIPLE_SPREADSHEET_COLUMNS",   11);    // display multiple columns from linked lists for export to spreadsheets

define("SPREADSHEET_EXPORT_FOLDER",         "/cache/");   // used to be /modules/formulize/export/

$codeToIncludejQueryWhenNecessary = "
if (typeof jQuery == 'undefined') {
    var head = document.getElementsByTagName('head')[0];
    script = document.createElement('script');
    script.id = 'jQuery';
    script.type = 'text/javascript';
    script.src = '".XOOPS_URL."/modules/formulize/libraries/jquery/jquery-1.4.2.min.js';
    head.appendChild(script);
}
if (typeof jQuery.ui == 'undefined') {
    var head = document.getElementsByTagName('head')[0];
    script = document.createElement('script');
    script.id = 'jQueryUI';
    script.type = 'text/javascript';
    script.src = '".XOOPS_URL."/modules/formulize/libraries/jquery/jquery-ui-1.8.2.custom.min.js';
    head.appendChild(script);
    stylesheet = document.createElement('link');
    stylesheet.rel = 'stylesheet';
    stylesheet.type = 'text/css';
    stylesheet.href = '".XOOPS_URL."/modules/formulize/libraries/jquery/css/start/jquery-ui-1.8.2.custom.css';
    head.appendChild(stylesheet);
}
";

/**
 * Deduce form and form relationship from legacy formframe/mainform params.
 *
 * Some of the oldest parts of the internal API originally required a relationship
 * (formerly called a framework) to be specified. Later we allowed specifying a form
 * only instead of requiring a relationship. But this was accomplished by making the
 * semantics of the parameters flexible, which is terrible design. This function was
 * intended to make it easy to tease out what the form id and relationship id
 * should be, based on these old, flexible parameters.
 *
 * The idea was to make it "easier" for API users, so the only variables they had to
 * specify were the first one(s) no matter how they were using the API . The only
 * defense of this approach is that it predated named parameters in PHP.
 *
 * @param mixed $formframe The relationship ID, or name. Unless mainform is not specified, in which case this is the form ID, or handle, or title(!). Use IDs or handles!
 * @param int $mainform If formframe is referencing a relationship, then this is the form ID, or handle or title(!). Use IDs or handles!
 * @return array Array containing [form_id, relationship_id]
 * @throws exception If the passed param(s) are non numeric and cannot be resolved to an ID
 */
function getFormFramework($formframe, $mainform=0) {
	static $cachedToReturn = array();
	global $xoopsDB;
	if($formframe AND isset($cachedToReturn[$formframe]) AND is_array($cachedToReturn[$formframe]) AND isset($cachedToReturn[$formframe][$mainform])) { return $cachedToReturn[$formframe][$mainform]; }
	if ($mainform) {
		// a relationship and mainform pair
		$frid = intval($formframe);
		$fid = intval($mainform);
		$formIdentifier = $mainform;
		if (!$frid AND $formframe !== 0 AND $formframe !== "0") { // if the relationship identifier was a name, convert to the id
			$frameIDQueryResult = q("SELECT frame_id FROM " . $xoopsDB->prefix("formulize_frameworks") . " WHERE frame_name='" . formulize_db_escape($formframe) . "'");
			if(count($frameIDQueryResult) == 0 OR !$frid = intval($frameIDQueryResult[0]['frame_id'])) {
				throw new Exception("Cannot identify relationship using this text '".strip_tags(htmlspecialchars($formframe))."'");
			}
		}
	} else {
		// a form by itself
		$frid = 0;
		$fid = intval($formframe);
		$formIdentifier = $formframe;
	}
	if (!$fid) { // if the form identifier was a title or handle, convert to the id
		$formIDQueryResult = q("SELECT id_form FROM " . $xoopsDB->prefix("formulize_id") . " WHERE form_title = '" . formulize_db_escape($formIdentifier) . "' OR form_handle = '" . formulize_db_escape($formIdentifier) . "'");
		if(count($formIDQueryResult) == 0 OR !$fid = intval($formIDQueryResult[0]['id_form'])) {
			throw new Exception("Cannot identify a form using this text '".strip_tags(htmlspecialchars($formIdentifier))."'");
		}
	}
	$to_return[0] = $fid;
	$to_return[1] = $frid;
	$cachedToReturn[$formframe][$mainform] = $to_return;
	return $to_return;
}

/**
 * Get the title of a form
 *
 * @param int $formIdentifier The form ID or handle
 * @return string The form title. getFormObject will throw exception if identifier is invalid.
 */
function getFormTitle($formIdentifier) {
	$formObject = getFormObject($formIdentifier);
	return html_entity_decode($formObject->getVar('form_title'));
}

/**
 * Get the form handle of a form
 *
 * @param int $formIdentifier The form ID or handle
 * @return string The form handle. getFormObject will throw exception if identifier is invalid.
 */
function getFormHandle($formIdentifier) {
	$formObject = getFormObject($formIdentifier);
	return html_entity_decode($formObject->getVar('form_handle'));
}

/**
 * Get a form object based on ID or handle
 *
 * @param int $formIdentifier The form ID or handle.
 * @return object The form object
 * @throws exception if the identifier is invalid
 */
function getFormObject($formIdentifier) {
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	if($formObject = $form_handler->get($formIdentifier)) {
		return $formObject;
	}
	throw new Exception("Could not retrieve form object with identifier $formIdentifier");
}

/**
 * Gather user names from specified groups. Used in the generation of user lists for user list elements.
 *
 * Returns a list of user full names for all users in specified groups.
 *
 * @param array $groups Array of group IDs to consider. Usually the active user's groups, but could be an arbitrary list.
 * @param string $nametype Optional. Either 'uname' or 'name' for the name type to return. 'name' is deprecated.
 * @param bool $requireAllGroups Optional. If true, only names of users who are members of ALL specified groups
 * @param mixed $filter Optional filter for user profile form. Deprecated.
 * @param bool $limitByUsersGroups Optional. Flag to limit the names returned to users who have a group in common with the active user. Defaults to false, but if the groups passed in are the same as the active user's groups, then this will be set to false regardless of the value passed in, since it would be redundant.
 * @param array $declaredUsersGroups Optional. Defaults to an empty array. This should be an array of groups that the 'declared' user is a member of. The 'declared' user is the active user(?). This seems to always be true in the contexts where this function is called.
 * @return array Associative array of user names indexed by UID
 */
function gatherNames($groups, $nametype='uname', $requireAllGroups=false, $filter=false, $limitByUsersGroups=false, $declaredUsersGroups=array()) {

		// this will always, or almost always be true?? And so limitByUsersGroups will be overriden to false almost always?
		if ($groups == $declaredUsersGroups) {
        $limitByUsersGroups = false;
    }

    $member_handler = xoops_gethandler('member');
    $all_users = array();
    $all_users_limited = array();
    $usersByGroup = array();
    foreach ($groups as $group) {
        $groupusers = $member_handler->getUsersByGroup($group);
        $all_users = array_merge((array)$groupusers, $all_users);
        if (in_array($group, $declaredUsersGroups) AND $group != XOOPS_GROUP_USERS) {
            // build a list of just the users in the declared user's groups
            $all_users_limited = array_merge((array)$groupusers, $all_users_limited);
        }
        $usersByGroup[$group] = $groupusers;
    }

    // if we require users to be people who are members of all specified groups...take the intersection of the user lists from all the groups
    if ($requireAllGroups) {
        $foundUsers = false;
        foreach ($usersByGroup as $group => $theseUsers) {
            // only include the users from this group if we're not limiting by the users groups, or if we are limiting, then there must be at least one user in this group who is in some group that the user is also a member of (not necessarily this group...current user and the matched user might have a different group in common, not this one, that's fine, we'll still use this group)
            if (!$limitByUsersGroups OR count((array) array_intersect($all_users_limited, $theseUsers))>0) {
                if (!$foundUsers) {
                    // need to seed the all users array so there's something to intersect with the first time, otherwise the list will be empty
                    $all_users = $theseUsers;
                }
                $foundUsers = true;
                $all_users = array_intersect((array)$theseUsers, $all_users);
            }
        }
    } elseif ($limitByUsersGroups) {
        // if we don't require people to be part of all groups, but we still want to limit by the user's own groups, then we simply use the subset of the groups that the declared user is a member of
        $all_users = $all_users_limited;
    }
    array_unique($all_users);

    // now convert the user id list into a set of objects
    $criteria = new Criteria('uid', "(".implode(",",$all_users).")", 'IN');
    $all_users = $member_handler->getUsers($criteria);

    $found_names = array();
    $found_uids = array();
    foreach ($all_users as $user) {
        $found_names[$user->getVar('uid')] = $user->getVar($nametype) != "" ? $user->getVar($nametype) : $user->getVar('uname');
        $found_uids[$user->getVar('uid')] = $user->getVar('uid');
    }

    // handle any filter that might be specified on the user profile form

    // determine which form the "User Profile" is
    $module_handler = xoops_gethandler('module');
    $config_handler = xoops_gethandler('config');
    $formulizeModule = $module_handler->getByDirname("formulize");
    $formulizeConfig = $config_handler->getConfigsByCat(0, $formulizeModule->getVar('mid'));
    $fid = (isset($formulizeConfig['profileForm']) AND $formulizeConfig['profileForm']) ? intval($formulizeConfig['profileForm']) : 0;

    if (is_array($filter) AND $fid) {
        $filterElements = $filter[0];
        $filterOps = $filter[1];
        $filterTerms = $filter[2];
        include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";
        $start = true;
        for ($filterId = 0;$filterId<count((array) $filterElements);$filterId++) {
            if ($ops[$i] == "NOT") {
                $ops[$i] = "!=";
            }
            if (!$start) {
                $filter .= "][";
            }
            $start = false;
            $filterText .= $filterElements[$filterId]."/**/".$filterTerms[$filterId]."/**/".$filterOps[$filterId];
        }
        $profileData = gatherDataset($fid, filter: $filterText, scope: makeUidFilter($found_uids), frid: 0);
        $real_found_names = array();
        foreach ($profileData as $thisData) {
            $thisUid = getValue($thisData, "creation_uid");
            $real_found_names[$thisUid] = $found_names[$thisUid];
        }
        unset($found_names);
        $found_names = $real_found_names;
    }

    natcasesort($found_names);
    return $found_names;
}

/**
 * WEBSITE ADDRESS LISTS
 *
 * Two features ask an administrator to name other websites: the screen setting for who may embed a
 * screen, and the preference for who may call the Public API. They ask for the same thing in the
 * same words, so they read it with the same code, and someone who learns the format on one page
 * finds it works on the other.
 *
 * What the two do with the answer is where they part company. Embedding hands the list to the
 * browser in a Content-Security-Policy header and lets the browser decide; the Public API has to
 * decide for itself, in PHP, whether the Origin header on a request matches. So the shared part is
 * reading a written address into a pattern, and each feature keeps its own use of that pattern.
 */

/**
 * Split a setting into the entries the administrator wrote.
 *
 * Entries are separated by line or by comma, and never by spaces: a line like "not a url" has to
 * stay in one piece, or it would be read as three separate single-word hostnames, each of which
 * looks perfectly valid on its own.
 *
 * @param string $value The saved setting
 * @return array One entry per line or comma, still exactly as written
 */
function formulize_splitOriginSetting($value) {
    return preg_split('/[\r\n,]+/', (string) $value);
}

/**
 * Read one written website address into the parts that decide what it matches.
 *
 * All the natural ways of naming a website are accepted, because people type these by hand:
 *
 *   example.com                  a domain on its own, meaning either http or https
 *   www.example.com
 *   HTTPS://Example.com/a/page   a pasted page address; only the website part is kept
 *   *.example.com                any subdomain
 *   *example.com                 read as *.example.com, the only thing it could mean
 *   example.com:8443             a port, which then has to match exactly
 *   *                            every website, which only the Public API accepts
 *
 * A parsed pattern is built only from lowercase letters, digits, dots, hyphens and a port number.
 * That is what stops a newline or a semicolon reaching a response header and turning one setting
 * into a second directive.
 *
 * @param string $entry One address as it was written
 * @return array|bool array('everything'=>bool, 'scheme'=>string|null, 'host'=>string,
 *   'wildcard'=>bool, 'port'=>string|null), or FALSE if it cannot be read as an address.
 *   A NULL scheme means the address named no scheme, and so matches either one.
 */
function formulize_parseOriginPattern($entry) {
    $entry = trim($entry);
    if ($entry === '') {
        return false;
    }
    if ($entry === '*') {
        return array('everything' => true, 'scheme' => null, 'host' => '*', 'wildcard' => true, 'port' => null);
    }
    $scheme = null;
    if (preg_match('#^([A-Za-z][A-Za-z0-9+.-]*)://(.*)$#', $entry, $matches)) {
        // any scheme is read, not only http and https: a browser extension calling the Public API
        // sends an origin of its own kind, and an administrator has to be able to name it.
        // Embedding narrows this to http and https, because that is all it can act on.
        $scheme = strtolower($matches[1]);
        $entry = $matches[2];
    }
    // only the website part of a pasted address is kept
    $entry = preg_split('#[/?\#]#', $entry, 2)[0];
    $port = null;
    if (preg_match('#^(.*):([0-9]{1,5})$#', $entry, $matches)) {
        $entry = $matches[1];
        $port = $matches[2];
    }
    $host = strtolower($entry);
    $wildcard = false;
    $bareHost = $host;
    if (strpos($host, '*') !== false) {
        // a wildcard only means anything as the whole leftmost label
        if (substr($host, 0, 1) !== '*') {
            return false;
        }
        $bareHost = ltrim(substr($host, 1), '.');
        if (strpos($bareHost, '*') !== false) {
            return false;
        }
        $wildcard = true;
    }
    if (!preg_match('#^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$#', $bareHost)) {
        return false;
    }
    return array('everything' => false, 'scheme' => $scheme, 'host' => $bareHost, 'wildcard' => $wildcard, 'port' => $port);
}

/**
 * Write a parsed pattern back out as text.
 *
 * @param array $pattern From formulize_parseOriginPattern()
 * @return string The address in its canonical written form
 */
function formulize_renderOriginPattern($pattern) {
    if (!empty($pattern['everything'])) {
        return '*';
    }
    return ($pattern['scheme'] === null ? '' : $pattern['scheme'].'://')
        .($pattern['wildcard'] ? '*.' : '')
        .$pattern['host']
        .($pattern['port'] === null ? '' : ':'.$pattern['port']);
}

/**
 * Whether an address matches a pattern from an administrator's list.
 *
 * A pattern that names no scheme matches either scheme, so an administrator who does not type
 * "https://" still gets a working entry. A wildcard matches subdomains and not the domain itself,
 * so *.example.com covers www.example.com but not example.com. A port has to match exactly,
 * present or absent, since a different port is a different website as far as a browser is concerned.
 *
 * @param array $address A parsed concrete address, from formulize_parseOriginPattern()
 * @param array $pattern A parsed pattern from the administrator's list
 * @return bool
 */
function formulize_originMatchesPattern($address, $pattern) {
    if (!empty($pattern['everything'])) {
        return true;
    }
    if ($pattern['scheme'] !== null AND $pattern['scheme'] !== $address['scheme']) {
        return false;
    }
    if ($pattern['port'] !== $address['port']) {
        return false;
    }
    if (!$pattern['wildcard']) {
        return $pattern['host'] === $address['host'];
    }
    $suffix = '.'.$pattern['host'];
    return (strlen($address['host']) > strlen($suffix)
        AND substr($address['host'], -strlen($suffix)) === $suffix);
}

/**
 * The entries in a setting that cannot be read as website addresses.
 *
 * They stay in the saved setting so the administrator can see and correct them, and this is what
 * the settings pages use to say which ones are being ignored.
 *
 * Entries are ignored for two different reasons, and an administrator needs to be told which. An
 * entry that cannot be read at all is a typo. An entry that reads perfectly well but is not
 * something this particular setting can act on - a lone * in the embedding list, say - is not a
 * typo, and telling someone their * "cannot be read as a website address" sends them looking for a
 * mistake that isn't there.
 *
 * @param string $value The saved setting
 * @param callable|null $usableCheck Given a parsed pattern, says whether this particular setting can
 *   act on it. Embedding uses this to rule out a lone *.
 * @return array array('unreadable' => array, 'unusable' => array), each holding the entries exactly
 *   as they were written
 */
function formulize_invalidOriginEntries($value, $usableCheck = null) {
    $invalid = array('unreadable' => array(), 'unusable' => array());
    foreach (formulize_splitOriginSetting($value) as $entry) {
        if (trim($entry) === '') {
            continue;
        }
        $pattern = formulize_parseOriginPattern($entry);
        if (!$pattern) {
            $invalid['unreadable'][] = trim($entry);
        } elseif ($usableCheck AND !call_user_func($usableCheck, $pattern)) {
            $invalid['unusable'][] = trim($entry);
        }
    }
    return $invalid;
}

/**
 * Whether a setting has any entries that are being ignored.
 *
 * @param array $invalid From formulize_invalidOriginEntries()
 * @return bool
 */
function formulize_hasInvalidOriginEntries($invalid) {
    return (bool) ($invalid['unreadable'] OR $invalid['unusable']);
}

/**
 * A note about entries that are being ignored, for a settings page or a screen's settings.
 *
 * The single place this note is written. The Formulize preferences and the screen settings page
 * both show it, so that an administrator who has met it on one recognises it on the other, and so
 * that its wording only ever has to be corrected once.
 *
 * @param string $value The saved setting
 * @param callable|null $usableCheck Passed through to formulize_invalidOriginEntries()
 * @return string HTML for the note, or an empty string when every entry is in use
 */
function formulize_originSettingWarningHtml($value, $usableCheck = null) {
    $invalid = formulize_invalidOriginEntries($value, $usableCheck);
    if (!formulize_hasInvalidOriginEntries($invalid)) {
        return '';
    }
    $html = formulize_settingsWarningStylesHtml()."<div class='formulize-settings-warning'>";
    if ($invalid['unreadable']) {
        $html .= formulize_invalidOriginEntriesHtml($invalid['unreadable'],
            _AM_ORIGINS_UNREADABLE_ONE, _AM_ORIGINS_UNREADABLE_MANY, _AM_ORIGINS_UNREADABLE_HELP);
    }
    if ($invalid['unusable']) {
        $html .= formulize_invalidOriginEntriesHtml($invalid['unusable'],
            _AM_ORIGINS_UNUSABLE_ONE, _AM_ORIGINS_UNUSABLE_MANY, _AM_ORIGINS_UNUSABLE_HELP);
    }
    return $html.'<p>'._AM_ORIGINS_KEPT.'</p></div>';
}

/**
 * One group of ignored entries, listed under a heading and followed by an explanation.
 *
 * @param array $entries The entries, exactly as they were written
 * @param string $headingOne Heading when there is exactly one
 * @param string $headingMany Heading when there is more than one
 * @param string $help The paragraph explaining what to do about them
 * @return string HTML
 */
function formulize_invalidOriginEntriesHtml($entries, $headingOne, $headingMany, $help) {
    $list = '';
    foreach ($entries as $entry) {
        $list .= '<li><code>'.htmlspecialchars($entry).'</code></li>';
    }
    return '<b>'.(count($entries) === 1 ? $headingOne : $headingMany).'</b>'
        ."<ul>$list</ul><p>$help</p>";
}

/**
 * The websites allowed to embed a screen, ready for the frame-ancestors header.
 *
 * A lone * is not accepted here. Embedding is something an administrator grants website by website:
 * an empty setting means no other website may frame the screen, and allowing every website on the
 * internet to frame it is not a choice this setting offers. Only http and https addresses are kept,
 * since a page can only be framed over one of those.
 *
 * @param string $value The saved setting
 * @return array The addresses, in canonical form and deduplicated
 */
function formulize_parseEmbedOrigins($value) {
    $origins = array();
    foreach (formulize_splitOriginSetting($value) as $entry) {
        $pattern = formulize_parseOriginPattern($entry);
        if ($pattern AND formulize_originPatternCanBeFramed($pattern)) {
            $origin = formulize_renderOriginPattern($pattern);
            $origins[$origin] = $origin;
        }
    }
    return array_values($origins);
}

/**
 * Whether a parsed pattern is one that embedding can act on.
 *
 * @param array $pattern From formulize_parseOriginPattern()
 * @return bool
 */
function formulize_originPatternCanBeFramed($pattern) {
    return (empty($pattern['everything'])
        AND ($pattern['scheme'] === null OR $pattern['scheme'] === 'http' OR $pattern['scheme'] === 'https'));
}

/**
 * The note about entries in an embedding setting that are being ignored.
 *
 * Used by both the screen settings page and the site-wide preference, so the two say the same
 * thing in the same words about the same list.
 *
 * @param string $value The saved setting
 * @return string HTML for the note, or an empty string when every entry is in use
 */
function formulize_embedOriginsWarningHtml($value) {
    return formulize_originSettingWarningHtml($value, 'formulize_originPatternCanBeFramed');
}

/**
 * Whether this site may be embedded in other websites at all.
 *
 * The single switch over everything to do with embedding, off unless an administrator turns it on.
 * While it is off, no website can frame any part of this site, whatever is named in the site-wide
 * setting or on an individual screen. Those lists are left alone, so turning it back on restores
 * exactly what was allowed before.
 *
 * @return bool
 */
function formulize_embeddingAllowed() {
    return (bool) formulize_moduleConfigValue('formulizeEmbeddingEnabled');
}

/**
 * Read one Formulize preference, whichever module's page this request belongs to.
 *
 * The one way Formulize preferences are read from code that can run on any page. When the request
 * belongs to Formulize itself the preferences are already in $xoopsModuleConfig, so that is used;
 * otherwise they are fetched once and kept for the rest of the request.
 *
 * @param string $name The preference name
 * @return mixed The value, or an empty string when it is not set
 */
function formulize_moduleConfigValue($name) {
    global $xoopsModuleConfig;
    if (isset($xoopsModuleConfig[$name])) {
        return $xoopsModuleConfig[$name];
    }
    static $formulizeConfig = null;
    if ($formulizeConfig === null) {
        $config_handler = xoops_gethandler('config');
        $formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
    }
    return isset($formulizeConfig[$name]) ? $formulizeConfig[$name] : '';
}

/**
 * The theme an embedded screen renders with.
 *
 * A preference rather than something an administrator has to define in mainfile.php. The shipped
 * theme is the default; a site that wants to design its own copies the folder, and then chooses it
 * here. FALSE when the chosen theme is not installed, or is not marked as an embed theme (see
 * FORMULIZE_EMBED_THEME_MARKER), which leaves an embedded screen rendering with the site's ordinary
 * theme rather than with nothing.
 *
 * @return string|bool The theme folder name, or FALSE if it isn't an installed embed theme
 */
function formulize_embedThemeName() {
    $theme = formulize_moduleConfigValue('formulizeEmbedTheme');
    if (!$theme) {
        $theme = FORMULIZE_DEFAULT_EMBED_THEME;
    }
    // a theme folder name reaches the filesystem, so it may only ever be a plain folder name
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $theme)) {
        return false;
    }
    return (is_dir(ICMS_THEME_PATH.'/'.$theme) AND formulize_themeIsAnEmbedTheme($theme)) ? $theme : false;
}

/**
 * The site theme whose styling an embedded screen borrows.
 *
 * An embed theme keeps no stylesheet of its own beyond a few overrides. It borrows the site's
 * theme, so an embedded screen looks like the rest of the site and never falls behind it. Embedding
 * leaves theme_set alone (header.php picks the embed theme by folder name instead), so theme_set is
 * still the site's theme here. It is also what chooses the screen templates, so the stylesheet and
 * the markup it was written for always come from the same theme.
 *
 * @return string The theme folder name
 */
function formulize_embedBaseTheme() {
    global $icmsConfig;
    $theme = $icmsConfig['theme_set'];
    if (!$theme OR !is_dir(ICMS_THEME_PATH.'/'.$theme) OR formulize_themeIsAnEmbedTheme($theme)) {
        $theme = 'Anari'; // the site's theme is missing, or is itself an embed theme
    }
    return $theme;
}

/**
 * The stylesheet links an embedded screen needs in order to look like the site's own theme.
 *
 * These are whatever the site theme's own head loads, minus anything that belongs to its chrome.
 * Themes differ in this - one starts with a reset stylesheet, one has colours, font and logo set on
 * the Appearance page - and an embedded screen that loads only style.css would lose everything that
 * a theme keeps outside it. Last comes the theme's css/embed.css, if it has one, where a theme
 * corrects whatever its layout assumes about the window. The embed theme itself names no site
 * theme's markup, so a new theme never needs anything changed there.
 *
 * The Appearance settings belong to whichever theme is being rendered, and on an embedded screen
 * that is the embed theme. icms_view_theme_Factory::getThemesList() leaves embed themes out, so the
 * Appearance code falls back to the site's theme, which is the one being borrowed here.
 *
 * @param bool $rtl TRUE for a right-to-left language, which a theme may keep separate stylesheets for
 * @return string HTML to print in the head
 */
function formulize_embedBaseThemeStylesheets($rtl = false) {
    $theme = formulize_embedBaseTheme();
    $folder = '/themes/'.$theme.'/'.($rtl ? 'rtl/' : '').'css/';
    $html = '';
    foreach (array('reset.css', 'style.css') as $name) { // style.css brings anything it @imports, such as tokens.css
        if ($name == 'style.css' OR file_exists(XOOPS_ROOT_PATH.$folder.$name)) {
            $html .= '<link rel="stylesheet" type="text/css" media="all" href="'.XOOPS_URL.$folder.$name
                .'?v='.formulize_get_file_version($folder.$name).'" />'."\n";
        }
    }
    // Colours, font and logo from the Appearance page, for a theme that uses them. After the theme's
    // stylesheet, so the settings win. Checked for rather than required because the Appearance page
    // arrived in a separate line of development from embedding; once both are merged the check always
    // passes and can go.
    $appearanceFile = XOOPS_ROOT_PATH.'/modules/formulize/include/appearance.php';
    if (file_exists($appearanceFile)) {
        require_once $appearanceFile;
        if (formulize_themeSupportsAppearance($theme)) {
            $html .= formulize_renderAppearanceHead();
        }
    }
    // the theme's own corrections for being shown in a frame, if it needs any
    $embedStylesheet = $folder.'embed.css';
    if (file_exists(XOOPS_ROOT_PATH.$embedStylesheet)) {
        $html .= '<link rel="stylesheet" type="text/css" media="all" href="'.XOOPS_URL.$embedStylesheet
            .'?v='.formulize_get_file_version($embedStylesheet).'" />'."\n";
    }
    return $html;
}

/**
 * The template that wraps an embedded screen in the borrowed site theme's own content area.
 *
 * A theme's stylesheet often finds the screen through the elements its layout puts around it, so
 * a theme can supply embed-content.html, which prints $icms_contents inside those elements and leaves
 * out its header and menus. The embed theme includes it in place of the screen.
 *
 * @return string The template's path under the themes folder, or an empty string when the site
 *   theme has none and the screen is drawn on its own
 */
function formulize_embedBaseThemeContentTemplate() {
    $template = formulize_embedBaseTheme().'/embed-content.html';
    return file_exists(ICMS_THEME_PATH.'/'.$template) ? $template : '';
}

/**
 * THEME PICKERS AND EMBED THEMES
 *
 * A theme is a folder under /themes with a theme.html file in it, and that file is exactly what
 * puts the folder in the list of themes a site can choose. An embed theme needs a theme.html like
 * any other, so it cannot be kept out of that list by leaving something out.
 *
 * So it is marked instead. A file named by FORMULIZE_EMBED_THEME_MARKER in the folder says "this
 * theme is for rendering screens inside somebody else's page". icms_view_theme_Factory::getThemesList()
 * leaves marked themes out, so every picker that chooses how the site itself looks is without them,
 * and formulize_embedThemesList() below lists them for the one preference that chooses how an
 * embedded screen looks. formulize_selectableThemesList() applies the same rule to a list from
 * anywhere else, such as the admin themes. Copying an
 * embed theme to design your own carries the marker along with everything else, so a copy behaves
 * the way the original did without anything having to be registered anywhere.
 */

/**
 * What an embedded screen shows when the visitor is not allowed to see it.
 *
 * An embedded screen cannot send somebody to the login page: that page may only be framed by this
 * site, so the browser blanks the frame and the visitor is left looking at an empty box on someone
 * else's website, with nothing saying what happened or what to do. So the screen says it here, in
 * the frame, and offers to open itself in a new tab, where signing in works normally.
 *
 * Two situations reach this, and they need different words. Nobody is signed in, which is the
 * ordinary case - the session cookie does not travel into a frame on another website unless the
 * site is set up for that - and signing in is the answer. Or somebody is signed in and still may
 * not see this screen, where signing in is not the answer and saying so would only send them round
 * in circles.
 *
 * @param string $returnUrl The screen's own address, to come back to after signing in
 * @return string HTML for the message
 */
function formulize_embeddedNoPermissionHtml($returnUrl) {
    global $xoopsUser;
    $openUrl = $returnUrl;
    if ($xoopsUser) {
        $message = _formulize_NO_PERMISSION;
        $invitation = _formulize_EMBED_NOPERM_ACCOUNT;
    } else {
        $message = _formulize_EMBED_SIGNIN_NEEDED;
        $invitation = _formulize_EMBED_SIGNIN_NEWTAB;
        $openUrl = XOOPS_URL.'/user.php?xoops_redirect='.urlencode($returnUrl);
    }
    return "<div class='formulize-embed-nopermission'>"
        ."<p>".htmlspecialchars($message)."</p>"
        ."<p>".htmlspecialchars($invitation)."</p>"
        ."<p><a href='".htmlspecialchars($openUrl)."' target='_blank' rel='noopener'>"
        .htmlspecialchars(_formulize_EMBED_OPEN_NEWWINDOW)."</a></p>"
        ."</div>";
}

/**
 * The HTML to paste into another website's page to embed this screen.
 *
 * Generated rather than written out in the documentation for somebody to adapt, because four
 * things in it have to be right and only this end knows them: the screen's own address, the
 * address of the helper script on this site, the formulize_embed parameter, and a size that holds
 * up in a page we cannot see.
 *
 * That parameter is what tells Formulize to render without site chrome in the handful of browsers
 * that do not send Sec-Fetch-Dest. It costs nothing to have it there on every browser, and putting
 * it in the generated snippet means nobody has to know it exists, or find out the hard way that
 * they needed it. formulize-embed.js also adds it to any iframe that reaches it without one, so a
 * hand-written iframe ends up in the same place.
 *
 * The address is always index.php?sid=, never the alternate address the screen may have under
 * Alternate URLs. An embedded screen is often reached through a name on the host website's own domain
 * pointed at this server, and the rewrite rules that serve the alternate addresses are not part of
 * that arrangement, so the tidy address is one more thing to get working for no gain: nobody ever
 * sees the address that is in an iframe.
 *
 * The size is set here as well as in formulize-embed.js, so the frame is right in the moment
 * before the script is parsed, and still right if the script never arrives - blocked, or this site
 * moved and the src went stale. Without it the browser falls back to the 300x150 that CSS gives
 * any replaced element with no size of its own.
 *
 * No minimum width here, though applyMinWidth() in formulize-embed.js puts one on in the one case
 * that needs it. Deciding that takes a measurement of the host's page, and nothing written here can
 * take one: 100vw is the window rather than the column, so it hangs the frame over the side of a
 * narrow page, and 100% cannot lift the collapse a floor exists for. So it is left to the script,
 * which is the only thing here that can measure anything.
 *
 * WHICH ADDRESS. The code carries FORMULIZE_ADDRESS_PLACEHOLDER where this site's address goes,
 * for the administrator to fill in. This site's own address is right for a screen used anonymously
 * on a website on another domain; a screen whose visitors need to be signed in is reached through a
 * second address on the host website's own domain, pointed at this server, and nothing here can know
 * what that is. The settings page used to show the code twice, once with each, which was a lot of
 * duplication to make sense of without the documentation to hand. One copy with a placeholder, and a
 * pointer to the documentation for the signed-in case, says the same thing.
 *
 * The attributes go one to a line with src last, so the long address is at the end of the snippet
 * rather than on its first line. That is the shape the documentation shows it in as well.
 *
 * @param object $screen The screen
 * @return string The code to paste, as plain text - escape it for display
 */
function formulize_screenEmbedCode($screen) {
    $address = FORMULIZE_ADDRESS_PLACEHOLDER;
    $title = $screen->getVar('title', 'n');
    return '<iframe data-formulize-embed'."\n"
        .'        title="'.htmlspecialchars($title ? $title : _AM_EMBED_CODE_DEFAULT_TITLE).'"'."\n"
        .'        style="width:100%;height:600px;border:0"'."\n"
        .'        src="'.$address.'/modules/formulize/index.php?sid='.intval($screen->getVar('sid')).'&formulize_embed=1"></iframe>'."\n"
        .'<script src="'.$address.'/modules/formulize/libraries/embed/formulize-embed.js"></script>';
}

/**
 * The styling for a settings-page warning, on the first call and never again.
 *
 * Every warning carries its own styling rather than relying on some other warning to have put it
 * on the page. They appear on different settings pages and in different combinations, and the
 * styling used to be emitted only by the Authorization header check, so a warning shown without
 * that one on the page rendered unstyled.
 *
 * @return string A style block, or an empty string once it has already been rendered
 */
function formulize_settingsWarningStylesHtml() {
    static $rendered = false;
    if ($rendered) {
        return '';
    }
    $rendered = true;
    return "
    <style type='text/css'>
    .formulize-settings-warning { border-left: 4px solid #c0392b; background: #fdf3f2; padding: 0.75em 1em; margin: 1em 0; }
    .formulize-settings-warning p { margin: 0.6em 0; }
    .formulize-settings-warning ul { margin: 0.4em 0 0.6em 1.5em; }
    .formulize-settings-warning code { font-family: monospace; background: #fff; padding: 0 0.3em; border: 1px solid #e0d0cf; }
    .formulize-settings-code { font-family: monospace; background: #fff; padding: 0 0.3em; border: 1px solid #e0d0cf; }
    </style>";
}

/**
 * Whether a theme folder is an embed theme.
 *
 * @param string $theme The theme folder name
 * @return bool
 */
function formulize_themeIsAnEmbedTheme($theme) {
    return file_exists(ICMS_THEME_PATH.'/'.$theme.'/'.FORMULIZE_EMBED_THEME_MARKER);
}

/**
 * The themes a site can choose for its own pages, ie: every installed theme except the embed ones.
 *
 * @param array|null $themes The list to filter, or NULL for every installed theme
 * @return array folder name => folder name
 */
function formulize_selectableThemesList($themes = null) {
    if ($themes === null) {
        $themes = icms_view_theme_Factory::getThemesList();
    }
    foreach (array_keys($themes) as $theme) {
        if (formulize_themeIsAnEmbedTheme($theme)) {
            unset($themes[$theme]);
        }
    }
    return $themes;
}

/**
 * The themes available for rendering embedded screens.
 *
 * The shipped theme is always offered, even before anything has been chosen, so the preference
 * never presents an empty list.
 *
 * @return array folder name => folder name
 */
function formulize_embedThemesList() {
    $themes = array();
    // not from icms_view_theme_Factory::getThemesList(), which leaves embed themes out
    foreach (icms_core_Filesystem::getDirList(ICMS_THEME_PATH.'/') as $theme) {
        if (file_exists(ICMS_THEME_PATH.'/'.$theme.'/theme.html') AND formulize_themeIsAnEmbedTheme($theme)) {
            $themes[$theme] = $theme;
        }
    }
    if (!$themes AND is_dir(ICMS_THEME_PATH.'/'.FORMULIZE_DEFAULT_EMBED_THEME)) {
        $themes[FORMULIZE_DEFAULT_EMBED_THEME] = FORMULIZE_DEFAULT_EMBED_THEME;
    }
    return $themes;
}

/**
 * The websites allowed to frame any page of this site.
 *
 * Set in the Formulize preferences, and meant for a site that is reached through an LMS or a
 * portal that displays it in a frame. These apply everywhere, so a website named here does not
 * need repeating on each screen that it embeds.
 *
 * @return array The websites, in canonical form, or none at all when embedding is turned off
 */
function formulize_siteFrameAncestors() {
    if (!formulize_embeddingAllowed()) {
        return array();
    }
    return formulize_parseEmbedOrigins(formulize_moduleConfigValue('formulizeFrameAncestors'));
}

/**
 * The canonical form of one written website address, if embedding can act on it.
 *
 * @param string $entry One address as it was written
 * @return string|bool The canonical address, or FALSE when it cannot be read or cannot be used
 */
function formulize_embedOriginCanonical($entry) {
    $pattern = formulize_parseOriginPattern($entry);
    if ($pattern AND formulize_originPatternCanBeFramed($pattern)) {
        return formulize_renderOriginPattern($pattern);
    }
    return false;
}

/**
 * The list of websites to show when editing a screen's embedding setting: the site-wide websites
 * first, then the screen's own, with no website twice. Entries of the screen's that cannot be read
 * are kept as written so the administrator can correct them.
 *
 * @param string $screenValue The screen's saved embedOrigins
 * @return string One website per line
 */
function formulize_screenEmbedOriginsForEditing($screenValue) {
    $lines = formulize_siteFrameAncestors();
    $seen = array_flip($lines);
    foreach (formulize_splitOriginSetting($screenValue) as $entry) {
        $entry = trim($entry);
        if ($entry === '') {
            continue;
        }
        $canonical = formulize_embedOriginCanonical($entry);
        $key = $canonical !== false ? $canonical : $entry;
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $lines[] = $entry;
        }
    }
    return implode("\n", $lines);
}

/**
 * The value to save for a screen's embedding setting, given what was in the box: the site-wide
 * websites are taken out, since they apply to the screen anyway and are shown in the box only for
 * reference. That way a change to the site-wide list reaches every screen.
 *
 * @param string $postedValue What the administrator submitted
 * @return string One website per line, as written
 */
function formulize_screenEmbedOriginsForSaving($postedValue) {
    $siteOrigins = array_flip(formulize_siteFrameAncestors());
    $keep = array();
    foreach (formulize_splitOriginSetting($postedValue) as $entry) {
        $entry = trim($entry);
        if ($entry === '') {
            continue;
        }
        $canonical = formulize_embedOriginCanonical($entry);
        if ($canonical === false OR !isset($siteOrigins[$canonical])) {
            $keep[] = $entry;
        }
    }
    return implode("\n", $keep);
}

/**
 * Tell browsers which other websites may show this screen in a frame.
 *
 * Every page of the site already says who may frame it, so a screen that names no websites is
 * left alone and inherits that. A screen that names some sends the header again, allowing those
 * websites as well as the ones allowed across the whole site.
 *
 * @param object $screen The screen about to be rendered
 * @return void
 */
function formulize_sendScreenFrameAncestorsHeader($screen) {
    if (!is_object($screen) OR !formulize_embeddingAllowed()) {
        return;
    }
    if ($origins = formulize_parseEmbedOrigins($screen->getVar('embedOrigins', 'n'))) {
        formulize_sendFrameAncestorsHeader(array_merge(formulize_siteFrameAncestors(), $origins));
    }
}

/**
 * Deduce the current URL, including full query string, etc. Caches the first instance found. Resets cache if a rewriteruleAddress is specified
 * @param string $rewriteruleAddress If passed in, this value will be used instead of the URI. Intended to seed the current URL in cases where we need to modify the canonical URL because it is using rewrite rules and pointing to an invalid identifier.
 * @return string The current URL, from cache if already determined and no rewriteruleAddress was specified
 */
function getCurrentURL($rewriteruleAddress='') {
    static $url = "";
    if (!$url OR $rewriteruleAddress) {
			$url = formulize_siteURLForPath($rewriteruleAddress ? "/$rewriteruleAddress/" : $_SERVER['REQUEST_URI']);
		}
    return $url;
}

/**
 * The address the visitor asked for, exactly as they asked for it. getCurrentURL() can differ from this,
 * because when a clean URL names an entry the visitor may not see, formulize_handleHtaccessRewriteRule()
 * takes the entry out of it. Use this where the visitor has to come back to where they were going, such
 * as after logging in, because once they have logged in they may be allowed to see that entry.
 * @return string The full URL of the request
 */
function formulize_requestedURL() {
	return formulize_siteURLForPath($_SERVER['REQUEST_URI']);
}

/**
 * Whether a visitor who isn't logged in asked for an entry that is there, but that they may not see. They are
 * sent to log in, rather than shown the screen without the entry, which looks like the entry is empty. Whoever
 * gave them the link most likely meant them to log in and see it. A screen that takes a passcode is left alone,
 * because there the passcode is what lets them see the entry, and it hasn't been asked for yet.
 * @param object $screen The screen asked for
 * @param mixed $entry The entry asked for in the query string, if any. An entry asked for in a clean URL is
 * taken from $formulizeAlternateURLRefusedEntry, because formulize_handleHtaccessRewriteRule() leaves it out of
 * the query string when it is refused.
 * @return bool
 */
function formulize_anonMustLogInForEntry($screen, $entry) {
	global $xoopsUser, $formulizeAlternateURLRefusedEntry;
	if($xoopsUser OR !is_object($screen) OR $screen->getVar('anonNeedsPasscode')) {
		return false;
	}
	$entry = $formulizeAlternateURLRefusedEntry ? $formulizeAlternateURLRefusedEntry : $entry;
	if(!is_numeric($entry) OR intval($entry) <= 0) {
		return false;
	}
	$entry = intval($entry);
	$fid = $screen->getVar('fid');
	$dataHandler = new formulizeDataHandler($fid);
	return ($dataHandler->entryExists($entry) AND !security_check($fid, $entry));
}

/**
 * Make a full URL on this site out of a path and query string
 * @param string $path The path, starting with a slash, and any query string
 * @return string The full URL
 */
function formulize_siteURLForPath($path) {
	$url_parts = parse_url(XOOPS_URL);
	$url = $url_parts['scheme'] . "://" . $_SERVER['HTTP_HOST'];
	$url = (isset($url_parts['port']) AND !strstr($_SERVER['HTTP_HOST'], ":")) ? $url . ":" . $url_parts['port'] : $url;
	// strip html tags, convert special chars to htmlchar equivalents, then convert back ampersand htmlchars to regular ampersands, so the URL doesn't bust on certain servers
	return $url . str_replace("&amp;", "&", htmlSpecialChars(strip_tags($path)));
}

/**
 * Convert group IDs to human-readable names
 *
 * Returns a comma-separated list of group names from a comma-separated list of group IDs
 *
 * @param string $list Comma-separated string of group IDs. The first item in the list can be 'onlymembergroups' to force this function to use only groups the active user is a member of.
 * @param bool $obeyMemberOnlyFlag Flag to allow ignoring the 'onlymembergroups' flag in the $list param if it is present
 * @return string Comma-separated list of group names
 */
function groupNameList($list, $obeyMemberOnlyFlag = true) {
    global $xoopsDB;
    $grouplist = explode(",", trim($list, ","));
    if ($grouplist[0] == "onlymembergroups") { // first group might be a special key to tell us to limit the selected groups
        unset($grouplist[0]);
        global $xoopsUser;
        $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
    } else {
        $obeyMemberOnlyFlag = false; // no memberonly flag in effect, so we can ignore this operation later on
    }

    $start = 1;
		$names = '';
    foreach ($grouplist as $gid) {
        if (!$obeyMemberOnlyFlag OR in_array($gid, $groups)) {
            $groupnames = q("SELECT name FROM " . $xoopsDB->prefix("groups") . " WHERE groupid='$gid'");
            if ($start) {
                $names = $groupnames[0]['name'];
                $start = 0;
            } else {
                $names .= ", " . $groupnames[0]['name'];
            }
        }
    }
    return $names;
}

/**
 * Get available reports for a user
 *
 * Returns an array of reports the user is allowed to see, both saved and published
 * Views are associated with the form and relationship parameters that were in effect when they were saved.
 * This could/should be adjusted to allow any saved view to be available at any time, since element handles are globally the same
 * and the Primary Relationship means all connected forms are generally available.
 * Perhaps if Primary Relationship is active then all views are allowed?
 *
 * This restriction exists because originally each relationship (back when they were called frameworks) had
 * its own handles for elements, so views for a different relationship (framework) would not work if
 * the parameter was different. But that's not true anymore.
 *
 * @param int $uid The user ID
 * @param array $groups The user's groups. Deprecated. Overridden by gathering groups based on the specified user id.
 * @param int $fid The form ID (has default of 0 only so that $groups can have a default specified)
 * @param string $frid Optional. The relationship ID. Defaults to 0, for no relationship.
 * @return array Array containing saved and published reports
 */
function availReports($uid, $groups=array(), $fid=0, $frid=0) {
    global $xoopsDB;

		// set the groups based on the user id
		$member_handler = xoops_gethandler('member');
		$groups = array(XOOPS_GROUP_ANONYMOUS);
		if($uid AND $userObject = $member_handler->getUser($uid)) {
			$groups = $userObject->getGroups();
		}

    // get new saved reports
		if($frid == -1) {
			$connectedForms = implode(",",connectedFormsToThisForm($fid));
			$connectedForms .= $connectedForms ? ",$fid" : $fid;
			$saved_reports = q("SELECT sv_id, sv_name FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE (
				(sv_formframe IS NOT NULL AND sv_formframe != 0 AND sv_mainform IN ($connectedForms))
				OR ((sv_mainform IS NULL OR sv_mainform = 0) AND sv_formframe IN ($connectedForms))
				) AND sv_owner_uid='$uid'");
    } elseif ($frid) {
        $saved_reports = q("SELECT sv_id, sv_name FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE sv_formframe='$frid' AND sv_mainform='$fid' AND sv_owner_uid='$uid'");
    } else {
        // without a relationship, sv_formframe is the form only when sv_mainform is blank, otherwise it's a relationship id
        $saved_reports = q("SELECT sv_id, sv_name FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE sv_formframe='$fid' AND (sv_mainform IS NULL OR sv_mainform = 0) AND sv_owner_uid='$uid'");
    }

    // get new published reports
		if($frid == -1) {
			$published_reports = q("SELECT sv_id, sv_name, sv_pubgroups, sv_owner_uid FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE (
				(sv_formframe IS NOT NULL AND sv_formframe != 0 AND sv_mainform IN ($connectedForms))
				OR ((sv_mainform IS NULL OR sv_mainform = 0) AND sv_formframe IN ($connectedForms))
				) AND sv_pubgroups != \"\"");
    } elseif ($frid) {
        $published_reports = q("SELECT sv_id, sv_name, sv_pubgroups, sv_owner_uid FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE sv_formframe='$frid' AND sv_mainform='$fid' AND sv_pubgroups != \"\"");
    } else {
        $published_reports = q("SELECT sv_id, sv_name, sv_pubgroups, sv_owner_uid FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE sv_formframe='$fid' AND (sv_mainform IS NULL OR sv_mainform = 0) AND sv_pubgroups != \"\"");
    }

    // cull published reports to ones that are published to a group that the user belongs to
		// except for webmasters, who can see everything
		if(!in_array(XOOPS_GROUP_ADMIN, $groups)) {
			$indexer = 0;
			$available_published_reports = array();
			for ($i = 0; $i < count((array) $published_reports); $i++) {
				$report_groups = explode(",", $published_reports[$i]['sv_pubgroups']);
				if (array_intersect($groups, $report_groups)) {
						$available_published_reports[$indexer]['sv_id']   = $published_reports[$i]['sv_id'];
						$available_published_reports[$indexer]['sv_name'] = $published_reports[$i]['sv_name'];
						$available_published_reports[$indexer]['sv_uid']  = $published_reports[$i]['sv_owner_uid'];
						$indexer++;
				}
			}
		} else {
			$available_published_reports = $published_reports;
		}

    // parse out details from arrays for passing back
    $sortnames = array();
    foreach ($saved_reports as $id=>$details) {
        $sortnames[] = $details['sv_name'];
    }
    array_multisort($sortnames, $saved_reports);

    $sortnames = array();
    foreach ($available_published_reports as $id=>$details) {
        $sortnames[] = $details['sv_name'];
    }
    array_multisort($sortnames, $available_published_reports);

    $to_return[0] = array();    // in an older version the saved and published reports were returned but then the
    $to_return[1] = array();    //  method changed, and new array indexes were added and these were left for compatability
    $to_return[2] = $saved_reports;
    $to_return[3] = $available_published_reports;

    return $to_return;
}


/**
 * Authorize access to a system-managed ad hoc form (the Users / Groups management forms).
 *
 * These forms wrap a system table (users/groups) and are not subject to the Formulize form
 * permission model (view_form, scope, entry ownership) — so security_check delegates here
 * instead of applying that logic. Access is granted to:
 *   - users with the right to administer user accounts (system_admin on XOOPS_SYSTEM_USER — a
 *     permission, not webmasters-group membership), who manage all users/groups; and
 *   - a user editing their OWN record on the system users form (self-service via edituser.php),
 *     where entry_id IS the uid. A request for anyone else's record, or a tampered entry_id,
 *     does not match and is denied.
 *
 * @param object $formObject    The system-managed form object
 * @param int|string $entry_id  The entry being accessed
 * @param int $user_id          The user whose access is being checked
 * @param array $groups         That user's groups
 * @param object $gperm_handler Group permission handler
 * @return bool
 */
function formulize_systemManagedFormAccessCheck($formObject, $entry_id, $user_id, $groups, $gperm_handler) {
    // Users with the right to administer user accounts (system_admin on the user system) manage
    // all system users/groups (the users.php / groups.php pages).
    if ($gperm_handler->checkRight('system_admin', XOOPS_SYSTEM_USER, $groups)) {
        return true;
    }
    // Self-service account creation: during the dedicated signup flow (signup.php), an anonymous
    // visitor may render and submit a NEW entry on the system users form so they can create their
    // own account. Restricted to a brand-new entry (never an existing user's record) and gated by
    // formulize_selfRegistrationActive(), which requires the signup flag, no logged-in user, and
    // the site's self-registration policy to be enabled.
    if (formulize_selfRegistrationActive()
        AND $formObject->isSystemUsersTableForm()
        AND ($entry_id === 'new' OR $entry_id === '' OR intval($entry_id) === 0)) {
        return true;
    }
    // Self-service: a logged-in user may view/edit their own record on the system users form,
    // where entry_id IS their uid.
    if ($user_id AND $formObject->isSystemUsersTableForm() AND intval($entry_id) === intval($user_id)) {
        return true;
    }
    return false;
}


/**
 * Report whether we are in a legitimate self-registration (public account signup) context.
 *
 * The dedicated signup page (signup.php) sets $GLOBALS['formulize_selfRegistration'] only after it
 * has confirmed the site allows self-registration and that nobody is logged in. This helper is the
 * single gate every other piece of the signup flow consults before relaxing a permission check, so
 * the relaxation can never happen outside that page. It intentionally re-verifies "no logged-in
 * user" so a stray flag can never grant an authenticated user extra powers.
 *
 * See ai-context/self-registration-signup.md.
 *
 * @return bool True only during a valid anonymous signup request.
 */
function formulize_selfRegistrationActive() {
    global $xoopsUser, $icmsConfigUser;
    if (empty($GLOBALS['formulize_selfRegistration'])) {
        return false;
    }
    if (is_object($xoopsUser)) {
        return false; // never for an already authenticated user
    }
    // Defence in depth: honour the site policy switch even though signup.php checks it too.
    if (isset($icmsConfigUser['allow_register']) AND !$icmsConfigUser['allow_register']) {
        return false;
    }
    return true;
}

// Coarse per-IP rate limit for public self-registration. Blunts automated abuse: mass account
// creation and, above all, flooding of confirmation codes by email/SMS (the SMS path costs real
// money). At most FORMULIZE_SIGNUP_THROTTLE_MAX account creations are allowed per source IP per
// FORMULIZE_SIGNUP_THROTTLE_WINDOW seconds. Backed by one small file per hashed IP under the cache
// directory, so it needs no schema change and survives across requests (unlike session state, which
// a bot simply discards). This is a throttle, not an authorization control — the real guardrails are
// the level-0/confirm-code activation and the adminOnly field checks — but it caps the blast radius.
//
// The default (60/hour) is deliberately generous: a whole organisation can share one public IP behind
// a NAT/firewall, so dozens of legitimate people may sign up from the "same" address during an
// onboarding push. It still bounds a single-IP bot to 60 accounts (and 60 confirmation-code sends) an
// hour. Both values are tunable constants — lower them on a site that expects only isolated home users.
if (!defined('FORMULIZE_SIGNUP_THROTTLE_MAX')) {
    define('FORMULIZE_SIGNUP_THROTTLE_MAX', 60);
}
if (!defined('FORMULIZE_SIGNUP_THROTTLE_WINDOW')) {
    define('FORMULIZE_SIGNUP_THROTTLE_WINDOW', 3600); // one hour
}

/**
 * @return string The throttle file path for the current source IP, or '' when there is no usable IP.
 */
function formulize_signupThrottleFile() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    if ($ip === '') {
        return ''; // nothing to key on (e.g. CLI) — cannot throttle
    }
    return XOOPS_ROOT_PATH . '/cache/formulize_signup_throttle_' . hash('sha256', $ip) . '.txt';
}

/**
 * Count this IP's account creations inside the current window. Entries are appended in ascending time
 * order (see formulize_signupThrottleRecord), so the newest are at the end — we walk backward and stop
 * at the first entry older than the window rather than scanning the whole file from the front. Reads
 * do not rewrite the file (that would write on every page load); pruning happens on write instead. The
 * one exception is a file that is now entirely stale, which we delete here so abandoned per-IP files do
 * not accumulate.
 *
 * @return int Number of creations recorded for this IP within the window.
 */
function formulize_signupThrottleCount() {
    $file = formulize_signupThrottleFile();
    if ($file === '' OR !is_readable($file)) {
        return 0;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) {
        @unlink($file);
        return 0;
    }
    $cutoff = time() - FORMULIZE_SIGNUP_THROTTLE_WINDOW;
    $count = 0;
    for ($i = count($lines) - 1; $i >= 0; $i--) {
        if (intval($lines[$i]) >= $cutoff) {
            $count++;
        } else {
            break; // ascending order: everything before this is older still
        }
    }
    if ($count === 0) {
        @unlink($file); // whole file is outside the window; clean it up
    }
    return $count;
}

/**
 * @return bool True when this IP has reached its signup allowance and should be refused.
 */
function formulize_signupThrottleExceeded() {
    return formulize_signupThrottleFile() !== '' AND formulize_signupThrottleCount() >= FORMULIZE_SIGNUP_THROTTLE_MAX;
}

/**
 * Record one successful account creation against the current source IP, then prune anything now outside
 * the window so the file stays small (bounded by the number of in-window creations).
 *
 * @return void
 */
function formulize_signupThrottleRecord() {
    $file = formulize_signupThrottleFile();
    if ($file === '') {
        return;
    }
    $cutoff = time() - FORMULIZE_SIGNUP_THROTTLE_WINDOW;
    $lines = is_readable($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : array();
    $keep = array();
    foreach ((array) $lines as $line) {
        if (intval($line) >= $cutoff) {
            $keep[] = intval($line);
        }
    }
    $keep[] = time();
    file_put_contents($file, implode("\n", $keep) . "\n", LOCK_EX);
}

/**
 * Derive the secret key used to sign anonymous-entry cookies.
 *
 * Anonymous visitors have no identity, so the only way to prove that a given form
 * entry "belongs" to the current visitor is possession of an unforgeable token. We
 * sign that token with a key derived (domain-separated) from the site's database salt
 * so that the entry id stored in the cookie cannot be forged or enumerated.
 *
 * @return string A binary HMAC key
 */
function formulize_anonEntryToken_secret() {
    $base = defined('XOOPS_DB_SALT') ? XOOPS_DB_SALT : (defined('XOOPS_DB_PASS') ? XOOPS_DB_PASS : 'formulize_anon_entry_fallback_secret');
    // domain separation so this key is not interchangeable with any other use of the salt
    return hash_hmac('sha256', 'formulize_anon_entry_token_v1', $base, true);
}

/**
 * Produce the HMAC signature over the canonical signed payload for an anonymous-entry token.
 *
 * This is the single place the signed message is constructed, so the signer and the verifier
 * can never drift apart in how the payload is encoded - which is the failure mode that would
 * silently break (or weaken) the MAC. If you add another field to the payload, add it here and
 * pass it from both callers.
 *
 * @param int $fid The form ID
 * @param int $entry_id The entry ID
 * @param int $expires Unix timestamp after which the token is no longer valid
 * @return string The hex HMAC-SHA256 signature
 */
function formulize_anonEntryTokenSignature($fid, $entry_id, $expires) {
    return hash_hmac('sha256', intval($fid).':'.intval($entry_id).':'.intval($expires), formulize_anonEntryToken_secret());
}

/**
 * Build the signed cookie value for an anonymous entry: "<entry_id>.<expires>.<signature>".
 *
 * The expiry timestamp is part of the signed payload, so the cookie's lifetime is enforced
 * cryptographically (server side) and not just by the browser. A captured cookie value cannot
 * be kept alive past its deadline by re-setting it with a longer browser expiry, because that
 * would not change the signed-in expiry the server checks.
 *
 * @param int $fid The form ID (bound into the signature so a token for one form cannot be replayed on another)
 * @param int $entry_id The entry ID the anonymous visitor is allowed to access
 * @param int $expires Unix timestamp after which the token is no longer valid
 * @return string The signed cookie value
 */
function formulize_signAnonEntryToken($fid, $entry_id, $expires) {
    $entry_id = intval($entry_id);
    $expires = intval($expires);
    $sig = formulize_anonEntryTokenSignature($fid, $entry_id, $expires);
    return $entry_id . '.' . $expires . '.' . $sig;
}

/**
 * Determine if this request should be RENDERED as an embedded screen, ie: drawn without the site's
 * menus, header and footer. Browsers send Sec-Fetch-Dest on every navigation in the frame,
 * including form submissions and page turns, so embedded mode survives the whole interaction
 * without any state being stored in the session or carried in the URL.
 *
 * Nothing is ever embedded while an administrator has embedding turned off, so that switch is part
 * of the answer here, and no caller has to remember to ask it as well.
 *
 * The formulize_embed request parameter answers a deliberately broader question than the header
 * does, and it is not only a compatibility fallback. Two things need it:
 *
 *  - browsers that do not send Sec-Fetch-Dest at all, which would otherwise show the whole site
 *    inside the frame
 *  - the "open this form in a new window" fallback, which is a TOP LEVEL load and so is honestly
 *    reported by the browser as a document rather than an iframe. It still wants the embedded
 *    rendering: the visitor is working on somebody else's website, and handing them the whole
 *    Formulize site at that point is further from what the page's designer intended, not closer.
 *
 * Because the parameter is something the visitor can type, THIS FUNCTION MUST ONLY EVER DECIDE HOW
 * A PAGE IS PRESENTED. Spoofing it is harmless there - somebody sees a page without menus. Anything
 * that grants access, or changes what is written or trusted, has to ask
 * formulize_isAuthoritativelyEmbeddedRequest() instead.
 *
 * Note that any framed page is an embedded one, including a Formulize screen framed by another page
 * of this same site. There is nothing in the request that tells those apart, and a screen inside a
 * frame wants the same chrome-free rendering either way.
 *
 * See ai-context/embedding-screens.md.
 *
 * @return bool TRUE if this request should be treated as embedded
 */
function formulize_isEmbeddedRequest() {
    static $embedded = null;
    if ($embedded === null) {
        $embedded = (formulize_embeddingAllowed()
            AND (formulize_isAuthoritativelyEmbeddedRequest() OR !empty($_REQUEST['formulize_embed'])));
    }
    return $embedded;
}

/**
 * Determine if the BROWSER says this request is a document being loaded into a frame.
 *
 * The same question as formulize_isEmbeddedRequest(), minus the part a visitor can type. Sec-Fetch-Dest
 * is set by the browser from what is actually happening, and pages have no way to override it: it is
 * not reachable from fetch(), XMLHttpRequest or any markup, so a page on another website cannot make
 * a victim's browser claim to be framing us when it is not.
 *
 * Use this, never formulize_isEmbeddedRequest(), for anything with a consequence - in particular for
 * deciding to write a cookie that will travel cross-site. A request that merely says it is embedded
 * is not evidence of anything.
 *
 * Purely a fact about the request: it does not consult whether embedding is turned on. Callers that
 * act on it decide that for themselves.
 *
 * Note this is only ever true of a frame NAVIGATION. A request the framed page makes for itself
 * afterwards - an XMLHttpRequest, a script, an image - is honestly reported as something else, so
 * code that runs in those requests cannot use this to recognise that it belongs to an embedded
 * screen, and must not be written as though it can.
 *
 * @return bool TRUE if the browser reports this request as loading a document into a frame
 */
function formulize_isAuthoritativelyEmbeddedRequest() {
    return (isset($_SERVER['HTTP_SEC_FETCH_DEST']) AND $_SERVER['HTTP_SEC_FETCH_DEST'] === 'iframe');
}

/**
 * The theme to render this request with when it is being embedded, or FALSE for the normal one.
 *
 * Called from header.php, which runs after the module bootstrap has loaded these functions and
 * Formulize's settings, on every page.
 *
 * @return string|bool The theme folder to render with, or FALSE
 */
function formulize_embedRenderingTheme() {
    return formulize_isEmbeddedRequest() ? formulize_embedThemeName() : false;
}

/**
 * Ask the page hosting an embedded screen to come back to the top of the frame.
 *
 * An embedded screen cannot scroll itself: the frame is sized to its whole content and never has a
 * scrollbar, so the page hosting it is the only thing that moves. The theme turns this flag into a
 * message to that page once the screen is drawn.
 *
 * Only for when the reader is being shown something genuinely different - another page of a form, a
 * new set of search results - which is the same question the server already answers when it decides
 * whether a saved scroll position still applies. Staying put is the right answer far more often, and
 * is what happens when this is not printed: the host page never reloaded, so leaving it alone leaves
 * the reader looking at exactly what they were looking at.
 *
 * @param bool $wrapInScriptTag TRUE when printing into the page, FALSE when the call site is already
 *   inside a script block - a tag opened there would close it early and break everything after it
 * @return string Javascript to print, or an empty string when this screen is not embedded
 */
function formulize_embedScrollToTopScript($wrapInScriptTag = true) {
    if (!formulize_isEmbeddedRequest()) {
        return '';
    }
    $js = 'window.formulizeEmbedScrollToTop = true;';
    return $wrapInScriptTag ? "<script type='text/javascript'>$js</script>\n" : "$js\n";
}

/**
 * Note something about this page load for the page hosting an embedded screen to hear about.
 *
 * The embed theme hands what is noted here to the host page once the screen is drawn - see
 * formulize_embedStateScript(). The first value noted for a key stands, so a screen drawn inside
 * another one cannot overwrite what the outer one said about itself.
 *
 * @param string $key What is being noted, eg: 'page'
 * @param mixed $value Anything json_encode can carry
 * @return void
 */
function formulize_embedNoteState($key, $value) {
    if (formulize_isEmbeddedRequest() AND !isset($GLOBALS['formulize_embedState'][$key])) {
        $GLOBALS['formulize_embedState'][$key] = $value;
    }
}

/**
 * What the page hosting an embedded screen gets told about this page load: which screen it is,
 * which page of it, and whether anything was saved on the way here.
 *
 * The embed theme prints this and turns it into messages to the host page, which is how a host page
 * can count form views, page turns and completed submissions in its own analytics without any
 * analytics code inside the frame. It carries nothing a visitor typed - names and numbers only.
 *
 * Saving is read from what readelements.php wrote on this request. That is only visible here when
 * readelements.php ran at the top level, which it does for every screen loaded through index.php,
 * and that is how every embedded screen is loaded.
 *
 * @return string A script tag setting window.formulizeEmbedState, or an empty string when this
 *   screen is not embedded
 */
function formulize_embedStateScript() {
    if (!formulize_isEmbeddedRequest()) {
        return '';
    }
    $state = isset($GLOBALS['formulize_embedState']) ? $GLOBALS['formulize_embedState'] : array();
    $screen = isset($GLOBALS['renderedFormulizeScreen']) ? $GLOBALS['renderedFormulizeScreen'] : null;
    $state['screen'] = is_object($screen)
        ? array('id' => intval($screen->getVar('sid')), 'title' => trans($screen->getVar('title', 'n')))
        : null;
    $state['saved'] = !empty($GLOBALS['formulize_allWrittenFids']);
    $state['newEntry'] = !empty($GLOBALS['formulize_newEntryIds']);
    // HEX_TAG so that a title containing </script> cannot close the tag this is printed in
    return "<script type='text/javascript'>window.formulizeEmbedState = "
        .json_encode($state, JSON_HEX_TAG | JSON_HEX_AMP)
        .";</script>\n";
}

/**
 * Whether this request has to depart from the site's own cookie policy for a cookie to work at all.
 *
 * A browser will not send a SameSite=Lax cookie to a page inside somebody else's frame, and will not
 * store one sent back from there either. So on an embedded request, a cookie written under the
 * site's usual policy is simply thrown away, and everything that depends on it - saving an entry,
 * returning to one - fails with nothing to show for it.
 *
 * Four things all have to be true before we override that policy, and each one matters:
 *
 *  - an administrator has turned embedding on. While it is off, no other website may frame this
 *    site, so there is nothing to make work.
 *  - the site is https. SameSite=None is only honoured on a Secure cookie, so without https there
 *    is nothing to be done here and pretending otherwise would just write a cookie browsers drop.
 *  - the BROWSER says this is a frame load. Never the formulize_embed parameter: that is something a
 *    visitor can type, and writing a cross-site cookie because a request asked us to would let any
 *    page on the internet decide how our cookies are scoped.
 *  - the site's own policy is not already None, in which case its cookies already reach the frame
 *    and there is nothing to fix. We only ever deviate from what an administrator has configured
 *    when that configuration would otherwise break the page in front of them.
 *
 * @return bool TRUE if cookies written on this request should be scoped to work inside a frame
 */
function formulize_embeddedCookieOverrideApplies() {
    static $applies = null;
    if ($applies === null) {
        // judged the same way as the session cookie, so the two always agree
        $secure = icms_core_Session::siteIsSecure();
        $applies = ($secure
            AND formulize_embeddingAllowed()
            AND formulize_isAuthoritativelyEmbeddedRequest()
            AND icms_core_Session::cookieSameSite($secure) !== 'None');
    }
    return $applies;
}

/**
 * Write a cookie, scoped so that it survives wherever this request is being rendered.
 *
 * The one place Formulize's own cookies are written, so that the rules about how they are scoped
 * live in a single place rather than being restated at each cookie.
 *
 * Off an embedded request the cookie follows the site's own SameSite preference. On one it is
 * written SameSite=None so the browser will keep it, and Partitioned with it, which is what confines
 * that decision: a partitioned cookie is filed under the website doing the embedding, so the value
 * written while this screen sits in one website's page cannot be read, or planted, from another's.
 * Browsers that do not know the attribute ignore it and keep the cookie as an ordinary one.
 *
 * Written as a header rather than through setcookie(), which has no way to say Partitioned.
 *
 * @param string $name The cookie name
 * @param string $value The value to store
 * @param int $expires Unix timestamp the cookie should be dropped at
 * @return bool TRUE if the cookie was written, FALSE if the response had already begun
 */
function formulize_setCookie($name, $value, $expires) {
    if (headers_sent()) {
        // Nothing is recorded in $_COOKIE either. A value there says "the browser has this", and
        // acting on one the browser was never sent would be worse than failing here: a token filed
        // under a key that can never come back cannot be validated by anybody, ever.
        return false;
    }
    $secure = icms_core_Session::siteIsSecure();
    $partitioned = formulize_embeddedCookieOverrideApplies();
    if ($partitioned) {
        $secure = true;
        $sameSite = 'None';
    } else {
        $sameSite = icms_core_Session::cookieSameSite($secure);
    }
    header('Set-Cookie: '.rawurlencode($name).'='.rawurlencode($value)
        .'; Expires='.gmdate('D, d-M-Y H:i:s \G\M\T', $expires)
        .'; Max-Age='.max(0, $expires - time())
        .'; Path=/' // available anywhere in the domain (not just the current folder)
        .($secure ? '; Secure' : '')
        .'; HttpOnly' // only ever read server side, so an injected script cannot read it
        .'; SameSite='.$sameSite
        .($partitioned ? '; Partitioned' : ''), false); // false: add to any cookies already being set
    $_COOKIE[$name] = $value; // so the rest of this request sees what the browser is being given
    return true;
}

/**
 * The value that anonymous visitors' security tokens are tied to, in place of their session id.
 *
 * Security tokens are filed under the session id, so that a token issued to one browser cannot be
 * redeemed by another - which is what stops somebody collecting a token of their own and then
 * getting an unrelated visitor's browser to submit it. Inside somebody else's frame there is no
 * session to file them under: the session cookie never arrives, so every request begins a new one,
 * and a token issued while the page was drawn can never be found again when it is submitted.
 *
 * This is the replacement for anonymous visitors: a cookie that carries nothing but an unguessable
 * value, and exists only to be the name the token is filed under. It is not a session, holds no
 * identity, and grants nothing on its own.
 *
 * Only for visitors who are not logged in. A logged in request always files its tokens under the
 * real session id, whatever cookies happen to be in the browser, so the protection on an account
 * is never the weaker of the two.
 *
 * Reading only, and deliberately: the cookie is issued in one place, by
 * formulize_issueAnonTokenBindCookie(), so that validating a token can never have a side effect of
 * its own and there is only ever one answer to when a visitor gets one.
 *
 * This decides where a NEW token is filed. Checking a submitted token is more forgiving, and looks
 * under both the session and the bind cookie: see formulize_anonBindCookieValue() for why.
 *
 * @return string The value to file tokens under, or an empty string to use the session instead
 */
function formulize_anonTokenBindKey() {
    if (isset($_COOKIE[icms_core_Session::cookieName()])) {
        return ''; // the session came back, so it can do this job and nothing needs standing in for it
    }
    return formulize_anonBindCookieValue();
}

/**
 * The bind cookie this anonymous visitor's browser sent, whether or not their session cookie came too.
 *
 * A token can be filed under the bind cookie on one request and submitted on the next with the
 * session cookie present as well. That is the ordinary course of events wherever the session cookie
 * DOES reach the frame - a screen embedded on the same domain, which is the arrangement the setup
 * documentation recommends. The first time such a visitor loads the frame they have no session
 * cookie yet, because none has been issued, and nothing in that request can tell "not issued yet"
 * apart from "blocked because the frame is on another website". So they get a bind cookie, the form's
 * token is filed under it, and the same response gives them a session cookie that their browser keeps.
 * When they submit, both come back. Looking only under the session would reject a token that was
 * legitimately issued to this browser, and the visitor's first save would fail.
 *
 * So a submitted token is looked for under both, which is what this is for. Both are values only this
 * browser holds, so accepting either binds the token to the browser exactly as tightly as before.
 * Logged in visitors never get here: their tokens are only ever checked against the session.
 *
 * @return string The bind value, or an empty string when there is no usable one
 */
function formulize_anonBindCookieValue() {
    if (!empty($GLOBALS['xoopsUser']) OR !empty(icms::$user)) {
        return ''; // logged in: the session is the only thing their tokens are ever tied to
    }
    if (!isset($_COOKIE[FORMULIZE_ANON_BIND_COOKIE])) {
        return '';
    }
    $key = (string) $_COOKIE[FORMULIZE_ANON_BIND_COOKIE];
    // This value becomes part of a filename and of a glob() pattern, and unlike a session id it was
    // written by the visitor. Nothing but the 64 hex characters it is supposed to be will do:
    // anything else is discarded rather than repaired, so that no ../ or * can reach disk.
    return (strlen($key) === 64 AND ctype_xdigit($key)) ? strtolower($key) : '';
}

/**
 * Issue the cookie that anonymous visitors' security tokens are tied to, or keep an existing one alive.
 *
 * Called once, from the module bootstrap, for two reasons. A cookie is a header, so it has to be
 * written before a page has begun composing its response - by the time a screen is drawing itself
 * and asking for a token it can be too late. And it means the answer to "when does a visitor get
 * one of these" is in a single place rather than implied by whoever happens to ask for a key first.
 *
 * Only a frame load writes one, which is what formulize_embeddedCookieOverrideApplies() decides. A
 * request the framed page makes for itself afterwards - an XMLHttpRequest, say - is reported by the
 * browser as something other than a frame load, and reuses the cookie already in the browser rather
 * than being refused a key.
 *
 * A visitor who already has one gets the same value back with a fresh expiry, so the cookie lasts
 * as long as they keep using the screen, the same way a session does. Without that it would run out
 * part way through a long multipage form, and the next save would fail.
 *
 * @return void
 */
function formulize_issueAnonTokenBindCookie() {
    if (!formulize_embeddedCookieOverrideApplies()) {
        return; // not a frame load this cookie can be written on
    }
    if (!empty($GLOBALS['xoopsUser']) OR !empty(icms::$user)) {
        return; // logged in: their tokens are tied to the session and this would never be read
    }
    $value = formulize_anonBindCookieValue();
    if (!$value) {
        if (isset($_COOKIE[icms_core_Session::cookieName()])) {
            return; // the session reaches this frame, so it can do the job and nothing needs standing in for it
        }
        $value = bin2hex(random_bytes(32));
    }
    global $icmsConfig;
    $lifetime = (isset($icmsConfig['session_expire']) AND intval($icmsConfig['session_expire']))
        ? intval($icmsConfig['session_expire']) * 60 : 3600;
    formulize_setCookie(FORMULIZE_ANON_BIND_COOKIE, $value, time() + $lifetime);
}

/**
 * Set the hardened, signed anonymous-entry cookie for a form.
 *
 * Scoped by formulize_setCookie(), so an entry saved from inside somebody else's frame can still be
 * returned to there - on that website's page, which is the only place the cookie is filed under.
 *
 * @param int $fid The form ID
 * @param int $entry_id The entry ID to grant the anonymous visitor access to
 * @return void
 */
function formulize_setAnonEntryCookie($fid, $entry_id) {
    $cookieName = 'entryid_'.intval($fid);
    $expires = time()+60*60*24*7; // 7 days, sliding (refreshed each time the anon saves)
    formulize_setCookie($cookieName, formulize_signAnonEntryToken($fid, $entry_id, $expires), $expires);
}

/**
 * Read and verify the signed anonymous-entry cookie for a form.
 *
 * Returns the entry id only if the cookie is present, unexpired, and its signature is valid
 * for this form. A missing, malformed, expired, or tampered cookie returns 0, so a spoofed
 * cookie cannot grant access to an arbitrary entry.
 *
 * @param int $fid The form ID
 * @return int The verified entry id, or 0 if there is no valid cookie
 */
function formulize_verifyAnonEntryCookie($fid) {
    $cookieName = 'entryid_'.intval($fid);
    if(!isset($_COOKIE[$cookieName])) {
        return 0;
    }
    $parts = explode('.', $_COOKIE[$cookieName]);
    if(count($parts) !== 3) {
        return 0;
    }
    list($entry_id, $expires, $sig) = $parts;
    if(!is_numeric($entry_id) OR !is_numeric($expires)) {
        return 0;
    }
    if(time() > intval($expires)) {
        return 0; // expired - lifetime is enforced server side, not just by the browser
    }
    $expected = formulize_anonEntryTokenSignature($fid, $entry_id, $expires);
    return hash_equals($expected, (string) $sig) ? intval($entry_id) : 0;
}

/**
 * Determine whether the current anonymous visitor legitimately holds a given entry.
 *
 * This is the single authority for anonymous access to an entry, used by both the read
 * path (security_check) and the write path (user_can_edit_entry). An anonymous visitor
 * holds an entry if they have a valid passcode in session that matches the entry, or a
 * validly-signed cookie for the entry. Bare "owned by uid 0" is NOT sufficient, since
 * uid 0 is every anonymous visitor.
 *
 * See ai-context/anonymous-entry-access.md.
 *
 * @param int $form_id The form ID
 * @param int $entry_id The entry ID being accessed
 * @return bool True if the current anonymous visitor is entitled to this entry
 */
function formulize_anonHoldsEntry($form_id, $entry_id) {
    if(empty($entry_id) OR !is_numeric($entry_id)) {
        return false;
    }
    $entry_id = intval($entry_id);
    $screen_handler = xoops_getmodulehandler('screen', 'formulize');
    $candidateEntries = array();
    $sawPasscodeForForm = false; // a passcode in session for THIS form takes precedence over any cookie
    foreach($_SESSION as $sessionVariable=>$value) {
        if(substr($sessionVariable, 0, 19) == 'formulize_passCode_' AND is_numeric(str_replace('formulize_passCode_', '', $sessionVariable))) {
            $sid = str_replace('formulize_passCode_', '', $sessionVariable);
            $screenObject = $screen_handler->get($sid);
            if(is_object($screenObject) AND $screenObject->getVar('fid') == $form_id) {
                $sawPasscodeForForm = true;
                $data_handler = new formulizeDataHandler($form_id);
                $candidateEntries = array_merge($candidateEntries, $data_handler->findAllEntriesWithValue('anon_passcode_'.$form_id, $value));
            }
        }
    }
    if(!$sawPasscodeForForm) {
        if($cookieEntry = formulize_verifyAnonEntryCookie($form_id)) {
            $candidateEntries[] = $cookieEntry;
        }
    }
    return in_array($entry_id, array_map('intval', $candidateEntries));
}


/**
 * Determine whether an entry id represents a not-yet-saved (new) entry.
 *
 * The canonical sentinel for a new entry is the string "new". Some callers that create
 * several entries in a single request need per-entry-unique sentinels so that caches keyed
 * on the entry id do not collapse multiple creations together (e.g. the MCP write loop uses
 * "new_0", "new_1", ...). Those suffixed sentinels are still logically "new", so permission
 * and access checks must treat them the same as "new".
 *
 * Matches exactly "new" or "new_" followed by one or more digits. It deliberately does NOT
 * match the subform new-entry patterns used elsewhere (e.g. "new1", "new1x5"), which are
 * normalised to "new" before they ever reach the permission functions.
 *
 * @param mixed $entry_id The entry id to test
 * @return bool True if the entry id is a new-entry sentinel
 */
function formulize_isNewEntryId($entry_id) {
    return $entry_id === "new" || (is_string($entry_id) && preg_match('/^new_\d+$/', $entry_id) === 1);
}


/**
 * Perform security check for a form and entry
 *
 * Checks if a user has permission to access a specific form and entry.
 * Defaults to the current user if none specified. Typical usage is to
 * only provide the form id, and entry id if checking for a specific entry.
 * All other parameters will be determined from current context.
 *
 * @param int $form_id The form ID
 * @param string $entry_id The entry ID (optional)
 * @param int $user_id The user ID (optional)
 * @param string $owner The entry owner (optional)
 * @param array $groups The user's groups (optional)
 * @param int $mid Module ID (optional)
 * @param object $gperm_handler Group permission handler (optional)
 * @return bool True if access is granted, false otherwise
 */
function security_check($form_id, $entry_id="", $user_id="", $owner="", $groups="", $mid="", $gperm_handler="") {

    if (!$mid) { // if no mid specified, set it
        $mid = getFormulizeModId();
    }

    if (!$gperm_handler) {
        $gperm_handler = xoops_gethandler('groupperm');
    }

    $user_id = intval($user_id);
    if (!$user_id) {
        global $xoopsUser;
        $user_id = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
    }

    if (!$groups) { // if no groups specified, use the declared uid user's groups
        global $xoopsUser;
        $groups = array(0=>XOOPS_GROUP_ANONYMOUS);
        if($xoopsUser AND $user_id == $xoopsUser->getVar('uid')) {
            $groups = $xoopsUser->getGroups();
        } elseif($user_id) {
            $member_handler = xoops_gethandler('member');
            if($uidObject = $member_handler->getUser($user_id)) {
                $groups = $uidObject->getGroups();
            }
        }
    }

    // The answer belongs to a person as much as to a form and an entry, so the person is part
    // of the key. Keyed by form and entry alone, a request that asked about two users would
    // hand the first one's answer to the second, which on this function means handing out
    // access. The groups are in the key too, because a caller may state them rather than let
    // them be derived above, and every permission check below is made against them.
    //
    // This is read here rather than at the top of the function because the user and the groups
    // are not known until they have been resolved, just above. What that costs on a cache hit
    // is the module id, which is held in a static, and the group lookup, which the user object
    // holds after the first call.
    static $cachedSecurityChecks = array();
    $cacheKey = $form_id.'/'.$entry_id.'/'.$user_id.'/'.implode(',', (array) $groups);
    if(isset($cachedSecurityChecks[$cacheKey])) {
        return $cachedSecurityChecks[$cacheKey];
    }

    // System-managed ad hoc forms (the Users / Groups management forms) are not real Formulize
    // forms: they carry no Formulize permission metadata and have no entry ownership/scope. Their
    // access is governed by a dedicated rule — a webmaster, or a user editing their own user
    // record — not by view_form / scope. Delegate and return so none of the Formulize-form
    // permission logic below applies to them.
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    if (($checkFormObject = $form_handler->get($form_id)) AND $checkFormObject->isSystemManagedForm()) {
        $result = formulize_systemManagedFormAccessCheck($checkFormObject, $entry_id, $user_id, $groups, $gperm_handler);
        $cachedSecurityChecks[$cacheKey] = $result;
        return $result;
    }

    // For ad hoc table forms (Users/Groups management), system_admin permission was already
    // verified at the page level, so bypass the normal view_form check
    if ((!isset($GLOBALS['formulize_systemAdminPermissionVerified']) OR !$GLOBALS['formulize_systemAdminPermissionVerified']) AND !$gperm_handler->checkRight("view_form", $form_id, $groups, $mid)) {
				$cachedSecurityChecks[$cacheKey] = false;
        return false;
    }

    // system_admin was verified at the page level — skip all entry-level ownership/scope checks
    // since there is no Formulize data table to look up owner info from (e.g. groups form)
    if (isset($GLOBALS['formulize_systemAdminPermissionVerified']) AND $GLOBALS['formulize_systemAdminPermissionVerified']) {
        $cachedSecurityChecks[$cacheKey] = true;
        return true;
    }

    if ($entry_id == "proxy" AND !$gperm_handler->checkRight("add_proxy_entries", $form_id, $groups, $mid)) {
				$cachedSecurityChecks[$cacheKey] = false;
        return false;
    }

    if (formulize_isNewEntryId($entry_id) AND !$gperm_handler->checkRight("add_own_entry", $form_id, $groups, $mid)) {
				$cachedSecurityChecks[$cacheKey] = false;
        return false;
    }

    // do security check on entry in form -- note: based on the initial entry passed, does not consider entries in one-to-one linked forms which are assumed to be allowed for the user if the main entry is.
    // allow user to see own entry
    // any entry if they have view_globalscope
    // other users in the appropriate group if they have view_groupscope
    // --report overrides added in here for display of entries in reports
    if ($entry_id AND !formulize_isNewEntryId($entry_id) AND $entry_id != "proxy") {
        $view_globalscope = $gperm_handler->checkRight("view_globalscope", $form_id, $groups, $mid);
        if (!$view_globalscope) {

            if (!$owner) {
               $owner = getEntryOwner($entry_id, $form_id);
            }

            if($owner == $user_id AND $user_id == 0) {
                // anonymous user so ownership isn't good enough, they either need explicit groupscope
                // or the entry needs to be one that they have rights to in virtue of a cookie or passcode on a screen on this form
                if(!$view_groupscope = $gperm_handler->checkRight("view_groupscope", $form_id, $groups, $mid)) {
                    // anon ownership (uid 0) is not proof of identity, so require an unforgeable token:
                    // a passcode in session that matches the entry, or a validly-signed cookie for the entry
                    if(formulize_anonHoldsEntry($form_id, $entry_id)) {
												$cachedSecurityChecks[$cacheKey] = true;
                        return true;
                    }
										$cachedSecurityChecks[$cacheKey] = false;
                    return false;
                }
            } elseif ($owner != $user_id) {
                $view_groupscope = $gperm_handler->checkRight("view_groupscope", $form_id, $groups, $mid);
                // if no view_groupscope, then check to see if the settings for the form are "one entry per group" in which case override the groupscope setting
                if (!$view_groupscope) {
                    $form_handler = xoops_getmodulehandler('forms', 'formulize');
                    $checkFormObject = $form_handler->get($form_id);
                    if ($checkFormObject AND resolveEffectiveSingle($checkFormObject->getVar('single'), $groups) == "group") {
                        $view_groupscope = true;
                    }
                }

                $groupScopeGroups = getGroupScopeGroups($form_id, $groups);
                $data_handler = new formulizeDataHandler($form_id);
                $intersect_groups = array_intersect($data_handler->getEntryOwnerGroups($entry_id), $groupScopeGroups);
                sort($intersect_groups); // necessary to make sure that 0 will be a valid key to use below

                if (!$view_groupscope OR (count((array) $intersect_groups) == 1 AND $intersect_groups[0] == XOOPS_GROUP_USERS) OR count((array) $intersect_groups) == 0) {
                    // if they have no groupscope, or if they do have groupscope, but the only point of overlap between the owner, the current user, and the groups with access is the registered users group, then..... (note that registered users will probably be an irrelevant check since the new "groups with access" checking ought to exclude registered users group in complex group setups)
                    // last hope...check for a unlocked view that has been published to them which covers a group that includes this entry
                    // 1. get groups for unlocked view for this user's groups where the mainform is $form_id or there is no mainform and formframe is $form_id
                    // 2. if group or all scope, allow it
                    // 3. or if there's an intersection on the owner_groups and the groups in an unlocked view, then allow it.
                    global $xoopsDB;
                    $unlockviews = q("SELECT sv_currentview, sv_pubgroups FROM " . $xoopsDB->prefix("formulize_saved_views") . " WHERE sv_lockcontrols=0 AND ((sv_formframe='$form_id' AND sv_mainform='') OR sv_mainform='$form_id')");
                    foreach ($unlockviews as $thisview) {
                        $pubbedgroups = explode(",", $thisview['sv_pubgroups']);
                        // if this saved view has been published to the user's groups
                        if (array_intersect($pubbedgroups, $groups)) {
                            // user has been published an unlocked view for which the scope is all
                            if ($thisview['sv_currentview'] == "all") {
																$cachedSecurityChecks[$cacheKey] = true;
                                return true;
                            }
                            // what about groupscope in the view?  is that accounted for below, or should we check against "group"??
                            $viewgroups = explode(",", $thisview['sv_currentview']);
                            if (array_intersect($data_handler->getEntryOwnerGroups($entry_id), $viewgroups)) {
																$cachedSecurityChecks[$cacheKey] = true;
                                return true;
                            }
                        }
                    }
										$cachedSecurityChecks[$cacheKey] = false;
                    return false;
                }
            }
        }

        // check to see if the entry matches the user's per group filters, if any
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $formObject = $form_handler->get($form_id);
        if ($perGroupFilter = $form_handler->getPerGroupFilterWhereClause($form_id)) {
            global $xoopsDB;
            $checkSQL = "SELECT count(entry_id) FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." WHERE entry_id = $entry_id $perGroupFilter";
            if (!$checkRes = $xoopsDB->query($checkSQL)) {
								$cachedSecurityChecks[$cacheKey] = false;
                return false;
            }
            $countRow = $xoopsDB->fetchRow($checkRes);
            if ($countRow[0] != 1) {
								$cachedSecurityChecks[$cacheKey] = false;
                return false;
            }
        }
    }

		$cachedSecurityChecks[$cacheKey] = true;
    return true;
}

/**
 * Get group scope groups for a form, for a given user
 *
 * Retrieves the groups that have access to a specific form based on permissions.
 * Use the specific groupscope groups if specified in the permissions for the form,
 * otherwise, use view_form permission and the overlap with the user's groups, to
 * determine the groups that form the groupscope.
 *
 * ie: if managers group has specifically groupscope over a staff group, use the staff group
 * Otherwise: use the groups that the user is a member of, that have view_form perm on the form
 *
 * Note: if the user does not have view_groupscope permission, an empty array is returned.
 * Use of this function OUGHT to be done in conjunction with checking if the user has
 * view_globalscope permission on the form!
 *
 * @param int $fid The form ID
 * @param array $groups User's groups (optional). Will be determined from the active user's groups if not specified.
 * @return array Array of group IDs that have access to the form, based on the user having groupscope permission.
 */
function getGroupScopeGroups($fid, $groups=array()) {
    if(!is_array($groups) OR count($groups)==0) {
        global $xoopsUser;
        $groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
    }
    $gperm_handler = xoops_gethandler('groupperm');
    if($view_groupscope = $gperm_handler->checkRight("view_groupscope", $fid, $groups, getFormulizeModId())) {
        $formulize_permHandler = new formulizePermHandler($fid);
        $specificScopeGroups = $formulize_permHandler->getGroupScopeGroupIds($groups);
        if ($specificScopeGroups === false) {
            $groupsWithAccess = $gperm_handler->getGroupIds("view_form", $fid, getFormulizeModId());
            return array_intersect($groupsWithAccess, $groups);
        } else {
            return $specificScopeGroups;
        }
    }
    return array();
}

/**
 * Get the Formulize module ID
 *
 * Specifically get formulize, since if $xoopsModule is called from within a block, the
 * xoopsModule module ID will not (may not?) be formulize's id.
 *
 * @return int The Formulize module ID
 */
function getFormulizeModId() {
  global $xoopsDB;
	static $mid = "";
	if (!$mid) {
		$res4 = $xoopsDB->query("SELECT mid FROM ".$xoopsDB->prefix("modules")." WHERE dirname='formulize'");
		if ($res4) {
			while ($row = $xoopsDB->fetchRow($res4)) {
				$mid = intval($row[0]);
			}
		}
	}
	return $mid;
}


/**
 * Execute a database query
 *
 * Executes an SQL query and returns the results as an array. Borrowed from the
 * extraction layer (extract.php), but modified to use the XOOPS DB class.
 *
 * Somewhat inefficient, if the result would then be looped again after
 * being returned from this function. Better to do loop through the query
 * result one time only, especially if large!
 *
 * @param string $query The SQL query to execute
 * @param string $keyfield Optional field to use as array keys
 * @param bool $keyfieldOnly Optional. If true, only return the keyfield values.
 * Sets the key of the result array to be the value of a certain field in the query. Useful
 * if you want to use isset with a value to determine the presence of something
 * in the result set, instead of searching the array.
 * @return array
 * A multidimensioned array where the first index is the row of the result (keyed by the keyfield if specified)
 * and the second index is the field name in that row.
 */
function q($query, $keyfield="", $keyfieldOnly = false) {
    global $xoopsDB;
    $result = array();
    if ($res = $xoopsDB->query($query)) {
        while ($array = $xoopsDB->fetchArray($res)) {
            if ($keyfield) {
                if (!$keyfieldOnly) {
                    $result[$array[$keyfield]] = $array;
                } else {
                    $result[] = $array[$keyfield];
                }
            } else {
                $result[] = $array;
            }
        }
    }
    return $result;
}

/**
 * Smartly truncate and format a string for display
 *
 * Truncates a string to a specified number of characters and applies formatting
 *
 * @param string $value The string to truncate
 * @param int $chars Maximum number of characters (optional, defaults to 35)
 * @return string Formatted string
 */
function printSmart($value, $chars=35) {
    if($chars AND !strstr(getCurrentURL(), 'master.php?')) {
        if (!is_numeric($value) AND $value == "") {
            $value = "&nbsp;";
        } else {
            $value = cutString(trans($value), $chars);
        }
    }
    return $value;
}

/**
 * Truncate a string to a maximum length
 *
 * Truncates a string to a maximum number of characters.
 * Multibyte character aware.
 *
 * @param string $string The string to truncate
 * @param int $maxlen Maximum number of characters
 * @return string Truncated string with ellipsis if needed
 */
function cutString($string, $maxlen) {
    if(function_exists('mb_strlen')) {
        $len = (mb_strlen($string) > $maxlen)
            ? mb_strripos(mb_substr($string, 0, $maxlen), ' ')
            : $maxlen;
        $len = $len ? $len : $maxlen;
        $cutStr = mb_substr($string, 0, $len);
        return (mb_strlen($string) > $maxlen)
            ? $cutStr . '...'
            : $cutStr;
    } else {
        $len = (strlen($string) > $maxlen)
            ? strripos(substr($string, 0, $maxlen), ' ')
            : $maxlen;
        $cutStr = substr($string, 0, $len);
        return (strlen($string) > $maxlen)
            ? $cutStr . '...'
            : $cutStr;
    }
}

/**
 * An element's value in an entry, the way a list of entries shows it, for naming the entry by. When the element has
 * several values, only the first is used. The value is not made safe for display, so callers must do that.
 *
 * @param mixed $rawValue The value as it is stored in the form's data table
 * @param string $handle The element's handle
 * @param int $entryId The entry the value belongs to
 * @return string The value, or an empty string if there is none
 * @formulizeElement $handle one
 */
function formulize_entryDescriptorValue($rawValue, $handle, $entryId) {
	include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";
	$preppedValues = prepvalues($rawValue, $handle, $entryId);
	return isset($preppedValues[0]) ? strval($preppedValues[0]) : '';
}

/**
 * The value of an entry's principal identifier, the way a list of entries shows it. The value is not made safe for
 * display, so callers must do that.
 *
 * @param int $fid The form the entry belongs to
 * @param int $entryId The entry
 * @return string The value, or an empty string if the form has no principal identifier, or the entry has no value for it
 */
function formulize_getPrincipalIdentifierValue($fid, $entryId) {
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	if(!($formObject = $form_handler->get($fid))
		OR !($principalIdentifierElementId = $formObject->getVar('pi'))
		OR !($principalIdentifierElementObject = $element_handler->get($principalIdentifierElementId))) {
		return '';
	}
	include_once XOOPS_ROOT_PATH . "/modules/formulize/class/data.php";
	$data_handler = new formulizeDataHandler($fid);
	if(!$rawValue = $data_handler->getElementValueInEntry(intval($entryId), $principalIdentifierElementId)) {
		return '';
	}
	return formulize_entryDescriptorValue($rawValue, $principalIdentifierElementObject->getVar('ele_handle'), intval($entryId));
}

/**
 * Get the header list for a form. By default, returns an array of column headers, or captions if no header or an element. Or can return element IDs or handles depending on combination of parameters specified.
 *
 * @param int $fid - The form ID
 * @param bool $needids - If true, return element IDs instead of text
 * @param bool $convertIdsToElementHandles - If true and needids is true, convert
 * IDs to element handles. flag will have effect if ids have been returned, and
 * will do one query to get all the element handles that patch the ids selected
 * @return array - Array of header values, either text or element ids or element handles depending on parameters specified
 *
 * Step 1: primary relationship is set in URL and there's a PI, then use the PI
 * Step 2: if nothing so far, use the defined headerlist for the form (in its admin settings)
 * Step 3: if nothing so far, use the PI
 * Step 4: if nothing so far, use the first three required fields
 * Step 5: if nothing so far, use the first three fields
 *
 * We do not filter the headerlist for private elements, because the columns in
 * entriesdisplay are filtered for private columns (and display columns) after being gathered.
 */
function getHeaderList($fid, $needids=false, $convertIdsToElementHandles=false) {
    global $xoopsDB;
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		if(!$formObject = $form_handler->get($fid)) {
			return array(); // invalid form
		}

    $headerlist = array();
		$piText = "";
		if($pi = $formObject->getVar('pi')) {
			if($piElementObject = $element_handler->get($pi)) {
				$piText = $piElementObject->getVar('ele_colhead') ? trans($piElementObject->getVar('ele_colhead')) : trans($piElementObject->getVar('ele_caption'));
			}
		}
		// when the primary relationship is active in the URL, just go with PI, if set
		if(isset($_GET['frid']) AND intval($_GET['frid']) == -1 AND $pi) {
			$headerlist[] = $needids ? $pi : $piText;
		} else {

			$hlq = "SELECT headerlist FROM " . $xoopsDB->prefix("formulize_id") . " WHERE id_form='$fid'";
			if ($result = $xoopsDB->query($hlq)) {
					while ($row = $xoopsDB->fetchRow($result)) {
							// check to see if there is actually any real data specified in this string, make sure it's not all separators.
							if ($somethingLeft = str_replace("*=+*:", "", $row[0])) {
									$headerlist = explode("*=+*:", $row[0]);
									array_shift($headerlist);
							}
					}

					// if the headerlist is using the new ID based system
					if (is_array($headerlist) AND isset($headerlist[0]) AND (is_numeric($headerlist[0]) OR isMetaDataField($headerlist[0]))) {
							// if we want actual text headers, convert ids to text
							if (!$needids) {
									$start = 1;
									$metaHeaderlist = array();
									$where_clause = '';
									foreach ($headerlist as $headerid=>$thisheaderid) {
											if ($thisheaderid == "entry_id") {
													$metaHeaderlist[] = _formulize_ENTRY_ID;
													unset($headerlist[$headerid]);
													continue;
											}
											if ($thisheaderid == "uid" OR $thisheaderid == "creation_uid") {
													$metaHeaderlist[] = _formulize_DE_CALC_CREATOR;
													unset($headerlist[$headerid]);
													continue;
											}
											if ($thisheaderid == "proxyid" OR $thisheaderid == "mod_uid") {
													$metaHeaderlist[] = _formulize_DE_CALC_MODIFIER;
													unset($headerlist[$headerid]);
													continue;
											}
											if ($thisheaderid == "creation_date" OR $thisheaderid == "creation_datetime") {
													$metaHeaderlist[] = _formulize_DE_CALC_CREATEDATE;
													unset($headerlist[$headerid]);
													continue;
											}
											if ($thisheaderid == "mod_date" OR $thisheaderid == "mod_datetime") {
													$metaHeaderlist[] = _formulize_DE_CALC_MODDATE;
													unset($headerlist[$headerid]);
													continue;
											}
											if ($thisheaderid == "creator_email") {
													$metaHeaderlist[] = _formulize_DE_CALC_CREATOR_EMAIL;
													unset($headerlist[$headerid]);
													continue;
											}
											if ($thisheaderid == "owner_groups") {
												$metaHeaderlist[] = _formulize_DE_CALC_OWNERGROUPS;
												unset($headerlist[$headerid]);
												continue;
											}
											if ($start) {
													$where_clause = "ele_id='$thisheaderid'";
													$start = 0;
											} else {
													$where_clause .= " OR ele_id='$thisheaderid'";
											}
									}
									if ($where_clause) {
											$captionq = "SELECT ele_caption, ele_colhead FROM " . $xoopsDB->prefix("formulize") . " WHERE $where_clause AND (ele_id IN (".implode(",", $formObject->getVar('elementsWithData')).") ) ORDER BY ele_order";
											if ($rescaptionq = $xoopsDB->query($captionq)) {
													unset($headerlist);
													$headerlist = $metaHeaderlist;
													while ($row = $xoopsDB->fetchArray($rescaptionq)) {
															if ($row['ele_colhead'] != "") {
																	$headerlist[] = $row['ele_colhead'];
															} else {
																	$headerlist[] = $row['ele_caption'];
															}
													}
											} else {
													exit("Error returning the default list of captions.");
											}
									}
							} else { // if getting ids, need to convert old metadata values to new ones
									foreach ($headerlist as $headerListIndex=>$thisheaderid) {
											if ($thisheaderid == "uid") {
													$headerlist[$headerListIndex] = "creation_uid";
											} elseif ($thisheaderid == "proxyid") {
													$headerlist[$headerListIndex] = "mod_uid";
											} elseif ($thisheaderid == "creation_date") {
													$headerlist[$headerListIndex] = "creation_datetime";
											} elseif ($thisheaderid == "mod_date") {
													$headerlist[$headerListIndex] = $thisheaderid == "mod_datetime";
											}
									}
							}
					} else { // not using new ID based system, so convert to ids if needids is true
							if ($needids) {
									$tempheaderlist = $headerlist;
									unset($headerlist);
									$headerlist = convertHeadersToIds($tempheaderlist, $fid);
							}
					}
			}

			if (count((array) $headerlist)==0) { // if no header fields specified, then

					// just go with the PI if there is one

					if($pi) {
						$headerlist[] = $needids ? $pi : $piText;

					// gather required fields for this form
					} else {
						$reqfq = "SELECT ele_caption, ele_colhead, ele_id FROM " . $xoopsDB->prefix("formulize") . " WHERE ele_required=1 AND id_form='$fid' AND (ele_id IN (".implode(",", $formObject->getVar('elementsWithData')).") ) ORDER BY ele_order ASC LIMIT 3";
						if ($result = $xoopsDB->query($reqfq)) {
								while ($row = $xoopsDB->fetchArray($result)) {
										if ($needids) {
												$headerlist[] = $row['ele_id'];
										} else {
												if ($row['ele_colhead'] != "") {
														$headerlist[] = $row['ele_colhead'];
												} else {
														$headerlist[] = $row['ele_caption'];
												}
										}
								}
						}
					}
			}

			if (count((array) $headerlist) == 0) {
					// IF there is no pi and no required fields THEN ... go with first three fields
					$firstfq = "SELECT ele_caption, ele_colhead, ele_id FROM " . $xoopsDB->prefix("formulize") . " WHERE id_form='$fid' AND (ele_id IN (".implode(",", $formObject->getVar('elementsWithData')).") ) ORDER BY ele_order ASC LIMIT 3";
					if ($result = $xoopsDB->query($firstfq)) {
							while ($row = $xoopsDB->fetchArray($result)) {
									if ($needids) {
											$headerlist[] = $row['ele_id'];
									} else {
											if ($row['ele_colhead'] != "") {
													$headerlist[] = $row['ele_colhead'];
											} else {
													$headerlist[] = $row['ele_caption'];
											}
									}
							}
					}
			}
		}
    if ($needids AND $convertIdsToElementHandles) {
        $savedMetaHeaders = array();
        foreach ($headerlist as $thisheaderkey=>$thisheaderid) {
            // remove non numeric headers and save them
            if (!is_numeric($thisheaderid)) {
                $savedMetaHeaders[] = $thisheaderid;
                unset($headerlist[$thisheaderkey]);
            }
        }
        // if there are any numeric headers, then get the handles
        if (count((array) $headerlist)>0) {
            $sql = "SELECT ele_handle FROM ".$xoopsDB->prefix("formulize") . " WHERE ele_id IN (".implode(",",$headerlist).") ORDER BY ele_order";
            if ($res = $xoopsDB->query($sql)) {
                $headerlist = array();
                while ($array = $xoopsDB->fetchArray($res)) {
                    $headerlist[] = $array['ele_handle'];
                }
                $headerlist = array_merge($savedMetaHeaders, $headerlist); // add the non numeric headers back in to the front
            } else {
                print "Error: could not convert Element IDs to Handles when retrieving the header list.  SQL error: ".$xoopsDB->error()."<br>";
            }
        } else {
            // no numeric headers, so just return the non numeric ones
            $headerlist = $savedMetaHeaders;
        }
    }
    return $headerlist;
}


/**
 * Convert header names to element IDs
 *
 * Converts a list of header names to their corresponding element IDs.
 * now only used when opening a legacy report from 1.6 or older, or when reading
 * a headerlist that is based on the old non-ID based system
 *
 * @param array $headers Array of header names
 * @param int $fid The form ID
 * @return array Array of element IDs
 */
function convertHeadersToIds($headers, $fid) {
    global $xoopsDB;
		$ele_ids = array();
    foreach ($headers as $cap) {
        $cap = addslashes($cap);
        $ele_id = q("SELECT ele_id FROM " . $xoopsDB->prefix("formulize") . " WHERE id_form=".intval($fid)." AND ele_caption='" . formulize_db_escape(str_replace("`", "'", $cap)) . "'"); // assume only one match, even though that is not enforced!  Ignores colheads since no use of this function should ever be passing colheads to it (only used for legacy purposes).
        $ele_ids[] = $ele_id[0]['ele_id'];
    }
    return $ele_ids;
}


/**
 * Get allowed forms for a user
 *
 * Returns a list of forms the user is allowed to view
 *
 * @return array Array of allowed form IDs
 */
function allowedForms() {
    global $xoopsUser, $xoopsDB;

    // GET THE MODULE ID
    $module_id = getFormulizeModId();

    // GET THE FORMS THE USER IS ALLOWED TO VIEW
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
    $gperm_handler = &xoops_gethandler('groupperm');
    $allowedForms = $gperm_handler->getItemIds("view_form", $groups, $module_id);

    // EXCLUDE THE USERPROFILE FORM UNLESS THE USER HAS VIEW_GROUPSCOPE OR VIEW_GLOBALSCOPE ON IT
    // added Mar 15 2006, jwe
    $config_handler = xoops_gethandler('config');
    $xoopsModuleConfig = $config_handler->getConfigsByCat(0, $module_id); // get the *Formulize* module config settings
    $pform = isset($xoopsModuleConfig['profileForm']) ? $xoopsModuleConfig['profileForm'] : null;
    if (!$pform) {
        return $allowedForms;
    }
    $pformKey = array_search($pform, $allowedForms);

    // if the profileForm is allowed
    if (isset($pformKey)) {
        // check if the user has view group or view global on that form
        if (!$pform_view_groupscope = $gperm_handler->checkRight("view_groupscope", $pform, $groups, $module_id) AND !$pform_view_globalscope = $gperm_handler->checkRight("view_globalscope", $pform, $groups, $module_id)) {
            // if no group or global perm, then remove from array
            unset($allowedForms[$pformKey]);
        }
    }

    return $allowedForms;
}


/**
 * Delete what goes with an entry when it's deleted from a form, such as the text in its Other boxes and its uploaded
 * files, through each element type's deleteAssociatedDataAndResources()
 *
 * @param int $id_req The entry ID to delete
 * @param int $fid The form ID from which the entry is being deleted
 * @throws Error if an operation fails
 * @throws Exception if the form id is invalid
 */
function deleteMaintenance($entry_id, $fid) {
	$entry_id = intval($entry_id);
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	if($formObject = $form_handler->get($fid)) {
		if(!$resourcesDeleteResult = $form_handler->deleteAssociatedDataAndResourcesForAllElements($formObject, entryScope: $entry_id)) {
			throw new Error("Failed to delete associated resources for entry $entry_id in form $fid");
		}
	} else {
		throw new Exception("Invalid form id passed to deleteMaintenance");
	}
}

/**
 * Returns true if an entries-are-groups form has at least one associated group
 * that cannot be deleted — i.e. a group that has members or owns data on a form
 * for which it still holds view_form permission.
 * Returns false for non-EAG forms and for EAG forms whose groups are all deletable.
 */
function eagFormHasUndeletableGroups($fid) {
	global $xoopsDB;
	$fid        = intval($fid);
	$modId      = intval(getFormulizeModId());
	$groupsTable = $xoopsDB->prefix('groups');
	$gulTable    = $xoopsDB->prefix('groups_users_link');
	$eogTable    = $xoopsDB->prefix('formulize_entry_owner_groups');
	$gpermTable  = $xoopsDB->prefix('group_permission');

	$res = $xoopsDB->query(
		"SELECT 1 FROM `$groupsTable` g" .
		" WHERE g.form_id = $fid AND g.is_group_template = 0" .
		" AND (" .
		"   EXISTS (SELECT 1 FROM `$gulTable` WHERE groupid = g.groupid)" .
		"   OR EXISTS (" .
		"     SELECT 1 FROM `$eogTable` eog" .
		"     JOIN `$gpermTable` gp" .
		"       ON gp.gperm_name = 'view_form'" .
		"       AND gp.gperm_groupid = g.groupid" .
		"       AND gp.gperm_itemid = eog.fid" .
		"       AND gp.gperm_modid = $modId" .
		"     WHERE eog.groupid = g.groupid" .
		"   )" .
		" ) LIMIT 1"
	);
	return ($res && $xoopsDB->fetchArray($res)) ? true : false;
}

/**
 * Delete a specific entry from a form
 *
 * @param int $entry_id The entry ID to delete
 * @param int $fid The form ID from which to delete the entry
 */
function deleteIdReq($entry_id, $fid) {
	$entry_id = intval($entry_id);
	$fid      = intval($fid);

	// For entries-are-groups forms: apply the same deletability rules used on
	// the Groups management page. If the associated group has members or owns
	// data (with view_form permission) it is blocked — deleting the entry while
	// the group is still active would leave it orphaned. If the group passes
	// all criteria, delete it together with the entry.
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	if ($formObject = $form_handler->get($fid)) {
		if ($formObject->getVar('entries_are_groups')) {
			global $xoopsDB;
			$groupsTable = $xoopsDB->prefix('groups');
			$res = $xoopsDB->query(
				"SELECT groupid FROM `$groupsTable`" .
				" WHERE form_id = $fid AND entry_id = $entry_id AND is_group_template = 0"
			);
			if ($res && $row = $xoopsDB->fetchArray($res)) {
				$groupId    = intval($row['groupid']);
				$gulTable   = $xoopsDB->prefix('groups_users_link');
				$eogTable   = $xoopsDB->prefix('formulize_entry_owner_groups');
				$gpermTable = $xoopsDB->prefix('group_permission');
				$modId      = intval(getFormulizeModId());

				// Criterion 1: not a built-in system group
				if (in_array($groupId, array(1, 2, 3))) {
					return;
				}
				// Criterion 2: no members
				$r = $xoopsDB->query("SELECT 1 FROM `$gulTable` WHERE groupid = $groupId LIMIT 1");
				if ($r && $xoopsDB->fetchArray($r)) {
					return;
				}
				// Criterion 3: no entries in entry_owner_groups where the group
				// still holds view_form permission on the associated form
				$r = $xoopsDB->query(
					"SELECT 1 FROM `$eogTable` eog" .
					" JOIN `$gpermTable` gp" .
					"   ON gp.gperm_name = 'view_form'" .
					"   AND gp.gperm_groupid = $groupId" .
					"   AND gp.gperm_itemid = eog.fid" .
					"   AND gp.gperm_modid = $modId" .
					" WHERE eog.groupid = $groupId LIMIT 1"
				);
				if ($r && $xoopsDB->fetchArray($r)) {
					return;
				}

				// Group is safe to delete — remove it along with the entry, and everything it was given, the same as the Groups page does.
				deleteGroupById($groupId);
			}
		}
	}

	$data_handler = new formulizeDataHandler($fid);
	if (!$deleteResult = $data_handler->deleteEntries($entry_id)) {
		throw new Exception("Could not delete entry ".intval($entry_id)." from the database for form ".intval($fid));
	}
	deleteMaintenance($entry_id, $fid);
}


/**
 * Deletes an entry and related entries in relationships, if unified delete setting is turned on in the relationship
 *
 * @param int $entry_id The entry ID to delete
 * @param int $frid The relationship ID (optional)
 * @param int $fid The form ID (NOT optional)
 * @param array $excludeFids Forms whose connected entries must not be deleted along with this one (optional). The requested entry itself is always deleted, even if its form is listed here.
 */
function deleteEntry($entry_id, $frid, $fid, $excludeFids=array()) {

    $deletedEntries = array();
		$entry_id = intval($entry_id);
		$fid = intval($fid);
		$frid = intval($frid);

    if(!$entry_id OR !$fid) {
      throw new Exception("Deletion requested without required parameters: entry id - ".$entry_id.". form id - ".$fid.".");
    }

    if ($frid) {
        // if a framework is passed, then delete all sub entry items found in a unified display relationship with the base entry, in addition to the base entry itself.
        $fids[0] = $fid;
        $entries[$fid][0] = $entry_id;

        // check for entries in forms with a relationship to this one, where the unified_delete setting is enabled
        $unified_display = false;
        $unified_delete = true;
        $linkresults = checkForLinks($frid, $fids, $fid, $entries, $unified_display, $unified_delete);
        foreach ($linkresults['entries'] as $thisfid=>$ents) {
            foreach ($ents as $ent) {
                // always delete the requested entry. Its form can be in $excludeFids when a form is a subform of itself
                $isRequestedEntry = ($thisfid == $fid AND $ent == $entry_id);
                if ($ent AND ($isRequestedEntry OR !in_array($thisfid, (array) $excludeFids))) {
                    deleteIdReq($ent, $thisfid);
                    $deletedEntries[$thisfid][] = $ent;
                }
            }
        }
        foreach ($linkresults['sub_entries'] as $thisfid=>$ents) {
            foreach ($ents as $ent) {
                if ($ent AND !in_array($thisfid, (array) $excludeFids)) {
                    // look for any subsub links...they have to be defined as part of the relationship in effect
                    $sublinkresults = checkForLinks($frid, array($thisfid), $thisfid, array($thisfid=>array($ent)), $unified_display, $unified_delete);
                    foreach($sublinkresults['sub_entries'] as $subfid=>$subents) {
                        foreach($subents as $subent) { // an array of entry ids per form, same as $linkresults['sub_entries'] above...passing the array to deleteIdReq would intval it to 1 and delete entry 1!
                            if ($subent) {
                                deleteIdReq($subent, $subfid);
                                $deletedEntries[$subfid][] = $subent;
                            }
                        }
                    }
                    deleteIdReq($ent, $thisfid);
                    $deletedEntries[$thisfid][] = $ent;
                }
            }
        }
    } else {
        deleteIdReq($entry_id, $fid);
        $deletedEntries[$fid][] = $entry_id;
    } // end of if frid

    // log deletions for AI context
    global $xoopsUser;
    foreach ($deletedEntries as $thisfid=>$entries) {
        foreach ($entries as $ent) {
            writeToFormulizeLog(array(
                'formulize_event' => 'deleting-entry',
                'user_id' => ($xoopsUser ? $xoopsUser->getVar('uid') : 0),
                'form_id' => $thisfid,
                'entry_id' => $ent,
            ));
        }
    }

    // do notifications
    foreach ($deletedEntries as $thisfid=>$entries) {
      sendNotifications($thisfid, "delete_entry", $entries);
    }
}


/**
 * Get the owner id of a specified entry.
 *
 * @param int $entry_id The entry ID
 * @param int $fid The form ID
 * @return int The owner's user ID
 */
function getEntryOwner($entry_id, $fid) {
    static $entryOwners = array();
    $entry_id = intval($entry_id);
    if (isset($entryOwners[$entry_id][$fid])) {
        return $entryOwners[$entry_id][$fid];
    } else {
        $data_handler = new formulizeDataHandler($fid);
        list($creation_datetime, $mod_datetime, $creation_uid, $mod_uid) = $data_handler->getEntryMeta($entry_id);
        $entryOwners[$entry_id][$fid] = $creation_uid;
    }
    return $entryOwners[$entry_id][$fid];
}

/**
 * Create a string for a SQL query where clause, to filter on 'uid'
 *
 * @param array|int $users Array of user IDs or single user ID
 * @return string SQL where string to use, ie: "uid=1 OR uid=2"
 */
function makeUidFilter($users) {
	if (is_array($users)) {
		if (count((array) $users) > 1) {
			return "uid=" . implode(" OR uid=", array_filter($users, 'is_numeric'));
		} else {
			return "uid=" . intval($users[0]);
		}
	} else {
		return "uid=" . intval($users);
	}
}

/**
 * Finds all linked forms and entries based on relationship settings.
 * Linked forms are the ones that are one hop away in the relationship connections.
 *
 * @param int $frid Relationship ID
 * @param array $fids Array of form IDs
 * @param int $fid Main form ID. Forms "one hop" away from the mainform in the relationship will be returned.
 * @param array|null $entries Entry data (optional). If NULL, will only return the linked forms. If present, must be an array, keyed by form ids, with values being an array of entries in that form. Typically just the main form and one mainform entry, because we then add to it inside this function.
 * @param bool $unified_display Flag to control whether only forms in unified display connections with the mainform are included, or all forms
 * @param bool $unified_delete Flag to control whether only forms in unified delete connections with the mainform are included, or all forms
 * @return array Array containing linked forms and entries. There are four potential keys: fids, entries, sub_fids, and sub_entries. The entries and sub_entries arrays have form ids as the top level key and values are arrays of entries in that form which are connected to the mainform in the relationship.
 */
function checkForLinks($frid, $fids, $fid, $entries=null, $unified_display=false, $unified_delete=false)
{

		$GLOBALS['formulize_checkForLinks_oneToOneMetaData'] = array();

    if(!$frid) {
        if(is_array($entries)) {
            return array('fids'=>$fids, 'entries'=>$entries);
        } else {
            return array('fids'=>$fids);
        }
    }

    static $cachedCheckForLinks = array();
    // asynchronously submitted values change which entries are found, so they are part of the key
    $cacheKey = md5(serialize(array(func_get_args(), $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'] ?? null)));
    if(isset($cachedCheckForLinks[$cacheKey])) {
        $cached = $cachedCheckForLinks[$cacheKey];
        // results with entries are only good if none of the forms they were read from have been written to since
        if($cached['dataChangeCounts'] === null OR $cached['dataChangeCounts'] === formulizeDataHandler::getDataChangeCounts(array_keys($cached['dataChangeCounts']))) {
            $GLOBALS['formulize_checkForLinks_oneToOneMetaData'] = $cached['oneToOneMetaData'];
            return $cached['result'];
        }
    }

    // by default (ie: when called from formDisplay) only look for unified display relationships
    // when $unified_display is specifically set to zero, ie: when called from displayEntries, look for any relationships in the framework
    if ($unified_display) {
        $unified_display = "AND fl_unified_display = 1";
    } else {
        $unified_display = "";
    }

    if ($unified_delete) {
        $unified_delete = "AND fl_unified_delete = 1";
    } else {
        $unified_delete = "";
    }

    global $xoopsDB;
    // get one-to-one links
    $one_q1 = q("SELECT fl_form1_id, fl_key1, fl_key2, fl_common_value FROM " . $xoopsDB->prefix("formulize_framework_links") . " WHERE fl_form2_id = $fid AND fl_relationship = 1 AND fl_frame_id = $frid $unified_display $unified_delete");
    $one_q2 = q("SELECT fl_form2_id, fl_key1, fl_key2, fl_common_value FROM " . $xoopsDB->prefix("formulize_framework_links") . " WHERE fl_form1_id = $fid AND fl_relationship = 1 AND fl_frame_id = $frid $unified_display $unified_delete");
    $indexer = 0;
    $one_to_one = array();
    $many_to_one = array();
    $one_to_many = array();
    $sub_fids = array();
    foreach ($one_q1 as $res1) {
        $one_to_one[$indexer]['fid'] = $res1['fl_form1_id'];
        $one_to_one[$indexer]['keyself'] = $res1['fl_key1'];
        $one_to_one[$indexer]['keyother'] = $res1['fl_key2'];
        $one_to_one[$indexer]['common'] = $res1['fl_common_value'];
        $indexer++;
    }
    foreach ($one_q2 as $res2) {
        $one_to_one[$indexer]['fid'] = $res2['fl_form2_id'];
        $one_to_one[$indexer]['keyother'] = $res2['fl_key1'];
        $one_to_one[$indexer]['keyself'] = $res2['fl_key2'];
        $one_to_one[$indexer]['common'] = $res2['fl_common_value'];
        $indexer++;
    }

		$GLOBALS['formulize_checkForLinks_oneToOneMetaData'] = $one_to_one; // so we can check for this right after this function call, if necessary

    // get one-to-many links
    $indexer=0;
    $many_q1 = q("SELECT fl_form1_id, fl_key1, fl_key2, fl_common_value FROM " . $xoopsDB->prefix("formulize_framework_links") . " WHERE fl_form2_id = $fid AND fl_relationship = 3 AND fl_frame_id = $frid $unified_display $unified_delete");
    $many_q2 = q("SELECT fl_form2_id, fl_key1, fl_key2, fl_common_value FROM " . $xoopsDB->prefix("formulize_framework_links") . " WHERE fl_form1_id = $fid AND fl_relationship = 2 AND fl_frame_id = $frid $unified_display $unified_delete");

    foreach ($many_q1 as $res1) {
        $one_to_many[$indexer]['fid'] = $res1['fl_form1_id'];
        $one_to_many[$indexer]['keyself'] = $res1['fl_key1'];
        $one_to_many[$indexer]['keyother'] = $res1['fl_key2'];
        $one_to_many[$indexer]['common'] = $res1['fl_common_value'];
        $indexer++;
    }
    foreach ($many_q2 as $res2) {
        $one_to_many[$indexer]['fid'] = $res2['fl_form2_id'];
        $one_to_many[$indexer]['keyother'] = $res2['fl_key1'];
        $one_to_many[$indexer]['keyself'] = $res2['fl_key2'];
        $one_to_many[$indexer]['common'] = $res2['fl_common_value'];
        $indexer++;
    }

    // get MANY-TO-ONE links
    // put in exclusion for links from a form to itself, since those will have been found above, and we want to assume such connections are normal one-to-many style...if picked up here, they will result in a one-to-one style and in that case it would make no sense?!
    $many_q3 = q("SELECT fl_form1_id, fl_key1, fl_key2, fl_common_value FROM " . $xoopsDB->prefix("formulize_framework_links") . " WHERE fl_form2_id = $fid AND fl_relationship = 2 AND fl_frame_id = $frid AND fl_form2_id != fl_form1_id $unified_display $unified_delete");
    $many_q4 = q("SELECT fl_form2_id, fl_key1, fl_key2, fl_common_value FROM " . $xoopsDB->prefix("formulize_framework_links") . " WHERE fl_form1_id = $fid AND fl_relationship = 3 AND fl_frame_id = $frid AND fl_form2_id != fl_form1_id $unified_display $unified_delete");

    foreach ($many_q3 as $res1) {
        $many_to_one[$indexer]['fid'] = $res1['fl_form1_id'];
        $many_to_one[$indexer]['keyself'] = $res1['fl_key1'];
        $many_to_one[$indexer]['keyother'] = $res1['fl_key2'];
        $many_to_one[$indexer]['common'] = $res1['fl_common_value'];
        $indexer++;
    }

    foreach ($many_q4 as $res2) {
        $many_to_one[$indexer]['fid'] = $res2['fl_form2_id'];
        $many_to_one[$indexer]['keyother'] = $res2['fl_key1'];
        $many_to_one[$indexer]['keyself'] = $res2['fl_key2'];
        $many_to_one[$indexer]['common'] = $res2['fl_common_value'];
        $indexer++;
    }

    // no entries passed, so we don't need to figure out the entries, so return only the fids and subfids
    if (!is_array($entries)) {
        foreach ($one_to_one as $one_fid) {
            $fids[] = $one_fid['fid'];
        }
        foreach ($one_to_many as $many_fid) {
            $sub_fids[] = $many_fid['fid'];
        }
        $start = 1;
        foreach ($many_to_one as $many_fid) {
            if ($start) {
                // if there are many to one relationships, then invert the relationship of the forms we've collected so far
                $sub_fids = array_merge($fids, (array)$sub_fids);
                unset($fids);
                $start = 0;
            }
            $fids[] = $many_fid['fid'];
        }
        $to_return['fids'] = $fids;
        $to_return['sub_fids'] = $sub_fids;
        // no entry data was read, so writes cannot make this stale
        $cachedCheckForLinks[$cacheKey] = array('result'=>$to_return, 'oneToOneMetaData'=>$one_to_one, 'dataChangeCounts'=>null);
        return $to_return;
    }

    // $entries has been passed so we do need to gather them

    // entries are read from the main form and the forms one hop away, so note how many writes each has had, for validating the cache later
    $linkedFids = array($fid);
    foreach(array_merge($one_to_one, $one_to_many, $many_to_one) as $link) {
        $linkedFids[] = $link['fid'];
    }
    $dataChangeCounts = formulizeDataHandler::getDataChangeCounts(array_unique($linkedFids));

    // add to entries and fids array if one_to_one exists
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    foreach ($one_to_one as $one_fid) {
        $fids[] = $one_fid['fid'];
        // figure out if these are common value links, or linked selectboxes
        if ($one_fid['common']) {
            $oneFormObject = $form_handler->get($one_fid['fid']);
            $formObject = $form_handler->get($fid);
            if(!$candidateElement = $element_handler->get($one_fid['keyself'])) {
                exit("Error: could not retrieve one of the key elements (".$one_fid['keyself'].") in Relationship $frid");
            }
            if(!$mainElement = $element_handler->get($one_fid['keyother'])) {
                exit("Error: could not retrieve one of the key elements (".$one_fid['keyother'].") in Relationship $frid");
            }
            $candidateHandle = $candidateElement->getVar('ele_handle');
            $mainHandle = $mainElement->getVar('ele_handle');
            // need to construct the query differently depending if either side or both allows multiple selections
            // keep in mind, we only want to return a single value, since this is one to one? Not necessarily in these strange conditions of multiple value elements?
            // first, prepare any asynch provided values...
            if($candidateElement->canHaveMultipleValues OR $mainElement->canHaveMultipleValues) { // experimental!
                $valueToCheckAgainst = isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entries[$fid][0]][$mainHandle]) ? "'".formulize_db_escape($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entries[$fid][0]][$mainHandle])."'" : "main.`".$mainHandle."`";
                $whereClauseExtra = strstr($valueToCheckAgainst, '`') ? " AND main.entry_id = ".intval($entries[$fid][0]) : ""; // if we don't have an explicit value, we need to specify the entry the query should use for matching
            } else {
                $valueToCheckAgainst = isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entries[$fid][0]][$mainHandle]) ? $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entries[$fid][0]][$mainHandle] : "main.`".$mainHandle."` AND main.entry_id = ".intval($entries[$fid][0]);
            }
            if($candidateElement->canHaveMultipleValues AND $mainElement->canHaveMultipleValues == false) { // experimental!
                $candidateEntry = q("SELECT candidate.entry_id FROM "
                    . $xoopsDB->prefix("formulize_".$oneFormObject->getVar('form_handle')) . " AS candidate, "
                    . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " AS main
                    WHERE (
                    candidate.`".$candidateHandle[0]['ele_handle']."` LIKE CONCAT('%*=+*:',".$valueToCheckAgainst.",'*=+*:%')
                    OR candidate.`".$candidateHandle[0]['ele_handle']."` LIKE CONCAT('%*=+*:',".$valueToCheckAgainst.")
                    ) ".$whereClauseExtra);
            } elseif($candidateElement->canHaveMultipleValues == false AND $mainElement->canHaveMultipleValues) { // experimental!
                $candidateEntry = q("SELECT candidate.entry_id FROM "
                    . $xoopsDB->prefix("formulize_".$oneFormObject->getVar('form_handle')) . " AS candidate, "
                    . $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " AS main
                    WHERE (
                    ".$valueToCheckAgainst." LIKE CONCAT('%*=+*:',candidate.`".$candidateHandle[0]['ele_handle']."`,'*=+*:%')
                    OR ".$valueToCheckAgainst." LIKE CONCAT('%*=+*:',candidate.`".$candidateHandle[0]['ele_handle']."`)
                    ) ".$whereClauseExtra);
            } elseif($candidateElement->canHaveMultipleValues AND $mainElement->canHaveMultipleValues) {
                print 'Error: you have a common value relationship between forms, where the two form elements both allow multiple values, so we really don\'t know what to do with that. Look at changing how the relationship is configured? Or contact <a href="mailto:info@formulize.org">info@formulize.org</a>.';
            } else {
                // normal case...
                $candidateEntry = q("SELECT candidate.entry_id FROM " . $xoopsDB->prefix("formulize_".$oneFormObject->getVar('form_handle')) . " AS candidate, ". $xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')) . " AS main WHERE candidate.`".$candidateHandle."` = ".$valueToCheckAgainst." LIMIT 0,1");
            }
            if ($candidateEntry[0]['entry_id']) {
                foreach($candidateEntry as $thisCandidateEntry) {
                    $entries[$one_fid['fid']][] = $thisCandidateEntry['entry_id'];
                }
            } else {
                $entries[$one_fid['fid']][] = "";
            }
        } else {
            // figure out which of the two elements is the source of the linked values
            $selfElement = $element_handler->get($one_fid['keyself']);
            $otherElement = $element_handler->get($one_fid['keyother']);
            if (is_object($selfElement)) {
                $selfEleValue = $selfElement->getVar('ele_value');
                if ($selfElement->isLinked) {
                    foreach($entries[$fid] as $thisTargetEntry) {
                        // self is the linked selectbox, other is the source of the values
                        if(isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$thisTargetEntry][$selfElement->getVar('ele_handle')])) {
                            // if an asynch request has set an override value, use that!
                            $foundEntry = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$thisTargetEntry][$selfElement->getVar('ele_handle')];
                        } else {
                            // get the entry in the $one_fid['fid'] form (form with the self element), that has the intval($entries[$fid][0]) entry (the entry we are calling up already) as it's linked value
                            $data_handler = new formulizeDataHandler($one_fid['fid']);
                            global $xoopsUser;
                            $scope_uids = array();
                            $groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
                            $gperm_handler = xoops_gethandler('groupperm');
                            // users who can only see their own entries should be linked to their own entry in a one-to-one connection of this kind
                            if(!$gperm_handler->checkRight("view_globalscope", $one_fid['fid'], $groups, getFormulizeModId()) AND !$gperm_handler->checkRight("view_groupscope", $one_fid['fid'], $groups, getFormulizeModId())) {
                                $scope_uids = $xoopsUser ? array($xoopsUser->getVar('uid')) : array(0);
                            }
                            if($selfEleValue[1] == 1) {
                                // if we support multiple selections, then prepend and append a comma
                                $foundEntry = $data_handler->findFirstEntryWithValue($selfElement, ','.$thisTargetEntry.',', "LIKE", $scope_uids);
                            } else {
                                $foundEntry = $data_handler->findFirstEntryWithValue($selfElement, intval($thisTargetEntry), '=', $scope_uids);
                            }
                        }
                        if ($foundEntry !== false) {
                            $entries[$one_fid['fid']][] = $foundEntry;
                        } else {
                            $entries[$one_fid['fid']][] = "";
                        }
                    }
                } else {
                    // other is the linked selectbox, self is the source of the values
                    foreach($entries[$fid] as $thisTargetEntry) {
                        if(isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$thisTargetEntry][$otherElement->getVar('ele_handle')])) {
                            // if an asynch request has set an override value, use that!
                            $foundEntry = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$thisTargetEntry][$otherElement->getVar('ele_handle')];
                        } else {
                            // return the value of the $one_fid['keyother'] element in the $fid, in intval($entries[$fid][0]) entry
                            $data_handler = new formulizeDataHandler($fid);
                            $foundEntry = $data_handler->getElementValueInEntry(intval($thisTargetEntry), $one_fid['keyother']);
                        }
                        if ($foundEntry !== false) {
                            $entries[$one_fid['fid']] = explode(',',trim($foundEntry,',')); // remove commas, though there probably aren't any anymore since we're not storing ,id, in the DB as of F5, except for multiple selection boxes
                        } else {
                            $entries[$one_fid['fid']][] = "";
                        }
                    }
                }
            } else {
                $entries[$one_fid['fid']][] = "";
            }
        }
    }

    $sub_entries = array();
    foreach ($one_to_many as $many_fid) {
        $sub_fids[] = $many_fid['fid'];
        if (isset($entries[$fid][0])) {
            // for some reason PHP 5 won't let us evaluate this directly
            if ($thisent = $entries[$fid][0]) {
                $entries_found = findLinkedEntries($fid, $many_fid, $entries[$fid][0]);
                if (is_array($entries_found)) {
                    foreach ($entries_found as $many_entry) {
                        if(!isset($sub_entries[$many_fid['fid']]) OR !in_array($many_entry, $sub_entries[$many_fid['fid']])) {
                            $sub_entries[$many_fid['fid']][] = $many_entry;
                        }
                    }
                }
            }
        } else {
            $sub_entries[$many_fid['fid']][] = "";
        }
    }

    foreach ($many_to_one as $manyToOneFid) {
        $fids[] = $manyToOneFid['fid'];
        if (isset($entries[$fid][0])) {
            // for some reason PHP 5 won't let us evaluate this directly
            if ($thisent = $entries[$fid][0]) {
                $entries_found = findLinkedEntries($fid, $manyToOneFid, $entries[$fid][0]);
                foreach ($entries_found as $many_entry) {
                    if(!isset($entries[$manyToOneFid['fid']]) OR !in_array($many_entry, $entries[$manyToOneFid['fid']])) {
                        $entries[$manyToOneFid['fid']][] = $many_entry;
                    }
                }
            }
        } else {
            $entries[$manyToOneFid['fid']][] = "";
        }
    }

    $to_return['fids'] = $fids;
    $to_return['entries'] = $entries;
    $to_return['sub_fids'] = $sub_fids;
    $to_return['sub_entries'] = $sub_entries;

    $cachedCheckForLinks[$cacheKey] = array('result'=>$to_return, 'oneToOneMetaData'=>$one_to_one, 'dataChangeCounts'=>$dataChangeCounts);

    return $to_return;
}

/**
 * Creates an export file on the server and returns a filename. Used only for blank templates for adding new entries, or update templates to get a set of existing values for updating.
 * The Export Entries button uses a different process entirely.
 *
 * @param array $headers
 * The list of column headings in use
 * @param array $cols
 * The list of handles in the $data to use to get all the data for display,
 * must be in synch with headers
 * @param array $data
 * The full dataset that is being prepped, as gathered from gatherDataset
 * @param string $fdchoice
 * Is either comma or calcs (calcs for when calcs are to be exported) - or
 * custom, in which case custdel needs to contain the delimiter
 * @param string $custdel
 * Custom delimiter, used if $fdchoice is custom
 * @param bool $template
 * A flag indicating whether we are making a template for use updating/uploading
 * data -- blank for a blank template, update for a template with data,
 * blankprofile for the userprofile form, or boolean false otherwise
 * @param int $fid
 * The form id
 */
function prepExport($headers, $cols, $data, $fdchoice, $custdel, $template, $fid) {

    global $xoopsDB, $xoopsUser;
    include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";

    if ($fdchoice == "update") { // reset headers and cols to include all data -- when creating a blank template, this reset has already happened before prepexport is called
        $fdchoice = "comma";
        $template = "update";
        if(!is_array($cols) OR count((array) $cols)==0 OR (count((array) $cols)==1 AND $cols[0] == "")) {
            unset($cols);
            $cols = array();
            $groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
            $allColList = getAllColList($fid, "", $groups);
            foreach ($allColList[$fid] as $col) {
                $cols[] = $col['ele_handle'];
            }
            unset($headers);
            $headers = getHeaders($cols);
        }
    }
    if ($fdchoice == "comma") {
        $fd = ",";
        $fxt = ".csv";
    }
    if ($fdchoice == "tab") {
        $fd = "\t";
        $fxt = ".tabDelimited";
    }
    if ($fdchoice == "custom") {
        $fd = $custdel;
        if (!$fd) { $fd = "**"; }
        $fxt = ".customDelimited";
    }
    $lineStarted = false;
    if ($template) {
        // add in other profile fields -- username, realname, e-mail, password, registration code
        if ($template == "blankprofile") {
            $csvfile = "\"" . _formulize_DE_IMPORT_USERNAME . "\"$fd\"" . _formulize_DE_IMPORT_FULLNAME . "\"$fd\"" . _formulize_DE_IMPORT_PASSWORD . "\"$fd\"" . _formulize_DE_IMPORT_EMAIL . "\"$fd\"" .  _formulize_DE_IMPORT_REGCODE . "\"";
            $lineStarted = true;
        } else {
            if ($template == "update") {
                $csvfile = "\"" . _formulize_ENTRY_ID . "\"$fd\"" . _formulize_DE_CALC_CREATOR . "\"";
                $lineStarted = true;
            } else {
                $csvfile = "\"" . _formulize_DE_CALC_CREATOR . "\"";
                $lineStarted = true;
            }
        }
    } elseif ($_POST['metachoice'] == 1) {
        // only include metadata columns if the user requested them
        $csvfile =  "\"" . _formulize_ENTRY_ID . "\"$fd\"" . _formulize_DE_CALC_CREATOR . "\"$fd\"" . _formulize_DE_CALC_CREATEDATE . "\"$fd\"" . _formulize_DE_CALC_MODIFIER . "\"$fd\"" . _formulize_DE_CALC_MODDATE . "\"";
        $lineStarted = true;
    } else {
        if (in_array("entry_id", $cols)) {
            $csvfile .= "\"" . _formulize_ENTRY_ID . "\"";
            $lineStarted = true;
        }
        if (in_array("uid", $cols) OR in_array("creation_uid", $cols)) {
            $csvfile .= $lineStarted ? $fd : "";
            $csvfile .= "\"" . _formulize_DE_CALC_CREATOR . "\"";
            $lineStarted = true;
        }
        if (in_array("proxyid", $cols) OR in_array("mod_uid", $cols)) {
            $csvfile .= $lineStarted ? $fd : "";
            $csvfile .= "\"" . _formulize_DE_CALC_MODIFIER . "\"";
            $lineStarted = true;
        }
        if (in_array("creation_date", $cols) OR in_array("creation_datetime", $cols)) {
            $csvfile .= $lineStarted ? $fd : "";
            $csvfile .= "\"" . _formulize_DE_CALC_CREATEDATE . "\"";
            $lineStarted = true;
        }
        if (in_array("mod_date", $cols) OR in_array("mod_datetime", $cols)) {
            $csvfile .= $lineStarted ? $fd : "";
            $csvfile .= "\"" . _formulize_DE_CALC_MODDATE . "\"";
            $lineStarted = true;
        }
    }

    foreach ($headers as $header) {
        // ignore the metadata columns if they are selected, since we already handle them better above. as long as the user requested that they be included
        if ($header == "" OR ($_POST['metachoice'] == 1 AND ($header == _formulize_ENTRY_ID OR $header == _formulize_DE_CALC_CREATOR OR $header == _formulize_DE_CALC_MODIFIER OR $header==_formulize_DE_CALC_CREATEDATE OR $header ==_formulize_DE_CALC_MODDATE))) {
            continue;
        }
        $header = str_replace("\"", "\"\"", $header);
        $header = "\"" . trans($header) . "\"";
        if ($lineStarted) {
            $csvfile .= $fd;
        }
        $csvfile .= $header;
        $lineStarted = true;
    }
    $csvfile .= "\r\n";

    $colcounter = 0;
    $i=0;

    $secondaryData = array();
    foreach ($data as $entry) {

        // if we have secondary row data to draw in, do that before we get to the next entry...
        $csvfile = prepExportSecondaryData($csvfile, $cols, $fd, $secondaryData);
        $secondaryData = array(); // reset the secondary data

        $ids = getEntryIds($entry, $fid);
        $id = $ids[0];
        $id_req[] = $id;

        $c_uid = getValue($entry, 'creation_uid');
        $c_name_q = q("SELECT name, uname FROM " . $xoopsDB->prefix("users") . " WHERE uid='$c_uid'");
        $c_name = $c_name_q[0]['name'] ? $c_name_q[0]['name'] : $c_name_q[0]['uname'];
        $c_date = getValue($entry, 'creation_datetime');
        $m_uid = getValue($entry, 'mod_uid');
        if ($m_uid) {
            $m_name_q = q("SELECT name, uname FROM " . $xoopsDB->prefix("users") . " WHERE uid='$m_uid'");
            $m_name = $m_name_q[0]['name'] ? $m_name_q[0]['name'] : $m_name_q[0]['uname'];
        } else {
            $m_name = $c_name;
        }
        $m_date = getValue($entry, 'mod_datetime');

        // write in metadata
        $lineStarted = false;
        // will be update only, since blank ones have no data
        if ($template) {
            $csvfile .= $id . $fd . "\"$c_name\"";
            $lineStarted = true;
        } elseif ($_POST['metachoice'] == 1) {
            $csvfile .= "\"$id\"" . $fd . "\"$c_name\"" . $fd . "\"$c_date\"" . $fd . "\"$m_name\"" . $fd . "\"$m_date\"";
            $lineStarted = true;
        }

        // write in data
        foreach ($cols as $col) {
            // ignore the metadata columns if they are selected, since we already handle them better above
            if (isMetaDataField($col) AND $_POST['metachoice'] == 1) {
                continue;
            }
            if ($col == "creation_uid" OR $col == "mod_uid" OR $col == "uid" OR $col == "proxyid") {
                $name_q = q("SELECT name, uname FROM " . $xoopsDB->prefix("users") . " WHERE uid=".intval(getValue($entry, $col)));
                $data_to_write = $name_q[0]['name'] ? quoteCellContentsForSpreadsheetExport($name_q[0]['name']) : quoteCellContentsForSpreadsheetExport($name_q[0]['uname']);
            } elseif($col == 'entry_id') {
                $data_to_write = $id;
            } elseif($col == 'creation_datetime') {
                $data_to_write = $c_date;
            } elseif($col == 'mod_datetime') {
                $data_to_write = $m_date;
            } elseif($col == 'creator_email') {
                $data_to_write = getValue($entry, $col);
						} elseif($col == 'owner_groups') {
								$data_to_write = quoteCellContentsForSpreadsheetExport(getValue($entry, $col));
            } else {
                $data_to_write = prepareCellForSpreadsheetExport($col, $entry);
            }
            if ($lineStarted) {
                $csvfile .= $fd;
            }
            $csvfile .= $data_to_write;
            $lineStarted = true;
        }
        $csvfile .= "\r\n"; // end of a line
    }

    // grab and output any secondary data for the last entry, if there was any
    $csvfile = prepExportSecondaryData($csvfile, $cols, $fd, $secondaryData);

		$form_handler = xoops_getmodulehandler('forms','formulize');
    $formObject = $form_handler->get($fid);
    if (is_object($formObject)) {
        $formTitle = "'".str_replace(array(" ", "-", "/", "'", "`", "\\", ".", "?", ",", ")", "(", "[", "]"), "_", trans(undoAllHTMLChars($formObject->getVar('title'))))."'";
    } else {
        $formTitle = "a_form";
    }

    $exfilename = _formulize_EXPORT_FILENAME_TEXT."_".$formTitle."_".date("M_j_Y_Hi").".csv";

    // open the output file for writing
    $wpath = XOOPS_ROOT_PATH. SPREADSHEET_EXPORT_FOLDER . "$exfilename";
    $csvfile = html_entity_decode($csvfile, ENT_QUOTES);
    $exportfile = fopen($wpath, "w");
    fwrite($exportfile, $csvfile);
    fclose($exportfile);

    // garbage collection. delete files older than 6 hours
    formulize_scandirAndClean(XOOPS_ROOT_PATH . SPREADSHEET_EXPORT_FOLDER, _formulize_EXPORT_FILENAME_TEXT);

    return XOOPS_URL . SPREADSHEET_EXPORT_FOLDER . "$exfilename";
}

/**
 * Processes data for exporting into a cell in a csv
 *
 * @param mixed $column the element ID or handle for the column
 * @param mixed $entry Entry data to process, a single item from a dataset array, as returned from gatherDataset.
 * @return mixed Processed cell data ready for export
 */
function prepareCellForSpreadsheetExport($column, $entry) {
    static $formDataTypes = array();
    $data_to_write = '';
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $thisColumnElement = $element_handler->get($column);
    $columnElementType = $thisColumnElement->getVar('ele_type');
    $columnFid = $thisColumnElement->getVar('id_form');
    if(!isset($formDataTypes[$columnFid])) {
        $data_handler = new formulizeDataHandler($columnFid);
        $formDataTypes[$columnFid] = $data_handler->gatherDataTypes();
    }

    // experimental, replace displayTogether with a technique for splitting contents onto other lines below...
    /*
    $raw_data = getValue($entry, $column);
    if(is_array($raw_data)) {
        $data_to_write = $raw_data[0];
        unset($raw_data[0]);
        $secondaryData[$col] = $raw_data; // NOTE: CODE WOULD HAVE TO CHANGE TO HANDLE PASSING BACK SECONDARY DATA
    } else {
        $data_to_write = $raw_data;
    }*/

    $data_to_write = strip_tags(str_replace(array('<br>','<br />'), "\n", preg_replace('#<script(.*?)>(.*?)</script>#is', '', displayTogether($entry, $column, ", "))));
    // really, we should go to the datatype of the thing that we're linking to, if the element is linked
    if(strstr($data_to_write, ',') OR
        $thisColumnElement->isLinked OR
        stristr($formDataTypes[$columnFid][$column], 'char') OR
        stristr($formDataTypes[$columnFid][$column], 'text') OR
        stristr($formDataTypes[$columnFid][$column], 'binary') OR
        strtolower($formDataTypes[$columnFid][$column]) == 'json'
    ) {
        $data_to_write = quoteCellContentsForSpreadsheetExport($data_to_write);
    }
    return $data_to_write;
}

/**
 * Wrap a value in quotes for proper inclusion in a csv file
 *
 * @param int|float|string $data_to_write The value that is being quoted
 * @return string The value properly quoted and escaped for inclusion in the csv
 */
function quoteCellContentsForSpreadsheetExport($data_to_write) {
	$exportIntroChar = getExportIntroChar();
	$data_to_write = str_replace("\r\n", "\n", $data_to_write); // convert lines
  $data_to_write = str_replace('"', '""', $data_to_write); // escape quotes
  $data_to_write = undoAllHTMLChars(str_replace("&quot;", '""', $data_to_write)); // escape quotes
  $data_to_write = '"'.$exportIntroChar. trans($data_to_write).'"'; // encapsulate string with quotes
	return $data_to_write;
}

/**
 * Determine what intro character should be used in cells when making csv files.
 * This is controlled in the Formulize preferences, and relates to getting strings and
 * numbers to be read and formatted cleanly by Excel or Google Sheets.
 *
 * @return string The intro character to use, if any
 */
function getExportIntroChar() {
	static $exportIntroChar = null;
	if($exportIntroChar === null) {
		$config_handler = xoops_gethandler('config');
		$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
		switch($formulizeConfig['exportIntroChar']) {
			case 4:
				$exportIntroChar = "";
				break;
			case 3:
				$exportIntroChar = "\t";
				break;
			case 2:
				$exportIntroChar = "'";
				break;
			case 1:
			default:
				// Google wants a ' and Excel wants a tab...assume makecsv is going to be imported into Google, and otherwise we're downloading for Excel - default preference for handling strings in csv's, so they import without being mangled. Setting for no intro char may be useful when exporting to other programs that suck in raw data.
				// Exception: if makecsv is called from the import.php popup, because we need to use it there to make a simple spreadsheet, that will probably be edited on a desktop with Excel
				$exportIntroChar = (strstr(getCurrentURL(),'makecsv') AND !strstr($_SERVER['HTTP_REFERER'], '/modules/formulize/include/import.php')) ? "'" : "\t";
		}
	}
	return $exportIntroChar;
}

/**
 * Draw in secondary data rows - Experimental!
 * Requires uncommenting experimental code in prepareCellForSpreadsheetExport
 * The idea is to show multiple values for a field in a given record, in separate rows, which defeats the purpose of the spreadsheet having rows that identify unique records, but may be more readable in some situations??
 *
 * At present, will be called and will return the csvfile string unchanged.
 *
 * @param string $csvfile - the entire string of the csv as prepared to this point
 * @param array $cols - the columns that make up the row
 * @param string $fd - the field delimiter being used in the csv
 * @param array $secondaryData - an array of the data to write keyed by column, and then in arrays of values for that column
 *
 * @return string
 */
function prepExportSecondaryData($csvfile, $cols, $fd, $secondaryData) {
    $secondaryDataKey = 1;
    while(count((array) $secondaryData)>0) {
        $lineStarted = false;
        if($_POST['metachoice'] == 1) { // not sure about this...interaction of selected/visible metadata columns plus request to include metadata columns might mess things up here.
            $csvfile .= $fd . $fd . $fd . $fd;
            $lineStarted = true;
        }
        foreach($cols as $col) {
            if($lineStarted) {
                $csvfile .= $fd;
            }
            if(isset($secondaryData[$col])) {
                $data_to_write = $secondaryData[$col][$secondaryDataKey];
                $data_to_write = str_replace("&quot;", "\"\"", $data_to_write);
                $data_to_write = "\"" . trans($data_to_write) . "\"";
                $data_to_write = str_replace("\r\n", "\n", $data_to_write);
                $csvfile .= $data_to_write;
                if(!isset($secondaryData[$col][$secondaryDataKey+1])) {
                    unset($secondaryData[$col]);
                }
            }
            $lineStarted = true;
        }
        $csvfile .= "\r\n"; // end of a line
        $secondaryDataKey++;
    }
    return $csvfile;
}

/**
 * Get metadata for an entry
 *
 * Returns metadata summarizing details about an entry including creation and
 * update information. Provides readable names, not user ids.
 *
 * Use the data handler getEntryMeta method to get raw data including user ids.
 *
 * useOldCode is used to trigger the pre-3.0 logic only when the patching process
 * is taking place.  After that, new process should kick in since new data structure is available.
 * All data used to be in one table for all forms!! :(
 *
 * @param int $entry_id The entry ID
 * @param object $member_handler Member handler object (optional)
 * @param string $fid Form ID (NOT optional)
 * @param bool $useOldCode Flag to use legacy code path (optional, defaults to false)
 * @return array Metadata about the entry, with keys 'created', 'last_update', 'created_by', 'last_update_by'. Returns readable names, not user id numbers.
 */
function getMetaData($entry_id, $member_handler=null, $fid="", $useOldCode=false) {
    if (!$member_handler) {
        $member_handler =& xoops_gethandler('member');
    }

    if ($useOldCode) {
        global $xoopsDB;
        $meta = q("SELECT uid, date FROM " . $xoopsDB->prefix("formulize_form") . " WHERE id_req = $entry_id AND date > 0 ORDER BY date DESC LIMIT 0,1");
        $meta_proxyid = q("SELECT proxyid FROM " . $xoopsDB->prefix("formulize_form") . " WHERE id_req = $entry_id AND proxyid != uid ORDER BY date DESC LIMIT 0,1");
        $meta_creation_date = q("SELECT creation_date FROM " . $xoopsDB->prefix("formulize_form") . " WHERE id_req = $entry_id AND creation_date > 0 ORDER BY creation_date ASC LIMIT 0,1");
        $meta_to_return['last_update'] = $meta[0]['date'];
        if ($meta_creation_date[0]['creation_date']) {
            $meta_to_return['created'] = $meta_creation_date[0]['creation_date'];
        } else {
            $meta_to_return['created'] = "???";
        }
        $user = $member_handler->getUser($meta[0]['uid']);
        $meta_to_return['created_by_uid'] = $meta[0]['uid'];
        if ($user) {
            if (!$create_name = $user->getVar('name')) {
                $create_name = $user->getVar('uname');
            }
            $meta_to_return['created_by'] = $create_name;
        } else {
            $meta_to_return['created_by'] = _FORM_ANON_USER;
        }
        if ($meta_proxyid[0]['proxyid']) {
            $proxy = $member_handler->getUser($meta_proxyid[0]['proxyid']);
            $meta_to_return['last_update_by_uid'] = $meta_proxyid[0]['proxyid'];
            if ($proxy) {
                if (!$proxy_name = $proxy->getVar('name')) {
                    $proxy_name = $proxy->getVar('uname');
                }
                $meta_to_return['last_update_by'] = $proxy_name;
            } else {
                $meta_to_return['last_update_by'] = _FORM_ANON_USER;
            }
        } else {
            $meta_to_return['last_update_by'] = $meta_to_return['created_by'];
            $meta_to_return['last_update_by_uid'] = $meta_to_return['created_by_uid'];
        }
        return $meta_to_return;
    } elseif ($fid) {
        // use new class in all cases, except where we're specifically asking for old logic, which is only necessary during the initial patching process for 3.0
        $data_handler = new formulizeDataHandler($fid);
        $meta_to_return = array();
        list($meta_to_return['created'], $meta_to_return['last_update'], $meta_to_return['created_by_uid'], $meta_to_return['last_update_by_uid']) = $data_handler->getEntryMeta($entry_id);
        if ($meta_to_return['created'] == 0) { // not sure if the new date format will ever evaluate to 0, but just in case
            $meta_to_return['created'] = "???";
        }
        if ($creator = $member_handler->getUser($meta_to_return['created_by_uid'])) {
            $meta_to_return['created_by'] = $creator->getVar('name') ? $creator->getVar('name') : $creator->getVar('uname');
        } else {
            $meta_to_return['created_by'] = _FORM_ANON_USER;
        }
        if ($modder = $member_handler->getUser($meta_to_return['last_update_by_uid'])) {
            $meta_to_return['last_update_by'] = $modder->getVar('name') ? $modder->getVar('name') : $modder->getVar('uname');
        } else {
            $meta_to_return['last_update_by'] = _FORM_ANON_USER;
        }
        return $meta_to_return;
    } else {
        exit("Error: must use a form id when retrieving metadata.");
    }
}

/**
 * Work out who a permission question is being asked about.
 *
 * Everything that asks "may this person see this" needs both a user id and a set of group
 * ids, and the two have to describe the same person. Deriving them separately is how they
 * come apart: a uid read from $xoopsUser next to a group list handed in by a caller agree
 * only as long as every entry point remembers to assign $xoopsUser before it calls, which
 * is an assumption made far away from the code relying on it. Resolve the person once, here,
 * and read both off the object.
 *
 * @param int|object|null $userIdOrObject A user object, a user id, or null for the current user
 * @return object|null The user, or null for the anonymous user
 */
function formulize_resolveUserObject($userIdOrObject = null) {
	if (is_object($userIdOrObject)) {
		return is_a($userIdOrObject, 'icms_member_user_Object') ? $userIdOrObject : null;
	}
	if ($userIdOrObject) {
		$member_handler = xoops_gethandler('member');
		return ($userObject = $member_handler->getUser($userIdOrObject)) ? $userObject : null;
	}
	global $xoopsUser;
	return $xoopsUser ? $xoopsUser : null;
}

/**
 * The groups a resolved user belongs to, or the anonymous group for no user.
 *
 * getGroups() holds its answer on the user object after the first call, so asking wherever
 * the groups are needed costs nothing and keeps them tied to the user they came from.
 *
 * @param object|null $userObject From formulize_resolveUserObject
 * @return array The group ids
 */
function formulize_userGroups($userObject) {
	return is_object($userObject) ? $userObject->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
}

/**
 * May this user see the private elements of a given form?
 *
 * Asked per form rather than once per request, because a relationship reaches forms this
 * user can hold different permissions on, and the answer for the form at the centre of the
 * query says nothing about the ones connected to it.
 *
 * Cached per form and set of groups, since every form in a relationship asks the same
 * question and the answer cannot change within a request.
 *
 * @param int $fid The form whose private elements are in question
 * @param array $groups The group ids to check for
 * @return bool
 */
function formulize_userCanViewPrivateElements($fid, $groups) {
	static $cachedChecks = array();
	$fid = intval($fid);
	$cacheKey = $fid.'/'.implode(',', (array) $groups);
	if (!isset($cachedChecks[$cacheKey])) {
		$gperm_handler = xoops_gethandler('groupperm');
		$cachedChecks[$cacheKey] = $gperm_handler->checkRight("view_private_elements", $fid, $groups, getFormulizeModId()) ? true : false;
	}
	return $cachedChecks[$cacheKey];
}

/**
 * Get all the elements form, and optionally related forms in a relationship.
 * By default, does not include text for display elements.
 *
 * @param int $fid The form id we're getting elements for
 * @param string $frid Optional. The relationship if any that we should use to include related forms
 * @param array $groups Optional. An array of group ids used to limit which elements are included, based on their display settings. If not specified, the display settings for the element are not taken into account. This narrows the elements only; it is not who the permission checks are about, which is $userIdOrObject.
 * @param bool $includeTextForDisplay Optional. Defaults to false, so 'text for display' elements are not included
 * @param int|object $userIdOrObject Optional. The user whose permissions decide which forms and which private elements are reachable. Defaults to the current user.
 * @return array And array keyed for form id, where each value is the raw results from a function q query of the DB, ie: two dimensioned array, first dimension is a counter for the records returned, second dimension is the name of the db field returned, in this case the db fields are ele_id and ele_caption, ele_colhead, and ele_handle
 */
function getAllColList($fid, $frid=0, $groups=null, $includeTextForDisplay=false, $userIdOrObject=null) {
    $gperm_handler = xoops_gethandler('groupperm');
    // Who is asking. Both halves of every permission question below come off this one object,
    // rather than a uid from $xoopsUser sitting next to a group list that arrived separately.
    $userObject = formulize_resolveUserObject($userIdOrObject);
    $actorGroups = formulize_userGroups($userObject);
    $uid = is_object($userObject) ? $userObject->getVar('uid') : 0;
    $mid = getFormulizeModId();
		$fid = intval($fid);
		$frid = intval($frid);

    if (!$frid AND !$fid) {
      throw new Exception("List of columns requested without specifying a form nor a relationship.");
    }

    // $groups narrows the elements to the ones displayed to those groups, and nothing else.
    // It is a question about the elements, not about the person: passing none asks for every
    // element whatever its display settings say, which is what the admin filter UIs want. The
    // permission questions further down are asked about the user, never about this list, so a
    // caller cannot widen what they are allowed to see by handing in a longer set of groups.
    $gq = "";
    if (is_array($groups)) {
			$gq = "AND (ele_display='1'";
			foreach ($groups as $thisgroup) {
				$gq .= " OR ele_display LIKE '%,".intval($thisgroup).",%'";
			}
			$gq .= ")";
    }

		$incbreaks = "";
    if (!$includeTextForDisplay) {
        $incbreaks = "AND (ele_type != 'fullWidthContent' AND ele_type != 'captionedContent')";
    }

    // generate the $allcols list
		// do the passed in fid first, append rest of relationship after if necessary
		$cols = addToColsList(array(), $fid, $uid, $actorGroups, $mid, $gperm_handler, $gq, $incbreaks);
    if ($frid) {
        $fids[0] = $fid;
        $check_results = checkForLinks($frid, $fids, $fid, "");
        $fids = $check_results['fids'];
        $sub_fids = $check_results['sub_fids'];
        foreach ($fids as $this_fid) {
						if($this_fid != $fid) {
							$cols = addToColsList($cols, $this_fid, $uid, $actorGroups, $mid, $gperm_handler, $gq, $incbreaks);
						}
        }
        foreach ($sub_fids as $this_fid) {
					if($this_fid != $fid) {
						$cols = addToColsList($cols, $this_fid, $uid, $actorGroups, $mid, $gperm_handler, $gq, $incbreaks);
					}
        }
    }
    return $cols;
}

/**
 * Get the element properties for a form, direct from the database.
 * Only used by the getAllColList function.
 *
 * @param array $cols An array of columns that we are gathering and going to append to
 * @param int $fid The form id for which we are getting the columns
 * @param int $uid The user id for which we should check permission to access the form (probably the current user)
 * @param array $groups An array of group ids which should be used to check permission to access the form (probably the current user's groups)
 * @param int $mid The module id for the formulize module
 * @param object $gperm_handler The group permission handler object
 * @param string $gq The group query string for filtering elements based on element display settings (ie: which groups the elements are displayed to)
 * @param string $incbreaks The query string for including or excluding certain element types
 *
 * @return array The updated $cols array with the columns for the form added in, if the user has permission to access the form. The columns are the raw results from a function q query of the DB, ie: two dimensioned array, first dimension is a counter for the records returned, second dimension is the name of the db field returned, in this case the db fields are ele_id and ele_caption, ele_colhead, and ele_handle
 */
function addToColsList($cols, $fid, $uid, $groups, $mid, $gperm_handler, $gq, $incbreaks) {
	if(!is_array($cols)) { return array(); }
	if (security_check($fid, "", $uid, "", $groups, $mid, $gperm_handler)) {
		global $xoopsDB;
		$pq = formulize_userCanViewPrivateElements($fid, $groups) ? "" : "AND ele_private=0";
		$formHandler = xoops_getmodulehandler('forms','formulize');
		$formObject = $formHandler->get($fid, true); // with the elements shown to no one. $gq leaves them out when the list is limited to what certain groups are shown
		$c = q("SELECT ele_id, ele_caption, ele_colhead, ele_handle FROM " . $xoopsDB->prefix("formulize") . " WHERE id_form='$fid' $gq $pq $incbreaks AND ele_id IN (".implode(",", $formObject->getVar('elementsWithData')).") ORDER BY ele_order");
		$cols[$fid] = $c;
	}
	return $cols;
}

/**
 * Get the handles of any password elements on a form.
 *
 * A password element is never a column, for anyone. Its value is not searchable, it is not
 * readable, and the element means nothing except as a form widget, where its owner sets
 * their own password. So it is excluded wherever columns are offered or accepted, whether it
 * reached the list through getAllColList (on an ad hoc users table form, where it does have
 * a real column) or through getUserAccountColList.
 *
 * @param int|object $formIdOrObject The form to read
 * @return array The handles to exclude
 */
function getUserAccountPasswordHandles($formIdOrObject) {
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$formObject = (is_object($formIdOrObject) AND is_a($formIdOrObject, 'formulizeForm')) ? $formIdOrObject : $form_handler->get($formIdOrObject);
	if (!is_object($formObject)) {
		throw new Exception('Invalid form object or ID');
	}
	return $formObject->getVar('userAccountPasswordHandles');
}

/**
 * Get the user account elements of a form that the given user may use as a column.
 *
 * getAllColList cannot report these. It only returns elements listed in the form's
 * elementsWithData, and a user account element has hasData false, because its value lives
 * in the users table rather than in a column of the form's own data table. They are real
 * elements all the same: they can be sorted on, searched on, and displayed in a list, so
 * anything working out which columns a user may use has to add them back.
 *
 * Two rules are applied on top of the element's own display groups:
 *
 * A password element is never a column. Its value is not searchable and not readable, and
 * the element only means anything as a form widget, where its owner sets their own password.
 *
 * A private element is a column only for a user with view_private_elements on the form,
 * which is the same test getAllColList applies to the elements it does return.
 *
 * @param int|object $formIdOrObject The form to read the user account elements of
 * @param int|object $userIdOrObject Optional. The user this is being asked about. Defaults to the current user.
 * @return array Rows in the same shape getAllColList returns: ele_id, ele_caption, ele_colhead, ele_handle, in element order
 */
function getUserAccountColList($formIdOrObject, $userIdOrObject = 0) {
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$formObject = (is_object($formIdOrObject) AND is_a($formIdOrObject, 'formulizeForm')) ? $formIdOrObject : $form_handler->get($formIdOrObject);
	if (!is_object($formObject)) {
		throw new Exception('Invalid form object or ID');
	}
	$userAccountElementIds = $formObject->getVar('userAccountElements');
	if (!is_array($userAccountElementIds) OR count($userAccountElementIds) == 0) {
		return array();
	}
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$elementCaptions = $formObject->getVar('elementCaptions');
	$elementColheads = $formObject->getVar('elementColheads');
	$elementHandles = $formObject->getVar('elementHandles');
	$passwordHandles = $formObject->getVar('userAccountPasswordHandles');
	$cols = array();

	// strip out elements not in the form object and also password elements
	foreach ($userAccountElementIds as $i=>$eleId) {
		if (!isset($elementHandles[$eleId]) OR in_array($elementHandles[$eleId], $passwordHandles)) {
			unset($userAccountElementIds[$i]);
			continue;
		}
	}

	if(!empty($userAccountElementIds)) {

		$userObject = formulize_resolveUserObject($userIdOrObject);
		$viewPrivateElements = formulize_userCanViewPrivateElements($formObject->getVar('fid'), formulize_userGroups($userObject));

		// gather all element objects at once for efficiency
		if($elementObjects = $element_handler->getObjects(new Criteria('ele_id', "(".implode(',', array_filter($userAccountElementIds, 'is_numeric')).")", 'IN'), id_as_key: true)) {
			// prepare all the data and return
			foreach ($elementObjects as $elementId=>$elementObject) {
				if (!isset($elementObject) OR !is_object($elementObject) OR ($elementObject->getVar('ele_private') AND !$viewPrivateElements)) {
					continue;
				}
				if (!$element_handler->isElementVisibleForUser($elementObject, $userObject)) {
					continue;
				}
				$cols[] = array(
					'ele_id' => $elementId,
					'ele_caption' => isset($elementCaptions[$elementId]) ? $elementCaptions[$elementId] : '',
					'ele_colhead' => isset($elementColheads[$elementId]) ? $elementColheads[$elementId] : '',
					'ele_handle' => $elementHandles[$elementId]
				);
			}
		}
	}
	return $cols;
}

/**
 * Get every column handle this user may use on a form, or on a relationship of forms.
 *
 * The complete answer to "may this user work with this column", which getAllColList alone
 * is not, in three parts: the metadata fields, which are always available; the elements
 * getAllColList reports, which are the ones with a column in the form's own data table; and
 * the user account elements, which getUserAccountColList adds back per form.
 *
 * The user account pass walks the forms getAllColList returned rather than the forms in the
 * relationship, so a form this user cannot see contributes nothing here either.
 *
 * Use this wherever a set of column handles has to be vetted. Use getAllColList directly
 * only when the element rows themselves are needed rather than a yes or no on each handle.
 *
 * @param int $fid The main form id
 * @param int|string $frid Optional. The relationship to include connected forms from
 * @param int|object $userIdOrObject Optional. The user this is being asked about. Defaults to the current user.
 * @return array Keys are the permitted handles, values are true
 */
function getAllAllowedColHandles($fid, $frid = 0, $userIdOrObject = null) {

	$allowed = array();

	foreach (formulizeDataHandler::getMetadataFields() as $metadataField) {
		$allowed[$metadataField] = true;
	}

	// one user, asked for once. The groups are only here to narrow the elements to the ones
	// displayed to this user; getAllColList asks its permission questions about the user.
	$userObject = formulize_resolveUserObject($userIdOrObject);
	$cols = getAllColList($fid, $frid, formulize_userGroups($userObject), false, $userObject);
	foreach ($cols as $thisFormCols) {
		if (!is_array($thisFormCols)) {
			continue;
		}
		foreach ($thisFormCols as $col) {
			$allowed[$col['ele_handle']] = true;
		}
	}

	// getUserAccountColList works out the private element permission per form, exactly the way
	// addToColsList now does for the elements getAllColList returned
	foreach (array_keys($cols) as $thisFid) {
		foreach (getUserAccountColList($thisFid, $userObject) as $col) {
			$allowed[$col['ele_handle']] = true;
		}
		// removed last, because on an ad hoc users table form a password element has a real
		// column and so came back from getAllColList along with everything else
		foreach (getUserAccountPasswordHandles($thisFid) as $passwordHandle) {
			unset($allowed[$passwordHandle]);
		}
	}

	return $allowed;
}

/**
 * Get the readable text for an element. Used in generating calculation results.
 *
 * @param int|string $elementIdOrMetadataHandle The element id or metadata handle for which to get the text. Can be an element id number, or one of the following strings: entry_id, creation_uid, mod_uid, creation_datetime, mod_datetime, creator_email, owner_groups
 * @param bool $forceColhead Whether to force the use of the column heading if available, instead of the caption. Default true, which means that if a column heading is available, it will be used. If false, then the caption will be used even if a column heading is available.
 * @return string The column heading, or caption, or "Could not identify the column name" if an invalid element id or metadata handle was passed in.
 */
function getCalcHandleText($elementIdOrMetadataHandle, $forceColhead=true) {
    global $xoopsDB;
    if ($elementIdOrMetadataHandle == "entry_id") {
        return _formulize_ENTRY_ID;
    } elseif ($elementIdOrMetadataHandle == "creation_uid") {
        return _formulize_DE_CALC_CREATOR;
    } elseif ($elementIdOrMetadataHandle == "mod_uid") {
        return _formulize_DE_CALC_MODIFIER;
    } elseif ($elementIdOrMetadataHandle == "creation_datetime") {
        return _formulize_DE_CALC_CREATEDATE;
    } elseif ($elementIdOrMetadataHandle == "mod_datetime") {
        return _formulize_DE_CALC_MODDATE;
    } elseif ($elementIdOrMetadataHandle == "creator_email") {
        return _formulize_DE_CALC_CREATOR_EMAIL;
		} elseif ($elementIdOrMetadataHandle == "owner_groups") {
        return _formulize_DE_CALC_OWNERGROUPS;
    } elseif (is_numeric($elementIdOrMetadataHandle)) {
        $caption = q("SELECT ele_caption, ele_colhead FROM " . $xoopsDB->prefix("formulize"). " WHERE ele_id = ".intval($elementIdOrMetadataHandle));
        if ($forceColhead AND $caption[0]['ele_colhead'] != "") {
            return $caption[0]['ele_colhead'];
        } else {
            return $caption[0]['ele_caption'];
        }
    } else { // something strange has happened
        return "Could not identify the column name";
    }
}

/**
 * Creates a scope variable, suitable for passing to the gatherDataset function
 * Limits the scope created based on the permissions of the user. Requesting 'all' scope on a user without permission to see all entries in the form, results in the highest level of scope the user is permitted on the form.
 * @param string|int $currentView - Can be one of the strings: mine, group, or all, signifying "the user's entries," or "their group's entries," or "all entries." Can be a comma separated list of group ids instead, or a single group id, to declare a specific scope based on that particular set of groups. If you pass specific group ids, they will be used as is. If you want specific group ids to be limited to the groups the user is a member of, put the string 'onlymembergroups' as the first item in the comma separated list.
 * @param object|int $userIdOrObject - The user id or the user object, representing the user for whom the scope is being created. This user's permissions on the form will be taken into account when building the scope. If an invalid user id or object is passed, then the anonymous user, user 0, is assumed.
 * @param int $fid - The id number of the form for which the scope is being built
 * @param boolean $currentViewCanExpand - A flag used internally to allow for a scope that is beyond the user's permissions. Used when saved views publish data to a group of users, which those users would not normally see.
 * @return array Returns an array with two values in it. Key zero is the scope which will be an array of group ids or arbitrary SQL to append to a database query, or an empty string if the user has global scope. Key one is the value of currentView, which may have changed if 'group' or 'all' was specified and the user did not have that level of permission.
 */
function buildScope($currentView, $userIdOrObject, $fid, $currentViewCanExpand = false) {

    $gperm_handler = xoops_gethandler('groupperm');
    $mid = getFormulizeModId();
		if(!is_object($userIdOrObject) OR (!is_a($userIdOrObject, 'xoopsUser') AND !is_a($userIdOrObject, 'icms_member_user_Object'))) {
			$member_handler = xoops_gethandler('member');
			$userIdOrObject = $member_handler->getUser(intval($userIdOrObject));
		}
		if(is_object($userIdOrObject) AND (is_a($userIdOrObject, 'xoopsUser') OR is_a($userIdOrObject, 'icms_member_user_Object'))) {
			$groups = $userIdOrObject->getGroups();
			$uid = $userIdOrObject->getVar('uid');
		} else {
      $groups = array(XOOPS_GROUP_ANONYMOUS);
			$uid = 0;
    }

    $scope = "";
    if ($currentView == "blank") { // send an invalid scope
        $scope = "uid=\"blankscope\"";
    } elseif (strstr($currentView, ",")) { // advanced scope, or oldscope
        $grouplist = explode("," , trim($currentView, ","));
        if ($grouplist[0] == "onlymembergroups") { // first key may be a special flag to cause the scope to be handled differently
            global $xoopsUser;
            $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
            unset($grouplist[0]);
            $grouplist = array_intersect($groups, $grouplist);
        }
        // safeguard against empty or invalid grouplists
        if (count((array) $grouplist)==0) {
            $all_users[] = "";
            $scope = makeUidFilter($all_users);
        } else {
            $scope = $grouplist;
        }
    } elseif ($currentView == "all") {
        if ($hasGlobalScope = $gperm_handler->checkRight("view_globalscope", $fid, $groups, $mid) OR $currentViewCanExpand) {
            $scope = "";
        } elseif ($hasGroupScope = $gperm_handler->checkRight("view_groupscope", $fid, $groups, $mid)) {
            $currentView = "group";
        } else {
            $currentView = "mine";
        }
    }

    // do this second last, just in case currentview =all was passed in but not valid and defaulted back to group
    if ($currentView == "group") {

        if (!$hasGroupScope = $gperm_handler->checkRight("view_groupscope", $fid, $groups, $mid) AND !$currentViewCanExpand) {
            $currentView = "mine";
        } else {
            $formulize_permHandler = new formulizePermHandler($fid);
            $scopeGroups = $formulize_permHandler->getGroupScopeGroupIds($groups);
            if ($scopeGroups === false) {
                $groupsWithAccess = $gperm_handler->getGroupIds("view_form", $fid, $mid);
                $scopeGroups = array_intersect($groupsWithAccess, $groups);
            }
            // safeguard against empty or invalid grouplists
            if (count((array) $scopeGroups)==0) {
                $all_users[] = $uid;
                $scope = makeUidFilter($all_users);
            } else {
                $scope = $scopeGroups;
            }
        }
    }

    // catch all. if it's "mine" or an old view, or there's no scope yet defined, then treat it as just the user's own entries
    if ($currentView == "mine" OR substr($currentView, 0, 4) == "old_" OR ($scope == "" AND $currentView != "all")) {
        $all_users[] = $uid;
        $scope = makeUidFilter($all_users);
    }
    return array($scope, $currentView);
}

/**
 * Strip out language tags and inactive languages from a string.
 * Depends on the easiestml function, if available. If not, just return the string.
 *
 * Language tags look like this: [en]Hello[/en][fr]Bonjour[/fr]
 *
 * @param string $string The string being translated.
 * @param string|null $lang Optional. If present, sets the language we want the string to use. If not present, the current active language will be used.
 * @return string The original string with all language text and tags removed, other than the active language, or the passed in $lang if there was one.
 */
function trans($string, $lang = null) {
	if (is_string($string) AND !is_numeric($string) AND function_exists('easiestml')) {
		global $easiestml_lang;
		$easiestml_lang = isset($_GET['lang']) ? $_GET['lang'] : $easiestml_lang;   // this is required when linked with a Drupal install
		$original_easiestml_lang = $easiestml_lang;
		$easiestml_lang = $lang ? $lang : $easiestml_lang;
		$string = easiestml($string);
		$easiestml_lang = $original_easiestml_lang;
	}
	return $string;
}

/**
 * Get the values a new entry starts with, when the request says where they come from. The form shows them in place of the elements'
 * defaults (see getEntryValues()), conditional elements go by them, and any for elements that aren't on the form are saved with the
 * entry anyway (see readelements.php).
 *
 * The request says where they come from, in $_POST['formulize_startingValues']:
 *   source - 'element', for a new value typed in a linked autocomplete that's set to have users fill in the whole entry for it (see
 *            autocomplete.js), or 'map', for an entry added where someone clicked a map screen (see mapscreen.js)
 *   id - the id of the autocomplete element, or of the map screen
 * and what that source needs, which formulize_startingValuesFromElement() and formulize_mapScreenStartingValues() describe.
 *
 * The drawer sends these with each load of the form until the entry is saved (see openNewEntry() in drawer.js), and the form carries them
 * to the request that saves it (see formulize_startingValuesHiddenFields()). Only the directions come from the browser. The values are
 * worked out from the element's or the map screen's settings, and only for someone who may make the entry.
 *
 * @param int $fid The form that the new entry is in
 * @return array The values, ready for the database, with element handles as the keys. Empty if the request isn't for a new entry like this in this form.
 */
function formulize_startingValuesForNewEntry($fid) {
	static $cachedValues = array();
	$request = (isset($_POST['formulize_startingValues']) AND is_array($_POST['formulize_startingValues'])) ? $_POST['formulize_startingValues'] : array();
	if(empty($request['source']) OR empty($request['id'])) {
		return array();
	}
	$fid = intval($fid);
	if(!isset($cachedValues[$fid])) {
		$cachedValues[$fid] = array();
		if($request['source'] === 'element') {
			$cachedValues[$fid] = formulize_startingValuesFromElement($fid, $request);
		} elseif($request['source'] === 'map') {
			$cachedValues[$fid] = formulize_mapScreenStartingValues($fid, $request);
		}
	}
	return $cachedValues[$fid];
}

/**
 * The values a new entry starts with, when a user is filling in the whole entry for a new value in a linked autocomplete: what they typed in
 * the autocomplete box, and any values that the element's mapping settings give the new entry. See formulize_startingValuesForNewEntry().
 *
 * @param int $fid The form that the new entry is in
 * @param array $request What the request says, from $_POST['formulize_startingValues']:
 *   id - the id of the autocomplete element
 *   entry - the entry that the autocomplete is in, or 'new'
 *   text - what the user typed
 *   fields - the values of the elements the mapping settings use, as they were on the page, by the names of the form fields
 * @return array The values, ready for the database, with element handles as the keys. Empty if the element's new entries aren't made in this
 *   form, or the user can't see the entry the autocomplete is in.
 */
function formulize_startingValuesFromElement($fid, $request) {
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$elementObject = $element_handler->get(intval($request['id']));
	$entryId = (isset($request['entry']) AND intval($request['entry']) > 0) ? intval($request['entry']) : 'new';
	if(!$elementObject OR !$elementObject->isLinked OR !security_check($elementObject->getVar('id_form'), $entryId)) {
		return array();
	}
	$typeHandler = xoops_getmodulehandler($elementObject->getVar('ele_type').'Element', 'formulize');
	if(!method_exists($typeHandler, 'getNewEntryFormSettings')
		OR !$newEntryForm = $typeHandler->getNewEntryFormSettings($elementObject, $entryId)
		OR $newEntryForm['fid'] != $fid) {
		return array();
	}
	$submittedFields = (isset($request['fields']) AND is_array($request['fields'])) ? $request['fields'] : array();
	$text = (isset($request['text']) AND is_scalar($request['text'])) ? (string) $request['text'] : '';
	return $typeHandler->getStartingValuesForNewEntry($elementObject, $entryId, $text, $submittedFields);
}

/**
 * The hidden fields that carry what formulize_startingValuesForNewEntry() needs, from the form for a new entry to the request that saves it
 * @return array XoopsFormHidden elements to add to the form, which escape their names and values
 */
function formulize_startingValuesHiddenFields() {
	$fields = array();
	$addFields = function($name, $value) use (&$addFields, &$fields) {
		if(is_array($value)) {
			foreach($value as $key => $innerValue) {
				$addFields($name.'['.$key.']', $innerValue);
			}
		} else {
			$fields[] = new XoopsFormHidden($name, (string) $value);
		}
	};
	if(isset($_POST['formulize_startingValues']) AND is_array($_POST['formulize_startingValues'])) {
		$addFields('formulize_startingValues', $_POST['formulize_startingValues']);
	}
	return $fields;
}

/**
 * Says whether a submitted value has the newvalue: token in front of it, which marks what someone typed into
 * an autocomplete that allows new values. formulize_quickselect.php puts it there. prepDataForWrite() turns
 * such a value into an entry in the linked form, or a new option in the element, so it must only see one
 * when the entry is being saved.
 *
 * @param mixed $value One value submitted for an element. Only a string can have the token.
 * @return bool True if the value has the token
 */
function formulize_hasNewValueToken($value) {
	return is_string($value) AND substr($value, 0, 9) === 'newvalue:';
}

/**
 * Takes values from a form submission, and prepares them for insertion into the database.
 * Relies on the prepareDataForSaving method of each element type handler class.
 *
 * Some form elements submit values that are different from what should be saved, such as lists that submit the ordinal posiiton of the value chosen, etc
 *
 * @param int|string|object $elementIdentifier The element id, handle, or object for the element for which data is being prepared.
 * @param mixed $value The value submitted from the form to be prepared for saving.
 * @param int|string|null $entry_id The entry id which the value belongs to, or 'new' if the entry is a new entry, or null if something else (like a blank subform default record)
 * @param int|null $subformBlankCounter For prepareing subform blank values, this is the instance of the blank subform entry we are saving. Multiple blank subform values can be saved on a given pageload and the counter differentiates the set of data belonging to each one prior to them being saved and getting an entry id of their own.
 * @return mixed The prepared value, ready to be inserted into the database, or false if the element identifier was invalid. The type of the returned value will depend on the element type and the prepareDataForSaving method for that element type.
 * @formulizeElement $elementIdentifier one
 */
function prepDataForWrite($elementIdentifier, $value, $entry_id=null, $subformBlankCounter=null) {

    if(!$element = _getElementObject($elementIdentifier)) {
			return false;
    }

    $cacheKey = serialize(func_get_args());
    static $cachedPreppedValues = array();
    if(isset($cachedPreppedValues[$cacheKey])) {
      return $cachedPreppedValues[$cacheKey];
    }

    $ele_type = $element->getVar('ele_type');
		$customTypeHandler = xoops_getmodulehandler($ele_type."Element", 'formulize');
		$value = $customTypeHandler->prepareDataForSaving($value, $element, $entry_id, $subformBlankCounter);

    $cachedPreppedValues[$cacheKey] = $value;

    return $value;
}

/**
 * Returns the id of the source form for a linked element, and the handle of the source element in that form.
 * Returns false if the element is not a linked element.
 *
 * @param int|string|object $elementIdentifier The element id, handle, or object for the element
 * @return array|false Returns false if the element is not linked to another for source options
 */
function getLinkedOptionsSourceForm($elementIdentifier) {
  if(!$element = _getElementObject($elementIdentifier)) {
		return false;
	}
	if($element->isLinked) {
		$ele_value = $element->getVar('ele_value');
		$linkProperties = formulize_linkedSourceParts($ele_value[2]);
		return array($linkProperties[0], $linkProperties[1]); // id of the source form for the element's options
	}
  return false;
}


/**
 * This function takes a literal text value (usually typed in by a user) and converts it to a value that is valid for the database, either for storing later or for using in a query to compare with DB values.
 * Serves two purposes at once, could/should be split up.
 * 1. takes curly bracket references and figures them out
 * 2. takes text supplied by user and compares it to valid options for elements and returns the actual DB value to use in a search, if different
 * There is usually no overlap in these use cases, but there are exotic situations where a user might supply a { } reference?
 * It's possible there is no overlap at all, but extensive testing would be required to rule it out.
 * If partialMatch is true, code that called this MUST be prepared for the possibility of an array being returned!!
 * @param int|string|object $elementObjectOrIdentifier This is either an element ID number, element handle, or element object of the element for which the text value is being prepared
 * @param string $value The text value that is being prepared
 * @param int $curlyBracketEntryId Optional. The entry ID in which any { } element references should be resolved
 * @param int $userComparisonId Optional. The user ID of a user that should be returned if the text value == {USER}, if the curlyBracketEntryId is not 'new'. If the curlyBracketEntryId is 'new' then the current user's ID will be used.
 * @param bool $partialMatch Optional. If true, then the value will be checked in the method call for multiple matches and an array could be returned.
 * @return string|array|bool The prepared value compatible with data in the databse, or the false if the elementObjectOrIdentifier is not valid, or the search term is deemed invalid by the method call (matches nothing in the DB). Can be an array of values if partialMatch is true, or multiple linked source entries match a single search term.
 */
function prepareLiteralTextForDB($elementObjectOrIdentifier, $value, $curlyBracketEntryId = null, $userComparisonId = null, $partialMatch = false) {

		if(!$elementObject = _getElementObject($elementObjectOrIdentifier)) {
			return false;
		}

    static $cachedLiteralTexts = array();
    $cacheKey = serialize(func_get_args());
    if(isset($cachedLiteralTexts[$cacheKey])) {
        return $cachedLiteralTexts[$cacheKey];
    }

    global $xoopsUser;
    if ($userComparisonId === "") {
      $userComparisonId = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
    }
    $ele_type = $elementObject->getVar('ele_type');

		$value = parseUserAndToday($value, $elementObject);

		// convert { } terms to their actual values
		// THIS IS AN INDEPENDENT OPERATION AND COULD/SHOULD BE MOVED TO ANOTHER FUNCTION?
		// BUT PARSEUSERANDTODAY DOES RUN FIRST, SO A DEPENDANCY? UGH.
		// curlyBracketEntryId having a value, plus the $value having { }, will cause the method call below to be skipped
		// since this block returns something in all cases once it is begun
    if($curlyBracketEntryId AND substr($value,0,1) == "{" AND substr($value,-1)=="}") {
			$elementHandler = xoops_getmodulehandler('elements', 'formulize');
			$sourceHandle = substr($value, 1, -1); // remove brackets, gives us the handle
			if($sourceElementObject = $elementHandler->get($sourceHandle)) {
				if($curlyBracketEntryId != 'new') {
					// get the value of the handle in this entry
					$dataHandler = new formulizeDataHandler($sourceElementObject->getVar('id_form'));
					$value = $dataHandler->getElementValueInEntry($curlyBracketEntryId, $sourceHandle);
					if($value !== false) {
						$cachedLiteralTexts[$cacheKey] = $value;
						return $value;
					}
				} elseif(isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'][substr($value, 1, -1)])) {
					$cachedLiteralTexts[$cacheKey] = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'][substr($value, 1, -1)];
					return $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'][substr($value, 1, -1)];
				}
			} else {
				// source handle is an invalid reference, return false
				$cachedLiteralTexts[$cacheKey] = false;
				return false;
			}
    }

		// handle generic checks for matches with linked elements, or in UI text for non linked elements
		$ele_value = $elementObject->getVar('ele_value');
		if($value != "{BLANK}" AND $elementObject->isLinked AND (!isset($ele_value['snapshot']) OR $ele_value['snapshot'] != 1) AND (substr($value,0,1) != "{" OR substr($value,-1) != "}" OR _getElementObject(substr($value, 1, -1)) === false)) {
			list($sourceFidOfElement, $sourceHandleOfElement) = getLinkedOptionsSourceForm($elementObject);
			$operator = $partialMatch ? 'LIKE' : '=';
			if($sourceElementObject = _getElementObject($sourceHandleOfElement)) {
				// if the value is itself pointing at something else, let's go take a look there
				// this would need modification for looking more than one level deep, because it's the first level's id that we want, but we have to validate that against the ultimate value an arbitrary number of levels down... yikes
				if($sourceElementObject->isLinked OR $sourceElementObject->isUserList) {
					$value = prepareLiteralTextForDB($sourceElementObject, $value, $curlyBracketEntryId, $userComparisonId, $partialMatch);
				}
				$dataHandler = new formulizeDataHandler($sourceFidOfElement);
				$value = $dataHandler->findAllEntriesWithValue($sourceHandleOfElement, convertStringToUseSpecialCharsToMatchDB($value), operator: $operator);
				$value = (is_array($value) AND count($value) == 1) ? $value[0] : $value;
			}
		} elseif($value != "{BLANK}") {
			$foundValue = checkUITextForValue($value, $elementObject, $partialMatch);
			$value = ($value === "" AND $foundValue === false) ? "" : $foundValue; // if a "blank" was searched for, and nothing found, we still want to be searching for the blank, not boolean false
		}

		// if the generic checks above returned an array, we'll stick with that
		// otherwise, we go through the method for the element since it may be something more exotic
		if(!is_array($value)) {
			$customTypeHandler = xoops_getmodulehandler($ele_type."Element", 'formulize');
			// value can be an array if partial match is on!!
			$value = $customTypeHandler->prepareLiteralTextForDB($value, $elementObject, $partialMatch);
		}

		// redunandant additional check? might happen in some cases if custom type handler returns {USER} ??
		// but most likely it would resolve internally to the $xoopsUser
		// Also, parseUserAndToday would likely have resolved the user reference already!
    if (is_string($value) AND $value == "{USER}") {
			if ($curlyBracketEntryId != "new") {
				// use the defined value for USER if this is an existing entry, and one was passed in (if none was passed in, this is set to match the current user at the top of this function.
				$value = $userComparisonId;
			} else {
				$value = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
			}
    }
    $cachedLiteralTexts[$cacheKey] = $value;
    return $value;
}

/**
 * Figures out if the current element has a value for the current entry
 * Only returns true or false, not the actual value
 *
 * @param mixed $entry_id The entry id for which to check the value.
 * @param int|string|object $element_id The element id, handle or object for which to check the value, or a metadata field such as creation_uid.
 * @param int $fid The form id for which to check the value.
 * @return bool True if the element has a value, false otherwise.
 * @formulizeElement $element_id one
 */
function getElementValue($entry_id, $element_id, $fid) {
	$data_handler = new formulizeDataHandler($fid);
	if ($data_handler->elementHasValueInEntry($entry_id, $element_id)) {
		return true;
	}
	return false;
}

/**
 * Resolve a per-group singleentry array to a scalar value for a given set of groups.
 * Registered Users (group 2) is the base default. Any other group's setting overrides it.
 * Conflicts among non-base groups: least restrictive wins.
 * Restrictiveness: "group" (most) > "user" > "off" (least)
 * @param array|string $singleArray Per-group array (groupId => value) or legacy scalar string
 * @param array $userGroups The user's group IDs
 * @return string "user", "group", or "off"
 */
function resolveEffectiveSingle($singleArray, $userGroups=null) {
	if (!is_array($singleArray)) {
		// Legacy scalar — return as-is after normalization
		if ($singleArray == "on") return "user";
		if ($singleArray == "group") return "group";
		if ($singleArray == "user") return "user";
		return "off";
	}
	if($userGroups === null) {
		global $xoopsUser;
		$userGroups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
	}
	// Base value from Registered Users (group 2)
	$base = isset($singleArray[2]) ? $singleArray[2] : "off";
	// Collect values from non-base groups the user belongs to
	// Restrictiveness: "group"=3, "user"=2, "off"=1 — least restrictive wins among overrides
	$priority = array("group" => 3, "user" => 2, "off" => 1);
	$overrideValue = null;
	$overridePriority = 999; // start high, look for lowest (least restrictive)
	foreach ($singleArray as $gid => $value) {
		if ($gid == 2) continue; // skip base
		if (in_array(intval($gid), $userGroups) AND isset($priority[$value])) {
			$p = $priority[$value];
			if ($overrideValue === null OR $p < $overridePriority) {
				$overrideValue = $value;
				$overridePriority = $p;
			}
		}
	}
	return ($overrideValue !== null) ? $overrideValue : $base;
}

/**
 * Where a subform element shows the entries users add through it: ele_value[3] when it shows View buttons (1 opens
 * new entries full screen, 2 in the drawer, 3 and 4 add them as rows), and new_entry_mode when it does not. These are
 * the same rules the full screen form uses (drawSubLinks and displayForm), for the drawer's add flow.
 * @param array $ele_value The subform element's ele_value
 * @return string 'drawer', 'full_screen' or 'row'
 */
function formulize_subformNewEntryMode($ele_value) {
	switch(intval($ele_value[3] ?? 0)) {
		case 1:
			return 'full_screen';
		case 2:
			return 'drawer';
		case 0:
			$newEntryMode = $ele_value['new_entry_mode'] ?? 'row';
			return in_array($newEntryMode, array('drawer', 'full_screen'), true) ? $newEntryMode : 'row';
		default:
			return 'row';
	}
}

/**
 * Check for singleentry status and returns the appropriate entry in the form if there is one
 * Or return false if there is no single entry that applies to this user for this form
 * @param int fid - the form id
 * @param int uid - the user id for whom we are checking single entry status
 * @param array groups - optional, deprecated and not necessary to pass in any longer. The groups of the user for whom we are checking single entry status. If not passed in, the groups of the uid that is passed in will be used.
 * @param object member_handler - optional, deprecated and not necessary to pass in any longer. The member handler object, in case the calling code already has it and wants to avoid instantiating a new one. If not passed in, a new one will be instantiated.
 * @param object gperm_handler - optional, deprecated and not necessary to pass in any longer. The group permissions handler object, in case the calling code already has it and wants to avoid instantiating a new one. If not passed in, a new one will be instantiated.`
 * @param int mid - optional, deprecated and not necessary to pass in any longer. The Formulize module id for the permissions checks, in case the calling code already has it and wants to avoid getting it again.
 * @return array Returns an array with two keys, flag and entry. Flag is either 0 for no single entry, 1 for single entry by user, or "group" for single entry by group. Entry is the entry id of the single entry that applies to this user for this form, or blank if there is no such entry or if the active user is anonymous (since in that case we don't want to show them the same single entry as another anon user had).
 */
function getSingle($fid, $uid, $groups=null, $member_handler=null, $gperm_handler=null, $mid=null) {
		if(!$member_handler) {
			$member_handler = xoops_gethandler('member');
		}
		if(!$gperm_handler) {
			$gperm_handler = xoops_gethandler('groupperm');
		}
		if(!$mid) {
			$mid = getFormulizeModId();
		}
		if($groups === null) {
			$groups = array(XOOPS_GROUP_ANONYMOUS);
			if($uid) {
				$member_handler = xoops_gethandler('member');
				if($userObject = $member_handler->getUser($uid)) {
					$groups = $userObject->getGroups();
				}
			}
		}

		global $xoopsUser;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
		$data_handler = new formulizeDataHandler($fid);
    if(!$formObject = $form_handler->get($fid)) {
			throw new Exception("Form with id $fid not found when determining Single setting.");
		}
    $effectiveSingle = resolveEffectiveSingle($formObject->getVar('single'), $groups);

		// default, not single, no entry
		// try to find the entry if applicable
		$single = array(
			'flag'=> ($effectiveSingle == "user" ? 1 : ($effectiveSingle == "group" ? "group" : 0)),
			'entry' => ""
		);

		// get the candidate entries for the user, probably just one, but could be more than one in some cases
		// for anons, we always do blank, because user 0 is lots of different people, so we don't want to show them all the same first entry
		// instead anons see something determined by cookie/local storage if they return to a single entry form
		$foundEntries = array();
		if ($xoopsUser AND $effectiveSingle == "user") {
			$foundEntries = $data_handler->findAllEntriesForUsers($uid);
			if (!is_array($foundEntries)) { $foundEntries = array(); } // just in case query failed or something
		} elseif($effectiveSingle == "group") {
			// get the first entry belonging to anyone in their groups, excluding any groups that do not have add_own_entry permission
			$formulize_permHandler = new formulizePermHandler($fid);
			$intersect_groups = $formulize_permHandler->getGroupScopeGroupIds($groups); // use specified groups if any are available
			if ($intersect_groups === false) {
					$groupsWithAccess = $gperm_handler->getGroupIds("view_form", $fid, $mid);
					$intersect_groups = array_intersect($groups, $groupsWithAccess);
			}
			$foundEntries = $data_handler->findAllEntriesForGroups($intersect_groups);
    }

		// if one or more entries are found in a single entry form, we declare the first one (lowest entry id, since the lookups are ordered by entry id)
		// more than one entry should not normally happen, but can if entries were imported, made by proxy, or had their ownership changed
		if(count($foundEntries) > 0) {
			$single['entry'] = $foundEntries[0];
		}

    return $single;
}

/**
 * Check for "other" values in $_POST from form elements that support {OTHER|n} syntax, like radio buttons that can have a final "Other" option which users can type in.
 *
 * @param string $key The text of an element option, which may or may not contain the {OTHER|n} syntax, where n is the width of the box
 * @param int $target_element_id The element ID of the element for which we're looking for the potential "Other" value
 * @param int|string $target_entry_id The entry ID of the entry for which we're looking for the potential "Other" value, or 'new' if this is a new entry that has not yet been saved and assigned an entry ID
 * @param int $subformBlankCounter The Subform blank counter identifying which of multiple blank subform default entries we are looking for
 * @return string|null|false The text typed into the Other box, or null if the box was not submitted. Or false if the $key is not for an {OTHER|n} option.
 *
 * FUNCTION COPIED FROM LIASE 1.26
 * JWE - JUNE 1 2006
 *
 */
function checkOther($key, $target_element_id, $target_entry_id, $subformBlankCounter=null){
	if (!preg_match('/\{OTHER\|+[0-9]+\}/', $key) ){
		return false;
	}
	if($subformBlankCounter !== null) {
		$boxKey = 'ele_'.$target_element_id.'_new_'.$subformBlankCounter;
	} elseif($target_entry_id == "new") {
		$boxKey = 'ele_'.$target_element_id.'_new_0'; // a counter is always added to the end of other values for new entries! This is in case we might make all this smarter to handle multiple new entries in the same elements on the same page later??
	} else {
		$boxKey = 'ele_'.$target_element_id.'_'.$target_entry_id;
	}
	return (isset($_POST['other'][$boxKey]) AND is_string($_POST['other'][$boxKey])) ? $_POST['other'][$boxKey] : null;
}

/**
 * The option of an element that people can type their own text for, such as {OTHER|30}, if the element has one.
 * Only radio buttons and checkboxes can have an Other option.
 *
 * @param int|string|object $elementIdentifier The element id, handle, or object
 * @return string|false The Other option, or false if the element has none
 * @formulizeElement $elementIdentifier one
 */
function formulize_otherOptionToken($elementIdentifier) {
	if(!($element = _getElementObject($elementIdentifier)) OR $element->isLinked) {
		return false;
	}
	$ele_value = $element->getVar('ele_value');
	if(anyCheckboxElementType($element->getVar('ele_type'))) {
		$options = isset($ele_value[2]) ? $ele_value[2] : array();
	} elseif($element instanceof formulizeRadioElement) {
		$options = $ele_value;
	} else {
		return false;
	}
	foreach(array_keys((array) $options) as $option) {
		if(preg_match('/^\{OTHER\|+[0-9]+\}$/', $option)) {
			return $option;
		}
	}
	return false;
}

/**
 * Separate the text typed into an Other box from an element's value.
 *
 * A value being written can carry the text after the element's Other option and a colon, such as {OTHER|30}:Seniors only.
 * For an element with several values, the Other option is one of the *=+*: items. The data table stores the Other option,
 * and the text is kept in the formulize_other table. See formulizeDataHandler::writeEntry().
 *
 * @param mixed $value An element's value
 * @return array The value without the text; the text, or null if no text was given; and true if the value includes an Other option
 */
function formulize_splitOtherText($value) {
	if(!is_string($value) OR !preg_match('/\{OTHER\|+[0-9]+\}/', $value)) {
		return array($value, null, false);
	}
	$text = null;
	$hasOtherOption = false;
	$items = explode('*=+*:', $value);
	foreach($items as $i=>$item) {
		if(preg_match('/^(\{OTHER\|+[0-9]+\})(?::(.*))?$/s', $item, $matches)) {
			$hasOtherOption = true;
			$items[$i] = $matches[1];
			if(isset($matches[2])) {
				$text = $matches[2];
			}
		}
	}
	return array(implode('*=+*:', $items), $text, $hasOtherOption);
}

/**
 * Put text for an Other box into an element's value, after its Other option, as {OTHER|30}:text. See formulize_splitOtherText().
 * The text must be ready for the database the way the rest of the value is, such as escaped for HTML when it's what someone typed.
 *
 * @param mixed $value An element's value
 * @param string|null $text The text, or null to leave the value as it is
 * @return mixed The value with the text after its Other option. A value with no Other option is returned as it is.
 */
function formulize_attachOtherText($value, $text) {
	if($text === null OR !is_string($value)) {
		return $value;
	}
	$text = str_replace('*=+*:', '', strval($text)); // the separator between the values of an element can't be part of the text
	return preg_replace_callback('/(^|\*=\+\*:)(\{OTHER\|+[0-9]+\})(?=\*=\+\*:|$)/', function($matches) use ($text) {
		return $matches[1].$matches[2].':'.$text;
	}, $value, 1);
}

/**
 * Create a list of form elements, for use in the admin UI for form elements.
 * In various places, you need to show a choice of other form elements, when configuring
 * an element. For example, when selecting the source for a linked element, etc.
 *
 * @param mixed $val the current selected value, if any
 * @param bool $textbox Optional. A flag to indicate if this is being done for the "associate with another element" feature of textboxes
 * @param int $limitToForm Optional. A form ID, which will limit the elements gathered to ones that are part of that form
 * @param string $name The name in markup for the list being created. The default is 'formlink', but this should be specified in almost all cases.
 * @param string $firstValue Optional. The text of the first value in the list, such as "Choose an option". Certain defaults are used if nothing is passed.
 * @param bool $multi_select Optional. Flag for whether the list should support multiple selections or not.
 * @param bool $dataElementsOnly Optional. Flag to limit to elements that store data only.
 * @return mixed Returns an array where the first value is the XOOPS form element that has been created, and the second value is the default item in the list. If the textbox flag is on, then this simply returns the XOOPS form element created, not in an array.
 */
function createFieldList($val, $textbox=false, $limitToForm=0, $name="", $firstValue="", $multi_select = false, $dataElementsOnly = false) {

		global $xoopsDB;
		$element_handler = xoops_getmodulehandler('elements', 'formulize');

    $totalcaptionlist = array();
    $totalvaluelist = array();
    $captionlistindex = 0;

    if ($limitToForm) {
        $limitToForm = " WHERE id_form = ".intval($limitToForm);
    } else {
        $limitToForm = "";
    }
    if (!$name) {
        $name = 'formlink';
    }

    $formlist = "SELECT id_form, form_title FROM " . $xoopsDB->prefix("formulize_id") . " $limitToForm ORDER BY form_title";

    // a linked list source names its element by id, or by handle if it was saved before ids were used, and the parts say which element either way
    $valSource = (is_string($val) AND strstr($val, "#*=:*")) ? formulize_linkedSourceParts($val) : array();

    $resformlist = $xoopsDB->query($formlist);
    if ($resformlist) {
        // loop through each form
        while ($rowformlist = $xoopsDB->fetchRow($resformlist)) {
            $fieldnames = "SELECT ele_caption, ele_id, ele_handle FROM " . $xoopsDB->prefix("formulize") . " WHERE id_form=$rowformlist[0] ORDER BY ele_order";
            $resfieldnames = $xoopsDB->query($fieldnames);

            // loop through each caption in the current form
            while ($rowfieldnames = $xoopsDB->fetchRow($resfieldnames)) {
                // write formname: caption to the master array that will be passed to the select box.
                $totalcaptionlist[$captionlistindex] = printSmart(trans($rowformlist[1])) . ": " . printSmart(trans($rowfieldnames[0]), 50);
                $totalvaluelist[$captionlistindex] = $rowfieldnames[1];

                // if this is the selected entry
                if ($val == $totalvaluelist[$captionlistindex] OR
                    ($valSource AND $valSource[0] == $rowformlist[0] AND $valSource[1] === $rowfieldnames[2])
                    ) {
                    $defaultlinkselection = $captionlistindex;
                }
                $captionlistindex++;
            }
        }
    }

    if ($textbox) {
        $am_ele_formlink = _AM_ELE_FORMLINK_TEXTBOX;
        $am_formlink_none = _AM_FORMLINK_NONE_TEXTBOX;
        $am_ele_formlink_desc = _AM_ELE_FORMLINK_DESC_TEXTBOX;
    } else {
        $am_ele_formlink = _AM_ELE_FORMLINK;
        $am_formlink_none = _AM_FORMLINK_NONE;
        $am_ele_formlink_desc = _AM_ELE_FORMLINK_DESC;
    }
    if ($firstValue) { // let a passed in value override the defaults
        $am_formlink_none = $firstValue;
    }

    // make the select box and add all the options
    $formlink = new XoopsFormSelect($am_ele_formlink, $name, '', $multi_select ? 8 : 1, $multi_select);
    $formlink->addOption("none", $am_formlink_none);
    for ($i=0;$i<$captionlistindex;$i++) {
			if($elementObject = $element_handler->get($totalvaluelist[$i])) {
				if($dataElementsOnly AND !$elementObject->hasData) {
					continue;
				}
				$formlink->addOption($totalvaluelist[$i], htmlspecialchars(strip_tags($totalcaptionlist[$i]), ENT_QUOTES));
			}
    }

    if (isset($defaultlinkselection)) {
        $formlink->setValue($totalvaluelist[$defaultlinkselection]);
    }
    $formlink->setDescription($am_ele_formlink_desc);

    if (!$textbox) {
        // return two pieces of info for selectboxes, since we need to know the element selected
        $to_return = array();
        $to_return[] = $formlink;
        $to_return[] = isset($defaultlinkselection) ? $totalvaluelist[$defaultlinkselection] : "";
        return $to_return;
    } else {
        return $formlink;
    }
}

/**
 * Find the first entry with a given value for a given element
 *
 * @param mixed $elementIdentifier Element ID, handle or object that we're checking for the value in
 * @param int $fid Form ID that we're checking for the value in
 * @param mixed $value Value that we're looking for
 * @return mixed The entry ID of the first entry found in the form where the element has the value, or false if no entry is found with that value, or if the element identifier is invalid
 */
function findMatchingIdReq($elementIdentifier, $fid, $value) {
    if (!$element = _getElementObject($elementIdentifier)) {
        return false;
    }

    $original_value = $value;
    static $cachedValues = array();
    if (!isset($cachedValues[$element->getVar('ele_id')][$original_value])) {
        $data_handler = new formulizeDataHandler($fid);
        $entry_id = $data_handler->findFirstEntryWithValue($element, $value);
        if ($entry_id) {
            $cachedValues[$element->getVar('ele_id')][$original_value] = $entry_id;
        } else {
            $cachedValues[$element->getVar('ele_id')][$original_value] = false;
        }
    }
    return $cachedValues[$element->getVar('ele_id')][$original_value];
}

/**
 * Format values for display in lists, with links resolved to clickable anchor tags, if appropriate.
 * Relies on the underlying formatDataForList method of element type handlers,
 * which may do other operations to format the text, and will do escaping/purifying
 * as required.
 *
 * @param string $text The string that we are preparing for output
 * @param string $handle The element handle for the element that the value belongs to
 * @param int $textWidth The max number of characters that should be displayed, after which an elipses will be appended and text cut off
 * @param int $entryBeingFormatted The entry ID that the value belongs to
 * @return string Formatted text with links resolved to clickable anchor tags, etc
 */
function formatDataForList($text, $handle, $textWidth, $entryBeingFormatted) {

	if(!$textWidth AND $textWidth !== 0 AND $textWidth !== "0") {
		$textWidth = 255;
	}

	formulize_benchmark("start of formatlinks");
	global $myts;
	$text = $myts->undoHtmlSpecialChars($text);
	if (isMetaDataField($handle)) {
		return printSmart(trans($myts->htmlSpecialChars($text)), $textWidth);
	}
	$elementObject = _getElementObject($handle);
	$ele_type = $elementObject->getVar('ele_type');
	$elementTypeHandler = xoops_getmodulehandler($ele_type."Element", "formulize");
	$text = $elementTypeHandler->formatDataForList($text, $handle, $entryBeingFormatted, $textWidth);
	if($elementTypeHandler->treatDataAsHtml() == false) {
		$text = str_replace("\n", "<br>", $text); // convert newlines to <br> for display in lists, since we don't want to treat the data as HTML, but we do want to show newlines
	}
	return formulize_numberFormat($text, $handle);
}

/**
 * Converts text to include markup for links, if the text contains a URL.
 * Ensures the markup will open links in a new window, and will shorten the display of the link if it is longer than the specified text width.
 *
 * @param string $text The text to convert to a hyperlink
 * @param integer $textWidth The maximum width of the text before it is truncated with an ellipses. Set to 0 for no truncation.
 * @return string The text with URLs converted to hyperlinks, and truncated if they exceed the specified width. Links will open in a new window.
 */
function formulize_text_to_hyperlink($text, $textWidth=0) {
    global $myts;
    $text = $myts->makeClickable(printSmart(trans($text), $textWidth));
    return str_replace("<a ", "<a target='_blank' ", $text);
}

/**
 * Strip <?php out of the beginning of a string if it is present (checks the first five chars)
 *
 * @param string $string The string you want to check and strip from
 * @return string The string, potentially modified with <?php gone if it was found as the first five chars
 */
function removeOpeningPHPTag($string) {
	$string = trim($string);
	if(substr($string, 0, 5) == '<?php') {
		$string = substr($string, 5);
	}
	return $string;
}

/**
 * Whether text an administrator wrote - HTML, or PHP code - has nothing in it. Blank space, or an opening PHP tag on its
 * own, is nothing, so a box someone emptied, or left with only the tag a code editor starts with, is treated as empty,
 * the same way a form procedure is.
 *
 * @param string $text The text
 * @return bool True if there is nothing in it
 */
function formulize_authoredTextIsEmpty($text) {
	return removeOpeningPHPTag((string) $text) === '';
}

/**
 * Add an opening PHP tag to a block of code if it does not already start with one.
 *
 * Custom code is stored without any requirement to include the tag, and Formulize strips it before
 * compiling anyway, so it makes no difference to how the code runs. It does matter for editing: the code
 * editor in the admin UI highlights with CodeMirror's application/x-httpd-php mode, which treats content
 * as HTML until it meets an opening tag, so code without one is displayed with no PHP highlighting at all.
 * Use this when putting code into an editor, so what the person sees is highlighted properly.
 *
 * An empty editor is seeded with just the tag, matching what some of the other code editing templates
 * already do, so that highlighting works from the first thing typed. A block containing nothing but the
 * tag is treated as empty when saved, so seeding it does not create code where there was none.
 *
 * @param string $string The code to display
 * @return string The code, guaranteed to start with an opening PHP tag
 */
function ensureOpeningPHPTag($string) {
	$string = trim($string);
	if(substr($string, 0, 5) == '<?php') {
		return $string;
	}
	return $string === '' ? "<?php\n\n" : "<?php\n\n".$string;
}

/**
 * Interpret the value for a textbox or textarea, return the actual string we should display or should save in the DB
 * @param mixed $elementIdentifier The id number, handle, or object representing the element we're working with
 * @param int|string $entry_id Optional. Defaults to 'new'. The entry id number of the entry that we're working with, or 'new' for new entries not yet saved. Possibly referenced by eval'd code.
 * @param mixed $currentValue Optional. The current value of the element in the entry. More efficient to pass this in if known. If set to the string USEDEFAULTVALUEINSTEADOFCURRENTVALUE then the default value will be used instead of the current value. This is necessary when determining defaults for newly created subform entries, since they have an entry id in the database already.
 * @param mixed $screen Optional. The screen object in effect (may be null), passed through to reference/variable substitution so conditional-element cataloguing records the correct screen. Only meaningful together with $catalogAsConditionalElement.
 * @param bool $catalogAsConditionalElement Optional, default false. Set true ONLY when this is a live render of the element in a form/screen, so its {ref} references are catalogued for conditional re-rendering. Leave false for value-computation calls (e.g. getDefaultValue): those have no on-screen element and must NOT pollute the conditional-element catalogue.
 * @return mixed The default value that should be used for this element, or the actual value in the database if this is a specific entry, unless there is no value saved in which case the default from the element settings would be interpretted.
 */
function interpretTextboxValue($elementIdentifier, $entry_id = 'new', $currentValue = null, $screen = null, $catalogAsConditionalElement = false) {

		if(!$elementObject = _getElementObject($elementIdentifier)) {
			return "";
		}
		$ele_value = $elementObject->getVar('ele_value');
		$form_id = $elementObject->getVar('id_form'); // possibly referenced by eval'd code below, besides being used in a few places here
		// try to figure out the current value, if one wasn't passed in
		if($currentValue === null AND $entry_id AND is_numeric($entry_id)) {
			$dataHandler = new formulizeDataHandler($form_id);
			$currentValue = $dataHandler->getElementValueInEntry($entry_id, $elementObject);
		}
		if(($currentValue === null OR $currentValue == '')
				AND ($entry_id == 'new' OR $elementObject->getVar('ele_use_default_when_blank'))
			) {
			if($elementObject->getVar('ele_type') == 'text') {
				// if a textbox default is meant as a placeholder, return no default value
				if($ele_value[11]) {
					return "";
				} else {
					$textboxValue = $ele_value[2];
				}
			} else {
				$textboxValue = $ele_value[0];
			}
		} else {
			$textboxValue = $currentValue;
		}

    global $xoopsUser;

		$elementRenderer = new formulizeElementRenderer($elementObject);
		// Only build a markup name when this is a live render (it is the sole thing that drives conditional-
		// element cataloguing inside formulize_replaceReferencesAndVariables). Value-computation callers
		// (getDefaultValue, etc.) pass $catalogAsConditionalElement=false, so the empty name suppresses
		// cataloguing entirely — there is no on-screen element and no screen for them to catalogue against.
		$renderedElementMarkupName = $catalogAsConditionalElement ? ("de_".$form_id."_".$entry_id."_".$elementObject->getVar('ele_id')) : "";
		$configuredDefaultValue = ($elementObject->getVar('ele_type') == 'text') ? $ele_value[2] : $ele_value[0];
		$textboxValueIsConfiguredDefault = ((string)$textboxValue === (string)$configuredDefaultValue);
		// Decide PHP-ness from the raw, admin-authored default (pre-substitution) — NOT the post-substitution
		// string — so a user-controlled {ref} value can never introduce the $default trigger on its own.
		// Mirrors the static content / help-text handling (see baseClassForStaticContent::render()).
		$isPHPDefault = ($textboxValueIsConfiguredDefault AND strstr($configuredDefaultValue, "\$default"));
    if ($isPHPDefault) { // php default value
				// Eval the admin-authored default taken straight from the element object (it is provably the
				// configured default here), exactly as the admin wrote it, and hand it to the canonical evaluator, which binds the {ref} values to variables rather than
				// substituting them into the code as text, so a user-controlled referenced value is supplied
				// to the admin's code as data and can never alter the code's structure.
				//
				// $extraScope carries the element specific locals this code could previously see, back when
				// the eval happened inline in this function. The entry context ($form_id, $entry_id, $entry,
				// $entryData, $id_form, $creation_datetime, $xoopsUser) is supplied by the evaluator itself.
				$extraScope = array(
					'elementObject' => $elementObject,
					'ele_value' => $ele_value,
					'currentValue' => $currentValue
				);
				// $makeValuesSafeForDisplay=false for the same reason as the plain-default branch below: this
				// return value is also stored as the entry's default, and its display sink escapes already.
				list($evaluatedDefault, $evalSucceeded) = $elementRenderer->evalAdminPHPWithReferences(
					removeOpeningPHPTag($configuredDefaultValue), $entry_id, $form_id, $renderedElementMarkupName, $screen, 'default', $extraScope, true, false);
				if($evalSucceeded) {
					$textboxValue = $evaluatedDefault;
				} else {
					// The failure has already been logged. Show it to the people who can actually fix it -
					// anyone who can edit this form, which includes webmasters - so that a broken default is
					// not silently indistinguishable from a legitimately empty one. Everyone else gets a
					// blank value.
					// This is deliberately limited to a live render ($catalogAsConditionalElement): the value
					// returned by this function is also used as the database ready default (see
					// textElement::getDefaultValue), and error text must never be stored as an entry's data.
					$textboxValue = '';
					if($catalogAsConditionalElement) {
						$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
						$gperm_handler = xoops_gethandler('groupperm');
						if($gperm_handler->checkRight("edit_form", $form_id, $groups, getFormulizeModId())) {
							$textboxValue = _formulize_ERROR_IN_DEFAULT_VALUE_CODE;
						}
					}
				}
    } else {
				// plain (non-PHP) default: substitute {ref} values UNESCAPED. Unlike captions/help text/static
				// content, what this function returns is not only displayed - textElement::getDefaultValue()
				// also writes it to the database as the entry's stored value, so escaping here would persist
				// HTML entities as data. Display safety for this value is handled at its sink instead:
				// icms_form_elements_Text::render() normalizes and escapes whatever it is given.
				$textboxValue = $elementRenderer->formulize_replaceReferencesAndVariables($textboxValue, $entry_id, $form_id, $renderedElementMarkupName, $screen, false);
    }

	  $foundTerms = array();
    $position = 0;
    $foundBracket = true;
    while ($foundBracket) {
        $position = strpos($textboxValue, "{", $position);
        if ($position !== false) {
            $closePos = strpos($textboxValue, "}", $position);
            if ($closePos) {
                $foundTerms[] = substr($textboxValue, $position+1, $closePos-$position-1);
            }
            $position++;
        } else {
            $foundBracket = false;
        }
    }

    foreach ($foundTerms as $thisTerm) {
        $replacementValue = "";
        $searchTerm = $thisTerm;
        if (strtolower($thisTerm) == "date") {
            $replacementValue = date("Y-m-d");
        }
        if (strstr(strtolower($thisTerm), "today")) {
            $number = substr($thisTerm,5);
            if (!$number) {
                $number = 0;
            }
						$timestamp = mktime(date("G"), date("i"), date("s"), date("m") , date("d")+intval($number), date("Y"));
						$offset = formulize_getUserUTCOffsetSecs(timestamp: $timestamp);
						$replacementValue = date("Y-m-d", $timestamp + $offset);
        }
        if (strtolower($thisTerm) == "id") {
            $replacementValue = "{ID}";
        }
        if (strtolower($thisTerm) == "sequence") {
					$replacementValue = "{SEQUENCE}";
        }
        if (!$replacementValue) {
            global $xoopsDB;
            // For existing entries resolve tokens against the entry owner; fall back to current user; empty string if neither
            $userForTokens = null;
            if ($entry_id && $entry_id !== 'new') {
                $ownerUid = getEntryOwner($entry_id, $form_id);
                if ($ownerUid) {
                    $member_handler = xoops_gethandler('member');
                    $ownerUser = $member_handler->getUser($ownerUid);
                    if ($ownerUser) {
                        $userForTokens = $ownerUser;
                    }
                }
            }
            if (!$userForTokens) {
                $userForTokens = $xoopsUser;
            }
            if (!$userForTokens) {
                $replacementValue = "";
            } else {
                if (strtolower($thisTerm) == "mail") {
                    $thisTerm = "email";
                }
                $replacementValue = $userForTokens->getVar(strtolower($thisTerm));
                if ($replacementValue == "") {
                    // need to get the profile module if XOOPS 2.3 is in effect and has that module installed
                    $sql = "SELECT isactive FROM ".$xoopsDB->prefix("modules")." WHERE dirname='profile'";
                    if ($res = $xoopsDB->query($sql)) {
                        $array = $xoopsDB->fetchArray($res);
                        if ($array['isactive']==1) {
                            // this line will cause an abort of the page load if it fails, so must check for existence and active status of the module first!
                            $profile_handler = xoops_getmodulehandler('profile', 'profile');
                            $profile = $profile_handler->get($userForTokens->getVar('uid'));
                            $replacementValue = $profile->getVar(strtolower($thisTerm));
                        }
                    }
                }
            }
        }
        if(!$replacementValue) { continue; }
        $textboxValue = str_replace("{".$searchTerm."}", $replacementValue, $textboxValue);
    }
    return $textboxValue;
}

/**
 * The element that a date element's setting refers to, when its default, earliest or latest date is {other_element_handle}, or a
 * number of days after or before it, ie: {other_element_handle+7} or {other_element_handle-14}
 *
 * @param string $setting The setting, which could also be a date, or {TODAY}, or {TODAY+3}, etc.
 * @param int $days Optional. Set to the number of days to add to the element's date, negative for days before it.
 * @return object|bool The element object, or false if the setting doesn't refer to an element
 */
function formulize_elementInDateSetting($setting, &$days = 0) {
	$days = 0;
	$setting = trim((string) $setting);
	if(substr($setting, 0, 1) != '{' OR substr($setting, -1) != '}' OR preg_replace("/[^A-Z{}]/", "", $setting) === "{TODAY}") {
		return false;
	}
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$handle = trim(substr($setting, 1, -1));
	if(preg_match('/^(.*\w)('.formulizeElementReferences::DAY_OFFSET_PATTERN.')$/', $handle, $parts)) { // handles can't have a + or - in them
		$handle = $parts[1];
		$days = intval(preg_replace('/\s/', '', $parts[2]));
	}
	$elementObject = $element_handler->get($handle);
	return is_object($elementObject) ? $elementObject : false;
}

/**
 * The date in an element that another date element refers to: the one on the page, if the page sent it, or else the one that's saved.
 * In a new entry, where nothing is saved, it's the one the entry starts with, which can come from a default that refers to yet another element.
 *
 * @param object $elementObject The element being referred to
 * @param int|string $entry_id The entry, or 'new'
 * @return string The date as it would be in the database, or an empty string if there is none
 */
function formulize_dateInReferencedElement($elementObject, $entry_id) {
	static $beingWorkedOut = array();
	$handle = $elementObject->getVar('ele_handle');
	$valuesOnPage = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entry_id] ?? null;
	if(is_array($valuesOnPage) AND array_key_exists($handle, $valuesOnPage)) { // null when the date on the page is blank
		return (string) $valuesOnPage[$handle];
	}
	if($entry_id AND !formulize_isNewEntryId($entry_id)) {
		$dataHandler = new formulizeDataHandler($elementObject->getVar('id_form'));
		return (string) $dataHandler->getElementValueInEntry($entry_id, $handle);
	}
	if(!$entry_id OR isset($beingWorkedOut[$handle])) { // elements whose defaults refer to each other have no date to start with
		return '';
	}
	$startingValues = formulize_startingValuesForNewEntry($elementObject->getVar('id_form'));
	if(isset($startingValues[$handle])) {
		return (string) $startingValues[$handle];
	}
	$beingWorkedOut[$handle] = true;
	try {
		$defaults = getEntryDefaultsInDBFormat($elementObject);
	} finally {
		unset($beingWorkedOut[$handle]);
	}
	return (string) ($defaults[$handle] ?? '');
}

/**
 * Get default value for date elements, as a UNIX timestamp
 * The timestamp ought to be in UTC, since that ought to be the default timezone for PHP in Formulize. This is enforced in the mainfile.php.
 *
 * @param string $default_hint The default value for the date element, which may be a specific date, or a special value like {TODAY} or {TODAY+3}, or {other_element_handle}, or {other_element_handle+3}, etc.
 * @param bool|int $entry_id Entry ID or false
 * @return int|string Returns the timestamp of the default value for the datebox, or an empty string if there is no date
 */
function getDateElementDefault($default_hint, $entry_id = false) {
    if($default_hint == "0000-00-00") {
			$offset = formulize_getUserUTCOffsetSecs(); // user offset from UTC
			return time() + $offset;
    } elseif(preg_replace("/[^A-Z{}]/", "", $default_hint) === "{TODAY}") {
			$number = str_replace('+', '', preg_replace("/[^0-9+-]/", "", $default_hint));
			$seedTime = mktime(date("G"), date("i"), date("s"), date("m"), (date("d") + intval($number)), date("Y")); // will be based on UTC
			$offset = formulize_getUserUTCOffsetSecs(timestamp: $seedTime); // user offset from UTC
			return $seedTime + $offset;
    } elseif(substr($default_hint, 0, 1) == '{' AND substr($default_hint, -1) == '}') {
			$elementObject = formulize_elementInDateSetting($default_hint, $days);
			$default_hint = $elementObject ? formulize_dateInReferencedElement($elementObject, $entry_id) : '';
		}
		$timestamp = $default_hint ? strtotime($default_hint) : false;
		if($timestamp !== false AND !empty($days)) {
			$timestamp = strtotime(sprintf('%+d days', $days), $timestamp);
		}
    return $timestamp === false ? "" : $timestamp;
}

/**
 * Find the entries linked to a specified entry, in another specified form, based on a join in specified elements.
 * Only used in the checkForLinks function.
 *
 * @param string $startForm The form id or handle of the main form, the form with the entry that we're looking for links to
 * @param array $targetForm An array with keys, fid, common, keyself and keyother, representing the form id of the form where we're looking for entries, a flag for whether the connection is "common value" or not (if not it will be a foreign key situation), keyself and keyother are the element ids of the elements in which we check for a join.
 * @param mixed $startEntry The entry id in the startForm that we are checking for links to
 * @return array|boolean An array of the entry ids found in the target form, or false if none found
 *
 * IMPORTANT:  assume $startEntry is valid for the user (security check has already been executed by now)
 * therefore just need to know the allowable uids (scope) in the $targetForm
 * Could be refactored to be aware of a frid so it can determine the correct direction of linking, and then handle double linked selectboxes, etc
 * But since it is only used in one function as part of a specific operation, refactoring has poor cost/benefit ratio
 */
function findLinkedEntries($startForm, $targetForm, $startEntry) {

    $mid = getFormulizeModId();
    $gperm_handler = xoops_gethandler('groupperm');
    $member_handler = xoops_gethandler('member');

    // set scope filter -- may need to pass in some exceptions here in the case of viewing entries that are covered by reports?
    global $xoopsUser;
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
    $owner = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
    if ($global_scope = $gperm_handler->checkRight("view_globalscope", $targetForm['fid'], $groups, $mid)) {
        $all_users = "";
        $all_groups = "";
    } elseif ($group_scope = $gperm_handler->checkRight("view_groupscope", $targetForm['fid'], $groups, $mid)) {
        $formulize_permHandler = new formulizePermHandler($targetForm['fid']);
        $all_groups = $formulize_permHandler->getGroupScopeGroupIds($groups);
        if ($all_groups === false) {
            $groupsWithAccess = $gperm_handler->getGroupIds("view_form", $targetForm['fid'], $mid);
            $all_groups = array_intersect($groups, $groupsWithAccess);
        }
        $all_users = "";
    } else {
        $all_users = array(0=>$owner);
        $all_groups = "";
    }

    global $xoopsDB;
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
    //targetForm is a special array containing the keys as specified in the framework, and the target form
    //keys:  fid, keyself, keyother
    //keyself and other are the ele_id from the form table for the elements that need to be matched.  Must get captions and convert to formulize_form format in order to find the matching values

    // linking based on uid, in the case of one to one forms, assumption is that these forms are both single_entry forms (otherwise linking one_to_one based on uid doesn't make any sense)
    if ($targetForm['keyself'] == 0) {
        // get uid of first entry
        // look for that uid in the target form
        $data_handler_start = new formulizeDataHandler($startForm);
        $data_handler_target = new formulizeDataHandler($targetForm['fid']);
        list($creation_datetime, $mod_datetime, $creation_uid, $mod_uid) = $data_handler_start->getEntryMeta($startEntry);
        $entry_ids = $data_handler_target->getAllEntriesForUsers($creation_uid, $all_users, $all_groups);
        if (count((array) $entry_ids) > 0) {
            $entries_to_return = $entry_ids;
        } else {
            $entries_to_return = "";
        }
        return $entries_to_return;
    } elseif ($targetForm['common']) {
        // support for true shared values added September 4 2006
        // return id_reqs from $targetForm['fid'] where the value of the matching element is the same as in the startEntry, startForm
        $data_handler_start = new formulizeDataHandler($startForm);
        $data_handler_target = new formulizeDataHandler($targetForm['fid']);
	  $foundValue = $data_handler_start->getElementValueInEntry($startEntry, $targetForm['keyother']); // "other" and "start" are semantically the same here, both meaning the form that the main fid joins to
	  // if keyother is a username list and the found value is numeric, and keyself is not a username list, then convert to the proper sort of name according to the rules for that type of list.
	  // if keyself is a username list and keyother is not, then lookup the user id for the username that we found
	  $otherElement = $element_handler->get($targetForm['keyother']);
	  $otherEleValue = $otherElement->getVar('ele_value');
  	  $otherListType = (anySelectElementType($otherElement->getVar('ele_type'))
			    AND is_array($otherEleValue[2])
			    AND (key($otherEleValue[2]) == "{USERNAMES}" OR key($otherEleValue[2]) == "{FULLNAMES}")) ? key($otherEleValue[2]) : false;
	  $selfElement = $element_handler->get($targetForm['keyself']);
	  $selfEleValue = $selfElement->getVar('ele_value');
  	  $selfListType = (anySelectElementType($selfElement->getVar('ele_type'))
			    AND is_array($selfEleValue[2])
			    AND (key($selfEleValue[2]) == "{USERNAMES}" OR key($selfEleValue[2]) == "{FULLNAMES}")) ? key($selfEleValue[2]) : false;
	  if(is_numeric($foundValue) AND $otherListType AND !$selfListType) { // convert found id to the right kind of name
	    $user = $member_handler->getUser($foundValue);
	    if(is_object($user)) {
	      if($otherListType == "{FULLNAMES}") {
		$foundValue = $user->getVar('name') ? $user->getVar('name') : $user->getVar('uname');
	      } else {
		$foundValue = $user->getVar('uname');
	      }
	    }
	  } elseif($selfListType AND !$otherListType) { // convert found value to a user id
	    $nameType = $selfListType == "{FULLNAMES}" ? 'name' : 'uname';
	    $criteria = new Criteria($nameType, formulize_db_escape(htmlspecialchars_decode($foundValue)), "=");
	    $users = $member_handler->getUsers($criteria);
	    if(empty($users) AND $selfListType == "{FULLNAMES}") {
              $criteria = new Criteria('uname', formulize_db_escape(htmlspecialchars_decode($foundValue)), "=");
	      $users = $member_handler->getUsers($criteria);
	    }
	    if(isset($users[0])) {
	      $foundValue = $users[0]->getVar('uid');
	    }
	  }

        // it's possible that the foundValue will be a multiselection string, in which case we need to split it and find all the entries in the other form that match, ie: do this in a loop
        // can probably refactor this to take advantage of the new _findLinkedEntries function
        $entries_to_return = array();
        foreach(explode('*=+*:',$foundValue) as $thisFoundValue) {
            $entry_ids = $data_handler_target->findAllEntriesWithValue($targetForm['keyself'], $thisFoundValue, $all_users, $all_groups);
            if (count((array) $entry_ids) > 0) {
                $entries_to_return = array_unique(array_merge($entries_to_return, $entry_ids));
            }
            if($selfEleValue[1]) {
                $entry_ids = $data_handler_target->findAllEntriesWithValue($targetForm['keyself'], '%*=+*:'.$thisFoundValue.'*=+*:%', $all_users, $all_groups, "LIKE");
        				if (count((array) $entry_ids) > 0) {
                    $entries_to_return = array_unique(array_merge($entries_to_return, $entry_ids));
                }
                $entry_ids = $data_handler_target->findAllEntriesWithValue($targetForm['keyself'], '%*=+*:'.$thisFoundValue, $all_users, $all_groups, "LIKE");
                if (count((array) $entry_ids) > 0) {
                    $entries_to_return = array_unique(array_merge($entries_to_return, $entry_ids));
                }
            }
        }
        return $entries_to_return;
    } elseif($startElement = $element_handler->get($targetForm['keyother'])) {
        // linking based on a shared value.  in the case of one to one forms assumption is that the shared value does not appear more than once in either form's field (otherwise this will be a defacto one to many link)
        // else we're looking at a classic "shared value" which is really a linked selectbox
        $startEleValue = $startElement->getVar('ele_value');
				$startSource = getSourceFormAndElementForLinkedElement($startElement);
        // option 2, start form is the linked selectbox that points to the form in question
        if ($startSource AND $startSource[0] == $targetForm['fid']) {
            // so look in the startEntry for the values in its linked field and return them.  They will be a comma separated list of entry ids in the target form.
            $data_handler_start = new formulizeDataHandler($startForm);
            $foundValue = $data_handler_start->getElementValueInEntry($startEntry, $targetForm['keyother'], $all_users, $all_groups);
            if ($foundValue) {
                if(!empty($startEleValue['snapshot'])) {
                    $valuesToLookFor = explode("*=+*:",trim($foundValue, "*=+*:"));
                    return _findLinkedEntries($targetForm['keyself'], $targetForm['fid'], $valuesToLookFor, $all_users, $all_groups);
                } else {
                return explode(",",trim($foundValue, ","));
                }
            } else {
                return false;
            }
        } elseif($targetElement = $element_handler->get($targetForm['keyself'])) {
						// option 3. target form is the linked selectbox
            // so look for all the entry ids in the target form, where the linked field has the startEntry in it
            // if the targetFormKeySelf is a snapshot field, then we don't want to look up the entry id, convert to the value of the keyother field in the startform
            $targetEleValue = $targetElement->getVar('ele_value');
            if(!empty($targetEleValue['snapshot'])) {
                $data_handler_start = new formulizeDataHandler($startForm);
                // if the targetElement has an alternate element choice for the list box display, use that field instead of the keyother
                if((is_array($targetEleValue[17]) AND count((array) $targetEleValue[17]) > 0) OR $targetEleValue[17]) {
                    $fieldToCheck = is_array($targetEleValue[17]) ? $targetEleValue[17][0] : $targetEleValue[17];
                } else {
                    $fieldToCheck = $targetForm['keyother'];
                }
                $foundValue = $data_handler_start->getElementValueInEntry($startEntry, $fieldToCheck, $all_users, $all_groups);
                $valuesToLookFor = explode("*=+*:",trim($foundValue, "*=+*:"));
            } else {
                $valuesToLookFor = $startEntry;
            }
            return _findLinkedEntries($targetForm['keyself'], $targetForm['fid'], $valuesToLookFor, $all_users, $all_groups);
        }
    } else {
			return false;
		}
}

/**
 * Find linked entries (internal helper)
 *
 * This is an internal helper function for finding linked entries.
 *
 * @param string $targetFormKeySelf The element id of the element in the target form that is part of the link
 * @param int $targetFormFid The form id of the target form
 * @param array $valuesToLookFor Values to look for (the ones that will form a match that links the entries together)
 * @param array $all_users An array of users to limit the scope of the search to
 * @param array $all_groups An array of groups to limit the scope of the search to
 * @return array|boolean An array of the entries found in the target form, or false if none found
 */
function _findLinkedEntries($targetFormKeySelf, $targetFormFid, $valuesToLookFor, $all_users, $all_groups) {
    $data_handler_target = new formulizeDataHandler($targetFormFid);
    $valuesToLookFor = is_array($valuesToLookFor) ? $valuesToLookFor : array($valuesToLookFor);
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $selfElement = $element_handler->get($targetFormKeySelf);
    $selfEleValue = $selfElement->getVar('ele_value');

    $totalEntriesToReturn = array();
    foreach($valuesToLookFor as $valueToLookFor) {
        $entries_to_return = $data_handler_target->findAllEntriesWithValue($targetFormKeySelf, $valueToLookFor, $all_users, $all_groups);
        if($entries_to_return !== false) {
            $totalEntriesToReturn = array_unique(array_merge($entries_to_return, $totalEntriesToReturn));
        }
        if($selfEleValue[1] OR anyCheckboxElementType($selfElement->getVar('ele_type'))) {
            if($selfElement->isLinked AND empty($selfEleValue['snapshot'])) {
                $entries_to_return = $data_handler_target->findAllEntriesWithValue($targetFormKeySelf, '%,'.$valueToLookFor.',%', $all_users, $all_groups, 'LIKE');
                if($entries_to_return !== false) {
                    $totalEntriesToReturn = array_unique(array_merge($entries_to_return, $totalEntriesToReturn));
                }
            } else {
	            $entries_to_return = $data_handler_target->findAllEntriesWithValue($targetFormKeySelf, '%*=+*:'.$valueToLookFor.'*=+*:%', $all_users, $all_groups, 'LIKE');
	            if($entries_to_return !== false) {
	                $totalEntriesToReturn = array_unique(array_merge($entries_to_return, $totalEntriesToReturn));
	            }
	            $entries_to_return = $data_handler_target->findAllEntriesWithValue($targetFormKeySelf, '%*=+*:'.$valueToLookFor, $all_users, $all_groups, 'LIKE');
	            if ($entries_to_return !== false) {
	                $totalEntriesToReturn = array_unique(array_merge($entries_to_return, $totalEntriesToReturn));
	            }
	        }
	    }
    }
    if (count((array) $totalEntriesToReturn) > 0 ) {
        return $totalEntriesToReturn;
		} else {
				return false;
		}
}

/**
 * Clone form entries making one or more copies, including all relevant entries in all relevant forms according to the specified relationship, if any
 *
 * Note that the same relative linked selectbox relationships are preserved, ie: if a an Ontario entry and a Toronto entry are cloned, then Toronto-clone will point to Ontario-clone, not back to the original Ontario entry.
 * If connections between forms are based on common values or uids, they are not modified. This might not be desired behaviour in all cases!!!
 *
 * Entries in single-entry forms are never cloned
 *
 * @param int|string|array $entryOrFilter - a valid filter param for the gatherDataset function. Typically a single entry id, but could be a complex filter string or an array.
 * @param int $frid - The form relationship ID in the context of which the cloning is happening
 * @param int $fid - the form ID the "main form" in the relationship, or only form if no relationship. Typically, when entryOrFilter is an entry id, this will be the form that the entry belongs to.
 * @param int $copies - Number of copies to create. Defaults to 1.
 * @param callable|null $callback - Optional. Callback function that can be used to modify the data written to the cloned entries. It receives an associative array of the raw data from the database, keyed by element handles and returns the array with modifications if any.
 * @param string $targetEntry - The entry being written to. Defaults to "new" to create a new entry cloned from the source. But this could be used to overwrite an existing entry also.
 * @param array $clone_forms - Optional. An array of form IDs to be cloned. If empty, all forms are cloned.
 * @return array An array map of the entries that were cloned. Top level key is the form id, then within that is an array keyed by the original entry id with the value being an array of the cloned entry ids that were created from that original entry, because there could be more than one cloned entry based on each original.
 */
function cloneEntry($entryOrFilter, $frid, $fid, $copies=1, $callback = null, $targetEntry = "new", $clone_forms = array()) {

    global $xoopsDB, $xoopsUser;

    // used for updating derived values later
    $originalFid = $fid;
    $originalFrid = $frid;

    include_once XOOPS_ROOT_PATH . "/modules/formulize/class/forms.php";
    $lsbpairs = array();
    if ($frid) {
        include_once XOOPS_ROOT_PATH . "/modules/formulize/class/frameworks.php";
        include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";
        $thisframe = new formulizeFramework($frid);
        $links = $thisframe->getVar('links');
        // get the element ids of the elements that are linked selectboxes pointing to another form
        $lsbindexer = 0;
        foreach ($links as $link) {
            // not a common value link, and not a uid link (key is 0 for uid links)
            if (!$link->getVar('common') AND $link->getVar('key1') AND $link->getVar('relationship') > 1 AND (empty($clone_forms) OR isset($clone_forms[$link->getVar('form1')]) OR isset($clone_forms[$link->getVar('form2')]))) {
							// 2 is one to many
							// 3 is many to one
							if ($link->getVar('relationship') == 2) { // key1 is the textbox, key2 is the lsb
								$lsbpairs[] = array('source' => $link->getVar('key1'), 'lsb' => $link->getVar('key2'));
							} else { // key 1 is the lsb and key 2 is the textbox
								$lsbpairs[] = array('lsb' => $link->getVar('key1'), 'source' => $link->getVar('key2'));
							}
            }
        }
    }
    $entries_data = gatherDataset($fid, filter: $entryOrFilter, frid: $frid);
    foreach($entries_data as $entry_data) {
        $ids = getEntryIds($entry_data, fidAsKeys: true);
        foreach ($ids as $fid=>$entryids) {
					if(empty($clone_forms) OR isset($clone_forms[$fid])) {
						$entries_to_clone[$fid] = $entryids;
					}
				}
    }

    $dataHandlers = array();
    $entryMap = array();
		global $xoopsUser;
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
    for ($copy_counter = 0; $copy_counter<$copies; $copy_counter++) {
        foreach ($entries_to_clone as $fid=>$entries) {
            // never clone an entry in a form that is a single-entry form
            $thisform = new formulizeForm($fid);

            if (resolveEffectiveSingle($thisform->getVar('single'), $groups) != "off") {
                continue;
            }
            foreach ($entries as $thisentry) {
                if (!isset($dataHandlers[$fid])) {
                    $dataHandlers[$fid] = new formulizeDataHandler($fid);
                }
                $clonedEntryId = $dataHandlers[$fid]->cloneEntry($thisentry, $callback, $targetEntry, $copy_counter);
                $dataHandlers[$fid]->setEntryOwnerGroups(getEntryOwner($clonedEntryId, $fid), $clonedEntryId);
                $entryMap[$fid][$thisentry][] = $clonedEntryId;
            }
        }
    }

    // all entries have been made.  Now we need to fix up any linked selectboxes
    // only reassign LSBpairs when both forms involved in the pair were cloned
    if(count($entryMap) > 0 ) {
        $element_handler = xoops_getmodulehandler('elements', 'formulize');
        foreach ($lsbpairs as $lsbpair) {
            if($sourceElement = $element_handler->get($lsbpair['source']) AND $lsbElement = $element_handler->get($lsbpair['lsb'])) {
                $sourceFid = $sourceElement->getVar('id_form');
                $lsbFid = $lsbElement->getVar('id_form');
                // only reassign if both forms in the pair were cloned
                if(!isset($entryMap[$sourceFid]) OR !isset($entryMap[$lsbFid])) {
                    continue;
                }
								if (!isset($dataHandlers[$lsbFid])) {
									$dataHandlers[$lsbFid] = new formulizeDataHandler($lsbFid);
								}
								$dataHandlers[$lsbFid]->reassignLSB($sourceFid, $lsbElement, $entryMap);
						}
        }
    }
    if(isset($entryMap[$originalFid])) {
        foreach($entryMap[$originalFid] as $clonedMainformEntries) {
            foreach($clonedMainformEntries as $clonedMainformEntryId) {
                formulize_updateDerivedValues($clonedMainformEntryId, $originalFid, $originalFrid);
            }
        }
    }

    return $entryMap;
}


/**
 * Send notifications for form events. Relies on underlying notification apparatus in XOOPS/ICMS.
 *
 * Users must be subscribed to events in the notification system. The notificaiton process will subscribe people on a
 * one and done basis if they are not already subscribed.
 *
 * We do some unconventional stuff to handle custom templates for messages, and sending to
 * everyone in a group, or to the current user, and various other scenarios supported by the Formulize notification UX/UI.
 *
 * @param int $fid - The form ID about which the notificaiton is being sent
 * @param string $event - The type of event, either "new_entry", "update_entry", or "delete_entry"
 * @param array $entries - An array of entry IDs in the fid that this notification event pertains to
 * @return void
 */
function sendNotifications($fid, $event, $entries) {

    // don't send a notification twice, so we store what we have processed already and don't process again
		$entries = array_unique($entries);
    static $processedNotifications = array();
		foreach($entries as $i => $entry_id) {
			if (isset($processedNotifications[$fid][$event][$entry_id])) {
				unset($entries[$i]);
			} else {
				$processedNotifications[$fid][$event][$entry_id] = true;
			}
		}
		if(empty($entries)) {
			return;
		}

		global $xoopsDB, $xoopsUser, $xoopsConfig, $renderedFormulizeScreen;

		foreach($entries as $entry_id) {
			writeToFormulizeLog(array(
				'formulize_event'=>str_replace('_','-',$event),
				'user_id'=>($xoopsUser ? $xoopsUser->getVar('uid') : 0),
				'form_id'=>$fid,
				'screen_id'=>(is_object($renderedFormulizeScreen) ? $renderedFormulizeScreen->getVar('sid') : 0),
				'entry_id'=>$entry_id
			));
		}

    // 1. Get all conditions attached to this fid for this event
    // 1b. determine what users have view_globalscope on the form, and what groups that the current user is a member of have view_groupscope on the form
    // 2. foreach entry, do the following
    // 4. foreach condition, do the following
    // 5. if there's actual terms attached to the condition, see if the entry matches the condition, and if not, move on to the next condition
    // 6. if there's a custom template or subject, then save that condition for later processing
    // 7. check the uid, curuser and groupid for this condition and store it
    // 8. after processing each condition
    // 9. set the intersection of the view_group/global users and the users in the conditions
    // 10. determine which users are not subscribed to this event
    // 11. subscribe the necessary users with a oncethendelete notification mode
    // 12. trigger this notification event
    // 13. foreach custom template and/or subject, do this
    // 14. determine the uid, curuser, groupid settings and gather the uids
    // 15. set the intersection of the users
    // 16. change the modinfo for this event so the custom template/subject is used
    // 17. determine the users subscribed and subscribe the necessary others with a oncethendelete mode
    // 18. trigger the notification

    $uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;

    // 1.  get all conditions for this fid and event
    $cons = q("SELECT * FROM " . $xoopsDB->prefix("formulize_notification_conditions") . " WHERE not_cons_fid=".intval($fid)." AND not_cons_event='".formulize_db_escape($event)."'");
    if (count((array) $cons) == 0) {
        return;
    }

    $mid = getFormulizeModId();

    // 1b. get the complete list of all possible users to notify
    $gperm_handler =& xoops_gethandler('groupperm');
    $member_handler =& xoops_gethandler('member');

    // get uids of all users with global scope (webmasters always have it, via the checkRight override, but getGroupIds only reports explicitly granted groups)
    $groups_global = array_unique(array_merge((array) $gperm_handler->getGroupIds("view_globalscope", $fid, $mid), array(XOOPS_GROUP_ADMIN)));
    $global_uids = formulize_getUsersByGroups($groups_global, $member_handler);

    // get uids of all users with group scope who share a group membership with the owner of the entry, **and the shared membership is in a group that has access to the form**
    // start with users who have groupscope
    $groups_group = $gperm_handler->getGroupIds("view_groupscope", $fid, $mid);
    $group_user_ids = formulize_getUsersByGroups($groups_group, $member_handler);

    // get groups with view_form,
    $groups_view = $gperm_handler->getGroupIds("view_form", $fid, $mid);

    // start main loop
		$data_handler = new formulizeDataHandler($fid);
    $notificationTemplateData = array();
    $notificationTemplateRevisionData = array();
    foreach ($entries as $entry) {

				$notificationTemplateData[$entry] = "";
    		$notificationTemplateRevisionData[$entry] = "";
        $groups = $data_handler->getEntryOwnerGroups($entry);

        // get the uids of all the users who are members of groups that have a specified groupscope that includes a group that is an owner group of the entry
        if (!isset($formulize_permHandler)) {
            $formulize_permHandler = new formulizePermHandler($fid);
        }
        $groups_with_specified_scope = $formulize_permHandler->getGroupsHavingSpecificScope($groups);
        // gets groups that have specific scope that does not include these groups
        $groups_with_different_specified_scope = $formulize_permHandler->getGroupsHavingDifferentSpecificScope($groups);
        $specified_group_uids = array();
        $specified_different_group_uids = array();
        if ($groups_with_specified_scope !== false) {
            // array_intersect applied to groups that have groupscope permission, and the groups that have the specified scope over the ownergroups (just in case groups were picked in the perm UI, but groupscope itself was not assigned, or turned off)
            $specified_group_uids = formulize_getUsersByGroups(array_intersect((array)$groups_with_specified_scope, (array)$groups_group), $member_handler);
        }
        if ($groups_with_different_specified_scope !== false) {
            $specified_different_group_uids = formulize_getUsersByGroups(array_intersect((array)$groups_with_different_specified_scope, (array)$groups_group), $member_handler);
        }

        // take the intersection of groups with view form perm and the owner's groups (ie: the owner's groups that have view_form perm)
        $owner_groups_with_view = array_intersect($groups_view, $groups);
        // get users in the owners-groups-that-have-view_form-perm
        $owner_groups_user_ids = formulize_getUsersByGroups($owner_groups_with_view, $member_handler);
        // get the intersection of users in the owners-groups-that-have-view_form-perm and groups with groupscope
        $group_uids = array_intersect($group_user_ids, $owner_groups_user_ids);

        // remove the users from groups-with-a-specified-scope that doesn't-include-the-owner-groups, from the users that are part of dynamically generated groupscope (if a user has a specified scope, then that should override any dynamically generated scope, and if the specified scope does not include this entry's groups, then they need to be pulled)
        $group_uids = array_diff((array)$group_uids, (array)$specified_different_group_uids);
        $group_uids = array_unique(array_merge((array)$specified_group_uids, (array)$group_uids));

        $uids_complete = array(0=>getEntryOwner($entry,$fid));
        if (count((array) $group_uids) > 0 AND count((array) $global_uids) > 0) {
            $uids_complete = array_unique(array_merge((array)$group_uids, (array)$global_uids, $uids_complete));
        } elseif (count((array) $group_uids) > 0) {
            $uids_complete = array_unique(array_merge((array)$group_uids, $uids_complete));
        } elseif (count((array) $global_uids) > 0) {
            $uids_complete = array_unique(array_merge((array)$global_uids, $uids_complete));
        }

        $uids_conditions = array();
        $saved_conditions = array();
        $data = "";
        global $formulize_existingValues;
        foreach ($cons as $thiscon) {
            // there is a specific condition for this notification
            if ($thiscon['not_cons_con'] !== "all") {
                $thesecons = unserialize($thiscon['not_cons_con']);
                $elements = unserialize($thesecons[0]);
                $ops = unserialize($thesecons[1]);
                $terms = unserialize($thesecons[2]);
                $start = 1;
                $blankFilters = array();
                $noElementsChanged = true;
                for ($i=0;$i<count((array) $elements);$i++) {

                    // if event is update, then check if term is changed from previous save
                    // if all terms are same as previous save, then we ignore entry
                    if($event == 'update_entry') {
                        $elementEyeHandle = convertElementIdsToElementHandles(array($elements[$i]));
                        $elementEyeHandle = $elementEyeHandle[0];
                        if(isset($formulize_existingValues[$fid][$entry]['before_save'][$elementEyeHandle])
                           OR isset($formulize_existingValues[$fid][$entry]['after_save'][$elementEyeHandle])) {
                            $beforeCheckValue = isset($formulize_existingValues[$fid][$entry]['before_save'][$elementEyeHandle]) ? $formulize_existingValues[$fid][$entry]['before_save'][$elementEyeHandle] : '';
                            $afterCheckValue = isset($formulize_existingValues[$fid][$entry]['after_save'][$elementEyeHandle]) ? $formulize_existingValues[$fid][$entry]['after_save'][$elementEyeHandle] : '';
                            if($beforeCheckValue !== $afterCheckValue) {
                                $noElementsChanged = false;
                            }
                        }
                    }

                    $terms[$i] = parseUserAndToday($terms[$i]);

                    if ($ops[$i] == "NOT") {
                        $ops[$i] = "!=";
                    }
                    // seed with the entry
                    if($start) {
                        $filter = $entry;
                        $start = 0;
                    }
                    // add to blank filters if necessary, or add to regular filter
                    if ($terms[$i]=="{BLANK}") {
                        $blankFilter = $elements[$i]."/**//**/".$ops[$i]."][".$elements[$i]."/**//**/";
                        if ($ops[$i] == "!=" OR $ops[$i] == "NOT LIKE") {
                            $blankFilters['and'][] = $blankFilter." IS NOT NULL ";
                        } else {
                            $blankFilters['or'][] = $blankFilter." IS NULL ";
                        }
                    } else {
                        $filter .= "][".$elements[$i]."/**/".$terms[$i]."/**/".$ops[$i];
                    }
                }
                if($event == 'update_entry' AND $noElementsChanged) {
                    continue; // did not pass since there hasn't actually be an update that changed the elements on which the notification state depends
                }
                // add in blank filter stuff
                if (isset($blankFilters['and'])) {
                    foreach ($blankFilters['and'] as $thisAndFilter) {
                        $filter .= "][".$thisAndFilter;
                    }
                }
                // reconfigure if there's an 'or' filter for handling blanks
                if (isset($blankFilters['or'])) {
                    $filter = array(0=>array(0=>"and",1=>$filter), 1=>array(0=>"or",1=>implode("][",$blankFilters['or'])));
                }
                include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";
                $data = gatherDataset($fid, filter: $filter, frid: 0);
                if ($data[0] == "") {
                    continue;
                }
            }
            // condition passed the test, so check for custom template or subject
            if ($thiscon['not_cons_template'] OR $thiscon['not_cons_subject']) {
                $saved_conditions[] = $thiscon;
                continue; // proceed to the next one
            }
            // passed the test and not custom, so save the uid, curuser, groupid info
            list($uids_conditions, $omit_user) = compileNotUsers($uids_conditions, $thiscon, $uid, $member_handler, false, $entry, $fid);
        } // end of each condition

        if (isset($GLOBALS['formulize_notification_email'])) {
            $uids_complete[] = -1; // if we are notifying an arbitrary e-mail address, then this uid will have been added to the uids_conditions array, so let's add it to the complete array, so that our notification doesn't get ignored as being "out of scope" based on uids
        }

        // intersect all possible uids with the ones valid for this condition, and handle subscribing necessary users
				$uids_real = array_intersect(array_unique($uids_conditions), $uids_complete);
        subscribeUidsToEvent($uids_real, $fid, $event);
        // cannot bug out (return) if $uids_real is empty, since there are still the custom conditions to evaluate below

        // get form object so the title can be used in notification messages
        static $formObjs = array(); // make this static so we don't have to hit the database over again if we've already got this form object
        include_once XOOPS_ROOT_PATH  . "/modules/formulize/class/forms.php";
        if (!isset($formObjs[$fid])) {
            $formObjs[$fid] = new formulizeForm($fid);
        }
        $extra_tags = array();
        if ($xoopsUser) {
            $extra_tags['ENTRYUSERNAME'] = $xoopsUser->getVar('uname');
            $extra_tags['ENTRYNAME'] = $xoopsUser->getVar('name') ? $xoopsUser->getVar('name') : $xoopsUser->getVar('uname');
        } else {
            $extra_tags['ENTRYUSERNAME'] = _FORM_ANON_USER;
        }
        $extra_tags['FORMNAME'] = trans($formObjs[$fid]->getVar('title'));
				$extra_tags['FORMPLURAL'] = trans($formObjs[$fid]->getPlural());
				$extra_tags['FORMSINGULAR'] = trans($formObjs[$fid]->getSingular());
        // determine if this is the profile form and if so, construct the URL for the notification differently
        // so the user goes to the userinfo.php page instead of the form page
        $config_handler =& xoops_gethandler('config');
        $formulizeConfig =& $config_handler->getConfigsByCat(0, $mid);
        $profileFormId = $formulizeConfig['profileForm'];
        if ($profileFormId == $fid) {
            $owner = getEntryOwner($entry, $fid);
            $extra_tags['VIEWURL'] = XOOPS_URL."/userinfo.php?uid=$owner";
        } else {
            $extra_tags['VIEWURL'] = XOOPS_URL."/modules/formulize/index.php?fid=$fid&ve=$entry";
        }
        $extra_tags['ENTRYID'] = $entry;
        $extra_tags['SITEURL'] = XOOPS_URL;

        if (count((array) $uids_real) > 0) {
            formulize_processNotification($event, $extra_tags, $fid, $uids_real, $mid, $omit_user);
        }
        // reset for the potential processing of saved conditions
        if (isset($GLOBALS['formulize_notification_email'])) {
            unset($GLOBALS['formulize_notification_email']);
            unset($uids_complete[array_search(-1, $uids_complete)]);
        }
        unset($uids_real);

        // handle custom conditions
        foreach ($saved_conditions as $thiscon) {
            if ($thiscon['not_cons_template']) {
                $templateFileName = substr($thiscon['not_cons_template'], -4) == ".tpl" ? $thiscon['not_cons_template'] : $thiscon['not_cons_template'] . ".tpl";
                if (!file_exists(XOOPS_ROOT_PATH."/modules/formulize/language/".$xoopsConfig['language']."/mail_template/".$templateFileName)) {
                    continue;
                } else {
                    $templateFileContents = file_get_contents(XOOPS_ROOT_PATH."/modules/formulize/language/".$xoopsConfig['language']."/mail_template/".$templateFileName);
                }
            }
            if (($templateFileContents AND strstr($templateFileContents, "{ELEMENT")) OR strstr($thiscon['not_cons_subject'], "{ELEMENT")) {
                // gather the data for this entry and make it available to the template, since it uses an element tag in the message
                // Only do this getData call if we don't already have data from the database. $notificationTemplateData[$entry][0] == "" will probably never be true in Formulize 3.0 and higher, but will evaluate as expected, with a warning about [0] being an invalid offset or something like that
                if ($notificationTemplateData[$entry][0] == "" OR $notificationTemplateData[$entry] == "") {
                    include_once XOOPS_ROOT_PATH . "/modules/formulize/include/extract.php";
                    $notificationTemplateData[$entry] = gatherDataset($fid, filter: $entry, frid: 0);
                    // if the revision table is on for the form, then gather the data from the most revent revision for the entry
                    // get the last revision we flagged (after saving, before updating derived values!)
                    if($event == 'update_entry' AND $revisionEntry = $data_handler->getRevisionForEntry($entry, $GLOBALS['formulize_snapshotRevisions'][$fid][$entry])) {
                        $notificationTemplateRevisionData[$entry] = $revisionEntry;
                    }
                }
                // get all the element IDs for the current form
                $form_handler = xoops_getmodulehandler('forms', 'formulize');
                $formObject = $form_handler->get($fid);
                foreach ($formObject->getVar('elementHandles') as $elementHandle) {
                    $extra_tags['ELEMENT'.strtoupper($elementHandle)] = trans(html_entity_decode(displayTogether($notificationTemplateData[$entry][0], $elementHandle, ", "), ENT_QUOTES));
                    if($notificationTemplateRevisionData[$entry]) {
                        $extra_tags['REVISION_ELEMENT_'.strtoupper($elementHandle)] = trans(html_entity_decode(displayTogether($notificationTemplateRevisionData[$entry][0], $elementHandle, ", "), ENT_QUOTES));
                    }
                    // for legacy compatibility, we provide both with and without _ keys in the extra tags array.
                    $extra_tags['ELEMENT_'.strtoupper($elementHandle)] = trans($extra_tags['ELEMENT'.strtoupper($elementHandle)]);
                }
            }
            $uids_cust_con = array();
            list($uids_cust_con, $omit_user) = compileNotUsers($uids_cust_con, $thiscon, $uid, $member_handler, true, $entry, $fid);
            if (isset($GLOBALS['formulize_notification_email'])) {
                $uids_complete[] = -1; // if we are notifying an arbitrary e-mail address, then this uid will have been added to the uids_conditions array, so let's add it to the complete array, so that our notification doesn't get ignored as being "out of scope" based on uids
            }
						$uids_cust_real = array_intersect(array_unique($uids_cust_con), $uids_complete);
						subscribeUidsToEvent($uids_cust_real, $fid, $event);
            if (count((array) $uids_cust_real) > 0) {
                formulize_processNotification($event, $extra_tags, $fid, $uids_cust_real, $mid, $omit_user, $thiscon['not_cons_subject'], $thiscon['not_cons_template']);
            }
            // reset for the next runthrough of the loop
            if (isset($GLOBALS['formulize_notification_email'])) {
                unset($GLOBALS['formulize_notification_email']);
                unset($uids_complete[array_search(-1, $uids_complete)]);
            }
            unset($uids_cust_real);
            unset($uids_cust_con);
        }

        unset($uids_conditions);
        unset($saved_conditions);
    } // end of each entry
}


/**
 * Sends notifications to email addresses directly. This is required in some cases because although a user might have email as their notification method, some notifications are sent to arbitrary addresses and not to users per se.
 *
 * Email is sent using the underlying XOOPS/ICMS mailer, which is a version of phpmailer
 *
 * @param string $email - The recipient email address, or email addresses in a comma-separated list
 * @param string $event - The event identifier, either "new_entry", "update_entry", or "delete_entry"
 * @param array $tags - An array of variables expressed as key-value pairs, that will get replaced in the notification template. Templates reference variable names (keys) using curly braces and all caps: {ALLCAPS} which will get replaced with the corresponding value. The {ATTACHFILE-filename} variable must have the full path to the file as the value, and then the specified file in the variable name will be attached to the email.
 * @param string $overrideSubject - Optional. A custom subject to use instead of the default.
 * @param string $overrideTemplate - Optional. A custom template to use instead of the default.
 * @return void
 */
function sendNotificationToEmail($email, $event, $tags, $overrideSubject="", $overrideTemplate="") {
    $module_handler = xoops_gethandler('module');
    $module = $module_handler->get(getFormulizeModId());

    global $xoopsConfig;
    if (file_exists(XOOPS_ROOT_PATH."/modules/formulize/language/".$xoopsConfig['language']."/mail_template/form_newentry.tpl")) {
        include_once XOOPS_ROOT_PATH."/modules/formulize/language/".$xoopsConfig['language']."/modinfo.php";
        $templateDir = XOOPS_ROOT_PATH."/modules/formulize/language/".$xoopsConfig['language']."/mail_template/";
        include_once XOOPS_ROOT_PATH."/language/".$xoopsConfig['language']."/notification.php";
    } else {
        $templateDir = XOOPS_ROOT_PATH."/modules/formulize/language/english/mail_template/";
        include_once XOOPS_ROOT_PATH."/modules/formulize/language/english/modinfo.php";
        include_once XOOPS_ROOT_PATH.'/language/english/notification.php';
    }

    $tags['X_ITEM_NAME'] = '[' . _NOT_ITEMNAMENOTAVAILABLE . ']';
    $tags['X_ITEM_URL']  = '[' . _NOT_ITEMURLNOTAVAILABLE . ']';
    $tags['X_ITEM_TYPE'] = '[' . _NOT_ITEMTYPENOTAVAILABLE . ']';
    $tags['X_MODULE'] = $module->getVar('name');
    $tags['X_MODULE_URL'] = XOOPS_URL . '/modules/' . $module->getVar('dirname') . '/';
    $tags['X_NOTIFY_CATEGORY'] = $category;
    $tags['X_NOTIFY_EVENT'] = $event;

    switch ($event) {
        case("new_entry"):
            $template = $overrideTemplate ? $overrideTemplate : 'form_newentry.tpl';
            $subject = $overrideSubject ? $overrideSubject : sprintf(_MI_formulize_NOTIFY_NEWENTRY_MAILSUB, $tags['FORMSINGULAR']);
            break;

        case("update_entry"):
            $template = $overrideTemplate ? $overrideTemplate : 'form_upentry.tpl';
            $subject = $overrideSubject ? $overrideSubject : sprintf(_MI_formulize_NOTIFY_UPENTRY_MAILSUB, $tags['FORMSINGULAR']);
            break;

        case("delete_entry"):
            $template = $overrideTemplate ? $overrideTemplate : 'form_delentry.tpl';
            $subject = $overrideSubject ? $overrideSubject : sprintf(_MI_formulize_NOTIFY_DELENTRY_MAILSUB, $tags['FORMSINGULAR']);
            break;

        default:
            $template = $overrideTemplate;
            $subject = $overrideSubject;
    }

    $template = substr($template, -4) == ".tpl" ? $template : $template . ".tpl";
    include_once XOOPS_ROOT_PATH . '/include/notification_constants.php';

  if(strstr($email, ',')) {
	$emails = explode(',',$email);
  } else {
	$emails = array($email);
  }
  $success = false;
  foreach($emails as $email) {
	$xoopsMailer = getMailer();
    $xoopsMailer->useMail();
    foreach ($tags as $k=>$v) {
        if(substr($k, 0, 11) == "ATTACHFILE-") {
            $fileName = substr($k, 11, strlen($k));
            $filePath = $v;
            $xoopsMailer->addAttachment($filePath, $fileName);
        } else {
            $xoopsMailer->assign($k, preg_replace("/&amp;/i", '&', $v));
        }
    }
    // Set up the mailer
    $xoopsMailer->setTemplateDir($templateDir);
    if (substr($template, -4)!=".tpl") {
        $template .= '.tpl';
    }
    $xoopsMailer->setTemplate($template);
    $xoopsMailer->setToEmails($email);
    $xoopsMailer->setSubject($subject);
    $success = $xoopsMailer->send();
  }
  return $success;
}


/**
 * Get a unique list of user ids belonging to specified groups
 *
 * @param array $groups An array of group ids
 * @param string $member_handler Optional. The XOOPS Member handler. Saves instantiating it in this function if it is passed in.
 * @return array An array of the unique user ids that belong to the specified groups
 */
function formulize_getUsersByGroups($groups, $member_handler="") {
    if (!$member_handler) {
        $member_handler = xoops_gethandler('member');
    }

    $users = array();
    foreach ($groups as $group) {
        if ($group == XOOPS_GROUP_USERS) {
            continue;
        }
        $temp_users = $member_handler->getUsersByGroup($group);
        $users = array_merge($users, (array)$temp_users);
        unset($temp_users);
    }
    return array_unique($users);
}


/**
 * Create a list of all the user ids that should be notified for a given notification condition.
 * Merges passed in user ids with the user ids determined by the condition, and returns the merged list.
 *
 * @param array $uids_conditions User IDs and conditions
 * @param array $thiscon An array of key-value pairs representing the current notification condition being processed. This is used in determining the type of condition, which indicates how to figure out the user ids we should notify. The keys are field names and values are the values, as found in the database table in the entry for that particular condition (ie: the "notify webmasters when there's a new entry" condition). If there were a proper XOOPS object-based class for notifications, which would be an object, but the notificaiton system is so old, that this is simply an array representing the database record.
 * @param int $uid - The user ID of the user that triggered the notification, typically the active user.
 * @param object $member_handler - The XOOPS member handler, passed to save reinstantiating here, which is actually totally unnecessary, but old code, you know?
 * @param bool $reinitialize - A flag used to indicate whether to start over in determining if the current user is part of the set of user ids to notify. Relevant if this function were being used inside a loop that is working on a different set of conditions than the last time it was called.
 * @param int $entry_id - The entry ID of the entry that we're notifying about
 * @param int $fid - The form ID of the form that the entry belongs to
 * @return array Processed conditions
 */
function compileNotUsers($uids_conditions, $thiscon, $uid, $member_handler, $reinitialize, $entry_id, $fid) {
    static $omit_user = null;
    if ($reinitialize) {
        // need to do this when handling saved conditions, since each time we call this function it's a new "event" that we're dealing with
        $omit_user = null;
    }
    if ($thiscon['not_cons_uid'] > 0) {
        $uids_conditions[] = $thiscon['not_cons_uid'];
    } elseif ($thiscon['not_cons_curuser'] > 0) {
        $uids_conditions[] = $uid;
    } elseif ($thiscon['not_cons_groupid'] > 0) {
        $uids_temp = $member_handler->getUsersByGroup($thiscon['not_cons_groupid']);
        $uids_conditions = array_merge((array)$uids_temp, $uids_conditions);
        unset($uids_temp);
    } elseif ($thiscon['not_cons_creator'] > 0) {
        $uids_temp = getEntryOwner($entry_id, $fid);
        $uids_conditions[] = $uids_temp;
        unset($uids_temp);
    } elseif ($thiscon['not_cons_elementuids'] > 0) {
        // get the entry at issue and extract the uids from the specified element
        $data_handler = new formulizeDataHandler($fid);
        $value = $data_handler->getElementValueInEntry($entry_id, intval($thiscon['not_cons_elementuids']));
        if ($value) {
            $uids_temp = explode("*=+*:", trim($value,"*=+*:"));
            $uids_conditions = array_merge((array)$uids_temp, $uids_conditions);
        }
        unset($uids_temp);
    } elseif ($thiscon['not_cons_linkcreator'] > 0) {
        // get the entry at issue and extract the uid(s) of the creator(s) of the items selected in the specified element
        $data_handler = new formulizeDataHandler($fid);
        $value = $data_handler->getElementValueInEntry($entry_id, intval($thiscon['not_cons_linkcreator'])); // get the values in the linked fields
        // the entry ids (in their source form) of the items selected in the linked selectbox, should always be an array of at least one value
        $entry_ids = explode(",", trim($value, ","));
        if (count((array) $entry_ids) > 0) {
            // need to get the form that 'not_cons_linkcreator' is linked to
            $element_handler =& xoops_getmodulehandler('elements', 'formulize');
            $elementObject = $element_handler->get(intval($thiscon['not_cons_linkcreator']));
            $data_handler2 = new formulizeDataHandler(getSourceFormIdForLinkedElement($elementObject));
            $uids_temp = $data_handler2->getAllUsersForEntries($entry_ids);
            if (count((array) $uids_temp) > 0) {
                // no need for type hint (array) in this case because getAllUsersForEntries always returns an array, even if its empty
                $uids_conditions = array_merge($uids_temp, $uids_conditions);
            }
            unset($uids_temp);
        } else {
            $uids_conditions = array(); // BUG?? should this be an array_merge like other cases??
        }
    } elseif ($thiscon['not_cons_elementemail'] > 0) {
        // get the element at issue and extract the e-mail address from it
        $data_handler = new formulizeDataHandler($fid);
        $value = $data_handler->getElementValueInEntry($entry_id, intval($thiscon['not_cons_elementemail']));
        if ($value) {
            // split on commas
            $values = explode(",", $value);
            $good_values = array();

            // check each email address, exclude the ones ending with .archived
            foreach ($values as $a_value) {
                // build a new array of emails
                if (".archived" != substr($a_value, -9)) {
                    $good_values[] = $a_value;
                }
            }

            // implode the new array of emails with commas, set $value to this new string
            $value = implode(",", $good_values);

            $GLOBALS['formulize_notification_email'] = $value;
            $uids_conditions = array_merge(array(-1), $uids_conditions); // minus 1 means we're sending direct to an email address, not using internal user notification logic based on user objects
        }
    } elseif($thiscon['not_cons_arbitrary']) {
        $GLOBALS['formulize_notification_email'] = $thiscon['not_cons_arbitrary'];
        $uids_conditions = array_merge(array(-1), $uids_conditions); // minus 1 means we're sending direct to an email address, not using internal user notification logic based on user objects
    }
    if (in_array($uid, $uids_conditions)) {
        // in Formulize, users are always notified of things, even things they do themselves.
        $omit_user = 0;
    }
    return array(0=>$uids_conditions, 1=>$omit_user);
}

/**
 * Subscribe users to an event on a form, so events will trigger for them later (original model of xoops notifications was for users to self-subscribe, so we have to do this for them)
 * @param array $uidsToSubscribe An array of user ids that should be subscribed to the event
 * @param int $fid The form id of the form with the event we're subscribing them to
 * @param string $event The kind of event we're subscribing them to (as specified in xoops_version.php)
 * @return boolean Returns false if invalid data is passed to it, otherwise true
 */
function subscribeUidsToEvent($uidsToSubscribe, $fid, $event) {

	if(!$fid OR !$event OR empty($uidsToSubscribe)) {
		return false;
	}
	global $xoopsDB;
	$mid = getFormulizeModId();
	$notification_handler = xoops_gethandler('notification');

	$uidsSubscribed = array();
	$uidsSubdSQL = "SELECT not_uid FROM " . $xoopsDB->prefix("xoopsnotifications") . " WHERE not_event='".formulize_db_escape($event)."' AND not_category='form' AND not_modid=$mid AND not_itemid=$fid";
	if($res = $xoopsDB->query($uidsSubdSQL)) {
		while($row = $xoopsDB->fetchArray($res)) {
			$uid = $row['not_uid'];
			if($uid > 0) {
				$uidsSubscribed[] = $uid;
			}
		}
	}

	$uidsToSubscribe = array_diff($uidsToSubscribe, $uidsSubscribed);
	foreach($uidsToSubscribe as $uid) {
		if($uid > 0) {
			$notification_handler->subscribe("form", $fid, $event, XOOPS_NOTIFICATION_MODE_SENDONCETHENDELETE, $mid, $uid);
		}
	}

	return true;
}

/**
 * Send notifications, or cache notifications so they can be triggered by a cron job later
 * Turn on the preference in the module to use the cron feature
 *
 * @param string $event The kind of event being processed, either 'new_entry' or 'update_entry' or 'delete_entry'. Controls the default subject/template used in the notification.
 * @param array $extra_tags An array of values to swap into the notification where there are { } terms. Keys are the terms, values are what gets swapped in.
 * @param int $fid The form that we're processing the notification about. Can be null if we're not sending a notification about a form, just sending generic mail.
 * @param array $uids_to_notify An array of the user ids that should receive the notification. Can include the value -1 to indicate that mail is being sent to an arbitrary email address, in which case the email address must be set in the global variable $GLOBALS['formulize_notification_email']
 * @param int $mid Optional. The Formulize module ID. Will be determined if not passed in.
 * @param int $omit_user Optional. A flag to indicate if the current session's user should be excluded from the notification (ie: so people aren't notified of things they do themselves)
 * @param string $subject Optional. A subject for the notification message, if something besides the default should be used.
 * @param string $template Optional. The name of the template file, which must be located in modules/formulize/language/english/mail_template (if english is the active language)
 * @return void
 */
function formulize_processNotification($event, $extra_tags, $fid, $uids_to_notify, $mid=null, $omit_user=0, $subject="", $template="") {

	writeToFormulizeLog(array(
		'formulize_event'=>'processing-notification-for-'.str_replace('_','-',$event),
		'uids_to_notify'=>implode(', ', (array) $uids_to_notify),
		'formulize_notification_emails_if_uid_is_zero'=>$GLOBALS['formulize_notification_email'],
		'subject'=>$subject,
		'template'=>$template,
		'tags'=>implode(', ', (array) $extra_tags)
	));

		$config_handler = xoops_gethandler('config');
		$mid = $mid ? $mid : getFormulizeModId();
    $formulizeConfig = $config_handler->getConfigsByCat(0, $mid);
    $notifyByCron = $formulizeConfig['notifyByCron'];

		if(!$fid) {
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$allFormObjects = $form_handler->getAllForms();
			$firstFormObject = $allFormObjects[key($allFormObjects)];
			$fid = $firstFormObject->getVar('id_form');
			subscribeUidsToEvent($uids_to_notify, $fid, $event);
		}

    // template gets .tpl added on end when the notification system runs, so trip out any .tpl that might be in there now just in case
    $template = str_replace('.tpl', '', $template);

    if($notifyByCron) {
        $notFile = fopen(XOOPS_ROOT_PATH."/modules/formulize/cache/formulizeNotifications.txt","a");
        formulize_getLock($notFile);
        foreach($uids_to_notify as $uid_to_notify) {
            if($uid_to_notify>0) {
                formulize_processNotificationWriteLine($notFile, $event, $extra_tags, $fid, array($uid_to_notify), $mid, $omit_user, $subject, $template);
            } else {
                foreach(explode(",", $GLOBALS['formulize_notification_email']) as $email) {
                    formulize_processNotificationWriteLine($notFile, $event, $extra_tags, $fid, array(-1), $mid, $omit_user, $subject, $template, $email);
                }
            }
        }
        flock($notFile, LOCK_UN);
        fclose($notFile);
    } else {
        include_once XOOPS_ROOT_PATH."/modules/formulize/notify.php";
        formulize_notify($event, $extra_tags, $fid, $uids_to_notify, $mid, $omit_user, $subject, $template);
    }
}

/**
 * Write a set of notification metadata to a line in a file on disk, for later processing (likely by cron job).
 * The data is serialized and then "19690509" is appended to the end of it, which is a unique string that is presumed to not be found in the data, so that when the file is read back in, it can be exploded on that string to get each line of data, and then each one unserialized to get the original data structure back.
 *
 * @param resource $notFile - The file resource for the notification file that we're writing to, which should already be open for appending and locked for writing by the calling function
 * @param string $event - The notification event
 * @param array $extra_tags - Extra notification tags
 * @param int $fid - Form ID
 * @param int $uid_to_notify - User ID to notify
 * @param string $mid - Module ID
 * @param int $omit_user - The flag for whether to omit the active user id
 * @param string $subject - Notification subject, or an empty string if default is being used.
 * @param string $template - Notification template, or an empty string is default is being used.
 * @param string $email - A specific email address that the notification should be sent to, or an empty string if the notification is not being sent to an arbitrary email address.
 * @return void
 */
function formulize_processNotificationWriteLine($notFile, $event, $extra_tags, $fid, $uid_to_notify, $mid, $omit_user, $subject, $template, $email="") {
    fwrite($notFile,
        serialize(
            array(
                $event,
                $extra_tags,
                $fid,
                $uid_to_notify,
                $mid,
                $omit_user,
                $subject,
                $template,
                $email
            )
        )."19690509\r\n"
    );
}

/**
 * This function gets a lock on a file resource.
 *
 * @param resource $fileResource - File resource to lock
 * @return bool - true
 * @throws Exception if a lock cannot be obtained after 30 tries (which is one minute, since the function sleeps for 2 seconds between tries)
 */
function formulize_getLock($fileResource) {
    $ourTurn = false;
    $lockTries = 0;
    while(!$ourTurn) {
        $ourTurn = flock($fileResource, LOCK_EX);
        if(!$ourTurn) {
            if($lockTries == 30) {
                throw new Exception("Could not get a lock on the notifications cache file after one minute.");
            } else {
                $lockTries++;
                sleep(2);
            }
        }
    }
    return true;
}


/**
 * Takes a series of columns and gets the headers for them
 * @param array $cols - An array of element ids or element handles
 * @param boolean $colsIsElementHandles - a flag indicating if the cols array is using ids or handles
 * @param int $frid - Optional. The form relationship id in effect, if any. Causes headers to get the form title prefixed to them, on the first column from that form.
 * @return array - Returns an array of the headers, corresponding to the order of the cols that were passed in.
 */
function getHeaders($cols, $colsIsElementHandles = true, $frid = 0) {
    global $xoopsDB;

		$fid = 0;
		$prevFid = 0;
		$headers = array();
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
    foreach ($cols as $col) {
        if($col == "entry_id") {
            $headers[$col] = _formulize_ENTRY_ID;
        }elseif ($col == "creation_uid") {
            $headers[$col] = _formulize_DE_CALC_CREATOR;
        } elseif ($col == "mod_uid") {
            $headers[$col] = _formulize_DE_CALC_MODIFIER;
        } elseif ($col=="creation_datetime") {
            $headers[$col] = _formulize_DE_CALC_CREATEDATE;
        } elseif ($col=="mod_datetime") {
            $headers[$col] = _formulize_DE_CALC_MODDATE;
        } elseif ($col=="creator_email") {
            $headers[$col] = _formulize_DE_CALC_CREATOR_EMAIL;
				} elseif ($col == "owner_groups") {
						$headers[$col] = _formulize_DE_CALC_OWNERGROUPS;
        } else {
            if ($colsIsElementHandles) {
                $whereClause = "ele_handle = '$col'";
            } else {
                $whereClause = "ele_id = '$col'";
            }
						$queryForEleId = ($colsIsElementHandles AND $frid) ? "ele_id, " : "";
            $temp_cap = q("SELECT $queryForEleId ele_caption, ele_colhead, ele_handle FROM " . $xoopsDB->prefix("formulize") . " WHERE $whereClause");
            if ($temp_cap[0]['ele_colhead'] != "") {
                $headers[$temp_cap[0]['ele_handle']] = $temp_cap[0]['ele_colhead'];
            } else {
                $headers[$temp_cap[0]['ele_handle']] = $temp_cap[0]['ele_caption'];
            }
						if($frid) {
							$ele_id = !$colsIsElementHandles ? $col : $temp_cap[0]['ele_id'];
							if($elementObject = $element_handler->get($ele_id)) {
								$fid = $elementObject->getVar('fid');
								if($fid != $prevFid AND $formObject = $form_handler->get($fid)) {
									$headers[$temp_cap[0]['ele_handle']] = $formObject->getVar('title').": ".$headers[$temp_cap[0]['ele_handle']];
									$prevFid = $fid;
								}
							}
						}
        }
    }
    return $headers;
}

/**
 * Retrieve the default columns for displaying form data in a list. Used when no particular columns have been specified by screen settings or by a user.
 *
 * @param int $fid - Form ID
 * @param string $frid - Form relationship ID (determines the connections between the fid and other forms)
 * @return array - An array of element handles comprising the default columns
 */
function getDefaultCols($fid, $frid="") {
	global $xoopsDB, $xoopsUser;

    static $cachedDefaultCols = array();
    if(isset($cachedDefaultCols[$fid][$frid])) {
        return $cachedDefaultCols[$fid][$frid];
    }

	if($frid) { // expand the headerlist to include the other forms, but only the PIs
		$ele_handles = getHeaderList($fid, true, true); // third param causes element handles to be returned instead of IDs
		$fids[0] = $fid;
		$check_results = checkForLinks($frid, $fids, $fid, "");
		$fids = $check_results['fids'];
		$sub_fids = $check_results['sub_fids'];
		$gperm_handler = xoops_gethandler('groupperm');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
		$uid = $xoopsUser ? $xoopsUser->getVar('uid') : "0";
		$mid = getFormulizeModId();
		$processedFids = array($fid=>true);
		foreach($fids as $this_fid) {
			if(security_check($this_fid, "", $uid, "", $groups, $mid, $gperm_handler) AND !isset($processedFids[$this_fid])) {
				if($formObject = $form_handler->get($this_fid) AND $piId = $formObject->getVar('pi') AND $elementObject = $element_handler->get($piId)) {
					$ele_handles[] = $elementObject->getVar('ele_handle');
				}
				$processedFids[$this_fid] = true;
			}
		}
		foreach($sub_fids as $this_fid) {
			if(security_check($this_fid, "", $uid, "", $groups, $mid, $gperm_handler) AND !isset($processedFids[$this_fid])) {
				if($formObject = $form_handler->get($this_fid) AND $piId = $formObject->getVar('pi') AND $elementObject = $element_handler->get($piId)) {
					$ele_handles[] = $elementObject->getVar('ele_handle');
				}
				$processedFids[$this_fid] = true;
			}
		}

    $cachedDefaultCols[$fid][$frid] = $ele_handles;
		return $ele_handles;

	} else {
		$ele_handles = getHeaderList($fid, true, true); // third param causes element handles to be returned instead of IDs
		$cachedDefaultCols[$fid][$frid] = $ele_handles;
        return $ele_handles;
	}

}

/**
 * Write a value to a single element. Smartly handles literal values that need turning into foreign keys. But for the FK handling, this function would server no purpose and could be entirely refactored out.
 * Applies htmlSpecialChars to all values, regardless of element type! This will make sanitizing stuff later when we rip out that behaviour, a little more difficult because potentially everything has special chars.
 *
 * @deprecated VERY INEFFICIENT, SINCE IT ONLY UPDATES ONE FIELD AT A TIME. DOES NOT INVOKE THE ON BEFORE SAVE OR ON AFTER SAVE EVENT. USE formulize_writeEntry INSTEAD, WHICH CAN UPDATE ALL FIELDS IN AN ENTRY AT ONCE, AND INVOKES THE APPROPRIATE EVENTS.
 *
 * @param mixed $formframe - Deprecated. Not in use, but cannot be removed as the first param.
 * @param int|string|object $elementIdentifier - Required. The element id, handle or object that we're writing to
 * @param int|string $entry - Required. The entry Id that we're writing to, or "new" for a new entry that hasn't been saved yet
 * @param mixed $value - Required. The value to write to the element in the entry
 * @param string|int $append - Optional. A flag, either "replace", "append", or "remove" which indicates what do to with the value. Defaults to "replace". If the entry is "new" then this can be an integer in which case it indicates the user ID that should own the entry. If not specified then the current active user is used.
 * @param mixed $prevValue - Deprecated. Has no effect. Kept in because of element ordering in certain calls.
 * @param bool $lvoverride - Optional. Use if the value you're passing in is a predetermined foreign key, or comma separated string of fks. Note that comma separated strings have preceding and trailing commas. ie: ,1,3,15,17,
 * @param int $linkedTargetHint - Optional. The entry id that a linked selectbox element should be writing to, if known. This allows for disambiguation of target values that we might be trying to link to, that might occur in more than one source entry.
 * @return void
 * @formulizeElement $elementIdentifier one
 */
function writeElementValue($formframe, $elementIdentifier, $entry, $value, $append="replace", $prevValue=null, $lvoverride=false, $linkedTargetHint = 0) {

    global $xoopsUser, $xoopsDB, $myts;
    if (!is_object($myts)) {
        $myts =& MyTextSanitizer::getInstance();
    }

    $uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
    $date = date ("Y-m-d");

		if(!$element = _getElementObject($elementIdentifier)) {
			throw new Exception("Could not save the value for element: ".htmlspecialchars(strip_tags((string) $elementIdentifier)).". Element not found.");
		}
		$element_id = $element->getVar('ele_id');
    $ele_value = $element->getVar('ele_value');

    // yn elements (and any custom types based on them) store 1/2 codes, so let the element class
    // convert Yes/No text into the codes, via its prepareLiteralTextForDB method
    $ynTypeHandler = elementTypeIsOrExtends($element, "yn") ? xoops_getmodulehandler($element->getVar('ele_type')."Element", "formulize") : null;
    if (!is_array($value)) { // value can be an array of multiple values -- initially that only worked for linked selectboxes
        if ($ynTypeHandler) {
            $value = $ynTypeHandler->prepareLiteralTextForDB($value, $element);
        } else {
            $value = $myts->htmlSpecialChars($value);
        }
    } else {
        foreach ($value as $id=>$thisValue) {
            if ($ynTypeHandler) {
                $value[$id] = $ynTypeHandler->prepareLiteralTextForDB($thisValue, $element);
            } else {
                $value[$id] = $myts->htmlSpecialChars($thisValue);
            }
        }
    }

    $form_handler = xoops_getmodulehandler('forms', 'formulize');

    if ($element->isLinked AND !$lvoverride AND !$ele_value['snapshot']) {
        // completely rejig things for a linked selectbox
        $boxproperties = formulize_linkedSourceParts($ele_value[2]);
        // NOTE:
        // boxproperties[0] is fid, 1 is the handle
        if (!is_array($value)) {
            // convert $value to an array if it's not already. arrays are only valid for linked selectboxes for now
            $temp_value = $value;
            unset($value);
            $value = array(0=>$temp_value);
        }
        static $cachedEntryIds = array();
        $foundEntryIds = array();
        $searchForValues = array();
        foreach ($value as $thisValue) {
            if (isset($cachedEntryIds[$boxproperties[0]][$boxproperties[1]][$thisValue])) {
                $foundEntryIds[] = $cachedEntryIds[$boxproperties[0]][$boxproperties[1]][$thisValue];
            } else {
                $searchForValues[] = formulize_db_escape(html_entity_decode($thisValue));
            }
        }

        // need to check for link to a link, and change target if that's what we're dealing with
        $element_handler = xoops_getmodulehandler('elements', 'formulize');
        $sourceElement = $element_handler->get($boxproperties[1]);
        $linkedTargetHintInQuery = "";
        if (is_object($sourceElement)) {
            $sourceEleValue = $sourceElement->getVar('ele_value');
            if ($sourceElement->isLinked AND !$sourceEleValue['snapshot']) {
                $sourceParts = getSourceFormAndElementForLinkedElement($sourceElement);
                $sourceFormObject = $form_handler->get($sourceParts[0]);
                $linkQueryResult = q("SELECT `entry_id` FROM " . $xoopsDB->prefix("formulize_".$sourceFormObject->getVar('form_handle')) . " WHERE `".$sourceParts[1]."` = '".implode("' OR `".$sourceParts[1]."` = '", $searchForValues) . "'");
                unset($searchForValues);
                foreach ($linkQueryResult as $linkedEntryId) {
                    $searchForValues[] = $linkedEntryId['entry_id'];
                }
                if ($linkedTargetHint) {
                    $linkedTargetHintInQuery = " AND `entry_id` = ".intval($linkedTargetHint);
                }
            }
        }

        if (count((array) $searchForValues) > 0) {
            $boxFormObject = $form_handler->get($boxproperties[0]);
            $entry_id_q = q("SELECT `entry_id`, `".$boxproperties[1]."` FROM " . $xoopsDB->prefix("formulize_".$boxFormObject->getVar('form_handle')) . " WHERE `".$boxproperties[1]."` = '".implode("' OR `".$boxproperties[1]."` = '", $searchForValues) . "' $linkedTargetHintInQuery");
            foreach ($entry_id_q as $thisEntryId) {
                $cachedEntryIds[$boxproperties[0]][$boxproperties[1]][$thisEntryId[$boxproperties[1]]] = $thisEntryId['entry_id'];
                $foundEntryIds[] = $thisEntryId['entry_id'];
            }
        }
        if (count((array) $foundEntryIds)>1) {
            $foundEntryIdString = ",".implode(",", $foundEntryIds).",";
	} elseif(count((array) $foundEntryIds) == 1) {
	    $foundEntryIdString = $foundEntryIds[0];
	} else {
            $foundEntryIdString = "";
        }
        unset($value);
        $value = $foundEntryIdString;
        $append = "replace";
    }

    $elementFormObject = $form_handler->get($element->getVar('id_form'));

    $lockIsOn = false;
    if (($value == "{ID}" AND $entry == "new") OR $value == "{SEQUENCE}") {
        $lockIsOn = true;
        // need to lock table since there are multiple operations required on it for this one write transaction
        $xoopsDB->query("LOCK TABLES ".$xoopsDB->prefix("formulize_".$elementFormObject->getVar('form_handle'))." WRITE");
        $fromField = $value == "{ID}" ? "entry_id" : $element->getVar('ele_handle');
        $maxValueSQL = "SELECT MAX(`$fromField`) FROM " . $xoopsDB->prefix("formulize_".$elementFormObject->getVar('form_handle'));
        if ($maxValueRes = $xoopsDB->query($maxValueSQL)) {
            $maxValueArray = $xoopsDB->fetchArray($maxValueRes);
            $value = $maxValueArray["MAX(`$fromField`)"] + 1;
        } else {
            exit("Error: could not determine max value to use for $value.  SQL:<br>$maxValueSQL<br>");
        }
    } elseif ($value == "{ID}" AND $entry != "new") {
        $value = $entry;
    }

    $needToSetOwner = false;
    if ($entry == "new") {
        // making a new entry
        $owner = is_numeric($append) ? $append : $uid; // for new entries, a numeric "action" indicates an owner for the entry that is different from the current user, ie: this is a proxy entry
        // no handling as yet for an array of values, which would be required for replacing the selections in a checkbox series or selectbox series.
        // radio buttons would also need to be massaged?
        $sql="INSERT INTO ".$xoopsDB->prefix("formulize_".$elementFormObject->getVar('form_handle'))." (creation_datetime, mod_datetime, creation_uid, mod_uid, `".$element->getVar('ele_handle')."`) VALUES (NOW(), NOW(), \"$owner\", \"$uid\", '".formulize_db_escape($value)."')";
        $needToSetOwner = true;
    } else {
        // not new entry, so update the existing entry
        if ($append=="remove") {
            $prevValue = q("SELECT `".$element->getVar('ele_handle')."` FROM ".$xoopsDB->prefix("formulize_".$elementFormObject->getVar('form_handle'))." WHERE entry_id=".intval($entry));
            if (strstr($prevValue[0][$element->getVar('ele_handle')], "*=+*:")) {
                $valueToWrite = str_replace("*=+*:" . $value, "", $prevValue[0][$element->getVar('ele_handle')]);
            } else {
                $valueToWrite = str_replace($value, "", $prevValue[0][$element->getVar('ele_handle')]);
            }
        } elseif ($append=="append") {
            $prevValue = q("SELECT `".$element->getVar('ele_handle')."` FROM ".$xoopsDB->prefix("formulize_".$elementFormObject->getVar('form_handle'))." WHERE entry_id=".intval($entry));
						// resolve custom/derived element types to whichever of the types below they are based on,
						// so that a subclass of the radio element, the text element, etc, is handled correctly
						$switchEleType = formulize_resolveEleType($element->getVar('ele_type'), array("checkbox", "checkboxLinked", "select", "date", "radio", "text", "textarea"));
            switch ($switchEleType) {
                case "checkbox":
								case "checkboxLinked":
                    $valueToWrite = $prevValue[0][$element->getVar('ele_handle')] . "*=+*:" . $value;
                    break;

                case "select":
                    if ($ele_value[1]) { // multiple selections possible
                            $valueToWrite = $prevValue[0][$element->getVar('ele_handle')] . "*=+*:" . $value;
                    } else { // cannot append to dropdowns
                            $valueToWrite = $value;
                    }
                    break;

                case "date": // cannot append to date
                case "radio": // cannot append to radios (and yn, and any other radio-based type)
                    $valueToWrite = $value;
                    break;

                case "text":
                case "textarea":
                    $valueToWrite = $prevValue[0][$element->getVar('ele_handle')] . $value;
                    break;

                default:
                    exit("Error: unknown type of element used in a call to displayButton");
            }
        } else {
            // append == "replace" or all other settings for append
            $valueToWrite = $value;
        }
        $sql = "UPDATE ".$xoopsDB->prefix("formulize_".$elementFormObject->getVar('form_handle'))." SET `".$element->getVar('ele_handle')."` = '".formulize_db_escape($valueToWrite)."' WHERE entry_id=".intval($entry);
    }

    if ($sql) {

        formulize_updateRevisionData($elementFormObject, $entry, true); // last true forces update (same as queryF below)

        if (!$res = $xoopsDB->queryF($sql)) {
            exit("Error: unable to execute a \"displayButton\" or writeElementValue call, using the following SQL:<br>$sql<br>" . $xoopsDB->error);
        }
        formulizeDataHandler::recordDataChange($element->getVar('id_form'));
        $GLOBALS['formulize_writeElementValueWasRun'] = true;
    }
    if ($lockIsOn) { $xoopsDB->query("UNLOCK TABLES"); }

    if ($entry == "new") {
        $insertedId = $xoopsDB->getInsertId();
    }

    if ($needToSetOwner) {
        include_once XOOPS_ROOT_PATH . "/modules/formulize/class/data.php";
        $data_handler = new formulizeDataHandler($element->getVar('id_form'));
        if (!$groupResult = $data_handler->setEntryOwnerGroups($owner, $insertedId)) {
            print "ERROR: failed to write the entry ownership information to the database.<br>";
        }
    }

    // handle notifications
    // get the form ID of the form based on the element id
    switch ($entry) {
        case "new":
            sendNotifications($element->getVar('id_form'), "new_entry", array(0=>$insertedId));
            break;

      default:
            sendNotifications($element->getVar('id_form'), "update_entry", array(0=>$entry));
            break;
    }
    unset($element);

    return $entry == "new" ? $insertedId : $entry;
}


/**
 * An id to put in the name of a file or table, so that no other request, and nothing else in this one, uses the same name.
 *
 * The time can't do this. As a string, microtime(true) is only precise to about a tenth of a millisecond, and requests that
 * arrive together get the same one. If the order things were made in matters, put the time in the name as well as this.
 *
 * It's 14 characters, all 0 to 9 and a to f, so it can be part of a PHP variable name. Don't make it longer: a table name
 * can't be over 64 characters, so the longer this is, the shorter a site's table prefix has to be.
 *
 * @return string The id
 */
function formulize_uniqueId() {
    return bin2hex(random_bytes(7));
}

/**
 * This function reads all the files in a directory and deletes old ones
 * @param string $dir The directory to look in
 * @param string $filter Optional. A string that the filenames must contain. Non-matching files will be excluded. By default all files are included.
 * @param int $timeWindow Optional. The number of seconds old a file must be to be included. Older files will be deleted. Default is 21600 (6 hours). If 0 then all files are included.
 * @param int $sortingOrder Optional. The sorting order for scandir to use. Same values as the $sorting_order param of the PHP scandir function.
 * @return array An array of the files found
 **/
function formulize_scandirAndClean($dir, $filter="", $timeWindow=21600, $sortingOrder=SCANDIR_SORT_ASCENDING) {
    $currentTime = time();
    $targetTime = $currentTime - $timeWindow;
    $foundFiles = array();

		$dir = rtrim($dir, '/');
    foreach (scandir($dir, $sortingOrder) as $fileName) {
				if($fileName == '.' OR $fileName == '..') {
					continue;
				}
        if (!$filter OR strstr($fileName, $filter)) {
            if ($timeWindow AND filemtime($dir.'/'.$fileName) < $targetTime) {
                unlink($dir.'/'.$fileName);
            } else {
                $foundFiles[] = $fileName;
            }
        }
    }
    return $foundFiles;
}

/**
 * Write values to an entry in the database. Calls the writeEntry method in the data handler, and sets ownership of new entries.
 *
 * @param array $values - An array of key-value pairs, where the keys are element ids or handles in a single form, and the values are the values to write. The keys must be consistent, either all ids or all handles. The values must be database-ready values. To write values to more than one form you must call this function multiple times.
 * @param string $entry_id - The entry ID that we're writing to, or "new" for a new entry not yet saved
 * @param string $action - Deprecated. Do not use. Left in for parameter order
 * @param bool|int $proxyUser - Optional. False, or a user ID to use as the owner of a new entry.
 * @param bool $forceUpdate - Optional. A flag to cause the writing to happen on all requests. By default writing only happens on POST requests.
 * @param bool $writeOwnerInfo - Optional. A flag to indicate that the ownership info should be written for new entries. Defaults to true.
 * @return int|void Returns the entry ID of the entry that was written, or void if nothing was written which will happen if the values in the database match the passed in values.
 * @throws Exception if the writing operation failed, or if no element was found corresponding to the first key in the values array.
 * @formulizeElement $values keys
 */
function formulize_writeEntry($values, $entry_id="new", $action="replace", $proxyUser=false, $forceUpdate=false, $writeOwnerInfo=true) {
    if ($entry_id < 1 and "new" != $entry_id) {
        // safety net in case NULL is passed as $entry_id
        $entry_id = "new";
    }

    // get the form id from the element id of the first value in the values array
		if(!$elementObject = _getElementObject(key($values))) {
			throw new Exception("Could not write to the database. No element found with the identifier: ".htmlspecialchars(strip_tags((string) key($values))).".");
		}
		$data_handler = new formulizeDataHandler($elementObject->getVar('id_form'));

		// writing succesful
		if ($result = $data_handler->writeEntry($entry_id, $values, $proxyUser, $forceUpdate)) {
				if ($entry_id == "new" AND $writeOwnerInfo) {
						global $xoopsUser;
						if(isset($GLOBALS['formulize_overrideProxyUser'])) {
								$ownerForGroups = $GLOBALS['formulize_overrideProxyUser'];
						} elseif ($proxyUser) {
								$ownerForGroups = $proxyUser;
						} elseif ($xoopsUser) {
								$ownerForGroups = $xoopsUser->getVar('uid');
						} else {
								$ownerForGroups = 0;
						}
						$data_handler->setEntryOwnerGroups($ownerForGroups, $result); // result will be the ID number of the entry that was just written.
						if(isset($GLOBALS['formulize_overrideProxyUser'])) {
								unset($GLOBALS['formulize_overrideProxyUser']);
						}
				}
				return $result;

		// writing failed
		} elseif($result !== null) {
				throw new Exception("Data could not be written to the database for entry $entry_id in form ". $elementObject->getVar('id_form').". Was the page submited with the GET method?");

		// nothing written
		} else {
			// $result is null
			// nothing written, presumably because the passed in values are unchanged from the saved values
			// "return void"
		}
}


/**
 * The conditions in a subform element's filter that synchExistingSubformEntries() keeps in sync: the = and 'match all'
 * conditions whose value is a { } reference to an element. When an end user saves the main entry, the element in each
 * of these conditions is set to match the referenced element, in all the connected entries. The MCP server reports
 * these to AI assistants rather than doing the sync, so both use this to agree on which conditions qualify.
 * @param object $subformElementObject A subform element
 * @return array One item per qualifying condition: 'element' is the condition's element object (in the subform's
 *         source form), 'reference' is the referenced element's object, and 'term' is the { } term itself. Empty
 *         when the subform element's sync is turned off, or none of its conditions qualify.
 */
function formulize_subformSyncConditions($subformElementObject) {
    $syncConditions = array();
    $ele_value = $subformElementObject->getVar('ele_value');
    // do not synchronize when the subform element has specifically turned off this feature!
    if((isset($ele_value['enforceFilterChanges']) AND $ele_value['enforceFilterChanges'] == 0) OR !isset($ele_value[7][1]) OR !is_array($ele_value[7][1])) {
        return $syncConditions;
    }
    $subformConditions = $ele_value[7];
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    foreach($subformConditions[1] as $i=>$thisOp) {
        $term = (string) $subformConditions[2][$i];
        if($thisOp != "=" OR $subformConditions[3][$i] == "oom" OR substr($term, 0, 1) != "{" OR substr($term, -1) != "}") {
            continue;
        }
        // if there is a { } term that is not a reference to an element (ie: a URL parameter), then we don't want to write anything!
        if(!$referenceElementObject = $element_handler->get(substr($term, 1, -1))) {
            continue;
        }
        if(!$conditionElementObject = $element_handler->get($subformConditions[0][$i])) {
            continue;
        }
        $syncConditions[] = array(
            'element' => $conditionElementObject,
            'reference' => $referenceElementObject,
            'term' => $term
        );
    }
    return $syncConditions;
}

/**
 * Synchronize existing subform entries with their parent form. Can only run once per page load.
 *
 * Synchs values of elements in subforms with the values of elements in mainforms, based on = operators in any subform element conditions that exist in the mainform.
 * This is so that the value of elements that were set at creation time based on the main form, are kept in synch with the mainform values if the mainform values change.
 * We only enforce this on { } dynamic references to elements. If we enforced literal values then in the case of multiple subform elements pulling in different subsets of entries in the subform, the last subform element's literal values would be written onto all the entries (so the other subform elements would end up with no entries that match the filters)
 *
 * @param int $frid - Form relationship ID. The relationship that we're supposed to use to link the mainform and subform
 * @return void
 */
function synchExistingSubformEntries($frid) {
    static $hasRun = false;
    if(!$hasRun AND $frid) {
        $form_handler = xoops_getmodulehandler('forms','formulize');
        $element_handler = xoops_getmodulehandler('elements','formulize');
        foreach($GLOBALS['formulize_allSubmittedEntryIds'] as $fid=>$mainFormEntryIds) {
            // does the fid have any subform elements with filters?
            if($formObject = $form_handler->get($fid)) {
                $elementTypes = $formObject->getVar('elementTypes');
                if($subformElementIds = array_keys(array_filter($elementTypes, function($value) { return str_contains($value, 'subform'); }))) {
                    // okay, then loop through all the mainform entries that were saved/updated
                    $subEntriesForThisMain = array();
                    foreach($mainFormEntryIds as $entry_id) {
                        // get the linked subform entries, if we haven't already...
                        if(!isset($subEntriesForThisMain[$entry_id])) {
                            $subEntriesForThisMain[$entry_id] = checkForLinks($frid, array($fid), $fid, array($fid=>array($entry_id)), true); // final true means only unified display relationships are used
                        }
                        $checkForLinksResults = $subEntriesForThisMain[$entry_id];
                        // check to see which subform element conditions we will care about
                        foreach($subformElementIds as $ele_id) {
                            if($subformElementObject = $element_handler->get($ele_id)) {
                                // the conditions we actually care about: = and 'match all', with a { } reference to an element
                                if(!$syncConditions = formulize_subformSyncConditions($subformElementObject)) {
                                    continue;
                                }
                                $ele_value = $subformElementObject->getVar('ele_value');
                                $subformId = $ele_value[0];
                                // prep the values for writing - they depend only on the mainform entry, so they are the same for all its subform entries
                                $filterValues = array();
                                foreach($syncConditions as $syncCondition) {
                                    $conditionElementObject = $syncCondition['element'];
                                    $dynamicRefElement = $syncCondition['reference'];
                                    // check to see if the element we're writing to is linked and not snapshot, and pointing to the same form that a dynamic reference belongs to, if so use the mainform entry id
                                    // (only linked elements have link properties - in other list elements, ele_value[2] is the array of options)
                                    $conditionElementEleValue = $conditionElementObject->getVar('ele_value');
                                    if($conditionElementObject->isLinked AND !($conditionElementEleValue['snapshot'] ?? 0) AND $dynamicRefElement->getVar('id_form') == formulize_linkedSourceParts((string) $conditionElementEleValue[2])[0]) {
                                        $filterValues[$conditionElementObject->getVar('ele_id')] = $entry_id;
                                    } else {
                                        $filterValues[$conditionElementObject->getVar('ele_id')] = prepareLiteralTextForDB($conditionElementObject, $syncCondition['term'], $entry_id);
                                    }
                                }
                                // then update all the subform entries in the form this subform element uses, that are linked the mainform entry based on the declared form relationship
                                foreach($checkForLinksResults['sub_entries'][$subformId] ?? array() as $subformEntryId) {
                                    formulize_writeEntry($filterValues, $subformEntryId);
                                }
                            }
                        }
                    }
                }
            }
        }
    }
    $hasRun = true;
}


/**
 * Synchronize subform-blank entries with their parent entry.
 * @return void
 */
function synchSubformBlankDefaults() {
    // handle creating linked/common values when default blank entries have been filled in on a subform -- sept 8 2007
    static $ids_to_return = array();
    if (isset($GLOBALS['formulize_subformCreateEntry'])) {
        foreach ($GLOBALS['formulize_subformCreateEntry'] as $sfid=>$sfid_id_reqs) {

            // actually write the linked/common values
            foreach ($sfid_id_reqs as $sfid_key=>$id_req_to_write) {

                // there may be multiple source entries, if the blanks were in the sub sub for example.
                // so in that case, assume that we have one blank per source entry, and deduce the value to write based on the different sources
                // if there is not a corresponding source for the blank, then we will default to key 0, which will give us the first (only?) source entry that was written
                if(isset($_POST['formulize_subformValueSourceEntry_'.$sfid][$sfid_key])) {
                    $subformValuesSourceEntryKey = $sfid_key;
                } else {
                    $subformValuesSourceEntryKey = 0;
                }

                $sourceEntryId = $_POST['formulize_subformValueSourceEntry_'.$sfid][$subformValuesSourceEntryKey] ? $_POST['formulize_subformValueSourceEntry_'.$sfid][$subformValuesSourceEntryKey] : "new";
                // if we need to get the parent entry id, take the first written new entry id in the source form, if the source entry was 'new', otherwise use the source entry id posted from the form
                $savedMainFormEntryId = $sourceEntryId == "new" ? $GLOBALS['formulize_newEntryIds'][$_POST['formulize_subformValueSourceForm_'.$sfid]][0] : intval($sourceEntryId);
                global $xoopsDB;
                // first, figure out the value we need to write in the subform entry
                if ($_POST['formulize_subformSourceType_'.$sfid]) {
                    // true if the source is a common value
                    $elementPostHandle = "de_".$_POST['formulize_subformValueSourceForm_'.$sfid]."_".$sourceEntryId."_".$_POST['formulize_subformValueSource_'.$sfid];
                    // grab the value from the parent element -- assume that it is a textbox of some kind!
                    if (isset($_POST[$elementPostHandle])) {
                        $value_to_write = $_POST[$elementPostHandle] === "{ID}" ? $GLOBALS['formulize_newEntryIds'][$_POST['formulize_subformValueSourceForm_'.$sfid]][0] : $_POST[$elementPostHandle]; // get the value right out of the posted submission if it's present, unless it's {ID} and then we need to get the new value that was written for that form -- assume the first written new entry is the one we want!!
                    } else {
                        // get this entry and see what the source value is
                        $data_handler = new formulizeDataHandler($_POST['formulize_subformValueSourceForm_'.$sfid]);
                        $value_to_write = $data_handler->getElementValueInEntry($savedMainFormEntryId, $_POST['formulize_subformValueSource_'.$sfid]);
                    }
                } else {
                    $value_to_write = $savedMainFormEntryId;
                }

                writeElementValue($sfid, $_POST['formulize_subformElementToWrite_'.$sfid], $id_req_to_write, $value_to_write, "replace", "", true); // Last param is override that allows direct writing to linked selectboxes if we have prepped the value first!

                // need to also enforce any equals conditions that are on the subform element, if any, and assign those values to the entries that were just added
                $element_handler = xoops_getmodulehandler('elements','formulize');
                $subformElement = $element_handler->get($GLOBALS['formulize_newSubformBlankElementIds'][$sfid][$id_req_to_write]);
                $subformEle_Value = $subformElement->getVar('ele_value');
                $subformConditions = $subformEle_Value[7];
                if (is_array($subformConditions)) {
                    $filterValues = array();
                    foreach ($subformConditions[1] as $i=>$thisOp) {
                        if ($thisOp == "=" AND $subformConditions[3][$i] != "oom") {
                            $conditionElementObject = $element_handler->get($subformConditions[0][$i]);
                            $conditionValue = prepareLiteralTextForDB($conditionElementObject, $subformConditions[2][$i], $savedMainFormEntryId);
                            if(formulize_conditionValueCanBeSaved($conditionElementObject, $conditionValue)) {
                                $filterValues[$subformConditions[0][$i]] = $conditionValue;
                            }
                        }
                    }
                    if(count((array) $filterValues)>0) {
                        formulize_writeEntry($filterValues,$id_req_to_write);
                    }
                }

                $ids_to_return[$sfid][] = $id_req_to_write; // add the just synched up entry to the list of entries in the subform
            }
        }
    }

    unset($GLOBALS['formulize_subformCreateEntry']); // unset so this function only runs once
    return $ids_to_return;
}

/**
 * Internal function that retrieves an element object if necessary
 * @param mixed $element The element to retrieve - can be an element ID, handle, or object itself
 * @return formulizeElement|false The element object or false if not found
 * @formulizeElement $element one
 */
function _getElementObject($element) {
    if (is_object($element)) {
        if (get_class($element) != "formulizeElement" AND is_subclass_of($element, 'formulizeElement') == false) {
            return false;
        } else {
            return $element;
        }
    } else {
        $element_handler = xoops_getmodulehandler('elements', 'formulize');
        $element = $element_handler->get($element);
        if (!is_object($element)) {
            return false;
        }   else {
            return $element;
        }
    }
}

/**
 * Takes an array of element references, and converts any element handles in it to the corresponding ID
 * Inefficient! Should be used sparingly.
 * @param array $handles An array of element ids or handles, can be mixed
 * @return array Returns the array with any numeric IDs converted to handles, or the passed in value if handles was not an array
 */
function convertElementHandlesToElementIds($handles) {
	if(is_array($handles)) {
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		foreach($handles as $i=>$handle) {
			if(!is_numeric($handle) AND !isMetaDataField($handle)) {
				if($elementObject = $element_handler->get($handle)) {
					$handles[$i] = $elementObject->getVar('ele_id');
				}
			}
		}
	}
	return $handles;
}

/**
 * Determine whether a set of alternate columns chosen for a linked element is in effect
 * They are stored as an array of element ids, or as array('none'), which is what the old multiple selection boxes in the admin UI posted when their opt-out option was selected. When 'none' is part of the value, the other values are ignored and the caller falls back to its own default.
 * We look for 'none' anywhere just to be safe.
 * NOTE: what "fall back to its own default" means is the caller's business, not ours, because it differs between the settings.
 * For EV_MULTIPLE_LIST_COLUMNS and EV_MULTIPLE_FORM_COLUMNS the fallback is the linked element's own source column.
 * For EV_MULTIPLE_SPREADSHEET_COLUMNS the fallback is the list columns, which in turn fall back to the source column.
 * The admin UI shows these settings as "Source element(s)", with "Show alternate element(s) in..." for lists and spreadsheets. formulize_linkedChoicesFromColumns() and formulize_linkedColumnsFromChoices() translate between the two.
 * That cascade is implemented in convertForeignKeysToReadableValues in extract.php - it is deliberate, not a missing condition.
 * @param mixed $altColumns The alternate columns value from ele_value, normally an array of element ids, but it can also be a string, or not set at all
 * @return bool True if the alternate columns should be used, false if the caller should fall back to its own default
 */
function formulize_altColumnsAreInEffect($altColumns) {
	if (!is_array($altColumns)) {
		return (bool) $altColumns AND $altColumns != 'none';
	}
	return count($altColumns) > 0 AND !in_array('none', $altColumns);
}

/**
 * Work out what the Options tab of a linked element shows, from the four settings it stores about its source.
 * The admin UI asks which elements to show in the form, and whether lists and spreadsheets show the same. The settings
 * are kept the way they always have been, so this translates. What each stored 'none' means is explained at
 * formulize_altColumnsAreInEffect(): the form and the list fall back to the source element, and the export falls back to
 * the list. formulize_linkedColumnsFromChoices() does the reverse, and the two must stay in step.
 * The values must already be element ids, not handles. formulize_linkedSourceAdminState() does that.
 * @param int $sourceId The id of the source element, the element the link is made to
 * @param mixed $formColumns The elements shown in the form, as stored, or 'none'
 * @param mixed $listColumns The elements shown in lists, as stored, or 'none'
 * @param mixed $exportColumns The elements exported, as stored, or 'none'
 * @return array 'display' the elements to tick under "Source element(s)", 'listSame' and 'exportSame' whether lists and
 * spreadsheets show exactly what the form shows, 'list' and 'export' what they do show, and 'override' the source
 * element when it is not the first element shown, or 0
 * @formulizeElement $sourceId one
 * @formulizeElement $formColumns list
 * @formulizeElement $listColumns list
 * @formulizeElement $exportColumns list
 */
function formulize_linkedChoicesFromColumns($sourceId, $formColumns, $listColumns, $exportColumns) {
	$sourceId = intval($sourceId);
	$formShows = formulize_altColumnsAreInEffect($formColumns) ? array_values(array_map('intval', (array) $formColumns)) : array($sourceId);
	$listShows = formulize_altColumnsAreInEffect($listColumns) ? array_values(array_map('intval', (array) $listColumns)) : array($sourceId);
	$exportShows = formulize_altColumnsAreInEffect($exportColumns) ? array_values(array_map('intval', (array) $exportColumns)) : $listShows;
	return array(
		'display' => $formShows,
		'listSame' => $listShows === $formShows,
		'list' => $listShows,
		'exportSame' => $exportShows === $formShows,
		'export' => $exportShows,
		'override' => $formShows[0] !== $sourceId ? $sourceId : 0
	);
}

/**
 * Work out the four settings a linked element stores about its source, from what was chosen on its Options tab.
 * The reverse of formulize_linkedChoicesFromColumns(), so an element saved without changes keeps its settings.
 * The source element is the override chosen on the Advanced tab, or else the first element shown. Each setting is
 * stored as 'none' when that already means what was chosen, as the old multiple selection boxes did.
 * @param array $display The ids of the elements ticked under "Source element(s)", in the form's order
 * @param int $override The id of the element chosen on the Advanced tab to link to instead, or 0
 * @param bool $listSame Whether lists show the same elements as the form
 * @param array $list The ids of the elements ticked for lists, used when $listSame is false
 * @param bool $exportSame Whether spreadsheets show the same elements as the form
 * @param array $export The ids of the elements ticked for spreadsheets, used when $exportSame is false
 * @return array|false 'source' the source element id, and 'form', 'list' and 'export' the values to store. False if no
 * element was chosen at all.
 * @formulizeElement $display list
 * @formulizeElement $override one
 * @formulizeElement $list list
 * @formulizeElement $export list
 */
function formulize_linkedColumnsFromChoices($display, $override, $listSame, $list, $exportSame, $export) {
	$display = array_values(array_filter(array_map('intval', (array) $display)));
	$list = array_values(array_filter(array_map('intval', (array) $list)));
	$export = array_values(array_filter(array_map('intval', (array) $export)));
	$override = intval($override);
	if(!$override AND !$display) {
		return false;
	}
	$source = $override ? $override : $display[0];
	$sourceOnly = array($source);
	$none = array('none');

	$formShows = $display ? $display : $sourceOnly;
	$formStore = $formShows === $sourceOnly ? $none : $formShows;

	if($listSame) {
		$listShows = $formShows;
		$listStore = $formStore;
	} else {
		$listShows = $list ? $list : $sourceOnly;
		$listStore = $listShows === $sourceOnly ? $none : $listShows;
	}

	if($exportSame) {
		$exportShows = $formShows;
	} else {
		$exportShows = $export ? $export : $listShows;
	}
	$exportStore = $exportShows === $listShows ? $none : $exportShows;

	return array('source' => $source, 'form' => $formStore, 'list' => $listStore, 'export' => $exportStore);
}

/**
 * The elements of a form that the Options tab of a linked element offers, as the source or as the elements to show.
 * Only elements that hold data are offered, plus any that are already chosen, so that a setting made before is shown.
 * @param int $fid The form whose elements are wanted
 * @param array $alsoInclude Ids of elements to include even if they hold no data
 * @return array Each element as array('id' => id, 'caption' => plain text caption), in the form's order
 * @formulizeElement $alsoInclude list
 */
function formulize_adminElementChoicesForForm($fid, $alsoInclude = array()) {
	$choices = array();
	if(!$fid = intval($fid)) {
		return $choices;
	}
	$alsoInclude = array_map('intval', (array) $alsoInclude);
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	foreach((array) $element_handler->getObjects(null, $fid) as $elementObject) {
		$elementId = intval($elementObject->getVar('ele_id'));
		if($elementObject->hasData OR in_array($elementId, $alsoInclude)) {
			$choices[] = array('id' => $elementId, 'caption' => formulize_adminPlainText($elementObject->getVar('ele_caption', 'n'), 60));
		}
	}
	return $choices;
}

/**
 * Turn text that someone typed, such as a caption or a form title, into plain text for a choice in the admin UI.
 * The text is translated, and its markup and entities are removed, so a script can show it with .text()
 * @param string $text The text as stored
 * @param int $maxLength The length to shorten it to, or 0 to leave it whole
 * @return string The plain text
 */
function formulize_adminPlainText($text, $maxLength = 0) {
	$text = trim(html_entity_decode(strip_tags(trans($text)), ENT_QUOTES, 'UTF-8'));
	return $maxLength ? cutString($text, $maxLength) : $text;
}

/**
 * The forms that a linked element can take its options from, for the Options tab. Table forms are left out, and so are
 * the system-managed forms such as System Users and System Groups, which are all table forms. A form that's left out is
 * still offered if it's the current source, so an existing link is shown as it is.
 * @param int $currentFid The form the element links to now, or 0
 * @return array Each form as array('id' => id, 'title' => plain text title), in order of title
 */
function formulize_linkedSourceFormChoices($currentFid = 0) {
	$form_handler = xoops_getmodulehandler('forms', 'formulize');
	$titles = $form_handler->getAllFormTitles();
	$currentFid = intval($currentFid);
	if($currentFid AND !isset($titles[$currentFid]) AND $currentFormObject = $form_handler->get($currentFid)) {
		$titles[$currentFid] = $currentFormObject->getVar('form_title', 'n');
	}
	$choices = array();
	foreach($titles as $fid => $title) {
		$choices[] = array('id' => intval($fid), 'title' => formulize_adminPlainText($title));
	}
	usort($choices, function($a, $b) {
		return strcasecmp($a['title'], $b['title']);
	});
	return $choices;
}

/**
 * Everything the Options tab of a linked element needs to draw its source controls: the forms to choose from, the
 * element choices in the current source form, and which are ticked. See formulize_linkedChoicesFromColumns().
 * @param mixed $sourceValue The element's stored source (ele_value[2]), a linked source string when it's linked
 * @param mixed $formColumns The elements shown in the form, as stored
 * @param mixed $listColumns The elements shown in lists, as stored
 * @param mixed $exportColumns The elements exported, as stored
 * @return array 'fid' the source form or 0, 'sourceId', 'display', 'listSame', 'list', 'exportSame', 'export', 'override',
 * 'forms' and 'elements'
 * @formulizeElement $formColumns list
 * @formulizeElement $listColumns list
 * @formulizeElement $exportColumns list
 */
function formulize_linkedSourceAdminState($sourceValue, $formColumns, $listColumns, $exportColumns) {
	$state = array(
		'fid' => 0,
		'sourceId' => 0,
		'display' => array(),
		'listSame' => true,
		'list' => array(),
		'exportSame' => true,
		'export' => array(),
		'override' => 0,
		'elements' => array()
	);
	if(is_string($sourceValue) AND strstr($sourceValue, "#*=:*")) {
		$parts = formulize_linkedSourceParts($sourceValue);
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		if($sourceElementObject = $element_handler->get($parts[1])) {
			$state['fid'] = intval($sourceElementObject->getVar('id_form'));
			$state['sourceId'] = intval($sourceElementObject->getVar('ele_id'));
			$state = array_merge($state, formulize_linkedChoicesFromColumns(
				$state['sourceId'],
				formulize_altColumnsAsElementIds($formColumns),
				formulize_altColumnsAsElementIds($listColumns),
				formulize_altColumnsAsElementIds($exportColumns)
			));
			$chosen = array_merge(array($state['sourceId']), $state['display'], $state['list'], $state['export']);
			$state['elements'] = formulize_adminElementChoicesForForm($state['fid'], $chosen);
		}
	}
	$state['forms'] = formulize_linkedSourceFormChoices($state['fid']);
	return $state;
}

/**
 * The data for the script that draws the source controls of a linked element's Options tab, as JSON that can go
 * straight into a script tag. It carries the script's words too.
 * @param array $state What formulize_linkedSourceAdminState() returned
 * @return string The JSON
 */
function formulize_linkedSourceAdminJson($state) {
	$state['text'] = formulize_scriptText('_AM_ELE_LINKSRC_JS_');
	return json_encode($state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/**
 * The alternate columns of a linked element as element ids. They can be stored as ids or handles. Elements that no
 * longer exist are left out, and if none are left, the result is 'none', which is how the element is displayed.
 * @param mixed $altColumns The columns as stored
 * @return mixed An array of element ids, or array('none')
 * @formulizeElement $altColumns list
 */
function formulize_altColumnsAsElementIds($altColumns) {
	if(!formulize_altColumnsAreInEffect($altColumns)) {
		return array('none');
	}
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$ids = array();
	foreach((array) $altColumns as $elementIdOrHandle) {
		if($elementObject = $element_handler->get($elementIdOrHandle)) {
			$ids[] = intval($elementObject->getVar('ele_id'));
		}
	}
	return $ids ? $ids : array('none');
}

/**
 * Read the source controls of a linked element's Options tab from a save. The choices are kept only if they belong to
 * the chosen form. See formulize_linkedColumnsFromChoices() for how they become the stored settings.
 * @return array|false False if the page had no source controls, which is the case for lists that aren't linked.
 * Otherwise 'source' is 'none' if no form was chosen, or the source element id, with 'fid', and 'form', 'list' and
 * 'export' the settings to store. If a form was chosen but no element, 'error' has the message to show.
 */
function formulize_linkedSourceFromAdminPost() {
	if(!isset($_POST['linked_source_fid'])) {
		return false;
	}
	if(!$fid = intval($_POST['linked_source_fid'])) {
		return array('source' => 'none');
	}
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$formElementIds = array();
	foreach((array) $element_handler->getObjects(null, $fid) as $elementObject) {
		$formElementIds[] = intval($elementObject->getVar('ele_id'));
	}
	// keep the form's order, and only the form's elements
	$chosenInForm = function($postKey) use ($formElementIds) {
		$posted = isset($_POST[$postKey]) ? array_map('intval', (array) $_POST[$postKey]) : array();
		return array_values(array_intersect($formElementIds, $posted));
	};
	$override = isset($_POST['linked_source_override']) ? intval($_POST['linked_source_override']) : 0;
	$override = in_array($override, $formElementIds) ? $override : 0;
	$columns = formulize_linkedColumnsFromChoices(
		$chosenInForm('linked_display_elements'),
		$override,
		empty($_POST['linked_list_alternate']),
		$chosenInForm('linked_list_elements'),
		empty($_POST['linked_export_alternate']),
		$chosenInForm('linked_export_elements')
	);
	if(!$columns) {
		return array('error' => _AM_ELE_LINKSRC_NO_ELEMENTS);
	}
	$columns['fid'] = $fid;
	return $columns;
}

/**
 * Convert element IDs to element handles
 *
 * This function converts element IDs to their corresponding element handles.
 *
 * @param int|array $ids - An array of element IDs to convert, or a single ID.
 * @param bool|int $fid - Optional. The form ID for the elements. If not provided, the function will attempt to determine it from the first element ID in the ids array.
 * @return array Corresponding element handles
 *
 * @todo still in use but could/should be refactored out
 */
function convertElementIdsToElementHandles($ids, $fid=false) {
    $elementsToFrameworks = false;
    $idsToFrameworks = false;
    $frid = 0;
    $needToConvert = false;
    // convert values to array for checking in standard way
    if(!is_array($ids)) {
        $ids = array($ids);
    }
    foreach ($ids as $id) {
        if (is_numeric($id)) {
            $needToConvert = true;
            break;
        }
    }
    if ($needToConvert) {
        if(!$fid) {
            $element_handler = xoops_getModuleHandler('elements','formulize');
            $elementObject = $element_handler->get($ids[0]);
            $fid = $elementObject ? $elementObject->getVar('id_form') : false;
        }
        if($fid) {
            return convertAllHandlesAndIds($ids, $frid, $elementsToFrameworks, $idsToFrameworks, $fid);
        } else {
						throw new Exception("Cannot get form ID for element ".htmlspecialchars(strip_tags((string) $ids[0])).", in 'convertElementIdsToElementHandles' function. There is no such element.");
        }
    }
		return $ids;
}


/**
 * Convert element handles and IDs back and forth in either direction. But in practice, only ever returns handles for a given set of element IDs.
 *
 * This function is needlessly complex because it was written to handle very old conventions since Formulize 2 that no longer apply.
 *
 * Only called from the convertElementIdsToElementHandles function, and retained because of some efficiency in doing its job, because it caches the map of handles and ids for the given form
 *
 * @param array $handles Array of element IDs or handles. In practice, is always IDs.
 * @param int $frid - A form relationship ID, in the context of which we may be getting handles. Can be 0 for no relationship.
 * @param bool $reverse - Deprecated. Should always be false.
 * @param bool $ids - Deprecated. Should always be false.
 * @param bool|int $fid - Required. The form ID of the form with the elements we're working with.
 * @return array - the converted values
 */
function convertAllHandlesAndIds($handles, $frid, $reverse=false, $ids=false, $fid=false) {
    // reverse means elements to frameworks
    // $ids means return ids from whatever the source is
    // $fid means we're working with a form only (and for now that defaults to returning handles)

    static $cachedElementHandles = array();
    static $cachedElementIds = array();
    static $cachedElementHandlesFromElementIds = array();

    if (!is_array($handles)) {
        $temp = $handles;
        unset($handles);
        $handles[0] = $temp;
    }
    $to_return = array();
    if (!isset($cachedElementHandles[$frid]) OR ($fid AND !isset($cachedElementHandlesFromElementIds[$fid]))) {
        global $xoopsDB;

        $cachedElementHandles[$frid]['creation_uid'] = "creation_uid";
        $cachedElementHandles[$frid]['creation_datetime'] = "creation_datetime";
        $cachedElementHandles[$frid]['mod_uid'] = "mod_uid";
        $cachedElementHandles[$frid]['mod_datetime'] = "mod_datetime";
        $cachedElementHandles[$frid]['creator_email'] = "creator_email";
				$cachedElementHandles[$frid]['owner_groups'] = "owner_groups";
        $cachedElementHandles[$frid]['uid'] = "creation_uid"; // must put these deprecated ones last, so that searches through the cached values will find the true values first
        $cachedElementHandles[$frid]['creation_date'] = "creation_datetime";
        $cachedElementHandles[$frid]['proxyid'] = "mod_uid";
        $cachedElementHandles[$frid]['mod_date'] = "mod_datetime";

        // for this first time through, we need to add these to "to_return" if necessary, since they will only be picked up from these arrays on subsequent queries
        if (in_array("creation_uid",$handles)) { $to_return[] = "creation_uid"; }
        if (in_array("uid",$handles)) { $to_return[] = "creation_uid"; }
        if (in_array("creation_datetime",$handles)) { $to_return[] = "creation_datetime"; }
        if (in_array("creation_date",$handles)) { $to_return[] = "creation_datetime"; }
        if (in_array("mod_uid",$handles)) { $to_return[] = "mod_uid"; }
        if (in_array("proxyid",$handles)) { $to_return[] = "mod_uid"; }
        if (in_array("mod_date",$handles)) { $to_return[] = "mod_datetime"; }
        if (in_array("mod_datetime",$handles)) { $to_return[] = "mod_datetime"; }
        if (in_array("creator_email",$handles)) { $to_return[] = "creator_email"; }
				if (in_array("owner_groups",$handles)) { $to_return[] = "owner_groups"; }

        $cachedElementIds[$frid] = $cachedElementHandles[$frid];
        if ($fid) {
            $cachedElementHandlesFromElementIds[$fid] = $cachedElementHandles[$frid];
        }

        // now get all the rest of the handles
        if ($fid) {
            $idHandleQuery = q("SELECT ele_handle, ele_id FROM ".$xoopsDB->prefix("formulize") . " WHERE id_form=".intval($fid));
        } else {
						// should never run because fid is required, and this table does not exist any longer!
            $idHandleQuery = q("SELECT t2.ele_handle, t1.fe_handle, t2.ele_id FROM " . $xoopsDB->prefix("formulize_framework_elements") . " as t1, " . $xoopsDB->prefix("formulize") . " as t2 WHERE t1.fe_frame_id='$frid' AND t1.fe_element_id=t2.ele_id");
        }
        foreach ($idHandleQuery as $thisIdRow) {
            if ($fid) {
                $cachedElementHandlesFromElementIds[$fid][$thisIdRow['ele_id']] = $thisIdRow['ele_handle'];
            } else {
                $cachedElementHandles[$frid][$thisIdRow['fe_handle']] = $thisIdRow['ele_handle'];
                $cachedElementIds[$frid][$thisIdRow['ele_id']] = $thisIdRow['fe_handle'];
            }

            // populate the to return array, to save us going through all the handles again, since we're doing that right now
            // use array_search and assign the values to the same position in the return array, to preserve order
            if ($fid) {
                $foundKey = array_search($thisIdRow['ele_id'], $handles);
                if ($foundKey !== false) {
                    $to_return[$foundKey] = $thisIdRow['ele_handle'];
                }
            } elseif ($ids) {
                $foundKey = array_search($thisIdRow['ele_id'],$handles); // handles could be an array of ids
                if ($foundKey !== false) {
                    $to_return[$foundKey] = $thisIdRow['fe_handle'];
                }
            } else {
                if ($reverse) { // element handles to framework handles
                    $foundKey = array_search($thisIdRow['ele_handle'],$handles);
                    if ($foundKey !== false) {
                        $to_return[$foundKey] = $thisIdRow['fe_handle'];
                    }
                } else { // framework handles to element handles
                    $foundKey = array_search($thisIdRow['fe_handle'],$handles); // if this is a handle we're being asked for
                    if ($foundKey !== false) {
                        $to_return[$foundKey] = $thisIdRow['ele_handle'];
                    }
                }
            }
        }
        // to_return is built with the keys from $handles, but in an arbitrary order depending on the order the elements were returned in the DB query above, so we need to put them into the correct order here to correspond with $handles
        ksort($to_return);
    }

    // if to_return was not set already, ie: when doing a database query, then loop through handles to get the values we need from the cached values array.  Also if the to_return array is not as big as we need it to be (probably because of duplicate ids/handles in the original handles array)
    if (count((array) $to_return)==0 OR count((array) $to_return) != count((array) $handles)) {
        $to_return = array();
        foreach ($handles as $handle) {
            if(!is_numeric($handle)) { // if we have a mix of ids and handles in the source, then let's just use the original source for non numerics!!
                $to_return[] = $handle;
                continue;
            }
            if ($fid) {
                $to_return[] = $cachedElementHandlesFromElementIds[$fid][$handle];
            } elseif ($ids) {
                $to_return[] = $cachedElementIds[$frid][$handle];
            } else {
                if ($reverse) {
                    // handle is an element handle, return key corresponding to this value in the cached handles array
                    $to_return[] = array_search($handle,$cachedElementHandles[$frid]);
                } else {
                    // handle is a framework handle, so return corresponding element handle from array
                    $to_return[] = $cachedElementHandles[$frid][$handle];
                }
            }
        }
    }
    return $to_return;
}


/**
 * Build the dropdown/checkbox filter options for a supported metadata field.
 *
 * Only the user metadata fields (creation_uid, mod_uid) produce options: a list of the users
 * who created or modified entries in this form. The list is doubly restricted - first to the
 * entries the user can see (their visibility scope), and then to the people in the group(s) the
 * user can actually interact with - so we never surface the name of someone the user has no
 * connection or permission with (an entry visible to the user's group could have been created by
 * someone outside that group). The date metadata fields (creation_datetime, mod_datetime) are
 * filtered with the date range UI instead of a dropdown, so they intentionally return no options here.
 *
 * @param string $metadataHandle - A metadata field handle (creation_uid, mod_uid, creation_datetime, mod_datetime)
 * @param int $fid - The form id whose data table we read distinct values from
 * @param string $entryIdsSQL - Optional. A query selecting entry ids in the form, which limits the users to those who made or changed those entries. See formulize_gatherFilterOptions()
 * @return array list($options, $useValue) where $options is keyed value=>label, and $useValue is 'uid' for the user fields, '' otherwise
 */
function formulize_getMetadataFilterOptions($metadataHandle, $fid, $entryIdsSQL='') {
    $options = array();
    $useValue = "";
    // only the user metadata fields get a dropdown/checkbox filter
    if(!$fid OR ($metadataHandle != 'creation_uid' AND $metadataHandle != 'mod_uid')) {
        return array($options, $useValue);
    }
    global $xoopsUser;
    $gperm_handler = xoops_gethandler('groupperm');
    $member_handler = xoops_gethandler('member');
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
    $uid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;

    // work out the entry scope, mirroring the distinct-value lookup used for regular elements:
    // global scope sees all entries, group scope sees the interaction groups' entries, otherwise just the user's own
    $hasGlobalScope = $gperm_handler->checkRight("view_globalscope", $fid, $groups, getFormulizeModId());
    $groupScopeGroups = array(); // the group(s) the user can interact with under group scope
    $scopeUids = array();
    if(!$hasGlobalScope) {
        $groupScopeGroups = getGroupScopeGroups($fid, $groups);
        if(count($groupScopeGroups)==0) {
            $scopeUids[] = $uid;
        }
    }

    // distinct creators/modifiers among the entries the user can actually see
    $dataHandler = new formulizeDataHandler($fid);
    // findAllValuesForField returns entry_id=>value for any real column, including the metadata columns
    $uidValues = $dataHandler->findAllValuesForField($metadataHandle, 'ASC', $groupScopeGroups, $scopeUids, true, $entryIdsSQL);
    $uidValues = is_array($uidValues) ? array_map('intval', array_unique(array_filter($uidValues, 'is_numeric'))) : array();
    if(count($uidValues)==0) {
        return array($options, $useValue);
    }

    // unless the user can see everything, intersect the creators with the people in the group(s) the
    // user can interact with, so names of unrelated users are never exposed
    if(!$hasGlobalScope) {
        if(count($groupScopeGroups) > 0) {
            $permittedUids = array_map('intval', $member_handler->getUsersByGroupLink($groupScopeGroups));
            $permittedUids[] = $uid; // the user can always see and filter by their own entries
        } else {
            $permittedUids = array($uid); // own scope: only ever the user themselves
        }
        $uidValues = array_intersect($uidValues, $permittedUids);
        if(count($uidValues)==0) {
            return array($options, $useValue);
        }
    }

    // build the options from the surviving uids
    $criteria = new Criteria('uid', '('.implode(',', $uidValues).')', 'IN');
    foreach($member_handler->getUsers($criteria, true) as $thisUid=>$userObject) {
        $options[$thisUid] = $userObject->getVar('uname'); // uname is the display name in this system
    }
    natcasesort($options); // sort by the names users see, preserving the uid keys
    $useValue = 'uid';
    return array($options, $useValue);
}


/**
 * The number of the next set of OR'd conditions on the page. Each checkbox filter, and each Search box, writes the values
 * picked in it as one set, ORSET<number>:, and sets with different numbers are combined with AND. Shared, so that a
 * Search box and a checkbox filter made by buildFilter() on the same page never use the same number.
 * @return int
 */
function formulize_nextOrsetNumber() {
    static $number = -1;
    return ++$number;
}

/**
 * How many values the Search box lists at once: the ones drawn with the page, and the ones that match what is typed.
 * @return int
 */
function formulize_searchBoxOptionLimit() {
    return 50;
}

/**
 * A token standing for the entries a list is showing, for a Search box to send with its requests for the values that match
 * what someone types, so those values are limited to the list's entries too. The queries stay on the server, in a file named
 * after the token, along with the user they were made for. One file for each list on a page, holding each Search box's query.
 * The key for encrypted fields is never in them, see formulize_aesKeySQL(). Files more than six hours old are deleted.
 *
 * @param string $handle The column
 * @param int $columnFid The form the column is in, which the request names, and which is checked against this
 * @param string $entryIdsSQL The query, from formulize_listEntriesSQLForColumn()
 * @return string The token, or empty if there's no list, or the file couldn't be written
 * @formulizeElement $handle one
 */
function formulize_listEntriesTokenForColumn($handle, $columnFid, $entryIdsSQL) {
    if(empty($GLOBALS['formulize_listContextForFilters'])) {
        return '';
    }
    $context =& $GLOBALS['formulize_listContextForFilters'];
    if(empty($context['entriesToken'])) {
        static $cleanedUp = false;
        if(!$cleanedUp) {
            formulize_scandirAndClean(XOOPS_ROOT_PATH."/cache/", "listEntries_");
            $cleanedUp = true;
        }
        $context['entriesToken'] = bin2hex(random_bytes(16));
        $context['entriesColumns'] = array();
    }
    $context['entriesColumns'][(string) $handle] = array('fid' => intval($columnFid), 'sql' => (string) $entryIdsSQL);
    global $xoopsUser;
    $contents = serialize(array('uid' => ($xoopsUser ? intval($xoopsUser->getVar('uid')) : 0), 'columns' => $context['entriesColumns']));
    if(file_put_contents(formulize_listEntriesTokenFile($context['entriesToken']), $contents) === false) {
        return '';
    }
    return $context['entriesToken'];
}

/**
 * The query a token from formulize_listEntriesTokenForColumn() stands for, if the token is one, and was made for this user and
 * this column in this form.
 * @param string $token The token, as the request sent it
 * @param string $handle The column
 * @param int $fid The form the column is in
 * @return string The query, or empty if there's none to use
 * @formulizeElement $handle one
 */
function formulize_listEntriesSQLFromToken($token, $handle, $fid) {
    if(!is_string($token) OR !preg_match('/^[a-f0-9]{32}$/', $token)) {
        return '';
    }
    $file = formulize_listEntriesTokenFile($token);
    if(!file_exists($file) OR !is_string($contents = file_get_contents($file))) {
        return '';
    }
    $data = unserialize($contents, array('allowed_classes' => false));
    global $xoopsUser;
    $uid = $xoopsUser ? intval($xoopsUser->getVar('uid')) : 0;
    if(!is_array($data) OR !isset($data['uid'], $data['columns'][(string) $handle]) OR intval($data['uid']) !== $uid) {
        return '';
    }
    $column = $data['columns'][(string) $handle];
    return (isset($column['fid'], $column['sql']) AND intval($column['fid']) === intval($fid)) ? (string) $column['sql'] : '';
}

/**
 * Where the queries a token from formulize_listEntriesTokenForColumn() stands for are kept
 * @param string $token The token, which has to be checked first
 * @return string The file's path
 */
function formulize_listEntriesTokenFile($token) {
    return XOOPS_ROOT_PATH."/cache/listEntries_".$token.".formulize_cached_query";
}

/**
 * The options the Search box on a column offers, as values and the labels people see, the same values buildFilter()
 * would give its checkboxes, so a search picked in either one means the same thing.
 *
 * @param string $handle An element handle, or a metadata field name
 * @param int $fid The form a metadata field belongs to
 * @param string $term Optional. Only options whose label contains this, ignoring case.
 * @param int $maxOptions Optional. At most this many. 0 for all of them.
 * @param array|null $onlyValues Optional. Only these values, for showing the labels of the values already picked.
 * @param string $entryIdsSQL Optional. Only the values some of these entries have, see formulize_gatherFilterOptions()
 * @return array 'options' => list of array('value' => ..., 'label' => plain text, and 'contains' => true for a value to match as contained in the field rather than equal to it), 'more' => whether there were more than $maxOptions
 */
function formulize_getQuickSearchOptions($handle, $fid=0, $term='', $maxOptions=0, $onlyValues=null, $entryIdsSQL='') {
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $elementObject = isMetaDataField($handle) ? false : $element_handler->get($handle);
    if(!$elementObject AND !isMetaDataField($handle)) {
        return array('options' => array(), 'more' => false);
    }
    $identifier = $elementObject ? $elementObject->getVar('ele_id') : $handle;
    $term = trim((string) $term);
    // one more than will be shown, so we know whether there are more. Picked values need their labels, whatever they match.
    $readTerm = $onlyValues === null ? $term : '';
    $readMax = ($onlyValues === null AND $maxOptions > 0) ? $maxOptions + 1 : 0;
    list($options, $useValue, $ele_uitext) = formulize_gatherFilterOptions($elementObject, $identifier, intval($fid), term: $readTerm, maxOptions: $readMax, entryIdsSQL: $entryIdsSQL);
    $results = array();
    $more = false;
    foreach((array) $options as $option=>$option_value) {
        $label = $useValue ? $option_value : $option;
        $label = str_replace('NOQSFEQUALS', '', (string) $label);
        $label = formulize_handleRandomAndDateText(formulize_swapUIText($label, $ele_uitext));
        $label = trim(html_entity_decode(strip_tags((string) $label), ENT_QUOTES));
        if($label === '') {
            continue;
        }
        if(preg_match('/\{OTHER\|+[0-9]+\}/', (string) $option)) {
            $option = str_replace(":", "", _formulize_OPT_OTHER);
        }
        // A value whose stored form differs from what people see (it has markup, or characters that are stored escaped)
        // comes marked NOQSFEQUALS, meaning "don't match it with equals". The search parser only understands that mark
        // in a dropdown's value, so here the value is the text people see, matched as contained in the field.
        $contains = false;
        if(strpos((string) $option, 'NOQSFEQUALS') === 0) {
            $option = html_entity_decode(substr((string) $option, 11), ENT_QUOTES);
            $contains = true;
        }
        if($onlyValues !== null) {
            if(!in_array((string) $option, array_map('strval', $onlyValues), true)) {
                continue;
            }
        } elseif($term !== '' AND mb_stripos($label, $term) === false) {
            continue;
        }
        if($onlyValues === null AND $maxOptions > 0 AND count($results) >= $maxOptions) {
            $more = true;
            break;
        }
        $result = array('value' => (string) $option, 'label' => $label);
        if($contains) {
            $result['contains'] = true;
        }
        $results[] = $result;
    }
    return array('options' => $results, 'more' => $more);
}

/**
 * The values stored in an element's field in some entries, each one on its own. A value that holds several, such as a checkbox
 * series' or a multi-select list's, is split into them, and so is a linked element's list of entry ids. Only the entries the
 * user can see are read, as for the values filters offer, see formulize_filterValuesScope().
 *
 * @param object $elementObject The element
 * @param string $entryIdsSQL A query selecting entry ids in the element's form, from formulize_listEntriesSQLForColumn()
 * @param bool $splitOnCommas Optional. Split on commas too, for a linked element, which can store its entry ids as ,1,2,
 * @return array The distinct values
 * @formulizeElement $elementObject one
 */
function formulize_storedValuePartsInEntries($elementObject, $entryIdsSQL, $splitOnCommas=false) {
    static $cachedParts = array();
    $cacheKey = $elementObject->getVar('ele_id').'-'.md5($entryIdsSQL).'-'.($splitOnCommas ? 1 : 0);
    if(isset($cachedParts[$cacheKey])) {
        return $cachedParts[$cacheKey];
    }
    list($groupScopeGroups, $scopeUids) = formulize_filterValuesScope($elementObject->getVar('id_form'));
    $dataHandler = new formulizeDataHandler($elementObject->getVar('id_form'));
    $storedValues = $dataHandler->findDistinctValuesForField($elementObject->getVar('ele_handle'), '', 0, $groupScopeGroups, $scopeUids, true, $entryIdsSQL);
    $parts = array();
    foreach((array) $storedValues as $storedValue) {
        foreach(explode('*=+*:', trim((string) $storedValue, '*=+*:')) as $part) {
            foreach($splitOnCommas ? explode(',', trim($part, ',')) : array($part) as $onePart) {
                if($onePart !== '') {
                    $parts[$onePart] = $onePart;
                }
            }
        }
    }
    $cachedParts[$cacheKey] = array_values($parts);
    return $cachedParts[$cacheKey];
}

/**
 * Which entries in a form a filter can take its values from, for the current user: the entries of their groups, if they
 * can only see their groups' entries, or their own, if they can only see their own. Nothing limits them if they can see
 * every entry. The result is for the data handler's findAllValuesForField() and the like.
 *
 * @param int $fid The form
 * @return array The group ids, and the user ids, that limit the entries. Both are empty when nothing limits them.
 */
function formulize_filterValuesScope($fid) {
    $gperm_handler = xoops_gethandler('groupperm');
    global $xoopsUser;
    $groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
    $groupScopeGroups = array();
    $scopeUids = array();
    if(!$gperm_handler->checkRight("view_globalscope", $fid, $groups, getFormulizeModId())) {
        $groupScopeGroups = getGroupScopeGroups($fid, $groups);
        if(count($groupScopeGroups)==0) {
            $scopeUids[] = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
        }
    }
    return array($groupScopeGroups, $scopeUids);
}

/**
 * The option a filter offers for a value that was stored in an entry. Markup is taken out, and if there is
 * <span class='formulize-filter-value'>Text</span> in the value, that text is the option. The option is escaped for HTML,
 * and when that makes it different from the value, it's marked NOQSFEQUALS, so a search for it matches the value as
 * contained in the field rather than equal to it.
 *
 * @param string $value The value, with any HTML entities it was stored with decoded
 * @return string The option
 */
function formulize_filterOptionForValue($value) {
    if($pos = strpos($value, "formulize-filter-value")) {
        $startPos = strpos($value, '>', $pos);
        $endPos = strpos($value, '<', $startPos);
        return 'NOQSFEQUALS'.htmlspecialchars(strip_tags(substr($value, $startPos+1, $endPos-$startPos-1)), ENT_QUOTES);
    }
    $option = htmlspecialchars(strip_tags($value), ENT_QUOTES);
    return $option != $value ? 'NOQSFEQUALS'.$option : $option;
}

/**
 * The options a filter on an element offers: the element's own options, along with what people typed into its Other box,
 * the entries a linked element points to, the users a user list can name, or failing those, the values stored in the
 * entries the current user can see. Metadata
 * fields get theirs from formulize_getMetadataFilterOptions(). Used by buildFilter(), and by the Search box, which
 * asks for the options that match what someone has typed.
 *
 * @param object|false $elementObject The element, or false for a metadata field
 * @param string|int $element_identifier What buildFilter() was given: an element id, handle, or a metadata field name
 * @param int $metadataFid The form a metadata field belongs to
 * @param array|bool $limit Deprecated, see buildFilter()
 * @param bool $subfilter Experimental, see buildFilter()
 * @param int $linked_ele_id Experimental, see buildFilter()
 * @param int $linked_data_id Experimental, see buildFilter()
 * @param string $term Optional. Only the values that contain this. Where the values come from the database, the database does the matching.
 * @param int $maxOptions Optional. At most this many values are read from the database, where they come from there. 0 means no limit.
 * @param string $entryIdsSQL Optional. A query selecting entry ids in the element's form, from formulize_listEntriesSQLForColumn(). Only the
 * options that some of those entries have are offered: the entries a list is showing, so its filters don't offer values that would empty it.
 * The options are still the ones described above, so this only ever takes options away.
 * @return array The options (keyed by value), a flag saying whether the label to show is the key ('') or the value ('entryid', 'uid', or 'shown' for a date or time, whose label is the value as a list shows it), and the element's ui text
 */
function formulize_gatherFilterOptions($elementObject, $element_identifier, $metadataFid=0, $limit=false, $subfilter=false, $linked_ele_id=0, $linked_data_id=0, $term='', $maxOptions=0, $entryIdsSQL='') {
    global $xoopsDB;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $useValue = "";
    $ele_uitext = array();
    // metadata fields (creation_uid, mod_uid, etc.) have no element object behind them,
    // so source their filter options separately and skip all the element-specific logic below
    if(isMetaDataField($element_identifier)) {
    	$ele_uitext = array();
    	list($options, $useValue) = formulize_getMetadataFilterOptions($element_identifier, $metadataFid, $entryIdsSQL);
    } else {
					// Ask the element type itself what its filter options are, rather than switching on
					// the ele_type string here. That way custom element types that extend a built-in
					// type inherit the right behaviour automatically, and types whose stored values are
					// codes (yn) can return the human readable options they want users to search on.
					// the true flag makes the handler optional: if the element type has no class file (a custom
					// type that was removed, for instance) we get false back instead of a fatal error, and the
					// fallbacks below apply
					$optionsHandler = xoops_getmodulehandler($elementObject->getVar('ele_type').'Element', 'formulize', true);
					$ele_value = $elementObject->getVar('ele_value'); // element classes present ele_value in its current structure, migrating legacy stored structures if necessary (see the checkbox element's getVar)
					$ele_uitext = $elementObject->getVar('ele_uitext');
					$options = ($optionsHandler AND method_exists($optionsHandler, 'getFilterOptions')) ? $optionsHandler->getFilterOptions($elementObject) : array();
					// the Other option itself isn't something to filter on, but what people typed into its box is, and that's added below
					$hasOtherOption = false;
					if(is_array($options)) {
						foreach($options as $checkThisKey=>$checkThisValue) {
							if(strstr($checkThisKey, "{OTHER|")) {
								unset($options[$checkThisKey]);
								$hasOtherOption = true;
							}
						}
					}
					// the element's own options, such as a dropdown's or a checkbox series', are kept only if some of the entries have them.
					// A user list names the users it offers with a {FULLNAMES} or {USERNAMES} option, and is dealt with below
					if($entryIdsSQL AND is_array($options) AND $options AND key($options) !== "{FULLNAMES}" AND key($options) !== "{USERNAMES}") {
							$elementTypeHandler = xoops_getmodulehandler($elementObject->getVar('ele_type').'Element', 'formulize', true);
							$elementTypeHandler = $elementTypeHandler ? $elementTypeHandler : xoops_getmodulehandler('elements', 'formulize');
							$options = $elementTypeHandler->filterOptionsPresentInValues($options, formulize_storedValuePartsInEntries($elementObject, $entryIdsSQL), $elementObject);
					}

					$useValue = ""; // flag to indicate if the value should be used for the label that users see, otherwise we use the key

					// if the $options is from a linked selectbox, then figure that out and gather the possible values
					// only linked selectboxes have this string in their options field
					$isLinkedSource = false;
					if (is_string($options) AND strstr($options, "#*=:*")) {
							$isLinkedSource = true;
							$boxproperties = formulize_linkedSourceParts($options);
							$source_form_id = $boxproperties[0];
							$source_element_handle = $boxproperties[1];

							// process the limits
							$limitConditionTable = "";
							$limitConditionWhere = "";
							// NOTE: LIMIT['ELE_ID'] MUST BE THE HANDLE OF THE ELEMENT, NOT THE ELEMENT ID...THIS OBSCURE FEATURE ONLY USED IN THE MAP SITE WAS NOT UPDATED FOR 3.1...AS LONG AS ELEMENT HANDLES ARE NOT CUSTOMIZED, THIS SHOULD NOT BE A PROBLEM
							if (is_array($limit)) {
									//$limitCondition = $limit['ele_id'] . "/**/" . $limit['term'];
									//$limitCondition .= isset($limit['operator']) ? "/**/" . $limit['operator'] : "";
									$limitOperator = isset($limit['operator']) ? $limit['operator'] : " LIKE ";
									$likebits = (strstr($limitOperator, "LIKE") AND substr($limit['term'], 0, 1) != "%" AND substr($limit['term'], -1) != "%") ? "%" : "";
									$limitConditionWhere = " WHERE t1`".$limit['ele_id']."` ".$limitOperator." '$likebits".formulize_db_escape($limit['term'])."$likebits' ";
							} elseif ($subfilter) { // for subfilters, we're jumping back to another form to get the values, hence the join
									$linkedSourceElementObject = $element_handler->get($linked_ele_id);
									$linkedSourceElementEleValue = $linkedSourceElementObject->getVar('ele_value');
									// first part will be the form id of the source form, second part will be the element handle in that form
									$linkedSourceElementEleValueParts = formulize_linkedSourceParts($linkedSourceElementEleValue[2]);
									$linkedFormObject = $form_handler->get($linkedSourceElementEleValueParts[0]);
									$limitConditionTable = ", ".$xoopsDB->prefix("formulize_".$linkedFormObject->getVar('form_handle'))." as t2 ";
									$limitConditionWhere = " WHERE t1.`$linked_ele_id` LIKE CONCAT('%',t2.entry_id,'%') AND t2.`".$linkedSourceElementEleValueParts[1]."` LIKE '%".formulize_db_escape($_POST[$linked_data_id])."%'";
							}
							unset($options);
							$options = array();

							$conditionsfilter = "";
							$conditionsfilter_oom = "";
							$extra_clause = "";
							$directLimit = "";
							if($elementFormObject = $form_handler->get($elementObject->getVar('id_form'))) {
									global $xoopsUser;
									$fakeOwnerUid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
									// there is no entry here, so leave out conditions that read one, and keep {USER} and the like, which the form applies too
									list($linkConditions) = formulize_conditionsWithoutEntryReferences(isset($ele_value[5]) ? $ele_value[5] : array());
									list($conditionsfilter, $conditionsfilter_oom, $parentFormFrom) = buildConditionsFilterSQL($linkConditions, $source_form_id, 'new', $fakeOwnerUid, $elementFormObject, "t1");
									// the options can also be limited to the values picked in another element, the same as in the form
										if(($limitEntryIds = formulize_optionsLimitByElementValues($ele_value, false, $fakeOwnerUid, $elementFormObject)) !== false) {
											$directLimit = " AND t1.entry_id IN (".implode(",", $limitEntryIds).") ";
										}
										// only the source entries that the entries asked about point to. Done here, before any LIMIT, so as many are offered as there
										// would be. A snapshot list holds the text of its options rather than entry ids, so its options are compared with the text, below
										if($entryIdsSQL AND empty($ele_value['snapshot'])) {
											$pointedToIds = array();
											foreach(formulize_storedValuePartsInEntries($elementObject, $entryIdsSQL, true) as $pointedToId) {
												if(is_numeric($pointedToId) AND intval($pointedToId) > 0) {
													$pointedToIds[intval($pointedToId)] = intval($pointedToId);
												}
											}
											$directLimit .= " AND t1.entry_id IN (".($pointedToIds ? implode(",", $pointedToIds) : "0").") ";
										}
									$sourceEntryIdsForFilters = array(); // filters never have any preselected values from the database
									list($sourceEntrySafetyNetStart, $sourceEntrySafetyNetEnd) = prepareLinkedElementSafetyNets($sourceEntryIdsForFilters);
									$ele_value['formlink_useonlyusersentries'] = isset($ele_value['formlink_useonlyusersentries']) ? $ele_value['formlink_useonlyusersentries'] : 0;
									if(anySelectElementType($elementObject->getVar('ele_type'))) {
										$pgroupsfilter = prepareLinkedElementGroupFilter($source_form_id, $ele_value[3], $ele_value[4], $ele_value[6], $ele_value['formlink_useonlyusersentries']);
									} else {
										$pgroupsfilter = prepareLinkedElementGroupFilter($source_form_id, $ele_value['formlink_scope'], $ele_value['checkbox_scopelimit'], $ele_value['checkbox_formlink_anyorall'], $ele_value['formlink_useonlyusersentries']);
									}
									$extra_clause = prepareLinkedElementExtraClause($pgroupsfilter, $parentFormFrom, $sourceEntrySafetyNetStart);
									$limitConditionWhere = substr($limitConditionWhere, 7); // cut off the WHERE in this clause, because the extra_clause already intros it
							}

							$sourceFormObject = $form_handler->get($source_form_id);

							// if no extra elements are selected for display as a form element, then display the linked element
							$linked_columns = array($boxproperties[1]);
							if (formulize_altColumnsAreInEffect($ele_value[EV_MULTIPLE_FORM_COLUMNS] ?? null)) {
									if($sourceElementObject = $element_handler->get($source_element_handle)) {
											$form_handler = xoops_getmodulehandler('forms', 'formulize');
											$sourceFormObject = $form_handler->get($sourceElementObject->getVar('id_form'));
											$altColumns = convertElementIdsToElementHandles($ele_value[EV_MULTIPLE_FORM_COLUMNS], $sourceFormObject->getVar('id_form'));
											// remove empty entries, which can happen if an element referenced here no longer exists, and reindex, because the columns are read back positionally below
											$altColumns = array_values(array_filter($altColumns));
											if(!empty($altColumns)) { // if none of the alternate columns still exist, leave linked_columns as the linked element's own source column
													$linked_columns = $altColumns;
											}
									}
							}


							$select_column = '';
							if(count($linked_columns)==1) {
									$select_column = "distinct(".formulize_fieldValueSQL($linked_columns[0], 't1').")";
							} else {
									for($i=0;isset($linked_columns[$i]);$i++) {
											$select_column .= ', '.formulize_fieldValueSQL($linked_columns[$i], 't1');
									}
									$select_column = trim($select_column, ",");
							}

							// setup the sort order based on ele_value[12], which is an element id number
							$sortOrder = $ele_value[15] == 2 ? " DESC" : "ASC";
							if($ele_value[12]=="none" OR !$ele_value[12]) {
								$sortOrderClause = " ORDER BY t1.`$source_element_handle` $sortOrder";
							} else {
								list($sortHandle) = convertElementIdsToElementHandles(array($ele_value[12]), $sourceFormObject->getVar('id_form'));
								$sortOrderClause = " ORDER BY t1.`$sortHandle` $sortOrder";
							}

							// a term to match is matched by the database, when the columns shown hold text rather than references to
							// other entries or users, which only mean something once prepvalues() has turned them into names
							$whereClauses = "$extra_clause $conditionsfilter $conditionsfilter_oom $limitConditionWhere $directLimit";
							// with no term, only so many are wanted, and the database can stop there. With a term the database
							// can't match, every value has to be read, for the term to be matched once they're names.
							$termLimit = ((string) $term === '' AND intval($maxOptions) > 0) ? " LIMIT ".intval($maxOptions) : "";
							if((string) $term !== '') {
									$termMatches = array();
									// the term is matched as it is, so its own % and _ are not wildcards
									$likeTerm = formulize_db_escape(str_replace(array("\\", "%", "_"), array("\\\\", "\\%", "\\_"), (string) $term));
									foreach($linked_columns as $linkedColumn) {
											$linkedColumnObject = $element_handler->get($linkedColumn);
											if(!$linkedColumnObject OR $linkedColumnObject->isLinked OR formulize_elementTypeHasFormula($linkedColumnObject)) {
													$termMatches = array();
													break;
											}
											$termMatches[] = formulize_fieldValueSQL($linkedColumn, 't1')." LIKE '%$likeTerm%'";
									}
									if($termMatches) {
											$whereClauses .= (stristr($whereClauses, 'WHERE') ? " AND " : " WHERE ")."(".implode(" OR ", $termMatches).")";
											$termLimit = intval($maxOptions) > 0 ? " LIMIT ".intval($maxOptions) : "";
									}
							}
							if ($dataResult = $xoopsDB->query("SELECT $select_column, t1.entry_id FROM ".$xoopsDB->prefix("formulize_".$sourceFormObject->getVar('form_handle'))." as t1 $limitConditionTable $whereClauses $sortOrderClause$termLimit")) {
									$useValue = 'entryid';
									// a snapshot list saves the text of the option rather than the entry id, so the text is what to search for
									$isSnapshot = !empty($ele_value['snapshot']);
									$linked_column_count = count((array) $linked_columns);
									// an option is plain text, so a column that stores HTML gives its text without the tags. Not for a snapshot
									// list, where the label is matched against the stored text, tags and all
									$linkedColumnsStoreHtml = $isSnapshot ? array() : array_map('formulize_elementStoresHtml', (array) $linked_columns);
									// files are listed by name. Not for a snapshot list, for the same reason
									$linkedFileElements = array();
									foreach(($isSnapshot ? array() : $linked_columns) as $linked_column_index => $linkedColumn) {
											$linkedColumnObject = $element_handler->get($linkedColumn);
											if($linkedColumnObject AND elementTypeIsOrExtends($linkedColumnObject->getVar('ele_type'), 'fileUpload')) {
													$linkedFileElements[$linked_column_index] = $linkedColumnObject;
											}
									}
									$fileUploadHandler = xoops_getmodulehandler('fileUploadElement', 'formulize');
									while ($dataRow = $xoopsDB->fetchRow($dataResult)) {
											$linked_column_values = array();
											foreach (range(0, ($linked_column_count-1)) as $linked_column_index) {
													$linked_value = '';
													if(isset($linkedFileElements[$linked_column_index])) {
															$linkedFile = $fileUploadHandler->getFileForLinkedOption($linkedFileElements[$linked_column_index], $dataRow[$linked_column_count], $dataRow[$linked_column_index]);
															$linked_value = $linkedFile['name'];
													} elseif ($dataRow[$linked_column_index] !== "") {
															$linked_value = prepvalues($dataRow[$linked_column_index], $linked_columns[$linked_column_index], $dataRow[$linked_column_count]);
															$linked_value = $linked_value[0];
													}
													if(!empty($linkedColumnsStoreHtml[$linked_column_index]) AND is_string($linked_value)) {
															$linked_value = strip_tags(undoAllHTMLChars($linked_value));
													}
													if($linked_value != '' OR is_numeric($linked_value)) {
															$linked_column_values[] = $linked_value;
													}
											}
											if(count((array) $linked_column_values)>0) {
													$label = implode(" | ", $linked_column_values);
													if($isSnapshot) {
															// text that would be escaped can't be matched with equals, so it is matched as contained in the field, as stored values are below
															$value = htmlspecialchars(strip_tags($label), ENT_QUOTES);
															$options[($value != $label ? 'NOQSFEQUALS' : '').$value] = $label;
													} else {
															$options[$dataRow[$linked_column_count]] = $label;
													}
											}
									}
									// Two source entries can show the same text. The form offers only one of them, but saved entries can point
									// at either, so each one is offered here, with its entry id after the text, to tell them apart.
								if(!$isSnapshot) {
										$labelCounts = array_count_values(array_map('strval', $options));
										foreach($options as $sourceEntryId=>$label) {
												if($labelCounts[(string) $label] > 1) {
														$options[$sourceEntryId] = sprintf(_formulize_QSF_DUPLICATE_LABEL, $label, $sourceEntryId);
												}
										}
								} elseif($entryIdsSQL) {
										$storedTexts = array();
										foreach(formulize_storedValuePartsInEntries($elementObject, $entryIdsSQL) as $storedText) {
												$storedTexts[undoAllHTMLChars((string) $storedText, ENT_QUOTES)] = true;
										}
										foreach($options as $optionValue=>$label) {
												if(!isset($storedTexts[undoAllHTMLChars((string) $label, ENT_QUOTES)])) {
														unset($options[$optionValue]);
												}
										}
								}
							}
					}

					// a linked list's options are the source entries the form would offer, so if there are none, there are none.
					// The values stored in this form are entry ids, which mean nothing as options.
					if(!$options AND !$isLinkedSource) {
							// figure out the distinct values for this field, use those instead
							// strip out HTML. Or, if there is <span class='formulize-filter-value'>Text</span> present in the value, use that marked up value instead.
							// only show the user values that match their visibility settings
							list($groupScopeGroups, $scopeUids) = formulize_filterValuesScope($elementObject->getVar('id_form'));
							$dataHandler = new formulizeDataHandler($elementObject->getVar('id_form'));
							// Dates and times are stored one way and shown another, ie: 17:30:00 is shown as 5:30pm. So their label is the value the way
							// a list shows it, and the value stays as it's stored, which is what a search for it with = compares. What's typed is matched
							// with the label, by formulize_getQuickSearchOptions(), so the database can't match it, and every distinct value is read.
							$showsValuesItsOwnWay = (elementTypeIsOrExtends($elementObject, 'date') OR elementTypeIsOrExtends($elementObject, 'time'));
							// if no groups passed and no scope uids passed, then it just gets everything
							if($showsValuesItsOwnWay) {
									$options = $dataHandler->findDistinctValuesForField($elementObject->getVar('ele_handle'), '', 0, $groupScopeGroups, $scopeUids, true, $entryIdsSQL);
							} elseif((string) $term !== '' OR intval($maxOptions) > 0) {
									// only the values that match, and only so many: the Search box asks for these as someone types
									$options = $dataHandler->findDistinctValuesForField($elementObject->getVar('ele_handle'), $term, $maxOptions, $groupScopeGroups, $scopeUids, true, $entryIdsSQL);
							} else {
									$options = $dataHandler->findAllValuesForField($elementObject->getVar('ele_handle'),'ASC',$groupScopeGroups,$scopeUids,true,$entryIdsSQL);// the true forces per group filters to be respected
							}
							$options = is_array($options) ? array_unique($options) : array();
							$parsedOptions = array();
							$elementTypeHandler = $showsValuesItsOwnWay ? xoops_getmodulehandler($elementObject->getVar('ele_type').'Element', 'formulize') : null;
							foreach($options as $option) {
									$option = undoAllHTMLChars($option, ENT_QUOTES);
									if($option === "") { continue; } // skip blanks. {BLANK} is an option already.
									if($showsValuesItsOwnWay) {
											$parsedOptions[htmlspecialchars($option, ENT_QUOTES)] = $elementTypeHandler->prepareDataForDataset($option, $elementObject->getVar('ele_handle'), 0);
											$useValue = 'shown';
											continue;
									}
									$candidateOption = formulize_filterOptionForValue($option);
									if(!isset($parsedOptions[$candidateOption])) {
											$parsedOptions[$candidateOption] = 0;
									}
							}
							$options = $parsedOptions;
					}

					// what people typed into the Other box, in the entries the user can see, is offered after the element's own options
					if($hasOtherOption AND is_array($options)) {
							list($groupScopeGroups, $scopeUids) = formulize_filterValuesScope($elementObject->getVar('id_form'));
							$dataHandler = new formulizeDataHandler($elementObject->getVar('id_form'));
							$otherTexts = $dataHandler->findDistinctOtherTextsForElement($elementObject->getVar('ele_handle'), $term, $maxOptions, $groupScopeGroups, $scopeUids, true, $entryIdsSQL);
							foreach((array) $otherTexts as $otherText) {
									$otherText = undoAllHTMLChars($otherText, ENT_QUOTES);
									if($otherText === '') { continue; }
									$candidateOption = formulize_filterOptionForValue($otherText);
									if(!isset($options[$candidateOption])) { // text that's the same as one of the options is that option
											$options[$candidateOption] = 0;
									}
							}
					}

					// a user list offers the users the form would offer the current user, see formulize_userListNames()
					if (is_array($options) AND (key($options) === "{FULLNAMES}" OR key($options) === "{USERNAMES}")) {
							$nametype = key($options) === "{FULLNAMES}" ? "name" : "uname";
							global $xoopsUser;
							$declaredUsersGroups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
							$currentUid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
								$limitUserIds = formulize_optionsLimitByElementValues($ele_value, false, $currentUid, $form_handler->get($elementObject->getVar('id_form')), true);
								// only the users that the entries asked about name
								$namedUserIds = false;
								if ($entryIdsSQL) {
										$namedUserIds = array();
										foreach (formulize_storedValuePartsInEntries($elementObject, $entryIdsSQL) as $namedUserId) {
												$namedUserIds[intval($namedUserId)] = true;
										}
								}
								$options = array();
								foreach (formulize_userListNames($ele_value, $nametype, $declaredUsersGroups) as $auid=>$aname) {
										if ($limitUserIds !== false AND !in_array(intval($auid), $limitUserIds)) { continue; }
										if ($namedUserIds !== false AND !isset($namedUserIds[intval($auid)])) { continue; }
									$options[$auid] = $aname;
							}
							$useValue = 'uid';
							natcasesort($options);
					}
    } // end of element-specific filter option building (metadata fields handled in the branch above)
    return array($options, $useValue, $ele_uitext);
}

/**
 * Build a dropdown filter that can be used in a form. Normally used to make quick search filters for a list of entries.
 *
 * The options in the filter are determined based on the options for the specified element, or the values stored in all entries in the database if the element does not have defined values (ie: if it's not a radio button series, etc)
 *
 * @param string $id - The value of the name attribute in the markup for the filter we're creating. This will be used in POST when the filter value is submitted back to the server
 * @param string|int|object $element_identifier - The element ID, handle or object that we're making a filter based on
 * @param string $defaultText - Optional. Any default text that should be used as the first value in a dropdown list, ie: Choose an option
 * @param string $formDOMId - The id attirbute of a form element in the DOM which should be submitted when the selected value changes (if it is a dropdown filter for example). Or "{listofentries}" if the filter is being created for a standard list of entries, and the list should reload when the selected value changes. Leave blank to have no automatic submission on change.
 * @param mixed $defaultValue - The value in the filter that should be selected/shown by default
 * @param bool $subfilter - Experimental. A flag to indicate if the filter is the child of another filter, like a province-city set of filters
 * @param int $linked_ele_id - Experimental. Only used with subfilters
 * @param int $linked_data_id - Experimental. Only used with subfilters.
 * @param bool $limit - Deprecated. Used to be used in cases where the element is a linked selectbox, then the values can be optionally limited based on values in another field in each entry that underlies the link. ie: build a filter with the names of all activity entries, but limit it to activity entries where the date of the activity is 2007. See inline code comments for more detail.
 * @param bool $multi - A flag used to indicate if the filter should be a series of checkboxes for supporting multi value selections. Defaults to false.
 * should be returned as a checkbox series supporting multiple values
 * @param bool $negativeFilter - A flag used to indicate if the filter should be a "negative" filter, that selects which values to exclude instead of include.
 * @param int $metadataFid - The form id to use when $element_identifier is a metadata field (creation_uid, mod_uid, etc.), since metadata fields have no element object to derive the form from. Defaults to 0.
 * @param string $entryIdsSQL - Optional. A query selecting entry ids in the element's form, such as the entries a list is showing, from formulize_listEntriesSQLForColumn(). Only the options some of those entries have are shown, along with any that are selected now, so a choice in effect can always be seen and undone.
 * @return string HTML markup for the filter element, including necessary javascript to submit the form the filter is part of (based on formDOMid)
 * @formulizeElement $element_identifier one
 */
function buildFilter($id, $element_identifier, $defaultText="", $formDOMId="", $defaultValue=false, $subfilter=false, $linked_ele_id = 0, $linked_data_id=0, $limit=false, $multi=false, $negativeFilter=false, $metadataFid=0, $entryIdsSQL='') {

    $multiCounter = $multi ? formulize_nextOrsetNumber() : 0;

    $counter = -1;

    // Changes made to allow the linking of one filter to another. This is acheieved as follows:
    // 1. Create a formulize form for managing the Main Filter List (form M)
    // 2. Create a formulize form for managing the Sub Filter list (form S), which includes a linked element to the data in form M,
    //    so that relation between the Main Filter & Sub Filter data can be specified
    // 3. Create a formulize form for the data that the Main & SubFilter act upon (form D)
    ///
    // In such a case, the parameters have the following meaning:
    //  - $id is the element id of the field to be filtered in Form D
    //  - $element_identifier is also the element id of the field to be filtered in Form D
    //  - $subfilter specifies if this filter is a subfilter
    //  - $linked_ele_id specifies the ele_id of the Main Filter field as it appears in Form S
    //  - $linked_data_id specifies the ele_id of the Main Filter field as it appears in Form D

    /* limit params work as follows: (a limit is some property of a field in the source entry in a linked selectbox)
    $limit = false, or if used then it's an array with these params
    'ele_id' = the id of the element to pay attention to for the limit condition
    'term' = the term used to build the condition
    'operator' = the operator used to build the condition
 */

    // limits are very similar to subfilters in their effect, but subfilters are meant for situations where one filter influences another filter
    // subfilters are kind of like dynamic limits, where the limit condition is not specified until the parent filter is chosen.

    global $xoopsDB, $myts; // xoopsDB is required by q
    if (!$myts) {
        $myts =& MyTextSanitizer::getInstance();
    }
    $multiIdCounter = 1;
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $elementObject = (is_object($element_identifier) AND is_a($element_identifier, 'formulizeElement')) ? $element_identifier : $element_handler->get($element_identifier);

		if(!$elementObject AND !isMetaDataField($element_identifier)) {
			throw new Exception("No element found with the identifier: ".htmlspecialchars(strip_tags((string) $element_identifier)).", in 'buildFilter' function.");
		}

    $ORSETOperator = ($elementObject AND $elementObject->canHaveMultipleValues) ? '' : '='; // if the element supports multiple values, which are crammed into the same cell in the DB, then no equals operator... if the options are inclusive of one another, ie: active and inactive, then this isn't going to work cleanly! Metadata fields have no element object, so they use '='.

		$defaultValue = parseUserAndToday($defaultValue, $elementObject ? $elementObject->getVar('ele_handle') : $element_identifier);

    // Each checkbox filter's options form one set of OR'd conditions, named by $multiCounter so that sets from different
    // filters are combined with AND. The set is written ORSET12:, the form the search reads with any number of digits.
    // The older form, ORSET1, has no delimiter and the search reads exactly one character of it, so from the tenth
    // checkbox filter on a page (one is made for every column with a search other than a box) the set came out wrong.
    // Values in the older form, like ones in saved views, are rewritten in the new form as they're read here, so their
    // boxes come back ticked, and unticking them takes them out of the search.
    $orset = "ORSET$multiCounter:";
    $keyedOrset = function($value) {
        return is_string($value) ? preg_replace('/ORSET(\d)(?=[^:\d])/', 'ORSET$1:', $value) : $value;
    };
    $postedSearch = isset($_POST[$id]) ? (string) $keyedOrset($_POST[$id]) : '';
    $gotSearch = isset($_GET[$id]) ? (string) $keyedOrset($_GET[$id]) : '';
    if($multi) {
        $defaultValue = $keyedOrset($defaultValue);
    }

    if($multi) { // create the hidden field that will get the value assigned for submission
        $defaultHiddenValue = "";
        if(isset($_POST[$id])) {
            $defaultHiddenValue = htmlspecialchars(strip_tags($postedSearch), ENT_QUOTES);
        } elseif(isset($_GET[$id])) {
            $defaultHiddenValue = htmlspecialchars(strip_tags($gotSearch), ENT_QUOTES);
        } elseif($defaultValue) {
            if(is_string($defaultValue) AND substr($defaultValue,0,5)=="ORSET" AND substr($defaultValue, -2) == "//") {
                $defaultHiddenValue = $defaultValue;
            } elseif(is_string($defaultValue)) {
                $defaultHiddenValue = "$orset$ORSETOperator".$defaultValue."//";
            } elseif(is_array($defaultValue)) {
                foreach($defaultValue as $dv) {
                    $defaultHiddenValue .= "$orset$ORSETOperator".$dv."//";
                }
            }
        }
        // the options are laid out by CSS (formulize.css): columns of seven by default, or a single scrolling list when the filter is in a list column's search cell
        $filter = "<input type='hidden' name='$id' id='".$id."_hiddenMulti' value='".strip_tags(htmlspecialchars($defaultHiddenValue))."'>\n
        <div class='formulize-multifilter'><div class='formulize-multifilter-options'>\n";
    } else { // start the actual dropdown selectbox
        $filter = "<SELECT name=\"$id\" id=\"$id\"";
        if ($formDOMId == "{listofentries}") {
            $filter .= " onchange='javascript:showLoading();'"; // list of entries has a special javascript thing
        } elseif ($formDOMId) {
            $filter .= " onchange='javascript:document.$formDOMId.submit();'";
        }
        $filter .= ">\n";
    }

    if ($subfilter AND !(isset($_POST[$linked_data_id])) AND !(isset($_GET[$linked_data_id]))) {
        // If its a subfilter and the main filter is unselected, then put in 'Please select from above options first
        $filter .= $multi ? "<label class='formulize-multifilter-option formulize-multifilter-option-all' for='".$multiIdCounter."_".$id."'><input type='checkbox' name='".$multiIdCounter."_".$id."' id='".$multiIdCounter."_".$id."' value='none' onclick=\"jQuery('#".$id."_hiddenMulti').val('none');jQuery('.$id').each(function() { jQuery(this).removeAttr('checked') }); jQuery('#apply-button-".$id."').show(200);\"><span>Please select a primary filter first</span></label>\n" : "<option value=\"none\">Please select a primary filter first</option>\n";
    } else {
        // Either it is not a subfilter, or it is a subfilter with the linked values set
        if ($formDOMId == "{listofentries}") {
            $defaultText = !$defaultText ? _AM_FORMLINK_PICK : $defaultText;
            // must not pass back a value when we're putting a filter on the list of entries page
            $checked = ((!isset($_POST[$id]) OR $_POST[$id] == '') AND (!isset($_GET[$id]) OR $_GET[$id] == '')) ? "checked" : "";
            $filter .= $multi ? "<label class='formulize-multifilter-option formulize-multifilter-option-all' for='".$multiIdCounter."_".$id."'><input type='checkbox' name='".$multiIdCounter."_".$id."' id='".$multiIdCounter."_".$id."' value='' $checked onclick=\"jQuery('#".$id."_hiddenMulti').val('');jQuery('.$id').each(function() { jQuery(this).removeAttr('checked') }); jQuery('#apply-button-".$id."').show(200);\"><span>$defaultText</span></label>\n" : "<option value=\"\">".$defaultText."</option>\n";
            // add {BLANK} option if we're doing this for a QSF filter in a list of entries page
            if($defaultText == _formulize_QSF_DefaultText) {
                $multiIdCounter++;
                $counter++;
                $checked = "";
                $selected = "";
                $checkboxOption = "$orset={BLANK}//";
                if(isset($_POST[$id])) {
                    $checked = strstr($postedSearch, $checkboxOption) ? "checked" : "";
                    $selected = $_POST[$id] === 'qsf_0_{BLANK}' ? "selected" : "";
                }
                $filter .= $multi ? "<label class='formulize-multifilter-option' for='".$multiIdCounter."_".$id."'><input type='checkbox' name='".$multiIdCounter."_".$id."' id='".$multiIdCounter."_".$id."' class='$id' value='".$checkboxOption."' $checked onclick=\"if(jQuery(this).attr('checked')) { jQuery('#".$id."_hiddenMulti').val(jQuery('#".$id."_hiddenMulti').val()+'".$checkboxOption."'); } else { jQuery('#".$id."_hiddenMulti').val(jQuery('#".$id."_hiddenMulti').val().replace('".$checkboxOption."', '')); } jQuery('#1_".$id."').removeAttr('checked'); jQuery('#apply-button-".$id."').show(200);\"><span>"._SHOW_BLANKS."</span></label>\n" : "<option value=\"qsf_".$counter."_{BLANK}\" $selected>"._SHOW_BLANKS."</option>\n";
            }
        } else {
            // not a filter for core use on list of entries screen, so if multi, set default text to "Any", otherwise use the "Choose an option" default, unless the user has specified something
            $defaultText = ($multi AND !$defaultText) ? _formulize_QSF_DefaultText : $defaultText;
            $defaultText = !$defaultText ? _AM_FORMLINK_PICK : $defaultText;
            $checked = "";
            // no form submission...
            if(!isset($_POST[$id]) AND !isset($_GET[$id])) {
                // there's no particular default specified, or we're simply going to set to whatever the user chooses on subsequent loads
                if(!$defaultValue OR $defaultValue === true) {
                    $checked = "checked";
                }
            // there is a form submission... check for "none" being checked
            } elseif($_POST[$id] == "none" OR $_GET[$id] == "none") {
                $checked = "checked";
            }
            $filter .= $multi ? "<label class='formulize-multifilter-option formulize-multifilter-option-all' for='".$multiIdCounter."_".$id."'><input type='checkbox' name='".$multiIdCounter."_".$id."' id='".$multiIdCounter."_".$id."' value='none' $checked onclick=\"jQuery('#".$id."_hiddenMulti').val('none');jQuery('.$id').each(function() { jQuery(this).removeAttr('checked') }); jQuery('#apply-button-".$id."').show(200);\"><span>$defaultText</span></label>\n" :"<option value=\"none\">".$defaultText."</option>\n";
        }

        list($options, $useValue, $ele_uitext) = formulize_gatherFilterOptions($elementObject, $element_identifier, $metadataFid, $limit, $subfilter, $linked_ele_id, $linked_data_id);
        // The options some of the entries have. Every option is still gone through below, so each one keeps the position it has
        // always had, which some selections are made by, and the ones not in the entries are left out unless they're selected.
        $optionsInEntries = false;
        if($entryIdsSQL) {
            list($optionsInEntries) = formulize_gatherFilterOptions($elementObject, $element_identifier, $metadataFid, $limit, $subfilter, $linked_ele_id, $linked_data_id, entryIdsSQL: $entryIdsSQL);
            $optionsInEntries = is_array($optionsInEntries) ? $optionsInEntries : array();
        }

        $counter++;
        $anythingChecked = false;
        foreach ($options as $option=>$option_value) {

            $multiIdCounter++;
            $selected = "";
            $leaveOutUnlessSelected = ($optionsInEntries !== false AND !array_key_exists($option, $optionsInEntries));
            // A label that is a value, rather than the option itself, is the text of another form's entry or a user's
            // name, which anyone could have typed, so it is escaped, once. The other options are already escaped by
            // formulize_gatherFilterOptions(), or are the ones a webmaster wrote for the element, which are left alone.
            $labeloption = $useValue ? $myts->htmlSpecialChars(undoAllHTMLChars((string) $option_value)) : $option;
            $labeloption = str_replace('NOQSFEQUALS','',$labeloption); // When the special flag is being used to override equals operator for searches, we must not show the flag! Super kludgey, but it's such a nested exception, hard to make generalized and only takes a couple lines to handle like this
            $labeloption = formulize_handleRandomAndDateText(formulize_swapUIText($labeloption, $ele_uitext));
						if($labeloption === '') {
							continue;
						}
						if($negativeFilter) {
							$labeloption = _formulize_NEGATIVEFILTER.$labeloption;
							$option = "!".$option;
						}
            if (is_array($defaultValue)) {
                if($multi) {
                    $checked = "";
                    if($_POST[$id] != "none" AND $_GET[$id] != "none") {
                        $checked = (strstr($postedSearch, "$orset$ORSETOperator".$option."//") OR strstr($gotSearch, "$orset$ORSETOperator".$option."//")) ? "checked" : "";
                        $anythingChecked = $checked ? true : $anythingChecked;
                        $checked = (!$anythingChecked AND in_array($option, $defaultValue)) ? "checked" : $checked;
                    }
                    if($leaveOutUnlessSelected AND !$checked) {
                        $counter++;
                        continue;
                    }
                    // the script reads the box's own value, because a value written into the script would be decoded back
                    // into quotes in the attribute, and could end the script's string and run as code
                    $filter .= "<label class='formulize-multifilter-option' for='".$multiIdCounter."_".$id."'><input type='checkbox' name='".$multiIdCounter."_".$id."' id='".$multiIdCounter."_".$id."' class='$id' value='".$option."' $checked onclick=\"if(jQuery(this).attr('checked')) { jQuery('#".$id."_hiddenMulti').val(jQuery('#".$id."_hiddenMulti').val()+'$orset$ORSETOperator'+this.value+'//'); } else { jQuery('#".$id."_hiddenMulti').val(jQuery('#".$id."_hiddenMulti').val().replace('$orset$ORSETOperator'+this.value+'//', '')); } jQuery('#1_".$id."').removeAttr('checked'); jQuery('#apply-button-".$id."').show(200);\"><span>".$labeloption."</span></label>\n";
                } else {
                    $selected = ($_POST[$id] == $option OR $_GET[$id] == $option) ? "selected" : "";
                    $selected = (!$selected AND in_array($option, $defaultValue)) ? "selected" : $selected;
                    if($leaveOutUnlessSelected AND !$selected) {
                        $counter++;
                        continue;
                    }
                    $filter .= "<option value=\"" . $option . "\" $selected>" . $labeloption . "</option>\n";
                }
            } else {
                if (preg_match('/\{OTHER\|+[0-9]+\}/', $option)) {
                    $option = str_replace(":", "", _formulize_OPT_OTHER);
                }
                if($multi) {
                    $option = "$orset$ORSETOperator".$option."//";
                }
                if ((isset($_POST[$id]) OR isset($_GET[$id])) AND $defaultValue !== false) {
                    if ($formDOMId == "{listofentries}") {
                        if($multi AND strstr("$orset$ORSETOperator".$defaultValue."//", $option)) { // the whole overrides as counter idea... so old, multi filters are not going to work with that...
                            $selected = "checked";
                        } elseif ( (is_numeric($defaultValue) AND $defaultValue == $counter) OR (!is_numeric($defaultValue) AND ($defaultValue === $option OR $defaultValue === '='.$option)) ) {
                            $selected = "selected";
                        }
                    } else {
                        if($multi AND (strstr($postedSearch, $option) OR strstr($gotSearch, $option))) {
                            $selected = "checked";
                        } elseif($_POST[$id] == $option OR $_GET[$id] == $option) {
                           $selected = "selected";
                        }
                    }
                } elseif($defaultValue) {
                    if($multi AND ($option == $defaultValue OR $labeloption == $defaultValue)) {
                        $selected = "checked";
                    } elseif($option == $defaultValue) {
                        $selected = "selected";
                    }
                }
                if($leaveOutUnlessSelected AND !$selected) {
                    $counter++;
                    continue;
                }
                if ($formDOMId == "{listofentries}" AND !$multi) {
                    // need to pass this stupid thing back because we can't compare the option and the contents of $_POST...a typing problem in PHP??!!
                    $option = "qsf_".$counter."_$option";
                }
                if($multi) {
                    // the box's value is the whole search for it, which the script reads rather than having it written in. See above.
                    $filter .= "<label class='formulize-multifilter-option' for='".$multiIdCounter."_".$id."'><input type='checkbox' name='".$multiIdCounter."_".$id."' id='".$multiIdCounter."_".$id."' class='$id' value='".$option."' $selected onclick=\"if(jQuery(this).attr('checked')) { jQuery('#".$id."_hiddenMulti').val(jQuery('#".$id."_hiddenMulti').val()+this.value); } else { jQuery('#".$id."_hiddenMulti').val(jQuery('#".$id."_hiddenMulti').val().replace(this.value, '')); } jQuery('#1_".$id."').removeAttr('checked'); jQuery('#apply-button-".$id."').show(200);\"><span>".$labeloption."</span></label>\n";
                } else {
                    $filter .= "<option value=\"$option\" $selected>".$labeloption."</option>\n";
                }
            }
            $counter++;
        }
    }
    if(!$multi) {
        $filter .= "</SELECT>\n";
    } elseif($formDOMId == "{listofentries}") {
        $filter .= "</div><input id='apply-button-".$id."' type='button' class='formulize-small-button formulize-filter-apply' style='display: none' value='"._formulize_SUBMITTEXT."' onclick='showLoading();'></div>\n";
    } elseif($formDOMId) {
        $filter .= "</div><input id='apply-button-".$id."' type='button' class='formulize-small-button formulize-filter-apply' style='display: none' value='"._formulize_SUBMITTEXT."' onclick='window.document.".$formDOMId.".submit();'></div>\n";
    } else {
        $filter .= "</div></div>\n";
    }

    return $filter;
}

/**
 * Sort out [random:text/text/text] sets and also possibly nested [date:formatstring/date-as-string] within a passed in string
 * If timestamp is not present use current time
 * EXTENSIONS TO THIS FUNCTION MUST BE OUTPUT-SAFE AND NOT DO ANY PROCESSING THAT CAN INTRODUCE DANGEROUS CHARACTERS
 * This function is called after sanitizing and purifying of user inputs, so if new features are added to this code that transform
 * the inputs in ways that can produced dangerous characters, it would become an XSS vulnerability.
 * @param string $text
 * @return string The string with a random text chosen, and a date formatted according to the string
 */
function formulize_handleRandomAndDateText($text) {
		if(is_string($text) AND (strstr($text, '[random:') !== false OR strstr($text, '[date:') !== false)) {
			// first handle date text (innermost tags first to avoid regex conflicts with nested tags)
			if (preg_match_all('/\[date:([^\]]+)\]/', $text, $dateMatches)) {
					foreach ($dateMatches[0] as $index => $fullMatch) {
							$dateParts = explode('/', $dateMatches[1][$index]);
							$formatString = isset($dateParts[0]) ? $dateParts[0] : 'Y-m-d';
							$timestamp = (isset($dateParts[1]) ? strtotime($dateParts[1]) : time()) + formulize_getUserUTCOffsetSecs();
							$formattedDate = date($formatString, $timestamp);
							$text = str_replace($fullMatch, $formattedDate, $text);
					}
			}
			// next handle random text (after date tags have been resolved)
			// choose only one of the options within the [random:...] tag
			if (preg_match_all('/\[random:([^\]]+)\]/', $text, $randomMatches)) {
					foreach ($randomMatches[0] as $index => $fullMatch) {
							$options = explode('/', $randomMatches[1][$index]);
							$chosenOption = $options[array_rand($options)];
							$text = str_replace($fullMatch, $chosenOption, $text);
					}
			}
		}
		return $text;
}


/**
 * Takes a value and the uitext for the element, and returns the uitext in place of the "data" text
 * ie: if an element has 1, 2, 3 in the database, and ui text of "One", "Two", "Three", then passing in 2 would return "Two"
 *
 * @param string|array $value The value to swap. If an array is passed, it should have a key called 'value' which will be swapped.
 * @param array $uitexts Array of UI text mappings, where keys are database values and values are the corresponding UI text to display
 * @return string|array The value with UI text swapped in place of database value. If an array was passed in, the 'value' key will be swapped, and the rest of the array will be returned unchanged.
 */
function formulize_swapUIText($value, $uitexts=array()) {
    $originalValue = $value;
    // if value is an array, it has a key called 'value', which needs to be swapped
    if (is_array($value) AND is_array($uitexts)) {
        $value['value'] = isset($uitexts[$value['value']]) ? $uitexts[$value['value']] : $value['value'];
    } elseif(is_array($uitexts)) {
        $value = isset($uitexts[$value]) ? $uitexts[$value] : $value;
    }
    if ($value === "") {
        $value = $originalValue; // don't return "";
    }
    return $value;
}

/**
 * Take a ui text value, and the uitext mappings for the element, and return the corresponding database value
 * ie: if an element has "One", "Two", "Three" as UI text and has 1, 2, 3 in the database, then passing in "Two" would return 2
 * This is the inverse of the formulize_swapUIText function.
 *
 * @param string $value - The database value to process, or an array with a key called 'value' which will be processed, and the rest of the array will be returned unchanged
 * @param array $uitexts - The uitext array for the element, keys are database values and values are the corresponding UI text
 * @return string|array - The value with database value swapped in place of ui text value. If an array was passed in, the 'value' key will be swapped, and the rest of the array will be returned unchanged.
 */
function formulize_swapDBText($value, $uitexts=array()) {
    if(!is_array($uitexts)) { return $value; }
    $dbtexts = array_flip($uitexts);
    $originalValue = $value;
    // if value is an array, it has a key called 'value', which needs to be swapped
    if (is_array($value) AND is_array($dbtexts)) {
        $value['value'] = isset($dbtexts[$value['value']]) ? $dbtexts[$value['value']] : $value['value'];
    } elseif(is_array($dbtexts)) {
        $value = isset($dbtexts[$value]) ? $dbtexts[$value] : $value;
    }
    if ($value === "") {
        $value = $originalValue; // don't return "";
    }
    return $value;
}


/**
 * Formats numbers according to options users have specified for an element
 *
 * @param mixed $value - The value to format
 * @param string|int $elementIdOrHandle - Element ID or handle
 * @param int $decimalOverride - Override for decimal places. used to provide decimal values if specified format has no decimals (added for use in calculations)
 * @return string - Formatted number string
 */
function formulize_numberFormat($value, $elementIdOrHandle, $decimalOverride=0) {
    if (!is_numeric($value)) {
        return $value;
    }
    $id = is_numeric($elementIdOrHandle) ? $elementIdOrHandle : formulize_getIdFromElementHandle($elementIdOrHandle);
    $elementMetaData = formulize_getElementMetaData($id, false);
    if ($elementMetaData['ele_type'] == "text" OR $elementMetaData['ele_type'] == "number") {
        $ele_value = unserialize($elementMetaData['ele_value']);
        // value, decimaloverride, decimals, decsep exists, decsep, sep exists, sep, prefix exists, prefix, suffix exists, suffix
        return _formulize_numberFormat($value, $decimalOverride, $ele_value[5], isset($ele_value[7]), $ele_value[7], isset($ele_value[8]), $ele_value[8], isset($ele_value[6]), $ele_value[6], isset($ele_value[10]), $ele_value[10]);
    } elseif ($elementMetaData['ele_type'] == "derived") {
        $ele_value = unserialize($elementMetaData['ele_value']);
        // value, decimaloverride, decimals, decsep exists, decsep, sep exists, sep, prefix exists, prefix, suffix exists, suffix
        return _formulize_numberFormat($value, $decimalOverride, $ele_value[1], isset($ele_value[3]), $ele_value[3], isset($ele_value[4]), $ele_value[4], isset($ele_value[2]), $ele_value[2], isset($ele_value[5]), $ele_value[5]);
    } elseif ($elementMetaData['ele_type'] == "mapShapeArea") {
        // the size of an area, with its unit, such as a total in a list's calculations
        xoops_getmodulehandler('mapShapeAreaElement', 'formulize');
        return formulizeMapShapeAreaElementHandler::formatSize($value, unserialize($elementMetaData['ele_value']), $decimalOverride);
    }   else {
        return $value;
    }
}


/**
 * Used by formulize_numberFormat to actually do the formatting. Respects passed in values and falls back to global number configuration.
 *
 * Different element types have different parts of ele_value where the number values are stored, so formulize_numberFormat figures that out and then hands off to this standardized function.
 *
 * @param mixed $value - The value to format
 * @param int $decimalOverride - Override for decimal places
 * @param string $decimals - Decimal places setting
 * @param bool $decSepExists - Flag for decimal separator existence
 * @param string $decsep - Decimal separator
 * @param bool $sepExists - Flag for separator existence
 * @param string $sep - Separator
 * @param bool $prefixExists - Flag for prefix existence
 * @param string $prefix - Prefix
 * @param bool $suffixExists - Flag for suffix existence
 * @param string $suffix - Suffix
 * @return string - Formatted number string
 */
function _formulize_numberFormat($value, $decimalOverride, $decimals="", $decSepExists=false, $decsep="", $sepExists=false, $sep="", $prefixExists=false, $prefix="", $suffixExists=false, $suffix="") {
    $config_handler = xoops_gethandler('config');
    $formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
    if ($decimalOverride) {
        // use the override if it's present
        $decimals = $decimalOverride;
    } elseif (!is_numeric($decimals)) {
        // if there is no decimal value passed in for this element
        // or else use the module pref, and if there isn't one, use 0
        $decimals = isset($formulizeConfig['number_decimals']) ? $formulizeConfig['number_decimals'] : 0;
    }
    if ($decsep == "" AND !$decSepExists) {
        $decsep = isset($formulizeConfig['number_decimalsep']) ? $formulizeConfig['number_decimalsep'] : ".";
    }
    if ($sep == "" AND !$sepExists) {
        $sep = isset($formulizeConfig['number_sep']) ? $formulizeConfig['number_sep'] : ",";
    }
    if ($prefix == "" AND !$prefixExists) {
        // if no prefix actually is specified for the element, then use module pref if one is set, otherwise use ""
        $prefix = isset($formulizeConfig['number_prefix']) ? $formulizeConfig['number_prefix'] : "";
    }
    if ($suffix == "" AND !$suffixExists) {
        // if no prefix actually is specified for the element, then use module pref if one is set, otherwise use ""
        $suffix = isset($formulizeConfig['number_suffix']) ? $formulizeConfig['number_suffix'] : "";
    }
    return trans($prefix) . number_format($value, $decimals, trans($decsep), trans($sep)) . trans($suffix);
}

/**
 * How many characters wide a formatted number is, for laying out a column of numbers.
 *
 * Used to size the equal-width box that numeric list values sit in so their decimal points line
 * up (issue #918). The count is of visible characters, so any markup is stripped and entities are
 * resolved first, and it is multibyte aware because prefixes and suffixes can be things like € or
 * a non-breaking space.
 *
 * @param string $formattedNumber The number as it will be displayed, ie: the output of formulize_numberFormat
 * @return int The number of visible characters in the formatted number
 */
function formulize_numericStringWidth($formattedNumber) {
    $plain = html_entity_decode(strip_tags((string) $formattedNumber), ENT_QUOTES, 'UTF-8');
    return function_exists('mb_strlen') ? mb_strlen($plain, 'UTF-8') : strlen($plain);
}

/**
 * How many characters wide a value is when a list shows it as a number: formatted for its element, then measured.
 *
 * The box the numbers in a list column sit in is as wide as the widest of them (see getHTMLForList). drawEntries
 * measures a whole column with this, and the redraw of a value edited in the list measures the new value with it.
 *
 * @param mixed $value The value, as the element stores it
 * @param string $handle The element's handle, which decides how the number is formatted
 * @return int The number of visible characters, or 0 for a value that is empty or is not a number
 */
function formulize_numericValueWidth($value, $handle) {
    if (is_array($value)) {
        return 0;
    }
    $value = trim((string) $value);
    if ($value === '' OR !is_numeric($value)) {
        return 0;
    }
    return formulize_numericStringWidth(formulize_numberFormat($value + 0, $handle));
}

/**
 * Get the result of a calculation defined in a saved view
 *
 * @param mixed $formframe - The relationship ID, or name. Unless mainform is not specified, in which case this is the form ID, or handle, or title(!). Use IDs or handles!
 * @param int $mainform - If formframe is referencing a relationship, then this is the form ID, or handle or title(!). Use IDs or handles!
 * @param mixed $savedView - The ID number of the saved view (which is completely inaccessible in the Formulize UI)
 * @param string $handle - Optional. The element handle in the saved view calculations that we want to retrieve, or "all" for all the calculations. Defaults to "all".
 * @param string $type - Optional. The type of calculation to retrieve from the saved view, or "all" for all types of calculation. Defaults to "all". Types of calculations are: count, sum, avg, min, max, per (for percentage breakdowns).
 * @param string $grouping - Optional. The grouping value to retrieve from the saved view, or "all" for all calculations regardless of their grouping value. Defaults to "all".
 * @return array - A structured array with the format: $resultArray[$handle][$calcType][] = ['result' => the raw result, 'readable' => the formatted result, 'grouping' => the grouping value for this calculation] - so multiple arrays would be included for a given calctype if there are different groupings
 *
 * @todo assigns ids instead of handles to result array.  this needs to be
 * looked into
 * @todo rethink the entire use of this and the return value structure!
 */
function formulize_getCalcs($formframe, $mainform, $savedView, $handle="all", $type="all", $grouping="all") {
    list($fid, $frid) = getFormFramework($formframe, $mainform);

    static $cachedResults = array();
    if (!isset($cachedResults[$frid][$fid][$savedView])) {
        include_once XOOPS_ROOT_PATH . "/modules/formulize/include/entriesdisplay.php";

		// preload searches from current context
		$searches = array();
		foreach ($_POST as $k=>$v) {
				if (substr($k, 0, 7) == "search_" AND $v != "") {
						$thiscol = substr($k, 7);
						$searches[$thiscol] = $v;
				}
		}
        $settings = array();
        // load the saved view requested, and get everything ready for calling gatherDataSet
        // pubfilters are ignored, not relevant for just getting calculations
        // the way this is all parsed may not be entirely right! reading in view and parsing cols, searches, etc, should be standardized in functions, this repeats some code from entriesdisplay.php that should be refactored!
        list($_POST['currentview'], $_POST['oldcols'], $_POST['calc_cols'], $_POST['calc_calcs'], $_POST['calc_blanks'], $_POST['calc_grouping'], $_POST['sort'], $_POST['order'], $_POST['hlist'], $_POST['hcalc'], $_POST['lockcontrols'], $quicksearches, $settings['global_search'], $pubfilters, $entriesPerPage) = loadReport($savedView, $fid, $frid);
        // must check for this and set it here, inside this section, where we know for sure that $_POST['lockcontrols'] has been set based on the database value for the saved view, and not anything else sent from the user!!!  Otherwise the user might be injecting a greater scope for themselves than they should have!
        $currentViewCanExpand = $_POST['lockcontrols'] ? false : true;
        // explode quicksearches into the search_ values
        $allqsearches = explode("&*=%4#", $quicksearches);
        $colsforsearches = explode(",", $_POST['oldcols']);
        for ($i=0;$i<count((array) $allqsearches);$i++) {
            if ($allqsearches[$i] != "") {
                // need to remove the hiddencolumn indicator if it is present
                $_POST["search_" . str_replace("hiddencolumn_", "", $colsforsearches[$i])] = $allqsearches[$i];
                if (strstr($colsforsearches[$i], "hiddencolumn_")) {
                    unset($colsforsearches[$i]); // remove columns that were added to the column list just so we would know the name of the hidden searches
                }
            }
        }
        global $xoopsUser;
        $mid = getFormulizeModId();
        $gperm_handler =& xoops_gethandler('groupperm');
        $member_handler =& xoops_gethandler('member');
        $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
        $uid = $xoopsUser ? $xoopsUser->getVar('uid') : "0";
        list($scope, $throwAwayCurrentView) = buildScope($_POST['currentview'], $uid, $fid, $currentViewCanExpand);

        // by calling this, we will set the base query that needs to be used in order to generate the calculations
        // special flag is used to force return once base query is set
        $GLOBALS['formulize_returnAfterSettingBaseQuery'] = true;
        formulize_gatherDataSet($settings, $searches, "", "", $frid, $fid, $scope);
        unset($GLOBALS['formulize_returnAfterSettingBaseQuery']);

        $ccols = explode("/", $_POST['calc_cols']);
        $ccalcs = explode("/", $_POST['calc_calcs']);
        // need to add in proper handling of long calculation results, like grouping percent breakdowns that result in many, many rows.
        foreach ($ccalcs as $onecalc) {
            $thesecalcs = explode(",", $onecalc);
            if (!is_array($thesecalcs)) {
                $thesecalcs[0] = "";
            }
            $totalalcs = $totalcalcs + count((array) $thesecalcs);
        }
        $cblanks = explode("/", $_POST['calc_blanks']);
        $cgrouping = explode("/", $_POST['calc_grouping']);
        //formulize_benchmark("before performing calcs");
        $cachedResults[$frid][$fid][$savedView] = performCalcs($ccols, $ccalcs, $cblanks, $cgrouping, $frid, $fid);
    }

    $calcResults = $cachedResults[$frid][$fid][$savedView];

    // calcResults has five keys: /*
    /*
    $to_return[0] = $masterResults; // main array used to make standard results in Formulize
	$to_return[1] = $blankSettings; // the blank settings for each column and requested calculation
	$to_return[2] = $groupingSettings; // the grouping settings for each column and requested calculation
	$to_return[3] = $groupingValues; // the actual value by which the result was grouped, for each column, calculation and specific calc id (representing an individual result)
	$to_return[4] = $masterResultsRaw; // the raw value of the calculation, by column, requested calculation, and calculation id -- not including some avg and any per
    */

    // individual handle requested, so convert to array
    $origHandle = $handle;
    if ($handle!="all" AND !is_array($handle)) {
        $handles[0] = $handle;
    } elseif (is_array($handle)) {
        $handles = $handle;
    } else {
        // all the handles in the result array
        $handles = array_keys($calcResults[0]);
    }

    foreach ($handles as $handle) {
        if ($grouping != "all") {
            $groupingTypeMap = array();
            foreach ($calcResults[3][$handle] as $groupType=>$values) {
                if ($groupType == $type OR $type == "all") {
                    foreach ($values as $groupingId=>$theseValues) {
                        if (array_search($grouping, $theseValues) !== false) {
                            // this is a grouping selection for this type that we need to return
                            $groupingTypeMap[$groupType][$groupingId] = true;
                        }
                    }
                }
            }
        }
        $indexer = 0;
        foreach ($calcResults[0][$handle] as $calcType=>$results) {
            if ($type == $calcType OR $type == "all") {
                foreach ($results as $groupingId=>$thisResult) {
                    if (isset($groupingTypeMap[$calcType][$groupingId]) OR $grouping == "all") {
                        if(isset($calcResults[4][$handle][$calcType][$groupingId])) {
                            $resultArray[$handle][$calcType][$indexer]['result'] = $calcResults[4][$handle][$calcType][$groupingId];
                            $resultArray[$handle][$calcType][$indexer]['readable'] = $thisResult;
                        } else {
                            $resultArray[$handle][$calcType][$indexer]['result'] = $thisResult;
                        }
                        $resultArray[$handle][$calcType][$indexer]['grouping'] = $calcResults[3][$handle][$calcType][$groupingId];
                        $indexer++;
                    }
                }
            }
        }
    }

    return $resultArray;
}


/**
 * Create the standard filter UI used in the administration side of Formulize. Return the markup for the filter UI.
 *
 * Creates the UI and hidden elements for a set of filter options, such as those
 * used to create the per-group-filter options in the permission section, or
 * could be used for selectbox filters or multipage screen "skip logic" settings.
 * sets up a series of old_$filterName_elements hidden elements to perpetuate
 * the ones that have been set already, and also some new_$filterName_elements
 * that are the new ones users select. When other code is handling the saving of
 * this filter information later, it will have to take both the old and the new
 * and munge them together.
 *
 * @param array $filterSettings - Filter settings. the actual filter settings in an array, as retrieved (and unserialized) from the DB. Filter arrays have four keys: 0 is an array of elements, 1 is an array of operators, 2 is an array of terms, and 3 is an array of types, either all or oom indicating if the filter applies to the AND or OR part of the conditions. (All arrays are keyed in parallel, so element, operator, term and type with the same key belong together as a filter condition)
 * @param string $filterName - Name of the filter. the unique name to use for this set of elements -- CANNOT HAVE UNDERSCORES IN IT! (breaks delete interpretation)
 * @param object $formWithSourceElements - The ID of the main form in the active dataset, from which we are getting the possible elements to list in the filter options
 * @param string $formName - Deprecated. The name of the HTML form that this filter UI is being embedded into. Not used.
 * @param int $frid - Optional. The form relationship ID of the active database. The formWithSourceElements is the mainform in the relationship. Default to 0 for no relationship. If specified, the elements from all forms linked to the mainform will be used.
 * @param string $defaultTypeIfNoFilterTypeGiven - Deprecated. Default filter type. The value ("all" or "oom") that should be used for the filter type, if no filter type is specified. Only truly ancient installations would require this setting.
 * @param array|bool $groups - Optional. The user groups to filter the elements with (only elements visible to those groups). If no groups, then all elements are returned.
 * @param string $filterAllText - Deprecated.
 * @param string $filterConText - Deprecated.
 * @param string $filterButtonText - Optional. Text to use for the "Add another condition" button.
 * @return string HTML for filter UI
 */
function formulize_createFilterUI($filterSettings, $filterName, $formWithSourceElements, $formName, $frid=0, $defaultTypeIfNoFilterTypeGiven="all", $groups=false, $filterAllText=_formulize_GENERIC_FILTER_ALL, $filterConText=_formulize_GENERIC_FILTER_CON, $filterButtonText=_formulize_GENERIC_FILTER_ADDBUTTON) {
    if (!$filterName OR !$formWithSourceElements) {
        return false;
    }

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$sourceFormObject = $form_handler->get($formWithSourceElements);
		if(!$sourceFormObject) {
			return false;
		}

    // set all the elements that we want to show the user
    $cols = "";
    if ($groups) {
        $cols = getAllColList($formWithSourceElements, $frid, $groups);
    } else {
        $cols = getAllColList($formWithSourceElements, $frid);
    }

    $options = array('creation_uid'=>_formulize_DE_CALC_CREATOR, 'creation_datetime'=>_formulize_DE_CALC_CREATEDATE, 'mod_uid'=>_formulize_DE_CALC_MODIFIER, 'mod_datetime'=>_formulize_DE_CALC_MODDATE);
    if (is_array($cols)) {
        // setup the options array for form elements
        foreach ($cols as $fid=>$vs) {
            foreach ($vs as $row=>$values) {
								$thisFidObj = $form_handler->get($fid);
                if ($values['ele_colhead'] != "") {
                    $options[$values['ele_id']] = $frid ? printSmart(trans(strip_tags($thisFidObj->title)), 25).': '.printSmart(trans(strip_tags($values['ele_colhead'])), 25) : printSmart(trans(strip_tags($values['ele_colhead'])), 40);
                } else {
                    $options[$values['ele_id']] = $frid ? printSmart(trans(strip_tags($thisFidObj->title)), 25).': '.printSmart(trans(strip_tags($values['ele_caption'])), 25) : printSmart(trans(strip_tags($values['ele_caption'])), 40);
                }
            }
        }
    }

    // process existing conditions...setup needed variables
    $oldElementsName = $filterName."_elements";
    $oldOpsName = $filterName."_ops";
    $oldTermsName = $filterName."_terms";
    $oldTypesName = $filterName."_types";

    // unpack existing conditions
    if (is_array($filterSettings) AND !empty($filterSettings)) {
			${$oldElementsName} = convertElementHandlesToElementIds($filterSettings[0]);
			${$oldOpsName} = $filterSettings[1];
			${$oldTermsName} = $filterSettings[2];
			if (isset($filterSettings[3])) {
					${$oldTypesName} = $filterSettings[3];
			} else {
					if (is_array($filterSettings[0])) {
							foreach ($filterSettings[0] as $i => $thisFilterSettingsZero) {
									${$oldTypesName}[$i] = $defaultTypeIfNoFilterTypeGiven;
							}
					}
			}
    }

    // setup needed variables for the all or oom ui
    // > match all of these
    $conditionlist = "";
    $newElementName = "new_".$filterName."_element";
    $newOpName = "new_".$filterName."_op";
    $newTermName = "new_".$filterName."_term";
    // > match one or more of these
    $conditionlistOOM = "";
    $newElementNameOOM = "new_".$filterName."_oom_element";
    $newOpNameOOM = "new_".$filterName."_oom_op";
    $newTermNameOOM = "new_".$filterName."_oom_term";

    // make hidden elements for all the old conditions we found
    if (isset(${$oldElementsName}) AND is_array(${$oldElementsName})) {
        $i=0;
        foreach (${$oldElementsName} as $x=>$thisOldElementsName) {
            // need to add [$i] to the generation of the hidden values here, so the hidden condition keys equal the flag on the deletion X
            // $x will be the order based on the filter settings that were passed in, might not start at 0.  $i will always start at 0, so this way we'll catch/correct any malformed arrays as people edit/save them
            $thisHiddenElement = new xoopsFormHidden($oldElementsName."[$i]", strip_tags(htmlspecialchars(${$oldElementsName}[$x])));
            ${$oldOpsName}[$x] = formulize_conditionsCleanOps(${$oldOpsName}[$x]);
            $thisHiddenOp = new xoopsFormHidden($oldOpsName."[$i]", ${$oldOpsName}[$x]);
            $thisHiddenTerm = new xoopsFormHidden($oldTermsName."[$i]", strip_tags(htmlspecialchars(${$oldTermsName}[$x])));
            $thisHiddenType = new xoopsFormHidden($oldTypesName."[$i]", strip_tags(htmlspecialchars(${$oldTypesName}[$x])));
            if (${$oldTypesName}[$x] == "all") {
                $conditionlist .= $options[${$oldElementsName}[$x]] . " " . ${$oldOpsName}[$x] . " " . ${$oldTermsName}[$x] . "&nbsp;&nbsp;<a class='conditionsdelete' title='Delete' target='".$filterName."_".$i."' href=''>X</a>\n".$thisHiddenElement->render()."\n".$thisHiddenOp->render()."\n".$thisHiddenTerm->render()."\n".$thisHiddenType->render()."\n<br />\n";
            } else {
                $conditionlistOOM .= $options[${$oldElementsName}[$x]] . " " . ${$oldOpsName}[$x] . " " . ${$oldTermsName}[$x] . "&nbsp;&nbsp;<a class='conditionsdelete' title='Delete' target='".$filterName."_".$i."' href=''>X</a>\n".$thisHiddenElement->render()."\n".$thisHiddenOp->render()."\n".$thisHiddenTerm->render()."\n".$thisHiddenType->render()."\n<br />\n";
            }
            $i++;
        }
    }

    // setup the new element, operator, term boxes
    // > match all of these
    $conditionui = "<i>" . _formulize_GENERIC_FILTER_MATCH_ALL . "</i>";
    $conditionui .= formulize_createFilterUIMatch($newElementName,$formName,$filterName,$options,$newOpName,$newTermName,$conditionlist);
    // > match one or more of these
    $conditionui .= "<br /><i>" . _formulize_GENERIC_FILTER_MATCH_ONEORMORE . "</i>";
    $conditionui .= formulize_createFilterUIMatch($newElementNameOOM,$formName,$filterName,$options,$newOpNameOOM,$newTermNameOOM,$conditionlistOOM);
    $conditionui .= "<br />";
    // build add another condition button
    $addcon = new xoopsFormButton('', 'addcon', $filterButtonText, 'button');

    return $conditionui . $addcon->render();
}

/**
 * Validate and return a filter op value
 *
 * This function cleans and validates filter operation values. Checks the passed
 * in op and returns it only if it matches one of the allowed types of ops
 * (necessary since we cannot sanitize out < and > easily using normal
 * sanitizing functions due to them being angle brackets in HTML)
 *
 * @param string $op Operation value to clean
 * @return string Cleaned operation value
 */
function formulize_conditionsCleanOps($op) {
 $ops = array();
 $ops['='] = "=";
 $ops['!='] = "NOT";
 $ops['NOT'] = "NOT";
 $ops['>'] = ">";
 $ops['<'] = "<";
 $ops['>='] = ">=";
 $ops['<='] = "<=";
 $ops['LIKE'] = "LIKE";
 $ops['NOT LIKE'] = "NOT LIKE";
 $ops['IN'] = 'IN';
 if(isset($ops[$op])) {
    return $ops[$op];
 } else {
    return "";
 }
}


/**
 * Create the element - operator - term UI that is part of filter conditions.
 *
 * @param string $newElementName - The markup name for the field selection dropdown
 * @param string $formName - Deprecated.
 * @param string $filterName - Deprecated.
 * @param array $options - The element options to show in the field selection dropdown
 * @param string $newOpName - The markup name for the operator selection dropdown
 * @param string $newTermName - The markup name for the term textbox
 * @param array $conditionlist - Markup for the existing conditions, if any, that should appear before the element - operator - term UI
 * @return string HTML markup for the element - operator - term UI, including the existing conditions list and the new element, operator and term selection boxes
 */
function formulize_createFilterUIMatch($newElementName,$formName,$filterName,$options,$newOpName,$newTermName,$conditionlist) {
    // setup the new element, operator, term boxes
    $new_elementOpTerm = new xoopsFormElementTray('', "&nbsp;&nbsp;");
    $element = new xoopsFormSelect('', $newElementName);
    $element->addOptionArray($options);
    $op = new xoopsFormSelect('', $newOpName);
    $ops['='] = "=";
    $ops['NOT'] = "NOT";
    $ops['>'] = ">";
    $ops['<'] = "<";
    $ops['>='] = ">=";
    $ops['<='] = "<=";
    $ops['LIKE'] = "LIKE";
    $ops['NOT LIKE'] = "NOT LIKE";
		$ops['IN'] = 'IN';
    $op->addOptionArray($ops);
    $term = new xoopsFormText('', $newTermName, 10, 255);
    $term->setExtra(" class=\"condition_term\" ");
    $new_elementOpTerm->addElement($element);
    $new_elementOpTerm->addElement($op);
    $new_elementOpTerm->addElement($term);

    return "<br />$conditionlist" . $new_elementOpTerm->render();
}


/**
 * Setup an array of existing filter conditions. Used in the admin UI for showing filter conditions when looking up perms for users.
 * Parallel setup to the formulize_createFilterUI function
 *
 * @param array $filterSettings - Filter settings. the actual filter settings in an array, as retrieved (and unserialized) from the DB. Filter arrays have four keys: 0 is an array of elements, 1 is an array of operators, 2 is an array of terms, and 3 is an array of types, either all or oom indicating if the filter applies to the AND or OR part of the conditions. (All arrays are keyed in parallel, so element, operator, term and type with the same key belong together as a filter condition)
 * @param string $filterName - Name of the filter. the unique name to use for this set of elements -- CANNOT HAVE UNDERSCORES IN IT! (breaks delete interpretation)
 * @param object $formWithSourceElements - The ID of the main form in the active dataset, from which we are getting the possible elements to list in the filter options
 * @param string $formName - Deprecated. The name of the HTML form that this filter UI is being embedded into. Not used.
 * @param int $frid - Optional. The form relationship ID of the active database. The formWithSourceElements is the mainform in the relationship. Default to 0 for no relationship. If specified, the elements from all forms linked to the mainform will be used.
 * @param string $defaultTypeIfNoFilterTypeGiven - Deprecated. Default filter type. The value ("all" or "oom") that should be used for the filter type, if no filter type is specified. Only truly ancient installations would require this setting.
 * @param array|bool $groups - Optional. The user groups to filter the elements with (only elements visible to those groups). If no groups, then all elements are returned.
 * @param string $filterAllText - Deprecated.
 * @param string $filterConText - Deprecated.
 * @param string $filterButtonText - Optional. Text to use for the "Add another condition" button.
 * @return array The existing filter settings in a readable format
 */
function getExistingFilter($filterSettings, $filterName, $formWithSourceElements, $formName, $frid=0, $defaultTypeIfNoFilterTypeGiven="all", $groups=false, $filterAllText=_formulize_GENERIC_FILTER_ALL, $filterConText=_formulize_GENERIC_FILTER_CON, $filterButtonText=_formulize_GENERIC_FILTER_ADDBUTTON) {
    if (!$filterName OR !$formWithSourceElements OR !$formName) {
        return false;
    }

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$sourceFormObject = $form_handler->get($formWithSourceElements);
		if(!$sourceFormObject) {
			return false;
		}

    // set all the elements that we want to show the user
    $cols = "";
    if ($groups) {
        $cols = getAllColList($formWithSourceElements, $frid, $groups);
    } else {
        $cols = getAllColList($formWithSourceElements, $frid);
    }

    $options = array('creation_uid'=>_formulize_DE_CALC_CREATOR, 'creation_datetime'=>_formulize_DE_CALC_CREATEDATE, 'mod_uid'=>_formulize_DE_CALC_MODIFIER, 'mod_datetime'=>_formulize_DE_CALC_MODDATE);
    if (is_array($cols)) {
        // setup the options array for form elements
        foreach ($cols as $fid=>$vs) {
            foreach ($vs as $row=>$values) {
							$thisFidObj = $form_handler->get($fid);
							if ($values['ele_colhead'] != "") {
									$options[$values['ele_id']] = $frid ? printSmart(trans(strip_tags($thisFidObj->title)), 25).': '.printSmart(trans(strip_tags($values['ele_colhead'])), 25) : printSmart(trans(strip_tags($values['ele_colhead'])), 40);
							} else {
									$options[$values['ele_id']] = $frid ? printSmart(trans(strip_tags($thisFidObj->title)), 25).': '.printSmart(trans(strip_tags($values['ele_caption'])), 25) : printSmart(trans(strip_tags($values['ele_caption'])), 40);
							}
            }
        }
    }

    // process existing conditions...setup needed variables
    $oldElementsName = $filterName."_elements";
    $oldOpsName = $filterName."_ops";
    $oldTermsName = $filterName."_terms";
    $oldTypesName = $filterName."_types";

    // unpack existing conditions
    if (is_array($filterSettings)) {
			${$oldElementsName} = convertElementHandlesToElementIds($filterSettings[0]);
			${$oldOpsName} = $filterSettings[1];
			${$oldTermsName} = $filterSettings[2];
			if (isset($filterSettings[3])) {
					${$oldTypesName} = $filterSettings[3];
			} else {
					if (is_array($filterSettings[0])) {
							foreach ($filterSettings[0] as $i => $thisFilterSettingsZero) {
									${$oldTypesName}[$i] = $defaultTypeIfNoFilterTypeGiven;
							}
					}
			}
    }

    // setup needed variables for the all or oom
    // > match all of these
    $conditionlist = array();

    // > match one or more of these
    $conditionlistOOM = array();


    if (is_array(${$oldElementsName})) {
        $i=0;
        foreach (${$oldElementsName} as $x=>$thisOldElementsName) {
            // need to add [$i] to the generation of the hidden values here, so the hidden condition keys equal the flag on the deletion X
            // $x will be the order based on the filter settings that were passed in, might not start at 0.  $i will always start at 0, so this way we'll catch/correct any malformed arrays as people edit/save them

            if (${$oldTypesName}[$x] == "all") {
                array_push($conditionlist, $options[${$oldElementsName}[$x]] . " " . ${$oldOpsName}[$x] . " " . ${$oldTermsName}[$x]);
            } else {
                array_push($conditionlistOOM, $options[${$oldElementsName}[$x]] . " " . ${$oldOpsName}[$x] . " " . ${$oldTermsName}[$x]);
            }
            $i++;
        }
    }

    $existingConditions = array();
    $existingConditions['all'] = $conditionlist;
    $existingConditions['oom'] = $conditionlistOOM;

    return $existingConditions;
}

/**
 * Used to handle filter conditions being saved in the admin UI
 * @param string $filter_key - The prefix used in the values in POST that we want to read, ie: if in POST we have displayCondition_elements, and displayCondition_ops then the key is displayCondition
 * @param string $delete_key - Optional. The key in POST for a delete signal sent from the admin UI. Defaults to conditionsdelete, which is what the permission editing UI sends by default. Comments from AI: The value of this key will have the format of filterkey_x_y where x is the key in the array of conditions that we want to delete, and y is an optional value that can be used to isolate which conditions to delete if there are multiple sets of conditions being handled on the same page (such as in the permissions editing, where there are multiple groups each with their own set of conditions).  So for example, if we only want to delete conditions for group id 3, then y would be 3, and we would set $conditionsDeletePartsKeyOneMustMatch to 3 as well, so that only delete signals with a value that has 3 in the y position will be acted on.
 * @param int $deleteTargetKey - Optional. The key we care about for isolating which conditions to delete, as found in the array created by exploding the delete_key in POST on the _ character.
 * @param int $conditionsDeletePartsKeyOneMustMatch - Optional value that is meant to isolate only certain conditions to be deleted. The delete key's value will have _ in it, and exploding on _ gives an array, and the 1 key (second position) must match this value. Used by the permissions saving to delete conditions only from the appropriate group's permissions.
 * @return array Returns an array with two elements. The first is an array of the elements, ops, terms and types properly organized for saving into the database. The second is a flag to indicate if a reload is necessary for the user to see cleanly what has changed.
 */
function parseSubmittedConditions($filter_key, $delete_key = 'conditionsdelete', $deleteTargetKey = 1, $conditionsDeletePartsKeyOneMustMatch = false) {

	if(!isset($_POST[$filter_key."_elements"]) AND !isset($_POST["new_".$filter_key."_term"]) AND !isset($_POST["new_".$filter_key."_oom_term"])) {
		return "";
	}

	$reloadFlag = false;
	if ($_POST["new_".$filter_key."_term"] != "") {
		$_POST[$filter_key."_elements"][] = $_POST["new_".$filter_key."_element"];
		$_POST[$filter_key."_ops"][] = $_POST["new_".$filter_key."_op"];
		$_POST[$filter_key."_terms"][] = $_POST["new_".$filter_key."_term"];
		$_POST[$filter_key."_types"][] = "all";
		$reloadFlag = true;
	}
	if ($_POST["new_".$filter_key."_oom_term"] != "") {
		$_POST[$filter_key."_elements"][] = $_POST["new_".$filter_key."_oom_element"];
		$_POST[$filter_key."_ops"][] = $_POST["new_".$filter_key."_oom_op"];
		$_POST[$filter_key."_terms"][] = $_POST["new_".$filter_key."_oom_term"];
		$_POST[$filter_key."_types"][] = "oom";
		$reloadFlag = true;
	}

	// then remove any that we need to
	$conditionsDeleteParts = explode("_", $_POST[$delete_key]);
	if ($_POST[$delete_key] AND ($conditionsDeletePartsKeyOneMustMatch === false OR $conditionsDeletePartsKeyOneMustMatch == $conditionsDeleteParts[1])) {
		$deleteTarget = $conditionsDeleteParts[$deleteTargetKey];
		// go through the passed filter settings starting from the one we need to remove, and shunt the rest down one space
		// need to do this in a loop, because unsetting and key-sorting will maintain the key associations of the remaining high values above the one that was deleted
		$originalCount = count((array) $_POST[$filter_key."_elements"]);
		for ($i = $deleteTarget; $i < $originalCount; $i++) { // 2 is the X that was clicked for this page
			if ($i>$deleteTarget) {
				$_POST[$filter_key."_elements"][$i-1] = $_POST[$filter_key."_elements"][$i];
				$_POST[$filter_key."_ops"][$i-1] = $_POST[$filter_key."_ops"][$i];
				$_POST[$filter_key."_terms"][$i-1] = $_POST[$filter_key."_terms"][$i];
				$_POST[$filter_key."_types"][$i-1] = $_POST[$filter_key."_types"][$i];
			}
			if ($i==$deleteTarget OR $i+1 == $originalCount) {
				// first time through or last time through, unset things
				unset($_POST[$filter_key."_elements"][$i]);
				unset($_POST[$filter_key."_ops"][$i]);
				unset($_POST[$filter_key."_terms"][$i]);
				unset($_POST[$filter_key."_types"][$i]);
			}
		}
		$reloadFlag = true;
	}

	// Enforce the operator whitelist at this write boundary.
	if (isset($_POST[$filter_key."_ops"]) AND is_array($_POST[$filter_key."_ops"])) {
		foreach ($_POST[$filter_key."_ops"] as $opKey => $opValue) {
			$cleanOp = is_string($opValue) ? formulize_conditionsCleanOps($opValue) : "";
			$_POST[$filter_key."_ops"][$opKey] = ($cleanOp !== "") ? $cleanOp : "=";
		}
	}

	$returnValues = array();
	if (count((array) $_POST[$filter_key."_elements"]) > 0){
		$returnValues[0] = $_POST[$filter_key."_elements"];
		$returnValues[1] = $_POST[$filter_key."_ops"];
		$returnValues[2] = $_POST[$filter_key."_terms"];
		$returnValues[3] = $_POST[$filter_key."_types"];
	}

	return array($returnValues, $reloadFlag);
}

/**
 * Formats an array of strings as a natural-language list with commas and "and".
 * eg: ['A'] => 'A', ['A','B'] => 'A and B', ['A','B','C'] => 'A, B, and C'
 * @param array $items The array of strings to format
 * @return string The formatted string
 */
function formulize_listWithAnd($items) {
	$items = array_values($items);
	$count = count($items);
	if($count == 0) { return ''; }
	if($count == 1) { return $items[0]; }
	if($count == 2) { return $items[0] . ' and ' . $items[1]; }
	$last = array_pop($items);
	return implode(', ', $items) . ', and ' . $last;
}

/**
 * This function renders the default groups selection UI for entries-are-users forms
 * Uses the same group list as the userAccountGroupMembership element type
 *
 * @param array $currentlySelectedGroupIds Array of currently selected group IDs
 * @return string HTML output of the default groups UI
 */
function formulize_renderDefaultGroupsUI($currentlySelectedGroupIds) {
	require_once XOOPS_ROOT_PATH . "/modules/formulize/class/userAccountGroupMembershipElement.php";
	$groupMembershipHandler = xoops_getmodulehandler('userAccountGroupMembershipElement', 'formulize');
	$groupMembershipElement = $groupMembershipHandler->create();
	$groupMembershipElement->excludeTemplateGroups = false; // we want to show all groups, even if they are template groups
	$ele_value = $groupMembershipElement->getVar('ele_value');
	$ele_value[ELE_VALUE_SELECT_MULTIPLE] = 0; // we'll just have a single selection and override the behaviour of a selection/click in the admin UI
	$ele_value[ELE_VALUE_SELECT_OPTIONS] = array();
	$groupMembershipElement->setVar('ele_value', $ele_value);
	if(!is_array($currentlySelectedGroupIds)) {
		$currentlySelectedGroupIds = array();
	}
	$formElementObject = $groupMembershipHandler->render($currentlySelectedGroupIds, '', 'entries_are_users_default_groups', false, $groupMembershipElement, false, null, null);
	if(is_object($formElementObject)) {
		return $formElementObject->render();
	}
	return '';
}

/**
 * Render a group autocomplete for adding groups to the per-group singleentry setting
 * @return string HTML output of the singleentry groups UI
 */
function formulize_renderSingleentryGroupsUI() {
	require_once XOOPS_ROOT_PATH . "/modules/formulize/class/userAccountGroupMembershipElement.php";
	$groupMembershipHandler = xoops_getmodulehandler('userAccountGroupMembershipElement', 'formulize');
	$groupMembershipElement = $groupMembershipHandler->create();
	$groupMembershipElement->excludeTemplateGroups = true; // template groups are not relevant for singleentry settings
	$ele_value = $groupMembershipElement->getVar('ele_value');
	$ele_value[ELE_VALUE_SELECT_MULTIPLE] = 0;
	$ele_value[ELE_VALUE_SELECT_OPTIONS] = array();
	$groupMembershipElement->setVar('ele_value', $ele_value);
	$formElementObject = $groupMembershipHandler->render(array(), '', 'singleentry_add_group', false, $groupMembershipElement, false, null, null);
	if(is_object($formElementObject)) {
		return $formElementObject->render();
	}
	return '';
}

/**
 * What to write in SQL for the key that encrypted fields are encrypted with, as in AES_DECRYPT(f.`field`, <this>). It's the
 * name of a session variable that holds the key, so write it as it is, without quotes. The key is never in the query, so the
 * query can be logged, shown or cached. See icms_db_Connection::aesKeySQL().
 *
 * @return string SQL for the key
 */
function formulize_aesKeySQL() {
    return icms_db_Factory::pdoInstance()->aesKeySQL();
}

/**
 * How to refer to an element's field in SQL, so that an encrypted field's values are read, compared and sorted decrypted.
 * Values are decrypted where they're read from the database, and never afterwards: prepvalues() takes the values as people
 * typed them. So any query that reads an element's field for its value should refer to it this way.
 * @param string $handle The element handle, or a metadata field
 * @param string $tableAlias Optional. The alias of the form's table in the query, or empty for none
 * @return string The column, or the expression that decrypts it. Add an AS if the column has to keep its name.
 * @formulizeElement $handle one
 */
function formulize_fieldValueSQL($handle, $tableAlias = '') {
    $handle = str_replace('`', '', (string) $handle);
    $column = ($tableAlias !== '' ? "$tableAlias." : "")."`$handle`";
    if(!isMetaDataField($handle) AND ($elementObject = _getElementObject($handle)) AND $elementObject->getVar('ele_encrypt')) {
        return "AES_DECRYPT($column, ".formulize_aesKeySQL().")";
    }
    return $column;
}

/**
 * The decrypted values of a form's encrypted elements, as more columns for a query that selects alias.*, each named for its
 * element. They go straight after the form's other columns, so that the decrypted value takes the place of the stored one where
 * the row is read by name, and in processGetDataResults(), which reads a row by position.
 * @param int $fid The form
 * @param string $tableAlias The alias of the form's table in the query
 * @return string The columns, each with a comma in front, or empty if the form has no encrypted elements
 */
function formulize_decryptedColumnsSQL($fid, $tableAlias) {
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    if(!$formObject = $form_handler->get($fid, true)) { // with the elements shown to no one, which can be encrypted too
        return '';
    }
    $columns = '';
    foreach((array) $formObject->getVar('encryptedElements') as $handle) {
        $handle = str_replace('`', '', (string) $handle);
        $columns .= ", AES_DECRYPT($tableAlias.`$handle`, ".formulize_aesKeySQL().") AS `$handle`";
    }
    return $columns;
}

/**
 * Convert element type to text representation
 *
 * @param string $type Element type
 * @return string Text representation of the element type
 */
function convertTypeToText($type) {
    // all element types (including the fullWidthContent and captionedContent display elements)
    // are class-based, so the readable name comes from the element class's $name property
    $customTypeHandler = xoops_getmodulehandler($type."Element", 'formulize');
    $customTypeObject = $customTypeHandler->create();
    return $customTypeObject->name;
}

/**
 * Returns the HTML formatted results of a defined Procedure (an "advanced calculation")
 *
 * Example:
 * $results = formulize_runAdvancedCalculation($acid);
 * print $results;
 *
 * @param string $acid The advanced calculation ID (ie: a Procedure from the admin UI)
 * @return mixed The output of the calculation
 */
function formulize_runAdvancedCalculation( $acid ) {
    $advanced_calculation_handler = xoops_getmodulehandler('advancedCalculation', 'formulize');
    $advCalcObject = $advanced_calculation_handler->get($acid);
    return $advanced_calculation_handler->calculate($advCalcObject);
}


/**
 * Undo HTML character encoding. Handles multiple levels of encoding, such as when & becomes &amp; and then &amp; becomes &amp;amp; and so on
 *
 * @param string $text Text to process
 * @param int $quotes Quote handling constant
 * @return string Text with HTML characters undone
 */
function undoAllHTMLChars($text,$quotes=ENT_QUOTES) {
    $text = html_entity_decode($text,$quotes);
    while (strstr($text,"&amp;")) {
        $text = html_entity_decode($text,$quotes);
    }
    return html_entity_decode($text,$quotes);
}


/**
 * Whether HTML purification is ENFORCED (true) or REPORT-ONLY (false = log which values it WOULD change,
 * but display them unfiltered).
 *
 * Why this exists: element types that declare their data is HTML (derived values, rich text) have their
 * markup preserved rather than escaped. That markup is admin-authored, but the DATA interpolated into it
 * is user-submitted - eg. $value = "<h1>Chef:</h1><ul><li>$name</li></ul>" where $name came from a text
 * box - so "admin-authored therefore trusted" is false, and a payload in $name would be live.
 *
 * Purifying that output fixes it, but purification also REMOVES markup some sites legitimately rely on:
 * <button>/onclick, <form>/<input>, <iframe>, <svg> are all stripped. Whether any given site depends on
 * that is not knowable in advance and most sites have no test suite to discover it. So report-only mode
 * runs the filter, logs which elements it WOULD change (identifiers only - see formulize_purifyHtmlValue),
 * but outputs the original, letting a site be assessed before enforcement is turned on.
 *
 * Driven by the 'formulizeEnforceHtmlPurification' Advanced setting (Settings -> Advanced -> Debugging).
 * Resolved once per request and cached. Fails SECURE (enforce) if the setting cannot be read - eg. before
 * the module update that registers it has run, or if the config handler is unavailable - consistent with
 * the fail-closed behaviour in the purifier.
 *
 * @return bool true to enforce purification, false for report-only
 */
function formulize_enforceHtmlPurification() {
    static $enforce = null;
    if($enforce === null) {
        $enforce = true; // fail secure if the setting cannot be resolved
				$formulize_purifyConfig = xoops_gethandler('config')->getConfigsByCat(0, getFormulizeModId());
				if(is_array($formulize_purifyConfig) AND isset($formulize_purifyConfig['formulizeEnforceHtmlPurification'])) {
					$enforce = (bool) $formulize_purifyConfig['formulizeEnforceHtmlPurification'];
				}
    }
    return $enforce;
}

/**
 * Make a value that is intentionally HTML safe for output, by allow-list filtering (HTML Purifier)
 * rather than escaping - so admin-authored formatting survives while script vectors do not.
 *
 * Fails CLOSED: if purification is unavailable or turned off site-wide, the value is HTML-ESCAPED
 * instead. Unpurified HTML is never returned. (This deliberately does not trust the enable_purifier
 * preference to keep us safe - that setting exists for content filtering, not for this.)
 *
 * See ai-context/xss-and-purification.md.
 *
 * @param string $value The raw value, as it will appear in the page
 * @param string $handle Optional. Element handle, used to tag the log events (never the value content)
 * @param int $entry_id Optional. Entry id, used to tag the log events
 * @param bool $alwaysFilter Optional. Filter the value even when the site's "Filter unsafe HTML from displayed data?"
 *        preference is off. That preference keeps sites that relied on unfiltered markup working, so a value that
 *        has only been shown as HTML since a newer option asked for it has no reason to bypass the filter.
 * @return string The value, purified (or escaped, if purification was not possible)
 */
function formulize_purifyHtmlValue($value, $handle = '', $entry_id = 0, $alwaysFilter = false) {

    global $myts;
    if(!is_string($value) OR $value === '') {
        return $value;
    }

    $purifierAvailable = false;
    $purified = null;
    if(class_exists('icms_core_HTMLFilter')) {
        $icmsConfigPurifier = icms::$config->getConfigsByCat(ICMS_CONF_PURIFIER);
        // NB: loose comparison on purpose. The comparison in icms_core_HTMLFilter::filterHTML is a
        // strict !== 0 against a value that arrives from the DB as a string, so it passes even when the
        // setting is off. We do not want to inherit that accident in either direction, so we read the
        // preference honestly here and fall back to escaping when it says purification is off.
        if(!isset($icmsConfigPurifier['enable_purifier']) OR $icmsConfigPurifier['enable_purifier'] != 0) {
            $purified = icms_core_HTMLFilter::filterHTML($value);
            $purifierAvailable = is_string($purified);
        }
    }

    if(!$purifierAvailable) {
        // fail closed - escape rather than emit markup we could not filter
        formulize_logPurifyEvent('html-purification-unavailable', $handle, $entry_id,
            "Could not purify this HTML element value; it was escaped instead. Check that HTML Purifier is installed and that the purifier preferences are set.");
        return $myts->htmlSpecialChars($value);
    }

    $enforce = ($alwaysFilter OR formulize_enforceHtmlPurification());
    if($purified !== $value AND !$enforce) {
        // Report-only: record WHERE purification would change something, so real installs can be assessed
        // before enforcement is turned on. Deliberately logs NO value content - the value is potentially
        // malicious markup, and the log viewer renders every field unescaped (Smarty autoescape is off
        // site-wide), so logging it would turn viewing the log into a stored-XSS sink. The identifiers
        // locate the element+entry precisely; inspect it in the app if the actual content is needed.
        formulize_logPurifyEvent('html-purification-report', $handle, $entry_id,
            "Purification WOULD alter this element's value, but it is being output unfiltered because HTML purification enforcement is off (report-only mode).");
    }

    return $enforce ? $purified : $value;
}

/**
 * Does an element store HTML that an admin chose to have shown as formatting? Its values are then purified,
 * not escaped, wherever they are shown read-only, including in lists of linked elements that show them, and
 * their tags are taken out where only plain text can go, such as the options of a dropdown.
 * See ai-context/xss-and-purification.md.
 *
 * @param int|string|object $elementIdentifier The element id, handle, or object
 * @return bool True if the element's values are HTML to be shown as formatting
 * @formulizeElement $elementIdentifier one
 */
function formulize_elementStoresHtml($elementIdentifier) {
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$element = is_object($elementIdentifier) ? $elementIdentifier : $element_handler->get($elementIdentifier);
	if(!is_object($element)) {
		return false;
	}
	$elementTypeHandler = xoops_getmodulehandler($element->getVar('ele_type').'Element', 'formulize');
	return $elementTypeHandler ? $elementTypeHandler->storesHtml($element) : false;
}


/**
 * Purify a value that may be a (possibly nested) array of strings, preserving the array shape.
 * Scalars are handed to formulize_purifyHtmlValue (which returns non-strings untouched). Used where
 * entry data is exposed to a template layer as raw arrays - eg: template screens hand element-handle
 * values, and the whole $entry/$templateScreenData dataset, to admin-authored templates - so that every
 * string leaf is allow-list filtered before it can reach an HTML sink.
 * @param mixed $value A string, or an arbitrarily nested array of them
 * @param string $handle Optional element handle, for purify logging
 * @param int $entry_id Optional entry id, for purify logging
 * @return mixed The value with every string leaf purified; array structure preserved
 */
function formulize_purifyHtmlValueDeep($value, $handle = '', $entry_id = 0) {
    if(is_array($value)) {
        foreach($value as $k => $v) {
            $value[$k] = formulize_purifyHtmlValueDeep($v, $handle, $entry_id);
        }
        return $value;
    }
    return formulize_purifyHtmlValue($value, $handle, $entry_id);
}


/**
 * Record an HTML-purification event to both the Formulize log and the PHP error log, tagged with as much
 * structured element metadata as we can cheaply gather (form / element / entry identifiers).
 *
 * Deliberately logs NO value content: the value in question is potentially malicious markup, and both
 * sinks are unsafe for it - the log viewer renders fields unescaped (Smarty autoescape off site-wide), and
 * raw newlines would forge PHP-error-log lines. The identifiers are enough to locate the element+entry.
 *
 * @param string $event The formulize_event label
 * @param string $handle The element handle - used to resolve form_id/element_id, and named in the error_log line
 * @param int $entry_id The entry id the value belongs to
 * @param string $info A human-readable description containing NO value content
 */
function formulize_logPurifyEvent($event, $handle, $entry_id, $info) {
    $fields = array(
        'formulize_event' => $event,
        'entry_id' => $entry_id,
        'additional_info' => $info,
    );
    // the element object is served from _getElementObject's cache here, so this is cheap. element_id is
    // the structured identifier; the handle is only carried in the human-readable error_log line below.
    if($handle !== '' AND $element = _getElementObject($handle)) {
        $fields['form_id'] = $element->getVar('id_form');
        $fields['element_id'] = $element->getVar('ele_id');
    }
    writeToFormulizeLog($fields);
    error_log("Formulize: $event - element '$handle'".(isset($fields['form_id']) ? " (form ".$fields['form_id'].", entry $entry_id)" : " (entry $entry_id)").". $info");
}


/**
 * Include and evaluate code. Not used in Formulize directly, may be used in custom code in some systems, in relation to Procedures most likely. Kept in for backwards compatibility.
 *
 * This function includes and evaluates PHP code with optional execution. Takes
 * some code and instead of using eval to deal with it, it writes it to a file,
 * includes it, and then deletes the file this may be faster in some cases than
 * eval, although it is not currently used
 *
 * @param string $code PHP code to evaluate
 * @param bool $execute Flag to execute immediately. needs to be set to true,
 * so that the code will be run.  You can pass in multiple snippets of code at
 * different times, and then run them all at once.  The snippets will be
 * remembered between calls.
 * @param array $globals Global variables to pass. an array of the names of
 * global variables that you want included in the code
 * @param array $filterNames Filter names. an array of global variable names
 * that you want in this scope (the filters from Procedures is what this was
 * intended to support)
 * @return mixed Result of code evaluation
 */
function formulize_includeEval($code, $execute=false, $globals=array(), $filterNames=array()) {
    static $codeParts = array();
    $codeParts[] = $code;
    if ($execute) {
        foreach ($filterNames as $thisFilterName) {
            ${$thisFilterName} = $GLOBALS[$thisFilterName];
        }
        $fileName = XOOPS_ROOT_PATH."/cache/formulize_includeEval_".formulize_uniqueId();
        $fileHandle = fopen($fileName,"w");
        fwrite($fileHandle,"<?php \n global $".implode(", $",$globals).";\n");
        foreach ($codeParts as $thisCode) {
            fwrite($fileHandle,$thisCode);
        }
        fclose($fileHandle);
        include $fileName;
        unlink($fileName);
    }
}


/**
 * Add procedure choices to POST data
 *
 * This function adds procedure choices to the POST data for form processing.
 *
 * @param string $choices - List of choices to add
 * @return void
 */
function formulize_addProcedureChoicesToPost($choices) {
    if ($choices AND !strstr($choices,"&amp;")) {
        $choices = strip_tags(htmlspecialchars($choices)); // just in case this wasn't done prior to passing in
    }
    $acid_temp_parameters = $choices ? explode( "&amp;", $choices ) : array();
    $acid_parameters = array();
    if ($acid_temp_parameters) {
        foreach ($acid_temp_parameters as $parameter ) {
            $temp_pair = explode( "=", $parameter );
            if (strpos($temp_pair[0],"[")) {
                $bracketPos = strpos($temp_pair[0],"[");
                $bracketPosEnd = strpos($temp_pair[0],"]",$bracketPos);
                $_POST[substr($temp_pair[0],0,$bracketPos)][substr($temp_pair[0],$bracketPos+1,$bracketPosEnd-$bracketPos-1)] = $temp_pair[1];
            } else {
                $_POST[$temp_pair[0]] = isset($temp_pair[1]) ? $temp_pair[1] : null;
            }
        }
    }
}

/**
 * This function removes required field flags for fields that cannot be made required.
 *
 * @param string $type - the Formulize element type
 * @param int $req - a required flag value that will be returned, if the element type can in fact support required fields
 * @return boolean|int Returns false if the element cannot be made required, otherwise returns $req
 */
function removeNotApplicableRequireds($type, $req=0) {
	if (file_exists(XOOPS_ROOT_PATH."/modules/formulize/class/".$type."Element.php")) {
		$customTypeHandler = xoops_getmodulehandler($type."Element", 'formulize');
		$customTypeElement = $customTypeHandler->create();
		if ($customTypeElement->adminCanMakeRequired) {
				return $req;
		}
	}
	return false;
}

/**
 * Check for { } filter conditions, which are not in GET params, and which are valid element handles for the declared form, and catalogue them as condition triggers for the specified element.
 * @param string $renderedElementMarkupName The markup handle for the element that would be dependent on a change in the dynamic filter value, ie: de_FID_ENTRYID_ELEMENTID
 * @param array $conditions A standard array of filter conditions, four keys, for element op term all/oom, and each is itself and array of the items (match based on key to get a set)
 * @param int|string|object $sourceForm A form id, form handle, or form object, representing the form in which any { } terms should be found
 * @param object $screen Optional. The screen object that is in effect, if any (may be null)
 * @return boolean Returns false if the inputs are not valid conditions or not a valid source form, returns true otherwise.
 */
function catalogDynamicFilterConditionElements($renderedElementMarkupName, $conditions, $sourceForm, $screen = null) {
	// validate conditions
	if(!is_array($conditions) OR !isset($conditions[2])) {
		return false;
	}
	$filterTerms = $conditions[2];
	if(!is_array($filterTerms)) {
		return false;
	}
	// validate form
	if(!is_object($sourceForm) OR !is_a($sourceForm, 'formulizeForm')) {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(is_numeric($sourceForm)) {
			$sourceForm = $form_handler->get($sourceForm);
		} else {
			$sourceForm = $form_handler->getByHandle($sourceForm);
		}
		if(!$sourceForm) {
			return false;
		}
	}
	$elementHandles = array();
	foreach($filterTerms as $term) {
		if (substr($term,0,1) == "{" AND substr($term,-1)=="}") {
			$bracketlessTerm = substr($term,1,-1);
			if(!isset($_GET[$bracketlessTerm]) AND in_array($bracketlessTerm,$sourceForm->getVar('elementHandles'))) {
				$elementHandles[] = $bracketlessTerm;
			}
		}
	}
	if($elementHandles) {
		catalogConditionalElement($renderedElementMarkupName, $elementHandles, $screen);
	}
	return true;
}

/**
 * This function will build a SQL-ready string, based on a data from a standard Formulize Conditions UI
 * See ai-context/conditions.md.
 *
 * @param array $conditions - the conditions as specified in the Formulize conditions UI, a multidimensional array, each condition is one element in the array, and each condition is made up of four elements itself: 0 - element id (the left side), 1 - operator, 2 - term (the right side), 3 - condition type (oom or all, 'match one or more' vs 'match all')
 * @param int|array $targetFormId - the id number of the form where things are being looked up. Or an array when doing an extraction query, in which the keys are the form ids and the values are the aliases of the forms in the query being constructed. If an array, the first key-value pair refers to the main form.
 * @param int|string $curlyBracketEntry - the id number of the entry from which curly bracket references to element handles should be resolved, or 'new' if we are working with a new record not saved yet
 * @param int $userComparisonId - is the id that should be used to compare {USER} to when $entry is not "new".  In some cases we may want to pass in the owner of the entry rather than the current user.  When entry is "new" then the current user is always used.
 * @param int|object $curlyBracketForm - either the id or the form object for the form that should be used as the source form for any { } terms, ie: if the term is = {handleX} then this param is the form that handleX would be part of
 * @param string $targetAlias - the alias used in SQL to refer to the table that the conditions should apply to.  This is optional in general, but required if the query you're building for uses an alias!
 * @return array - returns an array with three elements: 0 - the 'match all' SQL suitable for the WHERE clause, 1 - the 'match one or more' SQL suitable for the WHERE clause, 2 - the join clause necessary for including the form that { } references are pointing to
 */
function buildConditionsFilterSQL($conditions, $targetFormId, $curlyBracketEntry=null, $userComparisonId=null, $curlyBracketForm=null, $targetAlias="") {

    if(!is_array($conditions) OR empty($conditions)) {
        return;
    }

    // { } terms refer to one entry, so they can only ever read one row of the form they refer to. Anything that isn't an entry id means there is no saved entry to read,
    // which is 'new', and the other markers for that, ie: 'proxy', or 'new_0' from code that makes several entries at once. Those all work like 'new' from here on, otherwise
    // they would go into the SQL as if they were an id. Asynchronous values stay under the key they came with, because they are saved under whatever the page passed in.
    $asynchronousDataKey = $curlyBracketEntry;
    if($curlyBracketEntry !== null) {
        $curlyBracketEntry = is_numeric($curlyBracketEntry) ? intval($curlyBracketEntry) : 'new';
    }

    // if we've been sent an array for the target form, then we're preparing a query for the extraction layer
    // in this case all the dynamic references are dependent on the particular record being evaluated by the database during the query
    // so lots of things are done differently from when we're just looking things up relative to a single known entry
    $extractionQuery = false;
    if(is_array($targetFormId)) {
        // first key-value pair is the main form
        // rest of the key-value pairs are whatever other forms are in the query
        $extractionQuery = true;
    }

    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $element_handler = xoops_getmodulehandler('elements', 'formulize');

		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$element_handler = xoops_getmodulehandler('elements', 'formulize');

    $conditionsfilter = "";
    $conditionsfilter_oom = "";
    $conditionsfilterArray = array();
    $conditionsfilter_oomArray = array();
    $curlyBracketFormFrom = "";
    $curlyBracketFormconditionsfilter = "";
    $curlyBracketFormconditionsfilter_oom = "";
    $filterElementHandles = array();
	$filterElementIds = array();
    foreach($conditions[0] as $i=>$conditionElementId) {
        if(isMetaDataField($conditionElementId)) {
            $filterElementIds[$i] = $conditionElementId;
            $filterElementHandles[$i] = $conditionElementId;
        } else {
            $conditionElementObject = $element_handler->get($conditionElementId);
            if(is_numeric($conditionElementId) AND $conditionElementObject) {
                $filterElementIds[$i] = $conditionElementId;
                $filterElementHandles[$i] = $conditionElementObject->getVar('ele_handle');
            } elseif(!is_numeric($conditionElementId) AND $conditionElementObject) {
                $filterElementIds[$i] = $conditionElementObject->getVar('ele_id');
                $filterElementHandles[$i] = $conditionElementId;
            } else {
                exit("Fatal Formulize Error: invalid form element in SQL condition. Please notify the webmaster.");
            }
        }
    }
    $filterOps = $conditions[1];
    // Whitelist the operators before any of them reach the SQL.
    if(is_array($filterOps)) {
        foreach($filterOps as $filterOpKey => $filterOpValue) {
            $cleanFilterOp = is_string($filterOpValue) ? formulize_conditionsCleanOps($filterOpValue) : "";
            $filterOps[$filterOpKey] = ($cleanFilterOp !== "") ? $cleanFilterOp : "=";
        }
    }
    $filterTerms = $conditions[2];
    $filterTypes = $conditions[3];
    $targetFormObject = "";
    for ($filterId = 0;$filterId<count((array) $filterElementHandles);$filterId++) {

            $filterOps[$filterId] = $filterOps[$filterId] == 'NOT' ? '!=' : $filterOps[$filterId]; // convert NOT to != to avoid syntax error
            // if this filter term is a { } term that matches a $_GET value, then let's use that instead
            if (substr($filterTerms[$filterId],0,1) == "{" AND substr($filterTerms[$filterId],-1)=="}") {
                    $bracketlessFilterTerm = substr($filterTerms[$filterId],1,-1);
                    if (isset($_GET[$bracketlessFilterTerm])) {
                            $filterTerms[$filterId] = formulize_db_escape($_GET[$bracketlessFilterTerm]);
                    }
            }

            // if the filter is a { } filter, then deduce the curlybraketform if necessary, or verify that it is a valid handle in the curlyBraketForm if one was declared explicitly,
            // otherwise ignore this term since it is not valid
            // this can happen if you have an element that is used in different places in an application, and it is filtered by one value in one place, and another value in another place, but not both at the same time
            // Allow terms if there is an asynchronous match waiting to be made - used for prepop subforms sometimes
            if (substr($filterTerms[$filterId],0,1) == "{" AND substr($filterTerms[$filterId],-1)=="}") {
                    $bareFilterTerm = substr($filterTerms[$filterId],1,-1);
                    if (!$extractionQuery) {
                            if(is_numeric($curlyBracketForm)) { // curlyBracketForm could be passed in as an id, in which case we need to unpack it and validate the handle once
                                    $curlyBracketForm = $form_handler->get($curlyBracketForm);
                            }
                            if(!in_array($bareFilterTerm,$curlyBracketForm->getVar('elementHandles'))
                                    AND !isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$bareFilterTerm])
                                    AND $bareFilterTerm != 'USER'
                                    AND $bareFilterTerm != 'USER_ID'
                                    AND $bareFilterTerm != 'USERID'
                                    AND $bareFilterTerm != 'BLANK'
																		AND $bareFilterTerm != 'ID'
                                    AND !strstr($filterTerms[$filterId], '{TODAY')) {
                                    continue;
                            }
                    } else {
                            // curlyBracketForm is dependent on the form the handle is referencing
                            if($bareFilterTerm != 'USER'
                                    AND $bareFilterTerm != 'USER_ID'
                                    AND $bareFilterTerm != 'USERID'
                                    AND $bareFilterTerm != 'BLANK'
																		AND $bareFilterTerm != 'ID'
                            AND !strstr($filterTerms[$filterId], '{TODAY')) {
                                    if($filterTermElement = $element_handler->get($bareFilterTerm)) {
                                            $curlyBracketForm = $form_handler->get($filterTermElement->getVar('id_form'));
                                            // AND FOR NOW, WE DON'T SUPPORT { } DYNAMIC TERMS ON EXTRACTION QUERIES...WHAT WOULD THAT EVEN MEAN...we could possibly do this, it would require a lot of further complications in the SQL
                                            continue;
                                    } elseif(isset($_POST[$bareFilterTerm]) OR isset($_GET[$bareFilterTerm])) {
                                            // term is a URL or POST reference, so grab that
                                            if(!isMetaDataField($filterElementHandles[$filterId]) AND $filterElementObject = $element_handler->get($filterElementHandles[$filterId])) {
                                                $curlyBracketForm = $filterElementObject->getVar('id_form');
                                            } else {
                                                $curlyBracketForm = $form_handler->get(key($targetFormId)); // default to main form, if term is not an element (could be metadata... or a mistake)
                                            }
                                            $filterTerms[$filterId] = isset($_POST[$bareFilterTerm]) ? $_POST[$bareFilterTerm] : $_GET[$bareFilterTerm];
                                            $bareFilterTerm = $filterTerms[$filterId];
                                    } else {
                                            // don't know what the term is!
                                            global $xoopsUser;
                                            if($xoopsUser AND in_array(XOOPS_GROUP_ADMIN, $xoopsUser->getGroups())) {
                                                    print "Error: { } term could not be resolved. Were you expecting it to be in the URL?";
                                            }
                                            return;
                                    }
                            } else {
                                    // { } term is not a handle reference, or a URL reference, it's one of our reserved keywords, so use the main form (first key in the fid-alias array map that was passed in)
                                    reset($targetFormId);
                                    $curlyBracketForm = $form_handler->get(key($targetFormId));
                            }
                    }
            }
            if(!$extractionQuery AND !$targetFormObject) { // setup the targetFormObject once, based on the passed in targetFormId
                    $targetFormObject = $form_handler->get($targetFormId, true); // true forces inclusion of all element types
            } elseif($extractionQuery) {
                    // target form and alias depends on which form the filter element handle belongs to
                    if($elementObject = $element_handler->get($filterElementIds[$filterId])) {
                            $targetFormObject = $form_handler->get($elementObject->getVar('id_form'), true); // true forces inclusion of all element types
                            $targetAlias = $targetFormId[$elementObject->getVar('id_form')];
                    } elseif(isMetaDataField($filterElementIds[$filterId])) {
                            $targetFormObject = $form_handler->get(key($targetFormId), true); // true forces inclusion of all element types
                            $targetAlias = $targetFormId[key($targetFormId)];
                    } else {
                            print 'ERROR: could not gather element information for "'.strip_tags(htmlspecialchars($filterElementIds[$filterId])).'" when creating a SQL filter.';
                            continue;
                    }
            }
            $targetAlias .= ($targetAlias AND substr($targetAlias, -1) != '.') ? "." : ""; // add a period to the end of the alias, if there is an alias and if it doesn't have a dot, so it will work in the sql statement

            list($conditionsFilterComparisonValue, $thisCurlyBracketFormFrom) =  _buildConditionsFilterSQL($filterId, $filterOps, $filterTerms, $filterElementIds, $curlyBracketEntry, $userComparisonId, $curlyBracketForm, $element_handler, $form_handler, $asynchronousDataKey);

            // regular conditions
            if ($filterTypes[$filterId] != "oom" AND !strstr($conditionsFilterComparisonValue, "curlybracketform")) {
                    $needIntroBoolean = true;
                    list($conditionsfilter, $thiscondition) = _appendToCondition($conditionsfilter, "AND", $needIntroBoolean, $targetAlias, $filterElementHandles[$filterId], $filterOps[$filterId], $conditionsFilterComparisonValue, $filterTerms[$filterId]);
                    if($thiscondition) {
                            $conditionsfilterArray[$targetFormObject->getVar('id_form')][] = $thiscondition;
                    }
            // regular oom conditions
            } elseif(!strstr($conditionsFilterComparisonValue, "curlybracketform")) {
                    $needIntroBoolean = true;
                    list($conditionsfilter_oom, $thiscondition) = _appendToCondition($conditionsfilter_oom, "OR", $needIntroBoolean, $targetAlias, $filterElementHandles[$filterId], $filterOps[$filterId], $conditionsFilterComparisonValue, $filterTerms[$filterId]);
                    if($thiscondition) {
                            $conditionsfilter_oomArray[$targetFormObject->getVar('id_form')][] = $thiscondition;
                    }
            // curlybracketform conditions
            } elseif($filterTypes[$filterId] != "oom") {
                    $needIntroBoolean = false;
                    list($curlyBracketFormconditionsfilter, $thiscondition) = _appendToCondition($curlyBracketFormconditionsfilter, "AND", $needIntroBoolean, $targetAlias, $filterElementHandles[$filterId], $filterOps[$filterId], $conditionsFilterComparisonValue, $filterTerms[$filterId]);
                    if($thiscondition) {
                            $conditionsfilterArray[$targetFormObject->getVar('id_form')][] = $thiscondition;
                    }
            // curlybracketform oom conditions
            } else {
                    $needIntroBoolean = false;
                    list($curlyBracketFormconditionsfilter_oom, $thiscondition) = _appendToCondition($curlyBracketFormconditionsfilter_oom, "OR", $needIntroBoolean, $targetAlias, $filterElementHandles[$filterId], $filterOps[$filterId], $conditionsFilterComparisonValue, $filterTerms[$filterId]);
                    if($thiscondition) {
                            $conditionsfilter_oomArray[$targetFormObject->getVar('id_form')][] = $thiscondition;
                    }
            }

            $curlyBracketFormFrom = $thisCurlyBracketFormFrom ? $thisCurlyBracketFormFrom : $curlyBracketFormFrom; // if something was returned, use it, otherwise, stick with what we've got -- NOTE THIS MEANS YOU CAN'T HAVE DIVERGENT CURLY BRACKET REFERENCES??!!

    }

    // The form that { } terms refer to is joined on just the entry being referred to, so there is one row to read the referenced values from, and no entry in the query is lost by the join.
    // The conditions go in the WHERE clause along with all the others, so they work with whatever else the query has in its WHERE clause. That matters for a linked element's options,
    // where the WHERE clause is ( ...conditions... ) OR t1.entry_id IN (the selected options). A condition in the ON clause of an INNER JOIN would remove a selected option before that OR is reached.
    // Each condition still has AND curlybracketform.`entry_id`=... on the end. If the entry doesn't exist, the join has nothing to read, and that is what makes the condition not match.
    // ie: comments != {staff_comments} in entry 3 becomes
    // FROM surveys AS t1 LEFT JOIN staff AS curlybracketform ON curlybracketform.`entry_id`=3 WHERE ... AND ( NOT (...) AND curlybracketform.`entry_id`=3 )
    if($curlyBracketFormFrom) {
        $curlyBracketEntryQuoted = $curlyBracketEntry == 'new' ? "'new'" : $curlyBracketEntry; // can't put text into the query without quotes!
        $curlyBracketFormFrom = " LEFT JOIN $curlyBracketFormFrom ON curlybracketform.`entry_id`=$curlyBracketEntryQuoted ";
        if($curlyBracketFormconditionsfilter) {
            $conditionsfilter .= $conditionsfilter ? " AND $curlyBracketFormconditionsfilter " : " AND ( $curlyBracketFormconditionsfilter ";
        }
        if($curlyBracketFormconditionsfilter_oom) {
            $conditionsfilter_oom .= $conditionsfilter_oom ? " OR $curlyBracketFormconditionsfilter_oom " : " AND ( $curlyBracketFormconditionsfilter_oom ";
        }
    }

    // close any brackets created by the need for an intro boolean
    $conditionsfilter .= $conditionsfilter ? ")" : "";
    $conditionsfilter_oom .= $conditionsfilter_oom ? ")" : "";

    if($extractionQuery) { // when preparing for extract layer, we need to pass back an array of the parts, so they can be handled individually as required
        $conditionsfilterArray[0] = $conditionsfilter; // stick the whole thing on as the first item, individual parts grouped by form go next
        $conditionsfilter = $conditionsfilterArray;
        $conditionsfilter_oomArray[0] = $conditionsfilter_oom;
        $conditionsfilter_oom = $conditionsfilter_oomArray;
    }

    return array($conditionsfilter, $conditionsfilter_oom, $curlyBracketFormFrom);
}

/**
 * Append a condition to an existing SQL snippet
 *
 * @param string $condition - the existing SQL we are appending to
 * @param string $andor - The logical operator (AND/OR) that should be used to connect the new condition to the existing one(s)
 * @param bool $needIntroBoolean - Flag to indicate if when starting a condition from blank, it should be wrapped in "AND ( )" or not
 * @param string $targetAlias - The table alias that should be used to scope the element handle
 * @param string $filterElementHandle - The element handle/field name that is used in the condition
 * @param string $filterOp - The operator that is used in the condition
 * @param mixed $conditionsFilterComparisonValue - The term, or a more complex string, that is used on the right side of the operator in the condition
 * @param string $filterTerm - The original filter term, that gave rise to the conditionsFilterComparisonValue. Relevant if it is a { } term that dynamically references another field in the query
 * @return string The updated condition with the new condition appended appropriately
 */
function _appendToCondition($condition, $andor, $needIntroBoolean, $targetAlias, $filterElementHandle, $filterOp, $conditionsFilterComparisonValue, $filterTerm) {

    if(!$conditionsFilterComparisonValue
       AND $conditionsFilterComparisonValue !== 0
       AND $conditionsFilterComparisonValue !== "0") {
        return array($condition, $conditionsFilterComparisonValue);
    }

    if(!$condition AND $needIntroBoolean) {
        $condition = " AND (";
    } elseif(!$condition AND !$needIntroBoolean) {
        $condition = "";
    } else {
        $condition .= " $andor ";
    }
    $dbSource = isset($GLOBALS['formulize_DBSourceJoin'][$filterElementHandle]) ? "(".$GLOBALS['formulize_DBSourceJoin'][$filterElementHandle].")" : "$targetAlias`".$filterElementHandle."`";
    if(strstr($conditionsFilterComparisonValue,'-->>ADDRIGHTSIDEANDOP<<--')) {
        $boolean = 'OR';
        if($filterOp == '!=' OR $filterOp == 'NOT LIKE') {
            $boolean = 'AND';
        }
        $conditionsFilterComparisonValue = str_replace("-->>ADDRIGHTSIDEANDOP<<--", " $boolean $dbSource $filterOp ", $conditionsFilterComparisonValue);
    }

		// if we snuck a field reference into the comparison value, then make sure it is fully qualified
		$conditionsFilterComparisonValue = str_replace([" $filterElementHandle ", " `$filterElementHandle` "], " $dbSource ", $conditionsFilterComparisonValue);
		// the comparison value can be the whole condition, marked with -->>WHOLECONDITION<<--, when it can't be written as "field op value". That happens when the field has
		// to go inside a subquery or a function, or when a NULL check goes alongside a comparison with several parts, and the brackets have to go around particular parts.
		// The field is still qualified by the replacement above, and the whole condition is put in brackets, but "field op" is not put in front of it.
		// ie: -->>WHOLECONDITION<<--( `artifacts_donor` IS NULL OR `artifacts_donor` NOT IN (SELECT ...) ) becomes (( t1.`artifacts_donor` IS NULL OR t1.`artifacts_donor` NOT IN (SELECT ...) ))
		// Each place that builds one has an example of what it looks like.
		if(strpos($conditionsFilterComparisonValue, '-->>WHOLECONDITION<<--') !== false) {
			$thiscondition = "(".str_replace('-->>WHOLECONDITION<<--', '', $conditionsFilterComparisonValue).")";
			$condition .= $thiscondition;
			return array($condition, $thiscondition);
		}
		// setup the condition
		$thiscondition = "($dbSource $filterOp $conditionsFilterComparisonValue)";
		// handle any extra bracket funkiness that might be needed
		$thiscondition = strpos($thiscondition, '-->>OPENONEEXTRABRACKET<<--') !== false ? "(".str_replace("-->>OPENONEEXTRABRACKET<<--", "", $thiscondition) : $thiscondition;
		$thiscondition = strpos($thiscondition, '-->>OPENEXTRABRACKETANDCLOSEHERE<<--') !== false ? "(".str_replace("-->>OPENEXTRABRACKETANDCLOSEHERE<<--", ")", $thiscondition) : $thiscondition; // sometimes the comparison value contains multiple parts, and we need to encapsulate some, but not others
		// possibly we need to flip the order around the LIKE operator,
		// if the dbSource field is a single value field, and the filter comparison value is a reference to an element that is a multi value field
		// this is a concession to the fact that it's conceptually difficult to know which side of the operator has which kind of values when specifying a comparison in the UI. Trying to help the user when things are messy.
		if(($filterOp == "LIKE" OR $filterOp == "NOT LIKE")
			AND !isset($GLOBALS['formulize_DBSourceJoin'][$filterElementHandle])
			AND substr($filterTerm,0,1) == "{"
			AND substr($filterTerm,-1)=="}") {
			$element_handler = xoops_getmodulehandler('elements', 'formulize');
			$filterElementObject = $element_handler->get($filterElementHandle);
			$termElementObject = $element_handler->get(substr($filterTerm,1,-1));
			if($filterElementObject AND $termElementObject
				AND $filterElementObject->isLinked
				AND $filterElementObject->canHaveMultipleValues == false
				AND $termElementObject->canHaveMultipleValues == true) {
					if($andPos = strpos($conditionsFilterComparisonValue, 'AND curlybracketform.`entry_id`')) {
						$entryIdLimit = substr($conditionsFilterComparisonValue, $andPos);
						$thiscondition = "( curlybracketform.`".substr($filterTerm,1,-1)."` $filterOp CONCAT('%,', $dbSource, ',%') $entryIdLimit)";
					} elseif($termElementObject->isLinked) { // going off an asynch value passed in by conditional element? Flip LIKE to IN if the term we're comparing to is linked (because the asynch values will be valid numbers for an IN comparison)
						$thisConditionParts = explode($filterOp, substr($thiscondition, 1, -1));
						$thiscondition = "(" . $thisConditionParts[0] . " ". str_replace("LIKE", "IN", $filterOp) ." ". str_replace(",','%')", ")", str_replace("CONCAT('%',',", "(", $thisConditionParts[1])) . ")";
					}
			}
		}
    $condition .= $thiscondition;
    return array($condition, $thiscondition);
}

/**
 * Convert a filter term to the comparison value that should be used in an actual SQL query. Some filter terms need interpretation because they are dynamic references with { } or they are values that should be looked up in a subquery, etc
 *
 * @param int $filterId - The key in the set of filter condition metadata that we're working with. Used to retrieve the appropriate value from the filterOps and filterTerms and filterElementIds arrays
 * @param array $filterOps - The operators for all the conditions being processed. The specific op for the condition we care about can be retrieved with the filterId. The filterOps are passed by reference so we can modify them in this function if necessary.
 * @param array $filterTerms - The terms for all the conditions being processed. The specific term for the condition we care about can be retrieved with the filterId. The filterTerms are passed by reference so we can modify them in this function if necessary.
 * @param array $filterElementIds - The element IDs for all the conditions being processed. The specific element ID for the condition we care about can be retrieved with the filterId.
 * @param int|string $curlyBracketEntry - The entry Id of the entry that any { } references in the term would be referring to, or 'new' if we are working with a new record not saved yet
 * @param int $userComparisonId - The user ID that should be used to resolve any {USER} references
 * @param object $curlyBracketForm - The form object for the form that any { } references in the term would be referring to
 * @param object $element_handler - The XOOPS/ICMS element handler
 * @param object $form_handler - The XOOPS/ICMS form handler
 * @param int|string $asynchronousDataKey - The key that any asynchronous values for the entry are under, which is what the page passed in as the entry
 * @return array retturns an array with two elements: 0 - the comparison value that should be used in the SQL query, 1 - any additional join clause that is necessary if the term involves a reference to another form
 */
function _buildConditionsFilterSQL($filterId, &$filterOps, &$filterTerms, $filterElementIds, $curlyBracketEntry, $userComparisonId, $curlyBracketForm, $element_handler, $form_handler, $asynchronousDataKey) {

    global $xoopsDB;
    $curlyBracketEntryQuoted = $curlyBracketEntry == 'new' ? "'new'" : $curlyBracketEntry; // can't put text into the query without quotes!
    $conditionsFilterComparisonValue = NULL;
    $nullClauseHandled = false; // a NULL comparison is added at most once per condition, see createNullForComparisonValueIfNecessary
    $curlyBracketFormFrom = "";
    $filterTerms[$filterId] = trim($filterTerms[$filterId]);
    $bareFilterTerm = substr($filterTerms[$filterId],1,-1);
    $filterElementObject = $element_handler->get($filterElementIds[$filterId]);
    $filterIsOnADate = _conditionIsOnADate($filterElementObject, $filterElementIds[$filterId] ?? '');
    $filterIsOnATime = (is_object($filterElementObject) AND elementTypeIsOrExtends($filterElementObject, 'time'));
    $filterHandle = is_object($filterElementObject) ? $filterElementObject->getVar('ele_handle') : ($filterElementIds[$filterId] ?? '');
    if ($filterOps[$filterId] == "NOT") { $filterOps[$filterId] = "!="; }
    $filterOps[$filterId] = formulize_operatorForINCondition($filterOps[$filterId], $filterElementObject, $filterTerms[$filterId]);
    $likebits = "";
    $origlikebits = "";
		$overrideReturnedOp = "";
		$curlyBracketINNeedsSingleQuotes = false; // used to track whether an IN term is a { } term for one value, which is quoted like any other value, and then put in brackets at the end
    if (strstr(strtoupper($filterOps[$filterId]), "LIKE")) {
        if(!strstr(trim($filterTerms[$filterId]), '%')) {
            $likebits = "%";
            $origlikebits = "%";
        }
        $quotes = "'";
		} elseif (strstr(strtoupper($filterOps[$filterId]), "IN")) {
				$likebits = '';
				$quotes = '';
				// A reference to an element that holds several values is a list already, so its values are used as if they had been typed as the list.
				// ie: era IN {eras} holding *=+*:BCE*=+*:CE becomes (t1.`era` IN ('BCE','CE')), and name IN {artifacts} holding ,4,3, is a list of the names of artifacts 4 and 3
				$filterTermParts = _valuesInReferenceForINCondition($filterElementObject, $filterTerms[$filterId], $curlyBracketEntry, $asynchronousDataKey, $curlyBracketForm);
				$termIsAListOfReferencedValues = is_array($filterTermParts);
				if($filterTermParts === false) {
					return array("-->>WHOLECONDITION<<-- 1=0 ", ""); // the entry being referred to doesn't exist
				} elseif($filterTermParts === array()) {
					return array(($curlyBracketEntry == 'new'
						? _newEntryWithNoValueForConditionsFilterSQL($filterOps[$filterId])
						: _blankComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], $filterOps[$filterId])), "");
				} elseif($filterTermParts === null) {
					$filterTermParts = explode(',',$filterTerms[$filterId]);
					foreach($filterTermParts as $i=>$ftp) {
						$filterTermParts[$i] = trim(htmlspecialchars_decode($ftp, ENT_QUOTES), " \n\r\t\v\x00\"'"); // trim any white space and single or double quotes the user might have put on the terms
						$filterTermParts[$i] = _convertLiteralTermForConditionsFilterSQL($filterElementObject, $filterTermParts[$i]);
					}
				}
				if (!$termIsAListOfReferencedValues AND substr($filterTerms[$filterId],0,1) == "{" AND substr($filterTerms[$filterId],-1)=="}") {
					$curlyBracketINNeedsSingleQuotes = true;
				} elseif($filterIsOnADate AND !$filterTermParts = array_values(array_filter($filterTermParts, 'formulize_termIsADate'))) {
					// Terms that aren't dates are removed from the list, because MySQL gives an error if a date is compared with text. With none left, it's decided here.
					$conditionsFilterComparisonValue = _termThatIsNotADateForConditionsFilterSQL($filterOps[$filterId]);
					$nullClauseHandled = true;
				} elseif($filterIsOnATime AND !$filterTermParts = array_values(array_filter($filterTermParts, 'formulize_termIsATime'))) {
					// The same for times, which the database would read as midnight (see formulize_termIsATime)
					$conditionsFilterComparisonValue = _termThatIsNotADateForConditionsFilterSQL($filterOps[$filterId]);
					$nullClauseHandled = true;
				} else {
				// use @#.&%$ to stand in for single quote, because the filter term is escaped below, and we need to add single quotes back in later so they aren't mangled by the escaping
					$filterTerms[$filterId] = "(@#.&%$".implode("@#.&%$,@#.&%$",$filterTermParts)."@#.&%$)";
				}
				$overrideReturnedOp = "IN";
    } else {
        $quotes = is_numeric($filterTerms[$filterId]) ? "" : "'";
        $filterOps[$filterId] = $filterOps[$filterId] == "=" ? "<=>" : $filterOps[$filterId];
    }

    if(!isset($filterElementIds[$filterId])) {
				$bt = debug_backtrace();
				foreach($bt as $thisBT) {
					print $thisBT['file'] . ' - ' . $thisBT['function'] . ' - ' . $thisBT['line'].'<br>';
				}
        print "Critical Error: You have a condition set that is relying on an deleted or renamed element: ".$filterElementIds[$filterId]." OR ".$filterId."<br>";
        print "The terms of the condition are: ";
        print_r($filterTerms);
        print "The elements on the target form are:  ";
        print_r($filterElementIds);
        exit();
		}

		$filterTerms[$filterId] = parseUserAndToday($filterTerms[$filterId], $filterElementIds[$filterId]); // pass element so we can check if it is a userlist and compare {USER} based on id instead of name
		if(strstr($filterTerms[$filterId], '{ID}')) {
			$filterTerms[$filterId] = str_replace('{ID}',intval($curlyBracketEntry),$filterTerms[$filterId]);
		}
		// IN terms were converted part by part above, and are now wrapped in placeholder quotes and brackets
		$termAsTyped = $filterTerms[$filterId]; // before it's converted to the value the element stores, for matching part of a date as the site shows it, below
		if($overrideReturnedOp != "IN") {
			$filterTerms[$filterId] = _convertLiteralTermForConditionsFilterSQL($filterElementObject, $filterTerms[$filterId], strstr(strtoupper($filterOps[$filterId]), "LIKE") !== false);
		}
		// an empty term is a search for blanks, the same as {BLANK}, so both NULL and '' are found, and 0 isn't in a numeric field
		// LIKE '' and NOT LIKE '' too, which is what they mean when elements are displayed (buildEvaluationCondition). Nothing is before or after a blank, see _blankComparisonForConditionsFilterSQL
		if($filterTerms[$filterId] === '' AND $overrideReturnedOp != "IN") {
			$filterTerms[$filterId] = '{BLANK}';
		}

		if(!isMetaDataField($filterElementIds[$filterId])) {
				$targetElementObject = $element_handler->get($filterElementIds[$filterId]);
				$targetElementEleValue = $targetElementObject->getVar('ele_value'); // get the properties of the source element
		}

		// *** A WHOLE YEAR OR MONTH ON A DATE, IE: 2026 OR MARCH, IS A RANGE OF DAYS, THE SAME AS IN A SEARCH OF A LIST OF ENTRIES
		// When an entry was made or modified has a time as well, so on those a day is a range too, ie: 2026-03-05, August 21 2020 or {TODAY} is every moment
		// of that day, as the person sees it, and not only midnight (see formulize_dateSpanInTerm). A term with a time in it is compared as it is, further down.
		if($filterIsOnADate
			AND $overrideReturnedOp != "IN"
			AND (substr($filterTerms[$filterId],0,1) != "{" OR substr($filterTerms[$filterId],-1) != "}")
			AND $datePeriod = formulize_dateSpanInTerm($filterTerms[$filterId], !is_object($filterElementObject), strstr(strtoupper($filterOps[$filterId]), "LIKE") !== false)
			AND $dateRangeComparison = _dateRangeComparisonForConditionsFilterSQL($datePeriod, $filterOps[$filterId], $filterHandle)) {
			$conditionsFilterComparisonValue = $dateRangeComparison;
			$nullClauseHandled = true;
		}

		// *** PART OF A DATE ON A DATE ELEMENT, WITH LIKE, MATCHES THE DATE AS THE SITE SHOWS IT TOO, IE: LIKE 03/2026 ON A SITE THAT SHOWS DATES AS d/m/Y
		// See formulize_dateLikeComparison. What's particular to conditions is that a blank date doesn't have the term in it, so NOT LIKE takes it in, alongside the comparison.
		// The field goes inside DATE_FORMAT(), so this is a whole condition, and it's written as ` handle ` so _appendToCondition qualifies it there too.
		// ie: date LIKE 03/2026 becomes ( t1.`date` LIKE '%03/2026%' OR DATE_FORMAT( t1.`date` ,'%d/%m/%Y') LIKE '%03/2026%' )
		// and date NOT LIKE 03/2026 becomes ( t1.`date` IS NULL OR ( t1.`date` NOT LIKE '%03/2026%' AND DATE_FORMAT( t1.`date` ,'%d/%m/%Y') NOT LIKE '%03/2026%' ) )
		if($conditionsFilterComparisonValue === NULL
			AND $filterIsOnADate
			AND $filterTerms[$filterId] !== '{BLANK}'
			AND (substr($filterTerms[$filterId],0,1) != "{" OR substr($filterTerms[$filterId],-1) != "}")
			AND $dateLikeComparison = formulize_dateLikeComparison($filterOps[$filterId], " `$filterHandle` ", $filterTerms[$filterId], $termAsTyped, $likebits)) {
			$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<-- ".($filterOps[$filterId] == 'NOT LIKE' ? " `$filterHandle` IS NULL OR " : "").$dateLikeComparison;
			$nullClauseHandled = true;
		}

		// *** PART OF A TIME ON A TIME ELEMENT, WITH LIKE, MATCHES THE TIME AS THE ELEMENT SHOWS IT, IE: LIKE 5: FINDS 5:30am AND 5:30pm ON AN ELEMENT THAT SHOWS 12-HOUR TIMES
		// See formulize_timeSearchTerm. A blank time doesn't have the term in it, so NOT LIKE takes it in, the same as dates.
		if($conditionsFilterComparisonValue === NULL
			AND is_object($filterElementObject)
			AND elementTypeIsOrExtends($filterElementObject, 'time')
			AND $likebits === '%'
			AND $filterTerms[$filterId] !== '{BLANK}'
			AND (substr($filterTerms[$filterId],0,1) != "{" OR substr($filterTerms[$filterId],-1) != "}")) {
			$timeTypeHandler = xoops_getmodulehandler($filterElementObject->getVar('ele_type')."Element", "formulize");
			$timeFormats = $timeTypeHandler->getTimeFormatStrings($filterElementObject);
			if($timeLikeComparison = formulize_timeLikeComparison($filterOps[$filterId], " `$filterHandle` ", formulize_timeSearchTerm($termAsTyped, $filterTerms[$filterId], $timeFormats), $timeFormats[0])) {
				$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<-- ".($filterOps[$filterId] == 'NOT LIKE' ? " `$filterHandle` IS NULL OR " : "").$timeLikeComparison;
				$nullClauseHandled = true;
			}
		}

		// *** ANY OTHER TERM ON A TIME THAT ISN'T A TIME, IE: BREAD, CAN'T BE COMPARED WITH ONE, THE SAME AS DATES
		// The database would read it as midnight. See formulize_termIsATime and formulize_dateComparedWithTermThatIsNotADate. A { } term is resolved further down.
		// ie: time != bread becomes (1=1 ) and time > bread becomes (1=0 )
		if($conditionsFilterComparisonValue === NULL
			AND $filterIsOnATime
			AND $overrideReturnedOp != "IN"
			AND $filterTerms[$filterId] !== '{BLANK}'
			AND (substr($filterTerms[$filterId],0,1) != "{" OR substr($filterTerms[$filterId],-1) != "}")
			AND !formulize_termIsATime($filterTerms[$filterId])
			AND $termThatIsNotATime = _termThatIsNotADateForConditionsFilterSQL($filterOps[$filterId])) {
			$conditionsFilterComparisonValue = $termThatIsNotATime;
			$nullClauseHandled = true;
		}

		// *** ANY OTHER TERM ON A DATE THAT ISN'T A DATE, IE: BREAD, CAN'T BE COMPARED WITH ONE
		// See formulize_dateComparedWithTermThatIsNotADate. A { } term is resolved further down.
		// ie: date != bread becomes (1=1 ) and date > bread becomes (1=0 )
		if($conditionsFilterComparisonValue === NULL
			AND $filterIsOnADate
			AND $overrideReturnedOp != "IN"
			AND $filterTerms[$filterId] !== '{BLANK}'
			AND (substr($filterTerms[$filterId],0,1) != "{" OR substr($filterTerms[$filterId],-1) != "}")
			AND !formulize_termIsADate($filterTerms[$filterId])
			AND $termThatIsNotADate = _termThatIsNotADateForConditionsFilterSQL($filterOps[$filterId])) {
			$conditionsFilterComparisonValue = $termThatIsNotADate;
			$nullClauseHandled = true;
		}

		// *** LIKE AND NOT LIKE ON AN ELEMENT WITH UI TEXT LOOK IN THE LABELS, SEE formulize_uiTextLikeComparison
		// What's particular to conditions is that a blank field doesn't have the term in it, so NOT LIKE takes it in, alongside the comparison.
		if($conditionsFilterComparisonValue === NULL
			AND ($filterOps[$filterId] == 'LIKE' OR $filterOps[$filterId] == 'NOT LIKE')
			AND (substr($filterTerms[$filterId],0,1) != "{" OR substr($filterTerms[$filterId],-1) != "}")
			AND $uiTextLikeComparison = formulize_uiTextLikeComparison($filterElementObject, $termAsTyped, $filterOps[$filterId], " `$filterHandle` ")) {
			$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<-- ".($filterOps[$filterId] == 'NOT LIKE' ? " `$filterHandle` IS NULL OR " : "").$uiTextLikeComparison;
			$nullClauseHandled = true;
		}

		// *** OPTION 1: FILTER TERM IS {BLANK}
    if ($filterTerms[$filterId]=="{BLANK}") {
      $filterTerms[$filterId]="";
      $conditionsFilterComparisonValue = _blankComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], $filterOps[$filterId]);
      $nullClauseHandled = true;

		// *** OPTION 2: THE TARGET ELEMENT IS A LINKED FIELD, NON-SNAPSHOT...
		// ie: left side is linked to something else
		// check for whether the source element is a linked element, and if so, figure out the entry id of the record in the source of that linked selectbox which matches the filter term instead
    } elseif (!isMetaDataField($filterElementIds[$filterId]) AND $targetElementObject->isLinked AND !$targetElementEleValue['snapshot']) {
				$targetElementEleValueProperties = formulize_linkedSourceParts($targetElementEleValue[2]); // split them up to get the properties of the linked selectbox that the source element is pointing at
				$targetSourceFid = $targetElementEleValueProperties[0]; // get the Fid that the source element is point at (the source of the source)
				$targetSourceFormObject = $form_handler->get($targetSourceFid); // get the form object based on that fid (we'll need the form handle later)
				$targetSourceHandle = $targetElementEleValueProperties[1]; // get the element handle in the source source form
				// now build a comparison value that contains a subquery on the source source form, instead of a literal match to the source form
				// a negation (!=, NOT LIKE) means that no linked value matches, so the subquery looks for the matching source entries, and the comparison excludes them
				$linkedNegation = ($filterOps[$filterId] == '!=' OR $filterOps[$filterId] == 'NOT LIKE');
				$subQueryOp = $filterOps[$filterId];
				if($filterOps[$filterId] == '!=' ) {
						$subQueryOp = '<=>';
				} elseif($filterOps[$filterId] == 'NOT LIKE') {
						$subQueryOp = 'LIKE';
				}
				$linkedHandle = $targetElementObject->getVar('ele_handle');

				// OPTION 2A: IF THE FILTER TERM IS DYNAMIC, FIGURE OUT THE DB AND LITERAL VALUES FOR THAT ELEMENT IN THE CURRENT ENTRY/CONTEXT
				if (substr($filterTerms[$filterId],0,1) == "{" AND substr($filterTerms[$filterId],-1)=="}") {
						$quotes = '';
						if (isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$bareFilterTerm])) {
								$dbValueOfTerm = formulize_db_escape($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$bareFilterTerm]);
								$filterTermToUse = "'".$dbValueOfTerm."'";
						} else {
								$filterTermToUse = " curlybracketform.`".formulize_db_escape($bareFilterTerm)."` ";
								$curlyBracketFormFrom = $xoopsDB->prefix("formulize_".$curlyBracketForm->getVar('form_handle'))." AS curlybracketform "; // set as a single value, we're assuming all { } terms refer to the same form
								// get the actual DB value of the term in the curly bracket entry
								$dbValueOfTerm = prepareLiteralTextForDB($filterElementObject, $filterTerms[$filterId], $curlyBracketEntry, $userComparisonId);
						}
						// establish the literal (human readable) value
						if (isset($GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$asynchronousDataKey][$bareFilterTerm])) {
								$literalTermToUse = $GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$asynchronousDataKey][$bareFilterTerm];
						} elseif($curlyBracketEntry != 'new') {
								$preppedFormatValue = prepvalues($dbValueOfTerm, $bareFilterTerm, $curlyBracketEntry); // will be an array
								if(is_array($preppedFormatValue) AND count((array) $preppedFormatValue)==1) {
										$preppedFormatValue = $preppedFormatValue[0]; // take the single value if there's only one, same as display function does
								}
								$literalTermToUse = $preppedFormatValue;
						} else {
								// for new entries maybe we should get the defaults?
								$literalTermToUse = '';
						}
						if($likebits) {
							$subQueryWhereClause = "ss.`$targetSourceHandle` $subQueryOp CONCAT('$likebits',$filterTermToUse,'$likebits')";
						} else {
							$subQueryWhereClause = "ss.`$targetSourceHandle` $subQueryOp $filterTermToUse";
						}
						if($literalTermToUse != $dbValueOfTerm) {
							// if there is a difference between the literal and DB term, setup an OR expression so we can catch both/all variations
							if(!is_array($literalTermToUse)) {
								$literalTermToUse = array($literalTermToUse);
							}
							$subQueryWhereClause = "(".$subQueryWhereClause; // add opening bracket to enclose ORs
							foreach($literalTermToUse as $thisLiteralTermToUse) {
								$thisLiteralTermToUse = formulize_db_escape($thisLiteralTermToUse);
								$literalQuotes = (is_numeric($thisLiteralTermToUse) AND !$likebits) ? "" : "'";
								$literalTermInSQL = "`$targetSourceHandle` ".$subQueryOp.$literalQuotes.$likebits.$thisLiteralTermToUse.$likebits.$literalQuotes;
								$specialCharsTerm = convertStringToUseSpecialCharsToMatchDB($thisLiteralTermToUse);
								if($specialCharsTerm != $thisLiteralTermToUse) {
										$literalTermInSQL .= " OR ".str_replace($thisLiteralTermToUse, $specialCharsTerm, $literalTermInSQL);
								}
								$subQueryWhereClause .= " OR ss.".$literalTermInSQL;
							}
							$subQueryWhereClause .= ")"; // close bracket
						}
						// figure out if the curlybracketform field is linked and pointing to the same source as the target element is pointing to
						// because if it is, then we don't need to do a subquery later, we just compare directly to the $filterTermToUse
						$curlyBracketElementObject = $element_handler->get($bareFilterTerm);
						if ($curlyBracketElementObject->isLinked) {
								$curlyBracketTargetElementEleValue = $curlyBracketElementObject->getVar('ele_value');
								$curlyBracketTargetElementEleValueProperties = formulize_linkedSourceParts($curlyBracketTargetElementEleValue[2]);
								$curlyBracketTargetSourceFid = $curlyBracketTargetElementEleValueProperties[0];
								$referencedEntryIds = _entryIdsInLinkedValue($dbValueOfTerm);
								if ($curlyBracketTargetSourceFid == $targetSourceFid AND $referencedEntryIds !== false AND in_array($filterOps[$filterId], array('<=>', '=', '!=', 'LIKE', 'NOT LIKE'))) {
									// = and LIKE mean the field has any of the referenced values, and != and NOT LIKE mean it has none of them, so they are exact opposites, and the order of
									// the values doesn't matter. The values are entry ids in the same source as the field, so they can be compared directly. See _anyOfComparisonForConditionsFilterSQL.
									// ie: collections = {collections} holding ,4,3, becomes (( t1.`artifacts_collections` LIKE '%,4,%' OR t1.`artifacts_collections` LIKE '%,3,%' ))
									// and donor != {donors} holding ,1,2, on a field that holds one value becomes (( t1.`artifacts_donor` IS NULL OR NOT ( t1.`artifacts_donor` IN (1,2) ) ))
									// A new entry with nothing chosen yet has no entry ids here, so it stays with the comparison below, which finds nothing. A list that depends on another list is empty until a choice is made.
									// A value taken out on screen in a new entry is different: = finds nothing, and the other operators ignore the condition, the same as on an element that isn't linked. That's what master does.
									if($curlyBracketEntry == 'new' AND empty($referencedEntryIds)) {
										return array(_newEntryWithNoValueForConditionsFilterSQL($filterOps[$filterId]), "");
									}
									$conditionsFilterComparisonValue = _linkedEntryIdsComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], $referencedEntryIds, $linkedNegation);
									$nullClauseHandled = true;
								} elseif ($curlyBracketTargetSourceFid == $targetSourceFid) {
									// a. the right value contains multiple, linked values, that point to the same source as the left side, which accepts multiple values. So we must compare against each possibility, if the match is not exact (ie: if it's LIKE or NOT LIKE)
									if($filterOps[$filterId] == 'LIKE' AND strpos(trim($dbValueOfTerm, ","),",") !== false AND $filterElementObject->canHaveMultipleValues) {
										$conditionsFilterComparisonValue = array();
										foreach(explode(",",trim($dbValueOfTerm, ",")) as $thisFilterTermPart) {
											$conditionsFilterComparisonValue[] = " CONCAT('$likebits', ',$thisFilterTermPart,', '$likebits') "; // filterTermToUse will already have , , around it so we don't need them in the two concat'd parts before and after
										}
										$conditionsFilterComparisonValue = implode(" -->>ADDRIGHTSIDEANDOP<<-- ", $conditionsFilterComparisonValue)." -->>OPENEXTRABRACKETANDCLOSEHERE<<--"; // need to insert the element and op in between all of these, hence the placeholder. Also, will be to encapsulate all of these minus the entry id part which will be added on later. Yuck! OPENEXTRABRACKETANDCLOSEHERE causes the whole thing to be wrapped in an additional open bracket which then closes at the point where this flag is inserted in the query
									// b. otherwise, just do a normal direct comparison
									} else {
										$conditionsFilterComparisonValue = " CONCAT('$likebits',$filterTermToUse,'$likebits') "; // filterTermToUse will already have , , around it so we don't need them in the two concat'd parts before and after
									}
								} elseif($targetSourceFid == $curlyBracketForm->getVar('id_form')) { // not quite the same source...this is when the curlybracket form is the source of the linked target element. Don't ask.
										// find entries where the filter term contains the entry id of any entry that contains the same linked reference to the common underlying source. Ack.
										$conditionsFilterComparisonValue = " ( SELECT ss.entry_id FROM ".$xoopsDB->prefix('formulize_'.$curlyBracketForm->getVar('form_handle'))." AS ss
												WHERE ss.`".formulize_db_escape($bareFilterTerm)."` = (
														SELECT sss.`".formulize_db_escape($bareFilterTerm)."` FROM ".$xoopsDB->prefix('formulize_'.$curlyBracketForm->getVar('form_handle'))." AS sss WHERE sss.`entry_id` = $curlyBracketEntryQuoted
														) ) ";
										$filterOps[$filterId] = " IN ";
										if($linkedNegation) {
											// not one of those entries, and a blank field isn't one of them. A whole condition, so the NULL check is bracketed with the NOT IN, ahead of the entry limit added below
											// ie: (( t1.`surveys_exhibit` IS NULL OR t1.`surveys_exhibit` NOT IN ( SELECT ss.entry_id ... ) ) AND curlybracketform.`entry_id`=2 )
											$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<--( `$linkedHandle` IS NULL OR `$linkedHandle` NOT IN".$conditionsFilterComparisonValue.")";
											$nullClauseHandled = true;
										}
								}
						}
						// then neuter these, so they don't screw up the building of the query...note the use of origlikebits so that the higher level part of the query retains that logic if the user asked for it
						$likebits = "";

				// OPTION 2B: THE TERM IS NOT A DYNAMIC REFERENCE TO AN ELEMENT...
				} else {
						$filterTermToUse = formulize_db_escape($filterTerms[$filterId]);
						$subQueryWhereClause = "ss.`$targetSourceHandle` ".$subQueryOp.$quotes.$likebits.$filterTermToUse.$likebits.$quotes;
						if($filterOps[$filterId] === "<=>" OR $filterOps[$filterId] === "!=") {
							$targetSourceDataHandler = new formulizeDataHandler($targetSourceFid);
							$foundEntries = $targetSourceDataHandler->findAllEntriesWithValue($targetSourceHandle, $filterTermToUse, operator: '<=>');
							if(is_numeric($filterTerms[$filterId]) AND ($foundEntries === false OR count($foundEntries) == 0)) {
								// This is only for linked elements, which hold entry ids in their source form. So a number that no source entry has as its text is taken to be one of those ids,
								// and it's compared with the ids directly, with no subquery. Check first if the subquery would return values. If so, then we stick with that.
								// On an element that isn't linked, ie: checkboxes, a number is one of the values people choose, and it's compared the same way as any other value, further down.
								// An element that holds several values stores them as ,id,id, so the id is looked for in that. For != the field must not have that entry, and a blank field doesn't.
								// ie: donor = 3 becomes (( t1.`artifacts_donor` IN (3) )), and collections != 4 becomes (( t1.`artifacts_collections` IS NULL OR NOT ( t1.`artifacts_collections` LIKE '%,4,%' ) ))
								$conditionsFilterComparisonValue = _linkedEntryIdsComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], array($filterTerms[$filterId]), $filterOps[$filterId] === "!=");
								$nullClauseHandled = true;
								unset($subQueryWhereClause);
							} elseif($filterOps[$filterId] === "<=>" AND count($foundEntries)>1) {
								// subquery will return more than one row, so the IN operator must be used when constructing the full statement, this gets assigned to the $filterOps[$filterId] below (which has been passed by reference)
								$overrideReturnedOp = "IN";
							}
						}
				}

				// if we didn't jump the gun and set the comparison value already above...
				if (!$conditionsFilterComparisonValue) {
						if ($targetElementObject->canHaveMultipleValues) {
								// the field holds ,id,id, so look for a matching source entry that is one of the ids. Several source entries can match, so EXISTS, rather than comparing to a subquery.
								// a negation is NOT EXISTS: no linked value matches, which takes in fields with nothing selected too
								// The field goes inside the subquery, so this is a whole condition.
								// ie: collections != Weapons becomes
								// ((NOT EXISTS (SELECT 1 FROM collections AS ss WHERE (ss.`collections_name` <=> 'Weapons') AND t1.`artifacts_collections` LIKE CONCAT('%,',ss.entry_id,',%'))))
								$linkedExistsSQL = "EXISTS (SELECT 1 FROM ".$xoopsDB->prefix("formulize_".$targetSourceFormObject->getVar('form_handle'))." AS ss WHERE (".$subQueryWhereClause.") AND `$linkedHandle` LIKE CONCAT('%,',ss.entry_id,',%'))";
								$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<--(".($linkedNegation ? "NOT " : "").$linkedExistsSQL.")";
								$nullClauseHandled = true;
						// for existing entries, or new entries with no dynamic reference, or new entries with an asynch value set
						} elseif($curlyBracketEntry != 'new' OR (substr($filterTerms[$filterId],0,1) != "{" AND substr($filterTerms[$filterId],-1)!="}") OR isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$bareFilterTerm])) {
								// do a subquery against the source of the left side element...
								$conditionsFilterComparisonValue = " (SELECT ss.entry_id FROM " . $xoopsDB->prefix("formulize_" . $targetSourceFormObject->getVar('form_handle')) . " AS ss WHERE ".$subQueryWhereClause. ") ";
								if($linkedNegation) {
									// not one of the matching source entries, and a blank field isn't one of them. NOT IN rather than != because several source entries can match.
									// The NULL check and the NOT IN are bracketed together, as a whole condition, because when the term is a { } reference, the entry limit
									// is added after them below with AND, and AND binds before OR. Without the brackets, ... OR field IS NULL AND curlybracketform.`entry_id`=1
									// would not limit the NOT IN to the referenced entry.
									// ie: donor != Freeform Solutions becomes
									// (( t1.`artifacts_donor` IS NULL OR t1.`artifacts_donor` NOT IN (SELECT ss.entry_id FROM donors AS ss WHERE ss.`donors_name` <=> 'Freeform Solutions') ))
									$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<--( `$linkedHandle` IS NULL OR `$linkedHandle` NOT IN".$conditionsFilterComparisonValue.")";
									$nullClauseHandled = true;
								}
								// need to change the filterOp being used, so when this is inserted into the main query, we have a different op introducing the subquery
								if($filterOps[$filterId] == "LIKE") {
									$overrideReturnedOp = "IN";
								}
								$filterOps[$filterId] = $overrideReturnedOp ? $overrideReturnedOp : '<=>';
						// for new entries with a dynamic reference and no asynch value set...
						} else { // can't do a subquery into a curly bracket form for a 'new' value, so nothing matches. A list that depends on another list is empty until a choice is made, the same as the other linked comparisons
								return array("-->>WHOLECONDITION<<-- 1=0 ", "");
						}
				}
				if (substr($filterTerms[$filterId],0,1) == "{" AND substr($filterTerms[$filterId],-1)=="}" AND !isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$bareFilterTerm])) {
						// the entry limit also goes on a whole condition, after its brackets
						// ie: donor != {short_name} in entry 1 becomes
						// (( t1.`artifacts_donor` IS NULL OR t1.`artifacts_donor` NOT IN (SELECT ss.entry_id FROM donors AS ss
						//   WHERE ss.`donors_name` <=> curlybracketform.`artifacts_short_name`) ) AND curlybracketform.`entry_id`=1 )
						$conditionsFilterComparisonValue .= "  AND curlybracketform.`entry_id`=$curlyBracketEntryQuoted ";
				}
		}

		$plainLiteralValue = "";
		$literalToDBValue = "";

		// *** OPTION 3: DYNAMIC REFERENCE, NOT TO A LINKED ELEMENT...

		// OPTION 3A: A DYNAMIC REFERENCE ON AN ELEMENT THAT HOLDS SEVERAL VALUES, THAT ISN'T LINKED, IE: CHECKBOXES
		// = means the field has any of the referenced values, and LIKE means one of its values has one of them in it (see formulize_referenceLikeLooksInPartOfAValue).
		// != and NOT LIKE mean none of them, the same as linked elements above. The values are stored one after another with *=+*: in front of each one, so each one has to be
		// looked for separately. See _anyOfComparisonForConditionsFilterSQL. There's no need for a join to the referenced form.
		// ie: audience = {audience} holding *=+*:Children*=+*:Teens becomes
		// ((( t1.`audience` LIKE '%*=+*:Children*=+*:%' OR t1.`audience` LIKE '%*=+*:Children' ) OR ( t1.`audience` LIKE '%*=+*:Teens*=+*:%' OR t1.`audience` LIKE '%*=+*:Teens' )))
		// and materials LIKE {materials} holding *=+*:Iron becomes (( t1.`materials` LIKE '%Iron%' )), which finds Cast iron too
		// In a new entry, nothing to compare, whether nothing has been chosen yet or a value was taken out on screen, means = finds nothing, and the other operators ignore the condition.
		if ($conditionsFilterComparisonValue === NULL
			AND substr($filterTerms[$filterId],0,1) == "{"
			AND substr($filterTerms[$filterId],-1) == "}"
			AND mustMatchOneOfMultiplePossibleValuesInElement($filterElementObject, $filterOps[$filterId])) {
			$referencedValues = _valuesInReferenceForMultiValueElement($bareFilterTerm, $curlyBracketEntry, $asynchronousDataKey, $curlyBracketForm);
			if($referencedValues === false) {
				$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<-- 1=0 "; // the entry being referred to doesn't exist
				$nullClauseHandled = true;
			} elseif(is_array($referencedValues) AND empty($referencedValues) AND $curlyBracketEntry == 'new') {
				$conditionsFilterComparisonValue = _newEntryWithNoValueForConditionsFilterSQL($filterOps[$filterId]);
			} elseif(is_array($referencedValues)) {
				$partOfAValue = formulize_referenceLikeLooksInPartOfAValue($filterElementObject, $filterOps[$filterId]);
				$anyOfReferencedValues = array();
				foreach($referencedValues as $referencedValue) {
					$anyOfReferencedValues[] = $partOfAValue
						? " `$filterHandle` LIKE '%".formulize_db_escape((string) $referencedValue)."%' "
						: formulize_multiValueItemComparison(" `$filterHandle` ", $referencedValue);
				}
				$conditionsFilterComparisonValue = _anyOfComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], $anyOfReferencedValues, ($filterOps[$filterId] == '!=' OR $filterOps[$filterId] == 'NOT LIKE'));
				$nullClauseHandled = true;
			}
		}


		// A LIST OF TERMS, WITH IN, ON AN ELEMENT THAT HOLDS SEVERAL VALUES, THAT ISN'T LINKED, IE: CHECKBOXES
		// The field has any of the terms. Each one is a whole value, the same as IN on an element that holds one value, or on a linked element. A { } term isn't IN by this point,
		// see formulize_operatorForINCondition.
		// ie: materials IN Iron, Wood becomes
		// ((( t1.`materials` LIKE '%*=+*:Iron*=+*:%' OR t1.`materials` LIKE '%*=+*:Iron' ) OR ( t1.`materials` LIKE '%*=+*:Wood*=+*:%' OR t1.`materials` LIKE '%*=+*:Wood' )))
		if ($conditionsFilterComparisonValue === NULL
			AND $overrideReturnedOp == "IN"
			AND mustMatchOneOfMultiplePossibleValuesInElement($filterElementObject, '=')) {
			$anyOfListedTerms = array();
			foreach($filterTermParts as $listedTerm) {
				$listedTerm = parseUserAndToday((string) $listedTerm, $filterElementIds[$filterId]);
				if($listedTerm !== '') {
					$anyOfListedTerms[] = formulize_multiValueItemComparison(" `$filterHandle` ", $listedTerm);
				}
			}
			$conditionsFilterComparisonValue = _anyOfComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], $anyOfListedTerms, false);
			$nullClauseHandled = true;
		}

		// *** OPTION 3B: A DYNAMIC REFERENCE ON AN ELEMENT... ALL OTHER CASES
		if ($conditionsFilterComparisonValue === NULL AND substr($filterTerms[$filterId],0,1) == "{" AND substr($filterTerms[$filterId],-1)=="}" AND (isMetaDataField($filterElementIds[$filterId]) OR !$targetElementObject->isLinked)) {

			// ASYNCHRONOUS VALUES ARE AVAILABLE... WORKOUT THE PLAIN LITERAL VALUE AND THE DB VERSION OF THE LITERAL VALUE
			if (isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$bareFilterTerm])) {
				// get the literal value based on the passed in database ready format
				$literalToDBValue = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$bareFilterTerm];
				// use the already declared API format value (determined when conditional elements are generated for example)
				$plainLiteralValue = $GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$asynchronousDataKey][$bareFilterTerm];
				// if the $bareFilterTerm is a linked element that points to the element we're querying against, then switch to the value of that element as found in the entry with entry id matching the asynch literal DB value. Bewildering but works.
				$curlyBracketElementObject = $element_handler->get($bareFilterTerm);
				if ($curlyBracketElementObject->isLinked) {
					$curlyBracketTargetElementEleValue = $curlyBracketElementObject->getVar('ele_value');
					$curlyBracketTargetElementEleValueProperties = formulize_linkedSourceParts($curlyBracketTargetElementEleValue[2]);
					$curlyBracketTargetElementLinkedSourceElementObject = $element_handler->get($curlyBracketTargetElementEleValueProperties[1]);
					if($curlyBracketTargetElementLinkedSourceElementObject AND $curlyBracketTargetElementLinkedSourceElementObject->getVar('ele_id') == $filterElementIds[$filterId] AND $curlyBracketTargetElementEleValue['snapshot'] != 1) {
							$dataHandler = new formulizeDataHandler($curlyBracketTargetElementEleValueProperties[0]);
							$literalToDBValue = $dataHandler->getElementValueInEntry($literalToDBValue, $filterElementIds[$filterId]);
					}
				}

			// IF THERE'S NO ASYNCH DATA IN API FORMAT AVAILABLE, AND WE'RE USING THE MYSQL NULL SAFE OPERATOR, WORKOUT PLAIN LITERAL AND LITERAL TO DB BASED ON THE CURRENT SAVED VALUE IN DB
			// (a new entry has no saved value, so it gets the default value further down, the same as the other operators)
			} elseif($filterOps[$filterId] == "<=>" AND $curlyBracketEntry != 'new' AND !isset($GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$asynchronousDataKey][$bareFilterTerm])) {
				// convert any literal terms (including {} references to linked selectboxes) into the actual DB value...based on current saved value
				$literalToDBValue = prepareLiteralTextForDB($filterElementObject, $filterTerms[$filterId], $curlyBracketEntry, $userComparisonId); // prepends checkbox characters and converts yes/nos, {USER}, etc
				$literalToDBValue = str_replace('{ID}',$curlyBracketEntry,$literalToDBValue);
				// the referenced field is blank in that entry, so look for blank values, rather than for the { } term itself
				if($literalToDBValue === '' OR $literalToDBValue === null) {
					$conditionsFilterComparisonValue = _blankComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], '=');
					$nullClauseHandled = true;
				}
				// if no declared API format value, go look it up
				if($curlyBracketEntry AND $curlyBracketEntry != 'new') {
					$preppedFormatValue = prepvalues($literalToDBValue, substr($filterTerms[$filterId],1,-1), $curlyBracketEntry); // will be an array
					if(is_array($preppedFormatValue) AND count((array) $preppedFormatValue)==1) {
						$preppedFormatValue = $preppedFormatValue[0]; // take the single value if there's only one, same as display function does
					}
					$plainLiteralValue = $preppedFormatValue;
				} else {
					// for new entries get the defaults?? Needs testing
				}

			// OR FAILING ALL THAT, IF THE CONTEXT IS A NEW ENTRY...
			} elseif ($curlyBracketEntry == "new") {
				$elementObject = $element_handler->get($bareFilterTerm);
				if (is_object($elementObject)) {
					$defaults = getEntryDefaultsInDBFormat($elementObject);
					$default = $defaults[$elementObject->getVar('ele_handle')];
					if(is_numeric($default)) {
							$conditionsFilterComparisonValue = $default;
					} elseif($default) {
							$conditionsFilterComparisonValue ="'$likebits".$default."$likebits'";
					} else {
							$conditionsFilterComparisonValue = _newEntryWithNoValueForConditionsFilterSQL($filterOps[$filterId]);
					}
				} else {
					$conditionsFilterComparisonValue = _newEntryWithNoValueForConditionsFilterSQL($filterOps[$filterId]);
				}

			// OTHERWISE, LAST CALL, NOT NEW ENTRY AND NO ASYNCH DATA AVAILABLE...
			} else {
				// set as a single value, use the declared curly bracket form, unless the term is from another form
				// if the term is from another form, then something a little odd is going on...we don't have relationship data to go on at this point, so we will ignore the curly bracket filter at this point
				if(in_array($bareFilterTerm, $curlyBracketForm->getVar('elementHandles'))) {
					$curlyBracketFormFrom = $xoopsDB->prefix("formulize_".$curlyBracketForm->getVar('form_handle'))." AS curlybracketform ";
					// blank and NULL are the same on both sides of the comparison, so a blank field equals a blank reference, and isn't equal to a reference with a value
					if($nullAwareComparison = _nullAwareComparisonWithReference($filterOps[$filterId], $filterHandle, "curlybracketform.`".$bareFilterTerm."`")) {
							// The field goes inside COALESCE, so this is a whole condition. The entry limit is what makes it not match if the referenced entry doesn't exist.
							// ie: first_name != {last_name} in entry 3 becomes
							// ( NOT (COALESCE( t1.`donors_first_name` = curlybracketform.`donors_last_name`, FALSE)
							//   OR (COALESCE( t1.`donors_first_name` ,'') = '' AND COALESCE(curlybracketform.`donors_last_name`,'') = '')) AND curlybracketform.`entry_id`=3 )
							$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<-- ".$nullAwareComparison." AND curlybracketform.`entry_id`=$curlyBracketEntryQuoted ";
							$nullClauseHandled = true;
					} elseif(formulize_operatorComparesOrder($filterOps[$filterId])) {
							// a blank value is not before or after anything, on either side of the comparison
							$referenceSQL = "curlybracketform.`".$bareFilterTerm."`";
							$fieldHasValue = formulize_blankValueComparison($filterElementObject, $filterElementIds[$filterId], " `$filterHandle` ", true);
							$referenceHasValue = formulize_blankValueComparison($element_handler->get($bareFilterTerm), $bareFilterTerm, $referenceSQL, true);
							$conditionsFilterComparisonValue = "-->>WHOLECONDITION<<-- `$filterHandle` ".$filterOps[$filterId]." $referenceSQL AND $fieldHasValue AND $referenceHasValue AND curlybracketform.`entry_id`=$curlyBracketEntryQuoted ";
							$nullClauseHandled = true;
					} elseif ($likebits == "%") {
							$conditionsFilterComparisonValue = " CONCAT('%',curlybracketform.`".$bareFilterTerm."`,'%') AND curlybracketform.`entry_id`=$curlyBracketEntryQuoted ";
					} else {
							$conditionsFilterComparisonValue = " curlybracketform.`".$bareFilterTerm."` AND curlybracketform.`entry_id`=$curlyBracketEntryQuoted ";
					}
				} else {
					$filterOps[$filterId] = " != ";
					$conditionsFilterComparisonValue = " 'lkjdaf9887asd09809KJA$@$%98SD7ASDLJASLD32' "; // GUARANTEED NOT TO MATCH ANYTHING, SO ALL OPTIONS WILL BE RETURNED, SINCE FILTERTERM DOES NOT BELONG TO THE CURLY BRACKET FORM, SO wtf (But can happen if the element filter is used to limit subform values that are being prepopulated!)
				}
			}
		}

		// SWAP IN THE PLAIN LITERAL AND LITERAL-TO-DB-VALUE IF APPLICABLE, REDETERMINE QUOTES
		// not for dates, where the readable value is only the same date in the site's format, which is text. MySQL gives an error if a date is compared with text
		// and not when the reference holds several values, which isn't one value to compare with
		$plainLiteralValue = ($plainLiteralValue != $literalToDBValue AND !$filterIsOnADate AND !is_array($plainLiteralValue)) ? $plainLiteralValue : "";
		$filterTerms[$filterId] = $literalToDBValue ? $literalToDBValue : $filterTerms[$filterId];
		// a date with a blank on screen value still has its { } term at this point. A date can't be compared with that, it is a search for blanks if the operator can be
		if($filterIsOnADate
			AND $conditionsFilterComparisonValue === NULL
			AND $overrideReturnedOp != "IN"
			AND substr($filterTerms[$filterId],0,1) == "{"
			AND substr($filterTerms[$filterId],-1) == "}") {
			$conditionsFilterComparisonValue = _blankComparisonForConditionsFilterSQL($filterElementObject, $filterElementIds[$filterId], $filterOps[$filterId]);
			$nullClauseHandled = true;
		}
		// a literal IN list is already in brackets with placeholder quotes around each item, so it must not be quoted as a whole
		// a { } IN term for one value does need the quotes, and it's put in brackets at the end
		$quotes = ((is_numeric($filterTerms[$filterId]) AND !$likebits) OR ($overrideReturnedOp == "IN" AND !$curlyBracketINNeedsSingleQuotes)) ? "" : "'";

		// *** OPTION 4: IF WE HAVEN'T SET IT ALREADY, FIGURE OUT THE COMPARISON VALUE (POSSIBLY BASED ON THE PLAIN LITERAL AND LITERAL-TO-DB DETERMINATIONS ABOVE)
    if ($conditionsFilterComparisonValue === NULL) {
        // messy... if it's a checkbox, do a much more complex comparison value.
        // comparison values are prepended with "handle op" and wrapped in ( ), later in the _appendToCondition function
        // so we can build this odd comparison value that repeats the "handle op" part internally, to catch all the cases for checkboxes. Ugh.
        $originalFilterOp = $filterOps[$filterId];
        if($multiValueSearchMetadata = mustMatchOneOfMultiplePossibleValuesInElement($filterElementObject, $filterOps[$filterId])) {
					$useAndOr = $multiValueSearchMetadata['andOr'];
          $filterOps[$filterId] = $multiValueSearchMetadata['operator'];
          // If the original operator was already a partial match (LIKE/NOT LIKE), then we only need a simple substring search.
          // The delimiter between stored items guarantees a substring can't span two items (a search term never contains the delimiter),
          // so we can do a plain %term% and rely on the normal null handling lower down (createNullForComparisonValueIfNecessary at line ~6913).
          if($originalFilterOp == "LIKE" OR $originalFilterOp == "NOT LIKE") {
              $conditionsFilterComparisonValue = " \"%".formulize_db_escape($filterTerms[$filterId])."%\" ";
          // Otherwise the original was an exact match (=, !=, <=>) that we swapped to LIKE/NOT LIKE above, so we need the more complex
          // comparison that wraps the term in the delimiter on both sides to match a whole item against the delimited storage format.
          // Each item is prefixed with *=+*: and the last item has no trailing delimiter, hence the two patterns and the inline null handling.
          } else {
              $conditionsFilterComparisonValue = " \"%*=+*:".formulize_db_escape($filterTerms[$filterId])."*=+*:%\" $useAndOr ".$filterElementObject->getVar('ele_handle')." ".$filterOps[$filterId]." \"%*=+*:".formulize_db_escape($filterTerms[$filterId])."\" ";
              if($nullClause = createNullForComparisonValueIfNecessary(formulize_db_escape($filterTerms[$filterId]), $filterOps[$filterId], $filterElementObject->getVar('ele_handle'))) {
                  $conditionsFilterComparisonValue = "-->>OPENONEEXTRABRACKET<<--".$conditionsFilterComparisonValue.") $nullClause "; // OPENONEEXTRABRACKET causes an additional opening bracket, which we need because we're closing ahead of our OR null clause
              }
              $nullClauseHandled = true;
          }
        } else {
            $conditionsFilterComparisonValue = $quotes.$likebits.formulize_db_escape($filterTerms[$filterId]).$likebits.$quotes;
        }
        if($plainLiteralValue) {
            $specialCharsTerm = convertStringToUseSpecialCharsToMatchDB($plainLiteralValue);
            if($specialCharsTerm != $plainLiteralValue) {
                $quotes = (is_numeric($specialCharsTerm) AND !$likebits) ? "" : "'";
                $conditionsFilterComparisonValue .= '-->>ADDRIGHTSIDEANDOP<<--'.$quotes.$likebits.formulize_db_escape($specialCharsTerm).$likebits.$quotes;
            }
            $quotes = (is_numeric($plainLiteralValue) AND !$likebits) ? "" : "'";
            $conditionsFilterComparisonValue .= '-->>ADDRIGHTSIDEANDOP<<--'.$quotes.$likebits.formulize_db_escape($plainLiteralValue).$likebits.$quotes;
        }
    }

		// A blank value is not before or after anything. NULL takes care of itself, but '' comes before everything when it's compared as text, and 0 when it's compared as a number,
		// and an empty date from old data comes before every date. So only values that aren't blank are compared. References built their own comparison, above.
		// ie: comments < Z becomes ((t1.`comments` < 'Z') AND ( t1.`comments` != '' AND t1.`comments` IS NOT NULL ))
		if(formulize_operatorComparesOrder($filterOps[$filterId])
			AND $conditionsFilterComparisonValue !== ""
			AND !strstr($conditionsFilterComparisonValue, "curlybracketform")
			AND !strstr($conditionsFilterComparisonValue, "-->>WHOLECONDITION<<--")) {
			$conditionsFilterComparisonValue = "-->>OPENONEEXTRABRACKET<<--".$conditionsFilterComparisonValue.") AND ".formulize_blankValueComparison($filterElementObject, $filterElementIds[$filterId], " `$filterHandle` ", true);
		}

		// Not when the comparison is with an entry in another form, because it ends with AND curlybracketform.`entry_id`=..., so an OR after
		// that would let a NULL field match every entry in that form
		// Not when there is no comparison value either, ie: a { } reference with nothing in it yet on a new entry. That condition is left out
		// of the query, and adding OR ... IS NULL to nothing would make it "field LIKE OR field IS NULL"
		// Not on a whole condition, which has its own NULL handling. Those set $nullClauseHandled, but this one can't be left to chance: _appendToCondition doesn't
		// process the bracket marker that the clause adds to a whole condition, so it would end up in the SQL
		if(!$nullClauseHandled
			AND $conditionsFilterComparisonValue !== ""
			AND !strstr($conditionsFilterComparisonValue, "curlybracketform")
			AND !strstr($conditionsFilterComparisonValue, "-->>WHOLECONDITION<<--")) {
			if($nullClause = createNullForComparisonValueIfNecessary($conditionsFilterComparisonValue, $filterOps[$filterId], $filterHandle)) {
				// bracket the comparison before the OR, so a comparison with several parts stays together, rather than relying on AND binding before OR
				// OPENONEEXTRABRACKET puts an opening bracket in front of the field, and the closing one goes here, after the comparison
				// ie: != on a value shown as 1 and Yes, from a conditional element, becomes ((t1.`flagged` != 1 AND t1.`flagged` != 'Yes') OR t1.`flagged` IS NULL)
				// and a simple != becomes ((t1.`comments` != 'Great Job') OR t1.`comments` IS NULL)
				$conditionsFilterComparisonValue = "-->>OPENONEEXTRABRACKET<<--".$conditionsFilterComparisonValue.")".$nullClause;
			}
		}


		// convert any single quote placeholders we made, if we had to construct them into the filter term (since they don't go through formulize_db_escape cleanly after being put into the filter term)
		// a { } IN term with nothing in it yet (a new entry) is left out of the query, rather than becoming IN ()
		if($curlyBracketINNeedsSingleQuotes AND $conditionsFilterComparisonValue !== "") {
			$conditionsFilterComparisonValue = "(".$conditionsFilterComparisonValue.")";
		} else {
			$conditionsFilterComparisonValue = str_replace('@#.&%$', "'", $conditionsFilterComparisonValue);
		}
    return array($conditionsFilterComparisonValue, $curlyBracketFormFrom);

}

/**
 * Get the entry ids in the value of a linked element, ie: 4 from one that holds one value, or 4,3 from one that holds ,4,3,
 *
 * @param mixed $value The value of the linked element
 * @return array|false The entry ids, which is an empty array if the value is blank, or false if the value isn't entry ids, ie: a snapshot of the linked text
 */
function _entryIdsInLinkedValue($value) {
	if($value === false OR is_array($value)) {
		return false;
	}
	$value = trim((string) $value, ", ");
	if($value === '') {
		return array();
	}
	$entryIds = array();
	foreach(explode(",", $value) as $entryId) {
		if(!ctype_digit(trim($entryId))) {
			return false;
		}
		$entryIds[] = intval($entryId);
	}
	return $entryIds;
}

/**
 * The earliest date. A date column can't be compared with '' in MySQL, it gives an error, so a date that is empty is found by comparing it with this date instead, which
 * works in MySQL and MariaDB. NULL is the usual empty date, this is for the empty dates that old data can have, ie: 0000-00-00, which Formulize treats as blank.
 */
define('FORMULIZE_EARLIEST_DATE', '0001-01-01');

/**
 * Check if a condition is on a date, either a date element, or the metadata for when an entry was made or modified
 *
 * @param object|false $filterElementObject - The element object the condition is on, or false for a metadata field
 * @param string $filterElementId - The element id, or the name of the metadata field
 * @return bool True if the condition is on a date
 */
function _conditionIsOnADate($filterElementObject, $filterElementId) {
	if(is_object($filterElementObject)) {
		return elementTypeIsOrExtends($filterElementObject, 'date');
	}
	return ($filterElementId === 'creation_datetime' OR $filterElementId === 'mod_datetime');
}

/**
 * Check if an operator compares the order of two values. A blank value is not before or after anything, on either side of the comparison, whatever kind of field it is.
 *
 * @param string $operator The operator
 * @return bool True if the operator is < <= > or >=
 */
function formulize_operatorComparesOrder($operator) {
	return in_array(trim($operator), array('<', '<=', '>', '>='), true);
}

/**
 * Compare a field with nothing, for blank values, or values that aren't blank. A field is blank if it's empty or NULL, so both are looked for.
 * Except in numeric fields, where MySQL treats '' as 0, so 0 would count as blank. Only NULL is blank in those. And in dates, see formulize_blankDateComparison.
 * This is the one place that says what blank is in SQL, for conditions and for applying defaults to the entries that have no value.
 *
 * @param object|false $elementObject The element, or false for a metadata field
 * @param string $fieldName The element's id or handle, or the name of the metadata field
 * @param string $column The column, as it goes in the SQL
 * @param bool $negative True for values that aren't blank
 * @return string The comparison
 */
function formulize_blankValueComparison($elementObject, $fieldName, $column, $negative) {
	if(_conditionIsOnADate($elementObject, $fieldName)) {
		return formulize_blankDateComparison($column, $negative);
	}
	// a time field reads '' as midnight, so a blank time is NULL, and only NULL. A time element saves an empty box as NULL.
	if(!isMetaDataField($fieldName) AND is_object($elementObject) AND $elementObject->holdsTimes()) {
		return $negative ? " $column IS NOT NULL " : " $column IS NULL ";
	}
	if(!isMetaDataField($fieldName) AND is_object($elementObject) AND !$elementObject->hasNumericDataType()) {
		return $negative ? " ( $column != '' AND $column IS NOT NULL ) " : " ( $column = '' OR $column IS NULL ) ";
	}
	return $negative ? " $column IS NOT NULL " : " $column IS NULL ";
}

/**
 * Compare a date with nothing, for blank dates, or dates that aren't blank. A date can't be compared with '' in MySQL, it gives an error, so an empty date
 * is found by comparing it with FORMULIZE_EARLIEST_DATE instead. NULL is the usual empty date, and 0000-00-00 from old data is before the earliest date.
 * The one place for blank dates in SQL, for conditions, searches, per-group filters and applying defaults.
 *
 * @param string $column The date column
 * @param bool $negative True for dates that aren't blank
 * @return string The comparison
 */
function formulize_blankDateComparison($column, $negative) {
	$earliestDate = "'".FORMULIZE_EARLIEST_DATE."'";
	return $negative ? " $column >= $earliestDate " : " ( $column < $earliestDate OR $column IS NULL ) ";
}

/**
 * Build the comparison between an element that holds several values, and a reference that holds one or more values. They are opposites of each other, so every entry is found by one or the other.
 * Has any of these, for = and LIKE. Has none of these, for != and NOT LIKE, which includes entries where the element is blank. The order of the values doesn't matter.
 * A reference with nothing in it is a search for blanks, or for values that aren't blank.
 * Returns a whole condition, because the field is part of several comparisons, and the brackets have to go around them before a NULL check, or the entry limit, go alongside
 *
 * @param object $filterElementObject - The element the condition is on
 * @param string $filterElementId - The element id
 * @param array $anyOfReferencedValues - SQL for each way a value can be in the field. Each must be written with ` handle ` so _appendToCondition qualifies it. Empty if the reference is blank.
 * @param bool $negative - True to find entries with none of the values
 * @return string The comparison value, marked as a whole condition
 */
function _anyOfComparisonForConditionsFilterSQL($filterElementObject, $filterElementId, $anyOfReferencedValues, $negative) {
	$handle = $filterElementObject->getVar('ele_handle');
	if(empty($anyOfReferencedValues)) {
		return _blankComparisonForConditionsFilterSQL($filterElementObject, $filterElementId, ($negative ? '!=' : '='));
	}
	$anyOf = implode(" OR ", $anyOfReferencedValues);
	return $negative ? "-->>WHOLECONDITION<<--( `$handle` IS NULL OR NOT ( $anyOf ) )" : "-->>WHOLECONDITION<<--( $anyOf )";
}

/**
 * Build the comparison between a linked element and entry ids in its source form, see _anyOfComparisonForConditionsFilterSQL. A linked element holds entry ids, so this is
 * only for linked elements. A number on an element that isn't linked, ie: checkboxes, is one of the values people choose, and isn't compared here.
 * An element that holds several values stores them as ,id,id, so each id is looked for in that. An element that holds one value stores the id itself.
 * ie: collections = 4 becomes (( t1.`artifacts_collections` LIKE '%,4,%' )), and donor != with 1 and 2 becomes (( t1.`artifacts_donor` IS NULL OR NOT ( t1.`artifacts_donor` IN (1,2) ) ))
 *
 * @param object $filterElementObject - The linked element the condition is on
 * @param string $filterElementId - The element id
 * @param array $entryIds - The entry ids in the source form. Empty if the reference is blank.
 * @param bool $negative - True to find entries with none of the ids
 * @return string The comparison value, marked as a whole condition
 */
function _linkedEntryIdsComparisonForConditionsFilterSQL($filterElementObject, $filterElementId, $entryIds, $negative) {
	$handle = $filterElementObject->getVar('ele_handle');
	$entryIds = array_map('intval', $entryIds);
	$anyOfEntryIds = array();
	if($filterElementObject->canHaveMultipleValues) {
		foreach($entryIds as $entryId) {
			$anyOfEntryIds[] = " `$handle` LIKE '%,$entryId,%' ";
		}
	} elseif(!empty($entryIds)) {
		$anyOfEntryIds[] = " `$handle` IN (".implode(",", $entryIds).") ";
	}
	return _anyOfComparisonForConditionsFilterSQL($filterElementObject, $filterElementId, $anyOfEntryIds, $negative);
}

/**
 * Get the values that a { } reference holds, for comparing with an element that holds several values, and isn't linked. The values of a linked reference are entry ids, so it
 * isn't handled here, unless what the linked entries hold in the source element is wanted instead.
 *
 * @param string $handle - The handle of the element being referred to
 * @param int|string $curlyBracketEntry - The entry being referred to, or 'new'
 * @param int|string $asynchronousDataKey - The key that any asynchronous values for the entry are under
 * @param object $curlyBracketForm - The form that { } references refer to
 * @param bool $useSourceValues - Optional. True if a linked reference should be turned into the values its entries hold in the source element, as they're stored. Default is false.
 * @return array|false|null The values, with an empty array if the reference is blank, or false if the entry doesn't exist, or null if this isn't something that can be worked out here
 */
function _valuesInReferenceForMultiValueElement($handle, $curlyBracketEntry, $asynchronousDataKey, $curlyBracketForm, $useSourceValues = false) {
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	if(!$referenceElement = $element_handler->get($handle) OR ($referenceElement->isLinked AND !$useSourceValues)) {
		return null;
	}
	if(isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$handle])) {
		$value = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$asynchronousDataKey][$handle];
	} elseif($curlyBracketEntry == 'new') {
		$defaults = getEntryDefaultsInDBFormat($referenceElement);
		$value = isset($defaults[$handle]) ? $defaults[$handle] : '';
	} elseif(!$curlyBracketEntry OR !is_object($curlyBracketForm) OR !in_array($handle, $curlyBracketForm->getVar('elementHandles'))) {
		return null;
	} else {
		$dataHandler = new formulizeDataHandler($referenceElement->getVar('id_form'));
		if(!$dataHandler->entryExists($curlyBracketEntry)) {
			return false;
		}
		$value = $dataHandler->getElementValueInEntry($curlyBracketEntry, $handle);
	}
	if($referenceElement->isLinked) {
		list($sourceFid, $sourceHandle) = array_pad(formulize_linkedSourceParts($referenceElement), 2, '');
		$sourceElement = $sourceHandle ? $element_handler->get($sourceHandle) : false;
		$linkedEntryIds = _entryIdsInLinkedValue(is_array($value) ? implode(',', $value) : $value);
		// a snapshot holds text, and a source that's linked itself holds more entry ids
		if(!$sourceElement OR $sourceElement->isLinked OR !empty($referenceElement->getVar('ele_value')['snapshot']) OR $linkedEntryIds === false) {
			return null;
		}
		$sourceDataHandler = new formulizeDataHandler($sourceFid);
		$value = array();
		foreach($linkedEntryIds as $linkedEntryId) {
			$value = array_merge($value, explode('*=+*:', (string) $sourceDataHandler->getElementValueInEntry($linkedEntryId, $sourceHandle)));
		}
	}
	$values = is_array($value) ? $value : explode('*=+*:', (string) $value);
	return array_values(array_filter(array_map('trim', $values), function($thisValue) { return $thisValue !== ''; }));
}

/**
 * Get the list of values for IN with a { } reference to an element that holds several values, on a field that holds one value and isn't linked
 * The other conditions with IN and a { } reference to an element that holds several values are read as LIKE, see formulize_operatorForINCondition
 *
 * @param object|false $filterElementObject - The element the condition is on, or false for a metadata field
 * @param string $term - The term of the condition
 * @param int|string $curlyBracketEntry - The entry being referred to, or 'new'
 * @param int|string $asynchronousDataKey - The key that any asynchronous values for the entry are under
 * @param object $curlyBracketForm - The form that { } references refer to
 * @return array|false|null The values as they're stored, with an empty array if the reference is blank, or false if the entry doesn't exist, or null if the term isn't a reference like that
 */
function _valuesInReferenceForINCondition($filterElementObject, $term, $curlyBracketEntry, $asynchronousDataKey, $curlyBracketForm) {
	$referenceElement = formulize_elementInReference($term);
	if(!$referenceElement OR !$referenceElement->canHaveMultipleValues OR (is_object($filterElementObject) AND $filterElementObject->isLinked)) {
		return null;
	}
	return _valuesInReferenceForMultiValueElement($referenceElement->getVar('ele_handle'), $curlyBracketEntry, $asynchronousDataKey, $curlyBracketForm, true);
}

/**
 * Build the comparison for a condition looking for blank values, or for values that aren't blank (see formulize_blankValueComparison)
 * Returns a whole condition. The field is written as ` handle ` so _appendToCondition qualifies it.
 * ie: = {BLANK} on a text box becomes (( t1.`provenance` = '' OR t1.`provenance` IS NULL ))
 *
 * @param object|false $filterElementObject - The element object the condition is on, or false for a metadata field
 * @param string $filterElementId - The element id, or the name of the metadata field
 * @param string $op - The operator of the condition. != and NOT LIKE find values that aren't blank, and nothing is before or after a blank.
 * @return string The comparison value, marked as a whole condition
 */
function _blankComparisonForConditionsFilterSQL($filterElementObject, $filterElementId, $op) {
	if(formulize_operatorComparesOrder($op)) {
		return "-->>WHOLECONDITION<<-- 1=0 ";
	}
	$handle = is_object($filterElementObject) ? $filterElementObject->getVar('ele_handle') : $filterElementId;
	return "-->>WHOLECONDITION<<-- ".formulize_blankValueComparison($filterElementObject, $filterElementId, " `$handle` ", ($op == '!=' OR $op == 'NOT LIKE'));
}

/**
 * Build a comparison between a field and a reference to another field, ie: curlybracketform.`handle`, that treats NULL and '' as the same, blank
 * So a blank field equals a blank reference, and is not equal to a reference that has a value. LIKE a blank reference finds blank fields, the same as
 * a condition with a blank term does when elements are displayed (buildEvaluationCondition).
 * Returns a whole condition, to be marked with -->>WHOLECONDITION<<-- by the caller. The field is written as ` handle ` so _appendToCondition qualifies it.
 *
 * @param string $op - The operator of the condition
 * @param string $handle - The handle of the field the condition is on
 * @param string $referenceSQL - The SQL for the field being referenced
 * @return string|false The SQL for the comparison, or false if the operator isn't one that blanks matter to (> < IN etc are left as they are)
 */
function _nullAwareComparisonWithReference($op, $handle, $referenceSQL) {
	$equal = "(COALESCE( `$handle` = $referenceSQL, FALSE) OR (COALESCE( `$handle` ,'') = '' AND COALESCE($referenceSQL,'') = ''))";
	$like = "(CASE WHEN COALESCE($referenceSQL,'') = '' THEN COALESCE( `$handle` ,'') = '' ELSE COALESCE( `$handle` LIKE CONCAT('%',$referenceSQL,'%'), FALSE) END)";
	switch(trim($op)) {
		case '<=>':
		case '=':
			return $equal;
		case '!=':
			return "NOT $equal";
		case 'LIKE':
			return $like;
		case 'NOT LIKE':
			return "NOT $like";
	}
	return false;
}

/**
 * Build the comparison for a condition on a date whose term names a span of time, from formulize_dateSpanInTerm. What the operator means is up to
 * formulize_dateSpanComparison. What's particular to conditions is that a blank date is not in the span, so a negation takes it in, alongside the comparison.
 * Returns a whole condition. The field is written as ` handle ` so _appendToCondition qualifies it.
 * ie: date != 2026 becomes ( t1.`date` IS NULL OR ( t1.`date` < '2026-01-01' OR t1.`date` > '2026-12-31' ) )
 *
 * @param array $period - The start and end of the span
 * @param string $op - The operator of the condition
 * @param string $handle - The handle of the date element, or the name of the metadata field
 * @return string|false The comparison value, marked as a whole condition, or false if the operator doesn't work with a span, ie: IN
 */
function _dateRangeComparisonForConditionsFilterSQL($period, $op, $handle) {
	$comparison = formulize_dateSpanComparison($op, " `$handle` ", "'".formulize_db_escape($period['start'])."'", "'".formulize_db_escape($period['end'])."'");
	if($comparison === false) {
		return false;
	}
	$blanksToo = (trim($op) == '!=' OR trim($op) == 'NOT LIKE') ? " `$handle` IS NULL OR " : "";
	return "-->>WHOLECONDITION<<-- ".$blanksToo.$comparison;
}

/**
 * Build the comparison for a condition in a new entry, when a { } term has nothing to compare. On an element that isn't linked, that's nothing on screen and no default value,
 * or a value taken out on screen. On a linked element, it's only a value taken out on screen. Nothing chosen yet empties a linked element's list, whatever the operator.
 * = finds nothing, so a list that depends on a value is empty until there is one. The other operators ignore the condition, which is what no comparison value means.
 *
 * @param string $op - The operator of the condition
 * @return string The comparison value, which is empty if the condition is left out
 */
function _newEntryWithNoValueForConditionsFilterSQL($op) {
	return $op == '<=>' ? "-->>WHOLECONDITION<<-- 1=0 " : "";
}

/**
 * Build the comparison for a condition that compares a date with a term that isn't one, which is decided without looking at the date (see formulize_dateComparedWithTermThatIsNotADate)
 * Returns a whole condition, since "field op value" has no way to say this.
 *
 * @param string $op - The operator of the condition
 * @return string|false The comparison value, marked as a whole condition, or false if it isn't decided without looking at the date, ie: LIKE
 */
function _termThatIsNotADateForConditionsFilterSQL($op) {
	$everyEntryMatches = formulize_dateComparedWithTermThatIsNotADate($op);
	return $everyEntryMatches === null ? false : "-->>WHOLECONDITION<<-- ".($everyEntryMatches ? "1=1" : "1=0")." ";
}

/**
 * Convert a literal term in a condition, as a user typed it, into the value the element stores in the database
 * ie: Yes becomes 1 for a yn element, a province name becomes its code, a user's name becomes their uid, UI text becomes the option's database value
 * Uses the element's UI text, and then the element type's own prepareLiteralTextForDB method. Not the generic prepareLiteralTextForDB function,
 * because that does much more than we want at this point (resolves { } references, turns linked values into entry ids, etc)
 * Linked elements are left alone, because the comparison for them is built as a subquery on their source instead
 * Leaves the term alone if it doesn't convert to one value, so an invalid term fails to match, rather than matching blanks (same as buildEvaluationCondition)
 *
 * @param object|false $elementObject - The element object that the condition is filtering on, or false if the condition is on a metadata field
 * @param string $term - The filter term
 * @param bool $partialMatch - True if the condition uses LIKE or NOT LIKE, so the element type can allow for a partial term, ie: keep % wildcards around it
 * @return mixed The database value for the term, or the term unchanged if there is nothing to convert or it doesn't convert to one value
 */
function _convertLiteralTermForConditionsFilterSQL($elementObject, $term, $partialMatch = false) {
	if(!is_object($elementObject)
		OR $elementObject->isLinked
		OR $term === ''
		OR (substr($term,0,1) == "{" AND substr($term,-1) == "}")) {
		return $term;
	}
	$value = checkUITextForValue($term, $elementObject);
	if($value === false OR is_array($value)) {
		$value = $term; // UI text is set, but the term isn't one of them, so maybe the element type can convert it
	}
	if(!$typeHandler = xoops_getmodulehandler($elementObject->getVar('ele_type')."Element", "formulize")) {
		return $value;
	}
	$dbValue = $typeHandler->prepareLiteralTextForDB($value, $elementObject, $partialMatch);
	return (is_array($dbValue) OR $dbValue === false OR $dbValue === null OR $dbValue === '') ? $value : $dbValue;
}

/**
 * This function sets up a NULL comparison for the comparison value if necessary, based on the filter operator and the filter comparison value.
 * This is used to ensure that comparisons involving empty values or explicit values include NULL in the SQL query.
 * ie: field LIKE "" should be expanded to field LIKE "" OR field IS NULL
 * ie: field != "xyz" should be expanded to field != "xyz" OR field IS NULL
 * Only run once per condition! If the caller has followed a path that included this, it must not do the operation again
 * We use it as a safety net, but earlier more complex paths might invoke it more selectively in which case we don't want to do it again
 * @param string $conditionsFilterComparisonValue The comparison value for the filter condition
 * @param string $filterOp The filter operator (e.g., '=', '!=', 'LIKE', 'NOT LIKE')
 * @param string $filterElementHandle The handle of the filter element
 * @return string The modified comparison value, potentially including a NULL comparison
 */
function createNullForComparisonValueIfNecessary($conditionsFilterComparisonValue, $filterOp, $filterElementHandle) {
	$nullClause = "";
	if(
			(
				$filterOp != "!="
				AND $filterOp != "NOT LIKE"
				AND (
					$conditionsFilterComparisonValue === ""
					OR $conditionsFilterComparisonValue == "''"
					OR $conditionsFilterComparisonValue == '""'
					OR $conditionsFilterComparisonValue == "%''%"
					OR $conditionsFilterComparisonValue == '%""%'
				)
			)
			OR
			(
				(
					$filterOp == "!="
					OR $filterOp == "NOT LIKE"
				)
				AND (
					$conditionsFilterComparisonValue !== ""
					AND	$conditionsFilterComparisonValue != '""'
					AND $conditionsFilterComparisonValue != "''"
					AND $conditionsFilterComparisonValue !== "%''%"
					AND $conditionsFilterComparisonValue != '%""%'
				)
			)
	) {
		switch($filterOp) {
			case "<=>":
			case "=":
			case "LIKE":
				$nullClause = " OR `".$filterElementHandle."` IS NULL";
				break;
			case "!=":
			case "NOT LIKE":
				$nullClause = " OR `".$filterElementHandle."` IS NULL";
				break;
		}
	}
	return $nullClause;
}

/**
 * This function draws JavaScript for XMLHttpRequest functionality. Certain defined Formulize operations will in turn trigger certain js functions when an XMLHttpRequest response of the given kind is returned. See the formulize_xhr_return function for more details on this.
 * @return void
 */
function drawXhrJavascript() {
global $xoopsUser;
// added xhr function Jan 5 2010
?>
function initialize_formulize_xhr() {
    if (window.XMLHttpRequest) {
        formulize_xhr = new XMLHttpRequest();
    }
}

function formulize_xhr_return(op,params,response) {
    // check that this is a valid operation we know how to handle
    if (op == 'check_for_unique_value') {
        response = JSON.parse(response);
        window.formulize_xhr_returned_check_for_unique_value[response.key] = response.val;
        // try again what was being done when the value was checked: in the drawer, which validates with leave set to
        // 'drawer', the action the person took, and otherwise full screen's save. See formulize_uniqueValueValidationCode().
        if (response.leave == 'drawer' && window.formulize && window.formulize.drawer) {
            window.formulize.drawer.retryAfterValueCheck();
        } else {
            validateAndSubmit(response.leave);
        }
    } else if (op == 'get_element_html') {
        return renderElementHtml(response,params);
    } else if (op == 'get_element_value') {
        return renderElementNewValue(response,params);
    } else if (op == 'delete_uploaded_file') {
        if (response) {
            formulize_delete_successful(response);
        } else {
            formulize_delete_failed();
        }
    } else {
        return false;
    }
}

// token is optional: a security token the page holds, for an operation that needs one. It goes in a
// header, so it stays out of the address and the server's logs. lockToken is optional too: the token of the
// page load, for an element that is locked as part of the page, so the page's release covers it. Also a header.
function formulize_xhr_send(op,params,token,lockToken) {
    // check that this is a valid operation we know how to handle
    if (op != 'check_for_unique_value' && op != 'get_element_html' && op != 'get_element_value' && op != 'delete_uploaded_file') {
        return true;
    }
    // unpack the parameters
    var key;
    key = 1;
    var params_for_uri;
    params_for_uri = '';
    params.forEach (function(i) {
        params_for_uri += 'param' + key + '=' + encodeURIComponent(i) + '&';
        key++;
    });
    formulize_xhr.open("GET", '<?php print XOOPS_URL . "/modules/formulize/formulize_xhr_responder.php?"; ?>'+params_for_uri+'op='+op+'&uid=<?php print $xoopsUser ? $xoopsUser->getVar('uid') : 0; ?>', true);
    formulize_xhr.setRequestHeader( "If-Modified-Since", "Sat, 1 Jan 2000 00:00:00 GMT" );
    // say this is a background request so a token checked by it is not used up
    // and stays good for whatever the page does next
    formulize_xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
    if (token) {
        formulize_xhr.setRequestHeader("X-Formulize-Token", token);
    }
    if (lockToken) {
        formulize_xhr.setRequestHeader("X-Formulize-Entry-Lock-Token", lockToken);
    }
    formulize_xhr.onreadystatechange = function() {
    //alert(formulize_xhr.readyState);
    if (formulize_xhr.readyState == 4) {
        //alert(formulize_xhr.responseText);
        formulize_xhr_return(op,params,formulize_xhr.responseText);
    }
    }
    formulize_xhr.send(null);
}
<?php
}

/**
 * This function retrieves a security token for locking form entries. We need to refer to the same random token in a few places, so we store it as a static in this function.
 *
 * @param string $pageLoadToken The token of a page that is showing, for a request that draws an element as part of that page, like an element a list opens from its icon. Its locks are then the page's, and the page's release covers them. Only taken if this request hasn't a token yet.
 * @return string Security token
 */
function getEntryLockSecurityToken($pageLoadToken = '') {
    static $token;
    if(!$token AND formulize_isEntryLockToken($pageLoadToken)) {
        $token = $pageLoadToken;
    }
    $token = $token ? $token : hash('sha256',(uniqid(rand(), true).$_SERVER['HTTP_USER_AGENT'].XOOPS_DB_PREFIX.$_SERVER['REMOTE_ADDR']));
    return $token;
}

/**
 * This function generates JavaScript code for removing form entry locks.
 *
 * @param bool $unload Flag for whether we want the "unload" version of this code, which is raw js that uses the beacon feature, necessary for when the page is unloaded (destroyed), vs the standard jQuery version of the code which can operate while the page is still in existence.
 * @return string JavaScript code
 */
function formulize_javascriptForRemovingEntryLocks($unload=false) {
    static $cachedJS = array();
    if(count($cachedJS)==0) { // prepare everything only once
        global $entriesThatHaveBeenLockedThisPageLoad, $xoopsUser;
        $token = getEntryLockSecurityToken();
        $uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
        formulize_scandirAndClean(XOOPS_ROOT_PATH."/modules/formulize/temp/", ".token");
        formulize_recordEntryLocksForPageLoad($token, $uid, (array) $entriesThatHaveBeenLockedThisPageLoad);
        // write a value that we can check later as an antiCSRF token. Cannot validate through the built in token system since it relies on session which will be borked if the user logs out. So we write a file instead.
        // must be raw js since this is sent through the beacon after page is torn down
        $cachedJS['unload'] = "var fd = new FormData();\n";
        $cachedJS['unload'] .= "fd.append('formulize_entry_lock_token', '".$token."');\n";
        $cachedJS['unload'] .= "fd.append('formulize_entry_lock_uid', '".$uid."');\n";
        $cachedJS['unload'] .= "fetch('".XOOPS_URL."/modules/formulize/formulize_deleteEntryLock.php', {method:'POST', body:fd, keepalive:true});\n";
        // can do cleaner with jQuery since this runs inside the page while it exists
        // synchronous, so whatever comes next (the drawer loading the next form, which locks entries of its own) can't overtake the release
        $cachedJS['jQuery'] = "jQuery.ajax({\n";
        $cachedJS['jQuery'] .= "    type: 'POST',\n";
        $cachedJS['jQuery'] .= "    url: '".XOOPS_URL."/modules/formulize/formulize_deleteEntryLock.php',\n";
        $cachedJS['jQuery'] .= "    data: {\n";
        $cachedJS['jQuery'] .= "        'formulize_entry_lock_token': '".$token."',\n";
        $cachedJS['jQuery'] .= "        'formulize_entry_lock_uid': '".$uid."'\n";
        $cachedJS['jQuery'] .= "    },\n";
        $cachedJS['jQuery'] .= "    async: false\n});\n";
    }
    return $unload ? $cachedJS['unload'] : $cachedJS['jQuery'];
}



/**
 * This function generates HTML for displaying list data with various formatting
 * options.
 *
 * @param mixed $value - The value to display (already prepared for display to users). Can be an array of multiple values, or a single value.
 * @param string $handle - The element handle of the element we're displaying the value of
 * @param int $entryId - The entry ID from which we're displaying the value
 * @param int $deDisplay - flag to control whether the icon for switching an element to editable mode should be present or not
 * @param int $textWidth - The number of characters to display of a long value. Default is 200. Set to 0 for all.
 * @param array|int $localIds - Local entry IDs array, containing the entry IDs that apply to each of the values in the value array (if it is an array), or just a single entry id if value is not an array. This is used for addressing editable elements in the list, since the entry id that applies to a given value may not be the same as the main entry id for the row, due to relationships and subforms.
 * @param int $fid - The Form ID that the element belongs to.
 * @param int $row - The row number of the row where this will appear in a list of entries. Used to create the right id attribute for markup so the javascript will work
 * @param int $column - The column number of the column where this will appear in a list of entries. Used to create the right id attribute for markup so the javascript will work
 * @param bool $deInstanceCounter - Instance counter, used for identifying the element when deDisplay is on.
 * @return string HTML string
 */
function getHTMLForList($value, $handle, $entryId, $deDisplay=0, $textWidth=200, $localIds=array(), $fid=0, $row=0, $column=0, $deInstanceCounter=false) {
    if (!is_array($value)) {
        $value = array($value);
    }

    // Build a native tooltip (title attribute) holding the FULL, untruncated text of
    // the cell. List cells are truncated for a tidy layout (server-side character caps
    // and/or the CSS text-overflow:ellipsis rule in narrow columns), which can hide the
    // complete value from the user. Exposing the full plain-text here guarantees the
    // data stays accessible on hover and to assistive technology, without altering the
    // truncated layout. (closes #33)
    $titleParts = array();
    // files in linked entries are URLs in the data, so leave out images and give the names of other files, like the cell does
    $titleElement = isMetaDataField($handle) ? false : _getElementObject($handle);
    $titleHandler = $titleElement ? xoops_getmodulehandler($titleElement->getVar('ele_type').'Element', 'formulize') : false;
    $titleHasFiles = (is_a($titleHandler, 'formulizeBaseClassForListsElementHandler') AND $titleHandler->linkedFileElementsInLists($titleElement));
    foreach ($value as $tv) {
        if (is_array($tv)) {
            continue;
        }
        if ($titleHasFiles) {
            $tv = $titleHandler->composeLinkedFiles(htmlspecialchars((string) $tv), $titleElement, makeLinks: false);
        }
        $plain = trim(strip_tags(html_entity_decode((string) $tv, ENT_QUOTES)));
        if ($plain !== '') {
            $titleParts[] = $plain;
        }
    }
    $titleAttr = '';
    if (!empty($titleParts)) {
        $titleAttr = " title='" . htmlspecialchars(implode(", ", $titleParts), ENT_QUOTES) . "'";
    }

    $output = "<div class='main-cell-div'".$titleAttr." id='cellcontents_".$row."_".$column."'>";

    if (!is_array($localIds)) {
        $localIds = array($localIds);
    }
    $countOfValue = count((array) $value);
    // A cell with several values, some of them empty, shows each empty one as a faded dash, with "No
    // value" for screen readers, instead of a bare bullet. The empty one keeps its place in the list,
    // so the values still line up with the values from the same records in the other columns. When
    // every value is empty, the cell is drawn the same as a single empty value.
    $emptyValueIds = array();
    foreach ($value as $valueId=>$v) {
        if ($v === null OR (is_string($v) AND trim($v) === '')) {
            $emptyValueIds[$valueId] = true;
        }
    }
    if ($countOfValue > 1 AND count($emptyValueIds) == $countOfValue) {
        $firstValueId = array_key_first($value);
        $value = array($firstValueId => $value[$firstValueId]);
        $countOfValue = 1;
    }
    $counter = 1;
    static $cachedFormIds = array();
    static $cachedElementIds = array();
    static $cached_object_type = array();
    if (!isset($cachedFormIds[$handle])) {
			if ($handle == "mod_datetime" OR $handle == "creation_datetime" OR $handle == "creator_email" OR $handle == "owner_groups") {
				$cachedFormIds[$handle] = $fid;
				$cachedElementIds[$handle] = $handle;
				$cached_object_type[$handle] = "email";
				if ($handle == "mod_datetime" OR $handle == "creation_datetime") {
					$cached_object_type[$handle] = "date";
				} elseif($handle == "owner_groups") {
					$cached_object_type[$handle] = "text";
				}
			} else {
				$element_handler = xoops_getmodulehandler('elements', 'formulize');
				$elementObject = $element_handler->get($handle);
				$cachedFormIds[$handle] = $elementObject->getVar('id_form');
				$cachedElementIds[$handle] = $elementObject->getVar('ele_id');
				$cached_object_type[$handle] = $elementObject->getVar('ele_type');
			}
    }
    $fid = $cachedFormIds[$handle];
    $element_type = $cached_object_type[$handle];
    $valueComesFromFormula = formulize_elementTypeHasFormula((string) $element_type); // nobody types it, so it has no edit icon
    $useList = ($countOfValue > 1 && !$deDisplay);
    if ($useList) {
        $output .= '<ul class="main-cell-list">';
    }
    foreach ($value as $valueId=>$v) {
        if ($useList AND isset($emptyValueIds[$valueId])) {
            $output .= '<li class="main-cell-empty" title="' . _formulize_LIST_NO_VALUE . '"><span aria-hidden="true">&ndash;</span><span class="fz-sr-only">' . _formulize_LIST_NO_VALUE . '</span></li>';
            $counter++;
            continue;
        }
        // Numeric values are marked with a class so themes decide how (and whether) to align them,
        // instead of a hardcoded inline style. (closes #131)
        // Detection is based on the element type as well as the raw value: a number element renders a
        // number for anything that isn't empty, because numberElement::formatDataForList coerces
        // anything that isn't numeric to zero. An empty value displays as blank, so it gets no class.
        // Checking only the raw value left those cells looking like text. Values from text elements (and any type that
        // extends text), and from derived elements, are judged on the value itself, which is what gets
        // formatted for display - those are the types that have number formatting options. Every other
        // element type displays its value its own way, so a value that merely looks numeric there
        // (a phone number stored as digits, a select option that is a number...) is not styled as a
        // number. (issue #973)
        // Numbers are displayed left aligned like any other value, but their decimal points still line
        // up down the column. That works by putting every number in a column in an equal-width box and
        // pushing the number to the box's right edge, which is possible because number formatting is
        // fixed per element: the decimals, separators, prefix and suffix are identical for every value,
        // so only the integer part varies. The width of that box is measured once per column by
        // drawEntries (see entriesdisplay.php, issue #918) and passed here in a global; all this
        // function does is emit the measurement as a custom property and let the theme do the styling.
        // A value edited in the list is redrawn by the get_element_value op of formulize_xhr_responder.php,
        // which sets the same global from the width the page sends. When no measurement is available -
        // subform listings, custom code calling this directly - the property is simply left off and the value falls back to
        // plain left alignment rather than being forced into a guessed box.
        $isNumericValue = (($element_type == 'number' AND !is_array($v) AND trim((string) $v) !== '') OR (!is_array($v) AND is_numeric(trim((string) $v)) AND elementTypeIsOrExtends((string) $element_type, array('text', 'derived'))));
        $elclass = '';
        if ($isNumericValue) {
            $elclass = ' class="formulize-numeric"';
            if (isset($GLOBALS['formulize_numericColumnWidths'][$handle])) {
                $elclass .= ' style="--fz-num-width: ' . intval($GLOBALS['formulize_numericColumnWidths'][$handle]) . 'ch"';
            }
        }
        $thisEntryId = isset($localIds[$valueId]) ? $localIds[$valueId] : $entryId;
        if ($counter == 1 AND $deDisplay AND !$valueComesFromFormula) {
           $output .= '<div class="formulize-display-element-edit-icon"><a class="de-edit-icon" href="" onclick="renderElement(\''.$handle.'\', '.$cachedElementIds[$handle].', '.$thisEntryId.', '.$fid.',0,'.$deInstanceCounter.');return false;"></a></div><div class="formulize-display-element-contents">';
        }
				if ("date" == $element_type) {
					if ($handle == "mod_datetime" OR $handle == "creation_datetime") {
						// metadata fields arrive as raw DB datetimes, get user offset from server timezone which DB should have used to make the dates in question
						$time_value = strtotime($v);
						global $xoopsUser;
						$offset = formulize_getUserServerOffsetSecs(timestamp: $time_value);
						$v = (false === $time_value) ? "" : date(_DATESTRING, ($time_value)+$offset);
					} elseif ($v AND false === DateTime::createFromFormat(_SHORTDATESTRING, strval($v))) {
						// date element values normally arrive already formatted by prepareDataForDataset, leave those alone,
						// only format values that are not already in the display format, ie: raw dates or timestamps passed in by custom code
						$time_value = is_numeric($v) ? intval($v) : strtotime($v);
						$v = (false === $time_value) ? "" : date(_SHORTDATESTRING, $time_value);
					}
				}
        $tag = $useList ? 'li' : 'span';
				$output .= '<'.$tag.$elclass.'>' . formatDataForList($v, $handle, $textWidth, $thisEntryId) . '</'.$tag.'>';
        $counter++;
    }
    if ($useList) {
        $output .= '</ul>';
    }
		// if there were no values, still need to draw the edit icon container if applicable
		if($counter == 1 AND $deDisplay AND !$valueComesFromFormula) {
			$output .= '<div class="formulize-display-element-edit-icon"><a class="de-edit-icon" href="" onclick="renderElement(\''.$handle.'\', '.$cachedElementIds[$handle].', '.$entryId.', '.$fid.',0,'.$deInstanceCounter.');return false;"></a></div><div class="formulize-display-element-contents">';
		}
		if ($deDisplay AND !$valueComesFromFormula) {
			$output .= '</div>';
		}
        $output .= "</div>";
    return $output;
}


/**
 * This function generates the HTML markup for a specific form element, given the element handle.
 * The resulting markup can be used on the page however the caller decides, but it will not affect the source entry if the page is saved.
 * Useful if an element has all the settings/options you need to produce an HTML widget that you want to use, for some other purpose other than rendering a Formulize form.
 *
 * @param string $elementHandle Element handle
 * @param string $nameForHTML HTML name attribute
 * @param string $entry_id Entry ID
 * @return string Formatted HTML for the element
 */
function htmlForElement($elementHandle, $nameForHTML="orphaned_formulize_element", $entry_id="new") {
    include_once XOOPS_ROOT_PATH ."/modules/formulize/include/elementdisplay.php";
    // 0 is the element HTML, 1 is the disabled flag
    $renderedElementArray = displayElement("", $elementHandle, $entry_id, $nameForHTML, null, null, false);
    if (is_array($renderedElementArray) AND $renderedElementArray[1]) {
        return "This form element cannot be displayed because it is disabled.";
    } elseif (is_array($renderedElementArray)) {
        return $renderedElementArray[0]->render();
    } else {
        return $renderedElementArray;
    }
}

/**
 * Converts a field that holds one entry id or user id, as a bigint, to text holding several:
 * ,5,7, for a linked list, and *=+*:5*=+*:7 for a list of users.
 * Use formulizeSelectElementHandler::convertFieldForMultipleSelections(), which decides when this is needed
 * and converts every table that holds the form's entries.
 *
 * @param string $table - The table name in the database where we should convert values
 * @param string $column - The element handle (field name) in the table where we should convert values
 * @param bool $userList - True if the values are user ids, false if they are entry ids from a linked list
 * @return bool - indicating if the operation succeeded or not
 */
function convertSelectBoxToMulti($table, $column, $userList = false) {
    global $xoopsDB;

    $before = $userList ? '*=+*:' : ',';
    $after = $userList ? '' : ',';
    $sql1 = "ALTER TABLE `$table` CHANGE `$column` `$column` TEXT";
    // 0 and blank are no selection, so they are left as they are
    $sql2 = "UPDATE `$table` SET `$column` = CONCAT('$before', `$column`, '$after') WHERE `$column` REGEXP '^[1-9][0-9]*" . '$' . "'";

    if (!$result1 = $xoopsDB->queryF($sql1)) {
        return false;
    }

    if (!$result2 = $xoopsDB->queryF($sql2)) {
        return false;
    }

    return true;
}


/**
 * Converts a field that holds several entry ids or user ids, as text, to a bigint holding one:
 * the first, for each entry. The others are lost.
 * Use formulizeSelectElementHandler::convertFieldForMultipleSelections(), which decides when this is needed
 * and converts every table that holds the form's entries.
 *
 * @param string $table - The table name in the database where we should convert values
 * @param string $column - The element handle (field name) in the table where we should convert values
 * @param bool $userList - True if the values are user ids (*=+*:5*=+*:7), false if they are entry ids from a linked list (,5,7,)
 * @return bool - indicating if the operation succeeded or not
 */
function convertSelectBoxToSingle($table, $column, $userList = false) {
    global $xoopsDB;

    if ($userList) {
        $sql1 = "UPDATE `$table` SET `$column` = SUBSTRING_INDEX(SUBSTRING(`$column`, 6), '*=+*:', 1) WHERE `$column` LIKE '*=+*:%'";
    } else {
        $sql1 = "UPDATE `$table` SET `$column` = SUBSTRING_INDEX(TRIM(BOTH ',' FROM `$column`), ',', 1) WHERE `$column` LIKE ',%,'";
    }
    // a blank is no selection, and cannot become a number
    $sql2 = "UPDATE `$table` SET `$column` = NULL WHERE `$column` = ''";
    $sql3 = "ALTER TABLE `$table` CHANGE `$column` `$column` BIGINT NULL DEFAULT NULL";

    foreach (array($sql1, $sql2, $sql3) as $sql) {
        if (!$xoopsDB->queryF($sql)) {
            return false;
        }
    }

    return true;
}

/**
 * Fundamentally, this applies the PDO quote method to the string, but then removes the beginning and ending single quotes!
 * The thinking at the time was that we have a lot of SQL that already has the quotes built in, and it would be too much work to refactor them all, so we'll strip the quotes out, and just be happy we have an escaped string.
 * For MariaDB/MySQL in PDO, ' come back escaped, and " come back escaped, and it doesn't matter what characters encapsulate the string in the query, because \' -> ' and \" -> " when the DB parses the string. Very handy lifesaver!
 * See ai-context/escaping.md.
 * @param mixed value - The value to run through the database quote method (PDO quote currently)
 * @return string Returns a string of the passed in value, with characters escaped according to the rules of the database quote method
 */
function formulize_db_escape($value) {
  global $xoopsDB;
  $value = $xoopsDB->quote($value);
  return substr($value, 1,-1);
}

/**
 * Rewrite a single-quoted PHP string literal token that contains {element_handle} references into a
 * parenthesized concatenation expression, so the references become bound variables.
 *
 * Single-quoted strings do not interpolate variables, so a reference inside one cannot simply be
 * turned into $variable the way it can in a double-quoted string or in bare code. Converting the
 * literal to a double-quoted string is NOT a safe alternative: single and double quoted strings
 * treat $ and \ differently, so 'Cost was $total' would silently start interpolating $total, and any
 * backslash sequences would change meaning. Concatenation preserves the single-quote semantics of
 * every literal chunk exactly.
 *
 *   'Cost was $total, now {price}'  =>  ('Cost was $total, now ' . $__formulizeRef_price)
 *
 * Literal chunks are decoded from their single-quoted escaped form and re-encoded, so a backslash
 * sitting immediately before a reference (eg: 'a\{price}') cannot leave a trailing \ that would
 * escape the closing quote of the rebuilt chunk.
 *
 * @param string $tokenText The raw token text, including its surrounding single quotes and any
 *   b/B binary prefix (a no-op marker in modern PHP, dropped from the rewritten expression)
 * @param callable $isKnownHandle Given a handle, returns true if it is a real element reference
 * @param callable $allocate Given a handle, returns the bound variable name (without the $) to use
 * @return string The replacement PHP expression
 */
function formulize_rewriteSingleQuotedStringWithRefs($tokenText, $isKnownHandle, $allocate) {
    if(strtolower(substr($tokenText, 0, 1)) === 'b') {
        $tokenText = substr($tokenText, 1); // drop the binary prefix so the quotes are at the edges
    }
    $inner = substr($tokenText, 1, -1); // strip the enclosing single quotes
    $parts = preg_split('/(\{[^{}]+\})/', $inner, -1, PREG_SPLIT_DELIM_CAPTURE);
    $pieces = array();
    foreach($parts as $part) {
        if($part === '') {
            continue;
        }
        if(preg_match('/^\{([^{}]+)\}$/', $part, $matches) AND call_user_func($isKnownHandle, $matches[1])) {
            $pieces[] = '$'.call_user_func($allocate, $matches[1]);
        } else {
            // decode the single-quoted escaping (\\ and \' are the only sequences), then re-encode,
            // so each rebuilt chunk is independently valid regardless of where the split landed
            $literal = preg_replace('/\\\\([\\\\\'])/', '$1', $part);
            $pieces[] = "'".str_replace(array('\\', "'"), array('\\\\', "\\'"), $literal)."'";
        }
    }
    if(empty($pieces)) {
        return "''";
    }
    // parenthesized so the concatenation binds correctly wherever the original literal appeared
    return '('.implode(' . ', $pieces).')';
}

/**
 * Transform admin-authored PHP code so that {element_handle} references become references to bound
 * variables, instead of having the referenced values spliced into the code as text.
 *
 * This is the same approach derived value formulas use (see formulize_includeDerivedValueFormulas in
 * extract.php): the entry data never becomes part of the code that is eval()'d, it is supplied at
 * runtime as a value. That removes, structurally, the possibility that a value entered by a
 * non-admin user could break out of an admin's string literal and inject PHP - and it also makes a
 * reference used in a bare context (eg: $default = {a} + {b};) safe, which escaping alone could not.
 *
 * The transform is token-aware, because whether a reference needs to become $variable or a
 * concatenation depends on the PHP lexical context it sits in, and a plain string search cannot tell
 * a string delimiter from a quote character that is merely part of another string's contents.
 *   - bare code            {a}    =>  $__formulizeRef_a                    (direct substitution)
 *   - double quoted     "x {a}"   =>  "x {$__formulizeRef_a}"              (curly interpolation - the
 *                                     braces are required so that adjacent word characters, as in
 *                                     "{a}kg" or "{a}_{b}", cannot merge into the variable name)
 *   - single quoted     'x {a}'   =>  ('x ' . $__formulizeRef_a)           (concatenated)
 * The same curly interpolation is used inside heredoc bodies and interpolating parts of strings.
 * References in contexts where no variable could ever resolve - comments, inline HTML after a
 * closing PHP tag, nowdoc bodies - are left untouched, and are not resolved or catalogued.
 *
 * @param string $code The admin-authored PHP code, with any opening <?php tag already removed
 * @param callable $isKnownHandle Given a handle, returns true if it is a real element reference.
 *   References that are not known elements are left untouched, matching the display substitution.
 * @return array array($transformedCode, $bindings) where $bindings maps element handle => the
 *   variable name (without the $) that the caller must assign that handle's value to
 */
function formulize_bindCurlyReferencesInPHPCode($code, $isKnownHandle) {
    $bindings = array();
    if(strpos($code, '{') === false OR strpos($code, '}') === false) {
        return array($code, $bindings);
    }
    // Element handles are globally unique and are already sanitized to [a-z0-9_] when they are created
    // (see formulizeElement::sanitize_handle_name), so the handle alone names the variable. The
    // sanitizing here is a guard for any legacy or imported handle that predates that rule and would
    // otherwise produce an invalid PHP identifier; in that case two handles could in principle sanitize
    // to the same text, so a suffix is added to keep them distinct. The __formulizeRef_ prefix is what
    // keeps these from colliding with a variable the admin wrote themselves.
    $allocate = function($handle) use (&$bindings) {
        if(!isset($bindings[$handle])) {
            $variableName = '__formulizeRef_'.preg_replace('/[^a-zA-Z0-9_]/', '_', $handle);
            if(in_array($variableName, $bindings)) { // only possible for a handle that needed sanitizing
                $suffix = 2;
                while(in_array($variableName.'_'.$suffix, $bindings)) {
                    $suffix++;
                }
                $variableName .= '_'.$suffix;
            }
            $bindings[$handle] = $variableName;
        }
        return $bindings[$handle];
    };
    // Replace each known reference in interpolating string content ("..." and heredoc bodies) with
    // curly interpolation syntax, which is delimiter-safe no matter what characters surround it
    $interpolate = function($text) use ($isKnownHandle, $allocate) {
        return preg_replace_callback('/\{([^{}]+)\}/', function($matches) use ($isKnownHandle, $allocate) {
            if(!call_user_func($isKnownHandle, $matches[1])) {
                return $matches[0];
            }
            return '{$'.call_user_func($allocate, $matches[1]).'}';
        }, $text);
    };
    // Walk the token stream and rewrite each reference according to the lexical context it sits in.
    // String and comment tokens are each handled (or deliberately left alone) as a unit, so their
    // contents can never be confused with the code around them. Runs of ordinary code tokens are
    // collected into segments, and the references in those are substituted directly as $variable at
    // the end - a reference in bare code spans several tokens ('{', the handle, '}'), so it can only
    // be recognized once the run is assembled.
    $tokens = token_get_all('<?php '.$code);
    $segments = array(); // each segment is array('text' => string, 'isCode' => bool)
    $appendCode = function($text) use (&$segments) {
        $last = count($segments) - 1;
        if($last >= 0 AND $segments[$last]['isCode']) {
            $segments[$last]['text'] .= $text;
        } else {
            $segments[] = array('text' => $text, 'isCode' => true);
        }
    };
    $inNowdoc = false;
    foreach($tokens as $index => $token) {
        if($index === 0) {
            continue; // drop the opening tag we added in order to tokenize
        }
        if(!is_array($token)) {
            $appendCode($token);
            continue;
        }
        list($tokenType, $tokenText) = $token;
        // the quote character, looking past any b/B binary-string prefix
        $quoteChar = strtolower(substr($tokenText, 0, 1)) === 'b' ? substr($tokenText, 1, 1) : substr($tokenText, 0, 1);
        if($tokenType === T_START_HEREDOC) {
            $inNowdoc = (strpos($tokenText, "'") !== false); // <<<'EOT' opens a nowdoc, which does not interpolate
            $segments[] = array('text' => $tokenText, 'isCode' => false);
        } elseif($tokenType === T_END_HEREDOC) {
            $inNowdoc = false;
            $segments[] = array('text' => $tokenText, 'isCode' => false);
        } elseif($tokenType === T_CONSTANT_ENCAPSED_STRING AND strpos($tokenText, '{') !== false) {
            $segments[] = array(
                'text' => $quoteChar === "'"
                    ? formulize_rewriteSingleQuotedStringWithRefs($tokenText, $isKnownHandle, $allocate)
                    : call_user_func($interpolate, $tokenText),
                'isCode' => false
            );
        } elseif($tokenType === T_ENCAPSED_AND_WHITESPACE) {
            // literal content inside an interpolating context (a "..." string that already contains
            // a variable, a heredoc body, a backtick expression) - or inside a nowdoc, where nothing
            // can interpolate, so its references are left untouched
            $segments[] = array('text' => $inNowdoc ? $tokenText : call_user_func($interpolate, $tokenText), 'isCode' => false);
        } elseif($tokenType === T_COMMENT OR $tokenType === T_DOC_COMMENT OR $tokenType === T_INLINE_HTML
            OR $tokenType === T_CONSTANT_ENCAPSED_STRING) {
            // comments and inline HTML are not executable, so their references are not rewritten (or
            // resolved, or catalogued); strings with no braces pass through, kept out of the code
            // segments so their contents cannot take part in a match against surrounding code
            $segments[] = array('text' => $tokenText, 'isCode' => false);
        } else {
            $appendCode($tokenText);
        }
    }
    // references in bare code become the variable directly: $default = {a} + {b};
    $reassembled = '';
    foreach($segments as $segment) {
        if($segment['isCode']) {
            $reassembled .= preg_replace_callback('/\{([^{}]+)\}/', function($matches) use ($isKnownHandle, $allocate) {
                if(!call_user_func($isKnownHandle, $matches[1])) {
                    return $matches[0];
                }
                return '$'.call_user_func($allocate, $matches[1]);
            }, $segment['text']);
        } else {
            $reassembled .= $segment['text'];
        }
    }
    return array($reassembled, $bindings);
}

/**
 * Convert a date format to a strftime format
 *
 * Timezone conversion is done for unix. Windows users must exchange %z and %Z.
 *
 * Unsupported date formats : S, n, t, L, B, u, e, I, P, Z, c, r
 * Unsupported strftime formats : %U, %W, %C, %g, %r, %R, %T, %X, %c, %D, %F, %x
 * THANKS TO baptiste.place@utopiaweb.fr on php.net for this conversion function
 *
 * @param string $dateFormat a date format
 * @return string
 */
function dateFormatToStrftime($dateFormat) {

/*
    // UNCOMMENT THIS BLOCK TO GET A DEBUG OUTPUT THAT SHOWS WHAT FORMAT CODES ARE SUPPORTED ON YOUR CURRENT SERVER!!
    // THANKS TO PHP.NET FOR THIS CODE!!
    static $check = false;
    if(!$check) {
        $check = true;
        print "<pre>";

        // Describe the formats.
        $strftimeFormats = array(
            'A' => 'A full textual representation of the day',
            'B' => 'Full month name, based on the locale',
            'C' => 'Two digit representation of the century (year divided by 100, truncated to an integer)',
            'D' => 'Same as "%m/%d/%y"',
            'E' => '',
            'F' => 'Same as "%Y-%m-%d"',
            'G' => 'The full four-digit version of %g',
            'H' => 'Two digit representation of the hour in 24-hour format',
            'I' => 'Two digit representation of the hour in 12-hour format',
            'J' => '',
            'K' => '',
            'L' => '',
            'M' => 'Two digit representation of the minute',
            'N' => '',
            'O' => '',
            'P' => 'lower-case "am" or "pm" based on the given time',
            'Q' => '',
            'R' => 'Same as "%H:%M"',
            'S' => 'Two digit representation of the second',
            'T' => 'Same as "%H:%M:%S"',
            'U' => 'Week number of the given year, starting with the first Sunday as the first week',
            'V' => 'ISO-8601:1988 week number of the given year, starting with the first week of the year with at least 4 weekdays, with Monday being the start of the week',
            'W' => 'A numeric representation of the week of the year, starting with the first Monday as the first week',
            'X' => 'Preferred time representation based on locale, without the date',
            'Y' => 'Four digit representation for the year',
            'Z' => 'The time zone offset/abbreviation option NOT given by %z (depends on operating system)',
            'a' => 'An abbreviated textual representation of the day',
            'b' => 'Abbreviated month name, based on the locale',
            'c' => 'Preferred date and time stamp based on local',
            'd' => 'Two-digit day of the month (with leading zeros)',
            'e' => 'Day of the month, with a space preceding single digits',
            'f' => '',
            'g' => 'Two digit representation of the year going by ISO-8601:1988 standards (see %V)',
            'h' => 'Abbreviated month name, based on the locale (an alias of %b)',
            'i' => '',
            'j' => 'Day of the year, 3 digits with leading zeros',
            'k' => 'Hour in 24-hour format, with a space preceding single digits',
            'l' => 'Hour in 12-hour format, with a space preceding single digits',
            'm' => 'Two digit representation of the month',
            'n' => 'A newline character ("\n")',
            'o' => '',
            'p' => 'UPPER-CASE "AM" or "PM" based on the given time',
            'q' => '',
            'r' => 'Same as "%I:%M:%S %p"',
            's' => 'Unix Epoch Time timestamp',
            't' => 'A Tab character ("\t")',
            'u' => 'ISO-8601 numeric representation of the day of the week',
            'v' => '',
            'w' => 'Numeric representation of the day of the week',
            'x' => 'Preferred date representation based on locale, without the time',
            'y' => 'Two digit representation of the year',
            'z' => 'Either the time zone offset from UTC or the abbreviation (depends on operating system)',
            '%' => 'A literal percentage character ("%")',
        );

        // Results.
        $strftimeValues = array();

        // Evaluate the formats whilst suppressing any errors.
        foreach($strftimeFormats as $format => $description){
            if (False !== ($value = @strftime("%{$format}"))){
                $strftimeValues[$format] = $value;
            }
        }

        // Find the longest value.
        $maxValueLength = 2 + max(array_map('strlen', $strftimeValues));

        // Report known formats.
        foreach($strftimeValues as $format => $value){
            echo "Known format   : '{$format}' = ", str_pad("'{$value}'", $maxValueLength), " ( {$strftimeFormats[$format]} )\n";
        }

        // Report unknown formats.
        foreach(array_diff_key($strftimeFormats, $strftimeValues) as $format => $description){
            echo "Unknown format : '{$format}'   ", str_pad(' ', $maxValueLength), ($description ? " ( {$description} )" : ''), "\n";
        }

        print "</pre>";
    }
*/

    $caracs = array(
        // Day - no strf eq : S
        'd' => '%d', 'D' => '%a', 'j' => '%e', 'l' => '%A', 'N' => '%u', 'w' => '%w', 'z' => '%j',
        // Week - no date eq : %U, %W
        'W' => '%V',
        // Month - no strf eq : n, t
        'F' => '%B', 'm' => '%m', 'M' => '%b',
        // Year - no strf eq : L; no date eq : %C, %g
        'o' => '%G', 'Y' => '%Y', 'y' => '%y',
        // Time - no strf eq : B, u; no date eq : %r, %R, %T, %X
        'a' => '%P', 'A' => '%p', 'g' => '%l', 'h' => '%I', 'H' => '%H', 'G' => '%H', 'i' => '%M', 's' => '%S',
        // Timezone - no strf eq : e, I, P, Z
        'O' => '%z', 'T' => '%Z',
        // Full Date / Time - no strf eq : c, r; no date eq : %c, %D, %F, %x
        'U' => '%s'
    );

    $dateFormat = strtr((string)$dateFormat, $caracs);

    // Windows follows its own rules....
    if(substr(PHP_OS,0,3) == 'WIN') {
        $dateFormat = str_replace('%e', '%#d', $dateFormat); // day of month
        $dateFormat = str_replace('%l', '%#I', $dateFormat); // 01-12 hour
        $dateFormat = str_replace('%P', '%p', $dateFormat); // AM/PM indicator
    }

    return $dateFormat;

}

/**
 * Parse {USER} and {TODAY} keywords into their literal values
 *
 * Replaces {USER} with the current user's name or UID and {TODAY} with today's
 * date
 *
 * @param string $term - The string potentially containing {USER} and {TODAY} placeholders
 * @param mixed $element - Optional element object or handle for context (used to determine if UID should be used for user references)
 * @return string - The parsed string with placeholders replaced
 */
function parseUserAndToday($term, $element=null) {
		global $xoopsUser;

    $uid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
    $term = str_replace('{USER_ID}', $uid, $term);
		$term = str_replace('{USERID}', $uid, $term);
    if (strstr($term, "{USER}")) {
        $name = 0;
		if($xoopsUser) {
            if(isMetaDataField($element)) {
                $name = $xoopsUser->getVar('uid');
            } elseif($element) {
                $element = _getElementObject($element);
                $ele_value = $element->getVar('ele_value');
                if(is_array($ele_value[2]) AND strstr(key($ele_value[2]), 'NAMES}')) {
                    $name = $xoopsUser->getVar('uid');
                }
            }
            if(!$name) {
                $name = htmlspecialchars_decode($xoopsUser->getVar('name'), ENT_QUOTES);
    			if(!$name) { $name = htmlspecialchars_decode($xoopsUser->getVar('uname'), ENT_QUOTES); }
            }
		}
        $term = str_replace('{USER}', $name, $term);
	}
 	if (substr(trim($term,"{}"), 0, 5) == "TODAY") {
		$number = substr(trim($term, "{}"), 5);
		$timestamp = mktime(date("G"), date("i"), date("s"), date("m") , date("d")+intval($number), date("Y"));
		$offset = formulize_getUserUTCOffsetSecs(timestamp: $timestamp);
		$term = date("Y-m-d", $timestamp + $offset);
	}
  return $term;
}


/**
 * Establishes links between any 1-1 linked forms, on the same page load in
 * which data was saved. This function should be called after new entries have
 * been saved in a form, and 1-1 links need to be established between the
 * entries in that relationship. This function should be called after any
 * applicable security checks! so we know the user is allowed to write data to
 * the potentially affected entries.
 *
 * This function can pick up existing entries as well as new ones!! but it only
 * writes to the db if there is no one to one connection established so far. It
 * will not rewrite existing connections.
 *
 * @param int $frid The form relationship ID in which we are trying to establish the links
 * @param int $fid The form ID being checked to see if new entry IDs were written or not, and if they were, then we try to write the linked values into the right fields in the corresponding entries
 * @return array Array of arrays describing affected forms and entry IDs
 */
function formulize_makeOneToOneLinks($frid, $fid) {
    static $oneToOneLinksMade = array();
    $form1EntryIds = array();
    $form2EntryIds = array();
    $form1s = array();
    $form2s = array();
    if(!isset($oneToOneLinksMade[$frid][$fid]) AND isset($GLOBALS['formulize_allSubmittedEntryIds'][$fid])) {
        $frameworkHandler = xoops_getmodulehandler('frameworks', 'formulize');
        $frameworkObject = $frameworkHandler->get($frid);
        foreach($frameworkObject->getVar('links') as $thisLink) {
            if($thisLink->getVar('relationship') == 1 AND $thisLink->getVar('unifiedDisplay') AND $thisLink->getVar('one2one_bookkeeping') == 1) { // 1 signifies one to one relationships
                $form1 = $thisLink->getVar('form1');
                $form2 = $thisLink->getVar('form2');
                $key1 = $thisLink->getVar('key1');
                $key2 = $thisLink->getVar('key2');
                $form1EntryId = "";
                $form2EntryId = "";
                // check that the fid in question is form1 or form2, just in case
                if($fid != $form1 AND $fid != $form2) {
                    continue;
                }
                $entryToWriteToForm1 = $GLOBALS['formulize_allWrittenEntryIds'][$form1][0] ? $GLOBALS['formulize_allWrittenEntryIds'][$form1][0] : '';
                $entryToWriteToForm1 = (!$entryToWriteToForm1 AND $GLOBALS['formulize_allSubmittedEntryIds'][$form1][0]) ? $GLOBALS['formulize_allSubmittedEntryIds'][$form1][0] : $entryToWriteToForm1;
                if(!$entryToWriteToForm1 AND is_array($_POST['form_'.$form1.'_rendered_entry']) AND isset($_POST['form_'.$form1.'_rendered_entry'][0]) AND is_numeric($_POST['form_'.$form1.'_rendered_entry'][0])) {
                    if(count((array) $_POST['form_'.$form1.'_rendered_entry']) == 1) {
                        $entryToWriteToForm1 = intval($_POST['form_'.$form1.'_rendered_entry'][0]);
                    } else {
                        error_log("Formulize error: there was more than one entry in $form1 included in the dataset for this pageload, so we could not determine a single entry for establishing one-to-one connections.");
                    }
                    if(!$entryToWriteToForm1 AND isset($_POST['entry'.$form1]) AND is_numeric($_POST['entry'.$form1])) {
                        // last ditch... try to see if an entry in the main form was declared in the form submission itself (no element is present on screen it seems)
                        $entryToWriteToForm1 = $_POST['entry'.$form1];
                    } else {
                        error_log("Formulize error: we could not determine which entry in form $form1 we should use for writing the key value for the relationship. Is there an element of the main form present on the page?");
                    }
                }
                $entryToWriteToForm2 = $GLOBALS['formulize_allWrittenEntryIds'][$form2][0] ? $GLOBALS['formulize_allWrittenEntryIds'][$form2][0] : '';
                $entryToWriteToForm2 = (!$entryToWriteToForm2 AND $GLOBALS['formulize_allSubmittedEntryIds'][$form2][0]) ? $GLOBALS['formulize_allSubmittedEntryIds'][$form2][0] : $entryToWriteToForm2;
                if(!$entryToWriteToForm2 AND is_array($_POST['form_'.$form2.'_rendered_entry']) AND isset($_POST['form_'.$form2.'_rendered_entry'][0]) AND is_numeric($_POST['form_'.$form2.'_rendered_entry'][0])) {
                    if(count((array) $_POST['form_'.$form2.'_rendered_entry']) == 1) {
                        $entryToWriteToForm2 = intval($_POST['form_'.$form2.'_rendered_entry'][0]);
                    } else {
                        error_log("Formulize error: there was more than one entry in $form2 included in the dataset for this pageload, so we could not determine a single entry for establishing one-to-one connections.");
                    }
                    if(!$entryToWriteToForm2 AND isset($_POST['entry'.$form2]) AND is_numeric($_POST['entry'.$form2])) {
                        // last ditch... try to see if an entry in the main form was declared in the form submission itself (no element is present on screen it seems)
                        $entryToWriteToForm2 = $_POST['entry'.$form2];
                    } else {
                        error_log("Formulize error: we could not determine which entry in form $form2 we should use for writing the key value for the relationship. Is there an element of the main form present on the page?");
                    }
                }
                $existingValueForKey1 = false;
                if($entryToWriteToForm1) {
                    $dataHandlerForm1 = new formulizeDataHandler($form1);
                    $existingValueForKey1 = $dataHandlerForm1->elementHasValueInEntry($entryToWriteToForm1, $key1);
                }
                $existingValueForKey2 = false;
                if($entryToWriteToForm2) {
                    $dataHandlerForm2 = new formulizeDataHandler($form2);
                    $existingValueForKey2 = $dataHandlerForm2->elementHasValueInEntry($entryToWriteToForm2, $key2);
                }
                if($thisLink->getVar('common')) {
                    if($entryToWriteToForm1 AND ((!isset($_POST["de_".$form1."_new_".$key1]) OR $_POST["de_".$form1."_new_".$key1] === "") AND (!isset($_POST["de_".$form1."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form1][0]."_".$key1]) OR $_POST["de_".$form1."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form1][0]."_".$key1] === ""))) {
                        // if we don't have a value for this element, then populate it with the value from the other element
                        if(!$existingValueForKey1 AND $commonValueToWrite = formulize_findCommonValue($form1, $form2, $key1, $key2)) {
                            $form1EntryId = formulize_writeEntry(array($key1=>$commonValueToWrite), $entryToWriteToForm1);
                        }
                    }
                    if($entryToWriteToForm2 AND ((!isset($_POST["de_".$form2."_new_".$key2]) OR $_POST["de_".$form2."_new_".$key2] === "") AND (!isset($_POST["de_".$form2."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form2][0]."_".$key2]) OR $_POST["de_".$form2."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form2][0]."_".$key2] === ""))) {
                        // if we don't have a value for this element, then populate it with the value from the other element
                        if(!$existingValueForKey2 AND $commonValueToWrite = formulize_findCommonValue($form2, $form1, $key2, $key1)) { // since we're looking for the other form, swap the order of param inputs
                            $form2EntryId = formulize_writeEntry(array($key2=>$commonValueToWrite), $entryToWriteToForm2);
                        }
                    }
                } else {
                    // figure out which one is on which side of the linked selectbox
                    $element_handler = xoops_getmodulehandler('elements', 'formulize');
                    $linkedElement1 = $element_handler->get($key1);
                    $linkedElement1Source = getSourceFormAndElementForLinkedElement($linkedElement1);
                    if($linkedElement1Source AND $linkedElement1Source[0] == $form2) {
												// element 1 is the linked selectbox, so get the value of entry id for what we just created in form 2, and put it in element 1
												$linkedValueToWrite = isset($GLOBALS['formulize_newEntryIds'][$form2][0]) ? $GLOBALS['formulize_newEntryIds'][$form2][0] : "";
												$linkedValueToWrite = (!$linkedValueToWrite AND isset($GLOBALS['formulize_allSubmittedEntryIds'][$form2][0])) ? $GLOBALS['formulize_allSubmittedEntryIds'][$form2][0] : $linkedValueToWrite; // or get the first entry ID that we wrote to the form, if no new entries were written to the form
												$linkedValueToWrite = (!$linkedValueToWrite AND $entryToWriteToForm2) ? $entryToWriteToForm2 : $linkedValueToWrite;
												if($entryToWriteToForm1 AND !$existingValueForKey1 AND ((!isset($_POST["de_".$form1."_new_".$key1]) OR $_POST["de_".$form1."_new_".$key1] === "") AND (!isset($_POST["de_".$form1."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form1][0]."_".$key1]) OR $_POST["de_".$form1."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form1][0]."_".$key1] === ""))) {
                            $form1EntryId = formulize_writeEntry(array($key1=>$linkedValueToWrite), $entryToWriteToForm1);
                        } elseif(!$entryToWriteToForm1) {
                            $entryToWriteToForm1 = formulize_writeEntry(array($key1=>$linkedValueToWrite));
                        }
                    } else {
												// element 2 is the linked selectbox, so get the value of entry id for what we just created in form 1 and put it in element 2
												$linkedValueToWrite = isset($GLOBALS['formulize_newEntryIds'][$form1][0]) ? $GLOBALS['formulize_newEntryIds'][$form1][0] : "";
												$linkedValueToWrite = (!$linkedValueToWrite AND isset($GLOBALS['formulize_allSubmittedEntryIds'][$form1][0])) ? $GLOBALS['formulize_allSubmittedEntryIds'][$form1][0] : $linkedValueToWrite; // or get the first entry ID that we wrote to the form, if no new entries were written to the form
												$linkedValueToWrite = (!$linkedValueToWrite AND $entryToWriteToForm1) ? $entryToWriteToForm1 : $linkedValueToWrite;
                        if($entryToWriteToForm2 AND !$existingValueForKey2 AND ((!isset($_POST["de_".$form2."_new_".$key2]) OR $_POST["de_".$form2."_new_".$key2] === "") AND (!isset($_POST["de_".$form2."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form2][0]."_".$key2]) OR $_POST["de_".$form2."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form2][0]."_".$key2] === ""))) {
                            $form2EntryId = formulize_writeEntry(array($key2=>$linkedValueToWrite), $entryToWriteToForm2);
                        } elseif(!$entryToWriteToForm2) {
                            $entryToWriteToForm2 = formulize_writeEntry(array($key2=>$linkedValueToWrite));
                        }
                    }
                }
                $form1EntryIds[] = $entryToWriteToForm1;
                $form2EntryIds[] = $entryToWriteToForm2;
                $form1s[] = $form1;
                $form2s[] = $form2;
            }
        }
        $oneToOneLinksMade[$frid][$fid] = array($form1s, $form2s, $form1EntryIds, $form2EntryIds);
    }
    return $oneToOneLinksMade[$frid][$fid];
}

/**
 * Compares values from two forms based on specified keys to find common entries.
 * Figures out the common value that we should write when a form in a one-to-one
 * relationship is being displayed after a new entry has been written
 *
 * @param int $form1 The first form ID
 * @param int $form2 The second form ID
 * @param string $key1 The key/column to compare in the first form
 * @param string $key2 The key/column to compare in the second form
 * @return array Array of common values found between the forms
 */
function formulize_findCommonValue($form1, $form2, $key1, $key2) {
	$commonValueToWrite = "";
	if(isset($_POST["de_".$form2."_new_".$key2]) AND $_POST["de_".$form2."_new_".$key2] == "{ID}") { // common value is pointing at a textbox that copies the entry ID, so grab the entry ID of the entry just written in the other form
		$commonValueToWrite = $GLOBALS['formulize_newEntryIds'][$form2][0];
	} elseif(isset($_POST["de_".$form2."_new_".$key2])) { // grab the value just written in the field of the other form
		$commonValueToWrite = $_POST["de_".$form2."_new_".$key2];
	} elseif(isset($_POST["de_".$form2."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form2][0]."_".$key2])) { // grab the value just written in the first entry we saved in the paired form
		$commonValueToWrite = $_POST["de_".$form2."_".$GLOBALS['formulize_allSubmittedEntryIds'][$form2][0]."_".$key2];
	} elseif(isset($GLOBALS['formulize_allSubmittedEntryIds'][$form2][0])) { // try to get the value saved in the DB for the target element in the first entry we just saved in the paired form
		$common_value_data_handler = new formulizeDataHandler($form2);
		if($candidateValue = $common_value_data_handler->getElementValueInEntry($GLOBALS['formulize_allSubmittedEntryIds'][$form2][0], $key2)) {
			$commonValueToWrite = $candidateValue;
		}
	} elseif(isset($_POST['entry'.$form2])) { // if nothing has been saved in this pageload, then go to the DB and see if there is an existing value for an entry that has been declared in the form submission itself to be part of the set of data we're working with
        $common_value_data_handler = new formulizeDataHandler($form2);
		if($candidateValue = $common_value_data_handler->getElementValueInEntry(intval($_POST['entry'.$form2]), $key2)) {
			$commonValueToWrite = $candidateValue;
		}
	}
	return $commonValueToWrite;
}

/**
 * Determines whether a given string is a metadata field name
 *
 * @deprecated This function is deprecated and will be removed in a future version. Use formulizeDataHandler::isMetadataField() instead.
 * @param mixed $field The field to check
 * @return bool True if the field is a metadata field, false otherwise
 */
function isMetaDataField($field){
	return formulizeDataHandler::isMetadataField($field);
}

/**
 * Send Save Lock Preference to Template
 *
 * @return mixed A truthy preference defining whether the functionality of saving is locked or not
 */
function sendSaveLockPrefToTemplate(){
    // get preference value
    $module_handler = xoops_gethandler('module');
    $config_handler = xoops_gethandler('config');
    $formulizeModule = $module_handler->getByDirname("formulize");
    $formulizeConfig = $config_handler->getConfigsByCat(0, $formulizeModule->getVar('mid'));

    return $formulizeConfig['isSaveLocked'];
}

/**
 * Processes variable search terms and converts them to their literal representations.
 * ie: {program} gets changed to the value of $_GET['program'] if that is set
 *
 * @param mixed $v The variable to convert
 * @param string $requestKeyToUse The request key to use for conversion
 * @return string|bool The converted literal value, updated value, or false to
 * kill value, or true to do nothing
 */
function convertVariableSearchToLiteral($v, $requestKeyToUse) {
    global $xoopsUser;
    if(isset($_POST[$requestKeyToUse])) {
        return htmlspecialchars(strip_tags(trim($_POST[$requestKeyToUse])));
    } elseif(isset($_GET[$requestKeyToUse])) {
        return htmlspecialchars(strip_tags(trim($_GET[$requestKeyToUse])));
    } elseif($v == "{USER}" AND $xoopsUser) {
        return $xoopsUser->getVar('name') ? $xoopsUser->getVar('name') : $xoopsUser->getVar('uname');
    } elseif(formulize_searchTermIsColumnReference($requestKeyToUse)) {
        return true; // a reference to another column in the query, which is resolved when the SQL is built, so it must survive intact for everyone, not just users who can edit views
    } elseif(!strstr($v, "{BLANK}") AND !strstr($v, "{TODAY") AND !strstr($v, "{PERGROUPFILTER}") AND !strstr($v, "{USER")) {
        return false; // clear terms where no match was found, because this term is not active on the current page, so don't confuse users by showing it
    }
    return true; // do nothing
}

/**
 * Generates HTML for a smart list of columns to use in the change columns list
 * and elsewhere. The idea is to show columns based on their forms, in a way
 * that mimics the links in the active relationships
 *
 * The list brings its own behaviour with it: a range of columns can be ticked or
 * unticked by clicking one and SHIFT-clicking another (see formulize_columnListScript).
 *
 * @param int $mainformFid The main form ID
 * @param array $cols - An array of column data, as returned from the getAllColList function (keyed by form ID and each value an array of metadata for a given element)
 * @param array $selectedCols - Optional. An array of the selected column handles
 * @return string The markup for the element list
 */
function generateTidyElementList($mainformFid, $cols, $selectedCols=array()) {

    // the hint is help text about the list, so it has the help text's look wherever the list is: under a
    // field's own help text, as in the Save view popup, it reads as more of the same
    $html = "<div class='fz-stack fz-gap-3 formulize-column-list'>
    <p class='fz-field__help'>To select a range of columns, click the first one, then SHIFT-click on the last one.</p>";
    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $counter = 0;
    $prevFid = 0;
    foreach($cols as $thisFid=>$columns) {
        if($thisFid != $prevFid) {
            $fidCounter = 0;
            $prevFid = $thisFid;
        }
        $formObject = $form_handler->get($thisFid);
        $boxeshtml = "";
        $anySelected = false;
        // Add user account elements, which getAllColList cannot report because they hold no
        // column of their own. getUserAccountColList applies the rules about which of them this
        // user may use, the same ones the list screens and the Public API go by.
        $userAccountElementIds = $formObject->getVar('userAccountElements');
        if(is_array($userAccountElementIds) && count($userAccountElementIds) > 0) {
						global $xoopsUser;
            $userAccountColsToAdd = getUserAccountColList($formObject, $xoopsUser);
            // stripped from $columns below as well, for the ad hoc table forms where a password
            // element has a real column and so arrived in $columns from getAllColList
            $excludedUaHandles = $formObject->getVar('userAccountPasswordHandles');
            // Remove from $columns any element whose handle already appears in $userAccountColsToAdd,
            // or in $excludedUaHandles (UA types that should never appear in the list, like password).
            // This prevents duplicates for both EAU forms (handles may be formulize_user_account_*)
            // and ad hoc table forms (handles are plain column names like uid, uname, email).
            $uaHandles = array_merge(array_column($userAccountColsToAdd, 'ele_handle'), $excludedUaHandles);
            $columns = array_values(array_filter($columns, function($col) use ($uaHandles) {
                return !in_array($col['ele_handle'], $uaHandles);
            }));
            // Merge and sort by position in the form's canonical element order
            $columns = array_merge($userAccountColsToAdd, $columns);
            $elementIdOrder = array_keys($formObject->getVar('elements'));
            usort($columns, function($a, $b) use ($elementIdOrder) {
                $posA = array_search($a['ele_id'], $elementIdOrder);
                $posB = array_search($b['ele_id'], $elementIdOrder);
                if($posA === false) { $posA = PHP_INT_MAX; }
                if($posB === false) { $posB = PHP_INT_MAX; }
                return $posA - $posB;
            });
        }
				if($fidCounter == 0 AND $thisFid == $mainformFid AND !$formObject->getVar('tableform')) { // add in metadata columns first time through, but not for ad hoc table forms
            array_unshift($columns,
                array('ele_handle'=>'entry_id', 'ele_caption' => _formulize_ENTRY_ID),
                array('ele_handle'=>'creation_uid', 'ele_caption' => _formulize_DE_CALC_CREATOR),
                array('ele_handle'=>'mod_uid', 'ele_caption' => _formulize_DE_CALC_MODIFIER),
                array('ele_handle'=>'creation_datetime', 'ele_caption' => _formulize_DE_CALC_CREATEDATE),
                array('ele_handle'=>'mod_datetime', 'ele_caption' => _formulize_DE_CALC_MODDATE),
                array('ele_handle'=>'creator_email', 'ele_caption' => _formulize_DE_CALC_CREATOR_EMAIL),
								array('ele_handle'=>'owner_groups', 'ele_caption' => _formulize_DE_CALC_OWNERGROUPS));
        }
        foreach($columns as $column) {
            $counter++;
            $fidCounter++;
            $selected = in_array($column['ele_handle'], $selectedCols) ? "checked='checked'" : "";
            $anySelected = ($anySelected OR $selected);
            $text = (isset($column['ele_colhead']) AND $column['ele_colhead'] != "") ? printSmart(trans($column['ele_colhead']), 75) : printSmart(trans(strip_tags($column['ele_caption'])), 75);
            // colbox is what the popups' scripts, and the range selection, find the boxes by
            $boxeshtml .= "<label class='fz-choice'><input type='checkbox' name='popnewcols[]' id='popnewcols".$counter."' class='fz-checkbox colbox' value=\"{$column['ele_handle']}\" $selected /> $text</label>\n";
        }
				// A box for each form, which opens and closes. It starts open when one of its columns is chosen.
				$open = $anySelected ? " open" : "";
				$html .= "
					<details class='fz-disclosure'$open>
						<summary class='fz-font-semibold' id='formulize-columns-section-".$thisFid."'>".$formObject->getVar('title')."</summary>
						<div class='fz-choice-group' role='group' aria-labelledby='formulize-columns-section-".$thisFid."'>
							".$boxeshtml."
						</div>
					</details>
				";
    }
    $html .= "</div>";

    return $html . formulize_columnListScript();

}

/**
 * The script for selecting a range of columns in a list made by generateTidyElementList: click one
 * column, then SHIFT-click another, on the box or on its name, and every column from the one to the
 * other takes the state of the one clicked last. Only the columns in sections that are open are
 * changed, and only in the list that was clicked, if a page has more than one.
 *
 * A click on a column's name is a click on its label. Browsers don't agree on what a SHIFT-click on
 * a label does: some follow it with a click on the box that doesn't say SHIFT was down, and Firefox
 * doesn't click the box at all, taking it as selecting text. So a SHIFT-click on a name is handled
 * here, the box ticked or unticked by this script, and the browser's own response to it is stopped.
 *
 * @return string The script, the first time it is asked for on a page, and nothing after that
 */
function formulize_columnListScript() {
    static $printed = false;
    if($printed) {
        return "";
    }
    $printed = true;
    return "
<script type='text/javascript'>
(function() {

    // the box a click is on, or whose name it is on, in a column list
    function boxClicked(target) {
        if(!target.closest || !target.closest('.formulize-column-list')) {
            return null;
        }
        if(target.closest('.colbox')) {
            return target.closest('.colbox');
        }
        var label = target.closest('label');
        return label ? label.querySelector('.colbox') : null;
    }

    // the boxes in a list that a range can take in: the ones in sections that are open, so nothing out of sight is changed
    function boxesInView(list) {
        return Array.prototype.filter.call(list.getElementsByClassName('colbox'), function(box) {
            var section = box.closest('details');
            return !section || section.open;
        });
    }

    // a SHIFT-click on a column's name would also highlight all the text between it and the last click
    document.addEventListener('mousedown', function(e) {
        if(e.shiftKey && boxClicked(e.target) && !e.target.closest('.colbox')) {
            e.preventDefault();
        }
    });

    document.addEventListener('click', function(e) {
        var box = boxClicked(e.target);
        if(!box) {
            return;
        }
        var onName = (e.target !== box);
        if(onName && !e.shiftKey) {
            return; // the browser clicks the box next, and that click is the one handled
        }
        if(onName) {
            e.preventDefault();
            box.checked = !box.checked;
        }
        var list = box.closest('.formulize-column-list');
        var boxes = boxesInView(list);
        var lastClicked = list.formulizeLastClicked;
        if(e.shiftKey && lastClicked && boxes.indexOf(lastClicked) != -1) {
            var start = boxes.indexOf(box);
            var end = boxes.indexOf(lastClicked);
            boxes.slice(Math.min(start, end), Math.max(start, end) + 1).forEach(function(rangeBox) {
                rangeBox.checked = box.checked;
            });
        }
        list.formulizeLastClicked = box;
    });
})();
</script>
";
}


/**
 * Whether an element type's values are worked out by a formula, rather than typed in. A type says so by having a
 * derivedValueFormula($elementObject) method on its handler. A derived value element's formula is the code someone wrote
 * for it, and other types write theirs from the element's settings, as the size of an area does. Their values are worked
 * out together, whenever an entry is saved, and nobody types them. See ai-context/derived-values-and-custom-code.md.
 * @param string|object $type An element type, or an element object.
 * @return bool
 */
function formulize_elementTypeHasFormula($type)
{
	static $answers = array();
	if (is_object($type)) {
		$type = $type->getVar('ele_type');
	}
	$type = (string) $type;
	if (!isset($answers[$type])) {
		$answers[$type] = false;
		if (preg_match('/^[a-zA-Z0-9_]+$/', $type) AND file_exists(XOOPS_ROOT_PATH . '/modules/formulize/class/' . $type . 'Element.php')) {
			$typeHandler = xoops_getmodulehandler($type . 'Element', 'formulize', true);
			$answers[$type] = (is_object($typeHandler) AND method_exists($typeHandler, 'derivedValueFormula'));
		}
	}
	return $answers[$type];
}

/**
 * The formula that works out an element's value, from its type's handler. See formulize_elementTypeHasFormula().
 * @param object $elementObject The element.
 * @return string The formula, or an empty string when the element's type has none, or there is nothing to work out.
 */
function formulize_elementFormula($elementObject)
{
	if (!is_object($elementObject) OR !formulize_elementTypeHasFormula($elementObject)) {
		return '';
	}
	$typeHandler = xoops_getmodulehandler($elementObject->getVar('ele_type') . 'Element', 'formulize');
	return strval($typeHandler->derivedValueFormula($elementObject));
}

/**
 * An element's value from the values on the page, while an entry is being changed and the element is redrawn. A formula's
 * value is put there when it's worked out again, by formulize_updateDerivedValues().
 * @param object $elementObject The element.
 * @param int|string $entryId The entry, or 'new'.
 * @return array Whether there is a value, and the value, which can be null.
 */
function formulize_inProgressValue($elementObject, $entryId)
{
	$handle = $elementObject->getVar('ele_handle');
	if (isset($GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$entryId]) AND is_array($GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$entryId])
		AND array_key_exists($handle, $GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$entryId])) {
		return array(true, $GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$entryId][$handle]);
	}
	return array(false, null);
}

/**
 * Whether a form has elements whose values are worked out by a formula when its entries are saved, such as derived
 * values and the size of an area. See formulize_elementTypeHasFormula().
 * @param object $formObject The form, gathered with all its elements.
 * @return bool
 */
function formulize_formHasDerivedValues($formObject)
{
	foreach (array_unique((array) $formObject->getVar('elementTypes')) as $type) {
		if (formulize_elementTypeHasFormula($type)) {
			return true;
		}
	}
	return false;
}

/**
 * Updates derived values in an entry or entries.
 *
 * Sets a global flag variable to indicate that we're in the middle of updating derived values for a given set of entry IDs and form/relationship, so that if any procedures or functions get triggered which also try to update derived values for the same set of entry IDs and form/relationship, we can avoid retriggering the same updates again and again in an infinite loop. This can happen if for example a before or after save procedure triggers updating derived values in the same form, so we want to make sure we don't retrigger the same updates again when we're already in the middle of doing them.
 *
 * See ai-context/derived-values-and-custom-code.md.
 *
 * @param mixed $entry_id_or_filter The entry ID or filter criteria for isolating the entries to update.
 * @param int $fid The form ID where the entry exists
 * @param int $frid The form relationship ID (optional, defaults to 0, no relationship)
 * @return void
 */
function formulize_updateDerivedValues($entry_id_or_filter, $fid, $frid=0) {

    global $formulize_derivedValueBeingUpdated; // record what combination of updates we're doing, and don't retrigger the same one until we're done. This avoids nested calls which can create infinite loops, if for example a before or after save procedure triggers updating derived values in the same form
    $arrayKey = is_array($entry_id_or_filter) ? serialize($entry_id_or_filter) : $entry_id_or_filter;
    if(!is_array($formulize_derivedValueBeingUpdated)) {
        $formulize_derivedValueBeingUpdated = array();
    } else {
        if(isset($formulize_derivedValueBeingUpdated[$arrayKey][$fid][$frid])) {
            return;
        }
    }
    $formulize_derivedValueBeingUpdated[$arrayKey][$fid][$frid] = true;

	$unsetDerivedValueIsRequired = false;
	if(!isset($GLOBALS['formulize_forceDerivedValueUpdate'])) {
		$GLOBALS['formulize_forceDerivedValueUpdate'] = true;
		$unsetDerivedValueIsRequired = true;
	}
	if($entry_id_or_filter === 'new') {
		// a new entry has nothing saved to gather, so its formulas are worked out in an empty entry, from the values on the
		// page, which the formulas read first. Nothing is connected to it yet, so the relationship doesn't come into it.
		$metadata = gatherDerivedValueFieldMetadata($fid, array());
		$entry = array();
		foreach(array_keys($metadata) as $formHandle) {
			$entry[$formHandle]['new'] = array();
		}
		formulize_calcDerivedColumns($entry, $metadata, 0, $fid);
	} else {
		gatherDataset($fid, filter: $entry_id_or_filter, frid: $frid);
	}
	if($unsetDerivedValueIsRequired) {
		unset($GLOBALS['formulize_forceDerivedValueUpdate']);
	}

    unset($formulize_derivedValueBeingUpdated[$arrayKey][$fid][$frid]);
}

/**
 * Find the forms - this element's own form, plus any form connected to it through the primary relationship - that
 * contain elements whose formula references the given element, such as derived values (see formulize_elementTypeHasFormula()).
 * A formula "references" the element if
 * it contains the element's handle written as $handle, 'handle' or "handle". Used to offer a targeted, user-triggered
 * "recompute derived values" step after an element's default value has been applied to existing entries (recomputing
 * can be expensive, so it is kept separate from the apply operation and batched, like the derived value element's own
 * "update all entries" feature).
 *
 * @param object $element The element whose handle we are looking for references to
 * @return array Map of form id => form title, for the forms that have at least one element with a dependent formula
 */
function formulize_getFormsWithDependentDerivedValues($element) {
    if(!is_object($element)) { return array(); }
    $handle = $element->getVar('ele_handle');
    if(!$handle) { return array(); }

    $form_handler = xoops_getmodulehandler('forms', 'formulize');
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $framework_handler = xoops_getmodulehandler('frameworks', 'formulize');

    // candidate forms: this element's form, plus the forms directly connected to it in the primary relationship (frid -1).
    // getLinksGroupedByForm, scoped to this form, returns only the links that touch it, so each link's two sides are
    // this form and a form connected to it.
    $thisFid = intval($element->getVar('id_form'));
    $candidateFids = array($thisFid => true);
    if($primaryRelationship = $framework_handler->get(-1)) {
        foreach($framework_handler->getLinksGroupedByForm($primaryRelationship, $thisFid) as $formLinks) {
            foreach($formLinks as $link) {
                $candidateFids[intval($link['form1'])] = true;
                $candidateFids[intval($link['form2'])] = true;
            }
        }
    }
    $candidateFids = array_keys($candidateFids);
    if(empty($candidateFids)) { return array(); }

    // a formula references the element if it contains $handle (not part of a longer name), 'handle' or "handle"
    $quotedHandle = preg_quote($handle, '/');
    $referencePattern = '/\$' . $quotedHandle . '(?![A-Za-z0-9_])|\'' . $quotedHandle . '\'|"' . $quotedHandle . '"/';

    $dependentForms = array();
    foreach($candidateFids as $candidateFid) {
        if(!$formObject = $form_handler->get($candidateFid, true)) { continue; } // true includes the elements no one is shown
        foreach((array) $formObject->getVar('elementTypes') as $formulaElementId => $formulaElementType) {
            if(!formulize_elementTypeHasFormula($formulaElementType)) { continue; }
            $formula = formulize_elementFormula($element_handler->get($formulaElementId));
            if($formula AND preg_match($referencePattern, $formula)) {
                $dependentForms[$candidateFid] = $formObject->getVar('title');
                break; // this form qualifies
            }
        }
    }
    return $dependentForms;
}

/**
 * Handles the catching and writing of export queries for a form. Writes the
 * export query generated by gatherDataset, to a file for picking up later so we don't
 * have to figure out all the bits and pieces again
 *
 * The file is named for the time and a random token, so its name can't be guessed. The cache folder can be read from the web.
 *
 * @param int $fid The form ID
 * @return string The id of the query, to pass as eq to export.php and import.php. See formulize_exportQueryFile()
 */
function formulize_catchAndWriteExportQuery($fid) {
    static $importExportCleanupDone;
    $exportTime = time()."_".bin2hex(random_bytes(16));
    $queryForExportFile = fopen(formulize_exportQueryFile($exportTime), "w");
    fwrite($queryForExportFile, $fid."\n");
    global $xoopsUser;
    $exportUid = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
    fwrite($queryForExportFile, $exportUid."\n");
    fwrite($queryForExportFile, $GLOBALS['formulize_queryForExport']);
    fclose($queryForExportFile);
    // cleanup old export files
    if(!$importExportCleanupDone) {
        formulize_benchmark("before scandir during export/import button creation");
        formulize_scandirAndClean(XOOPS_ROOT_PATH."/cache/", "exportQuery");
        formulize_benchmark("after scandir during export/import button creation.");
        $importExportCleanupDone = true;
    }
    return $exportTime;
}

/**
 * The file a cached export query is in, from the id formulize_catchAndWriteExportQuery() gave it
 * @param string $exportQueryId The id, as the request sent it
 * @return string|false The file's path, or false if the id isn't one
 */
function formulize_exportQueryFile($exportQueryId) {
    if(!is_string($exportQueryId) OR !preg_match('/^[0-9]+_[a-f0-9]{32}$/', $exportQueryId)) {
        return false;
    }
    return XOOPS_ROOT_PATH."/cache/exportQuery_".$exportQueryId.".formulize_cached_query_for_export";
}

/**
 * Updates revision data for a form entry, tracking changes and versions.
 *
 * @param mixed $fidOrObject The form ID or form object
 * @param int $entry_to_return Entry id of the entry we're currently storing in the revision table
 * @param bool $forceUpdate Whether to force the update on non POST requests (optional, defaults to false)
 * @return void
 */
function formulize_updateRevisionData($fidOrObject, $entry_to_return, $forceUpdate = false) {
    $form_handler = xoops_getmodulehandler('forms','formulize');
    if(!is_object($fidOrObject) AND is_numeric($fidOrObject)) {
        $formObject = $form_handler->get($fidOrObject);
    } else {
        $formObject = $fidOrObject;
    }
    if(is_object($formObject) AND $formObject->getVar('store_revisions') AND intval($entry_to_return) AND $form_handler->revisionsTableExists($formObject->getVar('id_form'))) {
        global $xoopsDB;
        static $cachedColumns = array();
        if(!isset($cachedColumns[$formObject->getVar('id_form')])) {
            $originalColumnsSQL = "SHOW COLUMNS FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'));
            if($originalColumnsRes = $xoopsDB->queryF($originalColumnsSQL)) {
                $columnList = array();
                while($array = $xoopsDB->fetchArray($originalColumnsRes)) {
                    $columnList[] = $array['Field'];
                }
            } else {
                exit("Error: could not retrieve the list of columns from the original datatable when preparing revision history.");
            }
            $cachedColumns[$formObject->getVar('id_form')] = $columnList;
        } else {
            $columnList = $cachedColumns[$formObject->getVar('id_form')];
        }
        $revisionSQL = "INSERT INTO ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')."_revisions")." (`".implode("`, `", $columnList)."`) SELECT original.* FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle'))." as original WHERE original.entry_id=$entry_to_return";
        if($forceUpdate) {
            $revisionRes = $xoopsDB->queryF($revisionSQL);
        } else {
            $revisionRes = $xoopsDB->query($revisionSQL);
        }
        if(!$revisionRes) {
            exit("Error: could not update revision information for entry $entry_to_return in form ".$formObject->getVar('form_handle').".  This is the query that failed:<br>$revisionSQL<br>Reported MySQL error (if any - if nothing, then query might have been attempted on a non POST submission, since no MySQL error is reported): ".$xoopsDB->error());
        }
    }
}

/**
 * Retrieves the current revision data for specified form entries
 *
 * @param mixed $fidOrObject The form ID or form object
 * @param array $entryIds An array of entry ids or a single id
 * @return array Array keyed by entry ID, with the value of the most recent revision ID for that entry, or false if revisions are not enabled or an error occurs
 */
function formulize_getCurrentRevisions($fidOrObject, $entryIds) {
    $form_handler = xoops_getmodulehandler('forms','formulize');
    if(!is_object($fidOrObject) AND is_numeric($fidOrObject)) {
        $formObject = $form_handler->get($fidOrObject);
    } else {
        $formObject = $fidOrObject;
    }
    if(!is_array($entryIds)) {
        $entryIds = array(intval($entryIds));
    }
		$entryIds = array_filter($entryIds, 'is_numeric');
    if(is_object($formObject) AND $formObject->getVar('store_revisions') AND count($entryIds) > 0 AND $form_handler->revisionsTableExists($formObject->getVar('id_form'))) {
        global $xoopsDB;
        $sql = "SELECT max(revision_id) as rev_id, entry_id FROM ".$xoopsDB->prefix("formulize_".$formObject->getVar('form_handle')."_revisions")." WHERE entry_id IN (".implode(",",$entryIds).")";
        if($res = $xoopsDB->query($sql)) {
            $results = array();
            while($array = $xoopsDB->fetchArray($res)) {
                $results[$array['entry_id']] = $array['rev_id'];
            }
            return $results;
        }
    }
    return false;
}

/**
 * Check if the value from an = condition can be saved in the element, when conditions are assigning their values to new entries.
 * A condition on a date element can name a whole year or month, ie: date = 2026, which is a range of days, not a date that can be written to an entry.
 *
 * @param object $elementObject - The element the condition is on
 * @param mixed $value - The condition's value, from prepareLiteralTextForDB
 * @return bool True if the value can be saved in the element
 */
function formulize_conditionValueCanBeSaved($elementObject, $value) {
	if(elementTypeIsOrExtends($elementObject, 'date') AND $value !== '' AND $value !== null) {
		return formulize_termIsADate($value);
	}
	return true;
}

/**
 * Extracts filter values from subform conditions for a specific entry. Reads
 * filter conditions, and returns the appropriate filter values that should be
 * used to enforce values in newly created entries. Used for example with subform
 * filters when creating new elements, and fundamental filters on lists of entries
 *
 * @param array $subformConditions - The conditions array, usually from subform elements but could be elsewhere
 * @param string|null $curlyBracketEntryid - Optional. The curly bracket entry ID to use when resolving { } terms
 * @return array The extracted filter values, keyed by form ID then element handle, with the value to filter on.
 */
function getFilterValuesForEntry($subformConditions, $curlyBracketEntryid=null) {
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    $filterValues = array();
		if(is_array($subformConditions) AND isset($subformConditions[1])) {
			foreach($subformConditions[1] as $i=>$thisOp) {
					if($thisOp == "=" AND $subformConditions[3][$i] != "oom") {
							if($conditionElementObject = $element_handler->get($subformConditions[0][$i])) {
									$subformConditionElementHandle = convertElementIdsToElementHandles(array($subformConditions[0][$i]));
									$subformConditionElementHandle = $subformConditionElementHandle[0];
									// check first for URL matches
									$conditionElementFid = $conditionElementObject->getVar('id_form');
									if(substr($subformConditions[2][$i],0,1) == "{" AND substr($subformConditions[2][$i],-1)=="}") {
											$curlyBracketTerm = substr($subformConditions[2][$i],1,-1);
											if(isset($_GET[$curlyBracketTerm]) AND ($_GET[$curlyBracketTerm] OR $_GET[$curlyBracketTerm] === 0)) {
													$filterValues[$conditionElementFid][$subformConditionElementHandle] = strip_tags(htmlspecialchars($_GET[$curlyBracketTerm], ENT_QUOTES));
													continue;
											}
									}
									// if $subformConditions[0][$i] (left side) is linked to form X
									// and $subformConditions[2][$i] is a { } reference to an element in form X
									// then we just want to use $curlyBracketEntryid as the value
									$conditionElementEleValue = $conditionElementObject->getVar('ele_value');
									if($conditionElementObject->isLinked AND (!isset($conditionElementEleValue['snapshot']) OR !$conditionElementEleValue['snapshot']) AND substr($subformConditions[2][$i],0,1) == "{" AND substr($subformConditions[2][$i],-1)=="}" AND $curlyBracketEntryid) {
											$ele_value = $conditionElementObject->getVar('ele_value');
											$linkProperties = formulize_linkedSourceParts($ele_value[2]);
											$sourceFid = $linkProperties[0];
											if($dynamicElement = $element_handler->get($curlyBracketTerm)) {
													if($dynamicElement->getVar('id_form') == $sourceFid) {
															$filterValues[$conditionElementFid][$subformConditionElementHandle] = $curlyBracketEntryid;
															continue;
													}
											}
									}
									if(!isset($filterValues[$conditionElementFid][$subformConditions[0][$i]])) {
											$conditionValue = prepareLiteralTextForDB($conditionElementObject, $subformConditions[2][$i], $curlyBracketEntryid);
											if(formulize_conditionValueCanBeSaved($conditionElementObject, $conditionValue)) {
												$filterValues[$conditionElementFid][$subformConditionElementHandle] = $conditionValue;
											}
									}
							}
					}
			}
		}
    return $filterValues;
}

/**
 * Determines whether a specific function is enabled in the system.
 *
 * @param string $func The function name to check
 * @return bool True if the function is enabled, false otherwise
 *
 * Thanks to Bishop. https://stackoverflow.com/questions/21581560/php-how-to-know-if-server-allows-shell-exec
 */
function isEnabled($func) {
	return is_callable($func) && false === stripos(ini_get('disable_functions'), $func);
}

/**
 * Validates PHP code for syntax errors.
 *
 * @param string $theCode The PHP code to validate
 * @return string An empty string if no errors, or details about the error found
 */
function formulize_validatePHPCode($theCode) {
    if (isEnabled('shell_exec') AND $theCode = trim($theCode)) {
        $tmpfname = tempnam(XOOPS_ROOT_PATH.'/cache', 'FZ');
        file_put_contents($tmpfname, trim($theCode));
        $output = shell_exec('php -l "'.$tmpfname.'" 2>&1');
       	unlink($tmpfname);
        if (false !== strpos($output, "PHP Parse error")) {
            // remove the second line because detail about the error is on the first line
            $output = str_replace("\nErrors parsing {$tmpfname}\n", "", $output);
            return str_replace("PHP Parse error:  s", "S", str_replace(" in $tmpfname", "", $output));
        }
    }
    return '';
}


/**
 * Creates SQL for use in special queries for linked element source values
 * t1 is the table where the values are being gathered from
 * t2 is the entry_owner_groups table
 *
 * @param int $sourceFid - The Form ID of the form that is the source of values
 * @param string $groupSelections - A comma separated set of group ids that should be used to limit the values retrieved. Can include 'all' in which case all groups are used (or all the user's groups are used if the useOnlyUsersGroups parameter is true). 'none' means no groups, so no values. An empty string means there is no limit.
 * @param bool $useOnlyUsersGroups - A flag to indicate whether groups should be used only if the active user is a member of them.
 * @param bool $userMustBeInAllGroups - A flag to indicate if the user must be in all specified groups for values to be included
 * @param bool $useOnlyUsersEntries - A flag to indicate whether we should only use the user's own entries (created by them)
 * @return string The prepared group filter. Return SQL ready for use in special queries for linked element source values
 */
function prepareLinkedElementGroupFilter($sourceFid, $groupSelections, $useOnlyUsersGroups, $userMustBeInAllGroups, $useOnlyUsersEntries) {

    global $regcode, $xoopsUser, $xoopsDB;
    // determine the groups that we're dealing with...
    if($regcode) { // if we're dealing with a registration code, determine group membership based on the code
        $reggroupsq = q("SELECT reg_codes_groups FROM " . XOOPS_DB_PREFIX . "_reg_codes WHERE reg_codes_code=\"$regcode\"");
        $groups = explode("&8(%$", $reggroupsq[0]['reg_codes_groups']);
        if($groups[0] === "") { unset($groups); } // if a code has no groups associated with it, then kill the null value that will be in position 0 in the groups array.
        $groups[] = XOOPS_GROUP_USERS;
        $groups[] = XOOPS_GROUP_ANONYMOUS;
    } else {
        $groups = $xoopsUser ? $xoopsUser->getGroups() : array(0=>XOOPS_GROUP_ANONYMOUS);
    }

    $pgroups = array();
    if($groupSelections) {
        $scopegroups = array_diff(explode(",",$groupSelections), array("none"));
        if(!in_array("all", $scopegroups)) {
            if($useOnlyUsersGroups) { // limit by user's groups
                foreach($groups as $gid) { // want to loop so we can get rid of reg users group simply
                    if($gid == XOOPS_GROUP_USERS) { continue; }
                    if(in_array($gid, $scopegroups)) {
                        $pgroups[] = $gid;
                    }
                }
            } else { // just use scopegroups
                $pgroups = $scopegroups;
            }
        } else {
            if($useOnlyUsersGroups) { // all groups selected, but limiting by user's groups is turned on
                foreach($groups as $gid) { // want to loop so we can get rid of reg users group simply
                    if($gid == XOOPS_GROUP_USERS) { continue; }
                    $pgroups[] = $gid;
                }
            } else { // all groups should be used
                unset($pgroups);
                $allgroupsq = q("SELECT groupid FROM " . $xoopsDB->prefix("groups"));
                foreach($allgroupsq as $thisgid) {
                    $pgroups[] = $thisgid['groupid'];
                }
            }
        }
    }

    $pgroups = array_unique($pgroups); // remove duplicate groups from the list

    if($useOnlyUsersEntries) {
        $pgroupsfilter = " t1.creation_uid = ".($xoopsUser ? $xoopsUser->getVar('uid') : 0);
    } elseif($userMustBeInAllGroups AND count((array) $pgroups) > 0) {  // means we must match all the current user's groups with the entry's groups, so we setup a series of exists clauses
        $pgroupsfilter = " (";
        $start = true;
        foreach($pgroups as $thisPgroup) {
            if(!$start) { $pgroupsfilter .= " AND "; }
            $pgroupsfilter .= "EXISTS(SELECT 1 FROM ".$xoopsDB->prefix("formulize_entry_owner_groups")." AS t3 WHERE t3.groupid=$thisPgroup AND t3.fid=$sourceFid AND t3.entry_id=t1.entry_id)";
            $start = false;
        }
        $pgroupsfilter .= ")";
    } elseif(count((array) $pgroups) > 0) {
        $pgroupsfilter = " t2.groupid IN (".formulize_db_escape(implode(",",$pgroups)).") AND t2.fid=$sourceFid";
    } elseif($groupSelections AND !in_array("all", $scopegroups) AND count((array) $pgroups)==0) {
        $pgroupsfilter = 'FALSE';
    } else {
        $pgroupsfilter = "";
    }
    return $pgroupsfilter;
}

/**
 * Creates safety net SQL for linked elements to ensure that current selections are not lost
 * Setup an OR condition as an alternative to the filter we've determined, just in case the selected value is outside what the filter returns
 * t1 is the form we're gathering entries from
 *
 * @param array $sourceEntryIds The source entry IDs
 * @return array The prepared safety net clause
 */
function prepareLinkedElementSafetyNets($sourceEntryIds) {
    if(count((array) $sourceEntryIds)>0 AND $sourceEntryIds[0]) {
        $sourceEntrySafetyNetStart = "( ";
        $sourceEntrySafetyNetEnd = " ) OR t1.entry_id IN (".implode(",",$sourceEntryIds).") ";
    } else {
        $sourceEntrySafetyNetStart = "";
        $sourceEntrySafetyNetEnd = "";
    }
    return array($sourceEntrySafetyNetStart, $sourceEntrySafetyNetEnd);
}

/**
 * Creates an extra SQL clause for linked elements with group filtering.
 * t1 is the form we're gathering entries from
 *
 * @param string $pgroupsfilter - The group filter as prepared by prepareLinkedElementGroupFilter
 * @param string $parentFormFrom - The parent form from clause
 * @param string $sourceEntrySafetyNetStart - The start of a safety net bit of SQL necessary if we're preserving source entries. The rest is added later as the SQL is built elsewhere.
 * @return string The prepared SQL
 */
function prepareLinkedElementExtraClause($pgroupsfilter, $parentFormFrom, $sourceEntrySafetyNetStart) {
    $extra_clause = "";
    if ($pgroupsfilter) {
        if(strstr($pgroupsfilter,"t2")) {
            global $xoopsDB;
            $extra_clause = " INNER JOIN ".$xoopsDB->prefix("formulize_entry_owner_groups")." AS t2 ON t1.entry_id = t2.entry_id ";
        }
        $extra_clause .= " $parentFormFrom WHERE $sourceEntrySafetyNetStart $pgroupsfilter ";
    } else {
        $extra_clause = " $parentFormFrom WHERE $sourceEntrySafetyNetStart t1.entry_id>0 ";
    }
    return $extra_clause;
}

/**
 * A list's conditions, without the ones that read the entry being edited, for working out its options where there is
 * no entry, as in a list of entries' filters. A { } term that names an element, or {ID}, gets its value from the entry,
 * so it is taken out, and the options are the ones any entry could have. {USER}, {USER_ID}, {USERID}, {BLANK} and
 * {TODAY} need no entry, so they stay, as does a { } term the request supplies. These are the keywords that
 * buildConditionsFilterSQL() understands, and it leaves out any other { } term that isn't an element of the form.
 *
 * @param array $conditions A standard conditions array
 * @return array The conditions that can be applied, and whether any that read the entry were taken out
 */
function formulize_conditionsWithoutEntryReferences($conditions) {
    if(!is_array($conditions) OR !isset($conditions[2]) OR !is_array($conditions[2])) {
        return array($conditions, false);
    }
    $readsEntry = false;
    $removed = false;
    foreach($conditions[2] as $i=>$term) {
        if(!is_string($term) OR substr($term, 0, 1) != "{" OR substr($term, -1) != "}") {
            continue;
        }
        $name = substr($term, 1, -1);
        if(isset($_GET[$name]) OR isset($_POST[$name])
            OR in_array($name, array('USER', 'USER_ID', 'USERID', 'BLANK'), true)
            OR strstr($term, '{TODAY')) {
            continue;
        }
        if($name === 'ID' OR _getElementObject($name) !== false) {
            $readsEntry = true;
        }
        unset($conditions[0][$i], $conditions[1][$i], $conditions[2][$i], $conditions[3][$i]);
        $removed = true;
    }
    if($removed) {
        // other code expects the lists to be numbered from zero with no gaps
        for($i = 0; $i < 4; $i++) {
            $conditions[$i] = isset($conditions[$i]) ? array_values((array) $conditions[$i]) : array();
        }
    }
    return array($conditions, $readsEntry);
}

/**
 * The values in the page's address that a list's conditions use, ie: Cairo for {place} in a page opened with
 * place=Cairo. The Search box asks for its values in a request of its own, whose address doesn't have them, so the
 * page passes these on, and the values it gets follow the same conditions as the ones the page drew.
 *
 * @param object|false $elementObject The element whose options the conditions limit
 * @return array The values, keyed by the names in the conditions
 */
function formulize_addressValuesForFilterOptions($elementObject) {
    include_once XOOPS_ROOT_PATH . "/modules/formulize/class/selectElement.php"; // the ELE_VALUE_SELECT_ constants
    $values = array();
    if(!$elementObject) {
        return $values;
    }
    $ele_value = $elementObject->getVar('ele_value');
    // linked checkboxes keep their conditions under the same key as linked lists do
    foreach(array(ELE_VALUE_SELECT_LINK_FILTERS, ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER) as $key) {
        if(!isset($ele_value[$key][2]) OR !is_array($ele_value[$key][2])) {
            continue;
        }
        foreach($ele_value[$key][2] as $term) {
            if(is_string($term) AND substr($term, 0, 1) == "{" AND substr($term, -1) == "}") {
                $name = substr($term, 1, -1);
                if(isset($_GET[$name]) AND is_string($_GET[$name])) {
                    $values[$name] = $_GET[$name];
                }
            }
        }
    }
    return $values;
}

/**
 * The options a list's "limit by another element" setting allows: the values picked in that other element, in the
 * entry its conditions find. For a linked list they are entry ids in the source form, and for a user list they are
 * user ids, if the other element is a user list too.
 *
 * When the conditions find one entry, its values are the limit. When they find none, or several, a linked list offers
 * nothing, and a user list is not limited. That is what forms have always done.
 *
 * With no entry, as in a list of entries' filters, conditions that read the entry are left out (see
 * formulize_conditionsWithoutEntryReferences()). If that leaves conditions that find several entries, each one is
 * an entry some form would have found, so the limit is all their values together.
 *
 * @param array $ele_value The list's settings
 * @param int|string|false $entry_id The entry the list is shown in, or 'new', or false where there is no entry
 * @param int $owner The user {USER} in the conditions is compared with: the entry's owner, or the current user
 * @param object $formObject The form the list belongs to, which { } terms in the conditions refer to
 * @param bool $userList Optional. True for a user list.
 * @return array|false The entry ids or user ids the options are limited to, or false if there is no limit
 */
function formulize_optionsLimitByElementValues($ele_value, $entry_id, $owner, $formObject, $userList=false) {
    include_once XOOPS_ROOT_PATH . "/modules/formulize/class/selectElement.php"; // the ELE_VALUE_SELECT_ constants
    if(!isset($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT]) OR !is_numeric($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT]) OR !$ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT]) {
        return false;
    }
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    if(!$limitElementObject = $element_handler->get(intval($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENT]))) {
        return false;
    }
    if($userList) {
        // only another user list holds users to limit this one to
        $limitEleValue = $limitElementObject->getVar('ele_value');
        if(!isset($limitEleValue[ELE_VALUE_SELECT_OPTIONS]) OR !is_array($limitEleValue[ELE_VALUE_SELECT_OPTIONS]) OR !strstr(implode('', array_keys($limitEleValue[ELE_VALUE_SELECT_OPTIONS])), "NAMES}")) {
            return false;
        }
    }
    $limitHandle = $limitElementObject->getVar('ele_handle');
    $limitValues = array();
    if(!$userList AND $entry_id !== false AND isset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entry_id][$limitHandle])) {
        // the value that has just been picked in the other element, on this page
        $limitValues[] = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat'][$entry_id][$limitHandle];
    } else {
        $conditions = isset($ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER]) ? $ele_value[ELE_VALUE_SELECT_LINK_LIMITBYELEMENTFILTER] : array();
        $readsEntry = false;
        if($entry_id === false) {
            list($conditions, $readsEntry) = formulize_conditionsWithoutEntryReferences($conditions);
            $entry_id = 'new';
        }
        list($limitFilter, $limitFilter_oom, $limitFilter_parentFormFrom) = buildConditionsFilterSQL($conditions, $limitElementObject->getVar('id_form'), $entry_id, $owner, $formObject, "olf");
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        $limitFormObject = $form_handler->get($limitElementObject->getVar('id_form'));
        global $xoopsDB;
        $sql = "SELECT olf.`$limitHandle` FROM ".$xoopsDB->prefix('formulize_'.$limitFormObject->getVar('form_handle'))." as olf $limitFilter_parentFormFrom WHERE 1 $limitFilter $limitFilter_oom";
        $rows = array();
        if($res = $xoopsDB->query($sql)) {
            while($row = $xoopsDB->fetchRow($res)) {
                $rows[] = $row[0];
            }
        }
        if(count($rows) == 1 OR ($readsEntry AND count($rows) > 1)) {
            $limitValues = $rows;
        } elseif($userList) {
            return false;
        } else {
            $limitValues = array('');
        }
    }
    $limit = array();
    foreach($limitValues as $limitValue) {
        $ids = $userList ? explode("*=+*:", trim((string) $limitValue, "*=+*:")) : convertEntryIdsFromDBToArray((string) $limitValue);
        foreach($ids as $id) {
            $limit[] = intval($id);
        }
    }
    return array_values(array_unique($limit));
}

/**
 * The users a user list offers, from the groups it is set to draw on.
 *
 * @param array $ele_value The list's settings
 * @param string $nametype 'uname' or 'name', the name to show for each user
 * @param array $declaredUsersGroups The groups the list is for: the owner's groups for a saved entry, otherwise the current user's
 * @return array The users' names, keyed by user id
 */
function formulize_userListNames($ele_value, $nametype, $declaredUsersGroups) {
    include_once XOOPS_ROOT_PATH . "/modules/formulize/class/selectElement.php"; // the ELE_VALUE_SELECT_ constants
    $groups = $declaredUsersGroups;
    if($ele_value[ELE_VALUE_SELECT_LINK_LIMITGROUPS]) {
        $scopegroups = array_diff(explode(",", $ele_value[ELE_VALUE_SELECT_LINK_LIMITGROUPS]), array("none"));
        if(!$scopegroups) {
            return array(); // no groups, so nobody
        }
        if(!in_array("all", $scopegroups)) {
            $groups = $scopegroups;
        } elseif(!$ele_value[ELE_VALUE_SELECT_LINK_USERSGROUPS]) {
            // all groups really means all of them, unless the list is limited to the user's own groups, which $groups already is
            global $xoopsDB;
            $groups = array();
            foreach(q("SELECT groupid FROM " . $xoopsDB->prefix("groups")) as $thisgid) {
                $groups[] = $thisgid['groupid'];
            }
        }
    }
    return gatherNames($groups, $nametype, $ele_value[ELE_VALUE_SELECT_LINK_ALLGROUPS], $ele_value[ELE_VALUE_SELECT_LINK_FILTERS], $ele_value[ELE_VALUE_SELECT_LINK_USERSGROUPS], $declaredUsersGroups);
}

/**
 * Processes dynamic filter terms and converts them to usable filter criteria.
 * Takes a filter term passed in, and converts it to the actual value from GET or POST
 *
 * @param string $term The filter term to convert
 * @return string The converted filter term
 */
function convertDynamicFilterTerms($term, &$resolvedFromHandle = null) {

    // check for starting and ending ! ! and put them back at the end if necessary
    $needPreserveHiddenMarkers = false;
    if(substr($term, 0, 1) == "!" AND substr($term, -1) == "!") {
        $needPreserveHiddenMarkers = true;
        $term = substr($term, 1, -1);
    }

		$operatorToPutBack = extractOperatorFromString($term);
    $valueToCheck = str_replace($operatorToPutBack, '', $term);

    if(substr($valueToCheck, 0, 1) == "{" AND substr($valueToCheck, -1) == "}") {
        $searchgetkey = substr($valueToCheck, 1, -1);
        if(isset($_POST[$searchgetkey]) OR isset($_GET[$searchgetkey])) {
            $term = isset($_POST[$searchgetkey]) ? convertStringToUseSpecialCharsToMatchDB(strip_tags(trim($_POST[$searchgetkey]))) : "";
            $term = ($term==="" AND isset($_GET[$searchgetkey])) ? convertStringToUseSpecialCharsToMatchDB(strip_tags(trim($_GET[$searchgetkey]))) : $term;
            if($term==="") {
                $term = "";
            }
            $term = $operatorToPutBack.$term;
            // record which column this value came from. A reference to another column's search box is written as {search_handle},
            // so strip the prefix the list UI uses for its search inputs and report the element handle itself. The extraction layer
            // uses this to figure out which of a linked element's alternate columns a numeric search term is a foreign key for.
            $resolvedFromHandle = (substr($searchgetkey, 0, 7) == "search_") ? substr($searchgetkey, 7) : $searchgetkey;
            $resolvedFromHandle = preg_replace('/[^A-Za-z0-9_]/', '', $resolvedFromHandle); // the key came from whatever the user typed, and it travels inside a filter string that is split on /**/ and ][
        }
    }

    if($needPreserveHiddenMarkers) {
        $term = '!'.$term.'!';
    }
    return $term;
}

/**
 * Does the inside of a { } search term name an element, rather than a $_POST/$_GET key?
 *
 * A term like {attendance_buyers} that names a real element is a reference to that column in the query, which cannot be
 * resolved until the SQL is being built and the table aliases are known. Callers use this to tell such a term apart from
 * a $_POST/$_GET reference that came up empty, which is discarded instead. Note that request values are always checked
 * first (see convertDynamicFilterTerms) so a request key always takes precedence over a column of the same name.
 *
 * @param string $handle The text from between the braces
 * @return bool True when the text names an element
 */
function formulize_searchTermIsColumnReference($handle) {
    $handle = FormulizeObject::sanitize_handle_name($handle); // handles are sanitized when elements are created, so this cannot alter a real one
    if($handle === "") {
        return false;
    }
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    return is_object($element_handler->get($handle));
}

/**
 * Take what users have typed into a search box, and standardize it into an array of classic search terms.
 * Users can type all kinds of things, including "between date1 and date2" and also "X OR Y" etc
 * They can also separate multiple terms with // such as "apples//oranges" which means apples and oranges (which would only match a multi value field)
 * But if they type "ORapples//ORoranges" then that means the same as "apples OR oranges"
 * We take all that stuff and turn it into an array of search terms that can then be parsed into a filter for a getData query, or whatever else we might need
 *
 * @param string $searchString The string we are parsing
 * @param mixed $elementIdentifier An element object, id number, or handle. Represents the element that this search string is searching against.
 * @param string $resolvedFromHandle Set by reference to the handle of the column a {reference} pulled this value out of, when the string was one
 * @return array $searchArray An array of all search terms deduced from the string, even if only one.
 */
function standardizeUserTypedSearchTerms($searchString, $elementIdentifier, &$resolvedFromHandle = null) {

	// A box holding nothing but whitespace means nothing was typed, whatever kind of element it belongs to, so it becomes
	// empty here and is then discarded by splitUpSearchStringIntoSearchTerms below, the same as a box left blank. Without
	// this the term survives as a search for a literal space, and with the default LIKE operator that builds "LIKE '%%'",
	// which matches every entry - so a stray space in a search box would silently switch the filter off.
	//
	// This deliberately does NOT strip the space around a term that has other characters in it. Whether that space matters
	// depends on the element: a leading space is a legitimate way to search a text box for " Smith" without also matching
	// "Blacksmith", while on a date or a number it can only be a typo. That call belongs to the element handler's
	// prepareLiteralTextForDB(), which knows the type, and not to this function, which handles every type the same way.
	if (trim($searchString) === "") {
		$searchString = "";
	}
	$searchString = parseBetweenDatesSyntaxInSearchStrings($searchString);
	$searchString = formulize_timeRangeAcrossMidnight($searchString, $elementIdentifier);
	$searchString = convertDynamicFilterTerms($searchString, $resolvedFromHandle);
	return splitUpSearchStringIntoSearchTerms($searchString, $elementIdentifier);
}

/**
 * Take a search string and turn it into an array of constituent search terms by splitting on // and OR and AND
 *
 * @param string $searchString The string we are parsing
 * @param mixed $elementIdentifier An element object, id number, or handle. Represents the element that this search string is searching against.
 * @return array An array of the constituent search terms found in the string, even if only one
 */
function splitUpSearchStringIntoSearchTerms($searchString, $elementIdentifier) {

	$ele_uitext = array();
	if($elementObject = _getElementObject($elementIdentifier)) {
		$ele_uitext = $elementObject->getVar('ele_uitext');
	}

	if($searchString === "") { return array(); }
	$searchArray = array();
	$intermediateArray = explode("//", trim($searchString, "//")); // ignore trailing // because that will just cause an unnecessary blank search
	foreach($intermediateArray as $one_search) {
		// if $one_search contains both OR and AND, just add it as-is; we don't support this kind of nesting
		if (strpos($one_search, " OR ") !== FALSE AND strpos($one_search, " AND ") !== FALSE) {
			$searchArray[] = formulize_swapDBText($one_search, $ele_uitext);

		// split on OR and add all split results, prepended with OR. The colon form is used deliberately here rather than the bare
		// "OR" prefix a person might type: this is the OR group syntax being constructed programmatically, so there's no reason to
		// leave it to the all-caps-is-a-literal-search heuristic that bare OR relies on to tell a real word from an OR group -
		// an all-capitals term like "USA OR CANADA" has to keep meaning an OR search regardless of casing.
		}	else if (strpos($one_search, " OR ") !== FALSE) {
			foreach(explode(" OR ", $one_search) as $or_term) {
					$searchArray[] = "OR:" . formulize_swapDBText($or_term, $ele_uitext);
			}

		// split on AND and add all split results
		} else if (strpos($one_search, " AND ") !== FALSE) {
			foreach(explode(" AND ", $one_search) as $and_term) {
				$searchArray[] = formulize_swapDBText($and_term, $ele_uitext);
			}

		// otherwise just add to the array
		}	else {
			$searchArray[] = formulize_swapDBText($one_search, $ele_uitext);;
		}
	}
	return $searchArray;
}


/**
 * Reduce a month name to a form that can be compared regardless of how it was typed or stored.
 *
 * The language files hold names as HTML entities (F&eacute;vrier), and people type accents inconsistently or not at all,
 * so both sides of the comparison go through here: entities decoded, lowercased, accents removed, any trailing dot dropped.
 *
 * @param string $name A month name, typed by a user or read out of a language file
 * @return string The name in comparable form
 */
function formulize_normalizeMonthNameForSearch($name) {
	$name = html_entity_decode((string) $name, ENT_QUOTES, 'UTF-8');
	$name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
	// Both cases are listed, because without mbstring the lowercasing above only reaches ASCII, so an accented capital
	// would survive it. Doing the folding here rather than relying on iconv//TRANSLIT keeps this independent of locale.
	$name = strtr($name, array(
		'à'=>'a', 'â'=>'a', 'ä'=>'a', 'ç'=>'c', 'é'=>'e', 'è'=>'e', 'ê'=>'e', 'ë'=>'e',
		'î'=>'i', 'ï'=>'i', 'ô'=>'o', 'ö'=>'o', 'ù'=>'u', 'û'=>'u', 'ü'=>'u',
		'À'=>'a', 'Â'=>'a', 'Ä'=>'a', 'Ç'=>'c', 'É'=>'e', 'È'=>'e', 'Ê'=>'e', 'Ë'=>'e',
		'Î'=>'i', 'Ï'=>'i', 'Ô'=>'o', 'Ö'=>'o', 'Ù'=>'u', 'Û'=>'u', 'Ü'=>'u',
	));
	return rtrim(trim(strtolower($name)), '.');
}

/**
 * The month names a search will recognise, as a normalized name/abbreviation => month number map.
 *
 * Sourced from this module's own language constants, _formulize_CAL_MONTH_01.._12 and _formulize_CAL_MONTH_01_3ABRV.._12_3ABRV
 * - the same full-name constants calendardisplay.php already uses to build the calendar screen's month list. A language gets
 * month name search for free the moment its modules/formulize/language/<lang>/main.php defines them; a language whose file
 * does not define them yet simply is not recognised here until someone adds them, the same as any other untranslated string.
 *
 * This deliberately does NOT read the core _CAL_* calendar library constants, which exist for a different, older library and
 * are not reliably in sync with these ones across every language file - language/french/calendar.php, for one, mislabels
 * _CAL_JUN and _CAL_JUL as the wrong months entirely.
 *
 * English is hardcoded here and always accepted on top of whatever language this request loaded, since people mix languages
 * when typing and it costs nothing. It has to be hardcoded rather than read the same way: PHP only ever has one language's
 * set of these constants defined per request - whichever the site loaded - so there is no way to also read English's values
 * on demand once a different language is active.
 *
 * Not cached, deliberately: the constants this reads never change within a real request (PHP cannot redefine one), so
 * recomputing costs nothing there, and it means this always reflects whichever constants are actually defined right now.
 *
 * @return array Normalized month name/abbreviation => month number (1-12)
 */
function formulize_monthNamesForSearch() {

	$english = array('january','february','march','april','may','june','july','august','september','october','november','december');
	$lookup = array();
	foreach ($english as $index => $name) {
		$lookup[$name] = $index + 1;
	}

	// whatever language this request actually loaded, on top of English. A no-op when the site is already running in English.
	// _4ABRV exists only for a month whose 3 letter form collides with another month in that language (French Juillet, which
	// would otherwise share "jui" with Juin) - most months and most languages only ever define the plain and _3ABRV constants.
	for ($month = 1; $month <= 12; $month++) {
		$suffix = sprintf('%02d', $month);
		foreach (array('_formulize_CAL_MONTH_' . $suffix, '_formulize_CAL_MONTH_' . $suffix . '_3ABRV', '_formulize_CAL_MONTH_' . $suffix . '_4ABRV') as $constantName) {
			if (defined($constantName)) {
				$normalized = formulize_normalizeMonthNameForSearch(constant($constantName));
				if ($normalized !== '') {
					$lookup[$normalized] = $month;
				}
			}
		}
	}

	return $lookup;
}

/**
 * The first and last day of a given month.
 *
 * @param int $year Four digit year
 * @param int $month Month number, 1-12
 * @return array start and end, both as YYYY-MM-DD
 */
function formulize_datePeriodForMonth($year, $month) {
	return array(
		'start' => sprintf('%04d-%02d-01', $year, $month),
		'end'   => sprintf('%04d-%02d-%02d', $year, $month, (int) date('t', mktime(0, 0, 0, $month, 1, $year))),
	);
}

/**
 * Work out whether a date search names a whole month or a whole year rather than one particular day.
 *
 * Dates typed into a search box are run through strtotime, which always produces a single day: "2026-10" becomes the 1st
 * and "October" becomes today's date in October, neither of which is what anyone meant. This spots the terms that describe
 * a period, so the search can be turned into a range instead. Anything more specific returns false and is left alone.
 *
 * Recognised: 2026, 2026-10, 2026-1, and a month by name with an optional year - October, Oct, Octobre 2026, oct. 2026.
 *
 * @param string $value The search term, with any operator already removed
 * @return array|false start and end as YYYY-MM-DD, or false when the term is not a whole month or year
 */
function formulize_parseDatePeriodSearchTerm($value) {

	if (!is_string($value)) {
		return false;
	}
	$value = trim($value);
	if ($value === '') {
		return false;
	}

	// a whole year, or a year and a month
	if (preg_match('/^(\d{4})(?:-(\d{1,2}))?$/', $value, $matches)) {
		$year = (int) $matches[1];
		if (!isset($matches[2]) OR $matches[2] === '') {
			return array('start' => sprintf('%04d-01-01', $year), 'end' => sprintf('%04d-12-31', $year));
		}
		$month = (int) $matches[2];
		return ($month >= 1 AND $month <= 12) ? formulize_datePeriodForMonth($year, $month) : false;
	}

	// a month by name, with or without a year. The letter class has to be unicode aware for names like Février.
	if (preg_match('/^(\p{L}{3,10})\.?(?:\s*,?\s*(\d{4}))?$/u', $value, $matches)) {
		$months = formulize_monthNamesForSearch();
		$name = formulize_normalizeMonthNameForSearch($matches[1]);
		if (!empty($months[$name])) {
			// No year typed means "this year" - in the searching user's own timezone, the same adjustment {TODAY} makes,
			// so a user well ahead of or behind the server does not get December mapped to the wrong year around midnight.
			$year = (isset($matches[2]) AND $matches[2] !== '') ? (int) $matches[2] : (int) date('Y', time() + formulize_getUserUTCOffsetSecs());
			return formulize_datePeriodForMonth($year, $months[$name]);
		}
	}

	return false;
}

/**
 * Get a date value as YYYY-MM-DD, from the format a dataset shows dates in (_SHORTDATESTRING), or from YYYY-MM-DD with or without a time
 * Used when conditions are checked against a dataset, so dates are compared the same way the database compares them, whatever the date format is
 *
 * @param mixed $value The date value
 * @param string|null $format Optional. The date format to read the value in, if it isn't YYYY-MM-DD. Defaults to the site's format, _SHORTDATESTRING.
 * @return mixed The date as YYYY-MM-DD, or the value unchanged if it isn't a date in either format, ie: blank, or a search term like 2026
 */
function formulize_dateValueAsISO($value, $format = null) {
	if(!is_string($value) OR trim($value) === '') {
		return $value;
	}
	$value = trim($value);
	if(preg_match('/^(\d{4}-\d{2}-\d{2})( |T|$)/', $value, $matches)) {
		return $matches[1];
	}
	$date = DateTime::createFromFormat('!'.($format === null ? _SHORTDATESTRING : $format), $value);
	$errors = DateTime::getLastErrors();
	if($date AND (!$errors OR ($errors['warning_count'] == 0 AND $errors['error_count'] == 0))) {
		return $date->format('Y-m-d');
	}
	return $value;
}

/**
 * Get a time value as HH:MM:SS, from the formats a dataset shows times in (_12HTIMEFORMAT and _24HTIMEFORMAT), or from HH:MM with or without seconds
 * Used when conditions are checked against a dataset, so times are compared the same way the database compares them, whatever the time formats are.
 * Derived values can use it too, to work out the time between two times, since a time shown in a custom format may not be something strtotime can read.
 *
 * @param mixed $value The time value
 * @param array|string|null $formats Optional. The PHP date() formats to read the value in, in the order to try them, if it isn't HH:MM. Defaults to the site's 12-hour format, then its 24-hour format.
 * @return mixed The time as HH:MM:SS, or the value unchanged if it isn't a time in any of the formats, ie: blank, or part of a time in a search
 */
function formulize_timeValueAsISO($value, $formats = null) {
	if(!is_string($value) OR trim($value) === '') {
		return $value;
	}
	$value = trim($value);
	if(preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $value, $matches) AND $matches[1] < 24 AND $matches[2] < 60 AND (!isset($matches[3]) OR $matches[3] < 60)) {
		return sprintf('%02d:%02d:%02d', $matches[1], $matches[2], isset($matches[3]) ? $matches[3] : 0);
	}
	$formats = $formats === null ? array(_12HTIMEFORMAT, _24HTIMEFORMAT) : (array) $formats;
	foreach($formats as $format) {
		$time = DateTime::createFromFormat('!'.$format, $value);
		$errors = DateTime::getLastErrors();
		if($time AND (!$errors OR ($errors['warning_count'] == 0 AND $errors['error_count'] == 0))) {
			return $time->format('H:i:s');
		}
	}
	return $value;
}

/**
 * Check if a term is a time, the way the database stores times, HH:MM with or without seconds, ie: 9:00 or 13:30:00
 * A time can only be compared with one of these. MariaDB reads anything else as midnight, so time > bread would find every time,
 * and time = bread the times at midnight. See formulize_dateComparedWithTermThatIsNotADate, which decides those instead.
 *
 * @param mixed $term The term, as prepareLiteralTextForDB() made it
 * @return bool True if the term is a time
 */
function formulize_termIsATime($term) {
	if(is_array($term)) {
		return false;
	}
	$time = formulize_timeValueAsISO((string) $term, array());
	return is_string($time) AND preg_match('/^\d{2}:\d{2}:\d{2}$/', $time) === 1;
}

/**
 * Work out the time {NOW} stands for, give or take some minutes, ie: {NOW+60} is an hour from now, as the person searching sees it
 * The same as a time element's default value of {NOW}, see interpretTimeElementValue()
 *
 * @param string $term The term
 * @return string The time as HH:MM, or the term unchanged if it isn't {NOW}
 */
function formulize_timeForNowTerm($term) {
	$term = trim((string) $term);
	if(!preg_match('/^\{NOW([+-]\d+)?\}$/', $term)) {
		return $term;
	}
	xoops_getmodulehandler('timeElement', 'formulize'); // interpretTimeElementValue is in the time element's class file
	return interpretTimeElementValue($term);
}

/**
 * A time range whose start is later than its end goes past midnight, ie: from 10pm to 2am. That's every time after the start OR before the end.
 * The Time range search writes a range as >=start//<=end, which are both required, so a range that goes past midnight is made a set of OR'd
 * terms of its own instead: ORSETW<element id>:>=start//ORSETW<element id>:<=end. {NOW} give or take some minutes is worked out first, because
 * a range like the next hour only goes past midnight late in the evening, and in the last hour only goes past it just after midnight.
 *
 * @param string $searchString The search on the column
 * @param mixed $elementIdentifier The element the search is on
 * @return string The search, changed if it's a time range that goes past midnight
 */
function formulize_timeRangeAcrossMidnight($searchString, $elementIdentifier) {
	if(!is_string($searchString) OR !preg_match('/^>=([^\/]+)\/\/<=([^\/]+)$/', $searchString, $matches)) {
		return $searchString;
	}
	$elementObject = _getElementObject($elementIdentifier);
	if(!$elementObject OR !elementTypeIsOrExtends($elementObject, 'time')) {
		return $searchString;
	}
	$timeTypeHandler = xoops_getmodulehandler($elementObject->getVar('ele_type').'Element', 'formulize');
	$ends = array();
	foreach(array($matches[1], $matches[2]) as $term) {
		$time = formulize_timeValueAsISO((string) $timeTypeHandler->prepareLiteralTextForDB(formulize_timeForNowTerm($term), $elementObject), $timeTypeHandler->getTimeFormatStrings($elementObject));
		if(!formulize_termIsATime($time)) {
			return $searchString;
		}
		$ends[] = substr($time, 0, 5);
	}
	if($ends[0] <= $ends[1]) {
		return $searchString;
	}
	$key = 'W'.intval($elementObject->getVar('ele_id'));
	return "ORSET$key:>=".$ends[0]."//ORSET$key:<=".$ends[1];
}

/**
 * Get the MySQL TIME_FORMAT() format that shows times the way a PHP date() format does, ie: g:ia becomes %l:%i%p
 * MySQL has only AM and PM, so a and A are both %p. Searches compare times as lower case, so that doesn't matter there.
 *
 * @param string $format The PHP date() format for the time
 * @return string The MySQL TIME_FORMAT() format. Characters with no MySQL equivalent are kept as they are.
 */
function formulize_mysqlTimeFormat($format) {
	$specifiers = array('H' => '%H', 'G' => '%k', 'h' => '%h', 'g' => '%l', 'i' => '%i', 's' => '%s', 'a' => '%p', 'A' => '%p');
	$mysqlFormat = '';
	for($i = 0; $i < strlen($format); $i++) {
		$character = $format[$i];
		if($character == '\\' AND $i + 1 < strlen($format)) { // an escaped character in a PHP date format is literal
			$i++;
			$mysqlFormat .= $format[$i] == '%' ? '%%' : $format[$i];
		} elseif(isset($specifiers[$character])) {
			$mysqlFormat .= $specifiers[$character];
		} else {
			$mysqlFormat .= $character == '%' ? '%%' : $character;
		}
	}
	return $mysqlFormat;
}

/**
 * Read what was typed into a LIKE search or condition on a time, so it can be matched with the time as the element shows it.
 * The one place for this rule, for searches and conditions in SQL (formulize_timeLikeComparison) and for conditions checked against an entry (formulize_timeMatchesSearch).
 *
 * - What was typed is found anywhere in the time as it's shown, ie: 5 finds 5:30pm and 1:05am.
 * - When it starts with an hour, ie: 5: or 5:3 or 13h30, that's the whole hour, with or without a leading zero, so 5: finds 5:30am, 5:30pm and 05:30,
 *   and not 15:30 or 11:55.
 * - When it's a whole time in either of the site's formats, ie: 13:30 in a list that shows 1:30pm, it finds that time too.
 *
 * @param string $typedTerm The term as it was typed
 * @param string $termForDB The term as the time element's prepareLiteralTextForDB() made it, ie: 1:30pm becomes 13:30
 * @param array $formats The PHP date() formats the time could be typed in, the element's own first
 * @return array|false The pattern to find in the time as it's shown, in lower case, and the time as HH:MM if a whole time was typed, or null. False if nothing was typed.
 */
function formulize_timeSearchTerm($typedTerm, $termForDB, $formats) {
	$typed = trim((string) $typedTerm);
	if($typed === '') {
		return false;
	}
	$typed = strtolower($typed);
	// an hour is one or two digits followed by something that isn't a digit, a space, or the a or p of am and pm, ie: the : in 5:
	if(preg_match('/^(\d{1,2})([^\d\saApP].*)$/', $typed, $matches)) {
		$pattern = '(^|[^0-9:])0*'.preg_quote(ltrim($matches[1], '0'), '/').preg_quote($matches[2], '/');
	} else {
		$pattern = preg_quote($typed, '/');
	}
	$wholeTime = formulize_timeValueAsISO((string) $termForDB, $formats);
	return array(
		'pattern' => $pattern,
		'time' => (is_string($wholeTime) AND preg_match('/^\d{2}:\d{2}:\d{2}$/', $wholeTime)) ? substr($wholeTime, 0, 5) : null
	);
}

/**
 * Build the SQL for LIKE or NOT LIKE on a time, which matches the time as the element shows it (see formulize_timeSearchTerm)
 * A blank time has nothing in it, so it's not found by LIKE, and NOT LIKE leaves it out too. The caller decides whether a negative search or condition takes blanks in.
 *
 * @param string $operator The operator
 * @param string $column The column, ie: main.`start_time`
 * @param array|false $search What formulize_timeSearchTerm() made of the term
 * @param string $format The PHP date() format the element shows times in
 * @return string|false The SQL, or false if the operator isn't LIKE or NOT LIKE, or nothing was typed
 */
function formulize_timeLikeComparison($operator, $column, $search, $format) {
	$operator = trim($operator);
	if(($operator != 'LIKE' AND $operator != 'NOT LIKE') OR !$search) {
		return false;
	}
	$match = "LOWER(TIME_FORMAT($column,'".formulize_db_escape(formulize_mysqlTimeFormat($format))."')) REGEXP '".formulize_db_escape($search['pattern'])."'";
	if($search['time'] !== null) {
		$match = "$match OR TIME_FORMAT($column,'%H:%i') = '".formulize_db_escape($search['time'])."'";
	}
	return $operator == 'LIKE' ? " ( $match ) " : " ( NOT ( $match ) ) ";
}

/**
 * Check if a time matches what was typed into a LIKE condition, the same way formulize_timeLikeComparison() does in SQL
 *
 * @param string $shownValue The time as the element shows it, ie: 1:30pm
 * @param string $storedValue The time as it's stored, HH:MM:SS
 * @param array|false $search What formulize_timeSearchTerm() made of the term
 * @return bool True if the time matches
 */
function formulize_timeMatchesSearch($shownValue, $storedValue, $search) {
	if(!$search OR (string) $shownValue === '') {
		return false;
	}
	if(preg_match('/'.$search['pattern'].'/i', (string) $shownValue)) {
		return true;
	}
	$storedTime = formulize_timeValueAsISO((string) $storedValue);
	return $search['time'] !== null AND is_string($storedTime) AND substr($storedTime, 0, 5) === $search['time'];
}

/**
 * Check if a term is a real date, in the format the database stores dates in, YYYY-MM-DD, with or without a time
 * A date in the database can only be compared with one of these. MySQL gives an error for anything else, where MariaDB compares them as text.
 *
 * @param mixed $term The term
 * @return bool True if the term is a real date
 */
function formulize_termIsADate($term) {
	if(!is_string($term) OR !preg_match('/^(\d{4})-(\d{2})-(\d{2})( \d{2}:\d{2}(:\d{2})?)?$/', $term, $parts)) {
		return false;
	}
	return checkdate(intval($parts[2]), intval($parts[3]), intval($parts[1]));
}

/**
 * Get the span of time a term names, when it is compared with a date, so that it can be compared with the start and end of the span (see formulize_dateSpanComparison)
 * On a date, that's a whole year or month, ie: 2026 or March (see formulize_parseDatePeriodSearchTerm). A day is not a span on a date, it's compared as it is.
 * On when an entry was made or modified, which have a time as well, a day is a span too, ie: 2026-03-05, August 21 2020, or {TODAY} once it is resolved,
 * so a day is every moment in it, from its first second to its last, and not only midnight. The time is the server's, and each person sees it in their own
 * timezone (see getHTMLForList), so the days are that person's days. A date written out is read here, since metadata fields aren't elements, so nothing else has read it.
 * This is the one place that says what span a term names, for conditions, searches and per-group filters, and for conditions checked against an entry.
 * See ai-context/conditions.md#dates.
 *
 * @param string $term The term
 * @param bool $columnHasTime Optional. True if the date has a time as well, which is when an entry was made or modified
 * @param bool $partialMatch Optional. True if the comparison can match part of a date, ie: LIKE, so digits that aren't a whole date, ie: 05, aren't read as one
 * @return array|false The start and end, with those keys. Dates, or moments as the server stores them if the column has a time. False if the term doesn't
 * name a span, ie: it's one day on a date, it has a time in it, or it isn't a date.
 */
function formulize_dateSpanInTerm($term, $columnHasTime = false, $partialMatch = false) {
	if(!$columnHasTime) {
		return formulize_parseDatePeriodSearchTerm($term);
	}
	if(!is_string($term) OR trim($term) === '' OR preg_match('/\d:\d|\d\s*[ap]\.?m\b/i', $term)) {
		return false; // a time picks out a moment, not a day
	}
	if(!$period = formulize_parseDatePeriodSearchTerm($term)) {
		$dateTypeHandler = xoops_getmodulehandler('dateElement', 'formulize');
		$day = $dateTypeHandler->prepareLiteralTextForDB(trim($term), null, $partialMatch);
		if(!is_string($day) OR !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) OR !formulize_termIsADate($day)) {
			return false;
		}
		$period = array('start' => $day, 'end' => $day);
	}
	$firstMoment = strtotime($period['start'].' 00:00:00');
	$lastMoment = strtotime($period['end'].' 23:59:59');
	return array(
		'start' => date('Y-m-d H:i:s', $firstMoment - formulize_getUserServerOffsetSecs(timestamp: $firstMoment)),
		'end' => date('Y-m-d H:i:s', $lastMoment - formulize_getUserServerOffsetSecs(timestamp: $lastMoment)),
	);
}

/**
 * Compare a date with a span of time, from formulize_dateSpanInTerm. = and LIKE are inside the span, != and NOT LIKE are outside it, > is after its end,
 * >= is from its start, < is before its start, and <= is up to its end.
 * This is the one place that says what each operator means for a span: in SQL, for conditions, searches and per-group filters, and in PHP, when conditions are
 * checked against an entry (buildEvaluationCondition). So the expression is only made of comparisons that mean the same in both. Whether a blank date is
 * outside the span is up to the caller. An empty date from old data, 0000-00-00, comes before every date, but it's blank, and nothing is before a blank, so < and <= leave it out.
 *
 * @param string $operator The operator
 * @param string $value What is compared with the span, ie: a column in SQL, or a value in quotes in PHP
 * @param string $start The start of the span, in quotes, escaped for where the expression goes
 * @param string $end The end of the span, the same way
 * @return string|false The comparison, or false if the operator doesn't work with a span, ie: IN
 */
function formulize_dateSpanComparison($operator, $value, $start, $end) {
	$earliestDate = "'".FORMULIZE_EARLIEST_DATE."'";
	switch(trim($operator)) {
		case '=':
		case '==':
		case '<=>':
		case 'LIKE':
			return " ( $value >= $start AND $value <= $end ) ";
		case '!=':
		case '<>':
		case 'NOT LIKE':
			return " ( $value < $start OR $value > $end ) ";
		case '>':
			return " $value > $end ";
		case '>=':
			return " $value >= $start ";
		case '<':
			return " ( $value < $start AND $value >= $earliestDate ) ";
		case '<=':
			return " ( $value <= $end AND $value >= $earliestDate ) ";
	}
	return false;
}

/**
 * Compare a date with part of a date, with LIKE or NOT LIKE, so that it matches the date as it's stored, YYYY-MM-DD, or as the site shows it, ie: 03/2026
 * on a site that shows dates as d/m/Y. DATE_FORMAT() makes the date the way the site shows it. Not needed when the site shows dates as they are stored.
 * The one place for this in SQL, for conditions, searches and per-group filters. buildEvaluationCondition does the same in PHP, with the date as the site shows it.
 * Whether a blank date matches NOT LIKE is up to the caller.
 *
 * @param string $operator LIKE or NOT LIKE
 * @param string $column The date column
 * @param string $storedTerm The term as dates are stored, from prepareLiteralTextForDB, not escaped
 * @param string $typedTerm The term as it was typed, not escaped
 * @param string $likebits The wildcards to put around the terms, if any
 * @return string|false The comparison, or false if the operator isn't LIKE or NOT LIKE, there's no term, or the site shows dates as they are stored
 */
function formulize_dateLikeComparison($operator, $column, $storedTerm, $typedTerm, $likebits) {
	$operator = trim($operator);
	$siteDateFormat = formulize_mysqlDateFormat();
	if(($operator != 'LIKE' AND $operator != 'NOT LIKE') OR trim((string) $typedTerm) === '' OR $siteDateFormat == '%Y-%m-%d') {
		return false;
	}
	$storedDate = "'" . $likebits . formulize_db_escape($storedTerm) . $likebits . "'";
	$shownDate = "'" . $likebits . formulize_db_escape($typedTerm) . $likebits . "'";
	$dateAsShown = "DATE_FORMAT($column,'" . formulize_db_escape($siteDateFormat) . "')";
	return $operator == 'LIKE'
		? " ( $column LIKE $storedDate OR $dateAsShown LIKE $shownDate ) "
		: " ( $column NOT LIKE $storedDate AND $dateAsShown NOT LIKE $shownDate ) ";
}

/**
 * Decide whether a date compared with a term that isn't a date matches, ie: date = bread. That's decided here, rather than put in SQL, because MySQL gives an
 * error if a date is compared with text, where MariaDB doesn't. Times follow the same rule, because MariaDB reads text as midnight (see formulize_termIsATime). No date is equal to it, or before or after it, or in a list with no dates in it, and every
 * date is not equal to it, and not in that list, including blank dates. LIKE and NOT LIKE compare a date as text, so they're not decided here.
 * A blank term is like any other term that isn't a date, except with = and != (see formulize_blankDateComparison).
 * The one place for this, for conditions, searches and per-group filters in SQL, and for conditions checked against an entry in PHP.
 *
 * @param string $operator The operator
 * @return bool|null True if every entry matches, false if none does, or null if the comparison isn't decided here, ie: LIKE
 */
function formulize_dateComparedWithTermThatIsNotADate($operator) {
	switch(strtoupper(trim($operator))) {
		case '=':
		case '==':
		case '<=>':
		case '<':
		case '<=':
		case '>':
		case '>=':
		case 'IN':
			return false;
		case '!=':
		case '<>':
		case 'NOT':
		case 'NOT IN':
			return true;
	}
	return null;
}

/**
 * Get the MySQL DATE_FORMAT() format that shows dates the way the site shows them, from a PHP date() format
 * So a condition can match part of a date as the site shows it, ie: LIKE 03/2026 on a site that shows dates as d/m/Y
 * Month and day names come out in English from both PHP's date() and MySQL's DATE_FORMAT() (unless lc_time_names is changed), so they match.
 *
 * @param string|null $format Optional. The PHP date() format. Defaults to the site's format, _SHORTDATESTRING.
 * @return string The MySQL DATE_FORMAT() format. Characters with no MySQL equivalent are kept as they are.
 */
function formulize_mysqlDateFormat($format = null) {
	$format = $format === null ? _SHORTDATESTRING : $format;
	$specifiers = array('Y' => '%Y', 'y' => '%y', 'm' => '%m', 'n' => '%c', 'd' => '%d', 'j' => '%e', 'M' => '%b', 'F' => '%M', 'D' => '%a', 'l' => '%W');
	$mysqlFormat = '';
	for($i = 0; $i < strlen($format); $i++) {
		$character = $format[$i];
		if($character == '\\' AND $i + 1 < strlen($format)) { // an escaped character in a PHP date format is literal
			$i++;
			$mysqlFormat .= $format[$i] == '%' ? '%%' : $format[$i];
		} elseif($character == 'S' AND in_array(substr($mysqlFormat, -2), array('%e', '%d'))) { // the day with its suffix, ie: 1st, is one specifier in MySQL
			$mysqlFormat = substr($mysqlFormat, 0, -2).'%D';
		} elseif(isset($specifiers[$character])) {
			$mysqlFormat .= $specifiers[$character];
		} else {
			$mysqlFormat .= $character == '%' ? '%%' : $character;
		}
	}
	return $mysqlFormat;
}

/**
 * Convert "between 2001-01-01 and 2002-02-02" to a normal date filter with two dates
 *
 * @param string $searchString The string we are parsing
 * @return string The results of our parsing, same as input if nothing matched the regex
 */
function parseBetweenDatesSyntaxInSearchStrings($searchString) {
	$count = preg_match("/^[bB][eE][tT][wW][eE][eE][nN] ([\d]{1,4}[-][\d]{1,2}[-][\d]{1,4}) [aA][nN][dD] ([\d]{1,4}[-][\d]{1,2}[-][\d]{1,4})\$/", $searchString, $matches);
	if ($count > 0) {
		$searchString = ">={$matches[1]}//<={$matches[2]}";
	}
	return $searchString;
}

/**
 * Unwrap a value taken straight out of a list screen's search box.
 *
 * A search box does not always hold the value itself. A quickfilter dropdown stores its selection wrapped as qsf_<n>_<value>, because the
 * option list needs to tell its entries apart. Anything that borrows another column's search box has to unwrap that before it has a value
 * it can search on, and this is the one place that knows the wrapper format, so that borrowing code does not have to.
 *
 * @param string $value The raw contents of a search box
 * @return string The value itself, returned unchanged when it was not wrapped
 */
function formulize_unwrapSearchBoxValue($value) {

	if (!is_string($value)) {
		return $value;
	}
	// take everything after the counter rather than exploding on underscores, so that a value containing an underscore survives intact
	if (preg_match('/^qsf_\d+_(.*)$/s', $value, $matches)) {
		return $matches[1];
	}
	return $value;
}

/**
 * Split a "<key>:term" string into its key and term, for a prefix that has already been stripped off the front by the caller.
 *
 * Shared by every prefix below that supports the colon form, so a change to the key syntax only has to be made once.
 *
 * @param string $rest Whatever followed the prefix (EMPTYSET, ORSET, ...) that the caller already removed
 * @return array|null ['term' => ..., 'key' => ...] when a colon-delimited key was found, otherwise null
 */
function formulize_extractKeyedGroupPrefix($rest) {
	// a key is digits, or W and digits for the set a time range that goes past midnight is made into, which can't be the same as any
	// set a filter on the page writes (see formulize_timeRangeAcrossMidnight)
	if (preg_match('/^(\d*|W\d+):(.*)$/s', $rest, $matches)) {
		return array('term' => $matches[2], 'key' => $matches[1]);
	}
	return null;
}

/**
 * Pull any group prefix off the front of a user typed search term.
 *
 * A search term can declare which group of conditions it belongs to, and what that group means:
 *   OR      / OR:term        the term joins the single set of OR'd conditions
 *   ORSET1: / ORSETxterm     the term joins a named set of OR'd conditions
 *   EMPTYSET: / EMPTYSET1:   the term joins a set of conditions that must match NO connected entry
 *
 * With a colon, the key can be any number of digits, and no key at all means the implicit 0th set. The legacy ORSET syntax
 * has no delimiter and takes exactly one character as the key, which is why the colon form was added: ORSETterm silently
 * consumes the "t". EMPTYSET is new so it only supports the colon form for keys, and reads everything after a bare
 * EMPTYSET as the search term.
 *
 * @param string $one_search The search term, possibly carrying a group prefix
 * @return array The term with any prefix removed, the kind of group it belongs to ('', 'or', 'orset' or 'emptyset'), and the group key
 */
function formulize_extractSearchGroupPrefix($one_search) {

	$noPrefix = array('term' => $one_search, 'group' => '', 'key' => '');

	if (substr($one_search, 0, 8) == "EMPTYSET") {
		$rest = substr($one_search, 8);
		if ($keyed = formulize_extractKeyedGroupPrefix($rest)) {
			return array('term' => $keyed['term'], 'group' => 'emptyset', 'key' => $keyed['key']);
		}
		return array('term' => $rest, 'group' => 'emptyset', 'key' => ''); // no colon means no key, and all of the remainder is the search term
	}

	if (substr($one_search, 0, 5) == "ORSET") {
		$rest = substr($one_search, 5);
		if ($keyed = formulize_extractKeyedGroupPrefix($rest)) {
			return array('term' => $keyed['term'], 'group' => 'orset', 'key' => $keyed['key']);
		}
		if ($rest !== "") {
			return array('term' => substr($rest, 1), 'group' => 'orset', 'key' => substr($rest, 0, 1)); // legacy: exactly one character of key, no delimiter
		}
		return array('term' => '', 'group' => 'orset', 'key' => ''); // bare ORSET, which the legacy parse also treated as a group with an empty term
	}

	if (substr($one_search, 0, 2) == "OR" and strlen($one_search) > 2) {
		$rest = substr($one_search, 2);
		$colonWasUsed = (substr($rest, 0, 1) == ":");
		if ($colonWasUsed) {
			$rest = substr($rest, 1);
		}

		// CASE 1: the inline "X OR Y" syntax works by splitting the string and prepending OR to each piece, so a piece that already
		// carried a group prefix of its own arrives here as OREMPTYSET:x or ORORSET1:x. Re-read the remainder instead of swallowing
		// that prefix into the search value, which would turn it into a literal search for text like "EMPTYSET:red" and quietly
		// match nothing. A term can only belong to one group, and the prefix the user wrote wins over the OR the splitter added.
		// This is a distinct case from the plain-OR handling below: a nested prefix is never itself run through the heuristic in case 2.
		$carriesItsOwnPrefix = (substr($rest, 0, 8) == "EMPTYSET" OR substr($rest, 0, 5) == "ORSET");
		if ($carriesItsOwnPrefix) {
			return formulize_extractSearchGroupPrefix($rest);
		}

		// CASE 2: without a colon, a term that is nothing but capital letters is a search for that word rather than an OR search:
		// ORANGE finds "orange", it is not an OR search for "ANGE". People write an OR search against the value they are looking
		// for, so ORapples and ORSmith are unaffected. The whole remainder has to be capital letters and nothing else, so anything
		// carrying punctuation, digits or spaces is still an OR search: OR{BLANK} ORs on the special {BLANK} term, and OR=1 ORs on
		// the value =1. Use OR: to OR search for a value that really is a single capitalized word.
		$looksLikeAnAllCapitalsWord = (!$colonWasUsed AND preg_match('/^[A-Z]+$/', $rest));
		if ($looksLikeAnAllCapitalsWord) {
			return $noPrefix;
		}

		// CASE 3: an ordinary OR search.
		return array('term' => $rest, 'group' => 'or', 'key' => '');
	}

	return $noPrefix;
}

/**
 * Converts an array of element handle => search term pairs into a filter string or array valid for use in a gatherDataset call.
 *
 * @param array $searches Array of element handle => search term pairs
 * @return mixed The parsed filter string, or an array if it is a complex filter
 */
function formulize_parseSearchesIntoFilter($searches) {

    // build the filter out of the searches array
	$start = 1;
	$filter = "";
	$ORstart = 1;
	$ORfilter = "";
	$individualORSearches = array();
	$emptySetSearches = array(); // sets of conditions that must match NO connected entry, keyed the same way the individual OR searches are
  $element_handler = xoops_getmodulehandler('elements','formulize');
	global $xoopsUser, $xoopsConfig;
	foreach($searches as $key => $master_one_search) { // $key is the element handle

		$searchProvenance = null;
		$searchArray = standardizeUserTypedSearchTerms($master_one_search, $key, $searchProvenance);

		foreach ($searchArray as $one_search) {
			// used for trapping the {BLANK} keywords into their own space so they don't interfere with each other, or other filters
			$addToItsOwnORFilter = false;
			$ownORFilterKey = "";

			$metadataFieldTypes = formulizeDataHandler::getMetadataFieldTypes();

			if (isset($metadataFieldTypes[$key])) {
				$ele_type = $metadataFieldTypes[$key];
			} else {
				$elementObject = $element_handler->get($key);
				if (!is_object($elementObject)) {
					continue; // ignore references to non-elements (probably deleted columns in a saved view)
				}
				$ele_type = $elementObject->getVar('ele_type');
			}

			$addToORFilter = false; // flag to indicate if we need to apply the current search term to a set of "OR'd" terms
			$addToEmptySetFilter = false; // flag to indicate that this term belongs to a set of conditions that must match NO connected entry
			$ownEmptySetFilterKey = "";
			$operator = "";
			$provenanceHandle = $searchProvenance; // the column that a dynamic reference pulled this value out of, if any

			// strip out any starting and ending ! that indicate that the column should not be stripped
			if (substr($one_search, 0, 1) == "!" and substr($one_search, -1) == "!") {
				$one_search = substr($one_search, 1, -1);
			}

			// look for group prefixes (OR, ORSET, EMPTYSET) and strip them off, recording which group this term belongs to.
			// This has to happen before the dynamic filter terms are resolved below, because a {reference} is only unpacked when it
			// is the entire value, so a prefix sitting in front of one would stop it from ever resolving.
			$groupPrefix = formulize_extractSearchGroupPrefix($one_search);
			$one_search = $groupPrefix['term'];
			switch ($groupPrefix['group']) {
				case 'emptyset':
					$addToEmptySetFilter = true;
					$ownEmptySetFilterKey = $groupPrefix['key'];
					break;
				case 'orset':
					$addToItsOwnORFilter = true;
					// "SET" in front keeps the key truthy and non-numeric: a bare "0" (the first checkbox filter on a page) would fail the
					// if($ownORFilterKey) test below and scatter that set's terms into AND'd groups of one, and a numeric key would collide
					// with the auto-numbered groups that {BLANK} and unkeyed ORSET terms are appended under
					$ownORFilterKey = $groupPrefix['key'] === '' ? '' : 'SET' . $groupPrefix['key'];
					break;
				case 'or':
					$addToORFilter = true;
					break;
			}

			$one_search = convertDynamicFilterTerms($one_search, $provenanceHandle); // probably don't need to do this again?? Except what we unpacked first time might have nested { } terms in it? If it did, we would need to do this, however rare that might be
			if ($one_search === "") {
				continue;
			}

			// remove the qsf_ parts to make the quickfilter searches work.
			// Runs after the dynamic filter terms are resolved, since a reference to another column's search box hands us that column's raw quickfilter value to unpack.
			if (substr($one_search, 0, 4) == "qsf_") {
				$qsfValue = formulize_unwrapSearchBoxValue($one_search); // everything after the qsf_<n>_ counter, so a value containing an underscore survives intact
				$allowsMulti = false;
				if (anySelectElementType($ele_type)) {
					$ele_value = $elementObject->getVar('ele_value');
					if ($ele_value[1]) {
						$allowsMulti = true;
					}
				} elseif (anyCheckboxElementType($ele_type)) {
					$allowsMulti = true;
				}
				if ($allowsMulti) {
					$one_search = $qsfValue; // will default to using LIKE since there's no operator
				} else {
					// if we've received the flag to not use the equals operator, remove the flag and don't use the operator
					$finalQSFValue = str_replace('NOQSFEQUALS', '', $qsfValue);
					$one_search = $finalQSFValue == $qsfValue ? "=" . $qsfValue : $finalQSFValue; // if no flag, two strings will be identical because nothing removed. simple, one speedy operation this way
				}
				// if it's a negative QSF filter, need to include "OR Blank" in the search
				if (substr($qsfValue, 0, 1) == "!") {
					$addToORFilter = true;
					$one_search = substr($qsfValue, 1)."/**/!=][$key/**//**/=][$key/**/";
					$operator = "IS NULL"; // will get tacked on the end, yuck
				}
			}

			// look for operators
			if(!$operator) {
				$operators = array(0 => "=", 1 => ">", 2 => "<", 3 => "!");
				if (in_array(substr($one_search, 0, 1), $operators)) {
					// operator found, check to see if it's <= or >= and set start point for term accordingly
					$startpoint = (substr($one_search, 0, 2) == ">=" or substr($one_search, 0, 2) == "<=" or substr($one_search, 0, 2) == "!=" or substr($one_search, 0, 2) == "<>") ? 2 : 1;
					$operator = substr($one_search, 0, $startpoint);
					if ($operator == "!") {
						$operator = "NOT LIKE";
					}
					$one_search = substr($one_search, $startpoint);
				}
			}

			// look for blank search terms and convert them to {BLANK} so they are handled properly
			if ($one_search === "") {
				$one_search = "{BLANK}";
			}

			// look for { } and transform special terms into what they should be for the filter
			if (substr($one_search, 0, 1) == "{" and substr($one_search, -1) == "}") {
				$searchgetkey = substr($one_search, 1, -1);

				if (substr($searchgetkey, 0, 5) == "TODAY") {
					$number = substr($searchgetkey, 5); // note -- includes the +/- sign
					$basetime = $number ? strtotime($number . " day") : time();
					$offset = formulize_getUserUTCOffsetSecs(timestamp: $basetime); // need to adjust for user time vs UTC, since time() is based on UTC
					$one_search = date("Y-m-d", ($basetime + $offset));
				} elseif (preg_match('/^NOW([+-]\d+)?$/', $searchgetkey)) {
					// the time now, give or take some minutes, which the Time range search uses, ie: {NOW+60} for an hour from now
					$one_search = formulize_timeForNowTerm($one_search);
				} elseif ($searchgetkey == "USER") {
					if ($xoopsUser) {
						$one_search = htmlspecialchars_decode($xoopsUser->getVar('uname'), ENT_QUOTES);
						if (!$one_search) {
							$one_search = htmlspecialchars_decode($xoopsUser->getVar('login_name'), ENT_QUOTES);
						}
					} else {
						$one_search = 0;
					}
				} elseif ($searchgetkey == "USERNAME") {
					if ($xoopsUser) {
						$one_search = htmlspecialchars_decode($xoopsUser->getVar('login_name'), ENT_QUOTES);
					} else {
						$one_search = "";
					}
				} elseif ($searchgetkey == "USER_ID") {
					if ($xoopsUser) {
						$one_search = $xoopsUser->getVar('uid');
					} else {
						$one_search = "";
					}
				} elseif ($searchgetkey == "BLANK") { // special case, we need to construct a special OR here that will look for "" OR IS NULL
					if ($operator == "!=" or $operator == "NOT LIKE") {
						$blankOp1 = "!=";
						$blankOp2 = " IS NOT NULL ";
					} else {
						$addToItsOwnORFilter = $addToORFilter ? false : true; // if this is not going into an OR filter already because the user asked for it to, then let's
						$blankOp1 = "=";
						$blankOp2 = " IS NULL ";
					}
					$one_search = "/**/$blankOp1][$key/**//**/$blankOp2";
					// a blank time is NULL, and only NULL, since a time field reads '' as midnight (see formulize_blankValueComparison)
					if (!isset($metadataFieldTypes[$key]) AND is_object($elementObject) AND $elementObject->holdsTimes()) {
						$one_search = "/**/$blankOp2";
					}
					$operator = ""; // don't use an operator, we've specially constructed the one_search string to have all the info we need
				} elseif ($searchgetkey == "PERGROUPFILTER") {
					$one_search = $searchgetkey;
					$operator = "";
				} elseif ($searchgetkey) {
					// A reference to another column in this query is left alone, braces and all, to be resolved in formulize_parseFilter
					// once the table aliases are known. Anything else is a user defined search term which has no value, ergo disregard it.
					if (!formulize_searchTermIsColumnReference($searchgetkey)) {
						continue;
					}
				} else {
					$one_search = "";
					$operator = "";
				}
			}

			// do additional search for {USERNAME} or {USER} in case they are embedded in another string
			if ($xoopsUser) {
				$one_search = str_replace("{USER}", htmlspecialchars_decode($xoopsUser->getVar('uname'), ENT_QUOTES), $one_search);
				$one_search = str_replace("{USERNAME}", htmlspecialchars_decode($xoopsUser->getVar('login_name'), ENT_QUOTES), $one_search);
				$one_search = str_replace("{USER_ID}", $xoopsUser->getVar('uid'), $one_search);
			}

			if (isset($GLOBALS['formulize_searchOperatorOverride'][$key])) {
				$operator = $GLOBALS['formulize_searchOperatorOverride'][$key];
			}
			if ($operator) {
				$one_search = $one_search . "/**/" . $operator;
				// record the column a dynamic reference pulled this value out of, in the fourth slot of the term.
				// Only meaningful alongside an explicit operator, which is also the only case the extraction layer consults it in.
				if ($provenanceHandle) {
					$one_search = $one_search . "/**/" . $provenanceHandle;
				}
			}
			if ($addToEmptySetFilter) {
				// an unkeyed EMPTYSET is the implicit 0th set, and all of its terms accumulate together
				$emptySetKey = "k" . $ownEmptySetFilterKey;
				if ($addToItsOwnORFilter OR $addToORFilter) {
					// some terms expand into a self contained construction whose parts have to be OR'd together, {BLANK} being the common one
					// ("= '' OR IS NULL"). Kept under its own key still, so a set made of nothing else can still become one NOT EXISTS clause
					// below - see the comment there for what happens when a set mixes this with an ordinary AND'd term.
					$emptySetSearches[$emptySetKey]['orTerms'][] = $key . "/**/$one_search";
				} else {
					if (!isset($emptySetSearches[$emptySetKey]['andTerms'])) {
						$emptySetSearches[$emptySetKey]['andTerms'] = array($key . "/**/$one_search");
					} else {
						$emptySetSearches[$emptySetKey]['andTerms'][] = $key . "/**/$one_search";
					}
				}
			} elseif ($addToItsOwnORFilter) {
				if ($ownORFilterKey) {
					if (!isset($individualORSearches[$ownORFilterKey])) {
						$individualORSearches[$ownORFilterKey] = $key . "/**/$one_search";
					} else {
						$individualORSearches[$ownORFilterKey] .= "][" . $key . "/**/$one_search";
					}
				} else {
					$individualORSearches[] = $key . "/**/$one_search";
				}
			} elseif ($addToORFilter) {
				if (!$ORstart) {
					$ORfilter .= "][";
				}
				$ORfilter .= $key . "/**/$one_search"; // . formulize_db_escape($one_search); // mysql_real_escape_string no longer necessary here since the extraction layer does the necessary dirty work for us
				$ORstart = 0;
			} else {
				if (!$start) {
					$filter .= "][";
				}
				$filter .= $key . "/**/$one_search"; // . formulize_db_escape($one_search); // mysql_real_escape_string no longer necessary here since the extraction layer does the necessary dirty work for us
				$start = 0;
			}
		}
	}
	// if there's a set of options that have been OR'd, or a set that has to match no connected entry, then we need to construction a more complex filter
	if($ORfilter OR count((array) $individualORSearches)>0 OR count((array) $emptySetSearches)>0) {
		$arrayFilter = array();
		$filterIndex = 0;
        if($filter) {
    		$arrayFilter[$filterIndex][0] = "and";
    		$arrayFilter[$filterIndex][1] = $filter;
        }
		if($ORfilter) {
			$filterIndex++;
			$arrayFilter[$filterIndex][0] = "or";
			$arrayFilter[$filterIndex][1] = $ORfilter;
		}
		if(count((array) $individualORSearches)>0) {
			foreach($individualORSearches as $thisORfilter) {
				$filterIndex++;
				$arrayFilter[$filterIndex][0] = "or";
				$arrayFilter[$filterIndex][1] = $thisORfilter;
			}
		}
		// Empty set expressions carry a quantifier in the third slot. It tells the extraction layer that these conditions describe
		// connected entries that must NOT exist for a main form entry to qualify, rather than conditions the returned rows satisfy.
		// A set whose terms all failed to resolve never got created above, which is what we want: an empty set of conditions would
		// mean "no connected entry at all", which is a completely different search from the one that was asked for.
		foreach (formulize_buildEmptySetFilterRows($emptySetSearches) as $thisRow) {
			$filterIndex++;
			$arrayFilter[$filterIndex] = $thisRow;
		}
		$filter = $arrayFilter;
	}
  return $filter;
}

/**
 * Turn the empty-set groups collected by formulize_parseSearchesIntoFilter() into filter rows - [andor, terms, "none"],
 * the same shape every other row in that function's $arrayFilter uses.
 *
 * Pure array/string work with no dependency on the module bootstrap, deliberately kept separate from the accumulation
 * loop above so it can be tested on its own (see tests/empty_set_search_test.php).
 *
 * @param array $emptySetSearches Keyed by group ("k" followed by the group's key, or just "k" for the unkeyed 0th set).
 *   Each entry is ['andTerms' => array of "][" -joinable terms, 'orTerms' => array of self-contained terms whose own
 *   parts need to be OR'd together, {BLANK} being the only source of these today].
 * @return array A list of [andor, terms, "none"] rows, one per group that could be represented (see inline comment
 *   for the one case that cannot be, and is dropped rather than built wrong).
 */
function formulize_buildEmptySetFilterRows($emptySetSearches) {
	$rows = array();
	foreach ((array) $emptySetSearches as $thisEmptySet) {
		$andTerms = isset($thisEmptySet['andTerms']) ? $thisEmptySet['andTerms'] : array();
		$orTerms  = isset($thisEmptySet['orTerms'])  ? $thisEmptySet['orTerms']  : array();
		if (!$orTerms) {
			// the ordinary case: every term in this set is AND'd together in the one NOT EXISTS clause this becomes below.
			$rows[] = array("and", implode("][", $andTerms), "none");
		} elseif (!$andTerms AND count($orTerms) == 1) {
			// a set made of nothing but one self-contained OR construction (a lone {BLANK}) needs no AND'ing with anything
			// else, so it can be its own NOT EXISTS clause exactly like an ordinary set, just with "or" between its parts.
			$rows[] = array("or", $orTerms[0], "none");
		}
		// else: this set mixes an ordinary AND'd term with a self-contained OR construction like {BLANK} (or has more than
		// one of the latter), which would need "(a='' OR a IS NULL) AND b=1" inside one NOT EXISTS - genuinely nested AND/OR
		// within a single clause, which this term-string format has no way to express: everything in one clause shares one
		// operator between its parts, chosen once per clause, not per term. Representing this correctly needs the clause
		// builder itself to support nested boolean grouping, which is a larger structural change than belongs in this
		// function. Dropping the set here - producing no filter for it rather than the wrong one - is the safe direction:
		// it means this specific combination of conditions is not enforced, not that entries are wrongly excluded.
	}
	return $rows;
}


/**
 * This is the old export code used for 'update' mode operations.
 *
 * @param array $queryData An array of information from a cached export query (from a cached file), the third line of which we can use as the filter value for the gatherDataset call
 * @param int $frid The form relationship ID
 * @param int $fid The form ID
 * @return void
 */
function do_update_export($queryData, $frid, $fid) {

    $fdchoice = "update";

    $GLOBALS['formulize_doingExport'] = true;
    unset($queryData[0]); // get rid of the fid and userid lines
    unset($queryData[1]);
    $queryData = implode(" ", $queryData); // merge all remaining lines into one string to send to getData
    $data = gatherDataset($fid, filter: $queryData, frid: $frid);

    $cols = explode(",", $_GET['cols']);

    list($cols, $headers) = export_prepColumns($cols);

    $filename = prepExport($headers, $cols, $data, $fdchoice, "", false, $fid);

    $pathToFile = str_replace(XOOPS_URL,XOOPS_ROOT_PATH, $filename);

    if ($_GET['type'] == "update") {
        $fileForUser = str_replace(XOOPS_URL. SPREADSHEET_EXPORT_FOLDER, "", $filename);
    } else {
        $form_handler = xoops_getmodulehandler('forms','formulize');
        $formObject = $form_handler->get($fid);
        if (is_object($formObject)) {
            $formTitle = "'".str_replace(array(" ", "-", "/", "'", "`", "\\", ".", "?", ",", ")", "(", "[", "]"), "_", trans(undoAllHTMLChars($formObject->getVar('title'))))."'";
        } else {
            $formTitle = "a_form";
        }
        $fileForUser = _formulize_EXPORT_FILENAME_TEXT."_".$formTitle."_".date("M_j_Y_Hi").".csv";
    }

    header('Content-Description: File Transfer');
    header('Content-Type: text/csv; charset='._CHARSET);
    header('Content-Disposition: attachment; filename='.$fileForUser);
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');

    if (strstr(strtolower(_CHARSET),'utf') AND $_POST['excel'] == 1) {
        echo "\xef\xbb\xbf"; // necessary to trigger certain versions of Excel to recognize the file as unicode
    }
    if (strstr(strtolower(_CHARSET),'utf-8') AND $_POST['excel'] != 1) {
        ob_start();
        readfile($pathToFile);
        $fileContents = ob_get_clean();
        header('Content-Length: '. filesize($pathToFile) * 2);
        // open office really wants it in UTF-16LE before it will actually trigger an automatic unicode opening?! -- this seems to cause problems on very large exports?
        print iconv("UTF-8","UTF-16LE//TRANSLIT", $fileContents);
    } else {
        header('Content-Length: '. filesize($pathToFile));
        readfile($pathToFile);
    }
}


/**
 * Exports form data to a CSV file based on the provided parameters.
 *
 * @param array $queryData An array of information from a cached export query (from a cached file), including potentially the full SQL to use if it's a table form query, or the filter to use for gatherDataset if it's a normal query.
 * @param int $frid The form relationship ID
 * @param int $fid The form ID
 * @param array $groups - Deprecated. Not used.
 * @param array $columns The handles of the elements to include as columns
 * @param bool $include_metadata Whether to include metadata in the export
 * @param string $output_filename - Optional. The output filename where the export should be written. If not provided, the export will be output directly to the browser with a standard filename (and probably downloaded depending on browser settings for csv files)
 * @return void
 */
function export_data($queryData, $frid, $fid, $groups, $columns, $include_metadata, $output_filename="") {

    global $xoopsDB;

    // generate the export filename, which the user will see
    $form_handler = xoops_getmodulehandler('forms','formulize');
    $formObject = $form_handler->get($fid);
    if (is_object($formObject)) {
        $formTitle = "'".str_replace(array(" ", "-", "/", "'", "`", "\\", ".", "?", ",", ")", "(", "[", "]"), "_", trans(undoAllHTMLChars($formObject->getVar('title'))))."'";
    } else {
        $formTitle = "a_form";
    }
    $export_filename = _formulize_EXPORT_FILENAME_TEXT."_".$formTitle."_".date("M_j_Y_Hi").".csv";

    $output_filename = $output_filename == 'USE_DEFAULT' ? $export_filename : $output_filename;

    if(!$output_filename) {

        icms::$logger->disableLogger();

        while(ob_get_level()) {
            ob_end_clean();
        }

        // output http headers
        header('Content-Description: File Transfer');
        header('Content-Type: text/csv; charset='._CHARSET);
        header('Content-Disposition: attachment; filename='.$export_filename);
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

    }

    list($columns, $headers, $explodedColumns, $superHeaders, $handles) = export_prepColumns($columns,$include_metadata);

    // output export header
    $destination = $output_filename ? XOOPS_ROOT_PATH.'/modules/formulize/export/'.$output_filename : 'php://output'; // open a file handle to stdout if we're not making an actual file, because fputcsv() needs something to attach to
    $output_handle = fopen($destination, 'w');

    if (strstr(strtolower(_CHARSET),'utf') AND $_POST['excel'] == 1) {
        fwrite($output_handle, "\xef\xbb\xbf"); // necessary to trigger certain versions of Excel to recognize the file as unicode
    }

    if(count((array) $superHeaders)>0) {
        fputcsv($output_handle, $superHeaders);
    }
    fputcsv($output_handle, $headers);
    if(isset($_GET['showHandles'])) {
        fputcsv($output_handle, $handles);
    }

    // output export data
    $GLOBALS['formulize_doingExport'] = true;
    unset($queryData[0]); // get rid of the fid and userid lines
    unset($queryData[1]);

    $data_sql = implode(" ", $queryData); // merge all remaining lines into one string to send to getData
    if(substr($data_sql, 0, 12)=="USETABLEFORM") {
        $params = explode(" -- ", $data_sql);
        $sql = $params[1];
        $formname = $params[2];
        $fid = $params[3];

        $limitStart = 0;
        $limitSize = 1000;

        do {

            $querySql = $sql . " LIMIT $limitStart,$limitSize";

            $data = dataExtractionTableForm($querySql, $formname, $fid, false, false, false, false, false, false, false, $columns);
            foreach($data as $entry) {
                $row = array();
                foreach($columns as $column) {
                    $row[] = trans(html_entity_decode(displayTogether($entry, $column, ", "), ENT_QUOTES));
                }
                // output this row to the browser
                fputcsv($output_handle, $row);
            }
            $limitStart += $limitSize;
        } while ( is_array($data) and count((array) $data) > 0 );

    } else {

        if(isset($_GET['limitSize'])) { // if user set a specific limit, use that instead of gathering everything in 1000 record chunks...happens with makecsv.php and maybe other times
            $limitStart = isset($_GET['limitStart']) ? intval($_GET['limitStart']) : 0;
            $limitSize = (isset($_GET['limitSize']) AND $limitStart !== "") ? intval($_GET['limitSize']) : "";
        } else {
        $limitStart = 0;
            $limitSize = 1000;    // export in batches of 1000 records at a time
        }

        if(isset($_POST['nullOption']) AND $_POST['nullOption'] !== "") {
            $_POST['nullOption'] = htmlspecialchars(strip_tags($_POST['nullOption']), ENT_QUOTES);
        } else {
            unset($_POST['nullOption']);
        }

        do {
            // load part of the data, since a very large dataset could exceed the PHP memory limit
            $GLOBALS['formulize_doNotCacheDataSet'] = true;
            $data = gatherDataset(
							$fid,
							filter: $data_sql,
							limitStart: $limitStart,
							limitSize: $limitSize,
							frid: $frid
						);
            if (is_array($data)) {
                foreach ($data as $entry) {
                    $i = 0;
                    $row = array();
                    foreach ($columns as $column) {
                        global $xoopsUser;
                        switch ($column) {
                            case "entry_id":
                            $ids = getEntryIds($entry, $fid);
                            $row[] = $ids[0];
                            break;

                            case "uid":
                            case "creation_uid":
                                if(!isset($GLOBALS['formulize_useForeignKeysInDataset']['creation_uid']) AND !isset($GLOBALS['formulize_useForeignKeysInDataset']['all'])) {
                                    $c_uid = getValue($entry, 'creation_uid');
                                    $c_name_q = q("SELECT name, uname FROM " . $xoopsDB->prefix("users") . " WHERE uid='$c_uid'");
                                    $row[] = (isset($c_name_q[0]['name']) AND $c_name_q[0]['name']) ? quoteCellContentsForSpreadsheetExport($c_name_q[0]['name']) : quoteCellContentsForSpreadsheetExport($c_name_q[0]['uname']);
                                } else {
                                    $row[] = getValue($entry, 'creation_uid');
                                }
                            break;

                            case "proxyid":
                            case "mod_uid":
                            $m_uid = getValue($entry, 'mod_uid');
                            if ($m_uid AND !isset($GLOBALS['formulize_useForeignKeysInDataset']['mod_uid']) AND !isset($GLOBALS['formulize_useForeignKeysInDataset']['all'])) {
                                $m_name_q = q("SELECT name, uname FROM " . $xoopsDB->prefix("users") . " WHERE uid='$m_uid'");
                                $row[] = (isset($m_name_q[0]['name']) AND $m_name_q[0]['name']) ? quoteCellContentsForSpreadsheetExport($m_name_q[0]['name']) : quoteCellContentsForSpreadsheetExport($m_name_q[0]['uname']);
                            } else {
                                $row[] = $m_uid;
                            }
                            break;

                            case "creation_date":
                            case "creation_datetime":
                            $row[] = getValue($entry, 'creation_datetime');
                            break;

                            case "mod_date":
                            case "mod_datetime":
                            $row[] = getValue($entry, 'mod_datetime');
                            break;

                            case "creator_email":
                                $row[] =  getValue($entry, 'creator_email');
                            break;

														case "owner_groups":
															$row[] =  quoteCellContentsForSpreadsheetExport(displayTogether($entry, 'owner_groups', ", "));
														break;

                            default:
                            // two possible situations
                            // 1. regular, all values in one column
                            // 2. multiple options, put each option in a column, and assign the value indicator defined for the element to the column(s) that have the value
                            if(isset($explodedColumns[$column])) {
                                $colValues = getValue($entry, $column);
                                $colValues = is_array($colValues) ? $colValues : array($colValues);
                                foreach($explodedColumns[$column] as $thisOption=>$indicators) {
                                    if(substr($thisOption, 0, 7) == "{OTHER|") {
                                        $diff = array_diff($colValues, array_keys((array)$explodedColumns[$column]));
                                        $diff = array_values($diff); // indexes will be preserved from source, we need to index from 0
                                        $row[] = (count((array) $diff) > 0 AND trim($diff[0]) !== "") ? $indicators['hasValue'] : $indicators['doesNotHaveValue'];
                                    } else {
                                        $row[] = in_array($thisOption, $colValues) ? $indicators['hasValue'] : $indicators['doesNotHaveValue'];
                                    }
                                }
                            } else {
                                // if the cell has an "OTHER" option and the value of this entry is not a standard option, then simply put Other, and put the value into the next column
                                $columnMetadata = formulize_getElementMetaData($column, true);
                                if(strstr($columnMetadata['ele_value'],"{OTHER|")) {
                                    $valueToCheck = getValue($entry, $column);
                                    if($valueToCheck == "" OR optionIsValidForElement($valueToCheck, $columnMetadata['ele_id'])) {
                                        $row[] = prepareCellForSpreadsheetExport($column, $entry);
                                        $row[] = "";
                                    } else {
                                        $row[] = _formulize_OPT_OTHERWORD;
                                        $row[] = prepareCellForSpreadsheetExport($column, $entry);
                                    }
                                } else {
                                    $row[] = prepareCellForSpreadsheetExport($column, $entry);
                                }
                            }
                        }
                        if(isset($_POST['nullOption']) AND $row[$i] === "") {
                            $row[$i] = $_POST['nullOption'];
                        }
                        $i++;
                    }
                    // output this row to the browser
                    fwrite($output_handle, implode(',',$row)."\n");
                }

                // get the next set of data
                set_time_limit(90);
                if(!isset($_GET['limitSize'])) { // if we don't have a set size from makecsv.php or other user-set value
                $limitStart += $limitSize;
            }
            }
        } while (!isset($_GET['limitSize']) AND is_array($data) and count((array) $data) > 0 );

    }

    fclose($output_handle);
}

/**
 * This function prepares info about columns for exporting data
 *
 * @param array $columns Array of element handles
 * @param int $include_metadata Flag to include metadata (default: 0)
 * @return array An array with six items, 0 to 4: $columns,$headers,$explodedColumns,$superHeaders,$handles
 */
function export_prepColumns($columns,$include_metadata=0) {

    // get a list of columns for export
    $headers = array();
    $handles = array();
    $explodedColumns = array();
    $superHeaders = array();
    $superHeaderAssigned = false;
    $metaDataHeaders = array(_formulize_ENTRY_ID, _formulize_DE_CALC_CREATOR, _formulize_DE_CALC_MODIFIER, _formulize_DE_CALC_CREATEDATE, _formulize_DE_CALC_MODDATE, _formulize_DE_CALC_CREATOR_EMAIL, _formulize_DE_CALC_OWNERGROUPS);
    $metaDataColsToAdd = array("entry_id","creation_uid","mod_uid","creation_datetime","mod_datetime","creator_email", "owner_groups");
    foreach ($columns as $thiscol) {
        $handles[] = $thiscol;
        if ("creator_email" == $thiscol) {
            $headers[] = _formulize_DE_CALC_CREATOR_EMAIL;
            unset($metaDataColsToAdd[5]);
            unset($metaDataHeaders[5]);
				} elseif ("owner_groups" == $thiscol) {
            $headers[] = _formulize_DE_CALC_OWNERGROUPS;
            unset($metaDataColsToAdd[6]);
            unset($metaDataHeaders[6]);
        } elseif ("entry_id" == $thiscol) {
            $headers[] = _formulize_ENTRY_ID;
            unset($metaDataColsToAdd[0]);
            unset($metaDataHeaders[0]);
        } elseif ("creation_uid" == $thiscol OR "uid" == $thiscol) {
            $headers[] = _formulize_DE_CALC_CREATOR;
            unset($metaDataColsToAdd[1]);
            unset($metaDataHeaders[1]);
        } elseif ("proxyid" == $thiscol OR "mod_uid" == $thiscol) {
            $headers[] = _formulize_DE_CALC_MODIFIER;
            unset($metaDataColsToAdd[2]);
            unset($metaDataHeaders[2]);
        } elseif ("creation_date" == $thiscol OR "creation_datetime" == $thiscol) {
            $headers[] = _formulize_DE_CALC_CREATEDATE;
            unset($metaDataColsToAdd[3]);
            unset($metaDataHeaders[3]);
        } elseif ("mod_date"  == $thiscol OR "mod_datetime" == $thiscol) {
            $headers[] = _formulize_DE_CALC_MODDATE;
            unset($metaDataColsToAdd[4]);
            unset($metaDataHeaders[4]);
        } else {
            $colMeta = formulize_getElementMetaData($thiscol, true);
            $exportOptions = unserialize($colMeta['ele_exportoptions']);

            /*if($thiscol == 'caregivers_language_requirements') {
                $exportOptions = array(
                    'columns' => array(
                        'Standard Mandarin',
                        'Other Mandarin',
                        'English',
                        'Malay',
                        'Tamil',
                        'Vietnamese',
                        'Tagalog',
                        'Indonesian',
                        'Other',
                    ),
                    'indicators' => array(
                        'hasValue' => 1,
                        'doesNotHaveValue' => 0
                    )
                );
            }*/

            if(is_array($exportOptions) AND count((array) $exportOptions)>0) {
                $superHeaderAssigned = false;
                foreach($exportOptions['columns'] as $explodedColumnHeader) {
                    if($superHeaderAssigned) {
                        $superHeaders[] = "";
                    } else {
                        $superHeaders[] = $colMeta['ele_colhead'] ? trans($colMeta['ele_colhead']) : trans($colMeta['ele_caption']);
                        $superHeaderAssigned = true;
                    }
                    $header = substr($explodedColumnHeader, 0, 7) == "{OTHER|" ? _formulize_OPT_OTHER : $explodedColumnHeader;
                    $header = formulize_handleRandomAndDateText(formulize_swapUIText($header, unserialize($colMeta['ele_uitext'])));
                    $headers[] = $header;
                    $explodedColumns[$thiscol][$explodedColumnHeader] = $exportOptions['indicators'];
                }
            } else {
                $headers[] = $colMeta['ele_colhead'] ? trans($colMeta['ele_colhead']) : trans($colMeta['ele_caption']);
                $superHeaders[] = "";
                // append additional column for "OTHER"
                if(strstr($colMeta['ele_value'],"{OTHER|")) {
                    $headers[] = "Other Value";
                    $superHeaders[] = "";
                    $handles[] = "";
                }
            }
        }
    }

    if(!$superHeaderAssigned) {
        $superHeaders = array();
    }

    if ($include_metadata AND count((array) $metaDataColsToAdd)>0) {
        // include metadata columns if the user requested them
        $columns = array_merge($metaDataColsToAdd, $columns);
        $headers = array_merge($metaDataHeaders,$headers);
    }
    return array($columns,$headers,$explodedColumns,$superHeaders,$handles);
}

/**
 * This function sets values that are supposed to exist by default in newly created subform entries
 * The intention is for this function to be called after an entry has been written already, so that any dependent defaults would take the "first pass" defaults and other saved values into consideration
 * This double default operation is only performed at present when saving new subform entries, not any other kind of entry
 *
 * @param int $target_fid The target form ID that we're writing to
 * @param int $target_entry The target entry ID that we're writing to
 * @param array $excludeHandles Array of element handles to exclude (default: empty array)
 * @return void
 */
function secondPassWritingSubformEntryDefaults($target_fid,$target_entry,$excludeHandles = array()) {

  $defaultValueMap = getEntryDefaultsInDBFormat($target_fid, $target_entry, keyByIds: true);
  $defaultElementHandles = convertElementIdsToElementHandles(array_keys($defaultValueMap));

  $i = 0;
  foreach($defaultValueMap as $elementId=>$defaultTextToWrite) {
    if($defaultTextToWrite AND !in_array($defaultElementHandles[$i],$excludeHandles)) {
      writeElementValue($target_fid, $elementId, $target_entry, $defaultTextToWrite, "replace", null, true); // last true means we are passing in linked value foreign keys, no need to sort them out inside the function
    }
    $i++;
  }

}

/**
 * Is an element shown to any of these groups, by its "Which groups should see this element" setting? Only that
 * setting: whether it is private, or hidden by its display conditions in a given entry, is for the caller.
 * @param object $elementObject The element.
 * @param array $groups The group ids.
 * @return bool
 */
function formulize_elementShownToGroups($elementObject, $groups) {
	$display = $elementObject->getVar('ele_display');
	if($display == 1) {
		return true;
	}
	return (strstr((string) $display, ",") AND array_intersect((array) $groups, explode(",", $display))) ? true : false;
}

/**
 * Gets the default values for all elements in an entry, or just one element, usually for a new entry, but there is a double pass case for subform entries
 * Returns database level values, ie: what the default value would equate to in the database.
 * If a target_entry was specified, and the default value of the element, when considering the other values in that entry already (if the element type is capable of doing so), would be the same as what is already in the database, then no default value is returned for that element
 *
 * @param int $targetObjectOrFormId - And element object to get the default value for, or a form object or form id to get all the default values for.
 * @param int|string $target_entry - The entry id for which we're getting default values, or 'new' for new entries not yet saved. Only used in cases of element types where the default might depend on the entry. Defaults to 'new'. Only case where this is not 'new' is the second pass at default values when generating new subform entries?? See comment in new subform entry writing code... there is surly a better way to handle that? Properly conditional elements would update in real time before saving in response to the value typed in other elements on screen?
 * @param boolean $keyByIds - a flag to indicate if the resulting array should be keyed by element id. Default is false and array will be keyed by element handles.
 * @param array $dataToBeWritten - an array of data that is about to be written to the entry, in case certain default values depend on other values being set in the entry at the same time. Required when a specific target_entry is provided. Defaults to null.
 * @return array Returns an array of element id/default value pairs. The values are database-ready values, not human readable values (ie: foreign keys, not text, if applicable. In many cases database values for elements are human readable)
 */
function getEntryDefaultsInDBFormat($targetObjectOrFormId, $target_entry = 'new', $keyByIds = false, $dataToBeWritten = null) {

	if($target_entry !== 'new' AND !is_numeric($target_entry)) {
		throw new Exception("Invalid target entry id used for getting entry defaults.");
	}

	$elementsForDefaults = array();
	if(is_a($targetObjectOrFormId, 'formulizeElement')) {
		$elementsForDefaults[] = $targetObjectOrFormId;
		$target_fid = $targetObjectOrFormId->getVar('fid');
	} elseif(is_a($targetObjectOrFormId, 'formulizeForm')) {
		$target_fid = $targetObjectOrFormId->getVar('fid');
	} elseif(is_numeric($targetObjectOrFormId)) {
		$target_fid = intval($targetObjectOrFormId);
	} else {
		throw new Exception("Invalid target object or form id used for getting entry defaults.");
	}

  static $cachedDefaults = array();
  $defaultValueMap = array();
	$targetFidDataHandler = new formulizeDataHandler($target_fid);

	if(empty($elementsForDefaults)) {
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		$formObject = $form_handler->get($target_fid);
		foreach($formObject->getVar('elementsWithData') as $thisElementId) {
			if($elementObject = $element_handler->get($thisElementId)
				AND (
					empty($dataToBeWritten)
					OR !is_array($dataToBeWritten)
					OR !in_array($elementObject->getVar('ele_handle'), array_keys($dataToBeWritten))
				)) {
				$elementsForDefaults[] = $elementObject;
			}
		}
	}

	// For new entries, if there's data we're about to write to the DB, put it into the asynchronous global values while working out a default that
	// depends on other elements, so it can use them even though they're not in DB yet. Then put back what was there, so the next new entry doesn't go by them too.
	$goingByDataToBeWritten = function($workOutDefault) use ($target_entry, $dataToBeWritten) {
		if($target_entry !== 'new' OR empty($dataToBeWritten) OR !is_array($dataToBeWritten)) {
			return $workOutDefault();
		}
		$valuesBefore = $GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'] ?? null;
		$GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'] = $dataToBeWritten;
		try {
			return $workOutDefault();
		} finally {
			if($valuesBefore === null) {
				unset($GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new']);
			} else {
				$GLOBALS['formulize_asynchronousFormDataInDatabaseReadyFormat']['new'] = $valuesBefore;
			}
		}
	};

  foreach($elementsForDefaults as $thisDefaultEle) {

		// key for the return array
		$key = $keyByIds ? $thisDefaultEle->getVar('ele_id') : $thisDefaultEle->getVar('ele_handle');

		// check for dynamic default and use that if there is one
		$elementDynamicDefaultSource = $thisDefaultEle->getVar('ele_dynamicdefault_source');
		$elementDynamicDefaultConditions = $thisDefaultEle->getVar('ele_dynamicdefault_conditions');
		if($elementDynamicDefaultSource AND $elementDynamicDefaultConditions) {

			// get the dynamic default value
			$dynamicDefaultValue = $goingByDataToBeWritten(function() use ($thisDefaultEle, $target_entry) {
				return getDynamicDefaultValue($thisDefaultEle, $target_entry);
			});
			// if there is a value, and either this is a new entry, or for an existing entry the value differs from what's already in the DB, use it
			if($dynamicDefaultValue !== ""
				AND $dynamicDefaultValue !== false
				AND $dynamicDefaultValue !== null
				AND (
					$target_entry === 'new'
					OR ($target_entry AND $dynamicDefaultValue !== $targetFidDataHandler->getElementValueInEntry($target_entry, $thisDefaultEle))
				)
			) {
					$defaultValueMap[$key] = $dynamicDefaultValue;
					continue;
			}
		}

		$ele_type = $thisDefaultEle->getVar('ele_type');
		$elementTypeHandler = xoops_getmodulehandler($ele_type."Element", "formulize");

		// A default that refers to other elements depends on what's in them, so it's different for each entry, and isn't cached.
		if(method_exists($elementTypeHandler, 'elementsInDateSettings') AND $elementTypeHandler->elementsInDateSettings($thisDefaultEle)) {
			$dependentDefault = $goingByDataToBeWritten(function() use ($elementTypeHandler, $thisDefaultEle, $target_entry) {
				return $elementTypeHandler->getDefaultValue($thisDefaultEle, $target_entry);
			});
			if($dependentDefault AND ($target_entry === 'new' OR $dependentDefault !== $targetFidDataHandler->getElementValueInEntry($target_entry, $thisDefaultEle))) {
				$defaultValueMap[$key] = $dependentDefault;
			}
			continue;
		}

		// still here, check for a cached default value first
		if(isset($cachedDefaults[$thisDefaultEle->getVar('ele_id')][$target_entry])) {
    	$defaultValueMap[$key] = $cachedDefaults[$thisDefaultEle->getVar('ele_id')][$target_entry];
			continue;
		}

		// still here, get the default value the regular way
    $defaultTextToWrite = "";
		$defaultTextToWrite = $elementTypeHandler->getDefaultValue($thisDefaultEle, $target_entry);

		// if there's no value, or it's an existing entry and the default matches the DB
    if($defaultTextToWrite === ""
			OR $defaultTextToWrite === false
			OR $defaultTextToWrite === null
			OR (
				$target_entry
				AND $target_entry !== 'new'
				AND $defaultTextToWrite === $targetFidDataHandler->getElementValueInEntry($target_entry, $thisDefaultEle)
			)) {
				continue;
		}

		// otherwise, catalogue this default value
		$cachedDefaults[$thisDefaultEle->getVar('ele_id')][$target_entry] = $defaultTextToWrite;
    $defaultValueMap[$key] = $defaultTextToWrite;
  }

	return $defaultValueMap;
}

/**
 * This function determines which view entry screen should be displayed based on the current screen state and form configuration.
 *
 * @param object $screen The screen object
 * @param int $fid The form ID
 * @return int The screen ID to use for viewing entries
 */
function determineViewEntryScreen($screen, $fid) {
    if($screen AND is_a($screen, 'formulizeListOfEntriesScreen')) {
        $screen_handler = xoops_getmodulehandler('screen', 'formulize');
        $form_handler = xoops_getmodulehandler('forms', 'formulize');
        if(isset($_POST['overridescreen']) AND $_POST['overridescreen'] AND is_numeric($_POST['overridescreen'])) {
            return intval($_POST['overridescreen']);
        } elseif($screen AND $screen->getVar('viewentryscreen') AND $screen->getVar('viewentryscreen') != 'none') {
            return intval($screen->getVar('viewentryscreen'));
        } else {
            $form_handler = xoops_getmodulehandler('forms', 'formulize');
            if($formObject = $form_handler->get($fid)) {
                return $formObject->getVar('defaultform');
            }
        }
    }
    if($screen AND is_a($screen, 'formulizeTemplateScreen')) {
        if(isset($_POST['formulize_renderedEntryScreen']) AND is_numeric($_POST['formulize_renderedEntryScreen'])) {
            return intval($_POST['formulize_renderedEntryScreen']);
        } elseif(isset($_POST['overridescreen']) AND $_POST['overridescreen'] AND is_numeric($_POST['overridescreen'])) {
            return intval($_POST['overridescreen']);
        } else {
            $form_handler = xoops_getmodulehandler('forms', 'formulize');
            if($formObject = $form_handler->get($fid)) {
                return $formObject->getVar('defaultform');
            }
        }
    }
    return false;
}

/**
 * The entry a view entry screen should show, when that screen is on a different form from the
 * list the entry was picked from. The screen shows the first entry in the picked entry's dataset
 * that belongs to the screen's form. Full screen and the drawer both open entries through this.
 *
 * @param int $frid The relationship the list is using
 * @param int $fid The list's form, which the entry belongs to
 * @param int|string $entryId The entry picked in the list
 * @param object $screen The view entry screen
 * @return int|string The entry to show in the screen, or $entryId unchanged if the screen is on the list's form
 */
function determineViewEntryScreenEntryId($frid, $fid, $entryId, $screen) {
    $screenFid = $screen->getVar('fid');
    if($screenFid == $fid) {
        return $entryId;
    }
    $dataSetEntries = checkForLinks($frid, array($fid), $fid, array($fid=>array($entryId))); // returns array of the forms and entries in the dataset
    if(in_array($screenFid, $dataSetEntries['fids'])) {
        $entryId = $dataSetEntries['entries'][$screenFid][0]; // first entry for the screen's form, in this dataset - see formdisplay.php for more detailed example of usage of checkforlinks
    } elseif(isset($dataSetEntries['sub_fids']) AND in_array($screenFid, $dataSetEntries['sub_fids'])) {
        throw new Exception('Cannot yet determine the correct subform entry to display in the alternate form display screen specified in the list\'s settings.');
    }
    return $entryId;
}

/**
 * @return string JavaScript function to check for Chrome browser and set autocomplete attribute to prevent autofill issues
 */
function checkForChrome() {

return "
function setAutocompleteFalse() {
    jQuery('.formulize_autocomplete').attr('autocomplete','chrome-is-the-new-ie');
}

function checkForChrome() {
    // Thanks to https://stackoverflow.com/questions/4565112/javascript-how-to-find-out-if-the-user-browser-is-chrome/13348618#13348618
    // See also https://bugs.chromium.org/p/chromium/issues/detail?id=468153#c164
    // please note,
    // that IE11 now returns undefined again for window.chrome
    // and new Opera 30 outputs true for window.chrome
    // but needs to check if window.opr is not undefined
    // and new IE Edge outputs to true now for window.chrome
    // and if not iOS Chrome check
    // so use the below updated condition
    var isChromium = window.chrome;
    var winNav = window.navigator;
    var vendorName = winNav.vendor;
    var isOpera = typeof window.opr !== 'undefined';
    var isIEedge = winNav.userAgent.indexOf('Edge') > -1;
    var isIOSChrome = winNav.userAgent.match('CriOS');

    if (isIOSChrome) {
       // is Google Chrome on IOS
       setAutocompleteFalse();
    } else if(
      isChromium !== null &&
      typeof isChromium !== 'undefined' &&
      vendorName === 'Google Inc.' &&
      isOpera === false &&
      isIEedge === false
    ) {
       // is Google Chrome
       setAutocompleteFalse();
    } else {
       // not Google Chrome
    }
}";

}

/**
 * This function recursively copies all files and directories from a source location to a destination location.
 *
 * @param string $src Source directory path
 * @param string $dst Destination directory path
 * @return void
 *
 * @see https://stackoverflow.com/questions/2050859/copy-entire-contents-of-a-directory-to-another-using-php
 * Also gimmicklessgpt at gmail dot com found at https://www.php.net/manual/en/function.copy.php#91010
 */
function recurse_copy($src,$dst) {
    $dir = opendir($src);
    if(!file_exists($dst)) { @mkdir($dst); }
    while(false !== ( $file = readdir($dir)) ) {
        if (( $file != '.' ) && ( $file != '..' )) {
            if ( is_dir($src . '/' . $file) ) {
                recurse_copy($src . '/' . $file,$dst . '/' . $file);
            }
            else {
                copy($src . '/' . $file,$dst . '/' . $file);
            }
        }
    }
    closedir($dir);
}

/**
 * This function updates multipage templates by copying the element template to elementtemplate1 and elementtemplate2 files to ensure multipage templates are up to standard.
 *
 * @param object $screen The screen object to update templates for
 * @return void
 */
function updateMultipageTemplates($screen) {
    $path = XOOPS_ROOT_PATH."/modules/formulize/templates/screens/".$screen->getVar('theme')."/".$screen->getVar('sid')."/";
    $fileMappings = array(
        'elementtemplate'=>array(
            'elementtemplate1',
            'elementtemplate2'
        )
    );
    foreach($fileMappings as $oldFile=>$newFiles) {
        if(file_exists($path.$oldFile.'.php')) {
            foreach($newFiles as $newFile) {
                if(!file_exists($path.$newFile.'.php')) {
                    if(!copy($path.$oldFile.'.php', $path.$newFile.'.php')) {
                        exit("Could not copy $oldFile to $newFile for screen ".$screen->getVar('sid').". Please notify the webmaster or contact info@formulize.org for assistance.");
                    }
                }
            }
            unlink($path.$oldFile.'.php');
        }
    }
}

/**
 * This function determines whether the current user agent string indicates a mobile device by checking against various mobile device patterns.
 *
 * @return bool True if user agent is a mobile client, false otherwise
 */
function userHasMobileClient() {
    $useragent=$_SERVER['HTTP_USER_AGENT'];
    if(preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i',$useragent)||preg_match('/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i',substr($useragent,0,4))) {
        return true;
    }
    return false;
}

/**
 * Set up parent form values in POST and return entry ID
 *
 * This function handles the setup of parent form values when navigating back
 * through multipage forms. It processes the go_back_entry values and sets
 * appropriate POST variables for parent form navigation.
 *
 * This function reads the go_back values from POST and sets up parent entries in POST, which are used as a flag in key situations.
 * This funky behaviour is a side effect of the minimal controller architecture in Formulize, and the functions like displayEntries handling behaviours themselves.
 * The Go Back form, which is setup with the legacy form screen submit buttons, normally would include the parent entries however they are missing when a multipage form does a Go Back operation
 * The list screens check if they need to do this, and call this function if so
 * Multipage screens check for this too, and call this function
 * Essentially, this is a replacement for the Go Back form (in case the parent values that it sets are not present in POST already)
 *
 * @return string The active entry ID that should be displayed
 */
function setupParentFormValuesInPostAndReturnEntryId() {
    $go_back_entry = strstr($_POST['go_back_entry'], ',') ? explode(',',$_POST['go_back_entry']) : array($_POST['go_back_entry']);
    $lastKey = count($go_back_entry)-1;
    $_POST['parent_entry'] = $_POST['go_back_entry'];
    $_POST['parent_form'] = $_POST['go_back_form'];
    $_POST['parent_page'] = $_POST['go_back_page'];
    $_POST['parent_subformElementId'] = $_POST['go_back_subformElementId'];
    unset($_POST['go_back_form']);
    unset($_POST['go_back_entry']);
    unset($_POST['go_back_page']);
    unset($_POST['goto_sfid']);
    unset($_POST['sub_fid']);
    return $go_back_entry[$lastKey];
}

/**
 * This function identifies entries in a form that do not have ownership information in the entry_owner_groups table and repairs this information based on the creator's current group memberships.
 *
 * @param int $fid The form ID
 * @return void
 */
function repairEOGTable($fid) {
    //check to see if there are entries in the form which
    //do not appear in the entry_owner_groups table. If so, it finds the
    // owner/creator of the entry and calls setEntryOwnerGroups() which inserts the
    //first, get the form ids and handles.
    if($fid = intval($fid)) {
        global $xoopsDB;
        $form_handler = xoops_getmodulehandler('forms','formulize');
        $formObject = $form_handler->get($fid);
        $form_handle = $formObject->getVar('form_handle');
        $missingEntries=q("SELECT main.entry_id,main.creation_uid From " . $xoopsDB->prefix("formulize_".$form_handle) . " as main WHERE NOT EXISTS(
        SELECT 1 FROM " . $xoopsDB->prefix("formulize_entry_owner_groups") . " as eog WHERE eog.fid=$fid and eog.entry_id=main.entry_id )");
        //now we got the missing entries in the form and the users who created them.
        $data_handler = new formulizeDataHandler($fid);
        foreach ($missingEntries as $entry){
            if (!$groupResult = $data_handler->setEntryOwnerGroups($entry['creation_uid'],$entry['entry_id'],true)) {
                print "ERROR: failed to write the entry ownership information to the database.<br>";
            }
        }
        return $missingEntries;
    } else {
        error_log('Formulize error: invalid fid passed to repairEOGTable');
    }
}

/**
 * Get the user's IANA timezone name for a user object or a numeric timezone offset
 * Note: User profiles store timezones with spaces instead of underscores for readability
 * Fallback to server timezone for users without a timezone set, and then to UTC if the server timezone is not set. If a numeric offset is provided that doesn't match a known timezone, will also fall back to UTC.
 * @param object|null $userObjectOrTZOffsetNumber - optional user object to get the timezone for, or a numeric offset. If not provided, will use the global $xoopsUser. If numeric will attempt a standard conversion.
 * @return string The timezone string
 */
function formulize_getIANATimezone($userObjectOrTZOffsetNumber=null) {
	$tz = $userObjectOrTZOffsetNumber;
	// if no numeric value passed in, assume user object and try to get their proper timezone
	if(!is_numeric($tz)) {
		global $xoopsUser, $xoopsConfig;
		$profile_handler = xoops_getmodulehandler('profile', 'profile');
		$userObject = is_object($userObjectOrTZOffsetNumber) ? $userObjectOrTZOffsetNumber : $xoopsUser;
		$uid = $userObject ? $userObject->getVar('uid') : 0;
		$profileTz = $userObject ? $userObject->getVar('timezone_offset') : "";
		if ($uid AND $profile = $profile_handler->get($uid)) {
			$profileTz = str_replace(' ', '_', $profile->getVar('timezone'));
		}
		$tz = $profileTz ? $profileTz : ($userObject ? $userObject->getVar('timezone_offset') :  $xoopsConfig['server_TZ']);
	}
	// if we have a numeric value, convert it to a timezone name
	if(is_numeric($tz)) {
		$tzNames = array(
			'-12' => 'Etc/GMT+12',
			'-11' => 'Pacific/Pago Pago',
			'-10' => 'Pacific/Honolulu',
			'-9.5' => 'Pacific/Marquesas',
			'-9' => 'America/Anchorage',
			'-8' => 'America/Vancouver',
			'-7' => 'America/Edmonton',
			'-6' => 'America/Winnipeg',
			'-5' => 'America/Toronto',
			'-4' => 'America/Halifax',
			'-3.5' => 'America/St Johns',
			'-3' => 'America/Argentina/Buenos Aires',
			'-2' => 'Atlantic/South Georgia',
			'-1' => 'Atlantic/Azores',
			'0' => 'UTC',
			'1' => 'Europe/Paris',
			'2' => 'Africa/Cairo',
			'3' => 'Europe/Moscow',
			'3.5' => 'Asia/Tehran',
			'4' => 'Asia/Dubai',
			'4.5' => 'Asia/Kabul',
			'5' => 'Asia/Karachi',
			'5.5' => 'Asia/Kolkata',
			'6' => 'Asia/Dhaka',
			'6.5' => 'Asia/Yangon',
			'7' => 'Asia/Bangkok',
			'8' => 'Asia/Shanghai',
			'9' => 'Asia/Tokyo',
			'9.5' => 'Australia/Darwin',
			'10' => 'Australia/Sydney',
			'10.5' => 'Australia/Lord Howe',
			'11' => 'Pacific/Guadalcanal',
			'12' => 'Pacific/Auckland',
			'13' => 'Pacific/Apia',
			'14' => 'Pacific/Kiritimati',
		);
		if(isset($tzNames[$tz])) {
			return $tzNames[$tz];
		} else {
			error_log("Formulize error: unrecognized numeric timezone offset ($tz) for user $uid. Defaulting to UTC.");
			return 'UTC';
		}
	} else {
		return $tz;
	}
}

/**
 * Get the user offset from the server timezone in seconds, taking into account daylight savings time if applicable.
 * @param object|null $userObject - optional user object to get the timezone for. If not provided, will use the global $xoopsUser
 * @param int|null $timestamp - optional timestamp to calculate the offset for. Assumes timestamp provided is accurate based on the server timezone, ie: is a UTC timestamp representing a moment that we care about in the server timezone (this is because string representations of server time may/will have been converted by PHP to UTC through use of strtotime - yuck!). If not provided, will use the current time.
 * @return int The offset in seconds from the server timezone to the user's timezone, including daylight savings adjustment if applicable
 */
function formulize_getUserServerOffsetSecs($userObject=null, $timestamp=null) {
	global $xoopsConfig, $xoopsUser;
	$userObject = is_object($userObject) ? $userObject : $xoopsUser;
	$timestamp = $timestamp ? $timestamp : time();
	$userTimeZone = formulize_getIANATimezone($userObject);
	$serverTimeZone = formulize_getIANATimezone($xoopsConfig['server_TZ']);
	$serverTZPlusMinus = intval($xoopsConfig['server_TZ']) >= 0 ? '+' : (substr($xoopsConfig['server_TZ'], 0, 1) == '-' ? '' : '-');
	$timestamp = '@'.strtotime(date('Y-m-d H:i:s', $timestamp).' '.$serverTZPlusMinus.intval($xoopsConfig['server_TZ'])); // need to construct new timestamp with the tz offset included, and @ sign in front so PHP dateTime will understand it - necessary to correct for prior conversions to UTC that may have been involved in the production of the timestamps from strings with strtotime
	$dt = new DateTime($timestamp);
	$dt->setTimezone(new DateTimeZone($serverTimeZone));
	$serverOffset = $dt->getOffset();
	$dt->setTimezone(new DateTimeZone($userTimeZone));
	$userOffset = $dt->getOffset();
	return $userOffset - $serverOffset;
}

/**
 * Get the user offset from UTC in seconds, taking into account daylight savings time if applicable.
 * @param object|null $userObject - optional user object to get the timezone for. If not provided, will use the global $xoopsUser
 * @param int|null $timestamp - optional timestamp to calculate the offset for. If not provided, will use the current time.
 * @return int The offset in seconds from UTC to the user's timezone, including daylight savings adjustment if applicable for the timestamp used
 */
function formulize_getUserUTCOffsetSecs($userObject=null, $timestamp=null) {
	global $xoopsUser;
	$userObject = is_object($userObject) ? $userObject : $xoopsUser;
	$timestamp = $timestamp ? $timestamp : time();
	$dt = new DateTime('@'.$timestamp);
	$dt->setTimezone(new DateTimeZone(formulize_getIANATimezone($userObject)));
	return $dt->getOffset();
}

/**
 * Returns true or false indicating if the forms are part of the relationship and are connected by common value
 *
 * @param int $frid The ID of the form relationship
 * @param array $fids An array of the two form IDs that we're looking for in the relationship
 * @return boolean Whether the forms are connected by common value in the specified relationship
 */
function oneToOneRelationshipLinkBasedOnCommonValue($frid, $fids) {
	global $xoopsDB;
	// remake fids so we're sure the keys are zero and one
	$cleanFids = array();
	foreach($fids as $fid) {
		$cleanFids[] = intval($fid);
	}
	$frid = intval($frid);
	$sql = "SELECT fl_id FROM ".$xoopsDB->prefix('formulize_framework_links')."
		WHERE (
			(fl_form1_id = {$cleanFids[0]} AND fl_form2_id = {$cleanFids[1]})
			OR (fl_form1_id = {$cleanFids[1]} AND fl_form2_id = {$cleanFids[0]})
		)
		AND fl_frame_id = $frid
		AND fl_relationship = 1
		AND fl_common_value = 1
		LIMIT 0,1";
	if($res = $xoopsDB->query($sql)) {
		if($row = $xoopsDB->fetchRow($res)) {
			return true;
		}
	}
	return false;
}

/**
 * Generate a SQL snippet that will exclude the specified entry, if the SQL is being generated to select from the form the entry belongs to, and if we're doing this under the auspices of a linked element that does not allow self-reference
 *
 * @param int $entry_id The id of the entry we're excluding
 * @param int $fid The id of the form to which the entry belongs
 * @param int $sourceFid The id of a form the intended SQL is selecting from
 * @param array $ele_value The ele_value settings for the element, ie: the settings from the Options in the admin UI
 * @param string $tableAlias Optional. The alias of the table we're selecting from in the SQL query. Defaults to t1.
 * @return string The SQL generated or an empty string if no exclusion required
 */
function generateSelfReferenceExclusionSQL($entry_id, $fid, $sourceFid, $ele_value, $tableAlias='t1') {
	$selfReferenceExclusion = "";
	if(is_numeric($entry_id) AND $fid == $sourceFid AND (!isset($ele_value['selfreference']) OR $ele_value['selfreference'] != 1)) {
		$selfReferenceExclusion = " AND ($tableAlias.entry_id != $entry_id) ";
	}
	return $selfReferenceExclusion;
}

/**
 * Return the operator found at the start of a string, if any
 *
 * @param string $string The string we are looking at
 * @return string The operator found. Return empty string if there is no operator. Returns false if the string is not a string.
 */
function extractOperatorFromString($string) {
	if(!is_string($string)) { return false; }
	$firstTwo = substr($string, 0, 2);
	if($firstTwo == '!=' OR $firstTwo == '<=' OR $firstTwo == '>=') {
		return $firstTwo;
	}
	$firstOne = substr($string, 0, 1);
	if($firstOne == '=' OR $firstOne == '>' OR $firstOne == '<' OR $firstOne == '!') {
		return $firstOne;
	}
	return '';
}

/**
 * Writes code to a file in the modules/formulize/code folder
 *
 * @param string filename The name of the file we're writing to
 * @param string code The contents to write to the file
 * @return bool True/False depending how the writing operation went. If code is empty then returns true. If filename is empty, return false
 */
function formulize_writeCodeToFile($filename, $code) {
	if(!$filename) {
		return false;
	}
	$result = true;
	if($code) {
		$result = file_put_contents(XOOPS_ROOT_PATH.'/modules/formulize/code/'.$filename, $code);
	}
	return $result;
}

/**
 * Handle special character conversion in strings, when the string needs special characters to work inside a DB query
 * Note the strange reversion of &amp; to &, which is part of the icms htmlspecialchars method, which is done to allow strings
 * to be sent through it multiple times without nested htmlspecialchars conversions going on.
 * Text elements and possibly others store data in the database currently with this conversion applied. So when querying the DB the search terms
 * need this conversion applied in order to work.
 * Originally, Formulize stored user data with special characters in the DB. This will change. When it changes, this function is not needed. Until then, it is needed.
 * At the right time, this function will be modified to simply return the strings that are passed to it, without modification.
 *
 * @param string $string - the string to be converted
 * @return string The string with characters converted to special chars
 */
function convertStringToUseSpecialCharsToMatchDB($string) {
	if(is_string($string) AND !is_numeric($string)) {
		$string = str_replace('&amp;', '&', htmlspecialchars($string));
	}
	return $string;
}

/**
 * Check if the 'revision history on for all forms' preference is set
 *
 * @return bool Returns true if it is on, and false if it is not
 */
function formulizeRevisionsForAllFormsIsOn() {
	$module_handler = xoops_gethandler('module');
	$config_handler = xoops_gethandler('config');
	$formulizeModule = $module_handler->getByDirname("formulize");
	$formulizeConfig = $config_handler->getConfigsByCat(0, $formulizeModule->getVar('mid'));
	return $formulizeConfig['formulizeRevisionsForAllForms'] ? true : false;
}

/**
 * Check if an element stores multiple values, and return necessary metadata for adapting the search operation if so.
 *
 * @param int|string|object $elementIdentifier - either an element id, or handle, or object
 * @param string $operator - the operator being used in the search. Only LIKE, NOT LIKE, <=>, = and != trigger this behaviour
 * @return array|boolean Returns an array of the necessary AND/OR value to use in a search of the multiple values, and the operator to use. Keys are 'andOr' and 'operator'. Returns false if the target element does not have multiple values, or the operator is not suitable for searching multiple values, or if the elementIdentifier is invalid.
 */
function mustMatchOneOfMultiplePossibleValuesInElement($elementIdentifier, $operator) {
	$returnValue = false;
	if(!$element = _getElementObject($elementIdentifier) OR !$operator) {
		return $returnValue;
	}
	$allowableOperators = array('=', '!=', '<=>', 'LIKE', 'NOT LIKE');
	if($element->canHaveMultipleValues
		AND !$element->isLinked
		AND in_array($operator, $allowableOperators)) {
			$returnValue = array(
			'andOr' => (($operator == "!=" OR $operator == "NOT LIKE") ? "AND" : "OR"),
			'operator' => ($operator == "!=" ? "NOT LIKE" : (($operator == "=" OR $operator == "<=>") ? "LIKE" : $operator))
		);
	}
	return $returnValue;
}

/**
 * Create the markup for the page selector used at the bottom of lists of entries, and on subform elements that page paging
 *
 * @param string $jsFunctionName - the name of the javascript function to trigger when the user clicks on a page number
 * @param int $numberPerPage - the number of entries per page
 * @param int $currentPageFirstRecord - the ordinal number of the first record on the current page, ie: 11 if there are five entries per page and the current page is 3
 * @param int $firstDisplayPage - the first number that is shown in the pager, if the user is deep into a long series of pages, this won't be 1
 * @param int $lastDisplayPage - the last number that is shown in the pager, if the user is in the middle of a long series of pages, this won't be the last page
 * @param int $numberOfPages - the total number of pages, will be equal to the readable number of the last page
 * @param string $entriesPerPageSelector - the markup for the entries per page selector, only used by lists of entries
 * @return string The markup for the pager
 */
function formulize_buildPageNavMarkup($jsFunctionName, $numberPerPage, $currentPageFirstRecord, $firstDisplayPage, $lastDisplayPage, $numberOfPages, $entriesPerPageSelector=null) {

	$pageNav = "<div class=\"formulize-page-navigation\">";
	$pageNav .= $entriesPerPageSelector ? "<span class=\"page-navigation-label\">". $entriesPerPageSelector."</span>" : "";
	if ($currentPageFirstRecord > 1) {
		$pageNav .= "<a href=\"\" class=\"page-navigation-prev\" onclick=\"javascript:$jsFunctionName('".($currentPageFirstRecord - $numberPerPage)."');return false;\">"._AM_FORMULIZE_LOE_PREVIOUS."</a>";
	} else {
				$pageNav .= "<span>"._AM_FORMULIZE_LOE_PREVIOUS."</span>";
	}
	if($firstDisplayPage > 1) {
		$pageNav .= "<a href=\"\" onclick=\"javascript:$jsFunctionName('0');return false;\">1</a><span class=\"page-navigation-skip\">—</span>";
	}
	for($i = $firstDisplayPage; $i <= $lastDisplayPage; $i++) {
		$thisPageStart = ($i * $numberPerPage) - $numberPerPage;
		if($thisPageStart == $currentPageFirstRecord) {
			$pageNav .= "<a href=\"\" class=\"page-navigation-active\" onclick=\"javascript:$jsFunctionName('$thisPageStart');return false;\">$i</a>";
		} else {
			$pageNav .= "<a href=\"\" onclick=\"javascript:$jsFunctionName('$thisPageStart');return false;\">$i</a>";
		}
	}
	$lastPageStart = ($numberOfPages * $numberPerPage) - $numberPerPage;
	if($lastDisplayPage < $numberOfPages) {
		$pageNav .= "<span class=\"page-navigation-skip\">—</span><a href=\"\" onclick=\"javascript:$jsFunctionName('$lastPageStart');return false;\">" . $numberOfPages . "</a>";
	}
	if ($currentPageFirstRecord < $lastPageStart) {
		$pageNav .= "<a href=\"\" class=\"page-navigation-next\" onclick=\"javascript:$jsFunctionName('".($currentPageFirstRecord + $numberPerPage)."');return false;\">"._AM_FORMULIZE_LOE_NEXT."</a>";
	} else {
		$pageNav .= "<span>"._AM_FORMULIZE_LOE_NEXT."</span>";
	}
	$pageNav .= "</div>";
	return $pageNav;
}

/**
 * Find the first application for a given form.
 *
 * @param mixed $form_id_or_object - the form id number of a formulize form object
 * @param bool $returnObject - a flag to indicate if the application object should be returned. Default is to return just the ID number of the application.
 * @return mixed Returns the ID number of the first application the form belongs to, if any, or the application object if returnObject was true. Returns false if form id or object was invalid, and null if there is no application for the form.
 */
function formulize_getFirstApplicationForForm($form_id_or_object, $returnObject = false) {
	$firstApp = false;
	$applications_handler = xoops_getmodulehandler('applications', 'formulize');
	$formId = $form_id_or_object;
	if(is_object($form_id_or_object) AND is_a($form_id_or_object, 'formulizeForm')) {
		$formId = $form_id_or_object->getVar('fid');
	}
	if(is_numeric($formId) AND $formId) {
		$firstApp = null;
		if($apps = $applications_handler->getApplicationsByForm($formId)) {
			if(is_array($apps) AND count($apps)>0) {
				$firstApp = $returnObject ? $apps[key($apps)] : $apps[key($apps)]->getVar('appid');
			}
		}
	}
	return $firstApp;
}

/**
 * Find the first application that both forms are part of, or if none, first application for the first form.
 *
 * @param mixed $first_form_id_or_object - the form id number of a formulize form object of the first form
 * @param mixed $second_form_id_or_object - the form id number of a formulize form object of the first form
 * @param bool $returnObject - a flag to indicate if the application object should be returned. Default is to return just the ID number of the application.
 * @return mixed Returns the ID number of the first application that both forms belong to, if any, otherwise the first application the first form belongs to. Returns the application object if $returnObject was true. Returns false if form ids or objects were invalid, and null if there is no application for the form.
 */
function formulize_getFirstApplicationForBothForms($first_form_id_or_object, $second_form_id_or_object, $returnObject = false) {
	$applications_handler = xoops_getmodulehandler('applications', 'formulize');
	$firstFormId = $first_form_id_or_object;
	if(is_object($first_form_id_or_object) AND is_a($first_form_id_or_object, 'formulizeForm')) {
		$firstFormId = $first_form_id_or_object->getVar('fid');
	}
	$firstAppIds = array();
	if(is_numeric($firstFormId) AND $firstFormId) {
		if($firstApps = $applications_handler->getApplicationsByForm($firstFormId)) {
			foreach($firstApps as $i=>$thisApp) {
				$firstAppIds[$i] = $thisApp->getVar('appid');
			}
		}
	} else {
		return false;
	}
	$secondFormId = $second_form_id_or_object;
	if(is_object($second_form_id_or_object) AND is_a($second_form_id_or_object, 'formulizeForm')) {
		$secondFormId = $second_form_id_or_object->getVar('fid');
	}
	$secondAppIds = array();
	if(is_numeric($secondFormId) AND $secondFormId) {
		if($secondApps = $applications_handler->getApplicationsByForm($secondFormId)) {
			foreach($secondApps as $i=>$thisApp) {
				$secondAppIds[$i] = $thisApp->getVar('appid');
			}
		}
	} else {
		return false;
	}
	if(empty($firstAppIds)) {
		return null;
	} else {
		if(empty($secondAppIds)) {
			return $returnObject ? $firstApps[key($firstAppIds)] : $firstAppIds[key($firstAppIds)];
		} elseif($intersection = array_intersect($firstAppIds, $secondAppIds)) { // array_intersect preserves keys
			return $returnObject ? $firstApps[key($intersection)] : $intersection[key($intersection)];
		} else {
			return $returnObject ? $firstApps[key($firstAppIds)] : $firstAppIds[key($firstAppIds)];
		}
	}
}

/**
 * Check if two elements are actually linked to each other
 *
 * @param int|string|object $element1Identifier - element id, handle or object for the first element
 * @param int|string|object $element2Identifier - element id, handle or object for the second element
 * @return boolean Return true or false, depending if the elements are linked to each other or not
 */
function elementsAreLinked($element1Identifier, $element2Identifier) {
	if($element1 = _getElementObject($element1Identifier)
		AND $element2 = _getElementObject($element2Identifier)
		AND (
			$element1->getVar('ele_handle') == sourceHandleForElement($element2)
			OR $element2->getVar('ele_handle') == sourceHandleForElement($element1)
		)) {
			return true;
	}
	return false;
}

/**
 * Find the element handle of the source element for a linked element
 *
 * @param int|string|object $elementIdentifier - element id, handle or object for the element
 * @return string|boolean Return the element handle of the source of the link, or false if the element is not linked
 */
function sourceHandleForElement($elementIdentifier) {
	$sourceHandle = false;
	if($element = _getElementObject($elementIdentifier)) {
    $ele_value = $element->getVar('ele_value');
		if($element->isLinked AND empty($ele_value['snapshot'])) {
        $element_handler = xoops_getmodulehandler('elements','formulize');
        if($sourceElement = $element_handler->get(getSourceElementHandleForLinkedElement($element))) {
        	$sourceHandle = $sourceElement->getVar('ele_handle');
				}
    }
	}
  return $sourceHandle;
}

/**
 * Given a form id, this function returns the default screen that applies for the given user.
 * Takes users permission and form settings into account. Users may not have permission to see multiple entries.
 * Forms may not be set to support multiple entries.
 *
 * @param int|object $formID_or_formObject - The form id or object we're checking
 * @return int Returns the screen id if one is found. Returns 0 if no screen found.
 */
function determineScreenForUserFromFid($formID_or_formObject) {
	$screenId = 0;
	if(is_a($formID_or_formObject, 'formulizeForm')) {
		$formObject = $formID_or_formObject;
	} elseif(is_numeric($formID_or_formObject)) {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
  	$formObject = $form_handler->get($formID_or_formObject);
	}
	if($formObject) {
		global $xoopsUser;
		$groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
		$gperm_handler = xoops_gethandler('groupperm');
		$singleEntryMetadata = getSingle($formObject->getVar('fid'), ($xoopsUser ? $xoopsUser->getVar('uid') : 0)); // returns array with flag and entry as keys
		$singleEntry = $singleEntryMetadata['flag'];
		if ((!$singleEntry AND $xoopsUser) // logged in users see the list for multi-entry-per-user forms
			OR $gperm_handler->checkRight("view_globalscope", $formObject->getVar('fid'), $groups, getFormulizeModId()) // users with global scope see the list
			OR ($singleEntry != 'group' AND $gperm_handler->checkRight("view_groupscope", $formObject->getVar('fid'), $groups, getFormulizeModId())) // users with groupscope see the list, unless it's a one-entry-per-group form
		) {
			$screenId = intval($formObject->getVar('defaultlist'));
		} else {
			$screenId = intval($formObject->getVar('defaultform'));
		}
	}
	return $screenId;
}

/**
 * Check if MCP Server is enabled in Formulize preferences
 *
 * @return bool True if MCP server is enabled, false otherwise
 */
function isMCPServerEnabled() {
    global $xoopsModuleConfig;

    // If we're in the Formulize module context
    if (isset($xoopsModuleConfig['formulizeMCPServerEnabled'])) {
        return $xoopsModuleConfig['formulizeMCPServerEnabled'] == 1 ? true : false;
    }

    // Fallback: get config directly
    $config_handler = xoops_gethandler('config');
    $formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());

    return isset($formulizeConfig['formulizeMCPServerEnabled']) && $formulizeConfig['formulizeMCPServerEnabled'] == 1;
}

/**
 * Check if the embedded AI Assistant is enabled in Formulize preferences
 *
 * This preference is independent of the MCP Server preference. The embedded assistant
 * authenticates via the user's PHP session, so it controls its own access surface.
 *
 * @return bool True if the AI Assistant is enabled, false otherwise
 */
function isAIAssistantEnabled() {
    global $xoopsUser, $xoopsModuleConfig;

    if (isset($xoopsModuleConfig['formulizeAIAssistantEnabled'])) {
        $enabled = $xoopsModuleConfig['formulizeAIAssistantEnabled'] == 1;
        $allowedGroups = isset($xoopsModuleConfig['formulizeAIAssistantGroups'])
            ? $xoopsModuleConfig['formulizeAIAssistantGroups'] : array();
    } else {
        $config_handler = xoops_gethandler('config');
        $formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
        $enabled = isset($formulizeConfig['formulizeAIAssistantEnabled'])
            && $formulizeConfig['formulizeAIAssistantEnabled'] == 1;
        $allowedGroups = isset($formulizeConfig['formulizeAIAssistantGroups'])
            ? $formulizeConfig['formulizeAIAssistantGroups'] : array();
    }

    if (!$enabled) {
        return false;
    }

    if (empty($allowedGroups)) {
        return false;
    }

    $userGroups = $xoopsUser ? $xoopsUser->getGroups() : array();
    return (bool) array_intersect($userGroups, $allowedGroups);
}

/**
 * Check if the Public API is enabled in Formulize preferences
 *
 * @return bool True if the Public API is enabled, false otherwise
 */
function isPublicAPIEnabled() {
    global $xoopsModuleConfig;

    if (isset($xoopsModuleConfig['formulizePublicAPIEnabled'])) {
        return $xoopsModuleConfig['formulizePublicAPIEnabled'] == 1 ? true : false;
    }

    $config_handler = xoops_gethandler('config');
    $formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());

    return isset($formulizeConfig['formulizePublicAPIEnabled']) && $formulizeConfig['formulizePublicAPIEnabled'] == 1;
}

/**
 * The URL to use when this server needs to make an HTTP request to itself.
 *
 * Inside Docker the port in XOOPS_URL is the host to container mapping (8080 by default, but
 * configurable so several copies of Formulize can run at once). That mapping means nothing
 * from inside the container, so it has to be discarded or the request never arrives. Outside
 * Docker XOOPS_URL is used exactly as it stands.
 *
 * @param string $path An absolute path to append, eg. /formulize-public-api/v1/status
 * @return string The URL to request
 */
function formulize_selfRequestUrl($path = '') {
    $base = XOOPS_URL;
    if(file_exists('/.dockerenv') AND preg_match('~^(https?://(?:localhost|127\.0\.0\.1)):\d+(.*)$~', XOOPS_URL, $urlParts)) {
        $base = $urlParts[1].$urlParts[2];
    }
    return $base.$path;
}

/**
 * Remember what the last Authorization header passthrough probe found.
 *
 * Kept in the session rather than the database because it is a fact about the server, not
 * about the site: it is cheap to establish again, it is only ever shown to an administrator,
 * and an answer that goes stale on its own is exactly what is wanted here. See
 * formulize_authHeaderPassthrough() for why any of this exists.
 *
 * @param bool $passedThrough What the probe found
 * @return bool The value recorded
 */
function formulize_recordAuthHeaderPassthrough($passedThrough) {
    $_SESSION['formulize_authHeaderPassthrough'] = (bool) $passedThrough;
    $_SESSION['formulize_authHeaderPassthroughTime'] = time();
    return $_SESSION['formulize_authHeaderPassthrough'];
}

/**
 * Whether this server passes the Authorization header through to PHP.
 *
 * Some server configurations, notably CGI and some FastCGI setups, strip it unless they are
 * explicitly told to pass it through, and both features that authenticate with an API key then
 * fail in a way that names something other than the cause. The Public API carries on working
 * for session and anonymous callers, so nothing looks broken, but every key silently
 * authenticates as nobody and the caller is refused with a permission error - which sends
 * whoever is debugging it looking at groups and permissions, the one place the problem is not.
 * The MCP Server preference simply refuses to stay on, because its enable check treats the
 * header as a precondition and there is no other way for an external client to sign in. Hence
 * going to this much trouble to say it out loud.
 *
 * The probe goes to the Public API's status endpoint, but what it establishes is a property of
 * the server, so it is equally the answer for MCP: same Apache, same request, and the status
 * endpoint answers whether or not the Public API preference itself is on.
 *
 * It cannot be answered from inside an ordinary page request, because the administrator's
 * browser does not send an Authorization header. The only way to find out is to have the
 * server send one to itself, which is what this does, reading back the
 * authorization_header_received flag that the Public API status endpoint reports.
 *
 * Two details make the answer trustworthy. The status endpoint reads the header with
 * formulize_publicApiGetAuthorizationHeader(), the same function the authenticator uses, so
 * this cannot report success on a server where a real API key would fail. And it uses the
 * status endpoint's enable check path, which is exempt from the Public API preference, so the
 * answer is available even while the API is switched off.
 *
 * The result is cached for a few minutes, because this is an HTTP round trip and the answer
 * only changes when someone edits the server configuration. The cache expiring on its own is
 * what lets the warning clear itself once that edit is made; admin/checkauthheader.php forces
 * a fresh probe for someone who has just made the edit and wants to know now.
 *
 * @param int $maxAgeSeconds How stale a cached answer may be before probing again. Pass 0 to
 *                           force a fresh probe.
 * @return bool|null True if the header arrived, false if it was stripped, null if the question
 *                   could not be answered - no cURL, or the server could not reach itself. Null
 *                   is not recorded, and must never be reported as a failure: a server that
 *                   cannot reach itself is a different problem, with its own warning on the
 *                   settings page.
 */
function formulize_authHeaderPassthrough($maxAgeSeconds = 300) {

    if($maxAgeSeconds > 0
        AND isset($_SESSION['formulize_authHeaderPassthrough'])
        AND isset($_SESSION['formulize_authHeaderPassthroughTime'])
        AND (time() - intval($_SESSION['formulize_authHeaderPassthroughTime'])) < $maxAgeSeconds) {
        return $_SESSION['formulize_authHeaderPassthrough'];
    }

    if(!function_exists('curl_version')) {
        return null;
    }

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, formulize_selfRequestUrl('/formulize-public-api/v1/status/formulize_check_if_public_api_is_properly_enabled_please'));
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_TIMEOUT, 5);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array('Authorization: Bearer test-header-passthrough-check'));
    $response = curl_exec($curl);
    curl_close($curl);

    // Anything other than the status endpoint's own answer tells us nothing about the header.
    $json = json_decode($response);
    if(!is_object($json) OR !isset($json->status) OR $json->status != 'healthy') {
        return null;
    }

    return formulize_recordAuthHeaderPassthrough(!empty($json->authorization_header_received));
}

/**
 * The warning to show an administrator when this server strips the Authorization header.
 *
 * The consequence differs by where it is shown, because the two features that depend on the
 * header fail in genuinely different ways - the Public API stays on and quietly refuses keys,
 * while the MCP Server preference refuses to turn on at all - so each caller supplies that
 * paragraph. Everything else is shared: the same probe, the same fix, the same button, and the
 * same caveat, so the advice cannot drift apart between the pages that give it.
 *
 * Renders nothing at all unless the header is known to be stripped, so it is safe to drop into
 * any admin page that has something to do with API keys.
 *
 * Deliberately phrased as what the test observed, naming the URL it used, rather than as a
 * flat assertion about all traffic. The test is a request this server makes to itself, and
 * there are setups where that is not the same journey a real caller makes - anything sitting
 * in front of the origin is skipped, and split horizon DNS or a misconfigured vhost could
 * land the test on a different stack than public traffic reaches. Those are unusual, but an
 * administrator who is in one of them needs to be able to see that from the warning itself
 * rather than spending the afternoon on the other side of the false alarm.
 *
 * @param string $consequenceHtml The paragraph saying what this breaks, for where it is shown
 * @param int $maxAgeSeconds Passed through to formulize_authHeaderPassthrough()
 * @return string HTML for the warning, or an empty string when there is nothing to warn about
 */
function formulize_authHeaderWarningHtml($consequenceHtml, $maxAgeSeconds = 300) {
    if(formulize_authHeaderPassthrough($maxAgeSeconds) !== false) {
        return '';
    }
    $testedUrl = htmlspecialchars(formulize_selfRequestUrl('/formulize-public-api/v1/status/'));
    return formulize_settingsWarningStylesHtml()
        ."<div class='formulize-settings-warning'>"
        ."<b>This server appears to be stripping the <i>Authorization</i> header.</b>"
        .$consequenceHtml
        ."<p>On Apache, adding <span class='formulize-settings-code'>CGIPassAuth On</span> to the "
        ."<span class='formulize-settings-code'>.htaccess</span> file at the root of your site usually "
        ."solves it. Once you have made the change, test it again here.</p>"
        .formulize_authHeaderRecheckHtml()
        ."<p style='font-size: 0.9em; color: #666;'>The test sent an <i>Authorization</i> header from this "
        ."server to <span class='formulize-settings-code'>$testedUrl</span> and it did not arrive. If "
        ."public traffic reaches this site by a different route - through a proxy or load balancer, or on "
        ."a hostname that resolves elsewhere from here - then that is not the journey your API callers "
        ."make, and a key may work for them regardless.</p>"
        ."</div>";
}

/**
 * The Authorization header warning, worded for the Public API and the API keys page.
 *
 * The Public API does not stop working when the header is stripped - it stays on, and session
 * and anonymous callers are unaffected - so what needs saying is that keys specifically are
 * being dropped, and that the permission error the caller sees is not what it looks like.
 *
 * @param int $maxAgeSeconds Passed through to formulize_authHeaderPassthrough()
 * @return string HTML for the warning, or an empty string when there is nothing to warn about
 */
function formulize_publicApiAuthHeaderWarningHtml($maxAgeSeconds = 300) {
    return formulize_authHeaderWarningHtml(
        "<p>An API key sent in that header never reaches Formulize, so the request is treated as "
        ."anonymous and refused with a permission error that looks like a Formulize permissions problem "
        ."instead. That affects the Public API and any external AI assistant connecting through the MCP "
        ."server. A key sent in a URL, such as the Google Sheets one on the API keys page, is not "
        ."affected, and neither is anything else on this site: the Public API still works for pages on "
        ."this site, and for anonymous access to forms you have opened to the Anonymous group.</p>",
        $maxAgeSeconds
    );
}

/**
 * The Authorization header warning, worded for the MCP Server preference.
 *
 * The MCP server fails differently from the Public API, and worse. An external MCP client has
 * no session and no anonymous mode - an API key in the Authorization header is the only way in
 * - so the check that runs when the preference is saved treats the header as a precondition and
 * refuses to let the setting stay on without it (see the enable check in
 * icms_config_item_Handler::insert, and canBeEnabled in mcp/mcp.php). That is the right call,
 * but on its own it presents as a preference that silently will not save, with nothing
 * anywhere naming the cause. This is what names it.
 *
 * @param int $maxAgeSeconds Passed through to formulize_authHeaderPassthrough()
 * @return string HTML for the warning, or an empty string when there is nothing to warn about
 */
function formulize_mcpAuthHeaderWarningHtml($maxAgeSeconds = 300) {
    return formulize_authHeaderWarningHtml(
        "<p><b>This is why the MCP Server setting will not stay turned on.</b> An external AI assistant "
        ."identifies itself with an API key in that header, and has no other way to sign in, so the check "
        ."that runs when you save this setting requires the header to arrive. It did not, so the setting "
        ."is switched back off rather than left on in a state where no assistant could ever connect.</p>"
        ."<p>Fix the header and the setting will save normally. Nothing else on this site is affected, and "
        ."the embedded AI Assistant, which runs inside Formulize using your own login rather than a key, "
        ."works regardless.</p>",
        $maxAgeSeconds
    );
}

/**
 * Remember why the MCP Server setting was just switched back off, or forget it.
 *
 * The enable check in icms_config_item_Handler::insert runs while the preference is being
 * saved, and its only lever is setting the value back to 0, so on its own a failure presents as
 * a preference that will not save. This carries the reason over to the preferences page.
 *
 * @param string|null $reason What went wrong, as the end of a sentence beginning "...because",
 *                            or null to clear a previous failure
 * @return void
 */
function formulize_recordMCPEnableCheckFailure($reason) {
    if($reason === null) {
        unset($_SESSION['formulize_mcpEnableCheckFailure']);
    } else {
        $_SESSION['formulize_mcpEnableCheckFailure'] = array('reason' => $reason, 'time' => time());
    }
}

/**
 * Explain why the MCP Server setting was switched back off, if it just was.
 *
 * Shown once, and only for a few minutes after the failed save, since it describes a single
 * attempt rather than the state of the server.
 *
 * @return string HTML for the warning, or an empty string when there is nothing to report
 */
function formulize_mcpEnableCheckFailureHtml() {
    if(!isset($_SESSION['formulize_mcpEnableCheckFailure'])) {
        return '';
    }
    $failure = $_SESSION['formulize_mcpEnableCheckFailure'];
    unset($_SESSION['formulize_mcpEnableCheckFailure']);
    if((time() - intval($failure['time'])) > 600) {
        return '';
    }
    return formulize_settingsWarningStylesHtml()
        ."<div class='formulize-settings-warning'>"
        ."<b>The MCP Server setting was switched back off.</b>"
        ."<p>When you saved it, Formulize checked that its MCP server could be reached, and the check "
        ."failed because ".htmlspecialchars($failure['reason'])."</p>"
        ."</div>";
}

/**
 * The "test it again" button, and the script that drives it.
 *
 * Someone who has just edited their server configuration needs to find out whether it worked
 * now, not in five minutes when the cached answer expires, and without having to guess that
 * turning the Public API preference off and on again is what re-runs the check. The button
 * asks admin/checkauthheader.php for a fresh probe and reports what came back.
 *
 * Written for jQuery 1.4.2, which is what the Formulize admin actually runs: no .on(), and
 * $.ajax returns a bare XMLHttpRequest rather than a promise, so the handlers go in the
 * options and events are bound with .bind().
 *
 * @return string HTML for the button, and on first call the script and styles behind it
 */
function formulize_authHeaderRecheckHtml() {
    static $rendered = false;
    $button = "<p><button type='button' class='formulize-authheader-recheck'>Test the Authorization header again</button> "
        ."<span class='formulize-authheader-result'></span></p>";
    if($rendered) { // however many buttons end up on a page, the script belongs on it once
        return $button;
    }
    $rendered = true;
    $url = XOOPS_URL.'/modules/formulize/admin/checkauthheader.php';
    return $button."
    <style type='text/css'>
    .formulize-authheader-good { color: #1e7e34; font-weight: bold; }
    .formulize-authheader-bad { color: #c0392b; font-weight: bold; }
    </style>
    <script type='text/javascript'>
    jQuery(function(\$){
        \$('.formulize-authheader-recheck').bind('click', function(){
            var button = \$(this);
            var result = button.siblings('.formulize-authheader-result');
            button.attr('disabled', 'disabled');
            result.removeClass('formulize-authheader-good').removeClass('formulize-authheader-bad').text('Testing...');
            \$.ajax({
                url: '".$url."',
                dataType: 'json',
                cache: false,
                success: function(data){
                    button.removeAttr('disabled');
                    if(data && data.passthrough === true) {
                        result.addClass('formulize-authheader-good').text('Fixed - the Authorization header is getting through now, so API keys will work. Reload this page to clear the warning.');
                    } else if(data && data.passthrough === false) {
                        result.addClass('formulize-authheader-bad').text('Still being stripped. Your change has not taken effect yet.');
                    } else {
                        result.addClass('formulize-authheader-bad').text(data && data.message ? data.message : 'The test could not be completed.');
                    }
                },
                error: function(){
                    button.removeAttr('disabled');
                    result.addClass('formulize-authheader-bad').text('The test could not be completed. Check that you are still logged in.');
                }
            });
            return false;
        });
    });
    </script>";
}

/**
 * The origins that may call the Public API from a browser on another site.
 *
 * Configured one per line in the Formulize preferences. Blank means same origin only.
 * A single * means any origin. Each entry is lowercased and stripped of a trailing slash;
 * an entry with no scheme (eg. "www.example.org") matches that host under either http or
 * https, and an entry whose host starts with "*." (eg. "*.example.org") matches any
 * subdomain of that host. See formulize_publicApiOriginIsAllowed() for how entries are
 * matched against the Origin header a browser sends.
 *
 * @return array The allowed origin patterns, or array('*') for any
 */
function formulize_publicApiAllowedOrigins() {
    $setting = formulize_moduleConfigValue('formulizePublicAPIAllowedOrigins');
    $patterns = array();
    foreach (formulize_splitOriginSetting($setting) as $entry) {
        if ($pattern = formulize_parseOriginPattern($entry)) {
            $patterns[] = $pattern;
        }
    }
    return $patterns;
}

/**
 * Whether the Public API's allowlist opens the API to every website.
 *
 * @param array $allowedOrigins Parsed patterns from formulize_publicApiAllowedOrigins()
 * @return bool
 */
function formulize_publicApiAllowsEveryOrigin($allowedOrigins) {
    foreach ($allowedOrigins as $pattern) {
        if (!empty($pattern['everything'])) {
            return true;
        }
    }
    return false;
}

/**
 * Whether a browser's Origin header is allowed by the Public API's allowlist.
 *
 * The list is read and matched by the shared website address code near the top of this file,
 * which is the same code behind the screen setting for who may embed a screen. A bare "*" entry
 * is not handled here: callers check for it with formulize_publicApiAllowsEveryOrigin(), because
 * it is answered with a different header rather than by comparing anything.
 *
 * @param string $normalisedOrigin The caller's Origin header, lowercased and stripped of a trailing slash
 * @param array $allowedOrigins Parsed patterns from formulize_publicApiAllowedOrigins()
 * @return bool
 */
function formulize_publicApiOriginIsAllowed($normalisedOrigin, $allowedOrigins) {
    $origin = formulize_parseOriginPattern($normalisedOrigin);
    if (!$origin) {
        return false;
    }
    foreach ($allowedOrigins as $pattern) {
        if (empty($pattern['everything']) AND formulize_originMatchesPattern($origin, $pattern)) {
            return true;
        }
    }
    return false;
}

/**
 * Whether an Origin header names this site itself.
 *
 * Browsers send an Origin header on same-origin POSTs as well as on cross-origin requests,
 * so the Public API's origin check has to recognise this site's own address, or the default
 * configuration - a blank allowlist, meaning same origin only - would refuse the site's own
 * Javascript. Matched on host and port, ignoring the scheme, the same way a scheme-less
 * allowlist entry is matched. The Host header of the request is accepted as well as
 * XOOPS_URL, so that an install reachable at more than one address works at any of them;
 * a browser sets Origin and Host from the same page, so agreement between them is
 * same-origin by definition, whatever XOOPS_URL happens to say.
 *
 * @param string $normalisedOrigin The caller's Origin header, lowercased and stripped of a trailing slash
 * @return bool
 */
function formulize_publicApiOriginIsThisSite($normalisedOrigin) {
    $origin = formulize_parseOriginPattern($normalisedOrigin);
    if (!$origin) {
        return false;
    }
    $thisSiteAddresses = array();
    if (defined('XOOPS_URL')) {
        $thisSiteAddresses[] = XOOPS_URL;
    }
    if (isset($_SERVER['HTTP_HOST'])) {
        $thisSiteAddresses[] = $_SERVER['HTTP_HOST'];
    }
    foreach ($thisSiteAddresses as $address) {
        $thisSite = formulize_parseOriginPattern($address);
        // compared without the scheme, the same way an entry that names no scheme is compared
        if ($thisSite AND $thisSite['host'] === $origin['host'] AND $thisSite['port'] === $origin['port']) {
            return true;
        }
    }
    return false;
}

/**
 * Takes a value and makes sure it's the correct type in PHP, either string, int or float
 *
 * @param mixed $value - the value we're working with
 * @return mixed returns the value, with the correct type based on its contents. If value is not a string, int or float, returns whatever we got passed in
 */
function correctStringIntFloatTypes($value) {
	if(is_numeric($value)) {
		$value = (is_float($value) OR strstr(strval($value), '.')) ? floatval($value) : intval($value);
	}
	return $value;
}

/**
 * Get the UI text in effect for an element, which is what people see in place of the values in the database
 *
 * @param object $element The element
 * @return array|false The labels, with the database values as the keys, or false if the element doesn't show UI text
 */
function formulize_elementUITexts($element) {
	if($element->getVar('ele_uitextshow')
		AND $uiTexts = $element->getVar('ele_uitext')
		AND is_array($uiTexts)
		AND count($uiTexts) > 0
		AND $uiTexts[array_key_first($uiTexts)]) {
			return $uiTexts;
	}
	return false;
}

/**
 * Check for one whole value in an element that holds several values, not linked ones. They're stored one after another, with *=+*: in front of each.
 *
 * @param string $column The column, as it goes in the SQL
 * @param string $value The value, not escaped
 * @return string The comparison
 */
function formulize_multiValueItemComparison($column, $value) {
	$value = formulize_db_escape((string) $value);
	return "( $column LIKE '%*=+*:$value*=+*:%' OR $column LIKE '%*=+*:$value' )";
}

/**
 * Get the element that a { } term refers to
 *
 * @param string $term The term of a condition
 * @return object|false The element, or false if the term isn't a reference to an element, ie: it's not in { }, or it's a keyword like {USER}
 */
function formulize_elementInReference($term) {
	$term = trim((string) $term);
	if(substr($term, 0, 1) != "{" OR substr($term, -1) != "}") {
		return false;
	}
	$handle = substr($term, 1, -1);
	return ($handle === '' OR is_numeric($handle)) ? false : _getElementObject($handle);
}

/**
 * Get the operator to use for a condition with IN, when the term is in { }, and the element or the { } reference can hold several values. An element with several values has
 * them all in one column, so the database can't compare it with IN. LIKE and = already mean has any of the values, so IN is read as one of those.
 * With a { } reference to an element, IN is LIKE, if the element the condition is on holds several values, or it's linked and the reference holds several values. An element
 * that holds one value and isn't linked keeps IN, and the reference's values are the list (see _valuesInReferenceForINCondition).
 * With a keyword like {USER}, the list has one value in it, so IN is =. And a list of terms that's typed keeps IN, and each term is one whole value.
 * Conditions are checked with SQL (_buildConditionsFilterSQL) and against one entry (buildEvaluationCondition), and both use this, so they agree.
 *
 * @param string $operator The operator of the condition
 * @param object|false $elementObject The element the condition is on, or false for a metadata field
 * @param string $term The term of the condition, before any { } is resolved
 * @return string The operator to use, which is the operator passed in, unless it's IN and one of these applies
 */
function formulize_operatorForINCondition($operator, $elementObject, $term) {
	$term = trim((string) $term);
	if(trim($operator) != 'IN' OR !is_object($elementObject) OR substr($term, 0, 1) != "{" OR substr($term, -1) != "}") {
		return $operator;
	}
	if($referenceElement = formulize_elementInReference($term)) {
		return ($elementObject->canHaveMultipleValues OR ($elementObject->isLinked AND $referenceElement->canHaveMultipleValues)) ? 'LIKE' : $operator;
	}
	return $elementObject->canHaveMultipleValues ? '=' : $operator;
}

/**
 * Whether LIKE and NOT LIKE with a { } reference look for a referenced value in part of a value of the element, ie: Iron finds Cast iron, the same as LIKE does with a term
 * that's typed. Otherwise the values are compared whole. They are on a linked element, because its values are entry ids, and on a list of users, because its values are user
 * ids. And they are on an element with text people see that's different from what's stored, because a reference holds stored values, and a stored value of 1 is not part of 12.
 * Conditions are checked with SQL (_buildConditionsFilterSQL) and against one entry (buildEvaluationCondition), and both use this, so they agree.
 *
 * @param object|false $elementObject The element the condition is on, or false for a metadata field
 * @param string $operator The operator of the condition
 * @return bool True if a referenced value can be part of a value of the element
 */
function formulize_referenceLikeLooksInPartOfAValue($elementObject, $operator) {
	return (trim($operator) == 'LIKE' OR trim($operator) == 'NOT LIKE')
		AND is_object($elementObject)
		AND !$elementObject->isLinked
		AND !$elementObject->isUserList
		AND !formulize_elementUITexts($elementObject);
}

/**
 * Compare an element that has UI text with part of what people see, with LIKE or NOT LIKE. People see the labels, and the database holds the values behind them, so the
 * term is looked for in the labels, and the values with those labels are compared exactly. A value of 1 is not part of a value of 10 just because the digit is in it.
 * A stored value with no label, ie: imported, or its option was removed, is shown as it is, so that text is looked for too. That's what happens when conditions are
 * checked against an entry (buildEvaluationCondition), since a dataset has the labels, and values with no label as they are.
 * ie: status LIKE Act with 1|Active and 2|Inactive becomes ( status IN ('1','2') OR ( status NOT IN ('1','2') AND status LIKE '%Act%' ) )
 * Whether a blank field matches NOT LIKE is up to the caller. % around the term is ignored, since this is already looking for part of a label.
 *
 * @param object $elementObject The element
 * @param string $term The term as it was typed
 * @param string $operator LIKE or NOT LIKE
 * @param string $column The column, as it goes in the SQL
 * @return string|false The comparison, or false if the element doesn't show UI text, or there's no term
 */
function formulize_uiTextLikeComparison($elementObject, $term, $operator, $column) {
	$labelText = trim((string) $term, " %");
	if(!is_object($elementObject) OR $elementObject->isLinked OR $labelText === '' OR !$uiTexts = formulize_elementUITexts($elementObject)) {
		return false;
	}
	$matchingValues = checkUITextForValue($labelText, $elementObject, true);
	$matchingValues = $matchingValues === false ? array() : (array) $matchingValues;
	$quoteValue = function($value) { return "'".formulize_db_escape((string) $value)."'"; };
	$storedTextLike = "$column LIKE '%".formulize_db_escape(convertStringToUseSpecialCharsToMatchDB($labelText))."%'";
	$anyOf = array();
	if($elementObject->canHaveMultipleValues) {
		foreach($matchingValues as $value) {
			$anyOf[] = formulize_multiValueItemComparison($column, $value);
		}
		// the values are all in one column here, so the stored text can only be looked for if it can't find a value that has a label
		$termIsInAValue = array_filter(array_keys($uiTexts), function($value) use ($labelText) { return stristr((string) $value, $labelText) !== false; });
		if(empty($termIsInAValue)) {
			$anyOf[] = $storedTextLike;
		}
	} else {
		if(!empty($matchingValues)) {
			$anyOf[] = "$column IN (".implode(",", array_map($quoteValue, $matchingValues)).")";
		}
		$anyOf[] = "( $column NOT IN (".implode(",", array_map($quoteValue, array_keys($uiTexts))).") AND $storedTextLike )";
	}
	$found = empty($anyOf) ? "1=0" : implode(" OR ", $anyOf);
	return trim($operator) == 'NOT LIKE' ? " NOT ( $found ) " : " ( $found ) ";
}

/**
 * Look in the uitext for an element and see if a value matches, return the DB
 * value that corresponds to the passed in value
 *
 * @param string $value The value to check
 * @param object $element The element to check against
 * @param bool $partialMatch Whether to allow partial matches
 * @return string|array|bool The matching database term for the value passed in to use, or an array of matching terms, or the original value if there was no uitext, or boolean false if there was no match at all and the term is invalid
 */
function checkUITextForValue($value, $element, $partialMatch=false) {
	$foundValue = $value;
	if($thisElementUITexts = formulize_elementUITexts($element)) {
			$foundValue = array();
			$comparisonValue = undoAllHTMLChars($value);
			foreach ($thisElementUITexts as $thisDBValue => $thisUIText) {
				if(undoAllHTMLChars($thisDBValue) === $comparisonValue) { // exact match on DB value trumps everything
					$foundValue[] = $thisDBValue;
					if($partialMatch === false) {
						break; // we're done, found a match
					} else {
						continue; // keep looking for more matches
					}
				}
				$thisUIText = undoAllHTMLChars($thisUIText);
				switch ($partialMatch) {
					case false:
						if ($thisUIText == $comparisonValue) {
							$foundValue[] = $thisDBValue;
							break 2; // Break out of the foreach
						}
						break; // continue foreach
					case true:
					default:
						if ($comparisonValue and stristr($thisUIText, $comparisonValue) !== false) {
							$foundValue[] = $thisDBValue;
						}
				}
			}
			$foundValue = count($foundValue) == 1 ? $foundValue[0] : $foundValue;
	}
	// will either be empty or have more than one value
	if(is_array($foundValue)) {
		return !empty($foundValue) ? $foundValue : false;
	} else {
		return $foundValue;
	}
}

/**
 * Extract UI text from options typed into the admin UI
 *
 * This function takes a series of values typed in form radio buttons, checkboxes or selectbox options,
 * and checks to see if they were entered with a UI text indicator. If so, it splits them into their
 * actual value plus the UI text and returns both.
 *
 * @param array $values Array of typed options
 * @return array Array with database values and corresponding UI text
 */
function formulize_extractUIText($values) {
	include_once XOOPS_ROOT_PATH . "/modules/formulize/include/functions.php";
	// values are the text that was typed in
	// keys should remain unchanged
	$uitext = array();
	foreach($values as $key=>$value) {
		//print "<br>original value: $value<br>";
		//print "key: $key<br>";
		if(strstr($value, "|") AND substr(trans($value), 0, 7) != "{OTHER|") { // check for the pressence of the uitext deliminter, the "pipe" character
			$pipepos = strpos($value, "|");
			//print "pipe found: $pipepos<br>";
			$uivalue = substr($value, $pipepos+1);
			//print "uivalue: $uivalue<br>";
			$value = substr($value, 0, $pipepos);
			//print "value: $value<br>";
			$values[$key] = $value;
			$uitext[$value] = $uivalue;
		} else {
			$values[$key] = $value;
		}
	}
	return array(0=>$values, 1=>$uitext);
}

/**
 * A very legacy operation, matching text a value for an element in an existing entry, and returning an HTML link if a match is found.
 *
 * @param string $text The text to match against the associated element
 * @param int $associatedElementId The element id of the associated element to match against
 * @param int $textWidth Optional. The maximum width of the text to display in the link. Defaults to 100.
 * @return string|bool Returns the HTML link if a match is found, or false if no match is found
 */
function getAssociatedElementMatchingText($text, $associatedElementId, $textWidth = 100) {
	global $myts;
	$associatedText = "";
	$element_handler = xoops_getmodulehandler('elements', 'formulize');
	$target_element = $element_handler->get($associatedElementId);
	$target_fid = $target_element->getVar('fid');
	$foundAssociatedMatch = false;
	// if user has no perm in target fid, then do not make link!
	if ($target_allowed = security_check($target_fid)) {
		$textLines = explode(";", $text); // have to breakup the textbox's text since it may contain multiple matches.  Note no space after semicolon spliter, but we trim the results in the foreach loop below.
		$start = 1;
		foreach ($textLines as $thistext) {
			$thistext = trim($thistext);
			if (!$start) {
				$associatedText .= ", ";
			}
			if ($id_req = findMatchingIdReq($target_element, $target_fid, $thistext)) {
				$foundAssociatedMatch = true;
				$associatedText .= "<a href='" . XOOPS_URL . "/modules/formulize/index.php?fid=$target_fid&ve=$id_req' target='_blank'>" . printSmart(trans($myts->htmlSpecialChars($thistext)), $textWidth) . "</a>";
			} else {
				$associatedText .= $myts->htmlSpecialChars($thistext);
			}
			$start = 0;
		}
	}
	return $foundAssociatedMatch ? $associatedText : false;
}

/**
 * Figure out the correct order value for an element based on the order choice made by the user
 * Also moves subsequent elements down if necessary
 *
 * @param mixed $orderChoice The order choice made by the user. Can be "top", "bottom", or an element id to place after
 * @param int|float $oldOrder The old order value of the element that is being placed, if any. Pass 0 (the default) for new elements. For cloned elements a float such as originalOrder+1.1 is passed; the fractional part guarantees $oldOrder !== $orderValue so the shift always fires even when they would otherwise be equal.
 * @param int $fid The form id the element belongs to. Required.
 * @return int The order value to use for the element
 * @throws Exception if invalid parameters are passed in
 */
function figureOutOrder($orderChoice, $oldOrder=0, $fid=0) {
	global $xoopsDB;
	$fid = intval($fid);
	if(!$fid) {
		throw new Exception("figureOutOrder function called without a valid form id");
	}
	if($orderChoice === "bottom") {
		$sql = "SELECT max(ele_order) as new_order FROM ".$xoopsDB->prefix("formulize")." WHERE id_form = $fid";
	  $res = $xoopsDB->query($sql);
	  $array = $xoopsDB->fetchArray($res);
		$orderChoice = $array['new_order'] + 1;
	} elseif($orderChoice === "top") {
		$orderChoice = 0;
	} else {
		// convert the orderpref from the element ID to the order
		$sql = "SELECT ele_order FROM ".$xoopsDB->prefix("formulize")." WHERE ele_id = ".intval($orderChoice);
		$orderChoice = 0;
		if($res = $xoopsDB->query($sql) AND $xoopsDB->getRowsNum($res) == 1) {
			$array = $xoopsDB->fetchArray($res);
			$orderChoice = $array['ele_order'];
		} else {
			throw new Exception("figureOutOrder function called without a valid element id for order choice");
		}
	}
	$orderValue = intval($orderChoice + 1);
	if($oldOrder != $orderValue) {
		// if there is already an element this order value, then we need to reorder all the elements equal to and higher than the current element
		$sql = "SELECT ele_id FROM ".$xoopsDB->prefix("formulize")." WHERE ele_order = $orderValue AND id_form = $fid";
		$res = $xoopsDB->query($sql);
		if($xoopsDB->getRowsNum($res) > 0) {
			$sql = "UPDATE ".$xoopsDB->prefix("formulize")." SET ele_order = ele_order + 1 WHERE ele_order >= $orderValue AND id_form = $fid";
			$res = $xoopsDB->query($sql);
			// ele_order was changed by SQL rather than through the element objects, so any of
			// this form's elements already loaded are holding the order they had a moment ago
			$element_handler = xoops_getmodulehandler('elements', 'formulize');
			$element_handler->clearElementCache();
		}
	}
	return $orderValue;
}

/**
 * Check if a method exists in a class, and that it is not inherited from a parent class
 *
 * @param string $class The class name
 * @param string $method The method name
 * @return bool Returns true if the method exists in the class and is not inherited, false otherwise
 */
function methodExistsInClass($class, $method) {
	$reflection = new ReflectionClass($class);
	return $reflection->hasMethod($method) && $reflection->getMethod($method)->getDeclaringClass()->getName() === $class;
}

/**
 * Deduce the title of the page being rendered, based on the screen and entry being rendered, and set it in the XOOPS template for passing out to the theme
 * Page title is a semantic aid to the user to read history in browser, and bookmarks, etc. Not necessarily a unique identifier, since multiple form screens would end up with the PI value for the entry as the title of the screen. Titles can be long and internally descriptive for webmasters to tell screens apart, and PI is more meaningful to users, if present.
 *
 * @param int $entryId The entry id being rendered, if any
 * @param object $renderedFormulizeScreen The screen object being rendered, if any
 * @param array $settings An array of settings for the screen rendering, if any. Used to gather the current page number for multipage screens
 * @return void assigns the title to the global $xoopsTpl object if possible, returns nothing
 */
function setTitleOfPageInTemplate($entryId = null, $renderedFormulizeScreen = null, $settings = array()) {
	global $xoopsTpl;
	if(is_object($renderedFormulizeScreen) AND is_object($xoopsTpl)) {

		// default to screen title, for lists, etc
		$entryDescriptor = $renderedFormulizeScreen->getVar('title');

		// if we're rendering an entry, try to get more specific...
		if(($renderedFormulizeScreen->getVar('type') == 'multiPage'
			OR $renderedFormulizeScreen->getVar('type') == 'form'
			OR $renderedFormulizeScreen->getVar('type') == 'template')
		) {
			$entryId = intval($entryId);
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			if($formObject = $form_handler->get($renderedFormulizeScreen->getVar('fid'))) {

				if($entryId) {
					// for entries, set a basic identifier, then try to get something with principal identifier value if possible...
					$entryDescriptor = $formObject->getSingular() . ' : ' . _formulize_ENTRY . ' ' . $entryId;

					$principalIdentifierValue = null;
					if($formObject->getVar('pi')) {
						if($principalIdentifierValue = formulize_getPrincipalIdentifierValue($renderedFormulizeScreen->getVar('fid'), $entryId)) {
							$entryDescriptor = $principalIdentifierValue;
						}

					// try for the rewriterule element value, if applicable
					} elseif($rewriteruleElement = $renderedFormulizeScreen->getVar('rewriteruleElement')) {
						$data_handler = new formulizeDataHandler($renderedFormulizeScreen->getVar('fid'));
						$element_handler = xoops_getmodulehandler('elements', 'formulize');
						if($rewriteruleElementValue = $data_handler->getElementValueInEntry($entryId, $rewriteruleElement)) {
							$rewriteruleElementObject = $element_handler->get($rewriteruleElement);
							$entryDescriptor = formulize_entryDescriptorValue($rewriteruleElementValue, $rewriteruleElementObject->getVar('ele_handle'), $entryId);
						}
					}

					// add page title if multipage form and we're on a specific page, if it's different from the screen title
					if(isset($settings['formulize_currentPage'])) {
						$multiPageScreenHandler = xoops_getmodulehandler('multiPageScreen', 'formulize');
						list($pages, $pageTitles, $pageConditions) = $multiPageScreenHandler->traverseScreenPages($renderedFormulizeScreen);
						if(isset($pageTitles[$settings['formulize_currentPage']]) AND ($principalIdentifierValue OR $formObject->getSingular() != $pageTitles[$settings['formulize_currentPage']])) { // singular value for form is semantically redundant in the title, unless there's a PI
							$entryDescriptor .= ' : ' . $pageTitles[$settings['formulize_currentPage']];
						}
					}

				// new entry, but assume that template screens are not handling new entries, only form screens. Template screens will go with screen title, like Lists, etc
				} elseif(!$entryId AND $renderedFormulizeScreen->getVar('type') != 'template') {
					$entryDescriptor = $formObject->getSingular() . ' : ' . _formulize_NEWENTRY;
				}

			}
		}
		$entryDescriptor = formulize_handleRandomAndDateText($entryDescriptor);
		// The title mixes values an admin wrote, some already escaped by getVar(), with the entry's own values, which
		// whoever filled in the entry typed, and the themes print it inside <title> as it is. So decode every level of
		// entities, to bring the pieces to the same state, remove tags, which would only show as text in the browser's
		// tab, and escape once.
		$entryDescriptor = htmlspecialchars(strip_tags(undoAllHTMLChars($entryDescriptor)));
		$xoopsTpl->assign('xoops_pagetitle', $entryDescriptor);
	}
}

/**
 * Get file modification time for cache-busting CSS and JS resources
 *
 * @param string $relativeFilePath Path relative to XOOPS_ROOT_PATH (e.g., '/themes/Anari/css/style.css')
 * @return int File modification timestamp, or 0 if file doesn't exist
 */
function formulize_get_file_version($relativeFilePath) {
	$fullPath = XOOPS_ROOT_PATH . $relativeFilePath;
	if (file_exists($fullPath)) {
		return filemtime($fullPath);
	}
	return 0;
}

/**
 * The Formulize UI stylesheet: the public tokens, layout classes, components and
 * utilities that any theme and any template can use. Every page that loads
 * Formulize's own stylesheet loads this one first, through here, so that where it
 * lives and how it is versioned can change in one place.
 *
 * @return string Path relative to XOOPS_URL, with a cache-busting version
 */
function formulize_uiStylesheetPath() {
	$path = '/modules/formulize/templates/css/formulize-ui.css';
	return $path . '?v=' . formulize_get_file_version($path);
}

/**
 * The Formulize UI script: what its popovers, menus and dialogs need in browsers
 * that can't yet do it on their own (opening a dialog from a button with
 * commandfor, placing a popover beside its button). It does nothing in browsers
 * that can. It goes wherever the stylesheet goes.
 *
 * @return string Path relative to XOOPS_URL, with a cache-busting version
 */
function formulize_uiScriptPath() {
	$path = '/modules/formulize/libraries/formulize-ui.js';
	return $path . '?v=' . formulize_get_file_version($path);
}

/**
 * The Font Awesome that Formulize uses: the free icons, from Font Awesome's own servers. The themes that come with
 * Formulize (Lyris, Anari and the embed theme) load this same version in their theme.html, so change them with it.
 * Icons chosen in the admin UI, such as an activity list's, are picked from this version, so they're there on every page.
 *
 * @return string The address of its script
 */
function formulize_fontAwesomeScriptURL() {
	return 'https://use.fontawesome.com/releases/v6.7.2/js/all.js';
}

/**
 * Add Formulize UI, its stylesheet and its script, to the head of the page the
 * theme is drawing. Every page of Formulize's own that uses the classes calls
 * this, before adding Formulize's own stylesheet.
 *
 * @return void
 */
function formulize_uiAddToTheme() {
	global $xoTheme;
	if (is_object($xoTheme)) {
		$xoTheme->addStylesheet(formulize_uiStylesheetPath());
		$xoTheme->addScript(formulize_uiScriptPath());
	}
}

/**
 * The tags for Formulize UI, its stylesheet and its script, for a theme to print
 * in its head so that the classes work on every page it draws, including the
 * pages outside the Formulize module (the home page, the account pages).
 *
 * Leaves out what Formulize has already added to the theme's head (on every page
 * that loads Formulize's own stylesheet, see formulize_uiAddToTheme()), so that
 * nothing is loaded twice. Print it before the theme's own stylesheets, so the
 * theme's styling comes after it in the cascade, as it does on those pages.
 *
 * @return string HTML, or '' when both are already in the head
 */
function formulize_uiStylesheetLink() {
	global $xoTheme;
	$inHead = function ($type, $path) use ($xoTheme) {
		if (is_object($xoTheme) AND !empty($xoTheme->metas[$type])) {
			foreach (array_keys($xoTheme->metas[$type]) as $src) {
				if (explode('?', $src)[0] == explode('?', $path)[0]) {
					return true;
				}
			}
		}
		return false;
	};
	$html = '';
	if (!$inHead('stylesheet', formulize_uiStylesheetPath())) {
		$html .= '<link rel="stylesheet" type="text/css" media="all" href="' . XOOPS_URL . formulize_uiStylesheetPath() . '" />' . "\n";
	}
	if (!$inHead('script', formulize_uiScriptPath())) {
		$html .= '<script type="text/javascript" src="' . XOOPS_URL . formulize_uiScriptPath() . '"></script>' . "\n";
	}
	return $html;
}

/**
 * The words a script shows, from the language files: every constant whose name
 * starts with $prefix, keyed by the rest of its name. With the prefix
 * '_AM_APPEARANCE_EDITOR_JS_', the constant _AM_APPEARANCE_EDITOR_JS_SAVE is SAVE.
 *
 * Load the language file that defines them first. Pass the result to the page as
 * JSON, and to formulizeText() in the script (libraries/formulize-text.js), which
 * gives each word back by its key, with its blanks filled in. See "Translating
 * text" in the docs (docs/translating_text.md).
 *
 * @param string $prefix The start of the constants' names, ending in _JS_ by convention
 * @return array The words, by key
 */
function formulize_scriptText($prefix) {
	$constants = get_defined_constants(true);
	$text = array();
	foreach ($constants['user'] as $name => $value) {
		if (strpos($name, $prefix) === 0) {
			$text[substr($name, strlen($prefix))] = $value;
		}
	}
	return $text;
}

/**
 * The script that gives a page's scripts their words, from formulize_scriptText():
 * formulizeText(). It can be loaded twice, harmlessly.
 *
 * @return string Path relative to XOOPS_URL, with a cache-busting version
 */
function formulize_textScriptPath() {
	$path = '/modules/formulize/libraries/formulize-text.js';
	return $path . '?v=' . formulize_get_file_version($path);
}

/**
 * The URL of Formulize's "saving" animation, in the site's language where there is one.
 *
 * Full screen this is what showSavingGraphic() reveals over the dimmed form while a save
 * is in flight (see drawJavascript in formdisplay.php). The right drawer saves over XHR
 * rather than by submitting the page, so it cannot reuse that markup, but it must use the
 * same animation -- the drawer is meant to be the same form, not a different product, and
 * a save in it was previously silent (PR #127 review). Resolving the file in one place is
 * what keeps the two surfaces on the same asset and the same english fallback.
 *
 * @return string Absolute URL of the saving animation
 */
function formulize_savingGraphicUrl() {
	return formulize_languageGraphicUrl('saving');
}

/**
 * The URL of Formulize's "working" animation, in the site's language where there is one.
 *
 * Full screen this is what shows in #workingmessage while a list reloads (see
 * entriesdisplay.php). The right drawer shows it while it loads a form, for the same
 * reason it shows the saving animation while it saves (see formulize_savingGraphicUrl).
 *
 * @return string Absolute URL of the working animation
 */
function formulize_workingGraphicUrl() {
	return formulize_languageGraphicUrl('working');
}

/**
 * The URL of one of Formulize's language specific animations, images/<name>-<language>.gif,
 * falling back to the english one when the site's language has none.
 *
 * @param string $name The animation, ie: saving or working
 * @return string Absolute URL of the animation
 */
function formulize_languageGraphicUrl($name) {
	global $xoopsConfig;
	$language = isset($xoopsConfig['language']) ? $xoopsConfig['language'] : 'english';
	if(file_exists(XOOPS_ROOT_PATH."/modules/formulize/images/".$name."-".$language.".gif")) {
		return XOOPS_URL."/modules/formulize/images/".$name."-".$language.".gif";
	}
	return XOOPS_URL."/modules/formulize/images/".$name."-english.gif";
}

// prints a scoped inline <style> block overriding one of the formulize icon CSS custom
// properties (--formulize-loe-icon or --formulize-de-icon), so a single screen/subform
// instance can use a different icon glyph than the shared formulize.css default, without
// editing that heavily cached, sitewide file. Guarded so the same scope/variable pair is
// only printed once per page, even if called multiple times (e.g. re-renders, ajax panels).
// $glyphHex is the icon font codepoint's hex digits only (e.g. "f114"), matching the
// "\f114" escape syntax already used for these glyphs in formulize.css.
function formulize_printIconStyleOverride($cssSelector, $cssVar, $glyphHex) {
	$guardKey = $cssSelector . '|' . $cssVar;
	if (!empty($GLOBALS['formulize_iconStyleOverridesOutput'][$guardKey])) {
		return;
	}
	$GLOBALS['formulize_iconStyleOverridesOutput'][$guardKey] = true;
	if (!preg_match('/^[0-9a-fA-F]+$/', $glyphHex)) {
		return;
	}
	print "<style>" . htmlspecialchars($cssSelector, ENT_QUOTES) . " { " . htmlspecialchars($cssVar, ENT_QUOTES) . ": \"\\" . $glyphHex . "\"; }</style>\n";
}

/**
 * Get list of candidate owners for form entries
 *
 * @param int $fid Form ID.
 * @param string $permRequired The type of permission required to get back a list. Used by callers to verify the user should be doing this operation. Valid values are 'add' or 'update' (or, more specifically, anything including 'add' and anything not including 'add' in the string)
 * @return array List of names keyed by user id
 */
function getListOfCandidateOwnersForFormEntries($fid, $permRequired = 'add') {

	global $xoopsDB, $xoopsUser;
	$mid = getFormulizeModId();
	$groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
	$member_handler = xoops_gethandler('member');
	$gperm_handler = xoops_gethandler('groupperm');
	static $namesForForms = array();

	// if user can't add proxy entries or update entry ownership, then return empty array
	$permRequired = strstr($permRequired, 'add') !== false ? 'add_proxy_entries' : 'update_entry_ownership';
	if(!$gperm_handler->checkRight($permRequired, $fid, $groups, $mid)) {
		return array();
	}

	// return from cache early
	if(isset($namesForForms[$fid])) {
		return $namesForForms[$fid];
	}

	$add_groups = $gperm_handler->getGroupIds("add_own_entry", $fid, $mid);
	// May 5, 2006 -- limit to the user's own groups unless the user has global scope
	if(!$globalscope = $gperm_handler->checkRight("view_globalscope", $fid, $groups, $mid)) {
		$add_groups = array_intersect($add_groups, $groups);
	}

	// build the user list based on the membership of the groups identified above
	$all_add_users = array();
	foreach($add_groups as $grp) {
		$add_users = $member_handler->getUsersByGroup($grp); // single query to get all users in the group, instead of multiple queries for each user id if we were getting objects
		$all_add_users = array_merge((array)$add_users, $all_add_users);
		unset($add_users);
	}
	$unique_users = array_unique($all_add_users);

	// if there is a user 0 that has been found, that's an error, cleanup DB and remove errant user id from the array
	if(in_array(0,$unique_users)) {
		$cleanupSQL = "DELETE FROM ".$xoopsDB->prefix('groups_users_link')." WHERE uid=0";
		$xoopsDB->queryF($cleanupSQL);
		$unique_users = array_diff($unique_users, array(0));
	}

	// build the names list based on the user ids retrieved above
	$names = array();
	if(!empty($unique_users)) {
		$uidList = implode(',', array_map('intval', $unique_users));
		$sql = "SELECT `uid`, `name`, `uname` FROM " . $xoopsDB->prefix("users") . " WHERE uid IN ($uidList)";
		if($res = $xoopsDB->query($sql)) {
			while($record = $xoopsDB->fetchArray($res)) {
				$names[$record['uid']] = $record['name'] ? $record['name'] : $record['uname']; // use the uname if there is no full name
			}
		} else {
			throw new Exception("Error fetching user names for candidate owners: " . $xoopsDB->error());
		}
	}
	asort($names);
	$namesForForms[$fid] = $names; // cache for future calls
	return $names;
}

/**
 * Update the ownership information on a given form entry, if the current user has permission to do so.
 * Silently does nothing if the user lacks the update_entry_ownership permission, or if the new owner is
 * not a valid candidate owner for the form (per getListOfCandidateOwnersForFormEntries).
 *
 * @param int $updateOwnerFid Form ID that the entry belongs to.
 * @param int $updateOwnerNewOwnerId User ID of the new owner.
 * @param int $updateOwnerEntryId Entry ID to reassign.
 * @return bool True if the user has permission and the operation succeeded, false otherwise
 * @throws Exception If the underlying database write fails.
 */
function updateOwnerForFormEntry($updateOwnerFid, $updateOwnerNewOwnerId, $updateOwnerEntryId) {
	global $xoopsUser;
	$gperm_handler = xoops_gethandler('groupperm');
	$mid = getFormulizeModId();
	$groups = $xoopsUser ? $xoopsUser->getGroups() : array(XOOPS_GROUP_ANONYMOUS);
	if($gperm_handler->checkRight("update_entry_ownership", $updateOwnerFid, $groups, $mid)
		AND array_key_exists($updateOwnerNewOwnerId, getListOfCandidateOwnersForFormEntries($updateOwnerFid, 'update'))
	) {
		$data_handler_for_owner_updating = new formulizeDataHandler($updateOwnerFid);
		if(!$data_handler_for_owner_updating->setEntryOwnerGroups($updateOwnerNewOwnerId, $updateOwnerEntryId, true)) { // final true causes an update, instead of a normal setting of the groups from scratch.  Entry's creation user is updated too.
			throw new Exception("Could not update the entry ownership information.  Please report this to the webmaster right away, including which entry you were trying to update.");
		}
		$data_handler_for_owner_updating->updateCaches($updateOwnerEntryId);
		return true;
	}
	return false;
}

/**
 * Get the standard (non-DST) UTC offset in hours for a given timezone name.
 * Checks January and July to find a non-DST month, covering both hemispheres.
 *
 * @param string $timezoneName The timezone name, either with spaces (e.g. "America/New York") or underscores (e.g. "America/New_York")
 * @return float The standard offset in hours (e.g. -5.0 for Eastern, 5.5 for India)
 */
function formulize_getStandardTimezoneOffset($timezoneName) {
	$tzName = str_replace(' ', '_', $timezoneName);
	$tz = new DateTimeZone($tzName);
	$jan = new DateTime('January 15', $tz);
	if (!$jan->format('I')) {
		$standardOffset = $tz->getOffset($jan) / 3600;
	} else {
		$jul = new DateTime('July 15', $tz);
		$standardOffset = $tz->getOffset($jul) / 3600;
	}
	return round($standardOffset, 1);
}

/**
 * Generate the list of official IANA timezones, sorted alphabetically,
 * with underscores replaced by spaces for display. Uses PHP's
 * timezone_identifiers_list() so the list stays current with PHP updates.
 *
 * @return array Indexed array of timezone names (e.g. "America/Toronto")
 */
function formulize_getTimezoneList() {
	$timezones = timezone_identifiers_list();
	$labels = array();
	foreach ($timezones as $tz) {
		$labels[] = str_replace('_', ' ', $tz);
	}
	sort($labels);
	return array_values($labels);
}

/**
 * Update the profile_field options for the timezone field with the full
 * list of official IANA timezones.
 *
 * @param object $db Database connection object ($xoopsDB or equivalent)
 */
function formulize_update_timezone_options($db) {
	$options = formulize_getTimezoneList();
	$serialized = serialize($options);
	$sql = "UPDATE " . $db->prefix("profile_field") . " SET field_options = " . $db->quoteString($serialized) . " WHERE field_name = 'timezone'";
	$db->queryF($sql);
}

/**
 * Get the SMS providers that are available on this site, ie: the provider classes in
 * libraries/icms/messaging/sms/. Each file is named {Name}Provider.php, and {Name} is the value
 * that the sms_provider setting stores and icms_messaging_SmsHandler loads. A provider class can
 * declare a LABEL constant to give itself a friendlier name in the setting, otherwise the name is used.
 *
 * @return array Provider name => label, sorted by label
 */
function formulize_getSmsProviders() {
	$providers = array();
	foreach ((array) glob(ICMS_ROOT_PATH . '/libraries/icms/messaging/sms/*Provider.php') as $providerFile) {
		$name = substr(basename($providerFile), 0, -strlen('Provider.php'));
		if (!preg_match('/^[A-Za-z0-9]+$/', $name)) {
			continue;
		}
		$providerClass = 'icms_messaging_sms_' . $name . 'Provider';
		require_once $providerFile;
		if (!class_exists($providerClass)) {
			continue;
		}
		$providers[$name] = defined($providerClass . '::LABEL') ? constant($providerClass . '::LABEL') : $name;
	}
	asort($providers);
	return $providers;
}

/**
 * Update the options for the SMS provider setting so they match the SMS provider classes on this site.
 * Adding a provider is then just a matter of adding its class file, and the next update makes it selectable.
 *
 * @param object $db Database connection object ($xoopsDB or equivalent)
 * @return bool FALSE if the options could not be written
 */
function formulize_update_sms_provider_options($db) {
	$cat = defined('ICMS_CONF_MAILER') ? ICMS_CONF_MAILER : 6;
	$sql = "SELECT conf_id FROM " . $db->prefix("config") . " WHERE conf_name = 'sms_provider' AND conf_modid = 0 AND conf_catid = " . intval($cat);
	if (!$res = $db->queryF($sql) OR !$row = $db->fetchRow($res)) {
		return true; // no SMS provider setting on this site, so nothing to update
	}
	$confId = intval($row[0]);
	$optionTable = $db->prefix("configoption");
	if (!$db->queryF("DELETE FROM $optionTable WHERE conf_id = $confId")) {
		return false;
	}
	foreach (formulize_getSmsProviders() as $name => $label) {
		if (!$db->queryF("INSERT INTO $optionTable (`confop_name`, `confop_value`, `conf_id`) VALUES (" . $db->quoteString($label) . ", " . $db->quoteString($name) . ", $confId)")) {
			return false;
		}
	}
	return true;
}

/**
 * Gets the aria sort value for the current element handle
 *
 * @param string $elementHandle - handle of the element being checked
 * @return string Returns the aria sort value
 */
function getAriaSort($elementHandle) {
	$sort = isset($_POST['sort']) ? $_POST['sort'] : null;
	$order = isset($_POST['order']) ? $_POST['order'] : null;
	$sortList = $sort ? explode(',', $sort) : [];
	$orderList = $order ? explode(',', $order) : [];

	$sortPos = array_search($elementHandle, $sortList);
	if ($sortPos !== false) {
		$sfOrder = isset($orderList[$sortPos]) ? $orderList[$sortPos] : '';
		if ($sfOrder == 'SORT_ASC' || $sfOrder == '') {
			return 'ascending';
		}
		if ($sfOrder == 'SORT_DESC') {
			return 'descending';
		}
	}
	return 'none';
}

/**
 * Gets the tooltip title and sort icon markup for a column header based on the
 * current sort state and the element handle of the column.
 *
 * The title will indicate that the column can be sorted, and if there is a
 * primary sort on another column, it will also hint that shift+click can be
 * used to add this column to the sort. The icon will show an up or down arrow
 * if this column is currently sorted, and if there are multiple sorted columns,
 * it will also show a badge with the sort priority (1st, 2nd, 3rd, etc).
 *
 * @param string $elementHandle - the handle of the element for the column header
 * we are generating the title and icon for
 * @return array Returns an array with two elements: [0] => the tooltip title
 * for the column header, [1] => the HTML markup for the sort icon (which may be
 * an empty string if the column is not currently sorted)
 */
function getSortTitleAndIcon($elementHandle) {

	$sort = isset($_POST['sort']) ? $_POST['sort'] : null;
	$order = isset($_POST['order']) ? $_POST['order'] : null;
	$sortList = $sort ? explode(',', $sort) : [];
	$orderList = $order ? explode(',', $order) : [];

	// build title: hint at shift+click when there's a primary sort and this column isn't already sorted
	$title = _formulize_DE_SORTTHISCOL;
	if ($sort && !in_array($elementHandle, $sortList)) {
		$title = _formulize_DE_SORTTHISCOL . ' | ' . _formulize_DE_SHIFTSORT;
	}

	// build icon: direction arrow and priority badge if this column is an active sort column
	$icon = '';
	$sortPos = array_search($elementHandle, $sortList);
	if ($sortPos !== false) {
		$sfOrder = isset($orderList[$sortPos]) ? $orderList[$sortPos] : '';
		$iconClass = $sfOrder == "SORT_DESC" ? "fa-solid fa-arrow-down-wide-short" : "fa-solid fa-arrow-up-wide-short"; // Font Awesome 6
		$sortPos = ($sortPos + 1);
		// append st, nd, rd, th to the sort position number for the badge
		if ($sortPos == 1) {
			$sortPos .= '<sup>st</sup>';
		} elseif ($sortPos == 2) {
			$sortPos .= '<sup>nd</sup>';
		} elseif ($sortPos == 3) {
			$sortPos .= '<sup>rd</sup>';
		} else {
			$sortPos .= '<sup>th</sup>';
		}
		$badge = count($sortList) > 1 ? "($sortPos)" : "";
		$icon = "<i class='$iconClass'></i> $badge";
	}

	return [$title, $icon];
}

/**
 * Check if conditions are met for a given entry.
 * Evaluates a standard condition array, which is an array with the following keys: [elements[], ops[], terms[], types[]], where each of those is an array with the same number of items, and each item corresponds to a condition.  So elements[0], ops[0], terms[0], and types[0] together make up the first condition, and so on.
 * Compares a given entry to the conditions to see if they pass or not.
 * Used for element display conditions, and also for evaluating per-group conditions for entries_are_users default groups.
 * See ai-context/conditions.md.
 * @param array $elementFilterSettings The filter settings array [elements[], ops[], terms[], types[]]
 * @param int $form_id The form ID
 * @param int|string $entry_id The entry ID or "new"
 * @param object|null $elementObject The element object (optional, used for error messages)
 * @param int $frid The form relationship ID. 0 = no relationship, -1 = primary relationship. Default 0.
 * @param string $cacheId A string to append to the cache key to bypass cache when needed. Normally, the state of the entry is reused from the first time the function is called. If the absolute current state of data should be used, you can specify an arbitrary value for the cache ID and a fresh copy of data will be used. All requests with the same cache ID will reuse the same data as retrieved from the first time that cache ID was used. This is useful inside loops where the previous state of data from the last time this function was called prior to the loop, will not be correct.
 * @return int 1 if conditions are met, 0 if not. If there are no conditions, returns 1.
 */
function checkConditionsAgainstAnEntry($elementFilterSettings, $form_id, $entry_id, $elementObject = null, $frid = 0, $cacheId = "") {
	// need to check if there's a condition on this element that is met or not
	static $cachedEntries = array();
	if(!formulize_isNewEntryId($entry_id)) {
		$cacheKey = $form_id.'_'.$entry_id.'_'.$frid.$cacheId;
		if(!isset($cachedEntries[$cacheKey])) {
			$cachedEntries[$cacheKey] = gatherDataset($form_id, filter: $entry_id, frid: $frid, bypassCache: true);
		}
		$entryData = $cachedEntries[$cacheKey];
	}

	if(empty($elementFilterSettings) OR !is_array($elementFilterSettings) OR count((array)$elementFilterSettings) != 4) {
		return 1;
	}

	$filterElements = array_map('undoAllHTMLChars', $elementFilterSettings[0]);
	$filterOps = array_map('undoAllHTMLChars', $elementFilterSettings[1]);
	$filterTerms = array_map('undoAllHTMLChars', $elementFilterSettings[2]);
	$filterTypes = array_map('undoAllHTMLChars', $elementFilterSettings[3]);

	// find the filter indexes for 'match all' and 'match one or more'
	$filterElementsAll = array();
	$filterElementsOOM = array();
	for($i=0;$i<count((array) $filterTypes);$i++) {
		if($filterTypes[$i] == "all") {
			$filterElementsAll[] = $i;
		} else {
			$filterElementsOOM[] = $i;
		}
	}

	// setup evaluation condition as PHP and then eval it so we know if we should include this element or not
	$evaluationCondition = "if(";

	$evaluationConditionAND = buildEvaluationCondition("AND",$filterElementsAll,$filterElements,$filterOps,$filterTerms,$entry_id,$entryData);
	$evaluationConditionOR = buildEvaluationCondition("OR",$filterElementsOOM,$filterElements,$filterOps,$filterTerms,$entry_id,$entryData);

	if($evaluationConditionAND === false OR $evaluationConditionOR === false) {
		$errorContext = $elementObject ? "form element ".$elementObject->getVar('ele_id') : "a condition filter for form ".$form_id;
		exit("Fatal Formulize Error: ".$errorContext." is misconfigured. Please notify the webmaster.");
	}

	$evaluationCondition .= $evaluationConditionAND;
	if( $evaluationConditionOR ) {
		if( $evaluationConditionAND ) {
			$evaluationCondition .= " AND (" . $evaluationConditionOR . ")";
		} else {
			$evaluationCondition .= $evaluationConditionOR;
		}
	}

	$evaluationCondition .= ") {\n";
	$evaluationCondition .= "  \$passedCondition = true;\n";
	$evaluationCondition .= "}\n";

	$passedCondition = false;
	eval($evaluationCondition);

	$allowed = 1;
	if(!$passedCondition) {
		$allowed = 0;
	}
	return $allowed;
}

/**
 * Build a PHP eval()-able boolean condition string for a set of filter conditions.
 *
 * Translates Formulize filter settings (elements, operators, terms) into a PHP expression
 * that can be eval()'d to determine whether a given entry satisfies the conditions.
 * Called by checkConditionsAgainstAnEntry() for both "match all" and "match one or more" sets.
 *
 * @param string  $match          'AND' or 'OR' — determines the logical join
 * @param int[]   $indexes        Array of position indexes into the filter arrays to include
 * @param array   $filterElements Array of element handles or metadata field names
 * @param array   $filterOps      Array of comparison operator strings
 * @param array   $filterTerms    Array of comparison term values
 * @param mixed   $entry          The entry ID or 'new'
 * @param array   $entryData      Pre-fetched entry data from gatherDataset()
 * @return string|false PHP boolean expression string, or false on invalid input
 */
function buildEvaluationCondition($match,$indexes,$filterElements,$filterOps,$filterTerms,$entry,$entryData) {
	$evaluationCondition = "";

	// convert the internal database representation to the displayed value, if this element has uitext that we're supposed to use
	// and normalize yes/no terms into the translated text that datasets contain, since the conditions are evaluated against dataset values
	$element_handler = xoops_getmodulehandler('elements', 'formulize');

	foreach ($filterElements as $key => $element) {
		if(!isMetaDataField($element)) {
			// make sure that the filterElements array is using handles, as originally designed and required by code below
			if($filterElementObject = $element_handler->get($element)) {
				$filterElements[$key] = $filterElementObject->getVar('ele_handle');
			} else {
				return false;
			}
			$element_metadata = formulize_getElementMetaData($element, !is_numeric($element));
			if($element_metadata['ele_uitextshow'] AND isset($element_metadata['ele_uitext'])) {
				$filterTerms[$key] = formulize_swapUIText($filterTerms[$key], unserialize($element_metadata['ele_uitext']));
			}
			// yn elements (and their subclasses) store codes but their dataset values are translated
			// Yes/No text, so convert whatever the user typed into the standard readable value
			// that datasets contain in the active language. Leave the term alone if it doesn't
			// convert to anything, so an invalid term fails to match, rather than matching blanks.
			if(elementTypeIsOrExtends($element_metadata['ele_type'], 'yn') AND $filterTerms[$key] !== '') {
				$ynTypeHandler = xoops_getmodulehandler($element_metadata['ele_type']."Element", "formulize");
				$dbValue = $ynTypeHandler->prepareLiteralTextForDB($filterTerms[$key], $filterElementObject);
				$convertedTerm = $ynTypeHandler->prepareDataForDataset($dbValue, $filterElementObject->getVar('ele_handle'), 0);
				if($convertedTerm !== "") {
					$filterTerms[$key] = $convertedTerm;
				}
			}
		}
	}

	for($io=0;$io<count((array) $indexes);$io++) {
		$i = $indexes[$io];
		if(!($evaluationCondition == "")) {
			$evaluationCondition .= " $match ";
		}
		$operatorIsIN = ($filterOps[$i] == 'IN');
		$filterOps[$i] = formulize_operatorForINCondition($filterOps[$i], (isMetaDataField($filterElements[$i]) ? false : $element_handler->get($filterElements[$i])), $filterTerms[$i]);
		$referenceElement = formulize_elementInReference($filterTerms[$i]);
		switch($filterOps[$i]) {
			case "=";
				$thisOp = "==";
				break;
			case "NOT";
				$thisOp = "!=";
				break;
			default:
				$thisOp = $filterOps[$i];
		}
		if($filterTerms[$i] === "{BLANK}") {
			$filterTerms[$i] = "";
		}

		$filterTerms[$i] = parseUserAndToday($filterTerms[$i]);

		// convert { } element references to their API format version (prepValues function output), unless the filter element is creation_uid or mod_uid
		$referencedValues = null; // what a reference holds. It can be several values, which is not one term to compare with
		if(substr($filterTerms[$i],0,1) == "{" AND substr($filterTerms[$i],-1)=="}") {
			$handle_reference = substr($filterTerms[$i],1,-1);
			if($filterElements[$i] != 'creation_uid' AND $filterElements[$i] != 'mod_uid') { // comparing to a regular element, get the db value
				$filterTerms[$i] = formulize_isNewEntryId($entry) ? '' : getValue($entryData[0], $handle_reference); // get blank, but we could try to get defaults like below
				$referencedValues = (array) $filterTerms[$i];
				$filterTerms[$i] = is_array($filterTerms[$i]) ? '' : $filterTerms[$i];
			} elseif(!formulize_isNewEntryId($entry)) { // comparing to user metadata field, entry is not new
				// take a wild guess that the reference is to something that should be a uid in the db...
				$element_handler = xoops_getmodulehandler('elements', 'formulize');
				$form_handler = xoops_getmodulehandler('forms', 'formulize');
				$elementObject = $element_handler->get($handle_reference);
				$formObject = $form_handler->get($elementObject->getVar('id_form'));
				global $xoopsDB;
				$sql = 'SELECT '.formulize_db_escape($handle_reference).' FROM '.$xoopsDB->prefix('formulize_'.$formObject->getVar('form_handle')).' WHERE entry_id = '.intval($entry);
				$res = $xoopsDB->query($sql);
				$row = $xoopsDB->fetchRow($res);
				$filterTerms[$i] = $row[0];
				if($operatorIsIN AND $referenceElement AND $referenceElement->canHaveMultipleValues AND !$referenceElement->isLinked) {
					$referencedValues = explode('*=+*:', (string) $row[0]); // a list of users that holds several
				}
			} else { // comparing to user metadata field, entry is new
					$filterTerms[$i] = 0;
			}
		}

		$entryKey = is_numeric($entry) ? intval($entry) : $entry;
		if(isset($GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$entryKey]) AND array_key_exists($filterElements[$i], $GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$entryKey])) {
			$compValue = $GLOBALS['formulize_asynchronousFormDataInAPIFormat'][$entryKey][$filterElements[$i]];
		} elseif(formulize_isNewEntryId($entry)) {
			$elementObject = $element_handler->get($filterElements[$i]);
			if(is_object($elementObject)) {
				$defaultValueMap = getEntryDefaultsInDBFormat($elementObject);
				$compValue = isset($defaultValueMap[$elementObject->getVar('ele_handle')]) ? $defaultValueMap[$elementObject->getVar('ele_handle')] : "";
			} else {
				$compValue = "";
			}
		} else {
			$compValue = getValue($entryData[0], $filterElements[$i]);
		}

		// dates are compared as YYYY-MM-DD, whatever format the dataset shows them in, and the term is converted the same way it is for SQL, ie: a date
		// written out becomes YYYY-MM-DD, and a term that names a span of time is compared with its start and end (see formulize_dateSpanInTerm and formulize_dateSpanComparison)
		// LIKE on a date matches part of the date as stored, YYYY-MM-DD, or as the site shows it, ie: 03/2026 on a site that shows dates as d/m/Y, the same as SQL does
		// When an entry was made or modified has a time as well. The dataset has them as the server stores them, YYYY-MM-DD HH:MM:SS, which is what a span is in for those.
		$dateExpression = "";
		$dateField = isMetaDataField($filterElements[$i]) ? false : $element_handler->get($filterElements[$i]);
		if(!is_array($compValue) AND _conditionIsOnADate($dateField, $filterElements[$i])) {
			$columnHasTime = !is_object($dateField);
			if(!$columnHasTime) {
				$compValue = formulize_dateValueAsISO($compValue);
				if(!formulize_termIsADate($compValue)) {
					$compValue = ""; // an empty date from old data, 0000-00-00, shows up in a dataset as something that isn't a date, and it is blank, the same as in SQL
				}
			}
			if($filterTerms[$i] !== '' AND $thisOp != 'IN') {
				$dateComparisonValue = "'".addslashes((string) $compValue)."'";
				$isLike = ($thisOp == 'LIKE' OR $thisOp == 'NOT LIKE');
				if($dateSpan = formulize_dateSpanInTerm($filterTerms[$i], $columnHasTime, $isLike)) {
					$dateExpression = (string) formulize_dateSpanComparison($thisOp, $dateComparisonValue, "'".addslashes($dateSpan['start'])."'", "'".addslashes($dateSpan['end'])."'");
				} else {
					$dateTermAsTyped = $filterTerms[$i];
					if(!$columnHasTime) {
						$dateTypeHandler = xoops_getmodulehandler($dateField->getVar('ele_type')."Element", "formulize");
						$filterTerms[$i] = $dateTypeHandler->prepareLiteralTextForDB($filterTerms[$i], $dateField, $isLike);
					}
					if($isLike AND !$columnHasTime) {
						$dateAsShown = $compValue !== '' ? date(_SHORTDATESTRING, strtotime($compValue)) : '';
						$inDate = "(stristr($dateComparisonValue, '".addslashes($filterTerms[$i])."') !== false OR stristr('".addslashes($dateAsShown)."', '".addslashes($dateTermAsTyped)."') !== false)";
						$dateExpression = $thisOp == 'LIKE' ? $inDate : "!$inDate";
					} elseif(!$isLike AND !formulize_termIsADate($filterTerms[$i])) {
						$dateExpression = formulize_dateComparedWithTermThatIsNotADate($thisOp) ? 'TRUE' : 'FALSE';
					}
				}
			}
		}

		// times are compared as HH:MM:SS, whatever format the dataset shows them in, the same as the database compares them, and the term is read the same way, ie: 1:30pm becomes 13:30:00
		// LIKE matches the time as the dataset shows it, the same as SQL does, see formulize_timeSearchTerm. A blank has nothing in it, so NOT LIKE takes it in.
		$timeExpression = "";
		$timeField = $dateField; // the element the condition is on, if it's an element
		if(!is_array($compValue) AND is_object($timeField) AND elementTypeIsOrExtends($timeField, 'time')) {
			$timeTypeHandler = xoops_getmodulehandler($timeField->getVar('ele_type')."Element", "formulize");
			$timeFormats = $timeTypeHandler->getTimeFormatStrings($timeField);
			$timeAsShown = (string) $compValue;
			$compValue = formulize_timeValueAsISO($compValue, $timeFormats);
			if($filterTerms[$i] !== '' AND $thisOp == 'IN') {
				// the terms are read as times, and the ones that aren't times are left out, the same as SQL (see formulize_termIsATime). With none left, nothing is in the list.
				$listedTimes = array();
				foreach(explode(',', $filterTerms[$i]) as $listedTerm) {
					$listedTerm = trim(htmlspecialchars_decode($listedTerm, ENT_QUOTES), " \n\r\t\v\x00\"'");
					$listedTime = formulize_timeValueAsISO((string) $timeTypeHandler->prepareLiteralTextForDB($listedTerm, $timeField), $timeFormats);
					if(formulize_termIsATime($listedTime)) {
						$listedTimes[] = $listedTime;
					}
				}
				$timeExpression = ($compValue !== '' AND in_array($compValue, $listedTimes, true)) ? 'TRUE' : 'FALSE';
			} elseif($filterTerms[$i] !== '') {
				if($thisOp == 'LIKE' OR $thisOp == 'NOT LIKE') {
					$timeSearch = formulize_timeSearchTerm($filterTerms[$i], $timeTypeHandler->prepareLiteralTextForDB($filterTerms[$i], $timeField, true), $timeFormats);
					$inTime = formulize_timeMatchesSearch($timeAsShown, $compValue, $timeSearch);
					$timeExpression = ($inTime == ($thisOp == 'LIKE')) ? 'TRUE' : 'FALSE';
				} else {
					$filterTerms[$i] = formulize_timeValueAsISO($timeTypeHandler->prepareLiteralTextForDB($filterTerms[$i], $timeField), $timeFormats);
					// a term that isn't a time can't be compared with one, the same as dates, see formulize_dateComparedWithTermThatIsNotADate
					if(!formulize_termIsATime($filterTerms[$i]) AND ($everyTimeMatches = formulize_dateComparedWithTermThatIsNotADate($thisOp)) !== null) {
						$timeExpression = $everyTimeMatches ? 'TRUE' : 'FALSE';
					}
				}
			}
		}

		// when a reference or the field holds several values, = and LIKE mean the field has any of the referenced values, and != and NOT LIKE mean it has none of them, the same as SQL
		// (see _anyOfComparisonForConditionsFilterSQL). A blank reference means the field is blank, or not blank. LIKE can find a referenced value in part of one of the field's values,
		// see formulize_referenceLikeLooksInPartOfAValue. IN is the same, when either side can hold several values, however many each one has in it now.
		$referenceExpression = "";
		$referenceIsAListForIN = ($operatorIsIN AND $referenceElement AND ($thisOp == 'LIKE' OR $referenceElement->canHaveMultipleValues));
		if($referencedValues !== null AND (is_array($compValue) OR count($referencedValues) > 1 OR $referenceIsAListForIN) AND in_array($thisOp, array('==', '!=', 'LIKE', 'NOT LIKE', 'IN'))) {
			$withoutBlanks = function($thisValue) { return $thisValue !== ''; };
			$referencedTexts = array_filter(array_map('strval', $referencedValues), $withoutBlanks);
			$fieldTexts = array_filter(array_map('strval', (array) $compValue), $withoutBlanks);
			if(empty($referencedTexts)) {
				$fieldHasOne = empty($fieldTexts);
			} elseif(formulize_referenceLikeLooksInPartOfAValue((isMetaDataField($filterElements[$i]) ? false : $element_handler->get($filterElements[$i])), $thisOp)) {
				$fieldHasOne = false;
				foreach($fieldTexts as $fieldText) {
					foreach($referencedTexts as $referencedText) {
						if(stripos($fieldText, $referencedText) !== false) {
							$fieldHasOne = true;
						}
					}
				}
			} else {
				$fieldHasOne = count(array_intersect($fieldTexts, $referencedTexts)) > 0;
			}
			$referenceExpression = ($fieldHasOne == ($thisOp == '==' OR $thisOp == 'LIKE' OR $thisOp == 'IN')) ? 'TRUE' : 'FALSE';
		}

		$fieldValues = !is_array($compValue) ? array($compValue) : (empty($compValue) ? array('') : $compValue); // IN looks for each of the field's values in the list
		if(is_array($compValue)) {
			if($thisOp == "==") {
				$thisOp = "LIKE";
			}
			if($thisOp == "!=") {
				$thisOp = "NOT LIKE";
			}
			$compValue = addslashes(implode(",",$compValue));
		} else {
			$compValue = is_string($compValue) ? addslashes($compValue) : $compValue;
		}
		$compValueQuoted = is_numeric($compValue) ? $compValue : "'".$compValue."'";

		$rawFilterTerms = $filterTerms[$i];
		$filterTermToUse = addslashes($filterTerms[$i]);

    // in PHP 8 can't use empty strings for comparison in stristr because it will always give a false positive
		// a blank value is not before or after anything, on either side of the comparison, the same as SQL, rather than '' coming before every other value when compared as text
		if(formulize_operatorComparesOrder($thisOp) AND ($compValue === '' OR $compValue === null OR $filterTermToUse === '')) {
			$evaluationCondition .= 'FALSE';
		} elseif($dateExpression) {
			$evaluationCondition .= $dateExpression;
		} elseif($timeExpression) {
			$evaluationCondition .= $timeExpression;
		} elseif($referenceExpression) {
			$evaluationCondition .= $referenceExpression;
		} elseif($thisOp == "LIKE" AND $filterTermToUse != '') {
			$evaluationCondition .= "stristr('".$compValue."', '".$filterTermToUse."')";
		} elseif($thisOp == "NOT LIKE" AND $filterTermToUse != '') {
			$evaluationCondition .= "!stristr('".$compValue."', '".$filterTermToUse."')";
    } elseif($thisOp == "LIKE") {
      $evaluationCondition .= $compValue ? 'FALSE' : 'TRUE';
    } elseif($thisOp == "NOT LIKE") {
      $evaluationCondition .= $compValue ? 'TRUE' : 'FALSE';
		} elseif($thisOp == "IN") {
			$cleanTerms = array();
			foreach(explode(',',$rawFilterTerms) as $ft) {
				$cleanTerms[] = addslashes(trim(htmlspecialchars_decode($ft, ENT_QUOTES), " \n\r\t\v\x00\"'"));
			}
			$fieldValuesInList = array();
			foreach($fieldValues as $fieldValue) {
				$fieldValueQuoted = is_numeric($fieldValue) ? $fieldValue : "'".addslashes((string) $fieldValue)."'";
				$fieldValuesInList[] = "in_array(".$fieldValueQuoted.", array('".implode("','",$cleanTerms)."'))";
			}
			$evaluationCondition .= "(".implode(" OR ", $fieldValuesInList).")";
		} else {
			$filterTermToUse = is_numeric($filterTermToUse) ? $filterTermToUse : "'".$filterTermToUse."'";
			$evaluationCondition .= "$compValueQuoted $thisOp $filterTermToUse";
		}
	}

	return $evaluationCondition;
}

/**
 * Draw the "Use AI" menu section for the Formulize menu block.
 *
 * Returns both an HTML string (for non-template menu mode) and a structured data array
 * (for template menu mode). Returns array(false, false) if the AI Assistant is not enabled.
 *
 * The link carries the js-open-ai class, so the drawer component (include/js/drawer.js)
 * opens the assistant in the right slide-out drawer, over the page the person is on. Its
 * href still goes to /ai/, the assistant as a full page, for a new tab or without scripts.
 *
 * Lyris has no menu item at all: it puts the same js-open-ai link in the theme's top bar
 * instead. See themes/Lyris/theme.html.
 *
 * @return array Two-element array: [string|false $htmlContent, array|false $dataArray]
 */
function drawAIAssistantMenuSection() {
	global $xoopsConfig;
	if ($xoopsConfig['theme_set'] == 'Lyris') {
		return array(false, false);
	}
	if (!isAIAssistantEnabled()) {
		return array(false, false);
	}

	$aiUrl = XOOPS_URL . "/ai/";
	$currentURL = getCurrentURL();

	$isActive = strpos($currentURL, '/ai/') !== false;
	$menuActive = $isActive ? ' menuActive' : '';

	$title = 'Use AI';

	$block = "<a class=\"menuMain$menuActive js-open-ai\" href=\"$aiUrl\">$title</a>";

	$data = array(
		'url' => $aiUrl,
		'title' => $title,
		'active' => ($isActive ? 1 : 0),
		'target' => '',
		'icon' => '',
		// added to the link's class by templates/blocks/menu.html
		'linkClass' => 'js-open-ai'
	);

	return array($block, $data);
}

/**
 * Is this request being made by Javascript in the background, rather than by the browser loading a page?
 * True for jQuery's ajax requests, which say so in the X-Requested-With header, and for direct calls to
 * readelements.php, which only ever happen in the background (the same check include/common.php makes).
 *
 * @return bool
 */
function formulize_isAjaxRequest() {
	return ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest')
		OR strstr(getCurrentURL(), "/modules/formulize/include/readelements.php"));
}

/**
 * A message for the user, such as an error when saving, as a Formulize UI callout. In a background request the
 * message is returned as plain text instead, since whoever made the request shows it as text, ie: in an alert.
 *
 * @param string $message The message. Plain text, which is escaped here.
 * @param string $tone Optional. info, success, warning or danger. Default is danger.
 * @param string $title Optional. A short first line, in bold, saying what happened.
 * @param string $linkUrl Optional. A page to go to next, such as one to sign in on, offered after the message as a
 * link. Left out of the plain text of a background request, which has nowhere to show a link.
 * @param string $linkText Optional. The text of that link. Plain text, which is escaped here.
 * @return string The callout markup, or the plain text of the message in a background request
 */
function formulize_userMessage($message, $tone = 'danger', $title = '', $linkUrl = '', $linkText = '') {
	if(formulize_isAjaxRequest()) {
		return trim($title.' '.$message);
	}
	$tone = in_array($tone, array('info', 'success', 'warning', 'danger')) ? $tone : 'danger';
	$titleMarkup = $title ? "<p class='fz-callout__title'>".htmlspecialchars($title)."</p>" : "";
	$linkMarkup = ($linkUrl AND $linkText) ? "<p><a href='".htmlspecialchars($linkUrl)."'>".htmlspecialchars($linkText)."</a></p>" : "";
	return "<div class='fz-callout fz-callout--$tone' role='status'>$titleMarkup<p>".htmlspecialchars($message)."</p>$linkMarkup</div>";
}

/**
 * The message for someone who may not see what they asked for, shown on the page in place of it. Every place that
 * turns someone away with a message on the page, rather than redirecting them, says so through this, so they all
 * say it the same way.
 *
 * @param string $message Optional. The message. Default is _NO_PERM, ie: "You do not have permission to view this
 * part of the website."
 * @param string $loginUrl Optional. A page to sign in on, offered with the message as a link, for someone who is
 * not signed in.
 * @return string The message, from formulize_userMessage
 */
function formulize_noPermissionMessage($message = '', $loginUrl = '') {
	$message = $message ? $message : _NO_PERM;
	$linkText = $loginUrl ? _LOGIN : '';
	return formulize_userMessage(
		message: $message,
		tone: 'warning',
		linkUrl: $loginUrl,
		linkText: $linkText
	);
}

/**
 * The names every quicksearch type goes by, derived from the one canonical list of types.
 *
 * A type shows up under three different names: the value stored in a screen's advanceview ('DateRange'), the key it is
 * packaged under in a column's quickSearches array ('dateRange'), and the template variable prefixes a webmaster writes
 * ('$quickDateRange<handle>' and '$quickSearchDateRange_<handle>'). All of it follows from the stored value, so adding a
 * type means adding it to formulizeHandler::listScreenSearchTypes() and building it in packageSearches(), nowhere else.
 *
 * Here rather than in entriesdisplay.php, beside the list it serves, because renaming an element rewrites those template
 * variables too - see formulizeElementsHandler::handleRewritesInFiles().
 *
 * @return array storedValue => array('key' => quickSearches key, 'prefixes' => array(short, long) template variable prefixes)
 */
function formulize_quickSearchTypeNames() {
    static $typeNames = null;
    if($typeNames === null) {
        $typeNames = array();
        foreach(formulizeHandler::listScreenSearchTypes() as $storedValue) {
            // the plain search box predates the convention the other types follow, so it keeps the names it has always had
            $typeNames[$storedValue] = ($storedValue == 'Box')
                ? array('key' => 'search', 'prefixes' => array('quickSearch', 'quickSearchBox_'))
                : array('key' => lcfirst($storedValue), 'prefixes' => array('quick'.$storedValue, 'quickSearch'.$storedValue.'_'));
        }
    }
    return $typeNames;
}

/**
 * Is this column a date, and so a candidate for the date oriented quicksearch filters?
 *
 * @param string $handle An element handle, or one of the date metadata field names
 * @return bool
 */
function formulize_handleIsDateColumn($handle) {
    if($handle == 'creation_datetime' OR $handle == 'mod_datetime') {
        return true;
    }
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    if(!$elementObject = $element_handler->get($handle)) {
        return false;
    }
    return $elementObject->holdsDates();
}

/**
 * Is this column a time of day, and so a candidate for the time range quicksearch filter?
 *
 * @param string $handle An element handle
 * @return bool
 */
function formulize_handleIsTimeColumn($handle) {
    if(isMetaDataField($handle)) {
        return false;
    }
    $element_handler = xoops_getmodulehandler('elements', 'formulize');
    if(!$elementObject = $element_handler->get($handle)) {
        return false;
    }
    return $elementObject->holdsTimes();
}

/**
 * The search interface a column gets when the screen showing it doesn't choose one: the element's own setting, or
 * its default (see formulizeElement::listSearchType()). Columns that are metadata fields get the interface that
 * suits them: a date range for the two dates, a simple box for the entry id, and the Search box for the rest.
 *
 * List screens, map screens and the columns the MCP tools write all use this, so a column gets the same interface
 * however it came to be shown.
 *
 * @param string $handle An element handle, or a metadata field name
 * @return string A stored value, as in formulizeHandler::listScreenSearchTypes()
 */
function formulize_defaultSearchTypeForColumn($handle) {
    static $types = array();
    $handle = (string) $handle;
    if(!isset($types[$handle])) {
        if($handle == 'creation_datetime' OR $handle == 'mod_datetime') {
            $types[$handle] = 'DateRange';
        } elseif($handle == 'entry_id') {
            $types[$handle] = 'Box';
        } elseif(isMetaDataField($handle)) {
            $types[$handle] = 'MultiFilter';
        } else {
            $element_handler = xoops_getmodulehandler('elements', 'formulize');
            $elementObject = $handle !== '' ? $element_handler->get($handle) : false;
            $types[$handle] = $elementObject ? $elementObject->listSearchType() : 'Box';
        }
    }
    return $types[$handle];
}

/**
 * For the screen settings pages: the search interface each column gets by default, and whether it holds dates or
 * times, so that choosing a column for a list or map screen can pick its search interface, and offer the date
 * oriented ones and the time range only where they work.
 *
 * @param array $handles The element handles and metadata field names the page offers as columns
 * @return array handle => array('type' => stored value, 'dates' => bool, 'times' => bool)
 */
function formulize_columnSearchDefaults($handles) {
    $defaults = array();
    foreach($handles as $handle) {
        if(!$handle) {
            continue;
        }
        $defaults[$handle] = array(
            'type' => formulize_defaultSearchTypeForColumn($handle),
            'dates' => formulize_handleIsDateColumn($handle),
            'times' => formulize_handleIsTimeColumn($handle)
        );
    }
    return $defaults;
}

// functions.php is split into files of related functions, in include/functions, which are all
// required here. They are part of this file, and nothing else should include them directly.
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions/pwa.php';
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions/linked_sources.php';
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions/alternate_urls.php';
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions/site_themes.php';
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions/element_scripts.php';
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions/activity_lists.php';
// not in include/functions, because formulize_deleteEntryLock.php requires it too, without the rest of Formulize
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/entryLocks.php';
// other necessary files with functions
include_once XOOPS_ROOT_PATH . "/modules/formulize/include/primary_relationship_functions.php";
include_once XOOPS_ROOT_PATH.'/modules/formulize/include/writeToFormulizeLog.php';

// after all the rest of the functions have been included... safety net to include common just in case it wasn't already.
include_once XOOPS_ROOT_PATH . "/modules/formulize/include/common.php";

