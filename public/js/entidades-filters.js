(function () {
  var form = document.querySelector('[data-role="entidades-filter-form"]');
  if (!form) { return; }

  var provincia = form.querySelector('[data-role="entidad-provincia"]');
  var canton = form.querySelector('[data-role="entidad-canton"]');
  var resetBtn = form.querySelector('[data-action="entidades-reset"]');
  var toggleBtn = form.querySelector('[data-action="entidades-toggle-advanced"]');
  var toggleLabel = toggleBtn ? toggleBtn.querySelector('[data-toggle-label]') : null;
  var advancedFields = form.querySelectorAll('[data-advanced-field]');

  function setAdvanced(open) {
    advancedFields.forEach(function(field) {
      if (open) {
        field.removeAttribute('hidden');
      } else {
        field.setAttribute('hidden', 'true');
      }
    });
    if (toggleBtn) {
      toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggleBtn.classList.toggle('is-active', open);
    }
    if (toggleLabel) {
      toggleLabel.textContent = open ? 'Menos filtros' : 'Mas filtros';
    }
  }

  (function initAdvancedVisibility() {
    var hasValue = false;
    advancedFields.forEach(function(field) {
      var select = field.querySelector('select');
      if (select && select.value && select.value !== '') {
        hasValue = true;
      }
    });
    setAdvanced(hasValue);
  })();

  function setCantonOptions(options, selected) {
    if (!canton) { return; }
    canton.innerHTML = '<option value="">Todos</option>';
    (options || []).forEach(function (opt) {
      var id = String(opt.id || '');
      var name = String(opt.nombre || '');
      if (!id) { return; }
      var option = document.createElement('option');
      option.value = id;
      option.textContent = name || ('Cantón ' + id);
      if (selected && String(selected) === id) {
        option.selected = true;
      }
      canton.appendChild(option);
    });
    canton.disabled = false;
  }

  function clearCantones() {
    if (!canton) { return; }
    setCantonOptions([], null);
  }

  async function loadCantones(provinciaId, selected) {
    if (!canton) { return; }
    clearCantones();
    if (!provinciaId) { return; }
    canton.disabled = true;
    try {
      var baseUrl = form.getAttribute('data-cantones-url') || '/shared/cantones';
      var res = await fetch(baseUrl + '?provincia_id=' + encodeURIComponent(provinciaId), { headers: { 'Accept': 'application/json' } });
      if (!res.ok) { throw new Error('cantones'); }
      var data = await res.json();
      setCantonOptions(Array.isArray(data) ? data : [], selected);
    } catch (e) {
      setCantonOptions([], null);
    }
  }

  if (provincia) {
    provincia.addEventListener('change', function (ev) {
      loadCantones(ev.target.value, null);
    });
  }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      var isOpen = toggleBtn.getAttribute('aria-expanded') === 'true';
      setAdvanced(!isOpen);
    });
  }

  if (resetBtn) {
    resetBtn.addEventListener('click', function (ev) {
      ev.preventDefault();
      form.querySelectorAll('input[type="text"], input[type="search"]').forEach(function (input) {
        input.value = '';
      });
      form.querySelectorAll('select').forEach(function (select) {
        select.value = '';
      });
      clearCantones();
      form.submit();
    });
  }

  if (provincia && canton && canton.options.length <= 1 && provincia.value) {
    var preselected = canton.getAttribute('data-selected') || '';
    loadCantones(provincia.value, preselected);
  }
})();
