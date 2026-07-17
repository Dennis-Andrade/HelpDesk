<?php
use App\Services\Shared\Pagination;
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function entLocation($row): string
{
    $prov   = trim((string)($row['provincia_nombre'] ?? $row['provincia'] ?? ''));
    $canton = trim((string)($row['canton_nombre'] ?? $row['canton'] ?? ''));
    if ($prov === '' && $canton === '') { return ''; }
    if ($prov === '') { return $canton; }
    if ($canton === '') { return $prov; }
    return $prov . ' · ' . $canton;
}
function entServices($row): array
{
    $raw = $row['servicios'] ?? [];
    if (is_string($raw)) {
        $parts = array_map('trim', explode(',', $raw));
        return array_values(array_filter($parts, static function ($v) { return $v !== ''; }));
    }
    if (!is_array($raw)) { return []; }
    $labels = [];
    foreach ($raw as $svc) {
        if (is_array($svc) && isset($svc['nombre_servicio'])) {
            $labels[] = trim((string)$svc['nombre_servicio']);
        } elseif (is_scalar($svc)) {
            $labels[] = trim((string)$svc);
        }
    }
    return array_values(array_filter($labels, static function ($v) { return $v !== ''; }));
}
function entTipoLabel(string $tipo): string
{
    $map = [
        'cooperativa'          => 'Cooperativa',
        'mutualista'           => 'Mutualista',
        'caja_ahorros'         => 'Caja de Ahorros',
        'casa_valores'         => 'Casa de Valores',
        'banca_segundo_piso'   => 'Banca 2do Piso',
        'sujeto_natural'       => 'Sujeto Natural',
        'sujeto_juridico'      => 'Sujeto Jurídico',
        'sujeto_no_financiero' => 'No Financiero',
        'sujeto_financiero'    => 'Financiero',
    ];
    return $map[$tipo] ?? ucwords(str_replace('_', ' ', $tipo));
}
function entClasificacion(array $row): ?array
{
    $tipo = (string)($row['tipo_entidad'] ?? '');
    if ($tipo === 'cooperativa') {
        $seg = trim((string)($row['segmento_nombre'] ?? ''));
        return $seg !== '' ? ['tipo' => 'seg', 'label' => $seg] : null;
    }
    if ($tipo === 'caja_ahorros' || $tipo === 'banca_segundo_piso') {
        $g = trim((string)($row['grupo_entidad'] ?? ''));
        $n = (int)$g;
        return $n > 0 ? ['tipo' => 'grupo', 'label' => 'Grupo ' . $n] : null;
    }
    return null;
}
function entPrecio(float $v): string
{
    return $v > 0.005 ? '$' . number_format($v, 2, '.', ',') : '—';
}
function entBuildUrl(int $pageNum, array $filters, int $perPage, string $basePath): string
{
    $params = array_merge($filters, ['page' => $pageNum, 'perPage' => $perPage]);
    return $basePath . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

$toastMessage = isset($toastMessage) && $toastMessage !== '' ? (string)$toastMessage : null;
$modulePrefix = isset($modulePrefix) && is_string($modulePrefix) ? trim($modulePrefix, '/') : 'comercial';
$modulePrefix = $modulePrefix !== '' ? $modulePrefix : 'comercial';
$basePath     = '/' . $modulePrefix . '/entidades';
$canManage    = isset($canManage) ? (bool)$canManage : false;
$items        = isset($items) && is_array($items) ? $items : [];
$filters      = isset($filters) && is_array($filters) ? $filters : [];
$servicios    = isset($servicios) && is_array($servicios) ? $servicios : [];
$provincias   = isset($provincias) && is_array($provincias) ? $provincias : [];
$cantones     = isset($cantones) && is_array($cantones) ? $cantones : [];
$segmentos    = isset($segmentos) && is_array($segmentos) ? $segmentos : [];
$tiposEntidad = isset($tiposEntidad) && is_array($tiposEntidad) ? $tiposEntidad : ['cooperativa', 'mutualista', 'caja_ahorros', 'casa_valores', 'banca_segundo_piso'];
$q            = isset($q) ? (string)$q : '';

if ($q !== '') { $filters['q'] = $q; } else { unset($filters['q']); }
$filters = array_filter($filters, static function ($v) {
    if (is_array($v)) {
        foreach ($v as $item) { if ($item !== '' && $item !== null) { return true; } }
        return false;
    }
    return $v !== '' && $v !== null;
});

$pagination = Pagination::fromRequest(['page' => (int)($page ?? 1), 'perPage' => (int)($perPage ?? 10)], 1, (int)($perPage ?? 10), (int)($total ?? 0));
$page    = $pagination->page;
$perPage = $pagination->perPage;
$pages   = $pagination->pages();
$prev    = max(1, $page - 1);
$next    = min($pages, $page + 1);

$servicioFiltro  = null;
if (isset($filters['servicios'])) {
    if (is_array($filters['servicios']) && isset($filters['servicios'][0])) {
        $servicioFiltro = (int)$filters['servicios'][0];
    } elseif (!is_array($filters['servicios'])) {
        $servicioFiltro = (int)$filters['servicios'];
    }
}
$provinciaFiltro = isset($filters['provincia_id']) ? (int)$filters['provincia_id'] : null;
$cantonFiltro    = isset($filters['canton_id']) ? (int)$filters['canton_id'] : null;
$segmentoFiltro  = isset($filters['segmento_id']) ? (int)$filters['segmento_id'] : null;
$tipoFiltro      = isset($filters['tipo_entidad']) ? (string)$filters['tipo_entidad'] : '';

$moduleLabelMap = [
    'comercial'    => ['href' => '/comercial/dashboard',    'label' => 'Comercial'],
    'sistemas'     => ['href' => '/sistemas/dashboard',     'label' => 'Sistemas'],
    'rrhh'         => ['href' => '/rrhh/dashboard',         'label' => 'Recursos Humanos'],
    'redes'        => ['href' => '/redes/dashboard',        'label' => 'Redes'],
    'providencias' => ['href' => '/providencias/dashboard', 'label' => 'Providencias'],
    'cumplimiento' => ['href' => '/cumplimiento/dashboard', 'label' => 'Cumplimiento'],
];
if (!isset($crumbs) || !is_array($crumbs)) {
    $modItem = $moduleLabelMap[$modulePrefix] ?? ['href' => '/' . $modulePrefix, 'label' => ucfirst($modulePrefix)];
    $crumbs  = [$modItem, ['label' => 'Entidades']];
}
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<section class="ent-list" aria-labelledby="ent-list-title">
  <?php if ($toastMessage !== null): ?>
    <div id="ent-toast" class="ent-toast" role="status" aria-live="polite"><?= h($toastMessage) ?></div>
  <?php endif; ?>

  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="ent-list-title" class="ent-title">Entidades</h1>
      <p class="ent-toolbar__caption" aria-live="polite">
        <?= h((string)(int)($total ?? 0)) ?> entidades &middot; Página <?= h((string)$page) ?> de <?= h((string)$pages) ?>
      </p>
    </div>
    <?php if ($canManage): ?>
    <div class="ent-toolbar__actions">
      <a class="btn btn-primary" href="<?= h($basePath) ?>/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nueva entidad
      </a>
    </div>
    <?php endif; ?>
  </header>

  <div class="card ent-filters-card">
    <form
      class="ent-filters"
      action="<?= h($basePath) ?>"
      method="get"
      role="search"
      data-role="entidades-filter-form"
      data-suggest-url="<?= h($basePath) ?>/sugerencias"
      data-cantones-url="/shared/cantones">
      <div class="ent-filters__search">
        <label for="ent-search-input">Entidad o RUC</label>
        <div class="ent-search ent-search--stack">
          <div class="ent-search__field">
            <input
              id="ent-search-input"
              type="text"
              name="q"
              value="<?= h($q) ?>"
              placeholder="Escribe y elige la entidad"
              autocomplete="off"
              spellcheck="false"
              aria-controls="ent-search-suggestions"
              aria-autocomplete="list"
              aria-expanded="false">
            <div id="ent-search-suggestions" class="ent-search__suggestions" data-min-chars="2" role="listbox" hidden></div>
          </div>
        </div>
      </div>
      <div class="ent-filters__grid" data-filters-grid>
        <div class="ent-filters__field" data-advanced-field hidden>
          <label for="ent-filter-servicio">Servicio</label>
          <select id="ent-filter-servicio" name="servicio">
            <option value="">Todos</option>
            <?php foreach ($servicios as $svc):
              $sid   = (int)($svc['id_servicio'] ?? $svc['id'] ?? 0);
              $sname = (string)($svc['nombre_servicio'] ?? $svc['nombre'] ?? '');
              if ($sid < 1) { continue; }
            ?>
              <option value="<?= h((string)$sid) ?>" <?= $sid === $servicioFiltro ? 'selected' : '' ?>>
                <?= h($sname !== '' ? $sname : 'Servicio ' . $sid) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="ent-filters__field" data-advanced-field hidden>
          <label for="ent-filter-provincia">Provincia</label>
          <select id="ent-filter-provincia" name="provincia_id" data-role="entidad-provincia">
            <option value="">Todas</option>
            <?php foreach ($provincias as $prov):
              $pid = (int)($prov['id'] ?? 0);
              if ($pid < 1) { continue; }
            ?>
              <option value="<?= h((string)$pid) ?>" <?= $pid === $provinciaFiltro ? 'selected' : '' ?>>
                <?= h((string)($prov['nombre'] ?? 'Provincia ' . $pid)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="ent-filters__field" data-advanced-field hidden>
          <label for="ent-filter-canton">Cantón</label>
          <select id="ent-filter-canton" name="canton_id" data-role="entidad-canton" data-selected="<?= h((string)($cantonFiltro ?? '')) ?>">
            <option value="">Todos</option>
            <?php foreach ($cantones as $canton):
              $cid = (int)($canton['id'] ?? 0);
              if ($cid < 1) { continue; }
            ?>
              <option value="<?= h((string)$cid) ?>" <?= $cid === $cantonFiltro ? 'selected' : '' ?>>
                <?= h((string)($canton['nombre'] ?? 'Cantón ' . $cid)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="ent-filters__field" data-advanced-field hidden>
          <label for="ent-filter-tipo">Tipo</label>
          <select id="ent-filter-tipo" name="tipo_entidad">
            <option value="">Todos</option>
            <?php foreach ($tiposEntidad as $tipo):
              $tVal = str_replace(' ', '_', strtolower((string)$tipo));
            ?>
              <option value="<?= h($tVal) ?>" <?= $tVal !== '' && $tVal === $tipoFiltro ? 'selected' : '' ?>>
                <?= h(entTipoLabel($tVal)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="ent-filters__field" data-advanced-field hidden>
          <label for="ent-filter-segmento">Segmento</label>
          <select id="ent-filter-segmento" name="id_segmento">
            <option value="">Todos</option>
            <?php foreach ($segmentos as $segmento):
              $sid   = (int)($segmento['id_segmento'] ?? $segmento['id'] ?? 0);
              $sname = (string)($segmento['nombre_segmento'] ?? $segmento['nombre'] ?? '');
              if ($sid < 1) { continue; }
            ?>
              <option value="<?= h((string)$sid) ?>" <?= $sid === $segmentoFiltro ? 'selected' : '' ?>>
                <?= h($sname !== '' ? $sname : 'Segmento ' . $sid) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="ent-filters__actions">
          <button type="button" class="btn btn-ghost" data-action="entidades-toggle-advanced">
            <span class="material-symbols-outlined" aria-hidden="true">tune</span>
            <span data-toggle-label>Más filtros</span>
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

  <?php if (empty($items)): ?>
    <div class="card ent-empty" role="status">
      <span class="material-symbols-outlined ent-empty__icon">domain_disabled</span>
      <p class="ent-empty__text">No se encontraron entidades con los filtros aplicados.</p>
    </div>
  <?php else: ?>
    <div class="ent-list-wrap">
      <table class="ent-table" role="grid" aria-label="Listado de entidades">
        <thead>
          <tr>
            <th>Entidad</th>
            <th>Tipo · Clasificación</th>
            <th class="ent-col-loc">Ubicación</th>
            <th class="ent-col-svc">Servicios</th>
            <th class="ent-col-precio">Facturación</th>
            <?php if ($canManage): ?>
            <th class="ent-col-act">Acciones</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $row):
            $entityId    = (int)($row['id'] ?? $row['id_cooperativa'] ?? 0);
            $nombre      = (string)($row['nombre'] ?? 'Entidad');
            $tipo        = (string)($row['tipo_entidad'] ?? '');
            $ruc         = (string)($row['ruc'] ?? '');
            $location    = entLocation($row);
            $services    = entServices($row);
            $clasif      = entClasificacion($row);
            $facturacion = (float)($row['facturacion_total'] ?? 0.0);
          ?>
            <tr class="ent-row">
              <td class="ent-cell-name">
                <span class="ent-row__nombre"><?= h($nombre) ?></span>
                <?php if ($ruc !== ''): ?>
                  <span class="ent-row__ruc">RUC <?= h($ruc) ?></span>
                <?php endif; ?>
              </td>
              <td class="ent-cell-meta">
                <div class="ent-row__meta">
                  <?php if ($tipo !== ''): ?>
                    <span class="ent-badge-tipo"><?= h(entTipoLabel($tipo)) ?></span>
                  <?php endif; ?>
                  <?php if ($clasif !== null): ?>
                    <span class="ent-badge-clasif ent-badge-clasif--<?= h($clasif['tipo']) ?>"><?= h($clasif['label']) ?></span>
                  <?php endif; ?>
                </div>
              </td>
              <td class="ent-cell-loc">
                <?= $location !== '' ? h($location) : '<span class="ent-row__empty">—</span>' ?>
              </td>
              <td class="ent-cell-svc">
                <div class="ent-row__services">
                  <?php if (empty($services)): ?>
                    <span class="ent-row__empty">—</span>
                  <?php else: ?>
                    <?php foreach (array_slice($services, 0, 3) as $svc): ?>
                      <span class="ent-badge-svc"><?= h($svc) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($services) > 3): ?>
                      <span class="ent-badge-more">+<?= count($services) - 3 ?></span>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
              <td class="ent-cell-precio">
                <span class="ent-row__precio"><?= h(entPrecio($facturacion)) ?></span>
              </td>
              <?php if ($canManage): ?>
              <td class="ent-cell-act">
                <div class="ent-row__actions">
                  <a class="btn btn-outline ent-btn-act" href="<?= h($basePath) ?>/editar?id=<?= h((string)$entityId) ?>">
                    <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                    Editar
                  </a>
                  <form method="post" action="<?= h($basePath) ?>/eliminar" class="ent-del-form">
                    <input type="hidden" name="id" value="<?= h((string)$entityId) ?>">
                    <button type="submit" class="btn btn-danger ent-btn-act" onclick="return confirm('¿Eliminar la entidad <?= h($nombre) ?>?')">
                      <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                      Eliminar
                    </button>
                  </form>
                </div>
              </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
      ent_render_pagination([
        'page'       => $page,
        'pages'      => $pages,
        'prev_url'   => entBuildUrl($prev, $filters, $perPage, $basePath),
        'next_url'   => entBuildUrl($next, $filters, $perPage, $basePath),
        'aria_label' => 'Paginación de entidades',
        'class'      => 'pagination',
        'prev_label' => 'Anterior',
        'next_label' => 'Siguiente',
        'info_label' => 'Página ' . $page . ' de ' . $pages,
        'rel_prev'   => 'prev',
        'rel_next'   => 'next',
      ]);
    ?>
  <?php endif; ?>
</section>

<style>
.ent-filters-card {
  padding: 1.25rem;
  margin-bottom: 1.25rem;
}
.ent-filters {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.ent-filters__grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  align-items: flex-end;
}
.ent-filters__field {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  min-width: 150px;
  flex: 1;
}
.ent-filters__field label { font-size: 0.8125rem; color: #374151; font-weight: 500; }
.ent-filters__field select,
.ent-filters__field input {
  padding: 0.4375rem 0.625rem;
  border: 1px solid #e5e7eb;
  border-radius: 0.375rem;
  font-size: 0.875rem;
  background: #fff;
  color: #1f2937;
}
.ent-filters__actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  flex-shrink: 0;
}
.ent-list-wrap {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
  margin-bottom: 1rem;
}
.ent-table {
  width: 100%;
  border-collapse: collapse;
}
.ent-table thead tr {
  background: #f9fafb;
  border-bottom: 2px solid #e5e7eb;
}
.ent-table th {
  padding: 0.875rem 1rem;
  text-align: center;
  font-size: 0.75rem;
  font-weight: 700;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}
.ent-row {
  border-bottom: 1px solid rgba(0,0,0,0.06);
}
.ent-row:last-child { border-bottom: none; }
.ent-table tbody tr:nth-child(odd)  { background: rgba(30, 58, 95, 0.15); }
.ent-table tbody tr:nth-child(even) { background: rgba(249, 115, 22, 0.15); }
.ent-table tbody tr:nth-child(odd):hover  { background: rgba(30, 58, 95, 0.22); }
.ent-table tbody tr:nth-child(even):hover { background: rgba(249, 115, 22, 0.22); }
.ent-row td {
  padding: 0.875rem 1rem;
  vertical-align: middle;
  text-align: center;
}
.ent-cell-name {
  min-width: 180px;
  text-align: left !important;
}
.ent-row__nombre {
  display: block;
  font-weight: 600;
  font-size: 0.9375rem;
  color: #1f2937;
}
.ent-row__ruc {
  display: block;
  font-size: 0.8125rem;
  color: #6b7280;
  margin-top: 0.125rem;
}
.ent-row__meta {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  align-items: center;
}
.ent-badge-tipo {
  display: inline-block;
  font-size: 0.8125rem;
  font-weight: 600;
  padding: 0.2rem 0.625rem;
  border-radius: 9999px;
  background: #eff6ff;
  color: #1d4ed8;
  white-space: nowrap;
}
.ent-badge-clasif {
  display: inline-block;
  font-size: 0.8125rem;
  font-weight: 600;
  padding: 0.2rem 0.625rem;
  border-radius: 9999px;
  white-space: nowrap;
}
.ent-badge-clasif--seg   { background: #f0fdf4; color: #15803d; }
.ent-badge-clasif--grupo { background: #faf5ff; color: #7c3aed; }
.ent-cell-loc {
  font-size: 0.875rem;
  color: #374151;
  white-space: nowrap;
}
.ent-row__services {
  display: flex;
  flex-wrap: wrap;
  gap: 0.3rem;
  align-items: center;
  justify-content: center;
}
.ent-badge-svc {
  display: inline-block;
  font-size: 0.8125rem;
  padding: 0.2rem 0.5rem;
  border-radius: 9999px;
  background: #fff7ed;
  color: #c2410c;
  border: 1px solid #fed7aa;
  white-space: nowrap;
}
.ent-badge-more {
  font-size: 0.8125rem;
  color: #6b7280;
  font-weight: 600;
}
.ent-row__empty { color: #d1d5db; }
.ent-row__precio {
  font-size: 0.875rem;
  font-weight: 700;
  color: #1f2937;
  white-space: nowrap;
}
.ent-row__actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  justify-content: center;
  white-space: nowrap;
  flex-wrap: wrap;
}
.ent-btn-act {
  font-size: 0.875rem;
  padding: 0.4375rem 0.875rem;
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}
.ent-btn-act .material-symbols-outlined { font-size: 1rem; }
.ent-del-form { display: inline-flex; }
.ent-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 3rem 2rem;
  gap: 1rem;
  text-align: center;
}
.ent-empty__icon { font-size: 3rem; color: #d1d5db; }
.ent-empty__text { color: #6b7280; margin: 0; font-size: 0.9375rem; }
@media (max-width: 1100px) {
  .ent-col-loc, .ent-col-precio { display: none; }
}
@media (max-width: 750px) {
  .ent-col-svc { display: none; }
}
@media (max-width: 500px) {
  .ent-btn-act { padding: 0.375rem 0.5rem; font-size: 0.8rem; }
}
</style>

<script src="/js/entidades-filters.js" defer></script>
<script src="/js/entidades-typeahead.js" defer></script>
<?php if ($toastMessage !== null): ?>
<script>
(function () {
  var toast = document.getElementById('ent-toast');
  if (!toast) { return; }
  setTimeout(function () {
    toast.style.transition = 'opacity .4s ease';
    toast.style.opacity = '0';
    setTimeout(function () { if (toast.parentNode) { toast.parentNode.removeChild(toast); } }, 400);
  }, 8000);
})();
</script>
<?php endif; ?>
