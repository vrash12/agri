(function (root, factory) {
  'use strict';
  const api = factory();
  root.ParcelMapExpand = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  // Lets staff work with the parcel map filling the screen. The farmer and parcel
  // panel, drawing tools and map questions keep working; only the layout changes.
  function setup(doc) {
    const workspace = doc.getElementById('farmersMapModule');
    const button = doc.getElementById('mapExpandBtn');
    if (!workspace || !button || button.dataset.bound === '1') return null;
    button.dataset.bound = '1';
    const label = button.querySelector('[data-expand-label]') || button;
    const stage = workspace.querySelector('.farmers-map-main');
    const isExpanded = () => workspace.classList.contains('is-map-expanded');
    // A visible Cancel button means a boundary draft is open; Escape belongs to it.
    const drafting = () => {
      const cancel = doc.getElementById('plotCancelBtn');
      return Boolean(cancel) && cancel.style.display !== 'none' && !cancel.hidden;
    };

    function set(expanded, options) {
      const restoreFocus = !options || options.restoreFocus !== false;
      workspace.classList.toggle('is-map-expanded', expanded);
      doc.body.classList.toggle('has-expanded-map', expanded);
      button.setAttribute('aria-pressed', expanded ? 'true' : 'false');
      label.textContent = expanded ? 'Exit full screen' : 'Expand map';
      if (expanded && stage && typeof stage.scrollIntoView === 'function') stage.scrollIntoView({ block: 'start' });
      if (!expanded && restoreFocus && typeof button.focus === 'function') button.focus();
      return expanded;
    }

    button.addEventListener('click', () => set(!isExpanded()));
    // Links such as "Back to registry" point behind the overlay; close it first.
    workspace.addEventListener('click', (event) => {
      const link = event.target && typeof event.target.closest === 'function' ? event.target.closest('a[href^="#"]') : null;
      if (!link || !isExpanded()) return;
      const target = doc.getElementById(decodeURIComponent(link.getAttribute('href').slice(1)));
      if (target && !workspace.contains(target)) set(false, { restoreFocus: false });
    });
    // Capture phase reads the draft state before the drawing tools handle the same key.
    doc.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && isExpanded() && !drafting()) set(false);
    }, true);

    return { set, isExpanded };
  }

  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => setup(document));
    else setup(document);
  }

  return { setup };
});
