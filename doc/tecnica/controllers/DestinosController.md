# DestinosController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `DestinosController` gestiona los destinos de un viaje, permitiendo crear, editar, eliminar y ver detalles de destinos, incluyendo estadísticas de alojamientos y actividades.

**Namespace:** `App\Controller\Viajes`  
**Ruta base:** `/viajes/{id}/destinos`  
**Archivo:** `src/Controller/Viajes/DestinosController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir destinos.
- `ViajeRepository`, `ParticipanteRepository`, `DestinoRepository`, `AlojamientoRepository`, `ActividadRepository`: Repositorios.
- `LoggerInterface`: Para logging.
- `PermisosViajeService`: Para verificar permisos.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `ParticipanteRepository $participanteRepository`
- `DestinoRepository $destinoRepository`
- `AlojamientoRepository $alojamientoRepository`
- `ActividadRepository $actividadRepository`
- `LoggerInterface $logger`
- `PermisosViajeService $permisosViajeService`

---

### listado()

**Ruta:** `/viajes/{id}/destinos/listado`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_destinos_listado`

**Descripción:** Lista destinos del viaje con estadísticas de alojamientos y actividades.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica acceso.
- Obtiene destinos ordenados por orden y fecha.
- Calcula alojamientos y actividades por destino.
- Renderiza listado con permisos.

**Respuesta:** Página de listado.

---

### nuevo()

**Ruta:** `/viajes/{id}/destinos/nuevo`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_destinos_nuevo`

**Descripción:** Crea un nuevo destino.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- Maneja formulario `DestinoForm`.
- Persiste destino.

**Respuesta:** Formulario o redirección.

---

### editar()

**Ruta:** `/viajes/{id}/destinos/{destinoId}/editar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_destinos_editar`

**Descripción:** Edita un destino existente.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $destinoId`: ID del destino.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica existencia y permisos.
- Actualiza destino.

**Respuesta:** Formulario o redirección.

---

### eliminar()

**Ruta:** `/viajes/{id}/destinos/{destinoId}/eliminar`  
**Método HTTP:** POST  
**Nombre de ruta:** `viajes_destinos_eliminar`

**Descripción:** Elimina un destino.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $destinoId`: ID del destino.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica CSRF y permisos.
- Elimina destino.

**Respuesta:** Redirección con flash.

---

### detalle()

**Ruta:** `/viajes/{id}/destinos/{destinoId}`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_destinos_detalle`

**Descripción:** Muestra detalle de un destino.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $destinoId`: ID del destino.

**Lógica:**
- Verifica acceso.
- Renderiza detalle.

**Respuesta:** Página de detalle.

---

