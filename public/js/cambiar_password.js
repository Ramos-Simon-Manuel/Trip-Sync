document.addEventListener('DOMContentLoaded', function() {
    const root = document.getElementById('cambiar-password-root');
    if (!root) return;

    const campoContrasena = document.querySelector('#cambiar_password_form_password_nueva_first');
    const campoConfirmacion = document.querySelector('#cambiar_password_form_password_nueva_second');
    const campoActual = document.querySelector('#cambiar_password_form_password_actual');
    const feedbackContrasena = document.getElementById('password-feedback');
    const feedbackConfirmacion = document.getElementById('confirm-feedback');
    const botonEnviar = document.getElementById('submit-btn');

    // Si faltan los campos esperados, no hacemos nada (evita errores en páginas donde el partial se incluya sin el formulario)
    if (!campoContrasena || !campoConfirmacion || !campoActual) return;

    // Detectar modo desarrollo desde el data-attribute
    const modoDesarrollo = root.dataset.modoDesarrollo === 'true';

    function validarContrasena(contrasena) {
        if (modoDesarrollo) {
            return {
                longitudMinima: true,
                tieneLetra: true,
                tieneNumero: true,
                esValida: contrasena.length > 0
            };
        }

        const longitudMinima = contrasena.length >= 8;
        const tieneLetra = /[a-zA-Z]/.test(contrasena);
        const tieneNumero = /\d/.test(contrasena);

        return {
            longitudMinima,
            tieneLetra,
            tieneNumero,
            esValida: longitudMinima && tieneLetra && tieneNumero
        };
    }

    function actualizarFeedbackContrasena() {
        const contrasena = campoContrasena.value;
        const validacion = validarContrasena(contrasena);

        if (contrasena === '') {
            feedbackContrasena.innerHTML = '';
            return;
        }

        if (modoDesarrollo) {
            feedbackContrasena.innerHTML = '<small class="text-warning"><i class="fas fa-wrench me-1"></i>Modo desarrollo: cualquier contraseña es válida</small>';
            return validacion.esValida;
        }

        let retroalimentacion = '<small>';

        if (validacion.longitudMinima) {
            retroalimentacion += '<span class="text-success"><i class="fas fa-check me-1"></i>Mínimo 8 caracteres</span><br>';
        } else {
            retroalimentacion += '<span class="text-danger"><i class="fas fa-times me-1"></i>Mínimo 8 caracteres</span><br>';
        }

        if (validacion.tieneLetra) {
            retroalimentacion += '<span class="text-success"><i class="fas fa-check me-1"></i>Contiene al menos una letra</span><br>';
        } else {
            retroalimentacion += '<span class="text-danger"><i class="fas fa-times me-1"></i>Debe contener al menos una letra</span><br>';
        }

        if (validacion.tieneNumero) {
            retroalimentacion += '<span class="text-success"><i class="fas fa-check me-1"></i>Contiene al menos un número</span>';
        } else {
            retroalimentacion += '<span class="text-danger"><i class="fas fa-times me-1"></i>Debe contener al menos un número</span>';
        }

        retroalimentacion += '</small>';
        feedbackContrasena.innerHTML = retroalimentacion;

        return validacion.esValida;
    }

    function actualizarFeedbackConfirmacion() {
        const contrasena = campoContrasena.value;
        const confirmacion = campoConfirmacion.value;

        if (confirmacion === '') {
            feedbackConfirmacion.innerHTML = '';
            return;
        }

        if (contrasena === confirmacion) {
            feedbackConfirmacion.innerHTML = '<small class="text-success"><i class="fas fa-check me-1"></i>Las contraseñas coinciden</small>';
            return true;
        } else {
            feedbackConfirmacion.innerHTML = '<small class="text-danger"><i class="fas fa-times me-1"></i>Las contraseñas no coinciden</small>';
            return false;
        }
    }

    function actualizarBotonEnviar() {
        const contrasenaValida = actualizarFeedbackContrasena();
        const confirmacionValida = actualizarFeedbackConfirmacion();
        const contrasenaActual = campoActual.value.trim();

        const puedeEnviar = contrasenaValida && confirmacionValida && contrasenaActual.length > 0;

        if (botonEnviar) botonEnviar.disabled = !puedeEnviar;

        if (botonEnviar) {
            if (puedeEnviar) {
                botonEnviar.classList.remove('btn-secondary');
                botonEnviar.classList.add('btn-primary');
            } else {
                botonEnviar.classList.remove('btn-primary');
                botonEnviar.classList.add('btn-secondary');
            }
        }
    }

    // Event listeners
    if (campoContrasena) campoContrasena.addEventListener('input', actualizarBotonEnviar);
    if (campoConfirmacion) campoConfirmacion.addEventListener('input', actualizarBotonEnviar);
    if (campoActual) campoActual.addEventListener('input', actualizarBotonEnviar);

    // Validación inicial
    actualizarBotonEnviar();
});
