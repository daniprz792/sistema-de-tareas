<?php
/**
 * Layout para páginas sin sesión (login, errores).
 * @var string $titulo
 * @var string $contenido
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo ? "{$titulo} · Plataforma de Tareas Liga" : 'Plataforma de Tareas Liga') ?></title>
  <link rel="icon" type="image/png" sizes="32x32" href="<?= url('img/favicon-32.png') ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= url('img/favicon-64.png') ?>">
  <link rel="apple-touch-icon" href="<?= url('img/favicon-180.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">
  <link rel="stylesheet" href="<?= url('css/normalize.css') ?>">
  <link rel="stylesheet" href="<?= url('css/style.css') ?>?v=<?= filemtime(dirname(__DIR__, 3) . '/public/css/style.css') ?>">
</head>
<body class="invitado">
  <main>
    <?= $contenido ?>
  </main>

  <script src="<?= url('js/app.js') ?>?v=<?= filemtime(dirname(__DIR__, 3) . '/public/js/app.js') ?>"></script>
</body>
</html>
