<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216102331 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add product lifecycle timestamps and scope SKU uniqueness to non-deleted products.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE products ADD created_at DATETIME(6) DEFAULT NULL, ADD updated_at DATETIME(6) DEFAULT NULL, ADD deleted_at DATETIME(6) DEFAULT NULL');
        $this->addSql('UPDATE products SET created_at = UTC_TIMESTAMP(6), updated_at = UTC_TIMESTAMP(6)');
        $this->addSql('ALTER TABLE products MODIFY created_at DATETIME(6) NOT NULL, MODIFY updated_at DATETIME(6) NOT NULL');
        $this->addSql('ALTER TABLE products DROP INDEX uniq_products_sku, ADD active_sku VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN sku ELSE NULL END) STORED, ADD UNIQUE KEY uniq_products_active_sku (active_sku)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Reverting would restore global SKU uniqueness, which reused SKUs can violate.');
    }
}
