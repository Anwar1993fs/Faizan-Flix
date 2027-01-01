# Security Report

## Implemented Controls (Faizan Flix Advanced Security Shield)
- **SQL Injection:** All database queries use PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
- **XSS:** Output escaped with `e()` (`htmlspecialchars` with `ENT_QUOTES | ENT_SUBSTITUTE`). Rich descriptions sanitized via `sanitize_rich_html()`.
- **CSRF:** Per-session cryptographically random tokens validated via `hash_equals()`.
- **Password Hashing:** `PASSWORD_ARGON2ID` with Bcrypt fallback.
- **MFA:** RFC 6238 TOTP authenticator support with AES-256-GCM encrypted secrets at rest and one-time recovery codes.
- **Session Hardening:** `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, strict mode, inactivity timeout, ID regeneration on login, rotating Remember Me tokens.
- **Rate Limiting:** File-backed sliding-window limiter for admin login and public forms.
- **SSRF Protection:** `UrlValidator` blocks private, loopback, reserved, link-local, and cloud metadata IPs and validates redirects manually.
- **File Uploads:** Validates extension, real MIME via `finfo`, image integrity via `getimagesize()`, random filenames, and disables PHP execution in `uploads/.htaccess`.
- **Directory Protection:** Deny-all `.htaccess` files inside `app/`, `config/`, `database/`, `storage/`, `cron/`, `resources/`, `routes/`, `tests/`, and `documentation/`.
- **HTTP Headers:** `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, and `Strict-Transport-Security` (when HTTPS is active).
- **Log Redaction:** `Logger` automatically redacts password, token, secret, CSRF, key, and cookie fields.
