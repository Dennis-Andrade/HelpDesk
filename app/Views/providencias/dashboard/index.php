<?php
$crumbs = $crumbs ?? array();
include __DIR__ . '/../../partials/breadcrumbs.php';
$stats = isset($stats) && is_array($stats) ? $stats : array();
$cards = isset($stats['cards']) && is_array($stats['cards']) ? $stats['cards'] : array();
$cards = array_merge(array(
    'total_tickets'     => 0,
    'total_digitadores' => 0,
    'abiertos'          => 0,
    'cerrados'          => 0,
    'en_progreso'       => 0,
    'pendientes'        => 0,
), $cards);
$digitadoresEstado = isset($stats['digitadores_estado']) && is_array($stats['digitadores_estado']) ? $stats['digitadores_estado'] : array();
$digitadoresTipo = isset($stats['digitadores_tipo']) && is_array($stats['digitadores_tipo']) ? $stats['digitadores_tipo'] : array();
$ticketsEstado = isset($stats['tickets_estado']) && is_array($stats['tickets_estado']) ? $stats['tickets_estado'] : array(
    'abiertos' => 0, 'cerrados' => 0, 'en_progreso' => 0, 'pendientes' => 0
);
$mensual = array('labels'=>array(), 'counts'=>array());
if (isset($stats['mensual']) && is_array($stats['mensual'])) {
    $mensual['labels'] = isset($stats['mensual']['labels']) && is_array($stats['mensual']['labels']) ? array_values($stats['mensual']['labels']) : array();
    $mensual['counts'] = isset($stats['mensual']['counts']) && is_array($stats['mensual']['counts']) ? array_map('intval', $stats['mensual']['counts']) : array();
}
$errorMsg = isset($error) && $error ? (string)$error : '';
?>
<div class="providencias-dashboard">
    <section class="card providencias-dashboard__header">
        <div class="providencias-dashboard__title">
            <h1>Dashboard Providencias</h1>
            <p class="providencias-dashboard__subtitle">Resumen de requerimientos y archivos digitadores.</p>
        </div>
    </section>
    <?php if ($errorMsg !== ''): ?>
        <div class="card providencias-dashboard__alert">
            <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="providencias-dashboard__stats">
        <article class="card providencias-dashboard__stat providencias-dashboard__stat--tickets">
            <span class="material-symbols-outlined providencias-dashboard__icon">confirmation_number</span>
            <h3>Requerimientos Totales</h3>
            <p class="providencias-dashboard__stat-value"><?= (int)$cards['total_tickets'] ?></p>
            <span class="providencias-dashboard__stat-hint">Registrados</span>
        </article>
        <article class="card providencias-dashboard__stat providencias-dashboard__stat--digitadores">
            <span class="material-symbols-outlined providencias-dashboard__icon">folder</span>
            <h3>Archivos Digitadores</h3>
            <p class="providencias-dashboard__stat-value"><?= (int)$cards['total_digitadores'] ?></p>
            <span class="providencias-dashboard__stat-hint">Registrados</span>
        </article>
        <article class="card providencias-dashboard__stat providencias-dashboard__stat--abiertos">
            <span class="material-symbols-outlined providencias-dashboard__icon">schedule</span>
            <h3>Abiertos</h3>
            <p class="providencias-dashboard__stat-value"><?= (int)$cards['abiertos'] ?></p>
            <span class="providencias-dashboard__stat-hint">En curso</span>
        </article>
        <article class="card providencias-dashboard__stat providencias-dashboard__stat--cerrados">
            <span class="material-symbols-outlined providencias-dashboard__icon">task_alt</span>
            <h3>Cerrados</h3>
            <p class="providencias-dashboard__stat-value"><?= (int)$cards['cerrados'] ?></p>
            <span class="providencias-dashboard__stat-hint">Completados</span>
        </article>
    </div>
    <div class="providencias-dashboard__charts">
        <section class="card providencias-dashboard__chart">
            <header class="providencias-dashboard__chart-header">
                <h3><span class="material-symbols-outlined">pie_chart</span> Estado de Archivos Digitadores</h3>
            </header>
            <div class="providencias-dashboard__canvas">
                <canvas id="digitadoresEstadoChart" width="400" height="320"></canvas>
            </div>
        </section>
        <section class="card providencias-dashboard__chart">
            <header class="providencias-dashboard__chart-header">
                <h3><span class="material-symbols-outlined">show_chart</span> Requerimientos Mensuales</h3>
            </header>
            <div class="providencias-dashboard__canvas">
                <canvas id="mensualChart" width="400" height="320"></canvas>
            </div>
        </section>
        <section class="card providencias-dashboard__chart">
            <header class="providencias-dashboard__chart-header">
                <h3><span class="material-symbols-outlined">donut_small</span> Tipos de Archivos</h3>
            </header>
            <div class="providencias-dashboard__canvas">
                <canvas id="digitadoresTipoChart" width="400" height="320"></canvas>
            </div>
        </section>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
