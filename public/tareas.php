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
  <title>Tareas</title>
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
    <h1>Tareas</h1>

    <form method="get" action="/tareas" class="filtros" id="filtros">
      <select name="estado_id">
        <option value="0">Todos los estados</option>
        <?php foreach ($estados as $es): ?>
          <option value="<?= (int) $es['id'] ?>" <?= $filtros['estado_id'] === (int) $es['id'] ? 'selected' : '' ?>>
            <?= e($es['nombre']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select name="responsable_id">
        <option value="0">Todos los responsables</option>
        <?php foreach ($usuarios as $us): ?>
          <option value="<?= (int) $us['id'] ?>" <?= $filtros['responsable_id'] === (int) $us['id'] ? 'selected' : '' ?>>
            <?= e($us['nombre']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <input type="date" name="desde" value="<?= e($filtros['desde']) ?>">
      <input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>">
      <button class="boton">Filtrar</button>
    </form>

    <div class="tabla">
      <table>
        <thead>
          <tr>
            <th>Título</th>
            <th>Responsables</th>
            <th>Asignada</th>
            <th>Entrega</th>
            <th>Estado</th>
          </tr>
        </thead>
        <tbody> 
          <?php foreach ($tareas as $t): ?>
            <tr>
              <td><a href="/tareas/<?= (int) $t['id'] ?>"><?= e($t['titulo']) ?></a></td>
              <td><?= e($t['responsables']) ?></td>
              <td><?= e($t['fecha_asignacion']) ?></td>
              <td><?= e($t['fecha_entrega']) ?></td>
              <td>
                <div class="estado estado--<?= e(strtolower(str_replace(' ', '-', $t['estado']))) ?>">
                  <?= e($t['estado']) ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (!$tareas): ?>
            <tr><td colspan="5">No hay tareas para mostrar.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="tarjeta" id="nueva">
      <h2>Nueva tarea</h2>
      <form method="post" action="/tareas" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <div class="campo">
          <label for="titulo">Título</label>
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
          <div class="lista-checks">
            <?php foreach ($usuarios as $us): ?>
              <div class="check">
                <input type="checkbox" id="resp<?= (int) $us['id'] ?>" name="responsables[]" value="<?= (int) $us['id'] ?>">
                <label for="resp<?= (int) $us['id'] ?>"><?= e($us['nombre']) ?></label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="campo">
          <label for="adjuntos">Adjuntos (JPG, PNG o PDF, máx. 5 MB)</label>
          <input type="file" id="adjuntos" name="adjuntos[]" multiple accept=".jpg,.jpeg,.png,.pdf">
        </div>

        <button class="boton">Crear tarea</button>
      </form>
    </div>
  </div>

  <script src="/js/app.js"></script>
</body>
</html>