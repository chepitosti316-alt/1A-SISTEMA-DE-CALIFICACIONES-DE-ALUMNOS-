
const API = "clases.php";

const formulario = document.getElementById("formularioClases");
const listaClases = document.getElementById("listaClases");
const buscarClase = document.getElementById("buscarClase");
const mensajeEstado = document.getElementById("mensajeEstado");

const totalClases = document.getElementById("totalClases");
const totalGrupos = document.getElementById("totalGrupos");

const tituloFormulario = document.getElementById("tituloFormulario");
const btnGuardar = document.getElementById("btnGuardar");
const btnCancelar = document.getElementById("btnCancelar");
const idClase = document.getElementById("idClase");

let clases = [];
let cargando = false;

// Escapar texto antes de mostrarlo en la tabla
function escaparHTML(valor) {
    return String(valor ?? "").replace(/[&<>"']/g, caracter => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[caracter]);
}

// Mostrar mensajes
function mostrarMensaje(texto, tipo = "exito") {
    if (!mensajeEstado) return;

    mensajeEstado.textContent = texto;
    mensajeEstado.className = "mensaje " + tipo;
}

// Comunicación con PHP
async function solicitarPHP(opciones = {}) {
    const respuesta = await fetch(API, {
        ...opciones,
        headers: {
            "Content-Type": "application/json",
            ...(opciones.headers || {})
        }
    });

    let datos;

    try {
        datos = await respuesta.json();
    } catch {
        throw new Error(
            "PHP no devolvió JSON. Revisa clases.php y la conexión con MySQL."
        );
    }

    if (!respuesta.ok || datos.ok === false) {
        throw new Error(datos.mensaje || "Ocurrió un error al procesar la solicitud.");
    }

    return datos;
}

// Consultar clases guardadas en MySQL
async function cargarClases() {
    try {
        cargando = true;

        const datos = await solicitarPHP({
            method: "GET",
            headers: {}
        });

        clases = Array.isArray(datos.clases) ? datos.clases : [];

        renderizarClases();
        actualizarEstadisticas();

    } catch (error) {
        mostrarMensaje(error.message, "error");
        console.error("Error al cargar clases:", error);
    } finally {
        cargando = false;
    }
}

// Dibujar la tabla
function renderizarClases() {
    if (!listaClases) return;

    const texto = (buscarClase?.value || "").trim().toLowerCase();

    const filtradas = clases.filter(clase => {
        return [
            clase.materia,
            clase.grupo,
            clase.docente,
            clase.dia,
            clase.horaInicio,
            clase.horaFinalizacion
        ].some(valor => String(valor ?? "").toLowerCase().includes(texto));
    });

    if (filtradas.length === 0) {
        listaClases.innerHTML = `
            <tr>
                <td colspan="7" class="sin-datos">
                    No hay clases para mostrar.
                </td>
            </tr>
        `;
        return;
    }

    listaClases.innerHTML = filtradas.map(clase => `
        <tr>
            <td>${escaparHTML(clase.materia)}</td>
            <td>${escaparHTML(clase.grupo)}</td>
            <td>${escaparHTML(clase.docente)}</td>
            <td>${escaparHTML(clase.dia)}</td>
            <td>${escaparHTML(clase.horaInicio)}</td>
            <td>${escaparHTML(clase.horaFinalizacion)}</td>
            <td class="acciones">
                <button
                    type="button"
                    class="btn-editar"
                    data-accion="editar"
                    data-id="${Number(clase.id)}">
                    Editar
                </button>
                <button
                    type="button"
                    class="btn-eliminar"
                    data-accion="eliminar"
                    data-id="${Number(clase.id)}">
                    Eliminar
                </button>
            </td>
        </tr>
    `).join("");
}

// Actualizar estadísticas
function actualizarEstadisticas() {
    if (totalClases) {
        totalClases.textContent = clases.length;
    }

    if (totalGrupos) {
        const grupos = new Set(
            clases.map(clase => String(clase.grupo).trim()).filter(Boolean)
        );

        totalGrupos.textContent = grupos.size;
    }
}

// Limpiar formulario
function limpiarFormulario() {
    formulario?.reset();

    if (idClase) idClase.value = "";

    if (tituloFormulario) {
        tituloFormulario.textContent = "Añadir nueva clase";
    }

    if (btnGuardar) {
        btnGuardar.textContent = "Guardar clase";
        btnGuardar.disabled = false;
    }

    if (btnCancelar) {
        btnCancelar.hidden = true;
    }
}

// Guardar una clase nueva o actualizar una existente
async function guardarClase(evento) {
    evento.preventDefault();

    if (cargando) return;

    const materia = document.getElementById("materia")?.value.trim() || "";
    const grupo = document.getElementById("grupo")?.value.trim() || "";
    const docente = document.getElementById("docente")?.value.trim() || "";
    const dia = document.getElementById("dia")?.value || "";
    const horaInicio = document.getElementById("horaInicio")?.value || "";
    const horaFinalizacion =
        document.getElementById("horaFinalizacion")?.value || "";

    if (
        !materia || !grupo || !docente || !dia ||
        !horaInicio || !horaFinalizacion
    ) {
        mostrarMensaje("Completa todos los campos.", "error");
        return;
    }

    if (horaFinalizacion <= horaInicio) {
        mostrarMensaje(
            "La hora de finalización debe ser posterior a la hora de inicio.",
            "error"
        );
        return;
    }

    const datosClase = {
        accion: "guardar",
        id: idClase?.value ? Number(idClase.value) : 0,
        materia,
        grupo,
        docente,
        dia,
        horaInicio,
        horaFinalizacion
    };

    try {
        cargando = true;
        if (btnGuardar) btnGuardar.disabled = true;

        const respuesta = await solicitarPHP({
            method: "POST",
            body: JSON.stringify(datosClase)
        });

        mostrarMensaje(respuesta.mensaje || "Clase guardada correctamente.");

        limpiarFormulario();
        await cargarClases();

    } catch (error) {
        mostrarMensaje(error.message, "error");
        console.error("Error al guardar:", error);
    } finally {
        cargando = false;
        if (btnGuardar) btnGuardar.disabled = false;
    }
}

// Preparar edición o eliminar usando los botones de la tabla
async function manejarAccionTabla(evento) {
    const boton = evento.target.closest("button[data-accion]");
    if (!boton) return;

    const id = Number(boton.dataset.id);
    const accion = boton.dataset.accion;
    const clase = clases.find(item => Number(item.id) === id);

    if (!clase) {
        mostrarMensaje("No se encontró la clase seleccionada.", "error");
        return;
    }

    if (accion === "editar") {
        if (idClase) idClase.value = clase.id;

        document.getElementById("materia").value = clase.materia;
        document.getElementById("grupo").value = clase.grupo;
        document.getElementById("docente").value = clase.docente;
        document.getElementById("dia").value = clase.dia;
        document.getElementById("horaInicio").value = clase.horaInicio;
        document.getElementById("horaFinalizacion").value =
            clase.horaFinalizacion;

        if (tituloFormulario) {
            tituloFormulario.textContent = "Editar clase";
        }

        if (btnGuardar) {
            btnGuardar.textContent = "Actualizar clase";
        }

        if (btnCancelar) {
            btnCancelar.hidden = false;
        }

        formulario?.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

    } else if (accion === "eliminar") {
        const confirmar = confirm(
            `¿Deseas eliminar la clase "${clase.materia}" del grupo ${clase.grupo}?`
        );

        if (!confirmar) return;

        try {
            const respuesta = await solicitarPHP({
                method: "POST",
                body: JSON.stringify({
                    accion: "eliminar",
                    id
                })
            });

            mostrarMensaje(respuesta.mensaje || "Clase eliminada correctamente.");
            limpiarFormulario();
            await cargarClases();

        } catch (error) {
            mostrarMensaje(error.message, "error");
            console.error("Error al eliminar:", error);
        }
    }
}

// Eventos
formulario?.addEventListener("submit", guardarClase);
buscarClase?.addEventListener("input", renderizarClases);
listaClases?.addEventListener("click", manejarAccionTabla);
btnCancelar?.addEventListener("click", limpiarFormulario);

// Cargar datos al abrir la página
cargarClases();

  
