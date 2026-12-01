<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Services;

use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\ProductPriceSummary;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductPriceDiscountPercentage;
use Catalog\Shared\Domain\ValueObjects\Currency;

final readonly class MatchProductsDiscountsService
{
    /**
     * @param array<string, Product> $products
     * @param list<ProductDiscount> $discounts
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
    public function __invoke(array $products, array $discounts): array
    {
        return array_map(
            function (Product $product) use ($discounts): array {
                return [
                    'productId' => $product->productId()->value(),
                    'sku' => $product->productSku()->value(),
                    'name' => $product->productName()->value(),
                    'category' => $product->productCategory()->value(),
                    'price' => $this->matchProductBestDiscount($product, $discounts)->toArray(),
                ];
            },
            $products
        );
    }

    /**
     * @param Product $product
     * @param list<ProductDiscount> $discounts
     */
    private function matchProductBestDiscount(Product $product, array $discounts): ProductPriceSummary
    {
        $originalPriceValue = $product->productPrice()->value();
        $bestPrice = $originalPriceValue;
        $bestDiscount = null;

        foreach ($discounts as $discount) {
            if (!$this->discountAppliesTo($product, $discount)) {
                continue;
            }

            $discountedPrice = (int) round(
                $originalPriceValue * (1 - $discount->discountPercentage()->value() / 100)
            );

            if ($discountedPrice < $bestPrice) {
                $bestPrice = $discountedPrice;
                $bestDiscount = (string) $discount->discountPercentage();
            }
        }

        return ProductPriceSummary::create(
            $product->productPrice(),
            new ProductPrice($bestPrice),
            Currency::Eur,
            $bestDiscount !== null ? new ProductPriceDiscountPercentage($bestDiscount) : null
        );
    }

    private function discountAppliesTo(Product $product, ProductDiscount $discount): bool
    {
        $skuMatches = $discount->productSku() !== null
            && $discount->productSku()->value() === $product->productSku()->value();
        $categoryMatches = $discount->productCategory() !== null
            && $discount->productCategory()->value() === $product->productCategory()->value();

        return $skuMatches || $categoryMatches;
    }
}
