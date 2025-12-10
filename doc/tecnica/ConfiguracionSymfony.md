# Configuración de Symfony

### Ir a: [Índice General](index-doc-tecnica.md)

Este documento explica los archivos de configuración principales de Symfony utilizados en el proyecto TripSync: `services.yaml`, `security.yaml` y `framework.yaml`. Cada sección detalla el propósito del archivo, sus componentes principales y cómo contribuyen al funcionamiento de la aplicación.

## services.yaml

**Ubicación:** `config/services.yaml`  
**Propósito:** Define y configura los servicios de la aplicación Symfony. Los servicios son objetos que realizan tareas específicas y pueden ser inyectados en controladores, otros servicios, etc.

### Secciones principales:

#### parameters
- Define parámetros globales que pueden ser reutilizados en la configuración.
- Ejemplo: `uploads_directory: '%kernel.project_dir%/public/uploads'` - Define el directorio base para subir archivos.

#### services
- Configura los servicios de la aplicación.
- `_defaults`: Configuración por defecto para todos los servicios (autowire, autoconfigure).
- `App\`: Registra automáticamente todas las clases en `src/` como servicios, excluyendo ciertas carpetas.
- Servicios específicos:
  - `App\Service\SubirImagenService`: Configura el servicio de subida de imágenes con el parámetro de directorio.
  - `App\EventListener\ViajeEstadoListener`: Registra un listener de Doctrine para eventos de carga y actualización de viajes.
  - `App\EventSubscriber\TimestampSubscriber`: Registra un subscriber para manejar timestamps automáticamente en entidades.

## security.yaml

**Ubicación:** `config/packages/security.yaml`  
**Propósito:** Configura el sistema de seguridad de Symfony, incluyendo autenticación, autorización, firewalls y control de acceso.

### Secciones principales:

#### password_hashers
- Define cómo se hashean las contraseñas.
- `Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'` - Usa el hasher automático de Symfony.

#### providers
- Define proveedores de usuarios (cómo cargar usuarios desde la base de datos).
- `app_user_provider`: Usa la entidad `Usuario` y la propiedad `username` para autenticar.

#### firewalls
- Define "muros de fuego" que protegen diferentes partes de la aplicación.
- `dev`: Desactiva seguridad para rutas de desarrollo (_profiler, _wdt, css, images, js).
- `main`: Firewall principal con lazy loading, proveedor de usuarios y configuración de logout.

#### role_hierarchy
- Define jerarquía de roles.
- `ROLE_ADMIN: ROLE_USER` - Los admins heredan permisos de usuarios normales.

#### access_control
- Controla el acceso a rutas específicas.
- Define rutas públicas (sin autenticación) y protegidas (requieren roles específicos).
- Orden importante: Las reglas más específicas primero.

#### when@test
- Configuración específica para entorno de pruebas.
- Reduce el costo de hash de contraseñas para acelerar las pruebas.

## framework.yaml

**Ubicación:** `config/packages/framework.yaml`  
**Propósito:** Configura aspectos generales del framework Symfony, como sesiones, ESI, fragments, etc.

### Secciones principales:

#### framework
- `secret`: Clave secreta para firmar tokens, etc. (viene de variable de entorno).
- `session`: Configura el manejo de sesiones.
  - `cookie_lifetime`: Duración de la cookie de sesión (4 horas).
  - `gc_maxlifetime`: Tiempo antes de que el garbage collector elimine sesiones inactivas (4 horas).
  - `cookie_secure`: Usa HTTPS si disponible.
  - `cookie_samesite`: Configuración de seguridad para cookies (lax).

#### when@test
- Configuración específica para pruebas.
- Usa almacenamiento de sesión mock para pruebas.

### Notas importantes:
- Estos archivos siguen la convención de configuración de Symfony.
- Las configuraciones pueden ser sobrescritas por archivos específicos de entorno (ej. `services_prod.yaml`).
- La configuración de seguridad es crítica para la protección de la aplicación.
- Los servicios permiten una arquitectura modular y testable.</content>
<parameter name="filePath">d:\DAW\proyecto-daw-final\trip_sync-dev\doc\tecnica\ConfiguracionSymfony.md