<?php
/**
 * Fila de tarjetas de resumen. La incluyen home.php y tareas/index.php.
 * @var array       $conteos   resultado de Tarea::conteos() o Tarea::conteosAsignadasPorMi()
 * @var array       $tarjetas  claves de vista a mostrar, en orden
 * @var bool        $porMi     (opcional) true = tarjetas de "Asignadas por mí": lo que el usuario asignó a otros
 * @var string|null $grupo     (opcional) tarjeta seleccionada dentro de "Asignadas por mí"
 */
$porMi = $porMi ?? false;
$grupo = $grupo ?? '';

$definiciones = $porMi
    ? [
        'asignadas'   => ['Pendientes', 'Te deben entregar', ''],
        'entregadas'  => ['Por revisar', 'Ya entregaron, revísalas', 'resumen__tarjeta--azul'],
        'vencidas'    => ['Vencidas', '', ''],
        'completadas' => ['Completadas', 'Finalizadas por ti', 'resumen__tarjeta--verde'],
    ]
    : [
        'asignadas'        => ['Pendientes', 'Por entregar', ''],
        'entregadas'       => ['Por revisar', 'Entregadas, esperan revisión', 'resumen__tarjeta--azul'],
        'vencidas'         => ['Vencidas', '', ''],
        'completadas'      => ['Completadas', 'Finalizadas', 'resumen__tarjeta--verde'],
        'asignadas_por_mi' => ['Asignadas por mí', 'Tareas que tú asignaste', ''],
    ];
?>
<section class="resumen" aria-label="<?= $porMi ? 'Resumen de las tareas que asignaste' : 'Resumen de tareas' ?>">
  <?php foreach ($tarjetas as $clave): ?>
    <?php
    [$etiqueta, $nota, $variante] = $definiciones[$clave];
    $n = (int) ($conteos[$clave] ?? 0);
    if ($clave === 'vencidas') {
        $nota = $n > 0 ? ($porMi ? 'No entregaron a tiempo' : 'Requieren atención') : 'Todo al día';
        $variante = $n > 0 ? 'resumen__tarjeta--alerta' : '';
    }

    // En "Asignadas por mí" la tarjeta filtra la lista; si ya está elegida, el clic la quita
    $activa = $porMi && $grupo === $clave;
    $href = $porMi
        ? url('tareas') . '?vista=asignadas_por_mi' . ($activa ? '' : '&grupo=' . $clave)
        : url('tareas') . '?vista=' . $clave;
    ?>
    <a class="resumen__tarjeta <?= $variante ?><?= $activa ? ' resumen__tarjeta--activa' : '' ?>"
       href="<?= e($href) ?>"<?= $activa ? ' aria-current="true"' : '' ?>>
      <span class="resumen__etiqueta"><?= e($etiqueta) ?></span>
      <span class="resumen__numero"><?= $n ?></span>
      <span class="resumen__nota"><?= e($nota) ?></span>
    </a>
  <?php endforeach; ?>
</section>
