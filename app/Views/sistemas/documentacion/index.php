<?php
if (!function_exists('sdoc_h')) {
    function sdoc_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$groupsByModule = isset($groupsByModule) && is_array($groupsByModule) ? $groupsByModule : [
    'sistemas' => [],
    'cumplimiento' => [],
    'contabilidad' => [],
];
$filters    = isset($filters) && is_array($filters) ? $filters : [];
$servicios  = isset($servicios) && is_array($servicios) ? $servicios : [];
$categorias = isset($categorias) && is_array($categorias) ? $categorias : [];
$toast      = isset($toast) && is_array($toast) ? $toast : null;
$modulo     = isset($modulo) ? (string)$modulo : 'sistemas';
$pestanaActiva = isset($pestanaActiva) ? (string)$pestanaActiva : $modulo;
$baseRoute  = isset($baseRoute) ? (string)$baseRoute : '/sistemas/documentacion';
$permisosPorModulo = isset($permisosPorModulo) && is_array($permisosPorModulo) ? $permisosPorModulo : [
    'sistemas' => ['crear' => false, 'editar' => false, 'eliminar' => false],
    'cumplimiento' => ['crear' => false, 'editar' => false, 'eliminar' => false],
    'contabilidad' => ['crear' => false, 'editar' => false, 'eliminar' => false],
];
$permisosActivos = $permisosPorModulo[$pestanaActiva] ?? ['crear' => false, 'editar' => false, 'eliminar' => false];
$sectionClass = 'ent-container sistemas-docs ' . sdoc_h($modulo) . '-docs';
$groups = $groupsByModule[$pestanaActiva] ?? [];
$totalDocumentos = 0;
foreach ($groups as $group) {
    if (isset($group['items']) && is_array($group['items'])) {
        $totalDocumentos += count($group['items']);
    }
}
?>
<section class="<?= sdoc_h($sectionClass) ?>" aria-labelledby="doc-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="doc-title" class="ent-title">Biblioteca Digital</h1>
      <p class="ent-toolbar__caption">
        <?= sdoc_h((string)$totalDocumentos) ?> documentos disponibles en los servicios de soporte.
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <?php if ($permisosActivos['crear']): ?>
        <a class="btn btn-primary" href="<?= sdoc_h($baseRoute) ?>/crear">
          <span class="material-symbols-outlined" aria-hidden="true">upload_file</span>
          Registrar documento
        </a>
      <?php endif; ?>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= sdoc_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= sdoc_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <section class="sistemas-docs__filters-card">
    <form class="inventario-filters sistemas-docs__filters-form" method="get" action="<?= sdoc_h($baseRoute) ?>">
      <div class="inventario-filters__search-row">
        <div class="inventario-filters__field inventario-filters__field--wide">
          <label for="doc-q">Buscar</label>
          <input id="doc-q" type="text" name="q" value="<?= sdoc_h((string)($filters['q'] ?? '')) ?>" placeholder="Título, descripción o etiquetas">
        </div>
        <div class="inventario-filters__actions">
          <button class="btn btn-primary" type="submit">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            Buscar
          </button>
          <a href="<?= sdoc_h($baseRoute) ?>" class="btn btn-secondary">Limpiar</a>
        </div>
      </div>
      <div class="inventario-filters__grid">
        <div class="inventario-filters__field">
          <label for="doc-servicio">Servicio</label>
          <select id="doc-servicio" name="servicio">
            <option value="">Todos</option>
            <?php foreach ($servicios as $servicio): ?>
              <?php $id = isset($servicio['id']) ? (string)$servicio['id'] : ''; ?>
              <option value="<?= sdoc_h($id) ?>" <?= $id === (string)($filters['servicio'] ?? '') ? 'selected' : '' ?>>
                <?= sdoc_h($servicio['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="inventario-filters__field">
          <label for="doc-categoria">Categoría</label>
          <select id="doc-categoria" name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $cat): ?>
              <?php $valor = (string)($cat['valor'] ?? ''); ?>
              <?php if ($valor === '') { continue; } ?>
              <option value="<?= sdoc_h($valor) ?>" <?= $valor === (string)($filters['categoria'] ?? '') ? 'selected' : '' ?>>
                <?= sdoc_h($cat['label'] ?? $valor) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="inventario-filters__field">
          <label for="doc-version">Versión</label>
          <input id="doc-version" type="text" name="version" value="<?= sdoc_h((string)($filters['version'] ?? '')) ?>" placeholder="Ej.: 2.0, 3.1">
        </div>
        <div class="inventario-filters__field">
          <label for="doc-fecha-desde">Desde</label>
          <input id="doc-fecha-desde" type="date" name="fecha_desde" value="<?= sdoc_h((string)($filters['fecha_desde'] ?? '')) ?>">
        </div>
        <div class="inventario-filters__field">
          <label for="doc-fecha-hasta">Hasta</label>
          <input id="doc-fecha-hasta" type="date" name="fecha_hasta" value="<?= sdoc_h((string)($filters['fecha_hasta'] ?? '')) ?>">
        </div>
      </div>
    </form>
  </section>
  <div class="module-selector" data-modulo-origen="<?= sdoc_h($modulo) ?>" data-pestana-activa="<?= sdoc_h($pestanaActiva) ?>">
    <div class="module-selector__container">
      <button type="button"
              class="module-selector__btn <?= $pestanaActiva === 'sistemas' ? 'module-selector__btn--active' : '' ?>"
              data-module="sistemas">
        <span class="material-symbols-outlined" aria-hidden="true">settings</span>
        <span class="module-selector__text">Sistemas</span>
        <span class="module-selector__count">
          <?php
          $countSistemas = 0;
          foreach ($groupsByModule['sistemas'] ?? [] as $g) {
              $countSistemas += isset($g['items']) && is_array($g['items']) ? count($g['items']) : 0;
          }
          echo sdoc_h((string)$countSistemas);
          ?> docs
        </span>
      </button>
      <button type="button"
              class="module-selector__btn <?= $pestanaActiva === 'cumplimiento' ? 'module-selector__btn--active' : '' ?>"
              data-module="cumplimiento">
        <span class="material-symbols-outlined" aria-hidden="true">fact_check</span>
        <span class="module-selector__text">Cumplimiento</span>
        <span class="module-selector__count">
          <?php
          $countCumplimiento = 0;
          foreach ($groupsByModule['cumplimiento'] ?? [] as $g) {
              $countCumplimiento += isset($g['items']) && is_array($g['items']) ? count($g['items']) : 0;
          }
          echo sdoc_h((string)$countCumplimiento);
          ?> docs
        </span>
      </button>
      <button type="button"
              class="module-selector__btn <?= $pestanaActiva === 'contabilidad' ? 'module-selector__btn--active' : '' ?>"
              data-module="contabilidad">
        <span class="material-symbols-outlined" aria-hidden="true">attach_money</span>
        <span class="module-selector__text">Contabilidad</span>
        <span class="module-selector__count">
          <?php
          $countContabilidad = 0;
          foreach ($groupsByModule['contabilidad'] ?? [] as $g) {
              $countContabilidad += isset($g['items']) && is_array($g['items']) ? count($g['items']) : 0;
          }
          echo sdoc_h((string)$countContabilidad);
          ?> docs
        </span>
      </button>
      <button type="button"
              class="module-selector__btn <?= $pestanaActiva === 'redes' ? 'module-selector__btn--active' : '' ?>"
              data-module="redes">
        <span class="material-symbols-outlined" aria-hidden="true">share</span>
        <span class="module-selector__text">Redes</span>
        <span class="module-selector__count">
          <?php
          $countRedes = 0;
          foreach ($groupsByModule['redes'] ?? [] as $g) {
              $countRedes += isset($g['items']) && is_array($g['items']) ? count($g['items']) : 0;
          }
          echo sdoc_h((string)$countRedes);
          ?> docs
        </span>
      </button>
    </div>
  </div>
  <?php if ($totalDocumentos === 0): ?>
    <div class="seguimiento-empty">
      <span class="material-symbols-outlined" aria-hidden="true">library_books</span>
      <p>No hay documentos registrados con los filtros seleccionados.</p>
    </div>
  <?php endif; ?>
  <div class="doc-grid" data-current-module="<?= sdoc_h($modulo) ?>" data-pestana-activa="<?= sdoc_h($pestanaActiva) ?>">
    <?php foreach ($groups as $group): ?>
      <?php
        $serviceId = isset($group['id']) ? (int)$group['id'] : 0;
        $serviceName = isset($group['nombre']) ? (string)$group['nombre'] : 'Servicio';
        $serviceSlug = isset($group['slug']) ? (string)$group['slug'] : 'servicio';
        $docs = isset($group['items']) && is_array($group['items']) ? $group['items'] : [];
        usort($docs, function($a, $b) {
          $timeA = isset($a['updated_at']) && $a['updated_at'] ? strtotime($a['updated_at']) : (isset($a['created_at']) ? strtotime($a['created_at']) : 0);
          $timeB = isset($b['updated_at']) && $b['updated_at'] ? strtotime($b['updated_at']) : (isset($b['created_at']) ? strtotime($b['created_at']) : 0);
          return $timeB - $timeA;
        });
        $totalDocs = count($docs);
      ?>
      <article class="doc-card doc-card--<?= sdoc_h($serviceSlug) ?>" data-service-id="<?= sdoc_h((string)$serviceId) ?>">
        <header class="doc-card__header">
          <div>
            <h2><?= sdoc_h($serviceName) ?></h2>
            <p class="doc-card__subtitle">
              <?= sdoc_h($totalDocs === 1 ? '1 documento' : $totalDocs . ' documentos') ?>
            </p>
          </div>
          <span class="doc-card__icon material-symbols-outlined" aria-hidden="true">folder_open</span>
        </header>
        <?php if (!$docs): ?>
          <p class="doc-card__empty">Aún no registras documentación para este servicio.</p>
        <?php else: ?>
          <div class="doc-card__carousel-wrapper">
            <?php if ($totalDocs > 3): ?>
              <div class="doc-card__carousel-controls">
                <button type="button" class="doc-card__carousel-btn doc-card__carousel-btn--prev" data-service-id="<?= sdoc_h((string)$serviceId) ?>" aria-label="Anterior">
                  <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                </button>
                <button type="button" class="doc-card__carousel-btn doc-card__carousel-btn--next" data-service-id="<?= sdoc_h((string)$serviceId) ?>" aria-label="Siguiente">
                  <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                </button>
              </div>
              <div class="doc-card__carousel-indicator" data-service-id="<?= sdoc_h((string)$serviceId) ?>">
                <span class="current-range">1-3</span> de <span class="total"><?= $totalDocs ?></span>
              </div>
            <?php endif; ?>
            <ul class="doc-card__list" data-service-id="<?= sdoc_h((string)$serviceId) ?>">
              <?php foreach ($docs as $index => $doc): ?>
                <?php
                  $docId    = isset($doc['id']) ? (int)$doc['id'] : 0;
                  $categoria = isset($doc['categoria']) ? (string)$doc['categoria'] : '';
                  $titulo    = isset($doc['titulo']) ? (string)$doc['titulo'] : '';
                  $version   = isset($doc['version']) ? (string)$doc['version'] : '';
                  $createdAt = isset($doc['created_at']) ? (string)$doc['created_at'] : '';
                  $updatedAt = isset($doc['updated_at']) ? (string)$doc['updated_at'] : '';
                  $displayDate = $updatedAt ? $updatedAt : $createdAt;
                  $fecha     = $displayDate !== '' ? date('d/m/Y', strtotime($displayDate)) : '';
                  $archivo   = isset($doc['archivo_path']) ? (string)$doc['archivo_path'] : '';
                  $descripcion = isset($doc['descripcion']) ? (string)$doc['descripcion'] : '';
                  $isHidden = $index >= 3;
                ?>
                <li class="doc-card__item <?= $isHidden ? 'doc-card__item--hidden' : '' ?>" data-index="<?= $index ?>" data-service-id="<?= sdoc_h((string)$serviceId) ?>">
                  <div class="doc-card__item-body">
                    <h3 class="doc-card__item-title"><?= sdoc_h($titulo) ?></h3>
                    <p class="doc-card__item-info">
                      <?= sdoc_h(ucwords(str_replace('_', ' ', $categoria))) ?>
                    </p>
                    <ul class="doc-card__meta">
                      <?php if ($version !== ''): ?>
                        <li>
                          <span class="material-symbols-outlined" aria-hidden="true">checklist</span>
                          Versión <?= sdoc_h($version) ?>
                        </li>
                      <?php endif; ?>
                      <?php if ($fecha !== ''): ?>
                        <li>
                          <span class="material-symbols-outlined" aria-hidden="true">event</span>
                          <?= $updatedAt ? 'Actualizado' : 'Registrado' ?> el <?= sdoc_h($fecha) ?>
                        </li>
                      <?php endif; ?>
                      <?php if (!empty($doc['etiquetas'])): ?>
                        <li>
                          <span class="material-symbols-outlined" aria-hidden="true">sell</span>
                          <?= sdoc_h((string)$doc['etiquetas']) ?>
                        </li>
                      <?php endif; ?>
                    </ul>
                    <?php if ($descripcion !== ''): ?>
                      <p class="doc-card__item-description">
                        <?= sdoc_h(mb_strimwidth($descripcion, 0, 150, '…', 'UTF-8')) ?>
                      </p>
                    <?php endif; ?>
                  </div>
                  <footer class="doc-card__item-actions">
                    <?php if ($archivo !== ''): ?>
                      <a class="btn btn-sm doc-card__download" href="<?= sdoc_h($baseRoute) ?>/<?= sdoc_h((string)$docId) ?>/archivo" target="_blank" rel="noopener">
                        <span class="material-symbols-outlined" aria-hidden="true">download</span>
                        Descargar
                      </a>
                    <?php endif; ?>
                    <?php if ($permisosActivos['eliminar']): ?>
                      <form method="post" action="<?= sdoc_h($baseRoute) ?>/eliminar" onsubmit="return confirm('¿Eliminar este documento?');">
                        <input type="hidden" name="id" value="<?= sdoc_h((string)$docId) ?>">
                        <button type="submit" class="btn btn-sm btn-danger">
                          <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                          Eliminar
                        </button>
                      </form>
                    <?php endif; ?>
                  </footer>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<script>
(function () {
  'use strict';
  var toast = document.getElementById('ent-toast');
  if (toast && toast.textContent) {
    setTimeout(function () {
      toast.style.transition = 'opacity .35s ease';
      toast.style.opacity = '0';
      setTimeout(function () {
        if (toast && toast.parentNode) {
          toast.parentNode.removeChild(toast);
        }
      }, 420);
    }, 5200);
  }
  var carruseles = {};
  function inicializarCarrusel(serviceId) {
    var list = document.querySelector('.doc-card__list[data-service-id="' + serviceId + '"]');
    if (!list) return;
    var items = Array.from(list.querySelectorAll('.doc-card__item'));
    var totalItems = items.length;
    if (totalItems <= 3) return;
    carruseles[serviceId] = {
      serviceId: serviceId,
      items: items,
      totalItems: totalItems,
      currentIndex: 0,
      itemsPerPage: 3
    };
    actualizarCarrusel(serviceId);
    vincularControles(serviceId);
  }
  function actualizarCarrusel(serviceId) {
    var carrusel = carruseles[serviceId];
    if (!carrusel) return;
    var startIndex = carrusel.currentIndex;
    var endIndex = startIndex + carrusel.itemsPerPage;
    carrusel.items.forEach(function(item, index) {
      if (index >= startIndex && index < endIndex) {
        item.classList.remove('doc-card__item--hidden');
      } else {
        item.classList.add('doc-card__item--hidden');
      }
    });
    var prevBtn = document.querySelector('.doc-card__carousel-btn--prev[data-service-id="' + serviceId + '"]');
    var nextBtn = document.querySelector('.doc-card__carousel-btn--next[data-service-id="' + serviceId + '"]');
    if (prevBtn) {
      prevBtn.disabled = startIndex === 0;
    }
    if (nextBtn) {
      nextBtn.disabled = endIndex >= carrusel.totalItems;
    }
    var indicator = document.querySelector('.doc-card__carousel-indicator[data-service-id="' + serviceId + '"]');
    if (indicator) {
      var rangeSpan = indicator.querySelector('.current-range');
      if (rangeSpan) {
        var displayStart = startIndex + 1;
        var displayEnd = Math.min(endIndex, carrusel.totalItems);
        rangeSpan.textContent = displayStart + '-' + displayEnd;
      }
    }
  }
  function vincularControles(serviceId) {
    var prevBtn = document.querySelector('.doc-card__carousel-btn--prev[data-service-id="' + serviceId + '"]');
    var nextBtn = document.querySelector('.doc-card__carousel-btn--next[data-service-id="' + serviceId + '"]');
    if (prevBtn) {
      prevBtn.addEventListener('click', function() {
        navegarCarrusel(serviceId, -1);
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function() {
        navegarCarrusel(serviceId, 1);
      });
    }
  }
  function navegarCarrusel(serviceId, direction) {
    var carrusel = carruseles[serviceId];
    if (!carrusel) return;
    var newIndex = carrusel.currentIndex + direction;
    if (newIndex < 0) {
      newIndex = 0;
    } else if (newIndex + carrusel.itemsPerPage > carrusel.totalItems) {
      newIndex = carrusel.totalItems - carrusel.itemsPerPage;
    }
    carrusel.currentIndex = newIndex;
    actualizarCarrusel(serviceId);
  }
  var docCards = document.querySelectorAll('.doc-card[data-service-id]');
  docCards.forEach(function(card) {
    var serviceId = card.getAttribute('data-service-id');
    if (serviceId) {
      inicializarCarrusel(serviceId);
    }
  });
  document.addEventListener('keydown', function(e) {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
      return;
    }
    var activeServiceId = null;
    for (var sid in carruseles) {
      if (carruseles.hasOwnProperty(sid)) {
        activeServiceId = sid;
        break;
      }
    }
    if (!activeServiceId) return;
    if (e.key === 'ArrowLeft') {
      e.preventDefault();
      navegarCarrusel(activeServiceId, -1);
    } else if (e.key === 'ArrowRight') {
      e.preventDefault();
      navegarCarrusel(activeServiceId, 1);
    }
  });
  var moduleBtns = document.querySelectorAll('.module-selector__btn');
  var docGrid = document.querySelector('.doc-grid');
  var pestanaActiva = docGrid ? docGrid.getAttribute('data-pestana-activa') : 'sistemas';
  moduleBtns.forEach(function(btn) {
    var btnModule = btn.getAttribute('data-module');
    if (btnModule === pestanaActiva) {
      btn.classList.add('module-selector__btn--active');
    } else {
      btn.classList.remove('module-selector__btn--active');
    }
    btn.addEventListener('click', function() {
      var module = this.getAttribute('data-module');
      moduleBtns.forEach(function(b) {
        b.classList.remove('module-selector__btn--active');
      });
      this.classList.add('module-selector__btn--active');
      console.log('Módulo seleccionado:', module);
    });
  });
})();
</script>