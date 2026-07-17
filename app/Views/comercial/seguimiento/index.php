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
        'prospecto_creado' => 'person_add',
        'prospecto_editado' => 'edit',
        'prospecto_convertido' => 'swap_horiz',
        'seguimiento_creado' => 'event_note',
        'propuesta_aprobada' => 'check_circle',
        'propuesta_rechazada' => 'cancel',
        'contrato_cerrado' => 'handshake',
        'contrato_cancelado' => 'block',
        'entidad_creada' => 'domain_add',
        'entidad_editada' => 'edit_note',
        'entidad_eliminada' => 'domain_disabled',
        'ticket_creado' => 'confirmation_number',
        'ticket_cerrado' => 'task_alt',
        'contacto_creado' => 'contact_phone',
        'contacto_editado' => 'manage_accounts',
        'contacto_eliminado' => 'person_off',
    ];
    return $icons[$accion] ?? 'history';
}
function getAccionColor(string $accion): string
{
    $colors = [
        'prospecto_creado' => '#3b82f6',
        'prospecto_editado' => '#6366f1',
        'prospecto_convertido' => '#8b5cf6',
        'seguimiento_creado' => '#0ea5e9',
        'propuesta_aprobada' => '#22c55e',
        'propuesta_rechazada' => '#ef4444',
        'contrato_cerrado' => '#10b981',
        'contrato_cancelado' => '#f97316',
        'entidad_creada' => '#14b8a6',
        'entidad_editada' => '#06b6d4',
        'entidad_eliminada' => '#dc2626',
        'ticket_creado' => '#6366f1',
        'ticket_cerrado' => '#84cc16',
        'contacto_creado' => '#0891b2',
        'contacto_editado' => '#0d9488',
        'contacto_eliminado' => '#9333ea',
    ];
    return $colors[$accion] ?? '#6b7280';
}
function getAccionLabel(string $accion): string
{
    $labels = [
        'prospecto_creado' => 'Prospecto registrado',
        'prospecto_editado' => 'Prospecto editado',
        'prospecto_convertido' => 'Prospecto convertido a entidad',
        'seguimiento_creado' => 'Seguimiento registrado',
        'propuesta_aprobada' => 'Propuesta aprobada',
        'propuesta_rechazada' => 'Propuesta rechazada',
        'contrato_cerrado' => 'Contrato cerrado',
        'contrato_cancelado' => 'Contrato cancelado',
        'entidad_creada' => 'Entidad creada',
        'entidad_editada' => 'Entidad editada',
        'entidad_eliminada' => 'Entidad eliminada',
        'ticket_creado' => 'Ticket creado',
        'ticket_cerrado' => 'Ticket cerrado',
        'contacto_creado' => 'Contacto creado',
        'contacto_editado' => 'Contacto editado',
        'contacto_eliminado' => 'Contacto desactivado',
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
    return '/comercial/seguimiento' . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<section class="ent-list ent-list--cards" aria-labelledby="cronograma-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['label'=>'Cronograma']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="cronograma-title" class="ent-title">Cronograma Comercial</h1>
      <p class="ent-toolbar__caption">
        Historial de actividades del modulo comercial &middot;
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
      <a class="btn btn-primary" href="/comercial/gestion/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add_task</span>
        Nueva gestion
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="seguimiento-card seguimiento-card--filters">
    <form class="card ent-filters-card" method="get" action="/comercial/seguimiento">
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
              <a class="btn btn-outline" href="/comercial/seguimiento">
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
              <option value="<?= h($id) ?>" <?= $id === $usuarioFiltro ? 'selected' : '' ?>>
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
    <div class="card" role="status" aria-live="polite" style="text-align:center;padding:2rem;">
      <span class="material-symbols-outlined" style="font-size:3rem;color:#9ca3af;">history</span>
      <p style="margin-top:1rem;color:#6b7280;">No se encontraron registros en el cronograma.</p>
    </div>
  <?php else: ?>
    <div class="cronograma-timeline">
      <?php
        $currentDate = '';
        foreach ($items as $row):
          $id = isset($row['id']) ? (int)$row['id'] : 0;
          $accion = trim((string)($row['accion'] ?? ''));
          $descripcion = trim((string)($row['descripcion'] ?? ''));
          $usuarioNombre = trim((string)($row['usuario_nombre'] ?? ''));
          $entidadNombre = trim((string)($row['entidad_nombre'] ?? ''));
          $entidadTipo = trim((string)($row['entidad_tipo'] ?? ''));
          $entidadId = isset($row['entidad_id']) ? (int)$row['entidad_id'] : 0;
          $datosAdicionales = trim((string)($row['datos_adicionales'] ?? ''));
          $fechaRegistro = $row['created_at'] ?? null;
          $fechaSolo = $fechaRegistro ? date('Y-m-d', strtotime($fechaRegistro)) : '';
          $icon = getAccionIcon($accion);
          $color = getAccionColor($accion);
          $accionLabel = getAccionLabel($accion);
          $detalleUrl = '#';
          if ($entidadTipo === 'prospecto' && $entidadId > 0) {
              $detalleUrl = '/comercial/prospectos/editar?id=' . $entidadId;
          } elseif ($entidadTipo === 'ticket' && $entidadId > 0) {
              $detalleUrl = '/comercial/gestion/ver?id=' . $entidadId;
          } elseif ($entidadTipo === 'entidad' && $entidadId > 0) {
              $detalleUrl = '/comercial/entidades/editar?id=' . $entidadId;
          } elseif ($entidadTipo === 'contacto') {
              $detalleUrl = '/comercial/agenda';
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
              <h3 class="cronograma-item__title">Gestion Comercial</h3>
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
                      $entityIcon = 'confirmation_number';
                      if ($entidadTipo === 'prospecto') {
                          $entityIcon = 'person';
                      } elseif ($entidadTipo === 'entidad') {
                          $entityIcon = 'domain';
                      } elseif ($entidadTipo === 'contacto') {
                          $entityIcon = 'contact_phone';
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
  <?php endif; ?>
</section>
<style>
.cronograma-timeline {
  display: flex;
  flex-direction: column;
  gap: 0;
  position: relative;
  padding-left: 2rem;
}
.cronograma-timeline::before {
  content: '';
  position: absolute;
  left: 1.25rem;
  top: 0;
  bottom: 0;
  width: 2px;
  background: linear-gradient(to bottom, #e5e7eb, #d1d5db);
}
.cronograma-date-separator {
  position: relative;
  padding: 1rem 0;
  margin-left: -2rem;
  padding-left: 2rem;
}
.cronograma-date-label {
  display: inline-block;
  background: #f3f4f6;
  color: #374151;
  font-weight: 600;
  font-size: 0.875rem;
  padding: 0.5rem 1rem;
  border-radius: 9999px;
  position: relative;
  z-index: 1;
}
.cronograma-item {
  display: flex;
  gap: 1rem;
  position: relative;
  padding: 0.75rem 0;
}
.cronograma-item__icon {
  flex-shrink: 0;
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  position: relative;
  z-index: 1;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.cronograma-item__icon .material-symbols-outlined {
  font-size: 1.25rem;
}
.cronograma-item__content {
  flex: 1;
  background: #fff;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  padding: 1rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  transition: box-shadow 0.2s, border-color 0.2s;
}
.cronograma-item__content:hover {
  border-color: #d1d5db;
  box-shadow: 0 4px 6px rgba(0,0,0,0.07);
}
.cronograma-item__header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 0.5rem;
}
.cronograma-item__title {
  font-size: 0.9375rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}
.cronograma-item__time {
  font-size: 0.8125rem;
  color: #6b7280;
}
.cronograma-item__body {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.cronograma-item__badge {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.25rem 0.625rem;
  border-radius: 9999px;
  width: fit-content;
}
.cronograma-item__description {
  font-size: 0.875rem;
  color: #4b5563;
  margin: 0;
  line-height: 1.5;
}
.cronograma-item__entity {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.8125rem;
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