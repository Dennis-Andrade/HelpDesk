<?php
declare(strict_types=1);
$errors = is_array($errors ?? null) ? $errors : [];
$item   = is_array($item ?? null) ? $item : [];
$old    = is_array($old ?? null) ? $old : [];
$provincias = is_array($provincias ?? null) ? $provincias : [];
$cantones   = is_array($cantones ?? null) ? $cantones : [];
$servicios  = is_array($servicios ?? null) ? $servicios : [];
$segmentosData = is_array($segmentos ?? null) ? $segmentos : [];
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
$productosActual = $item['servicios'] ?? $old['productos_ofertados'] ?? $old['servicios'] ?? [];
if (!is_array($productosActual)) {
  $productosActual = [];
}
$segmentoActual = (string)$val('id_segmento', '');
$segmentOptions = ['' => '-- N/A --'];
if (!empty($segmentosData)) {
  $segmentOptions = ['' => '-- N/A --'];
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
    ''  => '-- N/A --',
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
$noFinancieros = ['sujeto_natural', 'sujeto_juridico'];
$tipoBase = 'sujeto_financiero';
$tipoFin = 'cooperativa';
$tipoNo = 'sujeto_natural';
if (in_array($tipoRaw, $financieros, true)) {
  $tipoBase = 'sujeto_financiero';
  $tipoFin = $tipoRaw;
} elseif (in_array($tipoRaw, $noFinancieros, true)) {
  $tipoBase = 'sujeto_no_financiero';
  $tipoNo = $tipoRaw;
} elseif ($tipoRaw === 'sujeto_financiero') {
  $tipoBase = 'sujeto_financiero';
  $tipoFin = 'cooperativa';
} elseif ($tipoRaw === 'sujeto_no_financiero') {
  $tipoBase = 'sujeto_no_financiero';
  $tipoNo = 'sujeto_natural';
}
$tipoEntidadValue = $tipoBase === 'sujeto_no_financiero' ? $tipoNo : $tipoFin;
$segmentoVisible = $tipoBase === 'sujeto_financiero' && $tipoFin === 'cooperativa';
$grupoTipos = ['caja_ahorros', 'banca_segundo_piso'];
$grupoVisible = $tipoBase === 'sujeto_financiero' && in_array($tipoFin, $grupoTipos, true);
$actividadVisible = $tipoBase === 'sujeto_no_financiero' && $tipoNo === 'sujeto_juridico';
$grupoActual = (string)$val('grupo_entidad', '');
$grupoOptions = [];
if ($grupoVisible) {
  if ($tipoFin === 'banca_segundo_piso') {
    $grupoOptions = ['1' => 'Grupo 1', '2' => 'Grupo 2'];
  } elseif ($tipoFin === 'caja_ahorros') {
    $grupoOptions = ['1' => 'Grupo 1', '2' => 'Grupo 2', '3' => 'Grupo 3'];
  }
}
$actividadActual = (int)($item['actividad_economica_id'] ?? $old['actividad_economica_id'] ?? 0);
$entornoActual = (string)($item['entorno_instalacion'] ?? $old['entorno_instalacion'] ?? '');
$entornosInstalacion = [
    ''                 => '-- Seleccione --',
    'servidores'       => 'Servidores',
    'computadora'      => 'Computadora',
    'maquina_virtual'  => 'Máquina Virtual'
];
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
      ''          => '-- Ninguna --',
      'FECOAC'    => 'FECOAC',
      'UPROCACH'  => 'UPROCACH',
      'UCACNOR'   => 'UCACNOR',
      'VIP G'     => 'VIP G'
  ];
}
$emailHasError   = isset($errors['email']);
$emailCssClass   = $emailHasError ? 'is-invalid' : '';
$direccionCalleError = isset($errors['direccion_calle']) ? (string)$errors['direccion_calle'] : null;
$direccionInterError = isset($errors['direccion_interseccion']) ? (string)$errors['direccion_interseccion'] : null;
$logoError         = isset($errors['logo']) ? (string)$errors['logo'] : null;
$entornoError      = isset($errors['entorno_instalacion']) ? (string)$errors['entorno_instalacion'] : null;
$redError          = isset($errors['red']) ? (string)$errors['red'] : null;
$logoPath          = null;
$isEditMode        = !empty($item);
$logoOld = isset($old['logo_path']) ? trim((string)$old['logo_path']) : '';
if ($logoOld !== '') {
  $logoPath = $logoOld;
}
if ($logoPath === null && isset($item['logo_path'])) {
  $logoItem = trim((string)$item['logo_path']);
  if ($logoItem !== '') {
    $logoPath = $logoItem;
  }
}
$logoUrl = $logoPath !== null ? '/storage/' . ltrim((string)$logoPath, '/') : null;
$showExistingLogo = $logoUrl !== null;
?>
<div class="ent-form__grid grid grid-2">
  <label class="col-span-2">
    Nombre * <?= isset($errors['nombre']) ? '<small class="text-error">' . $errors['nombre'] . '</small>' : '' ?>
    <input
      type="text"
      name="nombre"
      required
      placeholder="Ej.: COAC del Ecuador"
      value="<?= htmlspecialchars((string)$val('nombre'), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <label class="col-span-2">
    Cédula / RUC (10–13) <?= isset($errors['ruc']) ? '<small class="text-error">' . $errors['ruc'] . '</small>' : '' ?>
    <input
      type="text"
      name="nit"
      inputmode="numeric"
      pattern="^\d{10,13}$"
      minlength="10"
      maxlength="13"
      title="Solo números, entre 10 y 13 dígitos"
      placeholder="Ej.: 1712345678 o 1790012345001"
      value="<?= htmlspecialchars((string)$val('nit', $val('ruc')), ENT_QUOTES, 'UTF-8') ?>">
  </label>
  <div class="col-span-2 ent-logo-field">
    <label class="ent-logo-label" for="ent-logo-input">
      Imagen de la entidad
      <?= $logoError !== null ? '<small class="text-error">' . htmlspecialchars($logoError, ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
    </label>
    <div class="ent-logo-field__body">
      <div class="ent-logo-field__controls">
        <input
          type="file"
          id="ent-logo-input"
          name="logo"
          accept="image/png,image/jpeg,image/webp,image/gif"
          data-logo-input>
        <p class="ent-logo-hint">Se adaptará automáticamente al recuadro visual.</p>
      </div>
      <div class="ent-logo-preview" data-logo-preview<?php if ($logoUrl !== null): ?> data-original-src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>>
        <span class="ent-logo-preview__title">Vista previa</span>
        <div class="ent-logo-preview__frame">
          <img
            alt="Vista previa del logo"
            data-logo-image
            <?php if ($showExistingLogo): ?>
              src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>"
            <?php else: ?>
              src=""
              hidden
            <?php endif; ?>>
          <span class="ent-logo-preview__placeholder" data-logo-placeholder<?php if ($showExistingLogo): ?> hidden<?php endif; ?>>Sin imagen seleccionada</span>
        </div>
      </div>
    </div>
  </div>
  <div class="grid-2 col-span-2 ent-form__row">
    <label>
      Teléfono fijo <?= isset($errors['telefono_fijo']) ? '<small class="text-error">' . $errors['telefono_fijo'] . '</small>' : '' ?>
      <input
        type="text"
        name="telefono_fijo"
        inputmode="numeric"
        pattern="^\d{7}$"
        minlength="7"
        maxlength="7"
        title="Solo números, 7 dígitos"
        placeholder="Ej.: 022345678"
        value="<?= htmlspecialchars((string)$val('telefono_fijo', $val('telefono_fijo_1')), ENT_QUOTES, 'UTF-8') ?>">
    </label>
    <label>
      Celular <?= isset($errors['telefono_movil']) ? '<small class="text-error">' . $errors['telefono_movil'] . '</small>' : '' ?>
      <input
        type="text"
        name="telefono_movil"
        inputmode="numeric"
        pattern="^\d{10}$"
        minlength="10"
        maxlength="10"
        title="Solo números, 10 dígitos"
        placeholder="Ej.: 0998765432"
        value="<?= htmlspecialchars((string)$val('telefono_movil'), ENT_QUOTES, 'UTF-8') ?>">
    </label>
  </div>
  <label class="col-span-2">
    Correo electrónico (opcional) <?= $emailHasError ? '<small class="text-error">' . $errors['email'] . '</small>' : '' ?>
    <input
      type="email"
      name="email"
      required
      placeholder="Ej.: contacto@coac.ec"
      value="<?= htmlspecialchars((string)$val('email'), ENT_QUOTES, 'UTF-8') ?>"
      class="<?= $emailCssClass ?>"
      aria-invalid="<?= $emailHasError ? 'true' : 'false' ?>">
  </label>
  <div class="grid-2 col-span-2 ent-form__row">
    <label>
      Provincia
      <select
        id="provincia_id"
        name="provincia_id"
        class="select"
        data-cantones-url="/shared/cantones">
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
      <select id="canton_id" name="canton_id" class="select">
        <option value="">-- Seleccione --</option>
        <?php foreach ($cantones as $canton): ?>
          <?php $cid = (int)($canton['id'] ?? 0); ?>
          <option value="<?= $cid ?>" <?= $cid === $cantSel ? 'selected' : '' ?>>
            <?= htmlspecialchars((string)($canton['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      Calle principal
      <?php if ($direccionCalleError !== null): ?><small class="text-error"><?= htmlspecialchars($direccionCalleError, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
      <input
        type="text"
        name="direccion_calle"
        maxlength="255"
        placeholder="Ej.: Av. Amazonas"
        value="<?= htmlspecialchars((string)$val('direccion_calle'), ENT_QUOTES, 'UTF-8') ?>">
    </label>
    <label>
      Intersección o referencia
      <?php if ($direccionInterError !== null): ?><small class="text-error"><?= htmlspecialchars($direccionInterError, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
      <input
        type="text"
        name="direccion_interseccion"
        maxlength="255"
        placeholder="Ej.: y Juan León Mera"
        value="<?= htmlspecialchars((string)$val('direccion_interseccion'), ENT_QUOTES, 'UTF-8') ?>">
    </label>
    <div class="ent-form__row ent-form__row--triple col-span-2">
      <label>
        Tipo de entidad
        <select id="tipo_entidad_base" name="tipo_entidad_base" class="select">
          <option value="sujeto_financiero" <?= $tipoBase === 'sujeto_financiero' ? 'selected' : '' ?>>Financiero</option>
          <option value="sujeto_no_financiero" <?= $tipoBase === 'sujeto_no_financiero' ? 'selected' : '' ?>>No Financiero</option>
        </select>
      </label>
      <div id="tipo_financiero_wrap" class="ent-form__label-wrap"<?= $tipoBase === 'sujeto_financiero' ? '' : ' style="display:none;"' ?>>
        <label>
          <span>Tipo de sujeto financiero</span>
          <select id="tipo_entidad_financiero" name="tipo_entidad_financiero" class="select">
            <option value="cooperativa" <?= $tipoFin === 'cooperativa' ? 'selected' : '' ?>>Cooperativa</option>
            <option value="mutualista" <?= $tipoFin === 'mutualista' ? 'selected' : '' ?>>Mutualista</option>
            <option value="caja_ahorros" <?= $tipoFin === 'caja_ahorros' ? 'selected' : '' ?>>Caja de ahorro y crédito</option>
            <option value="banca_segundo_piso" <?= $tipoFin === 'banca_segundo_piso' ? 'selected' : '' ?>>Banca de segundo piso</option>
            <option value="casa_valores" <?= $tipoFin === 'casa_valores' ? 'selected' : '' ?>>Casa de valores</option>
          </select>
        </label>
      </div>
      <div id="tipo_no_financiero_wrap" class="ent-form__label-wrap"<?= $tipoBase === 'sujeto_no_financiero' ? '' : ' style="display:none;"' ?>>
        <label>
          <span>Tipo de sujeto no financiero</span>
          <select id="tipo_entidad_no_financiero" name="tipo_entidad_no_financiero" class="select">
            <option value="sujeto_natural" <?= $tipoNo === 'sujeto_natural' ? 'selected' : '' ?>>Persona natural</option>
            <option value="sujeto_juridico" <?= $tipoNo === 'sujeto_juridico' ? 'selected' : '' ?>>Persona jurídica</option>
          </select>
        </label>
      </div>
      <div id="segmento_wrap" class="ent-form__label-wrap"<?= $segmentoVisible ? '' : ' style="display:none;"' ?>>
        <label>
          <span>Segmento</span>
          <select name="id_segmento" class="select">
            <?php foreach ($segmentOptions as $valor => $label): ?>
              <option value="<?= htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8') ?>" <?= $segmentoActual === (string)$valor ? 'selected' : '' ?>>
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div id="grupo_wrap" class="ent-form__label-wrap"<?= $grupoVisible ? '' : ' style="display:none;"' ?>>
        <label>
          <span>Grupo <?= isset($errors['grupo_entidad']) ? '<small class="text-error">' . htmlspecialchars($errors['grupo_entidad'], ENT_QUOTES, 'UTF-8') . '</small>' : '' ?></span>
          <select name="grupo_entidad" class="select">
            <option value="">-- N/A --</option>
            <?php foreach ($grupoOptions as $valor => $label): ?>
              <option value="<?= htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8') ?>" <?= (string)$valor === $grupoActual ? 'selected' : '' ?>>
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <input type="hidden" id="tipo_entidad" name="tipo_entidad" value="<?= htmlspecialchars($tipoEntidadValue, ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="col-span-2" id="actividad_wrap"<?= $actividadVisible ? '' : ' style="display:none;"' ?>>
      <?php $actividadNueva = (string)$val('actividad_economica_nueva'); ?>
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
            <input type="text" name="actividad_economica_nueva" id="actividad_economica_nueva" class="select" value="<?= htmlspecialchars($actividadNueva, ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
          </label>
          <div class="actividad-nueva-actions">
            <button type="button" class="btn-guardar-actividad" data-action="actividad-guardar">Guardar actividad</button>
            <button type="button" class="btn-cancelar-actividad" data-action="actividad-cancelar">Cancelar</button>
          </div>
          <small id="actividad_nueva_feedback" class="actividad-feedback" style="display:none;"></small>
        </div>
      </div>
    </div>
    <label class="col-span-2">
      Entorno
      <?= $entornoError !== null ? '<small class="text-error">' . htmlspecialchars($entornoError, ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
      <select name="entorno_instalacion" class="select">
        <?php foreach ($entornosInstalacion as $valor => $etiqueta): ?>
          <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>" <?= $valor === $entornoActual ? 'selected' : '' ?>>
            <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <div class="col-span-2" id="red_wrap"<?= $segmentoVisible ? '' : ' style="display:none;"' ?>>
    <div class="actividad-economica-container">
      <div id="red_select_wrap">
        <label>
          Red (solo para cooperativas)
          <?= $redError !== null ? '<small class="text-error">' . htmlspecialchars($redError, ENT_QUOTES, 'UTF-8') . '</small>' : '' ?>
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
          <input type="text" id="red_nueva" name="red_nueva" class="select" maxlength="60" placeholder="Ej.: VIP G" value="">
        </label>
        <div class="actividad-nueva-actions">
          <button type="button" class="btn-guardar-actividad" data-action="red-guardar">Guardar red</button>
          <button type="button" class="btn-cancelar-actividad" data-action="red-cancelar">Cancelar</button>
        </div>
        <small id="red_nueva_feedback" class="actividad-feedback" style="display:none;"></small>
      </div>
    </div>
  </div>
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
<script>
  (function() {
    var script = document.currentScript || null;
    if (!script) {
      return;
    }
    var form = script.closest('form');
    if (!form) {
      return;
    }
    var onlyDigits = function(event) {
      var element = event.target;
      var max = element.getAttribute('maxlength');
      var value = element.value.replace(/\D+/g, '');
      if (max && /^\d+$/.test(max)) {
        value = value.slice(0, parseInt(max, 10));
      }
      if (element.value !== value) {
        var pos = element.selectionStart;
        element.value = value;
        if (pos !== null && pos !== undefined) {
          var caret = Math.min(pos - 1, element.value.length);
          element.setSelectionRange(caret, caret);
        }
      }
    };
    var selectors = [
      'input[name="nit"]',
      'input[name="telefono_fijo"]',
      'input[name="telefono_movil"]'
    ];
    var inputs = form.querySelectorAll(selectors.join(','));
    inputs.forEach(function(element) {
      element.setAttribute('inputmode', 'numeric');
      element.setAttribute('autocomplete', 'off');
      element.addEventListener('input', onlyDigits);
      element.addEventListener('paste', function(event) {
        event.preventDefault();
        var text = (event.clipboardData || window.clipboardData).getData('text') || '';
        var clean = text.replace(/\D+/g, '');
        if (document.execCommand) {
          document.execCommand('insertText', false, clean);
        } else {
          var start = element.selectionStart || 0;
          var end = element.selectionEnd || 0;
          var current = element.value;
          element.value = current.slice(0, start) + clean + current.slice(end);
        }
      });
    });
    var allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
    inputs.forEach(function(element) {
      element.addEventListener('keydown', function(event) {
        if (allowed.indexOf(event.key) !== -1) {
          return;
        }
        if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].indexOf(event.key.toLowerCase()) !== -1) {
          return;
        }
        if (/^\d$/.test(event.key)) {
          return;
        }
        event.preventDefault();
      });
    });
    var logoInput = form.querySelector('[data-logo-input]');
    var logoPreview = form.querySelector('[data-logo-preview]');
    var previewImg = logoPreview ? logoPreview.querySelector('[data-logo-image]') : null;
    var previewPlaceholder = logoPreview ? logoPreview.querySelector('[data-logo-placeholder]') : null;
    var originalSrc = logoPreview ? (logoPreview.getAttribute('data-original-src') || '') : '';
    var activeFileSrc = '';
    var showPreview = function(src) {
      if (!logoPreview || !previewImg) { return; }
      if (typeof src === 'string' && src !== '') {
        previewImg.src = src;
      }
      previewImg.removeAttribute('hidden');
      if (previewPlaceholder) {
        previewPlaceholder.setAttribute('hidden', 'true');
      }
    };
    var showPlaceholder = function() {
      if (!logoPreview) { return; }
      if (previewImg) {
        previewImg.setAttribute('hidden', 'true');
        previewImg.src = '';
      }
      if (previewPlaceholder) {
        previewPlaceholder.removeAttribute('hidden');
      }
    };
    var restoreOriginalIfNecessary = function() {
      if (!logoPreview) { return; }
      if (activeFileSrc) {
        showPreview(activeFileSrc);
      } else if (originalSrc) {
        showPreview(originalSrc);
      } else {
        showPlaceholder();
      }
    };
    if (logoInput && logoPreview) {
      logoInput.addEventListener('change', function() {
        var file = logoInput.files && logoInput.files[0] ? logoInput.files[0] : null;
        if (!file) {
          activeFileSrc = '';
          restoreOriginalIfNecessary();
          return;
        }
        if (typeof FileReader === 'undefined') {
          return;
        }
        var reader = new FileReader();
        reader.onload = function(event) {
          var result = event && event.target ? event.target.result : null;
          if (typeof result === 'string') {
            activeFileSrc = result;
            showPreview(result);
          }
        };
        reader.readAsDataURL(file);
      });
    }
    if (logoPreview) {
      if (originalSrc) {
        showPreview(originalSrc);
      } else {
        showPlaceholder();
      }
    }
  })();
</script>