<?php
if (!function_exists('cump_ticket_detail_h')) {
    function cump_ticket_detail_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('cump_ticket_detail_format')) {
    function cump_ticket_detail_format(?string $value, string $format = 'd/m/Y H:i'): string
    {
        if ($value === null || trim($value) === '') {
            return '—';
        }
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return cump_ticket_detail_h($value);
        }
        return date($format, $timestamp);
    }
}
if (!function_exists('cump_ticket_detail_money')) {
    function cump_ticket_detail_money($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $num = (float)$value;
        return number_format($num, 2, '.', ',');
    }
}
$ticket        = is_array($ticket ?? null) ? $ticket : [];
$historial     = is_array($historial ?? null) ? $historial : [];
$responsables  = is_array($responsables ?? null) ? $responsables : [];
$seguimientoTipos = is_array($seguimientoTipos ?? null) ? $seguimientoTipos : [];
$toast         = isset($toast) && is_array($toast) ? $toast : null;
$redirectTo    = isset($redirectTo) ? (string)$redirectTo : '/comercial/gestion';
$basePath      = isset($basePath) ? (string)$basePath : '/comercial/gestion';
$currentUserId = isset($currentUserId) ? (int)$currentUserId : null;
$departamentoId = isset($departamentoId) ? (int)$departamentoId : 0;
$departamentos  = is_array($departamentos ?? null) ? $departamentos : [];
$prospecto     = is_array($prospecto ?? null) ? $prospecto : [];
$servicios     = is_array($servicios ?? null) ? $servicios : [];
$adjuntosPorSeguimiento = is_array($adjuntosPorSeguimiento ?? null) ? $adjuntosPorSeguimiento : [];
$archivosContrato = is_array($archivosContrato ?? null) ? $archivosContrato : [];
$prospectoHistorial = is_array($prospectoHistorial ?? null) ? $prospectoHistorial : [];
$ticketId      = isset($ticket['id']) ? (int)$ticket['id'] : 0;
$codigo        = isset($ticket['codigo']) ? (string)$ticket['codigo'] : '';
$asunto        = isset($ticket['asunto']) ? (string)$ticket['asunto'] : '';
$estado        = isset($ticket['estado']) ? (string)$ticket['estado'] : '';
$prioridad     = isset($ticket['prioridad']) ? (string)$ticket['prioridad'] : '';
$categoria     = isset($ticket['categoria']) ? (string)$ticket['categoria'] : '';
$cooperativa   = isset($ticket['cooperativa']) ? (string)$ticket['cooperativa'] : 'Sin cooperativa';
$cooperativaId = isset($ticket['id_cooperativa']) ? (int)$ticket['id_cooperativa'] : 0;
$esProspecto   = !empty($ticket['es_prospecto']);
$descripcion   = isset($ticket['descripcion']) ? (string)$ticket['descripcion'] : '';
$observaciones = isset($ticket['observaciones']) ? (string)$ticket['observaciones'] : '';
$fechaApertura = isset($ticket['fecha_apertura']) ? (string)$ticket['fecha_apertura'] : '';
$fechaCierre   = isset($ticket['fecha_cierre']) ? (string)$ticket['fecha_cierre'] : '';
$ticketCerrado = strcasecmp(trim($estado), 'Cerrado') === 0;
$destinoDepto  = isset($ticket['destino_departamento_id']) ? (int)$ticket['destino_departamento_id'] : 0;
$esDerivado    = $destinoDepto > 0 && $destinoDepto !== $departamentoId;
$derivadoDesde = stripos($observaciones, 'Derivado desde') !== false;
$destinoNombre = '';
$estadoLabel = comercial_estado_label($estado);
$prioridadLabel = comercial_prioridad_label($prioridad);
$contratoHistorialId = 0;
if (!empty($prospectoHistorial)) {
    foreach ($prospectoHistorial as $histItem) {
        $histId = isset($histItem['id']) ? (int)$histItem['id'] : 0;
        $histCategoria = isset($histItem['categoria']) ? (string)$histItem['categoria'] : '';
        $histArchivo = isset($histItem['archivo_path']) ? (string)$histItem['archivo_path'] : '';
        if ($histId > 0 && $histArchivo !== '' && strcasecmp(trim($histCategoria), 'Contrato') === 0) {
            $contratoHistorialId = $histId;
            break;
        }
    }
}
foreach ($departamentos as $depto) {
    if (!isset($depto['id'], $depto['nombre'])) { continue; }
    if ((int)$depto['id'] === $destinoDepto) {
        $destinoNombre = (string)$depto['nombre'];
        break;
    }
}
$productosProspecto = $prospecto['productos_ofertados'] ?? [];
if (!is_array($productosProspecto)) {
    $productosProspecto = [];
}
$serviciosNombres = [];
if (!empty($productosProspecto) && !empty($servicios)) {
    foreach ($servicios as $srv) {
        $srvId = (int)($srv['id'] ?? $srv['id_servicio'] ?? 0);
        $srvNombre = (string)($srv['nombre'] ?? $srv['nombre_servicio'] ?? '');
        if (in_array($srvId, $productosProspecto, true) && $srvNombre !== '') {
            $serviciosNombres[] = $srvNombre;
        }
    }
}
$matrixPrecio = isset($prospecto['matrix_precio']) ? (string)$prospecto['matrix_precio'] : '';
$pjPrecio = isset($prospecto['pj_precio']) ? (string)$prospecto['pj_precio'] : '';
$sicLicenciasGratis = isset($prospecto['sic_licencias_gratuitas']) ? (string)$prospecto['sic_licencias_gratuitas'] : '';
$sicLicenciasPago = isset($prospecto['sic_licencias_pago']) ? (string)$prospecto['sic_licencias_pago'] : '';
$sicLicenciasPagoPrecio = isset($prospecto['sic_licencias_pago_precio']) ? (string)$prospecto['sic_licencias_pago_precio'] : '';
$sicLicenciasCore = isset($prospecto['sic_licencias_core']) ? (string)$prospecto['sic_licencias_core'] : '';
$sicCorePrecio = isset($prospecto['sic_core_precio']) ? (string)$prospecto['sic_core_precio'] : '';
$sisplaListas = isset($prospecto['sispla_listas_automaticas']) ? (string)$prospecto['sispla_listas_automaticas'] : '';
$sisplaPrecio = isset($prospecto['sispla_precio']) ? (string)$prospecto['sispla_precio'] : '';
$corefinPrecio = isset($prospecto['corefin_precio']) ? (string)$prospecto['corefin_precio'] : '';
$riesgosPrecio = isset($prospecto['riesgos_precio']) ? (string)$prospecto['riesgos_precio'] : '';
$protecdatosPrecio = isset($prospecto['protecdatos_precio']) ? (string)$prospecto['protecdatos_precio'] : '';
$valorPropuesta = isset($prospecto['valor_propuesta']) ? (string)$prospecto['valor_propuesta'] : '';
$precioVenta = isset($prospecto['precio_venta']) ? (string)$prospecto['precio_venta'] : '';
$ivaPorcentaje = isset($prospecto['iva_porcentaje']) ? (string)$prospecto['iva_porcentaje'] : '15';
$ivaValor = isset($prospecto['iva_valor']) ? (string)$prospecto['iva_valor'] : '';
$totalPropuesta = isset($prospecto['total_propuesta']) ? (string)$prospecto['total_propuesta'] : '';
$observacionesPropuesta = isset($prospecto['observaciones_propuesta']) ? (string)$prospecto['observaciones_propuesta'] : '';
$descuentoPorcentaje = isset($prospecto['descuento_porcentaje']) ? (string)$prospecto['descuento_porcentaje'] : '';
$propuestaPeriodo = isset($prospecto['propuesta_periodo']) ? (string)$prospecto['propuesta_periodo'] : 'mensual';
if ($propuestaPeriodo === '') {
    $propuestaPeriodo = 'mensual';
}
$descuentoMensual = $propuestaPeriodo === 'mensual' ? $descuentoPorcentaje : '';
$descuentoAnual = $propuestaPeriodo === 'anual' ? $descuentoPorcentaje : '';
$valorPropuestaNum = $valorPropuesta !== '' ? (float)$valorPropuesta : 0.0;
$valorMensual = $valorPropuestaNum > 0 ? number_format($valorPropuestaNum, 2, '.', '') : '';
$valorAnual = $valorPropuestaNum > 0 ? number_format($valorPropuestaNum * 12, 2, '.', '') : '';
$cierreMensual = $valorPropuestaNum > 0 ? $valorPropuestaNum - ($valorPropuestaNum * ((float)($descuentoMensual !== '' ? $descuentoMensual : 0) / 100)) : 0.0;
$cierreAnual = $valorPropuestaNum > 0 ? ($valorPropuestaNum * 12) - (($valorPropuestaNum * 12) * ((float)($descuentoAnual !== '' ? $descuentoAnual : 0) / 100)) : 0.0;
$cierreMensualValue = $cierreMensual > 0 ? number_format($cierreMensual, 2, '.', '') : '';
$cierreAnualValue = $cierreAnual > 0 ? number_format($cierreAnual, 2, '.', '') : '';
$bloquearContratoAnual = $propuestaPeriodo === 'anual';
$propuestaFecha = isset($prospecto['propuesta_fecha']) ? (string)$prospecto['propuesta_fecha'] : '';
$esContrato = strcasecmp(trim($categoria), 'Contrato') === 0;
$prospectoHistorial = is_array($prospectoHistorial ?? null) ? $prospectoHistorial : [];
$anexosCount = count($archivosContrato);
$contratoLink = '';
if ($contratoHistorialId > 0) {
    $contratoLink = '/comercial/historial/' . $contratoHistorialId . '/descargar';
} elseif ($esProspecto && $esContrato && $ticketId > 0) {
    $contratoLink = $basePath . '/' . $ticketId . '/contrato/descargar';
}
$anexosLink = $anexosCount > 0 && $ticketId > 0 ? '/comercial/gestion/' . $ticketId . '/adjuntos/descargar' : '';
$anexosLabel = $anexosCount > 0 ? 'Anexos (' . $anexosCount . ')' : 'Anexos';
?>
<section class="ticket-detail ent-container">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['href'=>$basePath,'label'=>'Gestiones'], ['label'=>'Detalle ' . $codigo]]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ticket-detail__header card">
    <div class="ticket-detail__titles">
      <p class="ticket-detail__code"><?= cump_ticket_detail_h($codigo) ?></p>
      <h1 class="ent-title"><?= cump_ticket_detail_h($asunto !== '' ? $asunto : 'Gestión sin asunto') ?></h1>
      <p class="ticket-detail__subtitle">
        <?= $esProspecto ? 'Prospecto · ' : '' ?><?= cump_ticket_detail_h($cooperativa) ?>
      </p>
    </div>
    <dl class="ticket-detail__meta">
      <div>
        <dt>Estado</dt>
        <dd><span class="ticket-detail__badge"><?= cump_ticket_detail_h($estadoLabel) ?></span></dd>
      </div>
      <div>
        <dt>Prioridad</dt>
        <dd><span class="ticket-detail__badge"><?= cump_ticket_detail_h($prioridadLabel) ?></span></dd>
      </div>
      <div>
        <dt>Categoría</dt>
        <dd><span class="ticket-detail__badge"><?= cump_ticket_detail_h($categoria) ?></span></dd>
      </div>
      <?php if ($esDerivado): ?>
        <div>
          <dt>Derivado a</dt>
          <dd><span class="ticket-detail__badge" style="background-color:#f97316;color:#fff;"><?= cump_ticket_detail_h($destinoNombre !== '' ? $destinoNombre : 'Otro módulo') ?></span></dd>
        </div>
      <?php elseif ($derivadoDesde): ?>
        <div>
          <dt>Derivado desde</dt>
          <dd><span class="ticket-detail__badge" style="background-color:#f97316;color:#fff;">Otro módulo</span></dd>
        </div>
      <?php endif; ?>
      <div>
        <dt>Fecha Propuesta</dt>
        <dd>
          <?php
            $fechaPropuestaDisplay = $propuestaFecha !== '' ? $propuestaFecha : ($fechaApertura !== '' ? $fechaApertura : date('Y-m-d H:i:s'));
          ?>
          <?= cump_ticket_detail_h(cump_ticket_detail_format($fechaPropuestaDisplay, 'd/m/Y H:i')) ?>
        </dd>
      </div>
      <div>
        <dt>Cierre</dt>
        <dd><?= $fechaCierre !== '' ? cump_ticket_detail_h(cump_ticket_detail_format($fechaCierre, 'd/m/Y')) : 'Pendiente' ?></dd>
      </div>
    </dl>
    <div class="ticket-detail__actions" style="display:flex;gap:0.5rem;justify-content:space-between;align-items:center;">
      <a class="btn btn-outline" href="<?= cump_ticket_detail_h($basePath) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver al listado
      </a>
      <?php if ($ticketId > 0): ?>
      <div class="ent-dropdown" data-role="contrato-menu">
        <button type="button" class="btn btn-secondary ent-dropdown__trigger" data-action="contrato-toggle" aria-expanded="false">
          <span class="material-symbols-outlined" aria-hidden="true">description</span>
          Contrato
          <span class="material-symbols-outlined ent-dropdown__chevron" aria-hidden="true">expand_more</span>
        </button>
        <div class="ent-dropdown__panel" role="menu" data-contrato-panel hidden>
          <?php if ($contratoLink !== ''): ?>
            <a class="ent-dropdown__option" href="<?= cump_ticket_detail_h($contratoLink) ?>" role="menuitem">Contrato</a>
          <?php else: ?>
            <span class="ent-dropdown__option is-disabled" aria-disabled="true">Contrato</span>
          <?php endif; ?>
          <?php if ($anexosLink !== ''): ?>
            <a class="ent-dropdown__option" href="<?= cump_ticket_detail_h($anexosLink) ?>" role="menuitem"><?= cump_ticket_detail_h($anexosLabel) ?></a>
          <?php else: ?>
            <span class="ent-dropdown__option is-disabled" aria-disabled="true"><?= cump_ticket_detail_h($anexosLabel) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div class="ent-toast ent-toast--<?= cump_ticket_detail_h($toast['variant'] ?? 'info') ?>" role="status">
      <?= cump_ticket_detail_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <?php if ($esProspecto || !empty($prospectoHistorial)): ?>
  <div class="ticket-detail__resumen-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
    <?php if (!empty($serviciosNombres)): ?>
    <section class="card ticket-detail__propuesta-resumen" style="margin:0;">
      <h2 class="ticket-detail__section-title">Resumen de la Propuesta</h2>
      <div class="propuesta-resumen__servicios">
        <strong>Servicios ofertados:</strong>
        <ul class="propuesta-resumen__lista">
          <?php foreach ($serviciosNombres as $srvNombre): ?>
            <li><?= cump_ticket_detail_h($srvNombre) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php if ($totalPropuesta !== '' && (float)$totalPropuesta > 0): ?>
        <div class="propuesta-resumen__total">
          <span class="propuesta-resumen__label">Total propuesta:</span>
          <span class="propuesta-resumen__valor">$<?= cump_ticket_detail_h(number_format((float)$totalPropuesta, 2, '.', ',')) ?></span>
        </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>
    <section class="card ticket-detail__historial-resumen" style="margin:0;">
      <h2 class="ticket-detail__section-title">Histórico de Estados</h2>
      <?php if (empty($prospectoHistorial)): ?>
        <p style="color:#6b7280;font-size:0.9rem;">Sin registros de historial.</p>
      <?php else: ?>
        <?php
          $historialOrdenado = $prospectoHistorial;
          $historialInicio = [];
          $historialOtros = [];
          foreach ($prospectoHistorial as $item) {
              $tipoRegistro = strtolower(trim((string)($item['tipo_registro'] ?? '')));
              if ($tipoRegistro === 'creacion') {
                  $historialInicio[] = $item;
              } else {
                  $historialOtros[] = $item;
              }
          }
          if ($historialInicio || $historialOtros) {
              $historialOrdenado = array_merge($historialInicio, $historialOtros);
          }
        ?>
        <ul class="historial-resumen__lista" style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:0.5rem;max-height:200px;overflow-y:auto;">
          <?php foreach ($historialOrdenado as $histItem): ?>
            <?php
              $histFecha = isset($histItem['fecha_registro']) ? cump_ticket_detail_format($histItem['fecha_registro'], 'd/m/Y') : '';
              $histTipo = isset($histItem['tipo_registro']) ? (string)$histItem['tipo_registro'] : '';
              $histCategoria = isset($histItem['categoria']) ? (string)$histItem['categoria'] : '';
              $histEstado = isset($histItem['estado_gestion']) ? (string)$histItem['estado_gestion'] : '';
              $histValor = isset($histItem['total_propuesta']) && $histItem['total_propuesta'] !== '' ? number_format((float)$histItem['total_propuesta'], 2, '.', ',') : '';
              $histTipoLabel = $histTipo === 'creacion' ? 'Registro inicial' : ($histTipo === 'seguimiento' ? 'Seguimiento' : ucfirst($histTipo));
              $histArchivoPath = isset($histItem['archivo_path']) ? (string)$histItem['archivo_path'] : '';
              $histArchivoNombre = isset($histItem['archivo_nombre']) ? (string)$histItem['archivo_nombre'] : '';
              $histEsContrato = strcasecmp(trim($histCategoria), 'Contrato') === 0;
              $histIcono = $histEsContrato ? 'description' : 'picture_as_pdf';
              $histColor = $histEsContrato ? '#1e40af' : '#f97316';
              $histTieneArchivo = $histArchivoPath !== '';
            ?>
            <?php $histId = isset($histItem['id']) ? (int)$histItem['id'] : 0; ?>
            <li style="display:flex;align-items:center;gap:0.5rem;padding:0.5rem;border-radius:0.5rem;background:#f9fafb;border:1px solid #e5e7eb;<?= $histTieneArchivo ? 'cursor:pointer;' : '' ?>" <?= $histTieneArchivo ? 'onclick="window.location.href=\'/comercial/historial/' . $histId . '/descargar\'"' : '' ?>>
              <span class="material-symbols-outlined" style="color:<?= $histColor ?>;font-size:1.2rem;" aria-hidden="true"><?= $histIcono ?></span>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:0.85rem;color:#1f2937;"><?= cump_ticket_detail_h($histTipoLabel) ?></div>
                <div style="font-size:0.75rem;color:#6b7280;">
                  <?= cump_ticket_detail_h($histFecha) ?>
                  <?php if ($histCategoria !== ''): ?>
                    &middot; <?= cump_ticket_detail_h($histCategoria) ?>
                  <?php endif; ?>
                  <?php if ($histEstado !== ''): ?>
                    &middot; <?= cump_ticket_detail_h($histEstado) ?>
                  <?php endif; ?>
                  <?php if ($histValor !== ''): ?>
                    &middot; $<?= cump_ticket_detail_h($histValor) ?>
                  <?php endif; ?>
                </div>
              </div>
              <?php if ($histTieneArchivo): ?>
                <a
                  href="/comercial/historial/<?= $histId ?>/descargar"
                  onclick="event.stopPropagation();"
                  style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#e5e7eb;color:#374151;text-decoration:none;"
                  title="Descargar <?= cump_ticket_detail_h($histArchivoNombre) ?>">
                  <span class="material-symbols-outlined" style="font-size:1rem;" aria-hidden="true">download</span>
                </a>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <?php if (!empty($archivosContrato)): ?>
        <h3 style="margin:0.75rem 0 0.35rem;font-size:0.85rem;color:#374151;">Documentos adjuntos</h3>
        <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:0.35rem;">
          <?php foreach ($archivosContrato as $docContrato): ?>
            <?php
              $docArchivoId = isset($docContrato['id_archivo']) ? (int)$docContrato['id_archivo'] : 0;
              $docRuta = isset($docContrato['ruta_relativa']) ? (string)$docContrato['ruta_relativa'] : '';
              $docNombre = isset($docContrato['nombre_original']) ? (string)$docContrato['nombre_original'] : '';
              $docExt = strtolower(pathinfo($docNombre, PATHINFO_EXTENSION));
              $docIcono = $docExt === 'pdf' ? 'picture_as_pdf' : 'description';
              $docColor = $docExt === 'pdf' ? '#dc2626' : '#1e40af';
              if ($docArchivoId < 1 || $docRuta === '' || $docNombre === '') { continue; }
            ?>
            <li style="display:flex;align-items:center;gap:0.5rem;padding:0.4rem 0.5rem;border-radius:0.5rem;background:#f0f4ff;border:1px solid #dbeafe;">
              <span class="material-symbols-outlined" style="color:<?= $docColor ?>;font-size:1.1rem;" aria-hidden="true"><?= $docIcono ?></span>
              <span style="flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:0.8rem;font-weight:600;color:#1e3a5f;"><?= cump_ticket_detail_h($docNombre) ?></span>
              <a
                href="/comercial/gestion/adjuntos/<?= $docArchivoId ?>/descargar"
                style="display:flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#1e3a5f;color:#fff;text-decoration:none;"
                title="Descargar <?= cump_ticket_detail_h($docNombre) ?>">
                <span class="material-symbols-outlined" style="font-size:0.9rem;" aria-hidden="true">download</span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
  <?php endif; ?>
  <section class="card ticket-detail__body">
    <h2 class="ticket-detail__section-title">Descripción</h2>
    <p class="ticket-detail__description"><?= $descripcion !== '' ? nl2br(cump_ticket_detail_h($descripcion)) : 'Sin descripción registrada.' ?></p>
    <?php if ($observaciones !== ''): ?>
      <div class="ticket-detail__solution">
        <h3>Observaciones</h3>
        <p><?= nl2br(cump_ticket_detail_h($observaciones)) ?></p>
      </div>
    <?php endif; ?>
  </section>
  <section class="card ticket-followup">
    <div class="ticket-followup__head">
      <div>
        <h2 class="ticket-detail__section-title">Historial de seguimiento</h2>
        <p class="ticket-followup__caption">
          <?= count($historial) ?> seguimientos registrados para esta gestión.
        </p>
      </div>
      <?php if (!$ticketCerrado && !$esDerivado): ?>
        <button type="button" class="btn btn-secondary" data-action="followup-open">
          <span class="material-symbols-outlined" aria-hidden="true">note_add</span>
          Nuevo seguimiento
        </button>
      <?php endif; ?>
    </div>
    <?php if (!$historial): ?>
      <div class="ticket-followup__empty">
        <span class="material-symbols-outlined" aria-hidden="true">event_available</span>
        <p>Aún no se registran seguimientos para esta gestión comercial.</p>
      </div>
    <?php else: ?>
      <div class="ticket-followup__list">
        <?php foreach ($historial as $item): ?>
          <?php
            $seguimientoFecha = isset($item['fecha_actividad']) ? (string)$item['fecha_actividad'] : '';
            $seguimientoFin   = isset($item['fecha_finalizacion']) ? (string)$item['fecha_finalizacion'] : '';
            $responsable      = isset($item['responsable']) ? (string)$item['responsable'] : '';
            $tipo             = isset($item['tipo']) ? (string)$item['tipo'] : '';
            $tituloSeg        = isset($item['titulo']) ? (string)$item['titulo'] : '';
            $estadoGestion    = isset($item['estado_gestion']) ? (string)$item['estado_gestion'] : '';
            $estadoGestionLabel = $estadoGestion;
            if ($estadoGestion === 'En revisión') {
              $estadoGestionLabel = 'En evaluación';
            } elseif ($estadoGestion === 'No aprobada') {
              $estadoGestionLabel = 'Rechazada';
            } elseif ($estadoGestion === 'En formalización') {
              $estadoGestionLabel = 'En negociación';
            } elseif ($estadoGestion === 'Concretado' || $estadoGestion === 'Cierre exitoso') {
              $estadoGestionLabel = 'Cerrado';
            } elseif ($estadoGestion === 'No concretado') {
              $estadoGestionLabel = 'Cancelado';
            }
            $estadoClass = '';
            if (in_array($estadoGestionLabel, ['En evaluación', 'En negociación'], true)) {
              $estadoClass = 'is-proceso';
            } elseif (in_array($estadoGestionLabel, ['Cerrado', 'Aprobada'], true)) {
              $estadoClass = 'is-cerrado';
            } elseif (in_array($estadoGestionLabel, ['Rechazada', 'Cancelado'], true)) {
              $estadoClass = 'is-cancelado';
            }
            $canal            = isset($item['canal']) ? (string)$item['canal'] : '';
            $descripcionSeg   = isset($item['descripcion']) ? (string)$item['descripcion'] : '';
            $observacionesSeg = isset($item['observaciones']) ? (string)$item['observaciones'] : '';
            $archivoNombre    = isset($item['archivo_nombre']) ? (string)$item['archivo_nombre'] : '';
            $archivoPath      = isset($item['archivo_path']) ? (string)$item['archivo_path'] : '';
            $adjuntos = isset($adjuntosPorSeguimiento[$item['id'] ?? 0]) ? $adjuntosPorSeguimiento[$item['id'] ?? 0] : [];
            $totalSeguimiento = '';
            if ($totalPropuesta !== '' && (float)$totalPropuesta > 0) {
              $totalSeguimiento = $totalPropuesta;
            } elseif ($precioVenta !== '' && (float)$precioVenta > 0) {
              $totalSeguimiento = $precioVenta;
            }
            $labelTotal = $tipo === 'Contrato' ? 'Total del contrato' : 'Total de la propuesta';
          ?>
          <article class="ticket-followup-card">
            <div class="ticket-followup-card__meta">
              <span>
                <strong><?= cump_ticket_detail_h($tipo) ?></strong>
                <?php if ($canal !== ''): ?>
                  · <?= cump_ticket_detail_h($canal) ?>
                <?php endif; ?>
                <?php if ($responsable !== ''): ?>
                  · <?= cump_ticket_detail_h($responsable) ?>
                <?php endif; ?>
              </span>
              <span>
                <?= cump_ticket_detail_h(cump_ticket_detail_format($seguimientoFecha, 'd/m/Y')) ?>
                <?php if ($seguimientoFin !== ''): ?>
                  &ndash; <?= cump_ticket_detail_h(cump_ticket_detail_format($seguimientoFin, 'd/m/Y')) ?>
                <?php endif; ?>
              </span>
            </div>
            <?php if ($tituloSeg !== ''): ?>
              <h3 class="ticket-followup-card__title"><?= cump_ticket_detail_h($tituloSeg) ?></h3>
            <?php endif; ?>
            <p class="ticket-followup-card__description">
              <?= nl2br(cump_ticket_detail_h($descripcionSeg)) ?>
            </p>
            <?php if ($observacionesSeg !== ''): ?>
              <div class="ticket-followup-card__obs">
                <strong>Observaciones:</strong> <?= nl2br(cump_ticket_detail_h($observacionesSeg)) ?>
              </div>
            <?php endif; ?>
            <?php if (!empty($serviciosNombres)): ?>
              <div class="ticket-followup-card__services">
                <strong>Servicios:</strong>
                <span><?= cump_ticket_detail_h(implode(' · ', $serviciosNombres)) ?></span>
              </div>
            <?php endif; ?>
            <?php if ($totalSeguimiento !== ''): ?>
              <div class="ticket-followup-card__total">
                <span><?= cump_ticket_detail_h($labelTotal) ?></span>
                <strong>$<?= cump_ticket_detail_h(cump_ticket_detail_money($totalSeguimiento)) ?></strong>
              </div>
            <?php endif; ?>
            <?php if ($adjuntos): ?>
              <div class="ticket-followup-card__attachments">
                <?php foreach ($adjuntos as $adjunto): ?>
                  <?php
                    $adjuntoId = isset($adjunto['id_archivo']) ? (int)$adjunto['id_archivo'] : 0;
                    $nombreAdj = isset($adjunto['nombre_original']) ? (string)$adjunto['nombre_original'] : '';
                    if ($adjuntoId < 1 || $nombreAdj === '') { continue; }
                  ?>
                  <a
                    class="ticket-followup-card__attachment"
                    href="/comercial/gestion/adjuntos/<?= $adjuntoId ?>/descargar">
                    <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                    <?= cump_ticket_detail_h($nombreAdj) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php elseif ($archivoNombre !== '' && $archivoPath !== ''): ?>
              <a
                class="ticket-followup-card__attachment"
                href="/storage/<?= cump_ticket_detail_h(ltrim($archivoPath, '/')) ?>"
                download="<?= cump_ticket_detail_h($archivoNombre) ?>"
                rel="noopener">
                <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                <?= cump_ticket_detail_h($archivoNombre) ?>
              </a>
            <?php endif; ?>
            <?php if ($estadoGestionLabel !== ''): ?>
              <div class="ticket-followup-card__estado <?= $estadoClass !== '' ? 'ticket-followup-card__estado--' . $estadoClass : '' ?>">
                <?= cump_ticket_detail_h($estadoGestionLabel) ?>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</section>
