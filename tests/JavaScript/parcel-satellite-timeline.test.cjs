const { test } = require('node:test');
const assert = require('node:assert/strict');
const timeline = require('../../public/js/parcel-satellite-timeline.js');

function fakeDom(reducedMotion = false) {
  const listeners = new Map();
  class FakeElement {
    constructor(tag) {
      this.tagName = String(tag || 'div').toUpperCase();
      this.children = [];
      this.attributes = {};
      this.events = {};
      this.className = '';
      this.textContent = '';
      this.value = '';
      this.disabled = false;
      this.parentElement = null;
      this.ownerDocument = doc;
    }
    setAttribute(k, v) { this.attributes[k] = String(v); }
    getAttribute(k) { return this.attributes[k] ?? null; }
    appendChild(child) { child.parentElement = this; this.children.push(child); return child; }
    append(...nodes) { nodes.forEach(n => this.appendChild(n)); }
    replaceChildren(...nodes) { this.children = []; this.append(...nodes); }
    addEventListener(type, fn) { this.events[type] = fn; }
    findAll(pred, out = []) {
      if (pred(this)) out.push(this);
      this.children.forEach(c => c.findAll(pred, out));
      return out;
    }
    find(pred) { return this.findAll(pred)[0] || null; }
  }
  const win = {
    matchMedia: () => ({ matches: reducedMotion }),
    addEventListener: (name, fn) => listeners.set(name, fn),
    removeEventListener: name => listeners.delete(name)
  };
  const doc = {
    defaultView: win,
    createElement: tag => new FakeElement(tag),
    createElementNS: (_, tag) => new FakeElement(tag)
  };
  return { doc, win, listeners, container: new FakeElement('div') };
}

test('normalizePoints sorts chronologically, de-duplicates and validates ranges per index', () => {
  const rows = [
    { date: '2026-10-12', mean: 0.65, valid_pixels: 90 },
    { date: '2026-10-02', mean: 0.40, valid_pixels: 80 },
    { date: '2026-10-12', mean: 0.68, valid_pixels: 95 },
    { date: '2026-02-30', mean: 0.50, valid_pixels: 50 },
    { date: '2026-10-15', mean: 1.50, valid_pixels: 50 },
    { date: '2026-10-16', mean: NaN, valid_pixels: 50 }
  ];
  const ndvi = timeline.normalizePoints(rows, 'ndvi');
  assert.deepEqual(ndvi.map(r => [r.date, r.mean]), [['2026-10-02', 0.4], ['2026-10-12', 0.68]]);
  const evi = timeline.normalizePoints(rows, 'evi');
  assert.deepEqual(evi.map(r => [r.date, r.mean]), [['2026-10-02', 0.4], ['2026-10-12', 0.68], ['2026-10-15', 1.5]]);
});

test('summarizeStep computes deltas, day spans and expanded scale accurately', () => {
  const points = timeline.normalizePoints([
    { date: '2026-09-01', mean: 0.30, valid_pixels: 60 },
    { date: '2026-09-11', mean: 0.55, valid_pixels: 75 },
    { date: '2026-09-21', mean: 0.45, valid_pixels: 70 }
  ], 'ndvi');
  const first = timeline.summarizeStep(points, 0);
  assert.equal(first.position, 1);
  assert.equal(first.deltaFromPrevious, null);
  assert.equal(first.daysSincePrevious, null);

  const last = timeline.summarizeStep(points, 2);
  assert.equal(last.position, 3);
  assert.equal(last.deltaFromPrevious, -0.1);
  assert.equal(last.daysSincePrevious, 10);
  assert.equal(last.deltaFromFirst, 0.15);
  assert.equal(last.daysSinceFirst, 20);
  assert.deepEqual(last.scale, { min: -1, max: 1 });
});

