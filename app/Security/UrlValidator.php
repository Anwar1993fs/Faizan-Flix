<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Config;

/**
 * URL Validator & SSRF Protection.
 * Validates HTTP/HTTPS URLs, blocks private/loopback/metadata IPs, and checks redirects safely.
 */
final class UrlValidator
{
    public static function isSafePublicUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048) {
            return false;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }
        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }
        // If host is an IP literal, validate directly
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return !self::isBlockedIp($host);
        }
        // Resolve DNS records
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (!is_array($records) || empty($records)) {
            return false;
        }
        foreach ($records as $r) {
            $ip = $r['ip'] ?? $r['ipv6'] ?? '';
            if ($ip !== '' && self::isBlockedIp($ip)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Validate URL syntax only (for storing external authorized user-facing links without DNS roundtrip).
     */
    public static function isValidHttpUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048) {
            return false;
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    public static function isBlockedIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true;
        }
        $cidrs = Config::get('security.ssrf_blocked_cidrs', []);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ipLong = ip2long($ip);
            foreach ($cidrs as $cidr) {
                if (!str_contains($cidr, '/')) {
                    continue;
                }
                [$subnet, $mask] = explode('/', $cidr, 2);
                $subnetLong = ip2long($subnet);
                if ($subnetLong === false) {
                    continue;
                }
                $maskLong = -1 << (32 - (int)$mask);
                if (($ipLong & $maskLong) === ($subnetLong & $maskLong)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Safe HTTP HEAD/GET probe with SSRF checks on redirects, strict timeout, and size cap.
     */
    public static function safeFetch(string $url, bool $headOnly = true, int $timeout = 6, int $maxBytes = 262144): array
    {
        $current = trim($url);
        $redirects = [];
        $maxRedirects = 4;

        for ($i = 0; $i <= $maxRedirects; $i++) {
            if (!self::isSafePublicUrl($current)) {
                return [
                    'ok' => false,
                    'error' => 'Blocked unsafe, private, or unresolvable URL.',
                    'url' => $current,
                    'status' => 0,
                    'content_type' => '',
                    'content_length' => 0,
                    'redirects' => $redirects,
                    'body' => '',
                ];
            }

            $ch = curl_init($current);
            $headers = [];
            $body = '';

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'FaizanFlix-LinkChecker/1.0',
                CURLOPT_NOBODY => $headOnly,
                CURLOPT_HEADERFUNCTION => function ($curl, $header) use (&$headers) {
                    $len = strlen($header);
                    $parts = explode(':', $header, 2);
                    if (count($parts) === 2) {
                        $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                    }
                    return $len;
                },
            ]);

            if (!$headOnly) {
                curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($curl, $chunk) use (&$body, $maxBytes) {
                    $remaining = $maxBytes - strlen($body);
                    if ($remaining <= 0) {
                        return 0;
                    }
                    $body .= substr($chunk, 0, $remaining);
                    return strlen($chunk);
                });
            }

            curl_exec($ch);
            $err = curl_error($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            if ($err && $status === 0) {
                return [
                    'ok' => false,
                    'error' => $err,
                    'url' => $current,
                    'status' => 0,
                    'content_type' => '',
                    'content_length' => 0,
                    'redirects' => $redirects,
                    'body' => '',
                ];
            }

            if (in_array($status, [301, 302, 303, 307, 308], true) && !empty($headers['location'])) {
                $next = $headers['location'];
                if (str_starts_with($next, '/')) {
                    $p = parse_url($current);
                    $next = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . $next;
                }
                $redirects[] = ['from' => $current, 'to' => $next, 'status' => $status];
                $current = $next;
                continue;
            }

            return [
                'ok' => $status >= 200 && $status < 400,
                'error' => $status >= 400 ? "HTTP {$status}" : null,
                'url' => $current,
                'status' => $status,
                'content_type' => $headers['content-type'] ?? '',
                'content_length' => (int)($headers['content-length'] ?? 0),
                'accept_ranges' => $headers['accept-ranges'] ?? '',
                'redirects' => $redirects,
                'body' => $body,
            ];
        }

        return [
            'ok' => false,
            'error' => 'Too many redirects.',
            'url' => $current,
            'status' => 0,
            'content_type' => '',
            'content_length' => 0,
            'redirects' => $redirects,
            'body' => '',
        ];
    }
}
