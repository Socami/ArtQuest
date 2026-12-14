<?php

namespace App\Model;

use App\Entity\Achievement;

/**
 * Progression of one user on one achievement, as AchievementProgressService computes it.
 */
final readonly class AchievementProgress
{
    public function __construct(
        public Achievement $achievement,
        public int $value,
        public int $target,
        public bool $claimed,
    ) {
    }

    public function isAchieved(): bool
    {
        return $this->value >= $this->target;
    }

    public function isClaimable(): bool
    {
        return $this->isAchieved() && !$this->claimed;
    }

    /**
     * The value shown next to the target, never above it: "3 / 3" and not "5 / 3".
     */
    public function getShownValue(): int
    {
        return min($this->value, $this->target);
    }

    public function getPercent(): int
    {
        return (int) round($this->getShownValue() * 100 / $this->target);
    }
}
