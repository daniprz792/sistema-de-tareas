<?php
/**
 * Fila de tarjetas de resumen. La incluyen home.php y tareas/index.php.
 * @var array $conteos   resultado de Tarea::conteos()
 * @var array $tarjetas  claves de vista a mostrar, en orden
 */
$definiciones = [
    'asignadas'        => ['Pendientes', 'Por entregar', ''],
    'entregadas'       => ['Por revisar', 'Entregadas, esperan revisión', 'resumen__tarjeta--azul'],
    'vencidas'         => ['Vencidas', '', ''],
    'completadas'      => ['Completadas', 'Finalizadas', 'resumen__tarjeta--verde'],
    'asignadas_por_mi' => ['Asignadas por mí', 'Tareas que tú asignaste', ''],
];
?>
<section class="resumen" aria-label="Resumen de tareas">
  <?php foreach ($tarjetas as $clave): ?>
    <?php
    [$etiqueta, $nota, $variante] = $definiciones[$clave];
    $n = (int) ($conteos[$clave] ?? 0);
    if ($clave === 'vencidas') {
        $nota = $n > 0 ? 'Requieren atención' : 'Todo al día';
        $variante = $n > 0 ? 'resumen__tarjeta--alerta' : '';
    }
    ?>
    <a class="resumen__tarjeta <?= $variante ?>" href="<?= e(url('tareas') . '?vista=' . $clave) ?>">
      <span class="resumen__etiqueta"><?= e($etiqueta) ?></span>
      <span class="resumen__numero"><?= $n ?></span>
      <span class="resumen__nota"><?= e($nota) ?></span>
    </a>
  <?php endforeach; ?>
</section>
