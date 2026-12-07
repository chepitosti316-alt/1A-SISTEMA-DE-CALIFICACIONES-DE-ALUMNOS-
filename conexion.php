
<?php

$conexion = new mysqli(
    "localhost",
    "root",
    "",
    "escuela2"
);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8mb4");

function limpiar($dato) {
    return htmlspecialchars(
        (string)$dato,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>
