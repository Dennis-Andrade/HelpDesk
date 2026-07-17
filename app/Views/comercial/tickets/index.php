<?php
use App\Services\Shared\Pagination;
if (!function_exists('com_ticket_h')) {
    function com_ticket_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items             = isset($items) && is_array($items) ? $items : [];
$filters           = isset($filters) && is_array($filters) ? $filters : [];
$categorias        = isset($categorias) && is_array($categorias) ? $categorias : [];
$cooperativas      = isset($cooperativas) && is_array($cooperativas) ? $cooperativas : [];
$prospectos        = isset($prospectos) && is_array($prospectos) ? $prospectos : [];
$responsables      = isset($responsables) && is_array($responsables) ? $responsables : [];
$reportantes       = isset($reportantes) && is_array($reportantes) ? $reportantes : [];
$prioridades       = isset($prioridades) && is_array($prioridades) ? $prioridades : [];
$estados           = isset($estados) && is_array($estados) ? $estados : [];
$departamentos     = isset($departamentos) && is_array($departamentos) ? $departamentos : [];
$tiposDepartamento = isset($tiposDepartamento) && is_array($tiposDepartamento) ? $tiposDepartamento : [];
$departamentoId    = isset($departamentoId) ? (int)$departamentoId : 0;
$toast             = isset($toast) && is_array($toast) ? $toast : null;
$basePath          = isset($basePath) ? (string)$basePath : '/comercial/gestion';
$mode              = isset($mode) ? (string)$mode : 'prospecto';
$heading           = isset($heading) ? (string)$heading : 'Prospectos Registrados';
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
function com_ticket_build_url(int $page, int $perPage, array $filters, string $basePath): string
{
    $query = array_merge($filters, [
        'page'    => $page,
        'perPage' => $perPage,
    ]);
    unset($query['layout'], $query['title'], $query['toast']);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return $basePath . ($queryString !== '' ? '?' . $queryString : '');
}
$estadoFiltro = isset($filters['estado']) ? trim((string)$filters['estado']) : '';
$entidadFiltro = isset($filters['entidad']) ? trim((string)$filters['entidad']) : (isset($filters['coop']) ? trim((string)$filters['coop']) : '');
$qFiltro = isset($filters['q']) ? trim((string)$filters['q']) : '';
$departamentoNombres = [];
foreach ($departamentos as $depto) {
    if (!isset($depto['id'], $depto['nombre'])) { continue; }
    $departamentoNombres[(int)$depto['id']] = (string)$depto['nombre'];
}
?>
<section class="ent-container" aria-labelledby="comercial-tickets-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['label'=>'Gestiones']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="comercial-tickets-title" class="ent-title"><?= com_ticket_h($heading) ?></h1>
      <p class="ent-toolbar__caption">
        <?= com_ticket_h((string)$total) ?> gestiones · Página <?= com_ticket_h((string)$page) ?> de <?= com_ticket_h((string)max(1, $pages)) ?>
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
      <a class="btn btn-primary" href="<?= com_ticket_h($basePath) ?>/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nuevo Prospecto
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div
      id="ent-toast"
      class="ent-toast ent-toast--<?= com_ticket_h($toast['variant'] ?? 'info') ?>"
      role="status"
      aria-live="polite">
      <?= com_ticket_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="seguimiento-card seguimiento-card--filters">
    <div class="card ent-filters-card">
      <form
        class="ent-filters"
        method="get"
        action="<?= com_ticket_h($basePath) ?>"
        role="search"
        data-role="tickets-filter-form"
        data-base-path="<?= com_ticket_h($basePath) ?>">
        <div class="ent-filters__row ent-filters__row--inline">
          <div class="ent-filters__search ent-filters__search--inline ent-search">
            <label for="com-tickets-q">Busqueda general</label>
            <div class="ent-search__field ent-search__field--inline">
              <input
                id="com-tickets-q"
                type="search"
                name="q"
                value="<?= com_ticket_h($qFiltro) ?>"
                minlength="3"
                placeholder="<?= $mode === 'entidad' ? 'Asunto, entidad, responsable o codigo' : 'Asunto, prospecto, responsable o codigo' ?>">
              <div class="ent-search__actions">
                <button type="submit" class="btn btn-primary">
                  <span class="material-symbols-outlined" aria-hidden="true">search</span>
                  Buscar
                </button>
                <button type="button" class="btn btn-outline" data-action="tickets-reset">
                  <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
                  Limpiar
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="ent-filters__grid">
          <label>
            Estado
            <select id="com-tickets-estado" name="estado">
              <option value="">Todos</option>
              <?php foreach ($estados as $estado): ?>
                <?php $value = is_string($estado) ? $estado : ''; ?>
                <?php if ($value === '') { continue; } ?>
                <option value="<?= com_ticket_h($value) ?>" <?= strcasecmp($value, $estadoFiltro) === 0 ? 'selected' : '' ?>>
                  <?= com_ticket_h(comercial_estado_label($value)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            <?= $mode === 'entidad' ? 'Entidad' : 'Prospecto' ?>
            <select id="com-tickets-entidad" name="entidad">
              <option value="">Todas</option>
              <?php if ($mode === 'entidad' && !empty($cooperativas)): ?>
                <optgroup label="Entidades">
                  <?php foreach ($cooperativas as $cooperativa): ?>
                    <?php
                      $id = isset($cooperativa['id']) ? (string)$cooperativa['id'] : '';
                      $nombre = isset($cooperativa['nombre']) ? (string)$cooperativa['nombre'] : '';
                      if ($id === '' || $nombre === '') { continue; }
                      $value = 'coop:' . $id;
                      $selected = $entidadFiltro === $value || $entidadFiltro === $id;
                    ?>
                    <option value="<?= com_ticket_h($value) ?>" <?= $selected ? 'selected' : '' ?>>
                      <?= com_ticket_h($nombre) ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
              <?php if ($mode !== 'entidad' && !empty($prospectos)): ?>
                  <?php foreach ($prospectos as $prospecto): ?>
                    <?php
                      $id = isset($prospecto['id']) ? (string)$prospecto['id'] : '';
                      $nombre = isset($prospecto['nombre']) ? (string)$prospecto['nombre'] : '';
                      if ($id === '' || $nombre === '') { continue; }
                      $value = 'prospecto:' . $id;
                      $selected = $entidadFiltro === $value;
                    ?>
                    <option value="<?= com_ticket_h($value) ?>" <?= $selected ? 'selected' : '' ?>>
                      <?= com_ticket_h($nombre) ?>
                    </option>
                  <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </label>
          <label>
            Desde
            <input id="com-tickets-desde" type="date" name="desde" value="<?= com_ticket_h($filters['desde'] ?? '') ?>">
          </label>
          <label>
            Hasta
            <input id="com-tickets-hasta" type="date" name="hasta" value="<?= com_ticket_h($filters['hasta'] ?? '') ?>">
          </label>
        </div>
      </form>
    </div>
  </div>
  <?php if (!$items): ?>
    <div class="seguimiento-empty">
      <span class="material-symbols-outlined" aria-hidden="true">inbox</span>
      <p>No hay gestiones registradas con los filtros seleccionados.</p>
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
          $prospectoId   = isset($row['prospecto_id']) ? (int)$row['prospecto_id'] : 0;
          $esProspecto   = !empty($row['es_prospecto']);
          $estadoClase   = ticket_view_status_class($estado);
          $prioridadClase= ticket_view_priority_class($prioridad);
          $estadoLabel   = comercial_estado_label($estado);
          $prioridadLabel= comercial_prioridad_label($prioridad);
          $asuntoMostrar = $asunto !== '' ? $asunto : 'Gestión sin asunto';
          $descripcionResumen = ticket_view_summary($descripcion, 220);
          $destinoDepto  = isset($row['destino_departamento_id']) ? (int)$row['destino_departamento_id'] : 0;
          $destinoTipo   = isset($row['destino_tipo_id']) ? (int)$row['destino_tipo_id'] : 0;
          $esDerivado    = $destinoDepto > 0 && $destinoDepto !== $departamentoId;
          $derivadoDesde = stripos($observaciones, 'Derivado desde') !== false;
          $destinoNombre = $destinoDepto > 0 && isset($departamentoNombres[$destinoDepto])
            ? $departamentoNombres[$destinoDepto]
            : '';
          $propuestaFecha = isset($row['propuesta_fecha']) ? (string)$row['propuesta_fecha'] : '';
          $propuestaEnviada = isset($row['propuesta_enviada']) ? (string)$row['propuesta_enviada'] : '';
          $propuestaFechaFormato = '';
          if ($propuestaFecha !== '') {
            $ts = strtotime($propuestaFecha);
            if ($ts !== false) {
              $propuestaFechaFormato = date('d/m/Y', $ts);
            }
          }
          $esEnviado = $propuestaEnviada === 'enviado';
          $ticketCerrado = strcasecmp(trim($estado), 'Cerrado') === 0;
          $esContrato = strcasecmp(trim($categoria), 'Contrato') === 0;
          $contratoCerradoExitoso = $ticketCerrado && $esContrato && $cooperativaId > 0;
          $contratoCancelado = $ticketCerrado && $esContrato && $cooperativaId === 0 && $esProspecto;
          $cardClasses = 'ticket-card';
          if ($esDerivado || $derivadoDesde) {
            $cardClasses .= ' ticket-card--forwarded';
          }
          if ($esProspecto || $contratoCerradoExitoso) {
            $cardClasses .= ' ticket-card--prospecto';
          }
          if ($contratoCerradoExitoso) {
            $cardClasses .= ' ticket-card--contrato-cerrado';
          } elseif ($contratoCancelado) {
            $cardClasses .= ' ticket-card--contrato-cancelado';
          }
        ?>
        <article class="<?= com_ticket_h($cardClasses) ?>">
          <header class="ticket-card__header">
            <div class="ticket-card__heading">
              <?php if ($codigo !== ''): ?>
                <span class="ticket-card__code"><?= com_ticket_h($codigo) ?></span>
              <?php endif; ?>
              <h2 class="ticket-card__title"><?= com_ticket_h($asuntoMostrar) ?></h2>
            </div>
            <span class="ticket-card__status <?= com_ticket_h($estadoClase) ?>">
              <?= com_ticket_h($estadoLabel) ?>
            </span>
          </header>
          <div class="ticket-card__meta">
            <span class="ticket-card__priority <?= com_ticket_h($prioridadClase) ?>">
              <?= com_ticket_h($prioridadLabel) ?>
            </span>
            <?php if ($cooperativa !== ''): ?>
              <span class="ticket-card__chip"<?= $esProspecto ? ' style="background-color:#f97316;color:#fff;"' : '' ?>>
                <span class="material-symbols-outlined" aria-hidden="true">business</span>
                <?= $esProspecto ? 'Prospecto · ' : '' ?><?= com_ticket_h($cooperativa) ?>
              </span>
            <?php endif; ?>
            <?php if ($categoria !== ''): ?>
              <span class="ticket-card__chip">
                <span class="material-symbols-outlined" aria-hidden="true">category</span>
                <?= com_ticket_h($categoria) ?>
              </span>
            <?php endif; ?>
            <?php if ($esEnviado): ?>
              <span class="ticket-card__chip" style="background-color:#16a34a;color:#fff;">
                <span class="material-symbols-outlined" aria-hidden="true">send</span>
                Enviado<?php if ($propuestaFechaFormato !== ''): ?> · <?= com_ticket_h($propuestaFechaFormato) ?><?php endif; ?>
              </span>
            <?php endif; ?>
            <?php if ($esDerivado && $destinoNombre !== ''): ?>
              <span class="ticket-card__chip" style="background-color:#f97316;color:#fff;">
                <span class="material-symbols-outlined" aria-hidden="true">share</span>
                Derivado a <?= com_ticket_h($destinoNombre) ?>
              </span>
            <?php elseif ($derivadoDesde): ?>
              <span class="ticket-card__chip" style="background-color:#f97316;color:#fff;">
                <span class="material-symbols-outlined" aria-hidden="true">reply_all</span>
                Derivado desde otro módulo
              </span>
            <?php endif; ?>
            <?php if ($contratoCerradoExitoso): ?>
              <span class="ticket-card__chip" style="background-color:#059669;color:#fff;">
                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                Contrato Cerrado
              </span>
            <?php elseif ($contratoCancelado): ?>
              <span class="ticket-card__chip" style="background-color:#dc2626;color:#fff;">
                <span class="material-symbols-outlined" aria-hidden="true">cancel</span>
                Contrato Cancelado
              </span>
            <?php endif; ?>
          </div>
          <dl class="ticket-card__details">
            <div>
              <dt>Apertura</dt>
              <dd><?= $fechaApertura !== '' ? com_ticket_h($fechaApertura) : '—' ?></dd>
            </div>
            <div>
              <dt>Cierre</dt>
              <dd><?= $fechaCierre !== '' ? com_ticket_h($fechaCierre) : 'Pendiente' ?></dd>
            </div>
            <div>
              <dt>Reportado por</dt>
              <dd><?= $reportadoPor !== '' ? com_ticket_h($reportadoPor) : 'No registrado' ?></dd>
            </div>
            <div>
              <dt>Asignado a</dt>
              <dd><?= $responsable !== '' ? com_ticket_h($responsable) : 'Sin asignar' ?></dd>
            </div>
          </dl>
          <?php if ($descripcionResumen !== ''): ?>
            <p class="ticket-card__description">
              <?= com_ticket_h($descripcionResumen) ?>
            </p>
          <?php endif; ?>
          <footer class="ticket-card__footer" style="justify-content:center;gap:0.5rem;">
            <?php if (!$esDerivado): ?>
              <a class="btn btn-sm btn-secondary" href="<?= com_ticket_h($basePath) ?>/editar?id=<?= com_ticket_h((string)$ticketId) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">edit_square</span>
                Editar
              </a>
            <?php endif; ?>
            <?php if (!$esDerivado && $esProspecto && $esContrato): ?>
              <a class="btn btn-sm btn-contrato" href="<?= com_ticket_h($basePath) ?>/<?= com_ticket_h((string)$ticketId) ?>/contrato/descargar">
                <span class="material-symbols-outlined" aria-hidden="true">description</span>
                Contrato
              </a>
            <?php endif; ?>
            <a class="btn btn-sm btn-ghost<?= $esDerivado ? ' btn-ghost--muted' : '' ?>" href="<?= com_ticket_h($basePath) ?>/ver?id=<?= com_ticket_h((string)$ticketId) ?>">
              <span class="material-symbols-outlined" aria-hidden="true">dynamic_feed</span>
              Seguimientos
            </a>
            <?php if (!$esDerivado): ?>
              <form method="post" action="<?= com_ticket_h($basePath) ?>/eliminar" onsubmit="return confirm('¿Eliminar esta gestión comercial?');" style="display:inline;">
                <input type="hidden" name="id" value="<?= com_ticket_h((string)$ticketId) ?>">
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
        'prev_url'   => com_ticket_build_url($prev, $perPage, $filters, $basePath),
        'next_url'   => com_ticket_build_url($next, $perPage, $filters, $basePath),
        'aria_label' => 'Paginación de gestiones',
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
<script src="/js/comercial-tickets.js" defer></script>
<script src="/js/comercial-prospectos.js" defer></script>