<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201123200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Load the example products and discounts.';
    }

    public function up(Schema $schema): void
    {
        $products = [
            ['10000000-0000-4000-8000-000000000001', '000001', 'BV Lean leather ankle boots', 'boots', 89000],
            ['10000000-0000-4000-8000-000000000002', '000002', 'BV Lean leather ankle boots', 'boots', 99000],
            ['10000000-0000-4000-8000-000000000003', '000003', 'Ashlington leather ankle boots', 'boots', 89000],
            ['10000000-0000-4000-8000-000000000004', '000004', 'Naima embellished suede sandals', 'sandals', 79500],
            ['10000000-0000-4000-8000-000000000005', '000005', 'Nathane leather sneakers', 'sneakers', 59000],
        ];

        foreach ($products as $product) {
            $this->addSql(
                'INSERT INTO products (id, sku, name, category, price) VALUES (?, ?, ?, ?, ?)',
                $product
            );
        }

        $this->addSql(
            'INSERT INTO product_discounts (id, percentage, sku, category) VALUES (?, ?, ?, ?)',
            [1, 30, null, 'boots']
        );
        $this->addSql(
            'INSERT INTO product_discounts (id, percentage, sku, category) VALUES (?, ?, ?, ?)',
            [2, 15, '000003', null]
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM products WHERE id IN (?, ?, ?, ?, ?)', [
            '10000000-0000-4000-8000-000000000001',
            '10000000-0000-4000-8000-000000000002',
            '10000000-0000-4000-8000-000000000003',
            '10000000-0000-4000-8000-000000000004',
            '10000000-0000-4000-8000-000000000005',
        ]);
        $this->addSql('DELETE FROM product_discounts WHERE id IN (?, ?)', [1, 2]);
    }
}
