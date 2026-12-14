<?php
/**
 * File: decorators/ClosingSoonBadge.php
 * Part of the ProductCard Decorator example: "Closing soon" when the next
 * pre-order deadline is within 12 hours.
 */
declare(strict_types=1);

final class ClosingSoonBadge extends ProductCardDecorator
{
    protected function badge(array $p): ?array
    {
        $d = $p['next_deadline'] ?? null;
        return ($d && strtotime($d) - time() <= 12 * 3600) ? ['label' => 'Closing soon', 'tone' => 'danger', 'rank' => 2] : null;
    }
}
