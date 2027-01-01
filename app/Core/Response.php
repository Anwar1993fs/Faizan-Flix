<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(array $data, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $url, int $status = 302): never
    {
        // Prevent open redirects to untrusted external URLs unless explicitly same-origin or relative
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
            $base = Request::baseUrl();
            if (!str_starts_with($url, $base)) {
                $url = '/';
            }
        }
        if (!headers_sent()) {
            http_response_code($status);
            header('Location: ' . $url);
        }
        exit;
    }

    public static function error(int $code, string $title = '', string $message = ''): never
    {
        if (!headers_sent()) {
            http_response_code($code);
        }
        $defaults = [
            400 => ['Bad Request', 'The request could not be processed. Please check your input and try again.'],
            403 => ['Access Forbidden', 'You do not have permission to access this resource.'],
            404 => ['Page Not Found', 'The movie, series or page you are looking for could not be found.'],
            429 => ['Too Many Requests', 'Too many requests were sent in a short time. Please wait a moment and try again.'],
            500 => ['Server Error', 'An unexpected error occurred. Our system has logged the issue.'],
            503 => ['Maintenance Mode', 'Faizan Flix is currently undergoing scheduled maintenance. Please check back soon.'],
        ];
        [$defTitle, $defMsg] = $defaults[$code] ?? ['Error', 'Something went wrong.'];
        $errorCode = $code;
        $errorTitle = $title ?: $defTitle;
        $errorMessage = $message ?: $defMsg;

        $errorView = FF_ROOT . '/resources/views/errors/error.php';
        if (is_file($errorView)) {
            require $errorView;
        } else {
            echo "<h1>{$errorCode} - " . htmlspecialchars($errorTitle, ENT_QUOTES, 'UTF-8') . "</h1><p>" . htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') . "</p>";
        }
        exit;
    }
}
