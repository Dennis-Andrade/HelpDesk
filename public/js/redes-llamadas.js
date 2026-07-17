(function () {
  function initTipoControl(wrapper) {
    var select = wrapper.querySelector('[data-llamada-tipo-select]');
    var addButton = wrapper.querySelector('[data-action="tipo-add"]');
    var addPanel = wrapper.querySelector('[data-tipo-add]');
    var input = wrapper.querySelector('[data-tipo-input]');
    var saveButton = wrapper.querySelector('[data-action="tipo-save"]');
    var cancelButton = wrapper.querySelector('[data-action="tipo-cancel"]');
    var list = wrapper.querySelector('[data-tipo-list]');
    if (!select || !addButton || !addPanel || !input || !saveButton || !cancelButton || !list) {
      return;
    }
    function normalize(value) {
      return value.trim().toLowerCase();
    }
    function findOption(value) {
      var normalized = normalize(value);
      for (var i = 0; i < select.options.length; i += 1) {
        var option = select.options[i];
        if (normalize(option.value) === normalized) {
          return option;
        }
      }
      return null;
    }
    function renderList() {
      list.innerHTML = '';
      var fragment = document.createDocumentFragment();
      for (var i = 0; i < select.options.length; i += 1) {
        var option = select.options[i];
        if (option.value === '') {
          continue;
        }
        var item = document.createElement('div');
        item.className = 'llamada-tipo-item';
        var label = document.createElement('span');
        label.textContent = option.textContent;
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-ghost btn-xs';
        remove.textContent = 'Eliminar';
        remove.setAttribute('data-value', option.value);
        remove.addEventListener('click', function (event) {
          var value = event.currentTarget.getAttribute('data-value');
          var target = findOption(value || '');
          if (!target) {
            return;
          }
          if (!confirm('Desea eliminar el tipo de entidad "' + target.textContent + '"?')) {
            return;
          }
          var wasSelected = target.selected;
          select.removeChild(target);
          if (wasSelected) {
            select.selectedIndex = 0;
          }
          renderList();
        });
        item.appendChild(label);
        item.appendChild(remove);
        fragment.appendChild(item);
      }
      list.appendChild(fragment);
    }
    var icon = addButton.querySelector('.material-symbols-outlined');
    function isOpen() {
      return !addPanel.hasAttribute('hidden') || !list.hasAttribute('hidden');
    }
    function setOpen(open) {
      if (open) {
        list.hidden = false;
        addPanel.hidden = false;
        input.value = '';
        input.focus();
      } else {
        list.hidden = true;
        addPanel.hidden = true;
        input.value = '';
      }
      addButton.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (icon) {
        icon.textContent = open ? 'remove' : 'add';
      }
    }
    addButton.addEventListener('click', function () {
      setOpen(!isOpen());
    });
    cancelButton.addEventListener('click', function () {
      setOpen(false);
    });
    saveButton.addEventListener('click', function () {
      var value = input.value.trim();
      if (value === '') {
        return;
      }
      var existing = findOption(value);
      if (existing) {
        existing.selected = true;
        setOpen(false);
        renderList();
        return;
      }
      var option = document.createElement('option');
      option.value = value;
      option.textContent = value;
      option.selected = true;
      select.appendChild(option);
      setOpen(true);
      renderList();
    });
    renderList();
    setOpen(false);
  }
  document.addEventListener('DOMContentLoaded', function () {
    var wrappers = document.querySelectorAll('[data-llamada-tipo]');
    wrappers.forEach(function (wrapper) {
      initTipoControl(wrapper);
    });
  });
})();
