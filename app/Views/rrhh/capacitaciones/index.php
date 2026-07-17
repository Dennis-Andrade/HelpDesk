<?php
declare(strict_types=1);
use App\Services\Shared\Pagination;
if (!function_exists('rrhh_cap_h')) {
    function rrhh_cap_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items = isset($items) && is_array($items) ? $items : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$empleados = isset($empleados) && is_array($empleados) ? $empleados : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$page = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 10;
$total = isset($total) ? (int)$total : 0;
$pagination = Pagination::fromRequest(['page' => $page, 'perPage' => $perPage], 1, max(1, $perPage), $total);
$pages = $pagination->pages();
$formData = isset($formData) && is_array($formData) ? $formData : [];
function rrhh_cap_val($formData, $key, $default = '') {
    return isset($formData[$key]) ? htmlspecialchars((string)$formData[$key], ENT_QUOTES, 'UTF-8') : $default;
}
?>
<section class="ent-container ent-list">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 class="ent-title">Capacitaciones</h1>
      <p class="ent-toolbar__caption"><?= rrhh_cap_h((string)$total) ?> registros</p>
    </div>
    <div class="ent-toolbar__actions">
      <button class="btn btn-primary" type="button" data-action="open-capacitacion-modal">
        <span class="material-symbols-outlined" aria-hidden="true">school</span>
        Nueva capacitación
      </button>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= rrhh_cap_h($toast['variant'] ?? 'info') ?>" role="status">
      <?= rrhh_cap_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <div class="empleados-layout">
    <aside class="empleados-panel empleados-panel--filters">
      <form class="empleados-filters" method="get" action="/rrhh/capacitaciones">
        <div class="empleados-filters__search-row">
          <div class="empleados-filters__field">
            <label for="capacitaciones-search">Buscar</label>
            <input id="capacitaciones-search" type="search" name="q" value="<?= rrhh_cap_h((string)($filters['q'] ?? '')) ?>" placeholder="Empleado, asunto o institución" autocomplete="off">
          </div>
        </div>
        <div class="empleados-filters__actions">
          <button type="submit" class="btn btn-primary">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            Buscar
          </button>
          <a class="btn btn-outline" href="/rrhh/capacitaciones">
            <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            Limpiar
          </a>
        </div>
        <div class="empleados-filters__divider"></div>
        <div class="empleados-filters__field">
          <label for="capacitaciones-empleado">Empleado</label>
          <select id="capacitaciones-empleado" name="empleado_id">
            <?php $empleadoFiltro = isset($filters['empleado_id']) ? (int)$filters['empleado_id'] : 0; ?>
            <option value="">Todos</option>
            <?php foreach ($empleados as $emp): ?>
              <option value="<?= rrhh_cap_h((string)($emp['id'] ?? '')) ?>" <?= $empleadoFiltro === (int)($emp['id'] ?? 0) ? 'selected' : '' ?>>
                <?= rrhh_cap_h($emp['nombre_completo'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="empleados-filters__field">
          <label for="capacitaciones-certificado">Certificado</label>
          <select id="capacitaciones-certificado" name="certificado">
            <?php $certificadoFiltro = (string)($filters['certificado'] ?? ''); ?>
            <option value="">Todos</option>
            <option value="si" <?= $certificadoFiltro === 'si' ? 'selected' : '' ?>>Obtenido</option>
            <option value="no" <?= $certificadoFiltro === 'no' ? 'selected' : '' ?>>No obtenido</option>
          </select>
        </div>
        <div class="empleados-filters__field">
          <label for="capacitaciones-institucion">Institución</label>
          <input id="capacitaciones-institucion" type="text" name="institucion" value="<?= rrhh_cap_h((string)($filters['institucion'] ?? '')) ?>" placeholder="Nombre de la institución">
        </div>
        <div class="empleados-filters__field">
          <label for="capacitaciones-fecha-desde">Fecha desde</label>
          <input id="capacitaciones-fecha-desde" type="date" name="fecha_desde" value="<?= rrhh_cap_h((string)($filters['fecha_desde'] ?? '')) ?>">
        </div>
      </form>
    </aside>
    <section class="empleados-panel" style="padding: 1.5rem;">
      <?php if (!$items): ?>
        <div class="seguimiento-empty">
          <span class="material-symbols-outlined" aria-hidden="true">school</span>
          <p>No hay capacitaciones registradas con los filtros aplicados.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="ent-table">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Empleado</th>
            <th>Asunto</th>
            <th>Institución</th>
            <th>Certificado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= rrhh_cap_h($item['fecha_registro'] ?? '') ?></td>
              <td><?= rrhh_cap_h($item['empleado_nombre'] ?? '') ?></td>
              <td><strong><?= rrhh_cap_h($item['asunto'] ?? '') ?></strong></td>
              <td><?= rrhh_cap_h($item['institucion'] ?? '') ?></td>
              <td>
                <span class="badge <?= !empty($item['certificado_obtenido']) ? 'badge--success' : 'badge--secondary' ?>">
                  <?= !empty($item['certificado_obtenido']) ? 'Sí' : 'No' ?>
                </span>
              </td>
              <td>
                <button type="button" class="btn btn-outline btn-small" data-action="edit-capacitacion" data-id="<?= rrhh_cap_h((string)($item['id'] ?? '')) ?>">
                  <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                </button>
                <?php if (!empty($item['certificado_obtenido']) && !empty($item['documento_archivo'])): ?>
                  <a href="/rrhh/capacitaciones/<?= rrhh_cap_h((string)($item['id'] ?? '')) ?>/certificado" class="btn btn-outline btn-small" target="_blank" title="Descargar certificado">
                    <span class="material-symbols-outlined" aria-hidden="true">download</span>
                  </a>
                <?php endif; ?>
                <form method="post" action="/rrhh/capacitaciones/eliminar" onsubmit="return confirm('¿Eliminar esta capacitación?');" style="display: inline;">
                  <input type="hidden" name="id" value="<?= rrhh_cap_h((string)($item['id'] ?? '')) ?>">
                  <button type="submit" class="btn btn-ghost btn-small">
                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
      <?php endif; ?>
    </section>
  </div>
  <?php
  $prev = max(1, $page - 1);
  $next = min($pages, $page + 1);
  function rrhh_cap_url(int $page, array $filters, int $perPage): string
  {
      $query = array_merge($filters, [
          'page'    => $page,
          'perPage' => $perPage,
      ]);
      $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
      return '/rrhh/capacitaciones' . ($queryString !== '' ? '?' . $queryString : '');
  }
  ent_render_pagination([
    'page'       => $page,
    'pages'      => $pages,
    'prev_url'   => rrhh_cap_url($prev, $filters, $perPage),
    'next_url'   => rrhh_cap_url($next, $filters, $perPage),
    'aria_label' => 'Paginación de capacitaciones',
    'class'      => 'pagination',
    'prev_label' => 'Anterior',
    'next_label' => 'Siguiente',
    'info_label' => 'Página ' . (int)$page . ' de ' . (int)$pages,
    'rel_prev'   => 'prev',
    'rel_next'   => 'next',
  ]);
  ?>
  <div class="capacitaciones-modal" data-capacitacion-modal hidden aria-modal="true" role="dialog">
    <div class="capacitaciones-modal__content">
      <div class="capacitaciones-modal__header">
        <h2>Nueva Capacitación</h2>
        <button type="button" data-action="close-capacitacion-modal" aria-label="Cerrar">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
      <form method="post" action="/rrhh/capacitaciones" enctype="multipart/form-data">
        <div class="capacitaciones-modal__form-grid">
          <label>Empleado
            <select name="empleado_id" required>
              <option value="">Selecciona</option>
              <?php foreach ($empleados as $emp): ?>
                <option value="<?= rrhh_cap_h((string)($emp['id'] ?? '')) ?>" <?= rrhh_cap_val($formData, 'empleado_id') == ($emp['id'] ?? '') ? 'selected' : '' ?>><?= rrhh_cap_h($emp['nombre_completo'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Fecha de Registro
            <input type="date" name="fecha_registro" value="<?= rrhh_cap_val($formData, 'fecha_registro') ?>" required>
          </label>
          <label>Asunto de la Capacitación
            <input type="text" name="asunto" value="<?= rrhh_cap_val($formData, 'asunto') ?>" required>
          </label>
          <label>Institución
            <input type="text" name="institucion" value="<?= rrhh_cap_val($formData, 'institucion') ?>">
          </label>
          <label>Duración (horas)
            <input type="number" name="duracion_horas" value="<?= rrhh_cap_val($formData, 'duracion_horas') ?>" min="0">
          </label>
          <label>Descripción
            <textarea name="descripcion" rows="3"><?= rrhh_cap_val($formData, 'descripcion') ?></textarea>
          </label>
        </div>
        <div class="capacitacion-checkbox-container">
          <label class="capacitacion-checkbox">
            <input type="checkbox" name="certificado_obtenido" value="1" id="certificado-checkbox" <?= rrhh_cap_val($formData, 'certificado_obtenido') === '1' ? 'checked' : '' ?>>
            <span class="capacitacion-checkbox-box"></span>
          </label>
          <label for="certificado-checkbox" class="capacitacion-checkbox-label">Certificado obtenido</label>
        </div>
        <div class="capacitacion-archivo-container <?= rrhh_cap_val($formData, 'certificado_obtenido') === '1' ? 'visible' : '' ?>" id="certificado-archivo-container">
          <div class="capacitaciones-modal__form-grid">
            <label>Documento de Certificado
              <input type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png">
            </label>
          </div>
        </div>
        <div class="capacitaciones-modal__form-grid" style="margin-top: 1rem;">
          <div></div>
        </div>
        <div class="capacitaciones-modal__actions">
          <button type="button" class="btn btn-outline" data-action="close-capacitacion-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
      </form>
    </div>
  </div>
  <div class="capacitaciones-modal" id="modal-editar-capacitacion" hidden aria-modal="true" role="dialog">
    <div class="capacitaciones-modal__content">
      <div class="capacitaciones-modal__header">
        <h2>Editar Capacitación</h2>
        <button type="button" data-action="close-edit-capacitacion-modal" aria-label="Cerrar">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
      <form method="post" action="/rrhh/capacitaciones" enctype="multipart/form-data" id="form-editar-capacitacion">
        <input type="hidden" name="id" id="edit-cap-id">
        <div class="capacitaciones-modal__form-grid">
          <label>Empleado
            <select name="empleado_id" id="edit-cap-empleado" required>
              <option value="">Selecciona</option>
              <?php foreach ($empleados as $emp): ?>
                <option value="<?= rrhh_cap_h((string)($emp['id'] ?? '')) ?>"><?= rrhh_cap_h($emp['nombre_completo'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Fecha de Registro
            <input type="date" name="fecha_registro" id="edit-cap-fecha" required>
          </label>
          <label>Asunto de la Capacitación
            <input type="text" name="asunto" id="edit-cap-asunto" required>
          </label>
          <label>Institución
            <input type="text" name="institucion" id="edit-cap-institucion">
          </label>
          <label>Duración (horas)
            <input type="number" name="duracion_horas" id="edit-cap-duracion" min="0">
          </label>
          <label>Descripción
            <textarea name="descripcion" id="edit-cap-descripcion" rows="3"></textarea>
          </label>
        </div>
        <div class="capacitacion-checkbox-container">
          <label class="capacitacion-checkbox">
            <input type="checkbox" name="certificado_obtenido" value="1" id="edit-certificado-checkbox">
            <span class="capacitacion-checkbox-box"></span>
          </label>
          <label for="edit-certificado-checkbox" class="capacitacion-checkbox-label">Certificado obtenido</label>
        </div>
        <div class="capacitacion-archivo-container" id="edit-certificado-archivo-container">
          <div class="capacitaciones-modal__form-grid">
            <label>Documento de Certificado
              <input type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png">
            </label>
          </div>
        </div>
        <div class="capacitaciones-modal__actions">
          <button type="button" class="btn btn-outline" data-action="close-edit-capacitacion-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        </div>
      </form>
    </div>
  </div>
</section>
<script src="/js/rrhh-capacitaciones.js" defer></script>
<script>
<?php if (!empty($formData)): ?>
document.addEventListener('DOMContentLoaded', function() {
  var modal = document.querySelector('[data-capacitacion-modal]');
  if (modal) {
    modal.removeAttribute('hidden');
  }
});
<?php endif; ?>
</script>