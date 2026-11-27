<?php
/**
 * Panel de inicio.
 * @var array              $usuario
 * @var array              $conteos         Tarea::conteos()
 * @var array              $proximas        Tarea::proximasEntregas()
 * @var array              $revision        ['total' => int, 'tareas' => array]
 * @var \DateTimeImmutable $lunes
 * @var array              $entregasSemana  ['Y-m-d' => n]
 * @var array              $cumplimiento    ['a_tiempo' => n, 'tarde' => n]
 * @var array              $actividad       Historial::reciente()
 */
$primerNombre = explode(' ', trim($usuario['nombre']))[0];
$hora = (int) date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

$plural = static fn (int $n, string $uno, string $varios): string => $n . ' ' . ($n === 1 ? $uno : $varios);
$avisos = [];
if ($conteos['vencidas'] > 0) {
    $avisos[] = '<strong class="texto-rojo">' . e($plural($conteos['vencidas'], 'tarea vencida', 'tareas vencidas')) . '</strong>';
}
if ($revision['total'] > 0) {
    $avisos[] = '<strong class="texto-azul">' . e($plural($revision['total'], 'entrega por revisar', 'entregas por revisar')) . '</strong>';
}

$meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$diasSemana = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
$hoy = date('Y-m-d');

$totalMes = $cumplimiento['a_tiempo'] + $cumplimiento['tarde'];
$porcentaje = $totalMes > 0 ? (int) round($cumplimiento['a_tiempo'] * 100 / $totalMes) : null;
$mesActual = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
              'septiembre', 'octubre', 'noviembre', 'diciembre'][(int) date('n') - 1];

$hace = static function (string $fecha): string {
    $seg = time() - strtotime($fecha);
    if ($seg < 3600) {
        return 'Hace ' . max(1, intdiv($seg, 60)) . ' min';
    }
    if ($seg < 86400) {
        return 'Hace ' . intdiv($seg, 3600) . ' h';
    }
    $dias = intdiv($seg, 86400);
    return $dias < 7 ? 'Hace ' . $dias . ($dias === 1 ? ' día' : ' días') : date('d/m/Y', strtotime($fecha));
};

$verbo = static function (array $h): string {
    if ($h['campo'] === 'estado') {
        return match ($h['valor_nuevo']) {
            'En Proceso' => 'entregó',
            'Ejecutado'  => 'finalizó',
            'Cancelado'  => 'canceló',
            default      => 'cambió el estado de',
        };
    }
    return match ($h['campo']) {
        'creada'      => 'creó',
        'observacion' => 'comentó en',
        'devuelta'    => 'devolvió para corrección',
        default       => 'editó',
    };
};
$puntoActividad = static fn (array $h): string => match (true) {
    $h['campo'] === 'estado' && $h['valor_nuevo'] === 'Ejecutado' => 'punto--verde',
    $h['campo'] === 'estado' => 'punto--azul',
    $h['campo'] === 'creada' => 'punto--acento',
    $h['campo'] === 'devuelta' => 'punto--rojo',
    default => '',
};
?>
<div class="banda">
<div class="cabecera">
  <div>
    <p class="cabecera__fecha"><?= e(ucfirst(fecha_larga())) ?></p>
    <h1><?= e($saludo . ', ' . $primerNombre) ?></h1>
    <p class="cabecera__sub">
      <?= $avisos ? 'Tienes ' . implode(' y ', $avisos) . '.' : 'Todo al día: no tienes pendientes urgentes' ?>
    </p>
  </div>
  <a class="boton boton--acento" href="<?= e(url('tareas') . '?nueva=1') ?>">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    Nueva tarea
  </a>
</div>

<?php $tarjetas = ['asignadas', 'entregadas', 'vencidas', 'asignadas_por_mi']; require __DIR__ . '/tareas/_resumen.php'; ?>
</div>

