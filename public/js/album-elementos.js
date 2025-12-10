// Script para cargar elementos dinámicamente en el formulario de subir imágenes del álbum
document.addEventListener('DOMContentLoaded', function() {
    const selectTipo = document.getElementById('relacion_tipo');
    const selectElemento = document.getElementById('relacion_id');
    const ayuda = document.getElementById('elemento-ayuda');

    if (!selectTipo || !selectElemento || !ayuda) {
        console.warn('Elementos del formulario de álbum no encontrados');
        return;
    }

    selectTipo.addEventListener('change', function() {
        const tipo = this.value;

        if (!tipo) {
            selectElemento.disabled = true;
            selectElemento.innerHTML = '<option value="">-- Selecciona primero un tipo --</option>';
            ayuda.textContent = 'Primero selecciona un tipo de elemento';
            return;
        }

        // Cargar elementos mediante AJAX
        selectElemento.disabled = true;
        selectElemento.innerHTML = '<option value="">Cargando...</option>';
        ayuda.textContent = 'Cargando elementos...';

        // Obtener el ID del viaje desde el formulario o URL
        const viajeId = document.querySelector('form[id="formSubirImagenes"]').action.match(/\/viajes\/([^\/]+)\//)?.[1];

        if (!viajeId) {
            console.error('No se pudo obtener el ID del viaje');
            selectElemento.innerHTML = '<option value="">Error: ID de viaje no encontrado</option>';
            ayuda.textContent = 'Error al obtener datos del viaje';
            selectElemento.disabled = true;
            return;
        }

        fetch(`/viajes/${viajeId}/album/elementos/${tipo}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                return response.json();
            })
            .then(data => {
                if (data.length === 0) {
                    selectElemento.innerHTML = '<option value="">No hay elementos disponibles</option>';
                    ayuda.textContent = 'No hay elementos de este tipo en el viaje';
                    selectElemento.disabled = true;
                } else {
                    selectElemento.innerHTML = '<option value="">-- Opcional --</option>';
                    data.forEach(elemento => {
                        const option = document.createElement('option');
                        option.value = elemento.id;
                        option.textContent = elemento.nombre;
                        selectElemento.appendChild(option);
                    });
                    selectElemento.disabled = false;
                    ayuda.textContent = `Selecciona un ${tipo} específico (opcional)`;
                }
            })
            .catch(error => {
                console.error('Error al cargar elementos:', error);
                selectElemento.innerHTML = '<option value="">Error al cargar</option>';
                ayuda.textContent = 'Error al cargar los elementos';
                selectElemento.disabled = true;
            });
    });
});