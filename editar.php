
<?php

require_once "conexion.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {

    $conexion->close();

    header("Location: tabla.php?error=id");
    exit;
}


// Consultar maestro
$stmt = $conexion->prepare(
    "SELECT * FROM maestros WHERE id = ?"
);

if (!$stmt) {
    die("Error al consultar el maestro.");
}

$stmt->bind_param("i", $id);

$stmt->execute();

$resultado = $stmt->get_result();

$maestro = $resultado->fetch_assoc();

$stmt->close();


if (!$maestro) {

    $conexion->close();

    die("El maestro no existe.");

}


$error = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nuevo_id = filter_input(
        INPUT_POST,
        "id",
        FILTER_VALIDATE_INT
    );

    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $especialidad = trim($_POST["especialidad"] ?? "");


    if ($nuevo_id === false || $nuevo_id === null || $nuevo_id < 1) {

        $error = "Escribe un ID válido.";

    } elseif (
        $nombre === "" ||
        $apellido === "" ||
        $correo === "" ||
        $especialidad === ""
    ) {

        $error = "Completa los campos obligatorios.";

    } elseif (
        strlen($nombre) > 100 ||
        strlen($apellido) > 100 ||
        strlen($correo) > 120 ||
        strlen($telefono) > 20 ||
        strlen($especialidad) > 100
    ) {

        $error = "Uno o varios campos exceden el límite permitido.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $error = "Escribe un correo válido.";

    } else {

        $sql = "UPDATE maestros
                SET id = ?,
                    nombre = ?,
                    apellido = ?,
                    correo = ?,
                    telefono = ?,
                    especialidad = ?
                WHERE id = ?";

        $stmt = $conexion->prepare($sql);

        if (!$stmt) {

            $error = "Error al preparar la actualización.";

        } else {

            $stmt->bind_param(
                "isssssi",
                $nuevo_id,
                $nombre,
                $apellido,
                $correo,
                $telefono,
                $especialidad,
                $id
            );


            if ($stmt->execute()) {

                $stmt->close();
                $conexion->close();

                header("Location: tabla.php?editado=1");
                exit;

            } else {

                $error = ($stmt->errno == 1062)
                    ? "Ese ID o correo ya pertenece a otro registro."
                    : "No se pudieron guardar los cambios.";

                $stmt->close();

            }

        }

    }


    // Conservar datos escritos si existe un error
    $maestro["id"] = $_POST["id"] ?? $maestro["id"];
    $maestro["nombre"] = $nombre;
    $maestro["apellido"] = $apellido;
    $maestro["correo"] = $correo;
    $maestro["telefono"] = $telefono;
    $maestro["especialidad"] = $especialidad;

}


require "editar.html";

$conexion->close();

?>
