<?php
/**
 * Editar nombre y correo de un usuario (solo admin).
 * @var array       $editado  Usuario::encontrar()
 * @var string      $nombre   valor a mostrar en el campo (el guardado o el que se escribió)
 * @var string      $email
 * @var string|null $error
 * @var string      $csrf
 */
$id = (int) $editado['id'];
$nombresRol = [
    'admin_liga' => 'Administrador',
    'usuario' => 'Usuario',
    'usuario_liga' => 'Usuario Liga',
    'usuario_mecca' => 'Usuario Mecca',
];
?>
<nav class="migas" aria-label="Ruta">
  <a href="<?= e(url('usuarios')) ?>">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    Usuarios
  </a>
  <span aria-hidden="true">/</span>
  <span>@<?= e($editado['usuario']) ?></span>
</nav>

<div class="cabecera">
  <div>
    <p class="cabecera__fecha">Editar usuario</p>
    <h1><?= e($editado['nombre']) ?></h1>
  </div>
</div>

<section class="panel panel--relleno panel--formulario">
  <?php if ($error): ?>
    <div class="alerta" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <dl class="datos">
    <div>
      <dt>Usuario</dt>
      <dd>@<?= e($editado['usuario']) ?></dd>
    </div>
    <div>
      <dt>Rol</dt>
      <dd><?= e($nombresRol[$editado['rol']] ?? $editado['rol']) ?></dd>
    </div>
    <div>
      <dt>Última conexión</dt>
      <dd><?= $editado['ultimo_acceso'] ? e(date('d/m/Y H:i', strtotime($editado['ultimo_acceso']))) : 'Nunca ha entrado' ?></dd>
    </div>
    <div>
      <dt>Creado</dt>
      <dd><?= e(date('d/m/Y', strtotime($editado['created_at']))) ?></dd>
    </div>
  </dl>

  <form method="post" action="<?= e(url('usuarios/' . $id . '/editar')) ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <div class="campo">
      <label for="nombre">Nombre</label>
      <input type="text" id="nombre" name="nombre" maxlength="100" required autocomplete="off" value="<?= e($nombre) ?>">
    </div>

    <div class="campo">
      <label for="email">Correo</label>
      <input type="email" id="email" name="email" maxlength="150" required autocomplete="off" value="<?= e($email) ?>">
      <span class="texto-suave texto-pequeno">A este correo llegan los avisos de tareas.</span>
    </div>

    <div class="formulario__acciones">
      <button class="boton" type="submit">Guardar cambios</button>
      <a class="boton boton--secundario" href="<?= e(url('usuarios')) ?>">Descartar</a>
    </div>
  </form>
</section>
