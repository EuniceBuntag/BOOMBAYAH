<?php
/**
 * File: adapters/payment/SimulatedPaymentAdapter.php
 *
 * Adapter for the built-in SANDBOX payment page (no real money, no external
 * provider). The payment stays "pending" until the consumer explicitly
 * approves or declines the test payment on the clearly-labelled sandbox page
 * (index.php?page=pay). Nothing is marked paid automatically.
 */
declare(strict_types=1);

final class SimulatedPaymentAdapter implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'simulated';
    }

    public function isSimulated(): bool
    {
        return true;
    }

    public function createPayment(array $order, array $payment): array
    {
        $reference = 'SIM-' . strtoupper(bin2hex(random_bytes(5)));
        return [
            'reference'    => $reference,
            'checkout_url' => url('pay', ['ref' => $reference]),
            'payload'      => ['sandbox' => true, 'created_at' => date('c'), 'amount' => (float) $order['total_amount']],
        ];
    }

    public function fetchStatus(string $reference): string
    {
        // The sandbox has no remote state; the stored status is authoritative.
        $p = (new PaymentRepository())->findByReference($reference);
        return $p['status'] ?? 'pending';
    }

    public function refund(string $reference, float $amount): array
    {
        return ['success' => true, 'payload' => ['sandbox_refund' => true, 'amount' => $amount, 'at' => date('c')]];
    }
}
