<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/Bootstrap.php';

use App\Authentication\Totp;
use App\Security\Crypto;
use App\Security\UrlValidator;
use App\Services\InstallerService;
use App\Services\MediaDetector;
use App\Services\SeoService;

$passed = 0;
$failed = 0;

function check(string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$name}\n";
    } else {
        $failed++;
        echo "[FAIL] {$name}" . ($detail ? " ({$detail})" : '') . "\n";
    }
}

// 1. Helpers
check('slugify()', slugify('Hello World! 2026') === 'hello-world-2026');
check('format_count(1500)', format_count(1500) === '1.5K');
check('format_bytes(1048576)', format_bytes(1048576) === '1 MB');
check('sanitize_rich_html strips script', !str_contains(sanitize_rich_html('<p>Safe</p><script>alert(1)</script>'), '<script'));

// 2. MediaDetector
check('MediaDetector MP4', MediaDetector::detect('https://cdn.example.com/movie.mp4')['engine'] === 'html5');
check('MediaDetector HLS', MediaDetector::detect('https://cdn.example.com/stream/master.m3u8')['engine'] === 'hls');
check('MediaDetector DASH', MediaDetector::detect('https://cdn.example.com/stream/manifest.mpd')['engine'] === 'dash');
check('MediaDetector YouTube', MediaDetector::detect('https://www.youtube.com/watch?v=dQw4w9WgXcQ')['engine'] === 'youtube');
check('MediaDetector rejects ZIP', MediaDetector::detect('https://cdn.example.com/file.zip')['playable'] === false);
check('MediaDetector rejects javascript:', MediaDetector::detect('javascript:alert(1)')['playable'] === false);

// 3. SSRF / UrlValidator
check('SSRF blocks loopback 127.0.0.1', UrlValidator::isBlockedIp('127.0.0.1') === true);
check('SSRF blocks private 10.0.0.1', UrlValidator::isBlockedIp('10.0.0.1') === true);
check('SSRF blocks private 192.168.1.1', UrlValidator::isBlockedIp('192.168.1.1') === true);
check('SSRF blocks metadata 169.254.169.254', UrlValidator::isBlockedIp('169.254.169.254') === true);
check('SSRF allows public IP 8.8.8.8', UrlValidator::isBlockedIp('8.8.8.8') === false);
check('UrlValidator blocks javascript scheme', UrlValidator::isValidHttpUrl('javascript:alert(1)') === false);
check('UrlValidator accepts https URL', UrlValidator::isValidHttpUrl('https://example.com/video.mp4') === true);

// 4. Crypto (AES-256-GCM + Password Hash)
$enc = Crypto::encrypt('faizan-flix-secret');
check('Crypto AES-256-GCM roundtrip', Crypto::decrypt($enc) === 'faizan-flix-secret');
$hash = Crypto::hashPassword('StrongPass!2026');
check('Crypto password verify', Crypto::verifyPassword('StrongPass!2026', $hash) === true);
check('Crypto rejects wrong password', Crypto::verifyPassword('wrong', $hash) === false);

// 5. TOTP MFA
$secret = Totp::generateSecret();
$code = Totp::code($secret);
check('TOTP generates valid 6-digit code', (bool)preg_match('/^\d{6}$/', $code));
check('TOTP verifies current code', Totp::verify($secret, $code) === true);
check('TOTP rejects invalid code', Totp::verify($secret, '000000') === false || $code === '000000');

// 6. Installer requirements
$req = InstallerService::requirements();
check('PHP 8.2+ requirement met', $req['php_ok'] === true, $req['php_version']);
check('Required extensions loaded', empty($req['missing_extensions']), implode(',', $req['missing_extensions']));

// 7. Sitemap XML
$xml = SeoService::sitemapXml();
check('Sitemap XML well-formed', str_contains($xml, '<urlset') && str_contains($xml, '</urlset>'));

echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
