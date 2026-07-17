(function () {
  'use strict';
  var modal = document.getElementById('tickets-all-modal');
  var openBtn = document.querySelector('[data-action="tickets-open-all"]');
  var closeBtn = modal ? modal.querySelector('[data-action="tickets-close-all"]') : null;
  var filtersForm = modal ? modal.querySelector('[data-role="tickets-all-filters"]') : null;
  var resultsContainer = modal ? modal.querySelector('[data-role="tickets-all-results"]') : null;
  var toast = document.getElementById('ent-toast');
  var mainForm = document.querySelector('[data-role="tickets-filter-form"]');
  var advancedToggle = document.querySelector('[data-action="tickets-toggle-advanced"]');
  var advancedFields = document.querySelectorAll('[data-advanced-field]');
  var filtersGrid = document.querySelector('[data-filters-grid]');
  var resetBtn = document.querySelector('[data-action="tickets-reset"]');
  var exportMenu = document.querySelector('[data-role="tickets-export-menu"]');
  var exportToggle = exportMenu ? exportMenu.querySelector('[data-action="tickets-export-toggle"]') : null;
  var exportPanel = exportMenu ? exportMenu.querySelector('[data-export-panel]') : null;
  var exportOptions = exportPanel ? exportPanel.querySelectorAll('[data-export-option]') : [];
  var editModal = document.getElementById('ticket-edit-modal');
  var editForm = editModal ? editModal.querySelector('[data-ticket-edit-form]') : null;
  var editButtons = document.querySelectorAll('[data-ticket-edit]');
  var editCloseButtons = editModal ? editModal.querySelectorAll('[data-action="ticket-edit-close"]') : [];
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
    }, 5200);
  }
  function serializeForm(form) {
    var data = {};
    if (!form) {
      return data;
    }
    var elements = form.elements;
    for (var i = 0; i < elements.length; i += 1) {
      var field = elements[i];
      if (!field.name) {
        continue;
      }
      if (field.type === 'submit') {
        continue;
      }
      data[field.name] = field.value || '';
    }
    return data;
  }
  function collectMainFilters() {
    return serializeForm(mainForm);
  }
  function buildQueryString(params) {
    var pairs = [];
    Object.keys(params).forEach(function (key) {
      if (!params[key]) {
        return;
      }
      pairs.push(encodeURIComponent(key) + '=' + encodeURIComponent(params[key]));
    });
    return pairs.join('&');
  }
  function renderPlaceholder(message) {
    if (!resultsContainer) { return; }
    resultsContainer.innerHTML = '';
    var box = document.createElement('div');
    box.className = 'tickets-all-placeholder';
    var icon = document.createElement('span');
    icon.className = 'material-symbols-outlined';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = 'dashboard_customize';
    var text = document.createElement('p');
    text.textContent = message;
    box.appendChild(icon);
    box.appendChild(text);
    resultsContainer.appendChild(box);
  }
  function renderTable(items) {
    if (!resultsContainer) { return; }
    resultsContainer.innerHTML = '';
    if (!items || !items.length) {
      renderPlaceholder('No se encontraron tickets con los filtros aplicados.');
      return;
    }
    var table = document.createElement('table');
    table.className = 'tickets-all-table';
    var thead = document.createElement('thead');
    thead.innerHTML = '' +
      '<tr>' +
        '<th>Código</th>' +
        '<th>Asunto</th>' +
        '<th>Módulo</th>' +
        '<th>Prioridad</th>' +
        '<th>Estado</th>' +
        '<th>Cooperativa</th>' +
        '<th>Apertura</th>' +
      '</tr>';
    table.appendChild(thead);
    var tbody = document.createElement('tbody');
    items.forEach(function (item) {
      if (!item) { return; }
      var tr = document.createElement('tr');
      var apertura = item.fecha_apertura ? new Date(item.fecha_apertura) : null;
      var fecha = apertura && !isNaN(apertura.getTime())
        ? apertura.toLocaleString('es-EC', { hour12: false })
        : '';
      tr.innerHTML = '' +
        '<td>' + (item.codigo || '') + '</td>' +
        '<td><strong>' + (item.asunto || '') + '</strong><br><small>' + (item.solicitante || '—') + '</small></td>' +
        '<td>' + (item.modulo || '') + '</td>' +
        '<td>' + (item.prioridad || '') + '</td>' +
        '<td>' + (item.estado || '') + '</td>' +
        '<td>' + (item.cooperativa || '—') + '</td>' +
        '<td>' + fecha + '</td>';
      tbody.appendChild(tr);
    });
    table.appendChild(tbody);
    resultsContainer.appendChild(table);
  }
  function loadTickets() {
    if (!filtersForm) { return; }
    var params = serializeForm(filtersForm);
    var query = Object.keys(params).map(function (key) {
      var value = params[key];
      if (!value) { return null; }
      return encodeURIComponent(key) + '=' + encodeURIComponent(value);
    }).filter(Boolean).join('&');
    var url = '/sistemas/tickets/resumen' + (query ? '?' + query : '');
    renderPlaceholder('Cargando tickets...');
    fetch(url, { headers: { 'Accept': 'application/json' } })
      .then(function (response) {
        if (!response.ok) {
          throw new Error('Error de red');
        }
        return response.json();
      })
      .then(function (payload) {
        if (!payload || payload.ok !== true || !Array.isArray(payload.items)) {
          renderPlaceholder('No fue posible cargar los tickets.');
          return;
        }
        renderTable(payload.items);
      })
      .catch(function () {
        renderPlaceholder('No fue posible cargar los tickets.');
      });
  }
  function openModal() {
    if (!modal || typeof modal.showModal !== 'function') {
      window.location.href = '/sistemas/tickets/resumen';
      return;
    }
    if (!modal.open) {
      modal.showModal();
    }
    loadTickets();
  }
  function closeModal() {
    if (!modal) { return; }
    if (modal.open) {
      modal.close();
    }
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
  function setupTicketForms() {
    var wrappers = document.querySelectorAll('.ticket-form');
    wrappers.forEach(function (wrapper) {
      if (!wrapper) { return; }
      var tabs = wrapper.querySelectorAll('[data-ticket-tab]');
      var contextInput = wrapper.querySelector('[data-ticket-context-input]');
      var deptSelect = wrapper.querySelector('[data-ticket-destino]');
      var tipoSelect = wrapper.querySelector('[data-ticket-destino-tipo]');
      var internalFields = wrapper.querySelectorAll('[data-ticket-internal-field]');
      var externalFields = wrapper.querySelectorAll('[data-ticket-external-field]');
      var categoriaSelect = wrapper.querySelector('#ticket-categoria');
      var rawTypes = wrapper.getAttribute('data-ticket-types') || '{}';
      var forceInterno = wrapper.getAttribute('data-ticket-force-interno') === 'true';
      var typesMap = {};
      try {
        typesMap = JSON.parse(rawTypes);
      } catch (err) {
        typesMap = {};
      }
      function buildPlaceholderOption() {
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Selecciona una categoría';
        return placeholder;
      }
      function updateTipoOptions(deptId, presetValue) {
        if (!tipoSelect) { return; }
        var list = [];
        var key = deptId ? String(deptId) : '';
        if (key && typesMap) {
          list = typesMap[key] || typesMap[parseInt(key, 10)] || [];
        }
        tipoSelect.innerHTML = '';
        tipoSelect.appendChild(buildPlaceholderOption());
        if (Array.isArray(list) && list.length) {
          list.forEach(function (item) {
            if (!item || !item.id || !item.nombre) { return; }
            var option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.nombre;
            tipoSelect.appendChild(option);
          });
          tipoSelect.disabled = false;
          if (presetValue) {
            tipoSelect.value = String(presetValue);
          }
        } else {
          tipoSelect.disabled = true;
          tipoSelect.value = '';
        }
      }
      function toggleFieldGroup(list, visible) {
        if (!list || !list.length) {
          return;
        }
        Array.prototype.forEach.call(list, function (node) {
          if (!node) { return; }
          node.hidden = !visible;
        });
      }
      function applyContext(ctx, preserveValues) {
        var normalized = forceInterno ? 'interno' : (ctx === 'externo' ? 'externo' : 'interno');
        if (contextInput) {
          contextInput.value = normalized;
        }
        var isExternal = normalized === 'externo';
        toggleFieldGroup(internalFields, !isExternal);
        toggleFieldGroup(externalFields, isExternal);
        if (categoriaSelect) {
          categoriaSelect.disabled = isExternal;
          categoriaSelect.required = !isExternal;
          if (isExternal && preserveValues !== true) {
            categoriaSelect.value = '';
          }
        }
        if (deptSelect) {
          deptSelect.required = isExternal;
          deptSelect.disabled = !isExternal;
          if (!isExternal && preserveValues !== true) {
            deptSelect.value = '';
          }
        }
        if (tipoSelect) {
          tipoSelect.required = isExternal;
          if (!isExternal) {
            tipoSelect.disabled = true;
          }
          if (!isExternal && preserveValues !== true) {
            updateTipoOptions('', '');
          } else if (isExternal && deptSelect && deptSelect.value) {
            updateTipoOptions(deptSelect.value, tipoSelect.value || '');
          } else if (isExternal) {
            updateTipoOptions('', '');
          }
        }
        tabs.forEach(function (tab) {
          var tabContext = tab.getAttribute('data-ticket-tab');
          var active = tabContext === normalized;
          tab.classList.toggle('is-active', active);
          tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
      }
      if (!forceInterno) {
        tabs.forEach(function (tab) {
          tab.addEventListener('click', function () {
            var tabContext = tab.getAttribute('data-ticket-tab');
            applyContext(tabContext, false);
          });
        });
      }
      if (deptSelect) {
        deptSelect.addEventListener('change', function () {
          updateTipoOptions(deptSelect.value, '');
        });
      }
      wrapper.ticketFormController = {
        setContext: function (ctx, preserve) {
          applyContext(ctx, preserve === true);
        },
        setDepartment: function (value, selected) {
          if (!deptSelect) { return; }
          deptSelect.value = value || '';
          if (value) {
            updateTipoOptions(value, selected || '');
          } else {
            updateTipoOptions('', '');
          }
        },
        setTipo: function (value) {
          if (!tipoSelect || tipoSelect.disabled) { return; }
          tipoSelect.value = value || '';
        }
      };
      applyContext(contextInput ? contextInput.value : 'interno', true);
      if (deptSelect && deptSelect.value) {
        updateTipoOptions(deptSelect.value, tipoSelect ? tipoSelect.value : '');
      } else if (tipoSelect) {
        updateTipoOptions('', '');
      }
    });
  }
  function formatDateForInput(value) {
    if (!value) {
      return '';
    }
    var normalized = value.replace(' ', 'T');
    if (normalized.length >= 16) {
      return normalized.slice(0, 16);
    }
    return normalized;
  }
  function setFormValues(form, name, value) {
    if (!form) { return; }
    var fields = form.querySelectorAll('[name="' + name + '"]');
    if (!fields.length) { return; }
    fields.forEach(function (field) {
      field.value = value === null || typeof value === 'undefined' ? '' : value;
    });
  }
  function populateEditForm(data, actionUrl) {
    if (!editForm || !data) { return; }
    if (actionUrl) {
      editForm.setAttribute('action', actionUrl);
    }
    Object.keys(data).forEach(function (key) {
      var value = data[key];
      if (value === null || value === undefined) { return; }
      if (key === 'fecha_apertura' || key === 'fecha_cierre') {
        value = formatDateForInput(value);
      }
      setFormValues(editForm, key, value);
    });
    var context = (data.destino_departamento_id && data.destino_departamento_id > 0) ? 'externo' : 'interno';
    var wrapper = editForm.querySelector('.ticket-form');
    if (wrapper && wrapper.ticketFormController) {
      wrapper.ticketFormController.setContext(context, true);
      if (context === 'externo') {
        var depto = data.destino_departamento_id ? String(data.destino_departamento_id) : '';
        var tipo = data.destino_tipo_id ? String(data.destino_tipo_id) : '';
        wrapper.ticketFormController.setDepartment(depto, tipo);
        wrapper.ticketFormController.setTipo(tipo);
      } else {
        wrapper.ticketFormController.setDepartment('');
      }
    }
  }
  function openEditModal(button) {
    if (!editModal || !editForm || !button) { return; }
    var container = button.closest('[data-ticket]');
    if (!container) { return; }
    var payloadRaw = container.getAttribute('data-ticket');
    if (!payloadRaw) { return; }
    var data;
    try {
      data = JSON.parse(payloadRaw);
    } catch (err) {
      return;
    }
    populateEditForm(data, button.getAttribute('data-update-url'));
    if (typeof editModal.showModal === 'function') {
      editModal.showModal();
    }
  }
  function closeEditModal() {
    if (!editModal) { return; }
    if (typeof editModal.close === 'function' && editModal.open) {
      editModal.close();
    }
    if (editForm) {
      editForm.reset();
      var wrapper = editForm.querySelector('.ticket-form');
      if (wrapper && wrapper.ticketFormController) {
        wrapper.ticketFormController.setContext('interno', false);
        wrapper.ticketFormController.setDepartment('');
      }
    }
  }
  function setAdvancedVisibility(visible) {
    if (advancedFields && advancedFields.length) {
      advancedFields.forEach(function (field) {
        if (!field) { return; }
        field.hidden = !visible;
      });
    }
    if (filtersGrid) {
      filtersGrid.classList.toggle('is-advanced-open', visible);
    }
    if (advancedToggle) {
      advancedToggle.setAttribute('aria-expanded', visible ? 'true' : 'false');
      var openLabel = advancedToggle.querySelector('[data-label-open]');
      var closeLabel = advancedToggle.querySelector('[data-label-close]');
      if (openLabel) {
        openLabel.hidden = visible;
      }
      if (closeLabel) {
        closeLabel.hidden = !visible;
      }
    }
  }
  function setupAdvancedFilters() {
    if (advancedFields && advancedFields.length) {
      var initial = filtersGrid && filtersGrid.getAttribute('data-advanced-default') === 'true';
      setAdvancedVisibility(initial);
    }
    if (advancedToggle) {
      advancedToggle.addEventListener('click', function () {
        var expanded = advancedToggle.getAttribute('aria-expanded') === 'true';
        setAdvancedVisibility(!expanded);
      });
    }
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        window.location.href = '/sistemas/tickets';
      });
    }
  }
  function closeExportMenu() {
    if (!exportPanel || exportPanel.hidden) {
      return;
    }
    exportPanel.hidden = true;
    if (exportToggle) {
      exportToggle.setAttribute('aria-expanded', 'false');
    }
  }
  function openExportMenu() {
    if (!exportPanel) {
      return;
    }
    exportPanel.hidden = false;
    if (exportToggle) {
      exportToggle.setAttribute('aria-expanded', 'true');
    }
  }
  function toggleExportMenu() {
    if (!exportPanel) { return; }
    if (exportPanel.hidden) {
      openExportMenu();
    } else {
      closeExportMenu();
    }
  }
  function handleExport(format) {
    var values = collectMainFilters();
    values.formato = format;
    var query = buildQueryString(values);
    window.location.href = '/sistemas/tickets/exportar' + (query ? '?' + query : '');
    closeExportMenu();
  }
  autoDismissToast();
  setupTicketForms();
  setupAdvancedFilters();
  if (openBtn) {
    openBtn.addEventListener('click', function (event) {
      event.preventDefault();
      openModal();
    });
  }
  if (closeBtn) {
    closeBtn.addEventListener('click', function (event) {
      event.preventDefault();
      closeModal();
    });
  }
  if (modal) {
    modal.addEventListener('cancel', function (event) {
      event.preventDefault();
      closeModal();
    });
  }
  if (filtersForm) {
    filtersForm.addEventListener('submit', function (event) {
      event.preventDefault();
      loadTickets();
    });
  }
  if (exportToggle) {
    exportToggle.addEventListener('click', function (event) {
      event.preventDefault();
      toggleExportMenu();
    });
  }
  if (exportOptions && exportOptions.length) {
    Array.prototype.forEach.call(exportOptions, function (option) {
      option.addEventListener('click', function (event) {
        event.preventDefault();
        var format = option.getAttribute('data-export-option') || 'xlsx';
        handleExport(format);
      });
    });
  }
  if (exportMenu) {
    document.addEventListener('click', function (event) {
      if (exportMenu.contains(event.target)) {
        return;
      }
      closeExportMenu();
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeExportMenu();
      }
    });
  }
  if (editButtons.length) {
    Array.prototype.forEach.call(editButtons, function (button) {
      button.addEventListener('click', function (event) {
        event.preventDefault();
        openEditModal(button);
      });
    });
  }
  if (editCloseButtons.length) {
    Array.prototype.forEach.call(editCloseButtons, function (button) {
      button.addEventListener('click', function (event) {
        event.preventDefault();
        closeEditModal();
      });
    });
  }
  if (editModal) {
    editModal.addEventListener('cancel', function (event) {
      event.preventDefault();
      closeEditModal();
    });
  }
  setupBackdropClose(modal, closeModal);
  setupBackdropClose(editModal, closeEditModal);
})();
