<?php
/**
 * File: decorators/BaseProductCard.php
 * Part of the ProductCard Decorator example (see decorators/ProductCard.php).
 */
declare(strict_types=1);

final class BaseProductCard implements ProductCard
{
    public function __construct(private array $product)
    {
    }

    public function data(): array
    {
        return $this->product;
    }

    public function badges(): array
    {
        return [];
    }
}
