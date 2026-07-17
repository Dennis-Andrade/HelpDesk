<?php
declare(strict_types=1);
if (!function_exists('rrhh_dash_h')) {
    function rrhh_dash_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$stats = isset($stats) && is_array($stats) ? $stats : [];
$cards = isset($stats['cards']) && is_array($stats['cards']) ? $stats['cards'] : [];
$empleadosPorTipo = isset($stats['empleados_por_tipo']) && is_array($stats['empleados_por_tipo']) ? $stats['empleados_por_tipo'] : [];
$empleadosPorDepartamento = isset($stats['empleados_por_departamento']) && is_array($stats['empleados_por_departamento']) ? $stats['empleados_por_departamento'] : [];
$ticketsPorEstado = isset($stats['tickets_por_estado']) && is_array($stats['tickets_por_estado']) ? $stats['tickets_por_estado'] : [];
$ticketsPorTipo = isset($stats['tickets_por_tipo']) && is_array($stats['tickets_por_tipo']) ? $stats['tickets_por_tipo'] : [];
$error = isset($error) ? (string)$error : null;
?>
<section class="ent-container" aria-labelledby="rrhh-dashboard-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="rrhh-dashboard-title" class="ent-title">Dashboard Recursos Humanos</h1>
      <p class="ent-toolbar__caption">Visión general de empleados, tickets y gestiones.</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/rrhh/empleados">
        <span class="material-symbols-outlined" aria-hidden="true">badge</span>
        Gestionar empleados
      </a>
      <a class="btn btn-outline" href="/rrhh/tickets">
        <span class="material-symbols-outlined" aria-hidden="true">assignment</span>
        Ver tickets
      </a>
    </div>
  </header>
  <?php if ($error !== null): ?>
    <div class="ent-alert ent-alert--warning" role="alert">
      <?= rrhh_dash_h($error) ?>
    </div>
  <?php endif; ?>
  <div class="dashboard-grid">
    <article class="dashboard-card dashboard-card--primary">
      <span class="dashboard-card__label">
        <span class="material-symbols-outlined" aria-hidden="true">badge</span>
        Empleados activos
      </span>
      <strong class="dashboard-card__value"><?= rrhh_dash_h((string)($cards['empleados_activos'] ?? 0)) ?></strong>
      <small>Total registrados: <?= rrhh_dash_h((string)($cards['empleados_total'] ?? 0)) ?></small>
    </article>
    <article class="dashboard-card dashboard-card--warning">
      <span class="dashboard-card__label">
        <span class="material-symbols-outlined" aria-hidden="true">assignment</span>
        Tickets abiertos
      </span>
      <strong class="dashboard-card__value">
        <?= rrhh_dash_h((string)($cards['tickets_abiertos'] ?? 0)) ?>
      </strong>
      <small>Total: <?= rrhh_dash_h((string)($cards['tickets_total'] ?? 0)) ?></small>
    </article>
    <article class="dashboard-card dashboard-card--success">
      <span class="dashboard-card__label">
        <span class="material-symbols-outlined" aria-hidden="true">school</span>
        Capacitaciones este año
      </span>
      <strong class="dashboard-card__value"><?= rrhh_dash_h((string)($cards['capacitaciones_anio'] ?? 0)) ?></strong>
      <small>Últimos 12 meses</small>
    </article>
  </div>
  <div class="dashboard-panels">
    <section class="dashboard-panel dashboard-panel--chart">
      <header class="dashboard-panel__header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">pie_chart</span> Empleados por tipo</h2>
        <p>Distribución interno vs outsourcing.</p>
      </header>
      <div class="dashboard-panel__body">
        <?php if (empty($empleadosPorTipo)): ?>
          <p class="dashboard-panel__empty">Sin datos para mostrar.</p>
        <?php else: ?>
          <canvas id="empleadosTipoChart" width="400" height="280" aria-label="Empleados por tipo"></canvas>
        <?php endif; ?>
      </div>
    </section>
    <section class="dashboard-panel dashboard-panel--chart">
      <header class="dashboard-panel__header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">domain</span> Empleados por departamento</h2>
        <p>Top 10 departamentos.</p>
      </header>
      <div class="dashboard-panel__body">
        <?php if (empty($empleadosPorDepartamento)): ?>
          <p class="dashboard-panel__empty">Sin datos para mostrar.</p>
        <?php else: ?>
          <canvas id="empleadosDepartamentoChart" width="400" height="280" aria-label="Empleados por departamento"></canvas>
        <?php endif; ?>
      </div>
    </section>
    <section class="dashboard-panel dashboard-panel--chart">
      <header class="dashboard-panel__header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">donut_large</span> Tickets por estado</h2>
        <p>Distribución de estados actuales.</p>
      </header>
      <div class="dashboard-panel__body">
        <?php if (empty($ticketsPorEstado)): ?>
          <p class="dashboard-panel__empty">Sin tickets registrados.</p>
        <?php else: ?>
          <canvas id="ticketsEstadoChart" width="400" height="280" aria-label="Tickets por estado"></canvas>
        <?php endif; ?>
      </div>
    </section>
  </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
<script>
(function () {
  'use strict';
  var empleadosTipo = <?= json_encode($empleadosPorTipo, JSON_UNESCAPED_UNICODE) ?>;
  var empleadosDept = <?= json_encode($empleadosPorDepartamento, JSON_UNESCAPED_UNICODE) ?>;
  var ticketsEstado = <?= json_encode($ticketsPorEstado, JSON_UNESCAPED_UNICODE) ?>;
  function buildCharts() {
    if (typeof Chart === 'undefined') {
      return;
    }
    var tipoCanvas = document.getElementById('empleadosTipoChart');
    if (tipoCanvas && empleadosTipo.length > 0) {
      new Chart(tipoCanvas, {
        type: 'doughnut',
        data: {
          labels: empleadosTipo.map(function (item) { return item.tipo || ''; }),
          datasets: [{
            data: empleadosTipo.map(function (item) { return parseInt(item.cantidad) || 0; }),
            backgroundColor: ['#212A53', '#2EC4B6', '#FF6600'],
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'bottom' } }
        }
      });
    }
    var deptCanvas = document.getElementById('empleadosDepartamentoChart');
    if (deptCanvas && empleadosDept.length > 0) {
      new Chart(deptCanvas, {
        type: 'bar',
        data: {
          labels: empleadosDept.map(function (item) { return item.departamento || ''; }),
          datasets: [{
            label: 'Empleados',
            data: empleadosDept.map(function (item) { return parseInt(item.cantidad) || 0; }),
            backgroundColor: '#212A53',
            borderRadius: 8
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: { y: { beginAtZero: true } },
          plugins: { legend: { display: false } }
        }
      });
    }
    var estadoCanvas = document.getElementById('ticketsEstadoChart');
    if (estadoCanvas && ticketsEstado.length > 0) {
      new Chart(estadoCanvas, {
        type: 'pie',
        data: {
          labels: ticketsEstado.map(function (item) { return item.estado || ''; }),
          datasets: [{
            data: ticketsEstado.map(function (item) { return parseInt(item.cantidad) || 0; }),
            backgroundColor: ['#212A53', '#2EC4B6', '#FF6600', '#10b981', '#f59e0b'],
            borderWidth: 1
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'bottom' } }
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