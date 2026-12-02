<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202140800 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add a nullable category ID to product discounts.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE product_discounts
            ADD category_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product_discounts DROP COLUMN category_id');
    }
}
