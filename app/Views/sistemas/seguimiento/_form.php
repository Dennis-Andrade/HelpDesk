<?php
if (!function_exists('sseg_form_h')) {
    function sseg_form_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$errors       = is_array($errors ?? null) ? $errors : [];
$old          = is_array($old ?? null) ? $old : [];
$cooperativas  = is_array($cooperativas ?? null) ? $cooperativas : [];
$tipos         = is_array($tipos ?? null) ? $tipos : [];
$responsables  = is_array($responsables ?? null) ? $responsables : [];
$currentUserId = isset($currentUserId) ? (int)$currentUserId : 0;
$value = static function (string $key, $default = null) use ($old) {
    if (array_key_exists($key, $old)) {
        return $old[$key];
    }
    return $default;
};
$selectedEntidad      = (int)$value('id_cooperativa', 0);
$selectedResponsable  = (int)$value('responsable_id', $currentUserId);
$selectedTipo         = (string)$value('tipo', '');
$selectedTicketId     = (int)$value('ticket_id', 0);
$selectedTicketCodigo = (string)$value('ticket_codigo', '');
?>
<div class="form-grid">
  <div class="form-field">
    <label for="seguimiento-entidad">Entidad *</label>
    <select
      id="seguimiento-entidad"
      name="id_cooperativa"
      required
      class="select">
      <option value="">Seleccione</option>
      <?php foreach ($cooperativas as $entidad): ?>
        <?php $id = (int)($entidad['id'] ?? 0); ?>
        <option value="<?= $id ?>" <?= $id === $selectedEntidad ? 'selected' : '' ?>>
          <?= sseg_form_h($entidad['nombre'] ?? '') ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-field">
    <label for="seguimiento-responsable">Responsable *</label>
    <select id="seguimiento-responsable" name="responsable_id" class="select" required>
      <option value="">Seleccione</option>
      <?php foreach ($responsables as $responsable): ?>
        <?php $id = (int)($responsable['id'] ?? 0); ?>
        <option value="<?= $id ?>" <?= $id === $selectedResponsable ? 'selected' : '' ?>>
          <?= sseg_form_h($responsable['nombre'] ?? '') ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-field">
    <label for="seguimiento-fecha-inicio">Fecha de gestión *</label>
    <input
      id="seguimiento-fecha-inicio"
      type="date"
      name="fecha_inicio"
      required
      value="<?= sseg_form_h((string)$value('fecha_inicio', date('Y-m-d'))) ?>">
  </div>
  <div class="form-field">
    <label for="seguimiento-fecha-fin">Fecha de cierre</label>
    <input
      id="seguimiento-fecha-fin"
      type="date"
      name="fecha_fin"
      value="<?= sseg_form_h((string)$value('fecha_fin', '')) ?>">
  </div>
  <div class="form-field">
    <label for="seguimiento-tipo">Tipo de gestión *</label>
    <select
      id="seguimiento-tipo"
      name="tipo"
      class="select"
      required
      data-seguimiento-tipo>
      <option value="">Seleccione</option>
      <?php foreach ($tipos as $tipo): ?>
        <?php $nombre = (string)$tipo; ?>
        <option value="<?= sseg_form_h($nombre) ?>" <?= strcasecmp($nombre, $selectedTipo) === 0 ? 'selected' : '' ?>>
          <?= sseg_form_h($nombre) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-field form-field--full" data-ticket-wrapper hidden>
    <label for="seguimiento-ticket">Ticket</label>
    <div class="seguimiento-ticket-field">
      <input
        id="seguimiento-ticket"
        type="text"
        placeholder="Buscar por código o título"
        autocomplete="off"
        value="<?= sseg_form_h($selectedTicketCodigo) ?>"
        data-ticket-input>
      <input type="hidden" name="ticket_id" value="<?= $selectedTicketId ?>" data-ticket-id>
      <button type="button" class="btn btn-sm btn-outline" data-ticket-buscar>
        <span class="material-symbols-outlined" aria-hidden="true">travel_explore</span>
        Buscar
      </button>
    </div>
    <p class="form-hint">Escribe al menos 3 caracteres para buscar tickets existentes.</p>
    <div class="seguimiento-ticket-preview" data-ticket-preview hidden></div>
  </div>
  <div class="form-field form-field--full">
    <label for="seguimiento-descripcion">Detalle *</label>
    <textarea
      id="seguimiento-descripcion"
      name="descripcion"
      rows="5"
      required
      placeholder="Describe la gestión realizada, acuerdos y pasos a seguir."><?= sseg_form_h((string)$value('descripcion', '')) ?></textarea>
  </div>
  <div class="form-field form-field--full">
    <label for="seguimiento-observaciones">Observaciones</label>
    <textarea
      id="seguimiento-observaciones"
      name="observaciones"
      rows="3"
      placeholder="Notas adicionales, compromisos o pendientes."><?= sseg_form_h((string)$value('observaciones', '')) ?></textarea>
  </div>
</div>