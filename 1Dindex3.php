<?php
session_start();
require_once __DIR__ . '\1Dindex3.php';

if (empty($_SESSION['csrf_tareas'])) {
    $_SESSION['csrf_tareas'] = bin2hex(random_bytes(32));
}

function h($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fechaValida(string $fecha): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $fecha);
    return $d !== false && $d->format('Y-m-d') === $fecha;
}

$mensaje = '';
$tipoMensaje = 'exito';
$editar = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_tareas'], $token)) {
        http_response_code(403);
        exit('Solicitud no valida. Recarga la pagina e intenta de nuevo.');
    }

    $accion = (string)($_POST['accion'] ?? '');

    try {
        if ($accion === 'guardar' || $accion === 'actualizar') {
            $id = (int)($_POST['id'] ?? 0);
            $materia = trim((string)($_POST['materia'] ?? ''));
            $grupo = trim((string)($_POST['grupo'] ?? ''));
            $titulo = trim((string)($_POST['titulo'] ?? ''));
            $descripcion = trim((string)($_POST['descripcion'] ?? ''));
            $publicacion = trim((string)($_POST['fecha_publicacion'] ?? ''));
            $entrega = trim((string)($_POST['fecha_entrega'] ?? ''));

            if ($materia === '' || $grupo === '' || $titulo === '' || $descripcion === '' || $publicacion === '' || $entrega === '') {
                throw new RuntimeException('Completa todos los campos antes de guardar.');
            }
            if (mb_strlen($materia) > 100 || mb_strlen($grupo) > 50 || mb_strlen($titulo) > 150) {
                throw new RuntimeException('La materia, el grupo o el título exceden la longitud permitida.');
            }
            if (!fechaValida($publicacion) || !fechaValida($entrega)) {
                throw new RuntimeException('Escribe fechas válidas.');
            }
            if ($entrega < $publicacion) {
                throw new RuntimeException('La fecha de entrega no puede ser anterior a la fecha de publicación.');
            }

            if ($accion === 'guardar') {
                $sql = 'INSERT INTO tareas (materia, grupo, titulo, descripcion, fecha_publicacion, fecha_entrega) VALUES (:materia, :grupo, :titulo, :descripcion, :publicacion, :entrega)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':materia' => $materia,
                    ':grupo' => $grupo,
                    ':titulo' => $titulo,
                    ':descripcion' => $descripcion,
                    ':publicacion' => $publicacion,
                    ':entrega' => $entrega,
                ]);
                header('Location: 1Dindex3.php?estado=guardada');
                exit;
            }

            if ($id <= 0) {
                throw new RuntimeException('No se identificó la tarea que deseas modificar.');
            }
            $stmt = $pdo->prepare('UPDATE tareas SET materia = :materia, grupo = :grupo, titulo = :titulo, descripcion = :descripcion, fecha_publicacion = :publicacion, fecha_entrega = :entrega WHERE id = :id');
            $stmt->execute([
                ':materia' => $materia,
                ':grupo' => $grupo,
                ':titulo' => $titulo,
                ':descripcion' => $descripcion,
                ':publicacion' => $publicacion,
                ':entrega' => $entrega,
                ':id' => $id,
            ]);
            header('Location: 1Dindex3.php?estado=actualizada');
            exit;

        } elseif ($accion === 'eliminar') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('No se identificó la tarea que deseas eliminar.');
            }
            $stmt = $pdo->prepare('DELETE FROM tareas WHERE id = :id');
            $stmt->execute([':id' => $id]);
            header('Location: 1Dindex3.php?estado=eliminada');
            exit;
        } else {
            throw new RuntimeException('La acción solicitada no es válida.');
        }
    } catch (RuntimeException $e) {
        $mensaje = $e->getMessage();
        $tipoMensaje = 'error';
    } catch (PDOException $e) {
        error_log('Error en el modulo de tareas: ' . $e->getMessage());
        $mensaje = 'No se pudo completar la operación. Revisa que la tabla tareas esté creada.';
        $tipoMensaje = 'error';
    }
}

$estados = [
    'guardada' => 'La tarea se registró correctamente.',
    'actualizada' => 'La tarea se actualizó correctamente.',
    'eliminada' => 'La tarea se eliminó correctamente.',
];
$estado = (string)($_GET['estado'] ?? '');
if ($mensaje === '' && isset($estados[$estado])) {
    $mensaje = $estados[$estado];
}

$datosEditar = [
    'id' => '',
    'materia' => '',
    'grupo' => '',
    'titulo' => '',
    'descripcion' => '',
    'fecha_publicacion' => date('Y-m-d'),
    'fecha_entrega' => '',
];

if (isset($_GET['editar'])) {
    $idEditar = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
    if ($idEditar) {
        $stmt = $pdo->prepare('SELECT * FROM tareas WHERE id = :id');
        $stmt->execute([':id' => $idEditar]);
        $resultado = $stmt->fetch();
        if ($resultado) {
            $datosEditar = $resultado;
        } else {
            $mensaje = 'No se encontró la tarea que querías modificar.';
            $tipoMensaje = 'error';
        }
    }
}

$stmt = $pdo->query('SELECT * FROM tareas ORDER BY fecha_publicacion DESC, id DESC');
$tareas = $stmt->fetchAll();
$modoEdicion = $datosEditar['id'] !== '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Módulo de administración de tareas escolares BETR">

    <title>Añadir tareas | BETR</title>

    <link rel="stylesheet" href="1Dtareas.css">
    <script src="1Dtareas.js" defer></script>
