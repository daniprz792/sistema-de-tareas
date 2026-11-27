<?php
/** @var array $tarea */
/** @var string $urlVolverTareas */
/** @var string $vistaVolver */
/** @var array $adjuntos */
/** @var string $responsables */
/** @var array $observaciones */
/** @var array $historial */
/** @var array $estados */
/** @var array $usuario */
/** @var string $csrf */
/** @var bool $esResponsable */
/** @var string|null $errorObservacion */
/** @var bool $puedeEditar */
/** @var bool $puedeObservar */
/** @var bool $puedeEntregar */
/** @var bool $puedeFinalizar */

$fecha = static fn (?string $v): string => $v ? date('d/m/Y', strtotime($v)) : '-';
$fechaHora = static fn (?string $v): string => $v ? date('d/m/Y H:i', strtotime($v)) : '-';
$id = (int) $tarea['id'];
$estado = (string) ($tarea['estado_nombre'] ?? '');
$claseEstado = strtolower(preg_replace('/\s+/', '-', trim($estado)));
$cancelada = $estado === 'Cancelado';
$finalizada = $estado === 'Ejecutado';
$entregada = !empty($tarea['entregada_at']);
$diasEntrega = dias_hasta($tarea['fecha_entrega']);
$vencida = $estado === 'Pendiente' && $diasEntrega < 0;

$nombresVista = [
    'asignadas' => 'Pendientes', 'entregadas' => 'Entregadas', 'completadas' => 'Completadas',
    'asignadas_por_mi' => 'Asignadas por mí', 'vencidas' => 'Vencidas', 'todas' => 'Todas',
];

$etiquetasHistorial = [
    'creada' => 'creó la tarea',
    'estado' => 'cambió el estado',
    'devuelta' => 'devolvió la tarea para corrección',
    'observacion' => 'agregó una observación',
    'titulo' => 'cambió el título',
    'descripcion' => 'cambió la descripción',
    'fecha_entrega' => 'cambió la fecha de entrega',
    'responsables' => 'cambió los responsables',
];

// Adjuntos: los de la tarea por un lado y las evidencias agrupadas por observación
$adjuntosTarea = [];
$evidencias = [];
foreach ($adjuntos as $adjunto) {
    if ($adjunto['observacion_id'] === null) {
        $adjuntosTarea[] = $adjunto;
    } else {
        $evidencias[(int) $adjunto['observacion_id']][] = $adjunto;
    }
}

$tamano = static fn (int $b): string => $b < 1048576 ? max(1, (int) round($b / 1024)) . ' KB' : number_format($b / 1048576, 1) . ' MB';

/** Enlace a un adjunto: imágenes en el visor, PDF en otra pestaña, lo demás se descarga. */
$enlaceAdjunto = static function (array $a, string $clase) use ($tamano): string {
    $esImagen = in_array($a['mime'], ['image/jpeg', 'image/png'], true);
    $esPdf = $a['mime'] === 'application/pdf';
    $href = url('adjuntos/' . (int) $a['id'] . ($esImagen || $esPdf ? '?inline=1' : ''));
    $tipo = $esImagen ? 'IMG' : ($esPdf ? 'PDF' : 'ARCH');
    $attrs = $esImagen
        ? ' class="' . $clase . ' js-ver-adjunto" data-preview-url="' . e($href) . '" data-nombre="' . e($a['nombre_original']) . '"'
        : ' class="' . $clase . '"' . ($esPdf ? ' target="_blank" rel="noopener"' : '');

    return '<a href="' . e($href) . '"' . $attrs . '>'
        . '<span class="archivo__tipo archivo__tipo--' . strtolower($tipo) . '">' . $tipo . '</span>'
        . '<span class="archivo__texto"><span class="archivo__nombre">' . e($a['nombre_original']) . '</span>'
        . '<span class="archivo__peso">' . e($tamano((int) $a['tamano'])) . '</span></span></a>';
};
?>

<nav class="migas" aria-label="Ruta">
  <a href="<?= e($urlVolverTareas) ?>">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    <?= e($nombresVista[$vistaVolver] ?? 'Tareas') ?>
  </a>
  <span aria-hidden="true">/</span>
  <span>#<?= $id ?></span>
