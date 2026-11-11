-- =========================================================
-- Base de datos del sistema de tickets (módulo: login)
-- Ejecutar en phpMyAdmin o:  mysql -u root < database/schema.sql
-- Las tablas de los siguientes módulos se agregan al final.
-- =========================================================

CREATE DATABASE IF NOT EXISTS ticket_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticket_db;

CREATE TABLE IF NOT EXISTS roles (
  id     TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (id, nombre) VALUES
  (1, 'admin'),
  (2, 'usuario');

CREATE TABLE IF NOT EXISTS usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,          -- generado con password_hash(), NUNCA texto plano
  rol_id        TINYINT UNSIGNED NOT NULL DEFAULT 2,
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- Para crear el primer usuario NO insertes aquí la contraseña:
--   php tools/crear_usuario.php "Nombre Apellido" correo@empresa.com "ClaveSegura" admin