test('mount defaults to the latest saved reading, scrubs with buttons/slider/dots and stops on pagehide', () => {
  const { doc, win, listeners, container } = fakeDom(false);
  let intervalCb = null;
  let cleared = 0;
  const widget = timeline.mount(container, {
    document: doc,
    window: win,
    indexId: 'ndvi',
    label: 'Plant greenness',
    points: [
      { date: '2026-09-01', mean: 0.31, valid_pixels: 50 },
      { date: '2026-09-10', mean: 0.52, valid_pixels: 65 },
      { date: '2026-09-20', mean: 0.71, valid_pixels: 80 }
    ],
    setInterval: fn => { intervalCb = fn; return 1; },
    clearInterval: () => { intervalCb = null; cleared++; }
  });

  assert.equal(widget.getState().active, 2);
  assert.match(container.find(el => el.className === 'sat-timeline-date').textContent, /2026-09-20/);
  assert.match(container.find(el => el.className === 'sat-timeline-delta').textContent, /\+0\.190 \(10 days\)/);

  // Previous button steps back.
  const prevBtn = container.findAll(el => el.tagName === 'BUTTON')[0];
  prevBtn.events.click();
  assert.equal(widget.getState().active, 1);
  assert.match(container.find(el => el.className === 'sat-timeline-date').textContent, /2026-09-10/);

  // Clicking first SVG dot jumps to index 0.
  const dots = container.findAll(el => el.tagName === 'CIRCLE');
  assert.equal(dots.length, 3);
  dots[0].events.click();
  assert.equal(widget.getState().active, 0);

  // Range slider jumps to index 2.
  const slider = container.find(el => el.className === 'sat-timeline-range');
  slider.value = '2';
  slider.events.input();
  assert.equal(widget.getState().active, 2);

  // Play restarts from 0 when on the last reading and steps forward until end.
  widget.play();
  assert.equal(widget.getState().playing, true);
  assert.equal(widget.getState().active, 0);
  intervalCb();
  assert.equal(widget.getState().active, 1);
  listeners.get('pagehide')();
  assert.equal(widget.getState().playing, false);
  assert.ok(cleared >= 1);

  widget.destroy();
});

test('dragging and playback keep the same slider and buttons, so focus is never lost', () => {
  const { doc, win, container } = fakeDom(false);
  let tick = null;
  const points = ['01', '08', '15', '22'].map((day, i) => ({ date: '2026-09-' + day, mean: 0.2 + i / 10, valid_pixels: 40 }));
  const widget = timeline.mount(container, { document: doc, window: win, indexId: 'ndvi', points,
    setInterval: fn => { tick = fn; return 1; }, clearInterval: () => {} });
  const slider = container.find(el => el.className === 'sat-timeline-range');
  const buttons = container.findAll(el => el.tagName === 'BUTTON');
  ['2', '1', '0'].forEach(value => { slider.value = value; slider.events.input(); });
  assert.equal(widget.getState().active, 0);
  assert.equal(container.find(el => el.className === 'sat-timeline-range'), slider);
  assert.equal(buttons[0].disabled, true);
  widget.play(); tick();
  assert.deepEqual(container.findAll(el => el.tagName === 'BUTTON'), buttons);
  assert.equal(buttons[2].textContent, 'Pause');
  assert.equal(slider.value, '1');
  widget.update(points.slice(0, 1), { indexId: 'ndvi' });
  assert.equal(container.find(el => el.className === 'sat-timeline-controls').hidden, true);
});

test('reduced motion disables timeline autoplay without breaking manual stepping', () => {
  const { doc, win, container } = fakeDom(true);
  let timers = 0;
  const widget = timeline.mount(container, {
    document: doc,
    window: win,
    indexId: 'ndmi',
    points: [
      { date: '2026-09-01', mean: 0.12, valid_pixels: 25 },
      { date: '2026-09-12', mean: 0.25, valid_pixels: 30 }
    ],
    setInterval: () => { timers++; return 1; },
    clearInterval: () => {}
  });
  widget.play();
  assert.equal(timers, 0);
  assert.equal(widget.getState().playing, false);
  assert.match(container.find(el => el.className === 'sat-timeline-notice').textContent, /Reduced motion/);
  widget.setIndex(0);
  assert.equal(widget.getState().active, 0);
});
