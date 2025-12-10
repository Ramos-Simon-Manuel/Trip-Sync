# TimestampSubscriber

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción
El `TimestampSubscriber` es un subscriber de Doctrine que gestiona automáticamente los timestamps de creación y actualización para las entidades que implementan los métodos `setCreadoEn` y `setActualizadoEn`. Se ejecuta en los eventos `prePersist` y `preUpdate` para asegurar que las fechas se establezcan correctamente sin intervención manual del desarrollador.

## Dependencias
- `Doctrine\Common\EventSubscriber`: Interfaz que implementa para suscribirse a eventos de Doctrine.
- `Doctrine\ORM\Events`: Constantes para los nombres de eventos.
- `Doctrine\Persistence\Event\LifecycleEventArgs`: Argumentos del evento para `prePersist`.
- `Doctrine\ORM\Event\PreUpdateEventArgs`: Argumentos del evento para `preUpdate`.
- `Doctrine\ORM\EntityManagerInterface`: Para acceder al UnitOfWork y recomputar cambios.
- `Psr\Log\LoggerInterface`: Para logging opcional de las operaciones.

## Constructor
```php
public function __construct(private ?LoggerInterface $logger = null)
```
- **Parámetros**:
  - `$logger`: Instancia opcional de `LoggerInterface` para logging. Si se proporciona, se registra la inicialización del subscriber.

## Métodos

### getSubscribedEvents()
```php
public function getSubscribedEvents(): array
```
- **Descripción**: Devuelve la lista de eventos a los que se suscribe el subscriber.
- **Retorno**: Array con `Events::prePersist` y `Events::preUpdate`.
- **Lógica**: Registra los eventos para interceptar operaciones de persistencia y actualización.

### prePersist(LifecycleEventArgs $args)
```php
public function prePersist(LifecycleEventArgs $args): void
```
- **Descripción**: Se ejecuta antes de persistir una nueva entidad. Establece los timestamps de creación y actualización si no están definidos.
- **Parámetros**:
  - `$args`: Argumentos del evento, que contienen la entidad.
- **Lógica**:
  - Obtiene la entidad del evento.
  - Crea un `DateTimeImmutable` para el momento actual.
  - Si la entidad tiene `setCreadoEn` y `getCreadoEn`, y el valor actual es nulo o vacío, lo establece.
  - Similar para `setActualizadoEn`.
  - Registra en el log si el logger está disponible, incluyendo la clase de la entidad y los timestamps.
- **Notas**: No requiere recomputar el changeset ya que la entidad no está managed aún.

### preUpdate(PreUpdateEventArgs $args)
```php
public function preUpdate(PreUpdateEventArgs $args): void
```
- **Descripción**: Se ejecuta antes de actualizar una entidad existente. Actualiza el timestamp de actualización.
- **Parámetros**:
  - `$args`: Argumentos del evento, que contienen la entidad y el EntityManager.
- **Lógica**:
  - Obtiene la entidad del evento.
  - Si la entidad no tiene `setActualizadoEn`, sale.
  - Establece `actualizadoEn` con un nuevo `DateTimeImmutable`.
  - Obtiene el EntityManager y el UnitOfWork para recomputar el changeset de la entidad, forzando a Doctrine a persistir el cambio.
  - Registra en el log si disponible, con la clase de la entidad y el nuevo timestamp.
- **Notas**: Es crucial recomputar el changeset para que Doctrine detecte el cambio en el timestamp.

## Consideraciones Técnicas
- **Uso**: Automatiza la gestión de timestamps, reduciendo errores humanos y asegurando consistencia.
- **Logging**: Opcional, pero recomendado para debugging en entornos de desarrollo.
- **Compatibilidad**: Funciona con cualquier entidad que implemente los setters/getters apropiados. No afecta entidades que no los tengan.
- **Rendimiento**: Operaciones ligeras, pero el recompute en `preUpdate` puede tener un impacto mínimo en actualizaciones masivas.