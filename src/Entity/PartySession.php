<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PartySessionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PartySessionRepository::class)]
#[ORM\Table(name: 'party_session')]
class PartySession
{
    public const STATUS_WAITING = 'waiting';
    public const STATUS_PLAYING = 'playing';
    public const STATUS_FINISHED = 'finished';

    public const ROUND_VOTING = 'voting';
    public const ROUND_REVEALED = 'revealed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8, unique: true)]
    private string $code;

    #[ORM\Column(length: 64)]
    private string $hostToken;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_WAITING;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $currentCartoonIndex = 0;

    #[ORM\Column(length: 20)]
    private string $roundStatus = self::ROUND_VOTING;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $catalogSnapshotIds = null;

    /** @var Collection<int, Participant> */
    #[ORM\OneToMany(mappedBy: 'partySession', targetEntity: Participant::class, orphanRemoval: true)]
    #[ORM\OrderBy(['joinedAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $participants;

    /** @var Collection<int, Vote> */
    #[ORM\OneToMany(mappedBy: 'partySession', targetEntity: Vote::class, orphanRemoval: true)]
    private Collection $votes;

    public function __construct(string $code, string $hostToken)
    {
        $this->code = $code;
        $this->hostToken = $hostToken;
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->participants = new ArrayCollection();
        $this->votes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getHostToken(): string
    {
        return $this->hostToken;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        $this->touch();

        return $this;
    }

    public function getCurrentCartoonIndex(): int
    {
        return $this->currentCartoonIndex;
    }

    public function setCurrentCartoonIndex(int $currentCartoonIndex): self
    {
        $this->currentCartoonIndex = $currentCartoonIndex;
        $this->touch();

        return $this;
    }

    public function getRoundStatus(): string
    {
        return $this->roundStatus;
    }

    public function setRoundStatus(string $roundStatus): self
    {
        $this->roundStatus = $roundStatus;
        $this->touch();

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return list<int> */
    public function getCatalogSnapshotIds(): array
    {
        if ($this->catalogSnapshotIds === null || $this->catalogSnapshotIds === '') {
            return [];
        }

        try {
            $ids = json_decode($this->catalogSnapshotIds, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!is_array($ids)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
    }

    /** @param list<int> $ids */
    public function setCatalogSnapshotIds(array $ids): self
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        $this->catalogSnapshotIds = json_encode($ids, JSON_THROW_ON_ERROR);
        $this->touch();

        return $this;
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /** @return Collection<int, Participant> */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    /** @return Collection<int, Vote> */
    public function getVotes(): Collection
    {
        return $this->votes;
    }
}
