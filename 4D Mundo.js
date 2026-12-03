const CLAVE = "conductaEscolarCompleta";


const CLAVE_ASISTENCIAS = "asistenciaEscolarRegistros";
let registrosAsistencia = {};
function fechaLocalISO() {
    const ahora = new Date();
    const local = new Date(ahora.getTime() - ahora.getTimezoneOffset() * 60000);
    return local.toISOString().slice(0, 10);
}
function claveRegistroAsistencia() {
    return grupoActual + "|" + document.getElementById("fechaAsistencia").value;
}
function cargarAsistencias() {
    try {
        registrosAsistencia = JSON.parse(localStorage.getItem(CLAVE_ASISTENCIAS) || "{}");
        if (!registrosAsistencia || typeof registrosAsistencia !== "object") registrosAsistencia = {};
    } catch (e) { registrosAsistencia = {}; }
}
function guardarAsistencias() {
    try { localStorage.setItem(CLAVE_ASISTENCIAS, JSON.stringify(registrosAsistencia)); }
    catch (e) { alert("No se pudieron guardar las asistencias en este navegador."); }
}
function alternarAsistencias() {
    const panel = document.getElementById("panelAsistencias");
    const visible = panel.classList.toggle("visible");
    document.getElementById("botonAsistencias").setAttribute("aria-expanded", String(visible));
    document.getElementById("botonAsistencias").textContent = visible ? "✓ Asistencias abiertas" : "✓ Abrir asistencias";
    if (visible) {
        if (!document.getElementById("fechaAsistencia").value) document.getElementById("fechaAsistencia").value = fechaLocalISO();
        mostrarAsistencias();
        panel.scrollIntoView({ behavior: "smooth", block: "start" });
    }
}
function mostrarAsistencias() {
    const g = actual();
    if (!g) return;
    const fecha = document.getElementById("fechaAsistencia").value || fechaLocalISO();
    const clave = g.id + "|" + fecha;
    const registro = registrosAsistencia[clave] || {};
    const tbody = document.getElementById("listaAsistencias");
    tbody.replaceChildren();
    const conteo = { "Presente": 0, "Ausente": 0, "Retardo": 0, "Justificado": 0, "Sin registrar": 0 };
    g.alumnos.forEach((alumno, i) => {
        const estado = registro[alumno.id] || "Sin registrar";
        conteo[estado] = (conteo[estado] || 0) + 1;
        const fila = document.createElement("tr");
        const numero = document.createElement("td"); numero.textContent = i + 1;
        const nombre = document.createElement("td"); nombre.textContent = alumno.nombre;
        const tdEstado = document.createElement("td");
        const select = document.createElement("select");
        select.className = "estado-asistencia";
        ["Sin registrar", "Presente", "Ausente", "Retardo", "Justificado"].forEach(op => {
            const option = document.createElement("option"); option.value = op; option.textContent = op; select.appendChild(option);
        });
        select.value = estado;
        select.onchange = () => {
            if (!registrosAsistencia[clave]) registrosAsistencia[clave] = {};
            registrosAsistencia[clave][alumno.id] = select.value;
            guardarAsistencias(); mostrarAsistencias();
        };
        tdEstado.appendChild(select); fila.append(numero, nombre, tdEstado); tbody.appendChild(fila);
    });
    const resumen = document.getElementById("resumenAsistencia");
    resumen.replaceChildren();
    [["Alumnos", g.alumnos.length], ["Presentes", conteo.Presente], ["Ausentes", conteo.Ausente], ["Pendientes", conteo["Sin registrar"]]].forEach(([label, valor]) => {
        const tarjeta = document.createElement("div"); tarjeta.className = "tarjeta-metrica";
        const etiqueta = document.createElement("span"); etiqueta.textContent = label;
        const numero = document.createElement("strong"); numero.textContent = valor;
        tarjeta.append(etiqueta, numero); resumen.appendChild(tarjeta);
    });
}
function marcarTodos(estado) {
    const g = actual();
    if (!g) return;
    const fecha = document.getElementById("fechaAsistencia").value || fechaLocalISO();
    const clave = g.id + "|" + fecha;
    if (!registrosAsistencia[clave]) registrosAsistencia[clave] = {};
    g.alumnos.forEach(alumno => {
        if (estado === "Sin registrar") delete registrosAsistencia[clave][alumno.id];
        else registrosAsistencia[clave][alumno.id] = estado;
    });
    guardarAsistencias(); mostrarAsistencias();
}

function abrirAyuda() {
    const ventana = document.getElementById("ventanaAyuda");
    ventana.classList.add("visible");
    const cerrar = ventana.querySelector(".ayuda-cerrar");
    if (cerrar) cerrar.focus();
}

function cerrarAyuda() {
    document.getElementById("ventanaAyuda").classList.remove("visible");
}

function cerrarAyudaSiFondo(event) {
    if (event.target.id === "ventanaAyuda") cerrarAyuda();
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") cerrarAyuda();
});

