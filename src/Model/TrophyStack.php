<?php

namespace App\Model;

use App\Entity\Trophy;
use App\Entity\UserTrophy;

/**
 * The revealed copies of one trophy that a user owns, shown as one card with "×2".
 */
final class TrophyStack
{
    /**
     * @var list<UserTrophy>
     */
    private array $copies = [];

    public function __construct(
        public readonly Trophy $trophy,
    ) {
    }

    public function add(UserTrophy $userTrophy): void
    {
        $this->copies[] = $userTrophy;
    }

    public function getCount(): int
    {
        return \count($this->copies);
    }

    public function isShowcased(): bool
    {
        foreach ($this->copies as $copy) {
            if ($copy->isShowcased()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<UserTrophy>
     */
    public function getCopies(): array
    {
        return $this->copies;
    }
}
