<?php
/** @var array $tarea */
/** @var array $estados */
/** @var array $observaciones */
/** @var array $historial */
/** @var array $usuario */
/** @var string $csrf */
?>



<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($tarea['titulo']) ?></title>
  <link rel="stylesheet" href="/css/normalize.css">
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <div class="barra">
    <a href="/" class="barra__marca">Plataforma de tareas</a>
    <div class="barra__menu">
      <a href="/tareas">Tareas</a>
      <div class="barra__usuario"><?= e($usuario['nombre']) ?></div>
      <form method="post" action="/logout">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="boton-link">Salir</button>
      </form>
    </div>
  </div>

  <div class="contenedor">
    <a href="/tareas">&larr; Volver</a>
    <h1><?= e($tarea['titulo']) ?></h1>

    <div class="detalle">
      <div class="estado estado--<?= e(strtolower(str_replace(' ', '-', $tarea['estado_nombre']))) ?>">
        <?= e($tarea['estado_nombre']) ?>
      </div>
      <div class="detalle__dato">Asignada: <?= e($tarea['fecha_asignacion']) ?></div>
      <div class="detalle__dato">Entrega: <?= e($tarea['fecha_entrega']) ?></div>
    </div>

    <div class="tarjeta"><?= nl2br(e($tarea['descripcion'])) ?></div>

    <div class="tarjeta">
      <h2>Cambiar estado</h2>
      <form method="post" action="/tareas/<?= (int) $tarea['id'] ?>/estado" class="en-linea">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <select name="estado_id">
          <?php foreach ($estados as $es): ?>
            <option value="<?= (int) $es['id'] ?>" <?= (int) $tarea['estado_id'] === (int) $es['id'] ? 'selected' : '' ?>>
              <?= e($es['nombre']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button class="boton">Actualizar</button>
      </form>
    </div>

    <div class="tarjeta">
      <h2>Observaciones</h2>

      <?php foreach ($observaciones as $o): ?>
        <div class="observacion">
          <div class="observacion__autor"><?= e($o['autor']) ?></div>
          <div class="observacion__fecha"><?= e($o['created_at']) ?></div>
          <div class="observacion__texto"><?= nl2br(e($o['texto'])) ?></div>
        </div>
      <?php endforeach; ?>

      <form method="post" action="/tareas/<?= (int) $tarea['id'] ?>/observaciones" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <div class="campo">
          <label for="texto">Nueva observación</label>
          <textarea id="texto" name="texto" rows="3" required></textarea>
        </div>

        <div class="campo">
          <label for="evidencias">Evidencias</label>
          <input type="file" id="evidencias" name="evidencias[]" multiple accept=".jpg,.jpeg,.png,.pdf">
        </div>

        <button class="boton">Agregar</button>
      </form>
    </div>

    <div class="tarjeta">
      <h2>Historial</h2>

      <?php foreach ($historial as $h): ?>
        <div class="historial__item">
          <div class="historial__fecha"><?= e($h['created_at']) ?></div>
          <div class="historial__texto">
            <strong><?= e($h['autor']) ?></strong>: <?= e($h['campo']) ?>
            <?php if ($h['valor_anterior'] !== null): ?>
              de «<?= e($h['valor_anterior']) ?>» a «<?= e($h['valor_nuevo']) ?>»
            <?php else: ?>
              «<?= e($h['valor_nuevo']) ?>»
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <script src="/js/app.js"></script>
</body>
</html>