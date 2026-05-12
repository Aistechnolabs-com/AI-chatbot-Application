// Import and configure the Firebase SDK
importScripts('https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js');

// Initialize the Firebase app in the service worker.
// Note: These values should ideally match your .env configuration.
const firebaseConfig = {
    apiKey: "AIzaSyDthiiGySxjRGVmjDREyKjt7nSNWImFQD4",
    authDomain: "ccp-novu.firebaseapp.com",
    projectId: "ccp-novu",
    storageBucket: "ccp-novu.firebasestorage.app",
    messagingSenderId: "280919603668",
    appId: "1:280919603668:web:ab295da30dc76280dafe41",
    measurementId: "G-JG3QWJZ22G"
};

firebase.initializeApp(firebaseConfig);

// Retrieve an instance of Firebase Messaging so that it can handle background messages.
const messaging = firebase.messaging();

function resolveUrlFromData(data) {
    if (!data || typeof data !== 'object') {
        return '/';
    }

    let rawData = data;
    // If data appears to have a stringified JSON body (common mapping issue), parse it
    const bodyStr = data.body || data.notification?.body;
    if (bodyStr && typeof bodyStr === 'string' && bodyStr.includes('{')) {
        try {
            // Attempt to normalize single quotes to double quotes for JSON.parse
            rawData = JSON.parse(bodyStr.replace(/'/g, '"'));
        } catch (e) {
            console.warn('[firebase-messaging-sw.js] Failed to parse body JSON:', e);
        }
    }

    const directUrl = rawData.redirectUrl 
        || rawData.actionUrl 
        || rawData.url 
        || rawData.click_action 
        || rawData.link 
        || rawData.chatUrl;

    if (typeof directUrl === 'string' && directUrl.trim() !== '') {
        return normalizeUrl(directUrl);
    }

    const nestedUrl = rawData.payload?.actionUrl
        || rawData.payload?.redirectUrl
        || rawData.payload?.url
        || rawData.payload?.click_action
        || rawData.data?.actionUrl
        || rawData.data?.redirectUrl
        || rawData.data?.url
        || rawData.data?.click_action;
        
    if (typeof nestedUrl === 'string' && nestedUrl.trim() !== '') {
        return normalizeUrl(nestedUrl);
    }

    const conversationId = rawData.conversationId
        || rawData.conversation_id
        || rawData.payload?.conversationId
        || rawData.payload?.conversation_id
        || rawData.data?.conversationId
        || rawData.data?.conversation_id;

    if (conversationId) {
        return normalizeUrl(`/conversations/chat?conversation_id=${encodeURIComponent(conversationId)}`);
    }

    return normalizeUrl('/');
}

function normalizeUrl(url) {
    if (typeof url !== 'string') return '/';
    let target = url.trim();
    if (target === '') return '/';

    // Origin-normalization (handling ngrok vs localhost)
    if (target.startsWith('http')) {
        try {
            const urlObj = new URL(target);
            target = urlObj.pathname + urlObj.search + urlObj.hash;
        } catch (e) {}
    }

    return new URL(target, self.location.origin).href;
}

// Handle background messages
messaging.onBackgroundMessage((payload) => {
    console.log('[firebase-messaging-sw.js] Received background message ', payload);

    if (payload.notification) {
        const notificationTitle = payload.notification.title || 'New Message';
        const data = payload.data || {};
        const notificationOptions = {
            body: payload.notification.body || '',
            icon: payload.notification.icon || '/images/icons/icon-192x192.png',
            badge: '/images/icons/icon-72x72.png',
            data: {
                ...data,
                url: resolveUrlFromData(data),
            }
        };

        return self.registration.showNotification(notificationTitle, notificationOptions);
    }
});

// Generic push listener as a fallback and for better iOS compatibility
self.addEventListener('push', function (event) {
    console.log('[firebase-messaging-sw.js] Push event received', event);

    if (event.data) {
        try {
            const data = event.data.json();
            console.log('[firebase-messaging-sw.js] Push data (JSON):', data);

            // If it's a Novu/FCM notification, it might have a specific structure
            const title = data.title || data.notification?.title || 'New Notification';
            const rawData = data.data || data || {};
            const options = {
                body: data.content || data.body || data.notification?.body || 'You have a new message',
                icon: '/images/icons/icon-192x192.png',
                badge: '/images/icons/icon-72x72.png',
                data: {
                    ...rawData,
                    url: resolveUrlFromData(rawData),
                },
                actions: data.actions || []
            };

            event.waitUntil(
                self.registration.showNotification(title, options)
            );
        } catch (e) {
            console.log('[firebase-messaging-sw.js] Push data (Text):', event.data.text());
            const options = {
                body: event.data.text(),
                icon: '/images/icons/icon-192x192.png',
                badge: '/images/icons/icon-72x72.png',
            };
            event.waitUntil(
                self.registration.showNotification('AIS CRM', options)
            );
        }
    }
});

self.addEventListener('notificationclick', function (event) {
    console.log('[firebase-messaging-sw.js] Notification clicked', event.notification.data);
    event.notification.close();

    const targetUrl = resolveUrlFromData(event.notification.data);
    console.log('[firebase-messaging-sw.js] Determined target URL:', targetUrl);

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(windowClients => {
            // 1. Try to find a window that is already on the target URL
            for (var i = 0; i < windowClients.length; i++) {
                var client = windowClients[i];
                if (client.url === targetUrl && 'focus' in client) {
                    console.log('[firebase-messaging-sw.js] Focusing exact match');
                    return client.focus();
                }
            }

            // 2. If no exact match, reuse ANY window from this origin
            for (var i = 0; i < windowClients.length; i++) {
                var client = windowClients[i];
                if ('focus' in client && 'navigate' in client) {
                    console.log('[firebase-messaging-sw.js] Reusing and navigating existing window to:', targetUrl);
                    client.focus();
                    return client.navigate(targetUrl);
                }
            }

            // 3. Fallback: open a new window
            if (clients.openWindow) {
                console.log('[firebase-messaging-sw.js] No windows found, opening new one');
                return clients.openWindow(targetUrl);
            }
        })
    );
});
