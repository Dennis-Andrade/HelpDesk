<?php
$crumbs = $crumbs ?? array();
include __DIR__ . '/../../partials/breadcrumbs.php';
$stats = isset($stats) && is_array($stats) ? $stats : array();
$totalEntidades = isset($stats['total_entidades']) ? (int)$stats['total_entidades'] : 0;
$totalTickets = isset($stats['total_tickets']) ? (int)$stats['total_tickets'] : 0;
$totalSeguimientos = isset($stats['total_seguimientos']) ? (int)$stats['total_seguimientos'] : 0;
?>
<div class="redes-dashboard-container">
  <section class="redes-dashboard-welcome">
    <div class="redes-dashboard-welcome__content">
      <h1>Dashboard Redes Sociales</h1>
      <p>Resumen de entidades y proyectos de contenido</p>
    </div>
    <div class="redes-dashboard-welcome__actions">
      <a href="/redes/proyectos/crear" class="btn btn-primary">
        <span class="material-symbols-outlined">add</span>
        Nuevo Proyecto
      </a>
      <a href="/redes/entidades/crear" class="btn btn-outline">
        <span class="material-symbols-outlined">person_add</span>
        Nueva Entidad
      </a>
    </div>
  </section>
  <div class="redes-stats-grid">
    <article class="redes-stat-card redes-stat-card--clientes">
      <div class="redes-stat-card__header">
        <div class="redes-stat-card__icon">
          <span class="material-symbols-outlined">group</span>
        </div>
      </div>
      <p class="redes-stat-card__label">Entidades activas</p>
      <p class="redes-stat-card__value"><?= $totalEntidades ?></p>
      <div class="redes-stat-card__meta">
        <span>Registradas</span>
      </div>
    </article>
    <article class="redes-stat-card redes-stat-card--proyectos">
      <div class="redes-stat-card__header">
        <div class="redes-stat-card__icon">
          <span class="material-symbols-outlined">campaign</span>
        </div>
      </div>
      <p class="redes-stat-card__label">Proyectos registrados</p>
      <p class="redes-stat-card__value"><?= $totalTickets ?></p>
      <div class="redes-stat-card__meta">
        <span>Totales</span>
      </div>
    </article>
    <article class="redes-stat-card redes-stat-card--contenido">
      <div class="redes-stat-card__header">
        <div class="redes-stat-card__icon">
          <span class="material-symbols-outlined">calendar_month</span>
        </div>
      </div>
      <p class="redes-stat-card__label">Seguimientos</p>
      <p class="redes-stat-card__value"><?= $totalSeguimientos ?></p>
      <div class="redes-stat-card__meta">
        <span>Registros</span>
      </div>
    </article>
    <article class="redes-stat-card redes-stat-card--compliance">
      <div class="redes-stat-card__header">
        <div class="redes-stat-card__icon">
          <span class="material-symbols-outlined">check_circle</span>
        </div>
      </div>
      <p class="redes-stat-card__label">Monitoreo PEPs</p>
      <p class="redes-stat-card__value">—</p>
      <div class="redes-stat-card__meta">
        <span>Registros</span>
      </div>
    </article>
  </div>
  <div class="redes-charts-section">
    <section class="redes-chart-card">
      <div class="redes-chart-card__header">
        <h3>
          <span class="material-symbols-outlined">show_chart</span>
          Proyectos por Estado
        </h3>
      </div>
      <div class="redes-chart-card__body">
        <canvas id="estadosChart" width="400" height="300"></canvas>
      </div>
    </section>
    <section class="redes-chart-card">
      <div class="redes-chart-card__header">
        <h3>
          <span class="material-symbols-outlined">donut_small</span>
          Contenido por Tipo
        </h3>
      </div>
      <div class="redes-chart-card__body">
        <canvas id="tiposChart" width="400" height="300"></canvas>
      </div>
    </section>
  </div>
  <section class="redes-recent-activity">
    <div class="redes-recent-activity__header">
      <h3>
        <span class="material-symbols-outlined">history</span>
        Actividad Reciente
      </h3>
    </div>
    <ul class="redes-recent-activity__list">
      <li class="redes-activity-item">
        <div class="redes-activity-item__icon redes-activity-item__icon--proyecto">
          <span class="material-symbols-outlined">campaign</span>
        </div>
        <div class="redes-activity-item__content">
          <p class="redes-activity-item__title">Nuevo proyecto creado</p>
          <div class="redes-activity-item__meta">
            <span class="redes-activity-item__date">Hace 2 horas</span>
            <span class="redes-activity-item__badge">Campaña</span>
          </div>
        </div>
      </li>
      <li class="redes-activity-item">
        <div class="redes-activity-item__icon redes-activity-item__icon--cliente">
          <span class="material-symbols-outlined">person</span>
        </div>
        <div class="redes-activity-item__content">
          <p class="redes-activity-item__title">Entidad registrada</p>
          <div class="redes-activity-item__meta">
            <span class="redes-activity-item__date">Hace 5 horas</span>
          </div>
        </div>
      </li>
      <li class="redes-activity-item">
        <div class="redes-activity-item__icon redes-activity-item__icon--proyecto">
          <span class="material-symbols-outlined">check_circle</span>
        </div>
        <div class="redes-activity-item__content">
          <p class="redes-activity-item__title">Proyecto completado</p>
          <div class="redes-activity-item__meta">
            <span class="redes-activity-item__date">Ayer</span>
            <span class="redes-activity-item__badge">Video</span>
          </div>
        </div>
      </li>
    </ul>
  </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function() {
  if (typeof Chart === 'undefined') {
    return;
  }
  var estadosCanvas = document.getElementById('estadosChart');
  if (estadosCanvas) {
    new Chart(estadosCanvas, {
      type: 'bar',
      data: {
        labels: ['Planificación', 'En Diseño', 'En Producción', 'Publicado', 'Cancelado'],
        datasets: [{
          label: 'Proyectos',
          data: [5, 8, 12, 25, 2],
          backgroundColor: [
            'rgba(59, 130, 246, 0.8)',
            'rgba(16, 185, 129, 0.8)',
            'rgba(251, 191, 36, 0.8)',
            'rgba(34, 197, 94, 0.8)',
            'rgba(239, 68, 68, 0.8)'
          ],
          borderWidth: 0,
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 } }
        }
      }
    });
  }
  var tiposCanvas = document.getElementById('tiposChart');
  if (tiposCanvas) {
    new Chart(tiposCanvas, {
      type: 'doughnut',
      data: {
        labels: ['Campaña', 'Contenido Orgánico', 'Diseño Gráfico', 'Video', 'Estrategia'],
        datasets: [{
          data: [18, 25, 15, 20, 12],
          backgroundColor: [
            '#212A53',
            '#FF6600',
            '#3A4A80',
            '#FF8533',
            '#4361ee'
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
              padding: 15,
              usePointStyle: true,
              font: { size: 12 }
            }
          }
        }
      }
    });
  }
})();
</script>