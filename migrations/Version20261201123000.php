<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201123000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the products table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE products (
                id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                sku VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
                name TEXT NOT NULL,
                category VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
                price BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY(id),
                UNIQUE KEY uniq_products_sku (sku),
                INDEX idx_products_category (category),
                CONSTRAINT chk_products_price CHECK (price > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE products');
    }
}
