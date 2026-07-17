(function () {
  'use strict';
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
  var followupModal = document.getElementById('ticket-followup-modal');
  var followupOpenBtn = document.querySelector('[data-action="followup-open"]');
  var followupCloseButtons = followupModal ? followupModal.querySelectorAll('[data-action="followup-close"]') : [];
  var followupForm = followupModal ? followupModal.querySelector('form') : null;
  var followupStart = followupForm ? followupForm.querySelector('[name="fecha_inicio"]') : null;
  var followupEnd = followupForm ? followupForm.querySelector('[name="fecha_fin"]') : null;
  var followupEstado = followupForm ? followupForm.querySelector('[name="estado_gestion"]') : null;
  var followupEndField = followupForm ? followupForm.querySelector('[data-followup-end-field]') : null;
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
    if (!form) { return data; }
    var elements = form.elements;
    for (var i = 0; i < elements.length; i += 1) {
      var field = elements[i];
      if (!field.name) { continue; }
      if (field.type === 'submit') { continue; }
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
      if (!params[key]) { return; }
      pairs.push(encodeURIComponent(key) + '=' + encodeURIComponent(params[key]));
    });
    return pairs.join('&');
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
      var forceInterno = wrapper.getAttribute('data-ticket-force-interno') === 'true';
      var tiposData = {};
      try {
        var tiposAttr = wrapper.getAttribute('data-ticket-types');
        if (tiposAttr) {
          tiposData = JSON.parse(tiposAttr);
        }
      } catch (e) {
        console.error('Error parsing ticket types:', e);
      }
      function applyContext(context, preserveValues) {
        var normalized = forceInterno ? 'interno' : (context === 'externo' ? 'externo' : 'interno');
        if (contextInput) {
          contextInput.value = normalized;
        }
        wrapper.setAttribute('data-ticket-context', normalized);
        var isExternal = normalized === 'externo';
        internalFields.forEach(function (field) {
          field.hidden = isExternal;
          var select = field.querySelector('select, input');
          if (select) {
            if (isExternal) {
              select.disabled = true;
              select.removeAttribute('required');
            } else {
              select.disabled = false;
              if (field.hasAttribute('data-original-required') || select.getAttribute('data-original-required') === 'true') {
                select.required = true;
              }
            }
          }
        });
        externalFields.forEach(function (field) {
          field.hidden = !isExternal;
          var select = field.querySelector('select, input');
          if (select) {
            if (!isExternal) {
              select.disabled = true;
              select.removeAttribute('required');
            } else {
              select.disabled = false;
              if (field.hasAttribute('data-original-required') || select.getAttribute('data-original-required') === 'true') {
                select.required = true;
              }
            }
          }
        });
        tabs.forEach(function (tab) {
          var tabContext = tab.getAttribute('data-ticket-tab');
          var active = tabContext === normalized;
          tab.classList.toggle('is-active', active);
          tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        if (!preserveValues && deptSelect) {
          deptSelect.value = '';
          if (tipoSelect) {
            tipoSelect.innerHTML = '<option value="">Selecciona una categoría</option>';
          }
        }
      }
      tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
          var tabContext = tab.getAttribute('data-ticket-tab');
          applyContext(tabContext, false);
        });
      });
      if (deptSelect && tipoSelect) {
        deptSelect.addEventListener('change', function () {
          var deptId = deptSelect.value;
          tipoSelect.innerHTML = '<option value="">Selecciona una categoría</option>';
          if (deptId && tiposData[deptId]) {
            tiposData[deptId].forEach(function (tipo) {
              var opt = document.createElement('option');
              opt.value = tipo.id;
              opt.textContent = tipo.nombre;
              tipoSelect.appendChild(opt);
            });
          }
        });
      }
      wrapper.ticketFormController = {
        setContext: function (ctx, preserve) {
          applyContext(ctx, preserve === true);
        },
        setDepartment: function (deptId, tipoId) {
          if (deptSelect) {
            deptSelect.value = deptId || '';
            if (deptId && tipoSelect && tiposData[deptId]) {
              tipoSelect.innerHTML = '<option value="">Selecciona una categoría</option>';
              tiposData[deptId].forEach(function (tipo) {
                var opt = document.createElement('option');
                opt.value = tipo.id;
                opt.textContent = tipo.nombre;
                if (tipoId && String(tipo.id) === String(tipoId)) {
                  opt.selected = true;
                }
                tipoSelect.appendChild(opt);
              });
            }
          }
        },
        setTipo: function (tipoId) {
          if (tipoSelect && tipoId) {
            tipoSelect.value = tipoId;
          }
        }
      };
      var initialContext = wrapper.getAttribute('data-ticket-context') || 'interno';
      applyContext(initialContext, true);
    });
  }
  function setFormValues(form, fieldName, value) {
    if (!form) { return; }
    var field = form.querySelector('[name="' + fieldName + '"]');
    if (!field) { return; }
    if (field.tagName === 'SELECT') {
      var options = field.options;
      for (var i = 0; i < options.length; i += 1) {
        if (options[i].value === String(value)) {
          field.selectedIndex = i;
          return;
        }
      }
    } else {
      field.value = value;
    }
  }
  function populateEditForm(data, updateUrl) {
    if (!editForm) { return; }
    if (updateUrl) {
      editForm.setAttribute('action', updateUrl);
    }
    Object.keys(data).forEach(function (key) {
      var value = data[key];
      if (value === null || value === undefined) { return; }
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
  if (toast) {
    autoDismissToast();
  }
  function todayValue() {
    var now = new Date();
    var month = String(now.getMonth() + 1).padStart(2, '0');
    var day = String(now.getDate()).padStart(2, '0');
    return now.getFullYear() + '-' + month + '-' + day;
  }
  function syncFollowupEnd() {
    if (!followupEnd || !followupEstado) {
      return;
    }
    var estado = followupEstado.value;
    var isFinal = estado === 'Cerrado' || estado === 'Cancelado';
    if (isFinal) {
      if (followupEndField) {
        followupEndField.hidden = false;
      }
      followupEnd.disabled = false;
      if (!followupEnd.value) {
        followupEnd.value = todayValue();
      }
    } else {
      if (followupEndField) {
        followupEndField.hidden = true;
      }
      followupEnd.value = '';
      followupEnd.disabled = true;
    }
  }
  function validateFollowupDates() {
    if (!followupStart || !followupEnd || followupEnd.disabled || !followupEnd.value) {
      return true;
    }
    if (!followupStart.value) {
      return true;
    }
    var start = new Date(followupStart.value);
    var end = new Date(followupEnd.value);
    if (isNaN(start.getTime()) || isNaN(end.getTime())) {
      return true;
    }
    return end.getTime() >= start.getTime();
  }
  if (advancedToggle && advancedFields.length > 0) {
    var isAdvancedOpen = filtersGrid ? filtersGrid.getAttribute('data-advanced-default') === 'true' : false;
    var labelOpen = advancedToggle.querySelector('[data-label-open]');
    var labelClose = advancedToggle.querySelector('[data-label-close]');
    function toggleAdvanced() {
      isAdvancedOpen = !isAdvancedOpen;
      advancedToggle.setAttribute('aria-expanded', isAdvancedOpen ? 'true' : 'false');
      advancedFields.forEach(function (field) {
        if (isAdvancedOpen) {
          field.removeAttribute('hidden');
        } else {
          field.setAttribute('hidden', '');
        }
      });
      if (labelOpen && labelClose) {
        if (isAdvancedOpen) {
          labelOpen.setAttribute('hidden', '');
          labelClose.removeAttribute('hidden');
        } else {
          labelOpen.removeAttribute('hidden');
          labelClose.setAttribute('hidden', '');
        }
      }
    }
    advancedToggle.addEventListener('click', function (e) {
      e.preventDefault();
      toggleAdvanced();
    });
  }
  if (resetBtn && mainForm) {
    resetBtn.addEventListener('click', function (e) {
      e.preventDefault();
      mainForm.reset();
      window.location.href = '/cumplimiento/tickets';
    });
  }
  if (exportToggle && exportPanel) {
    exportToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var isOpen = exportToggle.getAttribute('aria-expanded') === 'true';
      exportToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
      if (isOpen) {
        exportPanel.setAttribute('hidden', '');
      } else {
        exportPanel.removeAttribute('hidden');
      }
    });
    document.addEventListener('click', function (e) {
      if (!exportMenu.contains(e.target)) {
        exportToggle.setAttribute('aria-expanded', 'false');
        exportPanel.setAttribute('hidden', '');
      }
    });
  }
  if (exportOptions.length > 0) {
    exportOptions.forEach(function (option) {
      option.addEventListener('click', function () {
        var format = option.getAttribute('data-export-option');
        if (!format) { return; }
        var filters = collectMainFilters();
        filters.formato = format;
        var query = buildQueryString(filters);
        window.location.href = '/cumplimiento/tickets/exportar?' + query;
        exportToggle.setAttribute('aria-expanded', 'false');
        exportPanel.setAttribute('hidden', '');
      });
    });
  }
  if (editModal && editForm && editButtons.length > 0) {
    editButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var card = btn.closest('[data-ticket]');
        if (!card) { return; }
        var dataAttr = card.getAttribute('data-ticket');
        if (!dataAttr) { return; }
        var ticket = {};
        try {
          ticket = JSON.parse(dataAttr);
        } catch (err) {
          console.error('Error parsing ticket data:', err);
          return;
        }
        var updateUrl = btn.getAttribute('data-update-url');
        populateEditForm(ticket, updateUrl);
        editModal.showModal();
      });
    });
    editCloseButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        editModal.close();
      });
    });
    editModal.addEventListener('click', function (e) {
      if (e.target === editModal) {
        editModal.close();
      }
    });
  }
  if (followupForm) {
    followupForm.addEventListener('submit', function (event) {
      if (!validateFollowupDates()) {
        event.preventDefault();
        alert('La fecha de finalización debe ser mayor o igual a la fecha de seguimiento.');
      }
    });
  }
  if (followupModal && followupOpenBtn) {
    followupOpenBtn.addEventListener('click', function () {
      followupModal.showModal();
      syncFollowupEnd();
    });
    followupCloseButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        followupModal.close();
        if (followupForm) {
          followupForm.reset();
          syncFollowupEnd();
        }
      });
    });
    followupModal.addEventListener('click', function (e) {
      if (e.target === followupModal) {
        followupModal.close();
        if (followupForm) {
          followupForm.reset();
          syncFollowupEnd();
        }
      }
    });
  }
  if (followupEstado) {
    followupEstado.addEventListener('change', syncFollowupEnd);
  }
  setupTicketForms();
})();
