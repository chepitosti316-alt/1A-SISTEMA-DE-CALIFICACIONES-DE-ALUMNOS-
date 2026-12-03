<?php

require_once "conexion.php";

// Obtener el ID de la materia.
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id) {
    $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
}

// Verificar que el ID sea válido.
if (!$id || $id < 1) {
    die("La materia seleccionada no es válida.");
}

// Inicializar el mensaje de error.
$error = "";

// Obtener los datos enviados por el formulario.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $clase = [
        "ID" => $id,
        "Materia" => trim($_POST["Materia"] ?? ""),
        "Descripcion" => trim($_POST["Descripcion"] ?? ""),
        "Docente" => trim($_POST["Docente"] ?? ""),
        "Grupo" => trim($_POST["Grupo"] ?? ""),
        "Institucion" => trim($_POST["Institucion"] ?? "")
    ];

    // Validar que todos los campos tengan información.
    foreach ($clase as $campo => $valor) {

        if ($campo !== "ID" && $valor === "") {
            $error = "Por favor, completa todos los campos.";
            break;
        }

    }

    // Actualizar los datos si no hay errores.
    if ($error === "") {

        $sql = "UPDATE clases
                SET Materia = ?,
                    Descripcion = ?,
                    Docente = ?,
                    Grupo = ?,
                    Institucion = ?
                WHERE ID = ?";

        $consulta = mysqli_prepare($conexion, $sql);

        if (!$consulta) {

            $error = "No se pudo preparar la actualización.";

        } else {

            mysqli_stmt_bind_param(
                $consulta,
                "sssssi",
                $clase["Materia"],
                $clase["Descripcion"],
                $clase["Docente"],
                $clase["Grupo"],
                $clase["Institucion"],
                $id
            );

            if (mysqli_stmt_execute($consulta)) {

                mysqli_stmt_close($consulta);
                mysqli_close($conexion);

                // Regresar a la materia actualizada.
                header("Location: operaciones.php?id=" . $id . "&editado=1");
                exit;

            } else {

                $error = "No se pudieron guardar los cambios.";

            }

            mysqli_stmt_close($consulta);

        }

    }

} else {

    // Consultar los datos actuales de la materia.
    $sql = "SELECT ID, Materia, Descripcion, Docente, Grupo, Institucion
            FROM clases
            WHERE ID = ?";

    $consulta = mysqli_prepare($conexion, $sql);

    if (!$consulta) {
        mysqli_close($conexion);
        die("No se pudo consultar la materia.");
    }

    mysqli_stmt_bind_param($consulta, "i", $id);
    mysqli_stmt_execute($consulta);

    $resultado = mysqli_stmt_get_result($consulta);
    $clase = mysqli_fetch_assoc($resultado);

    mysqli_stmt_close($consulta);

    if (!$clase) {
        mysqli_close($conexion);
        die("La materia solicitada no existe.");
    }

}

// Si se envió el formulario, comprobar que la materia exista.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $sql = "SELECT ID FROM clases WHERE ID = ?";

    $consulta = mysqli_prepare($conexion, $sql);

    if (!$consulta) {
        mysqli_close($conexion);
        die("No se pudo verificar la materia.");
    }

    mysqli_stmt_bind_param($consulta, "i", $id);
    mysqli_stmt_execute($consulta);

    $resultado = mysqli_stmt_get_result($consulta);
    $existe = mysqli_fetch_assoc($resultado);

    mysqli_stmt_close($consulta);

    if (!$existe) {
        mysqli_close($conexion);
        die("La materia solicitada no existe.");
    }

}

// Función para mostrar los datos de forma segura.
function mostrarDato(mixed $valor) {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar clase | Sistema de alumnos</title>

    <link href="plentilleinicio.css" rel="stylesheet">

</head>

<body>

    <!-- ENCABEZADO INSTITUCIONAL -->
    <header class="encabezado">

        <img src="escudo.jpeg" alt="Logo de la escuela">

        <div class="titulo-escuela">

            <h1>Bachillerato Estatal Tecnológico de Reynosa</h1>

            <p>Sistema de Registro de Alumnos</p>

        </div>

    </header>


    <!-- CONTENIDO PRINCIPAL -->
    <main class="contenido-principal">

        <a href="operaciones.php?id=<?= (int) $id ?>"
           class="boton-regresar">

            &#8592; Volver a la materia

        </a>


        <!-- FORMULARIO DE EDICIÓN -->
        <section class="formulario-contenedor">

            <h2>Editar clase</h2>

            <p class="descripcion">

                Modifica los datos de la materia y guarda los cambios.

            </p>


            <?php if ($error !== ""): ?>

                <div class="mensaje-error">

                    <?= mostrarDato($error) ?>

                </div>

            <?php endif; ?>


            <form method="POST" action="editar_clase.php">

                <input type="hidden" name="id"
                       value="<?= (int) $id ?>">


                <div class="campo">

                    <label for="Materia">Nombre de la materia</label>

                    <input
                        type="text"
                        id="Materia"
                        name="Materia"
                        value="<?= mostrarDato($clase["Materia"]) ?>"
                        required
                    >

                </div>


                <div class="campo">

                    <label for="Descripcion">Descripción</label>

                    <textarea
                        id="Descripcion"
                        name="Descripcion"
                        rows="4"
                        required
                    ><?= mostrarDato($clase["Descripcion"]) ?></textarea>

                </div>


                <div class="campo">

                    <label for="Docente">Docente</label>

                    <input
                        type="text"
                        id="Docente"
                        name="Docente"
                        value="<?= mostrarDato($clase["Docente"]) ?>"
                        required
                    >

                </div>


                <div class="campo">

                    <label for="Grupo">Grupo</label>

                    <input
                        type="text"
                        id="Grupo"
                        name="Grupo"
                        value="<?= mostrarDato($clase["Grupo"]) ?>"
                        required
                    >

                </div>


                <div class="campo">

                    <label for="Institucion">Institución</label>

                    <input
                        type="text"
                        id="Institucion"
                        name="Institucion"
                        value="<?= mostrarDato($clase["Institucion"]) ?>"
                        required
                    >

                </div>


                <div class="botones-formulario">

                    <button type="submit" class="boton-guardar">

                        Guardar cambios

                    </button>

                    <a href="opereciones.php?id=<?= (int) $id ?>"
                       class="boton-cancelar">

                        Cancelar

                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>

<?php

mysqli_close($conexion);

?>