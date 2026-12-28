---
layout: default
title: formulize_activityLists
permalink: documentation/functions/formulize_activityLists/
---

# <span class="sig-name">formulize_activityLists</span>( )

## Location

/modules/formulize/include/functions/activity_lists.php

## Description

Draws all the [activity lists](../../activity_lists/) that the current user gets on the All Applications page, as cards in one grid. It's the same grid that's at the top of that page. Use it in a template screen, or anywhere else that outputs HTML, to show someone all their lists without naming each one.

The lists come in the same order as on the All Applications page. They follow the order of their forms in the menu, and then their order on each form's Activity Lists tab. Lists of forms that aren't in the menu come last.

The user only gets the lists that are given to one of their groups, on forms they can view, and only the entries they have permission to see. Lists with **Show this list on the All Applications page** turned off aren't included. To show one of those, use [formulize_activityList](../formulize_activityList/).

## Parameters

None.

## Return Values

Returns the HTML of the grid of lists. Returns an empty string if the user gets no lists.

## Example

~~~php
// In a template screen's code
$myLists = formulize_activityLists();
~~~

~~~html
<!-- In the screen's template -->
<{if $myLists}>
  <h2>What's new</h2>
  <{$myLists}>
<{/if}>
~~~
