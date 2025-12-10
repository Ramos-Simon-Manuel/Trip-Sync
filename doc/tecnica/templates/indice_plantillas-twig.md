# 📄 Índice de Plantillas Twig

### Ir a: [Índice General](../index-doc-tecnica.md)

## Tabla de Contenidos
- [Plantillas Base](#plantillas-base)
- [Auth](#auth)
- [Dashboard](#dashboard)
- [Finanzas](#finanzas)
- [Flash](#flash)
- [Invitación](#invitacion)
- [Notificaciones](#notificaciones)
- [RGPD](#rgpd)
- [Secciones](#secciones)
- [Viajes](#viajes)
- [Estadísticas](#estadísticas)
- [Plantillas Legales HTML](#plantillas-legales-html)
- [Índice de Archivos](#índice-de-archivos)

## 📋 Descripciones de Plantillas

### Plantillas Base

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 📄 `base_app.html.twig` | Plantilla base para la aplicación Trip Sync, incluye estructura HTML, estilos y scripts comunes | N/A | `title`, `importmap`, `estilosGlobales`, `content`, `scripts` |
| 🏠 `home.html.twig` | Página principal de TripSync que presenta las características y enlaces principales | `HomeController::index()`<br>`/` | Explorar viajes públicos |

### Auth

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 🔐 `cambiar_password.html.twig` | Página para que el usuario pueda cambiar su contraseña | `SecurityController::cambiarPassword()`<br>`/auth/cambiar-password` | Cambiar contraseña |
| 🔒 `configuracion_privacidad.html.twig` | Página para que el usuario configure la visibilidad de su información en viajes públicos | `UsuarioController::configuracionPrivacidad()`<br>`/profile/privacidad` | Guardar configuración |
| 👤 `editar_perfil.html.twig` | Página para que el usuario pueda editar su perfil, incluyendo nombre, nombre de usuario, avatar y biografía | `UsuarioController::editarPerfil()`<br>`/profile/editar` | Guardar cambios, subir avatar |
| 🚪 `login_registro.html.twig` | Página de autenticación que incluye formularios para iniciar sesión y registrarse | `SecurityController::login()`<br>`/auth/login` | Iniciar sesión, Registrarse |
| 👤 `perfil.html.twig` | Página para que el usuario pueda ver su perfil, incluyendo información personal y configuración de privacidad | `UsuarioController::perfil()`<br>`/profile` | Editar perfil, Configurar privacidad |

### Dashboard

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 🔍 `explorar.html.twig` | Página para explorar viajes públicos compartidos por otros usuarios | `DashboardController::explorar()`<br>`/dashboard/explorar` | Ver viaje público |
| 📊 `panel_principal.html.twig` | Página principal del dashboard que muestra un resumen de la actividad del usuario, incluyendo estadísticas y viajes recientes | `DashboardController::panelPrincipal()`<br>`/dashboard` | Crear viaje, Ver viaje, Explorar |
| 🌍 `viaje_publico.html.twig` | Página para ver la versión pública de un viaje finalizado, mostrando información general, destinos, alojamientos, actividades y participantes | `DashboardController::viajePublico()`<br>`/dashboard/viajes/publico/{id}` | Contactar organizador |

### Finanzas

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 💰 `index.html.twig` | Página principal de la sección de finanzas de un viaje, mostrando un resumen financiero y accesos rápidos a las diferentes funcionalidades financieras | `FinanzasController::index()`<br>`/viajes/{id}/finanzas` | Ver presupuesto, Ver gastos, Ver bote, Ver liquidaciones |
| ⚖️ `liquidaciones.html.twig` | Página para gestionar las liquidaciones financieras de un viaje, mostrando un resumen del bote común y detalles de los balances entre participantes | `FinanzasController::liquidaciones()`<br>`/viajes/{id}/finanzas/liquidaciones` | Generar liquidaciones |
| 📈 `presupuesto.html.twig` | Página para consultar el presupuesto estimado de un viaje, mostrando un resumen de participantes, actividades y alojamientos, y el coste estimado por persona | `FinanzasController::presupuesto()`<br>`/viajes/{id}/finanzas/presupuesto` | N/A |

#### Bote

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 🏦 `bote.html.twig` | Página principal del bote común de un viaje, mostrando el total aportado, el bote disponible y un historial de aportaciones | `BoteController::index()`<br>`/viajes/{id}/finanzas/bote` | Aportar al bote, Editar aportación |
| ➕ `bote_aportar.html.twig` | Página para añadir una nueva aportación al bote común de un viaje, incluyendo selección de usuario, importe y concepto | `BoteController::aportar()`<br>`/viajes/{id}/finanzas/bote/aportar` | Aportar |
| ✏️ `bote_editar.html.twig` | Página para editar una aportación existente al bote común de un viaje, permitiendo modificar el usuario, importe y concepto | `BoteController::editar()`<br>`/viajes/{id}/finanzas/bote/editar/{id}` | Guardar cambios |

#### Gastos

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 📝 `gastos.html.twig` | Página principal para gestionar los gastos de un viaje, mostrando una lista de gastos y opciones para crear, editar o eliminar gastos | `GastosController::index()`<br>`/viajes/{id}/finanzas/cartera` | Crear gasto, Editar gasto, Eliminar gasto |
| ➕ `gasto_crear.html.twig` | Página para crear un nuevo gasto en un viaje, con campos para descripción, importe, categoría, fecha, pagador y notas | `GastosController::crear()`<br>`/viajes/{id}/finanzas/gastos/crear` | Crear gasto |
| ✏️ `gasto_editar.html.twig` | Página para editar un gasto existente en un viaje, con campos para descripción, importe, categoría, fecha, pagador y notas | `GastosController::editar()`<br>`/viajes/{id}/finanzas/gastos/editar/{id}` | Guardar cambios |

### Flash

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 💬 `mensajes.html.twig` | Plantilla para mostrar mensajes flash con diferentes tipos (error, warning, info, success) y autoocultarlos después de 8 segundos | N/A (incluido en base_app.html.twig) | Cerrar mensaje |

### Invitación

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 📨 `responder.html.twig` | Página para que un usuario responda a una invitación a un viaje, mostrando detalles del viaje y opciones para aceptar o rechazar la invitación | `InvitacionController::responder()`<br>`/invitacion/responder/{token}` | Aceptar invitación, Rechazar invitación |

### Notificaciones

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 🔔 `notificaciones.html.twig` | Página para mostrar las notificaciones del usuario, indicando el número de notificaciones no leídas y permitiendo marcar como leídas o eliminar notificaciones | `NotificacionesController::index()`<br>`/notificaciones` | Marcar como leída, Eliminar notificación |

### RGPD

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 🗑️ `eliminar_cuenta.html.twig` | Página para que un usuario elimine su cuenta, mostrando advertencias sobre la acción irreversible y detalles sobre qué sucederá con sus datos | `UsuarioController::eliminarCuenta()`<br>`/profile/eliminar-cuenta` | Eliminar cuenta |

### Secciones

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 🦶 `footer.html.twig` | Pie de página con enlaces a documentos legales y repositorio del proyecto | N/A (incluido en base_app.html.twig) | Ver documentos legales, Ver repositorio |
| 🧭 `navbar.html.twig` | Barra de navegación principal con enlaces a secciones clave y menú de usuario | N/A (incluido en base_app.html.twig) | Ir a dashboard, Ver perfil, Cerrar sesión |
| 🧭 `_navigation.html.twig` | Componente de navegación para las secciones de un viaje, incluyendo breadcrumb jerárquico y pestañas contextuales | N/A (incluido en templates de viaje) | Ir a Finanzas, Ir a Viaje, Resumen, Destinos, Alojamientos, Actividades, Participantes, Finanzas, Presupuesto, Gastos, Bote, Liquidaciones |

### Viajes

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 📸 `album.html.twig` | Vista para mostrar el album de fotos | `AlbumController::listado()`<br>`/viajes/{id}/album` | Subir imagen, Eliminar imagen |
| ➕ `crear.html.twig` | Vista para mostrar el formulario de creación de un viaje | `ViajesController::crear()`<br>`/viajes/crear` | Crear viaje |
| ✏️ `editar.html.twig` | Vista para mostrar el formulario para editar un viaje | `ViajesController::editar()`<br>`/viajes/{id}/editar` | Guardar cambios |
| 📋 `listado.html.twig` | Vista para mostrar el listado de los viajes | `ViajesController::listado()`<br>`/viajes` | Ver viaje, Crear viaje |
| 📄 `resumen.html.twig` | Vista para mostrar los detalles de un viaje y los CTAs para ver destinos cada apartado de un viaje | `ViajesController::resumen()`<br>`/viajes/{id}` | Ver destinos, Ver actividades, Ver alojamientos, Ver participantes |

#### Actividades

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| ➕ `crear.html.twig` | Vista para mostrar el formulario de creación de una actividad | `ActividadesController::crear()`<br>`/viajes/{id}/actividades/crear` | Crear actividad |
| 📄 `detalle.html.twig` | Vista para mostrar los detalles de una actividad | `ActividadesController::detalle()`<br>`/viajes/{id}/actividades/{id}` | Editar actividad |
| ✏️ `editar.html.twig` | Vista para mostrar el formulario para editar una actividad | `ActividadesController::editar()`<br>`/viajes/{id}/actividades/{id}/editar` | Guardar cambios |
| 📋 `listado.html.twig` | Vista para mostrar el listado de las actividades de un viaje | `ActividadesController::listado()`<br>`/viajes/{id}/actividades` | Crear actividad, Ver detalle |

#### Alojamientos

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| ➕ `crear.html.twig` | Vista para mostrar el formulario de creación de un alojamiento | `AlojamientosController::crear()`<br>`/viajes/{id}/alojamientos/crear` | Crear alojamiento |
| 📄 `detalle.html.twig` | Vista para mostrar los detalles de un alojamiento | `AlojamientosController::detalle()`<br>`/viajes/{id}/alojamientos/{id}` | Editar alojamiento |
| ✏️ `editar.html.twig` | Vista para mostrar el formulario para editar un alojamiento | `AlojamientosController::editar()`<br>`/viajes/{id}/alojamientos/{id}/editar` | Guardar cambios |
| 📋 `listado.html.twig` | Vista para mostrar el listado de alojamientos de un viaje | `AlojamientosController::listado()`<br>`/viajes/{id}/alojamientos` | Crear alojamiento, Ver detalle |

#### Destinos

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| ➕ `crear.html.twig` | Vista para mostrar el formulario de creación de un destino | `DestinosController::crear()`<br>`/viajes/{id}/destinos/crear` | Crear destino |
| 📄 `detalle.html.twig` | Vista para mostrar los detalles de un destino | `DestinosController::detalle()`<br>`/viajes/{id}/destinos/{id}` | Editar destino |
| ✏️ `editar.html.twig` | Vista para mostrar el formulario para editar un destino | `DestinosController::editar()`<br>`/viajes/{id}/destinos/{id}/editar` | Guardar cambios |
| 📋 `listado.html.twig` | Vista para mostrar el listado de los destinos de un viaje | `DestinosController::listado()`<br>`/viajes/{id}/destinos` | Crear destino, Ver detalle |

#### Participantes

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 👑 `cambiar_rol.html.twig` | Vista para mostrar el formulario para cambiar el rol de un participante | `ParticipantesController::cambiarRol()`<br>`/viajes/{id}/participantes/{userId}/cambiar-rol` | Cambiar rol |
| 🚪 `confirm_abandonar.html.twig` | Vista para mostrar el formulario para confirmar el abandono de un viaje | `ParticipantesController::confirmAbandonar()`<br>`/viajes/{id}/participantes/abandonar` | Confirmar abandono |
| 👢 `expulsar.html.twig` | Vista para mostrar el formulario para expulsar a un participante de un viaje | `ParticipantesController::expulsar()`<br>`/viajes/{id}/participantes/{userId}/expulsar` | Expulsar participante |
| 📨 `invitar.html.twig` | Vista para mostrar el formulario para invitar a un usuario a un viaje | `ParticipantesController::invitar()`<br>`/viajes/{id}/participantes/invitar` | Enviar invitación |
| 👥 `listado.html.twig` | Vista para mostrar el listado de los participantes de un viaje | `ParticipantesController::listado()`<br>`/viajes/{id}/participantes` | Invitar usuario, Cambiar rol, Expulsar |

#### Propuestas

| Archivo | Descripción | Controlador/Ruta | CTAs/Funcionalidades |
|---------|-------------|------------------|---------------------|
| 🗳️ `cerrar_votacion.html.twig` | Vista para mostrar el formulario para cerrar la votación de una propuesta | `PropuestasController::cerrarVotacion()`<br>`/viajes/{id}/propuestas/{id}/cerrar-votacion` | Cerrar votación |
| 📄 `detalle.html.twig` | Vista para mostrar los detalles de una propuesta | `PropuestasController::detalle()`<br>`/viajes/{id}/propuestas/{id}` | Votar, Revisar |
| 📋 `listado.html.twig` | Vista para mostrar el listado de las propuestas de un viaje | `PropuestasController::listado()`<br>`/viajes/{id}/propuestas` | Crear propuesta, Ver detalle |
| ➕ `nueva.html.twig` | Vista para mostrar el formulario para crear una nueva propuesta | `PropuestasController::nueva()`<br>`/viajes/{id}/propuestas/nueva` | Crear propuesta |
| 🎯 `proponer_actividad.html.twig` | Vista para mostrar el formulario para proponer una actividad | `PropuestasController::proponerActividad()`<br>`/viajes/{id}/propuestas/proponer/actividad` | Proponer actividad |
| 🏨 `proponer_alojamiento.html.twig` | Vista para mostrar el formulario para proponer un alojamiento | `PropuestasController::proponerAlojamiento()`<br>`/viajes/{id}/propuestas/proponer/alojamiento` | Proponer alojamiento |
| 📍 `proponer_destino.html.twig` | Vista para mostrar el formulario para proponer un destino | `PropuestasController::proponerDestino()`<br>`/viajes/{id}/propuestas/proponer/destino` | Proponer destino |
| 🔍 `revisar.html.twig` | Vista para mostrar el formulario para revisar una propuesta | `PropuestasController::revisar()`<br>`/viajes/{id}/propuestas/{id}/revisar` | Aprobar/Rechazar |
| 🗳️ `votar.html.twig` | Vista para mostrar el formulario para votar una propuesta | `PropuestasController::votar()`<br>`/viajes/{id}/propuestas/{id}/votar` | Votar a favor/en contra |

## Estadísticas

- **Total de templates**: 62 (58 Twig + 4 HTML legales)
- **Templates por directorio**:
  - Viajes: 27 (incluyendo subdirectorios)
  - Auth: 5
  - Dashboard: 3
  - Finanzas: 8 (incluyendo subdirectorios)
  - Secciones: 3
  - Legales HTML: 4
  - Otros: 12

## Plantillas Legales HTML

| Archivo | Descripción | Ruta | Funcionalidad |
|---------|-------------|------|---------------|
| 📖 `conocenos.html` | Página informativa sobre el proyecto TripSync, equipo desarrollador y tecnologías utilizadas | `public/legal/html/conocenos.html` | Información corporativa y académica |
| 🍪 `politica-cookies-trip_sync.html` | Política de cookies detallada con información sobre uso, gestión y consentimiento | `public/legal/html/politica-cookies-trip_sync.html` | Cumplimiento normativo RGPD |
| 🔒 `politica-privacidad-trip_sync.html` | Política de privacidad completa con tratamiento de datos y derechos de usuarios | `public/legal/html/politica-privacidad-trip_sync.html` | Protección de datos personales |
| 📋 `terminos-condiciones-trip_sync.html` | Términos y condiciones de uso de la aplicación TripSync | `public/legal/html/terminos-condiciones-trip_sync.html` | Marco legal y responsabilidades |

##  Índice de Archivos

```plaintext
templates\:.
│   base_app.html.twig  ----------------------- 📄 Plantilla base la cual se extiende al resto
│   home.html.twig  --------------------------- 🏠 Vista principal de entrada a la app
│
├───auth\
│       cambiar_password.html.twig  ----------- 🔐 Vista para mostrar el formulario para cambiar la contraseña.
│       configuracion_privacidad.html.twig  --- 🔒 Vista para mostrar el formulario para configurar la privacidad.
│       editar_perfil.html.twig  -------------- 👤 Vista para mostrar el formulario para editar el perfil.
│       login_registro.html.twig  ------------- 🚪 Vista para mostrar el formulario de login y registro.
│       perfil.html.twig  --------------------- 👤 Vista para mostrar el perfil del usuario.
│
├───dashboard\
│       explorar.html.twig  ------------------- 🔍 Vista para mostrar el listado de los viajes publicos.
│       panel_principal.html.twig  ------------ 📊 Vista principal del usuario logeado.
│       viaje_publico.html.twig  -------------- 🌍 Vista para mostrar los detalles de un viaje publilco.
│
├───finanzas\
│   │   index.html.twig ----------------------- 💰 Vista para mostrar el resumen de las finazas y los CTAs para ver: presupuesto, gastos, bote, liquidaciones.
│   │   liquidaciones.html.twig --------------- ⚖️ Vista para mostrar los detalles de las liquidaciones de gastos y bote.
│   │   presupuesto.html.twig ----------------- 📈 Vista para mostrar los detalles del presupuesto inicial.
│   │
│   ├───bote\
│   │       bote.html.twig -------------------- 🏦 Vista para mostrar los detalles del bote.
│   │       bote_aportar.html.twig ------------ ➕ Vista para mostrar el formulario para añadir un elemento al bote.
│   │       bote_editar.html.twig ------------- ✏️ Vista para mostrar el formulario para editar un elemento de bote.
│   │
│   └───gastos\
│           gastos.html.twig ------------------ 📝 Vista para mostrar los detalles de los gastos.
│           gasto_crear.html.twig ------------- ➕ Vista para mostrar el formulario para aladir un elemento a gastos.
│           gasto_editar.html.twig ------------ ✏️ Vista para mostrar el formulario para editar un elemento de gastos.
│
├───flash\
│       mensajes.html.twig -------------------- 💬 Seccion para mostrar los mensajes flash.
│
├───invitacion\
│       responder.html.twig ------------------- 📨 Vista para mostrar el formulario para responder a una invitación.
│
├───notificaciones\
│       notificaciones.html.twig -------------- 🔔 Vista para mostrar las notificaciones del usuario.
│
├───rgpd\
│       eliminar_cuenta.html.twig ------------- 🗑️ Vista para mostrar la vista de eliminar cuenta.
│
├───secciones\
│       _footer.html.twig --------------------- 🦶 Pie de página común a todas las vistas.
│       _navbar.html.twig --------------------- 🧭 Barra de navegación común a todas las vistas.
│       _navigation.html.twig ----------------- 🧭 Menú de navegación común a todas las vistas.
│
└───viajes\
    │   album.html.twig ----------------------- 📸 Vista para mostrar el album de fotos.
    │   crear.html.twig ----------------------- ➕ Vista para mostrar el formulario de creacion de un viaje.
    │   editar.html.twig ---------------------- ✏️ Vista para mostrar el formulario para editar un viaje.
    │   listado.html.twig --------------------- 📋 Vista para mostrar el listado de los viajes.
    │   resumen.html.twig --------------------- 📄 Vista para mostrar los detalles de un viaje y los CTAs para ver destinos cada apartado de un viaje.
    │
    ├───actividades\
    │       crear.html.twig ------------------- ➕ Vista para mostrar el formulario de creación de una actividad.
    │       detalle.html.twig ----------------- 📄 Vista para mostrar los detalles de una actividad.
    │       editar.html.twig ------------------ ✏️ Vista para mostrar el formulario para editar una actividad.
    │       listado.html.twig ----------------- 📋 Vista para mostrar el listado de las actividades de un viaje.
    │
    ├───alojamientos\
    │       crear.html.twig ------------------- ➕ Vista para mostrar el formulario de creación de un alojamiento.
    │       detalle.html.twig ----------------- 📄 Vista para mostrar los detalles de un alojamiento.
    │       editar.html.twig ------------------ ✏️ Vista para mostrar el formulario para editar un alojamiento.
    │       listado.html.twig ----------------- 📋 Vista para mostrar el listado de alojamientos de un viaje.
    │
    ├───destinos\
    │       crear.html.twig ------------------- ➕ Vista para mostrar el formulario de creación de un destino.
    │       detalle.html.twig ----------------- 📄 Vista para mostrar los detalles de un destino.
    │       editar.html.twig ------------------ ✏️ Vista para mostrar el formulario para editar un destino.
    │       listado.html.twig ----------------- 📋 Vista para mostrar el listado de los destinos de un viaje.
    │
    ├───participantes\
    │       cambiar_rol.html.twig ------------- 👑 Vista para mostrar el formulario para cambiar el rol de un participante.
    │       confirm_abandonar.html.twig ------- 🚪 Vista para mostrar el formulario para confirmar el abandono de un viaje.
    │       expulsar.html.twig ---------------- 👢 Vista para mostrar el formulario para expulsar a un participante de un viaje.
    │       invitar.html.twig ----------------- 📨 Vista para mostrar el formulario para invitar a un usuario a un viaje.
    │       listado.html.twig ----------------- 👥 Vista para mostrar el listado de los participantes de un viaje.
    │
    └───propuestas\
            cerrar_votacion.html.twig --------- 🗳️ Vista para mostrar el formulario para cerrar la votación de una propuesta.
            detalle.html.twig ----------------- 📄 Vista para mostrar los detalles de una propuesta.
            listado.html.twig ----------------- 📋 Vista para mostrar el listado de las propuestas de un viaje.
            nueva.html.twig ------------------- ➕ Vista para mostrar el formulario para crear una nueva propuesta.
            proponer_actividad.html.twig ------ 🎯 Vista para mostrar el formulario para proponer una actividad.
            proponer_alojamiento.html.twig ---- 🏨 Vista para mostrar el formulario para proponer un alojamiento.
            proponer_destino.html.twig -------- 📍 Vista para mostrar el formulario para proponer un destino.
            revisar.html.twig ----------------- 🔍 Vista para mostrar el formulario para revisar una propuesta.
            votar.html.twig ------------------- 🗳️ Vista para mostrar el formulario para votar una propuesta.
```
## 📄 Plantillas Legales HTML

public\legal\html\:
    conocenos.html -------------------------- 📖 Página informativa sobre TripSync
    politica-cookies-trip_sync.html -------- 🍪 Política de cookies y consentimiento
    politica-privacidad-trip_sync.html ----- 🔒 Política de privacidad y datos personales
    terminos-condiciones-trip_sync.html ---- 📋 Términos y condiciones de uso
```