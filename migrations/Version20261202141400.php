<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202141400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add category lifecycle timestamps and scope reference uniqueness to non-deleted categories.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE categories ADD created_at DATETIME(6) DEFAULT NULL, ADD updated_at DATETIME(6) DEFAULT NULL, ADD deleted_at DATETIME(6) DEFAULT NULL');
        $this->addSql('UPDATE categories SET created_at = UTC_TIMESTAMP(6), updated_at = UTC_TIMESTAMP(6)');
        $this->addSql('ALTER TABLE categories MODIFY created_at DATETIME(6) NOT NULL, MODIFY updated_at DATETIME(6) NOT NULL');
        $this->addSql('ALTER TABLE categories DROP INDEX uniq_categories_reference, ADD active_reference VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN reference ELSE NULL END) STORED, ADD UNIQUE KEY uniq_categories_active_reference (active_reference)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE categories DROP INDEX uniq_categories_active_reference, DROP COLUMN active_reference, ADD UNIQUE KEY uniq_categories_reference (reference)');
        $this->addSql('ALTER TABLE categories DROP COLUMN created_at, DROP COLUMN updated_at, DROP COLUMN deleted_at');
    }
}

