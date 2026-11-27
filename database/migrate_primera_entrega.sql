-- Guarda la fecha de la PRIMERA entrega de cada tarea.
-- Si la tarea se devuelve para corrección y se vuelve a entregar antes de la fecha límite,
-- se conserva esta fecha como fecha de entrega (sigue "a tiempo").

ALTER TABLE tareas
  ADD COLUMN primera_entrega_at DATETIME NULL AFTER entregada_at;

-- Rellena las tareas existentes: la primera vez que pasaron a 'En Proceso' según el historial,
-- o, si no hay historial, la fecha de entrega actual.
UPDATE tareas t
LEFT JOIN (
  SELECT tarea_id, MIN(created_at) AS primera
  FROM tarea_historial
  WHERE campo = 'estado' AND valor_nuevo = 'En Proceso'
  GROUP BY tarea_id
) h ON h.tarea_id = t.id
SET t.primera_entrega_at = COALESCE(h.primera, t.entregada_at)
WHERE t.primera_entrega_at IS NULL;
