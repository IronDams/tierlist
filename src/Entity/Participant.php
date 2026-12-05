<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ParticipantRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParticipantRepository::class)]
#[ORM\Table(name: 'participant')]
#[ORM\UniqueConstraint(name: 'uniq_session_nickname', columns: ['party_session_id', 'nickname'])]
class Participant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'participants')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private PartySession $partySession;

    #[ORM\Column(length: 30)]
    private string $nickname;

    #[ORM\Column(length: 64)]
    private string $participantToken;

    #[ORM\Column]
    private \DateTimeImmutable $joinedAt;

    public function __construct(PartySession $partySession, string $nickname, string $participantToken)
    {
        $this->partySession = $partySession;
        $this->nickname = $nickname;
        $this->participantToken = $participantToken;
        $this->joinedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPartySession(): PartySession
    {
        return $this->partySession;
    }

    public function getNickname(): string
    {
        return $this->nickname;
    }

    public function getParticipantToken(): string
    {
        return $this->participantToken;
    }

    public function getJoinedAt(): \DateTimeImmutable
    {
        return $this->joinedAt;
    }
}
