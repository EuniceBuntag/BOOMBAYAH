<?php
/**
 * File: core/ApiRouter.php
 * Matches "METHOD /path/{id}" to a controller method, runs the API
 * middleware (authentication, CSRF, role check) and converts any error
 * into the standard JSON error response.
 *
 * Access values in a route:
 *   'public'                 -> no login needed
 *   'auth'                   -> any logged-in user
 *   ['seller', 'admin', ...] -> only these roles
 */
declare(strict_types=1);

final class ApiRouter
{
    private array $routes = [];

    /** $csrf = false only for endpoints that create no session (e.g. POST auth/token). */
    public function add(string $method, string $pattern, array $handler, string|array $access, bool $csrf = true): self
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[0-9]+)', trim($pattern, '/')) . '$#';
        $this->routes[] = compact('method', 'pattern', 'regex', 'handler', 'access', 'csrf');
        return $this;
    }

    public function routes(): array
    {
        return $this->routes;
    }

    public function dispatch(Request $request): never
    {
        try {
            $path = trim($request->path, '/');
            $methodAllowed = false;
            foreach ($this->routes as $route) {
                if (!preg_match($route['regex'], $path, $m)) {
                    continue;
                }
                $methodAllowed = true;
                if ($route['method'] !== $request->method) {
                    continue;
                }
                $params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
                $user = ApiAuthMiddleware::handle($request, $route['access'], $route['csrf']);
                [$class, $action] = $route['handler'];
                (new $class())->$action($request, $params, $user);
                Response::json(null); // controllers normally respond themselves
            }
            if ($methodAllowed) {
                Response::error('Method not allowed for this endpoint.', 405);
            }
            Response::error('Endpoint not found. See docs/API.md for the endpoint list.', 404);
        } catch (HttpException $e) {
            Response::error($e->getMessage(), $e->status, $e->errors);
        } catch (PDOException $e) {
            error_log('API database error: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'Integrity constraint')
                ? 'The request conflicts with existing data.' : 'A database error occurred. Please try again.';
            Response::error($msg, str_contains($e->getMessage(), 'Integrity constraint') ? 409 : 500);
        } catch (Throwable $e) {
            error_log('API error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            Response::error(Env::bool('APP_DEBUG') ? $e->getMessage() : 'Something went wrong on the server.', 500);
        }
    }
}
