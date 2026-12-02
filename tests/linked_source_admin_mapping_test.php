<?php
/**
 * Standalone logic tests for how the Options tab of a linked element is translated to and from the settings it stores.
 *
 * These are NOT PHPUnit / Playwright - deliberately a single dependency-free script, following the same pattern as
 * tests/other_text_values_test.php, so it can run anywhere PHP is available:
 *   php tests/linked_source_admin_mapping_test.php
 *
 * WHAT THIS COVERS
 * A linked element stores four settings about its source: the source element, and the elements shown in the form, in
 * lists and in spreadsheets, where 'none' means a fallback (see formulize_altColumnsAreInEffect()). Its Options tab asks
 * instead which elements to show, and whether lists and spreadsheets show the same, with the source element chosen on
 * the Advanced tab only when it isn't the first element shown. These are the two functions that translate:
 *
 *   formulize_linkedChoicesFromColumns(), from the stored settings to what the tab shows
 *   formulize_linkedColumnsFromChoices(), from what the tab says back to the stored settings
 *
 * So this checks that an element opened and saved without changes keeps its settings, for each kind of setup there is,
 * and that new choices are stored as the old multiple selection boxes would have stored them.
 *
 * WHAT THIS DOES NOT COVER
 * Reading the choices from a save, checking them against the form, and drawing the tab, which need the module
 * bootstrap and a database. The Playwright spec 02-validate/063-linked-source-picker.spec.js does that through the
 * application.
 *
 * @package Formulize
 * @subpackage tests
 */

// Command-line / CI only. A web request just 404s - this ships in the repo and must never be a live endpoint.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$functionsFile = __DIR__ . '/../modules/formulize/include/functions.php';
if (!is_file($functionsFile)) {
    fwrite(STDERR, "Cannot find functions.php at: $functionsFile\n");
    exit(2);
}

/**
 * Lift a single function's source out of a PHP file using the tokenizer, so braces inside strings or comments cannot be
 * mistaken for its own. (Same approach as other_text_values_test.php - functions.php can't be included standalone, it
 * pulls in the module bootstrap.)
 */
function extractFunctionSource($source, $functionName) {
    $tokens = token_get_all($source);
    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
            continue;
        }
        $j = $i + 1;
        while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if (!is_array($tokens[$j]) || $tokens[$j][0] !== T_STRING || $tokens[$j][1] !== $functionName) {
            continue;
        }
        $collected = '';
        $depth = 0;
        $seenBody = false;
        for ($k = $i; $k < $count; $k++) {
            $text = is_array($tokens[$k]) ? $tokens[$k][1] : $tokens[$k];
            $collected .= $text;
            $isArrayToken = is_array($tokens[$k]);
            if ($text === '{'
                || ($isArrayToken && ($tokens[$k][0] === T_CURLY_OPEN || $tokens[$k][0] === T_DOLLAR_OPEN_CURLY_BRACES))) {
                $depth++;
                $seenBody = true;
            } elseif ($text === '}') {
                $depth--;
                if ($seenBody && $depth === 0) {
                    return $collected;
                }
            }
        }
    }
    return false;
}

$functionsSource = file_get_contents($functionsFile);
foreach (array('formulize_altColumnsAreInEffect', 'formulize_linkedChoicesFromColumns', 'formulize_linkedColumnsFromChoices') as $name) {
    $code = extractFunctionSource($functionsSource, $name);
    if ($code === false) {
        fwrite(STDERR, "Could not extract $name()\n");
        exit(2);
    }
    eval($code);
}

$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;
function check($label, $got, $want) {
    $ok = ($got === $want);
    $GLOBALS[$ok ? '__pass' : '__fail']++;
    if (!$ok) {
        echo "FAIL: $label\n      got:  " . var_export($got, true) . "\n      want: " . var_export($want, true) . "\n";
    }
}

// What a save gives back from what the tab showed, with nothing changed
function saveUnchanged($source, $form, $list, $export) {
    $choices = formulize_linkedChoicesFromColumns($source, $form, $list, $export);
    return formulize_linkedColumnsFromChoices($choices['display'], $choices['override'], $choices['listSame'], $choices['list'], $choices['exportSame'], $choices['export']);
}

$none = array('none');

