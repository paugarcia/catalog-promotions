<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202140900 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Backfill category IDs while retaining the legacy references.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'UPDATE products
            INNER JOIN categories ON categories.reference = products.category
            SET products.category_id = categories.id'
        );
        $this->addSql(
            'UPDATE product_discounts
            INNER JOIN categories ON categories.reference = product_discounts.category
            SET product_discounts.category_id = categories.id
            WHERE product_discounts.category IS NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE products SET category_id = NULL');
        $this->addSql('UPDATE product_discounts SET category_id = NULL');
    }
}
