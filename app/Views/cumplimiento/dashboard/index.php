<?php
declare(strict_types=1);
if (!function_exists('cump_dash_h')) {
    function cump_dash_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$stats        = isset($stats) && is_array($stats) ? $stats : [];
$cards        = $stats['cards'] ?? [];
$seguimientos = $stats['seguimientos'] ?? ['labels' => [], 'counts' => []];
$tipos        = isset($stats['tipos']) && is_array($stats['tipos']) ? $stats['tipos'] : [];
$error        = isset($error) ? (string)$error : null;
?>
<section class="ent-container" aria-labelledby="cump-dashboard-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="cump-dashboard-title" class="ent-title">Resumen de Cumplimiento</h1>
      <p class="ent-toolbar__caption">Visión general de contactos, tickets y gestiones registradas.</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/cumplimiento/tickets">
        <span class="material-symbols-outlined" aria-hidden="true">confirmation_number</span>
        Gestionar tickets
      </a>
      <a class="btn btn-outline" href="/cumplimiento/seguimiento">
        <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
        Ver seguimientos
      </a>
    </div>
  </header>
  <?php if ($error !== null): ?>
    <div class="ent-alert ent-alert--warning" role="alert">
      <?= cump_dash_h($error) ?>
    </div>
  <?php endif; ?>
  <div class="dashboard-grid">
    <article class="dashboard-card dashboard-card--primary">
      <span class="dashboard-card__label">
        <span class="material-symbols-outlined" aria-hidden="true">groups</span>
        Contactos activos
      </span>
      <strong class="dashboard-card__value"><?= cump_dash_h((string)($cards['contactos_activos'] ?? 0)) ?></strong>
      <small>Total registrados: <?= cump_dash_h((string)($cards['contactos_totales'] ?? 0)) ?></small>
    </article>
    <article class="dashboard-card dashboard-card--warning">
      <span class="dashboard-card__label">
        <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
        Gestiones registradas
      </span>
      <strong class="dashboard-card__value">
        <?= cump_dash_h((string)array_sum($seguimientos['counts'] ?? [])) ?>
      </strong>
      <small>Últimos 6 meses</small>
    </article>
    <article class="dashboard-card dashboard-card--success">
      <span class="dashboard-card__label">
        <span class="material-symbols-outlined" aria-hidden="true">confirmation_number</span>
        Solicitudes de asistencia
      </span>
      <strong class="dashboard-card__value"><?= cump_dash_h((string)($cards['tickets_total'] ?? 0)) ?></strong>
      <small>
        Abiertos: <?= cump_dash_h((string)($cards['tickets_abiertos'] ?? 0)) ?> ·
        En progreso: <?= cump_dash_h((string)($cards['tickets_progreso'] ?? 0)) ?>
      </small>
    </article>
  </div>
  <div class="dashboard-panels">
    <section class="dashboard-panel dashboard-panel--chart">
      <header class="dashboard-panel__header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">timeline</span> Seguimiento mensual</h2>
        <p>Historial de actividades recientes (últimos 6 meses).</p>
      </header>
      <div class="dashboard-panel__body">
        <?php if (empty($seguimientos['labels'])): ?>
          <p class="dashboard-panel__empty">Sin registros suficientes para graficar.</p>
        <?php else: ?>
          <canvas id="cumplimientoSeguimientoChart" width="420" height="280" aria-label="Seguimiento mensual de gestiones"></canvas>
        <?php endif; ?>
      </div>
    </section>
    <section class="dashboard-panel dashboard-panel--chart">
      <header class="dashboard-panel__header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">donut_large</span> Tipos de seguimiento frecuentes</h2>
        <p>Distribución por tipo de gestión.</p>
      </header>
      <div class="dashboard-panel__body">
        <?php if (!$tipos): ?>
          <p class="dashboard-panel__empty">Registra nuevas gestiones para ver esta métrica.</p>
        <?php else: ?>
          <canvas id="cumplimientoTiposChart" width="320" height="280" aria-label="Distribución por tipo de seguimiento"></canvas>
        <?php endif; ?>
      </div>
    </section>
  </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
<script>
(function () {
  'use strict';
  var seguimientoLabels = <?= json_encode($seguimientos['labels'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var seguimientoCounts = <?= json_encode($seguimientos['counts'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var tiposData = <?= json_encode($tipos ?? [], JSON_UNESCAPED_UNICODE) ?>;
  function buildCharts() {
    if (typeof Chart === 'undefined') {
      return;
    }
    var seguimientoCanvas = document.getElementById('cumplimientoSeguimientoChart');
    if (seguimientoCanvas && seguimientoLabels.length > 0) {
      new Chart(seguimientoCanvas, {
        type: 'bar',
        data: {
          labels: seguimientoLabels,
          datasets: [{
            label: 'Gestiones registradas',
            data: seguimientoCounts,
            backgroundColor: 'rgba(33, 42, 83, 0.85)',
            borderRadius: 8,
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              ticks: { precision: 0 }
            }
          },
          plugins: {
            legend: { display: false }
          }
        }
      });
    }
    var tiposCanvas = document.getElementById('cumplimientoTiposChart');
    if (tiposCanvas && tiposData.length > 0) {
      var tiposLabels = tiposData.map(function (item) { return item.tipo || ''; });
      var tiposCounts = tiposData.map(function (item) { return parseInt(item.total) || 0; });
      new Chart(tiposCanvas, {
        type: 'doughnut',
        data: {
          labels: tiposLabels,
          datasets: [{
            label: 'Gestiones por tipo',
            data: tiposCounts,
            backgroundColor: [
              '#212A53',
              '#3A4A80',
              '#f59e0b',
              '#10b981',
              '#8b5cf6',
              '#f97316',
              '#64748b',
              '#84cc16'
            ],
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'bottom',
              labels: {
                usePointStyle: true,
                padding: 15,
                font: { size: 12 }
              }
            }
          }
        }
      });
    }
  }
  if (document.readyState === 'complete' || document.readyState === 'interactive') {
    setTimeout(buildCharts, 0);
  } else {
    document.addEventListener('DOMContentLoaded', buildCharts);
  }
})();
</script>