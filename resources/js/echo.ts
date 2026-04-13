import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
    interface Window {
        Echo?: Echo<any>;
        Pusher: typeof Pusher;
    }
}

window.Pusher = Pusher;

const appKey = import.meta.env.VITE_REVERB_APP_KEY || 'local-key';
const scheme = import.meta.env.VITE_REVERB_SCHEME || 'http';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: appKey,
    wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT || 443),
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    auth: csrfToken
        ? {
              headers: {
                  'X-CSRF-TOKEN': csrfToken,
              },
          }
        : undefined,
});

