(function (root, factory) {
  'use strict';
  const api = factory();
  root.PageComforts = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  else api.start(root.document, root);
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  // These change how results are listed, not which records match, so they never force the panel open.
  const DISPLAY_ONLY = ['per_page', 'sort'];

  /**
   * On phones, long filter forms keep only the search box visible. The other fields open with one
   * tap, and start open when one of them is already narrowing the list. Without JavaScript every
   * field stays visible, because the collapsed style needs the class added here.
   */
  function setupFilters(doc) {
    const forms = Array.from(doc.querySelectorAll('form[data-filter-collapse]'));
    forms.forEach((form, index) => {
      if (form.dataset.collapseBound === '1') return;
      const search = form.querySelector('.module-field-search');
      const fields = Array.from(form.querySelectorAll('.module-field')).filter((field) => field !== search);
      if (!search || fields.length === 0) return;
      form.dataset.collapseBound = '1';

      const active = fields.filter((field) => {
        const input = field.querySelector('input,select,textarea');
        return Boolean(input && input.value && !DISPLAY_ONLY.includes(input.name));
      }).length;
      const button = doc.createElement('button');
      button.type = 'button';
      button.className = 'module-filter-toggle';
      const label = doc.createElement('span');
      label.textContent = active ? `Filters (${active} active)` : 'Filters';
      const mark = doc.createElement('span');
      mark.setAttribute('aria-hidden', 'true');
      button.append(label, mark);

      const grid = search.parentNode;
      if (!grid.id) grid.id = `filterFields${index + 1}`;
      button.setAttribute('aria-controls', grid.id);
      const show = (open) => {
        form.classList.toggle('is-filters-closed', !open);
        button.setAttribute('aria-expanded', String(open));
        mark.textContent = open ? '−' : '+';
      };
      button.addEventListener('click', () => show(button.getAttribute('aria-expanded') !== 'true'));
      show(active > 0);
      search.insertAdjacentElement('afterend', button);
    });
    return forms.length;
  }

  /** Once someone scrolls to work in the page, the assistant button shrinks to its picture. */
  function setupLauncher(doc, win) {
    const launcher = doc.querySelector('.assistant-launcher');
    if (!launcher) return null;
    const update = () => launcher.classList.toggle('is-compact', win.scrollY > 120);
    win.addEventListener('scroll', update, { passive: true });
    update();
    return update;
  }

  /** Header menus close on Escape and on a click elsewhere, and give focus back to their button. */
  function setupMenus(doc) {
    const opened = () => Array.from(doc.querySelectorAll('.module-header-menu[open]'));
    doc.addEventListener('click', (event) => opened().forEach((menu) => {
      if (!menu.contains(event.target)) menu.removeAttribute('open');
    }));
    doc.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      opened().forEach((menu) => {
        menu.removeAttribute('open');
        menu.querySelector('summary')?.focus();
      });
    });
  }

  function start(doc, win) {
    const run = () => { setupFilters(doc); setupLauncher(doc, win); setupMenus(doc); };
    if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', run, { once: true });
    else run();
  }

  return { setupFilters, setupLauncher, setupMenus, start };
});
