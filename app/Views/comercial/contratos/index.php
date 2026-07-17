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
$servicios  = isset($servicios) && is_array($servicios) ? $servicios : [];
$redes      = isset($redes) && is_array($redes) ? $redes : [];
$tiposContrato = isset($tiposContrato) && is_array($tiposContrato) ? $tiposContrato : [];
$historialEstados = isset($historialEstados) && is_array($historialEstados) ? $historialEstados : [];
$anexosByContrato = isset($anexosByContrato) && is_array($anexosByContrato) ? $anexosByContrato : [];
$toastData  = isset($toast) && is_array($toast) ? $toast : null;
$tipoFiltro = isset($filters['tipo_contrato']) ? trim((string)$filters['tipo_contrato']) : '';
$fechaInicioFiltro = isset($filters['fecha_inicio']) ? trim((string)$filters['fecha_inicio']) : '';
$fechaFinFiltro = isset($filters['fecha_fin']) ? trim((string)$filters['fecha_fin']) : '';
$advancedOpen = $tipoFiltro !== '' || $fechaInicioFiltro !== '' || $fechaFinFiltro !== '';
$pagination = Pagination::fromRequest([
    'page'    => (int)($page ?? 1),
    'perPage' => (int)($perPage ?? 10),
], 1, max(5, (int)($perPage ?? 10)), (int)($total ?? 0));
$page    = $pagination->page;
$perPage = $pagination->perPage;
$pages   = $pagination->pages();
$prev    = max(1, $page - 1);
$next    = min($pages, $page + 1);
$basePath = '/comercial/contratos';
function buildContratoPageUrl(int $pageNumber, array $filters, int $perPage, string $basePath): string
{
    $query = array_merge($filters, [
        'page'    => $pageNumber,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return $basePath . ($queryString !== '' ? '?' . $queryString : '');
}
?>
<link rel="stylesheet" href="/css/contabilidad.css">
<section class="ent-list ent-list--cards" aria-labelledby="contratos-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['label'=>'Contratos digitales']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <?php if ($toastData && ($toastData['message'] ?? '') !== ''): ?>
    <div id="ent-toast" class="ent-toast" role="status" aria-live="polite">
      <?= contab_h((string)$toastData['message']) ?>
    </div>
  <?php endif; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="contratos-title" class="ent-title">Contratos digitales</h1>
      <p class="ent-toolbar__caption">Total: <?= contab_h((string)$total) ?> contratos</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-primary" href="<?= $basePath ?>/crear">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        Nuevo contrato
      </a>
    </div>
  </header>
  <div class="seguimiento-card seguimiento-card--filters">
    <form class="seguimiento-filters" action="<?= $basePath ?>" method="get" role="search">
      <div class="seguimiento-filters__field--wide">
        <label for="contratos-q">Buscar</label>
        <input
          id="contratos-q"
          type="search"
          name="q"
          value="<?= contab_h($filters['q'] ?? '') ?>"
          placeholder="Entidad o servicio"
          autocomplete="off"
          data-typeahead="generic"
          data-suggest-url="<?= $basePath ?>/sugerencias"
          data-suggest-value="term"
          data-suggest-label="label"
          data-suggest-min="2">
      </div>
      <div class="seguimiento-filters__grid seguimiento-filters__basic">
        <div class="seguimiento-filters__field">
          <label for="contratos-servicio">Servicio</label>
          <select id="contratos-servicio" name="servicio">
            <option value="">Todos</option>
            <?php foreach ($servicios as $servicio): ?>
              <?php $sid = isset($servicio['id']) ? (int)$servicio['id'] : 0; ?>
              <option value="<?= $sid ?>" <?= ((int)($filters['servicio'] ?? 0) === $sid) ? 'selected' : '' ?>>
                <?= contab_h($servicio['nombre'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field">
          <label for="contratos-red">Red</label>
          <select id="contratos-red" name="red">
            <option value="">Todas</option>
            <?php foreach ($redes as $red): ?>
              <?php $codigo = (string)($red['codigo'] ?? ''); ?>
              <option value="<?= contab_h($codigo) ?>" <?= (($filters['red'] ?? '') === $codigo) ? 'selected' : '' ?>>
                <?= contab_h($red['nombre'] ?? $codigo) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="seguimiento-filters__field">
          <label for="contratos-estado">Estado</label>
          <select id="contratos-estado" name="estado">
            <option value="">Todos</option>
            <?php foreach (['PENDIENTE','PAGADO','VENCIDO','ANULADO'] as $estado): ?>
              <option value="<?= $estado ?>" <?= (strtoupper((string)($filters['estado'] ?? '')) === $estado) ? 'selected' : '' ?>>
                <?= contab_h(ucfirst(strtolower($estado))) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div
        class="seguimiento-filters__advanced"
        data-advanced-filters
        <?= $advancedOpen ? '' : 'hidden' ?>>
        <div class="seguimiento-filters__grid">
          <div class="seguimiento-filters__field">
            <label for="contratos-tipo">Tipo de contrato</label>
            <select id="contratos-tipo" name="tipo_contrato">
              <option value="">Todos</option>
              <?php foreach ($tiposContrato as $tipo): ?>
                <option value="<?= contab_h($tipo) ?>" <?= (($filters['tipo_contrato'] ?? '') === $tipo) ? 'selected' : '' ?>>
                  <?= contab_h($tipo) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="seguimiento-filters__field">
            <label for="contratos-fecha-inicio">Fecha suscripción desde</label>
            <input
              id="contratos-fecha-inicio"
              type="date"
              name="fecha_inicio"
              value="<?= contab_h($filters['fecha_inicio'] ?? '') ?>">
          </div>
          <div class="seguimiento-filters__field">
            <label for="contratos-fecha-fin">Fecha suscripción hasta</label>
            <input
              id="contratos-fecha-fin"
              type="date"
              name="fecha_fin"
              value="<?= contab_h($filters['fecha_fin'] ?? '') ?>">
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
    <div class="seguimiento-empty" role="status" aria-live="polite">
      <span class="material-symbols-outlined" aria-hidden="true">article</span>
      <p>No se encontraron contratos con los filtros aplicados.</p>
    </div>
  <?php else: ?>
    <div class="contratos-grid">
      <?php foreach ($items as $item): ?>
        <?php
          $serviciosItem = isset($item['servicios']) && is_array($item['servicios']) ? $item['servicios'] : [];
          $serviciosResumen = !empty($serviciosItem) ? implode(', ', $serviciosItem) : (string)($item['servicio'] ?? '');
          $terminacionLabel = trim((string)($item['terminacion_contrato'] ?? ''));
          $fechaInicio = isset($item['fecha_contratacion']) ? (string)$item['fecha_contratacion'] : '';
          $fechaCaducidad = isset($item['fecha_caducidad']) ? (string)$item['fecha_caducidad'] : '';
          $fechaTerminacion = isset($item['fecha_finalizacion']) ? (string)$item['fecha_finalizacion'] : '';
          $pagoVencido = !empty($item['pago_vencido']);
          $estadoPagoLabel = $pagoVencido ? 'Pago vencido' : (string)($item['estado_pago'] ?? '');
          $estadoPagoSlug = $pagoVencido ? 'vencido' : strtolower(str_replace(' ', '-', (string)($item['estado_pago'] ?? '')));
          $caducidadIndefinida = !empty($item['caducidad_indefinida']);
          $caducidadLabel = $caducidadIndefinida ? 'Indefinido' : ($fechaCaducidad !== '' ? $fechaCaducidad : '—');
          $itemId = (int)($item['id'] ?? 0);
          $documentoPath = trim((string)($item['documento_contable'] ?? ''));
          $documentoUrl = $documentoPath !== '' && $itemId > 0 ? $basePath . '/' . $itemId . '/documento' : '';
          $documentoNombre = $documentoPath !== '' ? basename($documentoPath) : '';
          $anexos = $itemId > 0 && isset($anexosByContrato[$itemId]) && is_array($anexosByContrato[$itemId]) ? $anexosByContrato[$itemId] : [];
          $anexosCount = count($anexos);
          $anexosUrl = $anexosCount > 0 && $itemId > 0 ? $basePath . '/' . $itemId . '/anexos/descargar' : '';
          $redLabel = (string)($item['red_nombre'] ?? $item['codigo_red'] ?? 'Sin red');
          $faltantes = isset($item['datos_faltantes']) && is_array($item['datos_faltantes']) ? $item['datos_faltantes'] : [];
          $datosIncompletos = !empty($faltantes);
          $faltantesLabel = $datosIncompletos ? implode(', ', $faltantes) : '';
          $faltantesContacto = $datosIncompletos ? in_array('Representante legal', $faltantes, true) : false;
          $faltantesEntidad = $datosIncompletos ? (count(array_diff($faltantes, ['Representante legal'])) > 0) : false;
          if ($faltantesEntidad && $faltantesContacto) {
            $facturacionSeccion = '';
          } elseif ($faltantesContacto) {
            $facturacionSeccion = 'contacto';
          } else {
            $facturacionSeccion = 'entidad';
          }
          $facturacionUrl = '/contabilidad/facturacion/editar?cooperativa=' . contab_h((string)($item['id_cooperativa'] ?? 0));
          if ($facturacionSeccion !== '') {
            $facturacionUrl .= '&seccion=' . contab_h($facturacionSeccion);
          }
        ?>
        <article class="contrato-card">
          <header class="contrato-card__header">
            <div>
              <h2><?= contab_h($item['cooperativa'] ?? 'Entidad') ?></h2>
              <p class="contrato-card__subtitle">Suscripción:<br><?= contab_h($fechaInicio ?: '—') ?></p>
            </div>
            <div class="contrato-card__doc-actions">
              <?php if ($datosIncompletos): ?>
                <span class="contrato-chip contrato-chip--warn" title="Faltan datos: <?= contab_h($faltantesLabel) ?>">
                  Datos incompletos
                </span>
              <?php endif; ?>
              <span class="contrato-chip contrato-chip--estado estado-<?= contab_h($estadoPagoSlug) ?>">
                <?= contab_h($estadoPagoLabel) ?>
              </span>
            </div>
          </header>
          <div class="contrato-card__meta">
            <div class="contrato-card__meta-stack">
              <span class="contrato-chip contrato-chip--tipo">Tipo: <?= contab_h($item['tipo_contrato'] ?? '—') ?></span>
              <span class="contrato-chip contrato-chip--red">Red: <?= contab_h($redLabel !== '' ? $redLabel : 'Sin red') ?></span>
            </div>
            <div class="contrato-card__meta-stack">
              <button
                type="button"
                class="contrato-card__doc-btn"
                data-action="mostrar-documento"
                data-doc-url="<?= contab_h($documentoUrl) ?>"
                data-doc-nombre="<?= contab_h($documentoNombre) ?>"
                data-doc-contrato="<?= contab_h((string)$itemId) ?>"
                data-doc-entidad="<?= contab_h($item['cooperativa'] ?? '') ?>"
                title="<?= $documentoUrl === '' ? 'Sin documento adjunto' : 'Ver documento adjunto' ?>"
                aria-label="<?= $documentoUrl === '' ? 'Sin documento adjunto' : 'Ver documento adjunto' ?>"
                aria-haspopup="dialog"
                <?= $documentoUrl === '' ? 'disabled' : '' ?>
              >
                <span class="material-symbols-outlined" aria-hidden="true">description</span>
              </button>
              <button
                type="button"
                class="contrato-card__doc-btn"
                data-action="descargar-anexos"
                data-anexos-url="<?= contab_h($anexosUrl) ?>"
                title="<?= $anexosUrl === '' ? 'Sin anexos' : 'Descargar anexos (' . $anexosCount . ')' ?>"
                aria-label="<?= $anexosUrl === '' ? 'Sin anexos' : 'Descargar anexos (' . $anexosCount . ')' ?>"
                <?= $anexosUrl === '' ? 'disabled' : '' ?>
              >
                <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
              </button>
            </div>
          </div>
          <dl class="contrato-card__body">
            <div>
              <dt>Servicios</dt>
              <dd>
                <?php if (!empty($serviciosItem)): ?>
                  <span class="contrato-services">
                    <?php foreach ($serviciosItem as $svcNombre): ?>
                      <span class="contrato-chip contrato-chip--service"><?= contab_h($svcNombre) ?></span>
                    <?php endforeach; ?>
                  </span>
                <?php else: ?>
                  <?= contab_h($item['servicio'] ?? 'Sin servicios') ?>
                <?php endif; ?>
              </dd>
            </div>
            <div>
              <dt>Caducidad</dt>
              <dd><?= contab_h($caducidadLabel) ?></dd>
            </div>
            <div>
              <dt>Terminación</dt>
              <dd>
                <?php if ($terminacionLabel !== ''): ?>
                  <small><?= contab_h($terminacionLabel) ?></small><br>
                <?php endif; ?>
                <?= contab_h($fechaTerminacion ?: '—') ?>
              </dd>
            </div>
            <div>
              <dt>Total</dt>
              <dd>$<?= contab_h(number_format((float)($item['valor_total'] ?? 0), 2)) ?></dd>
            </div>
            <div>
              <dt>Pagos registrados</dt>
              <dd>
                <?= contab_h((string)($item['historial_count'] ?? 0)) ?>
                <?php if (!empty($item['historial_estado'])): ?>
                  <span class="contrato-chip contrato-chip--historial"><?= contab_h(ucfirst(strtolower((string)$item['historial_estado']))) ?></span>
                <?php endif; ?>
              </dd>
            </div>
          </dl>
          <footer class="contrato-card__footer">
            <div class="contrato-card__actions">
              <div class="contrato-card__actions-row">
                <a class="btn btn-sm contrato-card__edit-btn" href="<?= $basePath ?>/editar?id=<?= contab_h((string)($item['id'] ?? 0)) ?>">
                  <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                  Editar
                </a>
                <?php if ($datosIncompletos): ?>
                  <a class="btn btn-sm btn-outline" href="<?= $facturacionUrl ?>">
                    <span class="material-symbols-outlined" aria-hidden="true">assignment</span>
                    Completar info
                  </a>
                <?php endif; ?>
              </div>
              <div class="contrato-card__actions-row">
                <button type="button" class="btn btn-sm btn-outline" data-action="mostrar-historial"
                        data-contrato-id="<?= contab_h((string)($item['id'] ?? 0)) ?>"
                        data-entidad-id="<?= contab_h((string)($item['id_cooperativa'] ?? 0)) ?>"
                        data-entidad="<?= contab_h($item['cooperativa'] ?? '') ?>"
                        data-servicio="<?= contab_h($serviciosResumen) ?>"
                        data-contrato-fecha="<?= contab_h($fechaInicio) ?>"
                        data-contrato-caducidad="<?= contab_h($fechaCaducidad) ?>"
                        data-contrato-indefinido="<?= $caducidadIndefinida ? '1' : '0' ?>"
                        data-contrato-periodo="<?= contab_h((string)($item['periodo_facturacion'] ?? '')) ?>"
                        data-contrato-base="<?= contab_h(number_format((float)($item['valor_contratado'] ?? 0), 2, '.', '')) ?>"
                        data-contrato-iva="<?= contab_h(number_format((float)($item['valor_iva'] ?? 0), 2, '.', '')) ?>"
                        data-contrato-total="<?= contab_h(number_format((float)($item['valor_total'] ?? 0), 2, '.', '')) ?>">
                  <span class="material-symbols-outlined" aria-hidden="true">history</span>
                  Historial
                </button>
                <form method="post" action="<?= $basePath ?>/eliminar" onsubmit="return confirm('¿Eliminar este contrato?');">
                  <input type="hidden" name="id" value="<?= contab_h((string)($item['id'] ?? 0)) ?>">
                  <button type="submit" class="btn btn-sm btn-danger">
                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                    Eliminar
                  </button>
                </form>
              </div>
            </div>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
    <?php
      ent_render_pagination([
        'page'       => $page,
        'pages'      => $pages,
        'prev_url'   => buildContratoPageUrl($prev, $filters, $perPage, $basePath),
        'next_url'   => buildContratoPageUrl($next, $filters, $perPage, $basePath),
        'aria_label' => 'Paginación de contratos',
        'class'      => 'pagination pagination--center',
        'prev_label' => 'Anterior',
        'next_label' => 'Siguiente',
        'info_label' => 'Página ' . (int)$page . ' de ' . (int)$pages,
        'rel_prev'   => 'prev',
        'rel_next'   => 'next',
      ]);
    ?>
  <?php endif; ?>
</section>
<?php
$historialEstadosJson = json_encode($historialEstados, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<script>
window.contabHistorialEstados = <?= $historialEstadosJson ?: '[]' ?>;
</script>
<div class="modal-overlay" data-historial-overlay hidden>
  <div class="modal-dialog modal-dialog--wide" data-historial-modal role="dialog" aria-modal="true" aria-labelledby="historial-modal-title">
    <header class="modal-header modal-header--historial">
      <h2 id="historial-modal-title" class="modal-title modal-title--historial">Historial de pagos</h2>
      <button type="button" class="btn btn-sm" data-historial-close>
        <span class="material-symbols-outlined" aria-hidden="true">close</span>
      </button>
    </header>
    <section class="modal-body">
      <p class="modal-subtitle" data-historial-contrato></p>
      <table class="table modal-table">
        <thead>
          <tr>
            <th>Periodo</th>
            <th>Emisión</th>
            <th>Monto</th>
            <th>Estado</th>
            <th>Pago</th>
            <th>Saldo por cubrir</th>
            <th>Observaciones</th>
            <th>Comprobante</th>
            <th></th>
          </tr>
        </thead>
        <tbody data-historial-list></tbody>
      </table>
      <div class="historial-toggle">
        <button type="button" class="btn btn-primary" data-historial-auto>Pago automático</button>
        <button type="button" class="btn btn-outline is-active" data-historial-toggle="pago">Registrar pago</button>
      </div>
      <div class="historial-form-wrap" data-historial-form-wrap>
        <h3 class="modal-section-title">Registrar nuevo pago</h3>
        <form class="historial-form" data-historial-form enctype="multipart/form-data">
        <input type="hidden" name="id_cooperativa" data-historial-entidad>
        <input type="hidden" name="id_contratacion" data-historial-contrato-id>
        <div class="form-grid">
          <div class="form-field">
            <label for="hist-form-periodo">Periodo</label>
            <input id="hist-form-periodo" type="text" name="periodo" required placeholder="Ej.: Febrero 2025">
            <span class="form-hint">Referencia de la factura o ciclo de cobro.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-emision">Emisión</label>
            <input id="hist-form-emision" type="date" name="fecha_emision" required aria-describedby="hint-hist-emision">
            <span id="hint-hist-emision" class="form-hint">Fecha en que se emite la factura.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-vencimiento">Vencimiento</label>
            <input id="hist-form-vencimiento" type="date" name="fecha_vencimiento" aria-describedby="hint-hist-vencimiento">
            <span id="hint-hist-vencimiento" class="form-hint">Opcional, define la fecha límite de pago.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-pago">Fecha pago</label>
            <input id="hist-form-pago" type="date" name="fecha_pago" aria-describedby="hint-hist-pago">
            <span id="hint-hist-pago" class="form-hint">Registra cuándo se efectuó el pago, si corresponde.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-base">Monto base</label>
            <input id="hist-form-base" type="number" step="0.01" name="monto_base" required placeholder="Ej.: 800.00" aria-describedby="hint-hist-base" data-historial-base>
            <span id="hint-hist-base" class="form-hint">Importe sin impuestos registrado en la factura.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-iva-rate">IVA (%)</label>
            <input id="hist-form-iva-rate" type="number" step="0.01" name="iva_porcentaje" value="15" min="0" max="99" aria-describedby="hint-hist-iva-rate" data-historial-iva-rate>
            <span id="hint-hist-iva-rate" class="form-hint">Porcentaje del impuesto aplicado al monto base.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-iva">IVA (15%)</label>
            <input id="hist-form-iva" type="number" step="0.01" name="monto_iva" placeholder="Calculado automáticamente" data-historial-iva>
            <span class="form-hint">Ajusta el valor calculado si se aplica otro porcentaje.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-total">Total</label>
            <input id="hist-form-total" type="number" step="0.01" name="monto_total" placeholder="Base + IVA" data-historial-total>
            <span class="form-hint">Suma final facturada (incluye IVA y descuentos).</span>
          </div>
          <div class="form-field">
            <label for="hist-form-pagado">Monto pagado</label>
            <input id="hist-form-pagado" type="number" step="0.01" name="monto_pagado" placeholder="Ej.: 800.00" data-historial-pagado>
            <span class="form-hint">Si pagó menos del total se registrará como parcial.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-estado">Estado</label>
            <select id="hist-form-estado" name="estado" data-historial-estado aria-describedby="hint-hist-estado"></select>
            <span id="hint-hist-estado" class="form-hint">Selecciona si el pago está pendiente, vencido o pagado.</span>
          </div>
          <div class="form-field">
            <label for="hist-form-comprobante">Comprobante</label>
            <input id="hist-form-comprobante" type="file" name="comprobante" accept="application/pdf,image/*">
            <span class="form-hint">Adjunta el comprobante de pago o la factura escaneada.</span>
          </div>
          <div class="form-field form-field--full">
            <label for="hist-form-observaciones">Observaciones</label>
            <textarea id="hist-form-observaciones" name="observaciones" rows="2" placeholder="Notas internas sobre el pago, retenciones o acuerdos."></textarea>
            <span class="form-hint">Comparte información útil para seguimiento futuro.</span>
          </div>
        </div>
        <div class="form-actions ent-actions">
          <button class="btn btn-primary" type="submit">Añadir pago</button>
        </div>
      </form>
      </div>
    </section>
  </div>
</div>
<div class="modal-overlay" data-doc-overlay hidden>
  <div class="modal-dialog modal-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="doc-modal-title" data-doc-modal>
    <header class="modal-header">
      <h2 id="doc-modal-title">Documento adjunto</h2>
      <button type="button" class="btn btn-sm" data-doc-close>
        <span class="material-symbols-outlined" aria-hidden="true">close</span>
      </button>
    </header>
    <section class="modal-body modal-body--document">
      <iframe data-doc-frame title="Vista previa del documento" loading="lazy"></iframe>
      <p class="modal-footnote" data-doc-fallback hidden>El archivo no pudo mostrarse. Usa el botón de descarga para abrirlo en otra pestaña.</p>
    </section>
    <footer class="modal-footer">
      <a class="btn btn-primary" href="#" target="_blank" rel="noopener" data-doc-download>Descargar</a>
      <button type="button" class="btn btn-cancel" data-doc-close-footer>Cerrar</button>
    </footer>
  </div>
</div>
<script src="/js/search-typeahead.js" defer></script>
<script src="/js/seguimiento-filtros.js" defer></script>
<script src="/js/contabilidad-contratos.js" defer></script>