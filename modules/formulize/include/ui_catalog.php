<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) 2006 Freeform Solutions                  ##
###############################################################################
##  This program is free software; you can redistribute it and/or modify     ##
##  it under the terms of the GNU General Public License as published by     ##
##  the Free Software Foundation; either version 2 of the License, or        ##
##  (at your option) any later version.                                      ##
###############################################################################
##  Author of this file: Formulize Incorporated                              ##
##  Project: Formulize                                                       ##
###############################################################################

// The reference for Formulize UI: every public token and class in
// modules/formulize/templates/css/formulize-ui.css, with what it does and an
// example of it in use.
//
// This is the one place they are documented. The in-app style guide
// (modules/formulize/styleguide.php) renders it, and the documentation site's
// pages and the reference for AI tools are generated from it, so none of them is
// ever written by hand. When a class or token is added to, changed in or removed
// from formulize-ui.css, change this file to match. Running this file from the
// command line checks that the two agree, and that the examples use only real
// classes and tokens, and fails if they don't. The formulize-ui-check workflow
// runs it on every pull request that changes either file:
//
//     php modules/formulize/include/ui_catalog.php --check
//
// The documentation site's pages are made from this file's --json output, by
// docs/_plugins/formulize_ui_pages.rb.
//
// This file depends on nothing else in Formulize, so that it can run on its own,
// except appearance_tokens.php beside it, which depends on nothing either: the
// component sizes are documented from appearance_tokens.json, the one place
// their preset values are kept, and their Defaults are read from
// formulize-ui.css.
//
// Class names can be written as patterns, which the check and the reference
// expand: {a,b,c} is a choice (fz-{m,p}-4 is fz-m-4 and fz-p-4), {1-6} is a range
// of numbers, and {n} is the spacing scale's steps.

define('FORMULIZE_UI_VERSION', '1');

require_once __DIR__ . '/appearance_tokens.php';

/**
 * The component tokens, documented from appearance_tokens.json: each one's
 * description, its Default as formulize-ui.css declares it, the values the
 * Compact and Comfortable presets give it, and what it can be set to. Either
 * the sizes, or the fonts, colours and corners (with the tokens that follow
 * them).
 *
 * @param boolean $sizes true for the sizes, false for the fonts, colours and corners
 * @return array token => what it is
 */
function formulize_uiSizeTokens($sizes = true) {
    $map = formulize_appearanceTokenMap();
    $declared = formulize_appearanceTokenDeclarations(file_get_contents(dirname(__DIR__) . '/templates/css/formulize-ui.css'));
    $tokens = array();
    foreach ($map['tokens'] as $token => $entry) {
        if (in_array($entry['group'], array('fonts', 'colours', 'corners', 'lines')) == $sizes) {
            continue;
        }
        $values = array();
        if (isset($declared[$token])) {
            $default = formulize_appearanceTokenParse($entry['type'], $declared[$token]);
            $values[] = ($sizes ? 'Standard ' : 'Default ') . formulize_uiSizeTokenValue($entry['type'], $default);
        }
        // what the size presets other than Standard (the Default) set it to
        foreach (array_filter(formulize_appearanceSizePresets()) as $preset) {
            if (isset($preset['overrides'][$token])) {
                $values[] = $preset['name'] . ' ' . formulize_uiSizeTokenValue($entry['type'], $preset['overrides'][$token]);
            }
        }
        if (isset($entry['values'])) {
            $range = 'Can be ' . implode(', ', array_map(function ($v) use ($entry) { return formulize_uiSizeTokenValue($entry['type'], $v) . (isset($entry['labels'][$v]) ? ' (' . $entry['labels'][$v] . ')' : ''); }, $entry['values'])) . '.';
        } elseif ($entry['type'] == 'font') {
            $range = 'Can be the main font or the secondary font.';
        } elseif ($entry['type'] == 'colour') {
            $range = 'Can be any of the site\'s colours, or a colour of its own.';
        } elseif (isset($entry['min'], $entry['max'])) {
            $range = 'Can be ' . formulize_uiSizeTokenValue($entry['type'], $entry['min']) . ' to ' . formulize_uiSizeTokenValue($entry['type'], $entry['max']) . (!empty($entry['full']) ? ', or fully rounded' : '') . '.';
        } else {
            $range = '';
        }
        $tokens[$token] = $entry['description'] . ($values ? ' ' . implode(', ', $values) . '.' : '') . ($range ? ' ' . $range : '');
        foreach (isset($entry['derived']) ? $entry['derived'] : array() as $derived => $template) {
            $tokens[$derived] = 'Follows ' . $token . ': ' . str_replace('%s', 'its value', $template) . ' when it is set. Default ' . (isset($declared[$derived]) ? $declared[$derived] : '') . '.';
        }
    }
    return $tokens;
}

/**
 * A size token's value as the reference shows it: what it is written as, and
 * what it comes to at the default 16px root font size.
 *
 * @param string $typeName the token's type
 * @param mixed $value its value
 * @return string eg: 9.5 steps (38px), sm (14px), 600, 65ch
 */
function formulize_uiSizeTokenValue($typeName, $value) {
    $textSizes = array('xs' => 12, 'xs-plus' => 13, 'sm' => 14, 'sm-plus' => 15, 'base' => 16, 'lg' => 18, 'xl' => 20, '2xl' => 24, '3xl' => 30);
    switch ($typeName) {
        case 'spacing':
            return formulize_appearanceTokenNumber($value) . ($value == 1 ? ' step' : ' steps') . ' (' . formulize_appearanceTokenNumber($value * 4) . 'px)';
        case 'text':
            return $value . (isset($textSizes[$value]) ? ' (' . $textSizes[$value] . 'px)' : '');
        default:
            return formulize_appearanceTokenCss($typeName, $value);
    }
}

/**
 * The spacing scale's steps, which {n} in a class pattern stands for.
 *
 * @return array of step numbers, as strings
 */
function formulize_uiSpacingSteps() {
    return array('0', '1', '2', '3', '4', '5', '6', '8', '10', '12', '16');
}

/**
 * Expand a class name pattern into the class names it stands for.
 *
 * @param string $pattern eg: 'fz-{m,p}{,x,y}-{n}'
 * @return array of class names
 */
function formulize_uiExpandPattern($pattern) {
    if (!preg_match('/\{([^{}]*)\}/', $pattern, $match, PREG_OFFSET_CAPTURE)) {
        return array($pattern);
    }
    $inside = $match[1][0];
    if ($inside === 'n') {
        $options = formulize_uiSpacingSteps();
    } elseif (preg_match('/^(\d+)-(\d+)$/', $inside, $range)) {
        $options = array_map('strval', range((int) $range[1], (int) $range[2]));
    } else {
        $options = explode(',', $inside);
    }
    $before = substr($pattern, 0, $match[0][1]);
    $after = substr($pattern, $match[0][1] + strlen($match[0][0]));
    $names = array();
    foreach ($options as $option) {
        foreach (formulize_uiExpandPattern($before . $option . $after) as $name) {
            $names[] = $name;
        }
    }
    return $names;
}

/**
 * Everything there is to know about the Formulize UI classes and tokens, as data.
 *
 * Sections hold entries. An entry has an id, a name and a summary, and
 * optionally:
 *   'classes'  class name or pattern => what it does
 *   'tokens'   custom property => its value, or what it is
 *   'notes'    a list of sentences
 *   'example'  HTML, rendered live in the style guide and shown as code
 *   'code'     a list of code blocks, each a 'label' and its 'code', shown as code
 *              only (a recipe's example is then the result they produce)
 *   'example_height'  the least height the example needs, in rem ('16rem'),
 *              for what opens over it: a popover, a menu, a dialog. These open
 *              above the page, not in it, so they add nothing to its height; the
 *              documentation site shows each example in a frame as tall as its
 *              page, and never shorter than this. The in-app style guide shows
 *              examples in the page itself, where they have the whole window,
 *              so it doesn't use it. The check below insists on rem, so it
 *              grows and shrinks with the example, as the example's sizes do.
 *
 * @return array
 */
