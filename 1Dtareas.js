

document.addEventListener("DOMContentLoaded", function () {

    // ELEMENTOS DEL HTML

    const formulario = document.getElementById("formularioTarea");
    const idTarea = document.getElementById("idTarea");

    const materia = document.getElementById("materia");
    const grupo = document.getElementById("grupo");
    const titulo = document.getElementById("titulo");
    const descripcion = document.getElementById("descripcion");

    const fechaPublicacion = document.getElementById("fechaPublicacion");
    const fechaEntrega = document.getElementById("fechaEntrega");

    const buscar = document.getElementById("buscar");
    const listaTareas = document.getElementById("listaTareas");

    const totalTareas = document.getElementById("totalTareas");
    const contenedorTabla = document.getElementById("contenedorTabla");
    const sinDatos = document.getElementById("sinDatos");

    const mensajeEstado = document.getElementById("mensajeEstado");
    const tituloFormulario = document.getElementById("tituloFormulario");

    const btnGuardar = document.getElementById("btnGuardar");
    const btnCancelar = document.getElementById("btnCancelar");

    // ALMACENAMIENTO LOCAL

    const CLAVE = "betr_tareas";

    let tareas = [];

    try {
        const guardadas = localStorage.getItem(CLAVE);
        tareas = guardadas ? JSON.parse(guardadas) : [];

        if (!Array.isArray(tareas)) {
            tareas = [];
        }
    } catch (error) {
        console.error("No se pudieron recuperar las tareas:", error);
        tareas = [];
    }

    function guardarLocalmente() {
        try {
            localStorage.setItem(CLAVE, JSON.stringify(tareas));
            return true;
        } catch (error) {
            console.error("Error al guardar:", error);
            mostrarMensaje(
                "No se pudieron guardar los datos en el navegador.",
                "error"
            );
            return false;
        }
    }

    // FUNCIONES GENERALES

    function mostrarMensaje(texto, tipo) {
        mensajeEstado.textContent = texto;
        mensajeEstado.className = "mensaje " + tipo;
        mensajeEstado.hidden = false;
    }

    function escaparHTML(texto) {
        return String(texto).replace(/[&<>"']/g, function (caracter) {
            const caracteres = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            };

            return caracteres[caracter];
        });
    }

    function fechaActual() {
        const fecha = new Date();
        const anio = fecha.getFullYear();
        const mes = String(fecha.getMonth() + 1).padStart(2, "0");
        const dia = String(fecha.getDate()).padStart(2, "0");

        return `${anio}-${mes}-${dia}`;
    }

    function formatoFecha(fecha) {
        if (!fecha) return "";

        const partes = fecha.split("-");

        if (partes.length !== 3) return fecha;

        return `${partes[2]}/${partes[1]}/${partes[0]}`;
    }

    function generarId() {
        if (window.crypto && crypto.randomUUID) {
            return crypto.randomUUID();
        }

        return Date.now().toString() + Math.random().toString(16).slice(2);
    }

    // RESTABLECER FORMULARIO

    function limpiarFormulario() {
        formulario.reset();

        idTarea.value = "";
        fechaPublicacion.value = fechaActual();

        tituloFormulario.textContent = "Registrar nueva tarea";
        btnGuardar.textContent = "Registrar tarea";

        btnCancelar.hidden = true;
    }

    // MOSTRAR TAREAS

    function mostrarTareas() {

        const texto = buscar.value.toLowerCase().trim();

        const filtradas = tareas.filter(function (tarea) {

            const contenido = [
                tarea.materia,
                tarea.grupo,
                tarea.titulo,
                tarea.descripcion
            ].join(" ").toLowerCase();

            return contenido.includes(texto);
        });

        totalTareas.textContent = tareas.length;

        listaTareas.innerHTML = "";

        if (filtradas.length === 0) {

            contenedorTabla.hidden = true;
            sinDatos.hidden = false;

            if (tareas.length === 0) {
                sinDatos.querySelector("h3").textContent =
                    "Aún no hay tareas";

                sinDatos.querySelector("p").textContent =
                    "Completa el formulario para registrar la primera actividad.";
            } else {
                sinDatos.querySelector("h3").textContent =
                    "No se encontraron tareas";

                sinDatos.querySelector("p").textContent =
                    "Intenta buscar con otro nombre, materia o grupo.";
            }

            return;
        }

        contenedorTabla.hidden = false;
        sinDatos.hidden = true;

        filtradas.forEach(function (tarea) {

            const fila = document.createElement("tr");

            fila.innerHTML = `
                <td>
                    <strong>${escaparHTML(tarea.materia)}</strong>
                    <span class="subtexto">
                        Grupo: ${escaparHTML(tarea.grupo)}
                    </span>
                </td>

                <td>
                    <strong>${escaparHTML(tarea.titulo)}</strong>

                    <span class="descripcion-celda">
                        ${escaparHTML(tarea.descripcion).replace(/\n/g, "<br>")}
                    </span>
                </td>

                <td class="fecha-tabla">
                    ${escaparHTML(formatoFecha(tarea.fechaPublicacion))}
                </td>

                <td class="fecha-tabla">
                    ${escaparHTML(formatoFecha(tarea.fechaEntrega))}
                </td>

                <td>
                    <div class="acciones-tabla">

                        <button
                            type="button"
                            class="boton boton-editar"
                            data-editar="${escaparHTML(tarea.id)}"
                        >
                            Editar
                        </button>

                        <button
                            type="button"
                            class="boton boton-eliminar"
                            data-eliminar="${escaparHTML(tarea.id)}"
                        >
                            Eliminar
                        </button>

                    </div>
                </td>
            `;

            listaTareas.appendChild(fila);
        });
    }

    // REGISTRAR Y ACTUALIZAR

    formulario.addEventListener("submit", function (evento) {

        evento.preventDefault();

        if (!formulario.reportValidity()) {
            return;
        }

        const datos = {
            id: idTarea.value || generarId(),
            materia: materia.value.trim(),
            grupo: grupo.value.trim(),
            titulo: titulo.value.trim(),
            descripcion: descripcion.value.trim(),
            fechaPublicacion: fechaPublicacion.value,
            fechaEntrega: fechaEntrega.value
        };

        if (datos.fechaEntrega < datos.fechaPublicacion) {
            mostrarMensaje(
                "La fecha de entrega no puede ser anterior a la fecha de publicación.",
                "error"
            );
            return;
        }

        const indice = tareas.findIndex(function (tarea) {
            return tarea.id === datos.id;
        });

        if (indice !== -1) {

            const anterior = tareas[indice];
            tareas[indice] = datos;

            if (!guardarLocalmente()) {
                tareas[indice] = anterior;
                return;
            }

            mostrarMensaje(
                "La tarea se actualizó correctamente.",
                "exito"
            );

        } else {

            tareas.push(datos);

            if (!guardarLocalmente()) {
                tareas.pop();
                return;
            }

            mostrarMensaje(
                "La tarea se registró correctamente.",
                "exito"
            );
        }

        limpiarFormulario();
        mostrarTareas();
    });

    // EDITAR Y ELIMINAR

    listaTareas.addEventListener("click", function (evento) {

        const botonEditar = evento.target.closest("[data-editar]");
        const botonEliminar = evento.target.closest("[data-eliminar]");

        if (botonEditar) {

            const id = botonEditar.dataset.editar;

            const tarea = tareas.find(function (elemento) {
                return elemento.id === id;
            });

            if (!tarea) return;

            idTarea.value = tarea.id;
            materia.value = tarea.materia;
            grupo.value = tarea.grupo;
            titulo.value = tarea.titulo;
            descripcion.value = tarea.descripcion;
            fechaPublicacion.value = tarea.fechaPublicacion;
            fechaEntrega.value = tarea.fechaEntrega;

            tituloFormulario.textContent = "Modificar tarea";
            btnGuardar.textContent = "Guardar cambios";
            btnCancelar.hidden = false;

            mensajeEstado.hidden = true;

            formulario.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });
        }

        if (botonEliminar) {

            const id = botonEliminar.dataset.eliminar;

            const tarea = tareas.find(function (elemento) {
                return elemento.id === id;
            });

            if (!tarea) return;

            const confirmar = confirm(
                `¿Estás segura de que deseas eliminar "${tarea.titulo}"?`
            );

            if (!confirmar) return;

            const copiaAnterior = tareas.slice();

            tareas = tareas.filter(function (elemento) {
                return elemento.id !== id;
            });

            if (!guardarLocalmente()) {
                tareas = copiaAnterior;
                return;
            }

            if (idTarea.value === id) {
                limpiarFormulario();
            }

            mostrarMensaje(
                "La tarea se eliminó correctamente.",
                "exito"
            );

            mostrarTareas();
        }
    });

    // CANCELAR EDICIÓN

    btnCancelar.addEventListener("click", function () {
        limpiarFormulario();

        mostrarMensaje(
            "Se canceló la modificación.",
            "exito"
        );
    });

    // BUSCADOR

    buscar.addEventListener("input", function () {
        mostrarTareas();
    });

    // INICIAR MÓDULO

    limpiarFormulario();
    mostrarTareas();

});
