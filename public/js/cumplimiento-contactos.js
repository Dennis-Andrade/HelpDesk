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
    var modal = document.querySelector('[data-contact-modal]');
    if (!modal) { return; }
    var form = modal.querySelector('[data-contact-form]');
    var openers = document.querySelectorAll('[data-action="open-contact-modal"]');
    var closers = modal.querySelectorAll('[data-action="close-contact-modal"]');
    var editButtons = document.querySelectorAll('[data-action="edit-contact"]');
    var modalTitle = modal.querySelector('[data-modal-title]');
    var idField = form.querySelector('[data-id-field]');
    function resetForm() {
      form.reset();
      form.action = '/cumplimiento/contactos';
      idField.value = '';
      modalTitle.textContent = 'Registrar contacto';
      var fields = form.querySelectorAll('[data-field]');
      for (var i = 0; i < fields.length; i += 1) {
        fields[i].value = '';
        if (fields[i].name === 'activo' && fields[i].type === 'checkbox') {
          fields[i].checked = true;
        }
      }
    }
    function loadContactData(contactData) {
      var data = JSON.parse(contactData);
      idField.value = data.id || '';
      form.action = '/cumplimiento/contactos/' + (data.id || '');
      modalTitle.textContent = 'Editar contacto';
      var fields = form.querySelectorAll('[data-field]');
      for (var i = 0; i < fields.length; i += 1) {
        var field = fields[i];
        var fieldName = field.getAttribute('data-field');
        if (fieldName === 'activo' && field.type === 'checkbox') {
          field.checked = !!data.activo;
        } else if (fieldName === 'id_cooperativa') {
          field.value = data.id_cooperativa || '';
        } else if (data[fieldName] !== undefined && data[fieldName] !== null) {
          field.value = data[fieldName];
        }
      }
    }
    function openModal() {
      modal.hidden = false;
      modal.classList.add('is-open');
    }
    function closeModal() {
      modal.classList.remove('is-open');
      modal.hidden = true;
      resetForm();
    }
    for (var i = 0; i < openers.length; i += 1) {
      openers[i].addEventListener('click', function() {
        resetForm();
        openModal();
      });
    }
    for (var j = 0; j < closers.length; j += 1) {
      closers[j].addEventListener('click', closeModal);
    }
    for (var k = 0; k < editButtons.length; k += 1) {
      editButtons[k].addEventListener('click', function() {
        var contactData = this.getAttribute('data-contact');
        loadContactData(contactData);
        openModal();
      });
    }
    modal.addEventListener('click', function (event) {
      if (event.target === modal) {
        closeModal();
      }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && modal.classList.contains('is-open')) {
        closeModal();
      }
    });
  });
})();
