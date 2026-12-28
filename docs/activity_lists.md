---
layout: default
title: Activity lists
permalink: documentation/activity_lists/
---

# Activity lists

An activity list shows people the entries that matter to them, as soon as they log in. It can show what's changed recently in a form, or what's waiting for someone, such as the timesheets they need to approve.

Each list is a card on the All Applications page, above the applications. You can also [put a list in a template screen](#putting-a-list-in-a-template-screen).

![An activity list has a title, the entries with the most recent first, and a View all link](../../images/activity-lists.png)

## Adding an activity list

1. On the admin side, open the form and go to its **Activity Lists** tab.
2. Click **Add an activity list**.
3. Give it a title, and tick the groups that should see it. **No one sees the list until you choose a group.**
4. Choose which entries are in it, and which elements are shown.
5. Save your changes.

A form can have several lists. Drag them by their headings to put them in order, then save your changes. On the All Applications page, each form's lists are shown in this order, and the forms come in the order they're in the menu.

### The icon

Each card has an icon beside its title. It's a clock unless you choose something else under **Icon**:

- **An emoji.** Type or paste one into the box. To type one, press Control, Command and Space on a Mac, or the Windows key and full stop on Windows. The box takes only emoji, so anything else, such as words, leaves the clock.
- **A Font Awesome icon.** Search for one, such as "check" or "calendar", and click it. These are the free [Font Awesome](https://fontawesome.com/search?ic=free) icons.

If the Font Awesome icons don't appear, the computer can't reach Font Awesome's website, use.fontawesome.com, where they come from. People whose computers can't reach it won't see the icon on the card either.

### Which entries are in the list

- **New**, **updated** and **deleted** entries. Deleted entries are only available when the form's revision history is on, which is on its Settings tab. Only entries deleted from then on can be shown. While revision history is on, Formulize keeps the last contents of entries that are deleted.
- **Whose entries.** Everything the person can see in the form, only their groups' entries, or only their own.
- **Let people choose whose entries the list shows.** The list then has a menu in its corner, with Mine, My groups' and Everyone's. It starts on the choice above, and each person's choice is kept for them. It only offers what the form's permissions let the person see, so someone who can only see their own entries doesn't get the menu.
- **Only entries the user hasn't seen.** This is on to start with, so entries leave the list once they've been opened. Turn it off for a list that should show everything, such as what's waiting for approval.
- **Count all entries before this date as seen.** A new list starts with the moment it was made, so people only see what happens after that, including people who join the list's groups later. Choose another date, and a time if you like, to count everything before it as seen. With no time, it's the start of the day. Click **Clear** for no date, and then every entry already in the form shows as unseen to everyone until they open it. Clear it for a list of things to do, if the older entries are work that's still waiting.
- **Conditions.** For example, Status = Approved. Use `{USER}` for the person who's looking at the list, so Supervisor = {USER} gives each supervisor a list of their own.
- **How far back to go.** Leave the number of days blank for a list of things to do, so nothing drops off it before it's done.

### Which elements are shown

Tick the elements to show under each entry's name, in one of two columns:

- **Show element name and value** is for a value that needs explaining, such as a date. People see "Due date: 2026-03-05".
- **Show element value alone** is for a value that says enough by itself, such as a status.

People never see entries, or parts of entries, that they don't have permission to see in the form.

## What people see

Each entry has its name, whether it's new, updated or deleted, who did that, and when. Clicking the name opens the entry. **View all** opens a list screen.

Most lists show only what the person hasn't seen yet. Opening an entry takes it off the list, and it comes back if someone else changes it. **Mark all as seen** clears the whole list. People's own changes never show up as unseen.

A list that shows everything marks the entries they haven't seen with a dot instead.

## Example: a list of what to approve

For a Timesheets form with Supervisor and Status elements:

- **Groups:** Managers
- **Conditions:** Status = Pending, and Supervisor = {USER}
- **Only show entries the user has not yet seen:** off, so a timesheet stays until it's approved, even after the manager has looked at it
- **Elements:** Employee, in the **Show element name and value** column
- **Days:** blank
- **"View all" goes to:** a list screen that has the same conditions

Each manager sees the timesheets waiting for them, with the number of them at the top. A timesheet leaves the list when it's approved.

## Example: announcements

Make a form with a title, the text of the announcement, and a category. Then add an activity list to it:

- **Groups:** Registered Users
- **Entries:** new
- **Elements:** the text and the category, both in the **Show element value alone** column

On the form's Permissions tab, everyone who should read the announcements needs to be able to see the form, and to see entries made by all groups.

## Sending people to the All Applications page

The **Home** link at the top of the menu goes to the All Applications page, unless [it's been changed](../menu/#the-home-link). While it does, or while it's hidden, that's also where people start when they log in, if their groups have no start page.

To have a group start on All Applications:

- If the Home link goes to All Applications, or is hidden, take the group off any link that's its start page.
- If the Home link goes somewhere else, add a link to the menu that goes to the URL `/modules/formulize/application.php?id=all`, and make it the start page for the group.

Someone in several groups with start pages starts on the one highest in the menu. So if the group's members are in other groups with start pages, add the link as well, and put it above those. See [The menu](../menu/).

## Using an AI assistant

An AI assistant connected to Formulize can read a form's activity lists, and a webmaster's assistant can make and change them. Ask it for a list in the same words you'd use here, such as "make a list of the expenses waiting for each approver". See [AI and Formulize](/ai/).

## Putting a list in a template screen

The list's settings show what to use, with the list's own handle. The handle is made from the title, and you can change it. In the screen's **Custom code** section:

~~~php
$activityList_timesheets_to_approve = formulize_activityList('timesheets_to_approve');
~~~

Then in the **Template** section, where you want the list to appear:

~~~html
<{$activityList_timesheets_to_approve}>
~~~

The name after the `$` has to be the same in both places. If you put several lists in one screen, give each one its own name, as the examples in their settings do.

If the list should only be in your template screen, turn off **Show this list on the All Applications page**. See [formulize_activityList](../functions/formulize_activityList/).

## Putting several lists together

A template screen can show several lists as one card, with their entries mixed together, most recent first. Each line says which list it's from. For example, to show what's new in timesheets, expense claims and staff documents:

~~~php
$whatsNew = formulize_combinedActivityList(array('new_timesheets', 'expense_claims', 'staff_documents'), "What's new", 8);
~~~

~~~html
<{$whatsNew}>
~~~

Set up each list as usual, on its own form. Its settings decide what it adds to the card, so give each one a small number of entries, such as 2, if one form shouldn't be able to fill the card. Turn off **Show this list on the All Applications page** for the ones that are only there to be put together.

People see the entries of the lists that are for them. **Mark all as seen** on the card marks each of its lists as seen.

The card has the menu for choosing whose entries it shows when every one of its lists lets people choose, and the person has the same choices in each form. A choice there is made for each list, so the lists show the same choice where they appear on their own too. Otherwise each list shows the entries it's set up to show. See [formulize_combinedActivityList](../functions/formulize_combinedActivityList/).

## If a list isn't showing

- **Someone doesn't see the list.** Check that one of their groups is ticked, and that the group can view the form. This applies to webmasters too.
- **The list is empty.** The person may have seen everything in it. If it should show entries they've already opened, turn off **Only show entries the user has not yet seen**. Otherwise, check that the person can see the entries in the form's own list, and that the entries meet the conditions.
- **New entries say Updated when no one has touched them.** The form has a procedure that changes entries after they're saved. Use a higher number in **Treat multiple changes to an entry as a single change if they happen within this many seconds of each other**.
- **The list has gone from a template screen.** If someone changed the list's handle, change it in the screen's code too.
- **An entry is called Entry 123.** The form has no principal identifier, or the person can't see it. Choose one on the form's Settings tab.
