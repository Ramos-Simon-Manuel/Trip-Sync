# modal.js

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
Helper JavaScript que facilita la creación y gestión de modales Bootstrap de forma programática, proporcionando métodos para crear, abrir, cerrar y actualizar modales dinámicamente.

## Funcionalidad
- Crea modales Bootstrap con HTML dinámico.
- Abre y cierra modales existentes.
- Actualiza contenido y título de modales.
- Muestra estados de carga con spinner.
- Muestra mensajes de error en modales.

## Dependencias
- Bootstrap (para modales y componentes).
- Elementos HTML donde se insertan los modales.

## Relación con otros scripts
Es utilizado por `docs-legal-modal.js` para crear y gestionar el modal donde se muestran los documentos legales. Proporciona la funcionalidad base de modales que ese script necesita.

## Uso
Se incluye globalmente como window.ModalHelper. Métodos disponibles: create, open, close, updateContent, updateTitle, showLoading, showError.