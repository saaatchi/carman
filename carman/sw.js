const CACHE_NAME = 'karavang-car-v1';
const urlsToCache = [
    '/car/',
    '/car/assets/css/style.css',
    '/car/assets/js/app.js',
    '/car/wp-content/uploads/2025/10/Karavang-2025-Logo-WB.svg'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(urlsToCache))
    );
});

self.addEventListener('fetch', event => {
    event.respondWith(
        caches.match(event.request)
            .then(response => {
                if (response) {
                    return response;
                }
                return fetch(event.request);
            })
    );
});