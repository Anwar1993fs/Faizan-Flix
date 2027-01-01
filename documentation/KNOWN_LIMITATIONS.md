# Known Limitations

1. **Local MySQL Service:** `mysqld` was not running during automated verification, so live MySQL installation testing should be executed once XAMPP MySQL is started.
2. **Optional PHP Extensions:** In the local XAMPP PHP config, `gd` and `zip` are not currently enabled; the Security Center reports their live status.
3. **Device / Browser Matrix:** Physical mobile (Android/iPhone), Safari, and remote shared-hosting SSL tests were not executed in this environment.
4. **External CDN/WAF:** Hosting-level DDoS protection, WAF, and SSL certificate renewal depend on your hosting provider or CDN (e.g., Cloudflare).
5. **Media Streaming Libraries:** External HLS/DASH playback relies on native browser support or optional `hls.js` inclusion where non-Safari browsers need MSE-based HLS playback.
6. **Physical Device Brightness:** Browser APIs do not permit controlling hardware screen brightness.
7. **Bulk Import Background Cron:** On shared hosting without persistent workers, large imports should be scheduled via hosting cron or run in bounded batches.
