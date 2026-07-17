<?php
declare(strict_types=1);
use App\Services\Shared\Pagination;
if (!function_exists('cump_contact_h')) {
    function cump_contact_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items     = isset($items) && is_array($items) ? $items : [];
$filters   = isset($filters) && is_array($filters) ? $filters : [];
$entidades = isset($entidades) && is_array($entidades) ? $entidades : [];
$toast     = isset($toast) && is_array($toast) ? $toast : null;
$page    = isset($page) ? (int)$page : 1;
$perPage = isset($perPage) ? (int)$perPage : 10;
$total   = isset($total) ? (int)$total : 0;
$pagination = Pagination::fromRequest([
    'page'    => $page,
    'perPage' => $perPage,
], 1, max(1, $perPage), $total);
$pages = $pagination->pages();
$prev  = max(1, $pagination->page - 1);
$next  = min($pages, $pagination->page + 1);
function cump_contact_url(int $page, array $filters, int $perPage): string
{
    $query = array_merge($filters, [
        'page'    => $page,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return '/cumplimiento/contactos' . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<section class="ent-container ent-list" aria-labelledby="contactos-title">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="contactos-title" class="ent-title">Contactos de oficiales</h1>
      <p class="ent-toolbar__caption">
        <?= cump_contact_h((string)$total) ?> registros · Página <?= cump_contact_h((string)$pagination->page) ?> de <?= cump_contact_h((string)max(1, $pages)) ?>
      </p>
    </div>
    <div class="ent-toolbar__actions">
      <button class="btn btn-primary" type="button" data-action="open-contact-modal">
        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
        Nuevo contacto
      </button>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div
      id="ent-toast"
      class="ent-toast ent-toast--<?= cump_contact_h($toast['variant'] ?? 'info') ?>"
      role="status"
      aria-live="polite">
      <?= cump_contact_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <div class="contactos-layout">
    <section class="contactos-panel contactos-panel--full">
      <form class="contactos-filters" method="get" action="/cumplimiento/contactos">
        <div class="contactos-filters__field">
          <label for="contactos-search-input">Buscar</label>
          <input
            id="contactos-search-input"
            type="search"
            name="q"
            value="<?= cump_contact_h((string)($filters['q'] ?? '')) ?>"
            placeholder="Nombre o cooperativa"
            autocomplete="off"
            data-suggestions-endpoint="/cumplimiento/contactos/sugerencias">
          <div
            id="contactos-search-suggestions"
            class="ent-search__suggestions"
            role="listbox"
            data-min-chars="2"
            hidden
            aria-hidden="true"></div>
        </div>
        <div class="contactos-filters__field">
          <label for="contactos-entidad">Entidad</label>
          <select id="contactos-entidad" name="coop">
            <option value="">Todas</option>
            <?php foreach ($entidades as $entidad): ?>
              <?php $id = isset($entidad['id']) ? (string)$entidad['id'] : ''; ?>
              <option value="<?= cump_contact_h($id) ?>" <?= $id === (string)($filters['coop'] ?? '') ? 'selected' : '' ?>>
                <?= cump_contact_h($entidad['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="contactos-filters__field">
          <label for="contactos-estado">Estado</label>
          <select id="contactos-estado" name="estado">
            <?php $estadoFiltro = (string)($filters['estado'] ?? ''); ?>
            <option value="">Todos</option>
            <option value="activos" <?= $estadoFiltro === 'activos' ? 'selected' : '' ?>>Activos</option>
            <option value="inactivos" <?= $estadoFiltro === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
          </select>
        </div>
        <div class="contactos-filters__actions">
          <button type="submit" class="btn btn-primary">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            Buscar
          </button>
          <a class="btn btn-outline" href="/cumplimiento/contactos">
            <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            Limpiar
          </a>
        </div>
      </form>
      <?php if (!$items): ?>
        <div class="seguimiento-empty">
          <span class="material-symbols-outlined" aria-hidden="true">contact_page</span>
          <p>No hay contactos registrados con los filtros aplicados.</p>
        </div>
      <?php else: ?>
        <ul class="contactos-list">
          <?php foreach ($items as $contacto): ?>
            <li class="contactos-card">
              <header>
                <h2><?= cump_contact_h($contacto['nombre'] ?? '') ?></h2>
                <span class="contactos-card__badge<?= !empty($contacto['activo']) ? ' is-active' : '' ?>">
                  <?= !empty($contacto['activo']) ? 'Activo' : 'Inactivo' ?>
                </span>
              </header>
              <p class="contactos-card__entity"><?= cump_contact_h($contacto['cooperativa'] ?? '') ?></p>
              <?php if (!empty($contacto['cargo'])): ?>
                <p class="contactos-card__cargo"><?= cump_contact_h($contacto['cargo']) ?></p>
              <?php endif; ?>
              <ul class="contactos-card__meta">
                <?php if (!empty($contacto['telefono'])): ?>
                  <li>
                    <span class="material-symbols-outlined" aria-hidden="true">call</span>
                    <?= cump_contact_h($contacto['telefono']) ?>
                  </li>
                <?php endif; ?>
                <?php if (!empty($contacto['email'])): ?>
                  <li>
                    <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                    <a href="mailto:<?= cump_contact_h($contacto['email']) ?>"><?= cump_contact_h($contacto['email']) ?></a>
                  </li>
                <?php endif; ?>
              </ul>
              <?php if (!empty($contacto['notas'])): ?>
                <p class="contactos-card__notes"><?= cump_contact_h($contacto['notas']) ?></p>
              <?php endif; ?>
              <div class="contactos-card__actions">
                <button type="button" class="btn btn-outline btn-small" data-action="edit-contact" data-contact='<?= cump_contact_h(json_encode($contacto, JSON_UNESCAPED_UNICODE)) ?>'>
                  <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                  Editar
                </button>
                <form method="post" action="/cumplimiento/contactos/eliminar" onsubmit="return confirm('¿Deseas eliminar este contacto?');" style="display: inline;">
                  <input type="hidden" name="id" value="<?= cump_contact_h((string)($contacto['id'] ?? '')) ?>">
                  <button type="submit" class="btn btn-ghost btn-small">
                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                    Eliminar
                  </button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php
          ent_render_pagination([
            'page'       => $page,
            'pages'      => $pages,
            'prev_url'   => cump_contact_url($prev, $filters, $perPage),
            'next_url'   => cump_contact_url($next, $filters, $perPage),
            'aria_label' => 'Paginación de contactos',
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
  <div class="contactos-modal" data-contact-modal hidden aria-modal="true" role="dialog">
    <div class="contactos-modal__content">
      <div class="contactos-modal__header">
        <div>
          <h2 data-modal-title>Registrar contacto</h2>
          <p class="ent-toolbar__caption">Ventana dedicada para crear oficiales sin perder la lista actual.</p>
        </div>
        <button type="button" class="contactos-modal__close" data-action="close-contact-modal" aria-label="Cerrar">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>
      <form class="contact-modal__form" method="post" action="/cumplimiento/contactos" data-contact-form>
        <input type="hidden" name="id" value="" data-id-field>
        <div class="contactos-modal__form-grid">
          <label>Entidad
            <select name="id_cooperativa" required data-field="id_cooperativa">
              <option value="">Selecciona</option>
              <?php foreach ($entidades as $entidad): ?>
                <?php $id = isset($entidad['id']) ? (string)$entidad['id'] : ''; ?>
                <option value="<?= cump_contact_h($id) ?>">
                  <?= cump_contact_h($entidad['nombre'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Nombre completo
            <input type="text" name="nombre" required data-field="nombre">
          </label>
          <label>Cargo
            <input type="text" name="cargo" placeholder="Oficial de Cumplimiento" data-field="cargo">
          </label>
          <label>Teléfono
            <input type="tel" name="telefono" placeholder="0999999999" data-field="telefono">
          </label>
          <label>Correo
            <input type="email" name="email" placeholder="oficial@cooperativa.ec" data-field="email">
          </label>
          <label>Canal preferido
            <input type="text" name="canal" placeholder="Correo, llamada, etc." data-field="canal">
          </label>
          <label>Notas
            <textarea name="notas" rows="3" placeholder="Detalle cómo y cuándo contactar" data-field="notas"></textarea>
          </label>
          <div class="contactos-switch-container">
            <label class="contactos-switch-label">Estado del contacto</label>
            <div class="contactos-switch-wrapper">
              <span class="contactos-switch-text">Inactivo</span>
              <label class="contactos-switch">
                <input type="checkbox" name="activo" value="1" checked data-field="activo">
                <span class="contactos-switch-slider"></span>
              </label>
              <span class="contactos-switch-text">Activo</span>
            </div>
          </div>
        </div>
        <div class="contactos-modal__actions">
          <button type="button" class="btn btn-outline" data-action="close-contact-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">
            <span class="material-symbols-outlined" aria-hidden="true">save</span>
            Guardar contacto
          </button>
        </div>
      </form>
    </div>
  </div>
</section>
<script src="/js/contactos-typeahead.js" defer></script>
<script src="/js/cumplimiento-contactos.js" defer></script>