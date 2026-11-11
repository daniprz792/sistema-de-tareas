<?php
/**
 * @var string|null $error
 * @var string      $email  correo escrito antes (para no perderlo si falla)
 * @var string      $csrf
 */
?>
<div class="tarjeta tarjeta--login">
  <h1>Iniciar sesión</h1>

  <?php if ($error): ?>
    <div class="alerta"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= url('login') ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <div class="campo">
      <label for="email">Correo</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username">
    </div>

    <div class="campo">
      <label for="password">Contraseña</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <button class="boton boton--bloque">Entrar</button>
  </form>
</div>
