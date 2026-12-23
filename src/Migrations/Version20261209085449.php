<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209085449 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE algerian_holiday (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, year INT NOT NULL, code VARCHAR(60) NOT NULL, name_fr VARCHAR(120) NOT NULL, name_en VARCHAR(120) NOT NULL, name_ar VARCHAR(120) NOT NULL, type VARCHAR(255) NOT NULL, day_number INT NOT NULL, INDEX IDX_209F96EBB827337 (year), UNIQUE INDEX UNIQ_209F96E77153098AA9E377A (code, date), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE page_visit (created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, page VARCHAR(255) NOT NULL, route VARCHAR(100) DEFAULT NULL, locale VARCHAR(5) DEFAULT NULL, ip_address VARCHAR(45) NOT NULL, browser VARCHAR(50) DEFAULT NULL, operating_system VARCHAR(50) DEFAULT NULL, user_agent LONGTEXT DEFAULT NULL, referrer VARCHAR(255) DEFAULT NULL, country VARCHAR(2) DEFAULT NULL, city VARCHAR(255) DEFAULT NULL, fai VARCHAR(255) DEFAULT NULL, visited_at DATETIME NOT NULL, INDEX IDX_25FF16EFEDA764E3 (visited_at), INDEX IDX_25FF16EF140AB620 (page), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE holiday_date DROP FOREIGN KEY `FK_C9686803830A3EC0`');
        $this->addSql('DROP TABLE holiday');
        $this->addSql('DROP TABLE holiday_date');
        $this->addSql('ALTER TABLE contact_message ADD updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE reset_password_request ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE user ADD updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE user_login ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE holiday (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(60) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, name_fr VARCHAR(120) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, name_en VARCHAR(120) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, name_ar VARCHAR(120) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, type VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, fixed_month INT DEFAULT NULL, fixed_day INT DEFAULT NULL, UNIQUE INDEX UNIQ_DC9AB23477153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_general_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE holiday_date (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, year INT NOT NULL, day_number INT NOT NULL, holiday_id INT NOT NULL, INDEX IDX_C9686803830A3EC0 (holiday_id), INDEX IDX_C9686803BB827337 (year), UNIQUE INDEX UNIQ_C9686803830A3EC0AA9E377A (holiday_id, date), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_general_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE holiday_date ADD CONSTRAINT `FK_C9686803830A3EC0` FOREIGN KEY (holiday_id) REFERENCES holiday (id) ON DELETE CASCADE');
        $this->addSql('DROP TABLE algerian_holiday');
        $this->addSql('DROP TABLE page_visit');
        $this->addSql('ALTER TABLE contact_message DROP updated_at');
        $this->addSql('ALTER TABLE reset_password_request DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE `user` DROP updated_at');
        $this->addSql('ALTER TABLE user_login DROP created_at, DROP updated_at');
    }
}
