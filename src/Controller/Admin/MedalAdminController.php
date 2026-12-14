<?php

namespace App\Controller\Admin;

use App\Entity\Medal;
use App\Form\Admin\MedalType;
use App\Repository\MedalRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/medailles')]
final class MedalAdminController extends AbstractAdminController
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly MedalRepository $medalRepository,
    ) {
        parent::__construct($entityManager);
    }

    #[Route('', name: 'app_admin_medal_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        return $this->handleForm($request, $this->createForm(MedalType::class, new Medal()), 'Médaille créée :');
    }

    #[Route('/{id}/modifier', name: 'app_admin_medal_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Medal $medal): Response
    {
        return $this->handleForm($request, $this->createForm(MedalType::class, $medal), 'Médaille modifiée :');
    }

    #[Route('/{id}/supprimer', name: 'app_admin_medal_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Medal $medal): Response
    {
        // The projects that had this medal lose it (ON DELETE SET NULL).
        return $this->deleteEntity($request, $medal, 'Médaille supprimée :');
    }

    protected function getSection(): string
    {
        return 'medal';
    }

    protected function findAll(): array
    {
        return $this->medalRepository->findBy([], ['minScore' => 'ASC']);
    }
}
