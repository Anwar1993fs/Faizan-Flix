/**
 * Faizan Flix Service Worker
 * Caches only safe public shell assets. Never caches admin, auth, API, or media.
 */
const CACHE_NAME = 'faizan-flix-shell-v4';
const SHELL_ASSETS = [
  '/assets/css/design-tokens.css',
  '/assets/css/global.css',
  '/assets/css/components.css',
  '/assets/css/animations.css',
  '/assets/css/user.css',
  '/assets/css/responsive.css',
  '/assets/icons/faizan-flix-icon.svg',
  '/assets/js/core/app.js',
  '/assets/js/components/toast.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(SHELL_ASSETS).catch(() => {}))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Never cache private/admin/installer/api/uploads/dynamic routes
  const blocked = ['/admin', '/installer', '/api', '/storage', '/uploads', '/sitemap'];
  if (blocked.some((p) => url.pathname.startsWith(p))) return;

  // Only cache static css/js/svg/icon assets with cache-first strategy
  if (/\.(css|js|svg|woff2)$/i.test(url.pathname)) {
    event.respondWith(
      caches.match(req).then((cached) => {
        if (cached) return cached;
        return fetch(req).then((res) => {
          if (res && res.ok && res.type === 'basic') {
            const clone = res.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
          }
          return res;
        });
      })
    );
  }
});
