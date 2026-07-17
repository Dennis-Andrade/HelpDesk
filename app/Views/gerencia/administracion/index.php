<?php
use App\Services\Shared\Pagination;
$items = isset($items) && is_array($items) ? $items : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$departamentos = isset($departamentos) && is_array($departamentos) ? $departamentos : [];
$toast = isset($toast) && is_array($toast) ? $toast : null;
$page = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 12;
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
function gerencia_build_url(int $page, int $perPage, array $filters): string
{
    $query = array_merge($filters, [
        'page' => $page,
        'perPage' => $perPage,
    ]);
    unset($query['layout'], $query['title'], $query['toast']);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/gerencia/administracion' . ($queryString !== '' ? '?' . $queryString : '');
}
$departamentoActual = isset($filters['departamento']) ? trim((string)$filters['departamento']) : '';
$qFiltro = isset($filters['q']) ? trim((string)$filters['q']) : '';
?>
<section class="ent-container gerencia-admin">
  <header class="gerencia-hero gerencia-hero--compact card">
    <div class="gerencia-hero__content">
      <span class="material-symbols-outlined gerencia-hero__icon" aria-hidden="true">manage_accounts</span>
      <div>
        <h1 class="ent-title">Administracion de tickets</h1>
        <p class="ent-toolbar__caption"><?= $total ?> tickets encontrados</p>
      </div>
    </div>
    <div class="gerencia-hero__actions">
      <a class="btn btn-primary" href="/gerencia/dashboard">
        <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
        Ver dashboard
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div class="ent-toast ent-toast--<?= htmlspecialchars($toast['variant'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="status">
      <?= htmlspecialchars($toast['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>
  <div class="gerencia-tabs">
    <a class="gerencia-tab <?= $departamentoActual === '' ? 'is-active' : '' ?>" href="/gerencia/administracion">Todos</a>
    <?php foreach ($departamentos as $depto): ?>
      <?php
        $key = isset($depto['key']) ? (string)$depto['key'] : '';
        $label = isset($depto['label']) ? (string)$depto['label'] : '';
      ?>
      <a class="gerencia-tab <?= $key !== '' && $key === $departamentoActual ? 'is-active' : '' ?>" href="/gerencia/administracion?departamento=<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
      </a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="/gerencia/administracion" class="gerencia-filter">
    <div class="gerencia-filter__row">
      <div class="form-field">
        <label for="gerencia-departamento">Departamento</label>
        <select id="gerencia-departamento" name="departamento">
          <option value="">Todos</option>
          <?php foreach ($departamentos as $depto): ?>
            <?php
              $key = isset($depto['key']) ? (string)$depto['key'] : '';
              $label = isset($depto['label']) ? (string)$depto['label'] : '';
            ?>
            <option value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" <?= $key !== '' && $key === $departamentoActual ? 'selected' : '' ?>>
              <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="gerencia-search">
        <button class="btn btn-primary" type="submit">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          Buscar
        </button>
        <input type="text" name="q" value="<?= htmlspecialchars($qFiltro, ENT_QUOTES, 'UTF-8') ?>" placeholder="Busca por codigo, titulo o cooperativa">
        <a class="btn btn-outline" href="/gerencia/administracion">
          <span class="material-symbols-outlined" aria-hidden="true">filter_alt_off</span>
          Limpiar
        </a>
      </div>
    </div>
  </form>
  <form method="post" action="/gerencia/administracion/notificar" class="gerencia-nota">
    <input type="hidden" name="departamento" value="<?= htmlspecialchars($departamentoActual, ENT_QUOTES, 'UTF-8') ?>">
    <div class="gerencia-list">
      <?php if (!$items): ?>
        <div class="gerencia-empty">No hay tickets para los filtros seleccionados.</div>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <?php
            $id = isset($item['id']) ? (int)$item['id'] : 0;
            $codigo = isset($item['codigo']) ? (string)$item['codigo'] : '';
            $asunto = isset($item['asunto']) ? (string)$item['asunto'] : '';
            $estado = isset($item['estado']) ? (string)$item['estado'] : '';
            $prioridad = isset($item['prioridad']) ? (string)$item['prioridad'] : '';
            $fecha = isset($item['fecha_apertura']) ? (string)$item['fecha_apertura'] : '';
            $cooperativa = isset($item['cooperativa']) ? (string)$item['cooperativa'] : '';
            $depto = isset($item['departamento_nombre']) ? (string)$item['departamento_nombre'] : '';
            $responsable = isset($item['responsable_nombre']) ? (string)$item['responsable_nombre'] : '';
          ?>
          <label class="gerencia-ticket">
            <input type="radio" name="ticket_id" value="<?= $id ?>">
            <div class="gerencia-ticket__main">
              <div class="gerencia-ticket__header">
                <span class="gerencia-ticket__code"><?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="gerencia-ticket__dept"><?= htmlspecialchars($depto, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <h3 class="gerencia-ticket__title"><?= htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8') ?></h3>
              <div class="gerencia-ticket__meta">
                <span>Cooperativa: <?= htmlspecialchars($cooperativa, ENT_QUOTES, 'UTF-8') ?></span>
                <span>Estado: <?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span>
                <span>Prioridad: <?= htmlspecialchars($prioridad, ENT_QUOTES, 'UTF-8') ?></span>
                <span>Responsable: <?= htmlspecialchars($responsable !== '' ? $responsable : 'Sin asignar', ENT_QUOTES, 'UTF-8') ?></span>
                <span>Fecha: <?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            </div>
          </label>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="form-field form-field--full">
      <label for="gerencia-nota">Nota de gerencia</label>
      <textarea id="gerencia-nota" name="nota" rows="4" required placeholder="Escribe la nota o instruccion para el ticket"></textarea>
    </div>
    <div class="gerencia-actions">
      <button class="btn btn-primary" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">send</span>
        Enviar notificacion
      </button>
    </div>
  </form>
  <?php if ($pages > 1): ?>
    <nav class="gerencia-pagination" aria-label="Paginacion de tickets">
      <a class="btn btn-outline" href="<?= htmlspecialchars(gerencia_build_url($prev, $perPage, $filters), ENT_QUOTES, 'UTF-8') ?>">Anterior</a>
      <span>Pagina <?= $page ?> de <?= $pages ?></span>
      <a class="btn btn-outline" href="<?= htmlspecialchars(gerencia_build_url($next, $perPage, $filters), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a>
    </nav>
  <?php endif; ?>
</section>