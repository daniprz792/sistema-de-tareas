<?php
/** @var array $usuario */
?>
<h1>Hola, <?= e($usuario['nombre']) ?></h1>
<p class="texto-suave">Rol: <?= e($usuario['rol']) ?></p>

<div class="menu">
  <!-- Cada módulo nuevo agrega aquí su tarjeta de acceso -->
  <a class="tarjeta tarjeta--enlace" href="<?= url('tareas') ?>">
    <div class="tarjeta__titulo">Tareas</div>
    <div class="tarjeta__texto">Próximo módulo (aún no implementado).</div>
  </a>
</div>
