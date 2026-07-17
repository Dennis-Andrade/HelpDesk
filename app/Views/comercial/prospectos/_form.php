<?php
$errors = is_array($errors ?? null) ? $errors : [];
$item = is_array($item ?? null) ? $item : [];
$old = is_array($old ?? null) ? $old : [];
$provincias = is_array($provincias ?? null) ? $provincias : [];
$cantones = is_array($cantones ?? null) ? $cantones : [];
$segmentosData = is_array($segmentos ?? null) ? $segmentos : [];
$servicios = is_array($servicios ?? null) ? $servicios : [];
$actividadesEconomicas = is_array($actividadesEconomicas ?? null) ? $actividadesEconomicas : [];
$provSel = (int)($item['provincia_id'] ?? $old['provincia_id'] ?? 0);
$cantSel = (int)($item['canton_id'] ?? $old['canton_id'] ?? 0);
$val = static function (string $key, $default = '') use ($old, $item) {
  if (array_key_exists($key, $old)) {
    return $old[$key];
  }
  if (array_key_exists($key, $item)) {
    return $item[$key];
  }
  return $default;
};
$segmentoActual = (string)$val('segmento_id', '');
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
$tipoRaw = (string)($item['tipo_entidad'] ?? $old['tipo_entidad'] ?? 'cooperativa');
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
$segmentoVisible = $tipoBase === 'sujeto_financiero' && $tipoFin === 'cooperativa';
$grupoTipos = ['caja_ahorros', 'banca_segundo_piso', 'casa_valores'];
$grupoVisible = in_array($tipoEntidadValue, $grupoTipos, true);
$actividadVisible = $tipoBase === 'sujeto_no_financiero' && $tipoNo === 'sujeto_juridico';
$grupoActual = (string)($item['grupo_entidad'] ?? $old['grupo_entidad'] ?? '');
$grupoOptions = [];
if ($grupoVisible) {
  if ($tipoEntidadValue === 'casa_valores' || $tipoEntidadValue === 'banca_segundo_piso') {
    $grupoOptions = ['1' => 'Grupo 1'];
  } elseif ($tipoEntidadValue === 'caja_ahorros') {
    $grupoOptions = ['1' => 'Grupo 1', '2' => 'Grupo 2', '3' => 'Grupo 3'];
  }
}
$actividadActual = (int)($item['actividad_economica_id'] ?? $old['actividad_economica_id'] ?? 0);
$redActual = (string)($item['red'] ?? $old['red'] ?? '');
$redesDisponibles = [];
$redesLista = is_array($redes ?? null) ? $redes : [];
if (!empty($redesLista)) {
  $redesDisponibles[''] = '-- Ninguna --';
  foreach ($redesLista as $redItem) {
    $codigo = isset($redItem['codigo']) ? (string)$redItem['codigo'] : '';
    if ($codigo === '') { continue; }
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
$productosActual = $item['productos_ofertados'] ?? $old['productos_ofertados'] ?? [];
if (!is_array($productosActual)) {
  $productosActual = [];
}
$correoEmpresarial = (string)($item['correo_empresarial'] ?? $old['correo_empresarial'] ?? '');
?>
<div class="ent-form__grid grid grid-2">
  <label class="col-span-2">
    Nombre del prospecto
    <?= isset($errors['nombre']) ? '<small class="text-error">' . htmlspecialchars($errors['nombre'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="nombre"
      data-prospecto-name
      required
      placeholder="Ej.: COOP. NUEVA VIDA"
      value="<?= htmlspecialchars((string)$val('nombre'), ENT_QUOTES, 'UTF-8') ?>">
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
          <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" <?= $segmentoActual === (string)$valor ? 'selected' : '' ?>>
            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label id="grupo_wrap"<?= $grupoVisible ? '' : ' style="display:none;"' ?>>
      Grupo <?= isset($errors['grupo_entidad']) ? '<small class="text-error">' . htmlspecialchars($errors['grupo_entidad'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
      <select name="grupo_entidad" class="select">
        <option value="">-- N/A --</option>
        <?php foreach ($grupoOptions as $valor => $label): ?>
          <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" <?= (string)$valor === $grupoActual ? 'selected' : '' ?>>
            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <input type="hidden" id="tipo_entidad" name="tipo_entidad" value="<?= htmlspecialchars($tipoEntidadValue, ENT_QUOTES, 'UTF-8') ?>">
  </div>
  <div class="col-span-2" id="actividad_wrap"<?= $actividadVisible ? '' : ' style="display:none;"' ?>>
    <?php
      $actividadNuevaValue = (string)($item['actividad_economica_nueva'] ?? $old['actividad_economica_nueva'] ?? '');
    ?>
    <div class="actividad-economica-container">
      <div id="actividad_select_wrap">
        <label>
          Actividad económica<?= isset($errors['actividad_economica_id']) ? ' <small class="text-error">' . htmlspecialchars($errors['actividad_economica_id'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
          <select id="actividad_economica_id" name="actividad_economica_id" class="select">
            <option value="">Selecciona una actividad</option>
            <?php foreach ($actividadesEconomicas as $actividad): ?>
              <?php
                $aid = isset($actividad['id']) ? (int)$actividad['id'] : 0;
                $anombre = isset($actividad['nombre']) ? (string)$actividad['nombre'] : '';
                if ($aid < 1 || $anombre === '') { continue; }
              ?>
              <option value="<?= $aid ?>" <?= $aid === $actividadActual ? 'selected' : '' ?>>
                <?= htmlspecialchars($anombre, ENT_QUOTES, 'UTF-8') ?>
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
          Nueva actividad económica<?= isset($errors['actividad_economica_nueva']) ? ' <small class="text-error">' . htmlspecialchars($errors['actividad_economica_nueva'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
          <input
            type="text"
            id="actividad_economica_nueva"
            name="actividad_economica_nueva"
            placeholder="Ej.: Comercio al por menor"
            maxlength="255"
            value="<?= htmlspecialchars($actividadNuevaValue, ENT_QUOTES, 'UTF-8') ?>">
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
          <?= isset($errors['red']) ? '<small class="text-error">' . htmlspecialchars($errors['red'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
          <select name="red" id="red" class="select">
            <?php foreach ($redesDisponibles as $valor => $etiqueta): ?>
              <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" <?= $valor === $redActual ? 'selected' : '' ?>>
                <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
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
    <?= isset($errors['ruc']) ? '<small class="text-error">' . htmlspecialchars($errors['ruc'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="ruc"
      inputmode="numeric"
      pattern="^\d{10,13}$"
      minlength="10"
      maxlength="13"
      required
      placeholder="Ej.: 1712345678 o 1790012345001"
      value="<?= htmlspecialchars((string)$val('ruc'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <div class="col-span-2 field-stack">
    <strong>Servicios ofertados</strong>
    <div class="chips" role="group" aria-label="Servicios ofertados" data-servicios-group>
      <?php foreach ($servicios as $servicio): ?>
        <?php
          $sid = (int)($servicio['id'] ?? $servicio['id_servicio'] ?? 0);
          $sname = (string)($servicio['nombre'] ?? $servicio['nombre_servicio'] ?? '');
          $snameNorm = strtolower(trim($sname));
          $checked = in_array($sid, $productosActual, true);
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
          } elseif ($snameNorm === 'protec. datos' || strpos($snameNorm, 'protec datos') !== false || strpos($snameNorm, 'protec. datos') !== false || $snameNorm === 'protecdatos' || strpos($snameNorm, 'proteccion de datos') !== false || strpos($snameNorm, 'protección de datos') !== false) {
              $dataAttr = ' data-servicio="protecdatos"';
          }
        ?>
        <label class="chip<?= $checked ? ' is-checked' : '' ?>"<?= $dataAttr ?>>
          <input type="checkbox" name="productos_ofertados[]" value="<?= $sid ?>" <?= $checked ? 'checked' : '' ?>>
          <span><?= htmlspecialchars($sname, ENT_QUOTES, 'UTF-8') ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <div class="servicios-wraps-container">
      <div class="sic-licencias-wrap" data-sic-licencias hidden>
        <div class="servicios-options-grid">
          <label>
            Licencias gratuitas
            <input type="number" name="sic_licencias_gratuitas" id="sic_licencias_gratuitas" min="0" max="9999" placeholder="Ej.: 5" value="">
          </label>
          <label>
            Licencias individuales
            <input type="number" name="sic_licencias_pago" id="sic_licencias_pago" min="0" max="9999" placeholder="Ej.: 10" value="">
          </label>
          <label>
            Licencias
            <input type="number" name="sic_licencias_totales" id="sic_licencias_totales" min="0" readonly placeholder="Calculado">
          </label>
          <label>
            Listas para el Core
            <select name="sic_licencias_core" class="select">
              <option value="">-- Seleccione --</option>
              <option value="activo">Activo</option>
              <option value="inactivo">Inactivo</option>
            </select>
          </label>
        </div>
      </div>
      <div class="servicio-precio-wrap servicio-block servicio-block--matrix" data-matrix-opciones hidden>
        <h4 class="servicios-wrap-titulo">Sistema Matrix</h4>
        <div class="servicio-precio-row">
          <label>
            Precio del servicio
            <input type="number" name="matrix_precio" id="matrix_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="">
          </label>
        </div>
      </div>
      <div class="servicio-precio-wrap servicio-block servicio-block--protecdatos" data-protecdatos-opciones hidden>
        <h4 class="servicios-wrap-titulo">Servicios delegados</h4>
        <div class="servicio-precio-row">
          <label>
            Precio del servicio
            <input type="number" name="protecdatos_precio" id="protecdatos_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="">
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
            <input type="number" name="sispla_sa_precio" id="sispla_sa_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="">
          </label>
        </div>
        <div class="sispla-campo-row sispla-campo-row--full">
          <label>
            Precio SISPLA
            <input type="number" name="sispla_precio" id="sispla_precio" min="0" max="9999" step="0.01" placeholder="$0.00" value="" readonly disabled data-sispla-precio-locked>
          </label>
        </div>
      </div>
    </div>
  </div>
  <label class="col-span-2">
    Representante legal
    <?= isset($errors['representante_legal_nombre']) ? '<small class="text-error">' . htmlspecialchars($errors['representante_legal_nombre'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="representante_legal_nombre"
      required
      placeholder="Ej.: María Pérez"
      value="<?= htmlspecialchars((string)$val('representante_legal_nombre'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label>
    Cédula / RUC representante
    <?= isset($errors['representante_legal_cedula']) ? '<small class="text-error">' . htmlspecialchars($errors['representante_legal_cedula'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="representante_legal_cedula"
      inputmode="numeric"
      pattern="^\d{10,13}$"
      minlength="10"
      maxlength="13"
      required
      placeholder="Ej.: 1712345678"
      value="<?= htmlspecialchars((string)$val('representante_legal_cedula'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label>
    Celular representante
    <?= isset($errors['representante_legal_celular']) ? '<small class="text-error">' . htmlspecialchars($errors['representante_legal_celular'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="representante_legal_celular"
      inputmode="numeric"
      pattern="^\d{10}$"
      minlength="10"
      maxlength="10"
      required
      placeholder="Ej.: 0998765432"
      value="<?= htmlspecialchars((string)$val('representante_legal_celular'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label class="col-span-2">
    Correo representante
    <?= isset($errors['representante_legal_correo']) ? '<small class="text-error">' . htmlspecialchars($errors['representante_legal_correo'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="email"
      name="representante_legal_correo"
      required
      placeholder="Ej.: representante@empresa.ec"
      value="<?= htmlspecialchars((string)$val('representante_legal_correo'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label>
    Oficial de Cumplimiento
    <input
      type="text"
      name="oficial_cumplimiento_nombre"
      placeholder="Ej.: Juan García"
      value="<?= htmlspecialchars((string)$val('oficial_cumplimiento_nombre'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label>
    Teléfono fijo
    <?= isset($errors['telefono_fijo']) ? '<small class="text-error">' . htmlspecialchars($errors['telefono_fijo'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="telefono_fijo"
      inputmode="numeric"
      pattern="^\d{7,10}$"
      minlength="7"
      maxlength="10"
      required
      placeholder="Ej.: 022345678"
      value="<?= htmlspecialchars((string)$val('telefono_fijo'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label>
    Celular
    <?= isset($errors['telefono_movil']) ? '<small class="text-error">' . htmlspecialchars($errors['telefono_movil'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="telefono_movil"
      inputmode="numeric"
      pattern="^\d{10}$"
      minlength="10"
      maxlength="10"
      required
      placeholder="Ej.: 0998765432"
      value="<?= htmlspecialchars((string)$val('telefono_movil'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label class="col-span-2">
    Correo empresarial
    <?= isset($errors['correo_empresarial']) ? '<small class="text-error">' . htmlspecialchars($errors['correo_empresarial'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="email"
      name="correo_empresarial"
      required
      placeholder="Ej.: empresa@organizacion.ec"
      value="<?= htmlspecialchars((string)$correoEmpresarial, ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <div class="grid-2 col-span-2 ent-form__row">
    <label>
      Provincia
      <?= isset($errors['provincia_id']) ? '<small class="text-error">' . htmlspecialchars($errors['provincia_id'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
      <select id="provincia_id" name="provincia_id" class="select" data-cantones-url="/shared/cantones" data-canton-selected="<?= $cantSel ?>" required>
        <option value="">-- Seleccione --</option>
        <?php foreach ($provincias as $provincia): ?>
          <?php $pid = (int)($provincia['id'] ?? 0); ?>
          <option value="<?= $pid ?>" <?= $pid === $provSel ? 'selected' : '' ?>>
            <?= htmlspecialchars((string)($provincia['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      Cantón
      <?= isset($errors['canton_id']) ? '<small class="text-error">' . htmlspecialchars($errors['canton_id'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
      <select id="canton_id" name="canton_id" class="select" data-selected="<?= $cantSel ?>" required>
        <option value="">-- Seleccione --</option>
        <?php foreach ($cantones as $canton): ?>
          <?php $cid = (int)($canton['id'] ?? 0); ?>
          <option value="<?= $cid ?>" <?= $cid === $cantSel ? 'selected' : '' ?>>
            <?= htmlspecialchars((string)($canton['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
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
      placeholder="Ej.: Av. Principal y Calle Secundaria, Edificio Torres, Piso 3"><?= htmlspecialchars((string)$val('direccion'), ENT_QUOTES, 'UTF-8') ?></textarea>
  </label>
  <label class="col-span-2">
    Core Financiero que usan actualmente
    <?= isset($errors['core_financiero_actual']) ? '<small class="text-error">' . htmlspecialchars($errors['core_financiero_actual'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    <input
      type="text"
      name="core_financiero_actual"
      maxlength="150"
      placeholder="Ej.: FITBANK, Cobis, Bantotal, etc."
      value="<?= htmlspecialchars((string)$val('core_financiero_actual'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
</div>