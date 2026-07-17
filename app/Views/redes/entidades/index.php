<?php
use App\Services\Shared\Pagination;
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$items = $items ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$perPage = $perPage ?? 10;
$q = $q ?? '';
$filters = $filters ?? [];
$toastMessage = $toastMessage ?? null;
?>
<div class="redes-entidades-container">
    <div class="redes-entidades-header">
        <h1>Entidades</h1>
        <a href="/redes/entidades/crear" class="btn btn-primary">
            <span class="material-symbols-outlined">add</span>
            Nueva Entidad
        </a>
    </div>
    <?php if ($toastMessage): ?>
        <div id="ent-toast" class="ent-toast ent-toast--success" role="status" aria-live="polite">
            <?= h($toastMessage) ?>
        </div>
    <?php endif; ?>
    <div class="card card--search">
        <form method="GET" action="/redes/entidades" class="redes-entidades-search">
            <input
                type="text"
                name="q"
                placeholder="Buscar por nombre, RUC..."
                value="<?= h($q) ?>"
            >
            <button type="submit">
                <span class="material-symbols-outlined">search</span>
                Buscar
            </button>
            <?php if ($q !== ''): ?>
                <a href="/redes/entidades" class="btn btn-secondary">Limpiar</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="redes-table">
                <thead>
                    <tr>
                        <th class="col-num">#</th>
                        <th>Entidad</th>
                        <th>RUC</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="8" class="redes-table-empty">No se encontraron entidades</td>
                        </tr>
                    <?php else: ?>
                        <?php $counter = ($page - 1) * $perPage; ?>
                        <?php foreach ($items as $item): ?>
                            <?php $counter++; ?>
                            <tr>
                                <td class="col-num"><?= $counter ?></td>
                                <td><?= h($item['nombre'] ?? '') ?></td>
                                <td><?= h($item['ruc'] ?? '-') ?></td>
                                <td><?= h($item['telefono'] ?? '-') ?></td>
                                <td><?= h($item['email'] ?? '-') ?></td>
                                <td><?= h($item['tipo_entidad'] ?? 'Entidad') ?></td>
                                <td>
                                    <?php if (isset($item['activa']) && $item['activa']): ?>
                                        <span class="status-pill is-active">Activo</span>
                                    <?php else: ?>
                                        <span class="status-pill is-inactive">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="/redes/entidades/editar?id=<?= (int)($item['id'] ?? 0) ?>" class="btn btn-primary btn-xs">
                                        <span class="material-symbols-outlined">edit</span>
                                    </a>
                                    <form method="POST" action="/redes/entidades/eliminar" class="inline-form">
                                        <input type="hidden" name="id" value="<?= (int)($item['id'] ?? 0) ?>">
                                        <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('¿Eliminar esta entidad?')">
                                            <span class="material-symbols-outlined">delete</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total > $perPage): ?>
            <div class="redes-pagination">
                <?php
                $totalPages = (int)ceil($total / $perPage);
                if ($page > 1):
                    $prevParams = array_merge($_GET, ['page' => $page - 1]);
                    $prevUrl = '/redes/entidades?' . http_build_query($prevParams);
                ?>
                    <a href="<?= h($prevUrl) ?>">Anterior</a>
                <?php else: ?>
                    <span class="disabled">Anterior</span>
                <?php endif; ?>
                <span aria-live="polite">Página <?= $page ?> de <?= $totalPages ?></span>
                <?php if ($page < $totalPages):
                    $nextParams = array_merge($_GET, ['page' => $page + 1]);
                    $nextUrl = '/redes/entidades?' . http_build_query($nextParams);
                ?>
                    <a href="<?= h($nextUrl) ?>">Siguiente</a>
                <?php else: ?>
                    <span class="disabled">Siguiente</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>