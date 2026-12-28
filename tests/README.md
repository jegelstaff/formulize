# Testing

## PHP tests

Plain PHP scripts in this folder, run with `php tests/<name>.php`. They exit non-zero on failure and are
run by CI. There are two kinds, and the difference is when they run:

**Standalone logic tests** need nothing but PHP - they load the code under test directly and check its
behaviour. CI runs them *before* the e2e suite, since they have nothing to wait for.

* `password_hashing_test.php`
* `reference_binding_test.php`
* `normalize_then_escape_test.php`
* `date_search_test.php` - run it a second time with a date format, `php tests/date_search_test.php --date-format=d/m/Y`,
  to check how a site that shows dates that way reads them.
* `time_format_test.php` - times shown in the site's 12-hour and 24-hour formats, and read back from them by
  searches, conditions and derived values. It runs itself once for each of several pairs of formats.
* `autocomplete_search_test.php` - which options an autocomplete finds for what was typed, and the order they're in.
* `empty_set_search_test.php`
* `linked_source_admin_mapping_test.php` - a linked element's Options tab asks which elements to show and whether lists
  and spreadsheets show the same, and stores the source element and three lists that fall back to each other. An element
  opened and saved without changes keeps its settings, for every kind of setup.
* `blocked_extensions_sync_test.php` - the list of never-executable script extensions, written out in
  `BLOCKED_EXTENSIONS`, `uploads/.htaccess`, the fallback copy in `uploads_execution_probe.php` and the copy
  in `docs/uploads_not_executable.md`, is the same set everywhere. Fails if any copy drifts from the constant.
* `screen_defaults_test.php` - every theme's `screen-defaults.json` lists every setting in Formulize's own
  `include/screen_defaults.json`, and every file names only settings its screen type has and a theme can set,
  with a list only where the setting takes one. Every language constant a file names has to be defined in English
  and in French. Lyris and Anari must each have a file.
* `ai_site_key_test.php` - the site-wide AI API keys, which are encrypted as their setting is written, are kept when
  the settings page is saved and when the module update deletes the setting and inserts it again. It runs the real
  `icms_config_Item_Handler::insert()` with a stand-in for the database.
* `ai_providers_test.php` - the settings, the assistant, the language files and the proxy all have the same AI providers,
  in English and in French, and the proxy reads their lists of models, and the addresses people type, correctly.

**Integrity tests against a built system** boot the application and read the live database, so CI runs
them *after* the e2e suite, when the setup specs have finished building the museum system.

* `element_reference_integrity_test.php` - what deleting an element would disturb, and what deleting it
  actually changes, across every screen, element, saved view and form on the system. Where the museum
  system has no example of a given kind of reference (map screens, calendars, saved views with searches
  and calculations, dynamic default values), it builds fixtures and cleans them up for real, inside a
  transaction it rolls back. Some fixtures are written out by hand rather than from the declaration, so a
  reference the declaration misses fails here too. It also renames in code files, screens' own template
  files and the notification mail templates, on files it writes and removes, checking that the usage report
  and the rename warn about the same places, and that a save or delete procedure's variables are only renamed
  for its own form's elements; checks that a cloned screen gets copies of its template files;
  and that the names Formulize keeps for its own variables cannot be handles. It asserts invariants rather than counts, so
  adding screens or elements to the setup suite does not break it.
* `saved_views_test.php` - a saved view written, read back by id and by name, changed and deleted through
  `formulizeSavedViewsHandler`. Saved views hold several lists tied to each other only by position, and
  names people typed, so the checks are that everything survives the trip verbatim and in step. Also
  transactional.
* `menu_permissions_test.php` - which groups can see a menu item, through
  `formulizeApplicationMenuLinksHandler::getGroupIds()` and `groupCanSeeAnyMenuLink()`, and Anonymous's access
  to the menu block, which has to follow whether any menu item is visible to Anonymous. Checks every way an
  item's groups change - adding an item, changing one, deleting one - plus the start page lookup. Builds its own
  menu items and deletes them afterwards the way the admin UI does, then checks that the menu and Anonymous's
  access to the menu block are as they were.

A test that keeps its fixtures in a transaction opens it with `$xoopsDB->beginTransaction()` and ends it with
`$xoopsDB->rollBack()`, never with `START TRANSACTION` and `ROLLBACK` in SQL. The database object counts the
transactions that the code under test opens as part of the test's own, but it doesn't know about one opened in
SQL, so the first of theirs would commit it, and the fixtures would stay. See the Transactions section of
`ai-context/database-patterns.md`.
* `element_code_files_test.php` - the code files that captionedContent, fullWidthContent, text, number,
  textarea and derived elements keep in `modules/formulize/code/`. Saving an element sets `ele_value`
  twice, so each type is checked for both halves of the contract: the file on disk is right, *and* the
  object is still carrying the value it was given rather than a blank the second pass would read as "the
  admin removed the code". Also that removing the code removes the file, that a caller setting other keys
  of `ele_value` does not, and that `getVar` prefers the file over the stored value even when the file
  changes on disk between reads. Also the other side of it - `insert()` strips the code out of the copy it
  writes, so the database never holds a second copy, including the hand off the generic elements handler
  makes to the element type's own handler (nearly every `insert()` call site uses the generic one, so
  without that hand off an element would store one thing saved from one place and another saved from
  elsewhere) - and that it only does so once the file is there and has something in it, since an element
  whose code is still only in the database would otherwise be emptied by a save that never touched its
  content. It needs the application booted (element objects cannot be built without
  it) but nothing the museum system contains, and it reads and writes no data of its own - every element
  is in memory, and the only files it touches are named for a handle no real element uses.

