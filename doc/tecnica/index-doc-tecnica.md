# Documentación Técnica - TripSync

## **Índice General**

Bienvenido a la documentación técnica completa del proyecto **TripSync**. Esta documentación está organizada por componentes del sistema y proporciona información detallada sobre la arquitectura, implementación y funcionamiento de la aplicación.

## **Tabla de Contenidos**

### *Arquitectura y Configuración*
- [Configuración de Symfony](ConfiguracionSymfony.md)

---

### *Controladores*
Documentación detallada de todos los controladores del sistema:

#### Gestión de Usuarios y Autenticación
- [AccountController](controllers/AccountController.md) - Gestión de cuentas de usuario
- [LoginController](controllers/LoginController.md) - Autenticación y login

#### Gestión de Viajes
- [ViajesController](controllers/ViajesController.md) - CRUD de viajes
- [DashboardController](controllers/DashboardController.md) - Panel principal del usuario
- [HomeController](controllers/HomeController.md) - Página de inicio

#### Componentes de Viajes
- [ActividadesController](controllers/ActividadesController.md) - Gestión de actividades
- [AlojamientosController](controllers/AlojamientosController.md) - Gestión de alojamientos
- [AlbumController](controllers/AlbumController.md) - Gestión del álbum de fotos
- [DestinosController](controllers/DestinosController.md) - Gestión de destinos
- [ComentariosController](controllers/ComentariosController.md) - Sistema de comentarios

#### Gestión Financiera
- [FinanzasController](controllers/FinanzasController.md) - Control financiero general
- [ColaboracionController](controllers/ColaboracionController.md) - Gestión de colaboraciones

#### Gestión de Participantes
- [ParticipantesController](controllers/ParticipantesController.md) - Gestión de participantes
- [InvitacionController](controllers/InvitacionController.md) - Sistema de invitaciones
- [AbandonoController](controllers/AbandonoController.md) - Gestión de abandonos

#### Sistema de Propuestas y Votaciones
- [PropuestasController](controllers/PropuestasController.md) - Gestión de propuestas
- [VotacionController](controllers/VotacionController.md) - Sistema de votaciones

#### Utilidades y Notificaciones
- [NotificacionesController](controllers/NotificacionesController.md) - Sistema de notificaciones
- [DocLegalController](controllers/DocLegalController.md) - Documentos legales
- [ExportController](controllers/ExportController.md) - Exportación de datos

---

### *Servicios*
Servicios del dominio de negocio:

- [PermisosViajeService](service/PermisosViajeService.md) - Gestión de permisos en viajes
- [PrivacidadViajeService](service/PrivacidadViajeService.md) - Control de privacidad
- [SubirImagenService](service/SubirImagenService.md) - Gestión de subida de imágenes

---

### *Eventos y Listeners*
Sistema de eventos del framework:

- [TimestampSubscriber](event/TimestampSubscriber.md) - Gestión automática de timestamps
- [ViajeEstadoListener](event/ViajeEstadoListener.md) - Listener de cambios de estado de viajes

---

### *Frontend - JavaScript*
Componentes JavaScript del frontend:

- [album-elementos](js/album-elementos.md) - Gestión de elementos del álbum
- [cambiar_password](js/cambiar_password.md) - Formulario de cambio de contraseña
- [docs-legal-modal](js/docs-legal-modal.md) - Modal de documentos legales
- [editar_perfil](js/editar_perfil.md) - Edición de perfil de usuario
- [gasto_tipo_pago](js/gasto_tipo_pago.md) - Selección de tipos de pago
- [modal](js/modal.md) - Componente modal genérico

---

### *Plantillas Twig*
- [Índice de Plantillas Twig](templates/indice_plantillas-twig.md) - Documentación completa de todas las plantillas

---

## *Arquitectura General*

TripSync está construido sobre **Symfony Framework** con la siguiente arquitectura:

- **Backend**: Symfony 7.2.x con PHP 8.2+
- **Base de datos**: PostgreSQL
- **Frontend**: Bootstrap 5 + JavaScript 
- **Asset Management**: Symfony Asset Mapper
- **Autenticación**: Sistema de seguridad de Symfony
- **Plantillas**: Twig

---

## Búsqueda Rápida

| Funcionalidad | Archivo Principal |
|---------------|-------------------|
| Autenticación | [LoginController](controllers/LoginController.md) |
| Gestión de viajes | [ViajesController](controllers/ViajesController.md) |
| Finanzas | [FinanzasController](controllers/FinanzasController.md) |
| Participantes | [ParticipantesController](controllers/ParticipantesController.md) |
| Propuestas | [PropuestasController](controllers/PropuestasController.md) |
| Imágenes | [SubirImagenService](service/SubirImagenService.md) |
| Notificaciones | [NotificacionesController](controllers/NotificacionesController.md) |

## Notas Importantes

- Esta documentación está sincronizada con el código actual del proyecto
- Los archivos .md siguen la estructura del proyecto Symfony
- Cada controlador documenta sus rutas, métodos y responsabilidades
- Los servicios incluyen información sobre dependencias y uso

---

**Proyecto**: TripSync - Trabajo de Fin de Ciclo (DAW)  
**Desarrollador**: Manuel Ramos Simón  
**Fecha**: Noviembre 2025
