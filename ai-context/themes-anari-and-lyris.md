# Themes: Lyris, Anari, and not coupling to either

`themes/` holds these, and a site can add its own:

| Theme | What it is |
|---|---|
| **Lyris** | The default theme. Mobile-native, built on Formulize UI, and fully editable in the Appearance editor. |
| **Anari** | The legacy theme. Existing sites still use it, so it stays supported. |
| `formulize_embed` | For screens embedded in other websites. It's kept out of the normal theme pickers by a `formulize-embed-theme.marker` file, and it borrows the site theme's styling. See [embedding-screens](embedding-screens.md). |

For what a theme has to supply, read [What Formulize expects from a theme](../docs/themes.md). For looks, read [Looks and the Appearance editor](../docs/appearance_editor.md). For markup and styling, see [formulize-ui](formulize-ui.md). This note covers what isn't in those.

## Where the two themes differ

| | Lyris | Anari |
|---|---|---|
| **Screen templates** | Own set in `templates/screens/Lyris/default/`, including `drawer/` | Own set in `templates/screens/Anari/default/`, with no `drawer/`, so it uses the global one |
| **Appearance editor** | Simple and advanced editors, and sizes. It opts in with `--formulize-size-tokens`. | Simple editor only |
| **Showing the page** | Doesn't hide the body. `script.js` fires `formulize_pageShown`. | Hides the body and reveals it from `theme.html`, which fires `formulize_pageShown` |
| **Scrolling** | Names its scrolling elements on `<body>` | Names none, and relies on Formulize's fallback |
| **AI assistant link** | In the top bar | In the menu block, from `drawAIAssistantMenuSection()` |
| **Sidebar** | Only drawn when the left column has blocks (`<{if $xoBlocks.canvas_left}>`) | Always drawn, even when it has nothing in it |
| **No header or menus** | `?fz_inline=1` leaves them out, and adds the `formulize-inline` body class | No equivalent |
| **New screens** (`screen-defaults.json`) | Lists open entries in the drawer, hide the search row, show 20 entries and have the Add multiple entries button. Forms have one column | Lists open entries full screen, show the search row, show 10 entries and have no Add multiple entries button. Forms have two columns, with captions at 20% |

A theme's `screen-defaults.json`, in its folder, holds the whole configuration that new screens start with, as far as it can be known ahead of time: every setting with a fixed value, and the words. Each theme's file lists all of them, even where its value is the standard one, and `tests/screen_defaults_test.php` fails if a theme's file leaves one out. When you add a setting to `modules/formulize/include/screen_defaults.json`, which has Formulize's standard values and fills in for a theme without a file, add it to every theme's file too. Words are the names of language constants, which `getThemeScreenDefaults()` turns into the site's language, so what it returns is never the name. It takes any value that starts with an underscore for a constant. Only what's known when the screen is made, such as values from the form and the list's empty content, stays in each type's `setDefault…ScreenVars()`.

The 8.30 update wizard reads Lyris's file through `getThemeScreenDefaults()` on the screen handler, so don't rename either one without changing the wizard. It offers only the settings it has a label for, so a setting that matters there needs a label: a language constant `_AM_FORMULIZE_LYRIS_SETTING_<TYPE>_<SETTING>_<VALUE>`, or `..._<TYPE>_<SETTING>` with the value in its `%s`. See [Choose the settings new screens start with](../docs/themes.md) for the format, and `applyDefaultScreenVars()` in `class/screen.php` for how they're applied.

