<?php
if (!function_exists('contab_h')) {
    function contab_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$errors    = is_array($errors ?? null) ? $errors : [];
$old       = is_array($old ?? null) ? $old : [];
$item      = is_array($item ?? null) ? $item : [];
$entidades = is_array($entidades ?? null) ? $entidades : [];
$servicios = is_array($servicios ?? null) ? $servicios : [];
$redes     = is_array($redes ?? null) ? $redes : [];
$estados   = is_array($estados ?? null) ? $estados : [];
$periodos  = is_array($periodos ?? null) ? $periodos : [];
$tiposContrato = is_array($tiposContrato ?? null) ? $tiposContrato : $periodos;
$archivosContrato = is_array($archivosContrato ?? null) ? $archivosContrato : [];
$value = static function (string $key, $default = null) use ($old, $item) {
    if (array_key_exists($key, $old)) {
        return $old[$key];
    }
    if (array_key_exists($key, $item)) {
        return $item[$key];
    }
    return $default;
};
function contab_field(string $name, array $errors): string
{
    return isset($errors[$name]) ? ' is-invalid' : '';
}
$servSel = $value('servicios_ids', $value('servicios', []));
if (!is_array($servSel)) {
  $servSel = [];
}
$servSel = array_map('intval', $servSel);
$ivaDefault = $value('iva_porcentaje', 15);
if (!is_numeric($ivaDefault)) {
  $ivaDefault = 15;
}
$ivaDefault = (float)$ivaDefault;
$activoRaw = $value('activo', true);
$activoActual = !in_array(strtolower((string)$activoRaw), ['0', 'false', 'off', ''], true);
$sicServiceId = 0;
$matrixServiceId = 0;
foreach ($servicios as $servicio) {
    $nombreServicio = isset($servicio['nombre']) ? (string)$servicio['nombre'] : '';
    $servicioId = (int)($servicio['id'] ?? 0);
    if ($servicioId <= 0) {
        continue;
    }
    if ($nombreServicio !== '' && strcasecmp($nombreServicio, 'SIC') === 0) {
        $sicServiceId = $servicioId;
    }
    if ($nombreServicio !== '' && strcasecmp($nombreServicio, 'Matrix') === 0) {
        $matrixServiceId = $servicioId;
    }
}
$licenciaServiceIds = array_values(array_filter([$sicServiceId, $matrixServiceId], static function ($id) {
    return $id > 0;
}));
$licenciasActivas = false;
foreach ($licenciaServiceIds as $licenciaId) {
    if (in_array($licenciaId, $servSel, true)) {
        $licenciasActivas = true;
        break;
    }
}
$licenciasIncluidas = (int)$value('licencias_sic_gratis', 0);
$licenciasAdicionales = (int)$value('licencias_sic_matrix', 0);
if ($licenciasIncluidas === 0 && $licenciasAdicionales === 0) {
    $totalLicenciasPrevias = (int)$value('numero_licencias', 0);
    if ($licenciasActivas && $totalLicenciasPrevias > 0) {
        $licenciasIncluidas = $totalLicenciasPrevias;
    }
}
$licenciasTotales = max(0, $licenciasIncluidas + $licenciasAdicionales);
$licenciasVisibles = $licenciasActivas || $licenciasTotales > 0;
$licenciasIncluidasValue = $licenciasVisibles ? (string)$licenciasIncluidas : '';
$licenciasAdicionalesValue = $licenciasVisibles ? (string)$licenciasAdicionales : '';
$licenciasTotalesValue = $licenciasVisibles ? (string)$licenciasTotales : '';
$valorIndividualValue = $licenciasVisibles ? (string)$value('valor_individual', '') : '';
$valorGrupalValue = $licenciasVisibles ? (string)$value('valor_grupal', '') : '';
$caducidadIndefinida = (bool)$value('caducidad_indefinida', strcasecmp((string)$value('tipo_contrato', ''), 'Indefinido') === 0);
$fechaCaducidadValue = $caducidadIndefinida ? '' : (string)$value('fecha_caducidad', '');
?>
<div
  class="form-grid form-grid--three"
  data-services-meta
  data-service-sic="<?= $sicServiceId ?>"
  data-service-matrix="<?= $matrixServiceId ?>"
  data-licenses-active="<?= $licenciasVisibles ? '1' : '0' ?>"
>
  <div class="form-field">
    <label for="contrato-entidad">Entidad *</label>
    <select id="contrato-entidad" name="id_cooperativa" required aria-describedby="hint-contrato-entidad" class="select<?= contab_field('id_cooperativa', $errors) ?>">
      <option value="">Seleccione</option>
      <?php foreach ($entidades as $entidad): ?>
        <?php $id = (int)($entidad['id'] ?? 0); ?>
        <option value="<?= $id ?>" <?= ((int)$value('id_cooperativa', 0) === $id) ? 'selected' : '' ?>>
          <?= contab_h($entidad['nombre'] ?? '') ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span id="hint-contrato-entidad" class="form-hint">Elige la entidad responsable del contrato.</span>
    <?php if (isset($errors['id_cooperativa'])): ?><small class="text-error"><?= contab_h($errors['id_cooperativa']) ?></small><?php endif; ?>
  </div>
  <div class="form-field form-field--full">
    <span class="form-label" id="contrato-servicios-label">Servicios *</span>
    <div class="chips" role="group" aria-labelledby="contrato-servicios-label">
      <?php foreach ($servicios as $servicio): ?>
        <?php
          $sid = (int)($servicio['id'] ?? 0);
          $sname = (string)($servicio['nombre'] ?? '');
          $checked = in_array($sid, $servSel, true);
          $requiresLicenses = in_array($sid, $licenciaServiceIds, true);
          $serviceTypeAttr = '';
          if ($sid === $sicServiceId) {
              $serviceTypeAttr = 'sic';
          } elseif ($sid === $matrixServiceId) {
              $serviceTypeAttr = 'matrix';
          }
        ?>
        <label class="chip<?= $checked ? ' is-checked' : '' ?>">
          <input
            type="checkbox"
            name="servicios[]"
            value="<?= $sid ?>"
            data-service-id="<?= $sid ?>"
            data-service-name="<?= contab_h($sname) ?>"
            <?= $serviceTypeAttr !== '' ? 'data-service-type="' . $serviceTypeAttr . '"' : '' ?>
            <?= $requiresLicenses ? 'data-service-licencias="1"' : '' ?>
            <?= $checked ? 'checked' : '' ?>
          >
          <span><?= contab_h($sname) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <span id="hint-contrato-servicio" class="form-hint">Selecciona uno o varios servicios vinculados al contrato.</span>
    <?php if (isset($errors['id_servicio'])): ?><small class="text-error"><?= contab_h($errors['id_servicio']) ?></small><?php endif; ?>
  </div>
  <div class="form-field" data-red-field>
    <div class="form-field__label">
      <label for="contrato-red">Red</label>
      <button type="button" class="btn btn-sm btn-icon" data-red-trigger aria-label="Registrar nueva red">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        <span class="sr-only">Registrar nueva red</span>
      </button>
    </div>
    <select id="contrato-red" name="codigo_red" aria-describedby="hint-contrato-red" class="select" data-red-select>
      <option value="">Sin especificar</option>
      <?php foreach ($redes as $red): ?>
        <?php $codigo = (string)($red['codigo'] ?? ''); ?>
        <option value="<?= contab_h($codigo) ?>" <?= ($value('codigo_red', '') === $codigo) ? 'selected' : '' ?>>
          <?= contab_h($red['nombre'] ?? $codigo) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span id="hint-contrato-red" class="form-hint">Si aplica, selecciona la red para segmentar la facturación.</span>
  </div>
  <div class="form-field">
    <label for="contrato-periodo">Periodo *</label>
    <select id="contrato-periodo" name="periodo" required aria-describedby="hint-contrato-periodo" class="select<?= contab_field('periodo_facturacion', $errors) ?>">
      <option value="">Seleccione</option>
      <?php foreach ($periodos as $periodo): ?>
        <option value="<?= contab_h($periodo) ?>" <?= (strcasecmp($value('periodo_facturacion', ''), $periodo) === 0) ? 'selected' : '' ?>>
          <?= contab_h($periodo) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span id="hint-contrato-periodo" class="form-hint">Define la frecuencia de facturación (mensual, anual, etc.).</span>
    <?php if (isset($errors['periodo_facturacion'])): ?><small class="text-error"><?= contab_h($errors['periodo_facturacion']) ?></small><?php endif; ?>
  </div>
  <div class="form-field">
    <label for="contrato-tipo">Tipo de contrato *</label>
    <select id="contrato-tipo" name="tipo_contrato" required aria-describedby="hint-contrato-tipo" class="select<?= contab_field('tipo_contrato', $errors) ?>">
      <option value="">Seleccione</option>
      <?php foreach ($tiposContrato as $tipo): ?>
        <option value="<?= contab_h($tipo) ?>" <?= (strcasecmp($value('tipo_contrato', ''), $tipo) === 0) ? 'selected' : '' ?>>
          <?= contab_h($tipo) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span id="hint-contrato-tipo" class="form-hint">Especifica el esquema contractual (mensual, trimestral, anual o indefinido).</span>
    <?php if (isset($errors['tipo_contrato'])): ?><small class="text-error"><?= contab_h($errors['tipo_contrato']) ?></small><?php endif; ?>
  </div>
  <div class="form-field">
    <label for="contrato-estado">Estado</label>
    <select id="contrato-estado" name="estado" aria-describedby="hint-contrato-estado" class="select">
      <?php foreach ($estados as $estado): ?>
        <option value="<?= contab_h($estado) ?>" <?= (strcasecmp($value('estado_pago', ''), $estado) === 0) ? 'selected' : '' ?>>
          <?= contab_h(ucfirst(strtolower($estado))) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span id="hint-contrato-estado" class="form-hint">Indica el estado de facturación del contrato.</span>
  </div>
  <div class="form-field">
    <label for="contrato-fecha">Fecha de suscripción *</label>
    <input id="contrato-fecha" type="date" name="fecha_contratacion" required aria-describedby="hint-contrato-fecha" value="<?= contab_h($value('fecha_contratacion', '')) ?>" class="<?= contab_field('fecha_contratacion', $errors) ?>">
    <span id="hint-contrato-fecha" class="form-hint">Fecha en la que inicia la relación contractual.</span>
    <?php if (isset($errors['fecha_contratacion'])): ?><small class="text-error"><?= contab_h($errors['fecha_contratacion']) ?></small><?php endif; ?>
  </div>
  <div class="form-field" data-caducidad-container data-caducidad-state="<?= $caducidadIndefinida ? 'indefinido' : 'fecha' ?>">
    <label for="contrato-caducidad">Fecha de caducidad</label>
    <div class="input-inline" data-caducidad-input-wrapper <?= $caducidadIndefinida ? 'hidden' : '' ?> aria-hidden="<?= $caducidadIndefinida ? 'true' : 'false' ?>">
      <input
        id="contrato-caducidad"
        type="date"
        name="fecha_caducidad"
        aria-describedby="hint-contrato-caducidad"
        value="<?= contab_h($fechaCaducidadValue) ?>"
        <?= $caducidadIndefinida ? 'disabled' : '' ?>
        class="<?= contab_field('fecha_caducidad', $errors) ?>"
        data-contract-expiration
      >
    </div>
    <span class="badge badge--muted badge--indefinido<?= $caducidadIndefinida ? ' badge--indefinido--activo' : '' ?>" data-caducidad-label <?= $caducidadIndefinida ? '' : 'hidden' ?> aria-hidden="<?= $caducidadIndefinida ? 'false' : 'true' ?>">Indefinido</span>
    <span id="hint-contrato-caducidad" class="form-hint" data-caducidad-hint>
      <?= $caducidadIndefinida ? 'El contrato se mantiene vigente sin fecha límite.' : 'Registra cuándo finaliza la vigencia pactada.' ?>
    </span>
    <?php if (isset($errors['fecha_caducidad'])): ?><small class="text-error"><?= contab_h($errors['fecha_caducidad']) ?></small><?php endif; ?>
  </div>
  <div class="form-field">
    <label for="contrato-terminacion">Detalle de terminación</label>
    <input id="contrato-terminacion" type="text" name="terminacion_contrato" maxlength="255" placeholder="Ej.: Renovación automática, cancelado por cliente..." value="<?= contab_h((string)$value('terminacion_contrato', '')) ?>">
    <span class="form-hint">Describe cómo se dará por terminado el contrato (opcional).</span>
  </div>
  <div class="form-field">
    <label for="contrato-finalizacion">Fecha de terminación</label>
    <input id="contrato-finalizacion" type="date" name="fecha_finalizacion" aria-describedby="hint-contrato-finalizacion" value="<?= contab_h($value('fecha_finalizacion', '')) ?>" class="<?= contab_field('fecha_finalizacion', $errors) ?>">
    <span id="hint-contrato-finalizacion" class="form-hint">Úsala cuando exista una fecha pactada de terminación del contrato.</span>
    <?php if (isset($errors['fecha_finalizacion'])): ?><small class="text-error"><?= contab_h($errors['fecha_finalizacion']) ?></small><?php endif; ?>
  </div>
  <div class="form-field">
    <label for="contrato-desvinculacion">Fecha de desvinculación</label>
    <input id="contrato-desvinculacion" type="date" name="fecha_desvinculacion" aria-describedby="hint-contrato-desvinculacion" value="<?= contab_h($value('fecha_desvinculacion', '')) ?>">
    <span id="hint-contrato-desvinculacion" class="form-hint">Solo úsala si el servicio ya fue dado de baja.</span>
  </div>
  <div class="form-field" data-licenses-only <?= $licenciasVisibles ? '' : 'hidden' ?> aria-hidden="<?= $licenciasVisibles ? 'false' : 'true' ?>">
    <label for="contrato-licencias-gratis">Licencias incluidas (sin costo)</label>
    <input
      id="contrato-licencias-gratis"
      type="number"
      name="sic_licencias_gratis"
      min="0"
      value="<?= contab_h($licenciasIncluidasValue) ?>"
      data-sic-licencias-gratis
      <?= $licenciasVisibles ? '' : 'disabled' ?>
    >
    <span class="form-hint">Cantidad incluida en el contrato sin costo adicional.</span>
  </div>
  <div class="form-field" data-licenses-only <?= $licenciasVisibles ? '' : 'hidden' ?> aria-hidden="<?= $licenciasVisibles ? 'false' : 'true' ?>">
    <label for="contrato-licencias-extra">Licencias adicionales (facturadas)</label>
    <input
      id="contrato-licencias-extra"
      type="number"
      name="sic_licencias_adicionales"
      min="0"
      value="<?= contab_h($licenciasAdicionalesValue) ?>"
      data-sic-licencias-extra
      <?= $licenciasVisibles ? '' : 'disabled' ?>
    >
    <span class="form-hint">Define las licencias que generan cobro adicional.</span>
  </div>
  <div class="form-field" data-licenses-only <?= $licenciasVisibles ? '' : 'hidden' ?> aria-hidden="<?= $licenciasVisibles ? 'false' : 'true' ?>">
    <label for="contrato-licencias-total">Total de licencias</label>
    <input
      id="contrato-licencias-total"
      type="number"
      readonly
      value="<?= contab_h($licenciasTotalesValue) ?>"
      class="input-readonly"
      data-sic-licencias-total
      <?= $licenciasVisibles ? '' : 'disabled' ?>
      tabindex="-1"
    >
    <span class="form-hint">Se calcula a partir de las licencias incluidas y las adicionales.</span>
  </div>
  <div class="form-field">
    <label for="contrato-ultimo-pago">Fecha último pago</label>
    <input id="contrato-ultimo-pago" type="date" name="fecha_ultimo_pago" aria-describedby="hint-contrato-ultimo-pago" value="<?= contab_h($value('fecha_ultimo_pago', '')) ?>">
    <span id="hint-contrato-ultimo-pago" class="form-hint">Mantén trazabilidad del último pago recibido.</span>
  </div>
  <div class="form-field">
    <label for="contrato-valor-base">Valor base *</label>
    <input id="contrato-valor-base" type="number" step="0.01" name="valor_base" required placeholder="Ej.: 1500.00" aria-describedby="hint-contrato-valor-base" value="<?= contab_h((string)$value('valor_base', $value('valor_contratado', ''))) ?>" class="<?= contab_field('valor_base', $errors) ?>" data-contract-base>
    <span id="hint-contrato-valor-base" class="form-hint">Monto sin impuestos que servirá para calcular el IVA.</span>
    <?php if (isset($errors['valor_base'])): ?><small class="text-error"><?= contab_h($errors['valor_base']) ?></small><?php endif; ?>
  </div>
  <div class="form-field">
    <label for="contrato-iva-rate">IVA (%)</label>
    <input id="contrato-iva-rate" type="number" step="0.01" name="iva_porcentaje" min="0" max="99" value="<?= contab_h(number_format($ivaDefault, 2, '.', '')) ?>" data-contract-iva-rate>
    <span class="form-hint">Porcentaje aplicado al monto base (por defecto 15%).</span>
  </div>
  <div class="form-field" data-licenses-only <?= $licenciasVisibles ? '' : 'hidden' ?> aria-hidden="<?= $licenciasVisibles ? 'false' : 'true' ?>">
    <label for="contrato-valor-individual">Valor individual</label>
    <input
      id="contrato-valor-individual"
      type="number"
      step="0.01"
      name="valor_individual"
      placeholder="Ej.: 45.00"
      value="<?= contab_h($valorIndividualValue) ?>"
      data-sic-valor-individual
      <?= $licenciasVisibles ? '' : 'disabled' ?>
    >
    <span class="form-hint">Costo por cada usuario o licencia, si aplica.</span>
  </div>
  <div class="form-field" data-licenses-only <?= $licenciasVisibles ? '' : 'hidden' ?> aria-hidden="<?= $licenciasVisibles ? 'false' : 'true' ?>">
    <label for="contrato-valor-grupal">Valor grupal</label>
    <input
      id="contrato-valor-grupal"
      type="number"
      step="0.01"
      name="valor_grupal"
      placeholder="Ej.: 320.00"
      value="<?= contab_h($valorGrupalValue) ?>"
      data-sic-valor-grupal
      <?= $licenciasVisibles ? '' : 'disabled' ?>
    >
    <span class="form-hint">Utiliza este campo si existe un paquete o valor corporativo.</span>
  </div>
  <div class="form-field">
    <label for="contrato-valor-iva">IVA calculado</label>
    <input id="contrato-valor-iva" type="number" step="0.01" name="valor_iva" placeholder="Calculado automáticamente" value="<?= contab_h((string)$value('valor_iva', '')) ?>" data-contract-iva>
    <span class="form-hint">Se calcula con base en el porcentaje indicado, pero puedes ajustarlo manualmente.</span>
  </div>
  <div class="form-field">
    <label for="contrato-valor-total">Total</label>
    <input id="contrato-valor-total" type="number" step="0.01" name="valor_total" placeholder="Base + IVA" value="<?= contab_h((string)$value('valor_total', '')) ?>" data-contract-total>
    <span class="form-hint">Suma final que se facturará al cliente (IVA incluido).</span>
  </div>
  <div class="form-field">
    <label for="contrato-observaciones">Observaciones</label>
    <textarea id="contrato-observaciones" name="observaciones" rows="3" placeholder="Notas adicionales, acuerdos especiales, renovaciones automáticas..."><?= contab_h($value('observaciones', '')) ?></textarea>
    <span class="form-hint">Resalta información clave que deba revisar el equipo contable.</span>
  </div>
  <div class="form-field">
    <label for="contrato-documento">Comprobante (PDF o imagen)</label>
    <input id="contrato-documento" type="file" name="documento" accept="application/pdf,image/*">
    <span class="form-hint">Adjunta el contrato firmado, factura u otro soporte.</span>
    <?php if (isset($errors['documento'])): ?><small class="text-error"><?= contab_h($errors['documento']) ?></small><?php endif; ?>
    <?php if (!empty($value('documento_contable'))): ?>
      <p class="form-hint">Actual: <a href="/storage/<?= contab_h($value('documento_contable')) ?>" target="_blank" rel="noopener">Ver comprobante</a></p>
    <?php endif; ?>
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
            id="contrato-adjuntos-picker"
            name="anexos[]"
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
              <h4>Documentos guardados</h4>
              <div class="adjuntos-contrato-descargas__list">
                <?php foreach ($archivosContrato as $archivo): ?>
                  <?php
                    $archivoId = isset($archivo['id_archivo']) ? (int)$archivo['id_archivo'] : 0;
                    if ($archivoId < 1) {
                        continue;
                    }
                    $nombreArchivo = (string)($archivo['nombre_original'] ?? 'Documento');
                    $ext = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
                    $icono = $ext === 'pdf' ? 'picture_as_pdf' : 'description';
                  ?>
                  <a class="adjuntos-contrato-link" href="/contabilidad/contratos/adjuntos/<?= contab_h((string)$archivoId) ?>/descargar">
                    <span class="material-symbols-outlined" aria-hidden="true"><?= contab_h($icono) ?></span>
                    <span class="adjuntos-contrato-link__name"><?= contab_h($nombreArchivo) ?></span>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="form-field form-field--full contract-status">
    <span class="form-label">Estado del contrato</span>
    <label class="switch-toggle<?= $activoActual ? ' is-active' : '' ?>">
      <input type="checkbox" name="activo" value="1" <?= $activoActual ? 'checked' : '' ?> data-contract-active>
      <span class="switch-track" aria-hidden="true">
        <span class="switch-label switch-label--on">Activo</span>
        <span class="switch-handle"></span>
        <span class="switch-label switch-label--off">Inactivo</span>
      </span>
    </label>
    <span class="form-hint">Desactiva el contrato cuando se encuentre suspendido o finalizado.</span>
  </div>
</div>
<div class="modal-overlay" data-red-overlay hidden>
  <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="red-modal-title" data-red-modal>
    <header class="modal-header">
      <h2 id="red-modal-title">Registrar nueva red</h2>
      <button type="button" class="btn btn-sm" data-red-close>
        <span class="material-symbols-outlined" aria-hidden="true">close</span>
      </button>
    </header>
    <form class="modal-body red-modal-form" data-red-form>
      <div class="form-field">
        <label for="red-codigo">Código *</label>
        <input id="red-codigo" type="text" name="codigo" maxlength="20" required autocomplete="off" placeholder="Ej.: UPROCACH" data-red-code>
        <span class="form-hint">Usa el acrónimo oficial en mayúsculas (máximo 20 caracteres).</span>
      </div>
      <div class="form-field">
        <label for="red-nombre">Nombre *</label>
        <input id="red-nombre" type="text" name="nombre" maxlength="100" required autocomplete="off" placeholder="Ej.: Unión de Redes Regionales" data-red-name>
        <span class="form-hint">Este nombre aparecerá en el selector de redes.</span>
      </div>
      <p class="text-error" data-red-error hidden></p>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Agregar</button>
        <button type="button" class="btn btn-cancel" data-red-cancel>Cancelar</button>
      </div>
    </form>
  </div>
</div>