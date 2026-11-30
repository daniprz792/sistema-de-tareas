<?php
/** @var array $tareas */
/** @var array $filtros */
/** @var array $usuarios */
/** @var array $estados */
/** @var array $conteos */
/** @var array|null $conteosPorMi  solo en "Asignadas por mí" (Tarea::conteosAsignadasPorMi) */
/** @var array $usuario */
/** @var string $csrf */

$hayFiltros = $filtros['estado_id'] > 0 || $filtros['responsable_id'] > 0
    || $filtros['buscar'] !== '' || $filtros['desde'] !== '' || $filtros['hasta'] !== '' || $filtros['tarde'];
$fecha = static fn (string $valor): string => date('d/m/Y', strtotime($valor));

$vistas = [
    'asignadas'        => ['Pendientes', 'por entregar'],
    'entregadas'       => ['Entregadas', 'esperando revisión'],
    'completadas'      => ['Completadas', 'finalizadas'],
    'asignadas_por_mi' => ['Asignadas por mí', 'que tú asignaste'],
    'vencidas'         => ['Vencidas', 'pendientes con fecha vencida'],
    'todas'            => ['Todas', 'en total'],
];
[$nombreVista, $descVista] = $vistas[$filtros['vista']];

// "Asignadas por mí": las tarjetas cuentan lo que el usuario asignó a otros y filtran la lista
$porMi = $filtros['vista'] === 'asignadas_por_mi';
$grupo = $filtros['grupo'];
$gruposPorMi = [
    'asignadas'   => ['Pendientes', 'que te deben entregar'],
    'entregadas'  => ['Por revisar', 'que ya entregaron y debes revisar'],
    'vencidas'    => ['Vencidas', 'que no entregaron a tiempo'],
    'completadas' => ['Completadas', 'que ya finalizaste'],
];
if ($porMi && $grupo !== '') {
    $nombreVista = 'Asignadas por mí · ' . $gruposPorMi[$grupo][0];
    $descVista = $gruposPorMi[$grupo][1];
}
// URL base de la vista actual (conserva la tarjeta elegida al limpiar filtros)
$urlVista = url('tareas') . '?vista=' . $filtros['vista'] . ($grupo !== '' ? '&grupo=' . $grupo : '');
$total = count($tareas);
?>

<div class="banda">
<div class="cabecera">
  <div>
    <p class="cabecera__fecha"><?= e(ucfirst(fecha_larga())) ?></p>
    <h1>Tareas de <?= e($usuario['nombre']) ?></h1>
  </div>
  <button type="button" class="boton boton--acento" id="abrir-nueva-tarea">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    Nueva tarea
  </button>
</div>

<?php
$tarjetas = ['asignadas', 'entregadas', 'vencidas', 'completadas'];
if ($porMi) {
    $conteos = $conteosPorMi; // solo para las tarjetas; el menú lateral ya tiene los suyos
}
require __DIR__ . '/_resumen.php';
?>
</div>

