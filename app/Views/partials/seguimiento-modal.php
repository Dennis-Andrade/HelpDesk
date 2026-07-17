<?php
declare(strict_types=1);

if (!function_exists('seg_modal_h')) {
    function seg_modal_h($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$cooperativas = isset($cooperativas) && is_array($cooperativas) ? $cooperativas : [];
$tipos = isset($tipos) && is_array($tipos) ? $tipos : [];
$canales = isset($canales) && is_array($canales) ? $canales : [];
$responsables = isset($responsables) && is_array($responsables) ? $responsables : [];
$moduleRoute = isset($moduleRoute) ? (string)$moduleRoute : '';
?>

<!-- Modal de Detalle de Seguimiento - NUEVO (sin bug de apertura automática) -->
<dialog
  id="seguimiento-detail-modal"
  class="ent-modal seguimiento-detail-modal"
  aria-labelledby="seguimiento-detail-title"
  style="display: none;">

  <div class="ent-modal__header">
    <h2 id="seguimiento-detail-title">Detalle de Gestión</h2>
    <button type="button" class="ent-modal__close" data-action="seguimiento-close" aria-label="Cerrar">
      <span class="material-symbols-outlined" aria-hidden="true">close</span>
    </button>
  </div>

  <div class="ent-modal__body">
    <!-- MODO VISTA -->
    <div id="seguimiento-view-mode">
      <div class="seguimiento-detail__grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; grid-auto-rows: minmax(80px, auto);">
        <div class="seguimiento-detail__field">
          <label>Entidad:</label>
          <p id="view-cooperativa">—</p>
        </div>
        <div class="seguimiento-detail__field">
          <label>Tipo:</label>
          <p id="view-tipo">—</p>
        </div>
        <div class="seguimiento-detail__field">
          <label>Canal:</label>
          <p id="view-canal">—</p>
        </div>
        <div class="seguimiento-detail__field">
          <label>Responsable:</label>
          <p id="view-responsable">—</p>
        </div>
        <div class="seguimiento-detail__field">
          <label>Fecha de inicio:</label>
          <p id="view-fecha-inicio">—</p>
        </div>
        <div class="seguimiento-detail__field">
          <label>Fecha de fin:</label>
          <p id="view-fecha-fin">—</p>
        </div>
        <div class="seguimiento-detail__field">
          <label>Ticket:</label>
          <p id="view-ticket">—</p>
        </div>
        <div class="seguimiento-detail__field">
          <label>Archivo adjunto:</label>
          <p id="view-archivo">—</p>
        </div>
      </div>
      <div class="seguimiento-detail__field" style="margin-top: 1.5rem; grid-column: 1 / -1;">
        <label>Descripción:</label>
        <p id="view-descripcion">—</p>
      </div>
      <div class="seguimiento-detail__field" style="margin-top: 1rem; grid-column: 1 / -1;">
        <label>Observaciones:</label>
        <p id="view-observaciones">—</p>
      </div>
    </div>

    <!-- MODO EDICIÓN -->
    <div id="seguimiento-edit-mode" style="display: none;">
      <form
        id="seguimiento-edit-form"
        method="post"
        action=""
        enctype="multipart/form-data">

        <input type="hidden" name="redirect_to" value="">

        <div class="form-grid">
          <div class="form-field">
            <label for="edit-id-cooperativa">Entidad <span class="required">*</span></label>
            <select id="edit-id-cooperativa" name="id_cooperativa" required class="select">
              <option value="">Selecciona una entidad</option>
              <?php foreach ($cooperativas as $entidad): ?>
                <option value="<?= seg_modal_h((string)($entidad['id'] ?? '')) ?>">
                  <?= seg_modal_h($entidad['nombre'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label for="edit-tipo">Tipo <span class="required">*</span></label>
            <select id="edit-tipo" name="tipo" required class="select">
              <option value="">Selecciona un tipo</option>
              <?php foreach ($tipos as $tipo): ?>
                <option value="<?= seg_modal_h((string)$tipo) ?>">
                  <?= seg_modal_h((string)$tipo) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label for="edit-canal">Canal</label>
            <select id="edit-canal" name="canal" class="select">
              <option value="">Selecciona un canal</option>
              <?php foreach ($canales as $canal): ?>
                <option value="<?= seg_modal_h((string)$canal) ?>">
                  <?= seg_modal_h((string)$canal) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label for="edit-responsable-id">Responsable</label>
            <select id="edit-responsable-id" name="responsable_id" class="select">
              <option value="">Sin asignar</option>
              <?php foreach ($responsables as $resp): ?>
                <option value="<?= seg_modal_h((string)($resp['id'] ?? '')) ?>">
                  <?= seg_modal_h($resp['nombre'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-field">
            <label for="edit-fecha-inicio">Fecha de inicio <span class="required">*</span></label>
            <input id="edit-fecha-inicio" type="date" name="fecha_inicio" required>
          </div>

          <div class="form-field">
            <label for="edit-fecha-fin">Fecha de fin</label>
            <input id="edit-fecha-fin" type="date" name="fecha_fin">
          </div>

          <div class="form-field">
            <label for="edit-ticket-id">Ticket ID</label>
            <input id="edit-ticket-id" type="number" name="ticket_id" placeholder="ID del ticket (opcional)">
          </div>

          <div class="form-field">
            <label for="edit-adjunto">Adjuntar archivo (opcional)</label>
            <input id="edit-adjunto" type="file" name="adjunto" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png">
            <small class="form-hint">Máximo 8 MB</small>
          </div>
        </div>

        <div class="form-field" style="margin-top: 1rem;">
          <label for="edit-descripcion">Descripción <span class="required">*</span></label>
          <textarea
            id="edit-descripcion"
            name="descripcion"
            rows="4"
            required
            maxlength="500"
            placeholder="Describe la gestión realizada..."></textarea>
        </div>

        <div class="form-field" style="margin-top: 1rem;">
          <label for="edit-observaciones">Observaciones</label>
          <textarea
            id="edit-observaciones"
            name="observaciones"
            rows="3"
            maxlength="500"
            placeholder="Información adicional o comentarios..."></textarea>
        </div>
      </form>
    </div>
  </div>

  <div class="ent-modal__footer">
    <button id="seguimiento-edit-btn" type="button" class="btn btn-primary">
      <span class="material-symbols-outlined" aria-hidden="true">edit</span>
      Editar
    </button>
    <button id="seguimiento-delete-btn" type="button" class="btn btn-danger" data-action="seguimiento-delete">
      <span class="material-symbols-outlined" aria-hidden="true">delete</span>
      Eliminar
    </button>
    <button id="seguimiento-cancel-btn" type="button" class="btn btn-outline" style="display: none;">Cancelar</button>
    <button id="seguimiento-save-btn" type="submit" form="seguimiento-edit-form" class="btn btn-primary" style="display: none;">
      <span class="material-symbols-outlined" aria-hidden="true">save</span>
      Guardar cambios
    </button>
  </div>
</dialog>
