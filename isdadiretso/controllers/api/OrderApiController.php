<?php
/**
 * File: controllers/api/OrderApiController.php
 * Cart, checkout, orders and payments.
 */
declare(strict_types=1);

final class OrderApiController extends ApiController
{
    // --------------- cart (consumer)
    public function cart(Request $r, array $p, ?array $u): never
    {
        $this->ok((new CartService())->get((int) $u['id']));
    }

    public function addToCart(Request $r, array $p, ?array $u): never
    {
        $this->created((new CartService())->add((int) $u['id'], $r->all()), 'Added to your cart.');
    }

    public function updateCartItem(Request $r, array $p, ?array $u): never
    {
        $this->ok((new CartService())->update((int) $u['id'], $p['id'], $r->all()), 'Cart updated.');
    }

    public function removeCartItem(Request $r, array $p, ?array $u): never
    {
        $this->ok((new CartService())->remove((int) $u['id'], $p['id']), 'Item removed.');
    }

    // --------------- checkout
    public function quote(Request $r, array $p, ?array $u): never
    {
        $this->ok((new CheckoutService())->quote((int) $u['id'], $r->all()));
    }

    public function store(Request $r, array $p, ?array $u): never
    {
        $orders = (new CheckoutService())->placeOrder($u, $r->all());
        $first = $orders[0];
        $online = false;
        foreach ($orders as $o) {
            $pay = (new PaymentRepository())->findByOrder((int) $o['id']);
            $online = $online || in_array($pay['method'] ?? '', ['simulated_gateway', 'online_gateway'], true);
        }
        $count = count($orders);
        $this->created([
            'orders' => $orders,
            'redirect' => $count === 1 ? url('order', ['id' => $first['id'], 'placed' => 1]) : url('orders', ['placed' => $count]),
        ], $count === 1
            ? "Pre-order {$first['order_number']} placed." . ($online ? ' You can pay online from the order page.' : '')
            : "$count pre-orders placed (one per seller).");
    }

    // --------------- orders
    public function index(Request $r, array $p, ?array $u): never
    {
        $f = ['status' => $r->query('status'), 'search' => $r->query('search'), 'fulfillment_type' => $r->query('fulfillment_type'),
              'from' => $r->query('from'), 'to' => $r->query('to')];
        $this->ok((new OrderService())->listFor($u, array_filter($f)));
    }

    public function show(Request $r, array $p, ?array $u): never
    {
        $this->ok((new OrderService())->view($u, $p['id']));
    }

    public function updateStatus(Request $r, array $p, ?array $u): never
    {
        $order = (new OrderService())->changeStatus($u, $p['id'], (string) $r->input('status', ''), $r->input('note'),
            ['payment_received' => (bool) $r->input('payment_received', false)]);
        $this->ok($order, 'Order is now ' . status_label($order['status']) . '.');
    }

    public function cancel(Request $r, array $p, ?array $u): never
    {
        $order = (new OrderService())->changeStatus($u, $p['id'], 'cancelled', $r->input('note') ?: 'Cancelled by customer');
        $this->ok($order, 'Order cancelled. Reserved seafood was released.');
    }

    // --------------- payments
    public function startPayment(Request $r, array $p, ?array $u): never
    {
        $this->ok((new PaymentService())->startOnline($u, $p['id']), 'Redirecting to the payment page.');
    }

    public function sandboxComplete(Request $r, array $p, ?array $u): never
    {
        $payment = (new PaymentService())->completeSandbox($u, (string) $r->input('reference', ''), (string) $r->input('outcome', ''));
        $this->ok(['payment' => $payment, 'redirect' => url('order', ['id' => $payment['order_id']])],
            $payment['status'] === 'paid' ? 'Sandbox payment approved and recorded.' : 'Sandbox payment declined.');
    }

    public function adminPayment(Request $r, array $p, ?array $u): never
    {
        $this->ok((new PaymentService())->adminRecord($u, $p['id'], (string) $r->input('status', ''), $r->input('note')), 'Payment status recorded.');
    }
}
