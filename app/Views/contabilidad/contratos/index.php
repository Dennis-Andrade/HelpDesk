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
$basePath = '/contabilidad/contratos';
function buildContratoPageUrl(int $pageNumber, array $filters, int $perPage, string $basePath): string
{
    $query = array_merge($filters, [
        'page'    => $pageNumber,
        'perPage' => $perPage,
    ]);
    $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return $basePath . ($queryString !== '' ? '?' . $queryString : '');
}
include __DIR__ . '/../../partials/breadcrumbs.php';
?>
<link rel="stylesheet" href="/css/contabilidad.css">
<section class="ent-container" aria-labelledby="contratos-title">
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
    <div class="ent-table-wrap">
      <table class="ent-table contratos-table">
        <thead>
          <tr>
            <th>Entidad</th>
            <th>Tipo / Red</th>
            <th>Servicios</th>
            <th>Vigencia</th>
            <th>Total</th>
            <th>Estado pago</th>
            <th>Pagos</th>
            <th>Docs</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <?php
              $serviciosItem = isset($item['servicios']) && is_array($item['servicios']) ? $item['servicios'] : [];
              $serviciosResumen = !empty($serviciosItem) ? implode(', ', $serviciosItem) : (string)($item['servicio'] ?? '');
              $fechaInicio = isset($item['fecha_contratacion']) ? (string)$item['fecha_contratacion'] : '';
              $fechaCaducidad = isset($item['fecha_caducidad']) ? (string)$item['fecha_caducidad'] : '';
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
            <tr>
              <td class="contratos-table__entidad">
                <?= contab_h($item['cooperativa'] ?? 'Entidad') ?>
                <?php if ($datosIncompletos): ?>
                  <span class="contrato-warn-icon" data-tooltip="Faltan datos: <?= contab_h($faltantesLabel) ?>">
                    <span class="material-symbols-outlined" aria-hidden="true">warning</span>
                  </span>
                <?php endif; ?>
                <?php if ($fechaInicio !== ''): ?>
                  <small class="contratos-table__fecha"><?= contab_h($fechaInicio) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <span class="contrato-chip contrato-chip--tipo"><?= contab_h($item['tipo_contrato'] ?? '—') ?></span>
                <br><small><?= contab_h($redLabel !== '' ? $redLabel : 'Sin red') ?></small>
              </td>
              <td class="contratos-table__servicios">
                <?php if (!empty($serviciosItem)): ?>
                  <div class="contratos-chips-grid">
                    <?php foreach ($serviciosItem as $svcNombre): ?>
                      <span class="contrato-chip contrato-chip--service"><?= contab_h($svcNombre) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <?= contab_h($item['servicio'] ?? '—') ?>
                <?php endif; ?>
              </td>
              <td><?= contab_h($caducidadLabel) ?></td>
              <td>$<?= contab_h(number_format((float)($item['valor_total'] ?? 0), 2)) ?></td>
              <td>
                <span class="contrato-chip contrato-chip--estado estado-<?= contab_h($estadoPagoSlug) ?>">
                  <?= contab_h($estadoPagoLabel) ?>
                </span>
              </td>
              <td>
                <?= contab_h((string)($item['historial_count'] ?? 0)) ?>
                <?php if (!empty($item['historial_estado'])): ?>
                  <span class="contrato-chip contrato-chip--historial"><?= contab_h(ucfirst(strtolower((string)$item['historial_estado']))) ?></span>
                <?php endif; ?>
              </td>
              <td class="contratos-table__docs">
                <div class="contratos-btns-grid">
                  <button
                    type="button"
                    class="contrato-card__doc-btn"
                    data-action="mostrar-documento"
                    data-doc-url="<?= contab_h($documentoUrl) ?>"
                    data-doc-nombre="<?= contab_h($documentoNombre) ?>"
                    data-doc-contrato="<?= contab_h((string)$itemId) ?>"
                    data-doc-entidad="<?= contab_h($item['cooperativa'] ?? '') ?>"
                    title="<?= $documentoUrl === '' ? 'Sin documento adjunto' : 'Ver documento' ?>"
                    aria-label="<?= $documentoUrl === '' ? 'Sin documento adjunto' : 'Ver documento' ?>"
                    aria-haspopup="dialog"
                    <?= $documentoUrl === '' ? 'disabled' : '' ?>
                  ><span class="material-symbols-outlined" aria-hidden="true">description</span></button>
                  <button
                    type="button"
                    class="contrato-card__doc-btn"
                    data-action="descargar-anexos"
                    data-anexos-url="<?= contab_h($anexosUrl) ?>"
                    title="<?= $anexosUrl === '' ? 'Sin anexos' : 'Descargar anexos (' . $anexosCount . ')' ?>"
                    aria-label="<?= $anexosUrl === '' ? 'Sin anexos' : 'Descargar anexos (' . $anexosCount . ')' ?>"
                    <?= $anexosUrl === '' ? 'disabled' : '' ?>
                  ><span class="material-symbols-outlined" aria-hidden="true">attach_file</span></button>
                </div>
              </td>
              <td class="contratos-table__actions">
                <div class="contratos-btns-grid">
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
                          data-contrato-total="<?= contab_h(number_format((float)($item['valor_total'] ?? 0), 2, '.', '')) ?>"
                          aria-label="Historial de pagos" title="Historial de pagos">
                    <span class="material-symbols-outlined" aria-hidden="true">history</span>
                  </button>
                  <a class="btn btn-sm" href="<?= $basePath ?>/editar?id=<?= contab_h((string)($item['id'] ?? 0)) ?>" aria-label="Editar" title="Editar">
                    <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                  </a>
                  <?php if ($datosIncompletos): ?>
                    <a class="btn btn-sm btn-outline" href="<?= $facturacionUrl ?>" aria-label="Completar info" title="Completar info">
                      <span class="material-symbols-outlined" aria-hidden="true">assignment</span>
                    </a>
                  <?php endif; ?>
                  <form method="post" action="<?= $basePath ?>/eliminar" onsubmit="return confirm('¿Eliminar este contrato?');" style="display:contents;">
                    <input type="hidden" name="id" value="<?= contab_h((string)($item['id'] ?? 0)) ?>">
                    <button type="submit" class="btn btn-sm btn-danger" aria-label="Eliminar" title="Eliminar">
                      <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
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
            <th>Saldo</th>
            <th>Obs.</th>
            <th>Detalles</th>
            <th>N° Comprobante</th>
            <th></th>
          </tr>
        </thead>
        <tbody data-historial-list></tbody>
      </table>
      <div class="historial-pagination" data-historial-pagination hidden></div>
      <div class="historial-toggle">
        <button type="button" class="btn btn-primary" data-historial-auto disabled title="Registra un pago manual primero">Prellenar pago</button>
        <button type="button" class="btn btn-outline is-active" data-historial-toggle="pago">Registrar pago</button>
      </div>
      <div class="historial-form-wrap" data-historial-form-wrap>
        <h3 class="modal-section-title">Registrar nuevo pago</h3>
        <form class="historial-form" data-historial-form>
        <input type="hidden" name="id_cooperativa" data-historial-entidad>
        <input type="hidden" name="id_contratacion" data-historial-contrato-id>
        <div class="hf-section">
          <h4 class="hf-section__title">Datos de facturación</h4>
          <div class="hf-grid hf-grid--3">
            <div class="form-field">
              <label for="hist-form-periodo">Periodo</label>
              <input id="hist-form-periodo" type="text" name="periodo" placeholder="Ej.: Febrero 2025">
              <span class="form-hint">Referencia de la factura o ciclo de cobro.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-emision">Fecha de emisión</label>
              <input id="hist-form-emision" type="date" name="fecha_emision" aria-describedby="hint-hist-emision">
              <span id="hint-hist-emision" class="form-hint">Fecha en que se emite la factura.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-vencimiento">Fecha de vencimiento</label>
              <input id="hist-form-vencimiento" type="date" name="fecha_vencimiento" aria-describedby="hint-hist-vencimiento">
              <span id="hint-hist-vencimiento" class="form-hint">Fecha límite de pago (opcional).</span>
            </div>
          </div>
        </div>
        <div class="hf-section">
          <h4 class="hf-section__title">Desglose de valores</h4>
          <div class="hf-grid hf-grid--3">
            <div class="form-field">
              <label for="hist-form-base">Monto base</label>
              <input id="hist-form-base" type="number" step="0.01" name="monto_base" placeholder="Ej.: 800.00" aria-describedby="hint-hist-base" data-historial-base>
              <span id="hint-hist-base" class="form-hint">Subtotal sin impuestos de la factura.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-iva-rate">Tasa IVA (%)</label>
              <input id="hist-form-iva-rate" type="number" step="0.01" name="iva_porcentaje" value="15" min="0" max="99" aria-describedby="hint-hist-iva-rate" data-historial-iva-rate>
              <span id="hint-hist-iva-rate" class="form-hint">Porcentaje de IVA aplicado.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-iva">IVA calculado</label>
              <input id="hist-form-iva" type="number" step="0.01" name="monto_iva" placeholder="Calculado automáticamente" data-historial-iva>
              <span class="form-hint">Ajusta si el valor difiere del calculado.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-ret-iva-rate">Retención IVA</label>
              <div class="hf-ret-row">
                <input id="hist-form-ret-iva-rate" type="number" step="0.01" name="retencion_iva_porcentaje" min="0" max="100" placeholder="%" class="hf-ret-pct" data-historial-ret-iva-rate>
                <span class="hf-ret-symbol">%</span>
                <span class="hf-ret-eq">=</span>
                <input id="hist-form-ret-iva" type="number" step="0.01" name="retencion_iva" value="0" min="0" placeholder="0.00" class="hf-ret-val" data-historial-ret-iva>
              </div>
              <span class="form-hint">% sobre el IVA → valor descontado del total.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-ret-fuente-rate">Retención en la fuente</label>
              <div class="hf-ret-row">
                <input id="hist-form-ret-fuente-rate" type="number" step="0.01" name="retencion_fuente_porcentaje" min="0" max="100" placeholder="%" class="hf-ret-pct" data-historial-ret-fuente-rate>
                <span class="hf-ret-symbol">%</span>
                <span class="hf-ret-eq">=</span>
                <input id="hist-form-ret-fuente" type="number" step="0.01" name="retencion_fuente" value="0" min="0" placeholder="0.00" class="hf-ret-val" data-historial-ret-fuente>
              </div>
              <span class="form-hint">% sobre la base → valor descontado del total.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-total">Total a cobrar</label>
              <input id="hist-form-total" type="number" step="0.01" name="monto_total" placeholder="Base + IVA − Retenciones" data-historial-total>
              <span class="form-hint">Base + IVA − Ret. IVA − Ret. Fuente.</span>
            </div>
          </div>
        </div>
        <div class="hf-section">
          <h4 class="hf-section__title">Registro de cobro</h4>
          <div class="hf-grid hf-grid--3">
            <div class="form-field">
              <label for="hist-form-pago">Fecha de pago</label>
              <input id="hist-form-pago" type="date" name="fecha_pago" aria-describedby="hint-hist-pago">
              <span id="hint-hist-pago" class="form-hint">Fecha en que se efectuó el pago.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-pagado">Monto pagado</label>
              <input id="hist-form-pagado" type="number" step="0.01" name="monto_pagado" placeholder="Ej.: 800.00" data-historial-pagado>
              <span class="form-hint">Si es menor al total se registrará como pago parcial.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-estado">Estado del pago</label>
              <select id="hist-form-estado" name="estado" data-historial-estado aria-describedby="hint-hist-estado"></select>
              <span id="hint-hist-estado" class="form-hint">Pendiente, vencido, parcial o pagado.</span>
            </div>
          </div>
        </div>
        <div class="hf-section">
          <h4 class="hf-section__title">Documentación y referencias</h4>
          <div class="hf-grid hf-grid--3">
            <div class="form-field">
              <label for="hist-form-comprobante">N° Comprobante</label>
              <input id="hist-form-comprobante" type="text" name="comprobante_path" maxlength="250" placeholder="Número del comprobante de pago">
              <span class="form-hint">Número del comprobante o factura emitida.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-observaciones">Observaciones</label>
              <textarea id="hist-form-observaciones" name="observaciones" rows="2" placeholder="Notas internas sobre el pago."></textarea>
              <span class="form-hint">Notas de seguimiento o aclaraciones.</span>
            </div>
            <div class="form-field">
              <label for="hist-form-detalles">Detalles</label>
              <textarea id="hist-form-detalles" name="detalles" rows="2" placeholder="Información adicional del pago."></textarea>
              <span class="form-hint">Información adicional o notas específicas.</span>
            </div>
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
<style>
.contrato-warn-icon {
  position: relative;
  display: inline-flex;
  align-items: center;
  color: #f59e0b;
  vertical-align: middle;
  cursor: default;
  margin-left: 0.25rem;
}
.contrato-warn-icon .material-symbols-outlined {
  font-size: 1rem;
}
.contrato-warn-icon::after {
  content: attr(data-tooltip);
  position: absolute;
  bottom: calc(100% + 4px);
  left: 50%;
  transform: translateX(-50%);
  background: #1f2937;
  color: #fff;
  font-size: 0.75rem;
  white-space: nowrap;
  padding: 0.25rem 0.5rem;
  border-radius: 0.25rem;
  pointer-events: none;
  opacity: 0;
  transition: opacity 0.15s;
  z-index: 10;
}
.contrato-warn-icon:hover::after {
  opacity: 1;
}
.contratos-chips-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.25rem;
}
.contratos-btns-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.25rem;
}
.contratos-table td,
.contratos-table th {
  padding: 0.35rem 0.5rem;
  vertical-align: middle;
}
.contrato-chip {
  font-size: 0.7rem;
  padding: 0.125rem 0.375rem;
}
.contratos-table__entidad {
  white-space: nowrap;
}
.hf-section {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 0.5rem;
  padding: 0.875rem 1rem;
  margin-bottom: 0.75rem;
}
.hf-section:last-of-type {
  margin-bottom: 0;
}
.hf-section__title {
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #6b7280;
  margin: 0 0 0.75rem 0;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid #e5e7eb;
}
.hf-grid {
  display: grid;
  gap: 0.75rem;
}
.hf-grid--3 {
  grid-template-columns: repeat(3, 1fr);
}
@media (max-width: 640px) {
  .hf-grid--3 {
    grid-template-columns: 1fr;
  }
}
.modal-table th,
.modal-table td {
  text-align: center;
}
.modal-table th:first-child,
.modal-table td:first-child {
  text-align: left;
}
.historial-toggle {
  justify-content: flex-end;
}
.historial-form-wrap .form-actions {
  justify-content: flex-end;
}
.hf-ret-row {
  display: flex;
  align-items: center;
  gap: 0.375rem;
}
.hf-ret-pct {
  width: 4rem;
  flex-shrink: 0;
  padding: 0.4375rem 0.5rem !important;
  text-align: center;
}
.hf-ret-val {
  flex: 1;
  min-width: 0;
}
.hf-ret-symbol {
  font-size: 0.8125rem;
  font-weight: 600;
  color: #6b7280;
  flex-shrink: 0;
}
.hf-ret-eq {
  font-size: 0.875rem;
  color: #9ca3af;
  flex-shrink: 0;
  padding: 0 0.125rem;
}
</style>
<script src="/js/contabilidad-contratos.js" defer></script>