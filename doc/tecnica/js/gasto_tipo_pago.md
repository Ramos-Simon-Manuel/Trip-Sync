# gasto_tipo_pago.js

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
Script JavaScript que gestiona la selección de tipo de pago en formularios de gastos, mostrando u ocultando el selector de pagador según la opción elegida.

## Funcionalidad
- Sincroniza radios personalizados con radios originales ocultos.
- Muestra/oculta y habilita/deshabilita el selector de pagador según el tipo de pago.
- Maneja navegación Turbo para reinicializar en cambios de página.
- Establece valor por defecto 'personal' si no hay selección previa.

## Dependencias
- Elementos HTML: radios de tipo de pago, select de pagador, contenedores con data attributes.
- Turbo (para navegación SPA).

## Uso
Se incluye en páginas con formularios de gastos. Funciona con radios personalizados y originales sincronizados.