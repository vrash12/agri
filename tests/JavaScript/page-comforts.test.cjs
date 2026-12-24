const test = require('node:test');
const assert = require('node:assert/strict');
const { setupFilters, setupLauncher, setupMenus } = require('../../public/js/page-comforts.js');

/** The few DOM behaviors these helpers use. */
class El {
  constructor(tag = 'div') {
    this.tag = tag; this.attrs = {}; this.dataset = {}; this.listeners = {}; this.children = []; this.classes = new Set();
    this.classList = { toggle: (name, on) => (on ? this.classes.add(name) : this.classes.delete(name)) };
  }
  setAttribute(k, v) { this.attrs[k] = v; }
  getAttribute(k) { return this.attrs[k] ?? null; }
  removeAttribute(k) { delete this.attrs[k]; }
  addEventListener(type, fn) { this.listeners[type] = fn; }
  append(...items) { this.children.push(...items); }
  insertAdjacentElement(_, el) { this.inserted = el; }
}

function form(fields, { search = true } = {}) {
  const el = new El('form');
  el.grid = new El();
  el.search = search ? Object.assign(new El(), { parentNode: el.grid }) : null;
  const items = fields.map(([name, value]) => ({ querySelector: () => ({ name, value }) }));
  el.querySelector = (selector) => (selector === '.module-field-search' ? el.search : null);
  el.querySelectorAll = () => (search ? [el.search, ...items] : items);
  return el;
}
const docWith = (...forms) => ({ querySelectorAll: () => forms, createElement: (tag) => new El(tag) });

test('phone filters start closed and open with one tap', () => {
  const f = form([['season', ''], ['harvest_year', '']]);
  setupFilters(docWith(f));
  const button = f.search.inserted;
  assert.equal(button.type, 'button');
  assert.equal(button.children[0].textContent, 'Filters');
  assert.equal(button.attrs['aria-expanded'], 'false');
  assert.equal(button.attrs['aria-controls'], f.grid.id);
  assert.ok(f.classes.has('is-filters-closed'));
  button.listeners.click();
  assert.equal(button.attrs['aria-expanded'], 'true');
  assert.ok(!f.classes.has('is-filters-closed'));
});

test('a filter that narrows the list is never hidden, but page size and sorting do not count', () => {
  const narrowed = form([['season', 'wet'], ['per_page', '20']]);
  const plain = form([['per_page', '20'], ['sort', 'name']]);
  setupFilters(docWith(narrowed, plain));
  assert.equal(narrowed.search.inserted.children[0].textContent, 'Filters (1 active)');
  assert.ok(!narrowed.classes.has('is-filters-closed'));
  assert.ok(plain.classes.has('is-filters-closed'));
});

test('forms without a search box, or with nothing else, keep every field visible', () => {
  const noSearch = form([['season', '']], { search: false });
  const onlySearch = form([]);
  setupFilters(docWith(noSearch, onlySearch));
  assert.ok(!noSearch.classes.has('is-filters-closed'));
  assert.equal(onlySearch.search.inserted, undefined);
});

test('the assistant button shrinks after scrolling and returns at the top', () => {
  const launcher = new El('button');
  const win = { scrollY: 0, addEventListener(type, fn) { this[type] = fn; } };
  setupLauncher({ querySelector: () => launcher }, win);
  assert.ok(!launcher.classes.has('is-compact'));
  win.scrollY = 400; win.scroll();
  assert.ok(launcher.classes.has('is-compact'));
  win.scrollY = 0; win.scroll();
  assert.ok(!launcher.classes.has('is-compact'));
  assert.equal(setupLauncher({ querySelector: () => null }, win), null);
});

test('a header menu closes on an outside click or Escape and returns focus', () => {
  const menu = new El('details');
  const summary = { focused: 0, focus() { this.focused += 1; } };
  const inside = {};
  menu.contains = (target) => target === inside;
  menu.querySelector = () => summary;
  const doc = new El('document');
  doc.querySelectorAll = () => ('open' in menu.attrs ? [menu] : []);
  setupMenus(doc);
  menu.attrs.open = '';
  doc.listeners.click({ target: inside });
  assert.ok('open' in menu.attrs);
  doc.listeners.click({ target: {} });
  assert.ok(!('open' in menu.attrs));
  menu.attrs.open = '';
  doc.listeners.keydown({ key: 'a' });
  assert.ok('open' in menu.attrs);
  doc.listeners.keydown({ key: 'Escape' });
  assert.ok(!('open' in menu.attrs));
  assert.equal(summary.focused, 1);
});
