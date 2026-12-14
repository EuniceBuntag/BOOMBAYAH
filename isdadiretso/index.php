<?php
/**
 * File: index.php
 * Front controller for every web page:  index.php?page=<name>
 * 1. bootstrap (config, session, autoloader)
 * 2. access check (WebMiddleware + role object from RoleFactory)
 * 3. PageController prepares data and renders the view
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$page = preg_replace('/[^a-z\-]/', '', strtolower((string) ($_GET['page'] ?? 'home'))) ?: 'home';

try {
    if (Auth::check()) {
        NotificationService::runRemindersIfDue();
    }
    if (!isset(PageController::PAGES[$page])) {
        throw new HttpException('The page you are looking for does not exist.', 404);
    }
    $redirect = WebMiddleware::check($page);
    if ($redirect === 'forbidden') {
        http_response_code(403);
        $page = 'forbidden';
    } elseif ($redirect !== null) {
        header('Location: ' . url($redirect));
        exit;
    }
    (new PageController())->handle($page);
} catch (HttpException $e) {
    http_response_code($e->status);
    View::render('error', ['title' => 'Something went wrong', 'code' => $e->status, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('Page error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $msg = Env::bool('APP_DEBUG') ? $e->getMessage() : 'An unexpected error occurred. Please try again later.';
    if ($e instanceof PDOException && str_contains($e->getMessage(), 'Unknown database')) {
        $msg = 'Database "isdadiretso" not found. Import database/schema.sql and database/seed.sql in phpMyAdmin (see README.md).';
    } elseif ($e instanceof PDOException && str_contains($e->getMessage(), 'Connection refused')) {
        $msg = 'Cannot connect to MySQL. Start MySQL in the XAMPP Control Panel.';
    }
    View::render('error', ['title' => 'Server error', 'code' => 500, 'message' => $msg]);
}
