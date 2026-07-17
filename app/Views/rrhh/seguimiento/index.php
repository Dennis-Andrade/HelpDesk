<?php
declare(strict_types=1);
use App\Services\Shared\Pagination;
$moduleRoute = '/rrhh';
if (!function_exists('rrhh_seg_h')) {
    function rrhh_seg_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items        = isset($items) && is_array($items) ? $items : [];
$filters      = isset($filters) && is_array($filters) ? $filters : [];
$cooperativas = isset($cooperativas) && is_array($cooperativas) ? $cooperativas : [];
$tipos        = isset($tipos) && is_array($tipos) ? $tipos : [];
$canales      = isset($canales) && is_array($canales) ? $canales : [];
$responsables = isset($responsables) && is_array($responsables) ? $responsables : [];
$toast        = isset($toast) && is_array($toast) ? $toast : null;
$qFiltro           = isset($filters['q']) ? trim((string)$filters['q']) : '';
$desdeFiltro       = isset($filters['desde']) ? trim((string)$filters['desde']) : '';
$hastaFiltro       = isset($filters['hasta']) ? trim((string)$filters['hasta']) : '';
$entidadFiltro     = isset($filters['coop']) ? trim((string)$filters['coop']) : '';
$tipoFiltro        = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
$canalFiltro       = isset($filters['canal']) ? trim((string)$filters['canal']) : '';
$responsableFiltro = isset($filters['responsable']) ? trim((string)$filters['responsable']) : '';
$advancedOpen      = $tipoFiltro !== '' || $canalFiltro !== '' || $responsableFiltro !== '';
$page    = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 10;
$total   = isset($total) ? (int)$total : 0;
$pagination = Pagination::fromRequest([
    'page'    => $page,
    'perPage' => $perPage,
], 1, max(1, $perPage), $total);
$pages = $pagination->pages();
$prev  = max(1, $pagination->page - 1);
$next  = min($pages, $pagination->page + 1);
function rrhh_seg_url(int $page, array $filters, int $perPage): string
{
    $query = array_merge($filters, [
        'page'    => $page,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/rrhh/seguimiento' . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<div data-module-path="/rrhh" style="display:none;"></div>
<section class="ent-container" aria-labelledby="seguimiento-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="seguimiento-title" class="ent-title">Seguimientos de rrhh</h1>
      <p class="ent-toolbar__caption">
        <?= rrhh_seg_h((string)$total) ?> gestiones registradas
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <div class="ent-dropdown" data-role="seguimiento-export-menu">
        <button
          type="button"
          class="btn btn-secondary ent-dropdown__trigger"
          data-action="seguimiento-export-toggle"
          aria-expanded="false"
          aria-haspopup="true">
          <span class="material-symbols-outlined" aria-hidden="true">download</span>
          Exportar
          <span class="material-symbols-outlined ent-dropdown__chevron" aria-hidden="true">expand_more</span>
        </button>
        <div class="ent-dropdown__panel" role="menu" data-export-panel hidden>
          <p class="ent-dropdown__hint">Las descargas respetan los filtros aplicados.</p>
          <button type="button" class="ent-dropdown__option" data-export-option="xlsx">
            Excel (.xlsx)
          </button>
          <button type="button" class="ent-dropdown__option" data-export-option="pdf">
            PDF (.pdf)
          </button>
        </div>
      </div>
      <a class="btn btn-primary" href="/rrhh/seguimiento/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add_task</span>
        Registrar gestion
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= rrhh_seg_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= rrhh_seg_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <form class="seguimiento-filters" method="get" action="/rrhh/seguimiento">
    <div class="seguimiento-filters__field seguimiento-filters__field--wide">
      <label for="seg-q">Buscar</label>
      <input
        id="seg-q"
        type="search"
        name="q"
        value="<?= rrhh_seg_h($qFiltro) ?>"
        placeholder="Descripcion, observaciones o ticket">
    </div>
    <div class="seguimiento-filters__grid seguimiento-filters__basic">
      <div class="seguimiento-filters__field">
        <label for="seg-desde">Desde</label>
        <input id="seg-desde" type="date" name="desde" value="<?= rrhh_seg_h($desdeFiltro) ?>">
      </div>
      <div class="seguimiento-filters__field">
        <label for="seg-hasta">Hasta</label>
        <input id="seg-hasta" type="date" name="hasta" value="<?= rrhh_seg_h($hastaFiltro) ?>">
      </div>
      <div class="seguimiento-filters__field">
        <label for="seg-entidad">Entidad</label>
        <select id="seg-entidad" name="coop">
          <option value="">Todas</option>
          <?php foreach ($cooperativas as $entidad): ?>
            <?php $id = isset($entidad['id']) ? (string)$entidad['id'] : ''; ?>
            <option value="<?= rrhh_seg_h($id) ?>" <?= $id === $entidadFiltro ? 'selected' : '' ?>>
              <?= rrhh_seg_h($entidad['nombre'] ?? '') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div
      class="seguimiento-filters__advanced"
      data-advanced-filters
      <?= $advancedOpen ? '' : 'hidden' ?>>
      <div class="seguimiento-filters__grid">
        <div class="seguimiento-filters__field">
          <label for="seg-tipo">Tipo</label>
          <select id="seg-tipo" name="tipo">
            <option value="">Todos</option>
            <?php foreach ($tipos as $tipo): ?>
              <?php $nombre = (string)$tipo; ?>
              <option value="<?= rrhh_seg_h($nombre) ?>" <?= strcasecmp($nombre, $tipoFiltro) === 0 ? 'selected' : '' ?>>
                <?= rrhh_seg_h($nombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field">
          <label for="seg-canal">Canal</label>
          <select id="seg-canal" name="canal">
            <option value="">Todos</option>
            <?php foreach ($canales as $canal): ?>
              <?php $nombre = (string)$canal; ?>
              <option value="<?= rrhh_seg_h($nombre) ?>" <?= strcasecmp($nombre, $canalFiltro) === 0 ? 'selected' : '' ?>>
                <?= rrhh_seg_h($nombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field">
          <label for="seg-responsable">Responsable</label>
          <select id="seg-responsable" name="responsable">
            <option value="">Todos</option>
            <?php foreach ($responsables as $responsable): ?>
              <?php $id = isset($responsable['id']) ? (string)$responsable['id'] : ''; ?>
              <option value="<?= rrhh_seg_h($id) ?>" <?= $id === $responsableFiltro ? 'selected' : '' ?>>
                <?= rrhh_seg_h($responsable['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
    <div class="seguimiento-filters__actions seguimiento-filters__actions--split">
      <div class="seguimiento-filters__actions-left">
        <button
          type="button"
          class="btn btn-primary btn-ghost"
          data-toggle-filters
          aria-expanded="<?= $advancedOpen ? 'true' : 'false' ?>">
          <span class="material-symbols-outlined" aria-hidden="true">
            <?= $advancedOpen ? 'unfold_less' : 'tune' ?>
          </span>
          <span data-label-open<?= $advancedOpen ? ' hidden' : '' ?>>Mas filtros</span>
          <span data-label-close<?= $advancedOpen ? '' : ' hidden' ?>>Menos filtros</span>
        </button>
      </div>
      <div class="seguimiento-filters__actions-right">
        <button type="submit" class="btn btn-primary">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          Buscar
        </button>
        <a class="btn btn-outline" href="/rrhh/seguimiento">
          <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
          Limpiar
        </a>
      </div>
    </div>
  </form>
  <?php if (!$items): ?>
    <div class="seguimiento-empty">
      <span class="material-symbols-outlined" aria-hidden="true">history_toggle_off</span>
      <p>No se encontraron gestiones con los filtros utilizados.</p>
    </div>
  <?php else: ?>
    <ul class="seguimiento-list seguimiento-list--grid">
      <?php foreach ($items as $gestion): ?>
        <li class="seguimiento-item" data-id="<?= rrhh_seg_h((string)($gestion['id'] ?? '')) ?>">
          <header>
            <div>
              <strong><?= rrhh_seg_h($gestion['tipo'] ?? '') ?></strong>
              <span class="seguimiento-item__date">
                <?= rrhh_seg_h(isset($gestion['fecha_actividad']) ? date('d/m/Y', strtotime((string)$gestion['fecha_actividad'])) : '') ?>
              </span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
              <?php if (!empty($gestion['archivo_nombre']) && !empty($gestion['archivo_path'])): ?>
                <a
                  href="/storage/<?= rrhh_seg_h($gestion['archivo_path']) ?>"
                  download="<?= rrhh_seg_h($gestion['archivo_nombre']) ?>"
                  class="seguimiento-item__file-icon"
                  title="Descargar: <?= rrhh_seg_h($gestion['archivo_nombre']) ?>"
                  onclick="event.stopPropagation();">
                  <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                </a>
              <?php endif; ?>
              <span class="seguimiento-item__chip"><?= rrhh_seg_h($gestion['canal'] ?? '') ?></span>
            </div>
          </header>
          <p class="seguimiento-item__entity"><?= rrhh_seg_h($gestion['cooperativa'] ?? '') ?></p>
          <p class="seguimiento-item__notes"><?= rrhh_seg_h($gestion['descripcion'] ?? '') ?></p>
          <p class="seguimiento-item__notes">
            <?= rrhh_seg_h($gestion['observaciones'] ?? 'Sin observaciones adicionales') ?>
          </p>
          <footer>
            <span>
              <span class="material-symbols-outlined" aria-hidden="true">person</span>
              <?= rrhh_seg_h($gestion['responsable'] ?? 'Sin asignar') ?>
            </span>
            <?php if (!empty($gestion['ticket_id'])): ?>
              <span>
                <span class="material-symbols-outlined" aria-hidden="true">confirmation_number</span>
                Ticket #<?= rrhh_seg_h((string)$gestion['ticket_id']) ?>
              </span>
            <?php endif; ?>
            <button
              type="button"
              class="btn btn-danger btn-small"
              data-action="seguimiento-delete"
              data-id="<?= rrhh_seg_h((string)($gestion['id'] ?? '')) ?>"
              onclick="event.stopPropagation();">
              <span class="material-symbols-outlined" aria-hidden="true">delete</span>
              Eliminar
            </button>
          </footer>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php
      ent_render_pagination([
        'page'       => $page,
        'pages'      => $pages,
        'prev_url'   => rrhh_seg_url($prev, $filters, $perPage),
        'next_url'   => rrhh_seg_url($next, $filters, $perPage),
        'aria_label' => 'Paginación de seguimiento',
        'class'      => 'pagination',
        'prev_label' => 'Anterior',
        'next_label' => 'Siguiente',
        'info_label' => 'Página ' . (int)$page . ' de ' . (int)$pages,
        'rel_prev'   => 'prev',
        'rel_next'   => 'next',
      ]);
    ?>
  <?php endif; ?>
  <?php include __DIR__ . '/../../partials/seguimiento-modal.php'; ?>
</section>