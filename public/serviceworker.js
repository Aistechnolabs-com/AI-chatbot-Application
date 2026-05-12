var staticCacheName = "pwa-v" + new Date().getTime();
var filesToCache = [
    '/images/icons/icon-72x72.png',
    '/images/icons/icon-96x96.png',
    '/images/icons/icon-128x128.png',
    '/images/icons/icon-144x144.png',
    '/images/icons/icon-152x152.png',
    '/images/icons/icon-192x192.png',
    '/images/icons/icon-384x384.png',
    '/images/icons/icon-512x512.png',
];

// Cache on install
self.addEventListener("install", event => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(staticCacheName)
            .then(cache => {
                // Use addAll with proper error handling
                return cache.addAll(filesToCache).catch(err => {
                    console.error('Failed to cache files:', err);
                    // Don't fail the installation if caching fails
                    return Promise.resolve();
                });
            })
    )
});

// Clear cache on activate
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames
                    .filter(cacheName => (cacheName.startsWith("pwa-")))
                    .filter(cacheName => (cacheName !== staticCacheName))
                    .map(cacheName => caches.delete(cacheName))
            );
        }).then(() => self.clients.claim()) // ✅ THIS IS REQUIRED
    );
});

// Serve from Cache
self.addEventListener("fetch", event => {
    event.respondWith(
        caches.match(event.request)
            .then(response => {
                return response || fetch(event.request);
            })
            .catch(() => {
                // If fetch fails and no cache, return a basic offline response
                return new Response(
                    '<html><body><h1>Offline</h1><p>Please check your internet connection.</p></body></html>',
                    { headers: { 'Content-Type': 'text/html' } }
                );
            })
    )
});

// Push Notification Handling
self.addEventListener('push', function (event) {
    console.log('[serviceworker.js] Push event received', event);

    if (event.data) {
        try {
            const data = event.data.json();
            console.log('[serviceworker.js] Push data (JSON):', data);

            let title = data.notification?.title || 'AIS CRM';
            let body = 'New message received';
            let targetUrl = data.click_action || '/';

            // Check if body is stringified JSON (common mapping issue)
            const rawBody = data.notification?.body;
            if (rawBody && typeof rawBody === 'string' && rawBody.includes('{')) {
                try {
                    // Try to parse as JSON, handling potential single quotes from some providers
                    let parsedBody;
                    try {
                        parsedBody = JSON.parse(rawBody);
                    } catch (err) {
                        // Attempt to fix common non-standard JSON (single quotes)
                        const fixedJson = rawBody.replace(/'/g, '"');
                        parsedBody = JSON.parse(fixedJson);
                    }

                    if (parsedBody) {
                        title = parsedBody.senderName || title;
                        body = parsedBody.content || body;
                        targetUrl = parsedBody.url || parsedBody.actionUrl || parsedBody.click_action || targetUrl;
                    }
                } catch (e) {
                    console.warn('[serviceworker.js] Failed to parse body JSON:', e);
                    body = rawBody;
                }
            } else if (rawBody) {
                body = rawBody;
            }

            const options = {
                body: body,
                icon: '/images/icons/icon-192x192.png',
                badge: '/images/icons/icon-72x72.png',
                vibrate: [100, 50, 100],
                data: {
                    url: targetUrl
                }
            };

            event.waitUntil(
                clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(windowClients) {
                    let isFocused = false;
                    for (let i = 0; i < windowClients.length; i++) {
                        if (windowClients[i].focused) {
                            isFocused = true;
                            break;
                        }
                    }

                    if (isFocused) {
                        console.log('[serviceworker.js] App is focused, suppressing push notification to let Reverb handle it');
                        return Promise.resolve();
                    }

                    return self.registration.showNotification(title, options);
                })
            );
        } catch (e) {
            console.warn('[serviceworker.js] Push handling error:', e);
            const fallbackOptions = {
                body: event.data.text() || 'New message received',
                icon: '/images/icons/icon-192x192.png',
                badge: '/images/icons/icon-72x72.png',
            };
            event.waitUntil(
                clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(windowClients) {
                    let isFocused = false;
                    for (let i = 0; i < windowClients.length; i++) {
                        if (windowClients[i].focused) {
                            isFocused = true;
                            break;
                        }
                    }
                    if (!isFocused) {
                        return self.registration.showNotification('AIS CRM', fallbackOptions);
                    }
                    return Promise.resolve();
                })
            );
        }
    }
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    let targetPath = event.notification.data?.url || '/';

    // Origin-normalization (handling ngrok vs localhost)
    if (targetPath.startsWith('http')) {
        try {
            const urlObj = new URL(targetPath);
            targetPath = urlObj.pathname + urlObj.search + urlObj.hash;
        } catch (e) { }
    }
    const targetUrl = new URL(targetPath, self.location.origin).href;

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(windowClients => {
            // 1. Try to find a window that is already on the exact target URL
            for (var i = 0; i < windowClients.length; i++) {
                var client = windowClients[i];
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus().then(() => {
                        // ALWAYS send the postMessage command even if we are already here.
                        // This guarantees the PWA reloads its content for the 2nd push!
                        client.postMessage({ type: 'NAVIGATE', url: targetUrl });
                    });
                }
            }

            // 2. If no exact match, reuse ANY window from this origin
            for (var i = 0; i < windowClients.length; i++) {
                var client = windowClients[i];
                if (client.url.startsWith(self.location.origin) && 'focus' in client) {
                    return client.focus().then(() => {
                        client.postMessage({ type: 'NAVIGATE', url: targetUrl });
                    });
                }
            }

            // 3. Fallback: open a new window
            if (clients.openWindow) {
                return clients.openWindow(targetUrl).catch(err => {
                    console.error('openWindow failed:', err);
                });
            }
        })
    );
});

