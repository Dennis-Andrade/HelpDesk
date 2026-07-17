<?php
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$stats = $stats ?? [];
$statsSemanal = $statsSemanal ?? [];
$desde = $desde ?? date('Y-m-01');
$hasta = $hasta ?? date('Y-m-d');
$toast = $toast ?? null;
?>
<div class="page-header">
    <h1 class="ent-title">Estadísticas de Monitoreo PEPs</h1>
    <a href="/redes/compliance" class="btn btn--secondary">
        <span class="material-symbols-outlined">arrow_back</span>
        Volver
    </a>
</div>
<?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
        <?= h($toast['message'] ?? '') ?>
    </div>
<?php endif; ?>
<div class="card">
    <h3>Filtrar período</h3>
    <form method="GET" action="/redes/compliance/estadisticas" class="form">
        <div class="form__row">
            <div class="form__group">
                <label for="desde" class="form__label">Desde</label>
                <input
                    type="date"
                    id="desde"
                    name="desde"
                    class="form__input"
                    value="<?= h($desde) ?>"
                >
            </div>
            <div class="form__group">
                <label for="hasta" class="form__label">Hasta</label>
                <input
                    type="date"
                    id="hasta"
                    name="hasta"
                    class="form__input"
                    value="<?= h($hasta) ?>"
                >
            </div>
            <div class="form__group form__group--button">
                <button type="submit" class="btn btn--primary">
                    <span class="material-symbols-outlined">search</span>
                    Consultar
                </button>
            </div>
        </div>
    </form>
</div>
<div class="card">
    <h3>Resumen por Tipo de Registro</h3>
    <p class="text-muted">Período: <?= h($desde) ?> al <?= h($hasta) ?></p>
    <?php if (empty($stats)): ?>
        <p class="text-center">No hay datos para el período seleccionado</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Total Registros</th>
                        <th>Total PEPs</th>
                        <th>Empresas fantasma</th>
                        <th>Homónimos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats as $stat): ?>
                        <tr>
                            <td><strong><?= h($stat['tipo'] ?? '') ?></strong></td>
                            <td><?= (int)($stat['total'] ?? 0) ?></td>
                            <td>
                                <span class="badge badge--success">
                                    <?= (int)($stat['total_peps'] ?? 0) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge--warning">
                                    <?= (int)($stat['total_empresas_fantasma'] ?? 0) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge--danger">
                                    <?= (int)($stat['total_homonimos'] ?? 0) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<div class="card">
    <h3>Semanal por fecha (corte viernes)</h3>
    <?php if (empty($statsSemanal)): ?>
        <p class="text-center">No hay datos para el período seleccionado</p>
    <?php else: ?>
        <?php
            $maxPeps = 0;
            $maxEmpresas = 0;
            $maxHomonimos = 0;
            foreach ($statsSemanal as $row) {
                $maxPeps = max($maxPeps, (int)($row['total_peps'] ?? 0));
                $maxEmpresas = max($maxEmpresas, (int)($row['total_empresas_fantasma'] ?? 0));
                $maxHomonimos = max($maxHomonimos, (int)($row['total_homonimos'] ?? 0));
            }
            $maxPeps = max($maxPeps, 1);
            $maxEmpresas = max($maxEmpresas, 1);
            $maxHomonimos = max($maxHomonimos, 1);
        ?>
        <div class="compliance-charts">
            <div class="compliance-chart">
                <h4>PEPs</h4>
                <div class="compliance-bars">
                    <?php foreach ($statsSemanal as $row): ?>
                        <?php
                            $fecha = isset($row['semana_fin']) ? (string)$row['semana_fin'] : '';
                            $valor = (int)($row['total_peps'] ?? 0);
                            $altura = (int)round(($valor / $maxPeps) * 100);
                        ?>
                        <div class="compliance-bar">
                            <span class="compliance-bar__value"><?= $valor ?></span>
                            <span class="compliance-bar__fill" style="height: <?= $altura ?>%"></span>
                            <span class="compliance-bar__label"><?= h($fecha) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="compliance-chart">
                <h4>Empresas fantasma</h4>
                <div class="compliance-bars">
                    <?php foreach ($statsSemanal as $row): ?>
                        <?php
                            $fecha = isset($row['semana_fin']) ? (string)$row['semana_fin'] : '';
                            $valor = (int)($row['total_empresas_fantasma'] ?? 0);
                            $altura = (int)round(($valor / $maxEmpresas) * 100);
                        ?>
                        <div class="compliance-bar compliance-bar--warning">
                            <span class="compliance-bar__value"><?= $valor ?></span>
                            <span class="compliance-bar__fill" style="height: <?= $altura ?>%"></span>
                            <span class="compliance-bar__label"><?= h($fecha) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="compliance-chart">
                <h4>Homónimos</h4>
                <div class="compliance-bars">
                    <?php foreach ($statsSemanal as $row): ?>
                        <?php
                            $fecha = isset($row['semana_fin']) ? (string)$row['semana_fin'] : '';
                            $valor = (int)($row['total_homonimos'] ?? 0);
                            $altura = (int)round(($valor / $maxHomonimos) * 100);
                        ?>
                        <div class="compliance-bar compliance-bar--danger">
                            <span class="compliance-bar__value"><?= $valor ?></span>
                            <span class="compliance-bar__fill" style="height: <?= $altura ?>%"></span>
                            <span class="compliance-bar__label"><?= h($fecha) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>