</nav>

<div class="detalle__cabecera">
  <div class="detalle__titulo">
    <div class="detalle__chips">
      <span class="estado estado--<?= e($vencida ? 'vencida' : $claseEstado) ?>"><?= e($vencida ? 'Vencida' : $estado) ?></span>
      <?php if ($entregada): ?>
        <?php if (\App\Models\Tarea::entregadaTarde($tarea)): ?>
          <?php $diasTarde = (new \DateTimeImmutable($tarea['fecha_entrega']))
              ->diff(new \DateTimeImmutable(substr($tarea['entregada_at'], 0, 10)))->days; ?>
          <span class="chip chip--rojo">Entregada <?= (int) $diasTarde ?> <?= $diasTarde === 1 ? 'día' : 'días' ?> tarde</span>
        <?php else: ?>
          <span class="chip chip--verde">Entregada a tiempo</span>
        <?php endif; ?>
      <?php elseif ($vencida): ?>
        <span class="chip chip--rojo">Venció hace <?= -$diasEntrega ?> <?= $diasEntrega === -1 ? 'día' : 'días' ?></span>
      <?php endif; ?>
    </div>
    <h1><?= e($tarea['titulo'] ?? 'Tarea') ?></h1>
  </div>

  <?php if ($puedeEditar): ?>
    <div class="detalle__acciones">
      <a class="boton boton--secundario" href="<?= e(url('tareas/' . $id . '/editar') . '?volver=' . rawurlencode($vistaVolver)) ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
        Editar
      </a>
      <form method="post" action="<?= url('tareas/' . $id . '/cancelar') ?>"
            onsubmit="return confirm('¿Cancelar esta tarea? No podrá editarse ni cambiar de estado.');">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="boton boton--peligro" type="submit">Cancelar tarea</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php if ($cancelada): ?>
  <div class="aviso aviso--gris">Esta tarea fue cancelada. Ya no puede editarse ni cambiar de estado.</div>
<?php else: ?>
  <?php
  $pasos = [
      ['Asignada', $fecha($tarea['fecha_asignacion']) . ' · ' . ($tarea['asignado_por'] ?? ''), true],
      ['Entregada', $entregada ? $fechaHora($tarea['entregada_at']) : 'Vence el ' . $fecha($tarea['fecha_entrega']), $entregada],
      ['Finalizada', $finalizada ? 'Completada' : ($entregada ? 'Esperando revisión' : '—'), $finalizada],
  ];
  $actual = $finalizada ? -1 : ($entregada ? 2 : 1);
  ?>
  <ol class="pasos" aria-label="Progreso de la tarea">
    <?php foreach ($pasos as $i => [$nombre, $meta, $hecho]): ?>
      <li class="paso<?= $hecho ? ' paso--hecho' : '' ?><?= $i === $actual ? ' paso--actual' : '' ?>"
          <?= $i === $actual ? 'aria-current="step"' : '' ?>>
        <span class="paso__marca" aria-hidden="true">
          <?php if ($hecho): ?>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
          <?php else: ?>
            <?= $i + 1 ?>
          <?php endif; ?>
        </span>
        <span>
          <span class="paso__nombre"><?= e($nombre) ?></span>
          <span class="paso__meta"><?= e($meta) ?></span>
        </span>
      </li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>

