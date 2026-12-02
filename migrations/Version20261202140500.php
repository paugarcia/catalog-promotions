<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202140500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the categories table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE categories (
                id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                name TEXT NOT NULL,
                reference VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
                active TINYINT(1) NOT NULL,
                PRIMARY KEY(id),
                UNIQUE KEY uniq_categories_reference (reference),
                CONSTRAINT chk_categories_active CHECK (active IN (0, 1))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE categories');
    }
}
