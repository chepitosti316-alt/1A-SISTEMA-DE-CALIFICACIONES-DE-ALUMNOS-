
<?php

require_once "conexion.php";

// Consultar maestros
$sql = "SELECT * FROM maestros ORDER BY id ASC";

$resultado = $conexion->query($sql);

if (!$resultado) {
    die("Error al consultar maestros.");
}

$maestros = $resultado->fetch_all(MYSQLI_ASSOC);

// Estadísticas
$totalMaestros = count($maestros);

$listaEspecialidades = array_unique(
    array_filter(
        array_map(
            "strtolower",
            array_map(
                "trim",
                array_column($maestros, "especialidad")
            )
        )
    )
);

$totalEspecialidades = count($listaEspecialidades);

// Mensajes
$registrado = isset($_GET["registrado"]);
$editado = isset($_GET["editado"]);
$borrado = isset($_GET["borrado"]);
$error = isset($_GET["error"]);

$resultado->free();
$conexion->close();

require "tabla.html";

?>
