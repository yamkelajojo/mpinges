// Realtime strategy: use Laravel Echo when a Reverb key is configured,
// otherwise poll the JSON API. This is the "mock Reverb" path for local
// development, where no websocket server is running.
export type RealtimeMode = 'echo' | 'poll';

export const CHAT_POLL_INTERVAL_MS = 5000;

export function realtimeMode(hasEcho: boolean): RealtimeMode {
  return hasEcho ? 'echo' : 'poll';
}
