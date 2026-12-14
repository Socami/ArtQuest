<?php

namespace App\Service;

use App\Entity\Medal;
use App\Entity\Project;
use App\Repository\MedalRepository;

/**
 * Score of a project = number of deliverables + number of days between its creation and its deadline.
 * The medal is the one with the highest minimum score that the project reaches.
 */
final class MedalService
{
    public function __construct(
        private readonly MedalRepository $medalRepository,
    ) {
    }

    public function calculateScore(Project $project): int
    {
        $days = $project->getCreatedAt()->setTime(0, 0)->diff($project->getDeadline())->days;

        return $project->getDeliverableCount() + $days;
    }

    public function findMedalForScore(int $score): ?Medal
    {
        return $this->medalRepository->findOneForScore($score);
    }

    /**
     * Sets the medal of the project and returns it. Null if the database has no medal for this score.
     */
    public function award(Project $project): ?Medal
    {
        $medal = $this->findMedalForScore($this->calculateScore($project));
        $project->setMedal($medal);

        return $medal;
    }
}
