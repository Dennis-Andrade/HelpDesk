<?php

$userName = isset($_SESSION['auth']['name'])
    ? htmlspecialchars((string)$_SESSION['auth']['name'], ENT_QUOTES, 'UTF-8')
    : 'Usuario';
$userId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
$role = isset($_SESSION['auth']['role']) ? (string)$_SESSION['auth']['role'] : '';
$currentPath = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
    ? $_SERVER['REQUEST_URI']
    : '';
$parsedPath = $currentPath !== '' ? parse_url($currentPath, PHP_URL_PATH) : '';
$pathOnly = is_string($parsedPath) ? $parsedPath : '';
$topbarModule = null;

if (strpos($pathOnly, '/contabilidad') === 0) {
    $topbarModule = 'contabilidad';
} elseif (strpos($pathOnly, '/comercial') === 0) {
    $topbarModule = 'comercial';
} elseif (strpos($pathOnly, '/sistemas') === 0) {
    $topbarModule = 'sistemas';
} elseif (strpos($pathOnly, '/cumplimiento') === 0) {
    $topbarModule = 'cumplimiento';
} elseif (strpos($pathOnly, '/providencias') === 0) {
    $topbarModule = 'providencias';
} elseif (strpos($pathOnly, '/rrhh') === 0) {
    $topbarModule = 'rrhh';
} elseif (strpos($pathOnly, '/redes') === 0) {
    $topbarModule = 'redes';
} elseif (strpos($pathOnly, '/superusuario') === 0) {
    $topbarModule = 'superusuario';
} elseif (strpos($pathOnly, '/gerencia') === 0) {
    $topbarModule = 'gerencia';
}

if ($topbarModule === null) {
    $roleModuleMap = [
        'comercial'    => 'comercial',
        'redes'        => 'redes',
        'contabilidad' => 'contabilidad',
        'sistemas'     => 'sistemas',
        'cumplimiento' => 'cumplimiento',
        'providencias' => 'providencias',
        'rrhh'         => 'rrhh',
        'gerencia'     => 'gerencia',
    ];
    $topbarModule = $roleModuleMap[$role] ?? null;
}

$notifications = [];
$notificationsCount = 0;
$alertasCount = 0;
$alertasUrgentesCount = 0;
if ($userId > 0) {
    $notificationsRepo = new \App\Repositories\Shared\NotificacionesRepository();
    if ($topbarModule === 'comercial') {
        $alertasService = new \App\Services\Comercial\AlertasComercialesService();
        $alertasService->procesarPendientes($userId);
    }
    $notifications = $notificationsRepo->listarNoLeidas($userId, 15, $topbarModule);
    $notificationsCount = $notificationsRepo->contarNoLeidas($userId, $topbarModule);
    $alertasCount = $notificationsRepo->contarAlertas($userId, $topbarModule);
    $alertasUrgentesCount = $notificationsRepo->contarAlertasUrgentes($userId, $topbarModule);
}
// Solo mostrar animación si hay alertas urgentes (vencidas o de hoy)
$hasAlertasUrgentes = $alertasUrgentesCount > 0;

