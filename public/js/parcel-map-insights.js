(function (root, factory) {
  'use strict';
  var api = factory();
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  else {
    root.ParcelMapInsights = api;
    var start = function () {
      root.__parcelMapInsightsController = api.mount(root.document, root.__parcelMapInsights, root);
    };
    if (root.document.readyState === 'loading') root.document.addEventListener('DOMContentLoaded', start);
    else start();
  }
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';
  var DELIVERY = { ai: 'Generated now', cache: 'Saved answer reused · no new AI usage', guide: 'Reviewed guidance · AI answer unavailable' };
  var STATUS = { available: 'Available', attention: 'Needs attention', limited: 'Limited evidence', unavailable: 'Unavailable' };
  var PURPOSES = { crop_care: 'General crop-care checks', field_visit: 'Field-visit checklist', explain_signals: 'Explain satellite and rainfall signals' };
  var DISCLOSURE = 'Optional AI request. Sends only crop, season, growth stage, field condition, water supply, satellite trend and municipality-level rainfall categories. No names, IDs, places, coordinates or notes leave AgriLGU.';
  function text(value, limit) { return typeof value === 'string' && value.length <= limit && !/[\u0000-\u0008\u000b\u000c\u000e-\u001f]/.test(value); }
  function boundedPayload(data, bytes) {
    try { return new TextEncoder().encode(JSON.stringify(data)).byteLength <= (bytes || 32768); } catch (_) { return false; }
  }
  function safeUrl(value, origin) {
    if (!text(value, 2000)) return null;
    try {
      var url = new URL(value, origin);
      return /^https?:$/.test(url.protocol) && url.origin === new URL(origin).origin && !url.username && !url.password ? url.href : null;
    } catch (_) { return null; }
  }
  function endpoint(template, id, origin) {
    return typeof template === 'string' && /^[1-9]\d{0,15}$/.test(String(id)) ? safeUrl(template.replace('__ID__', String(id)), origin) : null;
  }
  function errorMessage(status, retryAfter, advice) {
    if (status === 401 || status === 419) return 'Your session expired. Reload the page and sign in again.';
    if (status === 403 || status === 404) return 'This parcel is unavailable in your account’s area. Close this panel and choose another parcel.';
    if (status === 422) return advice ? 'The crop or reporting period needs review. Reload the parcel summary before asking again.' : 'Choose a valid crop year and season, then reopen this parcel.';
    if (status === 429) {
      var seconds = Number(retryAfter);
      return (advice ? 'AI advice is temporarily limited.' : 'Parcel checks are temporarily limited.')
        + (Number.isInteger(seconds) && seconds > 0 && seconds <= 86400 ? ' Try again in ' + seconds + ' seconds.' : ' Try again later.');
    }
    if (status === 503 && advice) return 'AI advice is unavailable. You can still use the saved evidence and full parcel guidance.';
    return advice ? 'AI advice could not load. Your records are unchanged. Try again shortly.' : 'The parcel summary could not load. Check your connection and retry, or open full parcel guidance.';
  }
  function validEvidence(data) {
    return !!data && text(data.headline, 400) && text(data.context, 500) && text(data.limits, 2500)
      && data.next_step && ['title', 'text', 'source'].every(function (key) { return text(data.next_step[key], 2000); })
      && Array.isArray(data.items) && data.items.length > 0 && data.items.length <= 8
      && data.items.every(function (item) { return item && Object.prototype.hasOwnProperty.call(STATUS, item.status) && text(item.title, 200) && text(item.text, 6000)
        && text(item.scope, 400) && Array.isArray(item.lines) && item.lines.length <= 30 && item.lines.every(function (line) { return text(line, 6000); }); });
  }
  function validBriefing(data, selection) {
    return validEvidence(data) && boundedPayload(data)
      && data.period && Number(data.period.year) === selection.year && data.period.season === selection.season
      && data.advice && typeof data.advice.available === 'boolean';
  }
  function validComparison(data, selection) {
    return !!data && boundedPayload(data, 65536) && text(data.summary, 2500) && text(data.limits, 2500)
      && data.period && Number(data.period.year) === selection.year && data.period.season === selection.season
      && Array.isArray(data.parcels) && data.parcels.length === 2 && data.parcels.every(function (parcel, index) {
        return validEvidence(parcel) && parcel.label === (index === 0 ? 'Parcel A' : 'Parcel B') && text(parcel.name, 255);
      });
  }
  function validAdvice(data, purpose) {
    return !!data && data.purpose === purpose && text(data.answer, 6000) && data.answer.trim() !== '' && Object.prototype.hasOwnProperty.call(DELIVERY, data.delivery)
      && Array.isArray(data.sources) && data.sources.length > 0 && data.sources.length <= 3 && data.sources.every(function (source) { return source && text(source.title, 300); });
  }
  function create(options) {
    function emptyState() { return { open: false, status: 'idle', selection: null, data: null, error: '', purpose: 'crop_care',
      ai: { status: 'idle', data: null, error: '' }, comparison: { status: 'idle', plotId: '', data: null, error: '' } }; }
    var state = emptyState();
    var epoch = 0, pending = null, aiRevision = 0, aiPending = null, compareRevision = 0, comparePending = null;
    function notify() { if (options.onChange) options.onChange(state); }
    function cancelAi() { aiRevision++; if (aiPending) aiPending.abort(); aiPending = null; }
    function cancelComparison() { compareRevision++; if (comparePending) comparePending.abort(); comparePending = null; }
    function cancel() { epoch++; if (pending) pending.abort(); pending = null; cancelAi(); cancelComparison(); }
    function invalidate() {
      cancel(); state = emptyState(); notify();
    }
    function select(raw) {
      if (!raw || !/^[1-9]\d{0,15}$/.test(String(raw.plotId)) || !Number.isInteger(Number(raw.year)) || Number(raw.year) < 1990
        || Number(raw.year) > 2200 || !['dry', 'wet'].includes(raw.season)) return null;
      var seen = new Set([String(raw.plotId)]), compareOptions = [];
      if (Array.isArray(raw.compareOptions)) {
        for (var option of raw.compareOptions) {
          var id = option && String(option.plotId);
          if (!/^[1-9]\d{0,15}$/.test(id) || seen.has(id)) continue;
          seen.add(id); compareOptions.push({plotId: id, label: text(option.label, 160) && option.label.trim() ? option.label : 'Parcel ' + id});
          if (compareOptions.length > 100) break;
        }
      }
      return { plotId: String(raw.plotId), farmerId: raw.farmerId == null ? null : String(raw.farmerId), year: Number(raw.year), season: raw.season,
        label: text(raw.label, 160) && raw.label.trim() !== '' ? raw.label : 'Selected parcel',
        compareOptions: compareOptions.slice(0, 100), comparisonTruncated: !!raw.comparisonTruncated || compareOptions.length > 100 };
    }
    async function open(raw) {
      var selection = select(raw), base = selection && endpoint(options.briefingUrl, selection.plotId, options.origin);
      if (!selection || !base) return false;
      cancel(); var current = epoch;
      pending = typeof AbortController !== 'undefined' ? new AbortController() : null;
      state = Object.assign(emptyState(), { open: true, status: 'loading', selection: selection }); notify();
      try {
        var url = new URL(base); url.searchParams.set('year', selection.year); url.searchParams.set('season', selection.season);
        var response = await options.fetch(url.href, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: pending ? pending.signal : undefined });
        var data = await response.json().catch(function () { return null; });
        if (current !== epoch) return true;
        if (!response.ok || response.redirected) throw new Error(errorMessage(response.redirected ? 401 : response.status, response.headers?.get('Retry-After'), false));
        if (!validBriefing(data, selection)) throw new Error('The parcel summary was incomplete or for a different period. Retry before using its information.');
        state.status = 'ready'; state.data = data; notify();
      } catch (error) {
        if (current !== epoch) return true;
        state.status = 'error'; state.data = null; state.error = error && error.name !== 'AbortError' && error.message ? error.message : errorMessage(0, null, false); notify();
      }
      return true;
    }
    function setPurpose(purpose) {
      if (!Object.prototype.hasOwnProperty.call(PURPOSES, purpose) || purpose === state.purpose) return false;
      cancelAi(); state.purpose = purpose; state.ai = { status: 'idle', data: null, error: '' }; notify(); return true;
    }
    async function ask() {
      if (!state.open || state.status !== 'ready' || !state.data.advice.available || state.ai.status === 'loading') return;
      var expected = endpoint(options.adviceUrl, state.selection.plotId, options.origin);
      if (!expected || safeUrl(state.data.advice.url, options.origin) !== expected) {
        state.ai = { status: 'error', data: null, error: 'The AI advice link could not be verified. Reopen the parcel summary.' }; notify(); return;
      }
      cancelAi(); var current = aiRevision, context = epoch, purpose = state.purpose;
      aiPending = typeof AbortController !== 'undefined' ? new AbortController() : null;
      state.ai = { status: 'loading', data: null, error: '' }; notify();
      try {
        var response = await options.fetch(expected, { method: 'POST', credentials: 'same-origin', signal: aiPending ? aiPending.signal : undefined,
          headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': options.csrf || '' },
          body: JSON.stringify({ year: state.selection.year, season: state.selection.season, purpose: purpose }) });
        var data = await response.json().catch(function () { return null; });
        if (current !== aiRevision || context !== epoch) return;
        if (!response.ok || response.redirected) throw new Error(errorMessage(response.redirected ? 401 : response.status, response.headers?.get('Retry-After'), true));
        if (!validAdvice(data, purpose)) throw new Error('AI advice did not include a matching task, usable answer and reviewed sources. Reopen the full parcel guidance.');
        state.ai = { status: 'ready', data: data, error: '' }; notify();
      } catch (error) {
        if (current !== aiRevision || context !== epoch) return;
        state.ai = { status: 'error', data: null, error: error && error.name !== 'AbortError' && error.message ? error.message : errorMessage(0, null, true) }; notify();
      }
    }
    function setComparison(plotId) {
      plotId = String(plotId || '');
      if (plotId && !state.selection?.compareOptions.some(function (option) { return option.plotId === plotId; })) return false;
      if (plotId === state.comparison.plotId) return false;
      cancelComparison(); state.comparison = { status: 'idle', plotId: plotId, data: null, error: '' }; notify(); return true;
    }
    async function compare() {
      var plotId = state.comparison.plotId;
      if (!state.open || state.status !== 'ready' || state.comparison.status === 'loading' || !plotId) return;
      var base = endpoint(options.comparisonUrl, state.selection.plotId, options.origin);
      if (!base || !state.selection.compareOptions.some(function (option) { return option.plotId === plotId; })) return;
      cancelComparison(); var current = compareRevision, context = epoch, selection = state.selection;
      comparePending = typeof AbortController !== 'undefined' ? new AbortController() : null;
      state.comparison = { status: 'loading', plotId: plotId, data: null, error: '' }; notify();
      try {
        var url = new URL(base); url.searchParams.set('compare_plot_id', plotId); url.searchParams.set('year', selection.year); url.searchParams.set('season', selection.season);
        var response = await options.fetch(url.href, { credentials: 'same-origin', headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, signal: comparePending ? comparePending.signal : undefined });
        var data = await response.json().catch(function () { return null; });
        if (current !== compareRevision || context !== epoch) return;
        if (!response.ok || response.redirected) throw new Error(response.status === 422 ? 'Choose a different parcel in the same LGU and a valid crop period.'
          : errorMessage(response.redirected ? 401 : response.status, response.headers?.get('Retry-After'), false));
        if (!validComparison(data, selection)) throw new Error('The comparison was incomplete or for a different period. Retry before using its information.');
        state.comparison = { status: 'ready', plotId: plotId, data: data, error: '' }; notify();
      } catch (error) {
        if (current !== compareRevision || context !== epoch) return;
        state.comparison = { status: 'error', plotId: plotId, data: null, error: error?.message || 'The comparison could not load. Your records are unchanged.' }; notify();
      }
    }
    return { open: open, ask: ask, retry: function () { return state.selection ? open(state.selection) : Promise.resolve(false); },
      setPurpose: setPurpose, setComparison: setComparison, compare: compare, invalidate: invalidate, get state() { return state; } };
  }
  function node(doc, tag, value, className) {
    var el = doc.createElement(tag); if (value != null) el.textContent = value; if (className) el.className = className; return el;
  }
  function renderBriefing(doc, container, data, origin) {
    var heading = node(doc, 'h3', data.headline), context = node(doc, 'p', data.context, 'map-insights-context');
    var next = node(doc, 'section', null, 'map-insights-next');
    next.append(node(doc, 'h4', 'Suggested next step'), node(doc, 'strong', data.next_step.title), node(doc, 'p', data.next_step.text), node(doc, 'small', 'From: ' + data.next_step.source));
    var list = node(doc, 'ul', null, 'map-insights-evidence');
    data.items.forEach(function (item) {
      var li = node(doc, 'li'); li.dataset.status = item.status;
      var top = node(doc, 'div', null, 'map-insights-evidence-head');
      top.append(node(doc, 'h4', item.title), node(doc, 'span', STATUS[item.status], 'map-insights-badge'));
      li.append(top, node(doc, 'p', item.text));
      if (item.lines.length) { var lines = node(doc, 'ul'); item.lines.forEach(function (line) { lines.append(node(doc, 'li', line)); }); li.append(lines); }
      li.append(node(doc, 'small', item.scope)); list.append(li);
    });
    var checked = text(data.checked_at, 60) && Number.isFinite(Date.parse(data.checked_at))
      ? 'Read from saved evidence at ' + new Date(data.checked_at).toLocaleString() + '. Source observation dates are shown above.' : 'Source observation dates are shown above.';
    var links = node(doc, 'nav', null, 'map-insights-links'); links.setAttribute('aria-label', 'Parcel evidence pages');
    (Array.isArray(data.links) ? data.links : []).slice(0, 4).forEach(function (link) {
      var url = link && safeUrl(link.url, origin);
      if (url && text(link.label, 180)) { var a = node(doc, 'a', link.label); a.href = url; links.append(a); }
    });
    container.replaceChildren(node(doc, 'p', 'Saved evidence · composed locally, no AI used', 'map-insights-label'), heading, context, next, list,
      node(doc, 'p', checked, 'map-insights-note'), node(doc, 'p', data.limits, 'map-insights-note'), links);
  }
  function renderAdvice(doc, container, data) {
    var children = [node(doc, 'p', DELIVERY[data.delivery], 'map-insights-label')];
    var paragraph = [], list = null;
    function flushParagraph() { if (paragraph.length) children.push(node(doc, 'p', paragraph.join('\n'), 'map-insights-advice-text')); paragraph = []; }
    function flushList() { if (list) children.push(list); list = null; }
    data.answer.replace(/\r\n?/g, '\n').split('\n').forEach(function (line) {
      var numbered = /^\s*\d+[.)]\s+(.+)$/.exec(line);
      if (numbered) { flushParagraph(); if (!list) list = node(doc, 'ol'); list.append(node(doc, 'li', numbered[1])); }
      else if (!line.trim()) { flushParagraph(); flushList(); }
      else { flushList(); paragraph.push(line); }
    });
    flushParagraph(); flushList();
    children.push(node(doc, 'p', 'Reviewed sources: ' + data.sources.map(function (source) { return source.title; }).join('; '), 'map-insights-note'));
    container.replaceChildren.apply(container, children);
  }
  function renderComparison(doc, container, data, origin) {
    var grid = node(doc, 'div', null, 'map-insights-compare-grid');
    data.parcels.forEach(function (parcel) {
      var card = node(doc, 'section', null, 'map-insights-compare-card');
      card.append(node(doc, 'h4', parcel.label + ' · ' + parcel.name));
      var evidence = node(doc, 'div');
      renderBriefing(doc, evidence, Object.assign({}, parcel, {checked_at: data.checked_at}), origin);
      card.append(evidence); grid.append(card);
    });
    container.replaceChildren(node(doc, 'p', data.summary, 'map-insights-context'), node(doc, 'p', data.limits, 'map-insights-note'), grid);
  }
  function mount(doc, config, win) {
    var dialog = doc.getElementById('parcelMapInsights');
    if (!dialog || !config?.briefingUrl || typeof dialog.showModal !== 'function') return null;
    var content = doc.getElementById('parcelMapInsightsContent'), status = doc.getElementById('parcelMapInsightsStatus');
    var title = doc.getElementById('parcelMapInsightsTitle'), close = doc.getElementById('parcelMapInsightsClose');
    var retry = doc.getElementById('parcelMapInsightsRetry'), ai = doc.getElementById('parcelMapInsightsAi');
    var ask = doc.getElementById('parcelMapInsightsAsk'), result = doc.getElementById('parcelMapInsightsResult');
    var unavailable = doc.getElementById('parcelMapInsightsUnavailable'), fallback = doc.getElementById('parcelMapInsightsFallback');
    var purpose = doc.getElementById('parcelMapInsightsTask'), purposeHelp = doc.getElementById('parcelMapInsightsTaskHelp');
    var aiContext = doc.getElementById('parcelMapInsightsAiContext');
    var comparison = doc.getElementById('parcelMapInsightsCompare'), compareSelect = doc.getElementById('parcelMapInsightsCompareSelect');
    var compareHelp = doc.getElementById('parcelMapInsightsCompareHelp'), compareButton = doc.getElementById('parcelMapInsightsCompareButton');
    var compareStatus = doc.getElementById('parcelMapInsightsCompareStatus'), compareResult = doc.getElementById('parcelMapInsightsCompareResult');
    var opener = null, renderedSelection = null;
    var controller = create({ fetch: win.fetch.bind(win), origin: win.location.origin, briefingUrl: config.briefingUrl, adviceUrl: config.adviceUrl,
      comparisonUrl: config.comparisonUrl, csrf: doc.querySelector('meta[name="csrf-token"]')?.content || '', onChange: render });
    function render(state) {
      if (!state.open) {
        content.replaceChildren(); result.replaceChildren(); status.textContent = ''; title.textContent = 'Explain this parcel';
        unavailable.textContent = ''; ai.hidden = true; fallback.hidden = true; fallback.removeAttribute('href');
        comparison.hidden = true; comparison.open = false; compareResult.replaceChildren(); compareStatus.textContent = '';
        compareSelect.replaceChildren(); compareSelect.value = ''; compareHelp.textContent = '';
        aiContext.textContent = ''; purposeHelp.textContent = ''; purpose.value = 'crop_care'; renderedSelection = null;
        if (dialog.open) dialog.close(); return;
      }
      if (!dialog.open) dialog.showModal();
      title.textContent = 'Explain ' + state.selection.label;
      content.setAttribute('aria-busy', state.status === 'loading' ? 'true' : 'false');
      status.textContent = state.status === 'loading' ? 'Reading saved parcel evidence…' : state.status === 'error' ? state.error : 'Saved parcel evidence loaded. AI advice is optional.';
      status.dataset.state = state.status; retry.hidden = state.status !== 'error';
      var url = endpoint(config.guidanceUrl, state.selection.plotId, win.location.origin);
      fallback.hidden = !url;
      if (url) fallback.href = url + '?year=' + state.selection.year + '&season=' + state.selection.season;
      if (state.status === 'ready') renderBriefing(doc, content, state.data, win.location.origin); else content.replaceChildren();
      ai.hidden = state.status !== 'ready';
      purpose.value = state.purpose;
      purpose.disabled = state.status !== 'ready' || !state.data.advice.available;
      purposeHelp.textContent = { crop_care: 'General crop-care checks based on the selected parcel’s categories.',
        field_visit: 'Generate a numbered checklist of what to inspect, ask and record during a field visit.',
        explain_signals: 'Explain what the saved greenness and rainfall categories can and cannot tell you.' }[state.purpose];
      aiContext.textContent = 'AI task: ' + PURPOSES[state.purpose] + ' · For ' + state.selection.label + ' only. Comparing another parcel does not change this AI request.';
      ask.hidden = state.status !== 'ready' || !state.data.advice.available;
      ask.disabled = state.ai.status === 'loading';
      ask.textContent = state.ai.status === 'loading' ? {crop_care: 'Preparing crop-care checks…', field_visit: 'Preparing field-visit checklist…', explain_signals: 'Explaining saved signals…'}[state.purpose]
        : state.ai.status !== 'idle' ? 'Retry or refresh this AI task' : {crop_care: 'Ask AI for suggested checks', field_visit: 'Generate field-visit checklist', explain_signals: 'Explain saved signals'}[state.purpose];
      unavailable.textContent = state.status === 'ready' && !state.data.advice.available
        ? (text(state.data.advice.reason, 1000) ? state.data.advice.reason : 'AI advice is unavailable. Use the saved evidence above.') : '';
      unavailable.hidden = !unavailable.textContent;
      result.hidden = state.ai.status === 'idle'; result.setAttribute('aria-busy', state.ai.status === 'loading' ? 'true' : 'false');
      if (state.ai.status === 'ready') renderAdvice(doc, result, state.ai.data);
      else result.replaceChildren(node(doc, 'p', state.ai.status === 'loading' ? 'Checking reviewed agriculture guidance…' : state.ai.error));
      comparison.hidden = state.status !== 'ready' || !config.comparisonUrl;
      if (renderedSelection !== state.selection) {
        renderedSelection = state.selection;
        var placeholder = node(doc, 'option', 'Choose another parcel'); placeholder.value = '';
        compareSelect.replaceChildren(placeholder);
        state.selection.compareOptions.forEach(function (item) { var option = node(doc, 'option', item.label); option.value = item.plotId; compareSelect.append(option); });
      }
      compareSelect.value = state.comparison.plotId;
      compareSelect.disabled = !state.selection.compareOptions.length;
      compareHelp.textContent = !state.selection.compareOptions.length ? 'No other loaded parcel is available for this farmer.'
        : (state.selection.comparisonTruncated ? 'Showing the first 100 other loaded parcels. ' : '') + 'Compare another loaded parcel belonging to this farmer. Saved evidence stays inside AgriLGU; this comparison uses no AI and does not rank parcels.';
      compareButton.disabled = !state.comparison.plotId || state.comparison.status === 'loading';
      compareButton.textContent = state.comparison.status === 'loading' ? 'Reading both parcels…' : state.comparison.status === 'error' ? 'Retry comparison' : 'Compare saved evidence';
      compareStatus.textContent = state.comparison.status === 'error' ? state.comparison.error : state.comparison.status === 'loading' ? 'Reading saved evidence for both parcels…'
        : state.comparison.status === 'ready' ? 'Comparison loaded. Each source keeps its own observation dates.' : '';
      compareStatus.dataset.state = state.comparison.status;
      compareResult.hidden = state.comparison.status !== 'ready'; compareResult.setAttribute('aria-busy', state.comparison.status === 'loading' ? 'true' : 'false');
      if (state.comparison.status === 'ready') renderComparison(doc, compareResult, state.comparison.data, win.location.origin); else compareResult.replaceChildren();
    }
    function end(restore) {
      var target = restore ? opener : null; opener = null; controller.invalidate();
      if (target?.isConnected && typeof target.focus === 'function') target.focus();
    }
    close.addEventListener('click', function () { end(true); });
    dialog.addEventListener('cancel', function (event) { event.preventDefault(); end(true); });
    dialog.addEventListener('close', function () { if (!dialog.open && controller.state.open) end(true); });
    retry.addEventListener('click', function () { controller.retry(); });
    ask.addEventListener('click', function () { controller.ask(); });
    purpose.addEventListener('change', function () { controller.setPurpose(purpose.value); });
    compareSelect.addEventListener('change', function () { controller.setComparison(compareSelect.value); });
    compareButton.addEventListener('click', function () { controller.compare(); });
    win.addEventListener('pagehide', function () { end(false); });
    doc.addEventListener('submit', function () { end(false); }, true);
    win.addEventListener('farmers:selection-changed', function (event) {
      var current = controller.state.selection;
      if (current && String(event.detail?.farmer?.id || '') !== String(current.farmerId || '')) end(false);
    });
    return { open: function (selection, trigger) {
      opener = trigger || doc.activeElement;
      controller.open(selection); if (controller.state.open) close.focus(); return controller.state.open;
    }, invalidate: function () { end(false); }, state: function () { return controller.state; } };
  }
  return { create: create, mount: mount, safeUrl: safeUrl, errorMessage: errorMessage, validBriefing: validBriefing,
    validComparison: validComparison, renderBriefing: renderBriefing, renderAdvice: renderAdvice, renderComparison: renderComparison, disclosure: DISCLOSURE };
});
