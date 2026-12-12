import { Page, Card, List, Button, Text, InlineStack, Badge } from '@shopify/polaris';
import { fulfillOrder } from '@/lib/api';

export default function AdminOrders({ orders }) {
  const rows = orders?.data ?? orders ?? [];

  return (
    <Page title="Orders">
      <Card>
        <List>
          {rows.map((order) => (
            <List.Item key={order.id}>
              <InlineStack align="space-between">
                <Text as="span">
                  #{order.id} &mdash; {order.customer?.name ?? 'Guest'} <Badge>{order.status}</Badge>
                </Text>
                <Button onClick={() => fulfillOrder(order.id)}>Fulfil</Button>
              </InlineStack>
            </List.Item>
          ))}
        </List>
      </Card>
    </Page>
  );
}
