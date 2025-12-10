# AccountController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `AccountController` gestiona la eliminación de cuentas de usuario conforme al Reglamento General de Protección de Datos (RGPD), específicamente el Artículo 17 sobre el derecho al olvido.

**Namespace:** `App\Controller\RGPD`  
**Ruta base:** `/rgpd/account`  
**Archivo:** `src/Controller/RGPD/AccountController.php`  
**Dependencias:**
- `LoggerInterface`: Para logging.
- `EntityManagerInterface`: Para persistir cambios.
- `UserPasswordHasherInterface`: Para verificar contraseñas.
- `ParticipanteRepository`: Para estadísticas de participación.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `LoggerInterface $logger`
- `EntityManagerInterface $em`
- `UserPasswordHasherInterface $passwordHasher`
- `ParticipanteRepository $participanteRepo`

---

### eliminar()

**Ruta:** `/rgpd/account/eliminar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `rgpd_eliminar_cuenta`

**Descripción:** Permite eliminar la cuenta del usuario conforme al RGPD Art. 17.

**Parámetros (desde POST):**
- `password`: Contraseña actual.
- `confirmar`: Confirmación 'SI'.

**Lógica:**
- GET: Muestra formulario con estadísticas (viajes, admin en).
- POST: Valida contraseña y confirmación.
- Anonimiza datos (nombre, email, username, bio, contraseña).
- Invalida sesión y redirige a home.
- Registra eliminación en logs.

**Respuesta:** Página de confirmación o redirección con flash.

---