<dialog id="ticket-followup-modal" class="ent-modal ent-modal--fullscreen" aria-labelledby="ticket-followup-title">
  <div class="ent-modal__header">
    <h2 id="ticket-followup-title" style="color:#ffffff;font-weight:700;">Seguimiento del prospecto</h2>
    <button type="button" class="ent-modal__close" data-action="followup-close" aria-label="Cerrar">
      <span class="material-symbols-outlined" aria-hidden="true">close</span>
    </button>
  </div>
  <form
    class="ticket-followup-form"
    method="post"
    action="/comercial/gestion/seguimiento"
    enctype="multipart/form-data">
    <div class="ent-modal__body">
      <p class="ticket-edit-hint">
        Registra los avances y adjunta evidencia (PDF, Word, Excel, CSV, JPG o PNG · máx. 8&nbsp;MB).
      </p>
      <input type="hidden" name="ticket_id" value="<?= cump_ticket_detail_h((string)$ticketId) ?>">
      <input type="hidden" name="id_cooperativa" value="<?= cump_ticket_detail_h((string)$cooperativaId) ?>">
      <input type="hidden" name="redirect_to" value="<?= cump_ticket_detail_h($redirectTo) ?>">
      <div class="form-grid" data-followup-form>
        <div class="form-field form-field--full">
          <label for="followup-titulo">Título</label>
          <input
            id="followup-titulo"
            type="text"
            name="titulo"
            maxlength="150"
            required
            placeholder="Ej.: Ajustes solicitados por el prospecto">
        </div>
        <div class="form-field">
          <label for="followup-tipo">Tipo de gestión</label>
          <?php if ($esContrato): ?>
            <input type="hidden" name="tipo" value="Contrato">
            <input type="text" id="followup-tipo" value="Contrato" class="select" readonly disabled style="background:#f3f4f6;cursor:not-allowed;">
          <?php else: ?>
            <select id="followup-tipo" name="tipo" required class="select" data-followup-tipo>
              <option value="">Selecciona un tipo</option>
              <?php foreach ($seguimientoTipos as $tipo): ?>
                <option value="<?= cump_ticket_detail_h($tipo) ?>"><?= cump_ticket_detail_h($tipo) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>
        <div class="form-field">
          <label for="followup-estado">Estado de gestión</label>
          <select id="followup-estado" name="estado_gestion" required class="select" data-followup-estado>
            <?php if ($esContrato): ?>
              <option value="">Selecciona el estado</option>
              <option value="En negociación">En negociación</option>
              <option value="Cerrado">Cerrado</option>
              <option value="Cancelado">Cancelado</option>
            <?php else: ?>
              <option value="">Selecciona primero el tipo</option>
              <option value="En evaluación" data-gestion-tipo="Propuesta" hidden disabled>En evaluación</option>
              <option value="Aprobada" data-gestion-tipo="Propuesta" hidden disabled>Aprobada</option>
              <option value="Rechazada" data-gestion-tipo="Propuesta" hidden disabled>Rechazada</option>
              <option value="En negociación" data-gestion-tipo="Contrato" hidden disabled>En negociación</option>
              <option value="Cerrado" data-gestion-tipo="Contrato" hidden disabled>Cerrado</option>
              <option value="Cancelado" data-gestion-tipo="Contrato" hidden disabled>Cancelado</option>
            <?php endif; ?>
          </select>
        </div>
        <div class="form-field form-field--full" data-contrato-fields hidden>
          <div class="contrato-negociacion-grid">
            <div class="contrato-negociacion-row">
              <div class="form-field">
                <label for="followup-tipo-contrato">Tipo de contrato</label>
                <?php if ($bloquearContratoAnual): ?>
                  <input type="hidden" name="tipo_contrato" value="anual">
                  <select id="followup-tipo-contrato" class="select" disabled>
                    <option value="anual" selected>Anual</option>
                  </select>
                <?php else: ?>
                  <select id="followup-tipo-contrato" name="tipo_contrato" class="select">
                    <option value="">Selecciona el tipo</option>
                    <option value="mensual">Mensual</option>
                    <option value="trimestral">Trimestral</option>
                    <option value="semestral">Semestral</option>
                    <option value="anual">Anual</option>
                    <option value="indefinido">Indefinido</option>
                  </select>
                <?php endif; ?>
              </div>
              <div class="form-field">
                <label for="followup-fecha-suscripcion">Fecha de suscripción</label>
                <input type="date" id="followup-fecha-suscripcion" name="fecha_suscripcion" value="<?= cump_ticket_detail_h(get_server_date('Y-m-d')) ?>" class="select">
              </div>
            </div>
          </div>
        </div>
        <div class="form-field form-field--full" data-representante-fields hidden>
          <div class="representante-edicion-grid">
            <h4 class="servicios-wrap-titulo">Datos del Representante Legal</h4>
            <div class="form-grid">
              <div class="form-field">
                <label for="followup-rep-nombre">Nombre</label>
                <input type="text" id="followup-rep-nombre" name="representante_legal_nombre" value="<?= cump_ticket_detail_h($prospecto['representante_legal_nombre'] ?? '') ?>" maxlength="255" placeholder="Nombre del representante">
              </div>
              <div class="form-field">
                <label for="followup-rep-cedula">Cédula</label>
                <input type="text" id="followup-rep-cedula" name="representante_legal_cedula" value="<?= cump_ticket_detail_h($prospecto['representante_legal_cedula'] ?? '') ?>" maxlength="13" placeholder="Cédula">
              </div>
              <div class="form-field">
                <label for="followup-rep-correo">Correo</label>
                <input type="email" id="followup-rep-correo" name="representante_legal_correo" value="<?= cump_ticket_detail_h($prospecto['representante_legal_correo'] ?? '') ?>" maxlength="255" placeholder="Correo electrónico">
              </div>
              <div class="form-field">
                <label for="followup-rep-celular">Celular</label>
                <input type="text" id="followup-rep-celular" name="representante_legal_celular" value="<?= cump_ticket_detail_h($prospecto['representante_legal_celular'] ?? '') ?>" maxlength="10" placeholder="Celular">
              </div>
            </div>
          </div>
        </div>
        <div class="form-field">
          <label for="followup-fecha-inicio">Fecha de registro</label>
          <input
            id="followup-fecha-inicio"
            type="date"
            name="fecha_inicio"
            required
            value="<?= cump_ticket_detail_h(get_server_date('Y-m-d')) ?>">
        </div>
        <div class="form-field" data-followup-recordatorio hidden>
          <label for="followup-recordatorio-fecha">Fecha de recordatorio</label>
          <input
            id="followup-recordatorio-fecha"
            type="datetime-local"
            name="recordatorio_fecha"
            data-followup-recordatorio-fecha
            value="<?= cump_ticket_detail_h(get_server_datetime('Y-m-d\\TH:i')) ?>">
        </div>
        <div class="form-field form-field--full" data-followup-recordatorio hidden>
          <label for="followup-recordatorio-detalle">Detalle del recordatorio</label>
          <input
            id="followup-recordatorio-detalle"
            type="text"
            name="recordatorio_detalle"
            data-followup-recordatorio-detalle
            maxlength="255"
            placeholder="Ej.: Revisar avances de la gestión con el cliente">
        </div>
        <div class="form-field form-field--full">
          <label for="followup-observaciones">Observaciones</label>
          <textarea
            id="followup-observaciones"
            name="observaciones"
            rows="4"
            maxlength="1000"
            placeholder="Registra los detalles de la gestión (opcional)."></textarea>
        </div>
        <?php if (!empty($prospecto)): ?>
          <div class="form-field form-field--full" data-followup-servicios-wrap hidden>
            <div class="ticket-followup-services">
              <div class="ticket-followup-services__head">
                <h3>Gestión de servicios y propuesta</h3>
                <p>Disponible cuando el estado está en proceso.</p>
              </div>
              <div class="field-stack">
                <strong>Servicios ofertados</strong>
                <div class="chips" role="group" aria-label="Servicios ofertados" data-servicios-group data-followup-servicios>
                  <?php foreach ($servicios as $servicio): ?>
                    <?php
                      $sid = (int)($servicio['id'] ?? $servicio['id_servicio'] ?? 0);
                      $sname = (string)($servicio['nombre'] ?? $servicio['nombre_servicio'] ?? '');
                      $snameNorm = strtolower(trim($sname));
                      $checked = in_array($sid, $productosProspecto, true);
                      if ($sid < 1 || $sname === '') { continue; }
                      $dataAttr = '';
                      if ($snameNorm === 'matrix') {
                          $dataAttr = ' data-servicio="matrix"';
                      } elseif ($snameNorm === 'pj' || strpos($snameNorm, 'providencias') !== false) {
                          $dataAttr = ' data-servicio="pj"';
                      } elseif ($snameNorm === 'sic' || strpos($snameNorm, 'sistema de información') !== false) {
                          $dataAttr = ' data-servicio="sic"';
                      } elseif ($snameNorm === 'sispla') {
                          $dataAttr = ' data-servicio="sispla"';
                      } elseif ($snameNorm === 'core fin.' || strpos($snameNorm, 'core') !== false) {
                          $dataAttr = ' data-servicio="corefin"';
                      } elseif ($snameNorm === 'riesgos' || strpos($snameNorm, 'riesgo') !== false) {
                          $dataAttr = ' data-servicio="riesgos"';
                      } elseif ($snameNorm === 'protec. datos' || strpos($snameNorm, 'protec datos') !== false || strpos($snameNorm, 'protec. datos') !== false || $snameNorm === 'protecdatos' || strpos($snameNorm, 'proteccion de datos') !== false || strpos($snameNorm, 'protección de datos') !== false) {
                          $dataAttr = ' data-servicio="protecdatos"';
                      }
                    ?>
                    <label class="chip<?= $checked ? ' is-checked' : '' ?>"<?= $dataAttr ?>>
                      <input type="checkbox" name="productos_ofertados[]" value="<?= $sid ?>" <?= $checked ? 'checked' : '' ?>>
                      <span><?= cump_ticket_detail_h($sname) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <div class="servicios-wraps-container">
                  <div class="sic-licencias-wrap servicio-block servicio-block--sic" data-sic-licencias hidden>
                    <h4 class="servicios-wrap-titulo">Sistema SIC</h4>
                    <div class="servicios-options-grid-sic">
                      <div class="sic-campo-row">
                        <label>
                          Licencias gratuitas
                          <input type="number" name="sic_licencias_gratuitas" id="sic_licencias_gratuitas" min="0" max="9999" placeholder="Cantidad" value="<?= cump_ticket_detail_h($sicLicenciasGratis) ?>">
                        </label>
                      </div>
                      <div class="sic-campo-row">
                        <label>
                          Licencias individuales
                          <input type="number" name="sic_licencias_pago" id="sic_licencias_pago" min="0" max="9999" placeholder="Cantidad" value="<?= cump_ticket_detail_h($sicLicenciasPago) ?>">
                        </label>
                        <label data-sic-precio>
                          Precio unitario
                          <input type="number" name="sic_licencias_pago_precio" id="sic_licencias_pago_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($sicLicenciasPagoPrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                      <div class="sic-campo-row">
                        <label>
                          Licencias totales
                          <input type="number" name="sic_licencias_totales" id="sic_licencias_totales" min="0" readonly placeholder="Calculado">
                        </label>
                        <label>
                          Subtotal SIC
                          <input type="number" name="sic_licencias_totales_precio" id="sic_licencias_totales_precio" min="0" step="0.01" readonly placeholder="Calculado" data-subtotal-sic>
                        </label>
                      </div>
                      <div class="sic-campo-row">
                        <label>
                          Listas para el Core
                          <select name="sic_licencias_core" id="sic_licencias_core" class="select">
                            <option value="">-- Seleccione --</option>
                            <option value="si" <?= $sicLicenciasCore === 'si' ? 'selected' : '' ?>>Sí</option>
                            <option value="no" <?= $sicLicenciasCore === 'no' ? 'selected' : '' ?>>No</option>
                          </select>
                        </label>
                        <label data-sic-precio>
                          Precio Core
                          <input type="number" name="sic_core_precio" id="sic_core_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($sicCorePrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                    </div>
                  </div>
                  <div class="servicios-right-grid">
                    <div class="servicio-precio-wrap servicio-block servicio-block--matrix" data-matrix-opciones hidden>
                      <h4 class="servicios-wrap-titulo">Sistema Matrix</h4>
                      <div class="servicio-precio-row">
                        <label>
                          Precio del servicio
                          <input type="number" name="matrix_precio" id="matrix_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($matrixPrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                    </div>
                    <div class="servicio-precio-wrap servicio-block servicio-block--protecdatos" data-protecdatos-opciones hidden>
                      <h4 class="servicios-wrap-titulo">Servicios delegados</h4>
                      <div class="servicio-precio-row">
                        <label>
                          Precio del servicio
                          <input type="number" name="protecdatos_precio" id="protecdatos_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($protecdatosPrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                    </div>
                    <div class="servicio-precio-wrap servicio-block servicio-block--corefin" data-corefin-opciones hidden>
                      <h4 class="servicios-wrap-titulo">Core Financiero</h4>
                      <div class="servicio-precio-row">
                        <label>
                          Precio del servicio
                          <input type="number" name="corefin_precio" id="corefin_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($corefinPrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                    </div>
                    <div class="sispla-opciones-wrap servicio-block servicio-block--sispla" data-sispla-opciones hidden>
                      <h4 class="servicios-wrap-titulo">Sistema SISPLA</h4>
                      <div class="sispla-campo-row">
                        <label>
                          PLA automático
                          <select name="sispla_listas_automaticas" id="sispla_listas_automaticas" class="select">
                            <option value="">-- Seleccione --</option>
                            <option value="si" <?= $sisplaListas === 'si' ? 'selected' : '' ?>>Sí</option>
                            <option value="no" <?= $sisplaListas === 'no' ? 'selected' : '' ?>>No</option>
                          </select>
                        </label>
                        <label data-sispla-precio>
                          Precio SISPLA
                          <input type="number" name="sispla_precio" id="sispla_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($sisplaPrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                    </div>
                    <div class="servicio-precio-wrap servicio-block servicio-block--riesgos" data-riesgos-opciones hidden>
                      <h4 class="servicios-wrap-titulo">Riesgos</h4>
                      <div class="servicio-precio-row">
                        <label>
                          Precio del servicio
                          <input type="number" name="riesgos_precio" id="riesgos_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($riesgosPrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                    </div>
                    <div class="servicio-precio-wrap servicio-block servicio-block--pj" data-pj-opciones hidden>
                      <h4 class="servicios-wrap-titulo">Sistema PJ</h4>
                      <div class="servicio-precio-row">
                        <label>
                          Precio del servicio
                          <input type="number" name="pj_precio" id="pj_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($pjPrecio) ?>" data-precio-servicio>
                        </label>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="propuesta-base-container" data-propuesta-base>
                  <input type="hidden" name="valor_propuesta" id="valor_propuesta" min="0" step="0.01" value="<?= cump_ticket_detail_h($valorPropuesta) ?>" data-valor-propuesta>
                  <input type="hidden" name="descuento_porcentaje" id="descuento_porcentaje" value="<?= cump_ticket_detail_h($descuentoPorcentaje) ?>" data-descuento-propuesta>
                  <input type="hidden" name="propuesta_periodo" id="propuesta_periodo" value="<?= cump_ticket_detail_h($propuestaPeriodo) ?>" data-propuesta-periodo>
                  <div class="propuesta-base-panel">
                    <h4 class="servicios-wrap-titulo">Cálculo del cierre</h4>
                    <div class="propuesta-periodos-grid">
                      <div class="propuesta-periodo-card" data-propuesta-periodo-card="mensual">
                        <h5 class="propuesta-periodo-title">Mensual</h5>
                        <div class="propuesta-periodo-row">
                          <label>
                            Valor de la propuesta
                            <input type="number" id="propuesta_mensual_valor" min="0" step="0.01" readonly placeholder="$0.00" value="<?= cump_ticket_detail_h($valorMensual) ?>">
                          </label>
                          <label>
                            Porcentaje de descuento
                            <input type="number" id="propuesta_mensual_descuento" min="0" max="99" step="0.01" placeholder="Ej.: 15" value="<?= cump_ticket_detail_h($descuentoMensual) ?>">
                          </label>
                          <label>
                            Valor de cierre
                            <input type="number" id="propuesta_mensual_cierre" min="0" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($cierreMensualValue) ?>">
                          </label>
                        </div>
                      </div>
                      <div class="propuesta-periodo-card" data-propuesta-periodo-card="anual">
                        <h5 class="propuesta-periodo-title">Anual</h5>
                        <div class="propuesta-periodo-row">
                          <label>
                            Valor de la propuesta
                            <input type="number" id="propuesta_anual_valor" min="0" step="0.01" readonly placeholder="$0.00" value="<?= cump_ticket_detail_h($valorAnual) ?>">
                          </label>
                          <label>
                            Porcentaje de descuento
                            <input type="number" id="propuesta_anual_descuento" min="0" max="99" step="0.01" placeholder="Ej.: 15" value="<?= cump_ticket_detail_h($descuentoAnual) ?>">
                          </label>
                          <label>
                            Valor de cierre
                            <input type="number" id="propuesta_anual_cierre" min="0" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($cierreAnualValue) ?>">
                          </label>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="propuesta-totales-container" data-propuesta-totales>
                  <h4 class="servicios-wrap-titulo">Resumen de la Propuesta</h4>
                  <div class="propuesta-totales-row">
                    <label>
                      Precio de cierre
                      <input type="number" name="precio_venta" id="precio_venta" min="0" step="0.01" placeholder="$0.00" value="<?= cump_ticket_detail_h($precioVenta) ?>" data-precio-venta>
                    </label>
                    <label>
                      IVA (%)
                      <input type="number" name="iva_porcentaje" id="iva_porcentaje" min="0" max="99" step="0.01" value="<?= cump_ticket_detail_h($ivaPorcentaje) ?>" data-iva-porcentaje>
                    </label>
                    <label>
                      IVA calculado
                      <input type="number" name="iva_valor" id="iva_valor" min="0" step="0.01" readonly placeholder="$0.00" value="<?= cump_ticket_detail_h($ivaValor) ?>">
                    </label>
                    <label>
                      <strong>Total</strong>
                      <input type="number" name="total_propuesta" id="total_propuesta" min="0" step="0.01" readonly placeholder="$0.00" value="<?= cump_ticket_detail_h($totalPropuesta) ?>" class="input-total">
                    </label>
                  </div>
                </div>
                <div class="observaciones-propuesta-container">
                  <label>
                    Observaciones de la propuesta
                    <textarea name="observaciones_propuesta" rows="3" maxlength="240" placeholder="Notas para la propuesta"><?= cump_ticket_detail_h($observacionesPropuesta) ?></textarea>
                  </label>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
      <div class="form-field form-field--full" data-adjuntos-contrato-wrap>
        <div class="adjuntos-contrato-card">
          <div class="adjuntos-contrato-card__head">
            <h3>Documentos del contrato</h3>
          </div>
          <div class="adjuntos-contrato-card__divider"></div>
          <div class="adjuntos-contrato-card__body">
            <div class="adjuntos-contrato-card__left">
              <input
                type="file"
                id="followup-adjuntos-contrato-picker"
                name="adjuntos_contrato[]"
                multiple
                accept=".pdf,.doc,.docx"
                style="display:none;">
              <button type="button" class="btn btn-outline btn--sm adjuntos-contrato-card__btn" data-adjuntos-agregar>
                <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
                Agregar archivo
              </button>
              <small class="adjuntos-contrato-card__hint">Solo PDF o Word (.doc, .docx). Máx. 20 MB.</small>
            </div>
            <div class="adjuntos-contrato-card__right">
              <div data-adjuntos-lista></div>
              <?php if (!empty($archivosContrato)): ?>
                <div class="adjuntos-contrato-descargas">
                  <h4>Anexos guardados</h4>
                  <div class="adjuntos-contrato-descargas__list">
                    <?php foreach ($archivosContrato as $archivo): ?>
                      <?php
                        $archivoId = isset($archivo['id_archivo']) ? (int)$archivo['id_archivo'] : 0;
                        if ($archivoId < 1) {
                            continue;
                        }
                        $nombreArchivo = (string)($archivo['nombre_original'] ?? 'Anexo');
                        $ext = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
                        $icono = $ext === 'pdf' ? 'picture_as_pdf' : 'description';
                      ?>
                      <a class="adjuntos-contrato-link" href="/comercial/gestion/adjuntos/<?= $archivoId ?>/descargar">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= cump_ticket_detail_h($icono) ?></span>
                        <span class="adjuntos-contrato-link__name"><?= cump_ticket_detail_h($nombreArchivo) ?></span>
                      </a>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="ent-modal__footer">
      <button type="button" class="btn btn-outline" data-action="followup-close">Cancelar</button>
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar seguimiento
      </button>
    </div>
  </form>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var picker = document.getElementById('followup-adjuntos-contrato-picker');
  var btnAgregar = document.querySelector('[data-adjuntos-agregar]');
  var lista = document.querySelector('[data-adjuntos-lista]');
  if (!picker || !btnAgregar || !lista) { return; }
  var archivos = [];
  function formatSize(bytes) {
    if (bytes < 1024) { return bytes + ' B'; }
    if (bytes < 1048576) { return (bytes / 1024).toFixed(1) + ' KB'; }
    return (bytes / 1048576).toFixed(1) + ' MB';
  }
  function renderLista() {
    lista.innerHTML = '';
    archivos.forEach(function(file, idx) {
      var item = document.createElement('div');
      item.className = 'adjuntos-contrato-item';
      var ext = file.name.split('.').pop().toLowerCase();
      var icono = ext === 'pdf' ? 'picture_as_pdf' : 'description';
      var iconColor = ext === 'pdf' ? '#dc2626' : '#1e40af';
      item.innerHTML =
        '<span class="material-symbols-outlined adjuntos-contrato-item__icon" style="color:' + iconColor + ';" aria-hidden="true">' + icono + '</span>' +
        '<span class="adjuntos-contrato-item__info">' +
          '<span class="adjuntos-contrato-item__nombre" title="' + file.name.replace(/"/g, '&quot;') + '">' + file.name.replace(/</g, '&lt;') + '</span>' +
          '<span class="adjuntos-contrato-item__size">' + formatSize(file.size) + '</span>' +
        '</span>' +
        '<button type="button" class="adjuntos-contrato-item__remove" data-quitar="' + idx + '" title="Quitar">' +
          '<span class="material-symbols-outlined" aria-hidden="true">delete</span>' +
          'Quitar' +
        '</button>';
      lista.appendChild(item);
    });
  }
  btnAgregar.addEventListener('click', function() {
    picker.click();
  });
  var extensionesPermitidas = ['pdf', 'doc', 'docx'];
  picker.addEventListener('change', function() {
    if (!picker.files || !picker.files.length) { return; }
    for (var i = 0; i < picker.files.length; i++) {
      var file = picker.files[i];
      var ext = file.name.split('.').pop().toLowerCase();
      if (extensionesPermitidas.indexOf(ext) === -1) {
        alert('Solo se permiten archivos PDF o Word (.doc, .docx). Archivo rechazado: ' + file.name);
        continue;
      }
      archivos.push(file);
    }
    picker.value = '';
    renderLista();
  });
  lista.addEventListener('click', function(e) {
    var btn = e.target.closest('[data-quitar]');
    if (!btn) { return; }
    var idx = parseInt(btn.getAttribute('data-quitar'), 10);
    if (isFinite(idx) && idx >= 0 && idx < archivos.length) {
      archivos.splice(idx, 1);
      renderLista();
    }
  });
  var form = picker.closest('form');
  if (form) {
    form.addEventListener('submit', function(e) {
      if (!archivos.length) { return; }
      e.preventDefault();
      var fd = new FormData(form);
      archivos.forEach(function(file) {
        fd.append('adjuntos_contrato[]', file, file.name);
      });
      var redirectInput = form.querySelector('input[name="redirect_to"]');
      var destino = redirectInput ? redirectInput.value : (window.location.pathname + window.location.search);
      fetch(form.getAttribute('action'), { method: 'POST', body: fd, redirect: 'manual' })
        .then(function() {
          window.location.href = destino;
        })
        .catch(function() {
          archivos = [];
          form.submit();
        });
    });
  }
});
</script>
<script src="/js/comercial-tickets.js" defer></script>