<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * TECH-008: adds nullable provenance columns to the cartoon table
 * (image_source_url / image_license). Additive ALTER TABLE only: the 25
 * existing records keep every value and receive NULL for both columns.
 * The schema API keeps both directions portable across SQLite and MariaDB.
 */
final class Version20261205134000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add nullable image provenance columns (image_source_url, image_license) to cartoon';
    }

    public function up(Schema $schema): void
    {
        $cartoon = $schema->getTable('cartoon');
        $cartoon->addColumn('image_source_url', 'string', ['length' => 500, 'notnull' => false, 'default' => null]);
        $cartoon->addColumn('image_license', 'string', ['length' => 255, 'notnull' => false, 'default' => null]);
    }

    public function down(Schema $schema): void
    {
        $cartoon = $schema->getTable('cartoon');
        $cartoon->dropColumn('image_source_url');
        $cartoon->dropColumn('image_license');
    }
}
