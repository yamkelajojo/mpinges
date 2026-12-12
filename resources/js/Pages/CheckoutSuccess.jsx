import { Page, Card, Text, BlockStack, Banner, Button } from '@shopify/polaris';
import { Link } from '@inertiajs/react';

export default function CheckoutSuccess({ order }) {
  return (
    <Page title="Thank you">
      <BlockStack gap="400">
        <Banner tone="success" title={`Order #${order.id} received`}>
          We&rsquo;ll email you when the boutique starts preparing your parcel.
        </Banner>
        <Card>
          <BlockStack gap="200">
            <Text as="p">Status: {order.status}</Text>
            <Text as="p">Total: R {Number(order.total).toFixed(2)}</Text>
            <Text as="p">
              Delivery to: {order.address?.line1}, {order.address?.city}
            </Text>
            <Link href="/shop">
              <Button>Continue shopping</Button>
            </Link>
          </BlockStack>
        </Card>
      </BlockStack>
    </Page>
  );
}
