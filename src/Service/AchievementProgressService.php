<?php

namespace App\Service;

use App\Entity\Achievement;
use App\Entity\Project;
use App\Entity\User;
use App\Enum\AchievementType;
use App\Enum\Rarity;
use App\Model\AchievementProgress;
use App\Repository\AchievementRepository;
use App\Repository\MedalRepository;

/**
 * Computes the progression of a user on each achievement, from their completed projects and their trophies.
 */
final class AchievementProgressService
{
    public function __construct(
        private readonly AchievementRepository $achievementRepository,
        private readonly MedalRepository $medalRepository,
    ) {
    }

    /**
     * Claimable achievements first, then the ones in progress, then the claimed ones.
     *
     * @return list<AchievementProgress>
     */
    public function getProgressList(User $user): array
    {
        $list = array_map(
            fn (Achievement $achievement): AchievementProgress => $this->getProgress($user, $achievement),
            $this->achievementRepository->findBy([], ['id' => 'ASC']),
        );

        $rank = static fn (AchievementProgress $p): int => match (true) {
            $p->isClaimable() => 0,
            $p->claimed => 2,
            default => 1,
        };
        usort($list, static fn (AchievementProgress $a, AchievementProgress $b): int => $rank($a) <=> $rank($b));

        return $list;
    }

    public function getProgress(User $user, Achievement $achievement): AchievementProgress
    {
        $goal = $achievement->getGoal();
        $completed = $user->getProjects()->filter(static fn (Project $p): bool => $p->isCompleted())->getValues();

        [$value, $target] = match ($achievement->getType()) {
            AchievementType::ProjectsCompleted => [\count($completed), $goal],
            AchievementType::ProjectMinCategories => [$this->max($completed, static fn (Project $p): int => $p->getCategories()->count()), $goal],
            AchievementType::ProjectMinDeliverables => [$this->max($completed, static fn (Project $p): int => $p->getDeliverableCount()), $goal],
            // The goal is the maximum number of deliverables: one such project is enough.
            AchievementType::ProjectMaxDeliverables => [$this->count($completed, static fn (Project $p): bool => $p->getDeliverableCount() <= $goal), 1],
            AchievementType::DeliverablesTotal => [array_sum(array_map(static fn (Project $p): int => $p->getDeliverableCount(), $user->getProjects()->getValues())), $goal],
            AchievementType::BeforeDeadline => [$this->count($completed, fn (Project $p): bool => $this->daysEarly($p) >= 0), $goal],
            AchievementType::EarlyDays => [$this->max($completed, fn (Project $p): int => $this->daysEarly($p)), $goal],
            AchievementType::ProjectMinDuration => [$this->max($completed, static fn (Project $p): int => self::days($p->getCreatedAt(), $p->getCompletedAt())), $goal],
            AchievementType::GoldMedals => [$this->countGoldMedals($completed), $goal],
            AchievementType::RareReveal => [$this->countRareReveals($user), $goal],
        };

        return new AchievementProgress($achievement, max(0, $value), $target, $user->getAchievements()->contains($achievement));
    }

    /**
     * Days between the completion and the deadline: positive when the project was completed early.
     */
    private function daysEarly(Project $project): int
    {
        return self::days($project->getCompletedAt(), $project->getDeadline());
    }

    /**
     * Calendar days from one date to the other, negative when $to is before $from.
     */
    private static function days(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        return (int) $from->setTime(0, 0)->diff($to->setTime(0, 0))->format('%r%a');
    }

    /**
     * "Gold" is the medal with the highest minimum score, whatever its name in the admin.
     *
     * @param list<Project> $projects
     */
    private function countGoldMedals(array $projects): int
    {
        $best = $this->medalRepository->findOneBy([], ['minScore' => 'DESC']);

        return null === $best ? 0 : $this->count($projects, static fn (Project $p): bool => $p->getMedal() === $best);
    }

    private function countRareReveals(User $user): int
    {
        $count = 0;
        foreach ($user->getUserTrophies() as $userTrophy) {
            if ($userTrophy->isRevealed() && \in_array($userTrophy->getTrophy()->getRarity(), [Rarity::Epic, Rarity::Legendary], true)) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * @param list<Project>           $projects
     * @param callable(Project): int $value
     */
    private function max(array $projects, callable $value): int
    {
        return [] === $projects ? 0 : max(array_map($value, $projects));
    }

    /**
     * @param list<Project>            $projects
     * @param callable(Project): bool $condition
     */
    private function count(array $projects, callable $condition): int
    {
        return \count(array_filter($projects, $condition));
    }
}
