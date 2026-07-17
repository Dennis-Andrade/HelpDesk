<?php
$action = isset($action) ? (string)$action : '/comercial/prospectos';
?>
<section class="card ent-container">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['href'=>'/comercial/prospectos','label'=>'Prospectos'], ['label'=>'Nuevo Prospecto']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 class="ent-title">Nuevo Prospecto</h1>
      <p class="ent-toolbar__caption">Registra un nuevo prospecto en el sistema</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="/comercial/prospectos">Volver</a>
    </div>
  </header>
  <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" class="form ent-form" enctype="multipart/form-data">
    <?php include __DIR__ . '/_form.php'; ?>
    <div class="form-actions ent-actions">
      <button class="btn btn-primary" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">save</span>
        Guardar
      </button>
      <a class="btn btn-cancel" href="/comercial/prospectos">Cancelar</a>
    </div>
  </form>
</section>
<script src="/js/comercial-prospectos.js" defer></script>