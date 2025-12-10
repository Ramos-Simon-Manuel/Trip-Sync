# album-elementos.js

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
Script JavaScript que permite cargar dinámicamente elementos (destinos, actividades, alojamientos) en el formulario de subida de imágenes del álbum de viajes.

## Funcionalidad
- Detecta cambios en el selector de tipo de elemento.
- Realiza peticiones AJAX para obtener elementos del tipo seleccionado.
- Actualiza el selector de elementos específicos con las opciones cargadas.
- Muestra mensajes de ayuda y maneja errores.

## Dependencias
- Elementos HTML: `relacion_tipo`, `relacion_id`, `elemento-ayuda`.
- Endpoint backend: `/viajes/{id}/album/elementos/{tipo}`.

## Uso
Se incluye automáticamente en la página del formulario de subida de imágenes del álbum. No requiere configuración manual.
