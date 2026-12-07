
<?php

require_once "conexion.php";

// Evitar que se envíe contenido antes de descargar
if (headers_sent()) {
    die("Error: ya se enviaron encabezados.");
}

// Consultar maestros
$sql = "SELECT id, nombre, apellido, correo,
               telefono, especialidad
        FROM maestros
        ORDER BY id ASC";

$resultado = $conexion->query($sql);

if (!$resultado) {
    die("Error al consultar los maestros.");
}

// Configurar descarga
$nombreArchivo = "maestros_" . date("Y-m-d") . ".csv";

header("Content-Type: text/csv; charset=UTF-8");

header(
    "Content-Disposition: attachment; filename=\"$nombreArchivo\""
);

header("Pragma: no-cache");
header("Expires: 0");

// Abrir salida
$salida = fopen("php://output", "w");

// BOM para Excel
fwrite($salida, "\xEF\xBB\xBF");

// Encabezados
fputcsv($salida, [
    "ID",
    "Nombre",
    "Apellido",
    "Correo electronico",
    "Telefono",
    "Especialidad"
], ";");

// Exportar registros
while ($maestro = $resultado->fetch_assoc()) {

    $fila = [
        $maestro["id"],
        $maestro["nombre"],
        $maestro["apellido"],
        $maestro["correo"],
        $maestro["telefono"],
        $maestro["especialidad"]
    ];

    // Evitar fórmulas de Excel en datos de texto
    foreach ($fila as $indice => $valor) {

        if ($indice !== 0 && preg_match('/^[\s]*[=+\-@\t\r]/', (string)$valor)) {
            $fila[$indice] = "'" . $valor;
        }

    }

    fputcsv($salida, $fila, ";");
}

// Cerrar recursos
fclose($salida);

$resultado->free();
$conexion->close();

exit;

?>
