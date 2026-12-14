<?php
/**
 * File: adapters/notification/TwilioSmsAdapter.php
 * Real SMS through Twilio's Messages API. Needs TWILIO_SID, TWILIO_TOKEN,
 * TWILIO_FROM in .env. Use a Twilio trial/test account during development.
 */
declare(strict_types=1);

final class TwilioSmsAdapter implements NotificationChannelInterface
{
    public function __construct(private string $sid, private string $token, private string $from)
    {
    }

    public function name(): string
    {
        return 'twilio';
    }

    public function isSimulated(): bool
    {
        return false;
    }

    public function send(array $recipient, string $subject, string $message): bool
    {
        $phone = preg_replace('/[^0-9+]/', '', (string) ($recipient['phone'] ?? ''));
        if ($phone === '') {
            return false;
        }
        if (str_starts_with($phone, '09')) {
            $phone = '+63' . substr($phone, 1); // PH mobile format
        }
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($this->sid) . '/Messages.json';
        try {
            $res = HttpClient::request('POST', $url, [
                'Authorization: Basic ' . base64_encode($this->sid . ':' . $this->token),
                'Content-Type: application/x-www-form-urlencoded',
            ], http_build_query(['To' => $phone, 'From' => $this->from, 'Body' => mb_substr("$subject: $message", 0, 300)]));
            return $res['status'] >= 200 && $res['status'] < 300;
        } catch (Throwable $e) {
            error_log('Twilio failed: ' . $e->getMessage());
            return false;
        }
    }
}
