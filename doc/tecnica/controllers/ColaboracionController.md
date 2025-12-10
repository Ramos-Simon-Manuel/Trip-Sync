# ColaboracionController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `ColaboracionController` gestiona la colaboración en viajes, incluyendo invitaciones a nuevos participantes y listado de participantes existentes.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/colaboracion`  
**Archivo:** `src/Controller/Colaboracion/ColaboracionController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir entidades.
- `ViajeRepository`, `InvitacionRepository`, `ParticipanteRepository`, `UsuarioRepository`: Repositorios.
- `PermisosViajeService`: Para verificar permisos.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `InvitacionRepository $invitacionRepository`
- `ParticipanteRepository $participanteRepository`
- `UsuarioRepository $usuarioRepository`
- `PermisosViajeService $permisosService`
- `LoggerInterface $logger`

---

### invitar()

**Ruta:** `/colaboracion/{id}/invitar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `colab_invitar`

**Descripción:** Invita a un usuario a unirse a un viaje.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica permisos de admin.
- Maneja formulario `InvitacionForm`.
- Crea invitación y notificación.
- Redirige a participantes.

**Respuesta:** Formulario o redirección.

---

### participantes()

**Ruta:** `/colaboracion/{id}/participantes`  
**Método HTTP:** GET  
**Nombre de ruta:** `colab_participantes`

**Descripción:** Lista los participantes de un viaje.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica permisos de participante.
- Obtiene participantes aceptados e invitaciones pendientes.
- Renderiza lista.

**Respuesta:** Página de participantes.

---

