<?php

namespace App\Controller;

use App\Entity\Achievement;
use App\Entity\Trophy;
use App\Entity\User;
use App\Exception\NotEnoughPointsException;
use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use App\Model\TrophyStack;
use App\Repository\TrophyRepository;
use App\Service\AchievementProgressService;
use App\Service\TrophyDrawService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/profil')]
#[IsGranted('ROLE_USER')]
final class ProfileController extends AbstractController
{
    public const MAX_SHOWCASE = 3;

    #[Route('', name: 'app_profile', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, TrophyRepository $trophyRepository, AchievementProgressService $progressService): Response
    {
        $stacks = [];
        $rusty = [];
        foreach ($user->getUserTrophies() as $userTrophy) {
            if (!$userTrophy->isRevealed()) {
                $rusty[] = $userTrophy;
                continue;
            }
            $trophy = $userTrophy->getTrophy();
            $stacks[$trophy->getId()] ??= new TrophyStack($trophy);
            $stacks[$trophy->getId()]->add($userTrophy);
        }

        // Owned trophies first, then the locked ones, each group from legendary to common.
        $byRarity = static fn (Trophy $a, Trophy $b): int => $b->getRarity()->rank() <=> $a->getRarity()->rank() ?: strcmp($a->getName(), $b->getName());
        uasort($stacks, static fn (TrophyStack $a, TrophyStack $b): int => $byRarity($a->trophy, $b->trophy));
        $locked = array_filter($trophyRepository->findAll(), static fn (Trophy $t): bool => !isset($stacks[$t->getId()]));
        usort($locked, $byRarity);

        $progressList = $progressService->getProgressList($user);

        return $this->render('profile/index.html.twig', [
            'stacks' => $stacks,
            'rusty' => $rusty,
            'locked' => $locked,
            'showcase' => array_values(array_filter($stacks, static fn (TrophyStack $s): bool => $s->isShowcased())),
            'progressList' => $progressList,
            'claimedCount' => \count(array_filter($progressList, static fn ($p): bool => $p->claimed)),
            'maxShowcase' => self::MAX_SHOWCASE,
            'pullCost' => TrophyDrawService::PULL_COST,
        ]);
    }

