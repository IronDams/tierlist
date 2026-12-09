<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Catalogue revision: add Cartoon active status and immutable
 * PartySession ordered snapshot IDs. Existing parties are snapshotted
 * before any later seed run changes active membership.
 */
final class Version20261209100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add active cartoon status and snapshot every existing party catalog';
    }

    public function up(Schema $schema): void
    {
        $cartoon = $schema->getTable('cartoon');
        $cartoon->addColumn('is_active', 'boolean', ['default' => true, 'notnull' => true]);

        $party = $schema->getTable('party_session');
        $party->addColumn('catalog_snapshot_ids', 'text', ['notnull' => false, 'default' => null]);
    }

    public function postUp(Schema $schema): void
    {
        $ids = $this->connection->fetchFirstColumn(
            'SELECT id FROM cartoon ORDER BY sort_order ASC, id ASC',
        );
        $json = json_encode(array_map('intval', $ids), JSON_THROW_ON_ERROR);

        foreach ($this->connection->fetchFirstColumn('SELECT id FROM party_session') as $partyId) {
            $this->connection->update(
                'party_session',
                ['catalog_snapshot_ids' => $json],
                ['id' => (int) $partyId],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->write('WARNING: This rollback removes active-status and party snapshot columns.');
        $this->write('WARNING: Use a verified database backup after any party/vote/catalog change; the down path is not a full data rollback.');

        $schema->getTable('party_session')->dropColumn('catalog_snapshot_ids');
        $schema->getTable('cartoon')->dropColumn('is_active');
    }
}
