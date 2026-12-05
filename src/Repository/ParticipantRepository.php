<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Participant;
use App\Entity\PartySession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Participant>
 */
class ParticipantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Participant::class);
    }

    public function findOneBySessionAndToken(PartySession $session, string $token): ?Participant
    {
        return $this->findOneBy([
            'partySession' => $session,
            'participantToken' => $token,
        ]);
    }

    public function findOneBySessionAndNickname(PartySession $session, string $nickname): ?Participant
    {
        return $this->findOneBy([
            'partySession' => $session,
            'nickname' => $nickname,
        ]);
    }
}
