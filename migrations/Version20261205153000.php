<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * TECH-013: adds nullable YouTube video reference columns to the cartoon
 * table (youtube_video_id / youtube_video_status). Additive ALTER TABLE
 * written with the Schema API for SQLite (tests) / MariaDB (Hostinger)
 * portability. The 25 existing records keep every value and receive NULL
 * for both columns. Never edits migrations/Version20261204221227.php or
 * migrations/Version20261205134000.php.
 */
final class Version20261205153000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add nullable YouTube video reference columns (youtube_video_id, youtube_video_status) to cartoon';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->getTable('cartoon');
        $table->addColumn('youtube_video_id', 'string', ['length' => 16, 'notnull' => false, 'default' => null]);
        $table->addColumn('youtube_video_status', 'string', ['length' => 32, 'notnull' => false, 'default' => null]);
    }

    public function down(Schema $schema): void
    {
        $table = $schema->getTable('cartoon');
        $table->dropColumn('youtube_video_id');
        $table->dropColumn('youtube_video_status');
    }
}
