import { Page, Card, List, Link } from '@shopify/polaris';

export default function Chat({ orders }) {
  return (
    <Page title="Chat">
      <Card>
        <List>
          {orders.map((order) => (
            <List.Item key={order.id}>
              <Link url={`/account/orders/${order.id}`}>
                Order #{order.id} &mdash; {order.chat_messages_count} message(s)
              </Link>
            </List.Item>
          ))}
        </List>
      </Card>
    </Page>
  );
}
