<?php
/**
 * File: decorators/SoldOutBadge.php
 * Part of the ProductCard Decorator example (see decorators/ProductCard.php).
 */
declare(strict_types=1);

final class SoldOutBadge extends ProductCardDecorator
{
    protected function badge(array $p): ?array
    {
        return empty($p['next_available_date']) ? ['label' => 'Sold out', 'tone' => 'muted', 'rank' => 1] : null;
    }
}
