<?php
declare(strict_types=1);
use App\Services\Shared\Pagination;
if (!function_exists('rrhh_emp_h')) {
    function rrhh_emp_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items = isset($items) && is_array($items) ? $items : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$departamentos = isset($departamentos) && is_array($departamentos) ? $departamentos : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$page = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 15;
$total = isset($total) ? (int)$total : 0;
$pagination = Pagination::fromRequest(['page' => $page, 'perPage' => $perPage], 1, max(1, $perPage), $total);
$pages = $pagination->pages();
$prev = max(1, $pagination->page - 1);
$next = min($pages, $pagination->page + 1);
function rrhh_emp_url(int $page, array $filters, int $perPage): string
{
    $query = array_merge($filters, ['page' => $page, 'perPage' => $perPage]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/rrhh/empleados' . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<section class="ent-container ent-list" aria-labelledby="empleados-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="empleados-title" class="ent-title">Empleados</h1>
      <p class="ent-toolbar__caption">
        <?= rrhh_emp_h((string)$total) ?> registros · Página <?= rrhh_emp_h((string)$pagination->page) ?> de <?= rrhh_emp_h((string)max(1, $pages)) ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a href="/rrhh/empleados/crear" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
        Nuevo empleado
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= rrhh_emp_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= rrhh_emp_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <div class="empleados-layout">
    <aside class="empleados-panel empleados-panel--filters">
      <form class="empleados-filters" method="get" action="/rrhh/empleados">
        <div class="empleados-filters__search-row">
          <div class="empleados-filters__field">
            <label for="empleados-search">Buscar</label>
            <input id="empleados-search" type="search" name="q" value="<?= rrhh_emp_h((string)($filters['q'] ?? '')) ?>" placeholder="Nombre, identificación o cargo" autocomplete="off">
          </div>
        </div>
        <div class="empleados-filters__actions">
          <button type="submit" class="btn btn-primary">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            Buscar
          </button>
          <a class="btn btn-outline" href="/rrhh/empleados">
            <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            Limpiar
          </a>
        </div>
        <div class="empleados-filters__divider"></div>
        <div class="empleados-filters__field">
          <label for="empleados-tipo">Tipo</label>
          <select id="empleados-tipo" name="tipo">
            <?php $tipoFiltro = (string)($filters['tipo'] ?? ''); ?>
            <option value="">Todos</option>
            <option value="interno" <?= $tipoFiltro === 'interno' ? 'selected' : '' ?>>Interno</option>
            <option value="outsourcing" <?= $tipoFiltro === 'outsourcing' ? 'selected' : '' ?>>Outsourcing</option>
          </select>
        </div>
        <div class="empleados-filters__field">
          <label for="empleados-estado">Estado</label>
          <select id="empleados-estado" name="estado">
            <?php $estadoFiltro = (string)($filters['estado'] ?? ''); ?>
            <option value="">Todos</option>
            <option value="activos" <?= $estadoFiltro === 'activos' ? 'selected' : '' ?>>Activos</option>
            <option value="inactivos" <?= $estadoFiltro === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
          </select>
        </div>
        <div class="empleados-filters__field">
          <label for="empleados-departamento">Departamento</label>
          <select id="empleados-departamento" name="departamento_id">
            <?php $departamentoFiltro = isset($filters['departamento_id']) ? (int)$filters['departamento_id'] : 0; ?>
            <option value="">Todos</option>
            <?php foreach ($departamentos as $dept): ?>
              <option value="<?= rrhh_emp_h((string)($dept['id'] ?? '')) ?>" <?= $departamentoFiltro === (int)($dept['id'] ?? 0) ? 'selected' : '' ?>>
                <?= rrhh_emp_h($dept['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="empleados-filters__field">
          <label for="empleados-cargo">Cargo</label>
          <input id="empleados-cargo" type="text" name="cargo" value="<?= rrhh_emp_h((string)($filters['cargo'] ?? '')) ?>" placeholder="Ej: Gerente">
        </div>
      </form>
    </aside>
    <section class="empleados-panel"  style="padding: 1.5rem;"  >
      <?php if (!$items): ?>
        <div class="seguimiento-empty">
          <span class="material-symbols-outlined" aria-hidden="true">badge</span>
          <p>No hay empleados registrados con los filtros aplicados.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="ent-table">
            <thead>
              <tr>
                <th>Identificación</th>
                <th>Nombre Completo</th>
                <th>Cargo</th>
                <th>Tipo</th>
                <th>Departamento</th>
                <th>Estado</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $emp): ?>
                <tr>
                  <td><?= rrhh_emp_h($emp['identificacion'] ?? '') ?></td>
                  <td><strong><?= rrhh_emp_h($emp['nombre_completo'] ?? '') ?></strong></td>
                  <td><?= rrhh_emp_h($emp['cargo'] ?? '') ?></td>
                  <td><span class="badge"><?= rrhh_emp_h($emp['tipo_empleado'] ?? '') ?></span></td>
                  <td><?= rrhh_emp_h($emp['departamento_nombre'] ?? 'Sin asignar') ?></td>
                  <td>
                    <span class="badge <?= !empty($emp['activo']) ? 'badge--success' : 'badge--secondary' ?>">
                      <?= !empty($emp['activo']) ? 'Activo' : 'Inactivo' ?>
                    </span>
                  </td>
                  <td>
                    <button type="button" class="btn btn-outline btn-small" data-action="edit-empleado" data-id="<?= rrhh_emp_h((string)($emp['id'] ?? '')) ?>">
                      <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                    </button>
                    <?php if (!empty($emp['contrato_archivo'])): ?>
                      <a href="/rrhh/empleados/<?= rrhh_emp_h((string)($emp['id'] ?? '')) ?>/contrato" class="btn btn-outline btn-small" target="_blank" title="Descargar contrato">
                        <span class="material-symbols-outlined" aria-hidden="true">download</span>
                      </a>
                    <?php endif; ?>
                    <form method="post" action="/rrhh/empleados/eliminar" onsubmit="return confirm('¿Está seguro de desactivar este empleado?');" style="display: inline;">
                      <input type="hidden" name="id" value="<?= rrhh_emp_h((string)($emp['id'] ?? '')) ?>">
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
        <?php if ($pages > 1): ?>
          <nav class="ent-pagination" aria-label="Paginación de empleados">
            <a href="<?= rrhh_emp_h(rrhh_emp_url($prev, $filters, $perPage)) ?>" class="ent-pagination__link" aria-label="Página anterior">‹</a>
            <span class="ent-pagination__current"><?= rrhh_emp_h((string)$pagination->page) ?> / <?= rrhh_emp_h((string)$pages) ?></span>
            <a href="<?= rrhh_emp_h(rrhh_emp_url($next, $filters, $perPage)) ?>" class="ent-pagination__link" aria-label="Página siguiente">›</a>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
  <div class="empleados-modal" id="modal-editar-empleado" hidden aria-modal="true" role="dialog">
    <div class="empleados-modal__content">
      <div class="empleados-modal__header">
        <h2>Editar Empleado</h2>
        <button type="button" data-action="close-edit-modal" aria-label="Cerrar">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
      <form method="post" action="/rrhh/empleados" enctype="multipart/form-data" id="form-editar-empleado">
        <input type="hidden" name="id" id="edit-id">
        <div class="empleados-modal__section">
          <h3>Información Personal</h3>
          <div class="empleados-modal__form-grid">
            <label>Tipo de Empleado
              <select name="tipo_empleado" id="edit-tipo-empleado" required>
                <option value="">Selecciona</option>
                <option value="interno">Interno</option>
                <option value="outsourcing">Outsourcing</option>
              </select>
            </label>
            <label>Nombre Completo
              <input type="text" name="nombre_completo" id="edit-nombre-completo" required>
            </label>
            <label>Identificación
              <input type="text" name="identificacion" id="edit-identificacion" pattern="[0-9]{10,13}" title="Ingresa entre 10 y 13 dígitos numéricos" required>
            </label>
            <label>Nacionalidad
              <input type="text" name="nacionalidad" id="edit-nacionalidad" required>
            </label>
            <label>Fecha de Nacimiento
              <input type="date" name="fecha_nacimiento" id="edit-fecha-nacimiento" required>
            </label>
            <label>Celular
              <input type="tel" name="celular" id="edit-celular" pattern="[0-9]{10}" title="Ingresa 10 dígitos numéricos">
            </label>
            <label>Correo Personal
              <input type="email" name="correo_personal" id="edit-correo-personal">
            </label>
            <label style="grid-column: span 2;">Dirección
              <textarea name="direccion" id="edit-direccion" rows="2"></textarea>
            </label>
          </div>
        </div>
        <div class="empleados-modal__section">
          <h3>Información Laboral</h3>
          <div class="empleados-modal__form-grid">
            <label>Cargo
              <input type="text" name="cargo" id="edit-cargo" required>
            </label>
            <label>Departamento
              <select name="departamento_id" id="edit-departamento">
                <option value="">Sin asignar</option>
                <?php foreach ($departamentos as $dept): ?>
                  <option value="<?= rrhh_emp_h((string)($dept['id'] ?? '')) ?>"><?= rrhh_emp_h($dept['nombre'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Correo Empresarial
              <input type="email" name="correo_empresarial" id="edit-correo-empresarial">
            </label>
            <label>Teléfono Empresa
              <input type="tel" name="telefono_empresa" id="edit-telefono-empresa" pattern="[0-9]{10}" title="Ingresa 10 dígitos numéricos">
            </label>
            <label>Fecha de Inicio
              <input type="date" name="fecha_inicio" id="edit-fecha-inicio" required>
            </label>
            <label>Fecha de Finalización
              <input type="date" name="fecha_fin" id="edit-fecha-fin">
            </label>
            <label>Salario Base
              <input type="number" name="salario_base" id="edit-salario-base" step="0.01" min="0" required placeholder="0.00">
            </label>
            <label>
              <input type="checkbox" name="activo" id="edit-activo" value="1">
              Empleado activo
            </label>
          </div>
        </div>
        <div class="empleados-modal__section">
          <h3>Información IESS</h3>
          <div class="empleados-modal__form-grid">
            <div class="empleados-switch-container">
              <label class="empleados-switch-label">Afiliado al IESS</label>
              <div class="empleados-switch-wrapper">
                <label class="empleados-switch">
                  <input type="checkbox" name="afiliado_iess" value="1" id="edit-afiliado-iess">
                  <span class="empleados-switch-slider"></span>
                </label>
              </div>
            </div>
            <label>Fecha Afiliación IESS
              <input type="date" name="fecha_afiliacion_iess" id="edit-fecha-afiliacion-iess">
            </label>
            <label>Fecha Desvinculación IESS
              <input type="date" name="fecha_desvinculacion_iess" id="edit-fecha-desvinculacion-iess">
            </label>
          </div>
        </div>
        <div class="empleados-modal__actions">
          <button type="button" class="btn btn-outline" data-action="close-edit-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        </div>
      </form>
    </div>
  </div>
</section>
<script src="/js/rrhh-empleados.js" defer></script>