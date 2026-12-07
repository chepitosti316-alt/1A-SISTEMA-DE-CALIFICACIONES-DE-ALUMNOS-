

<?php
header("Content-Type: application/json; charset=UTF-8");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servidor = "localhost";
$usuario = "root";
$contrasena = "";
$baseDatos = "betr_clases";

try {
    $conexion = new mysqli(
        $servidor,
        $usuario,
        $contrasena,
        $baseDatos
    );

    $conexion->set_charset("utf8mb4");

    $metodo = $_SERVER["REQUEST_METHOD"];

    // CONSULTAR CLASES
    if ($metodo === "GET") {
        $sql = "SELECT id, materia, grupo, docente, dia,
                       hora_inicio, hora_finalizacion
                FROM clases
                ORDER BY id DESC";

        $resultado = $conexion->query($sql);
        $clases = [];

        while ($fila = $resultado->fetch_assoc()) {
            $clases[] = [
                "id" => (int) $fila["id"],
                "materia" => $fila["materia"],
                "grupo" => $fila["grupo"],
                "docente" => $fila["docente"],
                "dia" => $fila["dia"],
                "horaInicio" => substr($fila["hora_inicio"], 0, 5),
                "horaFinalizacion" => substr(
                    $fila["hora_finalizacion"], 0, 5
                )
            ];
        }

        echo json_encode([
            "ok" => true,
            "clases" => $clases
        ]);

    // GUARDAR O EDITAR CLASES
    } elseif ($metodo === "POST") {
        $datos = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($datos)) {
            http_response_code(400);
            throw new Exception("Los datos enviados no son válidos.");
        }

        $accion = $datos["accion"] ?? "guardar";

        if ($accion === "guardar") {
            $id = filter_var(
                $datos["id"] ?? 0,
                FILTER_VALIDATE_INT
            );

            $materia = trim($datos["materia"] ?? "");
            $grupo = trim($datos["grupo"] ?? "");
            $docente = trim($datos["docente"] ?? "");
            $dia = trim($datos["dia"] ?? "");
            $horaInicio = $datos["horaInicio"] ?? "";
            $horaFinalizacion = $datos["horaFinalizacion"] ?? "";

            $diasPermitidos = [
                "Lunes", "Martes", "Miércoles",
                "Jueves", "Viernes", "Sábado"
            ];

            if (
                $materia === "" ||
                $grupo === "" ||
                $docente === "" ||
                !in_array($dia, $diasPermitidos, true) ||
                !preg_match('/^\d{2}:\d{2}$/', $horaInicio) ||
                !preg_match('/^\d{2}:\d{2}$/', $horaFinalizacion) ||
                $horaFinalizacion <= $horaInicio
            ) {
                http_response_code(400);
                throw new Exception(
                    "Revisa los campos y los horarios de la clase."
                );
            }

            if ($id === false || $id < 0) {
                http_response_code(400);
                throw new Exception("El identificador no es válido.");
            }

            if ($id > 0) {
                $sql = "UPDATE clases
                        SET materia = ?, grupo = ?, docente = ?,
                            dia = ?, hora_inicio = ?,
                            hora_finalizacion = ?
                        WHERE id = ?";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param(
                    "ssssssi",
                    $materia,
                    $grupo,
                    $docente,
                    $dia,
                    $horaInicio,
                    $horaFinalizacion,
                    $id
                );
                $stmt->execute();

                echo json_encode([
                    "ok" => true,
                    "mensaje" => "Clase actualizada correctamente."
                ]);

            } else {
                $sql = "INSERT INTO clases
                        (materia, grupo, docente, dia,
                         hora_inicio, hora_finalizacion)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param(
                    "ssssss",
                    $materia,
                    $grupo,
                    $docente,
                    $dia,
                    $horaInicio,
                    $horaFinalizacion
                );
                $stmt->execute();

                echo json_encode([
                    "ok" => true,
                    "mensaje" => "Clase guardada correctamente.",
                    "id" => $conexion->insert_id
                ]);
            }

        // ELIMINAR CLASE
        } elseif ($accion === "eliminar") {
            $id = filter_var(
                $datos["id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($id === false || $id === null || $id < 1) {
                http_response_code(400);
                throw new Exception("El ID de la clase no es válido.");
            }

            $stmt = $conexion->prepare(
                "DELETE FROM clases WHERE id = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();

            echo json_encode([
                "ok" => true,
                "mensaje" => "Clase eliminada correctamente."
            ]);

        } else {
            http_response_code(400);
            throw new Exception("La acción solicitada no es válida.");
        }

    } else {
        http_response_code(405);
        throw new Exception("Método no permitido.");
    }

    $conexion->close();

} catch (Throwable $error) {
    if (http_response_code() < 400) {
        http_response_code(500);
    }

    echo json_encode([
        "ok" => false,
        "mensaje" => $error->getMessage()
    ]);
}
?>
