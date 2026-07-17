(function () {
  'use strict';
  function ready(fn) {
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }
  function setupTipoToggle() {
    var base = document.getElementById('tipo_entidad_base');
    var hidden = document.getElementById('tipo_entidad');
    var financiero = document.getElementById('tipo_entidad_financiero');
    var noFinanciero = document.getElementById('tipo_entidad_no_financiero');
    var financieroWrap = document.getElementById('tipo_financiero_wrap');
    var noFinWrap = document.getElementById('tipo_no_financiero_wrap');
    var segmentoWrap = document.getElementById('segmento_wrap');
    var redWrap = document.getElementById('red_wrap');
    var grupoWrap = document.getElementById('grupo_wrap');
    var actividadWrap = document.getElementById('actividad_wrap');
    if (!base || !hidden) { return; }
    function resetSelect(wrapper) {
      if (!wrapper) { return; }
      var select = wrapper.querySelector('select');
      if (select) {
        select.value = '';
      }
    }
    var groupTypes = ['caja_ahorros', 'banca_segundo_piso', 'casa_valores'];
    function setGroupOptions(tipo, current) {
      if (!grupoWrap) { return; }
      var select = grupoWrap.querySelector('select');
      if (!select) { return; }
      var options = [];
      if (tipo === 'casa_valores' || tipo === 'banca_segundo_piso') {
        options = ['1'];
      } else if (tipo === 'caja_ahorros') {
        options = ['1', '2', '3'];
      }
      select.innerHTML = '<option value="">-- N/A --</option>';
      options.forEach(function (value) {
        var option = document.createElement('option');
        option.value = value;
        option.textContent = 'Grupo ' + value;
        if (current && String(current) === value) {
          option.selected = true;
        }
        select.appendChild(option);
      });
      if (!current || options.indexOf(String(current)) === -1) {
        select.value = options.length === 1 ? options[0] : '';
      }
    }
    function setGroupOptionsNoFinanciero(current) {
      if (!grupoWrap) { return; }
      var select = grupoWrap.querySelector('select');
      if (!select) { return; }
      var options = ['1', '2', '3'];
      select.innerHTML = '<option value="">-- Seleccione grupo --</option>';
      options.forEach(function (value) {
        var option = document.createElement('option');
        option.value = value;
        option.textContent = 'Grupo ' + value;
        if (current && String(current) === value) {
          option.selected = true;
        }
        select.appendChild(option);
      });
      if (!current || options.indexOf(String(current)) === -1) {
        select.value = '';
      }
    }
    function sync() {
      var baseValue = base.value === 'sujeto_no_financiero' ? base.value : 'sujeto_financiero';
      var finValue = financiero ? financiero.value : 'cooperativa';
      var noFinValue = noFinanciero ? noFinanciero.value : 'sujeto_natural';
      if (financieroWrap) {
        if (baseValue === 'sujeto_financiero') {
          financieroWrap.removeAttribute('hidden');
          financieroWrap.style.cssText = 'display: flex; flex-direction: column; gap: .45rem;';
          if (financiero && financiero.value === '') {
            financiero.value = finValue || 'cooperativa';
          }
        } else {
          financieroWrap.setAttribute('hidden', '');
          financieroWrap.style.cssText = 'display: none !important;';
        }
      }
      if (noFinWrap) {
        if (baseValue === 'sujeto_no_financiero') {
          noFinWrap.removeAttribute('hidden');
          noFinWrap.style.cssText = 'display: flex; flex-direction: column; gap: .45rem;';
          if (noFinanciero && noFinanciero.value === '') {
            noFinanciero.value = noFinValue || 'sujeto_natural';
          }
        } else {
          noFinWrap.setAttribute('hidden', '');
          noFinWrap.style.cssText = 'display: none !important;';
        }
      }
      var selectedTipo = 'cooperativa';
      if (baseValue === 'sujeto_no_financiero') {
        selectedTipo = noFinanciero ? noFinanciero.value : 'sujeto_natural';
      } else {
        selectedTipo = financiero ? financiero.value : 'cooperativa';
      }
      hidden.value = selectedTipo || 'cooperativa';
      var showSegmento = baseValue === 'sujeto_financiero' && selectedTipo === 'cooperativa';
      if (segmentoWrap) {
        segmentoWrap.style.cssText = showSegmento ? 'display: flex; flex-direction: column; gap: .45rem;' : 'display: none;';
        if (!showSegmento) {
          resetSelect(segmentoWrap);
        }
      }
      if (redWrap) {
        redWrap.style.cssText = showSegmento ? 'display: flex; flex-direction: column; gap: .45rem;' : 'display: none;';
        if (!showSegmento) {
          resetSelect(redWrap);
        }
      }
      var showGrupoFinanciero = groupTypes.indexOf(selectedTipo) !== -1;
      var showGrupoNoFinanciero = baseValue === 'sujeto_no_financiero' && selectedTipo === 'sujeto_juridico';
      var showGrupo = showGrupoFinanciero || showGrupoNoFinanciero;
      if (grupoWrap) {
        grupoWrap.style.cssText = showGrupo ? 'display: flex; flex-direction: column; gap: .45rem;' : 'display: none;';
        if (showGrupo) {
          var select = grupoWrap.querySelector('select');
          var current = select ? select.value : '';
          if (showGrupoNoFinanciero) {
            setGroupOptionsNoFinanciero(current);
          } else {
            setGroupOptions(selectedTipo, current);
          }
        } else {
          resetSelect(grupoWrap);
        }
      }
      var showActividad = baseValue === 'sujeto_no_financiero' && selectedTipo === 'sujeto_juridico';
      if (actividadWrap) {
        actividadWrap.style.display = showActividad ? 'block' : 'none';
        if (!showActividad) {
          var actSelect = actividadWrap.querySelector('select');
          if (actSelect) {
            actSelect.value = '';
          }
        }
      }
    }
    base.addEventListener('change', sync);
    if (financiero) {
      financiero.addEventListener('change', sync);
    }
    if (noFinanciero) {
      noFinanciero.addEventListener('change', sync);
    }
    sync();
  }
  function setupCantones() {
    var provincia = document.getElementById('provincia_id');
    var canton = document.getElementById('canton_id');
    if (!provincia || !canton) { return; }
    var baseUrl = provincia.getAttribute('data-cantones-url') || '/shared/cantones';
    function setOptions(items, selected) {
      canton.innerHTML = '<option value="">-- Seleccione --</option>';
      (items || []).forEach(function (item) {
        var id = item && item.id ? String(item.id) : '';
        if (!id) { return; }
        var option = document.createElement('option');
        option.value = id;
        option.textContent = item.nombre ? String(item.nombre) : ('Canton ' + id);
        if (selected && String(selected) === id) {
          option.selected = true;
        }
        canton.appendChild(option);
      });
      canton.disabled = false;
    }
    function load(provinciaId, selected) {
      if (!provinciaId) {
        setOptions([], null);
        return;
      }
      canton.disabled = true;
      fetch(baseUrl + '?provincia_id=' + encodeURIComponent(provinciaId), { headers: { 'Accept': 'application/json' } })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('cantones');
          }
          return response.json();
        })
        .then(function (data) {
          setOptions(Array.isArray(data) ? data : [], selected);
        })
        .catch(function () {
          setOptions([], null);
        });
    }
    provincia.addEventListener('change', function () {
      load(provincia.value, null);
    });
    var selected = canton.getAttribute('data-selected') || provincia.getAttribute('data-canton-selected') || canton.value;
    if (provincia.value) {
      load(provincia.value, selected);
    }
  }
  function setupNombreUppercase() {
    var inputs = document.querySelectorAll('[data-prospecto-name]');
    if (!inputs.length) { return; }
    inputs.forEach(function (input) {
      input.addEventListener('input', function () {
        var start = input.selectionStart;
        var end = input.selectionEnd;
        input.value = input.value.toUpperCase();
        if (start !== null && end !== null) {
          input.setSelectionRange(start, end);
        }
      });
    });
  }
  function setupServiciosBloqueo() {
    var grupos = document.querySelectorAll('[data-servicios-group]');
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
        addPrecioSimple(matrixSaPrecio, matrixOpcionesWrap);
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
      var preciosInputs = [matrixPrecio, matrixSaPrecio, pjPrecio, licPagoPrecio, licGrupoPrecio, sicCorePrecio, sisplaPrecio, sisplaSaPrecio, corefinPrecio, riesgosPrecio, protecdatosPrecio];
      preciosInputs.forEach(function(input) {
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
        var showMatrix = matrixChecked;
        var showSispla = sisplaChecked;
        var showPj = pjChecked && !matrixChecked;
        actualizarVentana(matrixOpcionesWrap, showMatrix, matrixPrecio);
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
        actualizarVentana(sisplaOpcionesWrap, showSispla, null);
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
        var sisplaPrecioLocked = sisplaOpcionesWrap ? sisplaOpcionesWrap.querySelector('[data-sispla-precio-locked]') : null;
        if (sisplaPrecioLocked) {
          sisplaPrecioLocked.readOnly = true;
          sisplaPrecioLocked.disabled = true;
        } else if (sisplaPrecio) {
          setLockedInput(sisplaPrecio, lockBundle);
        }
        setChipLocked(pjChip, lockBundle);
        setChipLocked(sicChip, lockBundle);
        setChipLocked(sisplaChip, lockBundle);
        syncSisplaSaPrecio();
        syncMatrixSaPrecio();
        calcularTotalesPropuesta();
      }
      function actualizarVentana(wrap, mostrar, precioInput) {
        if (!wrap) { return; }
        if (mostrar) {
          wrap.removeAttribute('hidden');
        } else {
          wrap.setAttribute('hidden', '');
          if (precioInput) { precioInput.value = ''; }
          var inputs = wrap.querySelectorAll('input');
          inputs.forEach(function(input) { input.value = ''; });
          var selects = wrap.querySelectorAll('select');
          selects.forEach(function(select) { select.value = ''; });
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
      actualizarTodasVentanas();
    });
  }
  function setupActividadEconomica() {
    var botones = document.querySelectorAll('[data-action="actividad-toggle"]');
    if (!botones.length) {
      return;
    }
    botones.forEach(function(btnAgregar) {
      var container = btnAgregar.closest('.actividad-economica-container') || btnAgregar.closest('form') || document.body;
      if (container.dataset.actividadReady === '1') {
        return;
      }
      container.dataset.actividadReady = '1';
      var btnCancelar = container.querySelector('[data-action="actividad-cancelar"]');
      var btnGuardar = container.querySelector('[data-action="actividad-guardar"]');
      var btnEliminar = container.querySelector('[data-action="actividad-eliminar"]');
      var selectWrap = container.querySelector('#actividad_select_wrap');
      var nuevaWrap = container.querySelector('#actividad_nueva_wrap');
      var selectActividad = container.querySelector('#actividad_economica_id');
      var inputNueva = container.querySelector('#actividad_economica_nueva');
      var feedback = container.querySelector('#actividad_nueva_feedback');
      if (!selectWrap || !nuevaWrap) {
        return;
      }
      function mostrarFeedback(mensaje, tipo) {
        if (!feedback) { return; }
        feedback.textContent = mensaje;
        feedback.className = 'actividad-feedback actividad-feedback--' + tipo;
        feedback.style.display = 'block';
      }
      function ocultarFeedback() {
        if (!feedback) { return; }
        feedback.style.display = 'none';
        feedback.textContent = '';
      }
      function mostrarNuevaActividad() {
        selectWrap.style.display = 'none';
        nuevaWrap.style.display = 'flex';
        nuevaWrap.style.flexDirection = 'column';
        nuevaWrap.style.gap = '0.5rem';
        ocultarFeedback();
        if (selectActividad) {
          selectActividad.value = '';
        }
        if (inputNueva) {
          inputNueva.value = '';
          inputNueva.focus();
        }
      }
      function mostrarSelectActividad(nuevoId) {
        nuevaWrap.style.display = 'none';
        selectWrap.style.display = 'flex';
        selectWrap.style.flexDirection = 'column';
        selectWrap.style.gap = '0.5rem';
        ocultarFeedback();
        if (inputNueva) {
          inputNueva.value = '';
        }
        if (selectActividad) {
          if (nuevoId) {
            selectActividad.value = String(nuevoId);
          }
          selectActividad.focus();
        }
      }
      function agregarOpcionAlSelect(id, nombre) {
        if (!selectActividad) { return; }
        var existe = false;
        for (var i = 0; i < selectActividad.options.length; i++) {
          if (selectActividad.options[i].value === String(id)) {
            existe = true;
            break;
          }
        }
        if (!existe) {
          var option = document.createElement('option');
          option.value = String(id);
          option.textContent = nombre;
          var opciones = Array.from(selectActividad.options).slice(1);
          opciones.push(option);
          opciones.sort(function(a, b) {
            return a.textContent.localeCompare(b.textContent);
          });
          while (selectActividad.options.length > 1) {
            selectActividad.remove(1);
          }
          opciones.forEach(function(opt) {
            selectActividad.appendChild(opt);
          });
        }
      }
      function reconstruirOpciones(items, selected) {
        if (!selectActividad) { return; }
        selectActividad.innerHTML = '';
        var optBase = document.createElement('option');
        optBase.value = '';
        optBase.textContent = 'Selecciona una actividad';
        selectActividad.appendChild(optBase);
        if (Array.isArray(items)) {
          items.forEach(function(item) {
            if (!item || !item.id) { return; }
            var option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.nombre || option.value;
            selectActividad.appendChild(option);
          });
        }
        selectActividad.value = selected ? String(selected) : '';
      }
      function guardarActividad() {
        var nombre = inputNueva ? inputNueva.value.trim() : '';
        if (nombre === '') {
          mostrarFeedback('Ingrese el nombre de la actividad', 'error');
          if (inputNueva) { inputNueva.focus(); }
          return;
        }
        if (btnGuardar) {
          btnGuardar.disabled = true;
          btnGuardar.textContent = 'Guardando...';
        }
        ocultarFeedback();
        fetch('/comercial/actividades-economicas', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ nombre: nombre })
        })
        .then(function(response) {
          return response.json().then(function(data) {
            return { ok: response.ok, data: data };
          });
        })
        .then(function(result) {
          if (btnGuardar) {
            btnGuardar.disabled = false;
            btnGuardar.textContent = 'Guardar actividad';
          }
          if (!result.ok) {
            mostrarFeedback(result.data.error || 'Error al guardar', 'error');
            return;
          }
          agregarOpcionAlSelect(result.data.id, result.data.nombre);
          mostrarFeedback('Actividad guardada correctamente', 'success');
          setTimeout(function() {
            mostrarSelectActividad(result.data.id);
          }, 1000);
        })
        .catch(function() {
          if (btnGuardar) {
            btnGuardar.disabled = false;
            btnGuardar.textContent = 'Guardar actividad';
          }
          mostrarFeedback('Error de conexión', 'error');
        });
      }
      function eliminarActividad() {
        if (!selectActividad) { return; }
        var id = parseInt(selectActividad.value, 10);
        if (!id) {
          mostrarFeedback('Selecciona una actividad para eliminar', 'error');
          return;
        }
        if (!window.confirm('¿Estás seguro de eliminarla?')) {
          return;
        }
        if (btnEliminar) {
          btnEliminar.disabled = true;
        }
        ocultarFeedback();
        fetch('/comercial/actividades-economicas/eliminar', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ id: id })
        })
        .then(function(response) {
          return response.json().then(function(data) {
            return { ok: response.ok, data: data };
          });
        })
        .then(function(result) {
          if (btnEliminar) {
            btnEliminar.disabled = false;
          }
          if (!result.ok || !result.data || result.data.ok === false) {
            mostrarFeedback(result.data && result.data.error ? result.data.error : 'No se pudo eliminar la actividad', 'error');
            return;
          }
          reconstruirOpciones(result.data.items || [], '');
          mostrarFeedback('Actividad eliminada correctamente', 'success');
        })
        .catch(function() {
          if (btnEliminar) {
            btnEliminar.disabled = false;
          }
          mostrarFeedback('Error de conexión', 'error');
        });
      }
      btnAgregar.addEventListener('click', function(e) {
        e.preventDefault();
        mostrarNuevaActividad();
      });
      if (btnCancelar) {
        btnCancelar.addEventListener('click', function(e) {
          e.preventDefault();
          mostrarSelectActividad(null);
        });
      }
      if (btnGuardar) {
        btnGuardar.addEventListener('click', function(e) {
          e.preventDefault();
          guardarActividad();
        });
      }
      if (btnEliminar) {
        btnEliminar.addEventListener('click', function(e) {
          e.preventDefault();
          eliminarActividad();
        });
      }
      if (inputNueva) {
        inputNueva.addEventListener('keydown', function(e) {
          if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            e.stopPropagation();
            guardarActividad();
          }
        });
      }
    });
  }
  function setupRedes() {
    var btnAgregar = document.querySelector('[data-action="red-toggle"]');
    var btnCancelar = document.querySelector('[data-action="red-cancelar"]');
    var btnGuardar = document.querySelector('[data-action="red-guardar"]');
    var btnEliminar = document.querySelector('[data-action="red-eliminar"]');
    var selectWrap = document.getElementById('red_select_wrap');
    var nuevaWrap = document.getElementById('red_nueva_wrap');
    var selectRed = document.getElementById('red');
    var inputNueva = document.getElementById('red_nueva');
    var feedback = document.getElementById('red_nueva_feedback');
    if (!selectWrap || !nuevaWrap || !selectRed) {
      return;
    }
    function mostrarFeedback(mensaje, tipo) {
      if (!feedback) { return; }
      feedback.textContent = mensaje;
      feedback.className = 'actividad-feedback actividad-feedback--' + tipo;
      feedback.style.display = 'block';
    }
    function ocultarFeedback() {
      if (!feedback) { return; }
      feedback.style.display = 'none';
      feedback.textContent = '';
    }
    function mostrarNuevaRed() {
      selectWrap.style.display = 'none';
      nuevaWrap.style.display = 'flex';
      nuevaWrap.style.flexDirection = 'column';
      nuevaWrap.style.gap = '0.5rem';
      ocultarFeedback();
      if (selectRed) {
        selectRed.value = '';
      }
      if (inputNueva) {
        inputNueva.value = '';
        inputNueva.focus();
      }
    }
    function mostrarSelectRed(selected) {
      nuevaWrap.style.display = 'none';
      selectWrap.style.display = 'flex';
      selectWrap.style.flexDirection = 'column';
      selectWrap.style.gap = '0.5rem';
      ocultarFeedback();
      if (inputNueva) {
        inputNueva.value = '';
      }
      if (selectRed) {
        if (selected) {
          selectRed.value = String(selected);
        }
        selectRed.focus();
      }
    }
    function reconstruirOpciones(items, selected) {
      if (!selectRed) { return; }
      selectRed.innerHTML = '';
      var optBase = document.createElement('option');
      optBase.value = '';
      optBase.textContent = '-- Ninguna --';
      selectRed.appendChild(optBase);
      if (Array.isArray(items)) {
        items.forEach(function(item) {
          if (!item || !item.codigo) { return; }
          var option = document.createElement('option');
          option.value = item.codigo;
          option.textContent = item.nombre || item.codigo;
          selectRed.appendChild(option);
        });
      }
      selectRed.value = selected ? String(selected) : '';
    }
    function guardarRed() {
      var nombre = inputNueva ? inputNueva.value.trim() : '';
      if (nombre === '') {
        mostrarFeedback('Ingrese el nombre de la red', 'error');
        if (inputNueva) { inputNueva.focus(); }
        return;
      }
      if (btnGuardar) {
        btnGuardar.disabled = true;
        btnGuardar.textContent = 'Guardando...';
      }
      ocultarFeedback();
      var codigo = nombre.toUpperCase();
      fetch('/comercial/redes', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ codigo: codigo, nombre: nombre })
      })
      .then(function(response) {
        return response.json().then(function(data) {
          return { ok: response.ok, data: data };
        });
      })
      .then(function(result) {
        if (btnGuardar) {
          btnGuardar.disabled = false;
          btnGuardar.textContent = 'Guardar red';
        }
        if (!result.ok || !result.data || result.data.ok === false) {
          mostrarFeedback(result.data && result.data.error ? result.data.error : 'No se pudo guardar la red', 'error');
          return;
        }
        reconstruirOpciones(result.data.items || [], result.data.red ? result.data.red.codigo : codigo);
        mostrarFeedback('Red guardada correctamente', 'success');
        setTimeout(function() {
          mostrarSelectRed(result.data.red ? result.data.red.codigo : codigo);
        }, 1000);
      })
      .catch(function() {
        if (btnGuardar) {
          btnGuardar.disabled = false;
          btnGuardar.textContent = 'Guardar red';
        }
        mostrarFeedback('Error de conexión', 'error');
      });
    }
    function eliminarRed() {
      if (!selectRed) { return; }
      var codigo = selectRed.value || '';
      if (codigo === '') {
        mostrarFeedback('Selecciona una red para eliminar', 'error');
        return;
      }
      if (!window.confirm('¿Estás seguro de eliminarla?')) {
        return;
      }
      if (btnEliminar) {
        btnEliminar.disabled = true;
      }
      ocultarFeedback();
      fetch('/comercial/redes/eliminar', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ codigo: codigo })
      })
      .then(function(response) {
        return response.json().then(function(data) {
          return { ok: response.ok, data: data };
        });
      })
      .then(function(result) {
        if (btnEliminar) {
          btnEliminar.disabled = false;
        }
        if (!result.ok || !result.data || result.data.ok === false) {
          mostrarFeedback(result.data && result.data.error ? result.data.error : 'No se pudo eliminar la red', 'error');
          return;
        }
        reconstruirOpciones(result.data.items || [], '');
        mostrarFeedback('Red eliminada correctamente', 'success');
      })
      .catch(function() {
        if (btnEliminar) {
          btnEliminar.disabled = false;
        }
        mostrarFeedback('Error de conexión', 'error');
      });
    }
    if (btnAgregar) {
      btnAgregar.addEventListener('click', function(e) {
        e.preventDefault();
        mostrarNuevaRed();
      });
    }
    if (btnCancelar) {
      btnCancelar.addEventListener('click', function(e) {
        e.preventDefault();
        mostrarSelectRed(null);
      });
    }
    if (btnGuardar) {
      btnGuardar.addEventListener('click', function(e) {
        e.preventDefault();
        guardarRed();
      });
    }
    if (btnEliminar) {
      btnEliminar.addEventListener('click', function(e) {
        e.preventDefault();
        eliminarRed();
      });
    }
    if (inputNueva) {
      inputNueva.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
          e.preventDefault();
          e.stopPropagation();
          guardarRed();
        }
      });
    }
  }
  ready(function () {
    setupTipoToggle();
    setupCantones();
    setupNombreUppercase();
    setupServiciosBloqueo();
    setupActividadEconomica();
    setupRedes();
  });
})();
