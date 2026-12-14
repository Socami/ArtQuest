<?php

namespace App\Controller\Admin;

use App\Entity\Trophy;
use App\Form\Admin\TrophyType;
use App\Repository\TrophyRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/trophees')]
final class TrophyAdminController extends AbstractAdminController
{
    private const FOLDER = 'trophies';

    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly TrophyRepository $trophyRepository,
        private readonly FileUploader $fileUploader,
    ) {
        parent::__construct($entityManager);
    }

    #[Route('', name: 'app_admin_trophy_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $form = $this->createForm(TrophyType::class, new Trophy());

        return $this->handleForm($request, $form, 'Trophée créé :', $this->storeImage(...));
    }

    #[Route('/{id}/modifier', name: 'app_admin_trophy_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Trophy $trophy): Response
    {
        $form = $this->createForm(TrophyType::class, $trophy, ['image_required' => false]);

        return $this->handleForm($request, $form, 'Trophée modifié :', $this->storeImage(...));
    }

    #[Route('/{id}/supprimer', name: 'app_admin_trophy_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Trophy $trophy): Response
    {
        // TrophyDrawService needs at least one trophy to give.
        if ($this->trophyRepository->count() <= 1) {
            $this->addFlash('error', 'Impossible de supprimer le dernier trophée : les tirages n\'auraient plus rien à donner.');

            return $this->redirectToRoute('app_admin_trophy_index');
        }

        $image = $trophy->getImage();

        // The database deletes the copies owned by the users (ON DELETE CASCADE).
        return $this->deleteEntity($request, $trophy, 'Trophée supprimé :', fn () => $this->fileUploader->remove($image, self::FOLDER));
    }

    protected function getSection(): string
    {
        return 'trophy';
    }

    protected function findAll(): array
    {
        return $this->trophyRepository->findAllWithOwnedCount();
    }

    private function storeImage(Trophy $trophy, FormInterface $form): void
    {
        $file = $form->get('imageFile')->getData();
        if (null === $file) {
            return;
        }

        $previous = $trophy->getImage();
        $trophy->setImage($this->fileUploader->upload($file, self::FOLDER));
        if (null !== $previous) {
            $this->fileUploader->remove($previous, self::FOLDER);
        }
    }
}
