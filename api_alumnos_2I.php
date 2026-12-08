<?php
// Devuelve los alumnos de un grupo con sus calificaciones
// Se usa así: api_alumnos_2I.php?grupo_id=1
require "conexion_2J.php";

$grupo_id = $_GET["grupo_id"];

$consulta = $conexion->prepare(
  "SELECT a.id, a.nombre, c.tareas, c.examen, c.proyecto, c.participacion
   FROM alumnos a
   LEFT JOIN calificaciones c ON c.alumno_id = a.id
   WHERE a.grupo_id = ?"
);
$consulta->execute([$grupo_id]);
echo json_encode($consulta->fetchAll(PDO::FETCH_ASSOC));
