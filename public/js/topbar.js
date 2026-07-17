(function () {
  'use strict';
  function ready(handler) {
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      handler();
    } else {
      document.addEventListener('DOMContentLoaded', handler);
    }
  }
  function closeAllDropdowns() {
    var dropdowns = document.querySelectorAll('.topbar__dropdown:not([hidden])');
    dropdowns.forEach(function (dropdown) {
      dropdown.hidden = true;
    });
  }
  function setupNotificationsDropdown() {
    var root = document.querySelector('[data-topbar-notifications]');
    var toggle = document.querySelector('[data-topbar-notifications-toggle]');
    var dropdown = document.querySelector('[data-topbar-notifications-dropdown]');
    var closeBtn = document.querySelector('[data-topbar-notifications-close]');
    var container = document.querySelector('[data-notif-container]');
    var filterBtns = document.querySelectorAll('[data-notif-filter]');
    var limpiarBtn = document.querySelector('[data-limpiar-notificaciones]');
    var currentFilter = 'no_leidas';
    var module = root ? (root.getAttribute('data-topbar-module') || '') : '';
    if (!toggle || !dropdown) {
      return;
    }
    function withModule(url) {
      if (!module) {
        return url;
      }
      return url + (url.indexOf('?') === -1 ? '?' : '&') + 'modulo=' + encodeURIComponent(module);
    }
    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var isHidden = dropdown.hidden;
      closeAllDropdowns();
      dropdown.hidden = !isHidden;
    });
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        dropdown.hidden = true;
      });
    }
    function renderNotifications(data) {
      if (!container) return;
      if (!data || data.length === 0) {
        container.innerHTML = '<p class="topbar__empty">No hay notificaciones</p>';
        return;
      }
      var html = '';
      data.forEach(function(n) {
        var tipo = n.tipo || '';
        var esAlerta = tipo === 'alerta_comercial';
        var esPermanente = n.es_permanente;
        var urgencia = n.urgencia || 'normal';
        var fechaAlerta = n.fecha_alerta || '';
        var classTipo = esAlerta ? 'topbar__notification--alerta' : (tipo === 'gerencia' ? 'topbar__notification--gerencia' : 'topbar__notification--neutral');
        var classUrgencia = '';
        if (esAlerta && urgencia !== 'normal') {
          classUrgencia = ' topbar__notification--' + urgencia;
        }
        var classLeido = n.leido ? ' topbar__notification--leido' : '';
        var classPerm = esPermanente ? ' topbar__notification--permanente' : '';
        var fechaMostrar = fechaAlerta || n.created_at;
        var fecha = fechaMostrar ? new Date(fechaMostrar).toLocaleString('es-EC') : '';
        var url = n.url || '/notificaciones/' + n.id;
        var iconName = 'notifications';
        if (urgencia === 'vencida') iconName = 'warning';
        else if (urgencia === 'hoy') iconName = 'schedule';
        var etiquetaUrgencia = '';
        if (urgencia === 'vencida') etiquetaUrgencia = 'Vencida';
        else if (urgencia === 'hoy') etiquetaUrgencia = 'Hoy';
        else if (urgencia === 'manana') etiquetaUrgencia = 'Mañana';
        html += '<a class="topbar__notification ' + classTipo + classUrgencia + classLeido + classPerm + '" href="' + url + '" data-notif-id="' + n.id + '" data-urgencia="' + urgencia + '">';
        if (esAlerta) {
          html += '<span class="topbar__notification-icon material-symbols-outlined">' + iconName + '</span>';
        }
        html += '<div class="topbar__notification-content">';
        html += '<div class="topbar__notification-title">' + (n.titulo || 'Notificacion');
        if (etiquetaUrgencia) {
          html += ' <span class="topbar__notification-urgencia topbar__notification-urgencia--' + urgencia + '">' + etiquetaUrgencia + '</span>';
        }
        html += '</div>';
        html += '<div class="topbar__notification-message">' + (n.mensaje || '') + '</div>';
        if (fecha) {
          html += '<div class="topbar__notification-date">' + fecha + '</div>';
        }
        html += '</div>';
        if (esPermanente) {
          html += '<button type="button" class="topbar__notification-dismiss" data-dismiss-notif="' + n.id + '" title="Eliminar alerta">';
          html += '<span class="material-symbols-outlined">close</span>';
          html += '</button>';
        }
        html += '</a>';
      });
      container.innerHTML = html;
      setupDismissButtons();
    }
    function loadNotifications(filtro) {
      currentFilter = filtro || currentFilter;
      fetch(withModule('/notificaciones?filtro=' + encodeURIComponent(currentFilter)))
        .then(function(r) { return r.json(); })
        .then(function(result) {
          if (result.status === 'ok') {
            renderNotifications(result.data);
            updateBadge(result.meta);
          }
        })
        .catch(function() {});
    }
    function updateBadge(meta) {
      var badge = toggle.querySelector('.topbar__badge');
      var count = meta && meta.total_no_leidas ? meta.total_no_leidas : 0;
      var hasAlertasUrgentes = meta && meta.total_alertas_urgentes > 0;
      if (count > 0) {
        if (!badge) {
          badge = document.createElement('span');
          badge.className = 'topbar__badge';
          toggle.appendChild(badge);
        }
        badge.textContent = count;
        badge.classList.toggle('topbar__badge--alerta', hasAlertasUrgentes);
      } else if (badge) {
        badge.remove();
      }
      toggle.classList.toggle('topbar__btn--alerta', hasAlertasUrgentes);
      var icon = toggle.querySelector('.material-symbols-outlined');
      if (icon) {
        icon.textContent = hasAlertasUrgentes ? 'notifications_active' : 'notifications';
      }
    }
    function setupDismissButtons() {
      var dismissBtns = container.querySelectorAll('[data-dismiss-notif]');
      dismissBtns.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          var id = btn.getAttribute('data-dismiss-notif');
          fetch('/notificaciones/' + id + '/eliminar', { method: 'POST' })
            .then(function(r) { return r.json(); })
            .then(function() {
              loadNotifications(currentFilter);
            })
            .catch(function() {});
        });
      });
    }
    if (container && !container.dataset.autoDeleteBound) {
      container.dataset.autoDeleteBound = '1';
      container.addEventListener('click', function(e) {
        var link = e.target.closest('.topbar__notification');
        if (!link) {
          return;
        }
        if (e.target.closest('[data-dismiss-notif]')) {
          return;
        }
        var id = link.getAttribute('data-notif-id');
        if (!id) {
          return;
        }
        fetch('/notificaciones/' + id + '/eliminar', { method: 'POST', keepalive: true })
          .catch(function() {});
      });
    }
    filterBtns.forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        filterBtns.forEach(function(b) { b.classList.remove('topbar__filter-btn--active'); });
        btn.classList.add('topbar__filter-btn--active');
        var filtro = btn.getAttribute('data-notif-filter');
        loadNotifications(filtro);
      });
    });
    if (limpiarBtn) {
      limpiarBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (!confirm('¿Limpiar todas las notificaciones no permanentes?')) return;
        fetch(withModule('/notificaciones/limpiar'), { method: 'POST' })
          .then(function(r) { return r.json(); })
          .then(function() {
            loadNotifications(currentFilter);
          })
          .catch(function() {});
      });
    }
    setupDismissButtons();
  }
  function setupUserDropdown() {
    var toggle = document.querySelector('[data-topbar-user-toggle]');
    var dropdown = document.querySelector('[data-topbar-user-dropdown]');
    if (!toggle || !dropdown) {
      return;
    }
    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var isHidden = dropdown.hidden;
      closeAllDropdowns();
      dropdown.hidden = !isHidden;
    });
  }
  function setupOutsideClick() {
    document.addEventListener('click', function (e) {
      var isTopbarClick = e.target.closest('.topbar__item');
      if (!isTopbarClick) {
        closeAllDropdowns();
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeAllDropdowns();
      }
    });
  }
  function adjustBodyLayout() {
    document.body.classList.add('has-topbar');
  }
  ready(function () {
    adjustBodyLayout();
    setupNotificationsDropdown();
    setupUserDropdown();
    setupOutsideClick();
  });
})();
