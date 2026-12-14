<?php

namespace App\DataFixtures;

use App\Entity\Deliverable;
use App\Entity\DeliverableCategory;
use App\Entity\Project;
use App\Entity\Trophy;
use App\Entity\User;
use App\Entity\UserTrophy;
use App\Service\MedalService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture implements DependentFixtureInterface
{
    private const DEMO_IMAGE_COUNT = 6;

    private int $imageIndex = 0;

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly MedalService $medalService,
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%/public/uploads')]
        private readonly string $uploadDir,
    ) {
    }

    public function getDependencies(): array
    {
        return [MedalFixtures::class, TrophyFixtures::class, AchievementFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $admin = $this->createUser('admin', 'admin', ['ROLE_ADMIN']);
        $manager->persist($admin);

        $joe = $this->createUser('joe', 'joe')->setAvatar('avatar-4.svg');
        // Enough for one pull, to show it during the demo.
        $joe->addPoints(30);
        $manager->persist($joe);

        // Completed project: 5 deliverables + 19 days between creation and deadline = score 24, so silver.
        $poster = $this->createProject($manager, $joe, 'Affiche du festival d\'été', '-45 days', '-26 days', [
            ['Esquisses', 3, 3],
            ['Versions finales', 2, 2],
        ]);
        $poster->setCompletedAt(new \DateTimeImmutable('-30 days'));
        $this->medalService->award($poster);
        $manager->persist($poster);

        $silverBrush = $this->getReference(TrophyFixtures::SILVER_BRUSH, Trophy::class);
        $trophy = (new UserTrophy())
            ->setTrophy($silverBrush)
            ->setProject($poster)
            ->setObtainedAt(new \DateTimeImmutable('-30 days'))
            ->setRevealed(true)
            ->setShowcased(true);
        $joe->addUserTrophy($trophy);
        $joe->setDisplayedTitleTrophy($silverBrush);
        $manager->persist($trophy);

        // In progress: some categories are not complete.
        $manager->persist($this->createProject($manager, $joe, 'Illustrations du conte', '-10 days', '+20 days', [
            ['Personnages', 4, 2],
            ['Décors', 3, 1],
        ]));

        // Every category is complete: ready to be completed during the demo.
        $manager->persist($this->createProject($manager, $joe, 'Série de portraits', '-5 days', '+10 days', [
            ['Portraits', 2, 2],
        ]));

        $manager->flush();
    }

    /**
     * @param list<string> $roles
     */
    private function createUser(string $pseudo, string $plainPassword, array $roles = []): User
    {
        $user = (new User())
            ->setPseudo($pseudo)
            ->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        return $user;
    }

    /**
     * @param list<array{string, int, int}> $categories name, expected count, uploaded count
     */
    private function createProject(ObjectManager $manager, User $owner, string $name, string $createdAt, string $deadline, array $categories): Project
    {
        $createdAt = new \DateTimeImmutable($createdAt);

        $project = (new Project())
            ->setName($name)
            ->setCreatedAt($createdAt)
            ->setDeadline(new \DateTimeImmutable($deadline)->setTime(0, 0));
        $owner->addProject($project);

        foreach ($categories as [$categoryName, $expectedCount, $uploadedCount]) {
            $category = (new DeliverableCategory())
                ->setName($categoryName)
                ->setExpectedCount($expectedCount);
            $project->addCategory($category);

            for ($i = 0; $i < $uploadedCount; ++$i) {
                $deliverable = (new Deliverable())
                    ->setImageFile($this->copyDemoImage())
                    ->setUploadedAt($createdAt->modify('+'.($i + 1).' days'));
                $category->addDeliverable($deliverable);
                $manager->persist($deliverable);
            }
        }

        return $project;
    }

    /**
     * Copies a demo image to a new file in public/uploads, so that deleting a deliverable deletes only its own file.
     */
    private function copyDemoImage(): string
    {
        $source = __DIR__.'/images/oeuvre-'.($this->imageIndex % self::DEMO_IMAGE_COUNT + 1).'.svg';
        $fileName = sprintf('demo-%02d.svg', ++$this->imageIndex);
        $this->filesystem->copy($source, $this->uploadDir.'/'.$fileName, true);

        return $fileName;
    }
}
