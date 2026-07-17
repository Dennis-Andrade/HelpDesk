<?php /** @var string $title */ ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title><?= isset($title)?htmlspecialchars($title).' | ':'' ?>Helpdesk</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/css/app.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
</head>
<body class="auth-body">
  <div class="auth-body__grid" aria-hidden="true"></div>
  <main class="auth-shell" role="main">
    <?php include $___viewFile; ?>
  </main>
  <script src="/js/auth-stars.js" defer></script>
</body>
</html>
