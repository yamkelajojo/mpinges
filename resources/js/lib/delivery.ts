// Delivery status flow (D5 / D18) — mirrors config/delivery.php statuses.
export const DELIVERY_STATUSES = [
  'paid',
  'processing',
  'shipped',
  'out_for_delivery',
  'delivered',
  'cancelled',
] as const;

export type DeliveryStatus = (typeof DELIVERY_STATUSES)[number];

export function nextStatus(current: DeliveryStatus): DeliveryStatus {
  // Terminal statuses (delivered / cancelled) never advance.
  if (isTerminal(current)) {
    return current;
  }

  const idx = DELIVERY_STATUSES.indexOf(current);
  if (idx < 0 || idx >= DELIVERY_STATUSES.length - 1) {
    return current;
  }
  return DELIVERY_STATUSES[idx + 1];
}

export function isTerminal(status: DeliveryStatus): boolean {
  return status === 'delivered' || status === 'cancelled';
}