// Saving without changing anything stores what was there. The source element is 5, and 6, 7 and 8 are other elements.
$unchanged = array(
    'a plain link' => array(5, $none, $none, $none),
    'two elements shown in the form, lists and spreadsheets left alone' => array(5, array(5, 6), $none, $none),
    'a source element that is not among the elements shown' => array(5, array(6), $none, $none),
    'a source element shown, but not first' => array(5, array(6, 5), $none, $none),
    'a different list only' => array(5, $none, array(7), $none),
    'a different export only' => array(5, $none, $none, array(8)),
    'the export matching the form while the list differs' => array(5, $none, array(7), array(5)),
    'all three different' => array(5, array(5, 6), array(7), array(8)),
    'lists showing the same two elements as the form' => array(5, array(5, 6), array(5, 6), $none),
    'everything showing the same two elements' => array(5, array(5, 6), array(5, 6), array(5, 6)),
);
foreach ($unchanged as $label => $stored) {
    list($source, $form, $list, $export) = $stored;
    $saved = saveUnchanged($source, $form, $list, $export);
    $expected = array('source' => $source, 'form' => $form, 'list' => $list, 'export' => $export);
    if ($label == 'everything showing the same two elements') {
        $expected['export'] = $none; // the same as the list, which is what 'none' means for the export
    }
    check("saved without changes: $label", $saved, $expected);
}

// The one exception: a list stored out in full, which says what 'none' would, is saved as 'none'
check('an export of just the source element is saved as none', saveUnchanged(5, $none, $none, array(5)), array('source' => 5, 'form' => $none, 'list' => $none, 'export' => $none));
check('a list of just the source element is saved as none', saveUnchanged(5, $none, array(5), $none), array('source' => 5, 'form' => $none, 'list' => $none, 'export' => $none));

// What the tab shows
$shown = formulize_linkedChoicesFromColumns(5, $none, $none, $none);
check('a plain link shows the source element ticked', $shown['display'], array(5));
check('a plain link has lists the same as the form', array($shown['listSame'], $shown['exportSame']), array(true, true));
check('a plain link has no override', $shown['override'], 0);
$shown = formulize_linkedChoicesFromColumns(5, array(6), $none, $none);
check('a source element not shown is the override', $shown['override'], 5);
check('a source element not shown makes lists differ from the form', array($shown['listSame'], $shown['list']), array(false, array(5)));
$shown = formulize_linkedChoicesFromColumns(5, array('6', '7'), $none, $none);
check('ids stored as strings are read as numbers', $shown['display'], array(6, 7));
$shown = formulize_linkedChoicesFromColumns(5, $none, array(7), $none);
check('a spreadsheet with no setting of its own shows what the list shows', array($shown['exportSame'], $shown['export']), array(false, array(7)));
$shown = formulize_linkedChoicesFromColumns(5, 'none', '', null);
check('settings that are not arrays, or missing, are the fallbacks', array($shown['display'], $shown['listSame'], $shown['exportSame']), array(array(5), true, true));

// New choices
check('nothing chosen at all', formulize_linkedColumnsFromChoices(array(), 0, true, array(), true, array()), false);
check('one element shown', formulize_linkedColumnsFromChoices(array(6), 0, true, array(), true, array()), array('source' => 6, 'form' => $none, 'list' => $none, 'export' => $none));
check('two elements shown, and the first is the source', formulize_linkedColumnsFromChoices(array(6, 7), 0, true, array(), true, array()), array('source' => 6, 'form' => array(6, 7), 'list' => array(6, 7), 'export' => $none));
check('an override with nothing shown shows the override', formulize_linkedColumnsFromChoices(array(), 8, true, array(), true, array()), array('source' => 8, 'form' => $none, 'list' => $none, 'export' => $none));
check('an override with one other element shown', formulize_linkedColumnsFromChoices(array(6), 8, true, array(), true, array()), array('source' => 8, 'form' => array(6), 'list' => array(6), 'export' => $none));
check('lists showing other elements', formulize_linkedColumnsFromChoices(array(6), 0, false, array(7, 8), true, array()), array('source' => 6, 'form' => $none, 'list' => array(7, 8), 'export' => array(6)));
check('lists with nothing ticked show the source element', formulize_linkedColumnsFromChoices(array(6, 7), 0, false, array(), true, array()), array('source' => 6, 'form' => array(6, 7), 'list' => $none, 'export' => array(6, 7)));
check('spreadsheets showing other elements', formulize_linkedColumnsFromChoices(array(6), 0, true, array(), false, array(8)), array('source' => 6, 'form' => $none, 'list' => $none, 'export' => array(8)));
check('spreadsheets with nothing ticked show what lists show', formulize_linkedColumnsFromChoices(array(6), 0, false, array(7), false, array()), array('source' => 6, 'form' => $none, 'list' => array(7), 'export' => $none));
check('posted ids as strings are stored as numbers', formulize_linkedColumnsFromChoices(array('6', '7'), '0', true, array(), true, array()), array('source' => 6, 'form' => array(6, 7), 'list' => array(6, 7), 'export' => $none));

echo $GLOBALS['__pass'] . " passed, " . $GLOBALS['__fail'] . " failed\n";
exit($GLOBALS['__fail'] ? 1 : 0);
