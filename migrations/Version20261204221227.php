<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204221227 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the initial application schema using platform-portable Doctrine types';
    }

    public function up(Schema $schema): void
    {
        $partySession = $schema->createTable('party_session');
        $partySession->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $partySession->addColumn('code', Types::STRING, ['length' => 8]);
        $partySession->addColumn('host_token', Types::STRING, ['length' => 64]);
        $partySession->addColumn('status', Types::STRING, ['length' => 20]);
        $partySession->addColumn('current_cartoon_index', Types::SMALLINT);
        $partySession->addColumn('round_status', Types::STRING, ['length' => 20]);
        $partySession->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $partySession->addColumn('updated_at', Types::DATETIME_IMMUTABLE);
        $partySession->setPrimaryKey(['id']);
        $partySession->addUniqueIndex(['code'], 'UNIQ_C2B54AFF77153098');
        $partySession->addOption('engine', 'InnoDB');

        $cartoon = $schema->createTable('cartoon');
        $cartoon->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $cartoon->addColumn('slug', Types::STRING, ['length' => 64]);
        $cartoon->addColumn('title_fr', Types::STRING, ['length' => 150]);
        $cartoon->addColumn('title_ru', Types::STRING, ['length' => 150]);
        $cartoon->addColumn('release_year', Types::SMALLINT);
        $cartoon->addColumn('image_path', Types::STRING, ['length' => 255]);
        $cartoon->addColumn('generic_url', Types::STRING, ['length' => 500]);
        $cartoon->addColumn('sort_order', Types::SMALLINT);
        $cartoon->setPrimaryKey(['id']);
        $cartoon->addUniqueIndex(['slug'], 'UNIQ_883166B7989D9B62');
        $cartoon->addOption('engine', 'InnoDB');

        $participant = $schema->createTable('participant');
        $participant->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $participant->addColumn('nickname', Types::STRING, ['length' => 30]);
        $participant->addColumn('participant_token', Types::STRING, ['length' => 64]);
        $participant->addColumn('joined_at', Types::DATETIME_IMMUTABLE);
        $participant->addColumn('party_session_id', Types::INTEGER);
        $participant->setPrimaryKey(['id']);
        $participant->addUniqueIndex(['party_session_id', 'nickname'], 'uniq_session_nickname');
        $participant->addIndex(['party_session_id'], 'IDX_D79F6B1169441193');
        $participant->addForeignKeyConstraint(
            'party_session',
            ['party_session_id'],
            ['id'],
            ['onDelete' => 'CASCADE'],
            'FK_D79F6B1169441193',
        );
        $participant->addOption('engine', 'InnoDB');

        $vote = $schema->createTable('vote');
        $vote->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $vote->addColumn('tier_value', Types::SMALLINT);
        $vote->addColumn('voted_at', Types::DATETIME_IMMUTABLE);
        $vote->addColumn('party_session_id', Types::INTEGER);
        $vote->addColumn('participant_id', Types::INTEGER);
        $vote->addColumn('cartoon_id', Types::INTEGER);
        $vote->setPrimaryKey(['id']);
        $vote->addUniqueIndex(
            ['party_session_id', 'participant_id', 'cartoon_id'],
            'uniq_session_participant_cartoon',
        );
        $vote->addIndex(['party_session_id'], 'IDX_5A10856469441193');
        $vote->addIndex(['participant_id'], 'IDX_5A1085649D1C3019');
        $vote->addIndex(['cartoon_id'], 'IDX_5A108564C429E136');
        $vote->addForeignKeyConstraint(
            'party_session',
            ['party_session_id'],
            ['id'],
            ['onDelete' => 'CASCADE'],
            'FK_5A10856469441193',
        );
        $vote->addForeignKeyConstraint(
            'participant',
            ['participant_id'],
            ['id'],
            ['onDelete' => 'CASCADE'],
            'FK_5A1085649D1C3019',
        );
        $vote->addForeignKeyConstraint(
            'cartoon',
            ['cartoon_id'],
            ['id'],
            ['onDelete' => 'CASCADE'],
            'FK_5A108564C429E136',
        );
        $vote->addOption('engine', 'InnoDB');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('vote');
        $schema->dropTable('participant');
        $schema->dropTable('cartoon');
        $schema->dropTable('party_session');
    }
}
