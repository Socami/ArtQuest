<?php

namespace App\Tests\Service;

use App\Entity\Achievement;
use App\Entity\Deliverable;
use App\Entity\DeliverableCategory;
use App\Entity\Medal;
use App\Entity\Project;
use App\Entity\Trophy;
use App\Entity\User;
use App\Entity\UserTrophy;
use App\Enum\AchievementType;
use App\Enum\Rarity;
use App\Repository\AchievementRepository;
use App\Repository\MedalRepository;
use App\Service\AchievementProgressService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AchievementProgressServiceTest extends TestCase
{
    private Medal $silver;
    private Medal $gold;

    protected function setUp(): void
    {
        $this->silver = (new Medal())->setName('Argent')->setMinScore(10)->setColor('#C0C0C0');
        $this->gold = (new Medal())->setName('Or')->setMinScore(25)->setColor('#FFC93C');
    }

    /**
     * @return iterable<string, array{AchievementType, int, int, int}>
     */
    public static function provideAchievements(): iterable
    {
        // The user has 2 completed projects and 1 in progress, see createUser().
        yield 'projets terminés' => [AchievementType::ProjectsCompleted, 5, 2, 5];
        yield 'catégories : le plus grand projet' => [AchievementType::ProjectMinCategories, 3, 3, 3];
        yield 'livrables : le plus grand projet' => [AchievementType::ProjectMinDeliverables, 10, 6, 10];
        yield 'minimaliste : un projet de 2 livrables suffit' => [AchievementType::ProjectMaxDeliverables, 2, 1, 1];
        yield 'images au total, projet en cours compris' => [AchievementType::DeliverablesTotal, 20, 10, 20];
        yield 'avant la deadline' => [AchievementType::BeforeDeadline, 1, 1, 1];
        yield 'jours d\'avance : le meilleur projet' => [AchievementType::EarlyDays, 7, 9, 7];
        yield 'durée : le plus long projet' => [AchievementType::ProjectMinDuration, 30, 40, 30];
        yield 'médailles d\'or' => [AchievementType::GoldMedals, 1, 1, 1];
        yield 'épique ou légendaire révélé' => [AchievementType::RareReveal, 1, 1, 1];
    }

    #[DataProvider('provideAchievements')]
    public function testProgress(AchievementType $type, int $goal, int $value, int $target): void
    {
        $achievement = (new Achievement())->setName('Test')->setDescription('Test')->setType($type)->setGoal($goal);

        $progress = $this->createService()->getProgress($this->createUser(), $achievement);

        $this->assertSame($value, $progress->value);
        $this->assertSame($target, $progress->target);
    }

    public function testClaimedAchievementIsNotClaimableTwice(): void
    {
        $achievement = (new Achievement())->setName('Premier coup de crayon')->setDescription('Test')->setType(AchievementType::ProjectsCompleted)->setGoal(1);
        $user = $this->createUser();
        $service = $this->createService();

        $this->assertTrue($service->getProgress($user, $achievement)->isClaimable());

        $user->addAchievement($achievement);
        $progress = $service->getProgress($user, $achievement);
        $this->assertFalse($progress->isClaimable());
        $this->assertSame(100, $progress->getPercent());
    }

    public function testShownValueStaysBelowTarget(): void
    {
        $achievement = (new Achievement())->setName('Test')->setDescription('Test')->setType(AchievementType::ProjectMinDuration)->setGoal(30);

        $progress = $this->createService()->getProgress($this->createUser(), $achievement);

        $this->assertSame(30, $progress->getShownValue());
    }

    private function createService(): AchievementProgressService
    {
        $medalRepository = $this->createStub(MedalRepository::class);
        $medalRepository->method('findOneBy')->willReturn($this->gold);

        return new AchievementProgressService($this->createStub(AchievementRepository::class), $medalRepository);
    }

    private function createUser(): User
    {
        $user = (new User())->setPseudo('joe');

        // 3 categories, 6 deliverables, 40 days, completed 9 days before the deadline, gold.
        $user->addProject($this->createProject([2, 2, 2], '2026-01-01', '2026-02-19', '2026-02-10')->setMedal($this->gold));
        // 1 category, 2 deliverables, completed 2 days after the deadline, silver.
        $user->addProject($this->createProject([2], '2026-03-01', '2026-03-10', '2026-03-12')->setMedal($this->silver));
        // In progress: 2 deliverables.
        $user->addProject($this->createProject([2], '2026-04-01', '2026-05-01', null));

        $epic = (new Trophy())->setName('Muse endormie')->setTitle('Inspiré')->setRarity(Rarity::Epic)->setImage('a.svg');
        $legendary = (new Trophy())->setName('Plume du phénix')->setTitle('Légende vivante')->setRarity(Rarity::Legendary)->setImage('b.svg');
        $user->addUserTrophy((new UserTrophy())->setTrophy($epic)->setRevealed(true));
        // Not scratched yet: does not count.
        $user->addUserTrophy((new UserTrophy())->setTrophy($legendary));

        return $user;
    }

    /**
     * @param list<int> $deliverablesByCategory
     */
    private function createProject(array $deliverablesByCategory, string $createdAt, string $deadline, ?string $completedAt): Project
    {
        $project = (new Project())
            ->setName('Projet')
            ->setCreatedAt(new \DateTimeImmutable($createdAt))
            ->setDeadline(new \DateTimeImmutable($deadline))
            ->setCompletedAt(null === $completedAt ? null : new \DateTimeImmutable($completedAt.' 18:00'));

        foreach ($deliverablesByCategory as $count) {
            $category = (new DeliverableCategory())->setName('Catégorie')->setExpectedCount($count);
            for ($i = 0; $i < $count; ++$i) {
                $category->addDeliverable((new Deliverable())->setImageFile('image.png'));
            }
            $project->addCategory($category);
        }

        return $project;
    }
}
