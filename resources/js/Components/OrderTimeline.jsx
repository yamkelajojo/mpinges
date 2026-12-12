import { Badge } from '@shopify/polaris';
import { DELIVERY_STATUSES } from '@/lib/delivery';

// Order status timeline (D18). Uses Polaris Badges; the current step and all
// prior steps are highlighted.
export function OrderTimeline({ status }) {
  const idx = DELIVERY_STATUSES.indexOf(status);

  return (
    <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
      {DELIVERY_STATUSES.map((s, i) => (
        <Badge key={s} tone={i <= idx ? 'success' : 'new'}>
          {s.replace(/_/g, ' ')}
        </Badge>
      ))}
    </div>
  );
}
