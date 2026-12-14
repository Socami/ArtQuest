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
            ['Premier coup de crayon', 'Terminer son premier projet.', AchievementType::ProjectsCompleted, 1],
            ['Ça devient une habitude', 'Terminer 5 projets.', AchievementType::ProjectsCompleted, 5],
            ['Atelier en surchauffe', 'Terminer 10 projets.', AchievementType::ProjectsCompleted, 10],
            ['Touche-à-tout', 'Terminer un projet de 3 catégories ou plus.', AchievementType::ProjectMinCategories, 3],
            ['Grand chantier', 'Terminer un projet de 5 catégories ou plus.', AchievementType::ProjectMinCategories, 5],
            ['Série', 'Terminer un projet de 10 livrables ou plus.', AchievementType::ProjectMinDeliverables, 10],
            ['Œuvre monumentale', 'Terminer un projet de 25 livrables ou plus.', AchievementType::ProjectMinDeliverables, 25],
            ['Minimaliste', 'Terminer un projet de 2 livrables maximum.', AchievementType::ProjectMaxDeliverables, 2],
            ['Mains actives', 'Livrer 20 images au total.', AchievementType::DeliverablesTotal, 20],
            ['Machine à créer', 'Livrer 100 images au total.', AchievementType::DeliverablesTotal, 100],
            ['Pile à l\'heure', 'Terminer un projet avant sa deadline.', AchievementType::BeforeDeadline, 1],
            ['En avance', 'Terminer un projet 7 jours ou plus avant sa deadline.', AchievementType::EarlyDays, 7],
            ['Marathon', 'Terminer un projet qui a duré 30 jours ou plus.', AchievementType::ProjectMinDuration, 30],
            ['Doré', 'Obtenir une médaille d\'or.', AchievementType::GoldMedals, 1],
            ['Collectionneur d\'or', 'Obtenir 3 médailles d\'or.', AchievementType::GoldMedals, 3],
            ['Chanceux', 'Révéler un trophée épique ou légendaire.', AchievementType::RareReveal, 1],
        ];

        foreach ($achievements as [$name, $description, $type, $goal]) {
            $achievement = (new Achievement())
                ->setName($name)
                ->setDescription($description)
                ->setType($type)
                ->setGoal($goal);

            $manager->persist($achievement);
        }

        $manager->flush();
    }
}
