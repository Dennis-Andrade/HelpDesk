<?php
$crumbs = $crumbs ?? [];
include __DIR__ . '/../../partials/breadcrumbs.php';
$action = isset($action) ? (string)$action : '/rrhh/tickets';
$item   = isset($item) && is_array($item) ? $item : [];
?>
<section class="card ent-container">
  <h1 class="ent-title">Editar ticket #<?= htmlspecialchars((string)($item['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
  <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" class="form ent-form" enctype="multipart/form-data">
    <?php include __DIR__ . '/_form.php'; ?>
    <div class="form-actions ent-actions">
      <button class="btn btn-primary" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Actualizar
      </button>
      <a class="btn btn-cancel" href="/rrhh/tickets">Cancelar</a>
    </div>
  </form>
</section>
<script src="/js/rrhh-tickets.js" defer></script>