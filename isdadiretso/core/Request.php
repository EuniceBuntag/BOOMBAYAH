<?php
/**
 * File: core/Request.php
 * Small wrapper around the current HTTP request (method, path, JSON/form body,
 * query string, uploaded files, headers, bearer token).
 */
declare(strict_types=1);

final class Request
{
    private array $body;

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private array $query,
        array $post,
        private array $files,
        private array $headers
    ) {
        $this->body = $post;
    }

    public static function capture(string $path): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        $headers = array_change_key_case($headers, CASE_LOWER);
        // Some Apache setups hide the Authorization header from getallheaders().
        if (!isset($headers['authorization']) && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $headers['authorization'] = $_SERVER['HTTP_AUTHORIZATION'];
        }
        if (!isset($headers['authorization']) && !empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $headers['authorization'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        $post = $_POST;
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input') ?: '';
            $decoded = json_decode($raw, true);
            if ($raw !== '' && !is_array($decoded)) {
                throw new HttpException('Request body is not valid JSON.', 400);
            }
            $post = $decoded ?? [];
        }
        return new self($method, $path, $_GET, $post, $_FILES, $headers);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $v = $this->body[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    public function all(): array
    {
        return $this->body;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        $v = $this->query[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    public function file(string $key): ?array
    {
        $f = $this->files[$key] ?? null;
        return (is_array($f) && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) ? $f : null;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function bearerToken(): ?string
    {
        $h = $this->header('authorization');
        if ($h && preg_match('/^Bearer\s+([A-Za-z0-9]+)$/', trim($h), $m)) {
            return $m[1];
        }
        return null;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
