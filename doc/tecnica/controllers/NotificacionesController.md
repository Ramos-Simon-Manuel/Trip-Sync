# NotificacionesController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `NotificacionesController` gestiona las notificaciones del usuario, permitiendo listar, marcar como leídas y eliminar.

**Namespace:** `App\Controller\Colaboracion`  
**Ruta base:** `/notificaciones`  
**Archivo:** `src/Controller/Colaboracion/NotificacionesController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistir cambios.
- `NotificacionRepository`: Repositorio de notificaciones.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `NotificacionRepository $notificacionRepo`
- `LoggerInterface $logger`

---

### listado()

**Ruta:** `/notificaciones`  
**Método HTTP:** GET  
**Nombre de ruta:** `usuario_notificaciones`

**Descripción:** Lista las notificaciones del usuario autenticado.

**Lógica:**
- Obtiene notificaciones ordenadas por fecha.
- Cuenta no leídas.
- Renderiza lista.

**Respuesta:** Página de notificaciones.

---

### marcarLeida()

**Ruta:** `/notificaciones/{id}/leer`  
**Método HTTP:** GET  
**Nombre de ruta:** `usuario_notificacion_leer`

**Descripción:** Marca una notificación como leída.

**Parámetros:**
- `string $id`: ID de la notificación.

**Lógica:**
- Verifica propiedad.
- Marca como leída si no lo está.
- Redirige a listado.

**Respuesta:** Redirección.

---

### eliminar()

**Ruta:** `/notificaciones/{id}/eliminar`  
**Método HTTP:** POST  
**Nombre de ruta:** `usuario_notificacion_eliminar`

**Descripción:** Elimina una notificación.

**Parámetros:**
- `string $id`: ID de la notificación.

**Lógica:**
- Verifica propiedad.
- Elimina la notificación.
- Redirige a listado.

**Respuesta:** Redirección con flash.

---

