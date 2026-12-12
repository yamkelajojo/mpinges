import { adminNavFor, canAccessPayouts } from '@/lib/nav';

test('supervisor sees only orders / delivery / chat / disputes', () => {
  const labels = adminNavFor('supervisor').map((n) => n.label);

  expect(labels).toEqual(['Orders', 'Delivery', 'Chat', 'Disputes']);
  expect(canAccessPayouts('supervisor')).toBe(false);
});

test('seller sees full admin nav including payouts / settings / staff', () => {
  const labels = adminNavFor('seller').map((n) => n.label);

  expect(labels).toContain('Payouts');
  expect(labels).toContain('Settings');
  expect(labels).toContain('Staff');
  expect(canAccessPayouts('seller')).toBe(true);
});
