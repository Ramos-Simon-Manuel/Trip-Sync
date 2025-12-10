# DocLegalController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `DocLegalController` es el controlador encargado de cargar y mostrar documentos legales de la aplicación TripSync vía AJAX en modales. Carga archivos HTML desde el directorio `public/legal/html/` y extrae el contenido relevante para presentarlo al usuario.

**Namespace:** `App\Controller`  
**Ruta base:** `/doc/legal/{doc}`  
**Archivo:** `src/Controller/DocLegalController.php`  
**Dependencias:**
- `LoggerInterface`: Para logging de operaciones.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor del controlador que inyecta las dependencias necesarias.

**Parámetros:**
- `LoggerInterface $logger`: Logger para registrar eventos.

---

### show()

**Ruta:** `/doc/legal/{doc}`  
**Método HTTP:** GET  
**Nombre de ruta:** `app_doc_legal_show`

**Descripción:** Carga un documento legal específico vía AJAX y devuelve su contenido HTML para ser mostrado en un modal.

**Parámetros:**
- `string $doc`: Identificador del documento legal (e.g., 'terminos-condiciones-trip_sync').

**Lógica:**
- Verifica que el documento esté en la lista de archivos permitidos para seguridad.
- Construye la ruta completa del archivo usando `kernel.project_dir`.
- Verifica que el archivo exista.
- Lee el contenido del archivo HTML.
- Parsear el HTML con DOMDocument y extrae el contenido del div con clase 'container', o el body como fallback.
- Retorna el HTML limpio con headers apropiados para no cachear.
- Maneja errores con respuestas JSON de error.

**Documentos permitidos:**
- `terminos-condiciones-trip_sync`: Términos y condiciones.
- `politica-privacidad-trip_sync`: Política de privacidad.
- `politica-cookies-trip_sync`: Política de cookies.
- `conocenos`: Información sobre la aplicación.

**Respuesta:** Contenido HTML del documento o JSON de error en caso de fallo.

---
