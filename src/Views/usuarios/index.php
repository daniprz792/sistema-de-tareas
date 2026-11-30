<?php
/**
 * Panel de administración de usuarios.
 * @var array       $usuarios  Usuario::listar()
 * @var string|null $aviso     mensaje después de guardar
 */
$activos = count(array_filter($usuarios, static fn (array $u): bool => (int) $u['activo'] === 1));

$nombresRol = [
    'admin_liga' => 'Administrador',
    'usuario' => 'Usuario',
    'usuario_liga' => 'Usuario Liga',
    'usuario_mecca' => 'Usuario Mecca',
];

$hace = static function (string $fecha): string {
    $seg = time() - strtotime($fecha);
    if ($seg < 60) {
        return 'Hace un momento';
    }
    if ($seg < 3600) {
        return 'Hace ' . intdiv($seg, 60) . ' min';
    }
    if ($seg < 86400) {
        return 'Hace ' . intdiv($seg, 3600) . ' h';
    }
    $dias = intdiv($seg, 86400);
    return 'Hace ' . $dias . ($dias === 1 ? ' día' : ' días');
};
?>
<div class="banda">
  <div class="cabecera">
    <div>
      <p class="cabecera__fecha">Administración</p>
      <h1>Usuarios</h1>
      <p class="cabecera__sub">
        <strong><?= count($usuarios) ?></strong> <?= count($usuarios) === 1 ? 'usuario' : 'usuarios' ?>,
        <strong><?= $activos ?></strong> <?= $activos === 1 ? 'activo' : 'activos' ?>.
      </p>
    </div>
  </div>
</div>

<section class="panel">
  <?php if ($aviso): ?>
    <div class="alerta alerta--exito panel__alerta" role="status"><?= e($aviso) ?></div>
  <?php endif; ?>

  <div class="tabla">
    <table class="tabla--usuarios">
      <thead>
        <tr>
          <th>Usuario</th>
          <th>Correo</th>
          <th>Rol</th>
          <th>Última conexión</th>
          <th>Estado</th>
          <th class="tabla__acciones">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $u): ?>
          <?php
          $activo = (int) $u['activo'] === 1;
          $urlEditar = url('usuarios/' . (int) $u['id'] . '/editar');
          ?>
          <tr>
            <td>
              <span class="usuario-celda">
                <span class="avatar <?= clase_avatar($u['nombre']) ?>" aria-hidden="true"><?= e(iniciales($u['nombre'])) ?></span>
                <span>
                  <a class="tabla__titulo" href="<?= e($urlEditar) ?>"><?= e($u['nombre']) ?></a>
                  <span class="tabla__meta">@<?= e($u['usuario']) ?></span>
                </span>
              </span>
            </td>
            <td><a href="mailto:<?= e($u['email']) ?>"><?= e($u['email']) ?></a></td>
            <td><?= e($nombresRol[$u['rol']] ?? $u['rol']) ?></td>
            <td class="tabla__entrega">
              <?php if ($u['ultimo_acceso']): ?>
                <?= e(date('d/m/Y H:i', strtotime($u['ultimo_acceso']))) ?>
                <span class="tabla__meta"><?= e($hace($u['ultimo_acceso'])) ?></span>
              <?php else: ?>
                <span class="texto-suave">Nunca ha entrado</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="chip <?= $activo ? 'chip--verde' : 'chip--gris' ?>"><?= $activo ? 'Activo' : 'Inactivo' ?></span>
            </td>
            <td class="tabla__acciones">
              <a class="boton-icono" href="<?= e($urlEditar) ?>" aria-label="Editar a <?= e($u['nombre']) ?>" title="Editar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
