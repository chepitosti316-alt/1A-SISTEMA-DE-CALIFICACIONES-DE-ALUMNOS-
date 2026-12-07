-- 1. Crear la base de datos
CREATE DATABASE IF NOT EXISTS calificaciones CHARACTER SET utf8mb4;
USE calificaciones;

-- 2. Tabla de grupos (ej. 3°A)
CREATE TABLE grupos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  semestre INT NOT NULL DEFAULT 1,
  nombre VARCHAR(50) NOT NULL
);

-- 3. Tabla de alumnos (cada alumno pertenece a un grupo)
CREATE TABLE alumnos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  grupo_id INT NOT NULL,
  FOREIGN KEY (grupo_id) REFERENCES grupos(id)
);

-- 4. Tabla de calificaciones (una fila por alumno, de 0 a 10)
CREATE TABLE calificaciones (
  alumno_id INT PRIMARY KEY,
  tareas DECIMAL(3,1) DEFAULT 0,
  examen DECIMAL(3,1) DEFAULT 0,
  proyecto DECIMAL(3,1) DEFAULT 0,
  participacion DECIMAL(3,1) DEFAULT 0,
  FOREIGN KEY (alumno_id) REFERENCES alumnos(id)
);

-- 5. Datos de ejemplo
INSERT INTO grupos (semestre, nombre) VALUES (3,'3°A'), (3,'3°B');
INSERT INTO alumnos (nombre, grupo_id) VALUES
 ('Ana Torres',1), ('Bruno Salinas',1), ('Camila Ríos',1),
 ('Gabriela Mora',2), ('Héctor Vela',2), ('Irene Soto',2);
INSERT INTO calificaciones VALUES
 (1,9,8.5,9,10), (2,6,5,7,8), (3,10,9,9.5,9),
 (4,9,9.5,10,10), (5,5,4,6,6), (6,8,8,7.5,9);
