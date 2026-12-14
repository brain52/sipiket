const CACHE_NAME = 'sipiket-v1';
const urlsToCache = [
    '/login'
];

// Install Service Worker
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                return cache.addAll(urlsToCache);
            })
    );
});

// Fetch Data (Logika Cerdas)
self.addEventListener('fetch', event => {
    // 1. ABAIKAN request POST, PUT, DELETE (Penting untuk Form Laravel & Logout!)
    if (event.request.method !== 'GET') {
        return;
    }

    // 2. Strategi Network-First: Selalu ambil dari server dulu agar data selalu baru.
    // Jika server mati / offline, baru ambil dari Cache.
    event.respondWith(
        fetch(event.request).catch(() => {
            return caches.match(event.request);
        })
    );
});