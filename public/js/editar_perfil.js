document.addEventListener("DOMContentLoaded", function () {
	const MAX_BIO = 500;
	const MAX_AVATAR_SIZE = 5 * 1024 * 1024; // 5MB

	const bioTextarea = document.querySelector("#editar_perfil_form_bio");
	const bioCount = document.getElementById("bioCount");

	// Si el textarea y el contador existen
	if (bioTextarea && bioCount) {
		// Asegurar accesibilidad
		bioCount.setAttribute('aria-live', 'polite');
		bioCount.setAttribute('role', 'status');

		// Buscar boton submit del formulario para deshabilitarlo si excede
		const form = bioTextarea.closest('form');
		const submitButtons = form ? form.querySelectorAll('[type="submit"]') : [];

		function setSubmitDisabled(disabled) {
			submitButtons.forEach(btn => btn.disabled = disabled);
		}

		// Función para actualizar el contador de caracteres
		function updateCount() {
			const count = bioTextarea.value.length;
			bioCount.textContent = `${count}/${MAX_BIO} caracteres`;
			bioCount.className = count > MAX_BIO ? 'text-danger' : 'text-muted';
			setSubmitDisabled(count > MAX_BIO);
		}

		// Escuchar el evento de entrada en el textarea
		bioTextarea.addEventListener('input', updateCount);
		updateCount();
	}

	const avatarInput = document.querySelector('#editar_perfil_form_avatar_file');

	if (avatarInput) {
		avatarInput.addEventListener('change', function (e) {
			const file = e.target.files && e.target.files[0];
			if (!file) return;

			// Validaciones
			if (file.size > MAX_AVATAR_SIZE) {
				alert('El archivo es demasiado grande. Máximo 5MB.');
				this.value = '';
				return;
			}

			if (!file.type.startsWith('image/')) {
				alert('Por favor selecciona un archivo de imagen válido (JPG/PNG/GIF).');
				this.value = '';
				return;
			}

			const reader = new FileReader();
			reader.onload = function (evt) {
				// Intentar encontrar un elemento de preview preferente
				let preview = document.getElementById('avatarPreview');
				if (!preview) {
					// fallback: buscar img con alt conocido
					preview = document.querySelector('img[alt="Avatar actual"]') || document.querySelector('img[alt="Avatar"]');
				}
				if (preview) {
					preview.src = evt.target.result;
				}
			};
			reader.onerror = function () {
				console.error('Error leyendo el archivo de imagen');
				alert('No se pudo cargar la vista previa de la imagen. Inténtalo de nuevo.');
			};
			try {
				reader.readAsDataURL(file);
			} catch (err) {
				console.error(err);
				alert('Error procesando el archivo seleccionado.');
				this.value = '';
			}
		});
	}
});
