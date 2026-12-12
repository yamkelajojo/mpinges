import { Navigation } from '@shopify/polaris';
import { adminNavFor } from '@/lib/nav';

// Admin/supervisor navigation, role-scoped (D20): supervisors see only
// orders/delivery/chat; sellers/developers get the full set.
export function RoleScopedNav({ role }) {
  const items = adminNavFor(role).map((nav) => ({
    label: nav.label,
    url: nav.href,
  }));

  return (
    <Navigation location="/admin">
      <Navigation.Section items={items} />
    </Navigation>
  );
}
