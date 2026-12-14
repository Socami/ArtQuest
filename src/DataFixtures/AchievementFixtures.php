<?php

namespace App\DataFixtures;

use App\Entity\Achievement;
use App\Enum\AchievementType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AchievementFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $achievements = [
            ['Premier coup de crayon', 'Terminer son premier projet.', AchievementType::ProjectsCompleted, 1, 10],
            ['Ça devient une habitude', 'Terminer 5 projets.', AchievementType::ProjectsCompleted, 5, 25],
            ['Atelier en surchauffe', 'Terminer 10 projets.', AchievementType::ProjectsCompleted, 10, 50],
            ['Touche-à-tout', 'Terminer un projet de 3 catégories ou plus.', AchievementType::ProjectMinCategories, 3, 10],
            ['Grand chantier', 'Terminer un projet de 5 catégories ou plus.', AchievementType::ProjectMinCategories, 5, 25],
            ['Série', 'Terminer un projet de 10 livrables ou plus.', AchievementType::ProjectMinDeliverables, 10, 25],
            ['Œuvre monumentale', 'Terminer un projet de 25 livrables ou plus.', AchievementType::ProjectMinDeliverables, 25, 50],
            ['Minimaliste', 'Terminer un projet de 2 livrables maximum.', AchievementType::ProjectMaxDeliverables, 2, 10],
            ['Mains actives', 'Livrer 20 images au total.', AchievementType::DeliverablesTotal, 20, 10],
            ['Machine à créer', 'Livrer 100 images au total.', AchievementType::DeliverablesTotal, 100, 50],
            ['Pile à l\'heure', 'Terminer un projet avant sa deadline.', AchievementType::BeforeDeadline, 1, 10],
            ['En avance', 'Terminer un projet 7 jours ou plus avant sa deadline.', AchievementType::EarlyDays, 7, 25],
            ['Marathon', 'Terminer un projet qui a duré 30 jours ou plus.', AchievementType::ProjectMinDuration, 30, 25],
            ['Doré', 'Obtenir une médaille d\'or.', AchievementType::GoldMedals, 1, 25],
            ['Collectionneur d\'or', 'Obtenir 3 médailles d\'or.', AchievementType::GoldMedals, 3, 50],
            ['Chanceux', 'Révéler un trophée épique ou légendaire.', AchievementType::RareReveal, 1, 25],
        ];

        // Points by difficulty: 10, 25 or 50.
        foreach ($achievements as [$name, $description, $type, $goal, $points]) {
            $achievement = (new Achievement())
                ->setName($name)
                ->setDescription($description)
                ->setType($type)
                ->setGoal($goal)
                ->setPoints($points);

            $manager->persist($achievement);
        }

        $manager->flush();
    }
}
