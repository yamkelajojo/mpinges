// Role-scoped admin navigation (D20). Supervisor is limited to
// orders / delivery / chat; seller + developer get full access.
export type Role = 'customer' | 'supervisor' | 'seller' | 'developer';

export interface NavItem {
  label: string;
  href: string;
}

export function adminNavFor(role: Role): NavItem[] {
  const base: NavItem[] = [
    { label: 'Orders', href: '/admin/orders' },
    { label: 'Delivery', href: '/admin/delivery' },
    { label: 'Chat', href: '/admin/chat' },
    { label: 'Disputes', href: '/admin/disputes' },
  ];

  if (role === 'supervisor') {
    return base;
  }

  return [
    ...base,
    { label: 'Catalog', href: '/admin/catalog' },
    { label: 'Payouts', href: '/admin/payouts' },
    { label: 'Settings', href: '/admin/settings' },
    { label: 'Staff', href: '/admin/staff' },
  ];
}

export function canAccessPayouts(role: Role): boolean {
  return role === 'seller' || role === 'developer';
}
