<?php
/**
 * File: adapters/notification/LogChannelAdapter.php
 * SIMULATED e-mail/SMS channel: writes the message to storage/logs/{email|sms}.log
 * instead of sending it, so demos never message real people or cost money.
 */
declare(strict_types=1);

final class LogChannelAdapter implements NotificationChannelInterface
{
    public function __construct(private string $channel) // 'email' or 'sms'
    {
    }

    public function name(): string
    {
        return $this->channel . '-log';
    }

    public function isSimulated(): bool
    {
        return true;
    }

    public function send(array $recipient, string $subject, string $message): bool
    {
        $to = $this->channel === 'sms' ? ($recipient['phone'] ?? 'no-phone') : ($recipient['email'] ?? 'no-email');
        if ($this->channel === 'sms' && empty($recipient['phone'])) {
            return false;
        }
        $line = sprintf("[%s] SIMULATED %s to %s | %s | %s\n", date('Y-m-d H:i:s'), strtoupper($this->channel), $to, $subject,
            str_replace(["\r", "\n"], ' ', $message));
        return file_put_contents(BASE_PATH . '/storage/logs/' . $this->channel . '.log', $line, FILE_APPEND | LOCK_EX) !== false;
    }
}
