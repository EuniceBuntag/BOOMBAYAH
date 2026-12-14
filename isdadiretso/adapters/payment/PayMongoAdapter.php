<?php
/**
 * File: adapters/payment/PayMongoAdapter.php
 *
 * Adapter for PayMongo Checkout Sessions (use a TEST secret key, sk_test_...).
 * Enabled only when Settings payment_gateway = paymongo AND
 * PAYMONGO_SECRET_KEY is set in .env. Not exercised in the offline demo;
 * see docs/API_INTEGRATIONS.md for setup steps.
 *
 * Provider docs: https://developers.paymongo.com/reference/create-a-checkout
 */
declare(strict_types=1);

final class PayMongoAdapter implements PaymentGatewayInterface
{
    private const BASE = 'https://api.paymongo.com/v1';

    public function __construct(private string $secretKey, private string $appUrl)
    {
    }

    public function name(): string
    {
        return 'paymongo';
    }

    public function isSimulated(): bool
    {
        return str_starts_with($this->secretKey, 'sk_test_');
    }

    private function headers(): array
    {
        return [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($this->secretKey . ':'),
        ];
    }

    public function createPayment(array $order, array $payment): array
    {
        $body = ['data' => ['attributes' => [
            'line_items' => [[
                'name'     => 'IsdaDiretso order ' . $order['order_number'],
                'amount'   => (int) round(((float) $order['total_amount']) * 100), // centavos
                'currency' => 'PHP',
                'quantity' => 1,
            ]],
            'payment_method_types' => ['gcash', 'card', 'paymaya'],
            'reference_number'     => $order['order_number'],
            'success_url'          => $this->appUrl . '/' . url('pay-return', ['order' => $order['id']]),
            'cancel_url'           => $this->appUrl . '/' . url('order', ['id' => $order['id']]),
            'description'          => 'Seafood pre-order',
        ]]];
        $res = HttpClient::request('POST', self::BASE . '/checkout_sessions', $this->headers(), json_encode($body));
        if ($res['status'] >= 300 || empty($res['json']['data']['id'])) {
            throw new HttpException('The payment provider could not start the payment. Please try again or choose cash.', 502);
        }
        return [
            'reference'    => $res['json']['data']['id'],
            'checkout_url' => $res['json']['data']['attributes']['checkout_url'],
            'payload'      => ['provider_id' => $res['json']['data']['id']],
        ];
    }

    public function fetchStatus(string $reference): string
    {
        $res = HttpClient::request('GET', self::BASE . '/checkout_sessions/' . rawurlencode($reference), $this->headers());
        $payments = $res['json']['data']['attributes']['payments'] ?? [];
        foreach ($payments as $p) {
            if (($p['attributes']['status'] ?? '') === 'paid') {
                return 'paid';
            }
            if (($p['attributes']['status'] ?? '') === 'failed') {
                return 'failed';
            }
        }
        return 'pending';
    }

    public function refund(string $reference, float $amount): array
    {
        // Refunds need the payment id from the session; left to an administrator in the PayMongo dashboard.
        return ['success' => false, 'payload' => ['note' => 'Refund must be processed in the PayMongo dashboard.']];
    }
}
