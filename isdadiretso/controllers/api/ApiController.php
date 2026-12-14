<?php
/**
 * File: controllers/api/ApiController.php
 * Base class for JSON API controllers.
 */
declare(strict_types=1);

abstract class ApiController
{
    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200): never
    {
        Response::json($data, $message, $status);
    }

    protected function created(mixed $data, string $message = 'Created'): never
    {
        Response::json($data, $message, 201);
    }
}
