<?php
/** @var array $tarea */
/** @var array $usuarios */
/** @var array $responsablesActuales */
/** @var array $imagenes */
/** @var string $csrf */
/** @var string|null $error */
/** @var string $vistaVolver */
$id = (int) $tarea['id'];
$queryVolver = '?volver=' . rawurlencode($vistaVolver);
?>
<nav class="migas" aria-label="Ruta">
  <a href="<?= e(url('tareas/' . $id) . $queryVolver) ?>">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    Volver al detalle
  </a>
  <span aria-hidden="true">/</span>
  <span>#<?= $id ?></span>
</nav>

<div class="cabecera">
  <div>
    <p class="cabecera__fecha">Editar tarea</p>
    <h1><?= e($tarea['titulo']) ?></h1>
  </div>
</div>

<section class="panel panel--relleno panel--formulario">
  <?php if ($error): ?>
    <div class="alerta" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('tareas/' . $id . '/editar') . $queryVolver) ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <div class="campo">
      <label for="titulo">Tarea</label>
      <input type="text" id="titulo" name="titulo" maxlength="200" required value="<?= e($tarea['titulo']) ?>">
    </div>

    <div class="campo">
      <label for="descripcion">Descripción</label>
      <textarea id="descripcion" name="descripcion" rows="4"><?= e($tarea['descripcion'] ?? '') ?></textarea>
    </div>

    <div class="campo">
      <label for="fecha_entrega">Fecha de entrega</label>
      <input type="date" id="fecha_entrega" name="fecha_entrega" required value="<?= e($tarea['fecha_entrega']) ?>">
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
            <?php $rid = (int) $responsable['id']; ?>
            <label class="selector-responsables__opcion">
              <input type="checkbox" name="responsables[]" value="<?= $rid ?>"
                     <?= in_array($rid, $responsablesActuales, true) ? 'checked' : '' ?>>
              <span><?= e($responsable['nombre']) ?></span>
            </label>
          <?php endforeach; ?>
          <button type="button" class="selector-responsables__confirmar boton boton--mini">Confirmar selección</button>
        </div>
      </div>
    </div>

    <div class="campo">
      <label for="imagen">Agregar o reemplazar imagen</label>
      <?php if ($imagenes): ?>
        <label for="reemplazar_imagen_id" class="texto-suave texto-pequeno">Imagen que quieres reemplazar</label>
        <select id="reemplazar_imagen_id" name="reemplazar_imagen_id">
          <option value="">Agregar como imagen nueva</option>
          <?php foreach ($imagenes as $imagen): ?>
            <option value="<?= (int) $imagen['id'] ?>"><?= e($imagen['nombre_original']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png">
    </div>

    <div class="formulario__acciones">
      <button class="boton" type="submit">Guardar cambios</button>
      <a class="boton boton--secundario" href="<?= e(url('tareas/' . $id) . $queryVolver) ?>">Descartar</a>
    </div>
  </form>
</section>
