<?php
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$servicios  = isset($servicios) && is_array($servicios) ? $servicios : [];
$categorias = isset($categorias) && is_array($categorias) ? $categorias : [];
$toast      = isset($toast) && is_array($toast) ? $toast : null;
$baseRoute  = isset($baseRoute) ? (string)$baseRoute : '/sistemas/documentacion';
$selectedService = isset($_POST['id_servicio']) ? (int)$_POST['id_servicio'] : 0;
?>
<section class="card ent-container">
  <h1 class="ent-title">Nuevo documento</h1>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= htmlspecialchars($toast['variant'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="status" aria-live="polite">
      <?= htmlspecialchars($toast['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= htmlspecialchars($baseRoute, ENT_QUOTES, 'UTF-8') ?>" class="form ent-form" enctype="multipart/form-data">
    <div class="form-grid">
      <div class="form-field form-field--full">
        <span>Servicio *</span>
        <div class="chips chips--single" role="radiogroup" aria-label="Servicios disponibles">
          <?php foreach ($servicios as $servicio): ?>
            <?php
              $id = isset($servicio['id']) ? (int)$servicio['id'] : 0;
              if ($id <= 0) { continue; }
              $nombre = isset($servicio['nombre']) ? (string)$servicio['nombre'] : ('Servicio #' . $id);
              $checked = $selectedService === $id;
            ?>
            <label class="chip<?= $checked ? ' is-checked' : '' ?>">
              <input type="radio" name="id_servicio" value="<?= htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') ?>" <?= $checked ? 'checked' : '' ?> required>
              <span><?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-field">
        <label for="doc-categoria">Categoría *</label>
        <select id="doc-categoria" name="categoria" required class="select">
          <option value="">Seleccione</option>
          <?php foreach ($categorias as $categoria): ?>
            <?php $valor = (string)($categoria['valor'] ?? ''); ?>
            <?php if ($valor === '') { continue; } ?>
            <option value="<?= htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars($categoria['label'] ?? $valor, ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field form-field--full">
        <label for="doc-titulo">Título *</label>
        <input id="doc-titulo" type="text" name="titulo" required maxlength="180" placeholder="Ej.: Manual de instalación SIC v4.2">
      </div>
      <div class="form-field">
        <label for="doc-version">Versión</label>
        <input id="doc-version" type="text" name="version" maxlength="30" placeholder="Ej.: v4.2">
      </div>
      <div class="form-field">
        <label for="doc-etiquetas">Etiquetas</label>
        <input id="doc-etiquetas" type="text" name="etiquetas" maxlength="120" placeholder="Ej.: migración, checklist">
        <span class="form-hint">Separa múltiples etiquetas con comas.</span>
      </div>
      <div class="form-field form-field--full">
        <label for="doc-descripcion">Descripción</label>
        <textarea id="doc-descripcion" name="descripcion" rows="4" placeholder="Resumen del contenido y uso del documento."></textarea>
      </div>
      <div class="form-field form-field--full">
        <label for="doc-archivo">Archivo *</label>
        <input id="doc-archivo" type="file" name="archivo" required accept="application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
        <span class="form-hint">Admite PDF, Word o Excel.</span>
      </div>
    </div>
    <div class="form-actions ent-actions">
      <button class="btn btn-primary" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar
      </button>
      <a class="btn btn-cancel" href="<?= htmlspecialchars($baseRoute, ENT_QUOTES, 'UTF-8') ?>">Cancelar</a>
    </div>
  </form>
</section>
<script>
(function () {
  var chips = document.querySelectorAll('.chips--single input[type="radio"]');
  function syncChipStates() {
    chips.forEach(function (input) {
      var label = input.closest('.chip');
      if (!label) { return; }
      label.classList.toggle('is-checked', input.checked);
    });
  }
  chips.forEach(function (input) {
    input.addEventListener('change', function () {
      if (!input.checked) { return; }
      chips.forEach(function (other) {
        if (other !== input) {
          other.checked = false;
        }
      });
      syncChipStates();
    });
  });
  syncChipStates();
  var toast = document.getElementById('ent-toast');
  if (!toast || !toast.textContent) { return; }
  setTimeout(function () {
    toast.style.transition = 'opacity .35s ease';
    toast.style.opacity = '0';
    setTimeout(function () {
      if (toast && toast.parentNode) { toast.parentNode.removeChild(toast); }
    }, 420);
  }, 5200);
})();
</script>