<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\TrophyDrawService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Cheat command for tests and demos: adds points so the user can pull trophies.
 */
#[AsCommand(name: 'app:give-points', description: 'Ajoute des points à un utilisateur pour faire des pulls (triche pour les tests et la démo)')]
final class GivePointsCommand
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Pseudo de l\'utilisateur')]
        string $pseudo,
        // A string, checked below, so that a wrong value gets a French message.
        #[Argument('Nombre de points à ajouter', name: 'nombre')]
        string $points,
    ): int {
        $amount = filter_var($points, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $amount) {
            $io->error(\sprintf('« %s » n\'est pas un nombre de points valide : donne un nombre entier positif, par exemple 90.', $points));

            return Command::FAILURE;
        }

        $user = $this->userRepository->findOneBy(['pseudo' => $pseudo]);
        if (null === $user) {
            $io->error(\sprintf('Aucun utilisateur avec le pseudo « %s ».', $pseudo));

            return Command::FAILURE;
        }

        $before = $user->getPoints();
        $user->addPoints($amount);
        $this->entityManager->flush();

        $io->table(
            ['Utilisateur', 'Ancien solde', 'Ajoutés', 'Nouveau solde', 'Pulls possibles'],
            [[$user->getPseudo(), $before, '+'.$amount, $user->getPoints(), intdiv($user->getPoints(), TrophyDrawService::PULL_COST)]],
        );
        $io->success(\sprintf('%d point%s ajouté%2$s à %s.', $amount, $amount > 1 ? 's' : '', $user->getPseudo()));

        return Command::SUCCESS;
    }
}
