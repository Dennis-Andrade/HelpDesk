(function () {
  'use strict';
  var toast = document.getElementById('ent-toast');
  var mainForm = document.querySelector('[data-role="tickets-filter-form"]');
  var resetBtn = document.querySelector('[data-action="tickets-reset"]');
  var exportMenu = document.querySelector('[data-role="tickets-export-menu"]');
  var exportToggle = exportMenu ? exportMenu.querySelector('[data-action="tickets-export-toggle"]') : null;
  var exportPanel = exportMenu ? exportMenu.querySelector('[data-export-panel]') : null;
  var exportOptions = exportPanel ? exportPanel.querySelectorAll('[data-export-option]') : [];
  var contratoMenu = document.querySelector('[data-role="contrato-menu"]');
  var contratoToggle = contratoMenu ? contratoMenu.querySelector('[data-action="contrato-toggle"]') : null;
  var contratoPanel = contratoMenu ? contratoMenu.querySelector('[data-contrato-panel]') : null;
  var followupModal = document.getElementById('ticket-followup-modal');
  var followupOpenBtn = document.querySelector('[data-action="followup-open"]');
  var followupCloseButtons = followupModal ? followupModal.querySelectorAll('[data-action="followup-close"]') : [];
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
  function getBasePath() {
    if (mainForm) {
      return mainForm.getAttribute('data-base-path') || mainForm.getAttribute('action') || '/comercial/gestion';
    }
    return '/comercial/gestion';
  }
  function setupTicketStepper() {
    var wrappers = document.querySelectorAll('.ticket-form[data-ticket-steps]');
    if (!wrappers.length) { return; }
    wrappers.forEach(function (wrapper) {
      var total = Number(wrapper.getAttribute('data-ticket-steps') || 0);
      if (!total) { return; }
      var form = wrapper.closest('form');
      var tabs = wrapper.querySelector('[data-ticket-tabs]');
      var labels = tabs ? tabs.querySelectorAll('[data-step-label]') : [];
      var steps = wrapper.querySelectorAll('[data-ticket-step]');
      var nextButtons = wrapper.querySelectorAll('[data-step-next]');
      var prevButtons = wrapper.querySelectorAll('[data-step-prev]');
      steps.forEach(function (section) {
        var inputs = section.querySelectorAll('input, select, textarea');
        inputs.forEach(function (input) {
          if (input.required) {
            input.setAttribute('data-step-required', '1');
          }
        });
      });
      function syncStep(step) {
        var current = Math.max(1, Math.min(total, step));
        wrapper.setAttribute('data-ticket-step', String(current));
        if (tabs) {
          tabs.style.setProperty('--ticket-step', String(current - 1));
          tabs.style.setProperty('--ticket-steps', String(total));
        }
        steps.forEach(function (section) {
          var index = Number(section.getAttribute('data-ticket-step') || 0);
          var active = index === current;
          section.hidden = !active;
          var inputs = section.querySelectorAll('input, select, textarea');
          inputs.forEach(function (input) {
            var shouldRequire = input.getAttribute('data-step-required') === '1';
            if (active && shouldRequire) {
              input.setAttribute('required', '');
            } else if (shouldRequire) {
              input.removeAttribute('required');
            }
          });
        });
        labels.forEach(function (label) {
          var index = Number(label.getAttribute('data-step-label') || 0);
          var active = index === current;
          label.classList.toggle('is-active', active);
          label.classList.toggle('is-complete', index < current);
        });
      }
      syncStep(Number(wrapper.getAttribute('data-ticket-step') || 1));
      nextButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (form && !form.reportValidity()) {
            return;
          }
          var current = Number(wrapper.getAttribute('data-ticket-step') || 1);
          syncStep(current + 1);
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      });
      prevButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          var current = Number(wrapper.getAttribute('data-ticket-step') || 1);
          syncStep(current - 1);
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      });
      labels.forEach(function (label) {
        label.style.cursor = 'pointer';
        label.addEventListener('click', function () {
          var targetStep = Number(label.getAttribute('data-step-label') || 1);
          syncStep(targetStep);
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      });
    });
  }
  if (toast) {
    autoDismissToast();
  }
  if (resetBtn && mainForm) {
    resetBtn.addEventListener('click', function (e) {
      e.preventDefault();
      mainForm.reset();
      window.location.href = getBasePath();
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
  if (contratoToggle && contratoPanel) {
    contratoToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var isOpen = contratoToggle.getAttribute('aria-expanded') === 'true';
      contratoToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
      if (isOpen) {
        contratoPanel.setAttribute('hidden', '');
      } else {
        contratoPanel.removeAttribute('hidden');
      }
    });
    document.addEventListener('click', function (e) {
      if (!contratoMenu.contains(e.target)) {
        contratoToggle.setAttribute('aria-expanded', 'false');
        contratoPanel.setAttribute('hidden', '');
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
        window.location.href = getBasePath() + '/exportar?' + query;
        exportToggle.setAttribute('aria-expanded', 'false');
        exportPanel.setAttribute('hidden', '');
      });
    });
  }
  if (followupModal && followupOpenBtn) {
    followupOpenBtn.addEventListener('click', function () {
      followupModal.showModal();
    });
  }
  if (followupModal && followupCloseButtons.length > 0) {
    followupCloseButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        followupModal.close();
      });
    });
  }
  setupTicketStepper();
  function setupFollowupEstado() {
    if (!followupModal) { return; }
    var tipoSelect = followupModal.querySelector('[data-followup-tipo]');
    var tipoHiddenInput = followupModal.querySelector('input[name="tipo"][type="hidden"]');
    var estadoSelect = followupModal.querySelector('[data-followup-estado]');
    var serviciosWrap = followupModal.querySelector('[data-followup-servicios-wrap]');
    var contratoFieldsWrap = followupModal.querySelector('[data-contrato-fields]');
    var representanteFieldsWrap = followupModal.querySelector('[data-representante-fields]');
    var recordatorioWraps = followupModal.querySelectorAll('[data-followup-recordatorio]');
    var recordatorioFecha = followupModal.querySelector('[data-followup-recordatorio-fecha]');
    var recordatorioDetalle = followupModal.querySelector('[data-followup-recordatorio-detalle]');
    var esContratoFijo = tipoHiddenInput && tipoHiddenInput.value === 'Contrato';
    if (!estadoSelect) { return; }
    if (!tipoSelect && !esContratoFijo) { return; }
    function getTipoValue() {
      if (esContratoFijo) {
        return 'Contrato';
      }
      return tipoSelect ? (tipoSelect.value || '') : '';
    }
    function syncEstadoOptions() {
      if (esContratoFijo) { return; }
      if (!tipoSelect) { return; }
      var tipo = tipoSelect.value || '';
      var options = estadoSelect.querySelectorAll('option[data-gestion-tipo]');
      var defaultOption = estadoSelect.querySelector('option[value=""]');
      if (tipo === '') {
        options.forEach(function (opt) {
          opt.hidden = true;
          opt.disabled = true;
        });
        if (defaultOption) {
          defaultOption.textContent = 'Selecciona primero el tipo';
        }
        estadoSelect.value = '';
      } else {
        if (defaultOption) {
          defaultOption.textContent = 'Selecciona el estado';
        }
        options.forEach(function (opt) {
          var optTipo = opt.getAttribute('data-gestion-tipo') || '';
          var visible = optTipo === tipo;
          opt.hidden = !visible;
          opt.disabled = !visible;
        });
        if (estadoSelect.value) {
          var selected = estadoSelect.querySelector('option[value="' + estadoSelect.value + '"]');
          if (selected && (selected.hidden || selected.disabled)) {
            estadoSelect.value = '';
          }
        }
      }
    }
    function isProceso(tipo, estado) {
      if (tipo === 'Propuesta') {
        return estado === 'En evaluación';
      }
      if (tipo === 'Contrato') {
        return estado === 'En negociación' || estado === 'Cerrado';
      }
      return false;
    }
    function isContratoNegociacion(tipo, estado) {
      return tipo === 'Contrato' && (estado === 'En negociación' || estado === 'Cerrado');
    }
    function syncRecordatorio() {
      var tipo = getTipoValue();
      var estado = estadoSelect.value || '';
      var mostrar = false;
      if (tipo === 'Propuesta') {
        mostrar = estado !== '' && estado !== 'Rechazada';
      } else if (tipo === 'Contrato') {
        mostrar = estado !== '' && estado !== 'Cerrado' && estado !== 'Cancelado';
      }
      if (recordatorioWraps && recordatorioWraps.length) {
        recordatorioWraps.forEach(function (wrap) {
          wrap.hidden = !mostrar;
        });
      }
      if (recordatorioFecha) {
        recordatorioFecha.required = false;
        if (!mostrar) {
          recordatorioFecha.value = '';
        }
      }
      if (recordatorioDetalle) {
        recordatorioDetalle.required = false;
        if (!mostrar) {
          recordatorioDetalle.value = '';
        }
      }
    }
    function syncServicios() {
      var tipo = getTipoValue();
      var estado = estadoSelect.value || '';
      var visibleServicios = isProceso(tipo, estado);
      var visibleContrato = isContratoNegociacion(tipo, estado);
      if (serviciosWrap) {
        serviciosWrap.hidden = !visibleServicios;
      }
      if (contratoFieldsWrap) {
        contratoFieldsWrap.hidden = !visibleContrato;
      }
      if (representanteFieldsWrap) {
        representanteFieldsWrap.hidden = !visibleContrato;
      }
      syncRecordatorio();
    }
    if (tipoSelect) {
      tipoSelect.addEventListener('change', function () {
        syncEstadoOptions();
        syncServicios();
      });
    }
    estadoSelect.addEventListener('change', function () {
      syncServicios();
    });
    syncEstadoOptions();
    syncServicios();
  }
  function setupFollowupServicios() {
    var grupos = document.querySelectorAll('[data-followup-servicios]');
    if (!grupos.length) { return; }
    grupos.forEach(function (grupo) {
      var matrixChip = grupo.querySelector('[data-servicio="matrix"]');
      var pjChip = grupo.querySelector('[data-servicio="pj"]');
      var sicChip = grupo.querySelector('[data-servicio="sic"]');
      var sisplaChip = grupo.querySelector('[data-servicio="sispla"]');
      var corefinChip = grupo.querySelector('[data-servicio="corefin"]');
      var riesgosChip = grupo.querySelector('[data-servicio="riesgos"]');
      var protecdatosChip = grupo.querySelector('[data-servicio="protecdatos"]');
      var matrixOpcionesWrap = grupo.parentElement.querySelector('[data-matrix-opciones]');
      var pjOpcionesWrap = grupo.parentElement.querySelector('[data-pj-opciones]');
      var sicLicenciasWrap = grupo.parentElement.querySelector('[data-sic-licencias]');
      var sisplaOpcionesWrap = grupo.parentElement.querySelector('[data-sispla-opciones]');
      var corefinOpcionesWrap = grupo.parentElement.querySelector('[data-corefin-opciones]');
      var riesgosOpcionesWrap = grupo.parentElement.querySelector('[data-riesgos-opciones]');
      var protecdatosOpcionesWrap = grupo.parentElement.querySelector('[data-protecdatos-opciones]');
      var propuestaTotales = grupo.parentElement.querySelector('[data-propuesta-totales]');
      var propuestaBase = grupo.parentElement.querySelector('[data-propuesta-base]');
      var licGratuitas = document.getElementById('sic_licencias_gratuitas');
      var licPago = document.getElementById('sic_licencias_pago');
      var licPagoPrecio = document.getElementById('sic_licencias_pago_precio');
      var licGrupo = document.getElementById('sic_licencias_grupo');
      var licGrupoPrecio = document.getElementById('sic_licencias_grupo_precio');
      var licTotales = document.getElementById('sic_licencias_totales');
      var licTotalesPrecio = document.getElementById('sic_licencias_totales_precio');
      var sicCorePrecio = document.getElementById('sic_core_precio');
      var matrixPrecio = document.getElementById('matrix_precio');
      var matrixPlaAutomatico = document.getElementById('matrix_pla_automatico');
      var matrixSaPrecio = document.getElementById('matrix_sa_precio');
      var matrixSaPrecioWrap = matrixOpcionesWrap ? matrixOpcionesWrap.querySelector('[data-matrix-sa-precio]') : null;
      var pjPrecio = document.getElementById('pj_precio');
      var sisplaPrecio = document.getElementById('sispla_precio');
      var sisplaPlaAutomatico = document.getElementById('sispla_listas_automaticas');
      var sisplaSaPrecio = document.getElementById('sispla_sa_precio');
      var sisplaSaPrecioWrap = sisplaOpcionesWrap ? sisplaOpcionesWrap.querySelector('[data-sispla-sa-precio]') : null;
      var corefinPrecio = document.getElementById('corefin_precio');
      var riesgosPrecio = document.getElementById('riesgos_precio');
      var protecdatosPrecio = document.getElementById('protecdatos_precio');
      var valorPropuesta = document.getElementById('valor_propuesta');
      var precioVenta = document.getElementById('precio_venta');
      var ivaPorcentaje = document.getElementById('iva_porcentaje');
      var ivaValor = document.getElementById('iva_valor');
      var totalPropuesta = document.getElementById('total_propuesta');
      var propuestaPeriodoInput = document.getElementById('propuesta_periodo');
      var descuentoPorcentaje = document.getElementById('descuento_porcentaje');
      var propuestaMensualValor = document.getElementById('propuesta_mensual_valor');
      var propuestaMensualDescuento = document.getElementById('propuesta_mensual_descuento');
      var propuestaMensualCierre = document.getElementById('propuesta_mensual_cierre');
      var propuestaAnualValor = document.getElementById('propuesta_anual_valor');
      var propuestaAnualDescuento = document.getElementById('propuesta_anual_descuento');
      var propuestaAnualCierre = document.getElementById('propuesta_anual_cierre');
      var periodoCards = propuestaBase ? propuestaBase.querySelectorAll('[data-propuesta-periodo-card]') : [];
      var precioVentaManual = false;
      function calcularLicenciasSIC() {
        if (!licGratuitas || !licPago || !licTotales) { return; }
        var gratuitas = parseInt(licGratuitas.value, 10) || 0;
        var pago = parseInt(licPago.value, 10) || 0;
        var grupoQty = licGrupo ? (parseInt(licGrupo.value, 10) || 0) : 0;
        var licenciasDeGrupo = grupoQty * 5;
        licTotales.value = gratuitas + pago + licenciasDeGrupo;
        var precioTotal = 0;
        if (licPagoPrecio) {
          var precioPorLicencia = parseFloat(licPagoPrecio.value) || 0;
          precioTotal += pago * precioPorLicencia;
        }
        if (licGrupoPrecio && licGrupo) {
          var precioPorGrupo = parseFloat(licGrupoPrecio.value) || 0;
          precioTotal += grupoQty * precioPorGrupo;
        }
        if (licTotalesPrecio) {
          licTotalesPrecio.value = precioTotal > 0 ? precioTotal.toFixed(2) : '';
        }
        calcularTotalesPropuesta();
      }
      function roundCierreValue(value) {
        if (value === null || value === undefined || value === '') { return 0; }
        var num = parseFloat(value);
        if (!isFinite(num)) { return 0; }
        if (num <= 0) { return 0; }
        var base = Math.floor(num);
        var cents = Math.round((num - base) * 100);
        if (cents >= 100) {
          base += 1;
          cents = 0;
        }
        if (cents >= 50) {
          base += 1;
        }
        return base;
      }
      function calcularTotalesPropuesta() {
        var subtotal = 0;
        function addPrecio(input, wrap) {
          if (!input || !wrap || wrap.hidden) { return; }
          if (input.getAttribute('data-locked') === '1' || input.disabled) { return; }
          subtotal += parseFloat(input.value) || 0;
        }
        function addPrecioSimple(input, wrap) {
          if (!input || !wrap || wrap.hidden) { return; }
          subtotal += parseFloat(input.value) || 0;
        }
        addPrecio(matrixPrecio, matrixOpcionesWrap);
        addPrecio(pjPrecio, pjOpcionesWrap);
        addPrecio(licTotalesPrecio, sicLicenciasWrap);
        addPrecio(sicCorePrecio, sicLicenciasWrap);
        addPrecio(sisplaPrecio, sisplaOpcionesWrap);
        addPrecioSimple(sisplaSaPrecio, sisplaOpcionesWrap);
        addPrecio(corefinPrecio, corefinOpcionesWrap);
        addPrecio(riesgosPrecio, riesgosOpcionesWrap);
        addPrecio(protecdatosPrecio, protecdatosOpcionesWrap);
        if (valorPropuesta) {
          valorPropuesta.value = subtotal > 0 ? subtotal.toFixed(2) : '';
        }
        var mensualBase = subtotal;
        var anualBase = subtotal * 12;
        if (propuestaMensualValor) {
          propuestaMensualValor.value = mensualBase > 0 ? mensualBase.toFixed(2) : '';
        }
        if (propuestaAnualValor) {
          propuestaAnualValor.value = anualBase > 0 ? anualBase.toFixed(2) : '';
        }
        var descMensual = propuestaMensualDescuento ? (parseFloat(propuestaMensualDescuento.value) || 0) : 0;
        var descAnual = propuestaAnualDescuento ? (parseFloat(propuestaAnualDescuento.value) || 0) : 0;
        if (descMensual > 99) { descMensual = 99; }
        if (descAnual > 99) { descAnual = 99; }
        var cierreMensual = mensualBase > 0 ? mensualBase - (mensualBase * (descMensual / 100)) : 0;
        var cierreAnual = anualBase > 0 ? anualBase - (anualBase * (descAnual / 100)) : 0;
        cierreMensual = roundCierreValue(cierreMensual);
        cierreAnual = roundCierreValue(cierreAnual);
        if (propuestaMensualCierre) {
          propuestaMensualCierre.value = cierreMensual > 0 ? String(cierreMensual) : '';
        }
        if (propuestaAnualCierre) {
          propuestaAnualCierre.value = cierreAnual > 0 ? String(cierreAnual) : '';
        }
        var periodo = propuestaPeriodoInput ? (propuestaPeriodoInput.value || 'mensual') : 'mensual';
        if (periodo !== 'anual' && periodo !== 'mensual') {
          periodo = 'mensual';
        }
        if (propuestaPeriodoInput) {
          propuestaPeriodoInput.value = periodo;
        }
        if (periodoCards && periodoCards.length) {
          periodoCards.forEach(function(card) {
            var cardPeriodo = card.getAttribute('data-propuesta-periodo-card');
            if (cardPeriodo === periodo) {
              card.classList.add('is-active');
              card.classList.remove('is-inactive');
            } else {
              card.classList.remove('is-active');
              card.classList.add('is-inactive');
            }
          });
        }
        var cierreSeleccionado = periodo === 'anual' ? cierreAnual : cierreMensual;
        if (precioVenta && !precioVentaManual) {
          precioVenta.value = cierreSeleccionado > 0 ? cierreSeleccionado.toFixed(2) : '';
        }
        if (descuentoPorcentaje) {
          var descuentoSeleccionado = periodo === 'anual' ? descAnual : descMensual;
          descuentoPorcentaje.value = descuentoSeleccionado > 0 ? descuentoSeleccionado.toFixed(2) : '';
        }
        var base = subtotal;
        if (precioVenta && precioVenta.value !== '') {
          base = parseFloat(precioVenta.value) || 0;
        }
        var ivaPorc = ivaPorcentaje ? (parseFloat(ivaPorcentaje.value) || 15) : 15;
        var ivaCalc = base * (ivaPorc / 100);
        if (ivaValor) {
          ivaValor.value = ivaCalc > 0 ? ivaCalc.toFixed(2) : '';
        }
        var totalFinal = base + ivaCalc;
        if (totalPropuesta) {
          totalPropuesta.value = totalFinal > 0 ? totalFinal.toFixed(2) : '';
        }
        var hayServicios = false;
        var todosChipsTemp = grupo.querySelectorAll('.chip input[type="checkbox"]:checked');
        hayServicios = todosChipsTemp.length > 0;
        if (propuestaTotales) {
          propuestaTotales.style.display = hayServicios ? 'block' : 'none';
        }
        if (propuestaBase) {
          propuestaBase.style.display = hayServicios ? 'block' : 'none';
        }
      }
      function syncSisplaSaPrecio() {
        if (!sisplaSaPrecioWrap || !sisplaPlaAutomatico) { return; }
        var showSa = sisplaPlaAutomatico.value === 'si';
        if (showSa) {
          sisplaSaPrecioWrap.removeAttribute('hidden');
        } else {
          sisplaSaPrecioWrap.setAttribute('hidden', '');
          if (sisplaSaPrecio) { sisplaSaPrecio.value = ''; }
        }
        calcularTotalesPropuesta();
      }
      function syncMatrixSaPrecio() {
        if (!matrixSaPrecioWrap || !matrixPlaAutomatico) { return; }
        var showSa = matrixPlaAutomatico.value === 'si';
        if (showSa) {
          matrixSaPrecioWrap.removeAttribute('hidden');
        } else {
          matrixSaPrecioWrap.setAttribute('hidden', '');
          if (matrixSaPrecio) { matrixSaPrecio.value = ''; }
        }
        calcularTotalesPropuesta();
      }
      function getCheckbox(chip) {
        return chip ? chip.querySelector('input[type="checkbox"]') : null;
      }
      function setLockedInput(input, locked) {
        if (!input) { return; }
        if (locked) {
          input.setAttribute('data-locked', '1');
          input.readOnly = true;
          input.value = '';
        } else {
          input.removeAttribute('data-locked');
          input.readOnly = false;
        }
      }
      function setChipLocked(chip, locked) {
        if (!chip) { return; }
        if (locked) {
          chip.classList.add('is-locked');
        } else {
          chip.classList.remove('is-locked');
        }
      }
      function forceChecked(chip) {
        var cb = getCheckbox(chip);
        if (cb && !cb.checked) {
          cb.checked = true;
          actualizarEstadoChip(chip);
        }
      }
      function forceUnchecked(chip) {
        var cb = getCheckbox(chip);
        if (cb && cb.checked) {
          cb.checked = false;
          actualizarEstadoChip(chip);
        }
      }
      function actualizarEstadoChip(chip) {
        if (!chip) { return; }
        var cb = getCheckbox(chip);
        if (cb && cb.checked) {
          chip.classList.add('is-checked');
        } else {
          chip.classList.remove('is-checked');
        }
      }
      function actualizarVentana(wrap, mostrar, precioInput) {
        if (!wrap) { return; }
        if (mostrar) {
          wrap.removeAttribute('hidden');
        } else {
          wrap.setAttribute('hidden', '');
          if (precioInput) { precioInput.value = ''; }
          var inputs = wrap.querySelectorAll('input');
          inputs.forEach(function (input) { input.value = ''; });
          var selects = wrap.querySelectorAll('select');
          selects.forEach(function (select) { select.value = ''; });
        }
      }
      function clampMaxInput(input) {
        if (!input) { return; }
        var maxAttr = input.getAttribute('max');
        if (!maxAttr) { return; }
        var max = parseFloat(maxAttr);
        if (!isFinite(max)) { return; }
        if (input.value === '') { return; }
        var value = parseFloat(input.value);
        if (!isFinite(value)) { return; }
        if (value > max) {
          input.value = String(max);
        }
      }
      var lastChangedChip = null;
      function actualizarTodasVentanas() {
        var matrixCb = getCheckbox(matrixChip);
        var pjCb = getCheckbox(pjChip);
        var sicCb = getCheckbox(sicChip);
        var sisplaCb = getCheckbox(sisplaChip);
        var corefinCb = getCheckbox(corefinChip);
        var riesgosCb = getCheckbox(riesgosChip);
        var protecdatosCb = getCheckbox(protecdatosChip);
        var matrixChecked = matrixCb && matrixCb.checked;
        var pjChecked = pjCb && pjCb.checked;
        var sicChecked = sicCb && sicCb.checked;
        var sisplaChecked = sisplaCb && sisplaCb.checked;
        var corefinChecked = corefinCb && corefinCb.checked;
        var riesgosChecked = riesgosCb && riesgosCb.checked;
        var protecdatosChecked = protecdatosCb && protecdatosCb.checked;
        var matrixWasUnchecked = lastChangedChip === matrixChip && !matrixChecked;
        if (matrixWasUnchecked) {
          forceUnchecked(pjChip);
          forceUnchecked(sicChip);
          forceUnchecked(sisplaChip);
          pjChecked = false;
          sicChecked = false;
          sisplaChecked = false;
        }
        if (corefinChecked && !matrixWasUnchecked) {
          forceChecked(matrixChip);
          matrixChecked = true;
        }
        if (pjChecked && sicChecked && sisplaChecked && !matrixChecked && !matrixWasUnchecked) {
          forceChecked(matrixChip);
          matrixChecked = true;
        }
        if (matrixChecked) {
          forceChecked(pjChip);
          forceChecked(sicChip);
          forceChecked(sisplaChip);
        } else {
          if (pjChecked) {
            forceChecked(sicChip);
          }
          if (sisplaChecked) {
            forceChecked(sicChip);
          }
        }
        lastChangedChip = null;
        matrixChecked = matrixCb && matrixCb.checked;
        pjChecked = pjCb && pjCb.checked;
        sicChecked = sicCb && sicCb.checked;
        sisplaChecked = sisplaCb && sisplaCb.checked;
        corefinChecked = corefinCb && corefinCb.checked;
        var showSic = sicChecked || matrixChecked || pjChecked || sisplaChecked;
        var showSispla = sisplaChecked && !matrixChecked;
        var showPj = pjChecked && !matrixChecked;
        actualizarVentana(matrixOpcionesWrap, matrixChecked, null);
        actualizarVentana(pjOpcionesWrap, showPj, pjPrecio);
        if (pjOpcionesWrap) {
          if (matrixChecked) {
            pjOpcionesWrap.setAttribute('hidden', '');
            pjOpcionesWrap.style.display = 'none';
          } else {
            pjOpcionesWrap.style.display = '';
          }
        }
        actualizarVentana(sicLicenciasWrap, showSic, null);
        actualizarVentana(sisplaOpcionesWrap, showSispla, sisplaPrecio);
        actualizarVentana(corefinOpcionesWrap, corefinChecked, corefinPrecio);
        actualizarVentana(riesgosOpcionesWrap, riesgosChecked, riesgosPrecio);
        actualizarVentana(protecdatosOpcionesWrap, protecdatosChecked, protecdatosPrecio);
        var lockBundle = matrixChecked;
        if (sicLicenciasWrap) {
          sicLicenciasWrap.classList.remove('is-locked');
        }
        if (sisplaOpcionesWrap) {
          sisplaOpcionesWrap.classList.toggle('is-locked', lockBundle);
        }
        setLockedInput(licPagoPrecio, false);
        setLockedInput(licGrupoPrecio, false);
        setLockedInput(sicCorePrecio, false);
        setLockedInput(sisplaPrecio, lockBundle);
        setChipLocked(pjChip, lockBundle);
        setChipLocked(sicChip, lockBundle);
        setChipLocked(sisplaChip, lockBundle);
        syncSisplaSaPrecio();
        syncMatrixSaPrecio();
        calcularTotalesPropuesta();
      }
      var preciosInputs = [matrixPrecio, matrixSaPrecio, pjPrecio, licPagoPrecio, licGrupoPrecio, sicCorePrecio, sisplaPrecio, sisplaSaPrecio, corefinPrecio, riesgosPrecio, protecdatosPrecio];
      preciosInputs.forEach(function (input) {
        if (input) {
          input.addEventListener('input', function() {
            clampMaxInput(input);
            calcularTotalesPropuesta();
          });
        }
      });
      function setPeriodoPropuesta(periodo) {
        if (!propuestaPeriodoInput) { return; }
        propuestaPeriodoInput.value = periodo === 'anual' ? 'anual' : 'mensual';
        precioVentaManual = false;
        calcularTotalesPropuesta();
      }
      if (precioVenta) {
        precioVenta.addEventListener('input', function() {
          precioVentaManual = true;
          var base = parseFloat(precioVenta.value) || 0;
          var ivaPorc = ivaPorcentaje ? (parseFloat(ivaPorcentaje.value) || 15) : 15;
          var ivaCalc = base * (ivaPorc / 100);
          if (ivaValor) {
            ivaValor.value = ivaCalc > 0 ? ivaCalc.toFixed(2) : '';
          }
          var totalFinal = base + ivaCalc;
          if (totalPropuesta) {
            totalPropuesta.value = totalFinal > 0 ? totalFinal.toFixed(2) : '';
          }
        });
      }
      if (licGratuitas) { licGratuitas.addEventListener('input', calcularLicenciasSIC); }
      if (licPago) { licPago.addEventListener('input', calcularLicenciasSIC); }
      if (licPagoPrecio) { licPagoPrecio.addEventListener('input', calcularLicenciasSIC); }
      if (licGrupo) { licGrupo.addEventListener('input', calcularLicenciasSIC); }
      if (licGrupoPrecio) { licGrupoPrecio.addEventListener('input', calcularLicenciasSIC); }
      if (ivaPorcentaje) {
        ivaPorcentaje.addEventListener('input', function() {
          clampMaxInput(ivaPorcentaje);
          calcularTotalesPropuesta();
        });
      }
      if (propuestaMensualDescuento) {
        propuestaMensualDescuento.addEventListener('input', function() {
          setPeriodoPropuesta('mensual');
          clampMaxInput(propuestaMensualDescuento);
        });
      }
      if (propuestaAnualDescuento) {
        propuestaAnualDescuento.addEventListener('input', function() {
          setPeriodoPropuesta('anual');
          clampMaxInput(propuestaAnualDescuento);
        });
      }
      if (propuestaMensualCierre) {
        propuestaMensualCierre.addEventListener('input', function() {
          setPeriodoPropuesta('mensual');
          var base = parseFloat(propuestaMensualValor ? propuestaMensualValor.value : '') || 0;
          var cierre = roundCierreValue(propuestaMensualCierre.value);
          propuestaMensualCierre.value = cierre > 0 ? String(cierre) : '';
          var descuento = 0;
          if (base > 0) {
            descuento = ((base - cierre) / base) * 100;
            if (descuento < 0) { descuento = 0; }
            if (descuento > 99) { descuento = 99; }
          }
          if (propuestaMensualDescuento) {
            propuestaMensualDescuento.value = descuento > 0 ? descuento.toFixed(2) : '';
          }
          calcularTotalesPropuesta();
        });
      }
      if (propuestaAnualCierre) {
        propuestaAnualCierre.addEventListener('input', function() {
          setPeriodoPropuesta('anual');
          var base = parseFloat(propuestaAnualValor ? propuestaAnualValor.value : '') || 0;
          var cierre = roundCierreValue(propuestaAnualCierre.value);
          propuestaAnualCierre.value = cierre > 0 ? String(cierre) : '';
          var descuento = 0;
          if (base > 0) {
            descuento = ((base - cierre) / base) * 100;
            if (descuento < 0) { descuento = 0; }
            if (descuento > 99) { descuento = 99; }
          }
          if (propuestaAnualDescuento) {
            propuestaAnualDescuento.value = descuento > 0 ? descuento.toFixed(2) : '';
          }
          calcularTotalesPropuesta();
        });
      }
      if (periodoCards && periodoCards.length) {
        periodoCards.forEach(function(card) {
          card.addEventListener('click', function() {
            var periodoCard = card.getAttribute('data-propuesta-periodo-card');
            if (periodoCard) {
              setPeriodoPropuesta(periodoCard);
            }
          });
          card.addEventListener('focusin', function() {
            var periodoCard = card.getAttribute('data-propuesta-periodo-card');
            if (periodoCard) {
              setPeriodoPropuesta(periodoCard);
            }
          });
        });
      }
      if (sisplaPlaAutomatico) {
        sisplaPlaAutomatico.addEventListener('change', syncSisplaSaPrecio);
      }
      if (matrixPlaAutomatico) {
        matrixPlaAutomatico.addEventListener('change', syncMatrixSaPrecio);
      }
      var todosChips = grupo.querySelectorAll('.chip');
      todosChips.forEach(function (chip) {
        var cb = getCheckbox(chip);
        if (!cb) { return; }
        cb.addEventListener('change', function () {
          lastChangedChip = chip;
          actualizarEstadoChip(chip);
          actualizarTodasVentanas();
        });
      });
      calcularLicenciasSIC();
      actualizarTodasVentanas();
    });
  }
  setupFollowupEstado();
  setupFollowupServicios();
  function setupPropuestaToggle() {
    var categoriaSelect = document.getElementById('ticket-categoria');
    var propuestaSelect = document.getElementById('ticket-propuesta-estado');
    var fechaWrap = document.getElementById('propuesta-fecha-wrap');
    var fechaInput = document.getElementById('ticket-propuesta-fecha');
    var recordatorioWrap = document.getElementById('propuesta-recordatorio-wrap');
    var recordatorioFecha = document.getElementById('ticket-propuesta-recordatorio');
    var recordatorioDetalle = document.getElementById('ticket-propuesta-recordatorio-detalle');
    var propuestaWrap = propuestaSelect ? propuestaSelect.closest('.form-field') : null;
    function syncAllVisibility() {
      var categoria = categoriaSelect ? categoriaSelect.value : '';
      var esPropuesta = categoria === 'Propuesta';
      var esContrato = categoria === 'Contrato';
      var esGestionProspecto = esPropuesta || esContrato;
      if (propuestaWrap) {
        propuestaWrap.style.display = esPropuesta ? '' : 'none';
      }
      if (fechaWrap) {
        if (!esPropuesta) {
          fechaWrap.hidden = true;
        } else if (propuestaSelect && propuestaSelect.value === 'enviado') {
          fechaWrap.hidden = false;
          if (fechaInput && fechaInput.value === '') {
            var now = new Date();
            var year = now.getFullYear();
            var month = String(now.getMonth() + 1).padStart(2, '0');
            var day = String(now.getDate()).padStart(2, '0');
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            fechaInput.value = year + '-' + month + '-' + day + 'T' + hours + ':' + minutes;
          }
        } else {
          fechaWrap.hidden = true;
        }
      }
      if (recordatorioWrap) {
        recordatorioWrap.hidden = !esGestionProspecto;
      }
      if (recordatorioFecha) {
        recordatorioFecha.required = false;
      }
      if (recordatorioDetalle) {
        recordatorioDetalle.required = false;
      }
      if (!esGestionProspecto) {
        if (recordatorioFecha) {
          recordatorioFecha.value = '';
        }
        if (recordatorioDetalle) {
          recordatorioDetalle.value = '';
        }
      }
    }
    if (categoriaSelect) {
      categoriaSelect.addEventListener('change', syncAllVisibility);
    }
    if (propuestaSelect) {
      propuestaSelect.addEventListener('change', syncAllVisibility);
    }
    syncAllVisibility();
  }
  setupPropuestaToggle();
})();
