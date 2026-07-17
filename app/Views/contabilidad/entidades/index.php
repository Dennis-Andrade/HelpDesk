<?php
use App\Services\Shared\Pagination;
function cent_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function cent_tipoLabel(string $tipo): string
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
    ];
    return $map[$tipo] ?? ucwords(str_replace('_', ' ', $tipo));
}
function cent_clasificacion(array $row): ?array
{
    $tipo = (string)($row['tipo_entidad'] ?? '');
    if ($tipo === 'cooperativa') {
        $seg = trim((string)($row['segmento_nombre'] ?? $row['segmento'] ?? ''));
        return $seg !== '' ? ['tipo' => 'seg', 'label' => $seg] : null;
    }
    if ($tipo === 'caja_ahorros' || $tipo === 'banca_segundo_piso') {
        $g = trim((string)($row['grupo_entidad'] ?? ''));
        $n = (int)$g;
        return $n > 0 ? ['tipo' => 'grupo', 'label' => 'Grupo ' . $n] : null;
    }
    return null;
}
function cent_precio(float $v): string
{
    return $v > 0.005 ? '$' . number_format($v, 2, '.', ',') : '—';
}
function cent_serviciosList($row): array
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
function cent_location($row): string
{
    $prov   = trim((string)($row['provincia_nombre'] ?? $row['provincia'] ?? ''));
    $canton = trim((string)($row['canton_nombre'] ?? $row['canton'] ?? ''));
    if ($prov === '' && $canton === '') { return ''; }
    if ($prov === '') { return $canton; }
    if ($canton === '') { return $prov; }
    return $prov . ' · ' . $canton;
}
function cent_buildUrl(array $filters, int $page, int $perPage): string
{
    $params = array_merge($filters, ['page' => $page, 'perPage' => $perPage]);
    return '/contabilidad/entidades?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

$items        = isset($items) && is_array($items) ? $items : [];
$filters      = isset($filters) && is_array($filters) ? $filters : [];
$servicios    = isset($servicios) && is_array($servicios) ? $servicios : [];
$segmentos    = isset($segmentos) && is_array($segmentos) ? $segmentos : [];
$provincias   = isset($provincias) && is_array($provincias) ? $provincias : [];
$cantones     = isset($cantones) && is_array($cantones) ? $cantones : [];
$tiposEntidad = isset($tiposEntidad) && is_array($tiposEntidad) ? $tiposEntidad : [];
$stats        = isset($stats) && is_array($stats) ? $stats : [];
$toastMessage = isset($toastMessage) && $toastMessage !== '' ? (string)$toastMessage : null;
$q            = isset($q) ? (string)$q : '';

$pagination = Pagination::fromRequest(['page' => (int)($page ?? 1), 'perPage' => (int)($perPage ?? 10)], 1, (int)($perPage ?? 10), (int)($total ?? 0));
$page    = $pagination->page;
$perPage = $pagination->perPage;
$pages   = $pagination->pages();
$prev    = max(1, $page - 1);
$next    = min($pages, $page + 1);

$servicioFiltro = null;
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

$statsSegmento = isset($stats['por_segmento']) && is_array($stats['por_segmento']) ? $stats['por_segmento'] : [];
$statsTipo     = isset($stats['por_tipo'])     && is_array($stats['por_tipo'])     ? $stats['por_tipo']     : [];
$statsServicio = isset($stats['por_servicio']) && is_array($stats['por_servicio']) ? $stats['por_servicio'] : [];
$totalEntidades = (int)($total ?? 0);

$crumbs = [['href' => '/contabilidad/dashboard', 'label' => 'Contabilidad'], ['label' => 'Entidades']];
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<section class="ent-list" aria-labelledby="cent-title">
  <?php if ($toastMessage !== null): ?>
    <div id="ent-toast" class="ent-toast" role="status" aria-live="polite"><?= cent_h($toastMessage) ?></div>
  <?php endif; ?>

  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="cent-title" class="ent-title">Entidades</h1>
      <p class="ent-toolbar__caption" aria-live="polite">
        <?= cent_h((string)$totalEntidades) ?> entidades &middot; Página <?= cent_h((string)$page) ?> de <?= cent_h((string)$pages) ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-primary" href="/contabilidad/entidades/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nueva entidad
      </a>
    </div>
  </header>

  <div class="card cent-filters-card">
    <form
      class="cent-filters"
      action="/contabilidad/entidades"
      method="get"
      role="search"
      data-role="entidades-filter-form"
      data-suggest-url="/contabilidad/entidades/sugerencias"
      data-cantones-url="/shared/cantones">
      <div class="ent-filters__search">
        <label for="cent-search-input">Entidad o RUC</label>
        <div class="ent-search ent-search--stack">
          <div class="ent-search__field">
            <input
              id="cent-search-input"
              type="text"
              name="q"
              value="<?= cent_h($q) ?>"
              placeholder="Escribe y elige la entidad"
              autocomplete="off"
              spellcheck="false"
              aria-controls="cent-search-suggestions"
              aria-autocomplete="list"
              aria-expanded="false">
            <div id="cent-search-suggestions" class="ent-search__suggestions" data-min-chars="2" role="listbox" hidden></div>
          </div>
        </div>
      </div>
      <div class="cent-filters__grid" data-filters-grid>
        <div class="cent-filters__field" data-advanced-field hidden>
          <label for="cent-filter-servicio">Servicio</label>
          <select id="cent-filter-servicio" name="servicio">
            <option value="">Todos</option>
            <?php foreach ($servicios as $svc):
              $sid   = (int)($svc['id_servicio'] ?? $svc['id'] ?? 0);
              $sname = (string)($svc['nombre_servicio'] ?? $svc['nombre'] ?? '');
              if ($sid < 1) { continue; }
            ?>
              <option value="<?= cent_h((string)$sid) ?>" <?= $sid === $servicioFiltro ? 'selected' : '' ?>>
                <?= cent_h($sname !== '' ? $sname : 'Servicio ' . $sid) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="cent-filters__field" data-advanced-field hidden>
          <label for="cent-filter-provincia">Provincia</label>
          <select id="cent-filter-provincia" name="provincia_id" data-role="entidad-provincia">
            <option value="">Todas</option>
            <?php foreach ($provincias as $prov):
              $pid = (int)($prov['id'] ?? 0);
              if ($pid < 1) { continue; }
            ?>
              <option value="<?= cent_h((string)$pid) ?>" <?= $pid === $provinciaFiltro ? 'selected' : '' ?>>
                <?= cent_h((string)($prov['nombre'] ?? 'Provincia ' . $pid)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="cent-filters__field" data-advanced-field hidden>
          <label for="cent-filter-canton">Cantón</label>
          <select id="cent-filter-canton" name="canton_id" data-role="entidad-canton" data-selected="<?= cent_h((string)($cantonFiltro ?? '')) ?>">
            <option value="">Todos</option>
            <?php foreach ($cantones as $canton):
              $cid = (int)($canton['id'] ?? 0);
              if ($cid < 1) { continue; }
            ?>
              <option value="<?= cent_h((string)$cid) ?>" <?= $cid === $cantonFiltro ? 'selected' : '' ?>>
                <?= cent_h((string)($canton['nombre'] ?? 'Cantón ' . $cid)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="cent-filters__field" data-advanced-field hidden>
          <label for="cent-filter-tipo">Tipo</label>
          <select id="cent-filter-tipo" name="tipo_entidad">
            <option value="">Todos</option>
            <?php foreach ($tiposEntidad as $tipo):
              $tVal = str_replace(' ', '_', strtolower((string)$tipo));
            ?>
              <option value="<?= cent_h($tVal) ?>" <?= $tVal !== '' && $tVal === $tipoFiltro ? 'selected' : '' ?>>
                <?= cent_h(cent_tipoLabel($tVal)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="cent-filters__field" data-advanced-field hidden>
          <label for="cent-filter-segmento">Segmento</label>
          <select id="cent-filter-segmento" name="id_segmento">
            <option value="">Todos</option>
            <?php foreach ($segmentos as $segmento):
              $sid   = (int)($segmento['id_segmento'] ?? $segmento['id'] ?? 0);
              $sname = (string)($segmento['nombre_segmento'] ?? $segmento['nombre'] ?? '');
              if ($sid < 1) { continue; }
            ?>
              <option value="<?= cent_h((string)$sid) ?>" <?= $sid === $segmentoFiltro ? 'selected' : '' ?>>
                <?= cent_h($sname !== '' ? $sname : 'Segmento ' . $sid) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="cent-filters__actions">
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

  <div class="cent-stats">
    <div class="cent-stat-card cent-stat-card--total">
      <div class="cent-stat-card__icon">
        <span class="material-symbols-outlined" aria-hidden="true">domain</span>
      </div>
      <div class="cent-stat-card__body">
        <span class="cent-stat-card__number"><?= cent_h((string)$totalEntidades) ?></span>
        <span class="cent-stat-card__label">Total entidades</span>
      </div>
    </div>

    <div class="cent-stat-card">
      <div class="cent-stat-card__head">
        <span class="material-symbols-outlined" aria-hidden="true">category</span>
        <span>Por segmento</span>
      </div>
      <ul class="cent-stat-list">
        <?php if (empty($statsSegmento)): ?>
          <li class="cent-stat-list__empty">Sin datos</li>
        <?php else: ?>
          <?php foreach ($statsSegmento as $row): ?>
            <li class="cent-stat-list__item">
              <span class="cent-stat-list__label"><?= cent_h((string)($row['label'] ?? '')) ?></span>
              <span class="cent-stat-list__count"><?= cent_h((string)(int)($row['total'] ?? 0)) ?></span>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </div>

    <div class="cent-stat-card">
      <div class="cent-stat-card__head">
        <span class="material-symbols-outlined" aria-hidden="true">account_balance</span>
        <span>Por tipo de entidad</span>
      </div>
      <ul class="cent-stat-list">
        <?php if (empty($statsTipo)): ?>
          <li class="cent-stat-list__empty">Sin datos</li>
        <?php else: ?>
          <?php foreach ($statsTipo as $row): ?>
            <li class="cent-stat-list__item">
              <span class="cent-stat-list__label"><?= cent_h(cent_tipoLabel((string)($row['label'] ?? ''))) ?></span>
              <span class="cent-stat-list__count"><?= cent_h((string)(int)($row['total'] ?? 0)) ?></span>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </div>

    <div class="cent-stat-card">
      <div class="cent-stat-card__head">
        <span class="material-symbols-outlined" aria-hidden="true">construction</span>
        <span>Por servicio</span>
      </div>
      <ul class="cent-stat-list">
        <?php if (empty($statsServicio)): ?>
          <li class="cent-stat-list__empty">Sin datos</li>
        <?php else: ?>
          <?php foreach ($statsServicio as $row): ?>
            <li class="cent-stat-list__item">
              <span class="cent-stat-list__label"><?= cent_h((string)($row['label'] ?? '')) ?></span>
              <span class="cent-stat-list__count"><?= cent_h((string)(int)($row['total'] ?? 0)) ?></span>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div class="card cent-empty" role="status">
      <span class="material-symbols-outlined cent-empty__icon">domain_disabled</span>
      <p class="cent-empty__text">No se encontraron entidades con los filtros aplicados.</p>
    </div>
  <?php else: ?>
    <div class="cent-list-wrap">
      <table class="cent-table" role="grid" aria-label="Listado de entidades">
        <thead>
          <tr>
            <th>Entidad</th>
            <th>Tipo · Segmento</th>
            <th>Ubicación</th>
            <th>Servicios</th>
            <th>Facturación</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $row):
            $entityId   = (int)($row['id'] ?? $row['id_cooperativa'] ?? 0);
            $nombre     = (string)($row['nombre'] ?? 'Entidad');
            $tipo       = (string)($row['tipo_entidad'] ?? '');
            $location   = cent_location($row);
            $ruc        = (string)($row['ruc'] ?? '');
            $services   = cent_serviciosList($row);
            $clasif     = cent_clasificacion($row);
            $facturacion = (float)($row['facturacion_total'] ?? 0.0);
          ?>
            <tr class="cent-row">
              <td class="cent-cell-name">
                <span class="cent-row__nombre"><?= cent_h($nombre) ?></span>
                <?php if ($ruc !== ''): ?>
                  <span class="cent-row__ruc">RUC <?= cent_h($ruc) ?></span>
                <?php endif; ?>
              </td>
              <td class="cent-cell-meta">
                <div class="cent-row__meta">
                  <?php if ($tipo !== ''): ?>
                    <span class="cent-badge-tipo"><?= cent_h(cent_tipoLabel($tipo)) ?></span>
                  <?php endif; ?>
                  <?php if ($clasif !== null): ?>
                    <span class="cent-badge-clasif cent-badge-clasif--<?= cent_h($clasif['tipo']) ?>"><?= cent_h($clasif['label']) ?></span>
                  <?php endif; ?>
                </div>
              </td>
              <td class="cent-cell-loc">
                <?= $location !== '' ? cent_h($location) : '<span class="cent-row__empty">—</span>' ?>
              </td>
              <td class="cent-cell-svc">
                <div class="cent-row__services">
                  <?php if (empty($services)): ?>
                    <span class="cent-row__empty">—</span>
                  <?php else: ?>
                    <?php foreach (array_slice($services, 0, 3) as $svc): ?>
                      <span class="cent-badge-svc"><?= cent_h($svc) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($services) > 3): ?>
                      <span class="cent-badge-more">+<?= count($services) - 3 ?></span>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
              <td class="cent-cell-precio">
                <span class="cent-row__precio"><?= cent_h(cent_precio($facturacion)) ?></span>
              </td>
              <td class="cent-cell-act">
                <div class="cent-row__actions">
                  <a class="btn btn-outline cent-btn-act" href="/contabilidad/entidades/editar?id=<?= cent_h((string)$entityId) ?>">
                    <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                    Editar
                  </a>
                  <form method="post" action="/contabilidad/entidades/eliminar" class="cent-del-form">
                    <input type="hidden" name="id" value="<?= cent_h((string)$entityId) ?>">
                    <button type="submit" class="btn btn-danger cent-btn-act" onclick="return confirm('¿Eliminar la entidad <?= cent_h($nombre) ?>?')">
                      <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                      Eliminar
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
      ent_render_pagination([
        'page'       => $page,
        'pages'      => $pages,
        'prev_url'   => cent_buildUrl($filters, $prev, $perPage),
        'next_url'   => cent_buildUrl($filters, $next, $perPage),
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
.cent-filters-card {
  padding: 1.25rem;
  margin-bottom: 1.25rem;
}
.cent-filters {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.cent-filters__grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  align-items: flex-end;
}
.cent-filters__field {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  min-width: 150px;
  flex: 1;
}
.cent-filters__field label { font-size: 0.8125rem; color: #374151; font-weight: 500; }
.cent-filters__field select, .cent-filters__field input {
  padding: 0.4375rem 0.625rem;
  border: 1px solid #e5e7eb;
  border-radius: 0.375rem;
  font-size: 0.875rem;
  background: #fff;
  color: #1f2937;
}
.cent-filters__actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  flex-shrink: 0;
}

.cent-stats {
  display: grid;
  grid-template-columns: auto 1fr 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1.25rem;
}
@media (max-width: 1024px) { .cent-stats { grid-template-columns: 1fr 1fr; } }
@media (max-width: 600px)  { .cent-stats { grid-template-columns: 1fr; } }

.cent-stat-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  padding: 1rem 1.125rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.cent-stat-card--total {
  display: flex;
  align-items: center;
  gap: 1rem;
  min-width: 160px;
}
.cent-stat-card__icon {
  width: 3rem;
  height: 3rem;
  border-radius: 0.625rem;
  background: #eff6ff;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.cent-stat-card__icon .material-symbols-outlined {
  font-size: 1.625rem;
  color: #3b82f6;
}
.cent-stat-card__body {
  display: flex;
  flex-direction: column;
  gap: 0.125rem;
}
.cent-stat-card__number {
  font-size: 2rem;
  font-weight: 800;
  color: #1f2937;
  line-height: 1;
}
.cent-stat-card__label {
  font-size: 0.8125rem;
  color: #6b7280;
  font-weight: 500;
}
.cent-stat-card__head {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.8125rem;
  font-weight: 600;
  color: #374151;
  margin-bottom: 0.625rem;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid #f3f4f6;
}
.cent-stat-card__head .material-symbols-outlined { font-size: 1rem; color: #9ca3af; }

.cent-stat-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.375rem;
}
.cent-stat-list__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  font-size: 0.8125rem;
}
.cent-stat-list__label {
  color: #4b5563;
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.cent-stat-list__count {
  font-weight: 700;
  color: #1f2937;
  background: #f3f4f6;
  border-radius: 9999px;
  padding: 0.0625rem 0.5rem;
  font-size: 0.75rem;
  flex-shrink: 0;
}
.cent-stat-list__empty {
  font-size: 0.8125rem;
  color: #9ca3af;
  font-style: italic;
}

.cent-list-wrap {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
  margin-bottom: 1rem;
}
.cent-table {
  width: 100%;
  border-collapse: collapse;
}
.cent-table thead tr {
  background: #f9fafb;
  border-bottom: 2px solid #e5e7eb;
}
.cent-table th {
  padding: 0.875rem 1rem;
  text-align: center;
  font-size: 0.75rem;
  font-weight: 700;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}
.cent-row {
  border-bottom: 1px solid rgba(0,0,0,0.06);
}
.cent-row:last-child { border-bottom: none; }
.cent-table tbody tr:nth-child(odd)  { background: rgba(30, 58, 95, 0.15); }
.cent-table tbody tr:nth-child(even) { background: rgba(249, 115, 22, 0.15); }
.cent-table tbody tr:nth-child(odd):hover  { background: rgba(30, 58, 95, 0.22); }
.cent-table tbody tr:nth-child(even):hover { background: rgba(249, 115, 22, 0.22); }
.cent-row td {
  padding: 0.875rem 1rem;
  vertical-align: middle;
  text-align: center;
}
.cent-cell-name {
  min-width: 200px;
  text-align: left !important;
}
.cent-row__nombre {
  display: block;
  font-weight: 600;
  font-size: 0.9375rem;
  color: #1f2937;
}
.cent-row__ruc {
  display: block;
  font-size: 0.8125rem;
  color: #6b7280;
  margin-top: 0.125rem;
}
.cent-row__meta {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  align-items: center;
}
.cent-badge-tipo {
  display: inline-block;
  font-size: 0.8125rem;
  font-weight: 600;
  padding: 0.2rem 0.625rem;
  border-radius: 9999px;
  background: #eff6ff;
  color: #1d4ed8;
  white-space: nowrap;
}
.cent-badge-clasif {
  display: inline-block;
  font-size: 0.8125rem;
  font-weight: 600;
  padding: 0.2rem 0.625rem;
  border-radius: 9999px;
  white-space: nowrap;
}
.cent-badge-clasif--seg   { background: #f0fdf4; color: #15803d; }
.cent-badge-clasif--grupo { background: #faf5ff; color: #7c3aed; }
.cent-cell-loc {
  font-size: 0.875rem;
  color: #374151;
  white-space: nowrap;
}
.cent-row__services {
  display: flex;
  flex-wrap: wrap;
  gap: 0.3rem;
  align-items: center;
  justify-content: center;
}
.cent-badge-svc {
  display: inline-block;
  font-size: 0.8125rem;
  padding: 0.2rem 0.5rem;
  border-radius: 9999px;
  background: #fff7ed;
  color: #c2410c;
  border: 1px solid #fed7aa;
  white-space: nowrap;
}
.cent-badge-more {
  font-size: 0.8125rem;
  color: #6b7280;
  font-weight: 600;
}
.cent-row__empty { color: #d1d5db; }
.cent-row__precio {
  font-size: 0.875rem;
  font-weight: 700;
  color: #1f2937;
  white-space: nowrap;
}
.cent-row__actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  justify-content: center;
  white-space: nowrap;
  flex-wrap: wrap;
}
.cent-btn-act {
  font-size: 0.875rem;
  padding: 0.4375rem 0.875rem;
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}
.cent-btn-act .material-symbols-outlined { font-size: 1rem; }
.cent-del-form { display: inline-flex; }
.cent-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 3rem 2rem;
  gap: 1rem;
  text-align: center;
}
.cent-empty__icon { font-size: 3rem; color: #d1d5db; }
.cent-empty__text { color: #6b7280; margin: 0; font-size: 0.9375rem; }

@media (max-width: 1100px) {
  .cent-table th:nth-child(3),
  .cent-table th:nth-child(5),
  .cent-row td:nth-child(3),
  .cent-row td:nth-child(5) { display: none; }
}
@media (max-width: 750px) {
  .cent-table th:nth-child(4),
  .cent-row td:nth-child(4) { display: none; }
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
