<?php
use App\Services\Shared\Pagination;
function redes_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$items = $items ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$perPage = $perPage ?? 9;
$filters = $filters ?? [];
$toast = $toast ?? null;
?>
<div class="redes-proyectos-container">
    <div class="redes-proyectos-toolbar">
        <h1 class="redes-proyectos-title">Proyectos de Contenido</h1>
        <div class="redes-proyectos-actions">
            <a href="/redes/proyectos/crear" class="btn btn-primary">
                <span class="material-symbols-outlined">add</span>
                Nuevo Proyecto
            </a>
        </div>
    </div>
    <?php if ($toast !== null): ?>
        <div id="ent-toast" class="ent-toast ent-toast--<?= redes_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
            <?= redes_h($toast['message'] ?? '') ?>
        </div>
    <?php endif; ?>
    <div class="redes-proyectos-toolbar">
        <form method="GET" action="/redes/proyectos" class="redes-proyectos-filters">
            <input
                type="text"
                name="q"
                placeholder="Buscar proyectos..."
                value="<?= redes_h($filters['q'] ?? '') ?>"
            >
            <select name="estado">
                <option value="">Todos los estados</option>
                <option value="Planificación" <?= ($filters['estado'] ?? '') === 'Planificación' ? 'selected' : '' ?>>Planificación</option>
                <option value="En diseño" <?= ($filters['estado'] ?? '') === 'En diseño' ? 'selected' : '' ?>>En diseño</option>
                <option value="Aprobación pendiente" <?= ($filters['estado'] ?? '') === 'Aprobación pendiente' ? 'selected' : '' ?>>Aprobación pendiente</option>
                <option value="Aprobado" <?= ($filters['estado'] ?? '') === 'Aprobado' ? 'selected' : '' ?>>Aprobado</option>
                <option value="En producción" <?= ($filters['estado'] ?? '') === 'En producción' ? 'selected' : '' ?>>En producción</option>
                <option value="Listo para publicar" <?= ($filters['estado'] ?? '') === 'Listo para publicar' ? 'selected' : '' ?>>Listo para publicar</option>
                <option value="Publicado" <?= ($filters['estado'] ?? '') === 'Publicado' ? 'selected' : '' ?>>Publicado</option>
                <option value="Cancelado" <?= ($filters['estado'] ?? '') === 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
            </select>
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="/redes/proyectos" class="btn btn-secondary">Limpiar</a>
        </form>
    </div>
    <div class="redes-proyectos-grid">
        <?php if (empty($items)): ?>
            <div class="redes-proyectos-empty">
                <p>No se encontraron proyectos</p>
            </div>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <?php
                $estado = $item['estado'] ?? '';
                $estadoClass = '';
                $badgeClass = '';
                if ($estado === 'Planificación') {
                    $estadoClass = 'redes-proyecto-item--planificacion';
                    $badgeClass = 'redes-proyecto-item__status-badge--planificacion';
                } elseif (in_array($estado, ['En diseño', 'Aprobación pendiente', 'Aprobado', 'En producción', 'Listo para publicar'])) {
                    $estadoClass = 'redes-proyecto-item--en-curso';
                    $badgeClass = 'redes-proyecto-item__status-badge--en-curso';
                } elseif ($estado === 'Publicado') {
                    $estadoClass = 'redes-proyecto-item--completado';
                    $badgeClass = 'redes-proyecto-item__status-badge--completado';
                } elseif ($estado === 'Cancelado') {
                    $estadoClass = 'redes-proyecto-item--cancelado';
                    $badgeClass = 'redes-proyecto-item__status-badge--cancelado';
                }
                ?>
                <article class="redes-proyecto-item <?= $estadoClass ?>">
                    <div class="redes-proyecto-item__header">
                        <span class="redes-proyecto-item__status-badge <?= $badgeClass ?>">
                            <?= redes_h($estado) ?>
                        </span>
                        <h3 class="redes-proyecto-item__title">
                            <?= redes_h($item['nombre'] ?? '') ?>
                        </h3>
                        <div class="redes-proyecto-item__meta">
                            <div class="redes-proyecto-item__meta-item">
                                <span class="material-symbols-outlined">business</span>
                                <?= redes_h($item['entidad_nombre'] ?? 'Sin entidad') ?>
                            </div>
                            <div class="redes-proyecto-item__meta-item">
                                <span class="material-symbols-outlined">category</span>
                                <?= redes_h($item['tipo_proyecto'] ?? '') ?>
                            </div>
                        </div>
                    </div>
                    <div class="redes-proyecto-item__body">
                        <p class="redes-proyecto-item__description">
                            <?= redes_h(mb_substr($item['descripcion'] ?? '', 0, 120)) ?>
                            <?= mb_strlen($item['descripcion'] ?? '') > 120 ? '...' : '' ?>
                        </p>
                    </div>
                    <div class="redes-proyecto-item__footer">
                        <a href="/redes/proyectos/ver?id=<?= (int)($item['id'] ?? 0) ?>" class="btn btn-secondary btn-xs">Ver</a>
                        <a href="/redes/proyectos/editar?id=<?= (int)($item['id'] ?? 0) ?>" class="btn btn-secondary btn-xs">Editar</a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php if ($total > $perPage): ?>
    <div class="redes-pagination">
        <?php
        $totalPages = (int)ceil($total / $perPage);
        if ($page > 1):
            $prevParams = array_merge($_GET, ['page' => $page - 1]);
            $prevUrl = '/redes/proyectos?' . http_build_query($prevParams);
        ?>
            <a href="<?= redes_h($prevUrl) ?>">Anterior</a>
        <?php else: ?>
            <span class="disabled">Anterior</span>
        <?php endif; ?>
        <span aria-live="polite">Página <?= $page ?> de <?= $totalPages ?></span>
        <?php if ($page < $totalPages):
            $nextParams = array_merge($_GET, ['page' => $page + 1]);
            $nextUrl = '/redes/proyectos?' . http_build_query($nextParams);
        ?>
            <a href="<?= redes_h($nextUrl) ?>">Siguiente</a>
        <?php else: ?>
            <span class="disabled">Siguiente</span>
        <?php endif; ?>
    </div>
<?php endif; ?>