<?php
/**
 * @var string|null $error
 * @var string      $usuario  usuario escrito antes (para no perderlo si falla)
 * @var string      $csrf
 */
$latido = 'l14 -22 l12 44 l16 -78 l14 92 l12 -50 l10 14';
?>
<div class="login">
  <svg class="login__latido" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0 60 H180 <?= $latido ?> H420 <?= $latido ?> H760 <?= $latido ?> H1100 <?= $latido ?> H1440"
          fill="none" stroke="#ff706b" stroke-width="3" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
  </svg>

  <form method="post" action="<?= url('login') ?>" class="login__caja">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <div class="login__encabezado">
      <img src="<?= url('img/LogoLiga.webp') ?>" alt="Liga Colombiana contra el Infarto y la Hipertensión" width="293" height="60">
      <div>
        <h1>Plataforma de Tareas</h1>
      </div>
    </div>

    <?php if ($error): ?>
      <div class="alerta" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="campo">
      <label for="usuario">Usuario</label>
      <input type="text" id="usuario" name="usuario" value="<?= e($usuario ?? '') ?>"
             placeholder="Ingresa tu usuario" required autofocus autocomplete="username">
    </div>

    <div class="campo">
      <label for="password">Contraseña</label>
      <div class="campo-clave">
        <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña"
               required autocomplete="current-password">
        <button type="button" class="campo-clave__ver" aria-label="Mostrar contraseña" aria-pressed="false">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
    </div>

    <button class="boton boton--bloque" type="submit">Entrar</button>
  </form>
</div>
