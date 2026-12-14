<?php
/**
 * File: adapters/payment/PaymentGatewayInterface.php
 *
 * DESIGN PATTERN: Adapter (structural)
 * The application talks to ONE payment interface. Each provider (the offline
 * sandbox, PayMongo test mode, ...) is wrapped in an adapter that translates
 * these calls into that provider's own API.
 */
declare(strict_types=1);

interface PaymentGatewayInterface
{
    /** Short machine name stored in payments.gateway */
    public function name(): string;

    /** True when no real money can move (shown as a "SANDBOX" label in the UI). */
    public function isSimulated(): bool;

    /**
     * Starts a payment for an order.
     * @return array{reference:string, checkout_url:string, payload:array}
     */
    public function createPayment(array $order, array $payment): array;

    /** Asks the provider for the current status: pending | paid | failed */
    public function fetchStatus(string $reference): string;

    /** @return array{success:bool, payload:array} */
    public function refund(string $reference, float $amount): array;
}
