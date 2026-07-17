<?php
$crumbs = $crumbs ?? array();
$toast = $toast ?? null;
include __DIR__ . '/../../partials/breadcrumbs.php';
$agrupados = $agrupados ?? array();
$total = $total ?? 0;
$filtros = $filtros ?? array();
$mesesDisponibles = $meses_disponibles ?? array();
$errorMsg = isset($error) && $error ? (string)$error : '';
if (!function_exists('dig_index_h')) {
    function dig_index_h($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<div class="digitadores-container">
    <?php if ($toast !== null): ?>
        <div id="ent-toast" class="ent-toast ent-toast--<?= dig_index_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
            <?= dig_index_h($toast['message'] ?? '') ?>
        </div>
    <?php endif; ?>
    <section class="card digitadores-header">
        <div class="digitadores-header__title">
            <h1>Archivos Digitadores</h1>
            <p class="digitadores-header__subtitle">Gestión de archivos digitadores (<?= (int)$total ?> registros)</p>
        </div>
        <div class="digitadores-header__actions">
            <a href="/providencias/digitadores/crear" class="btn btn-primary">
                <span class="material-symbols-outlined">add</span>
                Nuevo Archivo
            </a>
        </div>
    </section>
    <?php if ($errorMsg !== ''): ?>
        <div class="card alert alert-error">
            <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <section class="card digitadores-filters">
        <form method="GET" action="/providencias/digitadores" class="filters-form">
            <div class="filters-form__row">
                <div class="filters-form__field">
                    <label for="filter-mes">Mes</label>
                    <select name="mes" id="filter-mes" class="form-control">
                        <option value="">Todos los meses</option>
                        <?php foreach ($mesesDisponibles as $mes): ?>
                            <option value="<?= htmlspecialchars($mes, ENT_QUOTES, 'UTF-8') ?>"
                                <?= isset($filtros['mes']) && $filtros['mes'] === $mes ? 'selected' : '' ?>>
                                <?= htmlspecialchars($mes, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filters-form__field">
                    <label for="filter-estado">Estado</label>
                    <select name="estado" id="filter-estado" class="form-control">
                        <option value="">Todos los estados</option>
                        <option value="Registrado" <?= isset($filtros['estado']) && $filtros['estado'] === 'Registrado' ? 'selected' : '' ?>>Registrado</option>
                        <option value="En proceso" <?= isset($filtros['estado']) && $filtros['estado'] === 'En proceso' ? 'selected' : '' ?>>En proceso</option>
                        <option value="Incompleto" <?= isset($filtros['estado']) && $filtros['estado'] === 'Incompleto' ? 'selected' : '' ?>>Incompleto</option>
                        <option value="Completado" <?= isset($filtros['estado']) && $filtros['estado'] === 'Completado' ? 'selected' : '' ?>>Completado</option>
                    </select>
                </div>
                <div class="filters-form__field">
                    <label for="filter-digitador">Digitador</label>
                    <input type="text" name="digitador" id="filter-digitador" class="form-control"
                        value="<?= isset($filtros['digitador']) ? htmlspecialchars($filtros['digitador'], ENT_QUOTES, 'UTF-8') : '' ?>"
                        placeholder="Buscar digitador...">
                </div>
                <div class="filters-form__field">
                    <label for="filter-tipo">Tipo</label>
                    <select name="tipo_archivo" id="filter-tipo" class="form-control">
                        <option value="">Todos los tipos</option>
                        <option value="pdf" <?= isset($filtros['tipo_archivo']) && $filtros['tipo_archivo'] === 'pdf' ? 'selected' : '' ?>>PDF</option>
                        <option value="excel" <?= isset($filtros['tipo_archivo']) && $filtros['tipo_archivo'] === 'excel' ? 'selected' : '' ?>>Excel</option>
                        <option value="word" <?= isset($filtros['tipo_archivo']) && $filtros['tipo_archivo'] === 'word' ? 'selected' : '' ?>>Word</option>
                        <option value="otro" <?= isset($filtros['tipo_archivo']) && $filtros['tipo_archivo'] === 'otro' ? 'selected' : '' ?>>Otro</option>
                    </select>
                </div>
                <div class="filters-form__actions">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="/providencias/digitadores" class="btn btn-secondary">Limpiar</a>
                </div>
            </div>
        </form>
    </section>
    <section class="digitadores-batch-actions card">
        <div class="batch-actions__toolbar">
            <label>
                <input type="checkbox" id="select-all-checkbox">
                Seleccionar todos
            </label>
            <button type="button" class="btn btn-sm" id="btn-marcar-completado">Marcar como Completado</button>
            <button type="button" class="btn btn-sm" id="btn-marcar-proceso">Marcar como En Proceso</button>
            <button type="button" class="btn btn-sm" id="btn-marcar-incompleto">Marcar como Incompleto</button>
        </div>
    </section>
    <?php if (empty($agrupados)): ?>
        <section class="card digitadores-empty">
            <p>No se encontraron archivos digitadores.</p>
        </section>
    <?php else: ?>
        <?php foreach ($agrupados as $mes => $archivos): ?>
            <section class="card digitadores-grupo" data-mes="<?= htmlspecialchars($mes, ENT_QUOTES, 'UTF-8') ?>">
                <header class="digitadores-grupo__header">
                    <h2 class="digitadores-grupo__mes">
                        <span class="material-symbols-outlined">calendar_month</span>
                        <?= htmlspecialchars($mes, ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                    <label class="digitadores-grupo__select-all">
                        <input type="checkbox" class="select-month-checkbox" data-mes="<?= htmlspecialchars($mes, ENT_QUOTES, 'UTF-8') ?>">
                        Seleccionar todos del mes
                    </label>
                </header>
                <div class="digitadores-list">
                    <table class="digitadores-table">
                        <thead>
                            <tr>
                                <th width="40"></th>
                                <th>Archivo</th>
                                <th>Asunto</th>
                                <th>Digitador</th>
                                <th>Descripción</th>
                                <th>Fecha Registro</th>
                                <th>Estado</th>
                                <th width="100">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($archivos as $archivo): ?>
                                <?php
                                $id = isset($archivo['id']) ? (int)$archivo['id'] : 0;
                                $nombreArchivo = isset($archivo['nombre_archivo']) ? (string)$archivo['nombre_archivo'] : '';
                                $extension = isset($archivo['extension']) ? (string)$archivo['extension'] : '';
                                $tipoArchivo = isset($archivo['tipo_archivo']) ? (string)$archivo['tipo_archivo'] : '';
                                $asunto = isset($archivo['asunto']) ? (string)$archivo['asunto'] : '';
                                $digitador = isset($archivo['digitador']) ? (string)$archivo['digitador'] : '';
                                $descripcion = isset($archivo['descripcion']) ? (string)$archivo['descripcion'] : '';
                                $fechaRegistro = isset($archivo['fecha_registro']) ? (string)$archivo['fecha_registro'] : '';
                                $estado = isset($archivo['estado']) ? (string)$archivo['estado'] : 'Registrado';
                                $iconoTipo = 'description';
                                if ($tipoArchivo === 'pdf') {
                                    $iconoTipo = 'picture_as_pdf';
                                } elseif ($tipoArchivo === 'excel') {
                                    $iconoTipo = 'table_chart';
                                } elseif ($tipoArchivo === 'word') {
                                    $iconoTipo = 'article';
                                }
                                $estadoClass = 'estado-registrado';
                                if ($estado === 'Completado') {
                                    $estadoClass = 'estado-completado';
                                } elseif ($estado === 'En proceso') {
                                    $estadoClass = 'estado-proceso';
                                } elseif ($estado === 'Incompleto') {
                                    $estadoClass = 'estado-incompleto';
                                }
                                ?>
                                <tr data-archivo-id="<?= $id ?>">
                                    <td>
                                        <input type="checkbox" class="archivo-checkbox" value="<?= $id ?>" data-mes="<?= htmlspecialchars($mes, ENT_QUOTES, 'UTF-8') ?>">
                                    </td>
                                    <td>
                                        <div class="archivo-info">
                                            <span class="material-symbols-outlined archivo-icon archivo-icon--<?= htmlspecialchars($tipoArchivo, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= $iconoTipo ?>
                                            </span>
                                            <span class="archivo-nombre" title="<?= htmlspecialchars($nombreArchivo, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($nombreArchivo, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($digitador, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $descripcion !== '' ? htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') : '<em>Sin descripción</em>' ?></td>
                                    <td><?= htmlspecialchars($fechaRegistro, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge badge-estado <?= $estadoClass ?>">
                                            <?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions-menu">
                                            <button type="button" class="btn-icon" title="Ver detalles">
                                                <span class="material-symbols-outlined">visibility</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>