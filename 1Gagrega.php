
<?php

require_once "conexion.php";

$mensaje = "";
$error = "";

$materia = "";
$descripcion = "";
$docente = "";
$grupo = "";
$institucion = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $materia = trim($_POST["Materia"] ?? "");
    $descripcion = trim($_POST["Descripcion"] ?? "");
    $docente = trim($_POST["Docente"] ?? "");
    $grupo = trim($_POST["Grupo"] ?? "");
    $institucion = trim($_POST["Institucion"] ?? "");

    if (
        $materia === "" ||
        $descripcion === "" ||
        $docente === "" ||
        $grupo === "" ||
        $institucion === ""
    ) {

        $error = "Completa todos los campos antes de guardar.";

    } else {

        $sql = "INSERT INTO clases
                (Materia, Descripcion, Docente, Grupo, Institucion)
                VALUES (?, ?, ?, ?, ?)";

        $consulta = mysqli_prepare($conexion, $sql);

        if ($consulta) {

            mysqli_stmt_bind_param(
                $consulta,
                "sssss",
                $materia,
                $descripcion,
                $docente,
                $grupo,
                $institucion
            );

            if (mysqli_stmt_execute($consulta)) {

                $mensaje = "¡La materia se registró correctamente!";

                // Limpiar los campos después de guardar.
                $materia = "";
                $descripcion = "";
                $docente = "";
                $grupo = "";
                $institucion = "";

            } else {

                $error = "No se pudo registrar la materia. Inténtalo nuevamente.";

            }

            mysqli_stmt_close($consulta);

        } else {

            $error = "No se pudo preparar el registro. Verifica la configuración de la base de datos.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Agregar clase | Sistema de alumnos</title>

    <link href="plentilleinicio.css" rel="stylesheet">

</head>

<body>

    <!-- ENCABEZADO INSTITUCIONAL -->
    <header class="encabezado">

        <img src="escudo.jpeg" alt="Logo de la escuela">

        <div class="titulo-escuela">

            <h1>Bachillerato Estatal Tecnológico de Reynosa</h1>

            <p>Sistema de Registro de Clases</p>

        </div>

    </header>


    <!-- CONTENEDOR DEL FORMULARIO -->
    <main class="contenedor-formulario">

        <div class="titulo-formulario">

            <h2>Registrar una clase</h2>

            <p>
                Completa la siguiente información para agregar una materia
                al sistema escolar.
            </p>

        </div>


        <!-- FORMULARIO -->
        <form class="formulario" method="POST" action="">

            <?php if ($mensaje !== ""): ?>

                <div class="mensaje mensaje-exito" role="status">
                    <?= htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8") ?>
                </div>

            <?php endif; ?>


            <?php if ($error !== ""): ?>

                <div class="mensaje mensaje-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>

            <?php endif; ?>


            <!-- MATERIA -->
            <div class="campo">

                <label for="Materia">Nombre de la materia</label>

                <input
                    type="text"
                    id="Materia"
                    name="Materia"
                    placeholder="Ej. Programación"
                    value="<?= htmlspecialchars($materia, ENT_QUOTES, "UTF-8") ?>"
                    required
                >

            </div>


            <!-- DESCRIPCIÓN -->
            <div class="campo">

                <label for="Descripcion">Descripción</label>

                <textarea
                    id="Descripcion"
                    name="Descripcion"
                    placeholder="Describe brevemente la materia"
                    required
                ><?= htmlspecialchars($descripcion, ENT_QUOTES, "UTF-8") ?></textarea>

            </div>


            <!-- DOCENTE -->
            <div class="campo">

                <label for="Docente">Nombre del docente</label>

                <input
                    type="text"
                    id="Docente"
                    name="Docente"
                    placeholder="Escribe el nombre del docente"
                    value="<?= htmlspecialchars($docente, ENT_QUOTES, "UTF-8") ?>"
                    required
                >

            </div>


            <!-- GRUPO -->
            <div class="campo">

                <label for="Grupo">Grupo</label>

                <input
                    type="text"
                    id="Grupo"
                    name="Grupo"
                    placeholder="Ej. 4A"
                    value="<?= htmlspecialchars($grupo, ENT_QUOTES, "UTF-8") ?>"
                    required
                >

            </div>


            <!-- INSTITUCIÓN -->
            <div class="campo">

                <label for="Institucion">Institución</label>

                <input
                    type="text"
                    id="Institucion"
                    name="Institucion"
                    placeholder="Nombre de la institución"
                    value="<?= htmlspecialchars($institucion, ENT_QUOTES, "UTF-8") ?>"
                    required
                >

            </div>


            <!-- BOTONES -->
            <div class="botones-formulario">

                <button type="submit" class="boton-guardar">
                    Guardar clase
                </button>

                <a href="inicio.php" class="boton-cancelar">
                    Volver al inicio
                </a>

            </div>

        </form>

    </main>

</body>

</html>

<?php
mysqli_close($conexion);
?>
```
