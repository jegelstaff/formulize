<?php
/**
 * Standalone tests for which options an autocomplete finds for what was typed, and the order they're in.
 *
 * NOT PHPUnit / Playwright - a single dependency-free script, so it can run anywhere PHP is available:
 *   php tests/autocomplete_search_test.php
 *
 * WHAT THIS COVERS
 * formulize_findAutocompleteMatches(), in modules/formulize/include/autocomplete_search.php. Each check gives it a list of
 * options and what a user might type, and compares what it finds with what it should find.
 *
 * WHAT THIS DOES NOT COVER
 * formulize_quickselect.php, which turns the results into the items in the menu, such as "No match found" and
 * "New Value:", and what the browser does with them. Those need an installed system.
 * tests/e2e/formulize-core/02-validate/064-autocomplete-several-words.spec.js covers some of that.
 *
 * @package Formulize
 * @subpackage tests
 */

// Command-line / CI only. A web request just 404s - this ships in the repo and must never be a live endpoint.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// this file only defines functions and needs nothing else from the system, so it can be included on its own
require_once __DIR__ . '/../modules/formulize/include/autocomplete_search.php';

$pass = 0;
$fail = 0;

function check($label, $actual, $expected) {
    global $pass, $fail;
    if ($actual === $expected) {
        $pass++;
    } else {
        $fail++;
        echo "  FAIL: $label\n    expected: " . json_encode($expected) . "\n    actual:   " . json_encode($actual) . "\n";
    }
}

// Search, and return only the text of the options found, in order. $selectedValues and $includePartialMatches are optional.
function labelsFound($options, $term, ...$settings) {
    return array_column(formulize_findAutocompleteMatches($options, $term, ...$settings)['items'], 'label');
}

$clothes = array(
    11 => 'Black Hat',
    12 => 'Black Lace Shirt',
    13 => 'Black Shirt',
    14 => 'Blue Shirt',
    15 => 'Long Black Shirt',
    16 => 'Red Scarf',
);

// ---- what's found, and in what order ----
check('one word finds the options with it', labelsFound($clothes, 'lace'), array('Black Lace Shirt'));
check('equally good matches stay in the order of the options', labelsFound($clothes, 'bla'), array('Black Hat', 'Black Lace Shirt', 'Black Shirt', 'Long Black Shirt'));
check('part of a word is enough', labelsFound($clothes, 'sca'), array('Red Scarf'));
check('exact match, then the phrase, then all the words, and nothing else', labelsFound($clothes, 'black shirt'),
    array('Black Shirt', 'Long Black Shirt', 'Black Lace Shirt'));
check('the words can be in any order', labelsFound($clothes, 'shirt lace'), array('Black Lace Shirt'));
check('extra spaces make no difference', labelsFound($clothes, '  red   scarf '), array('Red Scarf'));
check('a repeated word counts once', labelsFound(array('Hat', 'Hat Box'), 'box hat hat'), array('Hat Box'));
check('an exact match on one word comes first', labelsFound(array('Black Hat', 'Black'), 'black'), array('Black', 'Black Hat'));
check('options already chosen are left out', labelsFound($clothes, 'black shirt', array('13')), array('Long Black Shirt', 'Black Lace Shirt'));
check('a zero can be searched for', labelsFound(array('Size 0', 'Size 1'), '0'), array('Size 0'));
check('accented words are kept whole', labelsFound(array('Café à Paris', 'Thé'), 'paris à'), array('Café à Paris'));
check('a space alone finds options with a space', labelsFound(array('Hat', 'Red Hat'), ' '), array('Red Hat'));
check('no match', labelsFound($clothes, 'zebra'), array());

// ---- what each item has in it ----
check('values are text, even for the first option, which has the key 0', formulize_findAutocompleteMatches(array('Hat'), 'hat')['items'],
    array(array('label' => 'Hat', 'value' => '0')));
check('thumbnails stay with their option when the order changes',
    formulize_findAutocompleteMatches(array(1 => 'Black Hat', 2 => 'Black'), 'black', array(), false, array(1 => array('hat.jpg')))['items'],
    array(array('label' => 'Black', 'value' => '2'), array('label' => 'Black Hat', 'value' => '1', 'thumbnails' => array('hat.jpg'))));

// ---- partial matches ----
check('partial matches are left out', labelsFound($clothes, 'scarf zzz'), array());
check('but we find out that there are some', formulize_findAutocompleteMatches($clothes, 'scarf zzz')['hasPartialMatches'], true);
check('partial matches when asked for, with the most words first', labelsFound($clothes, 'zzz shirt lace', array(), true),
    array('Black Lace Shirt', 'Black Shirt', 'Blue Shirt', 'Long Black Shirt'));
check('no partial matches are reported when something matches all the words', formulize_findAutocompleteMatches($clothes, 'black shirt')['hasPartialMatches'], false);
check('or when there are none', formulize_findAutocompleteMatches($clothes, 'zebra crossing')['hasPartialMatches'], false);
check('or when the only one is already chosen', formulize_findAutocompleteMatches($clothes, 'scarf zzz', array('16'))['hasPartialMatches'], false);

// ---- what decides whether a new value is offered, and whether it's used by default ----
// formulize_quickselect.php offers a new value unless the term is an option, and uses it by default only when nothing matched
$people = array(5 => 'John Doe', 6 => 'Jane Smith');
function termStatus($options, $term) {
    $matches = formulize_findAutocompleteMatches($options, $term);
    return array($matches['termIsAnOption'], count($matches['items']) == 0);
}
check('typing an option exactly', termStatus($people, 'John Doe'), array(true, false));
check('typing an option with other capitals', termStatus($people, 'john doe'), array(false, false));
check('typing part of an option', termStatus($people, 'john'), array(false, false));
check('typing words from two options, which finds partial matches only', termStatus($people, 'John Smith'), array(false, true));
check('typing words in another order', termStatus($people, 'Doe John'), array(false, false));
check('typing something no option has', termStatus($people, 'Mary'), array(false, true));

echo "  $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
