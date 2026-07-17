<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title><?= isset($title) ? htmlspecialchars($title) . ' | ' : '' ?>Helpdesk</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/css/app.css">
  <link rel="stylesheet" href="/css/comercial_style/comercial-entidades.css">
  <link rel="stylesheet" href="/css/comercial_style/entidades-cards.css">
  <link rel="stylesheet" href="/css/topbar.css">
  <?php
  $extraStyles = isset($extraStyles) && is_array($extraStyles) ? $extraStyles : [];
  foreach ($extraStyles as $href):
  ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
</head>
<body>
  <?php include __DIR__ . '/sidebar.php'; ?>
  <?php include __DIR__ . '/topbar.php'; ?>
  <main class="content">
    <?php
    $___viewFile = isset($___viewFile) ? $___viewFile : '';
    if ($___viewFile !== '' && file_exists($___viewFile)) {
      include $___viewFile;
    }
    ?>
  </main>
</body>
<script src="/js/entidades.js" defer></script>
<script src="/js/sidebar.js" defer></script>
<script src="/js/topbar.js" defer></script>
<?php
$extraScripts = isset($extraScripts) && is_array($extraScripts) ? $extraScripts : [];
foreach ($extraScripts as $src):
?>
  <script src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php endforeach; ?>
<script>
(function() {
  document.addEventListener('DOMContentLoaded', function() {
    var toasts = document.querySelectorAll('.ent-toast');
    toasts.forEach(function(toast) {
      setTimeout(function() {
        toast.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-10px)';
        setTimeout(function() {
          if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
          }
        }, 300);
      }, 3000);
    });
  });
})();
</script>
</html>