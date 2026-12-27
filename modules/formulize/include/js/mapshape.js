/**
 * Formulize Map Shape elements: an area on a small map in a form, drawn by clicking at each corner and changed by
 * dragging the corners. And the helpers for shapes that map screens share (see mapscreen.js).
 *
 * formulizeMapShapeElementHandler::render() in class/mapShapeElement.php prints the element's markup and calls
 * formulizeMapShape.init(). The shape is kept in a hidden field as a GeoJSON Polygon, longitude first, with the
 * first corner repeated at the end, which is how it's stored. The server makes sure of that form whatever is sent
 * (formulizeMapShapeElementHandler::normalizePolygon()).
 *
 * Drawing and changing shapes uses Leaflet-Geoman (free edition), which formulize_mapAssetsMarkup() loads when a
 * shape can be changed.
 */
(function () {
	'use strict';
	if (window.formulizeMapShape) {
		return;
	}

	// seven decimal places is about a centimetre
	function round(value) {
		return Math.round(value * 1e7) / 1e7;
	}

	// The corners of a polygon layer, without the nesting Leaflet keeps for rings and holes
	function outerRing(layer) {
		var latlngs = layer.getLatLngs();
		while (latlngs.length && Array.isArray(latlngs[0])) {
			latlngs = latlngs[0];
		}
		return latlngs;
	}

	// A list of corners as the GeoJSON Polygon a shape is stored as, or '' for fewer than three corners
	function toGeoJSON(latlngs) {
		var ring = [];
		for (var i = 0; i < latlngs.length; i++) {
			var point = L.latLng(latlngs[i]).wrap(); // a map panned round the world gives longitudes past 180
			ring.push([round(point.lng), round(point.lat)]);
		}
		if (ring.length < 3) {
			return '';
		}
		ring.push(ring[0].slice());
		return JSON.stringify({ type: 'Polygon', coordinates: [ring] });
	}

	// Shapes are drawn in the theme's accent colour, from Formulize UI's token, so they follow the Appearance page
	function accentColour(element) {
		var colour = window.getComputedStyle(element).getPropertyValue('--fz-color-accent').trim();
		return colour || '#3388ff';
	}

	// Leaflet measures its container when the map is made, and a map in the drawer, or on a page of a form that
	// isn't showing, has no size then. So it measures again whenever the container changes size, and puts the
	// view in place the first time it has one.
	function whenSized(map, container, place) {
		var placed = false;
		function measure() {
			if (container.offsetWidth > 0 && container.offsetHeight > 0) {
				map.invalidateSize();
				if (!placed) {
					placed = true;
					place();
				}
			}
		}
		if (window.ResizeObserver) {
			new ResizeObserver(measure).observe(container);
		}
		setTimeout(measure, 0);
	}

	function init(config) {
		var container = document.getElementById(config.id + '-map');
		if (!container || container.formulizeMapShapeReady) {
			return;
		}
		container.formulizeMapShapeReady = true;
		var field = document.getElementById(config.id);
		var hint = document.getElementById(config.id + '-hint');
		var drawButton = document.getElementById(config.id + '-draw');
		var clearButton = document.getElementById(config.id + '-clear');
		var text = formulizeText(config.text || {});
		var colour = accentColour(container);
		// tap: false so Safari doesn't count each click twice, see drawMap() in mapscreen.js
		var map = L.map(container, { scrollWheelZoom: false, tap: false });
		L.tileLayer(config.tiles.url, { attribution: config.tiles.attribution, maxZoom: config.tiles.maxZoom }).addTo(map);
		var shape = null;
		var drawing = false;
		var drawLabel = drawButton ? drawButton.textContent : '';

		function place() {
			if (shape) {
				map.fitBounds(shape.getBounds(), { padding: [20, 20], maxZoom: 17 });
			} else if (config.center) {
				map.setView(config.center, config.zoom || 12);
			} else {
				map.setView([20, 0], config.zoom || 2);
			}
		}

		function save() {
			if (!field) {
				return;
			}
			field.value = shape ? toGeoJSON(outerRing(shape)) : '';
			window.formulizechanged = 1;
			field.dispatchEvent(new Event('change', { bubbles: true }));
		}

		function makeEditable(layer) {
			if (!config.editable || !layer.pm) {
				return;
			}
			// drag a corner to move it, drag the point between two corners to add one, right-click a corner to remove it
			layer.pm.enable({ allowSelfIntersection: true, snappable: false });
			layer.on('pm:edit', save);
		}

		function stopDrawing() {
			drawing = false;
			if (map.pm) {
				map.pm.disableDraw();
			}
			if (hint) {
				hint.style.display = 'none';
				hint.textContent = '';
			}
			if (drawButton) {
				drawButton.textContent = drawLabel;
			}
		}

		if (config.corners && config.corners.length) {
			shape = L.polygon(config.corners, { color: colour }).addTo(map);
			// Leaflet only puts a layer on the map once the map has a view, which it gets when it has a size, so the
			// corners can't be handled until then
			map.whenReady(function () { makeEditable(shape); });
		}

		if (config.editable && map.pm) {
			map.on('pm:create', function (event) {
				// a new shape replaces the one there was
				if (shape) {
					map.removeLayer(shape);
				}
				shape = event.layer;
				shape.setStyle({ color: colour });
				makeEditable(shape);
				stopDrawing();
				save();
			});
			if (drawButton) {
				drawButton.addEventListener('click', function () {
					if (drawing) {
						stopDrawing();
						return;
					}
					drawing = true;
					map.pm.enableDraw('Polygon', {
						snappable: false,
						allowSelfIntersection: true,
						templineStyle: { color: colour },
						hintlineStyle: { color: colour, dashArray: [5, 5] },
						pathOptions: { color: colour }
					});
					if (hint) {
						hint.textContent = text.text('DRAW_HINT');
						hint.style.display = '';
					}
					drawButton.textContent = text.text('CANCEL');
				});
			}
			if (clearButton) {
				clearButton.addEventListener('click', function () {
					stopDrawing();
					if (shape) {
						map.removeLayer(shape);
						shape = null;
						save();
					}
				});
			}
			document.addEventListener('keydown', function (event) {
				if (drawing && event.key === 'Escape') {
					stopDrawing();
				}
			});
		}

		whenSized(map, container, place);
	}

	window.formulizeMapShape = {
		init: init,
		toGeoJSON: toGeoJSON,
		outerRing: outerRing,
		accentColour: accentColour,
		whenSized: whenSized
	};
})();
