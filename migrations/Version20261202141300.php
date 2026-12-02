<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202141300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop the legacy product discount category reference.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product_discounts DROP COLUMN category');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE product_discounts
            ADD category VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin DEFAULT NULL'
        );
        $this->addSql(
            'UPDATE product_discounts
            INNER JOIN categories ON categories.id = product_discounts.category_id
            SET product_discounts.category = categories.reference'
        );
    }
}
