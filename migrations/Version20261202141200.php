<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202141200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop the legacy product category reference.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE products
            DROP INDEX idx_products_category,
            DROP COLUMN category'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE products
            ADD category VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin DEFAULT NULL'
        );
        $this->addSql(
            'UPDATE products
            INNER JOIN categories ON categories.id = products.category_id
            SET products.category = categories.reference'
        );
        $this->addSql(
            'ALTER TABLE products
            MODIFY category VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
            ADD INDEX idx_products_category (category)'
        );
    }
}
