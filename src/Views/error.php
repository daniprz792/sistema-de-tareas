<?php
/**
 * @var int    $codigo
 * @var string $mensaje
 */
?>
<div class="invitado__centro">
  <div class="tarjeta tarjeta--error">
    <span class="tarjeta--error__codigo">Error <?= (int) $codigo ?></span>
    <h1><?= e($mensaje) ?></h1>
    <a class="boton" href="<?= url() ?>">Volver al inicio</a>
  </div>
</div>
