
// BASE DE DATOS INICIAL DE 20 ALUMNOS

let alumnos = [
    ["Alejandro","García","Martínez","Hombre","GAMA080315HTMXXX01",1],
    ["María","López","Hernández","Mujer","LOHM080622MTMXXX02",1],
    ["Carlos","Rodríguez","Pérez","Hombre","ROPC080410HTMXXX03",3],
    ["Fernanda","Sánchez","Ramírez","Mujer","SARF080725MTMXXX04",1],
    ["José","Martínez","Torres","Hombre","MATJ080118HTMXXX05",5],
    ["Daniela","González","Flores","Mujer","GOFD080903MTMXXX06",3],
    ["Miguel","Hernández","Castillo","Hombre","HECM080512HTMXXX07",1],
    ["Valeria","Pérez","Morales","Mujer","PEMV080821MTMXXX08",5],
    ["Diego","Ramírez","Cruz","Hombre","RACD080214HTMXXX09",3],
    ["Andrea","Torres","Jiménez","Mujer","TOJA080630MTMXXX10",1],
    ["Emiliano","Flores","Vargas","Hombre","FOVE080917HTMXXX11",5],
    ["Camila","Castillo","Reyes","Mujer","CARC080326MTMXXX12",3],
    ["Fernando","Morales","Ortiz","Hombre","MOOF080711HTMXXX13",1],
    ["Ximena","Cruz","Navarro","Mujer","CUNX080428MTMXXX14",5],
    ["Ricardo","Jiménez","Ramos","Hombre","JIRR080819HTMXXX15",3],
    ["Sofía","Vargas","Mendoza","Mujer","VAMS080105MTMXXX16",1],
    ["Daniel","Reyes","Aguilar","Hombre","READ080924HTMXXX17",5],
    ["Isabella","Ortiz","Delgado","Mujer","OIDI080617MTMXXX18",3],
    ["Sebastián","Navarro","Silva","Hombre","NASS080302HTMXXX19",1],
    ["Renata","Mendoza","Ríos","Mujer","MERR080810MTMXXX20",5]
];

// GENERAR MATRÍCULA ÚNICA

function generarMatricula() {

    let numero;

    do {
        numero = Math.floor(1000 + Math.random() * 9000);
    } while (
        alumnos.some(alumno => alumno[6] === "BETR2026" + numero)
    );

    return "BETR2026" + numero;
}

// MOSTRAR LOS ALUMNOS EN LA TABLA

function mostrarAlumnos() {

    const tabla = document.getElementById("tablaAlumnos");

    tabla.innerHTML = "";

    alumnos.forEach(alumno => {

        const fila = document.createElement("tr");

        alumno.forEach(dato => {

            const celda = document.createElement("td");

            celda.textContent = dato;

            fila.appendChild(celda);

        });

        tabla.appendChild(fila);

    });

    document.getElementById("total").textContent = alumnos.length;
}

// REGISTRAR NUEVO ALUMNO

document.getElementById("formularioAlumnos")
.addEventListener("submit", function(evento) {

    evento.preventDefault();

    const nombre = document.getElementById("nombre").value.trim();
    const paterno = document.getElementById("paterno").value.trim();
    const materno = document.getElementById("materno").value.trim();
    const genero = document.getElementById("genero").value;
    const curp = document.getElementById("curp").value.trim().toUpperCase();
    const semestre = document.getElementById("semestre").value;

    // VALIDAR CURP

    if (!/^[A-Z0-9]{18}$/.test(curp)) {
        alert("La CURP debe contener exactamente 18 caracteres.");
        return;
    }

    // EVITAR CURP REPETIDAS

    if (alumnos.some(alumno => alumno[4] === curp)) {
        alert("Esta CURP ya se encuentra registrada.");
        return;
    }

    // GENERAR MATRÍCULA

    const matricula = generarMatricula();

    // CREAR REGISTRO

    const nuevoAlumno = [
        nombre,
        paterno,
        materno,
        genero,
        curp,
        semestre + "°",
        matricula
    ];

    alumnos.push(nuevoAlumno);

    // ACTUALIZAR TABLA

    mostrarAlumnos();

    // MOSTRAR MATRÍCULA

    document.getElementById("matricula").value = matricula;

    alert(
        "¡Alumno registrado correctamente!\n\n" +
        "Matrícula asignada: " + matricula
    );

    // LIMPIAR FORMULARIO

    this.reset();

    document.getElementById("matricula").value = "";

});

// CARGAR LOS 20 ALUMNOS AL ABRIR LA PÁGINA

mostrarAlumnos();
