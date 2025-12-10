<?php

namespace App\Repository;

use App\Entity\Gasto;
use App\Entity\Usuario;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Gasto>
 */
class GastoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Gasto::class);
    }

    /**
     * Encuentra gastos de un viaje ordenados por fecha.
     *
     * @param string $viajeId
     * @return Gasto[]
     */
    public function findPorViaje(string $viajeId): array
    {
        return $this->createQueryBuilder('g')
            ->leftJoin('g.pagador', 'u')
            ->where('g.viaje = :viajeId')
            ->setParameter('viajeId', $viajeId)
            ->orderBy('g.fecha', 'DESC')
            ->addOrderBy('g.creado_en', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcula el total de gastos de un viaje.
     *
     * @param string $viajeId
     * @return float
     */
    public function calcularTotalGastos(string $viajeId): float
    {
        $result = $this->createQueryBuilder('g')
            ->select('SUM(g.importe) as total')
            ->where('g.viaje = :viajeId')
            ->setParameter('viajeId', $viajeId)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Encuentra gastos por categoría en un viaje.
     *
     * @param string $viajeId
     * @param string $categoria
     * @return Gasto[]
     */
    public function findPorCategoria(string $viajeId, string $categoria): array
    {
        return $this->createQueryBuilder('g')
            ->join('g.pagador', 'u')
            ->where('g.viaje = :viajeId')
            ->andWhere('g.categoria = :categoria')
            ->setParameter('viajeId', $viajeId)
            ->setParameter('categoria', $categoria)
            ->orderBy('g.fecha', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcula gastos por usuario en un viaje.
     *
     * @param string $viajeId
     * @return array
     */
    public function calcularGastosPorUsuario(string $viajeId): array
    {
        return $this->createQueryBuilder('g')
            ->select('u.id, u.nombre, u.username, SUM(g.importe) as total_pagado')
            ->join('g.pagador', 'u')
            ->where('g.viaje = :viajeId')
            ->andWhere('g.pagado_con_bote = :bote')
            ->andWhere('g.es_compartido = :compartido')
            ->setParameter('viajeId', $viajeId)
            ->setParameter('bote', false)
            ->setParameter('compartido', false)
            ->groupBy('u.id, u.nombre, u.username')
            ->orderBy('total_pagado', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Encuentra gastos compartidos de un viaje.
     *
     * @param string $viajeId
     * @return Gasto[]
     */
    public function findGastosCompartidos(string $viajeId): array
    {
        return $this->createQueryBuilder('g')
            ->where('g.viaje = :viajeId')
            ->andWhere('g.es_compartido = :compartido')
            ->setParameter('viajeId', $viajeId)
            ->setParameter('compartido', true)
            ->orderBy('g.fecha', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcula gastos por categoría en un viaje.
     *
     * @param string $viajeId
     * @return array
     */
    public function calcularGastosPorCategoria(string $viajeId): array
    {
        return $this->createQueryBuilder('g')
            ->select('g.categoria, SUM(g.importe) as total, COUNT(g.id) as cantidad')
            ->where('g.viaje = :viajeId')
            ->setParameter('viajeId', $viajeId)
            ->groupBy('g.categoria')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcula el total de gastos pagados por un usuario.
     *
     * @param Usuario $usuario
     * @return float
     */
    public function getTotalGastosPagadosPorUsuario(Usuario $usuario): float
    {
        $result = $this->createQueryBuilder('g')
            ->select('SUM(g.importe) as total')
            ->where('g.pagador = :usuario')
            ->setParameter('usuario', $usuario)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calcula el total de gastos pagados por un usuario en un viaje específico.
     *
     * @param string|object $viaje (Viaje entity o id)
     * @param Usuario $usuario
     * @return float
     */
    public function getTotalGastosPagadosPorUsuarioEnViaje($viaje, Usuario $usuario): float
    {
        $qb = $this->createQueryBuilder('g')
            ->select('SUM(g.importe) as total')
            ->where('g.viaje = :viaje')
            ->andWhere('g.pagador = :usuario')
            ->setParameter('viaje', $viaje)
            ->setParameter('usuario', $usuario)
            ->getQuery();

        $result = $qb->getSingleScalarResult();
        return (float) ($result ?? 0);
    }

    /**
     * Calcula el total de gastos pagados con bote común en un viaje.
     *
     * @param string|object $viaje
     * @return float
     */
    public function getTotalPagadoConBoteEnViaje($viaje): float
    {
        $result = $this->createQueryBuilder('g')
            ->select('SUM(g.importe) as total')
            ->where('g.viaje = :viaje')
            ->andWhere('g.pagado_con_bote = true')
            ->setParameter('viaje', $viaje)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Calcula el total de gastos marcados como compartidos en un viaje.
     *
     * @param string|object $viaje
     * @return float
     */
    public function getTotalGastosCompartidosEnViaje($viaje): float
    {
        $result = $this->createQueryBuilder('g')
            ->select('SUM(g.importe) as total')
            ->where('g.viaje = :viaje')
            ->andWhere('g.es_compartido = true')
            ->setParameter('viaje', $viaje)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function calcularGastosCompartidosPorUsuario(string $viajeId): array
    {
        return $this->createQueryBuilder('g')
            ->select('u.id, u.nombre, u.username, SUM(g.importe) as total_pagado')
            ->leftJoin('g.pagador', 'u')
            ->where('g.viaje = :viajeId')
            ->andWhere('g.es_compartido = :compartido')
            ->setParameter('viajeId', $viajeId)
            ->setParameter('compartido', true)
            ->groupBy('u.id, u.nombre, u.username')
            ->orderBy('total_pagado', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcula gastos pagados con bote por usuario en un viaje.
     *
     * @param string $viajeId
     * @return array
     */
    public function calcularGastosBotePorUsuario(string $viajeId): array
    {
        return $this->createQueryBuilder('g')
            ->select('u.id, u.nombre, u.username, SUM(g.importe) as total_pagado')
            ->join('g.pagador', 'u')
            ->where('g.viaje = :viajeId')
            ->andWhere('g.pagado_con_bote = :bote')
            ->setParameter('viajeId', $viajeId)
            ->setParameter('bote', true)
            ->groupBy('u.id, u.nombre, u.username')
            ->orderBy('total_pagado', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
