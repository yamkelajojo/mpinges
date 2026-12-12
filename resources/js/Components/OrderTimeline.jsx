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

// Order status timeline (D18). The current step gets the one authored loop in
// the product; prior steps settle in with a capped stagger.
export function OrderTimeline({ status }) {
  const idx = ORDER_STATUSES.indexOf(status);

  return (
    <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
      {ORDER_STATUSES.map((s, i) => (
        <span
          key={s}
          className={`mp-timeline-badge${s === status ? ' mp-timeline-current' : ''}`}
          style={{ animationDelay: `${Math.min(i * 35, 210)}ms` }}
        >
          <Badge
            tone={s === 'cancelled' && status === s ? 'critical' : i <= idx ? 'success' : 'new'}
          >
            {s.replace(/_/g, ' ')}
          </Badge>
        </span>
      ))}
    </div>
  );
}
