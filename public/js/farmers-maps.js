/*
 * Farmer plotting workspace.
 *
 * Extracted from resources/views/farmers/partials/maps-scripts.blade.php so this is
 * a real JavaScript file: editors and linters can read it, it is diffable, and the
 * template compiler can no longer swallow part of it.
 *
 * It was two sequential <script> blocks, the Maps API bootstrap and the workspace
 * itself, and they are concatenated here in the same order. It stays a classic
 * script rather than an ES module so the var declarations shared between those two
 * blocks, and the window.__* functions this file exports to the rest of the page,
 * keep behaving exactly as before.
 *
 * Everything the server decides arrives on window.__* from the config block in
 * resources/views/farmers/maps.blade.php. There are no server values in this file.
 */

  var GOOGLE_MAPS_API_KEY = window.__gmapsApiKey || "";
  var GOOGLE_MAPS_MAP_ID  = window.__gmapsMapId  || "YOUR_REAL_MAP_ID_HERE";

  (function (g) {
    var h, a, k,
      p = "The Google Maps JavaScript API",
      c = "google",
      l = "importLibrary",
      q = "__ib__",
      m = document,
      b = window;

    b = b[c] || (b[c] = {});
    var d = b.maps || (b.maps = {});
    var r = d.__libset || (d.__libset = {});
    var e = new URLSearchParams();

    function addLib(lib) { if (lib) r[lib] = true; }

    function u() {
      if (h) return h;
      h = new Promise(function (resolve, reject) {
        a = m.createElement("script");
        var libs = Object.keys(r).join(",");
        e.set("libraries", libs);

        for (k in g) {
          e.set(k.replace(/[A-Z]/g, function (t) { return "_" + t[0].toLowerCase(); }), g[k]);
        }

        e.set("callback", c + ".maps." + q);
        a.src = "https://maps." + c + "apis.com/maps/api/js?" + e.toString();
        var timeout = setTimeout(function () { reject(Error(p + " timed out.")); }, 20000);
        d[q] = function () { clearTimeout(timeout); resolve(); };
        a.onerror = function () { clearTimeout(timeout); reject(Error(p + " could not load.")); };

        var nonceEl = m.querySelector("script[nonce]");
        a.nonce = nonceEl ? nonceEl.nonce : "";
        m.head.appendChild(a);
      });

      return h;
    }

    if (!d[l]) {
      d[l] = function () {
        var args = arguments;
        addLib(args[0]);
        return u().then(function () {
          return d[l].apply(d, args);
        });
      };
    } else {
      console.warn(p + " only loads once. Ignoring:", g);
    }
  })({
    key: GOOGLE_MAPS_API_KEY,
    v: "beta",
    mapIds: GOOGLE_MAPS_MAP_ID
  });

  (function () {
    var toastTimer = null;

    function showToast(msg, kind) {
      var el = document.getElementById('mapToast');
      if (!el) return;

      el.className = 'map-toast is-show' + (kind ? (' is-' + kind) : '');
      el.textContent = msg;

      if (toastTimer) clearTimeout(toastTimer);
      toastTimer = setTimeout(function () {
        el.className = 'map-toast';
        el.textContent = '';
      }, 2600);
    }

    function setText(id, value) {
      var el = document.getElementById(id);
      if (el) el.textContent = (value == null || value === '') ? '—' : String(value);
    }

    function setHref(id, href) {
      var el = document.getElementById(id);
      if (el) el.setAttribute('href', href || '#');
    }

    window.__mapToast = showToast;
    window.__mapUiSetText = setText;
    window.__mapUiSetHref = setHref;

function bindButtons() {
  var btnFit = document.getElementById('recenterMapBtn');
  if (btnFit) btnFit.addEventListener('click', function () {
    if (typeof window.__fit3dToAllPlots === "function") {
      window.__fit3dToAllPlots();
    }
  });

  var btnReset = document.getElementById('resetMapBtn');
  if (btnReset) btnReset.addEventListener('click', function () {
    if (typeof window.__reset3dMap === "function") {
      window.__reset3dMap();
    }
  });

  var btnClear = document.getElementById('clearSelectionBtn');
  if (btnClear) btnClear.addEventListener('click', function () {
    if (typeof window.__clearFarmerSelection === "function") {
      window.__clearFarmerSelection();
    }
  });

  var btnFocus = document.getElementById('focusSelectedBtn');
  if (btnFocus) btnFocus.addEventListener('click', function () {
    if (typeof window.__focusSelectedFarmer === "function") {
      window.__focusSelectedFarmer();
    }
  });

 var btnDownloadAll = document.getElementById('downloadAllPlotsBtn');
if (btnDownloadAll) {
  btnDownloadAll.addEventListener('click', function () {
    if (typeof window.__handleDownloadAllPlots === 'function') {
      window.__handleDownloadAllPlots();
    } else if (typeof window.__mapToast === 'function') {
      window.__mapToast('Map is still loading… try again in a moment.', 'warn');
    }
  });
  }

  var btnAllParcels = document.getElementById('parcelFocusResetBtn');
  if (btnAllParcels) btnAllParcels.addEventListener('click', function () {
    if (typeof window.__showAllMunicipalParcels === "function") {
      window.__showAllMunicipalParcels();
    }
  });

  var tPlots = document.getElementById('togglePlots');
  if (tPlots) tPlots.addEventListener('change', function () {
    if (typeof window.__applyPlotVisibility === "function") {
      window.__applyPlotVisibility();
    }
    if (typeof window.__setPlotsLoadingEnabled === "function") {
      window.__setPlotsLoadingEnabled(!!tPlots.checked);
    }
  });

  var tGeofence = document.getElementById('toggleMunicipalityGeofence');
  if (tGeofence) tGeofence.addEventListener('change', function () {
    if (typeof window.__applyMunicipalityGeofenceVisibility === 'function') {
      window.__applyMunicipalityGeofenceVisibility();
    }
  });

  var downloadMunicipalityMap = document.getElementById('downloadMunicipalityMapBtn');
  if (downloadMunicipalityMap) downloadMunicipalityMap.addEventListener('click', async function () {
    var url = window.__municipalitySnapshotDataUrl;
    if (!url || !window.MunicipalitySnapshotExport) {
      if (typeof window.__mapToast === 'function') {
        window.__mapToast('Select a municipality with an active boundary first.', 'warn');
      }
      return;
    }

    var originalLabel = downloadMunicipalityMap.textContent;
    downloadMunicipalityMap.disabled = true;
    downloadMunicipalityMap.textContent = 'Preparing map…';

    try {
      var response = await fetch(url, { headers: { Accept: 'application/json' } });
      var payload = await response.json();
      if (!response.ok) throw new Error(payload.message || 'Could not load the municipality map.');
      await window.MunicipalitySnapshotExport.download(payload, window.__csrfToken || '');
      if (typeof window.__mapToast === 'function') {
        window.__mapToast('Municipality map downloaded.', 'ok');
      }
    } catch (error) {
      console.error(error);
      if (typeof window.__mapToast === 'function') {
        window.__mapToast(error.message || 'Municipality map download failed.', 'bad');
      }
    } finally {
      downloadMunicipalityMap.textContent = originalLabel;
      downloadMunicipalityMap.disabled = false;
    }
  });
}
    document.addEventListener('DOMContentLoaded', function () {
      bindButtons();
      var workspace = document.getElementById('farmerMapWorkspace');
      var startup = null;
      var visibilityObserver = null;
      var ready = false;

      // Start when the map is visible; reopening a disclosure reuses the same load.
      window.__startFarmerMap = function () {
        if (startup) {
          if (ready) window.ReusableGoogleMap?.report('farmers-3d', 'reused');
          return startup;
        }
        if (visibilityObserver) visibilityObserver.disconnect();
        if (workspace) workspace.open = true;
        startup = initFarmersMap3D().then(function () { ready = true; return true; }).catch(function (error) {
          console.error(error);
          var statusEl = document.getElementById('mapStatus');
          var statusSmall = document.getElementById('mapStatusSmall');
          if (statusEl) statusEl.textContent = 'Map unavailable';
          if (statusSmall) statusSmall.textContent = 'Check your connection and reload to try again. You can still use the registry.';
          var retry = document.getElementById('mapReloadBtn');
          if (retry) retry.hidden = false;
          var mapLabelsButton = document.getElementById('toggleFarmerMapLabels');
          if (mapLabelsButton) mapLabelsButton.disabled = true;
          showToast('The map could not load. Your registry remains available.', 'bad');
          return false;
        });
        return startup;
      };
      document.getElementById('mapReloadBtn')?.addEventListener('click', function () {
        window.location.hash = 'farmersMapModule';
        window.location.reload();
      });
      if (workspace) {
        function startWhenVisible() {
          if (!workspace.open) return;
          if (startup) { window.__startFarmerMap(); return; }
          if (!window.IntersectionObserver) { window.__startFarmerMap(); return; }
          if (visibilityObserver) return;
          visibilityObserver = new window.IntersectionObserver(function (entries) {
            if (workspace.open && entries.some(function (entry) { return entry.isIntersecting; })) window.__startFarmerMap();
          }, {rootMargin: '100px'});
          visibilityObserver.observe(document.getElementById('farmersMap') || workspace);
        }
        workspace.addEventListener('toggle', startWhenVisible);
        startWhenVisible();
      } else {
        window.__startFarmerMap();
      }
    });
  })();

  async function initFarmersMap3D() {
function buildCornerHandleElement(isSelected) {
  var el = document.createElement('div');
  el.style.width = '18px';
  el.style.height = '18px';
  el.style.position = 'relative';
  el.style.boxSizing = 'border-box';
  el.style.border = '1.5px solid rgba(255,255,255,0.98)';
  el.style.background = 'rgba(255,255,255,0.06)';
  el.style.borderRadius = '2px';
  el.style.pointerEvents = 'auto';
  el.style.boxShadow = isSelected
    ? '0 0 0 2px rgba(59,130,246,0.35), 0 1px 6px rgba(0,0,0,0.35)'
    : '0 1px 4px rgba(0,0,0,0.28)';

  function makeLine(styles) {
    var line = document.createElement('span');
    line.style.position = 'absolute';
    for (var key in styles) line.style[key] = styles[key];
    return line;
  }

  var lineColor = isSelected ? '#60a5fa' : '#ffffff';

  el.appendChild(makeLine({
    left: '2px',
    right: '2px',
    top: '50%',
    height: '1px',
    background: lineColor,
    transform: 'translateY(-50%)'
  }));

  el.appendChild(makeLine({
    top: '2px',
    bottom: '2px',
    left: '50%',
    width: '1px',
    background: lineColor,
    transform: 'translateX(-50%)'
  }));

  return el;
}


function buildCornerHandleTemplate(isSelected) {
  var tpl = document.createElement('template');
  tpl.content.appendChild(buildCornerHandleElement(isSelected));
  return tpl;
}
  // =========================
// KMZ / KML IMPORT FOR 3D MAP
// =========================

function getKmzImportBtn() {
  return document.getElementById('importKmzBtn');
}

function getKmzFileInput() {
  return document.getElementById('kmzFileInput');
}

function bindKmzImport() {
  var btn = getKmzImportBtn();
  var input = getKmzFileInput();

  if (!btn) {
    console.warn('KMZ import button #importKmzBtn not found.');
    return;
  }

  if (!input) {
    console.warn('KMZ file input #kmzFileInput not found.');
    return;
  }

  btn.addEventListener('click', function () {
    if (!selectedFarmerId) {
      toast('Select a farmer first before importing KMZ.', 'warn');
      return;
    }

    input.value = '';
    input.click();
  });

  input.addEventListener('change', async function (e) {
    var file = e.target && e.target.files ? e.target.files[0] : null;
    if (!file) return;

    try {
      await importKmzOrKmlToSelectedFarmer(file);
    } catch (err) {
      console.error(err);
      toast(err && err.message ? err.message : 'KMZ import failed.', 'bad');
      setStatus('KMZ import failed.', '');
    } finally {
      input.value = '';
    }
  });
}

function pointEquals(a, b) {
  return Math.abs(Number(a.lat) - Number(b.lat)) < 1e-10 &&
         Math.abs(Number(a.lng) - Number(b.lng)) < 1e-10;
}

function orientation(a, b, c) {
  var v = (Number(b.lng) - Number(a.lng)) * (Number(c.lat) - Number(a.lat)) -
          (Number(b.lat) - Number(a.lat)) * (Number(c.lng) - Number(a.lng));

  if (Math.abs(v) < 1e-12) return 0;
  return v > 0 ? 1 : 2;
}

function onSegment(a, p, b) {
  return (
    Math.min(Number(a.lng), Number(b.lng)) - 1e-12 <= Number(p.lng) &&
    Number(p.lng) <= Math.max(Number(a.lng), Number(b.lng)) + 1e-12 &&
    Math.min(Number(a.lat), Number(b.lat)) - 1e-12 <= Number(p.lat) &&
    Number(p.lat) <= Math.max(Number(a.lat), Number(b.lat)) + 1e-12
  );
}

function segmentsIntersect(a1, a2, b1, b2) {
  // ignore shared endpoints so touching your own corner does not count as overlap
  if (pointEquals(a1, b1) || pointEquals(a1, b2) || pointEquals(a2, b1) || pointEquals(a2, b2)) {
    return false;
  }

  var o1 = orientation(a1, a2, b1);
  var o2 = orientation(a1, a2, b2);
  var o3 = orientation(b1, b2, a1);
  var o4 = orientation(b1, b2, a2);

  if (o1 !== o2 && o3 !== o4) return true;

  if (o1 === 0 && onSegment(a1, b1, a2)) return true;
  if (o2 === 0 && onSegment(a1, b2, a2)) return true;
  if (o3 === 0 && onSegment(b1, a1, b2)) return true;
  if (o4 === 0 && onSegment(b1, a2, b2)) return true;

  return false;
}

function pointInPolygon(point, ring) {
  ring = openRing(ring);
  if (!ring || ring.length < 3) return false;

  var x = Number(point.lng);
  var y = Number(point.lat);
  var inside = false;

  for (var i = 0, j = ring.length - 1; i < ring.length; j = i++) {
    var xi = Number(ring[i].lng), yi = Number(ring[i].lat);
    var xj = Number(ring[j].lng), yj = Number(ring[j].lat);

    var intersect = ((yi > y) !== (yj > y)) &&
      (x < ((xj - xi) * (y - yi)) / ((yj - yi) || 1e-12) + xi);

    if (intersect) inside = !inside;
  }

  return inside;
}

function getClosedEdges(ring) {
  var pts = openRing(ring);
  var edges = [];
  if (!pts || pts.length < 2) return edges;

  for (var i = 0; i < pts.length; i++) {
    edges.push([pts[i], pts[(i + 1) % pts.length]]);
  }

  return edges;
}

function polygonEdgesIntersect(ringA, ringB) {
  var edgesA = getClosedEdges(ringA);
  var edgesB = getClosedEdges(ringB);

  for (var i = 0; i < edgesA.length; i++) {
    for (var j = 0; j < edgesB.length; j++) {
      if (segmentsIntersect(edgesA[i][0], edgesA[i][1], edgesB[j][0], edgesB[j][1])) {
        return true;
      }
    }
  }

  return false;
}

function lineIntersectsPolygon(a, b, ring) {
  var edges = getClosedEdges(ring);

  for (var i = 0; i < edges.length; i++) {
    if (segmentsIntersect(a, b, edges[i][0], edges[i][1])) {
      return true;
    }
  }

  return false;
}

function polygonsOverlap(ringA, ringB) {
  var a = openRing(ringA);
  var b = openRing(ringB);

  if (!a.length || !b.length) return false;

  if (polygonEdgesIntersect(a, b)) return true;
  if (pointInPolygon(a[0], b)) return true;
  if (pointInPolygon(b[0], a)) return true;

  return false;
}

function getOtherSavedPlotsForCollisionCheck() {
  var out = [];

  plotsCacheByFarmerId.forEach(function (plots, farmerId) {
    if (!Array.isArray(plots)) return;

    for (var i = 0; i < plots.length; i++) {
      var pl = plots[i];
      if (!pl) continue;

      if (editingPlotId && String(pl.id) === String(editingPlotId)) {
        continue;
      }

      var ring = normalizePolygonRing(pl.polygon_json || pl.polygon || pl.polygonJson);
      if (!ring || ring.length < 3) continue;

      out.push({
        plotId: String(pl.id),
        farmerId: String(farmerId),
        name: pl.name || ('Plot #' + pl.id),
        ring: openRing(ring)
      });
    }
  });

  return out;
}

function findDraftOverlap(candidateVertices) {
  var pts = openRing(candidateVertices);
  if (!pts || pts.length < 2) return null;

  var others = getOtherSavedPlotsForCollisionCheck();

  for (var i = 0; i < others.length; i++) {
    var other = others[i];
    var ring = other.ring;

    // only a line so far (point 1 -> point 2)
    if (pts.length === 2) {
      if (
        lineIntersectsPolygon(pts[0], pts[1], ring) ||
        pointInPolygon(pts[0], ring) ||
        pointInPolygon(pts[1], ring)
      ) {
        return other;
      }
      continue;
    }

    // 3+ points: treat as polygon draft
    if (polygonsOverlap(pts, ring)) {
      return other;
    }
  }

  return null;
}

function canUseDraftVertices(candidateVertices, silent) {
  var hit = findDraftOverlap(candidateVertices);
  if (!hit) return true;

  if (!silent) {
    toast('This draft overlaps with existing ' + hit.name + '. Move it away from the other plot.', 'warn');
    setStatus('Overlap detected', 'Draft cannot overlap another saved plot.');
  }

  return false;
}

function stripXmlNs(tagName) {
  return String(tagName || '').replace(/^.*:/, '');
}

function firstDirectChildByTag(parent, tagName) {
  if (!parent) return null;
  var nodes = parent.children || [];
  tagName = String(tagName || '').toLowerCase();

  for (var i = 0; i < nodes.length; i++) {
    if (stripXmlNs(nodes[i].tagName).toLowerCase() === tagName) {
      return nodes[i];
    }
  }
  return null;
}

function childText(parent, tagName) {
  var node = firstDirectChildByTag(parent, tagName);
  return node ? String(node.textContent || '').trim() : '';
}

function parseKmlColorToHex(kmlColor, fallback) {
  fallback = fallback || '#22c55e';
  var s = String(kmlColor || '').trim();

  // KML color format: aabbggrr
  if (!/^[0-9a-fA-F]{8}$/.test(s)) return fallback;

  var bb = s.slice(2, 4);
  var gg = s.slice(4, 6);
  var rr = s.slice(6, 8);

  return ('#' + rr + gg + bb).toLowerCase();
}

function parseCoordinatesBlock(text) {
  text = String(text || '').trim();
  if (!text) return [];

  var out = [];
  var chunks = text.split(/\s+/);

  for (var i = 0; i < chunks.length; i++) {
    var p = chunks[i].split(',');
    if (p.length < 2) continue;

    var lng = parseFloat(p[0]);
    var lat = parseFloat(p[1]);

    if (!isFinite(lat) || !isFinite(lng)) continue;
    out.push({ lat: lat, lng: lng });
  }

  // remove duplicate closing point before save
  if (out.length > 1) {
    var a = out[0];
    var b = out[out.length - 1];
    if (Math.abs(a.lat - b.lat) < 1e-10 && Math.abs(a.lng - b.lng) < 1e-10) {
      out.pop();
    }
  }

  return out;
}

function parseOuterBoundaryPolygon(polygonNode) {
  if (!polygonNode) return [];

  var outer = null;
  var kids = polygonNode.getElementsByTagName('*');
  for (var i = 0; i < kids.length; i++) {
    if (stripXmlNs(kids[i].tagName).toLowerCase() === 'outerboundaryis') {
      outer = kids[i];
      break;
    }
  }
  if (!outer) return [];

  var coordsNode = null;
  var outerKids = outer.getElementsByTagName('*');
  for (var j = 0; j < outerKids.length; j++) {
    if (stripXmlNs(outerKids[j].tagName).toLowerCase() === 'coordinates') {
      coordsNode = outerKids[j];
      break;
    }
  }

  if (!coordsNode) return [];
  return parseCoordinatesBlock(coordsNode.textContent || '');
}

function buildKmlStyleLookup(xmlDoc) {
  var styleById = new Map();
  var styleMapById = new Map();

  var all = xmlDoc.getElementsByTagName('*');
  for (var i = 0; i < all.length; i++) {
    var tag = stripXmlNs(all[i].tagName).toLowerCase();

    if (tag === 'style') {
      var id = all[i].getAttribute('id');
      if (!id) continue;

      var polyColor = '';
      var lineColor = '';

      var descendants = all[i].getElementsByTagName('*');
      for (var j = 0; j < descendants.length; j++) {
        var dtag = stripXmlNs(descendants[j].tagName).toLowerCase();

        if (dtag === 'polystyle') {
          polyColor = childText(descendants[j], 'color') || polyColor;
        }
        if (dtag === 'linestyle') {
          lineColor = childText(descendants[j], 'color') || lineColor;
        }
      }

      styleById.set('#' + id, {
        line: parseKmlColorToHex(lineColor, ''),
        poly: parseKmlColorToHex(polyColor, '')
      });
    }

    if (tag === 'stylemap') {
      var mapId = all[i].getAttribute('id');
      if (!mapId) continue;

      var normalUrl = '';
      var pairs = all[i].getElementsByTagName('*');
      for (var k = 0; k < pairs.length; k++) {
        if (stripXmlNs(pairs[k].tagName).toLowerCase() !== 'pair') continue;
        var key = childText(pairs[k], 'key');
        var styleUrl = childText(pairs[k], 'styleUrl');
        if (key === 'normal' && styleUrl) {
          normalUrl = styleUrl;
          break;
        }
      }

      if (normalUrl) {
        styleMapById.set('#' + mapId, normalUrl);
      }
    }
  }

  return {
    resolve: function (styleUrl) {
      var url = String(styleUrl || '').trim();
      if (!url) return '#22c55e';

      if (styleMapById.has(url)) {
        url = styleMapById.get(url);
      }

      var style = styleById.get(url);
      if (!style) return '#22c55e';

      return style.line || style.poly || '#22c55e';
    }
  };
}

function extractKmlPolygons(xmlText) {
  var parser = new DOMParser();
  var xmlDoc = parser.parseFromString(xmlText, 'application/xml');

  var parseError = xmlDoc.getElementsByTagName('parsererror');
  if (parseError && parseError.length) {
    throw new Error('The KMZ/KML file could not be parsed.');
  }

  var styleLookup = buildKmlStyleLookup(xmlDoc);
  var placemarks = xmlDoc.getElementsByTagName('*');
  var imported = [];

  for (var i = 0; i < placemarks.length; i++) {
    if (stripXmlNs(placemarks[i].tagName).toLowerCase() !== 'placemark') continue;

    var placemark = placemarks[i];
    var placeName = childText(placemark, 'name') || ('Imported Plot ' + (imported.length + 1));
    var styleUrl = childText(placemark, 'styleUrl');
    var colorHex = styleLookup.resolve(styleUrl);

    var descendants = placemark.getElementsByTagName('*');
    var polygonCountForPlacemark = 0;

    for (var j = 0; j < descendants.length; j++) {
      if (stripXmlNs(descendants[j].tagName).toLowerCase() !== 'polygon') continue;

      var ring = parseOuterBoundaryPolygon(descendants[j]);
      if (!ring || ring.length < 3) continue;

      polygonCountForPlacemark++;

      imported.push({
        name: polygonCountForPlacemark > 1 ? (placeName + ' ' + polygonCountForPlacemark) : placeName,
        color: colorHex || '#22c55e',
        polygon: ring
      });
    }
  }

  return imported;
}

async function readKmzOrKmlText(file) {
  var fileName = String(file && file.name ? file.name : '').toLowerCase();

  if (fileName.endsWith('.kml') || fileName.endsWith('.xml')) {
    return await file.text();
  }

  if (!fileName.endsWith('.kmz')) {
    throw new Error('Please select a .kmz or .kml file.');
  }

  if (typeof JSZip === 'undefined') {
    await new Promise(function (resolve, reject) {
      // Pinned and hashed in config/cdn.php and handed over on window, because
      // this file carries no template syntax. Without a hash the browser would
      // run whatever the CDN returned.
      var zipAsset = window.__cdnJszip || {};
      var script = document.createElement('script');
      script.src = zipAsset.url;
      if (zipAsset.integrity) {
        script.integrity = zipAsset.integrity;
        script.crossOrigin = 'anonymous';
        script.referrerPolicy = 'no-referrer';
      }
      script.onload = resolve;
      script.onerror = function () { reject(new Error('KMZ tools could not load. Check your connection and try again, or select a KML file.')); };
      document.head.appendChild(script);
    });
  }

  var zip = await JSZip.loadAsync(file);
  var kmlEntry = null;

  zip.forEach(function (relativePath, zipEntry) {
    if (!kmlEntry && /\.kml$/i.test(relativePath)) {
      kmlEntry = zipEntry;
    }
  });

  if (!kmlEntry) {
    throw new Error('No KML file was found inside the KMZ.');
  }

  return await kmlEntry.async('string');
}

async function saveImportedPlotsToSelectedFarmer(importedPlots) {
  if (!selectedFarmerId) {
    throw new Error('Select a farmer first before importing.');
  }

  var total = importedPlots.length;
  var saved = 0;

  for (var i = 0; i < importedPlots.length; i++) {
    var item = importedPlots[i];

    setStatus('Importing KMZ…', 'Saving plot ' + (i + 1) + ' of ' + total);

    var res = await fetch('/farmers/' + encodeURIComponent(String(selectedFarmerId)) + '/plots', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken()
      },
      body: JSON.stringify({
        name: item.name,
        color: item.color,
        polygon: item.polygon
      })
    });

    if (!res.ok) {
      throw new Error('Saving imported plot failed at item ' + (i + 1) + '.');
    }

    saved++;
  }

  return saved;
}

