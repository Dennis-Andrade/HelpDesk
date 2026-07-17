(function () {
  'use strict';
  var IVA_RATE = 0.15;
  var IVA_PERCENT_DEFAULT = 15;
  function toNumber(value) {
    if (value === null || value === undefined) {
      return 0;
    }
    var str = String(value).replace(/,/g, '.');
    var num = parseFloat(str);
    return isNaN(num) ? 0 : num;
  }
  function format(value) {
    return Number.isFinite(value) ? value.toFixed(2) : '';
  }
  function todayIso() {
    var d = new Date();
    var month = String(d.getMonth() + 1).padStart(2, '0');
    var day = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + month + '-' + day;
  }
  function periodoLabel(dateValue) {
    var months = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    var date = dateValue instanceof Date ? dateValue : null;
    if (!date) {
      var parts = String(dateValue || '').split('-');
      if (parts.length === 3) {
        var y = parseInt(parts[0], 10);
        var m = parseInt(parts[1], 10);
        var d = parseInt(parts[2], 10);
        if (!isNaN(y) && !isNaN(m)) {
          date = new Date(y, Math.max(0, m - 1), isNaN(d) ? 1 : d);
        }
      }
    }
    if (!date || isNaN(date.getTime())) {
      date = new Date();
    }
    return months[date.getMonth()] + ' ' + date.getFullYear();
  }
  function showToast(message, variant) {
    var toast = document.getElementById('ent-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'ent-toast';
      toast.className = 'ent-toast';
      document.body.appendChild(toast);
    }
    toast.textContent = message || '';
    toast.style.background = variant === 'error' ? '#dc2626' : '';
    toast.style.opacity = '1';
    toast.style.display = 'block';
    setTimeout(function () {
      toast.style.transition = 'opacity .3s ease';
      toast.style.opacity = '0';
      setTimeout(function () {
        if (toast && toast.parentNode) {
          toast.parentNode.removeChild(toast);
        }
      }, 320);
    }, 3800);
  }
  function populateHistorialStates(select) {
    if (!select) { return; }
    var states = Array.isArray(window.contabHistorialEstados) ? window.contabHistorialEstados : [];
    select.innerHTML = '';
    states.forEach(function (state) {
      var option = document.createElement('option');
      option.value = state;
      option.textContent = state.charAt(0).toUpperCase() + state.slice(1);
      select.appendChild(option);
    });
  }
  function setupContractForms() {
    var forms = document.querySelectorAll('[data-contrato-form]');
    forms.forEach(function (form) {
      var baseInput = form.querySelector('[data-contract-base]');
      var ivaInput = form.querySelector('[data-contract-iva]');
      var ivaRateInput = form.querySelector('[data-contract-iva-rate]');
      var totalInput = form.querySelector('[data-contract-total]');
      function ensureRate() {
        if (!ivaRateInput) {
          return IVA_RATE;
        }
        var raw = ivaRateInput.value;
        var percent = toNumber(raw);
        if (raw === '') {
          percent = IVA_RATE * 100;
        }
        if (percent < 0) {
          percent = 0;
        }
        if (percent > 100) {
          percent = 100;
        }
        return percent / 100;
      }
      function recalc(forceIva) {
        var base = toNumber(baseInput ? baseInput.value : 0);
        if (base <= 0) {
          if (forceIva && ivaInput) {
            ivaInput.value = '';
          }
          if (totalInput) {
            totalInput.value = '';
          }
          return;
        }
        if (forceIva && ivaInput) {
          var rate = ensureRate();
          ivaInput.value = format(base * rate);
        }
        if (totalInput) {
          var ivaValue = toNumber(ivaInput ? ivaInput.value : 0);
          totalInput.value = format(base + ivaValue);
        }
      }
      if (baseInput) {
        baseInput.addEventListener('input', function () { recalc(true); });
        baseInput.addEventListener('change', function () { recalc(true); });
      }
      if (ivaRateInput) {
        ivaRateInput.addEventListener('input', function () { recalc(true); });
        ivaRateInput.addEventListener('change', function () { recalc(true); });
        clampNonNegative(ivaRateInput, function () { recalc(true); });
      }
      if (ivaInput) {
        ivaInput.addEventListener('input', function () { recalc(false); });
        ivaInput.addEventListener('change', function () { recalc(false); });
      }
      recalc(true);
      var chipInputs = Array.prototype.slice.call(form.querySelectorAll('.chip input[type="checkbox"]'));
      var activeToggle = form.querySelector('[data-contract-active]');
      if (activeToggle) {
        var wrapper = activeToggle.closest('.switch-toggle');
        var syncActive = function () {
          if (wrapper) {
            wrapper.classList.toggle('is-active', activeToggle.checked);
          }
        };
        activeToggle.addEventListener('change', syncActive);
        syncActive();
      }
      var servicesMeta = form.querySelector('[data-services-meta]');
      var sicServiceId = servicesMeta ? parseInt(servicesMeta.getAttribute('data-service-sic'), 10) : 0;
      var matrixServiceId = servicesMeta ? parseInt(servicesMeta.getAttribute('data-service-matrix'), 10) : 0;
      var presetLicensesActive = servicesMeta ? servicesMeta.getAttribute('data-licenses-active') === '1' : false;
      var licenseServiceIds = [];
      if (sicServiceId) {
        licenseServiceIds.push(sicServiceId);
      }
      if (matrixServiceId && licenseServiceIds.indexOf(matrixServiceId) === -1) {
        licenseServiceIds.push(matrixServiceId);
      }
      var licenseNodes = form.querySelectorAll('[data-licenses-only]');
      var licGratisInput = form.querySelector('[data-sic-licencias-gratis]');
      var licExtraInput = form.querySelector('[data-sic-licencias-extra]');
      var licTotalInput = form.querySelector('[data-sic-licencias-total]');
      var valorIndividualInput = form.querySelector('[data-sic-valor-individual]');
      var valorGrupalInput = form.querySelector('[data-sic-valor-grupal]');
      var licensesActive = presetLicensesActive;
      function parseIntValue(field) {
        if (!field) {
          return 0;
        }
        var parsed = parseInt(field.value, 10);
        return isNaN(parsed) || parsed < 0 ? 0 : parsed;
      }
      function clampNonNegative(field, onAdjust) {
        if (!field) {
          return;
        }
        field.addEventListener('change', function () {
          var numeric = toNumber(field.value);
          if (numeric < 0) {
            field.value = '0';
            if (typeof onAdjust === 'function') {
              onAdjust();
            }
          }
        });
      }
      function updateLicenciasTotal() {
        var total = parseIntValue(licGratisInput) + parseIntValue(licExtraInput);
        if (licTotalInput) {
          licTotalInput.value = total > 0 ? String(total) : '';
        }
        return total;
      }
      function syncLicensesFinancials(forceGroup) {
        if (!licensesActive) {
          return;
        }
        var total = updateLicenciasTotal();
        if (valorIndividualInput && valorGrupalInput && forceGroup) {
          var individual = toNumber(valorIndividualInput.value);
          if (individual > 0 && total > 0) {
            valorGrupalInput.value = format(individual * total);
          }
        }
        if (valorGrupalInput) {
          var grupalValue = toNumber(valorGrupalInput.value);
          if (grupalValue > 0 && baseInput) {
            baseInput.value = format(grupalValue);
          }
        }
        recalc(true);
      }
      function setLicensesActive(active, forceSync) {
        licensesActive = !!active;
        if (servicesMeta) {
          servicesMeta.setAttribute('data-licenses-active', licensesActive ? '1' : '0');
        }
        Array.prototype.forEach.call(licenseNodes, function (node) {
          if (licensesActive) {
            node.removeAttribute('hidden');
            node.setAttribute('aria-hidden', 'false');
          } else {
            node.setAttribute('hidden', 'hidden');
            node.setAttribute('aria-hidden', 'true');
          }
          Array.prototype.forEach.call(node.querySelectorAll('input, select, textarea'), function (input) {
            if (!input.dataset.originalRequired) {
              input.dataset.originalRequired = input.hasAttribute('required') ? '1' : '0';
            }
            if (licensesActive) {
              input.removeAttribute('disabled');
              if (input.dataset.originalRequired === '1') {
                input.setAttribute('required', 'required');
              }
            } else {
              input.setAttribute('disabled', 'disabled');
              input.removeAttribute('required');
              var tag = (input.tagName || '').toLowerCase();
              if (tag === 'select') {
                if (input.multiple) {
                  Array.prototype.forEach.call(input.options, function (option) {
                    option.selected = false;
                  });
                } else {
                  input.selectedIndex = -1;
                }
              } else if (tag === 'textarea') {
                input.value = '';
              } else if (tag === 'input') {
                var type = (input.type || '').toLowerCase();
                if (type === 'checkbox' || type === 'radio') {
                  input.checked = false;
                } else {
                  input.value = '';
                }
              }
            }
          });
        });
        presetLicensesActive = false;
        if (licensesActive) {
          updateLicenciasTotal();
          if (forceSync !== false) {
            syncLicensesFinancials(true);
          }
        } else {
          if (licTotalInput) {
            licTotalInput.value = '';
          }
          if (valorIndividualInput) {
            valorIndividualInput.value = '';
          }
          if (valorGrupalInput) {
            valorGrupalInput.value = '';
          }
          recalc(true);
        }
      }
      function handleLicensesToggle(forceSync) {
        if (!licenseServiceIds.length) {
          setLicensesActive(presetLicensesActive, forceSync);
          return;
        }
        var active = false;
        chipInputs.forEach(function (checkbox) {
          var value = parseInt(checkbox.value, 10);
          if (licenseServiceIds.indexOf(value) !== -1 && checkbox.checked) {
            active = true;
          }
        });
        if (!active && presetLicensesActive) {
          active = true;
        }
        setLicensesActive(active, forceSync);
      }
      chipInputs.forEach(function (checkbox) {
        var chip = checkbox.closest('.chip');
        var syncChip = function () {
          if (chip) {
            chip.classList.toggle('is-checked', checkbox.checked);
          }
        };
        syncChip();
        checkbox.addEventListener('change', function () {
          syncChip();
          handleLicensesToggle(true);
        });
      });
      if (licGratisInput) {
        licGratisInput.addEventListener('input', function () { syncLicensesFinancials(true); });
        licGratisInput.addEventListener('change', function () { syncLicensesFinancials(true); });
        clampNonNegative(licGratisInput, function () { syncLicensesFinancials(true); });
      }
      if (licExtraInput) {
        licExtraInput.addEventListener('input', function () { syncLicensesFinancials(true); });
        licExtraInput.addEventListener('change', function () { syncLicensesFinancials(true); });
        clampNonNegative(licExtraInput, function () { syncLicensesFinancials(true); });
      }
      if (valorIndividualInput) {
        valorIndividualInput.addEventListener('input', function () { syncLicensesFinancials(true); });
        valorIndividualInput.addEventListener('change', function () { syncLicensesFinancials(true); });
        clampNonNegative(valorIndividualInput, function () { syncLicensesFinancials(true); });
      }
      if (valorGrupalInput) {
        valorGrupalInput.addEventListener('input', function () { syncLicensesFinancials(false); });
        valorGrupalInput.addEventListener('change', function () { syncLicensesFinancials(false); });
        clampNonNegative(valorGrupalInput, function () { syncLicensesFinancials(false); });
      }
      if (baseInput) {
        clampNonNegative(baseInput, function () { recalc(true); });
      }
      if (ivaInput) {
        clampNonNegative(ivaInput, function () { recalc(false); });
      }
      if (totalInput) {
        clampNonNegative(totalInput, function () { recalc(false); });
      }
      handleLicensesToggle(false);
      var tipoSelect = form.querySelector('#contrato-tipo');
      var fechaInicioInput = form.querySelector('#contrato-fecha');
      var caducidadInput = form.querySelector('[data-contract-expiration]');
      var caducidadContainer = form.querySelector('[data-caducidad-container]');
      var caducidadWrapper = caducidadContainer ? caducidadContainer.querySelector('[data-caducidad-input-wrapper]') : null;
      var caducidadLabel = caducidadContainer ? caducidadContainer.querySelector('[data-caducidad-label]') : null;
      var caducidadHint = caducidadContainer ? caducidadContainer.querySelector('[data-caducidad-hint]') : null;
      function formatDate(date) {
        var year = date.getFullYear();
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
      }
      function computeCaducidad(tipo, fecha) {
        if (!tipo || !fecha) {
          return '';
        }
        var lower = tipo.toLowerCase();
        if (lower === 'indefinido') {
          return '';
        }
        var parts = fecha.split('-');
        if (parts.length !== 3) {
          return '';
        }
        var year = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10) - 1;
        var day = parseInt(parts[2], 10);
        if (isNaN(year) || isNaN(month) || isNaN(day)) {
          return '';
        }
        var date = new Date(year, month, day);
        if (isNaN(date.getTime())) {
          return '';
        }
        switch (lower) {
          case 'mensual':
            date.setMonth(date.getMonth() + 1);
            break;
          case 'trimestral':
            date.setMonth(date.getMonth() + 3);
            break;
          case 'semestral':
            date.setMonth(date.getMonth() + 6);
            break;
          case 'anual':
            date.setFullYear(date.getFullYear() + 1);
            break;
          default:
            return '';
        }
        return formatDate(date);
      }
      function updateCaducidadUI(indefinido) {
        if (!caducidadInput) {
          return;
        }
        if (caducidadContainer) {
          caducidadContainer.setAttribute('data-caducidad-state', indefinido ? 'indefinido' : 'fecha');
        }
        if (indefinido) {
          caducidadInput.value = '';
          caducidadInput.disabled = true;
          caducidadInput.dataset.auto = '1';
          if (caducidadWrapper) {
            caducidadWrapper.setAttribute('hidden', 'hidden');
            caducidadWrapper.setAttribute('aria-hidden', 'true');
          }
          if (caducidadLabel) {
            caducidadLabel.removeAttribute('hidden');
            caducidadLabel.setAttribute('aria-hidden', 'false');
            caducidadLabel.classList.add('badge--indefinido--activo');
          }
          if (caducidadHint) {
            caducidadHint.textContent = 'El contrato se mantiene vigente sin fecha límite.';
          }
        } else {
          caducidadInput.disabled = false;
          if (caducidadWrapper) {
            caducidadWrapper.removeAttribute('hidden');
            caducidadWrapper.setAttribute('aria-hidden', 'false');
          }
          if (caducidadLabel) {
            caducidadLabel.setAttribute('hidden', 'hidden');
            caducidadLabel.setAttribute('aria-hidden', 'true');
            caducidadLabel.classList.remove('badge--indefinido--activo');
          }
          if (caducidadHint) {
            caducidadHint.textContent = 'Registra cuándo finaliza la vigencia pactada.';
          }
        }
      }
      function syncCaducidad(trigger) {
        if (!caducidadInput || !tipoSelect) {
          return;
        }
        var tipo = tipoSelect.value || '';
        var indefinido = tipo.toLowerCase() === 'indefinido';
        updateCaducidadUI(indefinido);
        if (indefinido) {
          return;
        }
        var fechaBase = fechaInicioInput ? fechaInicioInput.value : '';
        if (!fechaBase) {
          return;
        }
        var allowUpdate = caducidadInput.dataset.auto !== '0';
        if (trigger === 'tipo') {
          allowUpdate = true;
        }
        if (!allowUpdate && caducidadInput.value) {
          return;
        }
        var calculada = computeCaducidad(tipo, fechaBase);
        if (calculada) {
          caducidadInput.value = calculada;
          caducidadInput.dataset.auto = '1';
        }
      }
      if (caducidadInput) {
        if (!caducidadInput.dataset.auto) {
          caducidadInput.dataset.auto = caducidadInput.value ? '0' : '1';
        }
        caducidadInput.addEventListener('input', function () {
          caducidadInput.dataset.auto = '0';
        });
      }
      if (tipoSelect) {
        tipoSelect.addEventListener('change', function () {
          syncCaducidad('tipo');
        });
      }
      if (fechaInicioInput) {
        fechaInicioInput.addEventListener('change', function () {
          syncCaducidad('fecha');
        });
      }
      var initialState = caducidadContainer ? caducidadContainer.getAttribute('data-caducidad-state') : '';
      if (initialState === 'indefinido') {
        updateCaducidadUI(true);
      }
      syncCaducidad('init');
      var redSelect = form.querySelector('[data-red-select]');
      var redOverlay = form.querySelector('[data-red-overlay]');
      var redTrigger = form.querySelector('[data-red-trigger]');
      var redModal = redOverlay ? redOverlay.querySelector('[data-red-modal]') : null;
      var redForm = redOverlay ? redOverlay.querySelector('[data-red-form]') : null;
      var redCodeInput = redOverlay ? redOverlay.querySelector('[data-red-code]') : null;
      var redNameInput = redOverlay ? redOverlay.querySelector('[data-red-name]') : null;
      var redError = redOverlay ? redOverlay.querySelector('[data-red-error]') : null;
      var redCloseBtn = redOverlay ? redOverlay.querySelector('[data-red-close]') : null;
      var redCancelBtn = redOverlay ? redOverlay.querySelector('[data-red-cancel]') : null;
      var redSubmitBtn = redForm ? redForm.querySelector('button[type="submit"]') : null;
      var previousRedValue = redSelect ? redSelect.value : '';
      var redReturnFocus = null;
      function showRedError(message) {
        if (!redError) {
          return;
        }
        redError.textContent = message || '';
        if (message) {
          redError.removeAttribute('hidden');
        } else {
          redError.setAttribute('hidden', 'hidden');
        }
      }
      function toggleRedOverlay(visible) {
        if (!redOverlay) {
          return;
        }
        if (visible) {
          redOverlay.style.display = 'flex';
          redOverlay.removeAttribute('hidden');
        } else {
          redOverlay.setAttribute('hidden', 'hidden');
          redOverlay.style.display = 'none';
        }
      }
      function openRedModal() {
        if (!redOverlay || !redForm) {
          return;
        }
        redReturnFocus = document.activeElement;
        redForm.reset();
        showRedError('');
        toggleRedOverlay(true);
        if (redCodeInput) {
          setTimeout(function () {
            redCodeInput.focus();
          }, 30);
        }
      }
      function closeRedModal() {
        toggleRedOverlay(false);
        if (redForm) {
          redForm.reset();
        }
        showRedError('');
        if (redReturnFocus && typeof redReturnFocus.focus === 'function') {
          redReturnFocus.focus();
        } else if (redTrigger) {
          redTrigger.focus();
        }
        redReturnFocus = null;
      }
      function rebuildRedOptions(items, selected) {
        if (!redSelect) {
          return;
        }
        redSelect.innerHTML = '';
        var defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Sin especificar';
        redSelect.appendChild(defaultOption);
        if (Array.isArray(items)) {
          items.forEach(function (item) {
            if (!item || !item.codigo) {
              return;
            }
            var option = document.createElement('option');
            option.value = item.codigo;
            option.textContent = item.nombre || item.codigo;
            redSelect.appendChild(option);
          });
        }
        previousRedValue = selected || '';
        redSelect.value = selected || '';
      }
      if (redSelect) {
        redSelect.addEventListener('change', function () {
          previousRedValue = redSelect.value;
        });
      }
      if (redTrigger) {
        redTrigger.addEventListener('click', function (event) {
          event.preventDefault();
          openRedModal();
        });
      }
      if (redOverlay) {
        redOverlay.addEventListener('click', function (event) {
          if (event.target === redOverlay) {
            closeRedModal();
          }
        });
      }
      if (redCloseBtn) {
        redCloseBtn.addEventListener('click', function () {
          closeRedModal();
        });
      }
      if (redCancelBtn) {
        redCancelBtn.addEventListener('click', function (event) {
          event.preventDefault();
          closeRedModal();
        });
      }
      if (redForm) {
        redForm.addEventListener('submit', function (event) {
          event.preventDefault();
          if (!redCodeInput || !redNameInput) {
            return;
          }
          var codigo = redCodeInput.value.trim().toUpperCase();
          var nombre = redNameInput.value.trim();
          if (!codigo || !nombre) {
            showRedError('Debes indicar el código y el nombre de la red.');
            return;
          }
          showRedError('');
          if (redSubmitBtn) {
            redSubmitBtn.disabled = true;
          }
          fetch('/contabilidad/contratos/redes', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: JSON.stringify({ codigo: codigo, nombre: nombre })
          }).then(function (response) {
            return response.json().then(function (payload) {
              if (!response.ok || !payload || !payload.ok) {
                throw payload;
              }
              return payload;
            });
          }).then(function (payload) {
            rebuildRedOptions(payload.redes || [], payload.red ? payload.red.codigo : codigo);
            closeRedModal();
            showToast('Red registrada correctamente.', 'success');
          }).catch(function (error) {
            var message = 'No se pudo registrar la red.';
            if (error && error.errors && error.errors.general) {
              message = String(error.errors.general);
            }
            showRedError(message);
            showToast(message, 'error');
          }).finally(function () {
            if (redSubmitBtn) {
              redSubmitBtn.disabled = false;
            }
          });
        });
      }
    });
  }
  function setupAdjuntosContrato() {
    var wrap = document.querySelector('[data-adjuntos-contrato-wrap]');
    if (!wrap) {
      return;
    }
    var picker = document.getElementById('contrato-adjuntos-picker');
    var btnAgregar = wrap.querySelector('[data-adjuntos-agregar]');
    var lista = wrap.querySelector('[data-adjuntos-lista]');
    if (!picker || !btnAgregar || !lista) {
      return;
    }
    var archivos = [];
    function formatSize(bytes) {
      if (bytes < 1024) { return bytes + ' B'; }
      if (bytes < 1048576) { return (bytes / 1024).toFixed(1) + ' KB'; }
      return (bytes / 1048576).toFixed(1) + ' MB';
    }
    function renderLista() {
      lista.innerHTML = '';
      archivos.forEach(function (file, idx) {
        var item = document.createElement('div');
        item.className = 'adjuntos-contrato-item';
        var ext = file.name.split('.').pop().toLowerCase();
        var icono = ext === 'pdf' ? 'picture_as_pdf' : 'description';
        var iconColor = ext === 'pdf' ? '#dc2626' : '#1e40af';
        item.innerHTML =
          '<span class="material-symbols-outlined adjuntos-contrato-item__icon" style="color:' + iconColor + ';" aria-hidden="true">' + icono + '</span>' +
          '<span class="adjuntos-contrato-item__info">' +
            '<span class="adjuntos-contrato-item__nombre" title="' + file.name.replace(/"/g, '&quot;') + '">' + file.name.replace(/</g, '&lt;') + '</span>' +
            '<span class="adjuntos-contrato-item__size">' + formatSize(file.size) + '</span>' +
          '</span>' +
          '<button type="button" class="adjuntos-contrato-item__remove" data-quitar="' + idx + '" title="Quitar">' +
            '<span class="material-symbols-outlined" aria-hidden="true">delete</span>' +
            'Quitar' +
          '</button>';
        lista.appendChild(item);
      });
    }

    btnAgregar.addEventListener('click', function () {
      picker.click();
    });

    var extensionesPermitidas = ['pdf', 'doc', 'docx'];

    picker.addEventListener('change', function () {
      if (!picker.files || !picker.files.length) { return; }
      for (var i = 0; i < picker.files.length; i += 1) {
        var file = picker.files[i];
        var ext = file.name.split('.').pop().toLowerCase();
        if (extensionesPermitidas.indexOf(ext) === -1) {
          alert('Solo se permiten archivos PDF o Word (.doc, .docx). Archivo rechazado: ' + file.name);
          continue;
        }
        archivos.push(file);
      }
      picker.value = '';
      renderLista();
    });

    lista.addEventListener('click', function (event) {
      var btn = event.target.closest('[data-quitar]');
      if (!btn) { return; }
      var idx = parseInt(btn.getAttribute('data-quitar'), 10);
      if (isFinite(idx) && idx >= 0 && idx < archivos.length) {
        archivos.splice(idx, 1);
        renderLista();
      }
    });

    var form = picker.closest('form');
    if (form) {
      form.addEventListener('submit', function (event) {
        if (!archivos.length) { return; }
        event.preventDefault();
        var fd = new FormData(form);
        archivos.forEach(function (file) {
          fd.append('anexos[]', file, file.name);
        });
        var redirectInput = form.querySelector('input[name="redirect_to"]');
        var destino = redirectInput ? redirectInput.value : (window.location.pathname + window.location.search);
        fetch(form.getAttribute('action'), { method: 'POST', body: fd, redirect: 'manual' })
          .then(function () {
            window.location.href = destino;
          })
          .catch(function () {
            archivos = [];
            form.submit();
          });
      });
    }
  }

  function setupHistorialModal() {
    var overlay = document.querySelector('[data-historial-overlay]');
    var modal = overlay ? overlay.querySelector('[data-historial-modal]') : null;
    if (!overlay || !modal) {
      return;
    }

    var closeBtn = modal.querySelector('[data-historial-close]');
    var listBody = modal.querySelector('[data-historial-list]');
    var paginationEl = modal.querySelector('[data-historial-pagination]');
    var contratoLabel = modal.querySelector('[data-historial-contrato]');
    var form = modal.querySelector('[data-historial-form]');
    var formWrap = modal.querySelector('[data-historial-form-wrap]');
    var autoBtn = modal.querySelector('[data-historial-auto]');
    var pagoToggle = modal.querySelector('[data-historial-toggle="pago"]');
    var estadosSelect = form ? form.querySelector('[data-historial-estado]') : null;
    var baseInput = form ? form.querySelector('[data-historial-base]') : null;
    var ivaRateInput = form ? form.querySelector('[data-historial-iva-rate]') : null;
    var ivaInput = form ? form.querySelector('[data-historial-iva]') : null;
    var retIvaInput = form ? form.querySelector('[data-historial-ret-iva]') : null;
    var retIvaRateInput = form ? form.querySelector('[data-historial-ret-iva-rate]') : null;
    var retFuenteInput = form ? form.querySelector('[data-historial-ret-fuente]') : null;
    var retFuenteRateInput = form ? form.querySelector('[data-historial-ret-fuente-rate]') : null;
    var totalInput = form ? form.querySelector('[data-historial-total]') : null;
    var pagadoInput = form ? form.querySelector('[data-historial-pagado]') : null;
    var periodoInput = form ? form.querySelector('[name="periodo"]') : null;
    var emisionInput = form ? form.querySelector('[name="fecha_emision"]') : null;
    var pagoInput = form ? form.querySelector('[name="fecha_pago"]') : null;
    var entidadHidden = form ? form.querySelector('[data-historial-entidad]') : null;
    var contratoHidden = form ? form.querySelector('[data-historial-contrato-id]') : null;
    var toggleButtons = modal.querySelectorAll('[data-historial-toggle]');
    var lastEmisionValue = '';

    var currentItems = [];
    var historialPage = 1;
    var HISTORIAL_PER_PAGE = 5;

    populateHistorialStates(estadosSelect);

    if (overlay) {
      overlay.setAttribute('hidden', 'hidden');
      overlay.style.display = 'none';
    }

    var currentContratoId = '';
    var currentEntidadId = '';
    var currentContratoData = {};

    function ensureRateValue() {
      if (!ivaRateInput) {
        return IVA_RATE;
      }
      var ratePercent = toNumber(ivaRateInput.value);
      if (ratePercent <= 0) {
        ivaRateInput.value = String(IVA_PERCENT_DEFAULT);
        ratePercent = IVA_PERCENT_DEFAULT;
      } else if (ratePercent > 100) {
        ivaRateInput.value = '100';
        ratePercent = 100;
      }
      return ratePercent / 100;
    }

    function refreshRetenciones() {
      var ivaAmount = toNumber(ivaInput ? ivaInput.value : 0);
      var base = toNumber(baseInput ? baseInput.value : 0);
      var retIvaRate = toNumber(retIvaRateInput ? retIvaRateInput.value : 0);
      if (retIvaRate > 0 && retIvaInput) {
        retIvaInput.value = format(ivaAmount * retIvaRate / 100);
      }
      var retFuenteRate = toNumber(retFuenteRateInput ? retFuenteRateInput.value : 0);
      if (retFuenteRate > 0 && retFuenteInput) {
        retFuenteInput.value = format(base * retFuenteRate / 100);
      }
    }

    function refreshTotals(forceIva) {
      var rate = ensureRateValue();
      var base = toNumber(baseInput ? baseInput.value : 0);
      if (base <= 0) {
        if (forceIva && ivaInput) {
          ivaInput.value = '';
        }
        if (totalInput) {
          totalInput.value = '';
        }
        return;
      }
      if (forceIva && ivaInput) {
        ivaInput.value = format(base * rate);
      }
      if (forceIva) {
        refreshRetenciones();
      }
      if (totalInput) {
        var ivaAmount = toNumber(ivaInput ? ivaInput.value : 0);
        var retIva = toNumber(retIvaInput ? retIvaInput.value : 0);
        var retFuente = toNumber(retFuenteInput ? retFuenteInput.value : 0);
        totalInput.value = format(base + ivaAmount - retIva - retFuente);
      }
    }

    if (baseInput) {
      baseInput.addEventListener('input', function () { refreshTotals(true); });
      baseInput.addEventListener('change', function () { refreshTotals(true); });
    }
    if (ivaRateInput) {
      ivaRateInput.addEventListener('input', function () { refreshTotals(true); });
      ivaRateInput.addEventListener('change', function () { refreshTotals(true); });
    }
    if (ivaInput) {
      ivaInput.addEventListener('input', function () { refreshTotals(false); });
      ivaInput.addEventListener('change', function () { refreshTotals(false); });
    }
    if (retIvaInput) {
      retIvaInput.addEventListener('input', function () { refreshTotals(false); });
      retIvaInput.addEventListener('change', function () { refreshTotals(false); });
    }
    if (retFuenteInput) {
      retFuenteInput.addEventListener('input', function () { refreshTotals(false); });
      retFuenteInput.addEventListener('change', function () { refreshTotals(false); });
    }
    if (retIvaRateInput) {
      retIvaRateInput.addEventListener('input', function () {
        var ivaAmount = toNumber(ivaInput ? ivaInput.value : 0);
        var r = toNumber(retIvaRateInput.value);
        if (retIvaInput) { retIvaInput.value = ivaAmount > 0 ? format(ivaAmount * r / 100) : '0.00'; }
        refreshTotals(false);
      });
      retIvaRateInput.addEventListener('change', function () {
        var ivaAmount = toNumber(ivaInput ? ivaInput.value : 0);
        var r = toNumber(retIvaRateInput.value);
        if (retIvaInput) { retIvaInput.value = ivaAmount > 0 ? format(ivaAmount * r / 100) : '0.00'; }
        refreshTotals(false);
      });
    }
    if (retFuenteRateInput) {
      retFuenteRateInput.addEventListener('input', function () {
        var base = toNumber(baseInput ? baseInput.value : 0);
        var r = toNumber(retFuenteRateInput.value);
        if (retFuenteInput) { retFuenteInput.value = base > 0 ? format(base * r / 100) : '0.00'; }
        refreshTotals(false);
      });
      retFuenteRateInput.addEventListener('change', function () {
        var base = toNumber(baseInput ? baseInput.value : 0);
        var r = toNumber(retFuenteRateInput.value);
        if (retFuenteInput) { retFuenteInput.value = base > 0 ? format(base * r / 100) : '0.00'; }
        refreshTotals(false);
      });
    }
    if (estadosSelect && pagadoInput && totalInput) {
      estadosSelect.addEventListener('change', function () {
        var estado = (estadosSelect.value || '').toLowerCase();
        if (estado === 'pagado') {
          var actual = toNumber(pagadoInput.value || 0);
          if (actual <= 0) {
            pagadoInput.value = totalInput.value || '';
          }
        }
      });
    }

    if (emisionInput && periodoInput) {
      var syncPeriodo = function () {
        var value = emisionInput.value || '';
        if (value === '') {
          periodoInput.value = '';
          lastEmisionValue = '';
          return;
        }
        periodoInput.value = periodoLabel(value);
        if (pagoInput) {
          if (pagoInput.value === '' || pagoInput.value === lastEmisionValue) {
            pagoInput.value = value;
          }
        }
        lastEmisionValue = value;
      };
      emisionInput.addEventListener('input', syncPeriodo);
      emisionInput.addEventListener('change', syncPeriodo);
    }

    function closeModal() {
      overlay.setAttribute('hidden', 'hidden');
      overlay.style.display = 'none';
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', function () { closeModal(); });
    }
    overlay.addEventListener('click', function (event) {
      if (event.target === overlay) { closeModal(); }
    });

    function updateAutoBtn() {
      if (!autoBtn) { return; }
      var hasManual = currentItems.some(function (item) {
        return (item.origen || '').toLowerCase() === 'manual';
      });
      autoBtn.disabled = !hasManual;
      autoBtn.title = hasManual ? 'Pre-llenar formulario con el último pago manual' : 'Registra un pago manual primero';
    }

    function renderRows(items) {
      if (!listBody) { return; }
      listBody.innerHTML = '';
      if (!Array.isArray(items) || items.length === 0) {
        var empty = document.createElement('tr');
        var cell = document.createElement('td');
        cell.colSpan = 10;
        cell.textContent = 'Aún no se registran pagos para este contrato.';
        empty.appendChild(cell);
        listBody.appendChild(empty);
        return;
      }

      items.forEach(function (item) {
        var row = document.createElement('tr');

        function td(text) {
          var c = document.createElement('td');
          c.textContent = text;
          return c;
        }

        row.appendChild(td(item.periodo || '—'));
        row.appendChild(td(item.fecha_emision || '—'));
        row.appendChild(td('$' + format(toNumber(item.monto_total || 0))));

        var estadoCell = document.createElement('td');
        var state = (item.estado || 'pendiente').toLowerCase();
        var stateLabel = state.charAt(0).toUpperCase() + state.slice(1);
        var mora = parseInt(item.dias_mora || 0, 10);
        var extra = '';
        if (state === 'pagado' && mora > 0) {
          extra = ' · ' + mora + 'd tarde';
        }
        estadoCell.innerHTML = '<span class="badge badge--' + state + '">' + stateLabel + extra + '</span>';
        row.appendChild(estadoCell);

        var pagoCell = document.createElement('td');
        var montoPagado = toNumber(item.monto_pagado || 0);
        pagoCell.textContent = montoPagado > 0 ? '$' + format(montoPagado) : '—';
        if (state === 'parcial') {
          pagoCell.className = 'historial-cell--parcial';
          row.classList.add('historial-row--parcial');
        }
        row.appendChild(pagoCell);

        var saldoCell = document.createElement('td');
        var saldo = toNumber(item.saldo || 0);
        if (saldo > 0) {
          saldoCell.textContent = '$' + format(saldo);
          if (state === 'parcial') { saldoCell.className = 'historial-cell--parcial'; }
        } else if (item.fecha_pago) {
          saldoCell.textContent = item.fecha_pago;
        } else {
          saldoCell.textContent = '—';
        }
        row.appendChild(saldoCell);

        row.appendChild(td(item.observaciones ? String(item.observaciones) : '—'));
        row.appendChild(td(item.detalles ? String(item.detalles) : '—'));
        row.appendChild(td(item.comprobante_path ? String(item.comprobante_path) : '—'));

        var actions = document.createElement('td');
        if (state !== 'pagado' && state !== 'anulado') {
          var payBtn = document.createElement('button');
          payBtn.type = 'button';
          payBtn.className = 'btn btn-sm';
          payBtn.textContent = 'Pagar';
          payBtn.dataset.historialPay = String(item.id || '');
          actions.appendChild(payBtn);
        }
        var deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'btn btn-sm btn-danger';
        deleteBtn.textContent = 'Eliminar';
        deleteBtn.dataset.historialDelete = String(item.id || '');
        actions.appendChild(deleteBtn);
        row.appendChild(actions);

        listBody.appendChild(row);
      });
    }

    function renderPagination(total, totalPages) {
      if (!paginationEl) { return; }
      if (totalPages <= 1) {
        paginationEl.innerHTML = '';
        paginationEl.setAttribute('hidden', 'hidden');
        return;
      }
      paginationEl.removeAttribute('hidden');
      paginationEl.innerHTML = '';

      var prevBtn = document.createElement('button');
      prevBtn.type = 'button';
      prevBtn.className = 'btn btn-sm btn-outline';
      prevBtn.textContent = 'Anterior';
      prevBtn.disabled = historialPage <= 1;
      prevBtn.addEventListener('click', function () {
        if (historialPage > 1) { historialPage--; renderCurrentPage(); }
      });
      paginationEl.appendChild(prevBtn);

      var info = document.createElement('span');
      info.className = 'historial-pagination__info';
      info.textContent = historialPage + ' / ' + totalPages + ' · ' + total + ' registros';
      paginationEl.appendChild(info);

      var nextBtn = document.createElement('button');
      nextBtn.type = 'button';
      nextBtn.className = 'btn btn-sm btn-outline';
      nextBtn.textContent = 'Siguiente';
      nextBtn.disabled = historialPage >= totalPages;
      nextBtn.addEventListener('click', function () {
        if (historialPage < totalPages) { historialPage++; renderCurrentPage(); }
      });
      paginationEl.appendChild(nextBtn);
    }

    function renderCurrentPage() {
      var total = currentItems.length;
      var totalPages = Math.max(1, Math.ceil(total / HISTORIAL_PER_PAGE));
      if (historialPage > totalPages) { historialPage = totalPages; }
      var start = (historialPage - 1) * HISTORIAL_PER_PAGE;
      renderRows(currentItems.slice(start, start + HISTORIAL_PER_PAGE));
      renderPagination(total, totalPages);
    }

    function setHistorialItems(items) {
      currentItems = Array.isArray(items) ? items : [];
      historialPage = 1;
      renderCurrentPage();
      updateAutoBtn();
    }

    function fetchHistorial(contratoId) {
      return fetch('/contabilidad/historial?contrato=' + encodeURIComponent(contratoId), {
        headers: { 'Accept': 'application/json' }
      }).then(function (response) {
        return response.text().then(function (text) {
          var payload = null;
          try { payload = text ? JSON.parse(text) : null; } catch (e) { payload = null; }
          if (!response.ok) {
            var msg = 'No se pudo cargar el historial.';
            if (payload && payload.errors) {
              if (Array.isArray(payload.errors)) {
                msg = payload.errors.join(' ');
              } else {
                var parts = [];
                Object.keys(payload.errors).forEach(function (key) { parts.push(String(payload.errors[key])); });
                if (parts.length) { msg = parts.join(' '); }
              }
            }
            throw new Error(msg);
          }
          if (payload && payload.ok && Array.isArray(payload.items)) {
            setHistorialItems(payload.items);
          } else {
            setHistorialItems([]);
            if (payload && payload.errors) {
              var msg2 = Array.isArray(payload.errors) ? payload.errors.join(' ') : String(payload.errors);
              if (msg2) { showToast(msg2, 'error'); }
            }
          }
        });
      }).catch(function (error) {
        setHistorialItems([]);
        showToast(error && error.message ? error.message : 'No se pudo cargar el historial.', 'error');
      });
    }

    function toggleSection(section, button) {
      if (!section) { return; }
      var isHidden = section.hasAttribute('hidden');
      if (isHidden) {
        section.removeAttribute('hidden');
        if (button) { button.classList.add('is-active'); }
      } else {
        section.setAttribute('hidden', 'hidden');
        if (button) { button.classList.remove('is-active'); }
      }
    }

    if (toggleButtons && toggleButtons.length) {
      Array.prototype.forEach.call(toggleButtons, function (button) {
        button.addEventListener('click', function () {
          var target = button.getAttribute('data-historial-toggle') || '';
          if (target === 'pago') { toggleSection(formWrap, button); }
        });
      });
    }

    document.querySelectorAll('[data-action="mostrar-historial"]').forEach(function (button) {
      button.addEventListener('click', function () {
        var contratoId = button.getAttribute('data-contrato-id');
        var entidadId = button.getAttribute('data-entidad-id');
        var entidadNombre = button.getAttribute('data-entidad') || '';
        var servicio = button.getAttribute('data-servicio') || '';
        var contratoFecha = button.getAttribute('data-contrato-fecha') || '';
        var contratoCaducidad = button.getAttribute('data-contrato-caducidad') || '';
        var contratoIndef = button.getAttribute('data-contrato-indefinido') || '0';
        var contratoPeriodo = button.getAttribute('data-contrato-periodo') || '';
        var contratoBase = button.getAttribute('data-contrato-base') || '';
        var contratoIva = button.getAttribute('data-contrato-iva') || '';
        var contratoTotal = button.getAttribute('data-contrato-total') || '';

        currentContratoId = contratoId || '';
        currentEntidadId = entidadId || '';
        currentContratoData = {
          fecha: contratoFecha,
          caducidad: contratoCaducidad,
          indefinido: contratoIndef === '1',
          periodo: contratoPeriodo,
          base: contratoBase,
          iva: contratoIva,
          total: contratoTotal
        };

        if (contratoLabel) {
          contratoLabel.textContent = entidadNombre + (servicio ? ' · ' + servicio : '');
        }
        if (form) {
          form.reset();
          if (entidadHidden) { entidadHidden.value = currentEntidadId; }
          if (contratoHidden) { contratoHidden.value = currentContratoId; }
          var baseValue = toNumber(currentContratoData.base);
          var ivaValue = toNumber(currentContratoData.iva);
          if (baseInput && baseValue > 0) { baseInput.value = format(baseValue); }
          if (ivaInput && ivaValue > 0) { ivaInput.value = format(ivaValue); }
          if (retIvaInput) { retIvaInput.value = '0'; }
          if (retIvaRateInput) { retIvaRateInput.value = ''; }
          if (retFuenteInput) { retFuenteInput.value = '0'; }
          if (retFuenteRateInput) { retFuenteRateInput.value = ''; }
          if (ivaRateInput) {
            ivaRateInput.value = baseValue > 0 && ivaValue >= 0 ? format((ivaValue / baseValue) * 100) : String(IVA_PERCENT_DEFAULT);
          }
          var today = todayIso();
          if (periodoInput) { periodoInput.value = periodoLabel(today); }
          if (emisionInput) { emisionInput.value = today; }
          if (pagoInput) { pagoInput.value = today; }
          lastEmisionValue = emisionInput ? emisionInput.value : '';
          refreshTotals(false);
        }

        if (formWrap) { formWrap.removeAttribute('hidden'); }
        if (toggleButtons && toggleButtons.length) {
          Array.prototype.forEach.call(toggleButtons, function (btn) { btn.classList.remove('is-active'); });
        }
        if (pagoToggle) { pagoToggle.classList.add('is-active'); }

        overlay.style.display = 'flex';
        overlay.removeAttribute('hidden');
        fetchHistorial(contratoId);
      });
    });

    if (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        var contratoId = currentContratoId;
        if (!contratoId) {
          showToast('Contrato inválido.', 'error');
          return;
        }
        var missing = [];
        if (!periodoInput || !periodoInput.value.trim()) { missing.push('Periodo'); }
        if (!emisionInput || !emisionInput.value.trim()) { missing.push('Fecha de emisión'); }
        if (toNumber(baseInput ? baseInput.value : 0) <= 0) { missing.push('Monto base'); }
        if (missing.length) {
          showToast('Faltan datos: ' + missing.join(', ') + '.', 'error');
          return;
        }
        var formData = new FormData(form);
        fetch('/contabilidad/historial', {
          method: 'POST',
          body: formData,
        }).then(function (response) {
          return response.json().then(function (payload) {
            if (!response.ok || !payload || !payload.ok) { throw payload; }
            return payload;
          });
        }).then(function () {
          showToast('Pago registrado.', 'success');
          form.reset();
          if (entidadHidden) { entidadHidden.value = currentEntidadId; }
          if (contratoHidden) { contratoHidden.value = currentContratoId; }
          if (retIvaInput) { retIvaInput.value = '0'; }
          if (retIvaRateInput) { retIvaRateInput.value = ''; }
          if (retFuenteInput) { retFuenteInput.value = '0'; }
          if (retFuenteRateInput) { retFuenteRateInput.value = ''; }
          refreshTotals(true);
          fetchHistorial(currentContratoId);
        }).catch(function (error) {
          var message = 'No se pudo guardar el pago.';
          if (error && error.errors) {
            var parts = [];
            Object.keys(error.errors).forEach(function (key) {
              var value = error.errors[key];
              if (Array.isArray(value)) { parts = parts.concat(value); } else if (value) { parts.push(String(value)); }
            });
            if (parts.length) { message = parts.join(' '); }
          }
          showToast(message, 'error');
        });
      });
    }

    if (autoBtn) {
      autoBtn.addEventListener('click', function () {
        if (!currentContratoId || autoBtn.disabled) { return; }
        var lastManual = null;
        for (var i = 0; i < currentItems.length; i++) {
          if ((currentItems[i].origen || '').toLowerCase() === 'manual') {
            lastManual = currentItems[i];
            break;
          }
        }
        if (!lastManual) { return; }
        if (form) {
          form.reset();
          if (entidadHidden) { entidadHidden.value = currentEntidadId; }
          if (contratoHidden) { contratoHidden.value = currentContratoId; }
          var base = toNumber(lastManual.monto_base || 0);
          var iva = toNumber(lastManual.monto_iva || 0);
          if (baseInput && base > 0) { baseInput.value = format(base); }
          if (ivaInput) { ivaInput.value = format(iva); }
          if (ivaRateInput) {
            ivaRateInput.value = base > 0 ? format((iva / base) * 100) : String(IVA_PERCENT_DEFAULT);
          }
          if (retIvaInput) { retIvaInput.value = format(toNumber(lastManual.retencion_iva || 0)); }
          if (retFuenteInput) { retFuenteInput.value = format(toNumber(lastManual.retencion_fuente || 0)); }
          refreshTotals(false);
          if (totalInput && pagadoInput) { pagadoInput.value = totalInput.value; }
          var today = todayIso();
          if (periodoInput) { periodoInput.value = periodoLabel(today); }
          if (emisionInput) { emisionInput.value = today; }
          if (pagoInput) { pagoInput.value = today; }
          lastEmisionValue = today;
          if (formWrap) { formWrap.removeAttribute('hidden'); }
          if (pagoToggle) { pagoToggle.classList.add('is-active'); }
        }
        showToast('Formulario pre-llenado con el último pago manual.', 'success');
      });
    }

    if (listBody) {
      listBody.addEventListener('click', function (event) {
        var target = event.target;
        if (!(target instanceof HTMLElement)) { return; }
        var payId = target.dataset ? target.dataset.historialPay : null;
        if (payId) {
          fetch('/contabilidad/historial/' + encodeURIComponent(payId) + '/pagar', {
            method: 'POST',
            headers: { 'Accept': 'application/json' }
          }).then(function (response) {
            if (!response.ok) { throw new Error(); }
            return response.json();
          }).then(function (payload) {
            if (!payload || !payload.ok) { throw new Error(); }
            showToast('Pago registrado.', 'success');
            fetchHistorial(currentContratoId);
          }).catch(function () {
            showToast('No se pudo registrar el pago.', 'error');
          });
          return;
        }
        var deleteId = target.dataset ? target.dataset.historialDelete : null;
        if (!deleteId) { return; }
        if (!window.confirm('¿Eliminar este registro de pago?')) { return; }
        fetch('/contabilidad/historial/' + encodeURIComponent(deleteId) + '/eliminar', {
          method: 'POST',
          headers: { 'Accept': 'application/json' }
        }).then(function (response) {
          if (!response.ok) { throw new Error(); }
          return response.json();
        }).then(function (payload) {
          if (!payload || !payload.ok) { throw new Error(); }
          showToast('Registro eliminado.', 'success');
          fetchHistorial(currentContratoId);
        }).catch(function () {
          showToast('No se pudo eliminar el registro.', 'error');
        });
      });
    }
  }

  function setupDocumentModal() {
    var overlay = document.querySelector('[data-doc-overlay]');
    var modal = overlay ? overlay.querySelector('[data-doc-modal]') : null;
    var frame = overlay ? overlay.querySelector('[data-doc-frame]') : null;
    var downloadLink = overlay ? overlay.querySelector('[data-doc-download]') : null;
    var fallback = overlay ? overlay.querySelector('[data-doc-fallback]') : null;
    var closeButtons = overlay ? overlay.querySelectorAll('[data-doc-close], [data-doc-close-footer]') : null;
    if (!overlay || !modal) {
      return;
    }

    function hideOverlay() {
      overlay.setAttribute('hidden', 'hidden');
      overlay.style.display = 'none';
      if (frame) {
        frame.removeAttribute('src');
      }
    }

    function showOverlay(url, nombre, entidad) {
      overlay.style.display = 'flex';
      overlay.removeAttribute('hidden');
      if (frame) {
        frame.src = url;
      }
      if (downloadLink) {
        downloadLink.href = url;
        if (nombre) {
          downloadLink.setAttribute('download', nombre);
        } else {
          downloadLink.removeAttribute('download');
        }
        if (entidad) {
          downloadLink.setAttribute('aria-label', 'Descargar documento de ' + entidad);
        }
      }
      if (fallback) {
        fallback.setAttribute('hidden', 'hidden');
      }
    }

    if (overlay) {
      overlay.addEventListener('click', function (event) {
        if (event.target === overlay) {
          hideOverlay();
        }
      });
    }

    if (frame && fallback) {
      frame.addEventListener('load', function () {
        fallback.setAttribute('hidden', 'hidden');
      });
      frame.addEventListener('error', function () {
        fallback.removeAttribute('hidden');
      });
    }

    if (closeButtons) {
      Array.prototype.forEach.call(closeButtons, function (btn) {
        btn.addEventListener('click', function (event) {
          event.preventDefault();
          hideOverlay();
        });
      });
    }

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && overlay && overlay.style.display === 'flex') {
        hideOverlay();
      }
    });

    document.addEventListener('click', function (event) {
      var target = event.target;
      if (!(target instanceof HTMLElement)) {
        return;
      }
      var actionEl = target.closest('[data-action]');
      if (!actionEl) {
        return;
      }
      if (actionEl.dataset && actionEl.dataset.action === 'descargar-anexos') {
        event.preventDefault();
        if (actionEl.disabled) {
          return;
        }
        var anexosUrl = actionEl.getAttribute('data-anexos-url') || '';
        if (!anexosUrl) {
          showToast('Este contrato no tiene anexos.', 'error');
          return;
        }
        window.location.href = anexosUrl;
        return;
      }
      if (actionEl.dataset && actionEl.dataset.action === 'mostrar-documento') {
        event.preventDefault();
        if (actionEl.disabled) {
          return;
        }
        var url = actionEl.getAttribute('data-doc-url') || '';
        if (!url) {
          showToast('Este contrato no tiene documento adjunto.', 'error');
          return;
        }
        var nombre = actionEl.getAttribute('data-doc-nombre') || '';
        var entidad = actionEl.getAttribute('data-doc-entidad') || '';
        showOverlay(url, nombre, entidad);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    setupContractForms();
    setupAdjuntosContrato();
    setupHistorialModal();
    setupDocumentModal();
  });
})();
