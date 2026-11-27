<?php
/** @var array $tarea */
/** @var array $observaciones */
?>
<div class="observaciones-modal">
  <h3><?= e($tarea['titulo'] ?? 'Tarea') ?></h3>

  <?php if ($observaciones): ?>
    <div class="hilo">
      <?php foreach ($observaciones as $observacion): ?>
        <article class="mensaje">
          <span class="avatar <?= clase_avatar($observacion['autor']) ?>" aria-hidden="true"><?= e(iniciales($observacion['autor'])) ?></span>
          <div class="mensaje__burbuja">
            <div class="mensaje__cabecera">
              <span class="mensaje__autor"><?= e($observacion['autor']) ?></span>
              <time class="mensaje__fecha" datetime="<?= e($observacion['created_at']) ?>"><?= e(date('d/m/Y H:i', strtotime($observacion['created_at']))) ?></time>
            </div>
            <?php if (($observacion['texto'] ?? '') !== ''): ?>
              <p class="mensaje__texto"><?= nl2br(e($observacion['texto'])) ?></p>
            <?php else: ?>
              <p class="mensaje__texto texto-suave">(Evidencia adjunta)</p>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="texto-suave">No hay observaciones todavía.</p>
  <?php endif; ?>

  <p>
    <a href="<?= url('tareas/' . (int) ($tarea['id'] ?? 0)) ?>#observaciones">Abrir detalle de la tarea</a>
  </p>
</div>
