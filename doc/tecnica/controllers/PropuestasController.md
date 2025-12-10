# PropuestasController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `PropuestasController` gestiona las propuestas de cambios en viajes, permitiendo proponer destinos, actividades y alojamientos, y aprobar/rechazar propuestas.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/viajes/{id}/propuestas`  
**Archivo:** `src/Controller/Colaboracion/PropuestasController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir entidades.
- `ViajeRepository`, `NotificacionRepository`, `GastoRepository`, `ImagenRepository`, `PropuestaRepository`: Repositorios.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $em`
- `ViajeRepository $viajeRepository`
- `NotificacionRepository $notificacionRepository`
- `GastoRepository $gastoRepository`
- `ImagenRepository $imagenRepository`
- `PropuestaRepository $propuestaRepository`
- `LoggerInterface $logger`

---

### listado()

**Ruta:** `/viajes/{id}/propuestas`  
**Método HTTP:** GET  
**Nombre de ruta:** `viaje_propuestas_listado`

**Descripción:** Lista las propuestas de un viaje.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica participación.
- Obtiene propuestas y votaciones abiertas.
- Calcula resultados de votación.
- Renderiza listado.

**Respuesta:** Página de propuestas.

---

### aprobar()

**Ruta:** `/viajes/{id}/propuestas/{propuestaId}/aprobar`  
**Método HTTP:** POST  
**Nombre de ruta:** `viaje_propuesta_aprobar`

**Descripción:** Aprueba una propuesta y aplica los cambios.

**Parámetros:**
- `string $propuestaId`: ID de la propuesta.

**Lógica:**
- Verifica permisos de admin.
- Aplica cambios según tipo (destino, actividad, alojamiento).
- Crea notificaciones.

**Respuesta:** Redirección con flash.

---

### rechazar()

**Ruta:** `/viajes/{id}/propuestas/{propuestaId}/rechazar`  
**Método HTTP:** POST  
**Nombre de ruta:** `viaje_propuesta_rechazar`

**Descripción:** Rechaza una propuesta.

**Parámetros:**
- `string $propuestaId`: ID de la propuesta.

**Lógica:**
- Marca como rechazada.
- Notifica al creador.

**Respuesta:** Redirección.

---

### iniciarVotacion()

**Ruta:** `/viajes/{id}/propuestas/{propuestaId}/iniciar-votacion`  
**Método HTTP:** POST  
**Nombre de ruta:** `viaje_propuesta_iniciar_votacion`

**Descripción:** Inicia una votación para una propuesta.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $propuestaId`: ID de la propuesta.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Crea votación y notifica participantes.

**Respuesta:** Redirección.

---

### proponerDestino()

**Ruta:** `/viajes/{id}/propuestas/destino/nuevo`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_propuesta_destino`

**Descripción:** Propone un nuevo destino.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Maneja formulario `DestinoForm`.
- Crea propuesta.

**Respuesta:** Formulario o redirección.

---

### proponerActividad()

**Ruta:** `/viajes/{id}/propuestas/actividad/nueva`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_propuesta_actividad`

**Descripción:** Propone una nueva actividad.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Maneja formulario `ActividadForm`.
- Crea propuesta.

**Respuesta:** Formulario o redirección.

---

### proponerAlojamiento()

**Ruta:** `/viajes/{id}/propuestas/alojamiento/nuevo`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_propuesta_alojamiento`

**Descripción:** Propone un nuevo alojamiento.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Maneja formulario `AlojamientoForm`.
- Crea propuesta.

**Respuesta:** Formulario o redirección.

---

