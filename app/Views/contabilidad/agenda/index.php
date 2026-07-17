<?php
$filters = is_array($filters) ? $filters : [];
$items = is_array($items) ? $items : [];
$total = isset($total) ? (int)$total : 0;
$page = isset($page) ? (int)$page : (int)($filters['page'] ?? 1);
$perPage = isset($perPage) ? (int)$perPage : (int)($filters['perPage'] ?? 6);
$page = $page > 0 ? $page : 1;
$perPage = $perPage > 0 ? $perPage : 5;
$pages = $total > 0 ? (int)ceil($total / $perPage) : 1;
$pages = $pages > 0 ? $pages : 1;
$page = $page > $pages ? $pages : $page;
$prev = $page > 1 ? $page - 1 : 1;
$next = $page < $pages ? $page + 1 : $pages;
$formErrors = is_array($formErrors) ? $formErrors : [];
$formOld = is_array($formOld) ? $formOld : [];
$notice = isset($notice) && $notice !== '' ? (string)$notice : null;
$errorNotice = isset($errorNotice) && $errorNotice !== '' ? (string)$errorNotice : null;
function contab_agenda_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function contab_agenda_whatsapp_link(string $value): string
{
    $digits = preg_replace('/\D+/', '', $value);
    $digits = $digits === null ? '' : $digits;
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 10 && substr($digits, 0, 1) === '0') {
        $digits = '593' . substr($digits, 1);
    } elseif (strlen($digits) === 9) {
        $digits = '593' . $digits;
    }
    return 'https://wa.me/' . $digits;
}
function contab_agenda_build_url(int $page, array $filters): string
{
    $params = [];
    $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
    $tipo = isset($filters['tipo']) ? trim((string)$filters['tipo']) : '';
    if ($q !== '') {
        $params['q'] = $q;
    }
    if ($tipo !== '') {
        $params['tipo'] = $tipo;
    }
    $params['page'] = $page > 0 ? $page : 1;
    $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    return '/contabilidad/agenda' . ($query !== '' ? '?' . $query : '');
}
$filterText = contab_agenda_h($filters['q'] ?? '');
$filterTipo = contab_agenda_h($filters['tipo'] ?? '');
$modalOpen = !empty($formErrors);
$exportFilters = array_filter([
    'q' => $filters['q'] ?? '',
    'tipo' => $filters['tipo'] ?? '',
], static function ($value) {
    return $value !== '' && $value !== null;
});
$exportQuery = http_build_query($exportFilters, '', '&', PHP_QUERY_RFC3986);
$exportSuffix = $exportQuery !== '' ? '?' . $exportQuery : '';
$xlsxSuffix = $exportSuffix === '' ? '?format=xlsx' : $exportSuffix . '&format=xlsx';
$vcardSuffix = $exportSuffix === '' ? '?format=vcard' : $exportSuffix . '&format=vcard';
?>
<link rel="stylesheet" href="/css/agenda.css">
<section class="agenda-page">
  <?php $crumbs = [['href'=>'/contabilidad/dashboard','label'=>'Contabilidad'], ['label'=>'Agenda']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="agenda-page__header">
    <div class="agenda-page__heading">
      <h1 class="agenda-page__title ent-title">Agenda de contactos</h1>
      <p><?= contab_agenda_h((string)$total) ?> registros en agenda</p>
    </div>
    <div class="agenda-page__export-group ent-toolbar__actions">
      <div class="ent-dropdown" data-role="agenda-export-menu">
        <button
          type="button"
          class="agenda-button agenda-button--primary ent-dropdown__trigger"
          data-action="agenda-export-toggle"
          aria-expanded="false"
          aria-haspopup="true">
          Exportar
          <span class="material-symbols-outlined ent-dropdown__chevron" aria-hidden="true">expand_more</span>
        </button>
        <div class="ent-dropdown__panel" role="menu" data-export-panel hidden>
          <a class="ent-dropdown__option" href="/contabilidad/agenda/exportar<?= contab_agenda_h($xlsxSuffix) ?>" role="menuitem">
            Excel (.xlsx)
          </a>
          <a class="ent-dropdown__option" href="/contabilidad/agenda/exportar<?= contab_agenda_h($vcardSuffix) ?>" role="menuitem">
            vCard (.vcf)
          </a>
        </div>
      </div>
    </div>
  </header>
  <?php if ($notice !== null): ?>
    <div class="agenda-page__toast agenda-page__toast--ok" role="status"><?= contab_agenda_h($notice) ?></div>
  <?php endif; ?>
  <?php if ($errorNotice !== null): ?>
    <div class="agenda-page__toast agenda-page__toast--error" role="alert"><?= contab_agenda_h($errorNotice) ?></div>
  <?php endif; ?>
  <div class="seguimiento-card seguimiento-card--filters">
    <form class="card ent-filters-card" method="get" action="/contabilidad/agenda" role="search">
      <div class="ent-filters__row ent-filters__row--inline">
        <div class="ent-filters__search ent-filters__search--inline ent-search">
          <label for="agenda-search">Buscar contacto</label>
          <div class="ent-search__field ent-search__field--inline">
            <input
              id="agenda-search"
              type="search"
              name="q"
              value="<?= $filterText ?>"
              placeholder="Nombre de entidad o prospecto"
              autocomplete="off"
              autocapitalize="none"
              spellcheck="false"
              data-typeahead="generic"
              data-suggest-url="/contabilidad/agenda/sugerencias"
              data-suggest-value="term"
              data-suggest-label="label"
              data-suggest-min="2">
            <div class="ent-search__actions">
              <button type="submit" class="btn btn-primary">
                <span class="material-symbols-outlined" aria-hidden="true">search</span>
                Buscar
              </button>
              <a class="btn btn-outline" href="/contabilidad/agenda">
                <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
                Limpiar
              </a>
            </div>
          </div>
        </div>
      </div>
      <div class="ent-filters__grid">
        <label>
          Tipo
          <select id="agenda-tipo" name="tipo">
            <option value="">Todas</option>
            <option value="entidad" <?= $filterTipo === 'entidad' ? 'selected' : '' ?>>Entidades</option>
            <option value="prospecto" <?= $filterTipo === 'prospecto' ? 'selected' : '' ?>>Prospectos</option>
          </select>
        </label>
        <label>
          Rol de contacto
          <select id="agenda-rol" name="rol">
            <option value="">Todos</option>
            <option value="representante_legal" <?= isset($filters['rol']) && $filters['rol'] === 'representante_legal' ? 'selected' : '' ?>>Representante legal</option>
            <option value="oficial_cumplimiento" <?= isset($filters['rol']) && $filters['rol'] === 'oficial_cumplimiento' ? 'selected' : '' ?>>Oficial de cumplimiento</option>
            <option value="sistemas" <?= isset($filters['rol']) && $filters['rol'] === 'sistemas' ? 'selected' : '' ?>>Sistemas</option>
          </select>
        </label>
        <label>
          Con teléfono
          <select id="agenda-telefono" name="con_telefono">
            <option value="">Todos</option>
            <option value="1" <?= isset($filters['con_telefono']) && $filters['con_telefono'] === '1' ? 'selected' : '' ?>>Sí</option>
            <option value="0" <?= isset($filters['con_telefono']) && $filters['con_telefono'] === '0' ? 'selected' : '' ?>>No</option>
          </select>
        </label>
        <label>
          Con correo
          <select id="agenda-correo-filter" name="con_correo">
            <option value="">Todos</option>
            <option value="1" <?= isset($filters['con_correo']) && $filters['con_correo'] === '1' ? 'selected' : '' ?>>Sí</option>
            <option value="0" <?= isset($filters['con_correo']) && $filters['con_correo'] === '0' ? 'selected' : '' ?>>No</option>
          </select>
        </label>
      </div>
    </form>
  </div>
  <div class="agenda-card agenda-list-card">
    <?php if (!$items): ?>
      <div class="agenda-empty">Sin contactos registrados.</div>
    <?php else: ?>
      <div class="agenda-entity-list">
        <?php foreach ($items as $item): ?>
          <?php
            $entidadId = (int)($item['entidad_id'] ?? 0);
            $tipoEntidad = (string)($item['tipo_entidad'] ?? '');
            $nombre = (string)($item['nombre'] ?? '');
            $ruc = (string)($item['ruc'] ?? '');
            $rep = is_array($item['representante_legal'] ?? null) ? $item['representante_legal'] : [];
            $ofi = is_array($item['oficial_cumplimiento'] ?? null) ? $item['oficial_cumplimiento'] : [];
            $sis = is_array($item['sistemas'] ?? null) ? $item['sistemas'] : [];
          ?>
          <article class="agenda-entity-card">
            <header class="agenda-entity-card__header">
              <div>
                <h3><?= contab_agenda_h($nombre !== '' ? $nombre : 'Entidad') ?></h3>
                <p><?= $tipoEntidad === 'prospecto' ? 'Prospecto' : 'Entidad' ?><?= $ruc !== '' ? ' · RUC ' . contab_agenda_h($ruc) : '' ?></p>
              </div>
            </header>
            <div class="agenda-contact-carousel" data-contact-carousel>
              <button type="button" class="agenda-carousel-button" data-carousel-prev aria-label="Anterior contacto">
                <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
              </button>
              <div class="agenda-contact-slides">
                <?php
                  $roles = [
                    ['key' => 'representante_legal', 'label' => 'Representante legal', 'data' => $rep],
                    ['key' => 'oficial_cumplimiento', 'label' => 'Oficial de cumplimiento', 'data' => $ofi],
                    ['key' => 'sistemas', 'label' => 'Departamento de sistemas', 'data' => $sis],
                  ];
                ?>
                <?php foreach ($roles as $rol): ?>
                  <?php
                    $contacto = is_array($rol['data']) ? $rol['data'] : [];
                    $nombreContacto = trim((string)($contacto['nombre'] ?? ''));
                    $telefono = trim((string)($contacto['telefono'] ?? ''));
                    $correo = trim((string)($contacto['correo'] ?? ''));
                    $cargo = trim((string)($contacto['cargo'] ?? ''));
                    $whatsapp = trim((string)($contacto['whatsapp'] ?? ''));
                    $notas = trim((string)($contacto['notas'] ?? ''));
                    $whatsappLink = $whatsapp !== '' ? contab_agenda_whatsapp_link($whatsapp) : '';
                  ?>
                  <div class="agenda-contact-slide" data-contact-slide data-role="<?= contab_agenda_h($rol['key']) ?>"<?= $rol['key'] === 'representante_legal' ? ' data-default="1"' : '' ?>>
                    <div class="agenda-contact-card">
                      <div class="agenda-contact-card__head">
                        <h4><?= contab_agenda_h($rol['label']) ?></h4>
                        <button
                          type="button"
                          class="agenda-button agenda-button--primary agenda-button--small"
                          data-agenda-edit
                          data-contact-entidad="<?= contab_agenda_h($nombre) ?>"
                          data-contact-entidad-id="<?= $entidadId ?>"
                          data-contact-tipo="<?= contab_agenda_h($tipoEntidad) ?>"
                          data-contact-rol="<?= contab_agenda_h($rol['key']) ?>"
                          data-contact-rol-label="<?= contab_agenda_h($rol['label']) ?>"
                          data-contact-nombre="<?= contab_agenda_h($nombreContacto) ?>"
                          data-contact-telefono="<?= contab_agenda_h($telefono) ?>"
                          data-contact-correo="<?= contab_agenda_h($correo) ?>"
                          data-contact-cargo="<?= contab_agenda_h($cargo) ?>"
                          data-contact-whatsapp="<?= contab_agenda_h($whatsapp) ?>"
                          data-contact-notas="<?= contab_agenda_h($notas) ?>">
                          <?= $nombreContacto !== '' ? 'Editar' : 'Agregar' ?>
                        </button>
                      </div>
                      <?php if ($nombreContacto === '' && $telefono === '' && $correo === ''): ?>
                        <p class="agenda-contact-card__empty">Sin registro.</p>
                      <?php else: ?>
                        <div class="agenda-contact-card__body">
                          <?php if ($nombreContacto !== ''): ?>
                            <div><strong>Nombre:</strong> <?= contab_agenda_h($nombreContacto) ?></div>
                          <?php endif; ?>
                          <?php if ($cargo !== ''): ?>
                            <div><strong>Cargo:</strong> <?= contab_agenda_h($cargo) ?></div>
                          <?php endif; ?>
                          <?php if ($telefono !== ''): ?>
                            <div><strong>Tel:</strong> <?= contab_agenda_h($telefono) ?></div>
                          <?php endif; ?>
                          <?php if ($whatsapp !== ''): ?>
                            <div>
                              <strong>Celular:</strong>
                              <?php if ($whatsappLink !== ''): ?>
                                <a href="<?= contab_agenda_h($whatsappLink) ?>" target="_blank" rel="noopener"><?= contab_agenda_h($whatsapp) ?></a>
                              <?php else: ?>
                                <?= contab_agenda_h($whatsapp) ?>
                              <?php endif; ?>
                            </div>
                          <?php endif; ?>
                          <?php if ($correo !== ''): ?>
                            <div><strong>Correo:</strong> <a href="mailto:<?= contab_agenda_h($correo) ?>"><?= contab_agenda_h($correo) ?></a></div>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <button type="button" class="agenda-carousel-button" data-carousel-next aria-label="Siguiente contacto">
                <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
              </button>
              <div class="agenda-carousel-dots" data-carousel-dots>
                <?php foreach ($roles as $idx => $rol): ?>
                  <button type="button" class="agenda-carousel-dot" data-carousel-dot data-carousel-index="<?= (int)$idx ?>" aria-label="<?= contab_agenda_h($rol['label']) ?>"></button>
                <?php endforeach; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php
        ent_render_pagination([
          'page' => $page,
          'pages' => $pages,
          'prev_url' => contab_agenda_build_url($prev, $filters),
          'next_url' => contab_agenda_build_url($next, $filters),
          'aria_label' => 'Paginación de agenda',
          'class' => 'pagination',
          'prev_label' => 'Anterior',
          'next_label' => 'Siguiente',
          'info_label' => 'Página ' . $page . ' de ' . $pages,
        ]);
      ?>
    <?php endif; ?>
  </div>
</section>
<dialog id="agenda-contact-modal" class="ent-modal ent-modal--fullscreen"<?= $modalOpen ? ' open' : '' ?>>
  <div class="ent-modal__header">
    <h2 id="agenda-contact-title">Contacto</h2>
    <button type="button" class="ent-modal__close" data-agenda-close aria-label="Cerrar">
      <span class="material-symbols-outlined" aria-hidden="true">close</span>
    </button>
  </div>
  <form class="agenda-contact-form" method="post" action="/contabilidad/agenda">
    <div class="ent-modal__body">
      <input type="hidden" name="entidad_id" id="agenda-entidad-id" value="<?= contab_agenda_h((string)($formOld['entidad_id'] ?? '')) ?>">
      <input type="hidden" name="tipo_entidad" id="agenda-tipo-entidad" value="<?= contab_agenda_h((string)($formOld['tipo_entidad'] ?? '')) ?>">
      <input type="hidden" name="rol" id="agenda-rol" value="<?= contab_agenda_h((string)($formOld['rol'] ?? '')) ?>">
      <input type="hidden" name="entidad" id="agenda-entidad-nombre" value="<?= contab_agenda_h((string)($formOld['entidad'] ?? '')) ?>">
      <input type="hidden" name="rol_label" id="agenda-rol-label" value="<?= contab_agenda_h((string)($formOld['rol_label'] ?? '')) ?>">
      <div class="agenda-modal__intro">
        <p id="agenda-contact-entidad"><?= contab_agenda_h((string)($formOld['entidad'] ?? '')) ?></p>
        <p id="agenda-contact-rol"><?= contab_agenda_h((string)($formOld['rol_label'] ?? '')) ?></p>
      </div>
      <div class="form-grid">
        <div class="form-field form-field--full">
          <label>Nombre <span class="required">*</span></label>
          <input type="text" name="nombre" id="agenda-nombre" value="<?= contab_agenda_h((string)($formOld['nombre'] ?? '')) ?>" required maxlength="150" placeholder="Ej.: María Pérez">
          <?php if (isset($formErrors['nombre'])): ?>
            <small class="agenda-form__error"><?= contab_agenda_h($formErrors['nombre']) ?></small>
          <?php endif; ?>
        </div>
        <div class="form-field">
          <label>Teléfono</label>
          <input type="tel" name="telefono" id="agenda-telefono" value="<?= contab_agenda_h((string)($formOld['telefono'] ?? '')) ?>" maxlength="13" placeholder="Ej.: 022345678">
          <?php if (isset($formErrors['telefono'])): ?>
            <small class="agenda-form__error"><?= contab_agenda_h($formErrors['telefono']) ?></small>
          <?php endif; ?>
        </div>
        <div class="form-field">
          <label>Celular</label>
          <input type="tel" name="whatsapp" id="agenda-whatsapp" value="<?= contab_agenda_h((string)($formOld['whatsapp'] ?? '')) ?>" maxlength="13" placeholder="Ej.: 0998765432">
        </div>
        <div class="form-field">
          <label>Correo</label>
          <input type="email" name="correo" id="agenda-correo" value="<?= contab_agenda_h((string)($formOld['correo'] ?? '')) ?>" maxlength="120" placeholder="Ej.: contacto@empresa.ec">
          <?php if (isset($formErrors['correo'])): ?>
            <small class="agenda-form__error"><?= contab_agenda_h($formErrors['correo']) ?></small>
          <?php endif; ?>
        </div>
        <div class="form-field">
          <label>Cargo</label>
          <input type="text" name="cargo" id="agenda-cargo" value="<?= contab_agenda_h((string)($formOld['cargo'] ?? '')) ?>" maxlength="120" placeholder="Ej.: Gerente general">
        </div>
        <div class="form-field form-field--full">
          <label>Notas</label>
          <textarea name="notas" id="agenda-notas" rows="3" maxlength="240" placeholder="Ej.: Prefiere contacto por la mañana."><?= contab_agenda_h((string)($formOld['notas'] ?? '')) ?></textarea>
        </div>
      </div>
    </div>
    <div class="ent-modal__footer">
      <button type="button" class="btn btn-outline" data-agenda-close>Cancelar</button>
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar contacto
      </button>
    </div>
  </form>
</dialog>
<script src="/js/agenda.js" defer></script>
