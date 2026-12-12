import { CHAT_POLL_INTERVAL_MS, realtimeMode } from '@/lib/realtime';

test('chat uses echo when Reverb is configured and polling otherwise', () => {
  expect(realtimeMode(true)).toBe('echo');
  expect(realtimeMode(false)).toBe('poll');
});

test('the chat poll interval is slow enough to stay polite', () => {
  expect(CHAT_POLL_INTERVAL_MS).toBeGreaterThanOrEqual(3000);
});
