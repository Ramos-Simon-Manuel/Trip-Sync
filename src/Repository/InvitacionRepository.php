<?php

namespace App\Repository;

use App\Entity\Invitacion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Invitacion>
 */
class InvitacionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invitacion::class);
    }

    /**
     * Buscar invitaciones activas por email
     */
    public function findInvitacionesActivasPorEmail(string $email): array
    {
        return $this->createQueryBuilder('i')
            ->where('i.emailInvitado = :email')
            ->andWhere('i.estado = :estado')
            ->andWhere('i.expiraEn > :ahora OR i.expiraEn IS NULL')
            ->setParameter('email', $email)
            ->setParameter('estado', 'pendiente')
            ->setParameter('ahora', new \DateTimeImmutable())
            ->orderBy('i.creado_en', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Buscar invitaciones de un usuario
     */
    public function findInvitacionesPorUsuario(string $usuarioId): array
    {
        return $this->createQueryBuilder('i')
            ->where('i.usuarioInvitado = :usuarioId')
            ->andWhere('i.estado = :estado')
            ->setParameter('usuarioId', $usuarioId)
            ->setParameter('estado', 'pendiente')
            ->orderBy('i.creado_en', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Marcar invitaciones expiradas como expiradas
     */
    public function marcarInvitacionesExpiradas(): int
    {
        return $this->createQueryBuilder('i')
            ->update()
            ->set('i.estado', ':nuevoEstado')
            ->where('i.estado = :estadoActual')
            ->andWhere('i.expiraEn < :ahora')
            ->setParameter('nuevoEstado', 'expirada')
            ->setParameter('estadoActual', 'pendiente')
            ->setParameter('ahora', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
    }
}