async function importKmzOrKmlToSelectedFarmer(file) {
  if (!selectedFarmerId) {
    toast('Select a farmer first before importing KMZ.', 'warn');
    return;
  }

  var farmer = farmersById.get(String(selectedFarmerId)) || dataById.get(String(selectedFarmerId));
  var farmerName = farmer ? formatName(farmer) : 'selected farmer';

  setStatus('Reading KMZ…', 'Opening ' + (file.name || 'file'));
  toast('Reading KMZ/KML for ' + farmerName + '…', 'ok');

  var xmlText = await readKmzOrKmlText(file);
  var importedPlots = extractKmlPolygons(xmlText);

  if (!importedPlots.length) {
    throw new Error('No polygon placemarks were found in that KMZ/KML.');
  }

  setStatus('KMZ parsed.', importedPlots.length + ' polygon(s) found');

  var saved = await saveImportedPlotsToSelectedFarmer(importedPlots);

  plotsCacheByFarmerId.delete(String(selectedFarmerId));
  await loadPlotsForSelectedFarmer(String(selectedFarmerId), { force: true, autoZoom: true });

  var plots = findSelectedFarmerPlots();
  syncSuggestedPlotName(plots || [], false);

  setStatus('KMZ import complete.', saved + ' plot(s) imported');
  toast(saved + ' KMZ plot(s) imported successfully.', 'ok');
}
    var statusEl = document.getElementById('mapStatus');
    var statusSmallEl = document.getElementById('mapStatusSmall');
    var progressBar = document.getElementById('mapProgressBar');
    var hintEl = document.getElementById('mapHint');
    var plotModeBadge = document.getElementById('plotModeBadge');
    var mapGeocodedPillEl = document.getElementById('mapGeocodedPill');
    var plotNameInputEl = document.getElementById('plotNameInput');

    var data = Array.isArray(window.__farmersMapData) ? window.__farmersMapData : [];
    var farmersById = new Map();
    for (var i = 0; i < data.length; i++) {
      farmersById.set(String(data[i].id), data[i]);
    }

    var DEFAULT_CENTER = { lat: 15.325834, lng: 120.822706 };
    var DEFAULT_RANGE = 160000;
    var DEFAULT_TILT = 22;
    var DEFAULT_HEADING = 0;
    var PLOT_CONCURRENCY = 2;

    function setStatus(main, small) {
      if (statusEl && statusEl.textContent !== (main || '')) statusEl.textContent = main || '';
      if (statusSmallEl && statusSmallEl.textContent !== (small || '')) statusSmallEl.textContent = small || '';
    }

    function setProgress(pct) {
      if (!progressBar) return;
      var v = Math.max(0, Math.min(100, pct || 0));
      progressBar.style.width = v.toFixed(0) + '%';
    }

    function toast(msg, kind) {
      if (typeof window.__mapToast === "function") {
        window.__mapToast(msg, kind);
      }
    }

    function csrfToken() {
      var el = document.querySelector('meta[name="csrf-token"]');
      return el ? el.getAttribute('content') : '';
    }

    function readJsonResponse(response, fallbackMessage) {
      return response.json().catch(function () {
        return {};
      }).then(function (data) {
        if (response.ok) return data;

        var validationMessage = data && data.errors && data.errors._record_version
          ? data.errors._record_version[0]
          : '';
        throw new Error(validationMessage || data.message || fallbackMessage);
      });
    }

    function escapeHtml(str) {
      str = String(str == null ? '' : str);
      return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    function escapeXml(str) {
      str = String(str == null ? '' : str);
      return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function safeFilename(str) {
      return String(str || 'plot')
        .trim()
        .replace(/[^\w\-]+/g, '_')
        .replace(/^_+|_+$/g, '') || 'plot';
    }

function formatName(f) {
  if (!f) return 'Farmer';

  var parts = [];
  if ((f.first_name || '').trim()) parts.push((f.first_name || '').trim());
  if ((f.middle_name || '').trim()) parts.push((f.middle_name || '').trim());
  if ((f.last_name || '').trim()) parts.push((f.last_name || '').trim());
  if ((f.ext_name || '').trim()) parts.push((f.ext_name || '').trim());

  var full = parts.join(' ').replace(/\s+/g, ' ').trim();
  return full || (f.last_name || 'Farmer');
}

    function updateGeocodedPill(geocoded, total) {
      if (!mapGeocodedPillEl) return;
      mapGeocodedPillEl.textContent = geocoded + ' / ' + total + ' geocoded';
    }

    function toLatLng(pos) {
      var lat = (typeof pos.lat === "function") ? pos.lat() : pos.lat;
      var lng = (typeof pos.lng === "function") ? pos.lng() : pos.lng;
      return { lat: lat, lng: lng };
    }

    function haversineMeters(a, b) {
      var R = 6371000;
      function toRad(x) { return (x * Math.PI) / 180; }
      var dLat = toRad(b.lat - a.lat);
      var dLng = toRad(b.lng - a.lng);
      var lat1 = toRad(a.lat);
      var lat2 = toRad(b.lat);
      var s = Math.pow(Math.sin(dLat / 2), 2) +
              Math.cos(lat1) * Math.cos(lat2) * Math.pow(Math.sin(dLng / 2), 2);
      return 2 * R * Math.asin(Math.sqrt(s));
    }

    function clamp(n, min, max) {
      return Math.max(min, Math.min(max, n));
    }

    function flyTo(lat, lng, range, durationMillis, tilt, heading) {
      durationMillis = durationMillis == null ? 900 : durationMillis;

      map3d.flyCameraTo({
        endCamera: {
          center: { lat: lat, lng: lng, altitude: 200 },
          tilt: tilt == null ? DEFAULT_TILT : tilt,
          heading: heading == null ? DEFAULT_HEADING : heading,
          range: range
        },
        durationMillis: durationMillis
      });
    }

    function extendBounds(b, ring) {
      for (var i = 0; i < ring.length; i++) {
        var p = ring[i];
        if (!p) continue;
        b.minLat = Math.min(b.minLat, p.lat);
        b.maxLat = Math.max(b.maxLat, p.lat);
        b.minLng = Math.min(b.minLng, p.lng);
        b.maxLng = Math.max(b.maxLng, p.lng);
      }
    }

    function zoomToRing(ring, multiplier, minRange, maxRange) {
      if (!ring || ring.length < 3) return;

      var b = { minLat: Infinity, maxLat: -Infinity, minLng: Infinity, maxLng: -Infinity };
      extendBounds(b, ring);

      var centerLat = (b.minLat + b.maxLat) / 2;
      var centerLng = (b.minLng + b.maxLng) / 2;
      var diag = haversineMeters(
        { lat: b.minLat, lng: b.minLng },
        { lat: b.maxLat, lng: b.maxLng }
      );
      var range = clamp(diag * (multiplier || 4), minRange || 700, maxRange || 15000);
      flyTo(centerLat, centerLng, range, 900);
    }

    function zoomToPlots(plots) {
      if (!plots || !plots.length) return;

      var b = { minLat: Infinity, maxLat: -Infinity, minLng: Infinity, maxLng: -Infinity };
      var any = false;

      for (var i = 0; i < plots.length; i++) {
        var ring = normalizePolygonRing(plots[i].polygon_json || plots[i].polygon || plots[i].polygonJson);
        if (!ring || ring.length < 3) continue;
        extendBounds(b, ring);
        any = true;
      }

      if (!any) return;

      var centerLat = (b.minLat + b.maxLat) / 2;
      var centerLng = (b.minLng + b.maxLng) / 2;
      var diag = haversineMeters(
        { lat: b.minLat, lng: b.minLng },
        { lat: b.maxLat, lng: b.maxLng }
      );
      var range = clamp(diag * 4.0, 700, 15000);
      flyTo(centerLat, centerLng, range, 900);
    }

    function highlightRow(id) {
      var highlighted = document.querySelectorAll('#farmersTable tbody tr.row-highlight');
      for (var i = 0; i < highlighted.length; i++) {
        highlighted[i].classList.remove('row-highlight');
      }

      var row = document.getElementById('farmer-row-' + id);
      if (row) row.classList.add('row-highlight');
    }

    function estimateAreaHa(points) {
      if (!points || points.length < 3) return 0;

      var lat0 = 0;
      var lng0 = 0;
      for (var i = 0; i < points.length; i++) {
        lat0 += points[i].lat;
        lng0 += points[i].lng;
      }
      lat0 /= points.length;
      lng0 /= points.length;

      var R = 6371000;
      function toRad(x) { return x * Math.PI / 180; }
      var lat0r = toRad(lat0);

      var xy = [];
      for (var j = 0; j < points.length; j++) {
        var x = toRad(points[j].lng - lng0) * R * Math.cos(lat0r);
        var y = toRad(points[j].lat - lat0) * R;
        xy.push({ x: x, y: y });
      }

      var area = 0;
      for (var k = 0; k < xy.length; k++) {
        var p1 = xy[k];
        var p2 = xy[(k + 1) % xy.length];
        area += (p1.x * p2.y - p2.x * p1.y);
      }

      return (Math.abs(area) / 2) / 10000;
    }

    function hexToRgba(hex, alpha) {
      if (!hex) return "rgba(34,197,94," + alpha + ")";
      hex = String(hex).trim();

      if (/^#([0-9a-fA-F]{3})$/.test(hex)) {
        var r = parseInt(hex[1] + hex[1], 16);
        var g = parseInt(hex[2] + hex[2], 16);
        var b = parseInt(hex[3] + hex[3], 16);
        return "rgba(" + r + "," + g + "," + b + "," + alpha + ")";
      }

      if (/^#([0-9a-fA-F]{6})$/.test(hex)) {
        var r6 = parseInt(hex.slice(1, 3), 16);
        var g6 = parseInt(hex.slice(3, 5), 16);
        var b6 = parseInt(hex.slice(5, 7), 16);
        return "rgba(" + r6 + "," + g6 + "," + b6 + "," + alpha + ")";
      }

      return "rgba(34,197,94," + alpha + ")";
    }

    function hexAlpha(hex, aHex) {
      hex = String(hex || '').trim();
      if (!hex) return '#22c55e' + aHex;
      if (hex[0] !== '#') hex = '#' + hex;

      if (/^#([0-9a-fA-F]{3})$/.test(hex)) {
        hex = '#' + hex[1] + hex[1] + hex[2] + hex[2] + hex[3] + hex[3];
      }
      if (/^#([0-9a-fA-F]{6})$/.test(hex)) return hex + aHex;
      if (/^#([0-9a-fA-F]{8})$/.test(hex)) return hex.slice(0, 7) + aHex;

      return '#22c55e' + aHex;
    }

    function normalizeHexColor(hex) {
      hex = String(hex || '').trim();
      if (!hex) return '#3b82f6';
      if (hex[0] !== '#') hex = '#' + hex;

      if (/^#([0-9a-fA-F]{3})$/.test(hex)) {
        return '#' + hex[1] + hex[1] + hex[2] + hex[2] + hex[3] + hex[3];
      }
      if (/^#([0-9a-fA-F]{6})$/.test(hex)) return hex;
      if (/^#([0-9a-fA-F]{8})$/.test(hex)) return hex.slice(0, 7);

      return '#3b82f6';
    }


function getEffectivePlotColor(plot) {
  return normalizeHexColor(
    plot && plot.color ? String(plot.color) : '#22c55e'
  );
}

    function hexToRgb(hex) {
      hex = normalizeHexColor(hex);
      return {
        r: parseInt(hex.slice(1, 3), 16),
        g: parseInt(hex.slice(3, 5), 16),
        b: parseInt(hex.slice(5, 7), 16)
      };
    }

    function normalizePolygonRing(ringRaw) {
      if (!ringRaw) return [];

      if (typeof ringRaw === "string") {
        var s = ringRaw.trim();
        if (!s) return [];
        try { ringRaw = JSON.parse(s); } catch (e) { return []; }
      }

      if (ringRaw && typeof ringRaw === "object" && !Array.isArray(ringRaw) && ringRaw.coordinates) {
        try {
          var coords = ringRaw.coordinates;
          if (Array.isArray(coords) && Array.isArray(coords[0])) {
            ringRaw = coords[0].map(function (pt) {
              return Array.isArray(pt) ? { lng: pt[0], lat: pt[1] } : pt;
            });
          }
        } catch (e2) {
          return [];
        }
      }

      if (!Array.isArray(ringRaw)) return [];

      var ring = [];
      for (var i2 = 0; i2 < ringRaw.length; i2++) {
        var p = ringRaw[i2];

        if (Array.isArray(p)) {
          if (p.length >= 2) {
            var a0 = parseFloat(p[0]);
            var a1 = parseFloat(p[1]);
            if (isFinite(a0) && isFinite(a1)) {
              var latGuess = a0;
              var lngGuess = a1;
              if (Math.abs(a0) > 90 && Math.abs(a1) <= 90) {
                lngGuess = a0;
                latGuess = a1;
              }
              ring.push({ lat: latGuess, lng: lngGuess });
            }
          }
          continue;
        }

        if (p && typeof p === "object") {
          var lat = (p.lat != null) ? parseFloat(p.lat) : ((p.latitude != null) ? parseFloat(p.latitude) : NaN);
          var lng = (p.lng != null) ? parseFloat(p.lng) : ((p.longitude != null) ? parseFloat(p.longitude) : NaN);
          if (isFinite(lat) && isFinite(lng)) ring.push({ lat: lat, lng: lng });
        }
      }

      ring = ring.filter(function (pt) {
        return pt && isFinite(pt.lat) && isFinite(pt.lng);
      });

      if (ring.length < 3) return [];

      var f = ring[0];
      var l = ring[ring.length - 1];
      var eps = 1e-10;
      if (Math.abs(f.lat - l.lat) > eps || Math.abs(f.lng - l.lng) > eps) {
        ring.push({ lat: f.lat, lng: f.lng });
      }

      return ring;
    }

    function sameLatLng(a, b) {
      if (!a || !b) return false;
      return Math.abs(Number(a.lat) - Number(b.lat)) < 1e-10 &&
             Math.abs(Number(a.lng) - Number(b.lng)) < 1e-10;
    }

    function openRing(ring) {
      ring = Array.isArray(ring) ? ring.slice() : [];
      if (ring.length > 1 && sameLatLng(ring[0], ring[ring.length - 1])) {
        ring.pop();
      }
      return ring;
    }

    function ringCentroid(ring) {
      ring = openRing(ring);
      if (!ring.length) return { lat: 0, lng: 0 };

      var lat = 0;
      var lng = 0;
      for (var i3 = 0; i3 < ring.length; i3++) {
        lat += Number(ring[i3].lat || 0);
        lng += Number(ring[i3].lng || 0);
      }

      return {
        lat: lat / ring.length,
        lng: lng / ring.length
      };
    }

    function midpointLatLng(a, b) {
      return {
        lat: (Number(a.lat) + Number(b.lat)) / 2,
        lng: (Number(a.lng) + Number(b.lng)) / 2
      };
    }

    if (!GOOGLE_MAPS_API_KEY || !GOOGLE_MAPS_MAP_ID || GOOGLE_MAPS_MAP_ID === "YOUR_REAL_MAP_ID_HERE") {
      throw new Error('The map service is not configured. Contact your system administrator.');
    }

    var maps3d = await google.maps.importLibrary("maps3d");
var Map3DElement = maps3d.Map3DElement;
var MapMode = maps3d.MapMode;
var AltitudeMode = maps3d.AltitudeMode;
var Marker3DElement = maps3d.Marker3DElement;
var PopoverElement = maps3d.PopoverElement;
    var Polyline3DInteractiveElement = maps3d.Polyline3DInteractiveElement;
    var Polyline3DElement = maps3d.Polyline3DElement;
    var Polygon3DElement = maps3d.Polygon3DElement;
    var Polygon3DInteractiveElement = maps3d.Polygon3DInteractiveElement;

    var host = document.getElementById("farmersMap");
    if (!host) return;
    host.innerHTML = "";

    var map3d = new Map3DElement({
      mapId: GOOGLE_MAPS_MAP_ID,
      center: { lat: DEFAULT_CENTER.lat, lng: DEFAULT_CENTER.lng, altitude: 220 },
      tilt: DEFAULT_TILT,
      heading: DEFAULT_HEADING,
      range: DEFAULT_RANGE,
      mode: MapMode.HYBRID,
      gestureHandling: "GREEDY"
    });
    host.appendChild(map3d);
    window.ReusableGoogleMap?.report('farmers-3d', 'created');
    window.WaterSourcesLayer?.attach?.({map: map3d, maps3d: maps3d});

    var mapLabelsButton = document.getElementById('toggleFarmerMapLabels');
    if (mapLabelsButton) {
      mapLabelsButton.disabled = false;
      mapLabelsButton.addEventListener('click', function () {
        if (mapLabelsButton.disabled) return;
        var showLabels = map3d.mode !== MapMode.HYBRID;
        map3d.mode = showLabels ? MapMode.HYBRID : MapMode.SATELLITE;
        mapLabelsButton.setAttribute('aria-pressed', String(showLabels));
        mapLabelsButton.textContent = 'Map labels: ' + (showLabels ? 'On' : 'Off');
      });
    }

    var dataById = new Map();

    var popover = new PopoverElement({ open: false });
    map3d.append(popover);

    var selectedFarmerId = null;
    var selectedPlotId = null;
    var selectedPlotOverlay = null;
    var selectedPlotHalo = null;
    var parcelOpenRevision = 0;
    var selectedVertexIndex = -1;
    var focusedParcelFarmerId = null;

    var plotsCacheByFarmerId = new Map();
    var completePlotFarmers = new Set();
    var plotFetchPromisesByFarmerId = new Map();
    var parcelStatsState = { farmerId: null, landStatus: 'empty', plots: [] };
    var parcelStatsRevision = 0;
    var savedPlotOverlays = [];
    var renderedPlotDataByFarmerId = new Map();
    var plotDisplayRevision = 0;
    var plotDisplayTimer = null;
    var plotCameraSignature = '';
    var savedPlotsHiddenForEditing = false;
    var municipalityGeofenceOverlays = [];
    var municipalityGeofenceLabels = [];
    var cropLayerTimer = null;
    var plantedAreaOverlays = [];
    var plantedAreaRenderedRecords = new Map(), plantedAreaRenderRevision = 0;
    var plantedAreaRefreshPending = false, plantedAreaRetryTimer = null;
    var overviewCropDetailsRef = null, overviewCropDetails = new Map();
    var plantedAreaLayer = window.PlantedAreaLayer ? window.PlantedAreaLayer.create({url: window.__plantedAreaLayerUrl, fetch: window.fetch.bind(window), onChange: renderPlantedAreas}) : null;
    var cropLayer = window.ParcelCropLayer ? window.ParcelCropLayer.create({
      url: window.__parcelCropLayerUrl,
      fetch: window.fetch.bind(window),
      onChange: function (state, change) {
        var status = document.getElementById('parcelCropStatus');
        var legend = document.getElementById('parcelCropLegend');
        var retry = document.getElementById('parcelCropRetry');
        if (retry) retry.hidden = state.status !== 'error';
        if (status) status.textContent = state.status === 'loading' ? 'Loading saved crop icons for the selected season…'
          : state.status === 'error' ? state.error + ' Parcels remain white.'
          : state.status === 'ready' ? state.year + ' · ' + (state.season === 'dry' ? 'Dry season' : 'Wet season') + ' · Saved crop colors, icons and drawings.' + (state.enabled ? ' Crop filtering is on.' : '')
          : 'Waiting for saved crop records.';
        if (legend) {
          legend.replaceChildren();
          if (state.enabled && state.status === 'ready') state.legend.forEach(function (item) {
            var entry = document.createElement('span'), swatch = document.createElement('i');
            if (/^#[a-f0-9]{6}$/i.test(item.color)) swatch.style.backgroundColor = item.color;
            var count = savedPlotOverlays.filter(function (overlay) { return cropLayer.record(overlay.plotId)?.crop === item.crop; }).length;
            entry.append(swatch, document.createTextNode(item.label + ' (' + count + ')')); legend.append(entry);
          });
        }
        hideParcelHoverCard();
        schedulePlotDisplayRefresh();
        refreshSelectedParcelStats();
        if (!change || !change.skipPlanted) refreshPlantedAreas(false);
      }
    }) : null;
    var currentCropYear = new Date().getFullYear();
    var initialCropContext = window.CropAreaBadges?.mapContext(window.location.search, currentCropYear) || {year:currentCropYear,season:'dry',farmerId:null};
    var cropSettings = { enabled: false, icons: true, year: initialCropContext.year, season: initialCropContext.season, filter: 'all' };
    var cropYearInput = document.getElementById('parcelCropYear'), cropSeasonInput = document.getElementById('parcelCropSeason');
    if (cropYearInput) cropYearInput.value = cropSettings.year;
    if (cropSeasonInput) cropSeasonInput.value = cropSettings.season;
    function loadCropLayer(force) {
      if (!cropLayer) return;
      return cropLayer.load(cropSettings, savedPlotOverlays.map(function (overlay) { return overlay.plotId; }), !!force);
    }
    function queueCropLayer() {
      // Question/priority highlights follow the loaded parcel set (debounced there).
      if (parcelMapQuestions) parcelMapQuestions.plotsChanged();
      if (!cropLayer) return;
      if (cropLayerTimer) clearTimeout(cropLayerTimer);
      cropLayerTimer = setTimeout(function () { loadCropLayer(false); }, 200);
    }
    var cropApply = document.getElementById('parcelCropApply');
    if (cropApply) cropApply.disabled = !cropLayer;
    // "Ask the map" reuses the crop controls above for its period/crop filter
    // and only recolors strokes of parcels that are already loaded.
    var parcelMapQuestions = window.__parcelMapAssistantController || null;
    var parcelHighlights = parcelMapQuestions ? parcelMapQuestions.connect({
      getPlotIds: function () {
        return savedPlotOverlays.filter(function (overlay) { return !overlay.disposed; }).map(function (overlay) { return overlay.plotId; });
      },
      getPeriod: function () { return { year: cropSettings.year, season: cropSettings.season }; },
      applyCropView: function (view) {
        var year = document.getElementById('parcelCropYear'), season = document.getElementById('parcelCropSeason');
        var mode = document.getElementById('parcelCropMode'), filter = document.getElementById('parcelCropFilter');
        if (!year || !season || !mode || !filter || !cropApply || cropApply.disabled) return;
        year.value = view.year; season.value = view.season;
        mode.value = view.crop ? 'crops' : 'saved';
        filter.value = view.crop || 'all';
        cropApply.click();
      },
      onChange: function () {
        hideParcelHoverCard();
        refreshPlotListMetadata();
        schedulePlotDisplayRefresh({immediate: true});
      }
    }) : null;
    var cropInitialStatus = document.getElementById('parcelCropStatus');
    if (cropInitialStatus) cropInitialStatus.textContent = cropLayer
      ? 'White outlines mark parcels. Saved crop colors, icons and drawings appear automatically for the selected year and season.'
      : 'Seasonal crop controls could not load. Reload the page to try again.';
    if (cropApply) cropApply.addEventListener('click', function () {
      var year = document.getElementById('parcelCropYear');
      var enabled = document.getElementById('parcelCropMode').value === 'crops';
      if (!year.reportValidity()) return;
      var previousCropPeriod = cropSettings.year + '/' + cropSettings.season;
      cropSettings = { enabled: enabled, icons: true,
        year: year.validity.valid ? Number(year.value) : cropSettings.year, season: document.getElementById('parcelCropSeason').value,
        filter: document.getElementById('parcelCropFilter').value };
      if (parcelMapQuestions && typeof parcelMapQuestions.contextChanged === 'function') parcelMapQuestions.contextChanged();
      if (previousCropPeriod !== cropSettings.year + '/' + cropSettings.season && window.__parcelMapInsightsController) window.__parcelMapInsightsController.invalidate();
      document.querySelectorAll('[data-plot-crop-id]').forEach(function (link) {
        link.href = (window.__parcelCropEditUrl || '').replace('__ID__', encodeURIComponent(link.dataset.plotCropId))
          + '?year=' + cropSettings.year + '&season=' + cropSettings.season;
      });
      document.querySelectorAll('[data-plot-agronomy-id]').forEach(function (link) {
        link.href = (window.__parcelAgronomyUrl || '').replace('__ID__', encodeURIComponent(link.dataset.plotAgronomyId))
          + '?year=' + cropSettings.year + '&season=' + cropSettings.season;
      });
      loadCropLayer(false);
      refreshPlantedAreas(false);
    });
    var cropRetry = document.getElementById('parcelCropRetry');
    if (cropRetry) cropRetry.addEventListener('click', function () { loadCropLayer(true); refreshPlantedAreas(true); });
    function refreshPlantedAreas(force, resume) {
      if (!plantedAreaLayer) return;
      if (force) plantedAreaRefreshPending = true;
      var metadata = cropLayer?.state;
      if (metadata?.status !== 'ready') {
        var previous = plantedAreaLayer.state;
        if (!metadata || metadata.status === 'off' || metadata.status === 'error'
          || (previous.year && (Number(previous.year) !== Number(cropSettings.year) || previous.season !== cropSettings.season))) {
          plantedAreaLayer.load({enabled:false}, []);
        }
        return;
      }
      // Metadata discovers drawings only on authorized parcels already loaded here.
      var ids = savedPlotOverlays.filter(function (overlay) {
        return !overlay.disposed && cropLayer.record(overlay.plotId)?.has_planted_areas;
      }).map(function (overlay) { return overlay.plotId; });
      var refresh = plantedAreaRefreshPending;
      plantedAreaRefreshPending = false;
      return plantedAreaLayer.load({enabled:true,year:cropSettings.year,season:cropSettings.season}, ids, refresh, !!resume);
    }
    window.__refreshPlantedAreas = refreshPlantedAreas;

    var cropModalEditor = null;
    var cropModalRequest = null;
    var cropModalEpoch = 0;
    function cropModalMessage(text, kind) {
      var status = document.getElementById('parcelCropModalStatus');
      if (!status) return;
      status.textContent = text || '';
      status.className = 'parcel-crop-modal-status' + (kind ? ' is-' + kind : '');
    }
    function closeCropModal() {
      var modal = document.getElementById('parcelCropModal');
      if (!modal) return;
      cropModalEpoch++;
      if (cropModalRequest) cropModalRequest.abort();
      cropModalRequest = null;
      cropModalEditor?.destroy?.();
      cropModalEditor = null;
      var body = document.getElementById('parcelCropModalBody');
      if (body) body.replaceChildren();
      if (modal.open) modal.close();
      cropModalMessage('Loading the crop workspace…');
    }
    function cropModalUrl(plotId) {
      var template = window.__parcelCropModalUrl || window.__parcelCropEditUrl || '';
      var url = template.replace('__ID__', encodeURIComponent(plotId));
      var params = new URLSearchParams({year: String(cropSettings.year), season: cropSettings.season, modal: '1'});
      return url + (url.indexOf('?') === -1 ? '?' : '&') + params.toString();
    }
    function submitCropModal(form) {
      var submitEpoch = cropModalEpoch;
      var save = form.querySelector('[data-crop-modal-save]');
      if (save) save.disabled = true;
      cropModalMessage('Saving this season…');
      fetch(form.action, {
        method: 'POST',
        credentials: 'same-origin',
        body: new FormData(form),
        headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-AgriGOV-Crop-Modal': '1', 'X-CSRF-TOKEN': window.__csrfToken || ''}
      }).then(async function (response) {
        var data = {};
        try { data = await response.json(); } catch (error) {}
        if (!response.ok) {
          var messages = data.errors ? Object.values(data.errors).flat() : [];
          throw new Error(messages.join(' ') || data.message || 'The crop season could not be saved.');
        }
        if (submitEpoch === cropModalEpoch) cropModalMessage(data.message || 'Season saved. Updating the map…', 'success');
        var context = {year: data.year, season: data.season};
        var updateChange = {silent: true};
        var cropUpdated = cropLayer?.upsert?.(data.crop_record, context, updateChange) || false;
        var plantedUpdated = plantedAreaLayer?.upsert?.(data.planted_record, context, updateChange) || false;
        // Older responses or unavailable drawing migrations still get the
        // authoritative reload path. New modal responses render locally first,
        // so the saved icon/line is visible before the dialog closes.
        if (!cropUpdated || (data.planted_record && !plantedUpdated)) {
          await loadCropLayer(true);
          await refreshPlantedAreas(true);
        } else {
          cropLayer?.refresh?.({skipPlanted: true});
          plantedAreaLayer?.refresh?.();
          // Paint the edited parcel before closing, without waiting for a
          // whole-map display pass (including classification-only saves).
          savedPlotOverlays.forEach(function (overlay) {
            if (overlay.disposed || String(overlay.plotId) !== String(data.crop_record.plot_id)) return;
            applyCropStyle(overlay);
            applyParcelCropBadge(overlay);
          });
          schedulePlotDisplayRefresh({immediate: true});
        }
        var close = window.requestAnimationFrame || function (callback) { window.setTimeout(callback, 0); };
        close(function () { if (submitEpoch === cropModalEpoch) closeCropModal(); });
      }).catch(function (error) {
        if (error.name === 'AbortError' || submitEpoch !== cropModalEpoch) return;
        cropModalMessage(error.message || 'The crop season could not be saved. Check the form and try again.', 'error');
        if (save) save.disabled = false;
      });
    }
    function openCropModal(plotId) {
      var modal = document.getElementById('parcelCropModal');
      var body = document.getElementById('parcelCropModalBody');
      if (!modal || !body || !plotId) return false;
      var epoch = ++cropModalEpoch;
      if (cropModalRequest) cropModalRequest.abort();
      cropModalEditor?.destroy?.();
      cropModalEditor = null;
      body.replaceChildren();
      cropModalMessage('Loading the crop workspace…');
      if (!modal.open) modal.showModal();
      cropModalRequest = new AbortController();
      fetch(cropModalUrl(plotId), {credentials: 'same-origin', signal: cropModalRequest.signal, headers: {'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest'}})
        .then(function (response) { if (!response.ok) throw new Error(response.status === 401 || response.status === 403 ? 'You do not have access to edit this parcel.' : 'The crop workspace could not load.'); return response.text(); })
        .then(function (html) {
          if (epoch !== cropModalEpoch || !modal.open) return;
          body.innerHTML = html;
          cropModalMessage('Draw each crop line inside the parcel, then save the season.');
          var root = body.querySelector('#plantedAreaEditor');
          cropModalEditor = window.PlantedAreaEditor?.mount?.(root || body) || null;
          var form = body.querySelector('[data-crop-modal-form]');
          if (form) form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
            event.preventDefault();
            submitCropModal(form);
          });
        })
        .catch(function (error) {
          if (error.name === 'AbortError' || epoch !== cropModalEpoch || !modal.open) return;
          body.innerHTML = '<div class="module-alert module-alert-error" role="alert"><strong>Crop workspace unavailable.</strong><p>' + escapeHtml(error.message || 'Try again.') + '</p><button type="button" class="module-button" data-crop-modal-retry>Try again</button></div>';
          body.querySelector('[data-crop-modal-retry]')?.addEventListener('click', function () { openCropModal(plotId); });
          cropModalMessage('');
        });
      return true;
    }
    document.getElementById('parcelCropModal')?.addEventListener('click', function (event) {
      if (event.target === this || event.target.closest('[data-crop-modal-close]')) closeCropModal();
    });
    document.getElementById('parcelCropModal')?.addEventListener('cancel', function (event) { event.preventDefault(); closeCropModal(); });
    window.__openParcelCropModal = openCropModal;
    async function renderPlantedAreas(state) {
      var status = document.getElementById('plantedAreaLayerStatus');
      var retry = document.getElementById('plantedAreaRetry');
      if (plantedAreaRetryTimer) clearTimeout(plantedAreaRetryTimer);
      if (retry) {
        retry.hidden = state.status !== 'error';
        retry.disabled = state.status === 'error' && Date.now() < (state.retryAt || 0);
        if (retry.disabled) plantedAreaRetryTimer = setTimeout(function () { retry.disabled = false; }, Math.min(60000, Math.max(1, state.retryAt - Date.now())));
      }
      var progress = state.total ? (state.loaded || 0) + ' of ' + state.total + ' parcels with crop drawings loaded. ' : '';
      if (status) status.textContent = state.status === 'error' ? state.error
          + ' ' + progress
        : state.status === 'loading' ? 'Loading saved crop drawings across the map… ' + progress
        : state.status === 'off' ? 'No saved crop drawings for this map and season. Whole-parcel crop records show their color and icon.'
        : (state.records.some(function (row) { return row.needs_review; }) ? 'Some sections need office review after a parcel boundary change. ' : '')
          + cropSettings.year + ' · ' + (cropSettings.season === 'dry' ? 'Dry season' : 'Wet season') + '. Saved crop drawings are shown across the map. Select a mark to highlight its crop and variety.';
      var revision = ++plantedAreaRenderRevision;
      var parents = new Map(savedPlotOverlays.filter(function (plot) { return !plot.disposed; }).map(function (plot) { return [String(plot.plotId), plot]; }));
      var records = new Map(state.records.map(function (record) { return [String(record.plot_id), record]; }));
      var changed = false;
      // Keep completed batches and their GPU objects; discard only replaced data.
      plantedAreaOverlays = plantedAreaOverlays.filter(function (item) {
        var keep = item.record === records.get(String(item.plotId)) && item.parentRing === parents.get(String(item.plotId))?.ring;
        if (!keep) { setOverlayVisible(item.poly, false); setOverlayVisible(item.badge, false); changed = true; }
        return keep;
      });
      plantedAreaRenderedRecords.forEach(function (value, id) {
        if (value.record !== records.get(id) || value.ring !== parents.get(id)?.ring) plantedAreaRenderedRecords.delete(id);
      });
      if (changed) { overviewCropDetailsRef = null; schedulePlotDisplayRefresh(); }
      var frameStart = performance.now();
      for (var record of state.records) {
        if (revision !== plantedAreaRenderRevision) return;
        var parcel = parents.get(String(record.plot_id));
        if (!parcel || plantedAreaRenderedRecords.has(String(record.plot_id))) continue;
        plantedAreaRenderedRecords.set(String(record.plot_id), {record:record,ring:parcel.ring});
        if (Polygon3DInteractiveElement || Polyline3DInteractiveElement) {
          var items = buildPlantedCropOverlays(record, parcel, status);
          plantedAreaOverlays.push.apply(plantedAreaOverlays, items);
          items.forEach(function (item) { showPlantedCropOverlay(item, parcel); });
          overviewCropDetailsRef = null;
          changed = true;
        }
        if (performance.now() - frameStart >= 6) {
          if (changed) { schedulePlotDisplayRefresh(); changed = false; }
          await nextPlotFrame();
          frameStart = performance.now();
        }
      }
      if (revision !== plantedAreaRenderRevision) return;
      if (changed) schedulePlotDisplayRefresh();
      frameStart = performance.now();
      for (var area of plantedAreaOverlays) {
        if (revision !== plantedAreaRenderRevision) return;
        var parent = parents.get(String(area.plotId));
        showPlantedCropOverlay(area, parent);
        if (performance.now() - frameStart >= 6) { await nextPlotFrame(); frameStart = performance.now(); }
      }
    }
    function showPlantedCropOverlay(area, parent) {
      var visible = !!parent && shouldShowSavedPlot(parent) && (!cropSettings.enabled || cropSettings.filter === 'all' || cropSettings.filter === area.crop);
      setOverlayVisible(area.poly, visible);
      if (area.badge) setOverlayVisible(area.badge, visible && Number(map3d.range) <= 6000);
    }
    function buildPlantedCropOverlays(record, parcel, status) {
      var items = [];
      var conflicts = window.CropAreaBadges?.sections ? window.CropAreaBadges.sections(record.areas, parcel.ring).conflicts : [];
      var conflicting = new Set(conflicts.flat());
      if (conflicts.length && status) status.textContent = 'Some crop sections overlap. Open Seasonal crops to move their points before saving. Conflicting sections are shown as outlines.';
      record.areas.forEach(function (area, index) {
        var line = area.type === 'line' || Array.isArray(area.path);
        var points = line ? area.path : area.polygon;
        if (!Array.isArray(points) || (line ? points.length < 2 : points.length < 3)) return;
        var shade = line && !conflicting.has(index) && window.CropAreaBadges?.shadedRing ? window.CropAreaBadges.shadedRing(points, parcel.ring) : null;
        var displayLine = line && !shade;
        var poly = displayLine
          ? (Polyline3DInteractiveElement ? new Polyline3DInteractiveElement({strokeColor: area.color, outerColor: hexToRgba(area.color, .32), strokeWidth: 5, outerWidth: .45, altitudeMode: AltitudeMode.CLAMP_TO_GROUND, drawsOccludedSegments: true, zIndex: 15}) : null)
          : (Polygon3DInteractiveElement ? new Polygon3DInteractiveElement({strokeColor: area.color, strokeWidth: 2, fillColor: hexToRgba(area.color, conflicting.has(index) ? 0 : .38), altitudeMode: AltitudeMode.CLAMP_TO_GROUND, drawsOccludedSegments: true, zIndex: 15}) : null);
        if (!poly) return;
        poly.path = shade || points;
        poly.addEventListener('gmp-click', function (event) {
          event.stopPropagation?.();
          if (plotMode) return;
          selectSavedPlot(parcel.plotId);
          if (String(selectedFarmerId) !== String(parcel.farmerId) && typeof window.__openFarmer3d === 'function') {
            window.__openFarmer3d(String(parcel.farmerId), {focusParcels:false, plotId:parcel.plotId}).catch(function () {
              if (status) status.textContent = 'This crop is saved. Farmer details could not load; use the farmer finder to try again.';
            });
          }
          if (status) status.textContent = area.crop_label + (area.name ? ' · ' + area.name : '') + (area.variety ? ' · ' + area.variety : '') + (line ? ' · Visual crop mark' : ' · ' + Number(area.area_ha).toFixed(4) + ' mapped ha');
          if (!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            poly.strokeWidth = displayLine ? 8 : 5;
            setTimeout(function () { poly.strokeWidth = displayLine ? 5 : 2; }, 700);
          }
        });
        var badge = null;
        if (window.CropAreaBadges && typeof Marker3DElement !== 'undefined' && Marker3DElement) {
          var anchor = shade ? window.CropAreaBadges.position(shade) : window.CropAreaBadges.anchor ? window.CropAreaBadges.anchor(area) : window.CropAreaBadges.position(area.polygon);
          if (anchor) {
            badge = new Marker3DElement({position: anchor, altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
              sizePreserved: true, drawsWhenOccluded: true,
              collisionBehavior: google.maps.CollisionBehavior.REQUIRED, zIndex: 18});
            badge.title = area.crop_label + ' · ' + cropSettings.year + ' ' + (cropSettings.season === 'dry' ? 'Dry season' : 'Wet season') + ' · Saved crop drawing';
            badge.replaceChildren(window.CropAreaBadges.markerContent
              ? window.CropAreaBadges.markerContent(document, area.crop)
              : window.CropAreaBadges.template(document, area.crop));
          }
        }
        items.push({plotId:record.plot_id,crop:area.crop,poly:poly,badge:badge,record:record,parentRing:parcel.ring});
      });
      return items;
    }
    var plantedRetry = document.getElementById('plantedAreaRetry');
    if (plantedRetry) plantedRetry.addEventListener('click', function () { refreshPlantedAreas(false, true); });
    function cropCaption(plotId) {
      if (!cropLayer || !cropLayer.state.enabled) return '';
      var row = cropLayer.record(plotId), state = cropLayer.state;
      return state.year + ' ' + (state.season === 'dry' ? 'Dry season' : 'Wet season') + ': '
        + (row ? row.crop_label : state.status === 'loading' ? 'Loading crop' : 'Crop unavailable');
    }
    function applyCropStyle(overlay) {
      var drawing = plantedAreaRenderedRecords.get(String(overlay.plotId))?.record;
      var sectioned = !!drawing?.areas.length;
      var row = cropLayer?.record?.(overlay.plotId);
      // Only an explicitly section-free classification can tint the parcel.
      // Pending, invalid or open drawings must never imply full crop coverage.
      var classified = !sectioned && !drawing?.needs_review && row?.has_planted_areas === false
        && row.crop !== 'not_recorded' && /^#[a-f0-9]{6}$/i.test(row.color || '');
      var fill = classified ? row.color : '#FFFFFF';
      var styleKey = fill + '/' + sectioned;
      if (overlay.displayColor === styleKey) return;
      overlay.displayColor = styleKey;
      Object.assign(overlay.style, { strokeStrong: '#FFFFFF', strokeHover: '#FFFFFF',
        fillSoft: hexToRgba(fill, sectioned ? 0.04 : classified ? 0.38 : 0.34),
        fillHover: hexToRgba(fill, sectioned ? 0.08 : classified ? 0.48 : 0.44) });
      applySavedPlotAppearance(overlay);
    }

    function applySavedPlotAppearance(overlay) {
      var selected = selectedPlotId !== null && String(overlay.plotId) === selectedPlotId;
      // Highlights change only the stroke; crop fills and the red selection win.
      var mark = parcelHighlights ? parcelHighlights.style(overlay.plotId) : null;
      overlay.highlightKey = mark ? mark.color + '/' + mark.width : '';
      overlay.poly.fillColor = overlay.hovered ? overlay.style.fillHover : overlay.style.fillSoft;
      overlay.poly.strokeColor = selected ? '#EF4444' : mark ? mark.color : overlay.style.strokeStrong;
      overlay.poly.strokeWidth = selected ? 2.5 : mark ? mark.width + (overlay.hovered ? 0.4 : 0)
        : overlay.hovered ? overlay.style.polyHoverWidth : overlay.style.polyWidth;
    }

    function selectSavedPlot(plotId) {
      if (String(selectedPlotId || '') !== String(plotId || '') && window.__parcelMapInsightsController) window.__parcelMapInsightsController.invalidate();
      selectedPlotId = plotId == null ? null : String(plotId);
      if (selectedPlotOverlay) applySavedPlotAppearance(selectedPlotOverlay);
      syncSavedPlotSelection();
      refreshSelectedParcelStats();
    }

    function syncSavedPlotSelection() {
      var overlay = selectedPlotId === null ? null : savedPlotOverlays.find(function (item) {
        return !item.disposed && String(item.plotId) === selectedPlotId;
      });
      selectedPlotOverlay = overlay || null;
      if (!overlay) selectedPlotId = null;
      if (overlay) applySavedPlotAppearance(overlay);
      var visible = !!overlay && !plotMode && shouldShowSavedPlot(overlay);
      if (!visible) {
        setOverlayVisible(selectedPlotHalo, false);
        return;
      }
      // One reusable outline for the selected parcel, never one per saved plot.
      // A dark outer stroke separates the red selection from satellite imagery
      // without tinting the field or covering its crop sections and badges.
      if (!selectedPlotHalo && Polyline3DElement) {
        selectedPlotHalo = new Polyline3DElement({
          strokeColor: '#EF4444', strokeWidth: 7, outerColor: '#0F172A66', outerWidth: .55,
          altitudeMode: AltitudeMode.CLAMP_TO_GROUND, drawsOccludedSegments: true, zIndex: 20
        });
      }
      if (selectedPlotHalo) {
        if (selectedPlotHalo.parcelRing !== overlay.ring) {
          var path = overlay.ring.slice();
          if (path.length && !sameLatLng(path[0], path[path.length - 1])) path.push(path[0]);
          selectedPlotHalo.path = path;
          selectedPlotHalo.parcelRing = overlay.ring;
        }
        setOverlayVisible(selectedPlotHalo, true);
      }
    }

    function applyParcelCropBadge(overlay) {
      var helper = window.CropAreaBadges;
      if (!helper?.parcelCrops || !Marker3DElement || !cropLayer) return;
      if (overlay.cropBadge === undefined) overlay.cropBadge = null;
      var row = cropLayer.record(overlay.plotId);
      var codes = helper.parcelCrops(row);
      if (cropSettings.enabled && cropSettings.filter !== 'all') {
        codes = codes.filter(function (code) { return code === cropSettings.filter; });
      }
      // Index once when detail overlays change, rather than scan every section
      // for every parcel and crop on each camera refresh.
      if (overviewCropDetailsRef !== plantedAreaOverlays) {
        overviewCropDetailsRef = plantedAreaOverlays;
        overviewCropDetails.clear();
        plantedAreaOverlays.forEach(function (area) {
          if (!area.badge) return;
          var plotId = String(area.plotId);
          if (!overviewCropDetails.has(plotId)) overviewCropDetails.set(plotId, new Set());
          overviewCropDetails.get(plotId).add(area.crop);
        });
      }
      var detailCrops = overviewCropDetails.get(String(overlay.plotId));
      if (detailCrops && Number(map3d.range) <= 6000) {
        codes = codes.filter(function (code) { return !detailCrops.has(code); });
      }
      if (!codes.length) {
        setOverlayVisible(overlay.cropBadge, false);
        overlay.cropBadge = null;
        overlay.cropBadgeKey = '';
        return;
      }
      // Grouped parcel badges stay compact while the map is zoomed out. Detail
      // crop labels take over at close range, where the larger badge is useful.
      var compact = Number(map3d.range) > 6000;
      var key = (compact ? 'compact:' : 'full:') + codes.join('/');
      var visible = codes.length > 0 && shouldShowSavedPlot(overlay);
      if (overlay.cropBadgeKey !== key) {
        overlay.cropBadgeKey = key;
        // Keep the Maps marker alive while crossing the compact/full threshold.
        // Replacing its content is cheaper than removing and recreating a 3D
        // overlay during a maximize, minimize, or camera animation.
        if (overlay.cropBadge) {
          overlay.cropBadge.replaceChildren(helper.parcelMarkerContent(document, codes, {compact: compact}));
        }
      }
      if (visible && !overlay.cropBadge) {
        if (overlay.cropBadgeAnchor === undefined) overlay.cropBadgeAnchor = helper.parcelPosition(overlay.ring);
        if (overlay.cropBadgeAnchor) {
          overlay.cropBadge = new Marker3DElement({position: overlay.cropBadgeAnchor,
            altitudeMode: AltitudeMode.CLAMP_TO_GROUND, sizePreserved: true,
            drawsWhenOccluded: true, collisionBehavior: google.maps.CollisionBehavior.REQUIRED, zIndex: 17});
          overlay.cropBadge.replaceChildren(helper.parcelMarkerContent(document, codes, {compact: compact}));
        }
      }
      if (overlay.cropBadge) {
        overlay.cropBadge.title = codes.map(function (code) { return helper.descriptor(code)[0]; }).join(', ')
          + ' · ' + cropSettings.year + ' ' + (cropSettings.season === 'dry' ? 'Dry season' : 'Wet season') + ' · Saved crop record';
        setOverlayVisible(overlay.cropBadge, visible);
      }
    }

    function geoJsonPolygons(geometry) {
      if (!geometry || !Array.isArray(geometry.coordinates)) return [];
      if (geometry.type === 'Polygon') return [geometry.coordinates];
      if (geometry.type === 'MultiPolygon') return geometry.coordinates;
      return [];
    }

    function geoJsonRing(ring) {
      if (!Array.isArray(ring)) return [];

      var points = ring.map(function (coordinate) {
        if (!Array.isArray(coordinate) || coordinate.length < 2) return null;
        var lng = Number(coordinate[0]);
        var lat = Number(coordinate[1]);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
        return { lat: lat, lng: lng };
      }).filter(Boolean);

      return openRing(points);
    }

    function renderMunicipalityGeofences() {
      var boundaries = Array.isArray(window.__municipalityGeofenceData)
        ? window.__municipalityGeofenceData
        : [];
      var toggle = document.getElementById('toggleMunicipalityGeofence');
      var visible = !toggle || toggle.checked;

      municipalityGeofenceOverlays.forEach(function (overlay) {
        try {
          if (overlay.element && overlay.element.isConnected) map3d.removeChild(overlay.element);
        } catch (ignore) {}
      });
      municipalityGeofenceOverlays = [];
      municipalityGeofenceLabels.forEach(function (marker) { setOverlayVisible(marker, false); });
      municipalityGeofenceLabels = [];

      boundaries.forEach(function (boundary) {
        geoJsonPolygons(boundary.geojson).forEach(function (polygon) {
          if (!Array.isArray(polygon) || !polygon.length) return;
          var path = geoJsonRing(polygon[0]);
          if (path.length < 3) return;

          var innerPaths = polygon.slice(1)
            .map(geoJsonRing)
            .filter(function (ring) { return ring.length >= 3; });
          var style = window.GeofenceStyle.normalize(boundary);
          var options = {
            path: path,
            strokeColor: style.color,
            strokeWidth: 4,
            fillColor: window.GeofenceStyle.rgba(boundary),
            altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
            drawsOccludedSegments: true,
            zIndex: 1
          };
          if (innerPaths.length) options.innerPaths = innerPaths;

          var element = new Polygon3DElement(options);
          if (visible) map3d.append(element);
          municipalityGeofenceOverlays.push({
            element: element,
            rings: [path].concat(innerPaths),
            municipalityId: boundary.municipality_id,
            municipalityName: boundary.municipality_name || 'Municipality'
          });
        });
        var position = window.GeofenceStyle.labelPosition(boundary);
        if (position && Marker3DElement) {
          var marker = new Marker3DElement({position: position, altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
            sizePreserved: true, drawsWhenOccluded: false, collisionBehavior: google.maps.CollisionBehavior.OPTIONAL_AND_HIDES_LOWER_PRIORITY, zIndex: 2});
          marker.replaceChildren(window.GeofenceStyle.labelTemplate(document, boundary.municipality_name || 'Municipality'));
          municipalityGeofenceLabels.push(marker);
        }
      });
      updateMunicipalityLabels();
    }

    function updateMunicipalityLabels() {
      var toggle = document.getElementById('toggleMunicipalityGeofence');
      var visible = (!toggle || toggle.checked) && Number(map3d.range) <= 80000;
      municipalityGeofenceLabels.forEach(function (marker) { setOverlayVisible(marker, visible); });
    }
    map3d.addEventListener('gmp-rangechange', updateMunicipalityLabels);

    window.__applyMunicipalityGeofenceVisibility = function () {
      var toggle = document.getElementById('toggleMunicipalityGeofence');
      var visible = !toggle || toggle.checked;

      municipalityGeofenceOverlays.forEach(function (overlay) {
        setOverlayVisible(overlay.element, visible);
      });
      updateMunicipalityLabels();
    };

    var plotsLoadingEnabled = true;
    var plotQueue = [];
    var plotQueueSet = new Set();
    var plotInFlight = 0;
    bindKmzImport();

    window.__setPlotsLoadingEnabled = function (on) {
      plotsLoadingEnabled = !!on;
      if (plotsLoadingEnabled) runPlotQueue();
    };

    function queuePlotFetch(farmerId) {
      farmerId = String(farmerId);
      if (!farmerId) return;
      if (plotsCacheByFarmerId.has(farmerId)) return;
      if (plotQueueSet.has(farmerId)) return;

      plotQueue.push(farmerId);
      plotQueueSet.add(farmerId);
      runPlotQueue();
    }

    function runPlotQueue() {
      if (!plotsLoadingEnabled) return;

      while (plotInFlight < PLOT_CONCURRENCY && plotQueue.length) {
        (function (fid) {
          plotQueueSet.delete(fid);
          plotInFlight++;

          fetchPlotsForFarmer(fid).then(function (plots) {
            renderPlotsForFarmer(fid, plots);
            if (typeof window.__applyPlotVisibility === "function") {
              window.__applyPlotVisibility();
            }
          }).catch(function () {
            // Preserve accepted map overlays; selecting this farmer offers retry.
          }).finally(function () {
            plotInFlight--;
            runPlotQueue();
          });
        })(String(plotQueue.shift()));
      }
    }

    function fetchPlotsForFarmer(farmerId, opts) {
      opts = opts || {};
      farmerId = String(farmerId);

      if (!opts.force && completePlotFarmers.has(farmerId) && plotsCacheByFarmerId.has(farmerId)) {
        return Promise.resolve(plotsCacheByFarmerId.get(farmerId));
      }

      if (!opts.force && plotFetchPromisesByFarmerId.has(farmerId)) {
        return plotFetchPromisesByFarmerId.get(farmerId);
      }

      var req = fetch("/farmers/" + encodeURIComponent(farmerId) + "/plots", {
        method: "GET",
        headers: { "Accept": "application/json" }
      }).then(function (r) {
        if (!r.ok) throw new Error('Could not load this farmer’s parcels. Please try again.');
        return r.json();
      }).then(function (json) {
        if (!json || !Array.isArray(json.plots)) throw new Error('Could not read the saved parcels. Please try again.');
        var plots = json.plots;
        if (plotFetchPromisesByFarmerId.get(farmerId) === req) {
          plotsCacheByFarmerId.set(farmerId, plots);
          completePlotFarmers.add(farmerId);
        }
        return plots;
      }).catch(function (error) {
        if (plotFetchPromisesByFarmerId.get(farmerId) === req) completePlotFarmers.delete(farmerId);
        throw error;
      }).finally(function () {
        if (plotFetchPromisesByFarmerId.get(farmerId) === req) plotFetchPromisesByFarmerId.delete(farmerId);
      });

      plotFetchPromisesByFarmerId.set(farmerId, req);
      return req;
    }

    async function ensureFarmerData(id) {
  id = String(id);

  var existing = dataById.get(id) || farmersById.get(id);
  if (existing) return existing;

  var tpl = window.__farmerMapCardUrlTemplate || '';
  if (!tpl) throw new Error('Farmer map-card URL is missing.');

  var url = tpl.replace('__ID__', encodeURIComponent(id));

  var res = await fetch(url, {
    method: 'GET',
    headers: { 'Accept': 'application/json' }
  });

  if (!res.ok) {
    throw new Error('Farmer not found.');
  }

  var farmer = await res.json();
  if (!farmer || !farmer.id) {
    throw new Error('Farmer not found.');
  }

  farmersById.set(String(farmer.id), farmer);
  dataById.set(String(farmer.id), farmer);

  return farmer;
}

    function clearPlotsForFarmer(farmerId) {
      farmerId = String(farmerId);
      renderedPlotDataByFarmerId.delete(farmerId);
      var keep = [];

      for (var i4 = 0; i4 < savedPlotOverlays.length; i4++) {
        var it = savedPlotOverlays[i4];
        if (String(it.farmerId) !== farmerId) {
          keep.push(it);
          continue;
        }

        it.disposed = true;
        if (it === selectedPlotOverlay) {
          selectedPlotOverlay = null;
          setOverlayVisible(selectedPlotHalo, false);
        }
        setOverlayVisible(it.cropBadge, false);
        try { if (it.poly && it.poly.isConnected) map3d.removeChild(it.poly); } catch (e4) {}
        try { if (it.line && it.line.isConnected) map3d.removeChild(it.line); } catch (e5) {}
      }

      savedPlotOverlays = keep;
      refreshPlantedAreas(false);
      queueCropLayer();
    }


    function setOverlayVisible(el, visible) {
  if (!el) return;

  try {
    if (visible) {
      if (!el.isConnected) map3d.append(el);
    } else {
      if (el.isConnected) map3d.removeChild(el);
    }
  } catch (e) {}
}

function setAllSavedPlotsVisible(visible) {
  savedPlotsHiddenForEditing = !visible;
  if (!visible) setOverlayVisible(selectedPlotHalo, false);
  for (var i = 0; i < savedPlotOverlays.length; i++) {
    var it = savedPlotOverlays[i];
    if (!it) continue;

    setOverlayVisible(it.poly, visible);
    setOverlayVisible(it.line, visible);
  }
}

function restoreSavedPlotsVisibility() {
  savedPlotsHiddenForEditing = false;
  if (typeof window.__applyPlotVisibility === "function") {
    window.__applyPlotVisibility();
  }
}

    function setSavedPlotOverlayVisible(plotId, visible) {
  plotId = String(plotId);

  for (var i = 0; i < savedPlotOverlays.length; i++) {
    var it = savedPlotOverlays[i];
    if (!it || String(it.plotId) !== plotId) continue;

    try {
      if (visible) {
        if (it.poly && !it.poly.isConnected) map3d.append(it.poly);
        if (it.line && !it.line.isConnected) map3d.append(it.line);
      } else {
        if (it.poly && it.poly.isConnected) map3d.removeChild(it.poly);
        if (it.line && it.line.isConnected) map3d.removeChild(it.line);
      }
    } catch (e) {}
  }
}

function reloadSelectedFarmerPlots(autoZoom) {
  if (!selectedFarmerId) return Promise.resolve([]);
  plotsCacheByFarmerId.delete(String(selectedFarmerId));
  return loadPlotsForSelectedFarmer(String(selectedFarmerId), {
    force: true,
    autoZoom: !!autoZoom
  });
}
    var parcelHoverCardEl = document.getElementById('parcelHoverCard');
    var parcelFocusResetBtnEl = document.getElementById('parcelFocusResetBtn');
    var parcelHoverHideTimer = null;
    var parcelHoverPositionFrame = null;
    var lastParcelPointer = null;
    var parcelHoverSize = null;

    function rememberParcelPointer(event) {
      var pointerEvent = event && event.domEvent ? event.domEvent : event;
      if (!pointerEvent || !Number.isFinite(Number(pointerEvent.clientX)) || !Number.isFinite(Number(pointerEvent.clientY))) {
        return;
      }

      lastParcelPointer = {
        clientX: Number(pointerEvent.clientX),
        clientY: Number(pointerEvent.clientY)
      };
    }

    function positionParcelHoverCard(event) {
      if (!parcelHoverCardEl) return;

      rememberParcelPointer(event);
      if (parcelHoverPositionFrame !== null) return;
      parcelHoverPositionFrame = window.requestAnimationFrame(function () {
      parcelHoverPositionFrame = null;
      if (!parcelHoverCardEl.classList.contains('is-visible')) return;
      var stage = stageEl || document.querySelector('#farmersMapModule .farmers-map-stage');
      if (!stage) return;

      var rect = stage.getBoundingClientRect();
      var pointer = lastParcelPointer || {
        clientX: rect.left + Math.min(310, rect.width * 0.35),
        clientY: rect.top + Math.min(250, rect.height * 0.40)
      };
      if (!parcelHoverSize) parcelHoverSize = {width: parcelHoverCardEl.offsetWidth || 250, height: parcelHoverCardEl.offsetHeight || 110};
      var cardWidth = parcelHoverSize.width;
      var cardHeight = parcelHoverSize.height;
      var left = pointer.clientX - rect.left + 16;
      var top = pointer.clientY - rect.top + 16;

      if (left + cardWidth > rect.width - 12) {
        left = pointer.clientX - rect.left - cardWidth - 16;
      }
      if (top + cardHeight > rect.height - 12) {
        top = pointer.clientY - rect.top - cardHeight - 16;
      }

      parcelHoverCardEl.style.left = '0';
      parcelHoverCardEl.style.top = '0';
      parcelHoverCardEl.style.translate = Math.max(12, left) + 'px ' + Math.max(12, top) + 'px';
      });
    }

    function showParcelHoverCard(farmerId, plot, event) {
      if (!parcelHoverCardEl || plotMode) return;
      if (parcelHoverHideTimer) clearTimeout(parcelHoverHideTimer);

      var farmer = farmersById.get(String(farmerId)) || dataById.get(String(farmerId));
      var area = plot && (plot.area_ha != null ? plot.area_ha : plot.areaHa);
      if (area == null) {
        var ring = normalizePolygonRing(plot && (plot.polygon_json || plot.polygon || plot.polygonJson));
        if (ring.length) area = estimateAreaHa(ring);
      }

      var location = farmer
        ? String(farmer.farm_location || farmer.location || farmer.farm_municipality || '').trim()
        : '';
      var ffrs = farmer ? String(farmer.ffrs || '').trim() : '';
      var plotName = String(plot && plot.name ? plot.name : 'Saved parcel').trim();
      var flag = parcelHighlights && window.ParcelMapAssistant ? parcelHighlights.entry(plot && plot.id) : null;
      var flagHtml = flag ? window.ParcelMapAssistant.entryChipsHtml(flag) : '';

      parcelHoverCardEl.innerHTML =
        '<span class="parcel-hover-card-label">Parcel owner</span>' +
        '<strong>' + escapeHtml(formatName(farmer)) + '</strong>' +
        '<span class="parcel-hover-card-meta">' +
          '<span>' + escapeHtml(plotName) + '</span>' +
          (cropCaption(plot.id) ? '<span>' + escapeHtml(cropCaption(plot.id)) + '</span>' : '') +
          (Number.isFinite(Number(area)) ? '<span>' + Number(area).toFixed(2) + ' ha</span>' : '') +
          (ffrs ? '<span>FFRS ' + escapeHtml(ffrs) + '</span>' : '') +
          (location ? '<span>' + escapeHtml(location) + '</span>' : '') +
        '</span>' + flagHtml +
        '<span class="parcel-hover-card-action">Click to view only this farmer\'s land</span>';
      parcelHoverCardEl.setAttribute('aria-hidden', 'false');
      parcelHoverSize = null;
      parcelHoverCardEl.classList.add('is-visible');
      positionParcelHoverCard(event);
    }

    function hideParcelHoverCard() {
      if (!parcelHoverCardEl) return;
      if (parcelHoverHideTimer) clearTimeout(parcelHoverHideTimer);
      parcelHoverHideTimer = setTimeout(function () {
        parcelHoverCardEl.classList.remove('is-visible');
        parcelHoverCardEl.setAttribute('aria-hidden', 'true');
      }, 45);
    }

    function syncParcelFocusUi() {
      if (!parcelFocusResetBtnEl) return;
      parcelFocusResetBtnEl.hidden = !focusedParcelFarmerId;

      if (focusedParcelFarmerId) {
        var farmer = farmersById.get(String(focusedParcelFarmerId)) || dataById.get(String(focusedParcelFarmerId));
        parcelFocusResetBtnEl.title = 'Return to every parcel in this municipality' +
          (farmer ? ' from ' + formatName(farmer) : '');
      } else {
        parcelFocusResetBtnEl.removeAttribute('title');
      }
    }

    function setPlotHoverCursor(on) {
      if (moduleEl && moduleEl.classList.contains('is-plot-mode')) return;
      var cursor = on ? 'pointer' : '';
      if (stageEl) stageEl.style.cursor = cursor;
      if (host) host.style.cursor = cursor;
    }

    function bindClickablePlotOverlay(overlay, plot) {
      var poly = overlay.poly, farmerId = overlay.farmerId;
      var lastActivation = -Infinity;

      function applyHoverState(event) {
        if (plotMode) return;
        if (overlay.hovered) { positionParcelHoverCard(event); return; }
        overlay.hovered = true;
        applySavedPlotAppearance(overlay);

        setPlotHoverCursor(true);
        showParcelHoverCard(farmerId, plot, event);
        setStatus('Parcel identified', 'Click to focus on ' + formatName(farmersById.get(String(farmerId))));
      }

    function resetHoverState() {
  if (plotMode) return;
  if (!overlay.hovered) return;
  overlay.hovered = false;
  applySavedPlotAppearance(overlay);

  setPlotHoverCursor(false);
  hideParcelHoverCard();

  if (!plotMode) {
    if (focusedParcelFarmerId) {
      setStatus('Focused parcel owner', 'Only this farmer\'s land is visible. Use All parcels to return.');
    } else if (selectedFarmerId) setStatus('Selected plot owner', 'Click another parcel to focus its farmer.');
    else setStatus('Ready', 'Hover a plot or row, then click to select a farmer.');
  }
}

      function handlePlotOverlayClick(ev) {
        if (ev && ev.stopPropagation) ev.stopPropagation();
        if (plotMode) return;
        // Native and Google events can report the same activation.
        var activatedAt = performance.now();
        if (activatedAt - lastActivation < 250) return;
        lastActivation = activatedAt;
        overlay.hovered = false;
        selectSavedPlot(plot.id);
        hideParcelHoverCard();
        setPlotHoverCursor(false);
        window.__openFarmer3d(String(farmerId), { focusParcels: true, plotId: plot.id });
      }

      var targets = [poly];
      for (var i5 = 0; i5 < targets.length; i5++) {
        var target = targets[i5];
        if (!target || typeof target.addEventListener !== 'function') continue;

        target.addEventListener('gmp-click', handlePlotOverlayClick);
        target.addEventListener('click', handlePlotOverlayClick);
        if (target === poly) {
          target.addEventListener('mouseenter', applyHoverState);
          target.addEventListener('mouseleave', resetHoverState);
          target.addEventListener('mouseover', applyHoverState);
          target.addEventListener('mouseout', resetHoverState);
          target.addEventListener('mousemove', positionParcelHoverCard);
          target.addEventListener('gmp-mouseenter', applyHoverState);
          target.addEventListener('gmp-mouseleave', resetHoverState);
          target.addEventListener('gmp-mousemove', positionParcelHoverCard);
        }
      }
    }

function renderPlotsForFarmer(farmerId, plots, options) {
  farmerId = String(farmerId);
  options = options || {};
  // Selection reuses cached plot records; do not destroy/recreate their GPU
  // objects each time staff open the same farmer's card.
  if (renderedPlotDataByFarmerId.get(farmerId) === plots) return;
  if (options.append && renderedPlotDataByFarmerId.has(farmerId)) return;
  if (!options.append) clearPlotsForFarmer(farmerId);

  if (!plots || !plots.length) {
    renderedPlotDataByFarmerId.set(farmerId, plots);
    syncSavedPlotSelection();
    return;
  }
  if (!Polygon3DInteractiveElement) return;

  for (var i6 = 0; i6 < plots.length; i6++) {
    var pl = plots[i6];
    var ring = normalizePolygonRing(pl.polygon_json || pl.polygon || pl.polygonJson);
    if (!ring || ring.length < 3) continue;

    var storedColor = getEffectivePlotColor(pl);
    // White is presentation only; the stored color remains available for exports.
    var fillHex = '#FFFFFF';
    var visibleBorder = '#FFFFFF';
    var fillSoft = hexToRgba(fillHex, 0.34);
    var overview = window.ParcelDisplayGeometry
      ? window.ParcelDisplayGeometry.overviewRing(ring, 1)
      : ring;
    var bounds = { minLat: Infinity, maxLat: -Infinity, minLng: Infinity, maxLng: -Infinity };
    extendBounds(bounds, ring);
    var overlay = { farmerId: farmerId, plotId: pl.id, ring: ring, overviewRing: overview, bounds: bounds, line: null, savedColor: storedColor };
    var detailed = needsFullPlotDetail(overlay);

    // actual visible polygon
    var poly = new Polygon3DInteractiveElement({
      strokeColor: visibleBorder,
      strokeWidth: 0.8,
      fillColor: fillSoft,
      altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
      drawsOccludedSegments: true,
      zIndex: 10
    });
    // Set the path after construction: the current Maps beta initializes its
    // interactive polygon listeners after applying constructor options.
    poly.path = detailed ? ring : overview;
    overlay.poly = poly;
    overlay.detailed = detailed;
    if (shouldShowSavedPlot(overlay)) map3d.append(poly);

    // The polygon already provides the full click target, including its fill.
    overlay.style = {
      strokeStrong: visibleBorder,
      strokeHover: '#FFFFFF',
      fillSoft: fillSoft,
      fillHover: hexToRgba(fillHex, 0.44),
      polyWidth: 0.8,
      polyHoverWidth: 1.1,
      lineWidth: 14,
      lineHoverWidth: 14,
      lineOuterWidth: 0,
      lineHoverOuterWidth: 0
    };
    bindClickablePlotOverlay(overlay, pl);
    applyCropStyle(overlay);

    savedPlotOverlays.push(overlay);
    applyParcelCropBadge(overlay);
  }
  renderedPlotDataByFarmerId.set(farmerId, plots);
  syncSavedPlotSelection();
  if (!options.deferCropLoad) queueCropLayer();
  refreshPlantedAreas(false);
}

function nextPlotFrame() {
  return new Promise(function (resolve) { window.requestAnimationFrame(resolve); });
}

function shouldShowSavedPlot(overlay) {
  var toggle = document.getElementById('togglePlots');
  return (!toggle || toggle.checked) && !savedPlotsHiddenForEditing
    && (!cropLayer || cropLayer.visible(overlay.plotId))
    && (!parcelHighlights || parcelHighlights.visible(overlay.plotId))
    && (!focusedParcelFarmerId || String(overlay.farmerId) === String(focusedParcelFarmerId))
    && (!editingPlotId || String(overlay.plotId) !== String(editingPlotId));
}

function needsFullPlotDetail(overlay) {
  if (String(overlay.farmerId) === String(selectedFarmerId)) return true;
  var range = Number(map3d.range);
  if (!Number.isFinite(range) || range <= 0) return true;
  if (range > 2500) return false;
  // Keep nearby parcels exact when zoomed in. Distant parcels remain visible
  // with lighter paths; this is not a visibility/camera-frustum calculation.
  if (!map3d.center || Number(map3d.tilt) > 60) return true;
  var center = toLatLng(map3d.center);
  if (!Number.isFinite(center.lat) || !Number.isFinite(center.lng)) return true;
  var radius = Math.max(1000, range * 4);
  var latitudeSpan = radius / 110540;
  var longitudeSpan = radius / (111320 * Math.max(0.01, Math.cos(center.lat * Math.PI / 180)));
  var bounds = overlay.bounds;
  return bounds.maxLat >= center.lat - latitudeSpan && bounds.minLat <= center.lat + latitudeSpan
    && bounds.maxLng >= center.lng - longitudeSpan && bounds.minLng <= center.lng + longitudeSpan;
}

async function refreshSavedPlotDisplay() {
  refreshPlantedAreas(false);
  syncSavedPlotSelection();
  var revision = ++plotDisplayRevision;
  var overlays = savedPlotOverlays.slice();
  var index = 0;
  while (index < overlays.length) {
    if (revision !== plotDisplayRevision) return;
    var frameStart = performance.now();
    do {
      var overlay = overlays[index++];
      if (overlay.disposed) continue;
      applyCropStyle(overlay);
      if (parcelHighlights && overlay.highlightKey !== parcelHighlights.styleKey(overlay.plotId)) applySavedPlotAppearance(overlay);
      var detailed = needsFullPlotDetail(overlay);
      if (overlay.detailed !== detailed) {
        overlay.poly.path = detailed ? overlay.ring : overlay.overviewRing;
        overlay.detailed = detailed;
      }
      setOverlayVisible(overlay.poly, shouldShowSavedPlot(overlay));
      applyParcelCropBadge(overlay);
    } while (index < overlays.length && performance.now() - frameStart < 6);
    if (index < overlays.length) await nextPlotFrame();
  }
  if (plantedAreaLayer) await renderPlantedAreas(plantedAreaLayer.state);
}

function plotCameraDisplaySignature() {
  var range = Number(map3d.range);
  if (!Number.isFinite(range)) return 'unknown';

  // At overview distances, panning does not change which parcel geometry is
  // rendered. Avoid rebuilding thousands of overlays for every camera tick.
  var band = range > 80000 ? 'labels-far' : range > 6000 ? 'crops-far' : range > 2500 ? 'overview' : 'detail';
  var tilt = Number(map3d.tilt) > 60 ? 'steep' : 'flat';
  if (band !== 'detail' || !map3d.center) return band + ':' + tilt;

  var center = toLatLng(map3d.center);
  if (!Number.isFinite(center.lat) || !Number.isFinite(center.lng)) return band + ':' + tilt;
  return band + ':' + tilt + ':' + center.lat.toFixed(5) + ':' + center.lng.toFixed(5);
}

function schedulePlotDisplayRefresh(options) {
  options = options || {};
  var signature = options.camera ? plotCameraDisplaySignature() : '';
  if (options.camera && signature === plotCameraSignature) return;
  if (options.camera) plotCameraSignature = signature;
  if (plotDisplayTimer) clearTimeout(plotDisplayTimer);
  plotDisplayTimer = setTimeout(function () {
    plotDisplayTimer = null;
    refreshSavedPlotDisplay();
  }, options.immediate ? 0 : (options.camera ? 24 : 16));
}

['gmp-rangechange', 'gmp-centerchange', 'gmp-tiltchange'].forEach(function (eventName) {
  map3d.addEventListener(eventName, function () { schedulePlotDisplayRefresh({camera: true}); });
});
map3d.addEventListener('gmp-animationend', function () { schedulePlotDisplayRefresh({camera: true, immediate: true}); });


    async function loadAllMunicipalPlots() {
  var url = window.__allFarmPlotsUrl;
  if (!url) throw new Error('All plots URL is missing.');

  setStatus('Loading plots…', 'Fetching all saved polygons');
  setProgress(15);

  var res = await fetch(url, {
    method: 'GET',
    headers: { 'Accept': 'application/json' }
  });

  if (!res.ok) {
    throw new Error('Could not load all farm plots.');
  }

  var json = await res.json();
  var plots = Array.isArray(json && json.plots) ? json.plots : [];

  // The endpoint caps how many parcels it will return. Say so plainly when it
  // stopped early: a map that silently drops parcels looks complete, and someone
  // reading it has no way to tell that part of their area is missing.
  if (json && json.truncated) {
    var shown = Number(json.returned || plots.length).toLocaleString();
    var total = Number(json.total || 0).toLocaleString();
    toast('Showing ' + shown + ' of ' + total + ' parcels. Choose a municipality to see the rest.', 'warn');
  }

  savedPlotOverlays.forEach(function (overlay) { overlay.disposed = true; setOverlayVisible(overlay.poly, false); setOverlayVisible(overlay.cropBadge, false); });
  savedPlotOverlays = [];
  renderedPlotDataByFarmerId.clear();
  plotsCacheByFarmerId.clear();
  completePlotFarmers.clear();

  var grouped = new Map();

  for (var i = 0; i < plots.length; i++) {
    var pl = plots[i];
    var fid = String(pl.farmer_id || '0');

    if (!grouped.has(fid)) grouped.set(fid, []);
    grouped.get(fid).push(pl);
  }

  grouped.forEach(function (items, fid) {
    plotsCacheByFarmerId.set(String(fid), items);
    if (!json.truncated) completePlotFarmers.add(String(fid));
  });
  var groups = Array.from(grouped.entries());
  var groupIndex = 0;
  var drawn = 0;
  while (groupIndex < groups.length) {
    var frameStart = performance.now();
    do {
      var group = groups[groupIndex++];
      renderPlotsForFarmer(String(group[0]), group[1], { append: true, deferCropLoad: true });
      drawn += group[1].length;
    } while (groupIndex < groups.length && performance.now() - frameStart < 6);
    setProgress(20 + Math.round(75 * drawn / Math.max(1, plots.length)));
    setStatus('Drawing parcels…', drawn + ' of ' + plots.length);
    if (groupIndex < groups.length) await nextPlotFrame();
  }

  queueCropLayer();
  if (typeof window.__applyPlotVisibility === 'function') {
    window.__applyPlotVisibility();
  }
  setProgress(100);

  if (mapGeocodedPillEl) {
    mapGeocodedPillEl.textContent = plots.length + ' plots loaded';
  }

  setStatus('Ready', plots.length + ' plot(s) shown on the map.');
  toast(plots.length + ' plots loaded.', 'ok');

  return plots;
}

function zoomToAllLoadedPlots() {
  var b = { minLat: Infinity, maxLat: -Infinity, minLng: Infinity, maxLng: -Infinity };
  var any = false;

  for (var i = 0; i < savedPlotOverlays.length; i++) {
    var ring = savedPlotOverlays[i] && savedPlotOverlays[i].ring;
    if (!ring || !ring.length) continue;
    extendBounds(b, ring);
    any = true;
  }

  var geofenceToggle = document.getElementById('toggleMunicipalityGeofence');
  if (!geofenceToggle || geofenceToggle.checked) {
    for (var j = 0; j < municipalityGeofenceOverlays.length; j++) {
      var rings = municipalityGeofenceOverlays[j].rings || [];
      for (var k = 0; k < rings.length; k++) {
        if (!rings[k].length) continue;
        extendBounds(b, rings[k]);
        any = true;
      }
    }
  }

  if (!any) return;

  var centerLat = (b.minLat + b.maxLat) / 2;
  var centerLng = (b.minLng + b.maxLng) / 2;
  var diag = haversineMeters(
    { lat: b.minLat, lng: b.minLng },
    { lat: b.maxLat, lng: b.maxLng }
  );

  var range = clamp(diag * 2.8, 6000, 250000);
  flyTo(centerLat, centerLng, range, 1200);
}

function syncSelectedPanel(f) {
  var avatarEl = document.getElementById('selAvatar');
  parcelStatsRevision++;
  parcelStatsState = {farmerId: f ? String(f.id) : null, landStatus: f ? 'loading' : 'empty', plots: []};
  refreshSelectedParcelStats();

  if (!f) {
    window.dispatchEvent(new CustomEvent('farmers:selection-changed', {
      detail: { farmer: null }
    }));
    window.__mapUiSetText('selName', 'No farmer selected');
    window.__mapUiSetText('selFfrs', 'Choose a farmer to load their record');
    window.__mapUiSetText('selLocation', 'Use the finder, a parcel boundary, or a directory row');
    window.__mapUiSetText('selRecords', '0');
    window.__mapUiSetText('selKgs', '0.00');

    window.__mapUiSetText('selOwnerName', '—');
    window.__mapUiSetText('selOwnerFfrs', '—');
    window.__mapUiSetText('selOwnerBarangay', '—');
    window.__mapUiSetText('selOwnerMunicipality', '—');
    window.__mapUiSetText('selOwnerProvince', '—');
    window.__mapUiSetText('selOwnerFarmArea', '—');

    window.__mapUiSetHref('viewRecordsBtn', '#');

    if (avatarEl) {
      avatarEl.textContent = '—';
      avatarEl.style.backgroundImage = '';
    }
    return;
  }

  var fullName = formatName(f);
  window.dispatchEvent(new CustomEvent('farmers:selection-changed', {
    detail: { farmer: f }
  }));
  var farmLocation = (f.farm_location || f.location || '').trim();
  var farmMunicipality = (f.farm_municipality || '').trim();
  var farmProvince = (f.farm_province || '').trim();

  var prettyLocation = [farmLocation, farmMunicipality, farmProvince]
    .filter(function (v) { return String(v || '').trim() !== ''; })
    .join(', ');

  window.__mapUiSetText('selName', fullName || '—');
  window.__mapUiSetText('selFfrs', f.ffrs || '—');
  window.__mapUiSetText('selLocation', prettyLocation || '—');
  window.__mapUiSetText('selRecords', Number(f.records_count || 0));
  window.__mapUiSetText('selKgs', (Number(f.total_kgs || 0)).toFixed(2));

var ownerName = (f.owner_name || '').trim();

window.__mapUiSetText('selOwnerName', ownerName || fullName || '—');
  window.__mapUiSetText('selOwnerFfrs', f.ffrs || '—');
  window.__mapUiSetText('selOwnerBarangay', farmLocation || '—');
  window.__mapUiSetText('selOwnerMunicipality', farmMunicipality || '—');
  window.__mapUiSetText('selOwnerProvince', farmProvince || '—');
  window.__mapUiSetText(
    'selOwnerFarmArea',
    f.farm_area_ha != null && f.farm_area_ha !== ''
      ? Number(f.farm_area_ha).toFixed(2) + ' ha'
      : '—'
  );

  if (avatarEl) {
    var a = (f.first_name || 'F').charAt(0);
    var b = (f.last_name || 'L').charAt(0);
    if (f.profile_photo_url) {
      avatarEl.textContent = '';
      avatarEl.style.backgroundImage = 'url("' + String(f.profile_photo_url).replace(/"/g, '\\"') + '")';
    } else {
      avatarEl.textContent = (a + b).toUpperCase();
      avatarEl.style.backgroundImage = '';
    }
  }

  var base = window.__farmersRecordsBaseUrl || "/farmers";
  window.__mapUiSetHref(
    'viewRecordsBtn',
    base.replace(/\/$/, '') + "/" + encodeURIComponent(String(f.id)) + "/records"
  );
}
  function updatePlotCount(n) {
  var el = document.getElementById('plotCountPill');
  if (el) el.textContent = (n || 0) + ((n === 1) ? ' plot' : ' plots');

  var heroEl = document.getElementById('plotCountHero');
  if (heroEl) heroEl.textContent = (n || 0);
}

    function updatePlotTotalArea(ha) {
      var el = document.getElementById('plotAreaTotalPill');
      if (el) el.textContent = (Number(ha || 0)).toFixed(2) + ' ha total';
    }

    function sumPlotAreas(plots) {
      var sum = 0;
      for (var i7 = 0; i7 < plots.length; i7++) {
        var ring = normalizePolygonRing(plots[i7].polygon_json || plots[i7].polygon || plots[i7].polygonJson);
        var ha = (plots[i7].area_ha != null ? plots[i7].area_ha : (plots[i7].areaHa != null ? plots[i7].areaHa : null));
        if (ha == null) ha = estimateAreaHa(ring);
        sum += Number(ha || 0);
      }
      return sum;
    }


    function latRad(lat) {
  var sin = Math.sin((Number(lat) || 0) * Math.PI / 180);
  var radX2 = Math.log((1 + sin) / (1 - sin)) / 2;
  return Math.max(Math.min(radX2, Math.PI), -Math.PI) / 2;
}

function estimateStaticMapZoom(points, widthPx, heightPx, paddingPx) {
  paddingPx = paddingPx == null ? 64 : paddingPx;
  if (!points || points.length < 2) return 20;

  var minLat = Infinity, maxLat = -Infinity, minLng = Infinity, maxLng = -Infinity;
  for (var i = 0; i < points.length; i++) {
    minLat = Math.min(minLat, Number(points[i].lat));
    maxLat = Math.max(maxLat, Number(points[i].lat));
    minLng = Math.min(minLng, Number(points[i].lng));
    maxLng = Math.max(maxLng, Number(points[i].lng));
  }

  var latFraction = Math.max(1e-9, Math.abs(latRad(maxLat) - latRad(minLat)) / Math.PI);
  var lngDiff = maxLng - minLng;
  if (lngDiff < 0) lngDiff += 360;
  if (lngDiff > 180) lngDiff = 360 - lngDiff;
  var lngFraction = Math.max(1e-9, lngDiff / 360);

  function zoom(mapPx, worldPx, fraction) {
    return Math.floor(Math.log(mapPx / worldPx / fraction) / Math.LN2);
  }

  var usableW = Math.max(64, widthPx - (paddingPx * 2));
  var usableH = Math.max(64, heightPx - (paddingPx * 2));
  var z = Math.min(
    zoom(usableW, 256, lngFraction),
    zoom(usableH, 256, latFraction),
    21
  );

  return clamp(z, 1, 21);
}

function buildStaticPlotMapUrl(plot) {
  if (!plot || !plot.id) throw new Error('Plot ID is missing.');

  var template = window.__farmPlotStaticMapUrlTemplate
    || '/farm-plots/__PLOT__/static-map';

  return template.replace(
    '__PLOT__',
    encodeURIComponent(String(plot.id))
  );
}
var PRINT_LEFT_LOGO  = window.__printLeftLogo || '/images/mao-logo.jpg';
var PRINT_RIGHT_LOGO = window.__printRightLogo || '/images/ramos-logo.jpg';
function buildPrintablePlotHtml(farmer, plot) {
  var ring = normalizePolygonRing(plot.polygon_json || plot.polygon || plot.polygonJson);
  if (!ring || ring.length < 3) throw new Error('Plot has no valid polygon.');

  var pts = openRing(ring);
  if (!pts || pts.length < 3) throw new Error('Plot has no valid polygon.');

  var farmerName = farmer ? formatName(farmer) : 'Selected Farmer';
  var farmerFfrs = farmer && farmer.ffrs ? farmer.ffrs : '—';
  var farmerLocation = farmer && farmer.location ? farmer.location : '—';
  var plotName = plot.name || ('Plot #' + plot.id);
  var areaHa = plot.area_ha != null ? Number(plot.area_ha) : estimateAreaHa(pts);
  var createdAt = plot.created_at ? String(plot.created_at).split('T')[0] : '—';
  var staticMapUrl = buildStaticPlotMapUrl(plot);

  var rows = '';
  for (var i = 0; i < pts.length; i++) {
    rows += `
      <tr>
        <td>P${i + 1}</td>
        <td>${Number(pts[i].lat).toFixed(6)}</td>
        <td>${Number(pts[i].lng).toFixed(6)}</td>
      </tr>
    `;
  }

  return `<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Printable Land Plot Sheet</title>
<style>
  @page{
    size: A4 landscape;
    margin: 8mm;
  }

  *{
    box-sizing:border-box;
  }

  html,body{
    margin:0;
    padding:0;
    background:#ffffff;
    font-family:Arial,Helvetica,sans-serif;
    color:#111827;
  }

  body{
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .sheet-wrap{
    padding:0;
  }

  .page{
    width:auto;
    min-height:auto;
    margin:0;
    background:#ffffff;
    box-shadow:none;
    padding:8mm 10mm 10mm;
    break-inside:avoid;
    page-break-inside:avoid;
  }

  .header{
    display:grid;
    grid-template-columns:22mm 1fr 22mm;
    align-items:center;
    gap:8mm;
    margin-bottom:4mm;
  }

  .logo-wrap{
    display:flex;
    align-items:center;
    justify-content:center;
  }

  .logo-wrap img{
    width:18mm;
    height:18mm;
    object-fit:contain;
    display:block;
  }

  .header-center{
    text-align:center;
  }

  .office-title{
    font-size:18px;
    font-weight:800;
    line-height:1.2;
    color:#111827;
  }

  .office-sub{
    margin-top:3px;
    font-size:11px;
    color:#64748b;
    letter-spacing:.2px;
  }

  .header-rule{
    margin-top:3mm;
    border-top:1.5px solid #111827;
  }

  .sheet-title{
    text-align:center;
    font-size:18px;
    font-weight:900;
    letter-spacing:.6px;
    margin:5mm 0 5mm;
  }

  .content-grid{
    display:grid;
    grid-template-columns:1.55fr 1fr;
    gap:8mm;
    align-items:start;
    break-inside:avoid;
    page-break-inside:avoid;
  }

  .map-card,
  .side-col,
  .details-grid,
  .coords{
    break-inside:avoid;
    page-break-inside:avoid;
  }

  .map-card{
    border:1px solid #cbd5e1;
    border-radius:14px;
    overflow:hidden;
    background:#f8fafc;
  }

  .map-card-head{
    padding:10px 12px;
    border-bottom:1px solid #dbe4ef;
    background:#ffffff;
  }

  .map-title{
    font-size:16px;
    font-weight:800;
    margin:0;
    color:#111827;
  }

  .map-subtitle{
    margin:4px 0 0;
    font-size:11px;
    color:#64748b;
  }

  .map-card img{
    width:100%;
    height:auto;
    max-height:105mm;
    display:block;
    object-fit:contain;
    object-position:center center;
    background:#eef4fb;
  }

  .side-col{
    display:flex;
    flex-direction:column;
    gap:5mm;
  }

  .details-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:3.5mm;
  }

  .detail-card{
    border:1px solid #dbe4ef;
    border-radius:12px;
    background:#ffffff;
    padding:8px 10px;
    min-height:58px;
  }

  .detail-k{
    font-size:10px;
    font-weight:700;
    color:#6b7280;
    text-transform:uppercase;
    letter-spacing:.3px;
    margin-bottom:3px;
  }

  .detail-v{
    font-size:13px;
    font-weight:800;
    color:#111827;
    word-break:break-word;
    line-height:1.25;
  }

  .coords{
    border:1px solid #dbe4ef;
    border-radius:12px;
    overflow:hidden;
    background:#ffffff;
  }

  .coords-head{
    padding:8px 10px;
    background:#f8fafc;
    border-bottom:1px solid #dbe4ef;
    font-size:13px;
    font-weight:800;
    color:#111827;
  }

  table{
    width:100%;
    border-collapse:collapse;
  }

  thead th{
    background:#eef4ff;
    color:#1d4ed8;
    font-size:10px;
    text-align:left;
    padding:6px 8px;
    border-bottom:1px solid #dbe4ef;
  }

  tbody td{
    font-size:10px;
    padding:6px 8px;
    border-bottom:1px solid #e5e7eb;
    vertical-align:top;
  }

  tbody td:nth-child(2),
  tbody td:nth-child(3){
    font-family:monospace;
  }

  tbody tr:last-child td{
    border-bottom:none;
  }

  .footer{
    margin-top:8mm;
    position:static;
  }

  .signature-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14mm;
    align-items:end;
  }

  .signature-item{
    display:flex;
    align-items:flex-end;
    gap:8px;
  }

  .signature-label{
    font-size:12px;
    font-weight:500;
    color:#111827;
    white-space:nowrap;
  }

  .signature-line{
    flex:1;
    min-width:40mm;
    height:16px;
    border-bottom:1.2px solid #111827;
  }

  @media print{
    html,body{
      background:#ffffff;
    }

    .sheet-wrap{
      padding:0;
    }

    .page{
      margin:0;
      box-shadow:none;
    }
  }
</style>
</head>
<body>
  <div class="sheet-wrap">
    <div class="page">
      <div class="header">
        <div class="logo-wrap">
          <img src="${PRINT_LEFT_LOGO}" alt="Left Logo" onerror="this.style.visibility='hidden';">
        </div>

        <div class="header-center">
          <div class="office-title">Municipal Agriculture Office – Ramos</div>
          <div class="office-sub">Printable land plot information sheet</div>
          <div class="header-rule"></div>
        </div>

        <div class="logo-wrap">
          <img src="${PRINT_RIGHT_LOGO}" alt="Right Logo" onerror="this.style.visibility='hidden';">
        </div>
      </div>

      <div class="sheet-title">LAND PLOT INFORMATION</div>

      <div class="content-grid">
        <div class="map-card">
          <div class="map-card-head">
            <div class="map-title">Plot Map</div>
            <div class="map-subtitle">Exported view focused on the selected land plot.</div>
          </div>
          <img id="plotStaticMap" src="${staticMapUrl}" alt="Plot map">
        </div>

        <div class="side-col">
          <div class="details-grid">
            <div class="detail-card">
              <div class="detail-k">Farmer</div>
              <div class="detail-v">${escapeXml(farmerName)}</div>
            </div>

            <div class="detail-card">
              <div class="detail-k">FFRS</div>
              <div class="detail-v">${escapeXml(farmerFfrs)}</div>
            </div>

            <div class="detail-card">
              <div class="detail-k">Location</div>
              <div class="detail-v">${escapeXml(farmerLocation)}</div>
            </div>

            <div class="detail-card">
              <div class="detail-k">Plot Name</div>
              <div class="detail-v">${escapeXml(plotName)}</div>
            </div>

            <div class="detail-card">
              <div class="detail-k">Area</div>
              <div class="detail-v">${areaHa.toFixed(2)} ha</div>
            </div>

            <div class="detail-card">
              <div class="detail-k">Created</div>
              <div class="detail-v">${escapeXml(createdAt)}</div>
            </div>
          </div>

          <div class="coords">
            <div class="coords-head">Coordinates</div>
            <table>
              <thead>
                <tr>
                  <th>Point</th>
                  <th>Latitude</th>
                  <th>Longitude</th>
                </tr>
              </thead>
              <tbody>
                ${rows}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="footer">
        <div class="signature-grid">
          <div class="signature-item">
            <span class="signature-label">Prepared By:</span>
            <span class="signature-line"></span>
          </div>
          <div class="signature-item">
            <span class="signature-label">Certified By:</span>
            <span class="signature-line"></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>`;
}

function printPlotSheet(farmer, plot) {
  var html = buildPrintablePlotHtml(farmer, plot);

  var iframe = document.createElement('iframe');
  iframe.style.position = 'fixed';
  iframe.style.right = '0';
  iframe.style.bottom = '0';
  iframe.style.width = '0';
  iframe.style.height = '0';
  iframe.style.border = '0';
  document.body.appendChild(iframe);

  var doc = iframe.contentWindow.document;
  doc.open();
  doc.write(html);
  doc.close();

  var waitUntilReady = function () {
    var img = doc.getElementById('plotStaticMap');

    if (!img) {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
      return;
    }

    if (img.complete && img.naturalWidth > 0) {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();

      setTimeout(function () {
        if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
      }, 1500);
      return;
    }

    img.onload = function () {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();

      setTimeout(function () {
        if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
      }, 1500);
    };

    img.onerror = function () {
      alert('Static map failed to load in print view.');
    };
  };

  setTimeout(waitUntilReady, 400);
}
    function buildSuggestedPlotName(plots) {
      var f = selectedFarmerId ? (farmersById.get(String(selectedFarmerId)) || dataById.get(String(selectedFarmerId))) : null;
      if (!f) return 'e.g., North Field';

      var parts = [];
      if ((f.last_name || '').trim()) parts.push((f.last_name || '').trim());
      else parts.push(formatName(f));

      var nextNo = ((plots && plots.length) ? plots.length : 0) + 1;
      return 'e.g., ' + parts.join(' ') + ' Plot ' + nextNo;
    }

    function syncSuggestedPlotName(plots, fillIfEmpty) {
      if (!plotNameInputEl) return;
      plotNameInputEl.placeholder = buildSuggestedPlotName(plots);
      if (fillIfEmpty && !String(plotNameInputEl.value || '').trim()) {
        plotNameInputEl.value = buildSuggestedPlotName(plots).replace(/^e\.g\.,\s*/i, '');
      }
    }

    function findSelectedFarmerPlots() {
      if (!selectedFarmerId) return [];
      return plotsCacheByFarmerId.get(String(selectedFarmerId)) || [];
    }

    function getPlotById(plotId) {
      var plots = findSelectedFarmerPlots();
      for (var i9 = 0; i9 < plots.length; i9++) {
        if (String(plots[i9].id) === String(plotId)) return plots[i9];
      }
      return null;
    }

    function focusPlotById(plotId) {
      selectSavedPlot(plotId);
      refreshPlantedAreas(false);
      var plots = findSelectedFarmerPlots();
      for (var i10 = 0; i10 < plots.length; i10++) {
        if (String(plots[i10].id) !== String(plotId)) continue;
        var ring = normalizePolygonRing(plots[i10].polygon_json || plots[i10].polygon || plots[i10].polygonJson);
        if (ring && ring.length >= 3) zoomToRing(ring, 4.2, 700, 18000);
        return;
      }
    }

    function buildPlotSheetSvg(farmer, plot) {
      var ring = normalizePolygonRing(plot.polygon_json || plot.polygon || plot.polygonJson);
      if (!ring || ring.length < 3) throw new Error('Plot has no valid polygon.');

var plotColor = getEffectivePlotColor(plot);
      var rgb = hexToRgb(plotColor);
      var areaHa = plot.area_ha != null ? Number(plot.area_ha) : estimateAreaHa(ring);

      var centroidLat = 0;
      var centroidLng = 0;
      for (var c2 = 0; c2 < ring.length; c2++) {
        centroidLat += ring[c2].lat;
        centroidLng += ring[c2].lng;
      }
      centroidLat /= ring.length;
      centroidLng /= ring.length;

      var width = 1600;
      var height = 1250;
      var mapX = 70, mapY = 170, mapW = 920, mapH = 470;
      var rightX = 1040, rightY = 170, rightW = 490, rightH = 740;

      var minLat = Infinity, maxLat = -Infinity, minLng = Infinity, maxLng = -Infinity;
      for (var j3 = 0; j3 < ring.length; j3++) {
        minLat = Math.min(minLat, ring[j3].lat);
        maxLat = Math.max(maxLat, ring[j3].lat);
        minLng = Math.min(minLng, ring[j3].lng);
        maxLng = Math.max(maxLng, ring[j3].lng);
      }

      var pad = 70;
      var innerW = mapW - (pad * 2);
      var innerH = mapH - (pad * 2);

      function proj(pt) {
        var xNorm = (pt.lng - minLng) / ((maxLng - minLng) || 1);
        var yNorm = (maxLat - pt.lat) / ((maxLat - minLat) || 1);
        return {
          x: mapX + pad + (xNorm * innerW),
          y: mapY + pad + (yNorm * innerH)
        };
      }

      var points = [];
      for (var k2 = 0; k2 < ring.length; k2++) points.push(proj(ring[k2]));

      var polyPoints = points.map(function (p) {
        return p.x.toFixed(2) + ',' + p.y.toFixed(2);
      }).join(' ');

      var cx = 0, cy = 0;
      for (var n2 = 0; n2 < points.length; n2++) {
        cx += points[n2].x;
        cy += points[n2].y;
      }
      cx /= points.length;
      cy /= points.length;

      var coordinatePoints = openRing(ring);
      var rows = '';
      var maxRows = Math.min(coordinatePoints.length, 10);
      for (var r2 = 0; r2 < maxRows; r2++) {
        var y = 835 + (r2 * 28);
        rows += ''
          + '<line x1="85" y1="' + (y + 12) + '" x2="975" y2="' + (y + 12) + '" stroke="#dbe4ef" stroke-width="1"/>'
          + '<text x="110" y="' + y + '" font-size="16" font-weight="700" fill="#0f172a">P' + (r2 + 1) + '</text>'
          + '<text x="250" y="' + y + '" font-size="16" fill="#0f172a" font-family="monospace">' + coordinatePoints[r2].lat.toFixed(6) + '</text>'
          + '<text x="550" y="' + y + '" font-size="16" fill="#0f172a" font-family="monospace">' + coordinatePoints[r2].lng.toFixed(6) + '</text>';
      }
      if (coordinatePoints.length > maxRows) {
        rows += '<text x="110" y="1125" font-size="15" font-weight="700" fill="#64748b">+ ' + (coordinatePoints.length - maxRows) + ' additional corner point(s)</text>';
      }


      var createdAt = plot.created_at ? String(plot.created_at).split('T')[0] : '—';
      var farmerName = farmer ? formatName(farmer) : 'Selected Farmer';
      var farmerLocation = farmer && farmer.location ? farmer.location : '—';
      var farmerFfrs = farmer && farmer.ffrs ? farmer.ffrs : '—';
      var plotName = plot.name || ('Plot #' + plot.id);

      var svg = '';
      svg += '<svg xmlns="http://www.w3.org/2000/svg" width="' + width + '" height="' + height + '" viewBox="0 0 ' + width + ' ' + height + '">';
      svg += '<rect width="100%" height="100%" fill="#f4f7fb"/>';
      svg += '<rect x="20" y="20" width="1560" height="' + (height - 40) + '" rx="28" fill="#f8fbff" stroke="#d7e3f1" stroke-width="2"/>';

      svg += '<text x="60" y="90" font-size="42" font-weight="800" fill="#0f172a">Printable Land Plot Sheet</text>';
      svg += '<text x="60" y="125" font-size="20" fill="#64748b">Generated from your saved polygon data for download and printing.</text>';

      svg += '<rect x="60" y="145" width="135" height="34" rx="17" fill="#e8f0ff"/>';
      svg += '<text x="128" y="168" font-size="15" font-weight="700" text-anchor="middle" fill="#2563eb">LAND PLOT</text>';

      svg += '<rect x="' + mapX + '" y="' + mapY + '" width="' + mapW + '" height="' + mapH + '" rx="24" fill="#edf3f8" stroke="#d7e3f1" stroke-width="2"/>';

      for (var gx = mapX + 25; gx < mapX + mapW; gx += 55) {
        svg += '<line x1="' + gx + '" y1="' + (mapY + 15) + '" x2="' + gx + '" y2="' + (mapY + mapH - 15) + '" stroke="#d7e3f1" stroke-width="1"/>';
      }
      for (var gy = mapY + 15; gy < mapY + mapH; gy += 55) {
        svg += '<line x1="' + (mapX + 15) + '" y1="' + gy + '" x2="' + (mapX + mapW - 15) + '" y2="' + gy + '" stroke="#d7e3f1" stroke-width="1"/>';
      }

      svg += '<text x="85" y="210" font-size="34" font-weight="800" fill="#0f172a">Plot preview</text>';
      svg += '<text x="85" y="242" font-size="18" fill="#64748b">Polygon preview exported from the selected farmer plot.</text>';

      svg += '<polygon points="' + polyPoints + '" fill="rgba(' + rgb.r + ',' + rgb.g + ',' + rgb.b + ',0.18)" stroke="' + plotColor + '" stroke-width="6"/>';

      svg += '<text x="' + (mapX + mapW - 70) + '" y="' + (mapY + 55) + '" font-size="28" font-weight="800" text-anchor="middle" fill="#0f172a">N</text>';
      svg += '<polygon points="' + (mapX + mapW - 70) + ',' + (mapY + 68) + ' ' + (mapX + mapW - 90) + ',' + (mapY + 110) + ' ' + (mapX + mapW - 50) + ',' + (mapY + 110) + '" fill="#0f172a"/>';

      svg += '<rect x="70" y="670" width="920" height="500" rx="22" fill="#ffffff" stroke="#dbe4ef" stroke-width="2"/>';
      svg += '<text x="85" y="710" font-size="30" font-weight="800" fill="#0f172a">Coordinates</text>';
      svg += '<text x="85" y="738" font-size="17" fill="#64748b">GPS corner points used to define this parcel.</text>';

      svg += '<rect x="82" y="760" width="895" height="42" rx="16" fill="#e8f0ff"/>';
      svg += '<text x="110" y="787" font-size="18" font-weight="700" fill="#2563eb">Point</text>';
      svg += '<text x="250" y="787" font-size="18" font-weight="700" fill="#2563eb">Latitude</text>';
      svg += '<text x="550" y="787" font-size="18" font-weight="700" fill="#2563eb">Longitude</text>';
      svg += rows;

      svg += '<rect x="' + rightX + '" y="' + rightY + '" width="' + rightW + '" height="' + rightH + '" rx="24" fill="#ffffff" stroke="#dbe4ef" stroke-width="2"/>';
      svg += '<text x="' + (rightX + 25) + '" y="' + (rightY + 45) + '" font-size="34" font-weight="800" fill="#0f172a">Plot summary</text>';

      svg += '<rect x="' + (rightX + 25) + '" y="' + (rightY + 80) + '" width="205" height="90" rx="18" fill="#fbfdff" stroke="#dbe4ef"/>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 110) + '" font-size="16" font-weight="700" fill="#64748b">Plot Name</text>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 145) + '" font-size="22" font-weight="800" fill="#0f172a">' + escapeXml(plotName) + '</text>';

      svg += '<rect x="' + (rightX + 255) + '" y="' + (rightY + 80) + '" width="210" height="90" rx="18" fill="#fbfdff" stroke="#dbe4ef"/>';
      svg += '<text x="' + (rightX + 270) + '" y="' + (rightY + 110) + '" font-size="16" font-weight="700" fill="#64748b">Plot Color</text>';
      svg += '<rect x="' + (rightX + 270) + '" y="' + (rightY + 124) + '" width="28" height="28" rx="6" fill="' + plotColor + '"/>';
      svg += '<text x="' + (rightX + 308) + '" y="' + (rightY + 145) + '" font-size="24" font-weight="800" fill="#0f172a">' + plotColor + '</text>';

      svg += '<rect x="' + (rightX + 25) + '" y="' + (rightY + 190) + '" width="205" height="90" rx="18" fill="#fbfdff" stroke="#dbe4ef"/>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 220) + '" font-size="16" font-weight="700" fill="#64748b">Area</text>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 255) + '" font-size="24" font-weight="800" fill="#0f172a">' + areaHa.toFixed(2) + ' ha</text>';

      svg += '<rect x="' + (rightX + 255) + '" y="' + (rightY + 190) + '" width="210" height="90" rx="18" fill="#fbfdff" stroke="#dbe4ef"/>';
      svg += '<text x="' + (rightX + 270) + '" y="' + (rightY + 220) + '" font-size="16" font-weight="700" fill="#64748b">Vertices</text>';
      svg += '<text x="' + (rightX + 270) + '" y="' + (rightY + 255) + '" font-size="24" font-weight="800" fill="#0f172a">' + coordinatePoints.length + ' corners</text>';

      svg += '<rect x="' + (rightX + 25) + '" y="' + (rightY + 305) + '" width="' + (rightW - 50) + '" height="405" rx="18" fill="#fbfdff" stroke="#dbe4ef"/>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 345) + '" font-size="16" font-weight="700" fill="#64748b">Farmer</text>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 377) + '" font-size="24" font-weight="800" fill="#0f172a">' + escapeXml(farmerName) + '</text>';
      svg += '<line x1="' + (rightX + 40) + '" y1="' + (rightY + 395) + '" x2="' + (rightX + rightW - 40) + '" y2="' + (rightY + 395) + '" stroke="#dbe4ef"/>';

      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 430) + '" font-size="16" font-weight="700" fill="#64748b">FFRS</text>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 462) + '" font-size="22" fill="#0f172a">' + escapeXml(farmerFfrs) + '</text>';
      svg += '<line x1="' + (rightX + 40) + '" y1="' + (rightY + 480) + '" x2="' + (rightX + rightW - 40) + '" y2="' + (rightY + 480) + '" stroke="#dbe4ef"/>';

      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 515) + '" font-size="16" font-weight="700" fill="#64748b">Location</text>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 547) + '" font-size="20" fill="#0f172a">' + escapeXml(farmerLocation) + '</text>';
      svg += '<line x1="' + (rightX + 40) + '" y1="' + (rightY + 565) + '" x2="' + (rightX + rightW - 40) + '" y2="' + (rightY + 565) + '" stroke="#dbe4ef"/>';

      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 600) + '" font-size="16" font-weight="700" fill="#64748b">Centroid Lat</text>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 632) + '" font-size="22" fill="#0f172a" font-family="monospace">' + centroidLat.toFixed(6) + '</text>';

      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 675) + '" font-size="16" font-weight="700" fill="#64748b">Centroid Lng</text>';
      svg += '<text x="' + (rightX + 40) + '" y="' + (rightY + 707) + '" font-size="22" fill="#0f172a" font-family="monospace">' + centroidLng.toFixed(6) + '</text>';

      svg += '<text x="' + (rightX + 25) + '" y="' + (rightY + 735) + '" font-size="16" fill="#64748b">Created: ' + escapeXml(createdAt) + '</text>';

      svg += '<text x="60" y="' + (height - 45) + '" font-size="16" fill="#64748b">Generated from the selected plot. Suitable for download or print.</text>';
      svg += '<text x="1530" y="' + (height - 45) + '" font-size="16" font-weight="700" text-anchor="end" fill="#0f172a">PNG export</text>';

      svg += '</svg>';
      return svg;
    }

    function svgToPngBlob(svgMarkup, width, height) {
      width = width || 1600;
      height = height || 1000;

      return new Promise(function (resolve, reject) {
        var blob = new Blob([svgMarkup], { type: 'image/svg+xml;charset=utf-8' });
        var url = URL.createObjectURL(blob);
        var img = new Image();

        img.onload = function () {
          try {
            var canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;

            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(function (pngBlob) {
              URL.revokeObjectURL(url);
              if (!pngBlob) return reject(new Error('Could not create PNG.'));
              resolve(pngBlob);
            }, 'image/png', 1);
          } catch (err) {
            URL.revokeObjectURL(url);
            reject(err);
          }
        };

        img.onerror = function () {
          URL.revokeObjectURL(url);
          reject(new Error('Could not render SVG.'));
        };

        img.src = url;
      });
    }

async function downloadPlotSheetPng(farmer, plot) {
  var ring = normalizePolygonRing(plot.polygon_json || plot.polygon || plot.polygonJson);
  if (!ring || ring.length < 3) {
    throw new Error('Plot has no valid polygon.');
  }

  var fileBase = safeFilename((farmer ? formatName(farmer) : 'farmer') + '_' + (plot.name || ('plot_' + plot.id)));
  var exportWidth = 2600;
  var exportPoints = openRing(ring);
  var exportVisibleRows = Math.min(exportPoints.length, 12);
  var exportHasMoreRows = exportPoints.length > exportVisibleRows;
  var exportTableHeight = 188 + (exportVisibleRows * 34) + (exportHasMoreRows ? 36 : 0);
  var exportHeight = Math.max(1700, 1180 + exportTableHeight + 160);

  function downloadBlob(blob, name) {
    return new Promise(function (resolve) {
      var a = document.createElement('a');
      var dlUrl = URL.createObjectURL(blob);
      a.href = dlUrl;
      a.download = name;
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(function () {
        URL.revokeObjectURL(dlUrl);
        resolve();
      }, 1500);
    });
  }

  function loadImage(url, allowFailure) {
    return new Promise(function (resolve, reject) {
      if (!url) {
        if (allowFailure) return resolve(null);
        return reject(new Error('Image URL is missing.'));
      }

      var img = new Image();
      if (/^https?:/i.test(url)) img.crossOrigin = 'anonymous';

      img.onload = function () { resolve(img); };
      img.onerror = function () {
        if (allowFailure) return resolve(null);
        reject(new Error('Failed to load image.'));
      };
      img.src = url;
    });
  }

  function roundedRectPath(ctx, x, y, w, h, r) {
    r = Math.max(0, Math.min(r, Math.min(w, h) / 2));
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  function fillRoundedRect(ctx, x, y, w, h, r, color) {
    ctx.save();
    roundedRectPath(ctx, x, y, w, h, r);
    ctx.fillStyle = color;
    ctx.fill();
    ctx.restore();
  }

  function strokeRoundedRect(ctx, x, y, w, h, r, color, lineWidth) {
    ctx.save();
    roundedRectPath(ctx, x, y, w, h, r);
    ctx.strokeStyle = color;
    ctx.lineWidth = lineWidth || 1;
    ctx.stroke();
    ctx.restore();
  }

 function drawImageContain(ctx, img, x, y, w, h, bgColor) {
  var iw = img.naturalWidth || img.width;
  var ih = img.naturalHeight || img.height;

  if (bgColor) {
    ctx.fillStyle = bgColor;
    ctx.fillRect(x, y, w, h);
  }

  var scale = Math.min(w / iw, h / ih);
  var dw = iw * scale;
  var dh = ih * scale;
  var dx = x + (w - dw) / 2;
  var dy = y + (h - dh) / 2;

  ctx.drawImage(img, dx, dy, dw, dh);
}
  function drawWrappedText(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
    text = String(text || '');
    var words = text.split(/\s+/).filter(Boolean);
    var lines = [];
    var line = '';

    for (var i = 0; i < words.length; i++) {
      var test = line ? (line + ' ' + words[i]) : words[i];
      if (ctx.measureText(test).width <= maxWidth || !line) {
        line = test;
      } else {
        lines.push(line);
        line = words[i];
      }
    }
    if (line) lines.push(line);

    if (maxLines && lines.length > maxLines) {
      lines = lines.slice(0, maxLines);
      var last = lines[lines.length - 1];
      while (last && ctx.measureText(last + '...').width > maxWidth) {
        last = last.slice(0, -1);
      }
      lines[lines.length - 1] = (last || '').trim() + '...';
    }

    for (var j = 0; j < lines.length; j++) {
      ctx.fillText(lines[j], x, y + (j * lineHeight));
    }

    return lines.length;
  }

  function drawLabelValueCard(ctx, x, y, w, h, label, value, colorSwatch) {
    fillRoundedRect(ctx, x, y, w, h, 26, '#ffffff');
    strokeRoundedRect(ctx, x, y, w, h, 26, '#dbe4ef', 2);

    ctx.fillStyle = '#64748b';
    ctx.font = '700 24px Arial';
    ctx.fillText(label, x + 28, y + 42);

    if (colorSwatch) {
      fillRoundedRect(ctx, x + 28, y + 58, 34, 34, 8, colorSwatch);
      ctx.fillStyle = '#0f172a';
      ctx.font = '800 34px Arial';
      ctx.fillText(String(value || ''), x + 76, y + 86);
      return;
    }

    ctx.fillStyle = '#0f172a';
    ctx.font = '800 36px Arial';
    drawWrappedText(ctx, String(value || ''), x + 28, y + 86, w - 56, 40, 2);
  }

  function drawFallbackPlot(ctx, ringPts, x, y, w, h, colorHex) {
    var pts = openRing(ringPts);
    if (!pts.length) return;

    var minLat = Infinity, maxLat = -Infinity, minLng = Infinity, maxLng = -Infinity;
    for (var i = 0; i < pts.length; i++) {
      minLat = Math.min(minLat, pts[i].lat);
      maxLat = Math.max(maxLat, pts[i].lat);
      minLng = Math.min(minLng, pts[i].lng);
      maxLng = Math.max(maxLng, pts[i].lng);
    }

    var pad = 70;
    var innerW = Math.max(10, w - (pad * 2));
    var innerH = Math.max(10, h - (pad * 2));

    ctx.save();
    roundedRectPath(ctx, x, y, w, h, 28);
    ctx.clip();

    ctx.fillStyle = '#eef4fb';
    ctx.fillRect(x, y, w, h);

    ctx.strokeStyle = '#d7e3f1';
    ctx.lineWidth = 1;
    for (var gx = x + 20; gx < x + w; gx += 70) {
      ctx.beginPath();
      ctx.moveTo(gx, y + 20);
      ctx.lineTo(gx, y + h - 20);
      ctx.stroke();
    }
    for (var gy = y + 20; gy < y + h; gy += 70) {
      ctx.beginPath();
      ctx.moveTo(x + 20, gy);
      ctx.lineTo(x + w - 20, gy);
      ctx.stroke();
    }

    var rgb = hexToRgb(colorHex);
    ctx.beginPath();
    for (var j = 0; j < pts.length; j++) {
      var px = x + pad + (((pts[j].lng - minLng) / ((maxLng - minLng) || 1)) * innerW);
      var py = y + pad + (((maxLat - pts[j].lat) / ((maxLat - minLat) || 1)) * innerH);
      if (j === 0) ctx.moveTo(px, py);
      else ctx.lineTo(px, py);
    }
    ctx.closePath();
    ctx.fillStyle = 'rgba(' + rgb.r + ',' + rgb.g + ',' + rgb.b + ',0.22)';
    ctx.fill();
    ctx.lineWidth = 8;
    ctx.strokeStyle = colorHex;
    ctx.stroke();

    ctx.restore();
  }

  function composeCanvas(mapImg, leftLogo, rightLogo) {
    var canvas = document.createElement('canvas');
    canvas.width = exportWidth;
    canvas.height = exportHeight;
    var ctx = canvas.getContext('2d');
var colorHex = getEffectivePlotColor(plot);
    var plotName = plot.name || ('Plot #' + plot.id);
    var farmerName = farmer ? formatName(farmer) : 'Selected Farmer';
    var farmerFfrs = farmer && farmer.ffrs ? farmer.ffrs : '-';
    var farmerLocation = farmer && farmer.location ? farmer.location : '-';
    var areaHa = plot.area_ha != null ? Number(plot.area_ha) : estimateAreaHa(ring);
    var createdAt = plot.created_at ? String(plot.created_at).split('T')[0] : '-';
    var vertexCount = openRing(ring).length;

    ctx.fillStyle = '#edf3f8';
    ctx.fillRect(0, 0, exportWidth, exportHeight);

    fillRoundedRect(ctx, 26, 26, exportWidth - 52, exportHeight - 52, 34, '#f8fbff');
    strokeRoundedRect(ctx, 26, 26, exportWidth - 52, exportHeight - 52, 34, '#d7e3f1', 2);

    if (leftLogo) ctx.drawImage(leftLogo, 72, 48, 82, 82);
    if (rightLogo) ctx.drawImage(rightLogo, exportWidth - 154, 48, 82, 82);

    ctx.fillStyle = '#0f172a';
    ctx.font = '800 42px Arial';
    ctx.fillText('LAND PLOT EXPORT', 190, 82);
    ctx.fillStyle = '#64748b';
    ctx.font = '500 24px Arial';
    ctx.fillText('High resolution downloaded plot image', 190, 118);

    fillRoundedRect(ctx, 72, 142, 168, 38, 19, '#e8f0ff');
    ctx.fillStyle = '#2563eb';
    ctx.font = '700 20px Arial';
    ctx.fillText('MAXIMIZED VIEW', 96, 168);

    var mapX = 72;
    var mapY = 210;
    var mapW = 1650;
    var mapH = 930;
    var sideX = 1760;
    var sideY = 210;
    var sideW = 760;
    var tableX = 72;
    var tableY = 1180;
    var tableW = 2448;
    var tableH = exportTableHeight;

    fillRoundedRect(ctx, mapX, mapY, mapW, mapH, 28, '#ffffff');
    strokeRoundedRect(ctx, mapX, mapY, mapW, mapH, 28, '#dbe4ef', 2);

    ctx.fillStyle = '#0f172a';
    ctx.font = '800 30px Arial';
    ctx.fillText(mapImg ? 'Satellite plot map' : 'Parcel boundary preview', mapX + 28, mapY + 44);
    ctx.fillStyle = '#64748b';
    ctx.font = '500 20px Arial';
    ctx.fillText(
      mapImg
        ? 'Satellite view focused on the selected land plot.'
        : 'Coordinate-grid fallback. The server-side satellite image was unavailable.',
      mapX + 28,
      mapY + 74
    );

    var mapInnerX = mapX + 24;
    var mapInnerY = mapY + 92;
    var mapInnerW = mapW - 48;
    var mapInnerH = mapH - 116;

    ctx.save();
    roundedRectPath(ctx, mapInnerX, mapInnerY, mapInnerW, mapInnerH, 24);
    ctx.clip();
    if (mapImg) {
     drawImageContain(ctx, mapImg, mapInnerX, mapInnerY, mapInnerW, mapInnerH, '#eef4fb');
    } else {
      drawFallbackPlot(ctx, ring, mapInnerX, mapInnerY, mapInnerW, mapInnerH, colorHex);
    }
    ctx.restore();
    strokeRoundedRect(ctx, mapInnerX, mapInnerY, mapInnerW, mapInnerH, 24, '#dbe4ef', 2);

    fillRoundedRect(ctx, mapX + mapW - 230, mapY + 30, 180, 40, 20, 'rgba(255,255,255,0.92)');
    strokeRoundedRect(ctx, mapX + mapW - 230, mapY + 30, 180, 40, 20, '#dbe4ef', 1.5);
    ctx.fillStyle = '#0f172a';
    ctx.font = '700 20px Arial';
    ctx.fillText('Area: ' + areaHa.toFixed(2) + ' ha', mapX + mapW - 210, mapY + 57);

    fillRoundedRect(ctx, sideX, sideY, sideW, 930, 28, '#ffffff');
    strokeRoundedRect(ctx, sideX, sideY, sideW, 930, 28, '#dbe4ef', 2);
    ctx.fillStyle = '#0f172a';
    ctx.font = '800 30px Arial';
    ctx.fillText('Plot summary', sideX + 28, sideY + 46);

    drawLabelValueCard(ctx, sideX + 24, sideY + 74, 330, 120, 'Plot Name', plotName);
    drawLabelValueCard(ctx, sideX + 382, sideY + 74, 330, 120, 'Plot Color', colorHex, colorHex);
    drawLabelValueCard(ctx, sideX + 24, sideY + 216, 330, 120, 'Area', areaHa.toFixed(2) + ' ha');
    drawLabelValueCard(ctx, sideX + 382, sideY + 216, 330, 120, 'Vertices', String(vertexCount));
    drawLabelValueCard(ctx, sideX + 24, sideY + 358, 688, 120, 'Farmer', farmerName);
    drawLabelValueCard(ctx, sideX + 24, sideY + 500, 688, 120, 'FFRS', farmerFfrs);
    drawLabelValueCard(ctx, sideX + 24, sideY + 642, 688, 150, 'Location', farmerLocation);
    drawLabelValueCard(ctx, sideX + 24, sideY + 814, 688, 88, 'Created', createdAt);

    fillRoundedRect(ctx, tableX, tableY, tableW, tableH, 28, '#ffffff');
    strokeRoundedRect(ctx, tableX, tableY, tableW, tableH, 28, '#dbe4ef', 2);
    ctx.fillStyle = '#0f172a';
    ctx.font = '800 28px Arial';
    ctx.fillText('Coordinates', tableX + 24, tableY + 42);
    ctx.fillStyle = '#64748b';
    ctx.font = '500 18px Arial';
    ctx.fillText('GPS corner points used to define this parcel.', tableX + 24, tableY + 70);

    var headerY = tableY + 94;
    fillRoundedRect(ctx, tableX + 18, headerY, tableW - 36, 48, 18, '#e8f0ff');
    ctx.fillStyle = '#2563eb';
    ctx.font = '700 19px Arial';
    ctx.fillText('Point', tableX + 48, headerY + 31);
    ctx.fillText('Latitude', tableX + 240, headerY + 31);
    ctx.fillText('Longitude', tableX + 710, headerY + 31);

    var pts = exportPoints;
    var maxRows = exportVisibleRows;
    var rowY = headerY + 72;
    ctx.font = '600 18px Arial';
    for (var r = 0; r < maxRows; r++) {
      var y = rowY + (r * 34);
      ctx.strokeStyle = '#dbe4ef';
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(tableX + 24, y + 12);
      ctx.lineTo(tableX + tableW - 24, y + 12);
      ctx.stroke();

      ctx.fillStyle = '#0f172a';
      ctx.fillText('P' + (r + 1), tableX + 48, y);
      ctx.font = '16px monospace';
      ctx.fillText(Number(pts[r].lat).toFixed(6), tableX + 240, y);
      ctx.fillText(Number(pts[r].lng).toFixed(6), tableX + 710, y);
      ctx.font = '600 18px Arial';
    }

    if (pts.length > maxRows) {
      ctx.fillStyle = '#64748b';
      ctx.font = '600 18px Arial';
      ctx.fillText('... ' + (pts.length - maxRows) + ' more point(s)', tableX + 48, rowY + (maxRows * 34) + 8);
    }

    ctx.fillStyle = '#64748b';
    ctx.font = '500 18px Arial';
    ctx.fillText('Prepared By:', exportWidth - 700, exportHeight - 70);
    ctx.fillText('Certified By:', exportWidth - 360, exportHeight - 70);
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(exportWidth - 560, exportHeight - 76);
    ctx.lineTo(exportWidth - 390, exportHeight - 76);
    ctx.moveTo(exportWidth - 215, exportHeight - 76);
    ctx.lineTo(exportWidth - 45, exportHeight - 76);
    ctx.stroke();

    return canvas;
  }

  function canvasToPngBlob(canvas) {
    return new Promise(function (resolve, reject) {
      try {
        canvas.toBlob(function (blob) {
          if (!blob) return reject(new Error('Could not create PNG.'));
          resolve(blob);
        }, 'image/png', 1);
      } catch (err) {
        reject(err);
      }
    });
  }

  try {
    var mapImg = await loadImage(buildStaticPlotMapUrl(plot), false);
    var leftLogo = await loadImage(PRINT_LEFT_LOGO, true);
    var rightLogo = await loadImage(PRINT_RIGHT_LOGO, true);

    var canvas = composeCanvas(mapImg, leftLogo, rightLogo);
    var pngBlob = await canvasToPngBlob(canvas);

    await downloadBlob(pngBlob, fileBase + '_max.png');
    return;
  } catch (err) {
    console.warn('Static map export failed, using the offline parcel preview.', err);
    toast(
      'Satellite imagery was unavailable, so the plot sheet used the offline boundary preview.',
      'warn'
    );
  }

  try {
    var fallbackLeftLogo = await loadImage(PRINT_LEFT_LOGO, true);
    var fallbackRightLogo = await loadImage(PRINT_RIGHT_LOGO, true);
    var fallbackCanvas = composeCanvas(null, fallbackLeftLogo, fallbackRightLogo);
    var fallbackCanvasBlob = await canvasToPngBlob(fallbackCanvas);
    await downloadBlob(fallbackCanvasBlob, fileBase + '_max.png');
    return;
  } catch (fallbackCanvasError) {
    console.warn('Offline canvas export failed, using the SVG renderer.', fallbackCanvasError);
  }

  var svg = buildPlotSheetSvg(farmer, plot);
  var fallbackBlob = await svgToPngBlob(svg, 2600, 2032);
  await downloadBlob(fallbackBlob, fileBase + '_max.png');
}



    async function handleDownloadPlot(plotId) {
      if (!selectedFarmerId) {
        toast('Select a farmer first.', 'warn');
        return;
      }

      var farmer = farmersById.get(String(selectedFarmerId)) || dataById.get(String(selectedFarmerId));
      var plot = plotId ? getPlotById(plotId) : null;

      if (!plot) {
        var plots = findSelectedFarmerPlots();
        if (!plots.length) {
          toast('This farmer has no saved plots yet.', 'warn');
          return;
        }
        if (plots.length > 1) {
          toast('Use the Download button on a specific plot row.', 'warn');
          return;
        }
        plot = plots[0];
      }

      try {
        setStatus('Generating image…', 'Preparing printable plot sheet');
        await downloadPlotSheetPng(farmer, plot);
        setStatus('Ready', 'Plot image downloaded.');
        toast('Plot image downloaded.', 'ok');
      } catch (err) {
        console.error(err);
        setStatus('Export failed.', '');
        toast(err && err.message ? err.message : 'Could not export plot image.', 'bad');
      }
    }

 async function handleDownloadAllPlots() {
  if (!selectedFarmerId) {
    toast('Select a farmer first.', 'warn');
    return;
  }

  var farmer = farmersById.get(String(selectedFarmerId)) || dataById.get(String(selectedFarmerId));
  var plots = findSelectedFarmerPlots();

  if (!plots || !plots.length) {
    toast('This farmer has no saved plots yet.', 'warn');
    return;
  }

  var btn = document.getElementById('downloadAllPlotsBtn');
  if (btn) {
    btn.disabled = true;
    btn.textContent = 'Downloading...';
  }

  try {
    setStatus('Downloading all plot maps…', 'Preparing ' + plots.length + ' file(s)');
    toast('Starting download of ' + plots.length + ' plot map(s).', 'ok');

    for (var i = 0; i < plots.length; i++) {
      var plot = plots[i];

      setStatus(
        'Downloading all plot maps…',
        'Downloading ' + (i + 1) + ' of ' + plots.length + ': ' + (plot.name || ('Plot #' + plot.id))
      );

      await downloadPlotSheetPng(farmer, plot);

      await new Promise(function (resolve) {
        setTimeout(resolve, 900);
      });
    }

    setStatus('Ready', 'All plot maps downloaded.');
    toast('All plot maps downloaded.', 'ok');
  } catch (err) {
    console.error(err);
    setStatus('Batch download failed.', '');
    toast(err && err.message ? err.message : 'Could not download all plot maps.', 'bad');
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.textContent = 'Download All Maps';
    }
  }
}

window.__handleDownloadAllPlots = handleDownloadAllPlots;

    function handlePrintPlot(plotId) {
      if (!selectedFarmerId) {
        toast('Select a farmer first.', 'warn');
        return;
      }

      var farmer = farmersById.get(String(selectedFarmerId)) || dataById.get(String(selectedFarmerId));
      var plot = plotId ? getPlotById(plotId) : null;

      if (!plot) {
        var plots = findSelectedFarmerPlots();
        if (!plots.length) {
          toast('This farmer has no saved plots yet.', 'warn');
          return;
        }
        if (plots.length > 1) {
          toast('Use the Print button on a specific plot row.', 'warn');
          return;
        }
        plot = plots[0];
      }

      try {
        printPlotSheet(farmer, plot);
        toast('Print sheet opened.', 'ok');
      } catch (err) {
        console.error(err);
        toast('Could not open printable sheet.', 'bad');
      }
    }

  function setPlotListState(state) {
    var list = document.getElementById('plotList');
    var count = document.getElementById('parcelListCount');
    if (!list) return;
    list.setAttribute('aria-busy', state === 'loading' ? 'true' : 'false');
    if (count) count.textContent = state === 'loading' ? 'Loading…' : state === 'error' ? 'Unavailable' : 'Choose a farmer';
    var title = state === 'loading' ? 'Loading this farmer’s parcels…'
      : state === 'error' ? 'Parcels could not load' : 'Choose a farmer to see their parcels';
    var help = state === 'loading' ? 'Please wait before opening or changing a parcel.'
      : state === 'error' ? 'The records are unavailable right now. This does not mean this farmer has no parcels.'
      : 'Search by name or registry ID above, then choose Open farmer.';
    list.innerHTML = '<div class="map-plot-state" role="status"><strong>' + title + '</strong>' + help
      + (state === 'error' ? '<br><button type="button" class="btn btn-soft btn-sm" data-parcel-list-retry>Retry parcels</button>' : '') + '</div>';
    var retry = list.querySelector('[data-parcel-list-retry]');
    if (retry) retry.addEventListener('click', function () {
      if (selectedFarmerId == null) return;
      loadPlotsForSelectedFarmer(selectedFarmerId, {force: true, autoZoom: false}).catch(function () {});
    });
  }

  function parcelCropSummary(plotId) {
    var prefix = cropSettings.year + ' · ' + (cropSettings.season === 'dry' ? 'Dry season' : 'Wet season') + ' · ';
    if (!cropLayer || cropLayer.state.status === 'off') return prefix + 'Crop details not loaded';
    if (cropLayer.state.status === 'loading') return prefix + 'Loading crop record…';
    var row = cropLayer.record(plotId);
    if (!row) return prefix + 'Crop details unavailable';
    return prefix + (row.crop === 'not_recorded' ? 'No crop recorded' : 'Saved crop: ' + row.crop_label);
  }

  function refreshPlotListMetadata() {
    var list = document.getElementById('plotList');
    var period = document.getElementById('parcelListPeriod');
    if (period && cropSettings) period.textContent = 'Crop records: ' + cropSettings.year + ' · ' + (cropSettings.season === 'dry' ? 'Dry season' : 'Wet season') + '. Change the period in Crops on the map.';
    if (!list) return;
    list.querySelectorAll('[data-parcel-crop-summary]').forEach(function (element) {
      var text = parcelCropSummary(element.getAttribute('data-parcel-crop-summary'));
      if (element.textContent !== text) element.textContent = text;
    });
    list.querySelectorAll('[data-parcel-flags]').forEach(function (element) {
      var flag = parcelHighlights && window.ParcelMapAssistant ? parcelHighlights.entry(element.getAttribute('data-parcel-flags')) : null;
      var html = flag ? window.ParcelMapAssistant.entryChipsHtml(flag) : '';
      if (element.innerHTML !== html) element.innerHTML = html;
      element.hidden = !html;
    });
    list.querySelectorAll('[data-parcel-selected]').forEach(function (element) {
      var selected = selectedPlotId != null && String(selectedPlotId) === element.getAttribute('data-parcel-selected');
      element.hidden = !selected;
      element.closest('details').classList.toggle('is-selected', selected);
    });
  }

  function updatePlotList(plots) {
  var list = document.getElementById('plotList');
  if (!list) return;
  if (selectedFarmerId == null) {
    setPlotListState('empty');
    return;
  }
  list.setAttribute('aria-busy', 'false');
  var count = document.getElementById('parcelListCount');
  if (count) count.textContent = (plots || []).length + ((plots || []).length === 1 ? ' parcel' : ' parcels');

  if (!plots || !plots.length) {
    list.innerHTML = window.__canManageOperationalData
      ? '<div class="map-plot-state" role="status"><strong>No saved parcels for this farmer</strong>Use Draw boundary or Import KML/KMZ above to add their first parcel.</div>'
      : '<div class="map-plot-state" role="status"><strong>No saved parcels for this farmer</strong>The agriculture office can add a boundary when it is available.</div>';
    syncSuggestedPlotName([], false);
    refreshPlotListMetadata();
    return;
  }

  syncSuggestedPlotName(plots, false);

  var html = '';
  for (var i12 = 0; i12 < plots.length; i12++) {
    var pl = plots[i12];
    var name = pl.name || ('Plot #' + pl.id);
    var created = pl.created_at ? String(pl.created_at).split('T')[0] : '';
    var ha = (pl.area_ha != null ? pl.area_ha : (pl.areaHa != null ? pl.areaHa : null));
    var areaLabel = ha !== null && ha !== '' && Number.isFinite(Number(ha)) && Number(ha) > 0
      ? Number(ha).toFixed(2) + ' ha recorded' : 'Recorded area unavailable';
    var sub = areaLabel + (created ? ' · Added ' + created : '');
    var c = /^#[a-f0-9]{3,8}$/i.test(pl.color || '') ? String(pl.color) : '#22c55e';

    html +=
      '<details class="map-plot-item map-plot-card">' +
        '<summary class="map-plot-toggle">' +
          '<span class="map-plot-summary-copy">' +
            '<span class="map-plot-name"><span class="plot-swatch" aria-hidden="true" style="background:' + escapeHtml(c) + ';"></span>' + escapeHtml(name) + '</span>' +
            '<span class="map-plot-sub">' + escapeHtml(sub) + '</span>' +
            '<span class="map-plot-crop" data-parcel-crop-summary="' + escapeHtml(pl.id) + '">' + escapeHtml(parcelCropSummary(pl.id)) + '</span>' +
            '<span class="map-plot-flags" data-parcel-flags="' + escapeHtml(pl.id) + '" hidden></span>' +
            '<span class="map-plot-selected" data-parcel-selected="' + escapeHtml(pl.id) + '" hidden>Selected on map</span>' +
            '<span class="map-plot-toggle-label"><span class="map-plot-show-label">Show actions</span><span class="map-plot-hide-label">Hide actions</span></span>' +
          '</span>' +
          '<svg class="map-plot-chevron" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"></path></svg>' +
        '</summary>' +
        '<div class="map-plot-actions">' +
          '<div class="map-plot-action-group"><small>Review this parcel</small>' +
          '<button type="button" class="btn btn-soft btn-sm" data-action="focusPlot" data-plot-id="' + escapeHtml(pl.id) + '">Show on map</button>' +
          (window.__parcelSatelliteUrl ? '<a class="btn btn-soft btn-sm" data-action="openSatellite" data-plot-id="' + escapeHtml(pl.id) + '" aria-haspopup="dialog" aria-controls="parcelSatelliteModal" href="' + escapeHtml(window.__parcelSatelliteUrl.replace('__ID__', encodeURIComponent(pl.id))) + '">Satellite field check</a>' : '') +
          (window.__parcelAgronomyUrl ? '<a class="btn btn-soft btn-sm" data-plot-agronomy-id="' + escapeHtml(pl.id) + '" href="' + escapeHtml(window.__parcelAgronomyUrl.replace('__ID__', encodeURIComponent(pl.id)) + '?year=' + cropSettings.year + '&season=' + cropSettings.season) + '">Crop guidance &amp; field checks</a>' : '') +
          (window.__parcelAgronomyUrl ? '<a class="btn btn-soft btn-sm" data-action="explainParcel" data-plot-id="' + escapeHtml(pl.id) + '" data-plot-agronomy-id="' + escapeHtml(pl.id) + '" aria-haspopup="dialog" aria-controls="parcelMapInsights" href="' + escapeHtml(window.__parcelAgronomyUrl.replace('__ID__', encodeURIComponent(pl.id)) + '?year=' + cropSettings.year + '&season=' + cropSettings.season) + '">Explain this parcel</a>' : '') +
          '<a class="btn btn-soft btn-sm" data-action="openCropModal" data-plot-crop-id="' + escapeHtml(pl.id) + '" aria-haspopup="dialog" aria-controls="parcelCropModal" href="' + escapeHtml((window.__parcelCropEditUrl || '').replace('__ID__', encodeURIComponent(pl.id)) + '?year=' + cropSettings.year + '&season=' + cropSettings.season) + '">Seasonal crops &amp; drawings</a>' +
          '</div><div class="map-plot-action-group"><small>Boundary &amp; copies</small>' +
          (window.__canManageOperationalData ? '<button type="button" class="btn btn-soft btn-sm" data-action="editPlot" data-plot-id="' + escapeHtml(pl.id) + '">Edit boundary</button>' : '') +
          '<button type="button" class="btn btn-soft btn-sm" data-action="downloadPlot" data-plot-id="' + escapeHtml(pl.id) + '">Download map</button>' +
          '<button type="button" class="btn btn-soft btn-sm" data-action="printPlot" data-plot-id="' + escapeHtml(pl.id) + '">Print parcel sheet</button>' +
          (window.__canManageOperationalData ? '<button type="button" class="btn btn-soft btn-sm" data-action="deletePlot" data-plot-id="' + escapeHtml(pl.id) + '">Delete parcel</button>' : '') +
          '</div>' +
        '</div>' +
      '</details>';
  }

  list.innerHTML = html;
  refreshPlotListMetadata();

  var btnsFocus = list.querySelectorAll('button[data-action="focusPlot"]');
  for (var j4 = 0; j4 < btnsFocus.length; j4++) {
    btnsFocus[j4].addEventListener('click', function () {
      var pid = this.getAttribute('data-plot-id');
      if (!pid) return;
      focusPlotById(pid);
    });
  }

  var btnsSatellite = list.querySelectorAll('[data-action="openSatellite"]');
  for (var s4 = 0; s4 < btnsSatellite.length; s4++) {
    btnsSatellite[s4].addEventListener('click', function (event) {
      var pid = this.getAttribute('data-plot-id');
      if (!pid) return;
      if (typeof window.__openParcelSatelliteModal === 'function' && window.__openParcelSatelliteModal(pid, this)) {
        event.preventDefault();
        event.stopPropagation();
      }
    });
  }

  var btnsExplain = list.querySelectorAll('[data-action="explainParcel"]');
  for (var x4 = 0; x4 < btnsExplain.length; x4++) {
    btnsExplain[x4].addEventListener('click', function (event) {
      var pid = this.getAttribute('data-plot-id'), insight = window.__parcelMapInsightsController;
      var parcel = pid ? getPlotById(pid) : null;
      if (!pid || !parcel || !insight) return;
      selectSavedPlot(pid);
      if (insight.open({ plotId: pid, farmerId: selectedFarmerId, year: cropSettings.year, season: cropSettings.season,
        label: String(parcel.name || 'Selected parcel').slice(0, 160),
        compareOptions: plots.filter(function (candidate) { return String(candidate.id) !== String(pid); }).slice(0, 101).map(function (candidate) {
          return {plotId: candidate.id, label: String(candidate.name || ('Parcel ' + candidate.id)).slice(0, 160)};
        }) }, this)) {
        event.preventDefault(); event.stopPropagation();
      }
    });
  }

  var btnsCrop = list.querySelectorAll('[data-action="openCropModal"]');
  for (var c4 = 0; c4 < btnsCrop.length; c4++) {
    btnsCrop[c4].addEventListener('click', function (event) {
      var pid = this.getAttribute('data-plot-crop-id');
      if (!pid) return;
      if (typeof window.__openParcelCropModal === 'function' && window.__openParcelCropModal(pid)) {
        event.preventDefault();
        event.stopPropagation();
      }
    });
  }

  var btnsEdit = list.querySelectorAll('button[data-action="editPlot"]');
  for (var e = 0; e < btnsEdit.length; e++) {
    btnsEdit[e].addEventListener('click', function () {
      var pid = this.getAttribute('data-plot-id');
      if (!pid) return;
      startEditPlot(pid);
    });
  }

  var btnsDownload = list.querySelectorAll('button[data-action="downloadPlot"]');
  for (var d2 = 0; d2 < btnsDownload.length; d2++) {
    btnsDownload[d2].addEventListener('click', function () {
      var pid = this.getAttribute('data-plot-id');
      if (!pid) return;
      handleDownloadPlot(pid);
    });
  }

  var btnsPrint = list.querySelectorAll('button[data-action="printPlot"]');
  for (var p3 = 0; p3 < btnsPrint.length; p3++) {
    btnsPrint[p3].addEventListener('click', function () {
      var pid = this.getAttribute('data-plot-id');
      if (!pid) return;
      handlePrintPlot(pid);
    });
  }

  var btnsDelete = list.querySelectorAll('button[data-action="deletePlot"]');
  for (var k3 = 0; k3 < btnsDelete.length; k3++) {
    btnsDelete[k3].addEventListener('click', function () {
      var pid = this.getAttribute('data-plot-id');
      if (!pid || !selectedFarmerId) return;
      var deletingPlot = getPlotById(pid);
      if (!deletingPlot || !deletingPlot._record_version) {
        toast('The plot data is out of date. Reload the farmer before deleting.', 'warn');
        return;
      }
      if (!confirm('Delete ' + (deletingPlot.name || 'this parcel') + ' and its saved boundary? This cannot be undone.')) return;

      setStatus('Deleting plot…', '');
      fetch("/farm-plots/" + encodeURIComponent(String(pid)), {
        method: "DELETE",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": csrfToken()
        },
        body: JSON.stringify({
          _record_version: deletingPlot._record_version
        })
      }).then(function (r) {
        return readJsonResponse(r, "Delete failed (" + r.status + ")");
      }).then(function () {
        toast("Plot deleted.", "ok");

        plotsCacheByFarmerId.delete(String(selectedFarmerId));
        return loadPlotsForSelectedFarmer(String(selectedFarmerId), { force: true, autoZoom: false });
      }).catch(function (err) {
        console.error(err);
        toast(err && err.message ? err.message : "Delete failed", "bad");
        setStatus('Delete failed.', '');
      });
    });
  }
}

    function refreshSelectedParcelStats() {
      refreshPlotListMetadata();
      var root = document.getElementById('farmerParcelStats');
      if (!root || !window.FarmerParcelStats) return;
      var active = selectedFarmerId != null && parcelStatsState.farmerId === String(selectedFarmerId);
      var plots = active ? parcelStatsState.plots : [];
      window.FarmerParcelStats.render(root, {
        plots: plots,
        records: cropLayer ? plots.map(function (plot) { return cropLayer.record(plot.id); }).filter(Boolean) : [],
        landStatus: active ? parcelStatsState.landStatus : 'empty',
        cropStatus: cropLayer ? cropLayer.state.status : 'off',
        year: cropSettings.year, season: cropSettings.season, selectedPlotId: selectedPlotId
      });
    }

    var parcelStatsRetry = document.querySelector('[data-parcel-stats-retry]');
    if (parcelStatsRetry) parcelStatsRetry.addEventListener('click', function () {
      if (selectedFarmerId == null) return;
      if (parcelStatsState.landStatus === 'error') {
        loadPlotsForSelectedFarmer(selectedFarmerId, {force: true, autoZoom: false}).catch(function () {});
      } else {
        loadCropLayer(true);
      }
    });

    function loadPlotsForSelectedFarmer(farmerId, opts) {
      opts = opts || {};
      farmerId = String(farmerId);
      var revision = ++parcelStatsRevision;
      if (String(selectedFarmerId || '') === farmerId) {
        parcelStatsState = {farmerId: farmerId, landStatus: 'loading', plots: []};
        setPlotListState('loading');
        refreshSelectedParcelStats();
      }

      return fetchPlotsForFarmer(farmerId, opts).then(function (plots) {
        if (revision !== parcelStatsRevision || String(selectedFarmerId || '') !== farmerId) return plots;
        renderPlotsForFarmer(farmerId, plots);

        if (typeof window.__applyPlotVisibility === "function") {
          window.__applyPlotVisibility();
        }

        if (opts.autoZoom && plots && plots.length) {
          zoomToPlots(plots);
        }

        if (String(selectedFarmerId || "") === farmerId) {
          updatePlotCount(plots.length || 0);
          updatePlotTotalArea(sumPlotAreas(plots));
          updatePlotList(plots);
          parcelStatsState = {farmerId: farmerId, landStatus: 'ready', plots: plots};
          refreshSelectedParcelStats();
        }


        return plots;
      }).catch(function (error) {
        if (revision === parcelStatsRevision && String(selectedFarmerId || '') === farmerId) {
          parcelStatsState = {farmerId: farmerId, landStatus: 'error', plots: []};
          setPlotListState('error');
          refreshSelectedParcelStats();
        }
        throw error;
      });
    }

  function showPlotButtons(on) {
  var elClear = document.getElementById('plotClearBtn');
  var elDeleteCorner = document.getElementById('plotDeleteCornerBtn');
  var elSave = document.getElementById('plotSaveBtn');
  var elCancel = document.getElementById('plotCancelBtn');

  if (elClear) elClear.style.display = on ? "" : "none";
  if (elDeleteCorner) elDeleteCorner.style.display = on ? "" : "none";
  if (elSave) elSave.style.display = on ? "" : "none";
  if (elCancel) elCancel.style.display = on ? "" : "none";
  if (plotModeBadge) plotModeBadge.style.display = on ? "" : "none";

  var draftInfo = document.getElementById('plotDraftInfo');
  if (draftInfo) draftInfo.style.display = on ? "" : "none";

  updateDeleteCornerButtonState();
}

    window.__fit3dToAllPlots = function () {
      parcelOpenRevision++;
      selectSavedPlot(null);
      focusedParcelFarmerId = null;
      syncParcelFocusUi();
      if (typeof window.__applyPlotVisibility === 'function') {
        window.__applyPlotVisibility();
      }
      zoomToAllLoadedPlots();
    };

window.__applyPlotVisibility = function () {
  return refreshSavedPlotDisplay();
};

  window.__reset3dMap = function () {
  parcelOpenRevision++;
  selectSavedPlot(null);
  popover.open = false;
  selectedFarmerId = null;
  focusedParcelFarmerId = null;
  plotMode = false;
  savedPlotsHiddenForEditing = false;

  setPlotModeUi(false);
  showPlotButtons(false);
  clearDraftPlot();
  hideParcelHoverCard();
  syncParcelFocusUi();
  highlightRow(null);
  syncSelectedPanel(null);
  updatePlotCount(0);
  updatePlotTotalArea(0);
  updatePlotList([]);

  if (hintEl) hintEl.style.display = "";
  if (savedPlotOverlays.length) {
    zoomToAllLoadedPlots();
  } else {
    flyTo(DEFAULT_CENTER.lat, DEFAULT_CENTER.lng, DEFAULT_RANGE, 900);
  }

  setStatus("Municipality view", "Showing every saved parcel in this workspace.");

  if (typeof window.__applyPlotVisibility === "function") {
    window.__applyPlotVisibility();
  }

  toast('Municipality map restored.', 'ok');
};

    window.__focusSelectedFarmer = function () {
      if (!selectedFarmerId) {
        toast('Select a farmer first.', 'warn');
        return;
      }

      var plots = plotsCacheByFarmerId.get(String(selectedFarmerId)) || [];
      if (plots.length) zoomToPlots(plots);
    };

 window.__showAllMunicipalParcels = function () {
  parcelOpenRevision++;
  selectSavedPlot(null);
  popover.open = false;
  focusedParcelFarmerId = null;
  selectedFarmerId = null;
  hideParcelHoverCard();
  syncParcelFocusUi();
  highlightRow(null);
  syncSelectedPanel(null);
  updatePlotCount(0);
  updatePlotTotalArea(0);
  updatePlotList([]);

  if (typeof window.__applyPlotVisibility === 'function') {
    window.__applyPlotVisibility();
  }

  if (hintEl) hintEl.style.display = '';
  zoomToAllLoadedPlots();
  setStatus('Municipality view', 'Showing every saved parcel in this workspace.');
  toast('All municipality parcels are visible again.', 'ok');
 };

 window.__clearFarmerSelection = function () {
  parcelOpenRevision++;
  selectSavedPlot(null);
  popover.open = false;
  selectedFarmerId = null;
  focusedParcelFarmerId = null;
  plotMode = false;
  savedPlotsHiddenForEditing = false;

  setPlotModeUi(false);
  showPlotButtons(false);
  clearDraftPlot();
  hideParcelHoverCard();
  syncParcelFocusUi();
  highlightRow(null);

  if (typeof window.__applyPlotVisibility === "function") {
    window.__applyPlotVisibility();
  }

      if (hintEl) hintEl.style.display = "";
      syncSelectedPanel(null);

      updatePlotCount(0);
      updatePlotTotalArea(0);
      updatePlotList([]);
      setStatus("Ready", "Select a farmer.");

      if (plotNameInputEl) plotNameInputEl.value = '';
    };

 var plotMode = false;
var editingPlotId = null;
var plotVertices = [];
var draftDots = [];
var draftEdgeHandles = [];
var draftLine = null;
var draftPoly = null;
var btnDownloadAll = document.getElementById('downloadAllPlotsBtn');
if (btnDownloadAll) btnDownloadAll.disabled = false;

    function normalizeHex(h) {
      h = String(h || '').trim();
if (!h) return '#22c55e';
      if (h[0] !== '#') h = '#' + h;

      if (/^#([0-9a-fA-F]{3})$/.test(h) ||
          /^#([0-9a-fA-F]{6})$/.test(h) ||
          /^#([0-9a-fA-F]{8})$/.test(h)) {
        return h;
      }

      return '#3b82f6';
    }

    function getPlotColor() {
      var colorInput = document.getElementById('plotColorInput');
      var colorHexInput = document.getElementById('plotColorHex');
var h = colorHexInput ? colorHexInput.value : (colorInput ? colorInput.value : '#22c55e');
      return normalizeHex(h);
    }

    function setPlotColor(h) {
      h = normalizeHex(h);
      var colorInput = document.getElementById('plotColorInput');
      var colorHexInput = document.getElementById('plotColorHex');

      if (colorInput) colorInput.value = h.length === 9 ? h.slice(0, 7) : h;
      if (colorHexInput) colorHexInput.value = h;

      syncColorPresetState();
    }

    function randomColor() {
      var letters = '0123456789ABCDEF';
      var c3 = '#';
      for (var i14 = 0; i14 < 6; i14++) {
        c3 += letters[Math.floor(Math.random() * 16)];
      }
      return c3;
    }

    function syncColorPresetState() {
      var current = normalizeHex(getPlotColor()).slice(0, 7).toLowerCase();
      var chips = document.querySelectorAll('#plotColorPresets [data-color]');

      for (var i15 = 0; i15 < chips.length; i15++) {
        var chipColor = normalizeHex(chips[i15].getAttribute('data-color') || '').slice(0, 7).toLowerCase();
        if (chipColor === current) chips[i15].classList.add('is-active');
        else chips[i15].classList.remove('is-active');
      }
    }

    (function bindColorControls() {
      var colorInput = document.getElementById('plotColorInput');
      var colorHexInput = document.getElementById('plotColorHex');
      var colorRandomBtn = document.getElementById('plotColorRandomBtn');
      var presetBtns = document.querySelectorAll('#plotColorPresets [data-color]');

      if (colorInput) {
        colorInput.addEventListener('input', function () {
          setPlotColor(colorInput.value);
          if (plotMode && plotVertices.length) refreshDraftDots();
        });
      }

      if (colorHexInput) {
        colorHexInput.addEventListener('input', function () {
          setPlotColor(colorHexInput.value);
          if (plotMode && plotVertices.length) refreshDraftDots();
        });
      }

      if (colorRandomBtn) {
        colorRandomBtn.addEventListener('click', function () {
          setPlotColor(randomColor());
          if (plotMode && plotVertices.length) refreshDraftDots();
        });
      }

      for (var i16 = 0; i16 < presetBtns.length; i16++) {
        presetBtns[i16].addEventListener('click', function () {
          var c4 = this.getAttribute('data-color') || '#3b82f6';
          setPlotColor(c4);
          if (plotMode && plotVertices.length) refreshDraftDots();
        });
      }

      syncColorPresetState();
    })();

    function updateDraftStats() {
      var areaEl = document.getElementById('plotDraftArea');
      var pointsEl = document.getElementById('plotDraftPoints');
      var ha = estimateAreaHa(plotVertices);

      if (areaEl) areaEl.textContent = (ha || 0).toFixed(2);
      if (pointsEl) pointsEl.textContent = plotVertices.length || 0;

      if (plotMode) {
        if (plotVertices.length === 0) {
          setStatus('Plot mode', 'Click the map to place point 1.');
        } else if (selectedVertexIndex >= 0) {
          setStatus('Adjusting plot', 'Corner ' + (selectedVertexIndex + 1) + ' selected.');
        } else if (plotVertices.length < 4) {
          setStatus('Plot mode', 'Point ' + plotVertices.length + ' added. Click point ' + (plotVertices.length + 1) + '.');
        } else {
          setStatus('Draft ready', editingPlotId ? 'Click an edge to add a corner, or select a numbered dot to move it.' : 'Click the map to add the next corner, or save when your boundary is complete.');
        }
      }
    }

function clearDraftDots() {
  for (var i17 = 0; i17 < draftDots.length; i17++) {
    try { if (draftDots[i17] && draftDots[i17].isConnected) map3d.removeChild(draftDots[i17]); } catch (e7) {}
  }
  draftDots = [];

  for (var j5 = 0; j5 < draftEdgeHandles.length; j5++) {
    try { if (draftEdgeHandles[j5] && draftEdgeHandles[j5].isConnected) map3d.removeChild(draftEdgeHandles[j5]); } catch (e8) {}
  }
  draftEdgeHandles = [];

  if (draftLine && draftLine.isConnected) {
    try { map3d.removeChild(draftLine); } catch (e9) {}
  }
  draftLine = null;

  if (draftPoly && draftPoly.isConnected) {
    try { map3d.removeChild(draftPoly); } catch (e10) {}
  }
  draftPoly = null;
}

    function renderDraftEdgeHandles() {
      if (!Polyline3DInteractiveElement) return;
      if (!plotVertices || plotVertices.length < 2) return;

      var edgeCount = plotVertices.length >= 3 ? plotVertices.length : (plotVertices.length - 1);

      for (var i18 = 0; i18 < edgeCount; i18++) {
        var a = plotVertices[i18];
        var b = plotVertices[(i18 + 1) % plotVertices.length];
        if (!a || !b) continue;

      var edge = new Polyline3DInteractiveElement({
  path: [a, b],
  strokeColor: "#3b82f601",
  outerColor: "#3b82f600",
  strokeWidth: 14,
  outerWidth: 0,
  altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
  drawsOccludedSegments: true
});

        edge.addEventListener("gmp-click", (function (edgeIndex, start, end) {
          return function (ev) {
            if (ev && ev.stopPropagation) ev.stopPropagation();
            if (!plotMode) return;

            var point = (ev && ev.position) ? toLatLng(ev.position) : midpointLatLng(start, end);
            insertDraftVertexAfter(edgeIndex, point.lat, point.lng);
          };
        })(i18, a, b));

        map3d.append(edge);
        draftEdgeHandles.push(edge);
      }
    }

    function refreshDraftDots() {
  clearDraftDots();

  var strokeHex = getPlotColor();
  var fillRgba = hexToRgba(strokeHex, 0.42);
  var draftStroke = hexAlpha(strokeHex, "CC");

  // visible line for Point 1 -> Point 2 -> Point 3...
  if (plotVertices.length >= 2 && Polyline3DInteractiveElement) {
    draftLine = new Polyline3DInteractiveElement({
      path: plotVertices,
      strokeColor: draftStroke,
      outerColor: "#ffffff00",
      strokeWidth: 4,
      outerWidth: 0,
      altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
      drawsOccludedSegments: true
    });
    map3d.append(draftLine);
  }

  // filled polygon once there are at least 3 points
  if (plotVertices.length >= 3 && Polygon3DElement) {
    draftPoly = new Polygon3DElement({
      path: plotVertices,
      strokeColor: draftStroke,
      strokeWidth: 1,
      fillColor: fillRgba,
      altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
      drawsOccludedSegments: true
    });
    map3d.append(draftPoly);
  }

for (var i19 = 0; i19 < plotVertices.length; i19++) {
  (function (idx) {
    var v = plotVertices[idx];
    var dot = new Marker3DElement({
      altitudeMode: AltitudeMode.CLAMP_TO_GROUND,
      position: { lat: v.lat, lng: v.lng },
      title: "Corner " + (idx + 1),
      sizePreserved: true,
      drawsWhenOccluded: true
    });

    dot.replaceChildren(window.MapDrawingGuide ? window.MapDrawingGuide.dotTemplate(document, idx, idx === selectedVertexIndex) : buildCornerHandleTemplate(idx === selectedVertexIndex));

    dot.addEventListener("click", function (ev) {
      if (ev && ev.stopPropagation) ev.stopPropagation();
      if (!plotMode) return;

      selectedVertexIndex = idx;
      toast(
        "Selected corner " + (idx + 1) + ". Click the map to move it, use arrow keys, or press Delete to remove it.",
        "ok"
      );
      refreshDraftDots();
    });

    map3d.append(dot);
    draftDots.push(dot);
  })(i19);
}

  renderDraftEdgeHandles();
  updateDraftStats();
  updateDeleteCornerButtonState();
}

  function clearDraftPlot() {
  plotVertices = [];
  selectedVertexIndex = -1;
  clearDraftDots();
  updateDraftStats();
  updateDeleteCornerButtonState();
}

    function resetPlotEditorFields() {
  editingPlotId = null;

  if (plotNameInputEl) {
    plotNameInputEl.value = '';
  }

setPlotColor('#22c55e');

  var btnSave = document.getElementById('plotSaveBtn');
  if (btnSave) btnSave.textContent = 'Save Plot';

  var badge = document.getElementById('plotModeBadge');
  if (badge) badge.textContent = 'Plotting Mode Active';
}

function startEditPlot(plotId) {
  var plot = getPlotById(plotId);
  if (!plot) {
    toast('Plot not found.', 'warn');
    return;
  }

  var ring = normalizePolygonRing(plot.polygon_json || plot.polygon || plot.polygonJson);
  if (!ring || ring.length < 3) {
    toast('This plot has no valid polygon.', 'warn');
    return;
  }

  clearDraftPlot();

  plotMode = true;
  editingPlotId = String(plot.id);
  selectedVertexIndex = -1;

  setPlotModeUi(true);
  showPlotButtons(true);

  // Hide all saved polygons while editing to reduce lag
  setAllSavedPlotsVisible(false);

  plotVertices = openRing(ring).map(function (p) {
    return { lat: Number(p.lat), lng: Number(p.lng) };
  });

  if (plotNameInputEl) {
    plotNameInputEl.value = plot.name || '';
  }

  setPlotColor(plot.color || '#22c55e');
  refreshDraftDots();

  var btnSave = document.getElementById('plotSaveBtn');
  if (btnSave) btnSave.textContent = 'Update Plot';

  var badge = document.getElementById('plotModeBadge');
  if (badge) badge.textContent = 'Editing Plot';

  if (hintEl) hintEl.style.display = 'none';

  zoomToRing(ring, 4.2, 700, 18000);
  setStatus('Edit mode', 'Adjust the plot, then click Update Plot.');
  toast('Editing plot: ' + (plot.name || ('Plot #' + plot.id)), 'ok');
}
function updateDeleteCornerButtonState() {
  var btn = document.getElementById('plotDeleteCornerBtn');
  if (!btn) return;

  var hasSelectedCorner = selectedVertexIndex >= 0 && selectedVertexIndex < plotVertices.length;
  var canDelete = hasSelectedCorner && plotVertices.length > 3;

  btn.disabled = !canDelete;

  if (!hasSelectedCorner) {
    btn.title = 'Select a corner first';
  } else if (plotVertices.length <= 3) {
    btn.title = 'A plot must keep at least 3 corners';
  } else {
    btn.title = 'Delete selected corner';
  }
}

function deleteSelectedVertex() {
  if (selectedVertexIndex < 0 || selectedVertexIndex >= plotVertices.length) {
    toast("Select a corner first.", "warn");
    return;
  }

  if (plotVertices.length <= 3) {
    toast("A plot must keep at least 3 corners.", "warn");
    return;
  }

  var removedCornerNo = selectedVertexIndex + 1;

  plotVertices.splice(selectedVertexIndex, 1);
  selectedVertexIndex = -1;

  refreshDraftDots();
  toast("Deleted corner " + removedCornerNo + ".", "ok");
}
 function moveSelectedVertex(lat, lng) {
  if (selectedVertexIndex < 0 || selectedVertexIndex >= plotVertices.length) return;

  var candidate = plotVertices.slice();
  candidate[selectedVertexIndex] = { lat: lat, lng: lng };

  if (!canUseDraftVertices(candidate, false)) {
    return;
  }

  plotVertices = candidate;
  selectedVertexIndex = -1;

  refreshDraftDots();
  updateDeleteCornerButtonState();
  toast("Moved corner.", "ok");
}

function insertDraftVertexAfter(edgeIndex, lat, lng) {
  edgeIndex = Number(edgeIndex);
  if (edgeIndex < 0 || edgeIndex >= plotVertices.length) return;

  var candidate = plotVertices.slice();
  candidate.splice(edgeIndex + 1, 0, { lat: lat, lng: lng });

  if (!canUseDraftVertices(candidate, false)) {
    return;
  }

  plotVertices = candidate;
  selectedVertexIndex = edgeIndex + 1;

  refreshDraftDots();
  toast("New point added on the line. Click the map to move it if needed.", "ok");
}

function addDraftVertex(lat, lng) {
  var candidate = plotVertices.slice();
  candidate.push({ lat: lat, lng: lng });

  if (!canUseDraftVertices(candidate, false)) {
    return;
  }

  plotVertices = candidate;
  selectedVertexIndex = -1;
  refreshDraftDots();

  if (plotVertices.length < 4) {
    toast("Point " + plotVertices.length + " added.", "ok");
  } else {
    setStatus("Draft ready", "Click the map to add the next corner, or save when your boundary is complete.");
  }
}

function nudgeSelectedVertex(latStep, lngStep) {
  if (selectedVertexIndex < 0 || selectedVertexIndex >= plotVertices.length) return;

  var candidate = plotVertices.slice();
  candidate[selectedVertexIndex] = {
    lat: candidate[selectedVertexIndex].lat + latStep,
    lng: candidate[selectedVertexIndex].lng + lngStep
  };

  if (!canUseDraftVertices(candidate, false)) {
    return;
  }

  plotVertices = candidate;
  refreshDraftDots();
}
    function setPlotModeUi(on) {
      var module = document.getElementById('farmersMapModule');
      if (!module) return;

      if (on) module.classList.add('is-plot-mode');
      else module.classList.remove('is-plot-mode');
    }

 function enterPlotMode() {
  if (!selectedFarmerId) {
    toast("Select a farmer first, then plot.", "warn");
    return;
  }

  plotMode = true;
  editingPlotId = null;
  setPlotModeUi(true);
  showPlotButtons(true);
  clearDraftPlot();
  resetPlotEditorFields();

  if (typeof window.__applyPlotVisibility === "function") {
    window.__applyPlotVisibility();
  }

  if (hintEl) hintEl.style.display = "none";

  var plots = findSelectedFarmerPlots();
  syncSuggestedPlotName(plots, true);

  setStatus("Plot mode", "Click the first corner. Each next click adds a numbered dot and connects the boundary.");
  toast("Click at least 3 corners around the land, then save the boundary.", "ok");
}

    var moduleEl = document.getElementById('farmersMapModule');
    var stageEl = document.querySelector('#farmersMapModule .farmers-map-stage');
    var cursorEl = document.getElementById('plotCursor');

    function updateFakeCursor(e) {
      if (!moduleEl || !cursorEl || !stageEl) return;
      if (!moduleEl.classList.contains('is-plot-mode')) return;

      var r3 = stageEl.getBoundingClientRect();
      var x = e.clientX - r3.left;
      var y = e.clientY - r3.top;

      x = Math.max(0, Math.min(r3.width, x));
      y = Math.max(0, Math.min(r3.height, y));

      cursorEl.style.left = x + "px";
      cursorEl.style.top = y + "px";
    }

    if (stageEl) {
      if (typeof ResizeObserver !== 'undefined') new ResizeObserver(function () { parcelHoverSize = null; }).observe(stageEl);
      stageEl.addEventListener('pointermove', rememberParcelPointer, true);
      stageEl.addEventListener('pointermove', updateFakeCursor, true);
      stageEl.addEventListener('mousemove', updateFakeCursor, true);
      stageEl.addEventListener('mouseenter', function (e) { updateFakeCursor(e); }, true);
      stageEl.addEventListener('mouseleave', function () {
        hideParcelHoverCard();
        if (!cursorEl) return;
        cursorEl.style.left = "-9999px";
        cursorEl.style.top = "-9999px";
      }, true);
    }

var btnPlotMode = document.getElementById('plotModeBtn');
var btnClear2 = document.getElementById('plotClearBtn');
var btnDeleteCorner = document.getElementById('plotDeleteCornerBtn');
var btnSave = document.getElementById('plotSaveBtn');
var btnCancel = document.getElementById('plotCancelBtn');

    if (btnPlotMode) {
      btnPlotMode.addEventListener('click', function () {
        enterPlotMode();
      });
    }

    if (btnDeleteCorner) {
  btnDeleteCorner.addEventListener('click', function () {
    deleteSelectedVertex();
  });
}

if (btnCancel) {
  btnCancel.addEventListener('click', function () {
    plotMode = false;
    editingPlotId = null;
    selectedVertexIndex = -1;

    setPlotModeUi(false);
    showPlotButtons(false);
    clearDraftPlot();
    resetPlotEditorFields();

    restoreSavedPlotsVisibility();

    setStatus('Ready', selectedFarmerId ? 'Selected farmer loaded.' : 'Select a farmer.');
    toast("Plot cancelled.", "warn");
  });
}

    if (btnClear2) {
      btnClear2.addEventListener('click', function () {
        clearDraftPlot();
        toast("Draft cleared.", "warn");
      });
    }

 if (btnSave) {
  btnSave.addEventListener('click', function () {
    if (!selectedFarmerId) return;

    if (plotVertices.length < 3) {
      toast("Please place at least 3 points first.", "warn");
      return;
    }

    if (!canUseDraftVertices(plotVertices, false)) {
      return;
    }

    var plotName = (plotNameInputEl && plotNameInputEl.value) ? String(plotNameInputEl.value).trim() : '';
    if (!plotName) plotName = "Plot";

    var plotColor = getPlotColor();

    var isEditing = !!editingPlotId;
    var currentEditingPlotId = editingPlotId;
    var editingPlot = isEditing ? getPlotById(editingPlotId) : null;

    if (isEditing && (!editingPlot || !editingPlot._record_version)) {
      toast('The plot data is out of date. Reload the farmer before saving.', 'warn');
      return;
    }

    var url = isEditing
      ? ("/farm-plots/" + encodeURIComponent(String(editingPlotId)))
      : ("/farmers/" + encodeURIComponent(String(selectedFarmerId)) + "/plots");

    var method = isEditing ? "PUT" : "POST";

    setStatus(isEditing ? "Updating plot…" : "Saving plot…", "");
    toast(isEditing ? "Updating plot…" : "Saving plot…", "ok");

    fetch(url, {
      method: method,
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-CSRF-TOKEN": csrfToken()
      },
      body: JSON.stringify({
        name: plotName,
        color: plotColor,
        polygon: plotVertices,
        _record_version: editingPlot ? editingPlot._record_version : null
      })
    }).then(function (r) {
      return readJsonResponse(
        r,
        (isEditing ? "Update" : "Save") + " failed (" + r.status + ")"
      );
    }).then(function (payload) {
  plotMode = false;
  editingPlotId = null;
  selectedVertexIndex = -1;

  setPlotModeUi(false);
  showPlotButtons(false);
  clearDraftPlot();
  resetPlotEditorFields();

  setStatus(isEditing ? "Updated ✅" : "Saved ✅", isEditing ? "Plot updated." : "Plot added.");
  if (payload && payload.geofence && payload.geofence.message) {
    toast(payload.geofence.message, "warn");
  } else {
    toast(isEditing ? "Updated plot ✅" : "Saved plot ✅", "ok");
  }

  restoreSavedPlotsVisibility();

  plotsCacheByFarmerId.delete(String(selectedFarmerId));
  return loadPlotsForSelectedFarmer(String(selectedFarmerId), { force: true, autoZoom: true });
}).then(function (plots) {
      syncSuggestedPlotName(plots || [], false);
      if (plotNameInputEl) plotNameInputEl.value = '';
    }).catch(function (err) {
      console.error(err);

      if (currentEditingPlotId) {
        setSavedPlotOverlayVisible(currentEditingPlotId, true);
      }

      toast(err && err.message ? err.message : (isEditing ? "Update failed" : "Save failed"), "bad");
      setStatus(isEditing ? "Update failed." : "Save failed.", "");
    });
  });
}

    document.addEventListener('keydown', function (e) {
      if (!plotMode) return;

      var active = document.activeElement;
      var typing = active && /^(input|textarea)$/i.test(active.tagName);

      if (e.key === 'Escape') {
        e.preventDefault();
        if (btnCancel) btnCancel.click();
        return;
      }

      if (e.key === 'Enter') {
        if (typing && active && active.id === 'plotNameInput') return;
        e.preventDefault();
        if (btnSave) btnSave.click();
        return;
      }

      if (typing) return;

    if ((e.key === 'Delete' || e.key === 'Del') && selectedVertexIndex >= 0) {
  e.preventDefault();
  deleteSelectedVertex();
  return;
}

if (e.key === 'Backspace' && selectedVertexIndex >= 0) {
  e.preventDefault();
  deleteSelectedVertex();
  return;
}

if (e.key === 'Backspace') {
  e.preventDefault();
  if (btnClear2) btnClear2.click();
  return;
}

if (selectedVertexIndex < 0) return;

      var step = e.shiftKey ? 0.00008 : 0.00002;
      if (e.key === 'ArrowUp') {
        e.preventDefault();
        nudgeSelectedVertex(step, 0);
      } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        nudgeSelectedVertex(-step, 0);
      } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        nudgeSelectedVertex(0, -step);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        nudgeSelectedVertex(0, step);
      }
    });

  function handleParcelMapClick(ev) {
  if (plotMode) {
    var pos = ev.position;
    if (!pos) return;

    var ll = toLatLng(pos);

    if (selectedVertexIndex >= 0) {
      moveSelectedVertex(ll.lat, ll.lng);
      return;
    }

    // only allow direct point adding during new plot creation
    if (!editingPlotId) {
      addDraftVertex(ll.lat, ll.lng);
      return;
    }

    // no toast here, just keep the status text
    setStatus("Draft ready", "Click an edge to add points or click a corner to move it.");
    return;
  }

  popover.open = false;
  parcelOpenRevision++;
  selectSavedPlot(null);
  }
  map3d.addEventListener("gmp-click", handleParcelMapClick);

