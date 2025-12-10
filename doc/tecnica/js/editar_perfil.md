# editar_perfil.js

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
Script JavaScript que valida y mejora la experiencia de usuario en el formulario de edición de perfil, incluyendo contador de caracteres para la bio y preview de avatar.

## Funcionalidad
- Cuenta caracteres en el campo de bio (máximo 500) y cambia color según exceda el límite.
- Deshabilita el botón de envío si la bio excede el límite.
- Valida archivos de avatar (tamaño máximo 5MB, tipo imagen).
- Muestra preview de la imagen seleccionada para avatar.

## Dependencias
- Elementos HTML: textarea de bio, contador de caracteres, input de archivo para avatar.
- Bootstrap para clases CSS (text-danger, text-muted).

## Uso
Se incluye en la página de edición de perfil. Funciona automáticamente al cargar elementos del formulario.