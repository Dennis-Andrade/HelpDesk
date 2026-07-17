<?php
use App\Services\Shared\Pagination;
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function formatFechaCronograma(?string $value, string $format = 'd/m/Y H:i'): string
{
    if ($value === null || $value === '') {
        return 'Sin registro';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return (string)$value;
    }
    $salida = date($format, $timestamp);
    $meses = [
        'January' => 'enero',
        'February' => 'febrero',
        'March' => 'marzo',
        'April' => 'abril',
        'May' => 'mayo',
        'June' => 'junio',
        'July' => 'julio',
        'August' => 'agosto',
        'September' => 'septiembre',
        'October' => 'octubre',
        'November' => 'noviembre',
        'December' => 'diciembre',
    ];
    $mesesCortos = [
        'Jan' => 'ene',
        'Feb' => 'feb',
        'Mar' => 'mar',
        'Apr' => 'abr',
        'May' => 'may',
        'Jun' => 'jun',
        'Jul' => 'jul',
        'Aug' => 'ago',
        'Sep' => 'sep',
        'Oct' => 'oct',
        'Nov' => 'nov',
        'Dec' => 'dic',
    ];
    $salida = str_replace(array_keys($meses), array_values($meses), $salida);
    $salida = str_replace(array_keys($mesesCortos), array_values($mesesCortos), $salida);
    return $salida;
}
function getAccionIcon(string $accion): string
{
    $icons = [
        'peps_creado' => 'fact_check',
        'peps_actualizado' => 'edit',
        'peps_eliminado' => 'delete',
        'llamada_registrada' => 'call',
        'llamada_actualizada' => 'call',
        'llamada_eliminada' => 'call_end',
        'documento_subido' => 'upload_file',
        'documento_eliminado' => 'delete',
    ];
    return $icons[$accion] ?? 'history';
}
function getAccionColor(string $accion): string
{
    $colors = [
        'peps_creado' => '#2563eb',
        'peps_actualizado' => '#0ea5e9',
        'peps_eliminado' => '#ef4444',
        'llamada_registrada' => '#f97316',
        'llamada_actualizada' => '#f59e0b',
        'llamada_eliminada' => '#dc2626',
        'documento_subido' => '#6366f1',
        'documento_eliminado' => '#ef4444',
    ];
    return $colors[$accion] ?? '#6b7280';
}
function getAccionLabel(string $accion): string
{
    $labels = [
        'peps_creado' => 'Monitoreo PEPs registrado',
        'peps_actualizado' => 'Monitoreo PEPs actualizado',
        'peps_eliminado' => 'Monitoreo PEPs eliminado',
        'llamada_registrada' => 'Llamada registrada',
        'llamada_actualizada' => 'Llamada actualizada',
        'llamada_eliminada' => 'Llamada eliminada',
        'documento_subido' => 'Documento subido',
        'documento_eliminado' => 'Documento eliminado',
    ];
    return $labels[$accion] ?? ucfirst(str_replace('_', ' ', $accion));
}
$items = isset($items) && is_array($items) ? $items : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$responsables = isset($responsables) && is_array($responsables) ? $responsables : [];
$acciones = isset($acciones) && is_array($acciones) ? $acciones : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$q = isset($filters['q']) ? trim((string)$filters['q']) : '';
$desde = isset($filters['desde']) ? trim((string)$filters['desde']) : '';
$hasta = isset($filters['hasta']) ? trim((string)$filters['hasta']) : '';
$accionFiltro = isset($filters['accion']) ? trim((string)$filters['accion']) : '';
$usuarioFiltro = isset($filters['usuario_id']) ? trim((string)$filters['usuario_id']) : '';
$pagination = Pagination::fromRequest([
    'page' => (int)($page ?? 1),
    'perPage' => (int)($perPage ?? 15),
], 1, (int)($perPage ?? 15), (int)($total ?? 0));
$page = $pagination->page;
$perPage = $pagination->perPage;
$pages = $pagination->pages();
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);
function buildCronogramaUrl(int $pageNumber, array $filters, int $perPage): string
{
    $query = array_merge($filters, [
        'page' => $pageNumber,
        'perPage' => $perPage,
    ]);
    unset($query['modulo']);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/redes/cronograma' . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<?php $crumbs = $crumbs ?? []; ?>
<?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
<section class="ent-list ent-list--cards" aria-labelledby="cronograma-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="cronograma-title" class="ent-title">Cronograma de Redes</h1>
      <p class="ent-toolbar__caption">
        Historial de actividades del modulo de redes &middot;
        <?= h((string)(int)($total ?? 0)) ?> registros &middot; Pagina <?= h((string)(int)$page) ?> de <?= h((string)(int)$pages) ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <div class="ent-dropdown" data-role="cronograma-export-menu">
        <button
          type="button"
          class="btn btn-secondary ent-dropdown__trigger"
          data-action="cronograma-export-toggle"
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
      <a class="btn btn-primary" href="/redes/compliance/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nuevo registro
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="seguimiento-card seguimiento-card--filters">
    <form class="card ent-filters-card" method="get" action="/redes/cronograma">
      <div class="ent-filters__row ent-filters__row--inline">
        <div class="ent-filters__search ent-filters__search--inline ent-search">
          <label for="cronograma-q">Busqueda general</label>
          <div class="ent-search__field ent-search__field--inline">
            <input
              id="cronograma-q"
              type="search"
              name="q"
              value="<?= h($q) ?>"
              minlength="3"
              placeholder="Descripcion, entidad o usuario">
            <div class="ent-search__actions">
              <button type="submit" class="btn btn-primary">
                <span class="material-symbols-outlined" aria-hidden="true">search</span>
                Buscar
              </button>
              <a class="btn btn-outline" href="/redes/cronograma">
                <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
                Limpiar
              </a>
            </div>
          </div>
        </div>
      </div>
      <div class="ent-filters__grid">
        <label>
          Tipo de accion
          <select name="accion">
            <option value="">Todas las acciones</option>
            <?php foreach ($acciones as $key => $label): ?>
              <option value="<?= h($key) ?>" <?= $accionFiltro === $key ? 'selected' : '' ?>>
                <?= h($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          Usuario
          <select name="usuario_id">
            <option value="">Todos los usuarios</option>
            <?php foreach ($responsables as $responsable): ?>
              <?php
                $id = isset($responsable['id']) ? (string)$responsable['id'] : '';
                $nombre = isset($responsable['nombre']) ? (string)$responsable['nombre'] : '';
                if ($id === '') { continue; }
              ?>
              <option value="<?= h($id) ?>" <?= $usuarioFiltro === $id ? 'selected' : '' ?>>
                <?= h($nombre !== '' ? $nombre : $id) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          Desde
          <input type="date" name="desde" value="<?= h($desde) ?>">
        </label>
        <label>
          Hasta
          <input type="date" name="hasta" value="<?= h($hasta) ?>">
        </label>
      </div>
    </form>
  </div>
  <?php if (!$items): ?>
    <p style="margin-top:1rem;color:#6b7280;">No se encontraron registros en el cronograma.</p>
  <?php else: ?>
    <div class="cronograma-timeline">
      <?php $currentDate = ''; ?>
      <?php foreach ($items as $row): ?>
        <?php
          $id = isset($row['id']) ? (int)$row['id'] : 0;
          $accion = trim((string)($row['accion'] ?? ''));
          $descripcion = trim((string)($row['descripcion'] ?? ''));
          $usuarioNombre = trim((string)($row['usuario_nombre'] ?? ''));
          $entidadNombre = trim((string)($row['entidad_nombre'] ?? ''));
          $entidadTipo = trim((string)($row['entidad_tipo'] ?? ''));
          $entidadId = isset($row['entidad_id']) ? (int)$row['entidad_id'] : 0;
          $fechaRegistro = $row['created_at'] ?? null;
          $fechaSolo = $fechaRegistro ? date('Y-m-d', strtotime($fechaRegistro)) : '';
          $icon = getAccionIcon($accion);
          $color = getAccionColor($accion);
          $accionLabel = getAccionLabel($accion);
          $detalleUrl = '#';
          if ($entidadTipo === 'monitoreo_peps' && $entidadId > 0) {
              $detalleUrl = '/redes/compliance/editar?id=' . $entidadId;
          } elseif ($entidadTipo === 'llamada' && $entidadId > 0) {
              $detalleUrl = '/redes/llamadas/editar?id=' . $entidadId;
          } elseif ($entidadTipo === 'documento' && $entidadId > 0) {
              $detalleUrl = '/redes/documentacion';
          } elseif ($entidadTipo === 'entidad' && $entidadId > 0) {
              $detalleUrl = '/redes/entidades/editar?id=' . $entidadId;
          }
          if ($fechaSolo !== $currentDate):
            $currentDate = $fechaSolo;
      ?>
        <div class="cronograma-date-separator">
          <span class="cronograma-date-label"><?= h(formatFechaCronograma($fechaRegistro, 'd \d\e F, Y')) ?></span>
        </div>
      <?php endif; ?>
        <article class="cronograma-item" data-cronograma-id="<?= h((string)$id) ?>">
          <div class="cronograma-item__icon" style="background-color:<?= h($color) ?>;">
            <span class="material-symbols-outlined" aria-hidden="true"><?= h($icon) ?></span>
          </div>
          <div class="cronograma-item__content">
            <header class="cronograma-item__header">
              <h3 class="cronograma-item__title">Gestión de redes</h3>
              <time class="cronograma-item__time" datetime="<?= h($fechaRegistro ?? '') ?>">
                <?= h(formatFechaCronograma($fechaRegistro, 'H:i')) ?>
              </time>
            </header>
            <div class="cronograma-item__body">
              <span class="cronograma-item__badge" style="background-color:<?= h($color) ?>15;color:<?= h($color) ?>;border:1px solid <?= h($color) ?>40;">
                <?= h($accionLabel) ?>
              </span>
              <p class="cronograma-item__description"><?= h($descripcion) ?></p>
              <?php if ($entidadNombre !== ''): ?>
                <div class="cronograma-item__entity">
                  <span class="material-symbols-outlined" aria-hidden="true" style="font-size:1rem;">
                    <?php
                      $entityIcon = 'fact_check';
                      if ($entidadTipo === 'llamada') {
                          $entityIcon = 'call';
                      } elseif ($entidadTipo === 'documento') {
                          $entityIcon = 'folder';
                      } elseif ($entidadTipo === 'entidad') {
                          $entityIcon = 'domain';
                      }
                      echo $entityIcon;
                    ?>
                  </span>
                  <span><?= h($entidadNombre) ?></span>
                </div>
              <?php endif; ?>
            </div>
            <footer class="cronograma-item__footer">
              <span class="cronograma-item__user">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:1rem;">person</span>
                <?= h($usuarioNombre !== '' ? $usuarioNombre : 'Sistema') ?>
              </span>
              <?php if ($detalleUrl !== '#'): ?>
                <a href="<?= h($detalleUrl) ?>" class="cronograma-item__link">
                  Ver detalle
                  <span class="material-symbols-outlined" aria-hidden="true" style="font-size:1rem;">arrow_forward</span>
                </a>
              <?php endif; ?>
            </footer>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php
    ent_render_pagination([
        'page' => $page,
        'pages' => $pages,
        'prev_url' => buildCronogramaUrl($prev, $filters, $perPage),
        'next_url' => buildCronogramaUrl($next, $filters, $perPage),
        'aria_label' => 'Paginacion de cronograma',
        'class' => 'pagination',
        'prev_label' => 'Anterior',
        'next_label' => 'Siguiente',
        'info_label' => 'Pagina ' . (int)$page . ' de ' . (int)$pages,
        'rel_prev' => 'prev',
        'rel_next' => 'next',
    ]);
  ?>
</section>
<style>
.cronograma-timeline {
  margin-top: 1.5rem;
  position: relative;
  padding-left: 2.5rem;
}
.cronograma-timeline::before {
  content: '';
  position: absolute;
  top: 0;
  left: 1.25rem;
  width: 2px;
  height: 100%;
  background: rgba(99, 102, 241, 0.15);
}
.cronograma-date-separator {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin: 1.25rem 0;
  font-weight: 700;
  color: #1f2937;
}
.cronograma-date-label {
  background: #1f2a56;
  color: #fff;
  padding: 0.35rem 0.85rem;
  border-radius: 999px;
  font-size: 0.85rem;
}
.cronograma-item {
  display: flex;
  gap: 1rem;
  margin-bottom: 1.5rem;
}
.cronograma-item__icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
}
.cronograma-item__icon .material-symbols-outlined {
  font-size: 1.2rem;
}
.cronograma-item__content {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 16px;
  padding: 1rem 1.2rem;
  flex: 1;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.cronograma-item__content:hover {
  transform: translateY(-2px);
  box-shadow: 0 16px 30px rgba(15, 23, 42, 0.12);
}
.cronograma-item__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}
.cronograma-item__title {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
  color: #1f2a56;
}
.cronograma-item__time {
  font-size: 0.85rem;
  color: #6b7280;
}
.cronograma-item__body {
  margin-top: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.cronograma-item__badge {
  align-self: flex-start;
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.cronograma-item__description {
  margin: 0;
  color: #1f2937;
  line-height: 1.4;
}
.cronograma-item__entity {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.85rem;
  color: #6b7280;
}
.cronograma-item__footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 0.75rem;
  padding-top: 0.75rem;
  border-top: 1px solid #f3f4f6;
}
.cronograma-item__user {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.8125rem;
  color: #6b7280;
}
.cronograma-item__link {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.8125rem;
  color: #3b82f6;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.2s;
}
.cronograma-item__link:hover {
  color: #2563eb;
  text-decoration: underline;
}
@media (max-width: 640px) {
  .cronograma-timeline {
    padding-left: 1.5rem;
  }
  .cronograma-timeline::before {
    left: 0.875rem;
  }
  .cronograma-item__icon {
    width: 2rem;
    height: 2rem;
  }
  .cronograma-item__icon .material-symbols-outlined {
    font-size: 1rem;
  }
  .cronograma-date-separator {
    margin-left: -1.5rem;
    padding-left: 1.5rem;
  }
}
</style>