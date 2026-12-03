
<?php
require_once "conexion.php";

// Consultar las materias registradas
$sql = "SELECT ID, Materia FROM clases ORDER BY ID ASC";
$resultado = mysqli_query($conexion, $sql);

if (!$resultado) {
    die("Error al consultar las materias: " . mysqli_error($conexion));
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sistema de alumnos</title>

    <link href="plentilleinicio" rel="stylesheet">
</head>

<body>

    <!-- ENCABEZADO -->
    <header class="encabezado">

        <img src="escudo.jpeg" alt="Logo de la escuela">

        <div class="titulo-escuela">
            <h1>Bachillerato Estatal Tecnológico de Reynosa</h1>
            <p>Sistema de Registro de Clases </p>
        </div>

    </header>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="contenido-principal">

        <!-- BOTÓN PARA AGREGAR CLASES -->
        <div class="encabezado-clases">

            <h2>Mis clases</h2>

            <a href="egreger_clese.php" class="boton-agregar">
                + Agregar clase
            </a>

        </div>

        <!-- BOTONES DE LAS MATERIAS REGISTRADAS -->
        <div class="lista-clases">

            <?php if (mysqli_num_rows($resultado) > 0): ?>

                <?php while ($clase = mysqli_fetch_assoc($resultado)): ?>

                    <a
                        href="opereciones.php?id=<?= (int) $clase['ID'] ?>"
                        class="boton-clase"
                    >
                        <?= htmlspecialchars($clase['Materia'], ENT_QUOTES, 'UTF-8') ?>
                    </a>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="mensaje-vacio">
                    Aún no hay materias registradas.
                    Presiona «Agregar clase» para comenzar.
                </p>

            <?php endif; ?>

        </div>

    </main>

</body>

</html>

<?php
mysqli_free_result($resultado);
mysqli_close($conexion);
?>
