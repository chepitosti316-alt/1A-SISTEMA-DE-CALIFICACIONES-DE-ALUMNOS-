
const pantallas = document.querySelectorAll(".pantalla");
const mensaje = document.getElementById("mensaje");

function mostrarPantalla(id) {
    pantallas.forEach(pantalla => {
        pantalla.classList.toggle("activa", pantalla.id === id);
    });

    mensaje.textContent = "";
    window.scrollTo({ top: 0, behavior: "smooth" });
}

document.querySelectorAll("[data-ir]").forEach(boton => {
    boton.addEventListener("click", () => {
        mostrarPantalla(boton.dataset.ir);
    });
});

document.getElementById("formLogin").addEventListener("submit", function(event) {
    event.preventDefault();

    mensaje.textContent =
        "La interfaz funciona, pero debes conectar un servidor para validar usuarios reales.";
});

document.getElementById("formRegistro").addEventListener("submit", function(event) {
    event.preventDefault();

    const password = document.getElementById("nuevaContrasena").value;
    const confirmacion = document.getElementById("confirmarContrasena").value;

    if (password !== confirmacion) {
        mensaje.textContent = "Las contraseñas no coinciden.";
        return;
    }

    if (password.length < 8) {
        mensaje.textContent = "La contraseña debe tener al menos 8 caracteres.";
        return;
    }

    mensaje.textContent =
        "Validación completada. Para crear la cuenta, conecta un servidor.";
});

document.getElementById("formRecuperar").addEventListener("submit", function(event) {
    event.preventDefault();

    mensaje.textContent =
        "Formulario listo. La recuperación real requiere un servicio seguro de correo.";
});

let codigoActual = null;
let codigoCaduca = 0;
let codigoUsado = false;

document.getElementById("formSolicitarCodigo").addEventListener("submit", function(event) {
    event.preventDefault();

    codigoActual = String(
        Math.floor(100000 + Math.random() * 900000)
    );

    codigoCaduca = Date.now() + 2 * 60 * 1000;
    codigoUsado = false;

    document.getElementById("codigoMostrado").textContent = codigoActual;
    document.getElementById("zonaCodigo").hidden = false;
    document.getElementById("codigoIngresado").value = "";

    mensaje.textContent =
        "Código de prueba generado. En producción debe enviarlo un servidor al administrador.";
});

document.getElementById("formVerificarCodigo").addEventListener("submit", function(event) {
    event.preventDefault();

    const ingresado = document.getElementById("codigoIngresado").value.trim();

    if (!codigoActual) {
        mensaje.textContent = "Primero solicita un código.";
        return;
    }

    if (codigoUsado) {
        mensaje.textContent = "El código ya fue utilizado. Solicita otro.";
        return;
    }

    if (Date.now() > codigoCaduca) {
        codigoActual = null;
        mensaje.textContent = "El código caducó. Solicita uno nuevo.";
        return;
    }

    if (ingresado !== codigoActual) {
        mensaje.textContent = "Código incorrecto. Inténtalo de nuevo.";
        return;
    }

    codigoUsado = true;
    codigoActual = null;

    mensaje.textContent =
        "¡Código verificado! Esta es solo una demostración, todavía falta la autenticación segura del administrador.";
});

document.getElementById("codigoIngresado").addEventListener("input", function() {
    this.value = this.value.replace(/\D/g, "").slice(0, 6);
});
