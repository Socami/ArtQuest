<?php

namespace App\Entity;

use App\Enum\Rarity;
use App\Repository\TrophyRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TrophyRepository::class)]
class Trophy
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 20, enumType: Rarity::class)]
    #[Assert\NotNull]
    private ?Rarity $rarity = null;

    // Profile title unlocked by this trophy.
    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $title = null;

    // File name in public/uploads/trophies. Set by the admin after the upload, so the form requires the file, not this field.
    #[ORM\Column(length: 255)]
    private ?string $image = null;

    /**
     * @var Collection<int, UserTrophy>
     */
    #[ORM\OneToMany(targetEntity: UserTrophy::class, mappedBy: 'trophy')]
    private Collection $userTrophies;

    public function __construct()
    {
        $this->userTrophies = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getRarity(): ?Rarity
    {
        return $this->rarity;
    }

    public function setRarity(Rarity $rarity): static
    {
        $this->rarity = $rarity;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(string $image): static
    {
        $this->image = $image;

        return $this;
    }

    /**
     * @return Collection<int, UserTrophy>
     */
    public function getUserTrophies(): Collection
    {
        return $this->userTrophies;
    }
}
