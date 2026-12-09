<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Category\Application\Commands\DeleteCategory\DeleteCategoryApplicationService;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Category\Infrastructure\Persistence\Doctrine\CategoryDoctrineRepository;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Services\MatchProductsDiscountsService;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Product\Infrastructure\Persistence\Doctrine\ProductDiscountDoctrineRepository;
use Catalog\Product\Infrastructure\Persistence\Doctrine\ProductDoctrineRepository;
use Catalog\Shared\Infrastructure\Persistence\Doctrine\DoctrineTransactionManager;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class CategoryHistoryTest extends TestCase
{
    public function testDiscountStillMatchesSkuAfterItsCategoryIsDeleted(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $deletedCategoryId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $productCategoryId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $productId = new ProductId('b0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $productSku = new ProductSku('history-' . bin2hex(random_bytes(6)));
        $categoryRepository = new CategoryDoctrineRepository($connection);
        $productRepository = new ProductDoctrineRepository($connection);
        $discountRepository = new ProductDiscountDoctrineRepository($connection);

        try {
            $categoryRepository->save(Category::create($deletedCategoryId, new CategoryName('Historical'), new CategoryReference('history-' . bin2hex(random_bytes(6))), new CategoryActive(false)));
            $productCategory = Category::create($productCategoryId, new CategoryName('Current'), new CategoryReference('history-' . bin2hex(random_bytes(6))), new CategoryActive(true));
            $categoryRepository->save($productCategory);
            $product = Product::create($productId, $productSku, new ProductName('Product'), $productCategoryId, new ProductPrice(100));
            $productRepository->save($product);
            $discountRepository->save(ProductDiscount::create(new DiscountPercentage(10), $productSku, $deletedCategoryId));
            $categoryDiscount = ProductDiscount::create(new DiscountPercentage(5), null, $productCategoryId);
            $discountRepository->save($categoryDiscount);
            self::assertTrue($categoryRepository->update($productCategory->update($productCategory->categoryName(), $productCategory->categoryReference(), new CategoryActive(false))));
            self::assertSame($productCategoryId->value(), $productRepository->getById($productId)?->categoryId()->value());
            $categoryPrices = (new MatchProductsDiscountsService())([$productSku->value() => $product], [$categoryDiscount]);
            self::assertSame(95, $categoryPrices[$productSku->value()]['price']['final']);

            (new DeleteCategoryApplicationService($categoryRepository, $productRepository, new DoctrineTransactionManager($connection)))->delete($deletedCategoryId->value());

            $prices = (new MatchProductsDiscountsService())([$productSku->value() => $product], $discountRepository->getAll());
            self::assertSame(90, $prices[$productSku->value()]['price']['final']);
            self::assertNull($categoryRepository->getById($deletedCategoryId));
        } finally {
            $connection->delete('product_discounts', ['sku' => $productSku->value()]);
            $connection->delete('product_discounts', ['category_id' => $productCategoryId->value()]);
            $connection->delete('products', ['id' => $productId->value()]);
            $connection->delete('categories', ['id' => $deletedCategoryId->value()]);
            $connection->delete('categories', ['id' => $productCategoryId->value()]);
            $kernel->shutdown();
        }
    }
}

