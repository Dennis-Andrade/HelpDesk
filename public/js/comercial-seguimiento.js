(function () {
  'use strict';
  function ready(fn) {
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }
  function renderResults(container, items, form) {
    if (!container) { return; }
    container.hidden = false;
    container.innerHTML = '';
    if (!items || !items.length) {
      container.textContent = 'No se encontraron tickets con ese criterio.';
      return;
    }
    var list = document.createElement('ul');
    list.className = 'seguimiento-ticket-results';
    items.forEach(function (item) {
      var li = document.createElement('li');
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'seguimiento-ticket-option';
      var mainText = document.createElement('div');
      mainText.className = 'ticket-option-main';
      mainText.textContent = (item.codigo ? item.codigo + ' · ' : '') + (item.titulo || '');
      var subText = document.createElement('div');
      subText.className = 'ticket-option-sub';
      var parts = [];
      if (item.cooperativa) { parts.push(item.cooperativa); }
      if (item.estado) { parts.push(item.estado); }
      if (item.prioridad) { parts.push(item.prioridad); }
      subText.textContent = parts.join(' · ');
      button.appendChild(mainText);
      button.appendChild(subText);
      button.addEventListener('click', function () {
        var hidden = form.querySelector('[data-ticket-id]');
        var input = form.querySelector('[data-ticket-input]');
        if (hidden) {
          hidden.value = item.id;
        }
        if (input) {
          input.value = item.codigo || item.titulo || ('Ticket #' + item.id);
        }
        showTicketCard(container, item);
      });
      li.appendChild(button);
      list.appendChild(li);
    });
    container.appendChild(list);
  }
  function showTicketCard(container, ticket) {
    if (!container) { return; }
    container.innerHTML = '';
    var card = document.createElement('div');
    card.className = 'seguimiento-ticket-card';
    var title = document.createElement('strong');
    title.textContent = ticket.codigo || ('Ticket #' + ticket.id);
    card.appendChild(title);
    if (ticket.titulo) {
      var subtitle = document.createElement('p');
      subtitle.textContent = ticket.titulo;
      card.appendChild(subtitle);
    }
    if (ticket.cooperativa) {
      var coop = document.createElement('p');
      coop.className = 'ticket-card-coop';
      coop.textContent = ticket.cooperativa;
      card.appendChild(coop);
    }
    var meta = document.createElement('small');
    var metaParts = [];
    if (ticket.estado) { metaParts.push(ticket.estado); }
    if (ticket.prioridad) { metaParts.push(ticket.prioridad); }
    if (ticket.tipo) { metaParts.push(ticket.tipo); }
    meta.textContent = metaParts.filter(Boolean).join(' · ');
    card.appendChild(meta);
    container.appendChild(card);
  }
  function setupTicketSearch() {
    var form = document.querySelector('.seguimiento-form');
    if (!form) { return; }
    var input = form.querySelector('[data-ticket-input]');
    var button = form.querySelector('[data-ticket-buscar]');
    var preview = form.querySelector('[data-ticket-preview]');
    if (!input || !button || !preview) { return; }
    var debounceTimer = null;
    var currentRequest = null;
    function performSearch(term) {
      if (term.length < 3) {
        preview.hidden = false;
        preview.textContent = 'Escribe al menos 3 caracteres para buscar.';
        return;
      }
      if (currentRequest) {
        currentRequest.abort();
      }
      preview.hidden = false;
      preview.textContent = 'Buscando tickets...';
      var controller = new AbortController();
      currentRequest = controller;
      fetch('/comercial/seguimiento/sugerencias/tickets?q=' + encodeURIComponent(term), {
        headers: { 'Accept': 'application/json' },
        signal: controller.signal
      })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('network');
          }
          return response.json();
        })
        .then(function (payload) {
          currentRequest = null;
          if (!payload || payload.ok !== true || !Array.isArray(payload.items)) {
            preview.textContent = 'No fue posible obtener resultados.';
            return;
          }
          renderResults(preview, payload.items, form);
        })
        .catch(function (error) {
          if (error.name === 'AbortError') {
            return;
          }
          currentRequest = null;
          preview.textContent = 'No se pudo buscar tickets.';
        });
    }
    input.addEventListener('input', function () {
      if (debounceTimer) {
        clearTimeout(debounceTimer);
      }
      var term = input.value.trim();
      if (term.length === 0) {
        preview.hidden = true;
        preview.innerHTML = '';
        return;
      }
      if (term.length < 3) {
        preview.hidden = false;
        preview.textContent = 'Escribe al menos 3 caracteres...';
        return;
      }
      debounceTimer = setTimeout(function () {
        performSearch(term);
      }, 500);
    });
    button.addEventListener('click', function () {
      if (debounceTimer) {
        clearTimeout(debounceTimer);
      }
      var term = input.value.trim();
      performSearch(term);
    });
  }
  function setupConditionalSections() {
    var switcher = document.querySelector('[data-seguimiento-switch]');
    var blocks = document.querySelectorAll('.seguimiento-conditional');
    if (!switcher || !blocks.length) { return; }
    var clearInputs = function (block) {
      var inputs = block.querySelectorAll('input, select, textarea');
      for (var k = 0; k < inputs.length; k += 1) {
        if (inputs[k].type === 'hidden') {
          inputs[k].value = '';
        }
        if (inputs[k].tagName === 'SELECT' || inputs[k].tagName === 'TEXTAREA' || inputs[k].tagName === 'INPUT') {
          inputs[k].value = '';
        }
      }
      var preview = block.querySelector('[data-ticket-preview]');
      if (preview) {
        preview.hidden = true;
        preview.innerHTML = '';
      }
    };
    var toggle = function (value) {
      for (var i = 0; i < blocks.length; i += 1) {
        var target = blocks[i].getAttribute('data-seguimiento-target');
        var isActive = target === value;
        if (isActive) {
          blocks[i].classList.add('is-visible');
        } else {
          blocks[i].classList.remove('is-visible');
          clearInputs(blocks[i]);
        }
      }
    };
    toggle(switcher.value);
    switcher.addEventListener('change', function (event) {
      toggle(event.target.value);
    });
  }
  function setupFilterToggle() {
    var toggleButton = document.querySelector('[data-toggle-filters]');
    var advancedFilters = document.querySelector('[data-advanced-filters]');
    if (!toggleButton || !advancedFilters) { return; }
    var icon = toggleButton.querySelector('.material-symbols-outlined');
    var openLabel = toggleButton.querySelector('[data-label-open]');
    var closeLabel = toggleButton.querySelector('[data-label-close]');
    function syncButton(open) {
      toggleButton.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (icon) {
        icon.textContent = open ? 'unfold_less' : 'tune';
      }
      if (openLabel) {
        openLabel.hidden = open;
      }
      if (closeLabel) {
        closeLabel.hidden = !open;
      }
    }
    function setOpen(open) {
      if (open) {
        advancedFilters.removeAttribute('hidden');
      } else {
        advancedFilters.setAttribute('hidden', '');
      }
      syncButton(open);
    }
    syncButton(!advancedFilters.hasAttribute('hidden'));
    toggleButton.addEventListener('click', function () {
      var willOpen = advancedFilters.hasAttribute('hidden');
      setOpen(willOpen);
    });
  }
  function setupContactoFiltroPorEntidad() {
    var form = document.querySelector('.seguimiento-form');
    if (!form) { return; }
    var entidadSelect = form.querySelector('select[name="id_cooperativa"]');
    var contactoSelect = form.querySelector('select[name="id_contacto"]');
    if (!entidadSelect || !contactoSelect) { return; }
    var options = contactoSelect.querySelectorAll('option');
    function filtrar() {
      var coop = entidadSelect.value;
      var hasVisible = false;
      options.forEach(function (opt) {
        if (!opt.value) {
          opt.hidden = false;
          return;
        }
        var match = coop === '' || opt.getAttribute('data-coop') === coop;
        opt.hidden = !match;
        if (match) {
          hasVisible = true;
        }
      });
      if (!hasVisible || (contactoSelect.selectedOptions.length && contactoSelect.selectedOptions[0].hidden)) {
        contactoSelect.value = '';
      }
    }
    entidadSelect.addEventListener('change', filtrar);
    filtrar();
  }
  function setupExportMenu() {
    var toggleBtn = document.querySelector('[data-action="seguimiento-export-toggle"]');
    var panel = document.querySelector('[data-export-panel]');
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
      if (!event.target.closest('[data-role="seguimiento-export-menu"]')) {
        panel.setAttribute('hidden', '');
        toggleBtn.setAttribute('aria-expanded', 'false');
      }
    });
    var options = panel.querySelectorAll('[data-export-option]');
    for (var i = 0; i < options.length; i += 1) {
      options[i].addEventListener('click', function (event) {
        var format = event.currentTarget.getAttribute('data-export-option');
        var searchParams = window.location.search;
        var baseUrl = '/comercial/seguimiento/exportar';
        if (searchParams && searchParams.length > 1) {
          window.location.href = baseUrl + searchParams + '&format=' + format;
        } else {
          window.location.href = baseUrl + '?format=' + format;
        }
      });
    }
  }
  ready(function () {
    setupTicketSearch();
    setupConditionalSections();
    setupFilterToggle();
    setupContactoFiltroPorEntidad();
    setupExportMenu();
  });
})();
