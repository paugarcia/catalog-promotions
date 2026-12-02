<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202141000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Verify the backfill and constrain product category IDs.';
    }

    public function up(Schema $schema): void
    {
        $unmappedProductCount = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM products WHERE category_id IS NULL'
        );
        $this->abortIf(
            $unmappedProductCount !== 0 && $unmappedProductCount !== '0',
            'Some products do not have a matching category ID.'
        );

        $unmappedDiscountCount = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM product_discounts
            WHERE category IS NOT NULL AND category_id IS NULL'
        );
        $this->abortIf(
            $unmappedDiscountCount !== 0 && $unmappedDiscountCount !== '0',
            'Some category discounts do not have a matching category ID.'
        );

        $this->addSql(
            'ALTER TABLE products
            MODIFY category_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            ADD INDEX idx_products_category_id (category_id),
            ADD CONSTRAINT fk_products_category
                FOREIGN KEY (category_id) REFERENCES categories (id)'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE products
            DROP FOREIGN KEY fk_products_category,
            DROP INDEX idx_products_category_id,
            MODIFY category_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL'
        );
    }
}
