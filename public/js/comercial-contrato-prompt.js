(function () {
  'use strict';
  function ready(fn) {
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }
  ready(function () {
    var prompt = document.querySelector('[data-contrato-prompt]');
    if (!prompt) { return; }
    prompt.setAttribute('data-stage', 'loading');
    window.setTimeout(function () {
      prompt.setAttribute('data-stage', 'ready');
    }, 1600);
  });
})();
