const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const assistant = require('../../public/js/parcel-map-assistant.js');

const reply = (body, status = 200) => ({ ok: status >= 200 && status < 300, status, json: async () => body });

test('batches de-duplicate ids, drop non-numeric values and never exceed 200', () => {
  const ids = Array.from({ length: 450 }, (_, i) => i + 1).concat(['1', 'x', null]);
  const groups = assistant.batches(ids);
  assert.deepEqual(groups.map(group => group.length), [200, 200, 50]);
  assert.ok(groups.flat().every(id => /^\d+$/.test(id)));
  assert.deepEqual(assistant.batches([], 200), []);
});

test('highlight styles separate question matches, priority levels and only-matches visibility', () => {
  const h = assistant.createHighlights();
  assert.equal(h.style(1), null);
  assert.equal(h.visible(1), true);
  h.state.source = 'priority'; h.state.status = 'ready';
  h.state.entries = new Map([['1', { level: 'high', reasons: [] }], ['2', { level: 'check', reasons: [] }]]);
  assert.equal(h.style(1).color, assistant.COLORS.high);
  assert.equal(h.style('2').color, assistant.COLORS.check);
  assert.equal(h.styleKey(3), '');
  h.state.onlyMatches = true;
  assert.equal(h.visible(3), false);
  assert.equal(h.visible(1), true);
  h.reset();
  assert.equal(h.visible(3), true);
  assert.equal(h.state.status, 'off');
});

test('reason chips escape text and ignore unknown reason keys', () => {
  const html = assistant.chipsHtml({ reasons: [{ key: 'visit_overdue', date: '2026-10-01' }, { key: '<script>', date: '<b>' }, { key: 'no_harvest', date: 'bad' }] });
  assert.match(html, /Planned visit overdue · 2026-10-01/);
  assert.match(html, /Crop recorded; no linked harvest<\/span>/);
  assert.doesNotMatch(html, /<script>|<b>/);
  assert.equal(assistant.chipsHtml(null), '');
});

test('a no-harvest answer applies the crop view and loads matches only for loaded parcels in 200-id batches', async () => {
  const calls = [];
  const ids = Array.from({ length: 401 }, (_, i) => i + 1);
  const fetch = async (url, init) => {
    calls.push({ url, init });
    if (init && init.method === 'POST') {
      return reply({ status: 'answered', answer: '3 corn parcels…', action: { type: 'highlight',
        match: { filter: 'no_harvest', crop: 'corn', year: 2026, season: 'wet', location: null }, crop_view: { year: 2026, season: 'wet', crop: 'corn' } } });
    }
    const query = new URL(url, 'http://local').searchParams;
    const batch = query.getAll('plot_ids[]');
    assert.ok(batch.length <= 200);
    assert.equal(query.get('filter'), 'no_harvest');
    assert.equal(query.has('location'), false, 'Empty filter values are not sent');
    return reply({ matches: batch.filter(id => Number(id) % 100 === 0).map(Number), checked: batch.length });
  };
  const views = [];
  let changes = 0;
  const controller = assistant.create({ fetch, askUrl: '/ask', matchUrl: '/matches?region_id=1', priorityUrl: '/priority', csrf: 'token' });
  const highlights = controller.connect({ getPlotIds: () => ids, getPeriod: () => ({ year: 2025, season: 'dry' }),
    applyCropView: view => views.push(view), onChange: () => changes++ });
  await controller.ask('corn parcels with no harvest this wet season');
  const post = calls[0];
  assert.equal(post.init.headers['X-CSRF-TOKEN'], 'token');
  assert.deepEqual(JSON.parse(post.init.body), { question: 'corn parcels with no harvest this wet season', year: 2025, season: 'dry' });
  assert.deepEqual(views, [{ year: 2026, season: 'wet', crop: 'corn' }]);
  assert.equal(calls.length, 4, 'One question plus three bounded batches');
  assert.ok(calls[1].url.startsWith('/matches?region_id=1&'), 'Workspace filters in the URL are preserved');
  assert.equal(highlights.state.status, 'ready');
  assert.equal(highlights.state.checked, 401);
  assert.deepEqual([...highlights.state.entries.keys()], ['100', '200', '300', '400']);
  assert.match(assistant.summary(highlights.state), /4 of 401 loaded parcels match/);
  assert.ok(changes > 1);
});

