<?php
declare(strict_types=1);
use App\Services\Shared\Pagination;
if (!function_exists('rrhh_pag_h')) {
    function rrhh_pag_h($value): string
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
function rrhh_pag_val($formData, $key, $default = '') {
    return isset($formData[$key]) ? htmlspecialchars((string)$formData[$key], ENT_QUOTES, 'UTF-8') : $default;
}
?>
<section class="ent-container ent-list">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 class="ent-title">Historial de Pagos</h1>
      <p class="ent-toolbar__caption"><?= rrhh_pag_h((string)$total) ?> registros</p>
    </div>
    <div class="ent-toolbar__actions">
      <button class="btn btn-primary" type="button" data-action="open-pago-modal">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nueva transacción
      </button>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= rrhh_pag_h($toast['variant'] ?? 'info') ?>" role="status">
      <?= rrhh_pag_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <div class="empleados-layout">
    <aside class="empleados-panel empleados-panel--filters">
      <form class="empleados-filters" method="get" action="/rrhh/pagos">
        <div class="empleados-filters__search-row">
          <div class="empleados-filters__field">
            <label for="pagos-search">Buscar</label>
            <input id="pagos-search" type="search" name="q" value="<?= rrhh_pag_h((string)($filters['q'] ?? '')) ?>" placeholder="Empleado, tipo o período" autocomplete="off">
          </div>
        </div>
        <div class="empleados-filters__actions">
          <button type="submit" class="btn btn-primary">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            Buscar
          </button>
          <a class="btn btn-outline" href="/rrhh/pagos">
            <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            Limpiar
          </a>
        </div>
        <div class="empleados-filters__divider"></div>
        <div class="empleados-filters__field">
          <label for="pagos-empleado">Empleado</label>
          <select id="pagos-empleado" name="empleado_id">
            <?php $empleadoFiltro = isset($filters['empleado_id']) ? (int)$filters['empleado_id'] : 0; ?>
            <option value="">Todos</option>
            <?php foreach ($empleados as $emp): ?>
              <option value="<?= rrhh_pag_h((string)($emp['id'] ?? '')) ?>" <?= $empleadoFiltro === (int)($emp['id'] ?? 0) ? 'selected' : '' ?>>
                <?= rrhh_pag_h($emp['nombre_completo'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="empleados-filters__field">
          <label for="pagos-tipo">Tipo de Transacción</label>
          <select id="pagos-tipo" name="tipo">
            <?php $tipoFiltro = (string)($filters['tipo'] ?? ''); ?>
            <option value="">Todos</option>
            <option value="pago" <?= $tipoFiltro === 'pago' ? 'selected' : '' ?>>Pago</option>
            <option value="descuento" <?= $tipoFiltro === 'descuento' ? 'selected' : '' ?>>Descuento</option>
            <option value="anticipo" <?= $tipoFiltro === 'anticipo' ? 'selected' : '' ?>>Anticipo</option>
            <option value="bono" <?= $tipoFiltro === 'bono' ? 'selected' : '' ?>>Bono</option>
            <option value="comisión" <?= $tipoFiltro === 'comisión' ? 'selected' : '' ?>>Comisión</option>
            <option value="horas_extras" <?= $tipoFiltro === 'horas_extras' ? 'selected' : '' ?>>Horas Extras</option>
          </select>
        </div>
        <div class="empleados-filters__field">
          <label for="pagos-periodo">Período</label>
          <input id="pagos-periodo" type="text" name="periodo" value="<?= rrhh_pag_h((string)($filters['periodo'] ?? '')) ?>" placeholder="Ej: Enero 2025">
        </div>
        <div class="empleados-filters__field">
          <label for="pagos-fecha-desde">Fecha desde</label>
          <input id="pagos-fecha-desde" type="date" name="fecha_desde" value="<?= rrhh_pag_h((string)($filters['fecha_desde'] ?? '')) ?>">
        </div>
      </form>
    </aside>
    <section class="empleados-panel" style="padding: 1.5rem;">
      <?php if (!$items): ?>
        <div class="seguimiento-empty">
          <span class="material-symbols-outlined" aria-hidden="true">payments</span>
          <p>No hay transacciones registradas con los filtros aplicados.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="ent-table">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Empleado</th>
            <th>Tipo</th>
            <th>Período</th>
            <th>Monto</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= rrhh_pag_h($item['fecha_transaccion'] ?? '') ?></td>
              <td><?= rrhh_pag_h($item['empleado_nombre'] ?? '') ?></td>
              <td><span class="badge"><?= rrhh_pag_h($item['tipo_transaccion'] ?? '') ?></span></td>
              <td><?= rrhh_pag_h($item['periodo'] ?? '') ?></td>
              <td><strong>$<?= rrhh_pag_h($item['monto'] ?? '0.00') ?></strong></td>
              <td>
                <button type="button" class="btn btn-outline btn-small" data-action="edit-pago" data-id="<?= rrhh_pag_h((string)($item['id'] ?? '')) ?>">
                  <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                </button>
                <?php if (!empty($item['comprobante_archivo'])): ?>
                  <a href="/rrhh/pagos/<?= rrhh_pag_h((string)($item['id'] ?? '')) ?>/comprobante" class="btn btn-outline btn-small" target="_blank" title="Descargar comprobante">
                    <span class="material-symbols-outlined" aria-hidden="true">download</span>
                  </a>
                <?php endif; ?>
                <form method="post" action="/rrhh/pagos/eliminar" onsubmit="return confirm('¿Eliminar este registro?');" style="display: inline;">
                  <input type="hidden" name="id" value="<?= rrhh_pag_h((string)($item['id'] ?? '')) ?>">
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
  function rrhh_pag_url(int $page, array $filters, int $perPage): string
  {
      $query = array_merge($filters, [
          'page'    => $page,
          'perPage' => $perPage,
      ]);
      $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
      return '/rrhh/pagos' . ($queryString !== '' ? '?' . $queryString : '');
  }
  ent_render_pagination([
    'page'       => $page,
    'pages'      => $pages,
    'prev_url'   => rrhh_pag_url($prev, $filters, $perPage),
    'next_url'   => rrhh_pag_url($next, $filters, $perPage),
    'aria_label' => 'Paginación de historial de pagos',
    'class'      => 'pagination',
    'prev_label' => 'Anterior',
    'next_label' => 'Siguiente',
    'info_label' => 'Página ' . (int)$page . ' de ' . (int)$pages,
    'rel_prev'   => 'prev',
    'rel_next'   => 'next',
  ]);
  ?>
  <div class="pagos-modal" data-pago-modal hidden aria-modal="true" role="dialog">
    <div class="pagos-modal__content">
      <div class="pagos-modal__header">
        <h2>Nueva Transacción</h2>
        <button type="button" data-action="close-pago-modal" aria-label="Cerrar">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
      <form method="post" action="/rrhh/pagos" enctype="multipart/form-data" id="form-pago">
        <div class="pagos-modal__form-grid">
          <label>Empleado
            <select name="empleado_id" required>
              <option value="">Selecciona</option>
              <?php foreach ($empleados as $emp): ?>
                <option value="<?= rrhh_pag_h((string)($emp['id'] ?? '')) ?>" <?= rrhh_pag_val($formData, 'empleado_id') == ($emp['id'] ?? '') ? 'selected' : '' ?>><?= rrhh_pag_h($emp['nombre_completo'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Tipo de Transacción
            <select name="tipo_transaccion" required>
              <option value="">Selecciona</option>
              <option value="pago" <?= rrhh_pag_val($formData, 'tipo_transaccion') === 'pago' ? 'selected' : '' ?>>Pago</option>
              <option value="descuento" <?= rrhh_pag_val($formData, 'tipo_transaccion') === 'descuento' ? 'selected' : '' ?>>Descuento</option>
              <option value="anticipo" <?= rrhh_pag_val($formData, 'tipo_transaccion') === 'anticipo' ? 'selected' : '' ?>>Anticipo</option>
              <option value="bono" <?= rrhh_pag_val($formData, 'tipo_transaccion') === 'bono' ? 'selected' : '' ?>>Bono</option>
              <option value="comisión" <?= rrhh_pag_val($formData, 'tipo_transaccion') === 'comisión' ? 'selected' : '' ?>>Comisión</option>
              <option value="horas_extras" <?= rrhh_pag_val($formData, 'tipo_transaccion') === 'horas_extras' ? 'selected' : '' ?>>Horas Extras</option>
            </select>
          </label>
          <label>Monto
            <input type="number" name="monto" value="<?= rrhh_pag_val($formData, 'monto') ?>" step="0.01" min="0" required>
          </label>
          <label>Período (ej: Enero 2025)
            <input type="text" name="periodo" value="<?= rrhh_pag_val($formData, 'periodo') ?>" required>
          </label>
          <label>Fecha de Transacción
            <input type="date" name="fecha_transaccion" value="<?= rrhh_pag_val($formData, 'fecha_transaccion') ?>" required>
          </label>
          <label>Método de Pago
            <input type="text" name="metodo_pago" value="<?= rrhh_pag_val($formData, 'metodo_pago') ?>" placeholder="Transferencia, efectivo, etc.">
          </label>
          <label>Descripción
            <textarea name="descripcion" rows="2"><?= rrhh_pag_val($formData, 'descripcion') ?></textarea>
          </label>
          <label>Comprobante (archivo)
            <input type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png">
          </label>
        </div>
        <div class="pagos-modal__actions">
          <button type="button" class="btn btn-outline" data-action="close-pago-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
      </form>
    </div>
  </div>
  <div class="pagos-modal" id="modal-editar-pago" hidden aria-modal="true" role="dialog">
    <div class="pagos-modal__content">
      <div class="pagos-modal__header">
        <h2>Editar Transacción</h2>
        <button type="button" data-action="close-edit-pago-modal" aria-label="Cerrar">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
      <form method="post" action="/rrhh/pagos" enctype="multipart/form-data" id="form-editar-pago">
        <input type="hidden" name="id" id="edit-pago-id">
        <div class="pagos-modal__form-grid">
          <label>Empleado
            <select name="empleado_id" id="edit-pago-empleado" required>
              <option value="">Selecciona</option>
              <?php foreach ($empleados as $emp): ?>
                <option value="<?= rrhh_pag_h((string)($emp['id'] ?? '')) ?>"><?= rrhh_pag_h($emp['nombre_completo'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Tipo de Transacción
            <select name="tipo_transaccion" id="edit-pago-tipo" required>
              <option value="">Selecciona</option>
              <option value="pago">Pago</option>
              <option value="descuento">Descuento</option>
              <option value="anticipo">Anticipo</option>
              <option value="bono">Bono</option>
              <option value="comisión">Comisión</option>
              <option value="horas_extras">Horas Extras</option>
            </select>
          </label>
          <label>Monto
            <input type="number" name="monto" id="edit-pago-monto" step="0.01" min="0" required>
          </label>
          <label>Período (ej: Enero 2025)
            <input type="text" name="periodo" id="edit-pago-periodo" required>
          </label>
          <label>Fecha de Transacción
            <input type="date" name="fecha_transaccion" id="edit-pago-fecha" required>
          </label>
          <label>Método de Pago
            <input type="text" name="metodo_pago" id="edit-pago-metodo" placeholder="Transferencia, efectivo, etc.">
          </label>
          <label>Descripción
            <textarea name="descripcion" id="edit-pago-descripcion" rows="2"></textarea>
          </label>
          <label>Comprobante (archivo)
            <input type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png">
          </label>
        </div>
        <div class="pagos-modal__actions">
          <button type="button" class="btn btn-outline" data-action="close-edit-pago-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        </div>
      </form>
    </div>
  </div>
</section>
<script src="/js/rrhh-pagos.js" defer></script>
<script>
<?php if (!empty($formData)): ?>
document.addEventListener('DOMContentLoaded', function() {
  var modal = document.querySelector('[data-pago-modal]');
  if (modal) {
    modal.removeAttribute('hidden');
  }
});
<?php endif; ?>
</script>