(function () {
  'use strict';
  function ready(fn) {
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }
  function setupExportMenu() {
    var toggleBtn = document.querySelector('[data-action="seguimiento-export-toggle"]');
    var panel = document.querySelector('[data-export-panel]');
    if (!toggleBtn || !panel) { return; }
    toggleBtn.addEventListener('click', function (event) {
      event.stopPropagation();
      var isHidden = panel.hasAttribute('hidden');
      if (isHidden) {
        panel.removeAttribute('hidden');
        toggleBtn.setAttribute('aria-expanded', 'true');
      } else {
        panel.setAttribute('hidden', '');
        toggleBtn.setAttribute('aria-expanded', 'false');
      }
    });
    document.addEventListener('click', function (event) {
      if (!event.target.closest('[data-role="seguimiento-export-menu"]')) {
        panel.setAttribute('hidden', '');
        toggleBtn.setAttribute('aria-expanded', 'false');
      }
    });
    var options = panel.querySelectorAll('[data-export-option]');
    for (var i = 0; i < options.length; i += 1) {
      options[i].addEventListener('click', function (event) {
        var format = event.currentTarget.getAttribute('data-export-option');
        var searchParams = window.location.search;
        var baseUrl = '/providencias/seguimiento/exportar';
        if (searchParams && searchParams.length > 1) {
          window.location.href = baseUrl + searchParams + '&format=' + format;
        } else {
          window.location.href = baseUrl + '?format=' + format;
        }
      });
    }
  }
  ready(function () {
    setupExportMenu();
  });
})();
