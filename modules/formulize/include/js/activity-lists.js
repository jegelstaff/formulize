/**
 * Activity lists (formulizeActivityListsHandler, in class/activityLists.php): opens their entries in the right slide-out drawer,
 * when the form's list screen would, and brings the lists on the page up to date after someone has seen something. What
 * they've seen is worked out on the server, so the lists are drawn again there, by the activity_list op of
 * formulize_xhr_responder.php, at the address in each list's data-url. See ai-context/activity-lists.md
 */
(function () {
	'use strict';

	if (window.formulizeActivityListsReady) { return; } // each list on the page asks for this script
	window.formulizeActivityListsReady = true;

	// Draw a list again. With a token, mark everything in it as seen first, or with a scope too, show that person's entries from now on.
	function redraw(list, token, onError, scope) {
		var data = { list_id: list.getAttribute('data-activity-list') };
		if (token) { data.formulize_activity_token_REQUEST = token; }
		if (scope) { data.scope = scope; }
		// jQuery sends the header that keeps the token from being used up, since the other lists on the page share it
		window.jQuery.ajax({
			type: token ? 'POST' : 'GET',
			url: list.getAttribute('data-url'),
			data: data,
			cache: false,
			error: onError,
			success: function (html) {
				var holder = document.createElement('div');
				holder.innerHTML = html;
				var redrawn = holder.querySelector('.formulize-activity-list');
				if (!redrawn) { window.location.reload(); return; } // most likely logged out, or a token that has expired. The page will show it.
				if (list.parentNode) { list.parentNode.replaceChild(redrawn, list); }
			}
		});
	}

	// the same entry can be in several lists
	function redrawAll() {
		Array.prototype.forEach.call(document.querySelectorAll('.formulize-activity-list'), function (list) { redraw(list); });
	}

	function openInDrawer(link, event) {
		var drawer = window.formulize && window.formulize.drawer;
		// a click that asks for a new tab or window gets one
		if (!drawer || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) { return; }
		event.preventDefault();
		var previousOnEntrySaved = window.formulize.onEntrySaved;
		var saved = false;
		window.formulize.onEntrySaved = function () {
			saved = true;
			window.location.reload(); // the rest of the page can depend on the entry as well
		};
		window.formulize.onDrawerClosed = function () {
			window.formulize.onEntrySaved = previousOnEntrySaved; // the page might have a list of its own that needs what was there
			if (!saved) { redrawAll(); }
		};
		drawer.openEntry(JSON.parse(link.getAttribute('data-drawer-entry')));
	}

	document.addEventListener('click', function (event) {
		var target = event.target.closest ? event.target : event.target.parentElement;
		if (!target) { return; }
		var link = target.closest('.formulize-activity-link[data-drawer-entry]');
		if (link) { openInDrawer(link, event); return; }
		var button = target.closest('.formulize-activity-mark-seen');
		if (button) {
			button.disabled = true;
			redraw(button.closest(".formulize-activity-list"), button.getAttribute("data-token"), function () { button.disabled = false; });
			return;
		}
		var choice = target.closest('.formulize-activity-scope-choice');
		if (choice) {
			var menu = choice.closest('.fz-menu');
			if (menu.hidePopover) { menu.hidePopover(); }
			redraw(choice.closest('.formulize-activity-list'), menu.getAttribute('data-token'), null, choice.getAttribute('data-scope'));
		}
	});

	// Going back to the page from an entry can show it as it was, without loading it again
	window.addEventListener('pageshow', function (event) {
		if (event.persisted) { redrawAll(); }
	});
}());
