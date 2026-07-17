<?php
declare(strict_types=1);
use App\Services\Shared\Pagination;
$moduleRoute = '/redes';
if (!function_exists('red_seg_h')) {
    function red_seg_h($value): string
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
function red_seg_url(int $page, array $filters, int $perPage): string
{
    $query = array_merge($filters, [
        'page'    => $page,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/redes/seguimiento' . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<div data-module-path="/redes" style="display:none;"></div>
<section class="ent-container" aria-labelledby="seguimiento-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="seguimiento-title" class="ent-title">Seguimientos de redes</h1>
      <p class="ent-toolbar__caption">
        <?= red_seg_h((string)$total) ?> gestiones registradas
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
      <a class="btn btn-primary" href="/redes/seguimiento/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add_task</span>
        Registrar gestion
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= red_seg_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= red_seg_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <form class="seguimiento-filters" method="get" action="/redes/seguimiento">
    <div class="seguimiento-filters__field seguimiento-filters__field--wide">
      <label for="seg-q">Buscar</label>
      <input
        id="seg-q"
        type="search"
        name="q"
        value="<?= red_seg_h($qFiltro) ?>"
        placeholder="Descripcion, observaciones o ticket">
    </div>
    <div class="seguimiento-filters__grid seguimiento-filters__basic">
      <div class="seguimiento-filters__field">
        <label for="seg-desde">Desde</label>
        <input id="seg-desde" type="date" name="desde" value="<?= red_seg_h($desdeFiltro) ?>">
      </div>
      <div class="seguimiento-filters__field">
        <label for="seg-hasta">Hasta</label>
        <input id="seg-hasta" type="date" name="hasta" value="<?= red_seg_h($hastaFiltro) ?>">
      </div>
      <div class="seguimiento-filters__field">
        <label for="seg-entidad">Entidad</label>
        <select id="seg-entidad" name="coop">
          <option value="">Todas</option>
          <?php foreach ($cooperativas as $entidad): ?>
            <?php $id = isset($entidad['id']) ? (string)$entidad['id'] : ''; ?>
            <option value="<?= red_seg_h($id) ?>" <?= $id === $entidadFiltro ? 'selected' : '' ?>>
              <?= red_seg_h($entidad['nombre'] ?? '') ?>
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
              <option value="<?= red_seg_h($nombre) ?>" <?= strcasecmp($nombre, $tipoFiltro) === 0 ? 'selected' : '' ?>>
                <?= red_seg_h($nombre) ?>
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
              <option value="<?= red_seg_h($nombre) ?>" <?= strcasecmp($nombre, $canalFiltro) === 0 ? 'selected' : '' ?>>
                <?= red_seg_h($nombre) ?>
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
              <option value="<?= red_seg_h($id) ?>" <?= $id === $responsableFiltro ? 'selected' : '' ?>>
                <?= red_seg_h($responsable['nombre'] ?? '') ?>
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
        <a href="/redes/seguimiento" class="btn btn-secondary">Limpiar</a>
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
        <li class="seguimiento-item" data-id="<?= red_seg_h((string)($gestion['id'] ?? '')) ?>">
          <header>
            <div>
              <strong><?= red_seg_h($gestion['tipo'] ?? '') ?></strong>
              <span class="seguimiento-item__date">
                <?= red_seg_h(isset($gestion['fecha_actividad']) ? date('d/m/Y', strtotime((string)$gestion['fecha_actividad'])) : '') ?>
              </span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
              <?php if (!empty($gestion['archivo_nombre']) && !empty($gestion['archivo_path'])): ?>
                <a
                  href="/storage/<?= red_seg_h($gestion['archivo_path']) ?>"
                  download="<?= red_seg_h($gestion['archivo_nombre']) ?>"
                  class="seguimiento-item__file-icon"
                  title="Descargar: <?= red_seg_h($gestion['archivo_nombre']) ?>"
                  onclick="event.stopPropagation();">
                  <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                </a>
              <?php endif; ?>
              <span class="seguimiento-item__chip"><?= red_seg_h($gestion['canal'] ?? '') ?></span>
            </div>
          </header>
          <p class="seguimiento-item__entity"><?= red_seg_h($gestion['cooperativa'] ?? '') ?></p>
          <p class="seguimiento-item__notes"><?= red_seg_h($gestion['descripcion'] ?? '') ?></p>
          <p class="seguimiento-item__notes">
            <?= red_seg_h($gestion['observaciones'] ?? 'Sin observaciones adicionales') ?>
          </p>
          <footer>
            <span>
              <span class="material-symbols-outlined" aria-hidden="true">person</span>
              <?= red_seg_h($gestion['responsable'] ?? 'Sin asignar') ?>
            </span>
            <?php if (!empty($gestion['ticket_id'])): ?>
              <span>
                <span class="material-symbols-outlined" aria-hidden="true">confirmation_number</span>
                Ticket #<?= red_seg_h((string)$gestion['ticket_id']) ?>
              </span>
            <?php endif; ?>
            <button
              type="button"
              class="btn btn-danger btn-small"
              data-action="seguimiento-delete"
              data-id="<?= red_seg_h((string)($gestion['id'] ?? '')) ?>"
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
        'prev_url'   => red_seg_url($prev, $filters, $perPage),
        'next_url'   => red_seg_url($next, $filters, $perPage),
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
</section>
<dialog id="redes-seguimiento-detail-modal" class="redes-seguimiento-modal">
  <div class="rsm-header">
    <h2 class="rsm-title">Detalle de Gestion</h2>
    <button type="button" class="rsm-close" data-action="rsm-close" aria-label="Cerrar">
      <span class="material-symbols-outlined">close</span>
    </button>
  </div>
  <div class="rsm-body" id="rsm-view-mode">
    <div class="rsm-grid">
      <div class="rsm-field">
        <span class="rsm-label">Entidad</span>
        <span class="rsm-value" id="rsm-view-entidad"></span>
      </div>
      <div class="rsm-field">
        <span class="rsm-label">Tipo</span>
        <span class="rsm-value" id="rsm-view-tipo"></span>
      </div>
      <div class="rsm-field">
        <span class="rsm-label">Canal</span>
        <span class="rsm-value" id="rsm-view-canal"></span>
      </div>
      <div class="rsm-field">
        <span class="rsm-label">Responsable</span>
        <span class="rsm-value" id="rsm-view-responsable"></span>
      </div>
      <div class="rsm-field">
        <span class="rsm-label">Fecha inicio</span>
        <span class="rsm-value" id="rsm-view-fecha-inicio"></span>
      </div>
      <div class="rsm-field">
        <span class="rsm-label">Fecha fin</span>
        <span class="rsm-value" id="rsm-view-fecha-fin"></span>
      </div>
      <div class="rsm-field">
        <span class="rsm-label">Ticket</span>
        <span class="rsm-value" id="rsm-view-ticket"></span>
      </div>
      <div class="rsm-field">
        <span class="rsm-label">Archivo</span>
        <span class="rsm-value" id="rsm-view-archivo"></span>
      </div>
    </div>
    <div class="rsm-field-full">
      <span class="rsm-label">Descripcion</span>
      <p class="rsm-text" id="rsm-view-descripcion"></p>
    </div>
    <div class="rsm-field-full">
      <span class="rsm-label">Observaciones</span>
      <p class="rsm-text" id="rsm-view-observaciones"></p>
    </div>
  </div>
  <div class="rsm-body" id="rsm-edit-mode" style="display:none;">
    <form id="rsm-edit-form" method="post" action="" enctype="multipart/form-data">
      <input type="hidden" name="redirect_to" value="">
      <div class="rsm-form-grid">
        <div class="rsm-form-field">
          <label for="rsm-edit-cooperativa">Entidad <span class="rsm-required">*</span></label>
          <select id="rsm-edit-cooperativa" name="id_cooperativa" required class="rsm-select">
            <option value="">Selecciona</option>
            <?php foreach ($cooperativas as $entidad): ?>
              <option value="<?= red_seg_h((string)($entidad['id'] ?? '')) ?>">
                <?= red_seg_h($entidad['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="rsm-form-field">
          <label for="rsm-edit-tipo">Tipo <span class="rsm-required">*</span></label>
          <select id="rsm-edit-tipo" name="tipo" required class="rsm-select">
            <option value="">Selecciona</option>
            <?php foreach ($tipos as $tipo): ?>
              <option value="<?= red_seg_h((string)$tipo) ?>"><?= red_seg_h((string)$tipo) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="rsm-form-field">
          <label for="rsm-edit-canal">Canal</label>
          <select id="rsm-edit-canal" name="canal" class="rsm-select">
            <option value="">Selecciona</option>
            <?php foreach ($canales as $canal): ?>
              <option value="<?= red_seg_h((string)$canal) ?>"><?= red_seg_h((string)$canal) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="rsm-form-field">
          <label for="rsm-edit-responsable">Responsable</label>
          <select id="rsm-edit-responsable" name="responsable_id" class="rsm-select">
            <option value="">Sin asignar</option>
            <?php foreach ($responsables as $resp): ?>
              <option value="<?= red_seg_h((string)($resp['id'] ?? '')) ?>">
                <?= red_seg_h($resp['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="rsm-form-field">
          <label for="rsm-edit-fecha-inicio">Fecha inicio <span class="rsm-required">*</span></label>
          <input id="rsm-edit-fecha-inicio" type="date" name="fecha_inicio" required class="rsm-input">
        </div>
        <div class="rsm-form-field">
          <label for="rsm-edit-fecha-fin">Fecha fin</label>
          <input id="rsm-edit-fecha-fin" type="date" name="fecha_fin" class="rsm-input">
        </div>
        <div class="rsm-form-field">
          <label for="rsm-edit-ticket">Ticket ID</label>
          <input id="rsm-edit-ticket" type="number" name="ticket_id" class="rsm-input">
        </div>
        <div class="rsm-form-field">
          <label for="rsm-edit-archivo">Adjunto</label>
          <input id="rsm-edit-archivo" type="file" name="adjunto" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png" class="rsm-input">
          <small class="rsm-hint">Max 8 MB</small>
        </div>
      </div>
      <div class="rsm-form-field-full">
        <label for="rsm-edit-descripcion">Descripcion <span class="rsm-required">*</span></label>
        <textarea id="rsm-edit-descripcion" name="descripcion" rows="4" required maxlength="500" class="rsm-textarea"></textarea>
      </div>
      <div class="rsm-form-field-full">
        <label for="rsm-edit-observaciones">Observaciones</label>
        <textarea id="rsm-edit-observaciones" name="observaciones" rows="3" maxlength="500" class="rsm-textarea"></textarea>
      </div>
    </form>
  </div>
  <div class="rsm-footer">
    <div class="rsm-footer-left">
      <button type="button" id="rsm-btn-edit" class="rsm-btn rsm-btn-primary">
        <span class="material-symbols-outlined">edit</span>
        Editar
      </button>
      <button type="button" id="rsm-btn-delete" class="rsm-btn rsm-btn-danger">
        <span class="material-symbols-outlined">delete</span>
        Eliminar
      </button>
    </div>
    <div class="rsm-footer-right">
      <button type="button" id="rsm-btn-cancel" class="rsm-btn rsm-btn-secondary" style="display:none;">Cancelar</button>
      <button type="submit" form="rsm-edit-form" id="rsm-btn-save" class="rsm-btn rsm-btn-success" style="display:none;">
        <span class="material-symbols-outlined">save</span>
        Guardar
      </button>
    </div>
  </div>
</dialog>