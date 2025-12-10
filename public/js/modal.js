/**
 * encoding: utf-8
 * Archivo: public/js/modal.js
 * Helper simple para modales Bootstrap
 * Funciones básicas para crear y gestionar modales dinámicamente
 */

(function(){
    if (window.ModalHelper) return; // Evitar redeclaración si ya existe

    const ModalHelper = {
    /**
     * Crea un modal Bootstrap dinámicamente
     * @param {string} id - ID del modal
     * @param {string} title - Título del modal
     * @param {string} content - Contenido HTML del modal
     * @param {string} size - Tamaño: '', 'modal-lg', 'modal-xl' (por defecto '')
     * @returns {HTMLElement} - Elemento del modal
     */
    create: function(id, title, content, size = '') {
        // Verificar si ya existe
        let modal = document.getElementById(id);
        if (modal) {
            modal.remove();
        }

        // HTML del modal Bootstrap estándar
        const modalHTML = `
            <div class="modal fade" id="${id}" tabindex="-1" aria-labelledby="${id}Label" aria-hidden="true">
                <div class="modal-dialog ${size}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="${id}Label">${title}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ${content}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);
        return document.getElementById(id);
    },

    /**
     * Abre un modal existente
     * @param {string} id - ID del modal
     */
    open: function(id) {
        const modalElement = document.getElementById(id);
        if (modalElement) {
            const modal = new bootstrap.Modal(modalElement);
            modal.show();
        }
    },

    /**
     * Cierra un modal
     * @param {string} id - ID del modal
     */
    close: function(id) {
        const modalElement = document.getElementById(id);
        if (modalElement) {
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) modal.hide();
        }
    },

    /**
     * Actualiza el contenido de un modal
     * @param {string} id - ID del modal
     * @param {string} content - Nuevo contenido HTML
     */
    updateContent: function(id, content) {
        const modalElement = document.getElementById(id);
        if (modalElement) {
            const body = modalElement.querySelector('.modal-body');
            if (body) body.innerHTML = content;
        }
    },

    /**
     * Actualiza el título de un modal
     * @param {string} id - ID del modal
     * @param {string} title - Nuevo título
     */
    updateTitle: function(id, title) {
        const modalElement = document.getElementById(id);
        if (modalElement) {
            const titleElement = modalElement.querySelector('.modal-title');
            if (titleElement) titleElement.textContent = title;
        }
    },

    /**
     * Muestra un spinner de carga
     * @param {string} id - ID del modal
     * @param {string} message - Mensaje de carga
     */
    showLoading: function(id, message = 'Cargando...') {
        this.updateContent(id, `
            <div class="text-center py-4">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">${message}</span>
                </div>
                <p class="mt-3">${message}</p>
            </div>
        `);
    },

    /**
     * Muestra un mensaje de error
     * @param {string} id - ID del modal
     * @param {string} errorMessage - Mensaje de error
     */
    showError: function(id, errorMessage) {
        this.updateContent(id, `
            <div class="alert alert-danger">
                <h5>Error</h5>
                <p>${errorMessage}</p>
            </div>
        `);
    }
    };

    // Exponer globalmente
    window.ModalHelper = ModalHelper;
})();
