
<?php

require_once "conexion.php";

// Obtener el ID de la materia seleccionada.
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

// Verificar que el ID sea válido.
if (!$id || $id < 1) {
    mysqli_close($conexion);
    die("La materia seleccionada no es válida.");
}

// Consultar los datos de la materia.
$sql = "SELECT ID, Materia, Descripcion, Docente, Grupo, Institucion
        FROM clases
        WHERE ID = ?";

$consulta = mysqli_prepare($conexion, $sql);

if (!$consulta) {
    mysqli_close($conexion);
    die("No se pudo preparar la consulta.");
}

mysqli_stmt_bind_param($consulta, "i", $id);
mysqli_stmt_execute($consulta);

$resultado = mysqli_stmt_get_result($consulta);

$clase = mysqli_fetch_assoc($resultado);

// Comprobar que la materia exista.
if (!$clase) {
    mysqli_stmt_close($consulta);
    mysqli_close($conexion);
    die("La materia solicitada no existe en el sistema.");
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($clase["Materia"], ENT_QUOTES, "UTF-8") ?>
        | Sistema de alumnos
    </title>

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


    <!-- CONTENIDO PRINCIPAL -->
    <main class="contenido-principal">

        <!-- NAVEGACIÓN -->
        <a href="inicio.php" class="boton-regresar">
            &#8592; Volver a las clases
        </a>


        <!-- TÍTULO DE LA MATERIA -->
        <section class="presentacion-clase">

            <p class="etiqueta">MATERIA SELECCIONADA</p>

            <h2>
                <?= htmlspecialchars($clase["Materia"], ENT_QUOTES, "UTF-8") ?>
            </h2>

            <p class="texto-descripcion">
                <?= nl2br(htmlspecialchars(
                    $clase["Descripcion"],
                    ENT_QUOTES,
                    "UTF-8"
                )) ?>
            </p>

        </section>


        <!-- INFORMACIÓN DE LA MATERIA -->
        <section class="informacion-clase">

            <h3>Información de la clase</h3>

            <div class="datos-clase">

                <article class="dato">

                    <span class="etiqueta-dato">Docente</span>

                    <p>
                        <?= htmlspecialchars(
                            $clase["Docente"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </p>

                </article>


                <article class="dato">

                    <span class="etiqueta-dato">Grupo</span>

                    <p>
                        <?= htmlspecialchars(
                            $clase["Grupo"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </p>

                </article>


                <article class="dato">

                    <span class="etiqueta-dato">Institución</span>

                    <p>
                        <?= htmlspecialchars(
                            $clase["Institucion"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </p>

                </article>


                <article class="dato">

                    <span class="etiqueta-dato">Identificador</span>

                    <p>
                        <?= (int) $clase["ID"] ?>
                    </p>

                </article>

            </div>

        </section>


       <section class="seccion-operaciones">

<h3>Administración de la materia</h3>

<p>
    Selecciona una operación para administrar esta clase.
</p>

<div class="botones-operaciones">

    <a href="editar_clase.php?id=<?= (int) $clase['ID'] ?>"
       class="boton-editar">
        ✏️ Editar clase
    </a>

    <form action="borrar_clase.php" method="POST"
          onsubmit="return confirm('¿Estás seguro de que deseas eliminar esta clase? Esta acción no se puede deshacer.');">

        <input type="hidden" name="id"
               value="<?= (int) $clase['ID'] ?>">

        <button type="submit" class="boton-borrar">
            🗑️ Borrar clase
        </button>

    </form>

</div>


</section>

    </main>

</body>

</html>

<?php

mysqli_free_result($resultado);
mysqli_stmt_close($consulta);
mysqli_close($conexion);

?>
