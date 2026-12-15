<?php

namespace App\Service;

use App\Entity\Medal;
use App\Entity\Project;
use App\Entity\Trophy;
use App\Entity\User;
use App\Entity\UserTrophy;
use App\Enum\Rarity;
use App\Exception\NotEnoughPointsException;
use App\Repository\MedalRepository;
use App\Repository\TrophyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Random\Randomizer;

/**
 * Draws a rusty trophy: first a rarity, then a trophy of this rarity.
 * Completing a project weights the rarity by the medal. A pull, paid with points, has fixed weights.
 * The draw happens on the server when the UserTrophy is created. Scratching only reveals it.
 */
final class TrophyDrawService
{
    /**
     * Percentages of each rarity, by rank of the medal: bronze, silver, gold (see CLAUDE.md).
     * The rank is the position of the medal sorted by minimum score, so renaming a medal in the admin keeps the weights.
     */
    private const WEIGHTS = [
        [Rarity::Common->value => 70, Rarity::Rare->value => 25, Rarity::Epic->value => 5, Rarity::Legendary->value => 0],
        [Rarity::Common->value => 45, Rarity::Rare->value => 35, Rarity::Epic->value => 15, Rarity::Legendary->value => 5],
        [Rarity::Common->value => 20, Rarity::Rare->value => 40, Rarity::Epic->value => 28, Rarity::Legendary->value => 12],
    ];

    public const PULL_COST = 30;

    /**
     * Percentages of each rarity for a pull (see CLAUDE.md).
     */
    private const PULL_WEIGHTS = [Rarity::Common->value => 50, Rarity::Rare->value => 30, Rarity::Epic->value => 15, Rarity::Legendary->value => 5];

    public function __construct(
        private readonly MedalRepository $medalRepository,
        private readonly TrophyRepository $trophyRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Randomizer $randomizer = new Randomizer(),
    ) {
    }

    /**
     * Creates and persists the hidden trophy of a completed project. The caller flushes.
     */
    public function giveTrophy(User $user, ?Medal $medal, ?Project $project = null): UserTrophy
    {
        return $this->createUserTrophy($user, $this->drawTrophy($this->drawRarity($medal)), $project);
    }

    /**
     * Takes PULL_COST points from the user and creates a hidden trophy. The caller flushes.
     *
     * @throws NotEnoughPointsException
     */
    public function pull(User $user): UserTrophy
    {
        $user->spendPoints(self::PULL_COST);

        return $this->createUserTrophy($user, $this->drawTrophy($this->drawPullRarity()));
    }

    /**
     * Creates and persists a hidden trophy chosen by the caller, without draw nor cost (cheat command app:give-trophy). The caller flushes.
     */
    public function giveSpecificTrophy(User $user, Trophy $trophy): UserTrophy
    {
        return $this->createUserTrophy($user, $trophy);
    }

    public function drawTrophy(Rarity $rarity): Trophy
    {
        // When the admin has deleted every trophy of the drawn rarity, take the closest lower rarity, then any trophy.
        $rarities = Rarity::cases();
        for ($i = $rarity->rank(); $i >= 0; --$i) {
            $trophies = $this->trophyRepository->findBy(['rarity' => $rarities[$i]]);
            if ([] !== $trophies) {
                return $trophies[$this->randomizer->getInt(0, \count($trophies) - 1)];
            }
        }

        $trophies = $this->trophyRepository->findAll();
        if ([] === $trophies) {
            throw new \LogicException('No trophy in the database: load the fixtures or add one in the admin.');
        }

        return $trophies[$this->randomizer->getInt(0, \count($trophies) - 1)];
    }

    public function drawRarity(?Medal $medal): Rarity
    {
        return $this->drawWeighted($this->getWeights($medal));
    }

    public function drawPullRarity(): Rarity
    {
        return $this->drawWeighted(self::PULL_WEIGHTS);
    }

    private function createUserTrophy(User $user, Trophy $trophy, ?Project $project = null): UserTrophy
    {
        $userTrophy = (new UserTrophy())
            ->setTrophy($trophy)
            ->setProject($project);
        $user->addUserTrophy($userTrophy);

        $this->entityManager->persist($userTrophy);

        return $userTrophy;
    }

    /**
     * @param array<string, int> $weights
     */
    private function drawWeighted(array $weights): Rarity
    {
        $roll = $this->randomizer->getInt(1, array_sum($weights));

        foreach ($weights as $rarity => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return Rarity::from($rarity);
            }
        }

        throw new \LogicException('The weights must add up to a positive number.');
    }

    /**
     * @return array<string, int>
     */
    private function getWeights(?Medal $medal): array
    {
        if (null === $medal) {
            return self::WEIGHTS[0];
        }

        $rank = array_search($medal, $this->medalRepository->findBy([], ['minScore' => 'ASC']), true);

        return self::WEIGHTS[min((int) $rank, \count(self::WEIGHTS) - 1)];
    }
}
