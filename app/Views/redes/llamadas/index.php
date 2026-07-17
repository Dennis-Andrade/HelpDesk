<?php
use App\Services\Shared\Pagination;
if (!function_exists('redes_llamadas_h')) {
    function redes_llamadas_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items = isset($items) && is_array($items) ? $items : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$entidades = isset($entidades) && is_array($entidades) ? $entidades : [];
$tipos = isset($tipos) && is_array($tipos) ? $tipos : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$page = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 10;
$total = isset($total) ? (int)$total : 0;
$pagination = Pagination::fromRequest([
    'page' => $page,
    'perPage' => $perPage,
], 1, max(1, $perPage), $total);
$page = $pagination->page;
$perPage = $pagination->perPage;
$pages = $pagination->pages();
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);
function redes_llamadas_build_url(int $page, int $perPage, array $filters): string
{
    $query = array_merge($filters, [
        'page' => $page,
        'perPage' => $perPage,
    ]);
    unset($query['layout'], $query['title'], $query['toast']);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/redes/llamadas' . ($queryString !== '' ? '?' . $queryString : '');
}
$qFiltro = isset($filters['q']) ? trim((string)$filters['q']) : '';
$desdeFiltro = isset($filters['desde']) ? trim((string)$filters['desde']) : '';
$hastaFiltro = isset($filters['hasta']) ? trim((string)$filters['hasta']) : '';
$entidadFiltro = isset($filters['entidad']) ? trim((string)$filters['entidad']) : '';
$tipoFiltro = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
?>
<section class="ent-container redes-llamadas">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 class="ent-title">Registro de llamadas</h1>
      <p class="ent-toolbar__caption">
        <?= redes_llamadas_h((string)$total) ?> registros - Pagina <?= redes_llamadas_h((string)$page) ?> de <?= redes_llamadas_h((string)max(1, $pages)) ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-primary" href="/redes/llamadas/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Registrar llamada
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= redes_llamadas_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= redes_llamadas_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <div class="redes-llamadas-grid">
    <aside class="card redes-llamadas-panel redes-llamadas-panel--filters">
      <form method="get" action="/redes/llamadas" class="redes-llamadas-filter-form">
        <div class="redes-llamadas-search">
          <input
            type="text"
            name="q"
            value="<?= redes_llamadas_h($qFiltro) ?>"
            placeholder="Busca por empresa, contacto, celular, fijo o notas">
          <div class="redes-llamadas-search__actions">
            <button type="submit" class="btn btn-primary redes-llamadas-search__btn">
              <span class="material-symbols-outlined" aria-hidden="true">search</span>
              Buscar
            </button>
            <a href="/redes/llamadas" class="btn btn-secondary">Limpiar</a>
          </div>
        </div>
        <div class="redes-llamadas-filters">
          <div class="form-field">
            <label for="llamadas-desde">Fecha inicio</label>
            <input id="llamadas-desde" type="date" name="desde" value="<?= redes_llamadas_h($desdeFiltro) ?>">
          </div>
          <div class="form-field">
            <label for="llamadas-hasta">Fecha fin</label>
            <input id="llamadas-hasta" type="date" name="hasta" value="<?= redes_llamadas_h($hastaFiltro) ?>">
          </div>
          <div class="form-field">
            <label for="llamadas-entidad">Entidad</label>
            <select id="llamadas-entidad" name="entidad">
              <option value="">Todas</option>
              <?php foreach ($entidades as $entidad): ?>
                <?php $entidad = (string)$entidad; ?>
                <?php if ($entidad === '') { continue; } ?>
                <option value="<?= redes_llamadas_h($entidad) ?>" <?= $entidad === $entidadFiltro ? 'selected' : '' ?>>
                  <?= redes_llamadas_h($entidad) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-field">
            <label for="llamadas-tipo">Tipo de entidad</label>
            <select id="llamadas-tipo" name="tipo">
              <option value="">Todos</option>
              <?php foreach ($tipos as $tipo): ?>
                <?php $tipo = (string)$tipo; ?>
                <?php if ($tipo === '') { continue; } ?>
                <option value="<?= redes_llamadas_h($tipo) ?>" <?= $tipo === $tipoFiltro ? 'selected' : '' ?>>
                  <?= redes_llamadas_h($tipo) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </form>
    </aside>
    <section class="card redes-llamadas-panel redes-llamadas-panel--results">
      <?php if (!$items): ?>
        <div class="redes-llamadas-empty">
          <span class="material-symbols-outlined" aria-hidden="true">call</span>
          <p>No hay registros para los filtros seleccionados.</p>
        </div>
      <?php else: ?>
        <div class="redes-llamadas-list">
          <?php foreach ($items as $item): ?>
            <?php
              $id = isset($item['id']) ? (int)$item['id'] : 0;
              $tipo = isset($item['tipo_entidad']) ? (string)$item['tipo_entidad'] : '';
              $entidad = isset($item['entidad_nombre']) ? (string)$item['entidad_nombre'] : '';
              $contacto = isset($item['contacto_nombre']) ? (string)$item['contacto_nombre'] : '';
              $celular = isset($item['contacto_celular']) ? (string)$item['contacto_celular'] : '';
              $fijo = isset($item['contacto_fijo']) ? (string)$item['contacto_fijo'] : '';
              $observaciones = isset($item['observaciones']) ? (string)$item['observaciones'] : '';
              $fecha = isset($item['fecha_llamada']) ? (string)$item['fecha_llamada'] : '';
              $usuarioNombre = isset($item['usuario_nombre']) ? (string)$item['usuario_nombre'] : 'Sistema';
              $fechaReprogramacion = isset($item['fecha_reprogramacion']) ? (string)$item['fecha_reprogramacion'] : '';
            ?>
            <article class="redes-llamada-row">
              <div class="redes-llamada-row__info">
                <p class="redes-llamada-row__date"><?= redes_llamadas_h($fecha) ?></p>
                <h3 class="redes-llamada-row__title"><?= redes_llamadas_h($entidad) ?></h3>
                <p class="redes-llamada-row__meta">Tipo: <?= redes_llamadas_h($tipo !== '' ? $tipo : 'Sin tipo') ?></p>
                <p class="redes-llamada-row__meta">Contacto: <?= redes_llamadas_h($contacto) ?></p>
                <p class="redes-llamada-row__meta">Usuario: <?= redes_llamadas_h($usuarioNombre) ?></p>
                <?php if ($fechaReprogramacion !== ''): ?>
                  <p class="redes-llamada-row__meta" style="color:#FF6600;font-weight:500;">Reprogramar: <?= redes_llamadas_h(date('d/m/Y H:i', strtotime($fechaReprogramacion))) ?></p>
                <?php endif; ?>
              </div>
              <div class="redes-llamada-row__phones">
                <p><span>Celular:</span> <?= redes_llamadas_h($celular) ?></p>
                <?php if ($fijo !== ''): ?>
                  <p><span>Fijo:</span> <?= redes_llamadas_h($fijo) ?></p>
                <?php endif; ?>
              </div>
              <div class="redes-llamada-row__notes">
                <p><span>Observaciones:</span> <?= redes_llamadas_h($observaciones !== '' ? $observaciones : 'Sin observaciones') ?></p>
              </div>
              <div class="redes-llamada-row__actions">
                <a class="btn btn-secondary btn-xs" href="/redes/llamadas/editar?id=<?= $id ?>">
                  <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                  Editar
                </a>
                <form method="post" action="/redes/llamadas/eliminar" onsubmit="return confirm('Eliminar este registro?');">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button class="btn btn-outline btn-xs" type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                    Eliminar
                  </button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <?php
        ent_render_pagination([
          'page'       => $page,
          'pages'      => $pages,
          'prev_url'   => redes_llamadas_build_url($prev, $perPage, $filters),
          'next_url'   => redes_llamadas_build_url($next, $perPage, $filters),
          'aria_label' => 'Paginación de llamadas',
          'class'      => 'pagination',
          'prev_label' => 'Anterior',
          'next_label' => 'Siguiente',
          'info_label' => 'Página ' . (int)$page . ' de ' . (int)$pages,
          'rel_prev'   => 'prev',
          'rel_next'   => 'next',
        ]);
        ?>
      <?php endif; ?>
    </section>
  </div>
</section>