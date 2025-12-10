# PermisosViajeService

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
El `PermisosViajeService` es un servicio que verifica permisos de acceso y administración para viajes. Determina si un usuario puede acceder a un viaje, si tiene permisos específicos o si es administrador.

## Dependencias
- `App\Entity\Viaje`: Entidad del viaje.
- `App\Repository\ParticipanteRepository`: Repositorio para participantes.
- `Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface`: Para obtener el usuario actual.

## Constructor
```php
public function __construct(
    private ParticipanteRepository $participanteRepository,
    private TokenStorageInterface $tokenStorage
)
```
- **Parámetros**:
  - `$participanteRepository`: Repositorio de participantes.
  - `$tokenStorage`: Almacén de tokens para usuario actual.

## Métodos

### verificarAcceso(Viaje $viaje)
```php
public function verificarAcceso(Viaje $viaje): array
```
- **Descripción**: Verifica si el usuario actual tiene acceso al viaje.
- **Parámetros**:
  - `$viaje`: Instancia de Viaje.
- **Retorno**: Array con 'success' y opcionalmente 'error'.
- **Lógica**:
  - Obtiene usuario actual.
  - Si es el creador, acceso concedido.
  - Sino, busca participación aceptada.
  - Devuelve éxito o error.

### verificarPermisos(Viaje $viaje, string $nivelRequerido)
```php
public function verificarPermisos(Viaje $viaje, string $nivelRequerido): array
```
- **Descripción**: Verifica si el usuario tiene el nivel de permiso requerido.
- **Parámetros**:
  - `$viaje`: Instancia de Viaje.
  - `$nivelRequerido`: 'admin' u otro.
- **Retorno**: Array con 'success' y opcionalmente 'error'.
- **Lógica**:
  - Similar a verificarAcceso, pero adicionalmente verifica si es admin si requerido.

### esAdmin(Viaje $viaje)
```php
public function esAdmin(Viaje $viaje): array
```
- **Descripción**: Verifica si el usuario es administrador del viaje.
- **Parámetros**:
  - `$viaje`: Instancia de Viaje.
- **Retorno**: Array con 'success', 'isAdmin' y opcionalmente 'error'.
- **Lógica**:
  - Si creador, isAdmin true.
  - Sino, verifica si participación es admin.

### getUsuario() [Privado]
```php
private function getUsuario(): array
```
- **Descripción**: Obtiene el usuario actual del token.
- **Retorno**: Array con 'success', 'user' o 'error'.
- **Lógica**:
  - Obtiene token y usuario.
  - Verifica autenticación y tipo.

## Consideraciones Técnicas
- **Seguridad**: Verifica acceso antes de operaciones sensibles.
- **Roles**: Diferencia entre creador, admin y participante.
- **Estados**: Solo participaciones 'aceptado' cuentan.
- **Uso**: En controladores para autorizar acciones.