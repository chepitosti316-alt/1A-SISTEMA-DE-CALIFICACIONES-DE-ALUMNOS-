```php
<?php

require_once "conexion.php";

// Comprobar que la solicitud sea mediante POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: inicio.php");
    exit;
}

// Obtener y validar el ID de la materia.
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("Error: el identificador de la materia no es válido.");
}

// Preparar la consulta para eliminar únicamente la materia seleccionada.
$sql = "DELETE FROM clases WHERE ID = ?";
$stmt = mysqli_prepare($conexion, $sql);

if (!$stmt) {
    die("Error al preparar la eliminación.");
}

mysqli_stmt_bind_param($stmt, "i", $id);

// Ejecutar la eliminación.
if (mysqli_stmt_execute($stmt)) {

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        mysqli_close($conexion);

        header("Location: inicio.php?mensaje=eliminada");
        exit;
    } else {
        echo "No se encontró la materia que intentas eliminar.";
    }

} else {
    echo "Error al eliminar la materia.";
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);

?>
```
