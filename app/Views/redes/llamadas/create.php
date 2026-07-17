<?php
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$action = isset($action) ? (string)$action : '/redes/llamadas';
$toast = isset($toast) && is_array($toast) ? $toast : null;
?>
<section class="card ent-container">
  <h1 class="ent-title">Registrar llamada</h1>
  <?php if ($toast !== null): ?>
    <div id="ent-toast" class="ent-toast ent-toast--<?= htmlspecialchars($toast['variant'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="status" aria-live="polite">
      <?= htmlspecialchars($toast['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" class="form ent-form">
    <?php include __DIR__ . '/form.php'; ?>
    <div class="form-actions ent-actions">
      <button class="btn btn-primary" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar
      </button>
      <a class="btn btn-cancel" href="/redes/llamadas">Cancelar</a>
    </div>
  </form>
</section>