Screen templates are the difference that catches people out. A change to the default markup of a screen may have to be made in the Lyris, Anari and global `default/` folders, because each has its own copy. See [Screen Templates](architecture-overview.md#screen-templates).

## The site's theme, and each screen's

- **Read the site's theme with `formulize_storedSiteTheme()`,** in `include/functions/site_themes.php`. `$xoopsConfig['theme_set']` is the admin theme for a webmaster, and a theme chosen in the session for anyone else, so it's the wrong answer for "which theme does the site use". New screens are stamped with the stored theme, and their defaults come from it.
- **A screen's own templates are kept per theme,** in `templates/screens/<theme>/<sid>/`. Drawing a screen uses the templates of the theme the page is drawn in. A screen's stored `theme` only decides which folder its Templates tab edits.
- **When the site's theme changes, every screen's theme follows it,** through `formulize_siteThemeChanged()`, which the system preferences save calls (Admin > Appearance > Settings saves through it). It also resets every user's own theme, as the core always has. A change to the admin theme alone moves nothing. A theme kept in the session, which signing in copies from the user's own theme, gives way too: `include/common.php` notes the site's theme it was kept under, and drops it once the stored theme differs. A new site allows both Lyris and Anari, so without that, anyone signed in during a switch would keep the old theme until they signed out. Webmasters never showed it, because they're always switched to the admin theme.
- **Template screens have no default templates,** so `setThemeForAllScreens()` copies each one's code and template to the new theme first, where it has none there. `templateScreen::render()` also falls back to the screen's own theme folder when the theme the page is drawn in has neither file.
- **`copyTemplateFilesToTheme()`** on the screen handler copies a screen's templates between themes, only where the target has none. The Templates tab offers it as a button, and the 8.30 update uses it.

## Looks that come with Lyris

Lyris ships with looks of its own, such as Altan and Varetta, as ordinary look files in `themes/Lyris/appearance/looks/`, so the Looks tab lists them like any other. Everything else in a theme's `appearance/` folder belongs to one site: its `looks/default.css` and other looks, `appearance.css`, which records the look the site uses, `activated.lock`, and the logos and icons it uploaded. Nothing else records them, not even the database, which keeps only a screen's look key. So the folder isn't in `.gitignore`: sites commit it to their own branches, and a site rebuilt from its branch and a database dump keeps its looks. Never commit a site's files to Formulize itself, or an update would write them over every site's. The Appearance files check workflow fails when anything but a shipped look, other than `default.css`, is tracked there. A look's key, and its file name, is made from its name, so a new shipped look clashes with any site's look of the same name: that site's update stops on the file. Give shipped looks names a site is unlikely to have chosen, as Altan and Varetta are. Build a look's file with `formulize_buildAppearanceLookCss()`, so the CSS after its record block is there. A save of any look goes through every look of the theme, keeps only what differs from each one's base, and writes the files that come out different. So a shipped look's file must be exactly what a save writes, with nothing in it that's the same as its base, or the first save leaves a site with a changed file in version control. `tests/appearance_looks_test.php` checks that. The shipped looks are based on Default, so they take a site's logo, icon and anything else Default sets that they don't. Their CSS is built with Default as it comes, so the 8.30 update rebuilds Lyris's look files with `formulize_regenerateAppearanceCss()`, to take in each site's own Default.

A theme with no Default look and no `appearance.css` hasn't been set up on the site, and `formulize_getAppearanceLooks()` gives it Default then, so a new site starts on Default rather than on the first shipped look by name.

## Switching a site from Anari

The 8.30 update asks a webmaster about Lyris before the patches run (`admin/lyris_update_wizard.php`, `include/lyris_update.php`). It appears only when the stored `dbversion` is below the one patch `021_lyris_update_choices.php` is gated on, the person is in the Webmasters group, and the stored site theme is anything but Lyris. That's usually Anari, but nothing assumes it: `formulize_lyrisUpdateFromTheme()` is the site's theme, and the words that name it take it in a `%s`. The first step compares the sample screens the site's theme and Lyris both have (each theme's `appearance_preview/` folder), and shows Lyris on its own when the site's theme has none. System > Modules > Update sends Formulize's update to Formulize's own update page in that case. `op.php` reads the answers before calling `icms_module_update()`, and patch 021 applies them. Template screens get Lyris copies of their files whatever was chosen. To try the wizard again on a site that's already up to date, set the database version one below that gate. Every other patch has run there already. See [Switching your site to Lyris](../docs/switching_to_lyris.md) for what webmasters are told.

## Switching to Lyris for the first time, on Appearance > Settings

The same wizard, without its theme step, opens when a webmaster saves Appearance > Settings with the default theme changed to Lyris, on a site where Lyris has never been the site's theme. `admin/lyris_switch_wizard.php` draws it after the settings form (the view's `include` in `configsettings_registry.php`), and its script stops the form's submit to open it. The last step posts to `admin/save/lyris_switch_save.php` through `admin/save.php`, which applies the answers with `formulize_lyrisUpdateApply()` and switches the site's theme, then the page submits the settings form. When anything fails, the theme isn't changed, and trying again offers only what's left.

- **The order matters.** The wizard has to run before the theme changes, because `setThemeForAllScreens()` moves every screen to Lyris, and after that there are no templates or settings left to offer. So it can't be offered after a switch made some other way.
- **"Has been the site's theme" is `activated.lock`** in the theme's appearance folder (`formulize_markThemeActivated()`, `formulize_themeHasBeenActivated()`). `formulize_siteThemeChanged()` writes it for every theme that becomes the site's theme, by any route, and the Settings page writes it for the theme the site uses, which covers new sites that start on Lyris. Patch 021 writes it for "try" too, since the screens have Lyris's settings by then. Deleting the file has the wizard offered again.
- **Lyris's Default look isn't a sign of anything.** It's written whenever Lyris's looks are read, including by patch 021 on every site and by the wizard's own previews.
- **The e2e suite's first spec loads the Settings page on Lyris,** so the marker is there for every later spec that switches themes. A spec that wants the wizard deletes the marker first, as `04-appearance/110` does.

## Work in both themes

Lyris is where new front-end work is aimed, but it should benefit Anari wherever the two meet: a page both themes draw, a shared stylesheet, a core feature both use.

- Check front-end work in both themes, not only the one the site is running.
- Don't report a shortfall in Anari as "pre-existing" and move on. Fix it, or if the fix is a real design decision, say so and recommend one.
- Prefer a fix at the shared source to a patch in each theme.
- Anari's own design choices still stand. Formulize UI classes take on Anari's colours and fonts there, so don't override those from core to make a symptom go away.

