import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const scheme = (import.meta.env.VITE_REVERB_SCHEME ?? 'https');

window.Echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,               // must equal REVERB_APP_KEY
  wsHost: import.meta.env.VITE_REVERB_HOST,               // 127.0.0.1
  wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80), // 8080
  wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
  forceTLS: scheme === 'https',
  enabledTransports: ['ws', 'wss'],
  disableStats: true,
  authEndpoint: '/broadcasting/auth',
  auth: {
    headers: {
      'X-CSRF-TOKEN': document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content') || '',
    },
  },
});
