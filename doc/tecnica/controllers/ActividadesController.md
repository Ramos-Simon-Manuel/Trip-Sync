# ActividadesController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `ActividadesController` gestiona las actividades de un viaje, permitiendo crear, editar, eliminar y ver detalles de actividades.

**Namespace:** `App\Controller\Viajes`  
**Ruta base:** `/viajes/{id}/actividades`  
**Archivo:** `src/Controller/Viajes/ActividadesController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir actividades.
- `ViajeRepository`, `ActividadRepository`, `DestinoRepository`, `ParticipanteRepository`: Repositorios.
- `LoggerInterface`: Para logging.
- `PermisosViajeService`: Para verificar permisos.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `ActividadRepository $actividadRepository`
- `DestinoRepository $destinoRepository`
- `ParticipanteRepository $participanteRepository`
- `LoggerInterface $logger`
- `PermisosViajeService $permisosViajeService`

---

### listado()

**Ruta:** `/viajes/{id}/actividades/listado`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_actividades_listado`

**Descripción:** Lista actividades del viaje con filtro por fase.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Para filtro por fase.

**Lógica:**
- Verifica acceso.
- Filtra actividades por fase si especificado.
- Renderiza listado con permisos de admin.

**Respuesta:** Página de listado de actividades.

---

### nueva()

**Ruta:** `/viajes/{id}/actividades/nueva`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_actividades_nueva`

**Descripción:** Crea una nueva actividad para el viaje.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- Crea y maneja formulario `ActividadForm`.
- Persiste actividad y redirige.

**Respuesta:** Formulario o redirección.

---

### editar()

**Ruta:** `/viajes/{id}/actividades/{actividadId}/editar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_actividades_editar`

**Descripción:** Edita una actividad existente.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $actividadId`: ID de la actividad.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica existencia y permisos.
- Maneja formulario y actualiza.

**Respuesta:** Formulario o redirección.

---

### eliminar()

**Ruta:** `/viajes/{id}/actividades/{actividadId}/eliminar`  
**Método HTTP:** POST  
**Nombre de ruta:** `viajes_actividades_eliminar`

**Descripción:** Elimina una actividad.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $actividadId`: ID de la actividad.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica CSRF y permisos.
- Elimina actividad.

**Respuesta:** Redirección con flash.

---

### detalle()

**Ruta:** `/viajes/{id}/actividades/{actividadId}`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_actividades_detalle`

**Descripción:** Muestra detalle de una actividad.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $actividadId`: ID de la actividad.

**Lógica:**
- Verifica acceso.
- Renderiza detalle con permisos.

**Respuesta:** Página de detalle.

---
