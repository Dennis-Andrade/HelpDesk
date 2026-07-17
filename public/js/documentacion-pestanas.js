(function () {
  'use strict';

  var moduleBtns = document.querySelectorAll('.module-selector__btn');
  var docGrid = document.querySelector('.doc-grid');

  if (!docGrid || moduleBtns.length === 0) {
    return;
  }

  var moduloOrigen = docGrid.getAttribute('data-current-module') || 'sistemas';
  var pestanaActiva = docGrid.getAttribute('data-pestana-activa') || moduloOrigen;

  var rutasPorModulo = {
    'sistemas': '/sistemas/documentacion',
    'cumplimiento': '/cumplimiento/documentacion',
    'contabilidad': '/contabilidad/documentacion',
    'redes': '/redes/documentacion'
  };

  moduleBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
      var moduloPestana = this.getAttribute('data-module');

      if (!moduloPestana || moduloPestana === pestanaActiva) {
        return;
      }

      var rutaBase = rutasPorModulo[moduloOrigen] || '/sistemas/documentacion';
      var urlParams = new URLSearchParams(window.location.search);
      urlParams.set('pestana', moduloPestana);

      var nuevaUrl = rutaBase + '?' + urlParams.toString();

      window.location.href = nuevaUrl;
    });
  });
})();
