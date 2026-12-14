<?php

namespace App\Controller;

use App\Entity\DeliverableCategory;
use App\Entity\Project;
use App\Entity\User;
use App\Form\ProjectType;
use App\Repository\ProjectRepository;
use App\Repository\UserTrophyRepository;
use App\Security\Voter\ProjectVoter;
use App\Service\MedalService;
use App\Service\TrophyDrawService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/projets')]
#[IsGranted('ROLE_USER')]
final class ProjectController extends AbstractController
{
    #[Route('', name: 'app_project_index', methods: ['GET'])]
    public function index(ProjectRepository $projectRepository, #[CurrentUser] User $user): Response
    {
        return $this->render('project/index.html.twig', [
            'projects' => $projectRepository->findForOwner($user),
        ]);
    }

    #[Route('/nouveau', name: 'app_project_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $project = new Project();
        // One empty row, as in the mockup.
        $project->addCategory(new DeliverableCategory());

        $form = $this->createForm(ProjectType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->addProject($project);
            $entityManager->persist($project);
            $entityManager->flush();

            $this->addFlash('success', 'Projet créé. À toi de jouer !');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_project_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(ProjectVoter::VIEW, 'project')]
    public function show(Project $project): Response
    {
        return $this->render('project/show.html.twig', [
            'project' => $project,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_project_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(ProjectVoter::EDIT, 'project')]
    public function edit(Request $request, Project $project, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProjectType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Projet modifié.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/edit.html.twig', [
            'project' => $project,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/terminer', name: 'app_project_complete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(ProjectVoter::COMPLETE, 'project')]
    public function complete(
        Request $request,
        Project $project,
        MedalService $medalService,
        TrophyDrawService $trophyDrawService,
        EntityManagerInterface $entityManager,
        #[CurrentUser] User $user,
    ): Response {
        if (!$this->isCsrfTokenValid('complete-project-'.$project->getId(), $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le formulaire a expiré, réessaie.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $project->setCompletedAt(new \DateTimeImmutable());
        $medal = $medalService->award($project);
        $trophyDrawService->giveTrophy($user, $medal, $project);
        $entityManager->flush();

        return $this->redirectToRoute('app_project_reward', ['id' => $project->getId()]);
    }

    #[Route('/{id}/recompense', name: 'app_project_reward', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(ProjectVoter::VIEW, 'project')]
    public function reward(Project $project, MedalService $medalService, UserTrophyRepository $userTrophyRepository): Response
    {
        if (!$project->isCompleted()) {
            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/reward.html.twig', [
            'project' => $project,
            'score' => $medalService->calculateScore($project),
            'userTrophy' => $userTrophyRepository->findOneBy(['project' => $project, 'user' => $project->getOwner()]),
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_project_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(ProjectVoter::DELETE, 'project')]
    public function delete(Request $request, Project $project, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete-project-'.$project->getId(), $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le formulaire a expiré, réessaie.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $entityManager->remove($project);
        $entityManager->flush();

        $this->addFlash('success', 'Projet supprimé.');

        return $this->redirectToRoute('app_project_index');
    }
}
