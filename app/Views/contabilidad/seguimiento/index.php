<?php
function crep_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function crep_fecha(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return (string)$value;
    }
    $mesesCortos = [
        'January' => 'ene', 'February' => 'feb', 'March' => 'mar', 'April' => 'abr',
        'May' => 'may', 'June' => 'jun', 'July' => 'jul', 'August' => 'ago',
        'September' => 'sep', 'October' => 'oct', 'November' => 'nov', 'December' => 'dic',
    ];
    $out = date('d M Y', $ts);
    return str_replace(array_keys($mesesCortos), array_values($mesesCortos), $out);
}
function crep_mesLabel(int $mes, int $anio): string
{
    $nombres = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    return ($nombres[$mes] ?? 'Mes') . ' ' . $anio;
}
function crep_moduloColor(string $modulo): string
{
    $map = [
        'Contabilidad' => '#3b82f6',
        'Comercial'    => '#f59e0b',
        'Sistemas'     => '#6366f1',
        'Cumplimiento' => '#10b981',
        'Providencias' => '#ef4444',
        'RRHH'         => '#ec4899',
        'Redes'        => '#06b6d4',
    ];
    return $map[$modulo] ?? '#9ca3af';
}
function crep_navUrl(int $mes, int $anio, string $q): string
{
    $params = ['mes' => $mes, 'anio' => $anio];
    if ($q !== '') {
        $params['q'] = $q;
    }
    return '/contabilidad/seguimiento?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

$grouped = isset($grouped) && is_array($grouped) ? $grouped : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$toast   = isset($toast) && is_array($toast) ? $toast : null;
$mes     = isset($mes) ? (int)$mes : (int)date('n');
$anio    = isset($anio) ? (int)$anio : (int)date('Y');
$q       = isset($filters['q']) ? trim((string)$filters['q']) : '';

$prevMes  = $mes === 1  ? 12 : $mes - 1;
$prevAnio = $mes === 1  ? $anio - 1 : $anio;
$nextMes  = $mes === 12 ? 1  : $mes + 1;
$nextAnio = $mes === 12 ? $anio + 1 : $anio;

$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<section class="ent-list" aria-labelledby="reporte-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="reporte-title" class="ent-title">Reporte Actividades</h1>
      <p class="ent-toolbar__caption">Vista consolidada de gestiones y tickets por entidad</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-primary" href="/contabilidad/seguimiento/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add_task</span>
        Nueva actividad
      </a>
    </div>
  </header>

  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= crep_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= crep_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>

  <div class="reporte-controls">
    <div class="reporte-month-nav">
      <a class="reporte-month-arrow" href="<?= crep_h(crep_navUrl($prevMes, $prevAnio, $q)) ?>" aria-label="Mes anterior">
        <span class="material-symbols-outlined">chevron_left</span>
      </a>
      <span class="reporte-month-label"><?= crep_h(crep_mesLabel($mes, $anio)) ?></span>
      <a class="reporte-month-arrow" href="<?= crep_h(crep_navUrl($nextMes, $nextAnio, $q)) ?>" aria-label="Mes siguiente">
        <span class="material-symbols-outlined">chevron_right</span>
      </a>
    </div>
    <form class="reporte-search-form" id="reporte-search-form" method="get" action="/contabilidad/seguimiento">
      <input type="hidden" name="mes" value="<?= crep_h((string)$mes) ?>">
      <input type="hidden" name="anio" value="<?= crep_h((string)$anio) ?>">
      <div class="reporte-search-wrap" id="reporte-search-wrap">
        <span class="material-symbols-outlined reporte-search-icon" aria-hidden="true">search</span>
        <input
          type="text"
          name="q"
          id="reporte-search-input"
          value="<?= crep_h($q) ?>"
          placeholder="Buscar entidad..."
          class="reporte-search-input"
          autocomplete="off">
        <?php if ($q !== ''): ?>
          <a class="reporte-search-clear" href="<?= crep_h(crep_navUrl($mes, $anio, '')) ?>" aria-label="Limpiar">
            <span class="material-symbols-outlined">close</span>
          </a>
        <?php endif; ?>
        <ul class="reporte-ac-list" id="reporte-ac-list" hidden role="listbox" aria-label="Sugerencias de entidades"></ul>
      </div>
      <button type="submit" class="btn btn-outline">Buscar</button>
    </form>
  </div>

  <?php if (empty($grouped)): ?>
    <div class="card reporte-empty" role="status">
      <span class="material-symbols-outlined reporte-empty__icon">history</span>
      <p class="reporte-empty__text">
        <?= $q !== ''
          ? 'No hay entidades que coincidan con la búsqueda.'
          : 'No hay actividades registradas en ' . crep_h(crep_mesLabel($mes, $anio)) . '.' ?>
      </p>
    </div>
  <?php else: ?>
    <div class="reporte-grid">
      <?php foreach ($grouped as $group):
        $coopId     = (int)($group['id_cooperativa'] ?? 0);
        $coopNombre = (string)($group['cooperativa'] ?? '');
        $activities = isset($group['activities']) && is_array($group['activities']) ? $group['activities'] : [];
        $total      = count($activities);

        $modulosPresentes = [];
        foreach ($activities as $act) {
            $m = (string)($act['modulo'] ?? '');
            if ($m !== '' && !in_array($m, $modulosPresentes, true)) {
                $modulosPresentes[] = $m;
            }
        }
      ?>
        <div class="reporte-entity-card">
          <div class="reporte-entity-name">
            <span class="material-symbols-outlined" aria-hidden="true">domain</span>
            <span><?= crep_h($coopNombre) ?></span>
          </div>
          <div class="reporte-entity-tags">
            <?php foreach ($modulosPresentes as $mod):
              $col = crep_moduloColor($mod);
            ?>
              <span class="reporte-mod-tag" style="background:<?= crep_h($col) ?>18;color:<?= crep_h($col) ?>;border:1px solid <?= crep_h($col) ?>40;">
                <?= crep_h($mod) ?>
              </span>
            <?php endforeach; ?>
          </div>
          <div class="reporte-entity-count">
            <span class="material-symbols-outlined" aria-hidden="true">event_note</span>
            <?= crep_h((string)$total) ?> actividad<?= $total !== 1 ? 'es' : '' ?> este mes
          </div>
          <div class="reporte-entity-actions">
            <button
              type="button"
              class="btn reporte-btn-historial reporte-historial-btn"
              data-coop-id="<?= crep_h((string)$coopId) ?>"
              data-coop-nombre="<?= crep_h($coopNombre) ?>">
              <span class="material-symbols-outlined" aria-hidden="true">history</span>
              Ver historial
            </button>
            <a
              class="btn reporte-btn-exportar"
              href="/contabilidad/seguimiento/exportar-entidad?coop_id=<?= crep_h((string)$coopId) ?>"
              download>
              <span class="material-symbols-outlined" aria-hidden="true">download</span>
              Exportar
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<div id="historial-modal" class="crep-modal" hidden aria-modal="true" role="dialog" aria-labelledby="historial-modal-title">
  <div class="crep-modal__backdrop" id="historial-modal-backdrop"></div>
  <div class="crep-modal__panel">
    <header class="crep-modal__header">
      <div class="crep-modal__header-lead">
        <span class="material-symbols-outlined" aria-hidden="true">domain</span>
        <h2 class="crep-modal__title" id="historial-modal-title"></h2>
      </div>
      <button type="button" class="crep-modal__close" id="historial-modal-close" aria-label="Cerrar">
        <span class="material-symbols-outlined">close</span>
      </button>
    </header>
    <div class="crep-modal__body" id="historial-modal-body">
      <div class="crep-modal__loading">
        <span class="material-symbols-outlined crep-spin">progress_activity</span>
        Cargando historial...
      </div>
    </div>
  </div>
</div>

<style>
.reporte-controls {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 1.5rem;
}
.reporte-month-nav {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.5rem;
  padding: 0.375rem 0.75rem;
}
.reporte-month-arrow {
  display: flex;
  align-items: center;
  color: #6b7280;
  text-decoration: none;
  border-radius: 0.25rem;
  padding: 0.125rem;
  transition: color 0.15s, background 0.15s;
}
.reporte-month-arrow:hover {
  color: #1f2937;
  background: #f3f4f6;
}
.reporte-month-label {
  font-size: 0.9375rem;
  font-weight: 600;
  color: #1f2937;
  min-width: 10rem;
  text-align: center;
}
.reporte-search-form {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex: 1;
  min-width: 0;
}
.reporte-search-wrap {
  position: relative;
  flex: 1;
  min-width: 0;
}
.reporte-search-icon {
  position: absolute;
  left: 0.625rem;
  top: 50%;
  transform: translateY(-50%);
  font-size: 1.125rem;
  color: #9ca3af;
  pointer-events: none;
}
.reporte-search-input {
  width: 100%;
  padding: 0.5rem 2rem 0.5rem 2.25rem;
  border: 1px solid #e5e7eb;
  border-radius: 0.5rem;
  font-size: 0.875rem;
  background: #fff;
  color: #1f2937;
  outline: none;
  transition: border-color 0.15s;
}
.reporte-search-input:focus {
  border-color: #3b82f6;
}
.reporte-search-clear {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  display: flex;
  align-items: center;
  color: #9ca3af;
  text-decoration: none;
}
.reporte-search-clear:hover { color: #6b7280; }
.reporte-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3rem 2rem;
  text-align: center;
  gap: 1rem;
}
.reporte-empty__icon { font-size: 3rem; color: #d1d5db; }
.reporte-empty__text { color: #6b7280; font-size: 0.9375rem; margin: 0; }
.reporte-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}
@media (max-width: 1100px) { .reporte-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px)  { .reporte-grid { grid-template-columns: 1fr; } }
.reporte-entity-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.875rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  padding: 1.125rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  transition: box-shadow 0.15s, border-color 0.15s;
}
.reporte-entity-card:hover {
  border-color: #d1d5db;
  box-shadow: 0 4px 8px rgba(0,0,0,0.07);
}
.reporte-entity-name {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 700;
  font-size: 0.9375rem;
  color: #1f2937;
}
.reporte-entity-name .material-symbols-outlined {
  font-size: 1.25rem;
  color: #9ca3af;
  flex-shrink: 0;
}
.reporte-entity-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.375rem;
}
.reporte-mod-tag {
  font-size: 0.6875rem;
  font-weight: 700;
  padding: 0.125rem 0.5rem;
  border-radius: 9999px;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}
