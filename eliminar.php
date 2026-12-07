
<?php

require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    $conexion->close();

    header("Location: tabla.php");
    exit;

}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {

    $conexion->close();

    header("Location: tabla.php?error=id");
    exit;

}


$stmt = $conexion->prepare(
    "DELETE FROM maestros WHERE id = ?"
);

if (!$stmt) {

    $conexion->close();

    header("Location: tabla.php?error=sql");
    exit;

}


$stmt->bind_param("i", $id);


if ($stmt->execute() && $stmt->affected_rows > 0) {

    $destino = "tabla.php?borrado=1";

} else {

    $destino = "tabla.php?error=no_encontrado";

}


$stmt->close();

$conexion->close();

header("Location: " . $destino);

exit;

?>
