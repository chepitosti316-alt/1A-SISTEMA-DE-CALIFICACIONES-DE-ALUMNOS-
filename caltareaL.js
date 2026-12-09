const alumnos = [
    "Juan Pérez",
    "María López",
    "Pedro Gómez",
    "Ana Martínez"
];
function editarPorcentaje(
categoria,
nuevoValor
){

    alert("funciona");

    nuevoValor =
    parseFloat(nuevoValor); }
const tbody = document.getElementById("tbody");

alumnos.forEach(nombre => {

    const fila = document.createElement("tr");

    fila.innerHTML = `
        <td class="alumno">${nombre}</td>
        <td class="final">0.0</td>
    `;

    tbody.appendChild(fila);

});

let rubrica = {};

/* ===================================
   RÚBRICAS
=================================== */

function renderRubrica(){

    let html = "";
    let total = 0;

    for(let categoria in rubrica){

        total += Number(rubrica[categoria]);

        html += `
        <div class="item-rubrica">

            <span style="font-weight:bold;">
                ${categoria}
            </span>

            <div style="
                display:flex;
                gap:8px;
                align-items:center;
            ">

                <input
                    type="number"
                    min="0"
                    max="100"
                    value="${rubrica[categoria]}"
                    onblur="editarPorcentaje('${categoria}',this.value)"
                    class="input-rubrica"
                >

                <button
                    onclick="eliminarCategoria('${categoria}')"
                    style="
                        background:#dc2626;
                        color:white;
                        border:none;
                        padding:5px 10px;
                        border-radius:6px;
                        cursor:pointer;
                    "
                >
                    🗑
                </button>

            </div>

        </div>
        `;
    }

    document.getElementById(
    "listaRubrica"
    ).innerHTML = html;

    let mensaje = "";

    if(total < 100){

        mensaje = `
        <span class="error">
            Falta ${100-total}% para completar la rúbrica
        </span>
        `;
    }
    else{

        mensaje = `
        <span class="correcto">
            Total: 100% ✅
        </span>
        `;
    }

    document.getElementById(
    "totalRubrica"
    ).innerHTML = `
        ${mensaje}

        <div style="
            margin-top:10px;
            height:15px;
            background:#ddd;
            border-radius:10px;
            overflow:hidden;
        ">

            <div style="
                height:100%;
                width:${Math.min(total,100)}%;
                background:
                ${
                    total===100
                    ? "#16a34a"
                    : "#f59e0b"
                };
            ">

            </div>

        </div>
    `;
}

function agregarCategoria(){

    const nombre =
    document.getElementById(
    "nombreCategoria"
    ).value.trim();

    const porcentaje =
    Number(
    document.getElementById(
    "porcentajeCategoria"
    ).value
    );

    if(nombre === ""){

        alert(
        "Ingresa un nombre"
        );

        return;
    }

    if(
        Object.prototype
        .hasOwnProperty.call(
            rubrica,
            nombre
        )
    ){

        alert(
        "La categoría ya existe"
        );

        return;
    }

    if(porcentaje <= 0){

        alert(
        "Porcentaje inválido"
        );

        return;
    }

    const totalActual =
    Object.values(rubrica)
    .reduce(
        (a,b)=>a+b,
        0
    );

    if(
        totalActual +
        porcentaje >
        100
    ){

        alert(
        "No puedes superar el 100%"
        );

        return;
    }

    rubrica[nombre] =
    porcentaje;

    renderRubrica();
    actualizarSelect();

    document.getElementById(
    "nombreCategoria"
    ).value = "";

    document.getElementById(
    "porcentajeCategoria"
    ).value = "";
}

function editarPorcentaje(
categoria,
nuevoValor
){

    nuevoValor =
    parseFloat(nuevoValor);

    if(isNaN(nuevoValor)){
        return;
    }

    if(nuevoValor < 0){
        nuevoValor = 0;
    }

    let suma = 0;

    for(let cat in rubrica){

        if(cat === categoria){

            suma += nuevoValor;

        }else{

            suma += Number(
            rubrica[cat]
            );
        }
    }

    if(suma > 100){

        alert(
        "No puedes superar el 100%"
        );

        renderRubrica();

        return;
    }

    rubrica[categoria] =
    nuevoValor;

    renderRubrica();
    actualizarSelect();
    recalcularTodo();
}

