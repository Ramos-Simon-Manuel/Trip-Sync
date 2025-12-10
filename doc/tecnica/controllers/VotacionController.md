# VotacionController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `VotacionController` gestiona las votaciones en propuestas de viaje, permitiendo votar y cerrar votaciones.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/viajes/{id}/votacion/{votacionId}`  
**Archivo:** `src/Controller/Colaboracion/VotacionController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir votos y cambios.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `LoggerInterface $logger`

---

### ver()

**Ruta:** `/viajes/{id}/votacion/{votacionId}`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_votacion_ver`

**Descripción:** Muestra la votación y permite votar.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $votacionId`: ID de la votación.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica participación.
- POST: Registra voto si válido.
- Obtiene conteo de votos.
- Renderiza votación.

**Respuesta:** Página de votación.

---

### cerrar()

**Ruta:** `/viajes/{id}/votacion/{votacionId}/cerrar`  
**Método HTTP:** POST  
**Nombre de ruta:** `viajes_votacion_cerrar`

**Descripción:** Cierra la votación y aplica la decisión del admin.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $votacionId`: ID de la votación.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- Aplica decisión (aprobar/rechazar) basada en votos y decisión admin.
- Actualiza propuesta y crea entidades si aprobado.

**Respuesta:** Redirección con flash.

---

### cerrarForm()

**Ruta:** `/viajes/{id}/votacion/{votacionId}/cerrar-form`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_votacion_cerrar_form`

**Descripción:** Muestra formulario para cerrar votación.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $votacionId`: ID de la votación.

**Lógica:**
- Verifica permisos.
- Obtiene conteo de votos.
- Renderiza formulario.

**Respuesta:** Página de cerrar votación.

---
