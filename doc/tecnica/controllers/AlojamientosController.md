# AlojamientosController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `AlojamientosController` gestiona los alojamientos de un viaje, permitiendo crear, editar, eliminar y ver detalles de alojamientos.

**Namespace:** `App\Controller\Viajes`  
**Ruta base:** `/viajes/{id}/alojamientos`  
**Archivo:** `src/Controller/Viajes/AlojamientosController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir alojamientos.
- `ViajeRepository`, `AlojamientoRepository`, `DestinoRepository`, `ParticipanteRepository`: Repositorios.
- `LoggerInterface`: Para logging.
- `PermisosViajeService`: Para verificar permisos.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `AlojamientoRepository $alojamientoRepository`
- `DestinoRepository $destinoRepository`
- `ParticipanteRepository $participanteRepository`
- `LoggerInterface $logger`
- `PermisosViajeService $permisosViajeService`

---

### listado()

**Ruta:** `/viajes/{id}/alojamientos/listado`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_alojamientos_listado`

**Descripción:** Lista alojamientos del viaje ordenados por check-in.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica acceso.
- Obtiene alojamientos ordenados.
- Renderiza listado con permisos.

**Respuesta:** Página de listado.

---

### nuevo()

**Ruta:** `/viajes/{id}/alojamientos/nuevo`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_alojamientos_nuevo`

**Descripción:** Crea un nuevo alojamiento.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- Maneja formulario `AlojamientoForm`.
- Persiste alojamiento.

**Respuesta:** Formulario o redirección.

---

### editar()

**Ruta:** `/viajes/{id}/alojamientos/{alojamientoId}/editar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_alojamientos_editar`

**Descripción:** Edita un alojamiento existente.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $alojamientoId`: ID del alojamiento.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica existencia y permisos.
- Actualiza alojamiento.

**Respuesta:** Formulario o redirección.

---

### eliminar()

**Ruta:** `/viajes/{id}/alojamientos/{alojamientoId}/eliminar`  
**Método HTTP:** POST  
**Nombre de ruta:** `viajes_alojamientos_eliminar`

**Descripción:** Elimina un alojamiento.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $alojamientoId`: ID del alojamiento.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica CSRF y permisos.
- Elimina alojamiento.

**Respuesta:** Redirección con flash.

---

### detalle()

**Ruta:** `/viajes/{id}/alojamientos/{alojamientoId}`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_alojamientos_detalle`

**Descripción:** Muestra detalle de un alojamiento.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $alojamientoId`: ID del alojamiento.

**Lógica:**
- Verifica acceso.
- Renderiza detalle.

**Respuesta:** Página de detalle.

---

