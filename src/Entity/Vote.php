<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\VoteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VoteRepository::class)]
#[ORM\Table(name: 'vote')]
#[ORM\UniqueConstraint(name: 'uniq_session_participant_cartoon', columns: ['party_session_id', 'participant_id', 'cartoon_id'])]
class Vote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'votes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private PartySession $partySession;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Participant $participant;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Cartoon $cartoon;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $tierValue;

    #[ORM\Column]
    private \DateTimeImmutable $votedAt;

    public function __construct(PartySession $partySession, Participant $participant, Cartoon $cartoon, int $tierValue)
    {
        $this->partySession = $partySession;
        $this->participant = $participant;
        $this->cartoon = $cartoon;
        $this->tierValue = $tierValue;
        $this->votedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPartySession(): PartySession
    {
        return $this->partySession;
    }

    public function getParticipant(): Participant
    {
        return $this->participant;
    }

    public function getCartoon(): Cartoon
    {
        return $this->cartoon;
    }

    public function getTierValue(): int
    {
        return $this->tierValue;
    }

    public function getVotedAt(): \DateTimeImmutable
    {
        return $this->votedAt;
    }
}
