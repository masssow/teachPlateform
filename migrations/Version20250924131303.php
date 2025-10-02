<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250924131303 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE availability_slot 
        CHANGE start_at start_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
        CHANGE end_at   end_at   DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'");
    }

    public function down(Schema $schema): void
    {
        // Retour sans commentaires (si tu veux un down propre)
        $this->addSql("ALTER TABLE availability_slot 
        CHANGE start_at start_at DATETIME NOT NULL,
        CHANGE end_at   end_at   DATETIME NOT NULL");
    }
}
