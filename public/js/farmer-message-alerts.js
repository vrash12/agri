(function (root, factory) {
  'use strict';
  const api = factory();
  root.FarmerMessageAlerts = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  const INTERVAL = 60000;
  // Only while the person is active, so the check never keeps an idle office session alive.
  const ACTIVE_WINDOW = 5 * 60 * 1000;

  /** Keeps the office's "Farmer messages" badge current and announces newly arrived conversations. */
  function setup(doc, win, fetchImpl, clock) {
    const hook = doc.querySelector('[data-farmer-message-alerts]');
    if (!hook || hook.dataset.bound === '1') return null;
    hook.dataset.bound = '1';
    const now = clock || (() => Date.now());
    let count = Math.max(0, Number(hook.dataset.count || 0) || 0);
    let lastActivity = now();
    const baseTitle = String(doc.title || '').replace(/^\(\d+\+?\)\s*/, '');
    let toast = null;

    ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((type) => doc.addEventListener(type, () => { lastActivity = now(); }, { passive: true, capture: true }));

    const label = (value) => (value > 99 ? '99+' : String(value));

    function render(next) {
      doc.querySelectorAll('[data-nav-count="farmer-messages"]').forEach((badge) => {
        badge.hidden = next < 1;
        badge.textContent = label(next);
        badge.setAttribute('aria-label', next + ' conversations with unread farmer messages');
      });
      doc.title = next > 0 ? '(' + label(next) + ') ' + baseTitle : baseTitle;
    }

    function announce(next) {
      if (!toast) {
        toast = doc.createElement('div');
        toast.className = 'farmer-message-toast';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        doc.body.append(toast);
      }
      toast.textContent = '';
      const text = doc.createElement('span');
      text.textContent = next === 1 ? 'A farmer sent your office a new message.' : next + ' conversations have unread farmer messages.';
      const link = doc.createElement('a');
      link.href = hook.dataset.inbox || '#';
      link.textContent = 'Open messages';
      const close = doc.createElement('button');
      close.type = 'button';
      close.textContent = 'Dismiss';
      close.addEventListener('click', () => { toast.hidden = true; });
      toast.append(text, link, close);
      toast.hidden = false;
    }

    async function check() {
      if (doc.hidden || now() - lastActivity > ACTIVE_WINDOW || !hook.dataset.url) return count;
      try {
        const response = await fetchImpl(hook.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response || !response.ok) return count;
        const data = await response.json();
        const next = Number.isInteger(data && data.unread) && data.unread >= 0 ? data.unread : count;
        if (next > count) announce(next);
        count = next;
        render(count);
      } catch (error) {
        // A failed check leaves the current badge unchanged.
      }
      return count;
    }

    render(count);
    const timer = win.setInterval(check, INTERVAL);
    doc.addEventListener('visibilitychange', () => { if (!doc.hidden) check(); });

    return { check, stop: () => win.clearInterval(timer), count: () => count };
  }

  if (typeof document !== 'undefined' && typeof window !== 'undefined' && typeof window.fetch === 'function') {
    const start = () => setup(document, window, window.fetch.bind(window));
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
  }

  return { setup, INTERVAL, ACTIVE_WINDOW };
});
