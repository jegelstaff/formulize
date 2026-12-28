---
layout: default
title: formulize_activityList
permalink: documentation/functions/formulize_activityList/
---

# <span class="sig-name">formulize_activityList</span>( <span class="sig-arg"><span class="sig-type">(string | int)</span> $listHandleOrId</span> )

## Location

/modules/formulize/include/functions/activity_lists.php

## Description

Draws an [activity list](../../activity_lists/), as a card. Use it in a template screen, or anywhere else that outputs HTML. It shows the current user only the entries they have permission to see.

## Parameters

__$listHandleOrId__ - The handle of the activity list, or its id. The list's settings, on the form's Activity Lists tab, show the line of code to use, with the handle in it.

## Return Values

Returns the HTML of the list. Returns an empty string if there is no list with that handle or id, if none of the user's groups are given the list, or if the user can't view the form.

To get all the lists that the user has on the All Applications page, in one grid, use [formulize_activityLists](../formulize_activityLists/).

To put several lists together in one card, use [formulize_combinedActivityList](../formulize_combinedActivityList/).

## Example

~~~php
// In a template screen's code, make two lists for the template to show
$expenses = formulize_activityList('recent_expenses');
$toApprove = formulize_activityList('expenses_to_approve');
~~~

~~~html
<!-- In the screen's template, put them side by side -->
<div class="fz-auto-grid fz-auto-grid--wide">
  <{$expenses}>
  <{$toApprove}>
</div>
~~~
