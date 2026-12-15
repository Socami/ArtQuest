<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215143500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The 9 temporary SVG avatars are replaced by 8 PNG drawings: existing users keep their number, avatar-9 falls back to the default one.';
    }

    public function up(Schema $schema): void
    {
        // avatar-1.svg … avatar-8.svg become avatar-1.png … avatar-8.png.
        $this->addSql("UPDATE `user` SET avatar = REPLACE(avatar, '.svg', '.png') WHERE avatar REGEXP '^avatar-[1-8]\\\\.svg$'");
        // avatar-9.svg, or any other value that is no longer accepted, gets the default avatar.
        $this->addSql("UPDATE `user` SET avatar = 'avatar-1.png' WHERE avatar NOT REGEXP '^avatar-[1-8]\\\\.png$'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE `user` SET avatar = REPLACE(avatar, '.png', '.svg') WHERE avatar REGEXP '^avatar-[1-8]\\\\.png$'");
    }
}