const colores = [
    "#2457a7", "#16803c", "#7c3aed", "#c2410c",
    "#be185d", "#087e8b", "#854d0e", "#475569",
    "#b91c1c", "#4338ca", "#4d7c0f", "#9333ea"
];

const nombresIniciales = {
    A: ["Sofía Hernández","Diego Martínez","Valentina López","Mateo García","Camila Rodríguez","Santiago Pérez","Isabella Sánchez","Sebastián Ramírez","Regina Torres","Leonardo Flores","Ximena Rivera","Daniel Gómez","Renata Díaz","Emiliano Cruz","Mariana Morales"],
    B: ["Andrés Castillo","Lucía Vargas","Gabriel Ortiz","Fernanda Reyes","Alejandro Mendoza","Natalia Romero","Samuel Navarro","Victoria Aguilar","Nicolás Jiménez","Paula Silva","Adrián Medina","Daniela Rojas","Iván Herrera","Elena Castro","Gael Moreno"],
    C: ["Emilio Vega","Abril Campos","Joaquín Fuentes","Mía Cabrera","Rodrigo León","Elisa Guerrero","Thiago Delgado","Julia Márquez","Bruno Salazar","Alma Pacheco","Damián Contreras","Clara Valdez","Ángel Ibarra","Sara Benítez","Pablo Acosta"]
};

function idNuevo() {
    return Date.now().toString(36) + Math.random().toString(36).slice(2,8);
}

function crearAlumno(nombre) {
    return {
        id: idNuevo(),
        nombre,
        conducta: "Sin registrar",
        comentario: ""
    };
}

let grupos = Object.entries(nombresIniciales).map(([letra, nombres], i) => ({
    id: letra,
    nombre: "Grupo " + letra,
    color: colores[i],
    alumnos: nombres.map(crearAlumno)
}));

let grupoActual = "A";

function guardar() {
    try {
        localStorage.setItem(CLAVE, JSON.stringify({grupos, grupoActual}));
    } catch(e) {
        alert("No se pudieron guardar los cambios en el navegador.");
    }
}

function cargar() {
    try {
        const nuevo = localStorage.getItem(CLAVE);
        const anterior = localStorage.getItem("conductaEscolar");

        if (nuevo) {
            const datos = JSON.parse(nuevo);
            if (Array.isArray(datos.grupos) && datos.grupos.length) {
                grupos = datos.grupos;
                grupoActual = datos.grupoActual || grupos[0].id;
                return;
            }
        }

        if (anterior) {
            const datos = JSON.parse(anterior);
            grupos.forEach(g => {
                if (Array.isArray(datos[g.id])) {
                    g.alumnos.forEach((a, i) => {
                        const viejo = datos[g.id].find(x => x.id === i);
                        if (viejo) {
                            a.conducta = viejo.conducta || "Sin registrar";
                            a.comentario = viejo.comentario || "";
                        }
                    });
                }
            });
        }
    } catch(e) {
        console.warn("No fue posible recuperar los datos guardados.");
    }
}

function actual() {
    return grupos.find(g => g.id === grupoActual);
}

function mostrarTodo() {
    const g = actual();
    if (!g) return;

    document.documentElement.style.setProperty("--color-grupo", g.color);
    document.getElementById("tituloGrupo").textContent = g.nombre;

    const selector = document.getElementById("selectorGrupos");
    selector.replaceChildren();

    grupos.forEach(grupo => {
        const b = document.createElement("button");
        b.className = "boton-grupo" + (grupo.id === grupoActual ? " activo" : "");
        b.textContent = grupo.nombre;
        b.style.backgroundColor = grupo.color;
        b.onclick = () => {
            grupoActual = grupo.id;
            guardar();
            mostrarTodo();
            if (document.getElementById("panelAsistencias").classList.contains("visible")) mostrarAsistencias();
        };
        selector.appendChild(b);
    });

    const lista = document.getElementById("listaAlumnos");
    lista.replaceChildren();

    g.alumnos.forEach((a, i) => {
        const fila = document.createElement("tr");

        const numero = document.createElement("td");
        numero.textContent = i + 1;

        const nombre = document.createElement("td");
        nombre.textContent = a.nombre;

        const tdConducta = document.createElement("td");
        const select = document.createElement("select");

        ["Sin registrar", "Buena", "Mala"].forEach(op => {
            const opcion = document.createElement("option");
            opcion.value = op;
            opcion.textContent = op;
            select.appendChild(opcion);
        });

        select.value = a.conducta;
        pintarConducta(select);

        select.onchange = () => {
            a.conducta = select.value;
            guardar();
            mostrarTodo();
        };
        tdConducta.appendChild(select);

        const tdComentario = document.createElement("td");
        const comentario = document.createElement("textarea");
        comentario.placeholder = "Escribir comentario...";
        comentario.value = a.comentario;
        comentario.oninput = () => {
            a.comentario = comentario.value;
            guardar();
            actualizarResumen();
        };
        tdComentario.appendChild(comentario);

        const tdAcciones = document.createElement("td");
        const acciones = document.createElement("div");
        acciones.className = "acciones-alumno";

        const editar = document.createElement("button");
        editar.textContent = "✏️";
        editar.className = "btn-secundario";
        editar.title = "Editar alumno";
        editar.onclick = () => editarAlumno(a.id);

        const borrar = document.createElement("button");
        borrar.textContent = "🗑️";
        borrar.className = "btn-secundario";
        borrar.title = "Eliminar alumno";
        borrar.onclick = () => {
            if (!confirm("¿Eliminar a " + a.nombre + "?")) return;
            g.alumnos = g.alumnos.filter(x => x.id !== a.id);
            guardar();
            mostrarTodo();
        };

        acciones.append(editar, borrar);
        tdAcciones.appendChild(acciones);
        fila.append(numero, nombre, tdConducta, tdComentario, tdAcciones);
        lista.appendChild(fila);
    });

    actualizarResumen();
}

