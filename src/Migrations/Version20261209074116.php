<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209074116 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE holiday (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(60) NOT NULL, name_fr VARCHAR(120) NOT NULL, name_en VARCHAR(120) NOT NULL, name_ar VARCHAR(120) NOT NULL, type VARCHAR(255) NOT NULL, fixed_month INT DEFAULT NULL, fixed_day INT DEFAULT NULL, UNIQUE INDEX UNIQ_DC9AB23477153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE holiday_date (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, year INT NOT NULL, day_number INT NOT NULL, holiday_id INT NOT NULL, INDEX IDX_C9686803BB827337 (year), UNIQUE INDEX UNIQ_C9686803830A3EC0AA9E377A (holiday_id, date), INDEX IDX_C9686803830A3EC0 (holiday_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE holiday_date ADD CONSTRAINT FK_C9686803830A3EC0 FOREIGN KEY (holiday_id) REFERENCES holiday (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE holiday_date DROP FOREIGN KEY FK_C9686803830A3EC0');
        $this->addSql('DROP TABLE holiday');
        $this->addSql('DROP TABLE holiday_date');
    }
}
