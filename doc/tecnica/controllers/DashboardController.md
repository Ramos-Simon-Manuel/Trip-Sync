# DashboardController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `DashboardController` es el controlador principal del dashboard de TripSync. Maneja la vista principal del usuario autenticado, la exploración de viajes públicos y la visualización de detalles de viajes públicos, aplicando filtros de privacidad.

**Namespace:** `App\Controller\Dashboard`  
**Ruta base:** `/dashboard`  
**Archivo:** `src/Controller/Dashboard/DashboardController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para interactuar con la base de datos.
- `ViajeRepository`: Repositorio de viajes.
- `ParticipanteRepository`: Repositorio de participantes.
- `GastoRepository`: Repositorio de gastos.
- `NotificacionRepository`: Repositorio de notificaciones.
- `UsuarioRepository`: Repositorio de usuarios.
- `PrivacidadViajeService`: Servicio para aplicar filtros de privacidad.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta todas las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `ParticipanteRepository $participanteRepository`
- `GastoRepository $gastoRepository`
- `NotificacionRepository $notificacionRepository`
- `UsuarioRepository $usuarioRepository`
- `PrivacidadViajeService $privacidadViajeService`
- `LoggerInterface $logger`

---

### principal()

**Ruta:** `/dashboard/panel_principal`  
**Método HTTP:** GET  
**Nombre de ruta:** `dashboard_panel_principal`  
**Requisitos:** ROLE_USER

**Descripción:** Muestra el panel principal del dashboard con estadísticas, viajes recientes y notificaciones.

**Lógica:**
- Obtiene el usuario autenticado.
- Calcula estadísticas del usuario (viajes, participaciones, gastos).
- Obtiene viajes recientes y notificaciones no leídas.
- Renderiza `dashboard/panel_principal.html.twig`.

**Respuesta:** Página del dashboard principal.

---

### explorar()

**Ruta:** `/dashboard/explorar`  
**Método HTTP:** GET  
**Nombre de ruta:** `dashboard_explorar`

**Descripción:** Muestra la página de exploración de viajes públicos finalizados, aplicando filtros de privacidad.

**Lógica:**
- Obtiene viajes públicos finalizados.
- Para cada viaje, obtiene participantes y aplica filtros de privacidad.
- Renderiza `dashboard/explorar.html.twig` con viajes procesados.

**Respuesta:** Página de exploración de viajes públicos.

---

### verViajePublico()

**Ruta:** `/dashboard/viajes/publico/{id}`  
**Método HTTP:** GET  
**Nombre de ruta:** `dashboard_viaje_publico`

**Descripción:** Muestra los detalles de un viaje público específico.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Busca el viaje por ID.
- Verifica que sea público y finalizado.
- Obtiene participantes y aplica filtros de privacidad.
- Renderiza `dashboard/viaje_publico.html.twig`.

**Respuesta:** Página de detalle del viaje público o redirección con error.

---

### obtenerEstadisticasUsuario() (privado)

**Descripción:** Calcula estadísticas clave para un usuario dado.

**Parámetros:**
- `Usuario $usuario`: El usuario para calcular estadísticas.

**Retorna:** Array con total_viajes, viajes_completados, participaciones, gastos_total.

**Lógica:**
- Cuenta viajes donde participa el usuario.
- Cuenta viajes completados.
- Cuenta participaciones aceptadas.
- Suma total de gastos pagados.

---
