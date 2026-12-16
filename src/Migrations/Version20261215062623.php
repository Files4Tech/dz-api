<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261215062623 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE sent_email (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, sent_at DATETIME NOT NULL, subject VARCHAR(998) NOT NULL, from_email VARCHAR(255) NOT NULL, from_name VARCHAR(255) DEFAULT NULL, reply_to VARCHAR(255) DEFAULT NULL, template VARCHAR(150) DEFAULT NULL, html_body LONGTEXT DEFAULT NULL, text_body LONGTEXT DEFAULT NULL, failed TINYINT NOT NULL, INDEX IDX_E92EE5FC96E4F388 (sent_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE sent_email_recipient (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(255) NOT NULL, name VARCHAR(255) DEFAULT NULL, type VARCHAR(3) NOT NULL, status VARCHAR(10) NOT NULL, error LONGTEXT DEFAULT NULL, sent_email_id INT NOT NULL, INDEX IDX_258D6147E7927C74 (email), INDEX IDX_258D61472540450B (sent_email_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE sent_email_recipient ADD CONSTRAINT FK_258D61472540450B FOREIGN KEY (sent_email_id) REFERENCES sent_email (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE sent_email_recipient DROP FOREIGN KEY FK_258D61472540450B');
        $this->addSql('DROP TABLE sent_email');
        $this->addSql('DROP TABLE sent_email_recipient');
    }
}
