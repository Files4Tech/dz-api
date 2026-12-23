<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261210072336 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE algerian_commune ADD code VARCHAR(4) DEFAULT NULL, ADD slug VARCHAR(120) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3C719AB477153098 ON algerian_commune (code)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3C719AB4989D9B62 ON algerian_commune (slug)');
        $this->addSql('ALTER TABLE api_token ADD suspended_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_3C719AB477153098 ON algerian_commune');
        $this->addSql('DROP INDEX UNIQ_3C719AB4989D9B62 ON algerian_commune');
        $this->addSql('ALTER TABLE algerian_commune DROP code, DROP slug');
        $this->addSql('ALTER TABLE api_token DROP suspended_at');
    }
}
