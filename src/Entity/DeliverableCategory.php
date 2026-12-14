<?php

namespace App\Entity;

use App\Repository\DeliverableCategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: DeliverableCategoryRepository::class)]
class DeliverableCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive]
    #[Assert\LessThanOrEqual(50)]
    private ?int $expectedCount = null;

    #[ORM\ManyToOne(inversedBy: 'categories')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Project $project = null;

    /**
     * @var Collection<int, Deliverable>
     */
    #[ORM\OneToMany(targetEntity: Deliverable::class, mappedBy: 'category', cascade: ['remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['uploadedAt' => 'ASC'])]
    private Collection $deliverables;

    public function __construct()
    {
        $this->deliverables = new ArrayCollection();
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

    public function getExpectedCount(): ?int
    {
        return $this->expectedCount;
    }

    public function setExpectedCount(int $expectedCount): static
    {
        $this->expectedCount = $expectedCount;

        return $this;
    }

    public function isComplete(): bool
    {
        return $this->deliverables->count() >= $this->expectedCount;
    }

    #[Assert\Callback]
    public function validateExpectedCount(ExecutionContextInterface $context): void
    {
        $uploaded = $this->deliverables->count();
        if (null !== $this->expectedCount && $this->expectedCount < $uploaded) {
            $context->buildViolation('Cette catégorie contient déjà {{ count }} images : supprime-en avant de baisser le nombre.')
                ->setParameter('{{ count }}', (string) $uploaded)
                ->atPath('expectedCount')
                ->addViolation();
        }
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

    /**
     * @return Collection<int, Deliverable>
     */
    public function getDeliverables(): Collection
    {
        return $this->deliverables;
    }

    public function addDeliverable(Deliverable $deliverable): static
    {
        if (!$this->deliverables->contains($deliverable)) {
            $this->deliverables->add($deliverable);
            $deliverable->setCategory($this);
        }

        return $this;
    }

    public function removeDeliverable(Deliverable $deliverable): static
    {
        $this->deliverables->removeElement($deliverable);

        return $this;
    }
}
