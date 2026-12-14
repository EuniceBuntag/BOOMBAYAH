<?php
/**
 * File: database/generate_demo_orders.php
 * Adds realistic DEMO orders (fictional) so dashboards, charts and reports
 * have data during presentations. Run automatically by
 * tests/reset_database.php, or on its own:
 *
 *   C:\xampp\php\php.exe database\generate_demo_orders.php
 *
 * 1. History (last 12 days): completed / cancelled / rejected orders written
 *    with past timestamps, matching past availability rows.
 * 2. Today's live orders: created through the REAL services (checkout,
 *    state machines, observers), in every status from Pending to Out for
 *    Delivery, so the demo can continue each workflow.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command line only.');
}
require_once dirname(__DIR__) . '/bootstrap.php';

$db = Database::connection();
mt_srand(20261212); // repeatable demo data
$users = new UserRepository();
$orders = new OrderRepository();
$avail = new AvailabilityRepository();

$consumers = [7, 8, 9];
$riderPids = array_map('intval', $db->query('SELECT id FROM delivery_personnel ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
$products = $db->query("SELECT p.*, sp.pickup_latitude, sp.pickup_longitude FROM products p JOIN seller_profiles sp ON sp.user_id = p.seller_id
                        WHERE p.status = 'active'")->fetchAll();
$bySeller = [];
foreach ($products as $p) {
    $bySeller[(int) $p['seller_id']][] = $p;
}
$slots = Settings::timeSlots();
$addresses = [7 => ['Rizal Street, Central, Mati City', 6.9560, 126.2150], 8 => ['Purok 1, Sainz, Mati City', 6.9700, 126.2350], 9 => ['Purok 5, Bobon, Mati City', 6.9400, 126.2400]];
$maps = new OfflineGazetteerAdapter();

// ---------------------------------------------------------------- 1. history
$db->beginTransaction();
$histCount = 0;
for ($daysAgo = 12; $daysAgo >= 1; $daysAgo--) {
    $date = date('Y-m-d', strtotime("-$daysAgo days"));
    $n = mt_rand(1, 3);
    for ($k = 0; $k < $n; $k++) {
        $sellerId = array_rand($bySeller);
        $customer = $consumers[array_rand($consumers)];
        $fulfil = mt_rand(0, 3) === 0 ? 'pickup' : 'delivery';
        $roll = mt_rand(1, 10);
        $final = $roll <= 7 ? 'completed' : ($roll <= 8 ? 'seller_rejected' : 'cancelled');
        $picked = array_slice($bySeller[$sellerId], 0, count($bySeller[$sellerId]));
        shuffle($picked);
        $picked = array_values(array_filter(array_slice($picked, 0, mt_rand(1, 2)), fn ($p) => $fulfil === 'pickup' ? $p['allow_pickup'] : $p['allow_delivery']));
        if (!$picked) {
            continue;
        }
        $slot = $slots[mt_rand(0, count($slots) - 1)];
        $placed = date('Y-m-d H:i:s', strtotime("$date -1 day " . mt_rand(8, 17) . ':' . str_pad((string) mt_rand(0, 59), 2, '0', STR_PAD_LEFT)));

        $lines = [];
        $subtotal = 0.0;
        foreach ($picked as $p) {
            $row = $db->prepare('SELECT id FROM product_availability WHERE product_id = ? AND available_date = ?');
            $row->execute([$p['id'], $date]);
            $aid = (int) $row->fetchColumn();
            if (!$aid) {
                $aid = $avail->create(['product_id' => $p['id'], 'available_date' => $date,
                    'quantity_available' => $p['unit'] === 'piece' ? 8 : 25, 'preorder_deadline' => date('Y-m-d 18:00:00', strtotime("$date -1 day"))]);
            }
            $q = $p['unit'] === 'kg' ? mt_rand(2, 6) / 2 : (float) mt_rand(1, 3);
            $q = max((float) $p['min_order_qty'], $q);
            $lines[] = [$p, $aid, $q];
            $subtotal += round($q * (float) $p['price'], 2);
        }
        $fee = 0.0;
        $km = null;
        if ($fulfil === 'delivery') {
            [$addr, $la, $ln] = $addresses[$customer];
            $km = $maps->distanceKm((float) $picked[0]['pickup_latitude'], (float) $picked[0]['pickup_longitude'], $la, $ln);
            $fee = round(Settings::float('base_delivery_fee', 30) + Settings::float('per_km_fee', 8) * $km);
        }
        $u = $users->find($customer);
        $oid = $orders->create([
            'order_number' => $orders->nextOrderNumber($placed),
            'customer_id' => $customer, 'seller_id' => $sellerId, 'contact_name' => $u['full_name'], 'contact_phone' => $u['phone'],
            'subtotal' => $subtotal, 'delivery_fee' => $fee, 'total_amount' => $subtotal + $fee, 'fulfillment_type' => $fulfil,
            'preferred_date' => $date, 'preferred_time_start' => $slot['start'], 'preferred_time_end' => $slot['end'],
            'status' => $final, 'created_at' => $placed, 'updated_at' => "$date {$slot['end']}:00",
        ]);
        foreach ($lines as [$p, $aid, $q]) {
            $orders->addItem(['order_id' => $oid, 'product_id' => $p['id'], 'availability_id' => $aid, 'seller_id' => $sellerId,
                'product_name_snapshot' => $p['name'], 'unit_snapshot' => $p['unit'], 'unit_price' => $p['price'], 'quantity' => $q,
                'subtotal' => round($q * (float) $p['price'], 2)]);
            if ($final === 'completed') {
                $avail->reserve($aid, $q);
            }
        }
        // timeline with realistic timestamps
        $t = strtotime($placed);
        $steps = match ($final) {
            'completed' => $fulfil === 'delivery'
                ? [['pending', 'Pre-order placed'], ['seller_confirmed', null], ['preparing', null], ['ready_for_pickup', null], ['out_for_delivery', 'Rider picked up the order'], ['completed', 'Delivered']]
                : [['pending', 'Pre-order placed'], ['seller_confirmed', null], ['preparing', null], ['ready_for_pickup', null], ['completed', null]],
            'seller_rejected' => [['pending', 'Pre-order placed'], ['seller_rejected', 'Rough seas - catch was smaller than expected']],
            default => [['pending', 'Pre-order placed'], ['cancelled', 'Cancelled by customer']],
        };
        $prev = null;
        foreach ($steps as $i => [$st, $note]) {
            $when = $i === 0 ? $t : ($st === 'completed' || $st === 'out_for_delivery' || $st === 'ready_for_pickup' || $st === 'preparing'
                ? strtotime("$date {$slot['start']}:00") + $i * 1200 : $t + 3600 * $i);
            $actor = match ($st) { 'pending', 'cancelled' => $customer, 'out_for_delivery' => null, default => $sellerId };
            $db->prepare('INSERT INTO order_status_history (order_id, changed_by, old_status, new_status, note, created_at) VALUES (?,?,?,?,?,?)')
               ->execute([$oid, $actor, $prev, $st, $note, date('Y-m-d H:i:s', $when)]);
            $prev = $st;
        }
        $method = $fulfil === 'pickup' ? (mt_rand(0, 1) ? 'cash_pickup' : 'simulated_gateway') : (mt_rand(0, 2) ? 'cash_on_delivery' : 'simulated_gateway');
        $payStatus = $final === 'completed' ? 'paid' : 'pending';
        $db->prepare('INSERT INTO payments (order_id, method, gateway, reference_number, amount, status, paid_at, created_at) VALUES (?,?,?,?,?,?,?,?)')
           ->execute([$oid, $method, $method === 'simulated_gateway' ? 'simulated' : null,
                      $method === 'simulated_gateway' ? 'SIM-' . strtoupper(bin2hex(random_bytes(5))) : null,
                      $subtotal + $fee, $payStatus, $payStatus === 'paid' ? "$date {$slot['end']}:00" : null, $placed]);
        if ($fulfil === 'delivery') {
            [$addr, $la, $ln] = $addresses[$customer];
            $done = $final === 'completed';
            $db->prepare('INSERT INTO delivery_details (order_id, address, latitude, longitude, distance_km, delivery_fee, assigned_personnel_id, status,
                          scheduled_date, scheduled_time_start, scheduled_time_end, attempt_count, remarks, delivered_at, created_at)
                          VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
               ->execute([$oid, $addr, $la, $ln, $km, $fee, $done ? $riderPids[array_rand($riderPids)] : null, $done ? 'delivered' : 'unassigned',
                          $date, $slot['start'], $slot['end'], $done ? 1 : 0, $done ? 'Received by customer' : null,
                          $done ? date('Y-m-d H:i:s', strtotime("$date {$slot['start']}:00") + 4800) : null, $placed]);
        }
        $histCount++;
    }
}
$db->commit();
echo "Created $histCount historical orders (last 12 days).\n";

// ---------------------------------------------------------------- 2. live orders through the real services
$admin = $users->find(1);
$ruben = $users->find(2);
$nena = $users->find(3);
$carlo = $users->find(5);
$checkout = new CheckoutService();
$orderService = new OrderService();
$delivery = new DeliveryService();
$cart = new CartService();

$place = function (int $customerId, array $items, string $fulfil, string $payment) use ($users, $checkout, $cart, $slots, $addresses): array {
    $u = $users->find($customerId);
    Auth::setUser($u);
    foreach ($items as [$pid, $q]) {
        $cart->add($customerId, ['product_id' => $pid, 'quantity' => $q]);
    }
    $dates = CheckoutService::allowedDates($cart->get($customerId)['items']);
    $slot = $slots[1];
    return $checkout->placeOrder($u, [
        'fulfillment_type' => $fulfil, 'preferred_date' => $dates[0], 'time_slot' => $slot['start'] . '-' . $slot['end'],
        'contact_name' => $u['full_name'], 'contact_phone' => $u['phone'], 'address' => $addresses[$customerId][0],
        'payment_method' => $payment, 'special_instructions' => $customerId === 7 ? 'Please clean and slice the tuna.' : null,
        'agree_terms' => true,
    ]);
};
$as = function (array $u) { Auth::setUser($u); return $u; };

// Pending (awaiting seller)
$o1 = $place(8, [[1, 2], [4, 1]], 'delivery', 'cash_on_delivery')[0];
$o2 = $place(9, [[8, 3], [9, 2]], 'pickup', 'cash_pickup')[0];
// Confirmed + preparing
$o3 = $place(7, [[3, 2]], 'delivery', 'online')[0];
$orderService->changeStatus($as($ruben), (int) $o3['id'], 'seller_confirmed');
$orderService->changeStatus($ruben, (int) $o3['id'], 'preparing');
// Ready, rider assigned (rider can pick up during the demo)
$o4 = $place(7, [[6, 1], [10, 2]], 'delivery', 'cash_on_delivery')[0];
$orderService->changeStatus($as($nena), (int) $o4['id'], 'seller_confirmed');
$orderService->changeStatus($nena, (int) $o4['id'], 'preparing');
$orderService->changeStatus($nena, (int) $o4['id'], 'ready_for_pickup');
$delivery->assign($as($admin), (int) $o4['id'], ['personnel_id' => $riderPids[0]]);
// Out for delivery
$o5 = $place(8, [[2, 2]], 'delivery', 'cash_on_delivery')[0];
$orderService->changeStatus($as($ruben), (int) $o5['id'], 'seller_confirmed');
$orderService->changeStatus($ruben, (int) $o5['id'], 'preparing');
$orderService->changeStatus($ruben, (int) $o5['id'], 'ready_for_pickup');
$d5 = $delivery->assign($as($admin), (int) $o5['id'], ['personnel_id' => $riderPids[0]]);
$delivery->updateStatus($as($carlo), (int) $d5['id'], ['status' => 'picked_up']);
// Confirmed delivery order still waiting for a rider (shows in admin "Needs a rider")
$o6 = $place(9, [[11, 1]], 'delivery', 'cash_on_delivery')[0];
$orderService->changeStatus($as($nena), (int) $o6['id'], 'seller_confirmed');

// A support request to show the support center
Auth::setUser($users->find(8));
(new SupportService())->create($users->find(8), ['subject' => 'Can I change my delivery time slot?', 'message' => 'I placed order ' . $o1['order_number'] . ' but I will not be home in the morning. Can it be delivered after lunch instead?', 'order_id' => (int) $o1['id']]);
Auth::setUser(null);
echo "Created 6 live orders through the services (pending, preparing, ready, out for delivery, awaiting rider).\n";
