// ===== PARTE 1: EL MENÚ INFERIOR =====
const botones = document.querySelectorAll("nav button");
const secciones = document.querySelectorAll(".seccion");

botones.forEach(function (boton) {
  boton.addEventListener("click", function () {
    secciones.forEach(s => s.classList.add("oculta"));
    botones.forEach(b => b.classList.remove("activo"));
    document.getElementById(boton.dataset.seccion).classList.remove("oculta");
    boton.classList.add("activo");
  });
});

// ===== PARTE 2: CALIFICACIONES =====
const selectGrupo = document.getElementById("selectGrupo");
const tablaAlumnos = document.getElementById("tablaAlumnos");

async function cargarGrupos() {
  const respuesta = await fetch("api_grupos_2H.php");
  const grupos = await respuesta.json();
  selectGrupo.innerHTML = "";
  grupos.forEach(function (g) {
    selectGrupo.innerHTML += `<option value="${g.id}">${g.semestre}° sem · ${g.nombre}</option>`;
  });
  cargarAlumnos();
}

function calcularFinal(a) {
  return a.tareas * 0.20 + a.examen * 0.40 + a.proyecto * 0.25 + a.participacion * 0.15;
}

async function cargarAlumnos() {
  const respuesta = await fetch("api_alumnos_2I.php?grupo_id=" + selectGrupo.value);
  const alumnos = await respuesta.json();
  tablaAlumnos.innerHTML = "";

  alumnos.forEach(function (a) {
    const final = calcularFinal(a);
    const clase = final >= 6 ? "aprobado" : "reprobado";
    tablaAlumnos.innerHTML += `
      <tr data-id="${a.id}">
        <td>${a.nombre}</td>
        <td><input type="number" min="0" max="10" step="0.1" data-campo="tareas" value="${a.tareas || 0}"></td>
        <td><input type="number" min="0" max="10" step="0.1" data-campo="examen" value="${a.examen || 0}"></td>
        <td><input type="number" min="0" max="10" step="0.1" data-campo="proyecto" value="${a.proyecto || 0}"></td>
        <td><input type="number" min="0" max="10" step="0.1" data-campo="participacion" value="${a.participacion || 0}"></td>
        <td class="final ${clase}">${final.toFixed(1)}</td>
      </tr>`;
  });
}

tablaAlumnos.addEventListener("change", async function (evento) {
  const input = evento.target;
  const fila = input.closest("tr");

  let valor = Math.min(10, Math.max(0, Number(input.value)));
  input.value = valor;

  await fetch("api_guardar_2L.php", {
    method: "POST",
    body: JSON.stringify({
      alumno_id: fila.dataset.id,
      campo: input.dataset.campo,
      valor: valor
    })
  });

  const v = c => Number(fila.querySelector(`[data-campo="${c}"]`).value);
  const final = v("tareas") * 0.20 + v("examen") * 0.40 + v("proyecto") * 0.25 + v("participacion") * 0.15;
  const celda = fila.querySelector(".final");
  celda.textContent = final.toFixed(1);
  celda.className = "final " + (final >= 6 ? "aprobado" : "reprobado");
});

selectGrupo.addEventListener("change", cargarAlumnos);
cargarGrupos();

// ===== PARTE 3: REPORTES =====
const grupoReporte = document.getElementById("grupoReporte");
const resultadoGrupo = document.getElementById("resultadoGrupo");
const grupoAlumno = document.getElementById("grupoAlumno");
const selectAlumno = document.getElementById("selectAlumno");
const resultadoAlumno = document.getElementById("resultadoAlumno");

const criterios = [
  ["Tareas", "tareas"],
  ["Examen", "examen"],
  ["Proyecto", "proyecto"],
  ["Participación", "participacion"]
];
let alumnosDelGrupo = [];

async function llenarGrupos(select) {
  if (select.options.length > 0) return;
  const respuesta = await fetch("api_grupos_2H.php");
  const grupos = await respuesta.json();
  grupos.forEach(function (g) {
    select.innerHTML += `<option value="${g.id}">${g.semestre}° sem · ${g.nombre}</option>`;
  });
}

