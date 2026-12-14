<?php
/**
 * File: core/helpers.php
 * Small global helper functions used by the views.
 * (Loaded explicitly by bootstrap.php - not a class.)
 */
declare(strict_types=1);

/** Escape any value for safe HTML output (XSS protection). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Peso amount, e.g. ₱1,250.00 */
function peso(mixed $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/** Quantity without useless decimals: 2.00 -> 2, 1.50 -> 1.5 */
function qty(mixed $q): string
{
    return rtrim(rtrim(number_format((float) $q, 2, '.', ''), '0'), '.');
}

/** Link to a web page: url('product', ['id' => 3]) => index.php?page=product&id=3 */
function url(string $page = 'home', array $params = []): string
{
    $q = http_build_query(array_merge(['page' => $page], $params));
    return 'index.php?' . $q;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return e($path) . '?v=' . $v;
}

function fmt_date(?string $date, string $format = 'M j, Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

function fmt_time(?string $time): string
{
    return $time ? date('g:i A', strtotime($time)) : '';
}

/** Human labels for statuses used across the UI */
function status_label(string $status): string
{
    return [
        'pending' => 'Pending', 'seller_confirmed' => 'Confirmed', 'seller_rejected' => 'Rejected',
        'preparing' => 'Preparing', 'ready_for_pickup' => 'Ready for Pickup', 'out_for_delivery' => 'Out for Delivery',
        'completed' => 'Completed', 'cancelled' => 'Cancelled', 'unassigned' => 'Unassigned', 'assigned' => 'Assigned',
        'picked_up' => 'Picked Up', 'delivered' => 'Delivered', 'failed' => 'Failed Attempt', 'paid' => 'Paid',
        'refunded' => 'Refunded', 'active' => 'Active', 'archived' => 'Archived', 'pending_review' => 'Pending Review',
        'blocked' => 'Blocked', 'verified' => 'Verified', 'rejected' => 'Rejected', 'open' => 'Open',
        'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed',
        'cash_on_delivery' => 'Cash on Delivery', 'cash_pickup' => 'Cash on Pickup',
        'simulated_gateway' => 'Online (Sandbox)', 'online_gateway' => 'Online Payment',
        'customer' => 'Consumer', 'seller' => 'Seller', 'delivery' => 'Delivery', 'admin' => 'Admin',
    ][$status] ?? ucwords(str_replace('_', ' ', $status));
}

function status_badge(string $status): string
{
    $tone = match ($status) {
        'completed', 'delivered', 'paid', 'active', 'verified', 'resolved' => 'success',
        'seller_rejected', 'cancelled', 'failed', 'blocked', 'rejected', 'refunded' => 'danger',
        'out_for_delivery', 'picked_up', 'ready_for_pickup', 'in_progress', 'assigned' => 'info',
        'preparing', 'seller_confirmed' => 'teal',
        default => 'warning',
    };
    return '<span class="badge badge-' . $tone . '">' . e(status_label($status)) . '</span>';
}

function product_image(?string $path): string
{
    return e($path ?: 'assets/img/placeholder.png');
}

/** Inline SVG icon (stroke icons drawn for this project). */
function icon(string $name, int $size = 18): string
{
    static $paths = [
        'fish'    => '<path d="M2 12c3-5 8-7 13-5 2 .8 4 2.5 5 5-1 2.5-3 4.2-5 5-5 2-10 0-13-5z"/><path d="M2 12 0 8v8z"/><circle cx="16" cy="11" r="1"/>',
        'cart'    => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11l2-8H6.5"/>',
        'box'     => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'bell'    => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M13.7 20a2 2 0 0 1-3.4 0"/>',
        'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c2.4.6 4 2.3 4 5.2"/>',
        'grid'    => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'truck'   => '<path d="M1 4h13v11H1zM14 8h4l4 4v3h-8z"/><circle cx="5.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'chart'   => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'help'    => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.7M12 17h.01"/>',
        'list'    => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'cog'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'logout'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'map'     => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'phone'   => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
        'check'   => '<path d="M20 6 9 17l-5-5"/>',
        'x'       => '<path d="M18 6 6 18M6 6l12 12"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'edit'    => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'archive' => '<path d="M21 8v13H3V8M1 3h22v5H1zM10 12h4"/>',
        'calendar'=> '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'wave'    => '<path d="M2 12c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2M2 17c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'store'   => '<path d="M3 9l1.5-5h15L21 9M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0zM5 13v8h14v-8"/>',
        'menu'    => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'cash'    => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
        'trash'   => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        'send'    => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'refresh' => '<path d="M21 12a9 9 0 0 1-15.5 6.2L3 16M3 12a9 9 0 0 1 15.5-6.2L21 8M21 3v5h-5M3 21v-5h5"/>',
        'sun'     => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'download'=> '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'filter'  => '<path d="M3 5h18l-7 8v6l-4-2v-4z"/>',
        'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'alert'   => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'anchor'  => '<circle cx="12" cy="5" r="2.5"/><path d="M12 7.5V21M5 13a7 7 0 0 0 14 0M8 11h8"/>',
        'eye'     => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        'id'      => '<rect x="2" y="4" width="20" height="16" rx="2"/><circle cx="8.5" cy="11" r="2.2"/><path d="M5 17c.6-2 2-3 3.5-3s2.9 1 3.5 3M14 9h5M14 13h5"/>',
        'card'    => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'pin'     => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'route'   => '<circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="5" r="2.5"/><path d="M8.5 19H15a3.5 3.5 0 0 0 0-7H9a3.5 3.5 0 0 1 0-7h6.5"/>',
        'zap'     => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'calendar-alt' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h.01M12 14h.01M16 14h.01"/>',
    ];
    $p = $paths[$name] ?? $paths['help'];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Preparation option labels (product details, cart, orders). */
function prep_label(?string $p, bool $long = false): string
{
    $map = [
        'whole'   => ['Whole / Live', 'Kept fresh on ice'],
        'cleaned' => ['Cleaned & Gutted', 'Gills and guts removed'],
        'sliced'  => ['Sliced / Halved', 'Cut for easy cooking'],
    ];
    $v = $map[$p ?? 'whole'] ?? $map['whole'];
    return $long ? $v[1] : $v[0];
}

/** "Today", "Tomorrow", or "Mon, Dec 14" (+ optional time). */
function day_label(?string $dt, bool $withTime = false): string
{
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    $d = date('Y-m-d', $ts);
    $label = $d === date('Y-m-d') ? 'Today' : ($d === date('Y-m-d', strtotime('+1 day')) ? 'Tomorrow' : ($d === date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : date('D, M j', $ts)));
    return $withTime ? $label . ', ' . date('g:i A', $ts) : $label;
}

/** Initials for avatars: "Maria Santos" -> "MS" */
function initials(?string $name): string
{
    $parts = array_values(array_filter(explode(' ', (string) $name), fn ($w) => preg_match('/^\p{L}/u', $w)));
    return strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($parts, 0, 2)))) ?: '?';
}

/** Time-of-day greeting. */
function greeting(): string
{
    $h = (int) date('G');
    return $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
}
