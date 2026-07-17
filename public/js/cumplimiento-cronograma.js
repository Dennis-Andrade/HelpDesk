(function () {
  'use strict';
  function ready(fn) {
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }
  function formatDate(value) {
    if (!value) { return 'Sin registro'; }
    var date = new Date(value);
    if (Number.isNaN(date.getTime())) {
      return value;
    }
    var day = String(date.getDate()).padStart(2, '0');
    var month = String(date.getMonth() + 1).padStart(2, '0');
    var year = date.getFullYear();
    return day + '/' + month + '/' + year;
  }
  function setupExportMenu() {
    var toggleBtn = document.querySelector('[data-action="cronograma-export-toggle"]');
    var panel = document.querySelector('[data-role="cronograma-export-menu"] [data-export-panel]');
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
      if (!event.target.closest('[data-role="cronograma-export-menu"]')) {
        panel.setAttribute('hidden', '');
        toggleBtn.setAttribute('aria-expanded', 'false');
      }
    });
    var options = panel.querySelectorAll('[data-export-option]');
    for (var i = 0; i < options.length; i += 1) {
      options[i].addEventListener('click', function (event) {
        var format = event.currentTarget.getAttribute('data-export-option');
        var searchParams = window.location.search;
        var baseUrl = '/cumplimiento/cronograma/exportar';
        if (searchParams && searchParams.length > 1) {
          window.location.href = baseUrl + searchParams + '&format=' + format;
        } else {
          window.location.href = baseUrl + '?format=' + format;
        }
      });
    }
  }
  function setupModal() {
    var modal = document.getElementById('cronograma-modal');
    if (!modal) { return; }
    var closeButtons = modal.querySelectorAll('[data-cronograma-close]');
    var cards = document.querySelectorAll('[data-cronograma-id]');
    var view = document.getElementById('cronograma-view');
    var editForm = document.getElementById('cronograma-edit-form');
    var actionsView = document.getElementById('cronograma-actions-view');
    var actionsEdit = document.getElementById('cronograma-actions-edit');
    var editBtn = modal.querySelector('[data-cronograma-edit]');
    var cancelBtn = modal.querySelector('[data-cronograma-cancel]');
    var deleteForm = modal.querySelector('[data-cronograma-delete-form]');
    var redirectInput = modal.querySelector('[data-cronograma-redirect]');
    var fields = {
      title: document.getElementById('cronograma-modal-title'),
      subtitle: document.getElementById('cronograma-modal-subtitle'),
      entity: document.getElementById('cronograma-entity'),
      ticket: document.getElementById('cronograma-ticket'),
      responsable: document.getElementById('cronograma-responsable'),
      descripcion: document.getElementById('cronograma-descripcion'),
      observaciones: document.getElementById('cronograma-observaciones'),
      estado: document.getElementById('cronograma-estado'),
      prioridad: document.getElementById('cronograma-prioridad'),
      categoria: document.getElementById('cronograma-categoria'),
      servicios: document.getElementById('cronograma-servicios'),
      fecha: document.getElementById('cronograma-fecha')
    };
    var estadoLabels = {
      'Nuevo': 'Registrado',
      'En progreso': 'En ejecución',
      'Cerrado': 'Finalizado'
    };
    var prioridadLabels = {
      'Bajo': 'Operativa',
      'Medio': 'Media',
      'Alto': 'Prioritaria',
      'Crítico': 'Estratégica'
    };
    function mapEstado(value) {
      return estadoLabels[value] || value;
    }
    function mapPrioridad(value) {
      return prioridadLabels[value] || value;
    }
    function setText(node, value) {
      if (!node) { return; }
      node.textContent = value && String(value).trim() !== '' ? String(value).trim() : '—';
    }
    function openModal() {
      modal.setAttribute('aria-hidden', 'false');
      modal.classList.add('is-open');
      document.documentElement.style.overflow = 'hidden';
    }
    function closeModal() {
      modal.setAttribute('aria-hidden', 'true');
      modal.classList.remove('is-open');
      document.documentElement.style.overflow = '';
      setViewMode();
    }
    function setViewMode() {
      if (view) { view.hidden = false; }
      if (editForm) { editForm.hidden = true; }
      if (actionsView) { actionsView.hidden = false; }
      if (actionsEdit) { actionsEdit.hidden = true; }
    }
    function setEditMode() {
      if (view) { view.hidden = true; }
      if (editForm) { editForm.hidden = false; }
      if (actionsView) { actionsView.hidden = true; }
      if (actionsEdit) { actionsEdit.hidden = false; }
    }
    function fillForm(item) {
      if (!editForm) { return; }
      editForm.action = '/cumplimiento/cronograma/' + item.id;
      if (redirectInput) {
        redirectInput.value = window.location.pathname + window.location.search;
      }
      if (deleteForm) {
        deleteForm.action = '/cumplimiento/cronograma/' + item.id + '/eliminar';
        var deleteRedirect = deleteForm.querySelector('input[name="redirect_to"]');
        if (deleteRedirect) {
          deleteRedirect.value = window.location.pathname + window.location.search;
        }
      }
      if (editForm.querySelector('[name="asunto"]')) {
        editForm.querySelector('[name="asunto"]').value = item.asunto || '';
      }
      if (editForm.querySelector('[name="descripcion"]')) {
        editForm.querySelector('[name="descripcion"]').value = item.descripcion || '';
      }
      if (editForm.querySelector('[name="observaciones"]')) {
        editForm.querySelector('[name="observaciones"]').value = item.observaciones || '';
      }
      if (editForm.querySelector('[name="categoria"]')) {
        editForm.querySelector('[name="categoria"]').value = item.categoria || '';
      }
      if (editForm.querySelector('[name="prioridad"]')) {
        editForm.querySelector('[name="prioridad"]').value = item.prioridad || '';
      }
      if (editForm.querySelector('[name="estado"]')) {
        editForm.querySelector('[name="estado"]').value = item.estado || '';
      }
      if (editForm.querySelector('[name="responsable_id"]')) {
        editForm.querySelector('[name="responsable_id"]').value = item.responsable_id || '';
      }
    }
    function fillView(item) {
      setText(fields.title, item.asunto || 'Cronograma');
      setText(fields.subtitle, item.entidad_nombre || '');
      setText(fields.entity, item.entidad_nombre || 'Sin entidad');
      setText(fields.ticket, item.codigo || 'Sin código');
      setText(fields.responsable, item.responsable_nombre || 'Sin asignar');
      setText(fields.descripcion, item.descripcion || 'Sin descripción');
      setText(fields.observaciones, item.observaciones || 'Sin observaciones');
      setText(fields.estado, mapEstado(item.estado || 'Sin estado'));
      setText(fields.prioridad, mapPrioridad(item.prioridad || 'Sin prioridad'));
      setText(fields.categoria, item.categoria || 'Sin categoría');
      renderServicios(fields.servicios, item.servicios || []);
      setText(fields.fecha, formatDate(item.fecha_apertura || item.created_at));
    }
    function renderServicios(target, servicios) {
      if (!target) {
        return;
      }
      while (target.firstChild) {
        target.removeChild(target.firstChild);
      }
      if (!servicios || !servicios.length) {
        target.textContent = 'Sin servicios';
        return;
      }
      var list = document.createElement('ul');
      list.className = 'cronograma-servicios-list';
      servicios.forEach(function (svc) {
        var item = document.createElement('li');
        var nombre = svc && svc.nombre ? String(svc.nombre) : 'Servicio';
        var precio = svc && typeof svc.precio === 'number' ? formatMoney(svc.precio) : '';
        item.textContent = precio !== '' ? (nombre + ' · ' + precio) : nombre;
        list.appendChild(item);
      });
      target.appendChild(list);
    }
    function formatMoney(value) {
      if (typeof value !== 'number' || isNaN(value)) {
        return '';
      }
      return '$' + value.toFixed(2);
    }
    function fetchItem(id) {
      return fetch('/cumplimiento/cronograma/' + id, {
        headers: { 'Accept': 'application/json' }
      })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('network');
          }
          return response.json();
        })
        .then(function (payload) {
          if (!payload || payload.ok !== true || !payload.item) {
            throw new Error('payload');
          }
          return payload.item;
        });
    }
    cards.forEach(function (card) {
      card.style.cursor = 'pointer';
      card.addEventListener('click', function () {
        var id = parseInt(card.getAttribute('data-cronograma-id'), 10);
        if (!id) { return; }
        fetchItem(id)
          .then(function (item) {
            fillView(item);
            fillForm(item);
            openModal();
          })
          .catch(function () {
            openModal();
          });
      });
    });
    if (editBtn) {
      editBtn.addEventListener('click', function () {
        setEditMode();
      });
    }
    if (cancelBtn) {
      cancelBtn.addEventListener('click', function () {
        setViewMode();
      });
    }
    closeButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        closeModal();
      });
    });
  }
  ready(function () {
    setupExportMenu();
    setupModal();
  });
})();