function pintarConducta(select) {
    select.className = select.value === "Buena" ? "buena" :
        select.value === "Mala" ? "mala" : "sin-registro";
}

function actualizarResumen() {
    const alumnos = actual().alumnos;
    const buenas = alumnos.filter(a => a.conducta === "Buena").length;
    const malas = alumnos.filter(a => a.conducta === "Mala").length;
    const pendientes = alumnos.filter(a => a.conducta === "Sin registrar").length;

    document.getElementById("resumen").textContent =
        "👥 Alumnos: " + alumnos.length +
        " | 😊 Buena: " + buenas +
        " | ☹️ Mala: " + malas +
        " | ⏳ Sin registrar: " + pendientes;
}

function agregarGrupo() {
    const nombre = prompt("Nombre del nuevo grupo:");
    if (!nombre || !nombre.trim()) return;

    if (grupos.some(g => g.nombre.toLowerCase() === nombre.trim().toLowerCase())) {
        alert("Ya existe un grupo con ese nombre.");
        return;
    }

    const color = prompt("Color hexadecimal, por ejemplo #e67e22:", colores[grupos.length % colores.length]);
    if (color === null) return;

    if (!/^#[0-9a-fA-F]{6}$/.test(color.trim())) {
        alert("Escribe un color válido, como #2457a7.");
        return;
    }

    const g = {
        id: idNuevo(),
        nombre: nombre.trim(),
        color: color.trim(),
        alumnos: []
    };

    grupos.push(g);
    grupoActual = g.id;
    guardar();
    mostrarTodo();

    if (confirm("¿Deseas agregar alumnos a este grupo ahora?")) agregarAlumno();
}

function editarGrupo() {
    const g = actual();
    const nombre = prompt("Nombre del grupo:", g.nombre);
    if (nombre === null || !nombre.trim()) return;

    if (grupos.some(x => x.id !== g.id &&
        x.nombre.toLowerCase() === nombre.trim().toLowerCase())) {
        alert("Ese nombre ya está en uso.");
        return;
    }

    const color = prompt("Color hexadecimal:", g.color);
    if (color === null) return;

    if (!/^#[0-9a-fA-F]{6}$/.test(color.trim())) {
        alert("Color inválido. Ejemplo: #16803c.");
        return;
    }

    g.nombre = nombre.trim();
    g.color = color.trim();
    guardar();
    mostrarTodo();
}

function eliminarGrupo() {
    const g = actual();

    if (grupos.length <= 1) {
        alert("Debe quedar al menos un grupo.");
        return;
    }

    if (!confirm("¿Eliminar " + g.nombre + " y todos sus registros?")) return;

    grupos = grupos.filter(x => x.id !== g.id);
    grupoActual = grupos[0].id;
    guardar();
    mostrarTodo();
}

function agregarAlumno() {
    const nombre = prompt("Nombre del nuevo alumno:");
    if (!nombre || !nombre.trim()) return;

    actual().alumnos.push(crearAlumno(nombre.trim()));
    guardar();
    mostrarTodo();
}

function editarAlumno(id) {
    const a = actual().alumnos.find(x => x.id === id);
    const nombre = prompt("Editar nombre del alumno:", a.nombre);
    if (nombre === null || !nombre.trim()) return;

    a.nombre = nombre.trim();
    guardar();
    mostrarTodo();
}

function editarListaAlumnos() {
    const g = actual();

    if (!g.alumnos.length) {
        alert("No hay alumnos en este grupo. Pulsa Nuevo alumno.");
        return;
    }

    const lista = g.alumnos.map((a, i) => (i + 1) + ". " + a.nombre).join("\n");
    const respuesta = prompt("Escribe el número del alumno que deseas editar:\n\n" + lista);

    if (respuesta === null) return;
    const i = Number(respuesta) - 1;

    if (!Number.isInteger(i) || i < 0 || i >= g.alumnos.length) {
        alert("Número inválido.");
        return;
    }

    editarAlumno(g.alumnos[i].id);
}

cargar();
cargarAsistencias();
document.getElementById("fechaAsistencia").value = fechaLocalISO();
mostrarTodo();
