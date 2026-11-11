<?php
/**
 * Layout para páginas con sesión iniciada (barra superior + contenido).
 * @var string $titulo
 * @var string $contenido  HTML ya renderizado de la vista
 * @var array  $usuario
 * @var string $csrf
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
  <header class="barra">
    <a href="<?= url() ?>" class="barra__marca">Plataforma de tickets</a>
    <nav class="barra__menu">
      <span class="barra__usuario"><?= e($usuario['nombre']) ?></span>
      <form method="post" action="<?= url('logout') ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="boton-link">Salir</button>
      </form>
    </nav>
  </header>

  <main class="contenedor">
    <?= $contenido /* ya viene escapado desde la vista */ ?>
  </main>

  <script src="<?= url('js/app.js') ?>"></script>
</body>
</html>
