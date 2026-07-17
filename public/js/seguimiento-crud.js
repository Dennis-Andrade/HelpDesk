(function () {
  'use strict';

  var state = {
    modal: null,
    modalForm: null,
    baseUrl: '',
    currentId: null,
    isEditMode: false
  };

  var elements = {
    viewMode: null,
    editMode: null,
    editButton: null,
    cancelButton: null,
    saveButton: null,
    closeButtons: null
  };

  function onDOMReady() {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initialize);
    } else {
      initialize();
    }
  }

  function initialize() {
    var modulePath = document.querySelector('[data-module-path]');
    if (!modulePath) {
      return;
    }
    state.baseUrl = modulePath.getAttribute('data-module-path');

    state.modal = document.getElementById('seguimiento-detail-modal');
    if (!state.modal) {
      return;
    }

    ensureModalClosed();

    cacheElements();

    setupEventListeners();

    autoDismissToast();
  }

  function ensureModalClosed() {
    if (!state.modal) return;

    if (typeof state.modal.close === 'function') {
      try {
        state.modal.close();
      } catch (e) {
      }
    }

    state.modal.removeAttribute('open');

    state.modal.style.display = 'none';
  }

  function cacheElements() {
    state.modalForm = document.getElementById('seguimiento-edit-form');
    elements.viewMode = document.getElementById('seguimiento-view-mode');
    elements.editMode = document.getElementById('seguimiento-edit-mode');
    elements.editButton = document.getElementById('seguimiento-edit-btn');
    elements.cancelButton = document.getElementById('seguimiento-cancel-btn');
    elements.saveButton = document.getElementById('seguimiento-save-btn');
    elements.closeButtons = document.querySelectorAll('[data-action="seguimiento-close"]');
  }

  function setupEventListeners() {
    setupItemClickListeners();

    setupModalButtonListeners();

    setupCloseListeners();

    setupDeleteButtonListeners();
  }

  function setupItemClickListeners() {
    var items = document.querySelectorAll('.seguimiento-list .seguimiento-item[data-id]');

    for (var i = 0; i < items.length; i++) {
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
      })(items[i]);
    }
  }

  function setupModalButtonListeners() {
    if (elements.editButton) {
      elements.editButton.addEventListener('click', function(event) {
        event.preventDefault();
        switchToEditMode();
      });
    }

    if (elements.cancelButton) {
      elements.cancelButton.addEventListener('click', function(event) {
        event.preventDefault();
        switchToViewMode();
      });
    }

    if (state.modalForm) {
      state.modalForm.addEventListener('submit', function(event) {
      });
    }
  }

  function setupCloseListeners() {
    if (elements.closeButtons) {
      for (var i = 0; i < elements.closeButtons.length; i++) {
        elements.closeButtons[i].addEventListener('click', function(event) {
          event.preventDefault();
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
  }

  function setupDeleteButtonListeners() {
    var deleteButtons = document.querySelectorAll('[data-action="seguimiento-delete"]');

    for (var i = 0; i < deleteButtons.length; i++) {
      (function(button) {
        button.addEventListener('click', function(event) {
          event.preventDefault();
          event.stopPropagation();

          var id = parseInt(button.getAttribute('data-id'), 10);
          if (id <= 0) {
            return;
          }

          if (!confirm('¿Está seguro de eliminar esta gestión? Esta acción no se puede deshacer.')) {
            return;
          }

          var form = document.createElement('form');
          form.method = 'POST';
          form.action = state.baseUrl + '/seguimiento/' + id + '/eliminar';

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

    fetch(state.baseUrl + '/seguimiento/' + id)
      .then(function(response) {
        if (!response.ok) {
          throw new Error('Error al obtener el detalle (HTTP ' + response.status + ')');
        }
        return response.text();
      })
      .then(function(text) {
        var data;
        try {
          data = JSON.parse(text);
        } catch (e) {
          console.error('Error al parsear JSON:', text.substring(0, 200));
          throw new Error('El servidor devolvió una respuesta inválida.');
        }

        if (!data.ok || !data.item) {
          alert('No se pudo cargar la gestión: ' + (data.errors ? data.errors.join(', ') : 'Error desconocido'));
          return;
        }

        populateModal(data.item);

        showModal();
      })
      .catch(function(error) {
        console.error('Error completo:', error);
        alert(error.message || 'Error al cargar la gestión');
      });
  }

  function populateModal(item) {
    setTextContent('view-cooperativa', item.cooperativa);
    setTextContent('view-tipo', item.tipo);
    setTextContent('view-canal', item.canal);
    setTextContent('view-responsable', item.responsable);
    setTextContent('view-fecha-inicio', formatDate(item.fecha_actividad));
    setTextContent('view-fecha-fin', formatDate(item.fecha_finalizacion));
    setTextContent('view-ticket', item.ticket_id ? 'Ticket #' + item.ticket_id : '—');
    setTextContent('view-archivo', item.archivo_nombre);
    setTextContent('view-descripcion', item.descripcion);
    setTextContent('view-observaciones', item.observaciones);

    if (state.modalForm) {
      state.modalForm.action = state.baseUrl + '/seguimiento/' + item.id;

      var redirectInput = state.modalForm.querySelector('input[name="redirect_to"]');
      if (redirectInput) {
        redirectInput.value = window.location.pathname + window.location.search;
      }

      setInputValue('edit-id-cooperativa', item.id_cooperativa);
      setInputValue('edit-tipo', item.tipo);
      setInputValue('edit-canal', item.canal);
      setInputValue('edit-responsable-id', item.responsable_id);
      setInputValue('edit-fecha-inicio', item.fecha_actividad);
      setInputValue('edit-fecha-fin', item.fecha_finalizacion);
      setInputValue('edit-ticket-id', item.ticket_id);
      setInputValue('edit-descripcion', item.descripcion);
      setInputValue('edit-observaciones', item.observaciones);
    }

    switchToViewMode();
  }

  function showModal() {
    if (!state.modal) return;

    state.modal.style.display = '';

    if (typeof state.modal.showModal === 'function') {
      try {
        state.modal.showModal();
      } catch (e) {
        state.modal.setAttribute('open', '');
      }
    } else {
      state.modal.setAttribute('open', '');
      state.modal.style.display = 'flex';
    }
  }

  function closeModal() {
    if (!state.modal) return;

    if (typeof state.modal.close === 'function') {
      try {
        state.modal.close();
      } catch (e) {
      }
    }

    state.modal.removeAttribute('open');

    state.modal.style.display = 'none';

    state.currentId = null;
    state.isEditMode = false;

    if (state.modalForm) {
      state.modalForm.reset();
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
    if (elements.editButton) {
      elements.editButton.style.display = 'inline-flex';
    }
    if (elements.cancelButton) {
      elements.cancelButton.style.display = 'none';
    }
    if (elements.saveButton) {
      elements.saveButton.style.display = 'none';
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
    if (elements.editButton) {
      elements.editButton.style.display = 'none';
    }
    if (elements.cancelButton) {
      elements.cancelButton.style.display = 'inline-flex';
    }
    if (elements.saveButton) {
      elements.saveButton.style.display = 'inline-flex';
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

  function setTextContent(elementId, value) {
    var element = document.getElementById(elementId);
    if (element) {
      element.textContent = value || '—';
    }
  }

  function setInputValue(elementId, value) {
    var element = document.getElementById(elementId);
    if (element) {
      element.value = value || '';
    }
  }

  function autoDismissToast() {
    var toast = document.getElementById('ent-toast');
    if (!toast) return;
    if (!toast.textContent || toast.textContent.trim() === '') return;

    setTimeout(function() {
      toast.style.transition = 'opacity .35s ease';
      toast.style.opacity = '0';

      setTimeout(function() {
        if (toast && toast.parentNode) {
          toast.parentNode.removeChild(toast);
        }
      }, 420);
    }, 5000);
  }

  onDOMReady();
})();
