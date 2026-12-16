<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Exceptions;

use Catalog\Product\Domain\ValueObjects\ProductId;

final class ProductNotFoundByIdException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'Product with id %s does not exist.';

    public function __construct(ProductId $productId)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $productId->value()));
    }
}
