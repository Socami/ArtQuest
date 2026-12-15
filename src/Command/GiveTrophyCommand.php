<?php

namespace App\Command;

use App\Entity\Trophy;
use App\Enum\Rarity;
use App\Repository\TrophyRepository;
use App\Repository\UserRepository;
use App\Service\TrophyDrawService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Cheat command for tests and demos: gives a rusty trophy without completing a project nor paying a pull.
 */
#[AsCommand(name: 'app:give-trophy', description: 'Donne un trophée rouillé à un utilisateur (triche pour les tests et la démo)')]
final class GiveTrophyCommand
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly TrophyRepository $trophyRepository,
        private readonly TrophyDrawService $trophyDrawService,
        private readonly EntityManagerInterface $entityManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Pseudo de l\'utilisateur')]
        string $pseudo,
        #[Option('Rareté du trophée tiré : common, rare, epic ou legendary', suggestedValues: ['common', 'rare', 'epic', 'legendary'])]
        ?string $rarity = null,
        #[Option('Nom exact du trophée à donner, par exemple "Plume du phénix"')]
        ?string $trophy = null,
        #[Option('Donne le trophée déjà révélé, sans passer par le grattage')]
        bool $revealed = false,
    ): int {
        $user = $this->userRepository->findOneBy(['pseudo' => $pseudo]);
        if (null === $user) {
            $io->error(\sprintf('Aucun utilisateur avec le pseudo « %s ».', $pseudo));

            return Command::FAILURE;
        }

        if (null !== $rarity && null !== $trophy) {
            $io->error('Choisis --rarity ou --trophy, pas les deux.');

            return Command::FAILURE;
        }

        if (null !== $trophy) {
            $chosenTrophy = $this->findTrophyByName($io, $trophy);
        } else {
            $chosenTrophy = $this->drawTrophy($io, $rarity);
        }
        if (null === $chosenTrophy) {
            return Command::FAILURE;
        }

        $userTrophy = $this->trophyDrawService->giveSpecificTrophy($user, $chosenTrophy);
        $userTrophy->setRevealed($revealed);
        $this->entityManager->flush();

        $io->table(
            ['Utilisateur', 'Trophée', 'Rareté', 'Titre', 'État'],
            [[
                $user->getPseudo(),
                $chosenTrophy->getName(),
                $chosenTrophy->getRarity()->label(),
                $chosenTrophy->getTitle(),
                $revealed ? 'Révélé' : 'Rouillé, à gratter',
            ]],
        );
        $io->success(\sprintf('Trophée « %s » donné à %s.', $chosenTrophy->getName(), $user->getPseudo()));
        if (!$revealed) {
            $io->note(\sprintf('À gratter sur %s, ou depuis le profil.', $this->urlGenerator->generate('app_user_trophy_show', ['id' => $userTrophy->getId()])));
        }

        return Command::SUCCESS;
    }

    private function findTrophyByName(SymfonyStyle $io, string $name): ?Trophy
    {
        $trophy = $this->trophyRepository->findOneBy(['name' => $name]);
        if (null === $trophy) {
            $io->error(\sprintf('Aucun trophée ne s\'appelle « %s ».', $name));
            $io->text('Trophées disponibles :');
            $io->listing(array_map(static fn (Trophy $trophy): string => $trophy->getName(), $this->trophyRepository->findBy([], ['name' => 'ASC'])));
        }

        return $trophy;
    }

    /**
     * Draws a trophy of the given rarity, or of a rarity drawn like a pull (without its cost) when none is given.
     */
    private function drawTrophy(SymfonyStyle $io, ?string $rarityValue): ?Trophy
    {
        if (null === $rarityValue) {
            $rarity = $this->trophyDrawService->drawPullRarity();
            $io->comment(\sprintf('Pas de --rarity ni de --trophy : rareté tirée comme un pull, sans dépenser de points (%s).', $rarity->label()));
        } elseif (null === $rarity = Rarity::tryFrom($rarityValue)) {
            $io->error(\sprintf(
                'Rareté inconnue « %s ». Valeurs possibles : %s.',
                $rarityValue,
                implode(', ', array_column(Rarity::cases(), 'value')),
            ));

            return null;
        }

        try {
            $trophy = $this->trophyDrawService->drawTrophy($rarity);
        } catch (\LogicException) {
            $io->error('Aucun trophée en base : charge les fixtures ou ajoutes-en un dans l\'admin.');

            return null;
        }

        // The service falls back to a lower rarity when the admin has deleted every trophy of this one.
        if ($trophy->getRarity() !== $rarity) {
            $io->warning(\sprintf('Aucun trophée %s en base : un trophée %s est donné à la place.', mb_strtolower($rarity->label()), mb_strtolower($trophy->getRarity()->label())));
        }

        return $trophy;
    }
}
