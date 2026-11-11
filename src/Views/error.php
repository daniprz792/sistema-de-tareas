<?php
/**
 * @var int    $codigo
 * @var string $mensaje
 */
?>
<div class="tarjeta tarjeta--login">
  <h1>Error <?= (int) $codigo ?></h1>
  <p><?= e($mensaje) ?></p>
  <a href="<?= url() ?>">Volver al inicio</a>
</div>
