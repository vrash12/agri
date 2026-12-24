/*
 * Water source form map (December 10, 2026).
 *
 * Progressive enhancement for resources/views/water_sources/_form.blade.php:
 * - clicking the map (or dragging the marker) fills the latitude/longitude inputs;
 * - "Draw service area" adds one vertex per click, with Undo, Clear, Finish and
 *   Cancel, and stores a GeoJSON Polygon in the hidden service_area field.
 *
 * It uses the core Maps JavaScript API only (no deprecated Drawing library).
 * The server validates and measures every service area again; the area shown
 * here is a preview. Without JavaScript the latitude/longitude inputs still work.
 */
(function (root) {
  'use strict';

  var PHILIPPINES = {lat: 12.8797, lng: 121.774};

  function finite(value) {
    var number = typeof value === 'string' && value.trim() === '' ? NaN : Number(value);
    return Number.isFinite(number) ? number : null;
  }

  function withinBounds(lat, lng, bounds) {
    return lat !== null && lng !== null && lat >= bounds.min_lat && lat <= bounds.max_lat
      && lng >= bounds.min_lng && lng <= bounds.max_lng;
  }

  function orientation(a, b, c) {
    var value = (b.lng - a.lng) * (c.lat - a.lat) - (b.lat - a.lat) * (c.lng - a.lng);
    return Math.abs(value) < 1e-14 ? 0 : (value > 0 ? 1 : -1);
  }

  function onSegment(a, b, c) {
    return Math.min(a.lng, b.lng) - 1e-12 <= c.lng && c.lng <= Math.max(a.lng, b.lng) + 1e-12
      && Math.min(a.lat, b.lat) - 1e-12 <= c.lat && c.lat <= Math.max(a.lat, b.lat) + 1e-12;
  }

  function segmentsIntersect(a, b, c, d) {
    var o1 = orientation(a, b, c), o2 = orientation(a, b, d), o3 = orientation(c, d, a), o4 = orientation(c, d, b);
    if (o1 !== o2 && o3 !== o4) return true;
    return (o1 === 0 && onSegment(a, b, c)) || (o2 === 0 && onSegment(a, b, d))
      || (o3 === 0 && onSegment(c, d, a)) || (o4 === 0 && onSegment(c, d, b));
  }

  /** True when a closed ring of {lat,lng} points (first point not repeated) crosses itself. */
  function ringSelfIntersects(points) {
    var count = points.length;
    if (count < 4) return false;
    for (var i = 0; i < count; i++) {
      for (var j = i + 1; j < count; j++) {
        if (j === i + 1 || (i === 0 && j === count - 1)) continue;
        if (segmentsIntersect(points[i], points[(i + 1) % count], points[j], points[(j + 1) % count])) return true;
      }
    }
    return false;
  }

  /** Approximate area in hectares, using the same spherical formula as the server. */
  function areaHectares(points) {
    if (points.length < 3) return 0;
    var radius = 6378137, sum = 0, rad = Math.PI / 180;
    for (var i = 0; i < points.length; i++) {
      var a = points[i], b = points[(i + 1) % points.length];
      sum += (b.lng - a.lng) * rad * (2 + Math.sin(a.lat * rad) + Math.sin(b.lat * rad));
    }
    return Math.abs(sum * radius * radius / 2) / 10000;
  }

  function round7(value) {
    return Math.round(value * 1e7) / 1e7;
  }

  function toGeoJson(points) {
    var ring = points.map(function (point) { return [round7(point.lng), round7(point.lat)]; });
    ring.push(ring[0].slice());
    return {type: 'Polygon', coordinates: [ring]};
  }

  /** Rings of {lat,lng} for display from a GeoJSON Polygon/MultiPolygon string; [] when empty or unreadable. */
  function parseServiceArea(value) {
    if (typeof value !== 'string' || value.trim() === '') return [];
    var geometry;
    try { geometry = JSON.parse(value); } catch (_) { return []; }
    if (geometry && geometry.type === 'Feature') geometry = geometry.geometry;
    if (!geometry || !Array.isArray(geometry.coordinates)) return [];
    var polygons = geometry.type === 'Polygon' ? [geometry.coordinates] : geometry.type === 'MultiPolygon' ? geometry.coordinates : [];
    var rings = [];
    polygons.forEach(function (polygon) {
      if (!Array.isArray(polygon)) return;
      polygon.forEach(function (ring) {
        if (!Array.isArray(ring)) return;
        var points = [];
        ring.forEach(function (point) {
          var lng = Array.isArray(point) ? finite(point[0]) : null, lat = Array.isArray(point) ? finite(point[1]) : null;
          if (lat !== null && lng !== null && Math.abs(lat) <= 90 && Math.abs(lng) <= 180) points.push({lat: lat, lng: lng});
        });
        if (points.length > 1 && points[0].lat === points[points.length - 1].lat && points[0].lng === points[points.length - 1].lng) points.pop();
        if (points.length >= 3) rings.push(points);
      });
    });
    return rings;
  }

  function mount(document) {
    var configElement = document.getElementById('waterSourceMapConfig');
    var host = document.getElementById('waterSourceMap');
    var latInput = document.getElementById('latitude');
    var lngInput = document.getElementById('longitude');
    var areaInput = document.getElementById('service_area');
    if (!configElement || !host || !latInput || !lngInput || !areaInput) return null;
    var config;
    try { config = JSON.parse(configElement.textContent || '{}'); } catch (_) { config = {}; }
    var bounds = config.bounds || {min_lat: 4, max_lat: 21.5, min_lng: 116, max_lng: 127};
    var maxVertices = Math.max(3, Number(config.maxVertices) || 200);
    var byId = function (id) { return document.getElementById(id); };
    var statusElement = byId('waterSourceMapStatus'), summaryElement = byId('waterAreaSummary');
    var buttons = {draw: byId('waterAreaDraw'), undo: byId('waterAreaUndo'), clear: byId('waterAreaClear'),
      finish: byId('waterAreaFinish'), cancel: byId('waterAreaCancel'), remove: byId('waterAreaRemove')};
    var municipality = byId('municipality_id');
    var map = null, marker = null, areaShapes = [], draftShape = null, drawing = false, draft = [], loaded = false;

    function status(text) { if (statusElement) statusElement.textContent = text; }
    function currentPoint() {
      var lat = finite(latInput.value), lng = finite(lngInput.value);
      return withinBounds(lat, lng, bounds) ? {lat: lat, lng: lng} : null;
    }
    function summarize() {
      if (!summaryElement) return;
      if (drawing) {
        summaryElement.textContent = draft.length + ' of at most ' + maxVertices + ' points placed'
          + (draft.length >= 3 ? ' · about ' + areaHectares(draft).toFixed(2) + ' ha' : '') + '. Finish the area before saving.';
        return;
      }
      var rings = parseServiceArea(areaInput.value);
      summaryElement.textContent = rings.length
        ? 'Service area ready: about ' + areaHectares(rings[0]).toFixed(2) + ' ha' + (rings.length > 1 ? ' (several parts)' : '') + '. The office recalculates the area when you save.'
        : 'No service area recorded. Parcels can only show as served when a service area is drawn.';
    }
    function syncButtons() {
      var ready = !!map;
      if (buttons.draw) { buttons.draw.hidden = drawing; buttons.draw.disabled = !ready; buttons.draw.textContent = parseServiceArea(areaInput.value).length ? 'Redraw service area' : 'Draw service area'; }
      if (buttons.remove) { buttons.remove.hidden = drawing; buttons.remove.disabled = !parseServiceArea(areaInput.value).length; }
      ['undo', 'clear', 'finish', 'cancel'].forEach(function (name) { if (buttons[name]) buttons[name].hidden = !drawing; });
      if (buttons.undo) buttons.undo.disabled = !draft.length;
      if (buttons.clear) buttons.clear.disabled = !draft.length;
      if (buttons.finish) buttons.finish.disabled = draft.length < 3;
      summarize();
    }
    function renderArea() {
      areaShapes.forEach(function (shape) { shape.setMap(null); });
      areaShapes = [];
      if (!map) return;
      parseServiceArea(areaInput.value).forEach(function (ring) {
        areaShapes.push(new root.google.maps.Polygon({map: map, paths: ring, clickable: false, strokeColor: '#1f6fb2', strokeWeight: 2, fillColor: '#3a9bdc', fillOpacity: drawing ? 0.08 : 0.22, zIndex: 1}));
      });
    }
    function renderDraft() {
      if (!map) return;
      if (!draftShape) draftShape = new root.google.maps.Polygon({map: map, clickable: false, strokeColor: '#f2b705', strokeWeight: 3, fillColor: '#f2b705', fillOpacity: 0.18, zIndex: 3});
      draftShape.setPaths(draft.slice());
      draftShape.setMap(drawing ? map : null);
    }
    function placeMarker(point, pan) {
      if (!map) return;
      if (!point) { if (marker) marker.setMap(null); return; }
      if (!marker) {
        marker = new root.google.maps.Marker({map: map, position: point, draggable: true, title: 'Water source location',
          icon: {path: root.google.maps.SymbolPath.CIRCLE, scale: 8, fillColor: '#1f6fb2', fillOpacity: 1, strokeColor: '#ffffff', strokeWeight: 2}});
        marker.addListener('dragend', function (event) { if (event && event.latLng) setPoint(event.latLng.lat(), event.latLng.lng()); });
      }
      marker.setMap(map);
      marker.setPosition(point);
      if (pan) map.panTo(point);
    }
    function setPoint(lat, lng) {
      if (!withinBounds(lat, lng, bounds)) { status('That point is outside the Philippines. Choose a location inside the country.'); return; }
      latInput.value = lat.toFixed(7);
      lngInput.value = lng.toFixed(7);
      placeMarker({lat: lat, lng: lng}, false);
      status('Location set to ' + lat.toFixed(6) + ', ' + lng.toFixed(6) + '. Drag the marker or click again to adjust it.');
    }
    function addVertex(lat, lng) {
      if (!withinBounds(lat, lng, bounds)) { status('That point is outside the Philippines.'); return; }
      if (draft.length >= maxVertices) { status('This service area already has ' + maxVertices + ' points. Finish it or undo a point.'); return; }
      var next = draft.concat([{lat: lat, lng: lng}]);
      if (next.length >= 4 && ringSelfIntersects(next)) { status('That point would make the edges cross. Place it so the outline does not cross itself.'); return; }
      draft = next;
      renderDraft(); syncButtons();
      status('Point ' + draft.length + ' added.' + (draft.length < 3 ? ' Add at least ' + (3 - draft.length) + ' more.' : ' Add more points or finish the area.'));
    }
    function startDrawing() {
      if (!map || drawing) return;
      drawing = true; draft = [];
      renderArea(); renderDraft(); syncButtons();
      status('Drawing the service area: click the map around the land this facility irrigates. Clicks no longer move the location marker.');
    }
    function stopDrawing(message) {
      drawing = false; draft = [];
      renderDraft(); renderArea(); syncButtons();
      if (message) status(message);
    }
    function finishDrawing() {
      if (draft.length < 3) { status('A service area needs at least three points.'); return; }
      if (ringSelfIntersects(draft)) { status('The outline crosses itself. Undo points until the edges no longer cross.'); return; }
      if (areaHectares(draft) * 10000 < 1) { status('The service area is too small to measure. Spread the points further apart.'); return; }
      areaInput.value = JSON.stringify(toGeoJson(draft));
      stopDrawing('Service area finished. Save the record to keep it.');
    }
    function initialView() {
      var point = currentPoint(), rings = parseServiceArea(areaInput.value);
      if (rings.length || point) {
        var box = new root.google.maps.LatLngBounds();
        rings.forEach(function (ring) { ring.forEach(function (p) { box.extend(p); }); });
        if (point) box.extend(point);
        if (rings.length) { map.fitBounds(box, 40); } else { map.setCenter(point); map.setZoom(15); }
        return;
      }
      var centers = config.centers || {}, selected = municipality ? municipality.value : (config.defaultMunicipality || '');
      var center = centers[String(selected)] || null;
      map.setCenter(center || PHILIPPINES);
      map.setZoom(center ? 12 : 6);
    }
    function initialize() {
      if (map || !root.google || !root.google.maps || !root.google.maps.Map) return;
      map = new root.google.maps.Map(host, {mapTypeId: 'hybrid', center: PHILIPPINES, zoom: 6, gestureHandling: 'cooperative',
        streetViewControl: false, clickableIcons: false, fullscreenControl: true});
      map.addListener('click', function (event) {
        if (!event || !event.latLng) return;
        if (drawing) addVertex(event.latLng.lat(), event.latLng.lng());
        else setPoint(event.latLng.lat(), event.latLng.lng());
      });
      initialView();
      placeMarker(currentPoint(), false);
      renderArea(); syncButtons();
      status('Click the map to set the location, or type the latitude and longitude. Use Draw service area to outline the land it irrigates.');
    }
    function failure(message) {
      if (map) return;
      status(message || 'The map could not load. Type the latitude and longitude instead; drawing a service area needs the map.');
      syncButtons();
    }

    buttons.draw && buttons.draw.addEventListener('click', startDrawing);
    buttons.finish && buttons.finish.addEventListener('click', finishDrawing);
    buttons.cancel && buttons.cancel.addEventListener('click', function () { stopDrawing('Drawing cancelled. The previous service area is unchanged.'); });
    buttons.undo && buttons.undo.addEventListener('click', function () { draft.pop(); renderDraft(); syncButtons(); status(draft.length ? 'Last point removed.' : 'All points removed.'); });
    buttons.clear && buttons.clear.addEventListener('click', function () { draft = []; renderDraft(); syncButtons(); status('Points cleared. Click the map to start the outline again.'); });
    buttons.remove && buttons.remove.addEventListener('click', function () {
      areaInput.value = '';
      renderArea(); syncButtons();
      status('Service area removed. Save the record to apply this change.');
    });
    [latInput, lngInput].forEach(function (input) {
      input.addEventListener('change', function () { placeMarker(currentPoint(), true); });
    });
    if (municipality) municipality.addEventListener('change', function () { if (map && !currentPoint() && !parseServiceArea(areaInput.value).length) initialView(); });
    var form = areaInput.form;
    if (form) form.addEventListener('submit', function (event) {
      if (!drawing) return;
      event.preventDefault();
      status('Finish or cancel the service area drawing before saving.');
      if (buttons.finish && !buttons.finish.disabled) buttons.finish.focus();
    });

    syncButtons();
    if (root.google && root.google.maps && root.google.maps.Map) {
      initialize();
    } else if (!config.key) {
      failure('The map is not configured. Type the latitude and longitude instead; drawing a service area needs the map.');
    } else {
      var timer = setTimeout(function () { failure(); }, 15000);
      root.initWaterSourceMap = function () { clearTimeout(timer); loaded = true; initialize(); };
      var previous = root.gm_authFailure;
      root.gm_authFailure = function () { failure(); if (typeof previous === 'function') previous(); };
      var script = document.createElement('script');
      script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(config.key) + '&v=weekly&loading=async&callback=initWaterSourceMap';
      script.async = true;
      script.onerror = function () { clearTimeout(timer); failure(); };
      document.head.appendChild(script);
    }

    return {isDrawing: function () { return drawing; }, isLoaded: function () { return loaded || !!map; }};
  }

  var api = {withinBounds: withinBounds, ringSelfIntersects: ringSelfIntersects, areaHectares: areaHectares,
    toGeoJson: toGeoJson, parseServiceArea: parseServiceArea, mount: mount};
  root.WaterSourceForm = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  if (root.document && root.document.getElementById) {
    if (root.document.readyState === 'loading') root.document.addEventListener('DOMContentLoaded', function () { mount(root.document); });
    else mount(root.document);
  }
})(typeof window !== 'undefined' ? window : globalThis);