function formulize_uiCatalog() {
    $sections = array();

    // ---------------------------------------------------------------------
    $sections[] = array(
        'id' => 'start',
        'title' => 'How it works',
        'intro' => 'Formulize UI is a set of CSS classes for building markup in Formulize: screen templates, template screens, derived values and text elements that output HTML, and theme tweaks. They look right in any theme, follow the colours, fonts and size set on the Appearance page, and work full screen, in the drawer, on a phone and embedded in another site. They follow the conventions of Tailwind CSS, so they will be familiar if you, or your AI tools, know Tailwind.',
        'entries' => array(
            array(
                'id' => 'rules',
                'name' => 'The rules',
                'summary' => 'Five rules cover almost everything.',
                'notes' => array(
                    'Arrange things with a layout class: `fz-stack` puts things one above the other, `fz-cluster` side by side, `fz-auto-grid` in columns. The gap between them is the only space between them, so you do not need margins.',
                    'Use a component for a thing: `fz-btn` for a button, `fz-card` for a box of content, `fz-callout` for a message, `fz-badge` for a status, `fz-field` and `fz-input` for a form field.',
                    'Adjust with a utility: `fz-mt-4` adds space above, `fz-text-muted` greys text. On the same element, a utility wins over a layout class or a component.',
                    'Don\'t hard-code colours or sizes in your own CSS. Use the tokens, such as `var(--fz-color-accent)` and `calc(var(--fz-spacing) * 4)`, so your styles follow the theme and the Appearance page.',
                    'Only the classes in this reference are public. Themes have their own classes, starting `lyris-` for Lyris, and Formulize has its own internal ones starting `formulize-`; those can change with any release.',
                ),
            ),
            array(
                'id' => 'naming',
                'name' => 'Naming',
                'summary' => 'Every public class and token starts with `fz-`. The rest of the name says what kind of class it is.',
                'notes' => array(
                    'A component or layout class is a word or two: `fz-card`, `fz-auto-grid`.',
                    'A part of a component adds two underscores: `fz-card__title`.',
                    'A variation adds two dashes, and is always used with the main class: `fz-card fz-card--interactive`.',
                    'A utility is named after the Tailwind CSS class that does the same thing, with `fz-` in front: `fz-mt-4` is Tailwind\'s `mt-4`, a top margin of 4 steps.',
                    'A token is a CSS custom property, named after Tailwind\'s with `fz-` in front: `--fz-color-accent`, `--fz-text-sm`, `--fz-spacing`.',
                    'In this reference, a set of related classes is written as one pattern. `{a,b}` is a choice, so `fz-{m,p}-4` is `fz-m-4` and `fz-p-4`; an empty choice means nothing there, so `fz-m{,x}-4` is `fz-m-4` and `fz-mx-4`. `{2-6}` is each number from 2 to 6. `{n}` is each step of the spacing scale. Use the class names the pattern stands for, never the pattern itself.',
                ),
            ),
            array(
                'id' => 'not-tailwind',
                'name' => 'What is not here',
                'summary' => 'Formulize UI is not Tailwind CSS. Tailwind builds its classes from your markup with a build step; Formulize markup is written at runtime, so every class has to exist already. That rules out some of Tailwind.',
                'notes' => array(
                    'No variant prefixes: `md:`, `lg:`, `hover:`, `focus:`, `dark:`, `group-hover:` and the rest do not exist. For layouts that change with the space available, use the layout classes, which respond to their own width; for small screens there are `fz-hide-on-mobile` and `fz-show-on-mobile`. States such as hover and focus are built into the components.',
                    'No arbitrary values, such as `p-[13px]` or `w-[300px]`. Use a style attribute instead, with the tokens where you can.',
                    'No `space-x-*` or `space-y-*`: use `fz-stack` or `fz-cluster`, or a gap utility.',
                    'No palette colours, such as `text-red-600`. Colours are named by what they are for (`fz-text-danger`, `fz-bg-surface`), since they come from the theme and the Appearance page.',
                    'A fixed set of spacing steps: 0, 1, 2, 3, 4, 5, 6, 8, 10, 12 and 16. `fz-p-7` does not exist.',
                    'One text size that Tailwind does not have: `fz-text-xs-plus` (13px), between xs and sm. It is the size of the content text in lists and tables in Lyris.',
                    'Every class starts `fz-`. A Tailwind class without the prefix does nothing.',
                ),
            ),
            array(
                'id' => 'where',
                'name' => 'Where you can use it',
                'summary' => 'Anywhere Formulize outputs your HTML, in any theme.',
                'notes' => array(
                    'The templates of any type of screen: list and form screens, template screens, and the rest.',
                    'Derived values whose value is HTML, and Full Width Content and Captioned Content elements (under Text for display).',
                    'A screen\'s introductory text, on its Appearance tab. Choose Edit as code there: the rich text editor keeps its own formatting, not classes.',
                    'A theme\'s own templates and stylesheets.',
                    'The theme puts the same space around every page, whatever type of screen is on it, and keeps the page to the site\'s page width. So nothing you write for a screen needs space of its own at the edges of the page, or a width to keep to: start at the edge of what you are given.',
                    'In Lyris the classes match the rest of the interface. In older themes, such as Anari, they use that theme\'s colours and fonts but may not match its other styles.',
                    'AI tools connected to Formulize through MCP can read this whole reference: it is the `formulize_ui` topic of the `get_documentation` tool, which is available to users who can write custom code.',
                ),
            ),
        ),
    );

    // ---------------------------------------------------------------------
    $sections[] = array(
        'id' => 'tokens',
        'title' => 'Tokens',
        'intro' => 'Tokens are the CSS custom properties that hold the design\'s values. Use them in your own CSS and style attributes instead of fixed values, so your styles follow the theme and the Appearance page: color: `var(--fz-color-text-muted)`. Sizes are given at the default settings; they are in rem, so they grow with the browser\'s font size.',
        'entries' => array(
            array(
                'id' => 'tokens-colour',
                'name' => 'Colour',
                'summary' => 'The theme\'s palette, including any colours set on the Appearance page.',
                'tokens' => array(
                    '--fz-color-page' => 'The page background.',
                    '--fz-color-surface' => 'Cards, tables and other raised areas.',
                    '--fz-color-surface-2' => 'A slightly darker surface, for headers and hover.',
                    '--fz-color-surface-3' => 'A darker surface still, for inset areas and stripes.',
                    '--fz-color-overlay' => 'The dimming behind a dialog or the drawer.',
                    '--fz-color-border' => 'Borders and dividers.',
                    '--fz-color-border-strong' => 'The borders of controls.',
                    '--fz-color-focus' => 'The border of a focused control.',
                    '--fz-color-text' => 'Body text.',
                    '--fz-color-text-muted' => 'Secondary text.',
                    '--fz-color-text-subtle' => 'Tertiary text, such as placeholders.',
                    '--fz-color-accent' => 'The main colour: primary buttons, links, selection.',
                    '--fz-color-accent-hover' => 'The accent, on hover.',
                    '--fz-color-accent-soft' => 'A pale tint of the accent, for backgrounds.',
                    '--fz-color-accent-soft-2' => 'A slightly stronger tint of the accent.',
                    '--fz-color-accent-text' => 'Accent-coloured text, such as links.',
                    '--fz-color-on-accent' => 'Text on an accent background.',
                    '--fz-color-success' => 'Success. With `--fz-color-success-soft`, a pale tint.',
                    '--fz-color-success-soft' => 'A pale tint of success.',
                    '--fz-color-warning' => 'Warning.',
                    '--fz-color-warning-soft' => 'A pale tint of warning.',
                    '--fz-color-danger' => 'Danger, errors.',
                    '--fz-color-danger-soft' => 'A pale tint of danger.',
                    '--fz-color-info' => 'Information.',
                    '--fz-color-info-soft' => 'A pale tint of information.',
                ),
            ),
            array(
                'id' => 'tokens-type',
                'name' => 'Type',
                'summary' => 'Fonts, text sizes (each with a line height), weights and line heights. The sizes are Tailwind\'s, plus xs-plus and sm-plus.',
                'tokens' => array(
                    '--fz-font-sans' => 'The main font.',
                    '--fz-font-heading' => 'The secondary font, for headings and labels. The main font unless the Appearance page sets another.',
                    '--fz-font-mono' => 'A monospaced font.',
                    '--fz-text-xs' => '0.75rem (12px)',
                    '--fz-text-xs-plus' => '0.8125rem (13px). Formulize\'s own step; Lyris\'s content text.',
                    '--fz-text-sm' => '0.875rem (14px)',
                    '--fz-text-sm-plus' => '0.9375rem (15px). Formulize\'s own step; labels and field text at the Comfortable size.',
                    '--fz-text-base' => '1rem (16px)',
                    '--fz-text-lg' => '1.125rem (18px)',
                    '--fz-text-xl' => '1.25rem (20px)',
                    '--fz-text-2xl' => '1.5rem (24px)',
                    '--fz-text-3xl' => '1.875rem (30px)',
                    '--fz-text-{xs,xs-plus,sm,sm-plus,base,lg,xl,2xl,3xl}--line-height' => 'The line height that goes with each size, as in Tailwind: 1rem for xs, 1.25rem for xs-plus and sm, 1.375rem for sm-plus, 1.5rem for base, and so on.',
                    '--fz-font-weight-normal' => '400',
                    '--fz-font-weight-medium' => '500',
                    '--fz-font-weight-semibold' => '600',
                    '--fz-font-weight-bold' => '700',
                    '--fz-leading-tight' => '1.25',
                    '--fz-leading-snug' => '1.375',
                    '--fz-leading-normal' => '1.5',
                    '--fz-tracking-wide' => '0.025em: slightly wider letter spacing.',
                    '--fz-tracking-wider' => '0.05em: wider letter spacing, for small capitals.',
                ),
            ),
            array(
                'id' => 'tokens-space',
                'name' => 'Spacing and sizes',
                'summary' => 'One step that every space and size is a multiple of, as in Tailwind: `calc(var(--fz-spacing) * 4)` is 1rem, 16px. It is fixed, like the text sizes: the Appearance page\'s looks change the component sizes, not the step.',
                'tokens' => array(
                    '--fz-spacing' => '0.25rem (4px).',
                    '--fz-container-2xl' => '42rem, the narrow container.',
                    '--fz-container-6xl' => '72rem, the container.',
                    '--fz-container-7xl' => '80rem, the wide container.',
                    '--fz-safe-area-{top,right,bottom,left}' => 'The parts of a phone\'s screen kept for its notch or camera and for the bar at the bottom. 0 everywhere else. A theme pads its header, its sides and its bottom edge by these, so nothing is hidden under them when the site is installed as an app.',
                ),
            ),
            array(
                'id' => 'tokens-shape',
                'name' => 'Shape, depth and motion',
                'summary' => 'Corner radii, shadows, the focus ring, and the timing of transitions.',
                'tokens' => array(
                    '--fz-radius-sm' => '0.25rem (4px)',
                    '--fz-radius-md' => '0.375rem (6px)',
                    '--fz-radius-lg' => '0.5rem (8px)',
                    '--fz-radius-xl' => '0.75rem (12px)',
                    '--fz-radius-full' => 'Fully round.',
                    '--fz-shadow-xs' => 'A hairline shadow.',
                    '--fz-shadow-sm' => 'Resting cards.',
                    '--fz-shadow-md' => 'Hovered cards.',
                    '--fz-shadow-lg' => 'Floating panels.',
                    '--fz-focus-ring' => 'The keyboard focus ring, as a box-shadow.',
                    '--fz-ease-out' => 'The easing curve for transitions.',
                    '--fz-duration-fast' => '120ms, for small changes such as hover.',
                    '--fz-duration' => '200ms.',
                ),
            ),
            array(
                'id' => 'tokens-tuning',
                'name' => 'Tuning properties',
                'summary' => 'Custom properties you can set on an element, in a style attribute, to adjust a layout class or component.',
                'tokens' => array(
                    '--fz-auto-grid-min' => 'On `fz-auto-grid` or `fz-grid-list`: the narrowest a column can be. 10rem.',
                    '--fz-sidebar-width' => 'On `fz-with-sidebar`: the width of the side. 16rem.',
                    '--fz-switcher-threshold' => 'On `fz-switcher`: the width below which its children stack. 32rem.',
                    '--fz-field-label-width' => 'On `fz-field--horizontal`: the width of the label. 12rem.',
                    '--fz-tone' => 'On `fz-badge`, `fz-callout`, `fz-bar-list__row`, `fz-progress` or `fz-matrix__cell`: the colour, for a tone of your own when none of the tone modifiers is the right one, such as the steps of a scale. Set it in a style attribute, or in a class of your own. Set `--fz-tone-soft` with it on a badge or a callout.',
                    '--fz-tone-soft' => 'On `fz-badge` or `fz-callout`: the pale tint that goes with `--fz-tone`.',
                    '--fz-expand-card-height' => 'On `fz-expand-card`, or on an element around it: the height of the card. 18rem.',
                    '--fz-code-block-max-height' => 'On `fz-code-block`: the tallest it can be, after which it scrolls. No limit unless it is set.',
                    '--fz-depth' => 'On `fz-tree__cell`: how deep its row is in the tree, 0 for a row at the top. Every row needs it.',
                    '--fz-level' => 'On `fz-tree__line`: the depth of the column the line is drawn in. See Tree for which level each line has.',
                    '--fz-tree-indent' => 'On `fz-tree`: how far each level is indented. 6 steps (24px).',
                ),
            ),
            array(
                'id' => 'tokens-internal',
                'name' => 'Set by the classes',
                'summary' => 'Custom properties the classes set for their own use. Don\'t set these yourself: use the classes that set them.',
                'tokens' => array(
                    '--fz-gap' => 'Set by the layout classes and the `fz-gap-`* utilities.',
                    '--fz-gap-x' => 'Set by the `fz-gap-x-`* utilities.',
                    '--fz-gap-y' => 'Set by the `fz-gap-y-`* utilities.',
                    '--fz-auto-grid-max' => 'Set by the --max-N modifiers of `fz-auto-grid` and `fz-grid-list`.',
                    '--fz-expand-card-full-height' => 'Set on each `fz-expand-card` by Formulize\'s script: how tall its card is when it is open.',
                    '--fz-expand-card-open-overflow' => 'Set by `fz-expand-card` and its modifiers: whether an open card scrolls.',
                ),
            ),
            array(
                'id' => 'tokens-sizes',
                'name' => 'Component sizes',
                'summary' => 'The sizes of the parts of the interface: titles, labels and field text, the heights of fields, buttons and list rows, the space in forms, cards and the drawer, the size and spacing of written content (`fz-content` and `fz-prose`), and the side menu\'s (`--fz-sidemenu-`*, for a theme\'s menu of links down the side of the page). The components use them. The Appearance page\'s looks (Default, Compact, Comfortable, and any made in its advanced editor) change them. Steps are spacing steps, 4px each at the default settings.',
                'tokens' => formulize_uiSizeTokens(),
                'notes' => array(
                    'Use them in your own CSS so it matches the components and follows the site\'s look: `gap: var(--fz-field-gap)`, `height: var(--fz-control-height)`.',
                    'To change a size for one part of a page, set the token on its container, in a style attribute. Everything inside uses that size; the rest of the page keeps the site\'s.',
                ),
                'example' => <<<'HTML'
<div class="fz-auto-grid fz-auto-grid--max-2">
  <table class="fz-table">
    <thead><tr><th>Name</th><th>Grade</th></tr></thead>
    <tbody><tr><td>Ada</td><td>7</td></tr><tr><td>Grace</td><td>8</td></tr></tbody>
  </table>
  <table class="fz-table" style="--fz-row-height: calc(var(--fz-spacing) * 8)">
    <thead><tr><th>Name</th><th>Grade</th></tr></thead>
    <tbody><tr><td>Ada</td><td>7</td></tr><tr><td>Grace</td><td>8</td></tr></tbody>
  </table>
</div>
HTML
            ),
            array(
                'id' => 'tokens-component-colours',
                'name' => 'Component fonts, colours and corners',
                'summary' => 'Which font each kind of text is set in, the colours of the parts of the interface, and their corners; and for written content, its link underlines, list markers and the thickness of its lines; and the side menu\'s fonts, colours and corners. The components use them. Each follows one of the look\'s branding settings on the Appearance page (the main or secondary font, one of the colours) until the Appearance page\'s advanced editor gives that part its own.',
                'tokens' => formulize_uiSizeTokens(false),
                'notes' => array(
                    'Use them in your own CSS so it matches the components: `background: var(--fz-button-primary-bg)`, `border-radius: var(--fz-field-radius)`, `font-family: var(--fz-label-font)`.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <button type="button" class="fz-btn fz-btn--primary">Save</button>
  <button type="button" class="fz-btn fz-btn--primary" style="--fz-button-primary-bg: var(--fz-color-success); --fz-button-primary-hover: var(--fz-color-success); --fz-button-radius: var(--fz-radius-full)">Approve</button>
</div>
HTML
            ),
        ),
    );

    // ---------------------------------------------------------------------
    $sections[] = array(
        'id' => 'layout',
        'title' => 'Layout',
        'intro' => 'Layout classes arrange their children. They respond to the space they are given, not to the size of the screen, so the same markup works full screen, in the drawer, on a phone and embedded in another site. Nest them to build anything. The gap is the only space between the children: their top and bottom margins are removed. Change the gap with a gap utility.',
        'entries' => array(
            array(
                'id' => 'stack',
                'name' => 'Stack',
                'summary' => 'Children one above the other. The default way to arrange sections, fields and paragraphs.',
                'classes' => array(
                    'fz-stack' => 'Children one above the other, 4 steps (16px) apart.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack">
  <h3 class="fz-text-lg fz-font-semibold">Program summary</h3>
  <p>A stack puts the same space between each of its children.</p>
  <p class="fz-text-muted">Change the space with a gap utility, such as fz-gap-2.</p>
</div>
HTML
            ),
            array(
                'id' => 'cluster',
                'name' => 'Cluster',
                'summary' => 'Children side by side, vertically centred, wrapping onto new lines when they run out of room. For buttons, badges, links and other small things.',
                'classes' => array(
                    'fz-cluster' => 'Side by side, wrapping, 2 steps (8px) apart.',
                ),
                'notes' => array(
                    'To push the rest of the row to the far end, put an `fz-spacer` element before it, or `fz-ms-auto` on the first thing to push.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <span class="fz-badge fz-badge--success">Approved</span>
  <span class="fz-badge">Grade 7</span>
  <span class="fz-badge fz-badge--info">Science</span>
  <button type="button" class="fz-btn fz-btn--sm fz-ms-auto">Edit tags</button>
</div>
HTML
            ),
            array(
                'id' => 'auto-grid',
                'name' => 'Auto grid',
                'summary' => 'Equal columns: as many as fit, each at least 10rem wide. There are fewer columns as the space narrows, and one column on a phone, with nothing else to set.',
                'classes' => array(
                    'fz-auto-grid' => 'Equal columns, as many as fit, 4 steps apart.',
                    'fz-auto-grid--max-{2-6}' => 'At most this many columns.',
                    'fz-auto-grid--narrow' => 'Columns can be as narrow as 8rem, so more fit.',
                    'fz-auto-grid--wide' => 'Columns are at least 18rem, so fewer fit.',
                ),
                'notes' => array(
                    'For a different minimum, set `--fz-auto-grid-min` on the element: `style="--fz-auto-grid-min: 14rem"`.',
                    'In the drawer at its narrowest, the default fits two columns.',
                ),
                'example' => <<<'HTML'
<div class="fz-auto-grid fz-auto-grid--max-3">
  <div class="fz-card"><p class="fz-text-sm fz-text-muted">Open</p><p class="fz-text-2xl fz-font-semibold fz-tabular-nums">24</p></div>
  <div class="fz-card"><p class="fz-text-sm fz-text-muted">In review</p><p class="fz-text-2xl fz-font-semibold fz-tabular-nums">7</p></div>
  <div class="fz-card"><p class="fz-text-sm fz-text-muted">Closed this month</p><p class="fz-text-2xl fz-font-semibold fz-tabular-nums">112</p></div>
</div>
HTML
            ),
            array(
                'id' => 'with-sidebar',
                'name' => 'With sidebar',
                'summary' => 'A side of a set width next to a main area that takes the rest. When the main area would be narrower than half the space, the two stack instead.',
                'classes' => array(
                    'fz-with-sidebar' => 'The first child is the side, 16rem wide; the second is the main area.',
                    'fz-with-sidebar--end' => 'The side is the second child, at the end.',
                ),
                'notes' => array(
                    'For a different width, set `--fz-sidebar-width` on the element: `style="--fz-sidebar-width: 12rem"`.',
                ),
                'example' => <<<'HTML'
<div class="fz-with-sidebar">
  <nav class="fz-card" aria-label="Sections">
    <div class="fz-stack fz-gap-2"><a href="#">Details</a><a href="#">Contacts</a><a href="#">History</a></div>
  </nav>
  <div class="fz-card"><p>The main area takes the rest of the width.</p></div>
</div>
HTML
            ),
            array(
                'id' => 'switcher',
                'name' => 'Switcher',
                'summary' => 'Two or three things in equal columns while there is room, and all stacked when there is not: never part way.',
                'classes' => array(
                    'fz-switcher' => 'Side by side while wider than 32rem, otherwise stacked.',
                ),
                'notes' => array(
                    'To switch at a different width, set `--fz-switcher-threshold` on the element.',
                ),
                'example' => <<<'HTML'
<div class="fz-switcher">
  <div class="fz-card"><p class="fz-card__title">Billing address</p><p class="fz-text-muted">123 Main Street</p></div>
  <div class="fz-card"><p class="fz-card__title">Shipping address</p><p class="fz-text-muted">Same as billing</p></div>
</div>
HTML
            ),
            array(
                'id' => 'container',
                'name' => 'Container',
                'summary' => 'Centres content at a comfortable maximum width, with space at the sides.',
                'notes' => array(
                    'A screen doesn\'t need one to keep to the page: the theme already gives every page its space at the edges and its width. Use a container for something that should be narrower than the page it is on, such as text to read (`fz-container--narrow`). It adds space at its own sides, so what is in it sits a little further in than the rest of the page.',
                ),
                'classes' => array(
                    'fz-container' => 'At most 72rem wide, centred.',
                    'fz-container--narrow' => 'At most 42rem: for forms and reading.',
                    'fz-container--wide' => 'At most 80rem.',
                ),
                'example' => <<<'HTML'
<div class="fz-container fz-container--narrow">
  <div class="fz-card"><p>This card is at most 42rem wide, and centred.</p></div>
</div>
HTML
            ),
            array(
                'id' => 'spacer',
                'name' => 'Spacer',
                'summary' => 'An empty element that takes up the free space in a row, pushing what follows it to the far end.',
                'classes' => array(
                    'fz-spacer' => 'Grows to fill the free space.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <button type="button" class="fz-btn fz-btn--ghost">Back</button>
  <span class="fz-spacer"></span>
  <button type="button" class="fz-btn">Save draft</button>
  <button type="button" class="fz-btn fz-btn--primary">Submit</button>
</div>
HTML
            ),
            array(
                'id' => 'layout-utilities',
                'name' => 'Layout utilities',
                'summary' => 'Tailwind\'s layout utilities, with Tailwind\'s meanings. `fz-grid` only sets `display: grid`, and `fz-grid-cols-3` is exactly three columns at every width, since there are no screen-size variants: for columns that adapt, use `fz-auto-grid`.',
                'classes' => array(
                    'fz-flex' => '`display: flex`',
                    'fz-inline-flex' => '`display: inline-flex`',
                    'fz-grid' => '`display: grid`',
                    'fz-sticky' => '`position: sticky`: held at an edge of whatever it scrolls in, such as a table\'s header row or the buttons at the foot of a panel that scrolls. Use it with `fz-top-0` or `fz-bottom-0`.',
                    'fz-{top,bottom}-0' => 'With `fz-sticky`: the edge it is held at.',
                    'fz-flex-{row,col}' => 'Children in a row, or a column.',
                    'fz-flex-{wrap,nowrap}' => 'Wrap onto new lines, or don\'t.',
                    'fz-flex-1' => 'On a child: grow and shrink, ignoring its own size.',
                    'fz-flex-auto' => 'On a child: grow and shrink from its own size.',
                    'fz-flex-none' => 'On a child: neither grow nor shrink.',
                    'fz-grow' => 'On a child: take up the free space.',
                    'fz-shrink-0' => 'On a child: never narrower than its content.',
                    'fz-items-{start,center,end,baseline,stretch}' => 'Align the children across the row.',
                    'fz-justify-{start,center,end,between}' => 'Distribute the children along the row.',
                    'fz-self-{start,center,end}' => 'On a child: align this one.',
                    'fz-grid-cols-{1-6}' => 'Exactly this many equal columns.',
                    'fz-col-span-{1-6}' => 'On a child: span this many columns.',
                    'fz-col-span-full' => 'On a child: span the whole row.',
                    'fz-gap-{n}' => 'The space between the children, on a layout class or anything with `fz-flex` or `fz-grid`.',
                    'fz-gap-x-{n}' => 'The space between columns only.',
                    'fz-gap-y-{n}' => 'The space between rows only.',
                ),
                'example' => <<<'HTML'
<div class="fz-grid fz-grid-cols-3 fz-gap-4">
  <div class="fz-card fz-col-span-2">Spans two columns</div>
  <div class="fz-card">One column</div>
  <div class="fz-card fz-col-span-full">The whole row</div>
</div>
HTML
            ),
        ),
    );

    // ---------------------------------------------------------------------
    $sections[] = array(
        'id' => 'components',
        'title' => 'Components',
        'intro' => 'Things to build with. Each has a main class, classes for its parts, and classes for its variations. They draw everything from the tokens, so they follow the theme and the Appearance page, including the look applied to the site.',
        'entries' => array(
            array(
                'id' => 'button',
                'name' => 'Button',
                'summary' => 'An action: a `<button>`, an `<a>` or an `<input type="submit">`. A secondary button by default.',
                'classes' => array(
                    'fz-btn' => 'A secondary button.',
                    'fz-btn--primary' => 'The main action. Usually one per area.',
                    'fz-btn--danger' => 'A destructive action, such as delete.',
                    'fz-btn--ghost' => 'No border or background until hovered, for less important actions.',
                    'fz-btn--{sm,lg}' => 'Smaller or larger.',
                    'fz-btn--icon' => 'Square, for an icon on its own. Give it an aria-label.',
                    'fz-btn--block' => 'The full width of its container.',
                ),
                'notes' => array(
                    'Use a `<button>` for an action on the page and an `<a>` for going somewhere else; they look the same.',
                    'A disabled button, or one with `aria-disabled="true"`, is faded.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <button type="button" class="fz-btn fz-btn--primary">Save</button>
  <button type="button" class="fz-btn">Cancel</button>
  <a href="#" class="fz-btn fz-btn--ghost">View history</a>
  <button type="button" class="fz-btn fz-btn--danger">Delete</button>
  <button type="button" class="fz-btn fz-btn--sm">Small</button>
  <button type="button" class="fz-btn fz-btn--lg">Large</button>
  <button type="button" class="fz-btn fz-btn--icon" aria-label="Settings">&#9881;</button>
  <button type="button" class="fz-btn" disabled>Disabled</button>
</div>
HTML
            ),
            array(
                'id' => 'field',
                'name' => 'Form field',
                'summary' => 'A label, a control and its help text.',
                'classes' => array(
                    'fz-field' => 'The field: its label above its control.',
                    'fz-field__label' => 'The label: a `<label for="…">`, or a `<legend>` on a `<fieldset>`.',
                    'fz-field__req' => 'The required marker, inside the label.',
                    'fz-field__body' => 'The control and its help text.',
                    'fz-field__help' => 'Help text, or an error message.',
                    'fz-field--horizontal' => 'The label beside the control, stacking when there isn\'t room.',
                ),
                'notes' => array(
                    'For a group of choices, use `fz-field` on a `<fieldset>`, with a `<legend class="fz-field__label">`.',
                    'Connect help text to its control with aria-describedby, so screen readers read it too.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack">
  <div class="fz-field">
    <label class="fz-field__label" for="sg-name">Student name <span class="fz-field__req" aria-hidden="true">*</span></label>
    <div class="fz-field__body">
      <input class="fz-input" id="sg-name" required aria-describedby="sg-name-help">
      <p class="fz-field__help" id="sg-name-help">As it appears on the student's report card.</p>
    </div>
  </div>
  <div class="fz-field fz-field--horizontal">
    <label class="fz-field__label" for="sg-school">School</label>
    <div class="fz-field__body"><input class="fz-input" id="sg-school"></div>
  </div>
</div>
HTML
            ),
            array(
                'id' => 'controls',
                'name' => 'Inputs, dropdowns and text areas',
                'summary' => 'Text-like inputs, dropdowns and text areas, sharing one look. Their height is the field height, which the site\'s look sets.',
                'classes' => array(
                    'fz-input' => 'An `<input>`: text, email, number, date and the like.',
                    'fz-select' => 'A `<select>`, with its own chevron.',
                    'fz-textarea' => 'A `<textarea>`, several lines, taller when dragged.',
                ),
                'notes' => array(
                    '`aria-invalid="true"` marks a control as invalid. Say what is wrong in the field\'s help text too, since the colour alone doesn\'t.',
                ),
                'example' => <<<'HTML'
<div class="fz-auto-grid fz-auto-grid--max-2 fz-auto-grid--wide">
  <input class="fz-input" placeholder="A text input" aria-label="A text input">
  <select class="fz-select" aria-label="A dropdown"><option>Grade 6</option><option>Grade 7</option></select>
  <input class="fz-input" value="not-an-email" aria-invalid="true" aria-label="An invalid input">
  <input class="fz-input" value="Disabled" disabled aria-label="A disabled input">
  <textarea class="fz-textarea" placeholder="A text area" aria-label="A text area"></textarea>
</div>
HTML
            ),
            array(
                'id' => 'input-group',
                'name' => 'Input group',
                'summary' => 'An input with text or an icon attached before or after it, such as a currency or a unit.',
                'classes' => array(
                    'fz-input-group' => 'Wraps an `fz-input` and its add-ons.',
                    'fz-input-group__addon' => 'The attached text or icon.',
                ),
                'example' => <<<'HTML'
<div class="fz-input-group" style="max-width: 20rem">
  <span class="fz-input-group__addon">$</span>
  <input class="fz-input" inputmode="decimal" value="120.00" aria-label="Program fee">
  <span class="fz-input-group__addon">CAD</span>
</div>
HTML
            ),
            array(
                'id' => 'choices',
                'name' => 'Checkboxes, radios and toggles',
                'summary' => 'Real checkboxes and radio buttons, drawn in the theme\'s colours; a toggle is a checkbox drawn as an on/off switch.',
                'classes' => array(
                    'fz-checkbox' => 'An `<input type="checkbox">`.',
                    'fz-radio' => 'An `<input type="radio">`.',
                    'fz-toggle' => 'An `<input type="checkbox">` drawn as a switch.',
                    'fz-choice' => 'A `<label>` around a checkbox, radio or toggle and its text, all of it clickable.',
                    'fz-choice-group' => 'A set of choices, one below the other.',
                ),
                'example' => <<<'HTML'
<div class="fz-switcher">
  <fieldset class="fz-field">
    <legend class="fz-field__label">Transportation</legend>
    <div class="fz-choice-group">
      <label class="fz-choice"><input type="radio" class="fz-radio" name="sg-t" checked> Bus</label>
      <label class="fz-choice"><input type="radio" class="fz-radio" name="sg-t"> Picked up by a parent</label>
    </div>
  </fieldset>
  <div class="fz-choice-group">
    <label class="fz-choice"><input type="checkbox" class="fz-checkbox" checked> Photo consent</label>
    <label class="fz-choice"><input type="checkbox" class="fz-toggle" checked> Email updates</label>
  </div>
</div>
HTML
            ),
            array(
                'id' => 'card',
                'name' => 'Card',
                'summary' => 'A surface for one thing: an entry, a summary, a group of fields. Its children are stacked 3 steps apart.',
                'classes' => array(
                    'fz-card' => 'The card.',
                    'fz-card__header' => 'A row for the title and any actions, wrapping when out of room.',
                    'fz-card__title' => 'The title, on a heading that fits the page (h2, h3…).',
                    'fz-card__subtitle' => 'A line of secondary text under the title.',
                    'fz-card__footer' => 'A row at the bottom, separated by a line.',
                    'fz-card--flush' => 'No padding: for a table or an image that should reach the edges.',
                    'fz-card--interactive' => 'The whole card is clickable, through its `fz-card__link`.',
                    'fz-card__link' => 'The one link the whole card clicks through to: on the link, or on an element around it when the link is generated for you, such as by `viewEntryLink()` in a list template.',
                ),
                'notes' => array(
                    'In an interactive card, other links and buttons still work on their own.',
                ),
                'example' => <<<'HTML'
<div class="fz-auto-grid fz-auto-grid--max-2 fz-auto-grid--wide">
  <article class="fz-card">
    <div class="fz-card__header">
      <div><h3 class="fz-card__title">Robotics club</h3><p class="fz-card__subtitle">Thursdays, 3:30 to 5pm</p></div>
      <span class="fz-badge fz-badge--success">Open</span>
    </div>
    <p>An after-school program for students in grades 6 to 8.</p>
    <div class="fz-card__footer"><span class="fz-text-muted fz-text-sm">18 of 24 places taken</span><button type="button" class="fz-btn fz-btn--sm fz-ms-auto">Register</button></div>
  </article>
  <article class="fz-card fz-card--interactive">
    <h3 class="fz-card__title"><a href="#" class="fz-card__link">Coding camp</a></h3>
    <p class="fz-text-muted">The whole card is a link.</p>
    <div class="fz-cluster"><span class="fz-badge fz-badge--warning">Waitlist</span></div>
  </article>
</div>
HTML
            ),
            array(
                'id' => 'card-lists',
                'name' => 'Card list and grid list',
                'summary' => 'A list of entries shown as cards instead of table rows: one below the other, or in columns.',
                'classes' => array(
                    'fz-card-list' => 'On a `<ul>` or `<ol>`: cards one below the other.',
                    'fz-grid-list' => 'On a `<ul>` or `<ol>`: cards in columns, like `fz-auto-grid`.',
                    'fz-grid-list--max-{2-6}' => 'At most this many columns.',
                    'fz-grid-list--{narrow,wide}' => 'Columns as narrow as 8rem, or at least 18rem.',
                ),
                'notes' => array(
                    'Give each `<li>` the `fz-card` class.',
                ),
                'example' => <<<'HTML'
<ul class="fz-grid-list fz-grid-list--max-3">
  <li class="fz-card fz-card--interactive"><h3 class="fz-card__title fz-card__link"><a href="#">Amira Haddad</a></h3><div class="fz-cluster"><span class="fz-badge fz-badge--success">Approved</span><span class="fz-badge">Grade 7</span></div></li>
  <li class="fz-card fz-card--interactive"><h3 class="fz-card__title fz-card__link"><a href="#">Liam Chen</a></h3><div class="fz-cluster"><span class="fz-badge fz-badge--warning">Under review</span><span class="fz-badge">Grade 8</span></div></li>
  <li class="fz-card fz-card--interactive"><h3 class="fz-card__title fz-card__link"><a href="#">Sofia Rossi</a></h3><div class="fz-cluster"><span class="fz-badge fz-badge--info">Submitted</span><span class="fz-badge">Grade 6</span></div></li>
</ul>
HTML
            ),
            array(
                'id' => 'link-list',
                'name' => 'Link list',
                'summary' => 'Links to other pages, one to a row, each with an arrow at its end: the screens in a section of the menu, or a set of places to go next.',
                'classes' => array(
                    'fz-link-list' => 'On a `<ul>` or `<ol>`, with an `<a>` in each `<li>`. Each link fills its row and is shaded under the pointer.',
                ),
                'notes' => array(
                    'The links need no classes of their own.',
                    'In a card, the list reaches a little into the card\'s padding, so the text of the links lines up with the rest of the card and their shading has room around it.',
                    'It is for going somewhere. For actions on the page, use buttons.',
                ),
                'example' => <<<'HTML'
<div class="fz-auto-grid fz-auto-grid--max-2 fz-auto-grid--wide">
  <section class="fz-card">
    <h3 class="fz-card__title">Programs</h3>
    <ul class="fz-link-list">
      <li><a href="#">Applications</a></li>
      <li><a href="#">Interview schedule</a></li>
      <li><a href="#">Offers</a></li>
    </ul>
  </section>
  <section class="fz-card">
    <h3 class="fz-card__title">Reports</h3>
    <ul class="fz-link-list">
      <li><a href="#">Enrolment by program</a></li>
      <li><a href="#">Attendance summary</a></li>
    </ul>
  </section>
</div>
HTML
            ),
            array(
                'id' => 'expand-card',
                'name' => 'Expanding card',
                'summary' => 'Cards that are all the same height, side by side in a grid, however much each one holds. One with more than fits opens over the cards below it, so nothing on the page moves.',
                'classes' => array(
                    'fz-expand-card' => 'On each child of the grid, with one `fz-card` in it. It keeps its place and its height in the grid, and the card is laid over it.',
                    'fz-expand-card--overflows' => 'The card has more than fits: it is cut off under a fade with a chevron pointing down. Added by Formulize\'s script, `formulize-ui.js`; don\'t add it yourself.',
                    'fz-expand-card--scrolls' => 'The card is too tall to open all the way: open, it is as tall as an open card may be, and scrolls inside. It keeps room for a scrollbar, open or closed, so its contents don\'t move when the scrollbar comes and goes. Added by the script.',
                    'fz-expand-card--single-column' => 'The grid has one column, as on a phone: the card is as tall as all it holds, and never opens. Added by the script.',
                    'fz-expand-card--open' => 'Opened by a tap. Added and taken away by the script.',
                    'fz-expand-card--closed' => 'Closed with Esc, until the pointer or the focus leaves it or the focus moves on inside it. Added and taken away by the script.',
                ),
                'notes' => array(
                    'A card with more than fits opens to its full height under the pointer, when anything in it has the keyboard\'s focus, and when it is tapped. The first tap on it opens it, and doesn\'t follow the link under the finger; a tap anywhere else closes it. Esc closes it too.',
                    'An open card is raised over what is below it, with a shadow. A very long one is no taller than most of the window, and scrolls inside, once it has finished opening.',
                    'Nothing else on the page moves while a card opens or closes, and nothing in the card moves either.',
                    'A card whose contents fit has no fade and doesn\'t open.',
                    'Everything in a card is on the page when it is closed, so a screen reader reads all of it and the Tab key reaches all of it.',
                    'It is 18rem tall: a header and six links of an `fz-link-list` fit, at the default sizes. For another height, set `--fz-expand-card-height` on each one, or on the grid.',
                    'In a grid of one column, as on a phone, there is no row of cards to line up with, so each card is as tall as all it holds: none is cut off, and none opens. Without the script, every card is the one height.',
                    'On paper, every card shows all of what it holds.',
                ),
                'example' => <<<'HTML'
<div class="fz-auto-grid fz-auto-grid--max-2 fz-auto-grid--wide">
  <div class="fz-expand-card">
    <section class="fz-card">
      <h3 class="fz-card__title">Programs</h3>
      <ul class="fz-link-list">
        <li><a href="#">Applications</a></li>
        <li><a href="#">Interview schedule</a></li>
      </ul>
    </section>
  </div>
  <div class="fz-expand-card">
    <section class="fz-card">
      <h3 class="fz-card__title">Reports</h3>
      <ul class="fz-link-list">
        <li><a href="#">Enrolment by program</a></li>
        <li><a href="#">Attendance summary</a></li>
        <li><a href="#">Revenue by month</a></li>
        <li><a href="#">Outstanding invoices</a></li>
        <li><a href="#">Volunteer hours</a></li>
        <li><a href="#">Retention</a></li>
        <li><a href="#">Donations by campaign</a></li>
        <li><a href="#">Membership renewals</a></li>
      </ul>
    </section>
  </div>
</div>
HTML
            ),
            array(
                'id' => 'table',
                'name' => 'Table',
                'summary' => 'A plain data table: a header row, a line under each row, and rows the row height, which the site\'s look sets.',
                'classes' => array(
                    'fz-table' => 'On a `<table>`.',
                    'fz-table--striped' => 'Every other row shaded.',
                    'fz-table--multiline' => 'For rows whose cells hold more than a line, such as a title over a description: the cells line up at the top, with space above and below.',
                    'fz-table--interactive' => 'Each whole row is clickable, through its `fz-table__link`, and is shaded under the pointer.',
                    'fz-table__link' => 'The one link a row clicks through to: on the link, or on an element around it when the link is generated for you.',
                ),
                'notes' => array(
                    'For a table wider than its container, wrap it in an element with `fz-overflow-x-auto`.',
                    'In an interactive table, other links and buttons in a row still work on their own.',
                    'In an interactive table, a row without an `fz-table__link`, such as a totals row, is not clickable and is not shaded under the pointer.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack">
  <div class="fz-card fz-card--flush fz-overflow-x-auto">
    <table class="fz-table">
      <thead><tr><th>Student</th><th>School</th><th class="fz-text-end">Grade</th><th>Status</th></tr></thead>
      <tbody>
        <tr><td>Amira Haddad</td><td>Riverside Public School</td><td class="fz-text-end fz-tabular-nums">7</td><td><span class="fz-badge fz-badge--success">Approved</span></td></tr>
        <tr><td>Liam Chen</td><td>Lakeview Middle School</td><td class="fz-text-end fz-tabular-nums">8</td><td><span class="fz-badge fz-badge--warning">Under review</span></td></tr>
      </tbody>
    </table>
  </div>
  <p class="fz-text-muted">In an interactive table, each whole row is a link.</p>
  <div class="fz-card fz-card--flush fz-overflow-x-auto">
    <table class="fz-table fz-table--interactive">
      <thead><tr><th>Screen</th><th>What it's for</th></tr></thead>
      <tbody>
        <tr><td><a href="#" class="fz-table__link">Applications</a></td><td>Review and approve this year's applications</td></tr>
        <tr><td><a href="#" class="fz-table__link">Interview schedule</a></td><td>Book and change interview times</td></tr>
        <tr><td><a href="#" class="fz-table__link">Offers</a></td><td>Send offers and track the replies</td></tr>
      </tbody>
    </table>
  </div>
</div>
HTML
            ),
            array(
                'id' => 'badge',
                'name' => 'Badge',
                'summary' => 'A short label: a status, a category, a count.',
                'classes' => array(
                    'fz-badge' => 'A neutral badge, with a grey dot.',
                    'fz-badge--{accent,info,success,warning,danger}' => 'A coloured tint and dot.',
                    'fz-badge--plain' => 'No dot.',
                    'fz-badge--icon' => 'A circle, for an icon on its own. Every one is the same size, so a column of them lines up. No dot.',
                ),
                'notes' => array(
                    'The colour is in the tint and the dot; the text stays the normal text colour, so it is readable in every theme. The word should say what the status is: don\'t rely on the colour alone.',
                    'An icon on its own says nothing to someone who cannot see it, or does not know it. Give an icon badge a `title`, and the same words inside it in an element with `fz-sr-only`.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <span class="fz-badge">Draft</span>
  <span class="fz-badge fz-badge--info">Submitted</span>
  <span class="fz-badge fz-badge--warning">Under review</span>
  <span class="fz-badge fz-badge--success">Approved</span>
  <span class="fz-badge fz-badge--danger">Rejected</span>
  <span class="fz-badge fz-badge--accent fz-badge--plain">12 new</span>
  <span class="fz-badge fz-badge--icon fz-badge--warning" title="Featured">&#9733;<span class="fz-sr-only">Featured</span></span>
</div>
HTML
            ),
            array(
                'id' => 'callout',
                'name' => 'Callout',
                'summary' => 'A message set apart from the content around it: instructions, a warning, the result of an action.',
                'classes' => array(
                    'fz-callout' => 'A callout, in the accent colour.',
                    'fz-callout--{info,success,warning,danger}' => 'A status callout.',
                    'fz-callout__title' => 'A bold first line.',
                ),
                'notes' => array(
                    'Add `role="status"` to a callout that appears because of something the user just did, so screen readers announce it.',
                    'A `fz-btn--ghost` in a callout, such as a button that dismisses it, hovers in a deeper tint of the callout\'s colour.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack fz-gap-3">
  <div class="fz-callout"><p class="fz-callout__title">Before you start</p><p>Have your student number and your school's address ready.</p></div>
  <div class="fz-callout fz-callout--success" role="status"><p>Your application was submitted.</p></div>
  <div class="fz-callout fz-callout--warning"><p>This entry has not been reviewed yet.</p></div>
  <div class="fz-callout fz-callout--danger"><p>The due date has passed.</p></div>
</div>
HTML
            ),
            array(
                'id' => 'toolbar',
                'name' => 'Toolbar',
                'summary' => 'A row with a group at each end, such as a heading and its buttons, wrapping when it runs out of room.',
                'classes' => array(
                    'fz-toolbar' => 'The row.',
                    'fz-toolbar__start' => 'The group at the start.',
                    'fz-toolbar__end' => 'The group at the end.',
                ),
                'example' => <<<'HTML'
<div class="fz-toolbar">
  <div class="fz-toolbar__start"><h2 class="fz-text-xl fz-font-semibold">Applications</h2><span class="fz-badge fz-badge--plain">48</span></div>
  <div class="fz-toolbar__end"><button type="button" class="fz-btn">Export</button><button type="button" class="fz-btn fz-btn--primary">New application</button></div>
</div>
HTML
            ),
            array(
                'id' => 'dl',
                'name' => 'Description list',
                'summary' => 'Labelled values, such as an entry\'s fields in a card. On a `<dl>`; each `<dt>` and `<dd>` pair may be wrapped in a `<div>`.',
                'classes' => array(
                    'fz-dl' => 'Terms and values side by side.',
                    'fz-dl--stacked' => 'Each term above its value.',
                ),
                'notes' => array(
                    'In a derived value, put the class on a `<div>` around the `<dl>` instead: `<div class="fz-dl"><dl>...</dl></div>`. A derived value\'s HTML is filtered before it is shown, and the filter takes the class off a `<dl>` but leaves it on a `<div>`.',
                ),
                'example' => <<<'HTML'
<div class="fz-switcher">
  <dl class="fz-dl">
    <dt>Student</dt><dd>Amira Haddad</dd>
    <dt>School</dt><dd>Riverside Public School</dd>
    <dt>Grade</dt><dd>7</dd>
  </dl>
  <dl class="fz-dl fz-dl--stacked">
    <div><dt>Submitted</dt><dd>September 12, 2026</dd></div>
    <div><dt>Status</dt><dd><span class="fz-badge fz-badge--success">Approved</span></dd></div>
  </dl>
</div>
HTML
            ),
            array(
                'id' => 'empty',
                'name' => 'Empty state',
                'summary' => 'What to show where there is nothing to show yet, and what to do about it.',
                'classes' => array(
                    'fz-empty' => 'A centred, outlined area.',
                    'fz-empty__title' => 'Its heading.',
                ),
                'example' => <<<'HTML'
<div class="fz-empty">
  <p class="fz-empty__title">No applications yet</p>
  <p>They will appear here once students start submitting them.</p>
  <button type="button" class="fz-btn fz-btn--primary">Share the form</button>
</div>
HTML
            ),
            array(
                'id' => 'bar-list',
                'name' => 'Bar list',
                'summary' => 'A few things compared by a number: for each, a label, a bar as long as its share, and the figure. For a breakdown by status or by category on a dashboard.',
                'classes' => array(
                    'fz-bar-list' => 'The list.',
                    'fz-bar-list--two-values' => 'Each row has two figures after its bar, such as a count and a percentage.',
                    'fz-bar-list__row' => 'One thing: its label, its bar and its figure. The bar is the accent colour.',
                    'fz-bar-list__row--{info,success,warning,danger,neutral}' => 'The bar in a status colour, or grey.',
                    'fz-bar-list__label' => 'What the row is. It can hold an icon or a badge as well as text.',
                    'fz-bar-list__track' => 'The full width a bar could be.',
                    'fz-bar-list__bar' => 'The bar. Give it its width as a percentage, in a style attribute.',
                    'fz-bar-list__value' => 'A figure.',
                ),
                'notes' => array(
                    'It is made of `<div>` and `<span>` elements, in this order in each row: label, track with the bar in it, then the figures.',
                    'The figure says what the bar shows, so the bar itself needs no text of its own.',
                    'For a colour that is not one of the status colours, such as the steps of a scale, set `--fz-tone` on the row.',
                    'Work out the percentages in your code. The bar\'s width is the share of the whole; use the share of the largest one instead to compare the rows with each other.',
                ),
                'example' => <<<'HTML'
<div class="fz-bar-list fz-bar-list--two-values">
  <div class="fz-bar-list__row fz-bar-list__row--success">
    <span class="fz-bar-list__label">Approved</span>
    <span class="fz-bar-list__track"><span class="fz-bar-list__bar" style="width: 52%"></span></span>
    <span class="fz-bar-list__value">31</span>
    <span class="fz-bar-list__value fz-font-normal fz-text-muted">52%</span>
  </div>
  <div class="fz-bar-list__row fz-bar-list__row--warning">
    <span class="fz-bar-list__label">Under review</span>
    <span class="fz-bar-list__track"><span class="fz-bar-list__bar" style="width: 20%"></span></span>
    <span class="fz-bar-list__value">12</span>
    <span class="fz-bar-list__value fz-font-normal fz-text-muted">20%</span>
  </div>
  <div class="fz-bar-list__row fz-bar-list__row--danger">
    <span class="fz-bar-list__label">Rejected</span>
    <span class="fz-bar-list__track"><span class="fz-bar-list__bar" style="width: 8%"></span></span>
    <span class="fz-bar-list__value">5</span>
    <span class="fz-bar-list__value fz-font-normal fz-text-muted">8%</span>
  </div>
  <div class="fz-bar-list__row fz-bar-list__row--neutral">
    <span class="fz-bar-list__label">Draft</span>
    <span class="fz-bar-list__track"><span class="fz-bar-list__bar" style="width: 20%"></span></span>
    <span class="fz-bar-list__value">12</span>
    <span class="fz-bar-list__value fz-font-normal fz-text-muted">20%</span>
  </div>
</div>
HTML
            ),
            array(
                'id' => 'progress',
                'name' => 'Progress',
                'summary' => 'One bar, as long as how far something has got: a score out of a total, steps done, money raised against a goal.',
                'classes' => array(
                    'fz-progress' => 'The track. Give it `role="progressbar"` and the `aria-valuenow`, `aria-valuemin` and `aria-valuemax` it shows, or put the figure beside it in text.',
                    'fz-progress--{info,success,warning,danger,neutral}' => 'The bar in a status colour, or grey. It is the accent colour otherwise.',
                    'fz-progress__bar' => 'The bar. Give it its width as a percentage, in a style attribute.',
                ),
                'notes' => array(
                    'For several bars side by side, each with its label and figure, use the bar list.',
                    'For a colour that is not one of the status colours, set `--fz-tone` on the track.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack fz-gap-2" style="max-width: 20rem">
  <p><span class="fz-text-2xl fz-font-semibold fz-tabular-nums">$12,480</span> <span class="fz-text-muted">of $20,000 raised</span></p>
  <div class="fz-progress fz-progress--success" role="progressbar" aria-valuenow="62" aria-valuemin="0" aria-valuemax="100"><span class="fz-progress__bar" style="width: 62%"></span></div>
</div>
HTML
            ),
            array(
                'id' => 'disclosure',
                'name' => 'Disclosure',
                'summary' => 'Something that opens in place to show more: the detail behind a summary, a list that is usually not needed.',
                'classes' => array(
                    'fz-disclosure' => 'On a `<details>`. Its `<summary>` is what is clicked, with a chevron at the end, the same as an accordion\'s, and the rest is what opens.',
                    'fz-disclosure--plain' => 'No box of its own: for one that is inside a card.',
                ),
                'notes' => array(
                    'Say in the summary what is inside, and how much of it if that helps: "Rankings (3)".',
                    'Add the `open` attribute to a `<details>` to have it start open.',
                    'It grows and shrinks as it opens and closes, unless the person has asked their computer for less motion. Some browsers open and close it at once.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack fz-gap-2">
  <details class="fz-disclosure">
    <summary>Mitigations (2)</summary>
    <ul>
      <li>Two staff are present at every session.</li>
      <li>Sessions are held in rooms with a window in the door.</li>
    </ul>
  </details>
  <details class="fz-disclosure" open>
    <summary>Reviews (1)</summary>
    <p class="fz-text-muted">Reviewed on September 12, 2026. No changes needed.</p>
  </details>
</div>
HTML
            ),
            array(
                'id' => 'accordion',
                'name' => 'Accordion',
                'summary' => 'A list of things, each a box that opens in place to show more, and that can be put in order by dragging: the sections of a page, the items of a menu.',
                'classes' => array(
                    'fz-accordion' => 'On an `<ol>` or `<ul>`: the list.',
                    'fz-accordion__item' => 'On each `<li>`: one box.',
                    'fz-accordion__details' => 'On the `<details>` in each item. Give every one in the list the same `name` to have only one open at a time.',
                    'fz-accordion__summary' => 'On its `<summary>`: what is clicked to open and close it, with a chevron at the end.',
                    'fz-accordion__title' => 'A `<span>` in the summary: what the item is.',
                    'fz-accordion__meta' => 'A `<span>` in the summary, after the title: a little more about it, such as a count.',
                    'fz-accordion__body' => 'A `<div>` after the summary: what opens. Its children are stacked.',
                    'fz-accordion__handle' => 'A `<button type="button">` in the item, before its `<details>`, with an icon in it and an `aria-label` that names the item: "Move Museum". An item with a handle can be put somewhere else in the list.',
                    'fz-accordion__item--dragging' => 'The item being dragged. Added and taken away by Formulize\'s script, `formulize-ui.js`; don\'t add it yourself.',
                ),
                'notes' => array(
                    'An item is dragged by its handle, with a mouse or a finger. The page scrolls when it is dragged near the top or bottom of the window, and Esc while dragging puts it back where it was.',
                    'With the keyboard, the arrow keys move the item with the focused handle up or down one place, and Home and End move it to the top or the bottom.',
                    'An item can only move within its own list, so a list in an item\'s body can be put in order separately. An item without a handle stays where it is, but the others can move past it.',
                    'The list fires an `fz-accordion-reorder` event, which bubbles, each time an item moves: `event.detail` has the `item` that moved, and its place in the list before (`from`) and after (`to`), counting from 0. Give each item an attribute such as `data-id` to read the new order from.',
                    'To have screen readers say where an item has moved to, put the words on the list in `data-fz-moved`, with `%1$s` for the item\'s name, `%2$s` for its place and `%3$s` for how many there are: `data-fz-moved="Moved %1$s to position %2$s of %3$s"`. The name is the item\'s `fz-accordion__title`. Take the words from a language file, so they are in the site\'s language.',
                    'Moving the items needs Formulize\'s script, `formulize-ui.js`. Without it, the items open and close, and stay in order.',
                    'It grows and shrinks as it opens and closes, unless the person has asked their computer for less motion. Some browsers open and close it at once.',
                ),
                'example' => <<<'HTML'
<ol class="fz-accordion" data-fz-moved="Moved %1$s to position %2$s of %3$s">
  <li class="fz-accordion__item" data-id="programs">
    <button type="button" class="fz-accordion__handle" aria-label="Move Programs"><svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="6" cy="4" r="1.2"/><circle cx="10" cy="4" r="1.2"/><circle cx="6" cy="8" r="1.2"/><circle cx="10" cy="8" r="1.2"/><circle cx="6" cy="12" r="1.2"/><circle cx="10" cy="12" r="1.2"/></svg></button>
    <details class="fz-accordion__details" name="example-accordion">
      <summary class="fz-accordion__summary"><span class="fz-accordion__title">Programs</span><span class="fz-accordion__meta">3 links</span></summary>
      <div class="fz-accordion__body">
        <ul class="fz-link-list">
          <li><a href="#">Applications</a></li>
          <li><a href="#">Interview schedule</a></li>
          <li><a href="#">Offers</a></li>
        </ul>
      </div>
    </details>
  </li>
  <li class="fz-accordion__item" data-id="reports">
    <button type="button" class="fz-accordion__handle" aria-label="Move Reports"><svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="6" cy="4" r="1.2"/><circle cx="10" cy="4" r="1.2"/><circle cx="6" cy="8" r="1.2"/><circle cx="10" cy="8" r="1.2"/><circle cx="6" cy="12" r="1.2"/><circle cx="10" cy="12" r="1.2"/></svg></button>
    <details class="fz-accordion__details" name="example-accordion">
      <summary class="fz-accordion__summary"><span class="fz-accordion__title">Reports</span><span class="fz-accordion__meta">2 links</span></summary>
      <div class="fz-accordion__body">
        <ul class="fz-link-list">
          <li><a href="#">Enrolment by program</a></li>
          <li><a href="#">Attendance summary</a></li>
        </ul>
      </div>
    </details>
  </li>
  <li class="fz-accordion__item" data-id="help">
    <button type="button" class="fz-accordion__handle" aria-label="Move Help"><svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="6" cy="4" r="1.2"/><circle cx="10" cy="4" r="1.2"/><circle cx="6" cy="8" r="1.2"/><circle cx="10" cy="8" r="1.2"/><circle cx="6" cy="12" r="1.2"/><circle cx="10" cy="12" r="1.2"/></svg></button>
    <details class="fz-accordion__details" name="example-accordion">
      <summary class="fz-accordion__summary"><span class="fz-accordion__title">Help</span><span class="fz-accordion__meta">Link</span></summary>
      <div class="fz-accordion__body">
        <p class="fz-text-muted">Goes to the help centre, in a new tab.</p>
      </div>
    </details>
  </li>
</ol>
HTML
            ),
            array(
                'id' => 'tabs',
                'name' => 'Tabs',
                'summary' => 'A row of tabs, each showing one part of a page in place of the others: the overview, the answers and the assessment of one report.',
                'classes' => array(
                    'fz-tabs' => 'The row of tabs. Give it `role="tablist"` and an `aria-label`.',
                    'fz-tabs__tab' => 'One tab: a `<button type="button">` with `role="tab"`, `aria-controls` naming its panel, and `aria-selected="true"` on the one that is shown and `"false"` on the others.',
                    'fz-tab-panel' => 'What a tab shows. Give it `role="tabpanel"` and an id, and the `hidden` attribute when its tab is not the one selected.',
                ),
                'notes' => array(
                    'Switching tabs takes a few lines of script, kept with the page: when a tab is clicked, set `aria-selected` on each tab and `hidden` on each panel.',
                    'On paper the tabs are left out and every panel prints, one after the other, so a printed copy has all of it.',
                    'Use tabs for parts of one thing that are read separately. For a choice that filters or changes what a list shows, use buttons with `aria-pressed`, or a choice.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack fz-gap-4">
  <div class="fz-tabs" role="tablist" aria-label="Report">
    <button type="button" class="fz-tabs__tab" role="tab" aria-controls="tab-overview" aria-selected="true">Overview</button>
    <button type="button" class="fz-tabs__tab" role="tab" aria-controls="tab-interview" aria-selected="false">Interview</button>
    <button type="button" class="fz-tabs__tab" role="tab" aria-controls="tab-assessment" aria-selected="false">Assessment</button>
  </div>
  <div class="fz-tab-panel" id="tab-overview" role="tabpanel">
    <p>Met with the program lead on October 2. Enrolment is up on last year.</p>
  </div>
  <div class="fz-tab-panel" id="tab-interview" role="tabpanel" hidden>
    <p>The answers to each interview question.</p>
  </div>
  <div class="fz-tab-panel" id="tab-assessment" role="tabpanel" hidden>
    <p>The rating, and the reasons for it.</p>
  </div>
</div>
HTML
            ),
            array(
                'id' => 'popover',
                'name' => 'Popover',
                'summary' => 'A panel that floats over the page beside the button that opens it: more about a value, a short list. Nothing on the page moves when it opens.',
                'classes' => array(
                    'fz-popover' => 'On an element with the `popover` attribute and an id. The `<button>` that opens it has `popovertarget` set to that id.',
                    'fz-popover__title' => 'A small heading inside it, for each part of what it shows.',
                    'fz-popover__sep' => 'On an `<hr>`: a line between parts.',
                ),
                'notes' => array(
                    'The browser opens and closes it, with no script: it closes when anything else is clicked, or Esc is pressed.',
                    'Pair it with its button by an anchor name, so it opens beside the button: `style="anchor-name: --screens-3"` on the button, and `style="position-anchor: --screens-3"` on the popover. Each pair needs a name of its own, starting with two dashes.',
                    'It opens under the button, lined up with its start, and moves above it, or across, when there isn\'t room. Browsers place it there themselves; in one from before they did (Safari before 26, Firefox before 147), Formulize\'s own script, `formulize-ui.js`, does it.',
                    'Keep it short, and put nothing in it that has to be seen: it is for the detail behind something already on the page.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <button type="button" class="fz-btn" popovertarget="example-popover" style="anchor-name: --example-popover">3 screens</button>
  <div class="fz-popover" id="example-popover" popover style="position-anchor: --example-popover">
    <p class="fz-popover__title">Screens set to Events</p>
    <ul class="fz-list-none fz-p-0 fz-m-0">
      <li>Event registration</li>
      <li>Volunteer sign-up</li>
      <li>Event check-in</li>
    </ul>
    <hr class="fz-popover__sep">
    <p class="fz-text-muted">A change to Events changes all three.</p>
  </div>
</div>
HTML
                ,
                'example_height' => '14rem',
            ),
            array(
                'id' => 'popover-panel',
                'name' => 'Popover panel',
                'summary' => 'A popover that holds a small form, such as a filter: a few choices to make, with buttons at the foot to apply them or not. Its body scrolls when there is more than fits, and its foot stays in view.',
                'classes' => array(
                    'fz-popover--panel' => 'Beside `fz-popover`, on the popover.',
                    'fz-popover__head' => 'Optional: what stays at the top while the body scrolls, such as a box to find a choice.',
                    'fz-popover__body' => 'The choices.',
                    'fz-popover__foot' => 'The buttons, at the end of the row.',
                ),
                'notes' => array(
                    'Open and pair it as a popover. Clicking elsewhere and Esc close it as they close any popover, so treat that as Cancel: listen for its `toggle` event, and put back anything the panel changed.',
                    'It can be wider than a popover usually is, up to the width of the window less a margin, for a form that needs the room. Give it a `min-width` for that.',
                    'The list filters for checkboxes and date ranges are panels (`include/js/filterpopovers.js`).',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <button type="button" class="fz-btn" popovertarget="example-panel" style="anchor-name: --example-panel">Status: Any</button>
  <div class="fz-popover fz-popover--panel" id="example-panel" popover style="position-anchor: --example-panel; min-width: 16rem">
    <div class="fz-popover__body">
      <div class="fz-choice-group">
        <label class="fz-choice"><input type="checkbox" class="fz-checkbox"> Draft</label>
        <label class="fz-choice"><input type="checkbox" class="fz-checkbox" checked> Submitted</label>
        <label class="fz-choice"><input type="checkbox" class="fz-checkbox"> Approved</label>
      </div>
    </div>
    <div class="fz-popover__foot">
      <button type="button" class="fz-btn fz-btn--sm" popovertarget="example-panel" popovertargetaction="hide">Cancel</button>
      <button type="button" class="fz-btn fz-btn--sm fz-btn--primary">Apply</button>
    </div>
  </div>
</div>
HTML
                ,
                'example_height' => '14rem',
            ),
            array(
                'id' => 'menu',
                'name' => 'Menu',
                'summary' => 'A list of actions in a popover, opened by a button: the less common things that can be done to one item.',
                'classes' => array(
                    'fz-menu' => 'Beside `fz-popover`, on the popover.',
                    'fz-menu__item' => 'One action: a `<button type="button">`, or an `<a>` for going somewhere.',
                    'fz-menu__item--danger' => 'A destructive action, such as delete.',
                    'fz-menu__note' => 'A line under an item\'s name that says more about it, in a `<span>` inside the item.',
                    'fz-menu__icon' => 'An icon before an item\'s name: a `<span>` around an `<svg>`, first in the item. The name and its note line up beside it.',
                    'fz-menu__sep' => 'On an `<hr>`: a line between groups of items.',
                ),
                'notes' => array(
                    'Open and pair it as a popover. Tab moves between the items.',
                    'An item can open a dialog with `commandfor` and `command="show-modal"`; the menu closes as the dialog opens. An item that does something on the page needs a line of script, which closes the menu with `hidePopover()` too.',
                    'A disabled item, or one with `aria-disabled="true"`, is faded and can\'t be clicked.',
                    'The item that is in effect, such as the view a list is showing, has `aria-current="true"`, and is shown selected.',
                    'A group of items can have a small heading: an `fz-popover__title`, which lines up with the items\' names. Put an `fz-menu__sep` between groups.',
                    'Lyris\'s list screens use menus for their view switcher and More actions. Formulize\'s own list buttons, `<input type="button" class="formulize_button">`, are made into items there by Lyris\'s own rules.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <button type="button" class="fz-btn" popovertarget="example-menu" style="anchor-name: --example-menu">Edit</button>
  <div class="fz-popover fz-menu" id="example-menu" popover style="position-anchor: --example-menu">
    <button type="button" class="fz-menu__item"><span class="fz-menu__icon" aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 2.5l3 3L6 13H3v-3z"/></svg></span>Simple editor<span class="fz-menu__note">Logo, colours, fonts, page width and size</span></button>
    <button type="button" class="fz-menu__item"><span class="fz-menu__icon" aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2.5l9.5 4-4 1.5-1.5 4z"/></svg></span>Advanced editor<span class="fz-menu__note">Every part, one at a time</span></button>
    <hr class="fz-menu__sep">
    <button type="button" class="fz-menu__item">Duplicate</button>
    <button type="button" class="fz-menu__item fz-menu__item--danger">Delete</button>
  </div>
</div>
HTML
                ,
                'example_height' => '16rem',
            ),
            array(
                'id' => 'dialog',
                'name' => 'Dialog',
                'summary' => 'A question or a short form over the page, which waits until it is answered: making something, confirming a deletion.',
                'classes' => array(
                    'fz-dialog' => 'On a `<dialog>` with an id. The `<button>` that opens it has `commandfor` set to that id and `command="show-modal"`.',
                    'fz-dialog--wide' => 'Wider, for a form with more in it.',
                    'fz-dialog__header' => 'The top: its title, and anything beside it.',
                    'fz-dialog__title' => 'The title: an `<h2>`. Give the dialog `aria-labelledby` with its id.',
                    'fz-dialog__body' => 'What it says or asks: text, fields. Its children are stacked.',
                    'fz-dialog__footer' => 'Its buttons, at the end, with the main one last. It stays in view if the dialog is long enough to scroll.',
                ),
                'notes' => array(
                    'The browser opens and closes it, with no script of yours. A button with `commandfor` and `command="close"` closes it, and so does Esc. In a browser from before `commandfor` (Safari before 26.2, Firefox before 144), Formulize\'s own script, `formulize-ui.js`, does what those buttons ask. Add `closedby="any"` to the `<dialog>` to have a click outside it close it too, in browsers that do that.',
                    'The page under it can\'t be scrolled or clicked while it is open, and when it closes, the keyboard is back on the button that opened it.',
                    'Put the header, body and footer in a `<form method="dialog">` and its submit button closes the dialog, with the button\'s `value` as the dialog\'s `returnValue`. For a form that is sent to the server, use an ordinary `<form>` instead.',
                    'Say what the main button does: "Delete look", not "OK".',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <button type="button" class="fz-btn fz-btn--danger" commandfor="example-dialog" command="show-modal">Delete Events…</button>
  <dialog class="fz-dialog" id="example-dialog" aria-labelledby="example-dialog-title">
    <form method="dialog">
      <div class="fz-dialog__header">
        <h2 class="fz-dialog__title" id="example-dialog-title">Delete Events?</h2>
      </div>
      <div class="fz-dialog__body">
        <p>These screens use Events, and will use the site look instead:</p>
        <ul>
          <li>Event registration</li>
          <li>Volunteer sign-up</li>
        </ul>
        <p class="fz-text-muted">This can't be undone.</p>
      </div>
      <div class="fz-dialog__footer">
        <button type="button" class="fz-btn" commandfor="example-dialog" command="close">Cancel</button>
        <button type="submit" class="fz-btn fz-btn--danger" value="delete">Delete look</button>
      </div>
    </form>
  </dialog>
</div>
HTML
                ,
                'example_height' => '26rem',
            ),
            array(
                'id' => 'tree',
                'name' => 'Tree',
                'summary' => 'A table whose rows are nested under other rows, with lines joining each row to the one it is under: things based on other things, parts of a whole.',
                'classes' => array(
                    'fz-tree' => 'Beside `fz-table`, on the `<table>`. Its rows have no lines between them, and the one the pointer is on is shaded. One line of text a row.',
                    'fz-tree__cell' => 'The first cell of each row, with `style="--fz-depth: N"`: 0 for a row at the top, 1 for a row under it, and so on.',
                    'fz-tree__line' => 'An empty `<span>` in the cell: a line straight down through the row, for a row above it with a later row next to it. One for each such row, with `--fz-level` set to that row\'s depth less one.',
                    'fz-tree__line--elbow' => 'The line into the row, from the row it is under. `--fz-level` is the row\'s depth less one. Every row but the top ones has one.',
                    'fz-tree__line--stem' => 'The line down from the row to the first row under it. `--fz-level` is the row\'s depth. Only on a row with rows under it.',
                ),
                'notes' => array(
                    'The lines are worked out from the rows, so they are usually written by whatever writes the rows: a loop in a template, or the code that builds the page.',
                    'A row that is not the last one under its row has a straight `fz-tree__line` beside its elbow, at the same level, to carry the line on to the next one.',
                    'For a tree wider than its container, wrap it in an element with `fz-overflow-x-auto`, as for any table.',
                ),
                'example' => <<<'HTML'
<div class="fz-card fz-card--flush fz-overflow-x-auto">
  <table class="fz-table fz-tree">
    <thead><tr><th>Look</th><th>Used by</th></tr></thead>
    <tbody>
      <tr>
        <td class="fz-tree__cell" style="--fz-depth: 0"><span class="fz-tree__line fz-tree__line--stem" style="--fz-level: 0"></span>Default</td>
        <td>The site</td>
      </tr>
      <tr>
        <td class="fz-tree__cell" style="--fz-depth: 1"><span class="fz-tree__line fz-tree__line--elbow" style="--fz-level: 0"></span><span class="fz-tree__line" style="--fz-level: 0"></span><span class="fz-tree__line fz-tree__line--stem" style="--fz-level: 1"></span>Events</td>
        <td>3 screens</td>
      </tr>
      <tr>
        <td class="fz-tree__cell" style="--fz-depth: 2"><span class="fz-tree__line" style="--fz-level: 0"></span><span class="fz-tree__line fz-tree__line--elbow" style="--fz-level: 1"></span>Events, compact</td>
        <td>2 screens</td>
      </tr>
      <tr>
        <td class="fz-tree__cell" style="--fz-depth: 1"><span class="fz-tree__line fz-tree__line--elbow" style="--fz-level: 0"></span>Reports</td>
        <td>2 screens</td>
      </tr>
      <tr>
        <td class="fz-tree__cell" style="--fz-depth: 0">Partner portal</td>
        <td>1 screen</td>
      </tr>
    </tbody>
  </table>
</div>
HTML
            ),
            array(
                'id' => 'embed',
                'name' => 'Embed',
                'summary' => 'Something from elsewhere shown in the page: a map, a video, another site\'s page. It has a shape of its own, so the page doesn\'t jump when what is in it arrives.',
                'classes' => array(
                    'fz-embed' => 'Around an `<iframe>`, `<video>` or `<img>`, which fills it. Wide: 16 by 9.',
                    'fz-embed--square' => 'Square.',
                ),
                'notes' => array(
                    'Give an `<iframe>` a `title` that says what it shows.',
                    'It is as wide as the space it is in. To limit it, put it in a column of a layout class, or give it a `max-width` in a style attribute.',
                ),
                'example' => <<<'HTML'
<div class="fz-embed" style="max-width: 24rem">
  <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 9'%3E%3Crect width='16' height='9' fill='%23d1d1cb'/%3E%3C/svg%3E" alt="A grey rectangle, standing in for a map">
</div>
HTML
            ),
            array(
                'id' => 'prose',
                'name' => 'Prose',
                'summary' => 'Running text that someone wrote: an article, instructions, an agreement, the contents of a rich text field, a reply from the AI assistant. Its paragraphs, headings, lists, code and tables are sized and spaced for reading.',
                'classes' => array(
                    'fz-prose' => 'On the element around the text.',
                ),
                'notes' => array(
                    'The elements inside need no classes: write ordinary `<p>`, `<h2>`, `<ul>`, `<blockquote>`, `<code>`, `<pre>` and `<table>`. That makes it the way to show text that came from an editor, and to give text headings and lists in a derived value, where the elements inside cannot keep classes of their own.',
                    'A code block (`<pre>`) and a table wider than the text scroll sideways, rather than making the page wider.',
                    'It is as wide as the space it is in. Long lines are hard to read, so put it in `fz-container fz-container--narrow`, or in a column.',
                    'It is for text. Lay out a page with the layout classes, not with this.',
                ),
                'example' => <<<'HTML'
<div class="fz-prose">
  <h2>Before the first session</h2>
  <p>Thank you for hosting a workshop. This page sets out what we bring, and what we ask of you.</p>
  <h3>We will bring</h3>
  <ul>
    <li>All the materials for each activity</li>
    <li>Two instructors, who arrive 30 minutes early to set up</li>
  </ul>
  <h3>We ask that you</h3>
  <ol>
    <li>Have a room with tables and a sink nearby</li>
    <li>Tell us about any allergies in the group</li>
  </ol>
  <blockquote>A teacher stays in the room for the whole session.</blockquote>
  <h3>Times</h3>
  <table>
    <thead><tr><th>Session</th><th>Arrive by</th></tr></thead>
    <tbody><tr><td>Morning</td><td>8:30am</td></tr><tr><td>Afternoon</td><td>12:30pm</td></tr></tbody>
  </table>
  <p>Book through the <code>workshops</code> form.</p>
</div>
HTML
            ),
            array(
                'id' => 'code-block',
                'name' => 'Code block',
                'summary' => 'Code, data or a log shown on its own: an example to copy, the response from a web service, the output of a script.',
                'classes' => array(
                    'fz-code-block' => 'On a `<pre>`: monospaced, its lines kept as they were written, scrolling sideways when one is too long.',
                    'fz-code-block--wrap' => 'Long lines wrap instead, for data such as JSON, where a line can be very long.',
                    'fz-code' => 'On a `<code>` that is not in `fz-prose`: a short piece of code in a line of text or in a table cell, such as a search term or an element handle. It looks like the `<code>` in `fz-prose`.',
                ),
                'notes' => array(
                    'For code in running text, such as instructions with a command in them, use `fz-prose`, which styles the `<pre>` and `<code>` inside it.',
                    'To cap the height, set `--fz-code-block-max-height` on it, in a style attribute: it scrolls inside that height.',
                    'Escape what goes inside it, with `htmlspecialchars()` in PHP, so the code shows as text.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack fz-gap-3">
  <pre class="fz-code-block"><code>&lt;div class="fz-card"&gt;
  &lt;h3 class="fz-card__title"&gt;Robotics club&lt;/h3&gt;
&lt;/div&gt;</code></pre>
  <pre class="fz-code-block fz-code-block--wrap" style="--fz-code-block-max-height: 6rem">{ "form_id": 12, "title": "Applications", "elements": [ { "handle": "applications_student", "type": "text" }, { "handle": "applications_school", "type": "text" }, { "handle": "applications_status", "type": "radio" } ] }</pre>
  <p>Type <code class="fz-code">&gt;=2026-09-01</code> in the <code class="fz-code">applications_date</code> column.</p>
</div>
HTML
            ),
            array(
                'id' => 'matrix',
                'name' => 'Matrix',
                'summary' => 'A grid of cells, each coloured by what it stands for: a risk matrix, a heat map, a chart of what is free and what is taken.',
                'classes' => array(
                    'fz-matrix' => 'On a `<table>`. Its columns are all the same width.',
                    'fz-matrix__cell' => 'A cell: on a `<span>` inside the `<td>`, or on a `<button>` there when the cell can be chosen. Square, and grey.',
                    'fz-matrix__cell--{info,success,warning,danger}' => 'A cell in a status colour.',
                    'fz-matrix__cell--selected' => 'The cell that is chosen, or the one a value falls in: outlined.',
                    'fz-matrix__cell--muted' => 'Faded: a cell that is beside the point while others are being looked at.',
                ),
                'notes' => array(
                    'Give the rows and columns their headings with `<th>`, and say in each cell what it stands for: the colour alone is not enough.',
                    'The colour is a tint, and the text stays the normal text colour, as in a badge.',
                    'For colours that are not the status colours, such as the steps of a scale, set `--fz-tone` on the cell.',
                ),
                'example' => <<<'HTML'
<table class="fz-matrix" style="max-width: 24rem">
  <thead>
    <tr><td></td><th scope="col">Minor</th><th scope="col">Moderate</th><th scope="col">Major</th></tr>
  </thead>
  <tbody>
    <tr>
      <th scope="row">Unlikely</th>
      <td><span class="fz-matrix__cell fz-matrix__cell--success">Low</span></td>
      <td><span class="fz-matrix__cell fz-matrix__cell--success">Low</span></td>
      <td><span class="fz-matrix__cell fz-matrix__cell--warning">Medium</span></td>
    </tr>
    <tr>
      <th scope="row">Possible</th>
      <td><span class="fz-matrix__cell fz-matrix__cell--success">Low</span></td>
      <td><span class="fz-matrix__cell fz-matrix__cell--warning fz-matrix__cell--selected">Medium</span></td>
      <td><span class="fz-matrix__cell fz-matrix__cell--danger">High</span></td>
    </tr>
    <tr>
      <th scope="row">Likely</th>
      <td><span class="fz-matrix__cell fz-matrix__cell--warning">Medium</span></td>
      <td><span class="fz-matrix__cell fz-matrix__cell--danger">High</span></td>
      <td><span class="fz-matrix__cell fz-matrix__cell--danger">High</span></td>
    </tr>
  </tbody>
</table>
HTML
            ),
        ),
    );

    // ---------------------------------------------------------------------
    $sections[] = array(
        'id' => 'utilities',
        'title' => 'Utilities',
        'intro' => 'Utilities do one thing each, with Tailwind\'s names and meanings. On the same element, a utility wins over a layout class or a component. `{n}` is a spacing step: 0, 1, 2, 3, 4, 5, 6, 8, 10, 12 or 16, each 4px at standard density. s and e mean start and end, which follow the text direction; l and r are always left and right, so prefer s and e.',
        'entries' => array(
            array(
                'id' => 'u-spacing',
                'name' => 'Margin and padding',
                'summary' => 'Space outside (margin) and inside (padding) an element. Every property comes in every step.',
                'classes' => array(
                    'fz-{m,p}-{n}' => 'All sides.',
                    'fz-{m,p}{x,y}-{n}' => 'Left and right (x), or top and bottom (y).',
                    'fz-{m,p}{t,b}-{n}' => 'Top, or bottom.',
                    'fz-{m,p}{s,e}-{n}' => 'Start, or end.',
                    'fz-{m,p}{l,r}-{n}' => 'Left, or right.',
                    'fz-m{,x,s,e,l,r}-auto' => 'Automatic margins: centre a block (`fz-mx-auto`), or push it to one end of a row (`fz-ms-auto`).',
                ),
                'notes' => array(
                    'The more specific one wins: `fz-m-4 fz-mt-0` leaves the top margin at 0.',
                    'A margin utility on a child of a layout class wins over the layout class\'s margin reset.',
                ),
            ),
            array(
                'id' => 'u-display',
                'name' => 'Display and visibility',
                'summary' => 'Show, hide, and change how an element is laid out.',
                'classes' => array(
                    'fz-{block,inline-block,inline}' => 'Display type.',
                    'fz-hidden' => 'Hidden.',
                    'fz-sr-only' => 'Hidden on screen but read by screen readers: a label for something only an icon shows.',
                    'fz-hide-on-mobile' => 'Hidden on screens narrower than 48rem (768px).',
                    'fz-show-on-mobile' => 'Hidden on screens 48rem and wider.',
                    'fz-show-in-app' => 'Shown only when the site is installed as an app and running in a window with no browser buttons at all, as on an iPhone or iPad: a back button, for instance. Chrome and Edge give the app\'s window back and reload buttons of their own, and there it stays hidden.',
                    'fz-hide-in-app' => 'Hidden when the site is installed as an app and running in a window with no browser buttons.',
                ),
                'notes' => array(
                    'The `hidden` attribute hides any element that has a Formulize UI class, whatever the class is: a card, a stack or a button with `hidden` is not shown. Use it for what a script shows and hides, such as a panel that opens beside a list. The script sets and removes the attribute, and the classes stay as they are.',
                ),
            ),
            array(
                'id' => 'u-width',
                'name' => 'Width and height',
                'summary' => 'Width and height, and whether an element can shrink.',
                'classes' => array(
                    'fz-w-{full,auto,fit}' => 'The full width of its container, its natural width, or the width of its content.',
                    'fz-max-w-full' => 'Never wider than its container.',
                    'fz-min-w-0' => 'On a child of a flex or grid container: may get narrower than its content. `fz-truncate` needs it there.',
                    'fz-h-full' => 'The full height of its container, when the container has a height of its own.',
                    'fz-min-h-0' => 'On a child of a flex or grid container: may get shorter than its content. A part that scrolls, in a column of a set height, needs it, or it makes the column taller instead of scrolling.',
                ),
            ),
            array(
                'id' => 'u-text',
                'name' => 'Text',
                'summary' => 'Size, weight, font, line height, alignment, colour and wrapping.',
                'classes' => array(
                    'fz-text-{xs,xs-plus,sm,base,lg,xl,2xl,3xl}' => 'Size, with its line height.',
                    'fz-font-{normal,medium,semibold,bold}' => 'Weight.',
                    'fz-font-{sans,heading,mono}' => 'The main font, the secondary font, or the monospaced font.',
                    'fz-leading-{tight,snug,normal}' => 'Line height.',
                    'fz-text-{start,center,end,left,right}' => 'Alignment.',
                    'fz-text-{default,muted,subtle}' => 'The normal, secondary or tertiary text colour.',
                    'fz-text-{accent,on-accent,success,warning,danger,info}' => 'Coloured text. For short, emphasised text such as a total or a status word, not paragraphs: some themes\' status colours are too light for body text.',
                    'fz-truncate' => 'One line, cut off with an ellipsis.',
                    'fz-text-nowrap' => 'Never wraps.',
                    'fz-wrap-break-word' => 'Long words and URLs break rather than overflow.',
                    'fz-tabular-nums' => 'Figures of equal width, so columns of numbers line up.',
                    'fz-uppercase' => 'Capitals.',
                    'fz-tracking-{wide,wider}' => 'Wider letter spacing. With `fz-uppercase`, a small size and `fz-text-muted`, the small label over a figure or a group.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack fz-gap-2">
  <p class="fz-text-2xl fz-font-semibold fz-tabular-nums">$12,480.00</p>
  <p class="fz-text-muted fz-text-sm">Raised so far this year</p>
  <p><span class="fz-text-success fz-font-semibold">+18%</span> <span class="fz-text-muted">compared with last year</span></p>
</div>
HTML
            ),
            array(
                'id' => 'u-colour',
                'name' => 'Background, border, radius and shadow',
                'summary' => 'Surfaces and edges, from the tokens.',
                'classes' => array(
                    'fz-bg-{page,surface,surface-2,surface-3}' => 'Surface backgrounds.',
                    'fz-bg-{accent,accent-soft}' => 'The accent, or a pale tint of it.',
                    'fz-bg-{success,warning,danger,info}-soft' => 'A pale status tint.',
                    'fz-border' => 'A 1px border on every side.',
                    'fz-border-{t,b,s,e}' => 'A 1px border on one side.',
                    'fz-border-0' => 'No border.',
                    'fz-border-{strong,accent,success,warning,danger,info}' => 'The border\'s colour, with a border class.',
                    'fz-rounded-{none,sm,md,lg,xl,full}' => 'Corner radius.',
                    'fz-shadow-{none,xs,sm,md,lg}' => 'Shadow.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster fz-gap-4">
  <div class="fz-p-4 fz-bg-surface fz-border fz-rounded-lg fz-shadow-sm">Surface</div>
  <div class="fz-p-4 fz-bg-accent-soft fz-rounded-lg">Accent tint</div>
  <div class="fz-p-4 fz-bg-warning-soft fz-border fz-border-warning fz-rounded-lg">Warning</div>
</div>
HTML
            ),
            array(
                'id' => 'u-overflow',
                'name' => 'Overflow and lists',
                'summary' => 'What happens to content that doesn\'t fit, and list markers.',
                'classes' => array(
                    'fz-overflow-{auto,x-auto,y-auto,hidden}' => 'Scroll when needed, scroll sideways only, scroll up and down only, or clip.',
                    'fz-list-none' => 'No bullets or numbers.',
                ),
            ),
            array(
                'id' => 'u-print',
                'name' => 'Print',
                'summary' => 'For a page that is meant to be printed, such as a schedule or a confirmation: what shows on paper, and where the sheets break.',
                'classes' => array(
                    'fz-print-only' => 'Only on paper: a logo, a line for a signature.',
                    'fz-print-hidden' => 'Only on screen: the Print button, links back into the site.',
                    'fz-break-before-page' => 'Starts a new sheet.',
                    'fz-break-inside-avoid' => 'Kept together on one sheet, when it fits on one.',
                ),
                'notes' => array(
                    'A theme leaves its own header and menus off the printout, so these are only for your own content.',
                    'A print button is a link or a button that calls `window.print()`. Give it `fz-print-hidden`.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack">
  <div class="fz-toolbar fz-border-b fz-pb-3">
    <div class="fz-toolbar__start"><h2 class="fz-text-xl fz-font-semibold">Workshop schedule</h2></div>
    <div class="fz-toolbar__end">
      <span class="fz-print-only fz-text-muted">Printed copy</span>
      <button type="button" class="fz-btn fz-print-hidden" onclick="window.print()">Print</button>
    </div>
  </div>
  <p>Thursday, 3:30 to 5pm, in the library.</p>
  <p class="fz-break-before-page">This paragraph starts the second sheet.</p>
</div>
HTML
            ),
        ),
    );

    // ---------------------------------------------------------------------
    $sections[] = array(
        'id' => 'recipes',
        'title' => 'Recipes',
        'intro' => 'Complete examples of the classes at work in the places Formulize runs your code, ready to copy. Change the element handles to your own form\'s.',
        'entries' => array(
            array(
                'id' => 'recipe-list-cards',
                'name' => 'A list screen as cards',
                'summary' => 'Show a list of entries as cards in columns instead of a table, each card opening its entry. On the list screen\'s Templates tab, replace the open list, list item and close list templates.',
                'notes' => array(
                    '`viewEntryLink()` makes the link that opens the entry; it has no class of its own, so put `fz-card__link` on the element around it. With `fz-card--interactive`, the whole card then opens the entry.',
                    '`display()` gives the value of a field in the entry. Pass it through `htmlspecialchars()` before printing it, so a value that contains HTML shows as text.',
                    '`fz-p-4` keeps the cards off the edges of the list area. Some themes, such as Anari, already pad it, and there you can leave it out.',
                    'Use `fz-card-list` instead of `fz-grid-list` for cards one below the other.',
                    'To colour the badges by status, see the next recipe.',
                ),
                'example' => <<<'HTML'
<ul class="fz-grid-list fz-grid-list--max-3">
  <li class="fz-card fz-card--interactive">
    <h3 class="fz-card__title fz-card__link"><a href="#">Amira Haddad</a></h3>
    <p class="fz-card__subtitle">Riverside Public School</p>
    <div class="fz-cluster"><span class="fz-badge">Approved</span></div>
  </li>
  <li class="fz-card fz-card--interactive">
    <h3 class="fz-card__title fz-card__link"><a href="#">Liam Chen</a></h3>
    <p class="fz-card__subtitle">Lakeview Middle School</p>
    <div class="fz-cluster"><span class="fz-badge">Under review</span></div>
  </li>
  <li class="fz-card fz-card--interactive">
    <h3 class="fz-card__title fz-card__link"><a href="#">Sofia Rossi</a></h3>
    <p class="fz-card__subtitle">Hillcrest Academy</p>
    <div class="fz-cluster"><span class="fz-badge">Submitted</span></div>
  </li>
</ul>
HTML
                ,
                'code' => array(
                    array(
                        'label' => 'Open list template',
                        'code' => <<<'CODE'
<?php
print "<ul class='fz-grid-list fz-grid-list--max-3 fz-p-4'>";
CODE
                    ),
                    array(
                        'label' => 'List item template',
                        'code' => <<<'CODE'
<?php
$student = htmlspecialchars(display($entry, 'applications_student'));
$school = htmlspecialchars(display($entry, 'applications_school'));
$status = htmlspecialchars(display($entry, 'applications_status'));
print "
<li class='fz-card fz-card--interactive'>
  <h3 class='fz-card__title fz-card__link'>" . viewEntryLink($student) . "</h3>
  <p class='fz-card__subtitle'>$school</p>
  <div class='fz-cluster'><span class='fz-badge'>$status</span></div>
</li>";
CODE
                    ),
                    array(
                        'label' => 'Close list template',
                        'code' => <<<'CODE'
<?php
print "</ul>";
CODE
                    ),
                ),
            ),
            array(
                'id' => 'recipe-derived-badge',
                'name' => 'A status as a badge',
                'summary' => 'A derived value that shows a status as a coloured badge, in lists and wherever else the value appears.',
                'notes' => array(
                    'Choose the tone from the value, and keep the word: the colour adds to the word, it doesn\'t replace it.',
                    'Formulize filters the HTML in a derived value, to keep scripts out of the page. Classes are kept, so the badge comes through.',
                ),
                'example' => <<<'HTML'
<div class="fz-cluster">
  <span class="fz-badge fz-badge--info">Submitted</span>
  <span class="fz-badge fz-badge--warning">Under review</span>
  <span class="fz-badge fz-badge--success">Approved</span>
  <span class="fz-badge fz-badge--danger">Rejected</span>
</div>
HTML
                ,
                'code' => array(
                    array(
                        'label' => 'Derived value',
                        'code' => <<<'CODE'
<?php
$tones = array(
    'Submitted' => 'info',
    'Under review' => 'warning',
    'Approved' => 'success',
    'Rejected' => 'danger',
);
$tone = isset($tones[$applications_status]) ? ' fz-badge--' . $tones[$applications_status] : '';
$value = "<span class='fz-badge$tone'>" . htmlspecialchars($applications_status) . "</span>";
CODE
                    ),
                ),
            ),
            array(
                'id' => 'recipe-form-intro',
                'name' => 'An introduction to a form',
                'summary' => 'Instructions at the top of a form, set apart from the fields. Put the HTML in a Full Width Content element, under Text for display.',
                'notes' => array(
                    'For instructions above a whole screen, of any type, put the same HTML in the screen\'s introductory text, on its Appearance tab, edited as code. Nothing has to be added to the form, and a list, a map or a calendar can have one too.',
                ),
                'example' => <<<'HTML'
<div class="fz-callout">
  <p class="fz-callout__title">Before you start</p>
  <p>Have your student number and your school's address ready. The form takes about ten minutes, and you can save it and come back.</p>
</div>
HTML
            ),
            array(
                'id' => 'recipe-dashboard',
                'name' => 'A dashboard',
                'summary' => 'A template screen that sums up a form\'s entries, with a count for each status in a row of cards. The template screen\'s code gathers the numbers; its template lays them out.',
                'notes' => array(
                    'In the template, `<{$name}>` prints a variable the code set. The values are prepared in the code, escaped, so the template only arranges them.',
                    'The theme puts the usual space around the edges of the page, and keeps the page to the site\'s page width, so the template needs neither: it starts at the edge of what it is given, and lines up with the list and form screens beside it. No `fz-container` is needed.',
                ),
                'example' => <<<'HTML'
<div class="fz-stack fz-gap-6">
  <div class="fz-toolbar">
    <div class="fz-toolbar__start"><h2 class="fz-text-xl fz-font-semibold">Applications</h2></div>
  </div>
  <div class="fz-auto-grid fz-auto-grid--max-4">
    <div class="fz-card"><p class="fz-text-sm fz-text-muted">Submitted</p><p class="fz-text-3xl fz-font-semibold fz-tabular-nums">48</p></div>
    <div class="fz-card"><p class="fz-text-sm fz-text-muted">Under review</p><p class="fz-text-3xl fz-font-semibold fz-tabular-nums">12</p></div>
    <div class="fz-card"><p class="fz-text-sm fz-text-muted">Approved</p><p class="fz-text-3xl fz-font-semibold fz-tabular-nums">31</p></div>
    <div class="fz-card"><p class="fz-text-sm fz-text-muted">Rejected</p><p class="fz-text-3xl fz-font-semibold fz-tabular-nums">5</p></div>
  </div>
</div>
HTML
                ,
                'code' => array(
                    array(
                        'label' => 'Template screen code',
                        'code' => <<<'CODE'
<?php
$counts = array('Submitted' => 0, 'Under review' => 0, 'Approved' => 0, 'Rejected' => 0);
foreach (gatherDataset(12) as $application) {
    $status = display($application, 'applications_status');
    if (isset($counts[$status])) {
        $counts[$status]++;
    }
}
$cards = '';
foreach ($counts as $status => $count) {
    $cards .= "<div class='fz-card'><p class='fz-text-sm fz-text-muted'>" . htmlspecialchars($status) . "</p>"
        . "<p class='fz-text-3xl fz-font-semibold fz-tabular-nums'>$count</p></div>";
}
CODE
                    ),
                    array(
                        'label' => 'Template screen template',
                        'code' => <<<'CODE'
<div class="fz-stack fz-gap-6">
  <div class="fz-toolbar">
    <div class="fz-toolbar__start"><h2 class="fz-text-xl fz-font-semibold">Applications</h2></div>
  </div>
  <div class="fz-auto-grid fz-auto-grid--max-4"><{$cards}></div>
</div>
CODE
                    ),
                ),
            ),
        ),
    );

    // ---------------------------------------------------------------------
    $sections[] = array(
        'id' => 'themes',
        'title' => 'For theme authors',
        'intro' => 'How a theme works with Formulize UI: giving the tokens its values, loading the stylesheet, keeping its own rules from getting in the way of the classes, and framing the page that everything is on.',
        'entries' => array(
            array(
                'id' => 'theme-tokens',
                'name' => 'Giving the tokens values',
                'summary' => 'Formulize UI sets a neutral default for every token. A theme gives them its own values in a `:root` rule, and the colours and font set on the Appearance page then override the theme\'s.',
                'notes' => array(
                    'Set the tokens, rather than restyling the classes: every class is built on them, so the theme\'s look reaches all of them at once, and the Appearance page keeps working.',
                    'The sizes are in rem, so the browser\'s font size scales them. Keep a theme\'s own sizes in rem too.',
                ),
                'code' => array(
                    array(
                        'label' => 'In the theme\'s stylesheet',
                        'code' => <<<'CODE'
:root {
  --fz-color-accent: #0f5e9c;
  --fz-color-accent-hover: #0b4a7a;
  --fz-color-accent-soft: #e7f0f8;
  --fz-font-sans: "Source Sans 3", system-ui, sans-serif;
  --fz-radius-lg: 0.25rem;
}
CODE
                    ),
                ),
            ),
            array(
                'id' => 'theme-loading',
                'name' => 'Loading the stylesheet',
                'summary' => 'Formulize adds `formulize-ui.css` to its own pages, with its small script, `formulize-ui.js`. A theme adds them to every other page by calling `formulize_uiStylesheetLink()` in its `theme.html`, before the theme\'s own stylesheet.',
                'notes' => array(
                    'The function leaves out whatever the page already has, so nothing is loaded twice.',
                    'The script is for browsers that can\'t yet do everything popovers, menus and dialogs need on their own: in them, it opens dialogs from buttons with `commandfor`, and places popovers beside their buttons. In browsers that can, it does nothing.',
                    'The order matters: `formulize-ui.css` first, then Formulize\'s own stylesheet, then the theme\'s. Where a theme rule and a class have the same weight, the theme wins.',
                ),
                'code' => array(
                    array(
                        'label' => 'In theme.html, in the head',
                        'code' => <<<'CODE'
<{php}>
require_once XOOPS_ROOT_PATH . '/modules/formulize/include/functions.php';
echo formulize_uiStylesheetLink();
<{/php}>
<link rel="stylesheet" type="text/css" media="all" href="<{$icms_imageurl}>css/style.css" />
CODE
                    ),
                ),
            ),
            array(
                'id' => 'theme-weight',
                'name' => 'Keeping theme rules out of the way',
                'summary' => 'Every public class is a single class selector, with no `!important`, so a utility or a modifier can always adjust it. A theme keeps that working by not outweighing the classes.',
                'notes' => array(
                    'Give the theme\'s own classes the theme\'s prefix, such as `lyris-`, never `fz-`.',
                    'When styling Formulize\'s own markup, wrap the selector in `:where()`, which gives it no weight, so a class added to that markup still wins.',
                    'A rule that styles every element of a kind, such as every `button` or every checkbox, would also restyle the Formulize UI components. Add `:where(:not([class*="fz-"]))` to it: it skips any element with a Formulize UI class, and adds no weight, so the rule otherwise works as before.',
                ),
                'code' => array(
                    array(
                        'label' => 'In the theme\'s stylesheet',
                        'code' => <<<'CODE'
/* Formulize's own markup: no weight, so classes added to it still win */
:where(#formulize-list-of-entries) td {
  padding: 0.5rem 0.75rem;
}

/* Every button, except the Formulize UI ones */
button:where(:not([class*="fz-"])),
input[type="submit"]:where(:not([class*="fz-"])) {
  min-width: 8rem;
  border-radius: 0;
}
CODE
                    ),
                ),
            ),
            array(
                'id' => 'theme-frame',
                'name' => 'Framing the page',
                'summary' => 'The space at the edges of a page, and how wide a page can get, are the theme\'s to supply, in one place, for every page. No type of screen brings its own, and what people write for a screen starts at the edge of what the theme gives it.',
                'notes' => array(
                    'Put one wrapper around all of a page\'s content in `theme.html`, and give it `padding: var(--fz-page-padding)`, the Appearance page\'s Page padding. Every type of screen then has the same space, including the types added later, and a screen inside another is not inset twice.',
                    'To offer the Page width setting, keep the same wrapper to `--formulize-content-max-width`. A screen set to the full width has that property at `100%` on its own page.',
                    'Make the wrapper its own element, inside the part of the page that scrolls, and leave the scrolling part without padding.',
                    'Don\'t put the page\'s space on the parts of a screen, in screen templates: a screen drawn with other templates would have none.',
                    'On a phone the space can be smaller, and a screen made of bars and cards can run to the edges of the screen, as long as nothing in it touches them.',
                    'The whole of this, with what Lyris does, is in What Formulize expects from a theme, in the documentation.',
                ),
                'code' => array(
                    array(
                        'label' => 'In theme.html',
                        'code' => <<<'CODE'
<main class="mytheme-content">
  <div class="mytheme-page">
    <{$icms_contents}>
  </div>
</main>
CODE
                    ),
                    array(
                        'label' => 'In the theme\'s stylesheet',
                        'code' => <<<'CODE'
.mytheme-page {
  box-sizing: border-box;
  max-width: var(--formulize-content-max-width);
  margin-inline: auto;
  padding: var(--fz-page-padding);
}
CODE
                    ),
                ),
            ),
            array(
                'id' => 'theme-content',
                'name' => 'Marking the content area',
                'summary' => 'A theme puts `fz-content` on the element around a page\'s contents, inside its own header, menus and footer. Text there then follows the look\'s written-content tokens, which the Appearance page\'s advanced editor sets on its Text page: its running text, and its headings, links, lists, block quotes and separator lines.',
                'classes' => array(
                    'fz-content' => 'On the element around a page\'s contents, such as the one around `<{$icms_contents}>`.',
                ),
                'notes' => array(
                    'Running text takes its size, line height, font and colour from it, as anything inside does that has none of its own.',
                    'The headings, links, lists, block quotes and separator lines it styles are those with no class of their own. One with a class is part of a component, which has its own styles, so the components are left alone.',
                    'The rules have the weight of an element selector, so a theme\'s own rule with a class still wins.',
                    'Text in `fz-prose` follows the same tokens, with or without `fz-content` around it.',
                    'Without it, a theme\'s text looks as the theme styles it, and the Text page\'s settings don\'t reach it.',
                ),
                'code' => array(
                    array(
                        'label' => 'In theme.html',
                        'code' => <<<'CODE'
<main class="my-theme-main">
  <div class="my-theme-page fz-content">
    <{$icms_contents}>
  </div>
</main>
CODE
                    ),
                ),
            ),
            array(
                'id' => 'theme-print',
                'name' => 'Printing',
                'summary' => 'A page can be made for printing with the Print classes, which decide what of the page\'s own content is on paper. The theme does the rest: on paper it leaves out its own header and menus, and lets the content run on over as many sheets as it needs.',
                'notes' => array(
                    'In an `@media print` rule, hide the parts of the theme that are for getting around the site: the header, the menus, the footer.',
                    'Anything the theme makes scroll on screen stops at its own bottom edge on paper. Give it `height: auto` and `overflow: visible` there, so it is as tall as what is in it.',
                    'Take the space at the edges of the page off as well: the sheet\'s own margin does that on paper.',
                    'These rules have to win over the theme\'s own layout whatever it is, so `!important` is at home in them.',
                ),
                'code' => array(
                    array(
                        'label' => 'In the theme\'s stylesheet',
                        'code' => <<<'CODE'
@media print {
  .mytheme-header,
  .mytheme-menu,
  .mytheme-footer {
    display: none !important;
  }
  .mytheme-content {
    height: auto !important;
    overflow: visible !important;
    padding: 0 !important;
  }
}
CODE
                    ),
                ),
            ),
        ),
    );

    return array(
        'version' => FORMULIZE_UI_VERSION,
        'title' => 'Formulize UI',
        'summary' => 'The CSS classes and tokens for any HTML you write for Formulize: derived values, Full Width Content and Captioned Content elements, screen templates and themes. Read it before writing HTML or CSS, and use only the classes it lists.',
        'sections' => $sections,
    );
}

/**
 * Every class and token the catalog documents, expanded.
 *
 * @param array $catalog from formulize_uiCatalog()
 * @return array with 'classes' and 'tokens', each a sorted list of names
 */
function formulize_uiCatalogNames($catalog) {
    $classes = array();
    $tokens = array();
    foreach ($catalog['sections'] as $section) {
        foreach ($section['entries'] as $entry) {
            foreach (array_keys(isset($entry['classes']) ? $entry['classes'] : array()) as $pattern) {
                foreach (formulize_uiExpandPattern($pattern) as $name) {
                    $classes[$name] = true;
                }
            }
            foreach (array_keys(isset($entry['tokens']) ? $entry['tokens'] : array()) as $pattern) {
                foreach (formulize_uiExpandPattern($pattern) as $name) {
                    $tokens[$name] = true;
                }
            }
        }
    }
    $classes = array_keys($classes);
    $tokens = array_keys($tokens);
    sort($classes);
    sort($tokens);
    return array('classes' => $classes, 'tokens' => $tokens);
}

/**
 * Every public class and token that formulize-ui.css defines.
 *
 * @param string $css the stylesheet's contents
 * @return array with 'classes' and 'tokens', each a sorted list of names
 */
function formulize_uiStylesheetNames($css) {
    $css = preg_replace('/\/\*.*?\*\//s', '', $css);
    preg_match_all('/\.(fz-[a-z0-9-]+(?:__[a-z0-9-]+)?)/', $css, $classMatches);
    preg_match_all('/(--fz-[a-z0-9-]+)\s*:/', $css, $tokenMatches);
    $classes = array_values(array_unique($classMatches[1]));
    $tokens = array_values(array_unique($tokenMatches[1]));
    sort($classes);
    sort($tokens);
    return array('classes' => $classes, 'tokens' => $tokens);
}

/**
 * Every example and piece of code in the catalog, as text.
 *
 * @param array $catalog from formulize_uiCatalog()
 * @return array of arrays with 'where' (the entry's name) and 'text'
 */
function formulize_uiCatalogSamples($catalog) {
    $samples = array();
    foreach ($catalog['sections'] as $section) {
        foreach ($section['entries'] as $entry) {
            if (!empty($entry['example'])) {
                $samples[] = array('where' => $entry['name'], 'text' => $entry['example']);
            }
            foreach (isset($entry['code']) ? $entry['code'] : array() as $code) {
                $samples[] = array('where' => $entry['name'] . ', ' . $code['label'], 'text' => $code['code']);
            }
        }
    }
    return $samples;
}

/**
 * Compare the catalog with formulize-ui.css: the classes and tokens it documents,
 * and the ones its examples and code use.
 *
 * @param array $catalog from formulize_uiCatalog()
 * @param string $css the stylesheet's contents
 * @return array of problems, as sentences; empty when the two agree
 */
function formulize_uiCheckCatalog($catalog, $css) {
    $documented = formulize_uiCatalogNames($catalog);
    $defined = formulize_uiStylesheetNames($css);
    $problems = array();
    foreach (array('classes' => 'class', 'tokens' => 'token') as $kind => $noun) {
        foreach (array_diff($defined[$kind], $documented[$kind]) as $name) {
            $problems[] = "The $noun $name is in formulize-ui.css but not in the catalog.";
        }
        foreach (array_diff($documented[$kind], $defined[$kind]) as $name) {
            $problems[] = "The $noun $name is in the catalog but not in formulize-ui.css.";
        }
    }
    // An example's height is rem, and only for an entry with an example to show.
    foreach ($catalog['sections'] as $section) {
        foreach ($section['entries'] as $entry) {
            if (!isset($entry['example_height'])) {
                continue;
            }
            if (!preg_match('/^\d+(\.\d+)?rem$/', (string) $entry['example_height'])) {
                $problems[] = "The example height of $entry[name], " . var_export($entry['example_height'], true) . ", is not a number of rem, such as '16rem'.";
            }
            if (empty($entry['example'])) {
                $problems[] = "$entry[name] has an example height, but no example.";
            }
        }
    }
    // A class name is fz- not preceded by a dash or a word character (which would
    // make it part of a token or another name), followed by at least one letter or
    // number, so a partial name such as the fz- in [class*="fz-"] is not counted.
    foreach (formulize_uiCatalogSamples($catalog) as $sample) {
        preg_match_all('/(?<![\w-])fz-[a-z0-9]+(?:(?:-|--|__)[a-z0-9]+)*/', $sample['text'], $classMatches);
        preg_match_all('/--fz-[a-z0-9]+(?:-[a-z0-9]+)*/', $sample['text'], $tokenMatches);
        foreach (array_unique($classMatches[0]) as $name) {
            if (!in_array($name, $documented['classes'])) {
                $problems[] = "The example in $sample[where] uses the class $name, which is not in the catalog.";
            }
        }
        foreach (array_unique($tokenMatches[0]) as $name) {
            if (!in_array($name, $documented['tokens'])) {
                $problems[] = "The example in $sample[where] uses the token $name, which is not in the catalog.";
            }
        }
    }
    return $problems;
}

/**
 * The catalog as one Markdown document, for AI tools: everything the style guide
 * and the documentation site show, with the examples as code. The MCP server's
 * get_documentation tool serves it as the formulize_ui topic.
 *
 * @param array $catalog from formulize_uiCatalog()
 * @return string Markdown
 */
function formulize_uiAiReference($catalog) {
    $lines = array();
    $lines[] = "# $catalog[title] reference (version $catalog[version])";
    $lines[] = '';
    $lines[] = $catalog['summary'] . ' Every public class and token is listed here: a class that is not listed does not exist, and a Tailwind CSS class without the fz- prefix does nothing.';
    foreach ($catalog['sections'] as $section) {
        $lines[] = '';
        $lines[] = "## $section[title]";
        if (!empty($section['intro'])) {
            $lines[] = '';
            $lines[] = $section['intro'];
        }
        foreach ($section['entries'] as $entry) {
            $lines[] = '';
            $lines[] = "### $entry[name]";
            $lines[] = '';
            $lines[] = $entry['summary'];
            foreach (array('classes' => 'Classes', 'tokens' => 'Tokens') as $kind => $heading) {
                if (empty($entry[$kind])) {
                    continue;
                }
                $lines[] = '';
                $lines[] = "$heading:";
                foreach ($entry[$kind] as $name => $description) {
                    $lines[] = "- `$name`: $description";
                }
            }
            if (!empty($entry['notes'])) {
                $lines[] = '';
                foreach ($entry['notes'] as $note) {
                    $lines[] = "- $note";
                }
            }
            // a recipe's example is its result; its code is what to write
            if (!empty($entry['example']) AND empty($entry['code'])) {
                $lines[] = '';
                $lines[] = 'Example:';
                $lines[] = '';
                $lines[] = formulize_uiMarkdownCode($entry['example']);
            }
            foreach (isset($entry['code']) ? $entry['code'] : array() as $code) {
                $lines[] = '';
                $lines[] = "$code[label]:";
                $lines[] = '';
                $lines[] = formulize_uiMarkdownCode($code['code']);
            }
        }
    }
    return implode("\n", $lines) . "\n";
}

/**
 * A fenced Markdown code block, marked with its language.
 *
 * @param string $code HTML, PHP (starting with a <?php tag) or CSS
 * @return string Markdown
 */
function formulize_uiMarkdownCode($code) {
    $code = rtrim($code);
    if (substr($code, 0, 5) == '<?php') {
        $language = 'php';
    } elseif (substr(ltrim($code), 0, 1) == '<') {
        $language = 'html';
    } else {
        $language = 'css';
    }
    return "```$language\n$code\n```";
}

// Run from the command line:
//   php modules/formulize/include/ui_catalog.php --check     checks the catalog, and appearance_tokens.json, against formulize-ui.css
//   php modules/formulize/include/ui_catalog.php --json      prints the catalog, for the documentation site
//   php modules/formulize/include/ui_catalog.php --markdown  prints the reference for AI tools
if (PHP_SAPI === 'cli' AND isset($argv[0]) AND realpath($argv[0]) === __FILE__) {
    if (in_array('--check', $argv)) {
        $css = file_get_contents(dirname(__DIR__) . '/templates/css/formulize-ui.css');
        $problems = array_merge(formulize_uiCheckCatalog(formulize_uiCatalog(), $css), formulize_appearanceCheckTokenMap(formulize_appearanceTokenMap(), $css));
        foreach (glob(dirname(dirname(dirname(__DIR__))) . '/themes/*/appearance_preview', GLOB_ONLYDIR) as $previewDir) {
            $problems = array_merge($problems, formulize_appearanceCheckPreviewSamples(formulize_appearanceTokenMap(), $previewDir, basename(dirname($previewDir))));
        }
        foreach ($problems as $problem) {
            fwrite(STDERR, $problem . "\n");
        }
        if ($problems) {
            exit(1);
        }
        $names = formulize_uiCatalogNames(formulize_uiCatalog());
        echo 'The catalog documents all ' . count($names['classes']) . ' classes and ' . count($names['tokens']) . " tokens in formulize-ui.css.\n";
        exit(0);
    }
    if (in_array('--markdown', $argv)) {
        echo formulize_uiAiReference(formulize_uiCatalog());
        exit(0);
    }
    if (in_array('--json', $argv)) {
        echo json_encode(formulize_uiCatalog(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        exit(0);
    }
    fwrite(STDERR, "Usage: php modules/formulize/include/ui_catalog.php --check | --json | --markdown\n");
    exit(2);
}
