<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209141741 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE algerian_commune (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, name_fr VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, name_ar VARCHAR(100) NOT NULL, wilaya_id INT NOT NULL, UNIQUE INDEX UNIQ_3C719AB4DC89F5B625B3548 (wilaya_id, name_fr), INDEX IDX_3C719AB4DC89F5B6 (wilaya_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE algerian_wilaya (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, code VARCHAR(2) NOT NULL, name_fr VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, name_ar VARCHAR(100) NOT NULL, area DOUBLE PRECISION DEFAULT NULL, population INT DEFAULT NULL, population_year INT DEFAULT NULL, chef_lieu_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_E7BF6CD677153098 (code), INDEX IDX_E7BF6CD6AD611528 (chef_lieu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE algerian_commune ADD CONSTRAINT FK_3C719AB4DC89F5B6 FOREIGN KEY (wilaya_id) REFERENCES algerian_wilaya (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE algerian_wilaya ADD CONSTRAINT FK_E7BF6CD6AD611528 FOREIGN KEY (chef_lieu_id) REFERENCES algerian_commune (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE algerian_commune DROP FOREIGN KEY FK_3C719AB4DC89F5B6');
        $this->addSql('ALTER TABLE algerian_wilaya DROP FOREIGN KEY FK_E7BF6CD6AD611528');
        $this->addSql('DROP TABLE algerian_commune');
        $this->addSql('DROP TABLE algerian_wilaya');
    }
}
