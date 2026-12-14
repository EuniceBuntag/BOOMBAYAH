<?php
/**
 * File: decorators/ProductCardDecorator.php
 * Part of the ProductCard Decorator example (see decorators/ProductCard.php).
 */
declare(strict_types=1);

abstract class ProductCardDecorator implements ProductCard
{
    public function __construct(protected ProductCard $inner)
    {
    }

    public function data(): array
    {
        return $this->inner->data();
    }

    public function badges(): array
    {
        $own = $this->badge($this->inner->data());
        return $own ? array_merge($this->inner->badges(), [$own]) : $this->inner->badges();
    }

    abstract protected function badge(array $p): ?array;
}