test('clarifications and failures never leave a stale highlight and errors keep the map unchanged', async () => {
  let mode = 'priority';
  const fetch = async (url, init) => {
    if (init && init.method === 'POST') {
      return mode === 'clarify'
        ? reply({ status: 'clarify', answer: 'Ask about one crop at a time.', examples: ['parcels without a boundary'], action: { type: 'none' } })
        : mode === 'throttled' ? reply({ message: 'Map questions are temporarily limited.' }, 429) : reply({}, 419);
    }
    return reply({ checked: 2, flagged: [{ plot_id: 1, level: 'high', reasons: [{ key: 'visit_overdue', date: '2026-10-01' }] }],
      counts: { visit_overdue: 1, satellite_decline: 0, no_harvest: 0 } });
  };
  const controller = assistant.create({ fetch, askUrl: '/ask', matchUrl: '/m', priorityUrl: '/p' });
  const highlights = controller.connect({ getPlotIds: () => [1, 2], getPeriod: () => ({ year: 2026, season: 'wet' }) });
  await controller.setPriority(true);
  assert.equal(highlights.state.source, 'priority');
  assert.equal(highlights.entry(1).reasons[0].key, 'visit_overdue');
  assert.match(assistant.summary(highlights.state), /1 of 2 loaded parcels flagged for a visit · 2026 Wet season/);
  mode = 'clarify';
  await controller.ask('rice and corn parcels');
  assert.equal(controller.answer.status, 'clarify');
  assert.equal(highlights.state.source, 'priority', 'A clarification does not remove the priority layer');
  mode = 'throttled';
  await controller.ask('rice parcels');
  assert.match(controller.answer.error, /temporarily limited/);
  mode = 'session';
  await controller.ask('rice parcels');
  assert.match(controller.answer.error, /session ended/);
  await controller.setPriority(false);
  assert.equal(highlights.state.status, 'off');
});

test('a failed batch shows a retryable error instead of a partial highlight', async () => {
  let fail = true;
  const fetch = async () => fail ? reply({}, 500) : reply({ matches: [5], checked: 1 });
  const controller = assistant.create({ fetch, askUrl: '/ask', matchUrl: '/m', priorityUrl: '/p' });
  const highlights = controller.connect({ getPlotIds: () => [5] });
  await controller.setPriority(true, { year: 2026, season: 'dry' });
  assert.equal(highlights.state.status, 'error');
  assert.equal(highlights.state.entries.size, 0);
  assert.match(highlights.state.error, /unchanged/);
  fail = false;
  await controller.retry();
  assert.equal(highlights.state.status, 'ready');
});

