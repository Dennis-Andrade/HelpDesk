<?php
declare(strict_types=1);
if (!function_exists('rrhh_seg_form_h')) {
    function rrhh_seg_form_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$cooperativas = isset($cooperativas) && is_array($cooperativas) ? $cooperativas : [];
$tipos        = isset($tipos) && is_array($tipos) ? $tipos : [];
$canales      = isset($canales) && is_array($canales) ? $canales : [];
$responsables = isset($responsables) && is_array($responsables) ? $responsables : [];
$contactos    = isset($contactos) && is_array($contactos) ? $contactos : [];
$action       = isset($action) ? (string)$action : '/rrhh/seguimiento';
$toast        = isset($toast) && is_array($toast) ? $toast : null;
$currentUserId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
?>
<section class="ent-container ent-form" aria-labelledby="seguimiento-form-title">
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="seguimiento-form-title" class="ent-title">Registrar gestion</h1>
      <p class="ent-toolbar__caption">Documenta la atencion realizada por el equipo de RRHH.</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/rrhh/seguimiento">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= rrhh_seg_form_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= rrhh_seg_form_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <form class="seguimiento-form" method="post" action="<?= rrhh_seg_form_h($action) ?>" enctype="multipart/form-data">
    <div class="seguimiento-form__layout">
      <section class="seguimiento-form__section">
        <p class="seguimiento-form__hints">Completa los campos marcados; el resto se rellenara automaticamente si lo dejas vacio.</p>
        <div class="seguimiento-form__grid">
          <label>Entidad
            <select name="id_cooperativa" required>
              <option value="">Selecciona</option>
              <?php foreach ($cooperativas as $entidad): ?>
                <?php $id = isset($entidad['id']) ? (string)$entidad['id'] : ''; ?>
                <option value="<?= rrhh_seg_form_h($id) ?>"><?= rrhh_seg_form_h($entidad['nombre'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Tipo de actividad
            <select name="tipo" required>
              <option value="">Selecciona</option>
              <?php foreach ($tipos as $tipo): ?>
                <?php $nombre = (string)$tipo; ?>
                <option value="<?= rrhh_seg_form_h($nombre) ?>"><?= rrhh_seg_form_h($nombre) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Responsable
            <select name="responsable_id" required>
              <option value="<?= rrhh_seg_form_h($currentUserId > 0 ? (string)$currentUserId : '') ?>" selected>Usuario actual</option>
              <?php foreach ($responsables as $responsable): ?>
                <?php $id = isset($responsable['id']) ? (string)$responsable['id'] : ''; ?>
                <option value="<?= rrhh_seg_form_h($id) ?>"><?= rrhh_seg_form_h($responsable['nombre'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Canal
            <select name="canal">
              <option value="">Selecciona</option>
              <?php foreach ($canales as $canal): ?>
                <?php $nombre = (string)$canal; ?>
                <option value="<?= rrhh_seg_form_h($nombre) ?>"><?= rrhh_seg_form_h($nombre) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="seguimiento-form__grid">
          <label>Fecha de actividad
            <input type="date" name="fecha_inicio" value="<?= rrhh_seg_form_h(date('Y-m-d')) ?>">
          </label>
          <label>Fecha de cierre
            <input type="date" name="fecha_fin">
          </label>
        </div>
        <label>Descripcion breve
          <textarea name="descripcion" rows="4" placeholder="Describe la gestion realizada para que sea rastreable."></textarea>
          <p class="seguimiento-form__hints">Se agregara un texto por defecto si lo dejas vacio.</p>
        </label>
        <label>Observaciones internas
          <textarea name="observaciones" rows="3" placeholder="Notas para el equipo de RRHH."></textarea>
        </label>
      </section>
      <section class="seguimiento-form__section">
        <p class="seguimiento-form__hints">Activa agregados condicionales segun necesites relacionar tickets o contactos.</p>
        <label>Agregados
          <select name="agregados" data-seguimiento-switch>
            <option value="">Sin agregados</option>
            <option value="tickets">Tickets</option>
            <option value="contactos">Contactos</option>
          </select>
        </label>
        <fieldset class="ticket-fieldset seguimiento-conditional" data-seguimiento-target="tickets">
          <legend>Ticket relacionado</legend>
          <p class="seguimiento-form__hints">Haz clic en "Buscar" y selecciona una solicitud.</p>
          <div class="ticket-fieldset__inline">
            <label>Buscar ticket
              <input
                type="text"
                data-ticket-input
                placeholder="Codigo o asunto"
                autocomplete="off">
            </label>
            <button class="btn btn-outline" type="button" data-ticket-buscar>Buscar</button>
          </div>
          <input type="hidden" name="ticket_id" data-ticket-id>
          <div class="ticket-preview" data-ticket-preview hidden></div>
        </fieldset>
        <fieldset class="contactos-fieldset seguimiento-conditional" data-seguimiento-target="contactos">
          <legend>Contacto relacionado</legend>
          <label>Contacto registrado
            <select name="id_contacto">
              <option value="">Selecciona de la agenda</option>
              <?php foreach ($contactos as $contacto): ?>
                <?php $id = isset($contacto['id']) ? (string)$contacto['id'] : ''; ?>
                <?php $coopId = isset($contacto['id_cooperativa']) ? (string)$contacto['id_cooperativa'] : ''; ?>
                <option value="<?= rrhh_seg_form_h($id) ?>" data-coop="<?= rrhh_seg_form_h($coopId) ?>">
                  <?= rrhh_seg_form_h(($contacto['nombre'] ?? '') . ' - ' . ($contacto['cooperativa'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <p class="contactos-fieldset__hint">Selecciona un contacto existente filtrado por entidad.</p>
        </fieldset>
        <label>Adjuntar archivo
          <input type="file" name="adjunto" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png">
          <small>Maximo 8 MB. (opcional)</small>
        </label>
      </section>
    </div>
    <div class="seguimiento-form__actions">
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar
      </button>
      <a class="btn btn-outline" href="/rrhh/seguimiento">Cancelar</a>
    </div>
  </form>
</section>