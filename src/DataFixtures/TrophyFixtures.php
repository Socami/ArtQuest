<?php

namespace App\DataFixtures;

use App\Entity\Trophy;
use App\Enum\Rarity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\String\Slugger\SluggerInterface;

class TrophyFixtures extends Fixture
{
    public const SILVER_BRUSH = 'trophy-silver-brush';
    public const DULL_PENCIL = 'trophy-dull-pencil';

    public function __construct(
        private readonly SluggerInterface $slugger,
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%/public/uploads/trophies')]
        private readonly string $trophyDir,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $trophies = [
            ['Crayon émoussé', 'Gribouilleur', Rarity::Common, self::DULL_PENCIL],
            ['Gomme fidèle', 'Perfectionniste', Rarity::Common, null],
            ['Tasse de café froid', 'Noctambule', Rarity::Common, null],
            ['Carnet de croquis', 'Esquisseur', Rarity::Common, null],
            ['Pinceau d\'argent', 'Coloriste', Rarity::Rare, self::SILVER_BRUSH],
            ['Palette arc-en-ciel', 'Maître des couleurs', Rarity::Rare, null],
            ['Tablette lumineuse', 'Artiste numérique', Rarity::Rare, null],
            ['Chevalet de cristal', 'Virtuose', Rarity::Epic, null],
            ['Muse endormie', 'Inspiré', Rarity::Epic, null],
            ['Plume du phénix', 'Légende vivante', Rarity::Legendary, null],
        ];

        foreach ($trophies as [$name, $title, $rarity, $reference]) {
            // Each trophy gets its own copy of the placeholder, so replacing one image in the admin keeps the others.
            $fileName = $this->slugger->slug($name)->lower().'.svg';
            $this->filesystem->copy(__DIR__.'/images/trophy.svg', $this->trophyDir.'/'.$fileName, true);

            $trophy = (new Trophy())
                ->setName($name)
                ->setTitle($title)
                ->setRarity($rarity)
                ->setImage($fileName);

            $manager->persist($trophy);
            if (null !== $reference) {
                $this->addReference($reference, $trophy);
            }
        }

        $manager->flush();
    }
}
