(function () {
    // Inicializador que se ejecuta en cargas normales y en navegaciones Turbo
    function inicializarGastoTipoPago() {
        // Evitar inicializaciones duplicadas por ruta
        const clave = window.location.pathname + window.location.search;
        if (window.__gastoTipoPagoUltimaInit === clave) return;
        window.__gastoTipoPagoUltimaInit = clave;

        // Variables en español
        const radiosTipoPagoPersonalizados = document.querySelectorAll('.tipo-pago-option input[type="radio"]');
        const selectPagador = document.querySelector('select[name="gasto_form[pagador]"]');
        const contenedorPagador = document.getElementById('pagador-container');
        const ayudaPagador = document.getElementById('pagador-help');

        if (!radiosTipoPagoPersonalizados.length) {
            return; 
        }

        // Mostrar/ocultar y habilitar/deshabilitar el selector de pagador según el valor
        function alternarPagadorPorValor(valor) {
            if (!selectPagador) return;

            if (valor === 'personal') {
                selectPagador.disabled = false;
                selectPagador.required = true;
                if (contenedorPagador) {
                    contenedorPagador.style.display = 'block';
                    contenedorPagador.style.opacity = '1';
                    selectPagador.style.borderColor = '#198754';
                    selectPagador.style.borderWidth = '2px';
                }
                if (ayudaPagador) ayudaPagador.style.display = 'block';
            } else {
                selectPagador.disabled = true;
                selectPagador.required = false;
                try { selectPagador.value = ''; } catch (e) {}
                if (contenedorPagador) {
                    contenedorPagador.style.opacity = '0.5';
                    selectPagador.style.borderColor = '#dee2e6';
                    selectPagador.style.borderWidth = '1px';
                }
                if (ayudaPagador) ayudaPagador.style.display = 'none';
            }
        }

        // Sincronizar la selección personalizada hacia los radios originales (ocultos)
        function sincronizarAOtiginal(valor) {
            const radiosOriginales = document.querySelectorAll('input[name="gasto_form[tipo_pago]"]');
            if (!radiosOriginales.length) return;
            radiosOriginales.forEach(r => { r.checked = (r.value === valor); });
        }

        // Sincronizar desde los radios originales hacia los personalizados
        function sincronizarDesdeOriginal() {
            const originalSeleccionado = document.querySelector('input[name="gasto_form[tipo_pago]"]:checked');
            if (!originalSeleccionado) return null;
            const valor = originalSeleccionado.value;
            radiosTipoPagoPersonalizados.forEach(r => { r.checked = (r.value === valor); });
            return valor;
        }

        // Eventos de cambio en radios personalizados
        radiosTipoPagoPersonalizados.forEach(radio => {
            radio.addEventListener('change', function () {
                if (!this.checked) return;
                const valor = this.value;
                sincronizarAOtiginal(valor);
                // desmarcar otros personalizados (por si acaso)
                radiosTipoPagoPersonalizados.forEach(r => { if (r !== this) r.checked = false; });
                alternarPagadorPorValor(valor);
            });
        });

        // Eventos en radios originales (ocultos) para mantener sincronía
        const radiosOriginales = document.querySelectorAll('input[name="gasto_form[tipo_pago]"]');
        radiosOriginales.forEach(r => {
            r.addEventListener('change', function () {
                if (!this.checked) return;
                radiosTipoPagoPersonalizados.forEach(custom => { custom.checked = (custom.value === this.value); });
                alternarPagadorPorValor(this.value);
            });
        });

        // Inicializar: preferir valor pasado por data attribute en el contenedor
        const inicialDesdeData = contenedorPagador ? contenedorPagador.dataset.tipoPago : null;
        let valorInicial = null;
        if (inicialDesdeData) {
            valorInicial = inicialDesdeData;
        } else {
            // Si no hay data, intentar leer el radio original marcado
            const origSeleccionado = document.querySelector('input[name="gasto_form[tipo_pago]"]:checked');
            if (origSeleccionado) valorInicial = origSeleccionado.value;
        }

        // Si aún no hay valor, marcar 'personal' por defecto (UX)
        if (!valorInicial) valorInicial = 'personal';

        // Marcar el radio correspondiente entre los personalizados
        const radioASeleccionar = document.querySelector(`.tipo-pago-option input[type="radio"][value="${valorInicial}"]`);
        if (radioASeleccionar) radioASeleccionar.checked = true;

        // Asegurar que los originales están sincronizados
        sincronizarAOtiginal(valorInicial);
        alternarPagadorPorValor(valorInicial);
    }

    // Ejecutar al cargar por primera vez y también en navegaciones Turbo
    document.addEventListener('DOMContentLoaded', inicializarGastoTipoPago);
    document.addEventListener('turbo:load', inicializarGastoTipoPago);
})();
