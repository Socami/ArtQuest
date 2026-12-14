<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214132357 extends AbstractMigration
{
    /**
     * Points of the achievements of the fixtures, by difficulty. Other achievements get 10.
     */
    private const POINTS = [
        'Premier coup de crayon' => 10,
        'Ça devient une habitude' => 25,
        'Atelier en surchauffe' => 50,
        'Touche-à-tout' => 10,
        'Grand chantier' => 25,
        'Série' => 25,
        'Œuvre monumentale' => 50,
        'Minimaliste' => 10,
        'Mains actives' => 10,
        'Machine à créer' => 50,
        'Pile à l\'heure' => 10,
        'En avance' => 25,
        'Marathon' => 25,
        'Doré' => 25,
        'Collectionneur d\'or' => 50,
        'Chanceux' => 25,
    ];

    public function getDescription(): string
    {
        return 'Add the points of the achievements and the point balance of the users.';
    }

    public function up(Schema $schema): void
    {
        // The existing rows get 0, then the achievements get their points.
        $this->addSql('ALTER TABLE achievement ADD points INT NOT NULL');
        $this->addSql('ALTER TABLE `user` ADD points INT NOT NULL');

        foreach (self::POINTS as $name => $points) {
            $this->addSql('UPDATE achievement SET points = :points WHERE name = :name', ['points' => $points, 'name' => $name]);
        }
        $this->addSql('UPDATE achievement SET points = 10 WHERE points = 0');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE achievement DROP points');
        $this->addSql('ALTER TABLE `user` DROP points');
    }
}
