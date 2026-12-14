<?php

namespace App\EventListener;

use App\Entity\Deliverable;
use App\Service\FileUploader;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;

/**
 * Deletes the image file of a deliverable after the row is deleted.
 * This also runs when a category or a project is deleted, through the Doctrine cascade.
 */
#[AsEntityListener(event: Events::postRemove, entity: Deliverable::class)]
final class DeliverableFileListener
{
    public function __construct(
        private readonly FileUploader $fileUploader,
    ) {
    }

    public function postRemove(Deliverable $deliverable): void
    {
        $this->fileUploader->remove($deliverable->getImageFile());
    }
}
