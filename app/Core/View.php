<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $viewFile = FF_ROOT . '/resources/views/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string)ob_get_clean();

        if ($layout !== null) {
            $layoutFile = FF_ROOT . '/resources/views/' . str_replace('.', '/', $layout) . '.php';
            if (is_file($layoutFile)) {
                ob_start();
                require $layoutFile;
                return (string)ob_get_clean();
            }
        }
        return $content;
    }

    public static function display(string $template, array $data = [], ?string $layout = null): void
    {
        echo self::render($template, $data, $layout);
    }

    public static function partial(string $template, array $data = []): void
    {
        echo self::render($template, $data, null);
    }
}
