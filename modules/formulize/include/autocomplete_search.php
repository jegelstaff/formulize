<?php
/**
 * The search behind autocomplete elements: which options match what the user typed, and in what order.
 *
 * formulize_quickselect.php calls this for each search, without loading mainfile.php unless it needs to, so that
 * searches are quick. So nothing in this file can use the database, constants or other functions of the system.
 * That's also why it doesn't check for XOOPS_ROOT_PATH, like other files do. Requesting it directly does nothing,
 * because it only defines functions. tests/autocomplete_search_test.php calls them directly too.
 *
 * @package Formulize
 */

/**
 * Find the options that match what the user typed in an autocomplete, with the best matches first
 *
 * An option matches when it contains all the words that were typed, in any order. An option that only contains some of
 * them is a partial match. Partial matches are left out, unless the user has asked for them.
 *
 * @param array $options The text of each option, with the option's value as the key
 * @param string $term What the user typed
 * @param array $selectedValues The values of options that are already chosen, which are never found again
 * @param boolean $includePartialMatches Whether the user asked for partial matches
 * @param array $thumbnails The URLs of the images that go with the options, as arrays, with the options' values as the keys
 * @return array Has these keys:
 *   items - the options found, each with a label and a value, and thumbnails if it has any, ready to send to the browser
 *   hasPartialMatches - true if no items were found, but there are partial matches that could be shown instead
 *   termIsAnOption - true if one of the items is what the user typed, with the same capitals
 *   termIsInAnOption - true if one of the items contains what the user typed as one piece, whatever its capitals
 */
function formulize_findAutocompleteMatches($options, $term, $selectedValues = array(), $includePartialMatches = false, $thumbnails = array()) {
    $items = array();
    $scores = array(); // the score of each item, with the same keys as $items
    $partialMatchesLeftOut = false;
    $termIsAnOption = false;
    $termIsInAnOption = false;

    // This is the same for every option, so it's done once, before the loop. There can be tens of thousands of options.
    // Split only on ASCII whitespace, since \s can match part of a UTF-8 character.
    // A repeated word counts once, so it can't change the score of a partial match.
    $phrase = trim($term);
    $words = array_unique(preg_split('/[ \t\r\n]+/', strtolower($term), -1, PREG_SPLIT_NO_EMPTY));
    if (count($words) == 0) {
        // nothing but spaces was typed, so look for exactly that
        $phrase = $term;
        $words = array($term);
    }

    foreach ($options as $value => $text) {
        if (in_array($value, $selectedValues)) {
            continue;
        }
        $score = formulize_scoreAutocompleteMatch($text, $phrase, $words);
        if ($score == 0) {
            continue;
        }
        // less than 1 means that some of the words are missing
        if ($score < 1 AND !$includePartialMatches) {
            $partialMatchesLeftOut = true;
            continue;
        }
        if ($term == $text) {
            $termIsAnOption = true;
        }
        if (stripos($text, $phrase) !== false) {
            $termIsInAnOption = true;
        }
        // value must be a string: jQuery UI's autocomplete replaces a falsy value with the label, so the option with key 0 would be sent as its text
        $item = array('label'=>$text, 'value'=>(string) $value);
        if (isset($thumbnails[$value])) {
            $item['thumbnails'] = $thumbnails[$value];
        }
        $items[] = $item;
        $scores[] = $score;
    }

    // Sort the scores, then put the items in the same order. arsort() keeps equal scores in the order they were in,
    // so equally good matches stay in the order of the options.
    arsort($scores);
    $sortedItems = array();
    foreach (array_keys($scores) as $key) {
        $sortedItems[] = $items[$key];
    }

    return array(
        'items' => $sortedItems,
        'hasPartialMatches' => ($partialMatchesLeftOut AND count($sortedItems) == 0),
        'termIsAnOption' => $termIsAnOption,
        'termIsInAnOption' => $termIsInAnOption
    );
}

/**
 * Score how well an option matches what the user typed. Higher is better, and capitals make no difference.
 * This runs for every option in every search, so keep it quick. Work that doesn't depend on the option belongs in
 * formulize_findAutocompleteMatches(), before its loop.
 *
 * @param string $text The text of the option
 * @param string $phrase What the user typed, without spaces at the ends
 * @param array $words The separate words in what the user typed, with no repeats. There has to be at least one.
 * @return int|float One of:
 *   3 - the option is what was typed
 *   2 - it contains what was typed as one piece, such as Long Black Shirt for "black shirt"
 *   1 - it contains all the words, but not together, such as Black Lace Shirt for "black shirt"
 *   between 0 and 1 - a partial match: the fraction of the words that it contains
 *   0 - it contains none of the words
 */
function formulize_scoreAutocompleteMatch($text, $phrase, $words) {
    if (strcasecmp(trim($text), $phrase) == 0) {
        return 3;
    }
    if (stripos($text, $phrase) !== false) {
        return 2;
    }
    $wordsFound = 0;
    foreach ($words as $word) {
        // part of a word in the option is enough, so results show up while the user is still typing
        if (stripos($text, $word) !== false) {
            $wordsFound++;
        }
    }
    return $wordsFound / count($words);
}
