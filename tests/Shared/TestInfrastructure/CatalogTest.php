<?php

declare(strict_types=1);

namespace App\Tests\Shared\TestInfrastructure;

use Faker\Factory;
use PHPUnit\Framework\TestCase;

abstract class CatalogTest extends TestCase
{
    protected \Faker\Generator $faker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->faker = Factory::create('es_ES');
    }

}
