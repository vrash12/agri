(function (root, factory) {
  'use strict';
  const api = factory();
  root.MessageThread = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  const INTERVAL = 15000;
  // Polling stops after five quiet minutes, so an open tab never keeps an idle session alive.
  const ACTIVE_WINDOW = 5 * 60 * 1000;

  /** Message text is always set as text, never parsed as HTML. */
  function bubble(doc, message) {
    const item = doc.createElement('li');
    item.className = 'msg ' + (message.mine ? 'msg-mine' : 'msg-theirs');
    item.dataset.messageId = String(message.id);
    const meta = doc.createElement('div');
    meta.className = 'msg-meta';
    const author = doc.createElement('strong');
    author.textContent = String(message.author || '');
    const time = doc.createElement('time');
    if (message.sent_at) time.setAttribute('datetime', String(message.sent_at));
    time.textContent = String(message.sent_label || '');
    meta.append(author, time);
    const body = doc.createElement('p');
    body.className = 'msg-body';
    body.textContent = String(message.body || '');
    item.append(meta, body);
    return item;
  }

  function setup(doc, win, fetchImpl, clock) {
    const root = doc.querySelector('[data-message-thread]');
    if (!root || root.dataset.bound === '1') return null;
    root.dataset.bound = '1';
    const now = clock || (() => Date.now());
    const list = root.querySelector('[data-message-list]');
    const scroller = root.querySelector('[data-message-scroll]') || list;
    const live = root.querySelector('[data-message-live]');
    const empty = root.querySelector('[data-message-empty]');
    const input = root.querySelector('[data-message-input]');
    const counter = root.querySelector('[data-message-count]');
    const token = doc.querySelector('meta[name="csrf-token"]');
    const csrf = token ? token.getAttribute('content') || '' : '';
    let lastId = Number(root.dataset.lastId || 0) || 0;
    let lastActivity = now();
    let busy = false;

    ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((type) => doc.addEventListener(type, () => { lastActivity = now(); }, { passive: true, capture: true }));

    function updateCount() {
      if (input && counter) counter.textContent = input.value.length + ' / ' + (input.maxLength > 0 ? input.maxLength : 2000);
    }
    if (input) {
      input.addEventListener('input', updateCount);
      // Ctrl/Cmd+Enter sends; Enter alone keeps a new line for longer messages.
      input.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter' && input.form) {
          event.preventDefault();
          if (typeof input.form.requestSubmit === 'function') input.form.requestSubmit(); else input.form.submit();
        }
      });
    }
    updateCount();

    const nearBottom = () => scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight < 80;
    const toBottom = () => { scroller.scrollTop = scroller.scrollHeight; };

    function markRead() {
      if (!root.dataset.readUrl || doc.hidden || lastId < 1) return Promise.resolve(false);
      return fetchImpl(root.dataset.readUrl, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ up_to: lastId }),
      }).then((response) => !!(response && response.ok)).catch(() => false);
    }

    async function poll() {
      if (busy || doc.hidden || now() - lastActivity > ACTIVE_WINDOW || !root.dataset.updatesUrl) return 0;
      busy = true;
      try {
        const separator = root.dataset.updatesUrl.indexOf('?') === -1 ? '?' : '&';
        const response = await fetchImpl(root.dataset.updatesUrl + separator + 'after=' + lastId, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response || !response.ok) return 0;
        const data = await response.json();
        const fresh = (Array.isArray(data && data.messages) ? data.messages : [])
          .filter((message) => Number.isInteger(message.id) && message.id > lastId);
        if (!fresh.length) return 0;
        const stick = nearBottom();
        fresh.forEach((message) => {
          list.append(bubble(doc, message));
          lastId = Math.max(lastId, message.id);
        });
        root.dataset.lastId = String(lastId);
        if (empty) empty.hidden = true;
        if (stick) toBottom();
        if (fresh.some((message) => !message.mine)) {
          if (live) live.textContent = fresh.length === 1 ? 'New message received.' : fresh.length + ' new messages received.';
          await markRead();
        }
        return fresh.length;
      } catch (error) {
        return 0;
      } finally {
        busy = false;
      }
    }

    toBottom();
    const timer = win.setInterval(poll, INTERVAL);
    doc.addEventListener('visibilitychange', () => { if (!doc.hidden) poll(); });

    return { poll, markRead, stop: () => win.clearInterval(timer), lastId: () => lastId };
  }

  if (typeof document !== 'undefined' && typeof window !== 'undefined' && typeof window.fetch === 'function') {
    const start = () => setup(document, window, window.fetch.bind(window));
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
  }

  return { setup, bubble, INTERVAL, ACTIVE_WINDOW };
});
