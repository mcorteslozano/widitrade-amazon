<?php

namespace App\Repository;

use App\Document\Product;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

/**
 * @method Product|null find($id)
 * @method Product|null findOneBy(array $criteria)
 * @method Product[]    findAll()
 * @method Product[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProductRepository extends DocumentRepository
{
    /**
     * Encontrar todos los productos ordenados por rango de ventas
     *
     * @return Product[]
     */
    public function findAllOrderedBySalesRank(): array
    {
        return $this->createQueryBuilder()
            ->sort('salesRank', 'ASC')
            ->getQuery()
            ->execute()
            ->toArray();
    }

    /**
     * Encontrar un producto por ASIN
     */
    public function findOneByAsin(string $asin): ?Product
    {
        return $this->findOneBy(['asin' => $asin]);
    }

    /**
     * Contar el total de productos
     */
    public function countAll(): int
    {
        return $this->createQueryBuilder()
            ->count()
            ->getQuery()
            ->execute();
    }

    /**
     * Eliminar todos los productos (útil para reimportar)
     */
    public function deleteAll(): void
    {
        $this->createQueryBuilder()
            ->remove()
            ->getQuery()
            ->execute();
    }
}
