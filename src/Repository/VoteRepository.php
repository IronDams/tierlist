<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Cartoon;
use App\Entity\Participant;
use App\Entity\PartySession;
use App\Entity\Vote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Vote>
 */
class VoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vote::class);
    }

    public function findOneBySessionParticipantCartoon(
        PartySession $session,
        Participant $participant,
        Cartoon $cartoon,
    ): ?Vote {
        return $this->findOneBy([
            'partySession' => $session,
            'participant' => $participant,
            'cartoon' => $cartoon,
        ]);
    }

    /** @return list<Vote> */
    public function findBySessionAndCartoon(PartySession $session, Cartoon $cartoon): array
    {
        return $this->findBy([
            'partySession' => $session,
            'cartoon' => $cartoon,
        ]);
    }
}
