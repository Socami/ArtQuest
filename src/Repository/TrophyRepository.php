<?php

namespace App\Repository;

use App\Entity\Trophy;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Trophy>
 */
class TrophyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Trophy::class);
    }

    /**
     * All the trophies, from legendary to common, with the number of copies that the users own.
     *
     * @return list<array{0: Trophy, ownedCount: int}>
     */
    public function findAllWithOwnedCount(): array
    {
        return $this->createQueryBuilder('t')
            ->addSelect('COUNT(ut.id) AS ownedCount')
            ->addSelect("CASE WHEN t.rarity = 'legendary' THEN 0 WHEN t.rarity = 'epic' THEN 1 WHEN t.rarity = 'rare' THEN 2 ELSE 3 END AS HIDDEN rarityOrder")
            ->leftJoin('t.userTrophies', 'ut')
            ->groupBy('t.id')
            ->orderBy('rarityOrder', 'ASC')
            ->addOrderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
