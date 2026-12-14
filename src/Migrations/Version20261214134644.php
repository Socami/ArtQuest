<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214134644 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The avatar of a user is one of the 9 predefined avatars, avatar-1.svg by default.';
    }

    public function up(Schema $schema): void
    {
        // The existing users have no avatar, or a value that is no longer accepted: they get the default one.
        $this->addSql("UPDATE `user` SET avatar = 'avatar-1.svg' WHERE avatar IS NULL OR avatar NOT REGEXP '^avatar-[1-9]\\\\.svg$'");
        $this->addSql('ALTER TABLE `user` CHANGE avatar avatar VARCHAR(30) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` CHANGE avatar avatar VARCHAR(255) DEFAULT NULL');
    }
}
