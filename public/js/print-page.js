/* Opens the browser print dialog (print or save as PDF) for buttons marked data-print-page. */
(function () {
  'use strict';

  document.addEventListener('click', function (event) {
    var button = event.target instanceof Element ? event.target.closest('[data-print-page]') : null;
    if (!button) {
      return;
    }
    event.preventDefault();
    window.print();
  });
})();
