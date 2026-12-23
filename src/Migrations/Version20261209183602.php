<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209183602 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_service RENAME INDEX uniq_api_service_slug TO UNIQ_CA3EEB5989D9B62');
        $this->addSql('ALTER TABLE api_token RENAME INDEX uniq_api_token_hash TO UNIQ_7BA2F5EBB3BC57DA');
        $this->addSql('ALTER TABLE api_token RENAME INDEX idx_api_token_user TO IDX_7BA2F5EBA76ED395');
        $this->addSql('ALTER TABLE api_token RENAME INDEX idx_api_token_service TO IDX_7BA2F5EBED5CA9E6');
        $this->addSql('ALTER TABLE user ADD verified_at DATETIME DEFAULT NULL, ADD locale VARCHAR(2) DEFAULT \'fr\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_service RENAME INDEX uniq_ca3eeb5989d9b62 TO UNIQ_API_SERVICE_SLUG');
        $this->addSql('ALTER TABLE api_token RENAME INDEX idx_7ba2f5ebed5ca9e6 TO IDX_API_TOKEN_SERVICE');
        $this->addSql('ALTER TABLE api_token RENAME INDEX idx_7ba2f5eba76ed395 TO IDX_API_TOKEN_USER');
        $this->addSql('ALTER TABLE api_token RENAME INDEX uniq_7ba2f5ebb3bc57da TO UNIQ_API_TOKEN_HASH');
        $this->addSql('ALTER TABLE `user` DROP verified_at, DROP locale');
    }
}
