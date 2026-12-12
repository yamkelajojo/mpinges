import { Badge } from '@shopify/polaris';

const ORDER_STATUSES = [
  'pending',
  'paid',
  'processing',
  'shipped',
  'out_for_delivery',
  'delivered',
  'cancelled',
];

// Order status timeline (D18). Uses Polaris Badges; the current step and all
// prior steps are highlighted.
export function OrderTimeline({ status }) {
  const idx = ORDER_STATUSES.indexOf(status);

  return (
    <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
      {ORDER_STATUSES.map((s, i) => (
        <Badge
          key={s}
          tone={s === 'cancelled' && status === s ? 'critical' : i <= idx ? 'success' : 'new'}
        >
          {s.replace(/_/g, ' ')}
        </Badge>
      ))}
    </div>
  );
}
