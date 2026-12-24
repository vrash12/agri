const test = require('node:test');
const assert = require('node:assert/strict');
const { setup } = require('../../public/js/parcel-map-expand.js');

function element(id, parent = null) {
  const classes = new Set();
  const attributes = {};
  const listeners = {};
  const node = {
    id, parent, children: [], dataset: {}, style: {}, hidden: false, textContent: '', focused: false, scrolled: 0,
    classList: { add: (c) => classes.add(c), remove: (c) => classes.delete(c), contains: (c) => classes.has(c),
      toggle: (c, on) => { (on === undefined ? !classes.has(c) : on) ? classes.add(c) : classes.delete(c); return classes.has(c); } },
    setAttribute: (k, v) => { attributes[k] = String(v); }, getAttribute: (k) => attributes[k] ?? null,
    addEventListener: (type, fn) => { (listeners[type] ||= []).push(fn); },
    dispatch: (type, event) => (listeners[type] || []).forEach((fn) => fn(event)),
    querySelector: (selector) => node.children.find((child) => child.matches(selector)) || null,
    matches: (selector) => (selector === '[data-expand-label]' && node.dataset.expandLabel !== undefined)
      || (selector === '.farmers-map-main' && node.className === 'farmers-map-main'),
    contains: (other) => { for (let n = other; n; n = n.parent) if (n === node) return true; return false; },
    closest: (selector) => { for (let n = node; n; n = n.parent) if (selector.startsWith('a[') && n.tag === 'a') return n; return null; },
    focus: () => { node.focused = true; },
    scrollIntoView: () => { node.scrolled += 1; },
  };
  if (parent) parent.children.push(node);
  return node;
}

function fixture() {
  const body = element('body');
  const workspace = element('farmersMapModule', body);
  const button = element('mapExpandBtn', workspace);
  const label = element('label', button); label.dataset.expandLabel = '';
  const stage = element('stage', workspace); stage.className = 'farmers-map-main';
  const cancel = element('plotCancelBtn', workspace); cancel.style.display = 'none';
  const backLink = element('back', workspace); backLink.tag = 'a'; backLink.setAttribute('href', '#farmerDirectory');
  const askLink = element('ask', workspace); askLink.tag = 'a'; askLink.setAttribute('href', '#mapAskPanel');
  const directory = element('farmerDirectory', body);
  const askPanel = element('mapAskPanel', workspace);
  const all = { farmersMapModule: workspace, mapExpandBtn: button, plotCancelBtn: cancel, farmerDirectory: directory, mapAskPanel: askPanel };
  const listeners = {};
  const doc = { body, getElementById: (id) => all[id] || null, addEventListener: (type, fn) => { (listeners[type] ||= []).push(fn); },
    key: (key) => (listeners.keydown || []).forEach((fn) => fn({ key })) };
  return { doc, workspace, button, label, stage, cancel, backLink, askLink, body };
}

test('the button expands the workspace, locks page scroll and states its pressed label', () => {
  const f = fixture();
  const api = setup(f.doc);
  assert.equal(setup(f.doc), null, 'a second setup does not bind twice');
  f.button.dispatch('click', {});
  assert.equal(api.isExpanded(), true);
  assert.equal(f.body.classList.contains('has-expanded-map'), true);
  assert.equal(f.button.getAttribute('aria-pressed'), 'true');
  assert.equal(f.label.textContent, 'Exit full screen');
  assert.equal(f.stage.scrolled, 1, 'the map is brought to the top of the expanded view');
  f.button.dispatch('click', {});
  assert.equal(api.isExpanded(), false);
  assert.equal(f.body.classList.contains('has-expanded-map'), false);
  assert.equal(f.label.textContent, 'Expand map');
  assert.equal(f.button.focused, true, 'focus returns to the control');
});

test('Escape exits, but never while a boundary draft owns the key', () => {
  const f = fixture();
  const api = setup(f.doc);
  api.set(true);
  f.cancel.style.display = '';
  f.doc.key('Escape');
  assert.equal(api.isExpanded(), true, 'an open draft keeps the expanded map');
  f.cancel.style.display = 'none';
  f.doc.key('Enter');
  assert.equal(api.isExpanded(), true);
  f.doc.key('Escape');
  assert.equal(api.isExpanded(), false);
});

test('links to content behind the overlay close it; links inside the workspace do not', () => {
  const f = fixture();
  const api = setup(f.doc);
  api.set(true);
  f.workspace.dispatch('click', { target: f.askLink });
  assert.equal(api.isExpanded(), true);
  f.workspace.dispatch('click', { target: f.backLink });
  assert.equal(api.isExpanded(), false);
  assert.equal(f.button.focused, false, 'navigation keeps its own focus target');
});

test('pages without the map workspace are left untouched', () => {
  const doc = { body: element('body'), getElementById: () => null, addEventListener: () => assert.fail('no listener') };
  assert.equal(setup(doc), null);
});
