<?php
/**
 * Answers the searches that autocomplete elements make while the user types. Prints the items for the menu, as JSON.
 *
 * The request comes from the script in formulize_renderQuickSelect(), in class/selectElement.php, with:
 *   cache - the name of the file with the element's options. The element writes it to the cache folder when it's drawn.
 *   term - what the user typed
 *   current - the values already chosen, separated by commas, when the element allows more than one
 *   allow_new_values - 1 if the user can add a value that isn't one of the options, or 2 if they fill in the whole entry
 *     for it, in the drawer
 *   partial - 1 if the user clicked the link to show partial matches
 *
 * mainfile.php takes much longer to load than a search takes to run, so it's only loaded when the menu needs words
 * from the language files.
 */

include_once "autocomplete_search.php";

$cache = strstr($_GET['cache'], ".") ? "" : $_GET['cache']; // don't allow inclusion of badly formed cache filenames, could be hacking attempt
$term = $_GET['term'];
$currentlySelectedIds = explode(',', $_GET['current']);
$found = array();
$offerNewValue = false;
$offerPartialMatches = false;

if(file_exists("../../../cache/".$cache)) {
    include "../../../cache/".$cache;
} else {
    include "../../../".$cache; // if the file doesn't exist in the cache folder, then look in the root of the system
}

// The file sets an array of the options, in a variable with the same name as the file. So $$cache is that array.
// If the options are linked entries that include images, there's a second array with _thumbnails on the end of its name.
if (isset($$cache)) {
    $thumbnails = isset(${$cache.'_thumbnails'}) ? ${$cache.'_thumbnails'} : array();
    $matches = formulize_findAutocompleteMatches($$cache, $term, $currentlySelectedIds, !empty($_GET['partial']), $thumbnails);
    $found = $matches['items'];
    $offerPartialMatches = $matches['hasPartialMatches'];
    $offerNewValue = ($_GET['allow_new_values'] AND !$matches['termIsAnOption'] AND trim($term));
}

// $found can be empty with a new value on offer, and then the new value is the only item, so there's no need to say that nothing was found
$sayNoMatchFound = (count($found) == 0 AND !$offerNewValue);

if ($offerNewValue OR $offerPartialMatches OR $sayNoMatchFound) {
    include_once "../../../mainfile.php";
    icms::$logger->disableLogger();
    while(ob_get_level()) {
        ob_end_clean();
    }
    global $xoopsConfig;
    if (file_exists("../language/".$xoopsConfig['language']."/main.php")) {
        include_once "../language/".$xoopsConfig['language']."/main.php";
    } else {
        include_once "../language/english/main.php";
    }
}

if ($offerNewValue) {
    if (intval($_GET['allow_new_values']) == 2) {
        // Choosing this opens the form. See formulizeOpenNewAutocompleteEntry() in js/autocomplete.js. Nothing is used if the
        // user leaves the box without choosing, because an entry with only what they typed isn't what this setting is for.
        array_unshift($found, array('label'=>sprintf(_formulize_NEW_VALUE_FORM, $term, _formulize_NEW_VALUE_FORM_LINK), 'value'=>"none", 'link'=>array('text'=>_formulize_NEW_VALUE_FORM_LINK, 'action'=>'newEntry')));
    } else {
        // The newvalue: prefix is how the code that saves the entry knows to add this as a new option.
        // useByDefault tells the browser to use the new value if the user leaves the box without choosing anything. That's
        // only done when no option matches what they typed, so the new value is the only thing on offer. When options
        // match too, they may want one of those, so they have to choose. See the response function in formulize_renderQuickSelect().
        array_unshift($found, array('label'=>_formulize_NEW_VALUE.$term, 'value'=>"newvalue:".$term, 'useByDefault'=>(count($matches['items']) == 0)));
    }
}

// The value 'none' tells the browser that an item isn't an option, so there's nothing to choose. An item can have a link, and then
// choosing it does something else: 'text' is the part of the label to draw as a link, and 'action' is what it does.
if ($offerPartialMatches) {
    // choosing this searches again, with partial=1. See formulizeShowPartialAutocompleteMatches() in js/autocomplete.js.
    $found[] = array('label'=>sprintf(_formulize_NO_MATCH_FOUND_PARTIAL, _formulize_SHOW_PARTIAL_MATCHES), 'value'=>"none", 'link'=>array('text'=>_formulize_SHOW_PARTIAL_MATCHES, 'action'=>'partialMatches'));
} elseif ($sayNoMatchFound) {
    $found[] = array('label'=>_formulize_NO_MATCH_FOUND, 'value'=>"none");
}

print json_encode($found);
