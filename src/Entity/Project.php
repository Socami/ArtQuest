<?php

namespace App\Entity;

use App\Repository\ProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $deadline = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\ManyToOne(inversedBy: 'projects')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $owner = null;

    #[ORM\ManyToOne(inversedBy: 'projects')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Medal $medal = null;

    /**
     * @var Collection<int, DeliverableCategory>
     */
    #[ORM\OneToMany(targetEntity: DeliverableCategory::class, mappedBy: 'project', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Assert\Count(min: 1, minMessage: 'Ajoute au moins une catégorie de livrables.')]
    #[Assert\Valid]
    private Collection $categories;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->categories = new ArrayCollection();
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

    public function getDeadline(): ?\DateTimeImmutable
    {
        return $this->deadline;
    }

    public function setDeadline(\DateTimeImmutable $deadline): static
    {
        $this->deadline = $deadline;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTimeImmutable $completedAt): static
    {
        $this->completedAt = $completedAt;

        return $this;
    }

    public function isCompleted(): bool
    {
        return null !== $this->completedAt;
    }

    /**
     * A project can be completed when each category has its expected number of images.
     */
    public function isReadyToComplete(): bool
    {
        if ($this->isCompleted() || $this->categories->isEmpty()) {
            return false;
        }

        foreach ($this->categories as $category) {
            if (!$category->isComplete()) {
                return false;
            }
        }

        return true;
    }

    public function getExpectedDeliverableCount(): int
    {
        $count = 0;
        foreach ($this->categories as $category) {
            $count += $category->getExpectedCount() ?? 0;
        }

        return $count;
    }

    /**
     * Number of days until the deadline, negative when it has passed.
     */
    public function getDaysLeft(): int
    {
        $today = new \DateTimeImmutable('today');

        return (int) $today->diff($this->deadline)->format('%r%a');
    }

    /**
     * The first uploaded image, used as the cover in the project list.
     */
    public function getCover(): ?Deliverable
    {
        foreach ($this->categories as $category) {
            $first = $category->getDeliverables()->first();
            if (false !== $first) {
                return $first;
            }
        }

        return null;
    }

    #[Assert\Callback]
    public function validateDeadline(ExecutionContextInterface $context): void
    {
        // Compared to the creation date and not to today, so that a project late on its deadline can still be edited.
        if (null !== $this->deadline && $this->deadline <= $this->createdAt->setTime(0, 0)) {
            $context->buildViolation('La deadline doit être après la date de création du projet.')
                ->atPath('deadline')
                ->addViolation();
        }
    }

    public function getDeliverableCount(): int
    {
        $count = 0;
        foreach ($this->categories as $category) {
            $count += $category->getDeliverables()->count();
        }

        return $count;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function getMedal(): ?Medal
    {
        return $this->medal;
    }

    public function setMedal(?Medal $medal): static
    {
        $this->medal = $medal;

        return $this;
    }

    /**
     * @return Collection<int, DeliverableCategory>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(DeliverableCategory $category): static
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
            $category->setProject($this);
        }

        return $this;
    }

    public function removeCategory(DeliverableCategory $category): static
    {
        $this->categories->removeElement($category);

        return $this;
    }
}
