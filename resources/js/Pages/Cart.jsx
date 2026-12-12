import { Page, Card, Text, List, Button, BlockStack, InlineStack, Divider } from '@shopify/polaris';
import { Link } from '@inertiajs/react';

export default function Cart({ cart }) {
  const items = cart?.items ?? [];
  const subtotal = items.reduce((sum, i) => sum + i.quantity * Number(i.unit_price), 0);

  return (
    <Page title="Your cart">
      <Card>
        <BlockStack gap="400">
          {items.length === 0 ? (
            <Text as="p">Your cart is empty.</Text>
          ) : (
            <List>
              {items.map((i, index) => (
                <List.Item key={i.id}>
                  <span className="mp-list-row" style={{ animationDelay: `${Math.min(index * 40, 200)}ms` }}>
                    {i.variant?.product?.title} ({i.variant?.size} / {i.variant?.color_name}) &times;{' '}
                    {i.quantity} &mdash; R {(i.quantity * Number(i.unit_price)).toFixed(2)}
                  </span>
                </List.Item>
              ))}
            </List>
          )}
          <Divider />
          <InlineStack align="space-between">
            <Text as="p" variant="headingMd">
              Subtotal
            </Text>
            <Text as="p" variant="headingMd">
              R {subtotal.toFixed(2)}
            </Text>
          </InlineStack>
          <Link href="/checkout">
            <Button variant="primary" disabled={items.length === 0}>
              Checkout
            </Button>
          </Link>
        </BlockStack>
      </Card>
    </Page>
  );
}
