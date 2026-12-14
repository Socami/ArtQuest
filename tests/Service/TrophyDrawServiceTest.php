<?php

namespace App\Tests\Service;

use App\Entity\Medal;
use App\Entity\Trophy;
use App\Entity\User;
use App\Enum\Rarity;
use App\Exception\NotEnoughPointsException;
use App\Repository\MedalRepository;
use App\Repository\TrophyRepository;
use App\Service\TrophyDrawService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

class TrophyDrawServiceTest extends TestCase
{
    private const DRAWS = 20_000;

    private Medal $bronze;
    private Medal $silver;
    private Medal $gold;

    protected function setUp(): void
    {
        $this->bronze = (new Medal())->setName('Bronze')->setMinScore(0)->setColor('#CD7F32');
        $this->silver = (new Medal())->setName('Argent')->setMinScore(10)->setColor('#C0C0C0');
        $this->gold = (new Medal())->setName('Or')->setMinScore(25)->setColor('#FFC93C');
    }

    /**
     * @return iterable<string, array{string, array<string, int>}>
     */
    public static function provideWeights(): iterable
    {
        yield 'bronze' => ['bronze', ['common' => 70, 'rare' => 25, 'epic' => 5, 'legendary' => 0]];
        yield 'silver' => ['silver', ['common' => 45, 'rare' => 35, 'epic' => 15, 'legendary' => 5]];
        yield 'gold' => ['gold', ['common' => 20, 'rare' => 40, 'epic' => 28, 'legendary' => 12]];
    }

    /**
     * @param array<string, int> $expected percentages from CLAUDE.md
     */
    #[DataProvider('provideWeights')]
    public function testRarityFollowsTheWeightsOfTheMedal(string $medal, array $expected): void
    {
        $service = $this->createService([]);

        $counts = array_fill_keys(array_keys($expected), 0);
        for ($i = 0; $i < self::DRAWS; ++$i) {
            ++$counts[$service->drawRarity($this->{$medal})->value];
        }

        foreach ($expected as $rarity => $percent) {
            $this->assertEqualsWithDelta($percent, $counts[$rarity] * 100 / self::DRAWS, 1.5, $rarity);
        }
        if (0 === $expected['legendary']) {
            $this->assertSame(0, $counts['legendary'], 'A bronze medal never gives a legendary trophy.');
        }
    }

    public function testRenamedMedalKeepsTheWeightsOfItsRank(): void
    {
        $this->gold->setName('Platine');
        $service = $this->createService([]);

        $legendary = 0;
        for ($i = 0; $i < self::DRAWS; ++$i) {
            $legendary += Rarity::Legendary === $service->drawRarity($this->gold) ? 1 : 0;
        }

        $this->assertEqualsWithDelta(12, $legendary * 100 / self::DRAWS, 1.5);
    }

    public function testDrawTakesALowerRarityWhenNoTrophyHasTheDrawnOne(): void
    {
        $common = (new Trophy())->setName('Crayon émoussé')->setTitle('Gribouilleur')->setRarity(Rarity::Common)->setImage('a.svg');
        $service = $this->createService([$common]);

        $this->assertSame($common, $service->drawTrophy(Rarity::Legendary));
        $this->assertSame($common, $service->drawTrophy(Rarity::Rare));
    }

    public function testPullFollowsItsOwnWeights(): void
    {
        $service = $this->createService([]);

        $counts = array_fill_keys(['common', 'rare', 'epic', 'legendary'], 0);
        for ($i = 0; $i < self::DRAWS; ++$i) {
            ++$counts[$service->drawPullRarity()->value];
        }

        foreach (['common' => 50, 'rare' => 30, 'epic' => 15, 'legendary' => 5] as $rarity => $percent) {
            $this->assertEqualsWithDelta($percent, $counts[$rarity] * 100 / self::DRAWS, 1.5, $rarity);
        }
    }

    public function testPullSpendsPointsAndGivesAHiddenTrophy(): void
    {
        $trophy = (new Trophy())->setName('Crayon émoussé')->setTitle('Gribouilleur')->setRarity(Rarity::Common)->setImage('a.svg');
        $user = (new User())->setPseudo('joe')->addPoints(45);

        $userTrophy = $this->createService([$trophy])->pull($user);

        $this->assertSame(45 - TrophyDrawService::PULL_COST, $user->getPoints());
        $this->assertSame($trophy, $userTrophy->getTrophy());
        $this->assertFalse($userTrophy->isRevealed());
        $this->assertNull($userTrophy->getProject());
        $this->assertTrue($user->getUserTrophies()->contains($userTrophy));
    }

    public function testPullWithoutEnoughPointsGivesNothing(): void
    {
        $user = (new User())->setPseudo('joe')->addPoints(TrophyDrawService::PULL_COST - 1);

        try {
            $this->createService([])->pull($user);
            $this->fail('The pull must be refused.');
        } catch (NotEnoughPointsException $e) {
            $this->assertSame(TrophyDrawService::PULL_COST, $e->cost);
        }

        $this->assertSame(TrophyDrawService::PULL_COST - 1, $user->getPoints());
        $this->assertCount(0, $user->getUserTrophies());
    }

    /**
     * @param list<Trophy> $trophies
     */
    private function createService(array $trophies): TrophyDrawService
    {
        $medalRepository = $this->createStub(MedalRepository::class);
        $medalRepository->method('findBy')->willReturn([$this->bronze, $this->silver, $this->gold]);

        $trophyRepository = $this->createStub(TrophyRepository::class);
        $trophyRepository->method('findBy')->willReturnCallback(
            static fn (array $criteria): array => array_values(array_filter($trophies, static fn (Trophy $t): bool => $t->getRarity() === $criteria['rarity'])),
        );
        $trophyRepository->method('findAll')->willReturn($trophies);

        return new TrophyDrawService(
            $medalRepository,
            $trophyRepository,
            $this->createStub(EntityManagerInterface::class),
            new Randomizer(new Mt19937(42)),
        );
    }
}
