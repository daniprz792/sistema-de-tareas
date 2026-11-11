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
  <title><?= e($titulo ? "{$titulo} · Tickets" : 'Tickets') ?></title>
  <link rel="stylesheet" href="<?= url('css/normalize.css') ?>">
  <link rel="stylesheet" href="<?= url('css/style.css') ?>">
</head>
<body>
  <main class="contenedor">
    <?= $contenido ?>
  </main>

  <script src="<?= url('js/app.js') ?>"></script>
</body>
</html>
