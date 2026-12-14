<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214110314 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE achievement (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, description LONGTEXT NOT NULL, type VARCHAR(30) NOT NULL, goal INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE deliverable (id INT AUTO_INCREMENT NOT NULL, image_file VARCHAR(255) NOT NULL, uploaded_at DATETIME NOT NULL, category_id INT NOT NULL, INDEX IDX_A17DA44112469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE deliverable_category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, expected_count INT NOT NULL, project_id INT NOT NULL, INDEX IDX_909DD133166D1F9C (project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE medal (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(50) NOT NULL, min_score INT NOT NULL, color VARCHAR(7) NOT NULL, UNIQUE INDEX UNIQ_DC4457B9566B841B (min_score), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, deadline DATE NOT NULL, created_at DATETIME NOT NULL, completed_at DATETIME DEFAULT NULL, owner_id INT NOT NULL, medal_id INT DEFAULT NULL, INDEX IDX_2FB3D0EE7E3C61F9 (owner_id), INDEX IDX_2FB3D0EE28854E69 (medal_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE trophy (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, rarity VARCHAR(20) NOT NULL, title VARCHAR(50) NOT NULL, image VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, pseudo VARCHAR(50) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) DEFAULT NULL, avatar VARCHAR(255) DEFAULT NULL, discord_id VARCHAR(50) DEFAULT NULL, displayed_title_trophy_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_8D93D64986CC499D (pseudo), UNIQUE INDEX UNIQ_8D93D64943349DE (discord_id), INDEX IDX_8D93D64977DF9C24 (displayed_title_trophy_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_achievement (user_id INT NOT NULL, achievement_id INT NOT NULL, INDEX IDX_3F68B664A76ED395 (user_id), INDEX IDX_3F68B664B3EC99FE (achievement_id), PRIMARY KEY (user_id, achievement_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_trophy (id INT AUTO_INCREMENT NOT NULL, obtained_at DATETIME NOT NULL, revealed TINYINT NOT NULL, showcased TINYINT NOT NULL, user_id INT NOT NULL, trophy_id INT NOT NULL, project_id INT DEFAULT NULL, INDEX IDX_7478E1D4A76ED395 (user_id), INDEX IDX_7478E1D4F59AEEEF (trophy_id), INDEX IDX_7478E1D4166D1F9C (project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE deliverable ADD CONSTRAINT FK_A17DA44112469DE2 FOREIGN KEY (category_id) REFERENCES deliverable_category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deliverable_category ADD CONSTRAINT FK_909DD133166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE7E3C61F9 FOREIGN KEY (owner_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE28854E69 FOREIGN KEY (medal_id) REFERENCES medal (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `user` ADD CONSTRAINT FK_8D93D64977DF9C24 FOREIGN KEY (displayed_title_trophy_id) REFERENCES trophy (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE user_achievement ADD CONSTRAINT FK_3F68B664A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_achievement ADD CONSTRAINT FK_3F68B664B3EC99FE FOREIGN KEY (achievement_id) REFERENCES achievement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_trophy ADD CONSTRAINT FK_7478E1D4A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_trophy ADD CONSTRAINT FK_7478E1D4F59AEEEF FOREIGN KEY (trophy_id) REFERENCES trophy (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_trophy ADD CONSTRAINT FK_7478E1D4166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deliverable DROP FOREIGN KEY FK_A17DA44112469DE2');
        $this->addSql('ALTER TABLE deliverable_category DROP FOREIGN KEY FK_909DD133166D1F9C');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE7E3C61F9');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE28854E69');
        $this->addSql('ALTER TABLE `user` DROP FOREIGN KEY FK_8D93D64977DF9C24');
        $this->addSql('ALTER TABLE user_achievement DROP FOREIGN KEY FK_3F68B664A76ED395');
        $this->addSql('ALTER TABLE user_achievement DROP FOREIGN KEY FK_3F68B664B3EC99FE');
        $this->addSql('ALTER TABLE user_trophy DROP FOREIGN KEY FK_7478E1D4A76ED395');
        $this->addSql('ALTER TABLE user_trophy DROP FOREIGN KEY FK_7478E1D4F59AEEEF');
        $this->addSql('ALTER TABLE user_trophy DROP FOREIGN KEY FK_7478E1D4166D1F9C');
        $this->addSql('DROP TABLE achievement');
        $this->addSql('DROP TABLE deliverable');
        $this->addSql('DROP TABLE deliverable_category');
        $this->addSql('DROP TABLE medal');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE trophy');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE user_achievement');
        $this->addSql('DROP TABLE user_trophy');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
