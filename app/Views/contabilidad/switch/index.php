<?php
if (!function_exists('contab_switch_h')) {
    function contab_switch_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items = isset($items) && is_array($items) ? $items : [];
$summary = isset($summary) && is_array($summary) ? $summary : ['total' => 0, 'activos' => 0, 'inactivos' => 0];
$loadError = isset($loadError) ? trim((string)$loadError) : '';
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<link rel="stylesheet" href="/css/contabilidad.css">
<section
  class="ent-container switch-page"
  aria-labelledby="switch-title"
  data-switch-root
  data-update-url="/contabilidad/switch/cambiar"
  data-csrf="<?= contab_switch_h(csrf_token()) ?>">
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="switch-title" class="ent-title">Switch</h1>
      <p class="ent-toolbar__caption">
        Empresas visibles: <span data-switch-visible-count><?= contab_switch_h((string)$summary['total']) ?></span> de <?= contab_switch_h((string)$summary['total']) ?>
      </p>
    </div>
  </header>

  <div
    class="switch-feedback<?= $loadError !== '' ? ' switch-feedback--error' : '' ?>"
    data-switch-feedback
    role="status"
    aria-live="polite"
    <?= $loadError !== '' ? '' : 'hidden' ?>>
    <?= contab_switch_h($loadError) ?>
  </div>

  <div class="switch-summary">
    <article class="switch-summary__card switch-summary__card--total">
      <span class="switch-summary__label">Empresas</span>
      <span class="switch-summary__value" data-switch-summary-total><?= contab_switch_h((string)($summary['total'] ?? 0)) ?></span>
      <span class="switch-summary__meta">Registros cargados desde la API remota</span>
    </article>
    <article class="switch-summary__card switch-summary__card--active">
      <span class="switch-summary__label">Accesos activos</span>
      <span class="switch-summary__value" data-switch-summary-active><?= contab_switch_h((string)($summary['activos'] ?? 0)) ?></span>
      <span class="switch-summary__meta">Empresas con acceso PJ habilitado</span>
    </article>
    <article class="switch-summary__card switch-summary__card--inactive">
      <span class="switch-summary__label">Accesos bloqueados</span>
      <span class="switch-summary__value" data-switch-summary-inactive><?= contab_switch_h((string)($summary['inactivos'] ?? 0)) ?></span>
      <span class="switch-summary__meta">Empresas con acceso PJ bloqueado</span>
    </article>
  </div>

  <div class="switch-toolbar-card">
    <div class="switch-toolbar-card__form">
      <div class="switch-toolbar-card__field">
        <label for="switch-search">Buscar empresa o usuario</label>
        <input
          id="switch-search"
          type="search"
          placeholder="Ej.: COOP_A o usuario remoto"
          autocomplete="off"
          data-switch-search>
      </div>
      <div class="switch-toolbar-card__actions">
        <button type="button" class="btn btn-primary" data-switch-apply>
          <span class="material-symbols-outlined" aria-hidden="true">manage_search</span>
          Filtrar
        </button>
        <button type="button" class="btn btn-outline" data-switch-clear>
          <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
          Limpiar
        </button>
      </div>
    </div>
    <p class="switch-toolbar-card__hint">El cambio se aplica inmediatamente en el servicio remoto al mover cada interruptor.</p>
  </div>

  <?php if ($loadError !== '' && empty($items)): ?>
    <div class="seguimiento-empty switch-empty" role="status" aria-live="polite">
      <span class="material-symbols-outlined" aria-hidden="true">cloud_off</span>
      <p>No fue posible cargar el listado remoto en este momento.</p>
    </div>
  <?php elseif (empty($items)): ?>
    <div class="seguimiento-empty switch-empty" role="status" aria-live="polite">
      <span class="material-symbols-outlined" aria-hidden="true">toggle_off</span>
      <p>No hay empresas disponibles en el servicio remoto.</p>
    </div>
  <?php else: ?>
    <div class="switch-table-wrap">
      <table class="ent-table switch-table" aria-label="Listado remoto de accesos">
        <thead>
          <tr>
            <th>Empresa</th>
            <th>Usuario remoto</th>
            <th>Última actualización</th>
            <th>Estado</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <?php
              $empresa = (string)($item['empresa'] ?? '');
              $usuario = (string)($item['usuario'] ?? '');
              $fecha = (string)($item['fecha'] ?? '');
              $acceso = !empty($item['acceso']);
              $estadoTexto = $acceso ? 'pj activo habilitado' : 'pj inactivo bloqueado';
              $searchText = trim($empresa . ' ' . $usuario . ' ' . $fecha . ' ' . $estadoTexto);
              $searchText = function_exists('mb_strtolower') ? mb_strtolower($searchText, 'UTF-8') : strtolower($searchText);
            ?>
            <tr
              data-switch-row
              data-switch-access="<?= $acceso ? '1' : '0' ?>"
              data-switch-pj="<?= $acceso ? '1' : '0' ?>"
              data-search="<?= contab_switch_h($searchText) ?>">
              <td>
                <div class="switch-table__company">
                  <strong><?= contab_switch_h($empresa !== '' ? $empresa : 'Sin empresa') ?></strong>
                  <small>Origen remoto</small>
                </div>
              </td>
              <td class="switch-table__user"><?= contab_switch_h($usuario !== '' ? $usuario : 'Sin registro') ?></td>
              <td class="switch-table__date"><?= contab_switch_h($fecha !== '' ? $fecha : 'Sin fecha') ?></td>
              <td>
                <span class="switch-badge <?= $acceso ? 'switch-badge--active' : 'switch-badge--inactive' ?>" data-switch-badge>
                  <?= $acceso ? 'PJ activo' : 'PJ inactivo' ?>
                </span>
              </td>
              <td class="switch-toggle-cell">
                <div class="switch-toggle-wrap">
                  <div class="switch-action-group" data-switch-group>
                    <label class="switch-control<?= $acceso ? ' is-active' : '' ?>" data-switch-toggle="pj">
                      <input
                        type="checkbox"
                        data-switch-input
                        data-canal="pj"
                        data-current="<?= $acceso ? '1' : '0' ?>"
                        data-empresa="<?= contab_switch_h($empresa) ?>"
                        <?= $acceso ? 'checked' : '' ?>>
                      <span class="switch-control__track" aria-hidden="true">
                        <span class="switch-control__thumb"></span>
                      </span>
                    </label>
                    <span class="switch-state" data-switch-state="pj"><?= $acceso ? 'Habilitado' : 'Bloqueado' ?></span>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
