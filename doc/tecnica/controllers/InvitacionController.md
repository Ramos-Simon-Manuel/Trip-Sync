# InvitacionController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `InvitacionController` gestiona las invitaciones a viajes, permitiendo responder (aceptar/rechazar) y listar invitaciones pendientes.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/invitacion/{token}`  
**Archivo:** `src/Controller/Colaboracion/InvitacionController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir cambios.
- `InvitacionRepository`: Repositorio de invitaciones.
- `ParticipanteRepository`: Repositorio de participantes.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `InvitacionRepository $invitacionRepository`
- `ParticipanteRepository $participanteRepository`
- `LoggerInterface $logger`

---

### responder()

**Ruta:** `/invitacion/{token}`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `invitacion_responder`

**Descripción:** Permite responder a una invitación (aceptar o rechazar).

**Parámetros:**
- `string $token`: Token de la invitación.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica invitación.
- Si no autenticado, redirige a login/registro.
- POST: Procesa aceptación o rechazo.
- Renderiza formulario de respuesta.

**Respuesta:** Página de respuesta o redirección.

---

### aceptarInvitacion() (privado)

**Descripción:** Procesa la aceptación de una invitación.

**Parámetros:**
- `Invitacion $invitacion`
- `Usuario $usuario`

**Lógica:**
- Verifica participación existente.
- Crea o reactiva participante.
- Marca invitación como aceptada.
- Crea notificaciones.

**Respuesta:** Redirección al dashboard.

---

### rechazarInvitacion() (privado)

**Descripción:** Procesa el rechazo de una invitación.

**Parámetros:**
- `Invitacion $invitacion`

**Lógica:**
- Marca invitación como rechazada.
- Crea notificación al invitador con detalles del rechazo.

**Respuesta:** Redirección al dashboard con mensaje de info.

