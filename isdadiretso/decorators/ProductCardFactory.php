<?php
/**
 * File: decorators/ProductCardFactory.php
 * Part of the ProductCard Decorator example (see decorators/ProductCard.php).
 */
declare(strict_types=1);

final class ProductCardFactory
{
    public static function wrap(array $product): ProductCard
    {
        return new PickupOnlyBadge(new AvailableBadge(new LowStockBadge(new ClosingSoonBadge(new SoldOutBadge(new BaseProductCard($product))))));
    }

    /** The single most important status badge (shown on the card image, as in the Figma catalog). */
    public static function primary(ProductCard $card): ?array
    {
        $b = array_filter($card->badges(), fn ($x) => ($x['rank'] ?? 9) < 9);
        usort($b, fn ($x, $y) => ($x['rank'] ?? 9) <=> ($y['rank'] ?? 9));
        return $b[0] ?? null;
    }
}
