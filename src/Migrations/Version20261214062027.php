<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214062027 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE algerian_postal_code (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, code VARCHAR(5) NOT NULL, places JSON NOT NULL, UNIQUE INDEX UNIQ_9E0489B77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE algerian_postal_code_algerian_commune (algerian_postal_code_id INT NOT NULL, algerian_commune_id INT NOT NULL, INDEX IDX_72658A22FADB55D (algerian_postal_code_id), INDEX IDX_72658A228BAB0FA (algerian_commune_id), PRIMARY KEY (algerian_postal_code_id, algerian_commune_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE algerian_postal_code_algerian_commune ADD CONSTRAINT FK_72658A22FADB55D FOREIGN KEY (algerian_postal_code_id) REFERENCES algerian_postal_code (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE algerian_postal_code_algerian_commune ADD CONSTRAINT FK_72658A228BAB0FA FOREIGN KEY (algerian_commune_id) REFERENCES algerian_commune (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE algerian_postal_code_algerian_commune DROP FOREIGN KEY FK_72658A22FADB55D');
        $this->addSql('ALTER TABLE algerian_postal_code_algerian_commune DROP FOREIGN KEY FK_72658A228BAB0FA');
        $this->addSql('DROP TABLE algerian_postal_code');
        $this->addSql('DROP TABLE algerian_postal_code_algerian_commune');
    }
}
