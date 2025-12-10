# ViajesController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `ViajesController` es el controlador principal para gestionar viajes, incluyendo creación, edición, eliminación y vistas de resumen y listado.

**Namespace:** `App\Controller\Viajes`  
**Ruta base:** `/viajes`  
**Archivo:** `src/Controller/Viajes/ViajesController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir viajes.
- `UsuarioRepository`, `ViajeRepository`, `DestinoRepository`, `AlojamientoRepository`, `ActividadRepository`, `ParticipanteRepository`, `PropuestaRepository`, `GastoRepository`, `ImagenRepository`: Repositorios.
- `LoggerInterface`: Para logging.
- `PermisosViajeService`: Para verificar permisos.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `UsuarioRepository $usuarioRepository`
- `ViajeRepository $viajeRepository`
- `DestinoRepository $destinoRepository`
- `AlojamientoRepository $alojamientoRepository`
- `ActividadRepository $actividadRepository`
- `ParticipanteRepository $participanteRepository`
- `PropuestaRepository $propuestaRepository`
- `LoggerInterface $logger`
- `PermisosViajeService $permisosViajeService`
- `GastoRepository $gastoRepository`
- `ImagenRepository $imagenRepository`

---

### listado()

**Ruta:** `/viajes/listado`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_listado`

**Descripción:** Lista los viajes del usuario autenticado.

**Lógica:**
- Obtiene usuario autenticado.
- Recupera viajes donde participa.
- Renderiza listado.

**Respuesta:** Página de listado de viajes.

---

### resumen()

**Ruta:** `/viajes/{id}/resumen`  
**Método HTTP:** GET  
**Nombre de ruta:** `viajes_resumen`

**Descripción:** Muestra resumen completo de un viaje.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica permisos.
- Obtiene participantes, destinos, actividades, alojamientos, próximas actividades.
- Recopila contadores de propuestas e imágenes.
- Renderiza resumen con permisos.

**Respuesta:** Página de resumen del viaje.

---

### crear()

**Ruta:** `/viajes/crear`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_crear`

**Descripción:** Crea un nuevo viaje.

**Parámetros:**
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Maneja formulario `ViajeForm`.
- Crea viaje con UUID, asigna creador, crea participante admin.
- Redirige a resumen.

**Respuesta:** Formulario o redirección.

---

### editar()

**Ruta:** `/viajes/{id}/editar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `viajes_editar`

**Descripción:** Edita un viaje existente, incluyendo publicación.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- Verifica condiciones para publicar (estado finalizado, fecha fin pasada).
- Maneja formulario `EditarViajeForm`.
- Actualiza viaje y publica si corresponde.

**Respuesta:** Formulario o redirección.

---

### borrar()

**Ruta:** `/viajes/{id}/borrar`  
**Método HTTP:** POST  
**Nombre de ruta:** `viajes_borrar`

**Descripción:** Borra un viaje (requiere consenso mediante propuesta).

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Solo creador o admin puede iniciar.
- Crea propuesta de eliminación.
- Redirige a propuestas.

**Respuesta:** Redirección a propuestas.

---

*Documentación técnica actualizada*  
*Fecha: 22 de noviembre de 2025*
