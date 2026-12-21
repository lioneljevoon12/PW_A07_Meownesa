<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/public'): void
    {
        $content = self::capture($view, $data);
        echo self::capture($layout, $data + ['content' => $content]);
        unset($_SESSION['_old']);
    }

    public static function partial(string $view, array $data = []): void
    {
        echo self::capture($view, $data);
    }

    private static function capture(string $__view, array $__data): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        require APP_PATH . '/views/' . $__view . '.php';
        return (string) ob_get_clean();
    }
}
