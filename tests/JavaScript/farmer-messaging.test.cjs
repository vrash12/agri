const test = require('node:test');
const assert = require('node:assert/strict');
const thread = require('../../public/js/message-thread.js');
const alerts = require('../../public/js/farmer-message-alerts.js');

class El {
  constructor(tag = 'div') {
    this.tagName = tag; this.children = []; this.dataset = {}; this.attributes = {}; this.listeners = {};
    this.hidden = false; this.textContent = ''; this.className = ''; this.value = ''; this.maxLength = -1;
    this.scrollTop = 0; this.scrollHeight = 0; this.clientHeight = 0;
  }
  append(...nodes) { nodes.forEach((node) => { this.children.push(node); node.parent = this; }); }
  setAttribute(name, value) { this.attributes[name] = String(value); }
  getAttribute(name) { return this.attributes[name] ?? null; }
  addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); }
}

function documentWith(selectors, extra = {}) {
  const listeners = {};
  return Object.assign({
    hidden: false, title: 'Farmer messages | AgriLGU', body: new El('body'),
    querySelector: (selector) => selectors[selector] || null,
    querySelectorAll: (selector) => [].concat(selectors[selector] || []),
    createElement: (tag) => new El(tag),
    addEventListener: (type, fn) => { (listeners[type] ||= []).push(fn); },
    fire: (type) => (listeners[type] || []).forEach((fn) => fn({})),
  }, extra);
}
const win = { setInterval: () => 1, clearInterval: () => {} };
const json = (payload, ok = true) => Promise.resolve({ ok, json: async () => payload });

test('the office alert badge, title and toast follow the unread conversation count', async () => {
  const hook = new El(); hook.dataset = { url: '/farmer-messages/unread', inbox: '/farmer-messages', count: '1' };
  const badge = new El('span');
  const doc = documentWith({ '[data-farmer-message-alerts]': hook, '[data-nav-count="farmer-messages"]': [badge] });
  const calls = [];
  const api = alerts.setup(doc, win, (url) => { calls.push(url); return json({ unread: 3 }); }, () => 1000);
  assert.equal(badge.hidden, false); assert.equal(badge.textContent, '1'); assert.equal(doc.title, '(1) Farmer messages | AgriLGU');
  assert.equal(alerts.setup(doc, win, () => json({})), null, 'binding twice is ignored');
  assert.equal(await api.check(), 3);
  assert.deepEqual(calls, ['/farmer-messages/unread']);
  assert.equal(badge.textContent, '3'); assert.equal(doc.title, '(3) Farmer messages | AgriLGU');
  const toast = doc.body.children[0];
  assert.equal(toast.getAttribute('role'), 'status');
  assert.match(toast.children[0].textContent, /3 conversations have unread farmer messages/);
  assert.equal(toast.children[1].href, '/farmer-messages');
});

test('alerts stop while the tab is hidden or the person is idle, and keep the badge on bad responses', async () => {
  const hook = new El(); hook.dataset = { url: '/u', count: '2' };
  let now = 0;
  const calls = [];
  const doc = documentWith({ '[data-farmer-message-alerts]': hook, '[data-nav-count="farmer-messages"]': [] });
  const api = alerts.setup(doc, win, () => { calls.push(1); return json({ unread: 'many' }); }, () => now);
  doc.hidden = true;
  await api.check();
  doc.hidden = false;
  now = alerts.ACTIVE_WINDOW + 1;
  await api.check();
  assert.equal(calls.length, 0, 'no request while hidden or idle');
  now = 10;
  doc.fire('keydown');
  assert.equal(await api.check(), 2, 'a malformed count leaves the badge unchanged');
  assert.equal(calls.length, 1);
});

function threadFixture(lastId = '5') {
  const root = new El('section'); root.dataset = { updatesUrl: '/farmer-portal/messages/updates', readUrl: '/farmer-portal/messages/read', lastId };
  const list = new El('ol'); const scroller = new El(); scroller.scrollHeight = 500; scroller.clientHeight = 300; scroller.scrollTop = 200;
  const live = new El('p'); const empty = new El('p'); const input = new El('textarea'); input.maxLength = 2000; const counter = new El('span');
  const map = { '[data-message-list]': list, '[data-message-scroll]': scroller, '[data-message-live]': live, '[data-message-empty]': empty, '[data-message-input]': input, '[data-message-count]': counter };
  root.querySelector = (selector) => map[selector] || null;
  const meta = new El('meta'); meta.setAttribute('content', 'csrf-synthetic');
  const doc = documentWith({ '[data-message-thread]': root, 'meta[name="csrf-token"]': meta });
  return { root, list, scroller, live, empty, input, counter, doc };
}

test('new messages are appended as plain text and the farmer side is marked read with the CSRF token', async () => {
  const f = threadFixture();
  const requests = [];
  const fetchImpl = (url, options = {}) => {
    requests.push({ url, options });
    if (options.method === 'POST') return Promise.resolve({ ok: true });
    return json({ messages: [
      { id: 4, mine: false, author: 'Old', body: 'already shown', sent_label: '' },
      { id: 6, mine: false, author: 'Town A agriculture office', body: '<img src=x onerror=alert(1)>', sent_at: '2026-12-07T01:00:00Z', sent_label: 'Today, 9:00 AM' },
    ] });
  };
  const api = thread.setup(f.doc, win, fetchImpl, () => 1000);
  assert.equal(f.counter.textContent, '0 / 2000');
  assert.equal(await api.poll(), 1, 'only messages newer than the last shown id are added');
  assert.equal(requests[0].url, '/farmer-portal/messages/updates?after=5');
  const bubble = f.list.children[0];
  assert.equal(bubble.className, 'msg msg-theirs');
  assert.equal(bubble.children[1].textContent, '<img src=x onerror=alert(1)>', 'message bodies are text, never markup');
  assert.equal(bubble.children[0].children[1].getAttribute('datetime'), '2026-12-07T01:00:00Z');
  assert.equal(f.live.textContent, 'New message received.');
  assert.equal(f.empty.hidden, true);
  assert.equal(api.lastId(), 6);
  const read = requests.find((request) => request.options.method === 'POST');
  assert.equal(read.url, '/farmer-portal/messages/read');
  assert.equal(read.options.headers['X-CSRF-TOKEN'], 'csrf-synthetic');
  assert.deepEqual(JSON.parse(read.options.body), { up_to: 6 });
  assert.equal(f.scroller.scrollTop, f.scroller.scrollHeight, 'a reader at the bottom follows new messages');
});

test('the thread does not poll when idle or hidden and does not mark its own messages as read', async () => {
  const f = threadFixture('9');
  let now = 0;
  const requests = [];
  const api = thread.setup(f.doc, win, (url, options = {}) => { requests.push(options.method || 'GET'); return json({ messages: [{ id: 10, mine: true, author: 'You', body: 'sent elsewhere', sent_label: '' }] }); }, () => now);
  now = thread.ACTIVE_WINDOW + 5;
  assert.equal(await api.poll(), 0);
  f.doc.fire('pointerdown');
  f.doc.hidden = true;
  assert.equal(await api.poll(), 0);
  assert.equal(requests.length, 0);
  f.doc.hidden = false;
  assert.equal(await api.poll(), 1);
  assert.deepEqual(requests, ['GET'], 'own messages need no read marker');
  assert.equal(f.list.children[0].className, 'msg msg-mine');
});