<script>
(function() {
    var digitadoresEstadoLabels = <?= json_encode(array_column($digitadoresEstado, 'estado'), JSON_UNESCAPED_UNICODE) ?>;
    var digitadoresEstadoCounts = <?= json_encode(array_map('intval', array_column($digitadoresEstado, 'cantidad')), JSON_UNESCAPED_UNICODE) ?>;
    var digitadoresTipoLabels = <?= json_encode(array_column($digitadoresTipo, 'tipo'), JSON_UNESCAPED_UNICODE) ?>;
    var digitadoresTipoCounts = <?= json_encode(array_map('intval', array_column($digitadoresTipo, 'cantidad')), JSON_UNESCAPED_UNICODE) ?>;
    var mensualLabels = <?= json_encode($mensual['labels'], JSON_UNESCAPED_UNICODE) ?>;
    var mensualCounts = <?= json_encode($mensual['counts'], JSON_UNESCAPED_UNICODE) ?>;
    function initCharts() {
        if (typeof Chart === 'undefined') {
            return;
        }
        var chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    enabled: true,
                    mode: 'index',
                    intersect: false
                },
                datalabels: {
                    color: '#fff',
                    font: { weight: 'bold' }
                }
            }
        };
        var digitadoresEstadoCanvas = document.getElementById('digitadoresEstadoChart');
        if (digitadoresEstadoCanvas) {
            new Chart(digitadoresEstadoCanvas, {
                type: 'pie',
                data: {
                    labels: digitadoresEstadoLabels,
                    datasets: [{
                        data: digitadoresEstadoCounts,
                        backgroundColor: ['#212A53', '#2EC4B6', '#FF6600', '#4895EF'],
                        borderWidth: 1
                    }]
                },
                options: chartOptions,
                plugins: typeof ChartDataLabels !== 'undefined' ? [ChartDataLabels] : []
            });
        }
        var digitadoresTipoCanvas = document.getElementById('digitadoresTipoChart');
        if (digitadoresTipoCanvas) {
            new Chart(digitadoresTipoCanvas, {
                type: 'doughnut',
                data: {
                    labels: digitadoresTipoLabels,
                    datasets: [{
                        data: digitadoresTipoCounts,
                        backgroundColor: ['#FF6600', '#212A53', '#2EC4B6', '#F72585'],
                        borderWidth: 1
                    }]
                },
                options: chartOptions,
                plugins: typeof ChartDataLabels !== 'undefined' ? [ChartDataLabels] : []
            });
        }
        var mensualCanvas = document.getElementById('mensualChart');
        if (mensualCanvas) {
            var mensualOptions = JSON.parse(JSON.stringify(chartOptions));
            mensualOptions.plugins.datalabels = false;
            mensualOptions.interaction = { intersect: false, mode: 'nearest' };
            mensualOptions.scales = { y: { beginAtZero: true } };
            new Chart(mensualCanvas, {
                type: 'line',
                data: {
                    labels: mensualLabels,
                    datasets: [{
                        label: 'Requerimientos',
                        data: mensualCounts,
                        backgroundColor: 'rgba(33, 42, 83, 0.15)',
                        borderColor: '#212A53',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#FF6600'
                    }]
                },
                options: mensualOptions
            });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCharts);
    } else {
        initCharts();
    }
})();
</script>