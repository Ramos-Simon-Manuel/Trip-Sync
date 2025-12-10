# cambiar_password.js

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
Script JavaScript que valida en tiempo real el formulario de cambio de contraseña, proporcionando feedback visual sobre la fortaleza de la contraseña y coincidencia de confirmación.

## Funcionalidad
- Valida la fortaleza de la nueva contraseña (longitud, letras, números).
- Verifica que la confirmación coincida con la nueva contraseña.
- Muestra feedback visual con iconos de éxito/error.
- Habilita/deshabilita el botón de envío según la validez.
- Soporta modo desarrollo con validación relajada.

## Dependencias
- Elementos HTML: campos de contraseña actual, nueva y confirmación, elementos de feedback.
- Bootstrap para clases CSS.
- Font Awesome para iconos.

## Uso
Se incluye en páginas con formularios de cambio de contraseña. Detecta automáticamente el modo desarrollo desde data-attributes.