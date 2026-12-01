<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201123100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the product discounts table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE product_discounts (
                id INT UNSIGNED AUTO_INCREMENT NOT NULL,
                percentage TINYINT UNSIGNED NOT NULL,
                sku VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin DEFAULT NULL,
                category VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin DEFAULT NULL,
                PRIMARY KEY(id),
                CONSTRAINT chk_product_discounts_percentage CHECK (percentage BETWEEN 1 AND 100),
                CONSTRAINT chk_product_discounts_target CHECK (sku IS NOT NULL OR category IS NOT NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_bin'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE product_discounts');
    }
}
