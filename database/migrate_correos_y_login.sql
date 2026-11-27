-- Migración: cola de correos activa + límite de intentos de inicio de sesión.
-- Ejecutar una sola vez sobre una base existente (schema.sql ya incluye estos cambios).

-- 1. Cola de correos: guardar el último error de envío para poder revisarlo
--    (estado pasa a VARCHAR: incluye migrate_cola_correos_estado.sql, por si no se había aplicado)
ALTER TABLE cola_correos
  ADD COLUMN ultimo_error VARCHAR(500) NULL AFTER intentos,
  MODIFY COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  MODIFY COLUMN cuerpo MEDIUMTEXT NOT NULL; -- los correos HTML pueden superar los 64 KB de TEXT

-- 2. Los correos que quedaron en la cola del sistema anterior (texto plano, ya desactualizados)
--    no se envían: se marcan como descartados al activar el envío automático.
UPDATE cola_correos
   SET estado = 'descartado'
 WHERE estado IN ('', 'pendiente', 'error', 'fallido');

-- 3. Intentos fallidos de inicio de sesión (para bloquear ataques de fuerza bruta)
CREATE TABLE IF NOT EXISTS login_intentos (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario    VARCHAR(100) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_intentos_usuario (usuario, created_at),
  KEY idx_login_intentos_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
