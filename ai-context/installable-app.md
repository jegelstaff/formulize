# The installable app

A site can be installed as an app. The code is in `modules/formulize/pwa/` (`worker.js`, `sw.php`, `manifest.php`, `remove-worker.js`), `include/functions/pwa.php`, and `include/js/formulize-app.js` and `pwa.js`. Pages ask `formulize_pwaFeaturesApply()` whether the app features apply.

## Installed by the organization

`formulizePWAEnabled` has three values: 0 off, 1 people install the app themselves, 2 their organization installs it. At 2, `formulize_pwaOffersInstalling()` is false, so the menu item and `pwa.js` go, and the page holds back Chrome's Android banner. The manifest and the worker stay, because the organization's installs use them: without the manifest, a policy install is a bare shortcut with no name or icon.

No page can stop someone removing an app they installed. What stops it is installing through browser policy (`WebAppInstallForceList` in Chrome and Edge) or device management (a Web Clip with `IsRemovable` false on iOS), and the setting only stops the site inviting installs. The browser's own menu still offers to install the site on devices the organization doesn't manage. `docs/install_as_an_app.md` has the steps for each kind of device.

## Popups open in the drawer

An installed app has no dependable popup windows, so `formulizeOpenWindow()` opens the list's popups, such as Change columns, in the drawer. See [List popups in the installed app](drawer.md#list-popups-in-the-installed-app).

## The service worker runs for everyone

**The worker is registered for every visitor on every page** whenever the setting is on and the site is secure, not only for people who've installed the app. That includes `localhost`, so local runs and CI run with a worker in charge.

It only handles plain page loads, and it doesn't keep pages, because they show people's entries. It keeps the offline page and its stylesheets.

**Requests sent as a page closes have to stay in the worker.** Chromium gives a `keepalive` fetch or `sendBeacon` from `pagehide` to the worker. If the worker doesn't respond to it, Chromium hands it back to the page, which is gone, so it's never sent. Firefox sends it either way. Releasing entry locks depends on this, so keep this branch in `worker.js`:

```js
if (request.keepalive) {
    event.respondWith(fetch(request));
    return;
}
```

**In Chromium, POSTs skip the worker altogether.** Even with that branch, Chromium lost about one release in fifteen in CI. Run 43147963759 shows those were never sent: nothing more arrived on the browser's connection after the page that should have sent one. So the worker's `install` handler uses Chromium's static routing, `event.addRoutes()`, to send every POST straight to the network. The browser applies the rule without running the worker. The worker only handles page loads and its own stylesheets, so it loses nothing by not seeing POSTs. Other browsers don't have `addRoutes()` yet, so keep the keepalive branch for them, and keep the `catch` that stops a rule the browser refuses from failing the install.

When a request doesn't show up in the Apache log (`docker logs formulize-web-1`, kept in CI as `final-state/logs/web-server.log`), suspect the worker. Playwright reports keepalive requests as `net::ERR_ABORTED` even when they succeed, so check the server log.

**Browsers check for a new worker at most once a day.** `sw.php` is sent with `Cache-Control: private, max-age=86400`, and pages register with `updateViaCache: 'all'`, so the check comes from the browser's own cache. Without that, the browser asks the server for the worker alongside every page, and each request loads the site and the person's session, and lands at the same moment as the page's own requests. So a changed worker, a new look or the one that removes itself, reaches a device within a day. In a spec, `aDayPassesForTheWorker()` in `utils.js` clears the browser's cache to stand in for the day.

**A new worker waits for the site to be closed before it takes over.** Don't add `skipWaiting()` or `clients.claim()` to `worker.js`. A page loading through the old worker while a new one takes over can be left hanging, and every save of a look changes the worker's bytes. `remove-worker.js` is different: it takes over at once, to remove the worker from devices when the setting goes off.

A webmaster's page uses `theme_admin_set`, so anything that applies to the whole app reads the site's theme through `formulize_pwaSiteTheme()`.

## Testing

The specs are `02-validate/044-installable-app`, `03-validate-sequential/050-installable-app-turned-off` and `03-validate-sequential/051-installable-app-installed-by-organization`. The last two run on their own, because turning the setting off reaches every browser with the site open, and 044 expects the menu item that the organization setting takes away.

- **Offline:** `context.setOffline(true)` works for the worker's own requests in Chromium. Playwright can't take Firefox offline for them, so test registration and the cache in Firefox, and offline in Chromium.
- **Standalone mode can't be emulated.** Stand in iOS's signal with an init script that defines `navigator.standalone`. That drives `formulize.isInstalledApp()`, but CSS with `fz-show-in-app` still hides things, so check the `hidden` attribute, not visibility.
- **Don't block service workers** to get a test to pass. Real people have one, so that steers around what they'd hit. See [testing-through-the-application](testing-through-the-application.md). The one exception is the WebKit job in CI, which blocks them in `playwright.config.js` because WebKit on Linux sent form posts there without the session cookie once the worker was running. It isn't known whether the worker causes that, or whether Safari is affected. A test of the worker skips there with `NO_SERVICE_WORKERS` from `utils.js`. Don't block them anywhere else.
