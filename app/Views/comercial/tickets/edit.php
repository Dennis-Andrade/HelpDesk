<?php
$action = isset($action) ? (string)$action : '/comercial/gestion';
$item   = isset($item) && is_array($item) ? $item : [];
$basePath = isset($basePath) ? (string)$basePath : '/comercial/gestion';
?>
<section class="ent-list ent-list--cards">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['href'=>$basePath,'label'=>'Gestiones'], ['label'=>'Editar Ticket']]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 class="ent-title">Editar ticket #<?= htmlspecialchars((string)($item['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="ent-toolbar__caption">Modifica los datos de la gesti&oacute;n</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>">Volver</a>
    </div>
  </header>
  <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" class="form ent-form" enctype="multipart/form-data">
    <?php include __DIR__ . '/_form.php'; ?>
  </form>
</section>
<script src="/js/comercial-tickets.js" defer></script>
<script src="/js/comercial-prospectos.js" defer></script>