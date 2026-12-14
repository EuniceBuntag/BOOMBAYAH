<?php
/**
 * File: decorators/PickupOnlyBadge.php
 * Part of the ProductCard Decorator example (see decorators/ProductCard.php).
 */
declare(strict_types=1);

final class PickupOnlyBadge extends ProductCardDecorator
{
    protected function badge(array $p): ?array
    {
        return empty($p['allow_delivery']) ? ['label' => 'Pickup only', 'tone' => 'info', 'rank' => 9] : null;
    }
}
