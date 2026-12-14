<?php

namespace App\Enum;

enum AchievementType: string
{
    case ProjectsCompleted = 'projects_completed';
    case ProjectMinCategories = 'project_min_categories';
    case ProjectMinDeliverables = 'project_min_deliverables';
    case ProjectMaxDeliverables = 'project_max_deliverables';
    case DeliverablesTotal = 'deliverables_total';
    case BeforeDeadline = 'before_deadline';
    case EarlyDays = 'early_days';
    case ProjectMinDuration = 'project_min_duration';
    case GoldMedals = 'gold_medals';
    case RareReveal = 'rare_reveal';

    public function label(): string
    {
        return match ($this) {
            self::ProjectsCompleted => 'Projets terminés',
            self::ProjectMinCategories => 'Catégories minimum dans un projet',
            self::ProjectMinDeliverables => 'Livrables minimum dans un projet',
            self::ProjectMaxDeliverables => 'Livrables maximum dans un projet',
            self::DeliverablesTotal => 'Images livrées au total',
            self::BeforeDeadline => 'Projet terminé avant la deadline',
            self::EarlyDays => 'Jours d\'avance sur la deadline',
            self::ProjectMinDuration => 'Durée minimum d\'un projet (jours)',
            self::GoldMedals => 'Médailles d\'or',
            self::RareReveal => 'Trophée épique ou légendaire révélé',
        };
    }
}
