<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * TECH-008: adds nullable provenance columns to the cartoon table
 * (image_source_url / image_license). Additive ALTER TABLE only: the 25
 * existing records keep every value and receive NULL for both columns.
 * Never edits migrations/Version20261204221227.php.
 */
final class Version20261205134000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add nullable image provenance columns (image_source_url, image_license) to cartoon';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cartoon ADD image_source_url VARCHAR(500) DEFAULT NULL');
        $this->addSql('ALTER TABLE cartoon ADD image_license VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__cartoon AS SELECT id, slug, title_fr, title_ru, release_year, image_path, generic_url, sort_order FROM cartoon');
        $this->addSql('DROP TABLE cartoon');
        $this->addSql('CREATE TABLE cartoon (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, slug VARCHAR(64) NOT NULL, title_fr VARCHAR(150) NOT NULL, title_ru VARCHAR(150) NOT NULL, release_year SMALLINT NOT NULL, image_path VARCHAR(255) NOT NULL, generic_url VARCHAR(500) NOT NULL, sort_order SMALLINT NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_883166B7989D9B62 ON cartoon (slug)');
        $this->addSql('INSERT INTO cartoon (id, slug, title_fr, title_ru, release_year, image_path, generic_url, sort_order) SELECT id, slug, title_fr, title_ru, release_year, image_path, generic_url, sort_order FROM __temp__cartoon');
        $this->addSql('DROP TABLE __temp__cartoon');
    }
}
