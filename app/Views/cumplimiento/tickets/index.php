<?php
use App\Services\Shared\Pagination;
if (!function_exists('cump_ticket_h')) {
    function cump_ticket_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('cump_ticket_followup_class')) {
    function cump_ticket_followup_class(string $estado): string
    {
        $estado = strtolower(trim($estado));
        if ($estado === 'en proceso' || $estado === 'en progreso' || $estado === 'abierto') {
            return 'ticket-card--seguimiento-proceso';
        }
        if ($estado === 'cerrado' || $estado === 'completado') {
            return 'ticket-card--seguimiento-cerrado';
        }
        if ($estado === 'cancelado' || $estado === 'rechazado') {
            return 'ticket-card--seguimiento-cancelado';
        }
        return '';
    }
}
$items             = isset($items) && is_array($items) ? $items : [];
$filters           = isset($filters) && is_array($filters) ? $filters : [];
$categorias        = isset($categorias) && is_array($categorias) ? $categorias : [];
$cooperativas      = isset($cooperativas) && is_array($cooperativas) ? $cooperativas : [];
$responsables      = isset($responsables) && is_array($responsables) ? $responsables : [];
$reportantes       = isset($reportantes) && is_array($reportantes) ? $reportantes : [];
$prioridades       = isset($prioridades) && is_array($prioridades) ? $prioridades : [];
$estados           = isset($estados) && is_array($estados) ? $estados : [];
$departamentos     = isset($departamentos) && is_array($departamentos) ? $departamentos : [];
$tiposDepartamento = isset($tiposDepartamento) && is_array($tiposDepartamento) ? $tiposDepartamento : [];
$departamentoId    = isset($departamentoId) ? (int)$departamentoId : 0;
$toast             = isset($toast) && is_array($toast) ? $toast : null;
$page    = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 9;
$total   = isset($total) ? (int)$total : 0;
$pagination = Pagination::fromRequest([
    'page'    => $page,
    'perPage' => $perPage,
], 1, max(1, $perPage), $total);
$page    = $pagination->page;
$perPage = $pagination->perPage;
$pages   = $pagination->pages();
$prev    = max(1, $page - 1);
$next    = min($pages, $page + 1);
function cump_ticket_build_url(int $page, int $perPage, array $filters): string
{
    $query = array_merge($filters, [
        'page'    => $page,
        'perPage' => $perPage,
    ]);
    unset($query['layout'], $query['title'], $query['toast']);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/cumplimiento/tickets' . ($queryString !== '' ? '?' . $queryString : '');
}
$estadoFiltro       = isset($filters['estado']) ? trim((string)$filters['estado']) : '';
$prioridadFiltro    = isset($filters['prioridad']) ? trim((string)$filters['prioridad']) : '';
$categoriaFiltro    = isset($filters['categoria']) ? trim((string)$filters['categoria']) : '';
$cooperativaFiltro  = isset($filters['coop']) ? trim((string)$filters['coop']) : '';
$responsableFiltro  = isset($filters['responsable']) ? trim((string)$filters['responsable']) : '';
$reportaFiltro      = isset($filters['reporta']) ? trim((string)$filters['reporta']) : '';
$qFiltro            = isset($filters['q']) ? trim((string)$filters['q']) : '';
$advancedOpen = $responsableFiltro !== '' || $reportaFiltro !== '' || $qFiltro !== '' || $prioridadFiltro !== '';
$departamentoNombres = [];
foreach ($departamentos as $depto) {
    if (!isset($depto['id'], $depto['nombre'])) { continue; }
    $departamentoNombres[(int)$depto['id']] = (string)$depto['nombre'];
}
?>
<section class="ent-container" aria-labelledby="cumplimiento-tickets-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="cumplimiento-tickets-title" class="ent-title">Solicitudes de asistencia</h1>
      <p class="ent-toolbar__caption">
        <?= cump_ticket_h((string)$total) ?> solicitudes · Página <?= cump_ticket_h((string)$page) ?> de <?= cump_ticket_h((string)max(1, $pages)) ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <div class="ent-dropdown" data-role="tickets-export-menu">
        <button
          type="button"
          class="btn btn-secondary ent-dropdown__trigger"
          data-action="tickets-export-toggle"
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
      <a class="btn btn-primary" href="/cumplimiento/tickets/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nueva solicitud
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div
      id="ent-toast"
      class="ent-toast ent-toast--<?= cump_ticket_h($toast['variant'] ?? 'info') ?>"
      role="status"
      aria-live="polite">
      <?= cump_ticket_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="seguimiento-card seguimiento-card--filters">
    <form
      class="seguimiento-filters seguimiento-filters--compact sistemas-filters"
      method="get"
      action="/cumplimiento/tickets"
      role="search"
      data-role="tickets-filter-form">
      <div
        class="sistemas-filters__grid"
        data-filters-grid
        data-advanced-default="<?= $advancedOpen ? 'true' : 'false' ?>">
        <div class="seguimiento-filters__field">
          <label for="cump-tickets-estado">Estado</label>
          <select id="cump-tickets-estado" name="estado">
            <option value="">Todos</option>
            <?php foreach ($estados as $estado): ?>
              <?php $value = is_string($estado) ? $estado : ''; ?>
              <?php if ($value === '') { continue; } ?>
              <option value="<?= cump_ticket_h($value) ?>" <?= strcasecmp($value, $estadoFiltro) === 0 ? 'selected' : '' ?>>
                <?= cump_ticket_h($value) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field">
          <label for="cump-tickets-entidad">Entidad</label>
          <select id="cump-tickets-entidad" name="entidad">
            <option value="">Todas</option>
            <?php foreach ($cooperativas as $cooperativa): ?>
              <?php
                $id = isset($cooperativa['id']) ? (string)$cooperativa['id'] : '';
                $nombre = isset($cooperativa['nombre']) ? (string)$cooperativa['nombre'] : '';
              ?>
              <?php if ($id === '' || $nombre === '') { continue; } ?>
              <option value="<?= cump_ticket_h($id) ?>" <?= $id === $cooperativaFiltro ? 'selected' : '' ?>>
                <?= cump_ticket_h($nombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field">
          <label for="cump-tickets-desde">Desde</label>
          <input id="cump-tickets-desde" type="date" name="desde" value="<?= cump_ticket_h($filters['desde'] ?? '') ?>">
        </div>
        <div class="seguimiento-filters__field">
          <label for="cump-tickets-hasta">Hasta</label>
          <input id="cump-tickets-hasta" type="date" name="hasta" value="<?= cump_ticket_h($filters['hasta'] ?? '') ?>">
        </div>
        <div class="seguimiento-filters__field" data-advanced-field <?= $advancedOpen ? '' : 'hidden' ?>>
          <label for="cump-tickets-responsable">Responsable</label>
          <select id="cump-tickets-responsable" name="responsable">
            <option value="">Todos</option>
            <?php foreach ($responsables as $responsable): ?>
              <?php
                $id = isset($responsable['id']) ? (string)$responsable['id'] : '';
                $nombre = isset($responsable['nombre']) ? (string)$responsable['nombre'] : $id;
              ?>
              <?php if ($id === '') { continue; } ?>
              <option value="<?= cump_ticket_h($id) ?>" <?= $id === $responsableFiltro ? 'selected' : '' ?>>
                <?= cump_ticket_h($nombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field" data-advanced-field <?= $advancedOpen ? '' : 'hidden' ?>>
          <label for="cump-tickets-reporta">Reportado por</label>
          <select id="cump-tickets-reporta" name="reporta">
            <option value="">Todos</option>
            <?php foreach ($reportantes as $usuario): ?>
              <?php
                $id = isset($usuario['id']) ? (string)$usuario['id'] : '';
                $nombre = isset($usuario['nombre']) ? (string)$usuario['nombre'] : $id;
              ?>
              <?php if ($id === '') { continue; } ?>
              <option value="<?= cump_ticket_h($id) ?>" <?= $id === $reportaFiltro ? 'selected' : '' ?>>
                <?= cump_ticket_h($nombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field" data-advanced-field <?= $advancedOpen ? '' : 'hidden' ?>>
          <label for="cump-tickets-categoria">Categoría</label>
          <select id="cump-tickets-categoria" name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $categoria): ?>
              <?php
                $value = is_array($categoria) ? (string)($categoria['nombre'] ?? '') : (string)$categoria;
              ?>
              <?php if ($value === '') { continue; } ?>
              <option value="<?= cump_ticket_h($value) ?>" <?= $value === $categoriaFiltro ? 'selected' : '' ?>>
                <?= cump_ticket_h($value) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field" data-advanced-field <?= $advancedOpen ? '' : 'hidden' ?>>
          <label for="cump-tickets-prioridad">Prioridad</label>
          <select id="cump-tickets-prioridad" name="prioridad">
            <option value="">Todas</option>
            <?php foreach ($prioridades as $prioridad): ?>
              <?php $value = is_string($prioridad) ? $prioridad : ''; ?>
              <?php if ($value === '') { continue; } ?>
              <option value="<?= cump_ticket_h($value) ?>" <?= strcasecmp($value, $prioridadFiltro) === 0 ? 'selected' : '' ?>>
                <?= cump_ticket_h($value) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field seguimiento-filters__field--stretch" data-advanced-field <?= $advancedOpen ? '' : 'hidden' ?>>
          <label for="cump-tickets-q">Buscar</label>
          <input
            id="cump-tickets-q"
            type="text"
            name="q"
            value="<?= cump_ticket_h($qFiltro) ?>"
            placeholder="Código, asunto o descripción">
        </div>
        <div class="sistemas-filters__actions">
          <button
            type="button"
            class="btn btn-ghost seguimiento-filters__advanced-toggle"
            data-action="tickets-toggle-advanced"
            aria-expanded="<?= $advancedOpen ? 'true' : 'false' ?>">
            <span class="material-symbols-outlined" aria-hidden="true">tune</span>
            <span data-label-open<?= $advancedOpen ? ' hidden' : '' ?>>Más filtros</span>
            <span data-label-close<?= $advancedOpen ? '' : ' hidden' ?>>Menos filtros</span>
          </button>
          <div class="seguimiento-filters__actions-group">
            <button type="submit" class="btn btn-primary">
              <span class="material-symbols-outlined" aria-hidden="true">search</span>
              Buscar
            </button>
            <button type="button" class="btn btn-outline" data-action="tickets-reset">
              <span class="material-symbols-outlined" aria-hidden="true">undo</span>
              Limpiar
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
  <?php if (!$items): ?>
    <div class="seguimiento-empty">
      <span class="material-symbols-outlined" aria-hidden="true">inbox</span>
      <p>No hay tickets registrados con los filtros seleccionados.</p>
    </div>
  <?php else: ?>
    <div class="tickets-grid">
      <?php foreach ($items as $row): ?>
        <?php
          $ticketId      = isset($row['id']) ? (int)$row['id'] : 0;
          $codigo        = isset($row['codigo']) ? (string)$row['codigo'] : '';
          $asunto        = trim((string)($row['asunto'] ?? ''));
          $estado        = isset($row['estado']) ? (string)$row['estado'] : 'Sin estado';
          $prioridad     = isset($row['prioridad']) ? (string)$row['prioridad'] : 'Sin prioridad';
          $categoria     = isset($row['categoria']) ? (string)$row['categoria'] : '';
          $reportadoPor  = isset($row['reportado_por']) ? (string)$row['reportado_por'] : '';
          $responsable   = isset($row['responsable']) ? (string)$row['responsable'] : '';
          $fechaApertura = ticket_view_format_datetime($row['fecha_apertura'] ?? null);
          $fechaCierre   = ticket_view_format_datetime($row['fecha_cierre'] ?? null);
          $descripcion   = isset($row['descripcion']) ? (string)$row['descripcion'] : '';
          $observaciones = isset($row['observaciones']) ? (string)$row['observaciones'] : '';
          $cooperativa   = isset($row['cooperativa']) ? (string)$row['cooperativa'] : '';
          $cooperativaId = isset($row['id_cooperativa']) ? (int)$row['id_cooperativa'] : 0;
          $seguimientoEstado = isset($row['seguimiento_estado']) ? (string)$row['seguimiento_estado'] : '';
          $estadoClase   = ticket_view_status_class($estado);
          $prioridadClase= ticket_view_priority_class($prioridad);
          $asuntoMostrar = $asunto !== '' ? $asunto : 'Ticket sin asunto';
          $descripcionResumen = ticket_view_summary($descripcion, 220);
          $destinoDepto  = isset($row['destino_departamento_id']) ? (int)$row['destino_departamento_id'] : 0;
          $destinoTipo   = isset($row['destino_tipo_id']) ? (int)$row['destino_tipo_id'] : 0;
          $esDerivado    = $destinoDepto > 0 && $destinoDepto !== $departamentoId;
          $derivadoDesde = stripos($observaciones, 'Derivado desde') !== false;
          $destinoNombre = $destinoDepto > 0 && isset($departamentoNombres[$destinoDepto])
            ? $departamentoNombres[$destinoDepto]
            : '';
          $seguimientoClase = cump_ticket_followup_class($seguimientoEstado);
          $ticketPayload = [
              'id'                      => $ticketId,
              'codigo'                  => $codigo,
              'asunto'                  => $asunto,
              'descripcion'             => $descripcion,
              'observaciones'           => $observaciones,
              'categoria'               => $categoria,
              'prioridad'               => $prioridad,
              'estado'                  => $estado,
              'id_usuario_reporta'      => isset($row['id_usuario_reporta']) ? (int)$row['id_usuario_reporta'] : null,
              'responsable_id'          => isset($row['responsable_id']) ? (int)$row['responsable_id'] : null,
              'id_cooperativa'          => $cooperativaId,
              'fecha_apertura'          => isset($row['fecha_apertura']) ? (string)$row['fecha_apertura'] : '',
              'fecha_cierre'            => isset($row['fecha_cierre']) ? (string)$row['fecha_cierre'] : '',
              'destino_departamento_id' => $destinoDepto ?: null,
              'destino_tipo_id'         => $destinoTipo ?: null,
          ];
          $ticketPayloadJson = cump_ticket_h(json_encode($ticketPayload, JSON_UNESCAPED_UNICODE));
        ?>
        <?php
          $cardClass = 'ticket-card';
          if ($esDerivado || $derivadoDesde) {
              $cardClass .= ' ticket-card--forwarded';
          }
          if ($seguimientoClase !== '') {
              $cardClass .= ' ' . $seguimientoClase;
          }
        ?>
        <article class="<?= cump_ticket_h($cardClass) ?>" data-ticket='<?= $ticketPayloadJson ?>' data-ticket-id="<?= cump_ticket_h((string)$ticketId) ?>">
          <header class="ticket-card__header">
            <div class="ticket-card__heading">
              <?php if ($codigo !== ''): ?>
                <span class="ticket-card__code"><?= cump_ticket_h($codigo) ?></span>
              <?php endif; ?>
              <h2 class="ticket-card__title"><?= cump_ticket_h($asuntoMostrar) ?></h2>
            </div>
            <span class="ticket-card__status <?= cump_ticket_h($estadoClase) ?>">
              <?= cump_ticket_h($estado) ?>
            </span>
          </header>
          <div class="ticket-card__meta">
            <span class="ticket-card__priority <?= cump_ticket_h($prioridadClase) ?>">
              <?= cump_ticket_h($prioridad) ?>
            </span>
            <?php if ($cooperativa !== ''): ?>
              <span class="ticket-card__chip">
                <span class="material-symbols-outlined" aria-hidden="true">business</span>
                <?= cump_ticket_h($cooperativa) ?>
              </span>
            <?php endif; ?>
            <?php if ($categoria !== ''): ?>
              <span class="ticket-card__chip">
                <span class="material-symbols-outlined" aria-hidden="true">category</span>
                <?= cump_ticket_h($categoria) ?>
              </span>
            <?php endif; ?>
            <?php if ($esDerivado && $destinoNombre !== ''): ?>
              <span class="ticket-card__chip" style="background-color:#f97316;color:#fff;">
                <span class="material-symbols-outlined" aria-hidden="true">share</span>
                Derivado a <?= cump_ticket_h($destinoNombre) ?>
              </span>
            <?php elseif ($derivadoDesde): ?>
              <span class="ticket-card__chip" style="background-color:#f97316;color:#fff;">
                <span class="material-symbols-outlined" aria-hidden="true">reply_all</span>
                Derivado desde otro módulo
              </span>
            <?php endif; ?>
          </div>
          <dl class="ticket-card__details">
            <div>
              <dt>Apertura</dt>
              <dd><?= $fechaApertura !== '' ? cump_ticket_h($fechaApertura) : '—' ?></dd>
            </div>
            <div>
              <dt>Cierre</dt>
              <dd><?= $fechaCierre !== '' ? cump_ticket_h($fechaCierre) : 'Pendiente' ?></dd>
            </div>
            <div>
              <dt>Reportado por</dt>
              <dd><?= $reportadoPor !== '' ? cump_ticket_h($reportadoPor) : 'No registrado' ?></dd>
            </div>
            <div>
              <dt>Responsable</dt>
              <dd><?= $responsable !== '' ? cump_ticket_h($responsable) : 'Sin asignar' ?></dd>
            </div>
          </dl>
          <?php if ($descripcionResumen !== ''): ?>
            <p class="ticket-card__description">
              <?= cump_ticket_h($descripcionResumen) ?>
            </p>
          <?php endif; ?>
          <footer class="ticket-card__footer">
            <?php if (!$esDerivado): ?>
              <button
                type="button"
                class="btn btn-sm btn-secondary"
                data-ticket-edit
                data-update-url="/cumplimiento/tickets/<?= cump_ticket_h((string)$ticketId) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">edit_square</span>
                Editar
              </button>
            <?php endif; ?>
            <a class="btn btn-sm btn-ghost<?= $esDerivado ? ' btn-ghost--muted' : '' ?>" href="/cumplimiento/tickets/ver?id=<?= cump_ticket_h((string)$ticketId) ?>">
              <span class="material-symbols-outlined" aria-hidden="true">dynamic_feed</span>
              Seguimientos
            </a>
            <?php if (!$esDerivado): ?>
              <form method="post" action="/cumplimiento/tickets/eliminar" onsubmit="return confirm('¿Eliminar este ticket?');">
                <input type="hidden" name="id" value="<?= cump_ticket_h((string)$ticketId) ?>">
                <button type="submit" class="btn btn-sm btn-danger">
                  <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                  Eliminar
                </button>
              </form>
            <?php endif; ?>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
    <?php
      ent_render_pagination([
        'page'       => $page,
        'pages'      => $pages,
        'prev_url'   => cump_ticket_build_url($prev, $perPage, $filters),
        'next_url'   => cump_ticket_build_url($next, $perPage, $filters),
        'aria_label' => 'Paginación de solicitudes',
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
<?php
$modalItem = [];
$options = [
    'locks' => ['fecha_apertura' => true],
];
?>
<dialog id="ticket-edit-modal" class="ent-modal ent-modal--fullscreen" aria-labelledby="ticket-edit-title">
  <div class="ent-modal__header">
    <h2 id="ticket-edit-title">Editar ticket</h2>
    <button type="button" class="ent-modal__close" data-action="ticket-edit-close" aria-label="Cerrar">
      <span class="material-symbols-outlined" aria-hidden="true">close</span>
    </button>
  </div>
  <form
    class="ticket-edit-form"
    method="post"
    action="/cumplimiento/tickets"
    data-ticket-edit-form>
    <div class="ent-modal__body">
      <p class="ticket-edit-hint">
        La fecha de apertura se mantiene para conservar la trazabilidad del flujo.
      </p>
      <?php include __DIR__ . '/_form.php'; ?>
    </div>
    <div class="ent-modal__footer">
      <button type="button" class="btn btn-outline" data-action="ticket-edit-close">Cancelar</button>
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar cambios
      </button>
    </div>
  </form>
</dialog>
<script src="/js/search-typeahead.js" defer></script>
<script src="/js/cumplimiento-tickets.js" defer></script>