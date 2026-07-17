<?php
if (!function_exists('cdoc_h')) {
    function cdoc_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$servicios  = isset($servicios) && is_array($servicios) ? $servicios : [];
$categorias = isset($categorias) && is_array($categorias) ? $categorias : [];
$toast      = isset($toast) && is_array($toast) ? $toast : null;
$baseRoute  = isset($baseRoute) ? (string)$baseRoute : '/contabilidad/documentacion';
$selectedService = isset($_POST['id_servicio']) ? (int)$_POST['id_servicio'] : 0;
?>
<link rel="stylesheet" href="/css/comercial_style/comercial-entidades.css">
<section class="card ent-container">
  <h1 class="ent-title">Nuevo documento</h1>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= cdoc_h($toast['variant'] ?? 'info') ?>" role="status" aria-live="polite">
      <?= cdoc_h($toast['message'] ?? '') ?>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= cdoc_h($baseRoute) ?>" class="form ent-form" enctype="multipart/form-data">
    <div class="form-grid">
      <div class="form-field form-field--full">
        <strong>Servicio</strong>
        <div class="chips" role="group" aria-label="Servicios disponibles">
          <?php foreach ($servicios as $servicio): ?>
            <?php
              $id = isset($servicio['id']) ? (int)$servicio['id'] : 0;
              if ($id <= 0) { continue; }
              $nombre = isset($servicio['nombre']) ? (string)$servicio['nombre'] : ('Servicio #' . $id);
              $checked = $selectedService === $id;
            ?>
            <label class="chip<?= $checked ? ' is-checked' : '' ?>">
              <input type="checkbox" name="id_servicio" value="<?= cdoc_h((string)$id) ?>" <?= $checked ? 'checked' : '' ?>>
              <span><?= cdoc_h($nombre) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-field form-field--full">
        <label for="doc-titulo">Título</label>
        <input id="doc-titulo" type="text" name="titulo" maxlength="180" placeholder="Ej.: Manual de instalación v4.2">
      </div>
      <div class="cdoc-row-3">
        <div class="form-field">
          <label for="doc-categoria">Categoría</label>
          <select id="doc-categoria" name="categoria" class="select">
            <option value="">Seleccione</option>
            <?php foreach ($categorias as $categoria): ?>
              <?php $valor = (string)($categoria['valor'] ?? ''); ?>
              <?php if ($valor === '') { continue; } ?>
              <option value="<?= cdoc_h($valor) ?>"><?= cdoc_h($categoria['label'] ?? $valor) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="doc-version">Versión</label>
          <input id="doc-version" type="text" name="version" maxlength="30" placeholder="Ej.: v4.2">
        </div>
        <div class="form-field">
          <label for="doc-etiquetas">Etiquetas</label>
          <input id="doc-etiquetas" type="text" name="etiquetas" maxlength="120" placeholder="Ej.: migración, checklist">
          <span class="form-hint">Separa con comas.</span>
        </div>
      </div>
      <div class="form-field form-field--full">
        <label for="doc-descripcion">Descripción</label>
        <textarea id="doc-descripcion" name="descripcion" rows="4" placeholder="Resumen del contenido y uso del documento."></textarea>
      </div>
      <div class="form-field form-field--full">
        <label for="doc-archivo">Archivo</label>
        <input id="doc-archivo" type="file" name="archivo" accept="application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
        <span class="form-hint">Admite PDF, Word o Excel.</span>
      </div>
    </div>
    <div class="form-actions ent-actions">
      <button class="btn btn-primary" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar
      </button>
      <a class="btn btn-cancel" href="<?= cdoc_h($baseRoute) ?>">Cancelar</a>
    </div>
  </form>
</section>
<style>
.cdoc-row-3 {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 1rem;
  grid-column: 1 / -1;
}
@media (max-width: 640px) {
  .cdoc-row-3 {
    grid-template-columns: 1fr;
  }
}
</style>
<script>
(function () {
  var chips = document.querySelectorAll('.chips input[type="checkbox"]');
  function syncChipStates() {
    chips.forEach(function (input) {
      var label = input.closest('.chip');
      if (!label) { return; }
      label.classList.toggle('is-checked', input.checked);
    });
  }
  chips.forEach(function (input) {
    input.addEventListener('change', function () {
      if (input.checked) {
        chips.forEach(function (other) {
          if (other !== input) {
            other.checked = false;
          }
        });
      }
      syncChipStates();
    });
  });
  syncChipStates();
  var toast = document.getElementById('ent-toast');
  if (!toast || !toast.textContent.trim()) { return; }
  setTimeout(function () {
    toast.style.transition = 'opacity .35s ease';
    toast.style.opacity = '0';
    setTimeout(function () {
      if (toast && toast.parentNode) { toast.parentNode.removeChild(toast); }
    }, 420);
  }, 5200);
})();
</script>