$showViewAllNotifications = $topbarModule === 'comercial';
$viewAllNotificationsUrl = '/comercial/alertas';
?>
<style>
.tbs-wrap {
  position: relative;
  width: 280px;
  max-width: 100%;
}
.tbs-field {
  display: flex;
  align-items: center;
  background: rgba(255,255,255,0.12);
  border: 1px solid rgba(255,255,255,0.22);
  border-radius: 9999px;
  padding: 0 0.625rem;
  gap: 0.375rem;
  transition: background 0.15s, border-color 0.15s, box-shadow 0.15s;
}
.tbs-field:focus-within {
  background: #fff;
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59,130,246,0.18);
}
.tbs-icon {
  font-size: 1.125rem;
  color: rgba(255,255,255,0.7);
  flex-shrink: 0;
  transition: color 0.15s;
}
.tbs-field:focus-within .tbs-icon { color: #6b7280; }
.tbs-input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 0.875rem;
  color: #fff;
  outline: none;
  padding: 0.4375rem 0;
  min-width: 0;
}
.tbs-field:focus-within .tbs-input { color: #1f2937; }
.tbs-input::placeholder { color: rgba(255,255,255,0.55); }
.tbs-field:focus-within .tbs-input::placeholder { color: #9ca3af; }
.tbs-clear {
  border: none;
  background: transparent;
  cursor: pointer;
  padding: 0;
  display: flex;
  align-items: center;
  color: rgba(255,255,255,0.6);
  flex-shrink: 0;
  transition: color 0.1s;
}
.tbs-field:focus-within .tbs-clear { color: #9ca3af; }
.tbs-clear .material-symbols-outlined { font-size: 1rem; }
.tbs-list {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  right: 0;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.625rem;
  box-shadow: 0 8px 24px rgba(0,0,0,0.14);
  list-style: none;
  margin: 0;
  padding: 0.25rem 0;
  z-index: 1200;
  max-height: 320px;
  overflow-y: auto;
}
.tbs-list__item {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  padding: 0.5rem 0.875rem;
  cursor: pointer;
  transition: background 0.1s;
  font-size: 0.875rem;
  color: #1f2937;
  text-decoration: none;
}
.tbs-list__item:hover,
.tbs-list__item[aria-selected="true"] {
  background: #f0f4ff;
}
.tbs-list__item-icon {
  font-size: 1rem;
  color: #9ca3af;
  flex-shrink: 0;
}
.tbs-list__item-text {
  flex: 1;
  min-width: 0;
}
.tbs-list__item-name {
  font-weight: 600;
  display: block;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.tbs-list__item-sub {
  font-size: 0.75rem;
  color: #6b7280;
  display: block;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.tbs-list__empty {
  padding: 0.75rem 0.875rem;
  font-size: 0.875rem;
  color: #9ca3af;
  text-align: center;
}
.tbs-list__loading {
  padding: 0.75rem 0.875rem;
  font-size: 0.875rem;
  color: #9ca3af;
  text-align: center;
}
</style>
<script>
(function () {
  var ENDPOINT = '/shared/buscar-entidades';
  var SHOW_URL  = '/comercial/entidades/show';
  var MIN_CHARS = 2;
  var DEBOUNCE  = 220;
  var timer, activeIdx = -1;

  document.addEventListener('DOMContentLoaded', function () {
    var wrap   = document.getElementById('tbs-wrap');
    var input  = document.getElementById('tbs-input');
    var list   = document.getElementById('tbs-list');
    var clearBtn = document.getElementById('tbs-clear');
    if (!wrap || !input || !list) { return; }

    function showList() { list.removeAttribute('hidden'); input.setAttribute('aria-expanded', 'true'); }
    function hideList() { list.setAttribute('hidden', ''); input.setAttribute('aria-expanded', 'false'); activeIdx = -1; }
    function setItems(items) {
      list.innerHTML = '';
      if (!items.length) {
        var li = document.createElement('li');
        li.className = 'tbs-list__empty';
        li.textContent = 'Sin resultados';
        list.appendChild(li);
        showList();
        return;
      }
      items.forEach(function (item, i) {
        var li = document.createElement('li');
        li.className = 'tbs-list__item';
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', 'false');
        li.setAttribute('data-idx', String(i));
        li.setAttribute('data-id', String(item.id || ''));
        li.setAttribute('data-term', String(item.term || item.label || ''));
        li.innerHTML =
          '<span class="material-symbols-outlined tbs-list__item-icon" aria-hidden="true">domain</span>' +
          '<span class="tbs-list__item-text">' +
            '<span class="tbs-list__item-name">' + esc(item.term || '') + '</span>' +
            (item.label && item.label !== item.term ? '<span class="tbs-list__item-sub">' + esc(item.label) + '</span>' : '') +
          '</span>';
        li.addEventListener('mousedown', function (e) { e.preventDefault(); selectItem(item); });
        list.appendChild(li);
      });
      showList();
    }

    function esc(str) {
      return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function selectItem(item) {
      input.value = item.term || item.label || '';
      hideList();
      clearBtn.removeAttribute('hidden');
      if (item.id) {
        window.location.href = SHOW_URL + '?id=' + encodeURIComponent(item.id);
      }
    }

    function setActive(idx, items) {
      var all = list.querySelectorAll('.tbs-list__item');
      all.forEach(function (el, i) {
        el.setAttribute('aria-selected', i === idx ? 'true' : 'false');
      });
      activeIdx = idx;
    }

    function fetchSuggestions(q) {
      list.innerHTML = '<li class="tbs-list__loading">Buscando...</li>';
      showList();
      fetch(ENDPOINT + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
        .then(function (data) {
          var items = (data && Array.isArray(data.items)) ? data.items : [];
          setItems(items);
        })
        .catch(function () { hideList(); });
    }

    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      clearBtn[q !== '' ? 'removeAttribute' : 'setAttribute']('hidden', '');
      if (q.length < MIN_CHARS) { hideList(); return; }
      timer = setTimeout(function () { fetchSuggestions(q); }, DEBOUNCE);
    });

    input.addEventListener('keydown', function (e) {
      var items = list.querySelectorAll('.tbs-list__item');
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        var next = Math.min(activeIdx + 1, items.length - 1);
        setActive(next, items);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        var prev = Math.max(activeIdx - 1, 0);
        setActive(prev, items);
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (activeIdx >= 0 && items[activeIdx]) {
          var id = items[activeIdx].getAttribute('data-id');
          var term = items[activeIdx].getAttribute('data-term');
          input.value = term;
          hideList();
          if (id) { window.location.href = SHOW_URL + '?id=' + encodeURIComponent(id); }
        }
      } else if (e.key === 'Escape') {
        hideList();
      }
    });

    clearBtn.addEventListener('click', function () {
      input.value = '';
      clearBtn.setAttribute('hidden', '');
      hideList();
      input.focus();
    });

    document.addEventListener('click', function (e) {
      if (!wrap.contains(e.target)) { hideList(); }
    });
  });
})();
</script>
<header class="topbar" id="topbar">
  <div class="topbar__container">
    <!-- Sección izquierda: búsqueda global -->
    <div class="topbar__left">
      <div class="tbs-wrap" id="tbs-wrap">
        <div class="tbs-field">
          <span class="material-symbols-outlined tbs-icon" aria-hidden="true">search</span>
          <input
            id="tbs-input"
            class="tbs-input"
            type="text"
            placeholder="Buscar entidad..."
            autocomplete="off"
            spellcheck="false"
            aria-label="Búsqueda global de entidades"
            aria-controls="tbs-list"
            aria-autocomplete="list"
            aria-expanded="false">
          <button type="button" class="tbs-clear" id="tbs-clear" aria-label="Limpiar búsqueda" hidden>
            <span class="material-symbols-outlined">close</span>
          </button>
        </div>
        <ul id="tbs-list" class="tbs-list" role="listbox" aria-label="Sugerencias de entidades" hidden></ul>
      </div>
    </div>

    <!-- Sección derecha: Acciones de usuario -->
    <div class="topbar__right">

      <!-- Calendario -->
      <div class="topbar__item topbar__calendar">
        <a href="/calendario" class="topbar__btn" aria-label="Ir al calendario">
          <span class="material-symbols-outlined">calendar_month</span>
        </a>
      </div>

      <!-- Notificaciones -->
      <div class="topbar__item topbar__notifications<?= $hasAlertasUrgentes ? ' topbar__notifications--alerta' : '' ?>" data-topbar-notifications data-topbar-module="<?= htmlspecialchars((string)($topbarModule ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <button type="button" class="topbar__btn<?= $hasAlertasUrgentes ? ' topbar__btn--alerta' : '' ?>" aria-label="Notificaciones" data-topbar-notifications-toggle>
          <span class="material-symbols-outlined"><?= $hasAlertasUrgentes ? 'notifications_active' : 'notifications' ?></span>
          <?php if ($notificationsCount > 0): ?>
            <span class="topbar__badge<?= $hasAlertasUrgentes ? ' topbar__badge--alerta' : '' ?>"><?= (int)$notificationsCount ?></span>
          <?php endif; ?>
        </button>

        <!-- Dropdown de notificaciones -->
        <div class="topbar__dropdown topbar__dropdown--notifications" data-topbar-notifications-dropdown hidden>
          <div class="topbar__dropdown-header">
            <h3>Notificaciones</h3>
            <div class="topbar__dropdown-actions">
              <button type="button" class="topbar__filter-btn topbar__filter-btn--active" data-notif-filter="no_leidas">No leídas</button>
              <button type="button" class="topbar__filter-btn" data-notif-filter="leidas">Leídas</button>
              <button type="button" class="topbar__filter-btn" data-notif-filter="todas">Todas</button>
            </div>
            <button type="button" class="topbar__dropdown-close" data-topbar-notifications-close>
              <span class="material-symbols-outlined">close</span>
            </button>
          </div>
          <div class="topbar__dropdown-body" data-notif-container>
            <?php if (!$notifications): ?>
              <p class="topbar__empty">No hay notificaciones nuevas</p>
            <?php else: ?>
              <?php foreach ($notifications as $notification): ?>
                <?php
                  $tipo = isset($notification['tipo']) ? (string)$notification['tipo'] : '';
                  $titulo = isset($notification['titulo']) ? (string)$notification['titulo'] : 'Notificacion';
                  $mensaje = isset($notification['mensaje']) ? (string)$notification['mensaje'] : '';
                  $id = isset($notification['id']) ? (int)$notification['id'] : 0;
                  $fecha = isset($notification['created_at']) ? (string)$notification['created_at'] : '';
                  $fechaAlerta = isset($notification['fecha_alerta']) ? (string)$notification['fecha_alerta'] : '';
                  $urgencia = isset($notification['urgencia']) ? (string)$notification['urgencia'] : 'normal';
                  $url = isset($notification['url']) ? (string)$notification['url'] : '/notificaciones/' . $id;
                  $esPermanente = isset($notification['es_permanente']) && $notification['es_permanente'];
                  $esAlerta = $tipo === 'alerta_comercial';

                  // Determinar clase de urgencia para alertas comerciales
                  $classUrgencia = '';
                  if ($esAlerta && $urgencia !== 'normal') {
                      $classUrgencia = ' topbar__notification--' . $urgencia;
                  }

                  // Clase base según tipo
                  $classTipo = $esAlerta
                    ? 'topbar__notification--alerta'
                    : ($tipo === 'gerencia' ? 'topbar__notification--gerencia' : ($tipo === 'asignado' ? 'topbar__notification--asignado' : 'topbar__notification--neutral'));

                  // Texto de fecha a mostrar (fecha de alerta para alertas comerciales)
                  $fechaMostrar = $fechaAlerta !== '' ? $fechaAlerta : $fecha;
                  $fechaFormateada = $fechaMostrar !== '' ? date('d/m/Y H:i', strtotime($fechaMostrar)) : '';

                  // Etiqueta de urgencia
                  $etiquetaUrgencia = '';
                  if ($urgencia === 'vencida') {
                      $etiquetaUrgencia = 'Vencida';
                  } elseif ($urgencia === 'hoy') {
                      $etiquetaUrgencia = 'Hoy';
                  } elseif ($urgencia === 'manana') {
                      $etiquetaUrgencia = 'Mañana';
                  }
                ?>
                <a class="topbar__notification <?= $classTipo ?><?= $classUrgencia ?><?= $esPermanente ? ' topbar__notification--permanente' : '' ?>" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" data-notif-id="<?= $id ?>" data-urgencia="<?= $urgencia ?>">
                  <?php if ($esAlerta): ?>
                    <span class="topbar__notification-icon material-symbols-outlined"><?= $urgencia === 'vencida' ? 'warning' : ($urgencia === 'hoy' ? 'schedule' : 'notifications') ?></span>
                  <?php endif; ?>
                  <div class="topbar__notification-content">
                    <div class="topbar__notification-title">
                      <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>
                      <?php if ($etiquetaUrgencia !== ''): ?>
                        <span class="topbar__notification-urgencia topbar__notification-urgencia--<?= $urgencia ?>"><?= $etiquetaUrgencia ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="topbar__notification-message"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php if ($fechaFormateada !== ''): ?>
                      <div class="topbar__notification-date"><?= htmlspecialchars($fechaFormateada, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                  </div>
                  <?php if ($esPermanente): ?>
                    <button type="button" class="topbar__notification-dismiss" data-dismiss-notif="<?= $id ?>" title="Eliminar alerta">
                      <span class="material-symbols-outlined">close</span>
                    </button>
                  <?php endif; ?>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <div class="topbar__dropdown-footer">
            <button type="button" class="topbar__limpiar-btn" data-limpiar-notificaciones>
              <span class="material-symbols-outlined">delete_sweep</span>
              Limpiar todo
            </button>
            <?php if ($showViewAllNotifications): ?>
              <a href="<?= htmlspecialchars($viewAllNotificationsUrl, ENT_QUOTES, 'UTF-8') ?>" class="topbar__ver-todas">Ver todas</a>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Usuario -->
      <div class="topbar__item topbar__user" data-topbar-user>
        <button type="button" class="topbar__btn topbar__btn--user" aria-label="Menú de usuario" data-topbar-user-toggle>
          <span class="material-symbols-outlined">account_circle</span>
          <span class="topbar__username"><?= $userName ?></span>
        </button>

        <!-- Dropdown de usuario -->
        <div class="topbar__dropdown topbar__dropdown--user" data-topbar-user-dropdown hidden>
          <div class="topbar__dropdown-header">
            <div class="topbar__user-info">
              <span class="material-symbols-outlined topbar__user-avatar">account_circle</span>
              <div class="topbar__user-details">
                <strong><?= $userName ?></strong>
                <?php if (isset($_SESSION['auth']['email'])): ?>
                  <span class="topbar__user-email"><?= htmlspecialchars((string)$_SESSION['auth']['email'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="topbar__dropdown-body">
            <a href="/perfil" class="topbar__dropdown-item">
              <span class="material-symbols-outlined">person</span>
              Mi perfil
            </a>
            <hr class="topbar__dropdown-divider">
            <a href="/logout" class="topbar__dropdown-item topbar__dropdown-item--danger">
              <span class="material-symbols-outlined">logout</span>
              Cerrar sesión
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</header>