    #[Route('/modifier', name: 'app_profile_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[CurrentUser] User $user,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        Security $security,
    ): Response {
        $profileForm = $this->createForm(ProfileType::class, $user);
        $profileForm->handleRequest($request);

        if ($profileForm->isSubmitted()) {
            if ($profileForm->isValid()) {
                $entityManager->flush();
                $this->addFlash('success', 'Profil enregistré.');

                return $this->loginAgainAndRedirect($security, $user);
            }
            // The form has already written the rejected values in the user, who is shown in the top bar.
            $entityManager->refresh($user);
        }

        $passwordForm = $this->createForm(ChangePasswordType::class);
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $user->setPassword($passwordHasher->hashPassword($user, $passwordForm->get('newPassword')->getData()));
            $entityManager->flush();
            $this->addFlash('success', 'Mot de passe modifié.');

            return $this->loginAgainAndRedirect($security, $user);
        }

        return $this->render('profile/edit.html.twig', [
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
        ]);
    }

    #[Route('/achievements/{id}/claim', name: 'app_profile_claim', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function claim(
        Request $request,
        Achievement $achievement,
        #[CurrentUser] User $user,
        AchievementProgressService $progressService,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('claim-'.$achievement->getId(), $request->request->getString('_token'))) {
            return $this->redirectWithError('Le formulaire a expiré, réessaie.');
        }

        if (!$progressService->getProgress($user, $achievement)->isClaimable()) {
            return $this->redirectWithError('Cet achievement n\'est pas encore débloqué, ou tu l\'as déjà réclamé.');
        }

        $user->addAchievement($achievement)->addPoints($achievement->getPoints());
        $entityManager->flush();

        $this->addFlash('success', \sprintf('« %s » réclamé : +%d points.', $achievement->getName(), $achievement->getPoints()));

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/pull', name: 'app_profile_pull', methods: ['POST'])]
    public function pull(Request $request, #[CurrentUser] User $user, TrophyDrawService $trophyDrawService, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('pull', $request->request->getString('_token'))) {
            return $this->redirectWithError('Le formulaire a expiré, réessaie.');
        }

        try {
            $userTrophy = $trophyDrawService->pull($user);
        } catch (NotEnoughPointsException $e) {
            return $this->redirectWithError(\sprintf('Il te faut %d points pour un pull, tu en as %d.', $e->cost, $e->balance));
        }
        $entityManager->flush();

        return $this->redirectToRoute('app_user_trophy_show', ['id' => $userTrophy->getId()]);
    }

    #[Route('/vitrine/{id}', name: 'app_profile_showcase', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function showcase(Request $request, Trophy $trophy, #[CurrentUser] User $user, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('showcase-'.$trophy->getId(), $request->request->getString('_token'))) {
            return $this->redirectWithError('Le formulaire a expiré, réessaie.');
        }

        $copies = $user->getUserTrophies()->filter(static fn ($ut): bool => $ut->isRevealed() && $ut->getTrophy() === $trophy);
        if ($copies->isEmpty()) {
            throw $this->createAccessDeniedException('Tu ne possèdes pas ce trophée.');
        }

        // The ✕ of the showcase sends action=remove: it only removes, even from a page that is no longer up to date.
        $removeOnly = 'remove' === $request->request->getString('action');

        $showcased = $copies->filter(static fn ($ut): bool => $ut->isShowcased());
        if ($removeOnly || !$showcased->isEmpty()) {
            foreach ($showcased as $copy) {
                $copy->setShowcased(false);
            }
        } else {
            $showcasedTrophies = [];
            foreach ($user->getUserTrophies() as $ut) {
                if ($ut->isShowcased()) {
                    $showcasedTrophies[$ut->getTrophy()->getId()] = true;
                }
            }
            if (\count($showcasedTrophies) >= self::MAX_SHOWCASE) {
                return $this->redirectWithError(\sprintf('Ta vitrine est pleine (%d trophées) : retire d\'abord un trophée.', self::MAX_SHOWCASE));
            }
            $copies->first()->setShowcased(true);
        }

        $entityManager->flush();

        return $this->redirectToRoute('app_profile', ['_fragment' => 'trophies']);
    }

    #[Route('/titre', name: 'app_profile_title', methods: ['POST'])]
    public function title(Request $request, #[CurrentUser] User $user, TrophyRepository $trophyRepository, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('profile-title', $request->request->getString('_token'))) {
            return $this->redirectWithError('Le formulaire a expiré, réessaie.');
        }

        $trophyId = $request->request->getInt('title');
        $trophy = 0 === $trophyId ? null : $trophyRepository->find($trophyId);

        $owned = null === $trophy || $user->getUserTrophies()->exists(static fn ($i, $ut): bool => $ut->isRevealed() && $ut->getTrophy() === $trophy);
        if (!$owned) {
            return $this->redirectWithError('Tu ne peux choisir que le titre d\'un trophée que tu possèdes.');
        }

        $user->setDisplayedTitleTrophy($trophy);
        $entityManager->flush();

        $this->addFlash('success', null === $trophy ? 'Titre retiré.' : 'Nouveau titre : « '.$trophy->getTitle().' ».');

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/supprimer', name: 'app_profile_delete', methods: ['POST'])]
    public function delete(Request $request, #[CurrentUser] User $user, EntityManagerInterface $entityManager, Security $security): Response
    {
        if (!$this->isCsrfTokenValid('delete-account', $request->request->getString('_token'))) {
            return $this->redirectWithError('Le formulaire a expiré, réessaie.');
        }

        // Through Doctrine and not the database cascade, so that DeliverableFileListener deletes the images.
        $entityManager->remove($user);
        $entityManager->flush();

        $security->logout(false);
        $this->addFlash('success', 'Ton compte et tous tes projets ont été supprimés.');

        return $this->redirectToRoute('app_home');
    }

    /**
     * Symfony logs the user out on the next request when their pseudo or password has changed:
     * logging them in again updates the session.
     */
    private function loginAgainAndRedirect(Security $security, User $user): Response
    {
        $security->login($user, 'form_login', 'main');

        return $this->redirectToRoute('app_profile');
    }

    private function redirectWithError(string $message): Response
    {
        $this->addFlash('error', $message);

        return $this->redirectToRoute('app_profile');
    }
}
