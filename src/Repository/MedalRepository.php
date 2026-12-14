<?php

namespace App\Repository;

use App\Entity\Medal;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Medal>
 */
class MedalRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Medal::class);
    }

    /**
     * The medal with the highest minimum score that the score reaches.
     */
    public function findOneForScore(int $score): ?Medal
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.minScore <= :score')
            ->setParameter('score', $score)
            ->orderBy('m.minScore', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
