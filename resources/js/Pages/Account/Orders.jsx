import { Page, Card, List, Text, Badge } from '@shopify/polaris';
import { Link } from '@inertiajs/react';

export default function Orders({ orders = [] }) {
  return (
    <Page title="My orders">
      <Card>
        {orders.length === 0 ? (
          <Text as="p">You have not ordered anything yet.</Text>
        ) : (
          <List>
            {orders.map((order) => (
              <List.Item key={order.id}>
                <Link href={`/account/orders/${order.id}`}>Order #{order.id}</Link>{' '}
                <Badge>{order.status}</Badge>
              </List.Item>
            ))}
          </List>
        )}
      </Card>
    </Page>
  );
}
