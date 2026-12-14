<?php
/**
 * File: core/HttpException.php
 * Thrown by services/controllers for expected errors (validation, 403, 404...).
 * The API router turns it into a JSON error; web pages show a friendly message.
 * Its message is always safe to show to the user.
 */
declare(strict_types=1);

class HttpException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 400,
        public readonly array $errors = []
    ) {
        parent::__construct($message, $status);
    }

    public static function validation(array $errors, string $message = 'Validation failed'): self
    {
        return new self($message, 422, $errors);
    }

    public static function forbidden(string $message = 'You are not allowed to perform this action.'): self
    {
        return new self($message, 403);
    }

    public static function notFound(string $message = 'Record not found.'): self
    {
        return new self($message, 404);
    }

    public static function unauthorized(string $message = 'Please log in to continue.'): self
    {
        return new self($message, 401);
    }
}
