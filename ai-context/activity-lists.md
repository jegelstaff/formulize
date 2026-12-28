# Activity lists

An activity list shows some of a form's entries as a card, with the most recently changed first. People see their lists above the applications on `application.php?id=all`, and a list can be put in a template screen. A form can have several, each one available to specific groups, so "Recent expenses" and "To approve" can be two lists of the same form. They're set up on the form's Activity Lists tab, and Activity List MCP tools.

Activity Lists are a core part of dashboards, which a user might create based on several Activity Lists. Although related closely to dashboards, the code doesn't call Activity Lists dashboards because conceptually a dashboard is a higher level of UI that is usually composed of multiple other pieces including Activity Lists.

For the docs intended for people who set them up, see [Activity lists](../docs/activity_lists.md).

## The pieces

| Piece | Job |
|---|---|
| `class/activityLists.php` | The list object, and the handler that owns the five tables. The handler also works out what's in a list for the current user, with `getContents()`, and draws it, with `render()` |
| `include/functions/activity_lists.php` | Short functions that call the handler: `formulize_activityList($listHandleOrId)` and, for template screens,  `formulize_combinedActivityList()` and `formulize_activityLists()`, which draws all the lists for the All Applications page, which the code calls the homepage |
| `templates/formulize_activity_list.html` | The card. Everything assigned to it is already safe |
| `include/js/activity-lists.js` | Opens entries in the drawer, and has the lists on the page drawn again after |
| The `activity_list` op of `formulize_xhr_responder.php` | Draws one card again, for the script. A POST marks its lists as seen first, or with a `scope`, stores the person's choice of whose entries |
| `templates/admin/form_activity.html`, `admin/save/form_activity_save.php` | The Activity Lists tab. The save reads the page, and saves each list through `formulizeHandler::upsertActivityList()` in `class/formulize.php`, which checks and saves the settings |
| `get_activity_list_details`, `create_activity_list` and `update_activity_list` in `mcp/tools.php`, and `activity_lists_list()` and `activityListDetails()` in `mcp/resources.php` | The MCP tools. They save through `upsertActivityList()` too, so they can't come to save a list differently from the tab. The details are in exactly the format the other two take |

## Who gets a list, and what's in it

