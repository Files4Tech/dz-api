<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261210064755 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE algerian_daira (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, code VARCHAR(4) DEFAULT NULL, slug VARCHAR(120) DEFAULT NULL, name_fr VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, name_ar VARCHAR(100) NOT NULL, wilaya_id INT NOT NULL, UNIQUE INDEX UNIQ_9E977FDB77153098 (code), UNIQUE INDEX UNIQ_9E977FDB989D9B62 (slug), UNIQUE INDEX UNIQ_9E977FDBDC89F5B625B3548 (wilaya_id, name_fr), INDEX IDX_9E977FDBDC89F5B6 (wilaya_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE algerian_daira ADD CONSTRAINT FK_9E977FDBDC89F5B6 FOREIGN KEY (wilaya_id) REFERENCES algerian_wilaya (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE algerian_commune ADD daira_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE algerian_commune ADD CONSTRAINT FK_3C719AB4AA315700 FOREIGN KEY (daira_id) REFERENCES algerian_daira (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_3C719AB4AA315700 ON algerian_commune (daira_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE algerian_daira DROP FOREIGN KEY FK_9E977FDBDC89F5B6');
        $this->addSql('DROP TABLE algerian_daira');
        $this->addSql('ALTER TABLE algerian_commune DROP FOREIGN KEY FK_3C719AB4AA315700');
        $this->addSql('DROP INDEX IDX_3C719AB4AA315700 ON algerian_commune');
        $this->addSql('ALTER TABLE algerian_commune DROP daira_id');
    }
}
