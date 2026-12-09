-- Crear base de datos y tablas para el selector de alumnos
-- Ejecutar en phpMyAdmin o: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS selector_alumnos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE selector_alumnos;

CREATE TABLE IF NOT EXISTS students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  photo MEDIUMTEXT NULL,
  selected TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(64) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value)
VALUES ('selection_limit', '5');
