<?php
/**
 * File: adapters/notification/SendGridEmailAdapter.php
 * Real e-mail through the SendGrid v3 Mail Send API.
 * Needs SENDGRID_API_KEY and a verified MAIL_FROM sender in .env.
 */
declare(strict_types=1);

final class SendGridEmailAdapter implements NotificationChannelInterface
{
    public function __construct(private string $apiKey, private string $from)
    {
    }

    public function name(): string
    {
        return 'sendgrid';
    }

    public function isSimulated(): bool
    {
        return false;
    }

    public function send(array $recipient, string $subject, string $message): bool
    {
        if (empty($recipient['email'])) {
            return false;
        }
        $body = json_encode([
            'personalizations' => [['to' => [['email' => $recipient['email'], 'name' => $recipient['full_name'] ?? '']]]],
            'from'    => ['email' => $this->from, 'name' => 'IsdaDiretso'],
            'subject' => $subject,
            'content' => [['type' => 'text/plain', 'value' => $message]],
        ]);
        try {
            $res = HttpClient::request('POST', 'https://api.sendgrid.com/v3/mail/send',
                ['Authorization: Bearer ' . $this->apiKey, 'Content-Type: application/json'], $body);
            return $res['status'] >= 200 && $res['status'] < 300;
        } catch (Throwable $e) {
            error_log('SendGrid failed: ' . $e->getMessage());
            return false;
        }
    }
}
