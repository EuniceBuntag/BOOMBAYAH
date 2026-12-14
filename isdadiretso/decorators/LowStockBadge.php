<?php
/**
 * File: decorators/LowStockBadge.php
 * Part of the ProductCard Decorator example (see decorators/ProductCard.php).
 */
declare(strict_types=1);

final class LowStockBadge extends ProductCardDecorator
{
    protected function badge(array $p): ?array
    {
        $q = (float) ($p['open_quantity'] ?? 0);
        return ($q > 0 && $q <= 10) ? ['label' => 'Limited stock', 'tone' => 'warning', 'rank' => 3] : null;
    }
}
