(function () {
  'use strict';
  var state = {
    modal: null,
    form: null,
    currentId: null,
    isEditMode: false
  };
  var elements = {
    viewMode: null,
    editMode: null,
    btnEdit: null,
    btnDelete: null,
    btnCancel: null,
    btnSave: null,
    closeButtons: null,
    items: null
  };
  function init() {
    state.modal = document.getElementById('redes-seguimiento-detail-modal');
    if (!state.modal) {
      return;
    }
    state.form = document.getElementById('rsm-edit-form');
    elements.viewMode = document.getElementById('rsm-view-mode');
    elements.editMode = document.getElementById('rsm-edit-mode');
    elements.btnEdit = document.getElementById('rsm-btn-edit');
    elements.btnDelete = document.getElementById('rsm-btn-delete');
    elements.btnCancel = document.getElementById('rsm-btn-cancel');
    elements.btnSave = document.getElementById('rsm-btn-save');
    elements.closeButtons = document.querySelectorAll('[data-action="rsm-close"]');
    elements.items = document.querySelectorAll('.seguimiento-item[data-id]');
    setupEventListeners();
  }
  function setupEventListeners() {
    if (elements.items) {
      for (var i = 0; i < elements.items.length; i++) {
        (function(item) {
          item.style.cursor = 'pointer';
          item.addEventListener('click', function(event) {
            if (event.target.closest('[data-action="seguimiento-delete"]')) {
              return;
            }
            if (event.target.closest('a')) {
              return;
            }
            var id = parseInt(item.getAttribute('data-id'), 10);
            if (id > 0) {
              openModal(id);
            }
          });
        })(elements.items[i]);
      }
    }
    if (elements.btnEdit) {
      elements.btnEdit.addEventListener('click', function() {
        switchToEditMode();
      });
    }
    if (elements.btnDelete) {
      elements.btnDelete.addEventListener('click', function() {
        if (!state.currentId) return;
        if (!confirm('Desea eliminar esta gestion? Esta accion no se puede deshacer.')) {
          return;
        }
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '/redes/seguimiento/' + state.currentId + '/eliminar';
        var redirectInput = document.createElement('input');
        redirectInput.type = 'hidden';
        redirectInput.name = 'redirect_to';
        redirectInput.value = window.location.pathname + window.location.search;
        form.appendChild(redirectInput);
        document.body.appendChild(form);
        form.submit();
      });
    }
    if (elements.btnCancel) {
      elements.btnCancel.addEventListener('click', function() {
        switchToViewMode();
      });
    }
    if (elements.closeButtons) {
      for (var i = 0; i < elements.closeButtons.length; i++) {
        elements.closeButtons[i].addEventListener('click', function() {
          closeModal();
        });
      }
    }
    if (state.modal) {
      state.modal.addEventListener('click', function(event) {
        if (event.target === state.modal) {
          closeModal();
        }
      });
      state.modal.addEventListener('cancel', function(event) {
        event.preventDefault();
        closeModal();
      });
    }
    var deleteButtons = document.querySelectorAll('[data-action="seguimiento-delete"]');
    for (var i = 0; i < deleteButtons.length; i++) {
      (function(button) {
        button.addEventListener('click', function(event) {
          event.preventDefault();
          event.stopPropagation();
          var id = parseInt(button.getAttribute('data-id'), 10);
          if (id <= 0) return;
          if (!confirm('Desea eliminar esta gestion? Esta accion no se puede deshacer.')) {
            return;
          }
          var form = document.createElement('form');
          form.method = 'POST';
          form.action = '/redes/seguimiento/' + id + '/eliminar';
          var redirectInput = document.createElement('input');
          redirectInput.type = 'hidden';
          redirectInput.name = 'redirect_to';
          redirectInput.value = window.location.pathname + window.location.search;
          form.appendChild(redirectInput);
          document.body.appendChild(form);
          form.submit();
        });
      })(deleteButtons[i]);
    }
  }
  function openModal(id) {
    if (!state.modal || !id) return;
    state.currentId = id;
    state.isEditMode = false;
    fetch('/redes/seguimiento/' + id)
      .then(function(response) {
        if (!response.ok) {
          throw new Error('Error al obtener el detalle');
        }
        return response.json();
      })
      .then(function(data) {
        if (!data.ok || !data.item) {
          alert('No se pudo cargar la gestion');
          return;
        }
        populateModal(data.item);
        showModal();
      })
      .catch(function(error) {
        alert('Error al cargar la gestion');
      });
  }
  function populateModal(item) {
    setText('rsm-view-entidad', item.cooperativa);
    setText('rsm-view-tipo', item.tipo);
    setText('rsm-view-canal', item.canal);
    setText('rsm-view-responsable', item.responsable);
    setText('rsm-view-fecha-inicio', formatDate(item.fecha_actividad));
    setText('rsm-view-fecha-fin', formatDate(item.fecha_finalizacion));
    setText('rsm-view-ticket', item.ticket_id ? 'Ticket #' + item.ticket_id : '—');
    var archivoEl = document.getElementById('rsm-view-archivo');
    if (archivoEl) {
      if (item.archivo_nombre && item.archivo_path) {
        var link = document.createElement('a');
        link.href = '/storage/' + item.archivo_path;
        link.textContent = item.archivo_nombre;
        link.target = '_blank';
        link.rel = 'noopener';
        archivoEl.textContent = '';
        archivoEl.appendChild(link);
      } else {
        archivoEl.textContent = '—';
      }
    }
    setText('rsm-view-descripcion', item.descripcion);
    setText('rsm-view-observaciones', item.observaciones);
    if (state.form) {
      state.form.action = '/redes/seguimiento/' + item.id;
      var redirectInput = state.form.querySelector('input[name="redirect_to"]');
      if (redirectInput) {
        redirectInput.value = window.location.pathname + window.location.search;
      }
      setValue('rsm-edit-cooperativa', item.id_cooperativa);
      setValue('rsm-edit-tipo', item.tipo);
      setValue('rsm-edit-canal', item.canal);
      setValue('rsm-edit-responsable', item.responsable_id);
      setValue('rsm-edit-fecha-inicio', item.fecha_actividad);
      setValue('rsm-edit-fecha-fin', item.fecha_finalizacion);
      setValue('rsm-edit-ticket', item.ticket_id);
      setValue('rsm-edit-descripcion', item.descripcion);
      setValue('rsm-edit-observaciones', item.observaciones);
    }
    switchToViewMode();
  }
  function showModal() {
    if (!state.modal) return;
    if (typeof state.modal.showModal === 'function') {
      state.modal.showModal();
    } else {
      state.modal.setAttribute('open', '');
    }
  }
  function closeModal() {
    if (!state.modal) return;
    if (typeof state.modal.close === 'function') {
      state.modal.close();
    } else {
      state.modal.removeAttribute('open');
    }
    state.currentId = null;
    state.isEditMode = false;
    if (state.form) {
      state.form.reset();
    }
    switchToViewMode();
  }
  function switchToViewMode() {
    state.isEditMode = false;
    if (elements.viewMode) {
      elements.viewMode.style.display = 'block';
    }
    if (elements.editMode) {
      elements.editMode.style.display = 'none';
    }
    if (elements.btnEdit) {
      elements.btnEdit.style.display = 'inline-flex';
    }
    if (elements.btnDelete) {
      elements.btnDelete.style.display = 'inline-flex';
    }
    if (elements.btnCancel) {
      elements.btnCancel.style.display = 'none';
    }
    if (elements.btnSave) {
      elements.btnSave.style.display = 'none';
    }
  }
  function switchToEditMode() {
    state.isEditMode = true;
    if (elements.viewMode) {
      elements.viewMode.style.display = 'none';
    }
    if (elements.editMode) {
      elements.editMode.style.display = 'block';
    }
    if (elements.btnEdit) {
      elements.btnEdit.style.display = 'none';
    }
    if (elements.btnDelete) {
      elements.btnDelete.style.display = 'none';
    }
    if (elements.btnCancel) {
      elements.btnCancel.style.display = 'inline-flex';
    }
    if (elements.btnSave) {
      elements.btnSave.style.display = 'inline-flex';
    }
  }
  function formatDate(dateString) {
    if (!dateString) return '—';
    var parts = dateString.split('-');
    if (parts.length === 3) {
      return parts[2] + '/' + parts[1] + '/' + parts[0];
    }
    return dateString;
  }
  function setText(elementId, value) {
    var element = document.getElementById(elementId);
    if (element) {
      element.textContent = value || '—';
    }
  }
  function setValue(elementId, value) {
    var element = document.getElementById(elementId);
    if (element) {
      element.value = value || '';
    }
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
