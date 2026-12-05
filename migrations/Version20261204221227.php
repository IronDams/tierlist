<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204221227 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cartoon (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, slug VARCHAR(64) NOT NULL, title_fr VARCHAR(150) NOT NULL, title_ru VARCHAR(150) NOT NULL, release_year SMALLINT NOT NULL, image_path VARCHAR(255) NOT NULL, generic_url VARCHAR(500) NOT NULL, sort_order SMALLINT NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_883166B7989D9B62 ON cartoon (slug)');
        $this->addSql('CREATE TABLE participant (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nickname VARCHAR(30) NOT NULL, participant_token VARCHAR(64) NOT NULL, joined_at DATETIME NOT NULL, party_session_id INTEGER NOT NULL, CONSTRAINT FK_D79F6B1169441193 FOREIGN KEY (party_session_id) REFERENCES party_session (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_session_nickname ON participant (party_session_id, nickname)');
        $this->addSql('CREATE INDEX IDX_D79F6B1169441193 ON participant (party_session_id)');
        $this->addSql('CREATE TABLE party_session (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, code VARCHAR(8) NOT NULL, host_token VARCHAR(64) NOT NULL, status VARCHAR(20) NOT NULL, current_cartoon_index SMALLINT NOT NULL, round_status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C2B54AFF77153098 ON party_session (code)');
        $this->addSql('CREATE TABLE vote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, tier_value SMALLINT NOT NULL, voted_at DATETIME NOT NULL, party_session_id INTEGER NOT NULL, participant_id INTEGER NOT NULL, cartoon_id INTEGER NOT NULL, CONSTRAINT FK_5A10856469441193 FOREIGN KEY (party_session_id) REFERENCES party_session (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_5A1085649D1C3019 FOREIGN KEY (participant_id) REFERENCES participant (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_5A108564C429E136 FOREIGN KEY (cartoon_id) REFERENCES cartoon (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_session_participant_cartoon ON vote (party_session_id, participant_id, cartoon_id)');
        $this->addSql('CREATE INDEX IDX_5A10856469441193 ON vote (party_session_id)');
        $this->addSql('CREATE INDEX IDX_5A1085649D1C3019 ON vote (participant_id)');
        $this->addSql('CREATE INDEX IDX_5A108564C429E136 ON vote (cartoon_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE cartoon');
        $this->addSql('DROP TABLE participant');
        $this->addSql('DROP TABLE party_session');
        $this->addSql('DROP TABLE vote');
    }
}
