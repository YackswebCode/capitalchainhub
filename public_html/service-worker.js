// A simple service worker to make the site installable.
// You can add more caching logic here later.

// This event is fired when the service worker is installed
self.addEventListener('install', (event) => {
    console.log('Service Worker installed.');
    // Force the service worker to activate immediately
    self.skipWaiting();
});

// This event is fired when the service worker is activated
self.addEventListener('activate', (event) => {
    console.log('Service Worker activated.');
    // Take control of all pages within the scope immediately
    event.waitUntil(self.clients.claim());
});

// This is the minimum required event handler to make the site installable
self.addEventListener('fetch', (event) => {
    console.log('Fetching:', event.request.url);
});