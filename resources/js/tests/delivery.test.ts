import { DELIVERY_STATUSES, nextStatus, isTerminal } from '@/lib/delivery';

test('statuses progress paid -> processing -> shipped -> out_for_delivery -> delivered', () => {
  let status = 'paid' as const;
  const flow = [status];

  while (status !== 'delivered') {
    status = nextStatus(status);
    flow.push(status);
  }

  expect(flow).toEqual(['paid', 'processing', 'shipped', 'out_for_delivery', 'delivered']);
});

test('terminal statuses do not advance', () => {
  expect(nextStatus('delivered')).toBe('delivered');
  expect(nextStatus('cancelled')).toBe('cancelled');
  expect(isTerminal('delivered')).toBe(true);
  expect(isTerminal('shipped')).toBe(false);
  expect(DELIVERY_STATUSES).toContain('out_for_delivery');
});
