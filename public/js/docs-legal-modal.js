/**
 * encoding: utf-8
 * Archivo: public/js/docs-legal-modal.js
 * Carga documentos legales en un modal Bootstrap
 */

(function() {
	const MODAL_ID = "docLegalModal";

	/**
	 * Inicializa los event listeners para los botones de documentos legales
	 */
	function initDocButtons() {
		// Event listeners en botones con clase .js-open-doc
		document.querySelectorAll(".js-open-doc").forEach((button) => {
			// Evitar añadir múltiples event listeners
			if (button.hasAttribute('data-doc-initialized')) {
				return;
			}

			button.addEventListener("click", function (e) {
				e.preventDefault();
				const docName = this.getAttribute("data-doc");
				if (docName) {
					loadDoc(docName);
				}
			});

			// Marcar como inicializado
			button.setAttribute('data-doc-initialized', 'true');
		});
	}

	/**
	 * Carga un documento legal desde el servidor
	 */
	async function loadDoc(name) {
		// Crear modal si no existe
		if (!document.getElementById(MODAL_ID)) {
			ModalHelper.create(MODAL_ID, 'Documento', '<p class="text-center">Cargando...</p>', 'modal-lg');
		}

		// Abrir modal
		ModalHelper.open(MODAL_ID);

		// Mostrar loading
		ModalHelper.showLoading(MODAL_ID, 'Cargando documento...');

		// Actualizar título
		const titulo = formatearTituloDocumento(name);
		ModalHelper.updateTitle(MODAL_ID, titulo);

		try {
			const response = await fetch(`/doc/legal/${encodeURIComponent(name)}`, {
				method: "GET",
				credentials: "same-origin",
				headers: {
					Accept: "text/html",
					"X-Requested-With": "XMLHttpRequest",
				},
			});

			if (!response.ok) {
				throw new Error(`Error ${response.status}`);
			}

			const htmlContent = await response.text();

			if (!htmlContent) {
				throw new Error("El documento está vacío");
			}

			// Actualizar contenido
			ModalHelper.updateContent(MODAL_ID, htmlContent);

		} catch (error) {
			console.error("Error al cargar el documento:", error);
			ModalHelper.showError(MODAL_ID, `Error al cargar el documento: ${error.message}`);
		}
	}

	/**
	 * Formatea el nombre del documento para mostrar como título
	 */
	function formatearTituloDocumento(name) {
		const titulos = {
			"terminos-condiciones-trip_sync": "Términos y Condiciones",
			"politica-privacidad-trip_sync": "Política de Privacidad",
			"politica-cookies-trip_sync": "Política de Cookies",
			"conocenos": "Conócenos"
		};
		return titulos[name] || name;
	}

	// Función para inicializar cuando el DOM esté listo
	function initWhenReady() {
		if (document.readyState === 'loading') {
			// DOM aún cargando, esperar
			document.addEventListener('DOMContentLoaded', initDocButtons);
		} else {
			// DOM ya cargado, inicializar inmediatamente
			initDocButtons();
		}
	}

	// Inicializar
	initWhenReady();

	// También inicializar cuando se cargue contenido dinámicamente (por si acaso)
	// Esto es útil si el contenido se carga vía AJAX después de que se inicialice el script
	const observer = new MutationObserver(function(mutations) {
		mutations.forEach(function(mutation) {
			if (mutation.type === 'childList') {
				mutation.addedNodes.forEach(function(node) {
					if (node.nodeType === Node.ELEMENT_NODE) {
						// Si se añade un elemento con la clase js-open-doc, inicializarlo
						if (node.classList && node.classList.contains('js-open-doc')) {
							initDocButtons();
						}
						// También verificar hijos del elemento añadido
						const docButtons = node.querySelectorAll ? node.querySelectorAll('.js-open-doc') : [];
						if (docButtons.length > 0) {
							initDocButtons();
						}
					}
				});
			}
		});
	});

	// Observar cambios en el DOM
	observer.observe(document.body, {
		childList: true,
		subtree: true
	});

})();
