(function() {
  'use strict';

  var toggleButton = document.querySelector('[data-toggle-filters]');
  var advancedFilters = document.querySelector('[data-advanced-filters]');

  if (!toggleButton || !advancedFilters) {
    console.log('Toggle button o advanced filters no encontrados');
    return;
  }

  console.log('Toggle button encontrado:', toggleButton);
  console.log('Advanced filters encontrado:', advancedFilters);

  var labelOpen = toggleButton.querySelector('[data-label-open]');
  var labelClose = toggleButton.querySelector('[data-label-close]');
  var icon = toggleButton.querySelector('.material-symbols-outlined');

  function updateState(isExpanded) {
    console.log('Actualizando estado a:', isExpanded);

    if (isExpanded) {
      advancedFilters.removeAttribute('hidden');
      advancedFilters.style.display = 'grid';
      toggleButton.setAttribute('aria-expanded', 'true');

      if (labelOpen) labelOpen.setAttribute('hidden', '');
      if (labelClose) labelClose.removeAttribute('hidden');

      if (icon) icon.textContent = 'unfold_less';
    } else {
      advancedFilters.setAttribute('hidden', '');
      advancedFilters.style.display = 'none';
      toggleButton.setAttribute('aria-expanded', 'false');

      if (labelOpen) labelOpen.removeAttribute('hidden');
      if (labelClose) labelClose.setAttribute('hidden', '');

      if (icon) icon.textContent = 'tune';
    }
  }

  var initialExpanded = toggleButton.getAttribute('aria-expanded') === 'true';
  updateState(initialExpanded);

  toggleButton.addEventListener('click', function(e) {
    e.preventDefault();
    console.log('Click en toggle button');

    var currentExpanded = toggleButton.getAttribute('aria-expanded') === 'true';
    updateState(!currentExpanded);
  });

  console.log('Script de filtros cargado correctamente');
})();