async function obtenerAlumnos(grupoId) {
  const respuesta = await fetch("api_alumnos_2I.php?grupo_id=" + grupoId);
  const lista = await respuesta.json();
  lista.forEach(function (a) {
    a.tareas = Number(a.tareas) || 0;
    a.examen = Number(a.examen) || 0;
    a.proyecto = Number(a.proyecto) || 0;
    a.participacion = Number(a.participacion) || 0;
    a.final = calcularFinal(a);
  });
  return lista;
}

function barra(nombre, valor) {
  return `<div class="fila">
    <span class="etiqueta">${nombre}</span>
    <div class="barra"><div style="width:${valor * 10}%"></div></div>
    <b>${valor.toFixed(1)}</b>
  </div>`;
}

async function cargarReporteGrupo() {
  const alumnos = await obtenerAlumnos(grupoReporte.value);
  if (alumnos.length === 0) {
    resultadoGrupo.innerHTML = "<p>Este grupo no tiene alumnos.</p>";
    return;
  }

  let suma = 0;
  alumnos.forEach(a => suma += a.final);
  const promedio = suma / alumnos.length;

  const aprobados = alumnos.filter(a => a.final >= 6).length;
  const reprobados = alumnos.length - aprobados;

  let barras = "";
  criterios.forEach(function ([nombre, campo]) {
    let s = 0;
    alumnos.forEach(a => s += a[campo]);
    barras += barra(nombre, s / alumnos.length);
  });

  const orden = [...alumnos].sort((a, b) => b.final - a.final);
  let lista = "";
  orden.forEach(function (a, i) {
    const clase = a.final >= 6 ? "aprobado" : "reprobado";
    lista += `<div class="puesto"><span>${i + 1}. ${a.nombre}</span>
              <span class="${clase}">${a.final.toFixed(1)}</span></div>`;
  });

  resultadoGrupo.innerHTML = `
    <div class="tarjetas">
      <div class="tarjeta"><b>${promedio.toFixed(1)}</b><span>Promedio</span></div>
      <div class="tarjeta"><b class="aprobado">${aprobados}</b><span>Aprobados</span></div>
      <div class="tarjeta"><b class="reprobado">${reprobados}</b><span>Reprobados</span></div>
    </div>
    <div class="caja"><h2>Promedio por criterio</h2>${barras}</div>
    <div class="caja"><h2>Orden del grupo</h2>${lista}</div>`;
}

async function cargarListaAlumnos() {
  alumnosDelGrupo = await obtenerAlumnos(grupoAlumno.value);
  selectAlumno.innerHTML = "";
  alumnosDelGrupo.forEach(function (a) {
    selectAlumno.innerHTML += `<option value="${a.id}">${a.nombre}</option>`;
  });
  mostrarAlumno();
}

function mostrarAlumno() {
  const alumno = alumnosDelGrupo.find(a => a.id == selectAlumno.value);
  if (!alumno) {
    resultadoAlumno.innerHTML = "<p>Este grupo no tiene alumnos.</p>";
    return;
  }

  const orden = [...alumnosDelGrupo].sort((a, b) => b.final - a.final);
  const lugar = orden.findIndex(a => a.id == alumno.id) + 1;

  const aprobado = alumno.final >= 6;
  let barras = "";
  criterios.forEach(function ([nombre, campo]) {
    barras += barra(nombre, alumno[campo]);
  });

  resultadoAlumno.innerHTML = `
    <div class="tarjetas">
      <div class="tarjeta"><b>${alumno.final.toFixed(1)}</b><span>Promedio final</span></div>
      <div class="tarjeta"><b class="${aprobado ? "aprobado" : "reprobado"}">${aprobado ? "Aprobado" : "Reprobado"}</b><span>Estado</span></div>
      <div class="tarjeta"><b>${lugar}°</b><span>Lugar de ${alumnosDelGrupo.length}</span></div>
    </div>
    <div class="caja"><h2>Calificaciones por criterio</h2>${barras}</div>`;
}

grupoReporte.addEventListener("change", cargarReporteGrupo);
grupoAlumno.addEventListener("change", cargarListaAlumnos);
selectAlumno.addEventListener("change", mostrarAlumno);

