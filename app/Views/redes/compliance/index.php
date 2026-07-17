<?php
use App\Services\Shared\Pagination;
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$items = $items ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$perPage = $perPage ?? 10;
$filters = $filters ?? [];
$tipos = $tipos ?? [];
$toast = $toast ?? null;
$exportFilters = $filters;
unset($exportFilters['page'], $exportFilters['perPage']);
$exportQuery = http_build_query($exportFilters, '', '&', PHP_QUERY_RFC3986);
$exportUrl = '/redes/compliance/exportar' . ($exportQuery !== '' ? '?' . $exportQuery : '');
?>
<div class="page-header">
    <h1 class="ent-title">Monitoreo PEPs</h1>
    <div class="page-header__actions">
        <a href="/redes/compliance/estadisticas" class="btn btn--secondary">
            <span class="material-symbols-outlined">bar_chart</span>
            Estadísticas
        </a>
        <a href="<?= h($exportUrl) ?>" class="btn btn--secondary">
            <span class="material-symbols-outlined">download</span>
            Exportar
        </a>
        <a href="/redes/compliance/crear" class="btn btn--primary">
            <span class="material-symbols-outlined">add</span>
            Nuevo Registro
        </a>
    </div>
</div>
<?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
        <?= h($toast['message'] ?? '') ?>
    </div>
<?php endif; ?>
<div class="card">
    <form method="GET" action="/redes/compliance" class="filter-form">
        <div class="filter-form__search">
            <div class="form__group">
                <label for="q" class="form__label">Búsqueda general</label>
                <input
                    type="text"
                    id="q"
                    name="q"
                    class="form__input"
                    value="<?= h($filters['q'] ?? '') ?>"
                    placeholder="Tipo u observaciones"
                >
            </div>
            <div class="filter-form__search-actions">
                <button type="submit" class="btn btn--primary">
                    <span class="material-symbols-outlined">filter_list</span>
                    Filtrar
                </button>
                <a href="/redes/compliance" class="btn btn-secondary">Limpiar</a>
            </div>
        </div>
        <div class="filter-form__row">
            <div class="form__group">
                <label for="tipo" class="form__label">Tipo</label>
                <select id="tipo" name="tipo" class="form__input">
                    <option value="">Todos</option>
                    <?php foreach ($tipos as $tipo): ?>
                        <option value="<?= h($tipo) ?>" <?= ($filters['tipo'] ?? '') === $tipo ? 'selected' : '' ?>>
                            <?= h($tipo) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form__group">
                <label for="desde" class="form__label">Desde</label>
                <input
                    type="date"
                    id="desde"
                    name="desde"
                    class="form__input"
                    value="<?= h($filters['desde'] ?? '') ?>"
                >
            </div>
            <div class="form__group">
                <label for="hasta" class="form__label">Hasta</label>
                <input
                    type="date"
                    id="hasta"
                    name="hasta"
                    class="form__input"
                    value="<?= h($filters['hasta'] ?? '') ?>"
                >
            </div>
        </div>
    </form>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table--compliance">
            <thead>
                <tr>
                    <th class="col-fecha">Fecha</th>
                    <th>Tipo</th>
                    <th>PEPs</th>
                    <th>Empresas fantasma</th>
                    <th>Homónimos</th>
                    <th>Observaciones</th>
                    <th class="col-archivo">Archivo</th>
                    <th class="col-acciones">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No se encontraron registros</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php $id = (int)($item['id'] ?? 0); ?>
                        <tr>
                            <td><?= h($item['fecha_registro'] ?? '') ?></td>
                            <td>
                                <span class="badge badge--primary"><?= h($item['tipo_registro'] ?? '') ?></span>
                            </td>
                            <td><?= (int)($item['cantidad_peps'] ?? 0) ?></td>
                            <td><?= (int)($item['cantidad_empresas_fantasma'] ?? 0) ?></td>
                            <td><?= (int)($item['cantidad_homonimos'] ?? 0) ?></td>
                            <td><?= h($item['observaciones'] ?? '') ?></td>
                            <td>
                                <?php if (!empty($item['archivo_path'])): ?>
                                    <a class="compliance-file" href="/redes/compliance/archivo/<?= $id ?>" aria-label="Descargar archivo">
                                        <span class="material-symbols-outlined">table_view</span>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="compliance-actions">
                                    <a class="btn btn--secondary" href="/redes/compliance/editar?id=<?= $id ?>">
                                        <span class="material-symbols-outlined">edit</span>
                                        Editar
                                    </a>
                                    <form method="post" action="/redes/compliance/eliminar" onsubmit="return confirm('Eliminar este registro?');">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="btn btn--primary" type="submit">
                                            <span class="material-symbols-outlined">delete</span>
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    $pages = (int)ceil($total / $perPage);
    $prev = max(1, $page - 1);
    $next = min($pages, $page + 1);
    function redes_comp_url(int $page, array $filters, int $perPage): string
    {
        $query = array_merge($filters, [
            'page'    => $page,
            'perPage' => $perPage,
        ]);
        $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        return '/redes/compliance' . ($queryString !== '' ? '?' . $queryString : '');
    }
    ent_render_pagination([
        'page'       => $page,
        'pages'      => $pages,
        'prev_url'   => redes_comp_url($prev, $filters, $perPage),
        'next_url'   => redes_comp_url($next, $filters, $perPage),
        'aria_label' => 'Paginación de monitoreo PEPs',
        'class'      => 'pagination',
        'prev_label' => 'Anterior',
        'next_label' => 'Siguiente',
        'info_label' => 'Página ' . (int)$page . ' de ' . (int)$pages,
        'rel_prev'   => 'prev',
        'rel_next'   => 'next',
    ]);
    ?>
</div>