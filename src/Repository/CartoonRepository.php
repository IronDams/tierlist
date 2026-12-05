<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Cartoon;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cartoon>
 */
class CartoonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cartoon::class);
    }

    /** @return list<Cartoon> */
    public function findAllOrdered(): array
    {
        return $this->findBy([], ['sortOrder' => 'ASC', 'id' => 'ASC']);
    }

    public function findOneBySlug(string $slug): ?Cartoon
    {
        return $this->findOneBy(['slug' => $slug]);
    }
}
