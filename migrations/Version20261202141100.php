<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202141100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Constrain product discount category IDs.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE product_discounts
            DROP CHECK chk_product_discounts_target,
            ADD INDEX idx_product_discounts_category_id (category_id),
            ADD CONSTRAINT fk_product_discounts_category
                FOREIGN KEY (category_id) REFERENCES categories (id),
            ADD CONSTRAINT chk_product_discounts_target
                CHECK (sku IS NOT NULL OR category_id IS NOT NULL)'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE product_discounts
            DROP CHECK chk_product_discounts_target,
            DROP FOREIGN KEY fk_product_discounts_category,
            DROP INDEX idx_product_discounts_category_id,
            ADD CONSTRAINT chk_product_discounts_target
                CHECK (sku IS NOT NULL OR category IS NOT NULL)'
        );
    }
}
