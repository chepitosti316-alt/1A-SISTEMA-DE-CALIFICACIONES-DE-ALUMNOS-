<?php
// Guarda una calificación. Recibe: alumno_id, campo y valor
require "conexion_2J.php";

$datos = json_decode(file_get_contents("php://input"), true);

// Solo permitimos estos campos (por seguridad)
$permitidos = ["tareas", "examen", "proyecto", "participacion"];
$campo = $datos["campo"];
if (!in_array($campo, $permitidos)) {
  echo json_encode(["ok" => false]);
  exit;
}

// Si el alumno no tiene fila, la crea; si ya tiene, la actualiza
$sql = "INSERT INTO calificaciones (alumno_id, $campo) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE $campo = ?";
$consulta = $conexion->prepare($sql);
$consulta->execute([$datos["alumno_id"], $datos["valor"], $datos["valor"]]);

echo json_encode(["ok" => true]);
