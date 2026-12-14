<?php

namespace App\Tests\Service;

use App\Entity\Deliverable;
use App\Entity\DeliverableCategory;
use App\Entity\Medal;
use App\Entity\Project;
use App\Repository\MedalRepository;
use App\Service\MedalService;
use PHPUnit\Framework\TestCase;

class MedalServiceTest extends TestCase
{
    public function testScoreAddsDeliverablesAndDaysUntilDeadline(): void
    {
        $project = $this->createProject('2026-11-01 15:30', '2026-11-20', 5);

        $service = new MedalService($this->createStub(MedalRepository::class));

        // 5 deliverables + 19 days. The time of creation does not count.
        $this->assertSame(24, $service->calculateScore($project));
    }

    public function testAwardSetsTheMedalOfTheScore(): void
    {
        $silver = (new Medal())->setName('Argent')->setMinScore(10)->setColor('#C0C0C0');
        $repository = $this->createMock(MedalRepository::class);
        $repository->expects($this->once())->method('findOneForScore')->with(12)->willReturn($silver);

        $project = $this->createProject('2026-11-01', '2026-11-11', 2);
        $medal = (new MedalService($repository))->award($project);

        $this->assertSame($silver, $medal);
        $this->assertSame($silver, $project->getMedal());
    }

    private function createProject(string $createdAt, string $deadline, int $deliverables): Project
    {
        $category = (new DeliverableCategory())->setName('Croquis')->setExpectedCount($deliverables);
        for ($i = 0; $i < $deliverables; ++$i) {
            $category->addDeliverable((new Deliverable())->setImageFile('image.png'));
        }

        return (new Project())
            ->setName('Test')
            ->setCreatedAt(new \DateTimeImmutable($createdAt))
            ->setDeadline(new \DateTimeImmutable($deadline))
            ->addCategory($category);
    }
}
