<?php
if (!function_exists('cump_ticket_form_h')) {
    function cump_ticket_form_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$item = is_array($item ?? null) ? $item : [];
$prospecto = is_array($prospecto ?? null) ? $prospecto : [];
$categorias = is_array($categorias ?? null) ? $categorias : [];
$cooperativas = is_array($cooperativas ?? null) ? $cooperativas : [];
$responsables = is_array($responsables ?? null) ? $responsables : [];
$reportantes = is_array($reportantes ?? null) ? $reportantes : [];
$prioridades = is_array($prioridades ?? null) ? $prioridades : [];
$estados = is_array($estados ?? null) ? $estados : [];
$provincias = is_array($provincias ?? null) ? $provincias : [];
$cantones = is_array($cantones ?? null) ? $cantones : [];
$segmentosData = is_array($segmentos ?? null) ? $segmentos : [];
$servicios = is_array($servicios ?? null) ? $servicios : [];
$actividadesEconomicas = is_array($actividadesEconomicas ?? null) ? $actividadesEconomicas : [];
$basePath = isset($basePath) ? (string)$basePath : '/comercial/gestion';
$mode = isset($mode) ? (string)$mode : (!empty($item['prospecto_id']) ? 'prospecto' : 'entidad');
$mode = $mode === 'entidad' ? 'entidad' : 'prospecto';
$formContext = isset($formContext) ? (string)$formContext : 'page';
$value = static function (string $key, $default = null) use ($item) {
    return array_key_exists($key, $item) ? $item[$key] : $default;
};
$selectedCooperativa = (int)$value('id_cooperativa', 0);
$selectedReporta = (int)$value('id_usuario_reporta', 0);
$selectedPrioridad = (string)$value('prioridad', 'Medio');
$selectedEstado = (string)$value('estado', 'Nuevo');
$selectedCategoria = (string)$value('categoria', '');
$selectedResponsable = (int)$value('responsable_id', 0);
$defaultResponsable = isset($responsableDefault) ? (int)$responsableDefault : 0;
if ($selectedResponsable === 0 && $defaultResponsable > 0) {
    $selectedResponsable = $defaultResponsable;
}
$fechaApertura = (string)$value('fecha_apertura', get_server_datetime('Y-m-d\TH:i'));
$asunto = (string)$value('asunto', '');
$descripcion = (string)$value('descripcion', '');
$observaciones = (string)$value('observaciones', '');
$prospectoActive = $mode === 'prospecto';
$prospectValue = static function (string $key, $default = '') use ($prospecto) {
    return array_key_exists($key, $prospecto) ? $prospecto[$key] : $default;
};
$tipoRaw = (string)$prospectValue('tipo_entidad', 'cooperativa');
$tipoRaw = $tipoRaw !== '' ? $tipoRaw : 'cooperativa';
$financieros = ['cooperativa', 'mutualista', 'caja_ahorros', 'banca_segundo_piso', 'casa_valores'];
$noFinancieros = ['sujeto_natural', 'sujeto_juridico', 'sujeto_no_financiero'];
$tipoBase = 'sujeto_financiero';
$tipoFin = 'cooperativa';
$tipoNo = 'sujeto_natural';
if (in_array($tipoRaw, $financieros, true)) {
    $tipoBase = 'sujeto_financiero';
    $tipoFin = $tipoRaw;
} elseif (in_array($tipoRaw, $noFinancieros, true)) {
    $tipoBase = 'sujeto_no_financiero';
    $tipoNo = $tipoRaw === 'sujeto_no_financiero' ? 'sujeto_natural' : $tipoRaw;
} elseif ($tipoRaw === 'sujeto_financiero') {
    $tipoBase = 'sujeto_financiero';
    $tipoFin = 'cooperativa';
}
$tipoEntidadValue = $tipoBase === 'sujeto_no_financiero' ? $tipoNo : $tipoFin;
$segmentoProspecto = (string)$prospectValue('segmento_id', '');
$grupoProspecto = (string)$prospectValue('grupo_entidad', '');
$actividadProspecto = (int)$prospectValue('actividad_economica_id', 0);
$productosProspecto = $prospectValue('productos_ofertados', []);
if (!is_array($productosProspecto)) {
    $productosProspecto = [];
}
$redActual = (string)$prospectValue('red', '');
$redesDisponibles = [];
$redesLista = is_array($redes ?? null) ? $redes : [];
if (!empty($redesLista)) {
    $redesDisponibles[''] = '-- Ninguna --';
    foreach ($redesLista as $redItem) {
        $codigo = isset($redItem['codigo']) ? (string)$redItem['codigo'] : '';
        if ($codigo === '') {
            continue;
        }
        $nombre = isset($redItem['nombre']) ? (string)$redItem['nombre'] : $codigo;
        $redesDisponibles[$codigo] = $nombre;
    }
} else {
    $redesDisponibles = [
        '' => '-- Ninguna --',
        'FECOAC' => 'FECOAC',
        'UPROCACH' => 'UPROCACH',
        'UCACNOR' => 'UCACNOR',
        'VIP G' => 'VIP G',
    ];
}
$provSel = (int)$prospectValue('provincia_id', 0);
$cantSel = (int)$prospectValue('canton_id', 0);
$segmentOptions = ['' => '-- N/A --'];
if (!empty($segmentosData)) {
    foreach ($segmentosData as $segmento) {
        $sid = (string)($segmento['id_segmento'] ?? $segmento['id'] ?? '');
        $sname = (string)($segmento['nombre_segmento'] ?? $segmento['nombre'] ?? '');
        if ($sid === '') {
            continue;
        }
        $segmentOptions[$sid] = $sname !== '' ? $sname : ('Segmento ' . $sid);
    }
} else {
    $segmentOptions = [
        '' => '-- N/A --',
        '1' => 'Segmento 1',
        '2' => 'Segmento 2',
        '3' => 'Segmento 3',
        '4' => 'Segmento 4',
        '5' => 'Segmento 5',
    ];
}
$segmentoVisible = $tipoBase === 'sujeto_financiero' && $tipoFin === 'cooperativa';
$grupoTiposFinancieros = ['caja_ahorros', 'banca_segundo_piso', 'casa_valores'];
$grupoVisibleFinanciero = in_array($tipoEntidadValue, $grupoTiposFinancieros, true);
$grupoVisibleNoFinanciero = $tipoBase === 'sujeto_no_financiero' && $tipoNo === 'sujeto_juridico';
$grupoVisible = $grupoVisibleFinanciero || $grupoVisibleNoFinanciero;
$actividadVisible = $tipoBase === 'sujeto_no_financiero' && $tipoNo === 'sujeto_juridico';
$grupoOptions = [];
if ($grupoVisibleFinanciero) {
    if ($tipoEntidadValue === 'casa_valores' || $tipoEntidadValue === 'banca_segundo_piso') {
        $grupoOptions = ['1' => 'Grupo 1'];
    } elseif ($tipoEntidadValue === 'caja_ahorros') {
        $grupoOptions = ['1' => 'Grupo 1', '2' => 'Grupo 2', '3' => 'Grupo 3'];
    }
} elseif ($grupoVisibleNoFinanciero) {
    $grupoOptions = ['1' => 'Grupo 1', '2' => 'Grupo 2', '3' => 'Grupo 3'];
}
$correoEmpresarial = (string)$prospectValue('correo_empresarial', '');
?>
    <div class="ticket-form" data-ticket-mode="<?= cump_ticket_form_h($mode) ?>"<?= $prospectoActive ? ' data-ticket-steps="3" data-ticket-step="1"' : '' ?>>
  <?php if ($prospectoActive): ?>
    <div class="ticket-form__tabs" data-ticket-tabs data-steps="4">
      <div class="ticket-form__tabs-track">
        <span class="ticket-form__tab-label" data-step-label="1">Registro de prospecto</span>
        <span class="ticket-form__tab-label" data-step-label="2">Información del prospecto</span>
        <span class="ticket-form__tab-label" data-step-label="3">Gestión comercial</span>
      </div>
      <span class="ticket-form__tabs-indicator" aria-hidden="true"></span>
    </div>
  <?php endif; ?>
  <div class="ticket-form__grid">
    <?php if ($prospectoActive): ?>
      <section class="ticket-form__section" data-ticket-step="1">
        <h3 class="ticket-form__section-title ticket-form__section-title--primary">Registro de prospecto</h3>
        <div class="ent-form__grid grid grid-2">
          <label class="col-span-2">
            Nombre del prospecto
            <input
              type="text"
              name="nombre"
              data-prospecto-name
              required
              placeholder="Ej.: COOP. NUEVA VIDA"
              value="<?= cump_ticket_form_h((string)$prospectValue('nombre', '')) ?>">
          </label>
          <div class="ent-form__row ent-form__row--triple col-span-2">
            <label>
              Tipo de entidad
              <select id="tipo_entidad_base" name="tipo_entidad_base" class="select">
                <option value="sujeto_financiero" <?= $tipoBase === 'sujeto_financiero' ? 'selected' : '' ?>>Financiero</option>
                <option value="sujeto_no_financiero" <?= $tipoBase === 'sujeto_no_financiero' ? 'selected' : '' ?>>No Financiero</option>
              </select>
            </label>
            <label id="tipo_financiero_wrap"<?= $tipoBase === 'sujeto_financiero' ? '' : ' style="display:none;"' ?>>
              Tipo de sujeto financiero
              <select id="tipo_entidad_financiero" name="tipo_entidad_financiero" class="select">
                <option value="cooperativa" <?= $tipoFin === 'cooperativa' ? 'selected' : '' ?>>Cooperativa</option>
                <option value="mutualista" <?= $tipoFin === 'mutualista' ? 'selected' : '' ?>>Mutualista</option>
                <option value="caja_ahorros" <?= $tipoFin === 'caja_ahorros' ? 'selected' : '' ?>>Caja de ahorro y crédito</option>
                <option value="banca_segundo_piso" <?= $tipoFin === 'banca_segundo_piso' ? 'selected' : '' ?>>Banca de segundo piso</option>
                <option value="casa_valores" <?= $tipoFin === 'casa_valores' ? 'selected' : '' ?>>Casa de valores</option>
              </select>
            </label>
            <label id="tipo_no_financiero_wrap"<?= $tipoBase === 'sujeto_no_financiero' ? '' : ' style="display:none;"' ?>>
              Tipo de sujeto no financiero
              <select id="tipo_entidad_no_financiero" name="tipo_entidad_no_financiero" class="select">
                <option value="sujeto_natural" <?= $tipoNo === 'sujeto_natural' ? 'selected' : '' ?>>Persona natural</option>
                <option value="sujeto_juridico" <?= $tipoNo === 'sujeto_juridico' ? 'selected' : '' ?>>Persona jurídica</option>
              </select>
            </label>
            <label id="segmento_wrap"<?= $segmentoVisible ? '' : ' style="display:none;"' ?>>
              Segmento
              <select name="segmento_id" class="select">
                <?php foreach ($segmentOptions as $valor => $label): ?>
                  <option value="<?= cump_ticket_form_h($valor) ?>" <?= $segmentoProspecto === (string)$valor ? 'selected' : '' ?>>
                    <?= cump_ticket_form_h($label) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label id="grupo_wrap"<?= $grupoVisible ? '' : ' style="display:none;"' ?>>
              Grupo
              <select name="grupo_entidad" class="select">
                <option value="">-- N/A --</option>
                <?php foreach ($grupoOptions as $valor => $label): ?>
                  <option value="<?= cump_ticket_form_h($valor) ?>" <?= (string)$valor === $grupoProspecto ? 'selected' : '' ?>>
                    <?= cump_ticket_form_h($label) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <input type="hidden" id="tipo_entidad" name="tipo_entidad" value="<?= cump_ticket_form_h($tipoEntidadValue) ?>">
          </div>
          <div class="col-span-2" id="actividad_wrap"<?= $actividadVisible ? '' : ' style="display:none;"' ?>>
            <div class="actividad-economica-container">
              <div id="actividad_select_wrap">
                <label>
                  Actividad económica
                  <select id="actividad_economica_id" name="actividad_economica_id" class="select">
                    <option value="">Selecciona una actividad</option>
                    <?php foreach ($actividadesEconomicas as $actividad): ?>
                      <?php
                        $aid = isset($actividad['id']) ? (int)$actividad['id'] : 0;
                        $anombre = isset($actividad['nombre']) ? (string)$actividad['nombre'] : '';
                        if ($aid < 1 || $anombre === '') { continue; }
                      ?>
                      <option value="<?= $aid ?>" <?= $aid === $actividadProspecto ? 'selected' : '' ?>>
                        <?= cump_ticket_form_h($anombre) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <div class="actividad-nueva-actions">
                  <button type="button" class="btn-agregar-actividad" data-action="actividad-toggle">+ Agregar nueva actividad</button>
                  <button type="button" class="btn-eliminar-actividad" data-action="actividad-eliminar">Eliminar actividad</button>
                </div>
              </div>
              <div id="actividad_nueva_wrap" style="display:none;">
                <label>
                  Nueva actividad económica
                  <input type="text" id="actividad_economica_nueva" name="actividad_economica_nueva" placeholder="Ej.: Comercio al por menor" maxlength="255" value="">
                </label>
                <div class="actividad-nueva-actions">
                  <button type="button" class="btn-guardar-actividad" data-action="actividad-guardar">Guardar actividad</button>
                  <button type="button" class="btn-cancelar-actividad" data-action="actividad-cancelar">Cancelar</button>
                </div>
                <small id="actividad_nueva_feedback" class="actividad-feedback" style="display:none;"></small>
              </div>
            </div>
          </div>
          <div class="col-span-2" id="red_wrap"<?= $segmentoVisible ? '' : ' style="display:none;"' ?>>
            <div class="actividad-economica-container">
              <div id="red_select_wrap">
                <label>
                  Red (solo para cooperativas)
                  <select name="red" id="red" class="select">
                    <?php foreach ($redesDisponibles as $valor => $etiqueta): ?>
                      <option value="<?= cump_ticket_form_h($valor) ?>" <?= $valor === $redActual ? 'selected' : '' ?>>
                        <?= cump_ticket_form_h($etiqueta) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <div class="actividad-nueva-actions">
                  <button type="button" class="btn-agregar-actividad" data-action="red-toggle">+ Agregar nueva red</button>
                  <button type="button" class="btn-eliminar-actividad" data-action="red-eliminar">Eliminar red</button>
                </div>
              </div>
              <div id="red_nueva_wrap" style="display:none;">
                <label>
                  Nueva red
                  <input type="text" id="red_nueva" name="red_nueva" placeholder="Ej.: VIP G" maxlength="60" value="">
                </label>
                <div class="actividad-nueva-actions">
                  <button type="button" class="btn-guardar-actividad" data-action="red-guardar">Guardar red</button>
                  <button type="button" class="btn-cancelar-actividad" data-action="red-cancelar">Cancelar</button>
                </div>
                <small id="red_nueva_feedback" class="actividad-feedback" style="display:none;"></small>
              </div>
            </div>
          </div>
          <label class="col-span-2">
            Cédula / RUC
            <input
              type="text"
              name="ruc"
              inputmode="numeric"
              pattern="^\d{10,13}$"
              minlength="10"
              maxlength="13"
              required
              placeholder="Ej.: 1712345678 o 1790012345001"
              value="<?= cump_ticket_form_h((string)$prospectValue('ruc', '')) ?>">
          </label>
          <div class="col-span-2 field-stack">
            <strong>Servicios ofertados</strong>
            <div class="chips" role="group" aria-label="Servicios ofertados" data-servicios-group>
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
                  <span><?= cump_ticket_form_h($sname) ?></span>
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
                      <input type="number" name="sic_licencias_gratuitas" id="sic_licencias_gratuitas" min="0" max="9999" placeholder="Cantidad" value="">
                    </label>
                  </div>
                  <div class="sic-campo-row">
                    <label>
                      Licencias individuales
                      <input type="number" name="sic_licencias_pago" id="sic_licencias_pago" min="0" max="9999" placeholder="Cantidad" value="">
                    </label>
                    <label data-sic-precio>
                      Precio unitario
                      <input type="number" name="sic_licencias_pago_precio" id="sic_licencias_pago_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
                    </label>
                  </div>
                  <div class="sic-campo-row">
                    <label>
                      Licencias por grupo
                      <input type="number" name="sic_licencias_grupo" id="sic_licencias_grupo" min="0" max="9999" placeholder="Cantidad" value="">
                    </label>
                    <label data-sic-precio>
                      Precio por grupo
                      <input type="number" name="sic_licencias_grupo_precio" id="sic_licencias_grupo_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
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
                        <option value="si">Sí</option>
                        <option value="no">No</option>
                      </select>
                    </label>
                    <label data-sic-precio>
                      Precio Core
                      <input type="number" name="sic_core_precio" id="sic_core_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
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
                      <input type="number" name="matrix_precio" id="matrix_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
                    </label>
                  </div>
                </div>
                <div class="servicio-precio-wrap servicio-block servicio-block--protecdatos" data-protecdatos-opciones hidden>
                  <h4 class="servicios-wrap-titulo">Servicios delegados</h4>
                  <div class="servicio-precio-row">
                    <label>
                      Precio del servicio
                      <input type="number" name="protecdatos_precio" id="protecdatos_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
                    </label>
                  </div>
                </div>
                <div class="servicio-precio-wrap servicio-block servicio-block--corefin" data-corefin-opciones hidden>
                  <h4 class="servicios-wrap-titulo">Core Financiero</h4>
                  <div class="servicio-precio-row">
                    <label>
                      Precio del servicio
                      <input type="number" name="corefin_precio" id="corefin_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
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
                        <option value="si">Sí</option>
                        <option value="no">No</option>
                      </select>
                    </label>
                    <label data-sispla-sa-precio hidden>
                      Precio del Servicio AUT. PLA
                      <input type="number" name="sispla_sa_precio" id="sispla_sa_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
                    </label>
                  </div>
                  <div class="sispla-campo-row sispla-campo-row--full">
                    <label data-sispla-precio>
                      Precio Servicio
                      <input type="number" name="sispla_precio" id="sispla_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
                    </label>
                  </div>
                </div>
                <div class="servicio-precio-wrap servicio-block servicio-block--riesgos" data-riesgos-opciones hidden>
                  <h4 class="servicios-wrap-titulo">Riesgos</h4>
                  <div class="servicio-precio-row">
                    <label>
                      Precio del servicio
                      <input type="number" name="riesgos_precio" id="riesgos_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
                    </label>
                  </div>
                </div>
                <div class="servicio-precio-wrap servicio-block servicio-block--pj" data-pj-opciones hidden>
                  <h4 class="servicios-wrap-titulo">Sistema PJ</h4>
                  <div class="servicio-precio-row">
                    <label>
                      Precio del servicio
                      <input type="number" name="pj_precio" id="pj_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" data-precio-servicio>
                    </label>
                  </div>
                </div>
              </div>
            </div>
            <div class="propuesta-base-container" data-propuesta-base>
              <input type="hidden" name="valor_propuesta" id="valor_propuesta" min="0" step="0.01" value="" data-valor-propuesta>
              <input type="hidden" name="descuento_porcentaje" id="descuento_porcentaje" value="" data-descuento-propuesta>
              <input type="hidden" name="propuesta_periodo" id="propuesta_periodo" value="mensual" data-propuesta-periodo>
              <div class="propuesta-base-panel">
                <h4 class="servicios-wrap-titulo">Cálculo del cierre</h4>
                <div class="propuesta-periodos-grid">
                  <div class="propuesta-periodo-card" data-propuesta-periodo-card="mensual">
                    <h5 class="propuesta-periodo-title">Mensual</h5>
                    <div class="propuesta-periodo-row">
                      <label>
                        Valor de la propuesta
                        <input type="number" id="propuesta_mensual_valor" min="0" step="0.01" readonly placeholder="$0.00" value="">
                      </label>
                      <label>
                        Porcentaje de descuento
                        <input type="number" id="propuesta_mensual_descuento" min="0" max="99" step="0.01" placeholder="Ej.: 15" value="">
                      </label>
                      <label>
                        Valor de cierre
                        <input type="number" id="propuesta_mensual_cierre" min="0" step="0.01" placeholder="$0.00" value="">
                      </label>
                    </div>
                  </div>
                  <div class="propuesta-periodo-card" data-propuesta-periodo-card="anual">
                    <h5 class="propuesta-periodo-title">Anual</h5>
                    <div class="propuesta-periodo-row">
                      <label>
                        Valor de la propuesta
                        <input type="number" id="propuesta_anual_valor" min="0" step="0.01" readonly placeholder="$0.00" value="">
                      </label>
                      <label>
                        Porcentaje de descuento
                        <input type="number" id="propuesta_anual_descuento" min="0" max="99" step="0.01" placeholder="Ej.: 15" value="">
                      </label>
                      <label>
                        Valor de cierre
                        <input type="number" id="propuesta_anual_cierre" min="0" step="0.01" placeholder="$0.00" value="">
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
                  <input type="number" name="precio_venta" id="precio_venta" min="0" step="0.01" placeholder="$0.00" value="" data-precio-venta>
                </label>
                <label>
                  IVA (%)
                  <input type="number" name="iva_porcentaje" id="iva_porcentaje" min="0" max="99" step="0.01" value="15" data-iva-porcentaje>
                </label>
                <label>
                  IVA calculado
                  <input type="number" name="iva_valor" id="iva_valor" min="0" step="0.01" readonly placeholder="$0.00" value="">
                </label>
                <label>
                  <strong>Total</strong>
                  <input type="number" name="total_propuesta" id="total_propuesta" min="0" step="0.01" readonly placeholder="$0.00" value="" class="input-total">
                </label>
              </div>
            </div>
            <div class="observaciones-propuesta-container">
              <label>
                Observaciones
                <textarea
                  name="observaciones_propuesta"
                  id="observaciones_propuesta"
                  maxlength="240"
                  rows="3"
                  placeholder="Observaciones adicionales sobre la propuesta..."><?= cump_ticket_form_h((string)$prospectValue('observaciones_propuesta', '')) ?></textarea>
              </label>
            </div>
          </div>
        </div>
        <div class="ticket-form__nav">
          <button type="button" class="btn btn-primary" data-step-next>
            Siguiente
          </button>
        </div>
      </section>
      <section class="ticket-form__section" data-ticket-step="2" hidden>
        <h3 class="ticket-form__section-title">Información del prospecto</h3>
        <div class="ent-form__grid grid grid-2">
          <h4 class="col-span-2 contacto-subtitulo">Información del prospecto</h4>
          <label>
            Teléfono fijo
            <input
              type="text"
              name="telefono_fijo"
              inputmode="numeric"
              pattern="^\d{7,10}$"
              minlength="7"
              maxlength="10"
              required
              placeholder="Ej.: 022345678"
              value="<?= cump_ticket_form_h((string)$prospectValue('telefono_fijo', '')) ?>">
          </label>
          <label>
            Celular
            <input
              type="text"
              name="telefono_movil"
              inputmode="numeric"
              pattern="^\d{10}$"
              minlength="10"
              maxlength="10"
              required
              placeholder="Ej.: 0998765432"
              value="<?= cump_ticket_form_h((string)$prospectValue('telefono_movil', '')) ?>">
          </label>
          <label class="col-span-2">
            Correo electrónico empresarial
            <input
              type="email"
              name="correo_empresarial"
              required
              placeholder="Ej.: empresa@organizacion.ec"
              value="<?= cump_ticket_form_h($correoEmpresarial) ?>">
          </label>
          <div class="grid-2 col-span-2 ent-form__row">
            <label>
              Provincia
              <select
                id="provincia_id"
                name="provincia_id"
                class="select"
                data-cantones-url="/shared/cantones"
                data-canton-selected="<?= $cantSel ?>"
                required>
                <option value="">-- Seleccione --</option>
                <?php foreach ($provincias as $provincia): ?>
                  <?php $pid = (int)($provincia['id'] ?? 0); ?>
                  <option value="<?= $pid ?>" <?= $pid === $provSel ? 'selected' : '' ?>>
                    <?= cump_ticket_form_h((string)($provincia['nombre'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>
              Cantón
              <select id="canton_id" name="canton_id" class="select" data-selected="<?= $cantSel ?>" required>
                <option value="">-- Seleccione --</option>
                <?php foreach ($cantones as $canton): ?>
                  <?php $cid = (int)($canton['id'] ?? 0); ?>
                  <option value="<?= $cid ?>" <?= $cid === $cantSel ? 'selected' : '' ?>>
                    <?= cump_ticket_form_h((string)($canton['nombre'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <label class="col-span-2">
            Dirección
            <textarea
              name="direccion"
              id="direccion"
              maxlength="240"
              rows="2"
              placeholder="Ej.: Av. Principal y Calle Secundaria, Edificio Torres, Piso 3"><?= cump_ticket_form_h((string)$prospectValue('direccion', '')) ?></textarea>
          </label>
          <h4 class="col-span-2 contacto-subtitulo contacto-subtitulo--separador">Representante Legal</h4>
          <label class="col-span-2">
            Nombre
            <input
              type="text"
              name="representante_legal_nombre"
              required
              placeholder="Ej.: María Pérez"
              value="<?= cump_ticket_form_h((string)$prospectValue('representante_legal_nombre', '')) ?>">
          </label>
          <label>
            Cédula / RUC
            <input
              type="text"
              name="representante_legal_cedula"
              inputmode="numeric"
              pattern="^\d{10,13}$"
              minlength="10"
              maxlength="13"
              required
              placeholder="Ej.: 1712345678"
              value="<?= cump_ticket_form_h((string)$prospectValue('representante_legal_cedula', '')) ?>">
          </label>
          <label>
            Celular
            <input
              type="text"
              name="representante_legal_celular"
              inputmode="numeric"
              pattern="^\d{10}$"
              minlength="10"
              maxlength="10"
              required
              placeholder="Ej.: 0998765432"
              value="<?= cump_ticket_form_h((string)$prospectValue('representante_legal_celular', '')) ?>">
          </label>
          <label class="col-span-2">
            Correo electrónico
            <input
              type="email"
              name="representante_legal_correo"
              required
              placeholder="Ej.: representante@empresa.ec"
              value="<?= cump_ticket_form_h((string)$prospectValue('representante_legal_correo', '')) ?>">
          </label>
          <h4 class="col-span-2 contacto-subtitulo contacto-subtitulo--separador">Oficial de Cumplimiento</h4>
          <label class="col-span-2">
            Nombre
            <input
              type="text"
              name="oficial_cumplimiento_nombre"
              placeholder="Ej.: Juan García"
              value="<?= cump_ticket_form_h((string)$prospectValue('oficial_cumplimiento_nombre', '')) ?>">
          </label>
          <label>
            Cédula / RUC
            <input
              type="text"
              name="oficial_cumplimiento_cedula"
              inputmode="numeric"
              pattern="^\d{10,13}$"
              minlength="10"
              maxlength="13"
              placeholder="Ej.: 1712345678"
              value="<?= cump_ticket_form_h((string)$prospectValue('oficial_cumplimiento_cedula', '')) ?>">
          </label>
          <label>
            Celular
            <input
              type="text"
              name="oficial_cumplimiento_celular"
              inputmode="numeric"
              pattern="^\d{10}$"
              minlength="10"
              maxlength="10"
              placeholder="Ej.: 0998765432"
              value="<?= cump_ticket_form_h((string)$prospectValue('oficial_cumplimiento_celular', '')) ?>">
          </label>
          <label class="col-span-2">
            Correo electrónico
            <input
              type="email"
              name="oficial_cumplimiento_correo"
              placeholder="Ej.: oficial@empresa.ec"
              value="<?= cump_ticket_form_h((string)$prospectValue('oficial_cumplimiento_correo', '')) ?>">
          </label>
          <label class="col-span-2">
            Core Financiero que usan actualmente
            <input
              type="text"
              name="core_financiero_actual"
              id="core_financiero_actual"
              maxlength="150"
              placeholder="Ej.: FITBANK, Cobis, Bantotal, etc."
              value="<?= cump_ticket_form_h((string)$prospectValue('core_financiero_actual', '')) ?>">
          </label>
        </div>
        <div class="ticket-form__nav">
          <button type="button" class="btn btn-secondary" data-step-prev>Anterior</button>
          <button type="button" class="btn btn-primary" data-step-next>Siguiente</button>
        </div>
      </section>
    <?php endif; ?>
    <section class="ticket-form__section"<?= $prospectoActive ? ' data-ticket-step="3" hidden' : '' ?>>
      <h3 class="ticket-form__section-title">Gestión comercial</h3>
      <div class="form-grid ticket-form__grid">
        <?php if (!$prospectoActive): ?>
          <div class="form-field form-field--full">
            <label for="ticket-cooperativa">Entidad</label>
            <select
              id="ticket-cooperativa"
              name="id_cooperativa"
              required
              class="select">
              <option value="">Selecciona la entidad</option>
              <?php foreach ($cooperativas as $cooperativa): ?>
                <?php
                  $id = isset($cooperativa['id']) ? (int)$cooperativa['id'] : 0;
                  $nombre = isset($cooperativa['nombre']) ? (string)$cooperativa['nombre'] : '';
                  if ($id < 1 || $nombre === '') { continue; }
                ?>
                <option value="<?= $id ?>" <?= $id === $selectedCooperativa ? 'selected' : '' ?>>
                  <?= cump_ticket_form_h($nombre) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
        <div class="form-field form-field--full">
          <label for="ticket-asunto">Asunto</label>
          <input
            id="ticket-asunto"
            type="text"
            name="asunto"
            required
            maxlength="150"
            value="<?= cump_ticket_form_h($asunto) ?>"
            placeholder="Describe brevemente el requerimiento">
        </div>
        <div class="form-field form-field--full">
          <label for="ticket-descripcion">Descripción</label>
          <textarea
            id="ticket-descripcion"
            name="descripcion"
            rows="5"
            maxlength="1000"
            placeholder="Detalla el requerimiento o solicitud."><?= cump_ticket_form_h($descripcion) ?></textarea>
        </div>
        <div class="form-field">
          <label for="ticket-prioridad">Prioridad</label>
          <select id="ticket-prioridad" name="prioridad" required class="select">
            <option value="">Selecciona una prioridad</option>
            <?php foreach ($prioridades as $prioridad): ?>
              <?php
                $valor = is_string($prioridad) ? $prioridad : '';
                if ($valor === '') { continue; }
              ?>
              <option value="<?= cump_ticket_form_h($valor) ?>" <?= $valor === $selectedPrioridad ? 'selected' : '' ?>>
                <?= cump_ticket_form_h(comercial_prioridad_label($valor)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="ticket-estado">Estado</label>
          <select id="ticket-estado" name="estado" required class="select">
            <option value="">Selecciona un estado</option>
            <?php foreach ($estados as $estado): ?>
              <?php
                $valor = is_string($estado) ? $estado : '';
                if ($valor === '') { continue; }
              ?>
              <option value="<?= cump_ticket_form_h($valor) ?>" <?= $valor === $selectedEstado ? 'selected' : '' ?>>
                <?= cump_ticket_form_h(comercial_estado_label($valor)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="ticket-categoria">Tipo de solicitud</label>
          <select id="ticket-categoria" name="categoria" class="select" required>
            <option value="">Selecciona el tipo de solicitud</option>
            <?php foreach ($categorias as $categoria): ?>
              <?php
                $valor = is_string($categoria) ? $categoria : '';
                if ($valor === '') { continue; }
              ?>
              <option value="<?= cump_ticket_form_h($valor) ?>" <?= $valor === $selectedCategoria ? 'selected' : '' ?>>
                <?= cump_ticket_form_h($valor) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php
          $propuestaEnviada = (string)$prospectValue('propuesta_enviada', 'no_enviado');
          $propuestaFecha = (string)$prospectValue('propuesta_fecha', '');
        ?>
        <div class="form-field">
          <label for="ticket-propuesta-estado">Propuesta</label>
          <select id="ticket-propuesta-estado" name="propuesta_enviada" class="select" data-propuesta-toggle>
            <option value="no_enviado" <?= $propuestaEnviada === 'no_enviado' ? 'selected' : '' ?>>No enviado</option>
            <option value="enviado" <?= $propuestaEnviada === 'enviado' ? 'selected' : '' ?>>Enviado</option>
          </select>
        </div>
        <div class="form-field" id="propuesta-fecha-wrap"<?= $propuestaEnviada !== 'enviado' ? ' hidden' : '' ?>>
          <label for="ticket-propuesta-fecha">Fecha de envío</label>
          <input
            type="datetime-local"
            id="ticket-propuesta-fecha"
            name="propuesta_fecha"
            value="<?= cump_ticket_form_h($propuestaFecha !== '' ? $propuestaFecha : get_server_datetime('Y-m-d\TH:i')) ?>">
        </div>
        <div class="form-field">
          <label for="ticket-responsable">Asignado a</label>
          <select id="ticket-responsable" name="responsable_id" class="select">
            <option value="">Sin asignar</option>
            <?php foreach ($responsables as $usuario): ?>
              <?php
                $id = isset($usuario['id']) ? (int)$usuario['id'] : 0;
                $nombre = isset($usuario['nombre']) ? (string)$usuario['nombre'] : '';
                if ($id < 1) { continue; }
              ?>
              <option value="<?= $id ?>" <?= $id === $selectedResponsable ? 'selected' : '' ?>>
                <?= cump_ticket_form_h($nombre) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field form-field--full" id="propuesta-recordatorio-wrap" hidden>
          <div class="form-grid">
            <div class="form-field">
              <label for="ticket-propuesta-recordatorio">Fecha de recordatorio</label>
              <input
                type="datetime-local"
                id="ticket-propuesta-recordatorio"
                name="recordatorio_fecha"
                value="<?= cump_ticket_form_h(get_server_datetime('Y-m-d\\TH:i')) ?>">
            </div>
            <div class="form-field">
              <label for="ticket-propuesta-recordatorio-detalle">Detalle del recordatorio</label>
              <input
                type="text"
                id="ticket-propuesta-recordatorio-detalle"
                name="recordatorio_detalle"
                maxlength="255"
                placeholder="Ej.: Revisar propuesta pendiente con el cliente">
            </div>
          </div>
        </div>
        <div class="form-field form-field--full">
          <label for="ticket-observaciones">Observaciones</label>
          <textarea
            id="ticket-observaciones"
            name="observaciones"
            rows="3"
            maxlength="1000"
            placeholder="Notas internas o referencias adicionales."><?= cump_ticket_form_h($observaciones) ?></textarea>
        </div>
      </div>
      <div class="ticket-form__nav">
        <?php if ($prospectoActive): ?>
          <button type="button" class="btn btn-secondary" data-step-prev>Anterior</button>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Guardar</button>
        <?php if ($formContext === 'modal'): ?>
          <button type="button" class="btn btn-cancel" data-action="ticket-edit-close">Cancelar</button>
        <?php else: ?>
          <a class="btn btn-cancel" href="<?= cump_ticket_form_h($basePath) ?>">Cancelar</a>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>