.reporte-entity-count {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.8125rem;
  color: #6b7280;
}
.reporte-entity-count .material-symbols-outlined { font-size: 1rem; }
.reporte-entity-actions {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-top: 0.25rem;
}
.reporte-entity-actions .btn {
  flex: 1;
  justify-content: center;
  font-size: 0.8125rem;
  padding: 0.4375rem 0.625rem;
  display: flex;
  align-items: center;
  gap: 0.25rem;
  text-decoration: none;
  border: none;
  cursor: pointer;
  border-radius: 0.5rem;
  font-weight: 600;
  transition: opacity 0.15s, filter 0.15s;
}
.reporte-entity-actions .btn:hover { opacity: 0.88; filter: brightness(0.95); }
.reporte-btn-historial {
  background: #f97316;
  color: #fff !important;
}
.reporte-btn-exportar {
  background: #1e3a5f;
  color: #fff !important;
}
.reporte-entity-actions .material-symbols-outlined { font-size: 1rem; }

.reporte-search-wrap { position: relative; }
.reporte-ac-list {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 0.5rem;
  box-shadow: 0 8px 24px rgba(0,0,0,0.12);
  list-style: none;
  margin: 0;
  padding: 0.25rem 0;
  z-index: 200;
  max-height: 280px;
  overflow-y: auto;
}
.reporte-ac-list[hidden] { display: none; }
.reporte-ac-item {
  padding: 0.5rem 1rem;
  font-size: 0.875rem;
  color: #1f2937;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  transition: background 0.1s;
}
.reporte-ac-item:hover, .reporte-ac-item.is-focused {
  background: #f3f4f6;
}
.reporte-ac-item::before {
  content: 'domain';
  font-family: 'Material Symbols Outlined', sans-serif;
  font-size: 1rem;
  color: #9ca3af;
  font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
}

