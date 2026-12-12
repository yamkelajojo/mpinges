import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Reverb speaks the Pusher protocol. Echo is only created when a Reverb key
// is configured, so local development without a websocket server still works.
(window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

const key = import.meta.env.VITE_REVERB_APP_KEY;

function csrfToken(): string {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export const echo = key
  ? new Echo({
      broadcaster: 'reverb',
      key,
      wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
      wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
      wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
      forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
      enabledTransports: ['ws', 'wss'],
      authorizer: (channel: { name: string }) => ({
        authorize: (socketId: string, callback: (error: boolean, data?: unknown) => void) => {
          fetch('/broadcasting/auth', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({ socket_id: socketId, channel_name: channel.name }),
          })
            .then((response) => response.json())
            .then((data) => callback(false, data))
            .catch((error) => callback(true, error));
        },
      }),
    })
  : null;
