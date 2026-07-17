<?php
use App\Services\Shared\Pagination;
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function formatTipoProspecto(?string $value): string
{
    $value = $value !== null ? trim($value) : '';
    $labels = [
        'cooperativa' => 'Cooperativa',
        'mutualista' => 'Mutualista',
        'sujeto_no_financiero' => 'Sujeto no financiero',
        'sujeto_financiero' => 'Sujeto financiero',
        'caja_ahorros' => 'Caja de ahorro y crédito',
        'casa_valores' => 'Casa de valores',
        'banca_segundo_piso' => 'Banca de segundo piso',
        'sujeto_natural' => 'Persona natural',
        'sujeto_juridico' => 'Persona jurídica',
    ];
    return $labels[$value] ?? ($value !== '' ? $value : 'No especificado');
}
function formatLocationProspecto(array $row): string
{
    $provincia = trim((string)($row['provincia_nombre'] ?? ''));
    $canton = trim((string)($row['canton_nombre'] ?? ''));
    if ($provincia === '' && $canton === '') {
        return 'No especificado';
    }
    if ($provincia === '') {
        return h($canton);
    }
    if ($canton === '') {
        return h($provincia);
    }
    return h($provincia . ' – ' . $canton);
}
function formatFechaProspecto(?string $value): string
{
    if ($value === null || $value === '') {
        return 'Sin registro';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return h($value);
    }
    return date('d/m/Y', $timestamp);
}
function formatEstadoComercial(?string $estado): string
{
    $estado = $estado !== null ? trim($estado) : '';
    $labels = [
        'activo' => 'Activo',
        'convertido' => 'Convertido',
        'desactivado' => 'Desactivado',
    ];
    return $labels[$estado] ?? ($estado !== '' ? $estado : 'Activo');
}
function formatEtapaComercial(?string $etapa): string
{
    $etapa = $etapa !== null ? trim($etapa) : '';
    $labels = [
        'propuesta' => 'Propuesta',
        'contrato' => 'Contrato',
    ];
    return $labels[$etapa] ?? ($etapa !== '' ? $etapa : 'Propuesta');
}
$items = isset($items) && is_array($items) ? $items : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$provincias = isset($provincias) && is_array($provincias) ? $provincias : [];
$cantones = isset($cantones) && is_array($cantones) ? $cantones : [];
$segmentos = isset($segmentos) && is_array($segmentos) ? $segmentos : [];
$tiposEntidad = isset($tiposEntidad) && is_array($tiposEntidad) ? $tiposEntidad : [];
$serviciosData = isset($servicios) && is_array($servicios) ? $servicios : [];
$toastMessage = isset($toastMessage) && $toastMessage !== '' ? (string)$toastMessage : null;
function formatServiciosProspecto(array $row, array $serviciosData): string
{
    $productos = $row['productos_ofertados'] ?? [];
    if (!is_array($productos) || empty($productos)) {
        return '<span class="ent-chip ent-chip--empty">Sin servicios</span>';
    }
    $nombres = [];
    foreach ($serviciosData as $srv) {
        $srvId = (int)($srv['id'] ?? $srv['id_servicio'] ?? 0);
        $srvNombre = (string)($srv['nombre'] ?? $srv['nombre_servicio'] ?? '');
        if (in_array($srvId, $productos, true) && $srvNombre !== '') {
            $nombres[] = h($srvNombre);
        }
    }
    if (empty($nombres)) {
        return '<span class="ent-chip ent-chip--empty">Sin servicios</span>';
    }
    $html = '<span class="ent-badge-wrap" role="list">';
    foreach ($nombres as $nombre) {
        $html .= '<span class="ent-badge ent-badge--secondary" role="listitem">' . $nombre . '</span>';
    }
    $html .= '</span>';
    return $html;
}
function formatLicenciasSicProspecto(array $row): string
{
    $gratuitas = isset($row['sic_licencias_gratuitas']) ? (int)$row['sic_licencias_gratuitas'] : 0;
    $pago = isset($row['sic_licencias_pago']) ? (int)$row['sic_licencias_pago'] : 0;
    $total = $gratuitas + $pago;
    if ($total <= 0) {
        return 'Sin licencias';
    }
    $partes = [];
    if ($gratuitas > 0) {
        $partes[] = $gratuitas . ' gratuitas';
    }
    if ($pago > 0) {
        $partes[] = $pago . ' de pago';
    }
    return h($total . ' licencias (' . implode(', ', $partes) . ')');
}
$q = isset($q) ? (string)$q : '';
if ($q !== '') {
    $filters['q'] = $q;
} elseif (isset($filters['q'])) {
    unset($filters['q']);
}
$filters = array_filter($filters, static function ($value) {
    if (is_array($value)) {
        foreach ($value as $item) {
            if ($item !== '' && $item !== null) {
                return true;
            }
        }
        return false;
    }
    return $value !== '' && $value !== null;
});
$pagination = Pagination::fromRequest([
    'page' => (int)($page ?? 1),
    'perPage' => (int)($perPage ?? 10),
], 1, (int)($perPage ?? 10), (int)($total ?? 0));
$page = $pagination->page;
$perPage = $pagination->perPage;
$pages = $pagination->pages();
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);
function buildProspectoUrl(int $pageNumber, array $filters, int $perPage): string
{
    $query = array_merge($filters, [
        'page' => $pageNumber,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/comercial/prospectos' . ($queryString !== '' ? '?' . $queryString : '');
}
$tipoFiltro = isset($filters['tipo_entidad']) && $filters['tipo_entidad'] !== null ? (string)$filters['tipo_entidad'] : '';
$provinciaFiltro = isset($filters['provincia_id']) && $filters['provincia_id'] !== null ? (int)$filters['provincia_id'] : null;
$cantonFiltro = isset($filters['canton_id']) && $filters['canton_id'] !== null ? (int)$filters['canton_id'] : null;
$segmentoFiltro = isset($filters['segmento_id']) && $filters['segmento_id'] !== null ? (int)$filters['segmento_id'] : null;
?>
<section class="ent-list ent-list--cards" aria-labelledby="prospectos-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['label'=>'Prospectos']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <?php if ($toastMessage !== null): ?>
    <div id="ent-toast" class="ent-toast" role="status" aria-live="polite"><?= h($toastMessage) ?></div>
  <?php endif; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="prospectos-title" class="ent-title">Prospectos</h1>
      <p class="ent-toolbar__caption">
        <?= h((string)(int)($total ?? 0)) ?> prospectos · Página <?= h((string)(int)$page) ?> de <?= h((string)(int)$pages) ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-primary" href="/comercial/prospectos/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nuevo Prospecto
      </a>
    </div>
  </header>
  <div class="seguimiento-card seguimiento-card--filters ent-filters-card">
    <form
      class="seguimiento-filters seguimiento-filters--compact ent-filters"
      action="/comercial/prospectos"
      method="get"
      role="search"
      data-role="entidades-filter-form"
      data-suggest-url="/comercial/prospectos/sugerencias"
      data-cantones-url="/shared/cantones">
      <div class="ent-filters__search">
        <label for="ent-search-input">Prospecto o RUC</label>
        <div class="ent-search ent-search--stack">
          <div class="ent-search__field">
            <input
              id="ent-search-input"
              type="text"
              name="q"
              value="<?= h($q) ?>"
              minlength="3"
              placeholder="Escribe y elige el prospecto"
              autocomplete="off"
              spellcheck="false"
              aria-controls="ent-search-suggestions"
              aria-autocomplete="list"
              aria-expanded="false">
            <div id="ent-search-suggestions" class="ent-search__suggestions" data-min-chars="3" role="listbox" aria-label="Sugerencias de prospectos" hidden></div>
          </div>
        </div>
      </div>
      <div class="sistemas-filters__grid ent-filters__grid" data-filters-grid>
        <div class="seguimiento-filters__field" data-advanced-field hidden>
          <label for="pros-filter-provincia">Provincia</label>
          <select id="pros-filter-provincia" name="provincia_id" data-role="entidad-provincia">
            <option value="">Todas</option>
            <?php foreach ($provincias as $provincia): ?>
              <?php $pid = (int)($provincia['id'] ?? 0); ?>
              <option value="<?= $pid ?>" <?= $pid === $provinciaFiltro ? 'selected' : '' ?>>
                <?= h((string)($provincia['nombre'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field" data-advanced-field hidden>
          <label for="pros-filter-canton">Cantón</label>
          <select id="pros-filter-canton" name="canton_id" data-role="entidad-canton" data-selected="<?= $cantonFiltro !== null ? h((string)$cantonFiltro) : '' ?>">
            <option value="">Todos</option>
            <?php foreach ($cantones as $canton): ?>
              <?php $cid = (int)($canton['id'] ?? 0); ?>
              <option value="<?= $cid ?>" <?= $cid === $cantonFiltro ? 'selected' : '' ?>>
                <?= h((string)($canton['nombre'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field" data-advanced-field hidden>
          <label for="pros-filter-tipo">Tipo de entidad</label>
          <select id="pros-filter-tipo" name="tipo_entidad">
            <option value="">Todos</option>
            <?php foreach ($tiposEntidad as $tipo): ?>
              <?php $value = is_string($tipo) ? $tipo : ''; ?>
              <?php if ($value === '') { continue; } ?>
              <option value="<?= h($value) ?>" <?= $value === $tipoFiltro ? 'selected' : '' ?>>
                <?= h(formatTipoProspecto($value)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field" data-advanced-field hidden>
          <label for="pros-filter-segmento">Segmento</label>
          <select id="pros-filter-segmento" name="segmento_id">
            <option value="">Todos</option>
            <?php foreach ($segmentos as $segmento): ?>
              <?php
                $sid = (int)($segmento['id_segmento'] ?? $segmento['id'] ?? 0);
                $sname = isset($segmento['nombre_segmento']) ? (string)$segmento['nombre_segmento'] : (string)($segmento['nombre'] ?? '');
              ?>
              <?php if ($sid <= 0) { continue; } ?>
              <option value="<?= h((string)$sid) ?>" <?= $sid === $segmentoFiltro ? 'selected' : '' ?>>
                <?= h($sname !== '' ? $sname : ('Segmento ' . $sid)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__actions ent-filters__actions">
          <button type="button" class="btn btn-ghost" data-action="entidades-toggle-advanced">
            <span class="material-symbols-outlined" aria-hidden="true">tune</span>
            <span data-toggle-label>Mas filtros</span>
          </button>
          <button type="submit" class="btn btn-primary">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            Buscar
          </button>
          <button type="button" class="btn btn-outline" data-action="entidades-reset">
            <span class="material-symbols-outlined" aria-hidden="true">undo</span>
            Limpiar
          </button>
        </div>
      </div>
    </form>
  </div>
  <?php if (!$items): ?>
    <div class="card" role="status" aria-live="polite">No se encontraron prospectos.</div>
  <?php else: ?>
    <ul class="ent-cards-grid" role="list">
      <?php foreach ($items as $row): ?>
        <?php
          $prospectoId = isset($row['id']) ? (int)$row['id'] : 0;
          $nombre = (string)($row['nombre'] ?? '');
          $contacto = trim((string)($row['representante_legal_nombre'] ?? ''));
          $telefono = trim((string)($row['telefono_fijo'] ?? ''));
          $movil = trim((string)($row['representante_legal_celular'] ?? ''));
          $correo = trim((string)($row['correo_empresarial'] ?? ''));
          $ruc = trim((string)($row['ruc'] ?? ''));
          $core = trim((string)($row['core_financiero'] ?? ''));
          $estadoComercial = (string)($row['estado_comercial'] ?? 'activo');
          $etapaComercial = (string)($row['etapa_comercial'] ?? 'propuesta');
          $cardDisabled = $estadoComercial === 'desactivado';
        ?>
        <li class="ent-cards-grid__item" role="listitem">
          <article class="ent-card<?= $cardDisabled ? ' ent-card--disabled' : '' ?>">
            <header class="ent-card-head">
              <div class="ent-card-icon">
                <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
              </div>
              <div class="ent-card-head__titles">
                <h2 class="ent-card-title"><?= h($nombre !== '' ? $nombre : 'Prospecto') ?></h2>
                <span class="ent-card-subtitle"><?= h(formatTipoProspecto($row['tipo_entidad'] ?? '')) ?></span>
              </div>
              <span class="prospecto-status prospecto-status--<?= h($estadoComercial) ?>">
                <?= h(formatEstadoComercial($estadoComercial)) ?>
              </span>
            </header>
            <div class="ent-card-body">
              <div class="ent-card-row">
                <span class="ent-card-label">RUC</span>
                <span class="ent-card-value"><?= $ruc !== '' ? h($ruc) : 'No registrado' ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Servicios</span>
                <span class="ent-card-value"><?= formatServiciosProspecto($row, $serviciosData) ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">SIC · Licencias</span>
                <span class="ent-card-value"><?= formatLicenciasSicProspecto($row) ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Etapa comercial</span>
                <span class="ent-card-value"><?= h(formatEtapaComercial($etapaComercial)) ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Ubicación</span>
                <span class="ent-card-value"><?= formatLocationProspecto($row) ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Contacto</span>
                <span class="ent-card-value"><?= $contacto !== '' ? h($contacto) : 'No registrado' ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Teléfonos</span>
                <span class="ent-card-value">
                  <?php if ($telefono === '' && $movil === ''): ?>
                    No registrado
                  <?php else: ?>
                    <ul class="ent-card-phones" aria-label="Teléfonos">
                      <?php if ($telefono !== ''): ?><li><?= h($telefono) ?></li><?php endif; ?>
                      <?php if ($movil !== ''): ?><li><?= h($movil) ?></li><?php endif; ?>
                    </ul>
                  <?php endif; ?>
                </span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Correo</span>
                <span class="ent-card-value"><?= $correo !== '' ? h($correo) : 'No registrado' ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Core financiero</span>
                <span class="ent-card-value"><?= $core !== '' ? h($core) : 'No registrado' ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Fecha de la empresa</span>
                <span class="ent-card-value"><?= formatFechaProspecto($row['fecha_empresa'] ?? null) ?></span>
              </div>
            </div>
            <footer class="ent-card-actions">
              <?php if ($cardDisabled): ?>
                <form method="post" action="/comercial/prospectos/<?= h((string)$prospectoId) ?>/activar">
                  <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
                    Reactivar
                  </button>
                </form>
              <?php endif; ?>
              <a class="btn btn-outline" href="/comercial/prospectos/editar?id=<?= h((string)$prospectoId) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">edit_square</span>
                Editar
              </a>
              <form method="post" action="/comercial/prospectos/eliminar" onsubmit="return confirm('¿Eliminar este prospecto?');">
                <input type="hidden" name="id" value="<?= h((string)$prospectoId) ?>">
                <button type="submit" class="btn btn-danger">
                  <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                  Eliminar
                </button>
              </form>
            </footer>
          </article>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php
      ent_render_pagination([
        'page' => $page,
        'pages' => $pages,
        'prev_url' => buildProspectoUrl($prev, $filters, $perPage),
        'next_url' => buildProspectoUrl($next, $filters, $perPage),
        'aria_label' => 'Paginación de prospectos',
        'class' => 'pagination',
        'prev_label' => 'Anterior',
        'next_label' => 'Siguiente',
        'info_label' => 'Página ' . (int)$page . ' de ' . (int)$pages,
        'rel_prev' => 'prev',
        'rel_next' => 'next',
      ]);
    ?>
  <?php endif; ?>
</section>
<script src="/js/entidades-filters.js" defer></script>
<script src="/js/entidades-typeahead.js" defer></script>
<script src="/js/comercial-prospectos.js" defer></script>