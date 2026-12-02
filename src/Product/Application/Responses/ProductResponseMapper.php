<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Responses;

use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Product\Domain\Product;

final readonly class ProductResponseMapper
{
    public function __construct(private CategoryRepository $categoryRepository)
    {
    }

    /**
     * @return array{productId: string, sku: string, name: string, category: string, price: int}
     */
    public function mapProduct(Product $product): array
    {
        return [
            'productId' => $product->productId()->value(),
            'sku' => $product->productSku()->value(),
            'name' => $product->productName()->value(),
            'category' => $this->getCategoryReference($product->categoryId()),
            'price' => $product->productPrice()->value(),
        ];
    }

    /**
     * @param array<string, array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     categoryId: string,
     *     price: array{
     *         original: int,
     *         final: int,
     *         currency: string,
     *         discount_percentage: string|null
     *     }
     * }> $products
     * @return array<string, array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     category: string,
     *     price: array{
     *         original: int,
     *         final: int,
     *         currency: string,
     *         discount_percentage: string|null
     *     }
     * }>
     */
    public function mapProductsWithDiscounts(array $products): array
    {
        $categoryReferences = [];

        foreach ($this->categoryRepository->getAll() as $category) {
            $categoryReferences[$category->categoryId()->value()] = $category->categoryReference()->value();
        }

        return array_map(
            fn (array $productData): array => $this->mapProductWithDiscounts($productData, $categoryReferences),
            $products
        );
    }

    private function getCategoryReference(CategoryId $categoryId): string
    {
        $category = $this->categoryRepository->getById($categoryId);

        if ($category === null) {
            throw new \UnexpectedValueException(
                sprintf('Product references missing category id %s.', $categoryId->value())
            );
        }

        return $category->categoryReference()->value();
    }

    /**
     * @param array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     categoryId: string,
     *     price: array{
     *         original: int,
     *         final: int,
     *         currency: string,
     *         discount_percentage: string|null
     *     }
     * } $productData
     * @param array<string, string> $categoryReferences
     * @return array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     category: string,
     *     price: array{
     *         original: int,
     *         final: int,
     *         currency: string,
     *         discount_percentage: string|null
     *     }
     * }
     */
    private function mapProductWithDiscounts(array $productData, array $categoryReferences): array
    {
        $categoryId = new CategoryId($productData['categoryId']);
        $categoryReference = $categoryReferences[$categoryId->value()] ?? null;

        if ($categoryReference === null) {
            throw new \UnexpectedValueException(
                sprintf('Product references missing category id %s.', $categoryId->value())
            );
        }

        return [
            'productId' => $productData['productId'],
            'sku' => $productData['sku'],
            'name' => $productData['name'],
            'category' => $categoryReference,
            'price' => $productData['price'],
        ];
    }
}