- **A list never shows someone an entry they couldn't see anyway.** The scope comes from `buildScope()`, `gatherDataset()` adds the per-group filters, and columns the person can't see are left out.
- **Webmasters only get the lists given to one of their groups.** It's a match on group ids and not `checkRight()`, which would give them every list on the site. See [webmaster-permission-bypass](webmaster-permission-bypass.md).
- **Entry groups get their lists from their template group,** the same way they get its permissions and menu links, by settings being propagated from the template groups to the related entry groups. See [entries-are-users-and-groups](entries-are-users-and-groups.md#template-groups-in-settings-that-list-groups) and [element-references](element-references.md#settings-that-name-groups).
- **People who aren't logged in get nothing from "their own entries".** They're all user 0, so it would be everyone's. See [anonymous-entry-access](anonymous-entry-access.md).
- **People can choose whose entries a list shows** when its `scope_choice` is on. `getScopesToChooseFrom()` offers their own always, their groups' with `view_groupscope`, and all with `view_globalscope`, the rights `buildScope()` goes by. `getScopeShown()` is what `getContents()` passes to `buildScope()`: their choice, from `formulize_activity_lists_scope_chosen`, or the list's `scope`, narrowed to what they're allowed. The menu needs at least two choices, and a combined card has it only when every list has the same choices. A choice there is stored for each list. Nothing is stored while masquerading, so the choice only lasts for the request then.

## Icons

A list's icon is the clock unless it has an emoji or a Font Awesome icon, stored in `icon` as `emoji:⭐` or `fa:solid:star`. `normalizeIcon()` is the only thing that decides what's allowed, so read it before writing an icon anywhere. Font Awesome comes from its own servers, at the version `formulize_fontAwesomeScriptURL()` names. The picker on the Activity Lists tab loads that version and gets the names of the icons from inside it, through `window.___FONT_AWESOME___`, which isn't a published interface, so check the picker when the version changes. The card writes the short style names, such as `fas fa-star`, which work in versions 5 and 6.

## Several lists in one card

`renderCombined()` puts several lists in one card, for a template screen, through `formulize_combinedActivityList()`. There's no setting for it in the admin UI, and nothing is stored: the lists are named in the screen's code. Each list's `getContents()` is worked out as usual, and its lines are made ready to show with its own form's name, columns and links, by `getLinesToShow()`, which `render()` uses too. Then the lines are sorted together by date, an entry in two lists is kept once, and the card is cut to its limit. So each list's own settings decide what it adds, including `unseen_only`, and its entry limit is the most it can add.

- **Marking the card as seen marks each list,** which clears them wherever else they're shown. A list with `unseen_only` off keeps its lines and loses its dots.
- **The card has no total and no View all,** since there's no one list for them. The unseen count can't be exact when two lists are of the same form, because they can have entries in common beyond the ones shown, so each form counts the list with the most.
- **The menu for whose entries is on the card only when every list offers it, with the same choices.** When the lists show different scopes, no choice is the current one, and the button says Mixed.
- **The card is drawn again with its whole recipe in the address:** the ids, separated by commas, as `list_id`, and `combined`, `title`, `limit` and `icon`. The responder uses only the lists the person gets, and escapes the title, so the address can't show them anything else.

## Handles

Template screens name a list by its handle, so handles are unique across every form, and a number is always an id. A handle is made from the title while the list has none, the way a form's is, and then it only changes when someone changes it. A list that still has the title it was made with has no handle yet.

## New, updated and deleted

New and updated entries are read live, from `creation_datetime` and `mod_datetime`. So a list works at once with entries that were already there, and an entry leaves it when it stops meeting the conditions. An entry has been updated when the two dates are further apart than the list's `seconds_to_create`, which starts at 2, because code that runs after a save can write to a new entry again. Comparing two columns isn't something a filter can say, so `gatherEntries()` puts SQL for it in `$GLOBALS['formulize_mainFormSQL']`, keyed by form id, and `formulize_parseFilter()` takes it from there and unsets it. It goes into the query as it is, so never put anything someone typed in it. It must never travel in the filter itself: some entry points pass a request's array to `getData()`, and a request can give an array any keys it likes.

Deletions need the form's revision history. A revision is saved *before* each update, so the newest one is always a save behind, and an entry that was never edited has none. So `deleteEntries()` saves a last revision before it deletes, and the deletion log keeps its `revision_id`, and the entry's `owner_groups`, which are deleted with the entry. The conditions and per-group filters are checked against that revision, and the scope against those groups. Deletions from before this was added have no `revision_id`, and are left out.

## What someone hasn't seen

An entry in a list is **unseen** when someone else made or changed it, since the person last marked the list as seen, after the list's `seen_before` date, and since they last opened the entry. Without a `seen_before` date, an entry they've never opened is unseen, however old it is. The code never says "new" for this, because New is a kind of entry.

With its `unseen_only` setting on, which is the default, a list shows only unseen entries. With it off, the list shows every entry that meets its conditions, with a dot on the unseen ones.

- **Opening an entry in a form is what counts as seeing it,** wherever it's opened from. `displayForm()` calls the handler's `recordEntriesSeen()`, and full screen forms and the drawer both go through it. If you add another way to show an entry, call it there too. Seeing an entry in a list doesn't count, so where people only have lists, "Mark all as seen" is how they clear them.
- **A person's own changes count as seen,** because they had the entry open. The save comes after the opening is recorded, so it needs its own check.
- **The rule is written twice,** in the handler's `unseenSQL()` for the query and `markUnseen()` for the lines being shown. Change both. Anything that needs to know should ask the handler's `getContents()`, which has every entry in the list with whether it's unseen, and not read the tables.
- **What's kept is one row for each entry a person has opened** (`formulize_activity_seen`), in forms that have lists, and one for each list they've marked (`formulize_activity_lists_marked_seen`), which is what "Mark all as seen" writes. The mark is a time, so it covers deleted entries, which can't be opened, and leaves the person's other lists alone. An entry's rows go when it's deleted. When every list of a form only goes back so many days, older rows can't matter, and `recordEntrySeen()` clears them.
- **A list can count everything before a date as seen, by everyone,** with `seen_before`. A new list starts with the time it's made, so that entry entry already there is not treated as unseen. The date can be changed or cleared by a webmaster or MCP client.
- **Nothing is recorded while masquerading,** or a webmaster looking around as someone would clear that person's lists.
- **People who aren't logged in get everything,** since there's no telling what they've seen.
- **The dates are the database's.** Entries are dated with `NOW()`, so compare them with `getDatabaseTime()`, and not with PHP's time, which can be in another time zone.
