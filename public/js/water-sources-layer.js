/*
 * Water sources layer for the Farmers parcel map (December 10, 2026).
 *
 * Nothing is requested until the "Water sources" toggle is switched on. The
 * request uses the same region/province/municipality workspace parameters as
 * the parcel request, is bounded by the server (500 sources, display-only
 * simplified service areas) and stale responses are aborted or ignored. All
 * record text reaches the page through textContent only.
 *
 * farmers-maps.js calls WaterSourcesLayer.attach({map, maps3d}) once its 3D map
 * exists. The server renders the toggle and #waterSourcesLayerConfig only when
 * the feature is installed and the account may view water sources.
 */
(function (root) {
  'use strict';

  var SVG = 'http://www.w3.org/2000/svg';
  var MAX_SOURCES = 500;
  var MAX_POINTS = 45000;
  var BOUNDS = {min_lat: 4, max_lat: 21.5, min_lng: 116, max_lng: 127};
  var TYPE_COLORS = {
    small_water_impounding: '#1f6fb2',
    small_diversion_dam: '#0e7c86',
    small_farm_reservoir: '#3a9bdc',
    shallow_tube_well: '#6a4c93',
    pump_irrigation: '#c46a0a',
    communal_irrigation: '#2f8a50',
    national_irrigation: '#17643a',
    other: '#5f6b66'
  };
  var STATUSES = {functional: 'Functional', needs_repair: 'Needs repair', not_functional: 'Not functional', planned: 'Planned'};
  var MUTED = '#8a9890';

  function text(value, fallback, max) {
    var result = typeof value === 'string' ? value.trim() : '';
    return result === '' ? fallback : result.slice(0, max || 160);
  }

  function colorFor(source) {
    return TYPE_COLORS[source && source.type] || TYPE_COLORS.other;
  }

  function hexToRgba(hex, alpha) {
    var value = /^#[0-9a-f]{6}$/i.test(hex) ? hex.slice(1) : '5f6b66';
    return 'rgba(' + parseInt(value.slice(0, 2), 16) + ',' + parseInt(value.slice(2, 4), 16) + ',' + parseInt(value.slice(4, 6), 16) + ',' + alpha + ')';
  }

  function coordinate(lat, lng) {
    return Number.isFinite(lat) && Number.isFinite(lng) && lat >= BOUNDS.min_lat && lat <= BOUNDS.max_lat
      && lng >= BOUNDS.min_lng && lng <= BOUNDS.max_lng;
  }

  /** Validates and normalizes a map response; throws on anything unexpected. */
  function validate(data) {
    var invalid = new Error('Water source data could not be read. Reload the map and try again.');
    if (!data || !Array.isArray(data.sources) || data.sources.length > MAX_SOURCES) throw invalid;
    var points = 0, seen = new Set();
    return data.sources.map(function (source) {
      if (!source || !Number.isInteger(source.id) || seen.has(source.id)) throw invalid;
      seen.add(source.id);
      var lat = Number(source.lat), lng = Number(source.lng);
      if (!coordinate(lat, lng)) throw invalid;
      var polygons = Array.isArray(source.service_area) ? source.service_area : [];
      var areas = polygons.map(function (polygon) {
        if (!Array.isArray(polygon) || !polygon.length) throw invalid;
        return polygon.map(function (ring) {
          if (!Array.isArray(ring) || ring.length < 3 || ring.length > 1000) throw invalid;
          points += ring.length;
          return ring.map(function (pair) {
            var pointLat = Array.isArray(pair) ? Number(pair[0]) : NaN, pointLng = Array.isArray(pair) ? Number(pair[1]) : NaN;
            if (!coordinate(pointLat, pointLng)) throw invalid;
            return {lat: pointLat, lng: pointLng};
          });
        });
      });
      if (points > MAX_POINTS) throw invalid;
      var area = source.service_area_ha === null || source.service_area_ha === undefined ? null : Number(source.service_area_ha);
      return {
        id: source.id,
        name: text(source.name, 'Unnamed water source', 150),
        type: Object.prototype.hasOwnProperty.call(TYPE_COLORS, source.type) ? source.type : 'other',
        typeLabel: text(source.type_label, 'Water source', 80),
        status: Object.prototype.hasOwnProperty.call(STATUSES, source.status) ? source.status : 'functional',
        statusLabel: text(source.status_label, STATUSES[source.status] || 'Status not recorded', 40),
        serving: source.serving !== false,
        barangay: text(source.barangay, '', 150),
        municipality: text(source.municipality, '', 150),
        lat: lat, lng: lng,
        areaHa: Number.isFinite(area) && area >= 0 ? area : null,
        areas: areas
      };
    });
  }

  /** Data model: one bounded request per switch-on; switching off invalidates late responses. */
  function create(options) {
    var revision = 0, controller = null;
    var off = function () { return {status: 'off', sources: [], total: 0, truncated: false, areasTruncated: false, error: ''}; };
    var state = off();
    function notify() { if (typeof options.onChange === 'function') options.onChange(state); }
    async function load(enabled) {
      if (!enabled) {
        revision++;
        if (controller) controller.abort();
        controller = null;
        if (state.status !== 'off') { state = off(); notify(); }
        return;
      }
      if (state.status === 'loading' || state.status === 'ready') return;
      var current = ++revision;
      if (controller) controller.abort();
      controller = typeof AbortController === 'function' ? new AbortController() : null;
      state = {status: 'loading', sources: [], total: 0, truncated: false, areasTruncated: false, error: ''};
      notify();
      try {
        var response = await options.fetch(options.url, {headers: {Accept: 'application/json'}, credentials: 'same-origin',
          signal: controller ? controller.signal : undefined});
        if (current !== revision) return;
        if (!response || !response.ok) {
          var code = response ? response.status : 0;
          throw new Error(code === 401 || code === 419 ? 'Your session ended. Sign in again.'
            : code === 429 ? 'Too many map requests. Wait a minute, then turn the layer on again.'
            : 'Water sources could not load. Turn the layer off and on to retry.');
        }
        var data = await response.json();
        if (current !== revision) return;
        var sources = validate(data);
        state = {status: 'ready', sources: sources, total: Number(data.total) || sources.length,
          truncated: !!data.truncated, areasTruncated: !!data.areas_truncated, error: ''};
      } catch (error) {
        if (current !== revision || (error && error.name === 'AbortError')) return;
        state = {status: 'error', sources: [], total: 0, truncated: false, areasTruncated: false,
          error: (error && error.message) || 'Water sources could not load. Turn the layer off and on to retry.'};
      }
      notify();
    }
    return {load: load, get state() { return state; }};
  }

  /** Plain-text rows for the information card. */
  function describe(source) {
    var rows = [['Type', source.typeLabel], ['Status', source.statusLabel + (source.serving ? '' : ' (not currently serving)')]];
    rows.push(['Barangay', source.barangay || 'Not recorded']);
    if (source.municipality) rows.push(['Municipality', source.municipality]);
    rows.push(['Service area', source.areaHa === null ? 'Not mapped' : source.areaHa.toFixed(2) + ' ha']);
    return rows;
  }

  function statusText(state) {
    if (state.status === 'loading') return 'Loading water sources…';
    if (state.status === 'error') return state.error;
    if (state.status !== 'ready') return '';
    if (!state.sources.length) return 'No water sources are recorded for this map area.';
    var areas = state.sources.filter(function (source) { return source.areas.length; }).length;
    var message = state.sources.length + ' water ' + (state.sources.length === 1 ? 'source' : 'sources') + ' shown, '
      + areas + ' with a mapped service area. Select a marker for details.';
    if (state.truncated) message += ' Showing the first ' + state.sources.length + ' of ' + state.total + '; choose a municipality to see the rest.';
    if (state.areasTruncated) message += ' Some service areas are hidden to keep the map responsive.';
    return message;
  }

  function renderCard(document, source, onClose) {
    var card = document.createElement('section');
    card.className = 'water-source-card';
    card.setAttribute('aria-label', 'Water source details');
    var head = document.createElement('div');
    head.className = 'water-source-card-head';
    var title = document.createElement('strong');
    title.textContent = source.name;
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'water-source-card-close';
    close.setAttribute('aria-label', 'Close water source details');
    close.textContent = '×';
    close.addEventListener('click', function () { if (typeof onClose === 'function') onClose(); });
    head.appendChild(title);
    head.appendChild(close);
    card.appendChild(head);
    var list = document.createElement('dl');
    describe(source).forEach(function (row) {
      var item = document.createElement('div'), term = document.createElement('dt'), value = document.createElement('dd');
      term.textContent = row[0];
      value.textContent = row[1];
      item.appendChild(term);
      item.appendChild(value);
      list.appendChild(item);
    });
    card.appendChild(list);
    if (!source.serving) {
      var note = document.createElement('p');
      note.className = 'water-source-card-note';
      note.textContent = 'Recorded as ' + source.statusLabel.toLowerCase() + ': parcels in its service area may not receive water.';
      card.appendChild(note);
    }
    return card;
  }

  function markerTemplate(document, source) {
    var template = document.createElement('template');
    var svg = document.createElementNS(SVG, 'svg');
    var serving = source.serving && source.status === 'functional';
    var fill = source.serving ? colorFor(source) : MUTED;
    svg.setAttribute('width', '28');
    svg.setAttribute('height', '28');
    svg.setAttribute('viewBox', '0 0 28 28');
    var circle = document.createElementNS(SVG, 'circle');
    [['cx', '14'], ['cy', '14'], ['r', '11'], ['fill', fill], ['fill-opacity', source.serving ? '1' : '0.7'], ['stroke', '#ffffff'], ['stroke-width', '2.5']]
      .forEach(function (pair) { circle.setAttribute(pair[0], pair[1]); });
    if (source.status === 'planned') circle.setAttribute('stroke-dasharray', '3 2');
    var drop = document.createElementNS(SVG, 'path');
    drop.setAttribute('d', 'M14 7s4.6 5 4.6 8.4a4.6 4.6 0 0 1-9.2 0C9.4 12 14 7 14 7Z');
    drop.setAttribute('fill', '#ffffff');
    drop.setAttribute('fill-opacity', serving ? '1' : '0.8');
    svg.appendChild(circle);
    svg.appendChild(drop);
    if (source.status === 'needs_repair' || source.status === 'not_functional') {
      var flag = document.createElementNS(SVG, 'circle');
      [['cx', '22'], ['cy', '6'], ['r', '4'], ['fill', source.status === 'needs_repair' ? '#d58a20' : '#b54747'], ['stroke', '#ffffff'], ['stroke-width', '1.5']]
        .forEach(function (pair) { flag.setAttribute(pair[0], pair[1]); });
      svg.appendChild(flag);
    }
    template.content.appendChild(svg);
    return template;
  }

  /* ---------- Page controller (browser only) ---------- */
  var page = null;

  function setupPage(document) {
    var toggle = document.getElementById('toggleWaterSources');
    var configElement = document.getElementById('waterSourcesLayerConfig');
    if (!toggle || !configElement) return null;
    var config;
    try { config = JSON.parse(configElement.textContent || '{}'); } catch (_) { return null; }
    if (typeof config.url !== 'string' || config.url === '') return null;
    var statusElement = document.getElementById('waterSourcesStatus');
    var context = null, overlays = [], card = null;

    function setStatus(message) {
      if (!statusElement) return;
      statusElement.textContent = message;
      statusElement.hidden = message === '';
    }
    function closeCard() {
      if (card && card.parentNode) card.parentNode.removeChild(card);
      card = null;
    }
    function showCard(source) {
      closeCard();
      var stage = document.getElementById('farmersMap');
      stage = stage && stage.parentNode ? stage.parentNode : null;
      if (!stage) return;
      card = renderCard(document, source, closeCard);
      stage.appendChild(card);
      var button = card.querySelector('button');
      if (button) button.focus();
    }
    function clear() {
      overlays.forEach(function (element) { if (element && element.remove) element.remove(); });
      overlays = [];
      closeCard();
    }
    function draw(state) {
      clear();
      if (!context || state.status !== 'ready') return;
      var maps3d = context.maps3d, map = context.map;
      var mode = maps3d.AltitudeMode ? maps3d.AltitudeMode.CLAMP_TO_GROUND : undefined;
      var Marker = maps3d.Marker3DInteractiveElement || maps3d.Marker3DElement;
      state.sources.forEach(function (source) {
        var color = source.serving ? colorFor(source) : MUTED;
        source.areas.forEach(function (polygon) {
          if (!maps3d.Polygon3DElement) return;
          var options = {path: polygon[0], strokeColor: color, strokeWidth: 2,
            fillColor: hexToRgba(color, source.serving ? 0.16 : 0.06), altitudeMode: mode, drawsOccludedSegments: true, zIndex: 2};
          if (polygon.length > 1) options.innerPaths = polygon.slice(1);
          var shape = new maps3d.Polygon3DElement(options);
          map.append(shape);
          overlays.push(shape);
        });
        if (!Marker) return;
        var marker = new Marker({position: {lat: source.lat, lng: source.lng}, altitudeMode: mode, sizePreserved: true,
          drawsWhenOccluded: true, zIndex: 25});
        marker.title = source.name;
        marker.replaceChildren(markerTemplate(document, source));
        if (maps3d.Marker3DInteractiveElement && marker instanceof maps3d.Marker3DInteractiveElement) {
          marker.addEventListener('gmp-click', function (event) {
            if (event && typeof event.stopPropagation === 'function') event.stopPropagation();
            showCard(source);
          });
        }
        map.append(marker);
        overlays.push(marker);
      });
    }

    var model = create({url: config.url, fetch: root.fetch.bind(root), onChange: function (state) {
      setStatus(statusText(state));
      draw(state);
    }});
    toggle.addEventListener('change', function () {
      if (!context) {
        setStatus(toggle.checked ? 'Water sources will appear when the map finishes loading.' : '');
        return;
      }
      model.load(toggle.checked);
    });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && card) closeCard(); });

    return {
      attach: function (next) {
        if (!next || !next.map || !next.maps3d || context) return;
        context = next;
        if (toggle.checked) model.load(true);
      }
    };
  }

  function attach(context) {
    if (!page && root.document) page = setupPage(root.document);
    if (page) page.attach(context);
  }

  var api = {create: create, validate: validate, describe: describe, statusText: statusText, renderCard: renderCard,
    markerTemplate: markerTemplate, colorFor: colorFor, attach: attach};
  root.WaterSourcesLayer = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  if (root.document && root.document.getElementById) {
    var start = function () { if (!page) page = setupPage(root.document); };
    if (root.document.readyState === 'loading') root.document.addEventListener('DOMContentLoaded', start);
    else start();
  }
})(typeof window !== 'undefined' ? window : globalThis);
