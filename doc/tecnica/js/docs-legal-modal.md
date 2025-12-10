# docs-legal-modal.js

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
Script JavaScript que carga documentos legales (términos, privacidad, cookies) en un modal Bootstrap de forma asíncrona.

## Funcionalidad
- Inicializa event listeners en botones con clase .js-open-doc.
- Carga documentos legales vía AJAX desde el servidor.
- Muestra contenido en modal con título formateado.
- Maneja errores de carga y contenido vacío.
- Soporta carga dinámica de contenido (MutationObserver).

## Dependencias
- Bootstrap para el modal.
- ModalHelper (helper personalizado para modales, definido en modal.js).
- Elementos HTML con clase .js-open-doc y atributo data-doc.

## Relación con otros scripts
Depende de `modal.js` para crear y gestionar el modal donde se muestran los documentos legales. Usa métodos como `ModalHelper.create()`, `ModalHelper.open()`, `ModalHelper.showLoading()`, etc.

## Uso
Se incluye en páginas que requieren mostrar documentos legales. Los botones deben tener la clase js-open-doc y el atributo data-doc con el nombre del documento.