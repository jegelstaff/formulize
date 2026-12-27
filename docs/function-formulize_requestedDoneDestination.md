---
layout: default
permalink: documentation/functions/formulize_requestedDoneDestination/
title: formulize_requestedDoneDestination
---

# <span class="sig-name">formulize_requestedDoneDestination</span>( )

## Location

/modules/formulize/include/functions/alternate_urls.php

## Description

Tells you which page the current address asked to go back to when the person is done. A link names that page with two values in its address:

- `dd` is the id of the screen to go back to
- `dd_ve` is the id of the entry to show in that screen. Leave it out to go back to the screen without an entry, such as a list

So this link opens entry 34 in screen 12, and when the person clicks **Save and Close** or **Close**, they go back to entry 78 in screen 56:

    /modules/formulize/index.php?sid=12&ve=34&dd=56&dd_ve=78

Form screens read `dd` and `dd_ve` themselves, so you only need this function when your own code wants the page too, such as a template screen that offers a link back to the page that opened it.

The function doesn't check that the person can see the screen or the entry. The screen does that when they get there.

## Parameters

None. It reads `dd` and `dd_ve` from the address of the current page.

## Return Values

Returns `false` if the address has no `dd`, or if `dd` isn't the id of a screen that exists. Otherwise returns an array with these keys:

__url__ - the full address of the page, ready to use in a link<br>
__sid__ - the screen's id<br>
__entry__ - the entry's id, or 0 if the address names no entry<br>
__title__ - the screen's title, already escaped for HTML

## Examples

~~~php
// in a template screen's template: offer a way back to the page that sent the person here
if($backTo = formulize_requestedDoneDestination()) {
    print "<a href='".htmlspecialchars($backTo['url'])."'>Back to ".$backTo['title']."</a>";
}
~~~

~~~php
// open an entry in a form screen, and bring the person back to this entry of this
// template screen afterwards
$formScreenId = 12;
$entryToEdit = 34;
$thisScreenId = 56;
$thisEntry = 78;
print "<a href='".XOOPS_URL."/modules/formulize/index.php?sid=$formScreenId&ve=$entryToEdit&dd=$thisScreenId&dd_ve=$thisEntry'>Edit</a>";
~~~
