<?php

namespace App\Repository;

use App\Entity\Actividad;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Actividad>
 */
class ActividadRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Actividad::class);
    }

    //    /**
    //     * @return Actividad[] Returns an array of Actividad objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('a.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Actividad
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * Encuentra las próximas actividades de un viaje (futuras, ordenadas por fecha)
     */
    public function findProximasActividadesPorViaje($viaje, $limite = 5): array
    {
        $ahora = new \DateTime();

        return $this->createQueryBuilder('a')
            ->join('a.destino', 'd')
            ->where('d.viaje = :viaje')
            ->andWhere('a.inicio_en >= :ahora')
            ->setParameter('viaje', $viaje)
            ->setParameter('ahora', $ahora)
            ->orderBy('a.inicio_en', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }
}