<div class="columnas">
  <div class="columnas__principal">

    <?php if ($puedeFinalizar): ?>
      <section class="aviso aviso--acento">
        <div>
          <h2>Revisión pendiente</h2>
          <p>Esta tarea ya fue entregada. Revisa las observaciones y evidencias; cuando esté bien, finalízala.</p>
        </div>
        <form method="post" action="<?= url('tareas/' . $id . '/finalizar') ?>">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <button class="boton boton--acento" type="submit">Finalizar tarea</button>
        </form>
      </section>
    <?php endif; ?>

    <section class="panel panel--relleno">
      <h2 class="panel__subtitulo">Descripción</h2>
      <p class="detalle__descripcion"><?= nl2br(e($tarea['descripcion'] ?: 'Sin descripción.')) ?></p>
    </section>

    <section class="panel panel--relleno" id="observaciones">
      <h2 class="panel__titulo">Observaciones <span class="contador"><?= count($observaciones) ?></span></h2>

      <?php if ($observaciones): ?>
        <div class="hilo">
          <?php foreach ($observaciones as $observacion): ?>
            <article class="mensaje">
              <span class="avatar <?= clase_avatar($observacion['autor']) ?>" aria-hidden="true"><?= e(iniciales($observacion['autor'])) ?></span>
              <div class="mensaje__burbuja">
                <div class="mensaje__cabecera">
                  <span class="mensaje__autor"><?= e($observacion['autor']) ?></span>
                  <time class="mensaje__fecha" datetime="<?= e($observacion['created_at']) ?>"><?= e($fechaHora($observacion['created_at'])) ?></time>
                </div>
                <?php if ($observacion['texto'] !== ''): ?>
                  <p class="mensaje__texto"><?= nl2br(e($observacion['texto'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($evidencias[(int) $observacion['id']])): ?>
                  <div class="mensaje__archivos">
                    <?php foreach ($evidencias[(int) $observacion['id']] as $a): ?>
                      <?= $enlaceAdjunto($a, 'archivo archivo--chico') ?>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="texto-suave">Todavía no hay observaciones.</p>
      <?php endif; ?>

      <?php if ($puedeObservar): ?>
        <?php if ($errorObservacion): ?>
          <div class="alerta" role="alert"><?= e($errorObservacion) ?></div>
        <?php endif; ?>
        <form class="mensaje mensaje--nuevo" method="post" action="<?= url('tareas/' . $id . '/observaciones') ?>" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <span class="avatar avatar--acento" aria-hidden="true"><?= e(iniciales($usuario['nombre'])) ?></span>
          <div class="mensaje__formulario">
            <div class="campo">
              <label for="texto_observacion">Agregar observación</label>
              <?php $pideCorrecciones = $puedeFinalizar; ?>
              <textarea id="texto_observacion" name="texto" rows="3"
                        placeholder="<?= $pideCorrecciones ? 'Escribe las correcciones que debe hacer el responsable…' : 'Escribe un comentario o adjunta evidencia…' ?>"></textarea>
              <?php if ($pideCorrecciones): ?>
                <small class="texto-suave texto-pequeno">Los responsables recibirán un correo con tu observación.</small>
              <?php endif; ?>
            </div>
            <div class="campo">
              <label for="evidencias">Evidencias</label>
              <input type="file" id="evidencias" name="evidencias[]" multiple accept=".jpg,.jpeg,.png,.pdf">
            </div>
            <?php if ($pideCorrecciones): ?>
              <label class="casilla-devolver">
                <input type="checkbox" name="devolver" value="1" id="devolver">
                <span>
                  <strong>Devolver para corrección</strong>
                  <small>La tarea vuelve a <em>Pendiente</em> y el responsable debe corregirla y entregarla de nuevo</small>
                </span>
              </label>
            <?php endif; ?>
            <div class="mensaje__enviar">
              <button class="boton" type="submit" id="publicar-observacion">Publicar</button>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </section>

    <?php if ($puedeEntregar): ?>
      <section class="panel panel--relleno panel--destacado">
        <h2 class="panel__titulo">Entregar tarea</h2>
        <form method="post" action="<?= e(url('tareas/' . $id . '/entregar') . '?volver=' . rawurlencode($vistaVolver)) ?>" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <div class="campo">
            <label for="texto_entrega">Comentario (opcional)</label>
            <textarea id="texto_entrega" name="texto" rows="3"></textarea>
          </div>
          <div class="campo">
            <label for="evidencias_entrega">Evidencias (opcional)</label>
            <input type="file" id="evidencias_entrega" name="evidencias[]" multiple accept=".jpg,.jpeg,.png,.pdf">
          </div>
          <button class="boton" type="submit">Entregar</button>
        </form>
      </section>
    <?php endif; ?>

  </div>

  <aside class="columnas__lateral">
    <section class="panel panel--relleno">
      <h2 class="panel__subtitulo">Datos</h2>
      <dl class="datos">
        <div>
          <dt>Asignada por</dt>
          <dd><?= e($tarea['asignado_por'] ?? '') ?></dd>
        </div>
        <div>
          <dt>Creada</dt>
          <dd><?= e($fechaHora($tarea['created_at'] ?? null)) ?></dd>
        </div>
        <div>
          <dt>Fecha de entrega</dt>
          <dd class="<?= $vencida ? 'texto-rojo' : '' ?>"><?= e($fecha($tarea['fecha_entrega'] ?? null)) ?></dd>
        </div>
        <div>
          <dt>Entregada</dt>
          <dd><?= e($entregada ? $fechaHora($tarea['entregada_at']) : '—') ?></dd>
        </div>
        <div class="datos__ancho">
          <dt>Responsables</dt>
          <dd class="personas">
            <?php if ($responsables !== ''): ?>
              <?php foreach (explode(', ', $responsables) as $nombre): ?>
                <span class="persona">
                  <span class="avatar avatar--mini <?= clase_avatar($nombre) ?>" aria-hidden="true"><?= e(iniciales($nombre)) ?></span>
                  <?= e($nombre) ?>
                </span>
              <?php endforeach; ?>
            <?php else: ?>
              <span class="texto-suave">Sin asignar</span>
            <?php endif; ?>
          </dd>
        </div>
      </dl>
    </section>

    <section class="panel panel--relleno">
      <h2 class="panel__subtitulo">Adjuntos de la tarea <span class="contador"><?= count($adjuntosTarea) ?></span></h2>
      <?php if ($adjuntosTarea): ?>
        <ul class="archivos">
          <?php foreach ($adjuntosTarea as $a): ?>
            <li><?= $enlaceAdjunto($a, 'archivo') ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="texto-suave">Esta tarea no tiene adjuntos.</p>
      <?php endif; ?>
    </section>

    <section class="panel panel--relleno">
      <h2 class="panel__subtitulo">Historial</h2>
      <?php if ($historial): ?>
        <ol class="linea-tiempo">
          <?php foreach ($historial as $evento): ?>
            <li class="linea-tiempo__item">
              <span class="punto <?= match ($evento['campo']) { 'estado' => 'punto--azul', 'creada' => 'punto--acento', 'devuelta' => 'punto--rojo', default => '' } ?>" aria-hidden="true"></span>
              <div>
                <div>
                  <strong><?= e($evento['autor']) ?></strong>
                  <?= e($etiquetasHistorial[$evento['campo']] ?? $evento['campo']) ?>
                  <?php if ($evento['campo'] === 'estado' && $evento['valor_anterior'] !== null): ?>
                    (<?= e($evento['valor_anterior']) ?> → <?= e($evento['valor_nuevo']) ?>)
                  <?php elseif ($evento['valor_anterior'] !== null): ?>
                    de «<?= e($evento['valor_anterior']) ?>» a «<?= e($evento['valor_nuevo']) ?>»
                  <?php elseif (!in_array($evento['campo'], ['creada', 'observacion'], true) && ($evento['valor_nuevo'] ?? '') !== ''): ?>
                    «<?= e($evento['valor_nuevo']) ?>»
                  <?php endif; ?>
                </div>
                <div class="linea-tiempo__fecha"><?= e($fechaHora($evento['created_at'])) ?></div>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <p class="texto-suave">No hay cambios registrados.</p>
      <?php endif; ?>
    </section>
  </aside>
</div>

<dialog class="modal modal--imagen" id="modal-adjunto" aria-labelledby="modal-adjunto-titulo">
  <div class="modal__cabecera">
    <h2 id="modal-adjunto-titulo">Vista previa del adjunto</h2>
    <button type="button" class="modal__cerrar" id="cerrar-adjunto" aria-label="Cerrar">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
  </div>
  <div class="modal__cuerpo modal-adjunto__cuerpo">
    <img id="imagen-adjunto" alt="">
  </div>
</dialog>