botones.forEach(function (boton) {
  boton.addEventListener("click", async function () {
    if (boton.dataset.seccion === "reporteGrupo") {
      await llenarGrupos(grupoReporte);
      cargarReporteGrupo();
    }
    if (boton.dataset.seccion === "reporteAlumno") {
      await llenarGrupos(grupoAlumno);
      cargarListaAlumnos();
    }
  });
});

// ===== PARTE 4: EXPORTAR A PDF Y EXCEL =====
const GUINDA = "FF6D1F38";
const pesos = [20, 40, 25, 15];
const borde = { style: "thin", color: { argb: "FFE4DDE0" } };
const bordes = { top: borde, left: borde, bottom: borde, right: borde };

function exportarPDF() {
  const seccion = document.querySelector(".seccion:not(.oculta)");
  const selects = {
    calificaciones: "selectGrupo",
    reporteGrupo: "grupoReporte",
    reporteAlumno: "grupoAlumno"
  };
  const sel = document.getElementById(selects[seccion.id]);

  let texto = "";
  if (sel.selectedIndex >= 0) texto = sel.options[sel.selectedIndex].text;
  if (seccion.id === "reporteAlumno" && selectAlumno.selectedIndex >= 0) {
    texto += " · " + selectAlumno.options[selectAlumno.selectedIndex].text;
  }
  texto += " · " + new Date().toLocaleDateString("es-MX");
  document.getElementById("datosImpresion").textContent = texto;

  window.print();
}

function estiloEncabezado(fila) {
  fila.eachCell(function (celda) {
    celda.fill = { type: "pattern", pattern: "solid", fgColor: { argb: GUINDA } };
    celda.font = { bold: true, color: { argb: "FFFFFFFF" } };
    celda.alignment = { horizontal: "center", vertical: "middle" };
    celda.border = bordes;
  });
}

function estiloFila(fila) {
  fila.eachCell(function (celda, numero) {
    celda.border = bordes;
    if (numero > 1) celda.alignment = { horizontal: "center" };
  });
}

function ponerTitulo(hoja, texto, ultimaColumna) {
  hoja.mergeCells("A1:" + ultimaColumna + "1");
  hoja.getCell("A1").value = texto;
  hoja.getCell("A1").font = { bold: true, size: 14, color: { argb: GUINDA } };
  hoja.getCell("A2").value = "Fecha: " + new Date().toLocaleDateString("es-MX");
  hoja.getCell("A2").font = { color: { argb: "FF6B6B6B" } };
}

// Mete el logo a la hoja de Excel (columna = dónde empieza, contando desde 0)
async function ponerLogo(libro, hoja, columna) {
  try {
    const respuesta = await fetch("img/logo.png");
    if (!respuesta.ok) throw new Error("No se encontró img/logo.png");
    const blob = await respuesta.blob();
    const base64 = await new Promise(function (res, rej) {
      const r = new FileReader();
      r.onload = () => res(r.result);
      r.onerror = rej;
      r.readAsDataURL(blob);
    });
    const id = libro.addImage({ base64: base64, extension: "png" });
    for (let i = 1; i <= 4; i++) hoja.getRow(i).height = 22;
    hoja.addImage(id, { tl: { col: columna + 0.2, row: 0.1 }, ext: { width: 82, height: 93 } });
  } catch (error) {
    console.error("No se pudo poner el logo en el Excel:", error);
  }
}

async function descargarExcel(libro, nombreArchivo) {
  const datos = await libro.xlsx.writeBuffer();
  const blob = new Blob([datos], {
    type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
  });
  const enlace = document.createElement("a");
  enlace.href = URL.createObjectURL(blob);
  enlace.download = nombreArchivo;
  enlace.click();
}

