(function () {
  'use strict';
  var modal = document.getElementById('ticket-followup-modal');
  var openers = document.querySelectorAll('[data-action="followup-open"]');
  var closers = document.querySelectorAll('[data-action="followup-close"]');
  var form = modal ? modal.querySelector('form') : null;
  var startInput = form ? form.querySelector('[name="fecha_inicio"]') : null;
  var endInput = form ? form.querySelector('[name="fecha_fin"]') : null;
  var estadoSelect = form ? form.querySelector('[name="estado_gestion"]') : null;
  var toast = document.querySelector('.ent-toast');
  function autoDismissToast() {
    if (!toast) { return; }
    if (!toast.textContent || toast.textContent.trim() === '') { return; }
    setTimeout(function () {
      toast.style.transition = 'opacity .35s ease';
      toast.style.opacity = '0';
      setTimeout(function () {
        if (toast && toast.parentNode) {
          toast.parentNode.removeChild(toast);
        }
      }, 420);
    }, 5000);
  }
  function setupBackdropClose(dialog, handler) {
    if (!dialog || typeof dialog.addEventListener !== 'function') {
      return;
    }
    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) {
        handler();
      }
    });
  }
  function openModal() {
    if (!modal) { return; }
    if (typeof modal.showModal === 'function') {
      modal.showModal();
    } else {
      modal.setAttribute('open', 'true');
    }
  }
  function closeModal() {
    if (!modal) { return; }
    if (typeof modal.close === 'function') {
      modal.close();
    } else {
      modal.removeAttribute('open');
    }
    if (form) {
      form.reset();
      syncFechaFin();
    }
  }
  function todayValue() {
    var now = new Date();
    var month = String(now.getMonth() + 1).padStart(2, '0');
    var day = String(now.getDate()).padStart(2, '0');
    return now.getFullYear() + '-' + month + '-' + day;
  }
  function syncFechaFin() {
    if (!endInput || !estadoSelect) {
      return;
    }
    var estado = estadoSelect.value;
    var isFinal = estado === 'Cerrado' || estado === 'Cancelado';
    if (isFinal) {
      endInput.disabled = false;
      if (!endInput.value) {
        endInput.value = todayValue();
      }
    } else {
      endInput.value = '';
      endInput.disabled = true;
    }
  }
  function validateDates() {
    if (!startInput || !endInput || endInput.disabled || !endInput.value) {
      return true;
    }
    if (!startInput.value) {
      return true;
    }
    var start = new Date(startInput.value);
    var end = new Date(endInput.value);
    if (isNaN(start.getTime()) || isNaN(end.getTime())) {
      return true;
    }
    return end.getTime() >= start.getTime();
  }
  if (form) {
    form.addEventListener('submit', function (event) {
      if (!validateDates()) {
        event.preventDefault();
        alert('La fecha de finalización debe ser mayor o igual a la fecha de seguimiento.');
      }
    });
  }
  if (openers.length) {
    Array.prototype.forEach.call(openers, function (button) {
      button.addEventListener('click', function (event) {
        event.preventDefault();
        openModal();
        syncFechaFin();
      });
    });
  }
  if (closers.length) {
    Array.prototype.forEach.call(closers, function (button) {
      button.addEventListener('click', function (event) {
        event.preventDefault();
        closeModal();
      });
    });
  }
  if (modal) {
    modal.addEventListener('cancel', function (event) {
      event.preventDefault();
      closeModal();
    });
    setupBackdropClose(modal, closeModal);
  }
  if (estadoSelect) {
    estadoSelect.addEventListener('change', syncFechaFin);
  }
  autoDismissToast();
})();