window.__openFarmer3d = function (id, opts) {
  opts = opts || {};
  id = String(id);
  var opening = ++parcelOpenRevision;
  if (opts.plotId == null) selectSavedPlot(null);

  return ensureFarmerData(id).then(function (f) {
    if (opening !== parcelOpenRevision) return;
    if (!f) {
      throw new Error('Farmer not found.');
    }

    selectedFarmerId = id;
    if (opts.plotId != null) selectSavedPlot(opts.plotId);
    selectedVertexIndex = -1;
    focusedParcelFarmerId = opts.focusParcels === true ? id : null;
    refreshPlantedAreas(false);

    highlightRow(f.id);
    syncSelectedPanel(f);
    syncParcelFocusUi();

    if (typeof window.__applyPlotVisibility === 'function') {
      window.__applyPlotVisibility();
    }

    if (hintEl) hintEl.style.display = 'none';

    return loadPlotsForSelectedFarmer(selectedFarmerId, { autoZoom: false }).then(function (plots) {
      if (opening !== parcelOpenRevision) return;
      plots = Array.isArray(plots) ? plots : [];

      if (!plots.length) {
        popover.open = false;
        focusedParcelFarmerId = null;
        syncParcelFocusUi();
        if (typeof window.__applyPlotVisibility === 'function') {
          window.__applyPlotVisibility();
        }
        setStatus('No saved plot', 'This farmer has not been plotted yet.');
        toast(formatName(f) + ' has no saved plot yet.', 'warn');
        syncSuggestedPlotName([], false);
        return;
      }

      popover.open = false;
      if (typeof window.__applyPlotVisibility === 'function') {
        window.__applyPlotVisibility();
      }
      zoomToPlots(plots);

      setStatus(
        focusedParcelFarmerId ? 'Focused parcel owner' : 'Selected: ' + (f.last_name || 'Farmer'),
        focusedParcelFarmerId ? 'Only this farmer\'s land is visible. Use All parcels to return.' : 'Farmer land loaded'
      );
      toast('Selected ' + formatName(f) + '.', 'ok');
      syncSuggestedPlotName(plots, false);
    });
  }).catch(function (err) {
    if (opening !== parcelOpenRevision) return;
    console.error(err);
    toast(err && err.message ? err.message : 'Could not open farmer.', 'bad');
  });
};

    setPlotModeUi(false);
    showPlotButtons(false);
    syncSelectedPanel(null);
    updatePlotCount(0);
    updatePlotTotalArea(0);
    updatePlotList([]);
    syncSuggestedPlotName([], false);

  setPlotModeUi(false);
showPlotButtons(false);
syncSelectedPanel(null);
updatePlotCount(0);
updatePlotTotalArea(0);
updatePlotList([]);
syncSuggestedPlotName([], false);

setStatus('Loading 3D map…', 'Loading all saved plots…');
setProgress(0);
renderMunicipalityGeofences();

if (mapGeocodedPillEl) {
  mapGeocodedPillEl.textContent = 'Loading plots…';
}

try {
  await loadAllMunicipalPlots();
  zoomToAllLoadedPlots();
  if (initialCropContext.farmerId) await window.__openFarmer3d(initialCropContext.farmerId, {focusParcels:true});
} catch (err) {
  console.error(err);
  setStatus('Plot loading failed.', '');
  toast(err && err.message ? err.message : 'Could not load all plots.', 'bad');
}
  }
