<?php
if (!function_exists('cump_ticket_form_h')) {
    function cump_ticket_form_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$item              = is_array($item ?? null) ? $item : [];
$categorias        = is_array($categorias ?? null) ? $categorias : [];
$cooperativas      = is_array($cooperativas ?? null) ? $cooperativas : [];
$responsables      = is_array($responsables ?? null) ? $responsables : [];
$reportantes       = is_array($reportantes ?? null) ? $reportantes : [];
$prioridades       = is_array($prioridades ?? null) ? $prioridades : [];
$estados           = is_array($estados ?? null) ? $estados : [];
$departamentos     = is_array($departamentos ?? null) ? $departamentos : [];
$tiposDepartamento = is_array($tiposDepartamento ?? null) ? $tiposDepartamento : [];
$options           = is_array($options ?? null) ? $options : [];
$locks             = isset($options['locks']) && is_array($options['locks']) ? $options['locks'] : [];
$lockApertura      = !empty($locks['fecha_apertura']);
$lockEstado        = !empty($locks['estado']);
$value = static function (string $key, $default = null) use ($item) {
    return array_key_exists($key, $item) ? $item[$key] : $default;
};
$selectedCooperativa = (int)$value('id_cooperativa', 0);
$selectedReporta     = (int)$value('id_usuario_reporta', 0);
$selectedPrioridad   = (string)$value('prioridad', 'Medio');
$selectedEstado      = (string)$value('estado', 'Abierto');
$selectedCategoria   = (string)$value('categoria', '');
$selectedResponsable = (int)$value('responsable_id', 0);
$destinoDepto        = (int)$value('destino_departamento_id', 0);
$destinoTipo         = (int)$value('destino_tipo_id', 0);
$fechaApertura       = (string)$value('fecha_apertura', date('Y-m-d\TH:i'));
$asunto              = (string)$value('asunto', '');
$descripcion         = (string)$value('descripcion', '');
$observaciones       = (string)$value('observaciones', '');
$formContext         = isset($options['contexto']) ? (string)$options['contexto'] : ($destinoDepto > 0 ? 'externo' : 'interno');
$formContext         = in_array($formContext, ['interno', 'externo'], true) ? $formContext : 'interno';
$tiposJson           = json_encode($tiposDepartamento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$tiposJson           = $tiposJson !== false ? $tiposJson : '{}';
$selectedDestinoTipos = $destinoDepto > 0 && isset($tiposDepartamento[$destinoDepto])
    ? $tiposDepartamento[$destinoDepto]
    : [];
$showExternal = $formContext === 'externo';
$cumplimientoDeptoId = 4;
$tiposCumplimiento = isset($tiposDepartamento[$cumplimientoDeptoId]) ? $tiposDepartamento[$cumplimientoDeptoId] : [];
?>
<div
  class="ticket-form"
  data-ticket-context="<?= cump_ticket_form_h($formContext) ?>"
  data-ticket-types='<?= cump_ticket_form_h($tiposJson) ?>'>
  <div class="ticket-form__tabs" role="tablist">
    <button
      class="ticket-form__tab<?= $formContext === 'interno' ? ' is-active' : '' ?>"
      type="button"
      role="tab"
      data-ticket-tab="interno"
      aria-selected="<?= $formContext === 'interno' ? 'true' : 'false' ?>">
      Gestión propia
    </button>
    <button
      class="ticket-form__tab<?= $formContext === 'externo' ? ' is-active' : '' ?>"
      type="button"
      role="tab"
      data-ticket-tab="externo"
      aria-selected="<?= $formContext === 'externo' ? 'true' : 'false' ?>">
      Derivar a otro módulo
    </button>
  </div>
  <input type="hidden" name="contexto" value="<?= cump_ticket_form_h($formContext) ?>" data-ticket-context-input>
  <div class="form-grid ticket-form__grid">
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
        required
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
            <?= cump_ticket_form_h($valor) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label for="ticket-estado">Estado</label>
      <select
        id="ticket-estado"
        name="estado"
        required
        class="select"
        <?= $lockEstado ? 'disabled aria-disabled="true"' : '' ?>>
        <option value="">Selecciona un estado</option>
        <?php foreach ($estados as $estado): ?>
          <?php
            $valor = is_string($estado) ? $estado : '';
            if ($valor === '') { continue; }
          ?>
          <option value="<?= cump_ticket_form_h($valor) ?>" <?= $valor === $selectedEstado ? 'selected' : '' ?>>
            <?= cump_ticket_form_h($valor) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if ($lockEstado): ?>
        <input type="hidden" name="estado" value="<?= cump_ticket_form_h($selectedEstado) ?>">
      <?php endif; ?>
    </div>
    <div class="form-field" data-ticket-internal-field <?= $showExternal ? 'hidden' : '' ?>>
      <label for="ticket-categoria">Tipo de solicitud</label>
      <select
        id="ticket-categoria"
        name="categoria"
        class="select"
        <?= $showExternal ? 'disabled' : 'required' ?>>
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
    <div class="form-field" data-ticket-internal-field <?= $showExternal ? 'hidden' : '' ?>>
      <label for="ticket-responsable">Responsable</label>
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
    <div class="form-field" data-ticket-external-field <?= $showExternal ? '' : 'hidden' ?>>
      <label for="ticket-destino-departamento">Departamento de destino</label>
      <select
        id="ticket-destino-departamento"
        name="destino_departamento_id"
        class="select"
        data-ticket-destino
        <?= $showExternal ? 'required' : 'disabled' ?>>
        <option value="">Selecciona un departamento</option>
        <?php foreach ($departamentos as $departamento): ?>
          <?php
            $id = isset($departamento['id']) ? (int)$departamento['id'] : 0;
            $nombre = isset($departamento['nombre']) ? (string)$departamento['nombre'] : '';
            $clave = isset($departamento['clave']) ? (string)$departamento['clave'] : '';
          ?>
          <?php if ($id < 1 || $nombre === '') { continue; } ?>
          <option value="<?= $id ?>" <?= $id === $destinoDepto ? 'selected' : '' ?>>
            <?= cump_ticket_form_h($nombre) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field" data-ticket-external-field <?= $showExternal ? '' : 'hidden' ?>>
      <label for="ticket-destino-tipo">Categoría según departamento</label>
      <select
        id="ticket-destino-tipo"
        name="destino_tipo_id"
        class="select"
        data-ticket-destino-tipo
        <?= $showExternal ? 'required' : 'disabled' ?>>
        <option value="">Selecciona una categoría</option>
        <?php foreach ($selectedDestinoTipos as $tipo): ?>
          <?php
            $id = isset($tipo['id']) ? (int)$tipo['id'] : 0;
            $nombre = isset($tipo['nombre']) ? (string)$tipo['nombre'] : '';
          ?>
          <?php if ($id < 1 || $nombre === '') { continue; } ?>
          <option value="<?= $id ?>" <?= $id === $destinoTipo ? 'selected' : '' ?>>
            <?= cump_ticket_form_h($nombre) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label for="ticket-reporta">Reportado por</label>
      <select id="ticket-reporta" name="id_usuario_reporta" class="select">
        <option value="">Usar usuario actual</option>
        <?php foreach ($reportantes as $usuario): ?>
          <?php
            $id = isset($usuario['id']) ? (int)$usuario['id'] : 0;
            $nombre = isset($usuario['nombre']) ? (string)$usuario['nombre'] : '';
            if ($id < 1) { continue; }
          ?>
          <option value="<?= $id ?>" <?= $id === $selectedReporta ? 'selected' : '' ?>>
            <?= cump_ticket_form_h($nombre) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label for="ticket-fecha-apertura">Fecha de apertura</label>
      <input
        id="ticket-fecha-apertura"
        type="datetime-local"
        name="fecha_apertura"
        required
        value="<?= cump_ticket_form_h($fechaApertura !== '' ? date('Y-m-d\TH:i', strtotime($fechaApertura)) : date('Y-m-d\TH:i')) ?>"
        <?= $lockApertura ? 'disabled aria-disabled="true"' : '' ?>>
      <?php if ($lockApertura): ?>
        <input type="hidden" name="fecha_apertura" value="<?= cump_ticket_form_h($fechaApertura) ?>">
      <?php endif; ?>
    </div>
    <div class="form-field form-field--full" data-ticket-external-field <?= $showExternal ? '' : 'hidden' ?>>
      <label for="ticket-observaciones">Observaciones</label>
      <textarea
        id="ticket-observaciones"
        name="observaciones"
        rows="3"
        maxlength="500"
        placeholder="Observaciones adicionales sobre la derivación (opcional)"><?= cump_ticket_form_h($observaciones) ?></textarea>
    </div>
    <div class="form-field form-field--full" data-ticket-external-field <?= $showExternal ? '' : 'hidden' ?>>
      <p class="ticket-form__external-hint">
        <span class="material-symbols-outlined" aria-hidden="true">info</span>
        Al derivar a otro módulo, se creará una solicitud de asistencia que será visible para el departamento seleccionado. Los campos de destino permiten especificar el tipo de soporte requerido.
      </p>
    </div>
  </div>
</div>