async function exportarExcelGrupo(selectId) {
  const select = document.getElementById(selectId);
  const nombreGrupo = select.options[select.selectedIndex].text;
  const alumnos = await obtenerAlumnos(select.value);
  if (alumnos.length === 0) {
    alert("Este grupo no tiene alumnos.");
    return;
  }

  const libro = new ExcelJS.Workbook();
  const hoja = libro.addWorksheet("Calificaciones");
  hoja.columns = [{ width: 28 }, { width: 14 }, { width: 14 }, { width: 14 }, { width: 18 }, { width: 12 }, { width: 14 }];
  ponerTitulo(hoja, "Calificaciones · " + nombreGrupo, "G");
  await ponerLogo(libro, hoja, 7);

  const encabezado = hoja.getRow(4);
  encabezado.values = ["Alumno", "Tareas (20%)", "Examen (40%)", "Proyecto (25%)", "Participación (15%)", "Final", "Estado"];
  estiloEncabezado(encabezado);

  let suma = 0;
  let aprobados = 0;
  alumnos.forEach(function (a) {
    const aprobo = a.final >= 6;
    suma += a.final;
    if (aprobo) aprobados++;

    const fila = hoja.addRow([
      a.nombre, a.tareas, a.examen, a.proyecto, a.participacion,
      Number(a.final.toFixed(1)),
      aprobo ? "Aprobado" : "Reprobado"
    ]);
    estiloFila(fila);
    fila.getCell(7).font = { bold: true, color: { argb: aprobo ? "FF2F6F4E" : "FFB42318" } };
  });

  hoja.addRow([]);
  const resumen = [
    ["Promedio del grupo", Number((suma / alumnos.length).toFixed(1))],
    ["Aprobados", aprobados],
    ["Reprobados", alumnos.length - aprobados]
  ];
  resumen.forEach(function (datos) {
    const fila = hoja.addRow(datos);
    fila.getCell(1).font = { bold: true, color: { argb: GUINDA } };
    fila.getCell(2).alignment = { horizontal: "center" };
  });

  descargarExcel(libro, "Calificaciones " + nombreGrupo + ".xlsx");
}

async function exportarExcelAlumno() {
  const alumno = alumnosDelGrupo.find(a => a.id == selectAlumno.value);
  if (!alumno) {
    alert("No hay un alumno seleccionado.");
    return;
  }
  const nombreGrupo = grupoAlumno.options[grupoAlumno.selectedIndex].text;
  const orden = [...alumnosDelGrupo].sort((a, b) => b.final - a.final);
  const lugar = orden.findIndex(a => a.id == alumno.id) + 1;

  const libro = new ExcelJS.Workbook();
  const hoja = libro.addWorksheet("Alumno");
  hoja.columns = [{ width: 28 }, { width: 12 }, { width: 16 }];
  ponerTitulo(hoja, "Reporte de alumno · " + alumno.nombre, "C");
  await ponerLogo(libro, hoja, 3);
  hoja.getCell("A3").value = nombreGrupo;

  const encabezado = hoja.getRow(5);
  encabezado.values = ["Criterio", "Peso", "Calificación"];
  estiloEncabezado(encabezado);

  criterios.forEach(function ([nombre, campo], i) {
    const fila = hoja.addRow([nombre, pesos[i] + "%", alumno[campo]]);
    estiloFila(fila);
  });

  hoja.addRow([]);
  const aprobo = alumno.final >= 6;
  const resumen = [
    ["Promedio final", "", Number(alumno.final.toFixed(1))],
    ["Estado", "", aprobo ? "Aprobado" : "Reprobado"],
    ["Lugar en el grupo", "", lugar + " de " + alumnosDelGrupo.length]
  ];
  resumen.forEach(function (datos) {
    const fila = hoja.addRow(datos);
    fila.getCell(1).font = { bold: true, color: { argb: GUINDA } };
    fila.getCell(3).alignment = { horizontal: "center" };
  });

  descargarExcel(libro, "Reporte " + alumno.nombre + ".xlsx");
}

document.querySelectorAll(".btnPdf").forEach(function (b) {
  b.addEventListener("click", exportarPDF);
});
document.querySelectorAll(".btnExcelGrupo").forEach(function (b) {
  b.addEventListener("click", function () {
    exportarExcelGrupo(b.dataset.select);
  });
});
document.querySelector(".btnExcelAlumno").addEventListener("click", exportarExcelAlumno);