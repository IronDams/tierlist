<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CartoonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CartoonRepository::class)]
#[ORM\Table(name: 'cartoon')]
class Cartoon
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64, unique: true)]
    private string $slug;

    #[ORM\Column(length: 150)]
    private string $titleFr;

    #[ORM\Column(length: 150)]
    private string $titleRu;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $releaseYear;

    #[ORM\Column(length: 255)]
    private string $imagePath;

    #[ORM\Column(length: 500)]
    private string $genericUrl;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $sortOrder;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $imageSourceUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageLicense = null;

    #[ORM\Column(length: 16, nullable: true)]
    private ?string $youtubeVideoId = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $youtubeVideoStatus = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    public function __construct(
        string $slug,
        string $titleFr,
        string $titleRu,
        int $releaseYear,
        string $imagePath,
        string $genericUrl,
        int $sortOrder,
    ) {
        $this->slug = $slug;
        $this->titleFr = $titleFr;
        $this->titleRu = $titleRu;
        $this->releaseYear = $releaseYear;
        $this->imagePath = $imagePath;
        $this->genericUrl = $genericUrl;
        $this->sortOrder = $sortOrder;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getTitleFr(): string
    {
        return $this->titleFr;
    }

    public function setTitleFr(string $titleFr): self
    {
        $this->titleFr = $titleFr;

        return $this;
    }

    public function getTitleRu(): string
    {
        return $this->titleRu;
    }

    public function setTitleRu(string $titleRu): self
    {
        $this->titleRu = $titleRu;

        return $this;
    }

    public function getTitle(string $locale): string
    {
        return $locale === 'ru' ? $this->titleRu : $this->titleFr;
    }

    public function getReleaseYear(): int
    {
        return $this->releaseYear;
    }

    public function setReleaseYear(int $releaseYear): self
    {
        $this->releaseYear = $releaseYear;

        return $this;
    }

    public function getImagePath(): string
    {
        return $this->imagePath;
    }

    public function setImagePath(string $imagePath): self
    {
        $this->imagePath = $imagePath;

        return $this;
    }

    public function getGenericUrl(): string
    {
        return $this->genericUrl;
    }

    public function setGenericUrl(string $genericUrl): self
    {
        $this->genericUrl = $genericUrl;

        return $this;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): self
    {
        $this->sortOrder = $sortOrder;

        return $this;
    }

    public function getImageSourceUrl(): ?string
    {
        return $this->imageSourceUrl;
    }

    public function setImageSourceUrl(?string $imageSourceUrl): self
    {
        $this->imageSourceUrl = $imageSourceUrl;

        return $this;
    }

    public function getImageLicense(): ?string
    {
        return $this->imageLicense;
    }

    public function setImageLicense(?string $imageLicense): self
    {
        $this->imageLicense = $imageLicense;

        return $this;
    }

    public function getYoutubeVideoId(): ?string
    {
        return $this->youtubeVideoId;
    }

    public function setYoutubeVideoId(?string $youtubeVideoId): self
    {
        $this->youtubeVideoId = $youtubeVideoId;

        return $this;
    }

    public function getYoutubeVideoStatus(): ?string
    {
        return $this->youtubeVideoStatus;
    }

    public function setYoutubeVideoStatus(?string $youtubeVideoStatus): self
    {
        $this->youtubeVideoStatus = $youtubeVideoStatus;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function isInCurrentCatalog(): bool
    {
        return $this->isActive && $this->releaseYear >= 1990 && $this->releaseYear <= 2009;
    }
}
