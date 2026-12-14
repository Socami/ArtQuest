<?php

namespace App\Entity;

use App\Repository\DeliverableRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeliverableRepository::class)]
class Deliverable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // File name in public/uploads/.
    #[ORM\Column(length: 255)]
    private ?string $imageFile = null;

    #[ORM\Column]
    private \DateTimeImmutable $uploadedAt;

    #[ORM\ManyToOne(inversedBy: 'deliverables')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?DeliverableCategory $category = null;

    public function __construct()
    {
        $this->uploadedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getImageFile(): ?string
    {
        return $this->imageFile;
    }

    public function setImageFile(string $imageFile): static
    {
        $this->imageFile = $imageFile;

        return $this;
    }

    public function getUploadedAt(): \DateTimeImmutable
    {
        return $this->uploadedAt;
    }

    public function setUploadedAt(\DateTimeImmutable $uploadedAt): static
    {
        $this->uploadedAt = $uploadedAt;

        return $this;
    }

    public function getCategory(): ?DeliverableCategory
    {
        return $this->category;
    }

    public function setCategory(?DeliverableCategory $category): static
    {
        $this->category = $category;

        return $this;
    }
}
