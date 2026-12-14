<?php
/**
 * File: adapters/notification/NotificationChannelInterface.php
 *
 * DESIGN PATTERN: Adapter (structural)
 * One interface for outbound message channels (e-mail, SMS). Log adapters
 * are the SIMULATED default; SendGrid/Twilio adapters send for real when
 * credentials exist.
 */
declare(strict_types=1);

interface NotificationChannelInterface
{
    public function name(): string;

    public function isSimulated(): bool;

    /** @param array $recipient user row (email / phone / full_name) */
    public function send(array $recipient, string $subject, string $message): bool;
}
