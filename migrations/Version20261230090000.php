<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ultimo giorno elaborato per i movimenti ricorrenti';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE movimento_ricorrente ADD COLUMN ultima_elaborazione DATE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE movimento_ricorrente DROP COLUMN ultima_elaborazione');
    }
}
