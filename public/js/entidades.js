(function(){
  'use strict';

  function init() {
    var base = document.querySelector('#tipo_entidad_base');
    var hidden = document.querySelector('#tipo_entidad');
    var financiero = document.querySelector('#tipo_entidad_financiero');
    var noFinanciero = document.querySelector('#tipo_entidad_no_financiero');
    var financieroWrap = document.querySelector('#tipo_financiero_wrap');
    var noFinWrap = document.querySelector('#tipo_no_financiero_wrap');
    var segWrap = document.querySelector('#segmento_wrap');
    var redWrap = document.querySelector('#red_wrap');
    var grupoWrap = document.querySelector('#grupo_wrap');
    var actividadWrap = document.querySelector('#actividad_wrap');
    var actividadNewWrap = document.querySelector('#actividad_nueva_wrap') || document.querySelector('#actividad_new_wrap');
    var actividadToggle = document.querySelector('[data-action="actividad-toggle"]');
    var actividadGuardar = document.querySelector('[data-action="actividad-guardar"]');
    var actividadCancelar = document.querySelector('[data-action="actividad-cancelar"]');
    var actividadEliminar = document.querySelector('[data-action="actividad-eliminar"]');
    var actividadSelect = document.querySelector('#actividad_economica_id');
    var actividadNuevaInput = document.querySelector('#actividad_economica_nueva');
    var redSelectWrap = document.querySelector('#red_select_wrap');
    var redNewWrap = document.querySelector('#red_nueva_wrap');
    var redToggle = document.querySelector('[data-action="red-toggle"]');
    var redGuardar = document.querySelector('[data-action="red-guardar"]');
    var redCancelar = document.querySelector('[data-action="red-cancelar"]');
    var redEliminar = document.querySelector('[data-action="red-eliminar"]');
    var redSelect = document.querySelector('#red');
    var redNuevaInput = document.querySelector('#red_nueva');
    var redFeedback = document.querySelector('#red_nueva_feedback');
    var provSel = document.querySelector('#provincia_id');
    var cantonSel = document.querySelector('#canton_id');
    var svcChecks = document.querySelectorAll('input[name="productos_ofertados[]"]');
    var skipMatrixLock = !!document.querySelector('[data-servicios-group]');

    function resetSelect(wrapper) {
      if (!wrapper) { return; }
      var select = wrapper.querySelector('select');
      if (select) {
        select.value = '';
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

    var grupoTiposFinancieros = ['caja_ahorros', 'banca_segundo_piso'];

    function setGroupOptions(tipo, current) {
      if (!grupoWrap) { return; }
      var select = grupoWrap.querySelector('select');
      if (!select) { return; }

      var options = [];
      if (tipo === 'banca_segundo_piso') {
        options = ['1', '2'];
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

    function syncTipo() {
      if (!base || !hidden) { return; }

      var baseValue = base.value === 'sujeto_no_financiero' ? 'sujeto_no_financiero' : 'sujeto_financiero';
      var finValue = financiero ? financiero.value : 'cooperativa';
      var noFinValue = noFinanciero ? noFinanciero.value : 'sujeto_natural';

      var flexStyle = 'flex';

      if (financieroWrap) {
        if (baseValue === 'sujeto_financiero') {
          financieroWrap.removeAttribute('hidden');
          financieroWrap.style.display = flexStyle;
          financieroWrap.style.flexDirection = 'column';
          financieroWrap.style.gap = '0.45rem';
        } else {
          financieroWrap.setAttribute('hidden', '');
          financieroWrap.style.display = 'none';
        }
        if (baseValue === 'sujeto_financiero' && financiero && financiero.value === '') {
          financiero.value = finValue || 'cooperativa';
        }
      }

      if (noFinWrap) {
        if (baseValue === 'sujeto_no_financiero') {
          noFinWrap.removeAttribute('hidden');
          noFinWrap.style.display = flexStyle;
          noFinWrap.style.flexDirection = 'column';
          noFinWrap.style.gap = '0.45rem';
        } else {
          noFinWrap.setAttribute('hidden', '');
          noFinWrap.style.display = 'none';
        }
        if (baseValue === 'sujeto_no_financiero' && noFinanciero && noFinanciero.value === '') {
          noFinanciero.value = noFinValue || 'sujeto_natural';
        }
      }

      var selectedTipo = baseValue === 'sujeto_no_financiero' ? (noFinanciero ? noFinanciero.value : 'sujeto_natural') : (financiero ? financiero.value : 'cooperativa');
      hidden.value = selectedTipo || 'cooperativa';

      var showSegmento = baseValue === 'sujeto_financiero' && selectedTipo === 'cooperativa';
      if (segWrap) {
        if (showSegmento) {
          segWrap.style.display = flexStyle;
          segWrap.style.flexDirection = 'column';
          segWrap.style.gap = '0.45rem';
        } else {
          segWrap.style.display = 'none';
          resetSelect(segWrap);
        }
      }

      if (redWrap) {
        if (showSegmento) {
          redWrap.style.display = flexStyle;
          redWrap.style.flexDirection = 'column';
          redWrap.style.gap = '0.45rem';
        } else {
          redWrap.style.display = 'none';
        }
      }

      var showGrupo = baseValue === 'sujeto_financiero' && grupoTiposFinancieros.indexOf(selectedTipo) !== -1;
      if (grupoWrap) {
        if (showGrupo) {
          grupoWrap.style.display = flexStyle;
          grupoWrap.style.flexDirection = 'column';
          grupoWrap.style.gap = '0.45rem';
          var select = grupoWrap.querySelector('select');
          var current = select ? select.value : '';
          setGroupOptions(selectedTipo, current);
        } else {
          grupoWrap.style.display = 'none';
          resetSelect(grupoWrap);
        }
      }

      var showActividad = baseValue === 'sujeto_no_financiero' && selectedTipo === 'sujeto_juridico';
      if (actividadWrap) {
        if (showActividad) {
          actividadWrap.style.display = flexStyle;
          actividadWrap.style.flexDirection = 'column';
          actividadWrap.style.gap = '0.45rem';
        } else {
          actividadWrap.style.display = 'none';
          if (actividadSelect) {
            actividadSelect.value = '';
          }
          if (actividadNewWrap) {
            actividadNewWrap.style.display = 'none';
            if (actividadNuevaInput) {
              actividadNuevaInput.value = '';
            }
          }
        }
      }
    }

    function loadCantones(preselect){
      if (!provSel || !cantonSel) return;
      var pid = provSel.value;
      cantonSel.innerHTML = '<option value="">-- Seleccione --</option>';
      if (!pid) return;
      var baseUrl = provSel.getAttribute('data-cantones-url') || '/shared/cantones';
      fetch(baseUrl + '?provincia_id=' + encodeURIComponent(pid))
        .then(function(r) { return r.json(); })
        .then(function(data) {
          (data || []).forEach(function(c){
            var o = document.createElement('option');
            o.value = c.id;
            o.textContent = c.nombre;
            if (preselect && String(preselect) === String(c.id)) o.selected = true;
            cantonSel.appendChild(o);
          });
        })
        .catch(function() {
          cantonSel.innerHTML = '<option value="">-- Seleccione --</option>';
        });
    }

    function enforceMatrix(){
      if (skipMatrixLock) { return; }
      var matrix = Array.prototype.slice.call(svcChecks).find(function(c){ return c.value === '1'; });
      if (!matrix) return;
      var companions = new Set(['1', '8', '9']);
      if (matrix.checked) {
        Array.prototype.slice.call(svcChecks).forEach(function(c){
          if (!companions.has(c.value)) {
            c.checked = false;
            c.disabled = true;
          } else {
            c.disabled = false;
          }
        });
      } else {
        Array.prototype.slice.call(svcChecks).forEach(function(c){
          c.disabled = false;
        });
      }
    }

    function syncChipClass(cb){
      var label = cb.closest('.chip');
      if (!label) return;
      label.classList.toggle('is-checked', cb.checked);
    }

    function setupServiciosOfertados() {
      var grupos = document.querySelectorAll('[data-servicios-group]');
      if (!grupos.length) { return; }

      function getCheckbox(chip) {
        return chip ? chip.querySelector('input[type="checkbox"]') : null;
      }

      function resetWrap(wrap) {
        if (!wrap) { return; }
        var inputs = wrap.querySelectorAll('input');
        inputs.forEach(function(input) { input.value = ''; });
        var selects = wrap.querySelectorAll('select');
        selects.forEach(function(select) { select.value = ''; });
      }

      function toggleWrap(wrap, show) {
        if (!wrap) { return; }
        if (show) {
          wrap.removeAttribute('hidden');
        } else {
          wrap.setAttribute('hidden', '');
          resetWrap(wrap);
        }
      }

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

        var sisplaPlaAutomatico = document.getElementById('sispla_listas_automaticas');
        var sisplaSaPrecioWrap = sisplaOpcionesWrap ? sisplaOpcionesWrap.querySelector('[data-sispla-sa-precio]') : null;

        function syncSisplaSaPrecio() {
          if (!sisplaSaPrecioWrap || !sisplaPlaAutomatico) { return; }
          var showSa = sisplaPlaAutomatico.value === 'si';
          if (showSa) {
            sisplaSaPrecioWrap.removeAttribute('hidden');
          } else {
            sisplaSaPrecioWrap.setAttribute('hidden', '');
            resetWrap(sisplaSaPrecioWrap);
          }
        }

        function syncServicios() {
          var matrixChecked = getCheckbox(matrixChip) && getCheckbox(matrixChip).checked;
          var pjChecked = getCheckbox(pjChip) && getCheckbox(pjChip).checked;
          var sicChecked = getCheckbox(sicChip) && getCheckbox(sicChip).checked;
          var sisplaChecked = getCheckbox(sisplaChip) && getCheckbox(sisplaChip).checked;
          var corefinChecked = getCheckbox(corefinChip) && getCheckbox(corefinChip).checked;
          var riesgosChecked = getCheckbox(riesgosChip) && getCheckbox(riesgosChip).checked;
          var protecdatosChecked = getCheckbox(protecdatosChip) && getCheckbox(protecdatosChip).checked;

          toggleWrap(matrixOpcionesWrap, matrixChecked);
          toggleWrap(pjOpcionesWrap, pjChecked && !matrixChecked);
          toggleWrap(sicLicenciasWrap, sicChecked);
          toggleWrap(sisplaOpcionesWrap, sisplaChecked);
          toggleWrap(corefinOpcionesWrap, corefinChecked);
          toggleWrap(riesgosOpcionesWrap, riesgosChecked);
          toggleWrap(protecdatosOpcionesWrap, protecdatosChecked);

          if (pjOpcionesWrap) {
            if (matrixChecked) {
              pjOpcionesWrap.setAttribute('hidden', '');
              pjOpcionesWrap.style.display = 'none';
            } else {
              pjOpcionesWrap.style.display = '';
            }
          }

          syncSisplaSaPrecio();
        }

        var chips = [matrixChip, pjChip, sicChip, sisplaChip, corefinChip, riesgosChip, protecdatosChip];
        chips.forEach(function (chip) {
          var cb = getCheckbox(chip);
          if (!cb) { return; }
          cb.addEventListener('change', syncServicios);
        });

        if (sisplaPlaAutomatico) {
          sisplaPlaAutomatico.addEventListener('change', syncSisplaSaPrecio);
        }

        syncServicios();
      });
    }

    var actividadFeedback = document.querySelector('#actividad_nueva_feedback');
    var actividadSelectWrap = document.querySelector('#actividad_select_wrap') || document.querySelector('#actividad_selector');

    function mostrarActividadFeedback(mensaje, tipo) {
      if (!actividadFeedback) return;
      actividadFeedback.textContent = mensaje;
      actividadFeedback.className = 'actividad-feedback actividad-feedback--' + tipo;
      actividadFeedback.style.display = 'block';
    }

    function ocultarActividadFeedback() {
      if (!actividadFeedback) return;
      actividadFeedback.style.display = 'none';
      actividadFeedback.textContent = '';
    }

    function guardarNuevaActividad() {
      if (!actividadNuevaInput || !actividadSelect) return;

      var nombre = actividadNuevaInput.value.trim();
      if (nombre === '') {
        mostrarActividadFeedback('Ingrese el nombre de la actividad', 'error');
        actividadNuevaInput.focus();
        return;
      }

      if (actividadGuardar) {
        actividadGuardar.disabled = true;
        actividadGuardar.textContent = 'Guardando...';
      }
      ocultarActividadFeedback();

      fetch('/comercial/actividades-economicas', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ nombre: nombre })
      })
      .then(function(response) { return response.json(); })
      .then(function(result) {
        if (actividadGuardar) {
          actividadGuardar.disabled = false;
          actividadGuardar.textContent = 'Guardar actividad';
        }

        if (result && result.id) {
          var existe = false;
          for (var i = 0; i < actividadSelect.options.length; i++) {
            if (actividadSelect.options[i].value === String(result.id)) {
              existe = true;
              actividadSelect.options[i].selected = true;
              break;
            }
          }
          if (!existe) {
            var option = document.createElement('option');
            option.value = result.id;
            option.textContent = result.nombre || nombre;
            option.selected = true;
            var opciones = Array.prototype.slice.call(actividadSelect.options, 1);
            opciones.push(option);
            opciones.sort(function(a, b) {
              return a.textContent.localeCompare(b.textContent);
            });
            while (actividadSelect.options.length > 1) {
              actividadSelect.remove(1);
            }
            opciones.forEach(function(opt) {
              actividadSelect.appendChild(opt);
            });
            actividadSelect.value = String(result.id);
          }

          mostrarActividadFeedback('Actividad guardada correctamente', 'success');
          actividadNuevaInput.value = '';

          setTimeout(function() {
            if (actividadNewWrap) {
              actividadNewWrap.style.display = 'none';
            }
            if (actividadSelectWrap) {
              actividadSelectWrap.style.display = 'flex';
              actividadSelectWrap.style.flexDirection = 'column';
              actividadSelectWrap.style.gap = '0.5rem';
            }
            ocultarActividadFeedback();
          }, 1000);
        } else if (result && result.error) {
          mostrarActividadFeedback(result.error, 'error');
        }
      })
      .catch(function() {
        if (actividadGuardar) {
          actividadGuardar.disabled = false;
          actividadGuardar.textContent = 'Guardar actividad';
        }
        mostrarActividadFeedback('Error de conexión', 'error');
      })
      .catch(function() {
        var option = document.createElement('option');
        option.value = 'new_' + Date.now();
        option.textContent = nombre;
        option.selected = true;
        actividadSelect.appendChild(option);

        actividadNuevaInput.value = '';
        if (actividadNewWrap) {
          actividadNewWrap.style.display = 'none';
        }
      });
    }

    function reconstruirActividades(items, selected) {
      if (!actividadSelect) return;
      actividadSelect.innerHTML = '';
      var baseOption = document.createElement('option');
      baseOption.value = '';
      baseOption.textContent = 'Selecciona una actividad';
      actividadSelect.appendChild(baseOption);
      if (Array.isArray(items)) {
        items.forEach(function(item) {
          if (!item || !item.id) return;
          var option = document.createElement('option');
          option.value = String(item.id);
          option.textContent = item.nombre || option.value;
          actividadSelect.appendChild(option);
        });
      }
      actividadSelect.value = selected ? String(selected) : '';
    }

    function eliminarActividad() {
      if (!actividadSelect) return;
      var id = parseInt(actividadSelect.value, 10);
      if (!id) {
        mostrarActividadFeedback('Selecciona una actividad para eliminar', 'error');
        return;
      }
      if (!window.confirm('¿Estás seguro de eliminarla?')) {
        return;
      }
      if (actividadEliminar) {
        actividadEliminar.disabled = true;
      }
      ocultarActividadFeedback();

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
        if (actividadEliminar) {
          actividadEliminar.disabled = false;
        }
        if (!result.ok || !result.data || result.data.ok === false) {
          mostrarActividadFeedback(result.data && result.data.error ? result.data.error : 'No se pudo eliminar la actividad', 'error');
          return;
        }
        reconstruirActividades(result.data.items || [], '');
        mostrarActividadFeedback('Actividad eliminada correctamente', 'success');
      })
      .catch(function() {
        if (actividadEliminar) {
          actividadEliminar.disabled = false;
        }
        mostrarActividadFeedback('Error de conexión', 'error');
      });
    }

    function cancelarNuevaActividad() {
      if (actividadNuevaInput) {
        actividadNuevaInput.value = '';
      }
      ocultarActividadFeedback();
      if (actividadNewWrap) {
        actividadNewWrap.style.display = 'none';
      }
      if (actividadSelectWrap) {
        actividadSelectWrap.style.display = 'flex';
        actividadSelectWrap.style.flexDirection = 'column';
        actividadSelectWrap.style.gap = '0.5rem';
      }
    }

    function toggleActividadNew() {
      if (!actividadNewWrap) return;
      var isOpen = actividadNewWrap.style.display !== 'none' && actividadNewWrap.style.display !== '';
      if (isOpen) {
        actividadNewWrap.style.display = 'none';
        if (actividadSelectWrap) {
          actividadSelectWrap.style.display = 'flex';
          actividadSelectWrap.style.flexDirection = 'column';
          actividadSelectWrap.style.gap = '0.5rem';
        }
      } else {
        actividadNewWrap.style.display = 'flex';
        actividadNewWrap.style.flexDirection = 'column';
        actividadNewWrap.style.gap = '0.5rem';
        if (actividadSelectWrap) {
          actividadSelectWrap.style.display = 'none';
        }
        ocultarActividadFeedback();
        if (actividadNuevaInput) {
          actividadNuevaInput.value = '';
          actividadNuevaInput.focus();
        }
      }
    }

    function mostrarRedFeedback(mensaje, tipo) {
      if (!redFeedback) return;
      redFeedback.textContent = mensaje;
      redFeedback.className = 'actividad-feedback actividad-feedback--' + tipo;
      redFeedback.style.display = 'block';
    }

    function ocultarRedFeedback() {
      if (!redFeedback) return;
      redFeedback.style.display = 'none';
      redFeedback.textContent = '';
    }

    function mostrarNuevaRed() {
      if (!redNewWrap || !redSelectWrap) return;
      redSelectWrap.style.display = 'none';
      redNewWrap.style.display = 'flex';
      redNewWrap.style.flexDirection = 'column';
      redNewWrap.style.gap = '0.5rem';
      ocultarRedFeedback();
      if (redSelect) {
        redSelect.value = '';
      }
      if (redNuevaInput) {
        redNuevaInput.value = '';
        redNuevaInput.focus();
      }
    }

    function mostrarSelectRed(selected) {
      if (!redNewWrap || !redSelectWrap) return;
      redNewWrap.style.display = 'none';
      redSelectWrap.style.display = 'flex';
      redSelectWrap.style.flexDirection = 'column';
      redSelectWrap.style.gap = '0.5rem';
      ocultarRedFeedback();
      if (redNuevaInput) {
        redNuevaInput.value = '';
      }
      if (redSelect) {
        if (selected) {
          redSelect.value = String(selected);
        }
        redSelect.focus();
      }
    }

    function reconstruirRedes(items, selected) {
      if (!redSelect) return;
      redSelect.innerHTML = '';
      var baseOption = document.createElement('option');
      baseOption.value = '';
      baseOption.textContent = '-- Ninguna --';
      redSelect.appendChild(baseOption);
      if (Array.isArray(items)) {
        items.forEach(function(item) {
          if (!item || !item.codigo) return;
          var option = document.createElement('option');
          option.value = item.codigo;
          option.textContent = item.nombre || item.codigo;
          redSelect.appendChild(option);
        });
      }
      redSelect.value = selected ? String(selected) : '';
    }

    function guardarRed() {
      var nombre = redNuevaInput ? redNuevaInput.value.trim() : '';
      if (nombre === '') {
        mostrarRedFeedback('Ingrese el nombre de la red', 'error');
        if (redNuevaInput) redNuevaInput.focus();
        return;
      }
      if (redGuardar) {
        redGuardar.disabled = true;
        redGuardar.textContent = 'Guardando...';
      }
      ocultarRedFeedback();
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
        if (redGuardar) {
          redGuardar.disabled = false;
          redGuardar.textContent = 'Guardar red';
        }
        if (!result.ok || !result.data || result.data.ok === false) {
          mostrarRedFeedback(result.data && result.data.error ? result.data.error : 'No se pudo guardar la red', 'error');
          return;
        }
        reconstruirRedes(result.data.items || [], result.data.red ? result.data.red.codigo : codigo);
        mostrarRedFeedback('Red guardada correctamente', 'success');
        setTimeout(function() {
          mostrarSelectRed(result.data.red ? result.data.red.codigo : codigo);
        }, 1000);
      })
      .catch(function() {
        if (redGuardar) {
          redGuardar.disabled = false;
          redGuardar.textContent = 'Guardar red';
        }
        mostrarRedFeedback('Error de conexión', 'error');
      });
    }

    function eliminarRed() {
      if (!redSelect) return;
      var codigo = redSelect.value || '';
      if (codigo === '') {
        mostrarRedFeedback('Selecciona una red para eliminar', 'error');
        return;
      }
      if (!window.confirm('¿Estás seguro de eliminarla?')) {
        return;
      }
      if (redEliminar) {
        redEliminar.disabled = true;
      }
      ocultarRedFeedback();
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
        if (redEliminar) {
          redEliminar.disabled = false;
        }
        if (!result.ok || !result.data || result.data.ok === false) {
          mostrarRedFeedback(result.data && result.data.error ? result.data.error : 'No se pudo eliminar la red', 'error');
          return;
        }
        reconstruirRedes(result.data.items || [], '');
        mostrarRedFeedback('Red eliminada correctamente', 'success');
      })
      .catch(function() {
        if (redEliminar) {
          redEliminar.disabled = false;
        }
        mostrarRedFeedback('Error de conexión', 'error');
      });
    }

    if (base) {
      base.addEventListener('change', syncTipo);
    }
    if (financiero) {
      financiero.addEventListener('change', syncTipo);
    }
    if (noFinanciero) {
      noFinanciero.addEventListener('change', syncTipo);
    }
    syncTipo();

    if (actividadToggle) {
      actividadToggle.addEventListener('click', function(e) {
        e.preventDefault();
        toggleActividadNew();
      });
    }

    if (actividadGuardar) {
      actividadGuardar.addEventListener('click', function(e) {
        e.preventDefault();
        guardarNuevaActividad();
      });
    }

    if (actividadEliminar) {
      actividadEliminar.addEventListener('click', function(e) {
        e.preventDefault();
        eliminarActividad();
      });
    }

    if (actividadCancelar) {
      actividadCancelar.addEventListener('click', function(e) {
        e.preventDefault();
        cancelarNuevaActividad();
      });
    }

    if (actividadNuevaInput) {
      actividadNuevaInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
          e.preventDefault();
          e.stopPropagation();
          guardarNuevaActividad();
        }
      });
    }

    if (redToggle) {
      redToggle.addEventListener('click', function(e) {
        e.preventDefault();
        mostrarNuevaRed();
      });
    }

    if (redCancelar) {
      redCancelar.addEventListener('click', function(e) {
        e.preventDefault();
        mostrarSelectRed(null);
      });
    }

    if (redGuardar) {
      redGuardar.addEventListener('click', function(e) {
        e.preventDefault();
        guardarRed();
      });
    }

    if (redEliminar) {
      redEliminar.addEventListener('click', function(e) {
        e.preventDefault();
        eliminarRed();
      });
    }

    if (redNuevaInput) {
      redNuevaInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
          e.preventDefault();
          e.stopPropagation();
          guardarRed();
        }
      });
    }

    if (provSel) {
      var pre = provSel.getAttribute('data-canton-selected') || (cantonSel ? cantonSel.getAttribute('data-selected') : '') || '';
      provSel.addEventListener('change', function () { loadCantones(null); });
      if (provSel.value) { loadCantones(pre); }
    }

    if (svcChecks.length) {
      Array.prototype.slice.call(svcChecks).forEach(function(c){
        c.addEventListener('change', enforceMatrix);
      });
      enforceMatrix();
    }

    var chipInputs = document.querySelectorAll('.chip input[type="checkbox"]');
    chipInputs.forEach(function(cb){
      syncChipClass(cb);
      cb.addEventListener('change', function(){ syncChipClass(cb); });
    });

    var maxInputs = document.querySelectorAll('input[type="number"][max="9999"]');
    maxInputs.forEach(function(input) {
      input.addEventListener('input', function() { clampMaxInput(input); });
    });

    setupServiciosOfertados();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
