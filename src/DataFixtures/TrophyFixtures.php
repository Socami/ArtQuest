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
        // Name, title, rarity, drawing in images/trophies (Joe's names), reference.
        $trophies = [
            ['Crayon émoussé', 'Gribouilleur', Rarity::Common, 'base_bronze.png', self::DULL_PENCIL],
            ['Gomme fidèle', 'Perfectionniste', Rarity::Common, 'base_silver.png', null],
            ['Tasse de café froid', 'Noctambule', Rarity::Common, 'base_gold.png', null],
            ['Tablette lumineuse', 'Artiste numérique', Rarity::Rare, 'mid_bronze.png', null],
            ['Pinceau d\'argent', 'Coloriste', Rarity::Rare, 'mid_silver.png', self::SILVER_BRUSH],
            ['Palette arc-en-ciel', 'Maître des couleurs', Rarity::Rare, 'mid_gold.png', null],
            ['Muse endormie', 'Inspiré', Rarity::Epic, 'legend_bronze.png', null],
            ['Chevalet de cristal', 'Virtuose', Rarity::Epic, 'legend_silver.png', null],
            ['Plume du phénix', 'Légende vivante', Rarity::Legendary, 'legend_gold.png', null],
        ];

        foreach ($trophies as [$name, $title, $rarity, $drawing, $reference]) {
            // Each trophy gets its own copy of its drawing, so replacing one image in the admin keeps the others.
            $fileName = $this->slugger->slug($name)->lower().'.png';
            $this->filesystem->copy(__DIR__.'/images/trophies/'.$drawing, $this->trophyDir.'/'.$fileName, true);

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
