---
layout: default
title: formulize_combinedActivityList
permalink: documentation/functions/formulize_combinedActivityList/
---

# <span class="sig-name">formulize_combinedActivityList</span>( <span class="sig-arg"><span class="sig-type">array</span> $listHandlesOrIds</span>, <span class="sig-arg"><span class="sig-type">string</span> $title</span>, <span class="sig-arg"><span class="sig-type">int</span> $limit = 0</span>, <span class="sig-arg"><span class="sig-type">string</span> $icon = ''</span> )

## Location

/modules/formulize/include/functions/activity_lists.php

## Description

Draws several [activity lists](../../activity_lists/) as one card, with their entries mixed together, most recent first. Each line says which list it's from. Use it in a template screen, or anywhere else that outputs HTML, to show what's new across several forms in one place.

Each list's own settings decide what it adds to the card: its groups, conditions, whose entries, number of entries, and whether it shows only what the user hasn't seen. So a list's number of entries is the most it can add. Set it low, such as 2, to stop one busy form from filling the card.

The user only gets the entries of the lists that are given to one of their groups, on forms they can view. If an entry is in two of the lists, it's shown once.

**Mark all as seen** marks each of the lists as seen, so they're cleared wherever else they're shown too. The number of unseen entries on the card is a guide: when two of the lists are of the same form, it counts the one with more.

The card has no **View all** button and no total, because the entries come from several lists. Each line goes to its own entry.

If every one of the lists has **Let people choose whose entries the list shows** turned on, and the user has the same choices in each form, the card has the menu for choosing. A choice there is made for each of the lists. Otherwise each list shows the entries it's set up to show.

## Parameters

__$listHandlesOrIds__ - The handles of the activity lists, or their ids. Each list's settings, on its form's Activity Lists tab, show its handle.

__$title__ - The card's title.

__$limit__ - Optional. The most entries to show. If it's 0, the card shows as many as the longest of the lists does.

__$icon__ - Optional. The card's icon. Use `emoji:` and an emoji, such as `emoji:📌`, or `fa:` and the style and name of a [Font Awesome](https://fontawesome.com/search?ic=free) icon, such as `fa:solid:star`. The styles are `solid`, `regular` and `brands`. With no icon, or one that can't be used, the card has the clock.

## Return Values

Returns the HTML of the card. Returns an empty string if the user gets none of the lists. A handle or id with no list is skipped.

To draw one list by itself, use [formulize_activityList](../formulize_activityList/).

## Example

~~~php
// In a template screen's code: the latest timesheets, expense claims and documents, together
$whatsNew = formulize_combinedActivityList(array('new_timesheets', 'expense_claims', 'staff_documents'), "What's new", 8, 'fa:solid:bell');
~~~

~~~html
<!-- In the screen's template -->
<{$whatsNew}>
~~~
