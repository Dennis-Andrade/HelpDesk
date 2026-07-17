<?php
use App\Services\Shared\Pagination;
if (!function_exists('contab_h')) {
    function contab_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$items      = isset($items) && is_array($items) ? $items : [];
$filters    = isset($filters) && is_array($filters) ? $filters : [];
$toastData  = isset($toast) && is_array($toast) ? $toast : null;
$provincias = isset($provincias) && is_array($provincias) ? $provincias : [];
$cantones   = isset($cantones) && is_array($cantones) ? $cantones : [];
$provinciaFiltro = isset($filters['provincia']) ? trim((string)$filters['provincia']) : '';
$cantonFiltro = isset($filters['canton']) ? trim((string)$filters['canton']) : '';
$estadoFiltro = isset($filters['estado']) ? trim((string)$filters['estado']) : '';
$advancedOpen = $cantonFiltro !== '';
$pagination = Pagination::fromRequest([
    'page'    => (int)($page ?? 1),
    'perPage' => (int)($perPage ?? 10),
], 1, max(5, (int)($perPage ?? 10)), (int)($total ?? 0));
$page    = $pagination->page;
$perPage = $pagination->perPage;
$pages   = $pagination->pages();
$prev    = max(1, $page - 1);
$next    = min($pages, $page + 1);
$basePath = '/contabilidad/facturacion';
function buildFacturacionUrl(int $page, array $filters, int $perPage, string $basePath): string
{
    $query = array_merge($filters, [
        'page'    => $page,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return $basePath . ($queryString !== '' ? '?' . $queryString : '');
}
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<link rel="stylesheet" href="/css/contabilidad.css">
<section class="ent-container" aria-labelledby="facturacion-title">
  <?php if ($toastData && ($toastData['message'] ?? '') !== ''): ?>
    <div id="ent-toast" class="ent-toast" role="status" aria-live="polite">
      <?= contab_h((string)$toastData['message']) ?>
    </div>
  <?php endif; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="facturacion-title" class="ent-title">Datos de facturación</h1>
      <p class="ent-toolbar__caption">Registros: <?= contab_h((string)$total) ?></p>
    </div>
  </header>
  <div class="seguimiento-card seguimiento-card--filters">
    <form class="seguimiento-filters" action="<?= $basePath ?>" method="get" role="search" data-facturacion-filters>
      <div class="seguimiento-filters__field--wide">
        <label for="facturacion-q">Buscar</label>
        <input
          id="facturacion-q"
          type="search"
          name="q"
          value="<?= contab_h($filters['q'] ?? '') ?>"
          placeholder="Entidad, RUC o correo"
          autocomplete="off"
          data-typeahead="generic"
          data-suggest-url="/contabilidad/facturacion/sugerencias"
          data-suggest-value="term"
          data-suggest-label="label"
          data-suggest-min="2">
      </div>
      <div class="seguimiento-filters__grid seguimiento-filters__basic">
        <div class="seguimiento-filters__field">
          <label for="facturacion-provincia">Provincia</label>
          <select id="facturacion-provincia" name="provincia" data-cantones-url="/shared/cantones">
            <option value="">Todas</option>
            <?php foreach ($provincias as $provincia): ?>
              <?php $pid = (int)($provincia['id'] ?? 0); ?>
              <option value="<?= $pid ?>" <?= ((int)($filters['provincia'] ?? 0) === $pid) ? 'selected' : '' ?>>
                <?= contab_h($provincia['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field">
          <label for="facturacion-estado">Estado de datos</label>
          <select id="facturacion-estado" name="estado">
            <option value="">Todos</option>
            <option value="completo" <?= $estadoFiltro === 'completo' ? 'selected' : '' ?>>Completos</option>
            <option value="incompleto" <?= $estadoFiltro === 'incompleto' ? 'selected' : '' ?>>Incompletos</option>
          </select>
        </div>
      </div>
      <div class="seguimiento-filters__advanced" data-advanced-filters <?= $advancedOpen ? '' : 'hidden' ?>>
        <div class="seguimiento-filters__grid">
          <div class="seguimiento-filters__field">
            <label for="facturacion-canton">Cantón</label>
            <select id="facturacion-canton" name="canton">
              <option value="">Todos</option>
              <?php foreach ($cantones as $canton): ?>
                <?php $cid = (int)($canton['id'] ?? 0); ?>
                <option value="<?= $cid ?>" <?= ((int)($filters['canton'] ?? 0) === $cid) ? 'selected' : '' ?>>
                  <?= contab_h($canton['nombre'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
      <div class="seguimiento-filters__actions seguimiento-filters__actions--split">
        <div class="seguimiento-filters__actions-left">
          <button
            type="button"
            class="btn btn-primary btn-ghost"
            data-toggle-filters
            aria-expanded="<?= $advancedOpen ? 'true' : 'false' ?>">
            <span class="material-symbols-outlined" aria-hidden="true">
              <?= $advancedOpen ? 'unfold_less' : 'tune' ?>
            </span>
            <span data-label-open<?= $advancedOpen ? ' hidden' : '' ?>>Más filtros</span>
            <span data-label-close<?= $advancedOpen ? '' : ' hidden' ?>>Menos filtros</span>
          </button>
        </div>
        <div class="seguimiento-filters__actions-right">
          <button class="btn btn-primary" type="submit">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            Buscar
          </button>
          <a class="btn btn-outline" href="<?= $basePath ?>">
            <span class="material-symbols-outlined" aria-hidden="true">refresh</span>
            Limpiar
          </a>
        </div>
      </div>
    </form>
  </div>
  <?php if (empty($items)): ?>
    <div class="card" role="status" aria-live="polite">No hay registros de facturación con los filtros seleccionados.</div>
  <?php else: ?>
    <div class="facturacion-grid">
      <?php foreach ($items as $item): ?>
        <?php
          $emails = isset($item['emails']) && is_array($item['emails']) ? $item['emails'] : [];
          $telefonosFijos = isset($item['telefonos_fijos']) && is_array($item['telefonos_fijos']) ? $item['telefonos_fijos'] : [];
          $telefonosCel = isset($item['telefonos_cel']) && is_array($item['telefonos_cel']) ? $item['telefonos_cel'] : [];
          $servicios = isset($item['servicios']) && is_array($item['servicios']) ? $item['servicios'] : [];
          $serviciosLabel = (string)($item['servicios_text'] ?? '');
          $totalFact = (float)($item['total_facturacion'] ?? 0);
          $datosIncompletos = !empty($item['datos_incompletos']);
          $faltantes = isset($item['datos_faltantes']) && is_array($item['datos_faltantes']) ? $item['datos_faltantes'] : [];
          $contactoNombre = (string)($item['contabilidad_nombre'] ?? '');
          $contactoTelefono = (string)($item['contabilidad_telefono'] ?? '');
          $contactoEmail = (string)($item['contacto_email'] ?? '');
          $repLegalNombre = (string)($item['representante_legal_nombre'] ?? '');
          $repLegalEmail = (string)($item['representante_legal_email'] ?? '');
          $repLegalTelefono = (string)($item['representante_legal_telefono'] ?? '');
          $contactoLabel = !empty($item['contacto_completo']) ? 'Editar contacto' : 'Agregar contacto';
          $provinciaLabel = (string)($item['provincia_nombre'] ?? $item['provincia'] ?? '');
          $cantonLabel = (string)($item['canton_nombre'] ?? $item['canton'] ?? '');
          $emailPrincipal = $emails[0] ?? '';
          $emailExtra = max(0, count($emails) - 1);
          $fijoPrincipal = $telefonosFijos[0] ?? '';
          $fijoExtra = max(0, count($telefonosFijos) - 1);
          $celPrincipal = $telefonosCel[0] ?? '';
          $celExtra = max(0, count($telefonosCel) - 1);
        ?>
        <article class="facturacion-card">
          <header class="facturacion-card__header">
            <div>
              <h3><?= contab_h($item['cooperativa'] ?? '') ?></h3>
              <p class="facturacion-card__subtitle">
                <?= ($item['ruc'] ?? '') !== '' ? 'RUC / Cédula ' . contab_h($item['ruc']) : 'Sin RUC / Cédula' ?>
              </p>
              <?php if ($datosIncompletos && $faltantes): ?>
                <span class="facturacion-chip facturacion-chip--warn">Faltan: <?= contab_h(implode(', ', $faltantes)) ?></span>
              <?php endif; ?>
            </div>
            <div class="facturacion-card__actions">
              <button
                type="button"
                class="btn btn-sm btn-outline"
                data-facturacion-open
                data-facturacion-title="<?= contab_h($item['cooperativa'] ?? '') ?>">
                Ver más
              </button>
              <a class="btn btn-sm" href="<?= $basePath ?>/editar?cooperativa=<?= contab_h((string)($item['id_cooperativa'] ?? 0)) ?>&seccion=entidad">Editar datos</a>
            </div>
          </header>
          <div class="facturacion-carousel" data-facturacion-carousel>
            <button type="button" class="facturacion-carousel__btn" data-carousel-prev aria-label="Anterior">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
            </button>
            <div class="facturacion-carousel__track" data-carousel-track>
              <section class="facturacion-slide is-active" data-carousel-slide>
                <h4 class="facturacion-slide__title">Información de la entidad</h4>
                <dl class="facturacion-slide__grid">
                  <div>
                    <dt>RUC / Cédula</dt>
                    <dd><?= contab_h(($item['ruc'] ?? '') !== '' ? $item['ruc'] : '—') ?></dd>
                  </div>
                  <div>
                    <dt>Dirección facturación</dt>
                    <dd><?= contab_h($item['direccion'] ?? '—') ?></dd>
                  </div>
                  <div>
                    <dt>Provincia</dt>
                    <dd><?= contab_h($provinciaLabel !== '' ? $provinciaLabel : '—') ?></dd>
                  </div>
                  <div>
                    <dt>Cantón</dt>
                    <dd><?= contab_h($cantonLabel !== '' ? $cantonLabel : '—') ?></dd>
                  </div>
                  <div>
                    <dt>Correos</dt>
                    <dd>
                      <?php if ($emailPrincipal !== ''): ?>
                        <span class="facturacion-summary">
                          <span class="facturacion-summary__value"><?= contab_h($emailPrincipal) ?></span>
                          <?php if ($emailExtra > 0): ?>
                            <span class="facturacion-summary__extra">+<?= contab_h((string)$emailExtra) ?></span>
                          <?php endif; ?>
                        </span>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </dd>
                  </div>
                  <div>
                    <dt>Teléfono fijo</dt>
                    <dd>
                      <?php if ($fijoPrincipal !== ''): ?>
                        <span class="facturacion-summary">
                          <span class="facturacion-summary__value"><?= contab_h($fijoPrincipal) ?></span>
                          <?php if ($fijoExtra > 0): ?>
                            <span class="facturacion-summary__extra">+<?= contab_h((string)$fijoExtra) ?></span>
                          <?php endif; ?>
                        </span>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </dd>
                  </div>
                  <div>
                    <dt>Teléfono celular</dt>
                    <dd>
                      <?php if ($celPrincipal !== ''): ?>
                        <span class="facturacion-summary">
                          <span class="facturacion-summary__value"><?= contab_h($celPrincipal) ?></span>
                          <?php if ($celExtra > 0): ?>
                            <span class="facturacion-summary__extra">+<?= contab_h((string)$celExtra) ?></span>
                          <?php endif; ?>
                        </span>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </dd>
                  </div>
                  <div>
                    <dt>Servicios</dt>
                    <dd>
                      <?php if ($servicios): ?>
                        <span class="facturacion-list">
                          <?php foreach ($servicios as $servicio): ?>
                            <span class="facturacion-list__item"><?= contab_h($servicio) ?></span>
                          <?php endforeach; ?>
                        </span>
                      <?php else: ?>
                        <?= contab_h($serviciosLabel !== '' ? $serviciosLabel : '—') ?>
                      <?php endif; ?>
                    </dd>
                  </div>
                  <div>
                    <dt>Total facturación</dt>
                    <dd><?= '$' . contab_h(number_format($totalFact, 2)) ?></dd>
                  </div>
                </dl>
              </section>
              <section class="facturacion-slide" data-carousel-slide>
                <h4 class="facturacion-slide__title">Contacto contable</h4>
                <dl class="facturacion-slide__grid">
                  <div>
                    <dt>Nombre</dt>
                    <dd><?= contab_h($contactoNombre !== '' ? $contactoNombre : '—') ?></dd>
                  </div>
                  <div>
                    <dt>Correo</dt>
                    <dd><?= contab_h($contactoEmail !== '' ? $contactoEmail : '—') ?></dd>
                  </div>
                  <div>
                    <dt>Teléfono</dt>
                    <dd><?= contab_h($contactoTelefono !== '' ? $contactoTelefono : '—') ?></dd>
                  </div>
                </dl>
                <div class="facturacion-slide__actions">
                  <a class="btn btn-sm btn-outline" href="<?= $basePath ?>/editar?cooperativa=<?= contab_h((string)($item['id_cooperativa'] ?? 0)) ?>&seccion=contacto"><?= contab_h($contactoLabel) ?></a>
                </div>
              </section>
              <section class="facturacion-slide" data-carousel-slide>
                <h4 class="facturacion-slide__title">Representante legal</h4>
                <dl class="facturacion-slide__grid">
                  <div>
                    <dt>Nombre</dt>
                    <dd><?= contab_h($repLegalNombre !== '' ? $repLegalNombre : '—') ?></dd>
                  </div>
                  <div>
                    <dt>Correo</dt>
                    <dd><?= contab_h($repLegalEmail !== '' ? $repLegalEmail : '—') ?></dd>
                  </div>
                  <div>
                    <dt>Teléfono</dt>
                    <dd><?= contab_h($repLegalTelefono !== '' ? $repLegalTelefono : '—') ?></dd>
                  </div>
                </dl>
              </section>
            </div>
            <button type="button" class="facturacion-carousel__btn" data-carousel-next aria-label="Siguiente">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            </button>
          </div>
          <div class="facturacion-carousel__dots" data-carousel-dots>
            <button type="button" class="facturacion-carousel__dot is-active" data-carousel-dot data-index="0" aria-label="Entidad"></button>
            <button type="button" class="facturacion-carousel__dot" data-carousel-dot data-index="1" aria-label="Contacto contable"></button>
            <button type="button" class="facturacion-carousel__dot" data-carousel-dot data-index="2" aria-label="Representante legal"></button>
          </div>
          <div class="facturacion-detail" data-facturacion-detalle hidden>
            <section class="facturacion-detail__section">
              <h3 class="facturacion-detail__title">Información de la entidad</h3>
              <dl class="facturacion-detail__grid">
                <div>
                  <dt>RUC / Cédula</dt>
                  <dd><?= contab_h(($item['ruc'] ?? '') !== '' ? $item['ruc'] : '—') ?></dd>
                </div>
                <div>
                  <dt>Dirección facturación</dt>
                  <dd><?= contab_h($item['direccion'] ?? '—') ?></dd>
                </div>
                <div>
                  <dt>Provincia</dt>
                  <dd><?= contab_h($provinciaLabel !== '' ? $provinciaLabel : '—') ?></dd>
                </div>
                <div>
                  <dt>Cantón</dt>
                  <dd><?= contab_h($cantonLabel !== '' ? $cantonLabel : '—') ?></dd>
                </div>
                <div>
                  <dt>Correos</dt>
                  <dd>
                    <?php if ($emails): ?>
                      <ul class="facturacion-detail__list">
                        <?php foreach ($emails as $correo): ?>
                          <li><?= contab_h($correo) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php else: ?>
                      —
                    <?php endif; ?>
                  </dd>
                </div>
                <div>
                  <dt>Teléfonos fijos</dt>
                  <dd>
                    <?php if ($telefonosFijos): ?>
                      <ul class="facturacion-detail__list">
                        <?php foreach ($telefonosFijos as $telefono): ?>
                          <li><?= contab_h($telefono) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php else: ?>
                      —
                    <?php endif; ?>
                  </dd>
                </div>
                <div>
                  <dt>Teléfonos celulares</dt>
                  <dd>
                    <?php if ($telefonosCel): ?>
                      <ul class="facturacion-detail__list">
                        <?php foreach ($telefonosCel as $telefono): ?>
                          <li><?= contab_h($telefono) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php else: ?>
                      —
                    <?php endif; ?>
                  </dd>
                </div>
                <div>
                  <dt>Servicios</dt>
                  <dd>
                    <?php if ($servicios): ?>
                      <ul class="facturacion-detail__list">
                        <?php foreach ($servicios as $servicio): ?>
                          <li><?= contab_h($servicio) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php else: ?>
                      <?= contab_h($serviciosLabel !== '' ? $serviciosLabel : '—') ?>
                    <?php endif; ?>
                  </dd>
                </div>
                <div>
                  <dt>Total facturación</dt>
                  <dd><?= '$' . contab_h(number_format($totalFact, 2)) ?></dd>
                </div>
              </dl>
            </section>
            <section class="facturacion-detail__section">
              <h3 class="facturacion-detail__title">Contacto contable</h3>
              <dl class="facturacion-detail__grid">
                <div>
                  <dt>Nombre</dt>
                  <dd><?= contab_h($contactoNombre !== '' ? $contactoNombre : '—') ?></dd>
                </div>
                <div>
                  <dt>Correo</dt>
                  <dd><?= contab_h($contactoEmail !== '' ? $contactoEmail : '—') ?></dd>
                </div>
                <div>
                  <dt>Teléfono</dt>
                  <dd><?= contab_h($contactoTelefono !== '' ? $contactoTelefono : '—') ?></dd>
                </div>
              </dl>
            </section>
            <section class="facturacion-detail__section">
              <h3 class="facturacion-detail__title">Representante legal</h3>
              <dl class="facturacion-detail__grid">
                <div>
                  <dt>Nombre</dt>
                  <dd><?= contab_h($repLegalNombre !== '' ? $repLegalNombre : '—') ?></dd>
                </div>
                <div>
                  <dt>Correo</dt>
                  <dd><?= contab_h($repLegalEmail !== '' ? $repLegalEmail : '—') ?></dd>
                </div>
                <div>
                  <dt>Teléfono</dt>
                  <dd><?= contab_h($repLegalTelefono !== '' ? $repLegalTelefono : '—') ?></dd>
                </div>
              </dl>
            </section>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <nav class="pagination" aria-label="Paginación">
      <?php if ($page > 1): ?>
        <a href="<?= contab_h(buildFacturacionUrl($prev, $filters, $perPage, $basePath)) ?>" rel="prev">&laquo; Anterior</a>
      <?php else: ?>
        <span class="disabled">&laquo; Anterior</span>
      <?php endif; ?>
      <span>Página <?= contab_h((string)$page) ?> de <?= contab_h((string)$pages) ?></span>
      <?php if ($page < $pages): ?>
        <a href="<?= contab_h(buildFacturacionUrl($next, $filters, $perPage, $basePath)) ?>" rel="next">Siguiente &raquo;</a>
      <?php else: ?>
        <span class="disabled">Siguiente &raquo;</span>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
<div class="modal-overlay" data-facturacion-modal hidden>
  <div class="modal-dialog modal-dialog--wide">
    <header class="modal-header facturacion-modal__header">
      <h2 class="facturacion-modal__title" data-facturacion-modal-title>Detalle de facturación</h2>
      <button type="button" class="btn btn-sm" data-facturacion-modal-close>
        <span class="material-symbols-outlined" aria-hidden="true">close</span>
      </button>
    </header>
    <div class="modal-body facturacion-modal__body" data-facturacion-modal-body></div>
  </div>
</div>
<script src="/js/search-typeahead.js" defer></script>
<script src="/js/contabilidad-facturacion.js" defer></script>
