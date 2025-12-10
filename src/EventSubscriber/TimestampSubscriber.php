<?php

namespace App\EventSubscriber;

use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/** 
 * Subscriber para gestionar automáticamente los timestamps de creación y actualización.
 */
class TimestampSubscriber implements EventSubscriber {
    public function __construct(private ?LoggerInterface $logger = null) {
        // Log para verificar que el subscriber se está construyendo
        if ($this->logger) {
            $this->logger->info('TimestampSubscriber: Constructor llamado - Subscriber inicializado');
        }
    }
    
    public function getSubscribedEvents(): array {
        return [Events::prePersist, Events::preUpdate];
    }

    public function prePersist(LifecycleEventArgs $args): void {
        $entity = $args->getObject();
        $now = new \DateTimeImmutable();

        // Preferir setters si existen
        if (method_exists($entity, 'setCreadoEn')) {
            try {
                $current = method_exists($entity, 'getCreadoEn') ? $entity->getCreadoEn() : null;
            } catch (\Throwable $e) {
                $current = null;
            }
            if (empty($current)) {
                $entity->setCreadoEn($now);
            }
        }

        if (method_exists($entity, 'setActualizadoEn')) {
            try {
                $current2 = method_exists($entity, 'getActualizadoEn') ? $entity->getActualizadoEn() : null;
            } catch (\Throwable $e) {
                $current2 = null;
            }
            if (empty($current2)) {
                $entity->setActualizadoEn($now);
            }
        }

        // En prePersist no necesitamos recomputar el changeset porque la entidad aún no está managed

        if ($this->logger) {
            $this->logger->info('TimestampSubscriber::prePersist set timestamps', [
                'entity' => get_class($entity),
                'creado_en' => method_exists($entity, 'getCreadoEn') ? $entity->getCreadoEn() : null,
                'actualizado_en' => method_exists($entity, 'getActualizadoEn') ? $entity->getActualizadoEn() : null,
            ]);
        }
    }

    public function preUpdate(PreUpdateEventArgs $args): void {
        $entity = $args->getObject();

        if (!method_exists($entity, 'setActualizadoEn')) {
            return;
        }

        $entity->setActualizadoEn(new \DateTimeImmutable());

        // Forzar a Doctrine a recalcular los cambios para que persista el timestamp
        $em = $args->getObjectManager();
        if ($em instanceof EntityManagerInterface) {
            $uow = $em->getUnitOfWork();
            $meta = $em->getClassMetadata(get_class($entity));
            $uow->recomputeSingleEntityChangeSet($meta, $entity);
        }

        if ($this->logger) {
            $this->logger->info('TimestampSubscriber::preUpdate updated timestamp', [
                'entity' => get_class($entity),
                'actualizado_en' => method_exists($entity, 'getActualizadoEn') ? $entity->getActualizadoEn() : null,
            ]);
        }
    }
}
