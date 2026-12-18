const CACHE_NAME = 'sipiket-v2';
const STATIC_ASSETS = [
    '/manifest.json',
    '/icons/icon-192x192.png',
    '/icons/icon-512x512.png'
];

// Install Service Worker (Jangan cache halaman HTML ber-CSRF seperti /login)
self.addEventListener('install', event => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(STATIC_ASSETS))
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys => Promise.all(
            keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
        ))
    );
});

self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') {
        return;
    }

    // Hanya layani aset statis dari cache; halaman dokumen selalu langsung ke server agar CSRF & sesi aman
    if (event.request.mode === 'navigate') {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(() => {
            return caches.match(event.request).then(cached => {
                return cached || new Response('', { status: 503, statusText: 'Offline' });
            });
        })
    );
});
