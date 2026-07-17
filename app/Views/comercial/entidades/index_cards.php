<?php
use App\Services\Shared\Pagination;
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function formatSegment($row): ?string
{
    $tipoEntidad = trim((string)($row['tipo_entidad'] ?? ''));
    if ($tipoEntidad !== 'cooperativa') {
        return null;
    }
    if (isset($row['segmento']) && $row['segmento'] !== '') {
        return h($row['segmento']);
    }
    if (isset($row['segmento_nombre']) && $row['segmento_nombre'] !== '') {
        return h($row['segmento_nombre']);
    }
    if (!empty($row['nombre_segmento'])) {
        return h($row['nombre_segmento']);
    }
    if (!empty($row['id_segmento'])) {
        return h('Segmento ' . (int)$row['id_segmento']);
    }
    return 'No especificado';
}
function formatLocation($row): string
{
    $provincia = trim((string)($row['provincia'] ?? $row['provincia_nombre'] ?? ''));
    $canton    = trim((string)($row['canton'] ?? $row['canton_nombre'] ?? ''));
    if ($provincia === '' && $canton === '') {
        return 'No especificado';
    }
    if ($provincia === '') {
        return h($canton);
    }
    if ($canton === '') {
        return h($provincia);
    }
    return h($provincia . ' – ' . $canton);
}
function gatherPhones($row): array
{
    $phones = [];
    if (!empty($row['telefonos']) && is_array($row['telefonos'])) {
        foreach ($row['telefonos'] as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $trimmed = trim((string)$value);
            if ($trimmed === '') {
                continue;
            }
            $phones[] = $trimmed;
        }
    }
    foreach (['telefono_fijo', 'telefono_fijo_1', 'telefono', 'telefono_movil', 'celular'] as $key) {
        if (!empty($row[$key])) {
            $phones[] = trim((string)$row[$key]);
        }
    }
    $phones = array_values(array_unique(array_filter($phones, static function ($v) {
        return $v !== '';
    })));
    return $phones;
}
function gatherEmails($row): array
{
    $emails = [];
    if (!empty($row['emails']) && is_array($row['emails'])) {
        foreach ($row['emails'] as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $trimmed = trim((string)$value);
            if ($trimmed === '') {
                continue;
            }
            $emails[] = $trimmed;
        }
    }
    $fallbackKeys = [
        'email',
        'email_principal',
        'correo',
        'correo_contacto',
        'email_cooperativa',
        'email_contacto',
        'email1',
        'email2',
    ];
    foreach ($fallbackKeys as $key) {
        if (!array_key_exists($key, $row)) {
            continue;
        }
        $value = $row[$key];
        if (!is_scalar($value)) {
            continue;
        }
        $trimmed = trim((string)$value);
        if ($trimmed === '') {
            continue;
        }
        $emails[] = $trimmed;
    }
    $emails = array_values(array_unique(array_filter($emails, static function ($v) {
        return $v !== '';
    })));
    return $emails;
}
function gatherServices($row): array
{
    $raw = $row['servicios'] ?? [];
    if (is_string($raw)) {
        $parts = array_map('trim', explode(',', $raw));
        $raw   = array_values(array_filter($parts, static function ($v) { return $v !== ''; }));
        return $raw;
    }
    if (!is_array($raw)) {
        $fallback = $row['servicios_text'] ?? '';
        if (is_string($fallback) && trim($fallback) !== '') {
            return array_map('trim', array_filter(explode(',', $fallback), static function ($v) { return $v !== ''; }));
        }
        return [];
    }
    $labels = [];
    foreach ($raw as $svc) {
        if (is_array($svc) && isset($svc['nombre_servicio'])) {
            $labels[] = trim((string)$svc['nombre_servicio']);
        } elseif (is_scalar($svc)) {
            $labels[] = trim((string)$svc);
        }
    }
    return array_values(array_filter($labels, static function ($v) { return $v !== ''; }));
}
$filters = isset($filters) && is_array($filters) ? $filters : [];
if ($q !== '') {
    $filters['q'] = $q;
} elseif (isset($filters['q'])) {
    unset($filters['q']);
}
$filters = array_filter($filters, static function ($value) {
    if (is_array($value)) {
        foreach ($value as $item) {
            if ($item !== '' && $item !== null) {
                return true;
            }
        }
        return false;
    }
    return $value !== '' && $value !== null;
});
$pagination = Pagination::fromRequest([
    'page'    => (int)$page,
    'perPage' => (int)$perPage,
], 1, (int)$perPage, (int)$total);
$page    = $pagination->page;
$perPage = $pagination->perPage;
$pages   = $pagination->pages();
$prev    = max(1, $page - 1);
$next    = min($pages, $page + 1);
function buildPageUrl(int $pageNumber, array $filters, int $perPage): string
{
    $query = array_merge($filters, [
        'page'    => $pageNumber,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/comercial/entidades' . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<section class="ent-list ent-list--cards" aria-labelledby="ent-cards-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['label'=>'Entidades']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar" role="search">
    <div class="ent-toolbar__lead">
      <h1 id="ent-cards-title" class="ent-title">Entidades</h1>
      <p class="ent-toolbar__caption" aria-live="polite">
        <?= h((string)(int)$total) ?> entidades · Página <?= h((string)(int)$page) ?> de <?= h((string)(int)$pages) ?>
      </p>
    </div>
    <form class="ent-search" action="/comercial/entidades" method="get" data-suggest-url="/comercial/entidades/sugerencias">
      <label for="ent-search-input">Buscar por nombre o RUC</label>
      <input id="ent-search-input" type="text" name="q" value="<?= h($q) ?>" aria-describedby="ent-search-help" placeholder="Entidad o RUC" autocomplete="off" spellcheck="false" aria-controls="ent-search-suggestions" aria-autocomplete="list" aria-expanded="false">
      <div id="ent-search-suggestions" class="ent-search__suggestions" data-min-chars="3" role="listbox" aria-label="Sugerencias de entidades" hidden></div>
      <?php foreach ($filters as $filterKey => $filterValue): ?>
        <?php if ($filterKey === 'q') { continue; } ?>
        <?php if (is_array($filterValue)): ?>
          <?php foreach ($filterValue as $fv): ?>
            <input type="hidden" name="<?= h((string)$filterKey) ?>[]" value="<?= h((string)$fv) ?>">
          <?php endforeach; ?>
        <?php else: ?>
          <input type="hidden" name="<?= h((string)$filterKey) ?>" value="<?= h((string)$filterValue) ?>">
        <?php endif; ?>
      <?php endforeach; ?>
      <span id="ent-search-help" class="ent-search__help">Escribe al menos 3 caracteres</span>
      <button class="btn btn-outline" type="submit">Buscar</button>
      <a class="btn btn-primary" href="/comercial/entidades/crear">Nueva entidad</a>
    </form>
  </header>
  <?php if (empty($items)): ?>
    <div class="card" role="status" aria-live="polite">No se encontraron entidades.</div>
  <?php else: ?>
    <ul class="ent-cards-grid" role="list">
      <?php foreach ($items as $index => $row): ?>
        <?php
          $entityId   = (int)($row['id_entidad'] ?? $row['id'] ?? 0);
          $cardTitle  = $row['nombre'] ?? 'Entidad';
          $phones     = gatherPhones($row);
          $emails     = gatherEmails($row);
          $services   = gatherServices($row);
        ?>
        <li class="ent-cards-grid__item" role="listitem">
          <article class="ent-card" aria-labelledby="ent-card-title-<?= h((string)$entityId) ?>">
            <header class="ent-card-head">
              <div class="ent-card-icon" aria-hidden="true">🏦</div>
              <h2 id="ent-card-title-<?= h((string)$entityId) ?>" class="ent-card-title"><?= h($cardTitle) ?></h2>
              <span class="ent-badge ent-badge--counter" aria-label="Servicios activos">
                <span class="ent-badge__count"><?= h((string)count($services)) ?></span>
                <span class="ent-badge__label">Servicios</span>
              </span>
            </header>
            <div class="ent-card-body">
              <?php $segmento = formatSegment($row); ?>
              <?php if ($segmento !== null): ?>
              <div class="ent-card-row">
                <span class="ent-card-label">Segmento</span>
                <span class="ent-card-value"><?= $segmento ?></span>
              </div>
              <?php endif; ?>
              <div class="ent-card-row">
                <span class="ent-card-label">Provincia – Cantón</span>
                <span class="ent-card-value"><?= formatLocation($row) ?></span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Teléfonos</span>
                <span class="ent-card-value">
                  <?php if (empty($phones)): ?>
                    No especificado
                  <?php else: ?>
                    <ul class="ent-card-phones" aria-label="Teléfonos de contacto">
                      <?php foreach ($phones as $phone): ?>
                        <li><?= h($phone) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Correo</span>
                <span class="ent-card-value">
                  <?php $mail = $emails[0] ?? ''; ?>
                  <?= $mail === '' ? 'No especificado' : h($mail) ?>
                </span>
              </div>
              <div class="ent-card-row">
                <span class="ent-card-label">Servicios</span>
                <span class="ent-card-value">
                  <?php if (empty($services)): ?>
                    <span class="ent-chip ent-chip--empty">Sin registros</span>
                  <?php else: ?>
                    <span class="ent-badge-wrap" role="list">
                      <?php foreach ($services as $svc): ?>
                        <span class="ent-badge ent-badge--secondary" role="listitem"><?= h($svc) ?></span>
                      <?php endforeach; ?>
                    </span>
                  <?php endif; ?>
                </span>
              </div>
            </div>
            <footer class="ent-card-actions">
              <button type="button"
                      class="btn btn-outline ent-card-view js-entidad-view"
                      data-entidad-id="<?= h((string)$entityId) ?>"
                      aria-haspopup="dialog"
                      aria-controls="ent-card-modal"
                      aria-label="Ver detalle de <?= h($cardTitle) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                <span>Ver</span>
              </button>
              <a class="btn btn-primary" href="/comercial/entidades/editar?id=<?= h((string)$entityId) ?>">Editar</a>
              <form method="post" action="/comercial/entidades/eliminar" class="ent-card-delete" aria-label="Eliminar <?= h($cardTitle) ?>">
                <input type="hidden" name="id" value="<?= h((string)$entityId) ?>">
                <button type="submit" class="btn btn-danger" onclick="return confirm('¿Deseas eliminar esta entidad?');">Eliminar</button>
              </form>
            </footer>
          </article>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php
      ent_render_pagination([
        'page'       => $page,
        'pages'      => $pages,
        'prev_url'   => buildPageUrl($prev, $filters, $perPage),
        'next_url'   => buildPageUrl($next, $filters, $perPage),
        'aria_label' => 'Paginación de entidades',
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
<?php include __DIR__ . '/_detalle_modal.php'; ?>
<script src="/js/entidades_cards.js" defer></script>
<script src="/js/entidades-typeahead.js" defer></script>