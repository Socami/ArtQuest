<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * Projects in progress first, by deadline, then the completed ones, the most recent first.
     *
     * @return list<Project>
     */
    public function findForOwner(User $owner): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('c', 'd', 'm')
            ->addSelect('CASE WHEN p.completedAt IS NULL THEN 0 ELSE 1 END AS HIDDEN isCompleted')
            ->leftJoin('p.categories', 'c')
            ->leftJoin('c.deliverables', 'd')
            ->leftJoin('p.medal', 'm')
            ->andWhere('p.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('isCompleted', 'ASC')
            ->addOrderBy('p.deadline', 'ASC')
            ->addOrderBy('p.completedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
