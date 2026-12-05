<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PartySession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PartySession>
 */
class PartySessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PartySession::class);
    }

    public function findOneByCode(string $code): ?PartySession
    {
        return $this->findOneBy(['code' => strtoupper(trim($code))]);
    }
}
