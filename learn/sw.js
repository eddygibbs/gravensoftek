/* Gravensoft Academy service worker.
   Static assets: cache first. Pages: network only, with an offline
   fallback. Signed-in HTML is never cached, so private data never sits
   in the cache. */
const VERSION = 'gsa-v1';
const SHELL = [
  'offline.html',
  '../assets/css/style.css',
  '../assets/css/academy.css',
  '../assets/css/portal.css',
  '../assets/js/portal.js',
  '../assets/fonts/fonts.css',
  '../assets/images/logo-mark.png',
  '../assets/images/academy-icon-192.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(VERSION).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(() => caches.match('offline.html')));
    return;
  }
  if (url.pathname.includes('/assets/')) {
    event.respondWith(
      caches.match(req).then((hit) => hit || fetch(req).then((res) => {
        if (res.ok && res.type === 'basic') {
          const copy = res.clone();
          caches.open(VERSION).then((c) => c.put(req, copy));
        }
        return res;
      }))
    );
  }
});
