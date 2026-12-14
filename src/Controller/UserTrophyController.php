<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\UserTrophy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class UserTrophyController extends AbstractController
{
    /**
     * Scratch page of a trophy, for the trophies given by an achievement and for the rusty trophies of the profile.
     */
    #[Route('/trophees/{id}', name: 'app_user_trophy_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(UserTrophy $userTrophy, #[CurrentUser] User $user): Response
    {
        if ($userTrophy->getUser() !== $user) {
            throw $this->createAccessDeniedException('Ce trophée ne t\'appartient pas.');
        }

        return $this->render('user_trophy/show.html.twig', [
            'userTrophy' => $userTrophy,
        ]);
    }

    /**
     * Called by scratch.js when the trophy is scratched. The rarity was drawn when the UserTrophy was created.
     */
    #[Route('/trophees/{id}/reveler', name: 'app_user_trophy_reveal', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reveal(Request $request, UserTrophy $userTrophy, EntityManagerInterface $entityManager, #[CurrentUser] User $user): JsonResponse
    {
        if ($userTrophy->getUser() !== $user) {
            throw $this->createAccessDeniedException('Ce trophée ne t\'appartient pas.');
        }

        if (!$this->isCsrfTokenValid('reveal-trophy-'.$userTrophy->getId(), $request->request->getString('_token'))) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        $userTrophy->setRevealed(true);
        $entityManager->flush();

        return $this->json(['revealed' => true]);
    }
}
