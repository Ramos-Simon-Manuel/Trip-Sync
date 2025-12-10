# LoginController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `LoginController` es el controlador responsable de la autenticación y gestión de usuarios en la aplicación TripSync. Maneja el login, registro, edición de perfiles, cambio de contraseñas, configuración de privacidad y logout de los usuarios.

**Namespace:** `App\Controller\Auth`  
**Ruta base:** `/auth`  
**Archivo:** `src/Controller/Auth/LoginController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para interactuar con la base de datos.
- `TokenStorageInterface`: Para gestionar tokens de autenticación.
- `SubirImagenService`: Servicio para subir y gestionar imágenes de avatar.
- `LoggerInterface`: Para logging de operaciones.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor del controlador que inyecta las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`: Gestor de entidades de Doctrine.
- `TokenStorageInterface $tokenStorage`: Almacén de tokens de seguridad.
- `SubirImagenService $subirImagenService`: Servicio para subir imágenes.
- `LoggerInterface $logger`: Logger para registrar eventos.

---

### loginRegistro()

**Ruta:** `/auth/login_registro`  
**Método HTTP:** GET  
**Nombre de ruta:** `auth_login_registro`

**Descripción:** Muestra la vista de login y registro con ambos formularios.

**Lógica:**
- Crea instancias de `LoginForm` y `RegistroForm`.
- Renderiza la plantilla `auth/login_registro.html.twig` con los formularios.

**Respuesta:** Página HTML con los formularios de login y registro.

---

### login()

**Ruta:** `/auth/login`  
**Método HTTP:** POST  
**Nombre de ruta:** `auth_login`

**Descripción:** Procesa el formulario de login y autentica al usuario.

**Parámetros (desde formulario):**
- `username_correo`: Nombre de usuario o correo electrónico.
- `password`: Contraseña.

**Lógica:**
- Valida el formulario.
- Busca al usuario por correo o username.
- Verifica la contraseña usando `password_verify`.
- Si es válido, crea un token `PreAuthenticatedToken` y lo establece en el token storage.
- Redirige al dashboard principal.
- Si falla, muestra mensaje de error y redirige de vuelta al formulario.

**Respuesta:** Redirección a `dashboard_panel_principal` o de vuelta a `auth_login_registro` con flashes.

---

### registro()

**Ruta:** `/auth/registro`  
**Método HTTP:** POST  
**Nombre de ruta:** `auth_registro`

**Descripción:** Procesa el formulario de registro para nuevos usuarios.

**Parámetros (desde formulario):**
- `correo`: Correo electrónico.
- `username`: Nombre de usuario.
- `nombre`: Nombre completo.
- `password`: Contraseña.
- `confirm_password`: Confirmación de contraseña.

**Lógica:**
- Valida el formulario.
- Verifica que el correo y username no estén en uso.
- Compara contraseñas.
- Crea un nuevo `Usuario` con UUID, hashea la contraseña.
- Persiste en la base de datos.
- Autentica al usuario y redirige al dashboard.
- Maneja errores con flashes y redirecciones.

**Respuesta:** Redirección a `dashboard_panel_principal` o de vuelta a `auth_login_registro` con flashes.

---

### perfil()

**Ruta:** `/auth/perfil`  
**Método HTTP:** GET  
**Nombre de ruta:** `auth_perfil`

**Descripción:** Muestra el perfil del usuario autenticado.

**Lógica:**
- Renderiza la plantilla `auth/perfil.html.twig`.

**Respuesta:** Página HTML del perfil.

---

### editarPerfil()

**Ruta:** `/auth/perfil/editar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `auth_editar_perfil`

**Descripción:** Permite editar el perfil del usuario autenticado, incluyendo avatar.

**Parámetros (desde formulario):**
- Campos del `EditarPerfilForm` (username, nombre, etc.).
- `avatar_file`: Archivo de imagen para avatar.

**Lógica:**
- Obtiene el usuario actual.
- Crea y maneja el formulario `EditarPerfilForm`.
- Verifica unicidad del username.
- Si hay avatar nuevo, elimina el anterior y sube el nuevo usando `SubirImagenService`.
- Actualiza la entidad y flushea.
- Redirige al perfil con mensaje de éxito.

**Respuesta:** Página del formulario o redirección a `auth_perfil` con flashes.

---

### cambiarPassword()

**Ruta:** `/auth/perfil/cambiar-password`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `auth_cambiar_password`

**Descripción:** Permite cambiar la contraseña del usuario autenticado.

**Parámetros (desde formulario):**
- `password_actual`: Contraseña actual.
- `password_nueva`: Nueva contraseña.

**Lógica:**
- Crea y maneja el formulario `CambiarPasswordForm`.
- Verifica la contraseña actual.
- Hashea y actualiza la nueva contraseña.
- Flushea y redirige al perfil.

**Respuesta:** Página del formulario o redirección a `auth_perfil` con flashes.

---

### configuracionPrivacidad()

**Ruta:** `/auth/perfil/configuracion-privacidad`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `auth_configuracion_privacidad`

**Descripción:** Configura las opciones de privacidad del usuario.

**Parámetros (desde formulario):**
- Configuración de privacidad: perfil, imagenes, comentarios, gastos (pública/privada).

**Lógica:**
- Obtiene la configuración actual del usuario.
- Crea y maneja el formulario `ConfiguracionPrivacidadForm`.
- Actualiza la configuración en formato array.
- Flushea y redirige al perfil.

**Respuesta:** Página del formulario o redirección a `auth_perfil` con flashes.

---

### logout()

**Ruta:** `/auth/logout`  
**Método HTTP:** GET/POST (configurado en security.yaml)  
**Nombre de ruta:** `auth_logout`

**Descripción:** Cierra la sesión del usuario. Este método no se ejecuta realmente, ya que Symfony maneja el logout automáticamente.

**Lógica:** Retorna una respuesta vacía (Symfony lo intercepta).

**Respuesta:** Logout automático por Symfony.

---

