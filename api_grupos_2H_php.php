<?php
// Devuelve la lista de grupos ordenada por semestre
require "conexion_2J.php";

$consulta = $conexion->query("SELECT id, semestre, nombre FROM grupos ORDER BY semestre, nombre");
echo json_encode($consulta->fetchAll(PDO::FETCH_ASSOC));
