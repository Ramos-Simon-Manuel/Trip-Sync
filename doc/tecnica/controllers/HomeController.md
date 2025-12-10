# HomeController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `HomeController` es el controlador responsable de mostrar la página de inicio pública de la aplicación TripSync. Proporciona información general sobre la aplicación y sus características, actuando como una portada informativa con un llamado a la acción (CTA) hacia "Explorar públicos".

**Namespace:** `App\Controller`  
**Ruta base:** `/home`  
**Archivo:** `src/Controller/HomeController.php`  
**Dependencias:**
- `LoggerInterface`: Para logging de operaciones.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor del controlador que inyecta las dependencias necesarias.

**Parámetros:**
- `LoggerInterface $logger`: Logger para registrar eventos.

---

### index()

**Ruta:** `/home`  
**Método HTTP:** GET  
**Nombre de ruta:** `home`

**Descripción:** Muestra la página de inicio pública con información general sobre TripSync.

**Lógica:**
- Registra en el log que se está mostrando la página de inicio.
- Renderiza la plantilla `home.html.twig` con el título "TripSync — Planifica viajes en grupo".

**Respuesta:** Página HTML de la portada informativa.

---

