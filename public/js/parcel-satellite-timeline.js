/*
 * Interactive scrubber for already-saved Sentinel-2 parcel readings.
 *
 * Purely local: reads cached or already-returned readings without issuing any
 * satellite or AI network requests. Supports keyboard scrubbing, dot clicks,
 * Previous/Next stepping and reduced-motion-safe playback.
 */
(function (root, factory) {
  'use strict';
  var api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  else root.ParcelSatelliteTimeline = api;
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  var SVG_NS = 'http://www.w3.org/2000/svg';
  var PLAY_INTERVAL_MS = 950;

  function validDay(value) {
    return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
      && Number.isFinite(Date.parse(value)) && new Date(value).toISOString().slice(0, 10) === value;
  }

  function normalizePoints(raw, indexId) {
    var code = String(indexId || 'ndvi').toLowerCase();
    var normalizedRange = code === 'ndvi' || code === 'ndmi';
    var byDate = new Map();
    (Array.isArray(raw) ? raw : []).slice(-90).forEach(function (item) {
      if (!item || !validDay(item.date)) return;
      var mean = Number(item.mean);
      if (!Number.isFinite(mean)) return;
      if (normalizedRange && (mean < -1.001 || mean > 1.001)) return;
      var pixels = item.valid_pixels == null ? null : Number(item.valid_pixels);
      if (pixels !== null && (!Number.isInteger(pixels) || pixels < 1 || pixels > 300000)) return;
      byDate.set(item.date, {
        date: item.date,
        mean: mean,
        valid_pixels: pixels,
        is_stale: item.is_stale === true
      });
    });
    return Array.from(byDate.values()).sort(function (a, b) {
      return a.date.localeCompare(b.date);
    });
  }

  function scaleFor(points) {
    var values = points.map(function (p) { return p.mean; });
    return {
      min: Math.min.apply(Math, [-1].concat(values)),
      max: Math.max.apply(Math, [1].concat(values))
    };
  }

  function daysBetween(startDay, endDay) {
    if (!validDay(startDay) || !validDay(endDay)) return null;
    return Math.round((Date.parse(endDay) - Date.parse(startDay)) / 86400000);
  }

  function signed(value) {
    if (!Number.isFinite(value)) return '—';
    return (value > 0 ? '+' : '') + value.toFixed(3);
  }

  function summarizeStep(points, index) {
    if (!Array.isArray(points) || !points.length) return null;
    var clamped = Math.max(0, Math.min(points.length - 1, Math.floor(Number(index) || 0)));
    var point = points[clamped];
    var previous = clamped > 0 ? points[clamped - 1] : null;
    var first = clamped > 0 ? points[0] : null;
    return {
      index: clamped,
      position: clamped + 1,
      total: points.length,
      point: point,
      scale: scaleFor(points),
      previous: previous,
      deltaFromPrevious: previous ? Number((point.mean - previous.mean).toFixed(6)) : null,
      daysSincePrevious: previous ? daysBetween(previous.date, point.date) : null,
      deltaFromFirst: first ? Number((point.mean - first.mean).toFixed(6)) : null,
      daysSinceFirst: first ? daysBetween(first.date, point.date) : null
    };
  }

  function prefersReducedMotion(win) {
    try {
      return !!(win && typeof win.matchMedia === 'function' && win.matchMedia('(prefers-reduced-motion: reduce)').matches);
    } catch (_) {
      return false;
    }
  }

  function mount(container, options) {
    if (!container) return null;
    var opts = options || {};
    var doc = opts.document || container.ownerDocument;
    var win = opts.window || (doc && doc.defaultView) || null;
    var schedule = opts.setInterval || (win ? win.setInterval.bind(win) : setInterval);
    var cancelSchedule = opts.clearInterval || (win ? win.clearInterval.bind(win) : clearInterval);

    var state = {
      indexId: String(opts.indexId || 'ndvi').toLowerCase(),
      label: String(opts.label || 'NDVI'),
      points: normalizePoints(opts.points || [], opts.indexId || 'ndvi'),
      active: 0,
      playing: false
    };
    state.active = Math.max(0, state.points.length - 1);

    var playTimer = null;
    var destroyed = false;
    // Kept across renders: replacing the slider or a button would end a drag and lose keyboard focus.
    var view = null;
    var activeDot = null;

    function stopPlayback() {
      if (playTimer !== null) {
        cancelSchedule(playTimer);
        playTimer = null;
      }
      if (state.playing) {
        state.playing = false;
        render();
      }
    }

    function startPlayback() {
      if (destroyed || state.points.length < 2) return;
      if (prefersReducedMotion(win)) {
        state.playing = false;
        render('Reduced motion is enabled. Use Previous, Next or the slider to inspect each saved date.');
        return;
      }
      if (state.active >= state.points.length - 1) state.active = 0;
      state.playing = true;
      render();
      playTimer = schedule(function () {
        if (destroyed || !state.playing) {
          stopPlayback();
          return;
        }
        if (state.active >= state.points.length - 1) {
          stopPlayback();
          return;
        }
        state.active += 1;
        render();
      }, Number(opts.intervalMs) || PLAY_INTERVAL_MS);
    }

    function setIndex(nextIndex) {
      if (!state.points.length) return;
      stopPlayback();
      state.active = Math.max(0, Math.min(state.points.length - 1, Math.floor(Number(nextIndex) || 0)));
      render();
    }

    function svgEl(tag, attrs, text) {
      var node = doc.createElementNS(SVG_NS, tag);
      Object.keys(attrs || {}).forEach(function (key) { node.setAttribute(key, String(attrs[key])); });
      if (text !== undefined) node.textContent = text;
      return node;
    }

    function renderChart(step) {
      var figure = doc.createElement('figure');
      figure.className = 'sat-timeline-chart';
      var points = state.points;
      var code = state.indexId.toUpperCase();
      var svg = svgEl('svg', {
        viewBox: '0 0 560 185',
        role: 'img',
        'aria-label': code + ' saved readings timeline; use the slider or dot buttons to inspect dates'
      });
      var left = 48, right = 532, top = 18, bottom = 148;
      var scale = step.scale;
      var range = Math.max(0.001, scale.max - scale.min);
      var firstTime = Date.parse(points[0].date);
      var lastTime = Date.parse(points[points.length - 1].date);
      var span = Math.max(86400000, lastTime - firstTime);
      var yFor = function (value) { return top + ((scale.max - value) / range) * (bottom - top); };
      var xFor = function (point) {
        return points.length === 1 || lastTime <= firstTime
          ? (left + right) / 2
          : left + ((Date.parse(point.date) - firstTime) / span) * (right - left);
      };

      [scale.max, (scale.min + scale.max) / 2, scale.min].forEach(function (tick) {
        var y = yFor(tick);
        svg.appendChild(svgEl('line', { class: 'sat-timeline-grid', x1: 43, x2: 540, y1: y.toFixed(2), y2: y.toFixed(2) }));
        svg.appendChild(svgEl('text', { x: 35, y: (y + 4).toFixed(2), 'text-anchor': 'end' }, Number(tick).toFixed(1)));
      });

      var activeX = xFor(step.point);
      svg.appendChild(svgEl('line', {
        class: 'sat-timeline-cursor',
        x1: activeX.toFixed(2), x2: activeX.toFixed(2), y1: top - 4, y2: bottom + 4
      }));

      points.forEach(function (point, idx) {
        var cx = xFor(point);
        var cy = yFor(point.mean);
        var isCurrent = idx === step.index;
        var dot = svgEl('circle', {
          class: isCurrent ? 'sat-timeline-dot is-active' : 'sat-timeline-dot',
          cx: cx.toFixed(2),
          cy: cy.toFixed(2),
          r: isCurrent ? 7 : 5,
          tabindex: '0',
          role: 'button',
          'aria-label': point.date + ' UTC: average ' + code + ' ' + point.mean.toFixed(3) + (isCurrent ? ' (selected)' : '')
        });
        dot.appendChild(svgEl('title', {}, point.date + ': ' + point.mean.toFixed(3)));
        dot.addEventListener('click', function () { setIndex(idx); });
        dot.addEventListener('keydown', function (event) {
          if (event.key !== 'Enter' && event.key !== ' ') return;
          event.preventDefault();
          setIndex(idx);
          if (activeDot && typeof activeDot.focus === 'function') activeDot.focus();
        });
        if (isCurrent) activeDot = dot;
        svg.appendChild(dot);
      });

      svg.appendChild(svgEl('text', { x: 43, y: 174 }, points[0].date));
      if (points.length > 1) {
        svg.appendChild(svgEl('text', { x: 540, y: 174, 'text-anchor': 'end' }, points[points.length - 1].date));
      }
      figure.appendChild(svg);
      var caption = doc.createElement('figcaption');
      caption.textContent = 'Each dot is one saved reading (UTC). Missing days have no reading. Scrubbing never requests new satellite data.';
      figure.appendChild(caption);
      return figure;
    }

    function button(label, onClick) {
      var node = doc.createElement('button');
      node.type = 'button';
      node.className = 'module-button sat-timeline-btn';
      node.textContent = label;
      node.addEventListener('click', onClick);
      return node;
    }

    function buildView() {
      var wrap = doc.createElement('div');
      wrap.className = 'sat-timeline-wrap';
      var readout = doc.createElement('div');
      readout.className = 'sat-timeline-readout';
      readout.setAttribute('role', 'status');
      readout.setAttribute('aria-live', 'polite');
      var chart = doc.createElement('div');
      var controls = doc.createElement('div');
      controls.className = 'sat-timeline-controls';
      var prev = button('← Previous', function () { setIndex(state.active - 1); });
      var next = button('Next →', function () { setIndex(state.active + 1); });
      var play = button('Play', function () {
        if (state.playing) stopPlayback();
        else startPlayback();
      });
      var rangeLabel = doc.createElement('label');
      rangeLabel.className = 'sat-timeline-range-wrap';
      var sr = doc.createElement('span');
      sr.className = 'sat-timeline-sr';
      var slider = doc.createElement('input');
      slider.type = 'range';
      slider.className = 'sat-timeline-range';
      slider.min = '0';
      slider.step = '1';
      slider.addEventListener('input', function () { setIndex(Number(slider.value)); });
      rangeLabel.append(sr, slider);
      controls.append(prev, rangeLabel, next, play);
      var notice = doc.createElement('div');
      wrap.append(readout, chart, controls, notice);
      container.replaceChildren(wrap);
      return { readout: readout, chart: chart, controls: controls, prev: prev, next: next, play: play, slider: slider, sr: sr, notice: notice };
    }

    function updateControls(step, code) {
      view.controls.hidden = step.total < 2;
      view.sr.textContent = 'Select saved ' + code + ' date';
      view.slider.max = String(step.total - 1);
      if (view.slider.value !== String(step.index)) view.slider.value = String(step.index);
      view.slider.setAttribute('aria-valuetext', step.point.date + ' UTC, ' + code + ' ' + step.point.mean.toFixed(3));
      var atStart = step.index <= 0;
      var atEnd = step.index >= step.total - 1;
      // A focused button that is about to be disabled hands its focus to the slider.
      if ((atStart && doc.activeElement === view.prev) || (atEnd && doc.activeElement === view.next)) view.slider.focus();
      view.prev.disabled = atStart;
      view.next.disabled = atEnd;
      view.play.textContent = state.playing ? 'Pause' : 'Play';
      view.play.setAttribute('aria-pressed', state.playing ? 'true' : 'false');
    }

    function render(notice) {
      if (destroyed) return;
      var step = summarizeStep(state.points, state.active);
      if (!step) {
        view = null;
        container.replaceChildren();
        var empty = doc.createElement('p');
        empty.className = 'sat-timeline-empty';
        empty.textContent = 'No saved ' + state.indexId.toUpperCase() + ' readings yet for this parcel. Run a satellite check to start a saved timeline.';
        container.appendChild(empty);
        return;
      }

      var code = state.indexId.toUpperCase();
      if (!view) view = buildView();

      var head = doc.createElement('div');
      head.className = 'sat-timeline-head';
      var dateEl = doc.createElement('strong');
      dateEl.className = 'sat-timeline-date';
      dateEl.textContent = step.point.date + ' (UTC)';
      var posEl = doc.createElement('span');
      posEl.className = 'sat-timeline-pos';
      posEl.textContent = 'Reading ' + step.position + ' of ' + step.total + (step.point.is_stale ? ' · Older reading' : '');
      head.append(dateEl, posEl);

      var valueRow = doc.createElement('div');
      valueRow.className = 'sat-timeline-values';
      var meanEl = doc.createElement('span');
      meanEl.className = 'sat-timeline-mean';
      meanEl.textContent = code + ' ' + step.point.mean.toFixed(3);
      var pixelsEl = doc.createElement('span');
      pixelsEl.className = 'sat-timeline-pixels';
      pixelsEl.textContent = step.point.valid_pixels !== null
        ? step.point.valid_pixels.toLocaleString() + ' usable pixels'
        : 'Usable pixels not recorded';
      valueRow.append(meanEl, pixelsEl);

      var meter = doc.createElement('meter');
      meter.className = 'sat-timeline-meter';
      meter.min = step.scale.min;
      meter.max = step.scale.max;
      meter.value = step.point.mean;
      meter.setAttribute('aria-label', 'Saved ' + code + ' value ' + step.point.mean.toFixed(3) + ' on scale ' + step.scale.min + ' to ' + step.scale.max);

      var deltaEl = doc.createElement('p');
      deltaEl.className = 'sat-timeline-delta';
      if (step.previous) {
        var prevText = 'Change from ' + step.previous.date + ': ' + signed(step.deltaFromPrevious)
          + (step.daysSincePrevious !== null ? ' (' + step.daysSincePrevious + ' ' + (step.daysSincePrevious === 1 ? 'day' : 'days') + ')' : '');
        if (step.index > 1 && step.deltaFromFirst !== null) {
          prevText += ' · Since ' + state.points[0].date + ': ' + signed(step.deltaFromFirst);
        }
        deltaEl.textContent = prevText;
      } else {
        deltaEl.textContent = step.total > 1
          ? 'Earliest saved reading in this series. Step forward to inspect changes over time.'
          : 'One saved reading so far. Run another check on a later date to compare changes.';
      }

      view.readout.replaceChildren(head, valueRow, meter, deltaEl);
      view.chart.replaceChildren(renderChart(step));
      updateControls(step, code);

      view.notice.replaceChildren();
      if (notice) {
        var noteEl = doc.createElement('p');
        noteEl.className = 'sat-timeline-notice';
        noteEl.textContent = notice;
        view.notice.appendChild(noteEl);
      }
    }

    function update(points, nextMeta) {
      stopPlayback();
      if (nextMeta && nextMeta.indexId) state.indexId = String(nextMeta.indexId).toLowerCase();
      if (nextMeta && nextMeta.label) state.label = String(nextMeta.label);
      state.points = normalizePoints(points, state.indexId);
      state.active = Math.max(0, state.points.length - 1);
      render();
    }

    function onPageHide() { stopPlayback(); }
    if (win && typeof win.addEventListener === 'function') {
      win.addEventListener('pagehide', onPageHide);
    }

    function destroy() {
      stopPlayback();
      destroyed = true;
      if (win && typeof win.removeEventListener === 'function') {
        win.removeEventListener('pagehide', onPageHide);
      }
    }

    render();

    return {
      update: update,
      setIndex: setIndex,
      stop: stopPlayback,
      play: startPlayback,
      destroy: destroy,
      getState: function () {
        return {
          indexId: state.indexId,
          active: state.active,
          playing: state.playing,
          count: state.points.length,
          current: state.points[state.active] || null
        };
      }
    };
  }

  function mountAll(doc, win) {
    if (!doc || typeof doc.querySelectorAll !== 'function') return [];
    var mounted = [];
    doc.querySelectorAll('[data-satellite-timeline]').forEach(function (el) {
      var dataScript = el.parentElement && el.parentElement.querySelector('script[data-satellite-timeline-data]');
      var payload = null;
      try {
        payload = dataScript ? JSON.parse(dataScript.textContent || 'null') : null;
      } catch (_) {
        payload = null;
      }
      if (!payload || !Array.isArray(payload.points)) return;
      mounted.push(mount(el, {
        document: doc,
        window: win,
        indexId: payload.index || el.getAttribute('data-satellite-timeline') || 'ndvi',
        label: payload.label || '',
        points: payload.points
      }));
    });
    return mounted;
  }

  return {
    validDay: validDay,
    normalizePoints: normalizePoints,
    scaleFor: scaleFor,
    summarizeStep: summarizeStep,
    mount: mount,
    mountAll: mountAll
  };
});

if (typeof window !== 'undefined' && typeof document !== 'undefined') {
  document.addEventListener('DOMContentLoaded', function () {
    if (window.ParcelSatelliteTimeline) {
      window.ParcelSatelliteTimeline.mountAll(document, window);
    }
  });
}
