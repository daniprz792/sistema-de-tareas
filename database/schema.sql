
--Base de datos del sistema de tickets / tareas
--Ejecutar en phpMyAdmin o:  mysql -u root < database/schema.sql
--
--Es re-ejecutable: usa IF NOT EXISTS / INSERT IGNORE y no borra datos.
--No incluye usuarios. Para crear el primero:
--   php tools/crear_usuario.php "Nombre Apellido" usuario correo@empresa.com "ClaveSegura" admin_liga

CREATE DATABASE IF NOT EXISTS ticket_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticket_db;

--Catálogos

CREATE TABLE IF NOT EXISTS roles (
  id     TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL,
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--Los ids importan: usuarios.rol_id apunta a ellos.
--El código solo distingue 'admin_liga' del resto; 'mecca' y 'usuario' existen en la BD actual.
INSERT IGNORE INTO roles (id, nombre) VALUES
  (1, 'admin_liga'),
  (2, 'usuario_liga'),
  (3, 'usuario_mecca'),
  (4, 'mecca'),
  (5, 'usuario');

CREATE TABLE IF NOT EXISTS estados (
  id     TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL,
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--El código busca estos nombres exactos (Tarea::estadoIdPorNombre y los filtros de conteo).
--tareas.estado_id usa DEFAULT 1 = 'Pendiente', por eso el orden de los ids es fijo.
INSERT IGNORE INTO estados (id, nombre) VALUES
  (1, 'Pendiente'),
  (2, 'En Proceso'),
  (3, 'Ejecutado'),
  (4, 'Cancelado');

--Usuarios

CREATE TABLE IF NOT EXISTS usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rol_id        TINYINT UNSIGNED NOT NULL DEFAULT 2,
  nombre        VARCHAR(100) NOT NULL,
  usuario       VARCHAR(50)  NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,          --password_hash(), NUNCA texto plano
  activo        TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_acceso DATETIME     NULL,
  UNIQUE KEY usuario (usuario),
  UNIQUE KEY email (email),
  KEY fk_usuarios_rol (rol_id),
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--Tareas

CREATE TABLE IF NOT EXISTS tareas (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo           VARCHAR(200) NOT NULL,
  descripcion      TEXT NULL,
  estado_id        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  fecha_asignacion DATE NOT NULL,
  fecha_entrega    DATE NOT NULL,
  entregada_at     DATETIME NULL,               --se llena al pasar a 'En Proceso' (entrega)
  primera_entrega_at DATETIME NULL,             -- primera entrega; se conserva si la tarea se devuelve y se corrige a tiempo
  creado_por       INT UNSIGNED NOT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY fk_tareas_creador (creado_por),
  KEY idx_tareas_estado_entrega (estado_id, fecha_entrega),
  KEY idx_tareas_created (created_at),
  CONSTRAINT fk_tareas_creador FOREIGN KEY (creado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_tareas_estado  FOREIGN KEY (estado_id)  REFERENCES estados (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--Una tarea puede tener varios responsables
CREATE TABLE IF NOT EXISTS tarea_responsables (
  tarea_id   INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (tarea_id, usuario_id),
  KEY idx_resp_usuario (usuario_id),
  CONSTRAINT fk_resp_tarea   FOREIGN KEY (tarea_id)   REFERENCES tareas (id) ON DELETE CASCADE,
  CONSTRAINT fk_resp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--texto puede ir vacío ('') cuando solo se adjunta una evidencia
CREATE TABLE IF NOT EXISTS tarea_observaciones (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tarea_id   INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  texto      TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY fk_obs_usuario (usuario_id),
  KEY idx_obs_tarea (tarea_id),
  CONSTRAINT fk_obs_tarea   FOREIGN KEY (tarea_id)   REFERENCES tareas (id) ON DELETE CASCADE,
  CONSTRAINT fk_obs_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--observacion_id NULL = adjunto de la tarea; con valor = evidencia de una observación.
--'ruta' es el nombre del archivo dentro de storage/uploads/ (fuera de public/).
CREATE TABLE IF NOT EXISTS adjuntos (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tarea_id        INT UNSIGNED NOT NULL,
  observacion_id  INT UNSIGNED NULL,
  usuario_id      INT UNSIGNED NOT NULL,
  nombre_original VARCHAR(255) NOT NULL,
  ruta            VARCHAR(255) NOT NULL,
  mime            VARCHAR(100) NOT NULL,
  tamano          INT UNSIGNED NOT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY fk_adj_obs (observacion_id),
  KEY fk_adj_usuario (usuario_id),
  KEY idx_adj_tarea (tarea_id),
  CONSTRAINT fk_adj_tarea   FOREIGN KEY (tarea_id)       REFERENCES tareas (id) ON DELETE CASCADE,
  CONSTRAINT fk_adj_obs     FOREIGN KEY (observacion_id) REFERENCES tarea_observaciones (id) ON DELETE SET NULL,
  CONSTRAINT fk_adj_usuario FOREIGN KEY (usuario_id)     REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--campo: creada | estado | observacion | titulo | descripcion | fecha_entrega | responsables
CREATE TABLE IF NOT EXISTS tarea_historial (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tarea_id       INT UNSIGNED NOT NULL,
  usuario_id     INT UNSIGNED NOT NULL,
  campo          VARCHAR(30) NOT NULL,
  valor_anterior TEXT NULL,
  valor_nuevo    TEXT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY fk_hist_usuario (usuario_id),
  KEY idx_hist_tarea (tarea_id, created_at),
  CONSTRAINT fk_hist_tarea   FOREIGN KEY (tarea_id)   REFERENCES tareas (id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--Cola de correos: la app solo encola (App\Services\Correo::encolar) y
--tools/enviar_correos.php los envía (programado cada minuto, ver LEEME.md)
--estado es VARCHAR y no ENUM: el script escribe 'pendiente', 'enviado' y 'error'
--(y lee 'fallido' por compatibilidad). Con un ENUM sin 'error' el valor se guardaba vacío.

CREATE TABLE IF NOT EXISTS cola_correos (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  destinatario VARCHAR(254) NOT NULL,
  asunto       VARCHAR(255) NOT NULL,
  cuerpo       MEDIUMTEXT NOT NULL,
  estado       VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  intentos     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ultimo_error VARCHAR(500) NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  enviado_at   DATETIME NULL,
  KEY idx_cola_correos_estado_intentos (estado, intentos, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--Intentos fallidos de inicio de sesión (límite contra fuerza bruta, ver App\Models\IntentoLogin)
CREATE TABLE IF NOT EXISTS login_intentos (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario    VARCHAR(100) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_intentos_usuario (usuario, created_at),
  KEY idx_login_intentos_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
