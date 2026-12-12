import { Page, Card, List, Button, Text, InlineStack, Badge } from '@shopify/polaris';
import { fulfillOrder, markOrderPaid } from '@/lib/api';

export default function AdminOrders({ orders, role = 'supervisor' }) {
  const rows = orders?.data ?? orders ?? [];

  return (
    <Page title="Orders">
      <Card>
        <List>
          {rows.map((order) => (
            <List.Item key={order.id}>
              <InlineStack align="space-between">
                <Text as="span">
                  #{order.id} &mdash; {order.customer?.name ?? order.guest_name ?? 'Guest'}{' '}
                  <Badge>{order.status}</Badge>
                </Text>
                <InlineStack gap="200">
                  {order.status === 'pending' && ['seller', 'developer'].includes(role) && (
                    <Button onClick={() => markOrderPaid(order.id)}>Mark paid</Button>
                  )}
                  {['paid', 'processing'].includes(order.status) && (
                    <Button onClick={() => fulfillOrder(order.id)}>Fulfil</Button>
                  )}
                </InlineStack>
              </InlineStack>
            </List.Item>
          ))}
        </List>
      </Card>
    </Page>
  );
}