<div class="columnas">
  <div class="columnas__principal">

    <section class="panel">
      <div class="panel__cabecera">
        <h2 class="panel__titulo">Requieren tu atencion</h2>
        <a href="<?= e(url('tareas') . '?vista=asignadas') ?>">Ver pendientes</a>
      </div>
      <?php if ($proximas): ?>
        <ul class="lista">
          <?php foreach ($proximas as $t): ?>
            <?php
            $dias = dias_hasta($t['fecha_entrega']);
            $tono = $dias < 0 ? 'rojo' : ($dias <= 2 ? 'amarillo' : 'gris');
            $rel = match (true) {
                $dias < -1  => 'Vencida · ' . -$dias . ' días',
                $dias === -1 => 'Vencida · 1 día',
                $dias === 0 => 'Vence hoy',
                $dias === 1 => 'Mañana',
                default     => 'En ' . $dias . ' días',
            };
            $f = strtotime($t['fecha_entrega']);
            ?>
            <li>
              <a class="lista__fila" href="<?= e(url('tareas/' . (int) $t['id']) . '?volver=asignadas') ?>">
                <span class="fecha-caja fecha-caja--<?= $tono ?>">
                  <span class="fecha-caja__mes"><?= $meses[(int) date('n', $f) - 1] ?></span>
                  <span class="fecha-caja__dia"><?= date('j', $f) ?></span>
                </span>
                <span class="lista__texto">
                  <span class="lista__titulo"><?= e($t['titulo']) ?></span>
                  <span class="lista__meta">#<?= (int) $t['id'] ?> · Asignada por <?= e($t['asignado_por']) ?></span>
                </span>
                <span class="chip chip--<?= $tono ?>"><?= e($rel) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="panel__vacio">No tienes tareas pendientes</p>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel__cabecera">
        <h2 class="panel__titulo">Entregas por revisar <span class="contador"><?= (int) $revision['total'] ?></span></h2>
        <a href="<?= e(url('tareas') . '?vista=entregadas') ?>">Ver entregadas</a>
      </div>
      <?php if ($revision['tareas']): ?>
        <ul class="lista">
          <?php foreach ($revision['tareas'] as $t): ?>
            <?php
            $tarde = \App\Models\Tarea::entregadaTarde($t);
            $nombres = explode(', ', $t['responsables']);
            ?>
            <li class="lista__fila">
              <span class="avatar <?= clase_avatar($nombres[0]) ?>" aria-hidden="true"><?= e(iniciales($nombres[0])) ?></span>
              <span class="lista__texto">
                <a class="lista__titulo" href="<?= e(url('tareas/' . (int) $t['id']) . '?volver=entregadas') ?>"><?= e($t['titulo']) ?></a>
                <span class="lista__meta">
                  <?= e($t['responsables']) ?> · <?= $t['entregada_at'] ? e($hace($t['entregada_at'])) : '' ?> ·
                  <span class="<?= $tarde ? 'texto-rojo' : 'texto-verde' ?>"><?= $tarde ? 'entregada tarde' : 'a tiempo' ?></span>
                </span>
              </span>
              <a class="boton boton--secundario boton--mini" href="<?= e(url('tareas/' . (int) $t['id']) . '?volver=entregadas') ?>">Revisar</a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="panel__vacio">no hay entregas esperando tu revision</p>
      <?php endif; ?>
    </section>
  </div>

  <div class="columnas__lateral">

    <section class="panel panel--relleno">
      <h2 class="panel__titulo">Esta semana</h2>
      <ol class="semana">
        <?php for ($i = 0; $i < 7; $i++): ?>
          <?php
          $dia = $lunes->modify("+{$i} days");
          $clave = $dia->format('Y-m-d');
          $n = $entregasSemana[$clave] ?? 0;
          ?>
          <li class="semana__dia<?= $clave === $hoy ? ' semana__dia--hoy' : '' ?>">
            <span class="semana__nombre"><?= $diasSemana[$i] ?></span>
            <span class="semana__numero"><?= $dia->format('j') ?></span>
            <?php if ($n > 0): ?>
              <span class="semana__cuenta" aria-label="<?= $n ?> <?= $n === 1 ? 'entrega' : 'entregas' ?>"><?= $n ?></span>
            <?php else: ?>
              <span class="semana__vacio" aria-label="Sin entregas">—</span>
            <?php endif; ?>
          </li>
        <?php endfor; ?>
      </ol>
      <p class="texto-suave texto-pequeno">Tareas pendientes que vencen cada dia</p>
    </section>

    <section class="panel panel--relleno">
      <h2 class="panel__titulo">Cumplimiento de <?= e($mesActual) ?></h2>
      <?php if ($porcentaje !== null): ?>
        <div class="cumplimiento">
          <span class="cumplimiento__numero"><?= $porcentaje ?>%</span>
          <span class="texto-suave">entregadas a tiempo</span>
        </div>
        <div class="barra-progreso" role="img"
             aria-label="<?= $cumplimiento['a_tiempo'] ?> a tiempo, <?= $cumplimiento['tarde'] ?> tarde">
          <span class="barra-progreso__a-tiempo" style="width: <?= $porcentaje ?>%"></span>
          <span class="barra-progreso__tarde" style="width: <?= 100 - $porcentaje ?>%"></span>
        </div>
        <div class="leyenda">
          <span><span class="leyenda__muestra leyenda__muestra--verde"></span><?= $cumplimiento['a_tiempo'] ?> a tiempo</span>
          <span><span class="leyenda__muestra leyenda__muestra--acento"></span><?= $cumplimiento['tarde'] ?> tarde</span>
        </div>
      <?php else: ?>
        <p class="texto-suave">Aun no hay entregas este mes</p>
      <?php endif; ?>
    </section>

    <section class="panel panel--relleno">
      <h2 class="panel__titulo">Actividad reciente</h2>
      <?php if ($actividad): ?>
        <ol class="linea-tiempo">
          <?php foreach ($actividad as $h): ?>
            <li class="linea-tiempo__item">
              <span class="punto <?= $puntoActividad($h) ?>" aria-hidden="true"></span>
              <div>
                <div>
                  <strong><?= e($h['autor']) ?></strong> <?= e($verbo($h)) ?>
                  <a href="<?= e(url('tareas/' . (int) $h['tarea_id'])) ?>"><?= e($h['titulo']) ?></a>
                </div>
                <div class="linea-tiempo__fecha"><?= e($hace($h['created_at'])) ?></div>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <p class="texto-suave">sin movimientos todavia</p>
      <?php endif; ?>
    </section>
  </div>
</div>