test('the map renderer applies highlights to strokes only and the plotting script stays Blade-free', () => {
  const source = fs.readFileSync(path.join(__dirname, '../../public/js/farmers-maps.js'), 'utf8');
  const own = fs.readFileSync(path.join(__dirname, '../../public/js/parcel-map-assistant.js'), 'utf8');
  for (const text of [source, own]) assert.doesNotMatch(text, /\{\{|@json|@php/);
  assert.match(source, /parcelHighlights\.visible\(overlay\.plotId\)/);
  assert.match(source, /mark \? mark\.color : overlay\.style\.strokeStrong/);
  assert.doesNotMatch(own, /new\s+google\.|Marker3DElement|Polygon3D/, 'Highlights reuse existing overlays');
});

function deferred() {
  let resolve, reject;
  const promise = new Promise((yes, no) => { resolve = yes; reject = no; });
  return { promise, resolve, reject };
}

const cropReply = crop => reply({ status: 'answered', answer: 'Saved crop result', action: { type: 'crop_filter', crop, year: 2026, season: 'wet' } });

test('a newer question aborts an earlier request and late answers or failures cannot apply filters', async () => {
  for (const failure of [false, true]) {
    const old = deferred(), calls = [], views = [];
    const controller = assistant.create({ fetch: (url, init) => { calls.push(init); return calls.length === 1 ? old.promise : Promise.resolve(cropReply('rice')); }, askUrl: '/ask' });
    controller.connect({ getPlotIds: () => [], applyCropView: view => views.push(view) });
    const pending = controller.ask('corn parcels');
    await controller.ask('rice parcels');
    assert.equal(calls[0].signal.aborted, true);
    if (failure) old.reject(new Error('old failure'));
    else old.resolve(cropReply('corn'));
    await pending;
    assert.deepEqual(views.map(view => view.crop), ['rice']);
    assert.equal(controller.answer.status, 'answered');
    assert.equal(controller.answer.error, '');
  }
});

test('clear cancels a question even while its JSON is parsing and never starts a stale batch', async () => {
  const parsed = deferred(), calls = [], views = [];
  const controller = assistant.create({ fetch: async (url, init) => { calls.push(init); return { ok: true, status: 200, json: () => parsed.promise }; }, askUrl: '/ask', matchUrl: '/matches' });
  controller.connect({ getPlotIds: () => [1], applyCropView: view => views.push(view) });
  const pending = controller.ask('corn parcels with no harvest');
  await Promise.resolve();
  controller.clear();
  parsed.resolve({ status: 'answered', answer: 'stale', action: { type: 'highlight', crop_view: { crop: 'corn' }, match: { year: 2026, season: 'wet' } } });
  await pending;
  assert.equal(controller.answer.status, 'idle');
  assert.equal(controller.highlights.state.status, 'off');
  assert.deepEqual(views, []);
  assert.equal(calls.length, 1);
});

test('new questions invalidate older layer batches and period changes cancel pending questions', async () => {
  const layer = deferred(), question = deferred();
  let posts = 0;
  const controller = assistant.create({ askUrl: '/ask', priorityUrl: '/priority', fetch: (url, init) => {
    if (init.method === 'POST') { posts++; return question.promise; }
    return layer.promise;
  } });
  controller.connect({ getPlotIds: () => [1], getPeriod: () => ({ year: 2026, season: 'wet' }) });
  const loadingLayer = controller.setPriority(true);
  const loadingQuestion = controller.ask('rice parcels');
  layer.resolve(reply({ checked: 1, flagged: [{ plot_id: 1, level: 'high' }], counts: {} }));
  await loadingLayer;
  assert.equal(controller.highlights.state.entries.size, 0);
  controller.contextChanged();
  question.resolve(cropReply('rice'));
  await loadingQuestion;
  assert.equal(controller.answer.status, 'idle');
  assert.equal(controller.highlights.state.status, 'off');
  assert.equal(posts, 1);
});

test('applying the answer crop view does not cancel its own answer or following highlights', async () => {
  const controller = assistant.create({ askUrl: '/ask', matchUrl: '/matches', fetch: async (url, init) => init.method === 'POST'
    ? reply({ status: 'answered', answer: 'One match', action: { type: 'highlight', crop_view: { crop: 'corn', year: 2026, season: 'wet' }, match: { year: 2026, season: 'wet', filter: 'no_harvest', crop: 'corn' } } })
    : reply({ matches: [1], checked: 1 }) });
  controller.connect({ getPlotIds: () => [1], applyCropView: () => controller.contextChanged() });
  await controller.ask('corn parcels with no harvest');
  assert.equal(controller.answer.status, 'answered');
  assert.equal(controller.highlights.state.entries.size, 1);
  controller.contextChanged();
  assert.equal(controller.answer.status, 'idle');
  assert.equal(controller.highlights.state.status, 'off');
});

test('incomplete successful replies are errors and explicit Retry repeats only the current question', async () => {
  let calls = 0;
  const controller = assistant.create({ askUrl: '/ask', fetch: async () => ++calls === 1 ? reply({}) : cropReply('rice') });
  await controller.ask('rice parcels');
  assert.equal(controller.answer.status, 'error');
  assert.match(controller.answer.error, /incomplete reply/);
  await controller.retryQuestion();
  assert.equal(controller.answer.status, 'answered');
  assert.equal(calls, 2);
  controller.contextChanged();
  await controller.retryQuestion();
  assert.equal(calls, 2, 'Old-scope retries are discarded');
});

test('a field-visit question applies its requested period before showing priority evidence', async () => {
  let period = { year: 2026, season: 'dry' };
  const controller = assistant.create({ askUrl: '/ask', priorityUrl: '/priority', fetch: async (url, init) => init.method === 'POST'
    ? reply({ status: 'answered', answer: 'Showing 2025 visits', action: { type: 'priority', year: 2025, season: 'wet' } })
    : reply({ checked: 1, flagged: [], counts: {} }) });
  controller.connect({ getPlotIds: () => [1], getPeriod: () => period, applyCropView: view => { period = { year: view.year, season: view.season }; controller.contextChanged(); } });
  await controller.ask('parcels needing a field visit 2025 wet season');
  assert.deepEqual(period, { year: 2025, season: 'wet' });
  assert.deepEqual(controller.highlights.state.period, period);
  assert.equal(controller.answer.status, 'answered');
});

test('priority explanation distinguishes missing evidence from healthy fields and dates from current conditions', () => {
  const state = assistant.createHighlights().state;
  state.source = 'priority'; state.status = 'ready'; state.checked = 2; state.period = { year: 2026, season: 'wet' };
  assert.match(assistant.priorityDetails(state).join(' '), /does not confirm that crops are healthy/);
  assert.match(assistant.priorityDetails(state).join(' '), /does not prove crop failure or that the season has ended/);
  state.entries.set('1', { reasons: [{ key: 'visit_overdue', date: '2026-11-20' }, { key: 'satellite_decline', date: '2026-11-24' }, { key: 'unknown', date: '1900-01-01' }] });
  assert.match(assistant.priorityDetails(state).join(' '), /reason counts overlap/);
  assert.match(assistant.priorityDetails(state).join(' '), /2026-11-20 to 2026-11-24/);
  assert.doesNotMatch(assistant.priorityDetails(state).join(' '), /1900/);
  state.checked = 0;
  assert.match(assistant.summary(state), /No loaded parcels were checked/);
  assert.equal(assistant.interpretationLabel({ crop_label: 'Corn', year: 2026, season: 'wet', location: 'Sample Barangay' }), 'Understood: Corn · 2026 Wet season · Recorded location: Sample Barangay');
});

class Element {
  constructor(tag = 'div') { this.tagName = tag; this.listeners = {}; this.attributes = {}; this.children = []; this.value = ''; this.textContent = ''; this.hidden = false; this.style = {}; }
  append(...children) { this.children.push(...children); }
  replaceChildren(...children) { this.children = children; }
  addEventListener(name, fn) { (this.listeners[name] ||= []).push(fn); }
  setAttribute(name, value) { this.attributes[name] = value; }
  getAttribute(name) { return this.attributes[name] ?? null; }
  focus() { this.focused = true; }
  fire(name) { return Promise.all((this.listeners[name] || []).map(fn => fn({ preventDefault() {} }))); }
}

function dom(fetcher) {
  const ids = ['mapAskForm', 'mapAskInput', 'mapAskSubmit', 'mapAskAnswer', 'mapHighlightStatus', 'mapHighlightLegend', 'mapPriorityToggle', 'mapHighlightOnly', 'mapHighlightClear', 'mapHighlightRetry', 'mapAskRetry', 'mapAskStop', 'mapAskContext', 'mapAskDraftStatus'];
  const nodes = Object.fromEntries(ids.map(id => [id, new Element()]));
  const chips = ['rice parcels', 'parcels with no harvest'].map(text => { const b = new Element('button'); b.setAttribute('data-map-ask-example', text); return b; });
  const doc = { baseURI: 'https://example.test/farmers', defaultView: new Element('window'),
    getElementById: id => nodes[id], querySelectorAll: () => chips,
    createElement: tag => new Element(tag), createTextNode: text => Object.assign(new Element('#text'), { textContent: text }) };
  const controller = assistant.mount(doc, { fetch: fetcher, askUrl: '/ask', matchUrl: '/matches', priorityUrl: '/priority' });
  controller.connect({ getPlotIds: () => [1], getPeriod: () => ({ year: 2026, season: 'wet' }) });
  return { nodes, chips, controller, doc };
}

function descendants(node, tag) { return node.children.flatMap(child => [...(child.tagName === tag ? [child] : []), ...descendants(child, tag)]); }

test('native example buttons stage editable questions, preserve a draft and never send automatically', async () => {
  const calls = [];
  const ui = dom(async (url, init) => { calls.push(init); return cropReply('rice'); });
  await ui.chips[0].fire('click');
  assert.equal(ui.nodes.mapAskInput.value, 'rice parcels');
  assert.equal(ui.nodes.mapAskInput.focused, true);
  assert.match(ui.nodes.mapAskDraftStatus.textContent, /Edit it if needed/);
  await ui.chips[1].fire('click');
  assert.equal(ui.nodes.mapAskInput.value, 'rice parcels');
  assert.match(ui.nodes.mapAskDraftStatus.textContent, /Your draft is kept/);
  assert.equal(calls.length, 0);
  await ui.nodes.mapAskForm.fire('submit');
  await Promise.resolve();
  assert.equal(calls.length, 1);
  assert.equal(JSON.parse(calls[0].body).question, 'rice parcels');
  assert.match(ui.nodes.mapAskContext.textContent, /2026 Wet season/);
});

test('clarification examples also preserve drafts and returned links stay on the application origin', async () => {
  let calls = 0;
  const ui = dom(async () => { calls++; return reply({ status: 'clarify', answer: 'Choose one crop.', action: { type: 'none' }, examples: ['rice parcels'], links: [
    { label: 'Allowed', url: '/farmers?mapping=unmapped' }, { label: 'Outside', url: 'https://other.test/path' }, { label: 'Credentials', url: 'https://name:secret@example.test/' }, { label: 'Script', url: 'javascript:alert(1)' }
  ] }); });
  ui.nodes.mapAskInput.value = 'my existing draft';
  await ui.controller.ask('rice and corn parcels');
  const buttons = descendants(ui.nodes.mapAskAnswer, 'button');
  await buttons[0].fire('click');
  assert.equal(ui.nodes.mapAskInput.value, 'my existing draft');
  assert.equal(calls, 1);
  const links = descendants(ui.nodes.mapAskAnswer, 'a');
  assert.equal(links.length, 1);
  assert.equal(links[0].href, 'https://example.test/farmers?mapping=unmapped');
});

test('Stop and navigation clear pending responses, keep the draft and prevent duplicate form submission', async () => {
  const waiting = deferred(); let calls = 0;
  const ui = dom(() => { calls++; return waiting.promise; });
  ui.nodes.mapAskInput.value = 'rice parcels';
  await ui.nodes.mapAskForm.fire('submit');
  await ui.nodes.mapAskForm.fire('submit');
  assert.equal(calls, 1);
  assert.equal(ui.nodes.mapAskStop.hidden, false);
  await ui.nodes.mapAskStop.fire('click');
  assert.equal(ui.nodes.mapAskInput.value, 'rice parcels');
  assert.equal(ui.nodes.mapAskInput.focused, true);
  await ui.doc.defaultView.fire('pagehide');
  waiting.resolve(cropReply('rice'));
  await Promise.resolve(); await Promise.resolve();
  assert.equal(ui.controller.answer.status, 'idle');
});

test('an overlap that could not be sized shows no invented percentage or area', () => {
  const base = { overlap: true, other_farmer_count: 1, same_farmer_count: 0, total_overlap_ha: 0 };
  const unsized = assistant.overlapChipsHtml({ ...base, max_overlap_pct: null, unmeasured_count: 1 });
  assert.match(unsized, /size not measured/);
  assert.doesNotMatch(unsized, /%|ha\)/);
  assert.match(assistant.overlapChipsHtml({ ...base, total_overlap_ha: 0.45, max_overlap_pct: 48.2, unmeasured_count: 1 }), /48\.2% \(0\.45 ha\) · some sizes not measured/);
});

test('overlap audit highlights other-farmer and same-farmer conflicts in bounded batches and escapes chips', async () => {
  const calls = [];
  const controller = assistant.create({
    overlapUrl: '/farm-plots/overlaps?municipality_id=1',
    fetch: async url => {
      calls.push(url);
      return reply({
        checked: 3, skipped_invalid: 1, truncated: false, threshold_percent: 5,
        counts: { other_farmer: 1, same_farmer: 1, total: 2 },
        flagged: [
          { plot_id: 10, kind: 'other_farmer', overlap_count: 2, other_farmer_count: 1, same_farmer_count: 1, max_overlap_pct: 48.2, total_overlap_ha: 0.45 },
          { plot_id: 11, kind: 'same_farmer', overlap_count: 1, other_farmer_count: 0, same_farmer_count: 1, max_overlap_pct: 92.0, total_overlap_ha: 0.9 }
        ]
      });
    }
  });
  const highlights = controller.connect({ getPlotIds: () => [10, 11, 12] });
  await controller.setOverlap(true);
  assert.equal(calls.length, 1);
  assert.ok(calls[0].startsWith('/farm-plots/overlaps?municipality_id=1&'));
  assert.equal(highlights.state.source, 'overlap');
  assert.equal(highlights.state.status, 'ready');
  assert.equal(highlights.style(10).color, assistant.COLORS.overlapOther);
  assert.equal(highlights.style(11).color, assistant.COLORS.overlapSame);
  assert.equal(highlights.style(12), null);
  assert.match(assistant.summary(highlights.state), /2 of 3 loaded parcels overlap/);
  const html = assistant.entryChipsHtml(highlights.entry(10));
  assert.match(html, /Overlaps 1 other farmer/);
  assert.match(html, /Same-farmer overlap \(1 parcel\)/);
  assert.ok(assistant.overlapDetails(highlights.state).some(line => /invalid geometry/.test(line)));
  await controller.setOverlap(false);
  assert.equal(highlights.state.status, 'off');
});

test('season diff validates distinct periods, toggles unchanged visibility and aggregates crop transitions', async () => {
  const calls = [];
  const controller = assistant.create({
    seasonDiffUrl: '/farm-plots/season-diff',
    fetch: async url => {
      calls.push(url);
      return reply({
        from: { year: 2025, season: 'wet', label: '2025 Wet season' },
        to: { year: 2026, season: 'wet', label: '2026 Wet season' },
        checked: 4,
        counts: { switched: 1, newly_recorded: 1, no_longer_recorded: 1, unchanged: 1, both_unrecorded: 0 },
        changes: [
          { plot_id: 1, status: 'switched', from_crop: 'rice', from_label: 'Rice / Palay', to_crop: 'corn', to_label: 'Corn' },
          { plot_id: 2, status: 'newly_recorded', from_crop: 'not_recorded', from_label: 'Not recorded', to_crop: 'rice', to_label: 'Rice / Palay' },
          { plot_id: 3, status: 'no_longer_recorded', from_crop: 'corn', from_label: 'Corn', to_crop: 'not_recorded', to_label: 'Not recorded' },
          { plot_id: 4, status: 'unchanged', from_crop: 'rice', from_label: 'Rice / Palay', to_crop: 'rice', to_label: 'Rice / Palay' }
        ],
        transitions: [{ from_crop: 'rice', from_label: 'Rice / Palay', to_crop: 'corn', to_label: 'Corn', count: 1 }]
      });
    }
  });
  const highlights = controller.connect({ getPlotIds: () => [1, 2, 3, 4] });

  // Identical periods fail locally without issuing a network request.
  await controller.compareSeasons({ fromYear: 2026, fromSeason: 'wet', toYear: 2026, toSeason: 'wet' });
  assert.equal(calls.length, 0);
  assert.equal(highlights.state.status, 'error');
  assert.match(highlights.state.error, /different crop periods/);

  await controller.compareSeasons({ fromYear: 2025, fromSeason: 'wet', toYear: 2026, toSeason: 'wet', includeUnchanged: false });
  assert.equal(calls.length, 1);
  assert.equal(highlights.state.status, 'ready');
  assert.equal(highlights.style(1).color, assistant.COLORS.diffSwitched);
  assert.equal(highlights.style(2).color, assistant.COLORS.diffNew);
  assert.equal(highlights.style(3).color, assistant.COLORS.diffMissing);
  assert.equal(highlights.style(4), null, 'Unchanged crops stay unoutlined until toggled on');

  controller.setOnlyMatches(true);
  assert.equal(highlights.visible(1), true);
  assert.equal(highlights.visible(4), false);

  controller.setIncludeUnchanged(true);
  assert.equal(highlights.style(4).color, assistant.COLORS.diffUnchanged);
  assert.equal(highlights.visible(4), true);

  assert.match(assistant.summary(highlights.state), /3 of 4 loaded parcels changed saved crop status/);
  assert.match(assistant.entryChipsHtml(highlights.entry(1)), /Crop changed: Rice \/ Palay → Corn/);
  assert.match(assistant.entryChipsHtml(highlights.entry(3)), /Not recorded in target · was Corn/);
  assert.ok(assistant.seasonDiffDetails(highlights.state).some(line => /Rice \/ Palay → Corn \(1\)/.test(line)));
  assert.ok(assistant.seasonDiffDetails(highlights.state).some(line => /does not confirm fallow land/.test(line)));
});
