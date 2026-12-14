<?php

namespace App\DataFixtures;

use App\Entity\Medal;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class MedalFixtures extends Fixture
{
    public const BRONZE = 'medal-bronze';
    public const SILVER = 'medal-silver';
    public const GOLD = 'medal-gold';

    public function load(ObjectManager $manager): void
    {
        $medals = [
            self::BRONZE => ['Bronze', 0, '#CD7F32'],
            self::SILVER => ['Argent', 10, '#C0C0C0'],
            self::GOLD => ['Or', 25, '#FFC93C'],
        ];

        foreach ($medals as $reference => [$name, $minScore, $color]) {
            $medal = (new Medal())
                ->setName($name)
                ->setMinScore($minScore)
                ->setColor($color);

            $manager->persist($medal);
            $this->addReference($reference, $medal);
        }

        $manager->flush();
    }
}
