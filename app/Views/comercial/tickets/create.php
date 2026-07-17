<?php
$action = isset($action) ? (string)$action : '/comercial/gestion';
$basePath = isset($basePath) ? (string)$basePath : '/comercial/gestion';
$formTitle = isset($title) ? (string)$title : 'Registrar Prospecto';
$toast = isset($toast) && is_array($toast) ? $toast : null;
?>
<section class="ent-list ent-list--cards">
  <?php $crumbs = [['href'=>'/comercial/dashboard','label'=>'Comercial'], ['href'=>$basePath,'label'=>'Gestiones'], ['label'=>$formTitle]]; ?>
  <?php include __DIR__ . '/../../partials/breadcrumbs.php'; ?>
  <header class="ent-toolbar">
    <div class="ent-toolbar__lead">
      <h1 class="ent-title"><?= htmlspecialchars($formTitle, ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="ent-toolbar__caption">Registra una nueva gesti&oacute;n comercial</p>
    </div>
    <div class="ent-toolbar__actions">
      <a class="btn btn-outline" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>">Volver</a>
    </div>
  </header>
  <?php if ($toast !== null): ?>
    <div
      id="ent-toast"
      class="ent-toast ent-toast--<?= htmlspecialchars($toast['variant'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>"
      role="status"
      aria-live="polite">
      <?= htmlspecialchars($toast['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" class="form ent-form" enctype="multipart/form-data">
    <?php include __DIR__ . '/_form.php'; ?>
  </form>
</section>
<script src="/js/comercial-tickets.js" defer></script>
<script src="/js/comercial-prospectos.js" defer></script>