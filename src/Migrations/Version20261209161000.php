<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the tables of the API tokens. No migration created them: the production database
 * already has them, so this migration does nothing there. On an empty database, such as the
 * test database, Version20261209161124 needs them for the foreign key of api_call.
 */
final class Version20261209161000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creates the api_service and api_token tables when they do not exist';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf($schema->hasTable('api_token'), 'The api_service and api_token tables already exist.');

        $this->addSql('CREATE TABLE api_service (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(50) NOT NULL, icon VARCHAR(50) NOT NULL, active TINYINT NOT NULL, position INT NOT NULL, UNIQUE INDEX UNIQ_API_SERVICE_SLUG (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE api_token (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, hint VARCHAR(12) NOT NULL, last_used_at DATETIME DEFAULT NULL, revoked_at DATETIME DEFAULT NULL, user_id INT NOT NULL, service_id INT NOT NULL, UNIQUE INDEX UNIQ_API_TOKEN_HASH (token_hash), INDEX IDX_API_TOKEN_USER (user_id), INDEX IDX_API_TOKEN_SERVICE (service_id), UNIQUE INDEX uniq_api_token_user_service (user_id, service_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_token ADD CONSTRAINT FK_API_TOKEN_USER FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_token ADD CONSTRAINT FK_API_TOKEN_SERVICE FOREIGN KEY (service_id) REFERENCES api_service (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE api_token DROP FOREIGN KEY FK_API_TOKEN_USER');
        $this->addSql('ALTER TABLE api_token DROP FOREIGN KEY FK_API_TOKEN_SERVICE');
        $this->addSql('DROP TABLE api_token');
        $this->addSql('DROP TABLE api_service');
    }
}
