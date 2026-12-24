/*
 * "Ask the map", field-visit priority, overlap audit and season-to-season crop
 * comparison layers for the Farmers parcel map.
 *
 * Plain script, no server values: URLs arrive on window.__parcelMapAssistant
 * from the maps-scripts partial. The server interprets questions with a fixed
 * vocabulary and returns counts plus an allowlisted filter; this file asks for
 * matches only among parcels already loaded on the map, in 200-ID batches, and
 * paints them by changing the stroke of existing overlays (no new GPU objects).
 */
(function (root, factory) {
  var api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  else root.ParcelMapAssistant = api;
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  var BATCH = 200;
  var COLORS = {
    question: '#FACC15',
    high: '#F97316',
    check: '#FBBF24',
    overlapOther: '#DB2777',
    overlapSame: '#7C3AED',
    diffSwitched: '#0284C7',
    diffNew: '#16A34A',
    diffMissing: '#D97706',
    diffUnchanged: '#64748B'
  };
  var REASONS = {
    visit_overdue: 'Planned visit overdue',
    satellite_decline: 'Greenness/moisture fell',
    no_harvest: 'Crop recorded; no linked harvest'
  };
  var DIFF_STATUSES = {
    switched: 'Crop changed',
    newly_recorded: 'Newly recorded',
    no_longer_recorded: 'Not recorded in target period',
    unchanged: 'Same saved crop'
  };

  function batches(ids, size) {
    size = Math.max(1, Math.floor(Number(size) || BATCH));
    var unique = Array.from(new Set((ids || []).map(String).filter(function (id) { return /^\d+$/.test(id); })));
    var out = [];
    for (var i = 0; i < unique.length; i += size) out.push(unique.slice(i, i + size));
    return out;
  }

  function seasonLabel(season) { return season === 'wet' ? 'Wet season' : 'Dry season'; }

  function errorMessage(status, data) {
    if (status === 401 || status === 419) return 'Your session ended. Sign in again, then retry.';
    if (status === 403) return 'Your account cannot use map questions.';
    if (status === 429) return (data && data.message) || 'Too many map requests. Wait a moment, then retry.';
    if (status === 422) return (data && (data.message || (data.errors && Object.values(data.errors).flat()[0]))) || 'Check the question and try again.';
    return 'The map could not answer right now. Your map and filters are unchanged. Retry in a moment.';
  }

  /** Highlight state shared with the renderer; style lookups are O(1) per parcel. */
  function createHighlights() {
    var state = { source: null, status: 'off', entries: new Map(), onlyMatches: false, checked: 0, counts: {}, meta: {}, error: '', period: null, title: '' };
    function entry(id) { return state.status === 'ready' || state.status === 'loading' ? state.entries.get(String(id)) || null : null; }
    function style(id) {
      var item = entry(id);
      if (!item) return null;
      if (state.source === 'priority') {
        var color = item.level === 'high' ? COLORS.high : COLORS.check;
        return { color: color, width: item.level === 'high' ? 3 : 2.4 };
      }
      if (state.source === 'overlap') {
        return item.kind === 'other_farmer'
          ? { color: COLORS.overlapOther, width: 3 }
          : { color: COLORS.overlapSame, width: 2.6 };
      }
      if (state.source === 'season_diff') {
        if (item.status === 'unchanged' && !(state.meta && state.meta.includeUnchanged)) return null;
        if (item.status === 'switched') return { color: COLORS.diffSwitched, width: 3 };
        if (item.status === 'newly_recorded') return { color: COLORS.diffNew, width: 2.6 };
        if (item.status === 'no_longer_recorded') return { color: COLORS.diffMissing, width: 2.6 };
        if (item.status === 'unchanged') return { color: COLORS.diffUnchanged, width: 2 };
        return null;
      }
      return { color: COLORS.question, width: 2.4 };
    }
    function styleKey(id) { var s = style(id); return s ? s.color + '/' + s.width : ''; }
    function visible(id) {
      if (!state.onlyMatches || state.status !== 'ready') return true;
      var item = state.entries.get(String(id));
      if (!item) return false;
      if (state.source === 'season_diff' && item.status === 'unchanged' && !(state.meta && state.meta.includeUnchanged)) return false;
      return true;
    }
    function reset() {
      state.source = null; state.status = 'off'; state.entries = new Map(); state.checked = 0; state.counts = {}; state.meta = {};
      state.error = ''; state.period = null; state.title = ''; state.onlyMatches = false;
    }
    return { state: state, entry: entry, style: style, styleKey: styleKey, visible: visible, reset: reset };
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /** Reason chips for the hover card and parcel list; reason keys are allowlisted. */
  function chipsHtml(item) {
    if (!item || !Array.isArray(item.reasons) || !item.reasons.length) return '';
    return '<span class="parcel-flag-chips" aria-label="Field-visit reasons">' + item.reasons.map(function (reason) {
      var label = REASONS[reason.key];
      if (!label) return '';
      var date = /^\d{4}-\d{2}-\d{2}$/.test(reason.date || '') ? ' · ' + reason.date : '';
      return '<span class="parcel-flag-chip is-' + reason.key.replace(/_/g, '-') + '">' + escapeHtml(label + date) + '</span>';
    }).join('') + '</span>';
  }

  function questionChip(item) {
    return item && item.question ? '<span class="parcel-flag-chips"><span class="parcel-flag-chip is-question">Matches your map question</span></span>' : '';
  }

  function overlapChipsHtml(item) {
    if (!item || !item.overlap) return '';
    var chips = [];
    var measured = !(item.unmeasured_count > 0 && item.max_overlap_pct === null);
    var pct = measured && Number.isFinite(Number(item.max_overlap_pct)) ? Number(item.max_overlap_pct).toFixed(1) + '%' : '';
    var ha = Number.isFinite(Number(item.total_overlap_ha)) ? Number(item.total_overlap_ha).toFixed(2) + ' ha' : '';
    var detail = pct ? ' · up to ' + pct + (ha ? ' (' + ha + ')' : '') : '';
    if (item.unmeasured_count > 0) detail += measured ? ' · some sizes not measured' : ' · size not measured';
    if (item.other_farmer_count > 0) {
      var otherLabel = item.other_farmer_count === 1 ? 'Overlaps 1 other farmer’s parcel' : 'Overlaps ' + item.other_farmer_count + ' other farmers’ parcels';
      chips.push('<span class="parcel-flag-chip is-overlap-other">' + escapeHtml(otherLabel + detail) + '</span>');
    }
    if (item.same_farmer_count > 0) {
      var sameLabel = item.same_farmer_count === 1 ? 'Same-farmer overlap (1 parcel)' : 'Same-farmer overlap (' + item.same_farmer_count + ' parcels)';
      chips.push('<span class="parcel-flag-chip is-overlap-same">' + escapeHtml(sameLabel + (item.other_farmer_count > 0 ? '' : detail)) + '</span>');
    }
    return chips.length ? '<span class="parcel-flag-chips" aria-label="Boundary overlap details">' + chips.join('') + '</span>' : '';
  }

  function seasonDiffChipsHtml(item) {
    if (!item || !item.seasonDiff || !Object.prototype.hasOwnProperty.call(DIFF_STATUSES, item.status)) return '';
    var text;
    if (item.status === 'switched') text = 'Crop changed: ' + (item.from_label || item.from_crop || '') + ' → ' + (item.to_label || item.to_crop || '');
    else if (item.status === 'newly_recorded') text = 'Newly recorded: ' + (item.to_label || item.to_crop || '');
    else if (item.status === 'no_longer_recorded') text = 'Not recorded in target · was ' + (item.from_label || item.from_crop || '');
    else text = 'Same crop: ' + (item.to_label || item.to_crop || '');
    return '<span class="parcel-flag-chips" aria-label="Season comparison"><span class="parcel-flag-chip is-diff-' + item.status.replace(/_/g, '-') + '">' + escapeHtml(text) + '</span></span>';
  }

  function entryChipsHtml(item) {
    if (!item) return '';
    if (item.question) return questionChip(item);
    if (item.overlap) return overlapChipsHtml(item);
    if (item.seasonDiff) return seasonDiffChipsHtml(item);
    return chipsHtml(item);
  }

  /** Summary text for the legend after a layer finishes. */
  function summary(state) {
    if (state.status === 'loading') return 'Checking loaded parcels…';
    if (state.status === 'error') return state.error;
    if (state.status !== 'ready') return '';
    var n = state.entries.size;
    if (!state.checked) return 'No loaded parcels were checked. Load parcels in this map view, then try again.';
    if (state.source === 'priority') {
      return n + ' of ' + state.checked + ' loaded ' + (state.checked === 1 ? 'parcel' : 'parcels') + ' flagged for a visit · '
        + state.period.year + ' ' + seasonLabel(state.period.season) + '.';
    }
    if (state.source === 'overlap') {
      return n + ' of ' + state.checked + ' loaded ' + (state.checked === 1 ? 'parcel overlaps' : 'parcels overlap')
        + ' another saved parcel in the same municipality.';
    }
    if (state.source === 'season_diff') {
      var changed = (state.counts.switched || 0) + (state.counts.newly_recorded || 0) + (state.counts.no_longer_recorded || 0);
      var fromText = state.meta && state.meta.from ? state.meta.from.label : '';
      var toText = state.meta && state.meta.to ? state.meta.to.label : '';
      return changed + ' of ' + state.checked + ' loaded ' + (state.checked === 1 ? 'parcel changed' : 'parcels changed')
        + ' saved crop status' + (fromText && toText ? ' (' + fromText + ' → ' + toText + ')' : '') + '.';
    }
    return n + ' of ' + state.checked + ' loaded ' + (state.checked === 1 ? 'parcel matches' : 'parcels match') + ' your question.';
  }

  function interpretationLabel(value) {
    if (!value || typeof value !== 'object') return '';
    var parts = [];
    if (typeof value.crop_label === 'string' && value.crop_label.length <= 120) parts.push(value.crop_label);
    if (Number.isInteger(value.year) && ['wet', 'dry'].includes(value.season)) parts.push(value.year + ' ' + seasonLabel(value.season));
    parts.push(typeof value.location === 'string' && value.location.length <= 180 ? 'Recorded location: ' + value.location : 'Current map area');
    return 'Understood: ' + parts.join(' · ');
  }

  function priorityDetails(state) {
    if (state.source !== 'priority' || state.status !== 'ready') return [];
    var dates = [];
    state.entries.forEach(function (entry) {
      (entry.reasons || []).forEach(function (reason) {
        if (REASONS[reason.key] && /^\d{4}-\d{2}-\d{2}$/.test(reason.date || '')) dates.push(reason.date);
      });
    });
    dates.sort();
    return [
      state.entries.size ? 'A parcel can have more than one reason; reason counts overlap.' : 'No saved visit flags were found. This does not confirm that crops are healthy or that all evidence is available.',
      'A crop record without a linked harvest does not prove crop failure or that the season has ended.',
      dates.length ? 'Saved reason dates: ' + dates[0] + (dates.at(-1) !== dates[0] ? ' to ' + dates.at(-1) : '') + '. Open a flagged parcel to review its dated evidence.' : 'No dated visit or satellite reason is available in this result.',
      'Only loaded parcels are checked. No new satellite picture or AI request is made by this layer.'
    ];
  }

  function overlapDetails(state) {
    if (state.source !== 'overlap' || state.status !== 'ready') return [];
    var meta = state.meta || {};
    var notes = [];
    if (!state.entries.size) {
      notes.push('No overlapping parcels above the ' + (meta.threshold_percent || 5) + '% threshold were found among loaded parcels.');
    } else {
      notes.push('Flags parcels overlapping another saved parcel in the same municipality by at least ' + (meta.threshold_percent || 5) + '% (or 0.05 ha). Shared edges are allowed.');
    }
    if (meta.skipped_invalid > 0) {
      notes.push(meta.skipped_invalid + ' loaded ' + (meta.skipped_invalid === 1 ? 'parcel has' : 'parcels have') + ' missing or invalid geometry and could not be checked.');
    }
    if (meta.truncated) {
      notes.push('At least one municipality exceeded the live comparison limit; narrow the map or review in batches.');
    }
    notes.push('Review overlapping boundaries in the field before editing records or making eligibility decisions.');
    return notes;
  }

  function seasonDiffDetails(state) {
    if (state.source !== 'season_diff' || state.status !== 'ready') return [];
    var meta = state.meta || {};
    var counts = state.counts || {};
    var notes = [];
    var transitions = Array.isArray(meta.transitions) ? meta.transitions : [];
    if (transitions.length) {
      notes.push('Top crop switches: ' + transitions.slice(0, 5).map(function (t) {
        return (t.from_label || t.from_crop) + ' → ' + (t.to_label || t.to_crop) + ' (' + t.count + ')';
      }).join(', ') + '.');
    }
    if (counts.both_unrecorded > 0) {
      notes.push(counts.both_unrecorded + ' loaded ' + (counts.both_unrecorded === 1 ? 'parcel has' : 'parcels have') + ' no saved crop record in either period.');
    }
    notes.push('Compares saved seasonal crop records only. A missing record in either period does not confirm fallow land, crop loss or live crop growth.');
    return notes;
  }

  function create(options) {
    var highlights = createHighlights();
    var hooks = null;
    var revision = 0, abort = null, lastLayer = null, reloadTimer = null;
    var questionRevision = 0, questionAbort = null, lastQuestion = '', applyingView = false;
    var answer = { status: 'idle', data: null, error: '' };
    function notify() {
      if (hooks && hooks.onChange) hooks.onChange(highlights);
      if (options.onRender) options.onRender({ highlights: highlights, answer: answer, connected: !!hooks, period: period() });
    }
    function period() {
      var p = hooks && hooks.getPeriod ? hooks.getPeriod() : null;
      return p && p.year ? p : { year: new Date().getFullYear(), season: 'dry' };
    }
    async function json(response) { try { return await response.json(); } catch (e) { return {}; } }

    async function loadLayer(layer) {
      lastLayer = layer;
      var current = ++revision;
      if (abort) abort.abort();
      abort = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var ids = hooks && hooks.getPlotIds ? hooks.getPlotIds() : [];
      var keepIncludeUnchanged = !!(layer.includeUnchanged || (highlights.state.meta && highlights.state.meta.includeUnchanged && layer.source === 'season_diff'));
      highlights.state.source = layer.source; highlights.state.status = 'loading';
      highlights.state.entries = new Map(); highlights.state.checked = 0; highlights.state.counts = {};
      highlights.state.meta = layer.source === 'season_diff' ? { includeUnchanged: keepIncludeUnchanged } : {};
      highlights.state.error = ''; highlights.state.period = layer.params && layer.params.year ? { year: layer.params.year, season: layer.params.season } : null;
      notify();
      try {
        var entries = new Map(), checked = 0, counts = {};
        var meta = layer.source === 'season_diff'
          ? { includeUnchanged: keepIncludeUnchanged, from: null, to: null, transitions: [] }
          : (layer.source === 'overlap' ? { skipped_invalid: 0, truncated: false, threshold_percent: 5 } : {});
        var transitionMap = new Map();
        var groups = batches(ids, BATCH);
        for (var g = 0; g < groups.length; g++) {
          var query = new URLSearchParams();
          Object.keys(layer.params || {}).forEach(function (key) {
            var value = layer.params[key];
            if (value !== null && value !== undefined && value !== '') query.set(key, String(value));
          });
          groups[g].forEach(function (id) { query.append('plot_ids[]', id); });
          var url = layer.url + (layer.url.indexOf('?') === -1 ? '?' : '&') + query.toString();
          var response = await options.fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: abort ? abort.signal : undefined });
          if (current !== revision) return;
          var data = await json(response);
          if (current !== revision) return;
          if (!response.ok) throw new Error(errorMessage(response.status, data));
          checked += Number(data.checked) || 0;
          if (layer.source === 'priority') {
            (data.flagged || []).forEach(function (item) {
              entries.set(String(item.plot_id), { level: item.level === 'high' ? 'high' : 'check', reasons: item.reasons || [] });
            });
            Object.keys(data.counts || {}).forEach(function (key) { counts[key] = (counts[key] || 0) + Number(data.counts[key] || 0); });
          } else if (layer.source === 'overlap') {
            (data.flagged || []).forEach(function (item) {
              entries.set(String(item.plot_id), {
                overlap: true,
                kind: item.kind === 'other_farmer' ? 'other_farmer' : 'same_farmer',
                overlap_count: Number(item.overlap_count) || 0,
                other_farmer_count: Number(item.other_farmer_count) || 0,
                same_farmer_count: Number(item.same_farmer_count) || 0,
                max_overlap_pct: item.max_overlap_pct === null ? null : Number(item.max_overlap_pct) || 0,
                unmeasured_count: Number(item.unmeasured_count) || 0,
                total_overlap_ha: Number(item.total_overlap_ha) || 0,
                peers: Array.isArray(item.peers) ? item.peers : []
              });
            });
            Object.keys(data.counts || {}).forEach(function (key) { counts[key] = (counts[key] || 0) + Number(data.counts[key] || 0); });
            meta.skipped_invalid = (meta.skipped_invalid || 0) + (Number(data.skipped_invalid) || 0);
            meta.truncated = meta.truncated || !!data.truncated;
            if (Number.isFinite(Number(data.threshold_percent))) meta.threshold_percent = Number(data.threshold_percent);
          } else if (layer.source === 'season_diff') {
            if (data.from) meta.from = data.from;
            if (data.to) meta.to = data.to;
            (data.changes || []).forEach(function (item) {
              if (!Object.prototype.hasOwnProperty.call(DIFF_STATUSES, item.status)) return;
              entries.set(String(item.plot_id), {
                seasonDiff: true,
                status: item.status,
                from_crop: item.from_crop,
                from_label: item.from_label,
                to_crop: item.to_crop,
                to_label: item.to_label
              });
            });
            Object.keys(data.counts || {}).forEach(function (key) { counts[key] = (counts[key] || 0) + Number(data.counts[key] || 0); });
            (data.transitions || []).forEach(function (t) {
              var key = String(t.from_crop || '') + '->' + String(t.to_crop || '');
              var prev = transitionMap.get(key) || { from_crop: t.from_crop, from_label: t.from_label, to_crop: t.to_crop, to_label: t.to_label, count: 0 };
              prev.count += Number(t.count) || 0;
              transitionMap.set(key, prev);
            });
          } else {
            (data.matches || []).forEach(function (id) { entries.set(String(id), { question: true, reasons: [] }); });
          }
          highlights.state.entries = new Map(entries);
          highlights.state.checked = checked;
          if (g < groups.length - 1) notify();
        }
        if (current !== revision) return;
        if (layer.source === 'season_diff') {
          meta.transitions = Array.from(transitionMap.values()).sort(function (a, b) {
            return b.count - a.count || (String(a.from_crop) + ':' + String(a.to_crop)).localeCompare(String(b.from_crop) + ':' + String(b.to_crop));
          }).slice(0, 8);
        }
        highlights.state.entries = entries; highlights.state.checked = checked; highlights.state.counts = counts; highlights.state.meta = meta;
        highlights.state.status = 'ready';
        notify();
      } catch (error) {
        if (current !== revision || (error && error.name === 'AbortError')) return;
        highlights.state.status = 'error';
        highlights.state.entries = new Map();
        highlights.state.error = (error && error.message) || 'Highlights could not load. Retry.';
        notify();
      }
    }

    function resetLayer() {
      revision++;
      if (abort) abort.abort();
      if (reloadTimer) clearTimeout(reloadTimer);
      reloadTimer = null;
      lastLayer = null;
      highlights.reset();
    }

    function cancelQuestion() {
      questionRevision++;
      if (questionAbort) questionAbort.abort();
      questionAbort = null;
      if (answer.status === 'loading') answer = { status: 'idle', data: null, error: '' };
    }

    function clear() {
      cancelQuestion();
      resetLayer();
      notify();
    }

    function setPriority(on, at) {
      cancelQuestion();
      if (!on) { if (highlights.state.source === 'priority') clear(); else notify(); return Promise.resolve(); }
      var p = at || period();
      return loadLayer({ source: 'priority', url: options.priorityUrl, params: { year: p.year, season: p.season } });
    }

    function setOverlap(on) {
      cancelQuestion();
      if (!on) { if (highlights.state.source === 'overlap') clear(); else notify(); return Promise.resolve(); }
      if (!options.overlapUrl) return Promise.resolve();
      return loadLayer({ source: 'overlap', url: options.overlapUrl, params: {} });
    }

    function compareSeasons(params) {
      cancelQuestion();
      if (!options.seasonDiffUrl) return Promise.resolve();
      var fromYear = Number(params && params.fromYear);
      var toYear = Number(params && params.toYear);
      var fromSeason = params && params.fromSeason === 'wet' ? 'wet' : (params && params.fromSeason === 'dry' ? 'dry' : '');
      var toSeason = params && params.toSeason === 'wet' ? 'wet' : (params && params.toSeason === 'dry' ? 'dry' : '');
      if (!Number.isInteger(fromYear) || !Number.isInteger(toYear) || !fromSeason || !toSeason || fromYear < 1990 || toYear < 1990) {
        resetLayer();
        highlights.state.source = 'season_diff';
        highlights.state.status = 'error';
        highlights.state.error = 'Choose valid years and seasons before comparing.';
        notify();
        return Promise.resolve();
      }
      if (fromYear === toYear && fromSeason === toSeason) {
        resetLayer();
        highlights.state.source = 'season_diff';
        highlights.state.status = 'error';
        highlights.state.error = 'Choose two different crop periods to compare.';
        notify();
        return Promise.resolve();
      }
      return loadLayer({
        source: 'season_diff',
        url: options.seasonDiffUrl,
        includeUnchanged: !!(params && params.includeUnchanged),
        params: { from_year: fromYear, from_season: fromSeason, to_year: toYear, to_season: toSeason }
      });
    }

    function setIncludeUnchanged(on) {
      if (highlights.state.source !== 'season_diff') return;
      highlights.state.meta = Object.assign({}, highlights.state.meta, { includeUnchanged: !!on });
      notify();
    }

    async function ask(question) {
      cancelQuestion();
      // A previous request's pending batches must not replace the next answer.
      revision++;
      if (abort) abort.abort();
      if (reloadTimer) clearTimeout(reloadTimer);
      reloadTimer = null;
      if (highlights.state.status === 'loading') resetLayer();
      question = String(question || '').trim();
      if (!question || question.length > 200) { answer = { status: 'error', data: null, error: 'Use 1–200 characters, for example “parcels without a boundary”.' }; notify(); return; }
      lastQuestion = question;
      var current = questionRevision;
      questionAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var p = period();
      answer = { status: 'loading', data: null, error: '' };
      notify();
      var response, data;
      try {
        response = await options.fetch(options.askUrl, {
          method: 'POST', credentials: 'same-origin',
          signal: questionAbort ? questionAbort.signal : undefined,
          headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': options.csrf || '', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ question: question, year: p.year, season: p.season })
        });
        if (current !== questionRevision) return;
        data = await json(response);
        if (current !== questionRevision) return;
      } catch (error) {
        if (current !== questionRevision || (error && error.name === 'AbortError')) return;
        answer = { status: 'error', data: null, error: errorMessage(0) }; notify(); return;
      }
      if (!response.ok) { answer = { status: 'error', data: null, error: errorMessage(response.status, data) }; notify(); return; }
      if (!data || !['clarify', 'answered'].includes(data.status) || typeof data.answer !== 'string' || !data.answer || data.answer.length > 6000) {
        answer = { status: 'error', data: null, error: 'The map returned an incomplete reply. Your filters are unchanged. Retry your question.' }; notify(); return;
      }
      answer = { status: data.status === 'clarify' ? 'clarify' : 'answered', data: data, error: '' };
      var action = data.action || { type: 'none' };
      if (action.type === 'crop_filter' || action.type === 'highlight' || action.type === 'priority') {
        var view = action.type === 'highlight' ? (action.crop_view || {}) : action;
        if (hooks && hooks.applyCropView) {
          applyingView = true;
          try { hooks.applyCropView({ year: view.year, season: view.season, crop: view.crop || null }); }
          finally { applyingView = false; }
        }
      }
      if (action.type === 'highlight' && action.match) {
        notify();
        return loadLayer({ source: 'question', url: options.matchUrl, params: action.match });
      }
      if (action.type === 'priority') {
        notify();
        return loadLayer({ source: 'priority', url: options.priorityUrl, params: { year: action.year, season: action.season } });
      }
      if (highlights.state.source === 'question' || action.type === 'crop_filter') resetLayer();
      notify();
    }

    function contextChanged() {
      if (applyingView) return;
      cancelQuestion();
      resetLayer();
      lastQuestion = '';
      answer = { status: 'idle', data: null, error: '' };
      notify();
    }

    function plotsChanged() {
      if (!lastLayer) return;
      if (reloadTimer) clearTimeout(reloadTimer);
      reloadTimer = setTimeout(function () { reloadTimer = null; if (lastLayer) loadLayer(lastLayer); }, 400);
    }

    function connect(nextHooks) {
      hooks = nextHooks || null;
      notify();
      return highlights;
    }

    function setOnlyMatches(on) { highlights.state.onlyMatches = !!on; notify(); }
    function retry() { if (lastLayer) return loadLayer(lastLayer); return Promise.resolve(); }
    function retryQuestion() { return lastQuestion ? ask(lastQuestion) : Promise.resolve(); }

    return {
      ask: ask, setPriority: setPriority, setOverlap: setOverlap, compareSeasons: compareSeasons,
      setIncludeUnchanged: setIncludeUnchanged, clear: clear, retry: retry, plotsChanged: plotsChanged,
      connect: connect, retryQuestion: retryQuestion, contextChanged: contextChanged,
      setOnlyMatches: setOnlyMatches, highlights: highlights, get answer() { return answer; }
    };
  }

  /** DOM wiring for the partial in farmers/partials/map-ask.blade.php. */
  function mount(doc, config) {
    var form = doc.getElementById('mapAskForm');
    if (!form || !config || !config.askUrl) return null;
    var input = doc.getElementById('mapAskInput');
    var submit = doc.getElementById('mapAskSubmit');
    var answerEl = doc.getElementById('mapAskAnswer');
    var layerStatus = doc.getElementById('mapHighlightStatus');
    var legend = doc.getElementById('mapHighlightLegend');
    var priority = doc.getElementById('mapPriorityToggle');
    var overlap = doc.getElementById('mapOverlapToggle');
    var only = doc.getElementById('mapHighlightOnly');
    var clearBtn = doc.getElementById('mapHighlightClear');
    var retryBtn = doc.getElementById('mapHighlightRetry');
    var questionRetry = doc.getElementById('mapAskRetry');
    var stopBtn = doc.getElementById('mapAskStop');
    var contextEl = doc.getElementById('mapAskContext');
    var draftStatus = doc.getElementById('mapAskDraftStatus');
    var diffFromYear = doc.getElementById('mapDiffFromYear');
    var diffFromSeason = doc.getElementById('mapDiffFromSeason');
    var diffToYear = doc.getElementById('mapDiffToYear');
    var diffToSeason = doc.getElementById('mapDiffToSeason');
    var diffApply = doc.getElementById('mapDiffApply');
    var diffIncludeUnchanged = doc.getElementById('mapDiffIncludeUnchanged');
    var diffUserEdited = false;

    var controller = create({
      fetch: config.fetch, askUrl: config.askUrl, matchUrl: config.matchUrl, priorityUrl: config.priorityUrl,
      overlapUrl: config.overlapUrl, seasonDiffUrl: config.seasonDiffUrl, csrf: config.csrf,
      onRender: function (view) { render(view); }
    });

    function stageQuestion(example) {
      if (!input || typeof example !== 'string' || !example || example.length > 200) return;
      if (input.value.trim() && input.value.trim() !== example) {
        if (draftStatus) draftStatus.textContent = 'Your draft is kept. Clear it to try: ' + example;
      } else {
        input.value = example;
        if (draftStatus) draftStatus.textContent = 'Example ready. Edit it if needed, then select Ask.';
      }
      input.focus();
    }

    function safeLink(value) {
      try {
        var base = new URL(doc.baseURI), url = new URL(value, base);
        return ['http:', 'https:'].includes(url.protocol) && url.origin === base.origin && !url.username && !url.password ? url.href : null;
      } catch (e) { return null; }
    }

    function render(view) {
      var a = view.answer, h = view.highlights.state;
      if (view.connected && view.period && !diffUserEdited && diffFromYear && diffFromSeason && diffToYear && diffToSeason) {
        diffToYear.value = String(view.period.year);
        diffToSeason.value = view.period.season;
        diffFromYear.value = String(Math.max(1990, view.period.year - 1));
        diffFromSeason.value = view.period.season;
      }
      if (submit) { submit.disabled = a.status === 'loading'; submit.textContent = a.status === 'loading' ? 'Checking…' : 'Ask'; }
      if (questionRetry) questionRetry.hidden = a.status !== 'error';
      if (stopBtn) stopBtn.hidden = a.status !== 'loading' && h.status !== 'loading';
      if (contextEl) contextEl.textContent = view.connected && view.period
        ? 'Applied crop period: ' + view.period.year + ' ' + seasonLabel(view.period.season) + '. Type another year or season to change it. Scope follows the map’s LGU filters.'
        : 'Scope follows the map’s LGU filters. The applied crop period appears when the map loads.';
      if (answerEl) {
        answerEl.setAttribute('aria-busy', a.status === 'loading' ? 'true' : 'false');
        answerEl.hidden = a.status === 'idle';
        answerEl.className = 'map-ask-answer' + (a.status === 'error' ? ' is-error' : a.status === 'clarify' ? ' is-clarify' : '');
        answerEl.replaceChildren();
        if (a.status === 'loading') answerEl.append(doc.createTextNode('Reading saved records…'));
        else if (a.status === 'error') answerEl.append(doc.createTextNode(a.error));
        else if (a.data) {
          var lead = doc.createElement('strong'); lead.textContent = a.data.answer || ''; answerEl.append(lead);
          var understood = interpretationLabel(a.data.interpretation);
          if (understood) { var interpretation = doc.createElement('small'); interpretation.textContent = understood; answerEl.append(interpretation); }
          (a.data.notes || []).forEach(function (note) { var p = doc.createElement('small'); p.textContent = note; answerEl.append(p); });
          if (a.status === 'clarify' && Array.isArray(a.data.examples)) {
            var list = doc.createElement('div'); list.className = 'map-ask-examples';
            var label = doc.createElement('small'); label.textContent = 'Try one of these:'; list.append(label);
            a.data.examples.forEach(function (example) {
              var b = doc.createElement('button'); b.type = 'button'; b.className = 'btn btn-soft btn-sm'; b.textContent = example;
              b.addEventListener('click', function () { stageQuestion(example); });
              list.append(b);
            });
            answerEl.append(list);
          }
          (a.data.links || []).forEach(function (link) {
            var href = safeLink(link.url);
            if (!href) return;
            var l = doc.createElement('a'); l.className = 'map-ask-link'; l.href = href; l.textContent = link.label; answerEl.append(l);
          });
          if (!view.connected && a.data.action && a.data.action.type !== 'none') {
            var wait = doc.createElement('small'); wait.textContent = 'Open the parcel map to see the highlighted parcels.'; answerEl.append(wait);
          }
        }
      }
      if (priority) { priority.checked = h.source === 'priority' && h.status !== 'off'; priority.disabled = !view.connected; }
      if (overlap) { overlap.checked = h.source === 'overlap' && h.status !== 'off'; overlap.disabled = !view.connected || !config.overlapUrl; }
      if (diffApply) { diffApply.disabled = !view.connected || !config.seasonDiffUrl || (h.source === 'season_diff' && h.status === 'loading'); }
      if (diffIncludeUnchanged) {
        diffIncludeUnchanged.checked = !!(h.meta && h.meta.includeUnchanged);
        diffIncludeUnchanged.disabled = h.source !== 'season_diff' || h.status !== 'ready';
      }
      if (only) { only.checked = h.onlyMatches; only.disabled = h.status !== 'ready'; }
      if (clearBtn) clearBtn.hidden = h.status === 'off';
      if (retryBtn) retryBtn.hidden = h.status !== 'error';
      if (layerStatus) {
        layerStatus.textContent = h.status === 'off'
          ? (view.connected ? 'No highlight. Ask a question, check overlaps, compare seasons or turn on field-visit priority.' : 'Highlights become available when the parcel map loads.')
          : summary(h);
        layerStatus.className = 'map-highlight-status' + (h.status === 'error' ? ' is-error' : '');
      }
      if (legend) {
        legend.replaceChildren();
        legend.hidden = h.status === 'off';
        var rows;
        if (h.source === 'priority') {
          rows = [[COLORS.high, 'Visit first: overdue visit or 2+ reasons'], [COLORS.check, 'Check: one reason']];
        } else if (h.source === 'overlap') {
          rows = [[COLORS.overlapOther, 'Overlaps another farmer (' + (h.counts.other_farmer || 0) + ')'], [COLORS.overlapSame, 'Same-farmer overlap (' + (h.counts.same_farmer || 0) + ')']];
        } else if (h.source === 'season_diff') {
          rows = [
            [COLORS.diffSwitched, 'Crop changed (' + (h.counts.switched || 0) + ')'],
            [COLORS.diffNew, 'Newly recorded (' + (h.counts.newly_recorded || 0) + ')'],
            [COLORS.diffMissing, 'Not recorded in target (' + (h.counts.no_longer_recorded || 0) + ')'],
            [COLORS.diffUnchanged, 'Same saved crop (' + (h.counts.unchanged || 0) + ')']
          ];
        } else {
          rows = [[COLORS.question, 'Matches your question']];
        }
        rows.forEach(function (row) {
          var item = doc.createElement('span'), swatch = doc.createElement('i');
          swatch.style.borderColor = row[0]; item.append(swatch, doc.createTextNode(row[1])); legend.append(item);
        });
        if (h.source === 'priority' && h.status === 'ready') {
          Object.keys(REASONS).forEach(function (key) {
            var chip = doc.createElement('span'); chip.className = 'parcel-flag-chip is-' + key.replace(/_/g, '-');
            chip.textContent = REASONS[key] + ' (' + (h.counts[key] || 0) + ')'; legend.append(chip);
          });
          var note = doc.createElement('small'); note.textContent = 'Visit-planning aid from saved records only. It does not diagnose crop health.';
          legend.append(note);
          priorityDetails(h).forEach(function (text) { var detail = doc.createElement('small'); detail.textContent = text; legend.append(detail); });
        } else if (h.source === 'overlap' && h.status === 'ready') {
          overlapDetails(h).forEach(function (text) { var detail = doc.createElement('small'); detail.textContent = text; legend.append(detail); });
        } else if (h.source === 'season_diff' && h.status === 'ready') {
          seasonDiffDetails(h).forEach(function (text) { var detail = doc.createElement('small'); detail.textContent = text; legend.append(detail); });
        }
      }
    }

    form.addEventListener('submit', function (event) { event.preventDefault(); if (controller.answer.status !== 'loading') controller.ask(input ? input.value : ''); });
    doc.querySelectorAll('[data-map-ask-example]').forEach(function (button) {
      button.addEventListener('click', function () { stageQuestion(button.getAttribute('data-map-ask-example')); });
    });
    if (input) input.addEventListener('input', function () { if (draftStatus) draftStatus.textContent = ''; });
    if (priority) priority.addEventListener('change', function () { controller.setPriority(priority.checked); });
    if (overlap) overlap.addEventListener('change', function () { controller.setOverlap(overlap.checked); });
    [diffFromYear, diffFromSeason, diffToYear, diffToSeason].forEach(function (el) {
      if (el) el.addEventListener('change', function () { diffUserEdited = true; });
    });
    if (diffApply) diffApply.addEventListener('click', function () {
      controller.compareSeasons({
        fromYear: diffFromYear ? Number(diffFromYear.value) : null,
        fromSeason: diffFromSeason ? diffFromSeason.value : '',
        toYear: diffToYear ? Number(diffToYear.value) : null,
        toSeason: diffToSeason ? diffToSeason.value : '',
        includeUnchanged: !!(diffIncludeUnchanged && diffIncludeUnchanged.checked)
      });
    });
    if (diffIncludeUnchanged) diffIncludeUnchanged.addEventListener('change', function () {
      controller.setIncludeUnchanged(diffIncludeUnchanged.checked);
    });
    if (only) only.addEventListener('change', function () { controller.setOnlyMatches(only.checked); });
    if (clearBtn) clearBtn.addEventListener('click', function () { controller.clear(); });
    if (retryBtn) retryBtn.addEventListener('click', function () { controller.retry(); });
    if (questionRetry) questionRetry.addEventListener('click', function () { controller.retryQuestion(); });
    if (stopBtn) stopBtn.addEventListener('click', function () { controller.clear(); if (input) input.focus(); });
    if (doc.defaultView) doc.defaultView.addEventListener('pagehide', function () { controller.contextChanged(); });
    render({ highlights: controller.highlights, answer: controller.answer, connected: false });
    return controller;
  }

  return {
    BATCH: BATCH, COLORS: COLORS, REASONS: REASONS, DIFF_STATUSES: DIFF_STATUSES,
    batches: batches, createHighlights: createHighlights, chipsHtml: chipsHtml, questionChip: questionChip,
    overlapChipsHtml: overlapChipsHtml, seasonDiffChipsHtml: seasonDiffChipsHtml, entryChipsHtml: entryChipsHtml,
    summary: summary, priorityDetails: priorityDetails, overlapDetails: overlapDetails, seasonDiffDetails: seasonDiffDetails,
    interpretationLabel: interpretationLabel, errorMessage: errorMessage, create: create, mount: mount
  };
});

if (typeof window !== 'undefined' && typeof document !== 'undefined') {
  document.addEventListener('DOMContentLoaded', function () {
    var config = window.__parcelMapAssistant || null;
    if (!config || !window.ParcelMapAssistant) return;
    window.__parcelMapAssistantController = window.ParcelMapAssistant.mount(document, {
      askUrl: config.askUrl, matchUrl: config.matchUrl, priorityUrl: config.priorityUrl,
      overlapUrl: config.overlapUrl, seasonDiffUrl: config.seasonDiffUrl,
      csrf: window.__csrfToken || '', fetch: window.fetch.bind(window)
    });
  });
}
