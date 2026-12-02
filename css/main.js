document.addEventListener('DOMContentLoaded', () => {
    iniciarTooltips();
    iniciarPopovers();
    cerrarAlertas();
    confirmarAcciones();
    bloquearFormularios();
});

function iniciarTooltips() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((elemento) => {
        new bootstrap.Tooltip(elemento);
    });
}

function iniciarPopovers() {
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach((elemento) => {
        new bootstrap.Popover(elemento);
    });
}

function cerrarAlertas() {
    document.querySelectorAll('.alert-auto').forEach((alerta) => {
        window.setTimeout(() => {
            bootstrap.Alert.getOrCreateInstance(alerta).close();
        }, 4500);
    });
}

function confirmarAcciones() {
    document.querySelectorAll('[data-confirm]').forEach((elemento) => {
        elemento.addEventListener('click', (evento) => {
            if (!window.confirm(elemento.dataset.confirm)) {
                evento.preventDefault();
            }
        });
    });
}

function bloquearFormularios() {
    document.querySelectorAll('form[data-loading]').forEach((formulario) => {
        formulario.addEventListener('submit', () => {
            const boton = formulario.querySelector('[type="submit"]');

            if (!boton || boton.disabled) {
                return;
            }

            boton.disabled = true;
            boton.dataset.textoOriginal = boton.innerHTML;
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Procesando...';
        });
    });
}