<section class="panel">
  <div class="panel__barra">
    <div>
      <h2 class="panel__titulo"><?= e($nombreVista) ?></h2>
      <span class="texto-suave texto-pequeno">
        <?= $total ?> <?= $total === 1 ? 'tarea' : 'tareas' ?> <?= e($descVista) ?><?= $hayFiltros ? ' · con filtros' : '' ?>
      </span>
    </div>

    <form method="get" action="<?= url('tareas') ?>" class="filtros" id="filtros" role="search">
      <input type="hidden" name="vista" value="<?= e($filtros['vista']) ?>">
      <?php if ($grupo !== ''): ?>
        <input type="hidden" name="grupo" value="<?= e($grupo) ?>">
      <?php endif; ?>

      <label class="filtro filtro--buscar">
        <span class="oculto">Buscar</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="buscar" value="<?= e($filtros['buscar']) ?>" placeholder="Buscar por título">
      </label>

      <?php if ($filtros['vista'] === 'todas'): ?>
        <label class="filtro">
          <span>Estado</span>
          <select name="estado_id">
            <option value="0">Todos</option>
            <?php foreach ($estados as $estado): ?>
              <option value="<?= (int) $estado['id'] ?>" <?= $filtros['estado_id'] === (int) $estado['id'] ? 'selected' : '' ?>>
                <?= e($estado['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
      <?php endif; ?>

      <?php if (\App\Auth::esAdmin($usuario)): ?>
        <label class="filtro">
          <span>Responsable</span>
          <select name="responsable_id">
            <option value="0">Todos</option>
            <?php foreach ($usuarios as $responsable): ?>
              <option value="<?= (int) $responsable['id'] ?>" <?= $filtros['responsable_id'] === (int) $responsable['id'] ? 'selected' : '' ?>>
                <?= e($responsable['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
      <?php endif; ?>

      <label class="filtro">
        <span>Desde</span>
        <input type="date" name="desde" value="<?= e($filtros['desde']) ?>">
      </label>

      <label class="filtro">
        <span>Hasta</span>
        <input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>">
      </label>

      <?php if ($filtros['tarde']): ?>
        <input type="hidden" name="tarde" value="1">
      <?php endif; ?>

      <div class="filtros__acciones">
        <button class="boton boton--secundario" type="submit">Filtrar</button>
        <?php if ($hayFiltros): ?>
          <a href="<?= e($urlVista) ?>">Limpiar</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <?php if ($tareas): ?>
    <div class="tabla">
      <table>
        <thead>
          <tr>
            <th>Tarea</th>
            <th>Responsables</th>
            <th>Asignada por</th>
            <th>Entrega</th>
            <th>Estado</th>
            <th class="tabla__acciones">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tareas as $tarea): ?>
            <?php
            $pendiente = $tarea['estado'] === 'Pendiente';
            $dias = dias_hasta($tarea['fecha_entrega']);
            $vencida = $pendiente && $dias < 0;

            if ($pendiente) {
                $rel = match (true) {
                    $dias < -1   => 'Venció hace ' . -$dias . ' días',
                    $dias === -1 => 'Venció ayer',
                    $dias === 0  => 'Vence hoy',
                    $dias === 1  => 'Vence mañana',
                    default      => 'Vence en ' . $dias . ' días',
                };
                $tonoRel = $vencida ? 'texto-rojo' : ($dias <= 2 ? 'texto-amarillo' : '');
            } elseif (!empty($tarea['entregada_at'])) {
                $tarde = \App\Models\Tarea::entregadaTarde($tarea);
                $rel = $tarde ? 'Entregada tarde' : 'Entregada a tiempo';
                $tonoRel = $tarde ? 'texto-rojo' : 'texto-verde';
            } else {
                $rel = '';
                $tonoRel = '';
            }

            $claseEstado = $vencida ? 'vencida' : strtolower(str_replace(' ', '-', $tarea['estado']));
            $textoEstado = $vencida ? 'Vencida' : $tarea['estado'];
            $responsables = $tarea['responsables'] === 'Sin asignar' ? [] : explode(', ', $tarea['responsables']);
            $urlVerTarea = url('tareas/' . (int) $tarea['id']) . '?volver=' . rawurlencode($filtros['vista']);
            ?>
            <tr class="<?= $vencida ? 'fila--vencida' : '' ?>">
              <td>
                <a class="tabla__titulo" href="<?= e($urlVerTarea) ?>"><?= e($tarea['titulo']) ?></a>
                <span class="tabla__meta">#<?= (int) $tarea['id'] ?> · Asignada el <?= e($fecha($tarea['fecha_asignacion'])) ?></span>
              </td>
              <td>

                <?php if ($responsables): ?>
                  <div class="avatares" title="<?= e($tarea['responsables']) ?>">
                    <?php foreach (array_slice($responsables, 0, 3) as $nombre): ?>
                      <span class="avatar avatar--chico <?= clase_avatar($nombre) ?>"><?= e(iniciales($nombre)) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($responsables) > 3): ?>
                      <span class="avatar avatar--chico avatar--mas">+<?= count($responsables) - 3 ?></span>
                    <?php endif; ?>
                    <span class="oculto"><?= e($tarea['responsables']) ?></span>
                  </div>

                <?php else: ?>
                  <span class="texto-suave">sin asignar</span>
                <?php endif; ?>
              </td>
              <td><?= e($tarea['asignado_por']) ?></td>
              <td class="tabla__entrega">
                <span class="<?= $vencida ? 'texto-rojo texto-fuerte' : 'texto-fuerte' ?>"><?= e($fecha($tarea['fecha_entrega'])) ?></span>
                <?php if ($rel !== ''): ?>
                  <span class="tabla__meta <?= $tonoRel ?>"><?= e($rel) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <span class="estado estado--<?= e($claseEstado) ?>"><?= e($textoEstado) ?></span>
              </td>
              <td class="tabla__acciones">
                <div class="acciones-fila">
                  <a class="boton-icono" href="<?= e($urlVerTarea) ?>" aria-label="Ver tarea" title="Ver tarea">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                  </a>
                  <a class="boton-icono js-ver-observaciones"
                     data-url="<?= e(url('tareas/' . (int) $tarea['id'] . '/observaciones')) ?>"
                     href="<?= url('tareas/' . (int) $tarea['id']) ?>#observaciones"
                     aria-label="Ver observaciones" title="Ver observaciones">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                  </a>
                  <?php if ((int) $tarea['creado_por'] === (int) $usuario['id'] && $tarea['estado'] !== 'Cancelado'): ?>
                    <a class="boton-icono" href="<?= e(url('tareas/' . (int) $tarea['id'] . '/editar') . '?volver=' . rawurlencode($filtros['vista'])) ?>" aria-label="Editar tarea" title="Editar tarea">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                    </a>
                  <?php endif; ?>
                  <?php if ($pendiente && (int) $tarea['es_responsable'] === 1): ?>
                    <form method="post" action="<?= e(url('tareas/' . (int) $tarea['id'] . '/entregar') . '?volver=' . rawurlencode($filtros['vista'])) ?>"
                          onsubmit="return confirm('¿Seguro que deseas entregar esta tarea? Se avisará a quien te la asignó.');">
                      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                      <button class="boton boton--mini" type="submit">Entregar</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="panel__vacio">
      <?= $hayFiltros
          ? 'Ninguna tarea coincide con esos filtros.'
          : ($porMi
              ? ($grupo !== '' ? 'No tienes tareas asignadas en este grupo.' : 'Aún no has asignado tareas.')
              : 'No hay tareas en esta vista') ?>
    </p>
  <?php endif; ?>
</section>

<dialog class="modal" id="modal-nueva-tarea" aria-labelledby="modal-nueva-tarea-titulo">
  <div class="modal__cabecera">
    <h2 id="modal-nueva-tarea-titulo">Nueva tarea</h2>
    <button type="button" class="modal__cerrar" id="cerrar-nueva-tarea" aria-label="Cerrar">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
  </div>
  <div class="modal__cuerpo">
    <form method="post" action="<?= url('tareas') ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <div class="campo">
        <label for="titulo">Tarea</label>
        <input type="text" id="titulo" name="titulo" maxlength="200" required>
      </div>

      <div class="campo">
        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="4"></textarea>
      </div>

      <div class="campo">
        <label for="fecha_entrega">Fecha de entrega</label>
        <input type="date" id="fecha_entrega" name="fecha_entrega" required>
      </div>

      <div class="campo">
        <div class="campo__titulo">Responsables</div>
        <div class="selector-responsables">
          <button type="button" class="selector-responsables__trigger" aria-expanded="false">
            <span class="selector-responsables__texto">Seleccionar responsables</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="selector-responsables__lista" hidden>
            <?php foreach ($usuarios as $responsable): ?>
              <label class="selector-responsables__opcion">
                <input type="checkbox" name="responsables[]" value="<?= (int) $responsable['id'] ?>">
                <span><?= e($responsable['nombre']) ?></span>
              </label>
            <?php endforeach; ?>
            <button type="button" class="selector-responsables__confirmar boton boton--mini">Confirmar selección</button>
          </div>
        </div>
      </div>

      <div class="campo">
        <label for="adjuntos">Adjuntos</label>
        <input type="file" id="adjuntos" name="adjuntos[]" multiple accept=".jpg,.jpeg,.png,.pdf">
      </div>

      <div class="modal__acciones">
        <button class="boton boton--acento" type="submit">Crear tarea</button>
      </div>
    </form>
  </div>
</dialog>

<dialog class="modal" id="modal-observaciones" aria-labelledby="modal-observaciones-titulo">
  <div class="modal__cabecera">
    <h2 id="modal-observaciones-titulo">Observaciones</h2>
    <button type="button" class="modal__cerrar" id="cerrar-observaciones" aria-label="Cerrar">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
  </div>
  <div class="modal__cuerpo" id="observaciones-contenido"></div>
</dialog>
