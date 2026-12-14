<?php
/**
 * File: decorators/ProductCard.php
 *
 * DESIGN PATTERN: Decorator (structural) - second example.
 * A catalog card starts as BaseProductCard (plain product data). Small
 * decorators each add ONE badge (sold out, closing soon, limited stock,
 * available, pickup only) without changing the product class or the view template:
 *
 *   $card = ProductCardFactory::wrap($product);
 *   $card->badges();   // e.g. [['label' => 'Limited stock', 'tone' => 'warning', 'rank' => 3]]
 */
declare(strict_types=1);

interface ProductCard
{
    public function data(): array;

    /** @return array<int,array{label:string,tone:string}> */
    public function badges(): array;
}