function eliminarCategoria(
categoria
){

    const eliminar =
    confirm(
    `¿Eliminar ${categoria}?`
    );

    if(!eliminar){
        return;
    }

    delete rubrica[categoria];

    renderRubrica();
    actualizarSelect();
    recalcularTodo();
}

function actualizarSelect(){

    const select =
    document.getElementById(
    "categoriaTarea"
    );

    select.innerHTML = "";

    for(let categoria in rubrica){

        select.innerHTML += `
        <option value="${categoria}">
        ${categoria}
        </option>
        `;
    }
}

/* ===================================
   MODAL
=================================== */

function abrirModal(){

    if(
        Object.keys(rubrica)
        .length === 0
    ){

        alert(
        "Primero crea una categoría"
        );

        return;
    }

    document.getElementById(
    "modal"
    ).style.display =
    "flex";
}

window.onclick = function(e){

    if(e.target.id === "modal"){

        document.getElementById(
        "modal"
        ).style.display =
        "none";
    }
};

/* ===================================
   TAREAS
=================================== */

function agregarTarea(){

    const nombre =
    document.getElementById(
    "nombreTarea"
    ).value.trim();

    if(nombre === ""){
        return;
    }

    const categoria =
    document.getElementById(
    "categoriaTarea"
    ).value;

    const th =
    document.createElement(
    "th"
    );

    th.textContent =
    nombre;

    th.dataset.categoria =
    categoria;

    document.getElementById(
    "encabezado"
    ).insertBefore(
        th,
        document.getElementById(
        "encabezado"
        ).lastElementChild
    );

    document
    .querySelectorAll(
    "#tbody tr"
    )
    .forEach(fila=>{

        const td =
        document.createElement("td");

        const input =
        document.createElement("input");

        input.type = "number";
        input.min = 0;
        input.max = 10;
        input.step = 0.1;

        input.className =
        "calificacion";

        input.dataset.categoria =
        categoria;

        input.addEventListener(
        "input",
        ()=>{

            pintarNota(input);
            actualizarFinal(fila);

        });

        td.appendChild(input);

        fila.insertBefore(
            td,
            fila.lastElementChild
        );

    });

    document.getElementById(
    "nombreTarea"
    ).value = "";

    document.getElementById(
    "modal"
    ).style.display =
    "none";
}

/* ===================================
   CALIFICACIONES
=================================== */

function pintarNota(input){

    const valor =
    Number(input.value);

    if(valor >= 7){

        input.style.background =
        "#bbf7d0";

    }else{

        input.style.background =
        "#fecaca";
    }
}

function actualizarFinal(fila){

    let categorias = {};

    for(let cat in rubrica){
        categorias[cat] = [];
    }

    fila
    .querySelectorAll(
    ".calificacion"
    )
    .forEach(input=>{

        const categoria =
        input.dataset.categoria;

        if(
            input.value !== ""
            &&
            categorias[categoria]
        ){

            categorias[categoria]
            .push(
                Number(input.value)
            );
        }

    });

    let final = 0;

    for(let categoria in rubrica){

        const lista =
        categorias[categoria];

        let promedio = 0;

        if(
            lista &&
            lista.length > 0
        ){

            promedio =
            lista.reduce(
                (a,b)=>a+b,
                0
            ) / lista.length;
        }

        final +=
        promedio *
        (
            rubrica[categoria]
            /100
        );
    }

    const celda =
    fila.querySelector(
    ".final"
    );

    celda.textContent =
    final.toFixed(1);

    if(final >= 7){

        celda.style.color =
        "#16a34a";

    }else{

        celda.style.color =
        "#dc2626";
    }
}

function recalcularTodo(){

    document
    .querySelectorAll(
    "#tbody tr"
    )
    .forEach(fila=>{

        actualizarFinal(
        fila
        );

    });
}

/* ===================================
   INICIO
=================================== */

renderRubrica();
actualizarSelect();