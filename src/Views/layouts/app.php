<?php
/**
 * Layout para páginas con sesión iniciada (menú lateral + contenido).
 * @var string      $titulo
 * @var string      $contenido   HTML ya renderizado de la vista
 * @var array       $usuario
 * @var string      $csrf
 * @var string|null $menuActivo  'inicio' o la clave de una vista de tareas (opcional)
 */

// Los conteos del menú: si la vista ya los trae se reutilizan, si no se consultan aquí
$conteosMenu = $conteos ?? \App\Models\Tarea::conteos($usuario);
$menuActivo = $menuActivo ?? ($filtros['vista'] ?? ($vistaVolver ?? ''));
$rolTexto = \App\Auth::esAdmin($usuario) ? 'Administrador' : 'Usuario';

// clave de vista => [texto, trazo del ícono]
$vistasMenu = [
    'asignadas'        => ['Pendientes', 'M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z'],
    'entregadas'       => ['Entregadas', 'M22 2 11 13M22 2l-7 20-4-9-9-4z'],
    'completadas'      => ['Completadas', 'm9 12 2 2 4-4M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z'],
    'asignadas_por_mi' => ['Asignadas por mí', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM19 8v6M22 11h-6'],
    'vencidas'         => ['Vencidas', 'M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z'],
    'todas'            => ['Todas', 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01'],
];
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
  <script>document.documentElement.classList.add('js');</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">
  <link rel="stylesheet" href="<?= url('css/normalize.css') ?>">
  <link rel="stylesheet" href="<?= url('css/style.css') ?>?v=<?= filemtime(dirname(__DIR__, 3) . '/public/css/style.css') ?>">
</head>
<body class="app">
  <a class="saltar" href="#contenido">Saltar al contenido</a>

  <div class="app__marco">
    <aside class="lateral" id="lateral">
      <div class="lateral__cabecera">
        <a href="<?= url() ?>" class="lateral__marca">
          <span class="logo-placa">
            <img src="<?= url('img/LogoLiga.webp') ?>" alt="Liga Colombiana contra el Infarto y la Hipertensión" width="293" height="60">
          </span>
          <span>Plataforma de Tareas</span>
        </a>
        <button type="button" class="lateral__alternar" id="lateral-alternar"
                aria-controls="lateral-menu" aria-expanded="false" aria-label="Abrir menú">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
      </div>

      <div class="lateral__menu" id="lateral-menu">
        <nav class="lateral__nav" aria-label="Principal">
          <a href="<?= url() ?>" class="lateral__enlace<?= $menuActivo === 'inicio' ? ' lateral__enlace--activo' : '' ?>"
             <?= $menuActivo === 'inicio' ? 'aria-current="page"' : '' ?>>
            <span class="lateral__etiqueta">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
              Inicio
            </span>
          </a>

          <div class="lateral__grupo">
            <span class="lateral__titulo">Tareas</span>
            <?php foreach ($vistasMenu as $clave => [$texto, $icono]): ?>
              <?php
              $activo = $menuActivo === $clave;
              $n = (int) ($conteosMenu[$clave] ?? 0);
              ?>
              <a href="<?= e(url('tareas') . '?vista=' . $clave) ?>"
                 class="lateral__enlace<?= $activo ? ' lateral__enlace--activo' : '' ?>"
                 <?= $activo ? 'aria-current="page"' : '' ?>>
                <span class="lateral__etiqueta">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $icono ?>"/></svg>
                  <?= e($texto) ?>
                </span>
                <span class="lateral__conteo<?= $clave === 'vencidas' && $n > 0 ? ' lateral__conteo--alerta' : '' ?>"><?= $n ?></span>
              </a>
            <?php endforeach; ?>
          </div>

          <?php if (\App\Auth::esAdmin($usuario)): ?>
            <div class="lateral__grupo">
              <span class="lateral__titulo">Administración</span>
              <a href="<?= url('usuarios') ?>"
                 class="lateral__enlace<?= $menuActivo === 'usuarios' ? ' lateral__enlace--activo' : '' ?>"
                 <?= $menuActivo === 'usuarios' ? 'aria-current="page"' : '' ?>>
                <span class="lateral__etiqueta">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  Usuarios
                </span>
              </a>
            </div>
          <?php endif; ?>
        </nav>

        <div class="lateral__usuario">
          <span class="avatar avatar--acento" aria-hidden="true"><?= e(iniciales($usuario['nombre'])) ?></span>
          <div class="lateral__persona">
            <strong><?= e($usuario['nombre']) ?></strong>
            <span><?= e($rolTexto) ?></span>
          </div>
          <form method="post" action="<?= url('logout') ?>">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button class="lateral__salir" type="submit" aria-label="Salir" title="Salir">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            </button>
          </form>
        </div>
      </div>
    </aside>

    <main class="app__contenido" id="contenido">
      <div class="contenedor">
        <?= $contenido /* ya viene escapado desde la vista */ ?>
      </div>
    </main>
  </div>

  <script src="<?= url('js/app.js') ?>?v=<?= filemtime(dirname(__DIR__, 3) . '/public/js/app.js') ?>"></script>
</body>
</html>
