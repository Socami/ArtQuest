<?php

namespace App\Controller\Admin;

use App\Entity\Achievement;
use App\Form\Admin\AchievementType;
use App\Repository\AchievementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/achievements')]
final class AchievementAdminController extends AbstractAdminController
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly AchievementRepository $achievementRepository,
    ) {
        parent::__construct($entityManager);
    }

    #[Route('', name: 'app_admin_achievement_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        return $this->handleForm($request, $this->createForm(AchievementType::class, new Achievement()), 'Achievement créé :');
    }

    #[Route('/{id}/modifier', name: 'app_admin_achievement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Achievement $achievement): Response
    {
        return $this->handleForm($request, $this->createForm(AchievementType::class, $achievement), 'Achievement modifié :');
    }

    #[Route('/{id}/supprimer', name: 'app_admin_achievement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Achievement $achievement): Response
    {
        // The users keep the points of their claims. The database deletes the claims (ON DELETE CASCADE).
        return $this->deleteEntity($request, $achievement, 'Achievement supprimé :');
    }

    protected function getSection(): string
    {
        return 'achievement';
    }

    protected function findAll(): array
    {
        return $this->achievementRepository->findBy([], ['id' => 'ASC']);
    }
}
