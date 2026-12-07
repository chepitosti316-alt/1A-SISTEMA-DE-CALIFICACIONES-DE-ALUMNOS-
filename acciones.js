
document.addEventListener("DOMContentLoaded", function () {

    // CONFIRMAR ELIMINACIÓN

    const formularios = document.querySelectorAll(".form-eliminar");

    formularios.forEach(function (formulario) {

        formulario.addEventListener("submit", function (evento) {

            const confirmar = confirm(
                "¿Estás seguro de que deseas eliminar este maestro? Esta acción no se puede deshacer."
            );

            if (!confirmar) {
                evento.preventDefault();
            }

        });

    });


    // BUSCADOR AUTOMÁTICO

    const buscador = document.getElementById("buscarMaestro");

    const filas = document.querySelectorAll(".registro-maestro");

    const contador = document.getElementById("totalVisible");

    const mensaje = document.getElementById("sinResultados");


    if (buscador) {

        buscador.addEventListener("input", function () {

            const texto = buscador.value.toLowerCase().trim();

            let encontrados = 0;


            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLowerCase();

                if (contenido.includes(texto)) {

                    fila.style.display = "";

                    encontrados++;

                } else {

                    fila.style.display = "none";

                }

            });


            if (contador) {

                contador.textContent = encontrados;

            }


            if (mensaje) {

                mensaje.hidden = encontrados !== 0;

            }

        });

    }

});
