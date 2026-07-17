<?php
if (!function_exists('redes_llamada_form_h')) {
    function redes_llamada_form_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$item = is_array($item ?? null) ? $item : [];
$tipos = is_array($tipos ?? null) ? $tipos : [];
$value = static function (string $key, $default = null) use ($item) {
    return array_key_exists($key, $item) ? $item[$key] : $default;
};
$tipoEntidad = (string)$value('tipo_entidad', '');
$entidadNombre = (string)$value('entidad_nombre', '');
$contactoNombre = (string)$value('contacto_nombre', '');
$contactoCelular = (string)$value('contacto_celular', '');
$contactoFijo = (string)$value('contacto_fijo', '');
$observaciones = (string)$value('observaciones', '');
$fechaLlamada = (string)$value('fecha_llamada', date('Y-m-d'));
$fechaReprogramacion = (string)$value('fecha_reprogramacion', '');
?>
<div class="redes-llamadas-form" data-llamada-form>
  <div class="form-grid">
    <div class="form-field form-field--full" data-llamada-tipo>
      <label for="llamada-tipo">Tipo de entidad</label>
      <div class="llamada-tipo-select">
        <select id="llamada-tipo" name="tipo_entidad" required data-llamada-tipo-select>
          <option value="">Selecciona el tipo</option>
          <?php foreach ($tipos as $tipo): ?>
            <?php $tipo = (string)$tipo; ?>
            <?php if ($tipo === '') { continue; } ?>
            <option value="<?= redes_llamada_form_h($tipo) ?>" <?= $tipo === $tipoEntidad ? 'selected' : '' ?>>
              <?= redes_llamada_form_h($tipo) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-outline btn-icon" data-action="tipo-add" aria-label="Agregar tipo">
          <span class="material-symbols-outlined" aria-hidden="true">add</span>
        </button>
      </div>
      <div class="llamada-tipo-add" data-tipo-add hidden>
        <input type="text" placeholder="Nuevo tipo de entidad" data-tipo-input>
        <div class="llamada-tipo-add__actions">
          <button type="button" class="btn btn-primary" data-action="tipo-save">Agregar</button>
          <button type="button" class="btn btn-outline" data-action="tipo-cancel">Cancelar</button>
        </div>
      </div>
      <div class="llamada-tipo-list" data-tipo-list hidden></div>
    </div>
    <div class="form-field form-field--full">
      <label for="llamada-entidad">Nombre de la empresa</label>
      <input
        id="llamada-entidad"
        type="text"
        name="entidad_nombre"
        required
        maxlength="180"
        value="<?= redes_llamada_form_h($entidadNombre) ?>"
        placeholder="Ej. Cooperativa San Jose">
    </div>
    <div class="form-field">
      <label for="llamada-contacto">Nombre del contacto</label>
      <input
        id="llamada-contacto"
        type="text"
        name="contacto_nombre"
        required
        maxlength="120"
        value="<?= redes_llamada_form_h($contactoNombre) ?>"
        placeholder="Nombre y apellido">
    </div>
    <div class="form-field">
      <label for="llamada-celular">Celular</label>
      <input
        id="llamada-celular"
        type="text"
        name="contacto_celular"
        required
        maxlength="10"
        pattern="[0-9]{10}"
        inputmode="numeric"
        value="<?= redes_llamada_form_h($contactoCelular) ?>"
        placeholder="0999999999">
    </div>
    <div class="form-field">
      <label for="llamada-fijo">Numero fijo</label>
      <input
        id="llamada-fijo"
        type="text"
        name="contacto_fijo"
        required
        maxlength="7"
        pattern="[0-9]{7}"
        inputmode="numeric"
        value="<?= redes_llamada_form_h($contactoFijo) ?>"
        placeholder="2222222">
    </div>
    <div class="form-field">
      <label for="llamada-fecha">Fecha de llamada</label>
      <input
        id="llamada-fecha"
        type="date"
        name="fecha_llamada"
        value="<?= redes_llamada_form_h($fechaLlamada) ?>">
    </div>
    <div class="form-field form-field--full">
      <label for="llamada-fecha-reprogramacion">Fecha de reprogramacion</label>
      <input
        id="llamada-fecha-reprogramacion"
        type="datetime-local"
        name="fecha_reprogramacion"
        value="<?= redes_llamada_form_h($fechaReprogramacion !== '' ? date('Y-m-d\TH:i', strtotime($fechaReprogramacion)) : '') ?>">
      <small style="display:block;margin-top:4px;font-size:0.8rem;color:#6B7280;">Opcional. Fecha y hora para reprogramar la llamada (debe ser posterior a la fecha de llamada)</small>
    </div>
    <div class="form-field form-field--full">
      <label for="llamada-observaciones">Observaciones</label>
      <textarea
        id="llamada-observaciones"
        name="observaciones"
        rows="4"
        required
        placeholder="Resumen de lo conversado y acuerdos."><?= redes_llamada_form_h($observaciones) ?></textarea>
    </div>
  </div>
</div>