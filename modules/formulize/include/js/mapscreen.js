/**
 * Formulize map screens: the map, its pins, and adding an entry where someone clicks.
 *
 * displayMap() in include/mapdisplay.php prints the map's markup and calls formulizeMapScreen.init() with
 * the map's settings and its pins. A page can have more than one map; each keeps its own state here.
 *
 * Entries open in the drawer or full screen, as the screen's "Where should entries open?" setting says.
 * In the drawer, the page reloads the map with its filter form after a save, which keeps its centre,
 * zoom and searches. Full screen, the form is posted with the entry to show, and the map comes back the
 * same way, through the hidden settings the form carries.
 *
 * Adding an entry: the Add button puts the map into placing mode, a click on the map marks the spot,
 * and the new entry opens with that latitude and longitude filled in. The point is sent as the new
 * entry's starting values, which formulize_mapScreenStartingValues() in mapdisplay.php checks.
 */
(function () {
	'use strict';
	if (window.formulizeMapScreen) {
		return;
	}

	var maps = {};
	var firstMapId = null;

	function init(config) {
		var state = {
			config: config,
			map: null,
			form: document.getElementById(config.formId),
			hint: document.getElementById(config.mapId + '-hint'),
			addButton: document.querySelector('.formulize-map-add[data-map-id="' + config.mapId + '"]'),
			addLabel: '',
			placing: false,
			pending: null,
			text: formulizeText(config.text || {})
		};
		maps[config.mapId] = state;
		if (firstMapId === null) {
			firstMapId = config.mapId;
		}

		// a dropdown filter applies as soon as a value is picked
		if (state.form) {
			var selects = state.form.querySelectorAll('select');
			for (var i = 0; i < selects.length; i++) {
				selects[i].addEventListener('change', function () { submitForm(state); });
			}
		}

		if (state.addButton) {
			state.addLabel = state.addButton.textContent;
			state.addButton.addEventListener('click', function () {
				if (state.placing) {
					stopPlacing(state);
				} else {
					startPlacing(state);
				}
			});
		}

		// the theme reveals the page, and then the map can measure itself
		window.addEventListener('formulize_pageShown', function () { drawMap(state); });
	}

	function drawMap(state) {
		if (state.map) {
			return;
		}
		var config = state.config;
		var map = L.map(config.mapId);
		state.map = map;
		// Leaflet focuses the map when it is pressed on, so the arrow keys move it, and then puts back the window's
		// scroll position - but here the page scrolls inside the theme's content area, which it does not put back.
		// In Chrome that scroll moves the pin out from under the pointer before the button comes up, and the click
		// that should open its popup is lost. Focusing the map first, without scrolling, leaves Leaflet nothing to do.
		var container = map.getContainer();
		container.addEventListener('mousedown', function () {
			container.focus({ preventScroll: true });
		}, true);
		L.tileLayer(config.tiles.url, {
			attribution: config.tiles.attribution,
			maxZoom: config.tiles.maxZoom
		}).addTo(map);
		var bounds = L.latLngBounds();
		for (var i = 0; i < config.entries.length; i++) {
			var e = config.entries[i];
			var marker = L.marker([e.lat, e.lng], { title: e.label });
			marker.bindPopup(e.popup_html);
			marker.addTo(map);
			bounds.extend([e.lat, e.lng]);
		}
		if (config.saved) {
			map.setView([config.saved.lat, config.saved.lng], config.saved.zoom);
		} else if (bounds.isValid()) {
			map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
		} else {
			map.setView([0, 0], 2);
		}
		// the form carries where the map is, so it comes back to the same place
		map.on('moveend zoomend', function () {
			if (!state.form) {
				return;
			}
			var c = map.getCenter();
			state.form.querySelector('.formulize-map-lat').value = c.lat;
			state.form.querySelector('.formulize-map-lng').value = c.lng;
			state.form.querySelector('.formulize-map-zoom').value = map.getZoom();
		});
		map.on('click', function (event) {
			if (state.placing) {
				placePoint(state, event.latlng);
			}
		});
	}

	// ---- Adding an entry -------------------------------------------------------

	function startPlacing(state) {
		if (!state.map) {
			return;
		}
		state.placing = true;
		state.map.getContainer().style.cursor = 'crosshair';
		if (state.hint) {
			state.hint.textContent = state.text.text('PLACE_HINT');
			state.hint.style.display = '';
		}
		if (state.addButton) {
			state.addButton.textContent = state.text.text('CANCEL');
		}
	}

	function stopPlacing(state) {
		state.placing = false;
		if (state.map) {
			state.map.getContainer().style.cursor = '';
		}
		if (state.hint) {
			state.hint.style.display = 'none';
			state.hint.textContent = '';
		}
		if (state.addButton) {
			state.addButton.textContent = state.addLabel;
		}
	}

	function placePoint(state, latlng) {
		var point = latlng.wrap(); // a map panned round the world gives longitudes past 180
		stopPlacing(state);
		removePending(state);
		state.pending = L.marker(point, { opacity: 0.6 }).addTo(state.map);
		openNewEntry(state, round(point.lat), round(point.lng));
	}

	function removePending(state) {
		if (state.pending && state.map) {
			state.map.removeLayer(state.pending);
		}
		state.pending = null;
	}

	function openNewEntry(state, lat, lng) {
		var config = state.config;
		// where the new entry's starting values come from. See formulize_startingValuesForNewEntry() in functions.php.
		var startingValues = { source: 'map', id: config.mapScreen, lat: lat, lng: lng };
		if (config.openInDrawer && window.formulize && window.formulize.drawer) {
			// a new entry that was saved is shown on the map, by loading it again
			window.formulize.drawer.openNewEntry({
				fid: config.fid,
				sid: config.addEntryScreen || '',
				startingValues: startingValues,
				onClosed: function (newEntryId) {
					if (newEntryId) {
						submitForm(state);
					} else {
						removePending(state);
					}
				}
			});
			return;
		}
		if (!state.form) {
			return;
		}
		state.form.querySelector('.formulize-map-ventry').value = 'addnew';
		setStartingValues(state, startingValues);
		state.form.submit();
	}

	// the hidden fields that send a new entry's starting values with the map's form, for full screen
	function setStartingValues(state, startingValues) {
		var names = ['source', 'id', 'lat', 'lng'];
		for (var i = 0; i < names.length; i++) {
			var value = startingValues[names[i]];
			state.form.querySelector('.formulize-map-start-' + names[i]).value = (value === undefined || value === null) ? '' : value;
		}
	}

	// seven decimal places is about a centimetre, which is as close as anyone can click
	function round(value) {
		return Math.round(value * 1e7) / 1e7;
	}

	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape') {
			return;
		}
		for (var id in maps) {
			if (maps.hasOwnProperty(id) && maps[id].placing) {
				stopPlacing(maps[id]);
			}
		}
	});

	// ---- Opening an entry ------------------------------------------------------

	function viewEntry(state, entryId) {
		var config = state.config;
		if (config.openInDrawer && window.formulize && window.formulize.drawer) {
			window.formulize.onEntrySaved = function () { submitForm(state); };
			// the view entry screen may be on another form in the relationship; the drawer shows that form's
			// entry in this one's dataset, as a list does
			window.formulize.drawer.openEntry({
				fid: config.fid,
				frid: config.frid,
				sid: config.viewEntryScreen || '',
				entryId: entryId,
				entryFid: config.fid,
				entryFrid: config.frid
			});
			return;
		}
		if (!state.form) {
			return;
		}
		state.form.querySelector('.formulize-map-ventry').value = entryId;
		state.form.submit();
	}

	// reload the map with its filters, where it was, showing no entry
	function submitForm(state) {
		if (!state.form) {
			window.location.reload();
			return;
		}
		state.form.querySelector('.formulize-map-ventry').value = '';
		setStartingValues(state, {});
		state.form.submit();
	}

	window.formulizeMapScreen = {
		init: init,
		viewEntry: function (mapId, entryId) {
			if (maps[mapId]) {
				viewEntry(maps[mapId], entryId);
			}
		}
	};

	// The link in each pin's popup. A template written before maps could share a page calls it with the entry alone,
	// which goes to the first map on the page.
	window.formulizeMapViewEntry = function (entryId, mapId) {
		var id = (mapId && maps[mapId]) ? mapId : firstMapId;
		if (id !== null) {
			viewEntry(maps[id], entryId);
		}
	};
})();
