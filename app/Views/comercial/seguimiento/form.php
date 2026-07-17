<?php
declare(strict_types=1);
if (!function_exists('cseg_form_h')) {
    function cseg_form_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$cooperativas = isset($cooperativas) && is_array($cooperativas) ? $cooperativas : [];
$tipos        = isset($tipos) && is_array($tipos) ? $tipos : [];
$canales      = isset($canales) && is_array($canales) ? $canales : [];
$responsables = isset($responsables) && is_array($responsables) ? $responsables : [];
$contactos    = isset($contactos) && is_array($contactos) ? $contactos : [];
$action       = isset($action) ? (string)$action : '/comercial/seguimiento';
$toast        = isset($toast) && is_array($toast) ? $toast : null;
$currentUserId = isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
$tiposConAlerta = [
    'Seguimiento comercial',
    'Negociación',
    'Atención post-venta',
    'Cotización',
    'Renovación de contrato',
];
$tiposConAlertaJson = json_encode($tiposConAlerta);
?>
<section class="ent-container ent-form" aria-labelledby="seguimiento-form-title">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['href'=>'/comercial/seguimiento','label'=>'Cronograma'], ['label'=>'Registrar gestión']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 id="seguimiento-form-title" class="ent-title">Registrar gestión</h1>
      <p class="ent-toolbar__caption">Documenta la atención realizada por el equipo de Comercial.</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/comercial/seguimiento">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Volver
      </a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= cseg_form_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= cseg_form_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <form class="seguimiento-form" method="post" action="<?= cseg_form_h($action) ?>" enctype="multipart/form-data">
    <div class="seguimiento-form__layout">
      <section class="seguimiento-form__section">
        <p class="seguimiento-form__hints">Completa los campos marcados; el resto se rellenará automáticamente si lo dejas vacío.</p>
        <div class="seguimiento-form__grid">
          <label>Entidad
            <select name="id_cooperativa" required>
              <option value="">Selecciona</option>
              <?php foreach ($cooperativas as $entidad): ?>
                <?php $id = isset($entidad['id']) ? (string)$entidad['id'] : ''; ?>
                <option value="<?= cseg_form_h($id) ?>"><?= cseg_form_h($entidad['nombre'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Tipo de actividad
            <select name="tipo" required>
              <option value="">Selecciona</option>
              <?php foreach ($tipos as $tipo): ?>
                <?php $nombre = (string)$tipo; ?>
                <option value="<?= cseg_form_h($nombre) ?>"><?= cseg_form_h($nombre) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Responsable
            <select name="responsable_id" required>
              <option value="<?= cseg_form_h($currentUserId > 0 ? (string)$currentUserId : '') ?>" selected>Usuario actual</option>
              <?php foreach ($responsables as $responsable): ?>
                <?php $id = isset($responsable['id']) ? (string)$responsable['id'] : ''; ?>
                <option value="<?= cseg_form_h($id) ?>"><?= cseg_form_h($responsable['nombre'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Canal
            <select name="canal">
              <option value="">Selecciona</option>
              <?php foreach ($canales as $canal): ?>
                <?php $nombre = (string)$canal; ?>
                <option value="<?= cseg_form_h($nombre) ?>"><?= cseg_form_h($nombre) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="seguimiento-form__grid">
          <label>Fecha de actividad
            <input type="date" name="fecha_inicio" value="<?= cseg_form_h(date('Y-m-d')) ?>">
          </label>
          <label>Fecha de cierre
            <input type="date" name="fecha_fin">
          </label>
        </div>
        <fieldset class="alerta-fieldset" id="alerta_seccion" style="display:none;">
          <legend>
            <span class="material-symbols-outlined" style="color:#dc2626;vertical-align:middle;">notifications_active</span>
            Programar alerta
          </legend>
          <p class="seguimiento-form__hints">Configura una alerta para recibir una notificación en la fecha y hora indicadas.</p>
          <div class="seguimiento-form__grid">
            <label>Fecha de alerta
              <input type="date" name="alerta_fecha" id="alerta_fecha" min="<?= cseg_form_h(date('Y-m-d')) ?>">
            </label>
            <label>Hora de alerta
              <input type="time" name="alerta_hora" id="alerta_hora" value="09:00">
            </label>
          </div>
          <label>Mensaje de recordatorio (opcional)
            <input type="text" name="alerta_mensaje" id="alerta_mensaje" maxlength="255" placeholder="Ej.: Llamar al cliente para seguimiento">
          </label>
        </fieldset>
        <label>Descripción breve
          <textarea name="descripcion" rows="4" placeholder="Describe la gestión realizada para que sea rastreable."></textarea>
          <p class="seguimiento-form__hints">Añadiremos 'Sin detalle' si lo dejas vacío.</p>
        </label>
        <label>Observaciones internas
          <textarea name="observaciones" rows="3" placeholder="Notas para el equipo de Comercial."></textarea>
        </label>
      </section>
      <section class="seguimiento-form__section">
        <p class="seguimiento-form__hints">Activa agregados condicionales según necesites relacionar tickets o contactos.</p>
        <label>Agregados
          <select name="agregados" data-seguimiento-switch>
            <option value="">Sin agregados</option>
            <option value="tickets">Tickets</option>
            <option value="contactos">Contactos</option>
          </select>
        </label>
        <fieldset class="ticket-fieldset seguimiento-conditional" data-seguimiento-target="tickets">
          <legend>Ticket relacionado</legend>
          <p class="seguimiento-form__hints">Haz clic en "Buscar" y selecciona una solicitud de asistencia.</p>
          <div class="ticket-fieldset__inline">
            <label>Buscar ticket
              <input
                type="text"
                data-ticket-input
                placeholder="Código o asunto"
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
                <option value="<?= cseg_form_h($id) ?>" data-coop="<?= cseg_form_h($coopId) ?>">
                  <?= cseg_form_h(($contacto['nombre'] ?? '') . ' · ' . ($contacto['cooperativa'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <p class="contactos-fieldset__hint">Selecciona un contacto existente de la agenda filtrado por entidad.</p>
        </fieldset>
          <label>Adjuntar archivo
          <input type="file" name="adjunto" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png">
          <small>Máximo 8 MB. (opcional)</small>
        </label>
      </section>
    </div>
    <div class="seguimiento-form__actions">
      <button type="submit" class="btn btn-primary">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar
      </button>
      <a class="btn btn-outline" href="/comercial/seguimiento">Cancelar</a>
    </div>
  </form>
</section>
<script src="/js/comercial-seguimiento.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var tiposConAlerta = <?= $tiposConAlertaJson ?>;
  var tipoSelect = document.querySelector('select[name="tipo"]');
  var alertaSeccion = document.getElementById('alerta_seccion');
  var alertaFecha = document.getElementById('alerta_fecha');
  function toggleAlerta() {
    if (!tipoSelect || !alertaSeccion) return;
    var tipoSeleccionado = tipoSelect.value;
    var mostrar = tiposConAlerta.indexOf(tipoSeleccionado) !== -1;
    alertaSeccion.style.display = mostrar ? 'block' : 'none';
    if (!mostrar && alertaFecha) {
      alertaFecha.value = '';
    }
  }
  if (tipoSelect) {
    tipoSelect.addEventListener('change', toggleAlerta);
    toggleAlerta();
  }
});
</script>