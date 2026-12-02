<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202140600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create active categories for references already in use.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "INSERT INTO categories (id, name, reference, active)
            SELECT UUID(), references_in_use.reference, references_in_use.reference, 1
            FROM (
                SELECT category AS reference FROM products
                UNION
                SELECT category AS reference FROM product_discounts WHERE category IS NOT NULL
            ) AS references_in_use"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'DELETE FROM categories
            WHERE reference IN (
                SELECT category FROM products
                UNION
                SELECT category FROM product_discounts WHERE category IS NOT NULL
            )'
        );
    }
}
