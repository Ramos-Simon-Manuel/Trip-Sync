# PrivacidadViajeService

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
El `PrivacidadViajeService` es un servicio que aplica filtros de privacidad a la información de participantes en viajes públicos, basándose en la configuración individual de cada usuario. Genera pseudónimos consistentes y oculta datos sensibles según las preferencias de privacidad.

## Dependencias
- `App\Entity\Viaje`: Entidad del viaje.
- `App\Entity\Usuario`: Entidad del usuario.
- `App\Entity\Participante`: Entidad del participante.

## Métodos

### aplicarFiltrosPrivacidad(Viaje $viaje, array $participantes)
```php
public function aplicarFiltrosPrivacidad(Viaje $viaje, array $participantes): array
```
- **Descripción**: Aplica filtros de privacidad a los participantes de un viaje público.
- **Parámetros**:
  - `$viaje`: Instancia de Viaje.
  - `$participantes`: Array de Participante.
- **Retorno**: Array con 'participantes' procesados, 'pseudonimos' y 'config'.
- **Lógica**:
  - Solo aplica si el viaje es público.
  - Genera pseudónimos consistentes.
  - Para cada participante, procesa nombre, avatar, bio según configuración.
  - Devuelve datos filtrados.

### generarPseudonimosConsistentes(array $participantes)
```php
public function generarPseudonimosConsistentes(array $participantes): array
```
- **Descripción**: Genera pseudónimos consistentes para usuarios con perfil privado.
- **Parámetros**:
  - `$participantes`: Array de Participante.
- **Retorno**: Array mapeando userId a "Participante X".
- **Lógica**:
  - Ordena participantes por ID para consistencia.
  - Asigna "Participante 1", "Participante 2", etc., solo a perfiles privados.

### obtenerNombreVisible(Usuario $usuario, array $pseudonimos)
```php
public function obtenerNombreVisible(Usuario $usuario, array $pseudonimos): string
```
- **Descripción**: Obtiene el nombre visible según privacidad.
- **Parámetros**:
  - `$usuario`: Instancia de Usuario.
  - `$pseudonimos`: Array de pseudónimos.
- **Retorno**: Nombre real o pseudónimo.
- **Lógica**: Si perfil privado, usa pseudónimo; sino, nombre o username.

### obtenerAvatarVisible(Usuario $usuario)
```php
public function obtenerAvatarVisible(Usuario $usuario): ?string
```
- **Descripción**: Obtiene la URL del avatar visible.
- **Parámetros**:
  - `$usuario`: Instancia de Usuario.
- **Retorno**: URL del avatar o null si privado.
- **Lógica**: Si perfil privado, null; sino, la URL del avatar.

### obtenerBioVisible(Usuario $usuario)
```php
public function obtenerBioVisible(Usuario $usuario): ?string
```
- **Descripción**: Obtiene la bio visible.
- **Parámetros**:
  - `$usuario`: Instancia de Usuario.
- **Retorno**: Bio o null si privado.
- **Lógica**: Similar al avatar, oculta si privado.

### esVisible(Usuario $usuario, string $tipo)
```php
public function esVisible(Usuario $usuario, string $tipo): bool
```
- **Descripción**: Verifica si un tipo de información es visible.
- **Parámetros**:
  - `$usuario`: Instancia de Usuario.
  - `$tipo`: 'perfil', 'imagenes', etc.
- **Retorno**: true si público, false si privado.
- **Lógica**: Compara configuración con 'publica'.

## Consideraciones Técnicas
- **Privacidad**: Protege datos personales en viajes públicos.
- **Consistencia**: Pseudónimos estables por viaje.
- **Configuración**: Basado en usuario.config_privacidad.
- **Uso**: En vistas públicas de viajes.