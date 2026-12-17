<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217114133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop the product discounts table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP TABLE product_discounts');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The dropped product discounts cannot be restored.');
    }
}
