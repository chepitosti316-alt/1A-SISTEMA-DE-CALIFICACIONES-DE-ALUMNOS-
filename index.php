
<?php

require_once "conexion.php";

$error = "";

$nombre = "";
$apellido = "";
$correo = "";
$telefono = "";
$especialidad = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $especialidad = trim($_POST["especialidad"] ?? "");

    if (
        $nombre === "" ||
        $apellido === "" ||
        $correo === "" ||
        $especialidad === ""
    ) {

        $error = "Completa todos los campos obligatorios.";

    } elseif (
        strlen($nombre) > 100 ||
        strlen($apellido) > 100 ||
        strlen($correo) > 120 ||
        strlen($telefono) > 20 ||
        strlen($especialidad) > 100
    ) {

        $error = "Uno o varios campos exceden el límite permitido.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $error = "Escribe un correo electrónico válido.";

    } else {

        $sql = "INSERT INTO maestros
                (nombre, apellido, correo, telefono, especialidad)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $conexion->prepare($sql);

        if ($stmt) {

            $stmt->bind_param(
                "sssss",
                $nombre,
                $apellido,
                $correo,
                $telefono,
                $especialidad
            );

            if ($stmt->execute()) {

                $stmt->close();
                $conexion->close();

                header("Location: tabla.php?registrado=1");
                exit;

            } else {

                $error = ($stmt->errno == 1062)
                    ? "Este correo ya está registrado."
                    : "No se pudo registrar el maestro.";

                $stmt->close();
            }

        } else {

            $error = "Error al preparar el registro.";

        }
    }
}

$conexion->close();

require "index.html";
?>
