/**
 * Formulize map screens: the map, its pins or areas, and adding an entry from the map.
 *
 * displayMap() in include/mapdisplay.php prints the map's markup and calls formulizeMapScreen.init() with
 * the map's settings and its entries. A page can have more than one map; each keeps its own state here.
 *
 * A map shows its entries as points, placed by a latitude and a longitude element, or as areas, drawn by a
 * Map Shape element (config.plotBy). The helpers for shapes are in mapshape.js, which displayMap() loads.
 * An area too small to see at the map's zoom is shown as a pin instead, see showAreasOrPins().
 *
 * Entries open in the drawer or full screen, as the screen's "Where should entries open?" setting says.
 * In the drawer, the page reloads the map with its filter form after a save, which keeps its centre,
 * zoom and searches. Full screen, the form is posted with the entry to show, and the map comes back the
 * same way, through the hidden settings the form carries.
 *
 * Adding an entry: the Add button puts the map into placing mode. On a map of points, a click marks the
 * spot; on a map of areas, clicks mark the corners of a new area, and clicking the first corner again
 * finishes it. Then the new entry opens with that point or area filled in. It's sent as the new entry's
 * starting values, which formulize_mapScreenStartingValues() in mapdisplay.php checks.
 */
(function () {
	'use strict';
	if (window.formulizeMapScreen) {
		return;
	}

	var maps = {};
	var firstMapId = null;
	// an area that would be smaller than this on screen, across its longer side, is shown as a pin instead, so it can
	// still be seen and clicked when the map is zoomed out
	var SMALLEST_AREA_PIXELS = 20;

	function init(config) {
		var state = {
			config: config,
			shapes: config.plotBy === 'shapes',
			map: null,
			form: document.getElementById(config.formId),
			hint: document.getElementById(config.mapId + '-hint'),
			addButton: document.querySelector('.formulize-map-add[data-map-id="' + config.mapId + '"]'),
			addLabel: '',
			placing: false,
			pending: null,
			areas: [], // on a map of areas, each entry's area and its pin: { area, pin }
			colour: '#3388ff',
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
		// tap: false because in Safari this version of Leaflet answers each click with a second, simulated one. An area being
		// drawn was finished at its third corner, since a second click on the last corner finishes it, and a popup could
		// close as it opened. The browser's own clicks are enough.
		var map = L.map(config.mapId, { tap: false });
		state.map = map;
		var container = map.getContainer();
		state.colour = window.formulizeMapShape ? window.formulizeMapShape.accentColour(container) : state.colour;
		// Leaflet focuses the map when it is pressed on, so the arrow keys move it, and then puts back the window's
		// scroll position - but here the page scrolls inside the theme's content area, which it does not put back.
		// In Chrome that scroll moves the pin out from under the pointer before the button comes up, and the click
		// that should open its popup is lost. Focusing the map first, without scrolling, leaves Leaflet nothing to do.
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
			if (state.shapes) {
				// each area has a pin as well, in the middle of it, for when it's too small to see; see showAreasOrPins()
				var area = L.polygon(e.corners, { color: state.colour, weight: 2, fillOpacity: 0.2 });
				area.bindPopup(e.popup_html);
				area.bindTooltip(e.label, { sticky: true });
				var pin = L.marker(area.getBounds().getCenter(), { title: e.label });
				pin.bindPopup(e.popup_html);
				state.areas.push({ area: area, pin: pin });
				bounds.extend(area.getBounds());
			} else {
				var marker = L.marker([e.lat, e.lng], { title: e.label });
				marker.bindPopup(e.popup_html);
				marker.addTo(map);
				bounds.extend([e.lat, e.lng]);
			}
		}
		if (config.saved) {
			map.setView([config.saved.lat, config.saved.lng], config.saved.zoom);
		} else if (bounds.isValid()) {
			map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
		} else {
			map.setView([0, 0], 2);
		}
		if (state.shapes) {
			showAreasOrPins(state);
			map.on('zoomend', function () { showAreasOrPins(state); });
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
			if (state.placing && !state.shapes) {
				placePoint(state, event.latlng);
			}
		});
		if (state.shapes && map.pm) {
			map.on('pm:create', function (event) {
				if (state.placing) {
					placeArea(state, event.layer);
				}
			});
			map.on('pm:vertexadded', function (event) {
				// an area stops at the most corners one can have (config.maxCorners), since a bigger one couldn't be saved
				if (state.placing && event.workingLayer && event.workingLayer.getLatLngs().length >= state.config.maxCorners) {
					finishArea(state);
				}
			});
		}
	}

	/**
	 * Show each area as itself while it's big enough to see and click at the map's zoom, and as a pin when it isn't.
	 * How big an area looks depends on its size as well as the zoom, so each one is measured on its own: the longer side
	 * of the box around it, in screen pixels at this zoom. A large region can stay an area at a zoom where a small lot
	 * is already a pin.
	 */
	function showAreasOrPins(state) {
		var map = state.map;
		var zoom = map.getZoom();
		for (var i = 0; i < state.areas.length; i++) {
			var item = state.areas[i];
			var box = item.area.getBounds();
			var corner1 = map.project(box.getNorthWest(), zoom);
			var corner2 = map.project(box.getSouthEast(), zoom);
			var size = Math.max(Math.abs(corner2.x - corner1.x), Math.abs(corner2.y - corner1.y));
			var show = size < SMALLEST_AREA_PIXELS ? item.pin : item.area;
			var hide = show === item.pin ? item.area : item.pin;
			if (map.hasLayer(hide)) {
				map.removeLayer(hide);
			}
			if (!map.hasLayer(show)) {
				map.addLayer(show);
			}
		}
	}

	// ---- Adding an entry -------------------------------------------------------

	function startPlacing(state) {
		if (!state.map) {
			return;
		}
		state.placing = true;
		if (state.shapes) {
			if (!state.map.pm) {
				state.placing = false;
				return;
			}
			state.map.pm.enableDraw('Polygon', {
				snappable: false,
				allowSelfIntersection: true,
				templineStyle: { color: state.colour },
				hintlineStyle: { color: state.colour, dashArray: [5, 5] },
				pathOptions: { color: state.colour, weight: 2, fillOpacity: 0.2 }
			});
		} else {
			state.map.getContainer().style.cursor = 'crosshair';
		}
		showHint(state);
		if (state.addButton) {
			state.addButton.textContent = state.text.text('CANCEL');
		}
	}

	// The hint over the map says what to do. While an area is being drawn, it has buttons to finish the area and to
	// take back the last corner, as well as the keys for them, since not everyone finds the first corner again.
	function showHint(state) {
		if (!state.hint) {
			return;
		}
		state.hint.textContent = '';
		var words = document.createElement('p');
		words.textContent = state.text.text(state.shapes ? 'DRAW_HINT' : 'PLACE_HINT');
		state.hint.appendChild(words);
		if (state.shapes) {
			var buttons = document.createElement('div');
			buttons.className = 'fz-cluster fz-mt-2';
			buttons.appendChild(hintButton(state.text.text('FINISH'), 'fz-btn fz-btn--sm fz-btn--primary', function () { finishArea(state); }));
			buttons.appendChild(hintButton(state.text.text('UNDO'), 'fz-btn fz-btn--sm', function () { removeLastCorner(state); }));
			state.hint.appendChild(buttons);
		}
		state.hint.style.display = '';
	}

	function hintButton(label, className, action) {
		var button = document.createElement('button');
		button.type = 'button';
		button.className = className;
		button.textContent = label;
		button.addEventListener('click', action);
		return button;
	}

	function stopPlacing(state) {
		state.placing = false;
		if (state.map) {
			state.map.getContainer().style.cursor = '';
			if (state.shapes && state.map.pm) {
				state.map.pm.disableDraw();
			}
		}
		if (state.hint) {
			state.hint.style.display = 'none';
			state.hint.textContent = '';
		}
		if (state.addButton) {
			state.addButton.textContent = state.addLabel;
		}
	}

	// Leaflet-Geoman's own Finish and Remove Last Vertex actions call these
	function finishArea(state) {
		var draw = state.map && state.map.pm && state.map.pm.Draw && state.map.pm.Draw.Polygon;
		if (draw && draw._finishShape) {
			draw._finishShape();
		}
	}

	function removeLastCorner(state) {
		var draw = state.map && state.map.pm && state.map.pm.Draw && state.map.pm.Draw.Polygon;
		if (draw && draw._removeLastVertex) {
			draw._removeLastVertex();
		}
	}

	function placePoint(state, latlng) {
		var point = latlng.wrap(); // a map panned round the world gives longitudes past 180
		stopPlacing(state);
		removePending(state);
		state.pending = L.marker(point, { opacity: 0.6 }).addTo(state.map);
		openNewEntry(state, { lat: round(point.lat), lng: round(point.lng) });
	}

	function placeArea(state, layer) {
		var shape = window.formulizeMapShape.toGeoJSON(window.formulizeMapShape.outerRing(layer));
		stopPlacing(state);
		removePending(state);
		if (!shape) {
			state.map.removeLayer(layer);
			return;
		}
		// the area stays on the map, outlined, while its entry is open
		layer.setStyle({ color: state.colour, dashArray: '6 6', fillOpacity: 0.1 });
		state.pending = layer;
		openNewEntry(state, { shape: shape });
	}

	function removePending(state) {
		if (state.pending && state.map) {
			state.map.removeLayer(state.pending);
		}
		state.pending = null;
	}

	// what is either a point, { lat, lng }, or an area, { shape } as GeoJSON
	function openNewEntry(state, what) {
		var config = state.config;
		// where the new entry's starting values come from. See formulize_startingValuesForNewEntry() in functions.php.
		var startingValues = { source: 'map', id: config.mapScreen, lat: what.lat, lng: what.lng, shape: what.shape };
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
		var names = ['source', 'id', 'lat', 'lng', 'shape'];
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
		for (var id in maps) {
			if (!maps.hasOwnProperty(id) || !maps[id].placing) {
				continue;
			}
			var state = maps[id];
			if (event.key === 'Escape') {
				stopPlacing(state);
			} else if (state.shapes && event.key === 'Enter') {
				event.preventDefault();
				finishArea(state);
			} else if (state.shapes && event.key === 'Backspace' && !/^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName)) {
				event.preventDefault();
				removeLastCorner(state);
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
