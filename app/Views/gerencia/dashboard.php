<?php
$resumen = isset($resumen) && is_array($resumen) ? $resumen : [];
$totalTickets = 0;
$deptCount = 0;
$topDept = '';
$topTotal = 0;
$deptSinTickets = 0;
$chartLabels = [];
$chartData = [];
foreach ($resumen as $item) {
  $total = isset($item['total']) ? (int)$item['total'] : 0;
  $label = isset($item['label']) ? (string)$item['label'] : '';
  $totalTickets += $total;
  $deptCount++;
  if ($total > $topTotal) {
    $topTotal = $total;
    $topDept = $label;
  }
  if ($total === 0) {
    $deptSinTickets++;
  }
  if ($label !== '') {
    $chartLabels[] = $label;
    $chartData[] = $total;
  }
}
$avgTickets = $deptCount > 0 ? (int)round($totalTickets / $deptCount) : 0;
$topDeptLabel = $topDept !== '' ? $topDept : 'Sin datos';
$topPct = $totalTickets > 0 ? (int)round(($topTotal / $totalTickets) * 100) : 0;
?>
<section class="ent-container gerencia-dashboard">
  <header class="gerencia-hero card">
    <div class="gerencia-hero__content">
      <span class="material-symbols-outlined gerencia-hero__icon" aria-hidden="true">insights</span>
      <div>
        <h1 class="ent-title">Dashboard de Gerencia</h1>
        <p class="ent-toolbar__caption">Resumen general de tickets por departamento</p>
      </div>
    </div>
    <div class="gerencia-hero__actions">
      <a class="btn btn-primary" href="/gerencia/administracion">
        <span class="material-symbols-outlined" aria-hidden="true">monitoring</span>
        Administracion
      </a>
    </div>
  </header>
  <section class="gerencia-metrics">
    <article class="gerencia-metric-card">
      <span class="material-symbols-outlined" aria-hidden="true">confirmation_number</span>
      <div>
        <p class="gerencia-metric-card__label">Tickets totales</p>
        <p class="gerencia-metric-card__value"><?= $totalTickets ?></p>
      </div>
    </article>
    <article class="gerencia-metric-card">
      <span class="material-symbols-outlined" aria-hidden="true">apartment</span>
      <div>
        <p class="gerencia-metric-card__label">Departamentos activos</p>
        <p class="gerencia-metric-card__value"><?= $deptCount ?></p>
      </div>
    </article>
    <article class="gerencia-metric-card">
      <span class="material-symbols-outlined" aria-hidden="true">query_stats</span>
      <div>
        <p class="gerencia-metric-card__label">Promedio por área</p>
        <p class="gerencia-metric-card__value"><?= $avgTickets ?></p>
      </div>
    </article>
    <article class="gerencia-metric-card">
      <span class="material-symbols-outlined" aria-hidden="true">emoji_events</span>
      <div>
        <p class="gerencia-metric-card__label">Área con más tickets</p>
        <p class="gerencia-metric-card__value"><?= htmlspecialchars($topDeptLabel, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="gerencia-metric-card__hint"><?= $topTotal ?> tickets</p>
      </div>
    </article>
  </section>
  <div class="gerencia-resumen">
    <?php if (!$resumen): ?>
      <div class="gerencia-empty">No hay datos para mostrar.</div>
    <?php else: ?>
      <?php foreach ($resumen as $item): ?>
        <?php
          $label = isset($item['label']) ? (string)$item['label'] : '';
          $total = isset($item['total']) ? (int)$item['total'] : 0;
          $key = isset($item['key']) ? (string)$item['key'] : '';
        ?>
        <a class="gerencia-card" href="/gerencia/administracion?departamento=<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>">
          <span class="gerencia-card__label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="gerencia-card__value"><?= $total ?></span>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <section class="gerencia-charts">
    <article class="card gerencia-chart">
      <header class="gerencia-chart__header">
        <h2>Tickets por departamento</h2>
      </header>
      <div class="gerencia-chart__canvas">
        <canvas id="gerenciaChartDept" width="400" height="280"></canvas>
      </div>
    </article>
    <article class="card gerencia-chart">
      <header class="gerencia-chart__header">
        <h2>Distribución porcentual</h2>
      </header>
      <div class="gerencia-chart__canvas">
        <canvas id="gerenciaChartShare" width="400" height="280"></canvas>
      </div>
    </article>
  </section>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function() {
  var labels = <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>;
  var data = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE) ?>;
  if (!labels || !labels.length) {
    return;
  }
  var palette = ['#212a53', '#ff7a18', '#3b4a8c', '#f59e0b', '#0ea5e9', '#10b981', '#ef4444', '#6366f1'];
  var colors = labels.map(function(_, i) { return palette[i % palette.length]; });
  var ctx1 = document.getElementById('gerenciaChartDept');
  if (ctx1) {
    new Chart(ctx1, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Tickets',
          data: data,
          backgroundColor: colors,
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: { beginAtZero: true }
        }
      }
    });
  }
  var ctx2 = document.getElementById('gerenciaChartShare');
  if (ctx2) {
    new Chart(ctx2, {
      type: 'doughnut',
      data: {
        labels: labels,
        datasets: [{
          data: data,
          backgroundColor: colors,
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom' }
        }
      }
    });
  }
})();
</script>