* `map_shape_normalize_test.php` - how a Map Shape element's value is stored, through
  `formulizeMapShapeElementHandler::normalizePolygon()`, which every write of a shape goes through: a GeoJSON
  Polygon, longitude first, rounded to seven decimal places, with the ring closed, whether it came in as GeoJSON,
  a GeoJSON Feature, or a list of [latitude, longitude] corners, and anything that isn't a shape refused. Also
  `polygonCorners()`, which reads a stored shape back for the map, `areaOf()`, which works out a shape's area,
  checked against shapes whose area is known exactly, and the size a Map Shape Area element keeps in each unit,
  through `formulizeMapShapeAreaElementHandler::sizeOf()`. It boots the application, to load the
  element class, and writes nothing.

* `element_handle_code_test.php` - what a rename rewrites in a piece of code, through
  `formulizeElementHandleCode`: the handle given to a parameter declared to take elements, in each shape, filter
  terms, `{handle}` tokens, the variables Formulize names after handles (moving one of the author's own out of the
  way, and two spellings of one handle becoming one variable), and what it leaves for a person. And the
  declarations themselves, read by `formulizeElementParameters` from the real source. The one unit test situation in
  renaming: PHP can be written many more ways than the museum system happens to. It boots the application, and
  reads and writes nothing of the system. What renaming and the update patch do to a real system is tested through
  the application, in `03-validate-sequential/`.
* `appearance_looks_test.php` - each look that comes with a theme is exactly what a save of the theme's looks writes,
  so a save never leaves a site with a changed file nobody touched, and a look file is only written when it changes.
  It boots the application, and the files it writes are in a folder of its own.
* `unique_names_test.php` - files and tables that requests make in shared places get names of their own, through
  `formulize_uniqueId()`, and what reads the names still works: procedures' tables, `formulize_includeEval()`, and the
  queue, whose items run in the order of their file names. It boots the application, and removes what it makes.
* `queue_test.php` - a queue only gets, processes and deletes its own items, when handles start the same or an item's
  description looks like a handle, with the names files have now and the ones they had before. Also that a
  queue is processed in the background whichever folder the request was in. It boots the application, and removes
  what it makes.

To run one against a local docker environment:

```
docker exec formulize-web-1 php /var/www/html/tests/element_reference_integrity_test.php
```

## End to end (e2e) testings

We use the [Playwright](https://playwright.dev/) framework for configuring and executing e2e tests across browsers.

Core formulize e2e test are located in the `/tests/e2e/formulize-core` directory.

When writing your own tests for your site/application place them in an appropriately named directory inside `/tests/e2e`.

### Conditions and searches

[`formulize-core/conditions-and-searches.md`](e2e/formulize-core/conditions-and-searches.md) lists what a condition or a search should show, as a table of rows and the names on the page for each one, and says what each section looks at. The specs read that file, so a row is a test: `03-validate-sequential/045-conditions-on-the-page.spec.js` sets each condition with MCP, or types each search into a list, and looks at the page. It checks every row before it fails, and then lists every row that disagrees. To add a case, add a row.

### Running tests in CI

e2e tests are automatically run in CI with a merge to the master branch. The tests are performed against new local running instance of the formulize application that is running in CI via Docker.

* Configuration files the github actions are located in the `.github/workflows/e2e-test.yml` file.
* If you are performing a small merge to master and don't want the tests to execute then add `[SKIP TEST]` to your commit message.

### Running core tests locally

#### Requirements
* Node.js (18+)
* Docker (optional)

#### Steps
1. Get a local instance of the application set up and running in your browser (`http://localhost:8080` by default). We recommend using the included docker-compose file to quickly spin up an environment using docker.
2. Navigate to the tests folder `/tests/e2e` and perform an `npm install`
3. Install playwright browsers `npx playwright install --with-deps`
4. While still in the `/tests/e2e` directory run the test with `npm t` This will run the tests in headless mode. If you'd like to have the browser load to watch the progress use `npm run test:debug`.

#### Running in another theme, browser or database

CI runs the suite in several environments at once (see `docs/ci.md`). To run in one of them locally, set these before `npm t`:

* `E2E_THEME=Lyris` keeps the site on Lyris after the install, instead of switching it to Anari. Every screen the setup
  specs make then has Lyris's settings, so its lists open entries in the drawer. A museum system built on one theme
  only runs the specs on that theme.
* `E2E_BROWSER=firefox` or `E2E_BROWSER=webkit` runs the specs in that browser, which needs installing first with
  `npx playwright install firefox`. The default is `chromium`.
* For MySQL 8.4 instead of MariaDB, bring Docker up with both compose files,
  `docker compose -f docker-compose.yaml -f docker-compose.mysql.yaml up -d`, and set `E2E_DB_CLIENT=mysql`. The
  database keeps its own volume. Set `COMPOSE_PROJECT_NAME` too, so it doesn't replace your MariaDB containers. The PHP
  tests run against whichever database the containers have.
