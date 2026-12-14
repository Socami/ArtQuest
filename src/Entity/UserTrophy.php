<?php

namespace App\Entity;

use App\Repository\UserTrophyRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserTrophyRepository::class)]
class UserTrophy
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $obtainedAt;

    // False until the user scratches the trophy. The rarity is drawn on the server before that.
    #[ORM\Column]
    private bool $revealed = false;

    #[ORM\Column]
    private bool $showcased = false;

    #[ORM\ManyToOne(inversedBy: 'userTrophies')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'userTrophies')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Trophy $trophy = null;

    // Null when the trophy comes from an achievement, or when the project was deleted.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Project $project = null;

    public function __construct()
    {
        $this->obtainedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getObtainedAt(): \DateTimeImmutable
    {
        return $this->obtainedAt;
    }

    public function setObtainedAt(\DateTimeImmutable $obtainedAt): static
    {
        $this->obtainedAt = $obtainedAt;

        return $this;
    }

    public function isRevealed(): bool
    {
        return $this->revealed;
    }

    public function setRevealed(bool $revealed): static
    {
        $this->revealed = $revealed;

        return $this;
    }

    public function isShowcased(): bool
    {
        return $this->showcased;
    }

    public function setShowcased(bool $showcased): static
    {
        $this->showcased = $showcased;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getTrophy(): ?Trophy
    {
        return $this->trophy;
    }

    public function setTrophy(?Trophy $trophy): static
    {
        $this->trophy = $trophy;

        return $this;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): static
    {
        $this->project = $project;

        return $this;
    }
}