</head>

<body>

<header class="encabezado">
    <a class="marca" href="1Dindex3.php">
        <span class="escudo">BETR</span>

        <span class="marca-texto">
            <strong>Bachillerato Estatal Tecnológico de Reynosa</strong>
            <small>Sistema de control escolar</small>
        </span>
    </a>

    <a class="enlace-volver" href="index3.php">
        Volver al menú principal
    </a>
</header>

<main class="contenedor">

    <!-- PRESENTACIÓN -->
    <section class="introduccion">

        <p class="miga">
            Control de maestros <span>/</span> Añadir tareas
        </p>

        <div class="introduccion-contenido">

            <div>
                <span class="etiqueta-superior">GESTIÓN ACADÉMICA</span>

                <h1>Administración de tareas</h1>

                <p>
                    Registra, organiza y administra las actividades
                    académicas correspondientes a cada materia y grupo.
                </p>
            </div>

            <div class="icono-portada">
                <span>✎</span>
                <small>GESTIÓN<br>DE TAREAS</small>
            </div>

        </div>
    </section>

    <!-- AVISO -->
    <div class="aviso-demo">
        <span class="punto-aviso"></span>

        <div>
            <strong>Almacenamiento local</strong>
            <p>
                Las tareas se guardan en este navegador mediante
                LocalStorage. No se necesita una base de datos.
            </p>
        </div>
    </div>

    <!-- MENSAJES -->
    <div id="mensajeEstado"
         class="mensaje"
         role="status"
         aria-live="polite"
         hidden>
    </div>

    <!-- FORMULARIO -->
    <section class="panel">

        <div class="panel-titulo">

            <div class="titulo-icono">+</div>

            <div>
                <span class="etiqueta-seccion">GESTIÓN ACADÉMICA</span>

                <h2 id="tituloFormulario">Registrar nueva tarea</h2>

                <p>
                    Completa los datos para agregar una actividad.
                </p>
            </div>

        </div>

        <form id="formularioTarea">

            <input type="hidden" id="idTarea">

            <div class="formulario-grid">

                <div class="campo">
                    <label for="materia">
                        Materia <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="materia"
                        maxlength="100"
                        placeholder="Ej. Matemáticas"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="grupo">
                        Grupo <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="grupo"
                        maxlength="50"
                        placeholder="Ej. 2.º A"
                        required
                    >
                </div>

                <div class="campo ancho-completo">
                    <label for="titulo">
                        Nombre de la tarea <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="titulo"
                        maxlength="150"
                        placeholder="Ej. Investigación sobre las fuerzas"
                        required
                    >
                </div>

                <div class="campo ancho-completo">
                    <label for="descripcion">
                        Descripción e instrucciones <span>*</span>
                    </label>

                    <textarea
                        id="descripcion"
                        rows="4"
                        placeholder="Explica qué debe realizar el alumno."
                        required
                    ></textarea>
                </div>

                <div class="campo">
                    <label for="fechaPublicacion">
                        Fecha de publicación <span>*</span>
                    </label>

                    <input
                        type="date"
                        id="fechaPublicacion"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="fechaEntrega">
                        Fecha de entrega <span>*</span>
                    </label>

                    <input
                        type="date"
                        id="fechaEntrega"
                        required
                    >
                </div>

            </div>

            <div class="acciones-formulario">

                <button
                    type="submit"
                    class="boton boton-principal"
                    id="btnGuardar"
                >
                    Registrar tarea
                </button>

                <button
                    type="button"
                    class="boton boton-neutro"
                    id="btnCancelar"
                    hidden
                >
                    Cancelar edición
                </button>

            </div>

            <p class="nota-campos">
                <span>*</span> Los campos son obligatorios.
            </p>

        </form>

    </section>

    <!-- LISTADO -->
    <section class="panel panel-listado">

        <div class="listado-cabecera">

            <div>
                <span class="etiqueta-seccion">REGISTRO</span>

                <h2>Tareas registradas</h2>

                <p>Consulta y administra las actividades escolares.</p>
            </div>

            <div class="contador-total">
                <span>Total de tareas</span>
                <strong id="totalTareas">0</strong>
            </div>

        </div>

        <!-- BUSCADOR -->
        <div class="campo buscador-listado">
            <label for="buscar">Buscar tarea</label>

            <input
                type="search"
                id="buscar"
                placeholder="Buscar por materia, grupo o tarea..."
            >
        </div>

        <!-- TABLA -->
        <div class="tabla-scroll" id="contenedorTabla" hidden>

            <table id="tablaTareas">

                <thead>
                    <tr>
                        <th>Materia / Grupo</th>
                        <th>Tarea</th>
                        <th>Publicación</th>
                        <th>Entrega</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody id="listaTareas">
                </tbody>

            </table>

        </div>

        <!-- ESTADO VACÍO -->
        <div class="sin-datos" id="sinDatos">

            <span class="icono-lista">☷</span>

            <h3>Aún no hay tareas</h3>

            <p>
                Completa el formulario para registrar la primera actividad.
            </p>

        </div>

    </section>

</main>

<footer class="pie-pagina">

    <span class="pie-escudo">BETR</span>

    <p>Bachillerato Estatal Tecnológico de Reynosa</p>

    <small>Sistema de control escolar · Módulo de tareas</small>

</footer>

</body>
</html>
