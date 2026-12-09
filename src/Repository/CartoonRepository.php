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

    /** @return list<Cartoon> */
    public function findActiveOrdered(): array
    {
        return $this->findBy(['isActive' => true], ['sortOrder' => 'ASC', 'id' => 'ASC']);
    }

    /** @param list<int> $ids
     * @return list<Cartoon>
     */
    public function findBySnapshotIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $cartoons = $this->findBy(['id' => $ids]);
        $byId = [];
        foreach ($cartoons as $cartoon) {
            if ($cartoon->getId() !== null) {
                $byId[$cartoon->getId()] = $cartoon;
            }
        }

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }

        return $ordered;
    }

    public function findOneBySlug(string $slug): ?Cartoon
    {
        return $this->findOneBy(['slug' => $slug]);
    }
}
