<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251004141058 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE event (title VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, type VARCHAR(50) NOT NULL, capacity INT NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, photos JSON DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, location_id INT NOT NULL, sport_id INT NOT NULL, organization_id INT NOT NULL, INDEX IDX_3BAE0AA764D218E (location_id), INDEX IDX_3BAE0AA7AC78BCF8 (sport_id), INDEX IDX_3BAE0AA732C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE event_participants (id INT AUTO_INCREMENT NOT NULL, event_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_9C7A7A6171F7E88B (event_id), INDEX IDX_9C7A7A61A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE location (name VARCHAR(150) NOT NULL, is_indoor TINYINT(1) NOT NULL, city VARCHAR(100) NOT NULL, street VARCHAR(150) NOT NULL, building_number VARCHAR(20) NOT NULL, room_number VARCHAR(20) DEFAULT NULL, description LONGTEXT DEFAULT NULL, opening_time TIME DEFAULT NULL, closing_time TIME DEFAULT NULL, capacity INT DEFAULT NULL, x NUMERIC(10, 8) DEFAULT NULL, y NUMERIC(11, 8) DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE login_attempt (email VARCHAR(150) NOT NULL, fail_count INT NOT NULL, last_attempt DATETIME NOT NULL, blocked_until DATETIME DEFAULT NULL, PRIMARY KEY(email)) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE organization (name VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, responsible_user_id INT NOT NULL, INDEX IDX_C1EE637CBDAD1998 (responsible_user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE sport (name VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, min_age INT DEFAULT NULL, max_age INT DEFAULT NULL, difficulty_level VARCHAR(50) DEFAULT NULL, is_team_sport TINYINT(1) NOT NULL, equipment LONGTEXT DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, UNIQUE INDEX UNIQ_1A85EFD25E237E06 (name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE user (email VARCHAR(100) NOT NULL, password_hash VARCHAR(150) NOT NULL, first_name VARCHAR(150) NOT NULL, last_name VARCHAR(150) NOT NULL, phone VARCHAR(50) DEFAULT NULL, role VARCHAR(50) NOT NULL, is_admin TINYINT(1) NOT NULL, photo VARCHAR(512) DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), UNIQUE INDEX UNIQ_8D93D649444F97DD (phone), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA764D218E FOREIGN KEY (location_id) REFERENCES location (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA7AC78BCF8 FOREIGN KEY (sport_id) REFERENCES sport (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA732C8A3DE FOREIGN KEY (organization_id) REFERENCES organization (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event_participants ADD CONSTRAINT FK_9C7A7A6171F7E88B FOREIGN KEY (event_id) REFERENCES event (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event_participants ADD CONSTRAINT FK_9C7A7A61A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE organization ADD CONSTRAINT FK_C1EE637CBDAD1998 FOREIGN KEY (responsible_user_id) REFERENCES user (id) ON DELETE RESTRICT
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE event DROP FOREIGN KEY FK_3BAE0AA764D218E
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event DROP FOREIGN KEY FK_3BAE0AA7AC78BCF8
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event DROP FOREIGN KEY FK_3BAE0AA732C8A3DE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event_participants DROP FOREIGN KEY FK_9C7A7A6171F7E88B
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE event_participants DROP FOREIGN KEY FK_9C7A7A61A76ED395
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE organization DROP FOREIGN KEY FK_C1EE637CBDAD1998
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE event
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE event_participants
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE location
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE login_attempt
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE organization
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE sport
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE user
        SQL);
    }
}
