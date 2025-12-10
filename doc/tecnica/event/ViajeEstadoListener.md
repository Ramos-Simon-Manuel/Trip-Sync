# ViajeEstadoListener

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
El `ViajeEstadoListener` es un listener de Doctrine que actualiza automáticamente el estado de las entidades `Viaje` basándose en las fechas de inicio y fin en relación con la fecha actual. Se ejecuta en los eventos `postLoad` y `preUpdate` para mantener el estado sincronizado con el tiempo real.

## Dependencias
- `App\Entity\Viaje`: Entidad que representa un viaje, con métodos para fechas y estado.
- `Doctrine\Persistence\Event\LifecycleEventArgs`: Argumentos del evento para `postLoad`.
- `Doctrine\ORM\Event\PreUpdateEventArgs`: Argumentos del evento para `preUpdate`.

## Métodos

### postLoad(LifecycleEventArgs $event)
```php
public function postLoad(LifecycleEventArgs $event): void
```
- **Descripción**: Se ejecuta después de cargar una entidad desde la base de datos. Actualiza el estado del viaje si es una instancia de `Viaje`.
- **Parámetros**:
  - `$event`: Argumentos del evento, que contienen la entidad cargada.
- **Lógica**:
  - Obtiene la entidad del evento.
  - Verifica si es una instancia de `Viaje`; si no, sale.
  - Llama a `actualizarEstado` para recalcular y establecer el estado basado en las fechas.

### preUpdate(PreUpdateEventArgs $event)
```php
public function preUpdate(PreUpdateEventArgs $event): void
```
- **Descripción**: Se ejecuta antes de actualizar una entidad en la base de datos. Actualiza el estado del viaje si es una instancia de `Viaje`.
- **Parámetros**:
  - `$event`: Argumentos del evento, que contienen la entidad a actualizar.
- **Lógica**:
  - Obtiene la entidad del evento.
  - Verifica si es una instancia de `Viaje`; si no, sale.
  - Llama a `actualizarEstado` para recalcular y establecer el estado basado en las fechas.

### actualizarEstado(Viaje $viaje) [Privado]
```php
private function actualizarEstado(Viaje $viaje): void
```
- **Descripción**: Método privado que calcula y establece el estado del viaje según las fechas actuales.
- **Parámetros**:
  - `$viaje`: Instancia de `Viaje` a actualizar.
- **Lógica**:
  - Obtiene la fecha y hora actual como `DateTimeImmutable`.
  - Recupera `fechaInicio` y `fechaFin` del viaje.
  - Si alguna fecha falta, mantiene el estado actual.
  - Determina el nuevo estado:
    - Si ahora < fechaInicio: 'planificando'
    - Si fechaInicio <= ahora <= fechaFin: 'en_curso'
    - Si ahora > fechaFin: 'finalizado'
  - Si el estado actual difiere del nuevo, lo actualiza.
- **Estados Posibles**:
  - `planificando`: Antes del inicio.
  - `en_curso`: Durante el período del viaje.
  - `finalizado`: Después del fin.

## Consideraciones Técnicas
- **Uso**: Asegura que el estado del viaje refleje la realidad temporal, útil para lógica de negocio como permisos o visualización.
- **Eventos**: `postLoad` para entidades cargadas, `preUpdate` para entidades modificadas, garantizando consistencia.
- **Validación**: No actualiza si faltan fechas, evitando estados inválidos.
- **Rendimiento**: Operaciones simples, ejecutadas por evento, sin impacto significativo.