## Don't build on a theme's internals

Themes are interchangeable, and sites add their own. Anything derived from one theme's class names, layout or conventions is wrong on every other theme. Depend on Formulize-level contracts instead: Appearance settings, platform state (`isAIAssistantEnabled()`, `notify_method`, `isAdmin()`, the application handlers) and the documented events, such as `formulize_pageShown`. That event is a good example of the difference. The event is a contract, and hiding the body first is one theme's implementation detail.

**Watch for theme checks in shared code.** `drawAIAssistantMenuSection()` in `include/functions.php` returns nothing when `$xoopsConfig['theme_set'] == 'Lyris'`, because Lyris shows the AI link itself. Any check like that inside a data builder is a trap: the data silently disappears for callers that have nothing to do with that theme. Don't add new ones.

## Seeing a page in another theme

Change the two settings on **Admin > Appearance > Settings**: the default theme (`theme_set`) and the admin theme (`theme_admin_set`). Webmasters always get the admin theme, so for them nothing else works, including posting `theme_select` or changing the allowed themes. Note the original values first, and put them back afterwards.

Someone who isn't a webmaster can be switched for a session with `theme_select`, if the theme is one of the allowed themes.

## Signed-out visitors: the Login block and the open menu

Both themes draw the system **Login block** in the sidebar (the left block column), and their header
Login / Sign in link (`.js-open-login`) opens the sidebar on that block when the sidebar has one,
or follows its own address when it doesn't. What decides whether a page has the block is the
block's own settings, not the theme. Check them before reasoning about where the login form is.

- **Which pages a block shows on** is a `(module_id, page_id)` pair in `block_module_link`, set in
  the block's admin page (`modules/system/admin.php?fct=blocksadmin&op=mod&bid=<id>`). `(0, 0)` is
  all pages and `(0, 1)` is the top page only (`getAllByGroupModule()` in
  `libraries/icms/view/block/Handler.php`).
- **The installer puts the Login block (bid 2) on the top page only** (`install/sql/pdo.mysql.formulize_standalone.sql`).
  On every other page, a signed-out visitor's sidebar has no login form. `/user.php` draws its own
  login form in the page body instead.
- **Who sees a block** is the `block_read` group permission. The Formulize menu block (bid 24, fixed
  by the installer) shows on all pages, and Formulize manages Anonymous's `block_read` on it:
  signed-out visitors see the menu if, and only if, some menu item is granted to them. When none
  is, Lyris draws no sidebar on most pages, and Anari's is just the logo and close button.
  - `syncAnonymousAccessToFormMenuBlock()` in `modules/formulize/class/applications.php` enforces
    this. It is called after every change to which groups can see menu items: `insertMenuLink()`,
    `updateMenuLink()` and `deleteMenuLinkById()`.
  - To ask which groups can see a menu item, or any menu item, use the menu links handler's
    `getGroupIds($menuId = 0, $onlyGroupIds = null)`
    (`xoops_getmodulehandler('applicationMenuLinks', 'formulize')`), or
    `groupCanSeeAnyMenuLink($groupId)` on the same handler, which is built on it. When you only
    care about some groups, pass them as `$onlyGroupIds` so the query filters them, rather than
    fetching every group and filtering in PHP.
    Menu permissions are in `formulize_menu_permissions`, not the core `group_permission` table,
    so the core permission handler's lookups don't cover them.
  - That is deliberate. Each row also carries `default_screen`, which marks the item as the
    group's start page. It is not a yes/no permission: `getDefaultScreenForUser()` picks the
    first flagged item by menu order across all of a user's groups (see [menus](menus.md)), and the flag only means
    something alongside the visibility grant on the same row. As core permissions it would pick
    up `checkRight()`'s webmaster shortcut, lose the menu-order resolution, and split into rows
    that could disagree. Site sync's `group_permission` metadata in `xoops_version.php` also
    assumes Formulize permissions are about forms.
  - Code that writes `formulize_menu_permissions` some other way should call it too.
- **The top page opens the menu itself.** `index.php` assigns `openMenuClass`
  (`site-layout__sidebar--open`) when it draws the top page, so the one page that has the Login
  block already shows it. `modules/formulize/application.php` is drawn with the menu open too
  (`theme.html`).

So don't add client-side logic that opens the menu for signed-out visitors on the assumption that
the login block is in it. On a phone, that would cover `/user.php`'s own login form and any public
page a visitor landed on, so neither theme opens its sidebar unless asked. On a wide screen, Lyris
opens its sidebar for signed-out visitors by default, beside the page rather than over it. If a
feature depends on the login block's location, test for the form in the sidebar
(`input[name="uname"]` inside `.js-flyout-menu` or `#lyris-sidebar`), as the `.js-open-login`
handlers do.

For which theme the e2e tests run on, see
[Which theme the suite covers](testing-robust-specs.md#which-theme-the-suite-covers).
