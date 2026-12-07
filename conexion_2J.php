<?php
// Este archivo conecta PHP con MySQL. Los demás archivos PHP lo usan.
// En XAMPP el usuario es "root" y la contraseña está vacía.
$conexion = new PDO(
  "mysql:host=localhost;dbname=calificaciones;charset=utf8mb4",
  "root",
  ""
);
// Le decimos a PHP que responda en formato JSON
header("Content-Type: application/json; charset=utf-8");