.crep-modal {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
}
.crep-modal[hidden] { display: none; }
.crep-modal__backdrop {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,0.45);
}
.crep-modal__panel {
  position: relative;
  background: #fff;
  border-radius: 1rem;
  box-shadow: 0 20px 60px rgba(0,0,0,0.2);
  width: 100%;
  max-width: 680px;
  max-height: 85vh;
  display: flex;
  flex-direction: column;
  margin: 1rem;
}
.crep-modal__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid #e5e7eb;
  gap: 1rem;
  flex-shrink: 0;
}
.crep-modal__header-lead {
  display: flex;
  align-items: center;
  gap: 0.625rem;
}
.crep-modal__header-lead .material-symbols-outlined { color: #6b7280; font-size: 1.375rem; }
.crep-modal__title { font-size: 1.0625rem; font-weight: 700; color: #1f2937; margin: 0; }
.crep-modal__close {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  height: 2rem;
  border: none;
  background: transparent;
  border-radius: 0.375rem;
  cursor: pointer;
  color: #9ca3af;
  flex-shrink: 0;
  transition: background 0.15s, color 0.15s;
}
.crep-modal__close:hover { background: #f3f4f6; color: #1f2937; }
.crep-modal__body {
  flex: 1;
  overflow-y: auto;
  padding: 1.25rem 1.5rem;
}
.crep-modal__loading {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  color: #6b7280;
  font-size: 0.9375rem;
  padding: 2rem 0;
  justify-content: center;
}
.crep-spin { animation: crep-spin 1s linear infinite; }
@keyframes crep-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

.crep-month-group { margin-bottom: 1.5rem; }
.crep-month-sep {
  display: inline-block;
  background: #f3f4f6;
  color: #374151;
  font-weight: 600;
  font-size: 0.8125rem;
  padding: 0.3125rem 0.875rem;
  border-radius: 9999px;
  margin-bottom: 1rem;
}
.crep-hist-item {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
  padding: 0.5rem 0 0.5rem 0.875rem;
  border-left: 3px solid #e5e7eb;
  margin-bottom: 0.75rem;
}
.crep-hist-badge {
  font-size: 0.6875rem;
  font-weight: 700;
  padding: 0.125rem 0.4375rem;
  border-radius: 9999px;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}
.crep-hist-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-bottom: 0.2rem;
}
.crep-hist-tipo {
  font-size: 0.75rem;
  font-weight: 600;
  color: #374151;
}
.crep-hist-registro {
  font-size: 0.6875rem;
  color: #9ca3af;
}
.crep-hist-date {
  font-size: 0.75rem;
  color: #9ca3af;
  margin-left: auto;
}
.crep-hist-desc {
  font-size: 0.8125rem;
  color: #4b5563;
  margin: 0;
  line-height: 1.45;
}
.crep-hist-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 0.25rem;
}
.crep-hist-meta span {
  font-size: 0.75rem;
  color: #9ca3af;
}
.crep-modal-empty {
  text-align: center;
  color: #9ca3af;
  padding: 2rem 0;
  font-size: 0.9375rem;
}
</style>
<script>
(function () {
  var modal      = document.getElementById('historial-modal');
  var backdrop   = document.getElementById('historial-modal-backdrop');
  var closeBtn   = document.getElementById('historial-modal-close');
  var modalTitle = document.getElementById('historial-modal-title');
  var modalBody  = document.getElementById('historial-modal-body');

  var moduloColors = {
    'Contabilidad': '#3b82f6',
    'Comercial':    '#f59e0b',
    'Sistemas':     '#6366f1',
    'Cumplimiento': '#10b981',
    'Providencias': '#ef4444',
    'RRHH':         '#ec4899',
    'Redes':        '#06b6d4',
  };

  var meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
               'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

  function h(str) {
    var d = document.createElement('div');
    d.textContent = String(str);
    return d.innerHTML;
  }

  function formatFecha(s) {
    if (!s) { return ''; }
    var p = s.split('-');
    if (p.length < 3) { return s; }
    var shorts = ['', 'ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    var m = parseInt(p[1], 10);
    return p[2] + ' ' + (shorts[m] || p[1]) + ' ' + p[0];
  }

  function monthKey(s) {
    if (!s) { return ''; }
    var p = s.split('-');
    return p[0] + '-' + p[1];
  }

  function monthLabel(key) {
    var p = key.split('-');
    var m = parseInt(p[1], 10);
    return (meses[m] || p[1]) + ' ' + p[0];
  }

  function renderHistorial(items) {
    if (!items || items.length === 0) {
      return '<p class="crep-modal-empty">No hay actividades registradas para esta entidad.</p>';
    }

    var groups = {};
    var order = [];
    items.forEach(function (item) {
      var key = monthKey(item.fecha || '');
      if (!groups[key]) { groups[key] = []; order.push(key); }
      groups[key].push(item);
    });

    var html = '';
    order.forEach(function (key) {
      html += '<div class="crep-month-group">';
      html += '<span class="crep-month-sep">' + h(monthLabel(key)) + '</span>';
      groups[key].forEach(function (item) {
        var modulo      = item.modulo || '';
        var tipo        = item.tipo || '';
        var descripcion = item.descripcion || '';
        var fecha       = item.fecha || '';
        var referencia  = item.referencia || '';
        var estado      = item.estado || '';
        var tipoReg     = item.tipo_registro || '';
        var color       = moduloColors[modulo] || '#9ca3af';

        var borderColor = tipoReg === 'Ticket' ? '#f97316' : color;

        html += '<div class="crep-hist-item" style="border-left-color:' + borderColor + '">';
        html += '<div style="flex:1;min-width:0">';
        html += '<div class="crep-hist-header">';
        html += '<span class="crep-hist-badge" style="background:' + color + '18;color:' + color + ';border:1px solid ' + color + '40">' + h(modulo) + '</span>';
        if (tipo) { html += '<span class="crep-hist-tipo">' + h(tipo) + '</span>'; }
        if (tipoReg) { html += '<span class="crep-hist-registro">' + h(tipoReg) + '</span>'; }
        html += '<span class="crep-hist-date">' + h(formatFecha(fecha)) + '</span>';
        html += '</div>';
        if (descripcion) { html += '<p class="crep-hist-desc">' + h(descripcion) + '</p>'; }
        var meta = [];
        if (referencia) { meta.push('Ref: ' + h(referencia)); }
        if (estado) { meta.push(h(estado)); }
        if (meta.length) {
          html += '<div class="crep-hist-meta">';
          meta.forEach(function (m) { html += '<span>' + m + '</span>'; });
          html += '</div>';
        }
        html += '</div>';
        html += '</div>';
      });
      html += '</div>';
    });

    return html;
  }

  function openModal(coopId, coopNombre) {
    modalTitle.textContent = coopNombre;
    modalBody.innerHTML = '<div class="crep-modal__loading"><span class="material-symbols-outlined crep-spin">progress_activity</span>Cargando historial...</div>';
    modal.removeAttribute('hidden');
    document.body.style.overflow = 'hidden';

    fetch('/contabilidad/seguimiento/historial-entidad?coop_id=' + encodeURIComponent(coopId))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        modalBody.innerHTML = data.ok ? renderHistorial(data.items) : '<p class="crep-modal-empty">No se pudo cargar el historial.</p>';
      })
      .catch(function () {
        modalBody.innerHTML = '<p class="crep-modal-empty">Error al cargar el historial.</p>';
      });
  }

  function closeModal() {
    modal.setAttribute('hidden', '');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('.reporte-historial-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      openModal(btn.getAttribute('data-coop-id') || '', btn.getAttribute('data-coop-nombre') || '');
    });
  });

  if (backdrop) { backdrop.addEventListener('click', closeModal); }
  if (closeBtn) { closeBtn.addEventListener('click', closeModal); }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hasAttribute('hidden')) { closeModal(); }
  });

  var toast = document.getElementById('ent-toast');
  if (toast && toast.textContent.trim()) {
    setTimeout(function () {
      toast.style.transition = 'opacity .35s ease';
      toast.style.opacity = '0';
      setTimeout(function () {
        if (toast && toast.parentNode) { toast.parentNode.removeChild(toast); }
      }, 420);
    }, 5200);
  }

  (function () {
    var input     = document.getElementById('reporte-search-input');
    var acList    = document.getElementById('reporte-ac-list');
    var form      = document.getElementById('reporte-search-form');
    if (!input || !acList || !form) { return; }

    var debounce  = null;
    var focused   = -1;

    function showList(items) {
      acList.innerHTML = '';
      focused = -1;
      if (items.length === 0) { acList.setAttribute('hidden', ''); return; }
      items.forEach(function (item) {
        var li = document.createElement('li');
        li.className = 'reporte-ac-item';
        li.setAttribute('role', 'option');
        li.textContent = item.nombre || '';
        li.addEventListener('mousedown', function (e) {
          e.preventDefault();
          input.value = item.nombre || '';
          acList.setAttribute('hidden', '');
          form.submit();
        });
        acList.appendChild(li);
      });
      acList.removeAttribute('hidden');
    }

    function hideList() {
      acList.setAttribute('hidden', '');
      focused = -1;
    }

    function moveFocus(dir) {
      var items = acList.querySelectorAll('.reporte-ac-item');
      if (!items.length) { return; }
      items[focused] && items[focused].classList.remove('is-focused');
      focused = (focused + dir + items.length) % items.length;
      items[focused].classList.add('is-focused');
      items[focused].scrollIntoView({ block: 'nearest' });
    }

    input.addEventListener('input', function () {
      clearTimeout(debounce);
      var val = input.value.trim();
      if (val.length < 2) { hideList(); return; }
      debounce = setTimeout(function () {
        fetch('/contabilidad/seguimiento/buscar-entidades?q=' + encodeURIComponent(val))
          .then(function (r) { return r.json(); })
          .then(function (data) { showList(data.ok ? (data.items || []) : []); })
          .catch(function () { hideList(); });
      }, 220);
    });

    input.addEventListener('keydown', function (e) {
      if (acList.hasAttribute('hidden')) { return; }
      if (e.key === 'ArrowDown')  { e.preventDefault(); moveFocus(1);  return; }
      if (e.key === 'ArrowUp')    { e.preventDefault(); moveFocus(-1); return; }
      if (e.key === 'Escape')     { hideList(); return; }
      if (e.key === 'Enter' && focused >= 0) {
        e.preventDefault();
        var item = acList.querySelectorAll('.reporte-ac-item')[focused];
        if (item) { input.value = item.textContent; hideList(); form.submit(); }
      }
    });

    input.addEventListener('blur', function () {
      setTimeout(hideList, 150);
    });

    document.addEventListener('click', function (e) {
      if (!input.contains(e.target) && !acList.contains(e.target)) { hideList(); }
    });
  })();
})();
</script>
