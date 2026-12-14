<?php
/**
 * File: decorators/AvailableBadge.php
 * Part of the ProductCard Decorator example: "Available" when open for pre-order.
 */
declare(strict_types=1);

final class AvailableBadge extends ProductCardDecorator
{
    protected function badge(array $p): ?array
    {
        return !empty($p['next_available_date']) ? ['label' => 'Available', 'tone' => 'success', 'rank' => 4] : null;
    }
}
