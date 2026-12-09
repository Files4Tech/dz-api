<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209161124 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_call (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, method VARCHAR(10) NOT NULL, path VARCHAR(255) NOT NULL, status_code INT NOT NULL, service VARCHAR(50) DEFAULT NULL, duration INT DEFAULT NULL, ip_address VARCHAR(45) NOT NULL, user_agent VARCHAR(255) DEFAULT NULL, country VARCHAR(2) DEFAULT NULL, city VARCHAR(255) DEFAULT NULL, fai VARCHAR(255) DEFAULT NULL, called_at DATETIME NOT NULL, token_id INT DEFAULT NULL, member_id INT DEFAULT NULL, INDEX IDX_ED7959CD57EFE7D (called_at), INDEX IDX_ED7959CDE19D9AD2 (service), INDEX IDX_ED7959CD41DEE7B9 (token_id), INDEX IDX_ED7959CD7597D3FE (member_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE newsletter (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, subject VARCHAR(150) NOT NULL, content LONGTEXT NOT NULL, locale VARCHAR(2) DEFAULT NULL, sent_at DATETIME DEFAULT NULL, recipient_count INT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE newsletter_subscriber (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, locale VARCHAR(2) NOT NULL, token VARCHAR(64) NOT NULL, confirmed_at DATETIME DEFAULT NULL, unsubscribed_at DATETIME DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, UNIQUE INDEX UNIQ_401562C3E7927C74 (email), UNIQUE INDEX UNIQ_401562C35F37A13B (token), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_call ADD CONSTRAINT FK_ED7959CD41DEE7B9 FOREIGN KEY (token_id) REFERENCES api_token (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE api_call ADD CONSTRAINT FK_ED7959CD7597D3FE FOREIGN KEY (member_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE page_visit ADD download TINYINT NOT NULL, ADD member_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE page_visit ADD CONSTRAINT FK_25FF16EF7597D3FE FOREIGN KEY (member_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_25FF16EF7597D3FE ON page_visit (member_id)');
        $this->addSql('ALTER TABLE user_login ADD identifier VARCHAR(180) DEFAULT NULL, ADD country VARCHAR(2) DEFAULT NULL, ADD city VARCHAR(255) DEFAULT NULL, ADD fai VARCHAR(255) DEFAULT NULL, CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_48CA304887071935 ON user_login (logged_in_at)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_call DROP FOREIGN KEY FK_ED7959CD41DEE7B9');
        $this->addSql('ALTER TABLE api_call DROP FOREIGN KEY FK_ED7959CD7597D3FE');
        $this->addSql('DROP TABLE api_call');
        $this->addSql('DROP TABLE newsletter');
        $this->addSql('DROP TABLE newsletter_subscriber');
        $this->addSql('ALTER TABLE page_visit DROP FOREIGN KEY FK_25FF16EF7597D3FE');
        $this->addSql('DROP INDEX IDX_25FF16EF7597D3FE ON page_visit');
        $this->addSql('ALTER TABLE page_visit DROP download, DROP member_id');
        $this->addSql('DROP INDEX IDX_48CA304887071935 ON user_login');
        $this->addSql('ALTER TABLE user_login DROP identifier, DROP country, DROP city, DROP fai, CHANGE user_id user_id INT NOT NULL');
    }
}
