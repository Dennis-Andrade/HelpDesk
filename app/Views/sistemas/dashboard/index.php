<?php
use App\Services\Shared\Breadcrumbs;
if (!function_exists('sist_dash_h')) {
    function sist_dash_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$cards    = isset($cards) && is_array($cards) ? $cards : [];
$activity = isset($activity) && is_array($activity) ? $activity : ['labels' => [], 'counts' => []];
$types    = isset($types) && is_array($types) ? $types : ['labels' => [], 'counts' => []];
$crumbs   = $crumbs ?? Breadcrumbs::make([
    ['href' => '/sistemas', 'label' => 'Sistemas'],
    ['label' => 'Dashboard'],
]);
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<section class="ent-container sistemas-dashboard">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 class="ent-title">Panel de control</h1>
      <p class="ent-toolbar__caption">Indicadores operativos del soporte de sistemas.</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/sistemas/tickets">
        <span class="material-symbols-outlined" aria-hidden="true">support_agent</span>
        Gestionar tickets
      </a>
    </div>
  </header>
  <div class="sistemas-dashboard__cards">
    <?php foreach ($cards as $card): ?>
      <?php
        $label   = isset($card['label']) ? (string)$card['label'] : '';
        $value   = isset($card['value']) ? (int)$card['value'] : 0;
        $icon    = isset($card['icon']) ? (string)$card['icon'] : 'lan';
        $hint    = isset($card['hint']) ? (string)$card['hint'] : '';
        $variant = isset($card['variant']) ? (string)$card['variant'] : '';
      ?>
      <article class="card sistemas-dashboard__card sistemas-dashboard__card--<?= sist_dash_h($variant) ?>">
        <div class="sistemas-dashboard__card-icon">
          <span class="material-symbols-outlined" aria-hidden="true"><?= sist_dash_h($icon) ?></span>
        </div>
        <div class="sistemas-dashboard__card-body">
          <h3><?= sist_dash_h($label) ?></h3>
          <p class="sistemas-dashboard__card-value"><?= sist_dash_h(number_format($value, 0, ',', '.')) ?></p>
          <?php if ($hint !== ''): ?>
            <span class="sistemas-dashboard__card-hint"><?= sist_dash_h($hint) ?></span>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <div class="sistemas-dashboard__charts">
    <div class="card sistemas-dashboard__chart">
      <header class="sistemas-dashboard__chart-header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">timeline</span> Tickets creados (últimos 6 meses)</h2>
      </header>
      <div class="sistemas-dashboard__chart-body">
        <canvas id="sistemasTicketsChart" width="420" height="260" aria-label="Tendencia de tickets por mes"></canvas>
      </div>
    </div>
    <div class="card sistemas-dashboard__chart sistemas-dashboard__chart--types">
      <header class="sistemas-dashboard__chart-header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">donut_large</span> Distribución por tipo</h2>
      </header>
      <div class="sistemas-dashboard__chart-body">
        <canvas id="sistemasTicketTypesChart" width="320" height="260" aria-label="Tickets por tipo"></canvas>
      </div>
    </div>
    <div class="card sistemas-dashboard__chart sistemas-dashboard__chart--types-bar">
      <header class="sistemas-dashboard__chart-header">
        <h2><span class="material-symbols-outlined" aria-hidden="true">equalizer</span> Top de tipos reportados</h2>
      </header>
      <div class="sistemas-dashboard__chart-body">
        <canvas id="sistemasTicketTypesBarChart" width="420" height="280" aria-label="Tipos de ticket más frecuentes"></canvas>
      </div>
    </div>
  </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
<script>
(function () {
  'use strict';
  var labels = <?= json_encode($activity['labels'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var counts = <?= json_encode($activity['counts'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var typeLabels = <?= json_encode($types['labels'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  var typeCounts = <?= json_encode($types['counts'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  function buildCharts() {
    if (typeof Chart === 'undefined') {
      return;
    }
    var canvas = document.getElementById('sistemasTicketsChart');
    if (!canvas) {
      return;
    }
    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Tickets registrados',
          data: counts,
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
        }
      }
    });
    var typesCanvas = document.getElementById('sistemasTicketTypesChart');
    if (typesCanvas && typeLabels.length) {
      new Chart(typesCanvas, {
        type: 'doughnut',
        data: {
          labels: typeLabels,
          datasets: [{
            label: 'Tickets por tipo',
            data: typeCounts,
            backgroundColor: [
              '#1f3c88',
              '#f28c2f',
              '#4a6fa5',
              '#f5a05c',
              '#7895c1',
              '#feb47b'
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
              labels: { usePointStyle: true }
            }
          }
        }
      });
    }
    var typesBarCanvas = document.getElementById('sistemasTicketTypesBarChart');
    if (typesBarCanvas && typeLabels.length) {
      new Chart(typesBarCanvas, {
        type: 'bar',
        data: {
          labels: typeLabels,
          datasets: [{
            label: 'Tickets por tipo',
            data: typeCounts,
            backgroundColor: typeLabels.map(function (_, index) {
              var palette = ['#1f3c88', '#4a6fa5', '#f28c2f', '#f5a05c', '#5f8ae6', '#feb47b'];
              return palette[index % palette.length];
            }),
            borderRadius: 10,
            barThickness: 18
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            x: {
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
  }
  if (document.readyState === 'complete' || document.readyState === 'interactive') {
    setTimeout(buildCharts, 0);
  } else {
    document.addEventListener('DOMContentLoaded', buildCharts);
  }
})();
</script>