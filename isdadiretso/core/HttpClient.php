<?php
/**
 * File: core/HttpClient.php
 * Minimal cURL client used by external-service adapters.
 * Short timeouts, TLS verification ON, and secrets never written to logs.
 */
declare(strict_types=1);

final class HttpClient
{
    /** @return array{status:int, body:string, json:?array} */
    public static function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 8): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is not enabled.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'IsdaDiretso/1.0 (capstone project)',
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $resp = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            throw new RuntimeException('External service unreachable: ' . $err);
        }
        $json = json_decode((string) $resp, true);
        return ['status' => $status, 'body' => (string) $resp, 'json' => is_array($json) ? $json : null];
    }
}
