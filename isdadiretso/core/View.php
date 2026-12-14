<?php
/**
 * File: core/View.php
 * Renders a PHP template from views/ inside a layout from views/layouts/.
 * Templates must escape every dynamic value with e() (XSS protection).
 */
declare(strict_types=1);

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $file = BASE_PATH . '/views/pages/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View not found: $view");
        }
        $data['currentUser'] = Auth::user();
        $data['flash'] = Session::pullFlash();
        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = ob_get_clean();

        header('Content-Type: text/html; charset=utf-8');
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        require BASE_PATH . '/views/layouts/' . $layout . '.php';
    }

    /** Include a partial: View::partial('product-card', ['card' => $card]) */
    public static function partial(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require BASE_PATH . '/views/partials/' . $name . '.php';
    }
}
