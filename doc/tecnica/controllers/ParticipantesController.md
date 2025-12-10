# ParticipantesController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `ParticipantesController` gestiona los participantes de un viaje, incluyendo listado, invitaciones, cambios de rol y expulsiones.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/viajes/{id}/participantes`  
**Archivo:** `src/Controller/Colaboracion/ParticipantesController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir cambios.
- `ViajeRepository`, `ParticipanteRepository`, `UsuarioRepository`, `InvitacionRepository`: Repositorios.
- `PermisosViajeService`: Para verificar permisos.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `ParticipanteRepository $participanteRepository`
- `UsuarioRepository $usuarioRepository`
- `InvitacionRepository $invitacionRepository`
- `PermisosViajeService $permisosViajeService`
- `LoggerInterface $logger`

---

### listado()

**Ruta:** `/viajes/{id}/participantes/listado`  
**Método HTTP:** GET  
**Nombre de ruta:** `colaboracion_participantes_listado`

**Descripción:** Lista los participantes del viaje.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica acceso.
- Obtiene participantes aceptados e invitaciones pendientes.
- Determina si el usuario actual es admin.
- Renderiza listado con datos de participantes, invitaciones y permisos.

**Respuesta:** Página de participantes con variable 'esAdmin'.

---

### invitar()

**Ruta:** `/viajes/{id}/participantes/invitar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `colaboracion_participantes_invitar`

**Descripción:** Invita a un nuevo participante al viaje.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- Maneja formulario de invitación.
- Verifica si el email corresponde a un usuario existente.
- Verifica que no haya invitación pendiente para ese email.
- Establece expiración (30 días), genera enlace único.
- Crea notificación interna si usuario existe.
- Persiste invitación.

**Respuesta:** Formulario o redirección al listado con éxito.

---

### cambiarRol()

**Ruta:** `/viajes/{id}/participantes/{participanteId}/cambiar-rol`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `colaboracion_participantes_cambiar_rol`

**Descripción:** Cambia el rol de un participante (admin/no admin), asegurando que solo haya un admin por viaje.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $participanteId`: ID del participante.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- GET: Renderiza formulario de confirmación.
- POST: Verifica CSRF, cambia rol.
- Si se nombra admin: Demueve automáticamente al admin actual (si existe), actualiza viaje->setAdminActual.
- Si se revoca admin: Deja viaje sin admin si era el único.
- Crea notificación al participante afectado.

**Respuesta:** Redirección con flash de éxito.

---

### expulsar()

**Ruta:** `/viajes/{id}/participantes/{participanteId}/expulsar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `colaboracion_participantes_expulsar`

**Descripción:** Expulsa a un participante del viaje.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $participanteId`: ID del participante.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- GET: Renderiza formulario de confirmación.
- POST: Verifica CSRF, obtiene motivo, cambia estado a 'abandonado'.
- Crea notificación al expulsado con motivo.

**Respuesta:** Redirección al listado con éxito.

---

### cancelarInvitacion()

**Ruta:** `/viajes/{id}/participantes/invitaciones/{invitacionId}/cancelar`  
**Método HTTP:** POST  
**Nombre de ruta:** `colaboracion_participantes_cancelar_invitacion`

**Descripción:** Cancela una invitación pendiente.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $invitacionId`: ID de la invitación.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Elimina invitación y notificación.

**Respuesta:** Redirección.

---

### abandonar()

**Ruta:** `/viajes/{id}/participantes/abandonar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `colaboracion_participantes_abandonar`

**Descripción:** Permite a un participante abandonar el viaje, con restricciones si es el único admin.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica viaje y participación del usuario.
- Cuenta participantes aceptados y admins.
- Si es admin único y hay más participantes: Impide abandono hasta nombrar otro admin.
- GET: Si único participante, muestra confirmación de borrado del viaje.
- POST: Si único, borra viaje y dependencias; sino, marca participación como 'abandonado' y crea notificaciones.

**Respuesta:** Página de confirmación o redirección al resumen/dashboard.

---

